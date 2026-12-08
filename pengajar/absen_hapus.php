<?php
require '../includes/init.php';
require_role('pengajar');
csrf_check();
$st = $pdo->prepare("DELETE FROM pertemuan WHERE id = ? AND pengajar_id = ?");
$st->execute([(int)($_POST['id'] ?? 0), (int)$_SESSION['user_id']]);
flash($st->rowCount() ? 'success' : 'danger', $st->rowCount() ? 'Pertemuan dihapus.' : 'Pertemuan tidak ditemukan.');
redirect('pengajar/absen.php');
