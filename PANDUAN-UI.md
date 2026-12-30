# Panduan UI UG Connect

## Kerangka halaman
```php
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('mahasiswa');
$page_title = 'Campus Event';
require __DIR__ . '/../includes/header.php';
?>
<h2>Campus Event</h2>
<div class="card">...</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
```
`header.php` sudah membuka `<main>`, jadi jangan menulis `<html>`, `<body>`, atau `<main>` lagi.

## Aturan
1. Lihat contoh di `komponen.html`, lalu salin class-nya.
2. Jangan mengubah `style.css`, `header.php`, `footer.php` langsung. Minta ke orang 1.
3. Hindari `style="..."` di HTML.
4. Nama file halaman harus sama dengan daftar `$menus` di `header.php`, supaya menunya aktif.