@php
    $roomCode = $room->code ?? $room->room_code ?? $session->room_code;
    $roomTitle = $room->title ?? $room->quiz_title ?? $session->quiz_title ?? 'Sesi Game';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Layar Monitor Guru · {{ $gameName }} · PIN {{ $roomCode }}</title>
    @include('partials.prevent-back-cache')
    @include('partials.design-system')
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')
    <style>
        .dot { width: 10px; height: 10px; border-radius: 3px; }
        .dot-ok { background: rgb(var(--c-green)); }
        .dot-no { background: rgb(var(--c-danger)); }
        .dot-none { background: rgb(var(--c-line-strong)); }
    </style>
</head>
<body class="min-h-screen bg-paper font-sans text-ink antialiased">
    <header class="sticky top-0 z-30 border-b border-line bg-paper/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6">
            <div class="min-w-0">
                <p class="text-[13px] text-ink-3">Monitor guru · PIN <span class="num font-semibold text-ink-2">{{ $roomCode }}</span> · Guru hanya memantau</p>
                <h1 class="truncate font-display text-lg font-bold text-ink sm:text-xl">{{ $gameName }}: {{ $roomTitle }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-theme-toggle class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Ganti tema">
                    <svg class="qm-theme-moon h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                    <svg class="qm-theme-sun h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                </button>
                <a href="{{ route('session.lobby', ['room_code' => $roomCode]) }}" class="ui-btn ui-btn-secondary ui-btn-sm">Ke lobi</a>
                <form action="{{ route('session.close', ['room_code' => $roomCode]) }}" method="POST" onsubmit="return confirm('Akhiri sesi untuk semua murid? Nilai akan disimpan ke laporan.');">
                    @csrf
                    <button type="submit" class="ui-btn ui-btn-danger ui-btn-sm">Akhiri sesi</button>
                </form>
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-5 sm:px-6">
        <p id="waitingBanner" class="{{ $session->status === 'playing' ? 'hidden' : '' }} rounded-lg border border-l-4 border-line border-l-marker bg-marker-tint px-3.5 py-2.5 text-sm text-ink">
            Kuis belum dimulai. Murid muncul di sini setelah bergabung, dan progres terisi begitu mereka mulai bermain.
        </p>

        <section aria-label="Ringkasan" class="grid grid-cols-2 gap-3 sm:gap-4">
            <div class="ui-stat">
                <span class="ui-stat-icon tone-green" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="ui-stat-label">Murid online</p>
                    <p id="statOnline" class="num mt-1 text-2xl font-extrabold leading-none text-ink">0 / 0</p>
                </div>
            </div>
            <div class="ui-stat">
                <span class="ui-stat-icon tone-amber" aria-hidden="true">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9M13 17V5M8 17v-3"/></svg>
                </span>
                <div class="min-w-0">
                    <p class="ui-stat-label">Progres rata-rata</p>
                    <p id="statProgress" class="num mt-1 text-2xl font-extrabold leading-none text-ink">0%</p>
                </div>
            </div>
        </section>

        <main class="grid gap-5 lg:grid-cols-[1fr_400px]">
            <section aria-labelledby="studentsTitle">
                <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                    <h2 id="studentsTitle" class="text-base font-bold text-ink">Murid <span class="font-normal text-ink-3">({{ $totalQuestions }} soal)</span></h2>
                    <p class="flex items-center gap-3 text-[13px] text-ink-3">
                        <span class="flex items-center gap-1.5"><span class="dot dot-ok"></span>benar</span>
                        <span class="flex items-center gap-1.5"><span class="dot dot-no"></span>salah</span>
                        <span class="flex items-center gap-1.5"><span class="dot dot-none"></span>belum</span>
                    </p>
                </div>
                <div id="studentGrid" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    <p class="col-span-full py-10 text-center text-sm text-ink-3">Memuat data murid…</p>
                </div>
            </section>

            <aside class="ui-card h-fit p-4 lg:sticky lg:top-24" aria-labelledby="peekTitle">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 id="peekTitle" class="text-base font-bold text-ink">Intip layar murid</h2>
                    <button type="button" id="btnStopPeek" class="ui-btn ui-btn-secondary ui-btn-sm hidden">Berhenti</button>
                </div>
                <p id="peekEmpty" class="text-sm leading-relaxed text-ink-2">Pilih <b>Intip</b> di kartu murid untuk melihat layar game-nya. Hanya satu murid yang bisa diintip sekaligus, dan murid itu akan melihat tanda "Guru sedang melihat layarmu".</p>
                <div id="peekPanel" class="hidden">
                    <div class="mb-2 flex items-center justify-between gap-2 text-sm">
                        <span id="peekName" class="truncate font-bold text-ink"></span>
                        <span id="peekStatus" class="shrink-0 text-[13px] text-ink-3"></span>
                    </div>
                    <div class="relative flex aspect-video items-center justify-center overflow-hidden rounded-xl border border-line bg-black">
                        <img id="peekImg" alt="Layar murid" class="hidden h-full w-full object-contain">
                        <div id="peekPlaceholder" class="p-4 text-center text-sm text-white/60">Menunggu layar murid…</div>
                    </div>
                    <div id="peekStats" class="mt-3 space-y-1 text-sm text-ink-2"></div>
                </div>
            </aside>
        </main>
    </div>

    <script>
        (function () {
            const ROOM_CODE = @json((string) $roomCode);
            const CSRF = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const monitorUrl = "{{ route('session.monitor_data', ['room_code' => $roomCode]) }}";
            const peekUrl = "{{ route('session.peek', ['room_code' => $roomCode]) }}";
            const peekFrameUrl = "{{ route('session.peek_frame', ['room_code' => $roomCode]) }}";

            let students = [];
            let totalQuestions = {{ (int) $totalQuestions }};
            let peekTarget = null;
            let peekTimer = null;
            let peekSeq = 0;        // nomor frame terakhir yang sudah tampil
            let peekLoopId = 0;     // mencegah dua rantai polling berjalan bersamaan
            const PEEK_POLL_MS = 180;

            const esc = (t) => String(t ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const $ = (id) => document.getElementById(id);

            function seenLabel(s) {
                if (s.online) return '<span class="font-semibold text-school">online</span>';
                if (s.last_seen_seconds === null || s.last_seen_seconds === undefined) return '<span class="text-ink-3">belum terhubung</span>';
                const sec = s.last_seen_seconds;
                const txt = sec < 60 ? `${sec} dtk lalu` : `${Math.floor(sec / 60)} mnt lalu`;
                return `<span class="text-ink-3">terakhir ${txt}</span>`;
            }

            function renderGrid() {
                const grid = $('studentGrid');
                if (!students.length) {
                    grid.innerHTML = '<p class="col-span-full py-10 text-center text-sm text-ink-3">Belum ada murid yang bergabung.</p>';
                    return;
                }
                grid.innerHTML = students.map(s => {
                    const pct = totalQuestions ? Math.round((s.answered / totalQuestions) * 100) : 0;
                    const dots = (s.progress || []).map(v => `<span class="dot ${v === true ? 'dot-ok' : v === false ? 'dot-no' : 'dot-none'}"></span>`).join('');
                    const active = s.id === peekTarget;
                    return `
                        <div class="rounded-xl border ${active ? 'border-marker bg-marker-tint' : 'border-line bg-sheet'} p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-[12px] text-ink-3">#${esc(s.rank)} · Arena ${esc(s.arena_id ?? 1)}</p>
                                    <p class="truncate font-bold text-ink">${esc(s.name)}</p>
                                    <p class="text-[12px]">${seenLabel(s)}</p>
                                </div>
                                <div class="shrink-0 text-right">
                                    <p class="num text-lg font-extrabold leading-none text-ink">${Number(s.score)}</p>
                                    <p class="text-[12px] text-ink-3">poin</p>
                                </div>
                            </div>
                            <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-sheet-muted"><div class="h-full rounded-full bg-school transition-[width] duration-500" style="width:${pct}%"></div></div>
                            <p class="mt-1 flex items-center justify-between text-[12px] text-ink-3">
                                <span>${Number(s.answered)}/${totalQuestions} dijawab · ${Number(s.correct)} benar</span>
                                <span class="num">${pct}%</span>
                            </p>
                            <div class="mt-2 flex flex-wrap gap-1">${dots}</div>
                            <button type="button" data-peek-id="${Number(s.id)}" class="ui-btn ui-btn-sm mt-3 w-full ${active ? 'ui-btn-primary' : 'ui-btn-secondary'}">
                                ${active ? 'Sedang diintip' : 'Intip layar'}
                            </button>
                        </div>`;
                }).join('');
                grid.querySelectorAll('[data-peek-id]').forEach(btn => {
                    btn.onclick = () => startPeek(parseInt(btn.getAttribute('data-peek-id'), 10));
                });
            }

            function renderStats() {
                const online = students.filter(s => s.online).length;
                $('statOnline').textContent = `${online} / ${students.length}`;
                const avg = students.length && totalQuestions
                    ? Math.round(students.reduce((a, s) => a + s.answered / totalQuestions, 0) / students.length * 100)
                    : 0;
                $('statProgress').textContent = `${avg}%`;
            }

            async function loadMonitor() {
                try {
                    const res = await fetch(monitorUrl, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data.success) return;
                    students = data.participants || [];
                    totalQuestions = data.total_questions || totalQuestions;
                    $('waitingBanner').classList.toggle('hidden', data.status === 'playing' || data.status === 'finished');
                    renderGrid();
                    renderStats();
                    if (peekTarget) renderPeekStats();
                } catch (e) { /* coba lagi pada siklus berikutnya */ }
            }

            function renderPeekStats() {
                const s = students.find(x => x.id === peekTarget);
                if (!s) return;
                $('peekName').textContent = s.name;
                $('peekStats').innerHTML = `
                    <p>Skor <b class="num text-ink">${Number(s.score)}</b> · Peringkat #${esc(s.rank)} · Arena ${esc(s.arena_id ?? 1)}</p>
                    <p>Dijawab <b class="num text-ink">${Number(s.answered)}/${totalQuestions}</b> · Benar <b class="num text-school">${Number(s.correct)}</b></p>`;
            }

            async function postPeek(participantId) {
                await fetch(peekUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': CSRF },
                    credentials: 'same-origin',
                    body: JSON.stringify({ participant_id: participantId })
                }).catch(() => {});
            }

            async function startPeek(id) {
                peekTarget = id;
                $('peekEmpty').classList.add('hidden');
                $('peekPanel').classList.remove('hidden');
                $('btnStopPeek').classList.remove('hidden');
                $('peekImg').classList.add('hidden');
                $('peekPlaceholder').classList.remove('hidden');
                $('peekPlaceholder').textContent = 'Menunggu layar murid…';
                $('peekStatus').textContent = '';
                renderPeekStats();
                renderGrid();
                await postPeek(id);
                peekSeq = 0;
                clearTimeout(peekTimer);
                const loop = ++peekLoopId;
                // Rantai polling: minta frame berikutnya setelah jawaban sebelumnya diproses
                // (tidak menumpuk seperti setInterval saat koneksi lambat).
                const tick = async () => {
                    if (loop !== peekLoopId || !peekTarget) return;
                    const delay = await pullFrame();
                    if (loop === peekLoopId && peekTarget) peekTimer = setTimeout(tick, delay ?? PEEK_POLL_MS);
                };
                tick();
            }

            async function stopPeek() {
                peekTarget = null;
                peekLoopId++;
                clearTimeout(peekTimer);
                $('peekPanel').classList.add('hidden');
                $('peekEmpty').classList.remove('hidden');
                $('btnStopPeek').classList.add('hidden');
                renderGrid();
                await postPeek(null);
            }

            /** Mengembalikan jeda (ms) sebelum polling berikutnya. */
            async function pullFrame() {
                if (!peekTarget) return PEEK_POLL_MS;
                try {
                    const url = peekFrameUrl + (peekSeq ? `?since=${peekSeq}` : '');
                    const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                    if (!res.ok) return res.status === 429 ? 2000 : 1000;
                    const data = await res.json();
                    if (!data.success) return 1000;
                    // Target hilang (mis. kedaluwarsa): minta ulang
                    if (data.peek_target !== peekTarget) { postPeek(peekTarget); return 800; }
                    const frame = data.frame;
                    if (!data.online && !frame) {
                        $('peekStatus').textContent = 'murid offline';
                        $('peekPlaceholder').textContent = 'Murid sedang tidak membuka game.';
                        return 1000;
                    }
                    if (frame && frame.unchanged) {
                        // Belum ada frame baru: gambar lama tetap tampil
                        $('peekStatus').textContent = frame.age_seconds <= 2 ? 'langsung' : `${frame.age_seconds} dtk lalu`;
                        return PEEK_POLL_MS;
                    }
                    if (frame && frame.image) {
                        // Dekode dulu di latar, baru ditukar → tanpa kedip saat berganti frame
                        const next = new Image();
                        next.src = frame.image;
                        try { await next.decode(); } catch (e) { /* tetap tampilkan */ }
                        if (!peekTarget) return PEEK_POLL_MS;
                        $('peekImg').src = next.src;
                        peekSeq = frame.seq || 0;
                        $('peekImg').classList.remove('hidden');
                        $('peekPlaceholder').classList.add('hidden');
                        $('peekStatus').textContent = frame.age_seconds <= 2 ? 'langsung' : `${frame.age_seconds} dtk lalu`;
                    } else if (frame) {
                        $('peekImg').classList.add('hidden');
                        $('peekPlaceholder').classList.remove('hidden');
                        $('peekPlaceholder').textContent = (frame.meta && frame.meta.note) || 'Layar game tidak dapat ditangkap.';
                        $('peekStatus').textContent = 'tanpa gambar';
                        peekSeq = frame.seq || 0;
                    }
                } catch (e) { return 1000; /* abaikan, coba lagi */ }
                return PEEK_POLL_MS;
            }

            $('btnStopPeek').onclick = stopPeek;
            window.addEventListener('pagehide', () => {
                if (peekTarget && navigator.sendBeacon) {
                    const fd = new FormData();
                    fd.append('_token', CSRF);
                    navigator.sendBeacon(peekUrl, fd); // participant_id kosong = berhenti mengintip
                }
            });

            loadMonitor();
            setInterval(loadMonitor, 3000);
        })();
    </script>
</body>
</html>
