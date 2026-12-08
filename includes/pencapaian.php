<?php
/* ---------- pencapaian: lencana, saran murajaah, grafik progres ---------- */

/** Daftar lencana. Sekali diraih, lencana tetap tersimpan walaupun kondisinya berubah. */
function lencana_daftar(): array {
    return [
        'pertama'    => ['nama' => 'Langkah Pertama', 'ikon' => 'flag',          'ket' => 'Setoran pertamamu divalidasi guru',    'cek' => fn($f) => $f['n_valid'] >= 1],
        'ayat100'    => ['nama' => '100 Ayat',        'ikon' => 'book',          'ket' => 'Menghafal 100 ayat',                   'cek' => fn($f) => $f['ayat'] >= 100],
        'ayat500'    => ['nama' => '500 Ayat',        'ikon' => 'book-half',     'ket' => 'Menghafal 500 ayat',                   'cek' => fn($f) => $f['ayat'] >= 500],
        'ayat1000'   => ['nama' => '1000 Ayat',       'ikon' => 'journal-bookmark', 'ket' => 'Menghafal 1000 ayat',               'cek' => fn($f) => $f['ayat'] >= 1000],
        'streak3'    => ['nama' => 'Tiga Hari',       'ikon' => 'fire',          'ket' => 'Setor 3 hari berturut-turut',          'cek' => fn($f) => $f['streak'] >= 3],
        'streak7'    => ['nama' => 'Sepekan Penuh',   'ikon' => 'fire',          'ket' => 'Setor 7 hari berturut-turut',          'cek' => fn($f) => $f['streak'] >= 7],
        'streak30'   => ['nama' => 'Istiqamah',       'ikon' => 'lightning-charge', 'ket' => 'Setor 30 hari berturut-turut',      'cek' => fn($f) => $f['streak'] >= 30],
        'surah1'     => ['nama' => 'Surah Pertama',   'ikon' => 'bookmark-star', 'ket' => 'Menuntaskan 1 surah',                  'cek' => fn($f) => $f['surah_tuntas'] >= 1],
        'surah10'    => ['nama' => 'Sepuluh Surah',   'ikon' => 'bookmarks',     'ket' => 'Menuntaskan 10 surah',                 'cek' => fn($f) => $f['surah_tuntas'] >= 10],
        'juz1'       => ['nama' => 'Juz Pertama',     'ikon' => 'grid-3x3-gap',  'ket' => 'Menuntaskan 1 juz',                    'cek' => fn($f) => $f['juz_tuntas'] >= 1],
        'juz5'       => ['nama' => 'Lima Juz',        'ikon' => 'grid',          'ket' => 'Menuntaskan 5 juz',                    'cek' => fn($f) => $f['juz_tuntas'] >= 5],
        'amma'       => ['nama' => 'Juz Amma',        'ikon' => 'stars',         'ket' => 'Menuntaskan juz 30',                   'cek' => fn($f) => $f['amma']],
        'hafiz'      => ['nama' => '30 Juz',          'ikon' => 'trophy',        'ket' => 'Menuntaskan seluruh Al-Qur\'an',       'cek' => fn($f) => $f['juz_tuntas'] >= 30],
        'nilai90'    => ['nama' => 'Nilai Mantap',    'ikon' => 'star',          'ket' => 'Rata-rata kelancaran 90+ (min. 5 setoran)', 'cek' => fn($f) => $f['n_nilai'] >= 5 && $f['rata_k'] >= 90],
        'murajaah10' => ['nama' => 'Rajin Murajaah',  'ikon' => 'arrow-repeat',  'ket' => '10 setoran murajaah divalidasi',       'cek' => fn($f) => $f['n_murajaah'] >= 10],
        'hadir10'    => ['nama' => 'Rajin Hadir',     'ikon' => 'calendar-check', 'ket' => 'Hadir di 10 pertemuan',               'cek' => fn($f) => $f['hadir'] >= 10],
        'target'     => ['nama' => 'Target Tercapai', 'ikon' => 'bullseye',      'ket' => 'Mencapai target hafalan mingguan',     'cek' => fn($f) => $f['target'] > 0 && $f['minggu'] >= $f['target']],
    ];
}

/** Rentetan hari beruntun terpanjang sepanjang masa (setoran valid). */
function streak_terpanjang(PDO $pdo, int $id): int {
    $st = $pdo->prepare("SELECT DISTINCT tanggal_setor FROM setoran WHERE siswa_id = ? AND status = 'valid' ORDER BY tanggal_setor ASC");
    $st->execute([$id]);
    $best = 0; $cur = 0; $prev = null;
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $d) {
        $cur = ($prev !== null && (int)round((strtotime($d) - strtotime($prev)) / 86400) === 1) ? $cur + 1 : 1;
        $best = max($best, $cur); $prev = $d;
    }
    return $best;
}

function fakta_lencana(PDO $pdo, int $id): array {
    $p = hitung_progress($pdo, $id);
    $st = $pdo->prepare("SELECT COUNT(*) AS n_valid, COALESCE(SUM(jenis = 'murajaah'), 0) AS n_murajaah,
        COUNT(nilai_kelancaran) AS n_nilai, AVG(nilai_kelancaran) AS rata_k FROM setoran WHERE siswa_id = ? AND status = 'valid'");
    $st->execute([$id]);
    $r = $st->fetch();
    $t = $pdo->prepare("SELECT target_mingguan FROM users WHERE id = ?");
    $t->execute([$id]);
    return [
        'n_valid' => (int)$r['n_valid'], 'n_murajaah' => (int)$r['n_murajaah'], 'n_nilai' => (int)$r['n_nilai'], 'rata_k' => (float)($r['rata_k'] ?? 0),
        'ayat' => $p['total'], 'surah_tuntas' => $p['surah_tuntas'], 'juz_tuntas' => $p['juz_tuntas'],
        'amma' => ($p['juz'][29]['status'] ?? '') === 'tuntas',
        'streak' => streak_terpanjang($pdo, $id), 'hadir' => rekap_absen($pdo, $id)['hadir'],
        'target' => (int)$t->fetchColumn(), 'minggu' => ayat_minggu_ini($pdo, $id),
    ];
}

/**
 * Cek lencana dan simpan yang baru diraih. 'baru' = lencana yang belum pernah dilihat murid.
 * $tandaiDilihat hanya true di halaman murid sendiri.
 */
function sinkron_lencana(PDO $pdo, int $id, bool $tandaiDilihat = false): array {
    $ada = []; $baru = [];
    try {
        $st = $pdo->prepare("SELECT kode, diraih_pada, dilihat FROM lencana_murid WHERE siswa_id = ?");
        $st->execute([$id]);
        foreach ($st as $r) $ada[$r['kode']] = $r;
        $f = fakta_lencana($pdo, $id);
        $ins = $pdo->prepare("INSERT IGNORE INTO lencana_murid (siswa_id, kode, diraih_pada) VALUES (?, ?, CURDATE())");
        foreach (lencana_daftar() as $k => $d) {
            if (!isset($ada[$k]) && $d['cek']($f)) {
                $ins->execute([$id, $k]);
                $ada[$k] = ['kode' => $k, 'diraih_pada' => date('Y-m-d'), 'dilihat' => 0];
            }
        }
        foreach ($ada as $k => $r) if (!(int)$r['dilihat']) $baru[] = $k;
        if ($tandaiDilihat && $baru) $pdo->prepare("UPDATE lencana_murid SET dilihat = 1 WHERE siswa_id = ?")->execute([$id]);
    } catch (PDOException $e) { /* tabel lencana_murid belum dibuat */ }
    return ['ada' => $ada, 'baru' => $baru];
}

function render_lencana(array $ada, array $baru = []): string {
    $h = '<div class="lc-grid">';
    foreach (lencana_daftar() as $k => $d) {
        $dapat = isset($ada[$k]);
        $h .= '<div class="lc ' . ($dapat ? (in_array($k, $baru, true) ? 'baru' : '') : 'kunci') . '"><div class="lci"><i class="bi bi-' . ($dapat ? $d['ikon'] : 'lock') . '"></i></div>'
            . '<b>' . e($d['nama']) . '</b><small>' . ($dapat ? 'Diraih ' . tgl($ada[$k]['diraih_pada']) : e($d['ket'])) . '</small></div>';
    }
    return $h . '</div>';
}

/** Surah yang sudah dihafal tapi lama tidak disetor (ziyadah/murajaah valid). Yang paling lama di atas. */
function saran_murajaah(PDO $pdo, int $id, int $hari = 14, int $limit = 6): array {
    $p = hitung_progress($pdo, $id);
    $st = $pdo->prepare("SELECT surah_id, MAX(tanggal_setor) AS terakhir FROM setoran
        WHERE siswa_id = ? AND status = 'valid' AND jenis IN ('ziyadah', 'murajaah') GROUP BY surah_id");
    $st->execute([$id]);
    $last = [];
    foreach ($st as $r) $last[(int)$r['surah_id']] = $r['terakhir'];
    $out = [];
    foreach ($p['surah'] as $s) {
        if ($s['hafal'] <= 0) continue;
        $t = $last[$s['no']] ?? null;
        $sel = $t ? (int)((strtotime('today') - strtotime($t)) / 86400) : null;
        if ($sel !== null && $sel < $hari) continue;
        $out[] = $s + ['terakhir' => $t, 'hari' => $sel];
    }
    usort($out, fn($a, $b) => ($b['hari'] ?? PHP_INT_MAX) <=> ($a['hari'] ?? PHP_INT_MAX));
    return array_slice($out, 0, $limit);
}

function render_saran(array $saran, bool $bisaSetor = false): string {
    if (!$saran) return kosong('emoji-smile', 'Hafalan terjaga', 'Tidak ada surah yang sudah lama tidak diulang.');
    $h = '<div class="cx flat">';
    foreach ($saran as $s) {
        $kapan = $s['hari'] === null ? 'belum pernah dicatat' : $s['hari'] . ' hari lalu';
        $h .= '<div class="d-flex align-items-center gap-3 p-3 border-bottom"><span class="chip c-ink">' . (int)$s['no'] . '</span>'
            . '<div class="flex-grow-1"><b>' . e($s['nama']) . '</b><div class="small2 muted">' . (int)$s['hafal'] . '/' . (int)$s['jumlah'] . ' ayat dihafal · terakhir disetor: ' . $kapan . '</div></div>';
        if ($bisaSetor) $h .= '<a class="btn btn-sm btn-emas" href="' . url('siswa/dashboard.php?surah=' . (int)$s['no'] . '&jenis=murajaah#setor') . '"><i class="bi bi-arrow-repeat"></i> Murajaah</a>';
        $h .= '</div>';
    }
    return $h . '</div>';
}

/** Ayat baru, rata-rata nilai per bulan (6 bulan terakhir). */
function data_bulanan(PDO $pdo, int $id, int $n = 6): array {
    $nm = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $d = new DateTime('first day of this month');
    $d->modify('-' . ($n - 1) . ' month');
    $awal = $d->format('Y-m-01');
    $kunci = []; $label = [];
    for ($i = 0; $i < $n; $i++) { $kunci[] = $d->format('Y-m'); $label[] = $nm[(int)$d->format('n') - 1] . ' ' . $d->format('y'); $d->modify('+1 month'); }
    $st = $pdo->prepare("SELECT DATE_FORMAT(tanggal_setor, '%Y-%m') AS ym,
        COALESCE(SUM(CASE WHEN jenis = 'ziyadah' THEN ayat_selesai - ayat_mulai + 1 END), 0) AS ayat,
        ROUND(AVG(nilai_kelancaran)) AS k, ROUND(AVG(nilai_tajwid)) AS t
        FROM setoran WHERE siswa_id = ? AND status = 'valid' AND tanggal_setor >= ? GROUP BY ym");
    $st->execute([$id, $awal]);
    $map = [];
    foreach ($st as $r) $map[$r['ym']] = $r;
    $ayat = []; $k = []; $t = [];
    foreach ($kunci as $ym) {
        $ayat[] = (int)($map[$ym]['ayat'] ?? 0);
        $k[] = isset($map[$ym]) && $map[$ym]['k'] !== null ? (int)$map[$ym]['k'] : null;
        $t[] = isset($map[$ym]) && $map[$ym]['t'] !== null ? (int)$map[$ym]['t'] : null;
    }
    return ['label' => $label, 'ayat' => $ayat, 'k' => $k, 't' => $t];
}

/** Kembalikan [html, js]. js dikirim ke page_footer(). */
function grafik_siswa(PDO $pdo, int $id): array {
    $d = data_bulanan($pdo, $id);
    if (!array_sum($d['ayat']) && !array_filter($d['k'], fn($x) => $x !== null)) {
        return [kosong('graph-up', 'Belum ada data grafik', 'Grafik muncul setelah ada setoran yang divalidasi.'), ''];
    }
    $html = '<div class="row g-3"><div class="col-lg-6"><div class="cx"><h2 class="h6 fw-bold mb-3">Hafalan baru per bulan (ayat)</h2><canvas id="gAyat" height="150"></canvas></div></div>'
          . '<div class="col-lg-6"><div class="cx"><h2 class="h6 fw-bold mb-3">Rata-rata nilai per bulan</h2><canvas id="gNilai" height="150"></canvas></div></div></div>';
    $js = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script><script>
var L=' . json_encode($d['label']) . ';
new Chart(document.getElementById("gAyat"),{type:"bar",data:{labels:L,datasets:[{label:"Ayat baru",data:' . json_encode($d['ayat']) . ',backgroundColor:"#e3a72f",borderRadius:6}]},
options:{plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{precision:0}},x:{grid:{display:false}}}}});
new Chart(document.getElementById("gNilai"),{type:"line",data:{labels:L,datasets:[
{label:"Kelancaran",data:' . json_encode($d['k']) . ',borderColor:"#17203a",backgroundColor:"#17203a",tension:.3,spanGaps:true},
{label:"Tajwid",data:' . json_encode($d['t']) . ',borderColor:"#1f9d7a",backgroundColor:"#1f9d7a",tension:.3,spanGaps:true}]},
options:{plugins:{legend:{position:"bottom"}},scales:{y:{min:0,max:100},x:{grid:{display:false}}}}});
</script>';
    return [$html, $js];
}
