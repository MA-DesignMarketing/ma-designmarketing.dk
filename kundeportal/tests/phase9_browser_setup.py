"""Fase 9: Opret isolerede browserkonti fra en frisk seed-database."""
import argparse
import re
from pathlib import Path
from urllib.request import build_opener, HTTPCookieProcessor, HTTPRedirectHandler, Request
from urllib.error import HTTPError
from urllib.parse import urlencode
from http.cookiejar import CookieJar

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--base-url', required=True)
parser.add_argument('--mail-file', required=True)
parser.add_argument('--site-root',required=True)
parser.add_argument('--php',default='php')
parser.add_argument('--confirm-isolated-test', action='store_true', required=True)
args = parser.parse_args()
base = args.base_url.rstrip('/')
if not base.startswith(('http://localhost:', 'http://127.0.0.1:')):
    raise SystemExit('Testen må kun køre lokalt mod fiktive data og lokal mailopsamling.')
mail_path = Path(args.mail_file)
checks = 0

def check(value, label):
    global checks
    if not value:
        raise AssertionError(label)
    checks += 1

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs):
        return None

class Browser:
    def __init__(self):
        self.jar = CookieJar()
        self.opener = build_opener(HTTPCookieProcessor(self.jar), NoRedirect())

    def request(self, path, data=None, method=None):
        payload = urlencode(data, doseq=True).encode() if data is not None else None
        request = Request(base + path, data=payload, method=method)
        try:
            response = self.opener.open(request)
        except HTTPError as error:
            response = error
        return response.code, response.headers, response.read().decode()

    def token(self, path='/login'):
        status, headers, body = self.request(path)
        check(status == 200, 'GET ' + path)
        match = re.search(r'name="_token" value="([a-f0-9]{64})"', body)
        check(match is not None, 'CSRF-felt ' + path)
        return match[1]

    def sid(self):
        return next((c.value for c in self.jar if c.name.startswith('ma_portal')), None)

    def post(self, path, data, token_path):
        values = {'_token': self.token(token_path)}
        values.update(data)
        return self.request(path, values)

    def login(self, email, password):
        return self.post('/login', {'email': email, 'password': password}, '/login')

    def seed_login(self, email, password, destination):
        status, headers, body = self.login(email, 'SkiftMig!2026')
        check(status == 303 and headers['Location'] == base + '/konto', 'Første login ' + email)
        status, headers, body = self.post('/konto', {'current_password': 'SkiftMig!2026', 'password': password, 'password_confirmation': password}, '/konto')
        check(status == 303 and headers['Location'] == base + '/login', 'Seed-kode skiftet')
        status, headers, body = self.login(email, password)
        check(status == 303 and headers['Location'] == base + destination, 'Loginrolle ' + email)

def company_values(**updates):
    values = {'name': 'Fase 2 <b>Testkunde</b>', 'cvr': '12345678', 'contact_email': 'kontakt-phase2@example.test', 'active': '1', 'approval_enabled': '1', 'auto_approve_hours': ''}
    values.update(updates)
    return values



import json,subprocess
site=Path(args.site_root).resolve()
if not str(site).startswith('/private/tmp/ma-portal-phase9-check/'):raise SystemExit('Brug den isolerede fase 9-testkopi.')
subprocess.run([args.php,str(site/'tests/phase9_browser_fixture.php')],check=True)
admin,client,empty=Browser(),Browser(),Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminFaseNi!2026','/admin')
client.seed_login('kunde1@example.test','KundeFaseNi!2026','/')
check(empty.login('empty@example.test','EmptyPortal!2026')[0]==303,'Tom testkunde login')
result={}
for role,browser in [('admin',admin),('client',client),('empty',empty)]:
 result[role]=[{'name':c.name,'value':c.value,'url':base+'/','httpOnly':True,'secure':False,'sameSite':'Lax'} for c in browser.jar]
Path('/private/tmp/ma-portal-phase9-check/browser-cookies.json').write_text(json.dumps(result))
Path('/private/tmp/ma-portal-phase9-check/browser-cookies.json').chmod(0o600)
print('Tre isolerede browser-sessioner klar.')
