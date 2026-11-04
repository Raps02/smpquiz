<?php

namespace App\Http\Controllers;

use App\Models\Subject;
use App\Models\User;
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
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email sekolah wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah digunakan oleh akun lain.',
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

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->save();

        return redirect()->route('settings.index')
            ->with('success', 'Profil dan foto akun berhasil diperbarui!');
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
