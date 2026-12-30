<?php
// Dashboard Mahasiswa (nomor 3). Data dari modul lain hanya DIBACA:
// tugas dan pengumpulan (nomor 4), event (nomor 5), pengumuman (admin/dosen).
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/akademik_helpers.php';

$user = require_role('mahasiswa');
$mid = (int) $user['id'];
$kini = ak_sekarang();

// ---------- Data ----------
$periode = ak_periode_mahasiswa($mid);
$jadwal = ak_jadwal_mahasiswa($mid, $periode['tahun_ajaran'], $periode['semester']);
$hari_ini = ak_nama_hari($kini);
$jadwal_hari_ini = array_values(array_filter($jadwal, fn($j) => $j['hari'] === $hari_ini));

$pref = ak_pref_planner($mid);
[$tugas_belum] = ak_urutkan_tugas(ak_semua_tugas($mid), $kini, $pref['mode_prioritas']);
$aktivitas = array_slice($tugas_belum, 0, 3);
$diingatkan = ak_perlu_diingatkan($tugas_belum, $kini, $pref['ingatkan_sebelum']);

$progres = ak_progres_belajar($mid);
$pengumuman_baru = ak_pengumuman_baru($mid, $kini);
$event = ak_event_terdekat($kini);

$filter_valid = ['semua' => 'Semua', 'umum' => 'Fakultas saya', 'kelas' => 'Kelas saya'];
$filter = $_GET['filter'] ?? 'semua';
if (!isset($filter_valid[$filter])) {
    $filter = 'semua';
}
$pengumuman = ak_pengumuman_mahasiswa($mid, $filter, 5);

$page_title = 'Dashboard Mahasiswa';
require __DIR__ . '/../includes/header.php';
?>
<link rel="stylesheet" href="<?= e(url('assets/akademik.css')) ?>">

<div class="banner ak-banner">
  <div>
    <h2>Selamat datang, <?= e($user['nama']) ?>!</h2>
    <p>Semangat menjalani aktivitas akademik hari ini.</p>
  </div>
</div>

<?php if ($diingatkan): ?>
  <div class="ak-pengingat">
    <strong>Pengingat deadline</strong>
    <ul>
      <?php foreach (array_slice($diingatkan, 0, 3) as $t): ?>
        <li><?= e($t['judul']) ?> — <?= e(ak_batas_teks($t['deadline'], $kini)) ?></li>
      <?php endforeach; ?>
    </ul>
  </div>
<?php endif; ?>

<div class="ak-stat-grid">
  <div class="ak-stat">
    <span class="ak-stat-ikon"><?= icon('calendar') ?></span>
    <div><small>Jadwal Kuliah</small><strong><?= count($jadwal_hari_ini) ?> Kelas</strong></div>
  </div>
  <div class="ak-stat">
    <span class="ak-stat-ikon"><?= icon('check-square') ?></span>
    <div><small>Tugas Aktif</small><strong><?= count($tugas_belum) ?> Tugas</strong></div>
  </div>
  <div class="ak-stat">
    <span class="ak-stat-ikon"><?= icon('bell') ?></span>
    <div><small>Pengumuman</small><strong><?= $pengumuman_baru ?> Baru</strong></div>
  </div>
  <div class="ak-stat">
    <span class="ak-stat-ikon"><?= icon('bar-chart') ?></span>
    <div><small>Progres Belajar</small><strong><?= $progres ?>%</strong></div>
  </div>
</div>

<div class="ak-tiga">
  <div class="card">
    <div class="ak-card-judul"><h3>Jadwal hari ini</h3><a href="<?= e(url('mahasiswa/akademik/main.php')) ?>">Lihat semua</a></div>
    <?php if (!$jadwal_hari_ini): ?>
      <div class="ak-kosong"><?= $hari_ini === 'Minggu' ? 'Hari ini libur, tidak ada kuliah.' : 'Tidak ada kuliah hari ini.' ?></div>
    <?php endif; ?>
    <?php foreach ($jadwal_hari_ini as $j): ?>
      <div class="ak-item">
        <div class="ak-item-teks"><strong><?= e($j['matkul']) ?></strong><span><?= e($j['ruang'] ?? '-') ?></span></div>
        <span class="ak-jam"><?= e(ak_jam($j['jam_mulai'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <div class="ak-card-judul"><h3>Aktivitas terbaru</h3><a href="<?= e(url('mahasiswa/planner/main.php')) ?>">Lihat semua</a></div>
    <?php if (!$aktivitas): ?>
      <div class="ak-kosong">Tidak ada tugas yang menunggu. Mantap!</div>
    <?php endif; ?>
    <?php foreach ($aktivitas as $t): ?>
      <div class="ak-item">
        <div class="ak-item-teks"><strong><?= e($t['judul']) ?></strong><span>Deadline: <?= e(ak_sisa_teks($t['deadline'], $kini)) ?></span></div>
        <?php if ($t['terlambat']): ?>
          <span class="badge ak-telat">Terlambat</span>
        <?php elseif ($t['tingkat'] === 'tinggi'): ?>
          <span class="badge badge-gelap">Mendesak</span>
        <?php elseif ($t['tingkat'] === 'sedang'): ?>
          <span class="badge">Sedang</span>
        <?php else: ?>
          <span class="badge ak-prio-rendah">Santai</span>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="card card-gelap ak-event">
    <small>Upcoming event</small>
    <?php if ($event): ?>
      <h3><?= e($event['judul']) ?></h3>
      <p><?= e(ak_tgl($event['tanggal'])) ?><?= $event['lokasi'] ? ' · ' . e($event['lokasi']) : '' ?></p>
      <a class="btn btn-muda" href="<?= e(ak_url_jika_ada('event/detail.php?id=' . (int) $event['id'], 'event/index.php')) ?>">Daftar sekarang</a>
    <?php else: ?>
      <h3>Belum ada event mendatang</h3>
      <p>Pantau menu Campus Event untuk kegiatan kampus terbaru.</p>
      <a class="btn btn-muda" href="<?= e(ak_url_jika_ada('event/index.php')) ?>">Lihat Campus Event</a>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="ak-card-judul">
    <h3>Pengumuman</h3>
    <div class="ak-filter">
      <?php foreach ($filter_valid as $kunci => $label): ?>
        <a class="<?= $filter === $kunci ? 'aktif' : '' ?>" href="<?= e(url('mahasiswa/dashboard.php?filter=' . $kunci)) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php if (!$pengumuman): ?>
    <div class="ak-kosong">Belum ada pengumuman.</div>
  <?php endif; ?>
  <?php foreach ($pengumuman as $p): ?>
    <div class="ak-pengumuman">
      <strong><?= e($p['judul']) ?></strong>
      <p><?= e(ak_ringkas($p['isi'])) ?></p>
      <small>
        <?= e(ak_tgl($p['waktu'])) ?> · <?= e($p['penulis']) ?>
        <?= $p['kelas_id'] ? ' · <span class="badge">Kelas ' . e($p['kode_kelas']) . '</span>' : ' · <span class="badge">Umum</span>' ?>
      </small>
    </div>
  <?php endforeach; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
