<?php
require '../includes/init.php';
require_role('admin');
page_header('Rekap hafalan');
judul('Rekap hafalan', 'Dihitung dari hafalan baru yang sudah divalidasi. Total Al-Qur\'an: ' . TOTAL_AYAT . ' ayat.');
render_rekap(daftar_siswa($pdo), true);
page_footer();
