'use strict';
(() => {
  const form = document.querySelector('#pris-forespoergsel'), config = document.querySelector('#calculator-config');
  if (!form || !config) return;
  const {prices,postcodes} = JSON.parse(config.textContent);
  const $ = id => document.getElementById(id);
  const money = n => Number(n).toLocaleString('da-DK') + ' kr.';
  const rows = entries => { $('summary-lines').replaceChildren(...entries.map(([label,value]) => { const li=document.createElement('li');for(const text of [label,value]){const span=document.createElement('span');span.textContent=text;li.append(span);}return li; })); };
  const transport = code => {
    const cfg=prices.transport,a=postcodes[cfg.origin],b=postcodes[code];if(!b)return null;
    const radians=n=>n*Math.PI/180;
    const h=Math.sin(radians(b.lat-a.lat)/2)**2+Math.cos(radians(a.lat))*Math.cos(radians(b.lat))*Math.sin(radians(b.lon-a.lon)/2)**2;
    const km=code===String(cfg.origin)?0:Math.round(6371*2*Math.asin(Math.sqrt(Math.min(1,Math.max(0,h))))*cfg.road_factor*cfg.return_factor);
    return {km,price:Math.ceil(km/cfg.step_km)*cfg.price_per_step};
  };
  const update = () => {
    const service=form.elements.service.value;let total=0;
    $('transport-note').hidden=service!=='content-creation';$('transport-pending').hidden=true;
    $('hourly-rate').hidden=service!=='grafisk-design';$('social-terms').hidden=service!=='social-media';$('tilkoeb-note').hidden=true;
    $('summary-unit').textContent=service==='social-media'?'pr. måned ekskl. moms':'ekskl. moms';
    if(service==='social-media'){
      const cfg=prices[service],posts=cfg.posts[form.elements.opslag.value],stories=cfg.stories[form.elements.stories.value],content=form.querySelector('[name=shoot]:checked').value;
      total=posts*cfg.post_price+stories*cfg.story_price+cfg.content[content].price;
      $('opslag-out').textContent=posts;$('stories-out').textContent=stories;
      form.elements.opslag.setAttribute('aria-valuetext',posts+' opslag');form.elements.stories.setAttribute('aria-valuetext',stories+' stories');
      rows([[posts+' opslag',money(posts*cfg.post_price)],[stories+' stories',money(stories*cfg.story_price)],['Content',money(cfg.content[content].price)]]);
      $('tilkoeb-note').hidden=content!=='tilkoeb';
    }else if(service==='content-creation'){
      const hours=Number(form.elements.shoot_hours.value),code=form.elements.postal_code.value.trim(),trip=/^[0-9]{4}$/.test(code)?transport(code):null;
      total=prices[service][hours]+(trip?.price||0);$('shoot-hours-out').textContent=hours+' timer';form.elements.shoot_hours.setAttribute('aria-valuetext',hours+' timers aktivt shoot');
      $('shoot-description').textContent=`Prisen dækker ${hours} timers aktivt shoot på lokation. Heri er der indregnet ${hours} timers efterbehandling, redigering og opsætning af materialet fra shootet. Det færdigredigerede content deles med dig i en mappe i Google Drev inden for 5 arbejdsdage.`;
      rows([['Shoot-pakke · '+hours+' timer',money(prices[service][hours])],[trip?'Transport (ca. '+trip.km+' km t/r)':'Transport',trip?(trip.km===0?'Inkluderet':money(trip.price)):'Afventer postnummer']]);
      $('postal-code-help').textContent=trip?postcodes[code].name:(code.length===4?'Vi kender ikke det postnummer. Transport aftales i tilbuddet.':'Skriv postnummeret med fire cifre for at få beregnet transport.');
      form.elements.postal_code.setCustomValidity(trip?'':(code.length===4?'Vi kender ikke det postnummer. Transport aftales i tilbuddet. Vælg et kendt dansk postnummer for at sende.':'Skriv shootets danske postnummer med fire cifre.'));
      $('transport-pending').hidden=!!trip;
    }else{
      const hours=Number(form.elements.design_hours.value);total=prices[service][hours];$('design-hours-out').textContent=hours+' timer';form.elements.design_hours.setAttribute('aria-valuetext',hours+' timer på klippekortet');
      $('hourly-rate').textContent='svarer til '+money(total/hours)+' pr. time';rows([['Klippekort · '+hours+' timer',money(total)]]);
    }
    $('pris').textContent=total.toLocaleString('da-DK');$('vist-pris').value=total;
    $('summary-vat').textContent=(total*(1+prices.vat)).toLocaleString('da-DK',{minimumFractionDigits:2,maximumFractionDigits:2})+' kr. inkl. moms';
    form.querySelectorAll('input[type=range]').forEach(input=>input.style.setProperty('--fill',(Number(input.value)-Number(input.min))/(Number(input.max)-Number(input.min))*100+'%'));
  };
  const select = (service,writeUrl=true) => {
    if(!Object.hasOwn(prices,service)||!['social-media','content-creation','grafisk-design'].includes(service))return;
    form.elements.service.value=service;
    document.querySelectorAll('[data-calculator-panel]').forEach(panel=>{const active=panel.dataset.calculatorPanel===service;panel.hidden=!active;panel.disabled=!active;});
    document.querySelectorAll('[data-calculator-service]').forEach(link=>link.setAttribute('aria-pressed',String(link.dataset.calculatorService===service)));
    form.action='prisberegner.php?service='+service+'#beregner';
    if(writeUrl){const url=new URL(location.href);url.searchParams.set('service',service);url.searchParams.delete('sendt');history.replaceState(null,'',url);}
    update();
  };
  document.querySelectorAll('[data-calculator-service]').forEach(link=>{
    link.addEventListener('click',event=>{if(event.metaKey||event.ctrlKey||event.shiftKey||event.altKey||event.button>0)return;event.preventDefault();if(form.getAttribute('aria-busy')==='true')return;select(link.dataset.calculatorService);});
    link.addEventListener('keydown',event=>{if(event.key===' '){event.preventDefault();link.click();}});
  });
  form.addEventListener('input',update);form.addEventListener('calculator:validate',update);
  window.addEventListener('popstate',()=>select(new URL(location.href).searchParams.get('service')||'social-media',false));
  select(form.elements.service.value,false);
})();
