// Property page photo viewer. Arrow keys and swipe step through; Esc closes (native <dialog>).
for (const gallery of document.querySelectorAll('[data-gallery]')) {
  const links = [...gallery.querySelectorAll('.mosaic a')], dialog = gallery.querySelector('dialog');
  const img = dialog.querySelector('img'), caption = dialog.querySelector('figcaption');
  let at = 0, startX = null;
  const show = n => {
    at = (n + links.length) % links.length;
    img.src = links[at].href;
    img.alt = links[at].querySelector('img').alt;
    caption.textContent = `${at + 1} / ${links.length} · ${links[at].dataset.caption ?? ''}`;
  };
  const open = n => { show(n); dialog.showModal(); };
  links.forEach((a, n) => a.addEventListener('click', e => { e.preventDefault(); open(n); }));
  const all = gallery.querySelector('[data-open]');
  if (all) { all.hidden = false; all.addEventListener('click', () => open(0)); }
  dialog.querySelector('[data-close]').addEventListener('click', () => dialog.close());
  dialog.querySelectorAll('[data-step]').forEach(b => b.addEventListener('click', () => show(at + Number(b.dataset.step))));
  dialog.addEventListener('keydown', e => { if (e.key === 'ArrowLeft') show(at - 1); if (e.key === 'ArrowRight') show(at + 1); });
  dialog.addEventListener('pointerdown', e => { startX = e.target === img ? e.clientX : null; });
  dialog.addEventListener('pointerup', e => { if (startX !== null && Math.abs(e.clientX - startX) > 40) show(at + (e.clientX < startX ? 1 : -1)); });
}
