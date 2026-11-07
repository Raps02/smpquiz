<?php

namespace Tests\Feature;

use App\Models\Classroom;
use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Kelas per jenjang (7, 8, 9): penggabungan rombel lama & konsistensi Laporan Nilai.
 */
class ClassLevelTest extends TestCase
{
    use RefreshDatabase;

    private function makeSession(User $teacher, string $class): GameSession
    {
        return GameSession::create([
            'user_id' => $teacher->id,
            'quiz_title' => 'Kuis '.$class,
            'class_name' => $class,
            'room_code' => (string) random_int(100000, 999999),
            'session_type' => 'kuis',
            'mode' => 'individu',
            'status' => 'finished',
            'settings' => [],
        ]);
    }

    public function test_migration_merges_sections_into_levels(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        foreach (['7A' => 7, '7B' => 7, '8A' => 8, 'Tahfidz' => 7] as $name => $level) {
            Classroom::create(['name' => $name, 'level' => $level, 'is_active' => true]);
        }
        $a = $this->makeSession($teacher, '7A');
        $b = $this->makeSession($teacher, '7 B');
        $c = $this->makeSession($teacher, '8A');
        $d = $this->makeSession($teacher, 'Tahfidz');

        $migration = require database_path('migrations/2026_11_08_000000_merge_class_sections_into_grade_levels.php');
        $migration->up();

        $this->assertSame(['7', '7', '8', 'Tahfidz'], [$a->fresh()->class_name, $b->fresh()->class_name, $c->fresh()->class_name, $d->fresh()->class_name]);
        $names = Classroom::orderBy('name')->pluck('name')->all();
        $this->assertSame(['7', '8', '9', 'Tahfidz'], $names);
        $this->assertSame(2, Classroom::where('name', '7')->first()->sessions()->count());

        // Aman dijalankan ulang
        $migration->up();
        $this->assertSame(3, Classroom::whereIn('name', ['7', '8', '9'])->count());
    }

    public function test_renaming_a_class_moves_its_sessions_so_reports_stay_whole(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cls = Classroom::create(['name' => 'Tahfidz', 'level' => 7, 'is_active' => true]);
        $s = $this->makeSession($admin, 'Tahfidz');

        $this->actingAs($admin)->put(route('admin.classrooms.update', $cls), [
            'name' => 'Tahfidz 7', 'level' => 7, 'is_active' => 1,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('Tahfidz 7', $s->fresh()->class_name);
        $this->assertSame(1, $cls->fresh()->sessions()->count());

        // Filter laporan dengan nama baru memuat sesi lama itu
        $this->actingAs($admin)->get('/reports?class_name='.urlencode('Tahfidz 7'))->assertOk()->assertSee('Kuis Tahfidz');
    }

    public function test_session_modal_lists_levels_as_kelas_n(): void
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        // Kelas 7, 8, 9 sudah dibuat oleh migration penggabungan.
        $this->assertSame(['7', '8', '9'], Classroom::orderBy('level')->pluck('name')->all());

        $this->actingAs($teacher)->get('/dashboard')->assertOk()
            ->assertSee('<option value="7">Kelas 7</option>', false)
            ->assertSee('<option value="9">Kelas 9</option>', false)
            ->assertDontSee('value="7A"', false);
    }
}
