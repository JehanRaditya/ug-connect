<?php
// Presensi dosen (nomor 3, opsional): buat pertemuan, isi kehadiran mahasiswa, lihat rekap per kelas.
// Dosen hanya bisa membuka kelas yang dia ampu. Butuh database/migration_presensi.sql.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/presensi_helpers.php';

$dosen = require_role('dosen');
$did = (int) $dosen['id'];
$self = 'dosen/presensi/main.php';

function pr_alamat(array $param = []): string
{
    global $self;
    return $self . ($param ? '?' . http_build_query($param) : '');
}
function pr_gagal(string $pesan, array $param = []): never
{
    flash_set('error', $pesan);
    redirect(pr_alamat($param));
}
function pr_berhasil(string $pesan, array $param = []): never
{
    flash_set('success', $pesan);
    redirect(pr_alamat($param));
}

$page_title = 'Presensi';

if (!pr_tabel_ada()) {
    require __DIR__ . '/../../includes/header.php';
    echo '<link rel="stylesheet" href="' . e(url('assets/akademik.css')) . '">';
    echo '<div class="card"><h2>Presensi</h2><p class="ak-redup">Tabel presensi belum dibuat. Minta nomor 2 menjalankan <code>database/migration_presensi.sql</code>.</p></div>';
    require __DIR__ . '/../../includes/footer.php';
    exit;
}

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');

    if ($aksi === 'tambah') {
        $kelas_id = (int) post('kelas_id');
        if (!pr_kelas_milik($kelas_id, $did)) {
            pr_gagal('Kelas tidak ditemukan.');
        }
        $tanggal = post('tanggal');
        $topik = post('topik');
        if (!pr_tanggal_valid($tanggal)) {
            pr_gagal('Tanggal pertemuan tidak valid.', ['kelas_id' => $kelas_id]);
        }
        if (mb_strlen($topik) > 200) {
            pr_gagal('Topik maksimal 200 karakter.', ['kelas_id' => $kelas_id]);
        }
        $terakhir = (int) (query_one('SELECT MAX(pertemuan_ke) AS m FROM presensi WHERE kelas_id = ?', [$kelas_id])['m'] ?? 0);
        if ($terakhir >= PR_MAKS_PERTEMUAN) {
            pr_gagal('Jumlah pertemuan sudah mencapai ' . PR_MAKS_PERTEMUAN . '.', ['kelas_id' => $kelas_id]);
        }
        if (query_one('SELECT id FROM presensi WHERE kelas_id = ? AND tanggal = ?', [$kelas_id, $tanggal])) {
            pr_gagal('Sudah ada pertemuan pada tanggal itu.', ['kelas_id' => $kelas_id]);
        }
        execute(
            'INSERT INTO presensi (kelas_id, pertemuan_ke, tanggal, topik, dibuat_oleh) VALUES (?, ?, ?, ?, ?)',
            [$kelas_id, $terakhir + 1, $tanggal, $topik !== '' ? $topik : null, $did]
        );
        pr_berhasil('Pertemuan ke-' . ($terakhir + 1) . ' dibuat. Silakan isi kehadiran.', ['kelas_id' => $kelas_id, 'pertemuan' => last_id()]);
    }

    // Aksi berikut bekerja pada satu pertemuan milik kelas yang diampu dosen ini.
    $pid = (int) post('presensi_id');
    $pert = query_one(
        'SELECT p.id, p.kelas_id, p.pertemuan_ke FROM presensi p JOIN kelas k ON k.id = p.kelas_id WHERE p.id = ? AND k.dosen_id = ?',
        [$pid, $did]
    );
    if (!$pert) {
        pr_gagal('Pertemuan tidak ditemukan.');
    }
    $kelas_id = (int) $pert['kelas_id'];

    if ($aksi === 'hapus') {
        $terakhir = (int) query_one('SELECT MAX(pertemuan_ke) AS m FROM presensi WHERE kelas_id = ?', [$kelas_id])['m'];
        if ((int) $pert['pertemuan_ke'] !== $terakhir) {
            pr_gagal('Hanya pertemuan terakhir yang boleh dihapus.', ['kelas_id' => $kelas_id]);
        }
        execute('DELETE FROM presensi WHERE id = ?', [$pid]);
        pr_berhasil('Pertemuan ke-' . $pert['pertemuan_ke'] . ' dihapus.', ['kelas_id' => $kelas_id]);
    }

    if ($aksi === 'simpan') {
        $status = (array) ($_POST['status'] ?? []);
        $catatan = (array) ($_POST['catatan'] ?? []);
        $peserta = pr_peserta($kelas_id);
        try {
            db()->beginTransaction();
            foreach ($peserta as $p) {
                $mid = (int) $p['id'];
                $s = (string) ($status[$mid] ?? '');
                if (!isset(PR_STATUS[$s])) {
                    throw new RuntimeException('Status kehadiran ' . $p['nama'] . ' belum dipilih.');
                }
                $c = trim((string) ($catatan[$mid] ?? ''));
                if (mb_strlen($c) > 200) {
                    throw new RuntimeException('Catatan ' . $p['nama'] . ' maksimal 200 karakter.');
                }
                execute(
                    'INSERT INTO presensi_detail (presensi_id, mahasiswa_id, status, catatan) VALUES (?, ?, ?, ?)
                     ON DUPLICATE KEY UPDATE status = VALUES(status), catatan = VALUES(catatan)',
                    [$pid, $mid, $s, $c !== '' ? $c : null]
                );
            }
            db()->commit();
        } catch (RuntimeException $ex) {
            db()->rollBack();
            pr_gagal($ex->getMessage(), ['kelas_id' => $kelas_id, 'pertemuan' => $pid]);
        }
        pr_berhasil('Kehadiran pertemuan ke-' . $pert['pertemuan_ke'] . ' disimpan.', ['kelas_id' => $kelas_id]);
    }
    pr_gagal('Aksi tidak dikenal.');
}

// ---------- Tampilan ----------
$kini = ak_sekarang();
$kelas_id = (int) ($_GET['kelas_id'] ?? 0);
$daftar = pr_kelas_dosen($did);
$kls = $kelas_id ? pr_kelas_milik($kelas_id, $did) : null;
if ($kelas_id && !$kls) {
    http_response_code(404);
}
$pertemuan_id = (int) ($_GET['pertemuan'] ?? 0);
$pert_aktif = null;
if ($kls && $pertemuan_id) {
    $pert_aktif = query_one('SELECT * FROM presensi WHERE id = ? AND kelas_id = ?', [$pertemuan_id, $kelas_id]);
}

require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/akademik.css')) ?>">
<div class="ak-judul">
  <div><h2>Presensi</h2><p>Catat kehadiran mahasiswa pada tiap pertemuan kuliah</p></div>
  <?php if ($kls): ?><a class="btn-kecil btn-muda" href="<?= e(url($self)) ?>" style="text-decoration:none">Semua kelas</a><?php endif; ?>
</div>

<?php if (!$kls): ?>
<div class="card">
  <h3>Kelas yang saya ampu</h3>
  <?php if ($kelas_id): ?><p class="ak-peringatan">Kelas tidak ditemukan atau bukan kelas Anda.</p><?php endif; ?>
  <?php if (!$daftar): ?><div class="ak-kosong">Anda belum mengampu kelas.</div><?php else: ?>
  <table>
    <tr><th>Kelas</th><th>Mata kuliah</th><th>Periode</th><th>Peserta</th><th>Pertemuan</th><th></th></tr>
    <?php foreach ($daftar as $k): ?>
    <tr>
      <td><?= e($k['kode_kelas']) ?></td><td><?= e($k['matkul']) ?></td>
      <td><?= e(ak_periode_label($k['tahun_ajaran'], $k['semester'])) ?></td>
      <td><?= (int) $k['peserta'] ?></td><td><?= (int) $k['pertemuan'] ?> / <?= PR_MAKS_PERTEMUAN ?></td>
      <td><a class="btn-kecil" style="text-decoration:none" href="<?= e(url(pr_alamat(['kelas_id' => $k['id']]))) ?>">Buka</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>

<?php elseif ($pert_aktif): ?>
<?php
  $peserta = pr_peserta($kelas_id);
  $tersimpan = [];
  foreach (query_all('SELECT mahasiswa_id, status, catatan FROM presensi_detail WHERE presensi_id = ?', [$pert_aktif['id']]) as $r) {
      $tersimpan[(int) $r['mahasiswa_id']] = $r;
  }
?>
<div class="card">
  <h3>Pertemuan ke-<?= (int) $pert_aktif['pertemuan_ke'] ?> &middot; <?= e($kls['kode_kelas'] . ' ' . $kls['matkul']) ?></h3>
  <p class="ak-redup ak-kecil"><?= e(ak_nama_hari($pert_aktif['tanggal']) . ', ' . ak_dt($pert_aktif['tanggal'])->format('d-m-Y')) ?><?= $pert_aktif['topik'] ? ' &middot; ' . e($pert_aktif['topik']) : '' ?></p>
  <?php if (!$peserta): ?><div class="ak-kosong">Belum ada mahasiswa di kelas ini.</div><?php else: ?>
  <form method="post" action="<?= e(url($self)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="presensi_id" value="<?= (int) $pert_aktif['id'] ?>">
    <table>
      <tr><th>Mahasiswa</th><th>NPM</th><th>Status</th><th>Catatan</th></tr>
      <?php foreach ($peserta as $p): $mid = (int) $p['id']; $sekarang_status = $tersimpan[$mid]['status'] ?? 'hadir'; ?>
      <tr>
        <td><?= e($p['nama']) ?></td><td><?= e($p['nim_nip'] ?? '-') ?></td>
        <td>
          <select name="status[<?= $mid ?>]" aria-label="Status <?= e($p['nama']) ?>">
            <?php foreach (PR_STATUS as $kode => $nama): ?><option value="<?= e($kode) ?>"<?= $sekarang_status === $kode ? ' selected' : '' ?>><?= e($nama) ?></option><?php endforeach; ?>
          </select>
        </td>
        <td><input type="text" maxlength="200" name="catatan[<?= $mid ?>]" value="<?= e($tersimpan[$mid]['catatan'] ?? '') ?>" aria-label="Catatan <?= e($p['nama']) ?>"></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <p class="ak-redup ak-kecil">Status awal "Hadir"; ubah bagi yang izin, sakit, atau alpa lalu simpan.</p>
    <button type="submit">Simpan kehadiran</button>
  </form>
  <?php endif; ?>
</div>

<?php else: ?>
<?php
  $semua = pr_pertemuan($kelas_id);
  $rekap = pr_rekap_kelas($kelas_id);
  $terakhir_ke = $semua ? (int) end($semua)['pertemuan_ke'] : 0;
?>
<div class="card">
  <h3><?= e($kls['kode_kelas'] . ' - ' . $kls['matkul']) ?> <span class="badge"><?= e(ak_periode_label($kls['tahun_ajaran'], $kls['semester'])) ?></span></h3>
  <h4>Pertemuan (<?= count($semua) ?> / <?= PR_MAKS_PERTEMUAN ?>)</h4>
  <?php if (!$semua): ?><div class="ak-kosong">Belum ada pertemuan. Tambahkan di bawah.</div><?php else: ?>
  <table>
    <tr><th>Ke</th><th>Tanggal</th><th>Topik</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th><th></th></tr>
    <?php foreach ($semua as $s): ?>
    <tr>
      <td><?= (int) $s['pertemuan_ke'] ?></td>
      <td><?= e(ak_nama_hari($s['tanggal']) . ', ' . ak_dt($s['tanggal'])->format('d-m-Y')) ?></td>
      <td><?= e($s['topik'] ?? '-') ?></td>
      <?php if ((int) $s['terisi'] === 0): ?>
        <td colspan="4"><span class="badge ak-badge-abu">Belum diisi</span></td>
      <?php else: ?>
        <td><?= (int) $s['hadir'] ?></td><td><?= (int) $s['izin'] ?></td><td><?= (int) $s['sakit'] ?></td><td><?= (int) $s['alpa'] ?></td>
      <?php endif; ?>
      <td>
        <a class="btn-kecil" style="text-decoration:none" href="<?= e(url(pr_alamat(['kelas_id' => $kelas_id, 'pertemuan' => $s['id']]))) ?>">Isi / ubah</a>
        <?php if ((int) $s['pertemuan_ke'] === $terakhir_ke): ?>
        <form method="post" action="<?= e(url($self)) ?>" style="display:inline"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="presensi_id" value="<?= (int) $s['id'] ?>"><button class="btn-kecil btn-garis" type="submit">Hapus</button></form>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>

  <?php if (count($semua) < PR_MAKS_PERTEMUAN): ?>
  <form method="post" action="<?= e(url($self)) ?>" class="ak-saring">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <input type="hidden" name="kelas_id" value="<?= (int) $kelas_id ?>">
    <label>Tanggal <input type="date" name="tanggal" value="<?= e($kini->format('Y-m-d')) ?>" required></label>
    <label>Topik (opsional) <input type="text" name="topik" maxlength="200"></label>
    <button type="submit">Tambah pertemuan ke-<?= $terakhir_ke + 1 ?></button>
  </form>
  <?php endif; ?>
</div>

<div class="card">
  <h3>Rekap kehadiran</h3>
  <p class="ak-redup ak-kecil">Persen = jumlah hadir dibagi jumlah pertemuan yang sudah dibuat. Izin dan sakit tidak dihitung hadir. Batas minimal <?= PR_BATAS_HADIR ?>%.</p>
  <?php if (!$rekap): ?><div class="ak-kosong">Belum ada mahasiswa di kelas ini.</div><?php else: ?>
  <table>
    <tr><th>Mahasiswa</th><th>NPM</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th><th>Kehadiran</th></tr>
    <?php foreach ($rekap as $r): ?>
    <tr>
      <td><?= e($r['nama']) ?></td><td><?= e($r['nim_nip'] ?? '-') ?></td>
      <td><?= (int) $r['hadir'] ?></td><td><?= (int) $r['izin'] ?></td><td><?= (int) $r['sakit'] ?></td><td><?= (int) $r['alpa'] ?></td>
      <td><span class="badge <?= $r['persen'] === null ? 'ak-badge-abu' : ($r['rendah'] ? 'ak-badge-merah' : 'ak-badge-hijau') ?>"><?= e(pr_persen_teks($r['persen'])) ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
