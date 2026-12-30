<?php
// Dipakai mahasiswa untuk membuat grup belajar
require_once __DIR__ . '/../../includes/auth.php';
$me = require_role('mahasiswa');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama      = post('nama');
    $deskripsi = post('deskripsi');

    if ($nama === '' || mb_strlen($nama) > 100) {
        flash_set('error', 'Nama grup wajib diisi, maksimal 100 karakter.');
        redirect('mahasiswa/community/grup_buat.php');
    }
    execute('INSERT INTO grup (nama, deskripsi, pembuat_id) VALUES (?, ?, ?)', [$nama, $deskripsi, $me['id']]);
    // Pembuat langsung menjadi anggota
    $baru = query_one('SELECT MAX(id) AS id FROM grup WHERE pembuat_id = ?', [$me['id']]);
    execute('INSERT IGNORE INTO anggota_grup (grup_id, user_id) VALUES (?, ?)', [$baru['id'], $me['id']]);
    flash_set('success', 'Grup berhasil dibuat.');
    redirect('mahasiswa/community/community.php');
}

$page_title = 'Buat Grup';
require __DIR__ . '/../../includes/header.php';
?>
<div class="card">
  <h2>Buat grup belajar</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nama grup <input name="nama" maxlength="100" required></label>
    <label>Deskripsi <textarea name="deskripsi" rows="4" style="width:100%"></textarea></label>
    <button type="submit">Buat grup</button>
    <a href="<?= e(url('mahasiswa/community/community.php')) ?>">Batal</a>
  </form>
</div>
<?php require __DIR__ . '/../../includes/footer.php'; ?>