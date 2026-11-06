// Semua suara dibuat langsung dengan Web Audio (tanpa file audio): pukulan, tangkapan,
// sorakan penonton, jingle organ stadion, kembang api, bunyi benar/salah.
export class Sound {
  constructor() {
    this.ctx = null;
    this.muted = false;
    this.crowdGain = null;
  }

  /** Harus dipanggil dari klik pengguna (aturan autoplay browser). */
  unlock() {
    if (this.ctx) {
      if (this.ctx.state === 'suspended') this.ctx.resume();
      return;
    }
    const AC = window.AudioContext || window.webkitAudioContext;
    if (!AC) return;
    this.ctx = new AC();
    this.master = this.ctx.createGain();
    this.master.gain.value = this.muted ? 0 : 0.8;
    this.master.connect(this.ctx.destination);
    this.noise = this.#noiseBuffer(2);
    this.#startCrowd();
  }

  setMuted(m) {
    this.muted = m;
    if (this.master) this.master.gain.setTargetAtTime(m ? 0 : 0.8, this.ctx.currentTime, 0.05);
  }

  #noiseBuffer(sec) {
    const buf = this.ctx.createBuffer(1, this.ctx.sampleRate * sec, this.ctx.sampleRate);
    const d = buf.getChannelData(0);
    for (let i = 0; i < d.length; i++) d[i] = Math.random() * 2 - 1;
    return buf;
  }

  #noise({ dur = 0.2, type = 'bandpass', freq = 1000, q = 1, gain = 0.5, attack = 0.005, at = 0, sweepTo = null }) {
    if (!this.ctx) return;
    const t = this.ctx.currentTime + at;
    const src = this.ctx.createBufferSource();
    src.buffer = this.noise;
    const f = this.ctx.createBiquadFilter();
    f.type = type;
    f.frequency.setValueAtTime(freq, t);
    if (sweepTo) f.frequency.exponentialRampToValueAtTime(sweepTo, t + dur);
    f.Q.value = q;
    const g = this.ctx.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(gain, t + attack);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    src.connect(f).connect(g).connect(this.master);
    src.start(t, Math.random());
    src.stop(t + dur + 0.05);
  }

  #tone({ freq = 440, dur = 0.2, type = 'sine', gain = 0.3, at = 0, slideTo = null, attack = 0.005 }) {
    if (!this.ctx) return;
    const t = this.ctx.currentTime + at;
    const o = this.ctx.createOscillator();
    o.type = type;
    o.frequency.setValueAtTime(freq, t);
    if (slideTo) o.frequency.exponentialRampToValueAtTime(slideTo, t + dur);
    const g = this.ctx.createGain();
    g.gain.setValueAtTime(0.0001, t);
    g.gain.exponentialRampToValueAtTime(gain, t + attack);
    g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
    o.connect(g).connect(this.master);
    o.start(t);
    o.stop(t + dur + 0.05);
  }

  #startCrowd() {
    const src = this.ctx.createBufferSource();
    src.buffer = this.noise;
    src.loop = true;
    const f = this.ctx.createBiquadFilter();
    f.type = 'bandpass';
    f.frequency.value = 700;
    f.Q.value = 0.6;
    this.crowdFilter = f;
    this.crowdGain = this.ctx.createGain();
    this.crowdGain.gain.value = 0.05;
    src.connect(f).connect(this.crowdGain).connect(this.master);
    src.start();
  }

  /** Sorakan penonton: level 0..1, lama dalam detik. */
  cheer(level = 0.6, dur = 2.5) {
    if (!this.ctx) return;
    const t = this.ctx.currentTime;
    const g = this.crowdGain.gain;
    g.cancelScheduledValues(t);
    g.setValueAtTime(g.value, t);
    g.linearRampToValueAtTime(0.05 + level * 0.45, t + 0.25);
    g.setTargetAtTime(0.05, t + dur, 0.8);
    this.crowdFilter.frequency.setTargetAtTime(900 + level * 600, t, 0.1);
    this.crowdFilter.frequency.setTargetAtTime(700, t + dur, 0.8);
    // Tepuk tangan acak.
    for (let i = 0; i < 25 * level; i++) this.#noise({ dur: 0.05, type: 'highpass', freq: 1500, gain: 0.05 * level, at: Math.random() * dur * 0.8 });
  }

  groan() {
    if (!this.ctx) return;
    this.#noise({ dur: 1.2, type: 'lowpass', freq: 500, sweepTo: 200, gain: 0.18, attack: 0.2 });
  }

  crack(power = 1) {
    this.#noise({ dur: 0.08, type: 'highpass', freq: 2500, gain: 0.9 * power, attack: 0.001 });
    this.#tone({ freq: 1800, slideTo: 600, dur: 0.12, type: 'triangle', gain: 0.5 * power, attack: 0.001 });
    this.#tone({ freq: 160, slideTo: 80, dur: 0.15, gain: 0.4 * power, attack: 0.001 });
  }

  mitt() {
    this.#noise({ dur: 0.07, type: 'lowpass', freq: 900, gain: 0.7, attack: 0.001 });
    this.#tone({ freq: 140, slideTo: 70, dur: 0.1, gain: 0.5, attack: 0.001 });
  }

  whoosh(dur = 0.4) {
    this.#noise({ dur, type: 'bandpass', freq: 400, sweepTo: 2500, q: 2, gain: 0.25, attack: dur * 0.6 });
  }

  thud() {
    this.#noise({ dur: 0.12, type: 'lowpass', freq: 300, gain: 0.4, attack: 0.002 });
  }

  strike() {
    this.#tone({ freq: 140, dur: 0.35, type: 'sawtooth', gain: 0.18 });
    this.#tone({ freq: 147, dur: 0.35, type: 'sawtooth', gain: 0.18 });
  }

  correct() {
    this.#tone({ freq: 880, dur: 0.12, type: 'triangle', gain: 0.3 });
    this.#tone({ freq: 1320, dur: 0.25, type: 'triangle', gain: 0.3, at: 0.1 });
  }

  wrong() {
    this.#tone({ freq: 220, dur: 0.18, type: 'square', gain: 0.12 });
    this.#tone({ freq: 165, dur: 0.3, type: 'square', gain: 0.12, at: 0.15 });
  }

  tick() {
    this.#tone({ freq: 1000, dur: 0.04, type: 'square', gain: 0.05 });
  }

  /** Jingle organ stadion (arpeggio "charge"). */
  organ(kind = 'charge') {
    const notes = kind === 'win'
      ? [[523, 0], [659, 0.15], [784, 0.3], [1047, 0.45], [784, 0.7], [1047, 0.85]]
      : kind === 'lose'
        ? [[392, 0], [370, 0.25], [349, 0.5], [330, 0.8]]
        : [[392, 0], [523, 0.15], [659, 0.3], [784, 0.45], [659, 0.7], [784, 0.85]];
    for (const [f, at] of notes) {
      this.#tone({ freq: f, dur: 0.22, type: 'square', gain: 0.07, at });
      this.#tone({ freq: f * 2, dur: 0.22, type: 'sine', gain: 0.05, at });
    }
  }

  firework(at = 0) {
    this.#tone({ freq: 300, slideTo: 1500, dur: 0.6, type: 'sine', gain: 0.04, at });
    this.#noise({ dur: 0.9, type: 'lowpass', freq: 1200, sweepTo: 150, gain: 0.5, attack: 0.002, at: at + 0.6 });
  }
}
