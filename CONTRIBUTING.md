# Aturan kerja tim UG Connect (USULAN, disepakati di Fase 0)

## Branch
- `main`: hanya versi yang sudah stabil dan siap demo.
- `dev`: tempat semua modul digabung tiap hari integrasi (Jumat).
- `fitur/<modul>`: satu branch per orang, mis. `fitur/marketplace`, `fitur/event`.

Tidak ada yang commit langsung ke `main` atau `dev`. Semua lewat Pull Request.

## Alur harian
```
git checkout dev && git pull
git checkout fitur/<modul> && git merge dev     # ambil perubahan terbaru dulu
... kerjakan, commit kecil-kecil ...
git push origin fitur/<modul>
```
Lalu buka Pull Request `fitur/<modul>` ke `dev` di GitHub.

## Pull Request dan uji silang
Setiap PR wajib disetujui **penguji berantai** sebelum digabung ke `dev`:

| Modul (pemilik) | Penguji |
|---|---|
| 1 UI/UX | 7 |
| 2 Backend inti | 1 |
| 3 Akademik | 2 |
| 4 Pembelajaran | 3 |
| 5 Event | 4 |
| 6 Komunitas | 5 |
| 7 Marketplace | 6 |

Penguji menjalankan proyek di laptopnya sendiri, mencoba daftar periksa di
template PR, lalu klik Approve. Yang menekan tombol Merge adalah pemegang repo (nomor 2).

## Format pesan commit
`jenis: ringkasan singkat`, dengan jenis: `feat`, `fix`, `docs`, `refactor`, `style`, `chore`.
Contoh: `feat: halaman detail event dan pendaftaran`.

## Penamaan
- File dan folder PHP: huruf kecil, `snake_case` (`detail_produk.php`, bukan `DetailProduk.php`).
- Tabel dan kolom: bahasa Indonesia, huruf kecil, `snake_case` (sesuai `schema.sql`).
- Halaman baru ikuti `docs/ROUTES.md`.

## Mengubah database
1. Jangan ubah `schema.sql` sendiri-sendiri. Kabari nomor 2 (atau buka Issue) berisi tabel/kolom yang dibutuhkan.
2. Nomor 2 mengubah `schema.sql` dan `seed.sql`, lalu mengumumkan di grup.
3. Semua orang meng-import ulang `schema.sql` lalu `seed.sql` (data lokal akan terhapus, ini disengaja).

## Keamanan wajib (dicek penguji)
- Semua query lewat `query_all/query_one/execute` dengan `?` (prepared statement). Dilarang menyambung variabel ke string SQL.
- Semua teks dari pengguna/database yang ditampilkan dibungkus `e()`.
- Setiap `<form method="post">` memakai `csrf_field()` dan prosesnya memanggil `csrf_check()`.
- Halaman diawali `require_login()` atau `require_role(...)`.
- Unggah berkas hanya lewat `save_upload()` (`includes/upload.php`).
- Jangan commit `config/config.local.php` atau isi `uploads/`.
