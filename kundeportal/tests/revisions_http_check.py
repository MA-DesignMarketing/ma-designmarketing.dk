"""Rettelser 009: Frisk isoleret seed-database, privat storage og lokal mailopsamling."""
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



from datetime import datetime,timedelta
from zoneinfo import ZoneInfo
import secrets,html
site=Path(args.site_root).resolve()
if not str(site).startswith('/private/tmp/ma-portal-revisions-check/'):raise SystemExit('Kun isoleret testkopi.')
admin,client,other=Browser(),Browser(),Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminRet!2026','/admin')
client.seed_login('kunde1@example.test','KundeRet!2026','/')
other.seed_login('kunde2@example.test','DesignRet!2026','/')
png=(site/'database/fixtures/1/11111111111111111111111111111111.png').read_bytes()
pdf=b'%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n'
limit=5*1024*1024

def raw(browser,path,data=None,headers=None):
    try:r=browser.opener.open(Request(base+path,data=data,headers=headers or {}))
    except HTTPError as error:r=error
    return r.code,r.headers,r.read()
def multipart(browser,path,fields,files,token_path):
    boundary='ma-'+secrets.token_hex(16);parts=[];fields=dict(fields);fields['_token']=browser.token(token_path)
    for key,value in fields.items():
        for part in (value if isinstance(value,list) else [value]):parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+key+'"\r\n\r\n'+str(part)+'\r\n').encode())
    for key,name,mime,content in files:parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+key+'"; filename="'+name+'"\r\nContent-Type: '+mime+'\r\n\r\n').encode()+content+b'\r\n')
    parts.append(('--'+boundary+'--\r\n').encode());return raw(browser,path,b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary})
def version(path):return re.search(r'name="version" value="([0-9]+)"',admin.request(path)[2])[1]
def company_values(**changes):
    data={'name':'Studio Glød · testkunde','cvr':'00000001','contact_email':'kunde1@example.test','contact_name':'PRIVATE_CONTACT_MARKER','contact_phone':'PRIVATE_PHONE_MARKER','internal_note':'PRIVATE_NOTE_MARKER','active':'1','approval_enabled':'1','auto_approve_hours':'48'};data.update(changes);return data

# 1: fælleskalender og uafhængige, vedvarende filtre.
body=admin.request('/admin')[2]
check('Fælleskalender' in body and 'calendar_companies[]' in body and 'review_companies[]' in body,'Begge kundefiltre')
check('<h2>Dine kunder</h2>' not in body and '<h2>Ulæste beskeder</h2>' not in body,'De to kort er fjernet')
check('Kunde: Studio Glød' in body and 'Status:' in body and 'Format:' in body,'Kalenderen har tre tags')
body=admin.request('/admin?calendar_companies[]=2&review_companies[]=2')[2]
check('Kunde: Studio Glød' not in body and 'Tre råd til din rutine</a>' not in body,'Enkeltvalg filtrerer begge visninger')
body=admin.request('/admin?calendar_companies[]=1&calendar_companies[]=2&review_companies[]=1')[2]
check('Kunde: Studio Glød' in body and ('calendar_companies%5B0%5D=1' in body or 'calendar_companies%5B0%5D=all' in body),'Flervalg og månedsskift beholder URL-filter')
check(admin.request('/admin?calendar_companies[]=999999')[0]==404,'Ukendt kunde afvises')
# 2: privat kontakt/kontrakt, kun admin.
page='/admin/kunder/1';status,h,data=multipart(admin,page,company_values(),[('contract','Aftale.pdf','application/pdf',pdf)],page)
check(status==303,'Kontrakt og oplysninger gemmes med PRG')
body=admin.request('/admin/kunder')[2]
check(body.index('>Virksomhed</th>')<body.index('>Navn</th>')<body.index('>Kontakt</th>')<body.index('>Tlf.nr.</th>'),'Kolonner i korrekt rækkefølge')
check('PRIVATE_CONTACT_MARKER' in body and 'PRIVATE_PHONE_MARKER' in body and 'title="Aktiv"' in body,'Kontaktfelter og tilgængelig status')
status,h,data=raw(admin,page+'/kontrakt');check(status==200 and data==pdf and h['Content-Disposition'].startswith('attachment'),'Admin kan hente PDF')
check(raw(client,page+'/kontrakt')[0]==403 and raw(other,page+'/kontrakt')[0]==403,'Kunder kan ikke hente kontrakt')
for route in ['/','/aftale','/brand','/content','/kontakt','/contentplan']:
 body=client.request(route)[2];check('PRIVATE_' not in body,'Ingen private felter på kundesiden '+route)
admin.post('/admin/se-som/1',{},page)
check('PRIVATE_' not in admin.request('/')[2] and raw(admin,page+'/kontrakt')[0]==403,'Preview viser ikke interne felter eller kontrakt')
admin.post('/admin/stop-visning',{},'/')
status,h,data=multipart(admin,page,company_values(),[('contract','Stor.pdf','application/pdf',pdf+b'x'*(limit+1-len(pdf)))],page)
check(status==303 and '5 MB' in admin.request(page)[2],'Kontrakt over 5 MB afvises')
check(raw(admin,page+'/kontrakt')[2]==pdf,'Afvist erstatning bevarer gammel kontrakt')
status,h,data=multipart(admin,page,company_values(),[('contract','Ikke.pdf','application/pdf',png)],page)
check(status==303 and 'skal være en PDF' in admin.request(page)[2],'PDF-MIME valideres')
exact_pdf=pdf+b'x'*(limit-len(pdf));multipart(admin,page,company_values(),[('contract','Ny.pdf','application/pdf',exact_pdf)],page)
check(len(raw(admin,page+'/kontrakt')[2])==limit,'5 MB-kontrakt accepteres og erstatter filen')
# Opret kunde med de samme private felter og valgfri telefon.
values=company_values(name='Ny testvirksomhed',contact_phone='',**{'modules[]':['agreement','contact']})
status,h,data=multipart(admin,'/admin/kunder',values,[('contract','Ny.pdf','application/pdf',pdf)],'/admin/kunder/ny')
check(status==303 and '/brugere' in h['Location'],'Ny kunde kan oprettes med kontrakt')
check('Ny testvirksomhed' in admin.request('/admin/kunder')[2],'Ny kunde i listen')
# 3: Google Drev, deling og ingen gammel upload/file-liste.
new='/admin/kunder/1/content/mappe/ny';base_folder='/admin/kunder/1/content/mappe'
form=admin.request(new)[2]
check('name="drive_url"' in form and 'name="image"' in form and 'name="shared"' in form,'Mappeformular har link, billede og deling')
check('name="sort_order"' not in form and 'name="shoot_plan_id"' not in form and 'name="files[]"' not in form,'Gamle mappefelter og upload fjernet')
fields={'name':'A Drive test','drive_url':'https://drive.google.com/drive/folders/MA_TEST','version':'0'}
status,h,data=multipart(admin,base_folder,fields,[('image','Kort.png','image/png',png)],new)
check(status==303,'Mappe oprettet med billede')
folder_path=h['Location'].replace(base,'');folder_id=folder_path.rsplit('/',1)[1]
check('A Drive test' not in client.request('/content')[2],'Ikke delt mappe er skjult')
check(raw(client,'/mappebillede/'+folder_id)[0]==404,'Privat mappebillede er beskyttet')
fields.update(version=version(folder_path),shared='1')
admin.post(folder_path,fields,folder_path)
body=client.request('/content')[2]
check('Dit content ligger i Google Drev. Klik på en mappe for at åbne den.' in body,'Fast Drev-tekst')
check('href="https://drive.google.com/drive/folders/MA_TEST" target="_blank" rel="noopener noreferrer"' in body,'Drev åbnes sikkert i ny fane')
check(body.index('A Drive test')<body.index('Brandmaterialer'),'Mapper sorteres alfabetisk')
check(raw(client,'/mappebillede/'+folder_id)[0]==200 and raw(other,'/mappebillede/'+folder_id)[0]==404,'Delt billede følger ejerskab')
check(admin.post(folder_path+'/upload',{},folder_path)[0] in [404,405],'Gammel uploadrute er fjernet')
check('Brugt' not in client.request('/content/mappe/'+folder_id)[2],'Ingen filvisning eller brugtmarkering i mapper')
fields.update(version=version(folder_path),drive_url='https://drive.google.com.evil.test/a');admin.post(folder_path,fields,folder_path)
check('https-adresse på drive.google.com' in admin.request(folder_path)[2],'Forkert Drive-domæne afvises')
fields.update(version=version(folder_path),drive_url='https://drive.google.com/drive/folders/MA_TEST')
multipart(admin,folder_path,fields,[('image','Forkert.gif','image/gif',png)],folder_path)
check('JPG, PNG eller WEBP' in admin.request(folder_path)[2],'Forkert mappebilledtype afvises')
fields['version']=version(folder_path);multipart(admin,folder_path,fields,[('image','Stor.png','image/png',png+b'x'*(limit+1-len(png)))],folder_path)
check('5 MB' in admin.request(folder_path)[2],'For stort mappebillede afvises')
check('Shootplaner' in client.request('/content')[2] and 'Materiale fra shootet' not in client.request('/content/shootplan/1')[2],'Shootplaner bevares uden mappekobling')
# Deling af et Drive-kort ændrer ikke tidligere færdige opslagsfilers adgang.
legacy='/admin/kunder/1/content/mappe/1'
admin.post(legacy,{'name':'Månedens materiale','drive_url':'https://drive.google.com/drive/folders/MA_DEMO_MONTH','version':version(legacy)},legacy)
check(raw(client,'/fil/1')[0]==200,'Færdigt opslagsmateriale er uafhængigt af Drive-kortets deling')
# Direkte upload af færdigt materiale på opslag/story/reel.
future=(datetime.now(ZoneInfo('Europe/Copenhagen'))+timedelta(days=5)).strftime('%Y-%m-%dT%H:%M')
post_fields={'title':'Færdigt materiale','pillar_id':'1','type':'story','publish_at':future,'caption':'Se https://example.test/?a=1&b=2','hashtags':'#test','status':'awaiting_approval','version':'0','grid_file_id':''}
post_base='/admin/kunder/1/contentplan';newpost=post_base+'/ny'
status,h,data=multipart(admin,post_base,post_fields,[('grid_upload[]','Grid.png','image/png',png),('content_uploads[]','Slide.png','image/png',png),('content_uploads[]','Slide2.png','image/png',png)],newpost)
check(status==303,'Direkte upload opretter opslag')
post_path=h['Location'].replace(base,'');post_id=post_path.rsplit('/',1)[1]
body=admin.request(post_path)[2];check('Slide.png' in body and 'Grid.png' in body and 'content_uploads[]' in body,'Færdigt materiale er tilknyttet opslaget')
body=client.request('/contentplan/opslag/'+post_id)[2]
check('Slide.png' in body and 'Færdigt materiale' in body,'Kunden ser det færdige materiale')
file_id=re.search(r'/fil/([0-9]+)',body)[1]
check(raw(client,'/fil/'+file_id)[0]==200 and raw(other,'/fil/'+file_id)[0]==404,'Ny opslagfil har korrekt adgang')
month=future[:7];body=client.request('/contentplan?visning=kalender&maaned='+month)[2]
check('Status:' in body and 'Format: Story' in body and 'Kunde:' not in body,'Kundekalender har kun status og format')
# Fejl efter grid-upload ruller hele opslaget og de nye filer tilbage.
before_files=sorted(str(p) for p in (site/'storage/uploads').rglob('*') if p.is_file())
status,h,data=multipart(admin,post_base,dict(post_fields,title='AFVIST_POST'),[('grid_upload[]','God.png','image/png',png),('content_uploads[]','Falsk.png','image/png',b'<?php bad ?>')],newpost)
check(status==303 and 'Filtypen passer ikke' in admin.request(newpost)[2],'Ugyldigt content afviser hele opslaget')
check(before_files==sorted(str(p) for p in (site/'storage/uploads').rglob('*') if p.is_file()),'Rollback fjerner allerede flyttet grid-fil')
status,h,data=multipart(admin,post_base,dict(post_fields,title='AFKORTET_POST',grid_upload_count='1',content_upload_count='3'),[('grid_upload[]','God.png','image/png',png),('content_uploads[]','Slide.png','image/png',png)],newpost)
check(status==303 and 'Alle valgte filer kom ikke med' in admin.request(newpost)[2],'Ufuldstændigt filantal afvises')
check(before_files==sorted(str(p) for p in (site/'storage/uploads').rglob('*') if p.is_file()),'Afkortet upload efterlader ingen filer')
status,h,data=multipart(admin,post_base,dict(post_fields,title='FOR_MANGE_FILER'),[('content_uploads[]',f'Slide{i}.png','image/png',png) for i in range(21)],newpost)
check(status==303 and 'Vælg færre filer ad gangen' in admin.request(newpost)[2],'For mange filer uden JavaScript afvises sikkert')
check(before_files==sorted(str(p) for p in (site/'storage/uploads').rglob('*') if p.is_file()),'Ingen delvis lagring ved PHPs filgrænse')
# Content-modulet alene udleverer ikke gamle lokale contentbankfiler.
admin.post('/admin/kunder/1/moduler',{'modules[]':['content']},'/admin/kunder/1/moduler')
check(raw(client,'/fil/1')[0]==404,'Drive-content giver ikke direkte adgang til gamle bankfiler')
admin.post('/admin/kunder/1/moduler',{'modules[]':['agreement','contact','brand','content_plan','content','analytics']},'/admin/kunder/1/moduler')
# 4 og 5: badges, 5 MB og links på begge sider.
body=client.request('/kontakt')[2];key=re.search(r'name="request_key" value="([a-f0-9]+)"',body)[1]
status,h,data=multipart(client,'/kontakt',{'body':'Link https://example.test/?x=1&y=2 <script>test</script>','request_key':key},[('attachment[]','Stor.png','image/png',png+b'x'*(limit+1-len(png)))],'/kontakt')
check(status==303 and '5 MB' in client.request('/kontakt')[2],'Besked over 5 MB afvises med venlig fejl')
body=client.request('/kontakt')[2];key=re.search(r'name="request_key" value="([a-f0-9]+)"',body)[1]
status,h,data=multipart(client,'/kontakt',{'body':'Link https://example.test/?x=1&y=2 <script>test</script>','request_key':key},[('attachment[]','FemMB.png','image/png',png+b'x'*(limit-len(png)))],'/kontakt')
check(status==303,'Vedhæftning på præcis 5 MB accepteres')
body=client.request('/kontakt')[2];check('target="_blank" rel="noopener noreferrer nofollow"' in body and '&lt;script&gt;' in body,'Beskedlinks og escaping')
body=admin.request('/admin')[2];check('menu-badge' in body and 'ulæste beskeder' in body,'Admin ser ulæst badge i menu')
admin.request('/admin/beskeder/1');admin.request('/admin/beskeder/2');check('menu-badge' not in admin.request('/admin')[2],'Adminbadge skjules ved nul')
reply='/admin/beskeder/1';key=re.search(r'name="request_key" value="([a-f0-9]+)"',admin.request(reply)[2])[1]
admin.post(reply,{'body':'Svar https://example.test','request_key':key},reply)
check('menu-badge' in client.request('/')[2],'Kunden ser ulæst badge')
client.request('/kontakt');check('menu-badge' not in client.request('/')[2],'Kundebadge skjules efter læsning')
client.post('/contentplan/opslag/'+post_id+'/kommentar',{'body':'Kommentar https://example.test'},'/contentplan/opslag/'+post_id)
check('rel="noopener noreferrer nofollow"' in client.request('/contentplan/opslag/'+post_id)[2],'Opslagskommentar bruger linkhelper')
client.post('/content/shootplan/1/kommentar',{'body':'Shoot http://example.test'},'/content/shootplan/1')
check('rel="noopener noreferrer nofollow"' in client.request('/content/shootplan/1')[2],'Shootkommentar bruger samme helper')
print(f'{checks} HTTP-rettelseskontroller bestået.')
