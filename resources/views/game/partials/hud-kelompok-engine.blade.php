{{-- HUD bersama untuk 5 game kelompok bermesin MV (Arena, Labirin Kelompok, Rebut, Kata, Estafet). --}}
@include('game.partials.hud', ['hud' => [
    'name' => $pName ?? $playerName ?? 'Pemain',
    'subSource' => '#hTeam',
    'stats' => [
        ['label' => 'Waktu', 'source' => '#hTimer', 'value' => '0:00'],
        ['label' => 'Status', 'source' => '#hInfo'],
    ],
    'buttons' => [
        ['icon' => 'chat', 'label' => 'Chat & emote', 'target' => '#bChat'],
        ['icon' => 'volume', 'label' => 'Suara', 'target' => '#bSound'],
        ['icon' => 'maximize', 'label' => 'Layar penuh', 'target' => '#bFs'],
    ],
    'hide' => ['#hud .h-tl', '#hud .h-tc', '#hud .h-tr .btns'],
    'more' => ['#hBoard', '#hud .h-br', '#hChat', '#hEmote'],
]])
