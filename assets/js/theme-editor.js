/* Admin -> Theme: a live preview on this page. The server checks and compiles what is saved. */
(() => {
  'use strict';
  const form = document.getElementById('theme');
  if (!form) return;
  const root = document.documentElement;
  const presets = JSON.parse(form.dataset.presets);
  const original = JSON.parse(form.elements.tokens.value);
  let preset = form.elements.preset.value;
  let tokens = { ...original };

  const HEX = /^#[0-9a-f]{6}$/i;
  const read = (name) => (tokens[name] ?? getComputedStyle(root).getPropertyValue(name)).trim();
  const luminance = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
    .map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4))
    .reduce((sum, v, i) => sum + v * [0.2126, 0.7152, 0.0722][i], 0);
  const contrast = (a, b) => { const [x, y] = [luminance(a), luminance(b)].sort((p, q) => q - p); return (x + 0.05) / (y + 0.05); };
  const ink = () => (contrast(read('--sp-accent'), '#10171f') >= contrast(read('--sp-accent'), '#ffffff') ? '#10171f' : '#ffffff');

  function report() {
    const pairs = [['Text on page', '--sp-text', '--sp-bg'], ['Muted on row', '--sp-text-muted', '--sp-surface-row'], ['Faint on row', '--sp-text-faint', '--sp-surface-row'],
      ['Accent on page', '--sp-accent', '--sp-bg'], ['Ink on accent', null, '--sp-accent'], ['Gold on surface', '--sp-gold', '--sp-surface']];
    document.querySelector('[data-contrast]').replaceChildren(...pairs.map(([label, front, back]) => {
      const ratio = contrast(front ? read(front) : ink(), read(back));
      const [grade, tone] = ratio >= 7 ? ['AAA', 'success'] : ratio >= 4.5 ? ['AA', 'success'] : ratio >= 3 ? ['AA large', 'caution'] : ['Fail', 'danger'];
      const row = document.createElement('div');
      row.className = 'd-flex align-items-center gap-2 py-1';
      for (const [text, cls] of [[label, 'flex-grow-1 fs-7'], [`${ratio.toFixed(1)}:1`, 'mono fs-8'], [grade, `sp-pill tone-${tone}`]]) {
        row.append(Object.assign(document.createElement('span'), { textContent: text, className: cls }));
      }
      return row;
    }));
  }

  function show() {
    for (const [name, value] of Object.entries(tokens)) root.style.setProperty(name, value);
    root.style.setProperty('--sp-on-accent', ink());
    document.querySelectorAll('[data-token]').forEach((el) => { el.value = read(el.dataset.token); });
    document.querySelectorAll('[data-hex]').forEach((el) => { if (el !== document.activeElement) el.value = read(el.dataset.hex); });
    document.querySelectorAll('[data-preset]').forEach((el) => el.classList.toggle('active', el.dataset.preset === preset));
    document.querySelector('[data-preset-name]').textContent = presets[preset]?.label ?? 'Custom';
    form.elements.preset.value = preset;
    form.elements.tokens.value = JSON.stringify(tokens);
    report();
  }
  const set = (changes) => { preset = 'custom'; tokens = { ...tokens, ...changes }; show(); };

  document.addEventListener('input', (e) => {
    const t = e.target;
    if (t.dataset.token) set({ [t.dataset.token]: t.value });
    else if (t.dataset.hex && HEX.test(t.value)) set({ [t.dataset.hex]: t.value });
    else if (t.id === 'radius') set({ '--sp-radius': `${t.value}px`, '--sp-radius-lg': `${Math.round(t.value * 1.6)}px` });
    else if (t.id === 'glass') set({ '--sp-shell-opacity': `${t.value}%` });
    else if (t.id === 'font') set({ '--sp-font-display': t.value });
  });
  document.addEventListener('click', (e) => {
    const pick = e.target.closest('[data-preset]');
    if (pick) { preset = pick.dataset.preset; tokens = { ...tokens, ...presets[preset].tokens }; show(); }
    if (e.target.closest('[data-export]')) {
      const url = URL.createObjectURL(new Blob([JSON.stringify({ name: preset, version: 1, tokens }, null, 2)], { type: 'application/json' }));
      Object.assign(document.createElement('a'), { href: url, download: 'swiftlys2-panel-theme.json' }).click();
      URL.revokeObjectURL(url);
    }
  });
  document.querySelector('[data-import]').addEventListener('change', async (e) => {
    try {
      const file = JSON.parse(await e.target.files[0].text());
      set(Object.fromEntries(Object.entries(file.tokens ?? {}).filter(([k, v]) => k in original && HEX.test(v))));
    } catch { alert('This file is not a theme.'); }
    e.target.value = '';
  });
  show();
})();
