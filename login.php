<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect(dashboard_path(current_user()['role']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = strtolower(post('email'));
    $password = (string) ($_POST['password'] ?? '');

    $user = query_one('SELECT * FROM users WHERE email = ?', [$email]);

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
<div class="login-shell">
  <section class="login-brand">
    <div class="login-brand-head">
      <div class="login-brand-logo" aria-hidden="true">UG</div>
      <div>
        <strong><?= e(get_setting('nama_situs', 'UG Connect')) ?></strong>
        <div class="login-brand-sub">One Platform, Infinite Possibilities</div>
      </div>
    </div>
    <h1>Semua kebutuhan kuliahmu, satu tempat.</h1>
    <p>Jadwal, materi, komunitas, dan informasi kampus Universitas Gunadarma dalam satu aplikasi.</p>
    <div class="login-pills">
      <span class="login-pill">Akademik & V-Class</span>
      <span class="login-pill">Smart Planner</span>
      <span class="login-pill">Campus Event</span>
    </div>
  </section>

  <section class="login-panel">
    <div class="login-box">
      <h2>Masuk</h2>
      <p class="login-subtitle">Gunakan akun Universitas Gunadarma kamu.</p>

      <form method="post">
        <?= csrf_field() ?>
        <label>Email
          <input type="email" name="email" value="<?= old('email') ?>" placeholder="nama@student.gunadarma.ac.id" required>
        </label>
        <label>Kata sandi
          <input type="password" name="password" placeholder="Masukkan kata sandi" required>
        </label>
        <div class="login-meta-row">
          <label style="margin:0;font-weight:400;">
            <input type="checkbox" name="ingat_saya" value="1"> Ingat saya
          </label>
          <span style="color:var(--teks-redup);">Hubungi admin jika lupa sandi</span>
        </div>
        <button type="submit" class="login-submit">Masuk</button>
      </form>

      <p class="login-admin-note">Pembuatan akun hanya dilakukan oleh admin.</p>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>