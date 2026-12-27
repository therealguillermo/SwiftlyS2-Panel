/* Server browser: filters the cards that are on the page, by what is typed and by mode. */
(() => {
  'use strict';
  const input = document.querySelector('[data-filter]');
  let mode = '';
  const filter = () => {
    const wanted = input.value.trim().toLowerCase();
    let shown = 0;
    document.querySelectorAll('[data-search]').forEach((card) => {
      card.hidden = !card.dataset.search.includes(wanted) || (mode !== '' && card.dataset.is !== mode);
      shown += card.hidden ? 0 : 1;
    });
    document.querySelector('[data-nothing]').hidden = shown > 0;
  };
  input?.addEventListener('input', filter);
  const chips = document.querySelectorAll('[data-mode]');
  chips.forEach((chip) => chip.addEventListener('click', () => {
    mode = chip.dataset.mode;
    chips.forEach((c) => { c.classList.toggle('active', c === chip); c.setAttribute('aria-pressed', String(c === chip)); });
    filter();
  }));
})();
