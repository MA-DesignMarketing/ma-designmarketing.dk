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

function initSkillsBanner() {
  const banner = document.querySelector('.skills');
  if (!banner || !('IntersectionObserver' in window)) return;

  const track = banner.querySelector('.skills-track');
  const list = track.querySelector('.skills-list');
  const toggle = banner.querySelector('.skills-toggle');
  const desktop = matchMedia('(hover: hover) and (pointer: fine)');
  const reduced = matchMedia('(prefers-reduced-motion: reduce)');
  const wide = matchMedia('(min-width: 1024px)');
  let visible = false;
  let hovering = false;
  let playing = false;
  let interacting = false;
  let resumeTimer;
  let drag = null;
  let frame = null;
  let lastTime = null;
  let remainder = 0;

  function move(time) {
    // Gem brøkdele af en pixel, også når browseren afrunder scrollLeft.
    const distance = (time - (lastTime ?? time)) * 30 / 1000 + remainder;
    lastTime = time;
    const width = list.getBoundingClientRect().width;
    let position = track.scrollLeft + distance;
    if (position >= width) position -= width;
    track.scrollLeft = position;
    remainder = position - track.scrollLeft;
    frame = requestAnimationFrame(move);
  }

  function update() {
    const requested = desktop.matches ? hovering : playing;
    const focused = document.activeElement === track && (desktop.matches || track.matches(':focus-visible'));
    const run = requested && visible && document.visibilityState === 'visible'
      && !reduced.matches && !interacting && !drag && !focused;

    if (run && frame === null) {
      frame = requestAnimationFrame(move);
    } else if (!run && frame !== null) {
      cancelAnimationFrame(frame);
      frame = null;
      lastTime = null;
      remainder = 0;
    }
  }

  function setPlaying(value) {
    playing = value;
    toggle.setAttribute('aria-pressed', String(value));
    toggle.textContent = value ? 'Pause værktøjsbanner' : 'Afspil værktøjsbanner';
    update();
  }

  function resetControls() {
    toggle.hidden = desktop.matches || reduced.matches || wide.matches;
    hovering = false;
    setPlaying(false);
  }

  banner.addEventListener('mouseenter', () => {
    hovering = true;
    update();
  });
  banner.addEventListener('mouseleave', () => {
    hovering = false;
    update();
  });
  toggle.addEventListener('click', () => setPlaying(!playing));
  track.addEventListener('focus', update);
  track.addEventListener('blur', update);

  // Musetræk flytter selve sporet. Touch bruger browserens egen rulning.
  track.addEventListener('pointerdown', event => {
    if (event.pointerType !== 'mouse' || event.button !== 0) return;
    event.preventDefault();
    drag = { x: event.clientX, start: track.scrollLeft };
    track.setPointerCapture(event.pointerId);
    update();
  });
  track.addEventListener('pointermove', event => {
    if (drag && track.hasPointerCapture(event.pointerId)) {
      track.scrollLeft = drag.start + drag.x - event.clientX;
    }
  });
  track.addEventListener('lostpointercapture', () => {
    drag = null;
    update();
  });

  function pauseManual() {
    clearTimeout(resumeTimer);
    interacting = true;
    update();
  }

  function resumeLater() {
    clearTimeout(resumeTimer);
    resumeTimer = setTimeout(() => {
      interacting = false;
      update();
    }, 1500);
  }

  track.addEventListener('touchstart', pauseManual, { passive: true });
  track.addEventListener('touchend', resumeLater);
  track.addEventListener('touchcancel', resumeLater);
  track.addEventListener('wheel', () => {
    pauseManual();
    resumeLater();
  }, { passive: true });

  const observer = new IntersectionObserver(([entry]) => {
    visible = entry.intersectionRatio >= 0.5;
    update();
  }, { threshold: 0.5 });
  observer.observe(banner);
  document.addEventListener('visibilitychange', update);
  desktop.addEventListener('change', resetControls);
  reduced.addEventListener('change', resetControls);
  wide.addEventListener('change', resetControls);
  resetControls();
}

initMenu();
initFilters();
initContactForm();
initReviewDialogs();
initSkillsBanner();
