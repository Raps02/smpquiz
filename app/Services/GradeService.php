<?php

namespace App\Services;

use App\Models\GameSession;
use App\Models\Question;
use App\Models\SessionParticipant;
use Illuminate\Support\Collection;

/**
 * Penilaian murid berdasarkan JAWABAN BENAR (bukan poin/kecepatan).
 *
 * - Nilai murid   = jawaban benar ÷ seluruh soal sesi × 100 (soal yang tidak sempat dijawab = salah).
 * - Nilai kelompok = rata-rata nilai anggotanya.
 * - Kuis Turnamen Tim (anggota menjawab bergiliran): nilai regu = soal yang dijawab benar oleh regu
 *   ÷ seluruh soal, dan nilai itu berlaku untuk semua anggota. Rincian giliran tetap dicatat.
 * - Peringkat: nilai tertinggi; bila sama, yang lebih cepat (total waktu menjawab lebih kecil).
 *
 * Sumber jawaban: kolom `answers` peserta (kunci `q_N`, `station_N`, atau `N`, berisi `is_correct`).
 * Game kelompok bermesin bersama hanya menyimpan jumlah benar lewat poin (benar × 100), jadi
 * bila tidak ada catatan jawaban, jumlah benar diambil dari poin ÷ 100 (dibatasi jumlah soal).
 */
class GradeService
{
    public const KKM = 75;

    private const QUESTION_KEY = '/^(?:q_|station_)?(\d+)$/';

    public static function totalQuestions(GameSession $session, ?Collection $participants = null): int
    {
        $total = is_array($session->questions_data) ? count($session->questions_data) : 0;
        if ($total === 0 && ! empty($session->quiz_id)) {
            $total = (int) Question::where('quiz_id', $session->quiz_id)->count();
        }
        if ($total === 0) {
            $maxScore = (int) ($participants ?? $session->participants()->get(['score']))->max('score');
            $total = max(1, (int) ceil($maxScore / 100));
        }

        return max(1, $total);
    }

    public static function isTeamQuiz(GameSession $session): bool
    {
        return ($session->session_type ?? 'kuis') === 'kuis' && $session->mode === 'pvp_kelompok';
    }

    public static function isGroupSession(GameSession $session): bool
    {
        return $session->mode === 'pvp_kelompok';
    }

    /**
     * Jawaban soal milik peserta: [indeks soal => benar?].
     *
     * @return array<int, bool>
     */
    public static function questionAnswers(SessionParticipant $p, int $total): array
    {
        $out = [];
        foreach ((array) ($p->answers ?? []) as $taskId => $answer) {
            if (! is_array($answer) || ! preg_match(self::QUESTION_KEY, (string) $taskId, $m)) {
                continue;
            }
            $idx = (int) $m[1];
            if ($idx < $total) {
                $out[$idx] = (bool) ($answer['is_correct'] ?? false);
            }
        }

        return $out;
    }

    /**
     * Nilai setiap peserta, sudah diurutkan sesuai peringkat.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public static function participants(GameSession $session, ?Collection $participants = null): Collection
    {
        $participants ??= $session->participants()->get();
        $total = self::totalQuestions($session, $participants);
        $teamQuiz = self::isTeamQuiz($session);

        $rows = $participants->map(function (SessionParticipant $p) use ($total) {
            $answers = self::questionAnswers($p, $total);
            if ($answers) {
                $correct = count(array_filter($answers));
                $answered = count($answers);
            } else {
                // Game kelompok bermesin bersama: poin = jumlah benar × 100.
                $correct = min($total, max(0, intdiv((int) $p->score, 100)));
                $answered = $correct;
            }

            return [
                'id' => (int) $p->id,
                'name' => $p->student_name,
                'avatar' => $p->avatar,
                'team' => (int) ($p->team ?? 0),
                'arena_id' => (int) ($p->arena_id ?? 1),
                'score' => (int) $p->score,
                'total_time' => (float) ($p->total_time ?? 0),
                'correct' => $correct,
                'answered' => $answered,
                'total' => $total,
                'grade' => self::gradeOf($correct, $total),
                'finished' => $p->finished_at !== null,
                'answer_map' => $answers,
            ];
        });

        if ($teamQuiz) {
            // Nilai regu: soal yang dijawab benar oleh salah satu anggota (perwakilan giliran).
            $teamGrades = $rows->groupBy('team')->map(function (Collection $members) use ($total) {
                $solved = [];
                foreach ($members as $m) {
                    foreach ($m['answer_map'] as $idx => $ok) {
                        if ($ok) {
                            $solved[$idx] = true;
                        }
                    }
                }

                return ['correct' => count($solved), 'grade' => self::gradeOf(count($solved), $total)];
            });
            $rows = $rows->map(function (array $r) use ($teamGrades) {
                $team = $teamGrades[$r['team']] ?? null;
                $r['turn_correct'] = $r['correct'];
                $r['turn_answered'] = $r['answered'];
                if ($r['team'] > 0 && $team) {
                    $r['correct'] = $team['correct'];
                    $r['grade'] = $team['grade'];
                }

                return $r;
            });
        }

        return self::rank($rows->map(function (array $r) {
            unset($r['answer_map']);

            return $r;
        }));
    }

    /**
     * Rekap per kelompok: nilai = rata-rata nilai anggota; anggota diurutkan dari nilai tertinggi.
     *
     * @param  Collection<int, array<string, mixed>>  $rows  hasil participants()
     * @return Collection<int, array<string, mixed>>
     */
    public static function teams(Collection $rows): Collection
    {
        $teams = $rows->filter(fn ($r) => $r['team'] > 0)->groupBy('team')->map(function (Collection $members, $team) {
            $members = self::rank($members->values());
            $count = $members->count();

            return [
                'team' => (int) $team,
                'members' => $members->values(),
                'count' => $count,
                'grade' => $count ? round($members->avg('grade'), 1) : 0,
                'correct' => (int) $members->sum('correct'),
                'total_time' => $count ? round($members->avg('total_time'), 2) : 0,
                'passed' => $members->filter(fn ($m) => $m['grade'] >= self::KKM)->count(),
                'top' => $members->first(),
            ];
        });

        $sorted = $teams->sort(function ($a, $b) {
            if ($a['grade'] !== $b['grade']) {
                return $b['grade'] <=> $a['grade'];
            }

            return self::timeKey($a['total_time']) <=> self::timeKey($b['total_time']);
        })->values();

        return $sorted->map(function ($t, $i) {
            $t['rank'] = $i + 1;

            return $t;
        });
    }

    /** Nilai 0–100 (bilangan bulat). */
    public static function gradeOf(int $correct, int $total): int
    {
        return $total > 0 ? (int) min(100, max(0, round($correct / $total * 100))) : 0;
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    private static function rank(Collection $rows): Collection
    {
        return $rows->sort(function ($a, $b) {
            if ($a['grade'] !== $b['grade']) {
                return $b['grade'] <=> $a['grade'];
            }
            $t = self::timeKey($a['total_time']) <=> self::timeKey($b['total_time']);

            return $t !== 0 ? $t : strcasecmp((string) $a['name'], (string) $b['name']);
        })->values()->map(function ($r, $i) {
            $r['rank'] = $i + 1;

            return $r;
        });
    }

    /** Waktu 0 = tidak tercatat → diletakkan setelah yang tercatat. */
    private static function timeKey(float $time): float
    {
        return $time > 0 ? $time : PHP_FLOAT_MAX;
    }
}
