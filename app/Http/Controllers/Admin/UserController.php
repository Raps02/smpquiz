<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna (Guru & Admin) beserta metrik & antrean pengajuan mapel.
     */
    public function index(Request $request): View
    {
        $query = User::with(['approvedSubjects', 'pendingSubjects'])
            ->withCount(['quizzes', 'sessions'])
            ->latest();

        if ($request->filled('role') && in_array($request->role, ['guru', 'admin'])) {
            $query->where('role', $request->role);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('role', 'like', "%{$search}%")
                    ->orWhereHas('approvedSubjects', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $users = $query->paginate(10)->withQueryString();

        // Metrik Bento
        $totalUsers = User::count();
        $totalTeachers = User::where('role', 'guru')->count();
        $totalAdmins = User::where('role', 'admin')->count();
        $activeTeachers = User::where('role', 'guru')
            ->whereHas('sessions')
            ->count();

        // Seluruh master mata pelajaran untuk modal assign langsung oleh Admin
        $allSubjects = Subject::orderBy('name')->get();

        // Seluruh antrean pengajuan mata pelajaran oleh guru yang berstatus pending
        $pendingRequests = DB::table('subject_user')
            ->join('users', 'subject_user.user_id', '=', 'users.id')
            ->join('subjects', 'subject_user.subject_id', '=', 'subjects.id')
            ->where('subject_user.status', 'pending')
            ->select(
                'subject_user.id as pivot_id',
                'users.id as user_id',
                'users.name as teacher_name',
                'users.email as teacher_email',
                'users.avatar as teacher_avatar',
                'subjects.id as subject_id',
                'subjects.name as subject_name',
                'subjects.code as subject_code',
                'subject_user.notes',
                'subject_user.created_at'
            )
            ->latest('subject_user.created_at')
            ->get();

        return view('admin.users.index', compact(
            'users',
            'totalUsers',
            'totalTeachers',
            'totalAdmins',
            'activeTeachers',
            'allSubjects',
            'pendingRequests'
        ));
    }

    /**
     * Simpan akun pengajar atau admin baru dan tugaskan mapel (Direct Assign).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', 'in:guru,admin'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['exists:subjects,id'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        // Jika Admin langsung menugaskan mata pelajaran di awal
        if (! empty($request->input('subject_ids')) && $user->role === 'guru') {
            $syncData = [];
            foreach ($request->input('subject_ids') as $subjectId) {
                $syncData[$subjectId] = ['status' => 'approved'];
            }
            $user->subjects()->attach($syncData);
        }

        $roleText = $user->role === 'admin' ? 'Administrator' : 'Pengajar';

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$roleText} baru \"{$user->name}\" berhasil dibuat!");
    }

    /**
     * Perbarui data akun pengguna & mata pelajaran yang diampu (Direct Assign).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'role' => ['required', 'string', 'in:guru,admin'],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['exists:subjects,id'],
        ]);

        $data = [
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        // Update mata pelajaran yang ditugaskan jika guru
        if ($user->role === 'guru') {
            $syncData = [];
            foreach ($request->input('subject_ids', []) as $subjectId) {
                $syncData[$subjectId] = ['status' => 'approved'];
            }
            $user->subjects()->sync($syncData);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "Data akun \"{$user->name}\" berhasil diperbarui!");
    }

    /**
     * Setujui pengajuan mata pelajaran dari guru (Jalur Request Approval).
     */
    public function approveSubjectRequest(User $user, Subject $subject): RedirectResponse
    {
        $user->subjects()->updateExistingPivot($subject->id, [
            'status' => 'approved',
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', "Pengajuan mata pelajaran \"{$subject->name}\" untuk {$user->name} berhasil disetujui!");
    }

    /**
     * Tolak pengajuan mata pelajaran dari guru (Jalur Request Approval).
     */
    public function rejectSubjectRequest(User $user, Subject $subject): RedirectResponse
    {
        $user->subjects()->updateExistingPivot($subject->id, [
            'status' => 'rejected',
        ]);

        return redirect()->route('admin.users.index')
            ->with('info', "Pengajuan mata pelajaran \"{$subject->name}\" untuk {$user->name} telah ditolak.");
    }

    /**
     * Hapus akun pengguna secara aman.
     * Rules Keamanan Data Sekolah:
     * Seluruh bank soal dan riwayat sesi dialihkan kepemilikannya ke Admin,
     * agar nilai ujian siswa di kelas tidak terhapus / hilang!
     */
    public function destroy(User $user): RedirectResponse
    {
        // Cegah menghapus akun diri sendiri yang sedang login
        if ($user->id === Auth::id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun Anda sendiri saat sedang masuk.');
        }

        $userName = $user->name;
        $adminId = Auth::id();

        DB::transaction(function () use ($user, $adminId) {
            // Amankan bank soal & sesi kuis agar nilai siswa tidak hilang
            Quiz::where('user_id', $user->id)->update(['user_id' => $adminId]);
            GameSession::where('user_id', $user->id)->update(['user_id' => $adminId]);

            // Hapus user
            $user->delete();
        });

        return redirect()->route('admin.users.index')
            ->with('success', "Akun \"{$userName}\" berhasil dihapus. Bank soal dan riwayat nilai siswa telah dialihkan ke Admin demi menjaga integritas data rapor sekolah.");
    }
}
