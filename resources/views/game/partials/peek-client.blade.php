{{-- Klien "Intip 1 Siswa" untuk Layar Monitor Guru (hanya dimuat untuk murid di sesi asli). --}}
@php
    $peekRoomCode = $room->code ?? $room->room_code ?? null;
    $peekParticipantId = session('participant_id');
@endphp
@if(empty($isHost) && $peekParticipantId && $peekRoomCode && $peekRoomCode !== 'DEMO99')
<script src="{{ asset('js/peek-client.js') }}?v={{ filemtime(public_path('js/peek-client.js')) }}"></script>
<script>
    (function () {
        var start = function () {
            new PeekClient({
                roomCode: @json((string) $peekRoomCode),
                csrf: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                participantId: @json((int) $peekParticipantId)
            }).start();
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
        else start();
    })();
</script>
@endif
