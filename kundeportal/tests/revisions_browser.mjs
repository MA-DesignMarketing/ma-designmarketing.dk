// Lokal Chrome-kontrol uden npm-afhængigheder. Brug kun isolerede testkonti.
import fs from 'node:fs';
const root = process.argv[2];
if (!root || !root.startsWith('/private/tmp/ma-portal-revisions-check')) throw new Error('Brug den isolerede fase 9-testmappe.');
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
const routes={admin:['/admin','/admin?calendar_companies[]=1&review_companies[]=2','/admin/kunder','/admin/kunder/ny','/admin/kunder/1','/admin/kunder/1/content','/admin/kunder/1/content/mappe/2','/admin/kunder/1/content/mappe/ny','/admin/kunder/1/contentplan/ny','/admin/beskeder/1'],client:['/','/content','/contentplan?visning=kalender','/kontakt','/brand','/content/shootplan/1']};
for(const role of ['admin','client']){
 await call('Network.clearBrowserCookies');await call('Network.setCookies',{cookies:cookies[role]});
 for(const width of [320,390,768,1440]){
  await call('Emulation.setDeviceMetricsOverride',{width,height:950,deviceScaleFactor:1,mobile:width<=850});
  for(const path of routes[role]){
   errors=[];documentStatus=null;const loaded=event('Page.loadEventFired');await call('Page.navigate',{url:'http://localhost:18888'+path});await loaded;
   await evaluate("Promise.race([document.fonts.ready,new Promise(resolve=>setTimeout(resolve,2000))])");
   const result=await evaluate(`(()=>({width:innerWidth,scrollWidth:document.documentElement.scrollWidth,missingLabels:[...document.querySelectorAll('input:not([type=hidden]),textarea,select')].filter(el=>!el.labels.length&&!el.getAttribute('aria-label')&&!el.getAttribute('aria-labelledby')).map(el=>el.id||el.name),missingAlt:document.querySelectorAll('img:not([alt])').length,brokenImages:[...document.images].filter(img=>img.complete&&img.naturalWidth===0).map(img=>img.getAttribute('src')),privateLeak:${role==='client'?'document.body.innerText.includes("PRIVATE_")':'false'}}))()`);
   Object.assign(result,{role,path,status:documentStatus,errors});results.push(result);
   if((width===390&&path==='/content')||(width===1440&&path==='/admin')){const shot=await call('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(root+'/screenshots/'+role+'-'+width+'.png',Buffer.from(shot.data,'base64'));}
  }
 }
}

await call('Network.clearBrowserCookies');await call('Network.setCookies',{cookies:cookies.admin});
let loaded=event('Page.loadEventFired');await call('Page.navigate',{url:'http://localhost:18888/admin/kunder/1/contentplan/ny'});await loaded;
const documentNode=(await call('DOM.getDocument')).root.nodeId;
const gridNode=(await call('DOM.querySelector',{nodeId:documentNode,selector:'#grid-upload'})).nodeId;
const contentNode=(await call('DOM.querySelector',{nodeId:documentNode,selector:'#content-uploads'})).nodeId;
await call('DOM.setFileInputFiles',{nodeId:gridNode,files:[root+'/site/database/fixtures/1/11111111111111111111111111111111.png']});
await call('DOM.setFileInputFiles',{nodeId:contentNode,files:[root+'/site/database/fixtures/1/11111111111111111111111111111111.png',root+'/site/database/fixtures/1/22222222222222222222222222222222.png']});
const counts=await evaluate("[document.querySelector('[name=grid_upload_count]').value,document.querySelector('[name=content_upload_count]').value]");
if(counts.join(',')!=='1,2')throw new Error('Filantal opdateres ikke ved valg i browseren.');
const failures=results.filter(row=>row.status!==200||row.scrollWidth>row.width+1||row.missingLabels.length||row.missingAlt||row.brokenImages.length||row.privateLeak||row.errors.length);
fs.writeFileSync(root+'/browser-results.json',JSON.stringify(results,null,2));console.log(JSON.stringify({pages:results.length,uploadCounts:counts,failures},null,2));socket.close();if(failures.length)process.exitCode=1;
