/**
 * Bantuan bermain bersama (dipakai beberapa game):
 *
 * QMTurnPopup  – popup giliran di game bergiliran (Kuis Turnamen Tim, Tarik Tambang):
 *                "Sekarang waktunya kamu menjawab!" atau "Temanmu <nama> sedang berpikir untuk menjawab…".
 * QMWrongLock  – setelah jawaban SALAH, pilihan jawaban soal berikutnya terkunci beberapa detik
 *                (hitung mundur) agar murid membaca soal dulu, bukan menebak asal-asalan.
 */
(function (global) {
    'use strict';

    var STYLE_ID = 'qm-play-aids-style';
    function ensureStyle() {
        if (document.getElementById(STYLE_ID)) return;
        var st = document.createElement('style');
        st.id = STYLE_ID;
        st.textContent = [
            '.qm-turn-pop{position:fixed;left:50%;top:22%;z-index:2147482000;transform:translate(-50%,-12px) scale(.96);opacity:0;',
            'transition:opacity .22s ease,transform .22s ease;pointer-events:none;width:min(92vw,440px);padding:18px 22px;border-radius:20px;',
            'text-align:center;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#fff;box-shadow:0 24px 60px rgba(0,0,0,.45)}',
            '.qm-turn-pop.show{opacity:1;transform:translate(-50%,0) scale(1)}',
            '.qm-turn-pop.mine{background:linear-gradient(135deg,#f59e0b,#ea580c);border:3px solid #fde68a}',
            '.qm-turn-pop.wait{background:rgba(15,23,42,.95);border:2px solid #64748b}',
            '.qm-turn-pop .ic{font-size:40px;line-height:1}',
            '.qm-turn-pop .tt{margin-top:8px;font-size:22px;font-weight:900;letter-spacing:.01em}',
            '.qm-turn-pop .st{margin-top:4px;font-size:15px;font-weight:600;opacity:.92}',
            '.qm-turn-pop .dots span{display:inline-block;animation:qmDot 1.2s infinite}',
            '.qm-turn-pop .dots span:nth-child(2){animation-delay:.2s}.qm-turn-pop .dots span:nth-child(3){animation-delay:.4s}',
            '@keyframes qmDot{0%,60%,100%{opacity:.2}30%{opacity:1}}',
            '.qm-wrong-lock{position:absolute;inset:0;z-index:40;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;',
            'border-radius:16px;background:rgba(15,23,42,.88);backdrop-filter:blur(2px);color:#fde68a;text-align:center;padding:8px;',
            'font-family:system-ui,-apple-system,"Segoe UI",sans-serif;cursor:not-allowed}',
            '.qm-wrong-lock b{font-size:28px;line-height:1;color:#fff}',
            '.qm-wrong-lock span{font-size:14px;font-weight:700;max-width:34em}',
            '@media (prefers-reduced-motion: reduce){.qm-turn-pop{transition:none}.qm-turn-pop .dots span{animation:none}}'
        ].join('');
        document.head.appendChild(st);
    }

    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    var QMTurnPopup = {
        _el: null,
        _timer: null,
        _lastKey: null,

        /**
         * @param {boolean} isMine  giliran pemain ini?
         * @param {string}  name    nama teman yang sedang giliran (bila bukan giliran sendiri)
         * @param {string}  key     penanda giliran (mis. nomor soal); popup hanya muncul bila giliran berganti
         */
        show: function (isMine, name, key) {
            var k = (isMine ? 'me' : 'other:' + name) + '|' + (key == null ? '' : key);
            if (k === this._lastKey) return;
            this._lastKey = k;
            ensureStyle();
            if (!this._el) {
                this._el = document.createElement('div');
                this._el.setAttribute('role', 'status');
                this._el.setAttribute('aria-live', 'assertive');
                document.body.appendChild(this._el);
            }
            var el = this._el;
            el.className = 'qm-turn-pop ' + (isMine ? 'mine' : 'wait');
            el.innerHTML = isMine
                ? '<div class="ic">🎯</div><div class="tt">Sekarang waktunya kamu menjawab!</div><div class="st">Baca soal dengan teliti, lalu pilih jawaban untuk kelompokmu.</div>'
                : '<div class="ic">🤔</div><div class="tt">Temanmu ' + esc(name || 'satu kelompok') + '</div><div class="st">sedang berpikir untuk menjawab<span class="dots"><span>.</span><span>.</span><span>.</span></span></div>';
            void el.offsetWidth;
            el.classList.add('show');
            clearTimeout(this._timer);
            this._timer = setTimeout(function () { el.classList.remove('show'); }, isMine ? 2600 : 2200);
        },

        reset: function () { this._lastKey = null; }
    };

    var QMWrongLock = {
        SECONDS: 3,

        /**
         * Kunci pilihan jawaban di dalam `container` selama `seconds` detik dengan hitung mundur.
         * @returns {Promise<void>} selesai saat kunci dibuka
         */
        lock: function (container, seconds, message) {
            if (!container) return Promise.resolve();
            ensureStyle();
            seconds = Math.max(1, Math.round(seconds || this.SECONDS));
            var host = container;
            if (window.getComputedStyle(host).position === 'static') host.style.position = 'relative';
            var prev = host.querySelector(':scope > .qm-wrong-lock');
            if (prev) prev.remove();

            var buttons = Array.prototype.slice.call(host.querySelectorAll('button')).filter(function (b) { return !b.disabled; });
            buttons.forEach(function (b) { b.disabled = true; b.dataset.qmLocked = '1'; });

            var ov = document.createElement('div');
            ov.className = 'qm-wrong-lock';
            ov.setAttribute('role', 'status');
            ov.innerHTML = '<b>' + seconds + '</b><span>' + esc(message || 'Jawaban sebelumnya salah. Baca soal ini dengan teliti dulu…') + '</span>';
            host.appendChild(ov);

            return new Promise(function (resolve) {
                var left = seconds;
                var t = setInterval(function () {
                    left--;
                    if (left > 0) { ov.querySelector('b').textContent = left; return; }
                    clearInterval(t);
                    ov.remove();
                    buttons.forEach(function (b) {
                        if (b.dataset.qmLocked === '1' && b.isConnected) { b.disabled = false; delete b.dataset.qmLocked; }
                    });
                    resolve();
                }, 1000);
            });
        }
    };

    global.QMTurnPopup = QMTurnPopup;
    global.QMWrongLock = QMWrongLock;
})(window);
