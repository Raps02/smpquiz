// Inti game Baseball Quiz 3D: render loop, kamera, alur inning, soal, lemparan, pukulan,
// pelari, fielder, efek, dan hasil akhir.
import * as THREE from '../lib/three.module.min.js';
import { buildStadium, BASES, MOUND, WALL_R } from './stadium.js';
import { Player, makeBat, stepToward, faceTo } from './actors.js';
import { Effects } from './effects.js';
import { Sound } from './audio.js';
import { UI } from './ui.js';
import { isianMatches } from './questions.js';
import { Clockwork, clamp, rand, shuffle, pick, lerp } from './util.js';

const TIMEOUT = Symbol('timeout');
const G = 16; // gravitasi "kartun" supaya bola tidak terlalu lama di udara
const BAT_SPOT = new THREE.Vector3(-0.95, 0, 0.15);
const CONTACT = new THREE.Vector3(0.1, 0.95, -0.7);
const MITT = new THREE.Vector3(0, 0.75, 1.15);
const DUGOUT = new THREE.Vector3(-13, 0, 7);
const HOME_TEAM = { jersey: 0x2f6fd6, pants: 0xf4f4f4, cap: 0x1d3f8f, helmet: true };
const AWAY_TEAM = { jersey: 0xd2394a, pants: 0xf4f4f4, cap: 0x8f1d2b, glove: true };
const FIELD_SPOTS = {
  '1B': new THREE.Vector3(21, 0, -24), '2B': new THREE.Vector3(8, 0, -34), SS: new THREE.Vector3(-8, 0, -34),
  '3B': new THREE.Vector3(-21, 0, -24), LF: new THREE.Vector3(-30, 0, -58), CF: new THREE.Vector3(0, 0, -68), RF: new THREE.Vector3(30, 0, -58),
};
const HIT_LABEL = { 1: 'SINGLE!', 2: 'DOUBLE!', 3: 'TRIPLE!', 4: 'HOME RUN!!' };
const OPPONENT = {
  mudah: [[0, 0.62], [1, 0.28], [2, 0.08], [3, 0.02]],
  normal: [[0, 0.45], [1, 0.3], [2, 0.17], [3, 0.08]],
  sulit: [[0, 0.3], [1, 0.32], [2, 0.24], [3, 0.14]],
};

function seamTexture() {
  const c = document.createElement('canvas');
  c.width = 256;
  c.height = 128;
  const g = c.getContext('2d');
  g.fillStyle = '#fbfbf5';
  g.fillRect(0, 0, 256, 128);
  g.strokeStyle = '#d0202a';
  g.lineWidth = 4;
  for (const off of [0, 128]) {
    g.beginPath();
    for (let x = 0; x <= 128; x += 4) {
      const y = 64 + Math.sin((x / 128) * Math.PI * 2) * 34;
      if (x === 0) g.moveTo(off + x, y);
      else g.lineTo(off + x, y);
    }
    g.stroke();
  }
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  return t;
}

export class BaseballGame {
  constructor(root, config) {
    this.root = root;
    this.cfg = {
      innings: 3, battersPerInning: 5, questionTime: 20, opponent: 'normal', pitchSpeed: 1, maxQuestions: 0,
      title: 'Baseball Quiz 3D', quality: 'auto', ...config,
    };
    this.alive = true;
    this.paused = false;
    this.started = false;
    this.timeScale = 1;
    this.clock = new Clockwork();
    this.sound = new Sound();

    // ---------- renderer ----------
    const canvas = document.createElement('canvas');
    canvas.className = 'bb3d-canvas';
    root.prepend(canvas);
    this.canvas = canvas;
    const low = this.cfg.quality === 'low';
    this.renderer = new THREE.WebGLRenderer({ canvas, antialias: !low, powerPreference: 'high-performance' });
    this.renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, low ? 1 : 1.75));
    this.renderer.shadowMap.enabled = !low;
    this.renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    this.renderer.toneMapping = THREE.ACESFilmicToneMapping;
    this.renderer.toneMappingExposure = 1.05;
    this.renderer.outputColorSpace = THREE.SRGBColorSpace;

    this.scene = new THREE.Scene();
    this.camera = new THREE.PerspectiveCamera(50, 16 / 9, 0.1, 1500);
    this.cam = { pos: new THREE.Vector3(90, 45, 40), look: new THREE.Vector3(0, 0, -30), tPos: new THREE.Vector3(90, 45, 40), tLook: new THREE.Vector3(0, 0, -30), k: 2, mode: 'intro', orbit: 0 };

    this.stadium = buildStadium(this.scene, { shadows: !low });
    this.fx = new Effects(this.scene);

    // ---------- bola ----------
    this.ball = new THREE.Mesh(new THREE.SphereGeometry(0.12, 16, 12), new THREE.MeshStandardMaterial({ map: seamTexture(), roughness: 0.5 }));
    this.ball.castShadow = true;
    this.ball.visible = false;
    this.scene.add(this.ball);
    this.ballShadow = new THREE.Mesh(new THREE.CircleGeometry(0.22, 16), new THREE.MeshBasicMaterial({ color: 0x000000, transparent: true, opacity: 0.3, depthWrite: false }));
    this.ballShadow.rotation.x = -Math.PI / 2;
    this.ballShadow.visible = false;
    this.scene.add(this.ballShadow);
    this.ballMotion = null;

    // ---------- pemain ----------
    this.actors = [];
    this.battingKit = HOME_TEAM;
    this.fieldingKit = AWAY_TEAM;
    this.teamNames = { home: 'KAMU', away: 'LAWAN' };
    this.pitcher = this._add(new Player({ ...AWAY_TEAM, number: 21, name: 'P' }), MOUND, 0);
    this.catcher = this._add(new Player({ ...AWAY_TEAM, number: 8, name: 'C' }), new THREE.Vector3(0, 0, 1.4), Math.PI);
    this.catcher.set('crouch');
    this.umpire = this._add(new Player({ jersey: 0x1d2b4f, pants: 0x6b7280, cap: 0x111111, number: '', name: 'U' }), new THREE.Vector3(1.05, 0, 2.4), Math.PI);
    this.umpire.set('ready');
    this.fielders = Object.entries(FIELD_SPOTS).map(([pos, at], i) => {
      const f = this._add(new Player({ ...AWAY_TEAM, number: [3, 4, 6, 5, 7, 9, 11][i], name: pos }), at, 0);
      f.home = at.clone();
      f.target = null;
      faceTo(f, BASES[0]);
      f.set('ready');
      return f;
    });
    this.pitcher.home = MOUND.clone();
    this.batter = null;
    this.bases = [null, null, null, null]; // indeks 1..3 = pelari di base
    this.movers = []; // pelari yang sedang berlari
    this.looseBats = [];

    // ---------- UI ----------
    this.ui = new UI(root, {
      title: this.cfg.title,
      onStart: () => this.start(),
      onPause: () => this.togglePause(),
      onMute: () => this.toggleMute(),
      onFullscreen: () => this.fullscreen(),
      onSwing: () => this.swingInput(),
      onRestart: () => this.restart(),
    });
    this.ui.showStart(true);

    this._bindInput();
    this._resize();
    this.ro = new ResizeObserver(() => this._resize());
    this.ro.observe(root);
    this.last = performance.now();
    this.time = 0;
    this.fpsSamples = [];
    this.frame = this.frame.bind(this);
    this.raf = requestAnimationFrame(this.frame);
    this._resetMatch();
  }

  _add(player, at, yaw) {
    player.root.position.copy(at);
    player.root.rotation.y = yaw;
    this.scene.add(player.root);
    this.actors.push(player);
    return player;
  }

  _remove(player) {
    this.scene.remove(player.root);
    this.actors = this.actors.filter((a) => a !== player);
  }

  /** Ganti seragam tim jaga (pitcher, catcher, fielder). */
  setFieldingKit(kit) {
    this.fieldingKit = kit;
    for (const p of [this.pitcher, this.catcher, ...this.fielders]) p.setKit(kit);
  }

  setQuestions(questions) {
    this.questions = questions;
    this.queue = [];
  }

  // ===================== kontrol =====================

  _bindInput() {
    this.onKey = (e) => {
      if (!this.alive || !this.started) return;
      const t = e.target;
      const typing = t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable);
      const inside = this.root.contains(t) || t === document.body || t === document.documentElement;
      if (!inside) return;
      if (typing && !this.root.contains(t)) return;
      if (e.code === 'Space' && !typing) {
        e.preventDefault();
        this.swingInput();
        return;
      }
      if (typing) return;
      const k = e.key.toLowerCase();
      if (k === 'p' || k === 'escape') return this.togglePause();
      if (k === 'm') return this.toggleMute();
      if (k === 'f') return this.fullscreen();
      if (!this.paused && this.ui.keyAnswer(e.key)) e.preventDefault();
    };
    window.addEventListener('keydown', this.onKey);
    this.canvas.addEventListener('pointerdown', () => this.swingInput());
    this.onVis = () => { if (document.hidden && this.started && !this.paused && !this.finished) this.togglePause(); };
    document.addEventListener('visibilitychange', this.onVis);
  }

  togglePause() {
    if (!this.started || this.finished) return;
    this.paused = !this.paused;
    this.ui.setPaused(this.paused);
    if (this.sound.ctx) this.paused ? this.sound.ctx.suspend() : this.sound.ctx.resume();
  }

  toggleMute() {
    this.sound.setMuted(!this.sound.muted);
    this.ui.setMuted(this.sound.muted);
  }

  fullscreen() {
    if (document.fullscreenElement) document.exitFullscreen?.();
    else this.root.requestFullscreen?.().catch(() => {});
  }

  swingInput() {
    if (this.swingWindow && !this.paused) this.swingWindow.press(this.clock.time);
  }

  _resize() {
    const w = this.root.clientWidth || 960;
    const h = this.root.clientHeight || 540;
    this.renderer.setSize(w, h, false);
    this.camera.aspect = w / h;
    this.camera.fov = w / h < 0.8 ? 80 : w / h < 1.4 ? 62 : 50;
    this.camera.updateProjectionMatrix();
  }

  // ===================== loop =====================

  frame(now) {
    if (!this.alive) return;
    this.raf = requestAnimationFrame(this.frame);
    const real = Math.min(this.cfg.maxDt ?? 0.05, (now - this.last) / 1000);
    this.last = now;
    this._adaptQuality(real);
    if (!this.paused) {
      const dt = real * this.timeScale;
      this.time += dt;
      this.clock.tick(dt);
      this._updateWorld(dt);
    }
    this._updateCamera(this.paused ? 0 : real);
    this.fx.update(this.paused ? 0 : real * this.timeScale, this.camera);
    this.renderer.render(this.scene, this.camera);
  }

  _adaptQuality(real) {
    if (this.cfg.quality !== 'auto' || this.lowered) return;
    this.fpsSamples.push(real);
    if (this.fpsSamples.length < 180) return;
    const avg = this.fpsSamples.reduce((a, b) => a + b, 0) / this.fpsSamples.length;
    this.fpsSamples = [];
    if (avg > 1 / 38) {
      // Laptop lambat: matikan bayangan dan turunkan resolusi.
      this.lowered = true;
      this.renderer.shadowMap.enabled = false;
      this.renderer.setPixelRatio(1);
      this.scene.traverse((o) => { if (o.material) o.material.needsUpdate = true; });
      this._resize();
    }
  }

  _updateWorld(dt) {
    for (const a of this.actors) a.update(dt);
    this.stadium.update(dt, this.time);
    this._updateBall(dt);
    this._updateMovers(dt);
    this._updateFielders(dt);
    for (const b of this.looseBats) {
      b.v.y -= G * dt;
      b.obj.position.addScaledVector(b.v, dt);
      b.obj.rotation.x += b.w.x * dt;
      b.obj.rotation.z += b.w.z * dt;
      if (b.obj.position.y < 0.04) {
        b.obj.position.y = 0.04;
        b.v.multiplyScalar(0.4);
        b.v.y = Math.abs(b.v.y) * 0.3;
        b.w.multiplyScalar(0.5);
      }
    }
    // pertanyaan: hitung mundur
    if (this.asking) {
      this.asking.elapsed += dt;
      const left = 1 - this.asking.elapsed / this.cfg.questionTime;
      this.ui.timer(left);
      const sec = Math.ceil(this.cfg.questionTime - this.asking.elapsed);
      if (sec <= 5 && sec !== this.asking.lastTick && sec > 0) {
        this.asking.lastTick = sec;
        this.sound.tick();
      }
      if (left <= 0) this.ui.choose(TIMEOUT);
    }
    if (this.swingWindow) this.swingWindow.tick(this.clock.time);
  }

  _updateCamera(dt) {
    const c = this.cam;
    if (c.mode === 'intro' || c.mode === 'orbit') {
      c.orbit += dt * (c.mode === 'intro' ? 0.12 : 0.08);
      const r = c.mode === 'intro' ? 95 : 70;
      c.tPos.set(Math.sin(c.orbit) * r, c.mode === 'intro' ? 42 : 30, -25 + Math.cos(c.orbit) * r);
      c.tLook.set(0, 0, -28);
    } else if (c.mode === 'wide') {
      const s = Math.sin(this.time * 0.25) * 0.6;
      c.tPos.set(7.5 + s, 3.1, 6.5);
      c.tLook.set(-2.5, 1.3, -9);
    } else if (c.mode === 'batter') {
      c.tPos.set(-0.2, 4.2, 8.2);
      c.tLook.set(-0.2, 1.0, -14);
    } else if (c.mode === 'follow' && this.ball.visible) {
      const b = this.ball.position;
      const d = Math.hypot(b.x, b.z);
      const back = new THREE.Vector3(b.x, 0, b.z).normalize();
      if (!Number.isFinite(back.x)) back.set(0, 0, -1);
      // kamera di belakang home, naik dan maju mengikuti jauhnya bola
      c.tPos.set(back.x * d * 0.45 - back.z * 6, 6 + Math.min(30, d * 0.3), back.z * d * 0.45 + 14 + back.x * 6);
      c.tLook.copy(b);
    } else if (c.mode === 'bases') {
      c.tPos.set(14, 26, 14);
      c.tLook.set(0, 0, -19);
    } else if (c.mode === 'homerun') {
      c.tPos.set(-12, 5, 12);
      c.tLook.set(0, 1.4, -10);
    }
    const k = 1 - Math.exp(-dt * c.k);
    c.pos.lerp(c.tPos, k);
    c.look.lerp(c.tLook, k);
    this.camera.position.copy(c.pos);
    this.camera.lookAt(c.look);
  }

  setCam(mode, k = 3, snap = false) {
    this.cam.mode = mode;
    this.cam.k = k;
    if (snap) {
      this._updateCamera(10);
      this.cam.pos.copy(this.cam.tPos);
      this.cam.look.copy(this.cam.tLook);
    }
  }

  // ===================== bola =====================

  _updateBall(dt) {
    const m = this.ballMotion;
    if (!m) return;
    m.t += dt;
    const b = this.ball.position;
    if (m.kind === 'path') {
      const s = clamp(m.t / m.dur, 0, 1);
      b.lerpVectors(m.from, m.to, s);
      b.y += Math.sin(s * Math.PI) * m.arc;
      this.ball.rotation.x += dt * 30;
      this.fx.trailAt(b, dt, m.trail);
      if (s >= 1) {
        this.ballMotion = null;
        m.done?.();
      }
    } else if (m.kind === 'fly') {
      const t = Math.min(m.t, m.T);
      b.set(m.p0.x + m.vx * t, m.p0.y + m.vy * t - 0.5 * G * t * t, m.p0.z + m.vz * t);
      this.ball.rotation.x += dt * 25;
      this.fx.trailAt(b, dt, true);
      if (m.t >= m.T) {
        this.ballMotion = null;
        m.done?.();
      }
    } else if (m.kind === 'roll') {
      m.v.multiplyScalar(Math.exp(-dt * 1.4));
      b.addScaledVector(m.v, dt);
      b.y = 0.12 + Math.abs(Math.sin(m.t * 9)) * 0.25 * Math.exp(-m.t * 2.5);
      this.ball.rotation.x += dt * m.v.length() * 6;
      if (m.v.length() < 0.4) this.ballMotion = null;
    }
    this.ballShadow.visible = this.ball.visible;
    this.ballShadow.position.set(b.x, 0.05, b.z);
    const sh = clamp(1 - b.y / 30, 0.2, 1);
    this.ballShadow.scale.setScalar(sh);
    this.ballShadow.material.opacity = 0.35 * sh;
  }

  _ballPath(from, to, dur, arc = 0, trail = true) {
    return new Promise((resolve) => {
      this.ball.visible = true;
      this.ball.position.copy(from);
      this.ballMotion = { kind: 'path', from: from.clone(), to: to.clone(), dur, arc, t: 0, trail, done: resolve };
    });
  }

  // ===================== pemain bergerak =====================

  /** Pelari mengikuti rute base. */
  _run(player, path, speed, onBase) {
    return new Promise((resolve) => {
      player.set('run');
      this.movers.push({ player, path: [...path], speed, onBase, resolve });
    });
  }

  _updateMovers(dt) {
    for (const m of this.movers) {
      const target = m.path[0];
      if (!target) continue;
      if (stepToward(m.player, target.pos, m.speed, dt)) {
        m.path.shift();
        if (target.base !== undefined) m.onBase?.(target.base);
        if (target.base !== undefined && target.base > 0) this.fx.dust(target.pos, 6);
        if (!m.path.length) {
          m.done = true;
          m.resolve();
        }
      }
    }
    this.movers = this.movers.filter((m) => !m.done);
  }

  _updateFielders(dt) {
    for (const f of [...this.fielders, this.pitcher]) {
      if (!f.target) continue;
      if (stepToward(f, f.target, f.runSpeed ?? 7, dt)) {
        f.target = null;
        f.set(f.after ?? 'ready');
        if (f.after !== 'sad') faceTo(f, f.lookAt ?? BASES[0]);
        f.after = null;
        f.lookAt = null;
      } else {
        f.set('run');
      }
    }
  }

  _fieldersHome() {
    for (const f of this.fielders) {
      if (f.root.position.distanceTo(f.home) > 0.3) {
        f.target = f.home;
        f.runSpeed = 9;
      }
    }
  }

  // ===================== alur pertandingan =====================

  _resetMatch() {
    this.runs = 0;
    this.awayRuns = 0;
    this.inning = 1;
    this.outs = 0;
    this.strikes = 0;
    this.hits = 0;
    this.homeRuns = 0;
    this.correct = 0;
    this.answered = 0;
    this.log = [];
    this.finished = false;
    this.queue = [];
    this._syncScore('SELAMAT DATANG!');
  }

  _syncScore(message) {
    const s = {
      home: this.runs, away: this.awayRuns, inning: Math.min(this.inning, this.cfg.innings), outs: this.outs, strikes: this.strikes,
      bases: this.bases.map(Boolean), progress: `Soal ${this.answered}`,
    };
    this.ui.score(s);
    this.stadium.scoreboard.draw({ title: 'BASEBALL QUIZ', ...s, homeName: this.teamNames.home, awayName: this.teamNames.away, message: message ?? this.boardMsg ?? '' });
    if (message) this.boardMsg = message;
  }

  start() {
    if (!this.questions?.length) return;
    this.sound.unlock();
    this.ui.showStart(false);
    this.started = true;
    this.startedAt = performance.now();
    this.run().catch((err) => {
      if (this.alive) console.error('[baseball3d]', err);
    });
  }

  restart() {
    this.ui.hideEnd();
    for (const p of this.bases) if (p) this._remove(p);
    this.bases = [null, null, null, null];
    if (this.batter) this._remove(this.batter);
    this.batter = null;
    for (const b of this.looseBats) this.scene.remove(b.obj);
    this.looseBats = [];
    for (const a of this.actors) if (a.state === 'cheer' || a.state === 'sad') a.set(a === this.catcher ? 'crouch' : a === this.pitcher ? 'idle' : 'ready');
    this._fieldersHome();
    this._resetMatch();
    this.started = true;
    this.startedAt = performance.now();
    this.run().catch((err) => console.error('[baseball3d]', err));
  }

  async run() {
    const w = (s) => this.clock.wait(s);
    this.setCam('intro', 1.5);
    this.ui.say('PLAY BALL!', 'big', this.cfg.title);
    this.sound.organ('charge');
    this.sound.cheer(0.6, 2);
    this.stadium.crowd.cheer(0.8);
    await w(2.6);
    for (this.inning = 1; this.inning <= this.cfg.innings && this.alive; this.inning++) {
      this.outs = 0;
      this.strikes = 0;
      this._syncScore(`INNING ${this.inning}`);
      this.ui.say(`INNING ${this.inning}`, 'big', 'Giliranmu memukul!');
      this.setCam('wide', 1.8);
      await w(1.6);
      let batters = 0;
      while (this.outs < 3 && batters < this.cfg.battersPerInning && this.alive && !this.outOfQuestions()) {
        await this.atBat();
        batters++;
      }
      if (!this.alive) return;
      this.ui.say(this.outs >= 3 ? '3 OUT!' : 'GANTI INNING', '', this.outs >= 3 ? 'Giliran tim lawan memukul' : `Batas ${this.cfg.battersPerInning} pemukul per inning`);
      await w(1.6);
      await this._clearBases();
      await this.opponentHalf();
      if (this.outOfQuestions()) break;
    }
    if (this.alive) await this.finish();
  }

  outOfQuestions() {
    return this.cfg.maxQuestions > 0 && this.answered >= this.cfg.maxQuestions;
  }

  nextQuestion() {
    if (!this.queue.length) {
      let q = shuffle(this.questions);
      if (this.lastQ && q.length > 1 && q[0] === this.lastQ) q = [...q.slice(1), q[0]];
      this.queue = q;
    }
    this.lastQ = this.queue.shift();
    return this.lastQ;
  }

  async _newBatter({ name = null, number = null, id = null } = {}) {
    const n = number ?? [2, 10, 12, 14, 17, 18, 22, 23, 24, 27, 31, 33][Math.floor(Math.random() * 12)];
    const b = new Player({ ...this.battingKit, helmet: true, glove: false, number: n, skin: pick([0xf1c27d, 0xe0ac69, 0xc68642, 0x8d5524]) });
    b.pid = id;
    if (name) b.setTag(name, '#ffd23f');
    const bat = makeBat();
    b.holdBat(bat);
    this._add(b, DUGOUT, 0);
    this.batter = b;
    await this._run(b, [{ pos: BAT_SPOT }], 7);
    b.root.rotation.y = Math.PI / 2;
    b.set('stance');
  }

  async atBat() {
    const w = (s) => this.clock.wait(s);
    this.strikes = 0;
    this._syncScore();
    this.setCam('wide', 2);
    if (!this.batter) await this._newBatter();
    while (this.alive) {
      // ---- soal ----
      const q = this.nextQuestion();
      this.pitcher.set('idle');
      faceTo(this.pitcher, BASES[0]);
      this.setCam('wide', 2);
      this.ui.score({ home: this.runs, away: this.awayRuns, inning: this.inning, outs: this.outs, strikes: this.strikes, bases: this.bases.map(Boolean), progress: `Soal ${this.answered + 1}` });
      this.asking = { elapsed: 0, lastTick: null };
      const ans = await this.ui.ask(q, { meta: `Soal ${this.answered + 1}`, hint: q.type === 'pg' ? 'Pilih jawaban (1-4 / A-D)' : 'Ketik jawaban lalu Enter' });
      const elapsed = this.asking.elapsed;
      this.asking = null;
      if (!this.alive) return;
      const timeout = ans.value === TIMEOUT;
      let ok = false;
      if (!timeout) ok = q.type === 'pg' ? ans.value === q.correct : isianMatches(ans.value, q.answers);
      if (this.cfg.checkAnswer && !timeout) {
        // Opsional: biarkan server memeriksa jawaban.
        try { ok = !!(await this.cfg.checkAnswer(q, ans.value)); } catch { /* tetap pakai hasil lokal */ }
      }
      this.answered++;
      if (ok) this.correct++;
      this.log.push({ id: q.id, correct: ok, timeout, timeMs: Math.round(elapsed * 1000), answer: timeout ? null : (q.type === 'pg' ? q.options[ans.value] : ans.value) });
      this.ui.reveal(q, timeout ? -1 : ans.value, ok);
      if (ok) this.sound.correct();
      else this.sound.wrong();
      if (timeout) this.ui.say('WAKTU HABIS!', 'bad');
      await w(ok ? 0.8 : 1.6);
      this.ui.hideCard();

      // ---- lemparan ----
      const fast = ok && elapsed < this.cfg.questionTime * 0.35;
      const res = await this._pitch({ canHit: ok, fast });
      if (!this.alive) return;
      if (ok) {
        await this._playHit(this._tierFrom(res));
        return;
      }
      this.strikes++;
      this._syncScore(`STRIKE ${this.strikes}`);
      if (this.strikes >= 3) {
        this.outs++;
        this.strikes = 0;
        this.ui.say('STRIKE OUT!', 'bad', `${this.outs} out`);
        this.sound.groan();
        this._syncScore(`${this.outs} OUT`);
        const b = this.batter;
        this.batter = null;
        b.set('sad');
        await w(1.2);
        this._run(b, [{ pos: DUGOUT }], 5).then(() => this._remove(b));
        await w(0.6);
        return;
      }
      this.ui.say(`STRIKE ${this.strikes}!`, 'bad');
      await w(1.2);
    }
  }

  /** Pitcher melempar. Jika canHit, pemain menekan tombol ayun untuk menentukan kualitas pukulan. */
  async _pitch({ canHit, fast, watch = false }) {
    const w = (s) => this.clock.wait(s);
    this.setCam('batter', 4);
    await w(0.5);
    this.pitcher.set('pitch');
    this.sound.whoosh(0.5);
    await w(0.95);
    const from = this.pitcher.handWorld(new THREE.Vector3());
    const F = 0.95 / this.cfg.pitchSpeed; // waktu bola sampai zona pukul
    const tRelease = this.clock.time;
    const tArrive = tRelease + F;
    const total = F * (from.z - MITT.z) / (from.z - CONTACT.z);
    const perfect = 0.075 + (fast ? 0.03 : 0);
    this.fx.ring.position.copy(CONTACT);
    this.fx.ringTarget.position.copy(CONTACT);
    this.fx.ring.visible = !!canHit;
    this.fx.ringTarget.visible = !!canHit;
    if (watch) {
      // Penonton: bola meluncur ke titik pukul lalu menunggu keputusan dari guru.
      await this._ballPath(from, CONTACT, F, 0.25);
      return { watch: true };
    }
    if (canHit) {
      this.ui.showSwing(true);
      if (fast) this.ui.say('CEPAT!', 'good', 'Zona pukul lebih lebar');
    }

    let result = null;
    const willSwing = Math.random() < 0.6;
    let swung = false;
    const done = new Promise((resolve) => {
      let pressedAt = null;
      this.swingWindow = {
        press: (t) => {
          if (!canHit || pressedAt !== null || t < tRelease - 0.1) return;
          pressedAt = t;
          this.batter?.set('swing');
          if (this.batter) this.batter.t = 0.12; // langsung masuk fase ayun
          this.sound.whoosh(0.2);
        },
        tick: (t) => {
          const p = clamp((t - tRelease) / F, 0, 1.3);
          const ringScale = 1 + Math.max(0, (tArrive - t) / F) * 3;
          this.fx.ring.scale.setScalar(ringScale);
          this.ui.swingMeter(clamp(p * 0.8, 0, 1), (perfect * 2 * 0.8) / F);
          if (canHit) {
            const late = t > tArrive + 0.22;
            if (pressedAt !== null || late) {
              const at = pressedAt ?? tArrive + 0.22;
              const err = at - tArrive; // negatif = terlalu cepat
              this.swingWindow = null;
              if (pressedAt === null) {
                this.batter?.set('swing');
                if (this.batter) this.batter.t = 0.12;
              }
              resolve({ err, auto: pressedAt === null });
            }
          } else {
            if (willSwing && !swung && t >= tArrive - 0.14) {
              swung = true; // ayunan meleset
              this.batter?.set('swing');
              this.sound.whoosh(0.2);
            }
            if (t >= tRelease + total) {
              this.swingWindow = null;
              resolve(null);
            }
          }
        },
      };
    });
    // bola menuju plate (lalu ke sarung catcher jika tidak dipukul)
    this._ballPath(from, MITT, total, 0.35);
    result = await done;
    this.fx.ring.visible = false;
    this.fx.ringTarget.visible = false;
    this.ui.showSwing(false);
    if (!canHit) {
      // tunggu bola masuk sarung
      while (this.ballMotion && this.alive) await w(0.02);
      this.sound.mitt();
      this.fx.dust(MITT, 4, 0xffffff);
      this.ball.visible = false;
      this.fx.clearTrail();
      this.sound.strike();
      this.ui.flash('rgba(255,60,60,0.35)');
      this.umpire.set('throw');
      await w(0.7);
      this.umpire.set('ready');
      this.batter?.set('stance');
      return null;
    }
    this.ballMotion = null;
    return { ...result, perfect };
  }

  /** Ubah hasil timing ayunan menjadi jenis pukulan. */
  _tierFrom({ err, auto, perfect }) {
    const a = Math.abs(err);
    let bases;
    if (auto) bases = 1;
    else if (a <= perfect) bases = 4;
    else if (a <= perfect + 0.07) bases = Math.random() < 0.35 ? 3 : 2;
    else if (a <= perfect + 0.15) bases = Math.random() < 0.3 ? 2 : 1;
    else bases = 1;
    // arah: terlalu cepat = tarik ke kiri (pull), terlambat = ke kanan
    const spray = clamp(err * 3.2 + rand(-0.18, 0.18), -0.68, 0.68);
    const timingText = auto ? 'Telat ayun, tapi masih kena!' : a <= perfect ? 'TIMING SEMPURNA!' : err < 0 ? 'Agak cepat' : 'Agak telat';
    return { bases, spray, timingText };
  }

  async _playHit({ bases, spray, timingText }) {
    const w = (s) => this.clock.wait(s);
    const hr = bases === 4;
    this.hits++;
    if (hr) this.homeRuns++;
    // ---- kontak ----
    this.ball.visible = true;
    this.ball.position.copy(CONTACT);
    this.fx.clearTrail();
    this.fx.sparks(CONTACT, hr ? 1.6 : 1);
    this.sound.crack(hr ? 1.2 : 0.9);
    this.ui.flash(hr ? 'rgba(255,240,180,0.6)' : 'rgba(255,255,255,0.22)');
    this.fx.shakeCam(hr ? 0.25 : 0.1);
    if (hr) {
      this.timeScale = 0.25;
      setTimeout(() => { this.timeScale = 1; }, 900);
    }

    // ---- lintasan bola ----
    const dir = new THREE.Vector3(Math.sin(spray), 0, -Math.cos(spray));
    const dist = hr ? rand(WALL_R + 14, WALL_R + 30) : bases === 3 ? rand(64, 72) : bases === 2 ? rand(50, 62) : rand(18, 30);
    const apex = hr ? rand(26, 34) : bases === 3 ? rand(12, 16) : bases === 2 ? rand(9, 14) : rand(2.5, 6);
    const yEnd = hr ? 10 : 0.12;
    const vy = Math.sqrt(2 * G * (apex - CONTACT.y));
    const tUp = vy / G;
    const T = tUp + Math.sqrt((2 * (apex - yEnd)) / G);
    const land = new THREE.Vector3(dir.x * dist, yEnd, dir.z * dist);
    const motion = { kind: 'fly', p0: CONTACT.clone(), vx: (land.x - CONTACT.x) / T, vy, vz: (land.z - CONTACT.z) / T, T, t: 0 };
    const landed = new Promise((resolve) => { motion.done = resolve; });
    this.ballMotion = motion;
    this.ui.say(HIT_LABEL[bases], hr ? 'hr' : 'good', timingText);
    this.stadium.crowd.cheer(hr ? 1 : 0.5 + bases * 0.12);
    this.sound.cheer(hr ? 1 : 0.4 + bases * 0.12, hr ? 5 : 2.5);
    this.setCam('follow', hr ? 2.2 : 3);

    // pemukul melempar tongkat lalu lari
    const batter = this.batter;
    this.batter = null;
    await w(0.25);
    if (batter.bat) {
      const bat = batter.bat;
      batter.bat = null;
      this.scene.attach(bat);
      this.looseBats.push({ obj: bat, v: new THREE.Vector3(-2.5, 3, 1.5), w: new THREE.Vector3(rand(-8, 8), 0, rand(4, 10)) });
      if (this.looseBats.length > 4) this.scene.remove(this.looseBats.shift().obj);
    }

    // ---- fielder mengejar ----
    const chaser = this.fielders.reduce((best, f) => (f.root.position.distanceTo(land) < best.root.position.distanceTo(land) ? f : best), this.fielders[0]);
    if (hr) {
      const near = land.clone().setLength(WALL_R - 2).setY(0);
      chaser.target = near;
      chaser.runSpeed = 9;
      chaser.after = 'sad';
    } else {
      chaser.target = land.clone().setY(0);
      chaser.runSpeed = Math.max(6, chaser.root.position.distanceTo(land) / (T + 0.6));
      chaser.after = 'catch';
      chaser.lookAt = BASES[2];
    }

    // ---- pelari ----
    const scored = [];
    const runners = [];
    const durFor = (n) => Math.max(1.6 + n * 1.2, hr ? n * 2.4 : 0);
    const speed = (bases * 27.43) / durFor(bases);
    const routeFrom = (start, n) => {
      const r = [];
      for (let b = start + 1; b <= Math.min(4, start + n); b++) r.push({ pos: BASES[b % 4], base: b });
      return r;
    };
    // pelari lama (base 3 lebih dulu)
    for (let b = 3; b >= 1; b--) {
      const p = this.bases[b];
      if (!p) continue;
      this.bases[b] = null;
      runners.push(this._run(p, routeFrom(b, bases), speed, (reached) => this._onReach(p, reached, scored)));
    }
    runners.push(this._run(batter, routeFrom(0, bases), hr ? speed * 0.8 : speed, (reached) => this._onReach(batter, reached, scored)));
    this._syncScore(HIT_LABEL[bases].replace(/!/g, ''));

    await landed;
    if (hr) {
      this.fx.dust(land, 20, 0xffffff);
      this.setCam('homerun', 1.2);
      this.ui.say('HOME RUN!!', 'hr', 'Bola keluar stadion!');
      this.sound.organ('charge');
      this.stadium.crowd.cheer(1);
      for (let i = 0; i < 8; i++) {
        const a = Math.PI + rand(-0.8, 0.8);
        this.fx.launch(new THREE.Vector3(Math.sin(a) * (WALL_R + 8), 4, Math.cos(a) * (WALL_R + 8)), rand(45, 65));
        this.sound.firework(i * 0.35);
        await w(0.3);
      }
      this.fx.confetti(new THREE.Vector3(0, 6, -12), 380, 16);
      this.ball.visible = false;
      this.fx.clearTrail();
    } else {
      this.fx.dust(land, 10);
      this.sound.thud();
      // bola memantul dan menggelinding
      this.ballMotion = { kind: 'roll', v: dir.clone().multiplyScalar(bases === 1 ? 6 : 9), t: 0 };
      this.setCam('bases', 1.6);
      // fielder mengambil lalu melempar ke infield
      await this._waitFielder(chaser, 4);
      this.ballMotion = null;
      this.ball.position.copy(chaser.gloveWorld(new THREE.Vector3()));
      chaser.set('throw');
      faceTo(chaser, BASES[2]);
      await w(0.25);
      const cutoff = this.fielders.find((f) => f.name === (dir.x < 0 ? 'SS' : '2B'));
      const to = cutoff.root.position.clone().setY(1.3);
      this._ballPath(this.ball.position.clone(), to, clamp(this.ball.position.distanceTo(to) / 28, 0.6, 1.6), 3).then(() => {
        this.sound.mitt();
        cutoff.set('catch');
        this.ball.visible = false;
        this.fx.clearTrail();
      });
    }
    await Promise.all(runners);
    await w(hr ? 1.5 : 0.8);
    // pelari yang tidak mencetak run tinggal di base
    for (const p of scored) this._run(p, [{ pos: DUGOUT }], 6).then(() => this._remove(p));
    this._fieldersHome();
    this._syncScore();
    await w(0.5);
  }

  _onReach(player, base, scored) {
    if (base === 4) {
      this.runs++;
      scored.push(player);
      player.set('cheer');
      this.fx.sparks(new THREE.Vector3(0, 0.5, 0), 0.8);
      this.fx.confetti(new THREE.Vector3(0, 2, 0), 60, 3);
      this.sound.cheer(0.9, 2);
      this.stadium.crowd.cheer(1);
      this.ui.say('+1 RUN!', 'good', `Skor ${this.runs} - ${this.awayRuns}`);
      this._syncScore('+1 RUN!');
    } else if (base >= 1) {
      // posisi terakhir rute = base tempat berhenti (diperbarui saat rute selesai)
      const mover = this.movers.find((m) => m.player === player);
      if (!mover || mover.path.length === 0) {
        this.bases[base] = player;
        player.set('idle');
        faceTo(player, BASES[0]);
        this._syncScore();
      }
    }
  }

  async _waitFielder(f, max) {
    const t0 = this.clock.time;
    while (f.target && this.clock.time - t0 < max && this.alive) await this.clock.wait(0.05);
  }

  async _clearBases() {
    const leaving = this.bases.filter(Boolean);
    this.bases = [null, null, null, null];
    for (const p of leaving) this._run(p, [{ pos: DUGOUT }], 7).then(() => this._remove(p));
    if (this.batter) {
      const b = this.batter;
      this.batter = null;
      this._run(b, [{ pos: DUGOUT }], 7).then(() => this._remove(b));
    }
    this._syncScore();
    await this.clock.wait(0.3);
  }

  /** Giliran lawan memukul: disimulasikan dengan kamera terbang dan papan skor. */
  async opponentHalf() {
    const w = (s) => this.clock.wait(s);
    this.setCam('orbit', 1.2);
    this._syncScore(`LAWAN MEMUKUL`);
    this.ui.say(`INNING ${this.inning} · LAWAN`, '', 'Tim lawan sedang memukul…');
    await w(2.2);
    const table = OPPONENT[this.cfg.opponent] ?? OPPONENT.normal;
    let r = Math.random();
    let runs = 0;
    for (const [n, p] of table) {
      if (r < p) { runs = n; break; }
      r -= p;
    }
    this.awayRuns += runs;
    if (runs > 0) {
      this.sound.groan();
      this.ui.say(`LAWAN +${runs} RUN`, 'bad', `Skor ${this.runs} - ${this.awayRuns}`);
    } else {
      this.sound.cheer(0.5, 1.5);
      this.stadium.crowd.cheer(0.5);
      this.ui.say('LAWAN 0 RUN', 'good', 'Pertahanan timmu kuat!');
    }
    this._syncScore(`LAWAN +${runs}`);
    await w(2);
  }

  async finish() {
    const w = (s) => this.clock.wait(s);
    this.finished = true;
    const win = this.runs > this.awayRuns;
    const tie = this.runs === this.awayRuns;
    const accuracy = this.answered ? Math.round((this.correct / this.answered) * 100) : 0;
    const result = {
      runs: this.runs, opponentRuns: this.awayRuns, win, tie, hits: this.hits, homeRuns: this.homeRuns,
      correct: this.correct, answered: this.answered, accuracy,
      score: this.runs * 100 + this.correct * 10 + this.homeRuns * 50 + (win ? 200 : 0),
      stars: accuracy >= 90 ? 3 : accuracy >= 70 ? 2 : accuracy >= 40 ? 1 : 0,
      innings: this.cfg.innings,
      durationSec: (performance.now() - this.startedAt) / 1000,
      answers: this.log,
    };
    this._syncScore(win ? 'KAMU MENANG!' : tie ? 'SERI!' : 'LAWAN MENANG');
    this.setCam('wide', 1);
    if (win) {
      this.sound.organ('win');
      this.sound.cheer(1, 5);
      this.stadium.crowd.cheer(1);
      for (let i = 0; i < 10; i++) this.fx.launch(new THREE.Vector3(rand(-60, 60), 3, -WALL_R - 10), rand(50, 70));
      this.fx.confetti(new THREE.Vector3(0, 8, -8), 500, 18);
      for (const f of this.fielders) f.set('sad');
    } else {
      this.sound.organ(tie ? 'charge' : 'lose');
      for (const f of this.fielders) f.set('cheer');
    }
    await w(2.5);
    result.submitText = this.cfg.submitUrl || this.cfg.onFinish ? 'Menyimpan skor…' : '';
    this.ui.showEnd(result);
    this.root.dispatchEvent(new CustomEvent('baseball3d:finish', { detail: result, bubbles: true }));
    if (this.cfg.onFinish) {
      try {
        const msg = await this.cfg.onFinish(result);
        this.ui.setSubmitStatus(typeof msg === 'string' ? msg : 'Skor tersimpan ✓');
      } catch (err) {
        this.ui.setSubmitStatus(`Skor gagal disimpan: ${err.message || err}`, true);
      }
    }
    return result;
  }

  destroy() {
    this.alive = false;
    cancelAnimationFrame(this.raf);
    this.clock.clear();
    window.removeEventListener('keydown', this.onKey);
    document.removeEventListener('visibilitychange', this.onVis);
    this.ro.disconnect();
    this.sound.ctx?.close();
    this.scene.traverse((o) => {
      o.geometry?.dispose();
      const mats = Array.isArray(o.material) ? o.material : o.material ? [o.material] : [];
      for (const m of mats) {
        m.map?.dispose();
        m.dispose();
      }
    });
    this.renderer.dispose();
    this.root.replaceChildren();
  }
}

export { lerp };

export { CONTACT, DUGOUT, HIT_LABEL, G, HOME_TEAM, AWAY_TEAM, TIMEOUT };
