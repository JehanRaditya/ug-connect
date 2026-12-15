<?php
// Layout SEMENTARA. Nomor 1 (UI/UX) akan mengganti file ini dengan layout asli.
// Sebelum include, set: $page_title = 'Judul Halaman';
require_once __DIR__ . '/auth.php';
$me = current_user();
$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'UG Connect') ?> - <?= e(get_setting('nama_situs', 'UG Connect')) ?></title>
  <style>
    body { font-family: Arial, sans-serif; margin: 0; background: #f4f6f9; color: #222; }
    nav { background: #1f3a68; color: #fff; padding: 12px 24px; display: flex; gap: 16px; align-items: center; }
    nav a { color: #fff; text-decoration: none; }
    nav .spacer { flex: 1; }
    main { max-width: 900px; margin: 24px auto; padding: 0 16px; }
    .card { background: #fff; padding: 20px; border-radius: 8px; margin-bottom: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.1); }
    label { display: block; margin-top: 12px; font-weight: bold; }
    input, select { width: 100%; padding: 8px; margin-top: 4px; box-sizing: border-box; }
    button, .btn { background: #1f3a68; color: #fff; border: 0; padding: 8px 16px; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; margin-top: 12px; width: auto; }
    .btn-danger { background: #b3261e; }
    table { width: 100%; border-collapse: collapse; }
    th, td { text-align: left; padding: 8px; border-bottom: 1px solid #ddd; }
    .success { background: #d9f2de; padding: 10px; border-radius: 4px; margin-bottom: 12px; }
    .error { background: #fbdcda; padding: 10px; border-radius: 4px; margin-bottom: 12px; }
    .stats { display: flex; gap: 16px; flex-wrap: wrap; }
    .stats .card { flex: 1; min-width: 150px; text-align: center; }
    .stats strong { font-size: 28px; display: block; }
  </style>
</head>
<body>
<nav>
  <strong>UG Connect</strong>
  <?php if ($me): ?>
    <a href="<?= e(url(dashboard_path($me['role']))) ?>">Dashboard</a>
    <?php if ($me['role'] === 'admin'): ?>
      <a href="<?= e(url('admin/users.php')) ?>">Kelola Pengguna</a>
      <a href="<?= e(url('admin/settings.php')) ?>">Pengaturan</a>
    <?php endif; ?>
    <span class="spacer"></span>
    <span><?= e($me['nama']) ?> (<?= e($me['role']) ?>)</span>
    <form method="post" action="<?= e(url('logout.php')) ?>" style="margin:0">
      <?= csrf_field() ?>
      <button type="submit" style="margin:0">Keluar</button>
    </form>
  <?php else: ?>
    <span class="spacer"></span>
    <a href="<?= e(url('login.php')) ?>">Masuk</a>
    <a href="<?= e(url('register.php')) ?>">Daftar</a>
  <?php endif; ?>
</nav>
<main>
<?php if ($flash): ?>
  <div class="<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>
