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
  menu.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      menuButton.setAttribute('aria-expanded', 'false');
      menu.classList.remove('is-open');
      menuButton.focus();
    }
  });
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
