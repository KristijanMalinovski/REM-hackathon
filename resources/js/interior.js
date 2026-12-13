// Concept "dollhouse" of one apartment: a box room per room of the listing's photo tour, with block furniture.
// ILLUSTRATIVE only: there is no floor plan, so sizes and positions follow the same grid as the 2D room guide.
import * as THREE from 'three';

const C = 3.2; // one grid cell, metres
const SIZE = { living: [2, 2], dining: [2, 1], bed: [2, 1], balcony: [2, 1], kitchen: [1, 1], bath: [1, 1], laundry: [1, 1] };
const FLOOR = { living: 0xb08a62, dining: 0xa98e6e, kitchen: 0x8f98a3, bed: 0x93796a, bath: 0x7fa6b8, laundry: 0x8a93a0, balcony: 0x6f7b70 };

// First-fit into a 4-column grid, like CSS `grid-auto-flow: dense`.
export function pack(kinds, cols = 4) {
  const used = new Set();
  return kinds.map(k => {
    const [w, d] = SIZE[k] ?? [1, 1];
    for (let row = 0; ; row++) for (let col = 0; col + w <= cols; col++) {
      const cells = [];
      for (let x = col; x < col + w; x++) for (let y = row; y < row + d; y++) cells.push(x + ':' + y);
      if (cells.some(c => used.has(c))) continue;
      cells.forEach(c => used.add(c));
      return { col, row, w, d };
    }
  });
}

const mats = new Map();
const mat = color => mats.get(color) ?? mats.set(color, new THREE.MeshStandardMaterial({ color, roughness: 0.8 })).get(color);
const geo = new THREE.BoxGeometry(1, 1, 1);

// rooms: [{ kind }]. Returns the group and, per room, its centre and longest side.
export function interior(rooms) {
  const group = new THREE.Group();
  const cells = pack(rooms.map(r => r.kind));
  const cols = Math.max(...cells.map(c => c.col + c.w)), rows = Math.max(...cells.map(c => c.row + c.d));
  const spots = rooms.map(({ kind }, i) => {
    const c = cells[i], w = c.w * C, d = c.d * C;
    const centre = new THREE.Vector3((c.col + c.w / 2 - cols / 2) * C, 0, (c.row + c.d / 2 - rows / 2) * C);
    const g = new THREE.Group(); g.position.copy(centre); g.userData.room = i; group.add(g);
    const box = (color, bw, bh, bd, x = 0, z = 0, y = 0) => {
      const m = new THREE.Mesh(geo, mat(color)); m.scale.set(bw, bh, bd); m.position.set(x, y + bh / 2, z); g.add(m);
    };
    const l = -w / 2, b = -d / 2; // left and back inner edges
    box(FLOOR[kind] ?? 0x8a93a0, w - 0.1, 0.16, d - 0.1, 0, 0, -0.16);
    if (kind === 'balcony') {
      for (const [bw, bd, x, z] of [[w, 0.06, 0, -b], [0.06, d, l, 0], [0.06, d, -l, 0]]) box(0xcdb27a, bw, 0.06, bd, x, z, 0.95);
      for (let x = l; x <= -l; x += w / 6) box(0xcdb27a, 0.05, 0.95, 0.05, x, -b);
    } else {
      // Back and side walls stand, the front one is a kerb so the camera sees in.
      box(0xe9e2d3, w, 1.3, 0.12, 0, b + 0.06);
      box(0xd8d0c0, 0.12, 1.3, d, l + 0.06, 0);
      box(0xd8d0c0, 0.12, 1.3, d, -l - 0.06, 0);
      box(0xd8d0c0, w * 0.32, 0.3, 0.12, l + w * 0.16, -b - 0.06);
      box(0xd8d0c0, w * 0.32, 0.3, 0.12, -l - w * 0.16, -b - 0.06);
    }
    if (kind === 'living') {
      box(0x2f4a6b, 3, 0.45, 1, -0.6, b + 1.1); box(0x2f4a6b, 3, 0.55, 0.28, -0.6, b + 0.55, 0.3); // sofa
      box(0xd8d0c0, 3.6, 0.02, 2.4, -0.6, b + 2.7);                                                // rug
      box(0x5b4330, 1.4, 0.4, 0.75, -0.6, b + 2.6);                                                // coffee table
      box(0x5b4330, 2.4, 0.45, 0.45, -0.6, -b - 1); box(0x11161f, 1.9, 1.05, 0.08, -0.6, -b - 1, 0.5); // TV
      box(0x3f6b4a, 0.5, 1.1, 0.5, -l - 0.6, b + 0.6);                                             // plant
    } else if (kind === 'dining') {
      box(0x5b4330, 2.2, 0.08, 1.1, 0, 0, 0.72); box(0x3a2c20, 0.25, 0.72, 0.25);
      for (const x of [-0.6, 0.6]) for (const z of [-0.9, 0.9]) { box(0x2f4a6b, 0.5, 0.45, 0.5, x, z); box(0x2f4a6b, 0.5, 0.45, 0.08, x, z + Math.sign(z) * 0.21, 0.45); }
    } else if (kind === 'kitchen') {
      box(0x35445a, w - 0.4, 0.9, 0.65, 0, b + 0.5); box(0x35445a, 0.65, 0.9, 1.5, l + 0.5, b + 1.55);
      box(0x11161f, 0.6, 0.03, 0.5, 0.4, b + 0.5, 0.9); box(0xc9ced6, 0.75, 1.9, 0.7, -l - 0.55, b + 0.55);
    } else if (kind === 'bed') {
      box(0x5b4330, 1.9, 0.3, 2.2, 0, b + 1.25); box(0xf2eee6, 1.8, 0.25, 2.1, 0, b + 1.3, 0.3);
      box(0x2f4a6b, 1.82, 0.06, 1.3, 0, b + 1.7, 0.55); box(0x5b4330, 2, 0.95, 0.12, 0, b + 0.18);
      for (const x of [-0.45, 0.45]) box(0xd4b979, 0.65, 0.14, 0.4, x, b + 0.55, 0.55);
      for (const x of [-1.35, 1.35]) box(0x5b4330, 0.5, 0.5, 0.5, x, b + 0.5);
      box(0x8d7b68, 0.6, 1.8, 2, -l - 0.5, 0);
    } else if (kind === 'bath') {
      box(0xf4f6f8, 0.85, 0.55, 1.9, l + 0.6, b + 1.1); box(0x9ccbe0, 0.6, 0.02, 1.6, l + 0.6, b + 1.1, 0.55); // tub
      box(0xf4f6f8, 0.45, 0.4, 0.6, 0.9, b + 0.75); box(0xf4f6f8, 0.55, 0.8, 0.2, 0.9, b + 0.3);             // toilet
      box(0x5b4330, 0.5, 0.75, 0.9, -l - 0.45, 0.35); box(0xf4f6f8, 0.55, 0.12, 0.95, -l - 0.45, 0.35, 0.75); // basin
    } else if (kind === 'laundry') {
      for (const x of [-0.45, 0.45]) { box(0xf4f6f8, 0.8, 0.9, 0.75, x, b + 0.6); box(0x35445a, 0.45, 0.45, 0.03, x, b + 0.99, 0.2); }
    } else if (kind === 'balcony') {
      box(0x5b4330, 0.8, 0.06, 0.8, 0, 0, 0.65); box(0x3a2c20, 0.1, 0.65, 0.1);
      for (const x of [-1, 1]) box(0xd8d0c0, 0.55, 0.45, 0.55, x, 0);
      box(0x3f6b4a, 0.4, 0.8, 0.4, l + 0.5, b + 0.5);
    }
    return { centre, size: Math.max(w, d), width: w, depth: d };
  });
  return { group, spots, width: cols * C, depth: rows * C };
}
