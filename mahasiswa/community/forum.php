<?php
// Semua diskusi forum
require_once __DIR__ . '/../../includes/auth.php';
require_role('mahasiswa');

$sc_daftar = query_all(
    'SELECT p.id, p.judul, p.kategori, p.created_at, u.nama,
            (SELECT COUNT(*) FROM balasan b WHERE b.post_id = p.id) AS jumlah_balasan
     FROM post p
     JOIN users u ON u.id = p.user_id
     ORDER BY p.created_at DESC, p.id DESC'
);

$page_title = 'Semua Forum';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('mahasiswa/community/community.css')) ?>">
<div class="sc">
  <p><a href="<?= e(url('mahasiswa/community/community.php')) ?>">&larr; Kembali</a></p>
  <section class="sc-box">
    <h3>Semua forum (<?= count($sc_daftar) ?>)</h3>
    <?php foreach ($sc_daftar as $d): ?>
      <div class="sc-item">
        <div class="sc-who"><?= e($d['nama']) ?> · <?= e(date('d/m/Y H:i', strtotime($d['created_at']))) ?></div>
        <div class="sc-title"><?= e($d['judul']) ?></div>
        <div class="sc-foot">
          <span class="sc-badge"><?= e($d['kategori']) ?></span>
          <span><?= (int) $d['jumlah_balasan'] ?> balasan</span>
          <a href="<?= e(url('mahasiswa/community/diskusi.php?id=' . (int) $d['id'])) ?>">Balas</a>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$sc_daftar): ?><p>Belum ada diskusi.</p><?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>