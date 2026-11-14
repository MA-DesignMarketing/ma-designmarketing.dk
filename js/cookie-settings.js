'use strict';
// Et almindeligt link til politikken fungerer også, hvis Cookiebot ikke er indlæst.
document.querySelectorAll('[data-cookie-settings]').forEach(link => {
  link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button > 0) return;
    if (typeof window.Cookiebot?.renew === 'function') {
      event.preventDefault();
      window.Cookiebot.renew();
    }
  });
});
