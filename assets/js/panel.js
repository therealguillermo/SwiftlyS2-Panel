/* SwiftlyS2 Panel: what every page needs. Pages work without it; this adds comfort. */
(() => {
  'use strict';

  // Values that come from the data. The CSP forbids style attributes, but not setting a property from here.
  for (const name of ['hue', 'lvl', 'share', 'val', 'min', 'max']) {
    document.querySelectorAll(`[data-${name}]`).forEach((el) => el.style.setProperty(`--${name}`, el.dataset[name]));
  }

  /** A .sp-table-wrap.fit hides its table's .opt-1, then .opt-2, then .opt-3 columns, only as far as it must to fit. */
  const fit = () => document.querySelectorAll('.sp-table-wrap.fit').forEach((wrap) => {
    wrap.classList.remove('sq-1', 'sq-2', 'sq-3');
    for (let i = 1; i <= 3 && wrap.scrollWidth > wrap.clientWidth; i++) wrap.classList.add(`sq-${i}`);
  });
  let frame = 0;
  addEventListener('resize', () => { cancelAnimationFrame(frame); frame = requestAnimationFrame(fit); });
  document.fonts?.ready.then(fit);
  fit();

  // Where the side menu is a scrolling row, start at the open page.
  document.querySelectorAll('.sp-side').forEach((side) => {
    const open = side.querySelector('.active');
    if (open) side.scrollLeft = open.offsetLeft - side.offsetLeft - (side.clientWidth - open.offsetWidth) / 2;
  });

  document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => bootstrap.Tooltip.getOrCreateInstance(el));
  document.querySelectorAll('[data-toast]').forEach((el) => {
    // Errors stay until they are read.
    if (!el.classList.contains('tone-danger')) setTimeout(() => el.remove(), 5000);
    el.addEventListener('click', () => el.remove());
  });

  document.addEventListener('submit', (e) => {
    const question = e.target.dataset.confirm;
    if (question && !confirm(question)) e.preventDefault();
  });
  document.addEventListener('click', (e) => {
    const copy = e.target.closest('[data-copy]');
    if (copy) { e.preventDefault(); navigator.clipboard?.writeText(copy.dataset.copy); }
  });
})();
