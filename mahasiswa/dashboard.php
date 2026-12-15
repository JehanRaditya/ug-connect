<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('mahasiswa');      // hanya peran mahasiswa yang boleh masuk

$page_title = 'Dashboard Mahasiswa';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h2>Dashboard Mahasiswa</h2>
  <p>Halaman sementara. Isi sebenarnya dikerjakan oleh Nomor 3 (Akademik).</p>
  <p>Halo, <?= e(current_user()['nama']) ?>!</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
