<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$count = fn(string $sql, array $p = []) => (int) (query_one($sql, $p)['n'] ?? 0);

$total      = $count('SELECT COUNT(*) AS n FROM users');
$mahasiswa  = $count("SELECT COUNT(*) AS n FROM users WHERE role = 'mahasiswa'");
$dosen      = $count("SELECT COUNT(*) AS n FROM users WHERE role = 'dosen'");
$nonaktif   = $count("SELECT COUNT(*) AS n FROM users WHERE status = 'nonaktif'");
$terbaru    = query_all('SELECT nama, email, role, created_at FROM users ORDER BY created_at DESC, id DESC LIMIT 5');

$page_title = 'Admin Dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h2>Admin Dashboard</h2>
<div class="stats">
  <div class="card"><strong><?= $total ?></strong>Total pengguna</div>
  <div class="card"><strong><?= $mahasiswa ?></strong>Mahasiswa</div>
  <div class="card"><strong><?= $dosen ?></strong>Dosen</div>
  <div class="card"><strong><?= $nonaktif ?></strong>Nonaktif</div>
</div>
<div class="card">
  <h3>Pengguna terbaru</h3>
  <table>
    <tr><th>Nama</th><th>Email</th><th>Peran</th><th>Terdaftar</th></tr>
    <?php foreach ($terbaru as $u): ?>
      <tr>
        <td><?= e($u['nama']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['role']) ?></td>
        <td><?= e($u['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
  <a class="btn" href="<?= e(url('admin/users.php')) ?>">Kelola pengguna</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
