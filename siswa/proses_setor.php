<?php
require '../includes/init.php';
require_role('siswa');
csrf_check();

$surah = (int)($_POST['surah_id'] ?? 0); $mulai = (int)($_POST['ayat_mulai'] ?? 0); $selesai = (int)($_POST['ayat_selesai'] ?? 0);
$jenis = $_POST['jenis'] ?? ''; $tanggal = $_POST['tanggal_setor'] ?? '';

$err = validasi_setoran($pdo, $surah, $mulai, $selesai, $jenis, $tanggal);
if ($err) {
    flash('danger', $err);
} else {
    $pdo->prepare("INSERT INTO setoran (siswa_id, surah_id, ayat_mulai, ayat_selesai, jenis, tanggal_setor, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')")
        ->execute([$_SESSION['user_id'], $surah, $mulai, $selesai, $jenis, $tanggal]);
    flash('success', 'Setoran terkirim. Tunggu penilaian dari guru.');
}
redirect('siswa/dashboard.php');
