@php
    $roomCode = (string) ($room->code ?? $room->room_code ?? 'DEMO99');
    $isDemoMode = !empty($isDemo) || $roomCode === 'DEMO99';
    // Murid di sesi kelas: satu pion, soal guru berurutan, jawaban dinilai server.
    $syncMode = !$isDemoMode && empty($isHost) && !empty($participant) && !empty($questions);
    $assetBase = asset('assets/ular_tangga').'/';
    $assetVersion = @filemtime(public_path('assets/ular_tangga/js/game.js')) ?: 1;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>🐍 Ular Tangga Kuis - {{ $room->title ?? $room->quiz_title ?? 'Kuis Edukasi SMP' }}</title>
    @include('partials.prevent-back-cache')
  <link rel="icon" href="{{ $assetBase }}favicon.png">
  <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
  <script>
    // Modal hasil belajar memakai Tailwind; preflight (reset CSS) dimatikan agar tombol & judul game
    // tidak kehilangan gayanya. Konfigurasi CDN harus diisi SETELAH skrip Tailwind dimuat.
    // Warna brand dipakai tombol "Selesai" di modal hasil.
    tailwind.config = { corePlugins: { preflight: false }, theme: { extend: { colors: { brand: { emerald: '#10b981', emeraldHover: '#059669' } } } } };
  </script>
  <link rel="stylesheet" href="{{ $assetBase }}css/style.css?v={{ $assetVersion }}">
  <style>
    :where(#studentEvaluationModal) *, :where(#studentEvaluationModal) *::before, :where(#studentEvaluationModal) *::after {
      border-width: 0; border-style: solid; border-color: #334155;
    }
    :where(#studentEvaluationModal) :where(h2, h3, h4, p) { margin: 0; }
    :where(#studentEvaluationModal) :where(a) { text-decoration: none; }
    :where(#studentEvaluationModal) :where(button) { font: inherit; color: inherit; background: transparent; padding: 0; cursor: pointer; }
    #studentEvaluationModal { font-family: "Segoe UI", system-ui, -apple-system, Roboto, sans-serif; }
    #quizImg { display: block; max-width: 100%; max-height: 180px; margin: 0 auto 12px; border-radius: 10px; object-fit: contain; }
    #quizExp { margin-top: 8px; padding: 10px 12px; border-radius: 10px; background: rgba(255,255,255,.08); font-size: 14px; line-height: 1.45; }
    #quizCard { max-height: calc(100vh - 28px); overflow-y: auto; }
    #progressInfo { font-size: 13px; font-weight: 700; color: #ffe98a; }
    #playerTag { font-size: 13px; opacity: .8; }
    .rules .quiz { color: #fcd34d; }
  </style>
</head>
<body>
  <div id="app">
    <header>
      <h1>🐍 Ular Tangga Kuis 🪜</h1>
      <p class="rules">
        <span class="quiz">📝 Kotak bernomor kuning → jawab soal. Benar = maju 2 kotak.</span>
        <span class="ok">🪜 Tangga → langsung naik.</span>
        <span class="bad">🐍 Ular → langsung turun.</span>
      </p>
      <div id="playerTag">{{ $playerName ?? 'Pemain' }} · PIN {{ $roomCode }}</div>
    </header>

    <main>
      <div id="boardWrap"><canvas id="board" width="640" height="640"></canvas></div>

      <aside id="panel">
        <div id="turnInfo"><span id="turnDot"></span><span id="turnName">-</span></div>
        <div id="diceRow">
          <canvas id="diceCanvas" width="64" height="64"></canvas>
          <button id="rollBtn" disabled>🎲 Lempar Dadu</button>
        </div>
        @if($syncMode)
        <div id="progressInfo"></div>
        @endif
        <div id="scoreboard"></div>
        <div id="log"></div>
        <div id="tools">
          <button id="soundBtn" class="ghost">🔊 Suara</button>
          <button id="restartBtn" class="ghost">↺ Ulang</button>
        </div>
      </aside>
    </main>
  </div>

  <!-- LOADING -->
  <div id="loading" class="overlay"><div class="card"><h2>Memuat asset…</h2></div></div>

  <!-- SETUP -->
  <div id="setup" class="overlay hidden">
    <div class="card">
      <h2>Ular Tangga Kuis</h2>
      <p class="sub" id="setupSub">Pilih jumlah pemain dan isi nama.</p>
      <div id="countRow">
        <button data-n="1" class="chip">1</button>
        <button data-n="2" class="chip active">2</button>
        <button data-n="3" class="chip">3</button>
        <button data-n="4" class="chip">4</button>
      </div>
      <div id="nameInputs"></div>
      <label class="check"><input type="checkbox" id="optExtra" checked> Dadu 6 = main lagi</label>
      <label class="check"><input type="checkbox" id="optTimer" checked> Soal dibatasi 20 detik</label>
      <button id="startBtn" class="primary">Mulai Main</button>
    </div>
  </div>

  <!-- SOAL -->
  <div id="quiz" class="overlay hidden">
    <div class="card quiz" id="quizCard">
      <div class="quizTop">
        <span id="quizTitle">🪜 Soal Tangga</span>
        <span id="quizCat" class="tag"></span>
      </div>
      <div id="timerBar"><div id="timerFill"></div></div>
      <img id="quizImg" class="hidden" alt="Gambar soal">
      <h3 id="quizQ"></h3>
      <div id="quizOpts"></div>
      <div id="quizResult" class="hidden"></div>
      <div id="quizExp" class="hidden"></div>
      <button id="quizNext" class="primary hidden">Lanjut</button>
    </div>
  </div>

  <!-- MENANG (mode lokal) -->
  <div id="winner" class="overlay hidden">
    <canvas id="confetti"></canvas>
    <div class="card">
      <h2 id="winTitle">🏆 Pemenang!</h2>
      <div id="winStats"></div>
      <button id="againBtn" class="primary">Main Lagi</button>
    </div>
  </div>

  <script>
    window.UT_CONFIG = {
      assetBase: @json($assetBase),
      sync: @json($syncMode),
      roomCode: @json($roomCode),
      participantId: @json($participant->id ?? null),
      playerName: @json((string) ($playerName ?? 'Pemain')),
      csrf: @json(csrf_token()),
      homeUrl: @json(url('/')),
      // Preview memakai bank soal bawaan (questions.js); sesi kelas & layar guru memakai soal guru.
      questions: @json($isDemoMode ? [] : array_values($questions ?? [])),
    };
  </script>
  @if($isDemoMode)
  <script src="{{ $assetBase }}js/questions.js?v={{ $assetVersion }}"></script>
  @endif
  <script src="{{ $assetBase }}js/game.js?v={{ $assetVersion }}"></script>

  <!-- Hasil akhir sesi kelas: nilai kuis + review jawaban -->
  @include('partials.game.student-evaluation-modal')

  <!-- Panel guru: daftar murid & kontrol sesi -->
  @include('game.partials.host-game-controls')
  @include('game.partials.hud', ['hud' => [
      'name' => $playerName ?? 'Pemain',
      'stats' => [
          ['label' => 'Giliran', 'source' => '#turnName', 'value' => '–'],
      ],
      'buttons' => [
          ['icon' => 'volume', 'label' => 'Suara', 'target' => '#soundBtn'],
          ['icon' => 'refresh', 'label' => 'Ulang permainan', 'target' => '#restartBtn'],
      ],
      'hide' => ['#playerTag', '#tools'],
      'css' => 'body.has-qm-hud #app{padding-top:calc(var(--qm-hud-h) + 4px) !important}',
  ]])
    @include('game.partials.peek-client')
</body>
</html>
