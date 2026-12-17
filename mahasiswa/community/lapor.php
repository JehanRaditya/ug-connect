<?php
require_once __DIR__ . '/../../includes/auth.php';
$me = require_role('mahasiswa');

$jenis = $_GET['jenis'] ?? '';
$id    = (int) ($_GET['id'] ?? 0);

// Pastikan yang dilaporkan benar-benar ada
$target = null;
if ($jenis === 'post') {
    $target = query_one('SELECT id AS post_id, judul AS cuplikan FROM post WHERE id = ?', [$id]);
} elseif ($jenis === 'balasan') {
    $target = query_one('SELECT post_id, isi AS cuplikan FROM balasan WHERE id = ?', [$id]);
}
if ($target === null) {
    flash_set('error', 'Konten tidak ditemukan.');
    redirect('mahasiswa/community/community.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $alasan = post('alasan');

    if ($alasan === '' || mb_strlen($alasan) > 255) {
        flash_set('error', 'Alasan wajib diisi, maksimal 255 karakter.');
        redirect('mahasiswa/community/lapor.php?jenis=' . $jenis . '&id=' . $id);
    }

    $sudah = query_one(
        "SELECT id FROM laporan WHERE pelapor_id = ? AND jenis = ? AND target_id = ? AND status = 'baru'",
        [$me['id'], $jenis, $id]
    );
    if ($sudah === null) {
        execute(
            'INSERT INTO laporan (pelapor_id, jenis, target_id, alasan) VALUES (?, ?, ?, ?)',
            [$me['id'], $jenis, $id, $alasan]
        );
    }
    flash_set('success', 'Laporan sudah dikirim ke admin.');
    redirect('mahasiswa/community/diskusi.php?id=' . (int) $target['post_id']);
}

$page_title = 'Laporkan';
require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h2>Laporkan <?= $jenis === 'post' ? 'diskusi' : 'balasan' ?></h2>
  <p>"<?= e(mb_strimwidth($target['cuplikan'], 0, 100, '...')) ?>"</p>
  <form method="post">
    <?= csrf_field() ?>
    <label>Alasan
      <input name="alasan" maxlength="255" required>
    </label>
    <button type="submit">Kirim laporan</button>
    <a href="<?= e(url('mahasiswa/community/diskusi.php?id=' . (int) $target['post_id'])) ?>">Batal</a>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>