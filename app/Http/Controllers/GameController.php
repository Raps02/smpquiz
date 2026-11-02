<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    /**
     * Menampilkan katalog pilihan format kuis dan game edukasi.
     */
    public function index(Request $request): View|RedirectResponse
    {
        if ($request->filled('_t')) {
            $token = (string) $request->query('_t');
            $usedTokens = (array) $request->session()->get('used_nav_tokens', []);

            if (in_array($token, $usedTokens, true)) {
                return redirect()->route('dashboard');
            }

            $usedTokens[] = $token;
            $request->session()->put('used_nav_tokens', array_slice($usedTokens, -50));
        }

        $search = trim((string) $request->get('search', ''));
        $category = (string) $request->get('category', 'all');

        return view('games.index', compact('search', 'category'));
    }
}
