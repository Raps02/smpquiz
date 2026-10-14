<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubjectController extends Controller
{
    /**
     * Tampilkan daftar mata pelajaran sekolah & metrik.
     */
    public function index(Request $request): View
    {
        $query = Subject::withCount('quizzes')->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $subjects = $query->paginate(12)->withQueryString();

        // Metrik Bento
        $totalSubjects = Subject::count();
        $totalQuizzes = Quiz::count();
        $mostPopularSubject = Subject::withCount('quizzes')->orderByDesc('quizzes_count')->first();

        return view('admin.subjects.index', compact(
            'subjects',
            'totalSubjects',
            'totalQuizzes',
            'mostPopularSubject'
        ));
    }

    /**
     * Simpan mata pelajaran baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:subjects,name'],
            'code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

        Subject::create([
            'name' => trim($validated['name']),
            'code' => $validated['code'] ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ? trim($validated['description']) : null,
            'icon' => $validated['icon'] ?? 'book',
            'color' => $validated['color'] ?? 'emerald',
        ]);

        return redirect()->route('admin.subjects.index')
            ->with('success', 'Mata pelajaran "'.$validated['name'].'" berhasil ditambahkan ke kurikulum!');
    }

    /**
     * Perbarui data mata pelajaran.
     */
    public function update(Request $request, Subject $subject): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:subjects,name,'.$subject->id],
            'code' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
            'icon' => ['nullable', 'string', 'max:50'],
            'color' => ['nullable', 'string', 'max:30'],
        ]);

        $oldName = $subject->name;

        $subject->update([
            'name' => trim($validated['name']),
            'code' => $validated['code'] ? strtoupper(trim($validated['code'])) : null,
            'description' => $validated['description'] ? trim($validated['description']) : null,
            'icon' => $validated['icon'] ?? $subject->icon,
            'color' => $validated['color'] ?? $subject->color,
        ]);

        // Jika nama mapel berubah, perbarui juga string subject pada kuis terkait
        if ($oldName !== $validated['name']) {
            Quiz::where('subject', $oldName)->update(['subject' => $validated['name']]);
        }

        return redirect()->route('admin.subjects.index')
            ->with('success', 'Mata pelajaran "'.$subject->name.'" berhasil diperbarui!');
    }

    /**
     * Hapus mata pelajaran dari database.
     */
    public function destroy(Subject $subject): RedirectResponse
    {
        $name = $subject->name;
        $quizCount = $subject->quizzes()->count();

        $subject->delete();

        $msg = 'Mata pelajaran "'.$name.'" berhasil dihapus.';
        if ($quizCount > 0) {
            $msg .= " ({$quizCount} paket kuis tetap tersimpan di arsip sekolah).";
        }

        return redirect()->route('admin.subjects.index')
            ->with('success', $msg);
    }
}
