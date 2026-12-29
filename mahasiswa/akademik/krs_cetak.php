<?php
// Lembar cetak KRS (nomor 3): halaman mandiri tanpa menu, siap dicetak atau disimpan sebagai PDF.
// Berisi foto mahasiswa, biodata, tabel mata kuliah, total SKS, kode validasi, dan QR code.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/akademik_helpers.php';

$user = require_role('mahasiswa');
$mid = (int) $user['id'];
$kini = ak_sekarang();

$periode = ak_periode_mahasiswa($mid);
if (preg_match('~^(\d{4}/\d{4})-(ganjil|genap)$~', (string) ($_GET['periode'] ?? ''), $m)) {
    foreach (ak_daftar_periode_mahasiswa($mid) as $p) {
        if ($p['tahun_ajaran'] === $m[1] && $p['semester'] === $m[2]) {
            $periode = ['tahun_ajaran' => $m[1], 'semester' => $m[2]];
        }
    }
}
$ta = $periode['tahun_ajaran'];
$smt = $periode['semester'];

$krs = ak_krs_cetak($mid, $ta, $smt);
if (!$krs) {
    flash_set('error', 'Belum ada KRS aktif pada periode ini, jadi belum bisa dicetak.');
    redirect('mahasiswa/akademik/main.php?tab=krs');
}

$mhs = query_one('SELECT nama, nim_nip, prodi, foto FROM users WHERE id = ?', [$mid]) ?? ['nama' => $user['nama'], 'nim_nip' => '', 'prodi' => '', 'foto' => null];
$total_sks = 0;
$smt_ke = 0;
foreach ($krs as $r) {
    $total_sks += (int) $r['sks'];
    $smt_ke = max($smt_ke, (int) ($r['smt_mk'] ?? 0));
}
$kelas_mhs = ak_kelompok_kelas($krs[0]['kode_kelas']);
$kode = ak_kode_validasi($mid, $ta, $smt);
$skema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$link_validasi = $skema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url('mahasiswa/akademik/validasi.php?kode=' . $kode);
$foto_url = !empty($mhs['foto']) ? url('uploads/' . $mhs['foto']) : null;

$label_periode = ak_periode_label($ta, $smt);
$kembali = url('mahasiswa/akademik/main.php?tab=krs&periode=' . rawurlencode($ta . '-' . $smt));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>KRS <?= e($mhs['nim_nip'] ?? '') ?> - <?= e($label_periode) ?></title>
  <style>
    @page{size:A4;margin:12mm}
    *{box-sizing:border-box}
    body{margin:0;background:#e9e6f0;font-family:Arial,Helvetica,sans-serif;color:#111;font-size:13px}
    .bar{display:flex;gap:8px;justify-content:center;padding:12px;background:#4a3470}
    .bar a,.bar button{font:inherit;font-weight:700;padding:8px 16px;border-radius:8px;border:0;cursor:pointer;text-decoration:none;background:#d9c9f0;color:#4a3470}
    .kertas{width:210mm;max-width:100%;min-height:270mm;margin:16px auto;background:#fff;padding:12mm 14mm;position:relative;overflow:hidden}
    .kertas::before{content:"UG CONNECT";position:absolute;left:50%;top:45%;transform:translate(-50%,-50%) rotate(-30deg);font-size:90px;font-weight:800;color:rgba(74,52,112,.05);white-space:nowrap;pointer-events:none}
    .kop{display:flex;align-items:center;gap:10px;border-bottom:2px solid #4a3470;padding-bottom:8px;position:relative}
    .logo{width:44px;height:44px;border-radius:10px;background:#4a3470;color:#fff;font-weight:800;font-size:18px;display:grid;place-items:center}
    .kop strong{font-size:18px;font-style:italic;color:#4a3470;text-decoration:underline}
    .kode{text-align:right;font-size:11px;margin-top:6px;position:relative}
    h1{text-align:center;font-size:20px;margin:6px 0 16px;line-height:1.3;position:relative}
    .bio{display:flex;gap:18px;position:relative}
    .foto{width:34mm;height:45mm;flex-shrink:0;background:#ddd6ea;display:grid;place-items:center;text-align:center;color:#4a3470;font-size:11px;overflow:hidden}
    .foto img{width:100%;height:100%;object-fit:cover}
    .bio table{border-collapse:collapse}
    .bio td{padding:1px 0;vertical-align:top}
    .bio td:first-child{width:130px}
    .bio td:nth-child(2){width:14px}
    table.mk{width:100%;border-collapse:collapse;margin-top:18px;position:relative}
    table.mk th,table.mk td{border:1px solid #111;padding:3px 6px}
    table.mk th{text-align:center}
    table.mk td.c{text-align:center}
    .total td{font-weight:700;text-align:right}
    .bawah{display:flex;justify-content:space-between;gap:20px;margin-top:26px;position:relative}
    #qr{width:36mm;height:36mm}
    #qr svg{width:100%;height:100%}
    .ttd{text-align:center;min-width:60mm}
    .ttd .spasi{height:22mm}
    .cek{margin-top:10px;word-break:break-all}
    .catatan{font-weight:700;margin-top:12px}
    @media print{
      body{background:#fff}
      .bar{display:none}
      .kertas{margin:0;padding:0;width:auto;min-height:0}
    }
  </style>
</head>
<body>
<div class="bar">
  <button type="button" onclick="window.print()">Cetak / simpan PDF</button>
  <a href="<?= e($kembali) ?>">Kembali</a>
</div>
<div class="kertas">
  <div class="kop"><div class="logo">UG</div><strong>UG Connect</strong></div>
  <div class="kode"><?= e($kode) ?></div>
  <h1>KARTU RENCANA STUDI (KRS)<br>SEMESTER <?= e(strtoupper($label_periode)) ?></h1>

  <div class="bio">
    <div class="foto"><?php if ($foto_url): ?><img src="<?= e($foto_url) ?>" alt="Foto <?= e($mhs['nama']) ?>"><?php else: ?><span>Foto belum<br>diunggah</span><?php endif; ?></div>
    <table>
      <tr><td>NAMA</td><td>:</td><td><?= e($mhs['nama']) ?></td></tr>
      <tr><td>NPM</td><td>:</td><td><?= e($mhs['nim_nip'] ?? '-') ?></td></tr>
      <tr><td>FAKULTAS</td><td>:</td><td><?= e(ak_fakultas_dari_prodi($mhs['prodi'])) ?></td></tr>
      <tr><td>JURUSAN</td><td>:</td><td><?= e($mhs['prodi'] ?: '-') ?></td></tr>
      <tr><td>JUMLAH SEMESTER</td><td>:</td><td><?= $smt_ke > 0 ? $smt_ke : '-' ?></td></tr>
      <tr><td>KELAS</td><td>:</td><td><?= e($kelas_mhs) ?></td></tr>
      <tr><td>TAHUN</td><td>:</td><td><?= e($label_periode) ?></td></tr>
    </table>
  </div>

  <table class="mk">
    <tr><th>No.</th><th>KODE MK</th><th>NAMA MK</th><th>KELAS AMBIL</th><th>SKS</th></tr>
    <?php foreach ($krs as $i => $r): ?>
      <tr>
        <td class="c"><?= $i + 1 ?>.</td>
        <td class="c"><?= e($r['kode_mk']) ?></td>
        <td><?= e($r['matkul']) ?></td>
        <td class="c"><?= e(ak_kelompok_kelas($r['kode_kelas'])) ?></td>
        <td class="c"><?= (int) $r['sks'] ?></td>
      </tr>
    <?php endforeach; ?>
    <tr class="total"><td colspan="4">TOTAL SKS :</td><td class="c"><?= $total_sks ?></td></tr>
  </table>

  <div class="bawah">
    <div>
      <div id="qr"></div>
      <div class="cek">Cek Validasi:<br><?= e($link_validasi) ?></div>
    </div>
    <div class="ttd">
      <div><?= e(ak_tgl_panjang($kini)) ?></div>
      <div class="spasi"></div>
      <div>BAAK</div>
    </div>
  </div>
  <p class="catatan">*KRS ini wajib dicetak/diprint oleh mahasiswa</p>
</div>

<script src="<?= e(url('assets/qrcode.js')) ?>"></script>
<script>
  (function () {
    var tujuan = document.getElementById('qr');
    try {
      var qr = qrcode(0, 'M');
      qr.addData(<?= json_encode($link_validasi, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>);
      qr.make();
      tujuan.innerHTML = qr.createSvgTag(4, 0);
    } catch (err) {
      tujuan.textContent = '';
    }
  })();
</script>
</body>
</html>
