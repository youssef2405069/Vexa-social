"""Regression tests for pagination, drafts, media validation and stale records."""
import argparse
from html import unescape
import re
from pathlib import Path
from urllib.parse import urlparse
from urllib.request import Request
from uuid import uuid4

from http_client import Browser, FormInputs, check


FIXTURES = Path(__file__).parent / "fixtures"
PASSWORD = "Vexa-Regression-2026!"


def submit_file(browser, route, name, file_bytes, expected=200, **fields):
    token = FormInputs(browser.open(route)).inputs["csrf"]
    data = (
        b"".join(
            f'--vexa-test\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode()
            for key, value in {"csrf": token, **fields}.items()
        )
        + f'--vexa-test\r\nContent-Disposition: form-data; name="media"; filename="{name}"\r\n'
          "Content-Type: application/octet-stream\r\n\r\n".encode()
        + file_bytes + b"\r\n--vexa-test--\r\n"
    )
    return browser.open(route, data, expected, headers={"Content-Type": "multipart/form-data; boundary=vexa-test"})


def page_link(document, label):
    href = unescape(re.search(r'<a href="([^"]+)">' + label + r'</a>', document).group(1))
    return href.split("page=", 1)[1]


def run(base, credentials):
    guest, author, peer, admin = [Browser(base) for _ in range(4)]
    suffix = uuid4().hex[:6]
    author_name, peer_name = f"edge_a_{suffix}", f"edge_b_{suffix}"
    for browser, username in ((author, author_name), (peer, peer_name)):
        browser.register(username, PASSWORD)
        browser.login(username, PASSWORD)
    admin.login(*credentials)
    # Admin actions on records removed by a second administrator are ordinary 404s.
    for action in ("suspend", "reactivate", "delete-member", "hide-post", "restore-post", "hide-comment", "restore-comment"):
        admin.submit(action, "admin", {"id": 2147483647}, 404)
    guest.open("page-array&p[]=x", status=404)
    check("Sign in" in guest.open("profile"), "A guest's own profile route should open sign-in")
    check("Account created" not in guest.submit(
        "signup", "signup", {
            "username": author_name.upper(), "display": author_name, "email": author_name + "-other@example.test",
            "password": PASSWORD, "confirm_password": PASSWORD,
        }, 422
    ), "Duplicate credentials were accepted")
    draft = {"display": "Preserved draft", "bio": "The bio should survive validation", "privacy": "private", "favorite": "999"}
    result = author.submit("profile-settings", "profile-settings", draft, 422)
    check("The bio should survive validation" in result and 'value="Preserved draft"' in result, "The profile draft was lost")
    print("PASS duplicate signup, missing moderation targets and invalid profile draft")

    route = "create&section=1"
    fields = {"title": f"Media regression {suffix}", "content": "Test", "visibility": "public", "values[1]": "EAV value"}
    bad_file = submit_file(author, route, "fake.png", b"invalid image content", 422, **fields)
    check("Upload JPG" in bad_file, "Invalid photo was not rejected")
    oversized = submit_file(author, route, "photo.png", (FIXTURES/"photo.png").read_bytes() + b"\0" * (5 * 1024 * 1024),
                            422, **fields)
    check("up to 5 MB" in oversized, "Oversized image did not receive a validation error")
    photo = (FIXTURES/"photo.png").read_bytes()
    published = submit_file(author, route, "photo.png", photo, **fields)
    post = int(re.search(r"page=media&amp;id=(\d+)", published).group(1))
    media = f"media&id={post}"
    for byte_range, expected_content in (("bytes=0-5", photo[:6]), ("bytes=2-", photo[2:]), ("bytes=-12", photo[-12:])):
        check(guest.open(media, status=206, binary=True, headers={"Range": byte_range}) == expected_content,
              f"Incorrect range {byte_range}")
    guest.open(media, status=416, binary=True, headers={"Range": "bytes=999999-"})
    with guest.opener.open(Request(base + media, method="HEAD")) as response:
        check(response.status == 200 and response.read() == b"", "HEAD returned a body")
        check(response.headers["Content-Type"] == "image/png"
              and int(response.headers["Content-Length"]) == len(photo), "HEAD metadata is wrong")
    update = f"edit&id={post}"
    edited = submit_file(author, update, "bad.png", b"fake image", 422, **{**fields, "title": "Invalid replacement"})
    check("Invalid replacement" in edited and "EAV value" in edited, "Post draft disappeared after failed image validation")
    check(guest.open(media, binary=True) == photo, "Rejected replacement removed the original image")
    check(fields["title"] in guest.open(f"post&id={post}"), "Failed replacement changed persisted post")
    print("PASS unsupported and oversized uploads, HEAD, byte ranges and failed-replacement rollback")

    # Exercise older/newer controls against more than one page of real application records.
    profile = author.open("profile")
    author_id = int(re.search(r'page=profile&amp;id=(\d+)', profile).group(1))
    peer.submit("follow", "people", {"id": author_id})
    peer_id = int(re.search(r'id=(\d+)">[^<]+ · @' + re.escape(peer_name), author.open("people")).group(1))
    author.submit("follow", "people", {"id": peer_id})
    post_route = f"post&id={post}"
    comment_draft = "c" * 501
    failed_comment = peer.submit("comment", post_route, {"id":post,"content":comment_draft},422)
    check(comment_draft in failed_comment and fields["title"] in failed_comment, "Comment form lost its draft or context")
    inbox = f"messages&id={peer_id}"
    draft_message = "m" * 601
    failed_message = author.submit("message", inbox, {"id":peer_id,"content":draft_message},422)
    check(draft_message in failed_message, "Message form lost its draft")
    admin.submit("features","admin",{"comments":"on"})
    author.open(inbox,status=403)
    check("Comments still allowed" in peer.submit("comment",post_route,{"id":post,"content":"Comments still allowed"}),
          "Turning off messages also disabled comments")
    admin.submit("features","admin",{"messaging":"on"})
    author.submit("message",inbox,{"id":peer_id,"content":"Messages still allowed"})
    peer.submit("comment",post_route,{"id":post,"content":"Comments disabled now"},422)
    admin.submit("features","admin",{"comments":"on","messaging":"on"})
    print("PASS comment and message draft recovery and independent feature switches")
    token = FormInputs(author.open(route)).inputs["csrf"]
    for number in range(51):
        author.open(route, {
            "csrf": token, "title": f"Archive post {suffix}-{number:02}", "visibility": "members",
        })
    archive_first = f"Archive post {suffix}-00"
    for first in ("feed&section=1", "profile"):
        page = author.open(first)
        check(archive_first not in page and "Older" in page, "Post page limit or Older link missing")
        page = author.open(page_link(page, "Older"))
        check(archive_first in page and "Newer" in page, "Older post or Newer link missing")
        check(archive_first not in author.open(page_link(page, "Newer")), "Newer navigation did not restore first page")
    conversation = f"messages&id={peer_id}"
    token = FormInputs(author.open(conversation)).inputs["csrf"]
    for number in range(51):
        author.open("message", {"csrf": token, "id": peer_id, "content": f"Message {suffix}-{number:02}"})
    first = f"Message {suffix}-00"
    current = author.open(conversation)
    check(first not in current, "Conversation page limit failed")
    history = author.open(page_link(current, "Older"))
    check(first in history and "Newer" in history, "Older message missing")
    check(first not in author.open(page_link(history, "Newer")), "Newest messages did not return")
    author.submit("unfollow", "people", {"id":peer_id})
    author.open(conversation,status=403)
    guest.open("alerts",status=403)
    admin.submit("delete-member","admin",{"id":author_id})
    guest.open(media,status=404)
    print("PASS feed/profile/message pagination, messaging after unfollow and user cleanup")


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("base")
    parser.add_argument("--admin", nargs=2, required=True)
    args = parser.parse_args()
    if urlparse(args.base).hostname not in ("localhost", "127.0.0.1", "::1"):
        parser.error("Use a disposable local test instance.")
    run(args.base.rstrip("/") + "/index.php?page=", args.admin)
