<?php
require '../includes/init.php';
require_role('admin');

$fs = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? ''); $dari = $_GET['dari'] ?? ''; $sampai = $_GET['sampai'] ?? '';
$w = ['1=1']; $p = [];
if (in_array($fs, ['pending', 'valid', 'ulang', 'alpa'], true)) { $w[] = 's.status = ?'; $p[] = $fs; }
if ($q !== '') { $w[] = '(u.nama_lengkap LIKE ? OR m.nama_surah LIKE ?)'; $p[] = "%$q%"; $p[] = "%$q%"; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dari)) { $w[] = 's.tanggal_setor >= ?'; $p[] = $dari; }
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $sampai)) { $w[] = 's.tanggal_setor <= ?'; $p[] = $sampai; }
$dasar = "FROM setoran s JOIN users u ON u.id = s.siswa_id JOIN master_surah m ON m.id = s.surah_id
          LEFT JOIN users g ON g.id = s.pengajar_id WHERE " . implode(' AND ', $w);
$kolom = "s.*, u.nama_lengkap, m.nama_surah, g.nama_lengkap AS penilai";

if (isset($_GET['export'])) {
    $st = $pdo->prepare("SELECT $kolom $dasar ORDER BY s.tanggal_setor DESC, s.id DESC");
    $st->execute($p);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="setoran-' . date('Ymd') . '.csv"');
    $o = fopen('php://output', 'w');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Tanggal', 'Murid', 'Jenis', 'Surah', 'Ayat mulai', 'Ayat selesai', 'Status', 'Kelancaran', 'Tajwid', 'Penilai', 'Catatan']);
    foreach ($st as $r) fputcsv($o, [$r['tanggal_setor'], $r['nama_lengkap'], jenis_label($r['jenis']), $r['nama_surah'], $r['ayat_mulai'],
        $r['ayat_selesai'], $r['status'], $r['nilai_kelancaran'], $r['nilai_tajwid'], $r['penilai'], $r['catatan_pengajar']]);
    exit;
}

$per = 25; $hal = max(1, (int)($_GET['hal'] ?? 1));
$st = $pdo->prepare("SELECT COUNT(*) $dasar"); $st->execute($p);
$total = (int)$st->fetchColumn(); $maks = max(1, (int)ceil($total / $per)); $hal = min($hal, $maks);
$st = $pdo->prepare("SELECT $kolom $dasar ORDER BY s.tanggal_setor DESC, s.id DESC LIMIT $per OFFSET " . (($hal - 1) * $per));
$st->execute($p);
$rows = $st->fetchAll();
$qs = fn(array $x) => '?' . http_build_query(array_merge($_GET, $x));

page_header('Setoran');
judul('Semua setoran', "$total setoran ditemukan.", '<a class="btn btn-line" href="' . e($qs(['export' => 1])) . '"><i class="bi bi-download"></i> Unduh CSV</a>');
?>
<form method="GET" class="row g-2 mb-3">
  <div class="col-md-2"><select name="status" class="form-select"><option value="">Semua status</option>
    <?php foreach (['pending' => 'Menunggu', 'valid' => 'Valid', 'ulang' => 'Perlu diulang', 'alpa' => 'Alpa'] as $k => $l): ?>
      <option value="<?= $k ?>" <?= $fs === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="col-md-3"><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari murid atau surah"></div>
  <div class="col-6 col-md-2"><input type="date" name="dari" value="<?= e($dari) ?>" class="form-control" title="Dari tanggal"></div>
  <div class="col-6 col-md-2"><input type="date" name="sampai" value="<?= e($sampai) ?>" class="form-control" title="Sampai tanggal"></div>
  <div class="col-md-3"><button class="btn btn-ink">Terapkan</button> <a class="btn btn-line" href="setoran.php">Reset</a></div>
</form>
<?php if (!$rows): echo kosong('inbox', 'Tidak ada setoran yang cocok'); else: ?>
<div class="cx flat"><div class="table-responsive"><table class="table">
  <thead><tr><th>Tanggal</th><th>Murid</th><th>Setoran</th><th>Status</th><th>Nilai</th><th>Penilai</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td class="text-nowrap"><?= tgl($r['tanggal_setor']) ?></td><td><?= e($r['nama_lengkap']) ?></td>
      <td><b><?= e($r['nama_surah']) ?></b> <?= $r['ayat_mulai'] ?>–<?= $r['ayat_selesai'] ?><br><span class="chip c-ink"><?= jenis_label($r['jenis']) ?></span></td>
      <td><?= status_badge($r['status']) ?></td><td class="small2"><?= nilai_teks($r) ?></td><td class="small2"><?= $r['penilai'] ? e($r['penilai']) : '–' ?></td>
      <td class="text-end"><form method="POST" action="setoran_hapus.php" data-confirm="Hapus setoran ini?"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn btn-sm btn-bad" title="Hapus"><i class="bi bi-trash"></i></button></form></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php if ($maks > 1): ?>
  <div class="d-flex justify-content-between align-items-center mt-3">
    <a class="btn btn-line <?= $hal <= 1 ? 'disabled' : '' ?>" href="<?= e($qs(['hal' => $hal - 1])) ?>">&larr; Sebelumnya</a>
    <span class="muted small">Halaman <?= $hal ?> dari <?= $maks ?></span>
    <a class="btn btn-line <?= $hal >= $maks ? 'disabled' : '' ?>" href="<?= e($qs(['hal' => $hal + 1])) ?>">Berikutnya &rarr;</a>
  </div>
<?php endif; endif; page_footer();
