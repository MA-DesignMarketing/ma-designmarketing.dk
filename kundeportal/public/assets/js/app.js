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

// Grid kan sorteres med mus, pileknapper eller placeringstal uden JavaScript.
const grid = document.querySelector('[data-sort-grid]');
if (grid) {
  let dragged = null;
  const refresh = () => {
    [...grid.children].forEach((card, index) => { card.querySelector('.grid-position').value = index + 1; });
    const message = document.querySelector('[data-sort-message]');
    if (message) message.textContent = 'Rækkefølgen er ændret. Husk at gemme.';
  };
  grid.addEventListener('dragstart', (event) => {
    const card = event.target.closest('.post-card');
    if (!card) return;
    dragged = card; card.classList.add('is-dragging');
    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', card.dataset.postId);
  });
  grid.addEventListener('dragover', (event) => { if (dragged) event.preventDefault(); });
  grid.addEventListener('drop', (event) => {
    event.preventDefault();
    const target = event.target.closest('.post-card');
    if (dragged && target && target !== dragged) {
      const cards = [...grid.children];
      grid.insertBefore(dragged, cards.indexOf(dragged) < cards.indexOf(target) ? target.nextSibling : target);
      refresh();
    }
  });
  grid.addEventListener('dragend', () => { if (dragged) dragged.classList.remove('is-dragging'); dragged = null; });
  grid.addEventListener('click', (event) => {
    const button = event.target.closest('[data-move]');
    if (!button) return;
    const card = button.closest('.post-card');
    if (button.dataset.move === 'up' && card.previousElementSibling) grid.insertBefore(card, card.previousElementSibling);
    if (button.dataset.move === 'down' && card.nextElementSibling) grid.insertBefore(card.nextElementSibling, card);
    refresh(); button.focus();
  });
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
