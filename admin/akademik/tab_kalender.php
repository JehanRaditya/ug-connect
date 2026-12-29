<?php
defined('UG_AK_ADMIN') || exit;

$tipe_label = ['uts' => 'UTS', 'uas' => 'UAS', 'libur' => 'Libur', 'kegiatan' => 'Kegiatan', 'lainnya' => 'Lainnya'];

/** Tanggal YYYY-MM-DD yang benar-benar ada di kalender. */
function ak_tanggal_valid(string $t): bool
{
    $d = DateTimeImmutable::createFromFormat('Y-m-d', $t);
    return $d && $d->format('Y-m-d') === $t && (int) $d->format('Y') >= 2000 && (int) $d->format('Y') <= 2100;
}

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');
    $id = (int) post('id');

    if ($aksi === 'hapus') {
        execute('DELETE FROM kalender_akademik WHERE id = ?', [$id]);
        ak_berhasil('Kegiatan dihapus dari kalender.', 'kalender');
    }

    if ($aksi === 'simpan') {
        $judul = post('judul');
        $deskripsi = post('deskripsi');
        $mulai = post('tanggal_mulai');
        $selesai = post('tanggal_selesai');
        $tipe = post('tipe');
        $ta = post('tahun_ajaran');
        $balik = $id ? ['edit' => $id] : [];

        if ($judul === '' || mb_strlen($judul) > 150) {
            ak_gagal('Judul kegiatan wajib diisi (maksimal 150 karakter).', 'kalender', $balik);
        }
        if (!ak_tanggal_valid($mulai)) {
            ak_gagal('Tanggal mulai tidak valid.', 'kalender', $balik);
        }
        if ($selesai !== '' && (!ak_tanggal_valid($selesai) || $selesai < $mulai)) {
            ak_gagal('Tanggal selesai harus valid dan tidak sebelum tanggal mulai.', 'kalender', $balik);
        }
        if (!isset($tipe_label[$tipe])) {
            ak_gagal('Pilih jenis kegiatan yang valid.', 'kalender', $balik);
        }
        if (!ak_valid_tahun_ajaran($ta)) {
            ak_gagal('Tahun ajaran harus berbentuk 2026/2027.', 'kalender', $balik);
        }
        $nilai = [$judul, $deskripsi ?: null, $mulai, $selesai ?: null, $tipe, $ta];
        if ($id) {
            execute('UPDATE kalender_akademik SET judul = ?, deskripsi = ?, tanggal_mulai = ?, tanggal_selesai = ?, tipe = ?, tahun_ajaran = ? WHERE id = ?', [...$nilai, $id]);
            ak_berhasil('Kegiatan diperbarui.', 'kalender');
        }
        execute('INSERT INTO kalender_akademik (judul, deskripsi, tanggal_mulai, tanggal_selesai, tipe, tahun_ajaran) VALUES (?, ?, ?, ?, ?, ?)', $nilai);
        ak_berhasil('Kegiatan ditambahkan ke kalender.', 'kalender');
    }
    redirect(ak_alamat('kalender'));
}

// ---------- Data ----------
$edit = [];
if (isset($_GET['edit'])) {
    $edit = query_one('SELECT * FROM kalender_akademik WHERE id = ?', [(int) $_GET['edit']]) ?? [];
}
$p_bawaan = ak_periode_sekarang();
$daftar = query_all('SELECT * FROM kalender_akademik ORDER BY tahun_ajaran DESC, tanggal_mulai, id LIMIT 300');

$page_title = 'Kelola Akademik';
require __DIR__ . '/../../includes/header.php';
ak_admin_nav('kalender');
?>
<div class="card">
  <h3><?= $edit ? 'Ubah kegiatan' : 'Tambah kegiatan kalender' ?></h3>
  <form method="post" action="<?= e(url(ak_alamat('kalender'))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="ak-form-baris">
      <label>Judul <input name="judul" maxlength="150" required value="<?= ak_f('judul', $edit) ?>" placeholder="Ujian Tengah Semester"></label>
      <label>Jenis
        <select name="tipe"><?php foreach ($tipe_label as $k => $v): ?><option value="<?= e($k) ?>"<?= ak_sel($k, ak_mentah('tipe', $edit, 'kegiatan')) ?>><?= e($v) ?></option><?php endforeach; ?></select>
      </label>
      <label>Tanggal mulai <input type="date" name="tanggal_mulai" required value="<?= ak_f('tanggal_mulai', $edit) ?>"></label>
      <label>Tanggal selesai (opsional) <input type="date" name="tanggal_selesai" value="<?= ak_f('tanggal_selesai', $edit) ?>"></label>
      <label>Tahun ajaran <input name="tahun_ajaran" required pattern="\d{4}/\d{4}" value="<?= ak_f('tahun_ajaran', $edit, $p_bawaan['tahun_ajaran']) ?>"></label>
    </div>
    <label>Keterangan <textarea name="deskripsi" rows="2"><?= ak_f('deskripsi', $edit) ?></textarea></label>
    <div class="ak-form-aksi">
      <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
      <?php if ($edit): ?><a class="btn btn-garis" href="<?= e(url(ak_alamat('kalender'))) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>
<?php old_clear(); ?>

<div class="card">
  <h3>Kalender akademik (<?= count($daftar) ?>)</h3>
  <?php if (!$daftar): ?><div class="ak-kosong">Belum ada kegiatan.</div><?php else: ?>
  <table>
    <tr><th>Tanggal</th><th>Kegiatan</th><th>Jenis</th><th>Tahun ajaran</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
      <tr>
        <td><?= e(ak_rentang_tanggal($r['tanggal_mulai'], $r['tanggal_selesai'])) ?></td>
        <td><?= e($r['judul']) ?><?= $r['deskripsi'] ? '<br><small class="ak-redup">' . e($r['deskripsi']) . '</small>' : '' ?></td>
        <td><span class="badge"><?= e($tipe_label[$r['tipe']] ?? $r['tipe']) ?></span></td>
        <td><?= e($r['tahun_ajaran']) ?></td>
        <td class="ak-tabel-aksi">
          <a class="btn btn-kecil btn-muda" href="<?= e(url(ak_alamat('kalender', ['edit' => $r['id']]))) ?>">Ubah</a>
          <form method="post" action="<?= e(url(ak_alamat('kalender'))) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn-kecil btn-danger" type="submit" onclick="return confirm('Hapus kegiatan ini?')">Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
