class SoundManager {
    constructor() { this.enabled = true; this.ctx = null; }

    init() {
        if (!this.ctx) {
            const A = window.AudioContext || window.webkitAudioContext;
            if (!A) return;
            this.ctx = new A();
        }
        if (this.ctx.state === 'suspended') this.ctx.resume();
    }

    tone(freq, type = 'sine', dur = 0.12, vol = 0.08, delay = 0) {
        if (!this.enabled) return;
        try {
            this.init();
            if (!this.ctx) return;
            const t = this.ctx.currentTime + delay;
            const o = this.ctx.createOscillator();
            const g = this.ctx.createGain();
            o.type = type;
            o.frequency.setValueAtTime(freq, t);
            g.gain.setValueAtTime(vol, t);
            g.gain.exponentialRampToValueAtTime(0.001, t + dur);
            o.connect(g); g.connect(this.ctx.destination);
            o.start(t); o.stop(t + dur);
        } catch (e) { /* audio opsional */ }
    }

    click()   { this.tone(440, 'sine', 0.06); }
    screw()   { this.tone(320, 'sawtooth', 0.14, 0.05); }
    pick()    { this.tone(520, 'triangle', 0.1); this.tone(700, 'triangle', 0.1, 0.06, 0.07); }
    place()   { this.tone(260, 'triangle', 0.15, 0.1); }
    correct() { this.tone(587, 'sine', 0.15); this.tone(880, 'sine', 0.25, 0.08, 0.12); }
    wrong()   { this.tone(170, 'square', 0.25, 0.05); }
    beep()    { this.tone(1000, 'square', 0.18, 0.04); }
}

const sounds = new SoundManager();
