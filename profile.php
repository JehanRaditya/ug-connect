<?php
require_once __DIR__ . '/includes/auth.php';

// Wajib login (semua peran: mahasiswa, dosen, admin)
$me = require_login();
$user_id = (int) $me['id'];

// Proses form POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = post('aksi');

    if ($aksi === 'update_profil') {
        $nama    = post('nama');
        $email   = post('email');
        $nim_nip = post('nim_nip');
        $prodi   = post('prodi');

        if ($nama === '' || $email === '') {
            flash_set('error', 'Nama lengkap dan email wajib diisi.');
            redirect('profile.php');
        }

        if (!valid_email($email)) {
            flash_set('error', 'Format email tidak valid.');
            redirect('profile.php');
        }

        // Cek apakah email sudah dipakai akun lain
        $cek_email = query_one(
            'SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1',
            [$email, $user_id]
        );
        if ($cek_email) {
            flash_set('error', 'Email sudah digunakan oleh akun lain.');
            redirect('profile.php');
        }

        // Cek apakah NIM/NIP sudah dipakai akun lain (jika diisi)
        if ($nim_nip !== '') {
            $cek_nim = query_one(
                'SELECT id FROM users WHERE nim_nip = ? AND id != ? LIMIT 1',
                [$nim_nip, $user_id]
            );
            if ($cek_nim) {
                flash_set('error', 'NIM/NIP sudah terdaftar pada akun lain.');
                redirect('profile.php');
            }
        }

        $stmt = db()->prepare(
            'UPDATE users SET nama = ?, email = ?, nim_nip = ?, prodi = ? WHERE id = ?'
        );
        $stmt->execute([
            $nama,
            $email,
            $nim_nip !== '' ? $nim_nip : null,
            $prodi !== '' ? $prodi : null,
            $user_id,
        ]);

        // Perbarui session agar nama & email di topbar langsung berubah
        $_SESSION['user']['nama']  = $nama;
        $_SESSION['user']['email'] = $email;

        flash_set('success', 'Profil berhasil diperbarui.');
        redirect('profile.php');
    }

    if ($aksi === 'ubah_sandi') {
        $sandi_lama  = (string) ($_POST['sandi_lama'] ?? '');
        $sandi_baru  = (string) ($_POST['sandi_baru'] ?? '');
        $sandi_baru2 = (string) ($_POST['sandi_baru2'] ?? '');

        if ($sandi_lama === '' || $sandi_baru === '' || $sandi_baru2 === '') {
            flash_set('error', 'Semua kolom kata sandi wajib diisi.');
            redirect('profile.php');
        }

        if ($sandi_baru !== $sandi_baru2) {
            flash_set('error', 'Konfirmasi kata sandi baru tidak cocok.');
            redirect('profile.php');
        }

        if (!valid_password($sandi_baru)) {
            flash_set('error', 'Kata sandi baru minimal 8 karakter serta mengandung huruf dan angka.');
            redirect('profile.php');
        }

        $row = query_one('SELECT password_hash FROM users WHERE id = ? LIMIT 1', [$user_id]);
        if (!$row || !password_verify($sandi_lama, $row['password_hash'])) {
            flash_set('error', 'Kata sandi saat ini tidak sesuai.');
            redirect('profile.php');
        }

        $stmt = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([password_hash($sandi_baru, PASSWORD_DEFAULT), $user_id]);

        flash_set('success', 'Kata sandi berhasil diperbarui.');
        redirect('profile.php');
    }
}

// Ambil data terbaru user dari database
$profil = query_one(
    'SELECT id, nama, email, role, nim_nip, prodi, foto, status, created_at
     FROM users
     WHERE id = ?
     LIMIT 1',
    [$user_id]
);

if (!$profil) {
    logout_user();
    flash_set('error', 'Data akun tidak ditemukan.');
    redirect('login.php');
}

$role = $profil['role'];
$label_peran = match ($role) {
    'admin' => 'Admin',
    'dosen' => 'Dosen',
    default => 'Mahasiswa',
};
$label_id = match ($role) {
    'dosen' => 'NIP',
    'mahasiswa' => 'NIM',
    default => 'ID / NIP',
};
$label_unit = $role === 'admin' ? 'Unit / Keterangan' : 'Program Studi';

$page_title = 'Profile';
require __DIR__ . '/includes/header.php';
?>

<div class="card">
  <div class="item" style="margin-top:0; align-items:center;">
    <div style="display:flex; align-items:center; gap:14px;">
      <div class="avatar" style="width:52px; height:52px; font-size:18px; flex-shrink:0;" aria-hidden="true">
        <?= e(inisial($profil['nama'])) ?>
      </div>
      <div>
        <h1 style="margin:0 0 4px;"><?= e($profil['nama']) ?></h1>
        <span style="color:var(--teks-redup);"><?= e($profil['email']) ?></span>
      </div>
    </div>
    <span class="badge"><?= e($label_peran) ?></span>
  </div>

  <div class="stats" style="margin-top:16px;">
    <div class="card" style="margin-bottom:0;">
      <span><?= e($label_id) ?></span>
      <strong><?= e($profil['nim_nip'] ?: '-') ?></strong>
    </div>
    <div class="card" style="margin-bottom:0;">
      <span><?= e($label_unit) ?></span>
      <strong><?= e($profil['prodi'] ?: '-') ?></strong>
    </div>
    <div class="card" style="margin-bottom:0;">
      <span>Status Akun</span>
      <strong><?= e(ucfirst($profil['status'])) ?></strong>
    </div>
  </div>
</div>

<div class="grid">
  <div class="card">
    <h2>Informasi Profil</h2>
    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="update_profil">

      <label for="nama">Nama Lengkap</label>
      <input id="nama" name="nama" type="text" value="<?= e($profil['nama']) ?>" required>

      <label for="email">Email</label>
      <input id="email" name="email" type="email" value="<?= e($profil['email']) ?>" required>

      <label for="nim_nip"><?= e($label_id) ?></label>
      <input id="nim_nip" name="nim_nip" type="text" value="<?= e($profil['nim_nip'] ?? '') ?>">

      <label for="prodi"><?= e($label_unit) ?></label>
      <input id="prodi" name="prodi" type="text" value="<?= e($profil['prodi'] ?? '') ?>">

      <button type="submit" class="btn">Simpan Perubahan</button>
    </form>
  </div>

  <div class="card">
    <h2>Ubah Kata Sandi</h2>
    <form method="post" action="">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="ubah_sandi">

      <label for="sandi_lama">Kata Sandi Saat Ini</label>
      <input id="sandi_lama" name="sandi_lama" type="password" autocomplete="current-password" required>

      <label for="sandi_baru">Kata Sandi Baru</label>
      <input id="sandi_baru" name="sandi_baru" type="password" autocomplete="new-password" required>

      <label for="sandi_baru2">Konfirmasi Kata Sandi Baru</label>
      <input id="sandi_baru2" name="sandi_baru2" type="password" autocomplete="new-password" required>

      <p style="font-size:12px; color:var(--teks-redup); margin-top:4px;">
        Minimal 8 karakter, mengandung huruf dan angka.
      </p>

      <button type="submit" class="btn btn-muda">Perbarui Kata Sandi</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>