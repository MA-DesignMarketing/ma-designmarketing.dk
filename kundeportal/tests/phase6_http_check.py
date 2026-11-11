"""Fase 6: Frisk isoleret seed-database og lokal mailopsamling. Tester analyser og adgang."""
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


from datetime import datetime
from zoneinfo import ZoneInfo
admin,client,other=Browser(),Browser(),Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminAnalyse!2026','/admin')
client.seed_login('kunde1@example.test','KundeAnalyse!2026','/')
other.seed_login('kunde2@example.test','DesignAnalyse!2026','/')
check(other.request('/analyse')[0]==404,'Analyse kræver modul')
check(other.request('/analyse/2040-01')[0]==404,'Direkte analyse kræver modul')
check(client.request('/admin/kunder/1/analyse')[0]==403,'Kun admin redigerer')
check('Tilføj Analyse' in admin.request('/admin/kunder/2/analyse')[2],'Analyse kan tilføjes som tilvalg')
path='/admin/kunder/1/analyse/2040-01'
def values(version='0',published='0',**changes):
    data={key:'10' for key in ['followers','reach','impressions','likes','comments','saves','shares','profile_visits','link_clicks']}
    data.update({'went_well':'Godt <script>alert(1)</script>','learned':'Læring','next_month':'Plan','version':version,'published':published,'top_posts[]':['','','']});data.update(changes);return data
check(admin.request('/admin/kunder/1/analyse?maaned=2040-01')[0]==200,'Månedsvalg')
status,h,body=admin.post(path,values(),path);check(status==303,'Gem kladde med PRG')
check(client.request('/analyse/2040-01')[0]==404,'Kladde skjult ved direkte link')
check('januar 2040' not in client.request('/analyse')[2],'Kladde skjult i listen')
status,h,body=admin.post(path,values('1','1'),path);check(status==303,'Publicér med PRG')
status,h,body=client.request('/analyse/2040-01');check(status==200,'Publiceret analyse kan læses')
check('&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)</script>' not in body,'Tekster escapes')
check('400,0 %' in body,'Samlet engagement beregnes')
check('ingen publiceret analyse fra måneden før' in body,'Manglende tidligere måned opfindes ikke')
check(body.count('<svg')==2 and body.count('<polyline')==2,'To grafer med separate skalaer')
check(body.count('Ingen analyse')==22,'Manglende måneder i tilgængelig tabel')
check(other.request('/analyse/2040-01')[0]==404,'Anden kunde afvises')
status,h,body=admin.post(path,values('1','0'),path)
check('ændret siden' in admin.request(path)[2],'Samtidige ændringer afvises')
check(client.request('/analyse/2040-01')[0]==200,'Forældet formular ændrer ikke publicering')
status,h,body=admin.request(path,values('2','0'));check(status==419,'POST uden CSRF')
admin.post(path,values('2','0'),path)
check(client.request('/analyse/2040-01')[0]==404,'Afpublicering virker straks')
admin.post(path,values('3','1',reach='-1'),path)
check('helt tal' in admin.request(path)[2],'Negativt tal afvises')
check(client.request('/analyse/2040-01')[0]==404,'Valideringsfejl publicerer ikke')
# Seedens forrige måned har tre egne topopslag.
now=datetime.now(ZoneInfo('Europe/Copenhagen'));previous=(now.replace(day=1).date().replace(day=1))
month=(now.year-1,12) if now.month==1 else (now.year,now.month-1)
key=f'{month[0]:04d}-{month[1]:02d}'
status,h,body=client.request('/analyse/'+key)
check(status==200 and 'Top 3 opslag' in body and 'class="report-image"' in body,'Seedens topopslag med billeder')
check('Udvikling i forhold til' in body,'Sammenligning med tidligere publiceret måned')
edit='/admin/kunder/1/analyse/'+key
form=admin.request(edit)[2];version=re.search(r'name="version" value="([0-9]+)"',form)[1]
admin.post(edit,values(version,'1',**{'top_posts[]':['6','6','']}),edit)
check('forskellige' in admin.request(edit)[2],'Dobbelt topopslag afvises')
# Kun Analyse hos kunde 1: billede skal stadig være tilladt, men opslagssiden skjules.
admin.post('/admin/kunder/1/moduler',{'modules[]':['analytics']},'/admin/kunder/1/moduler')
body=client.request('/analyse/'+key)[2]
check('Se opslag' not in body,'Ingen link til deaktiveret contentplan')
image=re.search(r'src="http://localhost:18888(/fil/[0-9]+)"',body)[1]
try:r=client.opener.open(base+image)
except HTTPError as e:r=e
check(r.code==200 and r.headers['Content-Type'].startswith('image/'),'Topbillede kan læses med kun Analyse')
r.read()
admin.post('/admin/se-som/1',{},'/admin/kunder/1')
check(admin.request('/analyse/'+key)[0]==200,'Se som kunde viser publiceret analyse')
check(admin.request(path,{'_token':admin.token('/analyse'),'version':'3','published':'1'})[0]==403,'Preview kan ikke skrive')
admin.post('/admin/stop-visning',{},'/analyse')
admin.post('/admin/kunder/1/moduler',{'modules[]':[]},'/admin/kunder/1/moduler')
check(client.request('/analyse/'+key)[0]==404,'Deaktivering skjuler tidligere publiceret analyse')
try:r=client.opener.open(base+image)
except HTTPError as e:r=e
check(r.code==404,'Deaktivering spærrer rapportbillede')
r.read()
print(f'{checks} fase 6-HTTP-kontroller bestået.')
