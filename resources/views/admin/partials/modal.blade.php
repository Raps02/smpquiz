{{--
    Kerangka modal admin: bottom sheet di HP, tengah di layar besar.
    @include('admin.partials.modal', ['id' => 'modalX', 'title' => 'Judul', 'closeClass' => 'btnTutupX', 'size' => 'max-w-lg', 'slot' => ...])
    Dipakai lewat @component agar isi bisa ditulis bebas.
--}}
<div id="{{ $id }}" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}Title">
    <div class="modalBackdrop absolute inset-0 bg-black/50"></div>
    <div id="{{ $id }}Card" class="relative z-10 flex max-h-[92vh] w-full {{ $size ?? 'max-w-lg' }} scale-95 flex-col overflow-hidden rounded-t-2xl border border-line bg-sheet shadow-2xl transition-transform duration-200 sm:rounded-2xl">
        <div class="flex items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <h3 id="{{ $id }}Title" class="text-lg font-bold text-ink">{{ $title }}</h3>
            <button type="button" class="{{ $closeClass }} ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup"><i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i></button>
        </div>
        <div class="min-h-0 flex-1 overflow-y-auto px-5 py-5 sm:px-6">
            {{ $slot }}
        </div>
    </div>
</div>
