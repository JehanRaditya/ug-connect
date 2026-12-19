# ERD UG Connect (mengikuti `database/schema.sql`)

Hanya kolom kunci yang digambar. Kolom lengkap ada di `schema.sql`.
Diagram ini tampil otomatis di GitHub.

```mermaid
erDiagram
  users ||--o{ kelas : "mengajar (dosen_id)"
  mata_kuliah ||--o{ kelas : memiliki
  kelas ||--o{ jadwal : memiliki
  users ||--o{ krs : "mengambil (mahasiswa_id)"
  kelas ||--o{ krs : diambil
  krs ||--o| nilai : memiliki
  users ||--o{ pengumuman : "menulis (penulis_id)"
  kelas |o--o{ pengumuman : "kelas_id NULL = umum"
  users ||--o{ planner_tugas : memiliki

  kelas ||--o{ materi : memiliki
  kelas ||--o{ tugas : memiliki
  tugas ||--o{ pengumpulan : menerima
  users ||--o{ pengumpulan : "mengumpulkan (mahasiswa_id)"

  users ||--o{ event : "menyelenggarakan (penyelenggara_id)"
  event ||--o{ pendaftaran_event : memiliki
  users ||--o{ pendaftaran_event : mendaftar

  users ||--o{ grup : "membuat (pembuat_id)"
  grup ||--o{ anggota_grup : memiliki
  users ||--o{ anggota_grup : bergabung
  users ||--o{ post : menulis
  grup |o--o{ post : "grup_id NULL = forum umum"
  post ||--o{ balasan : memiliki
  users ||--o{ balasan : menulis
  users ||--o{ laporan : "melapor (pelapor_id)"

  users ||--o{ produk : "menjual (penjual_id)"
  users ||--o{ pesanan : "membeli (pembeli_id)"
  pesanan ||--o{ item_pesanan : memiliki
  produk ||--o{ item_pesanan : dipesan

  users {
    int id PK
    string email UK
    string nim_nip UK
    enum role "mahasiswa|dosen|admin"
    enum status "aktif|nonaktif"
  }
  pengaturan {
    string kunci PK
    string nilai
  }
  laporan {
    int id PK
    enum jenis "post|balasan"
    int target_id "id di tabel sesuai jenis, tanpa FK"
    enum status
  }
  event {
    int id PK
    string organisasi
    string nama_pic
    string kontak_pic
    text catatan_admin
    enum status "menunggu|perlu_revisi|disetujui|ditolak"
  }
  pendaftaran_event {
    int id PK
    enum status_bayar "gratis|menunggu|lunas"
    enum kehadiran "belum|hadir|tidak_hadir"
  }
  pesanan {
    int id PK
    int subtotal
    int biaya_layanan
    int total
    enum status
  }
```

## Catatan keputusan skema
- Hapus pengguna = **nonaktifkan** (`users.status`), bukan `DELETE`, supaya data
  turunan (nilai, pesanan, post) tidak rusak. Karena itu FK ke `users` tidak memakai CASCADE.
- `laporan.target_id` menunjuk ke `post` atau `balasan` menurut kolom `jenis`.
  MySQL tidak bisa membuat FK untuk pola ini, jadi nomor 6 yang menjaga konsistensinya.
- Alur status event: `menunggu` > `disetujui` / `ditolak` / `perlu_revisi`. Jika `perlu_revisi`,
  penyelenggara memperbaiki lalu status kembali ke `menunggu`. Alasan admin disimpan di `catatan_admin`.
- Kuota event TIDAK dikurangi saat orang mendaftar. Kursi terisi = `COUNT(*)` dari `pendaftaran_event`,
  sisa kuota = `event.kuota` dikurangi kursi terisi (mockup: "60 dari 100 kursi terisi").
- Tab Aktif/Selesai di Kelola Event dihitung dari status `disetujui` + tanggal event, bukan kolom sendiri.
- Uang disimpan sebagai `INT` rupiah (tanpa desimal).
- Tabel `kuis`, progres belajar, dan presensi **belum ada** (modul "kalau sempat").
  Pemilik modulnya minta ke nomor 2 saat mulai mengerjakan.
