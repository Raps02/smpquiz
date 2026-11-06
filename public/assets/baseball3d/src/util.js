// Fungsi bantu kecil untuk animasi dan angka acak.
export const clamp = (v, a, b) => Math.max(a, Math.min(b, v));
export const lerp = (a, b, t) => a + (b - a) * t;
export const smooth = (t) => t * t * (3 - 2 * t);
export const easeOut = (t) => 1 - (1 - t) ** 3;
export const easeInOut = (t) => (t < 0.5 ? 4 * t * t * t : 1 - (-2 * t + 2) ** 3 / 2);
export const rand = (a, b) => a + Math.random() * (b - a);
export const pick = (arr) => arr[Math.floor(Math.random() * arr.length)];
export const shuffle = (arr) => {
  const a = [...arr];
  for (let i = a.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [a[i], a[j]] = [a[j], a[i]];
  }
  return a;
};

/** Interpolasi antar keyframe: keys = [[t, nilai], ...] terurut, dengan easing halus. */
export function keyframes(keys, t) {
  if (t <= keys[0][0]) return keys[0][1];
  for (let i = 1; i < keys.length; i++) {
    const [t1, v1] = keys[i];
    const [t0, v0] = keys[i - 1];
    if (t <= t1) return lerp(v0, v1, smooth((t - t0) / (t1 - t0)));
  }
  return keys[keys.length - 1][1];
}

/** Timer sederhana yang bisa ditunggu (await) dan mengikuti waktu game (pause/slow-motion). */
export class Clockwork {
  constructor() {
    this.time = 0;
    this.waits = [];
  }

  tick(dt) {
    this.time += dt;
    const due = this.waits.filter((w) => w.at <= this.time);
    this.waits = this.waits.filter((w) => w.at > this.time);
    for (const w of due) w.resolve();
  }

  wait(sec) {
    return new Promise((resolve) => this.waits.push({ at: this.time + sec, resolve }));
  }

  clear() {
    this.waits = [];
  }
}
