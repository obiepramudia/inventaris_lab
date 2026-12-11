<?php
// Koneksi database dan fungsi bantu global
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli('localhost', 'root', '', 'db_inventaris_lab');
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    die('Koneksi database gagal: ' . $ex->getMessage());
}

// Amankan teks sebelum ditampilkan (cegah XSS)
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function rupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl_indo($tgl) {
    if (!$tgl || $tgl === '0000-00-00') return '-';
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $ts = strtotime($tgl);
    if (!$ts) return e($tgl);
    return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

// Pesan satu kali tampil setelah proses simpan, ubah, atau hapus
function flash($pesan, $tipe = 'success') {
    $_SESSION['flash'] = [$pesan, $tipe];
}

// Token CSRF sederhana berbasis session
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf() {
    $token = $_POST['csrf_token'] ?? '';
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        throw new Exception('Sesi formulir tidak valid atau kedaluwarsa. Silakan muat ulang halaman.');
    }
}

// Jalankan query dengan prepared statement.
// SELECT mengembalikan array baris. INSERT, UPDATE, DELETE mengembalikan true.
function q($sql, $types = '', $params = []) {
    global $koneksi;
    $st = $koneksi->prepare($sql);
    if ($types !== '') {
        $st->bind_param($types, ...$params);
    }
    $st->execute();
    $hasil = $st->get_result();
    return $hasil ? $hasil->fetch_all(MYSQLI_ASSOC) : true;
}

// Ambil satu nilai saja, misalnya hasil COUNT atau SUM
function satu($sql, $types = '', $params = []) {
    $r = q($sql, $types, $params);
    return $r ? array_values($r[0])[0] : 0;
}

function pesan_error($ex) {
    switch ($ex->getCode()) {
        case 1062: return 'Gagal: data duplikat. Kode, nomor induk, atau nama sudah digunakan.';
        case 1451: return 'Gagal: data masih terhubung dengan transaksi atau perangkat lain sehingga tidak dapat dihapus.';
        case 1452: return 'Gagal: data induk (kategori, lokasi, peminjam, atau perangkat) tidak ditemukan.';
        default:   return 'Gagal: ' . $ex->getMessage();
    }
}

function badge($teks) {
    $map = [
        'Baik'                 => ['badge-soft-success', 'bi-check-circle-fill'],
        'Rusak Ringan'         => ['badge-soft-warning', 'bi-exclamation-triangle-fill'],
        'Rusak Berat'          => ['badge-soft-danger',  'bi-x-octagon-fill'],
        'Dipinjam'             => ['badge-soft-warning', 'bi-arrow-left-right'],
        'Dikembalikan'         => ['badge-soft-success', 'bi-check2-all'],
        'Terlambat'            => ['badge-soft-danger',  'bi-clock-history'],
        'Mahasiswa'            => ['badge-soft-primary', 'bi-mortarboard-fill'],
        'Dosen'                => ['badge-soft-indigo',  'bi-person-workspace'],
        'Staf'                 => ['badge-soft-slate',   'bi-person-badge-fill'],
        'Pemeriksaan'          => ['badge-soft-info',    'bi-search'],
        'Perbaikan'            => ['badge-soft-warning', 'bi-wrench-adjustable'],
        'Penggantian Komponen' => ['badge-soft-danger',  'bi-cpu-fill'],
        'Pembersihan'          => ['badge-soft-success', 'bi-stars'],
    ];
    [$cls, $ico] = $map[$teks] ?? ['badge-soft-slate', 'bi-tag-fill'];
    return '<span class="badge-pill-custom ' . $cls . '"><i class="bi ' . $ico . '"></i> ' . e($teks) . '</span>';
}

// Format isi sel berdasarkan nama kolom
function sel($kolom, $nilai) {
    if ($nilai === null || $nilai === '') return '<span class="text-muted">-</span>';
    if (in_array($kolom, ['kondisi', 'status', 'jenis'], true)) {
        return badge($nilai);
    }
    if (strpos($kolom, 'biaya') !== false) {
        return '<span class="font-mono fw-semibold text-dark">' . rupiah($nilai) . '</span>';
    }
    if (strpos($kolom, 'kode_') === 0 || $kolom === 'nomor_induk') {
        return '<span class="code-chip">' . e($nilai) . '</span>';
    }
    if (strpos($kolom, 'tanggal') !== false) {
        return '<span class="text-nowrap">' . tgl_indo($nilai) . '</span>';
    }
    return e($nilai);
}

// Cetak tabel dari array hasil query. Nama kolom diambil dari alias SQL.
function tabel($rows) {
    if (!$rows) {
        echo '<div class="empty-state py-4 text-center text-muted"><i class="bi bi-inbox fs-3 d-block mb-2 opacity-50"></i>Tidak ada data untuk ditampilkan.</div>';
        return;
    }
    echo '<div class="table-responsive"><table class="table table-modern align-middle mb-0"><thead><tr>';
    foreach (array_keys($rows[0]) as $k) {
        echo '<th>' . e(ucwords(str_replace('_', ' ', $k))) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $k => $v) {
            echo '<td>' . sel($k, $v) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

// Tabel di dalam kartu modern
function kartu($judul, $rows, $ikon = 'bi-table', $sub = '') {
    echo '<div class="card card-surface mb-4">';
    echo '<div class="card-header d-flex align-items-center justify-content-between">';
    echo '<div class="d-flex align-items-center gap-2"><span class="card-title-icon"><i class="bi ' . e($ikon) . '"></i></span><div><div class="fw-semibold text-dark">' . e($judul) . '</div>';
    if ($sub !== '') echo '<div class="text-muted small fw-normal">' . e($sub) . '</div>';
    echo '</div></div>';
    if ($rows) echo '<span class="badge bg-light text-secondary border">' . count($rows) . ' baris</span>';
    echo '</div><div class="card-body p-0">';
    tabel($rows);
    echo '</div></div>';
}
