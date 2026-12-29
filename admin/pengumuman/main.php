<?php
// Admin Pengumuman (nomor 3): buat, ubah, terbitkan, dan hapus pengumuman umum atau per kelas.
// Pengumuman yang berstatus "published" tampil di Dashboard mahasiswa (umum, atau kelas yang ia ambil).
// Catatan: header.php memakai variabel $sekarang, $kelas, $label, $aktif; hindari nama itu di sini.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/akademik_helpers.php';

$admin = require_role('admin');
$self = 'admin/pengumuman/main.php';
$kini = ak_sekarang();

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');
    $id = (int) post('id');

    $gagal = function (string $pesan, array $param = []) use ($self): never {
        old_set($_POST);
        flash_set('error', $pesan);
        redirect($self . ($param ? '?' . http_build_query($param) : ''));
    };

    if ($aksi === 'hapus') {
        execute('DELETE FROM pengumuman WHERE id = ?', [$id]);
        flash_set('success', 'Pengumuman dihapus.');
        redirect($self);
    }

    if ($aksi === 'terbit' || $aksi === 'tarik') {
        if ($aksi === 'terbit') {
            execute("UPDATE pengumuman SET status = 'published', published_at = COALESCE(published_at, ?) WHERE id = ?", [$kini->format('Y-m-d H:i:s'), $id]);
            flash_set('success', 'Pengumuman diterbitkan.');
        } else {
            execute("UPDATE pengumuman SET status = 'draft' WHERE id = ?", [$id]);
            flash_set('success', 'Pengumuman ditarik menjadi draf.');
        }
        redirect($self);
    }

    if ($aksi === 'simpan') {
        $judul = post('judul');
        $isi = post('isi');
        $kelas_target = post('kelas_id') === '' ? null : (int) post('kelas_id');
        $status = post('status') === 'draft' ? 'draft' : 'published';
        $balik = $id ? ['edit' => $id] : [];

        if ($judul === '' || mb_strlen($judul) > 200) {
            $gagal('Judul wajib diisi (maksimal 200 karakter).', $balik);
        }
        if ($isi === '' || mb_strlen($isi) > 5000) {
            $gagal('Isi pengumuman wajib diisi (maksimal 5000 karakter).', $balik);
        }
        if ($kelas_target !== null && !query_one('SELECT id FROM kelas WHERE id = ?', [$kelas_target])) {
            $gagal('Kelas tujuan tidak ditemukan.', $balik);
        }
        $waktu = $kini->format('Y-m-d H:i:s');
        if ($id) {
            $lama = query_one('SELECT id, published_at FROM pengumuman WHERE id = ?', [$id]);
            if (!$lama) {
                $gagal('Pengumuman tidak ditemukan.');
            }
            $terbit = $status === 'published' ? ($lama['published_at'] ?? $waktu) : $lama['published_at'];
            execute('UPDATE pengumuman SET judul = ?, isi = ?, kelas_id = ?, status = ?, published_at = ? WHERE id = ?', [$judul, $isi, $kelas_target, $status, $terbit, $id]);
            old_clear();
            flash_set('success', 'Pengumuman diperbarui.');
            redirect($self);
        }
        execute(
            'INSERT INTO pengumuman (penulis_id, kelas_id, judul, isi, status, published_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$admin['id'], $kelas_target, $judul, $isi, $status, $status === 'published' ? $waktu : null]
        );
        old_clear();
        flash_set('success', $status === 'published' ? 'Pengumuman diterbitkan.' : 'Pengumuman disimpan sebagai draf.');
        redirect($self);
    }
    redirect($self);
}

// ---------- Data ----------
$edit = [];
if (isset($_GET['edit'])) {
    $edit = query_one('SELECT * FROM pengumuman WHERE id = ?', [(int) $_GET['edit']]) ?? [];
}
$pilih = function (string $kolom, string $bawaan = '') use ($edit): string {
    return (string) ($_SESSION['old'][$kolom] ?? $edit[$kolom] ?? $bawaan);
};
$daftar_kelas = query_all(
    "SELECT k.id, k.kode_kelas, mk.nama AS matkul FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), k.kode_kelas"
);
$status_saring = in_array($_GET['status'] ?? '', ['draft', 'published'], true) ? $_GET['status'] : '';
$daftar = query_all(
    "SELECT p.*, u.nama AS penulis, k.kode_kelas
     FROM pengumuman p JOIN users u ON u.id = p.penulis_id LEFT JOIN kelas k ON k.id = p.kelas_id
     WHERE (? = '' OR p.status = ?)
     ORDER BY COALESCE(p.published_at, p.created_at) DESC, p.id DESC LIMIT 200",
    [$status_saring, $status_saring]
);

$page_title = 'Kelola Pengumuman';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/akademik.css')) ?>">

<div class="ak-judul">
  <div>
    <h2>Kelola Pengumuman</h2>
    <p>Pengumuman umum untuk semua mahasiswa atau khusus satu kelas</p>
  </div>
</div>

<div class="card">
  <h3><?= $edit ? 'Ubah pengumuman' : 'Buat pengumuman' ?></h3>
  <form method="post" action="<?= e(url($self)) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="simpan">
    <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
    <label>Judul <input name="judul" maxlength="200" required value="<?= e($pilih('judul')) ?>"></label>
    <label>Isi <textarea name="isi" rows="4" maxlength="5000" required><?= e($pilih('isi')) ?></textarea></label>
    <div class="ak-form-baris">
      <label>Ditujukan untuk
        <select name="kelas_id">
          <option value="">Semua mahasiswa (umum)</option>
          <?php foreach ($daftar_kelas as $k): ?><option value="<?= (int) $k['id'] ?>"<?= ak_sel($k['id'], $pilih('kelas_id')) ?>>Kelas <?= e($k['kode_kelas'] . ' - ' . $k['matkul']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Status
        <select name="status">
          <option value="published"<?= ak_sel('published', $pilih('status', 'published')) ?>>Terbitkan sekarang</option>
          <option value="draft"<?= ak_sel('draft', $pilih('status')) ?>>Simpan sebagai draf</option>
        </select>
      </label>
    </div>
    <div class="ak-form-aksi">
      <button type="submit"><?= $edit ? 'Simpan perubahan' : 'Simpan' ?></button>
      <?php if ($edit): ?><a class="btn btn-garis" href="<?= e(url($self)) ?>">Batal</a><?php endif; ?>
    </div>
  </form>
</div>
<?php old_clear(); ?>

<div class="card">
  <div class="ak-card-judul">
    <h3>Daftar pengumuman (<?= count($daftar) ?>)</h3>
    <div class="ak-filter">
      <a class="<?= $status_saring === '' ? 'aktif' : '' ?>" href="<?= e(url($self)) ?>">Semua</a>
      <a class="<?= $status_saring === 'published' ? 'aktif' : '' ?>" href="<?= e(url($self . '?status=published')) ?>">Terbit</a>
      <a class="<?= $status_saring === 'draft' ? 'aktif' : '' ?>" href="<?= e(url($self . '?status=draft')) ?>">Draf</a>
    </div>
  </div>
  <?php if (!$daftar): ?><div class="ak-kosong">Belum ada pengumuman.</div><?php endif; ?>
  <?php foreach ($daftar as $p): ?>
    <div class="ak-pengumuman">
      <strong><?= e($p['judul']) ?></strong>
      <p><?= e(ak_ringkas($p['isi'], 200)) ?></p>
      <small>
        <?= $p['status'] === 'published' ? '<span class="badge ak-badge-hijau">Terbit</span>' : '<span class="badge ak-badge-abu">Draf</span>' ?>
        <?= $p['kelas_id'] ? '<span class="badge">Kelas ' . e($p['kode_kelas']) . '</span>' : '<span class="badge">Umum</span>' ?>
        · <?= e($p['penulis']) ?> · <?= e(ak_tgl($p['published_at'] ?? $p['created_at'])) ?>
      </small>
      <div class="ak-form-aksi">
        <a class="btn btn-kecil btn-muda" href="<?= e(url($self . '?edit=' . (int) $p['id'])) ?>">Ubah</a>
        <form method="post" action="<?= e(url($self)) ?>">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
          <?php if ($p['status'] === 'draft'): ?>
            <input type="hidden" name="aksi" value="terbit"><button class="btn-kecil" type="submit">Terbitkan</button>
          <?php else: ?>
            <input type="hidden" name="aksi" value="tarik"><button class="btn-kecil btn-garis" type="submit">Tarik ke draf</button>
          <?php endif; ?>
        </form>
        <form method="post" action="<?= e(url($self)) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="btn-kecil btn-danger" type="submit" onclick="return confirm('Hapus pengumuman ini?')">Hapus</button></form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
