<?php
/* ---------- potongan tampilan ---------- */
function inisial(string $n): string {
    $p = preg_split('/\s+/', trim($n));
    $i = mb_strtoupper(mb_substr($p[0] ?? '?', 0, 1));
    if (count($p) > 1) $i .= mb_strtoupper(mb_substr(end($p), 0, 1));
    return $i;
}
function avatar(string $nama, int $id = 0, string $kelas = ''): string {
    $w = [['#fff1cf', '#8a5d00'], ['#dff3ec', '#17705a'], ['#e6e9fb', '#34416b'], ['#fde6e8', '#a3303a'], ['#efe7fb', '#5b3a99']][$id % 5];
    return '<span class="av ' . $kelas . '" style="background:' . $w[0] . ';color:' . $w[1] . '">' . e(inisial($nama)) . '</span>';
}
function ring_svg(float $persen, string $isi, string $sub = '', int $size = 140, bool $terang = false): string {
    $c = 2 * M_PI * 52; $d = max(0, min(100, $persen)) / 100 * $c;
    return '<div class="ring' . ($terang ? ' terang' : '') . '" style="width:' . $size . 'px;height:' . $size . 'px;--s:' . $size . 'px"><svg viewBox="0 0 120 120">'
        . '<circle cx="60" cy="60" r="52" class="rk"/><circle cx="60" cy="60" r="52" class="rv" stroke-dasharray="' . round($d, 1) . ' ' . round($c, 1) . '" transform="rotate(-90 60 60)"/></svg>'
        . '<div class="rt"><b>' . e($isi) . '</b><small>' . e($sub) . '</small></div></div>';
}
function peta_juz(array $juz): string {
    $h = '<div class="juz-grid">';
    foreach ($juz as $j) {
        $h .= '<div class="juz' . ($j['persen'] >= 100 ? ' full' : '') . '" style="--p:' . (int)$j['persen'] . '%" title="Juz ' . $j['no'] . ': ' . (int)$j['persen'] . '%"><span>' . $j['no'] . '</span><i></i></div>';
    }
    return $h . '</div><div class="juz-leg"><span><b class="sw full"></b>Tuntas</span><span><b class="sw part"></b>Sebagian</span><span><b class="sw"></b>Belum</span></div>';
}
function kosong(string $ikon, string $judul, string $teks = ''): string {
    return '<div class="cx empty"><i class="bi bi-' . $ikon . '"></i><b>' . e($judul) . '</b>' . ($teks ? '<span>' . e($teks) . '</span>' : '') . '</div>';
}
function judul(string $h, string $sub = '', string $aksi = ''): void {
    echo '<div class="ph"><div><h1>' . e($h) . '</h1>' . ($sub ? '<p>' . e($sub) . '</p>' : '') . '</div>' . ($aksi ? '<div class="ph-aksi">' . $aksi . '</div>' : '') . '</div>';
}
function stat_kartu(string $ikon, string $warna, $angka, string $label): string {
    return '<div class="cx stat"><div class="ic ' . $warna . '"><i class="bi bi-' . $ikon . '"></i></div><div><div class="n">' . e($angka) . '</div><div class="l">' . e($label) . '</div></div></div>';
}

function render_riwayat(array $rows, bool $bisaBatal = false): void {
    if (!$rows) { echo kosong('journal-bookmark', 'Belum ada setoran', 'Setoran yang masuk akan muncul di sini.'); return; }
    echo '<div class="cx flat"><div class="table-responsive"><table class="table"><thead><tr><th>Tanggal</th><th>Setoran</th><th>Status</th><th>Nilai</th><th>Catatan guru</th>' . ($bisaBatal ? '<th></th>' : '') . '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td class="text-nowrap">' . tgl($r['tanggal_setor']) . '</td><td><b>' . e($r['nama_surah']) . '</b> ayat ' . $r['ayat_mulai'] . '–' . $r['ayat_selesai']
           . '<br><span class="chip c-ink mt-1">' . jenis_label($r['jenis']) . '</span></td><td>' . status_badge($r['status'])
           . '</td><td class="small2">' . nilai_teks($r) . '</td><td class="small2" style="min-width:180px">' . ($r['catatan_pengajar'] ? e($r['catatan_pengajar']) : '–') . '</td>';
        if ($bisaBatal) {
            echo '<td>';
            if ($r['status'] === 'pending') {
                echo '<form method="POST" action="' . url('siswa/batal.php') . '" data-confirm="Batalkan setoran ini?">' . csrf_field()
                   . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn btn-sm btn-bad">Batalkan</button></form>';
            }
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div></div>';
}

function render_rekap(array $rows, bool $tampilPembimbing, bool $linkDetail = false): void {
    if (!$rows) { echo kosong('people', 'Belum ada murid'); return; }
    echo '<div class="cx flat"><div class="table-responsive"><table class="table"><thead><tr><th>Murid</th>' . ($tampilPembimbing ? '<th>Pembimbing</th>' : '')
       . '<th style="min-width:180px">Hafalan</th><th>Juz tuntas</th><th>Beruntun</th><th>Terakhir setor</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $p = $r['progress'];
        echo '<tr><td><div class="d-flex align-items-center gap-2">' . avatar($r['nama_lengkap'], (int)$r['id'], 'sm') . '<b>' . e($r['nama_lengkap']) . '</b></div></td>';
        if ($tampilPembimbing) echo '<td>' . ($r['pembimbing'] ? e($r['pembimbing']) : '<span class="chip c-bad">Belum ada</span>') . '</td>';
        echo '<td><div class="bar"><i style="width:' . $p['persen'] . '%"></i></div><span class="small2 muted">' . $p['total'] . ' ayat · ' . $p['persen'] . '%</span></td>'
           . '<td>' . $p['juz_tuntas'] . ' / 30</td><td>' . $r['streak'] . ' hari</td><td class="small2">' . hari_lalu($r['terakhir']) . '</td><td class="text-end text-nowrap">';
        if ($linkDetail) echo '<a class="btn btn-sm btn-line" href="' . url('pengajar/siswa_detail.php?id=' . (int)$r['id']) . '">Detail</a> ';
        echo '<a class="btn btn-sm btn-line" href="' . url('rapor.php?id=' . (int)$r['id']) . '"><i class="bi bi-file-earmark-text"></i> Rapor</a></td></tr>';
    }
    echo '</tbody></table></div></div>';
}

/** Peta hafalan yang bisa diklik: per juz / per surah, filter tuntas-sebagian-belum, dan detail. Guru ($edit) bisa menandai tuntas. */
function panel_progres(array $p, int $siswa_id = 0, bool $edit = false, string $awal = ''): string {
    $awal = in_array($awal, ['tuntas', 'sebagian', 'belum'], true) ? $awal : 'semua';
    $lbl = ['tuntas' => ['c-ok', 'Tuntas'], 'sebagian' => ['c-wait', 'Sebagian'], 'belum' => ['c-mute', 'Belum tuntas']];
    $filter = function (array $rows) use ($lbl): string {
        $c = ['semua' => count($rows), 'tuntas' => 0, 'sebagian' => 0, 'belum' => 0];
        foreach ($rows as $r) $c[$r['status']]++;
        $h = '<div class="filt-bar">';
        foreach (['semua' => 'Semua', 'tuntas' => 'Tuntas', 'sebagian' => 'Sebagian', 'belum' => 'Belum tuntas'] as $k => $t)
            $h .= '<button type="button" class="filt f-' . $k . '" data-filter="' . $k . '">' . $t . ' <b>' . $c[$k] . '</b></button>';
        return $h . '</div>';
    };
    $attr = function (string $jenis, array $r, string $judul, string $rentang): string {
        return ' data-detail data-jenis="' . $jenis . '" data-nomor="' . (int)$r['no'] . '" data-judul="' . e($judul) . '" data-rentang="' . e($rentang)
            . '" data-status="' . e($r['status']) . '" data-persen="' . (int)$r['persen'] . '" data-hafal="' . (int)$r['hafal']
            . '" data-jumlah="' . (int)$r['jumlah'] . '" data-manual="' . ($r['manual'] ? 1 : 0) . '"';
    };
    $h = '<div class="cx panel-prog" id="progres" data-awal="' . $awal . '">'
       . '<div class="tabs mb-3"><a href="#" data-tab="juz" class="on">Per juz</a><a href="#" data-tab="surah">Per surah</a></div>'
       . '<div data-view="juz">' . $filter($p['juz']) . '<div class="juz-grid">';
    foreach ($p['juz'] as $j) {
        $h .= '<button type="button" class="juz juz-btn ' . ($j['status'] === 'tuntas' ? 'full' : '') . ($j['manual'] ? ' man' : '') . '" style="--p:' . (int)$j['persen'] . '%"'
            . $attr('juz', $j, 'Juz ' . $j['no'], $j['rentang']) . ' title="Juz ' . $j['no'] . ': ' . $lbl[$j['status']][1] . '"><span>' . $j['no'] . '</span><i></i></button>';
    }
    $h .= '</div><div class="juz-leg"><span><b class="sw full"></b>Tuntas</span><span><b class="sw part"></b>Sebagian</span><span><b class="sw"></b>Belum</span>'
        . '<span class="ms-auto">Klik juz untuk melihat detail</span></div></div>'
        . '<div data-view="surah" hidden>' . $filter($p['surah']) . '<div class="surah-list">';
    foreach ($p['surah'] as $r) {
        $h .= '<button type="button" class="srow"' . $attr('surah', $r, $r['no'] . '. ' . $r['nama'], $r['jumlah'] . ' ayat') . '>'
            . '<span class="sn">' . (int)$r['no'] . '</span><span class="snm">' . e($r['nama']) . ($r['manual'] ? ' <i class="bi bi-patch-check-fill text-success" title="Ditandai guru"></i>' : '') . '</span>'
            . '<span class="sbar"><span class="bar"><i style="width:' . (int)$r['persen'] . '%"></i></span></span>'
            . '<span class="sct">' . (int)$r['hafal'] . '/' . (int)$r['jumlah'] . '</span>'
            . '<span class="chip ' . $lbl[$r['status']][0] . '">' . $lbl[$r['status']][1] . '</span></button>';
    }
    $h .= '</div></div>'
        . '<div class="modal fade" id="mdHafalan" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">'
        . '<div class="modal-header"><h5 class="modal-title fw-bold" id="mdJudul"></h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>'
        . '<div class="modal-body"><div class="small2 muted mb-2" id="mdRentang"></div>'
        . '<div class="d-flex align-items-center gap-2 mb-3"><span id="mdStatus" class="chip"></span><span id="mdManual" class="chip c-ink" hidden><i class="bi bi-patch-check"></i> Ditandai guru</span></div>'
        . '<div class="bar mb-1"><i id="mdBar" style="width:0%"></i></div><div class="small2 muted" id="mdAngka"></div>'
        . ($edit ? '<p class="small2 mt-3 mb-0" id="mdInfo"></p>' : '') . '</div>';
    if ($edit) {
        $h .= '<div class="modal-footer" id="mdFoot"><form method="POST" action="' . url('pengajar/proses_tuntas.php') . '" id="mdForm" class="d-flex gap-2 flex-wrap">' . csrf_field()
            . '<input type="hidden" name="id" value="' . $siswa_id . '"><input type="hidden" name="jenis" value=""><input type="hidden" name="nomor" value="">'
            . '<button name="aksi" value="tandai" id="mdTandai" class="btn btn-ok"><i class="bi bi-check-lg"></i> Tandai tuntas</button>'
            . '<button name="aksi" value="batal" id="mdBatal" class="btn btn-bad"><i class="bi bi-x-lg"></i> Tandai belum tuntas</button></form></div>';
    }
    return $h . '</div></div></div></div>';
}

/* ---------- kerangka halaman ---------- */
function html_head(string $title): void { ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#17203a">
<title><?= e($title) ?> · Tahfidz</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<script>try{if(localStorage.getItem('tahfidz.side')==='1')document.documentElement.classList.add('side-collapsed')}catch(e){}</script>
<link href="<?= url('assets/style.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/style.css') ?: 1 ?>" rel="stylesheet">
</head>
<?php }

function page_header(string $title, string $aktif = ''): void {
    global $pdo;
    $role = $_SESSION['role'] ?? ''; $nama = $_SESSION['nama'] ?? ''; $uid = (int)($_SESSION['user_id'] ?? 0);
    $menu = [
        'admin' => ['admin/dashboard.php' => ['Ringkasan', 'grid-1x2'], 'admin/users.php' => ['Pengguna', 'people'],
                    'admin/setoran.php' => ['Setoran', 'journal-text'], 'admin/absensi.php' => ['Absensi', 'calendar-check'],
                    'admin/rekap.php' => ['Rekap', 'bar-chart-line']],
        'pengajar' => ['pengajar/dashboard.php' => ['Validasi', 'patch-check'], 'pengajar/input.php' => ['Input', 'pencil-square'],
                       'pengajar/absen.php' => ['Absen', 'calendar-check'], 'pengajar/siswa.php' => ['Murid', 'people']],
        'siswa' => ['siswa/dashboard.php' => ['Beranda', 'house-door'], 'siswa/absen.php' => ['Absensi', 'calendar-check'], 'siswa/pencapaian.php' => ['Pencapaian', 'trophy'], 'rapor.php' => ['Rapor', 'file-earmark-text']],
    ][$role] ?? [];
    $cnt = 0;
    if ($role === 'pengajar') {
        $st = $pdo->prepare("SELECT COUNT(*) FROM setoran s JOIN users u ON u.id = s.siswa_id WHERE s.status = 'pending' AND u.pembimbing_id = ?");
        $st->execute([$uid]);
        $cnt = (int)$st->fetchColumn();
    }
    if ($aktif === '') foreach ($menu as $p => $_) if (str_ends_with($_SERVER['SCRIPT_NAME'], $p)) $aktif = $p;
    $GLOBALS['_nav'] = [$menu, $aktif, $cnt];
    html_head($title);
    ?>
<body>
<div class="side-bd" data-side-close></div>
<aside class="side" id="sidebar" aria-label="Menu utama">
  <div class="side-head">
    <a class="brand" href="<?= url() ?>"><span class="logo arab">ح</span><span class="lb">Tahfidz</span></a>
    <button type="button" class="side-x" data-side-close aria-label="Tutup menu"><i class="bi bi-x-lg"></i></button>
  </div>
  <button type="button" class="side-toggle" data-side-toggle aria-controls="sidebar" aria-expanded="true" aria-label="Ciutkan menu samping" title="Ciutkan / lebarkan menu">
    <i class="bi bi-chevron-left"></i>
  </button>
  <nav class="nvs">
    <?php foreach ($menu as $p => [$l, $ic]): ?>
      <a class="nv <?= $aktif === $p ? 'on' : '' ?>" href="<?= url($p) ?>" data-tip="<?= e($l) ?>"<?= $aktif === $p ? ' aria-current="page"' : '' ?>>
        <i class="bi bi-<?= $ic ?>"></i><span class="lb"><?= $l ?></span>
        <?php if ($p === 'pengajar/dashboard.php' && $cnt > 0): ?><span class="cnt"><?= $cnt ?></span><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="me">
    <div class="me-row"><?= avatar($nama, $uid, 'sm') ?><div class="lb"><?= e($nama) ?><small><?= role_label($role) ?></small></div></div>
    <a class="sm" href="<?= url('profil.php') ?>" data-tip="Profil &amp; password"><i class="bi bi-person-gear"></i><span class="lb">Profil &amp; password</span></a>
    <a class="sm" href="<?= url('logout.php') ?>" data-tip="Keluar"><i class="bi bi-box-arrow-right"></i><span class="lb">Keluar</span></a>
  </div>
</aside>
<header class="topm">
  <button type="button" class="topm-btn" data-side-toggle aria-controls="sidebar" aria-expanded="false" aria-label="Buka menu"><i class="bi bi-list"></i></button>
  <a class="brand" href="<?= url() ?>"><span class="logo arab">ح</span><span>Tahfidz</span></a>
  <a href="<?= url('profil.php') ?>" class="topm-me" aria-label="Profil"><?= avatar($nama, $uid, 'sm') ?></a>
</header>
<main class="main"><div class="wrap">
<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
  <div class="alert alert-<?= e($f['type']) ?> alert-dismissible fade show"><?= e($f['msg']) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif;
}

function page_footer(string $extra = ''): void {
    [$menu, $aktif, $cnt] = $GLOBALS['_nav'] ?? [[], '', 0];
    $menu['profil.php'] = ['Profil', 'person-circle'];
    ?>
</div></main>
<nav class="tabbar">
  <?php foreach ($menu as $p => [$l, $ic]): ?>
    <a href="<?= url($p) ?>" class="<?= ($aktif === $p || ($p === 'profil.php' && str_ends_with($_SERVER['SCRIPT_NAME'], 'profil.php'))) ? 'on' : '' ?>"><i class="bi bi-<?= $ic ?>"></i><?= $l ?>
      <?php if ($p === 'pengajar/dashboard.php' && $cnt > 0): ?><span class="cnt"><?= $cnt ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= url('assets/app.js') ?>?v=<?= @filemtime(__DIR__ . '/../assets/app.js') ?: 1 ?>"></script>
<?= $extra ?>
</body>
</html>
<?php }
