<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('admin');

// Aktifkan / nonaktifkan akun (POST agar tidak bisa dipicu lewat link biasa)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int) ($_POST['id'] ?? 0);
    if ($id === $me['id']) {
        flash_set('error', 'Anda tidak bisa menonaktifkan akun sendiri.');
    } else {
        execute("UPDATE users SET status = IF(status = 'aktif', 'nonaktif', 'aktif') WHERE id = ?", [$id]);
        flash_set('success', 'Status pengguna diperbarui.');
    }
    redirect('admin/users.php');
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $like  = '%' . $q . '%';
    $users = query_all('SELECT * FROM users WHERE nama LIKE ? OR email LIKE ? OR nim_nip LIKE ? ORDER BY id', [$like, $like, $like]);
} else {
    $users = query_all('SELECT * FROM users ORDER BY id');
}

$page_title = 'Kelola Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<h2>Kelola Pengguna</h2>
<div class="card">
  <form method="get" style="display:flex;gap:8px">
    <input name="q" placeholder="Cari nama, email, atau NIM/NIP" value="<?= e($q) ?>">
    <button type="submit" style="margin:0">Cari</button>
  </form>
  <a class="btn" href="<?= e(url('admin/user_form.php')) ?>">+ Tambah pengguna</a>
</div>
<div class="card" style="overflow-x:auto">
  <table>
    <tr><th>Nama</th><th>Email</th><th>Peran</th><th>NIM/NIP</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= e($u['nama']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td><?= e($u['role']) ?></td>
        <td><?= e($u['nim_nip']) ?></td>
        <td><?= e($u['status']) ?></td>
        <td>
          <a href="<?= e(url('admin/user_form.php?id=' . (int) $u['id'])) ?>">Ubah</a>
          <?php if ((int) $u['id'] !== $me['id']): ?>
            <form method="post" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $u['id'] ?>">
              <button type="submit" class="<?= $u['status'] === 'aktif' ? 'btn-danger' : '' ?>" style="margin:0;padding:4px 10px">
                <?= $u['status'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?>
              </button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$users): ?><tr><td colspan="6">Tidak ada data.</td></tr><?php endif; ?>
  </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
