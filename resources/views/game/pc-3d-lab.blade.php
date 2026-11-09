@php
    $roomCode = (string) ($room->code ?? $room->room_code ?? 'DEMO99');
    $isDemoMode = !empty($isDemo) || $roomCode === 'DEMO99';
    // Murid di sesi asli = "player" (soal guru dinilai server); pratinjau guru = "demo".
    $mode = $isDemoMode ? 'demo' : (!empty($isHost) ? 'host' : 'player');
    $assetBase = asset('assets/pc_3d_lab').'/';
    // Versi aset = file yang terakhir diubah, agar HP murid tidak memakai CSS/JS lama dari cache.
    $assetVersion = max(array_map(
        fn ($f) => @filemtime(public_path('assets/pc_3d_lab/'.$f)) ?: 1,
        ['css/style.css', 'js/app.js', 'js/data.js', 'js/engine.js', 'js/models.js', 'js/audio.js']
    ));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PC 3D Lab - {{ $room->title ?? $room->quiz_title ?? 'Bongkar & Susun Komputer' }}</title>
    @include('partials.prevent-back-cache')
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    {{-- Tailwind hanya untuk modal evaluasi bersama; preflight dimatikan agar gaya game tidak berubah. --}}
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    <script>tailwind.config = { corePlugins: { preflight: false }, theme: { extend: { colors: { brand: { emerald: '#10b981', emeraldHover: '#059669' } } } } };</script>
    {{-- Ikon tombol keluar standar (di HP hanya ikon yang tampil) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ $assetBase }}css/style.css?v={{ $assetVersion }}">
</head>
<body data-mode="explore">
    <canvas id="scene"></canvas>
    <div id="labels"></div>

    <header id="topbar">
        <div class="logo"><span class="hl">PC</span> 3D LAB</div>
        <nav class="tabs">
            <button id="tab-explore" class="tab on">🔍 Jelajahi 3D</button>
            <button id="tab-build" class="tab">🧩 Susun Ulang</button>
        </nav>
        <div class="right">
            <div class="build-only stats">
                <span>SKOR <b id="hud-score">0</b></span>
                <span>WAKTU <b id="hud-time">00:00</b></span>
                <span>SALAH <b id="hud-mistakes">0</b></span>
            </div>
            <button id="btn-sound" class="icon-btn" title="Suara">🔊</button>
        </div>
    </header>

    <div id="hint"></div>
    <div id="toast"></div>

    <!-- Kontrol mode Jelajahi -->
    <div id="controls-explore" class="controls explore-only">
        <button id="btn-explode" class="btn-main">💥 Pecah Komponen</button>
        <label class="slider">
            <span>Satukan</span>
            <input id="explode-slider" type="range" min="0" max="100" value="0">
            <span>Pecah</span>
        </label>
        <div class="row">
            <button id="btn-auto" class="btn-small on" title="Putar otomatis">⟳ Auto</button>
            <button id="btn-reset-cam" class="btn-small" title="Reset kamera">⌂ Reset</button>
        </div>
    </div>

    <!-- Kontrol mode Susun -->
    <div id="controls-build" class="controls build-only">
        <div class="progress">
            <span>Terpasang <b id="hud-progress">0/12</b></span>
            <div class="bar"><div id="progress-bar"></div></div>
        </div>
        <div class="row">
            <button id="btn-hint" class="btn-small">💡 Petunjuk (-5)</button>
            <button id="btn-restart" class="btn-small">↺ Ulangi</button>
        </div>
    </div>

    <!-- Kartu info komponen -->
    <aside id="info-card" class="hidden">
        <button id="info-close" class="icon-btn" title="Tutup">✕</button>
        <h3 id="info-name"></h3>
        <p id="info-desc"></p>
        <div class="kv"><small>SPESIFIKASI</small><span id="info-spec"></span></div>
        <div class="kv tip"><small>TIPS TEKNISI</small><span id="info-tip"></span></div>
    </aside>

    <!-- Kuis pilihan ganda -->
    <div id="quiz-modal" class="modal hidden">
        <div class="modal-card">
            <span class="tag" id="quiz-tag">KUIS PERAKITAN</span>
            <img id="quiz-img" class="quiz-img hidden" alt="Gambar soal">
            <h3 id="quiz-q"></h3>
            <div id="quiz-options"></div>
            <div id="quiz-feedback" class="hidden"></div>
            <button id="quiz-next" class="btn-main hidden">LANJUT</button>
        </div>
    </div>

    <!-- Uji Identifikasi: jawab dengan mengklik komponen 3D -->
    <div id="identify-panel" class="hidden" role="region" aria-live="polite">
        <span class="tag"><span>UJI IDENTIFIKASI · KLIK KOMPONEN</span><span id="identify-count">1/1</span></span>
        <img id="identify-img" class="quiz-img hidden" alt="Gambar soal">
        <h3 id="identify-q"></h3>
        <span class="help">Ketuk komponen yang tepat pada model 3D. Geser untuk memutar.</span>
        <div id="identify-feedback" class="hidden"></div>
        <button id="identify-next" class="btn-main hidden">LANJUT</button>
    </div>

    <!-- Hasil -->
    <div id="result-modal" class="modal hidden">
        <div class="modal-card center">
            <h2>PC BERHASIL DIRAKIT! 🎉</h2>
            <div id="stars"></div>
            <div class="result-grid">
                <div><small>SKOR</small><b id="r-score">0</b></div>
                <div><small>KUIS BENAR</small><b id="r-quiz">0/0</b></div>
                <div><small>KESALAHAN</small><b id="r-mistakes">0</b></div>
                <div><small>WAKTU</small><b id="r-time">00:00</b></div>
            </div>
            <p id="r-comment"></p>
            <div class="row center">
                <button id="r-again" class="btn-main">SUSUN LAGI</button>
                <button id="r-explore" class="btn-small">🔍 Jelajahi 3D</button>
            </div>
        </div>
    </div>

    <div id="fallback" class="modal hidden"><div class="modal-card center"><h3>Maaf</h3><p></p></div></div>

    <script>
        window.PC_LAB_CONFIG = {
            mode: @json($mode),
            roomCode: @json($roomCode),
            playerName: @json((string) ($playerName ?? 'Murid')),
            csrf: @json(csrf_token()),
            submitUrl: @json($isDemoMode ? null : route('game.submit_task', $roomCode)),
            questions: @json(array_values($questions ?? [])),
        };
    </script>
    <script src="{{ $assetBase }}js/data.js?v={{ $assetVersion }}"></script>
    <script src="{{ $assetBase }}js/audio.js?v={{ $assetVersion }}"></script>
    <script src="{{ $assetBase }}js/engine.js?v={{ $assetVersion }}"></script>
    <script src="{{ $assetBase }}js/models.js?v={{ $assetVersion }}"></script>
    <script src="{{ $assetBase }}js/app.js?v={{ $assetVersion }}"></script>

    <!-- Hasil akhir sesi kelas: nilai kuis + review jawaban -->
    @include('partials.game.student-evaluation-modal')

    @if(!empty($isHost))
        @include('game.partials.host-game-controls')
    @endif
    @include('game.partials.hud', ['hud' => [
        'name' => $playerName ?? 'Murid',
        'stats' => [
            ['label' => 'Skor', 'source' => '#hud-score', 'value' => '0'],
            ['label' => 'Waktu', 'source' => '#hud-time', 'value' => '00:00'],
            ['label' => 'Salah', 'source' => '#hud-mistakes', 'value' => '0'],
        ],
        'buttons' => [
            ['icon' => 'volume', 'label' => 'Suara', 'target' => '#btn-sound'],
        ],
        // Logo, statistik & tombol suara lama digantikan HUD; tab Jelajahi/Susun tetap, tepat di bawah HUD.
        'hide' => ['#topbar .logo', '#topbar .right'],
        'css' => 'body.has-qm-hud #topbar{top:var(--qm-hud-h) !important;height:auto !important;padding-top:0 !important;justify-content:center !important;background:none !important;border:0 !important;box-shadow:none !important;pointer-events:none} body.has-qm-hud #topbar .tabs{pointer-events:auto} body.has-qm-hud #hint{top:calc(var(--qm-hud-h) + 52px) !important}',
    ]])
    @include('game.partials.peek-client')
    @include('partials.game.session-watch', ['roomCode' => $roomCode, 'isHost' => $isHost ?? false])
</body>
</html>
