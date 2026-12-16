<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(dashboard_path(current_user()['role']));
}

if (get_setting('pendaftaran_dibuka', '1') !== '1') {
    flash_set('error', 'Pendaftaran akun baru sedang ditutup.');
    redirect('login.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama    = post('nama');
    $email   = strtolower(post('email'));
    $nim_nip = post('nim_nip');
    $role    = post('role');
    $pw      = (string) ($_POST['password'] ?? '');
    $pw2     = (string) ($_POST['password2'] ?? '');

    $errors = [];
    if ($nama === '' || mb_strlen($nama) > 100)        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    if (!valid_email($email))                          $errors[] = 'Format email tidak valid.';
    if (!in_array($role, ['mahasiswa', 'dosen'], true)) $errors[] = 'Peran tidak valid.';   // admin TIDAK bisa daftar sendiri
    if ($nim_nip === '' || mb_strlen($nim_nip) > 30)   $errors[] = 'NIM/NIP wajib diisi.';
    if (!valid_password($pw))                          $errors[] = 'Kata sandi minimal 8 karakter, berisi huruf dan angka.';
    if ($pw !== $pw2)                                  $errors[] = 'Konfirmasi kata sandi tidak sama.';
    if (!$errors && query_one('SELECT id FROM users WHERE email = ?', [$email])) {
        $errors[] = 'Email sudah terdaftar.';
    }
    if (!$errors && query_one('SELECT id FROM users WHERE nim_nip = ?', [$nim_nip])) {
        $errors[] = 'NIM/NIP sudah terdaftar.';
    }

    if ($errors) {
        old_set($_POST);
        flash_set('error', implode(' ', $errors));
        redirect('register.php');
    }

    execute(
        'INSERT INTO users (nama, email, password_hash, role, nim_nip) VALUES (?, ?, ?, ?, ?)',
        [$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $nim_nip]
    );
    old_clear();
    flash_set('success', 'Pendaftaran berhasil. Silakan masuk.');
    redirect('login.php');
}

$page_title = 'Daftar';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:480px;margin:auto">
  <h2>Daftar akun</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nama lengkap <input name="nama" value="<?= old('nama') ?>" required></label>
    <label>Email <input type="email" name="email" value="<?= old('email') ?>" required></label>
    <label>Peran
      <select name="role">
        <option value="mahasiswa">Mahasiswa</option>
        <option value="dosen" <?= old('role') === 'dosen' ? 'selected' : '' ?>>Dosen</option>
      </select>
    </label>
    <label>NIM / NIP <input name="nim_nip" value="<?= old('nim_nip') ?>" required></label>
    <label>Kata sandi <input type="password" name="password" required></label>
    <label>Ulangi kata sandi <input type="password" name="password2" required></label>
    <button type="submit">Daftar</button>
  </form>
  <p>Sudah punya akun? <a href="<?= e(url('login.php')) ?>">Masuk</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
