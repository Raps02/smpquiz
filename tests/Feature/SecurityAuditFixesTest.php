<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\EducationalDataSeeder;
use Illuminate\Broadcasting\BroadcastManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresi perbaikan hasil audit keamanan (/audit-lokal 4 November 2026).
 */
class SecurityAuditFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacherA;

    protected User $teacherB;

    protected Quiz $secretQuiz;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacherA = User::factory()->create(['role' => 'guru']);
        $this->teacherB = User::factory()->create(['role' => 'guru']);

        $this->secretQuiz = Quiz::create([
            'user_id' => $this->teacherB->id,
            'title' => 'Ujian Rahasia Guru B',
            'subject' => 'IPA',
            'grade' => '7',
            'difficulty' => 'Sedang',
        ]);
        $this->secretQuiz->questions()->create([
            'question' => 'Soal rahasia guru B',
            'options' => [['kode' => 'A', 'teks' => 'KunciRahasia'], ['kode' => 'B', 'teks' => 'Salah']],
            'correct_answer' => 'A',
            'explanation' => 'PembahasanRahasiaGuruB',
            'order' => 1,
        ]);
    }

    /** H1 */
    public function test_demo_seeder_does_not_create_default_account_in_production(): void
    {
        $this->app['env'] = 'production';

        app(EducationalDataSeeder::class)->run();

        $this->assertDatabaseMissing('users', ['email' => 'guru@smpip.sch.id']);
    }

    /** H2 */
    public function test_teacher_cannot_create_session_from_another_teachers_quiz(): void
    {
        $this->actingAs($this->teacherA)->post(route('session.store'), [
            'quiz_id' => $this->secretQuiz->id,
            'quiz_title' => $this->secretQuiz->title,
            'session_type' => 'kuis',
            'mode' => 'individu',
        ]);

        $session = GameSession::where('user_id', $this->teacherA->id)->latest('id')->first();
        $this->assertNotNull($session);
        $this->assertNotSame($this->secretQuiz->id, $session->quiz_id);
        $this->assertStringNotContainsString('PembahasanRahasiaGuruB', json_encode($session->questions_data ?? []));

        // Saat dimainkan, judul yang sama juga tidak boleh meresolusi ke paket soal guru B
        $html = $this->actingAs($this->teacherA)->get("/game/{$session->room_code}/play")->getContent();
        $this->assertStringNotContainsString('PembahasanRahasiaGuruB', $html);
        $this->assertStringNotContainsString('Soal rahasia guru B', $html);
    }

    /** H2 (sumber daftar) */
    public function test_create_session_modal_lists_only_own_quizzes(): void
    {
        $html = $this->actingAs($this->teacherA)->get(route('dashboard'))->assertOk()->getContent();

        $this->assertStringNotContainsString('Ujian Rahasia Guru B', $html);
    }

    /** H3 */
    public function test_student_cannot_subscribe_to_teacher_notification_channel(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb' => [
                'driver' => 'reverb', 'key' => 'k', 'secret' => 's', 'app_id' => '1',
                'options' => ['host' => '127.0.0.1', 'port' => 8080, 'scheme' => 'http', 'useTLS' => false],
            ],
        ]);
        app(BroadcastManager::class)->purge('reverb');
        require base_path('routes/channels.php');

        $session = GameSession::create([
            'user_id' => $this->teacherA->id, 'quiz_title' => 'x', 'room_code' => '910001',
            'session_type' => 'kuis', 'mode' => 'individu', 'status' => 'playing',
        ]);
        $participant = SessionParticipant::create(['game_session_id' => $session->id, 'student_name' => 'Siswa', 'score' => 0]);

        $this->withSession(['participant_id' => $participant->id])
            ->postJson('/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => 'private-App.Models.User.'.$participant->id])
            ->assertForbidden();

        $this->app['session']->flush();
        $this->actingAs($this->teacherA)
            ->postJson('/broadcasting/auth', ['socket_id' => '1.2', 'channel_name' => 'private-App.Models.User.'.$this->teacherA->id])
            ->assertOk();
    }

    /** M2 */
    public function test_question_image_is_sanitized_on_save(): void
    {
        $subject = Subject::create(['name' => 'IPA Terpadu', 'code' => 'IPA']);
        $this->teacherA->subjects()->attach($subject->id, ['status' => 'approved']);

        $question = fn (string $text, ?string $image) => [
            'nomor' => 1,
            'pertanyaan' => $text,
            'gambar' => $image,
            'durasi' => 20,
            'kunci' => 'A',
            'pilihan' => [
                ['kode' => 'A', 'teks' => 'Benar', 'penjelasan' => 'Ok'],
                ['kode' => 'B', 'teks' => 'Salah', 'penjelasan' => 'Tidak'],
            ],
        ];

        $this->actingAs($this->teacherA)->postJson(route('quiz.store'), [
            'title' => 'Kuis Uji Gambar',
            'subject' => 'IPA Terpadu',
            'grade' => '7',
            'topic' => 'Uji',
            'difficulty' => 'Sedang',
            'questions' => [
                $question('Gambar berbahaya', '/x" onerror="alert(1)'),
                $question('Gambar javascript', 'javascript:alert(1)'),
                $question('Gambar sah', 'https://example.com/a.png'),
                $question('2<3 tetap utuh', '/storage/soal/a.png'),
            ],
        ])->assertOk();

        $images = Quiz::where('title', 'Kuis Uji Gambar')->firstOrFail()->questions()->orderBy('order')->pluck('image', 'question');
        $this->assertNull($images['Gambar berbahaya']);
        $this->assertNull($images['Gambar javascript']);
        $this->assertSame('https://example.com/a.png', $images['Gambar sah']);
        $this->assertSame('/storage/soal/a.png', $images['2<3 tetap utuh']);
    }

    /** M1 */
    public function test_reverb_secret_has_no_hardcoded_default(): void
    {
        $this->assertStringNotContainsString('smpquiz-reverb-secret', file_get_contents(config_path('broadcasting.php')));
        $this->assertStringNotContainsString('smpquiz-reverb-secret', file_get_contents(config_path('reverb.php')));
        $this->assertStringNotContainsString('smpquiz-reverb-secret', file_get_contents(base_path('render.yaml')));
    }
}
