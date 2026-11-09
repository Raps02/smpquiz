<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $allSubjects = Subject::orderBy('name')->get();
        $approvedSubjects = $user ? $user->approvedSubjects()->get() : collect();
        $pendingSubjects = $user ? $user->pendingSubjects()->get() : collect();

        return view('settings.index', compact('user', 'allSubjects', 'approvedSubjects', 'pendingSubjects'));
    }

    /**
     * Perbarui data profil dan unggah foto profil (avatar) pengajar.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'avatar.image' => 'File foto profil harus berupa file gambar.',
            'avatar.mimes' => 'Format gambar yang didukung adalah JPEG, PNG, JPG, WEBP, atau GIF.',
            'avatar.max' => 'Ukuran file foto profil maksimal 2 MB.',
        ]);

        // Proses unggah foto profil baru
        if ($request->hasFile('avatar')) {
            // Hapus avatar lama jika bukan default dan ada di storage
            if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
                Storage::disk('public')->delete($user->avatar);
            }

            $avatarPath = $request->file('avatar')->store('avatars', 'public');
            $user->avatar = $avatarPath;
        }

        // Email TIDAK diubah di sini (lihat updateEmail: wajib kata sandi & konfirmasi).
        $user->name = $validated['name'];
        $user->save();

        return redirect()->route('settings.index')
            ->with('success', 'Profil dan foto akun berhasil diperbarui!');
    }

    /**
     * Ganti email masuk. Wajib kata sandi saat ini (orang lain di laptop guru tidak bisa mengganti)
     * dan email baru diketik dua kali (salah ketik = guru tidak bisa masuk / tidak menerima email).
     */
    public function updateEmail(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'new_email' => ['required', 'string', 'email', 'max:255', 'confirmed', Rule::unique('users', 'email')->ignore($user->id)],
            'email_current_password' => ['required', 'string'],
        ], [
            'new_email.required' => 'Email baru wajib diisi.',
            'new_email.email' => 'Format email baru tidak valid.',
            'new_email.confirmed' => 'Ulangi email baru tidak sama.',
            'new_email.unique' => 'Email ini sudah dipakai akun lain.',
            'email_current_password.required' => 'Masukkan kata sandi saat ini.',
        ]);

        if (strtolower(trim($validated['new_email'])) === strtolower((string) $user->email)) {
            return back()->withErrors(['new_email' => 'Email baru sama dengan email Anda sekarang.'])->withInput($request->except('email_current_password'));
        }

        if (! Hash::check($validated['email_current_password'], $user->password)) {
            return back()->withErrors(['email_current_password' => 'Kata sandi saat ini salah.'])->withInput($request->except('email_current_password'));
        }

        $user->email = strtolower(trim($validated['new_email']));
        $user->save();

        return redirect()->route('settings.index')
            ->with('success', 'Email berhasil diganti. Gunakan email baru untuk masuk berikutnya.');
    }

    /**
     * Hapus foto avatar dan kembalikan ke avatar inisial otomatis.
     */
    public function destroyAvatar(): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        $user->avatar = null;
        $user->save();

        return redirect()->route('settings.index')
            ->with('success', 'Foto profil berhasil dihapus dan dikembalikan ke avatar default.');
    }

    /**
     * Perbarui kata sandi akun pengajar.
     */
    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
            'password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
        ]);

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])->withInput();
        }

        $user->password = Hash::make($request->password);
        $user->forceFill(['must_change_password' => false]);
        $user->save();

        return redirect()->route('settings.index')
            ->with('success', 'Kata sandi akun Anda berhasil diperbarui!');
    }

    /**
     * Guru mengajukan penugasan mata pelajaran ke Administrator Sekolah.
     */
    public function requestSubject(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $validated = $request->validate([
            'subject_id' => ['required', 'exists:subjects,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ], [
            'subject_id.required' => 'Pilih mata pelajaran yang ingin diajukan.',
            'subject_id.exists' => 'Mata pelajaran yang dipilih tidak terdaftar di sistem.',
        ]);

        $subject = Subject::findOrFail($validated['subject_id']);

        $existing = $user->subjects()->where('subject_id', $subject->id)->first();
        if ($existing) {
            $status = $existing->pivot->status;
            if ($status === 'approved') {
                return back()->with('warning', "Mata pelajaran \"{$subject->name}\" sudah resmi menjadi bidang studi yang Anda ampu.");
            }
            if ($status === 'pending') {
                return back()->with('info', "Pengajuan untuk \"{$subject->name}\" sedang menunggu persetujuan Administrator.");
            }
            $user->subjects()->updateExistingPivot($subject->id, [
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);
        } else {
            $user->subjects()->attach($subject->id, [
                'status' => 'pending',
                'notes' => $validated['notes'] ?? null,
            ]);
        }

        // Beri tahu semua admin bahwa ada pengajuan baru yang menunggu persetujuan.
        try {
            User::where('role', 'admin')->whereKeyNot($user->id)->get()
                ->each(fn (User $admin) => $admin->notify(new AppNotification(
                    title: 'Pengajuan Mata Pelajaran',
                    message: "{$user->name} mengajukan mata pelajaran \"{$subject->name}\". Tinjau di halaman Kelola Pengguna.",
                    url: route('admin.users.index'),
                    type: 'warning',
                    icon: 'inbox'
                )));
        } catch (\Throwable $e) {
            // Jangan gagalkan pengajuan jika notifikasi/broadcasting bermasalah
        }

        return redirect()->route('settings.index')
            ->with('success', "Pengajuan mata pelajaran \"{$subject->name}\" berhasil dikirim ke Administrator Sekolah!");
    }

    /**
     * Batalkan pengajuan mata pelajaran yang masih berstatus pending.
     */
    public function cancelSubjectRequest(Subject $subject): RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        $pivot = $user->subjects()->where('subjects.id', $subject->id)->first()?->pivot;

        if (! $pivot || $pivot->status !== 'pending') {
            return redirect()->route('settings.index')
                ->with('error', 'Hanya pengajuan mata pelajaran dengan status pending yang dapat dibatalkan.');
        }

        $user->subjects()->detach($subject->id);

        return redirect()->route('settings.index')
            ->with('success', "Pengajuan mata pelajaran \"{$subject->name}\" telah dibatalkan.");
    }
}
