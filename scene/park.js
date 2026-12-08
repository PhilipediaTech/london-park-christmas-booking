// The park on the home page: a small living model you can turn, with a label on every event.
import {
  ACESFilmicToneMapping, CircleGeometry, Color, ConeGeometry, DirectionalLight, Euler, ExtrudeGeometry, FogExp2,
  HemisphereLight, IcosahedronGeometry, InstancedMesh, Matrix4, Mesh, MeshBasicMaterial, MeshLambertMaterial,
  MeshStandardMaterial, PCFSoftShadowMap, PerspectiveCamera, PlaneGeometry, PointLight, Quaternion, Scene, Shape,
  SphereGeometry, Vector3, WebGLRenderer,
} from 'three';
import {
  Model, boat, candyCane, dice, firework, gift, hut, lampPoints, lamppost, person, pine, reindeer, santa, skyTexture, sleigh, snowfall,
} from './kit.js';

const TAU = Math.PI * 2;
const TRACK = 6.7;

// Where each event's label sits. The keys are the events' poster names.
const SPOTS = {
  carols: [-11, 5.8, -5.5], train: [-3.4, 2.4, 8], regatta: [-11.2, 0.4, 13.5],
  party: [5.4, 4, 11], santa: [13.4, 3.2, 4.2], gala: [11, 5.2, -7.6],
};

const hill = (x, z) => {
  const r = Math.hypot(x, z);
  const t = Math.min(1, Math.max(0, (r - 18) / 22));
  return t * t * (3 - 2 * t) * (2.6 + 2 * Math.sin(x * 0.13 + 1) * Math.cos(z * 0.11) + Math.sin(x * 0.3 + z * 0.2) * 0.8);
};

function bigTop(m) {
  m.stripes('tube', [2.9, 3.1, 1.7, 48], '#b3202c', '#f7ecd6', 24, { at: [0, 0.85, 0] });
  m.stripes('cone', [3.4, 2.7, 48], '#b3202c', '#f7ecd6', 24, { at: [0, 3.05, 0] });
  m.lit('box', [1.1, 1.35, 0.1], '#ffd27a', { at: [0, 0.68, 3.06] });
  m.add('tube', [0.04, 0.04, 1, 6], '#33241c', { at: [0, 4.8, 0] }).lit('box', [0.6, 0.3, 0.03], '#f2c14e', { at: [0.32, 5.1, 0] });
  m.lamp(0, 0.9, 3.4, '#ffb04d', 7, 0.06);
  for (let i = 0; i < 24; i++) {
    const a = (i / 24) * TAU;
    m.lamp(Math.cos(a) * 3.4, 1.78, Math.sin(a) * 3.4, i % 2 ? '#ffd27a' : '#ff8f5c', 1.1, 0.6);
  }
  const coats = ['#1f4a3d', '#6f131d', '#243a5c'];
  for (let i = 0; i < 7; i++) {
    const x = (i - 3) * 0.5;
    m.put(x, 0, 4 + (i % 2) * 0.35, 0, 0.95, () => person(m, coats[i % 3]));
    m.lamp(x, 0.45, 4.25 + (i % 2) * 0.35, '#ffc46b', 0.9, 0.5);
  }
}

function glasshouse(m) {
  m.lit('box', [5, 1.5, 3], '#f2b85a', { at: [0, 0.8, 0] });
  for (let i = 0; i <= 10; i++) for (const z of [-1.53, 1.53]) m.add('box', [0.08, 1.6, 0.08], '#e9f2f0', { at: [-2.5 + i * 0.5, 0.8, z] });
  for (const y of [0.1, 0.85, 1.58]) m.add('box', [5.15, 0.08, 3.15], '#e9f2f0', { at: [0, y, 0] });
  m.lit('tube', [1.5, 1.5, 4.9, 20], '#ffcd7a', { at: [0, 1.6, 0], turn: [0, 0, Math.PI / 2], scale: [0.62, 1, 1] });
  for (let i = 0; i <= 5; i++) m.add('ring', [1.53, 0.045, Math.PI, 16], '#e9f2f0', { at: [-2.5 + i, 1.6, 0], turn: [0, Math.PI / 2, 0], scale: [1, 0.62, 1] });
  m.lit('ball', [1.25, 16], '#ffdb94', { at: [0, 2.35, 0], scale: [1, 0.85, 1] });
  for (let i = 0; i < 4; i++) m.add('ring', [1.28, 0.04, Math.PI, 16], '#e9f2f0', { at: [0, 2.35, 0], turn: [0, (i * Math.PI) / 4, 0], scale: [1, 0.86, 1] });
  m.add('cone', [0.1, 0.6, 6], '#f2c14e', { at: [0, 3.65, 0] });
  m.lamp(0, 1.6, 2, '#ffb04d', 10, 0.04).lamp(-2, 1, 2, '#ffb04d', 6, 0.05).lamp(2, 1, 2, '#ffb04d', 6, 0.05);
}

function carouselTop(m) {
  m.add('tube', [2.2, 2.3, 0.22, 32], '#e9d9b5', { at: [0, 0.3, 0] });
  m.stripes('cone', [2.5, 1.2, 32], '#17615a', '#f7ecd6', 16, { at: [0, 3, 0] });
  m.stripes('tube', [2.5, 2.5, 0.3, 32], '#f2c14e', '#b3202c', 16, { at: [0, 2.3, 0] });
  m.lit('tube', [0.4, 0.4, 1.9, 12], '#ffd27a', { at: [0, 1.35, 0] });
  m.lit('ball', [0.18, 10], '#f2c14e', { at: [0, 3.68, 0] });
  for (let i = 0; i < 16; i++) {
    const a = (i / 16) * TAU;
    m.lamp(Math.cos(a) * 2.5, 2.16, Math.sin(a) * 2.5, '#ffd27a', 1.2, 0.5);
  }
  for (let i = 0; i < 8; i++) {
    const a = (i / 8) * TAU;
    const [x, z] = [Math.cos(a) * 1.65, Math.sin(a) * 1.65];
    m.lit('tube', [0.03, 0.03, 1.9, 6], '#f2c14e', { at: [x, 1.35, z] });
    m.put(x, 0.5 + (i % 2) * 0.25, z, -a - Math.PI / 2, 0.55, () => reindeer(m));
  }
}

function station(m) {
  m.add('box', [4.4, 0.3, 1.3], '#8b8f95', { at: [0, 0.15, 0] }).add('box', [4.4, 0.06, 1.34], '#eef4f8', { at: [0, 0.32, 0] });
  m.add('box', [2.2, 1.3, 0.8], '#7d4433', { at: [0, 0.95, 0.15] });
  m.add('box', [3.2, 0.14, 1.6], '#17443f', { at: [0, 1.7, 0] }).add('box', [3.26, 0.12, 1.66], '#f4f8fb', { at: [0, 1.82, 0] });
  for (const x of [-0.6, 0.6]) m.lit('box', [0.45, 0.5, 0.05], '#ffd27a', { at: [x, 1.0, 0.57] }).lit('box', [0.45, 0.5, 0.05], '#ffd27a', { at: [x, 1.0, -0.27] });
  m.lit('ball', [0.2, 14], '#fff6dd', { at: [0, 2.1, 0.5] });
  m.lamp(0, 1.2, 0.9, '#ffb04d', 5, 0.06);
  for (const x of [-1.7, 1.5]) m.put(x, 0.3, 0.1, 0, 0.85, () => person(m, x < 0 ? '#6f131d' : '#243a5c'));
}

function engine(m) {
  m.add('box', [1.7, 0.2, 0.7], '#16221f', { at: [0, 0.35, 0] });
  m.add('tube', [0.34, 0.34, 1.15, 16], '#1f6a52', { at: [0.25, 0.78, 0], turn: [0, 0, Math.PI / 2] });
  for (const x of [-0.1, 0.35, 0.8]) m.lit('tube', [0.35, 0.35, 0.05, 16], '#d9a63c', { at: [x, 0.78, 0], turn: [0, 0, Math.PI / 2] });
  m.add('box', [0.6, 0.95, 0.74], '#1f6a52', { at: [-0.6, 0.95, 0] }).add('box', [0.8, 0.1, 0.9], '#f4f8fb', { at: [-0.6, 1.47, 0] });
  m.lit('box', [0.3, 0.32, 0.76], '#ffd27a', { at: [-0.6, 1.12, 0] });
  m.add('tube', [0.16, 0.1, 0.5, 10], '#16221f', { at: [0.62, 1.3, 0] }).add('ball', [0.14, 8], '#d9a63c', { at: [0.1, 1.15, 0] });
  m.add('cone', [0.3, 0.34, 4], '#b3202c', { at: [1.02, 0.28, 0], turn: [0, Math.PI / 4, -0.6] });
  for (const x of [-0.55, 0, 0.5]) for (const z of [-0.36, 0.36]) m.add('tube', [0.24, 0.24, 0.08, 14], '#b3202c', { at: [x, 0.24, z], turn: [Math.PI / 2, 0, 0] });
  m.lamp(0.95, 0.9, 0, '#fff0c4', 3.4, 0.05);
}

function coach(m) {
  m.add('box', [1.9, 0.75, 0.72], '#8c1b29', { at: [0, 0.75, 0] }).add('box', [1.94, 0.07, 0.75], '#e6b45a', { at: [0, 0.55, 0] });
  m.add('box', [2, 0.16, 0.84], '#f4f8fb', { at: [0, 1.2, 0] });
  for (let i = 0; i < 4; i++) m.lit('box', [0.3, 0.32, 0.74], '#ffd27a', { at: [-0.66 + i * 0.44, 0.9, 0] });
  for (const x of [-0.6, 0.6]) for (const z of [-0.32, 0.32]) m.add('tube', [0.17, 0.17, 0.08, 12], '#16221f', { at: [x, 0.2, z], turn: [Math.PI / 2, 0, 0] });
  m.lamp(0, 0.9, 0, '#ffb04d', 2.6, 0.05);
}

/** The big tree: an inner cone covered in a thousand little branches. */
function bigTree(scene, clock, rnd) {
  const height = 9.6;
  const base = 1;
  const wide = (t) => 3.5 * (1 - t) ** 0.92 * (1 - 0.12 * ((t * 7) % 1)) + 0.05;
  const inner = new Mesh(new ConeGeometry(2.9, height - 0.4, 20), new MeshLambertMaterial({ color: '#0c3328' }));
  inner.position.y = base + height / 2 - 0.2;
  scene.add(inner);

  const twig = new ConeGeometry(0.12, 1, 4);
  twig.translate(0, 0.5, 0);
  const count = 2600;
  const twigs = new InstancedMesh(twig, new MeshLambertMaterial(), count);
  const up = new Vector3(0, 1, 0);
  const out = new Vector3();
  const color = new Color();
  for (let i = 0; i < count; i++) {
    const t = 1 - Math.sqrt(rnd(0.004, 1));
    const a = i * 2.39996;
    const r = wide(t);
    out.set(Math.cos(a), -0.42 + t * 0.9, Math.sin(a)).normalize();
    const length = 0.55 + (1 - t) * 0.65;
    const m = new Matrix4().compose(
      new Vector3(Math.cos(a) * (r - length * 0.55), base + t * height + 0.1, Math.sin(a) * (r - length * 0.55)),
      new Quaternion().setFromUnitVectors(up, out), new Vector3(1.1, length, 1.1),
    );
    twigs.setMatrixAt(i, m);
    twigs.setColorAt(i, rnd() < 0.1 ? color.set('#cfe3e6') : color.setHSL(rnd(0.39, 0.43), rnd(0.5, 0.65), rnd(0.1, 0.2)));
  }
  twigs.castShadow = true;
  scene.add(twigs);

  const ball = new SphereGeometry(0.2, 14, 10);
  const balls = new InstancedMesh(ball, new MeshStandardMaterial({ roughness: 0.22, metalness: 0.35 }), 90);
  const shades = ['#d2202e', '#f2b632', '#e8eef2', '#1f8f86', '#e0567a'];
  for (let i = 0; i < 90; i++) {
    const t = 0.03 + 0.85 * (i / 90);
    const a = i * 2.39996 + 1;
    const r = wide(t) + 0.06;
    balls.setMatrixAt(i, new Matrix4().compose(new Vector3(Math.cos(a) * r, base + t * height, Math.sin(a) * r), new Quaternion(), new Vector3().setScalar(rnd(0.7, 1.2) * (1.1 - t * 0.5))));
    balls.setColorAt(i, color.set(shades[i % 5]));
  }
  scene.add(balls);

  const lamps = [];
  for (let i = 0; i < 300; i++) {
    const t = (i / 300) * 0.95;
    const a = t * TAU * 9;
    const r = wide(t) + 0.12;
    lamps.push({ v: new Vector3(Math.cos(a) * r, base + t * height, Math.sin(a) * r), color: i % 9 === 0 ? '#ff8a6b' : '#ffcf7a', size: 1.25, twinkle: 0.65 });
  }
  lamps.push({ v: new Vector3(0, base + height + 0.45, 0), color: '#ffd27a', size: 12, twinkle: 0.15 });
  scene.add(lampPoints(lamps, clock));

  const star = new Shape();
  for (let i = 0; i < 10; i++) {
    const r = i % 2 ? 0.26 : 0.62;
    const a = (i / 10) * TAU + Math.PI / 2;
    star[i ? 'lineTo' : 'moveTo'](Math.cos(a) * r, Math.sin(a) * r);
  }
  const top = new Mesh(new ExtrudeGeometry(star, { depth: 0.14, bevelSize: 0.05, bevelThickness: 0.05, bevelSegments: 1 }).center(), new MeshBasicMaterial({ color: '#ffd45e', toneMapped: false }));
  top.position.y = base + height + 0.45;
  scene.add(top);
  return top;
}

function build(scene, clock) {
  const rnd = dice(11);
  const still = new Model();

  // Snowy ground that rolls up into hills.
  const ground = new PlaneGeometry(160, 160, 90, 90);
  ground.rotateX(-Math.PI / 2);
  for (let i = 0, p = ground.attributes.position; i < p.count; i++) p.setY(i, hill(p.getX(i), p.getZ(i)));
  ground.computeVertexNormals();
  const snow = new Mesh(ground, new MeshLambertMaterial({ color: '#dfeaf5' }));
  snow.receiveShadow = true;
  scene.add(snow);

  const path = new Mesh(new CircleGeometry(9.7, 64), new MeshLambertMaterial({ color: '#c6d3e2' }));
  path.rotation.x = -Math.PI / 2;
  path.position.y = 0.02;
  path.receiveShadow = true;
  scene.add(path);
  const lake = new Mesh(new CircleGeometry(4.7, 48), new MeshStandardMaterial({ color: '#2f6f9c', roughness: 0.15, metalness: 0.3, emissive: '#0c2f4a' }));
  lake.rotation.x = -Math.PI / 2;
  lake.position.set(-10.5, 0.05, 7.6);
  scene.add(lake);

  still.put(-11, 0, -5.5, 0.9, 1, bigTop);
  still.put(11, 0, -7.6, -0.7, 1.05, glasshouse);
  still.put(12.6, 0, 3.6, -0.85, 0.95, hut);
  still.put(10.2, 0, 5.4, -0.6, 0.8, santa);
  still.put(11.4, 0, 7.4, 2.4, 0.85, () => reindeer(still, true));
  still.put(9.2, 0, 3.4, 0, 0.9, candyCane);
  still.put(13.2, 0, 6.6, 2, 0.9, candyCane);
  still.put(-3.4, 0, 8, -0.4, 1, station);
  for (let i = 0; i < 26; i++) {
    const a = (i / 26) * TAU;
    still.add('ball', [0.32, 8], '#eef4fa', { at: [-10.5 + Math.cos(a) * 4.8, 0.02, 7.6 + Math.sin(a) * 4.8], scale: [rnd(0.8, 1.6), 0.6, rnd(0.8, 1.4)] });
  }

  // The railway.
  for (const r of [TRACK - 0.28, TRACK + 0.28]) still.add('ring', [r, 0.04, TAU, 96], '#5d6b78', { at: [0, 0.1, 0], turn: [Math.PI / 2, 0, 0] });
  for (let i = 0; i < 84; i++) {
    const a = (i / 84) * TAU;
    still.add('box', [0.9, 0.06, 0.16], '#6b5140', { at: [Math.cos(a) * TRACK, 0.05, Math.sin(a) * TRACK], turn: [0, -a, 0] });
  }
  const paper = [['#d2202e', '#f2c14e'], ['#17615a', '#f7ecd6'], ['#f2c14e', '#b3202c'], ['#2c4f8c', '#f7ecd6'], ['#e0567a', '#ffffff']];
  for (let i = 0; i < 16; i++) {
    const a = rnd(0, TAU);
    const r = rnd(3.4, 4.9);
    still.put(Math.cos(a) * r, 0, Math.sin(a) * r, rnd(0, 3), 1, () => gift(still, rnd(0.45, 0.9), ...paper[i % 5]));
  }
  still.add('tube', [0.45, 0.6, 1.4, 10], '#4a3328', { at: [0, 0.6, 0] });

  for (let i = 0; i < 10; i++) {
    const a = (i / 10) * TAU + 0.2;
    still.put(Math.cos(a) * 8.9, 0, Math.sin(a) * 8.9, 0, 1, lamppost);
    // Strings of bulbs from each lamp to the tree.
    if (i % 2 === 0) {
      for (let k = 1; k < 16; k++) {
        const t = k / 16;
        const r = 8.9 * (1 - t) + 1.6 * t;
        still.lamp(Math.cos(a) * r, 2.5 * (1 - t) + 7 * t - Math.sin(t * Math.PI) * 1.3, Math.sin(a) * r, ['#ffcf7a', '#ff7d5a', '#7fe0c4'][k % 3], 1, 0.5);
      }
    }
  }

  const busy = [[-11, -5.5, 4.6], [11, -7.6, 4.4], [12.6, 3.6, 4], [10.4, 6.4, 3], [-3.4, 8, 3], [-10.5, 7.6, 6], [5.4, 11, 3.6]];
  for (let i = 0; i < 150; i++) {
    const a = rnd(0, TAU);
    const r = i < 30 ? rnd(10.5, 16) : rnd(16, 46);
    const [x, z] = [Math.cos(a) * r, Math.sin(a) * r];
    const size = rnd(1.8, 4.2);
    if (z > 9 && x > 8) continue;
    // Keep the front open so nothing hides the park.
    if (busy.some(([bx, bz, br]) => Math.hypot(x - bx, z - bz) < br) || (z > 13 && Math.abs(x) < 24)) continue;
    still.put(x, hill(x, z) - 0.05, z, a, 1, () => pine(still, size, true, rnd() < 0.5 ? '#1f5a4b' : '#2a6b55'));
  }
  // Stars and far-off windows.
  for (let i = 0; i < 160; i++) {
    const a = rnd(0, TAU);
    still.lamp(Math.cos(a) * 75, rnd(14, 60), Math.sin(a) * 75, '#dfeaff', rnd(0.6, 1.8), 0.7);
  }
  scene.add(still.make(clock, { shadow: true }));
  const star = bigTree(scene, clock, rnd);

  const moving = [];

  // Train.
  const cars = [engine, coach, coach, coach].map((draw) => {
    const m = new Model();
    draw(m);
    const g = m.make(clock);
    scene.add(g);
    return g;
  });
  const puff = new InstancedMesh(new IcosahedronGeometry(0.3, 2), new MeshLambertMaterial({ color: '#e8eef6', transparent: true, opacity: 0.55, depthWrite: false }), 26);
  puff.frustumCulled = false;
  scene.add(puff);
  const puffs = Array.from({ length: 26 }, (_, i) => ({ age: i * 0.12, x: 0, y: -9, z: 0 }));
  const matrix = new Matrix4();
  const spin = new Quaternion();
  moving.push((time, step) => {
    const lead = -time * 0.24;
    cars.forEach((car, i) => {
      const a = lead + i * 0.325;
      car.position.set(Math.cos(a) * TRACK, 0.08, Math.sin(a) * TRACK);
      car.rotation.y = -a + Math.PI / 2;
    });
    puffs.forEach((p, i) => {
      p.age += step;
      if (p.age > 3.1) {
        p.age = 0;
        const a = lead - 0.09;
        Object.assign(p, { x: Math.cos(a) * TRACK, y: 1.7, z: Math.sin(a) * TRACK });
      }
      const s = Math.max(0.001, (0.4 + p.age * 0.75) * Math.max(0, 1 - p.age / 3.1) ** 0.6);
      matrix.compose(new Vector3(p.x + p.age * 0.4, p.y + p.age * 0.85, p.z), spin, new Vector3(s, s, s));
      puff.setMatrixAt(i, matrix);
    });
    puff.instanceMatrix.needsUpdate = true;
    star.rotation.y = Math.sin(time * 0.8) * 0.5;
  });

  // Carousel.
  const ride = new Model();
  carouselTop(ride);
  const carousel = ride.make(clock, { shadow: true });
  carousel.position.set(5.4, 0, 11);
  carousel.scale.setScalar(0.9);
  scene.add(carousel);
  moving.push((time) => { carousel.rotation.y = -time * 0.5; });

  // Boats.
  const hulls = ['#b3402c', '#1d5a6c', '#23694f', '#6b3a7a'];
  const boats = hulls.map((hull) => {
    const m = new Model();
    boat(m, hull);
    const g = m.make(clock);
    g.scale.setScalar(0.72);
    scene.add(g);
    return g;
  });
  moving.push((time) => boats.forEach((b, i) => {
    const a = time * 0.16 + (i / 4) * TAU;
    b.position.set(-10.5 + Math.cos(a) * 2.9, 0.08 + Math.sin(time * 1.6 + i) * 0.04, 7.6 + Math.sin(a) * 2.9);
    b.rotation.set(0, -a - Math.PI / 2, Math.sin(time * 1.3 + i) * 0.05);
  }));

  // Visitors strolling round the path.
  const crowd = [];
  for (let i = 0; i < 34; i++) {
    const m = new Model();
    person(m, ['#6f131d', '#243a5c', '#1f4a3d', '#7a4a2a', '#4b2a5e'][i % 5], ['#b3202c', '#f2c14e', '#f7ecd6'][i % 3], rnd(0.75, 1.15));
    const g = m.make(clock);
    g.r = i % 2 ? rnd(7.7, 8.4) : rnd(9.2, 9.6);
    g.a = rnd(0, TAU);
    g.v = rnd(0.02, 0.05) * (i % 2 ? 1 : -1);
    scene.add(g);
    crowd.push(g);
  }
  moving.push((time) => crowd.forEach((g, i) => {
    const a = g.a + time * g.v;
    g.position.set(Math.cos(a) * g.r, Math.abs(Math.sin(time * 5 + i)) * 0.05, Math.sin(a) * g.r);
  }));

  // Santa's sleigh, with a trail of gold dust.
  const sleighModel = new Model();
  sleigh(sleighModel);
  const flyer = sleighModel.make(clock);
  flyer.scale.setScalar(0.78);
  scene.add(flyer);
  const dust = lampPoints(Array.from({ length: 70 }, (_, i) => ({ v: new Vector3(), color: i % 3 ? '#ffd98c' : '#ffffff', size: 1.5 * (1 - i / 80), twinkle: 0.8 })), clock);
  scene.add(dust);
  const route = (t) => new Vector3(Math.cos(t) * 15, 9.3 + Math.sin(t * 2) * 1.1, Math.sin(t) * 12 - 2);
  moving.push((time) => {
    const t = time * 0.2 + 2.2;
    const at = route(t);
    flyer.position.copy(at);
    const ahead = route(t + 0.02).sub(at);
    flyer.rotation.copy(new Euler(0, Math.atan2(-ahead.z, ahead.x), Math.atan2(ahead.y, Math.hypot(ahead.x, ahead.z)), 'YXZ'));
    const p = dust.geometry.attributes.position;
    for (let i = 0; i < 70; i++) {
      const q = route(t - 0.05 - i * 0.011);
      p.setXYZ(i, q.x + Math.sin(i * 7.1) * 0.012 * i, q.y + 0.3 + Math.cos(i * 5.3) * 0.012 * i, q.z);
    }
    p.needsUpdate = true;
  });

  for (const [i, home] of [[11, 14, -20], [3, 17, -24], [-12, 15, -22]].entries()) {
    const f = firework(clock, home, 31 + i * 17);
    scene.add(f);
    moving.push(f.tick);
  }
  scene.add(snowfall(1500, 26, 22, clock));
  return moving;
}

/** @param {HTMLElement} hero the section that holds the canvas and the labels */
export function start(hero) {
  const canvas = hero.querySelector('canvas');
  const renderer = new WebGLRenderer({ canvas, antialias: true, powerPreference: 'high-performance' });
  renderer.toneMapping = ACESFilmicToneMapping;
  renderer.toneMappingExposure = 1.12;
  renderer.shadowMap.enabled = true;
  renderer.shadowMap.type = PCFSoftShadowMap;
  renderer.shadowMap.autoUpdate = false;

  const clock = { time: { value: 0 }, scale: { value: 400 } };
  const scene = new Scene();
  scene.background = skyTexture([[0, '#060f28'], [0.18, '#1b3568'], [0.3, '#33548a'], [1, '#33548a']]);
  scene.fog = new FogExp2('#213f74', 0.015);
  scene.add(new HemisphereLight('#9fc0f5', '#3a4878', 1.0));
  const moon = new DirectionalLight('#c9dcff', 1.5);
  moon.position.set(-14, 22, 12);
  moon.castShadow = true;
  moon.shadow.mapSize.set(2048, 2048);
  Object.assign(moon.shadow.camera, { left: -20, right: 20, top: 20, bottom: -20, far: 70 });
  moon.shadow.bias = -0.0015;
  scene.add(moon);
  for (const [color, power, x, y, z, reach] of [['#ffab4d', 260, 0, 4.5, 6, 18], ['#ff9a45', 170, -9, 3, -1.8, 13], ['#ff9a45', 200, 9, 3, -4, 14], ['#ff9a45', 150, 10.5, 2.6, 6.6, 12], ['#ff9a45', 90, -3.4, 3, 10.5, 9], ['#ffb45e', 45, 5.4, 2.4, 12.6, 7]]) {
    const light = new PointLight(color, power, reach);
    light.position.set(x, y, z);
    scene.add(light);
  }
  const moving = build(scene, clock);
  renderer.shadowMap.needsUpdate = true;

  const camera = new PerspectiveCamera(31, 1, 1, 160);
  const pins = [...hero.querySelectorAll('[data-spot]')].filter((pin) => SPOTS[pin.dataset.spot]).map((pin) => ({ pin, half: pin.offsetWidth / 2, at: new Vector3(...SPOTS[pin.dataset.spot]) }));
  let sharp = Math.min(devicePixelRatio, 1.75);
  let wide = false;

  function fit() {
    const box = canvas.getBoundingClientRect();
    wide = box.width > 900;
    renderer.setPixelRatio(sharp);
    renderer.setSize(box.width, box.height, false);
    camera.aspect = box.width / box.height;
    camera.clearViewOffset();
    // Leave the left side for the words.
    if (wide) camera.setViewOffset(box.width, box.height, -box.width * 0.185, box.height * 0.02, box.width, box.height);
    camera.updateProjectionMatrix();
    clock.scale.value = (box.height * sharp) / (2 * Math.tan((camera.fov * Math.PI) / 360));
    clock.scale.value *= 0.85;
    hero.width3d = box.width;
    hero.height3d = box.height;
    if (!running) draw(0);
  }

  let turn = 0.12;
  let wanted = 0.12;
  let lift = 0;
  let held = null;
  canvas.addEventListener('pointerdown', (e) => {
    held = { x: e.clientX, from: wanted };
    canvas.setPointerCapture(e.pointerId);
  });
  canvas.addEventListener('pointermove', (e) => {
    if (held) wanted = held.from - (e.clientX - held.x) * 0.006;
    else lift = (e.offsetY / canvas.clientHeight - 0.5) * 0.12;
    if (held && !running) draw(0);
  });
  for (const end of ['pointerup', 'pointercancel']) canvas.addEventListener(end, () => { held = null; });

  const v = new Vector3();
  function draw(step) {
    clock.time.value += step;
    const time = clock.time.value;
    for (const move of moving) move(time, step);
    turn += (wanted - turn) * (step ? Math.min(1, step * 5) : 1);
    const yaw = turn + Math.sin(time * 0.1) * 0.22;
    const away = wide ? 47 : 50;
    const high = 0.36 + lift;
    camera.position.set(Math.sin(yaw) * away * Math.cos(high), away * Math.sin(high) + 2, Math.cos(yaw) * away * Math.cos(high));
    camera.lookAt(0, wide ? 3.2 : 3, 0);
    renderer.render(scene, camera);
    const shown = [];
    for (const { pin, half, at } of pins) {
      v.copy(at).project(camera);
      const x = (v.x * 0.5 + 0.5) * hero.width3d;
      const y = (-v.y * 0.5 + 0.5) * hero.height3d;
      pin.style.transform = `translate(-50%, -100%) translate(${x.toFixed(1)}px, ${y.toFixed(1)}px)`;
      const outside = x - half < (wide ? hero.width3d * 0.38 - half : 4) || x + half > hero.width3d - 4 || Math.cos(Math.atan2(at.x, at.z) - yaw) < -0.8;
      const crowded = shown.some((s) => Math.abs(s.x - x) < s.half + half && Math.abs(s.y - y) < 40);
      if (!outside && !crowded) shown.push({ x, y, half });
      pin.classList.toggle('off', outside || crowded);
    }
  }

  // Only draw when somebody can see it, and draw less sharply on slower machines.
  let running = false;
  let last = 0;
  let slow = 0;
  let frames = 0;
  let settled = 0; // the first second is always slow
  function frame(now) {
    if (!running) return;
    requestAnimationFrame(frame);
    const step = Math.min(0.05, (now - last) / 1000);
    slow += now - last;
    last = now;
    if (++frames === 50) {
      if (settled++ && slow / frames > 26 && sharp > 0.8) {
        sharp = Math.max(0.75, sharp * 0.75);
        fit();
      }
      frames = slow = 0;
    }
    draw(step);
  }

  let visible = true;
  let paused = false;
  const update = () => {
    const should = visible && !paused && !document.hidden;
    if (should && !running) {
      running = true;
      last = performance.now();
      frames = slow = 0;
      requestAnimationFrame(frame);
    } else if (!should) running = false;
  };
  new IntersectionObserver(([entry]) => { visible = entry.isIntersecting; update(); }).observe(canvas);
  document.addEventListener('visibilitychange', update);
  new ResizeObserver(fit).observe(canvas);
  canvas.addEventListener('webglcontextlost', () => { running = false; hero.classList.remove('live'); });

  clock.time.value = 1;
  fit();
  draw(0.016);
  hero.classList.add('live');
  update();
  return { pause(on) { paused = on; update(); } };
}
