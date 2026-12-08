<?php
require '../includes/init.php';
require_role('admin');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$st = $pdo->prepare("SELECT nama_lengkap, username, role FROM users WHERE id = ?");
$st->execute([$id]);
$u = $st->fetch();
if (!$u) { flash('danger', 'Pengguna tidak ditemukan.'); redirect('admin/users.php'); }

$plain = buat_password();
$pdo->prepare("UPDATE users SET password = ? WHERE id = ?")->execute([password_hash($plain, PASSWORD_DEFAULT), $id]);
$_SESSION['kartu'] = [['nama' => $u['nama_lengkap'], 'username' => $u['username'], 'password' => $plain, 'role' => $u['role']]];
redirect('admin/kartu.php');
