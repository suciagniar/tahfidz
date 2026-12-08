<?php
require '../includes/init.php';
require_role('admin');

$s = $pdo->query("SELECT
  (SELECT COUNT(*) FROM users WHERE role='pengajar' AND aktif=1) AS pengajar,
  (SELECT COUNT(*) FROM users WHERE role='siswa' AND aktif=1) AS siswa,
  (SELECT COUNT(*) FROM users WHERE role='siswa' AND aktif=1 AND pembimbing_id IS NULL) AS tanpa,
  (SELECT COUNT(*) FROM setoran WHERE status='pending') AS pending")->fetch();

// Grafik 14 hari terakhir
$map = [];
foreach ($pdo->query("SELECT tanggal_setor d, COUNT(*) total, SUM(status='valid') valid FROM setoran
    WHERE tanggal_setor >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY tanggal_setor") as $r) $map[$r['d']] = $r;
$lab = []; $tot = []; $val = [];
for ($i = 13; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $lab[] = date('d/m', strtotime($d)); $tot[] = (int)($map[$d]['total'] ?? 0); $val[] = (int)($map[$d]['valid'] ?? 0);
}

$diam = $pdo->query("SELECT u.id, u.nama_lengkap, MAX(s.tanggal_setor) AS terakhir FROM users u
    LEFT JOIN setoran s ON s.siswa_id = u.id WHERE u.role='siswa' AND u.aktif=1 GROUP BY u.id, u.nama_lengkap
    HAVING terakhir IS NULL OR terakhir < DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY terakhir LIMIT 8")->fetchAll();

page_header('Ringkasan');
judul('Ringkasan', 'Gambaran seluruh kegiatan tahfidz.', '<a class="btn btn-ink" href="users.php"><i class="bi bi-person-plus"></i> Tambah pengguna</a>');
?>
<?php if ($s['tanpa'] > 0): ?>
  <div class="alert alert-warning"><i class="bi bi-exclamation-triangle"></i> <?= (int)$s['tanpa'] ?> murid belum punya pembimbing, jadi setorannya belum bisa dinilai.
    <a href="users.php?role=siswa" class="alert-link">Atur pembimbing</a></div>
<?php endif; ?>
<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><?= stat_kartu('person-workspace', 'b', $s['pengajar'], 'Pengajar aktif') ?></div>
  <div class="col-6 col-lg-3"><?= stat_kartu('mortarboard', 'g', $s['siswa'], 'Murid aktif') ?></div>
  <div class="col-6 col-lg-3"><?= stat_kartu('hourglass-split', '', $s['pending'], 'Setoran menunggu') ?></div>
  <div class="col-6 col-lg-3"><?= stat_kartu('person-exclamation', 'r', $s['tanpa'], 'Tanpa pembimbing') ?></div>
</div>
<div class="row g-3">
  <div class="col-lg-8"><div class="cx"><h2 class="h6 fw-bold mb-3">Setoran 14 hari terakhir</h2><canvas id="grafik" height="120"></canvas></div></div>
  <div class="col-lg-4"><div class="cx h-100"><h2 class="h6 fw-bold mb-3">Belum setor 7 hari</h2>
    <?php if (!$diam): ?><p class="text-muted mb-0">Semua murid aktif menyetor. Alhamdulillah.</p><?php endif; ?>
    <?php foreach ($diam as $d): ?>
      <div class="d-flex align-items-center gap-2 mb-2"><?= avatar($d['nama_lengkap'], (int)$d['id'], 'sm') ?>
        <div class="flex-grow-1"><b class="small"><?= e($d['nama_lengkap']) ?></b><div class="small2 muted"><?= hari_lalu($d['terakhir']) ?></div></div></div>
    <?php endforeach; ?>
  </div></div>
</div>
<?php
$js = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><script>
new Chart(document.getElementById("grafik"),{type:"bar",data:{labels:' . json_encode($lab) . ',datasets:[
{label:"Masuk",data:' . json_encode($tot) . ',backgroundColor:"#e6e9fb",borderRadius:6},
{label:"Valid",data:' . json_encode($val) . ',backgroundColor:"#e3a72f",borderRadius:6}]},
options:{plugins:{legend:{position:"bottom"}},scales:{y:{beginAtZero:true,ticks:{precision:0}},x:{grid:{display:false}}}}});
</script>';
page_footer($js);
