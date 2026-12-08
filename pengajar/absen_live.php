<?php
require '../includes/init.php';
require_role('pengajar');
$uid = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? 0);

tutup_pertemuan_kadaluarsa($pdo);
$st = $pdo->prepare("SELECT * FROM pertemuan WHERE id = ? AND pengajar_id = ? AND mode = 'mandiri'");
$st->execute([$id, $uid]);
$p = $st->fetch();
if (!$p) { flash('danger', 'Pertemuan tidak ditemukan.'); redirect('pengajar/absen.php'); }
$buka = pertemuan_terbuka($p);

// Murid bimbingan aktif + yang sudah tercatat di pertemuan ini
$st = $pdo->prepare("SELECT u.id, u.nama_lengkap, a.status, a.via, a.waktu_absen, a.keterangan
    FROM users u LEFT JOIN absensi a ON a.siswa_id = u.id AND a.pertemuan_id = :pid
    WHERE u.role = 'siswa' AND ((u.aktif = 1 AND u.pembimbing_id = :me) OR a.id IS NOT NULL)
    ORDER BY (a.waktu_absen IS NULL), a.waktu_absen, u.nama_lengkap");
$st->execute([':pid' => $id, ':me' => $uid]);
$murid = $st->fetchAll();
$sudah = count(array_filter($murid, fn($m) => $m['status'] !== null && $m['via'] === 'mandiri'));
$belum = count(array_filter($murid, fn($m) => $m['status'] === null));

page_header('Absen berjalan', 'pengajar/absen.php');
?>
<a href="absen.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Daftar pertemuan</a>
<?php judul($p['judul'], tgl($p['tanggal']) . ' · murid absen sendiri'); ?>

<div class="cx mb-3 timer-box<?= $buka ? '' : ' selesai' ?>"<?= $buka ? ' data-auto-muat="10"' : '' ?>>
  <?php if ($buka): ?>
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <div><div class="small2 muted">Absen ditutup dalam</div>
        <div class="timer" data-sisa="<?= sisa_detik($p) ?>" data-reload="1"><?= gmdate('i:s', sisa_detik($p)) ?></div></div>
      <div class="ms-auto d-flex gap-2 flex-wrap">
        <form method="POST" action="absen_aksi.php"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="tambah">
          <button class="btn btn-line"><i class="bi bi-plus-lg"></i> Tambah 5 menit</button></form>
        <form method="POST" action="absen_aksi.php" data-confirm="Tutup absen sekarang? <?= $belum ?> murid yang belum absen akan dicatat Alpa."><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="aksi" value="tutup">
          <button class="btn btn-bad"><i class="bi bi-stop-circle"></i> Tutup sekarang</button></form>
      </div>
    </div>
    <div class="small2 muted mt-2">Halaman ini menyegarkan diri tiap 10 detik. Murid yang belum absen saat waktu habis otomatis dicatat Alpa.</div>
  <?php else: ?>
    <div class="d-flex align-items-center gap-3 flex-wrap">
      <div><span class="chip c-mute"><i class="bi bi-lock"></i> Absen sudah ditutup</span>
        <div class="small2 muted mt-1">Murid yang tidak absen sudah dicatat Alpa. Kalau ada yang izin, sakit, atau salah catat, koreksi lewat tombol Ubah.</div></div>
      <a class="btn btn-emas ms-auto" href="absen_form.php?id=<?= $id ?>"><i class="bi bi-pencil"></i> Ubah kehadiran</a>
    </div>
  <?php endif; ?>
</div>

<div class="row g-3 mb-3">
  <div class="col-6 col-md-3"><?= stat_kartu('check2-circle', 'g', $sudah, 'Sudah absen') ?></div>
  <div class="col-6 col-md-3"><?= stat_kartu('hourglass-split', '', $buka ? $belum : 0, 'Belum absen') ?></div>
</div>

<div class="cx flat"><div class="table-responsive"><table class="table align-middle mb-0">
  <thead><tr><th>Murid</th><th>Status</th><th>Keterangan</th></tr></thead><tbody>
  <?php foreach ($murid as $m): ?>
    <tr>
      <td><div class="d-flex align-items-center gap-2"><?= avatar($m['nama_lengkap'], (int)$m['id'], 'sm') ?><b><?= e($m['nama_lengkap']) ?></b></div></td>
      <td><?php if ($m['status'] === null): ?><span class="chip c-wait"><i class="bi bi-hourglass-split"></i> Belum absen</span>
        <?php else: echo absen_badge($m['status']); ?> <span class="small2 muted"><?= e(absen_via_teks($m)) ?></span><?php endif; ?></td>
      <td class="small2"><?= !empty($m['keterangan']) ? e($m['keterangan']) : '–' ?></td>
    </tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php page_footer();
