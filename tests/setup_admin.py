"""Run only on a fresh, disposable database with no administrator."""
import argparse
import os
from urllib.parse import urlparse
from uuid import uuid4
from http_client import Browser, FormInputs, check

def run(root, credentials):
    key=os.environ['VEXA_ADMIN_SETUP_KEY']
    username,password=credentials
    guest=Browser(root)
    form=guest.open('setup-admin.php')
    token=FormInputs(form).inputs['csrf']
    payload={'username':username,'password':password,'confirm_password':password,'setup_key':key}
    guest.open('setup-admin.php',{'csrf':'invalid',**payload},status=403)
    guest.open('setup-admin.php',{'csrf':token,**payload,'setup_key':'wrong'},status=422)
    check('Administrator account created' in guest.open('setup-admin.php',{'csrf':token,**payload}), 'First administrator not created')
    guest.open('setup-admin.php',status=403)
    admin=Browser(root+'index.php?page=')
    check('Administration' in admin.login(username,password),'Initial admin login failed')
    member=Browser(root+'index.php?page=')
    ordinary='setup_member_'+uuid4().hex[:6]
    member.register(ordinary,password)
    member.login(ordinary,password)
    member.base=root
    member.open('setup-admin.php',status=403)
    admin.base=root
    token=FormInputs(admin.open('setup-admin.php')).inputs['csrf']
    second='setup_admin_'+uuid4().hex[:6]
    data={'csrf':token,'username':second,'password':password,'confirm_password':password}
    check('Administrator account created' in admin.open('setup-admin.php',data),'Authorized admin creation failed')
    check('Administration' in Browser(root+'index.php?page=').login(second,password),'Second admin login failed')
    print('PASS first admin setup key and CSRF, closed bootstrap, member denial and existing admin creation')

if __name__=='__main__':
    parser=argparse.ArgumentParser(description=__doc__)
    parser.add_argument('base')
    parser.add_argument('--admin',nargs=2,required=True)
    args=parser.parse_args()
    if urlparse(args.base).hostname not in ('localhost','127.0.0.1','::1'):
        parser.error('Use a disposable local instance.')
    run(args.base.rstrip('/')+'/',args.admin)
