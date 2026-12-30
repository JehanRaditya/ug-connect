-- ============================================================
-- UG CONNECT - migration_presensi.sql (presensi dosen, nomor 3, OPSIONAL)
-- Menambah 2 tabel baru. TIDAK mengubah tabel yang sudah ada, dan aman dijalankan berulang.
-- Syarat: schema.sql sudah di-import. Perlu persetujuan nomor 2 (pemilik skema).
--   mysql -u root < database/migration_presensi.sql
--
-- Catatan untuk nomor 2: bila tabel ini diputuskan masuk schema.sql, tambahkan `presensi_detail, presensi`
-- di daftar DROP TABLE paling depan (sebelum `kelas`), lalu file ini tidak perlu dijalankan terpisah.
-- Bila schema.sql di-import ulang TANPA perubahan itu, jalankan: DROP TABLE presensi_detail, presensi;
-- baru import migration ini lagi, supaya tidak ada baris yatim yang menunjuk ke id kelas lama.
-- ============================================================
USE ug_connect;

-- Satu baris = satu pertemuan kuliah sebuah kelas (pertemuan ke-1 sampai ke-16).
CREATE TABLE IF NOT EXISTS presensi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kelas_id INT NOT NULL,
  pertemuan_ke TINYINT UNSIGNED NOT NULL,
  tanggal DATE NOT NULL,
  topik VARCHAR(200) NULL,
  dibuat_oleh INT NOT NULL,                    -- dosen pembuat
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uk_presensi_pertemuan (kelas_id, pertemuan_ke),
  UNIQUE KEY uk_presensi_tanggal (kelas_id, tanggal),
  FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
  FOREIGN KEY (dibuat_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

-- Satu baris = status kehadiran satu mahasiswa pada satu pertemuan.
CREATE TABLE IF NOT EXISTS presensi_detail (
  id INT AUTO_INCREMENT PRIMARY KEY,
  presensi_id INT NOT NULL,
  mahasiswa_id INT NOT NULL,
  status ENUM('hadir','izin','sakit','alpa') NOT NULL DEFAULT 'hadir',
  catatan VARCHAR(200) NULL,
  UNIQUE KEY uk_presensi_mahasiswa (presensi_id, mahasiswa_id),
  FOREIGN KEY (presensi_id) REFERENCES presensi(id) ON DELETE CASCADE,
  FOREIGN KEY (mahasiswa_id) REFERENCES users(id)
) ENGINE=InnoDB;
