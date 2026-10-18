<?php

namespace App\Http\Controllers;

use App\Models\GameSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class GameSessionController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'quiz_title' => 'required|string|max:255',
            'mode' => 'required|in:individu,pvp_kelompok',
        ]);

        // Generate 6 digit PIN (Kombinasi Huruf & Angka Uppercase)
        $pin = strtoupper(Str::random(6));

        // Pastikan PIN unik (kalau kebetulan sama, generate ulang)
        while (GameSession::where('room_code', $pin)->exists()) {
            $pin = strtoupper(Str::random(6));
        }

        // Simpan ke database
        GameSession::create([
            'room_code' => $pin,
            'user_id' => Auth::id(),
            'quiz_title' => $request->quiz_title,
            'mode' => $request->mode,
            'status' => 'waiting', // Masuk ke lobi
        ]);

        // Nanti bisa diredirect ke halaman "Lobi Host Guru",
        // tapi sementara kita kembalikan ke dashboard dengan pesan sukses.
        return redirect()->route('dashboard')->with('success', "Sesi berhasil dibuat! Kode PIN: {$pin}");
    }
}
