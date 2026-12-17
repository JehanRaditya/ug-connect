<?php
// Daftar semua grup belajar
require_once __DIR__ . '/../../includes/auth.php';
$me = require_role('mahasiswa');

$sc_grup = query_all(
    'SELECT g.id, g.nama, g.deskripsi,
            (SELECT COUNT(*) FROM anggota_grup a WHERE a.grup_id = g.id) AS jumlah,
            (SELECT COUNT(*) FROM anggota_grup a WHERE a.grup_id = g.id AND a.user_id = ?) AS sudah
     FROM grup g
     ORDER BY g.nama',
    [$me['id']]
);

$page_title = 'Semua Grup Belajar';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('mahasiswa/community/community.css')) ?>">
<div class="sc">
  <p><a href="<?= e(url('mahasiswa/community/community.php')) ?>">&larr; Kembali</a></p>
  <section class="sc-box" id="grup">
    <h3>Semua grup belajar (<?= count($sc_grup) ?>)</h3>
    <div class="sc-groups">
    <?php foreach ($sc_grup as $g): ?>
      <div class="sc-item">
        <strong><a href="<?= e(url('mahasiswa/community/grup_lihat.php?id=' . (int) $g['id'])) ?>"><?= e($g['nama']) ?></a></strong>
        <span><?= (int) $g['jumlah'] ?> anggota<?= $g['sudah'] ? ' · Sudah bergabung' : '' ?></span>
        <p><?= e((string) $g['deskripsi']) ?></p>
        <form method="post" action="<?= e(url('mahasiswa/community/community.php')) ?>" <?php if ($g['sudah']): ?>onsubmit="return confirm('Keluar dari grup ini?')"<?php endif; ?>>
          <?= csrf_field() ?>
          <input type="hidden" name="grup_id" value="<?= (int) $g['id'] ?>">
          <button type="submit" name="aksi" class="sc-btn <?= $g['sudah'] ? 'sc-joined' : '' ?>" value="<?= $g['sudah'] ? 'keluar' : 'gabung' ?>"><?= $g['sudah'] ? 'Terdaftar' : 'Gabung kelompok' ?></button>
        </form>
      </div>
    <?php endforeach; ?>
    </div>
    <?php if (!$sc_grup): ?><p>Belum ada grup.</p><?php endif; ?>
  </section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>