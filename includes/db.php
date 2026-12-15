<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Mengembalikan satu koneksi PDO yang dipakai ulang.
 * Pakai: $pdo = db();
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,   // prepared statement asli
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Koneksi database gagal. Cek config/config.php dan pastikan MySQL di XAMPP menyala.');
        }
    }
    return $pdo;
}

/** Ambil banyak baris. Contoh: query_all('SELECT * FROM users WHERE role = ?', ['dosen']) */
function query_all(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Ambil satu baris (atau null). */
function query_one(string $sql, array $params = []): ?array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row === false ? null : $row;
}

/** INSERT/UPDATE/DELETE. Mengembalikan jumlah baris yang terpengaruh. */
function execute(string $sql, array $params = []): int
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

/** ID dari INSERT terakhir. */
function last_id(): int
{
    return (int) db()->lastInsertId();
}
