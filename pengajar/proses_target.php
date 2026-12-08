<?php
require '../includes/init.php';
require_role('pengajar');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$target = max(0, min(500, (int)($_POST['target'] ?? 0)));
if (ambil_siswa_boleh($pdo, $id)) {
    $pdo->prepare("UPDATE users SET target_mingguan = ? WHERE id = ?")->execute([$target, $id]);
    flash('success', 'Target mingguan disimpan.');
} else {
    flash('danger', 'Murid tidak ditemukan.');
}
redirect('pengajar/siswa_detail.php?id=' . $id);
