'use strict';
(() => {
  const form=document.querySelector('#pris-forespoergsel');
  if(!form)return;
  const button=form.querySelector('button[type=submit]'),feedback=document.querySelector('#inquiry-feedback');
  const contact=['navn','virksomhed','email','telefon','profil','besked'];
  const limits={navn:180,virksomhed:180,email:254,telefon:50,profil:500,besked:5000};
  const failure='Din forespørgsel kunne ikke sendes lige nu. Prøv igen, eller skriv til info@ma-designmarketing.dk.';
  const loadedAt=performance.now();
  let sending=false;
  const show=(text,error=false)=>{feedback.textContent=text;feedback.hidden=false;feedback.classList.toggle('is-error',error);feedback.setAttribute('role',error?'alert':'status');feedback.setAttribute('aria-live',error?'assertive':'polite');feedback.focus({preventScroll:true});feedback.scrollIntoView({behavior:'auto',block:'nearest'});};
  const clearErrors=()=>{
    form.querySelectorAll('.field-error').forEach(el=>el.remove());
    form.querySelectorAll('[aria-invalid]').forEach(el=>{el.removeAttribute('aria-invalid');if(el.getAttribute('aria-describedby')?.endsWith('-fejl'))el.removeAttribute('aria-describedby');});
  };
  form.addEventListener('input',event=>{if(event.target.setCustomValidity)event.target.setCustomValidity('');});
  form.addEventListener('submit',async event=>{
    event.preventDefault();if(sending)return;
    clearErrors();
    for(const key of contact){
      const field=form.elements.namedItem(key),value=field.value;
      field.setCustomValidity('');
      if([...value.trim()].length>limits[key])field.setCustomValidity('Feltet må højst indeholde '+limits[key]+' tegn.');
      if(key==='besked'&&/[\u0000-\u0008\u000b\u000c\u000e-\u001f\u007f]/u.test(value))field.setCustomValidity('Beskeden indeholder ugyldige kontroltegn.');
      if(key!=='besked'&&/[\u0000-\u001f\u007f\u0085\u2028\u2029]/u.test(value))field.setCustomValidity('Skriv feltet på én linje uden kontroltegn.');
    }
    if(!form.elements.navn.value.trim())form.elements.navn.setCustomValidity('Skriv dit navn.');
    if(!form.elements.virksomhed.value.trim())form.elements.virksomhed.setCustomValidity('Skriv navnet på din virksomhed.');
    const email=form.elements.email;
    if(!email.value.trim()||email.validity.typeMismatch)email.setCustomValidity('Skriv en gyldig mailadresse, fx navn@firma.dk.');
    form.elements.samtykke.setCustomValidity(form.elements.samtykke.checked?'':'Sæt flueben, så jeg må kontakte dig om din forespørgsel.');
    for(const key of ['opslag','stories']){
      const field=form.elements.namedItem(key),n=Number(field.value);field.setCustomValidity(Number.isInteger(n)&&n>=Number(field.min)&&n<=Number(field.max)?'':'Vælg et gyldigt antal med skyderen.');
    }
    form.querySelector('[name=shoot]').setCustomValidity(form.querySelector('[name=shoot]:checked')?'':'Vælg, hvordan billeder og video leveres.');
    if(!form.reportValidity())return;
    if(performance.now()-loadedAt<3000){show('Vent venligst et øjeblik, og prøv igen. Formularen kan sendes efter cirka tre sekunder.',true);return;}
    sending=true;button.disabled=true;button.textContent='Sender…';form.setAttribute('aria-busy','true');feedback.hidden=true;
    try{
      const response=await fetch(form.dataset.inquiryEndpoint,{method:'POST',body:new FormData(form),headers:{Accept:'application/json'},credentials:'same-origin'});
      const result=await response.json();
      if(!response.ok||result.success!==true){
        for(const [key,message] of Object.entries(result.errors||{})){
          const control=form.elements.namedItem(key),field=control instanceof RadioNodeList?control[0]:control;if(!field||field.type==='hidden')continue;
          field.setAttribute('aria-invalid','true');field.setAttribute('aria-describedby',key+'-fejl');
          const error=document.createElement('p');error.className='field-error';error.id=key+'-fejl';error.textContent=message;
          (field.closest('.field')||field.closest('fieldset')||field.parentElement).append(error);
        }
        show((result.message||failure)+(result.errors?.vist_pris?' '+result.errors.vist_pris:''),true);return;
      }
      contact.forEach(key=>{form.elements.namedItem(key).value='';});
      form.elements.samtykke.checked=false;form.elements.website.value='';
      show(result.message||'Tak! Din forespørgsel er sendt. Jeg vender tilbage hurtigst muligt.');
    }catch{show(failure,true);}
    finally{sending=false;button.disabled=false;button.textContent='Send forespørgsel';form.removeAttribute('aria-busy');}
  });
})();
