<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user() ?? User::where('role', 'guru')->first() ?? User::first();

        if (! $user) {
            $user = (object) [
                'id' => 1,
                'name' => 'Pengajar',
                'email' => 'pengajar@smpip.sch.id',
                'role' => 'guru',
            ];
        }

        $userId = $user->id ?? 1;
        $userRole = $user->role ?? 'guru';

        // Query metrik riil dari database SESUAI AKUN MASING-MASING
        $userSessionIds = GameSession::where('user_id', $userId)->pluck('id');
        $totalSessions = GameSession::where('user_id', $userId)->count();
        $activeSessions = GameSession::where('user_id', $userId)->whereIn('status', ['waiting', 'playing'])->count();

        $totalStudents = SessionParticipant::whereIn('game_session_id', $userSessionIds)->count();
        $avgScore = SessionParticipant::whereIn('game_session_id', $userSessionIds)->avg('score');
        $averageScore = $avgScore !== null ? (int) round($avgScore) : 0;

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
}
