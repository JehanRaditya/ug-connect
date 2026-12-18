
<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();

$kategori = trim($_GET['kategori'] ?? '');

$sql = "SELECT e.*,
        (SELECT COUNT(*) FROM pendaftaran_event p
         WHERE p.event_id = e.id) AS jumlah_pendaftar
        FROM event e
        WHERE e.status = 'disetujui'";

$params = [];

if (in_array($kategori, ['Seminar', 'Workshop', 'Kompetisi'], true)) {
    $sql .= " AND e.kategori = ?";
    $params[] = $kategori;
}

$sql .= " ORDER BY e.tanggal ASC";

$events = query_all($sql, $params);

$page_title = 'Campus Event';
require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <h2>Campus Event</h2>
    <p>Temukan berbagai kegiatan menarik di lingkungan kampus.</p>

    <form method="get">
        <label for="kategori">Filter Kategori</label>
        <select name="kategori" id="kategori">
            <option value="">Semua Kategori</option>
            <option value="Seminar" <?= $kategori === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
            <option value="Workshop" <?= $kategori === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
            <option value="Kompetisi" <?= $kategori === 'Kompetisi' ? 'selected' : '' ?>>Kompetisi</option>
        </select>
        <button type="submit">Filter</button>
    </form>
</div>

<?php if (empty($events)): ?>
    <div class="card">
        <p>Belum ada event yang tersedia.</p>
    </div>
<?php else: ?>
    <?php foreach ($events as $event): ?>
        <?php
        $sisa_kuota = max(0, (int) $event['kuota'] - (int) $event['jumlah_pendaftar']);
        ?>
        <div class="card">
            <h3><?= e($event['judul']) ?></h3>
            <p>Kategori: <?= e($event['kategori']) ?></p>
            <p>Tanggal: <?= e($event['tanggal']) ?></p>
            <p>Lokasi: <?= e($event['lokasi']) ?></p>
            <p>Harga: <?= (int) $event['harga'] === 0
                ? 'Gratis'
                : 'Rp ' . number_format((int) $event['harga'], 0, ',', '.') ?></p>
            <p>Sisa kuota: <?= $sisa_kuota ?></p>

            <a class="btn" href="<?= e(url('event/detail.php?id=' . (int) $event['id'])) ?>">
                Lihat Detail
            </a>
        </div>
    <?php endforeach; ?>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
