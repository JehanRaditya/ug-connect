<?php
// Konfigurasi proyek.
// Pengaturan yang berbeda di tiap laptop (password MySQL, nama folder) JANGAN
// diubah di file ini. Salin config.local.example.php menjadi config.local.php
// (tidak ikut Git), lalu ubah di sana. Dengan begitu config.php tidak pernah
// bentrok saat merge.

if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

defined('DB_HOST') || define('DB_HOST', 'localhost');
defined('DB_NAME') || define('DB_NAME', 'ug_connect');
defined('DB_USER') || define('DB_USER', 'root');
defined('DB_PASS') || define('DB_PASS', '');          // XAMPP default: kosong

// Alamat dasar situs (tanpa garis miring di akhir). Otomatis dihitung dari
// posisi folder proyek terhadap htdocs, jadi nama folder boleh ug-connect
// maupun ug_connect. Kalau salah, isi BASE_URL di config.local.php.
if (!defined('BASE_URL')) {
    $root = isset($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    $proj = realpath(__DIR__ . '/..');
    $base = '/ug_connect';
    if ($root && $proj && str_starts_with($proj, $root)) {
        $base = rtrim(str_replace('\\', '/', substr($proj, strlen($root))), '/');
    }
    define('BASE_URL', $base);
}

// Folder unggahan (dipakai nomor 4, 5, 7 lewat includes/upload.php)
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
