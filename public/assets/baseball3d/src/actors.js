// Karakter low-poly bersendi (pinggul, kaki, lutut, badan, lengan, siku, kepala) dengan animasi
// prosedural: diam, siap, lari, kuda-kuda pemukul, ayunan, lemparan pitcher, jongkok catcher,
// melempar, dan bersorak. Model menghadap +z.
import * as THREE from '../lib/three.module.min.js';
import { keyframes, lerp } from './util.js';

const box = (w, h, d, mat, y = 0, z = 0, x = 0) => {
  const m = new THREE.Mesh(new THREE.BoxGeometry(w, h, d), mat);
  m.position.set(x, y, z);
  m.castShadow = true;
  return m;
};

function numberTexture(num, color) {
  const c = document.createElement('canvas');
  c.width = 128;
  c.height = 128;
  const g = c.getContext('2d');
  g.fillStyle = color;
  g.fillRect(0, 0, 128, 128);
  g.fillStyle = '#ffffff';
  g.strokeStyle = 'rgba(0,0,0,0.35)';
  g.lineWidth = 6;
  g.font = 'bold 84px Arial, sans-serif';
  g.textAlign = 'center';
  g.textBaseline = 'middle';
  g.strokeText(String(num), 64, 70);
  g.fillText(String(num), 64, 70);
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  return t;
}

export function makeBat() {
  const g = new THREE.Group();
  const wood = new THREE.MeshStandardMaterial({ color: 0xc98a4b, roughness: 0.45 });
  const barrel = new THREE.Mesh(new THREE.CylinderGeometry(0.035, 0.016, 0.86, 10), wood);
  barrel.position.y = 0.43;
  const knob = new THREE.Mesh(new THREE.CylinderGeometry(0.025, 0.025, 0.02, 8), wood);
  const tape = new THREE.Mesh(new THREE.CylinderGeometry(0.018, 0.018, 0.16, 8), new THREE.MeshStandardMaterial({ color: 0x222222 }));
  tape.position.y = 0.08;
  barrel.castShadow = true;
  g.add(barrel, knob, tape);
  return g;
}

export class Player {
  /**
   * @param {object} o warna: jersey, pants, cap, skin; number; helmet (pemukul/pelari); glove (fielder)
   */
  constructor({ jersey = 0x2f6fd6, pants = 0xf2f2f2, cap = null, skin = 0xe0ac69, number = 7, helmet = false, glove = false, name = '' } = {}) {
    this.name = name;
    const J = new THREE.MeshStandardMaterial({ color: jersey, roughness: 0.7 });
    const P = new THREE.MeshStandardMaterial({ color: pants, roughness: 0.8 });
    const S = new THREE.MeshStandardMaterial({ color: skin, roughness: 0.8 });
    const D = new THREE.MeshStandardMaterial({ color: 0x1a1a1a, roughness: 0.6 });
    const C = new THREE.MeshStandardMaterial({ color: cap ?? jersey, roughness: helmet ? 0.25 : 0.7, metalness: helmet ? 0.2 : 0 });
    const K = new THREE.MeshStandardMaterial({ color: jersey, roughness: 0.8 });
    this.mats = { J, K, C };
    this.number = number;

    this.root = new THREE.Group();
    this.hips = new THREE.Group();
    this.hips.position.y = 0.95;
    this.root.add(this.hips);
    this.hips.add(box(0.36, 0.2, 0.22, P, 0.02));

    const leg = (side) => {
      const hip = new THREE.Group();
      hip.position.x = side * 0.1;
      hip.add(box(0.15, 0.46, 0.17, P, -0.23));
      const knee = new THREE.Group();
      knee.position.y = -0.46;
      knee.add(box(0.13, 0.44, 0.15, K, -0.22));
      knee.add(box(0.14, 0.08, 0.26, D, -0.46, 0.05));
      hip.add(knee);
      this.hips.add(hip);
      return { hip, knee };
    };
    this.legL = leg(1);
    this.legR = leg(-1);

    this.torso = new THREE.Group();
    this.torso.position.y = 0.1;
    this.hips.add(this.torso);
    const chest = box(0.44, 0.52, 0.25, J, 0.27);
    this.torso.add(chest);
    // nomor punggung
    const back = new THREE.Mesh(new THREE.PlaneGeometry(0.3, 0.3), new THREE.MeshStandardMaterial({ map: numberTexture(number, `#${new THREE.Color(jersey).getHexString()}`) }));
    this.back = back;
    back.position.set(0, 0.3, -0.127);
    back.rotation.y = Math.PI;
    this.torso.add(back);
    this.torso.add(box(0.45, 0.06, 0.26, D, 0.02)); // ikat pinggang

    const arm = (side) => {
      const sh = new THREE.Group();
      sh.position.set(side * 0.28, 0.48, 0);
      sh.add(box(0.13, 0.32, 0.13, J, -0.15));
      const elbow = new THREE.Group();
      elbow.position.y = -0.31;
      elbow.add(box(0.1, 0.28, 0.1, S, -0.14));
      const hand = new THREE.Group();
      hand.position.y = -0.31;
      const h = new THREE.Mesh(new THREE.SphereGeometry(0.06, 8, 6), S);
      h.castShadow = true;
      hand.add(h);
      elbow.add(hand);
      sh.add(elbow);
      this.torso.add(sh);
      return { sh, elbow, hand };
    };
    this.armL = arm(1);
    this.armR = arm(-1);
    if (glove) {
      const gl = box(0.17, 0.2, 0.09, new THREE.MeshStandardMaterial({ color: 0x6b3d1f, roughness: 0.7 }), -0.03, 0.02);
      this.armL.hand.add(gl);
      this.glove = gl;
    }

    this.neck = new THREE.Group();
    this.neck.position.y = 0.56;
    this.torso.add(this.neck);
    const head = new THREE.Mesh(new THREE.SphereGeometry(0.15, 14, 10), S);
    head.position.y = 0.14;
    head.castShadow = true;
    this.neck.add(head);
    // mata
    for (const sx of [-0.05, 0.05]) {
      const eye = new THREE.Mesh(new THREE.SphereGeometry(0.018, 6, 4), D);
      eye.position.set(sx, 0.16, 0.135);
      this.neck.add(eye);
    }
    if (helmet) {
      const hel = new THREE.Mesh(new THREE.SphereGeometry(0.175, 14, 8, 0, Math.PI * 2, 0, Math.PI / 1.8), C);
      hel.position.y = 0.16;
      hel.castShadow = true;
      const flap = box(0.06, 0.12, 0.12, C, 0.08, 0, 0.16);
      const brim = box(0.24, 0.02, 0.12, C, 0.2, 0.17);
      this.neck.add(hel, flap, brim);
    } else {
      const hat = new THREE.Mesh(new THREE.SphereGeometry(0.16, 14, 6, 0, Math.PI * 2, 0, Math.PI / 2), C);
      hat.position.y = 0.18;
      const brim = box(0.22, 0.02, 0.16, C, 0.19, 0.17);
      this.neck.add(hat, brim);
    }

    this.grip = new THREE.Group();
    this.torso.add(this.grip);
    this.state = 'idle';
    this.t = 0;
    this.phase = Math.random() * 6;
    this.speed = 0;
  }

  /** Ganti warna seragam (dipakai saat tim jaga bertukar). */
  setKit({ jersey, cap, number = this.number }) {
    this.mats.J.color.setHex(jersey);
    this.mats.K.color.setHex(jersey);
    if (cap !== undefined) this.mats.C.color.setHex(cap);
    this.back.material.map?.dispose();
    this.back.material.map = numberTexture(number, `#${new THREE.Color(jersey).getHexString()}`);
    this.back.material.needsUpdate = true;
  }

  /** Label nama di atas kepala (null = hapus). */
  setTag(text, color = '#ffffff') {
    if (this.tag) {
      this.root.remove(this.tag);
      this.tag.material.map.dispose();
      this.tag.material.dispose();
      this.tag = null;
    }
    if (!text) return;
    const c = document.createElement('canvas');
    c.width = 512;
    c.height = 128;
    const g = c.getContext('2d');
    g.font = 'bold 64px Arial, sans-serif';
    const w = Math.min(500, g.measureText(text).width + 60);
    g.fillStyle = 'rgba(10,18,44,0.82)';
    const x = (512 - w) / 2;
    g.beginPath();
    g.roundRect(x, 14, w, 100, 50);
    g.fill();
    g.fillStyle = color;
    g.textAlign = 'center';
    g.textBaseline = 'middle';
    g.fillText(text.length > 14 ? `${text.slice(0, 13)}…` : text, 256, 66);
    const t = new THREE.CanvasTexture(c);
    t.colorSpace = THREE.SRGBColorSpace;
    const sp = new THREE.Sprite(new THREE.SpriteMaterial({ map: t, depthTest: false, transparent: true }));
    sp.scale.set(2.2, 0.55, 1);
    sp.position.y = 2.45;
    sp.renderOrder = 20;
    this.root.add(sp);
    this.tag = sp;
  }

  set(state) {
    if (this.state !== state) {
      this.state = state;
      this.t = 0;
    }
  }

  holdBat(bat) {
    this.bat = bat;
    this.grip.add(bat);
    bat.position.set(0, 0, 0);
    bat.rotation.set(0, 0, 0);
  }

  /** Posisi dunia tangan kanan (titik lepas bola). */
  handWorld(target = new THREE.Vector3()) {
    return this.armR.hand.getWorldPosition(target);
  }

  gloveWorld(target = new THREE.Vector3()) {
    return this.armL.hand.getWorldPosition(target);
  }

  #reset() {
    this.hips.position.y = 0.95;
    this.hips.rotation.set(0, 0, 0);
    this.torso.rotation.set(0, 0, 0);
    this.neck.rotation.set(0, 0, 0);
    for (const l of [this.legL, this.legR]) {
      l.hip.rotation.set(0, 0, 0);
      l.knee.rotation.set(0, 0, 0);
    }
    for (const a of [this.armL, this.armR]) {
      a.sh.rotation.set(0, 0, 0);
      a.elbow.rotation.set(0, 0, 0);
    }
  }

  update(dt) {
    this.t += dt;
    const t = this.t;
    this.#reset();
    const { legL, legR, armL, armR, torso, hips, neck } = this;
    switch (this.state) {
      case 'idle': {
        const b = Math.sin(t * 2 + this.phase) * 0.03;
        torso.rotation.x = 0.03 + b;
        armL.sh.rotation.z = 0.12;
        armR.sh.rotation.z = -0.12;
        armL.elbow.rotation.x = -0.2;
        armR.elbow.rotation.x = -0.2;
        break;
      }
      case 'ready': { // posisi siap fielder
        hips.position.y = 0.78;
        legL.hip.rotation.set(-0.6, 0, 0.18);
        legR.hip.rotation.set(-0.6, 0, -0.18);
        legL.knee.rotation.x = 0.9;
        legR.knee.rotation.x = 0.9;
        torso.rotation.x = 0.45 + Math.sin(t * 3 + this.phase) * 0.03;
        neck.rotation.x = -0.4;
        armL.sh.rotation.set(-0.9, 0, 0.3);
        armR.sh.rotation.set(-0.7, 0, -0.3);
        armL.elbow.rotation.x = -0.6;
        armR.elbow.rotation.x = -0.6;
        break;
      }
      case 'run': {
        this.phase += dt * Math.max(6, this.speed * 1.4);
        const p = this.phase;
        const s = Math.sin(p);
        hips.position.y = 0.95 + Math.abs(Math.cos(p)) * 0.08;
        legL.hip.rotation.x = s * 0.9;
        legR.hip.rotation.x = -s * 0.9;
        legL.knee.rotation.x = 0.3 + Math.max(0, Math.sin(p + 1.6)) * 1.2;
        legR.knee.rotation.x = 0.3 + Math.max(0, Math.sin(p + 1.6 + Math.PI)) * 1.2;
        torso.rotation.x = 0.3;
        neck.rotation.x = -0.25;
        armL.sh.rotation.x = -s * 0.9;
        armR.sh.rotation.x = s * 0.9;
        armL.elbow.rotation.x = -1.3;
        armR.elbow.rotation.x = -1.3;
        break;
      }
      case 'stance': { // kuda-kuda pemukul kidal-kanan, badan menghadap plate
        const w = Math.sin(t * 2.4) * 0.05;
        hips.position.y = 0.86;
        legL.hip.rotation.set(-0.35, 0, 0.32);
        legR.hip.rotation.set(-0.3, 0, -0.3);
        legL.knee.rotation.x = 0.55;
        legR.knee.rotation.x = 0.55;
        torso.rotation.set(0.25, -0.55 + w, 0);
        neck.rotation.y = 1.05 - w; // melihat ke arah pitcher
        armL.sh.rotation.set(-1.1, 0, -0.55);
        armR.sh.rotation.set(-1.4, 0, 0.2);
        armL.elbow.rotation.x = -1.1;
        armR.elbow.rotation.x = -0.9;
        this.grip.position.set(-0.1, 0.55, 0.28);
        this.grip.rotation.set(-0.5 + w, 0, 0.7);
        break;
      }
      case 'swing': {
        const T = Math.min(t, 0.6);
        hips.position.y = 0.86;
        const step = keyframes([[0, 0], [0.08, -0.5], [0.16, -0.2], [0.6, -0.15]], T);
        legL.hip.rotation.set(-0.35 + step, 0, 0.32);
        legR.hip.rotation.set(-0.3, keyframes([[0.1, 0], [0.4, 0.6]], T), -0.3);
        legL.knee.rotation.x = 0.55;
        legR.knee.rotation.x = keyframes([[0.1, 0.55], [0.4, 0.9]], T);
        const yaw = keyframes([[0, -0.6], [0.1, -0.75], [0.2, 0.1], [0.32, 1.5], [0.6, 2.1]], T);
        torso.rotation.set(0.25, yaw, 0);
        hips.rotation.y = yaw * 0.35;
        neck.rotation.y = 1.05 - yaw * 0.85;
        armL.sh.rotation.set(keyframes([[0, -1.1], [0.2, -1.5], [0.6, -1.2]], T), 0, keyframes([[0, -0.55], [0.2, -0.2], [0.6, -0.9]], T));
        armR.sh.rotation.set(keyframes([[0, -1.4], [0.2, -1.5], [0.6, -1.1]], T), 0, keyframes([[0, 0.2], [0.2, 0.3], [0.6, 0.9]], T));
        armL.elbow.rotation.x = keyframes([[0, -1.1], [0.2, -0.2], [0.6, -1.2]], T);
        armR.elbow.rotation.x = keyframes([[0, -0.9], [0.2, -0.3], [0.6, -1.4]], T);
        this.grip.position.set(keyframes([[0, -0.1], [0.2, 0], [0.6, 0.12]], T), keyframes([[0, 0.55], [0.2, 0.32], [0.6, 0.55]], T), 0.3);
        this.grip.rotation.set(keyframes([[0, -0.5], [0.12, 0.6], [0.2, 1.57], [0.35, 2.1], [0.6, 2.5]], T), 0, keyframes([[0, 0.7], [0.2, 0], [0.6, -0.8]], T));
        break;
      }
      case 'pitch': {
        const T = Math.min(t, 1.35);
        hips.position.y = keyframes([[0, 0.95], [0.4, 0.98], [0.9, 0.82], [1.35, 0.85]], T);
        legL.hip.rotation.x = keyframes([[0, 0], [0.4, -1.5], [0.7, -0.9], [0.95, -0.5], [1.35, -0.3]], T);
        legL.knee.rotation.x = keyframes([[0, 0], [0.4, 1.7], [0.7, 0.6], [0.95, 0.3]], T);
        legR.hip.rotation.x = keyframes([[0.8, 0], [1.0, 0.4], [1.35, 1.0]], T);
        legR.knee.rotation.x = keyframes([[0.8, 0.2], [1.1, 1.2], [1.35, 0.9]], T);
        torso.rotation.y = keyframes([[0, 0], [0.4, -0.9], [0.75, -0.7], [0.95, 0.35], [1.35, 0.5]], T);
        torso.rotation.x = keyframes([[0, 0.05], [0.5, -0.1], [0.95, 0.55], [1.35, 0.75]], T);
        armR.sh.rotation.x = keyframes([[0, -0.9], [0.4, -0.6], [0.75, 1.3], [0.95, -2.6], [1.35, -0.4]], T);
        armR.sh.rotation.z = keyframes([[0, 0], [0.75, -1.0], [0.95, -0.4], [1.35, 0.4]], T);
        armR.elbow.rotation.x = keyframes([[0, -1.5], [0.4, -1.3], [0.75, -1.6], [0.95, -0.1], [1.35, -0.4]], T);
        armL.sh.rotation.x = keyframes([[0, -0.9], [0.4, -0.7], [0.75, -1.6], [1.0, -0.4], [1.35, 0.3]], T);
        armL.sh.rotation.z = keyframes([[0, 0], [0.75, 0.6], [1.35, 0.3]], T);
        armL.elbow.rotation.x = keyframes([[0, -1.5], [0.75, -0.4], [1.35, -1.2]], T);
        break;
      }
      case 'throw': {
        const T = Math.min(t, 0.6);
        torso.rotation.y = keyframes([[0, -0.6], [0.25, 0.4], [0.6, 0.5]], T);
        torso.rotation.x = keyframes([[0, 0], [0.25, 0.4], [0.6, 0.3]], T);
        armR.sh.rotation.x = keyframes([[0, 1.2], [0.22, -2.4], [0.6, -0.5]], T);
        armR.sh.rotation.z = -0.4;
        armR.elbow.rotation.x = keyframes([[0, -1.5], [0.22, -0.1]], T);
        armL.sh.rotation.x = keyframes([[0, -1.4], [0.3, -0.2]], T);
        legR.hip.rotation.x = keyframes([[0.2, 0], [0.6, 0.6]], T);
        break;
      }
      case 'catch': { // menangkap di depan dada
        armL.sh.rotation.set(-1.5, 0, 0.2);
        armL.elbow.rotation.x = -0.5;
        armR.sh.rotation.set(-1.3, 0, -0.2);
        armR.elbow.rotation.x = -0.7;
        torso.rotation.x = 0.15;
        break;
      }
      case 'crouch': { // catcher
        hips.position.y = 0.5;
        legL.hip.rotation.set(-1.45, 0, 0.35);
        legR.hip.rotation.set(-1.45, 0, -0.35);
        legL.knee.rotation.x = 2.3;
        legR.knee.rotation.x = 2.3;
        torso.rotation.x = 0.3;
        neck.rotation.x = -0.3;
        armL.sh.rotation.set(-1.3, 0, 0.1);
        armL.elbow.rotation.x = -0.4;
        armR.sh.rotation.set(-0.3, 0, -0.2);
        armR.elbow.rotation.x = -1.2;
        break;
      }
      case 'cheer': {
        const j = Math.abs(Math.sin(t * 7 + this.phase));
        hips.position.y = 0.95 + j * 0.25;
        armL.sh.rotation.set(-2.9 + Math.sin(t * 9) * 0.2, 0, 0.3);
        armR.sh.rotation.set(-2.9 - Math.sin(t * 9) * 0.2, 0, -0.3);
        legL.knee.rotation.x = j * 0.6;
        legR.knee.rotation.x = j * 0.6;
        break;
      }
      case 'sad': {
        torso.rotation.x = 0.35;
        neck.rotation.x = 0.5;
        armL.sh.rotation.z = 0.05;
        armR.sh.rotation.z = -0.05;
        break;
      }
      default:
        break;
    }
  }
}

/** Gerakkan pemain ke target dengan kecepatan tetap. Mengembalikan true saat sampai. */
export function stepToward(player, target, speed, dt) {
  const p = player.root.position;
  const dx = target.x - p.x;
  const dz = target.z - p.z;
  const d = Math.hypot(dx, dz);
  if (d < 0.05) {
    p.x = target.x;
    p.z = target.z;
    return true;
  }
  const step = Math.min(d, speed * dt);
  p.x += (dx / d) * step;
  p.z += (dz / d) * step;
  const yaw = Math.atan2(dx, dz);
  player.root.rotation.y = lerpAngle(player.root.rotation.y, yaw, Math.min(1, dt * 12));
  player.speed = speed;
  return false;
}

export function lerpAngle(a, b, t) {
  let d = ((b - a + Math.PI) % (Math.PI * 2)) - Math.PI;
  if (d < -Math.PI) d += Math.PI * 2;
  return a + d * t;
}

export function faceTo(player, target) {
  const p = player.root.position;
  player.root.rotation.y = Math.atan2(target.x - p.x, target.z - p.z);
}

export { lerp };
