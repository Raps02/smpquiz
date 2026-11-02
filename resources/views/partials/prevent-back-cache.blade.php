@php
    $qmFallbackRoomCode = $room->code ?? $room->room_code ?? ($session->room_code ?? ($room_code ?? 'DEMO99'));
    $qmLeaveUrl = $exitUrl ?? route('game.leave', ['room_code' => $qmFallbackRoomCode ?: 'DEMO99']);
    $qmDashboardUrl = Auth::check() ? route('dashboard') : route('login');
@endphp
<script>
    (function () {
        var leaveUrl = @json($qmLeaveUrl);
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

            if (isGameOrSession) {
                window.location.replace(leaveUrl);
            } else if (isCatalogPage) {
                window.location.replace(dashboardUrl);
            } else {
                window.location.replace(window.location.href);
            }
            return true;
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
                    if (isGameOrSession) {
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
