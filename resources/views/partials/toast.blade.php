<!-- Toast Notification Container (M3 / Mobbin Pattern) -->
<div id="toastContainer" class="fixed top-5 right-5 z-[9999] flex flex-col gap-3 pointer-events-none max-w-sm w-full px-4 sm:px-0" aria-live="polite" aria-atomic="true">
    @if(session('success'))
        <div class="toast-item pointer-events-auto flex items-start gap-3 p-4 bg-white border border-emerald-200 text-slate-800 rounded-2xl shadow-xl ring-1 ring-emerald-500/10 transform transition-all duration-300 translate-y-0 opacity-100" role="alert">
            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-brand-emerald flex items-center justify-center shrink-0">
                <i data-lucide="circle-check" class="w-5 h-5 text-emerald-600" aria-hidden="true"></i>
            </div>
            <div class="flex-1 text-sm font-semibold pt-1">
                {{ session('success') }}
            </div>
            <button type="button" class="text-slate-400 hover:text-slate-600 p-1" onclick="this.closest('.toast-item').remove()" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>
    @endif

    @if(session('error') || $errors->any())
        <div class="toast-item pointer-events-auto flex items-start gap-3 p-4 bg-white border border-rose-200 text-slate-800 rounded-2xl shadow-xl ring-1 ring-rose-500/10 transform transition-all duration-300 translate-y-0 opacity-100" role="alert">
            <div class="w-8 h-8 rounded-xl bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                <i data-lucide="triangle-alert" class="w-5 h-5 text-rose-600" aria-hidden="true"></i>
            </div>
            <div class="flex-1 text-sm font-semibold pt-1">
                {{ session('error') ?? $errors->first() }}
            </div>
            <button type="button" class="text-slate-400 hover:text-slate-600 p-1" onclick="this.closest('.toast-item').remove()" aria-label="Tutup notifikasi">
                <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
            </button>
        </div>
    @endif
</div>

<script>
    (function() {
        const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        window.showToast = function(message, type = 'success', duration = 3500) {
            const container = document.getElementById('toastContainer');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'toast-item pointer-events-auto flex items-start gap-3 p-4 bg-white rounded-2xl shadow-xl border transform transition-all duration-300 opacity-0 ' + (
                prefersReduced ? '' : 'translate-x-8'
            );
            toast.setAttribute('role', 'alert');

            let iconName = 'circle-check';
            let iconBg = 'bg-emerald-100 text-emerald-600';
            let borderClass = 'border-emerald-200 ring-1 ring-emerald-500/10';

            if (type === 'error') {
                iconName = 'triangle-alert';
                iconBg = 'bg-rose-100 text-rose-600';
                borderClass = 'border-rose-200 ring-1 ring-rose-500/10';
            } else if (type === 'info') {
                iconName = 'info';
                iconBg = 'bg-blue-100 text-blue-600';
                borderClass = 'border-blue-200 ring-1 ring-blue-500/10';
            } else if (type === 'warning') {
                iconName = 'circle-alert';
                iconBg = 'bg-amber-100 text-amber-600';
                borderClass = 'border-amber-200 ring-1 ring-amber-500/10';
            }

            toast.classList.add(...borderClass.split(' '));

            toast.innerHTML = `
                <div class="w-8 h-8 rounded-xl ${iconBg} flex items-center justify-center shrink-0">
                    <i data-lucide="${iconName}" class="w-4 h-4" aria-hidden="true"></i>
                </div>
                <div class="flex-1 text-sm font-semibold text-slate-800 pt-1 leading-snug">
                    ${message}
                </div>
                <button type="button" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg" aria-label="Tutup notifikasi">
                    <i data-lucide="x" class="w-4 h-4" aria-hidden="true"></i>
                </button>
            `;

            container.appendChild(toast);
            if (typeof lucide !== 'undefined') {
                lucide.createIcons();
            }

            // Animate in
            requestAnimationFrame(() => {
                toast.classList.remove('opacity-0', 'translate-x-8');
                toast.classList.add('opacity-100', 'translate-x-0');
            });

            // Close button
            const closeBtn = toast.querySelector('button');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => dismissToast(toast));
            }

            // Auto dismiss
            const timer = setTimeout(() => dismissToast(toast), duration);

            function dismissToast(el) {
                clearTimeout(timer);
                el.classList.add('opacity-0', prefersReduced ? 'opacity-0' : 'translate-x-8');
                setTimeout(() => el.remove(), 300);
            }
        };

        // Auto dismiss existing session toasts
        document.querySelectorAll('.toast-item').forEach(toast => {
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-x-8');
                setTimeout(() => toast.remove(), 300);
            }, 4000);
        });
    })();
</script>
