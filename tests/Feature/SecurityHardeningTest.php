<?php

namespace Tests\Feature;

use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $teacher1;

    protected User $teacher2;

    protected User $admin;

    protected Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();

        $this->subject = Subject::create([
            'name' => 'Informatika SMP',
            'code' => 'INF',
        ]);

        $this->teacher1 = User::factory()->create([
            'role' => 'guru',
            'name' => 'Guru Satu',
            'email' => 'guru1@sekolah.sch.id',
        ]);
        $this->teacher1->subjects()->attach($this->subject->id, ['status' => 'approved']);

        $this->teacher2 = User::factory()->create([
            'role' => 'guru',
            'name' => 'Guru Dua',
            'email' => 'guru2@gamil.com',
        ]);
        $this->teacher2->subjects()->attach($this->subject->id, ['status' => 'approved']);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'name' => 'Administrator',
            'email' => 'admin@gmail.com',
        ]);
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_teacher_cannot_edit_another_teachers_quiz(): void
    {
        $quiz = Quiz::create([
            'user_id' => $this->teacher1->id,
            'title' => 'Kuis Milik Guru Satu',
            'subject' => 'Informatika SMP',
            'grade' => '7',
            'total_questions' => 1,
        ]);

        // Guru 2 mencoba mengakses halaman edit milik Guru 1 -> 403 Forbidden
        $response = $this->actingAs($this->teacher2)->get(route('quiz.edit', $quiz));
        $response->assertStatus(403);

        // Guru 2 mencoba mengupdate kuis milik Guru 1 -> 403 Forbidden
        $responseUpdate = $this->actingAs($this->teacher2)->putJson(route('quiz.update', $quiz), [
            'title' => 'Pembajakan Kuis',
            'subject' => 'Informatika SMP',
            'questions' => [
                [
                    'nomor' => 1,
                    'pertanyaan' => 'Soal dibajak',
                    'pilihan' => [
                        ['kode' => 'A', 'teks' => 'A', 'penjelasan' => ''],
                    ],
                ],
            ],
        ]);
        $responseUpdate->assertStatus(403);
    }

    public function test_teacher_cannot_delete_another_teachers_quiz(): void
    {
        $quiz = Quiz::create([
            'user_id' => $this->teacher1->id,
            'title' => 'Kuis Guru Satu Untuk Dihapus',
            'subject' => 'Informatika SMP',
            'grade' => '7',
        ]);

        // Guru 2 mencoba menghapus kuis Guru 1 -> 403 Forbidden
        $response = $this->actingAs($this->teacher2)->deleteJson(route('quiz.destroy', $quiz));
        $response->assertStatus(403);

        $this->assertDatabaseHas('quizzes', [
            'id' => $quiz->id,
            'deleted_at' => null,
        ]);
    }

    public function test_csv_import_rejects_dangerous_payload_or_scripts(): void
    {
        $maliciousContent = "Nomor,Pertanyaan,Pilihan_A,Pilihan_B,Kunci_Jawaban\n1,<?php echo system('id'); ?>,A,B,A";
        $file = UploadedFile::fake()->createWithContent('exploit.csv', $maliciousContent);

        $response = $this->actingAs($this->teacher1)->postJson(route('quiz.import.excel'), [
            'file' => $file,
        ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'File ditolak karena terindikasi mengandung script atau payload yang tidak aman.',
        ]);
    }

    public function test_csv_import_neutralizes_formula_injection_and_strips_html(): void
    {
        $csvContent = "Nomor,Pertanyaan,Gambar_URL,Pilihan_A,Penjelasan_A,Pilihan_B,Penjelasan_B,Pilihan_C,Penjelasan_C,Pilihan_D,Penjelasan_D,Kunci_Jawaban,Durasi\n"
            ."1,\"=cmd|'/C calc'!A0\",\"javascript:alert(1)\",\"<b>Opsi A Tebal</b>\",Penjelasan,\"@HYPERLINK('http://evil.com')\",Penjelasan,Opsi C,Penjelasan,Opsi D,Penjelasan,A,20";

        $file = UploadedFile::fake()->createWithContent('soal_formula.csv', $csvContent);

        $response = $this->actingAs($this->teacher1)->postJson(route('quiz.import.excel'), [
            'file' => $file,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $questions = $response->json('questions');
        $this->assertCount(1, $questions);

        $q = $questions[0];

        // 1. Formula diawali tanda kutip (') agar dinetralisir di Excel
        $this->assertStringStartsWith("'", $q['pertanyaan']);
        $this->assertStringContainsString("=cmd|'/C calc'!A0", $q['pertanyaan']);

        // 2. Skema berbahaya javascript: pada URL gambar dinetralisir menjadi null
        $this->assertNull($q['gambar']);

        // 3. Tag HTML <b> dibersihkan dari teks pilihan
        $this->assertStringNotContainsString('<b>', $q['pilihan'][0]['teks']);
        $this->assertSame('Opsi A Tebal', $q['pilihan'][0]['teks']);

        // 4. Formula @ pada pilihan B dinetralisir dengan tanda kutip (')
        $this->assertStringStartsWith("'", $q['pilihan'][1]['teks']);
    }

    public function test_login_is_throttled_after_consecutive_failed_attempts(): void
    {
        $user = User::factory()->create([
            'email' => 'korban.bruteforce@gmail.com',
            'password' => bcrypt('password123'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $response = $this->post(route('login.post'), [
                'email' => 'korban.bruteforce@gmail.com',
                'password' => 'passwordsalah',
            ]);
            $response->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 harus ditolak oleh RateLimiter (HTTP 429 Too Many Requests)
        $response6 = $this->post(route('login.post'), [
            'email' => 'korban.bruteforce@gmail.com',
            'password' => 'passwordsalah',
        ]);

        $response6->assertStatus(429);
    }
}
