@php
    $modalUser = Auth::user();
    $activeTeacherSession = null;
    if ($modalUser && $modalUser->role !== 'admin') {
        $activeTeacherSession = \App\Models\GameSession::where('user_id', $modalUser->id)
            ->whereIn('status', ['waiting', 'playing'])
            ->latest()
            ->first();
    }
@endphp

<!-- Modal Buat Sesi Kuis / Game (Material 3 & Skiper UI Dialog) -->
<div id="modalSesi" class="fixed inset-0 z-50 flex items-center justify-center hidden opacity-0 transition-opacity duration-300" role="dialog" aria-modal="true" aria-labelledby="modalSesiTitle">
    <!-- Backdrop Blur -->
    <div class="modalBackdrop absolute inset-0 bg-slate-900/60 backdrop-blur-sm"></div>
    
    <!-- Modal Card Container -->
    <div class="bg-white rounded-3xl shadow-2xl w-full max-w-xl mx-4 relative z-10 transform scale-95 transition-transform duration-300 overflow-hidden border border-slate-100 max-h-[92vh] flex flex-col" id="modalSesiCard">
        
        <!-- Header Modal -->
        <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/60">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                    <i data-lucide="circle-play" class="w-5 h-5 text-emerald-700 stroke-[2.5]" aria-hidden="true"></i>
                </div>
                <div>
                    <h3 id="modalSesiTitle" class="text-base sm:text-lg font-black text-slate-900 leading-tight">
                        Mulai Sesi: Kuis atau Game
                    </h3>
                    <p class="text-xs text-slate-500">Pilih format evaluasi untuk siswa di kelas</p>
                </div>
            </div>
            
            <button type="button" class="btnTutupModal btnTutupModalSesi min-w-[40px] min-h-[40px] flex items-center justify-center text-slate-400 hover:text-slate-600 transition-colors bg-white hover:bg-slate-100 rounded-xl border border-slate-200" aria-label="Tutup jendela">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>

        @if($activeTeacherSession)
            <!-- Peringatan: Guru hanya boleh 1 sesi aktif -->
            <div class="mx-6 mt-6 p-4 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 space-y-3">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-xl bg-amber-200 text-amber-800 shrink-0">
                        <i data-lucide="triangle-alert" class="w-5 h-5"></i>
                    </div>
                    <div>
                        <p class="text-sm font-extrabold text-amber-900">Anda Sedang Memiliki 1 Sesi Aktif</p>
                        <p class="text-xs text-amber-800 mt-0.5 leading-relaxed">
                            Agar tidak membingungkan murid, guru hanya dapat menjalankan <strong>1 sesi kuis dalam satu waktu</strong>.
                            Sesi Anda saat ini: <strong>{{ $activeTeacherSession->quiz_title }}</strong> (PIN: <span class="font-mono font-black text-brand-emerald bg-white px-2 py-0.5 rounded border border-amber-300">{{ $activeTeacherSession->room_code }}</span>).
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2 pt-1 border-t border-amber-200/80">
                    <a href="{{ route('session.lobby', $activeTeacherSession->room_code) }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs font-bold rounded-xl transition-all shadow-xs active:scale-95">
                        <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                        <span>Buka Lobi Sesi Ini</span>
                    </a>
                    <form action="{{ route('session.close', $activeTeacherSession->room_code) }}" method="POST" class="inline">
                        @csrf
                        <button type="submit" onclick="return confirm('Apakah Anda yakin ingin menutup sesi aktif ini?')" class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-rose-100 hover:bg-rose-200 text-rose-700 text-xs font-bold rounded-xl transition-all active:scale-95">
                            <i data-lucide="circle-x" class="w-3.5 h-3.5"></i>
                            <span>Tutup Sesi Sebelumnya</span>
                        </button>
                    </form>
                </div>
            </div>
        @endif

        <!-- Form Body -->
        <form action="{{ route('session.store') }}" method="POST" class="p-6 sm:p-7 space-y-6 overflow-y-auto flex-1 {{ $activeTeacherSession ? 'opacity-50 pointer-events-none' : '' }}" id="formCreateSession">
            @csrf
            
            <!-- 1. Pilihan Format Sesi: Kuis Interaktif vs Game Metaverse (rulesgame.md) -->
            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    1. Format Sesi Utama
                </span>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Format A: Kuis Interaktif Kahoot-Style -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="session_type" value="kuis" id="radioTypeKuis" class="peer sr-only" checked>
                        <div class="p-4 rounded-2xl border-2 border-slate-200 peer-checked:border-brand-emerald peer-checked:bg-emerald-50/60 transition-all hover:border-slate-300 flex flex-col justify-between min-h-[110px] shadow-xs">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-brand-emerald flex items-center justify-center">
                                    <i data-lucide="tv" class="w-5 h-5" aria-hidden="true"></i>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-100 text-brand-emerald">
                                    Layar Bersama
                                </span>
                            </div>
                            <div>
                                <span class="block text-sm font-extrabold text-slate-900 peer-checked:text-brand-emerald">
                                    Format Kuis (Kahoot Style)
                                </span>
                                <span class="text-[11px] text-slate-500 line-clamp-2 mt-0.5 leading-snug">
                                    Soal di proyektor, tombol ABCD di HP siswa + AI privat saat salah.
                                </span>
                            </div>
                        </div>
                    </label>

                    <!-- Format B: Game Interaktif (Metaverse / 2D Avatar) -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="session_type" value="game" id="radioTypeGame" class="peer sr-only">
                        <div class="p-4 rounded-2xl border-2 border-slate-200 peer-checked:border-brand-yellow peer-checked:bg-yellow-50/60 transition-all hover:border-slate-300 flex flex-col justify-between min-h-[110px] shadow-xs">
                            <div class="flex items-center justify-between">
                                <div class="w-9 h-9 rounded-xl bg-amber-100 text-yellow-800 flex items-center justify-center">
                                    <i data-lucide="crosshair" class="w-5 h-5" aria-hidden="true"></i>
                                </div>
                                <span class="text-[10px] font-black uppercase tracking-wider px-2 py-0.5 rounded-full bg-brand-yellow text-slate-950">
                                    Gameplay 2D
                                </span>
                            </div>
                            <div>
                                <span class="block text-sm font-extrabold text-slate-900 peer-checked:text-yellow-800">
                                    Format Game (Avatar 2D)
                                </span>
                                <span class="text-[11px] text-slate-500 line-clamp-2 mt-0.5 leading-snug">
                                    Murid menggerakkan karakter di dunia game sambil memecahkan pos kuis.
                                </span>
                            </div>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 1B. Sub-Pilihan Game & Tema (Hanya muncul jika Format Game dipilih) -->
            <div id="gameDetailsSection" class="hidden space-y-4 p-4 rounded-2xl bg-amber-50/50 border border-yellow-200/80 transition-all">
                <div class="space-y-1.5">
                    <label for="select_game_key" class="block text-xs font-bold uppercase tracking-wider text-yellow-900">
                        Pilih Game Edukasi
                    </label>
                    <div class="custom-select-wrapper relative">
                        <select id="select_game_key" name="game_key" class="peer w-full min-h-[44px] px-3.5 py-2.5 pr-10 bg-white border border-yellow-300 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:border-brand-emerald focus:ring-2 focus:ring-emerald-50 transition-all cursor-pointer appearance-none">
                            <optgroup label="🎮 Game Individu">
                                <option value="taman_bermain" selected>🎪 Taman Bermain Kuis 2D (Eksplorasi Taman & Pos Soal)</option>
                                <option value="labirin">🧩 Labirin Kuis 2D (Jelajah Labirin, Peti Harta & Gerbang)</option>
                                <option value="among_us">🚀 Among Us: Task to Quiz (Eksplorasi Kapal The Skeld & Task Soal)</option>
                            </optgroup>
                            <optgroup label="👥 Game Kelompok (Metaverse Tim)">
                                <option value="arena">🚩 Arena Zona Kelompok (Lari ke Zona A/B/C/D Bersama)</option>
                                <option value="kelompok_labirin">🏰 Labirin Kelompok (Injak Tombol Bersama & Jawaban Tim)</option>
                                <option value="rebut">⚔️ Rebut Wilayah (Kuasai Pos Soal 5 Menit Berkelompok)</option>
                                <option value="kata">🔤 Kepingan Kata (Kumpul Huruf Peti & Susun Kata Rahasia)</option>
                                <option value="estafet">🏃 Estafet Kuis (Lari Bergantian & Bantuan 50:50)</option>
                            </optgroup>
                        </select>
                        <span class="select-chevron text-slate-400">
                            <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                        </span>
                    </div>
                </div>

                <div class="space-y-1.5" id="gameThemeWrapper">
                    <label for="select_game_theme" class="block text-xs font-bold uppercase tracking-wider text-yellow-900">
                        Tema Peta Permainan
                    </label>
                    <div class="custom-select-wrapper relative">
                        <select id="select_game_theme" name="game_theme" class="peer w-full min-h-[44px] px-3.5 py-2.5 pr-10 bg-white border border-yellow-300 rounded-xl text-slate-900 text-xs sm:text-sm font-semibold outline-none focus:border-brand-emerald focus:ring-2 focus:ring-emerald-50 transition-all cursor-pointer appearance-none">
                            <option value="taman_sekolah" selected>🏫 Lingkungan Sekolah SMP (Kelas & Lapangan)</option>
                            <option value="taman_pantai">🌴 Pantai Tropis Asri (Pesisir & Pohon Kelapa)</option>
                            <option value="taman">🌳 Taman Misterius Hijau</option>
                            <option value="kastil">🏰 Kastil Bawah Tanah & Dungeon Kuno</option>
                            <option value="es">❄️ Labirin Es & Salju Abadi</option>
                            <option value="gua">💎 Gua Batu & Kristal Magis</option>
                        </select>
                        <span class="select-chevron text-slate-400">
                            <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                        </span>
                    </div>
                </div>
            </div>

            <!-- 2. Target Kelas / Rombel Siswa -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="modal_class_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        2. Target Kelas / Rombel
                    </label>
                    @if((Auth::user()->role ?? '') === 'admin')
                        <a href="{{ route('admin.classrooms.index') }}" target="_blank" class="text-[11px] font-bold text-brand-emerald hover:underline inline-flex items-center gap-1">
                            <i data-lucide="settings" class="w-3 h-3" aria-hidden="true"></i>
                            <span>Kelola Kelas</span>
                        </a>
                    @endif
                </div>
                
                @php
                    $availableClassrooms = \App\Models\Classroom::where('is_active', true)->orderBy('level')->orderBy('name')->get();
                    $classroomsByLevel = $availableClassrooms->groupBy('level');
                @endphp

                <div class="custom-select-wrapper relative">
                    <select id="modal_class_name" name="class_name" class="peer w-full min-h-[48px] px-4 py-3 pr-10 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all cursor-pointer appearance-none" required>
                        <option value="" disabled selected>-- Pilih kelas yang sedang diajar --</option>
                        @forelse($classroomsByLevel as $level => $classes)
                            <optgroup label="Tingkat {{ $level }} SMP">
                                @foreach($classes as $c)
                                    <option value="{{ $c->name }}">Kelas {{ $c->name }} {{ $c->description ? '('.$c->description.')' : '' }}</option>
                                @endforeach
                            </optgroup>
                        @empty
                            <option value="7A">Kelas 7A</option>
                            <option value="7B">Kelas 7B</option>
                            <option value="8A">Kelas 8A</option>
                            <option value="8B">Kelas 8B</option>
                            <option value="9A">Kelas 9A</option>
                        @endforelse
                        <option value="custom">✍️ Ketik Nama Kelas Lainnya...</option>
                    </select>
                    <span class="select-chevron text-slate-400">
                        <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                </div>

                <!-- Input Teks Manual jika guru memilih opsi Ketik Nama Kelas Lainnya -->
                <div id="wrapperCustomClassName" class="hidden mt-2 space-y-1">
                    <input 
                        type="text" 
                        id="inputCustomClassName" 
                        placeholder="Ketik nama kelas (contoh: 7-Tahfidz, 8-Akselerasi)..." 
                        class="w-full min-h-[44px] px-4 py-2 bg-amber-50/70 border-2 border-amber-300 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all"
                    >
                    <p class="text-[10px] text-amber-700 font-medium">Ketik nama kelas secara manual untuk sesi ini.</p>
                </div>
            </div>

            <!-- 3. Pilih Bank Soal -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <label for="modal_quiz_title" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                        3. Paket Bank Soal
                    </label>
                    <a href="{{ route('quiz.create') }}" class="text-[11px] font-bold text-brand-emerald hover:underline inline-flex items-center gap-1">
                        <i data-lucide="plus" class="w-3 h-3" aria-hidden="true"></i>
                        <span>Buat Paket Baru</span>
                    </a>
                </div>
                <div class="custom-select-wrapper relative">
                    <select id="modal_quiz_title" name="quiz_title" class="peer w-full min-h-[48px] px-4 py-3 pr-10 bg-slate-50 border-2 border-slate-200 rounded-xl text-slate-900 text-xs sm:text-sm font-bold outline-none focus:bg-white focus:border-brand-emerald focus:ring-4 focus:ring-emerald-50 transition-all cursor-pointer appearance-none" required>
                        @php
                            $availableQuizzes = \App\Models\Quiz::withCount('questions')->orderBy('title')->get();
                        @endphp
                        <option value="" disabled selected>-- Pilih paket soal yang akan diujikan --</option>
                        @forelse($availableQuizzes as $qItem)
                            <option value="{{ $qItem->title }}">
                                {{ $qItem->title }} ({{ $qItem->questions_count }} Soal &bull; {{ ucfirst($qItem->difficulty) }})
                            </option>
                        @empty
                            <option value="Matematika Dasar Kelas 7 - Bilangan Bulat">Matematika Dasar Kelas 7 - Bilangan Bulat (15 Soal &bull; AI Feedback Ready)</option>
                            <option value="IPA Terpadu - Sistem Peredaran Darah">IPA Terpadu - Sistem Peredaran Darah (20 Soal &bull; AI Feedback Ready)</option>
                        @endforelse
                    </select>
                    <span class="select-chevron text-slate-400">
                        <i data-lucide="chevron-down" class="w-4 h-4" aria-hidden="true"></i>
                    </span>
                </div>
            </div>

            <!-- 4. Mode Partisipasi Kelas -->
            <div class="space-y-2">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                    4. Mode Partisipasi Murid
                </span>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- Individu -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="mode" value="individu" id="radioModeIndividu" class="peer sr-only" checked>
                        <div class="p-3 text-center rounded-2xl border-2 border-slate-200 peer-checked:border-brand-emerald peer-checked:bg-emerald-50/70 transition-all hover:border-slate-300 flex flex-col items-center justify-center min-h-[96px]">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 peer-checked:bg-brand-emerald text-slate-600 peer-checked:text-white flex items-center justify-center mb-1.5 transition-colors">
                                <i data-lucide="user" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <span class="block text-xs font-black text-slate-800 peer-checked:text-brand-emerald">Individu</span>
                            <span class="text-[10px] text-slate-400">1 Siswa 1 HP (Klasemen Personal)</span>
                        </div>
                    </label>

                    <!-- Kelompok -->
                    <label class="relative cursor-pointer group">
                        <input type="radio" name="mode" value="pvp_kelompok" id="radioModeKelompok" class="peer sr-only">
                        <div class="p-3 text-center rounded-2xl border-2 border-slate-200 peer-checked:border-blue-500 peer-checked:bg-blue-50/70 transition-all hover:border-slate-300 flex flex-col items-center justify-center min-h-[96px]">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 peer-checked:bg-blue-500 text-slate-600 peer-checked:text-white flex items-center justify-center mb-1.5 transition-colors">
                                <i data-lucide="users" class="w-4 h-4" aria-hidden="true"></i>
                            </div>
                            <span class="block text-xs font-black text-slate-800 peer-checked:text-blue-700">Kelompok</span>
                            <span class="text-[10px] text-slate-400">Adu Skor Tim Antar-Kelompok</span>
                        </div>
                    </label>
                </div>
            </div>

            <!-- 4. Info Murid: Tanpa Login (Scan Barcode / PIN) -->
            <div class="p-3.5 bg-emerald-50/70 border border-emerald-200 rounded-2xl flex items-start gap-2.5 text-xs text-slate-700">
                <i data-lucide="circle-check" class="w-4 h-4 text-brand-emerald shrink-0 mt-0.5" aria-hidden="true"></i>
                <p class="leading-relaxed">
                    <strong>Murid Tanpa Login:</strong> Saat sesi dimulai, proyektor menampilkan Barcode QR & PIN 6 digit. Murid cukup memindai dengan kamera atau memasukkan PIN di gawai masing-masing.
                </p>
            </div>

            <!-- Footer Action -->
            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3 shrink-0">
                <button type="button" class="btnTutupModal btnTutupModalSesi min-h-[46px] px-5 py-2.5 rounded-xl border border-slate-200 text-xs sm:text-sm font-bold text-slate-600 hover:bg-slate-50 transition-colors">
                    Batal
                </button>
                @if($activeTeacherSession)
                    <button type="button" disabled class="min-h-[46px] px-6 py-2.5 rounded-xl bg-slate-200 text-slate-400 text-xs sm:text-sm font-bold cursor-not-allowed inline-flex items-center gap-2">
                        <i data-lucide="lock" class="w-4 h-4" aria-hidden="true"></i>
                        <span>Selesaikan Sesi Sebelumnya</span>
                    </button>
                @else
                    <button type="submit" class="min-h-[46px] px-6 py-2.5 rounded-xl bg-brand-emerald hover:bg-brand-emeraldHover text-white text-xs sm:text-sm font-extrabold shadow-sm transition-transform active:scale-95 inline-flex items-center gap-2">
                        <i data-lucide="zap" class="w-4 h-4 text-brand-yellow fill-brand-yellow" aria-hidden="true"></i>
                        <span>Buat PIN & Buka Lobi</span>
                    </button>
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
        const radioIndividu = document.getElementById('radioModeIndividu');
        const radioKelompok = document.getElementById('radioModeKelompok');

        // Fail-safe close modal controller
        function closeModalSesiDirectly() {
            if (!modalSesi) return;
            modalSesi.classList.remove('opacity-100');
            modalSesi.classList.add('opacity-0');
            if (modalSesiCard) {
                modalSesiCard.classList.remove('scale-100');
                modalSesiCard.classList.add('scale-95');
            }
            setTimeout(() => {
                modalSesi.classList.add('hidden');
            }, 250);
        }

        modalSesi?.querySelectorAll('.btnTutupModal, .btnTutupModalSesi, .modalBackdrop').forEach(btn => {
            btn.addEventListener('click', closeModalSesiDirectly);
        });

        // Close on ESC key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalSesi && !modalSesi.classList.contains('hidden')) {
                closeModalSesiDirectly();
            }
        });

        function updateFormatUI() {
            if (radioGame && radioGame.checked) {
                gameSection?.classList.remove('hidden');
            } else {
                gameSection?.classList.add('hidden');
            }
        }

        radioKuis?.addEventListener('change', updateFormatUI);
        radioGame?.addEventListener('change', updateFormatUI);

        // Auto-select kelompok jika game kelompok dipilih
        selectGame?.addEventListener('change', () => {
            const val = selectGame.value;
            if (['arena', 'kelompok_labirin', 'rebut', 'kata', 'estafet'].includes(val)) {
                if (radioKelompok) radioKelompok.checked = true;
            } else {
                if (radioIndividu) radioIndividu.checked = true;
            }
        });

        updateFormatUI();

        // 3. Handler Dropdown Kelas & Input Kelas Kustom
        const selectClass = document.getElementById('modal_class_name');
        const customClassWrapper = document.getElementById('wrapperCustomClassName');
        const customClassInput = document.getElementById('inputCustomClassName');
        const formSession = document.getElementById('formCreateSession');

        selectClass?.addEventListener('change', () => {
            if (selectClass.value === 'custom') {
                customClassWrapper?.classList.remove('hidden');
                customClassInput?.focus();
            } else {
                customClassWrapper?.classList.add('hidden');
            }
        });

        formSession?.addEventListener('submit', (e) => {
            if (selectClass && selectClass.value === 'custom') {
                const customVal = customClassInput ? customClassInput.value.trim() : '';
                if (!customVal) {
                    e.preventDefault();
                    alert('Silakan ketik nama kelas Anda terlebih dahulu.');
                    customClassInput?.focus();
                    return;
                }
                // Update value option terpilih agar terkirim ke server
                const activeOption = selectClass.options[selectClass.selectedIndex];
                if (activeOption) {
                    activeOption.value = customVal;
                }
            }
        });

        // Setup animasi rotasi dropdown chevron untuk semua custom select di modal
        document.querySelectorAll('.custom-select-wrapper select').forEach(selectEl => {
            const wrapper = selectEl.closest('.custom-select-wrapper');
            const chevron = wrapper?.querySelector('.select-chevron');

            function rotateUp() {
                wrapper?.classList.add('is-open');
                chevron?.classList.add('is-rotated');
            }
            function rotateDown() {
                wrapper?.classList.remove('is-open');
                chevron?.classList.remove('is-rotated');
            }

            selectEl.addEventListener('focus', rotateUp);
            selectEl.addEventListener('blur', rotateDown);
            selectEl.addEventListener('change', () => {
                rotateUp();
                setTimeout(rotateDown, 180);
            });
            selectEl.addEventListener('click', () => {
                if (!wrapper?.classList.contains('is-open')) {
                    rotateUp();
                }
            });
        });
    });
</script>
