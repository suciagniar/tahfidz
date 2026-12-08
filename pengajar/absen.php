<?php
require '../includes/init.php';
require_role('pengajar');
$uid = (int)$_SESSION['user_id'];
tutup_pertemuan_kadaluarsa($pdo);

$st = $pdo->prepare("SELECT p.*, COUNT(a.id) AS total,
    COALESCE(SUM(a.status = 'hadir'), 0) AS hadir, COALESCE(SUM(a.status = 'izin'), 0) AS izin,
    COALESCE(SUM(a.status = 'sakit'), 0) AS sakit, COALESCE(SUM(a.status = 'alpa'), 0) AS alpa
    FROM pertemuan p LEFT JOIN absensi a ON a.pertemuan_id = p.id
    WHERE p.pengajar_id = ? GROUP BY p.id ORDER BY p.tanggal DESC, p.id DESC LIMIT 100");
$st->execute([$uid]);
$rows = $st->fetchAll();

page_header('Absen', 'pengajar/absen.php');
judul('Absensi & pertemuan', 'Absen sendiri oleh murid (pakai timer) atau dicatat langsung olehmu.',
    '<a class="btn btn-ink" href="absen_form.php"><i class="bi bi-plus-lg"></i> Pertemuan baru</a>');
if (!$rows) {
    echo kosong('calendar-check', 'Belum ada pertemuan', 'Klik "Pertemuan baru" untuk mulai mencatat absen.');
    page_footer(); exit;
}
?>
<div class="cx flat"><div class="table-responsive"><table class="table">
  <thead><tr><th>Tanggal</th><th>Pertemuan</th><th>Kehadiran</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td class="text-nowrap"><?= tgl($r['tanggal']) ?></td>
      <td style="min-width:220px"><b><?= e($r['judul']) ?></b>
        <?php if ($r['mode'] === 'mandiri'): $buka = pertemuan_terbuka($r); ?>
          <span class="chip <?= $buka ? 'c-wait' : 'c-mute' ?>"><i class="bi bi-stopwatch"></i> <?= $buka ? 'Berjalan · <span data-sisa="' . sisa_detik($r) . '" data-reload="1">' . gmdate('i:s', sisa_detik($r)) . '</span>' : 'Absen sendiri · selesai' ?></span>
        <?php else: ?><span class="chip c-ink"><i class="bi bi-person-check"></i> Dicatat guru</span><?php endif; ?>
        <?php if ($r['materi']): ?><div class="small2 muted"><?= e(mb_strimwidth($r['materi'], 0, 90, '…')) ?></div><?php endif; ?></td>
      <td class="text-nowrap">
        <span class="chip c-ok">H <?= (int)$r['hadir'] ?></span>
        <span class="chip c-ink">I <?= (int)$r['izin'] ?></span>
        <span class="chip c-wait">S <?= (int)$r['sakit'] ?></span>
        <span class="chip c-bad">A <?= (int)$r['alpa'] ?></span>
      </td>
      <td class="text-end text-nowrap">
        <?php if ($r['mode'] === 'mandiri'): ?><a class="btn btn-sm btn-emas" href="absen_live.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-eye"></i> <?= pertemuan_terbuka($r) ? 'Pantau' : 'Lihat' ?></a><?php endif; ?>
        <a class="btn btn-sm btn-line" href="absen_form.php?id=<?= (int)$r['id'] ?>"><i class="bi bi-pencil"></i> Ubah</a>
        <form method="POST" action="absen_hapus.php" class="d-inline" data-confirm="Hapus pertemuan ini beserta data absennya?"><?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-bad"><i class="bi bi-trash"></i></button></form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div></div>
<?php page_footer();
