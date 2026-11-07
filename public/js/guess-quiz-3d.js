/*
 * Adegan kelas 3D untuk game "Tebak Angka + Kuis".
 * WebGL polos, tanpa dependensi dan tanpa build step.
 *
 * Pemakaian:
 *   var game = new GuessQuiz({...});
 *   new GuessQuiz3D({ container: document.getElementById('gq3d'), game: game });
 *   game.start();
 *
 * Lapisan ini hanya MEMBACA state dari game (game.on('state')). Logika tetap di server.
 * Kalau WebGL tidak tersedia, container disembunyikan dan game 2D tetap jalan.
 */
(function (global) {
  'use strict';

  /* ---------------------------------------------------------------- matematika */
  var M4 = {
    id: function () { return [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]; },
    mul: function (a, b) {
      var o = new Array(16);
      for (var c = 0; c < 4; c++) for (var r = 0; r < 4; r++) {
        var s = 0;
        for (var k = 0; k < 4; k++) s += a[k * 4 + r] * b[c * 4 + k];
        o[c * 4 + r] = s;
      }
      return o;
    },
    trans: function (x, y, z) { var m = M4.id(); m[12] = x; m[13] = y; m[14] = z; return m; },
    scale: function (x, y, z) { var m = M4.id(); m[0] = x; m[5] = y; m[10] = z; return m; },
    rotX: function (a) { var c = Math.cos(a), s = Math.sin(a); return [1, 0, 0, 0, 0, c, s, 0, 0, -s, c, 0, 0, 0, 0, 1]; },
    rotY: function (a) { var c = Math.cos(a), s = Math.sin(a); return [c, 0, -s, 0, 0, 1, 0, 0, s, 0, c, 0, 0, 0, 0, 1]; },
    rotZ: function (a) { var c = Math.cos(a), s = Math.sin(a); return [c, s, 0, 0, -s, c, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1]; },
    perspective: function (fovy, aspect, n, f) {
      var t = 1 / Math.tan(fovy / 2);
      return [t / aspect, 0, 0, 0, 0, t, 0, 0, 0, 0, (f + n) / (n - f), -1, 0, 0, 2 * f * n / (n - f), 0];
    },
    lookAt: function (e, c, up) {
      var z = norm([e[0] - c[0], e[1] - c[1], e[2] - c[2]]);
      var x = norm(cross(up, z));
      var y = cross(z, x);
      return [x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0,
        -dot(x, e), -dot(y, e), -dot(z, e), 1];
    }
  };
  function dot(a, b) { return a[0] * b[0] + a[1] * b[1] + a[2] * b[2]; }
  function cross(a, b) { return [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]]; }
  function norm(a) { var l = Math.sqrt(dot(a, a)) || 1; return [a[0] / l, a[1] / l, a[2] / l]; }
  function rgb(hex) {
    var n = parseInt(hex.slice(1), 16);
    return [(n >> 16 & 255) / 255, (n >> 8 & 255) / 255, (n & 255) / 255];
  }
  function localMatrix(n) {
    return M4.mul(M4.trans(n.t[0], n.t[1], n.t[2]),
      M4.mul(M4.rotY(n.r[1]), M4.mul(M4.rotX(n.r[0]), M4.rotZ(n.r[2]))));
  }

  /* ---------------------------------------------------------------- shader */
  var VS = 'attribute vec3 aPos;attribute vec3 aNor;attribute vec2 aUv;' +
    'uniform mat4 uVP;uniform mat4 uModel;uniform vec3 uScale;uniform vec2 uUvScale;' +
    'varying vec3 vN;varying vec2 vUv;' +
    'void main(){vN=normalize((uModel*vec4(aNor/uScale,0.0)).xyz);vUv=aUv*uUvScale;' +
    'gl_Position=uVP*uModel*vec4(aPos,1.0);}';
  var FS = 'precision mediump float;varying vec3 vN;varying vec2 vUv;' +
    'uniform vec3 uColor;uniform float uAlpha;uniform float uUnlit;uniform float uUseTex;uniform sampler2D uTex;' +
    'void main(){vec4 b=vec4(uColor,1.0);if(uUseTex>0.5){b*=texture2D(uTex,vUv);}' +
    'vec3 n=normalize(vN);float d=max(dot(n,normalize(vec3(-0.35,0.8,0.75))),0.0);' +
    'float lit=0.56+0.44*d;vec3 c=mix(b.rgb*lit,b.rgb,uUnlit);gl_FragColor=vec4(c,b.a*uAlpha);}';

  function Node(o) {
    var n = { t: [0, 0, 0], r: [0, 0, 0], s: [1, 1, 1], color: [1, 1, 1], geo: null, unlit: 0, alpha: 1,
      tex: null, uv: [1, 1], visible: true, transparent: false, children: [] };
    for (var k in o) n[k] = o[k];
    return n;
  }
  function add(parent, child) { parent.children.push(child); return child; }
  function box(parent, hex, t, s, extra) {
    var n = Node({ geo: 'box', color: rgb(hex), t: t, s: s });
    if (extra) for (var k in extra) n[k] = extra[k];
    return add(parent, n);
  }

  /* ---------------------------------------------------------------- kanvas teks */
  function canvasOf(w, h) { var c = document.createElement('canvas'); c.width = w; c.height = h; return c; }
  function roundRect(ctx, x, y, w, h, r) {
    ctx.beginPath();
    ctx.moveTo(x + r, y); ctx.arcTo(x + w, y, x + w, y + h, r); ctx.arcTo(x + w, y + h, x, y + h, r);
    ctx.arcTo(x, y + h, x, y, r); ctx.arcTo(x, y, x + w, y, r); ctx.closePath();
  }
  function wrapText(ctx, text, maxW) {
    var words = String(text).split(' '), lines = [], cur = '';
    words.forEach(function (w) {
      var test = cur ? cur + ' ' + w : w;
      if (ctx.measureText(test).width > maxW && cur) { lines.push(cur); cur = w; } else cur = test;
    });
    if (cur) lines.push(cur);
    return lines;
  }
  var FONT = '"Trebuchet MS","Segoe UI",Arial,sans-serif';

  /* ---------------------------------------------------------------- kelas utama */
  function GuessQuiz3D(opts) {
    this.container = opts.container;
    this.game = opts.game;
    this.state = null;
    this.prev = null;
    this.running = false;
    this.particles = [];
    this.boardKey = '';
    this.t0 = performance.now();
    this.last = this.t0;
    this.ok = false;
    try {
      this._initGL();
      this._buildScene();
      this.ok = true;
    } catch (e) {
      this.container.style.display = 'none';
      if (global.console) console.warn('GuessQuiz3D: WebGL tidak tersedia, memakai tampilan 2D.', e);
      return;
    }
    var self = this;
    this.game.on('state', function (s) { self.update(s); });
    if (this.game.state) this.update(this.game.state);
    this._resize();
    if (global.ResizeObserver) new ResizeObserver(function () { self._resize(); }).observe(this.container);
    else global.addEventListener('resize', function () { self._resize(); });
    this.running = true;
    requestAnimationFrame(function f() {
      if (!self.running) return;
      self._frame();
      requestAnimationFrame(f);
    });
  }

  GuessQuiz3D.prototype.stop = function () { this.running = false; };

  /* ---------------------------------------------------------------- WebGL */
  GuessQuiz3D.prototype._initGL = function () {
    var canvas = document.createElement('canvas');
    canvas.className = 'gq3d-canvas';
    canvas.setAttribute('role', 'img');
    canvas.setAttribute('aria-label', 'Adegan kelas: dua murid bermain tebak angka');
    var gl = canvas.getContext('webgl', { antialias: true, alpha: false, preserveDrawingBuffer: true }) ||
      canvas.getContext('experimental-webgl');
    if (!gl) throw new Error('no webgl');
    this.canvas = canvas;
    this.gl = gl;
    this.container.appendChild(canvas);

    function sh(type, src) {
      var s = gl.createShader(type);
      gl.shaderSource(s, src); gl.compileShader(s);
      if (!gl.getShaderParameter(s, gl.COMPILE_STATUS)) throw new Error(gl.getShaderInfoLog(s));
      return s;
    }
    var p = gl.createProgram();
    gl.attachShader(p, sh(gl.VERTEX_SHADER, VS));
    gl.attachShader(p, sh(gl.FRAGMENT_SHADER, FS));
    gl.bindAttribLocation(p, 0, 'aPos'); gl.bindAttribLocation(p, 1, 'aNor'); gl.bindAttribLocation(p, 2, 'aUv');
    gl.linkProgram(p);
    if (!gl.getProgramParameter(p, gl.LINK_STATUS)) throw new Error(gl.getProgramInfoLog(p));
    gl.useProgram(p);
    this.u = {};
    ['uVP', 'uModel', 'uScale', 'uUvScale', 'uColor', 'uAlpha', 'uUnlit', 'uUseTex', 'uTex'].forEach(function (n, i, a) {
      this.u[n] = gl.getUniformLocation(p, n);
    }, this);
    gl.uniform1i(this.u.uTex, 0);
    gl.enableVertexAttribArray(0); gl.enableVertexAttribArray(1); gl.enableVertexAttribArray(2);
    gl.enable(gl.DEPTH_TEST);
    gl.enable(gl.BLEND);
    gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);

    // geometri: kubus 1x1x1 dan bidang 1x1 menghadap +z
    var v = [], idx = [];
    var faces = [
      [[0, 0, 1], [-1, -1, 1], [1, -1, 1], [1, 1, 1], [-1, 1, 1]],
      [[0, 0, -1], [1, -1, -1], [-1, -1, -1], [-1, 1, -1], [1, 1, -1]],
      [[1, 0, 0], [1, -1, 1], [1, -1, -1], [1, 1, -1], [1, 1, 1]],
      [[-1, 0, 0], [-1, -1, -1], [-1, -1, 1], [-1, 1, 1], [-1, 1, -1]],
      [[0, 1, 0], [-1, 1, 1], [1, 1, 1], [1, 1, -1], [-1, 1, -1]],
      [[0, -1, 0], [-1, -1, -1], [1, -1, -1], [1, -1, 1], [-1, -1, 1]]
    ];
    var uvs = [[0, 0], [1, 0], [1, 1], [0, 1]];
    faces.forEach(function (f, fi) {
      for (var i = 1; i <= 4; i++) {
        v.push(f[i][0] * 0.5, f[i][1] * 0.5, f[i][2] * 0.5, f[0][0], f[0][1], f[0][2], uvs[i - 1][0], uvs[i - 1][1]);
      }
      var b = fi * 4;
      idx.push(b, b + 1, b + 2, b, b + 2, b + 3);
    });
    this.geo = {
      box: this._geometry(v, idx),
      quad: this._geometry([-0.5, -0.5, 0, 0, 0, 1, 0, 0, 0.5, -0.5, 0, 0, 0, 1, 1, 0,
        0.5, 0.5, 0, 0, 0, 1, 1, 1, -0.5, 0.5, 0, 0, 0, 1, 0, 1], [0, 1, 2, 0, 2, 3])
    };
    this.view = null;
  };

  GuessQuiz3D.prototype._geometry = function (verts, idx) {
    var gl = this.gl;
    var vb = gl.createBuffer(), ib = gl.createBuffer();
    gl.bindBuffer(gl.ARRAY_BUFFER, vb); gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(verts), gl.STATIC_DRAW);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ib); gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(idx), gl.STATIC_DRAW);
    return { vb: vb, ib: ib, count: idx.length };
  };

  GuessQuiz3D.prototype._texture = function (canvas, repeat) {
    var gl = this.gl;
    var o = { tex: gl.createTexture(), canvas: canvas, repeat: !!repeat };
    this._upload(o);
    return o;
  };
  GuessQuiz3D.prototype._upload = function (o) {
    var gl = this.gl;
    gl.bindTexture(gl.TEXTURE_2D, o.tex);
    gl.pixelStorei(gl.UNPACK_FLIP_Y_WEBGL, true);
    gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, o.canvas);
    var wrap = o.repeat ? gl.REPEAT : gl.CLAMP_TO_EDGE;
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MAG_FILTER, gl.LINEAR);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_S, wrap);
    gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_WRAP_T, wrap);
  };

  GuessQuiz3D.prototype._resize = function () {
    if (!this.ok) return;
    var dpr = Math.min(global.devicePixelRatio || 1, 2);
    var w = Math.max(2, Math.round(this.container.clientWidth * dpr));
    var h = Math.max(2, Math.round(this.container.clientHeight * dpr));
    if (this.canvas.width !== w || this.canvas.height !== h) {
      this.canvas.width = w; this.canvas.height = h;
    }
    this.gl.viewport(0, 0, w, h);
  };

  /* ---------------------------------------------------------------- isi adegan */
  GuessQuiz3D.prototype._buildScene = function () {
    var self = this;
    var root = this.root = Node({});

    // lantai kayu
    var fc = canvasOf(256, 256), fx = fc.getContext('2d');
    for (var i = 0; i < 4; i++) {
      fx.fillStyle = ['#c08a55', '#b57d49', '#c99660', '#b98350'][i];
      fx.fillRect(0, i * 64, 256, 64);
      fx.fillStyle = 'rgba(0,0,0,.18)'; fx.fillRect(0, i * 64, 256, 3);
      fx.fillRect((i * 97) % 256, i * 64, 3, 64);
    }
    add(root, Node({ geo: 'quad', t: [0, 0, 1], r: [-Math.PI / 2, 0, 0], s: [28, 18, 1], tex: this._texture(fc, true), uv: [7, 4.5] }));

    // dinding belakang + wainscot
    box(root, '#f1e2b4', [0, 5.5, -5.3], [28, 11, 0.2]);
    box(root, '#cfa86b', [0, 1.3, -5.15], [28, 2.6, 0.12]);

    // papan tulis
    box(root, '#7a4b25', [0, 7.0, -5.0], [7.7, 4.1, 0.16]);
    this.boardCanvas = canvasOf(1024, 512);
    this.boardTex = this._texture(this.boardCanvas);
    this.board = add(root, Node({ geo: 'quad', t: [0, 7.0, -4.9], s: [7.2, 3.6, 1], tex: this.boardTex, unlit: 1 }));
    box(root, '#e8e2d0', [-2.6, 5.08, -4.85], [0.9, 0.12, 0.18]);
    box(root, '#e8b0b8', [-1.4, 5.08, -4.85], [0.5, 0.12, 0.18]);

    // jendela
    box(root, '#ffffff', [6.6, 6.6, -5.1], [2.9, 3.7, 0.14]);
    box(root, '#8fd0f5', [6.6, 6.6, -5.0], [2.5, 3.3, 0.1], { unlit: 0.6 });
    box(root, '#ffffff', [6.6, 6.6, -4.93], [0.12, 3.3, 0.1]);
    box(root, '#ffffff', [6.6, 6.6, -4.93], [2.5, 0.12, 0.1]);

    // rak buku
    box(root, '#8a5a2b', [-6.7, 2.4, -4.6], [2.6, 4.8, 0.9]);
    var bookCols = ['#d64545', '#2d6cdf', '#2e9d5b', '#f2b632', '#8e5bd6', '#e07b39'];
    for (var row = 0; row < 3; row++) {
      box(root, '#6d4521', [-6.7, 1.0 + row * 1.5, -4.1], [2.5, 0.1, 0.1]);
      for (var b = 0; b < 6; b++) {
        box(root, bookCols[(b + row * 2) % bookCols.length], [-7.65 + b * 0.38, 1.45 + row * 1.5, -4.2], [0.3, 0.7 + (b % 3) * 0.1, 0.5]);
      }
    }

    // bendera hias
    var flagCols = ['#e8505b', '#f2b632', '#2e9d5b', '#2d6cdf', '#8e5bd6'];
    for (var f = 0; f < 15; f++) {
      box(root, flagCols[f % 5], [-7 + f, 9.6, -4.95], [0.6, 0.75, 0.05], { r: [0, 0, Math.PI / 4] });
    }

    // meja + kaki
    var table = add(root, Node({ t: [0, 0, 0.7] }));
    box(table, '#c98d52', [0, 2.2, 0], [8.4, 0.3, 2.6]);
    box(table, '#a8713a', [0, 1.98, 1.2], [8.4, 0.16, 0.1]);
    [[-3.9, -1.1], [3.9, -1.1], [-3.9, 1.1], [3.9, 1.1]].forEach(function (p) {
      box(table, '#a8713a', [p[0], 1.05, p[1]], [0.3, 2.1, 0.3]);
    });
    // sekat
    box(root, '#dfe6ee', [0, 3.1, 0.5], [0.08, 1.5, 2.2]);
    box(root, '#b8c2cf', [0, 2.38, 0.5], [0.3, 0.06, 2.3]);

    // kertas angka
    this.papers = {};
    [-2.1, 2.1].forEach(function (x, idx) {
      var c = canvasOf(256, 160);
      var node = add(root, Node({ geo: 'quad', t: [x, 2.43, 1.3], r: [-1.42, 0, 0], s: [1.9, 1.15, 1], tex: self._texture(c), unlit: 0.5 }));
      self.papers[idx] = { node: node, canvas: c, text: null };
    });

    // karakter: indeks 0 = pemain (kiri), 1 = lawan (kanan)
    this.chars = [
      this._makeChar(root, -2.1, { shirt: '#2d6cdf', hair: '#5a3418', skin: '#f3c9a0', star: true }),
      this._makeChar(root, 2.1, { shirt: '#2b2b34', hair: '#e8742a', skin: '#f6d2ae', long: true })
    ];

    // penanda giliran
    this.marker = add(root, Node({ geo: 'box', color: rgb('#f7c531'), s: [0.34, 0.34, 0.34], r: [0.6, 0, Math.PI / 4], visible: false, unlit: 0.5 }));

    // gelembung ucapan
    this.bubble = { canvas: canvasOf(384, 224), node: null, t: 0, who: 0 };
    this.bubble.node = add(root, Node({ geo: 'quad', s: [2.5, 1.46, 1], tex: this._texture(this.bubble.canvas), unlit: 1, transparent: true, visible: false }));
  };

  GuessQuiz3D.prototype._makeChar = function (root, x, o) {
    var c = { x: x, node: add(root, Node({ t: [x, 0, -0.9] })), armTarget: [-1.1, -1.1], arm: [-1.1, -1.1], hop: 0, id: null };
    var n = c.node;
    box(n, o.shirt, [0, 2.5, 0], [1.5, 1.5, 0.9]);
    if (o.star) box(n, '#f7c531', [0, 2.65, 0.46], [0.36, 0.36, 0.04], { r: [0, 0, Math.PI / 4] });
    c.head = add(n, Node({ t: [0, 3.95, 0.05] }));
    box(c.head, o.skin, [0, 0, 0], [1.05, 1.0, 1.0]);
    box(c.head, o.hair, [0, 0.58, -0.02], [1.15, 0.32, 1.1]);
    box(c.head, o.hair, [0, 0.05, -0.48], [1.15, 1.0, 0.2]);
    box(c.head, o.hair, [-0.55, 0.38, 0.05], [0.16, 0.4, 1.0]);
    box(c.head, o.hair, [0.55, 0.38, 0.05], [0.16, 0.4, 1.0]);
    if (o.long) {
      box(c.head, o.hair, [-0.6, -0.25, -0.05], [0.2, 1.2, 0.9]);
      box(c.head, o.hair, [0.6, -0.25, -0.05], [0.2, 1.2, 0.9]);
    }
    box(c.head, '#222831', [-0.26, 0.06, 0.51], [0.14, 0.2, 0.04]);
    box(c.head, '#222831', [0.26, 0.06, 0.51], [0.14, 0.2, 0.04]);
    c.mouth = box(c.head, '#8a2f2f', [0, -0.26, 0.51], [0.3, 0.07, 0.04]);
    c.arms = [-1, 1].map(function (side) {
      var pivot = add(n, Node({ t: [side * 0.92, 3.0, 0.05] }));
      box(pivot, o.shirt, [0, -0.475, 0], [0.34, 0.95, 0.34]);
      box(pivot, o.skin, [0, -1.02, 0], [0.38, 0.38, 0.38]);
      return pivot;
    });
    // papan nama
    var tc = canvasOf(512, 160);
    c.tag = { canvas: tc, key: '' };
    c.tag.node = add(root, Node({ geo: 'quad', t: [x, 5.1, 0.2], s: [2.4, 0.75, 1], tex: this._texture(tc), unlit: 1, transparent: true }));
    return c;
  };

  /* ---------------------------------------------------------------- state -> adegan */
  GuessQuiz3D.prototype.update = function (s) {
    if (!this.ok) return;
    var prev = this.prev;
    this.state = s;
    this.chars[0].id = s.you.id;
    this.chars[1].id = s.opponent.id;

    this._setPaper(0, String(s.you.secret));
    this._setPaper(1, s.status === 'finished' && s.opponent.secret !== null ? String(s.opponent.secret) : '?');
    this._setTag(0, s, true);
    this._setTag(1, s, false);

    if (prev) {
      // tebakan baru -> gelembung ucapan
      if (s.history.length > prev.histLen) {
        var h = s.history[s.history.length - 1];
        this._showBubble(h.player_id === s.you.id ? 0 : 1, h);
      }
      if (s.you.score > prev.you) this._burst(0, ['#f7c531', '#2e9d5b', '#ffffff']);
      if (s.opponent.score > prev.opp) this._burst(1, ['#f7c531', '#2e9d5b', '#ffffff']);
      var slot = s.question ? s.question.slot : null;
      if (slot !== null && slot !== prev.slot) this.boardPop = 1;
    }
    this.prev = { histLen: s.history.length, you: s.you.score, opp: s.opponent.score, slot: s.question ? s.question.slot : null };
  };

  GuessQuiz3D.prototype._setPaper = function (i, text) {
    var p = this.papers[i];
    if (p.text === text) return;
    p.text = text;
    var ctx = p.canvas.getContext('2d');
    ctx.fillStyle = '#fffdf6'; ctx.fillRect(0, 0, 256, 160);
    ctx.strokeStyle = '#d8d2c0'; ctx.lineWidth = 6; ctx.strokeRect(3, 3, 250, 154);
    ctx.fillStyle = '#222831'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.font = 'bold ' + (text.length > 2 ? 92 : 110) + 'px ' + FONT;
    ctx.fillText(text, 128, 86);
    this._upload(this._paperTex(i));
  };
  GuessQuiz3D.prototype._paperTex = function (i) { return this.papers[i].node.tex; };

  GuessQuiz3D.prototype._setTag = function (i, s, isYou) {
    var c = this.chars[i];
    var who = isYou ? s.you : s.opponent;
    var active = s.status === 'playing' && s.turn === who.id;
    var line1 = s.status === 'finished' ? (s.winner === who.id ? 'Menang!' : 'Kalah') : (active ? 'Menebak…' : 'Menunggu…');
    var label = isYou ? 'Kamu' : who.name;
    var bot = !isYou && who.is_bot;
    var key = line1 + '|' + label + '|' + bot + '|' + active;
    if (c.tag.key === key) return;
    c.tag.key = key;
    var ctx = c.tag.canvas.getContext('2d');
    ctx.clearRect(0, 0, 512, 160);
    ctx.fillStyle = active ? 'rgba(247,197,49,.95)' : 'rgba(20,24,33,.82)';
    roundRect(ctx, 6, 6, 500, 148, 30); ctx.fill();
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = active ? '#3b2a00' : '#d7dde8';
    ctx.font = '600 44px ' + FONT;
    ctx.fillText(line1, 256, 52);
    ctx.fillStyle = active ? '#1f1500' : '#ffffff';
    ctx.font = 'bold 58px ' + FONT;
    if (bot) {
      var w = ctx.measureText(label).width;
      ctx.textAlign = 'left';
      var startX = 256 - (w + 120) / 2;
      ctx.fillText(label, startX, 112);
      ctx.fillStyle = '#e8505b';
      roundRect(ctx, startX + w + 16, 88, 104, 48, 12); ctx.fill();
      ctx.fillStyle = '#fff'; ctx.font = 'bold 34px ' + FONT; ctx.textAlign = 'center';
      ctx.fillText('BOT', startX + w + 68, 113);
    } else {
      ctx.fillText(label, 256, 112);
    }
    this._upload(c.tag.node.tex);
  };

  GuessQuiz3D.prototype._showBubble = function (who, h) {
    var b = this.bubble;
    var ctx = b.canvas.getContext('2d');
    var color = h.result === 'correct' ? '#2e9d5b' : '#2d6cdf';
    var text = { higher: 'terlalu kecil', lower: 'terlalu besar', correct: 'TEPAT!' }[h.result];
    ctx.clearRect(0, 0, 384, 224);
    ctx.fillStyle = '#ffffff'; ctx.strokeStyle = color; ctx.lineWidth = 8;
    roundRect(ctx, 8, 8, 368, 160, 34); ctx.fill(); ctx.stroke();
    ctx.beginPath(); ctx.moveTo(150, 166); ctx.lineTo(192, 218); ctx.lineTo(222, 166); ctx.closePath();
    ctx.fill(); ctx.stroke();
    ctx.fillStyle = '#fff'; ctx.fillRect(160, 160, 52, 12);
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillStyle = '#222831'; ctx.font = 'bold 82px ' + FONT;
    ctx.fillText(String(h.value), 192, 62);
    ctx.fillStyle = color; ctx.font = 'bold 44px ' + FONT;
    ctx.fillText(text, 192, 124);
    this._upload(b.node.tex);
    b.who = who; b.t = 3.4; b.node.visible = true;
    if (h.result === 'correct') this._burst(who, ['#f7c531', '#e8505b', '#2d6cdf']);
  };

  GuessQuiz3D.prototype._burst = function (who, colors) {
    var c = this.chars[who];
    for (var i = 0; i < 16; i++) {
      var a = Math.random() * Math.PI * 2, sp = 1.6 + Math.random() * 2.4;
      var node = box(this.root, colors[i % colors.length], [c.x, 4.6, -0.2],
        [0.2, 0.2, 0.2], { unlit: 0.6 });
      this.particles.push({ node: node, v: [Math.cos(a) * sp, 3 + Math.random() * 2.5, Math.sin(a) * sp * 0.5], life: 1.3 });
    }
    c.hop = 1;
  };

  /* ---------------------------------------------------------------- papan tulis */
  GuessQuiz3D.prototype._drawBoard = function (now) {
    var s = this.state;
    if (!s) return;
    var lines = [];
    var mode;
    if (s.status === 'finished') {
      mode = 'end';
      lines = [s.winner === s.you.id ? 'KAMU MENANG!' : s.opponent.name.toUpperCase() + ' MENANG!',
        s.winner === s.you.id ? 'Angka ' + s.opponent.name + ': ' + s.opponent.secret : 'Angkanya: ' + s.opponent.secret];
    } else if (s.question) {
      mode = 'q';
      lines = [Math.max(0, Math.ceil(s.question.closes_at - now)), s.question.slot, s.question.body];
    } else {
      mode = 'idle';
      lines = [s.board.min + ' – ' + s.board.max, Math.max(0, Math.ceil(s.next_question_at - now)), s.board.remaining];
    }
    var key = mode + '|' + lines.join('|');
    if (key === this.boardKey) return;
    this.boardKey = key;

    var ctx = this.boardCanvas.getContext('2d');
    var W = 1024, H = 512;
    var g = ctx.createLinearGradient(0, 0, 0, H);
    g.addColorStop(0, '#356650'); g.addColorStop(1, '#2a5240');
    ctx.fillStyle = g; ctx.fillRect(0, 0, W, H);
    ctx.fillStyle = 'rgba(255,255,255,.05)';
    for (var i = 0; i < 6; i++) ctx.fillRect(40 + i * 160, 30 + (i % 3) * 120, 220, 70);
    ctx.textAlign = 'center'; ctx.textBaseline = 'middle'; ctx.fillStyle = '#f4f1e6';

    if (mode === 'end') {
      ctx.font = 'bold 96px ' + FONT; ctx.fillText(lines[0], W / 2, 200);
      ctx.font = '600 64px ' + FONT; ctx.fillStyle = '#f7d56a'; ctx.fillText(lines[1], W / 2, 330);
    } else if (mode === 'q') {
      ctx.font = 'bold 44px ' + FONT; ctx.fillStyle = '#f7d56a';
      ctx.fillText('SOAL #' + lines[1] + '   ·   tutup ' + lines[0] + ' dtk', W / 2, 58);
      ctx.fillStyle = '#f4f1e6'; ctx.font = '600 52px ' + FONT;
      var wrapped = wrapText(ctx, lines[2], W - 120);
      var size = wrapped.length > 3 ? 40 : 52;
      ctx.font = '600 ' + size + 'px ' + FONT;
      wrapped = wrapText(ctx, lines[2], W - 120).slice(0, 5);
      var y0 = 270 - (wrapped.length - 1) * size * 0.6;
      wrapped.forEach(function (l, k) { ctx.fillText(l, W / 2, y0 + k * size * 1.2); });
    } else {
      ctx.font = 'bold 78px ' + FONT; ctx.fillText('TEBAK ANGKANYA!', W / 2, 92);
      ctx.font = 'bold 168px ' + FONT; ctx.fillStyle = '#f7d56a'; ctx.fillText(lines[0], W / 2, 262);
      ctx.fillStyle = '#f4f1e6'; ctx.font = '600 40px ' + FONT;
      ctx.fillText(lines[2] + ' angka masih mungkin', W / 2, 372);
      ctx.fillStyle = 'rgba(255,255,255,.85)'; ctx.font = '600 44px ' + FONT;
      ctx.fillText('Soal berikutnya: ' + lines[1] + ' dtk', W / 2, 450);
    }
    this._upload(this.boardTex);
  };

  /* ---------------------------------------------------------------- frame */
  GuessQuiz3D.prototype._frame = function () {
    var gl = this.gl;
    var nowMs = performance.now();
    var dt = Math.min(0.05, (nowMs - this.last) / 1000);
    this.last = nowMs;
    var t = (nowMs - this.t0) / 1000;
    var s = this.state;

    if (s) this._drawBoard(this.game.serverNow());
    this._animate(dt, t, s);

    var sway = Math.sin(t * 0.35) * 0.45;
    var aspect = this.canvas.width / this.canvas.height;
    var fov = (aspect < 1.3 ? 52 : 40) * Math.PI / 180;
    var vp = M4.mul(M4.perspective(fov, aspect, 0.5, 80),
      M4.lookAt([sway, 5.3, 12.6], [0, 4.2, -1], [0, 1, 0]));

    gl.clearColor(0.81, 0.85, 0.89, 1);
    gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
    gl.uniformMatrix4fv(this.u.uVP, false, new Float32Array(vp));

    var opaque = [], trans = [];
    this._collect(this.root, M4.id(), opaque, trans);
    gl.depthMask(true);
    opaque.forEach(this._draw, this);
    gl.depthMask(false);
    trans.forEach(this._draw, this);
    gl.depthMask(true);
  };

  GuessQuiz3D.prototype._collect = function (n, parentM, opaque, trans) {
    if (!n.visible) return;
    var M = M4.mul(parentM, localMatrix(n));
    if (n.geo) {
      var item = { n: n, model: new Float32Array(M4.mul(M, M4.scale(n.s[0], n.s[1], n.s[2]))) };
      (n.transparent ? trans : opaque).push(item);
    }
    for (var i = 0; i < n.children.length; i++) this._collect(n.children[i], M, opaque, trans);
  };

  GuessQuiz3D.prototype._draw = function (it) {
    var gl = this.gl, u = this.u, n = it.n, g = this.geo[n.geo];
    gl.uniformMatrix4fv(u.uModel, false, it.model);
    gl.uniform3f(u.uScale, n.s[0] || 1, n.s[1] || 1, n.s[2] || 1);
    gl.uniform2f(u.uUvScale, n.uv[0], n.uv[1]);
    gl.uniform3fv(u.uColor, n.color);
    gl.uniform1f(u.uAlpha, n.alpha);
    gl.uniform1f(u.uUnlit, n.unlit);
    gl.uniform1f(u.uUseTex, n.tex ? 1 : 0);
    if (n.tex) { gl.activeTexture(gl.TEXTURE0); gl.bindTexture(gl.TEXTURE_2D, n.tex.tex); }
    gl.bindBuffer(gl.ARRAY_BUFFER, g.vb);
    gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, g.ib);
    gl.vertexAttribPointer(0, 3, gl.FLOAT, false, 32, 0);
    gl.vertexAttribPointer(1, 3, gl.FLOAT, false, 32, 12);
    gl.vertexAttribPointer(2, 2, gl.FLOAT, false, 32, 24);
    gl.drawElements(gl.TRIANGLES, g.count, gl.UNSIGNED_SHORT, 0);
  };

  GuessQuiz3D.prototype._animate = function (dt, t, s) {
    var self = this;
    var finished = s && s.status === 'finished';
    var activeIdx = -1;

    this.chars.forEach(function (c, i) {
      var turn = s && s.status === 'playing' && s.turn === c.id;
      var win = finished && s.winner === c.id;
      var lose = finished && !win;
      if (turn) activeIdx = i;

      var tgt = [-1.1, -1.1];
      var headRX = 0, headRZ = 0, jump = 0;
      if (turn) { tgt[1] = -2.6 + Math.sin(t * 7) * 0.22; headRZ = Math.sin(t * 3) * 0.08; }
      if (win) { tgt = [-3.0 + Math.sin(t * 9) * 0.3, -3.0 + Math.sin(t * 9 + 1) * 0.3]; jump = Math.abs(Math.sin(t * 5)) * 0.4; }
      if (lose) { tgt = [-0.25, -0.25]; headRX = 0.32; }
      if (c.hop > 0) { c.hop = Math.max(0, c.hop - dt * 2.2); jump += Math.sin(c.hop * Math.PI) * 0.45; }

      for (var k = 0; k < 2; k++) {
        c.arm[k] += (tgt[k] - c.arm[k]) * Math.min(1, dt * 9);
        c.arms[k].r[0] = c.arm[k];
      }
      c.head.r[0] += (headRX - c.head.r[0]) * Math.min(1, dt * 6);
      c.head.r[2] += (headRZ - c.head.r[2]) * Math.min(1, dt * 6);
      c.head.t[1] = 3.95 + Math.sin(t * 2.2 + i * 1.7) * 0.035;
      c.node.t[1] = jump;
      c.mouth.s[1] = win || (s && s.status === 'playing' && !turn) ? 0.07 : (lose ? 0.04 : 0.07);
      c.mouth.t[1] = win ? -0.22 : -0.26;
      c.mouth.s[0] = win ? 0.42 : 0.3;
    });

    // penanda giliran
    var m = this.marker;
    m.visible = activeIdx >= 0;
    if (activeIdx >= 0) {
      m.t = [this.chars[activeIdx].x, 5.85 + Math.sin(t * 4) * 0.12, 0.2];
      m.r[1] = t * 2.5;
    }

    // gelembung
    var b = this.bubble;
    if (b.t > 0) {
      b.t -= dt;
      var pop = Math.min(1, (3.4 - b.t) * 6);
      var ease = 1 - Math.pow(1 - pop, 3);
      var fade = b.t < 0.4 ? b.t / 0.4 : 1;
      b.node.s = [2.5 * ease, 1.46 * ease, 1];
      b.node.alpha = fade;
      b.node.t = [this.chars[b.who].x + (b.who === 0 ? -1.9 : 1.9), 5.0 + (1 - ease) * -0.3, 0.3];
      if (b.t <= 0) b.node.visible = false;
    }

    // papan tulis "pop" saat soal baru
    if (this.boardPop > 0) {
      this.boardPop = Math.max(0, this.boardPop - dt * 2.5);
      var k2 = 1 + Math.sin(this.boardPop * Math.PI) * 0.05;
      this.board.s = [7.2 * k2, 3.6 * k2, 1];
    }

    // partikel
    this.particles = this.particles.filter(function (p) {
      p.life -= dt;
      if (p.life <= 0) {
        var idx = self.root.children.indexOf(p.node);
        if (idx >= 0) self.root.children.splice(idx, 1);
        return false;
      }
      p.v[1] -= 9 * dt;
      p.node.t[0] += p.v[0] * dt; p.node.t[1] += p.v[1] * dt; p.node.t[2] += p.v[2] * dt;
      p.node.r[1] += dt * 6; p.node.r[0] += dt * 4;
      var sc = 0.2 * Math.min(1, p.life / 0.4);
      p.node.s = [sc, sc, sc];
      return true;
    });
  };

  global.GuessQuiz3D = GuessQuiz3D;
})(window);
