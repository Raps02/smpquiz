<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Models\User;
use App\Services\GradeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Nilai murid = jawaban benar ÷ seluruh soal × 100 (bukan poin/kecepatan).
 * Nilai kelompok = rata-rata nilai anggota. Kuis Turnamen Tim: nilai regu berlaku untuk semua anggota.
 */
class GradeByCorrectAnswersTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function makeSession(array $attrs = []): GameSession
    {
        return GameSession::create(array_merge([
            'user_id' => $this->teacher->id,
            'quiz_title' => 'Kuis Nilai',
            'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'game',
            'game_key' => 'balap_lari',
            'mode' => 'individu',
            'status' => 'finished',
            'questions_data' => array_fill(0, 4, ['pertanyaan' => 'Soal', 'pilihan' => [], 'jawaban' => 0]),
        ], $attrs));
    }

    /** @param array<int, bool> $results indeks soal => benar? */
    private function student(GameSession $s, string $name, array $results, int $score = 0, float $time = 0, int $team = 0): SessionParticipant
    {
        $answers = [];
        foreach ($results as $i => $ok) {
            $answers['q_'.$i] = ['is_correct' => $ok, 'points' => $ok ? 100 : 0];
        }

        return SessionParticipant::create([
            'game_session_id' => $s->id,
            'student_name' => $name,
            'score' => $score,
            'total_time' => $time,
            'team' => $team,
            'answers' => $answers,
        ]);
    }

    public function test_grade_comes_from_correct_answers_not_points_or_speed(): void
    {
        $s = $this->makeSession();
        // Poin besar (bonus kecepatan) tetapi hanya 2 dari 4 benar.
        $this->student($s, 'Cepat Tapi Salah', [true, true, false, false], 900, 10);
        // Poin kecil tetapi semua benar.
        $this->student($s, 'Teliti', [true, true, true, true], 300, 40);

        $rows = GradeService::participants($s);

        $this->assertSame('Teliti', $rows[0]['name']);
        $this->assertSame(100, $rows[0]['grade']);
        $this->assertSame(50, $rows[1]['grade']);
    }

    public function test_unanswered_questions_count_as_wrong_and_speed_breaks_ties(): void
    {
        $s = $this->makeSession();
        $this->student($s, 'Lambat', [true, true, true], 0, 50);   // 3 dari 4 soal (1 tidak dijawab)
        $this->student($s, 'Cepat', [true, true, true, false], 0, 20);

        $rows = GradeService::participants($s);

        $this->assertSame(75, $rows[0]['grade']);
        $this->assertSame(75, $rows[1]['grade']);
        $this->assertSame('Cepat', $rows[0]['name']);
    }

    public function test_group_grade_is_average_of_members(): void
    {
        $s = $this->makeSession(['mode' => 'pvp_kelompok', 'game_key' => 'tarik_tambang']);
        $this->student($s, 'A1', [true, true, true, true], team: 1);   // 100
        $this->student($s, 'A2', [true, true, false, false], team: 1); // 50
        $this->student($s, 'B1', [true, true, true, false], team: 2);  // 75
        $this->student($s, 'B2', [true, true, true, false], team: 2);  // 75

        $teams = GradeService::teams(GradeService::participants($s))->keyBy('team');

        $this->assertEquals(75, $teams[1]['grade']);
        $this->assertEquals(75, $teams[2]['grade']);
        $this->assertSame('A1', $teams[1]['top']['name']);
        $this->assertSame(1, $teams[1]['passed']);
    }

    public function test_team_quiz_members_share_the_team_grade(): void
    {
        $s = $this->makeSession(['session_type' => 'kuis', 'mode' => 'pvp_kelompok', 'game_key' => null]);
        // Giliran bergantian: anggota 1 menjawab soal 0 & 2, anggota 2 menjawab soal 1 & 3.
        $this->student($s, 'Perwakilan 1', [0 => true, 2 => true], team: 1);
        $this->student($s, 'Perwakilan 2', [1 => true, 3 => false], team: 1);

        $rows = GradeService::participants($s)->keyBy('name');

        // Regu benar 3 dari 4 soal = 75 untuk kedua anggota; rincian giliran tetap tersimpan.
        $this->assertSame(75, $rows['Perwakilan 1']['grade']);
        $this->assertSame(75, $rows['Perwakilan 2']['grade']);
        $this->assertSame(1, $rows['Perwakilan 2']['turn_correct']);
        $this->assertSame(2, $rows['Perwakilan 2']['turn_answered']);
    }

    public function test_lobby_endpoint_returns_grades_and_team_ranking(): void
    {
        $s = $this->makeSession(['mode' => 'pvp_kelompok', 'status' => 'playing', 'game_key' => 'tarik_tambang']);
        $this->student($s, 'A1', [true, true, true, true], team: 1);
        $this->student($s, 'B1', [true, false, false, false], team: 2);

        $json = $this->actingAs($this->teacher)
            ->getJson(route('session.participants', ['room_code' => $s->room_code]))
            ->assertOk()
            ->json();

        $a1 = collect($json['data'])->firstWhere('student_name', 'A1');
        $this->assertSame(100, $a1['grade']);
        $this->assertArrayNotHasKey('answers', $a1);
        $this->assertSame(1, $json['team_grades'][0]['team']);
        $this->assertEquals(100, $json['team_grades'][0]['grade']);
    }

    public function test_reports_and_history_filter_by_session_type(): void
    {
        $this->makeSession(['quiz_title' => 'Sesi Individu Saja']);
        $this->makeSession(['quiz_title' => 'Sesi Kelompok Saja', 'mode' => 'pvp_kelompok']);

        $this->actingAs($this->teacher)->get(route('reports.index', ['mode' => 'kelompok']))
            ->assertOk()->assertSee('Sesi Kelompok Saja')->assertDontSee('Sesi Individu Saja');
        $this->actingAs($this->teacher)->get(route('sessions.index', ['mode' => 'individu']))
            ->assertOk()->assertSee('Sesi Individu Saja')->assertDontSee('Sesi Kelompok Saja');
    }

    public function test_group_report_shows_teams_and_can_export_one_team(): void
    {
        $s = $this->makeSession(['mode' => 'pvp_kelompok', 'game_key' => 'tarik_tambang']);
        $this->student($s, 'Anggota Merah', [true, true, true, true], team: 1);
        $this->student($s, 'Anggota Biru', [true, false, false, false], team: 2);

        $this->actingAs($this->teacher)->get(route('reports.index', ['session_id' => $s->id]))
            ->assertOk()->assertSee('Nilai kelompok')->assertSee('Kelompok 1 (Merah)')->assertSee('Anggota Merah');

        $this->actingAs($this->teacher)->get(route('reports.index', ['session_id' => $s->id, 'view' => 'siswa', 'team' => 2]))
            ->assertOk()
            ->assertSee('<td class="px-5 py-3 font-semibold text-ink">Anggota Biru</td>', false)
            // "Anggota Merah" tetap muncul di kartu ringkasan "Nilai tertinggi" sesi, tetapi tidak di tabel siswa.
            ->assertDontSee('<td class="px-5 py-3 font-semibold text-ink">Anggota Merah</td>', false);

        $csv = $this->actingAs($this->teacher)->get(route('reports.export', ['session_id' => $s->id]))->streamedContent();
        $this->assertStringContainsString('REKAP PER KELOMPOK', $csv);
        $this->assertStringContainsString('Anggota Merah', $csv);

        $teamCsv = $this->actingAs($this->teacher)->get(route('reports.export', ['session_id' => $s->id, 'team' => 2]))->streamedContent();
        $this->assertStringContainsString('Anggota Biru', $teamCsv);
        $this->assertStringNotContainsString('Anggota Merah', $teamCsv);
    }
}
