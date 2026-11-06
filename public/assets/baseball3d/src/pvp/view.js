// Tampilan PvP: memakai mesin visual BaseballGame, tetapi alurnya digerakkan peristiwa dari guru.
// Dipakai di layar guru (role 'host') dan di perangkat siswa (role 'player').
import * as THREE from '../../lib/three.module.min.js';
import { BaseballGame, CONTACT, DUGOUT, HIT_LABEL, G, HOME_TEAM, AWAY_TEAM, TIMEOUT } from '../game.js';
import { BASES, WALL_R } from '../stadium.js';
import { Player, faceTo } from '../actors.js';
import { clamp, rand } from '../util.js';
import { TEAMS } from './host.js';

const h = (tag, attrs = {}, ...kids) => {
  const e = document.createElement(tag);
  for (const [k, v] of Object.entries(attrs)) {
    if (k === 'class') e.className = v;
    else if (k === 'text') e.textContent = v;
    else if (k.startsWith('on')) e.addEventListener(k.slice(2), v);
    else if (v !== false && v !== null && v !== undefined) e.setAttribute(k, v === true ? '' : v);
  }
  for (const c of kids.flat()) if (c) e.append(c);
  return e;
};
const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const ROLE_ICON = { pemukul: '⚾', pitcher: '🎯', penangkap: '🧤' };

export class PvpGame extends BaseballGame {
  constructor(root, { role, me, transport, code, joinHint, title, quality, onHostCommand, lockedTeams = false }) {
    super(root, { title: title ?? 'Baseball Quiz 3D · PvP Kelompok', quality });
    this.role = role;
    this.me = me;
    this.t = transport;
    this.code = code;
    this.cmd = onHostCommand ?? (() => {});
    this.lockedTeams = lockedTeams;
    this.state = null;
    this.evQueue = [];
    this.busy = false;
    this.lastSeq = 0;
    this.runnersById = new Map();
    this.started = true; // tombol keyboard aktif (Spasi, 1-4)
    this.ui.showStart(false);
    this.ui.setTeamNames('BIRU', 'MERAH');
    this.teamNames = { home: 'BIRU', away: 'MERAH' };
    this.setCam('intro', 1.5);
    this.#buildUi(joinHint);
    // jam untuk penghitung waktu soal (waktu nyata, tidak ikut slow-motion)
    this.timerId = setInterval(() => this.#tickTimers(), 100);
    if (transport) this.attach(transport);
  }

  /** Sambungkan ke saluran realtime (setelah koneksi siap). */
  attach(transport) {
    this.t = transport;
    if (this.role === 'player') {
      // Hanya terima perintah dari guru (anggota room dengan peran host).
      const fromHost = (from) => transport.members.get(from)?.role === 'host';
      const guard = (fn) => (d, from) => { if (fromHost(from)) fn(d); };
      transport.on('state', guard((s) => this.applyState(s)));
      transport.on('ev', guard((m) => {
        if (m.seq <= this.lastSeq) return;
        this.lastSeq = m.seq;
        this.enqueue(m.e);
      }));
      transport.on('q', guard((q) => this.showQuestion(q)));
      transport.on('qres', guard((r) => this.showResult(r)));
      transport.on('pause', guard(({ paused }) => this.#setPausedRemote(paused)));
      transport.send('hi', {});
      // Kalau guru belum terlihat, minta status lagi beberapa kali.
      this.hiTimer = setInterval(() => { if (!this.state) transport.send('hi', {}); else clearInterval(this.hiTimer); }, 2000);
    }
  }

  // ================= UI tambahan =================

  #buildUi(joinHint) {
    const host = this.role === 'host';
    // Lobi
    this.lobbyTeams = h('div', { class: 'bb3d-lobby-teams' });
    this.lobbyInfo = h('p', { class: 'bb3d-status' });
    if (host) {
      this.innSel = h('select', { 'aria-label': 'Jumlah inning' }, ...[1, 2, 3, 4, 5].map((n) => h('option', { value: n, text: `${n} inning`, selected: n === 3 })));
      this.timeSel = h('select', { 'aria-label': 'Waktu per soal' }, ...[10, 15, 20, 25, 30, 40].map((n) => h('option', { value: n, text: `${n} detik/soal`, selected: n === 20 })));
      this.startBtn = h('button', { class: 'bb3d-btn', type: 'button', text: '⚾ Mulai Pertandingan', disabled: true, onclick: () => { this.sound.unlock(); this.cmd('start', { innings: Number(this.innSel.value), questionTime: Number(this.timeSel.value) }); } });
      this.lobby = h('div', { class: 'bb3d-screen bb3d-lobby on' },
        h('div', { class: 'bb3d-panel wide' },
          h('p', { class: 'bb3d-kicker', text: 'PvP Kelompok · Layar Guru' }),
          h('div', { class: 'bb3d-code' }, h('small', { text: 'KODE ROOM' }), h('b', { text: this.code })),
          joinHint && h('p', { class: 'bb3d-join', text: joinHint }),
          this.lobbyTeams,
          h('p', { class: 'bb3d-keys', text: this.lockedTeams ? 'Tim mengikuti pembagian kelompok. Murid tanpa kelompok masuk ke tim yang lebih sedikit.' : 'Klik nama siswa untuk memindahkan ke tim lain.' }),
          h('div', { class: 'bb3d-lobby-actions' },
            this.lockedTeams ? null : h('button', { class: 'bb3d-btn ghost', type: 'button', text: '🔀 Acak Tim', onclick: () => this.cmd('shuffle') }),
            this.innSel, this.timeSel, this.startBtn),
          this.lobbyInfo));
    } else {
      this.lobby = h('div', { class: 'bb3d-screen bb3d-lobby on' },
        h('div', { class: 'bb3d-panel wide' },
          h('p', { class: 'bb3d-kicker', text: `Room ${this.code}` }),
          this.myTeamEl = h('h2', { text: 'Menghubungkan…' }),
          this.lobbyTeams,
          h('p', { class: 'bb3d-status', text: 'Tunggu guru memulai pertandingan. Siapkan jarimu di tombol 1-4 dan Spasi!' }),
          this.lobbyInfo));
    }
    // Panel duel (siapa yang sedang menjawab)
    this.duel = h('div', { class: 'bb3d-duel' });
    this.roleBadge = h('div', { class: 'bb3d-role' });
    // Layar akhir PvP
    this.endPanel = h('div', { class: 'bb3d-panel wide' });
    this.endScreenPvp = h('div', { class: 'bb3d-screen bb3d-end' }, this.endPanel);
    this.ui.hud.append(this.duel, this.roleBadge);
    this.root.append(this.lobby, this.endScreenPvp);
    this.ui.tools.querySelector('.bb3d-progress').textContent = host ? `Room ${this.code}` : this.me.name;
  }

  setLobbyInfo(text, error = false) {
    this.lobbyInfo.textContent = text;
    this.lobbyInfo.classList.toggle('error', error);
  }

  #renderLobby(s) {
    const host = this.role === 'host';
    this.lobbyTeams.replaceChildren(...s.teams.map((t) => h('div', { class: 'bb3d-lteam', style: `--tc:${t.color}` },
      h('h4', { text: `${t.name} (${t.members.length})` }),
      h('div', { class: 'bb3d-chips' }, ...(t.members.length ? t.members.map((m) => h(host && !this.lockedTeams ? 'button' : 'span', {
        class: `bb3d-chip${m.id === this.me.id ? ' me' : ''}${m.online ? '' : ' off'}`, type: host && !this.lockedTeams ? 'button' : null, text: m.name,
        onclick: host && !this.lockedTeams ? () => this.cmd('move', m.id) : null,
      })) : [h('em', { text: 'Belum ada anggota' })])))));
    if (host) {
      this.startBtn.disabled = !(s.teams.every((t) => t.members.length >= 1));
      const n = s.teams.reduce((a, t) => a + t.members.length, 0);
      if (!this.lobbyInfo.classList.contains('error')) this.lobbyInfo.textContent = n ? `${n} siswa di room. Minimal 1 siswa per tim.` : 'Menunggu siswa masuk…';
    } else {
      const my = s.teams.find((t) => t.members.some((m) => m.id === this.me.id));
      this.myTeamEl.textContent = my ? `Kamu di ${my.name}` : 'Menunggu dimasukkan ke tim…';
      this.myTeamEl.style.color = my?.color ?? '';
    }
  }

  // ================= status =================

  applyState(s) {
    this.state = s;
    this.lobby.classList.toggle('on', s.phase === 'lobby');
    if (s.phase === 'lobby') {
      this.endScreenPvp.classList.remove('on');
      this.#renderLobby(s);
    }
    this.runs = s.score.A;
    this.awayRuns = s.score.B;
    this.inning = s.inning;
    this.outs = s.outs;
    this.strikes = s.strikes;
    this.cfg.innings = s.innings;
    this.ui.score({ home: s.score.A, away: s.score.B, inning: `${s.inning}${s.batTeam === 'A' ? '▲' : '▼'}`, outs: s.outs, strikes: s.strikes, bases: s.bases.map(Boolean), progress: '' });
    this.ui.tools.querySelector('.bb3d-progress').textContent = this.role === 'host' ? `Room ${this.code}` : this.me.name;
    this.stadium.scoreboard.draw({ title: 'BASEBALL QUIZ', home: s.score.A, away: s.score.B, homeName: 'BIRU', awayName: 'MERAH', inning: s.inning, outs: s.outs, strikes: s.strikes, message: this.boardMsg ?? '' });
    // Lencana peran saya
    if (this.role === 'player' && s.phase === 'play') {
      const my = s.teams.find((t) => t.members.some((m) => m.id === this.me.id));
      let text = my ? `${my.name} · ${my.id === s.batTeam ? 'memukul' : 'jaga'}` : 'Penonton';
      if (s.batter === this.me.id) text = '⚾ GILIRANMU MEMUKUL!';
      else if (s.pitcher === this.me.id) text = '🎯 KAMU PITCHER!';
      this.roleBadge.textContent = text;
      this.roleBadge.style.background = my?.color ?? '';
      this.roleBadge.classList.add('on');
    } else this.roleBadge.classList.remove('on');
    if (!this.busy && s.phase === 'play') this.#reconcileRunners();
  }

  _syncScore(message) {
    if (message) this.boardMsg = message;
    if (this.state) this.applyState(this.state);
  }

  #nameOf(id) {
    for (const t of this.state?.teams ?? []) for (const m of t.members) if (m.id === id) return m.name;
    return 'Siswa';
  }

  #teamOf(id) {
    return this.state?.teams.find((t) => t.members.some((m) => m.id === id)) ?? null;
  }

  /** Samakan model pelari di base dengan status dari guru (untuk siswa yang telat masuk/muat ulang). */
  #reconcileRunners() {
    const want = new Map();
    (this.state.bases ?? []).forEach((id, b) => { if (id && b > 0) want.set(id, b); });
    for (const [id, p] of this.runnersById) {
      if (!want.has(id)) {
        this._remove(p);
        this.runnersById.delete(id);
      }
    }
    for (const [id, b] of want) {
      if (this.runnersById.has(id)) continue;
      const p = this.#spawnRunner(id, BASES[b]);
      this.runnersById.set(id, p);
    }
  }

  #spawnRunner(id, at) {
    const p = new Player({ ...this.battingKit, helmet: true, glove: false, number: 1 + (Number.parseInt(String(id).replace(/\D/g, '').slice(-2), 10) || 7) % 99 });
    p.pid = id;
    p.setTag(this.#nameOf(id), '#ffffff');
    this._add(p, at, 0);
    faceTo(p, BASES[0]);
    return p;
  }

  // ================= antrean peristiwa =================

  enqueue(e) {
    return new Promise((resolve) => {
      this.evQueue.push({ e, resolve });
      if (!this.busy) this.#drain();
    });
  }

  async #drain() {
    this.busy = true;
    while (this.evQueue.length && this.alive) {
      const { e, resolve } = this.evQueue.shift();
      // Kalau perangkat tertinggal (antrean menumpuk), percepat animasi supaya sinkron lagi.
      this.catchUp = this.evQueue.length > 1;
      this.timeScale = this.catchUp ? 2.5 : 1;
      try {
        await Promise.race([this.#handle(e), sleep(25000)]);
      } catch (err) {
        console.error('[baseball3d pvp] gagal memainkan', e.kind, err);
      }
      resolve();
    }
    this.busy = false;
    this.timeScale = 1;
    if (this.state?.phase === 'play') this.#reconcileRunners();
  }

  async #handle(e) {
    const w = (s) => this.clock.wait(s);
    switch (e.kind) {
      case 'intro':
        this.setCam('intro', 1.5);
        this.ui.say('PLAY BALL!', 'big', `${e.teams[0]} vs ${e.teams[1]}`);
        this.sound.organ('charge');
        this.sound.cheer(0.6, 2);
        this.stadium.crowd.cheer(0.8);
        await w(2.8);
        return;
      case 'half': {
        await this._clearBases();
        for (const [, p] of this.runnersById) this._remove(p);
        this.runnersById.clear();
        const bat = TEAMS.find((t) => t.id === e.bat);
        const field = TEAMS.find((t) => t.id === e.field);
        this.battingKit = { ...HOME_TEAM, ...bat.kit };
        this.setFieldingKit({ ...AWAY_TEAM, ...field.kit });
        this.pitcher.setTag(null);
        this.boardMsg = `${e.batName.toUpperCase()} MEMUKUL`;
        this.ui.say(`INNING ${e.inning}`, 'big', `${e.batName} memukul · ${e.fieldName} jaga`);
        this.setCam('wide', 1.8);
        await w(2.4);
        return;
      }
      case 'atbat': {
        if (this.batter) {
          const old = this.batter;
          this.batter = null;
          this._run(old, [{ pos: DUGOUT }], 7).then(() => this._remove(old));
        }
        this.pitcher.setTag(e.pitcherName, '#ffb3bb');
        this.setCam('wide', 2);
        this.ui.say(e.batter === this.me.id ? 'GILIRANMU!' : e.batterName, 'good', `${e.batterName} (pemukul) vs ${e.pitcherName} (pitcher)`);
        await this._newBatter({ name: e.batterName, id: e.batter });
        return;
      }
      case 'pitch': {
        this.pitcher.set('idle');
        faceTo(this.pitcher, BASES[0]);
        if (e.outcome === 'strike') {
          await this._pitch({ canHit: false });
          this.boardMsg = e.out ? 'STRIKE OUT' : `STRIKE ${e.strikes}`;
          this.ui.say(e.out ? 'STRIKE OUT!' : `STRIKE ${e.strikes}!`, 'bad', e.reason);
          if (e.out) {
            this.sound.groan();
            const b = this.batter;
            this.batter = null;
            b?.set('sad');
            await w(1.2);
            if (b) this._run(b, [{ pos: DUGOUT }], 5).then(() => this._remove(b));
          }
          await w(1.3);
          return;
        }
        if (e.batter === this.me.id) {
          this.timeScale = 1; // timing ayun harus kecepatan normal
          const res = await this._pitch({ canHit: true, fast: e.fast });
          this.t.send('swing', { sid: e.sid, err: res.err, auto: res.auto });
        } else {
          await this._pitch({ watch: true });
        }
        return;
      }
      case 'contact':
        await this.#contact(e);
        return;
      case 'play':
        await this.#play(e);
        return;
      case 'say':
        this.ui.say(e.text, e.kindClass ?? '', e.sub ?? '');
        await w(0.3);
        return;
      case 'end':
        await this.#end(e.result);
        return;
      default:
    }
  }

  /** Hasil ayunan → jenis pukulan (dipakai guru). */
  tierFrom(swing, fast) {
    if (!swing || swing.auto) return { ...this._tierFrom({ err: 0.3, auto: true, perfect: 0.075 }), bases: 1 };
    return this._tierFrom({ err: Number(swing.err) || 0, auto: false, perfect: 0.075 + (fast ? 0.03 : 0) });
  }

  async #contact(e) {
    const w = (s) => this.clock.wait(s);
    const hr = e.bases === 4;
    this.ballMotion = null;
    this.ball.visible = true;
    this.ball.position.copy(CONTACT);
    this.fx.clearTrail();
    this.fx.sparks(CONTACT, hr ? 1.6 : 1);
    this.sound.crack(hr ? 1.2 : 0.9);
    this.ui.flash(hr ? 'rgba(255,240,180,0.6)' : 'rgba(255,255,255,0.22)');
    this.fx.shakeCam(hr ? 0.25 : 0.1);
    this.stadium.crowd.cheer(0.6);
    this.sound.cheer(0.5, 2);
    // lempar tongkat
    const batter = this.batter;
    if (batter?.bat) {
      const bat = batter.bat;
      batter.bat = null;
      this.scene.attach(bat);
      this.looseBats.push({ obj: bat, v: new THREE.Vector3(-2.5, 3, 1.5), w: new THREE.Vector3(rand(-8, 8), 0, rand(4, 10)) });
      if (this.looseBats.length > 4) this.scene.remove(this.looseBats.shift().obj);
    }
    if (!e.catchBy) return; // Home Run: langsung dimainkan oleh peristiwa 'play'
    // Bola melambung lalu "menggantung" (slow-motion) selama fielder menjawab soal tangkap.
    const dir = new THREE.Vector3(Math.sin(e.spray), 0, -Math.cos(e.spray));
    const reach = e.bases === 1 ? 22 : e.bases === 2 ? 40 : 52;
    this.hang = new THREE.Vector3(dir.x * reach * 0.55, 13 + e.bases * 2, dir.z * reach * 0.55);
    this.hangDir = dir;
    this.hangReach = reach;
    const target = new THREE.Vector3(dir.x * reach, 0, dir.z * reach);
    this.chaser = this.fielders.reduce((best, f) => (f.root.position.distanceTo(target) < best.root.position.distanceTo(target) ? f : best), this.fielders[0]);
    this.chaser.setTag(e.catchName, '#ffb3bb');
    this.chaser.target = target.clone().multiplyScalar(0.85);
    this.chaser.runSpeed = 3; // berlari pelan selama slow-motion
    this.chaser.after = 'ready';
    this.chaser.lookAt = this.hang;
    this.ui.say('BOLA MELAYANG!', 'good', `${e.catchName} coba tangkap!`);
    this.setCam('follow', 2.5);
    await this._ballPath(CONTACT, this.hang, 1.1, 2);
    this.ballMotion = { kind: 'hover', t: 0, base: this.hang.clone() };
  }

  _updateBall(dt) {
    if (this.ballMotion?.kind === 'hover') {
      const m = this.ballMotion;
      m.t += dt;
      this.ball.position.set(m.base.x, m.base.y + Math.sin(m.t * 2.2) * 0.35, m.base.z);
      this.ball.rotation.x += dt * 4;
      this.fx.trailAt(this.ball.position, dt, true);
      this.ballShadow.visible = true;
      this.ballShadow.position.set(m.base.x, 0.05, m.base.z);
      return;
    }
    super._updateBall(dt);
  }

  async #play(e) {
    const w = (s) => this.clock.wait(s);
    const hr = e.bases === 4;
    const batter = this.batter;
    this.batter = null;
    if (this.chaser) this.chaser.setTag(null);
    // ---------- tertangkap: OUT ----------
    if (e.bases === 0) {
      const f = this.chaser ?? this.fielders[0];
      const spot = new THREE.Vector3(this.hang.x, 0, this.hang.z).multiplyScalar(1.15);
      f.target = spot;
      f.runSpeed = Math.max(6, f.root.position.distanceTo(spot) / 1.1);
      f.after = 'catch';
      f.lookAt = BASES[0];
      await this._ballPath(this.ball.position.clone(), spot.clone().setY(1.4), 1.3, 1.5);
      this.sound.mitt();
      this.ball.visible = false;
      this.fx.clearTrail();
      this.fx.sparks(spot.clone().setY(1.4), 0.6);
      this.ui.say('TERTANGKAP!', 'bad', `${e.catchName} menangkap bola · ${e.outs} out`);
      this.boardMsg = 'OUT!';
      this.sound.groan();
      this.stadium.crowd.cheer(0.4);
      f.set('cheer');
      if (batter) {
        batter.set('sad');
        await w(1.2);
        this._run(batter, [{ pos: DUGOUT }], 5).then(() => this._remove(batter));
      }
      await w(1.6);
      this._fieldersHome();
      this.chaser = null;
      return;
    }
    // ---------- pukulan masuk ----------
    if (hr) {
      this.timeScale = 0.3;
      setTimeout(() => { this.timeScale = 1; }, 800);
    }
    const dir = new THREE.Vector3(Math.sin(e.spray), 0, -Math.cos(e.spray));
    const dist = hr ? rand(WALL_R + 14, WALL_R + 30) : e.bases === 3 ? rand(64, 72) : e.bases === 2 ? rand(50, 62) : rand(22, 32);
    const land = new THREE.Vector3(dir.x * dist, hr ? 10 : 0.12, dir.z * dist);
    const from = this.ball.visible ? this.ball.position.clone() : CONTACT.clone();
    const apex = Math.max(from.y + 2, hr ? rand(26, 34) : e.bases === 1 ? from.y + 2 : rand(10, 16));
    const vy = Math.sqrt(2 * G * (apex - from.y));
    const T = vy / G + Math.sqrt((2 * (apex - land.y)) / G);
    const motion = { kind: 'fly', p0: from, vx: (land.x - from.x) / T, vy, vz: (land.z - from.z) / T, T, t: 0 };
    const landed = new Promise((r) => { motion.done = r; });
    this.ballMotion = motion;
    const label = HIT_LABEL[e.bases];
    this.ui.say(label, hr ? 'hr' : 'good', e.caught ? `${e.catchName} hampir menangkap!` : `${this.#nameOf(e.moves.at(-1)?.id)} memukul!`);
    this.boardMsg = label.replace(/!/g, '');
    this.stadium.crowd.cheer(hr ? 1 : 0.6);
    this.sound.cheer(hr ? 1 : 0.6, hr ? 5 : 2.5);
    this.setCam('follow', hr ? 2.2 : 3);
    // fielder mengejar
    const chaser = this.chaser ?? this.fielders.reduce((best, f) => (f.root.position.distanceTo(land) < best.root.position.distanceTo(land) ? f : best), this.fielders[0]);
    chaser.target = hr ? land.clone().setLength(WALL_R - 2).setY(0) : land.clone().setY(0);
    chaser.runSpeed = hr ? 9 : Math.max(6, chaser.root.position.distanceTo(land) / (T + 0.6));
    chaser.after = hr ? 'sad' : 'catch';
    chaser.lookAt = BASES[2];
    // pelari
    const speed = (e.bases * 27.43) / Math.max(1.6 + e.bases * 1.2, hr ? e.bases * 2.4 : 0);
    const runs = [];
    const scored = [];
    for (const mv of e.moves) {
      let p = mv.from === 0 ? batter : this.runnersById.get(mv.id);
      if (!p) p = this.#spawnRunner(mv.id, mv.from === 0 ? CONTACT.clone().setY(0) : BASES[mv.from]);
      if (mv.from === 0 && p) p.setTag(this.#nameOf(mv.id), '#ffffff');
      this.runnersById.delete(mv.id);
      const route = [];
      for (let b = mv.from + 1; b <= mv.to; b++) route.push({ pos: BASES[b % 4], base: b });
      runs.push(this._run(p, route, speed, (reached) => {
        if (reached === 4) {
          scored.push(p);
          p.set('cheer');
          this.fx.sparks(new THREE.Vector3(0, 0.5, 0), 0.8);
          this.fx.confetti(new THREE.Vector3(0, 2, 0), 60, 3);
          this.sound.cheer(0.9, 2);
          this.stadium.crowd.cheer(1);
          this.ui.say('+1 RUN!', 'good', this.#nameOf(mv.id));
        } else if (reached === mv.to) {
          this.runnersById.set(mv.id, p);
          p.set('idle');
          faceTo(p, BASES[0]);
        }
      }));
    }
    await landed;
    if (hr) {
      this.setCam('homerun', 1.2);
      this.ui.say('HOME RUN!!', 'hr', `${this.#nameOf(e.moves.at(-1)?.id)} · +${e.runs} run`);
      this.sound.organ('charge');
      for (let i = 0; i < 6; i++) {
        const a = Math.PI + rand(-0.8, 0.8);
        this.fx.launch(new THREE.Vector3(Math.sin(a) * (WALL_R + 8), 4, Math.cos(a) * (WALL_R + 8)), rand(45, 65));
        this.sound.firework(i * 0.35);
        await w(0.3);
      }
      this.fx.confetti(new THREE.Vector3(0, 6, -12), 300, 16);
      this.ball.visible = false;
      this.fx.clearTrail();
    } else {
      this.fx.dust(land, 10);
      this.sound.thud();
      this.ballMotion = { kind: 'roll', v: dir.clone().multiplyScalar(e.bases === 1 ? 5 : 8), t: 0 };
      this.setCam('bases', 1.6);
      await this._waitFielder(chaser, 3.5);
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
    await Promise.race([Promise.all(runs), w(12)]);
    await w(hr ? 1.4 : 0.8);
    for (const p of scored) this._run(p, [{ pos: DUGOUT }], 6).then(() => this._remove(p));
    this._fieldersHome();
    this.chaser = null;
  }

  // ================= soal =================

  /** Soal dikirim guru. q2 = versi dengan kunci (hanya di layar guru). */
  showQuestion(pub, withKey = null) {
    const mine = pub.to.includes(this.me.id);
    this.currentQ = { ...pub, deadline: Date.now() + pub.time * 1000, answered: new Set(), key: withKey };
    this.#renderDuel();
    this.duel.classList.add('on');
    if (!mine) return;
    const q = { type: pub.type, text: pub.text, options: pub.options, image: pub.image, answers: [] };
    const role = pub.roles[this.me.id];
    this.myQ = { qid: pub.qid, shownAt: performance.now(), q };
    this.sound.tick();
    this.ui.ask(q, { meta: `${ROLE_ICON[role] ?? ''} Kamu ${role}`, hint: role === 'penangkap' ? 'Cepat! Jawab benar untuk menangkap bola' : q.type === 'pg' ? 'Pilih jawaban (1-4 / A-D)' : 'Ketik jawaban lalu Enter' }).then(({ value }) => {
      if (!this.myQ || this.myQ.qid !== pub.qid) return;
      if (value === TIMEOUT) return;
      const ms = Math.round(performance.now() - this.myQ.shownAt);
      this.myQ.value = value;
      this.t.send('ans', { qid: pub.qid, value, ms });
      this.ui.qHint.textContent = 'Jawaban terkirim, menunggu hasil…';
      this.ui.optionButtons?.forEach((b, i) => { b.disabled = true; if (i === value) b.classList.add('picked'); });
    });
  }

  showResult({ qid, results, key }) {
    if (this.currentQ?.qid === qid) {
      this.currentQ.results = results;
      this.currentQ.keyText = key;
      this.#renderDuel();
      setTimeout(() => { if (this.currentQ?.qid === qid) { this.duel.classList.remove('on'); this.currentQ = null; } }, 2600);
    }
    if (this.myQ?.qid === qid) {
      const r = results[this.me.id];
      const q = this.myQ.q;
      if (this.ui.pending) this.ui.choose(TIMEOUT);
      if (q.type === 'pg') q.correct = q.options.indexOf(key);
      else q.answers = [key];
      this.ui.reveal(q, this.myQ.value ?? -1, !!r?.ok);
      if (r?.ok) this.sound.correct(); else this.sound.wrong();
      this.ui.qHint.textContent = r?.ok ? `Benar! (${(r.ms / 1000).toFixed(1)} dtk)` : r?.timeout ? 'Waktu habis' : 'Salah';
      const id = qid;
      setTimeout(() => { if (this.myQ?.qid === id) { this.ui.hideCard(); this.myQ = null; } }, 1600);
    }
  }

  #renderDuel() {
    const q = this.currentQ;
    if (!q) return;
    const rows = q.to.map((id) => {
      const r = q.results?.[id];
      const status = r ? (r.ok ? `✓ ${(r.ms / 1000).toFixed(1)}s` : r.timeout ? '⌛' : '✗') : '…';
      const team = this.#teamOf(id);
      return h('div', { class: `bb3d-duelrow${r ? (r.ok ? ' ok' : ' bad') : ''}`, style: `--tc:${team?.color ?? '#555'}` },
        h('span', { class: 'role', text: ROLE_ICON[q.roles[id]] ?? '' }),
        h('b', { text: id === this.me.id ? `${this.#nameOf(id)} (kamu)` : this.#nameOf(id) }),
        h('small', { text: q.roles[id] }),
        h('span', { class: 'st', text: status }));
    });
    const left = Math.max(0, Math.ceil((q.deadline - Date.now()) / 1000));
    const extra = [];
    if (this.role === 'host') {
      extra.push(h('p', { class: 'bb3d-duelq', text: q.text }));
      const key = q.key ? (q.key.type === 'pg' ? q.key.options[q.key.correct] : q.key.answers.join(' / ')) : q.keyText;
      if (key) extra.push(h('p', { class: 'bb3d-duelkey', text: `Kunci: ${key}` }));
    } else if (q.keyText && !q.to.includes(this.me.id)) {
      extra.push(h('p', { class: 'bb3d-duelkey', text: `Jawaban: ${q.keyText}` }));
    }
    this.duel.replaceChildren(h('div', { class: 'bb3d-duelhead' }, h('span', { text: q.results ? 'Hasil' : 'Sedang menjawab' }), this.duelTime = h('b', { text: q.results ? '' : `${left}s` })), ...rows, ...extra);
  }

  #tickTimers() {
    if (this.pausedRemote || this.paused) {
      if (this.pauseStart == null) this.pauseStart = Date.now();
      return;
    }
    if (this.pauseStart != null) {
      const d = Date.now() - this.pauseStart;
      this.pauseStart = null;
      if (this.currentQ) this.currentQ.deadline += d;
    }
    const q = this.currentQ;
    if (!q || q.results) return;
    const left = (q.deadline - Date.now()) / 1000;
    if (this.duelTime) this.duelTime.textContent = `${Math.max(0, Math.ceil(left))}s`;
    if (this.myQ && this.myQ.qid === q.qid && this.ui.pending) {
      this.ui.timer(left / q.time);
      if (left <= 0) this.ui.choose(TIMEOUT);
    }
  }

  // ================= jeda =================

  togglePause() {
    if (this.role !== 'host') return;
    this.cmd('pause', !this.paused);
  }

  setPausedLocal(p) {
    this.paused = p;
    this.ui.setPaused(p);
  }

  #setPausedRemote(p) {
    this.pausedRemote = p;
    this.paused = p;
    this.ui.setPaused(p);
    this.ui.pausedScreen.querySelector('button').style.display = 'none';
    this.ui.pausedScreen.querySelector('h2').textContent = p ? 'Dijeda guru' : 'Jeda';
  }

  // ================= akhir =================

  async #end(r) {
    const w = (s) => this.clock.wait(s);
    const mine = r.players.find((p) => p.id === this.me.id);
    const iWon = mine && r.winner === mine.team;
    this.setCam('wide', 1);
    this.boardMsg = r.winnerName ? `${r.winnerName.toUpperCase()} MENANG!` : 'SERI!';
    this.ui.say(r.winnerName ? `${r.winnerName} MENANG!` : 'SERI!', 'big', `${r.score.A} - ${r.score.B}`);
    this.sound.organ(this.role === 'host' || iWon || !r.winner ? 'win' : 'lose');
    this.sound.cheer(1, 5);
    this.stadium.crowd.cheer(1);
    for (let i = 0; i < 8; i++) this.fx.launch(new THREE.Vector3(rand(-60, 60), 3, -WALL_R - 10), rand(50, 70));
    this.fx.confetti(new THREE.Vector3(0, 8, -8), 400, 18);
    await w(3);
    const mvp = new Set(r.mvp);
    const rows = r.players.map((p, i) => h('tr', { class: `${p.id === this.me.id ? 'me' : ''}${mvp.has(p.id) ? ' mvp' : ''}` },
      ...[i + 1, `${mvp.has(p.id) ? '⭐ ' : ''}${p.name}`, p.teamName, `${p.correct}/${p.answered}`, p.hits, p.homeRuns, p.runs, p.strikeoutsWon, p.catches, p.points].map((v) => h('td', { text: String(v) }))));
    this.endStatus = h('p', { class: 'bb3d-status', text: '' });
    this.endPanel.replaceChildren(...[
      h('p', { class: 'bb3d-kicker', text: 'Pertandingan selesai' }),
      h('h2', { class: 'win', text: r.winnerName ? `🏆 ${r.winnerName} Menang!` : 'Seri!' }),
      h('p', { class: 'bb3d-final', text: `${r.teams[0].name} ${r.score.A} - ${r.score.B} ${r.teams[1].name}` }),
      mine ? h('p', { class: 'bb3d-mine', text: `Poinmu: ${mine.points} · benar ${mine.correct}/${mine.answered} · ${mine.hits} hit` }) : null,
      h('div', { class: 'bb3d-tablewrap' }, h('table', { class: 'bb3d-table' },
        h('thead', {}, h('tr', {}, ...['#', 'Nama', 'Tim', 'Benar', 'Hit', 'HR', 'Run', 'Strike out', 'Tangkap', 'Poin'].map((t) => h('th', { text: t })))),
        h('tbody', {}, ...rows))),
      this.endStatus,
      this.role === 'host' ? h('div', { class: 'bb3d-endactions' }, h('button', { class: 'bb3d-btn', type: 'button', text: '🔁 Kembali ke Lobi', onclick: () => this.cmd('lobby') })) : null,
    ].filter(Boolean));
    this.endScreenPvp.classList.add('on');
  }

  setEndStatus(text, error = false) {
    if (!this.endStatus) return;
    this.endStatus.textContent = text;
    this.endStatus.classList.toggle('error', error);
  }

  destroy() {
    clearInterval(this.timerId);
    clearInterval(this.hiTimer);
    this.t?.leave();
    super.destroy();
  }
}
