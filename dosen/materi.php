
<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

$dosen = require_role('dosen');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');

    // Tambah materi
    if ($aksi === 'tambah_materi') {
        $kelas_id = (int) post('kelas_id');
        $judul = post('judul');
        $deskripsi = post('deskripsi');

        $kelas = query_one(
            'SELECT id FROM kelas WHERE id = ? AND dosen_id = ?',
            [$kelas_id, $dosen['id']]
        );

        if (!$kelas) $errors[] = 'Kelas tidak valid.';
        if ($judul === '') $errors[] = 'Judul materi wajib diisi.';

        if (!$errors) {
            $upload = save_upload('file_materi', 'materi', 'document');

            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                try {
                    execute(
                        'INSERT INTO materi (kelas_id, judul, deskripsi, file_path)
                         VALUES (?, ?, ?, ?)',
                        [
                            $kelas_id,
                            $judul,
                            $deskripsi,
                            $upload['kosong'] ? null : $upload['path']
                        ]
                    );

                    flash_set('success', 'Materi berhasil ditambahkan.');
                    redirect('dosen/materi.php');
                } catch (Throwable $e) {
                    if (!$upload['kosong']) delete_upload($upload['path']);
                    $errors[] = 'Gagal menyimpan materi.';
                }
            }
        }
    }

    // Hapus materi
    if ($aksi === 'hapus_materi') {
        $id = (int) post('materi_id');

        $materi = query_one(
            'SELECT m.id, m.file_path
             FROM materi m
             JOIN kelas k ON k.id = m.kelas_id
             WHERE m.id = ? AND k.dosen_id = ?',
            [$id, $dosen['id']]
        );

        if ($materi) {
            execute('DELETE FROM materi WHERE id = ?', [$id]);
            delete_upload($materi['file_path']);
            flash_set('success', 'Materi berhasil dihapus.');
        } else {
            flash_set('error', 'Materi tidak ditemukan.');
        }

        redirect('dosen/materi.php');
    }

    // Tambah tugas
    if ($aksi === 'tambah_tugas') {
        $kelas_id = (int) post('kelas_id');
        $judul = post('judul_tugas');
        $deskripsi = post('deskripsi_tugas');
        $deadline = post('deadline');

        $kelas = query_one(
            'SELECT id FROM kelas WHERE id = ? AND dosen_id = ?',
            [$kelas_id, $dosen['id']]
        );

        if (!$kelas) $errors[] = 'Kelas tidak valid.';
        if ($judul === '') $errors[] = 'Judul tugas wajib diisi.';
        if ($deadline === '') $errors[] = 'Deadline wajib diisi.';
        if ($deadline !== '' && strtotime($deadline) === false) {
            $errors[] = 'Format deadline tidak valid.';
        }

        if (!$errors) {
            $upload = save_upload('file_tugas', 'tugas', 'document');

            if (!$upload['ok']) {
                $errors[] = $upload['error'];
            } else {
                try {
                    execute(
                        'INSERT INTO tugas (kelas_id, judul, deskripsi, deadline, file_path)
                         VALUES (?, ?, ?, ?, ?)',
                        [
                            $kelas_id,
                            $judul,
                            $deskripsi,
                            $deadline,
                            $upload['kosong'] ? null : $upload['path']
                        ]
                    );

                    flash_set('success', 'Tugas berhasil dipublikasikan.');
                    redirect('dosen/materi.php');
                } catch (Throwable $e) {
                    if (!$upload['kosong']) delete_upload($upload['path']);
                    $errors[] = 'Gagal menyimpan tugas.';
                }
            }
        }
    }

    // Hapus tugas
    if ($aksi === 'hapus_tugas') {
        $id = (int) post('tugas_id');

        $tugas = query_one(
            'SELECT t.id, t.file_path
             FROM tugas t
             JOIN kelas k ON k.id = t.kelas_id
             WHERE t.id = ? AND k.dosen_id = ?',
            [$id, $dosen['id']]
        );

        if ($tugas) {
            execute('DELETE FROM tugas WHERE id = ?', [$id]);
            delete_upload($tugas['file_path']);
            flash_set('success', 'Tugas berhasil dihapus.');
        } else {
            flash_set('error', 'Tugas tidak ditemukan.');
        }

        redirect('dosen/materi.php');
    }
}

// Ambil kelas dosen
$kelas_list = query_all(
    'SELECT id, nama_kelas FROM kelas
     WHERE dosen_id = ?
     ORDER BY nama_kelas',
    [$dosen['id']]
);

// Filter kelas
$filter_kelas = (int) ($_GET['kelas'] ?? 0);

if ($filter_kelas > 0) {
    $valid = query_one(
        'SELECT id FROM kelas WHERE id = ? AND dosen_id = ?',
        [$filter_kelas, $dosen['id']]
    );

    if (!$valid) $filter_kelas = 0;
}

// Ambil materi
$sql_materi = '
    SELECT m.*, k.nama_kelas, mk.nama AS nama_mata_kuliah
    FROM materi m
    JOIN kelas k ON k.id = m.kelas_id
    JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
    WHERE k.dosen_id = ?';

$params_materi = [$dosen['id']];

if ($filter_kelas > 0) {
    $sql_materi .= ' AND k.id = ?';
    $params_materi[] = $filter_kelas;
}

$sql_materi .= ' ORDER BY m.created_at DESC';
$materi_list = query_all($sql_materi, $params_materi);

// Ambil tugas
$sql_tugas = '
    SELECT t.*, k.nama_kelas,
           COUNT(p.id) AS jumlah_pengumpulan
    FROM tugas t
    JOIN kelas k ON k.id = t.kelas_id
    LEFT JOIN pengumpulan p ON p.tugas_id = t.id
    WHERE k.dosen_id = ?';

$params_tugas = [$dosen['id']];

if ($filter_kelas > 0) {
    $sql_tugas .= ' AND k.id = ?';
    $params_tugas[] = $filter_kelas;
}

$sql_tugas .= '
    GROUP BY t.id, k.nama_kelas
    ORDER BY t.deadline ASC';

$tugas_list = query_all($sql_tugas, $params_tugas);

$page_title = 'Materi dan Tugas';
require_once __DIR__ . '/../includes/header.php';
?>

<section>
    <div class="banner">
        <h1>Materi dan Tugas</h1>
        <p>Kelola materi, tugas, dan kuis untuk kelas yang Anda ampu.</p>
        <a href="#form-materi" class="btn">Unggah Materi</a>
    </div>

    <?php if ($errors): ?>
        <div class="error">
            <?php foreach ($errors as $error): ?>
                <p><?= e($error) ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="grid">

        <!-- DAFTAR KONTEN -->
        <div class="card" id="daftar-konten">
            <h2>Daftar Konten</h2>

            <form method="get">
                <label for="kelas">Pilih Kelas</label>
                <select name="kelas" id="kelas" onchange="this.form.submit()">
                    <option value="0">Semua Kelas</option>
                    <?php foreach ($kelas_list as $kelas): ?>
                        <option value="<?= (int) $kelas['id'] ?>"
                            <?= $filter_kelas === (int) $kelas['id'] ? 'selected' : '' ?>>
                            <?= e($kelas['nama_kelas']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <h2 style="margin-top:24px">Materi</h2>

            <?php if (!$materi_list): ?>
                <p>Belum ada materi.</p>
            <?php else: ?>
                <?php foreach ($materi_list as $materi): ?>
                    <div class="item">
                        <div>
                            <strong><?= e($materi['judul']) ?></strong>
                            <p>
                                <?= e($materi['nama_mata_kuliah']) ?>
                                · <?= e($materi['nama_kelas']) ?>
                            </p>
                            <?php if ($materi['file_path']): ?>
                                <a href="<?= e(url('uploads/' . $materi['file_path'])) ?>"
                                   target="_blank" rel="noopener">Lihat file</a>
                            <?php endif; ?>
                        </div>

                        <form method="post"
                            onsubmit="return confirm('Hapus materi ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus_materi">
                            <input type="hidden" name="materi_id"
                                value="<?= (int) $materi['id'] ?>">
                            <button class="btn-danger btn-kecil" type="submit">Hapus</button>
                        </form>
                    </div>
                    <?php if ($materi['deskripsi']): ?>
                        <p><?= nl2br(e($materi['deskripsi'])) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <h2 style="margin-top:28px">Tugas</h2>

            <?php if (!$tugas_list): ?>
                <p>Belum ada tugas.</p>
            <?php else: ?>
                <?php foreach ($tugas_list as $tugas): ?>
                    <div class="item">
                        <div>
                            <strong><?= e($tugas['judul']) ?></strong>
                            <p><?= e($tugas['nama_kelas']) ?></p>
                            <small>
                                Deadline:
                                <?= e(date('d/m/Y H:i', strtotime($tugas['deadline']))) ?>
                            </small>
                            <p>
                                <span class="badge">
                                    <?= (int) $tugas['jumlah_pengumpulan'] ?> pengumpulan
                                </span>
                            </p>
                            <?php if ($tugas['file_path']): ?>
                                <a href="<?= e(url('uploads/' . $tugas['file_path'])) ?>"
                                   target="_blank" rel="noopener">Lihat lampiran</a>
                            <?php endif; ?>
                        </div>

                        <form method="post"
                            onsubmit="return confirm('Hapus tugas ini? Pengumpulan mahasiswa juga akan terhapus. Lanjutkan?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="aksi" value="hapus_tugas">
                            <input type="hidden" name="tugas_id"
                                value="<?= (int) $tugas['id'] ?>">
                            <button class="btn-danger btn-kecil" type="submit">Hapus</button>
                        </form>
                    </div>
                    <?php if ($tugas['deskripsi']): ?>
                        <p><?= nl2br(e($tugas['deskripsi'])) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
            <?php endif; ?>

            <h2 style="margin-top:28px">Kuis</h2>
            <p>Fitur kuis belum tersedia pada database saat ini.</p>
        </div>

        <!-- FORM MATERI DAN TUGAS -->
        <div>
            <div class="card" id="form-materi">
                <h2>Unggah Materi</h2>

                <?php if (!$kelas_list): ?>
                    <p>Belum ada kelas yang dapat dipilih.</p>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="tambah_materi">

                        <label for="kelas_materi">Kelas</label>
                        <select name="kelas_id" id="kelas_materi" required>
                            <option value="">Pilih kelas</option>
                            <?php foreach ($kelas_list as $kelas): ?>
                                <option value="<?= (int) $kelas['id'] ?>">
                                    <?= e($kelas['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="judul_materi">Judul Materi</label>
                        <input type="text" name="judul" id="judul_materi"
                               maxlength="150" required>

                        <label for="deskripsi_materi">Deskripsi</label>
                        <textarea name="deskripsi" id="deskripsi_materi" rows="3"></textarea>

                        <label for="file_materi">Lampiran</label>
                        <input type="file" name="file_materi" id="file_materi"
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.txt">

                        <button type="submit">Simpan Materi</button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="card" id="buat-tugas">
                <h2>Buat Tugas Baru</h2>

                <?php if (!$kelas_list): ?>
                    <p>Belum ada kelas yang dapat dipilih.</p>
                <?php else: ?>
                    <form method="post" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="hidden" name="aksi" value="tambah_tugas">

                        <label for="judul_tugas">Judul Tugas</label>
                        <input type="text" name="judul_tugas" id="judul_tugas"
                               maxlength="150" required>

                        <label for="kelas_tugas">Kelas Tujuan</label>
                        <select name="kelas_id" id="kelas_tugas" required>
                            <option value="">Pilih kelas</option>
                            <?php foreach ($kelas_list as $kelas): ?>
                                <option value="<?= (int) $kelas['id'] ?>">
                                    <?= e($kelas['nama_kelas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <label for="deskripsi_tugas">Deskripsi dan Instruksi</label>
                        <textarea name="deskripsi_tugas" id="deskripsi_tugas"
                                  rows="5"></textarea>

                        <label for="deadline">Batas Pengumpulan</label>
                        <input type="datetime-local" name="deadline"
                               id="deadline" required>

                        <label for="file_tugas">Lampiran</label>
                        <input type="file" name="file_tugas" id="file_tugas"
                               accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.txt">

                        <p>
                            <small>Bobot nilai, draft, dan notifikasi belum tersedia
                            pada struktur database saat ini.</small>
                        </p>

                        <button type="submit">Publikasikan</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
