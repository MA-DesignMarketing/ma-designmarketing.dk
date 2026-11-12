'use strict';

// PhpStorm Preview og lokale HTML-filer åbner den lokale PHP-portal.
const localPreview = location.protocol === 'file:' || ['localhost', '127.0.0.1', '[::1]', '::1'].includes(location.hostname);
if (localPreview) {
  for (const link of document.querySelectorAll('[data-customer-portal]')) {
    link.href = 'http://localhost:8000/';
  }
}
