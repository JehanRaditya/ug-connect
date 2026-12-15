<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('dosen');      // hanya peran dosen yang boleh masuk

$page_title = 'Dashboard Dosen';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
  <h2>Dashboard Dosen</h2>
  <p>Halaman sementara. Isi sebenarnya dikerjakan oleh Nomor 4 (Pembelajaran).</p>
  <p>Halo, <?= e(current_user()['nama']) ?>!</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
