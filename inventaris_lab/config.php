<?php
// Koneksi database dan fungsi bantu yang dipakai semua halaman
session_start();
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli('localhost', 'root', '', 'db_inventaris_lab');
    $koneksi->set_charset('utf8mb4');
} catch (mysqli_sql_exception $ex) {
    die('Koneksi database gagal: ' . $ex->getMessage());
}

// Amankan teks sebelum ditampilkan (cegah XSS)
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

// Pesan satu kali tampil setelah proses simpan, ubah, atau hapus
function flash($pesan, $tipe = 'success') { $_SESSION['flash'] = [$pesan, $tipe]; }

// Jalankan query dengan prepared statement.
// SELECT mengembalikan array baris. INSERT, UPDATE, DELETE mengembalikan true.
function q($sql, $types = '', $params = []) {
    global $koneksi;
    $st = $koneksi->prepare($sql);
    if ($types !== '') { $st->bind_param($types, ...$params); }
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
        case 1062: return 'Gagal: data duplikat. Kode atau nama sudah dipakai.';
        case 1451: return 'Gagal: data masih dipakai di tabel lain, jadi tidak bisa dihapus.';
        case 1452: return 'Gagal: data induk (kategori, lokasi, atau perangkat) tidak ditemukan.';
        default:   return 'Gagal: ' . $ex->getMessage();
    }
}

function badge($teks) {
    $warna = ['Baik' => 'success', 'Rusak Ringan' => 'warning', 'Rusak Berat' => 'danger',
              'Dipinjam' => 'warning', 'Dikembalikan' => 'success', 'Terlambat' => 'danger'];
    return '<span class="badge text-bg-' . ($warna[$teks] ?? 'secondary') . '">' . e($teks) . '</span>';
}

// Format isi sel berdasarkan nama kolom
function sel($kolom, $nilai) {
    if ($nilai === null || $nilai === '') return '-';
    if (in_array($kolom, ['kondisi', 'status'])) return badge($nilai);
    if (strpos($kolom, 'biaya') !== false) return rupiah($nilai);
    return e($nilai);
}

// Cetak tabel dari array hasil query. Nama kolom diambil dari alias SQL.
function tabel($rows) {
    if (!$rows) { echo '<p class="text-muted p-3 mb-0">Tidak ada data.</p>'; return; }
    echo '<div class="table-responsive"><table class="table table-striped table-hover align-middle mb-0"><thead class="table-light"><tr>';
    foreach (array_keys($rows[0]) as $k) echo '<th>' . e(ucwords(str_replace('_', ' ', $k))) . '</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $k => $v) echo '<td>' . sel($k, $v) . '</td>';
        echo '</tr>';
    }
    echo '</tbody></table></div>';
}

// Tabel di dalam kartu Bootstrap
function kartu($judul, $rows) {
    echo '<div class="card shadow-sm mb-4"><div class="card-header fw-semibold">' . e($judul) . '</div><div class="card-body p-0">';
    tabel($rows);
    echo '</div></div>';
}
