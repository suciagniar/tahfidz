<?php
require '../includes/init.php';
require_role('siswa');
$uid = (int)$_SESSION['user_id'];

$sk = sinkron_lencana($pdo, $uid, true);
$saran = saran_murajaah($pdo, $uid, 14, 10);
[$grafikHtml, $grafikJs] = grafik_siswa($pdo, $uid);
$daftar = lencana_daftar();

page_header('Pencapaian', 'siswa/pencapaian.php');
judul('Pencapaian', 'Lencana, saran murajaah, dan perkembangan hafalanmu.');
if ($sk['baru']): ?>
  <div class="alert alert-success"><i class="bi bi-trophy"></i> Lencana baru: <b><?= e(implode(', ', array_map(fn($k) => $daftar[$k]['nama'], $sk['baru']))) ?></b>. Barakallah!</div>
<?php endif; ?>
<h2 class="sec mt-0">Lencana <span class="muted fs-6">(<?= count($sk['ada']) ?> dari <?= count($daftar) ?>)</span></h2>
<?= render_lencana($sk['ada'], $sk['baru']) ?>
<h2 class="sec">Saatnya murajaah</h2>
<p class="muted small mb-2">Surah yang sudah kamu hafal tapi lebih dari 14 hari belum disetor ulang.</p>
<?= render_saran($saran, true) ?>
<h2 class="sec">Perkembangan 6 bulan terakhir</h2>
<?= $grafikHtml ?>
<?php page_footer($grafikJs);
