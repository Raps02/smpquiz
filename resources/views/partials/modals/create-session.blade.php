@php
    $modalUser = Auth::user();
    $activeTeacherSession = null;
    if ($modalUser && $modalUser->role !== 'admin') {
        $activeTeacherSession = \App\Models\GameSession::where('user_id', $modalUser->id)
            ->whereIn('status', ['waiting', 'playing'])
            ->latest()
            ->first();
    }

    // Daftar game (data tampilan saja; kunci game_key sama dengan yang dipakai server)
    $individuGames = [
        ['key' => 'taman_bermain', 'name' => 'Taman Bermain', 'desc' => 'Jelajahi taman dan jawab soal di tiap pos.', 'img' => 'images/games/banner/taman_bermain.jpg'],
        ['key' => 'labirin', 'name' => 'Labirin Kuis', 'desc' => 'Buka gerbang labirin dengan menjawab soal.', 'img' => 'images/games/banner/labirin.jpg'],
        ['key' => 'block_blast', 'name' => 'Block Blast', 'desc' => 'Susun balok, jawab soal untuk bertahan.', 'img' => 'images/games/banner/block_blast.jpg'],
        ['key' => 'rpg_sekolah', 'name' => 'Petualangan Sekolah', 'desc' => 'Jelajahi peta sekolah dan pos kuis.', 'img' => 'images/games/banner/rpg_sekolah.jpg'],
        ['key' => 'balap_lari', 'name' => 'Balap Lari', 'desc' => 'Berlari, lompati rintangan, jawab di tiap pos.', 'img' => 'images/games/banner/balap_lari.jpg'],
        ['key' => 'ular_tangga', 'name' => 'Ular Tangga', 'desc' => 'Naik tangga dengan menjawab soal.', 'img' => 'images/games/banner/ular_tangga.jpg'],
        ['key' => 'balapan_matematika', 'name' => 'Balapan Matematika', 'desc' => 'Balapan mobil, tiap jawaban memajukan mobil.', 'img' => 'images/games/banner/balapan_matematika.jpg'],
        ['key' => 'lantai_runtuh', 'name' => 'Lantai Runtuh', 'desc' => 'Berdiri di zona jawaban benar sebelum runtuh.', 'img' => 'images/games/banner/lantai_runtuh.jpg'],
        ['key' => 'tower_jump', 'name' => 'Lompat Menara', 'desc' => 'Lompat ke atas, buka peti soal.', 'img' => 'images/games/banner/tower_jump.jpg'],
        ['key' => 'pc_3d_lab', 'name' => 'PC 3D Lab', 'desc' => 'Rakit PC 3D, soal sesuai komponen.', 'img' => 'images/games/banner/pc_3d_lab.jpg'],
        ['key' => 'tebak_angka', 'name' => 'Tebak Angka', 'desc' => 'Duel 1 lawan 1 menebak angka.', 'img' => 'images/games/banner/tebak_angka.jpg'],
    ];
    $kelompokGames = [
        ['key' => 'arena', 'name' => 'Arena Zona', 'desc' => 'Regu berlari ke zona jawaban A–D.', 'img' => 'images/games/banner/arena.jpg'],
        ['key' => 'kelompok_labirin', 'name' => 'Labirin Beregu', 'desc' => 'Regu membuka labirin bersama.', 'img' => 'images/games/banner/kelompok_labirin.jpg'],
        ['key' => 'rebut', 'name' => 'Rebut Pos', 'desc' => 'Kuasai pos soal untuk regumu.', 'img' => 'images/games/banner/rebut.jpg'],
        ['key' => 'kata', 'name' => 'Kepingan Kata', 'desc' => 'Kumpulkan huruf, susun jawaban.', 'img' => 'images/games/banner/kata.jpg'],
        ['key' => 'estafet', 'name' => 'Estafet', 'desc' => 'Anggota regu menjawab bergantian.', 'img' => 'images/games/banner/estafet.jpg'],
        ['key' => 'tarik_tambang', 'name' => 'Tarik Tambang', 'desc' => 'Jawaban benar menarik tali regumu.', 'img' => 'images/games/banner/tarik_tambang.jpg'],
        ['key' => 'balap_perahu', 'name' => 'Balap Perahu', 'desc' => 'Jawaban benar mendayung perahu regu.', 'img' => 'images/games/banner/balap_perahu.jpg'],
        ['key' => 'benteng_kuis', 'name' => 'Benteng Kuis', 'desc' => 'Rebut benteng lawan dengan menjawab.', 'img' => 'images/games/banner/benteng_kuis.jpg'],
        ['key' => 'baseball_3d', 'name' => 'Baseball 3D', 'desc' => 'Adu jawab pemukul vs pitcher, lalu ayun.', 'img' => 'images/games/banner/baseball_3d.jpg'],
    ];
    $tamanThemes = [
        ['key' => 'taman_sekolah', 'name' => 'Sekolah', 'img' => 'images/games/banner/taman_bermain.jpg'],
        ['key' => 'taman_pantai', 'name' => 'Pantai', 'img' => 'asset-taman-kuis/tema_pantai/preview_contoh_scene.png'],
    ];
    $labirinThemes = [
        ['key' => 'taman', 'name' => 'Taman', 'img' => 'images/games/banner/labirin.jpg'],
        ['key' => 'kastil', 'name' => 'Kastil', 'img' => 'asset-labirin-kuis/tema/preview_kastil.png'],
        ['key' => 'es', 'name' => 'Es', 'img' => 'asset-labirin-kuis/tema/preview_es.png'],
        ['key' => 'gua', 'name' => 'Gua', 'img' => 'asset-labirin-kuis/tema/preview_gua.png'],
    ];

    $availableClassrooms = \App\Models\Classroom::where('is_active', true)->orderBy('level')->orderBy('name')->get();
    $classroomsByLevel = $availableClassrooms->groupBy('level');

    // Hanya paket soal milik guru yang login (admin: semua) — mencegah memakai/membocorkan soal guru lain
    $availableQuizzes = \App\Models\Quiz::withCount('questions')
        ->when((auth()->user()->role ?? '') !== 'admin', fn ($q) => $q->where('user_id', auth()->id()))
        ->orderBy('title')
        ->get();
@endphp

<style>
    .qm-choice { border: 1px solid rgb(var(--c-line-strong)); background: rgb(var(--c-sheet)); border-radius: var(--radius-md); transition: border-color 140ms var(--ease-out), background-color 140ms var(--ease-out); }
    .qm-choice:hover { border-color: rgb(var(--c-ink-3)); }
    .peer:checked + .qm-choice, .qm-choice[aria-pressed="true"] { border-color: rgb(var(--c-green)); background: rgb(var(--c-green-tint)); box-shadow: inset 0 0 0 1px rgb(var(--c-green)); }
    .peer:focus-visible + .qm-choice { outline: 2px solid rgb(var(--c-green)); outline-offset: 2px; }
    .qm-segment { display: inline-flex; padding: 3px; gap: 2px; border-radius: var(--radius-md); background: rgb(var(--c-sheet-muted)); }
    .qm-segment > button { min-height: 36px; padding: 0 .875rem; border-radius: 7px; font-size: .8125rem; font-weight: 600; color: rgb(var(--c-ink-2)); }
    .qm-segment > button[aria-selected="true"] { background: rgb(var(--c-sheet)); color: rgb(var(--c-ink)); box-shadow: 0 1px 2px rgb(var(--c-shadow) / .12); }
</style>

<!-- Modal Buat Sesi (Kuis atau Game) -->
<div id="modalSesi" class="fixed inset-0 z-50 hidden items-end justify-center opacity-0 transition-opacity duration-200 sm:items-center sm:p-6 [&:not(.hidden)]:flex" role="dialog" aria-modal="true" aria-labelledby="modalSesiTitle">
    <div class="modalBackdrop fixed inset-0 bg-black/50"></div>

    <div id="modalSesiCard" class="relative z-10 flex max-h-[92vh] w-full max-w-2xl scale-95 flex-col overflow-hidden rounded-t-2xl border border-line bg-sheet shadow-2xl transition-transform duration-200 sm:rounded-2xl">

        <div class="flex shrink-0 items-center justify-between gap-3 border-b border-line px-5 py-4 sm:px-6">
            <div>
                <h2 id="modalSesiTitle" class="text-lg font-bold text-ink">Buat sesi baru</h2>
                <p class="text-[13px] text-ink-3">Siswa bergabung dengan PIN atau kode QR, tanpa akun.</p>
            </div>
            <button type="button" class="btnTutupModal btnTutupModalSesi ui-btn ui-btn-ghost ui-btn-icon" aria-label="Tutup">
                <i data-lucide="x" class="h-5 w-5" aria-hidden="true"></i>
            </button>
        </div>

        @if($activeTeacherSession)
            <div class="mx-5 mt-5 rounded-lg border border-marker/60 bg-marker-tint p-4 sm:mx-6">
                <p class="text-sm font-semibold text-ink">Anda masih punya sesi yang berjalan</p>
                <p class="mt-1 text-[13px] leading-relaxed text-ink-2">
                    Satu guru hanya bisa menjalankan satu sesi. Sesi aktif: <strong>{{ $activeTeacherSession->quiz_title }}</strong>, PIN <span class="num font-semibold">{{ $activeTeacherSession->room_code }}</span>.
                </p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <a href="{{ route('session.lobby', $activeTeacherSession->room_code) }}" class="ui-btn ui-btn-primary ui-btn-sm">Buka lobi sesi ini</a>
                    <form action="{{ route('session.close', $activeTeacherSession->room_code) }}" method="POST">
                        @csrf
                        <button type="submit" onclick="return confirm('Tutup sesi yang sedang berjalan?')" class="ui-btn ui-btn-danger ui-btn-sm">Tutup sesi itu</button>
                    </form>
                </div>
            </div>
        @endif

        <form action="{{ route('session.store') }}" method="POST" id="formCreateSession" class="flex min-h-0 flex-1 flex-col overflow-hidden {{ $activeTeacherSession ? 'pointer-events-none opacity-50' : '' }}">
            @csrf
            <input type="hidden" name="sub_rooms_count" value="1">

            <div class="min-h-0 flex-1 space-y-6 overflow-y-auto px-5 py-5 sm:px-6">

                <!-- Format -->
                <fieldset>
                    <legend class="ui-label">Format</legend>
                    <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="session_type" value="kuis" id="radioTypeKuis" class="peer sr-only" checked>
                            <span class="qm-choice block p-3.5">
                                <span class="block text-sm font-semibold text-ink">Kuis di proyektor</span>
                                <span class="mt-0.5 block text-[13px] text-ink-2">Soal tampil di layar kelas, siswa menjawab A–D di HP.</span>
                            </span>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="session_type" value="game" id="radioTypeGame" class="peer sr-only">
                            <span class="qm-choice block p-3.5">
                                <span class="block text-sm font-semibold text-ink">Game</span>
                                <span class="mt-0.5 block text-[13px] text-ink-2">Siswa menggerakkan karakter dan menjawab soal di dalam game.</span>
                            </span>
                        </label>
                    </div>
                </fieldset>

                <!-- Pilihan game (hanya untuk format Game) -->
                <div id="gameDetailsSection" class="hidden space-y-4">
                    <input type="hidden" id="select_game_key" name="game_key" value="taman_bermain">
                    <input type="hidden" id="select_game_theme" name="game_theme" value="taman_sekolah">

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="ui-label mb-0">Game <span id="badgeActiveCategory" class="ml-1 font-medium text-ink-3">Individu</span></p>
                        <div class="qm-segment" role="tablist" aria-label="Jenis game">
                            <button type="button" id="tabBtnIndividu" role="tab" aria-selected="true">Individu</button>
                            <button type="button" id="tabBtnKelompok" role="tab" aria-selected="false">Kelompok</button>
                        </div>
                    </div>

                    @foreach(['individu' => $individuGames, 'kelompok' => $kelompokGames] as $group => $games)
                        <div id="{{ $group === 'individu' ? 'containerGameIndividu' : 'containerGameKelompok' }}" class="{{ $group === 'kelompok' ? 'hidden' : '' }} grid max-h-[340px] grid-cols-2 gap-2.5 overflow-y-auto p-0.5 sm:grid-cols-3" role="tabpanel">
                            @foreach($games as $g)
                                <button type="button" class="game-card-item qm-choice flex flex-col overflow-hidden p-1.5 text-left" data-game-key="{{ $g['key'] }}" data-mode="{{ $group === 'kelompok' ? 'pvp_kelompok' : 'individu' }}" aria-pressed="false">
                                    <span class="block aspect-[16/10] w-full overflow-hidden rounded-md bg-sheet-muted">
                                        <img src="{{ asset($g['img']) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                    </span>
                                    <span class="block px-1 pb-0.5 pt-1.5 text-[13px] font-semibold leading-tight text-ink">{{ $g['name'] }}</span>
                                    <span class="line-clamp-2 block px-1 pb-1 text-xs leading-snug text-ink-3">{{ $g['desc'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endforeach

                    <div id="gameThemeCardSection" class="space-y-2">
                        <p class="ui-label mb-0">Tema peta</p>
                        @foreach(['themeCardsTamanBermain' => $tamanThemes, 'themeCardsLabirin' => $labirinThemes] as $wrapId => $themes)
                            <div id="{{ $wrapId }}" class="{{ $wrapId === 'themeCardsLabirin' ? 'hidden' : '' }} grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                                @foreach($themes as $t)
                                    <button type="button" class="theme-card-item qm-choice flex flex-col overflow-hidden p-1.5 text-left" data-theme-key="{{ $t['key'] }}" aria-pressed="false">
                                        <span class="block aspect-[16/10] w-full overflow-hidden rounded-md bg-sheet-muted">
                                            <img src="{{ asset($t['img']) }}" alt="" loading="lazy" class="h-full w-full object-cover">
                                        </span>
                                        <span class="block px-1 py-1.5 text-[13px] font-semibold text-ink">{{ $t['name'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- Kelas -->
                <div>
                    <div class="flex items-center justify-between">
                        <label for="modal_class_name" class="ui-label">Kelas</label>
                        @if((Auth::user()->role ?? '') === 'admin')
                            <a href="{{ route('admin.classrooms.index') }}" target="_blank" class="mb-1.5 text-[13px] font-semibold text-school hover:underline">Kelola kelas</a>
                        @endif
                    </div>
                    <select id="modal_class_name" name="class_name" class="ui-select" required>
                        <option value="" disabled selected>Pilih kelas</option>
                        @forelse($availableClassrooms as $c)
                            <option value="{{ $c->name }}">Kelas {{ $c->name }}</option>
                        @empty
                            <option value="7">Kelas 7</option>
                            <option value="8">Kelas 8</option>
                            <option value="9">Kelas 9</option>
                        @endforelse
                        <option value="custom">Kelas lain (ketik sendiri)</option>
                    </select>
                    <div id="wrapperCustomClassName" class="mt-2 hidden">
                        <label for="inputCustomClassName" class="sr-only">Nama kelas</label>
                        <input type="text" id="inputCustomClassName" placeholder="Contoh: 7 Tahfidz" class="ui-input">
                    </div>
                </div>

                <!-- Paket soal -->
                <div>
                    <div class="flex items-center justify-between">
                        <label for="modal_quiz_title" class="ui-label">Paket soal</label>
                        <a href="{{ route('quiz.create') }}" class="mb-1.5 text-[13px] font-semibold text-school hover:underline">Buat paket baru</a>
                    </div>
                    <select id="modal_quiz_title" name="quiz_title" class="ui-select" required onchange="const opt = this.options[this.selectedIndex]; document.getElementById('modal_hidden_quiz_id').value = opt ? (opt.getAttribute('data-quiz-id') || '') : '';">
                        <option value="" disabled selected>Pilih paket soal</option>
                        @foreach($availableQuizzes as $qItem)
                            <option value="{{ $qItem->title }}" data-quiz-id="{{ $qItem->id }}">{{ $qItem->title }} ({{ $qItem->questions_count }} soal)</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="quiz_id" id="modal_hidden_quiz_id" value="">
                    @if($availableQuizzes->isEmpty())
                        <p class="ui-hint">Anda belum punya paket soal. <a href="{{ route('quiz.create') }}" class="font-semibold text-school hover:underline">Buat paket soal</a> dulu sebelum membuat sesi.</p>
                    @endif
                </div>

                <!-- Cara bermain -->
                <fieldset>
                    <legend class="ui-label">Cara bermain</legend>
                    <div class="grid grid-cols-2 gap-2.5">
                        <label class="relative cursor-pointer">
                            <input type="radio" name="mode" value="individu" id="radioModeIndividu" class="peer sr-only" checked>
                            <span class="qm-choice block p-3">
                                <span class="block text-sm font-semibold text-ink">Individu</span>
                                <span class="block text-[13px] text-ink-2">Peringkat per siswa</span>
                            </span>
                        </label>
                        <label class="relative cursor-pointer">
                            <input type="radio" name="mode" value="pvp_kelompok" id="radioModeKelompok" class="peer sr-only">
                            <span class="qm-choice block p-3">
                                <span class="block text-sm font-semibold text-ink">Kelompok</span>
                                <span class="block text-[13px] text-ink-2">Skor per regu</span>
                            </span>
                        </label>
                    </div>
                    <p class="ui-hint">Pembagian sub-arena dihitung otomatis di lobi sesuai jumlah siswa yang bergabung.</p>
                </fieldset>
            </div>

            <div class="flex shrink-0 flex-col-reverse gap-2 border-t border-line px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                <button type="button" class="btnTutupModal btnTutupModalSesi ui-btn ui-btn-ghost">Batal</button>
                @if($activeTeacherSession)
                    <button type="button" disabled class="ui-btn ui-btn-primary">Tutup sesi sebelumnya dulu</button>
                @else
                    <button type="submit" id="btnSubmitCreateSession" class="ui-btn ui-btn-primary">Buat PIN dan buka lobi</button>
                @endif
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const modalSesi = document.getElementById('modalSesi');
        const modalSesiCard = document.getElementById('modalSesiCard');
        const radioKuis = document.getElementById('radioTypeKuis');
        const radioGame = document.getElementById('radioTypeGame');
        const gameSection = document.getElementById('gameDetailsSection');
        const selectGame = document.getElementById('select_game_key');
        const selectTheme = document.getElementById('select_game_theme');
        const radioIndividu = document.getElementById('radioModeIndividu');
        const radioKelompok = document.getElementById('radioModeKelompok');
        const tabBtnIndividu = document.getElementById('tabBtnIndividu');
        const tabBtnKelompok = document.getElementById('tabBtnKelompok');
        const containerGameIndividu = document.getElementById('containerGameIndividu');
        const containerGameKelompok = document.getElementById('containerGameKelompok');
        const badgeActiveCategory = document.getElementById('badgeActiveCategory');
        const gameThemeCardSection = document.getElementById('gameThemeCardSection');
        const themeCardsTamanBermain = document.getElementById('themeCardsTamanBermain');
        const themeCardsLabirin = document.getElementById('themeCardsLabirin');

        const KELOMPOK_KEYS = ['arena', 'kelompok_labirin', 'rebut', 'kata', 'estafet', 'tarik_tambang', 'balap_perahu', 'benteng_kuis', 'baseball_3d'];
        const INDIVIDU_KEYS = ['taman_bermain', 'labirin', 'block_blast', 'rpg_sekolah', 'balap_lari', 'lantai_runtuh', 'tower_jump', 'ular_tangga', 'balapan_matematika', 'pc_3d_lab', 'tebak_angka'];

        // Kotak modal (overflow hidden) tidak boleh ikut ter-scroll saat browser memfokuskan elemen di
        // dalamnya; yang boleh di-scroll hanya area isi formulir. Dulu kotak bergeser ke atas sehingga
        // judul hilang dan muncul ruang hitam kosong di bawah tombol.
        [modalSesiCard, document.getElementById('formCreateSession')].forEach(el => {
            el?.addEventListener('scroll', () => { if (el.scrollTop !== 0) el.scrollTop = 0; });
        });

        // Tombol tutup & latar sudah ditangani pengendali modal di layout (window.closeModalSesi).
        // Dulu ada handler kedua di sini sehingga dua "sembunyikan" tertunda saling balapan.
        function closeModalSesiDirectly() {
            if (typeof window.closeModalSesi === 'function') {
                window.closeModalSesi();
                return;
            }
            if (!modalSesi) return;
            modalSesi.classList.remove('opacity-100');
            modalSesi.classList.add('opacity-0');
            modalSesiCard?.classList.remove('scale-100');
            modalSesiCard?.classList.add('scale-95');
            setTimeout(() => modalSesi.classList.add('hidden'), 200);
        }
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalSesi && !modalSesi.classList.contains('hidden')) closeModalSesiDirectly();
        });

        function updateFormatUI() {
            gameSection?.classList.toggle('hidden', !(radioGame && radioGame.checked));
        }
        radioKuis?.addEventListener('change', updateFormatUI);
        radioGame?.addEventListener('change', updateFormatUI);

        function setCategoryTab(category, autoSelectFirst = true) {
            const kelompok = category === 'kelompok';
            tabBtnKelompok?.setAttribute('aria-selected', kelompok ? 'true' : 'false');
            tabBtnIndividu?.setAttribute('aria-selected', kelompok ? 'false' : 'true');
            containerGameKelompok?.classList.toggle('hidden', !kelompok);
            containerGameIndividu?.classList.toggle('hidden', kelompok);
            if (badgeActiveCategory) badgeActiveCategory.textContent = kelompok ? 'Kelompok' : 'Individu';
            if (kelompok && radioKelompok) radioKelompok.checked = true;
            if (!kelompok && radioIndividu) radioIndividu.checked = true;
            if (autoSelectFirst) {
                const keys = kelompok ? KELOMPOK_KEYS : INDIVIDU_KEYS;
                if (!selectGame || !keys.includes(selectGame.value)) selectGameCard(keys[0]);
            }
        }
        tabBtnIndividu?.addEventListener('click', () => setCategoryTab('individu'));
        tabBtnKelompok?.addEventListener('click', () => setCategoryTab('kelompok'));

        function selectGameCard(gameKey) {
            if (!gameKey) return;
            if (selectGame) selectGame.value = gameKey;
            document.querySelectorAll('.game-card-item').forEach(card => {
                card.setAttribute('aria-pressed', card.getAttribute('data-game-key') === gameKey ? 'true' : 'false');
            });

            const themed = { taman_bermain: ['taman_sekolah', 'taman_pantai'], labirin: ['taman', 'kastil', 'es', 'gua'] };
            const options = themed[gameKey];
            gameThemeCardSection?.classList.toggle('hidden', !options);
            themeCardsTamanBermain?.classList.toggle('hidden', gameKey !== 'taman_bermain');
            themeCardsLabirin?.classList.toggle('hidden', gameKey !== 'labirin');
            if (options) {
                const cur = selectTheme ? selectTheme.value : '';
                selectThemeCard(options.includes(cur) ? cur : options[0]);
            }
        }

        function selectThemeCard(themeKey) {
            if (!themeKey) return;
            if (selectTheme) selectTheme.value = themeKey;
            document.querySelectorAll('.theme-card-item').forEach(card => {
                card.setAttribute('aria-pressed', card.getAttribute('data-theme-key') === themeKey ? 'true' : 'false');
            });
        }

        document.querySelectorAll('.game-card-item').forEach(card => {
            card.addEventListener('click', () => {
                selectGameCard(card.getAttribute('data-game-key'));
                if (card.getAttribute('data-mode') === 'pvp_kelompok') { if (radioKelompok) radioKelompok.checked = true; }
                else if (radioIndividu) radioIndividu.checked = true;
            });
        });
        document.querySelectorAll('.theme-card-item').forEach(card => {
            card.addEventListener('click', () => selectThemeCard(card.getAttribute('data-theme-key')));
        });

        // Dipicu dari katalog game (games/index) saat memilih game tertentu
        selectGame?.addEventListener('change', () => {
            const val = selectGame.value;
            setCategoryTab(KELOMPOK_KEYS.includes(val) ? 'kelompok' : 'individu', false);
            selectGameCard(val);
            if (selectTheme && selectTheme.value) selectThemeCard(selectTheme.value);
        });
        selectTheme?.addEventListener('change', () => selectThemeCard(selectTheme.value));

        radioKelompok?.addEventListener('change', () => { if (radioKelompok.checked && radioGame?.checked) setCategoryTab('kelompok'); });
        radioIndividu?.addEventListener('change', () => { if (radioIndividu.checked && radioGame?.checked) setCategoryTab('individu'); });

        const initialGameKey = selectGame?.value || 'taman_bermain';
        setCategoryTab(KELOMPOK_KEYS.includes(initialGameKey) ? 'kelompok' : 'individu', false);
        selectGameCard(initialGameKey);
        updateFormatUI();

        // Kelas lain (ketik sendiri)
        const selectClass = document.getElementById('modal_class_name');
        const customClassWrapper = document.getElementById('wrapperCustomClassName');
        const customClassInput = document.getElementById('inputCustomClassName');
        const formSession = document.getElementById('formCreateSession');

        selectClass?.addEventListener('change', () => {
            const custom = selectClass.value === 'custom';
            customClassWrapper?.classList.toggle('hidden', !custom);
            if (custom) customClassInput?.focus();
        });

        formSession?.addEventListener('submit', (e) => {
            if (selectClass && selectClass.value === 'custom') {
                const customVal = customClassInput ? customClassInput.value.trim() : '';
                if (!customVal) {
                    e.preventDefault();
                    if (window.showToast) window.showToast('Ketik nama kelas terlebih dahulu.', 'error');
                    customClassInput?.focus();
                    return;
                }
                const activeOption = selectClass.options[selectClass.selectedIndex];
                if (activeOption) activeOption.value = customVal;
            }
        });
    });
</script>
