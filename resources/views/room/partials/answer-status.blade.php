{{--
    Panel "Status jawaban" untuk layar proyektor guru (kuis individu & kelompok).
    Menampilkan siapa yang SUDAH dan BELUM menjawab soal yang sedang berjalan.
    Data dari state kuis langsung (server): individu → state.participants[].answered,
    kelompok → state.teams[] (answered + nama perwakilan). Dipanggil lewat window.qmAnswerStatus.render(state).
    Parameter: $mode = 'individu' | 'kelompok'
--}}
<button type="button" id="answerStatusBtn" aria-controls="answerStatusPanel" aria-expanded="false"
        class="px-2.5 py-1.5 rounded-lg bg-slate-800 border border-slate-600 hover:bg-slate-700 text-white text-xs font-bold transition flex items-center gap-1.5"
        title="Lihat siapa yang sudah dan belum menjawab">
    <span aria-hidden="true">👥</span><span>Status jawaban</span>
    <span id="answerStatusCount" class="px-1.5 py-0.5 rounded bg-slate-950/60 text-emerald-300 font-mono">-</span>
</button>

<div id="answerStatusPanel" class="fixed inset-y-0 right-0 z-[60] w-full max-w-sm translate-x-full transition-transform duration-300 ease-out bg-slate-950/95 backdrop-blur border-l border-slate-700 shadow-2xl flex flex-col" role="dialog" aria-modal="false" aria-labelledby="answerStatusTitle" aria-hidden="true">
    <div class="flex items-center justify-between gap-3 px-4 py-3 border-b border-slate-800">
        <div>
            <h2 id="answerStatusTitle" class="text-base font-black text-white">Status jawaban</h2>
            <p id="answerStatusSub" class="text-xs text-slate-400">Soal belum dimulai</p>
        </div>
        <button type="button" id="answerStatusClose" class="w-9 h-9 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 text-lg leading-none" aria-label="Tutup panel status jawaban">×</button>
    </div>
    <div class="flex-1 overflow-y-auto px-4 py-3 space-y-4">
        <section>
            <h3 class="text-xs font-black uppercase tracking-wider text-amber-300 mb-2">Belum menjawab <span id="answerStatusPendingN" class="font-mono">0</span></h3>
            <ul id="answerStatusPending" class="flex flex-wrap gap-1.5"></ul>
        </section>
        <section>
            <h3 class="text-xs font-black uppercase tracking-wider text-emerald-300 mb-2">Sudah menjawab <span id="answerStatusDoneN" class="font-mono">0</span></h3>
            <ul id="answerStatusDone" class="flex flex-wrap gap-1.5"></ul>
        </section>
    </div>
    <p class="px-4 py-2 border-t border-slate-800 text-[11px] text-slate-500">Diperbarui otomatis. Isi jawaban tidak ditampilkan.</p>
</div>

<script>
(function () {
    const MODE = @json($mode ?? 'individu');
    const TEAM_NAMES = {1: 'Regu 1: Garuda', 2: 'Regu 2: Rajawali', 3: 'Regu 3: Cendrawasih', 4: 'Regu 4: Komodo'};
    const $ = (id) => document.getElementById(id);
    const panel = $('answerStatusPanel');
    const btn = $('answerStatusBtn');
    if (!panel || !btn) return;
    // Panel ditaruh langsung di <body> (bilah atas memakai blur; elemen "fixed" di dalamnya bisa salah posisi)
    document.body.appendChild(panel);

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c]));
    const chip = (text, done, sub) =>
        `<li class="px-2.5 py-1 rounded-lg text-xs font-bold border ${done ? 'bg-emerald-500/15 border-emerald-500/40 text-emerald-200' : 'bg-amber-500/10 border-amber-500/40 text-amber-100'}">` +
        `${done ? '✓ ' : ''}${esc(text)}${sub ? `<span class="block text-[10px] font-semibold opacity-75">${esc(sub)}</span>` : ''}</li>`;

    function setOpen(open) {
        panel.classList.toggle('translate-x-full', !open);
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    btn.addEventListener('click', () => setOpen(panel.classList.contains('translate-x-full')));
    $('answerStatusClose').addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });
    // Kotak "Jawaban masuk" / "Kesiapan regu" di panggung juga membuka panel
    const bindStageBoxes = () => document.querySelectorAll('[data-open-answer-status]').forEach((el) => {
        el.style.cursor = 'pointer';
        el.title = 'Lihat siapa yang sudah dan belum menjawab';
        el.addEventListener('click', () => setOpen(true));
    });
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bindStageBoxes); else bindStageBoxes();

    function render(state) {
        if (!state) return;
        const active = state.index >= 0 && ['question', 'locked', 'revealed'].includes(state.phase);
        $('answerStatusSub').textContent = active
            ? `Soal #${state.index + 1} dari ${state.total}${state.phase === 'question' ? ' · sedang dijawab' : ' · waktu habis'}`
            : (state.phase === 'finished' ? 'Kuis selesai' : 'Soal belum dimulai');

        let done = [], pending = [];
        if (MODE === 'kelompok') {
            (state.teams || []).forEach((t) => {
                const name = TEAM_NAMES[t.id] || `Regu ${t.id}`;
                if (!t.members) return;   // regu tanpa anggota tidak ditampilkan
                const who = t.responder ? `Perwakilan: ${t.responder.name}` : 'Belum ada perwakilan';
                (active && t.answered ? done : pending).push(chip(name, active && t.answered, who));
            });
        } else {
            (state.participants || []).slice().sort((a, b) => String(a.name).localeCompare(String(b.name), 'id'))
                .forEach((p) => (active && p.answered ? done : pending).push(chip(p.name, active && p.answered)));
        }
        $('answerStatusDone').innerHTML = done.join('') || '<li class="text-xs text-slate-500">Belum ada</li>';
        $('answerStatusPending').innerHTML = pending.join('') || '<li class="text-xs text-slate-500">Semua sudah menjawab 🎉</li>';
        $('answerStatusDoneN').textContent = done.length;
        $('answerStatusPendingN').textContent = pending.length;
        $('answerStatusCount').textContent = active ? `${done.length}/${done.length + pending.length}` : '-';
    }

    window.qmAnswerStatus = {render, open: () => setOpen(true), close: () => setOpen(false)};
})();
</script>
