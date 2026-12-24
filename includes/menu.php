<?php
// Helper tampilan UI: ikon SVG dan daftar menu per peran.
// Ikon dari Feather Icons 4.29.2 (lisensi MIT), disalin inline.
function icon(string $name): string
{
    $isi = [
        'grid' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'message-square' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'play-circle' => '<circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'star' => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'users' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'shopping-bag' => '<path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/>',
        'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'check-square' => '<polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'bar-chart' => '<line x1="12" y1="20" x2="12" y2="10"/><line x1="18" y1="20" x2="18" y2="4"/><line x1="6" y1="20" x2="6" y2="16"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/>',
    ][$name] ?? '';

    return '<svg class="icon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $isi . '</svg>';
}

/** Inisial dari dua kata pertama nama, mis. "Nur Maulida" menjadi "NM". */
function inisial(string $nama): string
{
    $kata = preg_split('/\s+/', trim($nama), -1, PREG_SPLIT_NO_EMPTY);
    $huruf = array_map(fn($k) => mb_substr($k, 0, 1), array_slice($kata, 0, 2));
    return mb_strtoupper(implode('', $huruf));
}

/** Mengembalikan daftar menu per peran: [label, target_path, ikon]
 * Target berupa folder (akhiran /) otomatis mengecek main.php di dalamnya; target berakhiran .php
 * langsung dicek filenya. Alamat harus sama persis dengan file milik tiap modul (lihat docs/ROUTES.md).
 * Dipegang nomor 2; pemilik modul yang mengubah nama halaman wajib memberi tahu nomor 2.
 */
function menu_items(string $role): array
{
    return match ($role) {
        'admin' => [
            ['Dashboard',         'admin/dashboard.php',  'grid'],
            ['Kelola Pengguna',   'admin/users.php',      'users'],
            ['Kelola Akademik',   'admin/akademik/',   'message-square'],
            ['Kelola Pengumuman', 'admin/pengumuman/', 'bell'],
            ['Kelola Event',      'admin/event.php',      'calendar'],
            ['Moderasi',          'admin/moderasi/',   'shield'],
            ['Laporan Transaksi', 'admin/laporan/',    'bar-chart'],
            ['Pengaturan',        'admin/settings.php',   'settings'],
        ],
        'dosen' => [
            ['Dashboard',        'dosen/dashboard.php', 'grid'],
            ['Kelas Saya',       'dosen/kelas.php',     'users'],
            ['Materi dan Tugas', 'dosen/materi.php',    'message-square'],
            ['Penilaian',        'dosen/penilaian.php', 'check-square'],
            ['Presensi',         'dosen/presensi/',  'calendar'],
            ['Profile',          'profile.php',      'user'],
        ],
        default => [
            ['Dashboard',         'mahasiswa/dashboard.php',   'grid'],
            ['Akademik',          'mahasiswa/akademik/',    'message-square'],
            ['Learning Center',   'mahasiswa/learning.php',    'play-circle'],
            ['Smart Planner',     'mahasiswa/planner/',     'calendar'],
            ['Campus Event',      'event/index.php',       'star'],
            ['Student Community', 'mahasiswa/community/',   'users'],
            ['Marketplace',       'mahasiswa/marketplace/', 'shopping-bag'],
            ['Profile',           'profile.php',            'user'],
        ],
    };
}
