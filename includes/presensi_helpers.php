<?php
// Fungsi bantu Presensi (nomor 3, opsional). Semua fungsi berawalan pr_.
// Butuh tabel `presensi` dan `presensi_detail` (database/migration_presensi.sql).
require_once __DIR__ . '/akademik_helpers.php';

const PR_BATAS_HADIR = 75;      // persen kehadiran minimal; di bawah ini mahasiswa diberi peringatan
const PR_MAKS_PERTEMUAN = 16;   // satu semester
const PR_STATUS = ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa'];

/** Apakah tabel presensi sudah dibuat? Dipakai agar halaman tidak error bila migration belum dijalankan. */
function pr_tabel_ada(): bool
{
    static $ada = null;
    if ($ada === null) {
        $ada = (bool) query_one(
            "SELECT 1 AS ok FROM information_schema.tables
             WHERE table_schema = DATABASE() AND table_name IN ('presensi', 'presensi_detail')
             HAVING COUNT(*) = 2"
        );
    }
    return $ada;
}

/** Persen kehadiran (hanya status hadir yang dihitung). Null bila belum ada pertemuan. */
function pr_persen(int $hadir, int $total): ?float
{
    return $total > 0 ? round($hadir * 100 / $total, 1) : null;
}

/** Teks persen untuk tampilan, mis. "83,3%"; "-" bila belum ada data. */
function pr_persen_teks(?float $persen): string
{
    return $persen === null ? '-' : rtrim(rtrim(number_format($persen, 1, ',', ''), '0'), ',') . '%';
}

/** Kelas yang diampu dosen, lengkap dengan jumlah peserta dan pertemuan yang sudah dibuat. */
function pr_kelas_dosen(int $dosen_id): array
{
    return query_all(
        "SELECT k.id, k.kode_kelas, k.tahun_ajaran, k.semester, mk.nama AS matkul,
                (SELECT COUNT(*) FROM krs kr WHERE kr.kelas_id = k.id AND kr.status <> 'batal') AS peserta,
                (SELECT COUNT(*) FROM presensi p WHERE p.kelas_id = k.id) AS pertemuan
         FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         WHERE k.dosen_id = ?
         ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), k.kode_kelas",
        [$dosen_id]
    );
}

/** Satu kelas, hanya bila diampu dosen tersebut. Null bila bukan miliknya (atau tidak ada). */
function pr_kelas_milik(int $kelas_id, int $dosen_id): ?array
{
    return query_one(
        "SELECT k.id, k.kode_kelas, k.tahun_ajaran, k.semester, mk.nama AS matkul
         FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         WHERE k.id = ? AND k.dosen_id = ?",
        [$kelas_id, $dosen_id]
    );
}

/** Peserta kelas (KRS tidak dibatalkan), urut nama. */
function pr_peserta(int $kelas_id): array
{
    return query_all(
        "SELECT u.id, u.nama, u.nim_nip
         FROM krs kr JOIN users u ON u.id = kr.mahasiswa_id
         WHERE kr.kelas_id = ? AND kr.status <> 'batal'
         ORDER BY u.nama",
        [$kelas_id]
    );
}

/** Daftar pertemuan sebuah kelas beserta jumlah tiap status. */
function pr_pertemuan(int $kelas_id): array
{
    return query_all(
        "SELECT p.id, p.pertemuan_ke, p.tanggal, p.topik,
                SUM(d.status = 'hadir') AS hadir, SUM(d.status = 'izin') AS izin,
                SUM(d.status = 'sakit') AS sakit, SUM(d.status = 'alpa') AS alpa,
                COUNT(d.id) AS terisi
         FROM presensi p LEFT JOIN presensi_detail d ON d.presensi_id = p.id
         WHERE p.kelas_id = ?
         GROUP BY p.id ORDER BY p.pertemuan_ke",
        [$kelas_id]
    );
}

/**
 * Rekap per mahasiswa untuk satu kelas. Persen = hadir / jumlah pertemuan yang sudah dibuat.
 * Pertemuan yang belum diisi untuk seorang mahasiswa dihitung sebagai tidak hadir dari penyebut yang sama,
 * jadi dosen disarankan menyimpan presensi lengkap tiap pertemuan.
 */
function pr_rekap_kelas(int $kelas_id): array
{
    $total = (int) (query_one('SELECT COUNT(*) AS n FROM presensi WHERE kelas_id = ?', [$kelas_id])['n'] ?? 0);
    $baris = query_all(
        "SELECT u.id, u.nama, u.nim_nip,
                COALESCE(SUM(d.status = 'hadir'), 0) AS hadir, COALESCE(SUM(d.status = 'izin'), 0) AS izin,
                COALESCE(SUM(d.status = 'sakit'), 0) AS sakit, COALESCE(SUM(d.status = 'alpa'), 0) AS alpa
         FROM krs kr JOIN users u ON u.id = kr.mahasiswa_id
         LEFT JOIN presensi p ON p.kelas_id = kr.kelas_id
         LEFT JOIN presensi_detail d ON d.presensi_id = p.id AND d.mahasiswa_id = u.id
         WHERE kr.kelas_id = ? AND kr.status <> 'batal'
         GROUP BY u.id ORDER BY u.nama",
        [$kelas_id]
    );
    foreach ($baris as &$b) {
        $b['total'] = $total;
        $b['persen'] = pr_persen((int) $b['hadir'], $total);
        $b['rendah'] = $b['persen'] !== null && $b['persen'] < PR_BATAS_HADIR;
    }
    return $baris;
}

/** Rekap kehadiran seorang mahasiswa untuk semua kelas pada satu periode. */
function pr_rekap_mahasiswa(int $mahasiswa_id, string $tahun_ajaran, string $semester): array
{
    $baris = query_all(
        "SELECT k.id AS kelas_id, k.kode_kelas, mk.nama AS matkul, d.nama AS dosen,
                (SELECT COUNT(*) FROM presensi p WHERE p.kelas_id = k.id) AS total,
                (SELECT COALESCE(SUM(pd.status = 'hadir'), 0) FROM presensi_detail pd JOIN presensi p ON p.id = pd.presensi_id
                  WHERE p.kelas_id = k.id AND pd.mahasiswa_id = kr.mahasiswa_id) AS hadir,
                (SELECT COALESCE(SUM(pd.status = 'izin'), 0) FROM presensi_detail pd JOIN presensi p ON p.id = pd.presensi_id
                  WHERE p.kelas_id = k.id AND pd.mahasiswa_id = kr.mahasiswa_id) AS izin,
                (SELECT COALESCE(SUM(pd.status = 'sakit'), 0) FROM presensi_detail pd JOIN presensi p ON p.id = pd.presensi_id
                  WHERE p.kelas_id = k.id AND pd.mahasiswa_id = kr.mahasiswa_id) AS sakit,
                (SELECT COALESCE(SUM(pd.status = 'alpa'), 0) FROM presensi_detail pd JOIN presensi p ON p.id = pd.presensi_id
                  WHERE p.kelas_id = k.id AND pd.mahasiswa_id = kr.mahasiswa_id) AS alpa
         FROM krs kr JOIN kelas k ON k.id = kr.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         LEFT JOIN users d ON d.id = k.dosen_id
         WHERE kr.mahasiswa_id = ? AND kr.status = 'aktif' AND kr.tahun_ajaran = ? AND kr.semester = ?
         ORDER BY mk.nama",
        [$mahasiswa_id, $tahun_ajaran, $semester]
    );
    foreach ($baris as &$b) {
        $b['total'] = (int) $b['total'];
        $b['persen'] = pr_persen((int) $b['hadir'], $b['total']);
        $b['rendah'] = $b['persen'] !== null && $b['persen'] < PR_BATAS_HADIR;
    }
    return $baris;
}

/** Tanggal YYYY-MM-DD yang benar-benar ada. */
function pr_tanggal_valid(string $t): bool
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t && (int) $d->format('Y') >= 2000 && (int) $d->format('Y') <= 2100;
}
