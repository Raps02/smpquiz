{{--
    Kartu angka ringkasan.
    @include('partials.stat-card', [
        'label' => 'Total sesi', 'value' => 12, 'caption' => 'Sesi',
        'icon' => 'layers', 'tone' => 'slate|green|amber|violet|blue|red',
        'counter' => true,   // opsional: animasi hitung (data-counter)
        'suffix' => '%',     // opsional: satuan kecil setelah angka
        'title' => null,     // opsional: tooltip untuk caption panjang
    ])
--}}
@php $tone = $tone ?? 'slate'; @endphp
<div class="ui-stat">
    <span class="ui-stat-icon tone-{{ $tone }}" aria-hidden="true">
        <i data-lucide="{{ $icon }}" class="h-5 w-5"></i>
    </span>
    <div class="min-w-0">
        <p class="ui-stat-label">{{ $label }}</p>
        <p class="mt-1 flex min-w-0 flex-wrap items-baseline gap-x-1.5">
            <span class="num font-display text-[1.75rem] font-bold leading-none text-ink"@if(($counter ?? true) && is_numeric($value)) data-counter="{{ $value }}"@endif>{{ $value }}</span>@if(!empty($suffix))<span class="num -ml-1 text-sm font-bold text-ink-2">{{ $suffix }}</span>@endif
            @if(!empty($caption))
                <span class="ui-stat-caption tone-{{ $tone }} truncate" @if(!empty($title)) title="{{ $title }}" @endif>{{ $caption }}</span>
            @endif
        </p>
    </div>
</div>
