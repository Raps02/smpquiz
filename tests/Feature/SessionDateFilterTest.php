<?php

namespace Tests\Feature;

use App\Models\GameSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Filter tanggal (satu tanggal / rentang) di Riwayat sesi dan Laporan nilai.
 */
class SessionDateFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-10 10:00:00');
        $this->guru = User::factory()->create(['role' => 'guru']);
        foreach (['2026-11-01 08:00:00' => 'Materi Satu', '2026-11-05 09:30:00' => 'Materi Lima', '2026-11-05 23:59:00' => 'Materi Lima Malam', '2026-11-09 07:15:00' => 'Materi Sembilan'] as $at => $title) {
            $s = GameSession::create([
                'user_id' => $this->guru->id, 'quiz_title' => $title, 'room_code' => (string) random_int(100000, 999999),
                'session_type' => 'kuis', 'mode' => 'individu', 'status' => 'finished', 'settings' => [],
            ]);
            $s->forceFill(['created_at' => $at])->save();
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function titles(string $route, array $query): array
    {
        $html = $this->actingAs($this->guru)->get(route($route, $query))->assertOk()->getContent();

        return collect(['Materi Satu', 'Materi Lima', 'Materi Lima Malam', 'Materi Sembilan'])
            ->filter(fn ($t) => str_contains($html, '>'.$t.'<'))->values()->all();
    }

    public function test_single_date_filter_on_both_pages(): void
    {
        foreach (['sessions.index', 'reports.index'] as $route) {
            $this->assertSame(['Materi Lima', 'Materi Lima Malam'], $this->titles($route, ['date_from' => '2026-11-05']), $route);
            $this->assertSame(['Materi Lima', 'Materi Lima Malam'], $this->titles($route, ['date_to' => '2026-11-05']), $route);
        }
    }

    public function test_date_range_filter_including_reversed_order(): void
    {
        foreach (['sessions.index', 'reports.index'] as $route) {
            $this->assertSame(['Materi Lima', 'Materi Lima Malam', 'Materi Sembilan'], $this->titles($route, ['date_from' => '2026-11-05', 'date_to' => '2026-11-09']), $route);
            $this->assertSame(['Materi Lima', 'Materi Lima Malam', 'Materi Sembilan'], $this->titles($route, ['date_from' => '2026-11-09', 'date_to' => '2026-11-05']), $route);
        }
    }

    public function test_invalid_dates_are_ignored_and_filter_ui_is_rendered(): void
    {
        $this->assertCount(4, $this->titles('sessions.index', ['date_from' => '2026-02-31', 'date_to' => 'bukan-tanggal']));

        $this->actingAs($this->guru)->get(route('reports.index', ['date_from' => '2026-11-05']))
            ->assertOk()
            ->assertSee('name="date_from"', false)
            ->assertSee('name="date_to"', false)
            ->assertSee('Hapus tanggal')
            ->assertDontSee('7 hari terakhir')
            ->assertDontSee('Bulan ini');
    }
}
