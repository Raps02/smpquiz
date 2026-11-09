<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Controllers\PasswordResetController;
use App\Models\GameSession;
use App\Models\Quiz;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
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
            // Opsional: kosong = guru membuat kata sandi sendiri lewat tautan di email.
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'subject_ids' => ['nullable', 'array'],
            'subject_ids.*' => ['exists:subjects,id'],
        ]);

        $user = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role' => $validated['role'],
            // Tanpa kata sandi dari admin: kata sandi acak yang tidak diketahui siapa pun sampai guru membuatnya.
            'password' => Hash::make(! empty($validated['password']) ? $validated['password'] : Str::password(32)),
        ]);

        // Kata sandi dibuat admin, jadi pemilik akun wajib menggantinya saat pertama masuk.
        $user->forceFill(['must_change_password' => true])->save();

        // Jika Admin langsung menugaskan mata pelajaran di awal
        if (! empty($request->input('subject_ids')) && $user->role === 'guru') {
            $syncData = [];
            foreach ($request->input('subject_ids') as $subjectId) {
                $syncData[$subjectId] = ['status' => 'approved'];
            }
            $user->subjects()->attach($syncData);
        }

        $roleText = $user->role === 'admin' ? 'Administrator' : 'Pengajar';
        $emailed = PasswordResetController::sendAccountInvite($user);
        $emailNote = $emailed
            ? " Tautan buat kata sandi sudah dikirim ke {$user->email}."
            : ' Email belum terkirim (periksa pengaturan email), gunakan "Kirim ulang email akun" atau beri kata sandi sementara.';

        return redirect()->route('admin.users.index')
            ->with($emailed ? 'success' : 'error', "Akun {$roleText} baru \"{$user->name}\" berhasil dibuat.".$emailNote);
    }

    /** Batas baris per sekali impor agar permintaan tetap ringan. */
    private const IMPORT_MAX_ROWS = 200;

    /** Panjang maksimal nama mapel baru yang dibuat otomatis lewat impor. */
    private const IMPORT_SUBJECT_MAX_LENGTH = 60;

    /**
     * Impor banyak akun guru sekaligus dari Excel/CSV.
     *
     * File dibaca di browser (SheetJS) lalu dikirim sebagai JSON `rows`; setiap baris divalidasi
     * ulang di sini. Baris yang valid dibuat sebagai akun guru yang wajib ganti kata sandi,
     * baris yang salah dilewati beserta alasannya. Kata sandi kosong dibuatkan otomatis.
     */
    public function import(Request $request): JsonResponse
    {
        $request->validate([
            'rows' => ['required', 'array', 'min:1', 'max:'.self::IMPORT_MAX_ROWS],
            'rows.*' => ['array'],
        ], [
            'rows.required' => 'File tidak berisi data guru.',
            'rows.min' => 'File tidak berisi data guru.',
            'rows.max' => 'Maksimal '.self::IMPORT_MAX_ROWS.' guru per sekali impor. Bagi file menjadi beberapa bagian.',
        ]);

        // Peta mapel: nama atau kode (tanpa beda huruf besar/kecil) -> id
        $subjectMap = [];
        foreach (Subject::all(['id', 'name', 'code']) as $subject) {
            $subjectMap[Str::lower(trim($subject->name))] = $subject->id;
            if ($subject->code) {
                $subjectMap[Str::lower(trim($subject->code))] = $subject->id;
            }
        }

        $created = [];
        $failed = [];
        $seenEmails = [];
        $createdSubjects = [];

        foreach (array_values($request->input('rows')) as $index => $raw) {
            $rowNumber = (int) ($raw['row'] ?? ($index + 2)); // baris di file (baris 1 = judul kolom)
            $name = trim((string) ($raw['name'] ?? ''));
            $email = Str::lower(trim((string) ($raw['email'] ?? '')));
            $password = trim((string) ($raw['password'] ?? ''));
            $subjectsRaw = trim((string) ($raw['subjects'] ?? ''));

            $validator = Validator::make(
                ['name' => $name, 'email' => $email, 'password' => $password === '' ? null : $password],
                [
                    'name' => ['required', 'string', 'max:255'],
                    'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                    'password' => ['nullable', 'string', 'min:8', 'max:72'],
                ],
                [
                    'name.required' => 'Nama kosong.',
                    'email.required' => 'Email kosong.',
                    'email.email' => 'Format email tidak valid.',
                    'email.unique' => 'Email sudah terdaftar.',
                    'password.min' => 'Kata sandi kurang dari 8 karakter.',
                    'password.max' => 'Kata sandi terlalu panjang.',
                ]
            );

            $reasons = $validator->fails() ? $validator->errors()->all() : [];

            if ($email !== '' && isset($seenEmails[$email])) {
                $reasons[] = 'Email muncul lebih dari sekali di file (baris '.$seenEmails[$email].').';
            }

            // Mapel yang sudah ada dicocokkan lewat nama/kode; yang belum ada dibuat otomatis
            // (setelah barisnya lolos validasi) agar guru bisa langsung memakai web tanpa mengajukan.
            $subjectIds = [];
            $newSubjectNames = [];
            if ($subjectsRaw !== '') {
                foreach (preg_split('/[,;]+/', $subjectsRaw) as $part) {
                    $label = trim(preg_replace('/\s+/u', ' ', $part));
                    $key = Str::lower($label);
                    if ($key === '') {
                        continue;
                    }
                    if (isset($subjectMap[$key])) {
                        $subjectIds[$subjectMap[$key]] = ['status' => 'approved'];
                    } elseif (mb_strlen($label) > self::IMPORT_SUBJECT_MAX_LENGTH) {
                        $reasons[] = 'Nama mata pelajaran terlalu panjang (maks. '.self::IMPORT_SUBJECT_MAX_LENGTH." karakter): {$label}.";
                    } else {
                        $newSubjectNames[$key] = $label;
                    }
                }
            }

            if ($reasons) {
                $failed[] = ['row' => $rowNumber, 'name' => $name, 'email' => $email, 'reasons' => $reasons];

                continue;
            }

            $seenEmails[$email] = $rowNumber;
            $generated = $password === '';
            $plainPassword = $generated ? Str::password(10, symbols: false) : $password;

            $newUser = null;
            DB::transaction(function () use ($name, $email, $plainPassword, &$subjectIds, $newSubjectNames, &$subjectMap, &$createdSubjects, &$newUser) {
                foreach ($newSubjectNames as $key => $label) {
                    $subject = Subject::firstOrCreate(['name' => $label]);
                    if ($subject->wasRecentlyCreated) {
                        $createdSubjects[] = $subject->name;
                    }
                    $subjectMap[$key] = $subject->id;
                    $subjectIds[$subject->id] = ['status' => 'approved'];
                }

                $user = $newUser = User::create([
                    'name' => $name,
                    'email' => $email,
                    'role' => 'guru',
                    'password' => Hash::make($plainPassword),
                ]);
                $user->forceFill(['must_change_password' => true])->save();

                if ($subjectIds) {
                    $user->subjects()->attach($subjectIds);
                }
            });

            $created[] = [
                'row' => $rowNumber,
                'name' => $name,
                'email' => $email,
                // Kata sandi hanya dikembalikan bila dibuat otomatis, agar admin bisa membagikannya.
                'password' => $generated ? $plainPassword : null,
                // Tautan "Buat kata sandi" dikirim ke email guru.
                'emailed' => $newUser ? PasswordResetController::sendAccountInvite($newUser) : false,
            ];
        }

        $emailedCount = count(array_filter(array_column($created, 'emailed')));
        $message = count($created).' akun guru dibuat'.(count($failed) ? ', '.count($failed).' baris dilewati' : '')
            .($created ? ". Email akun terkirim ke {$emailedCount} dari ".count($created).' guru.' : '.')
            .($createdSubjects ? ' Mata pelajaran baru ditambahkan: '.implode(', ', $createdSubjects).'.' : '');

        return response()->json([
            'success' => true,
            'message' => $message,
            'created' => $created,
            'failed' => $failed,
            'created_subjects' => $createdSubjects,
        ]);
    }

    /**
     * Kirim ulang email berisi tautan buat kata sandi (mis. tautan lama kedaluwarsa / email tidak sampai).
     */
    public function sendInvite(User $user): RedirectResponse
    {
        $ok = PasswordResetController::sendAccountInvite($user);

        return redirect()->route('admin.users.index')->with(
            $ok ? 'success' : 'error',
            $ok ? "Tautan buat kata sandi dikirim ulang ke {$user->email}." : 'Email belum terkirim. Periksa pengaturan email (BREVO_API_KEY & pengirim terverifikasi).'
        );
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
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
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

        // Kata sandi direset admin untuk akun orang lain: pemiliknya wajib menggantinya lagi.
        if (! empty($validated['password']) && $user->id !== Auth::id()) {
            $user->forceFill(['must_change_password' => true])->save();
        }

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
        $updated = $user->subjects()->updateExistingPivot($subject->id, [
            'status' => 'approved',
        ]);

        if ($updated) {
            $this->notifySubjectDecision($user, new AppNotification(
                title: 'Pengajuan Mata Pelajaran Disetujui',
                message: "Pengajuan mata pelajaran \"{$subject->name}\" Anda telah disetujui Administrator.",
                url: route('settings.index'),
                type: 'success',
                icon: 'check-circle'
            ));
        }

        return redirect()->route('admin.users.index')
            ->with('success', "Pengajuan mata pelajaran \"{$subject->name}\" untuk {$user->name} berhasil disetujui!");
    }

    /**
     * Tolak pengajuan mata pelajaran dari guru (Jalur Request Approval).
     */
    public function rejectSubjectRequest(User $user, Subject $subject): RedirectResponse
    {
        $updated = $user->subjects()->updateExistingPivot($subject->id, [
            'status' => 'rejected',
        ]);

        if ($updated) {
            $this->notifySubjectDecision($user, new AppNotification(
                title: 'Pengajuan Mata Pelajaran Ditolak',
                message: "Pengajuan mata pelajaran \"{$subject->name}\" Anda ditolak Administrator. Anda dapat mengajukannya kembali dari halaman Pengaturan.",
                url: route('settings.index'),
                type: 'error',
                icon: 'x-circle'
            ));
        }

        return redirect()->route('admin.users.index')
            ->with('info', "Pengajuan mata pelajaran \"{$subject->name}\" untuk {$user->name} telah ditolak.");
    }

    /** Kirim notifikasi keputusan pengajuan ke guru; kegagalan notifikasi tidak menggagalkan aksi admin. */
    private function notifySubjectDecision(User $teacher, AppNotification $notification): void
    {
        try {
            $teacher->notify($notification);
        } catch (\Throwable $e) {
            // Abaikan jika notifikasi/broadcasting bermasalah
        }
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
