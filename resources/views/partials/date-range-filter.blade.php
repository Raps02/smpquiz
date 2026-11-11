{{--
    Filter tanggal sesi: satu tanggal atau rentang tanggal.
    Dipakai di dalam <form method="GET"> halaman Riwayat sesi & Laporan nilai.
    Parameter: $route (nama route halaman), $idPrefix (awalan id agar unik).
--}}
@php
    $dfFrom = request('date_from');
    $dfTo = request('date_to');
    $dfToday = now()->toDateString();
    $dfKeep = request()->except(['date_from', 'date_to', 'page', 'session_id']);
    $dfHasDate = filled($dfFrom) || filled($dfTo);
@endphp
<fieldset class="sm:col-span-full">
    <legend class="mb-1.5 text-[13px] font-semibold text-ink-2">Tanggal sesi</legend>
    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2 sm:flex">
        <label for="{{ $idPrefix }}DateFrom" class="sr-only">Dari tanggal</label>
        <input type="date" id="{{ $idPrefix }}DateFrom" name="date_from" value="{{ $dfFrom }}" max="{{ $dfToday }}" class="ui-input min-w-0 sm:max-w-[220px]" aria-describedby="{{ $idPrefix }}DateHint">
        <span class="shrink-0 text-sm text-ink-3" aria-hidden="true">s/d</span>
        <label for="{{ $idPrefix }}DateTo" class="sr-only">Sampai tanggal</label>
        <input type="date" id="{{ $idPrefix }}DateTo" name="date_to" value="{{ $dfTo }}" max="{{ $dfToday }}" class="ui-input min-w-0 sm:max-w-[220px]" aria-describedby="{{ $idPrefix }}DateHint">
        <div class="col-span-3 flex gap-2">
            <button type="submit" class="ui-btn ui-btn-secondary flex-1 sm:flex-none">Terapkan</button>
            @if($dfHasDate)
                <a href="{{ route($route, $dfKeep) }}" class="ui-btn ui-btn-ghost text-danger">Hapus tanggal</a>
            @endif
        </div>
    </div>
    <p id="{{ $idPrefix }}DateHint" class="ui-hint">Isi salah satu kolom untuk satu tanggal, atau keduanya untuk rentang tanggal.</p>
</fieldset>
