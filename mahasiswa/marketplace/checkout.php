<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/db.php';

$user = require_login();
$persen = (float) get_setting('biaya_layanan_persen', '5');

$items = [];
$mode = $_GET['mode'] ?? 'direct';

if ($mode === 'cart') {
    $cart = $_SESSION['cart'] ?? [];
    foreach ($cart as $pid => $qty) {
        $p = query_one("SELECT * FROM produk WHERE id = ? AND status = 'aktif'", [(int)$pid]);
        if ($p && $qty > 0) {
            $items[] = ['produk' => $p, 'jumlah' => min((int)$qty, (int)$p['stok'])];
        }
    }
} else {
    $pid = (int) ($_GET['produk_id'] ?? $_POST['produk_id'] ?? 0);
    $qty = max(1, (int) ($_GET['qty'] ?? $_POST['qty'] ?? 1));
    $p = query_one("SELECT * FROM produk WHERE id = ? AND status = 'aktif'", [$pid]);
    if ($p) {
        $items[] = ['produk' => $p, 'jumlah' => min($qty, (int)$p['stok'])];
    }
}

if (empty($items)) {
    flash_set('error', 'Tidak ada produk untuk di-checkout.');
    redirect('mahasiswa/marketplace/main.php');
}

$subtotal = 0;
foreach ($items as $it) {
    $subtotal += (int)$it['produk']['harga'] * (int)$it['jumlah'];
}
$biayaLayanan = (int) round($subtotal * $persen / 100);
$total = $subtotal + $biayaLayanan;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
    $titikTemu    = trim($_POST['titik_temu'] ?? '');
    $metodeBayar  = $_POST['metode_bayar'] ?? 'Transfer bank';
    $allowedBayar = ['Transfer bank', 'E-wallet'];

    if (!in_array($metodeBayar, $allowedBayar, true)) {
        $metodeBayar = 'Transfer bank';
    }

    if ($titikTemu === '') {
        $error = 'Mohon isi titik temu di kampus untuk COD.';
    } else {
        $pdo = db();
        try {
            $pdo->beginTransaction();

            $metodeAmbil = 'COD: ' . mb_substr($titikTemu, 0, 24);
            execute(
                "INSERT INTO pesanan (pembeli_id, subtotal, biaya_layanan, total, metode_ambil, metode_bayar, status)
                 VALUES (?, ?, ?, ?, ?, ?, 'menunggu_pembayaran')",
                [$user['id'], $subtotal, $biayaLayanan, $total, $metodeAmbil, $metodeBayar]
            );
            $pesananId = last_id();

            foreach ($items as $it) {
                $p   = $it['produk'];
                $qty = (int) $it['jumlah'];

                execute(
                    "INSERT INTO item_pesanan (pesanan_id, produk_id, jumlah, harga_satuan)
                     VALUES (?, ?, ?, ?)",
                    [$pesananId, $p['id'], $qty, $p['harga']]
                );

                execute(
                    "UPDATE produk
                     SET stok = stok - ?, status = IF(stok - ? <= 0, 'habis', 'aktif')
                     WHERE id = ?",
                    [$qty, $qty, $p['id']]
                );
            }

            $pdo->commit();
            if ($mode === 'cart') {
                $_SESSION['cart'] = [];
            }

            flash_set('success', 'Pesanan #' . $pesananId . ' berhasil dibuat! Pembayaran via ' . $metodeBayar . '.');
            redirect('mahasiswa/marketplace/main.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Gagal membuat pesanan. Silakan coba lagi.';
        }
    }
}

$page_title = 'Checkout';
$page_css = 'assets/marketplace.css';
require_once __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom:16px">
  <h1>Checkout</h1>
  <p style="margin:0;color:var(--teks-redup)">Langkah 2 dari 3 &middot; Pengambilan dan pembayaran</p>
</div>

<?php if ($error): ?>
  <div class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="post" action="checkout.php?<?= $mode === 'cart' ? 'mode=cart' : 'produk_id=' . (int)$items[0]['produk']['id'] . '&qty=' . (int)$items[0]['jumlah'] ?>" class="mp-checkout">
  <?= csrf_field() ?>
  <div>
    <div class="card">
      <h3>Metode pengambilan</h3>
      <label class="mp-option">
        <input type="radio" name="metode_ambil" value="COD" checked>
        Bertemu di kampus (COD)
      </label>

      <label style="margin-top:14px">Titik temu
        <input type="text" name="titik_temu" required placeholder="Contoh: lobi gedung kampus" value="<?= htmlspecialchars($_POST['titik_temu'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
      </label>
    </div>

    <div class="card">
      <h3>Metode pembayaran</h3>
      <label class="mp-option">
        <input type="radio" name="metode_bayar" value="Transfer bank" checked>
        Transfer bank
      </label>
      <label class="mp-option">
        <input type="radio" name="metode_bayar" value="E-wallet">
        E-wallet
      </label>
    </div>
  </div>

  <div class="card">
    <h3>Ringkasan pesanan</h3>
    <?php foreach ($items as $it): ?>
      <div class="mp-sum-row">
        <span><?= htmlspecialchars($it['produk']['nama'], ENT_QUOTES, 'UTF-8') ?> &times; <?= (int)$it['jumlah'] ?></span>
        <span>Rp <?= number_format((int)$it['produk']['harga'] * (int)$it['jumlah'], 0, ',', '.') ?></span>
      </div>
    <?php endforeach; ?>
    <div class="mp-sum-row">
      <span>Biaya layanan</span>
      <span>Rp <?= number_format($biayaLayanan, 0, ',', '.') ?></span>
    </div>
    <div class="mp-sum-row mp-sum-total">
      <span>Total</span>
      <span>Rp <?= number_format($total, 0, ',', '.') ?></span>
    </div>

    <button type="submit" style="width:100%;margin-top:16px">Bayar sekarang</button>
    <div style="text-align:center;margin-top:12px">
      <a href="main.php" style="font-size:14px">Kembali ke produk</a>
    </div>
  </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
