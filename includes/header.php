<?php
// Layout bersama (dipegang orang 1).
// Sebelum include, set: $page_title = 'Judul Halaman';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/menu.php';
$me = current_user();
$flash = flash_get();

$sekarang = str_replace('user_form.php', 'users.php', $_SERVER['SCRIPT_NAME']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($page_title ?? 'UG Connect') ?> - <?= e(get_setting('nama_situs', 'UG Connect')) ?></title>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap">
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">

  <?php if (!empty($page_css)): ?>
      <link rel="stylesheet" href="<?= e(url($page_css)) ?>">
  <?php endif; ?>
</head>
<body>
<?php if ($me): ?>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><?= e(get_setting('nama_situs', 'UG Connect')) ?></div>
    <?php if ($me['role'] !== 'mahasiswa'): ?>
      <span class="badge">Portal <?= e(ucfirst($me['role'])) ?></span>
    <?php endif; ?>
    <nav class="menu">
      <?php foreach (menu_items($me['role']) as [$label, $target, $ikon]):
          $is_file_target = str_ends_with($target, '.php');
          $folder_path    = rtrim($target, '/') . '/';
          $entry_file     = $is_file_target ? $target : $folder_path . 'main.php';

          $ada      = is_file(__DIR__ . '/../' . $entry_file);
          $href_url = url($entry_file);

          $aktif = false;
          if ($ada) {
              if ($is_file_target) {
                  $aktif = ($sekarang === $href_url);
              } else {
                  $aktif = str_starts_with($_SERVER['SCRIPT_NAME'], url($folder_path));
              }
          }

          $kelas = !$ada ? 'belum' : ($aktif ? 'aktif' : '');
      ?>
        <a class="<?= e($kelas) ?>" <?= $ada ? 'href="' . e($href_url) . '"' : 'title="Belum tersedia"' ?>><?= icon($ikon) ?><span><?= e($label) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <form method="post" action="<?= e(url('logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="btn">Keluar</button>
    </form>
  </aside>
  <div class="isi">
    <div class="topbar">
      <span><?= e($me['nama']) ?></span>
      <span class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($me['nama'], 0, 1))) ?></span>
    </div>
    <main class="konten">
<?php else: ?>
<main class="tamu">
<?php endif; ?>
<?php if ($flash): ?>
  <div class="<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>