{{--
    Logo kolaborasi: SMP Islam Parung (lockup) | Universitas Pamulang (emblem).
    Parameter:
      $size    : 'sm' (sidebar), 'md' (header/ruang tunggu), 'lg' (login), 'responsive' (header halaman depan)
      $onDark  : true = latar gelap (footer) -> selalu logo SMP putih
      $center  : true = rata tengah
--}}
@php
    $size = $size ?? 'md';
    $onDark = $onDark ?? false;
    $center = $center ?? false;
    [$smpH, $unpamH, $divH] = match ($size) {
        'sm' => ['h-7 max-w-[150px]', 'h-7 w-7', 'h-6'],
        'lg' => ['h-10', 'h-10 w-10', 'h-8'],
        'responsive' => ['h-7 sm:h-9', 'h-7 w-7 sm:h-9 sm:w-9', 'h-6 sm:h-8'],
        default => ['h-8', 'h-8 w-8', 'h-7'],
    };
@endphp
<span class="flex min-w-0 items-center gap-2.5 {{ $center ? 'justify-center' : '' }}">
    @if($onDark)
        <img src="{{ asset('logosmp-white.png') }}" alt="SMP Islam Parung" class="{{ $smpH }} w-auto min-w-0 object-contain">
    @else
        <img src="{{ asset('logosmp.png') }}" alt="SMP Islam Parung" class="{{ $smpH }} w-auto min-w-0 object-contain dark:hidden">
        <img src="{{ asset('logosmp-white.png') }}" alt="SMP Islam Parung" class="{{ $smpH }} hidden w-auto min-w-0 object-contain dark:block">
    @endif
    <span class="{{ $divH }} w-px shrink-0 {{ $onDark ? 'bg-white/25' : 'bg-line-strong' }}" aria-hidden="true"></span>
    <img src="{{ asset('logo-unpam.png') }}" alt="Universitas Pamulang" class="{{ $unpamH }} shrink-0 object-contain">
</span>
