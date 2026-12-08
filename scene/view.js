// What you will see from your seat. Built from the same plan the seats are sold from.
import {
  ACESFilmicToneMapping, BackSide, CircleGeometry, Color, BoxGeometry, DirectionalLight, FogExp2,
  HemisphereLight, InstancedMesh, Matrix4, Mesh, MeshLambertMaterial, MeshStandardMaterial,
  PerspectiveCamera, PlaneGeometry, PointLight, Quaternion, Scene, SphereGeometry, CapsuleGeometry, Vector3, WebGLRenderer,
} from 'three';
import { Model, boat, candyCane, dice, firework, gift, hut, pine, reindeer, santa, skyTexture, sleigh, snowfall } from './kit.js';

const TAU = Math.PI * 2;
const METRES = 0.3; // one unit of the plan

const spot = (seat) => ({ x: (seat.x - 50) * METRES, z: seat.y * METRES });
/** Rows rise gently, so the back can see. */
const rake = (y) => Math.max(0, y - 14) * METRES * 0.1;

function tree(m, x, z, h) {
  m.put(x, 0, z, 0, 1, () => pine(m, h, false, '#17493b'));
  for (let i = 0; i < 46; i++) {
    const t = i / 46;
    const a = t * TAU * 6;
    const r = h * 0.27 * (1 - t * 0.86);
    const c = ['#ffcf7a', '#ff7d5a', '#7fe0c4'][i % 3];
    m.lamp(x + Math.cos(a) * r, h * (0.14 + t * 0.83), z + Math.sin(a) * r, c, 0.35, 0.6);
  }
  m.lit('ball', [h * 0.03, 8], '#ffe08a', { at: [x, h * 1.02, z] }).lamp(x, h * 1.02, z, '#ffd27a', 1.6, 0.2);
}

const SKIN = ['#8a5a3c', '#e0ac86', '#5b3826', '#c98f6b', '#f0c5a2'];
const HAIR = ['#20140f', '#6b4226', '#15100d', '#b5763a', '#3a2418'];

/** Somebody close enough to have a face. They look along +z. */
function singer(m, robe, n) {
  m.add('tube', [0.15, 0.27, 0.78, 14], robe, { at: [0, 0.39, 0] }).add('ball', [0.18, 12], robe, { at: [0, 0.75, 0], scale: [1, 0.75, 0.8] });
  m.add('ring', [0.1, 0.045, TAU, 14], '#f7f1e6', { at: [0, 0.87, 0.01], turn: [Math.PI / 2, 0, 0] });
  m.add('ball', [0.135, 14], SKIN[n % 5], { at: [0, 1.01, 0] });
  m.add('ball', [0.148, 14], HAIR[(n * 2) % 5], { at: [0, 1.05, -0.035], scale: [1, 1 + (n % 3) * 0.08, 0.95] });
  for (const s of [-1, 1]) {
    m.add('ball', [0.017, 6], '#17100d', { at: [s * 0.05, 1.015, 0.128] });
    m.add('pill', [0.05, 0.2], robe, { at: [s * 0.16, 0.62, 0.13], turn: [-0.9, 0, s * -0.5] });
  }
  m.add('ball', [0.03, 8], '#5a1a1c', { at: [0, 0.94, 0.12], scale: [1, 0.8 + (n % 2) * 0.5, 0.5] });
  m.add('box', [0.26, 0.17, 0.03], '#f7f1e6', { at: [0, 0.62, 0.28], turn: [-0.6, 0, 0] });
}

const SHOWS = {
  theatre(scene, m, clock) {
    scene.background = new Color('#1a0c10');
    scene.fog = new FogExp2('#1a0c10', 0.012);
    const tent = new Model();
    tent.stripes('cone', [26, 13, 64], '#7d1822', '#cdb58c', 32, { at: [0, 12.5, 14] });
    tent.stripes('tube', [25.5, 25.5, 6.5, 64], '#7d1822', '#cdb58c', 32, { at: [0, 3, 14] });
    const inside = tent.make(clock);
    inside.traverse((o) => { if (o.material) o.material = new MeshLambertMaterial({ vertexColors: true, side: BackSide }); });
    scene.add(inside);
    m.add('box', [15, 0.9, 4.6], '#5b3a26', { at: [0, 0.45, 0] }).add('box', [15.1, 0.08, 4.7], '#8a5c3b', { at: [0, 0.92, 0] });
    for (let i = 0; i < 44; i++) m.add('tube', [0.24, 0.24, 6, 8], i % 2 ? '#8f1722' : '#6b0f19', { at: [-7.6 + i * 0.354, 3.4, -2.1 + (i % 2) * 0.12] });
    for (const s of [-1, 1]) for (let i = 0; i < 7; i++) m.add('tube', [0.28, 0.34, 6, 8], i % 2 ? '#b3202c' : '#9a1a26', { at: [s * (6 + i * 0.3), 3.4, 1.5] });
    m.add('box', [15.4, 0.7, 0.4], '#b3202c', { at: [0, 6.2, 1.6] }).lit('box', [15.4, 0.1, 0.42], '#f2c14e', { at: [0, 5.84, 1.62] });
    const robes = ['#8f1722', '#1f4a3d', '#243a5c'];
    for (let row = 0; row < 3; row++) for (let i = 0; i < 11 - row; i++) {
      const x = (i - (10 - row) / 2) * 0.85;
      const y = 0.95 + row * 0.35;
      m.put(x, y, 0.2 - row * 0.8, -x * 0.05, 1.5, () => singer(m, robes[(i + row) % 3], i * 3 + row));
      if (row) m.add('box', [0.85, 0.35 * row, 0.8], '#4a2f1f', { at: [x, 0.95 + 0.175 * row, 0.2 - row * 0.8] });
    }
    m.put(0, 0.95, 0, 0, 1, () => { tree(m, -5, 0.2, 3.8); tree(m, 5, 0.2, 3.8); });
    for (let k = 0; k < 6; k++) for (let i = 0; i <= 18; i++) {
      const t = i / 18;
      m.lamp((t - 0.5) * 30, 7.6 - Math.sin(t * Math.PI) * 1.4, 3 + k * 4.6, '#ffcf7a', 0.5, 0.3);
    }
    for (const [x, c] of [[-4, '#ffb45e'], [4, '#ffb45e'], [0, '#ffe0b0']]) {
      const l = new PointLight(c, 75, 22);
      l.position.set(x, 4.6, 4);
      scene.add(l);
    }
    return { look: [0, 2.2, 0], floor: '#4a3325', fill: 0.75 };
  },

  lawn(scene, m, clock) {
    outdoors(scene, clock);
    m.add('box', [12, 0.6, 4.4], '#6b4630', { at: [0, 0.3, 0] }).add('box', [12.1, 0.1, 4.5], '#f2f7fb', { at: [0, 0.62, 0] });
    m.put(2.6, 0.65, -0.5, -0.25, 1.15, hut);
    m.put(-0.6, 0.65, 0.8, 0, 1.15, santa);
    m.put(-2.6, 0.65, 0.5, -0.4, 1.1, () => reindeer(m, true));
    m.put(-4.4, 0.65, -0.3, -0.5, 1, () => reindeer(m));
    for (const x of [-5.6, 5.6]) m.put(x, 0.65, 1.4, 0, 1.5, candyCane);
    const p = [['#d2202e', '#f2c14e'], ['#17615a', '#f7ecd6'], ['#f2c14e', '#b3202c']];
    for (let i = 0; i < 9; i++) m.put(-1.9 + i * 0.48 + (i > 2 ? 1 : 0), 0.65, 1.6 + (i % 2) * 0.2, i, 1, () => gift(m, 0.4 + (i % 3) * 0.12, ...p[i % 3]));
    m.put(0, 0, -6, 0, 1, () => { tree(m, -7.5, 1, 6.5); tree(m, 7.5, 1, 6.5); });
    const l = new PointLight('#ffb45e', 110, 20);
    l.position.set(0, 4, 5);
    scene.add(l);
    return { look: [0, 1.6, 0], floor: '#dfe9f4', step: '#8d9db3', fill: 1.15 };
  },

  lakeside(scene, m, clock, moving) {
    outdoors(scene, clock, [[0, '#17234a'], [0.26, '#5a4f86'], [0.46, '#e0926f'], [0.6, '#b9718a'], [1, '#33406f']], '#8a6f8e', true);
    const lake = new Mesh(new PlaneGeometry(160, 25.4), new MeshLambertMaterial({ color: '#2c5680', transparent: true, opacity: 0.42, depthWrite: false }));
    lake.rotation.x = -Math.PI / 2;
    lake.position.set(0, 0.04, -10.5);
    const shore = new Mesh(new PlaneGeometry(240, 60), new MeshLambertMaterial({ color: '#cfd9e6' }));
    shore.rotation.x = -Math.PI / 2;
    shore.position.set(0, 0, -53.2);
    scene.add(shore);
    scene.add(lake);
    m.add('box', [40, 0.25, 0.5], '#6b4630', { at: [0, 0.1, 2.4] });
    for (let i = 0; i <= 20; i++) m.add('tube', [0.04, 0.04, 0.9, 6], '#4a3328', { at: [-15 + i * 1.5, 0.5, 2.4] });
    const hulls = ['#b3402c', '#1d5a6c', '#23694f', '#6b3a7a', '#8c6a1b', '#243a5c', '#8c1b29', '#2a7f78'];
    hulls.forEach((hull, i) => {
      const b = new Model();
      boat(b, hull);
      const g = b.make(clock);
      const z = -3 - i * 2.1;
      g.scale.setScalar(1.7);
      const mirror = g.clone();
      mirror.scale.y = -1.7;
      scene.add(g, mirror);
      moving.push((time) => {
        const s = i % 2 ? 1 : -1;
        g.position.set(s * ((((time * 0.55 + i * 5.3) % 34) + 34) % 34 - 17), 0.05 + Math.sin(time * 1.4 + i) * 0.06, z);
        g.rotation.set(0, s > 0 ? 0 : Math.PI, Math.sin(time * 1.2 + i) * 0.04);
        mirror.position.copy(g.position).setY(-g.position.y);
        mirror.rotation.set(0, g.rotation.y, -g.rotation.z);
      });
    });
    const l = new PointLight('#ffb45e', 60, 18);
    l.position.set(0, 4, 3);
    scene.add(l);
    return { look: [0, 1.2, -6], floor: '#cfd9e6', step: '#8d98aa', shore: 82.2, fill: 1.2 };
  },

  ballroom(scene, m, clock, moving) {
    scene.background = skyTexture([[0, '#0a1030'], [0.3, '#263678'], [0.5, '#6b4f8f'], [1, '#3a2c6b']]);
    scene.fog = new FogExp2('#181f4a', 0.006);
    for (let i = 0; i < 9; i++) m.add('ring', [17, 0.16, Math.PI, 40], '#e4ece9', { at: [0, 0.4, -8 + i * 5], scale: [1, 0.62, 1] });
    for (let i = 0; i < 9; i++) {
      const a = (i + 1) / 10 * Math.PI;
      m.add('box', [0.1, 0.1, 41], '#e4ece9', { at: [Math.cos(a) * 17, 0.4 + Math.sin(a) * 10.5, 12] });
    }
    for (let i = 0; i < 9; i++) for (let k = 1; k < 12; k++) {
      const a = (k / 12) * Math.PI;
      m.lamp(Math.cos(a) * 16.8, 0.4 + Math.sin(a) * 10.4, -8 + i * 5, '#ffcf7a', 0.55, 0.4);
    }
    const floor = new Mesh(new CircleGeometry(6.2, 48), new MeshStandardMaterial({ color: '#b07a45', roughness: 0.25, metalness: 0.15 }));
    floor.rotation.x = -Math.PI / 2;
    floor.position.set(0, 0.03, -1.2);
    scene.add(floor);
    m.add('box', [12, 0.7, 3], '#43241b', { at: [0, 0.35, -8.6] });
    for (let i = 0; i < 9; i++) {
      m.put((i - 4) * 1.25, 0.7, -8.6 + (i % 2) * 0.8, 0, 1.5, () => singer(m, '#16181f', i));
      m.lit('box', [0.6, 0.5, 0.06], '#f2c14e', { at: [(i - 4) * 1.25, 1.1, -7.5 + (i % 2) * 0.4] });
    }
    tree(m, -8.5, -7, 6.5);
    tree(m, 8.5, -7, 6.5);
    const gowns = ['#b3202c', '#1f8f86', '#f2c14e', '#6b3a7a', '#e0567a', '#2c4f8c', '#e8eef2'];
    for (let i = 0; i < 7; i++) {
      const c = new Model();
      c.put(-0.2, 0, 0, 0, 1.6, () => singer(c, '#14161d', i));
      c.put(0.42, 0, 0, Math.PI, 1.5, () => singer(c, gowns[i], i + 2));
      const g = c.make(clock);
      scene.add(g);
      moving.push((time) => {
        const a = time * 0.25 + (i / 7) * TAU;
        const r = i % 2 ? 4.2 : 2.2;
        g.position.set(Math.cos(a) * r, Math.abs(Math.sin(time * 3 + i)) * 0.06, -1.2 + Math.sin(a) * r);
        g.rotation.y = time * 1.4 + i;
      });
    }
    for (let i = 0; i < 2; i++) {
      const f = firework(clock, [i ? 12 : -12, 19, -38], 41 + i * 13);
      f.scale.setScalar(2);
      scene.add(f);
      moving.push(f.tick);
    }
    for (const [x, z, p] of [[0, -1, 190], [-8, 10, 110], [8, 10, 110], [0, -7, 90]]) {
      const l = new PointLight('#ffb866', p, 24);
      l.position.set(x, 5.5, z);
      scene.add(l);
    }
    return { look: [0, 1.6, -3], floor: '#6b4a35', fill: 0.8 };
  },
};

function outdoors(scene, clock, sky = [[0, '#07102a'], [0.5, '#1d3a6b'], [1, '#4a6f9e']], haze = '#2b4d80', water = false) {
  scene.background = skyTexture(sky);
  scene.fog = new FogExp2(haze, 0.012);
  const rnd = dice(5);
  const wood = new Model();
  for (let i = 0; i < 70; i++) {
    const x = rnd(-44, 44);
    const z = rnd(-60, -24) - (Math.abs(x) < 12 ? 10 : 0);
    wood.put(x, 0, z, i, 1, () => pine(wood, rnd(4, 9)));
  }
  for (let i = 0; i < 26; i++) wood.put((i % 2 ? 1 : -1) * rnd(19, 30), 0, rnd(-14, 34), i, 1, () => pine(wood, rnd(4, 8)));
  for (let i = 0; i < 120; i++) wood.lamp(rnd(-90, 90), rnd(22, 70), -90, '#e3edff', rnd(1, 2.6), 0.6);
  const trees = wood.make(clock);
  scene.add(trees);
  if (water) {
    const below = trees.clone();
    below.scale.y = -1;
    scene.add(below);
  }
  scene.add(snowfall(900, 18, 14, clock));
}

/** Seats, and somebody in each one that has been sold. */
function seats(scene, list, mine) {
  const rows = list.filter((s) => s.zone === 'row');
  const matrix = new Matrix4();
  const put = (mesh, i, x, y, z, turn = 0) => mesh.setMatrixAt(i, matrix.compose(new Vector3(x, y, z), new Quaternion().setFromAxisAngle(new Vector3(0, 1, 0), turn), new Vector3(1, 1, 1)));
  const cushion = new InstancedMesh(new BoxGeometry(1.05, 0.14, 0.9), new MeshLambertMaterial({ color: '#1f6f68' }), list.length);
  const back = new InstancedMesh(new BoxGeometry(1.05, 0.75, 0.12), new MeshLambertMaterial({ color: '#17564f' }), list.length);
  const sold = list.filter((s) => s.taken && s.code !== mine.code);
  const body = new InstancedMesh(new CapsuleGeometry(0.33, 0.5, 3, 8), new MeshLambertMaterial(), sold.length || 1);
  const head = new InstancedMesh(new SphereGeometry(0.23, 12, 10), new MeshLambertMaterial(), sold.length || 1);
  body.count = head.count = sold.length;
  const rnd = dice(3);
  const tint = new Color();
  const at = (s) => {
    const { x, z } = spot(s);
    return { x, z, y: s.zone === 'row' || rows.length === 0 ? rake(s.y) : rake(Math.max(...rows.map((r) => r.y))) + 0.02 };
  };
  list.forEach((s, i) => {
    const { x, y, z } = at(s);
    put(cushion, i, x, y + 0.45, z);
    put(back, i, x, y + 0.86, z + 0.45);
  });
  sold.forEach((s, i) => {
    const { x, y, z } = at(s);
    put(body, i, x, y + 1.0, z);
    put(head, i, x, y + 1.66, z);
    body.setColorAt(i, tint.set(['#6f131d', '#243a5c', '#1f4a3d', '#7a4a2a', '#4b2a5e', '#8a6a1f'][Math.floor(rnd(0, 6))]));
    head.setColorAt(i, tint.set(['#3b2418', '#1c1310', '#7a5230', '#b3202c', '#d9cdb8'][Math.floor(rnd(0, 5))]));
  });
  for (const mesh of [cushion, back, body, head]) {
    mesh.frustumCulled = false;
    scene.add(mesh);
  }
  return at(mine);
}

function hall(scene, clock, moving, { layout, seats: list, tables }, mine) {
  const m = new Model();
  const show = SHOWS[layout](scene, m, clock, moving);
  const ground = new Mesh(new PlaneGeometry(160, 160), new MeshLambertMaterial({ color: show.floor }));
  ground.rotation.x = -Math.PI / 2;
  ground.position.z = show.shore ?? 0;
  scene.add(ground);
  const lastRow = Math.max(0, ...list.filter((s) => s.zone === 'row').map((s) => s.y));
  for (let y = 14; y <= lastRow; y += 5.6) m.add('box', [26, 0.02 + rake(y), 5.6 * METRES], show.step ?? '#5a4a42', { at: [0, rake(y) / 2, (y + 1) * METRES] });
  for (const t of tables) {
    const x = (t.x - 50) * METRES;
    const y = rake(lastRow);
    m.add('tube', [t.r * METRES, t.r * METRES, 0.07, 24], '#f4efe6', { at: [x, y + 0.85, t.y * METRES] }).add('tube', [0.1, 0.35, 0.85, 8], '#4a3328', { at: [x, y + 0.42, t.y * METRES] });
    m.lit('tube', [0.05, 0.05, 0.22, 6], '#fff3d0', { at: [x, y + 0.99, t.y * METRES] }).lamp(x, y + 1.16, t.y * METRES, '#ffc46b', 0.7, 0.4);
  }
  scene.add(m.make(clock));
  const { x, y, z } = seats(scene, list, mine);
  if (list.some((s) => s.zone === 'table')) {
    const deck = new Mesh(new BoxGeometry(30, rake(lastRow), 60), new MeshLambertMaterial({ color: show.step ?? '#5a4a42' }));
    deck.position.set(0, rake(lastRow) / 2 - 0.01, (lastRow + 5) * METRES + 30);
    if (rake(lastRow) > 0) scene.add(deck);
  }
  scene.add(new HemisphereLight('#c3d4f5', '#5a4a44', show.fill));
  const moon = new DirectionalLight('#cfdcff', 1.1);
  moon.position.set(8, 14, 12);
  scene.add(moon);
  return { eye: new Vector3(x, y + 1.95, z - 0.12), look: new Vector3(...show.look) };
}

/** Inside a coach, with the snowy park going by. */
function carriage(scene, clock, moving, { seats: list }, mine) {
  const number = mine.code.split('-')[0];
  const here = list.filter((s) => s.code.startsWith(`${number}-`));
  const ys = here.map((s) => s.y);
  const middle = (Math.min(...ys) + Math.max(...ys)) / 2;
  const at = (s) => ({ x: (s.x - 50) * 0.26, z: (s.y - middle) * 0.22 });
  const wall = Math.max(...here.map((s) => Math.abs(at(s).z))) + 0.75;
  const ahead = mine.zone === 'table' && Number(/-([0-9]+)/.exec(mine.code)[1]) % 2 === 0 ? -1 : 1;
  // The posts fall so that a window is in front of you.
  const firstPost = ((((at(mine).x + ahead * 1.6 + 1.6 + 13) % 3.2) + 3.2) % 3.2) - 13;
  const m = new Model();
  m.add('box', [26, 0.1, wall * 2], '#4d2a22', { at: [0, -0.05, 0] }).add('box', [26, 0.02, 0.9], '#8f1722', { at: [0, 0.02, 0] });
  m.add('box', [26, 0.1, wall * 2.1], '#efe3c8', { at: [0, 3.05, 0] });
  for (const s of [-1, 1]) {
    m.add('box', [26, 1.05, 0.12], '#5d2c20', { at: [0, 0.52, s * wall] }).add('box', [26, 0.6, 0.12], '#efe3c8', { at: [0, 2.75, s * wall] });
    m.lit('box', [26, 0.04, 0.16], '#d9a63c', { at: [0, 1.07, s * wall] });
    for (let x = firstPost; x < 13; x += 3.2) {
      m.add('box', [0.16, 1.5, 0.14], '#5d2c20', { at: [x, 1.75, s * wall] });
      m.lit('ball', [0.1, 10], '#ffe2a3', { at: [x, 2.15, s * (wall - 0.2)] }).lamp(x, 2.15, s * (wall - 0.24), '#ffb45e', 1.5, 0.1);
      for (let k = 0; k < 14; k++) m.add('ball', [0.11, 6], '#1f5a3a', { at: [x + (k / 14) * 3.2, 2.5 - Math.sin((k / 14) * Math.PI) * 0.22, s * (wall - 0.1)] });
      m.add('ball', [0.07, 8], '#d2202e', { at: [x + 1.6, 2.24, s * (wall - 0.12)] });
    }
  }
  for (const x of [-13, 13]) m.add('box', [0.1, 3, wall * 2], '#5d2c20', { at: [x, 1.5, 0] });
  for (const s of here) {
    const { x, z } = at(s);
    const facing = s.zone === 'table' && Number(/-(\d+)/.exec(s.code)[1]) % 2 === 0 ? -1 : 1;
    m.add('box', [0.62, 0.16, 0.85], '#1f6f58', { at: [x, 0.5, z] }).add('box', [0.14, 0.95, 0.85], '#1a5a48', { at: [x - facing * 0.34, 0.98, z] });
    if (s.zone === 'table' && facing === 1 && /[AC]$/.test(s.code)) {
      m.add('box', [0.5, 0.06, 2], '#f4efe6', { at: [x + 0.75, 0.92, z + 0.55] }).lit('ball', [0.09, 8], '#ffd27a', { at: [x + 0.75, 1.05, z + 0.55] }).lamp(x + 0.75, 1.1, z + 0.55, '#ffc46b', 1, 0.2);
    }
    if (s.taken && s.code !== mine.code) m.put(x, 0.45, z, facing * Math.PI / 2, 1.15, () => singer(m, ['#6f131d', '#243a5c', '#4b2a5e', '#7a4a2a'][Math.floor(s.x) % 4], Math.floor(s.x + s.y)));
  }
  scene.add(m.make(clock));

  scene.background = skyTexture([[0, '#0b1536'], [0.32, '#33548a'], [0.46, '#8a6a9a'], [0.56, '#e0a080'], [1, '#d99a7a']]);
  scene.fog = new FogExp2('#33548a', 0.012);
  const ground = new Mesh(new PlaneGeometry(240, 160), new MeshLambertMaterial({ color: '#a9c2e6', emissive: '#22365c' }));
  ground.rotation.x = -Math.PI / 2;
  ground.position.y = -1.2;
  scene.add(ground);
  const rnd = dice(17);
  for (let k = 0; k < 2; k++) {
    const strip = new Model();
    for (let i = 0; i < 110; i++) strip.put(rnd(-45, 45), -1.2, (i % 2 ? 1 : -1) * rnd(wall + 3, 34), i, 1, () => pine(strip, rnd(3, 7)));
    for (const s of [-1, 1]) {
      strip.put(rnd(-30, 30), -1.2, s * (wall + 9), s > 0 ? Math.PI : 0, 1.3, hut);
      strip.put(rnd(-30, 30), -1.2, s * (wall + 6), s > 0 ? Math.PI : 0, 1.1, () => reindeer(strip, s > 0));
      strip.put(rnd(-30, 30), -1.2, s * (wall + 5), s > 0 ? Math.PI : 0, 1.1, santa);
      for (let i = 0; i < 18; i++) strip.put(-45 + i * 5, -1.2, s * (wall + 2.6), 0, 0.9, () => { strip.add('tube', [0.04, 0.06, 2, 6], '#1b2a2a', { at: [0, 1, 0] }).lit('ball', [0.14, 8], '#ffdf9a', { at: [0, 2.1, 0] }).lamp(0, 2.1, 0, '#ffb04d', 3, 0.1); });
    }
    const g = strip.make(clock);
    scene.add(g);
    moving.push((time) => { g.position.x = 90 - ((time * 5 + k * 90) % 180); });
  }
  scene.add(snowfall(700, 30, 12, clock));
  const fly = new Model();
  sleigh(fly);
  const flyer = fly.make(clock);
  scene.add(flyer);
  moving.push((time) => { flyer.position.set(((time * 3) % 80) - 40, 8 + Math.sin(time) * 0.6, Math.sign(at(mine).z || 1) * 24); });
  scene.add(new HemisphereLight('#dfe6ff', '#7a5a4a', 1.6));
  const { x, z } = at(mine);
  for (const dx of [-5, 0, 5]) {
    const l = new PointLight('#ffb866', 14, 8);
    l.position.set(x + dx, 2.5, 0);
    scene.add(l);
  }
  const side = z < 0 ? -1 : 1;
  return { eye: new Vector3(x, 1.7, z), look: new Vector3(x + ahead * 1.9, 1.6, side * (wall + 1.2)) };
}

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{layout: string, seats: {code: string, x: number, y: number, zone: string, taken: boolean}[], tables: {x: number, y: number, r: number}[], seat: string, still: boolean}} plan
 * @returns {() => void} closes it
 */
export function open(canvas, plan) {
  const renderer = new WebGLRenderer({ canvas, antialias: true });
  renderer.toneMapping = ACESFilmicToneMapping;
  const clock = { time: { value: 3 }, scale: { value: 1 } };
  const scene = new Scene();
  const moving = [];
  const mine = plan.seats.find((s) => s.code === plan.seat);
  const { eye, look } = (plan.layout === 'train' ? carriage : hall)(scene, clock, moving, plan, mine);

  const camera = new PerspectiveCamera(62, 1, 0.1, 220);
  camera.position.copy(eye);
  const forward = look.clone().sub(eye);
  const yaw0 = Math.atan2(-forward.x, -forward.z);
  const pitch0 = Math.atan2(forward.y, Math.hypot(forward.x, forward.z));
  let yaw = 0;
  let pitch = 0;
  let last = 0;
  let alive = true;

  function draw(step) {
    clock.time.value += step;
    for (const move of moving) move(clock.time.value, step);
    camera.rotation.set(pitch0 + pitch, yaw0 + yaw, 0, 'YXZ');
    renderer.render(scene, camera);
  }
  function fit() {
    const { clientWidth: w, clientHeight: h } = canvas;
    if (!w || !h) return;
    const sharp = Math.min(devicePixelRatio, 1.5);
    renderer.setPixelRatio(sharp);
    renderer.setSize(w, h, false);
    camera.aspect = w / h;
    camera.fov = w < h ? 74 : 60;
    camera.updateProjectionMatrix();
    clock.scale.value = (h * sharp) / (2 * Math.tan((camera.fov * Math.PI) / 360)) * 0.7;
    draw(0);
  }
  const glance = (dx, dy) => {
    yaw = Math.max(-1.9, Math.min(1.9, yaw + dx));
    pitch = Math.max(-0.7, Math.min(0.8, pitch + dy));
    if (plan.still) draw(0);
  };
  let held = null;
  canvas.onpointerdown = (e) => { held = [e.clientX, e.clientY]; canvas.setPointerCapture(e.pointerId); };
  canvas.onpointermove = (e) => {
    if (!held) return;
    glance((e.clientX - held[0]) * 0.004, (e.clientY - held[1]) * 0.003);
    held = [e.clientX, e.clientY];
  };
  canvas.onpointerup = canvas.onpointercancel = () => { held = null; };
  canvas.onkeydown = (e) => {
    const way = { ArrowLeft: [0.12, 0], ArrowRight: [-0.12, 0], ArrowUp: [0, 0.08], ArrowDown: [0, -0.08] }[e.key];
    if (!way) return;
    e.preventDefault();
    glance(...way);
  };
  const watch = new ResizeObserver(fit);
  watch.observe(canvas);
  fit();
  if (!plan.still) {
    last = performance.now();
    requestAnimationFrame(function frame(now) {
      if (!alive) return;
      requestAnimationFrame(frame);
      draw(Math.min(0.05, (now - last) / 1000));
      last = now;
    });
  }
  return () => {
    alive = false;
    watch.disconnect();
    scene.traverse((o) => { o.geometry?.dispose(); });
    renderer.dispose();
    renderer.forceContextLoss(); // browsers allow only a few at once
  };
}
