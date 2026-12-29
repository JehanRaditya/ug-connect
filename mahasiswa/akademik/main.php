<?php
// Akademik mahasiswa (nomor 3): jadwal kuliah, kalender akademik, nilai, dan KRS.
// Semua tab hanya MENAMPILKAN data. KRS diisi oleh admin (Kelola Akademik), nilai oleh dosen (Penilaian).
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/akademik_helpers.php';
require_once __DIR__ . '/../../includes/presensi_helpers.php';

$user = require_role('mahasiswa');
$mid = (int) $user['id'];
$kini = ak_sekarang();

// Unggah foto untuk lembar cetak KRS (disimpan di users.foto lewat save_upload bawaan repo).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['aksi'] ?? '') === 'foto') {
        require_once __DIR__ . '/../../includes/upload.php';
        $hasil = save_upload('foto', 'foto', 'image');
        if ($hasil['ok']) {
            $lama = query_one('SELECT foto FROM users WHERE id = ?', [$mid]);
            execute('UPDATE users SET foto = ? WHERE id = ?', [$hasil['path'], $mid]);
            delete_upload($lama['foto'] ?? null);
            flash_set('success', 'Foto berhasil disimpan dan akan tampil di lembar cetak KRS.');
        } elseif ($hasil['kosong']) {
            flash_set('error', 'Pilih berkas foto terlebih dahulu.');
        } else {
            flash_set('error', $hasil['error']);
        }
    }
    redirect('mahasiswa/akademik/main.php?tab=krs');
}

$tab_valid = ['jadwal' => 'Jadwal kuliah', 'kalender' => 'Kalender akademik', 'nilai' => 'Nilai', 'krs' => 'KRS'];
// Tab Kehadiran hanya muncul bila tabel presensi sudah dibuat (database/migration_presensi.sql).
if (pr_tabel_ada()) {
    $tab_valid['kehadiran'] = 'Kehadiran';
}
$tab = $_GET['tab'] ?? 'jadwal';
if (!isset($tab_valid[$tab])) {
    $tab = 'jadwal';
}

// Periode: default = periode berjalan (atau terbaru yang diambil). Tab KRS boleh memilih periode lain.
$periode = ak_periode_mahasiswa($mid);
$daftar_periode = ak_daftar_periode_mahasiswa($mid);
if ($tab === 'krs' && preg_match('~^(\d{4}/\d{4})-(ganjil|genap)$~', (string) ($_GET['periode'] ?? ''), $m)) {
    foreach ($daftar_periode as $p) {
        if ($p['tahun_ajaran'] === $m[1] && $p['semester'] === $m[2]) {
            $periode = ['tahun_ajaran' => $m[1], 'semester' => $m[2]];
        }
    }
}
$ta = $periode['tahun_ajaran'];
$smt = $periode['semester'];

$page_title = 'Akademik';
require __DIR__ . '/../../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/akademik.css')) ?>">

<div class="ak-judul">
  <div>
    <h2>Akademik</h2>
    <p>Jadwal kuliah, kalender akademik, dan nilai</p>
  </div>
  <span class="badge"><?= e(ak_periode_label($ta, $smt)) ?></span>
</div>

<nav class="ak-tabs" aria-label="Bagian akademik">
  <?php foreach ($tab_valid as $kunci => $label): ?>
    <a class="<?= $tab === $kunci ? 'aktif' : '' ?>" href="<?= e(url('mahasiswa/akademik/main.php?tab=' . $kunci)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</nav>

<?php if ($tab === 'jadwal'): ?>
<?php
  $jadwal = ak_jadwal_mahasiswa($mid, $ta, $smt);
  $hari_ini = ak_nama_hari($kini);
  $kalender = ak_kalender_akademik($ta);
  $mendatang = array_values(array_filter($kalender, fn($k) => ($k['tanggal_selesai'] ?: $k['tanggal_mulai']) >= $kini->format('Y-m-d')));
  $tampil_kalender = array_slice($mendatang ?: $kalender, 0, 3);
  $ringkasan = ak_ringkasan_nilai($mid);
?>
<div class="card">
  <div class="ak-card-judul">
    <h3>Jadwal kuliah minggu ini</h3>
    <a href="<?= e(url('mahasiswa/akademik/main.php?tab=kalender')) ?>">Lihat kalender</a>
  </div>
  <?php if (!$jadwal): ?>
    <div class="ak-kosong">Belum ada jadwal. KRS Anda belum didaftarkan admin untuk periode ini.</div>
  <?php else: ?>
    <table>
      <tr><th>Hari</th><th>Jam</th><th>Mata kuliah</th><th>Ruang</th><th>Dosen</th></tr>
      <?php foreach ($jadwal as $j): ?>
        <tr>
          <td><?= e($j['hari']) ?><?= $j['hari'] === $hari_ini ? ' <span class="badge badge-gelap">Hari ini</span>' : '' ?></td>
          <td><?= e(ak_jam($j['jam_mulai'])) ?> – <?= e(ak_jam($j['jam_selesai'])) ?></td>
          <td><?= e($j['matkul']) ?><br><small class="ak-redup"><?= e($j['kode_mk']) ?> · Kelas <?= e($j['kode_kelas']) ?> · <?= (int) $j['sks'] ?> SKS</small></td>
          <td><?= e($j['ruang'] ?? '-') ?></td>
          <td><?= e($j['dosen'] ?? '-') ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
</div>

<div class="ak-dua">
  <div class="card">
    <div class="ak-card-judul"><h3>Kalender akademik</h3><a href="<?= e(url('mahasiswa/akademik/main.php?tab=kalender')) ?>">Selengkapnya</a></div>
    <?php if (!$tampil_kalender): ?>
      <div class="ak-kosong">Kalender akademik belum diisi admin.</div>
    <?php endif; ?>
    <?php foreach ($tampil_kalender as $k): ?>
      <div class="item"><span><?= e($k['judul']) ?></span><strong><?= e(ak_rentang_tanggal($k['tanggal_mulai'], $k['tanggal_selesai'])) ?></strong></div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3>Ringkasan nilai</h3>
    <div class="item"><span>IPS semester lalu<?= $ringkasan['periode_lalu'] ? ' <small class="ak-redup">(' . e($ringkasan['periode_lalu']) . ')</small>' : '' ?></span><strong><?= e(ak_format_ip($ringkasan['ips_lalu'])) ?></strong></div>
    <div class="item"><span>IPK</span><strong><?= e(ak_format_ip($ringkasan['ipk'])) ?></strong></div>
    <p><a href="<?= e(url('mahasiswa/akademik/main.php?tab=nilai')) ?>">Lihat transkrip lengkap</a></p>
  </div>
</div>

<?php elseif ($tab === 'kalender'): ?>
<?php
  $kalender = ak_kalender_akademik($ta);
  $hari = $kini->format('Y-m-d');
  $per_bulan = [];
  foreach ($kalender as $k) {
      $d = ak_dt($k['tanggal_mulai']);
      $per_bulan[$d->format('Y-m')]['label'] = AK_BULAN_PANJANG[(int) $d->format('n')] . ' ' . $d->format('Y');
      $per_bulan[$d->format('Y-m')]['isi'][] = $k;
  }
  $tipe_label = ['uts' => 'UTS', 'uas' => 'UAS', 'libur' => 'Libur', 'kegiatan' => 'Kegiatan', 'lainnya' => 'Lainnya'];
?>
<div class="card">
  <h3>Kalender akademik <?= e($ta) ?></h3>
  <?php if (!$per_bulan): ?>
    <div class="ak-kosong">Kalender akademik untuk tahun ajaran ini belum diisi admin.</div>
  <?php endif; ?>
  <?php foreach ($per_bulan as $bulan): ?>
    <h4 class="ak-redup"><?= e($bulan['label']) ?></h4>
    <?php foreach ($bulan['isi'] as $k): $lewat = ($k['tanggal_selesai'] ?: $k['tanggal_mulai']) < $hari; ?>
      <div class="ak-item<?= $lewat ? ' ak-selesai' : '' ?>">
        <div class="ak-item-teks">
          <strong><?= e($k['judul']) ?></strong>
          <?php if ($k['deskripsi']): ?><span><?= e($k['deskripsi']) ?></span><?php endif; ?>
        </div>
        <div class="ak-item-aksi">
          <span class="badge <?= in_array($k['tipe'], ['uts', 'uas'], true) ? 'badge-gelap' : '' ?>"><?= e($tipe_label[$k['tipe']] ?? 'Lainnya') ?></span>
          <strong class="ak-jam"><?= e(ak_rentang_tanggal($k['tanggal_mulai'], $k['tanggal_selesai'])) ?></strong>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endforeach; ?>
</div>

<?php elseif ($tab === 'nilai'): ?>
<?php
  $ringkasan = ak_ringkasan_nilai($mid);
  $grup = array_reverse(ak_nilai_per_periode(ak_nilai_mahasiswa($mid)));   // terbaru di atas
?>
<div class="card">
  <h3>Ringkasan nilai</h3>
  <div class="ak-ip">
    <div><small>IPK</small><strong><?= e(ak_format_ip($ringkasan['ipk'])) ?></strong></div>
    <div><small>IPS semester lalu</small><strong><?= e(ak_format_ip($ringkasan['ips_lalu'])) ?></strong></div>
    <div><small>SKS bernilai</small><strong><?= (int) $ringkasan['sks_total'] ?></strong></div>
  </div>
  <p class="ak-redup ak-kecil">Nilai diinput dosen melalui menu Penilaian. IP dihitung dari bobot huruf (A = 4,00) dikali SKS.</p>
</div>
<?php if (!$grup): ?>
  <div class="card"><div class="ak-kosong">Belum ada nilai yang masuk.</div></div>
<?php endif; ?>
<?php foreach ($grup as $g): ?>
  <div class="card">
    <div class="ak-card-judul"><h3>Semester <?= e(ak_periode_label($g['tahun_ajaran'], $g['semester'])) ?></h3><span class="badge badge-gelap">IPS <?= e(ak_format_ip($g['ip'])) ?></span></div>
    <table>
      <tr><th>Kode</th><th>Mata kuliah</th><th>SKS</th><th>Angka</th><th>Huruf</th></tr>
      <?php foreach ($g['baris'] as $b): ?>
        <tr>
          <td><?= e($b['kode_mk']) ?></td>
          <td><?= e($b['matkul']) ?></td>
          <td><?= (int) $b['sks'] ?></td>
          <td><?= $b['nilai_angka'] !== null ? e(number_format((float) $b['nilai_angka'], 2, ',', '.')) : '-' ?></td>
          <td><?= $b['nilai_huruf'] ? '<span class="badge badge-gelap">' . e($b['nilai_huruf']) . '</span>' : '<span class="ak-redup">Belum ada</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
<?php endforeach; ?>

<?php elseif ($tab === 'krs'): ?>
<?php
  $krs = ak_krs_mahasiswa($mid, $ta, $smt);
  $sks_aktif = 0;
  foreach ($krs as $r) {
      if ($r['status'] === 'aktif') {
          $sks_aktif += (int) $r['sks'];
      }
  }
  $status_label = ['aktif' => ['Aktif', 'ak-badge-hijau'], 'batal' => ['Dibatalkan', 'ak-badge-merah'], 'selesai' => ['Selesai', 'ak-badge-abu']];
?>
<div class="card">
  <div class="ak-card-judul"><h3>Kartu Rencana Studi (KRS)</h3><span class="ak-aksi-krs"><span class="badge badge-gelap"><?= $sks_aktif ?> SKS aktif</span><?php if ($sks_aktif > 0): ?> <a class="btn btn-kecil" target="_blank" rel="noopener" href="<?= e(url('mahasiswa/akademik/krs_cetak.php?periode=' . rawurlencode($ta . '-' . $smt))) ?>">Cetak KRS</a><?php endif; ?></span></div>
  <?php if (count($daftar_periode) > 1): ?>
    <form method="get" class="ak-saring">
      <input type="hidden" name="tab" value="krs">
      <label>Periode
        <select name="periode" onchange="this.form.submit()">
          <?php foreach ($daftar_periode as $p): $v = $p['tahun_ajaran'] . '-' . $p['semester']; ?>
            <option value="<?= e($v) ?>" <?= ($p['tahun_ajaran'] === $ta && $p['semester'] === $smt) ? 'selected' : '' ?>><?= e(ak_periode_label($p['tahun_ajaran'], $p['semester'])) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <noscript><button type="submit" class="btn-kecil">Tampilkan</button></noscript>
    </form>
  <?php endif; ?>
  <?php if (!$krs): ?>
    <div class="ak-kosong">Belum ada KRS pada periode ini.</div>
  <?php else: ?>
    <table>
      <tr><th>Kode</th><th>Mata kuliah</th><th>Kelas</th><th>SKS</th><th>Dosen</th><th>Status</th></tr>
      <?php foreach ($krs as $r): [$lbl, $kls] = $status_label[$r['status']]; ?>
        <tr>
          <td><?= e($r['kode_mk']) ?></td>
          <td><?= e($r['matkul']) ?></td>
          <td><?= e($r['kode_kelas']) ?></td>
          <td><?= (int) $r['sks'] ?></td>
          <td><?= e($r['dosen'] ?? '-') ?></td>
          <td><span class="badge <?= e($kls) ?>"><?= e($lbl) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </table>
  <?php endif; ?>
  <div class="ak-foto-krs">
    <?php $foto_saya = query_one('SELECT foto FROM users WHERE id = ?', [$mid]); ?>
    <div class="ak-foto-pratinjau"><?php if (!empty($foto_saya['foto'])): ?><img src="<?= e(url('uploads/' . $foto_saya['foto'])) ?>" alt="Foto kamu"><?php else: ?><span>Belum ada foto</span><?php endif; ?></div>
    <form method="post" enctype="multipart/form-data" action="<?= e(url('mahasiswa/akademik/main.php?tab=krs')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="foto">
      <label for="foto_krs"><strong>Foto untuk lembar KRS</strong></label>
      <input type="file" id="foto_krs" name="foto" accept="image/jpeg,image/png,image/webp" required>
      <button type="submit" class="btn-kecil">Unggah foto</button>
      <small class="ak-redup">JPG, PNG, atau WebP, maksimal <?= (int) max(1, (int) get_setting('maks_unggah_mb', '5')) ?> MB. Foto resmi (rasio 3:4) paling pas.</small>
    </form>
  </div>
  <p class="ak-redup ak-kecil">KRS didaftarkan oleh admin akademik. Jika ada yang perlu diubah, hubungi admin.</p>
</div>
<?php elseif ($tab === 'kehadiran'): ?>
<?php $rekap_hadir = pr_rekap_mahasiswa($mid, $ta, $smt); ?>
<div class="card">
  <div class="ak-card-judul"><h3>Kehadiran kuliah</h3></div>
  <p class="ak-redup ak-kecil">Persen = jumlah hadir dibagi pertemuan yang sudah berlangsung. Izin dan sakit tidak dihitung hadir. Batas minimal <?= PR_BATAS_HADIR ?>%.</p>
  <?php if (!$rekap_hadir): ?><div class="ak-kosong">Belum ada kelas aktif pada periode ini.</div><?php else: ?>
  <?php $rendah = array_filter($rekap_hadir, fn($r) => $r['rendah']); ?>
  <?php if ($rendah): ?><div class="ak-peringatan"><h3>Perhatian</h3><p>Kehadiran di bawah <?= PR_BATAS_HADIR ?>% pada: <?= e(implode(', ', array_column($rendah, 'matkul'))) ?>.</p></div><?php endif; ?>
  <table>
    <tr><th>Mata kuliah</th><th>Dosen</th><th>Pertemuan</th><th>Hadir</th><th>Izin</th><th>Sakit</th><th>Alpa</th><th>Kehadiran</th></tr>
    <?php foreach ($rekap_hadir as $r): ?>
    <tr>
      <td><?= e($r['matkul']) ?><br><span class="ak-redup ak-kecil"><?= e($r['kode_kelas']) ?></span></td>
      <td><?= e($r['dosen'] ?? '-') ?></td><td><?= (int) $r['total'] ?></td>
      <td><?= (int) $r['hadir'] ?></td><td><?= (int) $r['izin'] ?></td><td><?= (int) $r['sakit'] ?></td><td><?= (int) $r['alpa'] ?></td>
      <td><span class="badge <?= $r['persen'] === null ? 'ak-badge-abu' : ($r['rendah'] ? 'ak-badge-merah' : 'ak-badge-hijau') ?>"><?= e(pr_persen_teks($r['persen'])) ?></span></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/../../includes/footer.php'; ?>
