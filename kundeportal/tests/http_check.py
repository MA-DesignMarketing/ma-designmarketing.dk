from urllib.request import build_opener, HTTPCookieProcessor, HTTPRedirectHandler, Request
from urllib.error import HTTPError
from urllib.parse import urlencode
from http.cookiejar import CookieJar
from pathlib import Path
import re
import argparse
parser=argparse.ArgumentParser(description='Test mod en NY, ISOLERET seed-database. Ændrer alle tre testkontiers koder og blokerer test-IP midlertidigt.')
parser.add_argument('--base-url',required=True)
parser.add_argument('--mail-file',required=True,help='Lokal sendmail-capture-fil, aldrig rigtig mailafsendelse')
parser.add_argument('--confirm-isolated-test',action='store_true',required=True)
args=parser.parse_args()
base=args.base_url.rstrip('/')
if not base.startswith(('http://localhost:', 'http://127.0.0.1:')):
 raise SystemExit('HTTP-testen må kun køres lokalt.')
checks=0
class NoRedirect(HTTPRedirectHandler):
 def redirect_request(self,*args,**kwargs): return None
class Browser:
 def __init__(self):
  self.jar=CookieJar(); self.open=build_opener(HTTPCookieProcessor(self.jar),NoRedirect())
 def request(self,path,data=None):
  req=Request(base+path, data=urlencode(data).encode() if data is not None else None)
  try: response=self.open.open(req)
  except HTTPError as e: response=e
  return response.code,response.headers,response.read().decode()
 def token(self,path='/login'):
  status,h,body=self.request(path); check(status==200,'GET '+path)
  m=re.search(r'name="_token" value="([a-f0-9]{64})"',body)
  check(m is not None,'CSRF-felt '+path)
  return m[1]
 def sid(self): return next((c.value for c in self.jar if c.name.startswith('ma_portal')),None)
def check(value,label):
 global checks
 if not value: raise AssertionError(label)
 checks+=1

guest=Browser()
status,h,b=guest.request('/');cookie_header=h['Set-Cookie'];check(status==303 and h['Location']==base+'/login','Gæst sendes til login')
status,h,b=guest.request('/login');check(status==200,'Login vises');check('HttpOnly' in cookie_header and 'SameSite=Lax' in cookie_header,'Cookie flags')
check(h['Cache-Control']=='no-store, private' and h['Referrer-Policy']=='no-referrer','Private headers')
check(guest.request('/login',{'email':'x','password':'x'})[0]==419,'POST uden CSRF')
check(guest.request('/logout')[0]==405,'Logout kun POST')
check(guest.request('/missing')[0]==404,'Ukendt side 404')
accounts=[('info@ma-designmarketing.dk','AdminNyKode!2026','/admin','Emma'),('kunde1@example.test','KundeEtNy!2026','/','Studio Glød'),('kunde2@example.test','KundeToNy!2026','/','Form &amp; Farve')]
browsers=[]
for email,password,destination,label in accounts:
 browser=Browser();t=browser.token();old=browser.sid()
 status,h,b=browser.request('/login',{'_token':t,'email':email,'password':'SkiftMig!2026'})
 check(status==303 and h['Location']==base+'/konto','Tvunget adgangskodeskift '+email)
 check(browser.sid()!=old,'Session-id roteres '+email)
 status,h,b=browser.request(destination);check(status==303 and h['Location']==base+'/konto','Andre sider blokeret ved midlertidig kode')
 t=browser.token('/konto')
 status,h,b=browser.request('/konto',{'_token':t,'current_password':'SkiftMig!2026','password':password,'password_confirmation':password})
 check(status==303 and h['Location']==base+'/login','Skift kode PRG')
 t=browser.token()
 status,h,b=browser.request('/login',{'_token':t,'email':email,'password':password})
 check(status==303 and h['Location']==base+destination,'Rolle-redirect '+email)
 status,h,b=browser.request(destination);check(status==200 and label in b,'Egen forside '+email)
 if destination=='/':
  check(browser.request('/admin')[0]==403,'Kunde kan ikke åbne admin')
  if email=='kunde2@example.test':
   check('href="'+base+'/brand"' not in b and 'href="'+base+'/aftale"' in b,'Kun aktiverede links')
   check(browser.request('/brand')[0]==404,'Deaktiveret modul blokeres')
   check('Studio Glød' not in b,'Anden kundes navn ikke synligt')
  else:
   check(browser.request('/brand')[0]==200,'Aktiveret modul virker')
 browsers.append(browser)

reset=Browser();t=reset.token('/glemt-adgangskode')
status,h,b=reset.request('/glemt-adgangskode',{'_token':t,'email':'kunde1@example.test'})
check(status==303,'Reset mail PRG')
mail=Path(args.mail_file).read_text()
check('Subject: =?UTF-8?B?' in mail and 'charset=UTF-8' in mail,'Mail UTF-8 og kodet emne')
token=re.search(r'/nulstil/([a-f0-9]{64})',mail)[1]
status,h,b=reset.request('/nulstil/'+('0'*64));check(status==303 and h['Location'].endswith('/glemt-adgangskode'),'Ukendt token afvises')
t=reset.token('/nulstil/'+token)
status,h,b=reset.request('/nulstil/'+token,{'_token':t,'password':'NyResetKode!2026','password_confirmation':'NyResetKode!2026'})
check(status==303 and h['Location']==base+'/login','Token nulstiller kode')
status,h,b=reset.request('/nulstil/'+token);check(status==303 and h['Location'].endswith('/glemt-adgangskode'),'Token er engangsbrug')
status,h,b=browsers[1].request('/');check(status==303 and h['Location']==base+'/login','Reset invaliderer tidligere login')
t=reset.token();status,h,b=reset.request('/login',{'_token':t,'email':'kunde1@example.test','password':'NyResetKode!2026'});check(status==303 and h['Location']==base+'/','Login med resetkode')
t=reset.token('/konto');status,h,b=reset.request('/logout',{'_token':t});check(status==303 and h['Location'].endswith('/login'),'Logout PRG');check(reset.request('/')[0]==303,'Logout mister adgang')
limiter=Browser();t=limiter.token()
for i in range(5):
 status,h,b=limiter.request('/login',{'_token':t,'email':'ukendt'+str(i)+'@example.test','password':'ForkertKode!2026'});check(status==303,'Fejlforsøg '+str(i+1))
status,h,b=limiter.request('/login',{'_token':t,'email':'info@ma-designmarketing.dk','password':'AdminNyKode!2026'})
check(status==303 and h['Location']==base+'/login','Sjette forsøg fra samme IP blokeres')
status,h,b=limiter.request('/login');check('Vent 15 minutter' in b,'Dansk rate limit besked')
print(str(checks)+' HTTP-tjek bestået. Testmails er kun fanget lokalt.')
