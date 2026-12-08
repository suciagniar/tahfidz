<?php
require '../includes/init.php';
require_role('admin');
tutup_pertemuan_kadaluarsa($pdo);

$bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : '';
$join = '';
$par = [];
if ($bulan) {
    $join = " AND a.pertemuan_id IN (SELECT id FROM pertemuan WHERE tanggal BETWEEN ? AND ?)";
    $par = [$bulan . '-01', date('Y-m-t', strtotime($bulan . '-01'))];
}
$st = $pdo->prepare("SELECT u.id, u.nama_lengkap, p.nama_lengkap AS pembimbing, COUNT(a.id) AS total,
    COALESCE(SUM(a.status = 'hadir'), 0) AS hadir, COALESCE(SUM(a.status = 'izin'), 0) AS izin,
    COALESCE(SUM(a.status = 'sakit'), 0) AS sakit, COALESCE(SUM(a.status = 'alpa'), 0) AS alpa
    FROM users u LEFT JOIN users p ON p.id = u.pembimbing_id LEFT JOIN absensi a ON a.siswa_id = u.id$join
    WHERE u.role = 'siswa' AND u.aktif = 1 GROUP BY u.id, u.nama_lengkap, p.nama_lengkap ORDER BY u.nama_lengkap");
$st->execute($par);
$rows = $st->fetchAll();

page_header('Absensi');
judul('Rekap absensi', $bulan ? 'Kehadiran murid pada bulan ' . date('m/Y', strtotime($bulan . '-01')) . '.' : 'Kehadiran murid sepanjang waktu.',
    '<form method="GET" class="d-flex gap-2"><input type="month" name="bulan" value="' . e($bulan) . '" class="form-control" onchange="this.form.submit()">'
    . ($bulan ? '<a class="btn btn-line" href="absensi.php">Semua</a>' : '') . '</form>');
if (!$rows) { echo kosong('people', 'Belum ada murid'); page_footer(); exit; }
?>
<div class="cx flat"><div class="table-responsive"><table class="table align-middle">
  <thead><tr><th>Murid</th><th>Pembimbing</th><th style="min-width:160px">Kehadiran</th><th>H</th><th>I</th><th>S</th><th>A</th></tr></thead><tbody>
  <?php foreach ($rows as $r): $tot = (int)$r['total']; $pc = $tot ? (int)round($r['hadir'] / $tot * 100) : 0; ?>
    <tr>
      <td><div class="d-flex align-items-center gap-2"><?= avatar($r['nama_lengkap'], (int)$r['id'], 'sm') ?><b><?= e($r['nama_lengkap']) ?></b></div></td>
      <td><?= $r['pembimbing'] ? e($r['pembimbing']) : '<span class="chip c-bad">Belum ada</span>' ?></td>
      <td><?php if ($tot): ?><div class="bar"><i style="width:<?= $pc ?>%"></i></div><span class="small2 muted"><?= $pc ?>% dari <?= $tot ?> pertemuan</span>
          <?php else: ?><span class="small2 muted">Belum ada data</span><?php endif; ?></td>
      <td><?= (int)$r['hadir'] ?></td><td><?= (int)$r['izin'] ?></td><td><?= (int)$r['sakit'] ?></td><td><?= (int)$r['alpa'] ?></td>
    </tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php page_footer();
