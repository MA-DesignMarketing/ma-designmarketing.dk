"""Fase 7: Frisk isoleret seed-database med lokal mailopsamling. Tester Brand."""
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



admin,client,other=Browser(),Browser(),Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminBrand!2026','/admin')
client.seed_login('kunde1@example.test','KundeBrand!2026','/')
other.seed_login('kunde2@example.test','DesignBrand!2026','/')
path='/admin/kunder/1/brand'
def version(body):return re.search(r'name="version" value="([0-9]+)"',body)[1]
def send(section,data,owner='1'):
    page='/admin/kunder/'+owner+'/brand'
    v=version(admin.request(page)[2]);data=dict(data);data.setdefault('version',v)
    result=admin.post(page+'/'+section,data,page)
    check(result[0]==303,'PRG '+section)
    return result

def item_id(kind,name):
    body=admin.request(path)[2]
    for form in re.findall(r'<form\b.*?</form>',body,re.S):
        if 'value="'+name+'"' in form and '/brand/'+kind+'"' in form:
            return re.search(r'name="item_id" value="([0-9]+)"',form)[1]
    raise AssertionError('Finder '+name)

status,h,body=client.request('/brand')
check(status==200 and all(label in body for label in ['Brandanalyse','Konkurrentanalyse','Målgruppe','Tone of voice','Personaer','Content pillars','Hashtag-sæt','Brandmaterialer']),'Alle branddele vises')
check('Brandfarve.png' in body and 'Designfarve.png' not in body,'Kun egne brandfiler')
check('type="submit"' not in body.replace('type="submit">Log ud',''),'Ingen brandredigering hos kunden')
check(other.request('/brand')[0]==404,'Brand kræver modul')
check(client.request(path)[0]==403,'Kun admin kan redigere')
check(client.post(path+'/profile',{},'/brand')[0]==403,'Kunde kan ikke skrive')
check(admin.request(path+'/profile',{})[0]==419,'CSRF kræves')
profile={key:'Brand <script>alert(1)</script>\nNy linje' for key in ['brand_analysis','competitor_analysis','target_audience','tone_of_voice','dos','donts']}
stale=version(admin.request(path)[2]);send('profile',profile)
body=client.request('/brand')[2]
check('&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)</script>' not in body,'Brandprofil escapes')
send('profile',dict(profile,brand_analysis='Forældet',version=stale))
check('ændret siden' in admin.request(path)[2],'Forældet version afvises')
check('Forældet' not in client.request('/brand')[2],'Gemt brand overskrives ikke')
# Personaer
person={'name':'Brandpersona','description':'Persona <b>tekst</b>','sort_order':'-2'}
send('personas',person);pid=item_id('personas','Brandpersona')
check('Brandpersona' in client.request('/brand')[2],'Ny persona rulles ud')
send('personas',dict(person,item_id=pid,name='Brandpersona redigeret'))
check('Brandpersona redigeret' in client.request('/brand')[2],'Persona opdateres')
send('personas',dict(person,item_id=pid),owner='2')
check('findes ikke hos denne kunde' in admin.request('/admin/kunder/2/brand')[2],'Fremmed persona afvises')
# Pillars og hashtags
pillar={'name':'Ny brandpillar','description':'Viden','sort_order':'-1','color':'#123456'}
send('pillars',pillar);pillar_id=item_id('pillars','Ny brandpillar')
body=client.request('/brand')[2];check('fill="#123456"' in body,'Pillarfarve vises via SVG')
send('pillars',dict(pillar,item_id=pillar_id,color='red;alert(1)'))
check('Vælg en farve' in admin.request(path)[2],'Ugyldig farve afvises')
tags={'name':'Brandtags','hashtags':'#test #brand <b>tekst</b>','pillar_id':pillar_id}
send('hashtag_sets',tags);tags_id=item_id('hashtag_sets','Brandtags')
body=client.request('/brand')[2];check('Brandtags' in body and '#test #brand &lt;b&gt;tekst&lt;/b&gt;' in body and 'Tilknyttet pillar: Ny brandpillar' in body,'Hashtag-sæt med egen pillar')
send('pillars',{'item_id':pillar_id,'action':'delete'})
check('bruges på opslag eller hashtag-sæt' in admin.request(path)[2],'Tilknyttet pillar kan ikke slettes')
send('pillars',{'item_id':'1','action':'delete'})
check('bruges på opslag eller hashtag-sæt' in admin.request(path)[2],'Pillar med eksisterende opslag bevares')
send('hashtag_sets',dict(tags,item_id=tags_id,pillar_id=''))
send('pillars',{'item_id':pillar_id,'action':'delete'})
check('Ny brandpillar' not in client.request('/brand')[2],'Frigivet pillar slettes')
send('hashtag_sets',{'item_id':tags_id,'action':'delete'})
send('personas',{'item_id':pid,'action':'delete'})
body=client.request('/brand')[2];check('Brandtags' not in body and 'Brandpersona redigeret' not in body,'Persona og hashtags slettes')
# Brandfiler virker uden Content-modulet.
admin.post('/admin/kunder/1/moduler',{'modules[]':['brand']},'/admin/kunder/1/moduler')
check('Brandfarve.png' in client.request('/brand')[2],'Brand uden Content')
def file_request(browser,url):
    try:r=browser.opener.open(base+url)
    except HTTPError as e:r=e
    data=r.read();return r.code,r.headers,data
status,h,data=file_request(client,'/fil/3?download=1')
check(status==200 and h['Content-Disposition'].startswith('attachment') and h['Content-Type'].startswith('image/'),'Beskyttet branddownload')
check(file_request(client,'/fil/1')[0]==404,'Ikke-brandfil kræver andet modul')
send('assets',{'item_id':'1','is_brand_asset':'1'})
check(file_request(client,'/fil/1')[0]==200,'Egen fil markeres fra admin')
send('assets',{'item_id':'4','is_brand_asset':'1'})
check('tilhøre denne kunde' in admin.request(path)[2],'Anden kundes filmarkering afvises')
check(file_request(client,'/fil/4')[0]==404,'Anden kundes direkte fil afvises')
send('assets',{'item_id':'1','is_brand_asset':'0'})
check(file_request(client,'/fil/1')[0]==404,'Fjernet brandmarkering spærrer fil')
# Private mapper overtrumfer brandmarkering.
folder='/admin/kunder/1/content/mappe/4'
body=admin.request(folder)[2]
admin.post(folder,{'name':'Brandmaterialer','shoot_plan_id':'','sort_order':'3','version':version(body)},folder)
check('Brandfarve.png' not in client.request('/brand')[2] and file_request(client,'/fil/3')[0]==404,'Privat mappe skjuler brandnavn og fil')
body=admin.request(folder)[2]
admin.post(folder,{'name':'Brandmaterialer','shoot_plan_id':'','sort_order':'3','shared':'1','version':version(body)},folder)
check('Brandfarve.png' in client.request('/brand')[2] and file_request(client,'/fil/3')[0]==200,'Deling udruller brandfil')
# Preview er læsning.
admin.post('/admin/se-som/1',{},'/admin/kunder/1')
check(admin.request('/brand')[0]==200,'Preview viser eget brand')
check(admin.post(path+'/profile',profile,'/brand')[0]==403,'Preview kan ikke gemme brand')
admin.post('/admin/stop-visning',{},'/brand')
admin.post('/admin/kunder/1/moduler',{'modules[]':[]},'/admin/kunder/1/moduler')
check(client.request('/brand')[0]==404 and file_request(client,'/fil/3')[0]==404,'Modul fra spærrer side og filer')
# Brand kan tilføjes til en anden kunde uden at give adgang til den første.
admin.post('/admin/kunder/2/moduler',{'modules[]':['brand']},'/admin/kunder/2/moduler')
body=other.request('/brand')[2]
check('Farverig designvirksomhed' in body and 'Brand &lt;script&gt;' not in body,'Anden kunde ser kun sin egen profil')
check('Der er ikke tilføjet noget her endnu.' in body,'Tomme lister har hjælpetekst')
check(file_request(other,'/fil/3')[0]==404 and file_request(other,'/fil/4')[0]==200,'Branddownloads isoleret mellem kunder')
print(f'{checks} fase 7-HTTP-kontroller bestået.')
