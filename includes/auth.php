<?php
require_once __DIR__ . '/helpers.php';

/** Halaman dashboard untuk tiap peran. */
function dashboard_path(string $role): string
{
    return match ($role) {
        'admin'     => 'admin/dashboard.php',
        'dosen'     => 'dosen/dashboard.php',
        default     => 'mahasiswa/dashboard.php',
    };
}

/** Simpan pengguna ke session setelah login berhasil. */
function login_user(array $user): void
{
    session_regenerate_id(true);    // cegah session fixation
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'nama'  => $user['nama'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];
}

function logout_user(): void
{
    // Kosongkan isi session tetapi pertahankan session-nya (ID diganti).
    // Jangan pakai session_destroy() + session_start() di request yang sama:
    // browser tidak menerima cookie baru sehingga flash_set() sesudahnya hilang.
    $_SESSION = [];
    session_regenerate_id(true);
}

/** Data pengguna yang sedang login, atau null. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/**
 * Wajib login. Taruh di baris pertama halaman yang butuh login:
 *   require_login();
 * Akun yang dinonaktifkan admin langsung dikeluarkan.
 */
function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash_set('error', 'Silakan login terlebih dahulu.');
        redirect('login.php');
    }
    $row = query_one('SELECT status, role FROM users WHERE id = ?', [$user['id']]);
    if ($row === null || $row['status'] !== 'aktif') {
        logout_user();
        flash_set('error', 'Akun Anda tidak aktif. Hubungi admin.');
        redirect('login.php');
    }
    $_SESSION['user']['role'] = $row['role'];   // ikuti perubahan peran terbaru
    return $_SESSION['user'];
}

/**
 * Wajib login DAN punya peran tertentu.
 * Contoh: require_role('admin');  atau  require_role('dosen', 'admin');
 */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        exit('403 - Anda tidak punya akses ke halaman ini.');
    }
    return $user;
}
