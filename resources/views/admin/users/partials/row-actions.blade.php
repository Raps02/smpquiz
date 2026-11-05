<div class="inline-flex items-center gap-1.5">
    <button type="button" class="btnEditUser ui-btn ui-btn-secondary ui-btn-sm"
            data-id="{{ $usr->id }}" data-name="{{ $usr->name }}" data-email="{{ $usr->email }}" data-role="{{ $usr->role }}"
            data-subjects="{{ json_encode($usr->approvedSubjects->pluck('id')) }}">Ubah</button>
    @if($usr->id !== Auth::id())
        <details class="ui-menu">
            <summary class="ui-btn ui-btn-ghost ui-btn-sm ui-btn-icon" aria-label="Aksi lain untuk {{ $usr->name }}">
                <i data-lucide="ellipsis" class="h-4 w-4" aria-hidden="true"></i>
            </summary>
            <div class="ui-menu-panel w-56">
                <form method="POST" action="{{ route('admin.users.send_invite', $usr) }}" class="m-0">
                    @csrf
                    <button type="submit" class="ui-menu-item w-full text-left">Kirim ulang email akun</button>
                </form>
                <button type="button" class="btnDeleteUser ui-menu-item is-danger w-full text-left"
                        data-id="{{ $usr->id }}" data-name="{{ $usr->name }}"
                        data-quizzes="{{ $usr->quizzes_count }}" data-sessions="{{ $usr->sessions_count }}">Hapus akun</button>
            </div>
        </details>
    @endif
</div>
