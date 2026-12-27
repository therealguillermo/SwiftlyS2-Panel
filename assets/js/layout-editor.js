/* Admin -> Layout: order by dragging or with the arrows. The order is the order of the hidden inputs. */
(() => {
  'use strict';
  let dragged = null;
  document.addEventListener('click', (e) => {
    const button = e.target.closest('[data-move]');
    if (!button) return;
    const item = button.closest('.sp-sort-item');
    if (button.dataset.move === '-1') item.previousElementSibling?.before(item);
    else item.nextElementSibling?.after(item);
    button.focus();
  });
  document.addEventListener('dragstart', (e) => {
    dragged = e.target.closest?.('.sp-sort-item') ?? null;
    if (!dragged) return;
    dragged.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
    e.dataTransfer.setData('text/plain', '');
  });
  document.addEventListener('dragover', (e) => {
    const over = e.target.closest?.('.sp-sort-item');
    if (!dragged || !over || over.parentElement !== dragged.parentElement) return;
    e.preventDefault();
    if (over === dragged) return;
    const box = over.getBoundingClientRect();
    if (e.clientY > box.top + box.height / 2) over.after(dragged); else over.before(dragged);
  });
  document.addEventListener('drop', (e) => { if (dragged) e.preventDefault(); });
  document.addEventListener('dragend', () => { dragged?.classList.remove('dragging'); dragged = null; });
})();
