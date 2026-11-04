{{--
    Kirim jawaban murid ke server untuk dinilai (tiap soal sekali; server menolak jawaban ganda).
    Diadaptasi dari versi rekan ke API yang berlaku: task_id "q_{nomor soal}" + option_index.
    Parameter: $roomCode, $isHost. Tidak aktif untuk guru dan preview (DEMO99).
--}}
<script>
    window.GameAnswers = (function () {
        const room = @json((string) ($roomCode ?? ''));
        const active = @json(empty($isHost)) && !!room && room !== 'DEMO99';
        const csrf = @json(csrf_token());
        const submitUrl = `/game/${encodeURIComponent(room)}/submit-task`;

        // answerIndex null = tidak menjawab (waktu habis). Gagal jaringan/server diulang 1, 2, 4, 8, 16 detik;
        // penolakan (403/409/422) tidak diulang karena memang ditolak server.
        function submit(questionIndex, answerIndex, attempt = 0) {
            if (!active) return;
            fetch(submitUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({
                    task_id: `q_${questionIndex}`,
                    option_index: answerIndex,
                    answer_index: answerIndex,
                }),
            }).then((res) => {
                if (res.status >= 500 || res.status === 429) throw new Error(`HTTP ${res.status}`);
            }).catch((err) => {
                if (attempt >= 5) { console.warn('Jawaban gagal terkirim:', err); return; }
                setTimeout(() => submit(questionIndex, answerIndex, attempt + 1), 1000 * 2 ** attempt);
            });
        }

        // Daftar jawaban milik murid ini untuk melanjutkan game setelah muat ulang.
        // API saat ini belum menyediakannya, jadi selalu kosong (game dimulai dari awal).
        async function mine() {
            return [];
        }

        return { active, submit, mine };
    })();
</script>
