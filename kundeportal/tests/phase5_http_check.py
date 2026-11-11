"""Fase 5: Ny isoleret seed-database, migration 005, lokal mail-capture. Admin-only uploads."""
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
parser.add_argument('--site-root',required=True,help='Absolut sti til den isolerede testkopi, ikke den normale portal')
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
import base64,secrets,html
site=Path(args.site_root).resolve()
if 'tmp' not in site.parts or not (site/'config/config.php').is_file():
    raise SystemExit('Brug en separat portal-kopi under en tempmappe.')
now=datetime.now(ZoneInfo('Europe/Copenhagen'));future=(now+timedelta(days=8)).strftime('%Y-%m-%dT%H:%M')
png=(site/'database/fixtures/1/11111111111111111111111111111111.png').read_bytes()
gif=base64.b64decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7')
pdf=b'%PDF-1.4\n1 0 obj<< /Type /Catalog >>endobj\ntrailer<< /Root 1 0 R >>\n%%EOF\n'
def version(body):return re.search(r'name="version" value="([0-9]+)"',body)[1]
def file_ids(body):return re.findall(r'class="content-file-card" data-file-id="([0-9]+)"',body)
def disk_files():return sorted(str(p) for p in (site/'storage/uploads').rglob('*') if p.is_file())
def raw(browser,path,data,headers):
    try:r=browser.opener.open(Request(base+path,data=data,headers=headers))
    except HTTPError as e:r=e
    return r.code,r.headers,r.read()
def upload(browser,path,files,token_path,fields=None):
    values={'_token':browser.token(token_path),'file_count':str(len(files))}
    if fields:values.update(fields)
    boundary='ma-test-'+secrets.token_hex(12);parts=[]
    for key,value in values.items():
        parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="'+key+'"\r\n\r\n'+str(value)+'\r\n').encode())
    for filename,mime,content in files:
        parts.append(('--'+boundary+'\r\nContent-Disposition: form-data; name="files[]"; filename="'+filename+'"\r\nContent-Type: '+mime+'\r\n\r\n').encode()+content+b'\r\n')
    parts.append(('--'+boundary+'--\r\n').encode())
    status,h,body=raw(browser,path,b''.join(parts),{'Content-Type':'multipart/form-data; boundary='+boundary})
    return status,h,body.decode(errors='replace')
def plan_data(v='0',**changes):
    data={'title':'Shoot <b>fase 5</b>','shoot_date':future,'location':'Hos kunden','description':'Beskrivelse\n<script>tekst</script>','checklist':'Produkter frem\nKlargør lokalet','status':'draft','version':v};data.update(changes);return data
def folder_data(v='0',**changes):
    data={'name':'Mappe <b>fase 5</b>','shoot_plan_id':'','sort_order':'4','version':v};data.update(changes);return data
admin,client,other=Browser(),Browser(),Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminFaseFem!2026','/admin')
client.seed_login('kunde1@example.test','KundeEnFaseFem!2026','/')
other.seed_login('kunde2@example.test','KundeToFaseFem!2026','/')
status,h,body=client.request('/content');check(status==200 and 'Contentbank' in body and 'Shootplaner' in body,'Kundens contentoversigt')
check('type="file"' not in body and 'Opret mappe' not in body,'Kunden har ingen opret-/uploadfunktion')
check(other.request('/content')[0]==404,'Indhold kræver aktivt modul')
check(client.request('/content/mappe/3')[0]==404,'Anden kundes mappe afvises')
admin_base='/admin/kunder/1/content'
status,h,body=admin.post(admin_base+'/shootplan',plan_data(),admin_base+'/shootplan/ny')
check(status==303,'Admin opretter kladdeshootplan')
plan_path=re.search(r'(/admin/kunder/1/content/shootplan/[0-9]+)$',h['Location'])[1];plan_id=plan_path.split('/')[-1]
check(client.request('/content/shootplan/'+plan_id)[0]==404,'Kladdeplan kan ikke åbnes direkte')
status,h,body=admin.post(admin_base+'/mappe',folder_data(shoot_plan_id=plan_id),admin_base+'/mappe/ny')
check(status==303,'Admin opretter mappe i kladde')
folder_path=re.search(r'(/admin/kunder/1/content/mappe/[0-9]+)$',h['Location'])[1];folder_id=folder_path.split('/')[-1];upload_path=folder_path+'/upload'
check(client.request('/content/mappe/'+folder_id)[0]==404,'Kladdemappe er privat')
check('Mappe &lt;b&gt;fase 5&lt;/b&gt;' not in client.request('/content')[2],'Kladdemappe er ikke i kundelisten')
status,h,body=upload(admin,upload_path,[('Billede <b>.png','image/png',png),('Dokument.pdf','application/pdf',pdf)],folder_path)
check(status==303,'Multipart med flere filer følger PRG')
body=admin.request(folder_path)[2];ids=file_ids(body)
check(len(ids)==2 and 'Billede &lt;b&gt;.png' in body,'Begge filer er gemt og filnavn escapes')
cards=re.findall(r'data-file-id="([0-9]+)">(.*?)</article>',body,re.S)
image_id=next(i for i,card in cards if 'Billede &lt;b&gt;.png' in card);pdf_id=next(i for i,card in cards if 'Dokument.pdf' in card)
check(client.request('/fil/'+image_id)[0]==404,'Privat mappe blokerer direkte fil-link')
check(len([p for p in (site/'storage/uploads/1').iterdir() if re.match(r'^[a-f0-9]{32}\.png$',p.name)])>=4,'Tilfældige, sikre filnavne i storage')
check(not (site/'storage/uploads/1/Billede <b>.png').exists(),'Originalnavn bruges ikke som storage-sti')
baseline=disk_files();old_count=len(ids)
for filename,mime,content,label in [('falsk.png','image/png',b'<?php echo "bad"; ?>','Forfalsket MIME'),('fil.php','image/png',png,'PHP-endelse'),('stor.png','image/png',png+b'x'*4000,'For stor fil'),('tom.png','image/png',b'','Tom fil')]:
    status,h,body=upload(admin,upload_path,[(filename,mime,content)],folder_path)
    check(status==303,label+' afvises via PRG')
    body=admin.request(folder_path)[2]
    check(len(file_ids(body))==old_count and disk_files()==baseline,label+' efterlader hverken DB-fil eller diskfil')
status,h,body=upload(admin,upload_path,[('god.png','image/png',png),('daarlig.png','image/png',b'ikke et billede')],folder_path)
check(status==303 and len(file_ids(admin.request(folder_path)[2]))==old_count and disk_files()==baseline,'Én ugyldig fil afviser hele batchen')
status,h,body=upload(admin,upload_path,[('antal.png','image/png',png)],folder_path,{'file_count':'2'})
check(status==303 and len(file_ids(admin.request(folder_path)[2]))==old_count,'Afkortet filantal afvises uden delvis gemning')
status,h,body=upload(admin,upload_path,[(f'billede{i}.gif','image/gif',gif) for i in range(21)],folder_path)
check(status==303 and len(file_ids(admin.request(folder_path)[2]))==old_count and disk_files()==baseline,'PHP-afkortning over max_file_uploads giver ingen delvis gemning')
status,h,body=raw(admin,upload_path,b'x'*70000,{'Content-Type':'application/octet-stream'})
check(status==413 and 'for store' in body.decode(),'post_max_size giver dansk 413 før CSRF')
status,h,body=upload(client,upload_path,[('kunde.png','image/png',png)],'/content')
check(status==403 and disk_files()==baseline,'Kunden kan ikke uploade til adminrute')
check(client.post('/content/upload',{},'/content')[0] in [404,405],'Der findes ingen kundeuploadrute')
status,h,body=upload(admin,'/admin/kunder/2/content/mappe/'+folder_id+'/upload',[('fremmed.png','image/png',png)],'/admin/kunder/2/content')
check(status==404 and disk_files()==baseline,'Admin-upload har korrekt virksomhed/mappe-kontekst')
status,h,body=upload(admin,upload_path,[('Animation.gif','image/gif',gif),('Foto.jpg','image/jpeg',base64.b64decode('/9j/4AAQSkZJRgABAQEAYABgAAD//gA+Q1JFQVRPUjogZ2QtanBlZyB2MS4wICh1c2luZyBJSkcgSlBFRyB2ODApLCBkZWZhdWx0IHF1YWxpdHkK/9sAQwAIBgYHBgUIBwcHCQkICgwUDQwLCwwZEhMPFB0aHx4dGhwcICQuJyAiLCMcHCg3KSwwMTQ0NB8nOT04MjwuMzQy/9sAQwEJCQkMCwwYDQ0YMiEcITIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIyMjIy/8AAEQgAAgACAwEiAAIRAQMRAf/EAB8AAAEFAQEBAQEBAAAAAAAAAAABAgMEBQYHCAkKC//EALUQAAIBAwMCBAMFBQQEAAABfQECAwAEEQUSITFBBhNRYQcicRQygZGhCCNCscEVUtHwJDNicoIJChYXGBkaJSYnKCkqNDU2Nzg5OkNERUZHSElKU1RVVldYWVpjZGVmZ2hpanN0dXZ3eHl6g4SFhoeIiYqSk5SVlpeYmZqio6Slpqeoqaqys7S1tre4ubrCw8TFxsfIycrS09TV1tfY2drh4uPk5ebn6Onq8fLz9PX29/j5+v/EAB8BAAMBAQEBAQEBAQEAAAAAAAABAgMEBQYHCAkKC//EALURAAIBAgQEAwQHBQQEAAECdwABAgMRBAUhMQYSQVEHYXETIjKBCBRCkaGxwQkjM1LwFWJy0QoWJDThJfEXGBkaJicoKSo1Njc4OTpDREVGR0hJSlNUVVZXWFlaY2RlZmdoaWpzdHV2d3h5eoKDhIWGh4iJipKTlJWWl5iZmqKjpKWmp6ipqrKztLW2t7i5usLDxMXGx8jJytLT1NXW19jZ2uLj5OXm5+jp6vLz9PX29/j5+v/aAAwDAQACEQMRAD8A+f6KKKAP/9k=')),('Foto.webp','image/webp',base64.b64decode('UklGRiQAAABXRUJQVlA4IBgAAAAwAQCdASoCAAIAAUAmJaQAA3AA/v02aAA='))],folder_path)
check(status==303 and len(file_ids(admin.request(folder_path)[2]))==5,'GIF, JPEG og WEBP accepteres med faktisk MIME')
# Mappen deles, men er stadig afskærmet af kladdeplanen.
body=admin.request(folder_path)[2]
admin.post(folder_path,folder_data(version(body),shoot_plan_id=plan_id,shared='1'),folder_path)
check(client.request('/content/mappe/'+folder_id)[0]==404 and client.request('/fil/'+image_id)[0]==404,'Kladdeshootplan skjuler også delt mappe og filer')
# Et opslag må ikke lække det private materiale.
post_values={'title':'Med materiale fra shoot','pillar_id':'1','type':'post','publish_at':future,'caption':'Test','hashtags':'','status':'awaiting_approval','grid_file_id':image_id,'version':'0','file_ids[]':[image_id],'position_'+image_id:'1'}
status,h,body=admin.post('/admin/kunder/1/contentplan',post_values,'/admin/kunder/1/contentplan/ny')
post_id=h['Location'].split('/')[-1];post_path='/contentplan/opslag/'+post_id
body=client.request(post_path)[2]
check('/fil/'+image_id not in body and 'Billede &lt;b&gt;.png' not in body,'Privat materiale skjules også i opslagsdetaljer')
client.post(post_path+'/godkendelse',{'version':version(body),'action':'approve'},post_path)
check('Materialet er endnu ikke delt' in client.request(post_path)[2],'Kunden kan ikke godkende materiale, der endnu er privat')
# Udrulning sker ved adminens deling af planen.
body=admin.request(plan_path)[2];admin.post(plan_path,plan_data(version(body),status='shared'),plan_path)
body=client.request('/content')[2]
check('Mappe &lt;b&gt;fase 5&lt;/b&gt;' in body and 'Shoot &lt;b&gt;fase 5&lt;/b&gt;' in body,'Delt plan og mappe rulles ud til kunden')
body=client.request('/content/shootplan/'+plan_id)[2]
check('Produkter frem' in body and 'Klargør lokalet' in body and '&lt;script&gt;tekst&lt;/script&gt;' in body,'Shootdetaljer og tjekliste escapes')
check('id="comment-body"' in body,'Kunden kan kommentere delt plan')
client.post('/content/shootplan/'+plan_id+'/kommentar',{'body':'Vi er klar <script>tekst</script>'},'/content/shootplan/'+plan_id)
check('Vi er klar &lt;script&gt;tekst&lt;/script&gt;' in client.request('/content/shootplan/'+plan_id)[2],'Kundekommentar gemmes og escapes')
client.post('/content/shootplan/'+plan_id+'/kommentar',{'body':''},'/content/shootplan/'+plan_id)
check('Skriv en kommentar' in client.request('/content/shootplan/'+plan_id)[2],'Tom kommentar afvises')
admin.post(plan_path+'/kommentar',{'body':'Tak, vi ses.'},plan_path)
check('Tak, vi ses.' in client.request('/content/shootplan/'+plan_id)[2],'Admin svarer i samme tråd')
body=client.request('/content/mappe/'+folder_id)[2]
check('Brugt' in body and 'Ubrugt' in body and len(file_ids(body))==5,'Contentbank viser thumbnails, brugt og ubrugt')
response=client.opener.open(base+'/fil/'+image_id);check(response.code==200 and response.read()==png,'Kunden kan hente delt billede')
response=client.opener.open(base+'/fil/'+pdf_id);check(response.code==200 and 'attachment' in response.headers['Content-Disposition'],'PDF leveres kun som download')
check('type="file"' not in client.request('/content/mappe/'+folder_id)[2],'Delt kundemappe har stadig ingen upload')
body=client.request(post_path)[2];client.post(post_path+'/godkendelse',{'version':version(body),'action':'approve'},post_path)
check('Godkendt af Sofie' in client.request(post_path)[2],'Materiale kan godkendes efter udrulning')
check('Shoot &lt;b&gt;fase 5&lt;/b&gt;' in admin.request('/admin')[2],'Kommende shoot vises på dashboardet')
# Stale adminformular og fremmed plan.
body=admin.request(folder_path)[2];old_version=version(body)
admin.post(folder_path,folder_data(old_version,shoot_plan_id=plan_id,shared='1'),folder_path)
admin.post(folder_path,folder_data(old_version,name='Må ikke overskrive',shoot_plan_id=plan_id,shared='1'),folder_path)
check('Mappen er ændret' in admin.request(folder_path)[2],'Stale mappeformular afvises')
# Brug frisk formular efter forbrugt fejltilstand.
body=admin.request(folder_path)[2];admin.post(folder_path,folder_data(version(body),shoot_plan_id='999999',shared='1'),folder_path)
check('Vælg en shootplan hos denne kunde' in admin.request(folder_path)[2],'Fremmed/ukendt plan kan ikke tilknyttes')
# Tilbagetrækning lukker også gamle fil-links og metadata i contentplanen.
body=admin.request(folder_path)[2];admin.post(folder_path,folder_data(version(body),shoot_plan_id=plan_id),folder_path)
check(client.request('/fil/'+image_id)[0]==404 and client.request('/content/mappe/'+folder_id)[0]==404,'Admin kan trække materiale tilbage')
check('/fil/'+image_id not in client.request(post_path)[2],'Godkendt opslag lækker ikke tilbagetrukket materiale')
# Preview er rent læsende, også ved multipart.
admin.post('/admin/se-som/1',{},'/admin/kunder/1')
before=disk_files();body=admin.request('/content')[2]
check('Du ser som kunde:' in body and 'type="file"' not in body,'Preview har kundens læsevisning')
check(admin.request('/content/mappe/'+folder_id)[0]==404,'Preview respekterer privat mappe')
status,h,body=upload(admin,upload_path,[('preview.png','image/png',png)],'/content')
check(status==403 and disk_files()==before,'Preview kan ikke uploade')
check(admin.post('/content/shootplan/'+plan_id+'/kommentar',{'body':'Preview'},'/content')[0]==403,'Preview kan ikke kommentere')
admin.post('/admin/stop-visning',{},'/content')
# Afsluttede planer er fortsat læsbare, men kommentering afsluttes.
body=admin.request(plan_path)[2];admin.post(plan_path,plan_data(version(body),status='done'),plan_path)
body=client.request('/content/shootplan/'+plan_id)[2]
check('Shootet er afsluttet' in body and 'id="comment-body"' not in body and 'Vi er klar' in body,'Afsluttet plan bliver læsearkiv med tidligere kommentarer')
client.post('/content/shootplan/'+plan_id+'/kommentar',{'body':'Skal ikke gemmes'},'/content/shootplan/'+plan_id)
check('Skal ikke gemmes' not in client.request('/content/shootplan/'+plan_id)[2],'Afsluttet plan afviser nye kundekommentarer server-side')
check(other.request('/content/shootplan/'+plan_id)[0]==404,'Anden kunde har fortsat ingen adgang')
print(str(checks)+' fase 5-HTTP-/uploadtjek bestået. Kun isolerede filer og konti ændret.')
