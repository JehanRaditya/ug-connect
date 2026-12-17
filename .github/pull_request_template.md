## Apa yang berubah
<!-- Ringkas dalam 1-3 kalimat. Sebutkan halaman/route yang dibuat atau diubah. -->

## Cara mencoba
<!-- Langkah singkat agar penguji bisa mengulang. Akun contoh ada di README. -->

## Daftar periksa pemilik modul
- [ ] Sudah `merge dev` ke branch saya dan tidak ada konflik
- [ ] Halaman memakai `require_login()` / `require_role(...)`
- [ ] Query memakai prepared statement, output memakai `e()`
- [ ] Form POST memakai `csrf_field()` dan `csrf_check()`
- [ ] Jika perlu tabel/kolom baru: sudah dikabari nomor 2 dan `schema.sql` sudah diperbarui

## Daftar periksa penguji (penguji berantai)
- [ ] Proyek jalan di laptop saya tanpa error
- [ ] Alur utama berhasil dicoba dengan akun yang sesuai peran
- [ ] Halaman ditolak untuk peran yang salah dan untuk pengunjung belum login
- [ ] Input kosong/aneh ditolak dengan pesan yang jelas
- [ ] `bash tests/smoke_test.sh` lulus
