<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama   = post('nama_situs');
    $biaya  = post('biaya_layanan_persen');
    $maks   = post('maks_unggah_mb');
    $buka   = isset($_POST['pendaftaran_dibuka']) ? '1' : '0';

    $errors = [];
    if ($nama === '' || mb_strlen($nama) > 60)                          $errors[] = 'Nama situs wajib diisi (maksimal 60 karakter).';
    if (!ctype_digit($biaya) || (int) $biaya > 100)                     $errors[] = 'Biaya layanan harus angka 0-100.';
    if (!ctype_digit($maks) || (int) $maks < 1 || (int) $maks > 50)     $errors[] = 'Ukuran unggah maksimal harus 1-50 MB.';

    if ($errors) {
        flash_set('error', implode(' ', $errors));
        redirect('admin/settings.php');
    }

    $save = 'INSERT INTO pengaturan (kunci, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)';
    execute($save, ['nama_situs', $nama]);
    execute($save, ['biaya_layanan_persen', $biaya]);
    execute($save, ['maks_unggah_mb', $maks]);
    execute($save, ['pendaftaran_dibuka', $buka]);

    flash_set('success', 'Pengaturan disimpan.');
    redirect('admin/settings.php');
}

$page_title = 'Pengaturan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:520px">
  <h2>Pengaturan</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nama situs <input name="nama_situs" value="<?= e(get_setting('nama_situs')) ?>" required></label>
    <label>Biaya layanan marketplace (%) <input name="biaya_layanan_persen" value="<?= e(get_setting('biaya_layanan_persen', '0')) ?>" required></label>
    <label>Ukuran unggah maksimal (MB) <input name="maks_unggah_mb" value="<?= e(get_setting('maks_unggah_mb', '5')) ?>" required></label>
    <label style="font-weight:normal">
      <input type="checkbox" name="pendaftaran_dibuka" value="1" style="width:auto" <?= get_setting('pendaftaran_dibuka', '1') === '1' ? 'checked' : '' ?>>
      Pendaftaran akun baru dibuka
    </label>
    <button type="submit">Simpan</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
