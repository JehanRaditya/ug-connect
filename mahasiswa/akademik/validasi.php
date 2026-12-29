<?php
// Halaman validasi KRS (nomor 3): dibuka dari QR code atau tautan di lembar cetak KRS.
// Sengaja tanpa login supaya pihak lain (mis. dosen wali) bisa memeriksa keaslian KRS.
// Hanya menampilkan data ringkas: nama, NPM, prodi, periode, jumlah mata kuliah, total SKS.
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/akademik_helpers.php';

$kode = strtolower(trim((string) ($_GET['kode'] ?? '')));
$hit = $kode !== '' ? ak_cari_krs_dari_kode($kode) : null;
$data = null;
if ($hit) {
    $mhs = query_one('SELECT nama, nim_nip, prodi FROM users WHERE id = ?', [(int) $hit['mahasiswa_id']]);
    $krs = ak_krs_cetak((int) $hit['mahasiswa_id'], $hit['tahun_ajaran'], $hit['semester']);
    if ($mhs && $krs) {
        $data = [
            'mhs' => $mhs,
            'periode' => ak_periode_label($hit['tahun_ajaran'], $hit['semester']),
            'jumlah' => count($krs),
            'sks' => array_sum(array_map(fn($r) => (int) $r['sks'], $krs)),
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Validasi KRS - UG Connect</title>
  <style>
    body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f6f2fb;font-family:Arial,Helvetica,sans-serif;color:#222}
    .kartu{background:#fff;border:1px solid #d9c9f0;border-radius:16px;padding:28px;width:min(440px,92vw)}
    h1{margin:0 0 4px;font-size:20px;color:#4a3470}
    .ok{display:inline-block;padding:4px 12px;border-radius:999px;font-weight:700;background:#d9f2de;color:#14532d}
    .tidak{display:inline-block;padding:4px 12px;border-radius:999px;font-weight:700;background:#fbdcda;color:#7f1d1d}
    dl{display:grid;grid-template-columns:120px 1fr;gap:6px 10px;margin:16px 0 0}
    dt{color:#666}
    dd{margin:0;font-weight:700}
    p{color:#555}
  </style>
</head>
<body>
  <div class="kartu">
    <h1>Validasi KRS</h1>
    <?php if ($data): ?>
      <span class="ok">KRS valid</span>
      <dl>
        <dt>Nama</dt><dd><?= e($data['mhs']['nama']) ?></dd>
        <dt>NPM</dt><dd><?= e($data['mhs']['nim_nip'] ?? '-') ?></dd>
        <dt>Jurusan</dt><dd><?= e($data['mhs']['prodi'] ?: '-') ?></dd>
        <dt>Periode</dt><dd><?= e($data['periode']) ?></dd>
        <dt>Mata kuliah</dt><dd><?= (int) $data['jumlah'] ?></dd>
        <dt>Total SKS</dt><dd><?= (int) $data['sks'] ?></dd>
        <dt>Kode</dt><dd><?= e($kode) ?></dd>
      </dl>
    <?php else: ?>
      <span class="tidak">Kode tidak ditemukan</span>
      <p>Kode validasi tidak cocok dengan KRS mana pun. Periksa kembali kode atau QR code pada lembar KRS.</p>
    <?php endif; ?>
  </div>
</body>
</html>
