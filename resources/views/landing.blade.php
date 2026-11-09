<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Kuis Interaktif - SMP Islam Parung</title>
    <link rel="icon" type="image/png" href="{{ asset('iconlogo.png') }}">
    <link rel="shortcut icon" href="{{ asset('iconlogo.png') }}">
    @include('partials.prevent-back-cache')
    @include('partials.design-system')
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="{{ asset('vendor/tailwindcss-3.4.17.js') }}"></script>
    @include('partials.tailwind-theme')
    <style>
        .pin-input::placeholder { color: rgb(var(--c-line-strong)); }
        details.faq > summary { list-style: none; }
        details.faq > summary::-webkit-details-marker { display: none; }
        details.faq[open] .faq-chevron { transform: rotate(180deg); }

        /* Kerumunan avatar di sekitar kotak PIN */
        .crowd-avatar {
            position: absolute; width: var(--s); height: var(--s);
            left: var(--x); top: var(--y); transform: rotate(var(--r));
            border-radius: 22%; overflow: hidden;
            background: rgb(var(--c-sheet));
            box-shadow: 0 0 0 4px rgb(var(--c-sheet)), 0 16px 32px -16px rgb(var(--c-shadow) / .45);
        }
        .crowd-avatar img { width: 100%; height: 100%; object-fit: cover; }
        @media (prefers-reduced-motion: no-preference) {
            .crowd-avatar {
                animation: crowdIn .6s cubic-bezier(.34, 1.56, .64, 1) var(--in, 0s) both,
                           crowdFloat var(--d, 6s) ease-in-out var(--delay, 0s) infinite alternate;
            }
            @keyframes crowdIn { from { opacity: 0; scale: .6; } to { opacity: 1; scale: 1; } }
            @keyframes crowdFloat { from { translate: 0 0; } to { translate: 0 -10px; } }
        }
        .crowd-row img { box-shadow: 0 0 0 3px rgb(var(--c-paper)); }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-paper font-sans text-ink antialiased">
    @php
        // Dikutip dari https://smpiparung.sch.id/profile/ (misi nomor 3, 4, dan 6)
        $site = 'https://smpiparung.sch.id';
        $footerCols = [
            'Profil' => [['Profil sekolah', '/profile/'], ['Tenaga pendidik', '/tenaga-pendidik-dan-staf/'], ['Struktur organisasi', '/struktur-organisasi/'], ['Fasilitas', '/fasilitas/']],
            'Situs sekolah' => [['Berita & agenda', '/berita-agenda/'], ['Kesiswaan', '/kesiswaan/'], ['Pendaftaran (PPDB)', '/penerimaan-peserta-didik-baru-ppdb-smp-islam-parung/'], ['Kontak', '/kontak/']],
        ];
        $misi = [
            ['heart-handshake', 'Membentuk dan menjadikan peserta didik yang berakhlak, berkarakter, dan berwawasan lingkungan.'],
            ['trophy', 'Menumbuhkan semangat keunggulan, keteladanan serta prestasi dalam penguasaan ilmu pengetahuan dan teknologi.'],
            ['book-open-check', 'Membangun dan mengembangkan budaya belajar yang dinamis, disiplin, dan bertanggung jawab.'],
        ];
        // [file, kiri %, atas %, ukuran px, miring deg, durasi s]
        $crowd = [
            ['avatar_cowo_3', 6, 10, 84, -6, 6.5],   ['avatar_cewe_5', 19, 30, 64, 5, 5.5],
            ['avatar_cewe_12', 4, 52, 96, 4, 7],     ['avatar_cowo_9', 18, 70, 72, -5, 6],
            ['avatar_cewe_20', 9, 86, 60, 7, 5],
            ['avatar_cewe_2', 80, 8, 76, 6, 6],      ['avatar_cowo_14', 90, 30, 66, -4, 7],
            ['avatar_cowo_6', 78, 48, 92, -6, 6.5],  ['avatar_cewe_17', 91, 66, 74, 5, 5.5],
            ['avatar_cowo_21', 80, 84, 62, -3, 6],
        ];
        $crowdRow = ['avatar_cowo_3', 'avatar_cewe_5', 'avatar_cowo_14', 'avatar_cewe_12', 'avatar_cowo_6', 'avatar_cewe_17'];
    @endphp

    <header class="sticky top-0 z-40 border-b border-line bg-paper/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-3 px-4 sm:px-6">
            <a href="{{ url('/') }}" class="min-w-0 shrink" aria-label="Beranda SMP Islam Parung &amp; Universitas Pamulang">
                @include('partials.brand-logos', ['size' => 'responsive'])
            </a>
            <div class="flex shrink-0 items-center gap-1 sm:gap-2">
                <button type="button" data-theme-toggle class="ui-btn ui-btn-ghost ui-btn-icon" aria-label="Ganti tema">
                    <i data-lucide="moon" class="qm-theme-moon h-5 w-5" aria-hidden="true"></i>
                    <i data-lucide="sun" class="qm-theme-sun h-5 w-5" aria-hidden="true"></i>
                </button>
                <a href="{{ route('login') }}" class="ui-btn ui-btn-secondary ui-btn-sm">Masuk guru</a>
            </div>
        </div>
    </header>

    <main class="flex-1">
        <!-- Gabung dengan PIN, dikelilingi teman sekelas -->
        <section class="relative overflow-hidden">
            <div class="pointer-events-none absolute inset-0 hidden xl:block" aria-hidden="true">
                @foreach($crowd as $i => [$cFile, $cX, $cY, $cSize, $cRot, $cDur])
                    <div class="crowd-avatar" style="--x: {{ $cX }}%; --y: {{ $cY }}%; --s: {{ $cSize }}px; --r: {{ $cRot }}deg; --d: {{ $cDur }}s; --delay: {{ $i * 0.06 + 0.6 }}s; --in: {{ 0.1 + $i * 0.06 }}s">
                        <img src="{{ asset('avatars/' . $cFile . '.png') }}" alt="" loading="lazy">
                    </div>
                @endforeach
            </div>

            <div class="relative mx-auto max-w-xl px-4 py-12 text-center sm:px-6 sm:py-16 xl:py-24">
                <div class="crowd-row mb-6 flex justify-center -space-x-3 xl:hidden" aria-hidden="true">
                    @foreach($crowdRow as $rFile)
                        <img src="{{ asset('avatars/' . $rFile . '.png') }}" alt="" class="h-12 w-12 rounded-2xl object-cover sm:h-14 sm:w-14">
                    @endforeach
                </div>

                <h1 class="font-display text-[2.5rem] font-bold leading-[1.05] text-ink sm:text-6xl">Gabung kuis kelasmu</h1>
                <p class="mx-auto mt-4 max-w-md text-base leading-relaxed text-ink-2 sm:text-lg">Ketik 6 digit PIN yang tampil di layar proyektor guru. Tidak perlu akun.</p>

                <div id="pinCard" class="ui-card mt-8 p-5 text-left text-ink shadow-[0_30px_60px_-30px_rgb(var(--c-shadow)/0.35)] sm:p-6">
                    @if (!empty($activeSession))
                        <div class="mb-5 rounded-lg border border-school/40 bg-school-tint p-4">
                            <p class="text-sm font-semibold text-ink">Sesi Aktif · PIN <span class="num">{{ $activeSession->room_code }}</span></p>
                            <p class="mt-0.5 truncate text-[13px] text-ink-2">{{ $activeParticipant ? 'Pemain: ' . $activeParticipant->student_name : ($activeSession->quiz_title ?? 'Kuis berlangsung') }}</p>
                            <div class="mt-3 flex gap-2">
                                <a href="{{ $activeSession->status === 'playing' ? route('game.play', ['room_code' => $activeSession->room_code]) : route('game.waiting', ['room_code' => $activeSession->room_code]) }}" class="ui-btn ui-btn-primary ui-btn-sm flex-1">Lanjut Main</a>
                                <a href="{{ route('game.leave', ['room_code' => $activeSession->room_code]) }}" class="ui-btn ui-btn-ghost ui-btn-sm text-danger">Keluar</a>
                            </div>
                        </div>
                    @endif

                    @if ($errors->any())
                        <p class="mb-4 rounded-lg border border-l-4 border-line border-l-danger bg-danger-tint px-3.5 py-2.5 text-sm font-semibold text-danger" role="alert">{{ $errors->first() }}</p>
                    @elseif (session('success'))
                        <p class="mb-4 rounded-lg border border-l-4 border-line border-l-school bg-school-tint px-3.5 py-2.5 text-sm font-semibold text-school" role="status">{{ session('success') }}</p>
                    @endif

                    <form id="joinForm" action="{{ route('game.join') }}" method="POST" novalidate>
                        @csrf
                        <label for="game-pin" class="ui-label">PIN permainan</label>
                        <input type="text" id="game-pin" name="pin" value="{{ old('pin', request()->query('pin')) }}" placeholder="000 000"
                               inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="off" required aria-describedby="pinHelp pinErrorMsg"
                               class="pin-input num font-display w-full rounded-xl border-2 border-line-strong bg-paper px-4 py-3.5 text-center text-[2.75rem] font-bold tracking-[0.18em] text-ink outline-none transition-colors focus:border-school sm:text-5xl">
                        <p id="pinErrorMsg" class="mt-2 hidden text-sm font-semibold text-danger" role="alert">PIN harus 6 digit angka.</p>
                        <button type="submit" id="joinBtn" class="ui-btn ui-btn-primary mt-4 w-full text-base" style="min-height:56px">
                            <span id="joinText">Masuk ke kuis</span>
                            <span id="joinSpinner" class="hidden items-center gap-2">
                                <span class="h-4 w-4 animate-spin rounded-full border-2 border-current border-t-transparent" aria-hidden="true"></span>
                                Memeriksa PIN…
                            </span>
                        </button>
                    </form>
                    <p id="pinHelp" class="mt-4 text-center text-[13px] text-ink-3">Belum punya PIN? Lihat layar proyektor atau tanya guru.</p>
                </div>

                <p class="mt-6 text-sm text-ink-2">Anda guru? <a href="{{ route('login') }}" class="font-semibold text-school hover:underline">Masuk ke portal guru</a></p>
            </div>
        </section>

        <!-- Banner pesan sekolah -->
        <section class="px-4 pb-12 sm:px-6 sm:pb-16" aria-labelledby="bannerTitle">
            <div class="relative mx-auto max-w-6xl overflow-hidden rounded-3xl bg-school-solid px-6 py-8 text-white sm:px-10 sm:py-10">
                <div class="relative flex items-center justify-between gap-10">
                <div class="max-w-3xl flex-1">
                    <p class="text-sm font-semibold text-white/75">Visi SMP Islam Parung</p>
                    <h2 id="bannerTitle" class="mt-2 font-display text-2xl font-bold leading-snug sm:text-3xl">Terwujudnya peserta didik yang berakhlak, unggul dalam prestasi akademik dan nonakademik, berwawasan global islami dan peduli lingkungan.</h2>
                    <ul class="mt-6 grid grid-cols-1 gap-3 md:grid-cols-3">
                        @foreach($misi as [$mIcon, $mText])
                            <li class="flex gap-3 rounded-xl bg-white/10 p-4 text-sm leading-relaxed text-white/90">
                                <i data-lucide="{{ $mIcon }}" class="mt-0.5 h-5 w-5 shrink-0 text-white" aria-hidden="true"></i>
                                <span>{{ $mText }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="hidden shrink-0 lg:mr-4 lg:flex lg:h-36 lg:w-36 lg:items-center lg:justify-center lg:rounded-full lg:bg-white lg:shadow-[0_0_0_10px_rgb(255_255_255/0.12)]" aria-hidden="true">
                    <img src="{{ asset('iconlogo.png') }}" alt="" class="h-24 w-24 object-contain">
                </div>
                </div>
            </div>
        </section>

        <!-- Cara bergabung -->
        <section class="border-t border-line" aria-labelledby="stepsTitle">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 sm:py-14">
                <h2 id="stepsTitle" class="ui-section-title font-display text-2xl font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="footprints"></i></span>Cara bergabung</h2>
                <ol class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-3">
                    @foreach([
                        ['Lihat PIN di proyektor', 'Guru menampilkan 6 digit PIN setelah membuka sesi.'],
                        ['Ketik PIN dan namamu', 'Pakai nama asli agar nilaimu tercatat dengan benar.'],
                        ['Tunggu guru memulai', 'Soal muncul di HP-mu begitu guru menekan mulai.'],
                    ] as $i => [$stepTitle, $stepDesc])
                        <li class="flex gap-4 rounded-xl border border-line bg-sheet p-5">
                            <span class="num font-display flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-school-solid text-sm font-bold text-school-on">{{ $i + 1 }}</span>
                            <div>
                                <p class="font-semibold text-ink">{{ $stepTitle }}</p>
                                <p class="mt-1 text-sm text-ink-2">{{ $stepDesc }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </section>

        <!-- Tanya jawab -->
        <section class="border-t border-line bg-sheet" aria-labelledby="faqTitle">
            <div class="mx-auto max-w-3xl px-4 py-12 sm:px-6 sm:py-14">
                <h2 id="faqTitle" class="ui-section-title font-display text-2xl font-bold text-ink"><span class="ui-section-icon" aria-hidden="true"><i data-lucide="message-circle-question"></i></span>Tanya jawab</h2>
                <div class="mt-6 divide-y divide-line rounded-xl border border-line bg-paper">
                    @foreach([
                        ['Apakah siswa perlu membuat akun?', 'Tidak. Siswa cukup memasukkan PIN dari guru, lalu menulis nama.'],
                        ['Bagaimana guru mendapatkan akun?', 'Akun guru dibuat oleh admin sekolah. Hubungi admin untuk mendapatkan email dan kata sandi.'],
                        ['Bagaimana guru membuat sesi?', 'Setelah masuk, pilih paket soal, pilih kuis atau game, lalu tampilkan PIN di proyektor.'],
                        ['Bisa dibuka di semua HP?', 'Bisa. Cukup buka lewat browser di Android, iPhone, tablet, atau laptop.'],
                    ] as [$q, $a])
                        <details class="faq group">
                            <summary class="flex min-h-[52px] cursor-pointer items-center justify-between gap-4 px-5 py-3 text-sm font-semibold text-ink">
                                {{ $q }}
                                <i data-lucide="chevron-down" class="faq-chevron h-4 w-4 shrink-0 text-ink-3 transition-transform" aria-hidden="true"></i>
                            </summary>
                            <p class="px-5 pb-4 text-sm leading-relaxed text-ink-2">{{ $a }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-[#141918] text-white/70">
        <div class="mx-auto grid max-w-6xl grid-cols-2 gap-x-6 gap-y-10 px-4 py-12 sm:px-6 lg:grid-cols-12 lg:py-14">
            <div class="col-span-2 sm:col-span-1 lg:col-span-4">
                <a href="{{ $site }}" target="_blank" rel="noopener" class="inline-block" aria-label="Situs resmi SMP Islam Parung (tab baru)">
                    @include('partials.brand-logos', ['size' => 'responsive', 'onDark' => true])
                </a>
                <p class="mt-4 text-sm font-semibold text-white">Kolaborasi SMP Islam Parung &amp; Universitas Pamulang</p>
                <p class="mt-1 text-sm">Yayasan Al-Manshuriyah · SMP Islam Parung, Bogor</p>
                <p class="mt-2 max-w-sm text-sm leading-relaxed">Maju dalam prestasi akademik dan nonakademik, lingkungan hijau, rindang, berakhlak dan religius Islami.</p>
            </div>

            <div class="col-span-2 sm:col-span-1 lg:col-span-3">
                <h2 class="text-sm font-semibold text-white">Alamat</h2>
                <address class="mt-3 space-y-2.5 text-sm not-italic leading-relaxed">
                    <p class="flex gap-2.5"><i data-lucide="map-pin" class="mt-0.5 h-4 w-4 shrink-0 text-white/50" aria-hidden="true"></i>Jl. Raya Parung No. 648, Bogor, Jawa Barat</p>
                    <p class="flex gap-2.5"><i data-lucide="phone" class="mt-0.5 h-4 w-4 shrink-0 text-white/50" aria-hidden="true"></i><a href="tel:+622518611451" class="hover:text-white">(0251) 8611451</a></p>
                    <p class="flex gap-2.5"><i data-lucide="mail" class="mt-0.5 h-4 w-4 shrink-0 text-white/50" aria-hidden="true"></i><a href="mailto:info@smpiparung.sch.id" class="break-all hover:text-white">info@smpiparung.sch.id</a></p>
                </address>
            </div>

            @foreach($footerCols as $colTitle => $colLinks)
                <nav class="lg:col-span-{{ $loop->first ? 2 : 3 }}" aria-label="{{ $colTitle }}">
                    <h2 class="text-sm font-semibold text-white">{{ $colTitle }}</h2>
                    <ul class="mt-3 space-y-1">
                        @foreach($colLinks as [$fLabel, $fPath])
                            <li><a href="{{ $site . $fPath }}" target="_blank" rel="noopener" class="inline-flex min-h-[36px] items-center text-sm hover:text-white">{{ $fLabel }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
        </div>
        </div>
    </footer>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof lucide !== 'undefined') lucide.createIcons();

            const pinInput = document.getElementById('game-pin');
            const pinErrorMsg = document.getElementById('pinErrorMsg');
            const joinForm = document.getElementById('joinForm');
            const joinBtn = document.getElementById('joinBtn');
            const joinText = document.getElementById('joinText');
            const joinSpinner = document.getElementById('joinSpinner');
            const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const formatPin = (v) => {
                const raw = v.replace(/\D/g, '').substring(0, 6);
                return raw.length > 3 ? raw.substring(0, 3) + ' ' + raw.substring(3) : raw;
            };
            const setError = (on) => {
                pinErrorMsg.classList.toggle('hidden', !on);
                pinInput.classList.toggle('!border-danger', on);
                pinInput.setAttribute('aria-invalid', on ? 'true' : 'false');
            };

            pinInput.value = formatPin(pinInput.value);
            pinInput.addEventListener('input', (e) => {
                e.target.value = formatPin(e.target.value);
                setError(false);
            });

            joinForm.addEventListener('submit', (e) => {
                if (pinInput.value.replace(/\s+/g, '').length !== 6) {
                    e.preventDefault();
                    setError(true);
                    if (!prefersReduced) {
                        pinInput.animate([{ transform: 'translateX(0)' }, { transform: 'translateX(-6px)' }, { transform: 'translateX(6px)' }, { transform: 'translateX(0)' }], { duration: 240, easing: 'ease-out' });
                    }
                    pinInput.focus();
                    return;
                }
                joinBtn.disabled = true;
                joinText.classList.add('hidden');
                joinSpinner.classList.remove('hidden');
                joinSpinner.classList.add('flex');
            });
        });
    </script>
</body>
</html>
