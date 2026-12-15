<?php
// Konfigurasi proyek. Sesuaikan dengan XAMPP di laptop masing-masing.
// Folder proyek diletakkan di C:\xampp\htdocs\ug_connect

define('DB_HOST', 'localhost');
define('DB_NAME', 'ug_connect');
define('DB_USER', 'root');
define('DB_PASS', '');          // XAMPP default: kosong

// Alamat dasar situs (tanpa garis miring di akhir)
define('BASE_URL', '/ug_connect');

// Folder unggahan (dipakai nomor 4, 5, 7)
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
