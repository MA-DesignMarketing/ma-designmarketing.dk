// Vis først burgerknappen, når menuen kan betjenes med JavaScript.
function initMenu() {
  const header = document.querySelector('.portfolio-page .nav');
  if (!header) return;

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

function initFilters() {
  const filters = document.querySelector('.project-filters');
  if (!filters) return;

  const chips = filters.querySelectorAll('button[data-filter]');
  const cards = document.querySelectorAll('.project-card');
  const status = document.querySelector('#filter-status');
  const mobile = window.matchMedia('(width < 768px)');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

  // URL.searchParams er et URLSearchParams-objekt, der bevarer de øvrige parametre.
  function setFilter(url, filter) {
    if (filter === 'alle') url.searchParams.delete('filter');
    else url.searchParams.set('filter', filter);
    return url;
  }

  function showChip(chip, behavior) {
    if (!mobile.matches) return;
    chip.scrollIntoView({ inline: 'nearest', block: 'nearest', behavior });
  }

  chips.forEach(chip => {
    chip.addEventListener('click', () => {
      const filter = chip.dataset.filter;
      chips.forEach(item => item.setAttribute('aria-pressed', String(item === chip)));

      let count = 0;
      cards.forEach(card => {
        card.hidden = filter !== 'alle' && !card.dataset.categories.split(' ').includes(filter);
        if (!card.hidden) count++;
        const link = card.querySelector('h3 a');
        link.href = setFilter(new URL(link.href), filter).href;
      });

      history.replaceState(history.state, '', setFilter(new URL(location.href), filter));
      status.textContent = count === 1 ? '1 projekt vist' : count + ' projekter vist';
      showChip(chip, reducedMotion.matches ? 'auto' : 'smooth');
    });
  });

  filters.classList.add('has-buttons');
  // Vis det aktive filter ved genbesøg uden at flytte siden lodret.
  const active = filters.querySelector('[aria-pressed="true"]');
  if (mobile.matches && active.offsetLeft + active.offsetWidth > filters.clientWidth) {
    filters.scrollLeft = active.offsetLeft;
  }
}

initMenu();
initFilters();
