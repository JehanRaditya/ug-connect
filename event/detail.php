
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

$page_title = 'Detail Event';
require __DIR__ . '/../includes/header.php';
?>

<div class="card">
    <a href="<?= e(url('event/index.php')) ?>">
        ← Kembali ke Campus Event
    </a>

    <h2><?= e($event['judul']) ?></h2>

    <p><strong>Kategori:</strong> <?= e($event['kategori']) ?></p>
    <p><strong>Penyelenggara:</strong> <?= e($event['organisasi']) ?></p>
    <p><strong>Tanggal:</strong> <?= e($event['tanggal']) ?></p>
    <p><strong>Lokasi:</strong> <?= e($event['lokasi']) ?></p>

    <p><strong>Deskripsi:</strong></p>
    <p><?= nl2br(e($event['deskripsi'])) ?></p>

    <p><strong>Persyaratan:</strong></p>
    <p><?= nl2br(e($event['persyaratan'])) ?></p>

    <p><strong>Kontak PIC:</strong>
        <?= e($event['nama_pic']) ?>
        (<?= e($event['kontak_pic']) ?>)
    </p>

    <p><strong>Harga:</strong>
        <?= (int) $event['harga'] === 0
            ? 'Gratis'
            : 'Rp ' . number_format((int) $event['harga'], 0, ',', '.') ?>
    </p>

    <p><strong>Sisa kuota:</strong> <?= $sisa_kuota ?></p>

    <?php if ($sudah_daftar): ?>
        <p>Anda sudah terdaftar pada event ini.</p>

    <?php elseif ($sisa_kuota <= 0): ?>
        <p>Maaf, kuota event sudah penuh.</p>

    <?php elseif ((int) $event['harga'] > 0): ?>
        <p>Event ini berbayar. Pendaftaran menunggu integrasi Marketplace.</p>

    <?php else: ?>
        <form method="post">
            <?= csrf_field() ?>
            <button type="submit">Daftar Event</button>
        </form>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>
