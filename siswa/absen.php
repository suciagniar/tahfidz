<?php
require '../includes/init.php';
require_role('siswa');
$uid = (int)$_SESSION['user_id'];
$terbuka = absen_terbuka_siswa($pdo, $uid);
$ab = rekap_absen($pdo, $uid);

$st = $pdo->prepare("SELECT a.status, a.keterangan, a.via, a.waktu_absen, p.tanggal, p.judul, p.materi, u.nama_lengkap AS pengajar
    FROM absensi a JOIN pertemuan p ON p.id = a.pertemuan_id JOIN users u ON u.id = p.pengajar_id
    WHERE a.siswa_id = ? ORDER BY p.tanggal DESC, a.id DESC LIMIT 100");
$st->execute([$uid]);
$rows = $st->fetchAll();

page_header('Absensi', 'siswa/absen.php');
judul('Absensi & materi', 'Kehadiranmu di setiap pertemuan beserta materi dari guru.');
foreach ($terbuka as $t): ?>
<div class="cx mb-3 timer-box" data-auto-muat="<?= max(5, sisa_detik($t) + 1) ?>">
  <div class="d-flex align-items-center gap-3 flex-wrap">
    <div class="flex-grow-1"><span class="chip c-wait"><i class="bi bi-stopwatch"></i> Absen dibuka</span>
      <div class="fw-bold mt-1"><?= e($t['judul']) ?></div>
      <div class="small2 muted"><?= e($t['pengajar']) ?> · tutup dalam <b class="timer-kecil" data-sisa="<?= sisa_detik($t) ?>" data-reload="1"><?= gmdate('i:s', sisa_detik($t)) ?></b></div></div>
    <form method="POST" action="absen_masuk.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
      <button class="btn btn-emas btn-lg"><i class="bi bi-check2-circle"></i> Saya hadir</button></form>
  </div>
</div>
<?php endforeach; ?>
<div class="row g-3 mb-4">
  <div class="col-lg-4"><div class="cx h-100 d-flex align-items-center gap-3">
    <?= ring_svg($ab['persen'], $ab['persen'] . '%', 'hadir', 110, true) ?>
    <div><b>Tingkat kehadiran</b><div class="small2 muted"><?= $ab['hadir'] ?> dari <?= $ab['total'] ?> pertemuan</div></div>
  </div></div>
  <div class="col-lg-8"><div class="row g-3">
    <div class="col-6 col-md-3"><?= stat_kartu('check2-circle', 'g', $ab['hadir'], 'Hadir') ?></div>
    <div class="col-6 col-md-3"><?= stat_kartu('envelope', 'b', $ab['izin'], 'Izin') ?></div>
    <div class="col-6 col-md-3"><?= stat_kartu('thermometer-half', '', $ab['sakit'], 'Sakit') ?></div>
    <div class="col-6 col-md-3"><?= stat_kartu('x-circle', 'r', $ab['alpa'], 'Alpa') ?></div>
  </div></div>
</div>
<?php if (!$rows) { echo kosong('calendar-check', 'Belum ada absensi', 'Absen akan muncul di sini setelah gurumu mencatatnya atau membuka absen.'); page_footer(); exit; } ?>
<div class="cx flat"><div class="table-responsive"><table class="table">
  <thead><tr><th>Tanggal</th><th>Pertemuan & materi</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="text-nowrap"><?= tgl($r['tanggal']) ?></td>
      <td style="min-width:240px"><b><?= e($r['judul']) ?></b> <span class="small2 muted">· <?= e($r['pengajar']) ?></span>
        <?php if ($r['materi']): ?><div class="small2 muted"><?= nl2br(e($r['materi'])) ?></div><?php endif; ?></td>
      <td><?= absen_badge($r['status']) ?><div class="small2 muted"><?= e(absen_via_teks($r)) ?></div></td>
      <td class="small2"><?= $r['keterangan'] ? e($r['keterangan']) : '–' ?></td>
    </tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php page_footer();
