"""Acceptance tests for a disposable local Vexa installation with a demo administrator."""
import argparse
import base64
import json
import re
from urllib.parse import urlparse
from uuid import uuid4

from http_client import Browser, FormInputs, check


def register(browser, label):
    username = label + '_' + uuid4().hex[:7]
    password = 'Vexa-Test-2026!'
    check('Account created' in browser.register(username,password), 'Signup failed')
    check('incorrect' in browser.login(username,'wrong password',422), 'Invalid login accepted')
    browser.login(username,password)
    return username


def people_id(browser, username):
    page = browser.open('people&q=' + username)
    row = re.search(r'data-username="' + re.escape(username) + r'"[^>]*>.*?page=profile&amp;id=(\d+)',page,re.S)
    check(row is not None, f"Could not find {username} in people results")
    return int(row.group(1))


def upload(browser, route, data, form=None, file_field="media"):
    boundary = 'vexa-' + uuid4().hex
    token = FormInputs(browser.open(form or route)).inputs['csrf']
    lines = []
    for key,value in {'csrf':token, **data}.items():
        lines.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{key}"\r\n\r\n{value}\r\n'.encode())
    photo = base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jkT8AAAAASUVORK5CYII=')
    lines.append(f'--{boundary}\r\nContent-Disposition: form-data; name="{file_field}"; filename="pixel.png"\r\nContent-Type: image/png\r\n\r\n'.encode() + photo + b'\r\n')
    lines.append(f'--{boundary}--\r\n'.encode())
    page = browser.open(route, b''.join(lines), headers={'Content-Type':f'multipart/form-data; boundary={boundary}'})
    return page, photo


def run(base, credentials):
    guest, alice, bob, stranger, admin = [Browser(base) for _ in range(5)]
    check('Weekend gaming setups' in guest.open('feed&section=1'), 'Guest feed')
    guest.submit('create&section=1','login',{'title':'Bad'},403)
    alice_name = register(alice,'alice')
    bob_name = register(bob,'bob')
    stranger_name = register(stranger,'stranger')
    a,b,c = people_id(bob,alice_name), people_id(alice,bob_name), people_id(alice,stranger_name)
    admin.login(*credentials)
    alice.open('admin',status=403)
    bob.open('communities-admin', status=403)
    print('PASS guest feed, username signup, login and administrator guard')

    account = Browser(base)
    login = Browser(base)
    auth_name = 'email_' + uuid4().hex[:7]
    signup = {'username': auth_name, 'display': 'Email Test', 'email': auth_name + '@example.test',
              'password': 'Vexa-Test-2026!', 'confirm_password': 'Vexa-Test-2026!'}
    check('valid email' in account.submit('signup','signup',{**signup,'email':'invalid'},422),
          'Invalid email was not rejected')
    check('Passwords do not match' in account.submit('signup','signup',
          {**signup,'confirm_password':'different'},422), 'Mismatched passwords were accepted')
    check('Account created' in account.submit('signup','signup',signup), 'Email signup failed')
    check('already in use' in account.submit('signup','signup',{**signup,'username':auth_name+'_2'},422),
          'Duplicate email was accepted')
    check('<h1>Home</h1>' in login.login(signup['email'], signup['password']), 'Email sign-in failed')

    community_name = 'Community ' + uuid4().hex[:8]
    info = {'name':community_name,'description':'Temporary integration community','category':'QA'}
    page, image = upload(admin,'community-create',info,'communities-admin','image')
    section = int(re.search(r'page=community-image&amp;id=(\d+)', page).group(1))
    check(guest.open(f'community-image&id={section}', binary=True) == image, 'Community picture differs')
    check(community_name in guest.open(f'feed&section={section}'), 'New community is missing from public feed')
    update = {'id':section,'name':community_name+' edited','description':'Updated description','category':'QA'}
    admin.submit('community-edit',f'communities-admin&id={section}',update)
    check('Updated description' in guest.open(f'feed&section={section}'), 'Community edit did not persist')
    admin.submit('community-delete',f'communities-admin&id={section}',{'id':section})
    guest.open(f'feed&section={section}',status=404)

    # The seeded Gaming community has posts and must remain intact.
    check('still has posts' in admin.submit('community-delete','communities-admin&id=1',{'id':1},422),
          'A community with posts was not protected')
    check('Weekend gaming setups' in guest.open('feed&section=1'), 'Existing posts were lost')
    print('PASS signup validation, email sign-in, community image and safe community CRUD')

    alice.submit('profile-settings','profile-settings',{'display':'Alice Test','bio':'Restricted bio','privacy':'mutual','favorite':'1'})
    personalized = alice.open('feed')
    check(personalized.index('Weekend gaming setups') < personalized.index('Track day stories'), 'Favorite community did not rank first')
    create = 'create&section=1'
    data = {'title':'Test gaming post','content':'Example <b>text</b>','visibility':'mutual',
            'link':'https://example.com/info','values[1]':'Minecraft'}
    alice.open(create,data,status=403)
    alice.submit(create,create,{**data,'link':'javascript:alert(1)'},422)
    alice.submit(create,create,{**data,'values[3]':'wrong community'},422)
    page, photo = upload(alice,create,data)
    check('Post published.' in page and '&lt;b&gt;text&lt;/b&gt;' in page and 'Minecraft' in page, 'Post or EAV missing')
    post = int(re.search(r'page=media&amp;id=(\d+)',page).group(1))
    media, route, edit = f'media&id={post}',f'post&id={post}',f'edit&id={post}'
    check(alice.open(media,binary=True) == photo,'Author media')
    check(alice.open(media,status=206,binary=True,headers={'Range':'bytes=2-8'}) == photo[2:9],'Media partial read')
    guest.open(route,status=404)
    bob.submit('follow','people',{'id':a})
    bob.open(route,status=404)
    bob.open(media,status=404)
    check('Restricted bio' not in bob.open(f'profile&id={a}'),'Bio leaked to a one-way follower')
    bob.submit('message','messages',{'id':a,'content':'Blocked'},422)
    alice.submit('follow','people',{'id':b})
    check('Minecraft' in bob.open(route),'Mutual follower cannot see post')
    check('Restricted bio' in bob.open(f'profile&id={a}'),'Mutual profile visibility')
    check('Test gaming post' in bob.open('feed'),'Followed author is missing from the feed')
    stranger.open(route,status=404)
    stranger.open(media,status=404)
    bob.open(edit,status=403)
    bob.submit('delete-post','feed',{'id':post},403)
    alice.submit(edit,edit,{**data,'visibility':'private','values[1]':''})
    check('Minecraft' not in alice.open(route),'Cleared EAV value remained')
    bob.open(media,status=404)
    alice.submit(edit,edit,{**data,'visibility':'public'})
    check('Open shared link' in guest.open(route),'Public post link failed')
    check(guest.open(media,binary=True) == photo,'Public attachment failed')
    print('PASS text/link/image CRUD, EAV, ownership, profile/post privacy and media range')

    bob.submit('like',route,{'id':post})
    bob.submit('comment',route,{'id':post,'content':'Reader comment'})
    check('data-share' in bob.submit('share',route,{'id':post}),'Share link is missing')
    check(json.loads(alice.open('alerts'))['unread'] >= 2,'Live notifications missing')
    check('Reader comment' in alice.open(route),'Comment missing')
    alice.submit('read','notifications',{})
    check(json.loads(alice.open('alerts'))['unread'] == 0,'Mark read failed')
    alice.submit('message',f'messages&id={b}',{'id':b,'content':'Private message'})
    check('Private message' in bob.open(f'messages&id={a}'),'Message missing')
    stranger.open(f'messages&id={a}',status=403)
    print('PASS social interactions, live notification endpoint and private messaging')

    admin.submit('features','admin',{})
    bob.open('messages',status=403)
    bob.submit('comment',route,{'id':post,'content':'Disabled new comment'},422)
    alice.submit('message','feed',{'id':b,'content':'Disabled message'},422)
    admin.submit('features','admin',{'comments':'on','messaging':'on'})
    check('Private message' in bob.open(f'messages&id={a}'),'Inbox did not resume')
    report = admin.open('report')
    check('Test gaming post' in report and '1 likes · 1 comments · 1 shares' in report,'Engagement report is wrong')
    stranger.open('report',status=403)
    moderation = admin.open('admin')
    comment = int(re.search(r'hide-comment[^>]*>\s*<input[^>]*>\s*<input[^>]*value="(\d+)"',moderation).group(1))
    admin.submit('hide-comment','admin',{'id':comment})
    check('Reader comment' not in bob.open(route),'Hidden comment leaked')
    admin.submit('restore-comment','admin',{'id':comment})
    admin.submit('hide-post','admin',{'id':post})
    guest.open(route,status=404)
    stranger.open(route+'&review=1',status=403)
    check('Test gaming post' in admin.open(route+'&review=1'),'Admin cannot review a hidden post')
    admin.submit('restore-post','admin',{'id':post})
    guest.open(route)
    token = FormInputs(bob.open(route)).inputs['csrf']
    admin.submit('suspend','admin',{'id':b})
    bob.open('like',{'id':post,'csrf':token},403)
    bob.login(bob_name,'Vexa-Test-2026!',422)
    admin.submit('reactivate','admin',{'id':b})
    bob.login(bob_name,'Vexa-Test-2026!')
    check('Reader comment' in bob.open(route),'Restored member cannot see discussion')
    alice.submit('delete-post',route,{'id':post})
    guest.open(media,status=404)
    created, _ = upload(stranger,create,{**data,'visibility':'public','title':'Post by deleted member'})
    doomed = int(re.search(r'page=media&amp;id=(\d+)',created).group(1))
    admin.submit('delete-member','admin',{'id':c})
    guest.open(f'media&id={doomed}',status=404)
    guest.open(f'post&id={doomed}',status=404)
    check(stranger_name not in alice.open('people'),'Deleted user remains in directory')
    check('Sign in' in stranger.open('feed'),'Deleted user remains signed in')
    print('PASS moderation, feature switches, report, post deletion and account deletion')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base')
    parser.add_argument('--admin', nargs=2, required=True)
    args = parser.parse_args()
    check(urlparse(args.base).hostname in ('localhost','127.0.0.1','::1'),'Use a disposable local instance')
    run(args.base.rstrip('/') + '/index.php?page=',args.admin)
