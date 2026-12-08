<?php
require '../includes/init.php';
require_role('admin');

$id = (int)($_GET['id'] ?? 0);
$u = ['username' => '', 'nama_lengkap' => '', 'role' => 'siswa', 'pembimbing_id' => null, 'aktif' => 1];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$id]);
    $u = $st->fetch();
    if (!$u) { flash('danger', 'Pengguna tidak ditemukan.'); redirect('admin/users.php'); }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama = trim($_POST['nama_lengkap'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? '';
    $pass = $_POST['password'] ?? '';
    $aktif = isset($_POST['aktif']) ? 1 : 0;
    $pemb = (int)($_POST['pembimbing_id'] ?? 0) ?: null;
    if ($role !== 'siswa') $pemb = null;
    $u = ['username' => $username, 'nama_lengkap' => $nama, 'role' => $role, 'pembimbing_id' => $pemb, 'aktif' => $aktif];

    if ($nama === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) $errors[] = 'Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.';
    if (!in_array($role, ['admin', 'pengajar', 'siswa'], true)) $errors[] = 'Peran tidak valid.';
    if ($id === (int)$_SESSION['user_id'] && ($role !== 'admin' || !$aktif)) $errors[] = 'Kamu tidak bisa mengubah peran atau menonaktifkan akunmu sendiri.';
    if ($pass !== '' && strlen($pass) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($pemb) {
        $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role = 'pengajar'");
        $c->execute([$pemb]);
        if (!$c->fetchColumn()) $errors[] = 'Pembimbing harus berupa pengajar.';
    }
    $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?");
    $c->execute([$username, $id]);
    if ($c->fetchColumn()) $errors[] = 'Username sudah dipakai.';

    if (!$errors) {
        if ($id) {
            $sql = "UPDATE users SET nama_lengkap = ?, username = ?, role = ?, pembimbing_id = ?, aktif = ?" . ($pass !== '' ? ", password = ?" : "") . " WHERE id = ?";
            $par = [$nama, $username, $role, $pemb, $aktif];
            if ($pass !== '') $par[] = password_hash($pass, PASSWORD_DEFAULT);
            $par[] = $id;
            $pdo->prepare($sql)->execute($par);
            if ($role !== 'pengajar') $pdo->prepare("UPDATE users SET pembimbing_id = NULL WHERE pembimbing_id = ?")->execute([$id]);
            flash('success', 'Data pengguna disimpan.');
            redirect('admin/users.php');
        }
        $plain = $pass !== '' ? $pass : buat_password();
        $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, pembimbing_id, aktif) VALUES (?, ?, ?, ?, ?, ?)")
            ->execute([$username, password_hash($plain, PASSWORD_DEFAULT), $nama, $role, $pemb, $aktif]);
        $_SESSION['kartu'] = [['nama' => $nama, 'username' => $username, 'password' => $plain, 'role' => $role]];
        redirect('admin/kartu.php');
    }
}
$pengajar = $pdo->query("SELECT id, nama_lengkap FROM users WHERE role = 'pengajar' AND aktif = 1 ORDER BY nama_lengkap")->fetchAll();

page_header($id ? 'Ubah pengguna' : 'Tambah pengguna', 'admin/users.php');
judul($id ? 'Ubah pengguna' : 'Tambah pengguna');
foreach ($errors as $er) echo '<div class="alert alert-danger py-2">' . e($er) . '</div>';
?>
<form method="POST" class="cx" style="max-width:560px"><?= csrf_field() ?>
  <div class="mb-3"><label class="form-label">Nama lengkap</label>
    <input name="nama_lengkap" class="form-control" value="<?= e($u['nama_lengkap']) ?>" required></div>
  <div class="mb-3"><label class="form-label">Username</label>
    <input name="username" class="form-control" value="<?= e($u['username']) ?>" required autocomplete="off"></div>
  <div class="mb-3"><label class="form-label"><?= $id ? 'Password baru' : 'Password' ?></label>
    <input type="text" name="password" class="form-control" autocomplete="off">
    <div class="form-text"><?= $id ? 'Kosongkan jika tidak ingin mengubah password.' : 'Kosongkan supaya dibuatkan password acak. Setelah disimpan, password tampil sekali di kartu akun.' ?></div></div>
  <div class="mb-3"><label class="form-label">Peran</label>
    <select name="role" id="role" class="form-select">
      <?php foreach (['siswa' => 'Murid', 'pengajar' => 'Pengajar', 'admin' => 'Admin'] as $k => $l): ?>
        <option value="<?= $k ?>" <?= $u['role'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
    </select></div>
  <div class="mb-3" id="boxPemb"><label class="form-label">Pembimbing</label>
    <select name="pembimbing_id" class="form-select">
      <option value="">– Belum ditentukan –</option>
      <?php foreach ($pengajar as $p): ?>
        <option value="<?= (int)$p['id'] ?>" <?= (int)$u['pembimbing_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= e($p['nama_lengkap']) ?></option><?php endforeach; ?>
    </select></div>
  <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" name="aktif" id="aktif" <?= $u['aktif'] ? 'checked' : '' ?>>
    <label class="form-check-label" for="aktif">Akun aktif (bisa masuk)</label></div>
  <button class="btn btn-ink">Simpan</button> <a href="users.php" class="btn btn-line">Batal</a>
</form>
<script>
var r = document.getElementById('role'), b = document.getElementById('boxPemb');
function t() { b.style.display = r.value === 'siswa' ? '' : 'none'; }
r.addEventListener('change', t); t();
</script>
<?php page_footer();
