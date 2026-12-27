/* Skin changer: the wear slider, the name filter, and the picker for stickers, charms and patches. */
(() => {
  'use strict';

  document.querySelectorAll('[data-ws-filter]').forEach((input) => {
    input.addEventListener('input', () => {
      const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
      document.querySelectorAll('.sp-tile[data-name]').forEach((tile) => { tile.hidden = !words.every((w) => tile.dataset.name.includes(w)); });
    });
    // Enter would press the first tile of the form around it.
    input.addEventListener('keydown', (e) => { if (e.key === 'Enter') e.preventDefault(); });
  });

  const wear = document.querySelector('[data-ws-wear]');
  if (wear) {
    const [field, range, track] = [wear.querySelector('[name="wear"]'), wear.querySelector('[type="range"]'), wear.querySelector('.sp-wear')];
    const show = (value) => {
      const name = value < 0.07 ? 'fn' : value < 0.15 ? 'mw' : value < 0.38 ? 'ft' : value < 0.45 ? 'ww' : 'bs';
      track.style.setProperty('--val', value);
      wear.querySelectorAll('[data-exterior]').forEach((pill) => { pill.hidden = pill.dataset.exterior !== name; });
    };
    range.addEventListener('input', () => { field.value = range.value; show(Number(range.value)); });
    field.addEventListener('input', () => {
      const value = Number(field.value.replace(',', '.'));
      const isValid = field.value.trim() !== '' && value >= 0 && value <= 1;
      field.classList.toggle('is-invalid', !isValid);
      if (isValid) { range.value = value; show(value); }
    });
  }

  const dialog = document.getElementById('ws-picker');
  if (!dialog) return;
  const [search, found] = [dialog.querySelector('[type="search"]'), dialog.querySelector('.ws-found')];
  let slot = null;
  let request = null;
  let timer = 0;

  const picture = (item) => {
    if (!item.image) return Object.assign(document.createElement('i'), { className: 'bi bi-question-lg' });
    return Object.assign(document.createElement('img'), { src: item.image, alt: '', loading: 'lazy' });
  };

  const choose = (item) => {
    slot.previousElementSibling.value = item ? item.id : 0;
    slot.className = item ? `sp-slot filled r-${item.rarity}` : 'sp-slot';
    slot.title = item ? item.name : slot.dataset.empty;
    slot.setAttribute('aria-label', `${slot.dataset.label}: ${slot.title}`);
    slot.querySelectorAll('img, i').forEach((el) => el.remove());
    slot.append(item ? picture(item) : Object.assign(document.createElement('i'), { className: 'bi bi-plus-lg' }));
    bootstrap.Modal.getInstance(dialog).hide();
  };

  const tile = (item) => {
    const el = Object.assign(document.createElement('button'), { type: 'button', className: `sp-tile rarity r-${item.rarity}` });
    const thumb = Object.assign(document.createElement('span'), { className: 'sp-tile-thumb' });
    thumb.append(picture(item));
    el.append(thumb, Object.assign(document.createElement('span'), { className: 'sp-tile-name', textContent: item.name, title: item.name }));
    el.addEventListener('click', () => choose(item));
    return el;
  };

  const load = async () => {
    request?.abort();
    request = new AbortController();
    const url = new URL(slot.dataset.find, location.href);
    url.searchParams.set('q', search.value);
    try {
      const answer = await fetch(url, { signal: request.signal });
      if (!answer.ok) throw new Error(String(answer.status));
      const items = await answer.json();
      found.replaceChildren(...(items.length ? items.map(tile) : [dialog.dataset.nothing]));
    } catch (e) {
      if (e.name !== 'AbortError') found.replaceChildren(dialog.dataset.failed);
    }
  };

  document.querySelectorAll('[data-ws-pick]').forEach((button) => button.addEventListener('click', () => {
    slot = button;
    dialog.querySelector('.modal-title').textContent = button.dataset.title;
    search.value = '';
    found.replaceChildren();
    bootstrap.Modal.getOrCreateInstance(dialog).show();
    load();
  }));
  dialog.addEventListener('shown.bs.modal', () => search.focus());
  dialog.querySelector('[data-ws-clear]').addEventListener('click', () => choose(null));
  search.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(load, 200); });
})();
