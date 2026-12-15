<?php
require_once __DIR__ . '/includes/auth.php';

// Sudah login? langsung ke dashboard.
if (current_user()) {
    redirect(dashboard_path(current_user()['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');

    $user = query_one('SELECT * FROM users WHERE email = ?', [$email]);

    // Pesan error sengaja dibuat sama agar penyerang tidak tahu email mana yang terdaftar.
    if ($user === null || !password_verify($password, $user['password_hash'])) {
        old_set(['email' => $email]);
        flash_set('error', 'Email atau kata sandi salah.');
        redirect('login.php');
    }
    if ($user['status'] !== 'aktif') {
        flash_set('error', 'Akun Anda tidak aktif. Hubungi admin.');
        redirect('login.php');
    }

    old_clear();
    login_user($user);
    redirect(dashboard_path($user['role']));
}

$page_title = 'Masuk';
require __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width:400px;margin:auto">
  <h2>Masuk</h2>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email
      <input type="email" name="email" value="<?= old('email') ?>" required>
    </label>
    <label>Kata sandi
      <input type="password" name="password" required>
    </label>
    <button type="submit">Masuk</button>
  </form>
  <p>Belum punya akun? <a href="<?= e(url('register.php')) ?>">Daftar</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
