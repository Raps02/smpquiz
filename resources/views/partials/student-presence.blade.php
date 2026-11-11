{{--
    Heartbeat online/offline murid untuk layar guru (lobi & monitor).
    - Kirim "aku masih di ruangan" tiap 8 detik dan saat tab kembali terlihat.
    - Saat halaman ditutup / browser ditutup / pindah halaman: kirim sinyal keluar (sendBeacon);
      guru melihat murid offline beberapa detik kemudian bila tidak kembali.
    Hanya aktif untuk murid terdaftar di halaman ruangannya (bukan guru, bukan demo).
--}}
@php
    $qmPresenceRoom = session('room_code');
    $qmPresenceActive = ! Auth::check()
        && session('participant_id')
        && $qmPresenceRoom
        && $qmPresenceRoom !== 'DEMO99'
        && request()->is('game/*')
        && ! request()->is('game/preview/*')
        && request()->route('room_code') === $qmPresenceRoom;
@endphp
@if($qmPresenceActive)
<script>
    (function () {
        if (window.__qmPresence) return;
        window.__qmPresence = true;

        var url = @json(route('game.presence', ['room_code' => $qmPresenceRoom]));
        var token = @json(csrf_token());
        var timer = null;

        function beat() {
            try {
                fetch(url, { credentials: 'same-origin', cache: 'no-store', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .catch(function () {});
            } catch (e) {}
        }

        function start() {
            if (timer) clearInterval(timer);
            beat();
            timer = setInterval(beat, 8000);
        }

        function leaving() {
            try {
                if (navigator.sendBeacon) {
                    var fd = new FormData();
                    fd.append('_token', token);
                    fd.append('state', 'leaving');
                    navigator.sendBeacon(url, fd);
                }
            } catch (e) {}
        }

        // Jeda singkat: sinyal "keluar" dari halaman sebelumnya (mis. ruang tunggu) tiba lebih dulu.
        setTimeout(start, 1200);
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') start();
        });
        window.addEventListener('pageshow', function (e) { if (e.persisted) start(); });
        window.addEventListener('pagehide', leaving);
    })();
</script>
@endif
