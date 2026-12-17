-- ============================================================
-- UG CONNECT - schema.sql (DRAF untuk disepakati kelompok)
-- Cara pakai: phpMyAdmin > Import, atau: mysql -u root < schema.sql
-- ============================================================
CREATE DATABASE IF NOT EXISTS ug_connect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ug_connect;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS item_pesanan, pesanan, produk, laporan, balasan, post,
  anggota_grup, grup, pendaftaran_event, event, pengumpulan, tugas, materi,
  planner_tugas, pengumuman, kalender_akademik, nilai, krs, jadwal, kelas,
  mata_kuliah, pengaturan, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------- INTI (modul nomor 2) ----------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('mahasiswa','dosen','admin') NOT NULL DEFAULT 'mahasiswa',
  nim_nip VARCHAR(30) NULL UNIQUE,   -- NULL boleh banyak (mis. admin)
  prodi VARCHAR(100) NULL,
  foto VARCHAR(255) NULL,
  status ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pengaturan (
  kunci VARCHAR(50) PRIMARY KEY,
  nilai VARCHAR(255) NOT NULL,
  keterangan VARCHAR(255) NULL
) ENGINE=InnoDB;

-- ---------- AKADEMIK (nomor 3) ----------
CREATE TABLE mata_kuliah (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  sks TINYINT NOT NULL DEFAULT 3,
  semester TINYINT NULL
) ENGINE=InnoDB;

CREATE TABLE kelas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mata_kuliah_id INT NOT NULL,
  dosen_id INT NOT NULL,
  nama_kelas VARCHAR(20) NOT NULL,
  tahun_ajaran VARCHAR(9) NOT NULL,
  semester ENUM('ganjil','genap') NOT NULL,
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id),
  FOREIGN KEY (dosen_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE jadwal (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kelas_id INT NOT NULL,
  hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  ruang VARCHAR(30) NULL,
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE krs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  kelas_id INT NOT NULL,
  UNIQUE KEY uk_krs (mahasiswa_id, kelas_id),
  FOREIGN KEY (mahasiswa_id) REFERENCES users(id),
  FOREIGN KEY (kelas_id) REFERENCES kelas(id)
) ENGINE=InnoDB;

CREATE TABLE nilai (
  id INT AUTO_INCREMENT PRIMARY KEY,
  krs_id INT NOT NULL UNIQUE,
  nilai_angka DECIMAL(5,2) NULL,
  nilai_huruf VARCHAR(2) NULL,
  FOREIGN KEY (krs_id) REFERENCES krs(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kalender_akademik (
  id INT AUTO_INCREMENT PRIMARY KEY,
  judul VARCHAR(150) NOT NULL,
  tanggal_mulai DATE NOT NULL,
  tanggal_selesai DATE NULL,
  keterangan TEXT NULL
) ENGINE=InnoDB;

CREATE TABLE pengumuman (
  id INT AUTO_INCREMENT PRIMARY KEY,
  penulis_id INT NOT NULL,
  kelas_id INT NULL,               -- NULL = pengumuman umum
  judul VARCHAR(150) NOT NULL,
  isi TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (penulis_id) REFERENCES users(id),
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE planner_tugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  mahasiswa_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  deadline DATETIME NOT NULL,
  selesai TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (mahasiswa_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- PEMBELAJARAN (nomor 4) ----------
CREATE TABLE materi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kelas_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  file_path VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kelas_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  deadline DATETIME NOT NULL,
  file_path VARCHAR(255) NULL,
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengumpulan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tugas_id INT NOT NULL,
  mahasiswa_id INT NOT NULL,
  file_path VARCHAR(255) NULL,
  catatan TEXT NULL,
  nilai DECIMAL(5,2) NULL,
  dikumpulkan_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_kumpul (tugas_id, mahasiswa_id),
  FOREIGN KEY (tugas_id) REFERENCES tugas(id) ON DELETE CASCADE,
  FOREIGN KEY (mahasiswa_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- EVENT (nomor 5) ----------
CREATE TABLE event (
  id INT AUTO_INCREMENT PRIMARY KEY,
  penyelenggara_id INT NOT NULL,
  judul VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  kategori VARCHAR(50) NULL,
  tanggal DATETIME NOT NULL,
  lokasi VARCHAR(150) NULL,
  kuota INT NOT NULL DEFAULT 0,
  harga INT NOT NULL DEFAULT 0,
  organisasi VARCHAR(100) NULL,        -- nama organisasi penyelenggara (BEM, HIMA, dst.)
  persyaratan TEXT NULL,               -- syarat peserta
  nama_pic VARCHAR(100) NULL,          -- penanggung jawab acara
  kontak_pic VARCHAR(50) NULL,
  catatan_admin TEXT NULL,             -- alasan revisi/penolakan dari admin
  status ENUM('menunggu','perlu_revisi','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  FOREIGN KEY (penyelenggara_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pendaftaran_event (
  id INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  user_id INT NOT NULL,
  status_bayar ENUM('gratis','menunggu','lunas') NOT NULL DEFAULT 'gratis',
  kehadiran ENUM('belum','hadir','tidak_hadir') NOT NULL DEFAULT 'belum',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_daftar (event_id, user_id),
  FOREIGN KEY (event_id) REFERENCES event(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- KOMUNITAS (nomor 6) ----------
CREATE TABLE grup (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  deskripsi TEXT NULL,
  pembuat_id INT NOT NULL,
  FOREIGN KEY (pembuat_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE anggota_grup (
  grup_id INT NOT NULL,
  user_id INT NOT NULL,
  PRIMARY KEY (grup_id, user_id),
  FOREIGN KEY (grup_id) REFERENCES grup(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE post (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  grup_id INT NULL,
  judul VARCHAR(150) NOT NULL,
  isi TEXT NOT NULL,
  kategori VARCHAR(50) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (grup_id) REFERENCES grup(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE balasan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  isi TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES post(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE laporan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pelapor_id INT NOT NULL,
  jenis ENUM('post','balasan','produk','grup') NOT NULL,
  target_id INT NOT NULL,
  alasan VARCHAR(255) NOT NULL,
  status ENUM('baru','ditinjau','diabaikan','dihapus','diperingatkan') NOT NULL DEFAULT 'baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  ditangani_pada DATETIME NULL,
  FOREIGN KEY (pelapor_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------- MARKETPLACE (nomor 7) ----------
CREATE TABLE produk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  penjual_id INT NOT NULL,
  nama VARCHAR(150) NOT NULL,
  deskripsi TEXT NULL,
  kategori VARCHAR(50) NULL,
  harga INT NOT NULL,
  stok INT NOT NULL DEFAULT 1,
  foto VARCHAR(255) NULL,
  status ENUM('aktif','habis','dihapus') NOT NULL DEFAULT 'aktif',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (penjual_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pembeli_id INT NOT NULL,
  subtotal INT NOT NULL,
  biaya_layanan INT NOT NULL DEFAULT 0,
  total INT NOT NULL,
  metode_ambil VARCHAR(30) NULL,
  metode_bayar VARCHAR(30) NULL,
  status ENUM('menunggu_pembayaran','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pembeli_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE item_pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  produk_id INT NOT NULL,
  jumlah INT NOT NULL DEFAULT 1,
  harga_satuan INT NOT NULL,
  FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
  FOREIGN KEY (produk_id) REFERENCES produk(id)
) ENGINE=InnoDB;
