"""Exercise the visible Vexa controls in desktop and mobile Chromium."""
import argparse
import os
from pathlib import Path
from urllib.parse import urljoin, urlparse
from uuid import uuid4

from playwright.sync_api import expect, sync_playwright


FIXTURES = Path(__file__).parent / "fixtures"
PASSWORD = "Vexa-Browser-2026!"


def scenario(browser, base, admin_creds, width, screenshots=None):
    origin = urlparse(base)
    origin = f"{origin.scheme}://{origin.netloc}"
    context_options = {"viewport": {"width": width, "height": 850}, "has_touch": width < 500}
    contexts = [browser.new_context(**context_options) for _ in range(4)]
    contexts[2].grant_permissions(["clipboard-read", "clipboard-write"], origin=origin)
    guest, alice, bob, admin = [context.new_page() for context in contexts]
    errors = []
    for tab in (guest, alice, bob, admin):
        tab.set_default_timeout(8000)
        tab.on("pageerror", lambda error: errors.append(str(error)))
        tab.on("response", lambda response: errors.append(f"{response.status}: {response.url}")
               if response.url.startswith(base) and response.status >= 500 else None)

    def route(tab, page, status=200):
        response = tab.goto(urljoin(base, "index.php?page=" + page))
        assert response.status == status, (response.url, response.status, status)

    def link(tab, label, **options):
        return tab.get_by_role("link", name=label, exact=True, **options)

    def button(tab, label, **options):
        return tab.get_by_role("button", name=label, exact=True, **options)

    def heading(tab, label):
        expect(tab.get_by_role("heading", name=label, exact=True)).to_be_visible()

    def image_received(tab):
        tab.wait_for_function("document.querySelector('img.attachment')?.naturalWidth > 0")

    def snapshot(tab, name):
        if screenshots:
            tab.screenshot(path=screenshots / f"{name}.png", full_page=True)

    def sign_in(tab, username, password, label="Your feed"):
        tab.get_by_label("Username").fill(username)
        tab.get_by_label("Password").fill(password)
        button(tab, "Sign in").click()
        heading(tab, label)

    def signup(tab, username):
        tab.goto(base)
        link(tab, "Join Vexa").click()
        heading(tab, "Join Vexa")
        tab.get_by_label("Username").fill(username)
        tab.get_by_label("Password").fill(PASSWORD)
        button(tab, "Create account").click()
        expect(tab.get_by_role("status")).to_contain_text("Account created")
        sign_in(tab, username, PASSWORD)

    try:
        suffix = uuid4().hex[:6]
        alice_name, bob_name = f"alice_{suffix}", f"bob_{suffix}"
        title = f"Match highlights {suffix}"
        guest.goto(base)
        heading(guest, "Your feed")
        guest.keyboard.press("Tab")
        expect(link(guest, "Vexa.")).to_be_focused()
        guest.keyboard.press("Enter")
        heading(guest, "Your feed")
        for name in ("Gaming", "Fashion", "Cars", "Technology", "Sports"):
            community = link(guest, name)
            community.click()
            heading(guest, name)
            expect(community).to_have_attribute("aria-current", "page")
        if width >= 1051:
            spotlight = guest.get_by_role("complementary", name="Community spotlight")
            for name in ("Fashion", "Cars"):
                featured = link(spotlight, f"Explore {name}")
                expect(featured.locator("img")).to_be_visible()
                assert featured.locator("img").evaluate("(image) => image.naturalWidth > 0")
                featured.click()
                heading(guest, name)
        else:
            expect(guest.locator(".spotlight")).to_be_hidden()
        link(guest, "All communities").click()
        link(guest, "Weekend gaming setups").click()
        heading(guest, "Weekend gaming setups")
        link(guest, "@vexa_demo").click()
        heading(guest, "vexa_demo")
        expect(button(guest, "Follow")).to_have_count(0)
        link(guest, "Feed").click()
        link(guest, "Sign in").click()
        link(guest, "Create an account").click()
        link(guest.locator("main"), "Sign in").click()
        heading(guest, "Sign in")
        route(guest, "missing", 404)
        link(guest, "Back to feed").click()
        heading(guest, "Your feed")
        print(f"PASS {width}px guest navigation, keyboard and all 5 community filters")

        signup(alice, alice_name)
        signup(bob, bob_name)
        link(alice, "My profile").click()
        link(alice, "Edit profile").click()
        alice.get_by_label("Display name", exact=True).fill("Alice Test")
        alice.get_by_label("Bio", exact=True).fill("Favorite controller: arcade stick")
        alice.get_by_label("Who can see your display name and bio?").select_option("mutual")
        alice.get_by_label("Favorite community").select_option(label="Gaming")
        button(alice, "Save profile").click()
        heading(alice, "Alice Test")
        link(alice, "Edit profile").click()
        expect(alice.get_by_label("Who can see your display name and bio?")).to_have_value("mutual")
        snapshot(alice, f"{width}-privacy")
        link(alice, "Feed").click()
        snapshot(alice, f"{width}-feed")

        link(alice, "New post").click()
        alice.get_by_label("Community").select_option(label="Fashion")
        button(alice, "Continue").click()
        expect(alice.get_by_label("Brand", exact=True)).to_be_visible()
        link(alice, "Change community").click()
        alice.get_by_label("Community").select_option(label="Gaming")
        button(alice, "Continue").click()
        expect(alice.get_by_label("Game", exact=True)).to_be_visible()
        alice.get_by_label("Title").fill("   ")
        alice.get_by_role("textbox", name="Text", exact=True).fill("A clip from our last match.")
        button(alice, "Publish post").click()
        expect(alice.get_by_role("alert")).to_contain_text("Title")
        expect(alice.get_by_role("textbox", name="Text", exact=True)).to_have_value("A clip from our last match.")
        alice.get_by_label("Title").fill(title)
        alice.get_by_label("Link", exact=True).fill("https://example.test/guide")
        alice.get_by_label("Game", exact=True).fill("Minecraft")
        alice.get_by_label("Platform", exact=True).fill("PC")
        alice.get_by_label("Post audience").select_option("members")
        alice.get_by_label("Photo or video").set_input_files(FIXTURES / "photo.png")
        snapshot(alice, f"{width}-composer")
        button(alice, "Publish post").click()
        heading(alice, title)
        image_received(alice)
        post_url = alice.url
        assert guest.goto(post_url).status == 404
        bob.goto(post_url)
        heading(bob, title)
        image_received(bob)
        bob.route("https://example.test/guide", lambda request: request.fulfill(body="External link test destination"))
        link(bob, "Open shared link").click()
        expect(bob.locator("body")).to_contain_text("External link test destination")
        bob.go_back()

        link(bob, "People").click()
        link(bob, f"{alice_name} · @{alice_name}").click()
        expect(bob.get_by_text("Bio is private.")).to_be_visible()
        button(bob, "Follow").click()
        button(bob, "Unfollow").click()
        expect(button(bob, "Follow")).to_be_visible()
        button(bob, "Follow").click()
        link(alice, "People").click()
        link(alice, f"{bob_name} · @{bob_name}").click()
        button(alice, "Follow").click()
        bob.reload()
        expect(bob.get_by_text("Favorite controller: arcade stick")).to_be_visible()
        print(f"PASS {width}px member setup, form controls, external link, EAV and follow/unfollow")

        alice.goto(post_url)
        link(alice, "Edit").click()
        alice.get_by_label("Platform").clear()
        alice.get_by_label("Post audience").select_option("mutual")
        alice.get_by_label("Photo or video").set_input_files(FIXTURES / "clip.mp4")
        button(alice, "Save changes").click()
        alice.wait_for_function("document.querySelector('video')?.duration > 0")
        video = alice.locator("video")
        assert video.evaluate("(video) => video.controls")
        video.evaluate("(video) => video.play()")
        alice.wait_for_function("document.querySelector('video').currentTime > 0.1")
        video.evaluate("(video) => video.pause()")
        expect(alice.get_by_text("Platform", exact=True)).to_have_count(0)
        assert guest.goto(post_url).status == 404
        bob.goto(post_url)
        heading(bob, title)

        link(alice, "Edit").click()
        alice.get_by_label("Remove current media").check()
        alice.get_by_label("Post audience").select_option("private")
        button(alice, "Save changes").click()
        expect(alice.locator(".attachment")).to_have_count(0)
        expect(button(alice, "Share")).to_have_count(0)
        assert bob.goto(post_url).status == 404
        link(alice, "Edit").click()
        alice.get_by_label("Post audience").select_option("public")
        button(alice, "Save changes").click()
        guest.goto(post_url)
        heading(guest, title)
        expect(button(guest, "Like")).to_have_count(0)
        bob.goto(post_url)
        button(bob, "Share").click()
        expect(bob.get_by_label("Post link")).to_have_value(post_url)
        button(bob, "Copy link").click()
        expect(bob.locator("#copy-status")).to_have_text("Link copied.")
        assert bob.evaluate("navigator.clipboard.readText()") == post_url
        link(bob, "Open post link").click()
        button(bob, "Like").click()
        expect(button(bob, "Unlike")).to_be_visible()
        button(bob, "Unlike").click()
        expect(button(bob, "Like")).to_be_visible()
        button(bob, "Like").click()

        alice.locator("nav").get_by_role("link", name="Notifications").click()
        button(alice, "Mark all read").click()
        expect(alice.locator("#alert-count")).to_be_empty()
        bob.get_by_label("Your comment").fill("Great match!")
        button(bob, "Comment").click()
        expect(bob.get_by_text("Great match!", exact=False)).to_be_visible()
        expect(alice.locator("#alert-count")).to_have_text("(1)", timeout=12000)
        notified = alice.locator("#notice-list p").filter(has_text="commented on your post")
        expect(notified).to_be_visible()
        link(notified, "View post").click()
        heading(alice, title)
        link(alice, "Messages").click()
        link(alice, f"@{bob_name}").click()
        alice.get_by_label("Message", exact=True).fill("Ready for the next match?")
        button(alice, "Send").click()
        expect(alice.get_by_text("Ready for the next match?", exact=False)).to_be_visible()
        bob.locator("nav").get_by_role("link", name="Notifications").click()
        link(bob, "Open messages").click()
        link(bob, f"@{alice_name}").click()
        expect(bob.get_by_text("Ready for the next match?", exact=False)).to_be_visible()
        print(f"PASS {width}px video playback, media removal, audiences, sharing, reactions, live alerts and inbox")

        route(admin, "login")
        sign_in(admin, *admin_creds, label="Administration")
        link(admin, "Admin").click()
        heading(admin, "Administration")
        # Verify the new dashboard's jump links and live filters.
        link(admin, "Post queue").click()
        expect(admin.locator("#posts")).to_have_attribute("open", "")
        for panel_id, query, shortcut in (
            ("posts", title, "Post queue"),
            ("comments", "Great match!", "Comment queue"),
        ):
            link(admin, shortcut).click()
            panel = admin.locator("#" + panel_id)
            panel.locator("[data-admin-search]").fill(query)
            expect(panel.locator("[data-admin-row]:visible").first).to_be_visible()
            panel.locator("[data-admin-status]").select_option("restricted")
            expect(panel.locator("[data-admin-row]:visible")).to_have_count(0)
            panel.locator("[data-admin-status]").select_option("")
            panel.locator("[data-admin-search]").fill("")
        link(admin, "Member list").click()
        members = admin.locator("#members")
        search = members.locator("[data-admin-search]")
        search.fill(bob_name)
        expect(members.locator("[data-admin-row]:visible")).to_have_count(1)
        members.locator("[data-admin-status]").select_option("restricted")
        expect(members.locator("[data-admin-row]:visible")).to_have_count(0)
        expect(members.locator("[data-admin-result]")).to_contain_text("No records match")
        search.fill("")
        members.locator("[data-admin-status]").select_option("")
        expect(members.locator("[data-admin-row]:visible").first).to_be_visible()
        snapshot(admin, f"{width}-admin")
        link(admin, "Create admin account").click()
        heading(admin, "Create administrator")
        link(admin, "Back to administration").click()
        heading(admin, "Administration")
        admin.get_by_label("Allow new comments").uncheck()
        admin.get_by_label("Enable messaging").uncheck()
        button(admin, "Save features").click()
        expect(admin.get_by_label("Enable messaging")).not_to_be_checked()
        bob.goto(post_url)
        expect(bob.get_by_text("New comments are disabled.")).to_be_visible()
        link(bob, "Messages").click()
        expect(bob.get_by_role("alert")).to_contain_text("Messaging is disabled")
        admin.get_by_label("Allow new comments").check()
        admin.get_by_label("Enable messaging").check()
        button(admin, "Save features").click()
        expect(admin.get_by_label("Enable messaging")).to_be_checked()

        admin.get_by_text("Comment moderation", exact=True).click()
        comment = admin.locator(".comment").filter(has_text="Great match!")
        button(comment, "Hide").click()
        bob.goto(post_url)
        expect(bob.get_by_text("Great match!", exact=False)).to_have_count(0)
        admin.get_by_text("Comment moderation", exact=True).click()
        button(comment, "Restore").click()
        bob.reload()
        expect(bob.get_by_text("Great match!", exact=False)).to_be_visible()

        admin.get_by_text("Post moderation", exact=True).click()
        post = admin.locator(".comment").filter(has_text=title)
        link(post, "Review").click()
        expect(admin.get_by_text("Admin review · Visible to its audience")).to_be_visible()
        link(admin, "Admin").click()
        admin.get_by_text("Post moderation", exact=True).click()
        button(post, "Hide").click()
        assert guest.goto(post_url).status == 404
        admin.get_by_text("Post moderation", exact=True).click()
        link(post, "Review").click()
        expect(admin.get_by_text("Admin review · Hidden")).to_be_visible()
        link(admin, "Admin").click()
        admin.get_by_text("Post moderation", exact=True).click()
        button(post, "Restore").click()
        guest.goto(post_url)
        heading(guest, title)
        link(admin, "Generate 30-day report").click()
        heading(admin, "Engagement report")
        expect(admin.get_by_text(title, exact=True)).to_be_visible()
        snapshot(admin, f"{width}-report")
        link(admin, "Back to administration").click()

        # The details element starts open and must survive deliberate open/close clicks.
        admin.get_by_text("Members", exact=True).click()
        bob_row = admin.locator("details").filter(has=admin.get_by_text("Members", exact=True)).locator(".comment").filter(has_text=f"@{bob_name}")
        expect(bob_row).not_to_be_visible()
        admin.get_by_text("Members", exact=True).click()
        button(bob_row, "Suspend").click()
        bob.goto(post_url)
        expect(button(bob, "Like")).to_have_count(0)
        button(bob_row, "Reactivate").click()
        route(bob, "login")
        sign_in(bob, bob_name, PASSWORD)
        admin.once("dialog", lambda dialog: dialog.dismiss())
        button(bob_row, "Delete account").click()
        expect(bob_row).to_be_visible()
        admin.once("dialog", lambda dialog: dialog.accept())
        button(bob_row, "Delete account").click()
        expect(bob_row).to_have_count(0)

        alice.goto(post_url)
        alice.once("dialog", lambda dialog: dialog.dismiss())
        button(alice, "Delete").click()
        heading(alice, title)
        alice.once("dialog", lambda dialog: dialog.accept())
        button(alice, "Delete").click()
        expect(alice.get_by_role("status")).to_contain_text("Post deleted")
        assert guest.goto(post_url).status == 404
        button(alice, "Sign out").click()
        link(alice, "Sign in").click()
        heading(alice, "Sign in")
        for tab in (guest,alice,bob,admin):
            assert tab.evaluate("document.documentElement.scrollWidth <= window.innerWidth"), tab.url
        assert not errors, errors
        print(f"PASS {width}px admin controls, destructive confirmations, deletion, sign out and layout")
    finally:
        for context in contexts:
            context.close()


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("base")
    parser.add_argument("--admin", nargs=2, required=True)
    parser.add_argument("--screenshots", type=Path)
    args = parser.parse_args()
    if urlparse(args.base).hostname not in ("localhost", "127.0.0.1", "::1"):
        parser.error("Use a disposable local test instance.")
    if args.screenshots:
        args.screenshots.mkdir(parents=True, exist_ok=True)
    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(executable_path=os.environ.get("VEXA_CHROMIUM"))
        for viewport in (1366, 390):
            scenario(browser,args.base.rstrip("/") + "/",args.admin,viewport,args.screenshots)
