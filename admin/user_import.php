<?php
require '../includes/init.php';
require_role('admin');

$hasil = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $teks = $_POST['data'] ?? '';
    if (!empty($_FILES['berkas']['tmp_name']) && is_uploaded_file($_FILES['berkas']['tmp_name'])) {
        $teks .= "\n" . file_get_contents($_FILES['berkas']['tmp_name']);
    }
    $teks = preg_replace('/^\xEF\xBB\xBF/', '', $teks);

    $baris = [];
    foreach (preg_split('/\R/', $teks) as $no => $ln) {
        $ln = trim($ln);
        if ($ln === '') continue;
        $c = array_map('trim', preg_split('/[;,\t]/', $ln));
        if (strtolower($c[0]) === 'nama') continue;   // lewati baris judul
        $baris[] = ['no' => $no + 1, 'nama' => $c[0] ?? '', 'username' => $c[1] ?? '', 'role' => strtolower($c[2] ?? '') ?: 'siswa',
                    'pemb' => $c[3] ?? '', 'pass' => $c[4] ?? ''];
    }
    // pengajar diproses lebih dulu supaya bisa jadi pembimbing di file yang sama
    usort($baris, fn($a, $b) => ($a['role'] === 'pengajar' ? 0 : 1) <=> ($b['role'] === 'pengajar' ? 0 : 1));

    $ok = []; $gagal = [];
    $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
    $cariP = $pdo->prepare("SELECT id FROM users WHERE username = ? AND role = 'pengajar'");
    $ins = $pdo->prepare("INSERT INTO users (username, password, nama_lengkap, role, pembimbing_id) VALUES (?, ?, ?, ?, ?)");
    foreach ($baris as $b) {
        $alasan = null;
        if ($b['nama'] === '') $alasan = 'nama kosong';
        elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $b['username'])) $alasan = 'username tidak valid';
        elseif (!in_array($b['role'], ['admin', 'pengajar', 'siswa'], true)) $alasan = 'peran harus admin, pengajar, atau siswa';
        elseif ($b['pass'] !== '' && strlen($b['pass']) < 6) $alasan = 'password minimal 6 karakter';
        else {
            $cek->execute([$b['username']]);
            if ($cek->fetchColumn()) $alasan = 'username sudah dipakai';
        }
        $pid = null;
        if (!$alasan && $b['role'] === 'siswa' && $b['pemb'] !== '') {
            $cariP->execute([$b['pemb']]);
            $pid = $cariP->fetchColumn() ?: null;
            if (!$pid) $alasan = 'pembimbing "' . $b['pemb'] . '" tidak ditemukan';
        }
        if ($alasan) { $gagal[] = "Baris {$b['no']} ({$b['nama']}): $alasan"; continue; }
        $plain = $b['pass'] !== '' ? $b['pass'] : buat_password();
        $ins->execute([$b['username'], password_hash($plain, PASSWORD_DEFAULT), $b['nama'], $b['role'], $pid]);
        $ok[] = ['nama' => $b['nama'], 'username' => $b['username'], 'password' => $plain, 'role' => $b['role']];
    }
    if ($ok) {
        $_SESSION['kartu'] = $ok;
        if ($gagal) flash('warning', count($gagal) . ' baris dilewati: ' . implode('; ', array_slice($gagal, 0, 5)));
        redirect('admin/kartu.php');
    }
    $hasil = $gagal ?: ['Tidak ada data yang bisa dibaca.'];
}

page_header('Impor pengguna', 'admin/users.php');
judul('Impor massal', 'Tambah banyak akun sekaligus. Password yang dikosongkan dibuatkan acak.');
foreach ((array)$hasil as $g) echo '<div class="alert alert-danger py-2">' . e($g) . '</div>';
?>
<div class="row g-3">
  <div class="col-lg-7"><form method="POST" enctype="multipart/form-data" class="cx"><?= csrf_field() ?>
    <label class="form-label">Tempel data (satu orang per baris)</label>
    <textarea name="data" rows="9" class="form-control font-monospace" placeholder="Ahmad Fauzi,ahmad.f,siswa,ustadz.ali&#10;Ustadz Ali,ustadz.ali,pengajar"></textarea>
    <div class="my-3"><label class="form-label">Atau unggah file CSV</label><input type="file" name="berkas" accept=".csv,.txt" class="form-control"></div>
    <button class="btn btn-ink"><i class="bi bi-upload"></i> Impor sekarang</button>
  </form></div>
  <div class="col-lg-5"><div class="cx">
    <h2 class="h6 fw-bold">Format kolom</h2>
    <p class="small2 muted">Pisahkan dengan koma, titik koma, atau tab:</p>
    <code class="d-block mb-2">nama, username, peran, pembimbing, password</code>
    <ul class="small2 ps-3 mb-3">
      <li><b>peran</b>: siswa (bawaan), pengajar, atau admin.</li>
      <li><b>pembimbing</b>: username pengajar, khusus murid. Boleh kosong.</li>
      <li><b>password</b>: boleh kosong, nanti dibuatkan acak.</li>
    </ul>
    <a class="btn btn-sm btn-line" href="<?= url('database/contoh_import.csv') ?>" download>Unduh contoh CSV</a>
  </div></div>
</div>
<?php page_footer();
