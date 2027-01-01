<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

$user = require_login();

$q = trim($_GET['q'] ?? '');
$params = [];
$sql = "SELECT p.*, u.nama AS nama_penjual
        FROM produk p
        JOIN users u ON u.id = p.penjual_id
        WHERE p.status = 'aktif' AND p.stok > 0";

if ($q !== '') {
    $sql .= " AND (p.nama LIKE ? OR p.kategori LIKE ?)";
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= " ORDER BY p.created_at DESC";

$produkList = query_all($sql, $params);
$cartCount = array_sum($_SESSION['cart'] ?? []);

$page_title = 'Marketplace';
$page_css = 'assets/marketplace.css';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mp-header">
  <div>
    <h1>Marketplace</h1>
    <p>Jual beli buku dan perlengkapan kuliah sesama mahasiswa</p>
  </div>
  <div class="mp-header-aksi">
    <a href="checkout.php?mode=cart" class="mp-icon-btn" title="Keranjang">
      🛍️
      <?php if ($cartCount > 0): ?>
        <span class="mp-cart-count"><?= (int)$cartCount ?></span>
      <?php endif; ?>
    </a>
    <a href="jual.php" class="btn">Jual barang</a>
  </div>
</div>

<form method="get" action="main.php" class="mp-search">
  <input type="text" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Cari buku atau perlengkapan">
  <button type="submit" class="btn-muda">Cari</button>
</form>

<?php if (empty($produkList)): ?>
  <div class="card">
    <p style="margin:0;color:var(--teks-redup)">Belum ada barang yang sesuai.</p>
  </div>
<?php else: ?>
  <div class="mp-grid">
    <?php foreach ($produkList as $item): ?>
      <div class="mp-card">
        <div class="mp-thumb">
          <?php if (!empty($item['foto'])): ?>
            <img
              src="<?= htmlspecialchars(url('uploads/produk/' . basename($item['foto'])), ENT_QUOTES, 'UTF-8') ?>"
              alt="<?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?>"
            >
          <?php else: ?>
            📦
          <?php endif; ?>
        </div>
        <h3><?= htmlspecialchars($item['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
        <div class="mp-penjual"><?= htmlspecialchars($item['nama_penjual'], ENT_QUOTES, 'UTF-8') ?></div>
        <div class="mp-harga">Rp <?= number_format((int)$item['harga'], 0, ',', '.') ?></div>
        <a href="detail.php?id=<?= (int)$item['id'] ?>" class="btn">Lihat produk</a>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>