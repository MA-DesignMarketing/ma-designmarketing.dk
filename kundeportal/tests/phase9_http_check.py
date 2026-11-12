"""Afsluttende headers og fejlsider mod isoleret testserver med error_fixture_router.php."""
import argparse
from urllib.request import Request, urlopen
from urllib.error import HTTPError
parser=argparse.ArgumentParser(description=__doc__)
parser.add_argument('--base-url',required=True)
parser.add_argument('--confirm-isolated-test',action='store_true',required=True)
args=parser.parse_args();base=args.base_url.rstrip('/')
if not base.startswith(('http://localhost:','http://127.0.0.1:')):raise SystemExit('Kun lokal, isoleret testserver.')
checks=0

def check(value,label):
    global checks
    if not value:raise AssertionError(label)
    checks+=1

def request(path,data=None,method=None):
    try:response=urlopen(Request(base+path,data=data,method=method))
    except HTTPError as error:response=error
    return response.code,response.headers,response.read().decode()

for path,code,data,method in [('/findes-ikke',404,None,None),('/logout',405,None,None),('/login',419,b'email=bad',None),('/login',405,None,'PUT'),('/_test/error',500,None,None),('/_test/fatal',500,None,None)]:
    status,headers,body=request(path,data,method)
    check(status==code,f'Status {code}: {path}')
    check('no-store' in headers.get('Cache-Control',''),'Ingen caching af fejlside')
    check(headers.get('X-Content-Type-Options')=='nosniff','nosniff')
    check(headers.get('X-Frame-Options')=='DENY','Framebeskyttelse')
    check(headers.get('Referrer-Policy')=='no-referrer','Ingen referrer')
    check("default-src 'self'" in headers.get('Content-Security-Policy',''),'CSP også på fejl')
    check('<html lang="da">' in body and 'app.css' in body,'Dansk design på fejlsider')
    check('PRIVATE_' not in body and 'Stack trace' not in body,'Ingen delvist output eller tekniske detaljer')
    if code==500:check('Fejlreference:' in body and 'Vi kunne ikke vise siden' in body,'Venlig serverfejl med reference')
    if code==405:check(bool(headers.get('Allow')),'405 angiver tilladte metoder')
status,headers,body=request('/login',b'x'*70000)
check(status==413 and 'for store' in body,'Uploadgrænse før CSRF')
print(f'{checks} fase 9-HTTP-kontroller bestået.')
