<?php

namespace Database\Seeders;

use App\Models\Classroom;
use App\Models\GameSession;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\SessionParticipant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class EducationalDataSeeder extends Seeder
{
    public function run(): void
    {
        // Keamanan: data demo berisi akun guru ber-password tetap ("password") dan email publik.
        // Jangan pernah dibuat di production.
        if (app()->isProduction()) {
            $this->command?->warn('EducationalDataSeeder dilewati: tidak membuat akun demo di production.');

            return;
        }

        // 1. Akun Guru Utama
        $teacher = User::firstOrCreate(
            ['email' => 'guru@smpip.sch.id'],
            [
                'name' => 'Ahmad Subardjo, S.Pd.',
                'password' => Hash::make('password'),
                'role' => 'guru',
            ]
        );

        // 2. Paket Soal 1: Matematika Bilangan Bulat
        $quiz1 = Quiz::firstOrCreate(
            ['title' => 'Matematika Dasar Kelas 7 - Bilangan Bulat'],
            [
                'user_id' => $teacher->id,
                'subject' => 'matematika',
                'grade' => '7',
                'topic' => 'Operasi Hitung Bilangan Bulat Negatif & Positif',
                'difficulty' => 'Sedang',
                'description' => 'Evaluasi pemahaman konsep bilangan bulat, urutan operasi, dan pemecahan masalah kontekstual matematika SMP.',
                'duration_per_question' => 20,
            ]
        );

        if ($quiz1->questions()->count() === 0) {
            $qData1 = [
                [
                    'q' => 'Hasil dari (-15) + 8 × (-4) adalah...',
                    'ans' => 'A',
                    'opts' => [
                        ['kode' => 'A', 'teks' => '-47', 'benar' => true, 'penjelasan' => 'Tepat sekali! Perkalian dihitung dulu: 8 × (-4) = -32, lalu (-15) + (-32) = -47.'],
                        ['kode' => 'B', 'teks' => '-17', 'benar' => false, 'penjelasan' => 'Kurang tepat. Ingat aturan derajat operasi: hitung perkalian sebelum penjumlahan.'],
                        ['kode' => 'C', 'teks' => '17', 'benar' => false, 'penjelasan' => 'Belum tepat. Hasil perkalian bilangan positif dan negatif adalah bilangan negatif.'],
                        ['kode' => 'D', 'teks' => '47', 'benar' => false, 'penjelasan' => 'Kurang tepat. Perhatikan tanda minus pada kedua suku bilangan negatif.'],
                    ],
                ],
                [
                    'q' => 'Suhu di dalam kulkas -4°C. Saat listrik padam, suhu naik 3°C setiap 10 menit. Suhu setelah 30 menit adalah...',
                    'ans' => 'C',
                    'opts' => [
                        ['kode' => 'A', 'teks' => '9°C', 'benar' => false, 'penjelasan' => 'Periksa kembali penambahan dari suhu awal yang bertanda minus (-4°C).'],
                        ['kode' => 'B', 'teks' => '1°C', 'benar' => false, 'penjelasan' => 'Hampir tepat. 30 menit terjadi 3 kali kenaikan (3 × 3°C = 9°C).'],
                        ['kode' => 'C', 'teks' => '5°C', 'benar' => true, 'penjelasan' => 'Benar sekali! Kenaikan total = 3 × 3°C = 9°C. Suhu akhir = -4°C + 9°C = 5°C.'],
                        ['kode' => 'D', 'teks' => '-1°C', 'benar' => false, 'penjelasan' => 'Kurang tepat. Kenaikan 9°C sudah melampaui titik beku 0°C.'],
                    ],
                ],
                [
                    'q' => 'Nilai dari [(-20) : (-4)] - [6 × (-2)] adalah...',
                    'ans' => 'B',
                    'opts' => [
                        ['kode' => 'A', 'teks' => '-7', 'benar' => false, 'penjelasan' => 'Perhatikan pengurangan dengan bilangan negatif: a - (-b) menjadi a + b.'],
                        ['kode' => 'B', 'teks' => '17', 'benar' => true, 'penjelasan' => 'Hebat! (-20):(-4) = 5 dan 6×(-2) = -12. Maka 5 - (-12) = 5 + 12 = 17.'],
                        ['kode' => 'C', 'teks' => '7', 'benar' => false, 'penjelasan' => 'Kurang teliti pada tanda minus saat operasi pengurangan dilakukan.'],
                        ['kode' => 'D', 'teks' => '-17', 'benar' => false, 'penjelasan' => 'Belum tepat. Hasil pembagian dua bilangan negatif adalah bilangan positif.'],
                    ],
                ],
                [
                    'q' => 'Sebuah kapal selam berada di kedalaman 120 m di bawah permukaan laut. Kapal naik 45 m, lalu menyelam lagi 20 m. Posisi kapal sekarang adalah...',
                    'ans' => 'A',
                    'opts' => [
                        ['kode' => 'A', 'teks' => '95 m di bawah laut', 'benar' => true, 'penjelasan' => 'Tepat! -120 + 45 - 20 = -95 meter, artinya 95 meter di bawah laut.'],
                        ['kode' => 'B', 'teks' => '145 m di bawah laut', 'benar' => false, 'penjelasan' => 'Kapal bergerak naik terlebih dahulu, sehingga kedalaman berkurang.'],
                        ['kode' => 'C', 'teks' => '55 m di bawah laut', 'benar' => false, 'penjelasan' => 'Periksa kembali perhitungan saat kapal menyelam lagi sejauh 20 m.'],
                        ['kode' => 'D', 'teks' => '85 m di bawah laut', 'benar' => false, 'penjelasan' => 'Kurang teliti dalam menjumlahkan dan mengurangkan kedalaman.'],
                    ],
                ],
                [
                    'q' => 'Faktor Persekutuan Terbesar (FPB) dari 36 dan 54 adalah...',
                    'ans' => 'D',
                    'opts' => [
                        ['kode' => 'A', 'teks' => '6', 'benar' => false, 'penjelasan' => '6 adalah faktor persekutuan, namun masih ada faktor yang lebih besar.'],
                        ['kode' => 'B', 'teks' => '9', 'benar' => false, 'penjelasan' => '9 bukan faktor persekutuan terbesar yang mungkin.'],
                        ['kode' => 'C', 'teks' => '12', 'benar' => false, 'penjelasan' => '54 tidak habis dibagi 12, jadi 12 bukan faktor dari 54.'],
                        ['kode' => 'D', 'teks' => '18', 'benar' => true, 'penjelasan' => 'Mantap! 36 = 2² × 3² dan 54 = 2 × 3³. FPB = 2 × 3² = 18.'],
                    ],
                ],
            ];

            foreach ($qData1 as $idx => $item) {
                Question::create([
                    'quiz_id' => $quiz1->id,
                    'question' => $item['q'],
                    'options' => $item['opts'],
                    'correct_answer' => $item['ans'],
                    'explanation' => $item['opts'][0]['penjelasan'],
                    'duration' => 20,
                    'order' => $idx + 1,
                ]);
            }
        }

        // 3. Paket Soal 2: IPA Sistem Peredaran Darah
        $quiz2 = Quiz::firstOrCreate(
            ['title' => 'IPA Terpadu - Sistem Peredaran Darah'],
            [
                'user_id' => $teacher->id,
                'subject' => 'ipa',
                'grade' => '8',
                'topic' => 'Jantung, Pembuluh Darah & Komposisi Darah Manusia',
                'difficulty' => 'Sedang',
                'description' => 'Materi Biologi SMP tentang fungsi bilik dan serambi jantung, peredaran darah besar dan kecil, serta leukosit dan eritrosit.',
                'duration_per_question' => 20,
            ]
        );

        if ($quiz2->questions()->count() === 0) {
            $qData2 = [
                [
                    'q' => 'Bagian jantung yang berfungsi memompa darah kaya oksigen (O2) ke seluruh tubuh adalah...',
                    'ans' => 'C',
                    'opts' => [
                        ['kode' => 'A', 'teks' => 'Serambi Kanan', 'benar' => false, 'penjelasan' => 'Serambi kanan menerima darah kotor kaya CO2 dari seluruh tubuh.'],
                        ['kode' => 'B', 'teks' => 'Bilik Kanan', 'benar' => false, 'penjelasan' => 'Bilik kanan memompa darah menuju paru-paru untuk dibersihkan.'],
                        ['kode' => 'C', 'teks' => 'Bilik Kiri', 'benar' => true, 'penjelasan' => 'Tepat sekali! Bilik kiri memiliki dinding otot paling tebal untuk memompa darah ke seluruh tubuh.'],
                        ['kode' => 'D', 'teks' => 'Serambi Kiri', 'benar' => false, 'penjelasan' => 'Serambi kiri hanya menerima darah bersih dari paru-paru.'],
                    ],
                ],
                [
                    'q' => 'Komponen sel darah yang berfungsi utama membekukan darah saat terjadi luka adalah...',
                    'ans' => 'B',
                    'opts' => [
                        ['kode' => 'A', 'teks' => 'Eritrosit', 'benar' => false, 'penjelasan' => 'Eritrosit (sel darah merah) berfungsi mengangkut gas oksigen.'],
                        ['kode' => 'B', 'teks' => 'Trombosit', 'benar' => true, 'penjelasan' => 'Benar! Keping darah (trombosit) melepaskan trombokinase untuk membekukan darah.'],
                        ['kode' => 'C', 'teks' => 'Leukosit', 'benar' => false, 'penjelasan' => 'Leukosit (sel darah putih) berfungsi melawan infeksi dan kuman penyakit.'],
                        ['kode' => 'D', 'teks' => 'Plasma Darah', 'benar' => false, 'penjelasan' => 'Plasma darah merupakan cairan pembawa nutrisi dan zat sisa.'],
                    ],
                ],
                [
                    'q' => 'Urutan peredaran darah kecil yang benar pada tubuh manusia adalah...',
                    'ans' => 'A',
                    'opts' => [
                        ['kode' => 'A', 'teks' => 'Bilik kanan → Arteri pulmonalis → Paru-paru → Vena pulmonalis → Serambi kiri', 'benar' => true, 'penjelasan' => 'Sempurna! Peredaran darah kecil dimulai dari bilik kanan menuju paru-paru dan kembali ke serambi kiri.'],
                        ['kode' => 'B', 'teks' => 'Bilik kiri → Aorta → Seluruh tubuh → Vena kava → Serambi kanan', 'benar' => false, 'penjelasan' => 'Ini adalah jalur peredaran darah besar (sistemik), bukan peredaran darah kecil.'],
                        ['kode' => 'C', 'teks' => 'Serambi kanan → Bilik kanan → Paru-paru → Serambi kiri', 'benar' => false, 'penjelasan' => 'Jalur ini tidak mencantumkan pembuluh arteri dan vena pulmonalis.'],
                        ['kode' => 'D', 'teks' => 'Bilik kanan → Vena pulmonalis → Paru-paru → Arteri pulmonalis → Serambi kiri', 'benar' => false, 'penjelasan' => 'Terbalik antara pembuluh arteri pulmonalis dan vena pulmonalis.'],
                    ],
                ],
            ];

            foreach ($qData2 as $idx => $item) {
                Question::create([
                    'quiz_id' => $quiz2->id,
                    'question' => $item['q'],
                    'options' => $item['opts'],
                    'correct_answer' => $item['ans'],
                    'explanation' => $item['opts'][0]['penjelasan'],
                    'duration' => 20,
                    'order' => $idx + 1,
                ]);
            }
        }

        // 4. Paket Soal 3: IPA Hukum Newton
        $quiz3 = Quiz::firstOrCreate(
            ['title' => 'IPA Fisika - Hukum Newton tentang Gerak'],
            [
                'user_id' => $teacher->id,
                'subject' => 'ipa',
                'grade' => '8',
                'topic' => 'Inersia, Hubungan Gaya Massa Percepatan, Aksi Reaksi',
                'difficulty' => 'Menantang',
                'description' => 'Materi Fisika SMP tentang Hukum Newton I, II, dan III beserta contoh kasus dalam aktivitas sehari-hari.',
                'duration_per_question' => 20,
            ]
        );

        if ($quiz3->questions()->count() === 0) {
            Question::create([
                'quiz_id' => $quiz3->id,
                'question' => 'Penumpang bus terdorong ke depan saat bus direm secara mendadak. Fenomena ini merupakan bukti dari...',
                'options' => [
                    ['kode' => 'A', 'teks' => 'Hukum Newton I (Kelembaman)', 'benar' => true, 'penjelasan' => 'Tepat sekali! Tubuh penumpang cenderung mempertahankan keadaan geraknya ke depan (inersia).'],
                    ['kode' => 'B', 'teks' => 'Hukum Newton II (Gaya)', 'benar' => false, 'penjelasan' => 'Hukum II Newton berkaitan dengan percepatan sebanding resultan gaya (F = m.a).'],
                    ['kode' => 'C', 'teks' => 'Hukum Newton III (Aksi-Reaksi)', 'benar' => false, 'penjelasan' => 'Hukum III Newton berkaitan dengan gaya timbal balik aksi dan reaksi.'],
                    ['kode' => 'D', 'teks' => 'Hukum Kekekalan Energi', 'benar' => false, 'penjelasan' => 'Peristiwa ini adalah fenomena kelembaman mekanika gerak, bukan kekekalan energi.'],
                ],
                'correct_answer' => 'A',
                'explanation' => 'Tepat sekali! Sesuai Hukum I Newton tentang kelembaman.',
                'duration' => 20,
                'order' => 1,
            ]);
        }

        // 5. Paket Soal 4: Bahasa Inggris
        $quiz4 = Quiz::firstOrCreate(
            ['title' => 'Bahasa Inggris - Daily Expression Practice'],
            [
                'user_id' => $teacher->id,
                'subject' => 'inggris',
                'grade' => '7',
                'topic' => 'Greetings, Gratitude, Apology & Asking for Attention',
                'difficulty' => 'Mudah',
                'description' => 'Percakapan sehari-hari bahasa Inggris kelas 7 SMP untuk melatih respon cepat siswa.',
                'duration_per_question' => 15,
            ]
        );

        // 6. Paket Soal 5: PAI
        $quiz5 = Quiz::firstOrCreate(
            ['title' => 'Pendidikan Agama Islam - Thaharah & Ibadah'],
            [
                'user_id' => $teacher->id,
                'subject' => 'pai',
                'grade' => '7',
                'topic' => 'Tata Cara Bersuci Hadas Kecil & Besar, Wudhu dan Shalat',
                'difficulty' => 'Mudah',
                'description' => 'Materi fikih dasar SMP Islam Parung tentang tata cara bersuci dan rukun shalat fardhu.',
                'duration_per_question' => 20,
            ]
        );

        // 6B. Seed Data Kelas SMP Islam Parung
        $defaultClasses = [
            ['name' => '7A', 'level' => 7, 'description' => 'Kelas VII Unggulan A'],
            ['name' => '7B', 'level' => 7, 'description' => 'Kelas VII Reguler B'],
            ['name' => '7C', 'level' => 7, 'description' => 'Kelas VII Reguler C'],
            ['name' => '8A', 'level' => 8, 'description' => 'Kelas VIII Unggulan A'],
            ['name' => '8B', 'level' => 8, 'description' => 'Kelas VIII Reguler B'],
            ['name' => '8C', 'level' => 8, 'description' => 'Kelas VIII Reguler C'],
            ['name' => '9A', 'level' => 9, 'description' => 'Kelas IX Persiapan Ujian A'],
            ['name' => '9B', 'level' => 9, 'description' => 'Kelas IX Persiapan Ujian B'],
        ];

        foreach ($defaultClasses as $c) {
            Classroom::firstOrCreate(
                ['name' => $c['name']],
                [
                    'level' => $c['level'],
                    'description' => $c['description'],
                    'is_active' => true,
                ]
            );
        }

        // 7. Seed Game Sessions (Live & Historical)
        $liveSession = GameSession::firstOrCreate(
            ['room_code' => '682910'],
            [
                'user_id' => $teacher->id,
                'quiz_title' => 'Matematika Dasar Kelas 7 - Bilangan Bulat',
                'class_name' => '7A',
                'session_type' => 'kuis',
                'game_key' => 'kuis',
                'mode' => 'individu',
                'status' => 'waiting',
                'is_locked' => false,
            ]
        );
        if (! $liveSession->class_name) {
            $liveSession->update(['class_name' => '7A']);
        }

        $session2 = GameSession::firstOrCreate(
            ['room_code' => '491205'],
            [
                'user_id' => $teacher->id,
                'quiz_title' => 'IPA Terpadu - Sistem Peredaran Darah',
                'class_name' => '7B',
                'session_type' => 'game',
                'game_key' => 'taman_bermain',
                'game_theme' => 'taman_sekolah',
                'mode' => 'individu',
                'status' => 'finished',
                'is_locked' => true,
            ]
        );
        if (! $session2->class_name) {
            $session2->update(['class_name' => '7B']);
        }

        $session3 = GameSession::firstOrCreate(
            ['room_code' => '773192'],
            [
                'user_id' => $teacher->id,
                'quiz_title' => 'IPA Fisika - Hukum Newton tentang Gerak',
                'class_name' => '8A',
                'session_type' => 'game',
                'game_key' => 'arena',
                'mode' => 'pvp_kelompok',
                'status' => 'finished',
                'is_locked' => true,
            ]
        );
        if (! $session3->class_name) {
            $session3->update(['class_name' => '8A']);
        }

        // 8. Seed Participants
        $students = [
            ['name' => 'Fajar Ramadhan', 'score' => 95, 'team' => 1, 'avatar' => 'char_1'],
            ['name' => 'Siti Aisyah', 'score' => 90, 'team' => 2, 'avatar' => 'char_2'],
            ['name' => 'Muhammad Rizky', 'score' => 88, 'team' => 1, 'avatar' => 'char_3'],
            ['name' => 'Nabila Putri', 'score' => 85, 'team' => 3, 'avatar' => 'char_4'],
            ['name' => 'Bagas Pratama', 'score' => 82, 'team' => 2, 'avatar' => 'char_1'],
            ['name' => 'Zahra Amelia', 'score' => 80, 'team' => 4, 'avatar' => 'char_2'],
            ['name' => 'Dimas Surya', 'score' => 78, 'team' => 3, 'avatar' => 'char_3'],
            ['name' => 'Anisa Rahmawati', 'score' => 75, 'team' => 4, 'avatar' => 'char_4'],
        ];

        $studentsSession3 = [
            ['name' => 'Faris Pratama', 'score' => 100, 'team' => 1, 'avatar' => 'char_1'],
            ['name' => 'Aisyah Putri', 'score' => 93, 'team' => 2, 'avatar' => 'char_2'],
            ['name' => 'Rian Hidayat', 'score' => 87, 'team' => 1, 'avatar' => 'char_3'],
            ['name' => 'Nabila Zahra', 'score' => 80, 'team' => 3, 'avatar' => 'char_4'],
            ['name' => 'Fajar Ramadhan', 'score' => 78, 'team' => 2, 'avatar' => 'char_1'],
            ['name' => 'Dimas Surya', 'score' => 76, 'team' => 3, 'avatar' => 'char_3'],
            ['name' => 'Budi Santoso', 'score' => 60, 'team' => 4, 'avatar' => 'char_4'],
            ['name' => 'Reza Pratama', 'score' => 55, 'team' => 4, 'avatar' => 'char_2'],
        ];

        foreach ($students as $stu) {
            SessionParticipant::firstOrCreate(
                [
                    'game_session_id' => $liveSession->id,
                    'student_name' => $stu['name'],
                ],
                [
                    'score' => $stu['score'],
                    'team' => $stu['team'],
                    'avatar' => $stu['avatar'],
                ]
            );

            SessionParticipant::firstOrCreate(
                [
                    'game_session_id' => $session2->id,
                    'student_name' => $stu['name'],
                ],
                [
                    'score' => $stu['score'],
                    'team' => $stu['team'],
                    'avatar' => $stu['avatar'],
                ]
            );
        }

        foreach ($studentsSession3 as $stu) {
            SessionParticipant::firstOrCreate(
                [
                    'game_session_id' => $session3->id,
                    'student_name' => $stu['name'],
                ],
                [
                    'score' => $stu['score'],
                    'team' => $stu['team'],
                    'avatar' => $stu['avatar'],
                ]
            );
        }
    }
}
