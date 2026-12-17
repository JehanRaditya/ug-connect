
<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';

$dosen = require_role('dosen');
$errors = [];

// Ambil kelas milik dosen
$kelas_list = query_all(
    'SELECT k.id, k.nama_kelas, mk.nama AS nama_mata_kuliah
     FROM kelas k
     JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     WHERE k.dosen_id = ?
     ORDER BY mk.nama, k.nama_kelas',
    [$dosen['id']]
);

$kelas_id = (int) ($_GET['kelas'] ?? $_POST['kelas_id'] ?? 0);
$tugas_id = (int) ($_GET['tugas'] ?? $_POST['tugas_id'] ?? 0);
$filter = $_GET['filter'] ?? 'semua';

if (!in_array($filter, ['semua', 'belum', 'terlambat'], true)) {
    $filter = 'semua';
}

// Pastikan kelas memang milik dosen
if ($kelas_id > 0) {
    $valid_kelas = query_one(
        'SELECT id FROM kelas WHERE id = ? AND dosen_id = ?',
        [$kelas_id, $dosen['id']]
    );

    if (!$valid_kelas) $kelas_id = 0;
}

// Ambil tugas sesuai kelas
$tugas_list = [];

if ($kelas_id > 0) {
    $tugas_list = query_all(
        'SELECT id, judul, deadline
         FROM tugas
         WHERE kelas_id = ?
         ORDER BY deadline DESC',
        [$kelas_id]
    );
} else {
    $tugas_list = query_all(
        'SELECT t.id, t.judul, t.deadline
         FROM tugas t
         JOIN kelas k ON k.id = t.kelas_id
         WHERE k.dosen_id = ?
         ORDER BY t.deadline DESC',
        [$dosen['id']]
    );
}

// Validasi tugas terpilih
if ($tugas_id > 0) {
    $valid_tugas = query_one(
        'SELECT t.id, t.kelas_id
         FROM tugas t
         JOIN kelas k ON k.id = t.kelas_id
         WHERE t.id = ? AND k.dosen_id = ?',
        [$tugas_id, $dosen['id']]
    );

    if (!$valid_tugas || ($kelas_id > 0 && (int) $valid_tugas['kelas_id'] !== $kelas_id)) {
        $tugas_id = 0;
    }
}

// Jika belum memilih tugas, gunakan tugas pertama
if ($tugas_id === 0 && !empty($tugas_list)) {
    $tugas_id = (int) $tugas_list[0]['id'];
}

// Simpan nilai
if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('aksi') === 'simpan_nilai') {
    csrf_check();

    $tugas_valid = query_one(
        'SELECT t.id, t.kelas_id
         FROM tugas t
         JOIN kelas k ON k.id = t.kelas_id
         WHERE t.id = ? AND k.dosen_id = ?',
        [$tugas_id, $dosen['id']]
    );

    if (!$tugas_valid) {
        $errors[] = 'Tugas tidak valid.';
    } else {
        $nilai_input = $_POST['nilai'] ?? [];
        $catatan_input = $_POST['catatan'] ?? [];

        try {
            $pdo = db();
            $pdo->beginTransaction();

            foreach ($nilai_input as $pengumpulan_id => $nilai_raw) {
                $pengumpulan_id = (int) $pengumpulan_id;

                if ($nilai_raw === '') continue;

                if (!is_numeric($nilai_raw) || $nilai_raw < 0 || $nilai_raw > 100) {
                    throw new RuntimeException('Nilai harus berupa angka antara 0 sampai 100.');
                }

                $pengumpulan = query_one(
                    'SELECT p.id, p.mahasiswa_id, p.tugas_id, p.nilai,
                            t.kelas_id
                     FROM pengumpulan p
                     JOIN tugas t ON t.id = p.tugas_id
                     JOIN kelas k ON k.id = t.kelas_id
                     WHERE p.id = ? AND p.tugas_id = ?
                       AND k.dosen_id = ?',
                    [$pengumpulan_id, $tugas_id, $dosen['id']]
                );

                if (!$pengumpulan) continue;

                $nilai = (float) $nilai_raw;
                $catatan = trim((string) ($catatan_input[$pengumpulan_id] ?? ''));

                // Simpan nilai dan komentar pengumpulan
                execute(
                    'UPDATE pengumpulan
                     SET nilai = ?, catatan = ?
                     WHERE id = ?',
                    [$nilai, $catatan, $pengumpulan_id]
                );

                // Cari KRS mahasiswa pada kelas tersebut
                $krs = query_one(
                    'SELECT id FROM krs
                     WHERE mahasiswa_id = ? AND kelas_id = ?',
                    [
                        $pengumpulan['mahasiswa_id'],
                        $pengumpulan['kelas_id']
                    ]
                );

                // Sinkronkan nilai ke tabel akademik jika KRS tersedia
                if ($krs) {
                    if ($nilai >= 85) {
                        $huruf = 'A';
                    } elseif ($nilai >= 80) {
                        $huruf = 'A-';
                    } elseif ($nilai >= 75) {
                        $huruf = 'B+';
                    } elseif ($nilai >= 70) {
                        $huruf = 'B';
                    } elseif ($nilai >= 65) {
                        $huruf = 'B-';
                    } elseif ($nilai >= 60) {
                        $huruf = 'C';
                    } elseif ($nilai >= 50) {
                        $huruf = 'D';
                    } else {
                        $huruf = 'E';
                    }

                    execute(
                        'INSERT INTO nilai (krs_id, nilai_angka, nilai_huruf)
                         VALUES (?, ?, ?)
                         ON DUPLICATE KEY UPDATE
                            nilai_angka = VALUES(nilai_angka),
                            nilai_huruf = VALUES(nilai_huruf)',
                        [$krs['id'], $nilai, $huruf]
                    );
                }
            }

            $pdo->commit();

            flash_set('success', 'Nilai berhasil disimpan.');
            redirect('dosen/penilaian.php?kelas=' . $kelas_id . '&tugas=' . $tugas_id);
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Gagal menyimpan nilai. Silakan periksa kembali data.';
        }
    }
}

// Ekspor nilai CSV
if (isset($_GET['ekspor']) && $tugas_id > 0) {
    $data_ekspor = query_all(
        'SELECT u.nim_nip, u.nama, p.dikumpulkan_pada,
                p.nilai, p.catatan, p.file_path, t.deadline
         FROM pengumpulan p
         JOIN users u ON u.id = p.mahasiswa_id
         JOIN tugas t ON t.id = p.tugas_id
         JOIN kelas k ON k.id = t.kelas_id
         WHERE t.id = ? AND k.dosen_id = ?
         ORDER BY u.nama',
        [$tugas_id, $dosen['id']]
    );

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="nilai-tugas-' . $tugas_id . '.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

    fputcsv($output, ['NPM/NIP', 'Nama', 'Waktu Kumpul', 'Nilai', 'Komentar', 'Status']);

    foreach ($data_ekspor as $row) {
        $status = strtotime($row['dikumpulkan_pada']) > strtotime($row['deadline'])
            ? 'Terlambat'
            : 'Tepat waktu';

        fputcsv($output, [
            $row['nim_nip'],
            $row['nama'],
            $row['dikumpulkan_pada'],
            $row['nilai'],
            $row['catatan'],
            $status
        ]);
    }

    fclose($output);
    exit;
}

// Ambil data mahasiswa dan pengumpulan tugas
$mahasiswa_list = [];
$jumlah_terkumpul = 0;
$jumlah_dinilai = 0;
$total_nilai = 0;
$jumlah_nilai = 0;

if ($tugas_id > 0) {
    $mahasiswa_list = query_all(
        'SELECT u.id AS mahasiswa_id, u.nim_nip, u.nama,
                p.id AS pengumpulan_id, p.file_path,
                p.dikumpulkan_pada, p.nilai, p.catatan,
                t.deadline
         FROM krs
         JOIN users u ON u.id = krs.mahasiswa_id
         JOIN tugas t ON t.kelas_id = krs.kelas_id
         JOIN kelas k ON k.id = t.kelas_id
         LEFT JOIN pengumpulan p
            ON p.tugas_id = t.id AND p.mahasiswa_id = u.id
         WHERE t.id = ? AND k.dosen_id = ?
         ORDER BY u.nama',
        [$tugas_id, $dosen['id']]
    );

    foreach ($mahasiswa_list as $mhs) {
        if ($mhs['pengumpulan_id'] !== null) {
            $jumlah_terkumpul++;

            if ($mhs['nilai'] !== null) {
                $jumlah_dinilai++;
                $total_nilai += (float) $mhs['nilai'];
                $jumlah_nilai++;
            }
        }
    }
}

// Terapkan filter tampilan
if ($filter === 'belum') {
    $mahasiswa_list = array_filter(
        $mahasiswa_list,
        fn($mhs) => $mhs['pengumpulan_id'] !== null && $mhs['nilai'] === null
    );
} elseif ($filter === 'terlambat') {
    $mahasiswa_list = array_filter(
        $mahasiswa_list,
        fn($mhs) => $mhs['pengumpulan_id'] !== null
            && strtotime($mhs['dikumpulkan_pada']) > strtotime($mhs['deadline'])
    );
}

$rata_rata = $jumlah_nilai > 0
    ? round($total_nilai / $jumlah_nilai, 2)
    : 0;

$page_title = 'Penilaian';
require_once __DIR__ . '/../includes/header.php';
?>

<section>
    <div class="banner">
        <h1>Penilaian</h1>
        <p>Periksa pengumpulan tugas, berikan nilai, dan tulis umpan balik untuk mahasiswa.</p>
    </div>

    <?php if ($errors): ?>
        <div class="error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <h2>Filter Penilaian</h2>

        <form method="get">
            <div class="grid">
                <div>
                    <label for="kelas">Kelas</label>
                    <select name="kelas" id="kelas" onchange="this.form.submit()">
                        <option value="0">Semua Kelas</option>
                        <?php foreach ($kelas_list as $kelas): ?>
                            <option value="<?= (int) $kelas['id'] ?>"
                                <?= $kelas_id === (int) $kelas['id'] ? 'selected' : '' ?>>
                                <?= e($kelas['nama_mata_kuliah'] . ' - ' . $kelas['nama_kelas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="tugas">Tugas</label>
                    <select name="tugas" id="tugas">
                        <option value="0">Pilih tugas</option>
                        <?php foreach ($tugas_list as $tugas): ?>
                            <option value="<?= (int) $tugas['id'] ?>"
                                <?= $tugas_id === (int) $tugas['id'] ? 'selected' : '' ?>>
                                <?= e($tugas['judul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <button type="submit">Tampilkan</button>
        </form>
    </div>

    <?php if ($tugas_id > 0): ?>

        <div class="stats">
            <div class="card">
                <p>Terkumpul</p>
                <strong><?= $jumlah_terkumpul ?> / <?= count($mahasiswa_list) + (count($mahasiswa_list) === 0 ? 0 : 0) ?></strong>
            </div>

            <div class="card">
                <p>Sudah dinilai</p>
                <strong><?= $jumlah_dinilai ?> / <?= $jumlah_terkumpul ?></strong>
            </div>

            <div class="card">
                <p>Rata-rata nilai</p>
                <strong><?= $jumlah_nilai > 0 ? e((string) $rata_rata) : '-' ?></strong>
            </div>
        </div>

        <div class="card">
            <h2>Pengumpulan Tugas</h2>

            <p>
                <a href="?kelas=<?= $kelas_id ?>&tugas=<?= $tugas_id ?>&filter=semua">Semua</a> |
                <a href="?kelas=<?= $kelas_id ?>&tugas=<?= $tugas_id ?>&filter=belum">Belum dinilai</a> |
                <a href="?kelas=<?= $kelas_id ?>&tugas=<?= $tugas_id ?>&filter=terlambat">Terlambat</a>
            </p>

            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="simpan_nilai">
                <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
                <input type="hidden" name="tugas_id" value="<?= $tugas_id ?>">

                <table>
                    <thead>
                        <tr>
                            <th>NPM</th>
                            <th>Nama</th>
                            <th>Waktu Kumpul</th>
                            <th>Berkas</th>
                            <th>Status</th>
                            <th>Nilai (0–100)</th>
                            <th>Komentar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$mahasiswa_list): ?>
                            <tr>
                                <td colspan="7">Tidak ada data untuk filter ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($mahasiswa_list as $mhs): ?>
                                <?php
                                $sudah_kumpul = $mhs['pengumpulan_id'] !== null;
                                $terlambat = $sudah_kumpul
                                    && strtotime($mhs['dikumpulkan_pada']) > strtotime($mhs['deadline']);
                                ?>
                                <tr>
                                    <td><?= e($mhs['nim_nip']) ?></td>
                                    <td><?= e($mhs['nama']) ?></td>
                                    <td>
                                        <?= $sudah_kumpul
                                            ? e(date('d/m/Y H:i', strtotime($mhs['dikumpulkan_pada'])))
                                            : '-' ?>
                                    </td>
                                    <td>
                                        <?php if ($sudah_kumpul && $mhs['file_path']): ?>
                                            <a href="<?= e(url('uploads/' . $mhs['file_path'])) ?>"
                                               target="_blank" rel="noopener">Buka berkas</a>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!$sudah_kumpul): ?>
                                            <span class="badge">Belum mengumpulkan</span>
                                        <?php elseif ($terlambat): ?>
                                            <span class="badge">Terlambat</span>
                                        <?php else: ?>
                                            <span class="badge">Tepat waktu</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($sudah_kumpul): ?>
                                            <input type="number"
                                                name="nilai[<?= (int) $mhs['pengumpulan_id'] ?>]"
                                                min="0" max="100" step="0.01"
                                                value="<?= $mhs['nilai'] !== null ? e((string) $mhs['nilai']) : '' ?>"
                                                placeholder="0–100">
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($sudah_kumpul): ?>
                                            <textarea
                                                name="catatan[<?= (int) $mhs['pengumpulan_id'] ?>]"
                                                rows="2"><?= e($mhs['catatan']) ?></textarea>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <p>
                    Rata-rata kelas saat ini:
                    <strong><?= $jumlah_nilai > 0 ? e((string) $rata_rata) : 'Belum ada nilai' ?></strong>
                </p>

                <a class="btn btn-muda"
                   href="?kelas=<?= $kelas_id ?>&tugas=<?= $tugas_id ?>&ekspor=1">
                    Ekspor nilai
                </a>

                <button type="submit">Simpan semua nilai</button>
            </form>
        </div>

    <?php else: ?>
        <div class="card">
            <p>Belum ada tugas yang dapat dinilai. Pilih kelas yang memiliki tugas terlebih dahulu.</p>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
