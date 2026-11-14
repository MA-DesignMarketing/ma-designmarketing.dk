'use strict';
(() => {
  const root=document.querySelector('[data-leads-list]');if(!root)return;
  const rows=[...root.querySelectorAll('[data-lead-row]')],statusLinks=[...root.querySelectorAll('[data-lead-filter]')],serviceLinks=[...root.querySelectorAll('[data-lead-service-filter]')];
  let status=statusLinks.find(link=>link.getAttribute('aria-pressed')==='true')?.dataset.leadFilter||'',service=serviceLinks.find(link=>link.getAttribute('aria-pressed')==='true')?.dataset.leadServiceFilter||'';
  const target=(s,v)=>{const url=new URL(location.href);for(const [key,value] of [['status',s],['service',v]]){if(value)url.searchParams.set(key,value);else url.searchParams.delete(key);}return url;};
  const apply=()=>{
    let count=0;rows.forEach(row=>{row.hidden=!!((status&&row.dataset.leadRow!==status)||(service&&row.dataset.leadService!==service));if(!row.hidden)count++;});
    statusLinks.forEach(link=>{const key=link.dataset.leadFilter;link.setAttribute('aria-pressed',String(key===status));link.href=target(key,service);link.querySelector('small').textContent=rows.filter(row=>(!key||row.dataset.leadRow===key)&&(!service||row.dataset.leadService===service)).length;});
    serviceLinks.forEach(link=>{const key=link.dataset.leadServiceFilter;link.setAttribute('aria-pressed',String(key===service));link.href=target(status,key);link.querySelector('small').textContent=rows.filter(row=>(!status||row.dataset.leadRow===status)&&(!key||row.dataset.leadService===key)).length;});
    root.querySelector('[data-leads-empty]').hidden=count>0;
  };
  for(const link of [...statusLinks,...serviceLinks]){
    link.addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button>0)return;event.preventDefault();if(link.hasAttribute('data-lead-filter'))status=link.dataset.leadFilter;else service=link.dataset.leadServiceFilter;apply();history.replaceState(null,'',target(status,service));});
    link.addEventListener('keydown',event=>{if(event.key===' '){event.preventDefault();link.click();}});
  }
  window.addEventListener('popstate',()=>{const url=new URL(location.href);status=url.searchParams.get('status')||'';service=url.searchParams.get('service')||'';apply();});
  apply();
})();
