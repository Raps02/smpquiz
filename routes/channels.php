<?php

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

/**
 * Helper validasi hak akses channel game (Host Guru / Siswa Resmi Sesi).
 */
$authorizeRoomUser = function ($user, string $roomCode, int $defaultTeam = 1): array|false {
    if (! $user) {
        return false;
    }

    if ($roomCode === 'DEMO99') {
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
                'team' => (int) ($user->team ?? $defaultTeam),
                'avatar' => $user->avatar ?? 'siswa_putra_1',
                'score' => (int) $user->score,
            ];
        }

        return false;
    }

    $session = GameSession::where('room_code', $roomCode)->first();
    if (! $session) {
        return false;
    }

    if ($user instanceof User) {
        $teacherId = $session->user_id ?? $session->teacher_id;
        if ((int) $teacherId === (int) $user->id || $user->role === 'admin') {
            return [
                'id' => 'host-'.$user->id,
                'name' => $user->name,
                'role' => 'host',
                'team' => 0,
            ];
        }

        return false;
    }

    if ($user instanceof SessionParticipant) {
        if ((int) $user->game_session_id === (int) $session->id) {
            return [
                'id' => (string) $user->id,
                'name' => $user->student_name,
                'role' => 'student',
                'team' => (int) ($user->team ?? $defaultTeam),
                'avatar' => $user->avatar ?? 'siswa_putra_1',
                'score' => (int) $user->score,
            ];
        }

        return false;
    }

    return false;
};

/**
 * Presence Channel untuk 5 Game Kelompok Metaverse:
 * - Arena Zona Kelompok
 * - Labirin Kelompok
 * - Rebut Wilayah
 * - Kepingan Kata
 * - Estafet Kata
 */
Broadcast::channel('mv.{roomCode}', function ($user, string $roomCode) use ($authorizeRoomUser) {
    return $authorizeRoomUser($user, $roomCode, 0);
});

/**
 * Presence Channel untuk Game Real-time Individu & Benteng Kuis:
 * - Labirin (Individu)
 * - Taman Bermain
 * - Kuis Individu / Kelompok
 * - Benteng Kuis Kelompok
 */
Broadcast::channel('game.{roomCode}', function ($user, string $roomCode) use ($authorizeRoomUser) {
    return $authorizeRoomUser($user, $roomCode, 1);
});

Broadcast::channel('game-room.{roomCode}', function ($user, string $roomCode) use ($authorizeRoomUser) {
    return $authorizeRoomUser($user, $roomCode, 1);
});

/**
 * Presence Channel untuk Battle Tarik Tambang Kelompok:
 */
Broadcast::channel('tug-of-war.{roomCode}', function ($user, string $roomCode) use ($authorizeRoomUser) {
    return $authorizeRoomUser($user, $roomCode, 1);
});
