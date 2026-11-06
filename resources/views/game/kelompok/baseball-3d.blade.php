@php
    $roomCode = (string) ($room->code ?? $room->room_code ?? 'DEMO99');
    $roomTitle = $room->title ?? $room->quiz_title ?? 'Baseball Kuis 3D';
    $isHost = !empty($isHost);
    $isDemo = !empty($isDemo) || $roomCode === 'DEMO99';
    $arenaSuffix = $arenaChannelSuffix ?? '';
    $arenaNo = $viewArena ?? null;
    // Kunci jawaban hanya dikirim ke layar guru (wasit). Murid menerima soal satu per satu lewat siaran guru.
    $bbQuestions = ($isHost || $isDemo) ? array_values($questions ?? []) : [];
    $hudSub = $isDemo
        ? 'Pratinjau · lawan komputer'
        : (($isHost ? 'Guru · ' : '').($arenaNo ? 'Arena '.$arenaNo.' · ' : '').'PIN '.$roomCode);
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>⚾ {{ $roomTitle }} - Baseball Kuis 3D | SMP Quiz</title>
    @include('partials.prevent-back-cache')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @unless($isDemo)
        @include('partials.broadcasting-config')
        @vite(['resources/js/app.js'])
    @endunless
    <link rel="stylesheet" href="{{ asset('assets/baseball3d/baseball3d.css') }}?v={{ @filemtime(public_path('assets/baseball3d/baseball3d.css')) }}">
    <style>
        html, body { margin: 0; height: 100%; background: #0b1530; overflow: hidden; font-family: 'Plus Jakarta Sans', system-ui, sans-serif; }
        /* Game memenuhi layar di bawah HUD bersama (bukan kotak 16:9 kecil) */
        #bbRoot { position: fixed; left: 0; right: 0; bottom: 0; top: var(--qm-hud-h, 60px); }
        #bbRoot.bb3d { --bb3d-font: 'Plus Jakarta Sans', system-ui, sans-serif; --bb3d-radius: 0px; }
        #bbRoot .bb3d-stage { width: 100%; height: 100%; aspect-ratio: auto; max-height: none; }
        /* Nama/room sudah tampil di HUD */
        #bbRoot .bb3d-progress { display: none; }
        /* Panel duel yang sedang tersembunyi jangan mengintip di tepi atas */
        #bbRoot .bb3d-duel:not(.on) { visibility: hidden; }
        #bbBoot { position: fixed; inset: 0; display: grid; place-items: center; color: #e2e8f0; font-weight: 700; font-size: 15px; text-align: center; padding: 24px; }
        #bbBoot.is-error { color: #fecaca; }
    </style>
</head>
<body>
    @include('game.partials.hud', ['hud' => [
        'name' => $playerName ?? ($isHost ? 'Guru' : 'Pemain'),
        'sub' => $hudSub,
    ]])

    <div id="bbBoot" role="status">Menyiapkan stadion…</div>
    <div id="bbRoot"></div>

    <script type="module">
        const IS_DEMO = @json($isDemo);
        const IS_HOST = @json($isHost);
        const ROOM = @json($roomCode);
        const ARENA = @json($arenaNo);
        const CHANNEL = 'game.' + ROOM + @json($arenaSuffix);
        const QUESTIONS = @json($bbQuestions);
        const ME = IS_HOST
            ? { id: 'host-' + @json(Auth::id()), name: @json($playerName ?? 'Guru') }
            : { id: String(@json($participantId ?? null) ?? ''), name: @json($playerName ?? 'Siswa') };
        const VER = @json((string) @filemtime(public_path('assets/baseball3d/src/pvp/host.js')));

        const root = document.getElementById('bbRoot');
        const boot = document.getElementById('bbBoot');
        const fail = (msg) => { boot.textContent = msg; boot.classList.add('is-error'); boot.hidden = false; };

        /** Laravel Echo dimuat oleh app.js (module); tunggu sebentar sampai siap. */
        async function waitForEcho(ms = 8000) {
            const end = Date.now() + ms;
            while (!window.Echo && Date.now() < end) await new Promise((r) => setTimeout(r, 100));
            return !!window.Echo;
        }

        /** Simpan hasil ke server: jawaban benar tiap murid (dinilai di layar guru) jadi skor sesi. */
        async function saveResult(result) {
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            const teamName = (id) => (result.teams.find((t) => t.id === id) || {}).name || id;
            const res = await fetch(@json(route('game.kelompok.hasil')), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({
                    room: ROOM,
                    arena: ARENA || 0,
                    game: 'baseball_3d',
                    teams: [
                        { name: teamName('A'), score: result.score.A, win: result.winner === 'A' },
                        { name: teamName('B'), score: result.score.B, win: result.winner === 'B' },
                    ],
                    students: result.players.map((p) => ({
                        id: p.id, name: p.name, ok: p.correct, team: p.group || 0,
                    })),
                }),
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) throw new Error(data.message || `server menjawab ${res.status}`);
            return 'Skor semua murid tersimpan ✓';
        }

        try {
            if (IS_DEMO) {
                // Pratinjau guru: mode individu melawan tim komputer, memakai soal paket.
                const { mountBaseball3D } = await import(`/assets/baseball3d/baseball3d.js?v=${VER}`);
                await mountBaseball3D(root, {
                    questions: QUESTIONS.length ? QUESTIONS : undefined,
                    title: 'Baseball Kuis 3D',
                    innings: 2,
                    onFinish: async () => 'Mode pratinjau: skor tidak disimpan.',
                });
            } else {
                if (!(await waitForEcho())) throw new Error('Koneksi realtime belum siap. Muat ulang halaman.');
                if (IS_HOST && !QUESTIONS.length) throw new Error('Paket kuis ini belum punya soal.');
                const { mountBaseball3DPvp } = await import(`/assets/baseball3d/baseball3d-pvp.js?v=${VER}`);
                const api = await mountBaseball3DPvp(root, {
                    role: IS_HOST ? 'host' : 'player',
                    room: ROOM,
                    roomLabel: ARENA ? `${ROOM} · A${ARENA}` : ROOM,
                    channel: CHANNEL,
                    lockedTeams: true,
                    userId: ME.id,
                    userName: ME.name,
                    questions: IS_HOST ? QUESTIONS : undefined,
                    demo: false,
                    joinHint: ARENA ? `Arena ${ARENA}: murid yang dibagi ke arena ini otomatis masuk.` : 'Murid yang sudah bergabung otomatis masuk ke tim kelompoknya.',
                    onFinish: IS_HOST ? (result) => {
                        // Simpan nomor kelompok asli tiap murid (bukan Tim Biru/Merah).
                        result.players.forEach((p) => { p.group = api?.host?.groupOf(p.id) || 0; });
                        return saveResult(result);
                    } : undefined,
                });
                root.baseball3d = api;
            }
            boot.hidden = true;
        } catch (err) {
            fail('Game tidak bisa dimuat: ' + (err && err.message ? err.message : err));
        }
    </script>
    @include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost])
</body>
</html>
