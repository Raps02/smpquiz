<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FiltersByDateRange;
use App\Models\Classroom;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use App\Services\GradeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use FiltersByDateRange;

    /**
     * Tampilkan halaman Laporan Nilai & Analitik KKM.
     * Alur UX: Menampilkan daftar kartu sesi terlebih dahulu.
     * Ketika sesi dipilih (?session_id=X), rincian nilai siswa & KKM ditampilkan.
     */
    public function index(Request $request): View
    {
        $currentUser = Auth::user();
        $userId = Auth::id();

        $baseSessionsQuery = GameSession::query();
        if (! $currentUser || $currentUser->role !== 'admin') {
            $baseSessionsQuery->where('user_id', $userId);
        }

        $totalAllSessions = (clone $baseSessionsQuery)->count();
        $totalAllFinished = (clone $baseSessionsQuery)->where('status', 'finished')->count();
        $totalAllParticipants = SessionParticipant::whereIn('game_session_id', (clone $baseSessionsQuery)->select('id'))->count();

        // Query sesi kuis dengan relasi peserta & pengajar
        $sessionsQuery = (clone $baseSessionsQuery)
            ->with('teacher')
            ->withCount('participants')
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $sessionsQuery->where(function ($q) use ($search) {
                $q->where('room_code', 'like', "%{$search}%")
                    ->orWhere('quiz_title', 'like', "%{$search}%")
                    ->orWhere('class_name', 'like', "%{$search}%")
                    ->orWhereHas('teacher', function ($tq) use ($search) {
                        $tq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('class_name') && $request->class_name !== 'all') {
            $sessionsQuery->where('class_name', $request->class_name);
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $sessionsQuery->where('status', $request->status);
        }

        self::applyModeFilter($sessionsQuery, $request->query('mode'));

        $this->applyDateRange($sessionsQuery, $request);

        $sessions = $sessionsQuery->get();

        // Sesi spesifik yang dipilih (dengan perlindungan kepemilikan)
        $selectedSessionId = $request->query('session_id');
        $selectedSession = null;

        if ($selectedSessionId) {
            $selectedSession = $sessions->firstWhere('id', (int) $selectedSessionId);
            if (! $selectedSession && $currentUser?->role === 'admin') {
                $selectedSession = GameSession::with('teacher')->withCount('participants')->find($selectedSessionId);
            }
        }

        // Variabel penampung analitik sesi
        $gradeRows = collect();
        $teamRows = collect();
        $totalQuestions = 0;
        $isGroupSession = false;
        $isTeamQuiz = false;
        $groupDefs = SessionController::getGroupDefinitions(8);
        $totalStudents = 0;
        $averageScore = 0;
        $highestScore = 0;
        $topStudentName = '-';
        $passedCount = 0;
        $passRate = 0;
        $veryGoodCount = 0;
        $goodCount = 0;
        $remedialCount = 0;
        $veryGoodPct = 0;
        $goodPct = 0;
        $remedialPct = 0;

        // Nilai 0–100 = jawaban benar ÷ seluruh soal (bukan poin / kecepatan). Lihat GradeService.
        if ($selectedSession) {
            $gradeRows = GradeService::participants($selectedSession);
            $totalQuestions = (int) ($gradeRows->first()['total'] ?? GradeService::totalQuestions($selectedSession));
            $isGroupSession = GradeService::isGroupSession($selectedSession);
            $isTeamQuiz = GradeService::isTeamQuiz($selectedSession);
            $teamRows = $isGroupSession ? GradeService::teams($gradeRows) : collect();

            $totalStudents = $gradeRows->count();
            $averageScore = $totalStudents > 0 ? round($gradeRows->avg('grade'), 1) : 0;
            $highestScore = $totalStudents > 0 ? $gradeRows->max('grade') : 0;
            $topStudentName = $gradeRows->first()['name'] ?? '-';

            // KKM Sekolah: 75 (skala 0 - 100)
            $passedCount = $gradeRows->filter(fn ($r) => $r['grade'] >= GradeService::KKM)->count();
            $passRate = $totalStudents > 0 ? round(($passedCount / $totalStudents) * 100) : 0;

            // Distribusi Rentang Nilai
            $veryGoodCount = $gradeRows->filter(fn ($r) => $r['grade'] >= 91)->count();
            $goodCount = $gradeRows->filter(fn ($r) => $r['grade'] >= 75 && $r['grade'] <= 90)->count();
            $remedialCount = $gradeRows->filter(fn ($r) => $r['grade'] < 75)->count();

            $veryGoodPct = $totalStudents > 0 ? round(($veryGoodCount / $totalStudents) * 100) : 0;
            $goodPct = $totalStudents > 0 ? round(($goodCount / $totalStudents) * 100) : 0;
            $remedialPct = $totalStudents > 0 ? round(($remedialCount / $totalStudents) * 100) : 0;
        }

        // Daftar kelas untuk opsi filter dropdown
        $availableClasses = Classroom::where('is_active', true)->orderBy('level')->orderBy('name')->pluck('name')->toArray();
        $sessionClasses = GameSession::whereNotNull('class_name')->distinct()->pluck('class_name')->toArray();
        $allClassOptions = array_values(array_unique(array_merge($availableClasses, $sessionClasses)));
        sort($allClassOptions);

        return view('reports.index', compact(
            'sessions',
            'allClassOptions',
            'selectedSession',
            'gradeRows',
            'teamRows',
            'totalQuestions',
            'isGroupSession',
            'isTeamQuiz',
            'groupDefs',
            'totalStudents',
            'averageScore',
            'highestScore',
            'topStudentName',
            'passedCount',
            'passRate',
            'veryGoodCount',
            'goodCount',
            'remedialCount',
            'veryGoodPct',
            'goodPct',
            'remedialPct',
            'totalAllSessions',
            'totalAllFinished',
            'totalAllParticipants'
        ));
    }

    /**
     * Filter jenis sesi: individu (bukan kelompok) atau kelompok.
     */
    public static function applyModeFilter($query, ?string $mode): void
    {
        if ($mode === 'kelompok') {
            $query->where('mode', 'pvp_kelompok');
        } elseif ($mode === 'individu') {
            $query->where(fn ($q) => $q->where('mode', '!=', 'pvp_kelompok')->orWhereNull('mode'));
        }
    }

    /**
     * Ekspor Laporan Nilai ke format CSV / Excel kompatibel.
     */
    public function export(Request $request): StreamedResponse
    {
        $currentUser = Auth::user();
        $userId = Auth::id();
        $sessionId = $request->query('session_id');
        $teamFilter = max(0, (int) $request->query('team', 0));

        $session = null;
        if ($sessionId) {
            $session = GameSession::find($sessionId);
            if (! $session) {
                abort(404, 'Sesi tidak ditemukan.');
            }

            $sessionTeacherId = $session->user_id ?? $session->teacher_id;
            if ($currentUser?->role !== 'admin' && (int) $sessionTeacherId !== (int) $userId) {
                abort(403, 'Anda tidak memiliki hak akses untuk mengunduh laporan sesi ini.');
            }

            $sessions = collect([$session]);
            $cleanTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $session->quiz_title);
            $suffix = $teamFilter > 0 ? "_kelompok{$teamFilter}" : '';
            $filename = "rekap_nilai_{$cleanTitle}_PIN_{$session->room_code}{$suffix}_".date('Ymd_His').'.csv';
        } else {
            // Tanpa session_id: admin → seluruh sesi sekolah; guru → seluruh sesi miliknya.
            $sessionsQuery = GameSession::query()->latest();
            if ($currentUser?->role !== 'admin') {
                $sessionsQuery->where('user_id', $userId);
            }
            $sessions = $sessionsQuery->get();
            $filename = ($currentUser?->role === 'admin' ? 'rekap_nilai_semua_sesi_' : 'rekap_nilai_sesi_saya_').date('Ymd_His').'.csv';
        }

        $groupDefs = SessionController::getGroupDefinitions(8);
        $teamName = fn (int $t) => $t > 0 ? ($groupDefs[$t]['name'] ?? "Kelompok {$t}") : 'Individu';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($sessions, $session, $teamFilter, $teamName) {
            $handle = fopen('php://output', 'w');

            $cell = static function (mixed $value): string {
                $str = (string) $value;
                if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'".$str;
                }

                return $str;
            };

            // UTF-8 BOM untuk Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['LAPORAN HASIL EVALUASI KUIS SISWA - SMP ISLAM PARUNG']);
            fputcsv($handle, ['Nilai', 'Jawaban benar ÷ seluruh soal × 100 (KKM '.GradeService::KKM.')']);
            if ($session) {
                fputcsv($handle, ['Materi Kuis', $cell($session->quiz_title)]);
                fputcsv($handle, ['Kode PIN Sesi', $cell($session->room_code)]);
                fputcsv($handle, ['Jenis Sesi', GradeService::isGroupSession($session) ? 'Kelompok' : 'Individu']);
                fputcsv($handle, ['Status Sesi', strtoupper($session->status)]);
                fputcsv($handle, ['Tanggal Sesi', $session->created_at ? $session->created_at->format('d M Y H:i') : '-']);
                if ($teamFilter > 0) {
                    fputcsv($handle, ['Kelompok', $teamName($teamFilter)]);
                }
            } else {
                fputcsv($handle, ['Cakupan Data', 'Seluruh Sesi Pengajar']);
            }
            fputcsv($handle, []);

            $headerPrinted = false;
            foreach ($sessions as $sess) {
                $rows = GradeService::participants($sess);
                $isGroup = GradeService::isGroupSession($sess);

                // Rekap per kelompok (sesi kelompok, unduhan satu sesi tanpa filter kelompok)
                if ($session && $isGroup && $teamFilter === 0) {
                    fputcsv($handle, ['REKAP PER KELOMPOK (nilai = rata-rata nilai anggota)']);
                    fputcsv($handle, ['Peringkat', 'Kelompok', 'Jumlah Anggota', 'Nilai Kelompok', 'Tuntas KKM', 'Nilai Tertinggi', 'Anggota Nilai Tertinggi']);
                    foreach (GradeService::teams($rows) as $t) {
                        fputcsv($handle, [
                            $t['rank'],
                            $teamName($t['team']),
                            $t['count'],
                            $t['grade'],
                            $t['passed'].' dari '.$t['count'],
                            $t['top']['grade'] ?? '-',
                            $cell($t['top']['name'] ?? '-'),
                        ]);
                    }
                    fputcsv($handle, []);
                    fputcsv($handle, ['NILAI PER SISWA']);
                }

                if ($teamFilter > 0) {
                    $rows = $rows->filter(fn ($r) => $r['team'] === $teamFilter)->values();
                }

                if (! $headerPrinted) {
                    $headerPrinted = true;
                    fputcsv($handle, array_merge(
                        $session ? [] : ['Sesi', 'PIN'],
                        ['Peringkat', 'Nama Siswa', 'Kelompok', 'Benar', 'Jumlah Soal', 'Nilai (0-100)', 'Status KKM ('.GradeService::KKM.')', 'Poin Game', 'Waktu Menjawab (detik)']
                    ));
                }
                foreach ($rows->values() as $i => $r) {
                    fputcsv($handle, array_merge(
                        $session ? [] : [$cell($sess->quiz_title), $cell($sess->room_code)],
                        [
                            $i + 1,
                            $cell($r['name']),
                            $isGroup ? $teamName($r['team']) : 'Individu',
                            $r['correct'],
                            $r['total'],
                            $r['grade'],
                            $r['grade'] >= GradeService::KKM ? 'TUNTAS' : 'REMEDIAL',
                            $r['score'],
                            $r['total_time'] > 0 ? round($r['total_time'], 1) : '-',
                        ]
                    ));
                }
            }

            fclose($handle);
        }, 200, $headers);
    }
}
