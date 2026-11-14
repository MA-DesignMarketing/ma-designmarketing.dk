'use strict';
(() => {
  const root=document.querySelector('[data-leads-list]');if(!root)return;
  root.querySelectorAll('[data-lead-filter]').forEach(link=>{
    link.addEventListener('click',event=>{
      if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button>0)return;
      event.preventDefault();const status=link.dataset.leadFilter;let count=0;
      root.querySelectorAll('[data-lead-row]').forEach(row=>{row.hidden=status!==''&&row.dataset.leadRow!==status;if(!row.hidden)count++;});
      root.querySelectorAll('[data-lead-filter]').forEach(item=>item.setAttribute('aria-pressed',String(item===link)));
      root.querySelector('[data-leads-empty]').hidden=count>0;history.replaceState(null,'',link.href);
    });
    link.addEventListener('keydown',event=>{if(event.key===' '){event.preventDefault();link.click();}});
  });
})();
