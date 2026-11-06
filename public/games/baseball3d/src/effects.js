// Efek visual: partikel (debu, percikan pukulan, konfeti, kembang api), jejak bola,
// cincin target timing, getaran kamera.
import * as THREE from '../lib/three.module.min.js';
import { rand, pick } from './util.js';

function dotTexture() {
  const c = document.createElement('canvas');
  c.width = c.height = 64;
  const g = c.getContext('2d');
  const grd = g.createRadialGradient(32, 32, 0, 32, 32, 32);
  grd.addColorStop(0, 'rgba(255,255,255,1)');
  grd.addColorStop(0.4, 'rgba(255,255,255,0.8)');
  grd.addColorStop(1, 'rgba(255,255,255,0)');
  g.fillStyle = grd;
  g.fillRect(0, 0, 64, 64);
  return new THREE.CanvasTexture(c);
}

/** Kolam partikel berbasis Points dengan ukuran dan warna per partikel. */
class ParticlePool {
  constructor(scene, max, { additive = false, texture }) {
    this.max = max;
    this.pos = new Float32Array(max * 3);
    this.col = new Float32Array(max * 3);
    this.size = new Float32Array(max);
    this.p = Array.from({ length: max }, () => ({ life: 0 }));
    const geo = new THREE.BufferGeometry();
    geo.setAttribute('position', new THREE.BufferAttribute(this.pos, 3));
    geo.setAttribute('color', new THREE.BufferAttribute(this.col, 3));
    geo.setAttribute('size', new THREE.BufferAttribute(this.size, 1));
    const mat = new THREE.ShaderMaterial({
      uniforms: { map: { value: texture }, scale: { value: 600 } },
      vertexShader: `attribute float size; attribute vec3 color; varying vec3 vC; varying float vA;
        void main(){ vC = color; vA = step(0.001, size); vec4 mv = modelViewMatrix * vec4(position,1.0);
        gl_PointSize = size * 600.0 / -mv.z; gl_Position = projectionMatrix * mv; }`,
      fragmentShader: `uniform sampler2D map; varying vec3 vC; varying float vA;
        void main(){ vec4 t = texture2D(map, gl_PointCoord); if (t.a < 0.05 || vA < 0.5) discard; gl_FragColor = vec4(vC, t.a); }`,
      transparent: true,
      depthWrite: false,
      blending: additive ? THREE.AdditiveBlending : THREE.NormalBlending,
    });
    this.points = new THREE.Points(geo, mat);
    this.points.frustumCulled = false;
    scene.add(this.points);
    this.next = 0;
  }

  emit({ x, y, z, vx, vy, vz, life, size, color, gravity = 9.8, drag = 0.5, shrink = true, spin = 0 }) {
    const i = this.next;
    this.next = (this.next + 1) % this.max;
    Object.assign(this.p[i], { x, y, z, vx, vy, vz, life, max: life, size, gravity, drag, shrink, spin, c: new THREE.Color(color) });
  }

  update(dt) {
    for (let i = 0; i < this.max; i++) {
      const q = this.p[i];
      if (q.life <= 0) {
        this.size[i] = 0;
        continue;
      }
      q.life -= dt;
      q.vy -= q.gravity * dt;
      const k = Math.exp(-q.drag * dt);
      q.vx *= k;
      q.vy *= k;
      q.vz *= k;
      q.x += q.vx * dt;
      q.y += q.vy * dt;
      q.z += q.vz * dt;
      if (q.y < 0.02) {
        q.y = 0.02;
        q.vy *= -0.3;
      }
      const a = Math.max(0, q.life / q.max);
      this.pos[i * 3] = q.x;
      this.pos[i * 3 + 1] = q.y + (q.spin ? Math.sin(q.life * q.spin) * 0.05 : 0);
      this.pos[i * 3 + 2] = q.z;
      this.size[i] = q.shrink ? q.size * (0.3 + 0.7 * a) : q.size;
      this.col[i * 3] = q.c.r * (q.shrink ? a + 0.2 : 1);
      this.col[i * 3 + 1] = q.c.g * (q.shrink ? a + 0.2 : 1);
      this.col[i * 3 + 2] = q.c.b * (q.shrink ? a + 0.2 : 1);
      if (q.life <= 0) this.size[i] = 0;
    }
    const g = this.points.geometry;
    g.attributes.position.needsUpdate = true;
    g.attributes.color.needsUpdate = true;
    g.attributes.size.needsUpdate = true;
  }
}

export class Effects {
  constructor(scene) {
    this.scene = scene;
    const tex = dotTexture();
    this.glow = new ParticlePool(scene, 2500, { additive: true, texture: tex });
    this.soft = new ParticlePool(scene, 2500, { additive: false, texture: tex });
    this.shake = 0;
    this.pending = [];

    // Jejak bola: deretan bola kecil transparan
    this.trail = [];
    const tm = new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.5, depthWrite: false });
    for (let i = 0; i < 18; i++) {
      const m = new THREE.Mesh(new THREE.SphereGeometry(0.09, 6, 4), tm.clone());
      m.visible = false;
      scene.add(m);
      this.trail.push(m);
    }
    this.trailHead = 0;
    this.trailTimer = 0;

    // Cincin zona pukul di depan plate
    this.ring = new THREE.Mesh(new THREE.RingGeometry(0.42, 0.5, 40), new THREE.MeshBasicMaterial({ color: 0xffd23f, transparent: true, opacity: 0.9, side: THREE.DoubleSide, depthTest: false }));
    this.ringTarget = new THREE.Mesh(new THREE.RingGeometry(0.2, 0.26, 40), new THREE.MeshBasicMaterial({ color: 0xffffff, transparent: true, opacity: 0.9, side: THREE.DoubleSide, depthTest: false }));
    for (const r of [this.ring, this.ringTarget]) {
      r.renderOrder = 10;
      r.visible = false;
      scene.add(r);
    }
  }

  dust(pos, n = 14, color = 0xc79a6b) {
    for (let i = 0; i < n; i++) {
      const a = rand(0, Math.PI * 2);
      const s = rand(0.5, 2.2);
      this.soft.emit({ x: pos.x, y: 0.1, z: pos.z, vx: Math.cos(a) * s, vy: rand(0.5, 2), vz: Math.sin(a) * s, life: rand(0.5, 1.1), size: rand(0.25, 0.5), color, gravity: 1, drag: 2 });
    }
  }

  sparks(pos, power = 1) {
    for (let i = 0; i < 40 * power; i++) {
      const v = new THREE.Vector3(rand(-1, 1), rand(-0.5, 1), rand(-1, 1)).normalize().multiplyScalar(rand(4, 12) * power);
      this.glow.emit({ x: pos.x, y: pos.y, z: pos.z, vx: v.x, vy: v.y, vz: v.z, life: rand(0.2, 0.5), size: rand(0.06, 0.16), color: pick([0xffffff, 0xfff1a8, 0xffc04d]), gravity: 4, drag: 3 });
    }
    // gelombang kejut
    for (let i = 0; i < 24; i++) {
      const a = (i / 24) * Math.PI * 2;
      this.glow.emit({ x: pos.x, y: pos.y, z: pos.z, vx: Math.cos(a) * 6, vy: Math.sin(a) * 6, vz: 0, life: 0.25, size: 0.12, color: 0xffffff, gravity: 0, drag: 6 });
    }
  }

  confetti(center, n = 300, radius = 20) {
    const colors = [0xff4d6d, 0xffd23f, 0x4ee07a, 0x4dabff, 0xb57bff, 0xffffff, 0xff8a3d];
    for (let i = 0; i < n; i++) {
      this.soft.emit({
        x: center.x + rand(-radius, radius), y: center.y + rand(0, 12), z: center.z + rand(-radius, radius),
        vx: rand(-2, 2), vy: rand(2, 8), vz: rand(-2, 2), life: rand(2.5, 4.5), size: rand(0.2, 0.4), color: pick(colors), gravity: 3, drag: 1.5, shrink: false, spin: 12,
      });
    }
  }

  firework(pos) {
    const color = pick([0xff4d6d, 0xffd23f, 0x4ee07a, 0x4dabff, 0xb57bff, 0xff8a3d]);
    const color2 = pick([0xffffff, 0xfff1a8]);
    for (let i = 0; i < 160; i++) {
      const v = new THREE.Vector3(rand(-1, 1), rand(-1, 1), rand(-1, 1)).normalize().multiplyScalar(rand(14, 22));
      this.glow.emit({ x: pos.x, y: pos.y, z: pos.z, vx: v.x, vy: v.y, vz: v.z, life: rand(1.2, 2), size: rand(1.2, 2.0), color: i % 4 ? color : color2, gravity: 4, drag: 1.4 });
    }
  }

  /** Roket kembang api: naik lalu meledak. */
  launch(from, height = 55) {
    const r = { x: from.x, y: from.y, z: from.z, vy: rand(38, 46), top: height + rand(-8, 8) };
    this.pending.push(r);
  }

  shakeCam(amount) {
    this.shake = Math.max(this.shake, amount);
  }

  trailAt(pos, dt, on = true) {
    this.trailTimer += dt;
    if (on && this.trailTimer > 0.016) {
      this.trailTimer = 0;
      const m = this.trail[this.trailHead];
      this.trailHead = (this.trailHead + 1) % this.trail.length;
      m.position.copy(pos);
      m.visible = true;
      m.material.opacity = 0.55;
      m.scale.setScalar(1);
    }
  }

  clearTrail() {
    for (const m of this.trail) m.visible = false;
  }

  update(dt, camera) {
    this.glow.update(dt);
    this.soft.update(dt);
    for (const m of this.trail) {
      if (!m.visible) continue;
      m.material.opacity -= dt * 1.6;
      m.scale.multiplyScalar(1 - dt * 2);
      if (m.material.opacity <= 0) m.visible = false;
    }
    for (const r of this.pending) {
      r.y += r.vy * dt;
      r.vy -= 9 * dt;
      this.glow.emit({ x: r.x + rand(-0.2, 0.2), y: r.y, z: r.z, vx: 0, vy: -2, vz: 0, life: 0.4, size: 0.5, color: 0xffd9a0, gravity: 0, drag: 2 });
      if (r.y >= r.top || r.vy <= 3) {
        this.firework(r);
        r.done = true;
      }
    }
    this.pending = this.pending.filter((r) => !r.done);
    if (this.ring.visible || this.ringTarget.visible) {
      this.ring.lookAt(camera.position);
      this.ringTarget.lookAt(camera.position);
    }
    // getaran kamera
    if (this.shake > 0.001) {
      camera.position.x += rand(-1, 1) * this.shake;
      camera.position.y += rand(-1, 1) * this.shake;
      this.shake *= Math.exp(-dt * 8);
    }
  }
}
