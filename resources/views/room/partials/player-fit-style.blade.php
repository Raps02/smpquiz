{{--
    Tampilan murid (Gawai Siswa) di Kuis Layar Bersama: dirancang untuk HP (kolom sempit, tombol tinggi).
    Di monitor lab yang resolusinya kecil / browser di-zoom, tombol C & D jatuh di bawah layar.
    Di layar pendek yang cukup lebar: kolom dilebarkan, 4 tombol jawaban sebaris, teks tetap besar.
--}}
<style>
    #playerQuestionText { font-size: 15px; line-height: 1.4; }
    @media (min-width: 640px) { #playerQuestionText { font-size: 16px; } }
    #playerButtonsGrid .kahoot-btn span[id^="btnLabel"] { font-size: 15px; }

    @media (max-height: 720px) and (min-width: 600px) {
        #playerSection {
            max-width: 56rem !important;
            min-height: 0 !important;
            justify-content: flex-start !important;
            gap: 6px;
            padding-top: 10px !important;
            padding-bottom: 10px !important;
        }
        #playerButtonsGrid { margin: 4px 0 !important; gap: 10px !important; }
        #playerButtonsGrid .kahoot-btn { min-height: 72px !important; padding: 8px 6px !important; }
        #playerButtonsGrid .kahoot-btn svg { width: 22px !important; height: 22px !important; margin-bottom: 2px !important; }
        #playerLockedBanner, #playerResultBanner { margin: 4px 0 !important; padding: 8px 12px !important; }
    }
    @media (max-height: 720px) and (min-width: 760px) {
        #playerButtonsGrid { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; }
    }
</style>
