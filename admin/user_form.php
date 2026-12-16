<?php
require_once __DIR__ . '/../includes/auth.php';
$me = require_role('admin');

$id   = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$edit = $id > 0 ? query_one('SELECT * FROM users WHERE id = ?', [$id]) : null;
if ($id > 0 && $edit === null) {
    flash_set('error', 'Pengguna tidak ditemukan.');
    redirect('admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama   = post('nama');
    $email  = strtolower(post('email'));
    $role   = post('role');
    $nim    = post('nim_nip');
    $prodi  = post('prodi');
    $pw     = (string) ($_POST['password'] ?? '');

    $errors = [];
    if ($nama === '' || mb_strlen($nama) > 100)                        $errors[] = 'Nama wajib diisi.';
    if (!valid_email($email))                                          $errors[] = 'Email tidak valid.';
    if (!in_array($role, ['mahasiswa', 'dosen', 'admin'], true))       $errors[] = 'Peran tidak valid.';
    if ($edit !== null && $id === $me['id'] && $role !== $edit['role'])
        $errors[] = 'Anda tidak bisa mengubah peran akun sendiri (agar tidak terkunci dari admin).';
    if ($edit === null && !valid_password($pw))                        $errors[] = 'Kata sandi minimal 8 karakter, berisi huruf dan angka.';
    if ($edit !== null && $pw !== '' && !valid_password($pw))          $errors[] = 'Kata sandi baru minimal 8 karakter, berisi huruf dan angka.';

    $dupe = query_one('SELECT id FROM users WHERE email = ? AND id <> ?', [$email, $id]);
    if ($dupe) $errors[] = 'Email sudah dipakai pengguna lain.';
    if ($nim !== '' && query_one('SELECT id FROM users WHERE nim_nip = ? AND id <> ?', [$nim, $id])) {
        $errors[] = 'NIM/NIP sudah dipakai pengguna lain.';
    }

    if ($errors) {
        old_set($_POST);
        flash_set('error', implode(' ', $errors));
        redirect('admin/user_form.php' . ($id ? '?id=' . $id : ''));
    }

    if ($edit === null) {
        execute(
            'INSERT INTO users (nama, email, password_hash, role, nim_nip, prodi) VALUES (?, ?, ?, ?, ?, ?)',
            [$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $role, $nim ?: null, $prodi ?: null]
        );
        flash_set('success', 'Pengguna ditambahkan.');
    } else {
        execute('UPDATE users SET nama = ?, email = ?, role = ?, nim_nip = ?, prodi = ? WHERE id = ?',
                [$nama, $email, $role, $nim ?: null, $prodi ?: null, $id]);
        if ($pw !== '') {
            execute('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
        }
        flash_set('success', 'Data pengguna diperbarui.');
    }
    old_clear();
    redirect('admin/users.php');
}

// Nilai awal form: isian lama (jika error) > data database > kosong
$v = fn(string $k) => isset($_SESSION['old'][$k]) ? old($k) : e($edit[$k] ?? '');
$roleNow = $_SESSION['old']['role'] ?? ($edit['role'] ?? 'mahasiswa');

$page_title = $edit ? 'Ubah Pengguna' : 'Tambah Pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="card" style="max-width:520px">
  <h2><?= e($page_title) ?></h2>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) $id ?>">
    <label>Nama <input name="nama" value="<?= $v('nama') ?>" required></label>
    <label>Email <input type="email" name="email" value="<?= $v('email') ?>" required></label>
    <label>Peran
      <select name="role">
        <?php foreach (['mahasiswa', 'dosen', 'admin'] as $r): ?>
          <option value="<?= $r ?>" <?= $roleNow === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>NIM / NIP <input name="nim_nip" value="<?= $v('nim_nip') ?>"></label>
    <label>Program studi <input name="prodi" value="<?= $v('prodi') ?>"></label>
    <label>Kata sandi <?= $edit ? '(kosongkan jika tidak diubah)' : '' ?>
      <input type="password" name="password" <?= $edit ? '' : 'required' ?>>
    </label>
    <button type="submit">Simpan</button>
    <a href="<?= e(url('admin/users.php')) ?>">Batal</a>
  </form>
</div>
<?php old_clear(); require __DIR__ . '/../includes/footer.php'; ?>
