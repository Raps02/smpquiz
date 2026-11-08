<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rata-rata nilai di beranda guru memakai skala 0-100 (sama seperti Laporan Nilai), bukan poin mentah. */
class DashboardAverageScoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_average_is_scaled_to_100(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);
        $quiz = Quiz::create(['user_id' => $guru->id, 'title' => 'IPA', 'subject' => 'ipa']);
        foreach (range(1, 5) as $i) {
            Question::create(['quiz_id' => $quiz->id, 'question' => "Soal $i", 'correct_answer' => 'A', 'options' => [['kode' => 'A', 'teks' => 'x']]]);
        }
        $s = GameSession::create(['user_id' => $guru->id, 'quiz_id' => $quiz->id, 'quiz_title' => 'IPA', 'room_code' => '123456',
            'session_type' => 'kuis', 'mode' => 'individu', 'status' => 'finished', 'settings' => []]);
        foreach ([500, 400, 300] as $i => $score) {
            SessionParticipant::create(['game_session_id' => $s->id, 'student_name' => "Murid $i", 'avatar' => 'siswa_putra_1', 'score' => $score]);
        }

        // (100 + 80 + 60) / 3 = 80, bukan 400
        $this->actingAs($guru)->get('/dashboard')->assertOk()
            ->assertViewHas('averageScore', 80);
    }
}
