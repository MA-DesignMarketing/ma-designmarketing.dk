// Lokal Chrome-kontrol uden npm-afhængigheder. Brug kun isolerede testkonti.
import fs from 'node:fs';
const root = process.argv[2];
if (!root || !root.startsWith('/private/tmp/ma-portal-phase9-check')) throw new Error('Brug den isolerede fase 9-testmappe.');
const cookies = JSON.parse(fs.readFileSync(root + '/browser-cookies.json'));
const tabs = await (await fetch('http://localhost:18892/json/list')).json();
const target = tabs.find(tab => ['about:blank','http://localhost:18888/'].includes(tab.url)) || tabs.find(tab => tab.url.startsWith('http://localhost:18888/'));
if (!target) throw new Error('Opret en tom fane i den separate Chrome-testprofil.');
const socket = new WebSocket(target.webSocketDebuggerUrl);
await new Promise((resolve,reject) => { socket.onopen=resolve; socket.onerror=reject; });
let next=0; const pending=new Map(); const listeners=new Map(); let errors=[]; let documentStatus=null;
socket.onmessage=event => {
  const message=JSON.parse(event.data);
  if (message.id) { const callback=pending.get(message.id); if(callback){pending.delete(message.id);message.error?callback.reject(new Error(JSON.stringify(message.error))):callback.resolve(message.result);} }
  if (message.method==='Network.responseReceived' && message.params.type==='Document' && message.params.response.url.startsWith('http://localhost:18888/')) documentStatus=message.params.response.status;
  if (message.method==='Runtime.exceptionThrown') errors.push(message.params.exceptionDetails.text);
  const handlers=listeners.get(message.method); if(handlers){listeners.delete(message.method);for(const handler of handlers)handler(message.params);}
};
function call(method,params={}) { return new Promise((resolve,reject)=>{const id=++next;pending.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));}); }
function event(method) { return new Promise(resolve=>{const handlers=listeners.get(method)||[];handlers.push(resolve);listeners.set(method,handlers);}); }
async function evaluate(expression) { const result=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(result.exceptionDetails)throw new Error(JSON.stringify(result.exceptionDetails));return result.result.value; }
await call('Page.enable');await call('Runtime.enable');await call('Network.enable');await call('Page.bringToFront');
fs.mkdirSync(root+'/screenshots',{recursive:true});
const results=[];
const clientRoutes=['/','/aftale','/contentplan','/contentplan?visning=kalender','/contentplan/opslag/3','/content','/content/mappe/1','/content/shootplan/1','/analyse','/analyse/'+new Date(new Date().getFullYear(),new Date().getMonth()-1,1).toLocaleDateString('sv-SE').slice(0,7),'/brand','/kontakt','/konto'];
const adminRoutes=['/admin','/admin/kunder','/admin/kunder/1','/admin/kunder/1/brugere','/admin/kunder/1/moduler','/admin/kunder/1/aftale','/admin/kunder/1/maalere','/admin/kunder/1/timer','/admin/kunder/1/contentplan','/admin/kunder/1/contentplan/3','/admin/kunder/1/content','/admin/kunder/1/content/mappe/1','/admin/kunder/1/content/shootplan/1','/admin/kunder/1/analyse','/admin/kunder/1/brand','/admin/beskeder','/admin/beskeder/1'];
const emptyRoutes=['/','/aftale','/contentplan','/contentplan?visning=kalender','/content','/analyse','/brand','/kontakt'];
for(const [role,routes] of [['client',clientRoutes],['admin',adminRoutes],['empty',emptyRoutes],['guest',['/login','/glemt-adgangskode']]]){
 await call('Network.clearBrowserCookies');await call('Network.setCookies',{cookies:cookies[role]||[]});
 for(const width of [320,390,768,1440]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:width<=850});
  for(const path of routes){
   errors=[];documentStatus=null;const loaded=event('Page.loadEventFired');await call('Page.navigate',{url:'http://localhost:18888'+path});await loaded;
   await evaluate("Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,2000))])");
   const result=await evaluate(`(()=>({title:document.title,width:innerWidth,scrollWidth:document.documentElement.scrollWidth,missingLabels:[...document.querySelectorAll('input:not([type=hidden]),textarea,select')].filter(el=>!el.labels.length&&!el.getAttribute('aria-label')&&!el.getAttribute('aria-labelledby')).map(el=>el.id||el.name),missingAlt:document.querySelectorAll('img:not([alt])').length,main:document.querySelectorAll('main#main').length,lang:document.documentElement.lang,technicalError:document.body.innerText.includes('Stack trace:'),fontLoaded:document.fonts.check('15px Montserrat')}))()`);
   result.status=documentStatus;result.role=role;result.path=path;result.errors=errors;results.push(result);
   if(width===390&&((role==='client'&&['/','/brand','/kontakt','/contentplan?visning=kalender'].includes(path))||(role==='admin'&&['/admin/kunder/1/contentplan','/admin/kunder/1/brand'].includes(path)))){
    const shot=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(root+'/screenshots/'+role+'-'+path.replace(/\W+/g,'-')+'.png',Buffer.from(shot.data,'base64'));
   }
  }
 }
}
const interactions=[];
const check=(value,label)=>{if(!value)throw new Error(label);interactions.push(label);};
async function navigate(path){const loaded=event('Page.loadEventFired');await call('Page.navigate',{url:'http://localhost:18888'+path});await loaded;}
async function keyPress(key,code,keyCode){await call('Input.dispatchKeyEvent',{type:'keyDown',key,code,windowsVirtualKeyCode:keyCode,text:key==='Enter'?'\r':'',unmodifiedText:key==='Enter'?'\r':''});await call('Input.dispatchKeyEvent',{type:'keyUp',key,code,windowsVirtualKeyCode:keyCode});}
await call('Network.clearBrowserCookies');await call('Network.setCookies',{cookies:cookies.client});
await call('Emulation.setDeviceMetricsOverride',{width:390,height:900,deviceScaleFactor:1,mobile:true});
await navigate('/brand');
check(await evaluate("getComputedStyle(document.querySelector('#portal-menu')).display==='none'"),'Mobilmenu er lukket ved start');
await evaluate("document.querySelector('.menu-toggle').focus()");await keyPress('Enter','Enter',13);
check(await evaluate("document.querySelector('.menu-toggle').getAttribute('aria-expanded')==='true' && getComputedStyle(document.querySelector('#portal-menu')).display==='flex'"),'Enter åbner menu med korrekt ARIA');
await keyPress('Tab','Tab',9);check(await evaluate("document.querySelector('#portal-menu').contains(document.activeElement)"),'Tab flytter fokus ind i menu');
await keyPress('Escape','Escape',27);check(await evaluate("document.activeElement.matches('.menu-toggle')&&document.querySelector('.menu-toggle').getAttribute('aria-expanded')==='false'"),'Escape lukker menu og gendanner fokus');
await keyPress('Enter','Enter',13);await keyPress('Escape','Escape',27);
check(await evaluate("document.querySelector('.menu-toggle').getAttribute('aria-expanded')==='false'"),'Escape virker også på menuknappen');
await navigate('/contentplan/opslag/3');
check(await evaluate("document.querySelector('#portal-menu a[href$=contentplan]').getAttribute('aria-current')==='page'"),'Underside fremhæver aktivt modul');
await navigate('/brand');await keyPress('Tab','Tab',9);
check(await evaluate("document.activeElement.matches('.skip-link')"),'Første Tab finder spring til indhold');
await keyPress('Enter','Enter',13);check(await evaluate("document.activeElement.id==='main'"),'Springlink flytter fokus til hovedindhold');
await call('Emulation.setScriptExecutionDisabled',{value:true});await navigate('/brand');
check(await evaluate("getComputedStyle(document.querySelector('#portal-menu')).display==='flex'&&getComputedStyle(document.querySelector('.menu-toggle')).display==='none'"),'Uden JavaScript er navigationen tilgængelig');
await call('Emulation.setScriptExecutionDisabled',{value:false});await navigate('/kontakt');
const submitted=event('Page.loadEventFired');await evaluate("(()=>{const form=document.querySelector('form[enctype]');form.noValidate=true;form.querySelector('textarea').value='';form.requestSubmit();})()");await submitted;
check(await evaluate("document.activeElement.matches('[data-form-errors]')"),'Valideringsfejl får tastaturfokus');
await navigate('/_test/error');
check(await evaluate("document.querySelector('.error-card')!==null&&!document.body.innerText.includes('PRIVATE_')"),'Serverfejl bruger design og skjuler detaljer');
let shot=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(root+'/screenshots/server-error-mobile.png',Buffer.from(shot.data,'base64'));
await call('Network.clearBrowserCookies');await call('Network.setCookies',{cookies:cookies.admin});
await call('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});await navigate('/admin');
shot=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(root+'/screenshots/admin-desktop.png',Buffer.from(shot.data,'base64'));
fs.writeFileSync(root+'/interaction-results.json',JSON.stringify(interactions,null,2));
fs.writeFileSync(root+'/browser-results.json',JSON.stringify(results,null,2));
const failures=results.filter(r=>r.status!==200||r.scrollWidth>r.width+1||r.missingLabels.length||r.missingAlt||r.main!==1||r.lang!=='da'||r.errors.length||r.technicalError);
console.log(JSON.stringify({pages:results.length,interactions:interactions.length,failures,fontFallbackPages:results.filter(r=>!r.fontLoaded).length},null,2));
socket.close();if(failures.length)process.exitCode=1;
