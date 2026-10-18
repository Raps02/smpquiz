<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuizImageAndFormTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher;

    protected Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->teacher = User::factory()->create([
            'role' => 'guru',
            'name' => 'Pak Budi Guru',
        ]);

        $this->subject = Subject::create([
            'name' => 'IPA Terpadu',
            'code' => 'IPA',
        ]);

        $this->teacher->subjects()->attach($this->subject->id, [
            'status' => 'approved',
        ]);
    }

    public function test_teacher_can_view_quiz_create_page_with_empty_placeholders(): void
    {
        $response = $this->actingAs($this->teacher)->get(route('quiz.create'));

        $response->assertStatus(200);
        $response->assertSee('Gambar Soal (Opsional)');
        $response->assertSee('questionImageFileInput', false);
        $response->assertSee('questionImageUrlInput', false);
        $response->assertSee('previewQuestionImage', false);
        $response->assertSee('placeholder="Tuliskan butir soal di sini..."', false);
    }

    public function test_teacher_can_save_quiz_with_question_images(): void
    {
        $payload = [
            'title' => 'Kuis Fisika Bergambar',
            'subject' => 'IPA Terpadu',
            'grade' => '7',
            'topic' => 'Pengukuran',
            'difficulty' => 'Sedang',
            'questions' => [
                [
                    'nomor' => 1,
                    'pertanyaan' => 'Alat ukur pada gambar di bawah ini disebut...',
                    'gambar' => 'https://example.com/jangka-sorong.png',
                    'durasi' => 20,
                    'kunci' => 'A',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => 'Jangka Sorong', 'penjelasan' => 'Benar!'],
                        ['kode' => 'B', 'teks' => 'Mikrometer Sekrup', 'penjelasan' => 'Salah'],
                        ['kode' => 'C', 'teks' => 'Mistar', 'penjelasan' => 'Salah'],
                        ['kode' => 'D', 'teks' => 'Neraca Ohaus', 'penjelasan' => 'Salah'],
                    ],
                ],
            ],
        ];

        $response = $this->actingAs($this->teacher)->postJson(route('quiz.store'), $payload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('quizzes', [
            'title' => 'Kuis Fisika Bergambar',
            'user_id' => $this->teacher->id,
        ]);

        $this->assertDatabaseHas('questions', [
            'question' => 'Alat ukur pada gambar di bawah ini disebut...',
            'image' => 'https://example.com/jangka-sorong.png',
        ]);
    }

    public function test_excel_template_contains_gambar_url_column(): void
    {
        $response = $this->actingAs($this->teacher)->get(route('quiz.template.excel'));

        $response->assertStatus(200);
        $csvContent = $response->streamedContent();

        $this->assertStringContainsString('Gambar_URL', $csvContent);
        $this->assertStringContainsString('Pertanyaan', $csvContent);
    }

    public function test_teacher_can_update_quiz_and_its_images(): void
    {
        $quiz = Quiz::create([
            'user_id' => $this->teacher->id,
            'title' => 'Kuis Awal',
            'subject' => 'IPA Terpadu',
            'grade' => '7',
            'total_questions' => 1,
        ]);

        $question = Question::create([
            'quiz_id' => $quiz->id,
            'question' => 'Pertanyaan awal tanpa gambar',
            'correct_answer' => 'A',
            'options' => [
                ['kode' => 'A', 'teks' => 'Jawaban A', 'penjelasan' => 'Benar'],
                ['kode' => 'B', 'teks' => 'Jawaban B', 'penjelasan' => 'Salah'],
                ['kode' => 'C', 'teks' => 'Jawaban C', 'penjelasan' => 'Salah'],
                ['kode' => 'D', 'teks' => 'Jawaban D', 'penjelasan' => 'Salah'],
            ],
            'duration' => 20,
            'image' => null,
        ]);

        $updatePayload = [
            'title' => 'Kuis Diperbarui',
            'subject' => 'IPA Terpadu',
            'grade' => '7',
            'topic' => 'Revisi',
            'difficulty' => 'Sedang',
            'questions' => [
                [
                    'nomor' => 1,
                    'pertanyaan' => 'Pertanyaan telah diberi gambar',
                    'gambar' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
                    'durasi' => 15,
                    'kunci' => 'B',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => 'Jawaban A', 'penjelasan' => 'Salah'],
                        ['kode' => 'B', 'teks' => 'Jawaban B Baru', 'penjelasan' => 'Tepat'],
                        ['kode' => 'C', 'teks' => 'Jawaban C', 'penjelasan' => 'Salah'],
                        ['kode' => 'D', 'teks' => 'Jawaban D', 'penjelasan' => 'Salah'],
                    ],
                ],
            ],
        ];

        $response = $this->actingAs($this->teacher)->putJson(route('quiz.update', $quiz->id), $updatePayload);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'title' => 'Kuis Diperbarui',
        ]);

        $this->assertDatabaseHas('questions', [
            'quiz_id' => $quiz->id,
            'question' => 'Pertanyaan telah diberi gambar',
            'correct_answer' => 'B',
            'duration' => 15,
        ]);

        $savedQuestion = Question::where('quiz_id', $quiz->id)->first();
        $this->assertNotNull($savedQuestion->image);
        $this->assertStringContainsString('data:image/png;base64', $savedQuestion->image);
    }

    public function test_ai_modal_displays_teacher_approved_subject_and_empty_topic_placeholder(): void
    {
        $response = $this->actingAs($this->teacher)->get(route('quiz.create'));

        $response->assertStatus(200);
        // Memastikan subject guru tampil di modal AI
        $response->assertSee('<option value="IPA Terpadu" selected>', false);
        // Memastikan option hardcoded lama tidak ada lagi
        $response->assertDontSee('IPA (Fisika) - Kelas 8 SMP');
        $response->assertDontSee('IPS Terpadu - Kelas 8 SMP');
        // Memastikan input topic kosong tanpa default value
        $response->assertSee('id="aiTopic"', false);
        $response->assertSee('value=""', false);
        $response->assertSee('placeholder="Contoh: Hukum Newton tentang Gerak / Ekosistem & Rantai Makanan"', false);
    }

    public function test_ai_generate_rejects_subject_not_approved_for_teacher(): void
    {
        $response = $this->actingAs($this->teacher)->postJson(route('quiz.ai.generate'), [
            'subject' => 'Geografi Terapan',
            'topic' => 'Lempeng Tektonik',
            'question_count' => 5,
            'difficulty' => 'Sedang',
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'Mata pelajaran yang dipilih tidak sesuai dengan bidang studi yang Anda ampu.',
        ]);
    }
}
