// public/js/qm-animations.js
const qmReduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;


// ... (kode qmAnim dan fungsi countUp tetap biarkan di atasnya) ...
const qmAnim = {
    // Animasi angka statistik menghitung naik
    countUp(el, from, to, duration = 800) {
        if (qmReduce) {
            el.textContent = to;
            return;
        }
        const start = performance.now();
        const step = (now) => {
            const p = Math.min((now - start) / duration, 1);
            el.textContent = Math.round(from + (to - from) * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    },

    

    // Efek pop/scale kartu saat aksi
    cardPop(el) {
        if (qmReduce) return;
        el.animate([
            { transform: 'scale(1)' },
            { transform: 'scale(0.98)' },
            { transform: 'scale(1)' }
        ], {
            duration: 150,
            easing: 'ease-out'
        });
    }
};

document.addEventListener('DOMContentLoaded', () => {
    // Trigger countUp pada semua elemen statistik
    document.querySelectorAll('[data-counter]').forEach(el => {
        const targetVal = parseInt(el.getAttribute('data-counter'), 10) || 0;
        qmAnim.countUp(el, 0, targetVal);
    });
});


document.addEventListener('DOMContentLoaded', () => {
    // 1. Trigger countUp pada semua elemen statistik
    document.querySelectorAll('[data-counter]').forEach(el => {
        const targetVal = parseInt(el.getAttribute('data-counter'), 10) || 0;
        qmAnim.countUp(el, 0, targetVal);
    });

    // 2. Logika Modal Sesi Game
    const modal = document.getElementById('modalSesi');
    const modalContent = document.getElementById('modalSesiContent');
    const btnBuatSesi = document.getElementById('btnBuatSesi');
    const btnsTutupModal = document.querySelectorAll('.btnTutupModalSesi');
    const backdropModal = document.querySelector('#modalSesi > div'); // Elemen div pertama (backdrop)

    // Fungsi Buka Modal
    function openModal() {
        if(!modal) return;
        modal.classList.remove('opacity-0', 'pointer-events-none');
        modalContent.classList.remove('scale-95');
        
        // Animasi pop dari objek qmAnim (opsional)
        qmAnim.cardPop(modalContent);
    }

    // Fungsi Tutup Modal
    function closeModal() {
        if(!modal) return;
        modal.classList.add('opacity-0', 'pointer-events-none');
        modalContent.classList.add('scale-95');
    }

    // Pasang Event Listener jika elemennya ada di halaman
    if (btnBuatSesi) {
        btnBuatSesi.addEventListener('click', openModal);
    }

    if (btnsTutupModal.length > 0) {
        btnsTutupModal.forEach(btn => {
            btn.addEventListener('click', closeModal);
        });
    }

    if (backdropModal) {
        backdropModal.addEventListener('click', closeModal);
    }
});

// Trigger Modal Sesi Game dari Sidebar
    const btnBuatSesiSidebar = document.getElementById('btnBuatSesiSidebar');
    if (btnBuatSesiSidebar) {
        btnBuatSesiSidebar.addEventListener('click', openModal);
    }

    // Trigger Dropdown Profil Top Bar
    const profileBtn = document.getElementById('profileDropdownBtn');
    const profileMenu = document.getElementById('profileDropdownMenu');
    
    if (profileBtn && profileMenu) {
        profileBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            profileMenu.classList.toggle('opacity-0');
            profileMenu.classList.toggle('pointer-events-none');
            profileMenu.classList.toggle('scale-95');
        });
        
        document.addEventListener('click', (e) => {
            if (!profileBtn.contains(e.target) && !profileMenu.contains(e.target)) {
                profileMenu.classList.add('opacity-0', 'pointer-events-none', 'scale-95');
            }
        });
    }
