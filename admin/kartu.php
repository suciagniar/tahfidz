<?php
require '../includes/init.php';
require_role('admin');

$kartu = $_SESSION['kartu'] ?? [];
unset($_SESSION['kartu']);   // hanya tampil sekali

page_header('Kartu akun', 'admin/users.php');
if (!$kartu) {
    judul('Kartu akun');
    echo kosong('shield-lock', 'Tidak ada kartu untuk ditampilkan', 'Password hanya tampil sekali setelah akun dibuat atau direset. Reset password lagi bila perlu.');
    echo '<p class="mt-3"><a class="btn btn-line" href="users.php">Kembali ke Pengguna</a></p>';
    page_footer();
    exit;
}
judul('Kartu akun', 'Catat atau cetak sekarang. Password tidak bisa dilihat lagi setelah halaman ini ditutup.',
  '<button class="btn btn-ink" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button><a class="btn btn-line" href="users.php">Selesai</a>');
$login = (isset($_SERVER['HTTPS']) ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE_URL . 'login.php';
?>
<div class="row g-3">
  <?php foreach ($kartu as $k): ?>
  <div class="col-md-6 col-xl-4"><div class="kartu-akun">
    <div class="d-flex justify-content-between align-items-center mb-2"><b>Tahfidz</b><span class="chip c-ink"><?= role_label($k['role']) ?></span></div>
    <div class="fw-bold mb-2"><?= e($k['nama']) ?></div>
    <div class="small2 muted">Username</div><div class="kv mb-2"><?= e($k['username']) ?></div>
    <div class="small2 muted">Password</div><div class="kv mb-2"><?= e($k['password']) ?></div>
    <div class="small2 muted">Masuk di <?= e($login) ?></div>
  </div></div>
  <?php endforeach; ?>
</div>
<?php page_footer();
