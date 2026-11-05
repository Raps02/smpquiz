<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Game PC 3D Lab: soal ditandai komponen PC (dan opsi "jawab dengan klik 3D") di bank soal,
 * penanda ikut ke sesi, dan halaman game menerima soal guru lengkap dengan penandanya.
 */
class PcLabGameTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->create(['role' => 'guru']);
    }

    private function question(string $text, ?string $komponen, $klik = false): array
    {
        return [
            'pertanyaan' => $text,
            'durasi' => 20,
            'kunci' => 'A',
            'komponen' => $komponen,
            'jawab_klik' => $klik,
            'pilihan' => [
                ['kode' => 'A', 'teks' => 'Benar', 'penjelasan' => 'Ya'],
                ['kode' => 'B', 'teks' => 'Salah 1', 'penjelasan' => ''],
                ['kode' => 'C', 'teks' => 'Salah 2', 'penjelasan' => ''],
                ['kode' => 'D', 'teks' => 'Salah 3', 'penjelasan' => ''],
            ],
        ];
    }

    private function storeQuiz(): Quiz
    {
        $this->actingAs($this->teacher)->postJson(route('quiz.store'), [
            'title' => 'Perakitan PC',
            'questions' => [
                $this->question('Otak komputer?', 'cpu', true),
                $this->question('Slot VGA?', 'gpu', false),
                $this->question('Ibukota?', null),
                $this->question('Komponen asal?', 'bukan_komponen', true),
                $this->question('Proses POST?', 'post', true),
            ],
        ])->assertOk()->assertJson(['success' => true]);

        return Quiz::where('title', 'Perakitan PC')->firstOrFail();
    }

    public function test_quiz_saves_pc_component_tags_and_rejects_invalid_ones(): void
    {
        $quiz = $this->storeQuiz();
        $tags = $quiz->questions()->orderBy('order')->get()->map(fn (Question $q) => [$q->pc_component, $q->pc_click])->all();

        $this->assertSame([
            ['cpu', true],
            ['gpu', false],
            [null, false],
            [null, false],      // komponen tidak dikenal diabaikan
            ['post', false],    // soal penutup tidak bisa dijawab dengan klik
        ], $tags);
    }

    public function test_session_snapshot_and_game_page_carry_component_tags(): void
    {
        $quiz = $this->storeQuiz();

        $this->actingAs($this->teacher)->post(route('session.store'), [
            'quiz_id' => $quiz->id,
            'quiz_title' => $quiz->title,
            'session_type' => 'game',
            'game_key' => 'pc_3d_lab',
            'mode' => 'individu',
        ])->assertRedirect();

        $session = GameSession::where('game_key', 'pc_3d_lab')->firstOrFail();
        $this->assertSame('cpu', $session->questions_data[0]['komponen']);
        $this->assertTrue($session->questions_data[0]['jawab_klik']);
        $this->assertSame('gpu', $session->questions_data[1]['komponen']);

        $session->update(['status' => 'playing']);
        $student = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Rani', 'score' => 0]);

        $this->flushSession();
        auth()->logout();   // murid tamu (tanpa login guru)
        $this->withSession(['participant_id' => $student->id, 'room_code' => $session->room_code, 'student_name' => 'Rani'])
            ->get(route('game.play', $session->room_code))
            ->assertOk()
            ->assertSee('window.PC_LAB_CONFIG', false)
            ->assertSee('mode: "player"', false)
            ->assertSee('"komponen":"cpu"', false)
            ->assertSee('"jawab_klik":true', false)
            ->assertSee(route('game.finish', $session->room_code), false);
    }

    public function test_teacher_sees_monitor_and_preview_shows_demo_questions(): void
    {
        $session = GameSession::create([
            'user_id' => $this->teacher->id, 'quiz_title' => 'PC', 'room_code' => '771234',
            'session_type' => 'game', 'game_key' => 'pc_3d_lab', 'mode' => 'individu', 'status' => 'playing',
        ]);

        $this->actingAs($this->teacher)->get(route('game.play', $session->room_code))
            ->assertOk()
            ->assertDontSee('window.PC_LAB_CONFIG', false);   // guru diarahkan ke layar monitor

        $this->actingAs($this->teacher)->get(route('game.preview', 'pc_3d_lab'))
            ->assertOk()
            ->assertSee('mode: "demo"', false)
            ->assertSee('"jawab_klik":true', false);
    }

    public function test_catalog_and_create_session_list_the_game(): void
    {
        $this->actingAs($this->teacher)->get(route('games.index'))
            ->assertOk()
            ->assertSee('PC 3D Lab')
            ->assertSee('images/games/banner/pc_3d_lab.jpg', false);
    }
}
