<?php
require_once __DIR__ . '/../../includes/auth.php';
$me = require_role('mahasiswa');

$halaman = 'mahasiswa/community/main.php';
$kategori_list = ['Umum', 'Basis Data', 'IMK', 'Riset Operasi', 'Sistem Operasi'];

// Proses tombol gabung / keluar grup
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $grup_id = (int) ($_POST['grup_id'] ?? 0);

    if (post('aksi') === 'kirim') {
        $teks = post('teks');
        if ($teks === '' || mb_strlen($teks) > 150) {
            flash_set('error', 'Tulisan wajib diisi, maksimal 150 karakter.');
        } else {
            execute('INSERT INTO post (user_id, judul, isi, kategori) VALUES (?, ?, ?, ?)', [$me['id'], $teks, $teks, 'Umum']);
            flash_set('success', 'Diskusi terkirim.');
        }
    } elseif (query_one('SELECT id FROM grup WHERE id = ?', [$grup_id]) === null) {
        flash_set('error', 'Grup tidak ditemukan.');
    } elseif (post('aksi') === 'gabung') {
        execute('INSERT IGNORE INTO anggota_grup (grup_id, user_id) VALUES (?, ?)', [$grup_id, $me['id']]);
        flash_set('success', 'Kamu sudah bergabung.');
    } elseif (post('aksi') === 'keluar') {
        execute('DELETE FROM anggota_grup WHERE grup_id = ? AND user_id = ?', [$grup_id, $me['id']]);
        flash_set('success', 'Kamu sudah keluar dari grup.');
    }
    redirect($halaman);
}

// Filter kategori dari alamat, contoh: ?kategori=Umum
$kategori = $_GET['kategori'] ?? '';
if (!in_array($kategori, $kategori_list, true)) {
    $kategori = '';
}

$sql = 'SELECT p.id, p.judul, p.kategori, u.nama,
               TIMESTAMPDIFF(MINUTE, p.created_at, NOW()) AS menit,
               (SELECT COUNT(*) FROM balasan b WHERE b.post_id = p.id) AS jumlah_balasan
        FROM post p
        JOIN users u ON u.id = p.user_id';

$sc_daftar = query_all(
    $sql . ($kategori !== '' ? ' WHERE p.kategori = ?' : '') . ' ORDER BY p.created_at DESC, p.id DESC',
    $kategori !== '' ? [$kategori] : []
);

// Tampilkan 3 diskusi terbaru, kecuali diminta semua
$sc_total  = count($sc_daftar);
$sc_tampil = array_slice($sc_daftar, 0, 3);

// Tiga diskusi dengan balasan terbanyak (dari semua kategori)
$sc_populer = query_all($sql . ' ORDER BY jumlah_balasan DESC, p.created_at DESC LIMIT 3');

// Ambil grup, jumlah anggota, dan status keanggotaan pengguna ini
$sc_cari = trim((string) ($_GET['cari'] ?? ''));
$sc_grup = query_all(
    'SELECT g.id, g.nama,
            (SELECT COUNT(*) FROM anggota_grup a WHERE a.grup_id = g.id) AS jumlah,
            (SELECT COUNT(*) FROM anggota_grup a WHERE a.grup_id = g.id AND a.user_id = ?) AS sudah
     FROM grup g
     WHERE g.nama LIKE ?
     ORDER BY g.nama',
    [$me['id'], '%' . $sc_cari . '%']
);

function sc_waktu($m) {
    if ($m < 60) return max(0, $m) . ' menit lalu';
    if ($m < 1440) return intdiv($m, 60) . ' jam lalu';
    if ($m < 2880) return 'Kemarin';
    return intdiv($m, 1440) . ' hari lalu';
}
function sc_inisial($nama) {
    $k = preg_split('/\s+/', trim($nama));
    return mb_strtoupper(mb_substr($k[0], 0, 1) . mb_substr($k[1] ?? '', 0, 1));
}

$page_title = 'Student Community';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('mahasiswa/community/community.css')) ?>">
<div class="sc">
<div class="sc-head">
  <div><h2>Student Community</h2><p>Forum diskusi dan kelompok belajar</p></div>
  <a class="sc-btn" style="color:#fff" href="<?= e(url('mahasiswa/community/diskusi_buat.php')) ?>">Buat diskusi</a>
</div>
<div class="sc-jump">Lompat ke: <a href="#forum">Forum</a> <a href="#grup">Grup belajar</a> <a href="#populer">Diskusi populer</a></div>

<section class="sc-box" id="forum">
  <h3>Forum</h3>
  <form method="post" class="sc-quick">
    <?= csrf_field() ?>
    <input name="teks" maxlength="150" placeholder="Tulis sesuatu..." required>
    <button type="submit" class="sc-btn" name="aksi" value="kirim">Kirim</button>
  </form>
  <?php if ($kategori !== ''): ?><a href="<?= e(url($halaman)) ?>">Tampilkan semua kategori</a><?php endif; ?>
  <?php foreach ($sc_tampil as $d): ?>
    <div class="sc-item">
      <div class="sc-who"><div class="sc-ava"><?= e(sc_inisial($d['nama'])) ?></div><?= e($d['nama']) ?> · <?= e(sc_waktu((int) $d['menit'])) ?></div>
      <div class="sc-title"><?= e($d['judul']) ?></div>
      <div class="sc-foot">
        <a class="sc-badge" href="<?= e(url($halaman . '?kategori=' . urlencode((string) $d['kategori']))) ?>"><?= e($d['kategori']) ?></a>
        <span><?= (int) $d['jumlah_balasan'] ?> balasan</span>
        <a href="<?= e(url('mahasiswa/community/diskusi.php?id=' . (int) $d['id'])) ?>">Balas</a>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if ($sc_total > 3): ?>
    <p style="text-align:center"><a href="<?= e(url('mahasiswa/community/forum.php')) ?>">Lihat semua forum (<?= $sc_total ?>)</a></p>
  <?php endif; ?>
  <?php if (!$sc_daftar): ?><p>Belum ada diskusi.</p><?php endif; ?>
</section>

<section class="sc-box" id="grup">
  <div class="sc-head"><h3>Grup belajar</h3><a href="<?= e(url('mahasiswa/community/grup_buat.php')) ?>">+ Buat grup</a></div>
  <form method="get" action="#grup" class="sc-quick">
    <input name="cari" value="<?= e($sc_cari) ?>" placeholder="Cari grup belajar...">
    <button type="submit" class="sc-btn">Cari</button>
  </form>
  <?php if ($sc_cari !== ''): ?><p><a href="<?= e(url($halaman)) ?>#grup">Tampilkan semua grup</a></p><?php endif; ?>
  <div class="sc-groups">
  <?php foreach ($sc_cari !== '' ? $sc_grup : array_slice($sc_grup, 0, 3) as $g): ?>
    <div class="sc-item">
      <strong><a href="<?= e(url('mahasiswa/community/grup_lihat.php?id=' . (int) $g['id'])) ?>"><?= e($g['nama']) ?></a></strong>
      <?= $g['sudah'] ? 'Sudah bergabung' : (int) $g['jumlah'] . ' anggota' ?>
      <form method="post" <?php if ($g['sudah']): ?>onsubmit="return confirm('Keluar dari grup ini?')"<?php endif; ?>>
        <?= csrf_field() ?>
        <input type="hidden" name="grup_id" value="<?= (int) $g['id'] ?>">
        <button type="submit" name="aksi" class="sc-btn <?= $g['sudah'] ? 'sc-joined' : '' ?>" value="<?= $g['sudah'] ? 'keluar' : 'gabung' ?>"><?= $g['sudah'] ? 'Terdaftar' : 'Gabung kelompok' ?></button>
            </form>
      <a href="<?= e(url('mahasiswa/community/lapor.php?jenis=grup&id=' . (int) $g['id'])) ?>" style="display:block;text-align:center;margin-top:6px">Laporkan</a>
    </div>
  <?php endforeach; ?>
  </div>
  <p style="text-align:center"><a href="<?= e(url('mahasiswa/community/grup_semua.php')) ?>">Lihat semua grup belajar</a></p>
  <?php if (!$sc_grup): ?><p><?= $sc_cari !== '' ? 'Grup tidak ditemukan.' : 'Belum ada grup.' ?></p><?php endif; ?>
</section>

<section class="sc-box" id="populer">
  <h3>Diskusi populer</h3>
  <?php foreach ($sc_populer as $i => $p): ?>
    <div class="sc-item sc-row">
      <div class="sc-no"><?= $i + 1 ?></div>
      <a href="<?= e(url('mahasiswa/community/diskusi.php?id=' . (int) $p['id'])) ?>"><?= e($p['judul']) ?></a>
      <?= (int) $p['jumlah_balasan'] ?> balasan
    </div>
  <?php endforeach; ?>
</section>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>