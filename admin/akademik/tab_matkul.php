<?php
defined('UG_AK_ADMIN') || exit;

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');
    $id = (int) post('id');

    if ($aksi === 'hapus') {
        $dipakai = query_one('SELECT COUNT(*) AS n FROM kelas WHERE mata_kuliah_id = ?', [$id]);
        if ((int) $dipakai['n'] > 0) {
            ak_gagal('Mata kuliah tidak bisa dihapus karena sudah punya kelas.', 'matkul');
        }
        execute('DELETE FROM mata_kuliah WHERE id = ?', [$id]);
        ak_berhasil('Mata kuliah dihapus.', 'matkul');
    }

    if ($aksi === 'simpan') {
        $kode = strtoupper(post('kode'));
        $nama = post('nama');
        $sks = (int) post('sks');
        $smt = post('semester') === '' ? null : (int) post('semester');
        $deskripsi = post('deskripsi');
        $balik = $id ? ['edit' => $id] : [];

        if (!preg_match('/^[A-Z0-9\-]{2,20}$/', $kode)) {
            ak_gagal('Kode wajib 2-20 karakter: huruf, angka, atau tanda hubung.', 'matkul', $balik);
        }
        if ($nama === '' || mb_strlen($nama) > 150) {
            ak_gagal('Nama mata kuliah wajib diisi (maksimal 150 karakter).', 'matkul', $balik);
        }
        if ($sks < 1 || $sks > 6) {
            ak_gagal('SKS harus antara 1 dan 6.', 'matkul', $balik);
        }
        if ($smt !== null && ($smt < 1 || $smt > 8)) {
            ak_gagal('Semester harus antara 1 dan 8.', 'matkul', $balik);
        }
        try {
            if ($id) {
                execute('UPDATE mata_kuliah SET kode = ?, nama = ?, sks = ?, semester = ?, deskripsi = ? WHERE id = ?', [$kode, $nama, $sks, $smt, $deskripsi ?: null, $id]);
                ak_berhasil('Mata kuliah diperbarui.', 'matkul');
            }
            execute('INSERT INTO mata_kuliah (kode, nama, sks, semester, deskripsi) VALUES (?, ?, ?, ?, ?)', [$kode, $nama, $sks, $smt, $deskripsi ?: null]);
        } catch (PDOException $x) {
            if (ak_galat_ganda($x)) {
                ak_gagal('Kode ' . $kode . ' sudah dipakai mata kuliah lain.', 'matkul', $balik);
            }
            throw $x;
        }
        ak_berhasil('Mata kuliah ditambahkan.', 'matkul');
    }
    redirect(ak_alamat('matkul'));
}

// ---------- Data ----------
$edit = [];
if (isset($_GET['edit'])) {
    $edit = query_one('SELECT * FROM mata_kuliah WHERE id = ?', [(int) $_GET['edit']]) ?? [];
}
$daftar = query_all(
    'SELECT mk.*, (SELECT COUNT(*) FROM kelas k WHERE k.mata_kuliah_id = mk.id) AS jumlah_kelas
     FROM mata_kuliah mk ORDER BY mk.semester, mk.kode LIMIT 300'
);

$page_title = 'Kelola Akademik';
require __DIR__ . '/../../includes/header.php';
ak_admin_nav('matkul');
?>
<div class="card">
  <h3><?= $edit ? 'Ubah mata kuliah' : 'Tambah mata kuliah' ?></h3>
  <form method="post" action="<?= e(url(ak_alamat('matkul'))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <div class="ak-form-baris">
      <label>Kode <input name="kode" maxlength="20" required value="<?= ak_f('kode', $edit) ?>" placeholder="AK011305"></label>
      <label>Nama mata kuliah <input name="nama" maxlength="150" required value="<?= ak_f('nama', $edit) ?>"></label>
      <label>SKS <input type="number" name="sks" min="1" max="6" required value="<?= ak_f('sks', $edit, '3') ?>"></label>
      <label>Semester (1-8) <input type="number" name="semester" min="1" max="8" value="<?= ak_f('semester', $edit) ?>"></label>
    </div>
    <label>Deskripsi <textarea name="deskripsi" rows="2"><?= ak_f('deskripsi', $edit) ?></textarea></label>
    <div class="ak-form-aksi">
      <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Tambah' ?></button>
      <?php if ($edit): ?><a class="btn btn-garis" href="<?= e(url(ak_alamat('matkul'))) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>
<?php old_clear(); ?>

<div class="card">
  <h3>Daftar mata kuliah (<?= count($daftar) ?>)</h3>
  <?php if (!$daftar): ?><div class="ak-kosong">Belum ada mata kuliah.</div><?php else: ?>
  <table>
    <tr><th>Kode</th><th>Nama</th><th>SKS</th><th>Sem.</th><th>Kelas</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
      <tr>
        <td><?= e($r['kode']) ?></td><td><?= e($r['nama']) ?></td><td><?= (int) $r['sks'] ?></td>
        <td><?= e((string) ($r['semester'] ?? '-')) ?></td><td><?= (int) $r['jumlah_kelas'] ?></td>
        <td class="ak-tabel-aksi">
          <a class="btn btn-kecil btn-muda" href="<?= e(url(ak_alamat('matkul', ['edit' => $r['id']]))) ?>">Ubah</a>
          <form method="post" action="<?= e(url(ak_alamat('matkul'))) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn-kecil btn-danger" type="submit" onclick="return confirm('Hapus mata kuliah ini?')">Hapus</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
