<?php

namespace Tests\Feature;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Impor akun guru dari Excel/CSV oleh admin (file dibaca di browser, baris dikirim sebagai JSON).
 */
class TeacherImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }

    private function import(array $rows)
    {
        return $this->actingAs($this->admin)->postJson(route('admin.users.import'), ['rows' => $rows]);
    }

    public function test_admin_imports_teachers_with_subjects_and_generated_passwords(): void
    {
        $ipa = Subject::create(['name' => 'IPA Terpadu', 'code' => 'IPA']);
        $mtk = Subject::create(['name' => 'Matematika', 'code' => 'MTK']);

        $response = $this->import([
            ['row' => 2, 'name' => 'Siti Rahmawati, S.Pd.', 'email' => 'Siti@Sekolah.test', 'password' => '', 'subjects' => 'ipa terpadu, MTK'],
            ['row' => 3, 'name' => 'Ahmad Fauzi', 'email' => 'ahmad@sekolah.test', 'password' => 'Sementara123', 'subjects' => ''],
        ])->assertOk()->assertJson(['success' => true]);

        $created = collect($response->json('created'))->keyBy('email');
        $this->assertCount(2, $created);
        $this->assertEmpty($response->json('failed'));

        // Kata sandi kosong dibuatkan otomatis dan dikembalikan sekali ke admin.
        $siti = User::where('email', 'siti@sekolah.test')->firstOrFail();
        $generated = $created['siti@sekolah.test']['password'];
        $this->assertNotEmpty($generated);
        $this->assertTrue(Hash::check($generated, $siti->password));
        $this->assertSame('guru', $siti->role);
        $this->assertTrue($siti->must_change_password);
        $this->assertEqualsCanonicalizing([$ipa->id, $mtk->id], $siti->approvedSubjects()->pluck('subjects.id')->all());

        // Kata sandi dari file tidak dikirim balik.
        $ahmad = User::where('email', 'ahmad@sekolah.test')->firstOrFail();
        $this->assertNull($created['ahmad@sekolah.test']['password']);
        $this->assertTrue(Hash::check('Sementara123', $ahmad->password));
        $this->assertTrue($ahmad->must_change_password);
    }

    public function test_invalid_rows_are_skipped_with_reasons_while_valid_rows_are_created(): void
    {
        User::factory()->create(['email' => 'sudah.ada@sekolah.test']);

        $response = $this->import([
            ['row' => 2, 'name' => 'Guru Benar', 'email' => 'benar@sekolah.test', 'password' => '', 'subjects' => ''],
            ['row' => 3, 'name' => 'Email Dipakai', 'email' => 'sudah.ada@sekolah.test', 'password' => '', 'subjects' => ''],
            ['row' => 4, 'name' => '', 'email' => 'bukan-email', 'password' => 'pendek', 'subjects' => ''],
            ['row' => 5, 'name' => 'Mapel Kepanjangan', 'email' => 'mapel@sekolah.test', 'password' => '', 'subjects' => str_repeat('Astronomi ', 8)],
            ['row' => 6, 'name' => 'Duplikat', 'email' => 'BENAR@sekolah.test', 'password' => '', 'subjects' => ''],
        ])->assertOk();

        $this->assertSame(['benar@sekolah.test'], collect($response->json('created'))->pluck('email')->all());

        $failed = collect($response->json('failed'))->keyBy('row');
        $this->assertSame([3, 4, 5, 6], $failed->keys()->all());
        $this->assertStringContainsString('sudah terdaftar', implode(' ', $failed[3]['reasons']));
        $this->assertStringContainsString('Nama kosong', implode(' ', $failed[4]['reasons']));
        $this->assertStringContainsString('kurang dari 8', implode(' ', $failed[4]['reasons']));
        $this->assertStringContainsString('terlalu panjang', implode(' ', $failed[5]['reasons']));
        $this->assertStringContainsString('lebih dari sekali', implode(' ', $failed[6]['reasons']));

        $this->assertDatabaseMissing('users', ['email' => 'mapel@sekolah.test']);
        $this->assertSame(1, User::where('email', 'benar@sekolah.test')->count());
    }

    public function test_imported_accounts_are_always_teachers(): void
    {
        $this->import([
            ['row' => 2, 'name' => 'Coba Jadi Admin', 'email' => 'coba@sekolah.test', 'password' => '', 'subjects' => '', 'role' => 'admin'],
        ])->assertOk();

        $this->assertSame('guru', User::where('email', 'coba@sekolah.test')->value('role'));
    }

    public function test_import_rejects_empty_or_oversized_files(): void
    {
        $this->import([])->assertStatus(422);

        $rows = array_map(fn ($i) => ['row' => $i + 2, 'name' => "Guru $i", 'email' => "guru$i@sekolah.test"], range(1, 201));
        $this->import($rows)->assertStatus(422);
        $this->assertSame(0, User::where('role', 'guru')->count());
    }

    public function test_only_admin_can_import(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);

        $this->actingAs($teacher)->postJson(route('admin.users.import'), [
            'rows' => [['row' => 2, 'name' => 'Penyusup', 'email' => 'penyusup@sekolah.test']],
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('users', ['email' => 'penyusup@sekolah.test']);
    }

    public function test_admin_page_shows_import_button(): void
    {
        $this->actingAs($this->admin)->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('btnOpenImportTeachers', false)
            ->assertSee('Impor dari Excel')
            ->assertSee('admin\\/users\\/import', false);
    }

    public function test_unknown_subjects_are_created_automatically_and_approved(): void
    {
        $mtk = Subject::create(['name' => 'Matematika', 'code' => 'MTK']);

        $response = $this->import([
            ['row' => 2, 'name' => 'Guru Satu', 'email' => 'satu@sekolah.test', 'password' => '', 'subjects' => 'MTK, Bahasa  Sunda'],
            ['row' => 3, 'name' => 'Guru Dua', 'email' => 'dua@sekolah.test', 'password' => '', 'subjects' => 'bahasa sunda; Seni Budaya'],
            // Baris gagal (email salah) tidak boleh membuat mapel baru
            ['row' => 4, 'name' => 'Guru Gagal', 'email' => 'bukan-email', 'password' => '', 'subjects' => 'Astronomi'],
        ])->assertOk();

        $this->assertSame(['Bahasa Sunda', 'Seni Budaya'], $response->json('created_subjects'));
        $this->assertStringContainsString('Mata pelajaran baru ditambahkan: Bahasa Sunda, Seni Budaya', $response->json('message'));
        $this->assertSame(1, Subject::where('name', 'Bahasa Sunda')->count());
        $this->assertDatabaseMissing('subjects', ['name' => 'Astronomi']);

        $sunda = Subject::where('name', 'Bahasa Sunda')->value('id');
        $satu = User::where('email', 'satu@sekolah.test')->first();
        $dua = User::where('email', 'dua@sekolah.test')->first();
        $this->assertEqualsCanonicalizing([$mtk->id, $sunda], $satu->approvedSubjects()->pluck('subjects.id')->all());
        $this->assertContains($sunda, $dua->approvedSubjects()->pluck('subjects.id')->all());
        $this->assertSame(0, $satu->subjects()->wherePivot('status', 'pending')->count());
    }
}
