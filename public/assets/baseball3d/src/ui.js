// Lapisan HTML di atas kanvas 3D: papan skor kecil, kartu soal, petunjuk ayun, banner,
// layar mulai/jeda/selesai. Semua elemen berada di dalam .bb3d agar tidak mengganggu tema website.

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

const ICON = {
  pause: '<svg viewBox="0 0 24 24"><path d="M7 5h3v14H7zM14 5h3v14h-3z"/></svg>',
  play: '<svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>',
  sound: '<svg viewBox="0 0 24 24"><path d="M4 9v6h4l5 4V5L8 9H4zm12.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4z"/></svg>',
  mute: '<svg viewBox="0 0 24 24"><path d="M4 9v6h4l5 4V5L8 9H4zm16.6 3 2.1-2.1-1.4-1.4-2.1 2.1-2.1-2.1-1.4 1.4 2.1 2.1-2.1 2.1 1.4 1.4 2.1-2.1 2.1 2.1 1.4-1.4z"/></svg>',
  full: '<svg viewBox="0 0 24 24"><path d="M5 5h5v2H7v3H5zm9 0h5v5h-2V7h-3zM5 14h2v3h3v2H5zm12 3v-3h2v5h-5v-2z"/></svg>',
};

export class UI {
  constructor(root, { title, onStart, onPause, onMute, onFullscreen, onSwing, onRestart }) {
    this.root = root;
    this.handlers = { onSwing };
    const btn = (icon, label, fn) => {
      const b = h('button', { class: 'bb3d-icon', type: 'button', title: label, 'aria-label': label, onclick: fn });
      b.innerHTML = ICON[icon];
      return b;
    };

    // Papan skor kecil (scorebug)
    this.bug = {
      home: h('b', { text: '0' }), away: h('b', { text: '0' }), inning: h('span', { text: '1' }),
      outs: h('span', { class: 'bb3d-dots' }), strikes: h('span', { class: 'bb3d-dots' }),
      b1: h('i'), b2: h('i'), b3: h('i'), progress: h('span', { class: 'bb3d-progress' }),
    };
    const bases = h('div', { class: 'bb3d-bases', 'aria-hidden': 'true' }, this.bug.b2, this.bug.b3, this.bug.b1);
    this.scorebug = h('div', { class: 'bb3d-bug' },
      h('div', { class: 'bb3d-teams' },
        h('div', { class: 'bb3d-team home' }, this.bug.homeName = h('span', { text: 'KAMU' }), this.bug.home),
        h('div', { class: 'bb3d-team away' }, this.bug.awayName = h('span', { text: 'LAWAN' }), this.bug.away)),
      h('div', { class: 'bb3d-inning' }, h('small', { text: 'INNING' }), this.bug.inning),
      bases,
      h('div', { class: 'bb3d-count' },
        h('div', {}, h('small', { text: 'OUT' }), this.bug.outs),
        h('div', {}, h('small', { text: 'STRIKE' }), this.bug.strikes)),
    );
    this.pauseBtn = btn('pause', 'Jeda (P)', () => onPause());
    this.muteBtn = btn('sound', 'Suara (M)', () => onMute());
    this.tools = h('div', { class: 'bb3d-tools' }, this.bug.progress, this.pauseBtn, this.muteBtn, btn('full', 'Layar penuh (F)', () => onFullscreen()));

    // Kartu soal
    this.qTimer = h('i');
    this.qText = h('p', { class: 'bb3d-qtext' });
    this.qImage = h('img', { class: 'bb3d-qimg', alt: '' });
    this.qOptions = h('div', { class: 'bb3d-options' });
    this.qMeta = h('span', { class: 'bb3d-qmeta' });
    this.qHint = h('span', { class: 'bb3d-qhint' });
    this.card = h('div', { class: 'bb3d-card', role: 'dialog', 'aria-live': 'polite' },
      h('div', { class: 'bb3d-qhead' }, this.qMeta, this.qHint),
      h('div', { class: 'bb3d-timer' }, this.qTimer),
      this.qImage, this.qText, this.qOptions);

    // Petunjuk ayun
    this.swingBar = h('i');
    this.swingMark = h('b');
    this.swing = h('div', { class: 'bb3d-swing' },
      h('p', { text: 'TEKAN SPASI / KLIK UNTUK MEMUKUL!' }),
      h('div', { class: 'bb3d-meter' }, h('em'), this.swingBar, this.swingMark),
      h('button', { class: 'bb3d-swingbtn', type: 'button', text: 'AYUN!', onpointerdown: (e) => { e.preventDefault(); onSwing(); } }));

    this.banner = h('div', { class: 'bb3d-banner' });
    this.sub = h('div', { class: 'bb3d-sub' });
    this.flashEl = h('div', { class: 'bb3d-flash' });

    // Layar mulai
    this.status = h('p', { class: 'bb3d-status', text: 'Memuat soal…' });
    this.startBtn = h('button', { class: 'bb3d-btn', type: 'button', text: '⚾ Main Sekarang', disabled: true, onclick: () => onStart() });
    this.start = h('div', { class: 'bb3d-screen bb3d-start' },
      h('div', { class: 'bb3d-panel' },
        h('p', { class: 'bb3d-kicker', text: 'Game Kuis 3D' }),
        h('h2', { text: title }),
        h('ol', { class: 'bb3d-rules' },
          h('li', { text: 'Jawab soal yang muncul. Benar = pitcher melempar bola.' }),
          h('li', { text: 'Tekan SPASI atau klik saat bola masuk lingkaran kuning. Makin pas, makin jauh pukulanmu, sampai Home Run!' }),
          h('li', { text: 'Salah atau waktu habis = STRIKE. 3 strike = OUT, 3 out = ganti inning.' }),
          h('li', { text: 'Kumpulkan RUN lebih banyak dari tim lawan untuk menang.' })),
        h('p', { class: 'bb3d-keys', text: 'Tombol: 1-4 / A-D pilih jawaban · Spasi ayun · P jeda · M suara · F layar penuh' }),
        this.status, this.startBtn));

    this.pausedScreen = h('div', { class: 'bb3d-screen bb3d-paused' },
      h('div', { class: 'bb3d-panel small' }, h('h2', { text: 'Jeda' }), h('button', { class: 'bb3d-btn', type: 'button', text: '▶ Lanjut', onclick: () => onPause() })));

    this.endBody = h('div', { class: 'bb3d-endbody' });
    this.endScreen = h('div', { class: 'bb3d-screen bb3d-end' },
      h('div', { class: 'bb3d-panel' }, this.endBody,
        h('div', { class: 'bb3d-endactions' }, h('button', { class: 'bb3d-btn', type: 'button', text: '🔁 Main Lagi', onclick: () => onRestart() }))));

    this.hud = h('div', { class: 'bb3d-hud' }, this.scorebug, this.tools, this.banner, this.sub, this.swing, this.card);
    root.append(this.hud, this.flashEl, this.start, this.pausedScreen, this.endScreen);
    this.pending = null;
  }

  setTeamNames(home, away) {
    this.bug.homeName.textContent = home;
    this.bug.awayName.textContent = away;
  }

  setLoading(text, ready = false, error = false) {
    this.status.textContent = text;
    this.status.classList.toggle('error', error);
    this.startBtn.disabled = !ready;
  }

  showStart(show) {
    this.start.classList.toggle('on', show);
  }

  setPaused(p) {
    this.pausedScreen.classList.toggle('on', p);
    this.pauseBtn.innerHTML = p ? ICON.play : ICON.pause;
  }

  setMuted(m) {
    this.muteBtn.innerHTML = m ? ICON.mute : ICON.sound;
  }

  score({ home, away, inning, outs, strikes, bases, progress }) {
    this.bug.home.textContent = home;
    this.bug.away.textContent = away;
    this.bug.inning.textContent = inning;
    this.bug.outs.innerHTML = [0, 1, 2].map((i) => `<i class="${i < outs ? 'on' : ''}"></i>`).join('');
    this.bug.strikes.innerHTML = [0, 1, 2].map((i) => `<i class="${i < strikes ? 'on' : ''}"></i>`).join('');
    this.bug.b1.className = bases[1] ? 'on' : '';
    this.bug.b2.className = bases[2] ? 'on' : '';
    this.bug.b3.className = bases[3] ? 'on' : '';
    this.bug.progress.textContent = progress;
  }

  /** Tampilkan soal. Mengembalikan Promise berisi { value } saat dijawab. */
  ask(q, { meta, hint }) {
    this.qMeta.textContent = meta;
    this.qHint.textContent = hint;
    this.qText.textContent = q.text;
    if (q.image) {
      this.qImage.src = q.image;
      this.qImage.style.display = '';
    } else {
      this.qImage.removeAttribute('src');
      this.qImage.style.display = 'none';
    }
    this.qOptions.replaceChildren();
    this.answered = false;
    return new Promise((resolve) => {
      this.pending = resolve;
      if (q.type === 'pg') {
        this.qOptions.className = 'bb3d-options';
        this.optionButtons = q.options.map((o, i) => h('button', {
          class: 'bb3d-opt', type: 'button', onclick: () => this.choose(i),
        }, h('b', { text: 'ABCDEFGH'[i] }), h('span', { text: o })));
        this.qOptions.append(...this.optionButtons);
      } else {
        this.qOptions.className = 'bb3d-options isian';
        const input = h('input', { type: 'text', maxlength: '80', placeholder: 'Ketik jawaban lalu Enter', autocomplete: 'off', 'aria-label': 'Jawaban' });
        const form = h('form', { onsubmit: (e) => { e.preventDefault(); if (input.value.trim()) this.choose(input.value.trim()); } },
          input, h('button', { class: 'bb3d-btn', type: 'submit', text: 'Jawab' }));
        this.qOptions.append(form);
        this.optionButtons = [];
        setTimeout(() => input.focus(), 50);
      }
      this.card.classList.add('on');
    });
  }

  choose(value) {
    if (!this.pending || this.answered) return;
    this.answered = true;
    const r = this.pending;
    this.pending = null;
    r({ value });
  }

  /** Warnai jawaban (benar/salah) lalu sembunyikan kartu. */
  async reveal(q, value, correct) {
    if (q.type === 'pg') {
      this.optionButtons.forEach((b, i) => {
        b.disabled = true;
        if (i === q.correct) b.classList.add('right');
        else if (i === value) b.classList.add('wrong');
      });
    } else {
      const f = this.qOptions.querySelector('form');
      f?.querySelectorAll('input,button').forEach((x) => { x.disabled = true; });
      if (!correct) this.qOptions.append(h('p', { class: 'bb3d-key', text: `Jawaban: ${q.answers[0]}` }));
    }
    this.card.classList.add(correct ? 'is-right' : 'is-wrong');
  }

  hideCard() {
    this.card.classList.remove('on', 'is-right', 'is-wrong');
    this.pending = null;
  }

  timer(frac) {
    this.qTimer.style.transform = `scaleX(${Math.max(0, frac)})`;
    this.qTimer.classList.toggle('low', frac < 0.3);
  }

  keyAnswer(key) {
    if (!this.pending || !this.optionButtons?.length) return false;
    const i = '12345678'.indexOf(key) >= 0 ? '12345678'.indexOf(key) : 'abcdefgh'.indexOf(key.toLowerCase());
    if (i >= 0 && i < this.optionButtons.length) {
      this.choose(i);
      return true;
    }
    return false;
  }

  showSwing(on) {
    this.swing.classList.toggle('on', on);
  }

  /** p: 0..1 posisi bola menuju zona; win: lebar jendela timing relatif. */
  swingMeter(p, win) {
    this.swingBar.style.left = `${p * 100}%`;
    this.swingMark.style.width = `${win * 100}%`;
  }

  say(text, kind = '', sub = '') {
    this.banner.textContent = text;
    this.banner.className = `bb3d-banner on ${kind}`;
    this.sub.textContent = sub;
    this.sub.className = `bb3d-sub${sub ? ' on' : ''}`;
    clearTimeout(this.sayTimer);
    this.sayTimer = setTimeout(() => {
      this.banner.className = 'bb3d-banner';
      this.sub.className = 'bb3d-sub';
    }, 1900);
  }

  flash(color = '#fff') {
    this.flashEl.style.background = color;
    this.flashEl.classList.remove('go');
    void this.flashEl.offsetWidth;
    this.flashEl.classList.add('go');
  }

  showEnd(r) {
    const verdict = r.win ? 'MENANG! 🏆' : r.tie ? 'SERI!' : 'KALAH';
    const stars = '★'.repeat(r.stars) + '☆'.repeat(3 - r.stars);
    this.endBody.replaceChildren(
      h('p', { class: 'bb3d-kicker', text: 'Pertandingan selesai' }),
      h('h2', { class: r.win ? 'win' : '', text: verdict }),
      h('p', { class: 'bb3d-stars', text: stars }),
      h('p', { class: 'bb3d-final', text: `KAMU ${r.runs} - ${r.opponentRuns} LAWAN` }),
      h('div', { class: 'bb3d-stats' },
        ...[['Skor', r.score], ['Jawaban benar', `${r.correct}/${r.answered}`], ['Akurasi', `${r.accuracy}%`], ['Hit', r.hits], ['Home Run', r.homeRuns], ['Waktu', `${Math.round(r.durationSec)} dtk`]]
          .map(([k, v]) => h('div', {}, h('small', { text: k }), h('b', { text: String(v) })))),
      h('p', { class: 'bb3d-status', 'data-role': 'submit', text: r.submitText ?? '' }),
    );
    this.endScreen.classList.add('on');
  }

  setSubmitStatus(text, error = false) {
    const p = this.endBody.querySelector('[data-role="submit"]');
    if (p) {
      p.textContent = text;
      p.classList.toggle('error', error);
    }
  }

  hideEnd() {
    this.endScreen.classList.remove('on');
  }
}
