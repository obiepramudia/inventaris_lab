<?php
// Laporan dan rekapitulasi. Setiap query memakai JOIN, GROUP BY, dan fungsi agregat.
require 'config.php';
$judul = 'Laporan'; $aktif = 'laporan';
require 'layout_atas.php';

$idp = (int)($_GET['id_perangkat'] ?? 0);
$daftarPerangkat = q("SELECT id_perangkat, nama_perangkat FROM perangkat ORDER BY nama_perangkat");
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Laporan dan Rekapitulasi</h3>
    <button onclick="window.print()" class="btn btn-outline-secondary btn-sm d-print-none">Cetak</button>
</div>

<?php
// 1. Jumlah seluruh perangkat dan komputer (PC Desktop dan Laptop)
kartu('1. Ringkasan Jumlah Perangkat', q("
    SELECT COUNT(*) AS jenis_perangkat,
           SUM(p.jumlah) AS total_unit,
           SUM(CASE WHEN k.nama_kategori IN ('PC Desktop','Laptop') THEN p.jumlah ELSE 0 END) AS total_komputer
    FROM perangkat p JOIN kategori k ON k.id_kategori = p.id_kategori"));

// 2. Perangkat rusak
kartu('2. Daftar Perangkat yang Rusak', q("
    SELECT p.kode_perangkat, p.nama_perangkat, k.nama_kategori AS kategori, l.nama_lokasi AS lokasi, p.kondisi, p.jumlah
    FROM perangkat p
    JOIN kategori k ON k.id_kategori = p.id_kategori
    JOIN lokasi l ON l.id_lokasi = p.id_lokasi
    WHERE p.kondisi <> 'Baik'
    ORDER BY p.kondisi DESC, p.nama_perangkat"));

// 3. Jumlah perangkat per kategori
kartu('3. Jumlah Perangkat per Kategori', q("
    SELECT k.nama_kategori AS kategori, COUNT(p.id_perangkat) AS jenis_perangkat, COALESCE(SUM(p.jumlah), 0) AS total_unit
    FROM kategori k LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY total_unit DESC"));

// 4. Peminjaman berlangsung
kartu('4. Peminjaman yang Masih Berlangsung', q("
    SELECT pm.nama_peminjam, p.nama_perangkat, d.jumlah, m.tanggal_pinjam, m.tanggal_rencana_kembali, m.status
    FROM peminjaman m
    JOIN peminjam pm ON pm.id_peminjam = m.id_peminjam
    JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman
    JOIN perangkat p ON p.id_perangkat = d.id_perangkat
    WHERE m.status = 'Dipinjam'
    ORDER BY m.tanggal_rencana_kembali, pm.nama_peminjam"));

// 5. Perangkat paling sering dipinjam
kartu('5. Perangkat yang Paling Sering Dipinjam', q("
    SELECT p.kode_perangkat, p.nama_perangkat,
           COUNT(DISTINCT d.id_peminjaman) AS kali_dipinjam,
           SUM(d.jumlah) AS total_unit_dipinjam
    FROM detail_peminjaman d JOIN perangkat p ON p.id_perangkat = d.id_perangkat
    GROUP BY p.id_perangkat, p.kode_perangkat, p.nama_perangkat
    ORDER BY kali_dipinjam DESC, total_unit_dipinjam DESC
    LIMIT 10"));

// 6. Rekap biaya perawatan per jenis (COUNT, SUM, AVG, MIN, MAX)
kartu('6. Rekap Biaya Perawatan per Jenis', q("
    SELECT jenis, COUNT(*) AS jumlah_perawatan, SUM(biaya) AS total_biaya,
           AVG(biaya) AS rata_rata_biaya, MIN(biaya) AS biaya_terendah, MAX(biaya) AS biaya_tertinggi
    FROM perawatan GROUP BY jenis ORDER BY total_biaya DESC"));
?>

<form method="get" class="row g-2 mb-3 d-print-none">
    <div class="col-md-5">
        <select name="id_perangkat" class="form-select">
            <option value="0">Riwayat perawatan semua perangkat</option>
            <?php foreach ($daftarPerangkat as $p): ?>
                <option value="<?= $p['id_perangkat'] ?>" <?= $idp === (int)$p['id_perangkat'] ? 'selected' : '' ?>><?= e($p['nama_perangkat']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto"><button class="btn btn-outline-primary">Tampilkan</button></div>
</form>
<?php
// 7. Riwayat perawatan, bisa disaring per perangkat
kartu('7. Riwayat Perawatan Perangkat', q("
    SELECT w.tanggal, p.nama_perangkat, w.jenis, w.keterangan, w.biaya, w.teknisi
    FROM perawatan w JOIN perangkat p ON p.id_perangkat = w.id_perangkat
    WHERE (? = 0 OR w.id_perangkat = ?)
    ORDER BY w.tanggal DESC", 'ii', [$idp, $idp]));

require 'layout_bawah.php'; ?>
