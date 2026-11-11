"""Fase 4: Kun isolerede seed-data med migration 004 og lokal mail-capture."""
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

from datetime import datetime,timedelta
from zoneinfo import ZoneInfo
now=datetime.now(ZoneInfo('Europe/Copenhagen'))
future=(now+timedelta(days=10)).replace(second=0,microsecond=0)
month=future.strftime('%Y-%m')
def version(body):
    return re.search(r'name="version" value="([0-9]+)"',body)[1]
def post_data(v='0',**changes):
    data={'title':'Fase 4 <b>godkendelse</b>','pillar_id':'1','type':'carousel','publish_at':future.strftime('%Y-%m-%dT%H:%M'),'caption':'Caption <script>alert(1)</script>','hashtags':'#test #fase4','status':'awaiting_approval','grid_file_id':'1','version':v,'file_ids[]':['2','1'],'position_2':'1','position_1':'2'}
    data.update(changes);return data
def binary(browser,path,headers=None,method='GET'):
    request=Request(base+path,headers=headers or {},method=method)
    try: response=browser.opener.open(request)
    except HTTPError as e: response=e
    return response.code,response.headers,response.read()
admin,client,other=Browser(),Browser(),Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminFaseFire!2026','/admin')
client.seed_login('kunde1@example.test','KundeEnFaseFire!2026','/')
other.seed_login('kunde2@example.test','KundeToFaseFire!2026','/')
status,h,body=client.request('/contentplan')
check(status==200 and 'Din contentplan' in body and '48 timer' in body,'Grid og tydelig automatisk regel')
check('/contentplan/opslag/2"' not in body and '/contentplan/opslag/11"' not in body,'Stories er ikke i grid')
check('Pillar-fordeling' in body and 'stories' in body,'Pillar-fordeling vises')
status,h,body=client.request('/contentplan?visning=kalender')
check(status==200 and '<th scope="col">Mandag</th>' in body and '/contentplan/opslag/2"' in body,'Kalender mandag først med stories')
check(client.request('/contentplan?maaned=2099-01')[0]==200 and 'ingen opslag i griddet' in client.request('/contentplan?maaned=2099-01')[2],'Tom måned har dansk tekst')
check(client.request('/contentplan?maaned=ugyldig')[0]==303,'Ugyldig måned håndteres')
check(other.request('/contentplan')[0]==404,'Deaktiveret modul afvises')
check(other.request('/contentplan/opslag/3')[0]==404,'Anden kundes opslag afvises')
status,h,body=client.request('/contentplan/opslag/3')
check(status==200 and body.index('Download Detalje.png')<body.index('Download Stemning.png'),'Karrusel-filer i gemt rækkefølge')
status,h,data=binary(client,'/fil/1')
check(status==200 and h['Content-Type']=='image/png' and data.startswith(b'\x89PNG\r\n\x1a\n'),'Privat billede udleveres korrekt')
status,h,data=binary(client,'/fil/1',{'Range':'bytes=0-7'})
check(status==206 and len(data)==8 and h['Content-Range'].startswith('bytes 0-7/'),'Range leverer korrekt udsnit')
check(binary(client,'/fil/1',{'Range':'bytes=999999999-'})[0]==416,'Ugyldigt range afvises')
status,h,data=binary(client,'/fil/1',method='HEAD')
check(status==200 and data==b'' and int(h['Content-Length'])>0,'HEAD uden filindhold')
check('attachment' in binary(client,'/fil/1?download=1')[1]['Content-Disposition'],'Download-header')
check(binary(client,'/fil/4')[0]==404 and binary(other,'/fil/1')[0]==404,'Filadgang er adskilt mellem kunder')
check(binary(other,'/fil/4')[0]==404,'Egen fil kræver relevant modul')
check(binary(admin,'/fil/4')[0]==200,'Reel admin kan læse filer på tværs af kunder')
path='/admin/kunder/1/contentplan'
check(client.request(path)[0]==403,'Kunde kan ikke åbne admin-plan')
check(admin.request(path,{'title':'uden token'})[0]==419,'Oprettelse kræver CSRF')
status,h,body=admin.post(path,post_data(),path+'/ny')
check(status==303,'Admin opretter opslag')
post_path=re.search(r'(/admin/kunder/1/contentplan/[0-9]+)$',h['Location'])[1]
post_id=post_path.split('/')[-1]
client_path='/contentplan/opslag/'+post_id
mail=mail_path.read_text();check(mail.count('Subject:')==1 and 'kunde1@example.test' in mail,'Ny godkendelsesmail til kunden')
body=client.request(client_path)[2]
check('Fase 4 &lt;b&gt;godkendelse&lt;/b&gt;' in body and '&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)' not in body,'Opslagstekst escapes')
check(body.index('Download Detalje.png')<body.index('Download Stemning.png'),'Adminvalgt filrækkefølge bevares')
check('name="action" value="approve"' in body and 'name="action" value="changes"' in body,'Kunden har begge godkendelseshandlinger')
v=version(body)
client.post(client_path+'/godkendelse',{'version':v,'action':'changes','body':''},client_path)
body=client.request(client_path)[2]
check('Skriv en kommentar' in body and version(body)==v,'Ønsket ændring kræver kommentar og ændrer ikke status ved fejl')
client.post(client_path+'/godkendelse',{'version':v,'action':'changes','body':'Gør teksten varmere <b>tak</b>'},client_path)
body=client.request(client_path)[2]
check('Ændring ønsket' in body and 'Gør teksten varmere &lt;b&gt;tak&lt;/b&gt;' in body,'Ændring og kommentar vises')
check(mail_path.read_text().count('Subject:')==2 and 'info@ma-designmarketing.dk' in mail_path.read_text(),'Admin får mail om ændring')
check('Fase 4 &lt;b&gt;godkendelse&lt;/b&gt;' in admin.request('/admin')[2],'Dashboard viser opslag til opfølgning')
t=client.token(client_path)
client.request(client_path+'/godkendelse',{'_token':t,'version':v,'action':'approve'})
check('Ændring ønsket' in client.request(client_path)[2] and mail_path.read_text().count('Subject:')==2,'Gammel kundeformular kan ikke overskrive ændringsønske')
admin_body=admin.request(post_path)[2];av=version(admin_body)
admin.post(post_path,post_data(av,caption='Ny varmere tekst'),post_path)
check(mail_path.read_text().count('Subject:')==3,'Genfremsendelse sender ny kundemail')
client_body=client.request(client_path)[2];old_version=version(client_body)
admin_body=admin.request(post_path)[2]
admin.post(post_path,post_data(version(admin_body),caption='Seneste tekst'),post_path)
check(mail_path.read_text().count('Subject:')==4,'Ændret ventende indhold sender nyt link')
t=client.token(client_path)
client.request(client_path+'/godkendelse',{'_token':t,'version':old_version,'action':'approve'})
check('kan ikke længere godkendes' in client.request(client_path)[2] and mail_path.read_text().count('Subject:')==4,'Stale godkendelse afvises efter adminrettelse')
body=client.request(client_path)[2];v=version(body)
client.post(client_path+'/godkendelse',{'version':v,'action':'approve'},client_path)
body=client.request(client_path)[2]
check('Godkendt af Sofie' in body and 'name="action" value="approve"' not in body,'Aktuel version godkendes af kunden')
check(mail_path.read_text().count('Subject:')==5,'Godkendelse sender én adminmail')
admin_body=admin.request(post_path)[2]
admin.post(post_path,post_data(version(admin_body),caption='Ændring efter godkendelse',status='approved'),post_path)
body=client.request(client_path)[2]
check('name="action" value="approve"' in body and 'Godkendt af Sofie' not in body,'Indholdsændring genåbner godkendelse og fjerner gammelt stempel')
check(mail_path.read_text().count('Subject:')==6,'Ny godkendelse kræves med mail')
v=version(body);client.post(client_path+'/godkendelse',{'version':v,'action':'approve'},client_path)
admin_body=admin.request(post_path)[2]
admin.post(post_path,post_data(version(admin_body),caption='Ændring efter godkendelse',status='published'),post_path)
check('Udgivet' in client.request(client_path)[2],'Admin kan registrere udgivelse')
mail_count=mail_path.read_text().count('Subject:')
client.post('/contentplan/opslag/1/kommentar',{'body':'En kommentar <script>tekst</script>'},'/contentplan/opslag/1')
check('En kommentar &lt;script&gt;tekst&lt;/script&gt;' in client.request('/contentplan/opslag/1')[2],'Kunden kan kommentere et udgivet opslag sikkert')
admin.post(post_path+'/kommentar',{'body':'Jeg følger op.'},post_path)
check('Jeg følger op.' in client.request(client_path)[2],'Admins kommentar vises i kundetråden')
check(mail_path.read_text().count('Subject:')==mail_count,'Almindelige kommentarer sender ikke godkendelsesmail')
body=admin.request(post_path)[2]
admin.post(post_path,post_data(version(body),grid_file_id='4'),post_path)
check('Vælg et grid-billede fra kundens billedfiler' in admin.request(post_path)[2],'Fremmed grid-fil afvises')
check(admin.request('/admin/kunder/2/contentplan/'+post_id)[0]==404,'Opslags-id hos forkert kunde afvises')
# Manuel rækkefølge og ændringsbeskyttelse.
body=admin.request(path+'?maaned='+month)[2]
ids=re.findall(r'name="post_ids\[\]" value="([0-9]+)"',body)
check(len(ids)>1 and post_id in ids,'Admin-grid har sortérbare opslag')
reversed_ids=list(reversed(ids));data={'month':month,'post_ids[]':reversed_ids}
for i,pid in enumerate(reversed_ids):data['order_'+pid]=str(i+1)
admin.post(path+'/raekkefoelge',data,path+'?maaned='+month)
body=client.request('/contentplan?maaned='+month)[2]
shown=re.findall(r'data-post-id="([0-9]+)"',body)
check(shown==reversed_ids,'Gemte placeringer styrer kundens grid')
bad=dict(data);bad['post_ids[]']=reversed_ids[:-1]
admin.post(path+'/raekkefoelge',bad,path+'?maaned='+month)
check('ufuldstændig' in admin.request(path+'?maaned='+month)[2],'Ufuldstændig sortering afvises')
# Slå meget lang auto-frist til uden en GET imellem, og gå direkte i preview.
t=admin.token('/admin/kunder/1')
company={'_token':t,'name':'Studio Glød · testkunde','cvr':'00000001','contact_email':'kunde1@example.test','active':'1','approval_enabled':'1','auto_approve_hours':'65535'}
admin.request('/admin/kunder/1',company)
admin.request('/admin/se-som/1',{'_token':t})
before=mail_path.read_text();body=admin.request('/contentplan/opslag/3')[2]
check('Du ser som kunde:' in body and 'Til godkendelse' in body and 'name="action"' not in body and 'id="comment-body"' not in body,'Preview har læsevisning uden handlinger')
check(mail_path.read_text()==before,'Preview kører ikke automatisk godkendelse/mail')
check(binary(admin,'/fil/1')[0]==200 and binary(admin,'/fil/4')[0]==404,'Preview begrænser også filer til valgt kunde')
t=admin.token('/contentplan')
for endpoint in ['/contentplan/opslag/3/godkendelse','/contentplan/opslag/3/kommentar',post_path,path+'/raekkefoelge']:
    check(admin.request(endpoint,{'_token':t,'version':'1','action':'approve','body':'Må ikke gemmes'})[0]==403,'Preview POST afvises '+endpoint)
admin.request('/admin/stop-visning',{'_token':t})
client.request('/')
body=client.request('/contentplan/opslag/3')[2]
check('Automatisk godkendt' in body and 'name="action"' not in body,'Almindelig sidevisning udfører automatisk godkendelse')
after=mail_path.read_text();check(after.count('Subject:')==before.count('Subject:')+1,'Automatisk godkendelse giver én adminmail')
client.request('/');admin.request('/admin');check(mail_path.read_text()==after,'Gentagne sidevisninger giver ingen ekstra mail')
check('=?UTF-8?B?' in after,'Mailens emne er UTF-8/base64')
print(str(checks)+' fase 4-HTTP-tjek bestået. Alle mails er fanget lokalt.')
