/**
 * PeekClient — sisi murid untuk Layar Monitor Guru (game solo).
 *
 * - Heartbeat setiap 4 detik ke /game/{room}/peek-status (status online di monitor guru).
 * - Bila guru memilih "Intip" murid ini, layar game (elemen <canvas> terbesar) ditangkap
 *   sebagai JPEG kecil (lebar maks 400px) hingga ±5 fps (frame berikutnya dikirim begitu frame
 *   sebelumnya selesai terkirim, jadi otomatis melambat di koneksi lemah) dan dikirim ke server, hanya selama
 *   guru masih mengintip. Murid diberi tanda "Guru sedang melihat layarmu".
 * - Event QuizControlEvent 'peek_request' (Reverb) mempercepat mulai/berhenti; polling tetap
 *   menjadi cadangan bila WebSocket tidak tersedia.
 */
(function (global) {
  'use strict';

  const STATUS_INTERVAL_MS = 4000;
  const FRAME_INTERVAL_MS = 200;   // jeda minimum antar frame (≈5 fps)
  const MAX_WIDTH = 400;
  const JPEG_QUALITY = 0.5;

  function PeekClient(opts) {
    this.roomCode = opts.roomCode;
    this.csrf = opts.csrf || '';
    this.participantId = opts.participantId ? String(opts.participantId) : null;
    this.streaming = false;
    this.frameTimer = null;
    this.statusTimer = null;
    this.uploading = false;
    this.badge = null;
    this.buffer = document.createElement('canvas');
  }

  PeekClient.prototype.start = function () {
    this.checkStatus();
    this.statusTimer = setInterval(() => this.checkStatus(), STATUS_INTERVAL_MS);
    this.waitForEcho();
  };

  PeekClient.prototype.checkStatus = function () {
    return fetch('/game/' + encodeURIComponent(this.roomCode) + '/peek-status', {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
      cache: 'no-store'
    })
      .then((res) => (res.ok ? res.json() : null))
      .then((data) => { if (data) this.setStreaming(!!data.peek); })
      .catch(() => {});
  };

  PeekClient.prototype.waitForEcho = function () {
    const started = Date.now();
    const tryJoin = () => {
      if (global.Echo && typeof global.Echo.join === 'function') {
        try {
          global.Echo.join('game.' + this.roomCode).listen('.QuizControlEvent', (e) => {
            if (!e || e.action !== 'peek_request') return;
            const target = e.payload ? e.payload.participant_id : null;
            this.setStreaming(target !== null && target !== undefined && String(target) === this.participantId);
          });
        } catch (err) { /* polling tetap berjalan */ }
        return;
      }
      if (Date.now() - started < 20000) setTimeout(tryJoin, 300);
    };
    tryJoin();
  };

  PeekClient.prototype.setStreaming = function (on) {
    if (on === this.streaming) return;
    this.streaming = on;
    this.showBadge(on);
    clearTimeout(this.frameTimer);
    if (on) this.sendFrame();
  };

  PeekClient.prototype.showBadge = function (on) {
    if (!this.badge) {
      const b = document.createElement('div');
      b.setAttribute('role', 'status');
      b.style.cssText = 'position:fixed;left:50%;top:8px;transform:translateX(-50%);z-index:2147483000;background:rgba(245,158,11,.95);color:#0f172a;font:800 12px system-ui,sans-serif;padding:5px 12px;border-radius:999px;box-shadow:0 4px 14px rgba(0,0,0,.35);pointer-events:none;display:none';
      b.textContent = '👁 Guru sedang melihat layarmu';
      document.body.appendChild(b);
      this.badge = b;
    }
    this.badge.style.display = on ? 'block' : 'none';
  };

  /** Canvas game = canvas terlihat dengan area terbesar. */
  PeekClient.prototype.findGameCanvas = function () {
    let best = null;
    let bestArea = 0;
    document.querySelectorAll('canvas').forEach((c) => {
      const r = c.getBoundingClientRect();
      const visible = r.width > 40 && r.height > 40 && getComputedStyle(c).visibility !== 'hidden';
      const area = r.width * r.height;
      if (visible && area > bestArea && c.width > 0 && c.height > 0) { best = c; bestArea = area; }
    });
    return best;
  };

  PeekClient.prototype.capture = function () {
    // Game yang papannya dari elemen HTML (bukan kanvas) bisa menyediakan penggambar sendiri:
    // window.qmPeekCapture(canvasTujuan, lebarMaks) → true bila berhasil menggambar.
    if (typeof global.qmPeekCapture === 'function') {
      try {
        if (global.qmPeekCapture(this.buffer, MAX_WIDTH)) {
          return { image: this.buffer.toDataURL('image/jpeg', JPEG_QUALITY), width: this.buffer.width, height: this.buffer.height, note: null };
        }
      } catch (err) { /* lanjut ke kanvas biasa */ }
    }
    const src = this.findGameCanvas();
    if (!src) return { image: null, note: 'Game ini tidak menampilkan kanvas yang bisa ditangkap.' };
    const scale = Math.min(1, MAX_WIDTH / src.width);
    const w = Math.max(1, Math.round(src.width * scale));
    const h = Math.max(1, Math.round(src.height * scale));
    this.buffer.width = w;
    this.buffer.height = h;
    const ctx = this.buffer.getContext('2d');
    try {
      ctx.fillStyle = '#0f172a';
      ctx.fillRect(0, 0, w, h);
      ctx.drawImage(src, 0, 0, w, h);
      return { image: this.buffer.toDataURL('image/jpeg', JPEG_QUALITY), width: w, height: h, note: null };
    } catch (err) {
      // Kanvas "tainted" (gambar lintas domain) atau WebGL tanpa preserveDrawingBuffer
      return { image: null, note: 'Layar game tidak dapat ditangkap di perangkat ini.' };
    }
  };

  PeekClient.prototype.sendFrame = function () {
    if (!this.streaming || this.uploading) return;
    if (document.hidden) { this.scheduleNext(1000); return; }   // tab tidak aktif: cek lagi nanti
    this.uploading = true;
    this.frameStartedAt = Date.now();
    // Tangkap di dalam frame animasi (setelah game menggambar): kanvas WebGL masih berisi gambar.
    let done = false;
    const go = () => { if (done) return; done = true; this.upload(this.capture()); };
    requestAnimationFrame(go);
    setTimeout(go, 400); // cadangan bila frame animasi tertahan
  };

  PeekClient.prototype.upload = function (shot) {
    fetch('/game/' + encodeURIComponent(this.roomCode) + '/peek-frame', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': this.csrf,
        'X-Requested-With': 'XMLHttpRequest'
      },
      credentials: 'same-origin',
      body: JSON.stringify(shot)
    })
      .then((res) => {
        // Server sibuk / dibatasi: mundur sebentar agar tidak membanjiri server.
        if (!res.ok) { this.backoffMs = res.status === 429 ? 3000 : 1500; return null; }
        this.backoffMs = 0;
        return res.json();
      })
      .then((data) => { if (data && data.peek === false) this.setStreaming(false); })
      .catch(() => { this.backoffMs = 1500; })
      .finally(() => {
        this.uploading = false;
        // Rantai frame: kirim berikutnya segera setelah yang ini selesai (min. FRAME_INTERVAL_MS).
        const wait = this.backoffMs || Math.max(0, FRAME_INTERVAL_MS - (Date.now() - this.frameStartedAt));
        this.scheduleNext(wait);
      });
  };

  PeekClient.prototype.scheduleNext = function (delay) {
    clearTimeout(this.frameTimer);
    if (!this.streaming) return;
    this.frameTimer = setTimeout(() => this.sendFrame(), delay);
  };

  global.PeekClient = PeekClient;
})(window);
