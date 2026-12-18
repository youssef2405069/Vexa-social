"""Additional authorization and persistence checks for less frequently used routes."""
import argparse
import json
import re
from urllib.parse import urlparse
from uuid import uuid4
from http_client import Browser, FormInputs, check
from workflow import register, people_id, upload

def run(base, credentials):
    guest, a, b, outsider, admin = [Browser(base) for _ in range(5)]
    an, bn, cn = register(a,'mediaa'), register(b,'mediab'), register(outsider,'mediac')
    aid, bid, cid = people_id(b,an), people_id(a,bn), people_id(a,cn)
    admin.login(*credentials)
    profile = {'display':'Image owner','bio':'Private media test','privacy':'members','favorite':'1'}
    _, pic = upload(a,'profile-settings',profile,'profile-settings','avatar')
    upload(a,'profile-settings',profile,'profile-settings','cover')
    for suffix in ('','&kind=cover'):
        route = f'profile-image&id={aid}'+suffix
        check(b.open(route,binary=True)==pic,'Member profile media unavailable')
        guest.open(route,status=404)
    a.submit('profile-settings','profile-settings',{**profile,'privacy':'private'})
    b.open(f'profile-image&id={aid}',status=404)
    check(a.open(f'profile-image&id={aid}',binary=True)==pic,'Owner lost profile image')
    a.submit('profile-settings','profile-settings',{**profile,'remove_avatar':'on','remove_cover':'on'})
    a.open(f'profile-image&id={aid}',status=404)
    a.open(f'profile-image&id={aid}&kind=cover',status=404)
    print('PASS avatar and cover upload, audience authorization and removal')

    name='Extended '+uuid4().hex[:8]
    html, icon=upload(admin,'community-create',{'name':name,'description':'Extended fixture','listing':'listed'},'communities-admin','icon')
    section=FormInputs(html).inputs['id']
    group,manage=f'feed&section={section}',f'community-manage&id={section}'
    check(guest.open(f'community-image&id={section}&kind=icon',binary=True)==icon,'Community icon unavailable')
    check(f'page=community-image&amp;id={section}&amp;kind=icon' in guest.open('landing'),'Landing icon missing')
    for member in (a,b,outsider):
        member.submit('join-community',group,{'id':section})
    admin.submit('community-owner',manage,{'id':section,'target':aid})
    check('Community rules' in a.open(manage),'New owner does not have management')
    a.submit('leave-community',group,{'id':section},422)
    a.submit('community-promote',manage,{'id':section,'target':bid})
    b.open(manage)
    b.submit('community-remove',manage,{'id':section,'target':cid},403)
    a.submit('community-demote',manage,{'id':section,'target':bid})
    b.open(manage,status=403)
    a.submit('community-remove',manage,{'id':section,'target':cid})
    check('@'+cn not in guest.open(group),'Removed member still listed')
    title='Announcement '+uuid4().hex[:7]
    posted=a.submit(f'create&section={section}',f'create&section={section}',{'title':title,'content':'<script>test</script>','visibility':'public','announcement':'on'})
    check('&lt;script&gt;test&lt;/script&gt;' in posted and '<script>test</script>' not in posted,'Post text not escaped')
    check('published a community announcement' in b.open('notifications'),'Announcement not delivered')
    print('PASS landing community icon, ownership, promotion/demotion/removal, announcement and XSS escaping')

    b.submit('notice-preferences','profile-settings',{'mute[]':'follow'})
    a.submit('follow','people',{'id':bid})
    check('followed you' not in b.open('notifications'),'Muted follow notice delivered')
    b.submit('notice-preferences','profile-settings',{})
    b.submit('follow','people',{'id':aid})
    thread=f'messages&id={bid}'
    msg='Extended delete message '+uuid4().hex[:6]
    html=a.submit('message',thread,{'id':bid,'content':msg})
    mid=re.search(r'data-message-id="(\d+)"',html).group(1)
    outsider.submit('delete-message','feed',{'id':mid},404)
    a.submit('delete-message',thread,{'id':mid})
    check(msg not in a.open(thread),'Sender-side delete failed')
    check(msg in b.open(f'messages&id={aid}'),'Sender-side delete removed recipient copy')
    b.submit('delete-message',f'messages&id={aid}',{'id':mid})
    check(msg not in b.open(f'messages&id={aid}'),'Recipient-side delete failed')
    # Read and dismiss a real notice, with an unauthorized account's attempt first.
    notice_html=b.open('notifications')
    nid=re.search(r'page=read-notice"[^>]*>\s*<input[^>]*>\s*<input[^>]*value="(\d+)"',notice_html).group(1)
    before=json.loads(b.open('alerts'))['unread']
    outsider.submit('read-notice','notifications',{'id':nid})
    outsider.submit('dismiss-notice','notifications',{'id':nid})
    check(json.loads(b.open('alerts'))['unread']==before,'Other member changed notification')
    b.submit('read-notice','notifications',{'id':nid})
    check(json.loads(b.open('alerts'))['unread']==before-1,'Individual notice read failed')
    b.submit('dismiss-notice','notifications',{'id':nid})
    check(f'name="id" value="{nid}"' not in b.open('notifications'),'Dismissed notice remained')
    print('PASS mute preference, per-participant message deletion and individual notification ownership/read/dismiss')

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base')
    parser.add_argument('--admin',nargs=2,required=True)
    args=parser.parse_args()
    if urlparse(args.base).hostname not in ('localhost','127.0.0.1','::1'):
        parser.error('Use a disposable local instance.')
    run(args.base.rstrip('/')+'/index.php?page=',args.admin)
