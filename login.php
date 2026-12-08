<?php
require 'includes/init.php';
if (!empty($_SESSION['user_id'])) redirect($_SESSION['role'] . '/dashboard.php');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    $pw = (string)($_POST['password'] ?? '');
    $cocok = false;
    if ($u) {
        if (password_get_info($u['password'])['algo'] !== null) {
            $cocok = password_verify($pw, $u['password']);
        } elseif (hash_equals((string)$u['password'], $pw)) {
            // Password lama masih teks biasa (mis. dari data awal). Terima sekali, lalu simpan dalam bentuk hash.
            $cocok = true;
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        }
    }
    if ($cocok) {
        if (!(int)$u['aktif']) {
            $error = 'Akun ini sedang dinonaktifkan. Hubungi admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['role'] = $u['role'];
            $_SESSION['nama'] = $u['nama_lengkap'];
            redirect($u['role'] . '/dashboard.php');
        }
    } else {
        $error = 'Username atau password salah.';
    }
}
html_head('Masuk');
?>
<body>
<div class="login">
  <section class="login-art pola">
    <a class="brand p-0" href="#"><span class="logo arab">ح</span><span>Tahfidz</span></a>
    <div>
      <div class="arab bsm">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</div>
      <h2>Setoran tercatat, guru menilai, hafalan terus tumbuh.</h2>
      <p>Pantau perjalanan 30 juz setiap murid dalam satu tempat.</p>
    </div>
    <small class="text-white-50">Akun dibuat oleh admin.</small>
  </section>
  <section class="login-form">
    <form method="POST" autocomplete="on">
      <h1 class="h3 fw-bold mb-1">Selamat datang</h1>
      <p class="text-muted mb-4">Masuk dengan username dan password dari admin.</p>
      <?php if ($error): ?><div class="alert alert-danger py-2"><i class="bi bi-exclamation-circle"></i> <?= e($error) ?></div><?php endif; ?>
      <div class="mb-3"><label class="form-label" for="un">Username</label>
        <input id="un" type="text" name="username" class="form-control form-control-lg" required autofocus autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>"></div>
      <div class="mb-4"><label class="form-label" for="pw">Password</label>
        <div class="input-group"><input id="pw" type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password">
          <button type="button" class="btn btn-line" data-toggle-pass="pw" aria-label="Lihat password"><i class="bi bi-eye"></i></button></div></div>
      <button class="btn btn-ink btn-lg w-100">Masuk</button>
      <p class="text-muted small mt-3 mb-0">Lupa password? Minta admin untuk meresetnya.</p>
    </form>
  </section>
</div>
<script src="<?= url('assets/app.js') ?>?v=<?= @filemtime(__DIR__ . '/assets/app.js') ?: 1 ?>"></script>
</body></html>
