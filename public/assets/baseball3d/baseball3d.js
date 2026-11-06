/**
 * Baseball Quiz 3D — pintu masuk.
 *
 * Cara pakai paling sederhana (otomatis):
 *   <link rel="stylesheet" href="/games/baseball3d/baseball3d.css">
 *   <div data-baseball3d data-questions-url="/api/quiz/5/questions" data-submit-url="/api/game/score"></div>
 *   <script type="module" src="/games/baseball3d/baseball3d.js"></script>
 *
 * Atau lewat JavaScript:
 *   import { mountBaseball3D } from '/games/baseball3d/baseball3d.js';
 *   const game = await mountBaseball3D(el, { questions: [...], onFinish: (hasil) => {...} });
 */
import { BaseballGame } from './src/game.js';
import { normalizeQuestions, DEMO_QUESTIONS } from './src/questions.js';

const num = (v, d) => (v === undefined || v === '' || Number.isNaN(Number(v)) ? d : Number(v));

function csrf(options) {
  return options.csrfToken ?? document.querySelector('meta[name="csrf-token"]')?.content ?? null;
}

async function loadQuestions(options) {
  let raw = options.questions;
  if (!raw && options.questionsUrl) {
    const res = await fetch(options.questionsUrl, {
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin',
    });
    if (!res.ok) throw new Error(`server menjawab ${res.status}`);
    raw = await res.json();
  }
  if (!raw && options.demo !== false) raw = DEMO_QUESTIONS;
  const { questions, skipped } = normalizeQuestions(raw ?? [], { correctBase: options.correctBase ?? 0, shuffleOptions: options.shuffleOptions !== false });
  if (skipped) console.warn(`[baseball3d] ${skipped} soal dilewati karena formatnya tidak dikenali (cek kolom pertanyaan/pilihan/kunci).`);
  return questions;
}

async function postScore(options, result) {
  const body = {
    ...(options.extra ?? {}),
    game: 'baseball3d',
    score: result.score,
    runs: result.runs,
    opponent_runs: result.opponentRuns,
    win: result.win,
    correct: result.correct,
    answered: result.answered,
    accuracy: result.accuracy,
    hits: result.hits,
    home_runs: result.homeRuns,
    stars: result.stars,
    duration_sec: Math.round(result.durationSec),
    answers: result.answers,
  };
  const token = csrf(options);
  const res = await fetch(options.submitUrl, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
      ...(token ? { 'X-CSRF-TOKEN': token } : {}),
    },
    body: JSON.stringify(body),
  });
  if (!res.ok) {
    let msg = `server menjawab ${res.status}`;
    try { msg = (await res.json()).message ?? msg; } catch { /* bukan JSON */ }
    throw new Error(msg);
  }
  try {
    const data = await res.json();
    return data.message ?? 'Skor tersimpan ✓';
  } catch {
    return 'Skor tersimpan ✓';
  }
}

/**
 * Pasang game ke sebuah elemen.
 * @param {HTMLElement} el
 * @param {object} options lihat README
 * @returns {Promise<{ game: BaseballGame, destroy: Function }>}
 */
export async function mountBaseball3D(el, options = {}) {
  el.classList.add('bb3d');
  const stage = document.createElement('div');
  stage.className = 'bb3d-stage';
  el.replaceChildren(stage);

  const userFinish = options.onFinish;
  const game = new BaseballGame(stage, {
    title: options.title ?? 'Baseball Quiz 3D',
    innings: num(options.innings, 3),
    battersPerInning: num(options.battersPerInning, 5),
    questionTime: num(options.questionTime, 20),
    opponent: options.opponent ?? 'normal',
    pitchSpeed: num(options.pitchSpeed, 1),
    maxQuestions: num(options.maxQuestions, 0),
    quality: options.quality ?? 'auto',
    checkAnswer: options.checkAnswer,
    submitUrl: options.submitUrl,
    onFinish: options.submitUrl || userFinish
      ? async (result) => {
        let msg;
        if (options.submitUrl) msg = await postScore(options, result);
        if (userFinish) msg = (await userFinish(result)) ?? msg;
        return msg;
      }
      : null,
  });

  try {
    const questions = await loadQuestions(options);
    if (!questions.length) throw new Error('belum ada soal yang bisa dipakai');
    game.setQuestions(questions);
    game.ui.setLoading(`${questions.length} soal siap. Klik untuk mulai!`, true);
  } catch (err) {
    game.ui.setLoading(`Soal tidak bisa dimuat: ${err.message}`, false, true);
  }
  return { game, destroy: () => game.destroy() };
}

/** Baca konfigurasi dari atribut data-* (untuk Blade/HTML biasa). */
function optionsFromDataset(el) {
  const d = el.dataset;
  const inline = el.querySelector('script[type="application/json"]');
  let questions;
  if (inline) {
    try { questions = JSON.parse(inline.textContent); } catch (e) { console.error('[baseball3d] JSON soal tidak valid', e); }
  }
  let extra;
  if (d.extra) {
    try { extra = JSON.parse(d.extra); } catch { extra = undefined; }
  }
  if (d.quizId) extra = { quiz_id: d.quizId, ...(extra ?? {}) };
  return {
    questions,
    questionsUrl: d.questionsUrl,
    submitUrl: d.submitUrl,
    csrfToken: d.csrf,
    extra,
    title: d.title,
    innings: d.innings,
    battersPerInning: d.batters,
    questionTime: d.time,
    opponent: d.opponent,
    pitchSpeed: d.pitchSpeed,
    maxQuestions: d.maxQuestions,
    quality: d.quality,
    correctBase: d.correctBase ? Number(d.correctBase) : 0,
    demo: d.demo !== 'false',
  };
}

function autoMount() {
  for (const el of document.querySelectorAll('[data-baseball3d]:not([data-bb3d-mounted])')) {
    el.setAttribute('data-bb3d-mounted', '');
    const opts = optionsFromDataset(el);
    mountBaseball3D(el, opts).then((api) => { el.baseball3d = api; });
  }
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', autoMount);
  else autoMount();
}

export { normalizeQuestions };
