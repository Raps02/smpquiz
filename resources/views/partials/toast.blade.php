<!-- Notifikasi singkat (toast). Warna garis kiri menandai jenis: hijau sukses, merah gagal, kuning peringatan, abu info. -->
<div id="toastContainer" class="pointer-events-none fixed inset-x-4 bottom-4 z-[9999] flex flex-col gap-2 sm:inset-x-auto sm:bottom-auto sm:right-6 sm:top-20 sm:w-[360px]" aria-live="polite" aria-atomic="false">
    @if(session('success'))
        <div class="toast-item pointer-events-auto flex items-start gap-3 rounded-lg border border-line border-l-4 border-l-school bg-sheet px-4 py-3 shadow-lg shadow-black/10" role="status">
            <p class="flex-1 text-sm font-medium text-ink">{{ session('success') }}</p>
            <button type="button" class="-my-1 -mr-2 rounded-md px-2 py-1 text-[13px] font-semibold text-ink-3 hover:text-ink" onclick="this.closest('.toast-item').remove()">Tutup</button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="toast-item pointer-events-auto flex items-start gap-3 rounded-lg border border-line border-l-4 border-l-danger bg-sheet px-4 py-3 shadow-lg shadow-black/10" role="alert">
            <p class="flex-1 text-sm font-medium text-ink">{{ session('error') ?? $errors->first() }}</p>
            <button type="button" class="-my-1 -mr-2 rounded-md px-2 py-1 text-[13px] font-semibold text-ink-3 hover:text-ink" onclick="this.closest('.toast-item').remove()">Tutup</button>
        </div>
    @endif
</div>

<script>
    (function () {
        const stripe = { success: 'border-l-school', error: 'border-l-danger', warning: 'border-l-marker', info: 'border-l-line-strong' };

        window.showToast = function (message, type = 'success', duration = 3500) {
            const container = document.getElementById('toastContainer');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'toast-item pointer-events-auto flex items-start gap-3 rounded-lg border border-line border-l-4 bg-sheet px-4 py-3 shadow-lg shadow-black/10 opacity-0 translate-y-1 transition duration-150 ease-out ' + (stripe[type] || stripe.info);
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

            const text = document.createElement('p');
            text.className = 'flex-1 text-sm font-medium text-ink';
            text.textContent = String(message ?? '');

            const close = document.createElement('button');
            close.type = 'button';
            close.className = '-my-1 -mr-2 rounded-md px-2 py-1 text-[13px] font-semibold text-ink-3 hover:text-ink';
            close.textContent = 'Tutup';

            toast.append(text, close);
            container.appendChild(toast);
            requestAnimationFrame(() => toast.classList.remove('opacity-0', 'translate-y-1'));

            const dismiss = () => {
                clearTimeout(timer);
                toast.classList.add('opacity-0');
                setTimeout(() => toast.remove(), 160);
            };
            close.addEventListener('click', dismiss);
            const timer = setTimeout(dismiss, duration);
        };

        document.querySelectorAll('#toastContainer .toast-item').forEach(toast => {
            setTimeout(() => {
                toast.classList.add('opacity-0', 'transition', 'duration-150');
                setTimeout(() => toast.remove(), 160);
            }, 4500);
        });
    })();
</script>
