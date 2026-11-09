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
    <title>Host Sub-Arena · {{ $gameName }} · PIN {{ $roomCode }}</title>
    @include('partials.prevent-back-cache')
    @include('partials.design-system')
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')
    <style>
        html, body { height: 100%; }
        /* Semua arena tetap dirender (bukan display:none) agar engine game tiap arena terus berjalan
           di browser guru; hanya tab aktif yang terlihat dan bisa diklik. */
        .arena-frame { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; opacity: 0; pointer-events: none; }
        .arena-frame.active { opacity: 1; pointer-events: auto; }
        .arena-tab { min-height: 36px; padding: 0 .75rem; border-radius: 8px; font-size: .8125rem; font-weight: 600; color: rgb(var(--c-ink-3)); white-space: nowrap; }
        .arena-tab:hover { color: rgb(var(--c-ink)); }
        .arena-tab[aria-selected="true"] { background: rgb(var(--c-sheet)); color: rgb(var(--c-ink)); box-shadow: 0 1px 2px rgb(var(--c-shadow) / .15); }
    </style>
</head>
<body class="flex flex-col bg-paper font-sans text-ink antialiased">
    <header class="shrink-0 border-b border-line bg-paper px-3 py-2 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="min-w-0">
                <p class="text-[13px] text-ink-3">Host · {{ $arenaCount }} arena · PIN <span class="num font-semibold text-ink-2">{{ $roomCode }}</span></p>
                <h1 class="truncate text-base font-bold text-ink">{{ $gameName }}: {{ $roomTitle }}</h1>
            </div>
            <nav id="arenaTabs" class="flex flex-wrap gap-1 rounded-xl bg-sheet-muted p-1" role="tablist" aria-label="Pilih arena">
                @for ($a = 1; $a <= $arenaCount; $a++)
                    <button type="button" role="tab" data-arena-tab="{{ $a }}" aria-selected="{{ $a === 1 ? 'true' : 'false' }}" class="arena-tab">
                        Arena {{ $a }} <span class="num font-normal text-ink-3" data-arena-count="{{ $a }}"></span>
                    </button>
                @endfor
            </nav>
            <div class="flex items-center gap-2">
                <a href="{{ route('session.lobby', ['room_code' => $roomCode]) }}" class="ui-btn ui-btn-secondary ui-btn-sm">Ke lobi</a>
                <form action="{{ route('session.close', ['room_code' => $roomCode]) }}" method="POST" onsubmit="return confirm('Akhiri sesi untuk semua murid di semua arena?');">
                    @csrf
                    <button type="submit" class="ui-btn ui-btn-danger ui-btn-sm">Akhiri sesi</button>
                </form>
            </div>
        </div>
    </header>

    <main class="relative min-h-0 flex-1">
        @for ($a = 1; $a <= $arenaCount; $a++)
            <iframe
                class="arena-frame {{ $a === 1 ? 'active' : '' }}"
                data-arena-frame="{{ $a }}"
                title="Arena {{ $a }}"
                src="{{ route('game.play', ['room_code' => $roomCode, 'arena' => $a, 'embed' => 1]) }}"
                allow="fullscreen; autoplay"></iframe>
        @endfor
    </main>

    <script>
        (function () {
            const tabs = document.querySelectorAll('[data-arena-tab]');
            const frames = document.querySelectorAll('[data-arena-frame]');
            function show(a) {
                frames.forEach(f => f.classList.toggle('active', f.getAttribute('data-arena-frame') === String(a)));
                tabs.forEach(t => t.setAttribute('aria-selected', t.getAttribute('data-arena-tab') === String(a) ? 'true' : 'false'));
            }
            tabs.forEach(t => t.addEventListener('click', () => show(t.getAttribute('data-arena-tab'))));

            // Jumlah murid per arena (data lobi host)
            const url = "{{ route('session.participants', ['room_code' => $roomCode]) }}";
            async function refreshCounts() {
                try {
                    const res = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    const arenas = data.arenas || {};
                    Object.keys(arenas).forEach(a => {
                        const el = document.querySelector(`[data-arena-count="${a}"]`);
                        if (el) el.textContent = `(${arenas[a].count ?? 0})`;
                    });
                } catch (e) { /* coba lagi */ }
            }
            refreshCounts();
            setInterval(refreshCounts, 5000);
        })();
    </script>
</body>
</html>
