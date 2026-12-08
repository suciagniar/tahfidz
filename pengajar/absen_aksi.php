<?php
require '../includes/init.php';
require_role('pengajar');
csrf_check();
$uid = (int)$_SESSION['user_id'];
$id = (int)($_POST['id'] ?? 0);
$aksi = (string)($_POST['aksi'] ?? '');

$st = $pdo->prepare("SELECT * FROM pertemuan WHERE id = ? AND pengajar_id = ? AND mode = 'mandiri'");
$st->execute([$id, $uid]);
$p = $st->fetch();
if (!$p) { flash('danger', 'Pertemuan tidak ditemukan.'); redirect('pengajar/absen.php'); }

if (!pertemuan_terbuka($p)) {
    tutup_pertemuan_kadaluarsa($pdo);
    flash('danger', 'Absen ini sudah ditutup.');
    redirect('pengajar/absen_live.php?id=' . $id);
}

if ($aksi === 'tambah') {
    $pdo->prepare("UPDATE pertemuan SET buka_sampai = DATE_ADD(buka_sampai, INTERVAL 5 MINUTE) WHERE id = ? AND final = 0")->execute([$id]);
    flash('success', 'Waktu absen ditambah 5 menit.');
} elseif ($aksi === 'tutup') {
    $pdo->prepare("UPDATE pertemuan SET buka_sampai = ? WHERE id = ? AND final = 0")->execute([date('Y-m-d H:i:s'), $id]);
    finalisasi_pertemuan($pdo, $id);
    flash('success', 'Absen ditutup. Murid yang belum absen dicatat Alpa.');
}
redirect('pengajar/absen_live.php?id=' . $id);
