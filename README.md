# UG Connect - Starter Backend Inti (Nomor 2)

Stack: PHP 8.1+ dan MySQL (XAMPP). Draf, silakan disesuaikan kelompok.

## Cara menjalankan
1. Pasang XAMPP, nyalakan **Apache** dan **MySQL**.
2. Taruh folder ini di `C:\xampp\htdocs\ug_connect`.
3. Buka http://localhost/phpmyadmin > tab Import > pilih `database/schema.sql` > Go.
4. Import lagi `database/seed.sql`.
5. Jika password MySQL Anda bukan kosong: salin `config/config.local.example.php` menjadi `config/config.local.php` lalu ubah di sana (file itu tidak ikut Git).
6. Buka http://localhost/ug_connect (atau nama folder Anda di htdocs)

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
| `save_upload('foto', 'produk', 'image')` | Unggah berkas aman (tipe, ukuran, nama acak). Lihat komentar di `includes/upload.php` |
| `delete_upload($path)` | Hapus berkas hasil `save_upload` |
| `menu_items($role)` | Daftar menu per peran untuk sidebar (nomor 1) |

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

## Dokumen tim
- `docs/ERD.md`: diagram database
- `docs/ROUTES.md`: daftar halaman dan nama file tiap modul
- `CONTRIBUTING.md`: branch, Pull Request, uji silang, aturan keamanan

## Uji cepat
Setelah import database dan Apache menyala: `bash tests/smoke_test.sh`
(di Windows pakai Git Bash; jika nama folder berbeda: `BASE=http://localhost/nama_folder bash tests/smoke_test.sh`).
