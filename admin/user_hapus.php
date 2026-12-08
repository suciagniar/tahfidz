<?php
require '../includes/init.php';
require_role('admin');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id === (int)$_SESSION['user_id']) {
    flash('danger', 'Kamu tidak bisa menghapus akunmu sendiri.');
    redirect('admin/users.php');
}
try {
    $pdo->beginTransaction();
    $pdo->prepare("UPDATE users SET pembimbing_id = NULL WHERE pembimbing_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);
    $pdo->commit();
    flash('success', 'Pengguna dihapus.');
} catch (PDOException $e) {
    $pdo->rollBack();
    flash('danger', 'Pengguna ini sudah punya data setoran atau absensi, jadi tidak bisa dihapus. Nonaktifkan saja lewat tombol Ubah.');
}
redirect('admin/users.php');
