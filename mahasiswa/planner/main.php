<?php
// Smart Planner (nomor 3, kandidat menu inovasi).
// Gabungan tugas pribadi (planner_tugas) dan tugas dari dosen (tugas, nomor 4) diurutkan
// otomatis dari deadline (dan bobot), dengan deteksi bentrok deadline dan saran jadwal pengerjaan.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/akademik_helpers.php';

$user = require_role('mahasiswa');
$mid = (int) $user['id'];
$kini = ak_sekarang();
$self = 'mahasiswa/planner/main.php';

// ---------- Bulan yang ditampilkan di kalender ----------
$bulan_param = (string) ($_GET['bulan'] ?? post('bulan'));
if (preg_match('/^(\d{4})-(0[1-9]|1[0-2])$/', $bulan_param, $m) && (int) $m[1] >= 2000 && (int) $m[1] <= 2100) {
    $tahun_kal = (int) $m[1];
    $bulan_kal = (int) $m[2];
} else {
    $tahun_kal = (int) $kini->format('Y');
    $bulan_kal = (int) $kini->format('n');
}
$bulan_str = sprintf('%04d-%02d', $tahun_kal, $bulan_kal);
$kembali = $self . ($bulan_str !== $kini->format('Y-m') ? '?bulan=' . $bulan_str : '');

// ---------- Proses form (POST lalu redirect) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');

    if ($aksi === 'tambah') {
        $judul = post('judul');
        $dl_input = post('deadline');
        $dl = DateTimeImmutable::createFromFormat('Y-m-d\TH:i', $dl_input, new DateTimeZone('Asia/Jakarta'));
        $galat = null;
        if ($judul === '' || mb_strlen($judul) > 150) {
            $galat = 'Judul tugas wajib diisi (maksimal 150 karakter).';
        } elseif (!$dl || $dl->format('Y-m-d\TH:i') !== $dl_input || (int) $dl->format('Y') < 2000 || (int) $dl->format('Y') > 2100) {
            $galat = 'Deadline tidak valid. Pilih tanggal dan jam yang benar.';
        }
        if ($galat) {
            old_set(['judul' => $judul, 'deadline' => $dl_input]);
            flash_set('error', $galat);
            redirect($self . '?tambah=1');
        }
        execute('INSERT INTO planner_tugas (mahasiswa_id, judul, deadline) VALUES (?, ?, ?)', [$mid, $judul, $dl->format('Y-m-d H:i:s')]);
        old_clear();
        flash_set('success', 'Tugas "' . $judul . '" ditambahkan ke planner.');
        redirect($kembali);
    }

    if ($aksi === 'selesai') {
        execute('UPDATE planner_tugas SET selesai = 1 - selesai WHERE id = ? AND mahasiswa_id = ?', [(int) post('id'), $mid]);
        flash_set('success', 'Status tugas diperbarui.');
        redirect($kembali);
    }

    if ($aksi === 'hapus') {
        execute('DELETE FROM planner_tugas WHERE id = ? AND mahasiswa_id = ?', [(int) post('id'), $mid]);
        flash_set('success', 'Tugas dihapus dari planner.');
        redirect($kembali);
    }

    if ($aksi === 'pref') {
        $aktif = post('ingatkan_aktif') === '1';
        $hari = (int) post('ingatkan_hari');
        $hari = in_array($hari, [1, 2, 3, 5, 7], true) ? $hari : 1;
        $mode = in_array(post('mode'), ['deadline', 'bobot'], true) ? post('mode') : 'deadline';
        execute(
            'INSERT INTO planner_preferensi (mahasiswa_id, ingatkan_sebelum, mode_prioritas) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE ingatkan_sebelum = VALUES(ingatkan_sebelum), mode_prioritas = VALUES(mode_prioritas)',
            [$mid, $aktif ? $hari : 0, $mode]
        );
        flash_set('success', 'Pengaturan planner disimpan.');
        redirect($kembali);
    }

    redirect($kembali);
}

// ---------- Data ----------
$pref = ak_pref_planner($mid);
[$belum, $selesai] = ak_urutkan_tugas(ak_semua_tugas($mid), $kini, $pref['mode_prioritas']);
$bentrok = ak_deteksi_bentrok($belum, $kini);
$diingatkan = ak_perlu_diingatkan($belum, $kini, $pref['ingatkan_sebelum']);
$tampil_form = isset($_GET['tambah']);
$tampil_rencana = isset($_GET['atur']);
$rencana = $tampil_rencana ? ak_susun_rencana($belum, $kini) : [];

// Deadline per hari untuk kalender
$deadline_per_hari = [];
foreach ($belum as $t) {
    $deadline_per_hari[substr($t['deadline'], 0, 10)][] = $t['judul'];
}
$kisi = ak_kisi_kalender($tahun_kal, $bulan_kal, $deadline_per_hari, $kini);
$sebelumnya = (new DateTimeImmutable($bulan_str . '-01'))->modify('-1 month')->format('Y-m');
$berikutnya = (new DateTimeImmutable($bulan_str . '-01'))->modify('+1 month')->format('Y-m');

// Agenda minggu ini (Senin - Minggu): kuliah dan deadline
$periode = ak_periode_mahasiswa($mid);
$jadwal = ak_jadwal_mahasiswa($mid, $periode['tahun_ajaran'], $periode['semester']);
$senin = $kini->setTime(0, 0)->modify('-' . ((int) $kini->format('N') - 1) . ' days');
$agenda = [];
for ($i = 0; $i < 7; $i++) {
    $hari_ke = $senin->modify('+' . $i . ' days');
    $nama = ak_nama_hari($hari_ke);
    $kuliah = array_values(array_unique(array_map(fn($j) => $j['matkul'], array_filter($jadwal, fn($j) => $j['hari'] === $nama))));
    $dl = array_map(fn($t) => $t['judul'], array_filter($belum, fn($t) => substr($t['deadline'], 0, 10) === $hari_ke->format('Y-m-d')));
    if ($kuliah || $dl) {
        $agenda[] = ['hari' => AK_HARI_PENDEK[$nama], 'kuliah' => $kuliah, 'deadline' => array_values($dl)];
    }
}

$label_tingkat = ['tinggi' => 'Prioritas tinggi', 'sedang' => 'Prioritas sedang', 'rendah' => 'Prioritas rendah'];
$kelas_tingkat = ['tinggi' => 'badge-gelap', 'sedang' => '', 'rendah' => 'ak-prio-rendah'];

$page_title = 'Smart Planner';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/akademik.css')) ?>">

<div class="ak-judul">
  <div>
    <h2>Smart Planner</h2>
    <p>Atur jadwal, prioritas tugas, dan pengingat deadline</p>
  </div>
  <?php if (!$tampil_form): ?>
    <a class="btn" href="<?= e(url($self . '?tambah=1#form-tambah')) ?>">Tambah tugas</a>
  <?php endif; ?>
</div>

<?php if ($tampil_form): ?>
  <div class="card" id="form-tambah">
    <h3>Tambah tugas</h3>
    <form method="post" action="<?= e(url($self)) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="tambah">
      <div class="ak-form-baris">
        <label>Judul tugas
          <input name="judul" maxlength="150" required value="<?= old('judul') ?>" placeholder="Contoh: Laporan IMK">
        </label>
        <label>Deadline
          <input type="datetime-local" name="deadline" required value="<?= old('deadline') !== '' ? old('deadline') : e($kini->modify('+1 day')->format('Y-m-d\T23:59')) ?>">
        </label>
      </div>
      <div class="ak-form-aksi">
        <button type="submit">Simpan tugas</button>
        <a class="btn btn-garis" href="<?= e(url($self)) ?>">Batal</a>
      </div>
    </form>
  </div>
  <?php old_clear(); ?>
<?php endif; ?>

<?php if ($bentrok): ?>
  <div class="ak-peringatan">
    <h3>Deteksi bentrok deadline</h3>
    <?php foreach (array_slice($bentrok, 0, 3) as $kel):
        $judul_kel = array_map(fn($t) => $t['judul'], $kel);
        $sisa_kel  = count($judul_kel) - 3;
    ?>
      <p>Ada <?= count($kel) ?> tugas yang jatuh tempo berdekatan: <strong><?= e(implode(', ', array_slice($judul_kel, 0, 3))) ?></strong><?= $sisa_kel > 0 ? ' dan ' . $sisa_kel . ' tugas lainnya' : '' ?>.</p>
    <?php endforeach; ?>
    <?php if (count($bentrok) > 3): ?>
      <p class="ak-redup">Dan <?= count($bentrok) - 3 ?> kelompok bentrok lainnya. Lihat selengkapnya di "Atur ulang jadwal".</p>
    <?php endif; ?>
    <p>Mulai dari yang paling mendesak.</p>
    <a class="btn" href="<?= e(url($self . ($bulan_str !== $kini->format('Y-m') ? '?bulan=' . $bulan_str . '&' : '?') . 'atur=1#rencana')) ?>">Atur ulang jadwal</a>
  </div>
<?php elseif ($belum): ?>
  <div class="ak-aman">
    <strong>Tidak ada bentrok deadline</strong>
    Deadline tugasmu cukup berjarak. <a href="<?= e(url($self . '?atur=1#rencana')) ?>">Lihat saran jadwal pengerjaan</a>
  </div>
<?php endif; ?>

<?php if ($diingatkan && !$bentrok): ?>
  <div class="ak-pengingat">
    <strong>Pengingat: deadline dalam <?= (int) $pref['ingatkan_sebelum'] ?> hari</strong>
    <ul><?php foreach ($diingatkan as $t): ?><li><?= e($t['judul']) ?> — <?= e(ak_batas_teks($t['deadline'], $kini)) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<?php if ($tampil_rencana): ?>
  <div class="card" id="rencana">
    <div class="ak-card-judul"><h3>Saran jadwal pengerjaan</h3><a href="<?= e(url($self)) ?>">Tutup</a></div>
    <?php if (!$rencana): ?>
      <div class="ak-kosong">Tidak ada tugas yang perlu dijadwalkan.</div>
    <?php else: ?>
      <p class="ak-redup ak-kecil">Tugas diurutkan dari deadline terdekat dan diusulkan selesai sehari sebelum batas, satu tugas per hari bila memungkinkan.</p>
      <ol class="ak-rencana">
        <?php foreach ($rencana as $r): ?>
          <li>
            <span class="ak-hari"><?= e($r['hari']->format('Y-m-d') === $kini->format('Y-m-d') ? 'Hari ini' : ak_tgl_hari($r['hari'])) ?></span>
            <span>
              <strong><?= e($r['tugas']['judul']) ?></strong>
              <small class="ak-redup">· batas <?= e(ak_batas_teks($r['tugas']['deadline'], $kini)) ?></small>
              <?php if ($r['terlambat']): ?> <span class="badge ak-telat">Sudah lewat, kerjakan segera</span><?php endif; ?>
              <?php if ($r['bersama']): ?> <span class="badge">Berbagi hari dengan tugas lain</span><?php endif; ?>
            </span>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="ak-utama">
  <div>
    <div class="card">
      <h3>Prioritas tugas (diurutkan otomatis)</h3>
      <p class="ak-redup ak-kecil">Urutan berdasarkan <?= $pref['mode_prioritas'] === 'bobot' ? 'kombinasi deadline dan bobot tugas' : 'kedekatan deadline' ?>. Ubah di pengaturan sebelah kanan.</p>
      <?php if (!$belum): ?>
        <div class="ak-kosong">Belum ada tugas. Klik "Tambah tugas" atau tunggu tugas dari dosen.</div>
      <?php endif; ?>
      <?php foreach ($belum as $no => $t): ?>
        <div class="ak-item">
          <div class="ak-item-teks">
            <strong><?= $no + 1 ?>. <?= e($t['judul']) ?></strong>
            <span>Batas: <?= e(ak_batas_teks($t['deadline'], $kini)) ?><?= $t['matkul'] ? ' · ' . e($t['matkul']) : ' · Tugas pribadi' ?></span>
          </div>
          <div class="ak-item-aksi">
            <?php if ($t['terlambat']): ?>
              <span class="badge ak-telat">Terlambat</span>
            <?php else: ?>
              <span class="badge <?= e($kelas_tingkat[$t['tingkat']]) ?>"><?= e($label_tingkat[$t['tingkat']]) ?></span>
            <?php endif; ?>
            <?php if ($t['sumber'] === 'planner'): ?>
              <form method="post" action="<?= e(url($self)) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="selesai"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="bulan" value="<?= e($bulan_str) ?>"><button class="btn-kecil btn-muda" type="submit">Selesai</button></form>
              <form method="post" action="<?= e(url($self)) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="bulan" value="<?= e($bulan_str) ?>"><button class="btn-kecil btn-garis" type="submit">Hapus</button></form>
            <?php else: ?>
              <a class="btn btn-kecil btn-muda" href="<?= e(ak_url_jika_ada('mahasiswa/learning.php#tugas')) ?>">Kumpulkan</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($selesai): ?>
      <div class="card">
        <details>
          <summary><strong>Tugas selesai (<?= count($selesai) ?>)</strong></summary>
          <?php foreach ($selesai as $t): ?>
            <div class="ak-item ak-selesai">
              <div class="ak-item-teks"><strong><?= e($t['judul']) ?></strong><span>Batas: <?= e(ak_tgl($t['deadline'])) ?></span></div>
              <div class="ak-item-aksi">
                <form method="post" action="<?= e(url($self)) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="selesai"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="bulan" value="<?= e($bulan_str) ?>"><button class="btn-kecil btn-muda" type="submit">Batalkan</button></form>
                <form method="post" action="<?= e(url($self)) ?>"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int) $t['id'] ?>"><input type="hidden" name="bulan" value="<?= e($bulan_str) ?>"><button class="btn-kecil btn-garis" type="submit">Hapus</button></form>
              </div>
            </div>
          <?php endforeach; ?>
        </details>
      </div>
    <?php endif; ?>
  </div>

  <div>
    <div class="card">
      <div class="ak-kal-kepala">
        <a class="ak-kal-nav" href="<?= e(url($self . '?bulan=' . $sebelumnya)) ?>" aria-label="Bulan sebelumnya">&lt;</a>
        <strong><?= e(AK_BULAN_PANJANG[$bulan_kal] . ' ' . $tahun_kal) ?></strong>
        <a class="ak-kal-nav" href="<?= e(url($self . '?bulan=' . $berikutnya)) ?>" aria-label="Bulan berikutnya">&gt;</a>
      </div>
      <table class="ak-kal">
        <tr><?php foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $h): ?><th><?= $h ?></th><?php endforeach; ?></tr>
        <?php foreach ($kisi as $minggu): ?>
          <tr>
            <?php foreach ($minggu as $sel):
                $kelas = 'ak-tgl' . ($sel['bulan_ini'] ? '' : ' luar') . ($sel['deadline'] ? ' dl' : '') . ($sel['hari_ini'] ? ' ini' : '');
                $judul_sel = $sel['deadline'] ? 'Deadline: ' . implode(', ', $sel['deadline']) : '';
            ?>
              <td><span class="<?= e($kelas) ?>"<?= $judul_sel !== '' ? ' title="' . e($judul_sel) . '"' : '' ?>><?= (int) $sel['tanggal']->format('j') ?></span></td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </table>
      <div class="ak-legenda">
        <span><span class="ak-titik ini"></span>Hari ini</span>
        <span><span class="ak-titik dl"></span>Deadline</span>
      </div>
    </div>

    <div class="card">
      <h3>Minggu ini</h3>
      <?php if (!$agenda): ?>
        <div class="ak-kosong">Tidak ada kuliah atau deadline minggu ini.</div>
      <?php else: ?>
        <dl class="ak-minggu">
          <?php foreach ($agenda as $a): ?>
            <dt><?= e($a['hari']) ?></dt>
            <dd>
              <?php foreach ($a['kuliah'] as $k): ?><span class="ak-chip"><?= e($k) ?></span><?php endforeach; ?>
              <?php foreach ($a['deadline'] as $d): ?><span class="ak-chip dl">Deadline: <?= e($d) ?></span><?php endforeach; ?>
            </dd>
          <?php endforeach; ?>
        </dl>
      <?php endif; ?>

      <form method="post" action="<?= e(url($self)) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="aksi" value="pref">
        <input type="hidden" name="bulan" value="<?= e($bulan_str) ?>">
        <div class="ak-sebaris">
          <input type="checkbox" id="ingatkan_aktif" name="ingatkan_aktif" value="1" <?= $pref['ingatkan_sebelum'] > 0 ? 'checked' : '' ?>>
          <label for="ingatkan_aktif">Ingatkan</label>
          <select name="ingatkan_hari" aria-label="Berapa hari sebelum deadline">
            <?php foreach ([1, 2, 3, 5, 7] as $h): ?>
              <option value="<?= $h ?>" <?= max(1, $pref['ingatkan_sebelum']) === $h ? 'selected' : '' ?>><?= $h ?></option>
            <?php endforeach; ?>
          </select>
          <span>hari sebelum deadline</span>
        </div>
        <label>Urutkan prioritas berdasarkan
          <select name="mode">
            <option value="deadline" <?= $pref['mode_prioritas'] === 'deadline' ? 'selected' : '' ?>>Deadline terdekat</option>
            <option value="bobot" <?= $pref['mode_prioritas'] === 'bobot' ? 'selected' : '' ?>>Deadline dan bobot tugas</option>
          </select>
        </label>
        <button class="btn-kecil" type="submit">Simpan pengaturan</button>
      </form>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>
