<?php
require '../includes/init.php';
require_role('pengajar');

$id = (int)($_GET['id'] ?? 0);
$siswa = ambil_siswa_boleh($pdo, $id);
if (!$siswa) { flash('danger', 'Murid tidak ditemukan di daftar bimbinganmu.'); redirect('pengajar/siswa.php'); }

$p = hitung_progress($pdo, $id);
$n = rata_nilai($pdo, $id);
$minggu = ayat_minggu_ini($pdo, $id);
$ab = rekap_absen($pdo, $id);
$st = $pdo->prepare("SELECT s.*, m.nama_surah FROM setoran s JOIN master_surah m ON m.id = s.surah_id
    WHERE s.siswa_id = ? ORDER BY s.tanggal_setor DESC, s.id DESC LIMIT 100");
$st->execute([$id]);
$riwayat = $st->fetchAll();

page_header($siswa['nama_lengkap'], 'pengajar/siswa.php');
?>
<a href="siswa.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Murid bimbinganku</a>
<div class="ph mt-2">
  <div class="d-flex align-items-center gap-3"><?= avatar($siswa['nama_lengkap'], $id, 'lg') ?>
    <div><h1><?= e($siswa['nama_lengkap']) ?></h1><p>@<?= e($siswa['username']) ?></p></div></div>
  <div class="ph-aksi"><a class="btn btn-ink" href="input.php?siswa=<?= $id ?>"><i class="bi bi-pencil-square"></i> Input setoran</a>
    <a class="btn btn-line" href="pencapaian.php?id=<?= $id ?>"><i class="bi bi-trophy"></i> Pencapaian</a>
    <a class="btn btn-line" href="<?= url('rapor.php?id=' . $id) ?>"><i class="bi bi-file-earmark-text"></i> Rapor</a></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><?= stat_kartu('book', '', $p['total'], 'Ayat dihafal (' . $p['persen'] . '%)') ?></div>
  <div class="col-6 col-lg-3"><a href="?id=<?= $id ?>&f=tuntas#progres" class="text-decoration-none text-reset"><?= stat_kartu('grid-3x3-gap', 'g', $p['juz_tuntas'] . '/30', 'Juz tuntas (klik untuk lihat)') ?></a></div>
  <div class="col-6 col-lg-3"><?= stat_kartu('fire', 'r', hitung_streak($pdo, $id), 'Hari beruntun') ?></div>
  <div class="col-6 col-lg-3"><?= stat_kartu('star', 'b', $n['k'] !== null ? $n['k'] . ' / ' . $n['t'] : '–', 'Rata-rata lancar / tajwid') ?></div>
</div>
<div class="row g-3">
  <div class="col-lg-8"><div class="cx h-100"><h2 class="h6 fw-bold mb-3">Kehadiran</h2>
    <div class="d-flex gap-2 flex-wrap align-items-center">
      <span class="chip c-ok">Hadir <?= $ab['hadir'] ?></span><span class="chip c-ink">Izin <?= $ab['izin'] ?></span>
      <span class="chip c-wait">Sakit <?= $ab['sakit'] ?></span><span class="chip c-bad">Alpa <?= $ab['alpa'] ?></span></div>
    <div class="small2 muted mt-2"><?= $ab['total'] ? $ab['persen'] . '% hadir dari ' . $ab['total'] . ' pertemuan' : 'Belum ada absen tercatat' ?></div></div></div>
  <div class="col-lg-4"><form method="POST" action="proses_target.php" class="cx h-100"><?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <h2 class="h6 fw-bold mb-1">Target mingguan</h2>
    <p class="small2 muted">Jumlah ayat hafalan baru yang diharapkan tiap pekan. Isi 0 bila tanpa target.</p>
    <div class="input-group mb-3"><input type="number" name="target" min="0" max="500" value="<?= (int)$siswa['target_mingguan'] ?>" class="form-control"><span class="input-group-text">ayat / pekan</span></div>
    <?php if ($siswa['target_mingguan'] > 0): $pc = min(100, round($minggu / $siswa['target_mingguan'] * 100)); ?>
      <div class="bar mb-1"><i style="width:<?= $pc ?>%"></i></div><div class="small2 muted mb-3">Pekan ini: <?= $minggu ?> dari <?= (int)$siswa['target_mingguan'] ?> ayat</div>
    <?php endif; ?>
    <button class="btn btn-ink btn-sm">Simpan target</button>
  </form></div>
</div>
<h2 class="sec">Progres hafalan</h2>
<?= panel_progres($p, $id, true, (string)($_GET['f'] ?? '')) ?>
<h2 class="sec">Riwayat setoran</h2>
<?php render_riwayat($riwayat); page_footer();
