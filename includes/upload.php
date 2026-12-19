<?php
require_once __DIR__ . '/helpers.php';

/**
 * Unggah berkas yang aman. Dipakai nomor 4 (materi/tugas), 5 (event), 7 (foto produk).
 *
 *   require_once __DIR__ . '/../includes/upload.php';
 *   $r = save_upload('foto', 'produk', 'image');     // 'foto' = name di <input type="file">
 *   if ($r['ok'])        { $path = $r['path']; }      // simpan $path ke database
 *   elseif (!$r['kosong']) { flash_set('error', $r['error']); }   // ada berkas tapi ditolak
 *
 * Form HARUS memakai enctype="multipart/form-data".
 * Tampilkan berkas dengan: url('uploads/' . $path)
 *
 * $subdir : nama folder di dalam uploads/ (huruf kecil dan _), mis. 'produk', 'materi'.
 * $kind   : 'image' (jpg, png, webp) atau 'document' (pdf, office, zip, txt).
 * Batas ukuran dibaca dari Pengaturan (maks_unggah_mb).
 *
 * @return array{ok:bool, path?:string, error?:string, kosong:bool}
 */
function save_upload(string $field, string $subdir, string $kind = 'document'): array
{
    $fail = fn(string $msg, bool $kosong = false) => ['ok' => false, 'error' => $msg, 'kosong' => $kosong];

    if (!preg_match('/^[a-z_]{1,30}$/', $subdir)) {
        throw new InvalidArgumentException('Nama subfolder upload tidak valid.');
    }
    $allowed = [
        'image'    => ['jpg', 'jpeg', 'png', 'webp'],
        'document' => ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'zip', 'txt'],
    ][$kind] ?? null;
    if ($allowed === null) {
        throw new InvalidArgumentException("Jenis upload '$kind' tidak dikenal.");
    }

    $f = $_FILES[$field] ?? null;
    if ($f === null || ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $fail('Tidak ada berkas yang dipilih.', true);
    }
    $maxMb = max(1, (int) get_setting('maks_unggah_mb', '5'));
    if (in_array($f['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        return $fail("Ukuran berkas melebihi batas $maxMb MB.");
    }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
        return $fail('Unggahan gagal. Coba lagi.');
    }
    if ($f['size'] > $maxMb * 1024 * 1024) {
        return $fail("Ukuran berkas melebihi batas $maxMb MB.");
    }

    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return $fail('Tipe berkas tidak diizinkan. Boleh: ' . implode(', ', $allowed) . '.');
    }
    if ($kind === 'image') {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true) || @getimagesize($f['tmp_name']) === false) {
            return $fail('Berkas bukan gambar yang valid.');
        }
    }

    $dir = rtrim(UPLOAD_DIR, '/\\') . '/' . $subdir;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return $fail('Folder unggahan tidak bisa dibuat.');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $ext;     // nama asli pengguna tidak dipakai
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        return $fail('Berkas gagal disimpan.');
    }
    return ['ok' => true, 'path' => $subdir . '/' . $name, 'kosong' => false];
}

/** Hapus berkas hasil save_upload (mis. saat produk dihapus). Aman terhadap path nakal. */
function delete_upload(?string $path): void
{
    if ($path === null || $path === '' || !preg_match('#^[a-z_]+/[a-f0-9]{16}\.[a-z0-9]+$#', $path)) {
        return;
    }
    $file = rtrim(UPLOAD_DIR, '/\\') . '/' . $path;
    if (is_file($file)) {
        unlink($file);
    }
}
