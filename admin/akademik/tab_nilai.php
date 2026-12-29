<?php
defined('UG_AK_ADMIN') || exit;

$kelas_id = (int) ($_GET['kelas_id'] ?? post('kelas_id'));

// ---------- Proses: koreksi nilai oleh admin ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kelas_row = query_one('SELECT id FROM kelas WHERE id = ?', [$kelas_id]);
    if (!$kelas_row) {
        ak_gagal('Kelas tidak ditemukan.', 'nilai');
    }
    $input = $_POST['nilai'] ?? [];
    $disimpan = 0;
    try {
        db()->beginTransaction();
        foreach ((array) $input as $krs_id => $angka) {
            $angka = trim((string) $angka);
            if ($angka === '') {
                continue;
            }
            $angka = str_replace(',', '.', $angka);
            if (!is_numeric($angka) || (float) $angka < 0 || (float) $angka > 100) {
                throw new RuntimeException('Nilai harus berupa angka 0 sampai 100.');
            }
            // KRS harus benar-benar milik kelas ini dan tidak dibatalkan
            $ok = query_one("SELECT id FROM krs WHERE id = ? AND kelas_id = ? AND status <> 'batal'", [(int) $krs_id, $kelas_id]);
            if (!$ok) {
                continue;
            }
            $nilai = round((float) $angka, 2);
            execute(
                'INSERT INTO nilai (krs_id, nilai_angka, nilai_huruf, updated_by) VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE nilai_angka = VALUES(nilai_angka), nilai_huruf = VALUES(nilai_huruf), updated_by = VALUES(updated_by)',
                [(int) $krs_id, $nilai, ak_huruf_dari_angka($nilai), $admin['id']]
            );
            $disimpan++;
        }
        db()->commit();
    } catch (RuntimeException $x) {
        db()->rollBack();
        ak_gagal($x->getMessage(), 'nilai', ['kelas_id' => $kelas_id]);
    }
    ak_berhasil($disimpan . ' nilai disimpan.', 'nilai', ['kelas_id' => $kelas_id]);
}

// ---------- Data ----------
$daftar_kelas = query_all(
    "SELECT k.id, k.kode_kelas, k.tahun_ajaran, k.semester, mk.nama AS matkul
     FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), k.kode_kelas"
);
$peserta = [];
if ($kelas_id) {
    $peserta = query_all(
        "SELECT kr.id AS krs_id, kr.status, u.nama, u.nim_nip, n.nilai_angka, n.nilai_huruf
         FROM krs kr JOIN users u ON u.id = kr.mahasiswa_id LEFT JOIN nilai n ON n.krs_id = kr.id
         WHERE kr.kelas_id = ? AND kr.status <> 'batal' ORDER BY u.nama",
        [$kelas_id]
    );
}

$page_title = 'Kelola Akademik';
require __DIR__ . '/../../includes/header.php';
ak_admin_nav('nilai');
?>
<div class="card">
  <h3>Koreksi nilai per kelas</h3>
  <p class="ak-redup ak-kecil">Nilai biasanya diinput dosen lewat menu Penilaian. Admin dapat mengoreksi di sini. Huruf dihitung otomatis dari angka dengan tabel konversi yang sama.</p>
  <form method="get" class="ak-saring">
    <input type="hidden" name="tab" value="nilai">
    <label>Kelas
      <select name="kelas_id" required>
        <option value="">Pilih kelas...</option>
        <?php foreach ($daftar_kelas as $k): ?><option value="<?= (int) $k['id'] ?>"<?= ak_sel($k['id'], $kelas_id) ?>><?= e($k['kode_kelas'] . ' - ' . $k['matkul'] . ' (' . ak_periode_label($k['tahun_ajaran'], $k['semester']) . ')') ?></option><?php endforeach; ?>
      </select>
    </label>
    <button type="submit" class="btn-kecil">Tampilkan</button>
  </form>
</div>

<?php if ($kelas_id): ?>
<div class="card">
  <h3>Peserta kelas (<?= count($peserta) ?>)</h3>
  <?php if (!$peserta): ?><div class="ak-kosong">Belum ada mahasiswa di kelas ini.</div><?php else: ?>
  <form method="post" action="<?= e(url(ak_alamat('nilai', ['kelas_id' => $kelas_id]))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="kelas_id" value="<?= $kelas_id ?>">
    <table>
      <tr><th>Mahasiswa</th><th>NPM</th><th>Nilai angka</th><th>Huruf saat ini</th></tr>
      <?php foreach ($peserta as $p): ?>
        <tr>
          <td><?= e($p['nama']) ?></td><td><?= e($p['nim_nip'] ?? '-') ?></td>
          <td><input class="ak-nilai-input" type="text" inputmode="decimal" name="nilai[<?= (int) $p['krs_id'] ?>]" value="<?= $p['nilai_angka'] !== null ? e(rtrim(rtrim(number_format((float) $p['nilai_angka'], 2, '.', ''), '0'), '.')) : '' ?>" aria-label="Nilai <?= e($p['nama']) ?>"></td>
          <td><?= $p['nilai_huruf'] ? '<span class="badge badge-gelap">' . e($p['nilai_huruf']) . '</span>' : '<span class="ak-redup">Belum ada</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
    <button type="submit">Simpan nilai</button>
  </form>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
