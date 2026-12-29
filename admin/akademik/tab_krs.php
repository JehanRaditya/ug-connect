<?php
defined('UG_AK_ADMIN') || exit;

/** Kembalikan teks bentrok bila jadwal kelas baru beririsan dengan KRS aktif mahasiswa pada periode yang sama. */
function ak_krs_bentrok(int $mahasiswa_id, int $kelas_id, string $ta, string $smt): ?string
{
    $r = query_one(
        "SELECT mk2.nama AS matkul, j2.hari, j2.jam_mulai, j2.jam_selesai
         FROM jadwal j1
         JOIN jadwal j2 ON j2.hari = j1.hari AND j2.jam_mulai < j1.jam_selesai AND j2.jam_selesai > j1.jam_mulai AND j2.kelas_id <> j1.kelas_id
         JOIN krs kr ON kr.kelas_id = j2.kelas_id AND kr.mahasiswa_id = ? AND kr.status = 'aktif' AND kr.tahun_ajaran = ? AND kr.semester = ?
         JOIN kelas k2 ON k2.id = j2.kelas_id
         JOIN mata_kuliah mk2 ON mk2.id = k2.mata_kuliah_id
         WHERE j1.kelas_id = ? LIMIT 1",
        [$mahasiswa_id, $ta, $smt, $kelas_id]
    );
    return $r ? 'bentrok dengan ' . $r['matkul'] . ' (' . $r['hari'] . ' ' . ak_jam($r['jam_mulai']) . '-' . ak_jam($r['jam_selesai']) . ')' : null;
}

/** Cek kapasitas dan bentrok sebelum KRS diaktifkan. Mengembalikan pesan galat atau null. */
function ak_krs_cek(int $mahasiswa_id, array $kelas_row, int $abaikan_krs = 0): ?string
{
    $terisi = query_one("SELECT COUNT(*) AS n FROM krs WHERE kelas_id = ? AND status = 'aktif' AND id <> ?", [$kelas_row['id'], $abaikan_krs]);
    $kapasitas = (int) $kelas_row['kapasitas'];
    if ((int) $terisi['n'] >= $kapasitas) {
        return 'Kelas ' . $kelas_row['kode_kelas'] . ' sudah penuh (kapasitas ' . $kapasitas . ').';
    }
    $b = ak_krs_bentrok($mahasiswa_id, (int) $kelas_row['id'], $kelas_row['tahun_ajaran'], $kelas_row['semester']);
    return $b ? 'Jadwal ' . $b . '.' : null;
}

// ---------- Proses ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');

    if ($aksi === 'tambah') {
        $mid = (int) post('mahasiswa_id');
        $kid = (int) post('kelas_id');
        $mhs = query_one("SELECT id, nama FROM users WHERE id = ? AND role = 'mahasiswa' AND status = 'aktif'", [$mid]);
        $kls = query_one('SELECT * FROM kelas WHERE id = ?', [$kid]);
        if (!$mhs || !$kls) {
            ak_gagal('Pilih mahasiswa dan kelas yang valid.', 'krs');
        }
        $ada = query_one('SELECT id, status FROM krs WHERE mahasiswa_id = ? AND kelas_id = ? AND tahun_ajaran = ? AND semester = ?', [$mid, $kid, $kls['tahun_ajaran'], $kls['semester']]);
        if ($ada && $ada['status'] === 'aktif') {
            ak_gagal($mhs['nama'] . ' sudah terdaftar di kelas ' . $kls['kode_kelas'] . '.', 'krs');
        }
        if ($galat = ak_krs_cek($mid, $kls, (int) ($ada['id'] ?? 0))) {
            ak_gagal($galat, 'krs');
        }
        if ($ada) {
            execute("UPDATE krs SET status = 'aktif' WHERE id = ?", [$ada['id']]);
        } else {
            execute("INSERT INTO krs (mahasiswa_id, kelas_id, tahun_ajaran, semester, status) VALUES (?, ?, ?, ?, 'aktif')", [$mid, $kid, $kls['tahun_ajaran'], $kls['semester']]);
        }
        ak_berhasil($mhs['nama'] . ' didaftarkan ke kelas ' . $kls['kode_kelas'] . '.', 'krs');
    }

    if ($aksi === 'batal' || $aksi === 'aktifkan') {
        $kr = query_one('SELECT kr.*, k.kode_kelas, k.kapasitas, k.tahun_ajaran AS k_ta, k.semester AS k_smt FROM krs kr JOIN kelas k ON k.id = kr.kelas_id WHERE kr.id = ?', [(int) post('id')]);
        if (!$kr) {
            ak_gagal('Data KRS tidak ditemukan.', 'krs');
        }
        if ($aksi === 'batal') {
            if ($kr['status'] !== 'aktif') {
                ak_gagal('Hanya KRS berstatus aktif yang bisa dibatalkan.', 'krs');
            }
            if (query_one('SELECT id FROM nilai WHERE krs_id = ? AND nilai_huruf IS NOT NULL', [$kr['id']])) {
                ak_gagal('KRS tidak bisa dibatalkan karena sudah memiliki nilai.', 'krs');
            }
            execute("UPDATE krs SET status = 'batal' WHERE id = ?", [$kr['id']]);
            ak_berhasil('KRS dibatalkan.', 'krs');
        }
        if ($kr['status'] !== 'batal') {
            ak_gagal('Hanya KRS yang dibatalkan yang bisa diaktifkan kembali.', 'krs');
        }
        $kelas_row = ['id' => $kr['kelas_id'], 'kode_kelas' => $kr['kode_kelas'], 'kapasitas' => $kr['kapasitas'], 'tahun_ajaran' => $kr['k_ta'], 'semester' => $kr['k_smt']];
        if ($galat = ak_krs_cek((int) $kr['mahasiswa_id'], $kelas_row, (int) $kr['id'])) {
            ak_gagal($galat, 'krs');
        }
        execute("UPDATE krs SET status = 'aktif' WHERE id = ?", [$kr['id']]);
        ak_berhasil('KRS diaktifkan kembali.', 'krs');
    }
    redirect(ak_alamat('krs'));
}

// ---------- Data ----------
$daftar_mhs = query_all("SELECT id, nama, nim_nip FROM users WHERE role = 'mahasiswa' AND status = 'aktif' ORDER BY nama");
$daftar_kelas = query_all(
    "SELECT k.id, k.kode_kelas, k.tahun_ajaran, k.semester, k.kapasitas, mk.nama AS matkul,
            (SELECT COUNT(*) FROM krs WHERE kelas_id = k.id AND status = 'aktif') AS terisi
     FROM kelas k JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     ORDER BY k.tahun_ajaran DESC, FIELD(k.semester, 'genap', 'ganjil'), k.kode_kelas"
);
$periode_pilihan = query_all('SELECT DISTINCT tahun_ajaran, semester FROM kelas ORDER BY tahun_ajaran DESC, FIELD(semester, \'genap\', \'ganjil\')');
$p_bawaan = ak_periode_sekarang();
$p_param = (string) ($_GET['periode'] ?? $p_bawaan['tahun_ajaran'] . '-' . $p_bawaan['semester']);
if (!preg_match('~^(\d{4}/\d{4})-(ganjil|genap)$~', $p_param, $pm)) {
    $pm = [0, $p_bawaan['tahun_ajaran'], $p_bawaan['semester']];
}
$cari = trim((string) ($_GET['q'] ?? ''));
$daftar = query_all(
    "SELECT kr.id, kr.status, u.nama, u.nim_nip, k.kode_kelas, mk.nama AS matkul, mk.sks
     FROM krs kr JOIN users u ON u.id = kr.mahasiswa_id JOIN kelas k ON k.id = kr.kelas_id JOIN mata_kuliah mk ON mk.id = k.mata_kuliah_id
     WHERE kr.tahun_ajaran = ? AND kr.semester = ? AND (? = '' OR u.nama LIKE ? OR u.nim_nip LIKE ?)
     ORDER BY u.nama, mk.nama LIMIT 300",
    [$pm[1], $pm[2], $cari, '%' . $cari . '%', '%' . $cari . '%']
);
$label_status = ['aktif' => 'ak-badge-hijau', 'batal' => 'ak-badge-merah', 'selesai' => 'ak-badge-abu'];

$page_title = 'Kelola Akademik';
require __DIR__ . '/../../includes/header.php';
ak_admin_nav('krs');
?>
<div class="card">
  <h3>Daftarkan mahasiswa ke kelas (KRS)</h3>
  <form method="post" action="<?= e(url(ak_alamat('krs'))) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="aksi" value="tambah">
    <div class="ak-form-baris">
      <label>Mahasiswa
        <select name="mahasiswa_id" required>
          <option value="">Pilih...</option>
          <?php foreach ($daftar_mhs as $m): ?><option value="<?= (int) $m['id'] ?>"<?= ak_sel($m['id'], ak_mentah('mahasiswa_id')) ?>><?= e($m['nama'] . ' (' . ($m['nim_nip'] ?? '-') . ')') ?></option><?php endforeach; ?>
        </select>
      </label>
      <label>Kelas
        <select name="kelas_id" required>
          <option value="">Pilih...</option>
          <?php foreach ($daftar_kelas as $k): ?><option value="<?= (int) $k['id'] ?>"<?= ak_sel($k['id'], ak_mentah('kelas_id')) ?>><?= e($k['kode_kelas'] . ' - ' . $k['matkul'] . ' [' . ak_periode_label($k['tahun_ajaran'], $k['semester']) . '] ' . $k['terisi'] . '/' . $k['kapasitas']) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <p class="ak-redup ak-kecil">Sistem menolak pendaftaran ganda, kelas penuh, dan jadwal yang bentrok dengan KRS mahasiswa itu.</p>
    <button type="submit">Daftarkan</button>
  </form>
</div>
<?php old_clear(); ?>

<div class="card">
  <h3>Daftar KRS (<?= count($daftar) ?>)</h3>
  <form method="get" class="ak-saring">
    <input type="hidden" name="tab" value="krs">
    <label>Periode
      <select name="periode">
        <?php foreach ($periode_pilihan as $p): $v = $p['tahun_ajaran'] . '-' . $p['semester']; ?><option value="<?= e($v) ?>"<?= ak_sel($v, $pm[1] . '-' . $pm[2]) ?>><?= e(ak_periode_label($p['tahun_ajaran'], $p['semester'])) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label>Cari nama atau NPM <input name="q" value="<?= e($cari) ?>"></label>
    <button type="submit" class="btn-kecil">Terapkan</button>
  </form>
  <?php if (!$daftar): ?><div class="ak-kosong">Tidak ada KRS pada periode ini.</div><?php else: ?>
  <table>
    <tr><th>Mahasiswa</th><th>NPM</th><th>Kelas</th><th>Mata kuliah</th><th>SKS</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
      <tr>
        <td><?= e($r['nama']) ?></td><td><?= e($r['nim_nip'] ?? '-') ?></td><td><?= e($r['kode_kelas']) ?></td><td><?= e($r['matkul']) ?></td><td><?= (int) $r['sks'] ?></td>
        <td><span class="badge <?= e($label_status[$r['status']]) ?>"><?= e(ucfirst($r['status'])) ?></span></td>
        <td class="ak-tabel-aksi">
          <?php if ($r['status'] === 'aktif'): ?>
            <form method="post" action="<?= e(url(ak_alamat('krs'))) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn-kecil btn-danger" type="submit" onclick="return confirm('Batalkan KRS ini?')">Batalkan</button></form>
          <?php elseif ($r['status'] === 'batal'): ?>
            <form method="post" action="<?= e(url(ak_alamat('krs'))) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="aktifkan"><input type="hidden" name="id" value="<?= (int) $r['id'] ?>"><button class="btn-kecil btn-muda" type="submit">Aktifkan lagi</button></form>
          <?php else: ?><span class="ak-redup">-</span><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
