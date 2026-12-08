<?php
require 'includes/init.php';
if (empty($_SESSION['user_id'])) redirect('login.php');
$role = $_SESSION['role'];
$id = $role === 'siswa' ? (int)$_SESSION['user_id'] : (int)($_GET['id'] ?? 0);
$siswa = ambil_siswa_boleh($pdo, $id);
if (!$siswa) { flash('danger', 'Rapor tidak ditemukan.'); redirect($role . '/dashboard.php'); }

$bulan = preg_match('/^\d{4}-\d{2}$/', $_GET['bulan'] ?? '') ? $_GET['bulan'] : date('Y-m');
$awal = $bulan . '-01'; $akhir = date('Y-m-t', strtotime($awal));
$st = $pdo->prepare("SELECT s.*, m.nama_surah FROM setoran s JOIN master_surah m ON m.id = s.surah_id
    WHERE s.siswa_id = ? AND s.tanggal_setor BETWEEN ? AND ? ORDER BY s.tanggal_setor, s.id");
$st->execute([$id, $awal, $akhir]);
$rows = $st->fetchAll();

$hit = ['valid' => 0, 'ulang' => 0, 'alpa' => 0, 'pending' => 0]; $ayatBaru = 0; $sk = []; $stj = [];
foreach ($rows as $r) {
    $hit[$r['status']]++;
    if ($r['status'] === 'valid') {
        if ($r['jenis'] === 'ziyadah') $ayatBaru += $r['ayat_selesai'] - $r['ayat_mulai'] + 1;
        if ($r['nilai_kelancaran'] !== null) $sk[] = $r['nilai_kelancaran'];
        if ($r['nilai_tajwid'] !== null) $stj[] = $r['nilai_tajwid'];
    }
}
$rt = fn($a) => $a ? round(array_sum($a) / count($a)) : '–';
$p = hitung_progress($pdo, $id);
$ab = rekap_absen($pdo, $id, $awal, $akhir);
$bulanNama = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'][substr($bulan, 5, 2)] . ' ' . substr($bulan, 0, 4);

page_header('Rapor ' . $siswa['nama_lengkap'], $role === 'admin' ? 'admin/rekap.php' : ($role === 'pengajar' ? 'pengajar/siswa.php' : 'rapor.php'));
?>
<div class="ph no-print">
  <div><h1>Rapor hafalan</h1><p>Laporan bulanan yang bisa dicetak atau disimpan sebagai PDF.</p></div>
  <div class="ph-aksi">
    <form method="GET" class="d-flex gap-2"><input type="hidden" name="id" value="<?= $id ?>">
      <input type="month" name="bulan" value="<?= e($bulan) ?>" class="form-control" onchange="this.form.submit()"></form>
    <button class="btn btn-ink" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
  </div>
</div>
<div class="cx">
  <div class="d-flex justify-content-between flex-wrap gap-2 mb-3">
    <div><div class="muted small">Rapor tahfidz · <?= e($bulanNama) ?></div><h2 class="h4 fw-bold mb-0"><?= e($siswa['nama_lengkap']) ?></h2>
      <div class="muted small">Pembimbing: <?= $siswa['pembimbing'] ? e($siswa['pembimbing']) : '–' ?></div></div>
    <?= ring_svg($p['persen'], $p['persen'] . '%', 'total hafalan', 96, true) ?>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-6 col-md-3"><div class="cx"><div class="skor"><?= $ayatBaru ?></div><div class="small2 muted">Ayat baru bulan ini</div></div></div>
    <div class="col-6 col-md-3"><div class="cx"><div class="skor"><?= $hit['valid'] ?> <small class="muted fs-6">valid</small></div><div class="small2 muted"><?= $hit['ulang'] ?> diulang · <?= $hit['alpa'] ?> alpa</div></div></div>
    <div class="col-6 col-md-3"><div class="cx"><div class="skor"><?= $rt($sk) ?></div><div class="small2 muted">Rata-rata kelancaran</div></div></div>
    <div class="col-6 col-md-3"><div class="cx"><div class="skor"><?= $rt($stj) ?></div><div class="small2 muted">Rata-rata tajwid</div></div></div>
  </div>
  <h3 class="h6 fw-bold">Kehadiran bulan ini</h3>
  <p class="mb-4"><?= $ab['total'] ? 'Hadir <b>' . $ab['hadir'] . '</b> · Izin <b>' . $ab['izin'] . '</b> · Sakit <b>' . $ab['sakit'] . '</b> · Alpa <b>' . $ab['alpa'] . '</b> (' . $ab['persen'] . '% dari ' . $ab['total'] . ' pertemuan)' : '<span class="muted">Tidak ada pertemuan tercatat pada bulan ini.</span>' ?></p>
  <h3 class="h6 fw-bold">Peta 30 juz</h3><div class="mb-4"><?= peta_juz($p['juz']) ?></div>
  <h3 class="h6 fw-bold">Setoran bulan ini</h3>
  <?php if (!$rows): ?><p class="muted">Tidak ada setoran pada bulan ini.</p><?php else: ?>
  <div class="table-responsive"><table class="table">
    <thead><tr><th>Tanggal</th><th>Setoran</th><th>Status</th><th>Nilai</th><th>Catatan</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
      <tr><td class="text-nowrap"><?= tgl($r['tanggal_setor']) ?></td><td><?= e($r['nama_surah']) ?> <?= $r['ayat_mulai'] ?>–<?= $r['ayat_selesai'] ?> <span class="chip c-ink"><?= jenis_label($r['jenis']) ?></span></td>
        <td><?= status_badge($r['status']) ?></td><td class="small2"><?= nilai_teks($r) ?></td><td class="small2"><?= $r['catatan_pengajar'] ? e($r['catatan_pengajar']) : '–' ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <?php endif; ?>
</div>
<?php page_footer();
