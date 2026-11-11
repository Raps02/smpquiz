<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Services\GradeService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('login');
        }

        $userId = $user->id;
        $userRole = $user->role ?? 'guru';

        // Query metrik riil dari database SESUAI AKUN MASING-MASING
        $userSessionIds = GameSession::where('user_id', $userId)->pluck('id');
        $totalSessions = GameSession::where('user_id', $userId)->count();
        $activeSessions = GameSession::where('user_id', $userId)->whereIn('status', ['waiting', 'playing'])->count();

        $totalStudents = SessionParticipant::whereIn('game_session_id', $userSessionIds)->count();
        // Nilai 0-100 dari jawaban benar (sama seperti Laporan Nilai & lobi, lihat GradeService).
        $gradeRows = $this->gradeRows($userSessionIds);
        $averageScore = $gradeRows->isNotEmpty() ? (int) round($gradeRows->avg('grade')) : 0;

        $totalQuizzes = Quiz::where('user_id', $userId)->count();

        // Riwayat sesi terbaru milik akun ini
        $recentSessions = GameSession::where('user_id', $userId)
            ->with('participants')
            ->latest()
            ->take(6)
            ->get();

        // Nilai tertinggi siswa dari sesi akun ini (bila sama, yang lebih cepat)
        $topStudents = $gradeRows->sort(function ($a, $b) {
            if ($a['grade'] !== $b['grade']) {
                return $b['grade'] <=> $a['grade'];
            }

            return ($a['total_time'] ?: PHP_FLOAT_MAX) <=> ($b['total_time'] ?: PHP_FLOAT_MAX);
        })->take(4)->values();

        // Daftar paket kuis milik akun ini
        $quizzes = Quiz::where('user_id', $userId)
            ->withCount('questions')
            ->latest()
            ->take(6)
            ->get();

        return view('dashboard.index', compact(
            'user',
            'totalSessions',
            'activeSessions',
            'totalStudents',
            'averageScore',
            'totalQuizzes',
            'recentSessions',
            'quizzes',
            'topStudents'
        ));
    }

    /**
     * Nilai semua peserta dari sesi-sesi tersebut.
     *
     * @param  Collection<int, int>  $sessionIds
     * @return Collection<int, array<string, mixed>>
     */
    private function gradeRows($sessionIds)
    {
        return GameSession::whereIn('id', $sessionIds)->with('participants')->get()
            ->flatMap(fn (GameSession $session) => $session->participants->isEmpty()
                ? collect()
                : GradeService::participants($session, $session->participants))
            ->values();
    }
}
