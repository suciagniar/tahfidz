<?php
require '../includes/init.php';
require_role('pengajar');
$id = (int)($_GET['id'] ?? 0);
$siswa = ambil_siswa_boleh($pdo, $id);
if (!$siswa) { flash('danger', 'Murid tidak ditemukan di daftar bimbinganmu.'); redirect('pengajar/siswa.php'); }

$sk = sinkron_lencana($pdo, $id, false);
$saran = saran_murajaah($pdo, $id, 14, 10);
[$grafikHtml, $grafikJs] = grafik_siswa($pdo, $id);

page_header('Pencapaian ' . $siswa['nama_lengkap'], 'pengajar/siswa.php');
?>
<a href="siswa_detail.php?id=<?= $id ?>" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> <?= e($siswa['nama_lengkap']) ?></a>
<?php judul('Pencapaian ' . $siswa['nama_lengkap'], 'Lencana, saran murajaah, dan perkembangan hafalan.'); ?>
<h2 class="sec mt-0">Lencana <span class="muted fs-6">(<?= count($sk['ada']) ?> dari <?= count(lencana_daftar()) ?>)</span></h2>
<?= render_lencana($sk['ada']) ?>
<h2 class="sec">Perlu murajaah</h2>
<p class="muted small mb-2">Surah yang sudah dihafal tapi lebih dari 14 hari belum disetor ulang. Bisa jadi bahan pengingat untuk murid.</p>
<?= render_saran($saran, false) ?>
<h2 class="sec">Perkembangan 6 bulan terakhir</h2>
<?= $grafikHtml ?>
<?php page_footer($grafikJs);
