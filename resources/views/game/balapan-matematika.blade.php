@php
    $roomCode = (string) ($room->code ?? $room->room_code ?? 'DEMO99');
    $isDemoMode = !empty($isDemo) || $roomCode === 'DEMO99';
    // Guru (layar proyektor) melihat arena; murid bermain; preview = demo lokal melawan bot.
    $mode = $isDemoMode ? 'demo' : (!empty($isHost) ? 'host' : 'player');
    $assetBase = asset('assets/balapan_matematika').'/';
    // Versi aset = file yang terakhir diubah, agar HP murid tidak memakai CSS/JS lama dari cache.
    $assetVersion = max(array_map(
        fn ($f) => @filemtime(public_path('assets/balapan_matematika/'.$f)) ?: 1,
        ['css/style.css', 'js/cars.js', 'js/ui.js', 'js/race.js']
    ));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>🏁 Balapan Matematika - {{ $room->title ?? $room->quiz_title ?? 'Kuis Edukasi SMP' }}</title>
  <link rel="stylesheet" href="{{ $assetBase }}css/style.css?v={{ $assetVersion }}">
  <style>
    .join-card { max-width: 440px; margin: 6vh auto 0; text-align: center; }
    .join-card .hero-car { width: 190px; margin: 0 auto 6px; }
    .q-card { text-align: center; position: relative; overflow: hidden; }
    .q-num { font-weight: 800; color: var(--muted); }
    .q-text { font-family: var(--font-head); font-weight: 800; font-size: clamp(30px, 7vw, 56px); margin: 8px 0 14px; word-break: break-word; }
    .q-text.long { font-size: clamp(20px, 4.5vw, 30px); }
    .q-text.xlong { font-size: clamp(17px, 3.6vw, 22px); line-height: 1.3; text-align: left; }
    .q-img { display: block; max-width: 100%; max-height: 200px; margin: 0 auto 12px; border-radius: 12px; border: 3px solid var(--line); object-fit: contain; background: #fff; }
    .options { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; max-width: 640px; margin: 0 auto; }
    .options .btn { font-size: 24px; padding: 14px; display: flex; align-items: center; gap: 10px; text-align: left; justify-content: center; }
    .options.long { grid-template-columns: 1fr; }
    .options.long .btn { font-size: 17px; justify-content: flex-start; }
    .options .btn:nth-child(4n+1) { background: var(--red); } .options .btn:nth-child(4n+2) { background: var(--blue); }
    .options .btn:nth-child(4n+3) { background: var(--orange); } .options .btn:nth-child(4n+4) { background: var(--purple); }
    .opt-key { flex: none; width: 30px; height: 30px; border-radius: 50%; background: rgba(255,255,255,.25); display: grid; place-items: center; font-size: 16px; }
    .opt-text { word-break: break-word; }
    .feedback { position: absolute; inset: 0; display: grid; place-items: center; text-align: center; padding: 12px; font-family: var(--font-head); font-weight: 800; font-size: 40px; color: #fff; opacity: 0; pointer-events: none; }
    .feedback small { display: block; font-size: 20px; }
    .feedback.ok { background: var(--green); animation: fb .7s ease both; }
    .feedback.no { background: var(--red); animation: fb 1.1s ease both; }
    @keyframes fb { 0% { opacity: 0; transform: scale(.9); } 15%, 75% { opacity: .97; transform: scale(1); } 100% { opacity: 0; } }
    .shake { animation: shake .4s; }
    @keyframes shake { 20%, 60% { transform: translateX(-8px); } 40%, 80% { transform: translateX(8px); } }
    .layout { display: grid; gap: 16px; }
    .center { text-align: center; }
    .result-me { font-family: var(--font-head); font-size: 26px; font-weight: 800; text-align: center; margin: 6px 0 0; }
    .result-grade { text-align: center; font-weight: 800; color: var(--grass-d); font-size: 18px; margin-bottom: 6px; }
    .track-more { text-align: center; font-weight: 800; font-size: 13px; color: var(--line); margin-top: 6px; }
    .review { margin-top: 14px; }
    .review summary { cursor: pointer; font-family: var(--font-head); font-weight: 800; font-size: 18px; padding: 8px 0; }
    .rv-item { background: #fff; border: 2px solid var(--line); border-left-width: 8px; border-radius: 12px; padding: 10px 12px; margin-top: 8px; font-size: 15px; line-height: 1.4; }
    .rv-item.ok { border-left-color: var(--green); } .rv-item.no { border-left-color: var(--red); } .rv-item.skip { border-left-color: #c9d3e3; }
    .rv-item span { font-weight: 800; }
    /* Arena guru */
    .arena-head { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; }
    .code-big { font-family: var(--font-head); font-weight: 800; font-size: 48px; letter-spacing: 6px; line-height: 1; }
    .status-tag { display: inline-block; background: var(--yellow); border: 3px solid var(--line); border-radius: 999px; padding: 4px 12px; font-weight: 800; }
    .arena-head .row > * { flex: none; }
    .arena-grid { display: grid; grid-template-columns: 1fr 360px; gap: 16px; align-items: start; margin-top: 16px; }
    @media (max-width: 1000px) { .arena-grid { grid-template-columns: 1fr; } }
    a.btn { text-decoration: none; display: inline-block; }
    @media (max-width: 640px) {
      .options .btn { font-size: 20px; }
      .options.long .btn { font-size: 16px; }
      .code-big { font-size: 36px; }
    }
    /* HP kecil: stopwatch, nomor soal, poin, dan tombol suara muat dalam satu baris. */
    @media (max-width: 420px) {
      .hud { gap: 6px; }
      .pill { font-size: 15px; padding: 3px 10px; }
      .pill.watch { min-width: 92px; }
      .icon-btn { width: 38px; height: 38px; font-size: 17px; }
    }
  </style>
    {{-- Popup giliran & jeda setelah jawaban salah (lihat public/js/qm-play-aids.js) --}}
    <script src="{{ asset('js/qm-play-aids.js') }}?v={{ @filemtime(public_path('js/qm-play-aids.js')) }}"></script>
</head>
<body>
  <div class="wrap">
    <div class="topbar">
      <div class="logo">🏁 Balapan Matematika<small id="roomTitle">{{ $room->title ?? $room->quiz_title ?? '' }}</small></div>
      <div class="hud">
        <span class="pill watch" id="watch">00:00.0</span>
        @if($mode !== 'host')
        <span class="pill hidden" id="qCounter"></span>
        <span class="pill" id="myPoints">⭐ 0</span>
        @endif
        <button class="icon-btn" id="mute" title="Suara" type="button"></button>
      </div>
    </div>

    @if($mode === 'host')
    <!-- ARENA GURU (tampilkan di proyektor) -->
    <div class="card arena-head">
      <div>
        <div class="muted" style="font-weight:800">PIN sesi</div>
        <div class="code-big" id="aCode">{{ $roomCode }}</div>
      </div>
      <div style="flex:1;min-width:220px">
        <div style="font-weight:800" id="aTitle">{{ $room->title ?? $room->quiz_title ?? '' }}</div>
        <div style="margin-top:6px" class="hud">
          <span class="status-tag" id="aStatus">Memuat…</span>
          <span class="pill" id="aCountInfo">0/0 finis</span>
        </div>
      </div>
      <div class="row" style="flex:none;gap:8px">
        <a class="btn ghost" href="{{ route('session.lobby', $roomCode) }}">🏛️ Ke Lobi</a>
        <form method="POST" action="{{ route('session.close', $roomCode) }}" style="margin:0">
          @csrf
          <button class="btn red" id="endBtn" type="submit">Akhiri Balapan</button>
        </form>
      </div>
    </div>
    <div class="card center hidden" id="noPlayers" style="margin-top:16px">
      <h2>Belum ada murid di balapan</h2>
      <p class="muted" style="font-weight:800">Murid bergabung lewat PIN {{ $roomCode }} lalu otomatis masuk ke lintasan.</p>
    </div>
    <div class="card hidden" id="resultBox" style="margin-top:16px">
      <h2 class="center">🏆 Hasil Balapan</h2>
      <div id="aPodium"></div>
      <div id="aStats"></div>
    </div>
    <div class="arena-grid">
      <div id="trackWrap"><div id="track"></div></div>
      <div class="card"><h2>Klasemen</h2><div id="aBoard"></div></div>
    </div>
    @else
    @if($mode === 'demo')
    <!-- DEMO: preview tanpa sesi -->
    <section id="scrIntro" class="card join-card">
      <div class="hero-car" id="heroCar"></div>
      <h2>Coba Balapan Matematika</h2>
      <p class="muted" style="font-weight:800">Mode uji coba: kamu balapan melawan 3 mobil bot dengan soal contoh.</p>
      <form id="demoForm">
        <label for="demoName">Nama pembalap</label>
        <input id="demoName" maxlength="20" autocomplete="off" placeholder="Tulis nama kamu" value="{{ $playerName ?? '' }}">
        <button class="btn green big" style="width:100%;margin-top:14px" type="submit">Mulai Balapan 🚗</button>
      </form>
    </section>
    @endif

    <!-- BALAPAN -->
    <section id="scrRace" class="layout {{ $mode === 'demo' ? 'hidden' : '' }}">
      <div class="card q-card" id="qCard">
        <div class="q-num" id="qNum">Memuat balapan…</div>
        <img class="q-img hidden" id="qImg" alt="Gambar soal">
        <div class="q-text long" id="qText">🚦</div>
        <div class="options hidden" id="options"></div>
        <div class="feedback" id="feedback"></div>
      </div>
      <div class="card center hidden" id="doneCard">
        <h2>🏁 Kamu sudah finis!</h2>
        <p style="font-weight:800;font-size:20px" id="doneInfo"></p>
        <p class="muted" style="font-weight:800" id="doneWait"></p>
      </div>
    </section>

    <!-- HASIL -->
    <section id="scrResult" class="hidden layout">
      <div class="card">
        <h2 class="center">🏆 Hasil Balapan</h2>
        <div id="podium"></div>
        <div class="result-me" id="resultMe"></div>
        <div class="result-grade" id="resultGrade"></div>
        <div id="stats"></div>
        <div id="board"></div>
        <div id="review"></div>
        <p class="muted center" style="font-weight:800" id="resultWait"></p>
        <p class="center" style="margin:10px 0 0">
          @if($mode === 'demo')
          <button class="btn orange" type="button" onclick="location.reload()">Balapan Lagi 🔁</button>
          @else
          <a class="btn ghost" href="{{ url('/') }}">🏠 Kembali ke Beranda</a>
          @endif
        </p>
      </div>
    </section>

    <div id="trackWrap" class="{{ $mode === 'demo' ? 'hidden' : '' }}" style="margin-top:16px">
      <div id="track"></div>
      <div class="track-more" id="trackMore"></div>
    </div>
    @endif
  </div>
  <div class="conn hidden" id="conn">Menyambung ulang…</div>

  @include('game.partials.hud', ['hud' => [
      'name' => $playerName ?? 'Pemain',
      'sub' => $mode === 'host' ? 'Guru · PIN '.$roomCode : ($mode === 'demo' ? 'Pratinjau guru' : 'PIN '.$roomCode),
      'stats' => [
          ['label' => 'Waktu', 'source' => '#watch', 'value' => '00:00.0'],
          ['label' => 'Soal', 'source' => '#qCounter', 'value' => '–', 'number' => true],
          ['label' => 'Poin', 'source' => '#myPoints', 'value' => '0', 'number' => true],
      ],
      'buttons' => [
          ['icon' => 'volume', 'label' => 'Suara', 'target' => '#mute'],
      ],
      'hide' => ['.wrap > .topbar'],
      'css' => 'body.has-qm-hud .wrap{padding-top:calc(var(--qm-hud-h) + 4px) !important}',
  ]])

  <script>
    window.MR_CONFIG = {
      mode: @json($mode),
      roomCode: @json($roomCode),
      participantId: @json($participant->id ?? null),
      csrf: @json(csrf_token()),
      homeUrl: @json(url('/')),
      urls: {
        state: @json(route('game.race_state', $roomCode)),
        submit: @json(route('game.submit_task', $roomCode)),
      },
      questions: @json(array_values($questions ?? [])),
    };
  </script>
  <script src="{{ $assetBase }}js/cars.js?v={{ $assetVersion }}"></script>
  <script src="{{ $assetBase }}js/ui.js?v={{ $assetVersion }}"></script>
  <script src="{{ $assetBase }}js/race.js?v={{ $assetVersion }}"></script>
@include('partials.student-presence')
</body>
</html>
