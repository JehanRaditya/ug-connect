# Modul Akademik (nomor 3)

Pemilik: nomor 3. Penguji berantai: nomor 2 (lihat `CONTRIBUTING.md`).

## Halaman
| Halaman | File | Akses |
|---|---|---|
| Dashboard Mahasiswa | `mahasiswa/dashboard.php` | mahasiswa |
| Akademik (tab jadwal, kalender, nilai, KRS) | `mahasiswa/akademik/main.php?tab=` | mahasiswa |
| Smart Planner (menu inovasi) | `mahasiswa/planner/main.php` | mahasiswa |
| Kelola Akademik (tab matkul, kelas, jadwal, krs, kalender, nilai) | `admin/akademik/main.php?tab=` | admin |
| Kelola Pengumuman | `admin/pengumuman/main.php` | admin |
| Presensi (opsional) | `dosen/presensi/main.php` | dosen |
| Tab Kehadiran | `mahasiswa/akademik/main.php?tab=kehadiran` | mahasiswa (tab muncul bila tabel presensi ada) |

File pendukung: `includes/akademik_helpers.php` (fungsi `ak_*`), `assets/akademik.css` (class `ak-*`),
`admin/akademik/tab_*.php` (isi tiap tab admin, tidak dibuka langsung),
`database/seed_akademik.sql` (data demo), `tests/smoke_akademik.sh`.

Tidak ada perubahan `schema.sql`. Semua tabel yang dipakai sudah ada.
`style.css`, `header.php`, `footer.php`, dan `menu.php` tidak diubah.

## Menjalankan
```
mysql -u root < database/schema.sql
mysql -u root < database/seed.sql
mysql -u root < database/seed_akademik.sql      # data demo modul ini
bash tests/smoke_akademik.sh                    # uji asap (BASE=... bila nama folder lain)
```
Akun demo (password `password123`): `nur@ugconnect.test` (4 kelas sesuai mockup, nilai dua semester,
tugas berdekatan untuk demo Smart Planner), `siti@ugconnect.test` (riwayat nilai, planner),
`admin@ugconnect.test`. Deadline di seed relatif terhadap hari ini.

## Titik temu dengan modul lain (hanya membaca, kecuali dicatat)
| Dari | Dipakai untuk |
|---|---|
| nomor 4 `tugas`, `pengumpulan` | Tugas Aktif, Progres Belajar, dan daftar prioritas Smart Planner (tugas yang belum dikumpulkan) |
| nomor 4 Penilaian -> `nilai` | Tab Nilai, IPS, IPK. Konversi angka ke huruf di `ak_huruf_dari_angka()` sama persis dengan Penilaian |
| nomor 5 `event` | Kartu "Upcoming event" di Dashboard (event `disetujui` terdekat), tombol menuju `event/detail.php?id=` |
| nomor 6 `pengumuman.kelas_id` | Pengumuman kelas dari dosen ikut tampil di Dashboard mahasiswa kelas itu |
| admin (modul ini) menulis `krs` | Nomor 4 membaca `krs` untuk daftar mahasiswa kelas |

## Aturan yang diputuskan di grup
- KRS hanya ditampilkan ke mahasiswa; admin yang mendaftarkan.
- Data akademik dummy, tidak terhubung ke sistem Gunadarma.
- Tidak ada Register; akun dibuat admin.

## Cara kerja Smart Planner
- Daftar tugas = tugas pribadi (`planner_tugas`) + tugas dosen yang belum dikumpulkan (`tugas`).
- Skor urgensi 0-100: 100 bila sisa waktu <= 1 hari, turun 25 poin per hari, 0 pada >= 5 hari.
  Tinggi >= 75, sedang >= 35, selebihnya rendah. Mode "deadline dan bobot": 70% urgensi + 30% `tugas.bobot`.
- Bentrok deadline: dua tugas atau lebih (belum selesai, belum lewat) dengan jarak deadline <= 48 jam.
- "Atur ulang jadwal": usulan hari pengerjaan, tugas diurut dari deadline terdekat, selesai sehari
  sebelum batas, satu tugas per hari bila memungkinkan.
- Pengingat: tugas dengan deadline dalam N hari ditampilkan sebagai banner (di Dashboard dan Planner).
  Disimpan di `planner_preferensi.ingatkan_sebelum` (0 = mati). Belum mengirim email.

## Catatan untuk tim
1. `includes/header.php` memakai variabel `$sekarang`, `$kelas`, `$label`, `$aktif`, `$ada`, `$target`.
   Variabel dengan nama itu yang dibuat sebelum `require header.php` akan tertimpa. Modul ini memakai `$kini`.
2. Label "Fakultas saya" di filter pengumuman Dashboard berarti pengumuman umum (`kelas_id` NULL),
   karena tabel belum punya kolom fakultas. "Kelas saya" = pengumuman untuk kelas yang diambil mahasiswa.
3. Presensi dosen (opsional) sudah dibuat sebagai commit terpisah, tapi butuh 2 tabel baru: jalankan
   `database/migration_presensi.sql` (perlu persetujuan nomor 2). Tanpa migration, halaman dosen hanya menampilkan
   pesan dan tab Kehadiran mahasiswa tidak muncul, jadi aman bila ditolak.
4. `mahasiswa/learning.php` (cabang pembelajaran) masih memakai `k.nama_kelas`, kolom yang tidak ada di
   schema (kolom yang ada `kode_kelas`). Perlu disesuaikan nomor 4 sebelum merge.

## Presensi (opsional)
- Tabel baru: `presensi` (satu baris = satu pertemuan kelas, ke-1 sampai ke-16) dan `presensi_detail`
  (status hadir / izin / sakit / alpa per mahasiswa). Dibuat oleh `database/migration_presensi.sql`.
- Dosen hanya bisa membuka kelas yang dia ampu (`kelas.dosen_id`); admin dan mahasiswa mendapat 403.
- Persen kehadiran = hadir / jumlah pertemuan yang sudah dibuat; izin dan sakit tidak dihitung hadir.
  Di bawah 75% (`PR_BATAS_HADIR`) mahasiswa mendapat peringatan di tab Kehadiran.
- Hanya pertemuan terakhir yang boleh dihapus (agar nomor pertemuan tidak bolong). Satu tanggal hanya satu pertemuan per kelas.
- Data demo: `database/seed_presensi.sql` (nur: IMK 80%, Sistem Keamanan TI 80%, Konsep Data Mining 60%, Pemrograman Berbasis WEB 100%).
- Uji: `bash tests/smoke_presensi.sh`.
- Untuk nomor 2: bila tabel dimasukkan ke `schema.sql`, tambahkan `presensi_detail, presensi` ke daftar DROP TABLE
  di bagian paling depan. `docs/ROUTES.md` menulis `dosen/presensi.php`; yang berlaku folder `dosen/presensi/main.php`
  mengikuti `includes/menu.php`.
