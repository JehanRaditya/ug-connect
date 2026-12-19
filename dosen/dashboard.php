
<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

require_role('dosen');

$me = current_user();
$dosen_id = (int) $me['id'];

$page_title = 'Dashboard Dosen';

/*
|--------------------------------------------------------------------------
| Format tanggal
|--------------------------------------------------------------------------
*/
function format_tanggal_dashboard($tanggal)
{
    if (!$tanggal) {
        return '-';
    }

    $timestamp = strtotime($tanggal);

    if (!$timestamp) {
        return '-';
    }

    return date('d M Y, H:i', $timestamp);
}

/*
|--------------------------------------------------------------------------
| Statistik dashboard
|--------------------------------------------------------------------------
*/

// Jumlah kelas yang diampu dosen
$total_kelas = (int) (query_one(
    "SELECT COUNT(*) AS total
     FROM kelas
     WHERE dosen_id = ?",
    [$dosen_id]
)['total'] ?? 0);

// Jumlah mahasiswa dari seluruh kelas dosen
$total_mahasiswa = (int) (query_one(
    "SELECT COUNT(DISTINCT krs.mahasiswa_id) AS total
     FROM kelas
     JOIN krs ON krs.kelas_id = kelas.id
     WHERE kelas.dosen_id = ?",
    [$dosen_id]
)['total'] ?? 0);

// Jumlah tugas yang dibuat dosen
$total_tugas = (int) (query_one(
    "SELECT COUNT(*) AS total
     FROM tugas
     JOIN kelas ON kelas.id = tugas.kelas_id
     WHERE kelas.dosen_id = ?",
    [$dosen_id]
)['total'] ?? 0);

// Jumlah materi yang diunggah dosen
$total_materi = (int) (query_one(
    "SELECT COUNT(*) AS total
     FROM materi
     JOIN kelas ON kelas.id = materi.kelas_id
     WHERE kelas.dosen_id = ?",
    [$dosen_id]
)['total'] ?? 0);

// Jumlah pengumpulan tugas yang belum diberi nilai
$perlu_dinilai = (int) (query_one(
    "SELECT COUNT(*) AS total
     FROM pengumpulan
     JOIN tugas ON tugas.id = pengumpulan.tugas_id
     JOIN kelas ON kelas.id = tugas.kelas_id
     WHERE kelas.dosen_id = ?
       AND pengumpulan.nilai IS NULL",
    [$dosen_id]
)['total'] ?? 0);

/*
|--------------------------------------------------------------------------
| Daftar tugas yang perlu dinilai
|--------------------------------------------------------------------------
*/
$daftar_perlu_dinilai = query_all(
    "SELECT
        tugas.id,
        tugas.judul,
        mata_kuliah.nama AS nama_matkul,
        kelas.nama_kelas,
        COUNT(pengumpulan.id) AS jumlah_pengumpulan
     FROM tugas
     JOIN kelas ON kelas.id = tugas.kelas_id
     JOIN mata_kuliah ON mata_kuliah.id = kelas.mata_kuliah_id
     JOIN pengumpulan ON pengumpulan.tugas_id = tugas.id
     WHERE kelas.dosen_id = ?
       AND pengumpulan.nilai IS NULL
     GROUP BY
        tugas.id,
        tugas.judul,
        mata_kuliah.nama,
        kelas.nama_kelas
     ORDER BY jumlah_pengumpulan DESC
     LIMIT 5",
    [$dosen_id]
);

/*
|--------------------------------------------------------------------------
| Aktivitas pengumpulan terbaru
|--------------------------------------------------------------------------
*/
$aktivitas_terbaru = query_all(
    "SELECT
        pengumpulan.dikumpulkan_pada,
        pengumpulan.catatan,
        users.nama AS nama_mahasiswa,
        tugas.judul AS judul_tugas,
        mata_kuliah.nama AS nama_matkul,
        kelas.nama_kelas
     FROM pengumpulan
     JOIN users ON users.id = pengumpulan.mahasiswa_id
     JOIN tugas ON tugas.id = pengumpulan.tugas_id
     JOIN kelas ON kelas.id = tugas.kelas_id
     JOIN mata_kuliah ON mata_kuliah.id = kelas.mata_kuliah_id
     WHERE kelas.dosen_id = ?
     ORDER BY pengumpulan.dikumpulkan_pada DESC
     LIMIT 5",
    [$dosen_id]
);

/*
|--------------------------------------------------------------------------
| Kelas yang diampu
|--------------------------------------------------------------------------
*/
$daftar_kelas = query_all(
    "SELECT
        kelas.id,
        kelas.nama_kelas,
        kelas.tahun_ajaran,
        kelas.semester,
        mata_kuliah.nama AS nama_matkul,
        mata_kuliah.kode AS kode_matkul,
        COUNT(DISTINCT krs.mahasiswa_id) AS jumlah_mahasiswa
     FROM kelas
     JOIN mata_kuliah ON mata_kuliah.id = kelas.mata_kuliah_id
     LEFT JOIN krs ON krs.kelas_id = kelas.id
     WHERE kelas.dosen_id = ?
     GROUP BY
        kelas.id,
        kelas.nama_kelas,
        kelas.tahun_ajaran,
        kelas.semester,
        mata_kuliah.nama,
        mata_kuliah.kode
     ORDER BY kelas.id DESC
     LIMIT 5",
    [$dosen_id]
);

require __DIR__ . '/../includes/header.php';
?>

<style>
/* Dashboard Dosen - CSS khusus halaman ini */

.dashboard-dosen {
    display: flex;
    flex-direction: column;
    gap: 22px;
}

.dashboard-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.dashboard-heading h2 {
    margin: 0 0 6px;
    color: var(--teks);
}

.dashboard-heading p {
    margin: 0;
    color: var(--teks-redup);
}

.dashboard-salam {
    background: linear-gradient(120deg, #49346f, #8066b5);
    color: white;
    border-radius: 14px;
    padding: 24px;
}

.dashboard-salam h2 {
    color: white;
    margin: 0 0 8px;
}

.dashboard-salam p {
    margin: 0;
    color: #eee7fa;
}

.dashboard-statistik {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.dashboard-stat-card {
    background: var(--putih);
    border: 1px solid #eee8f5;
    border-radius: 12px;
    padding: 20px;
    min-width: 0;
}

.dashboard-stat-label {
    color: var(--teks-redup);
    font-size: 14px;
    margin-bottom: 12px;
}

.dashboard-stat-value {
    font-size: 28px;
    font-weight: 700;
    color: var(--ungu);
    line-height: 1.2;
}

.dashboard-stat-note {
    color: var(--teks-redup);
    font-size: 12px;
    margin-top: 8px;
}

.dashboard-panel {
    background: var(--putih);
    border: 1px solid #eee8f5;
    border-radius: 12px;
    padding: 20px;
    min-width: 0;
}

.dashboard-panel-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 16px;
}

.dashboard-panel-header h3 {
    margin: 0;
    color: var(--teks);
    font-size: 17px;
}

.dashboard-link {
    color: var(--ungu-sedang);
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
}

.dashboard-link:hover {
    text-decoration: underline;
}

.dashboard-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.dashboard-list-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
    padding: 13px;
    border: 1px solid #eee8f5;
    border-radius: 10px;
}

.dashboard-list-main {
    min-width: 0;
}

.dashboard-list-main strong {
    display: block;
    color: var(--teks);
    margin-bottom: 5px;
}

.dashboard-list-main small {
    display: block;
    color: var(--teks-redup);
    line-height: 1.5;
}

.dashboard-count {
    flex-shrink: 0;
    background: var(--ungu-pucat);
    color: var(--ungu);
    border-radius: 20px;
    padding: 6px 11px;
    font-size: 12px;
    font-weight: 700;
}

.dashboard-empty {
    padding: 22px 12px;
    text-align: center;
    color: var(--teks-redup);
    background: var(--ungu-pucat);
    border-radius: 10px;
    font-size: 14px;
}

.dashboard-grid-dua {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.dashboard-kelas {
    border: 1px solid #eee8f5;
    border-radius: 10px;
    padding: 15px;
}

.dashboard-kelas strong {
    display: block;
    color: var(--teks);
    margin-bottom: 6px;
}

.dashboard-kelas small {
    color: var(--teks-redup);
    line-height: 1.6;
}

.dashboard-kelas-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-top: 14px;
    flex-wrap: wrap;
}

.dashboard-aksi {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}

.dashboard-aksi .btn {
    text-decoration: none;
}

.dashboard-info {
    background: var(--ungu-pucat);
    border-radius: 10px;
    padding: 14px;
    color: var(--teks-redup);
    font-size: 13px;
    line-height: 1.6;
}

@media (max-width: 850px) {
    .dashboard-statistik {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .dashboard-grid-dua {
        grid-template-columns: 1fr;
    }
}

@media (max-width: 520px) {
    .dashboard-statistik {
        grid-template-columns: 1fr;
    }

    .dashboard-list-item {
        align-items: flex-start;
    }
}
</style>

<div class="dashboard-dosen">

    <!-- Judul halaman -->
    <div class="dashboard-heading">
        <div>
            <h2>Dashboard Dosen</h2>
            <p>Ringkasan aktivitas pembelajaran dan kelas yang Anda ampu.</p>
        </div>
    </div>

    <!-- Salam -->
    <section class="dashboard-salam">
        <h2>Halo, <?= e($me['nama'] ?? 'Dosen') ?>!</h2>
        <p>
            Selamat datang di dashboard dosen UG Connect.
            Pantau kelas, materi, tugas, dan penilaian Anda di sini.
        </p>
    </section>

    <!-- Statistik -->
    <section class="dashboard-statistik">

        <div class="dashboard-stat-card">
            <div class="dashboard-stat-label">Kelas Diampu</div>
            <div class="dashboard-stat-value">
                <?= $total_kelas ?>
            </div>
            <div class="dashboard-stat-note">Total kelas yang Anda ajar</div>
        </div>

        <div class="dashboard-stat-card">
            <div class="dashboard-stat-label">Mahasiswa</div>
            <div class="dashboard-stat-value">
                <?= $total_mahasiswa ?>
            </div>
            <div class="dashboard-stat-note">Mahasiswa dari seluruh kelas</div>
        </div>

        <div class="dashboard-stat-card">
            <div class="dashboard-stat-label">Tugas Perlu Dinilai</div>
            <div class="dashboard-stat-value">
                <?= $perlu_dinilai ?>
            </div>
            <div class="dashboard-stat-note">Pengumpulan yang belum diberi nilai</div>
        </div>

    </section>

    <!-- Perlu dinilai -->
    <section class="dashboard-panel">
        <div class="dashboard-panel-header">
            <h3>Perlu Dinilai</h3>
            <a class="dashboard-link" href="<?= e(url('dosen/penilaian.php')) ?>">
                Lihat penilaian
            </a>
        </div>

        <?php if (!$daftar_perlu_dinilai): ?>
            <div class="dashboard-empty">
                Belum ada pengumpulan tugas yang perlu dinilai.
            </div>
        <?php else: ?>
            <div class="dashboard-list">
                <?php foreach ($daftar_perlu_dinilai as $item): ?>
                    <div class="dashboard-list-item">
                        <div class="dashboard-list-main">
                            <strong><?= e($item['judul']) ?></strong>
                            <small>
                                <?= e($item['nama_matkul']) ?>
                                · <?= e($item['nama_kelas']) ?>
                            </small>
                        </div>

                        <span class="dashboard-count">
                            <?= (int) $item['jumlah_pengumpulan'] ?> pengumpulan
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Kelas dan aktivitas -->
    <div class="dashboard-grid-dua">

        <section class="dashboard-panel">
            <div class="dashboard-panel-header">
                <h3>Kelas Saya</h3>
                <a class="dashboard-link" href="<?= e(url('dosen/kelas.php')) ?>">
                    Lihat semua
                </a>
            </div>

            <?php if (!$daftar_kelas): ?>
                <div class="dashboard-empty">
                    Belum ada kelas yang ditugaskan kepada Anda.
                </div>
            <?php else: ?>
                <div class="dashboard-list">
                    <?php foreach ($daftar_kelas as $kelas): ?>
                        <div class="dashboard-kelas">
                            <strong><?= e($kelas['nama_matkul']) ?></strong>

                            <small>
                                <?= e($kelas['kode_matkul']) ?>
                                · <?= e($kelas['nama_kelas']) ?>
                                <br>
                                Tahun ajaran:
                                <?= e($kelas['tahun_ajaran'] ?? '-') ?>
                                · Semester:
                                <?= e($kelas['semester'] ?? '-') ?>
                            </small>

                            <div class="dashboard-kelas-footer">
                                <span class="dashboard-count">
                                    <?= (int) $kelas['jumlah_mahasiswa'] ?> mahasiswa
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <section class="dashboard-panel">
            <div class="dashboard-panel-header">
                <h3>Aktivitas Terbaru</h3>
            </div>

            <?php if (!$aktivitas_terbaru): ?>
                <div class="dashboard-empty">
                    Belum ada aktivitas pengumpulan tugas.
                </div>
            <?php else: ?>
                <div class="dashboard-list">
                    <?php foreach ($aktivitas_terbaru as $aktivitas): ?>
                        <div class="dashboard-list-item">
                            <div class="dashboard-list-main">
                                <strong>
                                    <?= e($aktivitas['nama_mahasiswa']) ?>
                                </strong>

                                <small>
                                    Mengumpulkan:
                                    <?= e($aktivitas['judul_tugas']) ?>
                                    <br>
                                    <?= e($aktivitas['nama_matkul']) ?>
                                    · <?= e($aktivitas['nama_kelas']) ?>
                                    <br>
                                    <?= e(format_tanggal_dashboard($aktivitas['dikumpulkan_pada'])) ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    </div>

    <!-- Ringkasan materi dan tugas -->
    <section class="dashboard-panel">
        <div class="dashboard-panel-header">
            <h3>Ringkasan Pembelajaran</h3>
        </div>

        <div class="dashboard-statistik">

            <div class="dashboard-stat-card">
                <div class="dashboard-stat-label">Materi Diunggah</div>
                <div class="dashboard-stat-value">
                    <?= $total_materi ?>
                </div>
                <div class="dashboard-stat-note">
                    Total materi dari kelas yang Anda ampu
                </div>
            </div>

            <div class="dashboard-stat-card">
                <div class="dashboard-stat-label">Tugas Dibuat</div>
                <div class="dashboard-stat-value">
                    <?= $total_tugas ?>
                </div>
                <div class="dashboard-stat-note">
                    Total tugas dari kelas yang Anda ampu
                </div>
            </div>

            <div class="dashboard-stat-card">
                <div class="dashboard-stat-label">Presensi</div>
                <div class="dashboard-stat-value">—</div>
                <div class="dashboard-stat-note">
                    Data presensi belum tersedia
                </div>
            </div>

        </div>
    </section>

    <!-- Aksi cepat -->
    <section class="dashboard-panel">
        <div class="dashboard-panel-header">
            <h3>Aksi Cepat</h3>
        </div>

        <div class="dashboard-aksi">
            <a class="btn" href="<?= e(url('dosen/materi.php')) ?>">
                Kelola Materi dan Tugas
            </a>

            <a class="btn btn-muda" href="<?= e(url('dosen/penilaian.php')) ?>">
                Beri Penilaian
            </a>

            <a class="btn btn-garis" href="<?= e(url('dosen/kelas.php')) ?>">
                Lihat Kelas
            </a>
        </div>
    </section>

    <!-- Informasi -->
    <div class="dashboard-info">
        <strong>Informasi:</strong>
        Jadwal mengajar dan data presensi belum ditampilkan karena
        tabel pendukungnya belum tersedia pada database saat ini.
    </div>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
