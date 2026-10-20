<?php

use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * Presence Channel untuk 5 Game Kelompok Metaverse:
 * - Arena Zona Kelompok
 * - Labirin Kelompok
 * - Rebut Wilayah
 * - Kepingan Kata
 * - Estafet Kata
 */
Broadcast::channel('mv.{roomCode}', function ($user, string $roomCode) {
    if (! $user) {
        return false;
    }

    if ($user instanceof User) {
        return [
            'id' => 'host-'.$user->id,
            'name' => $user->name,
            'role' => 'host',
            'team' => 0,
        ];
    }

    if ($user instanceof SessionParticipant) {
        return [
            'id' => (string) $user->id,
            'name' => $user->student_name,
            'role' => 'student',
            'team' => (int) ($user->team ?? 0),
            'avatar' => $user->avatar ?? 'siswa_putra_1',
            'score' => (int) $user->score,
        ];
    }

    return false;
});

/**
 * Presence Channel untuk Game Real-time Individu:
 * - Labirin (Individu)
 * - Among Us (Raid Battle)
 * - Taman Bermain
 */
Broadcast::channel('game.{roomCode}', function ($user, string $roomCode) {
    if (! $user) {
        return false;
    }

    if ($user instanceof User) {
        return [
            'id' => 'host-'.$user->id,
            'name' => $user->name,
            'role' => 'host',
            'team' => 0,
        ];
    }

    if ($user instanceof SessionParticipant) {
        return [
            'id' => (string) $user->id,
            'name' => $user->student_name,
            'role' => 'student',
            'team' => (int) ($user->team ?? 1),
            'avatar' => $user->avatar ?? 'siswa_putra_1',
            'score' => (int) $user->score,
        ];
    }

    return false;
});

/**
 * Presence Channel untuk Battle Tarik Tambang Kelompok:
 */
Broadcast::channel('tug-of-war.{roomCode}', function ($user, string $roomCode) {
    if (! $user) {
        return false;
    }

    if ($user instanceof User) {
        return [
            'id' => 'host-'.$user->id,
            'name' => $user->name,
            'role' => 'host',
            'team' => 0,
        ];
    }

    if ($user instanceof SessionParticipant) {
        return [
            'id' => (string) $user->id,
            'name' => $user->student_name,
            'role' => 'student',
            'team' => (int) ($user->team ?? 1),
            'avatar' => $user->avatar ?? 'siswa_putra_1',
            'score' => (int) $user->score,
        ];
    }

    return false;
});
