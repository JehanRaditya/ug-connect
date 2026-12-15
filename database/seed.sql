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

INSERT INTO kelas (mata_kuliah_id, dosen_id, nama_kelas, tahun_ajaran, semester) VALUES
(1, 2, 'A', '2026/2027', 'ganjil'),
(2, 2, 'A', '2026/2027', 'ganjil');

INSERT INTO jadwal (kelas_id, hari, jam_mulai, jam_selesai, ruang) VALUES
(1, 'Senin', '08:00:00', '10:30:00', 'Lab 1'),
(2, 'Rabu',  '13:00:00', '15:30:00', 'R. 204');

INSERT INTO krs (mahasiswa_id, kelas_id) VALUES (3,1),(3,2),(4,1);
