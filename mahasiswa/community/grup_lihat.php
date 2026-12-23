<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('mahasiswa');

$sc_info = query_one(
    'SELECT g.*, u.nama AS pembuat FROM grup g JOIN users u ON u.id = g.pembuat_id WHERE g.id = ?',
    [(int) ($_GET['id'] ?? 0)]
);
if ($sc_info === null) {
    flash_set('error', 'Grup tidak ditemukan.');
    redirect('mahasiswa/community/main.php');
}
$sc_anggota = query_all(
    'SELECT u.nama FROM anggota_grup a JOIN users u ON u.id = a.user_id WHERE a.grup_id = ? ORDER BY u.nama',
    [$sc_info['id']]
);

$page_title = 'Grup Belajar';
require __DIR__ . '/../../includes/header.php';
?>
<p><a href="<?= e(url('mahasiswa/community/main.php')) ?>">&larr; Kembali</a></p>
<div class="card">
  <h2><?= e($sc_info['nama']) ?></h2>
  <small>Dibuat oleh <?= e($sc_info['pembuat']) ?></small>
  <p><?= nl2br(e($sc_info['deskripsi'] ?: 'Belum ada deskripsi.')) ?></p>
  <a href="<?= e(url('mahasiswa/community/lapor.php?jenis=grup&id=' . (int) $sc_info['id'])) ?>">Laporkan grup</a>
</div>
<div class="card">
  <h3><?= count($sc_anggota) ?> anggota</h3>
  <ul>
    <?php foreach ($sc_anggota as $a): ?><li><?= e($a['nama']) ?></li><?php endforeach; ?>
  </ul>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>