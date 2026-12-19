
<?php
require_once __DIR__ . '/../../includes/auth.php';
$me = require_role('mahasiswa');

$kategori_list = [
    'Umum',
    'Basis Data',
    'IMK',
    'Riset Operasi',
    'Sistem Operasi'
];

// Proses ketika form dikirim
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $judul    = post('judul');
    $isi      = post('isi');
    $kategori = post('kategori');

    // Validasi input
    if (
        $judul === '' ||
        $isi === '' ||
        mb_strlen($judul) > 150 ||
        !in_array($kategori, $kategori_list, true)
    ) {
        old_set([
            'judul' => $judul,
            'isi' => $isi
        ]);

        flash_set(
            'error',
            'Judul (maksimal 150 karakter), isi, dan kategori wajib diisi.'
        );

        redirect('mahasiswa/community/diskusi_buat.php');
    }

    // Simpan diskusi ke database
    execute(
        'INSERT INTO post (user_id, judul, isi, kategori)
         VALUES (?, ?, ?, ?)',
        [$me['id'], $judul, $isi, $kategori]
    );

    old_clear();

    flash_set('success', 'Diskusi berhasil dibuat.');

    redirect('mahasiswa/community/community.php');
}

$page_title = 'Buat Diskusi';
require __DIR__ . '/../../includes/header.php';
?>

<div class="card">

    <h2>Buat diskusi</h2>

    <form method="post">

        <?= csrf_field() ?>

        <label>Judul
            <input
                type="text"
                name="judul"
                maxlength="150"
                value="<?= e(old('judul')) ?>"
                required
            >
        </label>

        <label>Kategori
            <select name="kategori" required>
                <?php foreach ($kategori_list as $k): ?>
                    <option
                        value="<?= e($k) ?>"
                        <?= old('kategori') === $k ? 'selected' : '' ?>
                    >
                        <?= e($k) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <label>Isi
            <textarea
                name="isi"
                rows="6"
                style="width:100%"
                required
            ><?= e(old('isi')) ?></textarea>
        </label>

        <button type="submit">Kirim</button>

        <a href="<?= e(url('mahasiswa/community/community.php')) ?>">
            Batal
        </a>

    </form>

</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
