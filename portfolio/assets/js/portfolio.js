// Vis først burgerknappen, når menuen kan betjenes med JavaScript.
const header = document.querySelector('.portfolio-page .nav');
if (header) {
  const toggle = header.querySelector('.nav-toggle');
  const label = toggle.querySelector('span');
  const menu = header.querySelector('#main-menu');
  const desktop = window.matchMedia('(min-width: 1101px)');

  function setOpen(open) {
    header.classList.toggle('is-open', open);
    toggle.setAttribute('aria-expanded', String(open));
    label.textContent = open ? 'Luk menu' : 'Åbn menu';
  }

  toggle.addEventListener('click', () => setOpen(!header.classList.contains('is-open')));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && header.classList.contains('is-open')) {
      setOpen(false);
      toggle.focus();
    }
  });
  menu.addEventListener('click', event => {
    if (event.target.closest('a')) setOpen(false);
  });
  desktop.addEventListener('change', () => setOpen(false));
  setOpen(false);
  header.classList.add('has-toggle');
}
