# Skenario demo: Smart Planner (nomor 3)

Durasi sekitar 5 menit. Akun: `nur@ugconnect.test` / `password123`.

## Persiapan (sebelum presentasi)
1. Import ulang data demo supaya tanggal deadline relatif terhadap hari presentasi:
   ```
   mysql -u root < database/schema.sql
   mysql -u root < database/seed.sql
   mysql -u root < database/seed_akademik.sql
   mysql -u root < database/migration_presensi.sql   # hanya bila presensi ikut didemokan
   mysql -u root < database/seed_presensi.sql
   ```
2. Login sekali sebagai Nur lalu pastikan pengaturan Planner: pengingat 3 hari, urutan "Deadline terdekat".
3. Siapkan dua jendela: Nur (mahasiswa) dan Taufik (`taufik@ugconnect.test`, dosen) bila presensi didemokan.

## Alur demo
Angka di bawah dari data seed pada 19 Des 2026. Di hari lain nama tugasnya sama, hanya tanggalnya bergeser.

| # | Langkah | Yang ditunjukkan | Yang dikatakan |
|---|---|---|---|
| 1 | Buka **Dashboard** | Banner pengingat deadline, kartu Tugas Aktif | "Mahasiswa langsung tahu apa yang mendesak begitu login." |
| 2 | Buka **Smart Planner** | Enam tugas terurut: Laporan IMK (batas besok, prioritas **tinggi**), Tugas Keamanan TI (**sedang**), lalu Latihan Data Mining, Belajar untuk kuis Sain Data, Baca jurnal untuk makalah Metode Penelitian, Makalah Metode Penelitian (**rendah**) | "Tugas dosen dan tugas pribadi digabung dalam satu daftar, diurutkan otomatis dari kedekatan deadline." |
| 3 | Tunjuk dua banner **Deteksi bentrok deadline** | IMK dengan Keamanan TI, dan Data Mining dengan kuis Sain Data | "Dua tugas yang jatuh tempo berjarak 48 jam atau kurang ditandai agar tidak menumpuk." |
| 4 | Klik **Atur ulang jadwal** | Saran hari pengerjaan: IMK hari ini, Keamanan TI Minggu, Data Mining Rabu, dan seterusnya | "Sistem menyarankan kapan mengerjakan, selesai sehari sebelum batas, satu tugas per hari bila memungkinkan." |
| 5 | Ubah ke **Deadline dan bobot tugas**, simpan | **Makalah Metode Penelitian naik dari urutan 6 ke 3** karena bobotnya 25%. Laporan IMK berlabel sedang (lihat catatan) | "Mode ini ikut menimbang seberapa besar tugas berpengaruh pada nilai, bukan hanya kapan batasnya." |
| 6 | Tambah tugas pribadi, tandai selesai, atur pengingat | Tugas tampil di daftar dan kalender, pindah ke "Tugas selesai" | "Mahasiswa bebas menambah tugas sendiri; pengingat tampil sebagai banner." |
| 7 (opsional) | Akademik > **Kehadiran** | Konsep Data Mining **60%** dengan peringatan di bawah 75% | "Presensi dari dosen langsung terlihat mahasiswa." |
| 8 (opsional) | Jendela Taufik: **Presensi** > kelas IMK | Daftar pertemuan, rekap per mahasiswa | "Dosen mencatat kehadiran per pertemuan." |

## Cara kerja singkat (untuk menjawab pertanyaan penguji)
- **Skor urgensi 0 sampai 100:** 100 bila sisa waktu 1 hari atau kurang, turun 25 poin per hari, 0 pada 5 hari atau lebih.
  Tinggi bila skor 75 ke atas, sedang bila 35 ke atas, selebihnya rendah.
- **Mode bobot:** 70% urgensi ditambah 30% bobot tugas.
- **Kaitan dengan teori:** pemilahan "mendesak" dan "penting" mengikuti prinsip matriks Eisenhower. Mode deadline mewakili
  *urgensi*, mode bobot menambahkan unsur *kepentingan*. Referensi:
  - https://www.pcc.edu/online/students/knowledge-nook/time-management-procrastination/eisenhower-matrix-for-task-prioritization/
  - https://www.techtarget.com/whatis/definition/Eisenhower-Matrix
  - https://asana.com/resources/eisenhower-matrix
- **Keterbatasan yang jujur:** pengingat berupa banner di web (belum email); penguji mungkin bertanya soal itu.

## Catatan: perilaku mode bobot
Di mode bobot, skor maksimum tugas berbobot 20% yang jatuh tempo besok sekitar 69 (0,7 x 90 + 0,3 x 20), sehingga berlabel
**sedang**, bukan tinggi. Ini sesuai rumus, tapi bisa tampak janggal. Jawaban bila ditanya: "Label mengikuti skor gabungan;
urutan tetap menempatkan tugas paling mendesak di atas." Alternatif: kelompok memutuskan menyesuaikan rumus.

## Bila ada yang meleset saat demo
- Daftar kosong atau tanggal aneh: seed belum di-import ulang hari ini.
- Tab Kehadiran tidak muncul: `migration_presensi.sql` belum dijalankan.
- Halaman error 500 di XAMPP: pastikan ekstensi `mbstring` aktif di `php.ini`.
