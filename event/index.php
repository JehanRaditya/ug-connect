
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
$page_css = 'assets/event.css';
require __DIR__ . '/../includes/header.php';
?>

<div class="event-page">

    <section class="event-hero">
        <div>
            <span class="event-hero-label">UG CONNECT</span>
            <h2>Campus Event</h2>
            <p>Temukan berbagai kegiatan menarik, kembangkan potensi, dan perluas pengalamanmu di lingkungan kampus.</p>
        </div>
    </section>

    <section class="event-filter-panel">
        <div>
            <h3>Jelajahi Event</h3>
            <p>Pilih kategori event yang ingin kamu ikuti.</p>
        </div>

        <form method="get" class="event-filter">
            <div class="event-filter-field">
                <label for="kategori">Kategori Event</label>
                <select name="kategori" id="kategori">
                    <option value="">Semua Kategori</option>
                    <option value="Seminar" <?= $kategori === 'Seminar' ? 'selected' : '' ?>>Seminar</option>
                    <option value="Workshop" <?= $kategori === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                    <option value="Kompetisi" <?= $kategori === 'Kompetisi' ? 'selected' : '' ?>>Kompetisi</option>
                </select>
            </div>
            <button type="submit" class="btn">Terapkan Filter</button>
            <?php if ($kategori !== ''): ?>
                <a href="<?= e(url('event/index.php')) ?>" class="btn btn-garis">Reset</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="event-list-section">
        <div class="event-section-heading">
            <div>
                <h3>Event Tersedia</h3>
                <p>Jangan lewatkan kesempatan untuk ikut berpartisipasi!</p>
            </div>
            <span class="event-total"><?= count($events) ?> Event</span>
        </div>

        <?php if (empty($events)): ?>
            <div class="event-empty">
                <div class="event-empty-icon">♡</div>
                <h3>Belum Ada Event</h3>
                <p>Belum ada event yang tersedia untuk kategori ini.</p>
                <?php if ($kategori !== ''): ?>
                    <a href="<?= e(url('event/index.php')) ?>" class="btn btn-muda">Lihat Semua Event</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="event-grid">
                <?php foreach ($events as $event): ?>
                    <?php
                    $sisa_kuota = max(
                        0,
                        (int) $event['kuota'] - (int) $event['jumlah_pendaftar']
                    );

                    $tanggal_event = strtotime($event['tanggal']);
                    ?>

                    <article class="event-card">
                        <div class="event-card-top">
                            <span class="event-category">
                                <?= e($event['kategori']) ?>
                            </span>

                            <span class="event-status">
                                <?= $sisa_kuota > 0 ? '● Tersedia' : '● Penuh' ?>
                            </span>
                        </div>

                        <div class="event-date">
                            <span class="event-date-icon">▦</span>
                            <span>
                                <?= $tanggal_event
                                    ? e(date('d M Y', $tanggal_event))
                                    : e($event['tanggal']) ?>
                            </span>
                        </div>

                        <h3><?= e($event['judul']) ?></h3>

                        <div class="event-card-info">
                            <p>
                                <span>⌖</span>
                                <?= e($event['lokasi']) ?>
                            </p>
                            <p>
                                <span>♧</span>
                                Sisa kuota: <?= $sisa_kuota ?> peserta
                            </p>
                        </div>

                        <div class="event-card-bottom">
                            <div class="event-price">
                                <small>Biaya pendaftaran</small>
                                <strong>
                                    <?= (int) $event['harga'] === 0
                                        ? 'Gratis'
                                        : 'Rp ' . number_format((int) $event['harga'], 0, ',', '.') ?>
                                </strong>
                            </div>

                            <a
                                class="btn <?= $sisa_kuota <= 0 ? 'btn-garis' : '' ?>"
                                href="<?= e(url('event/detail.php?id=' . (int) $event['id'])) ?>"
                            >
                                Lihat Detail →
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
