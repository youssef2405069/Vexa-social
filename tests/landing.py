"""Landing and guest authorization regression checks on a disposable Vexa DB."""
import argparse
from urllib.parse import urlparse
from uuid import uuid4

from http_client import Browser, check, FormInputs

def run(base, credentials):
    root = base.split('index.php?')[0]
    guest, member, admin = [Browser(base) for _ in range(3)]
    landing = Browser(root).open('')
    check('Welcome to Vexa' in landing and 'Enter as Guest' in landing
          and 'Sign Up / Log In' in landing, 'Default landing missing')
    check('page=feed' in landing and 'page=login' in landing, 'Landing entry links missing')
    for name in ('Gaming', 'Fashion', 'Cars', 'Technology', 'Sports'):
        check(name in landing, 'Missing seeded community: ' + name)
    check('Welcome to Vexa' in Browser(root).open('index.php'), 'Direct index entry missing')
    Browser(root).open('setup-admin.php', status=403)
    feed = guest.open('feed')
    check('browsing as a guest' in feed and 'Weekend gaming setups' in feed, 'Guest feed')
    for action in ('create', 'like', 'comment', 'follow', 'join-community', 'message'):
        check(f'action="index.php?page={action}' not in feed, 'Guest mutation control visible')
    for label in ('Joined communities', '>Following<'):
        check(label not in feed, 'Guest personalized filter visible')
    post = guest.open('post&id=101')
    check('Weekend gaming setups' in post and 'Your comment' not in post, 'Guest post UI')
    check('data-share' not in guest.open('post&id=101&share=1'), 'Guest share panel was accessible')
    for route in ('create','edit&id=101','saved','profile','profile-settings','messages',
                  'notifications','feed&mode=following','feed&mode=joined','community-manage&id=1'):
        check('Sign in' in guest.open(route), 'Guest member page did not redirect: '+route)
    for route in ('admin','report','communities-admin','alerts','post&id=101&review=1','media&id=101&review=1'):
        guest.open(route,status=403)
    token = FormInputs(guest.open('login')).inputs['csrf']
    actions = ('logout','features','suspend','reactivate','delete-member','hide-post','restore-post',
               'hide-comment','restore-comment','community-create','community-edit','community-delete',
               'join-community','leave-community','community-rules','community-hide','community-restore',
               'community-remove','community-promote','community-demote','community-owner','resolve-report',
               'delete-comment','delete-message','message-refresh','notice-preferences','read-notice',
               'dismiss-notice','create&section=1','edit&id=101','delete-post','like','unlike','comment',
               'share','bookmark','unbookmark','report-post','follow','unfollow','message','profile-settings','read')
    for action in actions:
        guest.open(action,{'csrf':token,'id':101,'content':'Guest mutation attempt'},status=403)
    check('Guest mutation attempt' not in guest.open('post&id=101'), 'Guest wrote to post')
    name = 'landing_'+uuid4().hex[:10]
    admin.login(*credentials)
    # Setup must remain restricted once an administrator exists.
    for actor, expected in ((guest, 403), (admin, 200)):
        previous = actor.base
        actor.base = root
        try:
            actor.open('setup-admin.php', status=expected)
        finally:
            actor.base = previous
    data = {'name':name,'description':'Landing regression fixture','listing':'listed'}
    result = admin.submit('community-create','communities-admin',data)
    # The editor's hidden ID is the selected community after the creation redirect.
    section = FormInputs(result).inputs['id']
    try:
        check(name in guest.open('landing'), 'New listed community not dynamically displayed')
        check('Landing regression fixture' in guest.open('feed&section='+section), 'Community link not usable')
        unsafe_name = name + ' <b>&'
        admin.submit('community-edit','communities-admin&id='+section,{'id':section,**data,'name':unsafe_name})
        escaped = guest.open('landing')
        check(unsafe_name not in escaped and name + ' &lt;b&gt;&amp;' in escaped, 'Community name was not HTML escaped')
        admin.submit('community-edit','communities-admin&id='+section,{'id':section,**data,'listing':'unlisted'})
        check(name not in guest.open('landing'), 'Unlisted community leaked onto landing')
        guest.open('feed&section='+section)  # Unlisted means discoverability, not privacy.
        admin.submit('community-edit','communities-admin&id='+section,{'id':section,**data,'listing':'invalid'},422)
        check(name not in guest.open('landing'), 'Invalid listing changed state')
    finally:
        admin.submit('community-delete','communities-admin&id='+section,{'id':section})
    check(name not in guest.open('landing'), 'Deleted community visible')
    username = 'landing_user_'+uuid4().hex[:7]
    password = 'Vexa-Landing-2026!'
    member.register(username,password)
    member.login(username,password)
    check('<h1>Home</h1>' in member.open('landing'), 'Member default entry not feed')
    check('Administration' in admin.open('landing'), 'Admin default entry not administration')
    member.submit('logout','feed',{})
    check('Welcome to Vexa' in member.open('landing'), 'Logout did not restore guest landing')
    print(f'PASS landing entry, dynamic listing lifecycle, guest UI, {len(actions)} forbidden POST routes, protected GET routes, member/admin redirects and logout')

if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base')
    parser.add_argument('--admin', nargs=2, required=True)
    args = parser.parse_args()
    if urlparse(args.base).hostname not in ('localhost','127.0.0.1','::1'):
        parser.error('Use a disposable local test instance.')
    run(args.base.rstrip('/')+'/index.php?page=',args.admin)
