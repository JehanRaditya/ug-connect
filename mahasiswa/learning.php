
<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/upload.php';

$mahasiswa = require_role('mahasiswa');

/* =====================================================
   PROSES PENGUMPULAN TUGAS
===================================================== */

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['kumpulkan_tugas'])) {
    csrf_check();

    $tugas_id = (int) ($_POST['tugas_id'] ?? 0);
    $catatan = post('catatan');

    $tugas = query_one(
        'SELECT t.id, t.kelas_id
         FROM tugas t
         JOIN krs kr ON kr.kelas_id = t.kelas_id
         WHERE t.id = ? AND kr.mahasiswa_id = ?',
        [$tugas_id, $mahasiswa['id']]
    );

    if (!$tugas) {
        flash_set('error', 'Tugas tidak ditemukan atau bukan bagian dari kelas Anda.');
        redirect('mahasiswa/learning.php');
    }

    $upload = save_upload('file_pengumpulan', 'pengumpulan', 'document');

    if (!$upload['ok']) {
        flash_set('error', $upload['error']);
        redirect('mahasiswa/learning.php#tugas');
    }

    if ($upload['kosong']) {
        flash_set('error', 'Pilih berkas tugas terlebih dahulu.');
        redirect('mahasiswa/learning.php#tugas');
    }

    $lama = query_one(
        'SELECT file_path FROM pengumpulan
         WHERE tugas_id = ? AND mahasiswa_id = ?',
        [$tugas_id, $mahasiswa['id']]
    );

    try {
        execute(
            'INSERT INTO pengumpulan
                (tugas_id, mahasiswa_id, file_path, catatan, dikumpulkan_pada)
             VALUES (?, ?, ?, ?, NOW())
             ON DUPLICATE KEY UPDATE
                file_path = VALUES(file_path),
                catatan = VALUES(catatan),
                dikumpulkan_pada = NOW()',
            [$tugas_id, $mahasiswa['id'], $upload['path'], $catatan]
        );

        if ($lama && !empty($lama['file_path'])) {
            delete_upload($lama['file_path']);
        }

        flash_set('success', 'Tugas berhasil dikumpulkan.');
    } catch (Throwable $e) {
        delete_upload($upload['path']);
        flash_set('error', 'Pengumpulan tugas gagal disimpan.');
    }

    redirect('mahasiswa/learning.php#tugas');
}

/* =====================================================
   DATA KELAS MAHASISWA
===================================================== */

$kelas_list = query_all(
    'SELECT
        k.id,
        k.nama_kelas,
        k.tahun_ajaran,
        k.semester,
        mk.kode AS kode_mata_kuliah,
        mk.nama AS nama_mata_kuliah,
        mk.sks,
        d.nama AS nama_dosen,
        COUNT(DISTINCT t.id) AS jumlah_tugas,
        COUNT(DISTINCT CASE
            WHEN p.id IS NOT NULL THEN t.id
        END) AS tugas_terkumpul
     FROM krs kr
     JOIN kelas k ON k.id = kr.kelas_id
     JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     LEFT JOIN users d ON d.id = k.dosen_id
     LEFT JOIN tugas t ON t.kelas_id = k.id
     LEFT JOIN pengumpulan p
        ON p.tugas_id = t.id
        AND p.mahasiswa_id = kr.mahasiswa_id
     WHERE kr.mahasiswa_id = ?
     GROUP BY
        k.id, k.nama_kelas, k.tahun_ajaran, k.semester,
        mk.kode, mk.nama, mk.sks, d.nama
     ORDER BY mk.nama ASC',
    [$mahasiswa['id']]
);

$kelas_ids = array_map(
    static fn($kelas) => (int) $kelas['id'],
    $kelas_list
);

/* =====================================================
   DATA MATERI
===================================================== */

$materi_list = [];

if (!empty($kelas_ids)) {
    $marks = implode(',', array_fill(0, count($kelas_ids), '?'));

    $materi_list = query_all(
        "SELECT
            m.id, m.judul, m.deskripsi, m.file_path, m.created_at,
            mk.nama AS nama_mata_kuliah,
            mk.kode AS kode_mata_kuliah
         FROM materi m
         JOIN kelas k ON k.id = m.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         WHERE k.id IN ($marks)
         ORDER BY m.created_at DESC
         LIMIT 5",
        $kelas_ids
    );
}

/* =====================================================
   DATA TUGAS
===================================================== */

$tugas_list = [];

if (!empty($kelas_ids)) {
    $marks = implode(',', array_fill(0, count($kelas_ids), '?'));

    $tugas_list = query_all(
        "SELECT
            t.id, t.judul, t.deskripsi, t.deadline, t.file_path,
            mk.nama AS nama_mata_kuliah,
            p.id AS pengumpulan_id,
            p.file_path AS file_pengumpulan,
            p.catatan AS catatan_pengumpulan,
            p.dikumpulkan_pada
         FROM tugas t
         JOIN kelas k ON k.id = t.kelas_id
         JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
         LEFT JOIN pengumpulan p
            ON p.tugas_id = t.id
            AND p.mahasiswa_id = ?
         WHERE k.id IN ($marks)
         ORDER BY
            CASE WHEN t.deadline IS NULL THEN 1 ELSE 0 END,
            t.deadline ASC",
        array_merge([$mahasiswa['id']], $kelas_ids)
    );
}

/* =====================================================
   HITUNG PROGRES
===================================================== */

$total_tugas = count($tugas_list);
$total_terkumpul = 0;

foreach ($tugas_list as $tugas) {
    if (!empty($tugas['pengumpulan_id'])) {
        $total_terkumpul++;
    }
}

$progres = $total_tugas > 0
    ? (int) round(($total_terkumpul / $total_tugas) * 100)
    : 0;

$page_title = 'Learning Center';
require_once __DIR__ . '/../includes/header.php';
?>

<style>
/* CSS TAMBAHAN KHUSUS LEARNING CENTER */

.learning-page {
    display: flex;
    flex-direction: column;
    gap: 28px;
}

.learning-heading h1 {
    color: var(--ungu);
    margin-bottom: 6px;
}

.learning-heading > p {
    color: var(--teks-redup);
}

.learning-anchor {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px;
    padding: 14px 18px;
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
}

.learning-anchor a {
    color: var(--ungu);
    text-decoration: underline;
    font-weight: 600;
}

.learning-section {
    display: flex;
    flex-direction: column;
    gap: 16px;
    scroll-margin-top: 24px;
}

.learning-section > h2,
.learning-subsection h3 {
    color: var(--ungu);
}

.learning-course-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}

.learning-course-card {
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
    padding: 22px;
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.learning-course-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}

.learning-tag,
.learning-meeting {
    display: inline-flex;
    align-items: center;
    border-radius: 20px;
    padding: 6px 11px;
    font-size: 12px;
    font-weight: 600;
}

.learning-tag {
    color: var(--ungu);
    background: var(--ungu-pucat);
}

.learning-meeting {
    color: var(--ungu);
    background: var(--ungu-muda);
}

.learning-course-card h3 {
    color: var(--ungu);
    margin: 8px 0 0;
}

.learning-course-card p {
    margin: 0;
    color: var(--teks-redup);
}

.learning-primary-button {
    display: block;
    text-align: center;
    background: var(--ungu);
    color: white;
    text-decoration: none;
    border-radius: 9px;
    padding: 11px 16px;
    font-weight: 600;
    margin-top: 10px;
}

.learning-primary-button:hover {
    background: var(--ungu-sedang);
    color: white;
}

.learning-subsection {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.learning-material-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 16px;
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
}

.learning-material-icon {
    width: 76px;
    min-width: 76px;
    height: 66px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: var(--ungu-muda);
    color: var(--ungu);
    font-size: 25px;
    font-weight: bold;
}

.learning-material-info {
    flex: 1;
    min-width: 0;
}

.learning-material-info h4 {
    color: var(--ungu);
    margin: 0 0 6px;
}

.learning-material-info p {
    margin: 4px 0;
    color: var(--teks-redup);
}

.learning-text-link {
    color: var(--ungu);
    font-weight: 700;
    text-decoration: underline;
    white-space: nowrap;
}

.learning-task-card {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(230px, 0.65fr);
    gap: 22px;
    padding: 20px;
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
}

.learning-task-info h3 {
    color: var(--ungu);
    margin-top: 0;
}

.learning-task-info p {
    color: var(--teks-redup);
}

.learning-status {
    display: inline-flex;
    width: fit-content;
    border-radius: 20px;
    padding: 7px 12px;
    font-size: 12px;
    font-weight: 700;
}

.learning-status-pending {
    background: var(--ungu);
    color: white;
}

.learning-status-done {
    background: var(--ungu-muda);
    color: var(--ungu);
}

.learning-submit-form {
    display: flex;
    flex-direction: column;
    gap: 9px;
}

.learning-submit-form label {
    font-weight: 600;
}

.learning-submit-form input,
.learning-submit-form textarea {
    width: 100%;
}

.learning-secondary-button {
    border: 0;
    border-radius: 9px;
    padding: 11px 16px;
    background: var(--ungu-muda);
    color: var(--ungu);
    font-weight: 700;
    cursor: pointer;
}

.learning-secondary-button:hover {
    background: var(--ungu-sedang);
    color: white;
}

.learning-quiz-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding: 20px;
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
}

.learning-quiz-card h3 {
    color: var(--ungu);
}

.learning-progress-overview {
    display: grid;
    grid-template-columns: minmax(180px, 0.7fr) minmax(0, 1.3fr);
    gap: 28px;
    align-items: center;
    padding: 24px;
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
}

.learning-progress-donut {
    width: 170px;
    height: 170px;
    border-radius: 50%;
    background: conic-gradient(
        var(--ungu) calc(var(--progress) * 1%),
        var(--ungu-muda) 0
    );
    display: flex;
    align-items: center;
    justify-content: center;
    margin: auto;
}

.learning-progress-center {
    width: 128px;
    height: 128px;
    border-radius: 50%;
    background: var(--putih);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.learning-progress-center strong {
    font-size: 30px;
    color: var(--ungu);
}

.learning-progress-center span {
    font-size: 12px;
    color: var(--teks-redup);
}

.learning-progress-summary h3,
.learning-course-progress h3 {
    color: var(--ungu);
}

.learning-summary-item,
.learning-progress-label {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 0;
    border-bottom: 1px solid var(--ungu-pucat);
}

.learning-summary-item strong,
.learning-progress-label strong {
    color: var(--ungu);
}

.learning-course-progress {
    background: var(--putih);
    border: 1px solid var(--ungu-muda);
    border-radius: var(--radius);
    padding: 22px;
}

.learning-progress-row {
    margin: 18px 0;
}

.learning-progress-row progress {
    display: block;
    width: 100%;
    height: 12px;
    margin-top: 9px;
    accent-color: var(--ungu);
}

.learning-progress-note {
    color: var(--teks-redup);
    font-size: 13px;
}

@media (max-width: 760px) {
    .learning-course-grid,
    .learning-task-card,
    .learning-progress-overview {
        grid-template-columns: 1fr;
    }

    .learning-material-card {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .learning-anchor {
        gap: 10px;
    }
}
</style>

<div class="learning-page">

    <!-- HEADER -->
    <header class="learning-heading">
        <h1>Learning Center</h1>
        <p>Materi, tugas, kuis, dan progres belajar</p>

        <nav class="learning-anchor">
            <span>Lompat ke:</span>
            <a href="#materi">Materi</a>
            <a href="#tugas">Tugas</a>
            <a href="#kuis">Kuis</a>
            <a href="#progres">Progres belajar</a>
        </nav>
    </header>

    <!-- MATERI -->
    <section id="materi" class="learning-section">
        <h2>Materi</h2>

        <h3>Mata Kuliah Aktif</h3>

        <?php if (empty($kelas_list)): ?>
            <div class="card">
                <p>Belum ada mata kuliah yang terdaftar.</p>
            </div>
        <?php else: ?>

            <div class="learning-course-grid">
                <?php foreach ($kelas_list as $kelas): ?>
                    <article class="learning-course-card">
                        <div class="learning-course-top">
                            <span class="learning-tag">
                                <?= e($kelas['kode_mata_kuliah']) ?>
                            </span>
                            <span class="learning-meeting">
                                Pertemuan belum tersedia
                            </span>
                        </div>

                        <h3><?= e($kelas['nama_mata_kuliah']) ?></h3>

                        <p>Kelas <?= e($kelas['nama_kelas']) ?></p>

                        <p>
                            Pengajar:
                            <?= e($kelas['nama_dosen'] ?? 'Belum tersedia') ?>
                        </p>

                        <a href="#materi-terbaru" class="learning-primary-button">
                            Lanjut belajar
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>

        <?php endif; ?>

        <div id="materi-terbaru" class="learning-subsection">
            <h3>Materi terbaru</h3>

            <?php if (empty($materi_list)): ?>
                <div class="card">
                    <p>Belum ada materi pembelajaran.</p>
                </div>
            <?php else: ?>

                <?php foreach ($materi_list as $index => $materi): ?>
                    <article class="learning-material-card">
                        <div class="learning-material-icon">
                            <?= $index === 0 ? '▶' : '▤' ?>
                        </div>

                        <div class="learning-material-info">
                            <h4><?= e($materi['judul']) ?></h4>
                            <p>
                                <?= e($materi['nama_mata_kuliah']) ?>
                                · <?= e($materi['kode_mata_kuliah']) ?>
                            </p>

                            <?php if (!empty($materi['deskripsi'])): ?>
                                <p><?= nl2br(e($materi['deskripsi'])) ?></p>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($materi['file_path'])): ?>
                            <a
                                class="learning-text-link"
                                href="<?= e(url('uploads/' . $materi['file_path'])) ?>"
                                target="_blank"
                                rel="noopener"
                            >
                                Unduh
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>

            <?php endif; ?>
        </div>
    </section>

    <!-- TUGAS -->
    <section id="tugas" class="learning-section">
        <h2>Tugas</h2>

        <?php if (empty($tugas_list)): ?>
            <div class="card">
                <p>Belum ada tugas dari dosen.</p>
            </div>
        <?php else: ?>

            <?php foreach ($tugas_list as $tugas): ?>
                <?php
                $sudah = !empty($tugas['pengumpulan_id']);
                $deadline = !empty($tugas['deadline'])
                    ? strtotime($tugas['deadline'])
                    : false;
                $waktu = !empty($tugas['dikumpulkan_pada'])
                    ? strtotime($tugas['dikumpulkan_pada'])
                    : false;
                $terlambat = $deadline && $waktu && $waktu > $deadline;
                ?>

                <article class="learning-task-card">
                    <div class="learning-task-info">
                        <h3><?= e($tugas['judul']) ?></h3>
                        <p><?= e($tugas['nama_mata_kuliah']) ?></p>

                        <?php if (!empty($tugas['deskripsi'])): ?>
                            <p><?= nl2br(e($tugas['deskripsi'])) ?></p>
                        <?php endif; ?>

                        <p>
                            <strong>Batas:</strong>
                            <?= $deadline
                                ? e(date('d-m-Y H:i', $deadline))
                                : 'Tidak ditentukan' ?>
                        </p>

                        <?php if (!empty($tugas['file_path'])): ?>
                            <p>
                                <a
                                    href="<?= e(url('uploads/' . $tugas['file_path'])) ?>"
                                    target="_blank"
                                    rel="noopener"
                                >
                                    Unduh lampiran tugas
                                </a>
                            </p>
                        <?php endif; ?>

                        <?php if ($sudah): ?>
                            <span class="learning-status learning-status-done">
                                Sudah dikumpulkan<?= $terlambat ? ' - Terlambat' : '' ?>
                            </span>

                            <p>
                                Waktu pengumpulan:
                                <?= e($tugas['dikumpulkan_pada']) ?>
                            </p>

                            <?php if (!empty($tugas['file_pengumpulan'])): ?>
                                <p>
                                    <a
                                        href="<?= e(url('uploads/' . $tugas['file_pengumpulan'])) ?>"
                                        target="_blank"
                                        rel="noopener"
                                    >
                                        Lihat berkas yang dikumpulkan
                                    </a>
                                </p>
                            <?php endif; ?>

                        <?php else: ?>
                            <span class="learning-status learning-status-pending">
                                Belum dikumpulkan
                            </span>
                        <?php endif; ?>
                    </div>

                    <form
                        method="POST"
                        enctype="multipart/form-data"
                        class="learning-submit-form"
                    >
                        <?= csrf_field() ?>

                        <input
                            type="hidden"
                            name="tugas_id"
                            value="<?= (int) $tugas['id'] ?>"
                        >

                        <label for="file_<?= (int) $tugas['id'] ?>">
                            Berkas tugas
                        </label>

                        <input
                            type="file"
                            name="file_pengumpulan"
                            id="file_<?= (int) $tugas['id'] ?>"
                            accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.zip,.txt"
                            required
                        >

                        <label for="catatan_<?= (int) $tugas['id'] ?>">
                            Catatan (opsional)
                        </label>

                        <textarea
                            name="catatan"
                            id="catatan_<?= (int) $tugas['id'] ?>"
                            rows="2"
                        ></textarea>

                        <button
                            type="submit"
                            name="kumpulkan_tugas"
                            value="1"
                            class="learning-secondary-button"
                        >
                            <?= $sudah ? 'Kumpulkan ulang' : 'Kumpulkan tugas' ?>
                        </button>
                    </form>
                </article>
            <?php endforeach; ?>

        <?php endif; ?>
    </section>

    <!-- KUIS -->
    <section id="kuis" class="learning-section">
        <h2>Kuis</h2>

        <div class="learning-quiz-card">
            <div>
                <h3>Kuis belum tersedia</h3>
                <p>
                    Fitur kuis menunggu tabel kuis dan jawaban kuis
                    ditambahkan ke database.
                </p>
            </div>

            <span class="learning-status learning-status-pending">
                Dalam pengembangan
            </span>
        </div>
    </section>

    <!-- PROGRES BELAJAR -->
    <section id="progres" class="learning-section">
        <h2>Progres belajar</h2>

        <div class="learning-progress-overview">
            <div
                class="learning-progress-donut"
                style="--progress: <?= $progres ?>;"
            >
                <div class="learning-progress-center">
                    <strong><?= $progres ?>%</strong>
                    <span>Progres tugas</span>
                </div>
            </div>

            <div class="learning-progress-summary">
                <h3>Ringkasan pembelajaran</h3>

                <div class="learning-summary-item">
                    <span>Total tugas</span>
                    <strong><?= $total_tugas ?></strong>
                </div>

                <div class="learning-summary-item">
                    <span>Sudah dikumpulkan</span>
                    <strong><?= $total_terkumpul ?></strong>
                </div>

                <div class="learning-summary-item">
                    <span>Belum dikumpulkan</span>
                    <strong><?= $total_tugas - $total_terkumpul ?></strong>
                </div>
            </div>
        </div>

        <div class="learning-course-progress">
            <h3>Progres per mata kuliah</h3>

            <?php foreach ($kelas_list as $kelas): ?>
                <?php
                $nilai_progres = (int) $kelas['jumlah_tugas'] > 0
                    ? (int) round(
                        (int) $kelas['tugas_terkumpul'] /
                        (int) $kelas['jumlah_tugas'] * 100
                    )
                    : 0;
                ?>

                <div class="learning-progress-row">
                    <div class="learning-progress-label">
                        <span><?= e($kelas['nama_mata_kuliah']) ?></span>
                        <strong><?= $nilai_progres ?>%</strong>
                    </div>

                    <progress value="<?= $nilai_progres ?>" max="100">
                        <?= $nilai_progres ?>%
                    </progress>
                </div>
            <?php endforeach; ?>

            <?php if (empty($kelas_list)): ?>
                <p>Belum ada data mata kuliah.</p>
            <?php endif; ?>
        </div>

        <p class="learning-progress-note">
            Progres dihitung dari tugas yang sudah dikumpulkan.
            Progres membaca materi dan kuis belum dihitung karena
            tabel pendukungnya belum tersedia.
        </p>
    </section>

</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
