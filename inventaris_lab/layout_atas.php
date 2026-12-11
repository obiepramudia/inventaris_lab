<?php
// Isi $judul dan $aktif sebelum memanggil file ini
$menu = [
    'index'      => ['index.php', 'Dashboard'],
    'perangkat'  => ['modul.php?t=perangkat', 'Perangkat'],
    'kategori'   => ['modul.php?t=kategori', 'Kategori'],
    'lokasi'     => ['modul.php?t=lokasi', 'Lokasi'],
    'peminjam'   => ['modul.php?t=peminjam', 'Peminjam'],
    'peminjaman' => ['peminjaman.php', 'Peminjaman'],
    'perawatan'  => ['modul.php?t=perawatan', 'Perawatan'],
    'laporan'    => ['laporan.php', 'Laporan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($judul) ?> | Inventaris Lab</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm mb-4 d-print-none">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">Inventaris Lab Komputer</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu">
            <ul class="navbar-nav ms-auto">
                <?php foreach ($menu as $kunci => [$url, $nama]): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $aktif === $kunci ? 'active fw-semibold' : '' ?>" href="<?= $url ?>"><?= $nama ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</nav>
<div class="container pb-5">
<?php if (!empty($_SESSION['flash'])): [$pesan, $tipe] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
    <div class="alert alert-<?= e($tipe) ?> alert-dismissible fade show">
        <?= e($pesan) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
