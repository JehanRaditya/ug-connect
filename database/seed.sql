-- ============================================================
-- UG CONNECT - seed.sql (data contoh untuk dev & demo)
-- Jalankan SETELAH schema.sql. Semua akun contoh: password123
-- ============================================================
USE ug_connect;

INSERT INTO pengaturan (kunci, nilai, keterangan) VALUES
('nama_situs',           'UG Connect', 'Nama situs'),
('biaya_layanan_persen', '5',          'Biaya layanan marketplace (persen dari subtotal)'),
('maks_unggah_mb',       '5',          'Ukuran maksimal unggah berkas (MB)'),
('pendaftaran_dibuka',   '1',          '1 = registrasi akun baru dibuka, 0 = ditutup');

INSERT INTO users (nama, email, password_hash, role, nim_nip, prodi) VALUES
('Admin UG Connect', 'admin@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'admin',     NULL,       NULL),
('Dr. Budi Santoso', 'dosen@ugconnect.test', '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'dosen',     '19800101', 'Sistem Informasi'),
('Siti Rahma',       'siti@ugconnect.test',  '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'mahasiswa', '2024001',  'Sistem Informasi'),
('Andi Pratama',     'andi@ugconnect.test',  '$2y$12$j/Pb/7n9Xpla2PgGEjqUSuaIJGVSeAJ4w72b9DFgSsUiQ83o6rtkC', 'mahasiswa', '2024002',  'Informatika');

INSERT INTO mata_kuliah (kode, nama, sks, semester) VALUES
('SI101', 'Pemrograman Web', 3, 3),
('SI102', 'Basis Data',      3, 3);

INSERT INTO kelas (mata_kuliah_id, dosen_id, kode_kelas, tahun_ajaran, semester) VALUES
(1, 2, '3SI01', '2026/2027', 'ganjil'),
(2, 2, '3SI02', '2026/2027', 'ganjil');

INSERT INTO jadwal (kelas_id, hari, jam_mulai, jam_selesai, ruang) VALUES
(1, 'Senin', '08:00:00', '10:30:00', 'Lab 1'),
(2, 'Rabu',  '13:00:00', '15:30:00', 'R. 204');

INSERT INTO krs (mahasiswa_id, kelas_id, tahun_ajaran, semester) VALUES
(3,1,'2026/2027','ganjil'),(3,2,'2026/2027','ganjil'),(4,1,'2026/2027','ganjil');

-- Data contoh event (untuk nomor 5). Tanggal sengaja dibuat setelah/sebelum akhir 2026
-- agar ada contoh tab Aktif (disetujui, belum lewat) dan Selesai (disetujui, sudah lewat).
INSERT INTO event (penyelenggara_id, judul, deskripsi, kategori, tanggal, lokasi, kuota, harga,
                   organisasi, persyaratan, nama_pic, kontak_pic, catatan_admin, status) VALUES
(3, 'Seminar Nasional Teknologi Informasi', 'Seminar tentang tren TI.', 'Seminar',   '2027-01-21 09:00:00', 'Aula Utama', 100,     0,
    'HIMA Sistem Informasi', 'Mahasiswa aktif', 'Siti Rahma',  '081200000001', NULL, 'disetujui'),
(3, 'Workshop Dasar Pemrograman Web',      'Belajar HTML, CSS, PHP.',  'Workshop',  '2027-01-05 13:00:00', 'Lab 1',       40,     0,
    'HIMA Sistem Informasi', 'Membawa laptop',  'Siti Rahma',  '081200000001', NULL, 'menunggu'),
(4, 'Lomba Desain UI/UX Mahasiswa',        'Lomba desain tingkat kampus.', 'Lomba', '2027-01-28 08:00:00', 'Gedung B',     60, 50000,
    'BEM Fakultas', 'Tim 2-3 orang',            'Andi Pratama','081200000002', NULL, 'menunggu'),
(4, 'Bazar Kreatif Mahasiswa',             'Pameran produk mahasiswa.', 'Bazar',    '2027-02-10 10:00:00', 'Lapangan',    80,     0,
    'BEM Fakultas', NULL,                       'Andi Pratama','081200000002', 'Lengkapi persyaratan peserta dan lokasi.', 'perlu_revisi'),
(4, 'Turnamen E-Sport Antar Prodi',        'Turnamen game.',           'Lomba',     '2027-02-20 09:00:00', 'Aula B',      32, 25000,
    'UKM E-Sport', 'Tim 5 orang',               'Andi Pratama','081200000002', 'Jadwal bentrok dengan UTS.', 'ditolak'),
(3, 'Pelatihan Public Speaking',           'Latihan berbicara di depan umum.', 'Pelatihan', '2026-11-20 09:00:00', 'Ruang 204', 30, 0,
    'HIMA Sistem Informasi', NULL,              'Siti Rahma',  '081200000001', NULL, 'disetujui');

INSERT INTO pendaftaran_event (event_id, user_id, status_bayar, kehadiran) VALUES
(1, 3, 'gratis', 'belum'),
(1, 4, 'gratis', 'belum'),
(6, 3, 'gratis', 'hadir'),
(6, 4, 'gratis', 'tidak_hadir');
