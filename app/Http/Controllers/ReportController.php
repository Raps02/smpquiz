<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use App\Models\GameSession;
use App\Models\SessionParticipant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Tampilkan halaman Laporan Nilai & Analitik KKM.
     * Alur UX: Menampilkan daftar kartu sesi terlebih dahulu.
     * Ketika sesi dipilih (?session_id=X), rincian nilai siswa & KKM ditampilkan.
     */
    public function index(Request $request): View
    {
        $userId = Auth::id() ?? 1;
        $currentUser = Auth::user();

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

        $sessions = $sessionsQuery->get();

        // Sesi spesifik yang dipilih
        $selectedSessionId = $request->query('session_id');
        $selectedSession = null;

        if ($selectedSessionId) {
            $selectedSession = $sessions->firstWhere('id', (int) $selectedSessionId)
                ?? GameSession::with('teacher')->withCount('participants')->find($selectedSessionId);
        }

        // Variabel penampung analitik sesi
        $participants = collect();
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

        // Jika ada sesi yang dipilih, hitung analitik lengkap sesi tersebut
        if ($selectedSession) {
            $participants = SessionParticipant::where('game_session_id', $selectedSession->id)
                ->orderByDesc('score')
                ->get();

            $totalStudents = $participants->count();
            $averageScore = $totalStudents > 0 ? round($participants->avg('score'), 1) : 0;
            $highestScore = $totalStudents > 0 ? $participants->max('score') : 0;
            $topStudent = $participants->first();
            $topStudentName = $topStudent ? $topStudent->student_name : '-';

            // KKM Sekolah: 75.0
            $passedCount = $participants->filter(fn ($p) => $p->score >= 75)->count();
            $passRate = $totalStudents > 0 ? round(($passedCount / $totalStudents) * 100) : 0;

            // Distribusi Rentang Nilai
            $veryGoodCount = $participants->filter(fn ($p) => $p->score >= 91)->count();
            $goodCount = $participants->filter(fn ($p) => $p->score >= 75 && $p->score <= 90)->count();
            $remedialCount = $participants->filter(fn ($p) => $p->score < 75)->count();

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
            'participants',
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
     * Ekspor Laporan Nilai ke format CSV / Excel kompatibel.
     */
    public function export(Request $request): StreamedResponse
    {
        $sessionId = $request->query('session_id');
        $session = $sessionId ? GameSession::find($sessionId) : null;

        if ($session) {
            $participants = SessionParticipant::where('game_session_id', $session->id)
                ->orderByDesc('score')
                ->get();
            $cleanTitle = preg_replace('/[^A-Za-z0-9_\-]/', '_', $session->quiz_title);
            $filename = "rekap_nilai_{$cleanTitle}_PIN_{$session->room_code}_".date('Ymd_His').'.csv';
        } else {
            $participants = SessionParticipant::orderByDesc('score')->get();
            $filename = 'rekap_nilai_semua_sesi_'.date('Ymd_His').'.csv';
        }

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($participants, $session) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM untuk Microsoft Excel
            fwrite($handle, "\xEF\xBB\xBF");

            // Header informasi kuis
            fputcsv($handle, ['LAPORAN HASIL EVALUASI KUIS SISWA - SMP ISLAM PARUNG']);
            if ($session) {
                fputcsv($handle, ['Materi Kuis', $session->quiz_title]);
                fputcsv($handle, ['Kode PIN Sesi', $session->room_code]);
                fputcsv($handle, ['Status Sesi', strtoupper($session->status)]);
                fputcsv($handle, ['Tanggal Sesi', $session->created_at ? $session->created_at->format('d M Y H:i') : '-']);
            } else {
                fputcsv($handle, ['Cakupan Data', 'Seluruh Sesi Terdaftar']);
            }
            fputcsv($handle, []); // Baris kosong

            // Header Tabel
            fputcsv($handle, [
                'Peringkat',
                'Nama Siswa',
                'Skor Akhir',
                'Status KKM (75.0)',
                'Tim / Kelompok',
                'Waktu Bergabung',
            ]);

            foreach ($participants as $index => $participant) {
                $statusKkm = $participant->score >= 75 ? 'TUNTAS' : 'REMEDIAL';
                fputcsv($handle, [
                    $index + 1,
                    $participant->student_name,
                    $participant->score,
                    $statusKkm,
                    $participant->team ? "Tim {$participant->team}" : 'Individu',
                    $participant->created_at ? $participant->created_at->format('d/m/Y H:i') : '-',
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }
}
