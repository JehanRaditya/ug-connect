
<?php
require_once __DIR__ . '/../includes/auth.php';

require_role('admin');

// Proses perubahan status event
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $status = $_POST['status'] ?? '';

    $status_valid = ['disetujui', 'ditolak', 'perlu_revisi'];

    if (!$id || $id < 1 || !in_array($status, $status_valid, true)) {
        flash_set('error', 'Data perubahan event tidak valid.');
        redirect('admin/event.php');
    }

    $event = query_one(
        "SELECT id FROM event WHERE id = ?",
        [$id]
    );

    if (!$event) {
        flash_set('error', 'Event tidak ditemukan.');
        redirect('admin/event.php');
    }

    execute(
        "UPDATE event SET status = ? WHERE id = ?",
        [$status, $id]
    );

    $pesan = [
        'disetujui' => 'Event berhasil disetujui.',
        'ditolak' => 'Event berhasil ditolak.',
        'perlu_revisi' => 'Event diminta untuk direvisi.'
    ];

    flash_set('success', $pesan[$status]);
    redirect('admin/event.php');
}

// Ekspor peserta ke CSV
$export_id = filter_input(INPUT_GET, 'export_csv', FILTER_VALIDATE_INT);

if ($export_id && $export_id > 0) {
    $event_export = query_one(
        "SELECT id, judul FROM event WHERE id = ?",
        [$export_id]
    );

    if (!$event_export) {
        flash_set('error', 'Event tidak ditemukan.');
        redirect('admin/event.php');
    }

    $peserta_export = query_all(
        "SELECT u.nama, u.email, u.nim_nip,
                p.status_bayar, p.kehadiran, p.created_at
         FROM pendaftaran_event p
         JOIN users u ON p.user_id = u.id
         WHERE p.event_id = ?
         ORDER BY p.created_at ASC",
        [$export_id]
    );

    // Mencegah formula CSV dijalankan oleh aplikasi spreadsheet
    $aman_csv = function ($value) {
        $value = (string) $value;

        if (preg_match('/^[\s]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }

        return $value;
    };

    $filename = 'peserta-event-' . $export_id . '.csv';

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');

    // BOM agar karakter Indonesia terbaca baik di Excel
    fwrite($output, "\xEF\xBB\xBF");

    fputcsv($output, [
        'Nama',
        'Email',
        'NIM/NIP',
        'Status Pembayaran',
        'Kehadiran',
        'Tanggal Pendaftaran'
    ]);

    foreach ($peserta_export as $peserta) {
        fputcsv($output, [
            $aman_csv($peserta['nama']),
            $aman_csv($peserta['email']),
            $aman_csv($peserta['nim_nip'] ?? ''),
            $aman_csv($peserta['status_bayar']),
            $aman_csv($peserta['kehadiran']),
            $aman_csv($peserta['created_at'])
        ]);
    }

    fclose($output);
    exit;
}

// Ambil seluruh data event
$events = query_all(
    "SELECT e.*, u.nama AS nama_penyelenggara,
        (SELECT COUNT(*) FROM pendaftaran_event p
         WHERE p.event_id = e.id) AS jumlah_peserta
     FROM event e
     LEFT JOIN users u ON e.penyelenggara_id = u.id
     ORDER BY e.id DESC"
);

// Ambil peserta dari event yang dipilih
$peserta_event_id = filter_input(INPUT_GET, 'peserta', FILTER_VALIDATE_INT);
$event_peserta = null;
$peserta = [];

if ($peserta_event_id && $peserta_event_id > 0) {
    $event_peserta = query_one(
        "SELECT id, judul FROM event WHERE id = ?",
        [$peserta_event_id]
    );

    if ($event_peserta) {
        $peserta = query_all(
            "SELECT u.nama, u.email, u.nim_nip,
                    p.status_bayar, p.kehadiran, p.created_at
             FROM pendaftaran_event p
             JOIN users u ON p.user_id = u.id
             WHERE p.event_id = ?
             ORDER BY p.created_at ASC",
            [$peserta_event_id]
        );
    }
}

$page_title = 'Kelola Event';
require __DIR__ . '/../includes/header.php';
?>

<h2>Kelola Event</h2>

<div class="card" style="overflow-x:auto">
    <table>
        <tr>
            <th>Judul Event</th>
            <th>Penyelenggara</th>
            <th>Kategori</th>
            <th>Tanggal</th>
            <th>Harga</th>
            <th>Peserta</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>

        <?php foreach ($events as $event): ?>
            <tr>
                <td><?= e($event['judul']) ?></td>
                <td><?= e($event['nama_penyelenggara'] ?? '-') ?></td>
                <td><?= e($event['kategori'] ?? '-') ?></td>
                <td><?= e($event['tanggal']) ?></td>
                <td>
                    <?= (int) $event['harga'] === 0
                        ? 'Gratis'
                        : 'Rp ' . number_format((int) $event['harga'], 0, ',', '.') ?>
                </td>
                <td>
                    <?= (int) $event['jumlah_peserta'] ?>
                    <br>
                    <a href="<?= e(url('admin/event.php?peserta=' . (int) $event['id'])) ?>">
                        Lihat Peserta
                    </a>
                </td>
                <td><?= e($event['status']) ?></td>
                <td>
                    <?php if (in_array($event['status'], ['menunggu', 'perlu_revisi'], true)): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $event['id'] ?>">

                            <button type="submit" name="status" value="disetujui">
                                Setujui
                            </button>

                            <button type="submit" name="status" value="perlu_revisi">
                                Minta Revisi
                            </button>

                            <button type="submit" name="status" value="ditolak" class="btn-danger">
                                Tolak
                            </button>
                        </form>
                    <?php else: ?>
                        <span>-</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>

        <?php if (!$events): ?>
            <tr>
                <td colspan="8">Belum ada pengajuan event.</td>
            </tr>
        <?php endif; ?>
    </table>
</div>

<?php if ($event_peserta): ?>
    <div class="card" style="overflow-x:auto">
        <h3>Daftar Peserta: <?= e($event_peserta['judul']) ?></h3>

        <p>Jumlah peserta: <?= count($peserta) ?></p>

        <p>
            <a class="btn" href="<?= e(url('admin/event.php?export_csv=' . (int) $event_peserta['id'])) ?>">
                Ekspor Peserta ke CSV
            </a>
        </p>

        <table>
            <tr>
                <th>Nama</th>
                <th>Email</th>
                <th>NIM/NIP</th>
                <th>Pembayaran</th>
                <th>Kehadiran</th>
                <th>Tanggal Daftar</th>
            </tr>

            <?php foreach ($peserta as $p): ?>
                <tr>
                    <td><?= e($p['nama']) ?></td>
                    <td><?= e($p['email']) ?></td>
                    <td><?= e($p['nim_nip'] ?? '-') ?></td>
                    <td><?= e($p['status_bayar']) ?></td>
                    <td><?= e($p['kehadiran']) ?></td>
                    <td><?= e($p['created_at']) ?></td>
                </tr>
            <?php endforeach; ?>

            <?php if (!$peserta): ?>
                <tr>
                    <td colspan="6">Belum ada peserta yang mendaftar.</td>
                </tr>
            <?php endif; ?>
        </table>

        <p>
            <a href="<?= e(url('admin/event.php')) ?>">Kembali ke Kelola Event</a>
        </p>
    </div>
<?php elseif ($peserta_event_id): ?>
    <div class="card">
        <p>Event tidak ditemukan.</p>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>
