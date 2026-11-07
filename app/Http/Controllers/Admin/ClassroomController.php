<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\GameSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClassroomController extends Controller
{
    /**
     * Tampilkan daftar rombongan belajar / kelas SMP Islam Parung & metrik.
     */
    public function index(Request $request): View
    {
        $query = Classroom::withCount('sessions')->orderBy('level')->orderBy('name');

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('level') && $request->level !== 'all') {
            $query->where('level', (int) $request->level);
        }

        $classrooms = $query->paginate(12)->withQueryString();

        // Metrik Bento
        $totalClasses = Classroom::count();
        $totalActive = Classroom::where('is_active', true)->count();
        $countLevel7 = Classroom::where('level', 7)->count();
        $countLevel8 = Classroom::where('level', 8)->count();
        $countLevel9 = Classroom::where('level', 9)->count();

        return view('admin.classrooms.index', compact(
            'classrooms',
            'totalClasses',
            'totalActive',
            'countLevel7',
            'countLevel8',
            'countLevel9'
        ));
    }

    /**
     * Simpan kelas baru ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:classrooms,name'],
            'level' => ['required', 'integer', 'min:1', 'max:12'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kelas wajib diisi (contoh: 7A, 8-Tahfidz).',
            'name.unique' => 'Nama kelas tersebut sudah terdaftar di sistem.',
            'level.required' => 'Tingkat jenjang kelas wajib dipilih.',
        ]);

        Classroom::create([
            'name' => trim($validated['name']),
            'level' => (int) $validated['level'],
            'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'Kelas "'.$validated['name'].'" berhasil ditambahkan!');
    }

    /**
     * Perbarui data kelas.
     */
    public function update(Request $request, Classroom $classroom): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:classrooms,name,'.$classroom->id],
            'level' => ['required', 'integer', 'min:1', 'max:12'],
            'description' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kelas wajib diisi.',
            'name.unique' => 'Nama kelas tersebut sudah digunakan kelas lain.',
            'level.required' => 'Tingkat jenjang kelas wajib dipilih.',
        ]);

        $oldName = $classroom->name;
        $newName = trim($validated['name']);

        // Sesi menyimpan NAMA kelas (bukan id). Saat nama kelas diganti, riwayat sesinya ikut
        // dipindah agar Laporan Nilai & filter kelas tidak terpecah (mis. "7A" lama vs "7" baru).
        DB::transaction(function () use ($classroom, $validated, $request, $oldName, $newName) {
            $classroom->update([
                'name' => $newName,
                'level' => (int) $validated['level'],
                'description' => ! empty($validated['description']) ? trim($validated['description']) : null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($oldName !== $newName) {
                GameSession::where('class_name', $oldName)->update(['class_name' => $newName]);
            }
        });

        return redirect()->route('admin.classrooms.index')
            ->with('success', 'Data kelas "'.$classroom->name.'" berhasil diperbarui!');
    }

    /**
     * Hapus kelas dari database.
     */
    public function destroy(Classroom $classroom): RedirectResponse
    {
        $name = $classroom->name;
        $sessionCount = $classroom->sessions()->count();

        $classroom->delete();

        $msg = 'Kelas "'.$name.'" berhasil dihapus.';
        if ($sessionCount > 0) {
            $msg .= " ({$sessionCount} riwayat sesi terdahulu tetap aman tersimpan).";
        }

        return redirect()->route('admin.classrooms.index')
            ->with('success', $msg);
    }
}
