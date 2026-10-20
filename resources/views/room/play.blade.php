@if(in_array(($gameMode ?? $session->mode ?? 'individu'), ['pvp_kelompok', 'kelompok']))
    @include('room.kuis-kelompok')
@else
    @include('room.kuis-individu')
@endif
