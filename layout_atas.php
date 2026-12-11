<?php
// Isi $judul dan $aktif sebelum memanggil file ini
$jmlPerangkatAktif = (int)satu("SELECT COUNT(*) FROM perangkat");
$jmlPinjamAktif    = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'");
$jmlTelatAktif     = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tanggal_rencana_kembali < CURDATE()");

$menuGrup = [
    'Utama' => [
        'index' => ['index.php', 'Dashboard', 'bi-grid-1x2-fill', null, ''],
    ],
    'Master Data' => [
        'perangkat' => ['modul.php?t=perangkat', 'Perangkat', 'bi-pc-display', $jmlPerangkatAktif, ''],
        'kategori'  => ['modul.php?t=kategori', 'Kategori', 'bi-tags-fill', null, ''],
        'lokasi'    => ['modul.php?t=lokasi', 'Lokasi Lab', 'bi-geo-alt-fill', null, ''],
        'peminjam'  => ['modul.php?t=peminjam', 'Peminjam', 'bi-people-fill', null, ''],
    ],
    'Transaksi & Servis' => [
        'peminjaman' => ['peminjaman.php', 'Peminjaman', 'bi-arrow-left-right', $jmlPinjamAktif ?: null, $jmlTelatAktif > 0 ? 'warn' : ''],
        'perawatan'  => ['modul.php?t=perawatan', 'Perawatan', 'bi-tools', null, ''],
    ],
    'Analitik' => [
        'laporan' => ['laporan.php', 'Laporan & Rekap', 'bi-bar-chart-line-fill', null, ''],
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Inventaris Lab Komputer</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>
<div class="app-shell">
    <!-- SIDEBAR -->
    <aside class="app-sidebar d-print-none" id="appSidebar">
        <a class="sidebar-brand" href="index.php">
            <span class="brand-logo"><i class="bi bi-cpu-fill"></i></span>
            <div>
                <div class="brand-title">Inventaris Lab</div>
                <div class="brand-sub">Lab Komputer &amp; Jaringan</div>
            </div>
        </a>
        <nav class="sidebar-nav">
            <?php foreach ($menuGrup as $grup => $items): ?>
                <div class="nav-section-label"><?= e($grup) ?></div>
                <?php foreach ($items as $kunci => [$url, $nama, $ikon, $badgeVal, $badgeTone]): ?>
                    <a class="sidebar-link <?= $aktif === $kunci ? 'active' : '' ?>" href="<?= e($url) ?>">
                        <span class="link-left">
                            <i class="bi <?= e($ikon) ?>"></i>
                            <span><?= e($nama) ?></span>
                        </span>
                        <?php if ($badgeVal !== null): ?>
                            <span class="nav-pill-count <?= e($badgeTone) ?>"><?= (int)$badgeVal ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer">
            <div class="d-flex align-items-center justify-content-between">
                <span><i class="bi bi-database-check text-info me-1"></i> db_inventaris_lab</span>
                <span class="badge bg-success-subtle text-success-emphasis" style="font-size:0.65rem;">Aktif</span>
            </div>
            <?php if ($jmlTelatAktif > 0): ?>
                <a href="peminjaman.php?status=Terlambat" class="d-block mt-2 text-warning text-decoration-none small">
                    <i class="bi bi-exclamation-circle me-1"></i><?= $jmlTelatAktif ?> peminjaman terlambat
                </a>
            <?php endif; ?>
        </div>
    </aside>

    <!-- MAIN WORKSPACE -->
    <div class="app-main">
        <header class="app-topbar d-print-none">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light border d-lg-none" type="button" id="sidebarToggle" aria-label="Buka menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <div class="fw-bold text-dark lh-sm" style="font-size: 1rem;"><?= e($judul) ?></div>
                    <div class="text-muted d-none d-sm-block" style="font-size: 0.75rem;">
                        Sistem Manajemen Aset Laboratorium
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border fw-medium d-none d-md-inline-flex align-items-center gap-1 py-2 px-3">
                    <i class="bi bi-calendar3 text-primary"></i> <?= tgl_indo(date('Y-m-d')) ?>
                </span>
                <a href="peminjaman.php?aksi=tambah" class="btn btn-sm btn-brand px-3 py-2 rounded-3">
                    <i class="bi bi-plus-lg me-1"></i><span class="d-none d-sm-inline">Pinjam Baru</span>
                </a>
            </div>
        </header>

        <main class="app-content">
            <?php if (!empty($_SESSION['flash'])): [$pesan, $tipe] = $_SESSION['flash']; unset($_SESSION['flash']);
                $flashIkon = $tipe === 'danger' ? 'bi-x-octagon-fill' : ($tipe === 'warning' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill');
            ?>
                <div class="alert alert-<?= e($tipe) ?> alert-modern alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert" data-autohide="<?= $tipe === 'success' ? 'true' : 'false' ?>">
                    <i class="bi <?= $flashIkon ?> fs-5"></i>
                    <div class="flex-grow-1 fw-medium"><?= e($pesan) ?></div>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                </div>
            <?php endif; ?>
