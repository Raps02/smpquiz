{{--
    HUD bersama semua game: [Keluar][Pemain]   [statistik]   [ikon…][⋯]
    Parameter $hud (semua opsional):
      'name'       => nama pemain (default $playerName)
      'sub'        => teks kecil di bawah nama (mis. "Kelompok Merah" / "PIN 123456")
      'subSource'  => selektor elemen game yang teksnya dipakai sebagai 'sub'
      'stats'      => [['label' => 'Poin', 'source' => '#hudScore', 'value' => '0'], ...]  (teks disalin dari elemen game)
      'buttons'    => [['icon' => 'volume', 'label' => 'Suara', 'target' => '#btnSound'], ...]  (klik diteruskan ke tombol asli)
      'hide'       => [selektor HUD lama milik game yang digantikan]
      'more'       => [selektor elemen tambahan yang dilipat ke "Lainnya" di HP]
      'moreAlways' => [selektor yang selalu di "Lainnya"]
      'belowHud'   => [selektor elemen game yang ditaruh tepat di bawah HUD]
      'css'        => CSS tambahan khusus game (mis. menggeser elemen game agar tidak tertutup HUD)
      stat: 'number' => true (ambil angka saja), 'strip' => 'regex' (buang awalan teks)
--}}
@php
    $hud = $hud ?? [];
    $hudRoomCode = (string) ($room->code ?? $room->room_code ?? $roomCode ?? '');
    $hudName = trim((string) ($hud['name'] ?? $playerName ?? 'Pemain'));
    $hudIsHost = !empty($isHost);
    $hudSub = $hud['sub'] ?? ($hudIsHost ? ($hudRoomCode === 'DEMO99' || $hudRoomCode === '' ? 'Pratinjau guru' : 'Guru · PIN '.$hudRoomCode) : ($hudRoomCode && $hudRoomCode !== 'DEMO99' ? 'PIN '.$hudRoomCode : ''));
    $hudInitial = mb_strtoupper(mb_substr($hudName !== '' ? $hudName : 'P', 0, 1));
    $hudConfig = [
        'stats' => array_values($hud['stats'] ?? []),
        'buttons' => array_values($hud['buttons'] ?? []),
        'hide' => array_values($hud['hide'] ?? []),
        'more' => array_values($hud['more'] ?? []),
        'moreAlways' => array_values($hud['moreAlways'] ?? []),
        'subSource' => $hud['subSource'] ?? null,
        'belowHud' => array_values($hud['belowHud'] ?? []),
    ];
@endphp
<link rel="stylesheet" href="{{ asset('css/game-hud.css') }}?v={{ @filemtime(public_path('css/game-hud.css')) }}">
{{-- Popup soal tetap muat & terbaca di monitor resolusi kecil / browser yang di-zoom --}}
<link rel="stylesheet" href="{{ asset('css/game-quiz-fit.css') }}?v={{ @filemtime(public_path('css/game-quiz-fit.css')) }}">
@if(!empty($hud['css']))
    {{-- Penyesuaian tata letak khusus game ini (ditulis pengembang, bukan input pengguna) --}}
    <style>{!! $hud['css'] !!}</style>
@endif

{{-- Modal konfirmasi keluar & tujuan keluar (murid → beranda, guru → monitor) dipakai ulang dari partial ini --}}
@include('game.partials.game-back-button')

<div class="qm-hud" id="qmHud" role="toolbar" aria-label="Kontrol permainan">
    <div class="qm-hud__group qm-hud__group--left">
        <button type="button" class="qm-hud__btn qm-hud__exit" id="qmHudExit" aria-label="Keluar dari permainan" title="Keluar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 17l-5-5 5-5"/><path d="M5 12h12"/><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/></svg>
            <span>Keluar</span>
        </button>
        <div class="qm-hud__chip">
            <span class="qm-hud__avatar" aria-hidden="true">{{ $hudInitial }}</span>
            <span class="qm-hud__who">
                <span class="qm-hud__name">{{ $hudName }}</span>
                <span class="qm-hud__sub" id="qmHudSub">{{ $hudSub }}</span>
            </span>
        </div>
    </div>

    <div class="qm-hud__stats" id="qmHudStats" aria-live="polite"></div>

    <div class="qm-hud__group qm-hud__group--right" id="qmHudRight">
        <button type="button" class="qm-hud__btn qm-hud__btn--icon qm-hud__more" id="qmHudMore" aria-label="Lainnya" title="Lainnya">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/></svg>
        </button>
    </div>
</div>

<div class="qm-hud-sheet" id="qmHudSheet" role="dialog" aria-modal="true" aria-labelledby="qmHudSheetTitle">
    <div class="qm-hud-sheet__panel">
        <div class="qm-hud-sheet__head">
            <h2 id="qmHudSheetTitle">Lainnya</h2>
            <button type="button" class="qm-hud__btn qm-hud__btn--icon" id="qmHudSheetClose" aria-label="Tutup">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </div>
        <div class="qm-hud-sheet__actions" id="qmHudSheetActions"></div>
        <div class="qm-hud-sheet__slot" id="qmHudSheetSlot"></div>
    </div>
</div>

<script type="application/json" id="qmHudConfig">@json($hudConfig)</script>
<script src="{{ asset('js/game-hud.js') }}?v={{ @filemtime(public_path('js/game-hud.js')) }}"></script>
