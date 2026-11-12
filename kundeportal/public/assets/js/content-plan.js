'use strict';
(() => {
  const frameRoot = document.querySelector('[data-overlay-frame]');
  const editor = document.querySelector('[data-post-editor]');
  const question = 'Du har ændringer, der ikke er gemt. Vil du lukke alligevel?';
  const controls = (root) => [...root.querySelectorAll('a[href],button,input:not([type="hidden"]),select,textarea,summary,[tabindex="0"]')].filter(el => !el.disabled && el.getClientRects().length);
  const snapshot = (forms) => JSON.stringify([...forms].map(form => [...new FormData(form)].map(([key,value]) => [key, value instanceof File ? [value.name,value.size,value.name?value.lastModified:0] : value])));
  const send = (type) => { if (window.parent !== window) window.parent.postMessage({type}, location.origin); };

  if (editor) {
    const format = editor.querySelector('[name="type"]');
    const toggleGrid = () => {
      editor.querySelectorAll('[data-grid-fields]').forEach(group => {
        group.hidden = format.value === 'story';
        group.querySelectorAll('input,select').forEach(input => { input.disabled = group.hidden; });
      });
    };
    format.addEventListener('change', toggleGrid); toggleGrid();
    const status=editor.querySelector('[name="status"]'),approvalHelp=editor.querySelector('[data-auto-approval-help]');
    const toggleApprovalHelp=()=>{if(approvalHelp)approvalHelp.hidden=!['idea','in_progress','awaiting_approval','changes_requested'].includes(status.value);};
    status.addEventListener('change',toggleApprovalHelp);toggleApprovalHelp();
    editor.querySelector('[data-insert-hashtags]')?.addEventListener('click', () => {
      const select = editor.querySelector('#hashtag-set');
      const tags = select.selectedOptions[0]?.dataset.hashtags;
      if (!tags) return;
      const input = editor.querySelector('[name="hashtags"]');
      input.value = [input.value.trim(),tags.trim()].filter(Boolean).join('\n');
      input.dispatchEvent(new Event('input',{bubbles:true})); input.focus();
    });
  }

  if (frameRoot) {
    const editable = frameRoot.dataset.overlayEditor === '1';
    let allowUnload = false;
    const forms = [...frameRoot.querySelectorAll('form')];
    const initial = snapshot(forms), initialEditor = editor ? snapshot([editor]) : '';
    window.portalHasChanges = () => editable && !allowUnload && (editor?.dataset.initialDirty === '1' || snapshot(forms) !== initial);
    window.portalDiscardChanges = () => { allowUnload = true; };
    window.portalFocus = (where='first') => { const items=controls(frameRoot); (where==='last'?items.at(-1):items[0])?.focus(); };
    frameRoot.addEventListener('keydown', event => {
      if (event.key === 'Escape') { event.preventDefault(); send('post-close'); }
      if (event.key === 'Tab') {
        const items=controls(frameRoot);
        if ((event.shiftKey && document.activeElement===items[0]) || (!event.shiftKey && document.activeElement===items.at(-1))) {
          event.preventDefault(); send('post-focus-close');
        }
      }
    });
    frameRoot.addEventListener('submit', event => {
      if (editable && editor && event.target !== editor && snapshot([editor]) !== initialEditor && !window.confirm(question)) { event.preventDefault(); return; }
      allowUnload = true;
    });
    window.addEventListener('beforeunload', event => { if(window.portalHasChanges()){event.preventDefault();event.returnValue='';} });
    if (!document.querySelector('[data-form-errors]')) window.portalFocus();
    send('post-ready');
    if (frameRoot.dataset.overlayEvent==='saved') send('post-saved');
    if (frameRoot.dataset.overlayEvent==='updated') send('post-updated');
    return;
  }

  const dialog = document.querySelector('#post-dialog');
  if (!dialog) return;
  const frame = dialog.querySelector('iframe'), closeButton=dialog.querySelector('[data-close-post]');
  const loading=dialog.querySelector('.dialog-loading'), failure=dialog.querySelector('.dialog-failure');
  const setState=state=>{dialog.dataset.loadState=state;loading.hidden=state!=='loading';failure.hidden=state!=='error';frame.hidden=state==='error';frame.classList.toggle('is-loading',state==='loading');};
  const showReady=()=>{
    let root;try{root=frame.contentDocument?.querySelector('[data-overlay-frame]');}catch{return false;}
    if(!root)return false;
    if(root.dataset.overlayTitle)dialog.querySelector('#post-dialog-title').textContent=root.dataset.overlayTitle;
    const company=dialog.querySelector('[data-dialog-company]');company.hidden=!root.dataset.overlayCompanyName;
    if(!company.hidden){company.querySelector('span').textContent=root.dataset.overlayCompanyName;company.querySelector('circle').setAttribute('fill',/^#[0-9A-F]{6}$/.test(root.dataset.overlayCompanyColor)?root.dataset.overlayCompanyColor:'#A65D3B');}
    setState('ready');return true;
  };
  let opener=null, openerId='', openerDayId='', savedScroll={x:0,y:0}, activeURL='', refreshing=Promise.resolve();
  const dirty = () => { try{return Boolean(frame.contentWindow.portalHasChanges?.());}catch{return false;} };
  const close = (force=false) => {
    if (!dialog.open || (!force && dirty() && !window.confirm(question))) return;
    try { frame.contentWindow.portalDiscardChanges?.(); } catch {}
    dialog.close(); document.documentElement.classList.remove('post-modal-open'); frame.src='about:blank';
    const target=opener?.isConnected?opener:document.getElementById(openerId)||document.getElementById(openerDayId);
    (target || document.querySelector('[data-plan-root]'))?.focus({preventScroll:true});
    window.scrollTo(savedScroll.x,savedScroll.y);
  };
  const open = (href,source) => {
    const url=new URL(href,location.href);
    if(url.origin!==location.origin)return;
    opener=source;openerId=source?.id||'';openerDayId=source?.closest('td')?.querySelector('.plan-day-create')?.id||'';savedScroll={x:scrollX,y:scrollY};activeURL=url.href;
    url.searchParams.set('overlay','1');setState('loading');dialog.querySelector('[data-dialog-company]').hidden=true;
    dialog.querySelector('[data-dialog-fallback]').href=activeURL;
    dialog.querySelector('#post-dialog-title').textContent=url.pathname.endsWith('/ny')?'Nyt opslag':/\/admin\/kunder\/\d+\/contentplan\/\d+$/.test(url.pathname)?'Redigér opslag':'Opslag';
    if (!dialog.open) dialog.showModal();
    document.documentElement.classList.add('post-modal-open');frame.src=url.href;closeButton.focus();
  };
  const refresh = () => {
    refreshing=refreshing.catch(()=>{}).then(async()=>{
      const current=document.querySelector('[data-plan-root]');if(!current)return;
      const panel=current.dataset.mobilePanel, gridScroll=current.querySelector('.profile-column')?.scrollTop||0;
      const response=await fetch(location.href,{credentials:'same-origin',cache:'no-store'});
      if(!response.ok)throw new Error('Planen kunne ikke opdateres.');
      const parsed=new DOMParser().parseFromString(await response.text(),'text/html');
      const replacement=parsed.querySelector('[data-plan-root]');if(!replacement)throw new Error('Log ind igen for at opdatere planen.');
      if(panel)replacement.dataset.mobilePanel=panel;
      current.replaceWith(replacement);
      document.dispatchEvent(new CustomEvent('portal:plan-refreshed'));
      const column=replacement.querySelector('.profile-column');if(column)column.scrollTop=gridScroll;
      window.scrollTo(savedScroll.x,savedScroll.y);
    });return refreshing;
  };
  frame.addEventListener('load',()=>{
    if(!dialog.open)return;
    try{
      const doc=frame.contentDocument;
      if(doc&&(doc.location.href==='about:blank'||doc.readyState!=='complete'))return;
      if(showReady())return;
      setState('error');
    }catch{setState('error');}
  });
  dialog.addEventListener('cancel',event=>{event.preventDefault();close();});
  closeButton.addEventListener('click',()=>close());
  dialog.addEventListener('click',event=>{if(event.target===dialog){const r=dialog.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)close();}});
  closeButton.addEventListener('keydown',event=>{if(event.key==='Tab'){event.preventDefault();if(dialog.dataset.loadState==='error'){dialog.querySelector('[data-dialog-fallback]').focus();return;}try{if(typeof frame.contentWindow.portalFocus==='function')frame.contentWindow.portalFocus(event.shiftKey?'last':'first');else frame.focus();}catch{frame.focus();}}});
  window.addEventListener('message',async event=>{
    if(event.origin!==location.origin||event.source!==frame.contentWindow||!dialog.open)return;
    if(event.data?.type==='post-ready')showReady();
    if(event.data?.type==='post-close')close();
    if(event.data?.type==='post-focus-close')closeButton.focus();
    if(['post-saved','post-updated'].includes(event.data?.type)){
      const saved=event.data.type==='post-saved';
      try { await refresh(); if(saved){close(true);const notice=document.querySelector('[data-plan-feedback]');notice.hidden=false;notice.textContent='Opslaget er gemt.';} }
      catch { if(saved)close(true); const notice=document.querySelector('[data-plan-feedback]');notice.hidden=false;notice.textContent='Ændringen er gemt. Genindlæs siden for at se den opdaterede plan.'; }
    }
  });
  document.addEventListener('click',event=>{
    const trigger=event.target.closest('[data-post-overlay]');
    if(trigger){if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button>0)return;event.preventDefault();open(trigger.dataset.postUrl||trigger.href,trigger);return;}
    const day=event.target.closest('[data-new-post]');
    if(day&&!event.target.closest('a,button,input,select,textarea')&&!window.getSelection()?.toString()){open(day.dataset.newPost,day.querySelector('.plan-day-create'));return;}
    const button=event.target.closest('[data-plan-panel]');
    if(button){
      const root=button.closest('[data-plan-root]');root.dataset.mobilePanel=button.dataset.planPanel;
      root.querySelectorAll('[data-plan-panel]').forEach(item=>item.setAttribute('aria-pressed',String(item===button)));
      const url=new URL(location.href);url.searchParams.set('visning',button.dataset.planPanel==='grid'?'grid':'kalender');history.replaceState(null,'',url);
      root.querySelectorAll('a[data-month-nav]').forEach(link=>{const target=new URL(link.href);target.searchParams.set('visning',url.searchParams.get('visning'));link.href=target.href;});
      const input=root.querySelector('.month-picker [name="visning"]');if(input)input.value=url.searchParams.get('visning');
    }
  });
  const clearHighlight=()=>document.querySelectorAll('.is-correlated').forEach(el=>el.classList.remove('is-correlated'));
  const highlight=target=>{
    const source=target.closest('[data-post-id]');if(!source||!/^\d+$/.test(source.dataset.postId))return;
    clearHighlight();document.querySelectorAll('[data-post-id="'+source.dataset.postId+'"]').forEach(el=>el.classList.add('is-correlated'));
    if(source.matches('.calendar-post')){
      const tile=document.querySelector('.profile-tile[data-post-id="'+source.dataset.postId+'"]'),column=tile?.closest('.profile-column');
      if(column&&getComputedStyle(column).overflowY==='auto'){const t=tile.getBoundingClientRect(),c=column.getBoundingClientRect();if(t.top<c.top)column.scrollTop+=t.top-c.top;else if(t.bottom>c.bottom)column.scrollTop+=t.bottom-c.bottom;}
    }
  };
  document.addEventListener('pointerover',event=>highlight(event.target));
  document.addEventListener('pointerout',event=>{if(event.target.closest('[data-post-id]')&&!event.relatedTarget?.closest?.('[data-post-id]'))clearHighlight();});
  document.addEventListener('focusin',event=>highlight(event.target));
  document.addEventListener('focusout',event=>{if(!event.relatedTarget?.closest?.('[data-post-id]'))clearHighlight();});
})();
