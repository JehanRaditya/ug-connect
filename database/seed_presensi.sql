-- ============================================================
-- UG CONNECT - seed_presensi.sql (data demo presensi, nomor 3, OPSIONAL)
-- Jalankan SETELAH schema.sql, seed.sql, seed_akademik.sql, dan migration_presensi.sql.
-- Aman dijalankan berulang (menghapus presensi kelas demo lalu mengisi ulang). Tanggal relatif terhadap hari ini.
-- Hasil untuk nur@ugconnect.test: IMK 80%, Sistem Keamanan TI 80%, Konsep Data Mining 60% (peringatan <75%), Pemrograman Berbasis WEB 100%.
-- ============================================================
USE ug_connect;

DELETE FROM presensi WHERE kelas_id IN (SELECT id FROM kelas WHERE kode_kelas IN ('3SI01','3KA30-IMK','3KA30-SKTI','3KA30-KDM','3KA30-PBW'));

-- 5 pertemuan mingguan, yang terakhir 7 hari lalu
INSERT INTO presensi (kelas_id, pertemuan_ke, tanggal, topik, dibuat_oleh)
SELECT k.id, n.n, DATE_SUB(CURDATE(), INTERVAL (6 - n.n) * 7 DAY), CONCAT('Pembahasan pertemuan ', n.n), k.dosen_id
FROM kelas k
JOIN (SELECT 1 AS n UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5) n
WHERE k.kode_kelas IN ('3SI01','3KA30-IMK','3KA30-SKTI','3KA30-KDM','3KA30-PBW');

-- Semua peserta hadir, kecuali beberapa pengecualian di CASE ini
INSERT INTO presensi_detail (presensi_id, mahasiswa_id, status, catatan)
SELECT p.id, kr.mahasiswa_id,
  CASE
    WHEN k.kode_kelas = '3KA30-IMK' AND u.email = 'nur@ugconnect.test' AND p.pertemuan_ke = 3 THEN 'izin'
    WHEN k.kode_kelas = '3KA30-SKTI' AND u.email = 'nur@ugconnect.test' AND p.pertemuan_ke = 4 THEN 'alpa'
    WHEN k.kode_kelas = '3KA30-KDM'  AND u.email = 'nur@ugconnect.test' AND p.pertemuan_ke = 2 THEN 'izin'
    WHEN k.kode_kelas = '3KA30-KDM'  AND u.email = 'nur@ugconnect.test' AND p.pertemuan_ke = 4 THEN 'alpa'
    WHEN k.kode_kelas = '3SI01'     AND u.email = 'siti@ugconnect.test' AND p.pertemuan_ke = 2 THEN 'sakit'
    ELSE 'hadir'
  END,
  CASE
    WHEN k.kode_kelas = '3KA30-IMK' AND u.email = 'nur@ugconnect.test' AND p.pertemuan_ke = 3 THEN 'Keperluan keluarga'
    WHEN k.kode_kelas = '3SI01'     AND u.email = 'siti@ugconnect.test' AND p.pertemuan_ke = 2 THEN 'Surat dokter'
    ELSE NULL
  END
FROM presensi p
JOIN kelas k ON k.id = p.kelas_id
JOIN krs kr ON kr.kelas_id = k.id AND kr.status <> 'batal'
JOIN users u ON u.id = kr.mahasiswa_id
WHERE k.kode_kelas IN ('3SI01','3KA30-IMK','3KA30-SKTI','3KA30-KDM','3KA30-PBW');
