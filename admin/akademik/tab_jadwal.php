<?php
defined('UG_AK_ADMIN') || exit;

/** Cari jadwal lain yang bentrok (ruang yang sama atau dosen yang sama) pada periode kelas yang sama. */
function ak_cari_bentrok_jadwal(int $kelas_id, string $hari, string $mulai, string $selesai, string $ruang, int $abaikan_id): ?string
{
    $info = query_one('SELECT tahun_ajaran, semester, dosen_id FROM kelas WHERE id = ?', [$kelas_id]);
    if (!$info) {
        return null;
    }
    $baris = query_all(
        "SELECT j.ruang, k.kode_kelas, k.dosen_id, j.jam_mulai, j.jam_selesai
         FROM jadwal j JOIN kelas k ON k.id = j.kelas_id
         WHERE j.hari = ? AND j.jam_mulai < ? AND j.jam_selesai > ? AND j.id <> ?
           AND k.tahun_ajaran = ? AND k.semester = ?",
        [$hari, $selesai, $mulai, $abaikan_id, $info['tahun_ajaran'], $info['semester']]
    );
    foreach ($baris as $b) {
        $waktu = ak_jam($b['jam_mulai']) . '-' . ak_jam($b['jam_selesai']);
        if ($ruang !== '' && strcasecmp((string) $b['ruang'], $ruang) === 0) {
            return 'Ruang ' . $ruang . ' sudah dipakai kelas ' . $b['kode_kelas'] . ' pada ' . $hari . ' ' . $waktu . '.';
        }
        if ((int) $b['dosen_id'] === (int) $info['dosen_id']) {
            return 'Dosen pengampu sudah mengajar kelas ' . $b['kode_kelas'] . ' pada ' . $hari . ' ' . $waktu . '.';
        }
    }
    return null;
}

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');
    $id = (int) post('id');

    if ($aksi === 'hapus') {
        execute('DELETE FROM jadwal WHERE id = ?', [$id]);
        ak_berhasil('Jadwal dihapus.', 'jadwal');
    }

    if ($aksi === 'simpan') {
        $kelas_id = (int) post('kelas_id');
        $hari = post('hari');
        $mulai = post('jam_mulai');
        $selesai = post('jam_selesai');
        $ruang = post('ruang');
        $balik = $id ? ['edit' => $id] : [];

        if (!query_one('SELECT id FROM kelas WHERE id = ?', [$kelas_id])) {
            ak_gagal('Pilih kelas yang valid.', 'jadwal', $balik);
        }
        if (!in_array($hari, AK_HARI, true)) {
            ak_gagal('Pilih hari kuliah (Senin sampai Sabtu).', 'jadwal', $balik);
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $mulai) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $selesai)) {
            ak_gagal('Format jam tidak valid.', 'jadwal', $balik);
        }
        if ($mulai >= $selesai) {
            ak_gagal('Jam selesai harus setelah jam mulai.', 'jadwal', $balik);
        }
        if (mb_strlen($ruang) > 50) {
            ak_gagal('Nama ruang maksimal 50 karakter.', 'jadwal', $balik);
        }
        $bentrok = ak_cari_bentrok_jadwal($kelas_id, $hari, $mulai . ':00', $selesai . ':00', $ruang, $id);
        if ($bentrok) {
            ak_gagal('Jadwal bentrok. ' . $bentrok, 'jadwal', $balik);
        }
        if ($id) {
            execute('UPDATE jadwal SET kelas_id = ?, hari = ?, jam_mulai = ?, jam_selesai = ?, ruang = ? WHERE id = ?', [$kelas_id, $hari, $mulai, $selesai, $ruang ?: null, $id]);
            ak_berhasil('Jadwal diperbarui.', 'jadwal');
        }
        execute('INSERT INTO jadwal (kelas_id, hari, jam_mulai, jam_selesai, ruang) VALUES (?, ?, ?, ?, ?)', [$kelas_id, $hari, $mulai, $selesai, $ruang ?: null]);
        ak_berhasil('Jadwal ditambahkan.', 'jadwal');
    }
    redirect(ak_alamat('jadwal'));
}

// ---------- Data ----------
$edit = [];
if (isset($_GET['edit'])) {
    $edit = query_one('SELECT * FROM jadwal WHERE id = ?', [(int) $_GET['edit']]) ?? [];
    if ($edit) {
        $edit['jam_mulai'] = substr($edit['jam_mulai'], 0, 5);
        $edit['jam_selesai'] = substr($edit['jam_selesai'], 0, 5);
    }
}
$daftar_kelas = query_all(
    "SELECT k.id, k.kode_kelas, k.tahun_ajaran, k.semester, mk.nama AS matkul
     FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), k.kode_kelas"
);
$saring = (int) ($_GET['kelas_id'] ?? 0);
$daftar = query_all(
    "SELECT j.*, k.kode_kelas, k.tahun_ajaran, k.semester, mk.nama AS matkul, d.nama AS dosen
     FROM jadwal j JOIN kelas k ON k.id = j.kelas_id JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id JOIN users d ON d.id = k.dosen_id
     WHERE (? = 0 OR j.kelas_id = ?)
     ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), FIELD(j.hari, 'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai LIMIT 300",
    [$saring, $saring]
);

$page_title = 'Kelola Akademik';
require __DIR__ . '/../../includes/header.php';
ak_admin_nav('jadwal');
?>
<div class="card">
  <h3><?= $edit ? 'Ubah jadwal' : 'Tambah jadwal' ?></h3>
  <form method="post" action="<?= e(url(ak_alamat('jadwal'))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="ak-form-baris">
      <label>Kelas
        <select name="kelas_id" required>
          <option value="">Pilih...</option>
          <?php foreach ($daftar_kelas as $k): ?><option value="<?= (int) $k['id'] ?>"<?= ak_sel($k['id'], ak_mentah('kelas_id', $edit, (string) $saring)) ?>><?= e($k['kode_kelas'] . ' - ' . $k['matkul'] . ' (' . ak_periode_label($k['tahun_ajaran'], $k['semester']) . ')') ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Hari
        <select name="hari" required>
          <?php foreach (AK_HARI as $h): ?><option<?= ak_sel($h, ak_mentah('hari', $edit)) ?>><?= $h ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Jam mulai <input type="time" name="jam_mulai" required value="<?= ak_f('jam_mulai', $edit, '08:00') ?>"></label>
      <label>Jam selesai <input type="time" name="jam_selesai" required value="<?= ak_f('jam_selesai', $edit, '10:30') ?>"></label>
      <label>Ruang <input name="ruang" maxlength="50" value="<?= ak_f('ruang', $edit) ?>" placeholder="R.4.1.1"></label>
    </div>
    <p class="ak-redup ak-kecil">Sistem menolak jadwal yang memakai ruang yang sama atau dosen yang sama pada jam yang beririsan.</p>
    <div class="ak-form-aksi">
      <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
      <?php if ($edit): ?><a class="btn btn-garis" href="<?= e(url(ak_alamat('jadwal'))) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>
<?php old_clear(); ?>

<div class="card">
  <h3>Daftar jadwal (<?= count($daftar) ?>)</h3>
  <form method="get" class="ak-saring">
    <input type="hidden" name="tab" value="jadwal">
    <label>Tampilkan kelas
      <select name="kelas_id">
        <option value="0">Semua kelas</option>
        <?php foreach ($daftar_kelas as $k): ?><option value="<?= (int) $k['id'] ?>"<?= ak_sel($k['id'], $saring) ?>><?= e($k['kode_kelas']) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="btn-kecil">Terapkan</button>
  </form>
  <?php if (!$daftar): ?><div class="ak-kosong">Belum ada jadwal.</div><?php else: ?>
  <table>
    <tr><th>Hari</th><th>Jam</th><th>Kelas</th><th>Mata kuliah</th><th>Dosen</th><th>Ruang</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
      <tr>
        <td><?= e($r['hari']) ?></td>
        <td><?= e(ak_jam($r['jam_mulai'])) ?> – <?= e(ak_jam($r['jam_selesai'])) ?></td>
        <td><?= e($r['kode_kelas']) ?></td>
        <td><?= e($r['matkul']) ?><br><small class="ak-redup"><?= e(ak_periode_label($r['tahun_ajaran'], $r['semester'])) ?></small></td>
        <td><?= e($r['dosen']) ?></td>
        <td><?= e($r['ruang'] ?? '-') ?></td>
        <td class="ak-tabel-aksi">
          <a class="btn btn-kecil btn-muda" href="<?= e(url(ak_alamat('jadwal', ['edit' => $r['id']]))) ?>">Ubah</a>
          <form method="post" action="<?= e(url(ak_alamat('jadwal'))) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn-kecil btn-danger" type="submit" onclick="return confirm('Hapus jadwal ini?')">Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
