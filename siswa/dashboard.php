<?php
require '../includes/init.php';
require_role('siswa');

$uid = (int)$_SESSION['user_id'];
$me = ambil_siswa_boleh($pdo, $uid);
$surahs = $pdo->query("SELECT * FROM master_surah ORDER BY id")->fetchAll();
$p = hitung_progress($pdo, $uid);
$streak = hitung_streak($pdo, $uid);
$minggu = ayat_minggu_ini($pdo, $uid);
$target = (int)$me['target_mingguan'];
$absenBuka = absen_terbuka_siswa($pdo, $uid);
$ab = rekap_absen($pdo, $uid);
$sk = sinkron_lencana($pdo, $uid, true);
$saran = saran_murajaah($pdo, $uid, 14, 3);
$pilihSurah = (int)($_GET['surah'] ?? 0);
$pilihJenis = (string)($_GET['jenis'] ?? '');

$st = $pdo->prepare("SELECT s.*, m.nama_surah FROM setoran s JOIN master_surah m ON m.id = s.surah_id
    WHERE s.siswa_id = ? ORDER BY s.tanggal_setor DESC, s.id DESC LIMIT 50");
$st->execute([$uid]);
$riwayat = $st->fetchAll();
$hariIni = (bool)array_filter($riwayat, fn($r) => $r['tanggal_setor'] === date('Y-m-d'));
$perluUlang = count(array_filter($riwayat, fn($r) => $r['status'] === 'ulang'));
$catatan = array_slice(array_filter($riwayat, fn($r) => !empty($r['catatan_pengajar'])), 0, 3);

$sapa = $streak >= 3 ? "Beruntun $streak hari. Pertahankan!" : ($hariIni ? 'Setoranmu hari ini sudah masuk. Barakallah.' : 'Belum setor hari ini. Yuk mulai dari satu ayat.');

page_header('Beranda');
?>
<section class="hero pola mb-4">
  <?= ring_svg($p['persen'], $p['persen'] . '%', 'dari Al-Qur\'an', 150) ?>
  <div class="grow">
    <h1>Assalamu'alaikum, <?= e(explode(' ', $_SESSION['nama'])[0]) ?></h1>
    <p><?= e($sapa) ?></p>
    <div class="d-flex gap-2 flex-wrap mt-3">
      <span class="chip chip-glass"><?= $p['total'] ?> ayat</span>
      <span class="chip chip-glass"><?= $p['juz_tuntas'] ?> juz tuntas</span>
      <span class="chip chip-emas"><i class="bi bi-fire"></i> <?= $streak ?> hari beruntun</span>
    </div>
  </div>
</section>

<?php if (!$me['pembimbing_id']): ?><div class="alert alert-warning">Kamu belum punya pembimbing, jadi setoranmu belum bisa dinilai. Hubungi admin.</div><?php endif; ?>
<?php if ($sk['baru']): $dl = lencana_daftar(); ?><div class="alert alert-success"><i class="bi bi-trophy"></i> Lencana baru: <b><?= e(implode(', ', array_map(fn($k) => $dl[$k]['nama'], $sk['baru']))) ?></b>. <a class="alert-link" href="pencapaian.php">Lihat pencapaianmu</a></div><?php endif; ?>
<?php foreach ($absenBuka as $t): ?><div class="alert alert-warning d-flex align-items-center gap-2 flex-wrap"><i class="bi bi-stopwatch"></i>
  <div class="flex-grow-1">Absen <b><?= e($t['judul']) ?></b> sedang dibuka, tutup dalam <b data-sisa="<?= sisa_detik($t) ?>" data-reload="1"><?= gmdate('i:s', sisa_detik($t)) ?></b>.</div>
  <a class="btn btn-sm btn-emas" href="absen.php">Absen sekarang</a></div><?php endforeach; ?>
<?php if ($perluUlang): ?><div class="alert alert-danger"><i class="bi bi-arrow-repeat"></i> Ada <?= $perluUlang ?> setoran yang perlu diulang. Baca catatan guru di riwayat, lalu setor lagi.</div><?php endif; ?>

<div class="row g-3">
  <div class="col-lg-7"><form action="proses_setor.php" id="setor" method="POST" class="cx h-100"><?= csrf_field() ?>
    <h2 class="h6 fw-bold mb-3">Setor hafalan</h2>
    <div class="row g-3">
      <div class="col-md-5"><label class="form-label">Jenis</label><select name="jenis" class="form-select">
        <option value="ziyadah">Hafalan baru</option><option value="murajaah"<?= $pilihJenis === 'murajaah' ? ' selected' : '' ?>>Murajaah (mengulang)</option><option value="tahsin">Tahsin (bacaan)</option></select></div>
      <div class="col-md-7"><label class="form-label">Tanggal</label><input type="date" name="tanggal_setor" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
      <div class="col-12"><label class="form-label">Surah</label><select name="surah_id" class="form-select surah-sel" required>
        <?php foreach ($surahs as $s): ?><option value="<?= (int)$s['id'] ?>" data-ayat="<?= (int)$s['jumlah_ayat'] ?>"<?= $pilihSurah === (int)$s['id'] ? ' selected' : '' ?>><?= (int)$s['id'] ?>. <?= e($s['nama_surah']) ?></option><?php endforeach; ?></select>
        <div class="form-text ayat-hint"></div></div>
      <div class="col-6"><label class="form-label">Ayat mulai</label><input type="number" name="ayat_mulai" class="form-control" min="1" value="1" required></div>
      <div class="col-6"><label class="form-label">Ayat selesai</label><input type="number" name="ayat_selesai" class="form-control" min="1" required></div>
    </div>
    <button class="btn btn-emas w-100 mt-3"><i class="bi bi-send"></i> Kirim setoran</button>
  </form></div>
  <div class="col-lg-5 d-flex flex-column gap-3">
    <a href="absen.php" class="cx text-decoration-none text-reset d-flex align-items-center gap-3"><i class="bi bi-calendar-check fs-3"></i>
      <div class="flex-grow-1"><b>Kehadiran</b><div class="small2 muted"><?= $ab['total'] ? $ab['hadir'] . ' hadir dari ' . $ab['total'] . ' pertemuan (' . $ab['persen'] . '%)' : 'Belum ada absen tercatat' ?></div></div>
      <i class="bi bi-chevron-right muted"></i></a>
    <div class="cx"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h6 fw-bold mb-0">Saatnya murajaah</h2><a href="pencapaian.php" class="small">Lihat semua</a></div>
      <?php if (!$saran): ?><span class="muted small">Hafalanmu terjaga. Tidak ada surah yang lama tidak diulang.</span><?php endif; ?>
      <?php foreach ($saran as $sr): ?>
        <div class="d-flex align-items-center gap-2 mb-2"><div class="flex-grow-1"><b class="small"><?= e($sr['nama']) ?></b><div class="small2 muted"><?= $sr['hari'] === null ? 'belum pernah dicatat' : $sr['hari'] . ' hari lalu' ?></div></div>
          <a class="btn btn-sm btn-line" href="?surah=<?= (int)$sr['no'] ?>&jenis=murajaah#setor">Ulang</a></div>
      <?php endforeach; ?></div>
    <div class="cx"><h2 class="h6 fw-bold mb-2">Target pekan ini</h2>
      <?php if ($target > 0): $pc = min(100, round($minggu / $target * 100)); ?>
        <div class="bar mb-2"><i style="width:<?= $pc ?>%"></i></div>
        <span class="muted small"><?= $minggu ?> dari <?= $target ?> ayat<?= $minggu >= $target ? ' · tercapai!' : '' ?></span>
      <?php else: ?><span class="muted small">Gurumu belum menetapkan target mingguan.</span><?php endif; ?></div>
    <div class="cx flex-grow-1"><h2 class="h6 fw-bold mb-2">Catatan terbaru dari guru</h2>
      <?php if (!$catatan): ?><span class="muted small">Catatan akan muncul setelah setoranmu dinilai.</span><?php endif; ?>
      <?php foreach ($catatan as $c): ?>
        <div class="kutip mb-3"><div class="small2 muted"><?= e($c['nama_surah']) ?> · <?= tgl($c['tanggal_setor']) ?> · <?= status_badge($c['status']) ?></div><?= e($c['catatan_pengajar']) ?></div>
      <?php endforeach; ?></div>
  </div>
</div>

<h2 class="sec">Progres hafalan</h2>
<?= panel_progres($p, $uid, false) ?>

<h2 class="sec">Riwayat setoran</h2>
<?php render_riwayat($riwayat, true); page_footer();
