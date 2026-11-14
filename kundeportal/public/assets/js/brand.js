'use strict';
(() => {
  document.querySelectorAll('[data-brand-font]').forEach(el => { if (/^[A-Za-z][A-Za-z0-9 ]{0,99}$/.test(el.dataset.brandFont)) el.style.fontFamily = '"' + el.dataset.brandFont + '", var(--body-font)'; });
  document.querySelectorAll('[data-brand-copy]').forEach(button => {
    button.addEventListener('click', async () => {
      const text = button.dataset.brandCopy, label = button.textContent;
      try {
        if (navigator.clipboard && window.isSecureContext) { await navigator.clipboard.writeText(text); }
        else {
          const area = document.createElement('textarea'); area.value = text; area.style.position = 'fixed'; area.style.opacity = '0'; document.body.append(area); area.select();
          const copied = document.execCommand('copy'); area.remove(); button.focus(); if (!copied) throw new Error('copy');
        }
        button.textContent = 'Kopieret';
        const status = document.querySelector('[data-brand-copy-status]'); if (status) status.textContent = 'Kopieret: ' + text;
        setTimeout(() => { button.textContent = label; }, 1800);
      } catch { button.textContent = 'Kunne ikke kopiere'; setTimeout(() => { button.textContent = label; }, 2000); }
    });
  });
  const lightbox = document.querySelector('.brand-lightbox');
  if (lightbox && typeof lightbox.showModal === 'function') {
    let opener;
    document.querySelectorAll('[data-brand-lightbox]').forEach(link => link.addEventListener('click', event => {
      event.preventDefault(); opener = link; lightbox.querySelector('img').src = link.href; lightbox.querySelector('img').alt = link.querySelector('img').alt; lightbox.showModal(); lightbox.querySelector('button').focus();
    }));
    lightbox.querySelector('button').addEventListener('click', () => lightbox.close());
    lightbox.addEventListener('keydown', event => { if (event.key === 'Escape') { event.preventDefault(); lightbox.close(); } });
    lightbox.addEventListener('click', event => { if (event.target === lightbox) lightbox.close(); });
    lightbox.addEventListener('close', () => { lightbox.querySelector('img').removeAttribute('src'); opener?.focus(); });
  }
  const dirty = new Set();
  document.querySelectorAll('[data-brand-dirty]').forEach(form => {
    form.addEventListener('input', () => dirty.add(form)); form.addEventListener('change', () => dirty.add(form));
    form.addEventListener('submit', event => {
      if (event.submitter?.matches('[data-brand-delete]') && !window.confirm('Vil du slette dette indhold?')) { event.preventDefault(); return; }
      if ([...dirty].some(other => other !== form) && !window.confirm('Du har ændringer i andre sektioner, der ikke er gemt. Vil du fortsætte?')) { event.preventDefault(); return; }
      dirty.clear();
    });
  });
  window.addEventListener('beforeunload', event => { if (dirty.size) { event.preventDefault(); event.returnValue = ''; } });
  const normalize = value => { value = value.trim().toUpperCase(); return /^#[A-F0-9]{3}$/.test(value) ? '#' + [...value.slice(1)].map(c => c + c).join('') : value; };
  document.querySelectorAll('[data-brand-color]').forEach(container => {
    const picker = container.querySelector('[data-brand-color-picker]'), hex = container.querySelector('[data-brand-color-hex]');
    picker.addEventListener('input', () => { hex.value = picker.value.toUpperCase(); hex.setCustomValidity(''); });
    hex.addEventListener('input', () => { const value = normalize(hex.value); hex.setCustomValidity(/^#[A-F0-9]{6}$/.test(value) ? '' : 'Skriv en HEX-kode som #FEA77A.'); if (/^#[A-F0-9]{6}$/.test(value)) picker.value = value; });
    hex.addEventListener('change', () => { hex.value = normalize(hex.value); });
  });
  document.querySelectorAll('input[name=brand_file]').forEach(input => input.addEventListener('change', () => {
    input.setCustomValidity(''); const file = input.files[0]; if (!file) return;
    if (file.size > 5 * 1024 * 1024) { input.setCustomValidity('Filen må højst fylde 5 MB.'); input.reportValidity(); return; }
    if (!input.matches('[data-brand-image-input]')) return;
    if (!['image/jpeg','image/png','image/webp'].includes(file.type)) { input.setCustomValidity('Brug JPG, PNG eller WEBP.'); input.reportValidity(); return; }
    const image = input.parentElement.querySelector('[data-brand-preview] img'); if (!image) return;
    const reader = new FileReader(); reader.addEventListener('load', () => { image.src = reader.result; image.hidden = false; }); reader.readAsDataURL(file);
  }));
  const moodboard = document.querySelector('#brand-moodboard');
  if (moodboard) {
    const updateCrops = () => {
      const forms = [...moodboard.querySelectorAll('form')].sort((a,b) => Number(a.elements.sort_order.value) - Number(b.elements.sort_order.value) || (Number(a.elements.item_id.value) || Number.MAX_SAFE_INTEGER) - (Number(b.elements.item_id.value) || Number.MAX_SAFE_INTEGER));
      forms.forEach((form,index) => form.querySelector('[data-brand-preview]')?.classList.toggle('brand-crop-wide', index >= 3));
    };
    moodboard.querySelectorAll('input[name=sort_order]').forEach(input => input.addEventListener('input', updateCrops));
  }
})();
