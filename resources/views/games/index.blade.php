@extends('layouts.dashboard')

@section('title', 'Pilihan Kuis & Game Edukasi')
@section('page_title', 'Pilihan game')
@section('page_subtitle', 'Pilih format, lalu buat sesi untuk kelas Anda')

@php
    // [kategori, mode, format, key, tema, judul, gambar, rute demo, deskripsi]
    $catalog = [
        ['kuis', 'individu', 'kuis', 'kuis', '', 'Kuis Layar Bersama', 'images/games/banner/kuis_individu.jpg', route('game.preview', ['game' => 'kuis', 'mode' => 'individu']), 'Soal tampil di proyektor, siswa menjawab dari HP masing-masing.'],
        ['kuis', 'pvp_kelompok', 'kuis', 'kuis', '', 'Kuis Turnamen Tim', 'images/games/banner/kuis_kelompok.jpg', route('game.preview', ['game' => 'kuis', 'mode' => 'kelompok']), 'Empat regu cerdas cermat bersaing menjawab soal di layar proyektor.'],
        ['game_individu', 'individu', 'game', 'taman_bermain', 'taman_sekolah', 'Taman Bermain Kuis 2D', 'images/games/banner/taman_bermain.jpg', route('game.preview', 'taman-bermain'), 'Siswa menggerakkan avatar ke pos-pos kuis di taman untuk mengumpulkan bintang.'],
        ['game_individu', 'individu', 'game', 'labirin', 'taman', 'Labirin Kuis 2D', 'images/games/banner/labirin.jpg', route('game.preview', 'labirin'), 'Jawab soal untuk membuka gerbang dan peti sampai menemukan pintu keluar.'],
        ['game_individu', 'individu', 'game', 'block_blast', '', 'Block Blast', 'images/games/banner/block_blast.jpg', route('game.preview', 'block_blast'), 'Susun balok di papan 8×8; soal dari guru muncul setiap 20 detik bermain.'],
        ['game_individu', 'individu', 'game', 'rpg_sekolah', '', 'Petualangan Sekolah 2D', 'images/games/banner/rpg_sekolah.jpg', route('game.preview', 'rpg_sekolah'), 'Jelajahi ruangan sekolah dan jawab soal dari NPC di tiap ruangan.'],
        ['game_individu', 'individu', 'game', 'balap_lari', '', 'Balap Lari 2D', 'images/games/banner/balap_lari.jpg', route('game.preview', 'balap_lari'), 'Lari dan lompati rintangan; jawaban benar memberi dorongan kecepatan.'],
        ['game_individu', 'individu', 'game', 'lantai_runtuh', '', 'Lantai Runtuh Royale', 'images/games/banner/lantai_runtuh.jpg', route('game.preview', 'lantai_runtuh'), 'Pindah ke ubin jawaban yang benar sebelum lantai yang salah runtuh.'],
        ['game_individu', 'individu', 'game', 'tower_jump', '', 'Lompat Cerdas Tower', 'images/games/banner/tower_jump.jpg', route('game.preview', 'tower_jump'), 'Panjat menara dengan melompat antar platform dan kumpulkan buku soal.'],
        ['game_individu', 'individu', 'game', 'ular_tangga', '', 'Ular Tangga Kuis', 'images/games/banner/ular_tangga.jpg', route('game.preview', 'ular_tangga'), 'Lempar dadu di papan 100 kotak; soal muncul di tangga dan kotak tugas.'],
        ['game_individu', 'individu', 'game', 'balapan_matematika', '', 'Balapan Matematika', 'images/games/banner/balapan_matematika.jpg', route('game.preview', 'balapan_matematika'), 'Semua murid balapan bersamaan; tiap jawaban memajukan mobil, klasemen tampil di proyektor.'],
        ['game_individu', 'individu', 'game', 'pc_3d_lab', '', 'PC 3D Lab', 'images/games/banner/pc_3d_lab.jpg', route('game.preview', 'pc_3d_lab'), 'Rakit PC 3D komponen demi komponen; soal muncul sesuai komponen yang dipasang, lalu uji identifikasi dengan klik.'],
        ['game_individu', 'individu', 'game', 'tebak_angka', '', 'Tebak Angka 3D', 'images/games/banner/tebak_angka.jpg', route('game.preview', 'tebak_angka'), 'Duel 1 lawan 1 menebak angka rahasia; soal membantu mencoret angka.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'arena', '', 'Arena Zona Kelompok', 'images/games/banner/arena.jpg', route('game.preview', 'arena'), 'Seluruh anggota tim lari ke zona jawaban A, B, C, atau D.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'kelompok_labirin', '', 'Labirin Kelompok', 'images/games/banner/kelompok_labirin.jpg', route('game.preview', 'labirin-kelompok'), 'Gerbang terbuka jika dua tombol diinjak bersama; tiap siswa melihat sebagian pilihan.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'rebut', '', 'Rebut Wilayah', 'images/games/banner/rebut.jpg', route('game.preview', 'rebut'), 'Rebut pos dengan minimal tiga anggota, lalu jawab soal untuk menguasainya.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'kata', '', 'Kepingan Kata', 'images/games/banner/kata.jpg', route('game.preview', 'kata'), 'Jawab soal untuk mendapat huruf, lalu susun kata rahasia bersama tim.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'estafet', '', 'Estafet Kuis', 'images/games/banner/estafet.jpg', route('game.preview', 'estafet'), 'Setiap anggota berlari satu segmen dan menjawab soal di gerbangnya.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'tarik_tambang', '', 'Battle Tarik Tambang', 'images/games/banner/tarik_tambang.jpg', route('game.preview', 'tarik_tambang'), 'Dua kelompok adu cepat menjawab untuk menarik tambang melewati garis.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'balap_perahu', '', 'Balap Perahu Beregu', 'images/games/banner/balap_perahu.jpg', route('game.preview', 'balap_perahu'), 'Setiap kelompok punya perahu naga; tiap jawaban benar anggota memajukan perahunya.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'benteng_kuis', '', 'Benteng Kuis Kelompok', 'images/games/banner/benteng_kuis.jpg', route('game.preview', 'benteng_kuis'), 'Benteng Merah melawan Biru; jawaban benar setiap anggota merusak benteng lawan.'],
        ['game_kelompok', 'pvp_kelompok', 'game', 'baseball_3d', '', 'Baseball Kuis 3D', 'images/games/banner/baseball_3d.jpg', route('game.preview', 'baseball_3d'), 'Dua kelompok bertanding bisbol 3D; pemukul dan pitcher adu cepat menjawab, lalu ayun tepat waktu untuk home run.'],
    ];
    $badgeText = ['kuis' => 'Format Kuis', 'game_individu' => 'Individu', 'game_kelompok' => 'Kelompok'];
    $filters = ['all' => ['Semua', 'Semua'], 'kuis' => ['Kuis', 'Kuis'], 'game_individu' => ['Individu', 'Game individu'], 'game_kelompok' => ['Kelompok', 'Game kelompok']];
    $activeFilter = array_key_exists((string) request('category'), $filters) ? request('category') : 'all';
@endphp

@section('content')
<div class="space-y-6">

    <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between md:border-b md:border-line">
        <div class="flex flex-wrap gap-x-1 border-b border-line md:border-0" id="filterButtonGroup" role="tablist" aria-label="Jenis format">
            @foreach($filters as $fKey => $fLabel)
                <button type="button" role="tab" data-filter="{{ $fKey }}" aria-selected="{{ $activeFilter === $fKey ? 'true' : 'false' }}" aria-label="{{ $fLabel[1] }}"
                        class="tab-format-filter -mb-px min-h-[44px] shrink-0 border-b-2 px-3 text-sm font-semibold {{ $activeFilter === $fKey ? 'border-school text-ink' : 'border-transparent text-ink-3 hover:text-ink' }}"><span class="sm:hidden">{{ $fLabel[0] }}</span><span class="hidden sm:inline">{{ $fLabel[1] }}</span></button>
            @endforeach
        </div>
        <form action="{{ route('games.index') }}" method="GET" class="md:w-72 md:pb-3" id="searchFormatForm" role="search" onsubmit="event.preventDefault()">
            <label for="searchFormatInput" class="sr-only">Cari kuis atau game</label>
            <input type="search" name="search" id="searchFormatInput" value="{{ request('search') }}" placeholder="Cari kuis atau game" class="ui-input">
        </form>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3" id="formatGrid">
        @foreach($catalog as [$cat, $mode, $format, $key, $theme, $title, $img, $demo, $desc])
            <article class="format-card ui-card ui-lift flex flex-col overflow-hidden" data-category="{{ $cat }}" data-mode="{{ $mode }}" data-format="{{ $format }}" data-key="{{ $key }}" data-title="{{ $title }}">
                <div class="aspect-video border-b border-line bg-sheet-muted">
                    <img src="{{ asset($img) }}" alt="Tampilan {{ $title }}" class="h-full w-full object-cover" loading="lazy">
                </div>
                <div class="flex flex-1 flex-col p-4 sm:p-5">
                    <span class="ui-badge {{ $cat === 'game_kelompok' ? 'ui-badge-marker' : ($cat === 'kuis' ? '' : 'ui-badge-green') }} self-start">{{ $badgeText[$cat] }}{{ $cat === 'kuis' ? ($mode === 'individu' ? ' · Individu' : ' · Kelompok') : '' }}</span>
                    <h3 class="mt-2.5 text-base font-bold text-ink">{{ $title }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-ink-2">{{ $desc }}</p>
                    <div class="mt-auto flex items-center justify-between gap-3 pt-4">
                        <a href="{{ $demo }}" class="text-sm font-semibold text-ink-2 underline decoration-line-strong underline-offset-4 hover:text-ink">Coba demo</a>
                        <button type="button" class="btnLaunchSession ui-btn ui-btn-primary ui-btn-sm" data-title="{{ $title }}" data-format="{{ $format }}" data-key="{{ $key }}" data-mode="{{ $mode }}" @if($theme) data-theme="{{ $theme }}" @endif>Buat sesi</button>
                    </div>
                </div>
            </article>
        @endforeach

        <div id="noGameMatchCard" class="ui-card col-span-full hidden px-6 py-12 text-center">
            <p class="text-sm font-semibold text-ink">Tidak ada format yang cocok</p>
            <p class="mt-1 text-sm text-ink-3">Coba kata lain, misalnya "labirin" atau "estafet".</p>
            <button type="button" id="btnResetGameFilter" class="ui-btn ui-btn-secondary ui-btn-sm mt-4">Tampilkan semua</button>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const filterButtons = document.querySelectorAll('.tab-format-filter');
        const formatCards = document.querySelectorAll('.format-card');
        const searchInput = document.getElementById('searchFormatInput');
        const noGameMatchCard = document.getElementById('noGameMatchCard');
        let currentFilter = @json($activeFilter);

        const ACTIVE = ['border-school', 'text-ink'];
        const IDLE = ['border-transparent', 'text-ink-3'];

        function filterItems() {
            const query = (searchInput?.value || '').toLowerCase().trim();
            let visible = 0;
            formatCards.forEach(card => {
                const text = (card.querySelector('h3').textContent + ' ' + card.querySelector('p').textContent).toLowerCase();
                const ok = (currentFilter === 'all' || card.dataset.category === currentFilter) && (!query || text.includes(query));
                card.style.display = ok ? '' : 'none';
                if (ok) visible++;
            });
            noGameMatchCard?.classList.toggle('hidden', visible > 0);
        }

        function setFilter(btn) {
            filterButtons.forEach(b => {
                const on = b === btn;
                b.setAttribute('aria-selected', on ? 'true' : 'false');
                b.classList.remove(...(on ? IDLE : ACTIVE));
                b.classList.add(...(on ? ACTIVE : IDLE));
            });
            currentFilter = btn.dataset.filter;
            filterItems();
        }

        filterButtons.forEach(btn => btn.addEventListener('click', () => setFilter(btn)));
        searchInput?.addEventListener('input', filterItems);
        document.getElementById('btnResetGameFilter')?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            setFilter(document.querySelector('.tab-format-filter[data-filter="all"]'));
        });
        filterItems();

        // Buat sesi dari kartu: isi modal sesuai format yang dipilih
        document.querySelectorAll('.btnLaunchSession').forEach(btn => {
            btn.addEventListener('click', () => {
                const { format = 'kuis', key = '', mode = 'individu', theme = '' } = btn.dataset;
                const modalSesi = document.getElementById('modalSesi');
                const modalCard = document.getElementById('modalSesiCard');
                if (!modalSesi) return;

                const radioKuis = document.getElementById('radioTypeKuis');
                const radioGame = document.getElementById('radioTypeGame');
                (format === 'game' ? radioGame : radioKuis)?.click();

                const radioIndividu = document.getElementById('radioModeIndividu');
                const radioKelompok = document.getElementById('radioModeKelompok');
                (mode === 'pvp_kelompok' ? radioKelompok : radioIndividu)?.click();

                const selectGame = document.getElementById('select_game_key');
                if (selectGame && format === 'game' && key) {
                    selectGame.value = key;
                    selectGame.dispatchEvent(new Event('change'));
                }
                const selectTheme = document.getElementById('select_game_theme');
                if (selectTheme && theme) {
                    selectTheme.value = theme;
                    selectTheme.dispatchEvent(new Event('change'));
                }

                // Buka lewat pengendali modal yang sama dengan tombol "Buat sesi baru" di sidebar.
                if (typeof window.openModalSesi === 'function') {
                    window.openModalSesi();
                    return;
                }
                modalSesi.classList.remove('hidden');
                requestAnimationFrame(() => {
                    modalSesi.classList.remove('opacity-0');
                    modalSesi.classList.add('opacity-100');
                    modalCard?.classList.remove('scale-95');
                    modalCard?.classList.add('scale-100');
                });
            });
        });
    });
</script>
@endpush
