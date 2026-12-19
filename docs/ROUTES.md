# Daftar halaman dan route (USULAN untuk disepakati di Fase 0)

Aturan: halaman milik satu peran ditaruh di folder peran (`admin/`, `dosen/`,
`mahasiswa/`). Halaman yang dipakai banyak peran ditaruh di folder fitur
(`event/`, `komunitas/`, `marketplace/`). Menu navigasi (`includes/menu.php`)
membaca daftar ini dan **menyembunyikan halaman yang file-nya belum ada**, jadi
cukup buat file dengan nama persis seperti di bawah.

Kolom Akses: `login` = semua peran yang sudah masuk, atau nama peran untuk `require_role(...)`.

| Nomor | Halaman | File | Akses |
|---|---|---|---|
| 1 | Login | `login.php` | publik |
| 1 | Register | `register.php` | publik |
| 1 | Profile | `profile.php` | login |
| 2 | Admin Dashboard | `admin/dashboard.php` | admin |
| 2 | Kelola Pengguna | `admin/users.php`, `admin/user_form.php` | admin |
| 2 | Pengaturan | `admin/settings.php` | admin |
| 3 | Dashboard Mahasiswa | `mahasiswa/dashboard.php` | mahasiswa |
| 3 | Akademik (jadwal, kalender, nilai, KRS) | `mahasiswa/akademik.php` | mahasiswa |
| 3 | Smart Planner | `mahasiswa/planner.php` | mahasiswa |
| 3 | Admin Akademik | `admin/akademik.php` | admin |
| 3 | Admin Pengumuman | `admin/pengumuman.php` | admin |
| 3 | Presensi (opsional) | `dosen/presensi.php` | dosen |
| 4 | Dashboard Dosen | `dosen/dashboard.php` | dosen |
| 4 | Kelas Saya | `dosen/kelas.php` | dosen |
| 4 | Materi | `dosen/materi.php` | dosen |
| 4 | Tugas | `dosen/tugas.php` | dosen |
| 4 | Penilaian | `dosen/penilaian.php` | dosen |
| 4 | Learning Center | `mahasiswa/learning.php` | mahasiswa |
| 5 | Campus Event (daftar) | `event/index.php` | login |
| 5 | Detail Event + daftar | `event/detail.php?id=` | login |
| 5 | Admin Event | `admin/event.php` | admin |
| 6 | Student Community | `komunitas/index.php` | login |
| 6 | Detail diskusi | `komunitas/post.php?id=` | login |
| 6 | Grup belajar | `komunitas/grup.php` | login |
| 6 | Admin Moderasi | `admin/moderasi.php` | admin |
| 6 | Pengumuman Kelas | `dosen/pengumuman.php` | dosen |
| 7 | Marketplace (daftar, cari, filter) | `marketplace/index.php` | login |
| 7 | Detail Produk | `marketplace/produk.php?id=` | login |
| 7 | Jual barang | `marketplace/jual.php` | login |
| 7 | Checkout | `marketplace/checkout.php` | login |
| 7 | Pembayaran simulasi | `marketplace/pembayaran.php?pesanan=` | login |
| 7 | Riwayat pesanan | `marketplace/pesanan.php` | login |
| 7 | Admin Laporan Transaksi | `admin/transaksi.php` | admin |

## Titik temu antar modul (kontrak)
| Dari | Ke | Isinya |
|---|---|---|
| 4 Penilaian | 3 Akademik | nilai masuk ke tabel `nilai` lewat `krs_id` |
| 5 Event berbayar | 7 Pembayaran | arahkan ke `marketplace/pembayaran.php`, bukan buat halaman sendiri |
| 5 dan 7 | 1 Profile | sediakan riwayat pendaftaran dan pembelian (query siap pakai) |
| 7 Checkout | 2 Pengaturan | `get_setting('biaya_layanan_persen')` |
| semua | 2 | akses DB dan login hanya lewat fungsi di `includes/` (lihat README) |
