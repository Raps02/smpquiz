@php
    $qmFallbackRoomCode = $room->code ?? $room->room_code ?? ($session->room_code ?? ($room_code ?? 'DEMO99'));
    $qmLeaveUrl = $exitUrl ?? route('game.leave', ['room_code' => $qmFallbackRoomCode ?: 'DEMO99']);
    $qmDashboardUrl = Auth::check() ? route('dashboard') : route('login');
    // Murid yang sudah terdaftar di ruangan ini: tombol Back / gestur kembali TIDAK mengeluarkan
    // murid dari permainan. Halaman tetap / dimuat ulang ke ruangan yang sama (bisa lanjut main).
    $qmResumeRoom = session('room_code');
    $qmResumeUrl = (! Auth::check()
        && session('participant_id')
        && $qmResumeRoom
        && $qmResumeRoom !== 'DEMO99'
        && request()->is('game/*')
        && ! request()->is('game/preview/*')
        && request()->route('room_code') === $qmResumeRoom)
        ? route('game.waiting', ['room_code' => $qmResumeRoom])
        : null;
@endphp
@include('partials.student-presence')
<script>
    (function () {
        var leaveUrl = @json($qmLeaveUrl);
        var resumeUrl = @json($qmResumeUrl);
        var dashboardUrl = @json($qmDashboardUrl);
        var pathname = window.location.pathname || '';

        var isGameOrSession = pathname.indexOf('/game/preview/') === 0
            || (pathname.indexOf('/game/') === 0 && pathname.indexOf('/game/leave') !== 0)
            || pathname.indexOf('/session/') === 0;
        var isCatalogPage = pathname.indexOf('/games') === 0;

        function hideDocumentImmediately() {
            if (document.documentElement) {
                document.documentElement.style.display = 'none';
                document.documentElement.style.visibility = 'hidden';
                document.documentElement.style.opacity = '0';
            }
        }

        function checkIsBackForward(event) {
            var navEntries = (window.performance && window.performance.getEntriesByType)
                ? window.performance.getEntriesByType('navigation')
                : [];
            return Boolean(
                (event && event.persisted)
                || (navEntries.length > 0 && navEntries[0].type === 'back_forward')
                || (window.performance && window.performance.navigation && window.performance.navigation.type === 2)
            );
        }

        function handleBackForwardRedirect(event) {
            if (!checkIsBackForward(event)) {
                return false;
            }

            hideDocumentImmediately();

            if (resumeUrl) {
                window.location.replace(resumeUrl);
            } else if (isGameOrSession) {
                window.location.replace(leaveUrl);
            } else if (isCatalogPage) {
                window.location.replace(dashboardUrl);
            } else {
                window.location.replace(window.location.href);
            }
            return true;
        }

        function showStayToast() {
            try {
                var el = document.getElementById('qmStayToast');
                if (!el) {
                    el = document.createElement('div');
                    el.id = 'qmStayToast';
                    el.setAttribute('role', 'status');
                    el.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:2147483000;max-width:min(92vw,420px);padding:10px 16px;border-radius:12px;background:rgba(15,23,42,.94);color:#f8fafc;font:600 14px/1.4 system-ui,-apple-system,sans-serif;text-align:center;box-shadow:0 10px 30px rgba(0,0,0,.35);pointer-events:none;transition:opacity .25s';
                    el.textContent = 'Kamu masih di dalam permainan. Gunakan tombol Keluar jika ingin keluar.';
                    (document.body || document.documentElement).appendChild(el);
                }
                el.style.opacity = '1';
                clearTimeout(el.__t);
                el.__t = setTimeout(function () { el.style.opacity = '0'; }, 2600);
            } catch (e) {}
        }

        // 1. Cek sinkron di <head> sebelum <body> di-render
        if (handleBackForwardRedirect(null)) {
            return;
        }

        // 2. Cek saat pageshow (termasuk restorasi bfcache)
        window.addEventListener('pageshow', function (event) {
            handleBackForwardRedirect(event);
        });

        // 3. Kunci riwayat browser (Back button trap)
        if (window.history && typeof window.history.pushState === 'function') {
            try {
                window.history.replaceState({ qmBase: 1 }, '', window.location.href);
                window.history.pushState({ qmGuard: 1 }, '', window.location.href);

                window.addEventListener('popstate', function (event) {
                    if (resumeUrl) {
                        // Tetap di permainan; cukup beri tahu murid cara keluar yang benar.
                        try {
                            window.history.pushState({ qmGuard: 1 }, '', window.location.href);
                        } catch (err) {}
                        showStayToast();
                    } else if (isGameOrSession) {
                        hideDocumentImmediately();
                        window.location.replace(leaveUrl);
                    } else if (isCatalogPage) {
                        hideDocumentImmediately();
                        window.location.replace(dashboardUrl);
                    } else {
                        try {
                            window.history.pushState({ qmGuard: 1 }, '', window.location.href);
                        } catch (err) {}
                    }
                });
            } catch (e) {}
        }

        // 4. Sematkan token navigasi sekali-pakai (_t) pada link ke games, demo games, dan session/koderoom
        document.addEventListener('click', function (event) {
            var link = event.target && event.target.closest ? event.target.closest('a[href]') : null;
            if (!link) return;
            if (link.target === '_blank' || link.hasAttribute('download')) return;

            var rawHref = link.getAttribute('href') || '';
            if (!rawHref || rawHref.charAt(0) === '#' || rawHref.indexOf('javascript:') === 0) return;

            try {
                var targetUrl = new URL(link.href, window.location.origin);
                if (targetUrl.origin !== window.location.origin) return;

                var p = targetUrl.pathname;
                var needsOneTimeToken = p.indexOf('/games') === 0
                    || p.indexOf('/game/preview/') === 0
                    || (p.indexOf('/game/') === 0 && p.indexOf('/game/leave') !== 0)
                    || p.indexOf('/session/') === 0;

                if (needsOneTimeToken) {
                    var token = Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
                    targetUrl.searchParams.set('_t', token);
                    link.href = targetUrl.toString();
                }
            } catch (e) {}
        }, true);
    })();
</script>
