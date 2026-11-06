/**
 * Baseball Quiz 3D — mode PvP kelompok (2 tim, tiap siswa di perangkat sendiri).
 *
 * Layar guru:
 *   <div data-baseball3d-pvp data-role="host" data-room="AB12CD" data-user-id="1" data-user-name="Bu Guru"
 *        data-questions-url="..." data-submit-url="..." data-join-hint="Buka smpquiz.test/main lalu masukkan kode"></div>
 * Perangkat siswa:
 *   <div data-baseball3d-pvp data-role="player" data-room="AB12CD" data-user-id="42" data-user-name="Budi"></div>
 *   <script type="module" src="/games/baseball3d/baseball3d-pvp.js"></script>
 *
 * Realtime memakai window.Echo (Laravel Echo + Reverb). data-transport="local" = antar-tab satu browser (demo).
 */
import { PvpGame } from './src/pvp/view.js';
import { PvpHost } from './src/pvp/host.js';
import { connectTransport } from './src/pvp/transport.js';
import { normalizeQuestions, DEMO_QUESTIONS } from './src/questions.js';

async function loadQuestions(o) {
  let raw = o.questions;
  if (!raw && o.questionsUrl) {
    const res = await fetch(o.questionsUrl, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
    if (!res.ok) throw new Error(`server menjawab ${res.status}`);
    raw = await res.json();
  }
  if (!raw && o.demo !== false) raw = DEMO_QUESTIONS;
  return normalizeQuestions(raw ?? [], { correctBase: o.correctBase ?? 0 }).questions;
}

async function postResult(o, result) {
  const token = o.csrfToken ?? document.querySelector('meta[name="csrf-token"]')?.content;
  const res = await fetch(o.submitUrl, {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...(token ? { 'X-CSRF-TOKEN': token } : {}) },
    body: JSON.stringify({
      ...(o.extra ?? {}),
      room: o.room,
      game: 'baseball3d-pvp',
      winner: result.winner,
      score_a: result.score.A,
      score_b: result.score.B,
      duration_sec: result.durationSec,
      players: result.players.map((p) => ({
        user_id: p.id, team: p.team, win: p.win, points: p.points, correct: p.correct, answered: p.answered, accuracy: p.accuracy,
        hits: p.hits, home_runs: p.homeRuns, runs: p.runs, strikeouts: p.strikeoutsWon, catches: p.catches, mvp: result.mvp.includes(p.id),
      })),
    }),
  });
  if (!res.ok) {
    let msg = `server menjawab ${res.status}`;
    try { msg = (await res.json()).message ?? msg; } catch { /* bukan JSON */ }
    throw new Error(msg);
  }
  try { return (await res.json()).message ?? 'Skor semua siswa tersimpan ✓'; } catch { return 'Skor semua siswa tersimpan ✓'; }
}

export async function mountBaseball3DPvp(el, o) {
  el.classList.add('bb3d');
  const stage = document.createElement('div');
  stage.className = 'bb3d-stage';
  el.replaceChildren(stage);
  const role = o.role === 'host' ? 'host' : 'player';
  const me = { id: String(o.userId), name: o.userName || (role === 'host' ? 'Guru' : 'Siswa'), role: role === 'host' ? 'host' : 'player' };
  let host = null;
  const view = new PvpGame(stage, {
    role, me, code: o.roomLabel ?? o.room, joinHint: o.joinHint, quality: o.quality, transport: null, lockedTeams: !!o.lockedTeams,
    onHostCommand: (cmd, arg) => {
      if (!host) return;
      if (cmd === 'start') {
        Object.assign(host.cfg, arg);
        host.start();
      } else if (cmd === 'shuffle') host.shuffleTeams();
      else if (cmd === 'move') host.moveMember(arg);
      else if (cmd === 'pause') {
        host.setPaused(arg);
        view.setPausedLocal(arg);
      } else if (cmd === 'lobby') host.reset();
    },
  });
  try {
    const transport = await connectTransport({ kind: o.transport ?? 'echo', code: o.room, me, channel: o.channel });
    view.attach(transport);
    if (role === 'host') {
      const questions = await loadQuestions(o);
      if (!questions.length) throw new Error('belum ada soal yang bisa dipakai');
      host = new PvpHost({
        transport, view, questions, lockedTeams: !!o.lockedTeams,
        cfg: { innings: Number(o.innings) || 3, questionTime: Number(o.questionTime) || 20, catchTime: Number(o.catchTime) || 8, battersPerHalf: Number(o.battersPerHalf) || 0 },
        onFinish: o.submitUrl ? (r) => postResult(o, r) : o.onFinish,
      });
      view.setLobbyInfo(`${questions.length} soal siap. Menunggu siswa masuk…`);
    }
    return { view, host, transport, destroy: () => view.destroy() };
  } catch (err) {
    view.setLobbyInfo(`Tidak bisa masuk room: ${err.message}`, true);
    return { view, host: null, transport: null, destroy: () => view.destroy() };
  }
}

function autoMount() {
  for (const el of document.querySelectorAll('[data-baseball3d-pvp]:not([data-bb3d-mounted])')) {
    el.setAttribute('data-bb3d-mounted', '');
    const d = el.dataset;
    let extra;
    if (d.quizId) extra = { quiz_id: d.quizId };
    mountBaseball3DPvp(el, {
      role: d.role, room: d.room, userId: d.userId, userName: d.userName, transport: d.transport,
      questionsUrl: d.questionsUrl, submitUrl: d.submitUrl, csrfToken: d.csrf, joinHint: d.joinHint,
      innings: d.innings, questionTime: d.time, catchTime: d.catchTime, battersPerHalf: d.batters,
      quality: d.quality, correctBase: d.correctBase ? Number(d.correctBase) : 0, demo: d.demo !== 'false', extra,
    }).then((api) => { el.baseball3d = api; });
  }
}

if (typeof document !== 'undefined') {
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', autoMount);
  else autoMount();
}
