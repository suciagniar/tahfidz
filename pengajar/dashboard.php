<?php
require '../includes/init.php';
require_role('pengajar');
$uid = (int)$_SESSION['user_id'];

$st = $pdo->prepare("SELECT s.*, u.nama_lengkap, m.nama_surah FROM setoran s
    JOIN users u ON u.id = s.siswa_id JOIN master_surah m ON m.id = s.surah_id
    WHERE s.status = 'pending' AND u.pembimbing_id = ? ORDER BY s.tanggal_setor, s.id");
$st->execute([$uid]);
$pending = $st->fetchAll();

$st = $pdo->prepare("SELECT
  (SELECT COUNT(*) FROM users WHERE role='siswa' AND aktif=1 AND pembimbing_id = :a) AS murid,
  (SELECT COUNT(*) FROM setoran s JOIN users u ON u.id=s.siswa_id WHERE s.pengajar_id = :b AND s.status='valid' AND YEARWEEK(s.tanggal_setor,1)=YEARWEEK(CURDATE(),1)) AS minggu");
$st->execute([':a' => $uid, ':b' => $uid]);
$s = $st->fetch();

$cepat = ['Masya Allah, lancar. Lanjut ayat berikutnya.', 'Perbaiki tajwid dan makhrajnya, lalu setor lagi.', 'Hafalan belum kuat, ulangi dulu sampai lancar.', 'Masih ada harakat yang keliru, periksa kembali.'];

page_header('Validasi');
judul('Validasi setoran', 'Nilai setoran dari murid bimbinganmu.', '<a class="btn btn-ink" href="input.php"><i class="bi bi-pencil-square"></i> Input langsung</a>');
?>
<div class="row g-3 mb-4">
  <div class="col-md-4"><?= stat_kartu('hourglass-split', '', count($pending), 'Menunggu dinilai') ?></div>
  <div class="col-md-4"><?= stat_kartu('people', 'b', $s['murid'], 'Murid bimbingan') ?></div>
  <div class="col-md-4"><?= stat_kartu('check2-circle', 'g', $s['minggu'], 'Kamu validasi minggu ini') ?></div>
</div>
<?php if (!$pending): echo kosong('emoji-smile', 'Semua setoran sudah dinilai', 'Setoran baru dari murid akan muncul di sini.'); endif; ?>
<?php foreach ($pending as $r): $i = (int)$r['id']; ?>
<form method="POST" action="proses_validasi.php" class="cx vq"><?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= $i ?>">
  <div class="d-flex align-items-center gap-3 flex-wrap">
    <?= avatar($r['nama_lengkap'], (int)$r['siswa_id']) ?>
    <div class="flex-grow-1"><b><?= e($r['nama_lengkap']) ?></b>
      <div class="muted small"><?= tgl($r['tanggal_setor']) ?> · <span class="chip c-ink"><?= jenis_label($r['jenis']) ?></span></div></div>
    <div class="text-end"><div class="h5 fw-bold mb-0"><?= e($r['nama_surah']) ?></div><div class="muted small">ayat <?= $r['ayat_mulai'] ?>–<?= $r['ayat_selesai'] ?></div></div>
  </div>
  <hr class="my-3">
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label d-flex justify-content-between">Kelancaran <span class="skor" id="k<?= $i ?>">80</span></label>
      <input type="range" class="form-range" name="kelancaran" min="0" max="100" step="5" value="80" data-out="k<?= $i ?>"></div>
    <div class="col-md-6"><label class="form-label d-flex justify-content-between">Tajwid <span class="skor" id="t<?= $i ?>">80</span></label>
      <input type="range" class="form-range" name="tajwid" min="0" max="100" step="5" value="80" data-out="t<?= $i ?>"></div>
  </div>
  <textarea name="catatan" rows="2" class="form-control mt-2" maxlength="500" placeholder="Catatan untuk murid (wajib bila setoran diulang)"></textarea>
  <div class="quick"><?php foreach ($cepat as $c): ?><button type="button" data-fill="<?= e($c) ?>"><?= e($c) ?></button><?php endforeach; ?></div>
  <div class="d-flex gap-2 flex-wrap">
    <button name="status" value="valid" class="btn btn-ok"><i class="bi bi-check-lg"></i> Setujui</button>
    <button name="status" value="ulang" class="btn btn-bad"><i class="bi bi-arrow-repeat"></i> Ulangi</button>
    <button name="status" value="alpa" class="btn btn-line">Alpa</button>
  </div>
</form>
<?php endforeach; page_footer();
