<div class="inline-flex shrink-0 items-center gap-1.5">
    <button type="button" class="btnEditSubject ui-btn ui-btn-secondary ui-btn-sm"
            data-id="{{ $subject->id }}" data-name="{{ $subject->name }}" data-code="{{ $subject->code }}" data-description="{{ $subject->description }}">Ubah</button>
    <details class="ui-menu">
        <summary class="ui-btn ui-btn-ghost ui-btn-sm ui-btn-icon" aria-label="Aksi lain untuk {{ $subject->name }}">
            <i data-lucide="ellipsis" class="h-4 w-4" aria-hidden="true"></i>
        </summary>
        <div class="ui-menu-panel w-44">
            <button type="button" class="btnDeleteSubject ui-menu-item is-danger w-full text-left"
                    data-id="{{ $subject->id }}" data-name="{{ $subject->name }}" data-quizzes="{{ $subject->quizzes_count }}">Hapus mapel</button>
        </div>
    </details>
</div>
