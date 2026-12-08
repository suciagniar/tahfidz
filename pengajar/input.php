<?php
require '../includes/init.php';
require_role('pengajar');
$uid = (int)$_SESSION['user_id'];

$st = $pdo->prepare("SELECT id, nama_lengkap FROM users WHERE role='siswa' AND aktif=1 AND pembimbing_id = ? ORDER BY nama_lengkap");
$st->execute([$uid]);
$murid = $st->fetchAll();
$surahs = $pdo->query("SELECT * FROM master_surah ORDER BY id")->fetchAll();

$err = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sid = (int)($_POST['siswa_id'] ?? 0);
    $surah = (int)($_POST['surah_id'] ?? 0); $mulai = (int)($_POST['ayat_mulai'] ?? 0); $selesai = (int)($_POST['ayat_selesai'] ?? 0);
    $jenis = $_POST['jenis'] ?? ''; $tanggal = $_POST['tanggal_setor'] ?? '';
    $k = max(0, min(100, (int)($_POST['kelancaran'] ?? 0))); $t = max(0, min(100, (int)($_POST['tajwid'] ?? 0)));
    $catatan = trim($_POST['catatan'] ?? '');
    $c = $pdo->prepare("SELECT COUNT(*) FROM users WHERE id = ? AND role='siswa' AND pembimbing_id = ?");
    $c->execute([$sid, $uid]);
    $err = !$c->fetchColumn() ? 'Pilih murid dari daftar bimbinganmu.' : validasi_setoran($pdo, $surah, $mulai, $selesai, $jenis, $tanggal);
    if (!$err) {
        $pdo->prepare("INSERT INTO setoran (siswa_id, pengajar_id, surah_id, ayat_mulai, ayat_selesai, jenis, tanggal_setor, status, nilai_kelancaran, nilai_tajwid, catatan_pengajar)
                       VALUES (?, ?, ?, ?, ?, ?, ?, 'valid', ?, ?, ?)")
            ->execute([$sid, $uid, $surah, $mulai, $selesai, $jenis, $tanggal, $k, $t, $catatan !== '' ? $catatan : null]);
        flash('success', 'Setoran tercatat dan langsung valid.');
        redirect('pengajar/input.php');
    }
}
page_header('Input langsung');
judul('Input langsung', 'Catat setoran yang disimak langsung di kelas. Setoran ini langsung berstatus valid.');
if ($err) echo '<div class="alert alert-danger py-2">' . e($err) . '</div>';
if (!$murid) { echo kosong('person-plus', 'Belum ada murid bimbingan', 'Minta admin menetapkanmu sebagai pembimbing.'); page_footer(); exit; }
$pilih = (int)($_POST['siswa_id'] ?? $_GET['siswa'] ?? 0);
?>
<form method="POST" class="cx" style="max-width:720px"><?= csrf_field() ?>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Murid</label><select name="siswa_id" class="form-select" required>
      <option value="">Pilih murid</option>
      <?php foreach ($murid as $m): ?><option value="<?= (int)$m['id'] ?>" <?= $pilih === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['nama_lengkap']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Jenis</label><select name="jenis" class="form-select">
      <option value="ziyadah">Hafalan baru</option><option value="murajaah">Murajaah</option><option value="tahsin">Tahsin</option></select></div>
    <div class="col-md-3"><label class="form-label">Tanggal</label><input type="date" name="tanggal_setor" class="form-control" value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Surah</label><select name="surah_id" class="form-select surah-sel" required>
      <?php foreach ($surahs as $s): ?><option value="<?= (int)$s['id'] ?>" data-ayat="<?= (int)$s['jumlah_ayat'] ?>"><?= (int)$s['id'] ?>. <?= e($s['nama_surah']) ?></option><?php endforeach; ?></select>
      <div class="form-text ayat-hint"></div></div>
    <div class="col-6 col-md-3"><label class="form-label">Ayat mulai</label><input type="number" name="ayat_mulai" class="form-control" min="1" value="1" required></div>
    <div class="col-6 col-md-3"><label class="form-label">Ayat selesai</label><input type="number" name="ayat_selesai" class="form-control" min="1" required></div>
    <div class="col-md-6"><label class="form-label d-flex justify-content-between">Kelancaran <span class="skor" id="ik">80</span></label>
      <input type="range" class="form-range" name="kelancaran" min="0" max="100" step="5" value="80" data-out="ik"></div>
    <div class="col-md-6"><label class="form-label d-flex justify-content-between">Tajwid <span class="skor" id="it">80</span></label>
      <input type="range" class="form-range" name="tajwid" min="0" max="100" step="5" value="80" data-out="it"></div>
    <div class="col-12"><label class="form-label">Catatan (opsional)</label><textarea name="catatan" rows="2" class="form-control" maxlength="500"></textarea></div>
  </div>
  <button class="btn btn-ok mt-3"><i class="bi bi-check-lg"></i> Simpan setoran</button>
</form>
<?php page_footer();
