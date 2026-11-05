<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use Illuminate\Support\Facades\DB;

/**
 * State kuis live (format Kuis Individu & Kuis Kelompok) yang dipegang server.
 *
 * Server adalah satu-satunya sumber kebenaran untuk: nomor soal aktif, fase soal,
 * dan batas waktu (deadline). Layar host & layar murid hanya me-render state ini,
 * sehingga refresh, telat join, atau koneksi WebSocket putus tidak membuat layar
 * berbeda soal / berbeda timer.
 *
 * Disimpan di `game_sessions.settings['live_quiz']`.
 */
class LiveQuizService
{
    public const SETTINGS_KEY = 'live_quiz';

    /** Toleransi latensi jaringan saat submit jawaban setelah deadline (ms). */
    public const SUBMIT_GRACE_MS = 1500;

    /** Jeda tampilan pembahasan sebelum host otomatis lanjut ke soal berikutnya (ms). */
    public const REVEAL_HOLD_MS = 4000;

    public const DEFAULT_DURATION = 20;

    public static function nowMs(): int
    {
        return (int) round(microtime(true) * 1000);
    }

    public static function isKelompok(GameSession $session): bool
    {
        return in_array($session->mode ?? 'individu', ['pvp_kelompok', 'kelompok'], true);
    }

    /**
     * Jumlah Sub-Arena aktif (1 = Sub-Room nonaktif). Pada Kuis Kelompok tiap arena memiliki
     * regu, giliran perwakilan, dan skor sendiri; soal & timer tetap satu (layar proyektor).
     */
    public static function arenaCount(GameSession $session): int
    {
        $settings = $session->settings ?? [];
        $count = max(1, min(\App\Http\Controllers\SessionController::MAX_ARENAS, (int) ($settings['sub_rooms_count'] ?? 1)));

        return (! empty($settings['sub_rooms_enabled']) && $count > 1) ? $count : 1;
    }

    public static function arenaOf(GameSession $session, SessionParticipant $participant): ?int
    {
        return self::arenaCount($session) > 1 ? max(1, (int) ($participant->arena_id ?: 1)) : null;
    }

    /**
     * Ambil state mentah. Fase `idle` berarti host belum memulai soal pertama.
     *
     * @return array<string, mixed>
     */
    public static function rawState(GameSession $session): array
    {
        $state = ($session->settings ?? [])[self::SETTINGS_KEY] ?? null;

        if (! is_array($state)) {
            return [
                'version' => 0,
                'phase' => 'idle',
                'index' => -1,
                'duration' => 0,
                'started_at_ms' => null,
                'deadline_ms' => null,
                'revealed_at_ms' => null,
            ];
        }

        return $state;
    }

    /**
     * Fase efektif: `question` yang melewati deadline menjadi `locked` (waktu habis,
     * menunggu host membuka jawaban).
     */
    public static function effectivePhase(array $state, ?int $nowMs = null): string
    {
        $nowMs ??= self::nowMs();
        $phase = (string) ($state['phase'] ?? 'idle');

        if ($phase === 'question' && ! empty($state['deadline_ms']) && $nowMs > (int) $state['deadline_ms']) {
            return 'locked';
        }

        return $phase;
    }

    /**
     * Terapkan aksi kontrol host secara atomik (DB lock).
     *
     * @param  array<int, array<string, mixed>>  $questions
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed> state baru
     */
    public static function applyControl(GameSession $session, string $action, array $payload, array $questions): array
    {
        $total = count($questions);

        return DB::transaction(function () use ($session, $action, $payload, $questions, $total) {
            $locked = GameSession::where('id', $session->id)->lockForUpdate()->first();
            $settings = $locked->settings ?? [];
            $state = self::rawState($locked);
            $now = self::nowMs();
            $changed = false;

            $requestedIndex = $payload['questionIndex'] ?? $payload['question_index'] ?? null;
            $requestedIndex = is_numeric($requestedIndex) ? (int) $requestedIndex : null;

            switch ($action) {
                case 'next_question':
                    $currentIndex = (int) ($state['index'] ?? -1);
                    $targetIndex = $requestedIndex ?? ($currentIndex + 1);

                    // Idempoten: permintaan dobel (tombol + auto-next) untuk soal yang sama tidak mereset timer.
                    if ($targetIndex === $currentIndex && ($state['phase'] ?? 'idle') === 'question') {
                        break;
                    }

                    if ($targetIndex < 0) {
                        $targetIndex = 0;
                    }

                    if ($targetIndex >= $total) {
                        $state = self::finishedState($state, $now);
                    } else {
                        $state = self::questionState($state, $targetIndex, $questions[$targetIndex], $now);
                    }
                    $changed = true;
                    break;

                case 'reset_question':
                    $index = $requestedIndex ?? max(0, (int) ($state['index'] ?? 0));
                    if ($index < $total) {
                        $state = self::questionState($state, $index, $questions[$index], $now);
                        $changed = true;
                    }
                    break;

                case 'reveal_answer':
                    $phase = $state['phase'] ?? 'idle';
                    $sameQuestion = $requestedIndex === null || $requestedIndex === (int) ($state['index'] ?? -1);
                    if ($phase === 'question' && $sameQuestion) {
                        $state['phase'] = 'revealed';
                        $state['revealed_at_ms'] = $now;
                        $changed = true;
                    }
                    break;

                case 'quiz_finished':
                    if (($state['phase'] ?? '') !== 'finished') {
                        $state = self::finishedState($state, $now);
                        $changed = true;
                    }
                    break;
            }

            if ($changed) {
                $state['version'] = (int) ($state['version'] ?? 0) + 1;
                $state['total'] = $total;
                $settings[self::SETTINGS_KEY] = $state;
                $locked->settings = $settings;
                $locked->save();
                $session->setRawAttributes($locked->getAttributes(), true);
            }

            return $state;
        });
    }

    private static function questionState(array $state, int $index, array $question, int $now): array
    {
        $duration = (int) ($question['durasi'] ?? $question['duration'] ?? $question['time_limit'] ?? self::DEFAULT_DURATION);
        $duration = max(5, min(300, $duration ?: self::DEFAULT_DURATION));

        return array_merge($state, [
            'phase' => 'question',
            'index' => $index,
            'duration' => $duration,
            'started_at_ms' => $now,
            'deadline_ms' => $now + ($duration * 1000),
            'revealed_at_ms' => null,
        ]);
    }

    private static function finishedState(array $state, int $now): array
    {
        return array_merge($state, [
            'phase' => 'finished',
            'finished_at_ms' => $now,
        ]);
    }

    /**
     * Validasi apakah jawaban untuk soal `$qIdx` boleh diterima saat ini.
     * Mengembalikan null jika boleh, atau pesan alasan penolakan.
     */
    public static function rejectSubmission(GameSession $session, int $qIdx, ?SessionParticipant $participant): ?string
    {
        $state = self::rawState($session);
        if (($state['phase'] ?? 'idle') === 'idle' && (int) ($state['version'] ?? 0) === 0) {
            return null; // State live belum dipakai (kompatibilitas mundur).
        }

        $now = self::nowMs();

        if (($state['phase'] ?? '') !== 'question' || (int) ($state['index'] ?? -1) !== $qIdx) {
            return 'Soal ini sudah tidak aktif. Layar akan disinkronkan dengan host.';
        }

        if (! empty($state['deadline_ms']) && $now > (int) $state['deadline_ms'] + self::SUBMIT_GRACE_MS) {
            return 'Waktu menjawab soal ini sudah habis.';
        }

        if ($participant && self::isKelompok($session)) {
            $responder = self::responderForTeam($session, (int) ($participant->team ?: 1), $qIdx, null, self::arenaOf($session, $participant));
            if ($responder && (int) $responder->id !== (int) $participant->id) {
                return 'Bukan giliranmu menjawab. Perwakilan regu untuk soal ini: '.$responder->student_name.'.';
            }
        }

        return null;
    }

    /**
     * Waktu menjawab yang dihitung server (detik), bukan dari klien.
     */
    public static function serverTimeTaken(GameSession $session): ?float
    {
        $state = self::rawState($session);
        if (empty($state['started_at_ms'])) {
            return null;
        }

        $elapsed = (self::nowMs() - (int) $state['started_at_ms']) / 1000;

        return round(max(0.1, min((float) ($state['duration'] ?? 300), $elapsed)), 2);
    }

    /**
     * Perwakilan regu (giliran estafet) ditentukan server: anggota regu diurutkan
     * berdasarkan ID, bergilir sesuai nomor soal. Semua layar mendapat hasil yang sama.
     */
    public static function responderForTeam(GameSession $session, int $team, int $qIdx, $participants = null, ?int $arena = null): ?SessionParticipant
    {
        $participants ??= $session->participants()->orderBy('id')->get();
        $roster = $participants
            ->filter(fn ($p) => (int) ($p->team ?: 1) === $team)
            ->filter(fn ($p) => $arena === null || max(1, (int) ($p->arena_id ?: 1)) === $arena)
            ->sortBy('id')
            ->values();

        if ($roster->isEmpty()) {
            return null;
        }

        return $roster[max(0, $qIdx) % $roster->count()];
    }

    /**
     * State publik untuk layar host / murid.
     *
     * @param  array<int, array<string, mixed>>  $questions
     * @return array<string, mixed>
     */
    public static function publicState(GameSession $session, array $questions, bool $isHost, ?SessionParticipant $viewer): array
    {
        $state = self::rawState($session);
        $now = self::nowMs();
        $phase = self::effectivePhase($state, $now);
        $index = (int) ($state['index'] ?? -1);
        $taskId = 'q_'.$index;
        $isKelompok = self::isKelompok($session);

        $participants = $session->participants()->orderBy('id')->get();

        $base = [
            'version' => (int) ($state['version'] ?? 0),
            'phase' => $phase,
            'index' => $index,
            'total' => count($questions),
            'duration' => (int) ($state['duration'] ?? 0),
            'started_at_ms' => $state['started_at_ms'] ?? null,
            'deadline_ms' => $state['deadline_ms'] ?? null,
            'revealed_at_ms' => $state['revealed_at_ms'] ?? null,
            'reveal_hold_ms' => self::REVEAL_HOLD_MS,
            'server_now_ms' => $now,
            'session_status' => $session->status,
            'mode' => $isKelompok ? 'kelompok' : 'individu',
            'total_participants' => $participants->count(),
        ];

        $answeredCount = 0;
        foreach ($participants as $p) {
            if (isset(((array) ($p->answers ?? []))[$taskId])) {
                $answeredCount++;
            }
        }
        $base['answered_count'] = $answeredCount;

        $arenaCount = self::arenaCount($session);
        $base['arena_count'] = $arenaCount;
        if ($isKelompok) {
            $showCorrect = $isHost || $phase === 'revealed' || $phase === 'finished';
            $viewerArena = $viewer ? self::arenaOf($session, $viewer) : null;
            $base['teams'] = self::teamsSummary($session, $participants, $index, $showCorrect, $viewerArena);
            if ($isHost && $arenaCount > 1) {
                $base['arenas'] = [];
                for ($a = 1; $a <= $arenaCount; $a++) {
                    $base['arenas'][$a] = self::teamsSummary($session, $participants, $index, true, $a);
                }
            }
        }

        if ($isHost) {
            $base['participants'] = $participants->map(function ($p) use ($taskId) {
                $answer = ((array) ($p->answers ?? []))[$taskId] ?? null;

                return [
                    'id' => (int) $p->id,
                    'name' => $p->student_name,
                    'score' => (int) $p->score,
                    'team' => (int) ($p->team ?: 1),
                    'answered' => $answer !== null,
                    'option_index' => $answer['option_index'] ?? null,
                    'is_correct' => $answer !== null ? (bool) ($answer['is_correct'] ?? false) : null,
                ];
            })->values()->all();
        }

        if ($viewer) {
            $myAnswers = (array) ($viewer->answers ?? []);
            $myAnswer = $myAnswers[$taskId] ?? null;
            $sorted = $participants->sortBy([['score', 'desc'], ['total_time', 'asc']])->values();
            $rank = $sorted->search(fn ($p) => (int) $p->id === (int) $viewer->id);

            $base['me'] = [
                'id' => (int) $viewer->id,
                'name' => $viewer->student_name,
                'team' => (int) ($viewer->team ?: 1),
                'score' => (int) $viewer->score,
                'rank' => $rank === false ? null : $rank + 1,
                'answer' => $myAnswer ? [
                    'option_index' => $myAnswer['option_index'] ?? null,
                    // Benar/salah hanya diberitahukan setelah jawaban dibuka host.
                    'is_correct' => in_array($phase, ['revealed', 'finished'], true) ? (bool) ($myAnswer['is_correct'] ?? false) : null,
                ] : null,
            ];

            if ($isKelompok) {
                $team = (int) ($viewer->team ?: 1);
                $base['me']['arena'] = self::arenaOf($session, $viewer);
                $responder = $index >= 0 ? self::responderForTeam($session, $team, $index, $participants, self::arenaOf($session, $viewer)) : null;
                $teamAnswer = null;
                if ($responder) {
                    $ra = ((array) ($responder->answers ?? []))[$taskId] ?? null;
                    if ($ra) {
                        $teamAnswer = [
                            'by' => $responder->student_name,
                            'option_index' => $ra['option_index'] ?? null,
                            'is_correct' => in_array($phase, ['revealed', 'finished'], true) ? (bool) ($ra['is_correct'] ?? false) : null,
                        ];
                    }
                }
                $base['me']['responder'] = $responder ? ['id' => (int) $responder->id, 'name' => $responder->student_name] : null;
                $base['me']['is_my_turn'] = $responder && (int) $responder->id === (int) $viewer->id;
                $base['me']['team_answer'] = $teamAnswer;
            }

            // Pembahasan lengkap hanya dikirim setelah kuis selesai (anti-bocoran mid-game).
            if ($phase === 'finished') {
                $base['review'] = self::reviewFor($session, $viewer, $questions, $participants, $isKelompok);
            }
        }

        return $base;
    }

    /**
     * Ringkasan 4 regu: skor (jumlah skor anggota), status menjawab soal aktif, perwakilan.
     */
    private static function teamsSummary(GameSession $session, $participants, int $index, bool $includeCorrectness, ?int $arena = null): array
    {
        $taskId = 'q_'.$index;
        $teams = [];
        $inArena = $arena === null
            ? $participants
            : $participants->filter(fn ($p) => max(1, (int) ($p->arena_id ?: 1)) === $arena)->values();

        for ($t = 1; $t <= 4; $t++) {
            $members = $inArena->filter(fn ($p) => (int) ($p->team ?: 1) === $t)->values();
            $responder = $index >= 0 ? self::responderForTeam($session, $t, $index, $participants, $arena) : null;
            $answer = $responder ? (((array) ($responder->answers ?? []))[$taskId] ?? null) : null;

            $teams[$t] = [
                'id' => $t,
                'members' => $members->count(),
                'score' => (int) $members->sum('score'),
                'responder' => $responder ? ['id' => (int) $responder->id, 'name' => $responder->student_name] : null,
                'answered' => $answer !== null,
                'is_correct' => ($answer !== null && $includeCorrectness) ? (bool) ($answer['is_correct'] ?? false) : null,
            ];
        }

        return $teams;
    }

    /**
     * Riwayat jawaban + kunci + pembahasan untuk modal evaluasi akhir murid.
     */
    private static function reviewFor(GameSession $session, SessionParticipant $viewer, array $questions, $participants, bool $isKelompok): array
    {
        $review = [];

        foreach ($questions as $idx => $q) {
            $taskId = 'q_'.$idx;
            $source = $viewer;
            if ($isKelompok) {
                $source = self::responderForTeam($session, (int) ($viewer->team ?: 1), (int) $idx, $participants, self::arenaOf($session, $viewer)) ?? $viewer;
            }
            $answer = ((array) ($source->answers ?? []))[$taskId] ?? null;
            $options = $q['options'] ?? array_column($q['pilihan'] ?? [], 'teks');
            $correctIdx = (int) ($q['answer'] ?? $q['jawaban'] ?? 0);
            $selectedIdx = $answer['option_index'] ?? null;

            $review[] = [
                'question' => $q['pertanyaan'] ?? $q['question'] ?? '',
                'selectedOption' => $selectedIdx !== null ? ($options[$selectedIdx] ?? '') : '',
                'correctKey' => $options[$correctIdx] ?? '',
                'isCorrect' => (bool) ($answer['is_correct'] ?? false),
                'explanation' => $q['pembahasan'] ?? $q['explanation'] ?? '',
                'answered' => $answer !== null,
                'answeredBy' => ($isKelompok && $answer) ? $source->student_name : null,
            ];
        }

        return $review;
    }
}
