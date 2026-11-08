<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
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
        // Rata-rata nilai skala 0-100 (sama seperti Laporan Nilai): poin murid dibagi poin maksimal
        // sesinya (100 per soal). Sebelumnya poin mentah dirata-rata → muncul "338 dari 100".
        $averageScore = $this->averageNormalizedScore($userSessionIds);

        $totalQuizzes = Quiz::where('user_id', $userId)->count();

        // Riwayat sesi terbaru milik akun ini
        $recentSessions = GameSession::where('user_id', $userId)
            ->with('participants')
            ->latest()
            ->take(6)
            ->get();

        // Top skor siswa dari sesi akun ini
        $topStudents = SessionParticipant::whereIn('game_session_id', $userSessionIds)
            ->orderByDesc('score')
            ->take(4)
            ->get();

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
     * @param  \Illuminate\Support\Collection<int, int>  $sessionIds
     */
    private function averageNormalizedScore($sessionIds): int
    {
        $sessions = GameSession::whereIn('id', $sessionIds)->get(['id', 'quiz_id', 'questions_data']);
        $sum = 0.0;
        $count = 0;
        foreach ($sessions as $session) {
            $scores = SessionParticipant::where('game_session_id', $session->id)->pluck('score');
            if ($scores->isEmpty()) {
                continue;
            }
            $total = is_array($session->questions_data) ? count($session->questions_data) : 0;
            if ($total === 0 && $session->quiz_id) {
                $total = (int) \App\Models\Question::where('quiz_id', $session->quiz_id)->count();
            }
            if ($total === 0) {
                $total = max(1, (int) ceil(((int) $scores->max()) / 100));
            }
            $max = max(100, $total * 100);
            foreach ($scores as $score) {
                $sum += min(100, max(0, ($score / $max) * 100));
                $count++;
            }
        }

        return $count ? (int) round($sum / $count) : 0;
    }
}
