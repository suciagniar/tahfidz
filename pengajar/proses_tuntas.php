<?php
require '../includes/init.php';
require_role('pengajar');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
$jenis = $_POST['jenis'] ?? '';
$nomor = (int)($_POST['nomor'] ?? 0);
$aksi = $_POST['aksi'] ?? '';
$siswa = ambil_siswa_boleh($pdo, $id);
$maks = $jenis === 'juz' ? 30 : ($jenis === 'surah' ? 114 : 0);

if (!$siswa || $nomor < 1 || $nomor > $maks || !in_array($aksi, ['tandai', 'batal'], true)) {
    flash('danger', 'Permintaan tidak valid.');
    redirect('pengajar/siswa.php');
}
$nama = ($jenis === 'juz' ? 'Juz ' : 'Surah nomor ') . $nomor;
if ($aksi === 'tandai') {
    $pdo->prepare("INSERT IGNORE INTO hafalan_manual (siswa_id, jenis, nomor, ditandai_oleh) VALUES (?, ?, ?, ?)")
        ->execute([$id, $jenis, $nomor, (int)$_SESSION['user_id']]);
    flash('success', "$nama ditandai tuntas untuk " . $siswa['nama_lengkap'] . '.');
} else {
    $pdo->prepare("DELETE FROM hafalan_manual WHERE siswa_id = ? AND jenis = ? AND nomor = ?")->execute([$id, $jenis, $nomor]);
    flash('success', "Tanda tuntas $nama dibatalkan.");
}
redirect('pengajar/siswa_detail.php?id=' . $id . '#progres');
