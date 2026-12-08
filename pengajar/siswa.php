<?php
require '../includes/init.php';
require_role('pengajar');
$rows = daftar_siswa($pdo, (int)$_SESSION['user_id']);
page_header('Murid');
judul('Murid bimbinganku', count($rows) . ' murid aktif. Klik chip tuntas / belum tuntas untuk melihat daftarnya.');
if (!$rows) { echo kosong('people', 'Belum ada murid', 'Minta admin menetapkanmu sebagai pembimbing.'); page_footer(); exit; }
?>
<div class="row g-3">
<?php foreach ($rows as $r): $p = $r['progress'];
  $n = array_count_values(array_column($p['juz'], 'status')) + ['tuntas' => 0, 'sebagian' => 0, 'belum' => 0];
  $link = fn(string $f) => 'siswa_detail.php?id=' . (int)$r['id'] . '&f=' . $f . '#progres'; ?>
  <div class="col-md-6 col-xl-4"><div class="cx h-100 position-relative">
    <div class="d-flex align-items-center gap-3">
      <?= avatar($r['nama_lengkap'], (int)$r['id']) ?>
      <div class="flex-grow-1"><a href="siswa_detail.php?id=<?= (int)$r['id'] ?>" class="stretched-link text-decoration-none text-reset"><b><?= e($r['nama_lengkap']) ?></b></a>
        <div class="small2 muted">Terakhir setor: <?= hari_lalu($r['terakhir']) ?></div></div>
      <?= ring_svg($p['persen'], $p['persen'] . '%', '', 64, true) ?>
    </div>
    <div class="d-flex gap-2 mt-3 flex-wrap" style="position:relative;z-index:2">
      <span class="chip c-ink"><?= $p['total'] ?> ayat</span>
      <a class="chip c-ok text-decoration-none" href="<?= $link('tuntas') ?>"><?= $n['tuntas'] ?> juz tuntas</a>
      <?php if ($n['sebagian']): ?><a class="chip c-wait text-decoration-none" href="<?= $link('sebagian') ?>"><?= $n['sebagian'] ?> sebagian</a><?php endif; ?>
      <a class="chip c-mute text-decoration-none" href="<?= $link('belum') ?>"><?= $n['belum'] ?> belum tuntas</a>
      <span class="chip c-wait"><i class="bi bi-fire"></i> <?= $r['streak'] ?> hari</span>
    </div>
  </div></div>
<?php endforeach; ?>
</div>
<?php page_footer();
