<?php
// Admin Akademik (nomor 3): kelola mata kuliah, kelas, jadwal, KRS, kalender akademik, dan nilai.
// Satu pintu masuk (main.php) lalu memuat file tab_*.php sesuai ?tab=.
// Catatan: header.php memakai variabel $sekarang, $kelas, $label, $aktif, $ada, $target.
// Di folder ini hindari nama-nama itu untuk variabel yang dipakai sebelum dan sesudah header.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/akademik_helpers.php';

$admin = require_role('admin');
define('UG_AK_ADMIN', true);

const AK_ADMIN_TAB = [
    'matkul'   => 'Mata kuliah',
    'kelas'    => 'Kelas',
    'jadwal'   => 'Jadwal',
    'krs'      => 'KRS',
    'kalender' => 'Kalender akademik',
    'nilai'    => 'Nilai',
];
$tab = $_GET['tab'] ?? 'matkul';
if (!isset(AK_ADMIN_TAB[$tab])) {
    $tab = 'matkul';
}

/** Alamat halaman ini (opsional dengan tab dan parameter tambahan). */
function ak_alamat(string $tab, array $param = []): string
{
    return 'admin/akademik/main.php?' . http_build_query(['tab' => $tab] + $param);
}

/** Tab navigasi admin. */
function ak_admin_nav(string $tab_aktif): void
{
    echo '<div class="ak-judul"><div><h2>Kelola Akademik</h2><p>Data mata kuliah, kelas, jadwal, KRS, kalender, dan nilai</p></div></div>';
    echo '<link rel="stylesheet" href="' . e(url('assets/akademik.css')) . '">';
    echo '<nav class="ak-tabs" aria-label="Bagian kelola akademik">';
    foreach (AK_ADMIN_TAB as $kunci => $nama) {
        echo '<a class="' . ($tab_aktif === $kunci ? 'aktif' : '') . '" href="' . e(url(ak_alamat($kunci))) . '">' . e($nama) . '</a>';
    }
    echo '</nav>';
}

/** Nilai isian form: pakai isian terakhir (setelah galat) atau data yang sedang diedit. Sudah di-escape. */
function ak_f(string $kolom, array $edit = [], string $bawaan = ''): string
{
    if (isset($_SESSION['old'][$kolom])) {
        return e((string) $_SESSION['old'][$kolom]);
    }
    return e((string) ($edit[$kolom] ?? $bawaan));
}

/** Nilai mentah isian form (belum di-escape) untuk keperluan perbandingan. */
function ak_mentah(string $kolom, array $edit = [], string $bawaan = ''): string
{
    return (string) ($_SESSION['old'][$kolom] ?? $edit[$kolom] ?? $bawaan);
}

/** True bila galat basis data karena nilai unik ganda (kode sudah dipakai). */
function ak_galat_ganda(PDOException $x): bool
{
    return (int) ($x->errorInfo[1] ?? 0) === 1062;
}

/** Gagal: simpan isian, tampilkan pesan, kembali ke halaman form. */
function ak_gagal(string $pesan, string $tab, array $param = []): never
{
    old_set($_POST);
    flash_set('error', $pesan);
    redirect(ak_alamat($tab, $param));
}

/** Berhasil: bersihkan isian lama, tampilkan pesan, kembali ke daftar. */
function ak_berhasil(string $pesan, string $tab, array $param = []): never
{
    old_clear();
    flash_set('success', $pesan);
    redirect(ak_alamat($tab, $param));
}

require __DIR__ . '/tab_' . $tab . '.php';
