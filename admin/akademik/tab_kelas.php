<?php
defined('UG_AK_ADMIN') || exit;

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');
    $id = (int) post('id');

    if ($aksi === 'hapus') {
        $pakai = query_one(
            'SELECT (SELECT COUNT(*) FROM krs WHERE kelas_id = ?) + (SELECT COUNT(*) FROM materi WHERE kelas_id = ?) + (SELECT COUNT(*) FROM tugas WHERE kelas_id = ?) AS n',
            [$id, $id, $id]
        );
        if ((int) $pakai['n'] > 0) {
            ak_gagal('Kelas tidak bisa dihapus karena sudah punya KRS, materi, atau tugas.', 'kelas');
        }
        execute('DELETE FROM kelas WHERE id = ?', [$id]);
        ak_berhasil('Kelas dihapus.', 'kelas');
    }

    if ($aksi === 'simpan') {
        $kode = strtoupper(post('kode_kelas'));
        $mk = (int) post('mata_kuliah_id');
        $dosen = (int) post('dosen_id');
        $ta = post('tahun_ajaran');
        $smt = post('semester');
        $kap = (int) post('kapasitas');
        $balik = $id ? ['edit' => $id] : [];

        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
            ak_gagal('Kode kelas wajib 2-20 karakter: huruf, angka, atau tanda hubung.', 'kelas', $balik);
        }
        if (!query_one('SELECT id FROM mata_kuliah WHERE id = ?', [$mk])) {
            ak_gagal('Pilih mata kuliah yang valid.', 'kelas', $balik);
        }
        if (!query_one("SELECT id FROM users WHERE id = ? AND role = 'dosen' AND status = 'aktif'", [$dosen])) {
            ak_gagal('Pilih dosen pengampu yang valid.', 'kelas', $balik);
        }
        if (!ak_valid_tahun_ajaran($ta)) {
            ak_gagal('Tahun ajaran harus berbentuk 2026/2027 (tahun kedua = tahun pertama + 1).', 'kelas', $balik);
        }
        if (!in_array($smt, ['ganjil', 'genap'], true)) {
            ak_gagal('Semester harus ganjil atau genap.', 'kelas', $balik);
        }
        if ($kap < 1 || $kap > 500) {
            ak_gagal('Kapasitas harus antara 1 dan 500.', 'kelas', $balik);
        }
        try {
            if ($id) {
                $jml = query_one("SELECT COUNT(*) AS n FROM krs WHERE kelas_id = ? AND status = 'aktif'", [$id]);
                if ($kap < (int) $jml['n']) {
                    ak_gagal('Kapasitas tidak boleh lebih kecil dari jumlah mahasiswa aktif (' . (int) $jml['n'] . ').', 'kelas', $balik);
                }
                $lama = query_one('SELECT tahun_ajaran, semester FROM kelas WHERE id = ?', [$id]);
                if ($lama && ($lama['tahun_ajaran'] !== $ta || $lama['semester'] !== $smt) && (int) $jml['n'] > 0) {
                    ak_gagal('Periode tidak bisa diubah karena kelas sudah punya KRS aktif.', 'kelas', $balik);
                }
                execute('UPDATE kelas SET kode_kelas = ?, mata_kuliah_id = ?, dosen_id = ?, tahun_ajaran = ?, semester = ?, kapasitas = ? WHERE id = ?', [$kode, $mk, $dosen, $ta, $smt, $kap, $id]);
                ak_berhasil('Kelas diperbarui.', 'kelas');
            }
            execute('INSERT INTO kelas (kode_kelas, mata_kuliah_id, dosen_id, tahun_ajaran, semester, kapasitas) VALUES (?, ?, ?, ?, ?, ?)', [$kode, $mk, $dosen, $ta, $smt, $kap]);
        } catch (PDOException $x) {
            if (ak_galat_ganda($x)) {
                ak_gagal('Kode kelas ' . $kode . ' sudah dipakai.', 'kelas', $balik);
            }
            throw $x;
        }
        ak_berhasil('Kelas ditambahkan. Lanjutkan dengan mengisi jadwalnya di tab Jadwal.', 'kelas');
    }
    redirect(ak_alamat('kelas'));
}

// ---------- Data ----------
$edit = [];
if (isset($_GET['edit'])) {
    $edit = query_one('SELECT * FROM kelas WHERE id = ?', [(int) $_GET['edit']]) ?? [];
}
$daftar_mk = query_all('SELECT id, kode, nama FROM mata_kuliah ORDER BY kode');
$daftar_dosen = query_all("SELECT id, nama FROM users WHERE role = 'dosen' AND status = 'aktif' ORDER BY nama");
$periode_bawaan = ak_periode_sekarang();
$daftar = query_all(
    "SELECT k.*, mk.kode AS kode_mk, mk.nama AS matkul, d.nama AS dosen,
            (SELECT COUNT(*) FROM krs WHERE kelas_id = k.id AND status = 'aktif') AS terisi,
            (SELECT COUNT(*) FROM jadwal WHERE kelas_id = k.id) AS jumlah_jadwal
     FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id JOIN users d ON d.id = k.dosen_id
     ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), k.kode_kelas LIMIT 300"
);

$page_title = 'Kelola Akademik';
require __DIR__ . '/../../includes/header.php';
ak_admin_nav('kelas');
?>
<div class="card">
  <h3><?= $edit ? 'Ubah kelas' : 'Tambah kelas' ?></h3>
  <form method="post" action="<?= e(url(ak_alamat('kelas'))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="ak-form-baris">
      <label>Kode kelas <input name="kode_kelas" maxlength="20" required value="<?= ak_f('kode_kelas', $edit) ?>" placeholder="3KA30-IMK"></label>
      <label>Mata kuliah
        <select name="mata_kuliah_id" required>
          <option value="">Pilih...</option>
          <?php foreach ($daftar_mk as $m): ?><option value="<?= (int) $m['id'] ?>"<?= ak_sel($m['id'], ak_mentah('mata_kuliah_id', $edit)) ?>><?= e($m['kode'] . ' - ' . $m['nama']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Dosen pengampu
        <select name="dosen_id" required>
          <option value="">Pilih...</option>
          <?php foreach ($daftar_dosen as $d): ?><option value="<?= (int) $d['id'] ?>"<?= ak_sel($d['id'], ak_mentah('dosen_id', $edit)) ?>><?= e($d['nama']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Tahun ajaran <input name="tahun_ajaran" required pattern="\d{4}/\d{4}" value="<?= ak_f('tahun_ajaran', $edit, $periode_bawaan['tahun_ajaran']) ?>" placeholder="2026/2027"></label>
      <label>Semester
        <select name="semester">
          <?php foreach (['ganjil', 'genap'] as $s): ?><option value="<?= $s ?>"<?= ak_sel($s, ak_mentah('semester', $edit, $periode_bawaan['semester'])) ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Kapasitas <input type="number" name="kapasitas" min="1" max="500" required value="<?= ak_f('kapasitas', $edit, '40') ?>"></label>
    </div>
    <div class="ak-form-aksi">
      <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
      <?php if ($edit): ?><a class="btn btn-garis" href="<?= e(url(ak_alamat('kelas'))) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>
<?php old_clear(); ?>

<div class="card">
  <h3>Daftar kelas (<?= count($daftar) ?>)</h3>
  <?php if (!$daftar): ?><div class="ak-kosong">Belum ada kelas.</div><?php else: ?>
  <table>
    <tr><th>Kelas</th><th>Mata kuliah</th><th>Dosen</th><th>Periode</th><th>Terisi</th><th>Jadwal</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
      <tr>
        <td><?= e($r['kode_kelas']) ?></td>
        <td><?= e($r['matkul']) ?><br><small class="ak-redup"><?= e($r['kode_mk']) ?></small></td>
        <td><?= e($r['dosen']) ?></td>
        <td><?= e(ak_periode_label($r['tahun_ajaran'], $r['semester'])) ?></td>
        <td><?= (int) $r['terisi'] ?>/<?= (int) $r['kapasitas'] ?></td>
        <td><?= (int) $r['jumlah_jadwal'] ?: '<span class="badge ak-badge-merah">Belum</span>' ?></td>
        <td class="ak-tabel-aksi">
          <a class="btn btn-kecil btn-muda" href="<?= e(url(ak_alamat('kelas', ['edit' => $r['id']]))) ?>">Ubah</a>
          <form method="post" action="<?= e(url(ak_alamat('kelas'))) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn-kecil btn-danger" type="submit" onclick="return confirm('Hapus kelas ini?')">Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
