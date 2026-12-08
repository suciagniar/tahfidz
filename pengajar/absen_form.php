<?php
require '../includes/init.php';
require_role('pengajar');
$uid = (int)$_SESSION['user_id'];
$id = (int)($_GET['id'] ?? 0);

tutup_pertemuan_kadaluarsa($pdo);
$p = ['tanggal' => date('Y-m-d'), 'judul' => '', 'materi' => '', 'mode' => 'guru', 'final' => 1, 'buka_sampai' => null];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM pertemuan WHERE id = ? AND pengajar_id = ?");
    $st->execute([$id, $uid]);
    $p = $st->fetch();
    if (!$p) { flash('danger', 'Pertemuan tidak ditemukan.'); redirect('pengajar/absen.php'); }
}
// Absen mandiri yang timernya masih jalan: murid masih mengisi sendiri, jadi guru hanya boleh ubah judul/materi
$terbuka = $id && pertemuan_terbuka($p);
$durasiOpsi = [5 => '5 menit', 10 => '10 menit', 15 => '15 menit', 30 => '30 menit', 60 => '1 jam'];

// Murid bimbingan yang aktif, ditambah murid yang sudah tercatat di pertemuan ini
$st = $pdo->prepare("SELECT u.id, u.nama_lengkap FROM users u WHERE u.role = 'siswa'
    AND ((u.aktif = 1 AND u.pembimbing_id = :me) OR u.id IN (SELECT siswa_id FROM absensi WHERE pertemuan_id = :pid))
    ORDER BY u.nama_lengkap");
$st->execute([':me' => $uid, ':pid' => $id]);
$murid = $st->fetchAll();

$ada = [];
if ($id) {
    $st = $pdo->prepare("SELECT siswa_id, status, keterangan, via, waktu_absen FROM absensi WHERE pertemuan_id = ?");
    $st->execute([$id]);
    foreach ($st as $r) $ada[(int)$r['siswa_id']] = $r;
}

$opsi = absen_opsi();
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $tanggal = trim((string)($_POST['tanggal'] ?? ''));
    $judul = trim((string)($_POST['judul'] ?? ''));
    $materi = trim((string)($_POST['materi'] ?? ''));
    $stat = is_array($_POST['status'] ?? null) ? $_POST['status'] : [];
    $ket = is_array($_POST['keterangan'] ?? null) ? $_POST['keterangan'] : [];
    $modeBaru = (!$id && ($_POST['mode'] ?? '') === 'mandiri') ? 'mandiri' : ($id ? $p['mode'] : 'guru');
    $durasi = (int)($_POST['durasi'] ?? 0);
    $p = ['tanggal' => $tanggal, 'judul' => $judul, 'materi' => $materi, 'mode' => $modeBaru,
          'final' => $p['final'], 'buka_sampai' => $p['buka_sampai']];

    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) $errors[] = 'Tanggal tidak valid (tidak boleh di masa depan).';
    if ($judul === '' || mb_strlen($judul) > 150) $errors[] = 'Judul wajib diisi, maksimal 150 karakter.';
    if (mb_strlen($materi) > 3000) $errors[] = 'Materi terlalu panjang (maksimal 3000 karakter).';
    if (!$murid) $errors[] = 'Belum ada murid yang bisa diabsen.';
    if (!$id && $modeBaru === 'mandiri' && !isset($durasiOpsi[$durasi])) $errors[] = 'Pilih lama waktu absen.';

    // Absen mandiri baru, atau mengubah judul/materi saat timer masih jalan: tidak ada status murid yang disimpan
    $tanpaStatus = ($modeBaru === 'mandiri' && !$id) || $terbuka;
    $baris = [];
    if (!$tanpaStatus) {
        foreach ($murid as $m) {
            $sid = (int)$m['id'];
            $s = $stat[$sid] ?? '';
            $k = mb_substr(trim(is_string($ket[$sid] ?? null) ? $ket[$sid] : ''), 0, 255);
            if (!is_string($s) || !isset($opsi[$s])) { $errors[] = 'Status absen ' . $m['nama_lengkap'] . ' belum dipilih.'; continue; }
            $ada[$sid] = ['status' => $s, 'keterangan' => $k];
            $baris[] = [$sid, $s, $k !== '' ? $k : null];
        }
    }

    if (!$errors) {
        $pdo->beginTransaction();
        try {
            if ($id) {
                $pdo->prepare("UPDATE pertemuan SET tanggal = ?, judul = ?, materi = ? WHERE id = ? AND pengajar_id = ?")
                    ->execute([$tanggal, $judul, $materi !== '' ? $materi : null, $id, $uid]);
            } elseif ($modeBaru === 'mandiri') {
                $pdo->prepare("INSERT INTO pertemuan (pengajar_id, tanggal, judul, materi, mode, buka_sampai, final) VALUES (?, ?, ?, ?, 'mandiri', ?, 0)")
                    ->execute([$uid, $tanggal, $judul, $materi !== '' ? $materi : null, date('Y-m-d H:i:s', time() + $durasi * 60)]);
                $id = (int)$pdo->lastInsertId();
            } else {
                $pdo->prepare("INSERT INTO pertemuan (pengajar_id, tanggal, judul, materi) VALUES (?, ?, ?, ?)")
                    ->execute([$uid, $tanggal, $judul, $materi !== '' ? $materi : null]);
                $id = (int)$pdo->lastInsertId();
            }
            // "via" hanya berubah jadi guru kalau statusnya memang diubah guru
            $up = $pdo->prepare("INSERT INTO absensi (pertemuan_id, siswa_id, status, keterangan, via) VALUES (?, ?, ?, ?, 'guru')
                ON DUPLICATE KEY UPDATE via = IF(status <> VALUES(status), 'guru', via), status = VALUES(status), keterangan = VALUES(keterangan)");
            foreach ($baris as [$sid, $s, $k]) $up->execute([$id, $sid, $s, $k]);
            $pdo->commit();
        } catch (Throwable $t) {
            $pdo->rollBack();
            throw $t;
        }
        if ($modeBaru === 'mandiri' && !$terbuka && !empty($_POST['mode'])) {
            flash('success', 'Absen dibuka. Murid sudah bisa absen sendiri sampai timer habis.');
            redirect('pengajar/absen_live.php?id=' . $id);
        }
        flash('success', $terbuka ? 'Perubahan tersimpan.' : 'Absen tersimpan.');
        redirect($terbuka ? 'pengajar/absen_live.php?id=' . $id : 'pengajar/absen.php');
    }
}

$warna = ['hadir' => 'success', 'izin' => 'primary', 'sakit' => 'warning', 'alpa' => 'danger'];
page_header($id ? 'Ubah pertemuan' : 'Pertemuan baru', 'pengajar/absen.php');
$modeSkrg = $p['mode'] ?? 'guru';
?>
<a href="absen.php" class="text-decoration-none small"><i class="bi bi-arrow-left"></i> Daftar pertemuan</a>
<?php judul($id ? 'Ubah pertemuan' : 'Pertemuan baru', $id ? 'Ubah topik pertemuan atau koreksi kehadiran murid.' : 'Pilih cara absen, isi topik pertemuan, lalu simpan.'); ?>
<?php if ($errors): ?><div class="alert alert-danger"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($terbuka): ?><div class="alert alert-warning"><i class="bi bi-hourglass-split"></i> Absen mandiri masih dibuka, murid sedang mengisi sendiri. Daftar kehadiran bisa dikoreksi setelah waktu habis.
  <a class="alert-link" href="absen_live.php?id=<?= $id ?>">Pantau absen</a></div><?php endif; ?>
<form method="POST"><?= csrf_field() ?>
  <?php if (!$id): ?>
  <div class="cx mb-3">
    <div class="fw-bold mb-2">Cara absen</div>
    <div class="row g-2">
      <div class="col-md-6"><input type="radio" class="btn-check" name="mode" id="mode_guru" value="guru" data-mode autocomplete="off"<?= $modeSkrg === 'guru' ? ' checked' : '' ?>>
        <label for="mode_guru" class="mode-kartu"><i class="bi bi-person-check"></i><div><b>Guru yang mengabsen</b><div class="small2 muted">Kamu tandai Hadir / Izin / Sakit / Alpa tiap murid sendiri. Tanpa timer.</div></div></label></div>
      <div class="col-md-6"><input type="radio" class="btn-check" name="mode" id="mode_mandiri" value="mandiri" data-mode autocomplete="off"<?= $modeSkrg === 'mandiri' ? ' checked' : '' ?>>
        <label for="mode_mandiri" class="mode-kartu"><i class="bi bi-stopwatch"></i><div><b>Murid absen sendiri</b><div class="small2 muted">Kamu buka absen, murid menekan tombol Hadir sendiri sebelum timer habis. Yang tidak absen otomatis Alpa.</div></div></label></div>
    </div>
    <div class="row g-3 mt-1" data-hanya="mandiri"<?= $modeSkrg === 'mandiri' ? '' : ' hidden' ?>>
      <div class="col-md-4"><label class="form-label">Absen dibuka selama</label>
        <select name="durasi" class="form-select">
          <?php foreach ($durasiOpsi as $mnt => $lbl): ?><option value="<?= $mnt ?>"<?= (int)($_POST['durasi'] ?? 15) === $mnt ? ' selected' : '' ?>><?= $lbl ?></option><?php endforeach; ?>
        </select><div class="form-text">Timer mulai berjalan saat kamu menekan "Buka absen". Bisa ditambah atau ditutup lebih awal.</div></div>
    </div>
  </div>
  <?php endif; ?>

  <div class="cx mb-3"><div class="row g-3">
    <div class="col-md-4"><label class="form-label">Tanggal</label>
      <input type="date" name="tanggal" class="form-control" value="<?= e($p['tanggal']) ?>" max="<?= date('Y-m-d') ?>" required></div>
    <div class="col-md-8"><label class="form-label">Judul / topik</label>
      <input type="text" name="judul" class="form-control" maxlength="150" value="<?= e($p['judul']) ?>" placeholder="Contoh: Tahsin Juz 30, makhraj huruf" required></div>
    <div class="col-12"><label class="form-label">Materi / catatan pertemuan <span class="muted">(opsional, terlihat oleh murid)</span></label>
      <textarea name="materi" rows="3" class="form-control" maxlength="3000" placeholder="Ringkasan materi, PR, atau pengumuman untuk murid"><?= e($p['materi']) ?></textarea></div>
  </div></div>

  <?php if (!$murid): echo kosong('people', 'Belum ada murid bimbingan', 'Minta admin menetapkanmu sebagai pembimbing murid.');
  elseif ($terbuka): ?>
    <button class="btn btn-emas"><i class="bi bi-check2-circle"></i> Simpan perubahan</button>
  <?php else: ?>
  <div data-hanya="guru"<?= (!$id && $modeSkrg === 'mandiri') ? ' hidden' : '' ?>>
  <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap gap-2">
    <h2 class="h6 fw-bold mb-0">Kehadiran (<?= count($murid) ?> murid)</h2>
    <div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-line" data-semua="hadir">Semua hadir</button>
      <button type="button" class="btn btn-sm btn-line" data-semua="alpa">Semua alpa</button></div>
  </div>
  <div class="cx flat mb-3"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Murid</th><th>Status</th><th style="min-width:200px">Keterangan</th></tr></thead><tbody>
    <?php foreach ($murid as $m): $sid = (int)$m['id']; $cur = $ada[$sid]['status'] ?? 'hadir'; ?>
      <tr>
        <td><div class="d-flex align-items-center gap-2"><?= avatar($m['nama_lengkap'], $sid, 'sm') ?><b><?= e($m['nama_lengkap']) ?></b></div></td>
        <td class="text-nowrap"><div class="btn-group" role="group">
          <?php foreach ($opsi as $k => $lbl): $rid = "s{$sid}_{$k}"; ?>
            <input type="radio" class="btn-check" name="status[<?= $sid ?>]" id="<?= $rid ?>" value="<?= $k ?>" data-absen autocomplete="off"<?= $cur === $k ? ' checked' : '' ?>>
            <label class="btn btn-sm btn-outline-<?= $warna[$k] ?>" for="<?= $rid ?>"><?= $lbl ?></label>
          <?php endforeach; ?></div>
          <?php if (!empty($ada[$sid]['via'])): ?><div class="small2 muted mt-1"><?= e(absen_via_teks($ada[$sid])) ?></div><?php endif; ?></td>
        <td><input type="text" name="keterangan[<?= $sid ?>]" class="form-control form-control-sm" maxlength="255" placeholder="Opsional" value="<?= e($ada[$sid]['keterangan'] ?? '') ?>"></td>
      </tr>
    <?php endforeach; ?></tbody></table></div></div>
  </div>
  <button class="btn btn-emas" data-label-guru="Simpan absen" data-label-mandiri="Buka absen"><i class="bi bi-check2-circle"></i> <span><?= (!$id && $modeSkrg === 'mandiri') ? 'Buka absen' : 'Simpan absen' ?></span></button>
  <?php endif; ?>
</form>
<?php page_footer();
