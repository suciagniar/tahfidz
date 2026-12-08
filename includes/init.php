<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once __DIR__ . '/../koneksi.php';

const TOTAL_AYAT = 6236;
// Awal tiap juz: [nomor surah, nomor ayat]
const JUZ_MULAI = [[1,1],[2,142],[2,253],[3,93],[4,24],[4,148],[5,82],[6,111],[7,88],[8,41],[9,93],[11,6],[12,53],[15,1],[17,1],
                   [18,75],[21,1],[23,1],[25,21],[27,56],[29,46],[33,31],[36,28],[39,32],[41,47],[46,1],[51,31],[58,1],[67,1],[78,1]];

/* ---------- dasar ---------- */
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url(string $p = ''): string { return BASE_URL . ltrim($p, '/'); }
function redirect(string $p): void { header('Location: ' . url($p)); exit; }
function require_role(string $role): void {
    if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== $role) redirect('login.php');
}
function csrf_field(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Permintaan tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}
function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }
function tgl(string $d): string { return date('d/m/Y', strtotime($d)); }
function jenis_label(string $j): string { return ['ziyadah' => 'Hafalan baru', 'murajaah' => 'Murajaah', 'tahsin' => 'Tahsin'][$j] ?? $j; }
function role_label(string $r): string { return ['admin' => 'Admin', 'pengajar' => 'Pengajar', 'siswa' => 'Murid'][$r] ?? $r; }
function status_badge(string $s): string {
    $m = ['pending' => ['c-wait', 'Menunggu'], 'valid' => ['c-ok', 'Valid'], 'ulang' => ['c-bad', 'Perlu diulang'], 'alpa' => ['c-mute', 'Alpa']];
    [$c, $t] = $m[$s] ?? ['c-mute', $s];
    return "<span class=\"chip $c\">$t</span>";
}
function nilai_teks(array $r): string {
    if ($r['nilai_kelancaran'] === null && $r['nilai_tajwid'] === null) return '–';
    return 'Lancar <b>' . (int)$r['nilai_kelancaran'] . '</b> · Tajwid <b>' . (int)$r['nilai_tajwid'] . '</b>';
}
/** Cocokkan password. Password lama yang masih teks biasa tetap dikenali (lalu sebaiknya di-hash ulang). */
function verifikasi_password(string $tersimpan, string $input): bool {
    if (password_get_info($tersimpan)['algo'] !== null) return password_verify($input, $tersimpan);
    return hash_equals($tersimpan, $input);
}
function buat_password(int $n = 8): string {
    $set = 'abcdefghjkmnpqrstuvwxyz23456789'; $o = '';
    for ($i = 0; $i < $n; $i++) $o .= $set[random_int(0, strlen($set) - 1)];
    return $o;
}

/* ---------- validasi setoran (dipakai murid & guru) ---------- */
function validasi_setoran(PDO $pdo, int $surah_id, int $mulai, int $selesai, string $jenis, string $tanggal): ?string {
    $st = $pdo->prepare("SELECT jumlah_ayat FROM master_surah WHERE id = ?");
    $st->execute([$surah_id]);
    $jumlah = (int)$st->fetchColumn();
    $d = DateTime::createFromFormat('Y-m-d', $tanggal);
    if (!$jumlah) return 'Surah tidak valid.';
    if (!in_array($jenis, ['ziyadah', 'murajaah', 'tahsin'], true)) return 'Jenis setoran tidak valid.';
    if ($mulai < 1 || $selesai < $mulai) return 'Ayat selesai tidak boleh lebih kecil dari ayat mulai.';
    if ($selesai > $jumlah) return "Surah ini hanya punya $jumlah ayat.";
    if (!$d || $d->format('Y-m-d') !== $tanggal || $tanggal > date('Y-m-d')) return 'Tanggal tidak valid.';
    return null;
}

/* ---------- hafalan: juz, progres, streak ---------- */
function surah_offsets(PDO $pdo): array {
    static $c = null;
    if ($c === null) {
        $c = ['cum' => [], 'jum' => [], 'nama' => []]; $acc = 0;
        foreach ($pdo->query("SELECT id, nama_surah, jumlah_ayat FROM master_surah ORDER BY id") as $r) {
            $c['nama'][(int)$r['id']] = $r['nama_surah'];
            $c['cum'][(int)$r['id']] = $acc;
            $c['jum'][(int)$r['id']] = (int)$r['jumlah_ayat'];
            $acc += (int)$r['jumlah_ayat'];
        }
    }
    return $c;
}
function juz_rentang(PDO $pdo): array {
    $o = surah_offsets($pdo); $st = [];
    foreach (JUZ_MULAI as [$s, $a]) $st[] = ($o['cum'][$s] ?? 0) + $a;
    $total = array_sum($o['jum']) ?: TOTAL_AYAT; $r = [];
    foreach ($st as $i => $x) $r[] = [$x, ($st[$i + 1] ?? $total + 1) - 1];
    return $r;
}
/** Teks "Surah ayat" dari nomor ayat berurutan (1..6236). */
function ayat_label(array $o, int $abs): string {
    foreach ($o['cum'] as $sid => $c) if ($abs <= $c + $o['jum'][$sid]) return ($o['nama'][$sid] ?? $sid) . ' ' . ($abs - $c);
    return '';
}
function status_hafalan(int $hafal, int $jumlah): string {
    return $hafal >= $jumlah ? 'tuntas' : ($hafal > 0 ? 'sebagian' : 'belum');
}
/** Juz / surah yang ditandai tuntas manual oleh guru. */
function hafalan_manual(PDO $pdo, int $siswa_id): array {
    $r = ['juz' => [], 'surah' => []];
    try {
        $st = $pdo->prepare("SELECT jenis, nomor FROM hafalan_manual WHERE siswa_id = ?");
        $st->execute([$siswa_id]);
        foreach ($st as $x) $r[$x['jenis']][] = (int)$x['nomor'];
    } catch (PDOException $e) { /* tabel belum dibuat: anggap kosong */ }
    return $r;
}
/** Ayat unik hafalan baru yang valid ditambah juz/surah yang ditandai guru. Ayat tumpang tindih tidak dihitung dua kali. */
function hitung_progress(PDO $pdo, int $siswa_id): array {
    $o = surah_offsets($pdo);
    $jr = juz_rentang($pdo);
    $man = hafalan_manual($pdo, $siswa_id);
    $st = $pdo->prepare("SELECT surah_id, ayat_mulai, ayat_selesai FROM setoran
        WHERE siswa_id = ? AND status = 'valid' AND jenis = 'ziyadah'");
    $st->execute([$siswa_id]);
    $raw = [];
    foreach ($st as $r) {
        $c = $o['cum'][(int)$r['surah_id']] ?? 0;
        $raw[] = [$c + (int)$r['ayat_mulai'], $c + (int)$r['ayat_selesai']];
    }
    foreach ($man['juz'] as $n) if (isset($jr[$n - 1])) $raw[] = $jr[$n - 1];
    foreach ($man['surah'] as $n) if (isset($o['cum'][$n])) $raw[] = [$o['cum'][$n] + 1, $o['cum'][$n] + $o['jum'][$n]];
    usort($raw, fn($x, $y) => $x[0] <=> $y[0]);
    $iv = [];
    foreach ($raw as [$a, $b]) {
        $n = count($iv);
        if ($n && $a <= $iv[$n - 1][1] + 1) $iv[$n - 1][1] = max($iv[$n - 1][1], $b); else $iv[] = [$a, $b];
    }
    $cover = function (int $x, int $y) use ($iv): int {
        $t = 0;
        foreach ($iv as [$a, $b]) { $lo = max($a, $x); $hi = min($b, $y); if ($hi >= $lo) $t += $hi - $lo + 1; }
        return $t;
    };
    $total = 0; foreach ($iv as [$a, $b]) $total += $b - $a + 1;
    $surah = []; $tuntas = 0;
    foreach ($o['cum'] as $sid => $c) {
        $jum = $o['jum'][$sid]; $h = $cover($c + 1, $c + $jum);
        $stt = status_hafalan($h, $jum);
        if ($stt === 'tuntas') $tuntas++;
        $surah[] = ['no' => $sid, 'nama' => $o['nama'][$sid] ?? '', 'jumlah' => $jum, 'hafal' => $h,
                    'persen' => (int)floor($h / $jum * 100), 'status' => $stt, 'manual' => in_array($sid, $man['surah'], true)];
    }
    $juz = []; $juzTuntas = 0;
    foreach ($jr as $i => [$x, $y]) {
        $len = $y - $x + 1; $h = $cover($x, $y);
        $stt = status_hafalan($h, $len);
        if ($stt === 'tuntas') $juzTuntas++;
        $juz[] = ['no' => $i + 1, 'persen' => $len ? (int)floor($h / $len * 100) : 0, 'hafal' => $h, 'jumlah' => $len, 'status' => $stt,
                  'manual' => in_array($i + 1, $man['juz'], true), 'rentang' => ayat_label($o, $x) . ' – ' . ayat_label($o, $y)];
    }
    return ['total' => $total, 'persen' => round($total / TOTAL_AYAT * 100, 1), 'surah_tuntas' => $tuntas, 'surah' => $surah, 'juz' => $juz, 'juz_tuntas' => $juzTuntas];
}
function hitung_streak(PDO $pdo, int $siswa_id): int {
    $st = $pdo->prepare("SELECT DISTINCT tanggal_setor FROM setoran WHERE siswa_id = ? AND status = 'valid' ORDER BY tanggal_setor DESC");
    $st->execute([$siswa_id]);
    $dates = $st->fetchAll(PDO::FETCH_COLUMN);
    if (!$dates) return 0;
    $cek = new DateTime('today');
    if ($dates[0] !== $cek->format('Y-m-d')) $cek->modify('-1 day');
    $n = 0;
    foreach ($dates as $d) {
        if ($d > $cek->format('Y-m-d')) continue;
        if ($d === $cek->format('Y-m-d')) { $n++; $cek->modify('-1 day'); } else break;
    }
    return $n;
}
function ayat_minggu_ini(PDO $pdo, int $siswa_id): int {
    $st = $pdo->prepare("SELECT COALESCE(SUM(ayat_selesai - ayat_mulai + 1), 0) FROM setoran
        WHERE siswa_id = ? AND status = 'valid' AND jenis = 'ziyadah' AND YEARWEEK(tanggal_setor, 1) = YEARWEEK(CURDATE(), 1)");
    $st->execute([$siswa_id]);
    return (int)$st->fetchColumn();
}
function rata_nilai(PDO $pdo, int $siswa_id): array {
    $st = $pdo->prepare("SELECT ROUND(AVG(nilai_kelancaran)) k, ROUND(AVG(nilai_tajwid)) t FROM setoran WHERE siswa_id = ? AND status = 'valid'");
    $st->execute([$siswa_id]);
    return $st->fetch() ?: ['k' => null, 't' => null];
}
function daftar_siswa(PDO $pdo, ?int $pengajar_id = null): array {
    $sql = "SELECT u.id, u.nama_lengkap, u.target_mingguan, p.nama_lengkap AS pembimbing,
              (SELECT MAX(tanggal_setor) FROM setoran WHERE siswa_id = u.id) AS terakhir
            FROM users u LEFT JOIN users p ON p.id = u.pembimbing_id
            WHERE u.role = 'siswa' AND u.aktif = 1" . ($pengajar_id ? " AND u.pembimbing_id = ?" : "") . " ORDER BY u.nama_lengkap";
    $st = $pdo->prepare($sql);
    $st->execute($pengajar_id ? [$pengajar_id] : []);
    $rows = $st->fetchAll();
    foreach ($rows as &$r) {
        $r['progress'] = hitung_progress($pdo, (int)$r['id']);
        $r['streak'] = hitung_streak($pdo, (int)$r['id']);
    }
    unset($r);
    return $rows;
}
/** Ambil data murid kalau peran yang login berhak melihatnya. */
function ambil_siswa_boleh(PDO $pdo, int $id): ?array {
    $role = $_SESSION['role'] ?? ''; $me = (int)($_SESSION['user_id'] ?? 0);
    $st = $pdo->prepare("SELECT u.*, p.nama_lengkap AS pembimbing FROM users u LEFT JOIN users p ON p.id = u.pembimbing_id WHERE u.id = ? AND u.role = 'siswa'");
    $st->execute([$id]);
    $s = $st->fetch();
    if (!$s) return null;
    if ($role === 'admin' || ($role === 'pengajar' && (int)$s['pembimbing_id'] === $me) || ($role === 'siswa' && $id === $me)) return $s;
    return null;
}
function hari_lalu(?string $d): string {
    if (!$d) return 'Belum pernah';
    $n = (int)((strtotime('today') - strtotime($d)) / 86400);
    return $n <= 0 ? 'Hari ini' : ($n === 1 ? 'Kemarin' : "$n hari lalu");
}

/* ---------- absensi ---------- */
function absen_opsi(): array { return ['hadir' => 'Hadir', 'izin' => 'Izin', 'sakit' => 'Sakit', 'alpa' => 'Alpa']; }
function absen_badge(string $s): string {
    $c = ['hadir' => 'c-ok', 'izin' => 'c-ink', 'sakit' => 'c-wait', 'alpa' => 'c-bad'][$s] ?? 'c-mute';
    return '<span class="chip ' . $c . '">' . e(absen_opsi()[$s] ?? $s) . '</span>';
}
/** Pertemuan mode "mandiri" yang timernya masih berjalan (murid masih boleh absen sendiri). */
function pertemuan_terbuka(array $p): bool {
    return ($p['mode'] ?? 'guru') === 'mandiri' && empty($p['final']) && !empty($p['buka_sampai']) && strtotime($p['buka_sampai']) > time();
}
/** Detik tersisa sebelum absen mandiri ditutup (0 kalau sudah habis). */
function sisa_detik(array $p): int { return max(0, strtotime($p['buka_sampai'] ?? 'now') - time()); }
/** Tutup absen mandiri: murid bimbingan yang belum absen otomatis jadi Alpa. Aman dipanggil berulang. */
function finalisasi_pertemuan(PDO $pdo, int $pid): void {
    $pdo->beginTransaction();
    try {
        $u = $pdo->prepare("UPDATE pertemuan SET final = 1 WHERE id = ? AND final = 0 AND mode = 'mandiri'");
        $u->execute([$pid]);
        if ($u->rowCount()) {
            $pdo->prepare("INSERT IGNORE INTO absensi (pertemuan_id, siswa_id, status, via, waktu_absen)
                SELECT p.id, u.id, 'alpa', 'otomatis', NULL FROM pertemuan p JOIN users u
                ON u.role = 'siswa' AND u.aktif = 1 AND u.pembimbing_id = p.pengajar_id WHERE p.id = ?")->execute([$pid]);
        }
        $pdo->commit();
    } catch (Throwable $t) { $pdo->rollBack(); throw $t; }
}
/** Tutup semua absen mandiri yang timernya sudah habis. Dipanggil di halaman yang menampilkan absensi. */
function tutup_pertemuan_kadaluarsa(PDO $pdo): void {
    static $sudah = false;
    if ($sudah) return;
    $sudah = true;
    try {
        $st = $pdo->prepare("SELECT id FROM pertemuan WHERE mode = 'mandiri' AND final = 0 AND buka_sampai <= ?");
        $st->execute([date('Y-m-d H:i:s')]);
        foreach ($st->fetchAll() as $r) finalisasi_pertemuan($pdo, (int)$r['id']);
    } catch (PDOException $e) { /* kolom absen mandiri belum ditambahkan ke database */ }
}
/** Absen mandiri yang sedang dibuka untuk murid ini dan belum ia isi. */
function absen_terbuka_siswa(PDO $pdo, int $siswa_id): array {
    tutup_pertemuan_kadaluarsa($pdo);
    try {
        $st = $pdo->prepare("SELECT p.*, u.nama_lengkap AS pengajar FROM pertemuan p
            JOIN users s ON s.id = ? AND s.pembimbing_id = p.pengajar_id JOIN users u ON u.id = p.pengajar_id
            WHERE p.mode = 'mandiri' AND p.final = 0 AND p.buka_sampai > ?
            AND NOT EXISTS (SELECT 1 FROM absensi a WHERE a.pertemuan_id = p.id AND a.siswa_id = s.id)
            ORDER BY p.buka_sampai");
        $st->execute([$siswa_id, date('Y-m-d H:i:s')]);
        return $st->fetchAll();
    } catch (PDOException $e) { return []; }
}
/** Keterangan cara absen tercatat, mis. "Absen sendiri 08:03". */
function absen_via_teks(array $a): string {
    $via = $a['via'] ?? 'guru';
    if ($via === 'mandiri') return 'Absen sendiri' . (!empty($a['waktu_absen']) ? ' ' . date('H:i', strtotime($a['waktu_absen'])) : '');
    if ($via === 'otomatis') return 'Tidak absen sebelum waktu habis';
    return 'Dicatat guru';
}
/** Rekap kehadiran satu murid. Rentang tanggal (Y-m-d) boleh dikosongkan untuk semua waktu. */
function rekap_absen(PDO $pdo, int $siswa_id, ?string $awal = null, ?string $akhir = null): array {
    $sql = "SELECT a.status, COUNT(*) AS n FROM absensi a JOIN pertemuan p ON p.id = a.pertemuan_id WHERE a.siswa_id = ?";
    $par = [$siswa_id];
    if ($awal && $akhir) { $sql .= " AND p.tanggal BETWEEN ? AND ?"; $par[] = $awal; $par[] = $akhir; }
    $r = ['hadir' => 0, 'izin' => 0, 'sakit' => 0, 'alpa' => 0];
    tutup_pertemuan_kadaluarsa($pdo);
    try {
        $st = $pdo->prepare($sql . " GROUP BY a.status");
        $st->execute($par);
        foreach ($st as $x) $r[$x['status']] = (int)$x['n'];
    } catch (PDOException $e) { /* tabel absensi belum dibuat */ }
    $r['total'] = array_sum($r);
    $r['persen'] = $r['total'] ? (int)round($r['hadir'] / $r['total'] * 100) : 0;
    return $r;
}

require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/pencapaian.php';
