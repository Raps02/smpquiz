/*
 * Klien game "Tebak Gambar RPG" (vanilla JS, tanpa dependensi).
 *
 * Klien HANYA menampilkan state dari server dan mengusulkan aksi (jalan, tebak, tinggalkan).
 *  - Gerak diprediksi lokal supaya terasa mulus; server tetap yang memutuskan dan klien menyesuaikan.
 *  - Gambar tebakan TIDAK dikirim utuh: tiap kotak diminta terpisah ke server dan baru diberikan
 *    kalau kotak itu sudah terbuka untuk kita.
 *  - Semua sprite & tile digambar sebagai piksel dengan skala kelipatan bulat -> selalu jernih.
 */
(function (global) {
  'use strict';

  var TS = 16;
  var DUR = 150; // ms per langkah
  var DIRS = { ArrowUp: 'up', w: 'up', W: 'up', ArrowDown: 'down', s: 'down', S: 'down',
    ArrowLeft: 'left', a: 'left', A: 'left', ArrowRight: 'right', d: 'right', D: 'right' };
  var VEC = { up: [0, -1], down: [0, 1], left: [-1, 0], right: [1, 0] };
  var VW = 20, VH = 12;   // jendela pandang (dalam tile): 320x192 piksel logis
  var BLOCK = { T: 1, '~': 1, '#': 1, '^': 1, w: 1, F: 1, r: 1, t: 1, b: 1 };
  var TID = { '.': 0, ',': 1, '=': 2, '~': 3, T: 4, '#': 5, '^': 6, D: 7, s: 9, f: 10, w: 11, F: 12, r: 13, B: 14, t: 15, g: 16, b: 17 };

  function mk(w, h) { var c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
  function px(c, x, y, w, h, col) { c.fillStyle = col; c.fillRect(x, y, w, h); }
  function disc(c, cx, cy, r, col) {
    c.fillStyle = col;
    for (var y = -r; y <= r; y++) for (var x = -r; x <= r; x++) if (x * x + y * y <= r * r + r * 0.4) c.fillRect(cx + x, cy + y, 1, 1);
  }
  function ell(c, cx, cy, rx, ry, col) {
    c.fillStyle = col;
    for (var y = -ry; y <= ry; y++) for (var x = -rx; x <= rx; x++) if ((x * x) / (rx * rx) + (y * y) / (ry * ry) <= 1) c.fillRect(cx + x, cy + y, 1, 1);
  }
  function el(tag, cls, text) {
    var e = document.createElement(tag);
    if (cls) e.className = cls;
    if (text !== undefined) e.textContent = text; // textContent: aman dari XSS
    return e;
  }

  /* ---------------------------------------------------------- atlas tile (satu sprite sheet) */
  var atlas = null;
  function buildAtlas() {
    if (atlas) return atlas;
    atlas = mk(TS * 18, TS);
    var A = atlas.getContext('2d');
    function grass(o) {
      px(A, o, 0, 16, 16, '#7DBB4A');
      [[2, 3], [9, 1], [13, 7], [5, 11], [11, 13], [1, 9]].forEach(function (p) { px(A, o + p[0], p[1], 1, 1, '#6BA83C'); });
      [[7, 5], [14, 12]].forEach(function (p) { px(A, o + p[0], p[1], 1, 1, '#93CC5E'); });
    }
    function water(o, f) {
      px(A, o, 0, 16, 16, '#4A90D9'); var s = f ? 4 : 0;
      px(A, o + 2 + s, 4, 5, 1, '#85B7EB'); px(A, o + 9 - s, 10, 5, 1, '#85B7EB'); px(A, o + (f ? 10 : 1), 14, 3, 1, '#6AA6E3');
    }
    function wall(o) {
      px(A, o, 0, 16, 16, '#E8D9B5');
      [4, 8, 12].forEach(function (y) { px(A, o, y, 16, 1, '#C9B88F'); });
      px(A, o + 5, 0, 1, 4, '#C9B88F'); px(A, o + 11, 4, 1, 4, '#C9B88F'); px(A, o + 5, 8, 1, 4, '#C9B88F'); px(A, o + 11, 12, 1, 4, '#C9B88F');
    }
    grass(0);
    grass(16);
    px(A, 20, 5, 1, 1, '#F4C0D1'); px(A, 19, 6, 1, 1, '#F4C0D1'); px(A, 21, 6, 1, 1, '#F4C0D1'); px(A, 20, 7, 1, 1, '#F4C0D1'); px(A, 20, 6, 1, 1, '#FAC775');
    px(A, 27, 10, 1, 1, '#fff'); px(A, 26, 11, 1, 1, '#fff'); px(A, 28, 11, 1, 1, '#fff'); px(A, 27, 12, 1, 1, '#fff'); px(A, 27, 11, 1, 1, '#FAC775');
    px(A, 32, 0, 16, 16, '#D9B77E');
    [[3, 2], [10, 4], [6, 9], [13, 12], [2, 13]].forEach(function (p) { px(A, 32 + p[0], p[1], 1, 1, '#C79F62'); });
    [[8, 7], [12, 1]].forEach(function (p) { px(A, 32 + p[0], p[1], 1, 1, '#E8CC9A'); });
    water(48, 0);
    grass(64); px(A, 71, 10, 2, 5, '#854F0B'); disc(A, 72, 6, 6, '#3B6D11'); disc(A, 70, 4, 3, '#639922');
    wall(80);
    px(A, 96, 0, 16, 16, '#C0503A');
    [3, 7, 11, 15].forEach(function (y) { px(A, 96, y, 16, 1, '#8E3524'); });
    [[4, 0], [10, 4], [4, 8], [10, 12]].forEach(function (p) { px(A, 96 + p[0], p[1], 1, 3, '#8E3524'); });
    wall(112); px(A, 115, 2, 10, 14, '#5F3A12'); px(A, 116, 3, 8, 13, '#A8671A'); px(A, 119, 3, 1, 13, '#854F0B'); px(A, 122, 9, 1, 1, '#FAC775');
    water(128, 1);
    // pasir
    px(A, 144, 0, 16, 16, '#EBD9A5');
    [[3, 2], [10, 4], [6, 9], [13, 12], [2, 13], [9, 14]].forEach(function (p) { px(A, 144 + p[0], p[1], 1, 1, '#D9C48A'); });
    [[8, 7], [12, 1], [4, 6]].forEach(function (p) { px(A, 144 + p[0], p[1], 1, 1, '#F7EDC9'); });
    // lantai kayu
    px(A, 160, 0, 16, 16, '#C28E58');
    px(A, 160, 7, 16, 1, '#A47443'); px(A, 160, 15, 16, 1, '#A47443');
    px(A, 165, 0, 1, 7, '#A47443'); px(A, 171, 8, 1, 7, '#A47443');
    [[2, 2], [9, 4], [4, 10], [12, 12]].forEach(function (p) { px(A, 160 + p[0], p[1], 2, 1, '#D2A06A'); });
    // tembok dalam
    px(A, 176, 0, 16, 16, '#D8C79C'); px(A, 176, 0, 16, 16, '#D8C79C');
    [0, 8].forEach(function (x) { px(A, 176 + x, 0, 4, 16, '#CDBA8C'); });
    px(A, 176, 0, 16, 1, '#E8DAB4'); px(A, 176, 15, 16, 1, '#B9A576');
    px(A, 179, 0, 1, 16, '#BBA67A'); px(A, 187, 0, 1, 16, '#BBA67A');
    // pagar
    grass(192);
    px(A, 193, 3, 3, 11, '#A8671A'); px(A, 205, 3, 3, 11, '#A8671A'); px(A, 193, 3, 1, 11, '#C98A3A'); px(A, 205, 3, 1, 11, '#C98A3A');
    px(A, 192, 5, 16, 2, '#C98A3A'); px(A, 192, 10, 16, 2, '#C98A3A'); px(A, 192, 6, 16, 1, '#854F0B'); px(A, 192, 11, 16, 1, '#854F0B');
    // batu
    grass(208);
    ell(A, 216, 10, 6, 4, '#7C7B75'); ell(A, 215, 9, 5, 3, '#9C9B94'); px(A, 213, 8, 2, 1, '#C3C2BB'); ell(A, 221, 12, 2, 1, '#6B6A65');
    // jembatan
    px(A, 224, 0, 16, 16, '#C08B54');
    [3, 7, 11, 15].forEach(function (x) { px(A, 224 + x, 0, 1, 16, '#9C6A3C'); });
    px(A, 224, 0, 16, 1, '#8A5A2B'); px(A, 224, 15, 16, 1, '#8A5A2B');
    // meja / peti
    px(A, 240, 0, 16, 16, '#C28E58'); px(A, 240, 7, 16, 1, '#A47443'); px(A, 240, 15, 16, 1, '#A47443');
    px(A, 241, 3, 14, 10, '#8A5A2B'); px(A, 241, 3, 14, 3, '#C98A3A'); px(A, 241, 12, 14, 1, '#5F3A12'); px(A, 243, 8, 3, 2, '#E8D9B5');
    // karpet
    px(A, 256, 0, 16, 16, '#C44B4B'); px(A, 257, 1, 14, 14, '#D96464'); px(A, 258, 2, 12, 12, '#C44B4B');
    [[5, 5], [9, 5], [5, 9], [9, 9]].forEach(function (p) { px(A, 256 + p[0], p[1], 2, 2, '#F2B632'); });
    // semak
    grass(272);
    disc(A, 280, 9, 5, '#3B6D11'); disc(A, 278, 7, 3, '#639922'); px(A, 282, 8, 1, 1, '#E24B4A'); px(A, 277, 11, 1, 1, '#E24B4A'); px(A, 281, 11, 1, 1, '#E24B4A');
    return atlas;
  }

  function drawChar(c, x, y, dir, step, hair, shirt) {
    c.fillStyle = 'rgba(0,0,0,0.25)'; c.fillRect(x + 3, y + 14, 10, 2);
    px(c, x + 5, y + 12, 2, 3 - (step === 1 ? 1 : 0), '#444441'); px(c, x + 9, y + 12, 2, 3 - (step === 2 ? 1 : 0), '#444441');
    px(c, x + 4, y + 7, 8, 5, shirt); px(c, x + 3, y + 8, 1, 3, shirt); px(c, x + 12, y + 8, 1, 3, shirt);
    px(c, x + 4, y + 2, 8, 6, '#F3C9A0');
    if (dir === 'up') { px(c, x + 4, y + 1, 8, 6, hair); }
    else {
      px(c, x + 4, y + 1, 8, 3, hair);
      if (dir === 'left') px(c, x + 4, y + 3, 2, 3, hair);
      if (dir === 'right') px(c, x + 10, y + 3, 2, 3, hair);
      if (dir === 'down') { px(c, x + 4, y + 3, 1, 2, hair); px(c, x + 11, y + 3, 1, 2, hair); }
    }
    if (dir === 'down') { px(c, x + 6, y + 5, 1, 1, '#222'); px(c, x + 9, y + 5, 1, 1, '#222'); }
    if (dir === 'left') px(c, x + 5, y + 5, 1, 1, '#222');
    if (dir === 'right') px(c, x + 10, y + 5, 1, 1, '#222');
  }

  /* ---------------------------------------------------------- kelas utama */
  function GuessPic(opts) {
    this.root = opts.root;
    this.urls = opts.urls;
    this.csrf = opts.csrf || null;
    this.S = null;               // state terakhir dari server
    this.me = null;              // posisi lokal (prediksi)
    this.opp = null;             // posisi tampilan lawan
    this.stack = [];
    this.queue = [];
    this.sending = false;
    this.polling = false;
    this.pollTimer = null;
    this.tiles = {};             // "npc:idx" -> Image
    this.overlay = { open: false, npc: null, result: null, lockUntil: 0, solvedView: false };
    this.toastTimer = null;
    this.maps = {};              // cache peta per id (server tidak mengirim ulang baris peta yang sama)
    this.map = null;
    this.curMapId = null;
    this.fade = 0;
    this.areaTimer = null;
    this.lastMoveAt = 0;
    this.last = performance.now();
    this.K = 2;
    this._build();
  }

  GuessPic.prototype.start = function () {
    var self = this;
    this.refresh();
    window.addEventListener('resize', function () { self._fit(); });
    requestAnimationFrame(function f(now) { self._frame(now); requestAnimationFrame(f); });
    return this;
  };

  /* ---------------------------------------------------------- jaringan */
  GuessPic.prototype._withMap = function (url) {
    return this.curMapId ? url + (url.indexOf('?') > -1 ? '&' : '?') + 'km=' + encodeURIComponent(this.curMapId) : url;
  };

  GuessPic.prototype._fetch = function (method, url, body) {
    var headers = { Accept: 'application/json' };
    if (body) headers['Content-Type'] = 'application/json';
    if (this.csrf) headers['X-CSRF-TOKEN'] = this.csrf;
    return fetch(url, { method: method, headers: headers, credentials: 'same-origin', body: body ? JSON.stringify(body) : undefined })
      .then(function (res) {
        return res.json().catch(function () { return null; }).then(function (data) { return { ok: res.ok, status: res.status, data: data }; });
      });
  };

  GuessPic.prototype.refresh = function () {
    var self = this;
    if (this.polling) return;
    this.polling = true;
    this._fetch('GET', this._withMap(this.urls.state)).then(function (r) {
      if (r.ok && r.data && r.data.state) self._apply(r.data.state);
      else if (r.ok && r.data && r.data.waiting) self._showLobby(r.data.code);
    }).catch(function () {}).then(function () {
      self.polling = false;
      clearTimeout(self.pollTimer);
      if (self.S && self.S.status === 'finished') return;
      self.pollTimer = setTimeout(function () { self.refresh(); }, self.overlay.open ? 300 : 500);
    });
  };

  GuessPic.prototype._flushMoves = function () {
    var self = this;
    if (this.sending || !this.queue.length) return;
    this.sending = true;
    var dir = this.queue.shift();
    this._fetch('POST', this._withMap(this.urls.move), { dir: dir }).then(function (r) {
      if (r.ok && r.data && r.data.state) self._apply(r.data.state, r.data.result);
    }).catch(function () {}).then(function () {
      self.sending = false;
      self._flushMoves();
    });
  };

  GuessPic.prototype._act = function (url, body) {
    var self = this;
    return this._fetch('POST', this._withMap(url), body).then(function (r) {
      if (r.ok && r.data && r.data.state) { self._apply(r.data.state, r.data.result); return r.data; }
      if (r.data && r.data.error) {
        self._msg(r.data.error, true);
        if (r.data.retry_after) self.overlay.lockUntil = Date.now() + r.data.retry_after * 1000;
      }
      return null;
    }).catch(function () { self._msg('Koneksi bermasalah.', true); return null; });
  };

  /* ---------------------------------------------------------- state dari server */
  GuessPic.prototype._apply = function (S, result) {
    var prev = this.S;
    this.S = S;
    this.ui.lobby.hidden = true;
    this.ui.stage.hidden = false;

    // peta: server hanya mengirim baris peta bila klien belum punya
    if (S.map.rows) this.maps[S.map.id] = { id: S.map.id, name: S.map.name, w: S.map.w, h: S.map.h, rows: S.map.rows };
    var m = this.maps[S.map.id];
    if (!m) { this.curMapId = null; return; }   // seharusnya tidak terjadi; minta ulang tanpa km di poll berikutnya
    var mapChanged = this.curMapId !== m.id;
    this.map = m; this.curMapId = m.id;
    if (!this.cells) { this._fit(); this.cells = true; }

    var you = null, other = null;
    S.players.forEach(function (p) { if (p.you) you = p; else other = p; });
    this.you = you; this.other = other;

    if (!this.me) this.me = { x: you.x, y: you.y, dir: you.dir, moving: false, t: 0 };
    else if (mapChanged) { this.me.x = you.x; this.me.y = you.y; this.me.dir = you.dir; this.me.moving = false; this.me.t = 0; this.queue = []; }
    else if (!this.me.moving && !this.queue.length && !this.sending) { this.me.x = you.x; this.me.y = you.y; this.me.dir = you.dir; }
    if (!this.opp) this.opp = { rx: other.x, ry: other.y, map: other.map };
    if (this.opp.map !== other.map) { this.opp.rx = other.x; this.opp.ry = other.y; this.opp.map = other.map; }
    if (mapChanged) this._enterArea(m, !prev);

    this._hud();

    // tebakan baru dimulai (server menerima tabrakan NPC)
    var enc = S.encounter;
    if (enc && (!this.overlay.open || this.overlay.npc !== enc.npc)) this._openPuzzle(enc);
    // tebakan berakhir tanpa kita sendiri yang menjawab benar: direbut lawan
    if (!enc && this.overlay.open && !this.overlay.result && !this.overlay.leaving && !this.overlay.guessing) {
      var npc = S.npcs.filter(function (n) { return n.id === this.overlay.npc; }, this)[0];
      var by = npc && npc.solved_by && npc.solved_by !== you.id ? other.name : null;
      this._closePuzzle();
      this.toast(by ? by + ' lebih dulu memecahkan NPC itu' : 'Tebakan selesai');
    }
    if (enc) this._tilesFor(enc);
    if (this.overlay.open && enc) this._renderPuzzle();

    if (S.status === 'finished' && (!prev || prev.status !== 'finished')) this._finish();
  };

  GuessPic.prototype._enterArea = function (m, first) {
    var self = this, a = this.ui.area;
    if (!first) this.fade = 1;
    a.textContent = m.name;
    a.classList.add('gp-area-show');
    clearTimeout(this.areaTimer);
    this.areaTimer = setTimeout(function () { a.classList.remove('gp-area-show'); }, 2200);
  };

  GuessPic.prototype._hud = function () {
    var S = this.S, y = this.you, o = this.other, ui = this.ui;
    var areaName = {};
    S.areas.forEach(function (a) { areaName[a.id] = a.name; });
    ui.hYou.textContent = y.score;
    ui.hOpp.textContent = o.score;
    ui.hYouName.textContent = y.name + ' (kamu)';
    ui.hOppName.textContent = o.name + ' · di ' + (areaName[o.map] || '?') + (o.busy ? ' · menebak' : '');
    ui.hNpc.textContent = S.npc_solved + ' / ' + S.npc_total;

    // daftar misi: sisa NPC per area (petunjuk ke mana harus menjelajah)
    var key = S.areas.map(function (a) { return a.id + ':' + a.unsolved + ':' + (a.id === S.map.id ? 1 : 0); }).join('|');
    if (ui.questKey !== key) {
      ui.questKey = key;
      ui.quest.textContent = '';
      ui.quest.appendChild(el('span', 'gp-quest-title', 'Misi:'));
      S.areas.forEach(function (a) {
        if (a.total === 0) return;
        var chip = el('span', 'gp-chip' + (a.unsolved === 0 ? ' gp-chip-done' : '') + (a.id === S.map.id ? ' gp-chip-here' : ''),
          a.name + ' ' + (a.unsolved === 0 ? '✓' : a.unsolved));
        chip.title = a.unsolved === 0 ? 'Semua NPC di sini sudah terpecahkan' : a.unsolved + ' NPC belum terpecahkan';
        ui.quest.appendChild(chip);
      });
    }
  };

  GuessPic.prototype._finish = function () {
    var S = this.S, msg;
    if (S.winner === 0) msg = 'Seri! Skor kalian sama.';
    else if (S.winner === this.you.id) msg = 'Kamu menang! ' + this.you.score + ' lawan ' + this.other.score;
    else msg = this.other.name + ' menang. ' + this.other.score + ' lawan ' + this.you.score;
    this.ui.end.textContent = msg;
    this.ui.end.hidden = false;
    if (this.overlay.open && !this.overlay.result) this._closePuzzle();
  };

  GuessPic.prototype._showLobby = function (code) {
    var l = this.ui.lobby;
    if (l.dataset.code !== String(code)) {
      l.dataset.code = String(code);
      l.textContent = '';
      l.appendChild(el('div', 'gp-lobby-title', 'Menunggu lawan bergabung…'));
      l.appendChild(el('div', 'gp-lobby-code', String(code)));
      l.appendChild(el('div', 'gp-lobby-hint', 'Beri tahu temanmu kode ini, atau kirim link halaman ini. Game mulai begitu dia masuk.'));
    }
    l.hidden = false;
    this.ui.stage.hidden = true;
  };

  /* ---------------------------------------------------------- tampilan */
  GuessPic.prototype._build = function () {
    var self = this, r = this.root;
    r.textContent = ''; r.classList.add('gp');
    var ui = this.ui = {
      lobby: el('div', 'gp-lobby'), stage: el('div', 'gp-stage'), hint: el('div', 'gp-hint', 'Klik peta, lalu jalan dengan panah atau WASD. Masuki rumah lewat pintu, jelajahi hutan dan pantai lewat gerbang. Tabrak NPC bertanda ! untuk menebak gambar. Siapa cepat, dia dapat.'),
      wrap: el('div', 'gp-wrap'), map: el('canvas', 'gp-map'), ov: el('div', 'gp-ov'), toast: el('div', 'gp-toast'),
      end: el('div', 'gp-end'), dpad: el('div', 'gp-dpad'), area: el('div', 'gp-area'), quest: el('div', 'gp-quest')
    };
    ui.lobby.hidden = true; ui.end.hidden = true; ui.ov.hidden = true;
    ui.map.tabIndex = 0;
    ui.map.setAttribute('aria-label', 'Peta permainan');
    ui.toast.setAttribute('role', 'status'); ui.toast.setAttribute('aria-live', 'polite');
    this.ctx = ui.map.getContext('2d');

    // overlay tebak gambar
    var card = el('div', 'gp-card');
    ui.who = el('div', 'gp-who'); ui.say = el('div', 'gp-say');
    ui.pz = el('canvas', 'gp-pz'); ui.pz.width = 640; ui.pz.height = 400;
    ui.pinfo = el('div', 'gp-pinfo');
    var row = el('div', 'gp-row');
    ui.input = el('input'); ui.input.type = 'text'; ui.input.placeholder = 'Ketik tebakanmu'; ui.input.autocomplete = 'off'; ui.input.maxLength = 100;
    ui.send = el('button', null, 'Tebak'); ui.send.type = 'button';
    row.appendChild(ui.input); row.appendChild(ui.send);
    ui.msg = el('div', 'gp-msg');
    ui.leave = el('button', 'gp-leave', 'Tinggalkan'); ui.leave.type = 'button';
    var foot = el('div', 'gp-foot'); foot.appendChild(ui.msg); foot.appendChild(ui.leave);
    [ui.who, ui.say, ui.pz, ui.pinfo, row, foot].forEach(function (n) { card.appendChild(n); });
    ui.ov.appendChild(card);

    ui.wrap.appendChild(ui.map); ui.wrap.appendChild(ui.area); ui.wrap.appendChild(ui.ov);

    // papan skor
    var hud = el('div', 'gp-hud');
    function metric(label) { var d = el('div', 'gp-metric'); var l = el('div', 'gp-metric-label', label); var v = el('div', 'gp-metric-val', '0'); d.appendChild(l); d.appendChild(v); hud.appendChild(d); return { l: l, v: v }; }
    var a = metric('Kamu'), b = metric('Lawan'), c = metric('NPC terpecahkan');
    ui.hYouName = a.l; ui.hYou = a.v; ui.hOppName = b.l; ui.hOpp = b.v; ui.hNpc = c.v;

    // tombol arah untuk layar sentuh
    [['up', '▲'], ['left', '◀'], ['down', '▼'], ['right', '▶']].forEach(function (d) {
      var b2 = el('button', 'gp-dir gp-dir-' + d[0], d[1]); b2.type = 'button'; b2.setAttribute('aria-label', d[0]);
      b2.addEventListener('pointerdown', function (e) { e.preventDefault(); self._press(d[0]); });
      ['pointerup', 'pointerleave', 'pointercancel'].forEach(function (ev) { b2.addEventListener(ev, function () { self._release(d[0]); }); });
      ui.dpad.appendChild(b2);
    });

    [ui.hint, ui.wrap, ui.dpad, ui.quest, hud, ui.end].forEach(function (n) { ui.stage.appendChild(n); });
    r.appendChild(ui.lobby); r.appendChild(ui.stage); r.appendChild(ui.toast);

    ui.map.addEventListener('keydown', function (e) { var d = DIRS[e.key]; if (d) { e.preventDefault(); self._press(d); } });
    ui.map.addEventListener('keyup', function (e) { var d = DIRS[e.key]; if (d) self._release(d); });
    ui.map.addEventListener('blur', function () { self.stack = []; });
    ui.map.addEventListener('mousedown', function () { ui.map.focus(); });
    ui.send.addEventListener('click', function () { self._submit(); });
    ui.input.addEventListener('keydown', function (e) { if (e.key === 'Enter') self._submit(); if (e.key === 'Escape') self._leave(); });
    ui.input.addEventListener('input', function () { ui.msg.textContent = ''; });
    ui.leave.addEventListener('click', function () { self._leave(); });
  };

  GuessPic.prototype._press = function (d) { if (this.stack.indexOf(d) < 0) this.stack.push(d); };
  GuessPic.prototype._release = function (d) { var i = this.stack.indexOf(d); if (i > -1) this.stack.splice(i, 1); };

  GuessPic.prototype._fit = function () {
    var dpr = window.devicePixelRatio || 1;
    var avail = this.ui.wrap.clientWidth - 16 || 640;
    var W = VW * TS, H = VH * TS;
    this.K = Math.max(1, Math.floor(avail * dpr / W));
    this.ui.map.width = W * this.K; this.ui.map.height = H * this.K;
    this.ui.map.style.width = (W * this.K / dpr) + 'px'; this.ui.map.style.height = (H * this.K / dpr) + 'px';
  };

  GuessPic.prototype.toast = function (msg) {
    var t = this.ui.toast;
    t.textContent = msg; t.classList.add('gp-toast-show');
    clearTimeout(this.toastTimer);
    this.toastTimer = setTimeout(function () { t.classList.remove('gp-toast-show'); }, 3500);
  };
  GuessPic.prototype._msg = function (text, bad) {
    this.ui.msg.textContent = text;
    this.ui.msg.className = 'gp-msg ' + (bad ? 'gp-bad' : 'gp-good');
  };

  /* ---------------------------------------------------------- loop gambar + gerak */
  GuessPic.prototype._frame = function (now) {
    var dt = Math.min(60, now - this.last); this.last = now;
    var S = this.S;
    if (!S || !this.me || !this.map) return;

    var me = this.me;
    if (me.moving) { me.t += dt; if (me.t >= DUR) { me.moving = false; me.x = me.tx; me.y = me.ty; me.t = 0; } }
    if (!me.moving && this.stack.length && !this.overlay.open && S.status === 'playing') this._tryStep(this.stack[this.stack.length - 1]);

    // lawan: geser halus menuju posisi dari server (hanya terlihat bila di peta yang sama)
    var o = this.other, p = this.opp;
    if (o) {
      var dx = o.x - p.rx, dy = o.y - p.ry, dist = Math.abs(dx) + Math.abs(dy);
      if (dist > 3) { p.rx = o.x; p.ry = o.y; }
      else { var st = dt / DUR; p.rx += Math.max(-st, Math.min(st, dx)); p.ry += Math.max(-st, Math.min(st, dy)); }
    }
    if (this.fade > 0) this.fade = Math.max(0, this.fade - dt / 350);
    this._draw(now);
  };

  GuessPic.prototype._blocked = function (x, y) {
    var m = this.map;
    if (x < 0 || y < 0 || x >= m.w || y >= m.h) return true;
    if (BLOCK[m.rows[y][x]]) return true;
    if (this.other && this.other.map === m.id && Math.round(this.opp.rx) === x && Math.round(this.opp.ry) === y) return true;
    return false;
  };

  GuessPic.prototype._tryStep = function (d) {
    var me = this.me, S = this.S, v = VEC[d];
    me.dir = d;
    var nx = me.x + v[0], ny = me.y + v[1];
    var npc = S.npcs.filter(function (n) { return n.x === nx && n.y === ny; })[0];
    if (npc) {
      if (npc.solved_by === null) {
        this.stack = [];
        this.queue.push(d); this._flushMoves();   // server memulai tebakan
      } else {
        var by = npc.solved_by === this.you.id ? 'kamu' : this.other.name;
        if (Date.now() - this.lastMoveAt > 800) this.toast('NPC ini sudah dipecahkan ' + by);
        this.lastMoveAt = Date.now();
      }
      return;
    }
    if (this._blocked(nx, ny)) return;
    me.moving = true; me.t = 0; me.tx = nx; me.ty = ny;
    this.queue.push(d); this._flushMoves();
  };

  /** Posisi kamera (piksel logis, bulat): mengikuti pemain, berhenti di tepi peta; peta kecil dipusatkan. */
  GuessPic.prototype._camera = function (ex, ey) {
    var m = this.map, vw = VW * TS, vh = VH * TS, mw = m.w * TS, mh = m.h * TS;
    var cx = ex * TS + TS / 2 - vw / 2, cy = ey * TS + TS / 2 - vh / 2;
    cx = mw <= vw ? -(vw - mw) / 2 : Math.max(0, Math.min(mw - vw, cx));
    cy = mh <= vh ? -(vh - mh) / 2 : Math.max(0, Math.min(mh - vh, cy));
    return [Math.round(cx), Math.round(cy)];
  };

  GuessPic.prototype._draw = function (now) {
    var S = this.S, K = this.K, c = this.ctx, at = buildAtlas(), m = this.map, self = this;
    var me = this.me, prog = me.moving ? me.t / DUR : 0;
    var ex = me.x + (me.moving ? (me.tx - me.x) * prog : 0), ey = me.y + (me.moving ? (me.ty - me.y) * prog : 0);
    var cam = this._camera(ex, ey);

    c.setTransform(1, 0, 0, 1, 0, 0); c.imageSmoothingEnabled = false;
    c.fillStyle = '#1b1f2a'; c.fillRect(0, 0, this.ui.map.width, this.ui.map.height);
    c.setTransform(K, 0, 0, K, -cam[0] * K, -cam[1] * K);

    var wf = Math.floor(now / 500) % 2;
    var x0 = Math.max(0, Math.floor(cam[0] / TS)), x1 = Math.min(m.w - 1, Math.floor((cam[0] + VW * TS) / TS));
    var y0 = Math.max(0, Math.floor(cam[1] / TS)), y1 = Math.min(m.h - 1, Math.floor((cam[1] + VH * TS) / TS));
    for (var y = y0; y <= y1; y++) for (var x = x0; x <= x1; x++) {
      var id = TID[m.rows[y][x]]; if (id === undefined) id = 0;
      if (id === 3 && wf) id = 8;
      c.drawImage(at, id * TS, 0, TS, TS, x * TS, y * TS, TS, TS);
    }

    var list = [];
    S.npcs.forEach(function (n) {
      list.push({ y: n.y, f: function () {
        drawChar(c, n.x * 16, n.y * 16 - 2, n.dir, 0, n.hair, n.shirt);
        if (n.solved_by === null) {
          var b = Math.round(Math.sin(now / 220));
          px(c, n.x * 16 + 6, n.y * 16 - 12 + b, 4, 7, '#FAC775'); px(c, n.x * 16 + 7, n.y * 16 - 11 + b, 2, 4, '#412402'); px(c, n.x * 16 + 7, n.y * 16 - 6 + b, 2, 1, '#412402');
        } else {
          var mine = n.solved_by === self.you.id;
          px(c, n.x * 16 + 5, n.y * 16 - 9, 6, 2, mine ? '#378ADD' : '#8E5BD6');
        }
      } });
    });
    list.push({ y: ey, f: function () {
      drawChar(c, Math.round(ex * 16), Math.round(ey * 16) - 2, me.dir, me.moving ? (prog < 0.5 ? 1 : 2) : 0, '#5A3418', '#2D6CDF');
      px(c, Math.round(ex * 16) + 6, Math.round(ey * 16) - 6, 4, 2, '#2D6CDF'); px(c, Math.round(ex * 16) + 7, Math.round(ey * 16) - 4, 2, 1, '#2D6CDF');
    } });
    if (this.other && this.other.map === m.id) {
      var o = this.other, p = this.opp;
      list.push({ y: p.ry, f: function () {
        var moving = Math.abs(o.x - p.rx) + Math.abs(o.y - p.ry) > 0.05;
        drawChar(c, Math.round(p.rx * 16), Math.round(p.ry * 16) - 2, o.dir, moving ? (Math.floor(now / 150) % 2 + 1) : 0, '#222222', '#8E5BD6');
        px(c, Math.round(p.rx * 16) + 6, Math.round(p.ry * 16) - 6, 4, 2, '#8E5BD6'); px(c, Math.round(p.rx * 16) + 7, Math.round(p.ry * 16) - 4, 2, 1, '#8E5BD6');
        if (o.busy) { var bx = Math.round(p.rx * 16) + 12, by = Math.round(p.ry * 16) - 12;
          px(c, bx, by, 9, 6, '#fff'); px(c, bx + 1, by + 2, 1, 1, '#444441'); px(c, bx + 4, by + 2, 1, 1, '#444441'); px(c, bx + 7, by + 2, 1, 1, '#444441'); }
      } });
    }
    list.sort(function (a, b) { return a.y - b.y; }).forEach(function (o2) { o2.f(); });

    if (this.fade > 0) {   // transisi antar-area: layar menghitam lalu terang kembali
      c.setTransform(1, 0, 0, 1, 0, 0);
      c.fillStyle = 'rgba(0,0,0,' + this.fade.toFixed(2) + ')'; c.fillRect(0, 0, this.ui.map.width, this.ui.map.height);
    }
  };

  /* ---------------------------------------------------------- tebak gambar */
  GuessPic.prototype._openPuzzle = function (enc) {
    var o = this.overlay;
    o.open = true; o.npc = enc.npc; o.result = null; o.leaving = false; o.solvedView = false;
    this.stack = [];
    this.ui.who.textContent = enc.npc_name;
    this.ui.say.textContent = 'Tebak gambar ini! Makin cepat, makin besar poinnya.';
    this.ui.input.value = ''; this.ui.input.disabled = false; this.ui.send.disabled = false;
    this.ui.msg.textContent = ''; this.ui.leave.textContent = 'Tinggalkan';
    this.ui.ov.hidden = false;
    var self = this;
    setTimeout(function () { if (!o.result) self.ui.input.focus(); }, 0);
    this._renderPuzzle();
  };

  GuessPic.prototype._closePuzzle = function () {
    this.overlay.open = false; this.overlay.npc = null; this.overlay.result = null;
    this.ui.ov.hidden = true;
    this.ui.map.focus();
  };

  GuessPic.prototype._tileImg = function (npc, idx) {
    var key = npc + ':' + idx, self = this;
    if (this.tiles[key]) return this.tiles[key];
    var img = new Image();
    img.onload = function () { img._ok = true; if (self.overlay.open) self._renderPuzzle(); };
    img.onerror = function () { delete self.tiles[key]; };    // belum boleh / gagal: coba lagi di poll berikutnya
    img.src = this.urls.tile + '/' + npc + '/' + idx;
    this.tiles[key] = img;
    return img;
  };

  GuessPic.prototype._tilesFor = function (enc) {
    for (var i = 0; i < enc.revealed.length; i++) this._tileImg(enc.npc, enc.revealed[i]);
  };

  GuessPic.prototype._renderPuzzle = function () {
    var o = this.overlay, enc = this.S && this.S.encounter, c = this.ui.pz.getContext('2d');
    var cols = 8, rows = 5, tw = 80, th = 80;
    c.setTransform(1, 0, 0, 1, 0, 0);
    c.imageSmoothingEnabled = !(enc && enc.style === 'pixel') && !(o.result && o.result.style === 'pixel');
    c.clearRect(0, 0, 640, 400);
    var revealed = o.result ? null : (enc ? enc.revealed : []);
    for (var i = 0; i < cols * rows; i++) {
      var x = (i % cols) * tw, y = Math.floor(i / cols) * th;
      var show = revealed === null || revealed.indexOf(i) > -1;
      var img = show ? this.tiles[o.npc + ':' + i] : null;
      if (show && img && img._ok) { c.drawImage(img, x, y, tw, th); continue; }
      c.fillStyle = ((i % cols + Math.floor(i / cols)) % 2) ? '#5F5E5A' : '#444441'; c.fillRect(x, y, tw, th);
      c.fillStyle = '#B4B2A9';
      [[2, 1, 3, 1], [1, 2, 1, 1], [5, 2, 1, 1], [4, 3, 1, 1], [3, 4, 1, 1], [3, 6, 1, 1]].forEach(function (q) { c.fillRect(x + q[0] * 10, y + q[1] * 10, q[2] * 10, q[3] * 10); });
    }
    if (o.result) { this.ui.pinfo.textContent = 'Gambar terbuka semua'; return; }
    if (enc) {
      var lock = Math.max(0, Math.ceil((o.lockUntil - Date.now()) / 1000));
      this.ui.pinfo.textContent = 'Tile terbuka ' + enc.revealed.length + ' / ' + enc.total + ' · poin kalau benar: ' + enc.points_now + (lock ? ' · tunggu ' + lock + ' dtk' : '');
      this.ui.send.disabled = lock > 0;
    }
  };

  GuessPic.prototype._submit = function () {
    var self = this, o = this.overlay, text = this.ui.input.value.trim();
    if (o.result) return;
    if (!text) { this._msg('Ketik tebakanmu dulu', true); return; }
    if (this.ui.send.disabled) return;
    var npc = o.npc, style = this.S.encounter && this.S.encounter.style;
    o.guessing = true;   // selama menunggu jawaban server, hilangnya tebakan dari state bukan berarti direbut lawan
    this._act(this.urls.guess, { text: text }).then(function (data) {
      o.guessing = false;
      if (!data || !data.result) return;
      var res = data.result;
      if (res.correct) {
        o.result = { points: res.points, style: style };
        for (var i = 0; i < 40; i++) self._tileImg(npc, i);   // sudah terpecahkan: semua kotak boleh dilihat
        self.ui.input.disabled = true; self.ui.send.disabled = true;
        self._msg('Benar! +' + res.points + ' poin', false);
        self.ui.leave.textContent = res.finished ? 'Lihat hasil' : 'Lanjut jalan';
        self._renderPuzzle();
        setTimeout(function () { if (o.result) self._renderPuzzle(); }, 400);
      } else {
        o.lockUntil = Date.now() + (res.retry_after || 3) * 1000;
        self._msg('Belum tepat, coba lagi sebentar lagi', true);
        self.ui.input.select();
        self._renderPuzzle();
        var t = setInterval(function () { self._renderPuzzle(); if (Date.now() >= o.lockUntil) clearInterval(t); }, 500);
      }
    });
  };

  GuessPic.prototype._leave = function () {
    var self = this, o = this.overlay;
    if (o.result) { this._closePuzzle(); return; }       // setelah benar: cukup tutup
    o.leaving = true;
    this._act(this.urls.leave, {}).then(function () { o.leaving = false; self._closePuzzle(); });
  };

  global.GuessPic = GuessPic;
})(window);
