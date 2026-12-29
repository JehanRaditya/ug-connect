-- ============================================================
-- UG CONNECT - seed_akademik.sql (data demo modul Akademik, nomor 3)
-- Jalankan SETELAH schema.sql dan seed.sql:
--   mysql -u root < database/schema.sql
--   mysql -u root < database/seed.sql
--   mysql -u root < database/seed_akademik.sql
-- File ini hanya MENAMBAH data (tidak mengubah baris milik seed.sql).
-- Tanggal deadline dibuat relatif terhadap hari ini supaya Smart Planner selalu punya contoh.
-- Akun demo baru: nur@ugconnect.test (mahasiswa, password123) dan dosen pengampu (taufik, hotniar, widiastuti, ega, dina, ana, ivan, ragiel @ugconnect.test), password123.
-- Usulan untuk nomor 2: gabungkan isi file ini ke seed.sql bila kelompok sepakat.
-- ============================================================
USE ug_connect;

-- ---------- Pengguna tambahan ----------
-- Dosen pengampu semester berjalan: nama disalin dari jadwal kuliah asli (akun login dummy, password123).
INSERT IGNORE INTO users (nama, email, password_hash, role, nim_nip, prodi) VALUES
('Taufik Hidayat', 'taufik@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900001', 'Sistem Informasi'),
('Hotniar Siringoringo', 'hotniar@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900002', 'Sistem Informasi'),
('Widiastuti', 'widiastuti@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900003', 'Sistem Informasi'),
('Ega Hegarini', 'ega@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900004', 'Sistem Informasi'),
('Dina Anggraini', 'dina@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900005', 'Sistem Informasi'),
('Ana Kurniawati', 'ana@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900006', 'Sistem Informasi'),
('Ivan Maurits', 'ivan@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900007', 'Sistem Informasi'),
('Ragiel Hadi Prayitno', 'ragiel@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen', '19900008', 'Sistem Informasi');

-- Tiga dosen contoh ini hanya mengampu mata kuliah riwayat semester 1 dan 2; lalu akun mahasiswa demo.
INSERT IGNORE INTO users (nama, email, password_hash, role, nim_nip, prodi) VALUES
('Dr. Ratna Dewi',    'ratna@ugconnect.test',  '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen',     '19810202', 'Sistem Informasi'),
('Ir. Hendra Wijaya', 'hendra@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen',     '19790303', 'Sistem Informasi'),
('Dra. Maya Sari',    'maya@ugconnect.test',   '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen',     '19850404', 'Sistem Informasi'),
('Nur Maulida',       'nur@ugconnect.test',    '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'mahasiswa', '50424001', 'Sistem Informasi');

-- ---------- Mata kuliah ----------
-- Delapan mata kuliah semester berjalan disalin dari KRS asli (kode, nama, SKS; kelas 3KA30, total 19 SKS).
-- Mata kuliah semester 1 dan 2 di bawahnya hanya contoh untuk riwayat nilai (belum data asli).
INSERT IGNORE INTO mata_kuliah (kode, nama, sks, semester) VALUES
('AK011211', 'Pemrograman Berbasis WEB',              2, 5),
('AK011229', 'Metode Penelitian',                    2, 5),
('AK011237', 'Jejaring Sosial dan Konten Kreatif',   2, 5),
('AK011305', 'Interaksi Manusia dan Komputer',       3, 5),
('AK011332', 'Sistem Keamanan Teknologi Informasi',  3, 5),
('IT011234', 'Konsep Data Mining',                   2, 5),
('IT011240', 'Pengantar Sain Data',                  2, 5),
('IT011308', 'Graf dan Analisis Algoritma',          3, 5),
('SI111', 'Pengantar Teknologi Informasi',  2, 1),
('SI112', 'Kalkulus I',                     3, 1),
('SI113', 'Algoritma dan Pemrograman I',    3, 1),
('SI114', 'Bahasa Inggris I',               2, 1),
('SI211', 'Algoritma dan Pemrograman II',   3, 2),
('SI212', 'Struktur Data',                  3, 2),
('SI213', 'Matematika Diskrit',             3, 2),
('SI214', 'Organisasi dan Arsitektur Komputer', 3, 2);

-- ---------- Kelas ----------
INSERT IGNORE INTO kelas (mata_kuliah_id, dosen_id, kode_kelas, tahun_ajaran, semester, kapasitas)
SELECT mk.id, d.id, v.kode_kelas, v.ta, v.smt, 40
FROM (
  SELECT 'AK011305' AS kode_mk, 'taufik@ugconnect.test' AS email, '3KA30-IMK' AS kode_kelas, '2026/2027' AS ta, 'ganjil' AS smt UNION ALL
  SELECT 'AK011332', 'ana@ugconnect.test', '3KA30-SKTI', '2026/2027', 'ganjil' UNION ALL
  SELECT 'AK011211', 'ega@ugconnect.test', '3KA30-PBW',  '2026/2027', 'ganjil' UNION ALL
  SELECT 'IT011234', 'dina@ugconnect.test', '3KA30-KDM',  '2026/2027', 'ganjil' UNION ALL
  SELECT 'IT011308', 'ivan@ugconnect.test',   '3KA30-GAA',  '2026/2027', 'ganjil' UNION ALL
  SELECT 'IT011240', 'ragiel@ugconnect.test',   '3KA30-PSD',  '2026/2027', 'ganjil' UNION ALL
  SELECT 'AK011229', 'hotniar@ugconnect.test',  '3KA30-MP',   '2026/2027', 'ganjil' UNION ALL
  SELECT 'AK011237', 'widiastuti@ugconnect.test',  '3KA30-JSKK', '2026/2027', 'ganjil' UNION ALL
  SELECT 'SI111', 'ratna@ugconnect.test',  '1SI01-PTI', '2025/2026', 'ganjil' UNION ALL
  SELECT 'SI112', 'maya@ugconnect.test',   '1SI01-KAL', '2025/2026', 'ganjil' UNION ALL
  SELECT 'SI113', 'hendra@ugconnect.test', '1SI01-AP1', '2025/2026', 'ganjil' UNION ALL
  SELECT 'SI114', 'ratna@ugconnect.test',  '1SI01-ING', '2025/2026', 'ganjil' UNION ALL
  SELECT 'SI211', 'hendra@ugconnect.test', '2SI01-AP2', '2025/2026', 'genap' UNION ALL
  SELECT 'SI212', 'hendra@ugconnect.test', '2SI01-SD',  '2025/2026', 'genap' UNION ALL
  SELECT 'SI213', 'maya@ugconnect.test',   '2SI01-MD',  '2025/2026', 'genap' UNION ALL
  SELECT 'SI214', 'ratna@ugconnect.test',  '2SI01-OAK', '2025/2026', 'genap'
) v
JOIN mata_kuliah mk ON mk.kode = v.kode_mk
JOIN users d ON d.email = v.email;

-- ---------- Jadwal semester berjalan ----------
-- Disalin dari jadwal kuliah asli kelas 3KA30 (hari, ruang). Jam: jam ke-1 = 07.30, tiap jam ke-n berdurasi 1 jam
-- (jam ke-1 07.30-08.30, ke-2 08.30-09.30, dst), jadi "1/2/3" = 07.30-10.30.
INSERT INTO jadwal (kelas_id, hari, jam_mulai, jam_selesai, ruang)
SELECT k.id, v.hari, v.mulai, v.selesai, v.ruang
FROM (
  SELECT '3KA30-IMK' AS kode_kelas, 'Senin'  AS hari, '07:30:00' AS mulai, '10:30:00' AS selesai, 'K265'  AS ruang UNION ALL
  SELECT '3KA30-MP',   'Selasa', '09:30:00', '11:30:00', 'K161'  UNION ALL
  SELECT '3KA30-JSKK', 'Selasa', '12:30:00', '14:30:00', 'K2108' UNION ALL
  SELECT '3KA30-PBW',  'Rabu',   '09:30:00', '11:30:00', 'K258'  UNION ALL
  SELECT '3KA30-KDM',  'Kamis',  '10:30:00', '12:30:00', 'K264'  UNION ALL
  SELECT '3KA30-SKTI', 'Kamis',  '12:30:00', '15:30:00', 'K245'  UNION ALL
  SELECT '3KA30-GAA',  'Jumat',  '07:30:00', '10:30:00', 'K154'  UNION ALL
  SELECT '3KA30-PSD',  'Jumat',  '13:30:00', '15:30:00', 'K295'
) v JOIN kelas k ON k.kode_kelas = v.kode_kelas;

-- ---------- KRS ----------
-- Nur: 8 kelas semester berjalan (19 SKS, sama dengan KRS asli) (aktif) + dua semester sebelumnya (selesai)
INSERT IGNORE INTO krs (mahasiswa_id, kelas_id, tahun_ajaran, semester, status)
SELECT u.id, k.id, k.tahun_ajaran, k.semester, 'aktif'
FROM users u JOIN kelas k ON k.kode_kelas IN ('3KA30-IMK','3KA30-SKTI','3KA30-PBW','3KA30-KDM','3KA30-GAA','3KA30-PSD','3KA30-MP','3KA30-JSKK')
WHERE u.email = 'nur@ugconnect.test';

-- Nur dan Siti: riwayat dua semester lalu (selesai)
INSERT IGNORE INTO krs (mahasiswa_id, kelas_id, tahun_ajaran, semester, status)
SELECT u.id, k.id, k.tahun_ajaran, k.semester, 'selesai'
FROM users u JOIN kelas k ON k.kode_kelas IN ('1SI01-PTI','1SI01-KAL','1SI01-AP1','1SI01-ING','2SI01-AP2','2SI01-SD','2SI01-MD','2SI01-OAK')
WHERE u.email IN ('nur@ugconnect.test', 'siti@ugconnect.test');

-- ---------- Nilai riwayat (angka 68-97, huruf mengikuti tabel konversi Penilaian dosen) ----------
INSERT INTO nilai (krs_id, nilai_angka, nilai_huruf)
SELECT kr.id, a.angka,
  CASE WHEN a.angka >= 85 THEN 'A' WHEN a.angka >= 80 THEN 'A-' WHEN a.angka >= 75 THEN 'B+'
       WHEN a.angka >= 70 THEN 'B' WHEN a.angka >= 65 THEN 'B-' WHEN a.angka >= 60 THEN 'C'
       WHEN a.angka >= 50 THEN 'D' ELSE 'E' END
FROM krs kr
JOIN (SELECT id, 68 + MOD(id * 7, 30) AS angka FROM krs) a ON a.id = kr.id
WHERE kr.status = 'selesai'
  AND NOT EXISTS (SELECT 1 FROM nilai n WHERE n.krs_id = kr.id);

-- Satu nilai sementara di semester berjalan (contoh IPS semester berjalan belum penuh)
INSERT IGNORE INTO nilai (krs_id, nilai_angka, nilai_huruf)
SELECT kr.id, 84.00, 'A-'
FROM krs kr JOIN kelas k ON k.id = kr.kelas_id JOIN users u ON u.id = kr.mahasiswa_id
WHERE u.email = 'nur@ugconnect.test' AND k.kode_kelas = '3KA30-IMK';

-- ---------- Kalender akademik Ganjil (PTA) 2026/2027 ----------
-- Disalin dari kalender akademik asli (13 kegiatan yang tampak pada tangkapan layar).
INSERT INTO kalender_akademik (judul, deskripsi, tanggal_mulai, tanggal_selesai, tipe, tahun_ajaran) VALUES
('Pengenalan Kehidupan Kampus bagi Mahasiswa Baru (PKKMB)', NULL, '2026-09-21', '2026-09-26', 'kegiatan', '2026/2027'),
('Kursus/Pelatihan Berbasis Kompetensi untuk kelas 2 dan 4 jenjang S1, kelas 3 jenjang D3', NULL, '2026-09-21', '2026-09-26', 'kegiatan', '2026/2027'),
('Perkuliahan Sebelum Ujian Tengah Semester (UTS)', NULL, '2026-09-28', '2026-12-05', 'kegiatan', '2026/2027'),
('Pendistribusian FRS ke mahasiswa melalui situs www.baak.gunadarma.ac.id', NULL, '2026-09-28', '2026-10-24', 'kegiatan', '2026/2027'),
('Kegiatan Pengisian dan Cetak KRS', NULL, '2026-09-28', '2026-10-24', 'kegiatan', '2026/2027'),
('Batas akhir Cetak KRS Online', NULL, '2026-11-21', NULL, 'kegiatan', '2026/2027'),
('Ujian Tengah Semester (UTS)', NULL, '2026-12-07', '2026-12-24', 'uts', '2026/2027'),
('Batas akhir pengurusan cuti akademik', NULL, '2026-12-14', NULL, 'kegiatan', '2026/2027'),
('Libur Hari Natal dan Tahun Baru', NULL, '2026-12-25', '2027-01-02', 'libur', '2026/2027'),
('Perkuliahan setelah UTS', NULL, '2027-01-04', '2027-01-30', 'kegiatan', '2026/2027'),
('Ujian Utama', NULL, '2027-02-01', '2027-02-08', 'lainnya', '2026/2027'),
('Ujian Akhir Semester (UAS)', NULL, '2027-02-09', '2027-02-20', 'uas', '2026/2027'),
('Kursus/Pelatihan Berbasis Kompetensi untuk kelas 1 dan kelas 3 jenjang S1', NULL, '2027-02-22', '2027-02-27', 'kegiatan', '2026/2027');

-- ---------- Tugas kelas (tabel milik nomor 4; judul tugas hanya contoh demo, mata kuliahnya asli) ----------
INSERT INTO tugas (kelas_id, judul, deskripsi, deadline, bobot, status)
SELECT k.id, v.judul, v.deskripsi, v.deadline, v.bobot, 'aktif'
FROM (
  SELECT '3KA30-IMK' AS kode_kelas, 'Laporan IMK' AS judul, 'Laporan analisis antarmuka aplikasi pilihan.' AS deskripsi,
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '23:59:00') AS deadline, 20.00 AS bobot UNION ALL
  SELECT '3KA30-SKTI', 'Tugas Keamanan TI', 'Analisis ancaman keamanan pada sebuah sistem informasi.',
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '23:59:00'), 15.00 UNION ALL
  SELECT '3KA30-KDM',  'Latihan Data Mining', 'Soal klasifikasi dengan pohon keputusan.',
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 5 DAY), '23:59:00'), 10.00 UNION ALL
  SELECT '3KA30-MP',   'Makalah Metode Penelitian', 'Makalah 5 halaman tentang rumusan masalah dan metode.',
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 12 DAY), '23:59:00'), 25.00 UNION ALL
  SELECT '3KA30-IMK', 'Kuis Pengenalan IMK', 'Kuis singkat pengenalan prinsip desain.',
         TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 7 DAY), '23:59:00'), 5.00 UNION ALL
  SELECT '3KA30-PBW', 'Latihan Dasar PHP', 'Latihan form dan validasi sederhana.',
         TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 4 DAY), '23:59:00'), 5.00 UNION ALL
  SELECT '3SI01', 'Proyek Website Kelompok', 'Bangun website sederhana dengan PHP.',
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 4 DAY), '23:59:00'), 30.00 UNION ALL
  SELECT '3SI02', 'Tugas ERD', 'Gambar ERD dari studi kasus toko buku.',
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '23:59:00'), 10.00
) v JOIN kelas k ON k.kode_kelas = v.kode_kelas;

-- Nur sudah mengumpulkan dua tugas lama
INSERT IGNORE INTO pengumpulan (tugas_id, mahasiswa_id, catatan, status)
SELECT t.id, u.id, 'Terkumpul tepat waktu.', 'dikumpulkan'
FROM tugas t JOIN users u ON u.email = 'nur@ugconnect.test'
WHERE t.judul IN ('Kuis Pengenalan IMK', 'Latihan Dasar PHP');

-- ---------- Planner pribadi ----------
INSERT INTO planner_tugas (mahasiswa_id, judul, deadline, selesai)
SELECT u.id, v.judul, v.deadline, v.selesai
FROM (
  SELECT 'nur@ugconnect.test' AS email, 'Belajar untuk kuis Sain Data' AS judul,
         TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 7 DAY), '08:00:00') AS deadline, 0 AS selesai UNION ALL
  SELECT 'nur@ugconnect.test', 'Baca jurnal untuk makalah Metode Penelitian', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 9 DAY), '23:59:00'), 0 UNION ALL
  SELECT 'nur@ugconnect.test', 'Cetak laporan praktikum', TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 1 DAY), '12:00:00'), 1 UNION ALL
  SELECT 'siti@ugconnect.test', 'Siapkan slide presentasi', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 1 DAY), '17:00:00'), 0 UNION ALL
  SELECT 'siti@ugconnect.test', 'Kerjakan latihan SQL join', TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 6 DAY), '23:59:00'), 0
) v JOIN users u ON u.email = v.email;

-- ---------- Pengumuman ----------
INSERT INTO pengumuman (penulis_id, kelas_id, judul, isi, status, published_at)
SELECT p.id, k.id, v.judul, v.isi, v.status, v.terbit
FROM (
  SELECT 'admin@ugconnect.test' AS email, NULL AS kode_kelas, 'Pendaftaran seminar nasional dibuka' AS judul,
         'Kuota terbatas. Daftar lewat menu Campus Event.' AS isi, 'published' AS status, DATE_SUB(NOW(), INTERVAL 2 DAY) AS terbit UNION ALL
  SELECT 'admin@ugconnect.test', NULL, 'Jadwal UAS semester ganjil telah terbit',
         'Periksa kalender akademik pada menu Akademik untuk tanggal ujian akhir semester.', 'published', DATE_SUB(NOW(), INTERVAL 10 DAY) UNION ALL
  SELECT 'taufik@ugconnect.test', '3KA30-IMK', 'Perubahan jadwal kuliah pengganti',
         'Berlaku untuk kelas 3KA30, minggu ini. Cek menu Akademik.', 'published', DATE_SUB(NOW(), INTERVAL 1 DAY) UNION ALL
  SELECT 'ana@ugconnect.test', '3KA30-SKTI', 'Materi keamanan informasi sudah diunggah',
         'Baca materi sebelum pertemuan berikutnya.', 'published', DATE_SUB(NOW(), INTERVAL 3 DAY) UNION ALL
  SELECT 'admin@ugconnect.test', NULL, 'Libur akhir tahun (draf)',
         'Draf pengumuman libur akhir tahun, belum diterbitkan.', 'draft', NULL
) v
JOIN users p ON p.email = v.email
LEFT JOIN kelas k ON k.kode_kelas = v.kode_kelas;
