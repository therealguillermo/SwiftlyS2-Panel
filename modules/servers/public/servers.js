/* Server browser: filters the cards that are on the page. */
(() => {
  'use strict';
  const input = document.querySelector('[data-filter]');
  input?.addEventListener('input', () => {
    const wanted = input.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('[data-search]').forEach((card) => {
      card.hidden = !card.dataset.search.includes(wanted);
      shown += card.hidden ? 0 : 1;
    });
    document.querySelector('[data-nothing]').hidden = shown > 0;
  });
})();
