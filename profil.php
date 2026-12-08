<?php
require 'includes/init.php';
if (empty($_SESSION['user_id'])) redirect('login.php');
$uid = (int)$_SESSION['user_id'];
$errData = []; $errPass = [];

$st = $pdo->prepare("SELECT username, nama_lengkap, role, password FROM users WHERE id = ?");
$st->execute([$uid]);
$me = $st->fetch();
if (!$me) redirect('logout.php');
$form = ['nama_lengkap' => $me['nama_lengkap'], 'username' => $me['username']];
// Hanya admin yang boleh mengubah nama & username sendiri. Guru dan murid cukup bisa ganti password;
// nama dan username mereka diatur admin (Admin > Pengguna).
$bolehUbahData = $me['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = (string)($_POST['aksi'] ?? '');
    if ($aksi === 'data' && !$bolehUbahData) {
        flash('danger', 'Nama dan username hanya bisa diubah oleh admin.');
        redirect('profil.php');
    } elseif ($aksi === 'data') {
        $nama = trim((string)($_POST['nama_lengkap'] ?? '')); $un = trim((string)($_POST['username'] ?? ''));
        $form = ['nama_lengkap' => $nama, 'username' => $un];
        if ($nama === '' || mb_strlen($nama) > 100) $errData[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $un)) $errData[] = 'Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.';
        if (!verifikasi_password($me['password'], (string)($_POST['sekarang'] ?? ''))) $errData[] = 'Password yang kamu isi tidak cocok.';
        if (!$errData) {
            $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?");
            $c->execute([$un, $uid]);
            if ($c->fetchColumn()) $errData[] = 'Username sudah dipakai orang lain.';
        }
        if (!$errData) {
            $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ? WHERE id = ?")->execute([$nama, $un, $uid]);
            $_SESSION['nama'] = $nama;
            flash('success', 'Data akun diperbarui. Gunakan username baru saat masuk berikutnya.');
            redirect('profil.php');
        }
    } elseif ($aksi === 'password') {
        $lama = (string)($_POST['lama'] ?? ''); $baru = (string)($_POST['baru'] ?? ''); $ulang = (string)($_POST['ulang'] ?? '');
        if (!verifikasi_password($me['password'], $lama)) $errPass[] = 'Password lama tidak cocok.';
        if (strlen($baru) < 6) $errPass[] = 'Password baru minimal 6 karakter.';
        if ($baru !== $ulang) $errPass[] = 'Ulangi password baru dengan sama persis.';
        if (!$errPass) {
            $pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($baru, PASSWORD_DEFAULT), $uid]);
            flash('success', 'Password berhasil diganti.');
            redirect('profil.php');
        }
    }
}
page_header('Profil');
judul('Profil', $bolehUbahData ? 'Kelola nama, username, dan password akunmu.' : 'Lihat data akunmu dan ganti password.');
?>
<div class="row g-3">
  <div class="col-lg-4"><div class="cx text-center">
    <?= avatar($me['nama_lengkap'], $uid, 'lg') ?>
    <h2 class="h5 fw-bold mt-3 mb-0"><?= e($me['nama_lengkap']) ?></h2>
    <div class="text-muted">@<?= e($me['username']) ?></div>
    <span class="chip c-ink mt-2"><?= role_label($me['role']) ?></span>
  </div></div>
  <div class="col-lg-8 d-flex flex-column gap-3">
<?php if ($bolehUbahData): ?>
    <form method="POST" class="cx"><?= csrf_field() ?><input type="hidden" name="aksi" value="data">
      <h2 class="h6 fw-bold mb-3">Ubah nama &amp; username</h2>
      <?php foreach ($errData as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Nama lengkap</label><input name="nama_lengkap" class="form-control" maxlength="100" value="<?= e($form['nama_lengkap']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Username</label><input name="username" class="form-control" maxlength="50" value="<?= e($form['username']) ?>" required autocomplete="username"></div>
      </div>
      <div class="mb-3"><label class="form-label">Password sekarang <span class="muted">(untuk konfirmasi)</span></label>
        <input type="password" name="sekarang" class="form-control" required autocomplete="current-password"></div>
      <button class="btn btn-ink">Simpan perubahan</button>
    </form>
<?php else: ?>
    <div class="cx">
      <h2 class="h6 fw-bold mb-3">Data akun</h2>
      <div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nama lengkap</label><div class="form-control bg-light"><?= e($me['nama_lengkap']) ?></div></div>
        <div class="col-md-6"><label class="form-label">Username</label><div class="form-control bg-light"><?= e($me['username']) ?></div></div>
      </div>
      <p class="small2 muted mt-3 mb-0"><i class="bi bi-lock"></i> Nama dan username diatur oleh admin. Kalau ada yang salah, minta admin untuk memperbaikinya.</p>
    </div>
<?php endif; ?>
    <form method="POST" class="cx"><?= csrf_field() ?><input type="hidden" name="aksi" value="password">
      <h2 class="h6 fw-bold mb-3">Ganti password</h2>
      <?php foreach ($errPass as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
      <div class="mb-3"><label class="form-label">Password lama</label><input type="password" name="lama" class="form-control" required autocomplete="current-password"></div>
      <div class="row g-3 mb-3">
        <div class="col-md-6"><label class="form-label">Password baru</label><input type="password" name="baru" class="form-control" required autocomplete="new-password"></div>
        <div class="col-md-6"><label class="form-label">Ulangi password baru</label><input type="password" name="ulang" class="form-control" required autocomplete="new-password"></div>
      </div>
      <button class="btn btn-ink">Simpan password</button>
    </form>
  </div>
</div>
<?php page_footer();
