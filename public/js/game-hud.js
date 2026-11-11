/* =====================================================================
 * HUD bersama semua game QuizMaster (lihat resources/views/game/partials/hud.blade.php).
 * Game tidak perlu diubah logikanya: HUD menyalin teks dari elemen HUD lama milik game
 * (MutationObserver), meneruskan klik tombol ke tombol asli, dan memindahkan elemen
 * tambahan ke lembar "Lainnya" saat layar sempit.
 * ===================================================================== */
(function () {
    'use strict';

    var ICONS = {
        exit: '<path d="M10 17l-5-5 5-5"/><path d="M5 12h12"/><path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/>',
        more: '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
        volume: '<path d="M11 5L6 9H3v6h3l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7"/><path d="M18.5 5.5a9 9 0 0 1 0 13"/>',
        maximize: '<path d="M8 3H5a2 2 0 0 0-2 2v3"/><path d="M21 8V5a2 2 0 0 0-2-2h-3"/><path d="M3 16v3a2 2 0 0 0 2 2h3"/><path d="M16 21h3a2 2 0 0 0 2-2v-3"/>',
        trophy: '<path d="M8 21h8"/><path d="M12 17v4"/><path d="M7 4h10v5a5 5 0 0 1-10 0V4z"/><path d="M17 5h3v2a3 3 0 0 1-3 3"/><path d="M7 5H4v2a3 3 0 0 0 3 3"/>',
        chat: '<path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1.1-4.6A8 8 0 1 1 21 12z"/>',
        map: '<path d="M9 4L3 6v14l6-2 6 2 6-2V4l-6 2-6-2z"/><path d="M9 4v14"/><path d="M15 6v14"/>',
        help: '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.6.3-1 .9-1 1.6v.6"/><circle cx="12" cy="17" r=".6"/>',
        users: '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M21.5 20a6.5 6.5 0 0 0-4-6"/>',
        eye: '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        refresh: '<path d="M20 11a8 8 0 1 0-2.3 5.7"/><path d="M20 4v7h-7"/>',
        lightbulb: '<path d="M9 18h6"/><path d="M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/>',
        swap: '<path d="M7 7h13l-3-3"/><path d="M17 17H4l3 3"/>',
        settings: '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        question: '<rect x="3" y="4" width="18" height="16" rx="3"/><path d="M10 9.5a2 2 0 1 1 2.8 1.8c-.5.2-.8.7-.8 1.2v.5"/><circle cx="12" cy="16" r=".6"/>'
    };

    function svg(name) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + (ICONS[name] || ICONS.more) + '</svg>';
    }

    function textOf(el) {
        return el ? (el.textContent || '').replace(/\s+/g, ' ').trim() : '';
    }

    function all(selectors) {
        var out = [];
        (selectors || []).forEach(function (sel) {
            try { document.querySelectorAll(sel).forEach(function (el) { if (out.indexOf(el) < 0) out.push(el); }); } catch (e) { /* selektor tidak valid: abaikan */ }
        });
        return out;
    }

    function makeButton(def) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'qm-hud__btn' + (def.text ? '' : ' qm-hud__btn--icon');
        b.setAttribute('aria-label', def.label);
        b.title = def.label;
        b.innerHTML = svg(def.icon) + (def.text ? '<span></span>' : '');
        if (def.text) b.querySelector('span').textContent = def.label;
        b.addEventListener('click', function () {
            var target = def.target ? document.querySelector(def.target) : null;
            if (target) target.click();
            if (typeof def.onClick === 'function') def.onClick();
        });
        return b;
    }

    var QMHud = {
        config: null,
        moved: [],

        init: function (cfg) {
            this.config = cfg || {};
            document.body.classList.add('has-qm-hud');

            // 1. Sembunyikan HUD lama milik game (lewat CSS, agar berlaku juga untuk elemen yang dibuat belakangan)
            var css = '';
            if ((cfg.hide || []).length) css += cfg.hide.join(',\n') + ' { display: none !important; }\n';
            // belowHud: elemen game yang melayang di atas ditaruh tepat di bawah HUD
            if ((cfg.belowHud || []).length) css += cfg.belowHud.join(',\n') + ' { top: calc(var(--qm-hud-h) + 8px) !important; }\n';
            if (css) {
                var st = document.createElement('style');
                st.textContent = css;
                document.head.appendChild(st);
            }

            // 2. Tombol keluar → modal konfirmasi bersama (game-back-button)
            var exit = document.getElementById('qmHudExit');
            if (exit) {
                exit.addEventListener('click', function () {
                    var open = document.getElementById('qmBtnOpenExitModal');
                    if (open) open.click();
                });
            }

            // 3. Statistik: salin teks dari elemen asli game
            var stats = document.getElementById('qmHudStats');
            (cfg.stats || []).forEach(function (s) {
                var box = document.createElement('div');
                box.className = 'qm-hud__stat';
                box.innerHTML = '<small></small><b>' + '' + '</b>';
                box.querySelector('small').textContent = s.label;
                var val = box.querySelector('b');
                val.textContent = s.value || '–';
                stats.appendChild(box);
                QMHud.watch(s.source, function (txt) {
                    // number: ambil angkanya saja ("12 Poin" → "12", "Ronde 3 / 10" → "3 / 10")
                    if (s.strip && txt) txt = txt.replace(new RegExp(s.strip, 'i'), '').trim();
                    if (s.number && txt) {
                        var m = txt.match(/-?\d+(?:[.,]\d+)?(?:\s*\/\s*\d+)?/);
                        if (m) txt = m[0].replace(/\s+/g, ' ');
                    }
                    val.textContent = txt || s.value || '–';
                });
            });

            // 4. Info kecil di bawah nama (mis. tim / PIN), juga bisa disalin dari elemen game
            var sub = document.getElementById('qmHudSub');
            if (cfg.subSource) QMHud.watch(cfg.subSource, function (txt) { if (txt) sub.textContent = txt; });

            // 5. Tombol ikon kanan (meneruskan klik ke tombol asli game)
            var right = document.getElementById('qmHudRight');
            var moreBtn = document.getElementById('qmHudMore');
            var sheetActions = document.getElementById('qmHudSheetActions');
            (cfg.buttons || []).forEach(function (def) {
                if (def.target && !document.querySelector(def.target)) return;  // tombol asli tidak ada di halaman ini
                right.insertBefore(makeButton(def), moreBtn);
                sheetActions.appendChild(makeButton(Object.assign({}, def, { text: true })));
            });

            // 6. Lembar "Lainnya"
            var sheet = document.getElementById('qmHudSheet');
            moreBtn.addEventListener('click', function () { sheet.classList.add('is-open'); });
            document.getElementById('qmHudSheetClose').addEventListener('click', function () { sheet.classList.remove('is-open'); });
            sheet.addEventListener('click', function (e) { if (e.target === sheet) sheet.classList.remove('is-open'); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') sheet.classList.remove('is-open'); });

            var mq = window.matchMedia('(max-width: 640px)');
            var apply = function () { QMHud.layout(mq.matches); };
            if (mq.addEventListener) mq.addEventListener('change', apply); else mq.addListener(apply);
            apply();
            // Sebagian game membangun HUD-nya setelah halaman dimuat: ulangi pemindahan beberapa detik pertama.
            var retries = 0;
            var again = setInterval(function () { apply(); if (++retries >= 24) clearInterval(again); }, 500);
            window.addEventListener('resize', QMHud.measure);
            setTimeout(QMHud.measure, 300);
            this.watchOverlays();
        },

        /**
         * Popup layar penuh milik game (soal, hasil, konfirmasi) harus berada DI ATAS HUD.
         * HUD memakai z-index sangat tinggi agar selalu terlihat saat bermain, sehingga di layar
         * pendek (monitor resolusi kecil / di-zoom) bagian atas kotak soal tertutup HUD.
         * Penjaga ini mendeteksi lapisan latar popup lalu menurunkan HUD tepat di bawahnya.
         */
        watchOverlays: function () {
            var hud = document.getElementById('qmHud');
            var sheet = document.getElementById('qmHudSheet');
            if (!hud) return;
            var POINTS = [[0.5, 0.5], [0.5, 0.2], [0.25, 0.8], [0.75, 0.8]];

            function alphaOf(color) {
                var m = /rgba?\(([^)]+)\)/.exec(color || '');
                if (!m) return 0;
                var p = m[1].split(/[\s,\/]+/).filter(Boolean);
                return p.length > 3 ? parseFloat(p[3]) : 1;
            }
            function isOverlay(el) {
                if (!el || el.nodeType !== 1 || el === document.body || el === document.documentElement) return false;
                if (el === hud || el === sheet || hud.contains(el) || (sheet && sheet.contains(el))) return false;
                if (el.tagName === 'CANVAS' || el.tagName === 'VIDEO') return false;
                var s = window.getComputedStyle(el);
                if (s.position !== 'fixed') return false;
                var r = el.getBoundingClientRect();
                if (r.width < window.innerWidth * 0.85 || r.height < window.innerHeight * 0.85) return false;
                return alphaOf(s.backgroundColor) >= 0.15 || (s.backdropFilter && s.backdropFilter !== 'none') || (s.webkitBackdropFilter && s.webkitBackdropFilter !== 'none');
            }
            function findOverlay() {
                for (var i = 0; i < POINTS.length; i++) {
                    var el = document.elementFromPoint(window.innerWidth * POINTS[i][0], window.innerHeight * POINTS[i][1]);
                    for (var e = el; e && e !== document.body; e = e.parentElement) {
                        if (isOverlay(e)) return e;
                    }
                }
                return null;
            }
            /** z-index efektif di tingkat dokumen = z-index leluhur terluar yang membentuk stacking context. */
            function rootZ(el) {
                var z = null;
                for (var e = el; e && e !== document.body; e = e.parentElement) {
                    var s = window.getComputedStyle(e);
                    if (s.zIndex !== 'auto' && s.position !== 'static') z = parseInt(s.zIndex, 10);
                }
                return isNaN(z) || z === null ? 0 : z;
            }

            var lowered = false;
            setInterval(function () {
                var ov = findOverlay();
                if (ov) {
                    var z = String(Math.max(0, rootZ(ov) - 1));
                    if (hud.style.zIndex !== z) hud.style.zIndex = z;
                    if (!lowered) { lowered = true; document.body.classList.add('qm-overlay-open'); }
                } else if (lowered) {
                    lowered = false;
                    hud.style.zIndex = '';
                    document.body.classList.remove('qm-overlay-open');
                }
            }, 250);
        },

        /** Panggil cb setiap teks elemen sumber berubah. */
        watch: function (selector, cb) {
            var tries = 0;
            var hook = function () {
                var el = selector ? document.querySelector(selector) : null;
                if (!el) { if (tries++ < 40) setTimeout(hook, 250); return; }
                cb(textOf(el));
                new MutationObserver(function () { cb(textOf(el)); })
                    .observe(el, { childList: true, characterData: true, subtree: true });
            };
            hook();
        },

        /** HP: pindahkan elemen tambahan ke lembar "Lainnya"; layar lebar: kembalikan ke tempat semula. */
        layout: function (narrow) {
            var cfg = this.config;
            var slot = document.getElementById('qmHudSheetSlot');
            var targets = all((cfg.moreAlways || []).concat(narrow ? (cfg.more || []).concat(['#hostGameHudBar']) : []));

            // kembalikan yang tidak lagi perlu dipindah
            this.moved = this.moved.filter(function (m) {
                if (targets.indexOf(m.el) >= 0) return true;
                if (m.next && m.next.parentNode === m.parent) m.parent.insertBefore(m.el, m.next); else m.parent.appendChild(m.el);
                m.el.removeAttribute('data-qm-hud-moved');
                return false;
            });
            var self = this;
            targets.forEach(function (el) {
                if (el.hasAttribute('data-qm-hud-moved')) return;
                self.moved.push({ el: el, parent: el.parentNode, next: el.nextSibling });
                el.setAttribute('data-qm-hud-moved', '');
                slot.appendChild(el);
            });

            // Kontrol guru (host-game-controls): di layar lebar menyatu ke kanan HUD, di HP masuk "Lainnya".
            var host = document.getElementById('hostGameHudBar');
            if (host && !narrow && !host.hasAttribute('data-qm-hud-moved')) {
                var right = document.getElementById('qmHudRight');
                if (host.parentNode !== right) right.insertBefore(host, right.firstChild);
                host.setAttribute('data-qm-hud-inline', '');
            } else if (host && narrow) {
                host.removeAttribute('data-qm-hud-inline');
            }

            // ⋯ tampil bila lembar punya isi: elemen yang dipindah, atau (di HP) tombol ikon yang disembunyikan.
            var actions = document.getElementById('qmHudSheetActions').children.length;
            var show = slot.children.length > 0 || (narrow && actions > 0);
            document.getElementById('qmHudMore').style.display = show ? 'inline-flex' : 'none';
            document.getElementById('qmHudSheetActions').style.display = narrow ? '' : 'none';
            this.measure();
        },

        /** Tinggi HUD → CSS var --qm-hud-h (dipakai game untuk memberi jarak di bawah HUD). */
        measure: function () {
            var hud = document.getElementById('qmHud');
            if (!hud) return;
            var bottom = 0;
            hud.querySelectorAll('.qm-hud__group, .qm-hud__stats').forEach(function (el) {
                var r = el.getBoundingClientRect();
                if (r.height) bottom = Math.max(bottom, r.bottom);
            });
            document.documentElement.style.setProperty('--qm-hud-h', Math.ceil(bottom + 4) + 'px');
        },

        /** Untuk game yang ingin mengisi statistik langsung dari JS. */
        setSub: function (text) { var s = document.getElementById('qmHudSub'); if (s) s.textContent = text || ''; }
    };

    window.QMHud = QMHud;

    function boot() {
        var cfgEl = document.getElementById('qmHudConfig');
        if (!cfgEl) return;
        try { QMHud.init(JSON.parse(cfgEl.textContent || '{}')); } catch (e) { if (window.console) console.warn('QMHud:', e); }
    }
    // Markup HUD sudah ada sebelum skrip ini, jadi langsung jalan; elemen game yang dibuat belakangan
    // ditangani oleh pengulangan di init().
    boot();
})();
