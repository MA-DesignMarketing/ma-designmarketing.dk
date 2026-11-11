"""Kun en ny, isoleret lokal seed-database. Ændrer testkonti og opretter fiktive kunder."""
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

guest = Browser()
check(guest.request('/admin/kunder')[0] == 303, 'Gæst har ingen adminadgang')
admin, client1, client2 = Browser(), Browser(), Browser()
admin.seed_login('info@ma-designmarketing.dk', 'AdminFaseTo!2026', '/admin')
client1.seed_login('kunde1@example.test', 'KundeEnFaseTo!2026', '/')
client2.seed_login('kunde2@example.test', 'KundeToFaseTo!2026', '/')
status, headers, body = admin.request('/admin/kunder')
check(status == 200 and 'Studio Glød' in body and 'Form &amp; Farve' in body, 'Kundeliste')
check(client1.request('/admin/kunder')[0] == 403, 'Kunde kan ikke læse adminliste')
check(admin.request('/admin/kunder', {'name': 'Uden CSRF'})[0] == 419, 'Adminoprettelse kræver CSRF')
invalid = company_values(contact_email='ugyldig', auto_approve_hours='0')
status, headers, body = admin.post('/admin/kunder', invalid, '/admin/kunder/ny')
check(status == 303 and headers['Location'].endswith('/admin/kunder/ny'), 'Ugyldig kunde følger PRG')
status, headers, body = admin.request('/admin/kunder/ny')
check('Tjek felterne' in body and 'value="Fase 2 &lt;b&gt;Testkunde&lt;/b&gt;"' in body, 'Formfejl og escaped gamle værdier')
values = company_values()
values['modules[]'] = ['agreement', 'contact']
status, headers, body = admin.post('/admin/kunder', values, '/admin/kunder/ny')
check(status == 303, 'Kunde oprettet')
company_path = re.search(r'(/admin/kunder/[0-9]+)/brugere$', headers['Location'])[1]
status, headers, body = admin.request(company_path + '/brugere')
check(status == 200 and 'Kunden har ingen brugere endnu' in body, 'Opret bruger efter kunde')
new_user = {'name': 'Kunde <script>alert(1)</script>', 'email': 'phase2-user@example.test', 'active': '1', 'role': 'admin', 'company_id': '1'}
status, headers, body = admin.post(company_path + '/brugere', new_user, company_path + '/brugere')
check(status == 303, 'Kundebruger oprettet')
status, headers, body = admin.request(company_path + '/brugere')
check('Brugeren er oprettet' in body and '&lt;script&gt;alert(1)&lt;/script&gt;' in body and '<script>alert(1)' not in body, 'Bruger og escaped navn')
user_id = re.search(re.escape(company_path) + r'/brugere/([0-9]+)"', body)[1]
user_path = company_path + '/brugere/' + user_id
mail = mail_path.read_text()
check('Subject: =?UTF-8?B?' in mail and 'charset=UTF-8' in mail and 'Velkommen i din kundeportal' in mail, 'Velkomstmail via central Mailer')
token = re.findall(r'/nulstil/([a-f0-9]{64})', mail)[-1]
mail_count = len(mail)
status, headers, body = admin.post(user_path + '/velkomst', {}, company_path + '/brugere')
check(status == 303 and len(mail_path.read_text()) == mail_count, 'Genudsendelse begrænses uden ekstra mail')
customer = Browser()
t = customer.token('/nulstil/' + token)
status, headers, body = customer.request('/nulstil/' + token, {'_token': t, 'password': 'EgenKundeKode!2026', 'password_confirmation': 'EgenKundeKode!2026'})
check(status == 303 and headers['Location'].endswith('/login'), 'Velkomstlink vælger adgangskode')
check(customer.request('/nulstil/' + token)[0] == 303, 'Velkomstlink kan ikke genbruges')
status, headers, body = customer.login('phase2-user@example.test', 'EgenKundeKode!2026')
check(status == 303 and headers['Location'] == base + '/', 'Ny bruger er kunde trods manipuleret rolle')
status, headers, body = customer.request('/?company_id=1')
check('Fase 2 &lt;b&gt;Testkunde&lt;/b&gt;' in body and 'Studio Glød' not in body, 'Kundens ejer fra session, ikke query')
check(base + '/aftale"' in body and base + '/brand"' not in body, 'Kun valgte moduler i ny kundes menu')
check(customer.request('/brand')[0] == 404, 'Direkte link til deaktiveret modul afvises')
check(customer.request('/admin')[0] == 403, 'Kunden har ingen adminrolle')
check(customer.post('/admin/se-som/1', {}, '/')[0] == 403, 'Kunde kan ikke starte preview')
check(customer.post('/admin/stop-visning', {}, '/')[0] == 403, 'Kunde kan ikke stoppe en adminvisning')
for path in [company_path + '/brugere/2', company_path + '/brugere/1', company_path + '/brugere/2/velkomst']:
    check(admin.post(path, {'name': 'Forkert kunde', 'email': 'forkert@example.test'}, company_path + '/brugere')[0] == 404, 'Adminbrugerhandling kontrollerer valgt ejer ' + path)
status, headers, body = admin.post(company_path + '/brugere', {'name': 'Dublet', 'email': 'PHASE2-USER@EXAMPLE.TEST', 'active': '1'}, company_path + '/brugere')
check(status == 303, 'Dublet følger PRG')
check('bruges allerede' in admin.request(company_path + '/brugere')[2], 'Unik e-mail håndteres venligt')

# Preview: samme klientkontekst og navigation, men den reelle adminidentitet bevares.
old_sid = admin.sid()
status, headers, body = admin.post('/admin/se-som/' + company_path.split('/')[-1], {}, company_path)
check(status == 303 and headers['Location'] == base + '/' and admin.sid() != old_sid, 'Preview starter og roterer session')
status, headers, body = admin.request('/')
check('Du ser som kunde:' in body and 'Kun læsning' in body and '&lt;script&gt;alert(1)&lt;/script&gt;' in body, 'Preview viser kunde og tydelig bjælke')
check(base + '/brand"' not in body and base + '/aftale"' in body, 'Preview har kundens moduler')
check(admin.request('/brand')[0] == 404, 'Preview respekterer modulkontrol')
status, headers, body = admin.request('/konto')
check(status == 200 and 'name="password"' not in body and 'phase2-user@example.test' in body, 'Kontovisning er kundens og uden skriveformular')
status, headers, body = admin.request('/admin/kunder')
check(status == 403 and 'Tilbage til admin' in body, 'Adminruter afvist i preview med vej tilbage')
t = admin.token('/')
mail_before = mail_path.read_text()
for path in ['/konto', '/glemt-adgangskode', '/login', '/nulstil/' + token, '/admin/kunder', company_path, company_path + '/moduler', company_path + '/brugere', user_path + '/velkomst', '/contentplan/opslag/1']:
    status, headers, body = admin.request(path, {'_token': t, 'name': 'SKULLE IKKE GEMMES', 'email': 'skriv@example.test', 'modules[]': ['brand'], 'current_password': 'AdminFaseTo!2026', 'password': 'UlovligtSkift!2026', 'password_confirmation': 'UlovligtSkift!2026'})
    check(status == 403, 'Global læsebeskyttelse ' + path)
check(admin.request(company_path, method='DELETE')[0] == 403, 'DELETE afvises i preview')
check(admin.request(company_path, method='PUT')[0] == 403, 'PUT afvises i preview')
check(mail_path.read_text() == mail_before, 'Preview sender ingen mail')
check(admin.request('/admin/stop-visning', {'_token': 'forkert'})[0] == 419, 'Afslut preview kræver CSRF')
check('Du ser som kunde:' in admin.request('/')[2], 'Forkert stop-token afslutter ikke preview')
old_sid = admin.sid()
status, headers, body = admin.request('/admin/stop-visning', {'_token': t})
check(status == 303 and headers['Location'] == base + company_path and admin.sid() != old_sid, 'Tilbage til samme kunde og nyt sessions-id')
check(admin.request('/admin')[0] == 200, 'Reel adminadgang er bevaret')
check('SKULLE IKKE GEMMES' not in admin.request(company_path)[2], 'Blokeret preview-ændring er ikke gemt')

# Moduler ændres på en allerede indlogget kundes næste request.
status, headers, body = admin.post(company_path + '/moduler', {'modules[]': ['agreement', 'brand']}, company_path + '/moduler')
check(status == 303, 'Modulændring gemt')
body = customer.request('/')[2]
check(base + '/brand"' in body and base + '/kontakt"' not in body, 'Kundemenu opdateres uden nyt login')
check(customer.request('/kontakt')[0] == 404 and customer.request('/brand')[0] == 200, 'Serverkontrol følger modulændringen')
admin.post(company_path + '/moduler', {}, company_path + '/moduler')
body = customer.request('/')[2]
check(base + '/aftale"' not in body and 'Dit overblik' in body, 'Overblik består med alle moduler slået fra')
admin.post(company_path + '/moduler', {'modules[]': ['admin']}, company_path + '/moduler')
check('Vælg modulerne' in admin.request(company_path + '/moduler')[2], 'Ukendt modul afvises')
admin.post(company_path + '/moduler', {'modules[]': ['agreement', 'contact']}, company_path + '/moduler')
check('href="' + base + '/brand"' in client1.request('/')[2], 'Anden kundes moduler er uberørt')

# Redigering og inaktive brugere/kunder.
status, headers, body = admin.post(user_path, {'name': 'Opdateret bruger', 'email': 'phase2-updated@example.test'}, company_path + '/brugere')
check(status == 303, 'Kundebruger redigeres/deaktiveres')
check(customer.request('/')[0] == 303, 'Deaktivering lukker eksisterende kundesession')
status, headers, body = admin.post(user_path + '/velkomst', {}, company_path + '/brugere')
check(status == 303 and 'inaktiv' in admin.request(company_path + '/brugere')[2], 'Ingen invitation til inaktiv bruger')
# Preview virker også med en virksomhed uden aktive brugere.
admin.post('/admin/se-som/' + company_path.split('/')[-1], {}, company_path)
status, headers, body = admin.request('/')
check(status == 200 and 'Hej Fase 2 &lt;b&gt;Testkunde&lt;/b&gt;' in body, 'Preview uden aktiv bruger viser virksomhedskontekst')
admin.post('/admin/stop-visning', {}, '/')
admin.post(user_path, {'name': 'Opdateret bruger', 'email': 'phase2-updated@example.test', 'active': '1'}, company_path + '/brugere')
status, headers, body = customer.login('phase2-updated@example.test', 'EgenKundeKode!2026')
check(status == 303 and headers['Location'] == base + '/', 'Genaktiveret bruger logger ind med ny e-mail')
status, headers, body = admin.post(company_path, company_values(active='', auto_approve_hours='72'), company_path)
check(status == 303 and 'value="72"' in admin.request(company_path)[2], 'Virksomhed og godkendelsestimer redigeres')
check(customer.request('/')[0] == 303, 'Inaktiv virksomhed lukker kundeadgang')
status, headers, body = admin.post('/admin/se-som/' + company_path.split('/')[-1], {}, company_path)
check(status == 303 and headers['Location'] == base + company_path, 'Inaktiv virksomhed kan ikke åbnes i preview')
check('Aktivér kunden' in admin.request(company_path)[2], 'Dansk besked for inaktiv preview')
mail_before = mail_path.read_text()
admin.post(company_path + '/brugere', {'name': 'Klargjort bruger', 'email': 'phase2-inactive-company@example.test', 'active': '1'}, company_path + '/brugere')
check(mail_path.read_text() == mail_before, 'Ingen mail ved oprettelse hos inaktiv virksomhed')
admin.post(company_path, company_values(auto_approve_hours='72'), company_path)
status, headers, body = customer.login('phase2-updated@example.test', 'EgenKundeKode!2026')
check(status == 303 and headers['Location'] == base + '/', 'Genaktiveret virksomhed giver adgang igen')
# Moduler og brugerændringer må aldrig ændre den anden testkunde.
check('Mikkel' in client2.request('/')[2] and client2.request('/brand')[0] == 404, 'Anden kundes adgang og data er uberørt')
print(str(checks) + ' fase 2-HTTP-tjek bestået. Alle mails er kun opsamlet lokalt.')
