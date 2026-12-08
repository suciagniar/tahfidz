<?php
require '../includes/init.php';
require_role('siswa');
csrf_check();
$st = $pdo->prepare("DELETE FROM setoran WHERE id = ? AND siswa_id = ? AND status = 'pending'");
$st->execute([(int)($_POST['id'] ?? 0), $_SESSION['user_id']]);
$st->rowCount() ? flash('success', 'Setoran dibatalkan.') : flash('warning', 'Setoran tidak bisa dibatalkan.');
redirect('siswa/dashboard.php');
