<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('dosen');

// Hanya kelas milik dosen yang sedang login
$daftar_kelas = query_all(
    'SELECT k.id, k.nama_kelas, m.nama AS matkul
     FROM kelas k
     JOIN mata_kuliah m ON m.id = k.mata_kuliah_id
     WHERE k.dosen_id = ?
     ORDER BY m.nama, k.nama_kelas',
    [$me['id']]
);
$kelas_saya = array_map('intval', array_column($daftar_kelas, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $judul = post('judul');
    $isi   = post('isi');
    // Buang id kelas yang bukan milik dosen ini
    $pilihan = array_intersect($kelas_saya, array_map('intval', (array) ($_POST['kelas'] ?? [])));

    if ($judul === '' || mb_strlen($judul) > 150 || $isi === '' || !$pilihan) {
        old_set(['judul' => $judul, 'isi' => $isi]);
        flash_set('error', 'Judul (maksimal 150 karakter), isi, dan minimal satu kelas wajib diisi.');
    } else {
        foreach ($pilihan as $kelas_id) {
            execute(
                'INSERT INTO pengumuman (penulis_id, kelas_id, judul, isi) VALUES (?, ?, ?, ?)',
                [$me['id'], $kelas_id, $judul, $isi]
            );
        }
        old_clear();
        flash_set('success', 'Pengumuman terkirim.');
    }
    redirect('dosen/pengumuman.php');
}

$riwayat = query_all(
    'SELECT p.judul, p.isi, p.created_at, k.nama_kelas, m.nama AS matkul
     FROM pengumuman p
     JOIN kelas k ON k.id = p.kelas_id
     JOIN mata_kuliah m ON m.id = k.mata_kuliah_id
     WHERE p.penulis_id = ?
     ORDER BY p.created_at DESC, p.id DESC',
    [$me['id']]
);

$page_title = 'Pengumuman Kelas';
require __DIR__ . '/../includes/header.php';
?>
<h2>Pengumuman Kelas</h2>

<div class="card">
  <h3>Buat pengumuman</h3>
  <form method="post">
    <?= csrf_field() ?>
    <label>Judul
      <input name="judul" maxlength="150" value="<?= old('judul') ?>" required>
    </label>
    <label>Isi pengumuman
      <textarea name="isi" rows="5" style="width:100%" required><?= old('isi') ?></textarea>
    </label>
    <p>Kirim ke kelas:</p>
    <?php foreach ($daftar_kelas as $k): ?>
      <div>
        <input type="checkbox" name="kelas[]" value="<?= (int) $k['id'] ?>" id="kelas<?= (int) $k['id'] ?>" style="width:auto">
        <label for="kelas<?= (int) $k['id'] ?>" style="display:inline"><?= e($k['matkul'] . ' - Kelas ' . $k['nama_kelas']) ?></label>
      </div>
    <?php endforeach; ?>
    <button type="submit">Kirim pengumuman</button>
  </form>
</div>

<div class="card">
  <h3>Riwayat pengumuman</h3>
  <?php foreach ($riwayat as $r): ?>
    <p>
      <strong><?= e($r['judul']) ?></strong><br>
      <small><?= e($r['matkul'] . ' - Kelas ' . $r['nama_kelas']) ?> · <?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></small><br>
      <?= nl2br(e($r['isi'])) ?>
    </p>
  <?php endforeach; ?>
  <?php if (!$riwayat): ?><p>Belum ada pengumuman.</p><?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>