/* Admin -> Roles: filling the empty rule adds another one below it. */
(() => {
  'use strict';
  const list = document.querySelector('[data-links]');
  list?.addEventListener('change', (e) => {
    const row = e.target.closest('[data-blank]');
    if (!row || !row.querySelector('select').value) return;
    const next = row.cloneNode(true);
    next.querySelector('select').value = '';
    next.querySelector('input').value = '';
    delete row.dataset.blank;
    row.after(next);
  });
})();
