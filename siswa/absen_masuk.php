<?php
require '../includes/init.php';
require_role('siswa');
csrf_check();
$uid = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);

tutup_pertemuan_kadaluarsa($pdo);
// Hanya boleh absen di pertemuan milik pembimbingnya, mode mandiri, dan timer masih jalan
$st = $pdo->prepare("SELECT p.id FROM pertemuan p JOIN users s ON s.id = ? AND s.aktif = 1 AND s.pembimbing_id = p.pengajar_id
    WHERE p.id = ? AND p.mode = 'mandiri' AND p.final = 0 AND p.buka_sampai > ?");
$st->execute([$uid, $id, date('Y-m-d H:i:s')]);
if (!$st->fetchColumn()) {
    flash('danger', 'Absen ini sudah ditutup atau tidak tersedia untukmu.');
    redirect('siswa/absen.php');
}
$ins = $pdo->prepare("INSERT IGNORE INTO absensi (pertemuan_id, siswa_id, status, via, waktu_absen) VALUES (?, ?, 'hadir', 'mandiri', ?)");
$ins->execute([$id, $uid, date('Y-m-d H:i:s')]);
flash($ins->rowCount() ? 'success' : 'warning', $ins->rowCount() ? 'Absenmu tercatat: Hadir. Barakallah.' : 'Kamu sudah tercatat di pertemuan ini.');
redirect('siswa/absen.php');
