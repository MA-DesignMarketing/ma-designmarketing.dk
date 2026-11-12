'use strict';
(() => {
  const normalize = raw => {
    let value=raw.trim().toUpperCase();
    if (/^#[0-9A-F]{3}$/.test(value)) value='#'+[...value.slice(1)].map(c=>c+c).join('');
    return /^#[0-9A-F]{6}$/.test(value)?value:null;
  };
  document.querySelectorAll('[data-company-color]').forEach(group=>{
    const picker=group.querySelector('[data-color-picker]'),hex=group.querySelector('[data-color-hex]'),warning=group.querySelector('[data-color-warning]');
    const update = (tidy=false) => {
      const color=normalize(hex.value);
      hex.setCustomValidity(color?'':'Skriv en gyldig HEX-kode, fx #A65D3B eller #ABC.');
      if (!color) return;
      picker.value=color;
      if(tidy) hex.value=color;
      group.querySelectorAll('[data-color-preview]').forEach(el=>el.setAttribute('fill',color));
      const rgb=[1,3,5].map(i=>parseInt(color.slice(i,i+2),16)/255).map(v=>v<=.04045?v/12.92:((v+.055)/1.055)**2.4);
      warning.hidden=1.05/(.2126*rgb[0]+.7152*rgb[1]+.0722*rgb[2]+.05)>=3;
    };
    picker.addEventListener('input',()=>{hex.value=picker.value.toUpperCase();update(true);});
    hex.addEventListener('input',()=>update());hex.addEventListener('change',()=>update(true));
    hex.form.addEventListener('submit',()=>update(true));update();
  });

  const storageKey='ma-shared-calendar-filter-collapsed';
  const init=()=>{
    const root=document.querySelector('[data-shared-calendar]');if(!root)return;
    const choices=[...root.querySelectorAll('[data-filter-choice]')];
    const groups=['kunder','format','status'];
    const split=value=>value?value.split(','):[];
    let selected={kunder:split(root.dataset.selectedCustomers),format:split(root.dataset.selectedFormats),status:split(root.dataset.selectedStatuses)};
    const posts=[...root.querySelectorAll('[data-dashboard-post]')];
    const matches=(post,except='')=>groups.every(group=>group===except||!selected[group].length||selected[group].includes(group==='kunder'?post.dataset.companyId:post.dataset[group]));
    const nextChoice=(group,id)=>id==='all'?[]:selected[group].includes(id)?selected[group].filter(value=>value!==id):[...selected[group],id];
    const queryURL=(href,state=selected)=>{
      const url=new URL(href,location.href);
      for(const key of [...url.searchParams.keys()])if(key==='calendar_companies'||key.startsWith('calendar_companies[')||key==='review_companies'||key.startsWith('review_companies['))url.searchParams.delete(key);
      groups.forEach(group=>{if(state[group].length)url.searchParams.set(group,state[group].join(','));else url.searchParams.delete(group);});
      return url;
    };
    const render=()=>{
      root.dataset.selectedCustomers=selected.kunder.join(',');root.dataset.selectedFormats=selected.format.join(',');root.dataset.selectedStatuses=selected.status.join(',');
      root.dataset.singleCustomer=String((selected.kunder.length||root.querySelectorAll('[data-customer-choice]:not([data-customer-choice=all])').length)===1);
      choices.forEach(link=>{
        const group=link.dataset.filterKind,id=link.dataset.filterChoice;
        link.setAttribute('aria-pressed',String(id==='all'?!selected[group].length:selected[group].includes(id)));
        link.href=queryURL(link.href,{...selected,[group]:nextChoice(group,id)}).href;
        link.querySelector('[data-filter-count]').textContent=posts.filter(post=>matches(post,group)&&(id==='all'||(group==='kunder'?post.dataset.companyId:post.dataset[group])===id)).length;
      });
      let visibleCount=0;
      root.querySelectorAll('[data-shared-day]').forEach(day=>{
        let count=0;
        day.querySelectorAll('[data-dashboard-post]').forEach(post=>{const match=matches(post);if(match)count++;post.hidden=!match||(root.dataset.view==='maaned'&&count>3);});
        visibleCount+=count;
        const more=day.querySelector('[data-more-posts]');if(more){more.hidden=count<=3;more.firstChild.textContent='+'+Math.max(0,count-3)+' mere';}
        const base=new URL(root.querySelector('.shared-period-picker form').action);
        base.pathname=base.pathname.replace(/\/admin\/?$/,'/admin')+(selected.kunder.length===1?'/kunder/'+selected.kunder[0]+'/contentplan/ny':'/contentplan/ny');base.search='';base.searchParams.set('date',day.dataset.sharedDay);
        day.dataset.newPost=base.href;day.querySelector('.plan-day-create').dataset.postUrl=base.href;
      });
      root.querySelector('[data-calendar-empty]').hidden=visibleCount>0;
      let reviewCount=0;
      document.querySelectorAll('[data-review-company]').forEach(row=>{row.hidden=Boolean(selected.kunder.length&&!selected.kunder.includes(row.dataset.reviewCompany));if(!row.hidden)reviewCount++;});
      const empty=document.querySelector('[data-reviews-empty]'),table=document.querySelector('[data-reviews-table]');if(empty)empty.hidden=reviewCount>0;if(table)table.hidden=!reviewCount;
      root.querySelectorAll('[data-calendar-nav]').forEach(link=>{link.href=queryURL(link.href).href;});
      groups.forEach(group=>{root.querySelector('.shared-period-picker [name="'+group+'"]').value=selected[group].join(',');});
      const reset=root.querySelector('[data-reset-filters]');reset.hidden=!groups.some(group=>selected[group].length);reset.href=queryURL(reset.href,{kunder:[],format:[],status:[]}).href;
    };
    choices.forEach(link=>{
      link.addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button>0)return;event.preventDefault();const group=link.dataset.filterKind;selected[group]=nextChoice(group,link.dataset.filterChoice);render();history.replaceState(null,'',queryURL(location.href));});
      link.addEventListener('keydown',event=>{if(event.key===' '){event.preventDefault();link.click();}});
    });
    root.querySelector('[data-reset-filters]').addEventListener('click',event=>{if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button>0)return;event.preventDefault();selected={kunder:[],format:[],status:[]};render();history.replaceState(null,'',queryURL(location.href));});
    root.querySelectorAll('[data-filter-group]').forEach(details=>{
      const key='ma-shared-calendar-group-'+details.dataset.filterGroup;
      try{details.open=localStorage.getItem(key)!=='closed';}catch{}
      details.addEventListener('toggle',()=>{try{localStorage.setItem(key,details.open?'open':'closed');}catch{}});
    });
    const collapse=root.querySelector('[data-collapse-filter]');
    const setCollapsed=value=>{root.dataset.filterCollapsed=String(value);collapse.setAttribute('aria-expanded',String(!value));collapse.setAttribute('aria-label',value?'Fold filterkolonnen ud':'Klap filterkolonnen sammen');collapse.textContent=value?'›':'‹';};
    try{setCollapsed(localStorage.getItem(storageKey)==='true');}catch{setCollapsed(false);}
    collapse.addEventListener('click',()=>{const collapsed=root.dataset.filterCollapsed!=='true';setCollapsed(collapsed);try{localStorage.setItem(storageKey,String(collapsed));}catch{}});
    render();
  };
  init();document.addEventListener('portal:plan-refreshed',init);
})();
