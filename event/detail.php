
<?php
require_once __DIR__ . '/../includes/auth.php';

$user = require_login();

$event_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$event_id || $event_id < 1) {
    flash_set('error', 'Event tidak ditemukan.');
    redirect('event/index.php');
}

$event = query_one(
    "SELECT e.*,
        (SELECT COUNT(*) FROM pendaftaran_event p
         WHERE p.event_id = e.id) AS jumlah_pendaftar
     FROM event e
     WHERE e.id = ? AND e.status = 'disetujui'",
    [$event_id]
);

if (!$event) {
    flash_set('error', 'Event tidak ditemukan atau belum disetujui.');
    redirect('event/index.php');
}

// Proses pendaftaran event gratis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if ((int) $event['harga'] > 0) {
        flash_set('error', 'Pendaftaran event berbayar belum tersedia.');
        redirect('event/detail.php?id=' . $event_id);
    }

    try {
        $pdo = db();
        $pdo->beginTransaction();

        // Kunci baris event agar kuota tidak terlampaui
        $event_lock = query_one(
            "SELECT id, kuota, status FROM event
             WHERE id = ? FOR UPDATE",
            [$event_id]
        );

        if (!$event_lock || $event_lock['status'] !== 'disetujui') {
            throw new RuntimeException('Event tidak tersedia.');
        }

        // Cek apakah mahasiswa sudah mendaftar
        $existing = query_one(
            "SELECT id FROM pendaftaran_event
             WHERE event_id = ? AND user_id = ?",
            [$event_id, $user['id']]
        );

        if ($existing) {
            throw new RuntimeException('Kamu sudah terdaftar pada event ini.');
        }

        // Hitung jumlah pendaftar terbaru
        $count = query_one(
            "SELECT COUNT(*) AS total FROM pendaftaran_event
             WHERE event_id = ?",
            [$event_id]
        );

        if ((int) $count['total'] >= (int) $event_lock['kuota']) {
            throw new RuntimeException('Maaf, kuota event sudah penuh.');
        }

        // Simpan pendaftaran
        execute(
            "INSERT INTO pendaftaran_event
             (event_id, user_id, status_bayar, kehadiran)
             VALUES (?, ?, 'gratis', 'belum')",
            [$event_id, $user['id']]
        );

        $pdo->commit();

        flash_set('success', 'Berhasil mendaftar event!');
        redirect('event/detail.php?id=' . $event_id);

    } catch (Throwable $e) {
        if (isset($pdo) && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $message = $e instanceof RuntimeException
            ? $e->getMessage()
            : 'Pendaftaran gagal. Silakan coba lagi.';

        flash_set('error', $message);
        redirect('event/detail.php?id=' . $event_id);
    }
}

// Ambil data terbaru setelah proses pendaftaran
$event = query_one(
    "SELECT e.*,
        (SELECT COUNT(*) FROM pendaftaran_event p
         WHERE p.event_id = e.id) AS jumlah_pendaftar
     FROM event e
     WHERE e.id = ? AND e.status = 'disetujui'",
    [$event_id]
);

if (!$event) {
    flash_set('error', 'Event tidak ditemukan.');
    redirect('event/index.php');
}

$sisa_kuota = max(
    0,
    (int) $event['kuota'] - (int) $event['jumlah_pendaftar']
);

$sudah_daftar = query_one(
    "SELECT id FROM pendaftaran_event
     WHERE event_id = ? AND user_id = ?",
    [$event_id, $user['id']]
);

$tanggal_event = strtotime($event['tanggal']);

$page_title = 'Detail Event';
$page_css = 'assets/event.css';
require __DIR__ . '/../includes/header.php';
?>

<div class="event-page">

    <a href="<?= e(url('event/index.php')) ?>" class="event-back-link">
        ← Kembali ke Campus Event
    </a>

    <section class="event-detail-layout">

        <!-- Informasi Event -->
        <div class="event-detail-main">

            <div class="event-detail-hero">
                <span class="event-category">
                    <?= e($event['kategori']) ?>
                </span>

                <h2><?= e($event['judul']) ?></h2>

                <p class="event-organizer">
                    Diselenggarakan oleh <?= e($event['organisasi']) ?>
                </p>
            </div>

            <div class="event-panel">
                <h3>Informasi Event</h3>

                <div class="event-info-list">

                    <div class="event-info-item">
                        <span class="event-info-icon">▦</span>
                        <div>
                            <small>Tanggal</small>
                            <strong>
                                <?= $tanggal_event
                                    ? e(date('d M Y', $tanggal_event))
                                    : e($event['tanggal']) ?>
                            </strong>
                        </div>
                    </div>

                    <div class="event-info-item">
                        <span class="event-info-icon">⌖</span>
                        <div>
                            <small>Lokasi</small>
                            <strong><?= e($event['lokasi']) ?></strong>
                        </div>
                    </div>

                    <div class="event-info-item">
                        <span class="event-info-icon">♧</span>
                        <div>
                            <small>Sisa Kuota</small>
                            <strong><?= $sisa_kuota ?> peserta</strong>
                        </div>
                    </div>

                    <div class="event-info-item">
                        <span class="event-info-icon">Rp</span>
                        <div>
                            <small>Biaya Pendaftaran</small>
                            <strong>
                                <?= (int) $event['harga'] === 0
                                    ? 'Gratis'
                                    : 'Rp ' . number_format((int) $event['harga'], 0, ',', '.') ?>
                            </strong>
                        </div>
                    </div>

                </div>
            </div>

            <div class="event-panel">
                <h3>Deskripsi Event</h3>
                <p class="event-description">
                    <?= nl2br(e($event['deskripsi'])) ?>
                </p>
            </div>

            <div class="event-panel">
                <h3>Persyaratan</h3>
                <p class="event-description">
                    <?= nl2br(e($event['persyaratan'])) ?>
                </p>
            </div>

            <div class="event-panel">
                <h3>Informasi Kontak</h3>
                <p class="event-description">
                    <strong><?= e($event['nama_pic']) ?></strong><br>
                    <?= e($event['kontak_pic']) ?>
                </p>
            </div>

        </div>

        <!-- Form Pendaftaran -->
        <aside class="event-form-panel">

            <div class="event-form-heading">
                <span class="event-form-label">REGISTRASI</span>
                <h3>Pendaftaran Event</h3>
                <p>Pastikan kamu sudah membaca informasi event sebelum mendaftar.</p>
            </div>

            <?php if ($sudah_daftar): ?>

                <div class="event-registration-status success">
                    <span>✓</span>
                    <h3>Kamu Sudah Terdaftar!</h3>
                    <p>Pendaftaranmu untuk event ini sudah berhasil tercatat.</p>
                </div>

            <?php elseif ($sisa_kuota <= 0): ?>

                <div class="event-registration-status warning">
                    <span>!</span>
                    <h3>Kuota Sudah Penuh</h3>
                    <p>Maaf, seluruh kuota peserta untuk event ini sudah terpenuhi.</p>
                </div>

            <?php elseif ((int) $event['harga'] > 0): ?>

                <div class="event-registration-status warning">
                    <span>!</span>
                    <h3>Event Berbayar</h3>
                    <p>Pendaftaran event berbayar belum tersedia dan masih menunggu integrasi Marketplace.</p>
                </div>

            <?php else: ?>

                <div class="event-registration-note">
                    <strong>Event Gratis</strong>
                    <p>Kamu dapat langsung mendaftar dengan menekan tombol di bawah.</p>
                </div>

                <form method="post" class="event-registration-form">
                    <?= csrf_field() ?>

                    <button type="submit" class="btn event-register-button">
                        Daftar Sekarang →
                    </button>
                </form>

            <?php endif; ?>

            <div class="event-form-footer">
                Pastikan kamu dapat hadir sesuai jadwal kegiatan yang telah ditentukan.
            </div>

        </aside>

    </section>

</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
