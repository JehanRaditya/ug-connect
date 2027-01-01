<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

$user = require_login();
$id = (int) ($_GET['id'] ?? 0);

$produk = query_one(
    "SELECT p.*, u.nama AS nama_penjual, u.prodi
     FROM produk p
     JOIN users u ON u.id = p.penjual_id
     WHERE p.id = ? AND p.status = 'aktif'",
    [$id]
);

if (!$produk) {
    http_response_code(404);
    exit('Produk tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $aksi = $_POST['aksi'] ?? 'beli';
    $jumlah = max(1, min((int)$produk['stok'], (int)($_POST['jumlah'] ?? 1)));

    if ($aksi === 'keranjang') {
        $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + $jumlah;
        flash_set('success', $produk['nama'] . ' ditambahkan ke keranjang.');
        redirect('mahasiswa/marketplace/detail.php?id=' . $id);
    }

    redirect('mahasiswa/marketplace/checkout.php?produk_id=' . $id . '&qty=' . $jumlah);
}

$inisial = strtoupper(substr($produk['nama_penjual'], 0, 2));
$page_title = $produk['nama'];
$page_css = 'assets/marketplace.css';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="mp-breadcrumb">
    <a href="main.php">Marketplace</a> /
    <?= htmlspecialchars($produk['kategori'] ?: 'Umum', ENT_QUOTES, 'UTF-8') ?> /
    <strong><?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?></strong>
</div>

<div class="mp-detail">
    <div class="mp-detail-img">
        <?php if (!empty($produk['foto'])): ?>
            <img
                src="<?= htmlspecialchars(url('uploads/produk/' . basename($produk['foto'])), ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?>"
            >
        <?php else: ?>
            📦
        <?php endif; ?>
    </div>

    <div>
        <div style="display:flex;gap:8px;margin-bottom:8px">
            <span class="badge">
                <?= htmlspecialchars($produk['kategori'] ?: 'Alat Tulis', ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="badge">Stok: <?= (int)$produk['stok'] ?></span>
        </div>

        <h1><?= htmlspecialchars($produk['nama'], ENT_QUOTES, 'UTF-8') ?></h1>

        <div style="font-size:26px;font-weight:800;margin:10px 0">
            Rp <?= number_format((int)$produk['harga'], 0, ',', '.') ?>
        </div>

        <p style="color:var(--teks-redup)">
            <?= nl2br(htmlspecialchars($produk['deskripsi'] ?: 'Bisa COD di area kampus.', ENT_QUOTES, 'UTF-8')) ?>
        </p>

        <div class="mp-seller-box">
            <div class="avatar">
                <?= htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($produk['nama_penjual'], ENT_QUOTES, 'UTF-8') ?></strong>
                <div style="font-size:13px;color:var(--teks-redup)">
                    <?= htmlspecialchars($produk['prodi'] ?: 'Mahasiswa UG', ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>

        <form method="post" action="detail.php?id=<?= (int)$produk['id'] ?>">
            <?= csrf_field() ?>

            <div style="display:flex;align-items:center">
                <span style="font-weight:700">Jumlah</span>

                <div class="mp-qty">
                    <button type="button" onclick="ubahQty(-1)">−</button>
                    <span id="qtyDisplay">1</span>
                    <button type="button" onclick="ubahQty(1)">+</button>
                </div>

                <input type="hidden" name="jumlah" id="qtyInput" value="1">
            </div>

            <div class="mp-detail-aksi">
                <button type="submit" name="aksi" value="beli">
                    Beli sekarang
                </button>

                <button type="submit" name="aksi" value="keranjang" class="btn-garis">
                    Tambah ke keranjang
                </button>
            </div>
        </form>
    </div>
</div>

<script>
const maxStok = <?= (int)$produk['stok'] ?>;

function ubahQty(delta) {
    const input = document.getElementById('qtyInput');
    const display = document.getElementById('qtyDisplay');

    let val = parseInt(input.value, 10) + delta;

    if (val < 1) val = 1;
    if (val > maxStok) val = maxStok;

    input.value = val;
    display.textContent = val;
}
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>