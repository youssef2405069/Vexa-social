"""Multi-account social acceptance test for a disposable localhost Vexa instance."""
import argparse
import json
import re
from urllib.parse import urlparse
from uuid import uuid4

from http_client import Browser, check
from workflow import people_id, register, upload


def run(base, credentials):
    guest, alice, bob, admin = (Browser(base) for _ in range(4))
    alice_name, bob_name = register(alice, 'membera'), register(bob, 'memberb')
    a, b = people_id(bob, alice_name), people_id(alice, bob_name)
    admin.login(*credentials)

    name = 'Test community ' + uuid4().hex[:8]
    created, icon = upload(admin, 'community-create', {
        'name': name, 'description': 'Disposable test community', 'category': 'Testing',
        'rules': 'Treat members with respect.', 'listing': 'listed',
    }, 'communities-admin', 'image')
    section = int(re.search(r'page=community-image&amp;id=(\d+)',created).group(1))
    community, manage = f'feed&section={section}', f'community-manage&id={section}'
    check(guest.open(f'community-image&id={section}',binary=True) == icon,'Saved community cover differs')
    check(name in guest.open(f'communities&q={name.replace(" ", "+")}'), 'Search missed community')
    alice.submit('join-community',community,{'id':section})
    alice.submit('join-community',community,{'id':section})
    check('@' + alice_name in guest.open(community), 'Joined member missing')
    check('2 members' in guest.open(community), 'Joining more than once inflated member count')
    check('Treat members with respect.' in guest.open(community), 'Rules did not persist')
    alice.open(manage,status=403)
    alice.submit('community-rules',community,{'id':section,'rules':'Unauthorized change'},403)
    admin.submit('community-promote',manage,{'id':section,'target':a})
    alice.submit('community-rules',manage,{'id':section,'rules':'Read the pinned topic.'})
    check('Read the pinned topic.' in guest.open(community),'Moderator rules did not persist')

    alice.submit('profile-settings','profile-settings',{'display':'Alice QA','bio':'Sample profile','privacy':'members','favorite':section})
    check('Sample profile' in bob.open(f'profile&id={a}'), 'Profile edit missing')
    check(alice_name in bob.open('people&q=Alice+QA'), 'Display-name search failed')
    alice.submit('follow','people',{'id':b})
    check('followed you' in bob.open('notifications'), 'Follow notification missing')
    check(alice_name in bob.open(f'profile&id={b}&tab=followers'), 'Follower list missing member')
    bob.submit('follow','people',{'id':a})

    topic = f'Platform test {uuid4().hex[:8]}'
    post, _ = upload(alice,f'create&section={section}', {
        'title': topic,'content': f'Hello @{bob_name} #VexaPlatformTest','visibility': 'members',
    })
    post_id = int(re.search(r'page=media&amp;id=(\d+)',post).group(1))
    route = f'post&id={post_id}'
    check(topic in bob.open('feed&mode=following'), 'Following feed excluded followed author')
    check(topic in alice.open('feed&mode=joined'), 'Community feed excluded joined community')
    check(topic in bob.open('explore&type=posts&q=%23VexaPlatformTest'), 'Hashtag search missed post')
    check(topic not in guest.open('explore&type=posts&q=%23VexaPlatformTest'), 'Guest search included a members-only post')
    check('mentioned you' in bob.open('notifications'), 'Mention notification missing')

    bob.submit('like',route,{'id':post_id})
    bob.submit('like',route,{'id':post_id})
    check('1 likes' in bob.open(route),'Duplicate like inflated count')
    bob.submit('bookmark',route,{'id':post_id})
    check(topic in bob.open('saved'), 'Bookmark did not persist')
    bob.submit('unbookmark',route,{'id':post_id})
    check(topic not in bob.open('saved'), 'Removed bookmark still listed')
    comment = bob.submit('comment',route,{'id':post_id,'content':'Initial test comment'})
    comment_id = int(re.search(r'id="comment-(\d+)"',comment).group(1))
    reply = alice.submit('comment',route,{'id':post_id,'parent':comment_id,'content':'Test reply'})
    check('Replying to @' + bob_name in reply, 'Reply escaped its parent')
    check('replied to your comment' in bob.open('notifications'), 'Reply notification missing')
    bob.submit('delete-comment',route,{'id':comment_id})
    check('Initial test comment' not in alice.open(route) and 'Test reply' in alice.open(route),'Deleting parent removed another author’s reply')
    bob.submit('report-post',route,{'id':post_id,'reason':'Test report for review'})
    admin_page = admin.open('admin')
    check('Test report for review' in admin_page, 'Report did not reach moderation')
    report_id = int(re.search(r'resolve-report[^>]*>\s*<input[^>]*>\s*<input[^>]*value="(\d+)"',admin_page).group(1))
    admin.submit('resolve-report','admin',{'id':report_id})
    check('Test report for review' not in admin.open('admin'), 'Resolved report still open')

    a_thread, b_thread = f'messages&id={b}', f'messages&id={a}'
    alice.submit('message',a_thread,{'id':b,'content':'Persistent message from A'})
    check('Persistent message from A' in bob.open(b_thread),'Message missing in B’s inbox')
    refreshed = json.loads(bob.submit('message-refresh',b_thread,{'id':a}))
    check('Persistent message from A' in refreshed['thread'], 'Refreshing inbox lost message')
    check('>Read<' in alice.open(a_thread),'Read receipt did not persist')
    bob.submit('message',b_thread,{'id':a,'content':'Persistent reply from B'})
    check('Persistent reply from B' in alice.open(a_thread),'Reply missing in A’s inbox')
    alice.submit('read','notifications',{})
    check(json.loads(alice.open('alerts'))['unread'] == 0, 'Unread count disagrees with Mark all read')

    alice.submit('community-hide',manage,{'id':section,'target':post_id})
    bob.open(route,status=404)
    admin.submit('community-restore',manage,{'id':section,'target':post_id})
    check(topic in bob.open(route),'Restored community post did not return')
    alice.submit('unfollow','people',{'id':b})
    alice.open(a_thread,status=403)
    alice.submit('leave-community',community,{'id':section})
    check(topic not in alice.open('feed&mode=joined'),'Left community remained in joined feed')
    print('PASS cross-account discovery, follows, memberships, profiles, feeds, bookmarks, replies, reporting, receipts and moderation')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base')
    parser.add_argument('--admin', nargs=2, required=True)
    args = parser.parse_args()
    check(urlparse(args.base).hostname in ('localhost','127.0.0.1','::1'),'Use a disposable local instance')
    run(args.base.rstrip('/') + '/index.php?page=', args.admin)
