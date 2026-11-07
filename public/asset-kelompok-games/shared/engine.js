/* =====================================================================
   MV ENGINE — mesin bersama untuk game kelompok bergaya metaverse
   Dipakai oleh: arena, labirin, rebut, kata, estafet
   Model jaringan: HOST memegang aturan & kunci jawaban (layar guru /
   pemain sendiri di mode demo). Klien mengirim posisi & aksi.
   ===================================================================== */
(function () {
'use strict';
const MV = window.MV = {};
const $ = id => document.getElementById(id);
MV.$ = $;
const TILE = 16; MV.TILE = TILE;

/* ---------------- KONFIGURASI ---------------- */
const qs = new URLSearchParams(location.search);
MV.cfg = Object.assign({
  assetBase: '../assets/',
  questionsUrl: null,
  mode: qs.get('mode') || 'demo',          // demo | tab | reverb
  room: qs.get('room') || 'KELAS1',
  host: qs.get('host') === '1',
  name: qs.get('name') || '',
  char: qs.get('char') || '',
  team: qs.has('team') ? +qs.get('team') : 0,
  teams: +(qs.get('teams') || 4),
  teamSize: +(qs.get('size') || 5),
  bots: qs.get('bots') !== '0',
  lobbyUrl: '../index.html',
  speed: +(qs.get('speed') || 1),
  onFinish: null
}, window.MV_CONFIG || {});
if (MV.cfg.mode === 'demo') MV.cfg.host = true;
MV.isHost = MV.cfg.host;
MV.spectator = MV.cfg.mode !== 'demo' && MV.cfg.host;   // guru = penonton & wasit

MV.TEAMS = [
  {name: 'Merah', key: 'merah', color: '#ef4444', dark: '#991b1b'},
  {name: 'Biru', key: 'biru', color: '#3b82f6', dark: '#1e3a8a'},
  {name: 'Hijau', key: 'hijau', color: '#22c55e', dark: '#166534'},
  {name: 'Ungu', key: 'ungu', color: '#a855f7', dark: '#581c87'},
  {name: 'Oranye', key: 'oranye', color: '#f97316', dark: '#9a3412'},
  {name: 'Tosca', key: 'tosca', color: '#14b8a6', dark: '#115e59'}
];
MV.CHARS = ['siswa_putra_1','siswa_putra_2','siswa_putra_3','siswa_putra_4','siswa_putri_1','siswa_putri_2','siswa_putri_hijab_1','siswa_putri_hijab_2','pramuka_putra','pramuka_putri_hijab','olahraga_putra','olahraga_putri','santai_putra_1','santai_putra_2','santai_putri_1','santai_putri_hijab'];
MV.EMOTES = ['senyum', 'ide', 'bintang', 'pesta', 'hati'];
const BOT_NAMES = ['Andi','Budi','Citra','Dewi','Eko','Fajar','Gita','Hana','Irfan','Joko','Kiki','Lina','Mira','Nanda','Oki','Putri','Raka','Sari','Tono','Umi','Vina','Wawan','Yudi','Zahra','Bayu','Dimas','Fitri','Galih','Intan','Rizky','Salsa','Teguh','Wulan','Yoga','Nisa','Arif'];

/* ---------------- UTIL ---------------- */
MV.clamp = (v, a, b) => Math.max(a, Math.min(b, v));
MV.esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
MV.shuffle = a => { for (let i = a.length - 1; i > 0; i--) { const j = Math.floor(Math.random() * (i + 1)); [a[i], a[j]] = [a[j], a[i]]; } return a; };
MV.pick = a => a[Math.floor(Math.random() * a.length)];
MV.rng = seed => { let s = seed >>> 0 || 1; return () => { s ^= s << 13; s ^= s >>> 17; s ^= s << 5; return ((s >>> 0) % 100000) / 100000; }; };
MV.fmt = t => { t = Math.max(0, Math.ceil(t)); return Math.floor(t / 60) + ':' + String(t % 60).padStart(2, '0'); };
MV.uid = () => Math.random().toString(36).slice(2, 9);
MV.dist2 = (a, b) => (a.x - b.x) ** 2 + (a.y - b.y) ** 2;

/* ---------------- AUDIO ---------------- */
let actx; MV.soundOn = true;
function beep(f, d = .1, type = 'sine', v = .1, delay = 0) {
  if (!MV.soundOn) return;
  try {
    actx = actx || new (window.AudioContext || window.webkitAudioContext)();
    const t = actx.currentTime + delay, o = actx.createOscillator(), g = actx.createGain();
    o.type = type; o.frequency.setValueAtTime(f, t); g.gain.setValueAtTime(v, t);
    g.gain.exponentialRampToValueAtTime(.0001, t + d);
    o.connect(g); g.connect(actx.destination); o.start(t); o.stop(t + d);
  } catch (e) {}
}
MV.sfx = {
  pick: () => { beep(880, .07); beep(1320, .12, 'sine', .1, .06); },
  good: () => [523, 659, 784].forEach((f, i) => beep(f, .14, 'triangle', .12, i * .09)),
  bad: () => { beep(260, .18, 'sawtooth', .07); beep(190, .28, 'sawtooth', .07, .15); },
  open: () => { beep(330, .1, 'square', .05); beep(495, .16, 'square', .05, .1); },
  pop: () => beep(700, .06, 'triangle', .08),
  tick: () => beep(1000, .04, 'square', .03),
  go: () => { beep(523, .12, 'square', .06); beep(1047, .25, 'square', .06, .12); },
  win: () => [523, 659, 784, 1047, 784, 1047].forEach((f, i) => beep(f, .18, 'triangle', .12, i * .13))
};

/* ---------------- SOAL ---------------- */
MV.DEFAULT_QUESTIONS = [
  {pertanyaan:"Hasil dari 15 × 4 − 20 adalah …", pilihan:["40","50","60","80"], jawaban:0, petunjuk:"Kalikan dulu, baru kurangi.", pembahasan:"15 × 4 = 60, lalu 60 − 20 = 40."},
  {pertanyaan:"Organ yang memompa darah ke seluruh tubuh adalah …", pilihan:["Paru-paru","Hati","Jantung","Ginjal"], jawaban:2, petunjuk:"Letaknya di dada, berdetak terus.", pembahasan:"Jantung memompa darah lewat pembuluh darah."},
  {pertanyaan:"Bahasa Inggris dari 'perpustakaan' adalah …", pilihan:["Bookstore","Library","Laboratory","Classroom"], jawaban:1, petunjuk:"Bukan tempat membeli buku.", pembahasan:"Library = perpustakaan, bookstore = toko buku."},
  {pertanyaan:"Bentuk sederhana dari 18/24 adalah …", pilihan:["2/3","3/4","4/5","6/8"], jawaban:1, petunjuk:"Bagi pembilang & penyebut dengan FPB-nya (6).", pembahasan:"18 ÷ 6 = 3, 24 ÷ 6 = 4 → 3/4."},
  {pertanyaan:"Proklamasi kemerdekaan Indonesia dibacakan pada …", pilihan:["17 Agustus 1945","20 Mei 1908","28 Oktober 1928","1 Juni 1945"], jawaban:0, petunjuk:"Diperingati setiap HUT RI.", pembahasan:"Dibacakan Soekarno–Hatta, 17 Agustus 1945."},
  {pertanyaan:"Satuan SI untuk gaya adalah …", pilihan:["Joule","Watt","Newton","Pascal"], jawaban:2, petunjuk:"Nama ilmuwan penemu hukum gerak.", pembahasan:"Gaya diukur dalam Newton (N)."},
  {pertanyaan:"Kata baku di bawah ini adalah …", pilihan:["Apotik","Nasehat","Kualitas","Resiko"], jawaban:2, petunjuk:"Cek KBBI: apotek, nasihat, risiko.", pembahasan:"Yang baku: kualitas."},
  {pertanyaan:"Jika x + 7 = 19, maka x = …", pilihan:["10","11","12","26"], jawaban:2, petunjuk:"Pindahkan 7 ke ruas kanan.", pembahasan:"x = 19 − 7 = 12."},
  {pertanyaan:"Tumbuhan membuat makanan sendiri melalui proses …", pilihan:["Respirasi","Fotosintesis","Transpirasi","Evaporasi"], jawaban:1, petunjuk:"Butuh cahaya matahari & klorofil.", pembahasan:"Fotosintesis menghasilkan glukosa & oksigen."},
  {pertanyaan:"Sila ke-3 Pancasila berbunyi …", pilihan:["Ketuhanan Yang Maha Esa","Persatuan Indonesia","Kemanusiaan yang adil dan beradab","Keadilan sosial bagi seluruh rakyat Indonesia"], jawaban:1, petunjuk:"Lambangnya pohon beringin.", pembahasan:"Sila ketiga: Persatuan Indonesia."},
  {pertanyaan:"Luas persegi dengan sisi 9 cm adalah …", pilihan:["36 cm²","72 cm²","81 cm²","18 cm²"], jawaban:2, petunjuk:"Luas = sisi × sisi.", pembahasan:"9 × 9 = 81 cm²."},
  {pertanyaan:"She ___ to school every day.", pilihan:["go","goes","going","gone"], jawaban:1, petunjuk:"Simple present, subjek orang ketiga tunggal.", pembahasan:"She/he/it + kata kerja + s/es → goes."},
  {pertanyaan:"Planet terbesar di tata surya adalah …", pilihan:["Saturnus","Bumi","Jupiter","Neptunus"], jawaban:2, petunjuk:"Punya bintik merah raksasa.", pembahasan:"Jupiter adalah planet terbesar."},
  {pertanyaan:"KPK dari 6 dan 8 adalah …", pilihan:["12","24","48","2"], jawaban:1, petunjuk:"Kelipatan 8: 8, 16, 24, …", pembahasan:"KPK 6 dan 8 = 24."},
  {pertanyaan:"Benua terluas di dunia adalah …", pilihan:["Afrika","Amerika","Asia","Eropa"], jawaban:2, petunjuk:"Indonesia ada di benua ini.", pembahasan:"Asia adalah benua terluas."},
  {pertanyaan:"Kerajaan Hindu tertua di Indonesia adalah …", pilihan:["Majapahit","Kutai","Sriwijaya","Mataram"], jawaban:1, petunjuk:"Letaknya di Kalimantan Timur.", pembahasan:"Kutai, sekitar abad ke-4 M."},
  {pertanyaan:"Hasil dari (−8) + 15 − (−3) adalah …", pilihan:["4","10","−4","26"], jawaban:1, petunjuk:"Mengurangi bilangan negatif = menambah.", pembahasan:"−8 + 15 = 7; 7 + 3 = 10."},
  {pertanyaan:"Perubahan wujud dari cair menjadi gas disebut …", pilihan:["Membeku","Mencair","Menguap","Mengembun"], jawaban:2, petunjuk:"Terjadi saat air dipanaskan.", pembahasan:"Cair → gas = menguap."},
  {pertanyaan:"Bentuk past tense dari 'eat' adalah …", pilihan:["eated","ate","eaten","eats"], jawaban:1, petunjuk:"Kata kerja tidak beraturan.", pembahasan:"eat – ate – eaten."},
  {pertanyaan:"Gagasan utama sebuah paragraf disebut …", pilihan:["Kalimat penjelas","Ide pokok","Kesimpulan","Judul"], jawaban:1, petunjuk:"Inti yang dibahas paragraf.", pembahasan:"Ide pokok = gagasan utama."},
  {pertanyaan:"Keliling lingkaran berjari-jari 7 cm (π = 22/7) adalah …", pilihan:["22 cm","44 cm","154 cm","88 cm"], jawaban:1, petunjuk:"K = 2 × π × r.", pembahasan:"2 × 22/7 × 7 = 44 cm."},
  {pertanyaan:"Lembaga yang membentuk undang-undang bersama presiden adalah …", pilihan:["MA","DPR","BPK","KPU"], jawaban:1, petunjuk:"Wakil rakyat di Senayan.", pembahasan:"DPR memegang kekuasaan membentuk UU."},
  {pertanyaan:"Hewan yang aktif pada malam hari disebut …", pilihan:["Diurnal","Nokturnal","Herbivora","Omnivora"], jawaban:1, petunjuk:"Contohnya kelelawar & burung hantu.", pembahasan:"Nokturnal = aktif malam hari."},
  {pertanyaan:"Garis khayal yang membagi bumi menjadi utara dan selatan adalah …", pilihan:["Garis bujur","Khatulistiwa","Garis meridian","Garis balik utara"], jawaban:1, petunjuk:"Melewati Pontianak.", pembahasan:"Khatulistiwa = lintang 0°."}
];
function normalize(q) {
  const text = q.pertanyaan ?? q.question ?? q.soal ?? '';
  let rawOpts = q.pilihan ?? q.options ?? q.opsi ?? [];
  if (typeof rawOpts === 'string') {
    try { rawOpts = JSON.parse(rawOpts); } catch(e){ rawOpts = []; }
  }
  let opts = [];
  let correctFromOpts = -1;
  if (Array.isArray(rawOpts)) {
    opts = rawOpts.map((o, idx) => {
      if (typeof o === 'object' && o !== null) {
        if (o.benar || o.is_correct) correctFromOpts = idx;
        return o.teks ?? o.text ?? o.pilihan ?? '';
      }
      return String(o);
    });
  }
  let ans = q.jawaban ?? q.answer ?? q.kunci ?? 0;
  if (correctFromOpts >= 0) {
    ans = correctFromOpts;
  } else if (typeof ans === 'string') {
    const i = opts.indexOf(ans);
    if (i >= 0) ans = i;
    else if (/^[A-Ea-e]$/.test(ans.trim())) ans = 'ABCDE'.indexOf(ans.trim().toUpperCase());
    else ans = parseInt(ans, 10) || 0;
  } else {
    ans = parseInt(ans, 10) || 0;
  }
  if (ans < 0) ans = 0;
  return {text, opts, ans, hint: q.petunjuk ?? q.hint ?? '', why: q.pembahasan ?? q.explanation ?? ''};
}
MV.normalizeQ = normalize;
let QALL = [], QPOOL = [];
MV.loadQuestions = async () => {
  if (MV.cfg.questions && Array.isArray(MV.cfg.questions) && MV.cfg.questions.length > 0) {
    const qs = MV.cfg.questions.map(normalize).filter(q => q.text && q.opts.length >= 2);
    if (qs.length) { QALL = qs; return; }
  }
  if (MV.cfg.questionsUrl) {
    try {
      const r = await fetch(MV.cfg.questionsUrl, {headers: {Accept: 'application/json'}, credentials: 'same-origin'});
      if (r.ok) {
        const j = await r.json();
        const arr = Array.isArray(j) ? j : (j.data || j.questions || []);
        const qs2 = arr.map(normalize).filter(q => q.text && q.opts.length >= 2);
        if (qs2.length) { QALL = qs2; return; }
      }
    } catch (e) {}
    MV.toast('⚠️ Soal dari server gagal dimuat, memakai soal contoh.');
  }
  QALL = (MV.DEFAULT_QUESTIONS || []).map(normalize);
};
MV.nextQ = () => {
  if (!QPOOL.length) {
    if (!QALL || !QALL.length) {
      QALL = (MV.DEFAULT_QUESTIONS || []).map(normalize);
    }
    QPOOL = MV.shuffle([...QALL]);
  }
  const item = QPOOL.pop();
  return item || (QALL && QALL[0]) || normalize(MV.DEFAULT_QUESTIONS[0]);
};
MV.publicQ = q => ({text: q ? q.text : '', opts: q ? q.opts : [], hint: q ? q.hint : ''});   // tanpa kunci jawaban

/* ---------------- ASSET ---------------- */
const IMG = {}; MV.IMG = IMG;
MV.img = k => IMG[k];
function commonAssets() {
  const a = [];
  ['rumput_1','rumput_2','rumput_3','rumput_4','rumput_bunga','rumput_tinggi','paving_batu','lantai_1','lantai_2','lantai_3','lantai_lumut','lantai_start','lintasan/lurus_horizontal','lintasan/garis_finish'].forEach(n => a.push('tiles/' + n));
  ['nw','n','ne','w','c','e','sw','s','se','inw','ine','isw','ise'].forEach(k => a.push('tiles/jalan_tanah/' + k));
  for (let m = 0; m < 16; m++) a.push('tiles/pagar/pagar_' + m);
  ['pohon_besar','pohon_bulat','pohon_cemara','semak','semak_bunga','bangku_horizontal','lampu_taman_nyala','air_mancur_1','air_mancur_2','petak_bunga','tempat_sampah','batu_besar'].forEach(n => a.push('props/' + n));
  MV.CHARS.forEach(c => a.push('karakter/' + c)); a.push('karakter/bayangan');
  ['senyum','ide','bintang','pesta','hati','tanya','seru','keringat'].forEach(e => a.push('emote/emote_' + e));
  MV.TEAMS.forEach(t => a.push('kelompok/cincin_' + t.key));
  return a;
}
function loadImages(list, onProg) {
  let done = 0; const failed = [];
  return Promise.all(list.map(p => new Promise(res => {
    if (IMG[p]) { done++; return res(); }
    const im = new Image();
    im.onload = () => { IMG[p] = im; done++; onProg(done / list.length); res(); };
    im.onerror = () => { failed.push(p); done++; res(); };
    im.src = MV.cfg.assetBase + p + '.png';
  }))).then(() => failed);
}

/* ---------------- DUNIA (peta ASCII) ---------------- */
const LEGEND = {
  '#': {g: 'grass', hedge: true, solid: true},
  '.': {g: 'grass'}, ' ': {g: 'grass'},
  '=': {g: 'path'}, 'p': {g: 'pave'}, 'g': {g: 'gravel'},
  'T': {g: 'grass', prop: 'props/pohon_besar', solid: true},
  'R': {g: 'grass', prop: 'props/pohon_bulat', solid: true},
  'C': {g: 'grass', prop: 'props/pohon_cemara', solid: true},
  's': {g: 'grass', prop: 'props/semak', solid: true},
  'h': {g: 'grass', prop: 'props/semak_bunga', solid: true},
  'r': {g: 'grass', prop: 'props/batu_besar', solid: true},
  'k': {g: 'pave', prop: 'props/tempat_sampah', solid: true},
  'l': {g: 'pave', prop: 'props/lampu_taman_nyala', solid: true},
  'b': {g: 'pave', prop: 'props/bangku_horizontal'},
  'f': {g: 'grass', prop: 'props/petak_bunga'},
  'o': {g: 'pave', fountain: true, solid: true}
};
MV.world = null;
/* penyusun peta lewat kode */
MV.mapBuilder = (W, H, fill = '.') => {
  const g = Array.from({length: H}, () => Array(W).fill(fill));
  const b = {
    W, H, g,
    set: (x, y, c) => { if (x >= 0 && y >= 0 && x < W && y < H) g[y][x] = c; return b; },
    get: (x, y) => (x >= 0 && y >= 0 && x < W && y < H) ? g[y][x] : '#',
    rect: (x0, y0, x1, y1, c) => { for (let y = y0; y <= y1; y++) for (let x = x0; x <= x1; x++) b.set(x, y, c); return b; },
    border: (c = '#') => { for (let x = 0; x < W; x++) { b.set(x, 0, c); b.set(x, H - 1, c); } for (let y = 0; y < H; y++) { b.set(0, y, c); b.set(W - 1, y, c); } return b; },
    scatter: (chars, n, seed, ok) => { const r = MV.rng(seed); for (let i = 0, k = 0; i < n && k < n * 40; k++) { const x = 1 + Math.floor(r() * (W - 2)), y = 1 + Math.floor(r() * (H - 2)); if (g[y][x] === '.' && (!ok || ok(x, y))) { g[y][x] = chars[Math.floor(r() * chars.length)]; i++; } } return b; },
    rows: () => g.map(r => r.join(''))
  };
  return b;
};
MV.buildWorld = (rows, opt = {}) => {
  const H = rows.length, W = Math.max(...rows.map(r => r.length));
  const legend = Object.assign({}, LEGEND, opt.legend || {});
  const cell = (x, y) => (rows[y] && rows[y][x] !== undefined) ? rows[y][x] : '#';
  const ground = [], solid = [], markers = {}, props = [];
  for (let y = 0; y < H; y++) {
    ground.push([]); solid.push([]);
    for (let x = 0; x < W; x++) {
      const ch = cell(x, y);
      let L = legend[ch];
      if (!L) { L = {g: (opt.markerGround && opt.markerGround[ch]) || 'pave'}; (markers[ch] = markers[ch] || []).push([x, y]); }
      ground[y].push(L.g); solid[y].push(!!L.solid);
      if (L.prop) props.push({key: L.prop, tx: x, ty: y});
      if (L.fountain) props.push({key: 'fountain', tx: x, ty: y});
    }
  }
  // air mancur: blok 3x2 padat di sekitar titiknya
  props.filter(p => p.key === 'fountain').forEach(p => {
    for (let dy = -1; dy <= 0; dy++) for (let dx = -1; dx <= 1; dx++) if (solid[p.ty + dy]) solid[p.ty + dy][p.tx + dx] = true;
  });
  const w = {W, H, rows, ground, solid, markers, props, hedge: (x, y) => cell(x, y) === '#'};
  MV.world = w;
  buildStatic(w, opt);
  return w;
};
function pathKind(isP, x, y) {
  const n = isP(x, y - 1), s = isP(x, y + 1), w = isP(x - 1, y), e = isP(x + 1, y);
  if (!n && !w) return 'nw'; if (!n && !e) return 'ne'; if (!s && !w) return 'sw'; if (!s && !e) return 'se';
  if (!n) return 'n'; if (!s) return 's'; if (!w) return 'w'; if (!e) return 'e';
  if (!isP(x - 1, y - 1)) return 'inw'; if (!isP(x + 1, y - 1)) return 'ine';
  if (!isP(x - 1, y + 1)) return 'isw'; if (!isP(x + 1, y + 1)) return 'ise';
  return 'c';
}
function buildStatic(w, opt) {
  const c = document.createElement('canvas');
  c.width = w.W * TILE; c.height = w.H * TILE;
  const x2 = c.getContext('2d'); x2.imageSmoothingEnabled = false;
  const r = MV.rng(opt.seed || 99);
  const isP = (x, y) => x >= 0 && y >= 0 && x < w.W && y < w.H && (w.ground[y][x] === 'path' || w.ground[y][x] === 'pave' || String(w.ground[y][x]).startsWith('kelompok/'));
  for (let y = 0; y < w.H; y++) for (let x = 0; x < w.W; x++) {
    const g = w.ground[y][x], px = x * TILE, py = y * TILE;
    const v = r();
    const grass = v < 0.05 ? 'tiles/rumput_bunga' : v < 0.09 ? 'tiles/rumput_tinggi' : 'tiles/rumput_' + (1 + Math.floor(r() * 4));
    if (g === 'grass' || g === 'path') x2.drawImage(IMG[grass], px, py);
    if (g === 'path') x2.drawImage(IMG['tiles/jalan_tanah/' + pathKind(isP, x, y)], px, py);
    else if (g === 'pave') x2.drawImage(IMG['tiles/paving_batu'], px, py);
    else if (g === 'gravel') x2.drawImage(IMG[v < 0.12 ? 'tiles/lantai_lumut' : 'tiles/lantai_' + (1 + Math.floor(r() * 3))], px, py);
    else if (g !== 'grass' && IMG[g]) x2.drawImage(IMG[g], px, py);
  }
  if (opt.drawGround) opt.drawGround(x2, w);
  for (let y = 0; y < w.H; y++) for (let x = 0; x < w.W; x++) {
    if (w.hedge(x, y)) continue;
    if (y > 0 && w.hedge(x, y - 1)) { x2.fillStyle = 'rgba(20,40,28,.3)'; x2.fillRect(x * TILE, y * TILE, TILE, 4); }
  }
  for (let y = 0; y < w.H; y++) for (let x = 0; x < w.W; x++) {
    if (!w.hedge(x, y)) continue;
    const hx = (xx, yy) => xx < 0 || yy < 0 || xx >= w.W || yy >= w.H || w.hedge(xx, yy);
    const m = (hx(x, y - 1) ? 1 : 0) | (hx(x + 1, y) ? 2 : 0) | (hx(x, y + 1) ? 4 : 0) | (hx(x - 1, y) ? 8 : 0);
    x2.drawImage(IMG['tiles/pagar/pagar_' + m], x * TILE, y * TILE);
  }
  w.static = c;
}
MV.tileCenter = (tx, ty) => ({x: tx * TILE + 8, y: ty * TILE + 12});
MV.tileOf = (x, y) => [Math.floor(x / TILE), Math.floor((y - 3) / TILE)];
MV.solidAt = (tx, ty, av) => {
  const w = MV.world;
  if (tx < 0 || ty < 0 || tx >= w.W || ty >= w.H) return true;
  if (w.solid[ty][tx]) return true;
  return !!(MV.game.solidAt && MV.game.solidAt(tx, ty, av));
};
function blocked(av, x, y) {
  const pts = [[x - 4, y - 6], [x + 3.99, y - 6], [x - 4, y - 0.01], [x + 3.99, y - 0.01]];
  return pts.some(([px, py]) => MV.solidAt(Math.floor(px / TILE), Math.floor(py / TILE), av));
}
function moveAxis(av, dx, dy) {
  if (!dx && !dy) return false;
  if (!blocked(av, av.x + dx, av.y + dy)) { av.x += dx; av.y += dy; return true; }
  const amt = Math.abs(dx || dy);
  if (dx) {
    const cy = av.y - 3, tc = Math.floor(cy / TILE) * TILE + 8, d = tc - cy;
    if (Math.abs(d) > .2 && Math.abs(d) <= 7) { const st = Math.sign(d) * Math.min(Math.abs(d), amt); if (!blocked(av, av.x, av.y + st)) { av.y += st; return true; } }
  } else {
    const tc = Math.floor(av.x / TILE) * TILE + 8, d = tc - av.x;
    if (Math.abs(d) > .2 && Math.abs(d) <= 7) { const st = Math.sign(d) * Math.min(Math.abs(d), amt); if (!blocked(av, av.x + st, av.y)) { av.x += st; return true; } }
  }
  return false;
}
MV.bfs = (sx, sy, passable) => {
  const w = MV.world;
  const prev = new Int32Array(w.W * w.H).fill(-2);
  const q = [sy * w.W + sx]; prev[q[0]] = -1; let h = 0;
  while (h < q.length) {
    const i = q[h++], x = i % w.W, y = (i / w.W) | 0;
    for (const [dx, dy] of [[1,0],[-1,0],[0,1],[0,-1]]) {
      const nx = x + dx, ny = y + dy;
      if (nx < 0 || ny < 0 || nx >= w.W || ny >= w.H) continue;
      const j = ny * w.W + nx;
      if (prev[j] !== -2 || !passable(nx, ny)) continue;
      prev[j] = i; q.push(j);
    }
  }
  return {prev, path: (tx, ty) => {
    let i = ty * w.W + tx; if (prev[i] === -2) return null;
    const p = []; while (i !== -1) { p.push([i % w.W, (i / w.W) | 0]); i = prev[i]; }
    return p.reverse();
  }};
};

/* ---------------- AVATAR ---------------- */
MV.avatars = new Map();
MV.meId = null;
MV.me = () => MV.avatars.get(MV.meId);
MV.addAvatar = o => {
  const av = Object.assign({x: 0, y: 0, dir: 'down', moving: false, anim: 0, emote: null, chat: null, bot: null, seen: performance.now()}, o);
  MV.avatars.set(av.id, av); return av;
};
MV.teamAvatars = t => [...MV.avatars.values()].filter(a => a.team === t);
MV.inRect = (av, x0, y0, x1, y1) => { const [tx, ty] = MV.tileOf(av.x, av.y); return tx >= x0 && tx <= x1 && ty >= y0 && ty <= y1; };
MV.place = (av, tx, ty) => { av.x = tx * TILE + 8 + (Math.random() * 6 - 3); av.y = ty * TILE + 12; av.netX = av.x; av.netY = av.y; if (av.bot) av.bot.path = null; };

/* bot: jalan mengikuti BFS */
MV.botGo = (av, tx, ty) => {
  const [sx, sy] = MV.tileOf(av.x, av.y);
  if (sx === tx && sy === ty) { av.bot.path = null; return true; }
  const r = MV.bfs(sx, sy, (x, y) => !MV.solidAt(x, y, av) || (x === tx && y === ty && av.bot.allowTarget));
  const p = r.path(tx, ty);
  av.bot.path = p ? p.slice(1) : null;
  av.bot.goal = [tx, ty];
  av.bot.jx = Math.random() * 6 - 3; av.bot.jy = Math.random() * 4 - 2;
  return !!p;
};
MV.botGoNear = (av, tx, ty) => {
  const opts = [[0,1],[1,0],[-1,0],[0,-1]].map(([dx, dy]) => [tx + dx, ty + dy]).filter(([x, y]) => !MV.solidAt(x, y, av));
  if (!opts.length) return false;
  opts.sort((a, b) => ((a[0] * 16 - av.x) ** 2 + (a[1] * 16 - av.y) ** 2) - ((b[0] * 16 - av.x) ** 2 + (b[1] * 16 - av.y) ** 2));
  for (const o of opts) if (MV.botGo(av, o[0], o[1])) return true;
  return false;
};
MV.botIdle = av => !av.bot.path || !av.bot.path.length;
function stepBot(av, dt) {
  const b = av.bot; if (!b || MV.G?.paused) { av.moving = false; return; }
  if (b.wait > 0) { b.wait -= dt; av.moving = false; return; }
  if (!b.path || !b.path.length) { av.moving = false; return; }
  const [tx, ty] = b.path[0];
  const gx = tx * TILE + 8 + (b.path.length === 1 ? b.jx : 0), gy = ty * TILE + 12 + (b.path.length === 1 ? b.jy : 0);
  const dx = gx - av.x, dy = gy - av.y, d = Math.hypot(dx, dy);
  const sp = (b.speed || 46) * dt;
  if (d <= sp) { av.x = gx; av.y = gy; b.path.shift(); }
  else { av.x += dx / d * sp; av.y += dy / d * sp; }
  if (Math.abs(dx) > Math.abs(dy)) av.dir = dx > 0 ? 'right' : 'left'; else if (d > 0.1) av.dir = dy > 0 ? 'down' : 'up';
  av.moving = true; av.anim += dt * 8;
}

/* ---------------- INPUT ---------------- */
const keys = {}; MV.keys = keys;
const KEYMAP = {arrowup: 'up', w: 'up', arrowdown: 'down', s: 'down', arrowleft: 'left', a: 'left', arrowright: 'right', d: 'right'};
addEventListener('keydown', e => {
  const k = e.key.toLowerCase();
  if (MV.quiz.isOpen) {
    const i = {'1': 0, '2': 1, '3': 2, '4': 3}[k];
    if (i !== undefined) { MV.quiz.pickIdx(i); e.preventDefault(); }
    return;
  }
  if (document.activeElement && /INPUT|TEXTAREA/.test(document.activeElement.tagName)) return;
  if (KEYMAP[k]) { keys[KEYMAP[k]] = true; e.preventDefault(); }
  if (k === 'shift') keys.sprint = true;
  if (k === 'e' || k === 'enter' || k === ' ') { MV.game.onInteract && MV.game.onInteract(); e.preventDefault(); }
  if (['1', '2', '3', '4', '5'].includes(k)) MV.emote(MV.EMOTES[+k - 1]);
  if (MV.game.onKey) MV.game.onKey(k);
});
addEventListener('keyup', e => { const k = e.key.toLowerCase(); if (KEYMAP[k]) keys[KEYMAP[k]] = false; if (k === 'shift') keys.sprint = false; });
addEventListener('blur', () => { for (const k in keys) keys[k] = false; });
MV.clearKeys = () => { for (const k in keys) keys[k] = false; };

/* ---------------- JARINGAN ---------------- */
const handlers = {};
MV.on = (type, fn) => { (handlers[type] = handlers[type] || []).push(fn); if (MV.net && MV.net.listen) MV.net.listen(type); };
function dispatch(type, data, from) { (handlers[type] || []).forEach(fn => fn(data, from)); }
function makeNet() {
  const mode = MV.cfg.mode, room = MV.cfg.room;
  if (mode === 'tab' && 'BroadcastChannel' in window) {
    const bc = new BroadcastChannel('mv-' + room);
    bc.onmessage = ev => { const m = ev.data; if (m && m.from !== MV.meId) dispatch(m.t, m.d, m.from); };
    return {send: (t, d) => bc.postMessage({t, d, from: MV.meId})};
  }
  if (mode === 'reverb' || mode === 'pusher' || mode === 'echo' || mode !== 'tab') {
    // Laravel Echo dimuat lewat Vite (module, bisa terlambat) → tunggu sampai siap
    let ch = null; const want = new Set(), attached = new Set(); let tries = 0;
    const attach = t => { if (!ch || attached.has(t)) return; attached.add(t); ch.listenForWhisper(t, p => { if (p && p.from !== MV.meId) dispatch(t, p.d, p.from); }); };
    const init = () => {
      if (!window.Echo) { if (++tries === 30) MV.toast('⚠️ Laravel Echo belum dimuat. Lihat README bagian Mode Online.'); return setTimeout(init, 200); }
      ch = window.Echo.join('mv.' + room + (MV.cfg.arenaSuffix || ''));
      Object.keys(handlers).forEach(t => want.add(t));
      want.forEach(attach);
      ch.leaving(u => { if (NET_SMOOTH) NET_SMOOTH.remove('u-' + u.id); dispatch('bye', {}, 'u-' + u.id); });
    };
    init();
    return {send: (t, d) => { if (ch) ch.whisper(t, {d, from: MV.meId}); }, listen: t => { want.add(t); attach(t); }};
  }
  return {send() {}};
}
MV.send = (t, d) => MV.net && MV.net.send(t, d);
/* aksi pemain → host */
MV.act = a => {
  if (MV.isHost) MV.game.onAct && MV.game.onAct(MV.meId, a);
  else MV.send('act', a);
};
/* event host → semua */
MV.emit = e => {
  if (!MV.isHost) return;
  MV.send('ev', e);
  handleEvent(e);
};
function handleEvent(e) {
  if (e.type === 'toast') { if (!e.team || e.team === myTeam()) MV.toast(e.text); }
  else if (e.type === 'fx') { MV.burst(e.x, e.y, e.cols || ['#fbbf24', '#4ade80', '#60a5fa'], e.n || 20); if (e.text) MV.floater(e.x, e.y - 8, e.text, e.color || '#fde68a'); if (e.sfx && MV.sfx[e.sfx] && (!e.team || e.team === myTeam() || MV.spectator)) MV.sfx[e.sfx](); }
  else if (e.type === 'sfx') { if (!e.team || e.team === myTeam()) MV.sfx[e.s] && MV.sfx[e.s](); }
  else if (e.type === 'end') showResult(e.result);
  else if (e.type === 'countdown') countdown(e.n);
  else if (e.type === 'gather') { const me = MV.me(); if (me && MV.game.spawn) { const [tx, ty] = MV.game.spawn(me.team, 0); MV.place(me, tx, ty); } }
  MV.game.onEvent && MV.game.onEvent(e);
}
function myTeam() { const me = MV.me(); return me ? me.team : -1; }
MV.myTeam = myTeam;

/* STATE bersama: host → klien. Rahasia host (kunci jawaban) disimpan di MV.H, TIDAK dikirim. */
MV.G = null;
MV.H = {};
let stateDirty = false;
MV.pushState = () => { stateDirty = true; };

/* ---------------- STATISTIK SISWA (host) ---------------- */
MV.stat = (id, ok, info) => {
  const av = MV.avatars.get(id); if (!av) return;
  const s = MV.G.stats[id] = MV.G.stats[id] || {name: av.name, team: av.team, ok: 0, total: 0, bot: !!av.bot, wrong: [], answers: []};
  s.total++; if (ok) s.ok++;
  if (info) {
    if (!ok) s.wrong.push(info);
    s.answers = s.answers || [];
    s.answers.push(Object.assign({ ok }, info));
  }
};

/* ---------------- HUD ---------------- */
function buildDOM() {
  document.body.insertAdjacentHTML('beforeend', `
  <div id="loading"><div><div class="title">${MV.esc(MV.game.title)}</div><div class="bar"><div id="loadbar"></div></div><p id="loadmsg" style="margin-top:10px;color:#94a3b8;font-size:.85rem">Memuat…</p></div></div>
  <div id="hud" class="hidden">
    <div class="h-tl panel"><div class="avatar" id="hAvBox"><canvas id="hAv" width="16" height="14"></canvas></div>
      <div class="who"><b id="hName"></b><span id="hTeam"></span></div></div>
    <div class="h-tc panel"><span class="gtitle px">${MV.esc(MV.game.title.toUpperCase())}</span><span class="timer" id="hTimer">0:00</span><div class="info" id="hInfo"></div></div>
    <div class="h-tr"><div class="btns panel">
      ${MV.isHost ? '<button class="ibtn teacher" id="bTeacher">🧑‍🏫 Panel Guru</button>' : ''}
      <button class="ibtn chat-t" id="bChat" title="Chat & emote">💬</button>
      <button class="ibtn" id="bSound" title="Suara">🔊</button>
      <button class="ibtn fs" id="bFs" title="Layar penuh">⛶</button>
      <button class="ibtn exit" id="bExit" title="Keluar">⏏</button></div>
      <div class="board panel" id="hBoard"></div></div>
    <div class="h-bl panel" id="hChat"></div>
    <div class="h-bc panel" id="hEmote"></div>
    <div class="h-br panel"><div class="lbl px">PETA</div><canvas id="minimap" width="160" height="100"></canvas></div>
  </div>
  <div id="banner" class="banner panel hidden"></div>
  <div id="prompt" class="prompt hidden"></div>
  <div id="touch" class="hidden"><div class="dpad"><button class="u" data-k="up">▲</button><button class="l" data-k="left">◀</button><button class="r" data-k="right">▶</button><button class="d" data-k="down">▼</button></div><button class="act" id="tAct">E</button></div>
  <div id="quizRoot"></div><div id="overlayRoot"></div>`);
}
MV.toast = msg => {
  const live = [...document.querySelectorAll('.toast')];
  if (live.length >= 3) live[0].remove();
  const used = new Set([...document.querySelectorAll('.toast')].map(e => +e.dataset.slot));
  let slot = 0; while (used.has(slot)) slot++;
  const t = document.createElement('div'); t.className = 'toast panel'; t.textContent = msg;
  t.dataset.slot = slot; t.style.top = (66 + slot * 48) + 'px';
  document.body.appendChild(t); setTimeout(() => t.remove(), 2800);
};
MV.setInfo = html => { const el = $('hInfo'); if (el && el.innerHTML !== html) el.innerHTML = html; };
MV.setTimer = sec => { const el = $('hTimer'); if (!el) return; el.textContent = MV.fmt(sec); el.classList.toggle('low', sec <= 15 && sec > 0); };
MV.setBoard = rows => {
  const me = myTeam();
  const html = rows.map(r => `<div class="row ${r.team === me ? 'mine' : ''}"><span class="dot" style="background:${MV.TEAMS[r.team].color}"></span><span class="nm">${MV.TEAMS[r.team].name}${r.sub ? `<div class="sub">${r.sub}</div>` : ''}</span><span class="sc">${r.score}</span></div>`).join('');
  const el = $('hBoard'); if (el.innerHTML !== html) el.innerHTML = html;
};
MV.banner = (html) => { const b = $('banner'); if (!html) { b.classList.add('hidden'); return; } b.classList.remove('hidden'); b.classList.toggle('bottom', MV.spectator); if (b.innerHTML !== html) b.innerHTML = html; };
MV.prompt = (text, wx, wy) => {
  const p = $('prompt');
  if (!text) { p.classList.add('hidden'); return; }
  const s = MV.toScreen(wx, wy);
  p.classList.remove('hidden'); p.textContent = text; p.style.left = s.x + 'px'; p.style.top = s.y + 'px';
};
function countdown(n) {
  let el = document.createElement('div'); el.className = 'countdown'; document.body.appendChild(el);
  let k = n;
  const tick = () => { if (k <= 0) { el.textContent = 'MULAI!'; MV.sfx.go(); setTimeout(() => el.remove(), 700); return; } el.textContent = k; MV.sfx.tick(); k--; setTimeout(tick, 800); };
  tick();
}

/* ---------------- QUICK CHAT & EMOTE ---------------- */
MV.say = text => {
  const me = MV.me(); if (!me) return;
  me.chat = {text, t: 3.5};
  MV.send('chat', {id: me.id, text});
  if (MV.isHost && MV.game.onChat) MV.game.onChat(me, text);
  MV.sfx.pop();
};
MV.botSay = (av, text) => { av.chat = {text, t: 3}; MV.send('chat', {id: av.id, text}); };
MV.emote = e => {
  const me = MV.me(); if (!me) return;
  me.emote = {e, t: 2.2}; MV.send('emote', {id: me.id, e}); MV.sfx.pop();
};
function buildChatBar() {
  const base = ['👋 Ke sini!', '⏳ Tunggu aku', '💡 Aku tahu!', '🆘 Bantu dong', '👍 Mantap!'];
  const list = (MV.game.quickChats || []).concat(base);
  $('hChat').innerHTML = list.map(t => `<button class="qc">${MV.esc(t)}</button>`).join('');
  $('hChat').querySelectorAll('.qc').forEach(b => b.onclick = () => MV.say(b.textContent));
  $('hEmote').innerHTML = MV.EMOTES.map((e, i) => `<button class="emo" title="Emote ${i + 1}" data-e="${e}"><img src="${IMG['emote/emote_' + e].src}"></button>`).join('');
  $('hEmote').querySelectorAll('.emo').forEach(b => b.onclick = () => MV.emote(b.dataset.e));
  if (MV.spectator) { $('hChat').classList.add('hidden'); $('hEmote').classList.add('hidden'); }
}

/* ---------------- KUIS (UI) ---------------- */
MV.quiz = {
  isOpen: false, picked: null, onPick: null, endsAt: 0, done: false,
  open(o) {
    this.isOpen = true; this.picked = null; this.done = false; this.onPick = o.onPick; this.endsAt = o.time ? performance.now() + o.time * 1000 : 0;
    MV.clearKeys();
    const hidden = o.hidden || [];
    $('quizRoot').innerHTML = `<div class="overlay"><div class="modal">
      <div class="qhead"><span class="tag px">${o.tag || 'SOAL'}</span><span class="qtimer" id="qT"></span></div>
      <div class="qtext">${MV.esc(o.text)}</div>
      ${o.hint ? `<div class="qhint">💡 Petunjuk: ${MV.esc(o.hint)}</div>` : ''}
      ${o.note ? `<div class="qnote">${o.note}</div>` : ''}
      <div class="opts">${o.opts.map((t, i) => `<button class="opt ${hidden[i] ? 'hid' : ''}" data-i="${i}"><span class="k">${'ABCD'[i]}</span><span class="tx">${hidden[i] ? 'Pilihan ini terlihat oleh temanmu — tanyakan!' : MV.esc(t)}</span><span class="votes" id="qv${i}"></span></button>`).join('')}</div>
      <div id="qFb"></div><div class="brow hidden" id="qRow"><button class="btn" id="qClose">Lanjut ▶</button></div>
      ${o.canClose ? '<div class="brow" id="qCancelRow"><button class="btn ghost" id="qCancel">Tutup</button></div>' : ''}
    </div></div>`;
    $('quizRoot').querySelectorAll('.opt').forEach(b => b.onclick = () => this.pickIdx(+b.dataset.i));
    if (o.canClose) $('qCancel').onclick = () => { this.close(); o.onCancel && o.onCancel(); };
    MV.sfx.pop();
  },
  pickIdx(i) {
    if (!this.isOpen || this.done) return;
    const btns = $('quizRoot').querySelectorAll('.opt'); if (!btns[i]) return;
    this.picked = i;
    btns.forEach((b, j) => b.classList.toggle('pick', j === i));
    this.onPick && this.onPick(i);
  },
  setVotes(votes) {     // votes: [{name, i, color}]
    if (!this.isOpen) return;
    for (let i = 0; i < 4; i++) {
      const el = $('qv' + i); if (!el) continue;
      const html = votes.filter(v => v.i === i).map(v => `<span class="vchip" style="background:${v.color || '#334155'}">${MV.esc(v.name)}</span>`).join('');
      if (el.innerHTML !== html) el.innerHTML = html;
    }
  },
  lock() { this.done = true; $('quizRoot').querySelectorAll('.opt').forEach(b => b.disabled = true); },
  reveal(ans, ok, msg, autoClose = 2600) {
    if (!this.isOpen) return;
    this.lock();
    const btns = $('quizRoot').querySelectorAll('.opt');
    btns.forEach((b, j) => {
      if (j === this.picked) {
        b.classList.add(ok ? 'ok' : 'bad');
      } else {
        b.classList.add('off');
      }
    });
    $('qFb').innerHTML = `<div class="fb ${ok === null ? 'info' : ok ? 'ok' : 'info'}">${msg}</div>`;
    ok ? MV.sfx.good() : ok === false && MV.sfx.bad();
    $('qCancelRow')?.remove();
    $('qRow').classList.remove('hidden'); $('qClose').onclick = () => this.close();
    clearTimeout(this._t); if (autoClose) this._t = setTimeout(() => this.close(), autoClose);
  },
  close() { this.isOpen = false; $('quizRoot').innerHTML = ''; clearTimeout(this._t); },
  tick() {
    if (!this.isOpen || !this.endsAt) return;
    const s = Math.max(0, (this.endsAt - performance.now()) / 1000);
    const el = $('qT'); if (el) el.textContent = '⏱ ' + Math.ceil(s);
  }
};

/* ---------------- PARTIKEL ---------------- */
let particles = [], floaters = [];
MV.burst = (x, y, cols, n) => { for (let i = 0; i < n; i++) { const a = Math.random() * Math.PI * 2, sp = 20 + Math.random() * 50; particles.push({x, y, vx: Math.cos(a) * sp, vy: Math.sin(a) * sp - 30, life: 1, c: cols[i % cols.length], s: 1 + Math.random() * 1.5}); } };
MV.floater = (x, y, text, color) => floaters.push({x, y, text, color, life: 1.6});

/* ---------------- RENDER ---------------- */
const cv = document.createElement('canvas'); cv.id = 'game';
const ctx = cv.getContext('2d'); MV.ctx = ctx;
let VW = 0, VH = 0, S = 3, ox = 0, oy = 0, camX = 0, camY = 0;
function resize() {
  VW = innerWidth; VH = innerHeight; cv.width = VW; cv.height = VH;
  S = VW < 700 ? 2 : 3;
}
MV.toScreen = (wx, wy) => ({x: ox + wx * S, y: oy + wy * S});
MV.scale = () => S;
function drawAvatar(av) {
  const row = {down: 0, left: 1, right: 2, up: 3}[av.dir] ?? 0;
  const col = av.moving ? Math.floor(av.anim) % 4 : 0;
  const x = Math.round(av.x), y = Math.round(av.y);
  const team = MV.TEAMS[av.team] || MV.TEAMS[0];
  ctx.drawImage(IMG['kelompok/cincin_' + team.key], x - 9, y - 5);
  ctx.drawImage(IMG['karakter/bayangan'], x - 8, y - 4);
  const im = IMG['karakter/' + av.char] || IMG['karakter/siswa_putra_1'];
  ctx.drawImage(im, col * 16, row * 24, 16, 24, x - 8, y - 24, 16, 24);
  MV.game.drawCarry && MV.game.drawCarry(ctx, av, x, y);
}
function roundRect(c, x, y, w, h, r) { c.beginPath(); if (c.roundRect) c.roundRect(x, y, w, h, r); else c.rect(x, y, w, h); }
MV.roundRect = roundRect;
function render() {
  ctx.setTransform(1, 0, 0, 1, 0, 0);
  ctx.fillStyle = '#0d1a14'; ctx.fillRect(0, 0, VW, VH);
  const w = MV.world; if (!w) return;
  ctx.imageSmoothingEnabled = false;
  const mapW = w.W * TILE, mapH = w.H * TILE;
  const me = MV.me();
  if (MV.spectator || !me) {
    S = Math.max(1, Math.min(VW / mapW, (VH - 60) / mapH));
    ox = Math.round((VW - mapW * S) / 2); oy = Math.round((VH - mapH * S) / 2 + 20);
  } else {
    S = VW < 700 ? 2 : 3;
    camX += (me.x - camX) * .18; camY += (me.y - 10 - camY) * .18;
    const vw = VW / S, vh = VH / S;
    const cx = mapW <= vw ? mapW / 2 : MV.clamp(camX, vw / 2, mapW - vw / 2);
    const cy = mapH <= vh ? mapH / 2 : MV.clamp(camY, vh / 2 - 30, mapH - vh / 2 + 30);
    ox = Math.round(VW / 2 - cx * S); oy = Math.round(VH / 2 - cy * S);
  }
  ctx.setTransform(S, 0, 0, S, ox, oy);
  ctx.drawImage(w.static, 0, 0);
  const T = performance.now() / 1000;
  MV.game.drawGround && MV.game.drawGround(ctx, T);
  const ents = [];
  for (const p of w.props) {
    if (p.key === 'fountain') { ents.push({y: p.ty * TILE + 15, d: () => ctx.drawImage(IMG['props/air_mancur_' + (1 + Math.floor(T * 3) % 2)], p.tx * TILE + 8 - 25, p.ty * TILE + 16 - 44)}); continue; }
    const im = IMG[p.key]; if (!im) continue;
    ents.push({y: p.ty * TILE + 15, d: () => ctx.drawImage(im, p.tx * TILE + 8 - Math.floor(im.width / 2), p.ty * TILE + 16 - im.height + (p.key.includes('pohon') ? 3 : 1))});
  }
  for (const av of MV.avatars.values()) if (!av.hidden) ents.push({y: av.y, d: () => drawAvatar(av)});
  (MV.game.entities ? MV.game.entities(T) : []).forEach(e => ents.push(e));
  ents.sort((a, b) => a.y - b.y).forEach(e => e.d());
  MV.game.drawTop && MV.game.drawTop(ctx, T);
  for (const p of particles) { ctx.globalAlpha = Math.max(0, p.life); ctx.fillStyle = p.c; ctx.fillRect(p.x, p.y, p.s, p.s); }
  ctx.globalAlpha = 1;
  ctx.textAlign = 'center'; ctx.font = 'bold 7px "Pixelify Sans",monospace';
  for (const f of floaters) { ctx.globalAlpha = Math.min(1, f.life * 1.5); ctx.fillStyle = 'rgba(0,0,0,.6)'; ctx.fillText(f.text, f.x + .5, f.y + .5); ctx.fillStyle = f.color; ctx.fillText(f.text, f.x, f.y); }
  ctx.globalAlpha = 1;
  // layar: label nama, chat, emote
  ctx.setTransform(1, 0, 0, 1, 0, 0);
  const fs = S >= 3 ? 11 : 10;
  for (const av of MV.avatars.values()) {
    if (av.hidden) continue;
    const s = MV.toScreen(av.x, av.y - 25);
    if (s.x < -60 || s.y < -60 || s.x > VW + 60 || s.y > VH + 60) continue;
    const team = MV.TEAMS[av.team] || MV.TEAMS[0];
    ctx.font = `800 ${fs}px Nunito, sans-serif`;
    const label = av.name + (av.id === MV.meId ? ' (kamu)' : '');
    const tw = ctx.measureText(label).width;
    ctx.fillStyle = av.id === MV.meId ? '#fbbf24' : team.color;
    roundRect(ctx, s.x - tw / 2 - 7, s.y - 15, tw + 14, fs + 6, 8); ctx.fill();
    ctx.fillStyle = av.id === MV.meId ? '#111827' : '#fff'; ctx.textAlign = 'center'; ctx.textBaseline = 'middle';
    ctx.fillText(label, s.x, s.y - 15 + (fs + 6) / 2 + .5);
    MV.game.drawLabel && MV.game.drawLabel(ctx, av, s.x, s.y - 15);
    let by = s.y - 20;
    if (av.chat) {
      ctx.font = `700 ${fs + 1}px Nunito, sans-serif`;
      const cw = ctx.measureText(av.chat.text).width;
      ctx.globalAlpha = Math.min(1, av.chat.t * 2);
      ctx.fillStyle = '#fff'; roundRect(ctx, s.x - cw / 2 - 9, by - 26, cw + 18, 22, 10); ctx.fill();
      ctx.beginPath(); ctx.moveTo(s.x - 5, by - 4.5); ctx.lineTo(s.x + 5, by - 4.5); ctx.lineTo(s.x, by + 1); ctx.fill();
      ctx.fillStyle = '#111827'; ctx.fillText(av.chat.text, s.x, by - 14.5);
      ctx.globalAlpha = 1; by -= 30;
    }
    if (av.emote) {
      const im = IMG['emote/emote_' + av.emote.e]; const k = S * 1.1;
      ctx.globalAlpha = Math.min(1, av.emote.t * 3);
      ctx.drawImage(im, s.x - im.width * k / 2, by - im.height * k - Math.sin((2.2 - av.emote.t) * 8) * 2, im.width * k, im.height * k);
      ctx.globalAlpha = 1;
    }
  }
  ctx.textBaseline = 'alphabetic';
  MV.game.drawScreen && MV.game.drawScreen(ctx, T);
}

/* ---------------- MINIMAP ---------------- */
function drawMinimap() {
  const w = MV.world; if (!w) return;
  const mm = $('minimap'), m = mm.getContext('2d');
  const k = Math.max(1, Math.floor(Math.min(170 / w.W, 110 / w.H)));
  if (mm.width !== w.W * k) { mm.width = w.W * k; mm.height = w.H * k; }
  if (!w.mini) {
    const c = document.createElement('canvas'); c.width = mm.width; c.height = mm.height; const x = c.getContext('2d');
    for (let y = 0; y < w.H; y++) for (let xx = 0; xx < w.W; xx++) {
      const g = w.ground[y][xx];
      x.fillStyle = w.hedge(xx, y) ? '#1f5c38' : w.solid[y][xx] ? '#2f6b3a' : g === 'path' ? '#c9965f' : g === 'pave' ? '#9298ad' : g === 'gravel' ? '#c7ae89' : '#4f9a48';
      x.fillRect(xx * k, y * k, k, k);
    }
    w.mini = c;
  }
  m.drawImage(w.mini, 0, 0);
  MV.game.drawMinimap && MV.game.drawMinimap(m, k);
  const me = MV.me(), mt = myTeam();
  for (const av of MV.avatars.values()) {
    if (av.team !== mt && !MV.spectator) continue;
    m.fillStyle = av.id === MV.meId ? (Math.floor(performance.now() / 300) % 2 ? '#fff' : '#fbbf24') : MV.TEAMS[av.team].color;
    m.fillRect(Math.floor(av.x / TILE) * k - 1, Math.floor((av.y - 3) / TILE) * k - 1, k + 2, k + 2);
  }
}

/* ---------------- HASIL ---------------- */
function showResult(res) {
  MV.G && (MV.G.phase = 'end');
  MV.quiz.close(); MV.banner(null);
  const me = MV.me(), mt = myTeam();
  const winner = res.teams[0];
  const mine = res.teams.find(t => t.team === mt);
  const studs = res.students || [];
  MV.lastResult = res;
  try { if (MV.isHost && MV.cfg.onFinish) MV.cfg.onFinish(Object.assign({game: MV.game.id, room: MV.cfg.room}, res)); } catch (e) {}
  if (mine && winner && mine.team === winner.team) MV.sfx.win(); else MV.sfx.good();
  $('overlayRoot').innerHTML = `<div class="overlay"><div class="modal wide">
    <div style="text-align:center;font-size:2.6rem">🏆</div>
    <div class="title" style="text-align:center">${MV.esc(res.title || 'Permainan Selesai')}</div>
    <p style="text-align:center;color:#cbd5e1;margin:6px 0 4px">${winner ? `Juara: <b style="color:${MV.TEAMS[winner.team].color}">Kelompok ${MV.TEAMS[winner.team].name}</b>` : ''}${mine && !MV.spectator ? ` · Kelompokmu peringkat <b>${res.teams.indexOf(mine) + 1}</b>` : ''}</p>
    <table class="res"><tr><th>#</th><th>Kelompok</th>${(res.cols || []).map(c => `<th class="n">${c}</th>`).join('')}<th class="n">Skor</th></tr>
      ${res.teams.map((t, i) => `<tr><td>${['🥇','🥈','🥉'][i] || i + 1}</td><td><b style="color:${MV.TEAMS[t.team].color}">${MV.TEAMS[t.team].name}</b></td>${(t.vals || []).map(v => `<td class="n">${v}</td>`).join('')}<td class="n"><b>${t.score}</b></td></tr>`).join('')}</table>
    <details ${MV.spectator ? 'open' : ''}><summary style="cursor:pointer;font-weight:800;margin:6px 0">📋 Kontribusi per siswa</summary>
      <table class="res"><tr><th>Siswa</th><th>Kelompok</th><th class="n">Benar</th><th class="n">Dijawab</th><th class="n">Akurasi</th></tr>
      ${studs.map(s => `<tr${s.id === MV.meId ? ' style="background:rgba(251,191,36,.1)"' : ''}><td>${MV.esc(s.name)}${s.bot ? ' <span style="color:#64748b">(bot)</span>' : ''}</td><td style="color:${MV.TEAMS[s.team].color}">${MV.TEAMS[s.team].name}</td><td class="n">${s.ok}</td><td class="n">${s.total}</td><td class="n">${s.total ? Math.round(s.ok / s.total * 100) : 0}%</td></tr>`).join('')}</table></details>
    ${(() => {
      const mineS = studs.find(s => s.id === MV.meId);
      const items = (mineS && (mineS.answers?.length ? mineS.answers : mineS.wrong)) || [];
      return items.length ? `
        <div style="font-weight:800;margin-top:10px;margin-bottom:4px;color:#fbbf24;display:flex;align-items:center;gap:6px">
          <span>📖</span><span>Pembahasan & Kunci Jawaban Lengkap:</span>
        </div>
        <div style="max-height:170px;overflow-y:auto;text-align:left;display:flex;flex-direction:column;gap:6px;padding-right:4px">
          ${items.map((w, idx) => `
            <div class="fb ${w.ok ? 'ok' : 'bad'}" style="margin:0;font-size:0.82rem;padding:8px 10px;border-radius:10px">
              <div style="display:flex;justify-content:space-between;align-items:start;gap:6px">
                <b>#${idx + 1}. ${MV.esc(w.q)}</b>
                <span style="font-size:0.72rem;padding:2px 6px;border-radius:6px;font-weight:800;background:${w.ok ? 'rgba(74,222,128,0.2)' : 'rgba(248,113,113,0.2)'}">${w.ok ? '✓ BENAR' : '✗ SALAH'}</span>
              </div>
              ${w.chosen ? `<div style="font-size:0.78rem;color:#cbd5e1;margin-top:2px">Jawabanmu: <b>${MV.esc(w.chosen)}</b></div>` : ''}
              <div style="font-size:0.78rem;color:#4ade80">Kunci Benar: <b>${MV.esc(w.a)}</b></div>
              ${w.why ? `<div style="font-size:0.75rem;color:#94a3b8;margin-top:2px;font-style:italic">Pembahasan: ${MV.esc(w.why)}</div>` : ''}
            </div>
          `).join('')}
        </div>
      ` : '';
    })()}
    <div class="brow"><button class="btn ghost" id="rLobby">🏠 Lobby</button>${MV.isHost ? '<button class="btn ghost" id="rCsv">⬇️ Unduh CSV</button>' : ''}<button class="btn" id="rAgain">🔁 Main Lagi</button></div>
  </div></div>`;
  $('rLobby').onclick = () => location.href = MV.cfg.lobbyUrl;
  $('rAgain').onclick = () => location.reload();
  if ($('rCsv')) $('rCsv').onclick = () => {
    const rows = [['Game', 'Kelompok', 'Siswa', 'Bot', 'Benar', 'Dijawab', 'Skor Kelompok']];
    studs.forEach(s => rows.push([MV.game.title, MV.TEAMS[s.team].name, s.name, s.bot ? 'ya' : '', s.ok, s.total, (res.teams.find(t => t.team === s.team) || {}).score]));
    const csv = rows.map(r => r.map(v => `"${String(v ?? '').replace(/"/g, '""')}"`).join(',')).join('\n');
    const a = document.createElement('a'); a.href = URL.createObjectURL(new Blob(['﻿' + csv], {type: 'text/csv'})); a.download = `rekap-${MV.game.id}.csv`; a.click();
  };
}
MV.finish = (res) => {   // dipanggil host
  const studs = Object.entries(MV.G.stats).map(([id, s]) => Object.assign({id}, s)).sort((a, b) => a.team - b.team || b.ok - a.ok);
  res.students = studs;
  MV.G.phase = 'end'; MV.pushState();
  MV.emit({type: 'end', result: res});
};

/* ---------------- PANEL GURU ---------------- */
function teacherPanel() {
  const G = MV.G;
  const humans = [...MV.avatars.values()].filter(a => !a.bot);
  $('overlayRoot').innerHTML = `<div class="overlay"><div class="modal">
    <div class="title" style="font-size:1.6rem">🧑‍🏫 Panel Guru</div>
    <p style="color:#94a3b8;margin:6px 0 10px">Ruang <b>${MV.esc(MV.cfg.room)}</b> · mode ${MV.cfg.mode} · ${humans.length} siswa online · ${MV.avatars.size - humans.length} bot</p>
    ${G.phase === 'lobby' ? '<div class="fb info">Siswa sedang masuk ruangan. Tekan <b>Mulai Permainan</b> kalau semua sudah siap. Slot kosong akan diisi bot (bisa dimatikan dengan ?bots=0).</div>' : ''}
    <div class="brow">
      ${G.phase === 'lobby' ? '<button class="btn green" id="tStart">▶ Mulai Permainan</button>' : ''}
      ${G.phase === 'play' ? `<button class="btn ${G.paused ? 'green' : 'ghost'}" id="tPause">${G.paused ? '▶ Lanjutkan' : '⏸ Jeda Semua'}</button>` : ''}
      <button class="btn ghost" id="tGather">📣 Kumpulkan</button>
      ${G.phase === 'play' ? '<button class="btn red" id="tEnd">🏁 Akhiri</button>' : ''}
    </div>
    <div class="brow"><button class="btn ghost" id="tClose">Tutup</button></div>
  </div></div>`;
  const close = () => $('overlayRoot').innerHTML = '';
  $('tClose').onclick = close;
  if ($('tStart')) $('tStart').onclick = () => { close(); beginPlay(); };
  if ($('tPause')) $('tPause').onclick = () => { G.paused = !G.paused; MV.pushState(); MV.emit({type: 'toast', text: G.paused ? '⏸ Guru menjeda permainan' : '▶ Permainan dilanjutkan'}); close(); };
  $('tGather').onclick = () => { MV.emit({type: 'gather'}); MV.avatars.forEach(a => { if (a.bot) { const [tx, ty] = MV.game.spawn(a.team, a.slot || 0); MV.place(a, tx, ty); } }); close(); };
  if ($('tEnd')) $('tEnd').onclick = () => { close(); MV.game.endNow(); };
}

/* ---------------- BOT & TIM ---------------- */
function fillBots() {
  if (!MV.cfg.bots) return;
  const used = new Set([...MV.avatars.values()].map(a => a.name));
  const names = MV.shuffle(BOT_NAMES.filter(n => !used.has(n)));
  for (let t = 0; t < MV.cfg.teams; t++) {
    const members = MV.teamAvatars(t);
    for (let k = members.length; k < MV.cfg.teamSize; k++) {
      const id = 'bot-' + t + '-' + k;
      const av = MV.addAvatar({id, name: names.pop() || ('Bot' + k), team: t, char: MV.pick(MV.CHARS), slot: k,
        bot: {iq: .55 + Math.random() * .3, speed: 40 + Math.random() * 12, path: null, wait: Math.random(), mem: {}}});
      const [tx, ty] = MV.game.spawn(t, k); MV.place(av, tx, ty);
    }
  }
  MV.teamAvatars(MV.myTeam()).forEach((a, i) => a.slot = a.slot ?? i);
}
function beginPlay() {
  fillBots();
  MV.G.phase = 'countdown'; MV.pushState();
  MV.emit({type: 'countdown', n: 3});
  setTimeout(() => { MV.G.phase = 'play'; MV.game.onStart && MV.game.onStart(); MV.pushState(); }, 2600);
}

/* ---------------- LOOP ---------------- */
let last = performance.now(), sendT = 0, stateT = 0, hudT = 0, mmT = 0, rosterT = 0;
let lastPosKey = '', lastPosSend = 0, lastFullSend = 0;
const NET_SMOOTH = window.NetSmooth ? window.NetSmooth.create() : null;
function update(dt) {
  const G = MV.G; const paused = !G || G.paused || G.phase === 'end' || G.phase === 'countdown';
  const me = MV.me();
  // pemain lokal
  if (me && !paused && !MV.quiz.isOpen && !(MV.game.frozen && MV.game.frozen(me))) {
    let ix = (keys.right ? 1 : 0) - (keys.left ? 1 : 0), iy = (keys.down ? 1 : 0) - (keys.up ? 1 : 0);
    if (ix || iy) {
      if (Math.abs(ix) >= Math.abs(iy)) me.dir = ix > 0 ? 'right' : 'left'; else me.dir = iy > 0 ? 'down' : 'up';
      if (ix && iy) { ix *= .7071; iy *= .7071; }
      const sp = 56 * (keys.sprint ? 1.4 : 1) * (MV.game.speedMul ? MV.game.speedMul(me) : 1);
      const steps = Math.ceil(sp * dt / 3); let any = false;
      for (let i = 0; i < steps; i++) { any = moveAxis(me, ix * sp * dt / steps, 0) | any; any = moveAxis(me, 0, iy * sp * dt / steps) | any; }
      me.moving = !!any; me.anim += dt * (keys.sprint ? 11 : 8);
    } else { me.moving = false; me.anim = 0; }
  } else if (me) { me.moving = false; }
  // avatar lain
  for (const av of MV.avatars.values()) {
    if (av.id === MV.meId) continue;
    if (av.bot && MV.isHost) { if (!paused) { stepBot(av, dt); } else av.moving = false; continue; }
    const sp = NET_SMOOTH && NET_SMOOTH.sample(av.id);
    if (sp) {
      // Posisi diputar sedikit di belakang waktu nyata, di antara dua pesan → halus walau pesan bergumpal.
      av.x = sp.x; av.y = sp.y;
      av.moving = sp.moving; if (av.moving) av.anim += dt * 8; else av.anim = 0;
    } else if (av.netX !== undefined) {
      const dx = av.netX - av.x, dy = av.netY - av.y, d = Math.hypot(dx, dy);
      if (d > 48) { av.x = av.netX; av.y = av.netY; }
      else { const k = Math.min(1, dt * 12); av.x += dx * k; av.y += dy * k; }
      av.moving = av.netM; if (av.moving) av.anim += dt * 8;
    }
  }
  for (const av of MV.avatars.values()) {
    if (av.chat) { av.chat.t -= dt; if (av.chat.t <= 0) av.chat = null; }
    if (av.emote) { av.emote.t -= dt; if (av.emote.t <= 0) av.emote = null; }
  }
  // host: aturan game & bot
  if (MV.isHost && G) {
    if (G.phase === 'play' && !G.paused) MV.game.hostTick && MV.game.hostTick(dt);
    if (G.phase === 'play' && !G.paused) for (const av of MV.avatars.values()) if (av.bot) MV.game.botThink && MV.game.botThink(av, dt);
  }
  MV.game.clientTick && MV.game.clientTick(dt);
  for (const p of particles) { p.x += p.vx * dt; p.y += p.vy * dt; p.vy += 120 * dt; p.life -= dt * 1.4; }
  particles = particles.filter(p => p.life > 0);
  for (const f of floaters) { f.y -= 18 * dt; f.life -= dt; }
  floaters = floaters.filter(f => f.life > 0);
  MV.quiz.tick();
  // jaringan
  sendT += dt; stateT += dt; rosterT += dt;
  if (sendT > .1) {
    sendT = 0;
    const nowMs = Date.now();
    if (me) {
      const x = Math.round(me.x), y = Math.round(me.y), d = me.dir[0], m = me.moving ? 1 : 0;
      const key = x + ',' + y + d + m;
      const full = nowMs - lastFullSend > 2000;
      // Diam = cukup detak 1x/detik (agar tidak dianggap keluar); bergerak = 10x/detik.
      if (key !== lastPosKey || full || nowMs - lastPosSend > 1000) {
        lastPosKey = key; lastPosSend = nowMs;
        if (full) lastFullSend = nowMs;
        // Nama/kelompok/karakter hanya dikirim tiap 2 detik (penerima memakai nilai terakhir).
        MV.send('pos', [me.id, x, y, d, m, full ? me.name : null, full ? me.team : null, full ? me.char : null, nowMs]);
      }
    }
    if (MV.isHost) {
      const bots = [...MV.avatars.values()].filter(a => a.bot).map(a => [a.id, Math.round(a.x), Math.round(a.y), a.dir[0], a.moving ? 1 : 0, a.name, a.team, a.char, nowMs]);
      if (bots.length) MV.send('bpos', bots);
    }
  }
  if (MV.isHost && G && (stateDirty || stateT > .5)) { stateDirty = false; stateT = 0; MV.send('state', G); }
  // bersihkan avatar yang hilang (online)
  if (rosterT > 2) {
    rosterT = 0;
    const now = performance.now();
    for (const av of [...MV.avatars.values()]) if (av.id !== MV.meId && !(av.bot && MV.isHost) && now - av.seen > 8000) MV.avatars.delete(av.id);
  }
}
function loop(now) {
  const dt = Math.min(.05, (now - last) / 1000) * MV.cfg.speed; last = now;
  try { update(dt); render(); } catch (e) { console.error(e); }
  hudT += dt; mmT += dt;
  if (hudT > .2 && MV.G) { hudT = 0; MV.game.hud && MV.game.hud(); }
  if (mmT > .25) { mmT = 0; try { drawMinimap(); } catch (e) {} }
  requestAnimationFrame(loop);
}

/* ---------------- START ---------------- */
MV.start = async (game) => {
  MV.game = game;
  document.title = game.title + ' · Game Kelompok';
  document.body.prepend(cv);
  buildDOM(); resize(); addEventListener('resize', resize);
  const failed = await loadImages(commonAssets().concat(game.assets || []), p => $('loadbar').style.width = (p * 100) + '%');
  if (failed.length) { $('loadmsg').innerHTML = `⚠️ ${failed.length} asset gagal dimuat (contoh: ${failed[0]}).<br>Pastikan folder <b>assets</b> ada & buka lewat web server.`; console.warn(failed); return; }
  if (MV.isHost) await MV.loadQuestions();
  game.buildWorld();
  // pemain
  MV.meId = MV.cfg.userId ? 'u-' + MV.cfg.userId : MV.spectator ? 'host-' + MV.uid() : (MV.cfg.mode === 'demo' ? 'me' : 'p-' + MV.uid());
  if (!MV.spectator) {
    const name = (MV.cfg.name || 'Pemain').slice(0, 16);
    const team = MV.clamp(MV.cfg.team || 0, 0, MV.cfg.teams - 1);
    const char = MV.CHARS.includes(MV.cfg.char) ? MV.cfg.char : MV.pick(MV.CHARS);
    const me = MV.addAvatar({id: MV.meId, name, team, char, slot: 0});
    const [tx, ty] = game.spawn(team, 0); MV.place(me, tx, ty);
    camX = me.x; camY = me.y;
    $('hName').textContent = name;
    $('hTeam').textContent = 'Kelompok ' + MV.TEAMS[team].name; $('hTeam').style.color = MV.TEAMS[team].color;
    $('hAvBox').style.background = MV.TEAMS[team].color;
    const ac = $('hAv').getContext('2d'); ac.imageSmoothingEnabled = false; ac.drawImage(IMG['karakter/' + char], 0, 0, 16, 14, 0, 0, 16, 14);
  } else {
    $('hName').textContent = 'Guru (Host)'; $('hTeam').textContent = 'Ruang ' + MV.cfg.room; $('hAvBox').style.background = '#334155';
  }
  // jaringan
  MV.net = makeNet();
  const upd = (p, isBot) => {
    const [id, x, y, d, m, name, team, char, t] = p;
    if (id === MV.meId) return;
    let av = MV.avatars.get(id);
    if (!av) {
      if (name == null || team == null) return;   // tunggu pesan lengkap (maks. 2 detik)
      av = MV.addAvatar({id, name, team, char, x, y}); if (isBot) av.remoteBot = true;
    }
    if (av.bot && MV.isHost) return;
    av.netX = x; av.netY = y; av.netM = !!m; av.dir = {d: 'down', u: 'up', l: 'left', r: 'right'}[d] || 'down'; av.seen = performance.now();
    if (name != null) av.name = name;
    if (team != null) av.team = team;
    if (char != null) av.char = char;
    if (NET_SMOOTH) NET_SMOOTH.push(id, x, y, t);
  };
  MV.on('pos', p => upd(p, false));
  MV.on('bpos', list => { if (!MV.isHost) list.forEach(p => upd(p, true)); });
  MV.on('chat', d => { const av = MV.avatars.get(d.id); if (av) { av.chat = {text: d.text, t: 3.5}; if (MV.isHost && MV.game.onChat) MV.game.onChat(av, d.text); } });
  MV.on('emote', d => { const av = MV.avatars.get(d.id); if (av) av.emote = {e: d.e, t: 2.2}; });
  MV.on('act', (a, from) => { if (MV.isHost && MV.game.onAct) MV.game.onAct(from, a); });
  MV.on('ev', e => { if (!MV.isHost) handleEvent(e); });
  MV.on('state', s => {
    if (MV.isHost) return;
    const first = !MV.G;
    if (first && s.cfg && (s.cfg.teams !== MV.cfg.teams || s.cfg.size !== MV.cfg.teamSize)) {   // ikuti pengaturan guru
      const p = new URLSearchParams(location.search); p.set('teams', s.cfg.teams); p.set('size', s.cfg.size);
      if (+p.get('team') >= s.cfg.teams) p.set('team', 0);
      location.replace(location.pathname + '?' + p); return;
    }
    MV.G = s; if (first) MV.game.onFirstState && MV.game.onFirstState();
  });
  MV.on('bye', (d, from) => MV.avatars.delete(from));
  addEventListener('beforeunload', () => MV.send('bye', {}));
  // UI
  buildChatBar();
  $('hud').classList.remove('hidden');
  $('loading').classList.add('hidden');
  $('bChat').onclick = () => document.body.classList.toggle('chat-open');
  $('hChat').addEventListener('click', e => { if (e.target.closest('.qc') && innerWidth <= 820) document.body.classList.remove('chat-open'); });
  $('hEmote').addEventListener('click', e => { if (e.target.closest('.emo') && innerWidth <= 820) document.body.classList.remove('chat-open'); });
  $('bSound').onclick = () => { MV.soundOn = !MV.soundOn; $('bSound').textContent = MV.soundOn ? '🔊' : '🔇'; };
  $('bFs').onclick = () => { if (!document.fullscreenElement) document.documentElement.requestFullscreen?.(); else document.exitFullscreen?.(); };
  $('bExit').onclick = () => { if (confirm('Keluar ke lobby?')) location.href = MV.cfg.lobbyUrl; };
  if ($('bTeacher')) $('bTeacher').onclick = teacherPanel;
  if (matchMedia('(pointer:coarse)').matches && !MV.spectator) {
    $('touch').classList.remove('hidden');
    document.querySelectorAll('.dpad button').forEach(b => {
      const k = b.dataset.k;
      const on = e => { e.preventDefault(); keys[k] = true; b.classList.add('on'); };
      const off = e => { e.preventDefault(); keys[k] = false; b.classList.remove('on'); };
      b.addEventListener('pointerdown', on); b.addEventListener('pointerup', off); b.addEventListener('pointercancel', off); b.addEventListener('pointerleave', off);
    });
    $('tAct').addEventListener('pointerdown', e => { e.preventDefault(); MV.game.onInteract && MV.game.onInteract(); });
  }
  // host
  if (MV.isHost) {
    MV.G = Object.assign({phase: 'lobby', paused: false, stats: {}, cfg: {teams: MV.cfg.teams, size: MV.cfg.teamSize}}, game.initState());
    if (MV.cfg.mode === 'demo') setTimeout(beginPlay, 600);
    else MV.toast('🧑‍🏫 Kamu host. Buka Panel Guru → Mulai Permainan saat siswa sudah masuk.');
  } else {
    MV.toast('⏳ Menunggu guru memulai permainan…');
  }
  MV.game.onReady && MV.game.onReady();
  window.__mv = MV;
  requestAnimationFrame(loop);
};
})();
