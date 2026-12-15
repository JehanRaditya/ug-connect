# UG Connect - Starter Backend Inti (Nomor 2)

Stack: PHP 8.1+ dan MySQL (XAMPP). Draf, silakan disesuaikan kelompok.

## Cara menjalankan
1. Pasang XAMPP, nyalakan **Apache** dan **MySQL**.
2. Taruh folder ini di `C:\xampp\htdocs\ug_connect`.
3. Buka http://localhost/phpmyadmin > tab Import > pilih `database/schema.sql` > Go.
4. Import lagi `database/seed.sql`.
5. Cek `config/config.php` (user `root`, password kosong untuk XAMPP bawaan).
6. Buka http://localhost/ug_connect

## Akun contoh (password: password123)
- admin@ugconnect.test (admin)
- dosen@ugconnect.test (dosen)
- siti@ugconnect.test dan andi@ugconnect.test (mahasiswa)

## Fungsi yang boleh dipakai semua modul
| Fungsi | Kegunaan |
|---|---|
| `query_all($sql, $params)` / `query_one(...)` / `execute(...)` | Akses database (selalu prepared statement) |
| `require_login()` / `require_role('dosen')` | Taruh di baris pertama halaman |
| `current_user()` | Data pengguna login: id, nama, email, role |
| `e($teks)` | Escape teks sebelum di-echo (anti XSS) |
| `csrf_field()` dan `csrf_check()` | Wajib di setiap form POST |
| `flash_set('success', 'Pesan')` | Pesan sekali tampil |
| `get_setting('biaya_layanan_persen')` | Baca Pengaturan (nomor 7 memakai ini) |

## Kerangka halaman baru
```php
<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('mahasiswa');
$page_title = 'Judul';
require __DIR__ . '/../includes/header.php';
?>
... isi halaman ...
<?php require __DIR__ . '/../includes/footer.php'; ?>
```
