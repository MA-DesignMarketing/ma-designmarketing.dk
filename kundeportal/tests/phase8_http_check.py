"""Fase 8: Frisk isoleret seed-database, lokal mailopsamling og separat testkopi."""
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



import secrets
site=Path(args.site_root).resolve()
if 'tmp' not in site.parts or not (site/'config/config.php').is_file():raise SystemExit('Brug en separat testkopi under /private/tmp.')
png=(site/'database/fixtures/1/11111111111111111111111111111111.png').read_bytes()
admin,client,other,guest=Browser(),Browser(),Browser(),Browser()
check(guest.request('/kontakt')[0]==303,'Login kræves')
admin.seed_login('info@ma-designmarketing.dk','AdminBesked!2026','/admin')
client.seed_login('kunde1@example.test','KundeBesked!2026','/')
other.seed_login('kunde2@example.test','DesignBesked!2026','/')
def key(browser,path):
    status,h,body=browser.request(path);check(status==200,'Beskedformular '+path)
    match=re.search(r'name="request_key" value="([a-f0-9]{64})"',body);check(match is not None,'Formularnøgle');return match[1]
def unread_client():
    body=client.request('/')[2]
    return int(re.search(r'Beskeder fra Emma</h2><p class="circle-number">([0-9]+)',body)[1])
def unread_admin(company='1'):
    body=admin.request('/admin/beskeder')[2]
    return int(re.search(r'/admin/beskeder/'+company+r'">.*?</a></th><td>([0-9]+)',body)[1])
def send(browser,path,body,request_key=None):
    values={'body':body,'request_key':request_key or key(browser,path)}
    result=browser.post(path,values,path);check(result[0]==303,'Besked følger PRG');return result

def raw(browser,path,data=None,headers=None,method=None):
    try:r=browser.opener.open(Request(base+path,data=data,headers=headers or {},method=method))
    except HTTPError as error:r=error
    return r.code,r.headers,r.read()
def upload(browser,path,name='Bilag <b>.png',content=png,mime='image/png',request_key=None,body='Med vedhæftning',files=None):
    token=browser.token(path);request_key=request_key or key(browser,path)
    fields={'_token':token,'request_key':request_key,'body':body}
    boundary='ma-test-'+secrets.token_hex(12);parts=[]
    for name_key,value in fields.items():parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+name_key+'"\r\n\r\n'+value+'\r\n').encode())
    for filename,media,data in (files or [(name,mime,content)]):
        parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="attachment[]"; filename="'+filename+'"\r\nContent-Type: '+media+'\r\n\r\n').encode()+data+b'\r\n')
    parts.append(('--'+boundary+'--\r\n').encode())
    result=raw(browser,path,b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary})
    check(result[0]==303,'Upload PRG');return result

def disk():return sorted(str(p) for p in (site/'storage/uploads').rglob('*') if p.is_file())
def mail_count():return mail_path.read_text().count('Subject:') if mail_path.exists() else 0
check(client.request('/admin/beskeder')[0]==403,'Kunden har ikke samlet indbakke')
check(unread_client()==1,'Seed har ulæst adminbesked')
admin.post('/admin/se-som/1',{},'/admin/kunder/1')
body=admin.request('/kontakt')[2]
check('Du kan kun læse beskeder' in body and 'name="body"' not in body,'Preview skjuler sendefelt')
check(admin.post('/kontakt',{'body':'Preview'},'/kontakt')[0]==403,'Preview kan ikke sende')
admin.post('/admin/stop-visning',{},'/kontakt')
check(unread_client()==1,'Preview ændrer ikke læsestatus')
body=client.request('/kontakt')[2]
check('Jeg svarer på hverdage inden for én arbejdsdag. Skriver du i weekenden, vender jeg tilbage mandag.' in body,'Fast svartidstekst')
check('Del aldrig adgangskoder her.' in body and 'Metas partneradgang' in body,'Fast adgangskodenote')
check('Sofie' in body and 'Mikkel' not in body,'Tråden er kundens egen')
check(unread_client()==0,'Viste beskeder markeres læst')
check('Sofie' not in other.request('/kontakt')[2],'Anden kunde har separat tråd')
initial=unread_admin();k=key(client,'/kontakt');mail_before=mail_count()
result=send(client,'/kontakt','Kundetekst <script>alert(1)</script>',k)
check('#besked-' in result[1]['Location'],'Redirect til sendt besked')
check(unread_admin()==initial+1,'Admin får ulæst tæller')
check(mail_count()==mail_before+1,'Mail sendes ved ny besked')
body=client.request('/kontakt')[2]
check('&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)</script>' not in body,'Besked escapes')
send(client,'/kontakt','Kundetekst <script>alert(1)</script>',k)
check(unread_admin()==initial+1 and mail_count()==mail_before+1,'Genindsendelse giver ingen dublet eller ekstra mail')
body=admin.request('/admin/beskeder/1')[2]
check('Kundetekst &lt;script&gt;' in body and unread_admin()==0,'Admin ser og læser kundens besked')
send(admin,'/admin/beskeder/1','Svar fra Emma')
check(unread_client()==1,'Kunden får ulæst svar')
body=client.request('/kontakt')[2];check('Svar fra Emma' in body and unread_client()==0,'Kunden læser svar')
check(client.request('/kontakt',{'body':'Mangler token'})[0]==419,'CSRF kræves')
check(client.request('/kontakt?before=-1')[0]==404,'Pagination valideres')
# Vedhæftning fra kunde og administrator.
baseline=disk();k=key(client,'/kontakt');upload(client,'/kontakt',request_key=k)
body=client.request('/kontakt')[2]
match=re.search(r'/fil/([0-9]+)\?download=1">Hent Bilag &lt;b&gt;.png',body);check(match is not None,'Filnavn escapes og download vises');fid=match[1]
check(len(disk())==len(baseline)+1,'Én fil lagret')
status,h,data=raw(client,'/fil/'+fid+'?download=1')
check(status==200 and data==png and h['Content-Disposition'].startswith('attachment'),'Egen vedhæftning downloades')
check(raw(other,'/fil/'+fid)[0]==404,'Fremmed kunde kan ikke hente vedhæftning')
check(raw(admin,'/fil/'+fid)[0]==200,'Admin kan hente vedhæftning')
check(raw(guest,'/fil/'+fid)[0]==303,'Gæst kan ikke hente vedhæftning')
check(raw(client,'/fil/'+fid,headers={'Range':'bytes=0-9'})[0]==206,'Vedhæftning understøtter byte-range')
check(raw(client,'/fil/'+fid,method='HEAD')[0]==200,'HEAD på vedhæftning')
check('Bilag &lt;b&gt;.png' not in admin.request('/admin/kunder/1/brand')[2] and 'Bilag &lt;b&gt;.png' not in admin.request('/admin/kunder/1/contentplan/ny')[2],'Beskedfil ligger ikke i brand-/opslagsvælger')
upload(client,'/kontakt',request_key=k)
check(len(disk())==len(baseline)+1,'Genindsendt vedhæftning gemmes kun én gang')
upload(admin,'/admin/beskeder/1',name='Svar.png',body='Svar med fil')
body=client.request('/kontakt')[2];check('Hent Svar.png' in body,'Kunden ser adminvedhæftning')
# Fejl gemmer ikke delvise beskeder eller filer.
baseline=disk();mail_before=mail_count()
for filename,mime,data in [('falsk.png','image/png',b'<?php echo 1; ?>'),('fil.php','image/png',png),('stor.png','image/png',png+b'x'*4000),('tom.png','image/png',b'')]:
    upload(client,'/kontakt',name=filename,mime=mime,content=data,body='Afvist bilag '+filename)
    body=client.request('/kontakt')[2]
    check('Tjek felterne' in body,'Uploadfejl vises på dansk')
    check(disk()==baseline and mail_count()==mail_before,'Ugyldig upload opretter hverken fil eller mail')
upload(client,'/kontakt',files=[('en.png','image/png',png),('to.png','image/png',png)],body='To filer skal afvises')
check(disk()==baseline and 'Alle valgte filer kom ikke med' in client.request('/kontakt')[2],'Kun én vedhæftning tillades')
upload(client,'/kontakt',body='')
check(disk()==baseline and 'Skriv en besked' in client.request('/kontakt')[2],'Tom besked gemmer ikke fil')
status,h,data=raw(client,'/kontakt',b'x'*70000,{'Content-Type':'application/octet-stream'})
check(status==413 and 'for store' in data.decode(),'Overskredet POST får dansk fejl')
# Kun Kontakt giver adgang til vedhæftning; andre moduler gør ikke.
admin.post('/admin/kunder/1/moduler',{'modules[]':['brand','content']},'/admin/kunder/1/moduler')
check(client.request('/kontakt')[0]==404 and raw(client,'/fil/'+fid)[0]==404,'Modul fra spærrer tråd og beskedfil')
result=admin.post('/admin/beskeder/1',{'body':'Skjult besked','request_key':secrets.token_hex(32)},'/admin/beskeder/1')
check(result[0]==303 and 'Kontakt er ikke aktiv' in admin.request('/admin/beskeder/1')[2],'Admin kan ikke sende til deaktiveret kontakt')
admin.post('/admin/kunder/1/moduler',{'modules[]':['contact']},'/admin/kunder/1/moduler')
check(raw(client,'/fil/'+fid)[0]==200,'Kun Kontakt er nok til egen vedhæftning')
check(raw(client,'/fil/1')[0]==404,'Kontakt giver ikke adgang til contentbankens filer')
# Lange tråde er pagineret og fastholder rækkefølgen.
for i in range(51):send(admin,'/admin/beskeder/1',f'Pagination {i}')
body=client.request('/kontakt')[2]
check('Pagination 50' in body and 'Pagination 0<' not in body,'Nyeste side har seneste 50 beskeder')
older=re.search(r'href="http://localhost:18888(/kontakt\?before=[0-9]+)">Se ældre beskeder',body)
check(older is not None,'Link til ældre beskeder')
check(unread_client()==1,'Ikke viste gamle beskeder er stadig ulæste')
body=client.request(older[1])[2]
check('Pagination 0' in body and 'Til de nyeste beskeder' in body,'Ældre side kan læses')
check(unread_client()==0,'Læste gamle beskeder tælles korrekt')
# Notifikationer indeholder links, ikke privat beskedtekst eller filindhold.
mail=mail_path.read_text()
check('/admin/beskeder/1' in mail and '/kontakt' in mail,'Mails linker til den rigtige rolle')
check('Kundetekst <script>' not in mail and 'Bilag <b>.png' not in mail,'Mail indeholder ikke beskedtekst eller fil')
print(f'{checks} fase 8-HTTP-kontroller bestået.')
