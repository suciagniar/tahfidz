<?php
require '../includes/init.php';
require_role('pengajar');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$status = $_POST['status'] ?? '';
$catatan = trim($_POST['catatan'] ?? '');
$k = max(0, min(100, (int)($_POST['kelancaran'] ?? 0)));
$t = max(0, min(100, (int)($_POST['tajwid'] ?? 0)));

if (!in_array($status, ['valid', 'ulang', 'alpa'], true)) {
    flash('danger', 'Status tidak valid.');
} elseif ($status === 'ulang' && $catatan === '') {
    flash('danger', 'Isi catatan supaya murid tahu bagian mana yang perlu diulang.');
} else {
    if ($status !== 'valid') { $k = null; $t = null; }
    // Hanya murid bimbingan sendiri, dan hanya setoran yang masih menunggu.
    $st = $pdo->prepare("UPDATE setoran s JOIN users u ON u.id = s.siswa_id
        SET s.status = ?, s.pengajar_id = ?, s.catatan_pengajar = ?, s.nilai_kelancaran = ?, s.nilai_tajwid = ?
        WHERE s.id = ? AND s.status = 'pending' AND u.pembimbing_id = ?");
    $st->execute([$status, $_SESSION['user_id'], $catatan !== '' ? $catatan : null, $k, $t, $id, $_SESSION['user_id']]);
    $st->rowCount() ? flash('success', 'Penilaian tersimpan.') : flash('warning', 'Setoran tidak ditemukan atau sudah dinilai.');
}
redirect('pengajar/dashboard.php');
