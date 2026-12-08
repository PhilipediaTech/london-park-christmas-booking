// Building blocks shared by the 3D park and the view from a seat.
import {
  AdditiveBlending, BufferAttribute, BufferGeometry, CanvasTexture, Color, Euler, Group, Matrix4, Mesh,
  MeshBasicMaterial, MeshLambertMaterial, Points, Quaternion, ShaderMaterial, SRGBColorSpace, Vector3,
  BoxGeometry, CapsuleGeometry, ConeGeometry, CylinderGeometry, IcosahedronGeometry, SphereGeometry, TorusGeometry,
} from 'three';
import { mergeGeometries } from 'three/examples/jsm/utils/BufferGeometryUtils.js';

export const matte = new MeshLambertMaterial({ vertexColors: true });
export const bright = new MeshBasicMaterial({ vertexColors: true, toneMapped: false });

/** The same "random" park every time. */
export function dice(seed = 7) {
  let s = seed;
  return (from = 0, to = 1) => {
    s = (s * 16807) % 2147483647;
    return from + (s / 2147483647) * (to - from);
  };
}

const shape = {
  box: (w, h, d) => new BoxGeometry(w, h, d),
  ball: (r, detail = 14) => new SphereGeometry(r, detail, Math.ceil(detail * 0.7)),
  cone: (r, h, sides = 12) => new ConeGeometry(r, h, sides),
  tube: (top, bottom, h, sides = 12) => new CylinderGeometry(top, bottom, h, sides),
  pill: (r, h) => new CapsuleGeometry(r, h, 3, 8),
  ring: (r, t, arc = Math.PI * 2, sides = 48) => new TorusGeometry(r, t, 6, sides, arc),
  gem: (r) => new IcosahedronGeometry(r, 1),
};

/**
 * Collects many small coloured shapes and turns them into two meshes at most:
 * one that takes light and one that gives it. Few draws keep it fast.
 */
export class Model {
  matte = [];
  bright = [];
  lamps = [];
  place = [new Matrix4()];

  #add(list, kind, size, color, { at = [0, 0, 0], turn = [0, 0, 0], scale = [1, 1, 1] } = {}) {
    let g = shape[kind](...size);
    if (g.index) g = g.toNonIndexed();
    g.deleteAttribute('uv');
    const m = new Matrix4().compose(new Vector3(...at), new Quaternion().setFromEuler(new Euler(...turn)), new Vector3(...scale));
    g.applyMatrix4(m.premultiply(this.place.at(-1)));
    const c = new Color(color);
    const count = g.attributes.position.count;
    const colors = new Float32Array(count * 3);
    for (let i = 0; i < count; i++) c.toArray(colors, i * 3);
    g.setAttribute('color', new BufferAttribute(colors, 3));
    list.push(g);
    return g;
  }

  add(kind, size, color, how) {
    this.#add(this.matte, kind, size, color, how);
    return this;
  }

  lit(kind, size, color, how) {
    this.#add(this.bright, kind, size, color, how);
    return this;
  }

  /** Stripes: every other slice round the shape gets the second colour. */
  stripes(kind, size, a, b, slices, how) {
    const g = this.#add(this.matte, kind, size, a, how);
    const second = new Color(b);
    const p = g.attributes.position;
    const inverse = this.place.at(-1).clone();
    const at = new Vector3(...(how?.at ?? [0, 0, 0])).applyMatrix4(inverse);
    for (let i = 0; i < p.count; i += 3) {
      const x = (p.getX(i) + p.getX(i + 1) + p.getX(i + 2)) / 3 - at.x;
      const z = (p.getZ(i) + p.getZ(i + 1) + p.getZ(i + 2)) / 3 - at.z;
      if (Math.floor(((Math.atan2(z, x) + Math.PI) / (Math.PI * 2)) * slices + 1e-4) % 2) {
        for (let k = 0; k < 3; k++) g.attributes.color.setXYZ(i + k, second.r, second.g, second.b);
      }
    }
    return this;
  }

  lamp(x, y, z, color = '#ffbf66', size = 1, twinkle = 0.25) {
    const v = new Vector3(x, y, z).applyMatrix4(this.place.at(-1));
    this.lamps.push({ v, color, size, twinkle });
    return this;
  }

  /** Runs `build` with everything moved, turned and scaled. */
  put(x, y, z, turn, scale, build) {
    const m = new Matrix4().compose(new Vector3(x, y, z), new Quaternion().setFromEuler(new Euler(0, turn, 0)), new Vector3(scale, scale, scale));
    this.place.push(this.place.at(-1).clone().multiply(m));
    build(this);
    this.place.pop();
    return this;
  }

  /** @param {{time: object, scale: object}} clock shared by all lamps */
  make(clock, { shadow = false } = {}) {
    const group = new Group();
    if (this.matte.length) {
      const mesh = new Mesh(mergeGeometries(this.matte), matte);
      mesh.castShadow = mesh.receiveShadow = shadow;
      group.add(mesh);
    }
    if (this.bright.length) group.add(new Mesh(mergeGeometries(this.bright), bright));
    if (this.lamps.length) group.add(lampPoints(this.lamps, clock));
    return group;
  }
}

export function lampPoints(lamps, clock) {
  const n = lamps.length;
  const g = new BufferGeometry();
  const position = new Float32Array(n * 3);
  const color = new Float32Array(n * 3);
  const info = new Float32Array(n * 3);
  lamps.forEach((lamp, i) => {
    lamp.v.toArray(position, i * 3);
    new Color(lamp.color).toArray(color, i * 3);
    info.set([lamp.size, i * 2.4, lamp.twinkle], i * 3);
  });
  g.setAttribute('position', new BufferAttribute(position, 3));
  g.setAttribute('color', new BufferAttribute(color, 3));
  g.setAttribute('info', new BufferAttribute(info, 3));
  const points = new Points(g, new ShaderMaterial({
    uniforms: { time: clock.time, scale: clock.scale },
    transparent: true, depthWrite: false, blending: AdditiveBlending,
    vertexShader: `attribute vec3 color; attribute vec3 info; uniform float time, scale; varying vec3 c; varying float b;
      void main() {
        c = color; b = 1.0 - info.z * (0.5 + 0.5 * sin(time * 2.2 + info.y));
        vec4 p = modelViewMatrix * vec4(position, 1.0);
        gl_Position = projectionMatrix * p;
        gl_PointSize = min(info.x * scale / -p.z, 240.0);
      }`,
    fragmentShader: `varying vec3 c; varying float b;
      void main() {
        float d = length(gl_PointCoord - 0.5) * 2.0;
        if (d > 1.0) discard;
        float core = smoothstep(0.2, 0.05, d);
        float halo = pow(1.0 - d, 2.4) * 0.6;
        gl_FragColor = vec4(mix(c, vec3(1.0, 0.93, 0.75), core * 0.6) * b, core + halo);
        #include <colorspace_fragment>
      }`,
  }));
  points.frustumCulled = false;
  return points;
}

export function snowfall(count, width, height, clock) {
  const rnd = dice(91);
  const position = new Float32Array(count * 3);
  const info = new Float32Array(count * 2);
  for (let i = 0; i < count; i++) {
    position.set([rnd(-width, width), rnd(0, height), rnd(-width, width)], i * 3);
    info.set([rnd(0.5, 1), rnd(0, 6.28)], i * 2);
  }
  const g = new BufferGeometry();
  g.setAttribute('position', new BufferAttribute(position, 3));
  g.setAttribute('info', new BufferAttribute(info, 2));
  const points = new Points(g, new ShaderMaterial({
    uniforms: { time: clock.time, scale: clock.scale, tall: { value: height } },
    transparent: true, depthWrite: false,
    vertexShader: `attribute vec2 info; uniform float time, scale, tall; varying float a;
      void main() {
        vec3 q = position;
        q.y = mod(q.y - time * info.x * 1.5, tall);
        q.x += sin(time * 0.6 * info.x + info.y) * 0.9; q.z += cos(time * 0.5 * info.x + info.y) * 0.7;
        vec4 p = modelViewMatrix * vec4(q, 1.0);
        a = smoothstep(0.0, 2.0, tall - q.y) * info.x;
        gl_Position = projectionMatrix * p;
        gl_PointSize = clamp(0.2 * info.x * scale / -p.z, 1.5, 14.0);
      }`,
    fragmentShader: `varying float a;
      void main() { float d = length(gl_PointCoord - 0.5) * 2.0; gl_FragColor = vec4(1.0, 1.0, 1.0, (1.0 - smoothstep(0.3, 1.0, d)) * a * 0.9); }`,
  }));
  points.frustumCulled = false;
  return points;
}

/** One firework. Call the returned function every frame. */
export function firework(clock, home, seed) {
  const rnd = dice(seed);
  const count = 130;
  const position = new Float32Array(count * 3);
  for (let i = 0; i < count; i++) {
    const v = new Vector3(rnd(-1, 1), rnd(-1, 1), rnd(-1, 1)).normalize().multiplyScalar(i % 4 ? 1 : 0.6);
    v.toArray(position, i * 3);
  }
  const g = new BufferGeometry();
  g.setAttribute('position', new BufferAttribute(position, 3));
  const uniforms = { age: { value: 9 }, scale: clock.scale, tint: { value: new Color() }, size: { value: 4 } };
  const points = new Points(g, new ShaderMaterial({
    uniforms, transparent: true, depthWrite: false, blending: AdditiveBlending,
    vertexShader: `uniform float age, scale, size; varying float fade;
      void main() {
        vec3 q = position * size * (1.0 - exp(-2.6 * age)); q.y -= age * age * 0.5;
        fade = clamp(1.0 - age / 2.4, 0.0, 1.0);
        vec4 p = modelViewMatrix * vec4(q, 1.0);
        gl_Position = projectionMatrix * p;
        gl_PointSize = (0.22 + 0.5 * exp(-age * 5.0)) * scale / -p.z * step(0.001, fade);
      }`,
    fragmentShader: `uniform vec3 tint; varying float fade;
      void main() { float d = length(gl_PointCoord - 0.5) * 2.0; if (d > 1.0 || fade <= 0.0) discard;
        gl_FragColor = vec4(mix(tint, vec3(1.0), pow(1.0 - d, 3.0)), pow(1.0 - d, 1.4) * fade);
        #include <colorspace_fragment>
      }`,
  }));
  points.frustumCulled = false;
  const colors = ['#ffcf5c', '#ff6f7d', '#6fe0cb', '#b58cff', '#ffffff', '#ff9a4d'];
  let next = rnd(0.5, 4);
  points.tick = (time, step) => {
    uniforms.age.value += step;
    if (time > next) {
      next = time + rnd(3, 6);
      uniforms.age.value = 0;
      uniforms.size.value = rnd(3, 5);
      uniforms.tint.value.set(colors[Math.floor(rnd(0, colors.length))]);
      points.position.set(home[0] + rnd(-6, 6), home[1] + rnd(-1.5, 2), home[2] + rnd(-3, 3));
    }
  };
  return points;
}

export function skyTexture(stops) {
  const canvas = document.createElement('canvas');
  canvas.width = 4;
  canvas.height = 512;
  const ink = canvas.getContext('2d');
  const fill = ink.createLinearGradient(0, 0, 0, 512);
  for (const [at, color] of stops) fill.addColorStop(at, color);
  ink.fillStyle = fill;
  ink.fillRect(0, 0, 4, 512);
  const texture = new CanvasTexture(canvas);
  texture.colorSpace = SRGBColorSpace;
  return texture;
}

/* Things you find at Christmas. Each one draws into a model, standing on y = 0. */

export function pine(m, h, snowy = true, green = '#1f5a4b') {
  m.add('tube', [h * 0.035, h * 0.05, h * 0.2, 6], '#4a3328', { at: [0, h * 0.1, 0] });
  for (let i = 0; i < 4; i++) {
    const r = h * (0.28 - i * 0.055);
    const y = h * (0.28 + i * 0.19);
    m.add('cone', [r, h * 0.36, 8], green, { at: [0, y, 0], turn: [0, i, 0] });
    if (snowy) m.add('cone', [r * 0.62, h * 0.22, 8], '#f2f7fb', { at: [0, y + h * 0.078, 0], turn: [0, i, 0] });
  }
}

export function person(m, coat, hat = '#b3202c', tall = 1) {
  m.add('cone', [0.2, 0.62, 8], coat, { at: [0, 0.31 * tall, 0], scale: [1, tall, 1] });
  m.add('ball', [0.12, 8], '#c98f6b', { at: [0, 0.66 * tall, 0] });
  m.add('cone', [0.12, 0.2, 8], hat, { at: [0, 0.84 * tall, 0] });
}

export function santa(m) {
  m.add('ball', [0.5, 14], '#c4202c', { at: [0, 0.62, 0], scale: [1, 1.2, 0.95] });
  m.add('ring', [0.49, 0.06, Math.PI * 2, 20], '#1a1210', { at: [0, 0.6, 0], turn: [Math.PI / 2, 0, 0] });
  m.lit('box', [0.16, 0.14, 0.06], '#ffcf5c', { at: [0, 0.6, 0.52] });
  m.add('ring', [0.4, 0.09, Math.PI * 2, 16], '#ffffff', { at: [0, 0.12, 0], turn: [Math.PI / 2, 0, 0] });
  m.add('ball', [0.27, 12], '#e8b795', { at: [0, 1.36, 0.04] });
  m.add('ball', [0.28, 12], '#ffffff', { at: [0, 1.24, 0.1], scale: [1, 0.9, 0.85] });
  m.add('ball', [0.06, 8], '#d98a72', { at: [0, 1.38, 0.31] });
  for (const s of [-1, 1]) {
    m.add('ball', [0.032, 6], '#1a1210', { at: [s * 0.1, 1.45, 0.27] });
    m.add('pill', [0.13, 0.36], '#c4202c', { at: [s * 0.55, 0.82, 0.08], turn: [0, 0, s * 0.75] });
    m.add('ball', [0.13, 8], '#1a1210', { at: [s * 0.74, 0.62, 0.12] });
    m.add('ball', [0.18, 8], '#1a1210', { at: [s * 0.22, 0.06, 0.14], scale: [1, 0.6, 1.3] });
  }
  m.add('ring', [0.25, 0.075, Math.PI * 2, 16], '#ffffff', { at: [0, 1.54, 0], turn: [Math.PI / 2, 0, 0] });
  m.add('cone', [0.25, 0.56, 12], '#c4202c', { at: [0.05, 1.8, -0.02], turn: [0, 0, -0.22] });
  m.add('ball', [0.085, 8], '#ffffff', { at: [0.13, 2.08, -0.02] });
}

/** Looks along +x. */
export function reindeer(m, redNose = false) {
  const fur = '#8a5a3c';
  m.add('pill', [0.25, 0.62], fur, { at: [0, 0.86, 0], turn: [0, 0, Math.PI / 2] });
  for (const x of [-0.32, 0.32]) for (const z of [-0.14, 0.14]) m.add('tube', [0.055, 0.04, 0.7, 6], '#6d452d', { at: [x, 0.35, z] });
  m.add('pill', [0.12, 0.42], fur, { at: [0.52, 1.2, 0], turn: [0, 0, -0.55] });
  m.add('ball', [0.17, 10], fur, { at: [0.72, 1.5, 0], scale: [1.35, 0.95, 0.9] });
  m.add('ball', [0.085, 8], redNose ? '#e02531' : '#2a1a12', { at: [0.95, 1.48, 0] });
  if (redNose) m.lamp(0.98, 1.48, 0, '#ff3b3b', 1.2, 0.5);
  m.add('cone', [0.07, 0.16, 6], '#f3e7d8', { at: [-0.56, 1.0, 0], turn: [0, 0, 0.9] });
  for (const s of [-1, 1]) {
    m.add('tube', [0.02, 0.035, 0.55, 5], '#d8bd97', { at: [0.62, 1.86, s * 0.17], turn: [s * 0.45, 0, 0.15] });
    m.add('tube', [0.015, 0.025, 0.28, 5], '#d8bd97', { at: [0.74, 1.94, s * 0.22], turn: [0, 0, -0.8] });
    m.add('tube', [0.015, 0.025, 0.24, 5], '#d8bd97', { at: [0.52, 2.0, s * 0.26], turn: [s * 0.3, 0, 0.8] });
  }
  m.add('ring', [0.15, 0.04, Math.PI * 2, 12], '#c4202c', { at: [0.5, 1.12, 0], turn: [0, Math.PI / 2, 0.5] });
}

/** A sleigh and its team, flying along +x. */
export function sleigh(m) {
  m.add('box', [1.6, 0.5, 0.95], '#b3202c', { at: [-0.2, 0.55, 0] });
  m.add('box', [0.16, 0.85, 0.95], '#8f1722', { at: [-1.0, 0.85, 0], turn: [0, 0, 0.18] });
  m.add('box', [0.2, 0.5, 0.95], '#8f1722', { at: [0.66, 0.7, 0], turn: [0, 0, -0.5] });
  for (const z of [-0.42, 0.42]) {
    m.lit('tube', [0.035, 0.035, 2.2, 6], '#f2c14e', { at: [-0.1, 0.1, z], turn: [0, 0, Math.PI / 2] });
    m.lit('ring', [0.24, 0.035, Math.PI, 12], '#f2c14e', { at: [1.0, 0.34, z], turn: [0, 0, -Math.PI / 2] });
  }
  m.add('ball', [0.48, 10], '#7a4a2a', { at: [-0.65, 1.0, 0] });
  for (const [x, z, c] of [[-0.75, 0.25, '#2a7f78'], [-0.4, -0.28, '#f2c14e'], [-0.8, -0.2, '#e0503a']]) m.add('box', [0.3, 0.3, 0.3], c, { at: [x, 1.32, z], turn: [0.3, 0.5, 0] });
  m.put(0.2, 0.55, 0, Math.PI / 2, 0.62, santa);
  for (let i = 0; i < 3; i++) for (const z of [-0.42, 0.42]) m.put(2.4 + i * 1.75, 0.25 + i * 0.1, z, 0, 0.8, () => reindeer(m));
  m.put(7.7, 0.6, 0, 0, 0.8, () => reindeer(m, true));
  m.lit('tube', [0.015, 0.015, 7, 4], '#f2c14e', { at: [4.1, 1.05, 0], turn: [0, 0, Math.PI / 2 + 0.05] });
}

export function boat(m, hull, lanterns = ['#ffb84d', '#ff7d5a', '#ffd98c']) {
  m.add('ball', [1, 14], hull, { at: [0, 0.1, 0], scale: [1.25, 0.34, 0.5] });
  m.add('tube', [0.03, 0.03, 2, 6], '#4a3328', { at: [0, 1, 0] });
  m.put(-0.45, 0.2, 0, 0, 0.9, () => person(m, '#2c5a4a'));
  m.put(0.45, 0.2, 0, 0, 0.9, () => person(m, '#8c1b29', '#f2c14e'));
  for (let i = 1; i < 6; i++) for (const s of [-1, 1]) {
    const c = lanterns[(i + (s > 0 ? 1 : 0)) % lanterns.length];
    m.lit('ball', [0.1, 8], c, { at: [s * i * 0.21, 1.95 - i * 0.28, 0] });
    m.lamp(s * i * 0.21, 1.95 - i * 0.28, 0, c, 1.1, 0.3);
  }
}

export function gift(m, size, paper, ribbon) {
  m.add('box', [size, size * 0.8, size], paper, { at: [0, size * 0.4, 0] });
  m.add('box', [size * 1.02, size * 0.82, size * 0.2], ribbon, { at: [0, size * 0.4, 0] });
  m.add('box', [size * 0.2, size * 0.82, size * 1.02], ribbon, { at: [0, size * 0.4, 0] });
  for (const s of [-1, 1]) m.add('ball', [size * 0.17, 8], ribbon, { at: [s * size * 0.16, size * 0.9, 0], scale: [1.2, 0.7, 0.7] });
}

export function lamppost(m) {
  m.add('tube', [0.05, 0.08, 2.1, 6], '#1b2a2a', { at: [0, 1.05, 0] });
  m.lit('box', [0.26, 0.34, 0.26], '#ffdf9a', { at: [0, 2.25, 0] });
  m.add('cone', [0.28, 0.2, 4], '#1b2a2a', { at: [0, 2.52, 0], turn: [0, Math.PI / 4, 0] });
  m.add('cone', [0.2, 0.12, 4], '#f2f7fb', { at: [0, 2.6, 0], turn: [0, Math.PI / 4, 0] });
  m.lamp(0, 2.25, 0, '#ffb04d', 4.2, 0.08);
}

export function hut(m) {
  m.add('box', [2.6, 1.7, 2.2], '#7a3f2a', { at: [0, 0.85, 0] });
  for (let i = 0; i < 5; i++) m.add('box', [2.66, 0.05, 2.26], '#5c2d1e', { at: [0, 0.2 + i * 0.34, 0] });
  for (const s of [-1, 1]) {
    m.add('box', [1.95, 0.16, 2.7], '#4c251b', { at: [s * 0.76, 2.22, 0], turn: [0, 0, -s * 0.72] });
    m.add('box', [2.0, 0.2, 2.8], '#f4f8fb', { at: [s * 0.78, 2.36, 0], turn: [0, 0, -s * 0.72] });
  }
  m.add('box', [1.7, 0.9, 2.1], '#7a3f2a', { at: [0, 1.9, 0], scale: [0.62, 1, 1] });
  m.add('box', [0.4, 0.9, 0.4], '#8d4a38', { at: [0.75, 2.8, -0.4] }).add('box', [0.48, 0.14, 0.48], '#f4f8fb', { at: [0.75, 3.28, -0.4] });
  m.add('box', [0.62, 1.1, 0.08], '#2c6a4f', { at: [0, 0.55, 1.12] });
  m.add('ring', [0.18, 0.06, Math.PI * 2, 14], '#1f5a3a', { at: [0, 0.82, 1.18] });
  for (const x of [-0.85, 0.85]) {
    m.lit('box', [0.5, 0.5, 0.06], '#ffd27a', { at: [x, 1.0, 1.12] });
    m.add('box', [0.05, 0.5, 0.08], '#4c251b', { at: [x, 1.0, 1.14] }).add('box', [0.5, 0.05, 0.08], '#4c251b', { at: [x, 1.0, 1.14] });
    m.lamp(x, 1.0, 1.3, '#ffb04d', 4, 0.1);
  }
  for (let i = 0; i <= 8; i++) {
    const t = i / 4 - 1;
    const c = ['#ff5a4d', '#ffd27a', '#6fe0a0'][i % 3];
    m.lit('ball', [0.06, 6], c, { at: [t * 1.4, 2.9 - Math.abs(t) * 1.3, 1.42] }).lamp(t * 1.4, 2.9 - Math.abs(t) * 1.3, 1.42, c, 0.9, 0.6);
  }
}

export function candyCane(m, h = 1.6) {
  for (let i = 0; i < 8; i++) m.add('tube', [0.09, 0.09, h / 8, 8], i % 2 ? '#ffffff' : '#d2202e', { at: [0, (h / 8) * (i + 0.5), 0] });
  for (let i = 0; i < 6; i++) m.add('ring', [0.24, 0.09, Math.PI / 6, 3], i % 2 ? '#d2202e' : '#ffffff', { at: [0.24, h, 0], turn: [0, 0, (Math.PI / 6) * i] });
}
