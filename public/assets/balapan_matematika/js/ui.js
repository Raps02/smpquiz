// Komponen tampilan bersama: lintasan, stopwatch, hasil, konfeti, suara.
const $ = (s, el = document) => el.querySelector(s);
const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

function fmtTime(ms) {
  if (ms === null || ms === undefined || ms < 0) ms = 0;
  const m = Math.floor(ms / 60000);
  const s = Math.floor((ms % 60000) / 1000);
  const t = Math.floor((ms % 1000) / 100);
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}.${t}`;
}

// ---------- Lintasan balapan ----------
// Jalur tetap per pemain (urut bergabung), posisi mobil = progres soal yang sudah dijawab.
class Track {
  constructor(el, { compact = false } = {}) {
    this.el = el;
    this.el.classList.add('track');
    if (compact) this.el.classList.add('compact');
    this.lanes = new Map();
    this.order = [];
  }

  update(state, myId) {
    const players = state.players;
    // Urutan jalur mengikuti urutan pertama kali terlihat (agar mobil tidak "lompat" jalur)
    for (const p of players) if (!this.order.includes(p.id)) this.order.push(p.id);
    this.order = this.order.filter((id) => players.some((p) => p.id === id));
    // Pemain sendiri selalu di jalur paling atas
    if (myId && this.order.includes(myId)) this.order = [myId, ...this.order.filter((id) => id !== myId)];

    for (const [id, lane] of this.lanes) if (!this.order.includes(id)) { lane.remove(); this.lanes.delete(id); }

    this.order.forEach((id, i) => {
      const p = players.find((x) => x.id === id);
      let lane = this.lanes.get(id);
      if (!lane) {
        lane = document.createElement('div');
        lane.className = 'lane';
        lane.innerHTML = `
          <div class="lane-start"></div><div class="lane-finish"></div>
          <div class="car" style="--p:${p.progress};transition:none">
            <div class="plate"><span class="rank"></span><span class="pname"></span><span class="ppts"></span></div>
            ${carSVG(p.car, p.car + 1)}
          </div>`;
        this.lanes.set(id, lane);
        // Mobil baru langsung tampil di posisinya (tanpa meluncur dari start saat halaman dimuat).
        const fresh = lane.querySelector('.car');
        requestAnimationFrame(() => requestAnimationFrame(() => { fresh.style.transition = ''; }));
      }
      if (this.el.children[i] !== lane) this.el.insertBefore(lane, this.el.children[i] || null);
      const car = lane.querySelector('.car');
      const prev = Number(car.style.getPropertyValue('--p'));
      if (p.progress > prev) {
        car.classList.remove('moving');
        void car.offsetWidth;
        car.classList.add('moving');
      }
      car.style.setProperty('--p', p.progress);
      car.classList.toggle('pl-left', p.progress < 0.2);
      car.classList.toggle('pl-right', p.progress > 0.8);
      lane.classList.toggle('me', id === myId);
      lane.classList.toggle('offline', p.connected === false);
      lane.classList.toggle('done', p.finished);
      $('.rank', car).textContent = state.status === 'lobby' ? '' : `#${p.rank}`;
      $('.pname', car).textContent = p.name;
      $('.ppts', car).textContent = state.status === 'lobby' ? '' : `${p.points} poin`;
    });
  }
}

// ---------- Papan peringkat & hasil ----------
function leaderboardHTML(state, myId) {
  return `<table class="board">
    <thead><tr><th>#</th><th>Murid</th><th>Benar</th><th>Poin</th><th>Waktu</th></tr></thead>
    <tbody>${state.players.map((p) => `
      <tr class="${p.id === myId ? 'me' : ''} ${p.finished ? '' : 'dnf'}">
        <td><b>${p.rank}</b></td>
        <td class="who"><span class="dot" style="background:${carColor(p.car)}"></span>${esc(p.name)}</td>
        <td>${p.correct}/${state.total}</td>
        <td><b>${p.points}</b></td>
        <td>${p.finished ? fmtTime(p.finishMs) : `<span class="muted">${state.status === 'finished' ? 'tidak finis' : `soal ${Math.min(p.index + 1, state.total)}/${state.total}`}</span>`}</td>
      </tr>`).join('')}</tbody></table>`;
}

function podiumHTML(state) {
  const top = state.players.slice(0, 3);
  const slot = (p, place) => p ? `
    <div class="podium-slot place-${place}">
      <div class="podium-car">${carSVG(p.car, p.car + 1)}</div>
      <div class="podium-name">${esc(p.name)}</div>
      <div class="podium-meta">${p.points} poin · ${p.finished ? fmtTime(p.finishMs) : '—'}</div>
      <div class="podium-block"><span>${place}</span></div>
    </div>` : '<div class="podium-slot empty"></div>';
  return `<div class="podium">${slot(top[1], 2)}${slot(top[0], 1)}${slot(top[2], 3)}</div>`;
}

function statsHTML(state) {
  const ps = state.players;
  const total = ps.length * state.total || 1;
  const correct = ps.reduce((a, p) => a + p.correct, 0);
  const fin = ps.filter((p) => p.finished);
  const avg = fin.length ? fin.reduce((a, p) => a + p.finishMs, 0) / fin.length : 0;
  const fastest = fin.slice().sort((a, b) => a.finishMs - b.finishMs)[0];
  return `<div class="stats">
    <div class="stat"><b>${ps.length}</b><span>Pemain</span></div>
    <div class="stat"><b>${Math.round((correct / total) * 100)}%</b><span>Jawaban benar</span></div>
    <div class="stat"><b>${fmtTime(avg)}</b><span>Rata-rata waktu</span></div>
    <div class="stat"><b>${fastest ? esc(fastest.name) : '—'}</b><span>Finis tercepat</span></div>
  </div>`;
}

// ---------- Konfeti ----------
function confetti(duration = 3500) {
  const c = document.createElement('canvas');
  c.className = 'confetti';
  document.body.appendChild(c);
  const ctx = c.getContext('2d');
  const resize = () => { c.width = innerWidth; c.height = innerHeight; };
  resize();
  const colors = ['#ff5d73', '#ffd23f', '#06d6a0', '#3a86ff', '#9b5de5', '#ff9f1c'];
  const parts = Array.from({ length: 160 }, () => ({
    x: Math.random() * c.width, y: -20 - Math.random() * c.height * 0.5,
    vx: (Math.random() - 0.5) * 4, vy: 2 + Math.random() * 4,
    r: 4 + Math.random() * 6, a: Math.random() * 6, va: (Math.random() - 0.5) * 0.3,
    col: colors[Math.floor(Math.random() * colors.length)],
  }));
  const end = performance.now() + duration;
  (function frame(t) {
    ctx.clearRect(0, 0, c.width, c.height);
    for (const p of parts) {
      p.x += p.vx; p.y += p.vy; p.a += p.va;
      ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.a);
      ctx.fillStyle = p.col; ctx.fillRect(-p.r / 2, -p.r / 4, p.r, p.r / 2);
      ctx.restore();
    }
    if (t < end) requestAnimationFrame(frame); else c.remove();
  })(performance.now());
}

// ---------- Suara (dibuat langsung, tanpa file audio) ----------
const Sound = {
  ctx: null,
  // localStorage bisa diblokir (mode privat): suara tetap jalan, hanya pilihannya tidak diingat.
  muted: (() => { try { return localStorage.getItem('mr-muted') === '1'; } catch (e) { return false; } })(),
  tone(freq, dur, type = 'sine', when = 0, vol = 0.18) {
    if (this.muted) return;
    try {
      this.ctx = this.ctx || new (window.AudioContext || window.webkitAudioContext)();
      const o = this.ctx.createOscillator();
      const g = this.ctx.createGain();
      const t = this.ctx.currentTime + when;
      o.type = type; o.frequency.setValueAtTime(freq, t);
      g.gain.setValueAtTime(vol, t);
      g.gain.exponentialRampToValueAtTime(0.001, t + dur);
      o.connect(g); g.connect(this.ctx.destination);
      o.start(t); o.stop(t + dur);
    } catch (e) { /* abaikan */ }
  },
  correct() { this.tone(660, 0.12, 'triangle'); this.tone(990, 0.18, 'triangle', 0.1); },
  wrong() { this.tone(180, 0.25, 'sawtooth', 0, 0.12); },
  beep() { this.tone(520, 0.15, 'square', 0, 0.1); },
  go() { this.tone(880, 0.35, 'square', 0, 0.12); },
  finish() { [523, 659, 784, 1047].forEach((f, i) => this.tone(f, 0.25, 'triangle', i * 0.12)); },
  toggle() {
    this.muted = !this.muted;
    try { localStorage.setItem('mr-muted', this.muted ? '1' : '0'); } catch (e) { /* abaikan */ }
    return this.muted;
  },
};

function bindMute(btn) {
  const paint = () => { btn.textContent = Sound.muted ? '🔇' : '🔊'; };
  paint();
  btn.addEventListener('click', () => { Sound.toggle(); paint(); });
}

// Hitung mundur 3-2-1-GO di tengah layar
function runCountdown(net, startAt, onGo) {
  let el = $('#countdown');
  if (!el) {
    el = document.createElement('div');
    el.id = 'countdown';
    document.body.appendChild(el);
  }
  let last = null;
  const tick = () => {
    const left = startAt - net.now();
    if (left <= 0) {
      el.textContent = 'GO!';
      el.className = 'show go';
      if (last !== 'go') Sound.go();
      setTimeout(() => { el.className = ''; }, 700);
      onGo && onGo();
      return;
    }
    const n = Math.ceil(left / 1000);
    const label = n > 3 ? 'Siap…' : String(n);
    if (label !== last) {
      el.textContent = label;
      el.className = '';
      void el.offsetWidth;
      el.className = 'show';
      if (n <= 3) Sound.beep();
      last = label;
    }
    requestAnimationFrame(tick);
  };
  tick();
}
