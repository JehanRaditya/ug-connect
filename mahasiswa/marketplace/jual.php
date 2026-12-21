<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/upload.php';

$user = require_login();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
    $nama      = trim($_POST['nama'] ?? '');
    $kategori  = trim($_POST['kategori'] ?? 'Alat Tulis');
    $harga     = (int) ($_POST['harga'] ?? 0);
    $stok      = (int) ($_POST['stok'] ?? 1);
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $up = save_upload('foto', 'produk', 'image');
    if (!$up['ok'] && !$up['kosong']) { $error = $up['error']; }
    $foto = $up['ok'] ? $up['path'] : '';

    if ($nama === '' || $harga <= 0 || $stok <= 0) {
        $error = 'Nama barang, harga (> 0), dan stok (> 0) wajib diisi.';
    } else {
        execute(
            "INSERT INTO produk (penjual_id, nama, deskripsi, kategori, harga, stok, foto, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif')",
            [$user['id'], $nama, $deskripsi, $kategori, $harga, $stok, $foto !== '' ? $foto : null]
        );
        flash_set('success', 'Barang berhasil ditambahkan ke Marketplace.');
        redirect('mahasiswa/marketplace/main.php');
    }
}

$pageTitle = 'Jual Barang - UG Connect';
$page_css = 'assets/marketplace.css';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mp-breadcrumb">
  <a href="main.php">Marketplace</a> / Jual barang
</div>

<div class="card" style="max-width:600px">
  <h2>Pasang Barang Baru</h2>
  <?php if ($error): ?>
    <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <form method="post" action="jual.php" enctype="multipart/form-data">
    
    <?= csrf_field() ?>
    <label>Nama barang
      <input type="text" name="nama" required placeholder="Contoh: Pensil 2B">
    </label>

    <label>Kategori
      <select name="kategori">
        <option value="Alat Tulis">Alat Tulis</option>
        <option value="Buku">Buku</option>
        <option value="Kertas & Cetak">Kertas &amp; Cetak</option>
        <option value="Elektronik">Elektronik</option>
        <option value="Lainnya">Lainnya</option>
      </select>
    </label>

    <div class="grid" style="grid-template-columns:1fr 1fr;gap:12px">
      <label>Harga (Rp)
        <input type="number" name="harga" min="100" required placeholder="3000">
      </label>
      <label>Stok
        <input type="number" name="stok" min="1" value="1" required>
      </label>
    </div>

    <label>Path/URL Foto (opsional)
      <input type="file" name="foto" accept="image/*">
    </label>

    <label>Deskripsi
      <textarea name="deskripsi" rows="4" placeholder="Jelaskan kondisi barang dan detail COD di kampus."></textarea>
    </label>

    <div style="display:flex;gap:10px;margin-top:8px">
      <button type="submit">Simpan &amp; Jual</button>
      <a href="main.php" class="btn btn-garis">Batal</a>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
