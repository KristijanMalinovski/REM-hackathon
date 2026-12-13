// WebGL model for the home-page 3D building. Bundled with three into public/js/building3d-scene.js:
//   npm install && npm run build:3d   (three and esbuild are pinned in package.json; commit the output, the site has no build step)
// The complex is an ILLUSTRATIVE massing (podium + three towers of different heights), labelled as such on the page.
// Listings give only a floor number, never the tower or the place on the floor, so a selection cuts every tower at that
// floor and lights the whole level; nothing here points at one tower or one window.
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { interior } from './interior.js';

const H = 3.2;                 // storey height, metres
const PODIUM = 3;              // levels 0-2 are the podium (the listings mention the mall)
const TOWERS = [               // illustrative: x, z, width, depth, top level. Every tower is taller than the highest stated
  [-25, -4, 18, 16, 20],       // floor, so a cut at any listed floor runs through all three and never singles one out.
  [2, 4, 20, 18, 23],
  [27, -6, 16, 16, 21],
];
const GOLD = 0xcdb27a;
const ease = t => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);

function rng(seed) { return () => ((seed = (seed + 0x6d2b79f5) | 0), (((seed ^ (seed >>> 15)) * (1 | seed)) >>> 0) / 4294967296); }

// Façade textures: mullion grid for colour, random lit windows for emission (a few variants so floors differ).
function facadeTextures() {
  const cols = 10, w = 512, h = 64;
  const c = document.createElement('canvas'); c.width = w; c.height = h;
  const g = c.getContext('2d');
  const grad = g.createLinearGradient(0, 0, 0, h); grad.addColorStop(0, '#2a3a4f'); grad.addColorStop(1, '#16212f');
  g.fillStyle = grad; g.fillRect(0, 0, w, h);
  g.fillStyle = '#56606c';
  for (let i = 0; i <= cols; i++) g.fillRect(i * (w / cols) - 2, 0, 4, h);
  g.fillRect(0, h * 0.78, w, 2);
  const map = new THREE.CanvasTexture(c); map.colorSpace = THREE.SRGBColorSpace; map.anisotropy = 4;
  const lit = [];
  const r = rng(7);
  for (let v = 0; v < 6; v++) {
    const e = document.createElement('canvas'); e.width = w; e.height = h;
    const eg = e.getContext('2d'); eg.fillStyle = '#000'; eg.fillRect(0, 0, w, h);
    for (let i = 0; i < cols; i++) {
      if (r() > 0.3) continue;
      const lg = eg.createLinearGradient(0, 0, 0, h); const k = 0.55 + r() * 0.45;
      lg.addColorStop(0, `rgba(255,196,120,${k * 0.55})`); lg.addColorStop(1, `rgba(255,214,160,${k})`);
      eg.fillStyle = lg; eg.fillRect(i * (w / cols) + 3, 2, w / cols - 6, h * 0.74);
    }
    const t = new THREE.CanvasTexture(e); t.colorSpace = THREE.SRGBColorSpace; lit.push(t);
  }
  return { map, lit };
}

export function mount(stage, units, { onFloor, onHover }) {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const small = matchMedia('(max-width: 767px), (pointer: coarse)').matches;
  const remLevels = new Set(units.map(u => u.floor).filter(f => f != null));

  const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'high-performance' });
  renderer.setPixelRatio(Math.min(devicePixelRatio, small ? 1.5 : 2));
  renderer.toneMapping = THREE.AgXToneMapping;
  renderer.toneMappingExposure = 1.15;
  renderer.shadowMap.enabled = !small;
  renderer.shadowMap.type = THREE.PCFShadowMap;
  renderer.domElement.setAttribute('aria-hidden', 'true'); // the list beside it is the accessible control
  stage.prepend(renderer.domElement);

  const scene = new THREE.Scene();
  const pmrem = new THREE.PMREMGenerator(renderer);
  scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
  scene.environmentIntensity = 0.55;
  pmrem.dispose();
  scene.fog = new THREE.Fog(0x15233a, 230, 520);

  const camera = new THREE.PerspectiveCamera(30, 1, 1, 900);
  const controls = new OrbitControls(camera, renderer.domElement);
  controls.enableDamping = true; controls.dampingFactor = 0.06;
  controls.enablePan = false; controls.maxPolarAngle = 1.42; controls.minPolarAngle = 0.35;
  controls.autoRotate = !reduce; controls.autoRotateSpeed = 0.35;
  renderer.domElement.style.touchAction = 'pan-y'; // vertical swipes still scroll the page on phones

  // Light: low warm sun at dusk, cool sky fill.
  scene.add(new THREE.HemisphereLight(0x9db3d6, 0x1b1510, 0.9));
  const sun = new THREE.DirectionalLight(0xffc890, 2.6);
  sun.position.set(-130, 70, 90);
  sun.castShadow = !small;
  Object.assign(sun.shadow.camera, { left: -95, right: 95, top: 95, bottom: -95, near: 20, far: 420 });
  sun.shadow.mapSize.set(2048, 2048); sun.shadow.bias = -0.0004; sun.shadow.normalBias = 0.03;
  scene.add(sun);

  // Materials (shared where nothing per-floor changes).
  const concrete = new THREE.MeshStandardMaterial({ color: 0xb9b2a6, roughness: 0.85 });
  const balustrade = new THREE.MeshStandardMaterial({ color: 0xa9c2d6, roughness: 0.05, metalness: 0.2, transparent: true, opacity: 0.28 });
  const goldLine = new THREE.MeshBasicMaterial({ color: GOLD, toneMapped: false, transparent: true, opacity: 0.85 });
  const goldLineOn = new THREE.MeshBasicMaterial({ color: GOLD, toneMapped: false });
  const shellMats = new Map(); // one per REM floor, shared by the three towers, so a floor lights everywhere at once
  const shellMat = level => shellMats.get(level) ?? shellMats.set(level, new THREE.MeshBasicMaterial({ color: GOLD, transparent: true, opacity: 0, depthWrite: false, toneMapped: false })).get(level);
  const { map, lit } = facadeTextures();

  // Ground: a shadow catcher over the CSS dusk gradient, a plaza, and a few abstract neighbours.
  const ground = new THREE.Mesh(new THREE.PlaneGeometry(900, 900), new THREE.ShadowMaterial({ opacity: 0.38 }));
  ground.rotation.x = -Math.PI / 2; ground.receiveShadow = true; scene.add(ground);
  const plaza = new THREE.Mesh(new THREE.PlaneGeometry(120, 84), new THREE.MeshStandardMaterial({ color: 0x2b3646, roughness: 0.95 }));
  plaza.rotation.x = -Math.PI / 2; plaza.position.y = 0.02; plaza.receiveShadow = true; scene.add(plaza);
  const clay = new THREE.MeshStandardMaterial({ color: 0x3a475a, roughness: 0.9 });
  const r = rng(3);
  for (let i = 0; i < 14; i++) {
    const a = (i / 14) * Math.PI * 2 + r() * 0.3, d = 95 + r() * 60, bh = 6 + r() * 18;
    const m = new THREE.Mesh(new THREE.BoxGeometry(14 + r() * 16, bh, 12 + r() * 14), clay);
    m.position.set(Math.cos(a) * d, bh / 2, Math.sin(a) * d); m.rotation.y = r() * 0.4;
    m.castShadow = m.receiveShadow = !small; scene.add(m);
  }

  // Podium with a lit shopfront band.
  const podium = new THREE.Mesh(new THREE.BoxGeometry(82, PODIUM * H, 46), concrete);
  podium.position.y = (PODIUM * H) / 2; podium.castShadow = podium.receiveShadow = true; scene.add(podium);
  const shop = new THREE.Mesh(new THREE.BoxGeometry(82.3, 3.4, 46.3),
    new THREE.MeshStandardMaterial({ color: 0x1a2330, emissive: 0xffc98f, emissiveIntensity: 0.35, roughness: 0.2, metalness: 0.5 }));
  shop.position.y = 2.1; scene.add(shop);

  // Towers: one group per floor, so a cutaway can lift everything above a level.
  const floors = [];     // { group, level, glass, strip, baseY }
  const pickables = [];
  const glassGeo = new Map();
  TOWERS.forEach(([x, z, w, d, top], ti) => {
    for (let level = PODIUM; level <= top + 1; level++) {
      const g = new THREE.Group(); g.position.set(x, level * H, z);
      const roof = level === top + 1;
      const slab = new THREE.Mesh(new THREE.BoxGeometry(w + 0.5, roof ? 1.1 : 0.35, d + 0.5), concrete);
      slab.position.y = roof ? 0.55 : 0.175; slab.castShadow = slab.receiveShadow = true; g.add(slab);
      let glass = null, strip = null;
      if (!roof) {
        const key = `${w}x${d}`;
        if (!glassGeo.has(key)) glassGeo.set(key, new THREE.BoxGeometry(w - 0.6, H - 0.35, d - 0.6));
        const rem = remLevels.has(level);
        glass = new THREE.Mesh(glassGeo.get(key), new THREE.MeshStandardMaterial({
          map, emissiveMap: lit[(level * 7 + ti * 3) % lit.length], emissive: 0xffffff,
          emissiveIntensity: rem ? 1.1 : 0.55, metalness: 0.55, roughness: 0.14, transparent: true,
        }));
        glass.position.y = 0.35 + (H - 0.35) / 2; glass.castShadow = true;
        glass.userData.level = level; g.add(glass); pickables.push(glass);
        // Balconies on the front, alternating sides for rhythm.
        const bw = w * 0.62, side = level % 2 ? 1 : -1;
        const bal = new THREE.Mesh(new THREE.BoxGeometry(bw, 0.3, 1.7), concrete);
        bal.position.set(side * (w - bw) / 2, 0.15, d / 2 + 0.85); bal.castShadow = true; g.add(bal);
        const rail = new THREE.Mesh(new THREE.BoxGeometry(bw, 1.05, 0.05), balustrade);
        rail.position.set(side * (w - bw) / 2, 0.82, d / 2 + 1.68); g.add(rail);
        if (rem) { // a hairline of gold where REM manages apartments on this floor (in some tower; which one is not published)
          strip = new THREE.Mesh(new THREE.BoxGeometry(w + 0.56, 0.16, d + 0.56), goldLine);
          strip.position.y = 0.38; strip.userData.level = level; g.add(strip); pickables.push(strip);
          const shell = new THREE.Mesh(new THREE.BoxGeometry(w + 1.2, H - 0.25, d + 1.2), shellMat(level));
          shell.position.y = H / 2; shell.renderOrder = 2; shell.userData.level = level; g.add(shell); pickables.push(shell);
        }
      }
      scene.add(g);
      floors.push({ group: g, level, ti, glass, strip, baseY: level * H });
    }
  });

  // Cutaway extras: a datum plane at the chosen floor and warm light on the exposed floor plates.
  const datum = new THREE.Group(); datum.visible = false; scene.add(datum);
  const dp = new THREE.Mesh(new THREE.PlaneGeometry(108, 70), new THREE.MeshBasicMaterial({ color: GOLD, transparent: true, opacity: 0.07, depthWrite: false, side: THREE.DoubleSide, toneMapped: false }));
  dp.rotation.x = -Math.PI / 2; datum.add(dp);
  datum.add(new THREE.LineSegments(new THREE.EdgesGeometry(new THREE.BoxGeometry(108, 0.01, 70)), new THREE.LineBasicMaterial({ color: GOLD, transparent: true, opacity: 0.6, toneMapped: false })));
  const plateLights = TOWERS.map(([x, z]) => { const l = new THREE.PointLight(0xffd29a, 0, 26, 1.6); l.position.set(x, 0, z); scene.add(l); return l; });

  // Tweens.
  const tweens = [];
  const tween = (dur, fn) => new Promise(done => {
    if (reduce) { fn(1); return done(); }
    tweens.push({ t0: performance.now(), dur, fn, done });
  });

  let focusLevel = null, hoverLevel = null, lift = 0, shift = 0.15;
  const viewDist = () => {
    const v = Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * 2;
    return Math.max(112 / v, 122 / (v * camera.aspect));
  };
  const OVERVIEW_T = new THREE.Vector3(2, 33, 0);
  const overviewPos = () => OVERVIEW_T.clone().add(new THREE.Vector3(0.62, 0.22, 0.72).normalize().multiplyScalar(viewDist()));

  function paint() {
    for (const f of floors) {
      const above = focusLevel != null && f.level > focusLevel;
      f.group.position.y = f.baseY + (above ? lift * (16 + (f.level - focusLevel) * 0.5) : 0);
      if (!f.glass) continue;
      const on = f.level === (hoverLevel ?? focusLevel);
      f.glass.material.emissive.setHex(on ? GOLD : 0xffffff);
      f.glass.material.emissiveIntensity = on ? 1.6 : remLevels.has(f.level) ? 1.1 : 0.55;
      f.glass.material.opacity = f.level === focusLevel ? 1 - 0.8 * lift : 1;
      if (f.strip) f.strip.material = on ? goldLineOn : goldLine;
    }
    const lit = hoverLevel ?? focusLevel;
    shellMats.forEach((m, lv) => { m.opacity = lv === lit ? (lv === focusLevel ? 0.12 : 0.4) : 0; });
    datum.visible = focusLevel != null && lift > 0.01 && !inside;
    if (datum.visible) { datum.position.y = focusLevel * H + 0.4; dp.material.opacity = 0.07 * lift; }
    plateLights.forEach(l => { l.intensity = focusLevel != null ? (inside ? 25 : 260) * lift : 0; if (focusLevel != null) l.position.y = focusLevel * H + 2.2; });
  }

  async function fly(toPos, toTarget, dur = 1500) {
    const p0 = camera.position.clone(), t0 = controls.target.clone();
    await tween(dur, k => { camera.position.lerpVectors(p0, toPos, k); controls.target.lerpVectors(t0, toTarget, k); });
  }

  let idle;
  const pauseSpin = () => { controls.autoRotate = false; clearTimeout(idle); };
  const resumeSpin = () => { clearTimeout(idle); if (!reduce) idle = setTimeout(() => { if (focusLevel == null) controls.autoRotate = true; }, 6000); };
  controls.addEventListener('start', pauseSpin);
  controls.addEventListener('end', resumeSpin);

  // Apartment interior (interior.js), set into the building: it stands on the cut floor of the middle tower, under the
  // lifted storeys. The tower is illustrative (not published), and the page says so.
  let inside = null; // { group, spots, labels, hidden, room, onSelect, onMove }
  const HOME = 1, SCALE = 1.45; // which tower, and how much of its footprint the rooms fill
  const settle = () => tweens.splice(0).forEach(tw => { tw.fn(1); tw.done(); });
  const insideDist = w => (w + 2.5) / (Math.tan(THREE.MathUtils.degToRad(camera.fov / 2)) * 2 * Math.min(1, camera.aspect));
  const world = v => v.multiplyScalar(SCALE).add(inside.group.position);
  const slide = to => { const from = shift; return tween(700, k => { shift = from + (to - from) * k; resize(); }); };

  function room(i, dur = 900) {
    if (!inside) return;
    inside.room = i;
    const s = inside.spots[i];
    const tgt = world(s ? s.centre.clone().add(new THREE.Vector3(0, 0.6, -s.depth * 0.25)) : new THREE.Vector3(0, 0.6, 0));
    const dist = s ? insideDist(s.size * SCALE + 4) : insideDist(inside.width * SCALE * 1.2);
    // Looking in from the front, low enough to pass under the lifted storeys.
    const dir = s ? new THREE.Vector3(0, 0.7, 0.71) : new THREE.Vector3(0.16, 0.56, 0.81).normalize();
    inside.labels.forEach((b, n) => b.setAttribute('aria-pressed', String(n === i)));
    inside.onSelect(i);
    settle();
    slide(0);
    fly(tgt.clone().add(dir.multiplyScalar(dist)), tgt, dur);
  }

  // Keeps the room name tags (and whatever follows the selected room) on their rooms.
  const project = v => { const p = v.clone().project(camera), b = stage.getBoundingClientRect(); return [(p.x + 1) / 2 * b.width, (1 - p.y) / 2 * b.height]; };
  function follow() {
    inside.spots.forEach((s, i) => {
      const [x, y] = project(world(s.centre.clone().setY(1.5)));
      inside.labels[i].style.transform = `translate(${x}px,${y}px) translate(-50%,-50%)`;
    });
    const s = inside.spots[inside.room];
    if (s) inside.onMove(...project(world(s.centre.clone().add(new THREE.Vector3(0, 1.8, -s.depth * 0.2)))));
  }

  const api = {
    enter(rooms, level, { labels, onSelect, onMove }) {
      api.leave();
      settle(); pauseSpin(); pointer = null; onHover(null);
      const built = interior(rooms);
      // Open up the home tower's cut floor: everything on it but the slab makes way for the rooms.
      const hidden = floors.find(f => f.ti === HOME && f.level === level).group.children.slice(1).filter(o => o.visible);
      hidden.forEach(o => { o.visible = false; });
      const [x, z] = TOWERS[HOME];
      built.group.position.set(x, level * H + 0.35 + 0.16 * SCALE, z);
      built.group.scale.setScalar(SCALE);
      scene.add(built.group);
      inside = { ...built, labels, onSelect, onMove, hidden, room: null };
      controls.minDistance = 8;
      paint();
      room(null, 1100);
    },
    room,
    leave() {
      if (!inside) return;
      settle();
      scene.remove(inside.group);
      inside.hidden.forEach(o => { o.visible = true; });
      inside = null;
      paint(); resize();
      slide(0.15);
    },
    async focus(level, instant = false) {
      pauseSpin();
      if (level == null) return api.overview(); // floor not published: show the whole complex
      const from = lift, wasOther = focusLevel != null && focusLevel !== level;
      if (wasOther) await tween(450, k => { lift = from * (1 - k); paint(); });
      focusLevel = level; hoverLevel = null;
      const tgt = new THREE.Vector3(2, level * H + 1.6, 0);
      const dir = camera.position.clone().sub(controls.target).setY(0).normalize();
      const pos = tgt.clone().add(dir.multiplyScalar(viewDist() * 0.62)).add(new THREE.Vector3(0, 30, 0));
      const start = wasOther ? 0 : lift;
      if (instant) { camera.position.copy(pos); controls.target.copy(tgt); lift = 1; paint(); return; }
      await Promise.all([fly(pos, tgt), tween(1300, k => { lift = start + (1 - start) * k; paint(); })]);
    },
    async overview() {
      const from = lift;
      await Promise.all([fly(overviewPos(), OVERVIEW_T, 1300), tween(900, k => { lift = from * (1 - k); paint(); })]);
      focusLevel = null; paint(); resumeSpin();
    },
    hover(level) { hoverLevel = level != null && remLevels.has(level) ? level : null; paint(); },
    // Where the building sits in the frame: right of the title on wide screens, centred-left while the list drawer is open.
    async frame(drawer, instant = false) {
      const from = shift, to = drawer ? 0.02 : 0.15;
      if (instant) { shift = to; return resize(); }
      await tween(600, k => { shift = from + (to - from) * k; resize(); });
    },
  };

  // Picking: only floors where REM manages apartments react.
  const ray = new THREE.Raycaster(), ndc = new THREE.Vector2();
  let pointer = null, down = null;
  const el = renderer.domElement;
  el.addEventListener('pointermove', e => { pointer = e; });
  el.addEventListener('pointerleave', () => { pointer = null; hoverLevel = null; onHover(null); el.style.cursor = ''; paint(); });
  el.addEventListener('pointerdown', e => { down = [e.clientX, e.clientY]; });
  el.addEventListener('pointerup', e => {
    if (!down || Math.hypot(e.clientX - down[0], e.clientY - down[1]) > 6) return;
    if (inside) {
      let o = aim(e).intersectObject(inside.group, true)[0]?.object;
      while (o && o.userData.room == null) o = o.parent;
      if (o) room(o.userData.room);
      return;
    }
    const lv = pick(e);
    if (lv != null) { onHover(null); onFloor(lv); api.focus(lv); }
  });
  function aim(e) {
    const b = el.getBoundingClientRect();
    ndc.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1);
    ray.setFromCamera(ndc, camera);
    return ray;
  }
  function pick(e) {
    const hit = aim(e).intersectObjects(pickables, false).find(h => remLevels.has(h.object.userData.level));
    return hit ? hit.object.userData.level : null;
  }

  function resize() {
    const { width, height } = stage.getBoundingClientRect();
    renderer.setSize(width, height, false);
    camera.aspect = width / Math.max(1, height);
    // Off-centre framing leaves room for the title: to the right on wide screens, upward on narrow ones (title at the bottom).
    const wide = width > 900;
    camera.setViewOffset(width, height, wide ? -shift * width : 0, wide ? 0 : 0.14 * height, width, height);
    controls.minDistance = inside ? 8 : viewDist() * 0.35; controls.maxDistance = viewDist() * 1.5;
  }
  new ResizeObserver(resize).observe(stage);
  resize();
  camera.position.copy(overviewPos()); controls.target.copy(OVERVIEW_T);
  paint();

  function tick(now) {
    for (let i = tweens.length - 1; i >= 0; i--) {
      const tw = tweens[i], k = Math.min(1, (now - tw.t0) / tw.dur);
      tw.fn(ease(k));
      if (k === 1) { tweens.splice(i, 1); tw.done(); }
    }
    if (pointer && !tweens.length && !inside) {
      const lv = pick(pointer), b = el.getBoundingClientRect();
      if (lv !== hoverLevel && focusLevel == null) { hoverLevel = lv; paint(); }
      onHover(lv, pointer.clientX - b.left, pointer.clientY - b.top);
      el.style.cursor = lv != null ? 'pointer' : '';
      pointer = null;
    }
    controls.update();
    renderer.render(scene, camera);
    if (inside) follow();
  }

  // Render only while the section is on screen and the tab is visible (battery, mobile GPU).
  let onScreen = true;
  const run = () => renderer.setAnimationLoop(onScreen && !document.hidden ? tick : null);
  new IntersectionObserver(([e]) => { onScreen = e.isIntersecting; run(); }).observe(stage);
  document.addEventListener('visibilitychange', run);
  run();

  return api;
}
