<?php
require '../includes/init.php';
require_role('admin');

$role = $_GET['role'] ?? '';
$q = trim($_GET['q'] ?? '');
$sql = "SELECT u.*, p.nama_lengkap AS pembimbing FROM users u LEFT JOIN users p ON p.id = u.pembimbing_id WHERE 1=1";
$par = [];
if (in_array($role, ['admin', 'pengajar', 'siswa'], true)) { $sql .= " AND u.role = ?"; $par[] = $role; }
if ($q !== '') { $sql .= " AND (u.nama_lengkap LIKE ? OR u.username LIKE ?)"; $par[] = "%$q%"; $par[] = "%$q%"; }
$st = $pdo->prepare($sql . " ORDER BY FIELD(u.role,'admin','pengajar','siswa'), u.nama_lengkap");
$st->execute($par);
$users = $st->fetchAll();

page_header('Pengguna');
judul('Pengguna', 'Akun dibuat di sini. Murid dan guru tinggal masuk dengan username dan password dari kamu.',
  '<a class="btn btn-line" href="user_import.php"><i class="bi bi-upload"></i> Impor massal</a><a class="btn btn-ink" href="user_form.php"><i class="bi bi-person-plus"></i> Tambah pengguna</a>');
?>
<div class="d-flex flex-wrap gap-2 justify-content-between mb-3">
  <div class="tabs">
    <?php foreach ([''=>'Semua','admin'=>'Admin','pengajar'=>'Pengajar','siswa'=>'Murid'] as $k => $l): ?>
      <a href="?role=<?= $k ?>&q=<?= urlencode($q) ?>" class="<?= $role === $k ? 'on' : '' ?>"><?= $l ?></a><?php endforeach; ?>
  </div>
  <form method="GET" class="d-flex gap-2"><input type="hidden" name="role" value="<?= e($role) ?>">
    <input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama atau username"><button class="btn btn-line"><i class="bi bi-search"></i></button></form>
</div>
<?php if (!$users): echo kosong('person-x', 'Tidak ada pengguna yang cocok'); else: ?>
<div class="cx flat"><div class="table-responsive"><table class="table">
  <thead><tr><th>Pengguna</th><th>Peran</th><th>Pembimbing</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($users as $u): ?>
    <tr>
      <td><div class="d-flex align-items-center gap-2"><?= avatar($u['nama_lengkap'], (int)$u['id'], 'sm') ?>
        <div><b><?= e($u['nama_lengkap']) ?></b><div class="small2 muted">@<?= e($u['username']) ?></div></div></div></td>
      <td><span class="chip c-ink"><?= role_label($u['role']) ?></span></td>
      <td><?php if ($u['role'] === 'siswa') echo $u['pembimbing'] ? e($u['pembimbing']) : '<span class="chip c-bad">Belum ada</span>'; else echo '–'; ?></td>
      <td><?= $u['aktif'] ? '<span class="chip c-ok">Aktif</span>' : '<span class="chip c-mute">Nonaktif</span>' ?></td>
      <td class="text-end text-nowrap">
        <a class="btn btn-sm btn-line" href="user_form.php?id=<?= (int)$u['id'] ?>">Ubah</a>
        <form class="d-inline" method="POST" action="user_reset.php" data-confirm="Buat password baru untuk <?= e($u['nama_lengkap']) ?>? Password lama tidak berlaku lagi.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-sm btn-line" title="Reset password"><i class="bi bi-key"></i></button></form>
        <?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?>
        <form class="d-inline" method="POST" action="user_hapus.php" data-confirm="Hapus <?= e($u['nama_lengkap']) ?>? Tindakan ini tidak bisa dibatalkan.">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$u['id'] ?>"><button class="btn btn-sm btn-bad" title="Hapus"><i class="bi bi-trash"></i></button></form>
        <?php endif; ?>
      </td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif; page_footer();
