<?php
require_once __DIR__ . '/db.php';

// ---------- Session ----------
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,       // cookie tidak bisa dibaca JavaScript
        'samesite' => 'Lax',
    ]);
    session_start();
}

// ---------- Output aman (anti XSS) ----------
/** Selalu bungkus teks dari database/pengguna dengan e() sebelum di-echo. */
function e(?string $text): string
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

// ---------- Navigasi ----------
function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

// ---------- Pesan sekali tampil (flash) ----------
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];   // type: success | error
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ---------- CSRF (mencegah form dikirim dari situs lain) ----------
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Letakkan di dalam setiap <form method="post">. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Panggil di awal setiap proses POST. */
function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        http_response_code(403);
        exit('Sesi form tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

// ---------- Input & validasi ----------
/** Ambil teks dari $_POST dan buang spasi di tepi. */
function post(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

/** Simpan isian form agar tidak hilang saat ada error. */
function old(string $key): string
{
    return e($_SESSION['old'][$key] ?? '');
}

function old_set(array $data): void
{
    unset($data['password'], $data['password2'], $data['csrf']);
    $_SESSION['old'] = $data;
}

function old_clear(): void
{
    unset($_SESSION['old']);
}

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Kata sandi: minimal 8 karakter, ada huruf dan angka. */
function valid_password(string $pw): bool
{
    return strlen($pw) >= 8 && preg_match('/[A-Za-z]/', $pw) && preg_match('/\d/', $pw);
}

// ---------- Pengaturan situs (tabel pengaturan) ----------
/** Dipakai modul lain, mis. nomor 7: get_setting('biaya_layanan_persen', '0') */
function get_setting(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (query_all('SELECT kunci, nilai FROM pengaturan') as $row) {
            $cache[$row['kunci']] = $row['nilai'];
        }
    }
    return $cache[$key] ?? $default;
}
