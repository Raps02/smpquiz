// Logika PvP kelompok yang berjalan di browser guru (layar utama). Guru memegang kunci jawaban,
// menilai semua jawaban, menentukan hasil, lalu menyiarkan peristiwa ke semua siswa.
import { shuffle } from '../util.js';
import { isianMatches } from '../questions.js';

export const TEAMS = [
  { id: 'A', name: 'Tim Biru', color: '#2f6fd6', kit: { jersey: 0x2f6fd6, cap: 0x1d3f8f } },
  { id: 'B', name: 'Tim Merah', color: '#d2394a', kit: { jersey: 0xd2394a, cap: 0x8f1d2b } },
];

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

export class PvpHost {
  /**
   * @param {object} o
   * @param o.transport  saluran realtime
   * @param o.view       PvpGame di layar guru (menampilkan peristiwa yang sama)
   * @param o.questions  soal ternormalisasi (dengan kunci)
   */
  constructor({ transport, view, questions, cfg, onFinish, lockedTeams = false }) {
    this.lockedTeams = lockedTeams;
    this.t = transport;
    this.view = view;
    this.questions = questions;
    this.cfg = { innings: 3, questionTime: 20, catchTime: 8, battersPerHalf: 0, ...cfg };
    this.onFinish = onFinish;
    this.seq = 0;
    this.phase = 'lobby';
    this.teams = TEAMS.map((t) => ({ ...t, members: [], next: 0, nextDef: 0 }));
    this.stats = new Map();
    this.pending = new Map(); // qid -> { want:Set, got:Map, resolve }
    this.swingWait = null;
    this.paused = false;
    this.queue = [];

    transport.onMembers((list) => this.#members(list));
    transport.on('ans', (d, from) => this.#answer(d, from));
    transport.on('swing', (d, from) => {
      if (this.swingWait && this.swingWait.sid === d.sid && this.swingWait.batter === from) this.swingWait.resolve(d);
    });
    transport.on('hi', () => this.broadcastState());
  }

  // ---------------- lobi ----------------

  students() {
    return [...this.t.members.values()].filter((m) => m.role !== 'host' && m.id !== this.t.me.id);
  }

  #members(list) {
    const online = new Set(list.map((m) => m.id));
    if (this.lockedTeams) this.#assignByGroup();
    for (const s of this.students()) {
      if (!this.teams.some((t) => t.members.includes(s.id))) {
        // Siswa baru (juga yang telat masuk) masuk ke tim yang lebih sedikit.
        const t = this.teams[0].members.length <= this.teams[1].members.length ? this.teams[0] : this.teams[1];
        t.members.push(s.id);
      }
    }
    if (this.phase === 'lobby') {
      // Di lobi, siswa yang keluar dihapus dari tim.
      for (const t of this.teams) t.members = t.members.filter((id) => online.has(id));
    }
    this.online = online;
    this.broadcastState();
  }

  /**
   * QuizMaster: tim mengikuti kelompok yang dibagi guru. Kelompok di arena ini diurutkan,
   * lalu bergantian masuk Tim Biru / Tim Merah (1 → Biru, 2 → Merah, 3 → Biru, ...).
   * Murid tanpa kelompok masuk ke tim yang lebih sedikit (ditangani di #members).
   */
  #assignByGroup() {
    const groups = [...new Set(this.students().map((s) => s.team).filter((n) => n > 0))].sort((a, b) => a - b);
    this.groupSide = this.groupSide ?? new Map();
    for (const g of groups) if (!this.groupSide.has(g)) this.groupSide.set(g, this.groupSide.size % 2);
    for (const s of this.students()) {
      if (!(s.team > 0) || this.teams.some((t) => t.members.includes(s.id))) continue;
      this.teams[this.groupSide.get(s.team)].members.push(s.id);
    }
    // Nama tim menyebut kelompoknya, mis. "Tim Biru (Kel. 1)".
    for (const [i, t] of this.teams.entries()) {
      const mine = [...this.groupSide].filter(([, side]) => side === i).map(([g]) => g);
      t.name = TEAMS[i].name + (mine.length ? ` (Kel. ${mine.join(' & ')})` : '');
    }
  }

  /** Nomor kelompok asli seorang murid (untuk disimpan ke server). */
  groupOf(id) {
    return this.t.members.get(id)?.team ?? this.knownGroups?.get(id) ?? 0;
  }

  nameOf(id) {
    return this.t.members.get(id)?.name ?? this.knownNames?.get(id) ?? 'Siswa';
  }

  shuffleTeams() {
    if (this.lockedTeams) return;
    const ids = shuffle(this.students().map((s) => s.id));
    this.teams[0].members = ids.filter((_, i) => i % 2 === 0);
    this.teams[1].members = ids.filter((_, i) => i % 2 === 1);
    this.broadcastState();
  }

  moveMember(id) {
    if (this.lockedTeams) return;
    const from = this.teams.find((t) => t.members.includes(id));
    const to = this.teams.find((t) => t !== from);
    if (!from) return;
    from.members = from.members.filter((x) => x !== id);
    to.members.push(id);
    this.broadcastState();
  }

  canStart() {
    return this.phase === 'lobby' && this.teams.every((t) => t.members.length >= 1) && this.questions.length > 0;
  }

  // ---------------- siaran ----------------

  snapshot() {
    return {
      phase: this.phase,
      innings: this.cfg.innings,
      inning: this.inning ?? 1,
      batTeam: this.batTeam?.id ?? 'A',
      outs: this.outs ?? 0,
      strikes: this.strikes ?? 0,
      score: { A: this.teams[0].runs ?? 0, B: this.teams[1].runs ?? 0 },
      bases: this.bases ?? [null, null, null, null],
      batter: this.batter ?? null,
      pitcher: this.pitcher ?? null,
      teams: this.teams.map((t) => ({ id: t.id, name: t.name, color: t.color, members: t.members.map((id) => ({ id, name: this.nameOf(id), online: this.online?.has(id) ?? true })) })),
      questionTime: this.cfg.questionTime,
    };
  }

  broadcastState() {
    const s = this.snapshot();
    this.t.send('state', s);
    this.view.applyState(s);
  }

  /** Peristiwa berurutan (animasi). Dikirim ke siswa dan dimainkan juga di layar guru. */
  emit(e) {
    const msg = { seq: ++this.seq, e };
    this.t.send('ev', msg);
    return this.view.enqueue(e);
  }

  // ---------------- soal ----------------

  #nextQuestion() {
    if (!this.qQueue?.length) this.qQueue = shuffle(this.questions);
    return this.qQueue.shift();
  }

  /** Kirim soal ke beberapa siswa dan kumpulkan jawabannya. */
  async ask(q, roles, time) {
    const qid = `q${++this.qn}`;
    const to = Object.keys(roles);
    const pub = { qid, to, roles, type: q.type, text: q.text, options: q.options ?? null, image: q.image ?? null, time };
    this.t.send('q', pub);
    this.view.showQuestion(pub, q);
    const got = new Map();
    const want = new Set(to.filter((id) => this.online?.has(id)));
    const done = new Promise((resolve) => {
      this.pending.set(qid, { to, want, got, q, resolve });
      if (!want.size) resolve();
    });
    let deadline = Date.now() + (time + 1.5) * 1000;
    while (Date.now() < deadline && this.pending.has(qid) && got.size < want.size) {
      await Promise.race([done, sleep(200)]);
      if (this.paused) {
        const t0 = Date.now();
        await this.#holdWhilePaused();
        deadline += Date.now() - t0; // waktu jeda tidak dihitung
      }
    }
    this.pending.delete(qid);
    const results = {};
    for (const id of to) {
      const a = got.get(id);
      results[id] = a ? { ok: a.ok, ms: a.ms, answer: a.answer } : { ok: false, ms: null, timeout: true };
      const st = this.#stat(id);
      st.answered++;
      if (a?.ok) st.correct++;
    }
    const key = q.type === 'pg' ? q.options[q.correct] : q.answers[0];
    const res = { qid, results, key };
    this.t.send('qres', res);
    this.view.showResult(res);
    return results;
  }

  #answer({ qid, value, ms }, from) {
    const p = this.pending.get(qid);
    if (!p || p.got.has(from) || !p.to.includes(from)) return;
    p.want.add(from); // siswa yang tadi offline lalu kembali tetap boleh menjawab
    const q = p.q;
    const ok = q.type === 'pg' ? Number(value) === q.correct : isianMatches(String(value ?? ''), q.answers);
    const limit = (this.lastAskTime ?? this.cfg.questionTime) * 1000;
    const answer = q.type === 'pg' ? q.options[Number(value)] ?? '' : String(value ?? '').slice(0, 80);
    p.got.set(from, { ok, ms: Math.max(200, Math.min(Number(ms) || limit, limit)), answer });
    if (p.got.size >= p.want.size) p.resolve();
  }

  #stat(id) {
    if (!this.stats.has(id)) {
      this.stats.set(id, { id, answered: 0, correct: 0, hits: 0, homeRuns: 0, runs: 0, rbi: 0, strikeoutsWon: 0, strikesWon: 0, catches: 0, atBats: 0 });
    }
    return this.stats.get(id);
  }

  // ---------------- alur ----------------

  async #holdWhilePaused() {
    while (this.paused) await sleep(200);
  }

  async wait(ms) {
    const end = Date.now() + ms;
    while (Date.now() < end) {
      await sleep(Math.min(200, end - Date.now()));
      if (this.paused) await this.#holdWhilePaused();
    }
  }

  setPaused(p) {
    this.paused = p;
    this.t.send('pause', { paused: p });
  }

  #pick(team, key) {
    // Pilih anggota berikutnya yang masih online (bergiliran).
    const n = team.members.length;
    for (let k = 0; k < n; k++) {
      const id = team.members[team[key] % n];
      team[key]++;
      if (this.online?.has(id)) return id;
    }
    return team.members[(team[key]++) % n] ?? null;
  }

  async start() {
    if (!this.canStart()) return;
    this.knownNames = new Map(this.students().map((s) => [s.id, s.name]));
    this.knownGroups = new Map(this.students().map((s) => [s.id, s.team ?? 0]));
    this.phase = 'play';
    this.qn = 0;
    this.startedAt = Date.now();
    for (const t of this.teams) {
      t.runs = 0;
      t.members = shuffle(t.members);
      t.next = 0;
      t.nextDef = 0;
      for (const id of t.members) this.#stat(id);
    }
    this.broadcastState();
    try {
      await this.emit({ kind: 'intro', teams: this.teams.map((t) => t.name) });
      for (this.inning = 1; this.inning <= this.cfg.innings; this.inning++) {
        for (const [bat, field] of [[this.teams[0], this.teams[1]], [this.teams[1], this.teams[0]]]) {
          await this.#half(bat, field);
        }
      }
      await this.#finish();
    } catch (err) {
      console.error('[baseball3d pvp]', err);
    }
  }

  async #half(bat, field) {
    this.batTeam = bat;
    this.fieldTeam = field;
    this.outs = 0;
    this.strikes = 0;
    this.bases = [null, null, null, null];
    this.batter = null;
    this.pitcher = null;
    this.broadcastState();
    await this.emit({ kind: 'half', inning: this.inning, bat: bat.id, field: field.id, batName: bat.name, fieldName: field.name });
    const limit = this.cfg.battersPerHalf > 0 ? this.cfg.battersPerHalf : Math.max(3, bat.members.length);
    let used = 0;
    while (this.outs < 3 && used < limit) {
      await this.#atBat(bat, field);
      used++;
    }
    const why = this.outs >= 3 ? '3 OUT!' : 'GANTI GILIRAN';
    await this.emit({ kind: 'say', text: why, sub: `${field.name} gantian memukul`, kindClass: '' });
    await this.wait(1800);
  }

  async #atBat(bat, field) {
    const batter = this.#pick(bat, 'next');
    const pitcher = this.#pick(field, 'nextDef');
    this.batter = batter;
    this.pitcher = pitcher;
    this.strikes = 0;
    this.#stat(batter).atBats++;
    this.broadcastState();
    await this.emit({ kind: 'atbat', batter, pitcher, batterName: this.nameOf(batter), pitcherName: this.nameOf(pitcher), team: bat.id });
    while (true) {
      const q = this.#nextQuestion();
      this.lastAskTime = this.cfg.questionTime;
      const r = await this.ask(q, { [batter]: 'pemukul', [pitcher]: 'pitcher' }, this.cfg.questionTime);
      await this.wait(1500);
      const b = r[batter];
      const p = batter === pitcher ? { ok: false } : r[pitcher];
      const sid = `s${this.seq + 1}`;
      if (!b.ok || (p.ok && p.ms < b.ms)) {
        this.strikes++;
        const reason = !b.ok ? (b.timeout ? 'Waktu habis' : 'Jawaban pemukul salah') : 'Pitcher lebih cepat!';
        this.#stat(pitcher).strikesWon++;
        const out = this.strikes >= 3;
        if (out) {
          this.outs++;
          this.#stat(pitcher).strikeoutsWon++;
        }
        await this.emit({ kind: 'pitch', sid, outcome: 'strike', reason, strikes: this.strikes, out, outs: this.outs });
        this.broadcastState();
        if (out) {
          this.strikes = 0;
          this.batter = null;
          this.broadcastState();
          return;
        }
        continue;
      }
      // Pemukul berhak memukul: ayunan dengan timing di perangkat pemukul.
      const fast = b.ms < this.cfg.questionTime * 1000 * 0.35;
      const swingP = new Promise((resolve) => { this.swingWait = { sid, batter, resolve }; });
      const anim = this.emit({ kind: 'pitch', sid, outcome: 'swing', batter, fast });
      const swing = await Promise.race([swingP, sleep(15000).then(() => ({ auto: true, err: 0.3 }))]);
      this.swingWait = null;
      await anim;
      const tier = this.view.tierFrom(swing, fast);
      let bases = tier.bases;
      // Kesempatan tangkap untuk tim jaga (kecuali Home Run).
      let catcher = null;
      if (bases < 4) {
        catcher = this.#pick(field, 'nextDef');
        if (catcher === pitcher && field.members.length > 1) catcher = this.#pick(field, 'nextDef');
      }
      await this.emit({ kind: 'contact', sid, bases, spray: tier.spray, catchBy: catcher, catchName: catcher ? this.nameOf(catcher) : null, timingText: tier.timingText });
      let caught = false;
      if (catcher) {
        const q2 = this.#nextQuestion();
        this.lastAskTime = this.cfg.catchTime;
        const r2 = await this.ask(q2, { [catcher]: 'penangkap' }, this.cfg.catchTime);
        if (r2[catcher].ok) {
          bases -= 1;
          caught = true;
          this.#stat(catcher).catches++;
        }
        await this.wait(900);
      }
      // Hitung pergerakan pelari.
      const moves = [];
      let runs = 0;
      if (bases === 0) {
        this.outs++;
      } else {
        const st = this.#stat(batter);
        st.hits++;
        if (bases === 4) st.homeRuns++;
        const next = [null, null, null, null];
        for (let base = 3; base >= 1; base--) {
          const id = this.bases[base];
          if (!id) continue;
          const to = Math.min(4, base + bases);
          moves.push({ id, from: base, to });
          if (to === 4) { runs++; this.#stat(id).runs++; } else next[to] = id;
        }
        const bt = Math.min(4, bases);
        moves.push({ id: batter, from: 0, to: bt });
        if (bt === 4) { runs++; st.runs++; } else next[bt] = batter;
        st.rbi += runs;
        this.bases = next;
        bat.runs += runs;
      }
      await this.emit({ kind: 'play', sid, bases, spray: tier.spray, moves, caught, catchBy: catcher, catchName: catcher ? this.nameOf(catcher) : null, runs, score: { A: this.teams[0].runs, B: this.teams[1].runs }, outs: this.outs });
      this.batter = null;
      this.broadcastState();
      return;
    }
  }

  /** Kembali ke lobi untuk pertandingan baru (tim tetap). */
  reset() {
    this.phase = 'lobby';
    this.stats = new Map();
    this.inning = 1;
    this.outs = 0;
    this.strikes = 0;
    this.bases = [null, null, null, null];
    this.batter = null;
    this.pitcher = null;
    for (const t of this.teams) t.runs = 0;
    this.broadcastState();
  }

  points(st) {
    return st.correct * 10 + st.hits * 20 + st.homeRuns * 40 + st.runs * 30 + st.strikeoutsWon * 30 + st.strikesWon * 5 + st.catches * 30;
  }

  async #finish() {
    this.phase = 'end';
    const [A, B] = this.teams;
    const winner = A.runs === B.runs ? null : A.runs > B.runs ? A.id : B.id;
    const players = [...this.stats.values()].map((st) => {
      const team = this.teams.find((t) => t.members.includes(st.id));
      return { ...st, name: this.nameOf(st.id), team: team?.id ?? null, teamName: team?.name ?? '-', points: this.points(st), win: winner !== null && team?.id === winner, accuracy: st.answered ? Math.round((st.correct / st.answered) * 100) : 0 };
    }).sort((a, b) => b.points - a.points);
    const top = players[0]?.points ?? 0;
    const result = {
      winner, winnerName: winner ? this.teams.find((t) => t.id === winner).name : null,
      score: { A: A.runs, B: B.runs }, teams: this.teams.map((t) => ({ id: t.id, name: t.name })),
      mvp: players.filter((p) => p.points === top && top > 0).map((p) => p.id),
      players, innings: this.cfg.innings, durationSec: Math.round((Date.now() - this.startedAt) / 1000),
    };
    this.broadcastState();
    await this.emit({ kind: 'end', result });
    if (this.onFinish) {
      this.view.setEndStatus('Menyimpan skor…');
      try {
        const msg = await this.onFinish(result);
        this.view.setEndStatus(typeof msg === 'string' ? msg : 'Skor semua siswa tersimpan ✓');
      } catch (err) {
        this.view.setEndStatus(`Skor gagal disimpan: ${err.message || err}`, true);
      }
    }
  }
}
