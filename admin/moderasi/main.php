<?php
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin');

$md_sumber = $_GET['sumber'] ?? '';
if (!in_array($md_sumber, ['marketplace', 'community'], true)) {
    $md_sumber = '';
}
$md_kembali = 'admin/moderasi/main.php' . ($md_sumber !== '' ? '?sumber=' . $md_sumber : '');
$md_terbuka = "status IN ('baru','ditinjau')";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');
    $lap = query_one("SELECT * FROM laporan WHERE id = ? AND $md_terbuka", [(int) ($_POST['id'] ?? 0)]);

    if ($lap === null) {
        flash_set('error', 'Laporan tidak ditemukan atau sudah selesai.');
    } elseif ($aksi === 'tinjau') {
        execute("UPDATE laporan SET status = 'ditinjau' WHERE id = ?", [$lap['id']]);
    } elseif ($aksi === 'abaikan' || $aksi === 'peringatkan') {
        $status = $aksi === 'abaikan' ? 'diabaikan' : 'diperingatkan';
        execute('UPDATE laporan SET status = ?, ditangani_pada = NOW() WHERE id = ?', [$status, $lap['id']]);
        flash_set('success', 'Laporan ditandai ' . $status . '.');
    } elseif ($aksi === 'hapus') {
        $target = (int) $lap['target_id'];
        $selesai = "UPDATE laporan SET status = 'dihapus', ditangani_pada = NOW() WHERE $md_terbuka AND ";
        execute($selesai . 'jenis = ? AND target_id = ?', [$lap['jenis'], $target]);
        if ($lap['jenis'] === 'produk') {
            // Produk tidak dihapus permanen karena dipakai riwayat pesanan
            execute("UPDATE produk SET status = 'dihapus' WHERE id = ?", [$target]);
        } elseif ($lap['jenis'] === 'post') {
            execute($selesai . "jenis = 'balasan' AND target_id IN (SELECT id FROM balasan WHERE post_id = ?)", [$target]);
            execute('DELETE FROM post WHERE id = ?', [$target]);
        } elseif ($lap['jenis'] === 'grup') {
            // Data anggota ikut terhapus otomatis
            execute('DELETE FROM grup WHERE id = ?', [$target]);
        } else {
            execute('DELETE FROM balasan WHERE id = ?', [$target]);
        }
        flash_set('success', 'Konten dihapus.');
    }
    redirect($md_kembali);
}

$md_stat = query_one(
    "SELECT COALESCE(SUM(status = 'baru'), 0) AS baru,
            COALESCE(SUM(status = 'ditinjau'), 0) AS ditinjau,
            COALESCE(SUM(ditangani_pada >= DATE_FORMAT(NOW(), '%Y-%m-01')), 0) AS selesai
     FROM laporan"
);

$md_where = ['' => '', 'marketplace' => "WHERE l.jenis = 'produk'", 'community' => "WHERE l.jenis <> 'produk'"][$md_sumber];
$md_daftar = query_all(
    "SELECT l.*, u.nama AS pelapor, pr.nama AS produk, p.judul, b.isi, g.nama AS grup
     FROM laporan l
     JOIN users u ON u.id = l.pelapor_id
     LEFT JOIN produk pr ON l.jenis = 'produk' AND pr.id = l.target_id
     LEFT JOIN post p ON l.jenis = 'post' AND p.id = l.target_id
     LEFT JOIN balasan b ON l.jenis = 'balasan' AND b.id = l.target_id
     LEFT JOIN grup g ON l.jenis = 'grup' AND g.id = l.target_id
     $md_where
     ORDER BY FIELD(l.status, 'baru', 'ditinjau') = 0, FIELD(l.status, 'baru', 'ditinjau'), l.created_at DESC"
);

$page_title = 'Moderasi Konten';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('admin/moderasi/moderasi.css')) ?>">
<div class="md">
<h2>Moderasi Konten</h2>
<p class="md-sub">Tinjau laporan dari Marketplace dan Student Community</p>

<div class="md-stats">
  <div class="md-box">Laporan baru<b><?= (int) $md_stat['baru'] ?></b></div>
  <div class="md-box">Sedang ditinjau<b><?= (int) $md_stat['ditinjau'] ?></b></div>
  <div class="md-box">Selesai bulan ini<b><?= (int) $md_stat['selesai'] ?></b></div>
</div>

<div class="md-box" style="overflow-x:auto">
  <div class="md-tabs">
    <?php foreach (['' => 'Semua', 'marketplace' => 'Marketplace', 'community' => 'Community'] as $key => $label): ?>
      <a class="<?= $md_sumber === $key ? 'on' : '' ?>" href="<?= e(url('admin/moderasi/main.php' . ($key !== '' ? '?sumber=' . $key : ''))) ?>"><?= $label ?></a>
    <?php endforeach; ?>
  </div>
  <table>
    <tr><th>Sumber</th><th>Konten yang dilaporkan</th><th>Pelapor</th><th>Alasan</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($md_daftar as $l):
        $market = $l['jenis'] === 'produk';
        $label = ['produk' => 'Produk', 'post' => 'Postingan', 'balasan' => 'Balasan', 'grup' => 'Grup'][$l['jenis']];
        $konten = $l[['produk' => 'produk', 'post' => 'judul', 'balasan' => 'isi', 'grup' => 'grup'][$l['jenis']]] ?? '(sudah dihapus)';
        $status = in_array($l['status'], ['baru', 'ditinjau'], true) ? $l['status'] : 'selesai';
        $tombol = ['hapus' => 'Hapus konten', 'abaikan' => 'Abaikan'];
        if ($status === 'baru') {
            $tombol = ['tinjau' => 'Tinjau', 'hapus' => 'Hapus konten']
                + ($market ? ['abaikan' => 'Abaikan'] : ['peringatkan' => 'Peringatkan']);
        }
        if ($l['jenis'] === 'grup') {
            $tombol['hapus'] = 'Bubarkan grup';
            $tombol['abaikan'] = 'Abaikan';
        }
    ?>
      <tr>
        <td><?= $market ? 'Marketplace' : 'Community' ?></td>
        <td><?= e($label . ': ' . mb_strimwidth($konten, 0, 60, '...')) ?></td>
        <td><?= e($l['pelapor']) ?></td>
        <td><?= e($l['alasan']) ?></td>
        <td><span class="md-st <?= $status ?>"><?= ucfirst($status) ?></span></td>
        <td>
          <?php if ($status === 'selesai'): ?>
            <?= ['dihapus' => 'Konten dihapus', 'diabaikan' => 'Diabaikan', 'diperingatkan' => 'Diperingatkan'][$l['status']] ?>
          <?php else: ?>
            <form method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $l['id'] ?>">
              <?php foreach ($tombol as $nilai => $teks): ?>
                <button type="submit" name="aksi" value="<?= $nilai ?>"<?= $nilai === 'hapus' ? ' onclick="return confirm(\'Hapus konten ini?\')"' : '' ?>><?= $teks ?></button>
              <?php endforeach; ?>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$md_daftar): ?><tr><td colspan="6">Belum ada laporan.</td></tr><?php endif; ?>
  </table>
</div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>