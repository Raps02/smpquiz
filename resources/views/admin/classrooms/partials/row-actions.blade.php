<div class="inline-flex shrink-0 items-center gap-1.5">
    <button type="button" class="btnEditClass ui-btn ui-btn-secondary ui-btn-sm"
            data-id="{{ $cls->id }}" data-name="{{ $cls->name }}" data-level="{{ $cls->level }}"
            data-description="{{ $cls->description }}" data-active="{{ $cls->is_active ? '1' : '0' }}">Ubah</button>
    <details class="ui-menu">
        <summary class="ui-btn ui-btn-ghost ui-btn-sm ui-btn-icon" aria-label="Aksi lain untuk kelas {{ $cls->name }}">
            <i data-lucide="ellipsis" class="h-4 w-4" aria-hidden="true"></i>
        </summary>
        <div class="ui-menu-panel w-44">
            <button type="button" class="btnDeleteClass ui-menu-item is-danger w-full text-left"
                    data-id="{{ $cls->id }}" data-name="{{ $cls->name }}" data-sessions="{{ $cls->sessions_count }}">Hapus kelas</button>
        </div>
    </details>
</div>
