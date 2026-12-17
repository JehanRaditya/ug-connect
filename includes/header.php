<?php
// Layout bersama (dipegang orang 1).
// Sebelum include, set: $page_title = 'Judul Halaman';
require_once __DIR__ . '/auth.php';
$me = current_user();
$flash = flash_get();

// Menu per peran: 'file' => 'Label'. Menu aktif otomatis begitu file-nya dibuat.
// Nama file masih usulan; sepakati dulu dengan kelompok.
$menus = [
    'mahasiswa' => [
        'mahasiswa/dashboard.php' => 'Dashboard',
        'mahasiswa/akademik.php'  => 'Akademik',
        'mahasiswa/learning.php'  => 'Learning Center',
        'mahasiswa/planner.php'   => 'Smart Planner',
        'mahasiswa/event.php'     => 'Campus Event',
        'mahasiswa/community.php' => 'Student Community',
        'mahasiswa/marketplace.php' => 'Marketplace',
        'profile.php'             => 'Profile',
    ],
    'dosen' => [
        'dosen/dashboard.php'  => 'Dashboard',
        'dosen/kelas.php'      => 'Kelas Saya',
        'dosen/materi.php'     => 'Materi dan Tugas',
        'dosen/penilaian.php'  => 'Penilaian',
        'dosen/presensi.php'   => 'Presensi',
        'dosen/pengumuman.php' => 'Pengumuman',
        'profile.php'          => 'Profile',
    ],
    'admin' => [
        'admin/dashboard.php'  => 'Dashboard',
        'admin/users.php'      => 'Kelola Pengguna',
        'admin/akademik.php'   => 'Kelola Akademik',
        'admin/pengumuman.php' => 'Kelola Pengumuman',
        'admin/event.php'      => 'Kelola Event',
        'admin/moderasi.php'   => 'Moderasi',
        'admin/laporan.php'    => 'Laporan Transaksi',
        'admin/settings.php'   => 'Pengaturan',
    ],
];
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
      <?php foreach ($menus[$me['role']] ?? [] as $file => $label):
          $ada = is_file(__DIR__ . '/../' . $file);
          $kelas = !$ada ? 'belum' : ($sekarang === url($file) ? 'aktif' : '');
      ?>
        <a class="<?= $kelas ?>" <?= $ada ? 'href="' . e(url($file)) . '"' : 'title="Belum tersedia"' ?>><?= e($label) ?></a>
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