// Stadion low-poly yang dibuat sepenuhnya dengan kode: lapangan, diamond, base, tembok,
// tribun, penonton (instanced), menara lampu, papan skor, langit, dan awan.
// Koordinat: home plate di (0,0,0), base 1 di sisi +x, center field ke arah -z (satuan meter).
import * as THREE from '../lib/three.module.min.js';
import { rand, pick } from './util.js';

export const BASES = [
  new THREE.Vector3(0, 0, 0), // home
  new THREE.Vector3(19.4, 0, -19.4),
  new THREE.Vector3(0, 0, -38.8),
  new THREE.Vector3(-19.4, 0, -19.4),
];
export const MOUND = new THREE.Vector3(0, 0, -18.44);
export const WALL_R = 78;

function canvasTexture(w, h, draw) {
  const c = document.createElement('canvas');
  c.width = w;
  c.height = h;
  draw(c.getContext('2d'), w, h);
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = 4;
  return t;
}

function grassTexture() {
  const t = canvasTexture(512, 512, (g, w, h) => {
    for (let i = 0; i < 8; i++) {
      g.fillStyle = i % 2 ? '#3f8f3a' : '#4a9e42';
      g.fillRect(0, (i * h) / 8, w, h / 8);
    }
    // butiran rumput
    for (let i = 0; i < 9000; i++) {
      g.fillStyle = `rgba(${20 + Math.random() * 40},${90 + Math.random() * 60},${20 + Math.random() * 30},0.25)`;
      g.fillRect(Math.random() * w, Math.random() * h, 2, 2);
    }
  });
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.repeat.set(14, 14);
  return t;
}

function dirtTexture() {
  const t = canvasTexture(256, 256, (g, w, h) => {
    g.fillStyle = '#b9824e';
    g.fillRect(0, 0, w, h);
    for (let i = 0; i < 5000; i++) {
      const v = Math.random();
      g.fillStyle = v > 0.5 ? 'rgba(220,170,120,0.35)' : 'rgba(120,75,40,0.3)';
      g.fillRect(Math.random() * w, Math.random() * h, 1.5, 1.5);
    }
  });
  t.wrapS = t.wrapT = THREE.RepeatWrapping;
  t.repeat.set(6, 6);
  return t;
}

function flat(geo, mat, y, receive = true) {
  const m = new THREE.Mesh(geo, mat);
  m.rotation.x = -Math.PI / 2;
  m.position.y = y;
  m.receiveShadow = receive;
  return m;
}

/** Papan skor di center field (texture kanvas yang diperbarui game). */
export class Scoreboard {
  constructor() {
    this.canvas = document.createElement('canvas');
    this.canvas.width = 1024;
    this.canvas.height = 512;
    this.texture = new THREE.CanvasTexture(this.canvas);
    this.texture.colorSpace = THREE.SRGBColorSpace;
    const group = new THREE.Group();
    const frame = new THREE.Mesh(new THREE.BoxGeometry(26, 14, 1), new THREE.MeshStandardMaterial({ color: 0x1b2436, roughness: 0.6 }));
    const screen = new THREE.Mesh(new THREE.PlaneGeometry(24, 12), new THREE.MeshBasicMaterial({ map: this.texture, toneMapped: false }));
    screen.position.z = 0.51;
    for (const x of [-9, 9]) {
      const post = new THREE.Mesh(new THREE.BoxGeometry(1.2, 14, 1.2), new THREE.MeshStandardMaterial({ color: 0x2c3448 }));
      post.position.set(x, -12, 0);
      group.add(post);
    }
    group.add(frame, screen);
    group.position.set(0, 26, -(WALL_R + 26));
    this.group = group;
    this.draw({ title: 'BASEBALL QUIZ', home: 0, away: 0, inning: 1, outs: 0, strikes: 0, message: 'SELAMAT DATANG!' });
  }

  draw({ title, home, away, inning, outs, strikes, message, homeName = 'KAMU', awayName = 'LAWAN' }) {
    const g = this.canvas.getContext('2d');
    const W = 1024;
    const H = 512;
    g.fillStyle = '#081022';
    g.fillRect(0, 0, W, H);
    // pola LED
    g.fillStyle = 'rgba(255,255,255,0.03)';
    for (let x = 0; x < W; x += 8) for (let y = 0; y < H; y += 8) g.fillRect(x, y, 4, 4);
    g.textAlign = 'center';
    g.fillStyle = '#ffd23f';
    g.font = 'bold 64px Arial, sans-serif';
    g.fillText(title, W / 2, 80);
    g.font = 'bold 54px Arial, sans-serif';
    g.fillStyle = '#7fd3ff';
    g.fillText(homeName, 260, 170);
    g.fillStyle = '#ff8c8c';
    g.fillText(awayName, 764, 170);
    g.font = 'bold 150px Arial, sans-serif';
    g.fillStyle = '#ffffff';
    g.fillText(String(home), 260, 320);
    g.fillText(String(away), 764, 320);
    g.font = 'bold 44px Arial, sans-serif';
    g.fillStyle = '#ffd23f';
    g.fillText(`INNING ${inning}`, W / 2, 230);
    g.fillStyle = '#ffffff';
    g.fillText(`OUT ${'●'.repeat(outs)}${'○'.repeat(Math.max(0, 3 - outs))}`, W / 2, 290);
    g.fillText(`STRIKE ${'●'.repeat(strikes)}${'○'.repeat(Math.max(0, 3 - strikes))}`, W / 2, 345);
    g.fillStyle = '#ff9a3d';
    g.font = 'bold 60px Arial, sans-serif';
    g.fillText(message ?? '', W / 2, 455);
    this.texture.needsUpdate = true;
  }
}

/** Penonton: dua InstancedMesh (badan + kepala) yang bisa bersorak. */
export class Crowd {
  constructor(seats) {
    const n = seats.length;
    const body = new THREE.InstancedMesh(new THREE.BoxGeometry(0.55, 0.75, 0.4), new THREE.MeshLambertMaterial(), n);
    const head = new THREE.InstancedMesh(new THREE.SphereGeometry(0.2, 6, 5), new THREE.MeshLambertMaterial(), n);
    const shirts = [0x2f6fd6, 0xd2394a, 0xffd23f, 0xffffff, 0x2fa35b, 0xff8a3d, 0x8a4fd1, 0x1d2b4f];
    const skins = [0xf1c27d, 0xe0ac69, 0xc68642, 0x8d5524, 0xffdbac];
    const c = new THREE.Color();
    seats.forEach((s, i) => {
      body.setColorAt(i, c.setHex(pick(shirts)));
      head.setColorAt(i, c.setHex(pick(skins)));
    });
    this.body = body;
    this.head = head;
    this.seats = seats.map((s) => ({ ...s, phase: Math.random() * Math.PI * 2, speed: rand(7, 11) }));
    this.excite = 0;
    this.m = new THREE.Matrix4();
    this.q = new THREE.Quaternion();
    this.p = new THREE.Vector3();
    this.one = new THREE.Vector3(1, 1, 1);
    this.frame = 0;
    this.update(0, 0, true);
    body.frustumCulled = false;
    head.frustumCulled = false;
  }

  cheer(level = 1) {
    this.excite = Math.max(this.excite, level);
  }

  update(dt, time, force = false) {
    this.excite = Math.max(0, this.excite - dt * 0.35);
    this.frame++;
    // Saat tenang, perbarui setiap 4 frame saja untuk menghemat CPU.
    if (!force && this.excite < 0.02 && this.frame % 4) return;
    const { m, q, p, one } = this;
    for (let i = 0; i < this.seats.length; i++) {
      const s = this.seats[i];
      const jump = this.excite > 0.02 ? Math.max(0, Math.sin(time * s.speed + s.phase)) * 0.6 * this.excite : 0;
      const bob = Math.sin(time * 1.5 + s.phase) * 0.03;
      q.setFromAxisAngle(THREE.Object3D.DEFAULT_UP, s.rot);
      p.set(s.x, s.y + 0.38 + jump + bob, s.z);
      m.compose(p, q, one);
      this.body.setMatrixAt(i, m);
      p.y += 0.6;
      m.compose(p, q, one);
      this.head.setMatrixAt(i, m);
    }
    this.body.instanceMatrix.needsUpdate = true;
    this.head.instanceMatrix.needsUpdate = true;
  }
}

/** Tribun bertingkat di sepanjang busur (InstancedMesh balok) + daftar kursi untuk penonton. */
function stands({ cx = 0, cz = 0, r0, tiers, theta0, theta1, color, seatsOut, density = 0.55 }) {
  const depth = 3;
  const rise = 1.6;
  const blocks = [];
  for (let k = 0; k < tiers; k++) {
    const r = r0 + k * depth;
    const segs = Math.ceil(((theta1 - theta0) * r) / 3);
    for (let i = 0; i < segs; i++) {
      const th = theta0 + ((i + 0.5) / segs) * (theta1 - theta0);
      blocks.push({ r, th, h: (k + 1) * rise, w: ((theta1 - theta0) * r) / segs + 0.05 });
      // kursi/penonton
      const per = Math.floor(blocks.at(-1).w / 0.75);
      for (let j = 0; j < per; j++) {
        if (Math.random() > density) continue;
        const t2 = th + ((j + 0.5) / per - 0.5) * (blocks.at(-1).w / r);
        seatsOut.push({
          x: cx + Math.sin(t2) * (r + 0.2), z: cz + Math.cos(t2) * (r + 0.2), y: (k + 1) * rise, rot: t2 + Math.PI,
        });
      }
    }
  }
  const mesh = new THREE.InstancedMesh(new THREE.BoxGeometry(1, 1, 1), new THREE.MeshStandardMaterial({ color, roughness: 0.9 }), blocks.length);
  const m = new THREE.Matrix4();
  const q = new THREE.Quaternion();
  blocks.forEach((b, i) => {
    q.setFromAxisAngle(THREE.Object3D.DEFAULT_UP, b.th);
    m.compose(new THREE.Vector3(cx + Math.sin(b.th) * b.r, b.h / 2, cz + Math.cos(b.th) * b.r), q, new THREE.Vector3(b.w, b.h, depth));
    mesh.setMatrixAt(i, m);
  });
  mesh.receiveShadow = true;
  mesh.computeBoundingSphere();
  return mesh;
}

export function buildStadium(scene, { shadows = true } = {}) {
  const group = new THREE.Group();
  scene.add(group);

  // Langit gradasi
  const sky = new THREE.Mesh(
    new THREE.SphereGeometry(600, 24, 12),
    new THREE.ShaderMaterial({
      side: THREE.BackSide,
      depthWrite: false,
      uniforms: { top: { value: new THREE.Color(0x2a6fd6) }, bottom: { value: new THREE.Color(0xbfe3ff) } },
      vertexShader: 'varying vec3 vP; void main(){ vP = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position,1.0); }',
      fragmentShader: 'uniform vec3 top; uniform vec3 bottom; varying vec3 vP; void main(){ float h = clamp(vP.y*1.6+0.15,0.0,1.0); gl_FragColor = vec4(mix(bottom, top, h),1.0); }',
    }),
  );
  group.add(sky);
  scene.fog = new THREE.Fog(0xbfe3ff, 160, 520);

  // Awan
  const cloudMat = new THREE.MeshLambertMaterial({ color: 0xffffff, transparent: true, opacity: 0.92 });
  const clouds = [];
  for (let i = 0; i < 14; i++) {
    const cg = new THREE.Group();
    for (let j = 0; j < 5; j++) {
      const s = new THREE.Mesh(new THREE.SphereGeometry(rand(6, 11), 8, 6), cloudMat);
      s.position.set(j * 9 - 18, rand(-2, 3), rand(-4, 4));
      s.scale.y = 0.55;
      cg.add(s);
    }
    const a = rand(0, Math.PI * 2);
    cg.position.set(Math.sin(a) * rand(220, 380), rand(90, 150), Math.cos(a) * rand(220, 380));
    cg.userData.speed = rand(0.5, 1.5);
    clouds.push(cg);
    group.add(cg);
  }

  // Cahaya
  const hemi = new THREE.HemisphereLight(0xcfe8ff, 0x3a5a2a, 0.9);
  group.add(hemi);
  const sun = new THREE.DirectionalLight(0xfff2d6, 2.2);
  sun.position.set(-40, 70, 30);
  sun.target.position.set(0, 0, -25);
  sun.castShadow = shadows;
  sun.shadow.mapSize.set(2048, 2048);
  Object.assign(sun.shadow.camera, { left: -60, right: 60, top: 60, bottom: -60, near: 10, far: 200 });
  sun.shadow.bias = -0.0005;
  group.add(sun, sun.target);

  // Tanah
  const grassMat = new THREE.MeshStandardMaterial({ map: grassTexture(), roughness: 1 });
  group.add(flat(new THREE.PlaneGeometry(700, 700), grassMat, 0));
  const dirtTex = dirtTexture();
  const dirtMat = new THREE.MeshStandardMaterial({ map: dirtTex, roughness: 1, polygonOffset: true, polygonOffsetFactor: -1, polygonOffsetUnits: -1 });
  const infield = flat(new THREE.CircleGeometry(29, 64), dirtMat, 0.01);
  infield.position.z = -19.4;
  group.add(infield);
  const innerGrassMat = new THREE.MeshStandardMaterial({ map: grassMat.map, roughness: 1, polygonOffset: true, polygonOffsetFactor: -2, polygonOffsetUnits: -2 });
  const inner = flat(new THREE.PlaneGeometry(24.2, 24.2), innerGrassMat, 0.02);
  inner.rotation.z = Math.PI / 4;
  inner.position.z = -19.4;
  group.add(inner);
  const homeDirt = flat(new THREE.CircleGeometry(4.2, 32), new THREE.MeshStandardMaterial({ map: dirtTex, roughness: 1, polygonOffset: true, polygonOffsetFactor: -3, polygonOffsetUnits: -3 }), 0.03);
  group.add(homeDirt);
  const mound = new THREE.Mesh(new THREE.CylinderGeometry(2.4, 2.8, 0.25, 32), new THREE.MeshStandardMaterial({ map: dirtTex, roughness: 1 }));
  mound.position.set(MOUND.x, 0.12, MOUND.z);
  mound.receiveShadow = true;
  group.add(mound);
  const rubber = new THREE.Mesh(new THREE.BoxGeometry(0.6, 0.05, 0.15), new THREE.MeshStandardMaterial({ color: 0xffffff }));
  rubber.position.set(0, 0.26, MOUND.z);
  group.add(rubber);

  // Garis foul
  const lineMat = new THREE.MeshBasicMaterial({ color: 0xffffff, polygonOffset: true, polygonOffsetFactor: -4, polygonOffsetUnits: -4 });
  for (const sx of [1, -1]) {
    const len = WALL_R + 2;
    const line = flat(new THREE.PlaneGeometry(0.12, len), lineMat, 0.04, false);
    line.rotation.z = sx * Math.PI / 4;
    line.position.set((sx * len) / 2 / Math.SQRT2, 0.04, -len / 2 / Math.SQRT2);
    group.add(line);
  }
  // Kotak pemukul
  const boxLine = new THREE.LineBasicMaterial({ color: 0xffffff });
  for (const sx of [-1, 1]) {
    const pts = [[-0.6, -0.9], [0.6, -0.9], [0.6, 0.9], [-0.6, 0.9], [-0.6, -0.9]].map(([x, z]) => new THREE.Vector3(sx * 1.05 + x, 0.045, z + 0.1));
    group.add(new THREE.Line(new THREE.BufferGeometry().setFromPoints(pts), boxLine));
  }

  // Base dan home plate
  const baseMat = new THREE.MeshStandardMaterial({ color: 0xffffff, roughness: 0.5 });
  for (let i = 1; i <= 3; i++) {
    const b = new THREE.Mesh(new THREE.BoxGeometry(0.42, 0.09, 0.42), baseMat);
    b.position.copy(BASES[i]).setY(0.05);
    b.rotation.y = Math.PI / 4;
    b.castShadow = shadows;
    group.add(b);
  }
  const plateShape = new THREE.Shape([[-0.22, -0.22], [0.22, -0.22], [0.22, 0], [0, 0.22], [-0.22, 0]].map(([x, y]) => new THREE.Vector2(x, y)));
  const plate = new THREE.Mesh(new THREE.ExtrudeGeometry(plateShape, { depth: 0.03, bevelEnabled: false }), baseMat);
  plate.rotation.x = Math.PI / 2;
  plate.position.y = 0.06;
  group.add(plate);

  // Tembok outfield + garis kuning + foul pole
  const thetaC = Math.PI;
  const span = Math.PI / 4 + 0.25;
  const wall = new THREE.Mesh(
    new THREE.CylinderGeometry(WALL_R, WALL_R, 3.6, 96, 1, true, thetaC - span, span * 2),
    new THREE.MeshStandardMaterial({ color: 0x1f5c3a, side: THREE.DoubleSide, roughness: 0.8 }),
  );
  wall.position.y = 1.8;
  wall.receiveShadow = true;
  group.add(wall);
  const cap = new THREE.Mesh(new THREE.CylinderGeometry(WALL_R + 0.05, WALL_R + 0.05, 0.25, 96, 1, true, thetaC - span, span * 2), new THREE.MeshBasicMaterial({ color: 0xffd23f, side: THREE.DoubleSide }));
  cap.position.y = 3.6;
  group.add(cap);
  // tulisan/papan iklan di tembok (panel berwarna)
  const adColors = [0xff8a3d, 0x2f6fd6, 0xffffff, 0xd2394a, 0x2fa35b];
  for (let i = 0; i < 14; i++) {
    const th = thetaC - span + 0.1 + (i / 13) * (span * 2 - 0.2);
    const ad = new THREE.Mesh(new THREE.PlaneGeometry(7, 1.4), new THREE.MeshBasicMaterial({ color: adColors[i % adColors.length], side: THREE.DoubleSide }));
    ad.position.set(Math.sin(th) * (WALL_R - 0.06), 2.2, Math.cos(th) * (WALL_R - 0.06));
    ad.lookAt(0, 2.2, 0);
    group.add(ad);
  }
  for (const sx of [1, -1]) {
    const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.15, 0.15, 16, 8), new THREE.MeshStandardMaterial({ color: 0xffd23f, emissive: 0x332200 }));
    pole.position.set((sx * WALL_R) / Math.SQRT2, 8, -WALL_R / Math.SQRT2);
    group.add(pole);
  }
  // backstop di belakang home
  const backstop = new THREE.Mesh(new THREE.CylinderGeometry(18, 18, 3, 32, 1, true, -0.9, 1.8), new THREE.MeshStandardMaterial({ color: 0x2c3e66, side: THREE.DoubleSide }));
  backstop.position.set(0, 1.5, -6);
  group.add(backstop);

  // Tribun + penonton
  const seats = [];
  group.add(stands({ r0: WALL_R + 3, tiers: 7, theta0: thetaC - span - 0.05, theta1: thetaC + span + 0.05, color: 0x31477a, seatsOut: seats, density: 0.6 }));
  group.add(stands({ cz: -6, r0: 22, tiers: 8, theta0: -1.9, theta1: 1.9, color: 0x3a3f58, seatsOut: seats, density: 0.55 }));
  const crowd = new Crowd(seats);
  group.add(crowd.body, crowd.head);

  // Menara lampu
  const towerMat = new THREE.MeshStandardMaterial({ color: 0x8892a6, metalness: 0.4, roughness: 0.5 });
  const lampMat = new THREE.MeshStandardMaterial({ color: 0xffffff, emissive: 0xfff5cc, emissiveIntensity: 1.5 });
  for (const [x, z] of [[-78, -66], [78, -66], [-46, 24], [46, 24]]) {
    const t = new THREE.Group();
    const pole = new THREE.Mesh(new THREE.CylinderGeometry(0.6, 0.9, 44, 8), towerMat);
    pole.position.y = 22;
    const panel = new THREE.Mesh(new THREE.BoxGeometry(9, 5, 0.8), towerMat);
    panel.position.y = 45;
    for (let i = 0; i < 3; i++) for (let j = 0; j < 2; j++) {
      const lamp = new THREE.Mesh(new THREE.BoxGeometry(2.4, 1.8, 0.3), lampMat);
      lamp.position.set(-3 + i * 3, 44 + j * 2.2, 0.5);
      t.add(lamp);
    }
    t.add(pole, panel);
    t.position.set(x, 0, z);
    t.lookAt(0, 0, -19);
    group.add(t);
  }

  const scoreboard = new Scoreboard();
  group.add(scoreboard.group);

  return {
    group, crowd, scoreboard, sun, clouds,
    update(dt, time) {
      crowd.update(dt, time);
      for (const c of clouds) {
        c.position.applyAxisAngle(THREE.Object3D.DEFAULT_UP, dt * 0.004 * c.userData.speed);
      }
    },
  };
}
