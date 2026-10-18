<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class GameController extends Controller
{
    /**
     * Menampilkan katalog pilihan format kuis dan game edukasi.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->get('search', ''));
        $category = (string) $request->get('category', 'all');

        return view('games.index', compact('search', 'category'));
    }
}
