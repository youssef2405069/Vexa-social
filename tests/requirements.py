"""Additional Phase II checks. Run only against a disposable local installation."""
import argparse
import json
import re
from urllib.parse import urlparse
from uuid import uuid4

from http_client import Browser, FormInputs, check
from workflow import register, people_id
from edges import submit_file, FIXTURES, page_link


def run(base, credentials):
    guest, owner, peer, stranger, admin = [Browser(base) for _ in range(5)]
    name = register(owner, 'privacy')
    peer_name = register(peer, 'reader')
    stranger_name = register(stranger, 'outsider')
    a, b, c = people_id(peer, name), people_id(owner, peer_name), people_id(owner, stranger_name)
    admin.login(*credentials)
    profile = f'profile&id={a}'
    private_name = 'Hidden display ' + uuid4().hex
    private_bio = 'Hidden biography ' + uuid4().hex
    draft = {'display': private_name, 'bio': private_bio, 'favorite': '1'}
    create = 'create&section=1'
    title = 'Privacy check ' + uuid4().hex
    fields = {'title': title, 'content': 'Privacy test', 'visibility': 'public'}
    page = submit_file(owner, create, 'photo.png', (FIXTURES/'photo.png').read_bytes(), **fields)
    post = int(re.search(r'page=media&amp;id=(\d+)', page).group(1))
    route, media, edit = f'post&id={post}', f'media&id={post}', f'edit&id={post}'

    def verify(viewer, allowed):
        page = viewer.open(profile)
        check((private_name in page) == allowed and (private_bio in page) == allowed,
              'Profile details or title leaked / missing')
        if viewer is not guest and viewer is not owner:
            check((private_name in viewer.open('people&q=' + name)) == allowed, 'Directory display name leaked / missing')
        for url in ('feed', route):
            check((private_name in viewer.open(url)) == allowed, 'Post author label violated profile privacy')

    owner.submit('profile-settings','profile-settings',{**draft,'privacy':'members'})
    verify(guest, False)
    verify(peer, True)
    owner.submit('profile-settings','profile-settings',{**draft,'privacy':'mutual'})
    verify(peer, False)
    peer.submit('follow','people',{'id':a})
    verify(peer, False)
    owner.submit('follow','people',{'id':b})
    verify(peer, True)
    verify(stranger, False)
    owner.submit('profile-settings','profile-settings',{**draft,'privacy':'private'})
    verify(owner, True)
    verify(peer, False)
    verify(guest, False)
    check(private_name not in peer.open(f'messages&id={a}'), 'Private display name in messages')
    for visibility, allowed in [('members', True), ('mutual', True), ('private', False), ('public', True)]:
        owner.submit(edit,edit,{**fields,'visibility':visibility})
        peer.open(media,status=200 if allowed else 404,binary=True)
        guest.open(media,status=200 if visibility == 'public' else 404,binary=True)
        stranger.open(media,status=200 if visibility in ('members','public') else 404,binary=True)
    print('PASS profile privacy matrix, directory/title/author/inbox output, all post audiences and media')

    peer.submit('comment',route,{'id':post,'content':'Authorization fixture'})
    moderation = admin.open('admin')
    comment = int(re.search(r'Authorization fixture.*?hide-comment[^>]*>\s*<input[^>]*>\s*<input[^>]*value="(\d+)"',
                            moderation,re.S).group(1))
    attempts = {
        'features': {}, 'suspend': {'id':b}, 'reactivate': {'id':b},
        'delete-member': {'id':b}, 'hide-post': {'id':post}, 'restore-post': {'id':post},
        'hide-comment': {'id':comment}, 'restore-comment': {'id':comment},
    }
    # Exercise both directions on records in the matching state.
    for action, data in attempts.items():
        if action == 'reactivate':
            admin.submit('suspend','admin',{'id':b})
        elif action.startswith('restore'):
            admin.submit(action.replace('restore','hide'),'admin',data)
        before = admin.open('admin')
        stranger.submit(action,'feed',data,403)
        guest.submit(action,'login',data,403)
        check(admin.open('admin') == before, 'Unauthorized action changed admin-visible state: ' + action)
        if action == 'reactivate' or action.startswith('restore'):
            admin.submit(action,'admin',data)
    before = admin.open('admin')
    admin.submit('features','admin',{'comments[]':'on'},422)
    admin.submit('features','admin',{'comments':'invalid'},422)
    check(admin.open('admin') == before, 'Malformed feature settings changed state')
    for params in ({'id[]':post}, {'id':'-1'}, {'id':'abc'}):
        peer.submit('like',route,params,422)
    token = FormInputs(peer.open(route)).inputs['csrf']
    peer.open('like',{'csrf':'invalid','id':post},403)
    peer.open('like',{'id':post},403)
    admin.submit('suspend','admin',{'id':b})
    before = admin.open('admin')
    peer.open('hide-post',{'csrf':token,'id':post},403)
    check(admin.open('admin') == before, 'Suspended account changed admin state')
    check('Authorization fixture' not in guest.open(route), 'Suspended comment remained visible')
    admin.submit('reactivate','admin',{'id':b})
    peer.login(peer_name,'Vexa-Test-2026!')
    print('PASS all eight administrator POST guards, unchanged state, suspended actor, malformed input and CSRF')

    owner.submit('read','notifications',{})
    token = FormInputs(peer.open(route)).inputs['csrf']
    for i in range(75):
        peer.open('comment',{'csrf':token,'id':post,'content':f'Notification {i}'})
    def count(browser):
        return json.loads(browser.open('alerts'))['unread']
    check(count(owner) == 75, 'Unread count capped at 50')
    check(count(stranger) == 0, 'Notices leaked between users')
    first = owner.open('notifications')
    check(first.count('commented on your post') == 50, 'Notice page size incorrect')
    older = owner.open(page_link(first,'Older'))
    check(older.count('commented on your post') == 26, 'Older notices missing')
    check('data-live' not in older, 'Older page would be overwritten by polling')
    check(owner.open(page_link(older,'Newer')).count('commented on your post') == 50, 'Newer notices missing')
    admin.submit('hide-post','admin',{'id':post})
    check(count(owner) == 0, 'Hidden-post notices counted')
    admin.submit('restore-post','admin',{'id':post})
    admin.submit('suspend','admin',{'id':b})
    check(count(owner) == 0, 'Suspended actor notices counted')
    admin.submit('reactivate','admin',{'id':b})
    check(count(owner) == 75, 'Restored notices not counted')
    owner.submit('read','notifications',{})
    check(count(owner) == 0, 'Mark all read did not cover older page')
    stranger.submit('comment',route,{'id':post,'content':'New notice after read'})
    check(count(owner) == 1, 'New notice after mark read is incorrect')
    print('PASS 75 unread notices, paging, recipient isolation, hidden/suspended eligibility and read cursor')

    bad = submit_file(owner,edit,'bad.mp4',b'not a video',422,**fields)
    check('Upload JPG' in bad, 'Invalid video accepted')
    huge = (FIXTURES/'clip.mp4').read_bytes() + b'\0'*(25*1024*1024)
    submit_file(owner,edit,'huge.mp4',huge,422,**fields)
    check(guest.open(media,binary=True) == (FIXTURES/'photo.png').read_bytes(), 'Bad video changed original media')
    # Report ranks actual eligible engagement; private posts remain excluded.
    second = 'Lower engagement ' + uuid4().hex
    third = 'Private report exclusion ' + uuid4().hex
    owner.submit(create,create,{**fields,'title':second})
    owner.submit(create,create,{**fields,'title':third,'visibility':'private'})
    report = admin.open('report')
    check(title in report and third not in report, 'Report omitted eligible or included private content')
    check(second in report and report.index(title) < report.index(second), "Report ranking incorrect")
    for target in (a,b,c):
        admin.submit('delete-member','admin',{'id':target})
    guest.open(media,status=404,binary=True)
    print('PASS invalid/oversized video, preserved media, report eligibility/ranking and cleanup')
    # Paths must be inaccessible in Apache and in the local router.
    prefix = base.split('index.php?page=')[0]
    direct = Browser(prefix)
    for path in ('database/vexa.sql','database/local-demo-admin.sql','tests/validation.php','tests/phpunit.xml','tests/tools/phpunit.phar',
                 'docs/Testing.md','.git/config','.htaccess','views/landing.php','.github/workflows/checks.yml','models/Accounts.php','README.md','.gitignore','router.php'):
        try:
            direct.open(path,status=404)
        except AssertionError:
            direct.open(path,status=403)
    direct.open('assets/style.css')
    print('PASS internal HTTP paths blocked; public stylesheet accessible')


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base')
    parser.add_argument('--admin', nargs=2, required=True)
    args = parser.parse_args()
    check(urlparse(args.base).hostname in ('localhost','127.0.0.1','::1'), 'Use a disposable local instance')
    run(args.base.rstrip('/') + '/index.php?page=', args.admin)
