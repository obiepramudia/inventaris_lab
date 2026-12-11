<?php
// Laporan dan rekapitulasi. Setiap query memakai JOIN, GROUP BY, dan fungsi agregat.
require 'config.php';
$judul = 'Laporan & Rekapitulasi';
$aktif = 'laporan';
require 'layout_atas.php';

$idp = (int)($_GET['id_perangkat'] ?? 0);
$daftarPerangkat = q("SELECT id_perangkat, kode_perangkat, nama_perangkat FROM perangkat ORDER BY nama_perangkat");

$ringkasan = q("
    SELECT COUNT(*) AS jenis_perangkat,
           COALESCE(SUM(p.jumlah), 0) AS total_unit,
           COALESCE(SUM(CASE WHEN k.nama_kategori IN ('PC Desktop','Laptop') THEN p.jumlah ELSE 0 END), 0) AS total_komputer,
           COALESCE(SUM(CASE WHEN p.kondisi <> 'Baik' THEN p.jumlah ELSE 0 END), 0) AS unit_rusak
    FROM perangkat p JOIN kategori k ON k.id_kategori = p.id_kategori")[0];

$rekapKategori = q("
    SELECT k.nama_kategori AS kategori, COUNT(p.id_perangkat) AS jenis_perangkat, COALESCE(SUM(p.jumlah), 0) AS total_unit
    FROM kategori k LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
    GROUP BY k.id_kategori, k.nama_kategori
    ORDER BY total_unit DESC, k.nama_kategori");

$rekapBiaya = q("
    SELECT jenis, COUNT(*) AS jumlah_perawatan, SUM(biaya) AS total_biaya,
           AVG(biaya) AS rata_rata_biaya, MIN(biaya) AS biaya_terendah, MAX(biaya) AS biaya_tertinggi
    FROM perawatan GROUP BY jenis ORDER BY total_biaya DESC");
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-3">
        <span class="kpi-icon" style="background:#eef2ff;color:#4f46e5;width:46px;height:46px;border-radius:12px;">
            <i class="bi bi-bar-chart-line-fill fs-5"></i>
        </span>
        <div>
            <h4 class="fw-bold mb-0">Laporan &amp; Rekapitulasi Aset</h4>
            <div class="text-muted small">Laporan agregat inventaris, sirkulasi peminjaman, dan biaya perawatan.</div>
        </div>
    </div>
    <div class="d-flex gap-2 d-print-none">
        <button onclick="window.print()" class="btn btn-brand">
            <i class="bi bi-printer me-1"></i> Cetak Laporan
        </button>
    </div>
</div>

<!-- RINGKASAN EKSEKUTIF -->
<div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
    <div class="col">
        <div class="kpi-card tone-indigo">
            <div class="kpi-label">Jenis Perangkat</div>
            <div class="kpi-value mt-1"><?= (int)$ringkasan['jenis_perangkat'] ?></div>
            <div class="kpi-sub">Item katalog terdaftar</div>
        </div>
    </div>
    <div class="col">
        <div class="kpi-card tone-emerald">
            <div class="kpi-label">Total Unit Inventaris</div>
            <div class="kpi-value mt-1"><?= (int)$ringkasan['total_unit'] ?></div>
            <div class="kpi-sub">Seluruh perangkat aktif</div>
        </div>
    </div>
    <div class="col">
        <div class="kpi-card tone-sky">
            <div class="kpi-label">Total Unit Komputer</div>
            <div class="kpi-value mt-1"><?= (int)$ringkasan['total_komputer'] ?></div>
            <div class="kpi-sub">PC Desktop &amp; Laptop</div>
        </div>
    </div>
    <div class="col">
        <div class="kpi-card tone-rose">
            <div class="kpi-label">Unit Kondisi Rusak</div>
            <div class="kpi-value mt-1"><?= (int)$ringkasan['unit_rusak'] ?></div>
            <div class="kpi-sub">Rusak Ringan &amp; Berat</div>
        </div>
    </div>
</div>

<!-- GRAFIK RINGKASAN -->
<div class="row g-4 mb-4 d-print-none">
    <div class="col-lg-6">
        <div class="card card-surface h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="card-title-icon"><i class="bi bi-pie-chart-fill"></i></span>
                <div class="fw-semibold">Biaya Perawatan per Jenis Tindakan</div>
            </div>
            <div class="card-body">
                <div style="height: 240px;">
                    <canvas id="chartBiaya"></canvas>
                </div>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-surface h-100">
            <div class="card-header d-flex align-items-center gap-2">
                <span class="card-title-icon"><i class="bi bi-bar-chart-fill"></i></span>
                <div class="fw-semibold">Sebaran Unit per Kategori</div>
            </div>
            <div class="card-body">
                <div style="height: 240px;">
                    <canvas id="chartLapKat"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// 1. Ringkasan jumlah perangkat
kartu('1. Ringkasan Jumlah Perangkat & Komputer', [$ringkasan], 'bi-laptop', 'Rekapitulasi total jenis, unit, komputer, dan unit bermasalah');

// 2. Perangkat rusak
kartu('2. Daftar Perangkat yang Rusak', q("
    SELECT p.kode_perangkat, p.nama_perangkat, k.nama_kategori AS kategori, l.nama_lokasi AS lokasi, p.kondisi, p.jumlah
    FROM perangkat p
    JOIN kategori k ON k.id_kategori = p.id_kategori
    JOIN lokasi l ON l.id_lokasi = p.id_lokasi
    WHERE p.kondisi <> 'Baik'
    ORDER BY p.kondisi DESC, p.nama_perangkat"), 'bi-exclamation-triangle', 'Perangkat dengan status Rusak Ringan atau Rusak Berat');

// 3. Jumlah perangkat per kategori
kartu('3. Jumlah Perangkat per Kategori', $rekapKategori, 'bi-tags', 'Agregasi jenis dan unit per kategori');

// 4. Peminjaman berlangsung
kartu('4. Peminjaman yang Masih Berlangsung', q("
    SELECT pm.nama_peminjam, p.nama_perangkat, d.jumlah, m.tanggal_pinjam, m.tanggal_rencana_kembali, m.status
    FROM peminjaman m
    JOIN peminjam pm ON pm.id_peminjam = m.id_peminjam
    JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman
    JOIN perangkat p ON p.id_perangkat = d.id_perangkat
    WHERE m.status = 'Dipinjam'
    ORDER BY m.tanggal_rencana_kembali, pm.nama_peminjam"), 'bi-arrow-left-right', 'Daftar perangkat yang sedang dipinjam saat ini');

// 5. Perangkat paling sering dipinjam
kartu('5. Perangkat yang Paling Sering Dipinjam', q("
    SELECT p.kode_perangkat, p.nama_perangkat,
           COUNT(DISTINCT d.id_peminjaman) AS kali_dipinjam,
           SUM(d.jumlah) AS total_unit_dipinjam
    FROM detail_peminjaman d JOIN perangkat p ON p.id_perangkat = d.id_perangkat
    GROUP BY p.id_perangkat, p.kode_perangkat, p.nama_perangkat
    ORDER BY kali_dipinjam DESC, total_unit_dipinjam DESC
    LIMIT 10"), 'bi-trophy', 'Top 10 perangkat berdasarkan jumlah transaksi peminjaman');

// 6. Rekap biaya perawatan per jenis
kartu('6. Rekap Biaya Perawatan per Jenis', $rekapBiaya, 'bi-cash-stack', 'Agregasi COUNT, SUM, AVG, MIN, dan MAX biaya perawatan');
?>

<div class="card card-surface mb-3 d-print-none">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-center">
            <div class="col-md-5">
                <select name="id_perangkat" class="form-select">
                    <option value="0">Semua perangkat (tampilkan seluruh riwayat perawatan)</option>
                    <?php foreach ($daftarPerangkat as $p): ?>
                        <option value="<?= (int)$p['id_perangkat'] ?>" <?= $idp === (int)$p['id_perangkat'] ? 'selected' : '' ?>>
                            [<?= e($p['kode_perangkat']) ?>] <?= e($p['nama_perangkat']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Tampilkan Riwayat</button>
                <?php if ($idp > 0): ?>
                    <a href="laporan.php" class="btn btn-light border">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<?php
// 7. Riwayat perawatan, bisa disaring per perangkat
kartu('7. Riwayat Perawatan Perangkat', q("
    SELECT w.tanggal, p.kode_perangkat, p.nama_perangkat, w.jenis, w.keterangan, w.biaya, w.teknisi
    FROM perawatan w JOIN perangkat p ON p.id_perangkat = w.id_perangkat
    WHERE (? = 0 OR w.id_perangkat = ?)
    ORDER BY w.tanggal DESC, w.id_perawatan DESC", 'ii', [$idp, $idp]), 'bi-clock-history', $idp > 0 ? 'Menampilkan riwayat perangkat terpilih' : 'Seluruh riwayat perawatan perangkat');
?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#64748b';

    const ctxBiaya = document.getElementById('chartBiaya');
    if (ctxBiaya) {
        new Chart(ctxBiaya, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode(array_column($rekapBiaya, 'jenis')) ?>,
                datasets: [{
                    data: <?= json_encode(array_map('floatval', array_column($rekapBiaya, 'total_biaya'))) ?>,
                    backgroundColor: ['#4f46e5', '#f59e0b', '#10b981', '#06b6d4'],
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '62%',
                plugins: {
                    legend: { position: 'bottom' }
                }
            }
        });
    }

    const ctxKat = document.getElementById('chartLapKat');
    if (ctxKat) {
        new Chart(ctxKat, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($rekapKategori, 'kategori')) ?>,
                datasets: [{
                    label: 'Unit',
                    data: <?= json_encode(array_map('intval', array_column($rekapKategori, 'total_unit'))) ?>,
                    backgroundColor: 'rgba(14, 165, 233, 0.85)',
                    borderRadius: 6,
                    maxBarThickness: 28
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }
});
</script>

<?php require 'layout_bawah.php'; ?>
