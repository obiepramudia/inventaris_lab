<?php
require 'config.php';
$judul = 'Dashboard';
$aktif = 'index';
require 'layout_atas.php';

$jenisPerangkat = (int)satu("SELECT COUNT(*) FROM perangkat");
$totalUnit      = (int)satu("SELECT COALESCE(SUM(jumlah), 0) FROM perangkat");
$unitBaik       = (int)satu("SELECT COALESCE(SUM(jumlah), 0) FROM perangkat WHERE kondisi = 'Baik'");
$unitRusak      = (int)satu("SELECT COALESCE(SUM(jumlah), 0) FROM perangkat WHERE kondisi <> 'Baik'");
$sedangDipinjam = (int)satu("SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_peminjaman d JOIN peminjaman m ON m.id_peminjaman = d.id_peminjaman WHERE m.status = 'Dipinjam'");
$pinjamAktif    = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'");
$terlambat      = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tanggal_rencana_kembali < CURDATE()");
$totalBiaya     = (float)satu("SELECT COALESCE(SUM(biaya), 0) FROM perawatan");
$persenBaik     = $totalUnit > 0 ? round(($unitBaik / $totalUnit) * 100) : 100;

$kartuData = [
    ['Jenis Perangkat', $jenisPerangkat, 'Terdaftar di katalog', 'bi-pc-display-horizontal', 'tone-indigo', 'modul.php?t=perangkat'],
    ['Total Unit Aset', $totalUnit, $sedangDipinjam . ' unit sedang dipinjam', 'bi-boxes', 'tone-emerald', 'modul.php?t=perangkat'],
    ['Unit Perlu Perhatian', $unitRusak, 'Kondisi rusak ringan / berat', 'bi-exclamation-triangle', 'tone-rose', 'modul.php?t=perangkat&filter=Rusak+Ringan'],
    ['Peminjaman Aktif', $pinjamAktif, 'Transaksi berstatus Dipinjam', 'bi-arrow-left-right', 'tone-sky', 'peminjaman.php?status=Dipinjam'],
    ['Terlambat Kembali', $terlambat, $terlambat > 0 ? 'Perlu tindak lanjut segera' : 'Semua tepat waktu', 'bi-clock-history', $terlambat > 0 ? 'tone-rose' : 'tone-emerald', 'peminjaman.php?status=Terlambat'],
    ['Biaya Perawatan', rupiah($totalBiaya), 'Akumulasi seluruh servis', 'bi-wrench-adjustable-circle', 'tone-violet', 'modul.php?t=perawatan'],
];

// Data grafik kondisi
$kondisiRows = q("SELECT kondisi, COALESCE(SUM(jumlah), 0) AS total FROM perangkat GROUP BY kondisi");
$kondisiMap = ['Baik' => 0, 'Rusak Ringan' => 0, 'Rusak Berat' => 0];
foreach ($kondisiRows as $kr) {
    $kondisiMap[$kr['kondisi']] = (int)$kr['total'];
}

// Data grafik kategori
$kategoriRows = q("SELECT k.nama_kategori, COALESCE(SUM(p.jumlah), 0) AS total_unit
                   FROM kategori k LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori
                   GROUP BY k.id_kategori, k.nama_kategori
                   ORDER BY total_unit DESC, k.nama_kategori");

// Peminjaman aktif
$pinjamRows = q("
    SELECT m.id_peminjaman, pm.nama_peminjam, pm.jenis, m.tanggal_pinjam, m.tanggal_rencana_kembali, m.keperluan,
           COALESCE(SUM(d.jumlah), 0) AS total_unit
    FROM peminjaman m
    JOIN peminjam pm ON pm.id_peminjam = m.id_peminjam
    LEFT JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman
    WHERE m.status = 'Dipinjam'
    GROUP BY m.id_peminjaman, pm.nama_peminjam, pm.jenis, m.tanggal_pinjam, m.tanggal_rencana_kembali, m.keperluan
    ORDER BY m.tanggal_rencana_kembali ASC");

// Top 5 perangkat sering dipinjam
$topPerangkat = q("
    SELECT p.kode_perangkat, p.nama_perangkat,
           COUNT(DISTINCT d.id_peminjaman) AS kali_dipinjam,
           SUM(d.jumlah) AS total_unit
    FROM detail_peminjaman d
    JOIN perangkat p ON p.id_perangkat = d.id_perangkat
    GROUP BY p.id_perangkat, p.kode_perangkat, p.nama_perangkat
    ORDER BY kali_dipinjam DESC, total_unit DESC, p.nama_perangkat
    LIMIT 5");

// Perawatan terbaru
$perawatanTerbaru = q("
    SELECT w.tanggal, p.nama_perangkat, w.jenis, w.biaya, w.teknisi
    FROM perawatan w
    JOIN perangkat p ON p.id_perangkat = w.id_perangkat
    ORDER BY w.tanggal DESC, w.id_perawatan DESC
    LIMIT 5");
?>

<!-- HERO BANNER -->
<div class="page-hero mb-4">
    <div class="row align-items-center g-3 position-relative">
        <div class="col-lg-7">
            <div class="d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill mb-2" style="background: rgba(255,255,255,0.14); font-size: 0.78rem;">
                <i class="bi bi-shield-check text-info"></i>
                <span>Kesehatan Aset: <strong><?= $persenBaik ?>% unit kondisi baik</strong></span>
            </div>
            <h2 class="fw-bold mb-1" style="letter-spacing: -0.02em;">Ringkasan Inventaris Laboratorium</h2>
            <p class="mb-0 text-white-50 small">Pantau ketersediaan perangkat, peminjaman aktif, dan riwayat perawatan secara real-time.</p>
        </div>
        <div class="col-lg-5 d-flex flex-wrap gap-2 justify-content-lg-end">
            <a href="modul.php?t=perangkat&aksi=tambah" class="btn btn-light btn-sm fw-semibold px-3 py-2 rounded-3">
                <i class="bi bi-pc-display me-1 text-primary"></i> + Perangkat
            </a>
            <a href="peminjaman.php?aksi=tambah" class="btn btn-info btn-sm fw-semibold px-3 py-2 rounded-3 text-dark">
                <i class="bi bi-arrow-left-right me-1"></i> + Peminjaman
            </a>
            <a href="modul.php?t=perawatan&aksi=tambah" class="btn btn-outline-light btn-sm fw-semibold px-3 py-2 rounded-3">
                <i class="bi bi-tools me-1"></i> + Perawatan
            </a>
        </div>
    </div>
</div>

<!-- KPI CARDS -->
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
    <?php foreach ($kartuData as [$label, $nilai, $sub, $ikon, $tone, $link]): ?>
        <div class="col">
            <a href="<?= e($link) ?>" class="kpi-card <?= e($tone) ?>">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <div class="kpi-label"><?= e($label) ?></div>
                    <span class="kpi-icon"><i class="bi <?= e($ikon) ?>"></i></span>
                </div>
                <div>
                    <div class="kpi-value <?= strpos((string)$nilai, 'Rp') === 0 ? 'fs-5' : '' ?>"><?= e($nilai) ?></div>
                    <div class="kpi-sub"><?= e($sub) ?></div>
                </div>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<!-- CHARTS ROW -->
<div class="row g-4 mb-4">
    <div class="col-lg-5">
        <div class="card card-surface h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="card-title-icon"><i class="bi bi-pie-chart-fill"></i></span>
                    <div>
                        <div class="fw-semibold">Kondisi Unit Perangkat</div>
                        <div class="text-muted small">Proporsi dari <?= $totalUnit ?> total unit</div>
                    </div>
                </div>
            </div>
            <div class="card-body d-flex flex-column justify-content-center">
                <div style="height: 220px; position: relative;">
                    <canvas id="chartKondisi"></canvas>
                </div>
                <div class="row text-center mt-3 g-2">
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-success-subtle">
                            <div class="small text-success-emphasis fw-semibold">Baik</div>
                            <div class="fw-bold text-success"><?= $kondisiMap['Baik'] ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-warning-subtle">
                            <div class="small text-warning-emphasis fw-semibold">Rusak Ringan</div>
                            <div class="fw-bold text-warning-emphasis"><?= $kondisiMap['Rusak Ringan'] ?></div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-3 bg-danger-subtle">
                            <div class="small text-danger-emphasis fw-semibold">Rusak Berat</div>
                            <div class="fw-bold text-danger"><?= $kondisiMap['Rusak Berat'] ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-surface h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="card-title-icon"><i class="bi bi-bar-chart-fill"></i></span>
                    <div>
                        <div class="fw-semibold">Distribusi Unit per Kategori</div>
                        <div class="text-muted small">Jumlah unit terdaftar pada setiap kategori</div>
                    </div>
                </div>
                <a href="laporan.php" class="btn btn-sm btn-light border">Lihat Laporan <i class="bi bi-arrow-right ms-1"></i></a>
            </div>
            <div class="card-body">
                <div style="height: 280px; position: relative;">
                    <canvas id="chartKategori"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- TABLES ROW -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card card-surface h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="card-title-icon"><i class="bi bi-clock-history"></i></span>
                    <div>
                        <div class="fw-semibold">Peminjaman Sedang Berlangsung</div>
                        <div class="text-muted small">Diurutkan berdasarkan tenggat pengembalian</div>
                    </div>
                </div>
                <a href="peminjaman.php" class="btn btn-sm btn-light border">Kelola</a>
            </div>
            <div class="card-body p-0">
                <?php if (!$pinjamRows): ?>
                    <div class="py-5 text-center text-muted">
                        <i class="bi bi-check2-circle fs-2 text-success d-block mb-2"></i>
                        Tidak ada peminjaman aktif saat ini.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-modern align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Peminjam</th>
                                    <th>Pinjam</th>
                                    <th>Tenggat</th>
                                    <th>Unit</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pinjamRows as $r):
                                    $isLate = $r['tanggal_rencana_kembali'] < date('Y-m-d');
                                    $initials = mb_strtoupper(mb_substr($r['nama_peminjam'], 0, 2));
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="avatar-initials bg-primary-subtle text-primary"><?= e($initials) ?></span>
                                                <div>
                                                    <div class="fw-semibold text-dark"><?= e($r['nama_peminjam']) ?></div>
                                                    <div class="small text-muted"><?= e($r['keperluan'] ?: $r['jenis']) ?></div>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?= tgl_indo($r['tanggal_pinjam']) ?></td>
                                        <td>
                                            <div><?= tgl_indo($r['tanggal_rencana_kembali']) ?></div>
                                            <?php if ($isLate): ?>
                                                <?= badge('Terlambat') ?>
                                            <?php endif; ?>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= (int)$r['total_unit'] ?> unit</span></td>
                                        <td class="text-end text-nowrap">
                                            <a href="peminjaman.php?aksi=detail&id=<?= (int)$r['id_peminjaman'] ?>" class="btn btn-sm btn-light border btn-action" title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <form method="post" action="peminjaman.php" class="d-inline js-confirm-form"
                                                  data-tone="success" data-title="Konfirmasi Pengembalian"
                                                  data-message="Tandai peminjaman oleh <?= e($r['nama_peminjam']) ?> sudah dikembalikan hari ini?"
                                                  data-btn-text="Ya, Kembalikan">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="aksi" value="kembali">
                                                <input type="hidden" name="id" value="<?= (int)$r['id_peminjaman'] ?>">
                                                <button class="btn btn-sm btn-success btn-action" title="Kembalikan">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-surface h-100">
            <div class="card-header d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <span class="card-title-icon"><i class="bi bi-trophy-fill"></i></span>
                    <div>
                        <div class="fw-semibold">Perangkat Paling Sering Dipinjam</div>
                        <div class="text-muted small">Top 5 berdasarkan frekuensi transaksi</div>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (!$topPerangkat): ?>
                    <div class="py-5 text-center text-muted">Belum ada riwayat peminjaman.</div>
                <?php else:
                    $maxKali = max(1, (int)$topPerangkat[0]['kali_dipinjam']);
                ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($topPerangkat as $idx => $tp):
                            $pct = round(((int)$tp['kali_dipinjam'] / $maxKali) * 100);
                        ?>
                            <div class="list-group-item px-3 py-3 border-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="badge rounded-pill <?= $idx === 0 ? 'bg-primary' : 'bg-light text-secondary border' ?>"><?= $idx + 1 ?></span>
                                        <div>
                                            <div class="fw-semibold small text-dark"><?= e($tp['nama_perangkat']) ?></div>
                                            <span class="code-chip" style="font-size:0.7rem;"><?= e($tp['kode_perangkat']) ?></span>
                                        </div>
                                    </div>
                                    <div class="text-end">
                                        <div class="fw-bold small text-primary"><?= (int)$tp['kali_dipinjam'] ?>x</div>
                                        <div class="text-muted" style="font-size:0.72rem;"><?= (int)$tp['total_unit'] ?> unit</div>
                                    </div>
                                </div>
                                <div class="stock-bar mt-2">
                                    <div class="stock-bar-fill bg-primary" style="width: <?= $pct ?>%;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- RECENT MAINTENANCE -->
<div class="card card-surface">
    <div class="card-header d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="card-title-icon"><i class="bi bi-wrench-adjustable"></i></span>
            <div>
                <div class="fw-semibold">Aktivitas Perawatan Terbaru</div>
                <div class="text-muted small">5 catatan pemeriksaan, pembersihan, atau perbaikan terakhir</div>
            </div>
        </div>
        <a href="modul.php?t=perawatan" class="btn btn-sm btn-light border">Semua Perawatan</a>
    </div>
    <div class="card-body p-0">
        <?php tabel($perawatanTerbaru); ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') return;
    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
    Chart.defaults.color = '#64748b';

    const ctxKondisi = document.getElementById('chartKondisi');
    if (ctxKondisi) {
        new Chart(ctxKondisi, {
            type: 'doughnut',
            data: {
                labels: ['Baik', 'Rusak Ringan', 'Rusak Berat'],
                datasets: [{
                    data: [<?= $kondisiMap['Baik'] ?>, <?= $kondisiMap['Rusak Ringan'] ?>, <?= $kondisiMap['Rusak Berat'] ?>],
                    backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                    borderWidth: 0,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    const ctxKat = document.getElementById('chartKategori');
    if (ctxKat) {
        new Chart(ctxKat, {
            type: 'bar',
            data: {
                labels: <?= json_encode(array_column($kategoriRows, 'nama_kategori')) ?>,
                datasets: [{
                    label: 'Total Unit',
                    data: <?= json_encode(array_map('intval', array_column($kategoriRows, 'total_unit'))) ?>,
                    backgroundColor: 'rgba(79, 70, 229, 0.85)',
                    borderRadius: 8,
                    maxBarThickness: 32
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>

<?php require 'layout_bawah.php'; ?>
