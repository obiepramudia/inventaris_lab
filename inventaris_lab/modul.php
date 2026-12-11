<?php
// Halaman CRUD umum untuk: perangkat, kategori, lokasi, peminjam, perawatan.
// Setiap tabel diatur lewat array $modul di bawah ini.
require 'config.php';

// Format field form: 'nama_kolom' => [label, tipe, wajib(1/0), data tambahan]
// tipe: text, number, date, email, textarea, select (daftar nilai), fk (tabel, kolom id, kolom label)
$modul = [
    'perangkat' => [
        'judul' => 'Perangkat', 'pk' => 'id_perangkat', 'order' => 'p.id_perangkat',
        'sql' => "SELECT p.*, k.nama_kategori, l.nama_lokasi FROM perangkat p
                  JOIN kategori k ON k.id_kategori = p.id_kategori
                  JOIN lokasi l ON l.id_lokasi = p.id_lokasi",
        'cari' => ['p.kode_perangkat', 'p.nama_perangkat', 'p.merk'],
        'filter' => ['field' => 'p.kondisi', 'label' => 'Semua kondisi', 'opsi' => ['Baik', 'Rusak Ringan', 'Rusak Berat']],
        'kolom' => ['kode_perangkat' => 'Kode', 'nama_perangkat' => 'Nama', 'merk' => 'Merk', 'nama_kategori' => 'Kategori',
                    'nama_lokasi' => 'Lokasi', 'kondisi' => 'Kondisi', 'jumlah' => 'Jumlah', 'tanggal_pengadaan' => 'Pengadaan'],
        'form' => [
            'kode_perangkat' => ['Kode Perangkat', 'text', 1],
            'nama_perangkat' => ['Nama Perangkat', 'text', 1],
            'merk' => ['Merk', 'text', 0],
            'id_kategori' => ['Kategori', 'fk', 1, ['kategori', 'id_kategori', 'nama_kategori']],
            'id_lokasi' => ['Lokasi', 'fk', 1, ['lokasi', 'id_lokasi', 'nama_lokasi']],
            'kondisi' => ['Kondisi', 'select', 1, ['Baik', 'Rusak Ringan', 'Rusak Berat']],
            'jumlah' => ['Jumlah', 'number', 1],
            'tanggal_pengadaan' => ['Tanggal Pengadaan', 'date', 0],
        ],
    ],
    'kategori' => [
        'judul' => 'Kategori', 'pk' => 'id_kategori', 'order' => 'id_kategori',
        'sql' => "SELECT * FROM kategori",
        'cari' => ['nama_kategori', 'deskripsi'],
        'kolom' => ['nama_kategori' => 'Nama Kategori', 'deskripsi' => 'Deskripsi'],
        'form' => [
            'nama_kategori' => ['Nama Kategori', 'text', 1],
            'deskripsi' => ['Deskripsi', 'text', 0],
        ],
    ],
    'lokasi' => [
        'judul' => 'Lokasi', 'pk' => 'id_lokasi', 'order' => 'id_lokasi',
        'sql' => "SELECT * FROM lokasi",
        'cari' => ['nama_lokasi', 'keterangan'],
        'kolom' => ['nama_lokasi' => 'Nama Lokasi', 'keterangan' => 'Keterangan'],
        'form' => [
            'nama_lokasi' => ['Nama Lokasi', 'text', 1],
            'keterangan' => ['Keterangan', 'text', 0],
        ],
    ],
    'peminjam' => [
        'judul' => 'Peminjam', 'pk' => 'id_peminjam', 'order' => 'id_peminjam',
        'sql' => "SELECT * FROM peminjam",
        'cari' => ['nomor_induk', 'nama_peminjam'],
        'filter' => ['field' => 'jenis', 'label' => 'Semua jenis', 'opsi' => ['Mahasiswa', 'Dosen', 'Staf']],
        'kolom' => ['nomor_induk' => 'Nomor Induk', 'nama_peminjam' => 'Nama', 'jenis' => 'Jenis', 'no_telepon' => 'Telepon', 'email' => 'Email'],
        'form' => [
            'nomor_induk' => ['Nomor Induk', 'text', 1],
            'nama_peminjam' => ['Nama Peminjam', 'text', 1],
            'jenis' => ['Jenis', 'select', 1, ['Mahasiswa', 'Dosen', 'Staf']],
            'no_telepon' => ['No. Telepon', 'text', 0],
            'email' => ['Email', 'email', 0],
        ],
    ],
    'perawatan' => [
        'judul' => 'Perawatan', 'pk' => 'id_perawatan', 'order' => 'w.tanggal DESC, w.id_perawatan DESC',
        'sql' => "SELECT w.*, p.nama_perangkat FROM perawatan w JOIN perangkat p ON p.id_perangkat = w.id_perangkat",
        'cari' => ['p.nama_perangkat', 'w.keterangan', 'w.teknisi'],
        'filter' => ['field' => 'w.jenis', 'label' => 'Semua jenis', 'opsi' => ['Pemeriksaan', 'Perbaikan', 'Penggantian Komponen', 'Pembersihan']],
        'kolom' => ['tanggal' => 'Tanggal', 'nama_perangkat' => 'Perangkat', 'jenis' => 'Jenis', 'keterangan' => 'Keterangan', 'biaya' => 'Biaya', 'teknisi' => 'Teknisi'],
        'form' => [
            'id_perangkat' => ['Perangkat', 'fk', 1, ['perangkat', 'id_perangkat', 'nama_perangkat']],
            'tanggal' => ['Tanggal', 'date', 1],
            'jenis' => ['Jenis Perawatan', 'select', 1, ['Pemeriksaan', 'Perbaikan', 'Penggantian Komponen', 'Pembersihan']],
            'keterangan' => ['Keterangan', 'textarea', 0],
            'biaya' => ['Biaya (Rp)', 'number', 1],
            'teknisi' => ['Teknisi', 'text', 0],
        ],
    ],
];

$t = $_GET['t'] ?? 'perangkat';
if (!isset($modul[$t])) $t = 'perangkat';   // nama tabel hanya boleh dari daftar di atas
$m = $modul[$t];
$pk = $m['pk'];
$aksi = $_GET['aksi'] ?? '';

// ---------- PROSES SIMPAN, UBAH, HAPUS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? '';
    try {
        if (($_POST['aksi'] ?? '') === 'hapus') {
            q("DELETE FROM $t WHERE $pk = ?", 'i', [(int)$id]);
            flash('Data berhasil dihapus.');
        } else {
            $kolom = array_keys($m['form']);
            $nilai = [];
            foreach ($kolom as $k) {
                $v = trim($_POST[$k] ?? '');
                $nilai[] = ($v === '') ? null : $v;   // kosong disimpan sebagai NULL
            }
            if ($id === '') {
                $tanya = implode(',', array_fill(0, count($kolom), '?'));
                q("INSERT INTO $t (" . implode(',', $kolom) . ") VALUES ($tanya)", str_repeat('s', count($kolom)), $nilai);
                flash('Data berhasil ditambahkan.');
            } else {
                $set = implode(',', array_map(fn($k) => "$k = ?", $kolom));
                $nilai[] = (int)$id;
                q("UPDATE $t SET $set WHERE $pk = ?", str_repeat('s', count($kolom)) . 'i', $nilai);
                flash('Data berhasil diubah.');
            }
        }
    } catch (mysqli_sql_exception $ex) {
        flash(pesan_error($ex), 'danger');
    }
    header("Location: modul.php?t=$t");
    exit;
}

// ---------- AMBIL DATA UNTUK FORM UBAH ----------
$data = [];
if ($aksi === 'ubah') {
    $r = q("SELECT * FROM $t WHERE $pk = ?", 'i', [(int)($_GET['id'] ?? 0)]);
    if (!$r) { flash('Data tidak ditemukan.', 'danger'); header("Location: modul.php?t=$t"); exit; }
    $data = $r[0];
}

$judul = $m['judul']; $aktif = $t;
require 'layout_atas.php';

if ($aksi === 'tambah' || $aksi === 'ubah'): ?>
    <div class="card shadow-sm">
        <div class="card-header fw-semibold"><?= $aksi === 'tambah' ? 'Tambah' : 'Ubah' ?> Data <?= e($m['judul']) ?></div>
        <div class="card-body">
            <form method="post" action="modul.php?t=<?= $t ?>">
                <input type="hidden" name="id" value="<?= e($data[$pk] ?? '') ?>">
                <div class="row g-3">
                <?php foreach ($m['form'] as $nama => $f):
                    [$label, $tipe, $wajib] = $f;
                    $extra = $f[3] ?? null;
                    $v = $data[$nama] ?? ($tipe === 'number' && $nama === 'biaya' ? '0' : ''); ?>
                    <div class="col-md-6">
                        <label class="form-label"><?= e($label) ?><?= $wajib ? ' <span class="text-danger">*</span>' : '' ?></label>
                        <?php if ($tipe === 'select'): ?>
                            <select name="<?= $nama ?>" class="form-select" <?= $wajib ? 'required' : '' ?>>
                                <option value="">-- Pilih --</option>
                                <?php foreach ($extra as $o): ?>
                                    <option <?= $v === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($tipe === 'fk'):
                            [$tb, $kid, $klabel] = $extra;
                            $opsi = q("SELECT $kid AS id, $klabel AS label FROM $tb ORDER BY $klabel"); ?>
                            <select name="<?= $nama ?>" class="form-select" <?= $wajib ? 'required' : '' ?>>
                                <option value="">-- Pilih --</option>
                                <?php foreach ($opsi as $o): ?>
                                    <option value="<?= $o['id'] ?>" <?= (string)$v === (string)$o['id'] ? 'selected' : '' ?>><?= e($o['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php elseif ($tipe === 'textarea'): ?>
                            <textarea name="<?= $nama ?>" class="form-control" rows="3"><?= e($v) ?></textarea>
                        <?php else: ?>
                            <input type="<?= $tipe ?>" name="<?= $nama ?>" value="<?= e($v) ?>" class="form-control"
                                   <?= $tipe === 'number' ? 'min="0" step="1"' : '' ?> <?= $wajib ? 'required' : '' ?>>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </div>
                <div class="mt-4">
                    <button class="btn btn-primary">Simpan</button>
                    <a href="modul.php?t=<?= $t ?>" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
<?php else:
    // ---------- DAFTAR DATA, PENCARIAN, FILTER ----------
    $cari = trim($_GET['cari'] ?? '');
    $filter = $_GET['filter'] ?? '';
    $where = []; $types = ''; $par = [];
    if ($cari !== '') {
        $where[] = '(' . implode(' OR ', array_map(fn($c) => "$c LIKE ?", $m['cari'])) . ')';
        foreach ($m['cari'] as $c) { $types .= 's'; $par[] = "%$cari%"; }
    }
    if ($filter !== '' && isset($m['filter'])) {
        $where[] = $m['filter']['field'] . ' = ?';
        $types .= 's'; $par[] = $filter;
    }
    $sql = $m['sql'] . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY ' . $m['order'];
    $rows = q($sql, $types, $par);
?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Data <?= e($m['judul']) ?></h3>
        <a href="modul.php?t=<?= $t ?>&aksi=tambah" class="btn btn-primary">+ Tambah Data</a>
    </div>
    <form class="row g-2 mb-3" method="get">
        <input type="hidden" name="t" value="<?= $t ?>">
        <div class="col-md-5"><input type="search" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari data..."></div>
        <?php if (isset($m['filter'])): ?>
            <div class="col-md-3">
                <select name="filter" class="form-select">
                    <option value=""><?= e($m['filter']['label']) ?></option>
                    <?php foreach ($m['filter']['opsi'] as $o): ?>
                        <option <?= $filter === $o ? 'selected' : '' ?>><?= e($o) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>
        <div class="col-auto">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="modul.php?t=<?= $t ?>" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
    <div class="card shadow-sm">
        <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>No</th><?php foreach ($m['kolom'] as $label): ?><th><?= e($label) ?></th><?php endforeach; ?><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= count($m['kolom']) + 2 ?>" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <?php foreach ($m['kolom'] as $k => $label): ?><td><?= sel($k, $r[$k] ?? '') ?></td><?php endforeach; ?>
                    <td class="text-end text-nowrap">
                        <a href="modul.php?t=<?= $t ?>&aksi=ubah&id=<?= $r[$pk] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <form method="post" action="modul.php?t=<?= $t ?>" class="d-inline" onsubmit="return confirm('Hapus data ini?')">
                            <input type="hidden" name="aksi" value="hapus">
                            <input type="hidden" name="id" value="<?= $r[$pk] ?>">
                            <button class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="card-footer text-muted small">Total: <?= count($rows) ?> data</div>
    </div>
<?php endif;
require 'layout_bawah.php'; ?>
