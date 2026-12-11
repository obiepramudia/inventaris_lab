<?php
require 'config.php';
$judul = 'Dashboard'; $aktif = 'index';
require 'layout_atas.php';

$kartuData = [
    ['Jenis Perangkat', satu("SELECT COUNT(*) FROM perangkat"), 'primary'],
    ['Total Unit', satu("SELECT COALESCE(SUM(jumlah),0) FROM perangkat"), 'success'],
    ['Unit Rusak', satu("SELECT COALESCE(SUM(jumlah),0) FROM perangkat WHERE kondisi <> 'Baik'"), 'danger'],
    ['Peminjaman Aktif', satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'"), 'warning'],
    ['Terlambat Kembali', satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tanggal_rencana_kembali < CURDATE()"), 'danger'],
    ['Total Biaya Perawatan', rupiah(satu("SELECT COALESCE(SUM(biaya),0) FROM perawatan")), 'info'],
];
?>
<h3 class="mb-4">Dashboard</h3>
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
    <?php foreach ($kartuData as [$label, $nilai, $warna]): ?>
        <div class="col">
            <div class="card text-bg-<?= $warna ?> h-100 shadow-sm">
                <div class="card-body">
                    <div class="small"><?= e($label) ?></div>
                    <div class="fs-4 fw-bold"><?= e($nilai) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="row">
    <div class="col-lg-7">
        <?php kartu('Peminjaman yang Masih Berlangsung', q("
            SELECT pm.nama_peminjam, m.tanggal_pinjam, m.tanggal_rencana_kembali, m.keperluan
            FROM peminjaman m JOIN peminjam pm ON pm.id_peminjam = m.id_peminjam
            WHERE m.status = 'Dipinjam' ORDER BY m.tanggal_rencana_kembali")); ?>
    </div>
    <div class="col-lg-5">
        <?php kartu('5 Perangkat Paling Sering Dipinjam', q("
            SELECT p.nama_perangkat, COUNT(DISTINCT d.id_peminjaman) AS kali_dipinjam
            FROM detail_peminjaman d JOIN perangkat p ON p.id_perangkat = d.id_perangkat
            GROUP BY p.id_perangkat, p.nama_perangkat
            ORDER BY kali_dipinjam DESC, p.nama_perangkat LIMIT 5")); ?>
    </div>
</div>
<?php require 'layout_bawah.php'; ?>
