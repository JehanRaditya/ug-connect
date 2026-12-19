
<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$dosen = require_role('dosen');

$dosen_id = (int) $dosen['id'];

// Filter
$semester_filter = trim((string) ($_GET['semester'] ?? ''));
$kelas_id = (int) ($_GET['kelas'] ?? 0);
$pencarian = trim((string) ($_GET['cari'] ?? ''));

// =====================================================
// DAFTAR SEMESTER MILIK DOSEN
// =====================================================

$semester_list = query_all(
    'SELECT DISTINCT semester, tahun_ajaran
     FROM kelas
     WHERE dosen_id = ?
     ORDER BY tahun_ajaran DESC, semester DESC',
    [$dosen_id]
);

// =====================================================
// DAFTAR KELAS DOSEN
// =====================================================

$sql_kelas = '
    SELECT
        k.id,
        k.nama_kelas,
        k.tahun_ajaran,
        k.semester,
        mk.kode AS kode_mata_kuliah,
        mk.nama AS nama_mata_kuliah,
        COUNT(DISTINCT krs.mahasiswa_id) AS jumlah_mahasiswa
    FROM kelas k
    JOIN mata_kuliah mk
        ON mk.id = k.mata_kuliah_id
    LEFT JOIN krs
        ON krs.kelas_id = k.id
    WHERE k.dosen_id = ?';

$params_kelas = [$dosen_id];

if ($semester_filter !== '') {
    $bagian = explode('|', $semester_filter, 2);

    if (count($bagian) === 2) {
        $sql_kelas .= '
            AND k.semester = ?
            AND k.tahun_ajaran = ?';

        $params_kelas[] = $bagian[0];
        $params_kelas[] = $bagian[1];
    }
}

$sql_kelas .= '
    GROUP BY
        k.id,
        k.nama_kelas,
        k.tahun_ajaran,
        k.semester,
        mk.kode,
        mk.nama
    ORDER BY mk.nama ASC, k.nama_kelas ASC';

$kelas_list = query_all($sql_kelas, $params_kelas);

// =====================================================
// VALIDASI KELAS TERPILIH
// =====================================================

$kelas_terpilih = null;

foreach ($kelas_list as $kelas) {
    if ((int) $kelas['id'] === $kelas_id) {
        $kelas_terpilih = $kelas;
        break;
    }
}

if (!$kelas_terpilih && !empty($kelas_list)) {
    $kelas_terpilih = $kelas_list[0];
    $kelas_id = (int) $kelas_terpilih['id'];
}

// =====================================================
// TOTAL MAHASISWA DALAM KELAS
// =====================================================

$total_mahasiswa = 0;

if ($kelas_terpilih) {
    $total = query_one(
        'SELECT COUNT(*) AS total
         FROM krs
         WHERE kelas_id = ?',
        [$kelas_id]
    );

    $total_mahasiswa = (int) ($total['total'] ?? 0);
}

// =====================================================
// EKSPOR CSV
// =====================================================

if (isset($_GET['ekspor']) && $kelas_terpilih) {
    $data_ekspor = query_all(
        'SELECT
            u.nim_nip,
            u.nama
         FROM krs
         JOIN users u
            ON u.id = krs.mahasiswa_id
         JOIN kelas k
            ON k.id = krs.kelas_id
         WHERE k.id = ?
           AND k.dosen_id = ?
         ORDER BY u.nama ASC',
        [$kelas_id, $dosen_id]
    );

    header('Content-Type: text/csv; charset=utf-8');
    header(
        'Content-Disposition: attachment; filename="daftar-mahasiswa-kelas-' .
        $kelas_id . '.csv"'
    );

    $output = fopen('php://output', 'w');

    // BOM agar karakter UTF-8 terbaca dengan baik di Excel
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, ['NPM', 'Nama']);

    foreach ($data_ekspor as $row) {
        fputcsv($output, [
            $row['nim_nip'],
            $row['nama']
        ]);
    }

    fclose($output);
    exit;
}

// =====================================================
// DAFTAR MAHASISWA KELAS TERPILIH
// =====================================================

$mahasiswa_list = [];

if ($kelas_terpilih) {
    $sql_mahasiswa = '
        SELECT
            u.id,
            u.nim_nip,
            u.nama,
            COUNT(DISTINCT t.id) AS total_tugas,
            COUNT(DISTINCT p.id) AS tugas_terkumpul
        FROM krs
        JOIN kelas k
            ON k.id = krs.kelas_id
        JOIN users u
            ON u.id = krs.mahasiswa_id
        LEFT JOIN tugas t
            ON t.kelas_id = krs.kelas_id
        LEFT JOIN pengumpulan p
            ON p.tugas_id = t.id
            AND p.mahasiswa_id = u.id
        WHERE krs.kelas_id = ?
          AND k.dosen_id = ?';

    $params_mahasiswa = [$kelas_id, $dosen_id];

    if ($pencarian !== '') {
        $sql_mahasiswa .= '
            AND (
                u.nama LIKE ?
                OR u.nim_nip LIKE ?
            )';

        $params_mahasiswa[] = '%' . $pencarian . '%';
        $params_mahasiswa[] = '%' . $pencarian . '%';
    }

    $sql_mahasiswa .= '
        GROUP BY
            u.id,
            u.nim_nip,
            u.nama
        ORDER BY u.nama ASC';

    $mahasiswa_list = query_all(
        $sql_mahasiswa,
        $params_mahasiswa
    );
}

// =====================================================
// HALAMAN
// =====================================================

$page_title = 'Kelas Saya';
require_once __DIR__ . '/../includes/header.php';
?>

<section>

    <div class="banner">
        <h1>Kelas Saya</h1>
        <p>Daftar kelas yang diampu pada semester ini.</p>

        <form method="get">
            <label for="semester">Pilih Semester</label>

            <select
                name="semester"
                id="semester"
                onchange="this.form.submit()"
            >
                <option value="">Semua Semester</option>

                <?php foreach ($semester_list as $semester): ?>
                    <?php
                    $value = $semester['semester'] . '|' .
                             $semester['tahun_ajaran'];
                    ?>

                    <option
                        value="<?= e($value) ?>"
                        <?= $semester_filter === $value ? 'selected' : '' ?>
                    >
                        <?= e(
                            $semester['semester'] . ' ' .
                            $semester['tahun_ajaran']
                        ) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <h2>Daftar Kelas</h2>

    <?php if (empty($kelas_list)): ?>

        <div class="card">
            <p>Belum ada kelas yang ditugaskan kepada Anda.</p>
        </div>

    <?php else: ?>

        <div class="grid">

            <?php foreach ($kelas_list as $kelas): ?>

                <div class="card">

                    <span class="badge">
                        <?= e($kelas['kode_mata_kuliah']) ?>
                    </span>

                    <h3>
                        <?= e($kelas['nama_mata_kuliah']) ?>
                    </h3>

                    <p>
                        Kelas <?= e($kelas['nama_kelas']) ?>
                    </p>

                    <p>
                        <?= e($kelas['semester']) ?>
                        <?= e($kelas['tahun_ajaran']) ?>
                    </p>

                    <p>
                        <strong>
                            <?= (int) $kelas['jumlah_mahasiswa'] ?>
                        </strong>
                        mahasiswa
                    </p>

                    <?php if ((int) $kelas['id'] === $kelas_id): ?>
                        <span class="badge badge-gelap">
                            Dipilih
                        </span>
                    <?php endif; ?>

                    <a
                        class="btn"
                        href="?semester=<?= urlencode($semester_filter) ?>&kelas=<?= (int) $kelas['id'] ?>"
                    >
                        Buka kelas
                    </a>

                </div>

            <?php endforeach; ?>

        </div>

        <?php if ($kelas_terpilih): ?>

            <div class="card">

                <h2>
                    Daftar Mahasiswa -
                    <?= e($kelas_terpilih['nama_kelas']) ?>
                </h2>

                <p>
                    <?= e($kelas_terpilih['nama_mata_kuliah']) ?>
                    (<?= e($kelas_terpilih['kode_mata_kuliah']) ?>)
                </p>

                <form method="get">

                    <input
                        type="hidden"
                        name="kelas"
                        value="<?= $kelas_id ?>"
                    >

                    <input
                        type="hidden"
                        name="semester"
                        value="<?= e($semester_filter) ?>"
                    >

                    <label for="cari">
                        Cari nama atau NPM
                    </label>

                    <input
                        type="search"
                        name="cari"
                        id="cari"
                        placeholder="Masukkan nama atau NPM"
                        value="<?= e($pencarian) ?>"
                    >

                    <button type="submit">Cari</button>

                    <?php if ($pencarian !== ''): ?>
                        <a
                            class="btn btn-muda"
                            href="?kelas=<?= $kelas_id ?>&semester=<?= urlencode($semester_filter) ?>"
                        >
                            Reset pencarian
                        </a>
                    <?php endif; ?>

                </form>

                <p>
                    <a
                        class="btn btn-muda"
                        href="?kelas=<?= $kelas_id ?>&semester=<?= urlencode($semester_filter) ?>&ekspor=1"
                    >
                        Ekspor daftar mahasiswa
                    </a>
                </p>

                <div class="card">

                    <table>

                        <thead>
                            <tr>
                                <th>NPM</th>
                                <th>Nama</th>
                                <th>Tugas Terkumpul</th>
                                <th>Presensi</th>
                                <th>Rata-rata Nilai</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($mahasiswa_list)): ?>

                                <tr>
                                    <td colspan="5">
                                        Tidak ada mahasiswa yang ditemukan.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($mahasiswa_list as $mhs): ?>

                                    <tr>

                                        <td>
                                            <?= e($mhs['nim_nip']) ?>
                                        </td>

                                        <td>
                                            <?= e($mhs['nama']) ?>
                                        </td>

                                        <td>
                                            <?= (int) $mhs['tugas_terkumpul'] ?>
                                            dari
                                            <?= (int) $mhs['total_tugas'] ?>
                                        </td>

                                        <td>
                                            <span class="badge">
                                                Belum tersedia
                                            </span>
                                        </td>

                                        <td>
                                            <span class="badge">
                                                Belum tersedia
                                            </span>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

                <p>
                    Menampilkan
                    <strong><?= count($mahasiswa_list) ?></strong>
                    dari
                    <strong><?= $total_mahasiswa ?></strong>
                    mahasiswa.
                </p>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
