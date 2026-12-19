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
        card.querySelectorAll('h3 a, .review-open').forEach(link => {
          link.href = setFilter(new URL(link.href), filter).href;
        });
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

function initContactForm() {
  const form = document.querySelector('.pf-contact-form');
  if (!form) return;

  const fields = form.querySelectorAll('input, select, textarea');
  const status = form.querySelector('[role="status"]');
  const missing = {
    navn: 'Skriv dit navn.',
    email: 'Skriv din e-mail.',
    besked: 'Skriv en besked.'
  };

  function validate(field) {
    const error = document.getElementById(field.getAttribute('aria-describedby'));
    let message = '';
    if (field.required && !field.value.trim()) {
      message = missing[field.name];
    } else if (!field.checkValidity()) {
      message = field.validity.typeMismatch
        ? 'Skriv en gyldig e-mail, fx navn@firma.dk.'
        : field.validationMessage;
    }

    error.textContent = message;
    if (message) field.setAttribute('aria-invalid', 'true');
    else field.removeAttribute('aria-invalid');
  }

  fields.forEach(field => {
    field.addEventListener('input', () => {
      status.textContent = '';
      if (field.hasAttribute('aria-invalid')) validate(field);
    });
  });

  form.addEventListener('submit', event => {
    event.preventDefault();
    fields.forEach(validate);
    const firstError = form.querySelector('[aria-invalid="true"]');
    if (firstError) {
      firstError.focus();
      return;
    }

    // Mailprogrammet modtager kun de udfyldte felter. Brugeren sender selv mailen.
    const lines = [];
    fields.forEach(field => {
      const value = field.value.trim();
      if (value && !field.disabled) {
        const label = field.labels[0].textContent.replace(/[?*]$/, '').trim();
        lines.push(label + ': ' + value);
      }
    });
    const subject = encodeURIComponent('Henvendelse fra portfolio');
    const body = encodeURIComponent(lines.join('\r\n'));
    window.location.href = form.action + '?subject=' + subject + '&body=' + body;
    status.textContent = 'Dit mailprogram er åbnet med beskeden. Har det ikke åbnet sig, så skriv direkte til info@ma-designmarketing.dk.';
  });
}

function initReviewDialogs() {
  document.querySelectorAll('.review-open').forEach(link => {
    const dialog = document.getElementById(link.dataset.dialog);
    if (!dialog || typeof dialog.showModal !== 'function') return;

    link.addEventListener('click', event => {
      // Bevar browserens genveje til at åbne linket i en ny fane.
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
      event.preventDefault();
      dialog.showModal();
    });

    dialog.querySelector('.dialog-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', event => {
      if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => link.focus());
  });
}

initMenu();
initFilters();
initContactForm();
initReviewDialogs();
