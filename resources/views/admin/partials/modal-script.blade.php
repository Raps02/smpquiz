<script>
    /** Buka/tutup modal admin. Mengembalikan { open, close }. */
    window.bindAdminModal = function (modalId, cardId, openBtnsSelector, closeBtnsSelector) {
        const modal = document.getElementById(modalId);
        const card = document.getElementById(cardId);
        const open = () => {
            if (!modal) return;
            modal.classList.remove('hidden');
            requestAnimationFrame(() => {
                modal.classList.replace('opacity-0', 'opacity-100');
                card?.classList.replace('scale-95', 'scale-100');
                modal.querySelector('input:not([type=hidden]):not([type=checkbox]), select, textarea')?.focus();
            });
        };
        const close = () => {
            if (!modal) return;
            modal.classList.replace('opacity-100', 'opacity-0');
            card?.classList.replace('scale-100', 'scale-95');
            setTimeout(() => modal.classList.add('hidden'), 200);
        };
        document.querySelectorAll(openBtnsSelector).forEach(b => b.addEventListener('click', open));
        document.querySelectorAll(closeBtnsSelector).forEach(b => b.addEventListener('click', close));
        modal?.querySelector('.modalBackdrop')?.addEventListener('click', close);
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) close(); });
        return { open, close };
    };
</script>
