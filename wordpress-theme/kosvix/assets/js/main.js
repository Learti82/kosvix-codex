(function () {
  'use strict';

  const menuButton = document.querySelector('.menu-toggle');
  const menu = document.querySelector('.primary-nav');
  const searchButton = document.querySelector('.search-toggle');
  const searchPanel = document.querySelector('.search-panel');

  if (menuButton && menu) {
    menuButton.addEventListener('click', function () {
      const open = menu.classList.toggle('is-open');
      menuButton.setAttribute('aria-expanded', String(open));
    });
  }

  if (searchButton && searchPanel) {
    searchButton.addEventListener('click', function () {
      const open = searchPanel.classList.toggle('is-open');
      searchButton.setAttribute('aria-expanded', String(open));
      if (open) {
        const field = searchPanel.querySelector('input[type="search"]');
        if (field) field.focus();
      }
    });
  }

  document.querySelectorAll('[data-copy-url]').forEach(function (button) {
    button.addEventListener('click', async function () {
      try {
        await navigator.clipboard.writeText(window.location.href);
        const original = button.textContent;
        button.textContent = '✓';
        window.setTimeout(function () { button.textContent = original; }, 1600);
      } catch (error) {
        window.prompt('Kopjo lidhjen:', window.location.href);
      }
    });
  });
})();
