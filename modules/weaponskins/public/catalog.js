/* Item catalog: downloads the lists one after another, each in a request of its own. */
(() => {
  'use strict';

  const all = document.querySelector('[data-ws-all]');
  const forms = [...document.querySelectorAll('[data-ws-list]')];
  if (!all) return;
  all.hidden = false;

  const update = async (form) => {
    const row = form.closest('tr');
    const state = row.querySelector('[data-state]');
    state.textContent = form.dataset.busy;
    try {
      const answer = await fetch(form.action, { method: 'POST', body: new FormData(form), headers: { Accept: 'application/json' } });
      const result = await answer.json();
      if (!answer.ok) throw new Error(result.error);
      row.querySelector('[data-count]').textContent = result.count.toLocaleString('en');
      state.textContent = form.dataset.done;
    } catch (e) {
      state.textContent = e instanceof SyntaxError || !e.message ? form.dataset.failed : e.message;
    }
  };

  const run = async (list) => {
    const buttons = [all, ...forms.map((f) => f.querySelector('button'))];
    buttons.forEach((b) => { b.disabled = true; });
    for (const form of list) await update(form);
    buttons.forEach((b) => { b.disabled = false; });
  };

  all.addEventListener('click', () => run(forms));
  forms.forEach((form) => form.addEventListener('submit', (e) => { e.preventDefault(); run([form]); }));
})();
