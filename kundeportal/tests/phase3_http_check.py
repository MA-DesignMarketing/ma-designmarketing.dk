"""Fase 3: Kun en ny lokal testdatabase med seed og migration 003. Mails skal fanges lokalt."""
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
now = datetime.now(ZoneInfo('Europe/Copenhagen'))
today = now.strftime('%Y-%m-%d')
def month_label(offset):
    number = now.year * 12 + now.month - 1 + offset
    year, m = divmod(number,12)
    return ['januar','februar','marts','april','maj','juni','juli','august','september','oktober','november','december'][m] + ' ' + str(year)
def meter_values(**changes):
    values = {'name':'Månedstimer','unit':'timer','quantity':'4,5','period':'monthly','rate':'750,50','source':'manual','warn_percent':'100','sort_order':'4','active':'1'}
    values.update(changes)
    return values
admin, client1, client2 = Browser(), Browser(), Browser()
admin.seed_login('info@ma-designmarketing.dk','AdminFaseTre!2026','/admin')
client1.seed_login('kunde1@example.test','KundeEnFaseTre!2026','/')
client2.seed_login('kunde2@example.test','KundeToFaseTre!2026','/')
status,h,body = client1.request('/')
check(status==200 and 'Opslag: 1 af 10 opslag' in body and 'Stories: 1 af 16 stories' in body,'SMM-kundens aktuelle bjælker')
for label in ['Til godkendelse','Næste udgivelse','Beskeder fra Emma','Seneste analyse','Dit brand','Dit content']:
    check(label in body,'Aktivt overblikskort '+label)
report_card=re.search(r'<h2>Seneste analyse</h2>(.*?)</section>',body,re.S)[1]
check(month_label(-1) in report_card and month_label(0) not in report_card,'Kun seneste publicerede analyse, ikke kladden')
status,h,body=client1.request('/aftale')
check(status==200 and 'Social Media Management' in body,'SMM-aftale')
for i in [1,2,3]: check(month_label(-i) in body,'Historik '+str(i)+' måneder tilbage')
status,h,body=client2.request('/')
check(status==200 and 'Klippekort: 14 af 20 timer' in body,'Designkunden har samlet 14 timer brugt')
for label in ['Til godkendelse','Næste udgivelse','Seneste analyse','Dit brand','Dit content']:
    check('<h2>'+label+'</h2>' not in body,'Inaktivt modul har intet kort '+label)
status,h,body=client2.request('/aftale')
check(status==200 and 'Design af kampagnegrafik' in body and '650 kr. pr. time' in body,'Klippekort viser log og sats')
check('usage-history' not in body,'Klippekort vises samlet uden månedshistorik')
check(client2.request('/aftale?company_id=1')[0]==200 and 'Social Media Management' not in client2.request('/aftale?company_id=1')[2],'Kunde-id i query giver ingen anden aftale')
for suffix in ['/aftale','/maalere','/timer']:
    check(client2.request('/admin/kunder/2'+suffix)[0]==403,'Kunde kan ikke læse admin '+suffix)
check(admin.request('/admin/kunder/2/aftale',{'title':'Ingen CSRF'})[0]==419,'Aftale kræver CSRF')
agreement={'title':'Designaftale <test>','description':'Beskrivelse\n<script>alert(1)</script>','task_overview':'Grafik og korrektur','terms_text':'20 timer efter aftale.','latest_invoice_url':'javascript:alert(1)','latest_invoice_label':'Din faktura'}
status,h,body=admin.post('/admin/kunder/2/aftale',agreement,'/admin/kunder/2/aftale')
check(status==303 and 'Brug en fuld http-' in admin.request('/admin/kunder/2/aftale')[2],'Usikkert fakturalink afvises')
agreement['latest_invoice_url']='https://example.test/faktura.pdf'
admin.post('/admin/kunder/2/aftale',agreement,'/admin/kunder/2/aftale')
body=client2.request('/aftale')[2]
check('Designaftale &lt;test&gt;' in body and '&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)' not in body,'Aftaletekster escapes og bevarer linjer')
check('href="https://example.test/faktura.pdf"' in body and 'Din faktura' in body,'Sikkert fakturalink vises')
check('Designaftale &lt;test&gt;' not in client1.request('/aftale')[2],'Anden kundes aftale er uberørt')
invalid=meter_values(quantity='0',warn_percent='101')
status,h,body=admin.post('/admin/kunder/2/maalere',invalid,'/admin/kunder/2/maalere/ny')
check(status==303 and h['Location'].endswith('/maalere/ny'),'Ugyldig måler følger PRG')
check('Skriv en positiv aftalt mængde' in admin.request('/admin/kunder/2/maalere/ny')[2],'Målervalidering')
admin.post('/admin/kunder/2/maalere',meter_values(),'/admin/kunder/2/maalere/ny')
body=admin.request('/admin/kunder/2/maalere')[2]
meter_ids=re.findall(r'/admin/kunder/2/maalere/([0-9]+)"',body)
new_meter=meter_ids[-1]
check('Månedstimer' in body,'Ny måler oprettet')
status,h,body=admin.post('/admin/kunder/2/timer',{'meter_id':new_meter,'entry_date':today,'description':'Månedens opgave <b>test</b>','amount':'1,25'},'/admin/kunder/2/timer')
check(status==303,'Manuel registrering følger PRG')
body=client2.request('/aftale')[2]
check('Månedstimer: 1,25 af 4,5 timer' in body and '750,50 kr.' in body and 'Månedens opgave &lt;b&gt;test&lt;/b&gt;' in body,'Ny manuel måler viser korrekt forbrug, sats og escaped log')
for i in [1,2,3]: check(month_label(-i) in body,'Manuel månedshistorik medtaget '+str(i))
for path in ['/admin/kunder/2/maalere/1','/admin/kunder/2/timer/999999999','/admin/kunder/1/timer/1']:
    check(admin.request(path)[0]==404,'Ejerskab/ukendt ID afvises '+path)
check(admin.post('/admin/kunder/1/timer/1/slet',{},'/admin/kunder/1/timer')[0]==404,'Fremmed registrering kan ikke slettes')
check(admin.post('/admin/kunder/2/timer',{'meter_id':'1','entry_date':today,'description':'Forkert kilde','amount':'1'},'/admin/kunder/2/timer')[0]==404,'Fremmed eller automatisk måler kan ikke modtage timer')
check(client2.post('/admin/kunder/2/timer',{'meter_id':'3','entry_date':today,'description':'Kunde må ikke skrive','amount':'1'},'/aftale')[0]==403,'Kunde kan ikke registrere timer')
mail_before=mail_path.read_text()
admin.post('/admin/kunder/2/timer',{'meter_id':'3','entry_date':today,'description':'Op til grænsen','amount':'1,5'},'/admin/kunder/2/timer')
check(mail_path.read_text()==mail_before,'Ingen advarsel før 80 procent')
admin.post('/admin/kunder/2/timer',{'meter_id':'3','entry_date':today,'description':'Advarselsgrænse nået','amount':'0,5'},'/admin/kunder/2/timer')
mail=mail_path.read_text()
check(mail.count('Subject:')==2,'Én advarselsmail til kunde og én til admin')
check('16 af 20 timer' in mail and 'kunde2@example.test' in mail and 'info@ma-designmarketing.dk' in mail,'Forbrug og korrekte modtagere i mail')
for page in ['/', '/aftale', '/aftale']:
    client2.request(page)
admin.request('/admin/kunder/2/maalere');admin.request('/admin/kunder/2/timer')
check(mail_path.read_text()==mail,'Genvisninger sender ikke dubletter')
body=admin.request('/admin/kunder/2/timer')[2]
entry_id=re.search(r'/admin/kunder/2/timer/([0-9]+)/slet"',body)[1]
# Nyeste dato/id står først på klippekortet i loggen.
admin.post('/admin/kunder/2/timer/'+entry_id,{'meter_id':'3','entry_date':today,'description':'Rettet opgave','amount':'0,75'},'/admin/kunder/2/timer/'+entry_id)
check('Klippekort: 16,25 af 20 timer' in client2.request('/aftale')[2],'Rettet registrering ændrer forbruget')
admin.post('/admin/kunder/2/timer/'+entry_id+'/slet',{},'/admin/kunder/2/timer')
check('Klippekort: 15,5 af 20 timer' in client2.request('/aftale')[2],'Sletning genberegner forbruget')
admin.post('/admin/kunder/2/timer',{'meter_id':'3','entry_date':today,'description':'Igen over grænsen','amount':'1'},'/admin/kunder/2/timer')
check(mail_path.read_text()==mail,'Grænse nået igen i samme periode giver ingen dublet')
# Inaktive målere vises ikke hos kunden og bevarer alle logge.
admin.post('/admin/kunder/2/maalere/'+new_meter,meter_values(active=''),'/admin/kunder/2/maalere/'+new_meter)
check('Månedstimer' not in client2.request('/aftale')[2],'Inaktiv måler er skjult hos kunden')
check('Månedens opgave' in admin.request('/admin/kunder/2/timer')[2],'Deaktivering bevarer log')
admin.post('/admin/kunder/2/maalere/'+new_meter,meter_values(),'/admin/kunder/2/maalere/'+new_meter)
# Preview må se de samme opgørelser, men hverken sende mail eller skrive timer/aftale/målere.
admin.post('/admin/se-som/2',{},'/admin/kunder/2')
body=admin.request('/aftale')[2]
check('Du ser som kunde:' in body and 'Klippekort: 16,5 af 20 timer' in body,'Preview viser korrekt kundeaftale og forbrug')
t=admin.token('/aftale')
for path,data in [('/admin/kunder/2/timer',{'meter_id':'3','amount':'100','entry_date':today,'description':'Må ikke gemmes'}),('/admin/kunder/2/aftale',agreement),('/admin/kunder/2/maalere',meter_values())]:
    data=dict(data);data['_token']=t
    check(admin.request(path,data)[0]==403,'Preview kan ikke skrive '+path)
check(mail_path.read_text()==mail,'Preview sender ingen advarselsmails')
admin.request('/admin/stop-visning',{'_token':t})
check('Klippekort: 16,5 af 20 timer' in client2.request('/aftale')[2],'Previewforsøg ændrede ikke forbruget')
admin.post('/admin/kunder/2/moduler',{'modules[]':['contact']},'/admin/kunder/2/moduler')
body=client2.request('/')[2]
check('Dit forbrug' not in body and client2.request('/aftale')[0]==404,'Aftalemodul styrer kort, forbrug og direkte rute')
admin.post('/admin/kunder/2/moduler',{'modules[]':['agreement','contact']},'/admin/kunder/2/moduler')
check(client2.request('/aftale')[0]==200,'Aftale kan aktiveres igen uden datatab')
print(str(checks)+' fase 3-HTTP-tjek bestået. Ingen rigtige mails sendt.')
