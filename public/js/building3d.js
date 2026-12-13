// The 3D building section: list, unit panels and room-by-room photos work as plain HTML; this script adds selection,
// the photo gallery (gallery.js, Swiper) and, on demand, the WebGL model (building3d-scene.js, about 150 KB gzipped, loaded only when asked for).
const root = document.getElementById('diamond');
if (root) {
  const $ = (s, el = root) => el.querySelector(s), $$ = (s, el = root) => [...el.querySelectorAll(s)];
  const units = JSON.parse($('[data-b3d-units]').textContent);
  const stage = $('[data-b3d-stage]'), status = $('[data-b3d-status]'), tip = $('[data-b3d-tip]'), side = $('[data-b3d-side]');
  const start = $('[data-b3d-start]');
  const t = { // UI text that only JS shows; Macedonian when the page is.
    loading: { mk: 'Моделот се вчитува…', en: 'Loading the model…' },
    nogl: { mk: '3D не е достапно во овој прелистувач. Листата работи и без него.', en: '3D is not available in this browser. The list works without it.' },
    floor: { mk: 'Кат', en: 'Floor' }, apts: { mk: 'стана', en: 'apartments' },
  };
  const lang = document.documentElement.lang === 'mk' ? 'mk' : 'en', tr = k => t[k][lang];
  let scene = null, current = null, load = null;
  const view = $('[data-b3d-interior]'), card = $('[data-b3d-card]'), rail = $('[data-i-rail]', card);
  root.classList.add('js'); // the list becomes a drawer, opened by "Browse"

  function listing(open) {
    root.classList.toggle('listing', open);
    scene?.frame(open);
    $$('[data-b3d-browse]').forEach(a => a.setAttribute('aria-expanded', open));
  }

  // Photo gallery (Swiper, public/js/gallery.js): loaded the first time an apartment opens, one per apartment.
  const galleries = new Map();
  function gallery(panel) {
    const el = $('[data-b3d-gallery]', panel);
    if (!el) return Promise.resolve(null);
    if (!galleries.has(panel)) galleries.set(panel, import(`./gallery.js?v=${root.dataset.g}`)
      .then(({ gallery }) => gallery(el, $('[data-b3d-thumbs]', panel), {
        onRoom: i => $$('[data-room-tab]', panel).forEach((a, n) => n === i ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current')),
      }))
      .catch(err => { console.error(err); return null; }));
    return galleries.get(panel);
  }

  // Concept interior: every apartment gets the same example rooms. A room shows this listing's photos of that kind, or,
  // when the listing has none, all its photos (and the card says so).
  const layout = JSON.parse(view.dataset.rooms);
  const roomsOf = panel => {
    const all = $$('figure[data-room] img', panel);
    return !all.length ? [] : layout.map(({ kind, name }) => {
      const own = $$(`[data-room-tab][data-kind="${kind}"]`, panel).flatMap(a => $$(`figure[data-room="${a.dataset.roomTab}"] img`, panel));
      return { kind, name, title: own.length ? name : `${name} · ${view.dataset.all}`, photos: own.length ? own : all };
    });
  };

  function closePanels() { $$('.b3d-unit.on').forEach(p => { galleries.get(p)?.then(g => g?.stop()); p.classList.remove('on'); }); root.classList.remove('picked'); }
  function openPanel(panel, slug) {
    closePanels();
    panel.classList.add('on'); root.classList.add('picked');
    gallery(panel).then(g => current === slug && g?.play());
    panel.scrollTop = 0;
    panel.focus({ preventScroll: true });
  }

  // Floating photo carousel of the room being looked at.
  let rooms = [], shown = null;
  function showRoom(i) {
    shown = i; card.hidden = i == null;
    if (i == null) return;
    $('[data-i-name]', card).textContent = rooms[i].title;
    rail.replaceChildren(...rooms[i].photos.map(p => { const img = document.createElement('img'); img.loading = 'lazy'; img.src = p.src; img.alt = p.alt; return img; }));
    rail.scrollLeft = 0; count();
  }
  const at = () => Math.round(rail.scrollLeft / (rail.clientWidth || 1));
  const count = () => { $('[data-i-count]', card).textContent = `${at() + 1} / ${rail.children.length}`; };
  const step = d => rail.scrollTo({ left: ((at() + d + rail.children.length) % rail.children.length) * rail.clientWidth, behavior: 'smooth' });
  rail.addEventListener('scroll', count, { passive: true });
  function place(x, y) { // keep the card floating over its room, but inside the stage
    const w = card.offsetWidth / 2, h = card.offsetHeight;
    card.style.left = Math.max(w + 12, Math.min(stage.clientWidth - w - 12, x)) + 'px';
    card.style.top = Math.max(h + 70, Math.min(stage.clientHeight - 12, y)) + 'px';
  }

  function enterInterior(panel, level) {
    rooms = roomsOf(panel);
    const labels = rooms.map((r, i) => {
      const b = document.createElement('button'); b.type = 'button'; b.textContent = r.name; b.dataset.iLabel = i; return b;
    });
    $('[data-i-labels]', view).replaceChildren(...labels);
    $('[data-i-title]', view).textContent = $('h3', panel).textContent;
    closePanels();
    listing(false);
    view.hidden = false; root.classList.add('inside');
    scene.enter(rooms, level, { labels, onSelect: showRoom, onMove: place });
    root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    $('[data-i-back]', view).focus({ preventScroll: true });
  }

  function leaveInterior() {
    scene?.leave(); showRoom(null);
    view.hidden = true; root.classList.remove('inside');
  }

  // Picking an apartment: the camera flies to its floor, then steps into the 3D interior, all in this section.
  // The model is loaded first if it is not running yet. Without WebGL or without photos, the details panel opens instead.
  function select(slug, { fromScene = false } = {}) {
    const panel = $(`[data-unit-panel="${CSS.escape(slug)}"]`);
    if (!panel) return;
    current = slug;
    const floor = units.find(u => u.slug === slug)?.floor ?? null;
    const cut = floor ?? 12; // where the model opens; an example level when the listing states no floor
    leaveInterior();
    if (!fromScene) scene?.focus(cut);
    const open = () => {
      if (current !== slug) return; // closed or changed while the camera was flying
      history.replaceState(null, '', '#u-' + slug);
      if (scene && roomsOf(panel).length) enterInterior(panel, cut); else openPanel(panel, slug);
    };
    const wait = () => (matchMedia('(prefers-reduced-motion: reduce)').matches ? open() : setTimeout(open, 1550)); // after the floor has opened
    if (!roomsOf(panel).length || !load) open();
    else if (scene) wait();
    else load().then(() => { if (current !== slug) return; if (scene) { listing(false); scene.focus(cut); wait(); } else open(); });
  }

  // One step back: details over the interior → the interior; a room → the whole apartment; the apartment → the building.
  function back() {
    if (!view.hidden) {
      if (root.classList.contains('picked')) { closePanels(); return $('[data-i-back]', view).focus({ preventScroll: true }); }
      if (shown != null) return scene.room(null);
    }
    const was = current;
    closePanels(); leaveInterior();
    current = null;
    history.replaceState(null, '', location.pathname + location.search);
    scene?.overview();
    (root.classList.contains('listing') && $(`[data-unit="${CSS.escape(was)}"]`) || $('[data-b3d-browse]')).focus({ preventScroll: true });
  }

  root.addEventListener('click', e => {
    if (e.target.matches('.b3d-unit.on')) return back(); // click on the backdrop
    const a = e.target.closest('a, button');
    if (!a) return;
    if (a.dataset.iLabel) scene.room(+a.dataset.iLabel);
    else if (a.hasAttribute('data-i-back')) { showRoom(null); back(); }
    else if (a.hasAttribute('data-i-details')) openPanel($(`[data-unit-panel="${CSS.escape(current)}"]`), current);
    else if (a.dataset.iStep) step(+a.dataset.iStep);
    else if (a.hasAttribute('data-i-close')) scene.room(null);
    else if (a.hasAttribute('data-b3d-3d')) select(a.closest('[data-unit-panel]').dataset.unitPanel);
    else if (a.dataset.unit) { e.preventDefault(); select(a.dataset.unit); }
    else if (a.hasAttribute('data-b3d-back')) { e.preventDefault(); back(); }
    else if (a.hasAttribute('data-b3d-browse')) { e.preventDefault(); listing(!root.classList.contains('listing')); }
    else if (a.dataset.roomTab) {
      e.preventDefault();
      const p = a.closest('[data-unit-panel]');
      gallery(p).then(g => g?.toRoom(+a.dataset.roomTab));
      if (matchMedia('(max-width: 979px)').matches) $('[data-b3d-gallery]', p).scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
  root.addEventListener('keydown', e => { if (e.key !== 'Escape') return; if (current) back(); else if (root.classList.contains('listing')) listing(false); });

  // Hovering a unit in the list lights its floor in the model.
  root.addEventListener('pointerover', e => { const a = e.target.closest('[data-unit]'); if (a && scene && !current) scene.hover(units.find(u => u.slug === a.dataset.unit)?.floor ?? null); });
  root.addEventListener('pointerout', e => { if (e.target.closest('[data-unit]') && scene && !current) scene.hover(null); });

  // 3D: only with WebGL; loads on the button, or by itself on a desktop that has room for it.
  const gl = (() => { try { return !!document.createElement('canvas').getContext('webgl2'); } catch { return false; } })();
  if (!gl) { status.textContent = tr('nogl'); }
  else {
    start.hidden = false;
    $$('[data-unit-panel]').forEach(p => { if (roomsOf(p).length) $('[data-b3d-3d]', p).hidden = false; });
    let loading = null;
    load = () => loading ??= (async () => {
      start.hidden = true; status.textContent = tr('loading');
      try {
        const { mount } = await import(`./building3d-scene.js?v=${root.dataset.v}`);
        scene = mount(stage, units, {
          onFloor(floor) { // a lit floor was clicked
            const here = units.filter(u => u.floor === floor);
            if (here.length === 1) return select(here[0].slug, { fromScene: true });
            if (current) back();
            listing(true);
            $$('[data-unit]').forEach(a => a.classList.toggle('hot', here.some(u => u.slug === a.dataset.unit)));
            $$('[data-unit]').find(a => a.classList.contains('hot'))?.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
          },
          onHover(floor, x, y) {
            if (floor == null) { tip.hidden = true; return; }
            const here = units.filter(u => u.floor === floor);
            tip.innerHTML = '';
            const b = document.createElement('b'); b.textContent = `${tr('floor')} ${floor}`; tip.append(b);
            tip.append(here.length === 1 ? here[0].title : `${here.length} ${tr('apts')}`);
            tip.style.left = x + 'px'; tip.style.top = y + 'px'; tip.hidden = false;
          },
        });
        root.classList.add('live'); status.textContent = '';
        scene.frame(root.classList.contains('listing'), true);
        if (current) scene.focus(units.find(u => u.slug === current)?.floor ?? null, true);
      } catch (err) {
        console.error(err); status.textContent = tr('nogl'); loading = null;
      }
    })();
    start.addEventListener('click', load);
    document.querySelector('[data-tour-link]')?.addEventListener('click', load);
    if (location.hash === '#diamond') load();
    const roomy = matchMedia('(min-width: 1024px) and (pointer: fine)').matches && !navigator.connection?.saveData;
    if (roomy) new IntersectionObserver((es, io) => { if (es[0].isIntersecting) { io.disconnect(); load(); } }, { rootMargin: '200px' }).observe(stage);
  }

  // A deep link (#u-rem-…) opens that apartment.
  const deep = location.hash.startsWith('#u-') && location.hash.slice(3);
  if (deep) select(deep);
}
