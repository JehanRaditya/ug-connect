<?php
require_once __DIR__ . '/../../includes/auth.php';
$me = require_role('mahasiswa');

$id = (int) ($_GET['id'] ?? 0);
$diskusi = query_one(
    'SELECT p.*, u.nama FROM post p JOIN users u ON u.id = p.user_id WHERE p.id = ?',
    [$id]
);
if ($diskusi === null) {
    flash_set('error', 'Diskusi tidak ditemukan.');
    redirect('mahasiswa/community/community.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $isi = post('isi');

    if ($isi === '') {
        flash_set('error', 'Balasan tidak boleh kosong.');
    } else {
        execute('INSERT INTO balasan (post_id, user_id, isi) VALUES (?, ?, ?)', [$id, $me['id'], $isi]);
        flash_set('success', 'Balasan terkirim.');
    }
    redirect('mahasiswa/community/diskusi.php?id=' . $id);
}

$balasan = query_all(
    'SELECT b.id, b.isi, b.created_at, u.nama
     FROM balasan b
     JOIN users u ON u.id = b.user_id
     WHERE b.post_id = ?
     ORDER BY b.created_at, b.id',
    [$id]
);

$page_title = $diskusi['judul'];
require __DIR__ . '/../../includes/header.php';
?>
<p><a href="<?= e(url('mahasiswa/community/community.php')) ?>">&larr; Kembali ke forum</a></p>

<div class="card">
  <small><?= e($diskusi['nama']) ?> · <?= e(date('d/m/Y H:i', strtotime($diskusi['created_at']))) ?> · <?= e($diskusi['kategori']) ?></small>
  <h2><?= e($diskusi['judul']) ?></h2>
  <p><?= nl2br(e($diskusi['isi'])) ?></p>
  <a href="<?= e(url('mahasiswa/community/lapor.php?jenis=post&id=' . $id)) ?>">Laporkan</a>
</div>

<h3><?= count($balasan) ?> balasan</h3>
<?php foreach ($balasan as $b): ?>
  <div class="card">
    <small><?= e($b['nama']) ?> · <?= e(date('d/m/Y H:i', strtotime($b['created_at']))) ?></small>
    <p><?= nl2br(e($b['isi'])) ?></p>
    <a href="<?= e(url('mahasiswa/community/lapor.php?jenis=balasan&id=' . (int) $b['id'])) ?>">Laporkan</a>
  </div>
<?php endforeach; ?>

<div class="card">
  <form method="post">
    <?= csrf_field() ?>
    <label>Tulis balasan
      <textarea name="isi" rows="4" style="width:100%" required></textarea>
    </label>
    <button type="submit">Balas</button>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>