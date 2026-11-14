'use strict';
document.documentElement.classList.add('js');
const menuButton = document.querySelector('.menu-toggle');
const menu = document.querySelector('#portal-menu');
if (menuButton && menu) {
  menuButton.addEventListener('click', () => {
    const open = menuButton.getAttribute('aria-expanded') !== 'true';
    menuButton.setAttribute('aria-expanded', String(open));
    menu.classList.toggle('is-open', open);
  });
  const closeOnEscape = (event) => {
    if (event.key === 'Escape' && menuButton.getAttribute('aria-expanded') === 'true') {
      menuButton.setAttribute('aria-expanded', 'false');
      menu.classList.remove('is-open');
      menuButton.focus();
    }
  };
  menu.addEventListener('keydown', closeOnEscape);
  menuButton.addEventListener('keydown', closeOnEscape);
}

// Hjælp før upload; serveren kontrollerer også antal, størrelse og faktisk filtype.
for (const form of document.querySelectorAll('[data-upload-form]')) {
  const input = form.querySelector('input[type="file"]');
  const count = form.querySelector('[name="file_count"]');
  const message = form.querySelector('[data-upload-message]');
  input.addEventListener('change', () => {
    const files = [...input.files];
    count.value = files.length;
    let error = '';
    if (files.length > Number(input.dataset.maxFiles)) error = 'Du har valgt for mange filer. Vælg færre ad gangen.';
    else if (files.some(file => file.size > Number(input.dataset.maxBytes))) error = 'En fil er for stor. Vælg en mindre fil.';
    if (!error && files.length && Number(input.dataset.maxPost) > 0 && files.reduce((sum, file) => sum + file.size, 0) + files.length * 2048 + 4096 > Number(input.dataset.maxPost)) error = 'Filerne er samlet for store. Vælg færre filer.';
    input.setCustomValidity(error);
    message.textContent = error || (files.length ? files.length + (files.length === 1 ? ' fil valgt.' : ' filer valgt.') : '');
  });
}

// Gør valideringsfejl lette at finde med tastatur og skærmlæser.
document.querySelector('[data-form-errors]')?.focus();

// Bevar hele filvalget, også hvis PHP afkorter en stor multipart-upload.
const postUploadForm = document.querySelector('[data-post-upload-form]');
if (postUploadForm) {
  const gridInput = postUploadForm.querySelector('[name="grid_upload[]"]');
  const contentInput = postUploadForm.querySelector('[name="content_uploads[]"]');
  const updateUploadCounts = () => {
    postUploadForm.querySelector('[name="grid_upload_count"]').value = gridInput.files.length;
    postUploadForm.querySelector('[name="content_upload_count"]').value = contentInput.files.length;
  };
  gridInput.addEventListener('change', updateUploadCounts);
  contentInput.addEventListener('change', updateUploadCounts);
  postUploadForm.addEventListener('submit', updateUploadCounts);
}

// Vis omtrent fem beskeder og åbn tråden ved de nyeste uden at rulle hele siden.
for (const thread of document.querySelectorAll('[data-message-scroll]')) {
  const list = thread.querySelector('.message-list');
  const messages = [...list.querySelectorAll('.message-item')];
  if (!messages.length) continue;
  let initialized = false;
  const layoutThread = () => {
    const atBottom = thread.scrollHeight - thread.clientHeight - thread.scrollTop < 16;
    const gap = parseFloat(getComputedStyle(list).rowGap) || 0;
    const visible = messages.slice(-5);
    const height = visible.reduce((sum, message) => sum + message.getBoundingClientRect().height, 0) + gap * (visible.length - 1) + 16;
    thread.style.maxHeight = Math.min(height, window.innerHeight * 0.7) + 'px';
    if (!initialized) {
      const target = messages.find(message => '#' + message.id === window.location.hash);
      thread.scrollTop = target ? target.getBoundingClientRect().top - thread.getBoundingClientRect().top + thread.scrollTop - 8 : thread.scrollHeight;
    } else if (atBottom) thread.scrollTop = thread.scrollHeight;
    initialized = true;
  };
  layoutThread();
  window.addEventListener('resize', layoutThread);
  document.fonts?.ready.then(layoutThread);
}
