/* SwiftlyS2 Panel: what every page needs. Pages work without it; this adds comfort. */
(() => {
  'use strict';

  // Values that come from the data. The CSP forbids style attributes, but not setting a property from here.
  for (const name of ['hue', 'lvl', 'share', 'val', 'min', 'max']) {
    document.querySelectorAll(`[data-${name}]`).forEach((el) => el.style.setProperty(`--${name}`, el.dataset[name]));
  }

  /**
   * A .sp-table-wrap.fit hides its table's .opt-1, then .opt-2, then .opt-3 columns, only as far as it must to fit.
   * The top menu keeps its labels only while they fit.
   */
  const menu = document.querySelector('.sp-topbar nav');
  const fit = () => {
    document.querySelectorAll('.sp-table-wrap.fit').forEach((wrap) => {
      wrap.classList.remove('sq-1', 'sq-2', 'sq-3');
      for (let i = 1; i <= 3 && wrap.scrollWidth > wrap.clientWidth; i++) wrap.classList.add(`sq-${i}`);
    });
    menu?.classList.remove('is-tight');
    menu?.classList.toggle('is-tight', menu.scrollWidth > menu.clientWidth);
  };
  let frame = 0;
  addEventListener('resize', () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(fit); });
  /** Where a menu is a scrolling row, start at the open page. */
  const start = () => document.querySelectorAll('.sp-side, .sp-topbar nav').forEach((side) => {
    const open = side.querySelector('.active');
    if (open) side.scrollLeft = open.offsetLeft - side.offsetLeft - (side.clientWidth - open.offsetWidth) / 2;
  });
  document.fonts?.ready.then(() => { fit(); start(); }); // icons have no width before their font is there
  fit();
  start();

  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => bootstrap.Tooltip.getOrCreateInstance(el));
  document.querySelectorAll('[data-toast]').forEach((el) => {
    // Errors stay until they are read.
    if (!el.classList.contains('tone-danger')) setTimeout(() => el.remove(), 5000);
    el.addEventListener('click', () => el.remove());
  });

  const sent = new Set();
  document.addEventListener('submit', (e) => {
    const question = e.target.dataset.confirm;
    if (question && !confirm(question)) e.preventDefault();
    // A double click sends a form once. After a while it may be sent again, should the answer never have come.
    if (e.defaultPrevented || e.target.method !== 'post') return;
    if (sent.has(e.target)) { e.preventDefault(); return; }
    sent.add(e.target);
    setTimeout(() => sent.delete(e.target), 5000);
  });
  // Back to a page that the browser kept as it was.
  addEventListener('pageshow', (e) => { if (e.persisted) sent.clear(); });
  document.addEventListener('click', (e) => {
    const copy = e.target.closest('[data-copy]');
    if (copy) { e.preventDefault(); navigator.clipboard?.writeText(copy.dataset.copy); }
  });
})();
