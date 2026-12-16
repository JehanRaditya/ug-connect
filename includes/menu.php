<?php
require_once __DIR__ . '/helpers.php';

/**
 * Daftar menu navigasi per peran: [label, path]. Path mengikuti docs/ROUTES.md.
 * Menu yang file-nya BELUM ada otomatis disembunyikan, jadi tiap pemilik modul
 * tidak perlu mengedit file ini: cukup buat halamannya sesuai ROUTES.md dan
 * menunya muncul sendiri. Nomor 1 (UI/UX) memakai fungsi ini untuk sidebar.
 */
function menu_items(string $role): array
{
    $umum = [
        ['Campus Event',  'event/index.php'],
        ['Komunitas',     'komunitas/index.php'],
        ['Marketplace',   'marketplace/index.php'],
        ['Profil',        'profile.php'],
    ];

    $per_peran = [
        'admin' => [
            ['Dashboard',        'admin/dashboard.php'],
            ['Kelola Pengguna',  'admin/users.php'],
            ['Akademik',         'admin/akademik.php'],
            ['Pengumuman',       'admin/pengumuman.php'],
            ['Event',            'admin/event.php'],
            ['Moderasi',         'admin/moderasi.php'],
            ['Transaksi',        'admin/transaksi.php'],
            ['Pengaturan',       'admin/settings.php'],
        ],
        'dosen' => array_merge([
            ['Dashboard',        'dosen/dashboard.php'],
            ['Kelas Saya',       'dosen/kelas.php'],
            ['Materi',           'dosen/materi.php'],
            ['Tugas',            'dosen/tugas.php'],
            ['Penilaian',        'dosen/penilaian.php'],
            ['Pengumuman Kelas', 'dosen/pengumuman.php'],
            ['Presensi',         'dosen/presensi.php'],
        ], $umum),
        'mahasiswa' => array_merge([
            ['Dashboard',        'mahasiswa/dashboard.php'],
            ['Akademik',         'mahasiswa/akademik.php'],
            ['Smart Planner',    'mahasiswa/planner.php'],
            ['Learning Center',  'mahasiswa/learning.php'],
        ], $umum),
    ];

    $root = dirname(__DIR__) . '/';
    return array_values(array_filter(
        $per_peran[$role] ?? [],
        fn(array $m) => file_exists($root . $m[1])
    ));
}
