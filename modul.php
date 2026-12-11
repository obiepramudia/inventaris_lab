<?php
// Halaman CRUD terpadu untuk: perangkat, kategori, lokasi, peminjam, perawatan.
require 'config.php';

$modul = [
    'perangkat' => [
        'judul' => 'Perangkat',
        'sub'   => 'Kelola aset perangkat keras, stok tersedia, lokasi penempatan, dan kondisi.',
        'ikon'  => 'bi-pc-display',
        'pk'    => 'id_perangkat',
        'order' => 'p.id_perangkat DESC',
        'sql'   => "SELECT p.id_perangkat, p.kode_perangkat, p.nama_perangkat, p.merk, p.id_kategori, p.id_lokasi,
                           p.kondisi, p.jumlah, p.tanggal_pengadaan, k.nama_kategori, l.nama_lokasi,
                           COALESCE(SUM(CASE WHEN m.status = 'Dipinjam' THEN d.jumlah ELSE 0 END), 0) AS sedang_dipinjam
                    FROM perangkat p
                    JOIN kategori k ON k.id_kategori = p.id_kategori
                    JOIN lokasi l ON l.id_lokasi = p.id_lokasi
                    LEFT JOIN detail_peminjaman d ON d.id_perangkat = p.id_perangkat
                    LEFT JOIN peminjaman m ON m.id_peminjaman = d.id_peminjaman",
        'group' => 'p.id_perangkat, p.kode_perangkat, p.nama_perangkat, p.merk, p.id_kategori, p.id_lokasi, p.kondisi, p.jumlah, p.tanggal_pengadaan, k.nama_kategori, l.nama_lokasi',
        'cari'  => ['p.kode_perangkat', 'p.nama_perangkat', 'p.merk', 'k.nama_kategori', 'l.nama_lokasi'],
        'cariPlaceholder' => 'Cari kode, nama perangkat, merk, lokasi...',
        'filter' => ['field' => 'p.kondisi', 'label' => 'Semua kondisi', 'opsi' => ['Baik', 'Rusak Ringan', 'Rusak Berat']],
        'form' => [
            'kode_perangkat'    => ['Kode Perangkat', 'text', 1, null, 'Contoh: PC-004'],
            'nama_perangkat'    => ['Nama Perangkat', 'text', 1, null, 'Contoh: PC Asus ExpertCenter'],
            'merk'              => ['Merk / Brand', 'text', 0, null, 'Contoh: Asus, Dell, Logitech'],
            'id_kategori'       => ['Kategori', 'fk', 1, ['kategori', 'id_kategori', 'nama_kategori']],
            'id_lokasi'         => ['Lokasi Penempatan', 'fk', 1, ['lokasi', 'id_lokasi', 'nama_lokasi']],
            'kondisi'           => ['Kondisi Fisik', 'select', 1, ['Baik', 'Rusak Ringan', 'Rusak Berat']],
            'jumlah'            => ['Jumlah Total Unit', 'number', 1, ['min' => 1, 'step' => 1]],
            'tanggal_pengadaan' => ['Tanggal Pengadaan', 'date', 0],
        ],
    ],
    'kategori' => [
        'judul' => 'Kategori',
        'sub'   => 'Klasifikasi jenis perangkat keras laboratorium.',
        'ikon'  => 'bi-tags-fill',
        'pk'    => 'id_kategori',
        'order' => 'k.nama_kategori ASC',
        'sql'   => "SELECT k.id_kategori, k.nama_kategori, k.deskripsi,
                           COUNT(p.id_perangkat) AS jumlah_jenis,
                           COALESCE(SUM(p.jumlah), 0) AS total_unit
                    FROM kategori k
                    LEFT JOIN perangkat p ON p.id_kategori = k.id_kategori",
        'group' => 'k.id_kategori, k.nama_kategori, k.deskripsi',
        'cari'  => ['k.nama_kategori', 'k.deskripsi'],
        'cariPlaceholder' => 'Cari nama kategori atau deskripsi...',
        'form' => [
            'nama_kategori' => ['Nama Kategori', 'text', 1, null, 'Contoh: Scanner, Webcam'],
            'deskripsi'     => ['Deskripsi Singkat', 'text', 0, null, 'Keterangan fungsi kategori'],
        ],
    ],
    'lokasi' => [
        'judul' => 'Lokasi Lab',
        'sub'   => 'Daftar ruangan laboratorium, gudang, dan ruang penyimpanan aset.',
        'ikon'  => 'bi-geo-alt-fill',
        'pk'    => 'id_lokasi',
        'order' => 'l.nama_lokasi ASC',
        'sql'   => "SELECT l.id_lokasi, l.nama_lokasi, l.keterangan,
                           COUNT(p.id_perangkat) AS jumlah_jenis,
                           COALESCE(SUM(p.jumlah), 0) AS total_unit
                    FROM lokasi l
                    LEFT JOIN perangkat p ON p.id_lokasi = l.id_lokasi",
        'group' => 'l.id_lokasi, l.nama_lokasi, l.keterangan',
        'cari'  => ['l.nama_lokasi', 'l.keterangan'],
        'cariPlaceholder' => 'Cari nama ruangan atau keterangan...',
        'form' => [
            'nama_lokasi' => ['Nama Lokasi / Ruangan', 'text', 1, null, 'Contoh: Lab AI & Data'],
            'keterangan'  => ['Keterangan Gedung / Lantai', 'text', 0, null, 'Contoh: Lantai 3 Gedung B'],
        ],
    ],
    'peminjam' => [
        'judul' => 'Peminjam',
        'sub'   => 'Data mahasiswa, dosen, dan staf yang terdaftar sebagai peminjam.',
        'ikon'  => 'bi-people-fill',
        'pk'    => 'id_peminjam',
        'order' => 'pm.nama_peminjam ASC',
        'sql'   => "SELECT pm.id_peminjam, pm.nomor_induk, pm.nama_peminjam, pm.jenis, pm.no_telepon, pm.email,
                           COUNT(m.id_peminjaman) AS total_transaksi,
                           SUM(CASE WHEN m.status = 'Dipinjam' THEN 1 ELSE 0 END) AS sedang_pinjam
                    FROM peminjam pm
                    LEFT JOIN peminjaman m ON m.id_peminjam = pm.id_peminjam",
        'group' => 'pm.id_peminjam, pm.nomor_induk, pm.nama_peminjam, pm.jenis, pm.no_telepon, pm.email',
        'cari'  => ['pm.nomor_induk', 'pm.nama_peminjam', 'pm.no_telepon', 'pm.email'],
        'cariPlaceholder' => 'Cari NIM/NIP, nama, telepon, atau email...',
        'filter' => ['field' => 'pm.jenis', 'label' => 'Semua jenis peminjam', 'opsi' => ['Mahasiswa', 'Dosen', 'Staf']],
        'form' => [
            'nomor_induk'   => ['Nomor Induk (NIM / NIP)', 'text', 1, null, 'Contoh: 2301008'],
            'nama_peminjam' => ['Nama Lengkap', 'text', 1, null, 'Nama peminjam'],
            'jenis'         => ['Status / Jenis', 'select', 1, ['Mahasiswa', 'Dosen', 'Staf']],
            'no_telepon'    => ['No. Telepon / WhatsApp', 'text', 0, null, '08xxxxxxxxxx'],
            'email'         => ['Alamat Email', 'email', 0, null, 'nama@kampus.ac.id'],
        ],
    ],
    'perawatan' => [
        'judul' => 'Perawatan',
        'sub'   => 'Catatan pemeriksaan berkala, pembersihan, dan perbaikan perangkat.',
        'ikon'  => 'bi-tools',
        'pk'    => 'id_perawatan',
        'order' => 'w.tanggal DESC, w.id_perawatan DESC',
        'sql'   => "SELECT w.id_perawatan, w.id_perangkat, w.tanggal, w.jenis, w.keterangan, w.biaya, w.teknisi,
                           p.kode_perangkat, p.nama_perangkat
                    FROM perawatan w
                    JOIN perangkat p ON p.id_perangkat = w.id_perangkat",
        'group' => '',
        'cari'  => ['p.kode_perangkat', 'p.nama_perangkat', 'w.keterangan', 'w.teknisi'],
        'cariPlaceholder' => 'Cari perangkat, teknisi, atau keterangan...',
        'filter' => ['field' => 'w.jenis', 'label' => 'Semua jenis perawatan', 'opsi' => ['Pemeriksaan', 'Perbaikan', 'Penggantian Komponen', 'Pembersihan']],
        'form' => [
            'id_perangkat' => ['Perangkat yang Dirawat', 'fk', 1, ['perangkat', 'id_perangkat', 'nama_perangkat']],
            'tanggal'      => ['Tanggal Perawatan', 'date', 1],
            'jenis'        => ['Jenis Tindakan', 'select', 1, ['Pemeriksaan', 'Perbaikan', 'Penggantian Komponen', 'Pembersihan']],
            'biaya'        => ['Biaya Perawatan (Rp)', 'number', 1, ['min' => 0, 'step' => 'any']],
            'teknisi'      => ['Nama Teknisi', 'text', 0, null, 'Contoh: Pak Joko'],
            'keterangan'   => ['Keterangan / Catatan Servis', 'textarea', 0, null, 'Jelaskan temuan atau komponen yang diganti'],
        ],
    ],
];

$t = $_GET['t'] ?? 'perangkat';
if (!isset($modul[$t])) $t = 'perangkat';
$m = $modul[$t];
$pk = $m['pk'];
$aksi = $_GET['aksi'] ?? '';

// ---------- PROSES SIMPAN, UBAH, HAPUS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    try {
        verify_csrf();
        if (($_POST['aksi'] ?? '') === 'hapus') {
            q("DELETE FROM $t WHERE $pk = ?", 'i', [(int)$id]);
            flash('Data ' . strtolower($m['judul']) . ' berhasil dihapus.');
        } else {
            $kolom = array_keys($m['form']);
            $nilai = [];
            foreach ($kolom as $k) {
                $v = trim($_POST[$k] ?? '');
                $wajib = $m['form'][$k][2];
                if ($wajib && $v === '') {
                    throw new Exception('Field "' . $m['form'][$k][0] . '" wajib diisi.');
                }
                $nilai[] = ($v === '') ? null : $v;
            }
            if ($id === '') {
                $tanya = implode(',', array_fill(0, count($kolom), '?'));
                q("INSERT INTO $t (" . implode(',', $kolom) . ") VALUES ($tanya)", str_repeat('s', count($kolom)), $nilai);
                flash('Data ' . strtolower($m['judul']) . ' baru berhasil ditambahkan.');
            } else {
                $set = implode(',', array_map(fn($k) => "$k = ?", $kolom));
                $nilai[] = (int)$id;
                q("UPDATE $t SET $set WHERE $pk = ?", str_repeat('s', count($kolom)) . 'i', $nilai);
                flash('Perubahan data ' . strtolower($m['judul']) . ' berhasil disimpan.');
            }
        }
    } catch (Throwable $ex) {
        flash($ex instanceof mysqli_sql_exception ? pesan_error($ex) : $ex->getMessage(), 'danger');
    }
    header("Location: modul.php?t=$t");
    exit;
}

// ---------- AMBIL DATA UNTUK FORM UBAH ----------
$data = [];
if ($aksi === 'ubah') {
    $r = q("SELECT * FROM $t WHERE $pk = ?", 'i', [(int)($_GET['id'] ?? 0)]);
    if (!$r) {
        flash('Data tidak ditemukan.', 'danger');
        header("Location: modul.php?t=$t");
        exit;
    }
    $data = $r[0];
}

$judul = ($aksi === 'tambah' ? 'Tambah ' : ($aksi === 'ubah' ? 'Ubah ' : 'Data ')) . $m['judul'];
$aktif = $t;
require 'layout_atas.php';

if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <a href="modul.php?t=<?= $t ?>" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Data <?= e($m['judul']) ?>
            </a>
            <h4 class="fw-bold mb-0 mt-1"><?= $aksi === 'tambah' ? 'Tambah' : 'Ubah' ?> Data <?= e($m['judul']) ?></h4>
        </div>
    </div>

    <div class="card card-surface">
        <div class="card-header d-flex align-items-center gap-2">
            <span class="card-title-icon"><i class="bi <?= e($m['ikon']) ?>"></i></span>
            <div>
                <div class="fw-semibold">Formulir <?= e($m['judul']) ?></div>
                <div class="text-muted small">Kolom bertanda <span class="text-danger">*</span> wajib diisi.</div>
            </div>
        </div>
        <div class="card-body p-4">
            <form method="post" action="modul.php?t=<?= $t ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= e($data[$pk] ?? '') ?>">
                <div class="row g-3">
                    <?php foreach ($m['form'] as $nama => $f):
                        $label = $f[0];
                        $tipe  = $f[1];
                        $wajib = $f[2];
                        $extra = $f[3] ?? null;
                        $placeholder = $f[4] ?? '';

                        if ($aksi === 'ubah') {
                            $v = $data[$nama] ?? '';
                        } else {
                            if ($nama === 'biaya') $v = '0';
                            elseif ($nama === 'jumlah') $v = '1';
                            elseif ($nama === 'tanggal' || $nama === 'tanggal_pengadaan') $v = date('Y-m-d');
                            else $v = '';
                        }
                        $colClass = ($tipe === 'textarea') ? 'col-12' : 'col-md-6';
                    ?>
                        <div class="<?= $colClass ?>">
                            <label class="form-label"><?= e($label) ?><?= $wajib ? ' <span class="text-danger">*</span>' : '' ?></label>
                            <?php if ($tipe === 'select'): ?>
                                <select name="<?= e($nama) ?>" class="form-select" <?= $wajib ? 'required' : '' ?>>
                                    <option value="">-- Pilih <?= e($label) ?> --</option>
                                    <?php foreach ($extra as $o): ?>
                                        <option value="<?= e($o) ?>" <?= (string)$v === (string)$o ? 'selected' : '' ?>><?= e($o) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ($tipe === 'fk'):
                                [$tb, $kid, $klabel] = $extra;
                                $opsi = q("SELECT $kid AS id, $klabel AS label FROM $tb ORDER BY $klabel"); ?>
                                <select name="<?= e($nama) ?>" class="form-select" <?= $wajib ? 'required' : '' ?>>
                                    <option value="">-- Pilih <?= e($label) ?> --</option>
                                    <?php foreach ($opsi as $o): ?>
                                        <option value="<?= (int)$o['id'] ?>" <?= (string)$v === (string)$o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            <?php elseif ($tipe === 'textarea'): ?>
                                <textarea name="<?= e($nama) ?>" class="form-control" rows="3" placeholder="<?= e($placeholder) ?>"><?= e($v) ?></textarea>
                            <?php else:
                                $minAttr = ($tipe === 'number' && isset($extra['min'])) ? 'min="' . $extra['min'] . '"' : '';
                                $stepAttr = ($tipe === 'number' && isset($extra['step'])) ? 'step="' . $extra['step'] . '"' : '';
                            ?>
                                <input type="<?= e($tipe) ?>" name="<?= e($nama) ?>" value="<?= e($v) ?>" class="form-control"
                                       placeholder="<?= e($placeholder) ?>" <?= $minAttr ?> <?= $stepAttr ?> <?= $wajib ? 'required' : '' ?>>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
                    <button type="submit" class="btn btn-brand px-4">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Data
                    </button>
                    <a href="modul.php?t=<?= $t ?>" class="btn btn-light border px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php else:
    // ---------- DAFTAR DATA, PENCARIAN, FILTER ----------
    $cari   = trim($_GET['cari'] ?? '');
    $filter = $_GET['filter'] ?? '';
    $fKat   = (int)($_GET['kat'] ?? 0);
    $fLok   = (int)($_GET['lok'] ?? 0);
    $fPer   = (int)($_GET['idp'] ?? 0);

    $where = [];
    $types = '';
    $par   = [];

    if ($cari !== '') {
        $where[] = '(' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $m['cari'])) . ')';
        foreach ($m['cari'] as $c) {
            $types .= 's';
            $par[] = "%$cari%";
        }
    }
    if ($filter !== '' && isset($m['filter'])) {
        $where[] = $m['filter']['field'] . ' = ?';
        $types .= 's';
        $par[] = $filter;
    }
    if ($t === 'perangkat' && $fKat > 0) {
        $where[] = 'p.id_kategori = ?';
        $types .= 'i';
        $par[] = $fKat;
    }
    if ($t === 'perangkat' && $fLok > 0) {
        $where[] = 'p.id_lokasi = ?';
        $types .= 'i';
        $par[] = $fLok;
    }
    if ($t === 'perawatan' && $fPer > 0) {
        $where[] = 'w.id_perangkat = ?';
        $types .= 'i';
        $par[] = $fPer;
    }

    $sql = $m['sql']
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . ($m['group'] ? ' GROUP BY ' . $m['group'] : '')
         . ' ORDER BY ' . $m['order'];
    $rows = q($sql, $types, $par);
?>
    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="kpi-icon tone-indigo" style="background:#eef2ff;color:#4f46e5;width:46px;height:46px;border-radius:12px;">
                <i class="bi <?= e($m['ikon']) ?> fs-5"></i>
            </span>
            <div>
                <h4 class="fw-bold mb-0">Data <?= e($m['judul']) ?></h4>
                <div class="text-muted small"><?= e($m['sub']) ?></div>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" onclick="exportTableCSV('tblModul', 'data_<?= e($t) ?>.csv')" class="btn btn-light border">
                <i class="bi bi-download me-1"></i> Export CSV
            </button>
            <a href="modul.php?t=<?= $t ?>&aksi=tambah" class="btn btn-brand">
                <i class="bi bi-plus-lg me-1"></i> Tambah <?= e($m['judul']) ?>
            </a>
        </div>
    </div>

    <?php if ($t === 'perawatan'):
        $totalBiayaFilter = array_sum(array_map(fn($r) => (float)$r['biaya'], $rows));
    ?>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="kpi-card tone-indigo">
                    <div class="kpi-label">Total Catatan Perawatan</div>
                    <div class="kpi-value mt-1"><?= count($rows) ?> <span class="fs-6 fw-normal text-muted">tindakan</span></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="kpi-card tone-violet">
                    <div class="kpi-label">Total Biaya (Sesuai Filter)</div>
                    <div class="kpi-value fs-4 mt-1"><?= rupiah($totalBiayaFilter) ?></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="kpi-card tone-amber">
                    <div class="kpi-label">Perbaikan &amp; Ganti Komponen</div>
                    <div class="kpi-value mt-1"><?= count(array_filter($rows, fn($r) => in_array($r['jenis'], ['Perbaikan', 'Penggantian Komponen']))) ?></div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- FILTER BAR -->
    <div class="card card-surface mb-4">
        <div class="card-body py-3">
            <form class="row g-2 align-items-center" method="get">
                <input type="hidden" name="t" value="<?= e($t) ?>">
                <div class="col-12 col-lg-4">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" name="cari" value="<?= e($cari) ?>" class="form-control border-start-0" placeholder="<?= e($m['cariPlaceholder']) ?>">
                    </div>
                </div>
                <?php if (isset($m['filter'])): ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <select name="filter" class="form-select">
                            <option value=""><?= e($m['filter']['label']) ?></option>
                            <?php foreach ($m['filter']['opsi'] as $o): ?>
                                <option value="<?= e($o) ?>" <?= $filter === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <?php if ($t === 'perangkat'):
                    $allKat = q("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori");
                    $allLok = q("SELECT id_lokasi, nama_lokasi FROM lokasi ORDER BY nama_lokasi");
                ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <select name="kat" class="form-select">
                            <option value="0">Semua kategori</option>
                            <?php foreach ($allKat as $k): ?>
                                <option value="<?= (int)$k['id_kategori'] ?>" <?= $fKat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-4 col-lg-2">
                        <select name="lok" class="form-select">
                            <option value="0">Semua lokasi</option>
                            <?php foreach ($allLok as $l): ?>
                                <option value="<?= (int)$l['id_lokasi'] ?>" <?= $fLok === (int)$l['id_lokasi'] ? 'selected' : '' ?>><?= e($l['nama_lokasi']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php elseif ($t === 'perawatan'):
                    $allPer = q("SELECT id_perangkat, nama_perangkat FROM perangkat ORDER BY nama_perangkat");
                ?>
                    <div class="col-6 col-md-4 col-lg-3">
                        <select name="idp" class="form-select">
                            <option value="0">Semua perangkat</option>
                            <?php foreach ($allPer as $p): ?>
                                <option value="<?= (int)$p['id_perangkat'] ?>" <?= $fPer === (int)$p['id_perangkat'] ? 'selected' : '' ?>><?= e($p['nama_perangkat']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-primary px-3"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                    <a href="modul.php?t=<?= $t ?>" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <!-- DATA TABLE -->
    <div class="card card-surface">
        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0" id="tblModul">
                <thead>
                    <tr>
                        <th style="width:52px;">No</th>
                        <?php if ($t === 'perangkat'): ?>
                            <th>Kode</th>
                            <th>Perangkat &amp; Merk</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Ketersediaan</th>
                            <th>Kondisi</th>
                            <th>Pengadaan</th>
                        <?php elseif ($t === 'kategori'): ?>
                            <th>Nama Kategori</th>
                            <th>Deskripsi</th>
                            <th>Jenis Perangkat</th>
                            <th>Total Unit</th>
                        <?php elseif ($t === 'lokasi'): ?>
                            <th>Nama Lokasi</th>
                            <th>Keterangan</th>
                            <th>Jenis Perangkat</th>
                            <th>Total Unit</th>
                        <?php elseif ($t === 'peminjam'): ?>
                            <th>Nomor Induk</th>
                            <th>Nama Peminjam</th>
                            <th>Jenis</th>
                            <th>Kontak</th>
                            <th>Riwayat Pinjam</th>
                        <?php elseif ($t === 'perawatan'): ?>
                            <th>Tanggal</th>
                            <th>Perangkat</th>
                            <th>Jenis Tindakan</th>
                            <th>Keterangan</th>
                            <th>Biaya</th>
                            <th>Teknisi</th>
                        <?php endif; ?>
                        <th class="text-end no-export">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="10" class="text-center py-5 text-muted">
                                <i class="bi bi-search fs-2 d-block mb-2 opacity-50"></i>
                                Data tidak ditemukan. Coba ubah kata kunci atau filter pencarian.
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $i => $r):
                        $delLabel = $r['nama_perangkat'] ?? $r['nama_kategori'] ?? $r['nama_lokasi'] ?? $r['nama_peminjam'] ?? ('Catatan #' . $r[$pk]);
                    ?>
                        <tr>
                            <td class="text-muted fw-medium"><?= $i + 1 ?></td>

                            <?php if ($t === 'perangkat'):
                                $total = (int)$r['jumlah'];
                                $dipinjam = (int)$r['sedang_dipinjam'];
                                $tersedia = max(0, $total - $dipinjam);
                                $pctAvail = $total > 0 ? round(($tersedia / $total) * 100) : 0;
                                $barColor = $r['kondisi'] === 'Rusak Berat' ? 'bg-danger' : ($pctAvail <= 30 ? 'bg-warning' : 'bg-success');
                            ?>
                                <td><span class="code-chip"><?= e($r['kode_perangkat']) ?></span></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($r['nama_perangkat']) ?></div>
                                    <div class="small text-muted"><?= e($r['merk'] ?: 'Tanpa merk') ?></div>
                                </td>
                                <td><span class="badge bg-light text-dark border fw-medium"><?= e($r['nama_kategori']) ?></span></td>
                                <td><span class="text-nowrap"><i class="bi bi-geo-alt text-primary me-1"></i><?= e($r['nama_lokasi']) ?></span></td>
                                <td>
                                    <div class="d-flex justify-content-between small mb-1" style="min-width:110px;">
                                        <span class="fw-semibold"><?= $tersedia ?>/<?= $total ?></span>
                                        <span class="text-muted"><?= $dipinjam > 0 ? "$dipinjam dipinjam" : 'Utuh' ?></span>
                                    </div>
                                    <div class="stock-bar">
                                        <div class="stock-bar-fill <?= $barColor ?>" style="width: <?= $pctAvail ?>%;"></div>
                                    </div>
                                </td>
                                <td><?= badge($r['kondisi']) ?></td>
                                <td><?= sel('tanggal', $r['tanggal_pengadaan']) ?></td>

                            <?php elseif ($t === 'kategori'): ?>
                                <td><div class="fw-semibold text-dark"><?= e($r['nama_kategori']) ?></div></td>
                                <td class="text-muted"><?= e($r['deskripsi'] ?: '-') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= (int)$r['jumlah_jenis'] ?> jenis</span></td>
                                <td><span class="fw-semibold"><?= (int)$r['total_unit'] ?> unit</span></td>

                            <?php elseif ($t === 'lokasi'): ?>
                                <td>
                                    <div class="fw-semibold text-dark">
                                        <i class="bi bi-building text-primary me-1"></i><?= e($r['nama_lokasi']) ?>
                                    </div>
                                </td>
                                <td class="text-muted"><?= e($r['keterangan'] ?: '-') ?></td>
                                <td><span class="badge bg-light text-dark border"><?= (int)$r['jumlah_jenis'] ?> jenis</span></td>
                                <td><span class="fw-semibold"><?= (int)$r['total_unit'] ?> unit</span></td>

                            <?php elseif ($t === 'peminjam'):
                                $initials = mb_strtoupper(mb_substr($r['nama_peminjam'], 0, 2));
                                $avCls = $r['jenis'] === 'Dosen' ? 'bg-info-subtle text-info-emphasis' : ($r['jenis'] === 'Staf' ? 'bg-secondary-subtle text-secondary-emphasis' : 'bg-primary-subtle text-primary');
                            ?>
                                <td><span class="code-chip"><?= e($r['nomor_induk']) ?></span></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-initials <?= $avCls ?>"><?= e($initials) ?></span>
                                        <span class="fw-semibold text-dark"><?= e($r['nama_peminjam']) ?></span>
                                    </div>
                                </td>
                                <td><?= badge($r['jenis']) ?></td>
                                <td>
                                    <div class="small"><i class="bi bi-telephone text-muted me-1"></i><?= e($r['no_telepon'] ?: '-') ?></div>
                                    <?php if (!empty($r['email'])): ?>
                                        <div class="small text-muted"><i class="bi bi-envelope me-1"></i><?= e($r['email']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border"><?= (int)$r['total_transaksi'] ?>x</span>
                                    <?php if ((int)$r['sedang_pinjam'] > 0): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle"><?= (int)$r['sedang_pinjam'] ?> aktif</span>
                                    <?php endif; ?>
                                </td>

                            <?php elseif ($t === 'perawatan'): ?>
                                <td><?= tgl_indo($r['tanggal']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($r['nama_perangkat']) ?></div>
                                    <span class="code-chip" style="font-size:0.7rem;"><?= e($r['kode_perangkat']) ?></span>
                                </td>
                                <td><?= badge($r['jenis']) ?></td>
                                <td style="max-width:260px;"><?= e($r['keterangan'] ?: '-') ?></td>
                                <td><?= sel('biaya', $r['biaya']) ?></td>
                                <td>
                                    <?php if (!empty($r['teknisi'])): ?>
                                        <span class="text-nowrap"><i class="bi bi-person-gear text-muted me-1"></i><?= e($r['teknisi']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>

                            <td class="text-end text-nowrap no-export">
                                <?php if ($t === 'perangkat'): ?>
                                    <a href="modul.php?t=perawatan&idp=<?= (int)$r[$pk] ?>" class="btn btn-sm btn-light border btn-action" title="Riwayat Perawatan">
                                        <i class="bi bi-tools text-secondary"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="modul.php?t=<?= $t ?>&aksi=ubah&id=<?= (int)$r[$pk] ?>" class="btn btn-sm btn-light border btn-action" title="Edit">
                                    <i class="bi bi-pencil-square text-primary"></i>
                                </a>
                                <form method="post" action="modul.php?t=<?= $t ?>" class="d-inline js-confirm-form"
                                      data-tone="danger" data-title="Hapus <?= e($m['judul']) ?>"
                                      data-message="Yakin ingin menghapus <?= e($delLabel) ?>? Tindakan ini tidak dapat dibatalkan."
                                      data-btn-text="Ya, Hapus">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int)$r[$pk] ?>">
                                    <button type="submit" class="btn btn-sm btn-light border btn-action" title="Hapus">
                                        <i class="bi bi-trash3 text-danger"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center small text-muted">
            <span>Menampilkan <strong><?= count($rows) ?></strong> data <?= e(strtolower($m['judul'])) ?></span>
            <?php if ($cari !== '' || $filter !== '' || $fKat > 0 || $fLok > 0 || $fPer > 0): ?>
                <span>Filter aktif &bull; <a href="modul.php?t=<?= $t ?>" class="text-decoration-none">Tampilkan semua</a></span>
            <?php endif; ?>
        </div>
    </div>
<?php endif;
require 'layout_bawah.php'; ?>
