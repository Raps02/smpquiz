{{--
    Sistem desain "Buku Tulis Sekolah" (terang) + "Tinta Malam" (gelap) — dipakai bersama semua halaman.
    Tema: mengikuti setelan perangkat, bisa diganti manual (disimpan di localStorage 'qm-theme').
    Warna disimpan sebagai triplet RGB agar Tailwind bisa memakai opacity (mis. bg-school/40).
--}}
<script>
    (function () {
        try {
            var saved = localStorage.getItem('qm-theme');
            var dark = saved ? saved === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
        } catch (e) {}
    })();
    window.qmTheme = {
        isDark: function () { return document.documentElement.classList.contains('dark'); },
        set: function (mode) {
            var dark = mode === 'dark';
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
            try { localStorage.setItem('qm-theme', mode); } catch (e) {}
            document.dispatchEvent(new CustomEvent('qm-theme-change', { detail: { dark: dark } }));
        },
        toggle: function () { this.set(this.isDark() ? 'light' : 'dark'); }
    };
    // Tombol ganti tema: elemen apa pun dengan atribut data-theme-toggle
    function qmSyncThemeLabels() {
        var dark = window.qmTheme.isDark();
        document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
            b.setAttribute('aria-label', dark ? 'Ganti ke mode terang' : 'Ganti ke mode gelap');
            b.setAttribute('aria-pressed', dark ? 'true' : 'false');
        });
    }
    document.addEventListener('click', function (e) {
        var btn = e.target.closest && e.target.closest('[data-theme-toggle]');
        if (!btn) return;
        e.preventDefault();
        window.qmTheme.toggle();
    });
    document.addEventListener('qm-theme-change', qmSyncThemeLabels);
    document.addEventListener('DOMContentLoaded', qmSyncThemeLabels);
    // Menu "Lainnya" (<details class="ui-menu">): tutup saat klik di luar, Esc, atau setelah memilih item
    document.addEventListener('click', function (e) {
        document.querySelectorAll('details.ui-menu[open]').forEach(function (menu) {
            if (!menu.contains(e.target) || (e.target.closest && e.target.closest('.ui-menu-item'))) menu.removeAttribute('open');
        });
    });
    // Menu di dalam wadah yang memotong isi (mis. tabel dengan overflow hidden/auto) akan terpotong
    // dan memunculkan scrollbar. Menu seperti itu ditandai .ui-menu-float: panelnya "fixed" sejak awal
    // (tidak memengaruhi ukuran wadah) lalu diletakkan tepat di samping tombolnya saat dibuka.
    // Area konten utama (<main>) yang memang bisa digulir tidak dihitung sebagai pemotong.
    function qmMenuIsClipped(menu) {
        for (var p = menu.parentElement; p && p !== document.body && p.tagName !== 'MAIN'; p = p.parentElement) {
            var cs = getComputedStyle(p);
            if (/(hidden|auto|scroll|clip)/.test(cs.overflowX + cs.overflowY)) return true;
        }
        return false;
    }
    function qmMarkFloatingMenus() {
        document.querySelectorAll('details.ui-menu:not(.ui-menu-float)').forEach(function (menu) {
            if (qmMenuIsClipped(menu)) menu.classList.add('ui-menu-float');
        });
    }
    document.addEventListener('DOMContentLoaded', qmMarkFloatingMenus);
    // Dropdown <select class="ui-select">: ganti panah bawaan dengan ikon yang berputar ke atas saat daftar terbuka.
    // Kelas tata letak (lebar, flex, margin) dipindah ke pembungkus agar tampilan tidak bergeser.
    var QM_CHEV = '<svg class="ui-select-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>';
    var QM_LAYOUT_CLASS = /^(?:[a-z0-9]+:)*(?:w-|min-w-|max-w-|flex-|shrink|grow|basis-|col-|row-|self-|justify-self-|order-|m[trblxy]?-|-m[trblxy]?-)/;
    var QM_HAS_OPEN = (function () { try { return CSS.supports('selector(:open)'); } catch (e) { return false; } })();
    function qmEnhanceSelect(sel) {
        if (sel.dataset.qmSelect || sel.multiple || sel.size > 1 || !sel.parentNode) return;
        sel.dataset.qmSelect = '1';
        var wrap = document.createElement('span');
        wrap.className = 'ui-select-wrap';
        Array.from(sel.classList).forEach(function (c) {
            if (QM_LAYOUT_CLASS.test(c)) { wrap.classList.add(c); sel.classList.remove(c); }
        });
        sel.parentNode.insertBefore(wrap, sel);
        wrap.appendChild(sel);
        wrap.insertAdjacentHTML('beforeend', QM_CHEV);
        if (QM_HAS_OPEN) return;   // browser modern: arah panah langsung mengikuti :open
        // Cadangan untuk browser tanpa :open — perkirakan status buka/tutup dari interaksi
        var setOpen = function (v) { wrap.classList.toggle('is-open', v); };
        sel.addEventListener('mousedown', function (e) { if (e.button === 0 && !sel.disabled) setOpen(!wrap.classList.contains('is-open')); });
        sel.addEventListener('click', function (e) { if (e.target && e.target.tagName === 'OPTION') setOpen(false); });
        sel.addEventListener('change', function () { setOpen(false); });
        sel.addEventListener('blur', function () { setOpen(false); });
        sel.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.key === 'Enter' || e.key === 'Tab') setOpen(false);
            else if (e.key === ' ' || e.key === 'F4' || (e.altKey && (e.key === 'ArrowDown' || e.key === 'ArrowUp'))) setOpen(true);
        });
    }
    function qmEnhanceSelects(root) {
        (root || document).querySelectorAll('select.ui-select').forEach(qmEnhanceSelect);
    }
    document.addEventListener('DOMContentLoaded', function () {
        qmEnhanceSelects();
        // Dropdown yang ditambahkan belakangan (mis. lewat JS) ikut diperbaiki
        new MutationObserver(function (list) {
            list.forEach(function (m) {
                m.addedNodes.forEach(function (n) {
                    if (n.nodeType !== 1) return;
                    if (n.matches && n.matches('select.ui-select')) qmEnhanceSelect(n); else if (n.querySelectorAll) qmEnhanceSelects(n);
                });
            });
        }).observe(document.body, {childList: true, subtree: true});
    });
    function qmPlaceFloatingMenu(menu) {
        var panel = menu.querySelector(':scope > .ui-menu-panel');
        var summary = menu.querySelector(':scope > summary');
        if (!panel || !summary) return;
        var r = summary.getBoundingClientRect();
        var h = panel.offsetHeight, gap = 6;
        var fitsBelow = r.bottom + gap + h <= window.innerHeight - 8;
        var fitsAbove = r.top - gap - h >= 8;
        // Hormati arah bawaan menu (.up = membuka ke atas) selama ruangnya cukup
        var openUp = panel.classList.contains('up') ? (fitsAbove || !fitsBelow) : (!fitsBelow && fitsAbove);
        panel.style.right = Math.max(8, window.innerWidth - r.right) + 'px';
        panel.style.top = Math.max(8, openUp ? r.top - gap - h : r.bottom + gap) + 'px';
        panel.style.transformOrigin = openUp ? 'bottom right' : 'top right';
        panel.classList.add('is-placed');
    }
    document.addEventListener('toggle', function (e) {
        var menu = e.target;
        if (!(menu instanceof HTMLDetailsElement) || !menu.classList.contains('ui-menu')) return;
        if (!menu.classList.contains('ui-menu-float') && qmMenuIsClipped(menu)) menu.classList.add('ui-menu-float');
        if (!menu.classList.contains('ui-menu-float')) return;
        var panel = menu.querySelector(':scope > .ui-menu-panel');
        if (!panel) return;
        if (menu.open) qmPlaceFloatingMenu(menu); else panel.classList.remove('is-placed');
    }, true);
    // Panel mengambang tidak ikut bergulir: tutup saat halaman/wadah digulir atau ukuran layar berubah
    function qmCloseFloatingMenus(e) {
        document.querySelectorAll('details.ui-menu-float[open]').forEach(function (menu) {
            var panel = menu.querySelector(':scope > .ui-menu-panel');
            if (!(e && e.target instanceof Node && panel && panel.contains(e.target))) menu.removeAttribute('open');
        });
    }
    window.addEventListener('scroll', qmCloseFloatingMenus, true);
    window.addEventListener('resize', qmCloseFloatingMenus);
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        document.querySelectorAll('details.ui-menu[open]').forEach(function (menu) {
            menu.removeAttribute('open');
            var s = menu.querySelector('summary'); if (s) s.focus();
        });
    });
    // Ikuti perubahan setelan perangkat selama pengguna belum memilih manual
    try {
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
            if (!localStorage.getItem('qm-theme')) {
                document.documentElement.classList.toggle('dark', e.matches);
                document.documentElement.style.colorScheme = e.matches ? 'dark' : 'light';
                document.dispatchEvent(new CustomEvent('qm-theme-change', { detail: { dark: e.matches } }));
            }
        });
    } catch (e) {}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
    :root {
        --c-paper: 250 250 247;        /* latar halaman (kertas) */
        --c-sheet: 255 255 255;        /* kartu / panel */
        --c-sheet-muted: 243 243 238;  /* hover / permukaan sekunder */
        --c-line: 227 226 220;         /* garis halus */
        --c-line-strong: 207 206 198;  /* garis input */
        --c-ink: 28 41 64;             /* teks utama (tinta biru tua) */
        --c-ink-2: 74 85 104;          /* teks sekunder */
        --c-ink-3: 107 114 128;        /* teks pelengkap */
        --c-green: 15 107 79;          /* hijau sekolah — aksi utama */
        --c-green-hover: 11 86 64;
        --c-green-tint: 231 242 236;
        --c-on-green: 255 255 255;     /* teks di atas tombol hijau */
        --c-green-solid: 15 107 79;    /* latar tombol utama */
        --c-green-solid-hover: 11 86 64;
        --c-marker: 232 168 0;         /* kuning stabilo — penanda penting saja */
        --c-marker-tint: 255 244 204;
        --c-danger: 180 35 24;
        --c-danger-tint: 253 236 234;
        --c-shadow: 28 41 64;

        --radius-sm: 6px;
        --radius-md: 10px;
        --radius-lg: 14px;
        --ease-out: cubic-bezier(0.23, 1, 0.32, 1);
    }

    /* Tinta Malam */
    html.dark {
        --c-paper: 19 22 21;           /* arang netral, sedikit hijau — bukan navy */
        --c-sheet: 27 31 30;
        --c-sheet-muted: 35 40 38;
        --c-line: 45 51 49;
        --c-line-strong: 64 72 69;
        --c-ink: 234 237 235;
        --c-ink-2: 172 180 176;
        --c-ink-3: 134 143 139;
        --c-green: 110 196 156;        /* hijau untuk teks & angka (kalem) */
        --c-green-hover: 134 208 173;
        --c-green-tint: 29 51 42;
        --c-on-green: 255 255 255;
        --c-green-solid: 28 124 90;    /* tombol utama: hijau tua seperti mode terang */
        --c-green-solid-hover: 34 140 102;
        --c-marker: 222 186 96;
        --c-marker-tint: 52 46 30;
        --c-danger: 234 124 114;
        --c-danger-tint: 56 34 32;
        --c-shadow: 0 0 0;
    }

    html { -webkit-text-size-adjust: 100%; }
    body { font-family: 'Figtree', system-ui, -apple-system, 'Segoe UI', sans-serif; color: rgb(var(--c-ink)); background: rgb(var(--c-paper)); }
    ::selection { background: rgb(var(--c-marker-tint)); color: rgb(var(--c-ink)); }

    .num, .tabular-nums { font-variant-numeric: tabular-nums; }
    .font-display { font-family: 'Bricolage Grotesque', 'Figtree', system-ui, sans-serif; font-optical-sizing: auto; letter-spacing: -0.02em; }

    .qm-header-title { opacity: 0; transform: translateY(6px); transition: opacity 180ms var(--ease-out), transform 180ms var(--ease-out); }
    .qm-header-title.is-visible { opacity: 1; transform: none; }

    /* Judul bagian dengan ikon kecil */
    .ui-section-title { display: flex; align-items: center; gap: .625rem; }
    .ui-section-icon { display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; width: 1.75rem; height: 1.75rem; border-radius: 8px; background: rgb(var(--c-green-tint)); color: rgb(var(--c-green)); }
    .ui-section-icon svg { width: 1rem; height: 1rem; }

    /* ---------- Kartu angka ringkasan ---------- */
    .ui-stat {
        display: flex; align-items: center; gap: .875rem; min-width: 0;
        padding: 1rem; border-radius: 18px;
        background: rgb(var(--c-sheet)); border: 1px solid rgb(var(--c-line));
    }
    @media (max-width: 639px) { .ui-stat { flex-direction: column; align-items: flex-start; gap: .75rem; } }
    @media (min-width: 640px) { .ui-stat { padding: 1.25rem; gap: 1rem; } }
    .ui-stat-icon {
        display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
        width: 2.75rem; height: 2.75rem; border-radius: 14px;
        background: var(--tone-bg); color: var(--tone-fg);
    }
    @media (min-width: 640px) { .ui-stat-icon { width: 3rem; height: 3rem; } }
    .ui-stat-label { font-size: .75rem; line-height: 1rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: rgb(var(--c-ink-3)); }
    .ui-stat-caption { font-size: .75rem; font-weight: 700; color: var(--tone-fg); max-width: 100%; }
    .tone-slate  { --tone-bg: rgb(var(--c-sheet-muted)); --tone-fg: rgb(var(--c-ink-2)); }
    .tone-green  { --tone-bg: rgb(var(--c-green-tint));  --tone-fg: rgb(var(--c-green)); }
    .tone-amber  { --tone-bg: rgb(var(--c-marker-tint)); --tone-fg: rgb(180 110 0); }
    .tone-red    { --tone-bg: rgb(var(--c-danger-tint)); --tone-fg: rgb(var(--c-danger)); }
    .tone-violet { --tone-bg: rgb(243 232 255); --tone-fg: rgb(126 34 206); }
    .tone-blue   { --tone-bg: rgb(224 236 255); --tone-fg: rgb(29 78 216); }
    html.dark .tone-amber  { --tone-fg: rgb(var(--c-marker)); }
    html.dark .tone-violet { --tone-bg: rgb(44 38 54);  --tone-fg: rgb(190 172 228); }
    html.dark .tone-blue   { --tone-bg: rgb(32 42 52);  --tone-fg: rgb(146 180 218); }

    /* ---------- Gerak halus ---------- */
    .ui-stat, .ui-lift { transition: transform 200ms var(--ease-out), box-shadow 200ms var(--ease-out), border-color 200ms var(--ease-out); }
    @media (hover: hover) {
        .ui-stat:hover, .ui-lift:hover { transform: translateY(-3px); box-shadow: 0 12px 24px -16px rgb(var(--c-shadow) / .35); border-color: rgb(var(--c-line-strong)); }
    }

    /* Baris tab bergaris bawah: membungkus, tanpa scroll */
    .ui-tabs { display: flex; flex-wrap: wrap; column-gap: .25rem; border-bottom: 1px solid rgb(var(--c-line)); }

    :where(a, button, input, select, textarea, summary, [tabindex]):focus-visible {
        outline: 2px solid rgb(var(--c-green));
        outline-offset: 2px;
        border-radius: var(--radius-sm);
    }

    /* ---------- Tombol ---------- */
    .ui-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
        min-height: 44px; padding: .625rem 1rem;
        font: 600 .875rem/1.25rem 'Figtree', system-ui, sans-serif;
        border-radius: var(--radius-md); border: 1px solid transparent;
        cursor: pointer; user-select: none; white-space: nowrap; text-decoration: none;
        transition: background-color 140ms var(--ease-out), border-color 140ms var(--ease-out), color 140ms var(--ease-out), transform 260ms cubic-bezier(.34, 1.56, .64, 1);
    }
    .ui-btn:active { transform: scale(0.96); transition-duration: 60ms; }
    .ui-btn:disabled, .ui-btn[aria-disabled="true"] { opacity: .5; cursor: not-allowed; pointer-events: none; }
    .ui-btn-primary { background: rgb(var(--c-green-solid)); color: rgb(var(--c-on-green)); }
    .ui-btn-primary:hover { background: rgb(var(--c-green-solid-hover)); }
    .ui-btn-secondary { background: rgb(var(--c-sheet)); color: rgb(var(--c-ink)); border-color: rgb(var(--c-line-strong)); }
    .ui-btn-secondary:hover { background: rgb(var(--c-sheet-muted)); }
    .ui-btn-ghost { background: transparent; color: rgb(var(--c-ink-2)); }
    .ui-btn-ghost:hover { background: rgb(var(--c-sheet-muted)); color: rgb(var(--c-ink)); }
    .ui-btn-danger { background: rgb(var(--c-sheet)); color: rgb(var(--c-danger)); border-color: rgb(var(--c-danger) / .35); }
    .ui-btn-danger:hover { background: rgb(var(--c-danger-tint)); }
    .ui-btn-sm { min-height: 36px; padding: .375rem .75rem; font-size: .8125rem; border-radius: var(--radius-sm); }
    .ui-btn-icon { min-width: 44px; padding: .5rem; }

    /* ---------- Form ---------- */
    .ui-label { display: block; margin-bottom: .375rem; font-size: .8125rem; font-weight: 600; color: rgb(var(--c-ink)); }
    .ui-hint { margin-top: .375rem; font-size: .75rem; color: rgb(var(--c-ink-3)); }
    .ui-input, .ui-select, .ui-textarea {
        width: 100%; min-height: 44px; padding: .625rem .75rem;
        font: 500 .875rem/1.25rem 'Figtree', system-ui, sans-serif; color: rgb(var(--c-ink));
        background: rgb(var(--c-sheet)); border: 1px solid rgb(var(--c-line-strong)); border-radius: var(--radius-md);
        transition: border-color 140ms var(--ease-out), box-shadow 140ms var(--ease-out);
    }
    .ui-textarea { min-height: 96px; line-height: 1.5; }
    .ui-input::placeholder, .ui-textarea::placeholder { color: rgb(var(--c-ink-3)); }
    .ui-input:focus, .ui-select:focus, .ui-textarea:focus { outline: none; border-color: rgb(var(--c-green)); box-shadow: 0 0 0 3px rgb(var(--c-green-tint)); }
    .ui-select:invalid { color: rgb(var(--c-ink-3)); }
    .ui-select option { color: rgb(var(--c-ink)); background: rgb(var(--c-sheet)); }
    /* Panah dropdown sendiri (panah bawaan browser tidak bisa berputar). Tanpa JS: panah statis di latar;
       dengan JS: <select> dibungkus .ui-select-wrap + ikon .ui-select-chev yang berputar ke atas saat terbuka. */
    .ui-select:not([multiple]):not([size]) {
        -webkit-appearance: none; appearance: none; padding-right: 2.5rem;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%238a919c' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right .75rem center; background-size: 1rem 1rem;
    }
    .ui-select-wrap { position: relative; display: block; }
    .ui-select-wrap:has(> select.hidden) { display: none; }
    .ui-select-wrap > .ui-select:not([multiple]):not([size]) { background-image: none; }
    .ui-select-chev {
        position: absolute; right: .75rem; top: 50%; width: 1rem; height: 1rem; margin-top: -.5rem;
        pointer-events: none; color: rgb(var(--c-ink-3)); transform-box: fill-box; transform-origin: center;
        transition: transform 200ms var(--ease-out), color 140ms var(--ease-out);
    }
    .ui-select-wrap:focus-within .ui-select-chev { color: rgb(var(--c-green)); }
    .ui-select-wrap.is-open .ui-select-chev { transform: rotate(180deg); }
    @supports selector(:open) {
        .ui-select-wrap:has(> select:open) .ui-select-chev { transform: rotate(180deg); }
    }
    .ui-select-wrap > select:disabled ~ .ui-select-chev { opacity: .5; }
    @media (prefers-reduced-motion: reduce) { .ui-select-chev { transition: none; } }

    /* ---------- Permukaan ---------- */
    .ui-card { background: rgb(var(--c-sheet)); border: 1px solid rgb(var(--c-line)); border-radius: var(--radius-lg); }
    .ui-divider { border-top: 1px solid rgb(var(--c-line)); }
    .ui-badge { display: inline-flex; align-items: center; gap: .375rem; padding: .125rem .5rem; font-size: .75rem; font-weight: 600; border-radius: 999px; background: rgb(var(--c-sheet-muted)); color: rgb(var(--c-ink-2)); }
    .ui-badge-green { background: rgb(var(--c-green-tint)); color: rgb(var(--c-green)); }
    .ui-badge-marker { background: rgb(var(--c-marker-tint)); color: rgb(var(--c-ink)); }
    .ui-badge-danger { background: rgb(var(--c-danger-tint)); color: rgb(var(--c-danger)); }

    /* ---------- Menu "Lainnya" (pola 1 aksi utama + menu) ---------- */
    .ui-menu { position: relative; display: inline-block; }
    .ui-menu > summary { list-style: none; }
    .ui-menu > summary::-webkit-details-marker { display: none; }
    .ui-menu-panel {
        position: absolute; right: 0; top: calc(100% + 6px); z-index: 60; min-width: 220px; padding: .375rem;
        background: rgb(var(--c-sheet)); border: 1px solid rgb(var(--c-line)); border-radius: var(--radius-md);
        box-shadow: 0 12px 32px rgb(var(--c-shadow) / .14); transform-origin: top right;
    }
    .ui-menu-panel.up { top: auto; bottom: calc(100% + 6px); transform-origin: bottom right; }
    /* Menu di dalam wadah yang memotong isi: panel diletakkan JS di atas semua elemen */
    .ui-menu-float > .ui-menu-panel { position: fixed; top: 0; right: 0; bottom: auto; left: auto; visibility: hidden; z-index: 70; }
    .ui-menu-float > .ui-menu-panel.is-placed { visibility: visible; }
    .ui-menu-item {
        display: flex; width: 100%; align-items: center; min-height: 40px; padding: .5rem .75rem;
        font: 500 .875rem/1.25rem 'Figtree', system-ui, sans-serif; color: rgb(var(--c-ink)); text-align: left;
        border-radius: var(--radius-sm); background: transparent; border: 0; cursor: pointer; text-decoration: none;
    }
    .ui-menu-item:hover { background: rgb(var(--c-sheet-muted)); }
    .ui-menu-item.is-danger { color: rgb(var(--c-danger)); }
    .ui-menu-item[disabled], .ui-menu-item[aria-disabled="true"] { opacity: .5; cursor: not-allowed; }

    /* Ikon tema: matahari saat gelap, bulan saat terang */
    .qm-theme-sun { display: none; }
    html.dark .qm-theme-sun { display: inline-flex; }
    html.dark .qm-theme-moon { display: none; }

    @media (prefers-reduced-motion: reduce) {
        *, ::before, ::after { animation-duration: .01ms !important; animation-iteration-count: 1 !important; transition-duration: .01ms !important; scroll-behavior: auto !important; }
    }
</style>
