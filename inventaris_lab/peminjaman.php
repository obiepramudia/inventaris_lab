<?php
// Halaman peminjaman: satu transaksi bisa berisi banyak perangkat (tabel detail_peminjaman)
require 'config.php';

// Daftar perangkat yang boleh dipinjam beserta sisa stoknya.
// Sisa = jumlah total dikurangi jumlah yang sedang dipinjam (transaksi lain).
function daftar_perangkat($kecuali = 0) {
    $rows = q("SELECT p.id_perangkat, p.nama_perangkat, p.kode_perangkat,
                      p.jumlah - COALESCE(SUM(CASE WHEN m.status = 'Dipinjam' AND m.id_peminjaman <> ? THEN d.jumlah END), 0) AS sisa
               FROM perangkat p
               LEFT JOIN detail_peminjaman d ON d.id_perangkat = p.id_perangkat
               LEFT JOIN peminjaman m ON m.id_peminjaman = d.id_peminjaman
               WHERE p.kondisi <> 'Rusak Berat'
               GROUP BY p.id_perangkat, p.nama_perangkat, p.kode_perangkat, p.jumlah
               ORDER BY p.nama_perangkat", 'i', [$kecuali]);
    $hasil = [];
    foreach ($rows as $r) $hasil[$r['id_perangkat']] = $r;
    return $hasil;
}

$aksi = $_GET['aksi'] ?? '';

// ---------- PROSES POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'hapus') {
            q("DELETE FROM peminjaman WHERE id_peminjaman = ?", 'i', [(int)$_POST['id']]);
            flash('Peminjaman berhasil dihapus.');
        } elseif ($a === 'kembali') {
            q("UPDATE peminjaman SET status = 'Dikembalikan', tanggal_kembali = CURDATE() WHERE id_peminjaman = ?", 'i', [(int)$_POST['id']]);
            flash('Perangkat ditandai sudah dikembalikan.');
        } elseif ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0);
            // Gabungkan baris perangkat yang sama
            $item = [];
            foreach (($_POST['perangkat'] ?? []) as $i => $p) {
                $j = (int)($_POST['jumlah'][$i] ?? 0);
                if ($p !== '' && $j > 0) $item[(int)$p] = ($item[(int)$p] ?? 0) + $j;
            }
            if (!$item) throw new Exception('Pilih minimal satu perangkat.');
            if ($_POST['tanggal_rencana_kembali'] < $_POST['tanggal_pinjam'])
                throw new Exception('Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.');

            // Cek stok
            $stok = daftar_perangkat($id);
            foreach ($item as $p => $j) {
                if (!isset($stok[$p])) throw new Exception('Perangkat tidak tersedia untuk dipinjam.');
                if ($j > $stok[$p]['sisa']) throw new Exception("Stok {$stok[$p]['nama_perangkat']} tidak cukup. Tersedia: {$stok[$p]['sisa']}.");
            }

            $koneksi->begin_transaction();
            $keperluan = trim($_POST['keperluan']) ?: null;
            if ($id === 0) {
                q("INSERT INTO peminjaman (id_peminjam, tanggal_pinjam, tanggal_rencana_kembali, keperluan) VALUES (?,?,?,?)",
                  'isss', [(int)$_POST['id_peminjam'], $_POST['tanggal_pinjam'], $_POST['tanggal_rencana_kembali'], $keperluan]);
                $id = $koneksi->insert_id;
            } else {
                q("UPDATE peminjaman SET id_peminjam=?, tanggal_pinjam=?, tanggal_rencana_kembali=?, keperluan=? WHERE id_peminjaman=?",
                  'isssi', [(int)$_POST['id_peminjam'], $_POST['tanggal_pinjam'], $_POST['tanggal_rencana_kembali'], $keperluan, $id]);
                q("DELETE FROM detail_peminjaman WHERE id_peminjaman = ?", 'i', [$id]);
            }
            foreach ($item as $p => $j) {
                q("INSERT INTO detail_peminjaman (id_peminjaman, id_perangkat, jumlah) VALUES (?,?,?)", 'iii', [$id, $p, $j]);
            }
            $koneksi->commit();
            flash('Peminjaman berhasil disimpan.');
        }
    } catch (Throwable $ex) {
        $koneksi->rollback();
        flash($ex instanceof mysqli_sql_exception ? pesan_error($ex) : $ex->getMessage(), 'danger');
    }
    header('Location: peminjaman.php');
    exit;
}

$judul = 'Peminjaman'; $aktif = 'peminjaman';
require 'layout_atas.php';

// ---------- FORM TAMBAH / UBAH ----------
if ($aksi === 'tambah' || $aksi === 'ubah'):
    $id = (int)($_GET['id'] ?? 0);
    $d = ['id_peminjam' => '', 'tanggal_pinjam' => date('Y-m-d'), 'tanggal_rencana_kembali' => date('Y-m-d', strtotime('+2 days')), 'keperluan' => ''];
    $baris = [];
    if ($aksi === 'ubah') {
        $r = q("SELECT * FROM peminjaman WHERE id_peminjaman = ?", 'i', [$id]);
        if (!$r) { echo '<div class="alert alert-danger">Data tidak ditemukan.</div>'; require 'layout_bawah.php'; exit; }
        $d = $r[0];
        $baris = q("SELECT id_perangkat, jumlah FROM detail_peminjaman WHERE id_peminjaman = ?", 'i', [$id]);
    }
    if (!$baris) $baris = [['id_perangkat' => '', 'jumlah' => 1]];
    $stok = daftar_perangkat($id);
    $peminjam = q("SELECT id_peminjam, nama_peminjam, nomor_induk FROM peminjam ORDER BY nama_peminjam");

    function baris_item($stok, $pid, $jml) {
        $h = '<div class="row g-2 mb-2 baris"><div class="col-8"><select name="perangkat[]" class="form-select"><option value="">-- Pilih perangkat --</option>';
        foreach ($stok as $s) {
            $h .= '<option value="' . $s['id_perangkat'] . '"' . ((string)$pid === (string)$s['id_perangkat'] ? ' selected' : '') . '>'
                . e($s['nama_perangkat']) . ' (tersedia: ' . $s['sisa'] . ')</option>';
        }
        return $h . '</select></div><div class="col-3"><input type="number" name="jumlah[]" min="1" value="' . (int)$jml . '" class="form-control"></div>'
             . '<div class="col-1"><button type="button" class="btn btn-outline-danger w-100 hapus-baris">&times;</button></div></div>';
    }
?>
    <div class="card shadow-sm">
        <div class="card-header fw-semibold"><?= $aksi === 'tambah' ? 'Tambah' : 'Ubah' ?> Peminjaman</div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Peminjam <span class="text-danger">*</span></label>
                        <select name="id_peminjam" class="form-select" required>
                            <option value="">-- Pilih peminjam --</option>
                            <?php foreach ($peminjam as $p): ?>
                                <option value="<?= $p['id_peminjam'] ?>" <?= (string)$d['id_peminjam'] === (string)$p['id_peminjam'] ? 'selected' : '' ?>>
                                    <?= e($p['nama_peminjam']) ?> (<?= e($p['nomor_induk']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Keperluan</label>
                        <input type="text" name="keperluan" class="form-control" value="<?= e($d['keperluan']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Pinjam <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pinjam" class="form-control" value="<?= e($d['tanggal_pinjam']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Rencana Kembali <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_rencana_kembali" class="form-control" value="<?= e($d['tanggal_rencana_kembali']) ?>" required>
                    </div>
                </div>
                <h6>Perangkat yang Dipinjam</h6>
                <div id="daftar">
                    <?php foreach ($baris as $b) echo baris_item($stok, $b['id_perangkat'], $b['jumlah']); ?>
                </div>
                <template id="tpl"><?= baris_item($stok, '', 1) ?></template>
                <button type="button" id="tambah" class="btn btn-sm btn-outline-primary">+ Tambah perangkat</button>
                <div class="mt-4">
                    <button class="btn btn-primary">Simpan</button>
                    <a href="peminjaman.php" class="btn btn-outline-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        const daftar = document.getElementById('daftar');
        document.getElementById('tambah').onclick = () =>
            daftar.insertAdjacentHTML('beforeend', document.getElementById('tpl').innerHTML);
        daftar.addEventListener('click', ev => {
            if (ev.target.classList.contains('hapus-baris') && daftar.children.length > 1)
                ev.target.closest('.baris').remove();
        });
    </script>

<?php
// ---------- DETAIL ----------
elseif ($aksi === 'detail'):
    $id = (int)($_GET['id'] ?? 0);
    $h = q("SELECT m.*, p.nama_peminjam, p.nomor_induk, p.jenis FROM peminjaman m JOIN peminjam p ON p.id_peminjam = m.id_peminjam WHERE m.id_peminjaman = ?", 'i', [$id]);
    if (!$h) { echo '<div class="alert alert-danger">Data tidak ditemukan.</div>'; require 'layout_bawah.php'; exit; }
    $h = $h[0];
?>
    <div class="card shadow-sm mb-4">
        <div class="card-header fw-semibold">Detail Peminjaman #<?= $id ?></div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">Peminjam</dt><dd class="col-sm-9"><?= e($h['nama_peminjam']) ?> (<?= e($h['nomor_induk']) ?>, <?= e($h['jenis']) ?>)</dd>
                <dt class="col-sm-3">Tanggal Pinjam</dt><dd class="col-sm-9"><?= e($h['tanggal_pinjam']) ?></dd>
                <dt class="col-sm-3">Rencana Kembali</dt><dd class="col-sm-9"><?= e($h['tanggal_rencana_kembali']) ?></dd>
                <dt class="col-sm-3">Tanggal Kembali</dt><dd class="col-sm-9"><?= sel('tanggal', $h['tanggal_kembali']) ?></dd>
                <dt class="col-sm-3">Status</dt><dd class="col-sm-9"><?= badge($h['status']) ?></dd>
                <dt class="col-sm-3">Keperluan</dt><dd class="col-sm-9"><?= sel('keperluan', $h['keperluan']) ?></dd>
            </dl>
        </div>
    </div>
    <?php kartu('Perangkat yang Dipinjam', q("
        SELECT p.kode_perangkat, p.nama_perangkat, k.nama_kategori AS kategori, d.jumlah
        FROM detail_peminjaman d
        JOIN perangkat p ON p.id_perangkat = d.id_perangkat
        JOIN kategori k ON k.id_kategori = p.id_kategori
        WHERE d.id_peminjaman = ?", 'i', [$id])); ?>
    <a href="peminjaman.php" class="btn btn-outline-secondary">Kembali</a>

<?php
// ---------- DAFTAR ----------
else:
    $cari = trim($_GET['cari'] ?? '');
    $status = $_GET['status'] ?? '';
    $where = []; $types = ''; $par = [];
    if ($cari !== '') { $where[] = '(pm.nama_peminjam LIKE ? OR m.keperluan LIKE ?)'; $types .= 'ss'; $par[] = "%$cari%"; $par[] = "%$cari%"; }
    if ($status !== '') { $where[] = 'm.status = ?'; $types .= 's'; $par[] = $status; }
    $rows = q("SELECT m.id_peminjaman, pm.nama_peminjam, pm.jenis, m.tanggal_pinjam, m.tanggal_rencana_kembali,
                      m.tanggal_kembali, m.status, m.keperluan,
                      COUNT(d.id_detail) AS jenis_item, COALESCE(SUM(d.jumlah), 0) AS total_unit
               FROM peminjaman m
               JOIN peminjam pm ON pm.id_peminjam = m.id_peminjam
               LEFT JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman"
              . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
               GROUP BY m.id_peminjaman, pm.nama_peminjam, pm.jenis
               ORDER BY m.tanggal_pinjam DESC, m.id_peminjaman DESC", $types, $par);
?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Data Peminjaman</h3>
        <a href="peminjaman.php?aksi=tambah" class="btn btn-primary">+ Tambah Peminjaman</a>
    </div>
    <form class="row g-2 mb-3" method="get">
        <div class="col-md-5"><input type="search" name="cari" value="<?= e($cari) ?>" class="form-control" placeholder="Cari nama peminjam atau keperluan..."></div>
        <div class="col-md-3">
            <select name="status" class="form-select">
                <option value="">Semua status</option>
                <?php foreach (['Dipinjam', 'Dikembalikan'] as $s): ?>
                    <option <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto">
            <button class="btn btn-outline-primary">Cari</button>
            <a href="peminjaman.php" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
    <div class="card shadow-sm">
        <div class="table-responsive">
        <table class="table table-striped table-hover align-middle mb-0">
            <thead class="table-light">
                <tr><th>No</th><th>Peminjam</th><th>Pinjam</th><th>Rencana Kembali</th><th>Kembali</th><th>Item</th><th>Unit</th><th>Status</th><th>Keperluan</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-muted py-4">Data tidak ditemukan.</td></tr><?php endif; ?>
            <?php foreach ($rows as $i => $r):
                $terlambat = $r['status'] === 'Dipinjam' && $r['tanggal_rencana_kembali'] < date('Y-m-d'); ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['nama_peminjam']) ?><div class="small text-muted"><?= e($r['jenis']) ?></div></td>
                    <td><?= e($r['tanggal_pinjam']) ?></td>
                    <td><?= e($r['tanggal_rencana_kembali']) ?></td>
                    <td><?= sel('tanggal', $r['tanggal_kembali']) ?></td>
                    <td><?= $r['jenis_item'] ?></td>
                    <td><?= $r['total_unit'] ?></td>
                    <td><?= badge($r['status']) ?><?= $terlambat ? ' ' . badge('Terlambat') : '' ?></td>
                    <td><?= sel('keperluan', $r['keperluan']) ?></td>
                    <td class="text-end text-nowrap">
                        <a href="peminjaman.php?aksi=detail&id=<?= $r['id_peminjaman'] ?>" class="btn btn-sm btn-info">Detail</a>
                        <a href="peminjaman.php?aksi=ubah&id=<?= $r['id_peminjaman'] ?>" class="btn btn-sm btn-warning">Edit</a>
                        <?php if ($r['status'] === 'Dipinjam'): ?>
                            <form method="post" class="d-inline" onsubmit="return confirm('Tandai sudah dikembalikan hari ini?')">
                                <input type="hidden" name="aksi" value="kembali"><input type="hidden" name="id" value="<?= $r['id_peminjaman'] ?>">
                                <button class="btn btn-sm btn-success">Kembalikan</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Hapus peminjaman ini beserta detailnya?')">
                            <input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_peminjaman'] ?>">
                            <button class="btn btn-sm btn-danger">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="card-footer text-muted small">Total: <?= count($rows) ?> transaksi</div>
    </div>
<?php endif;
require 'layout_bawah.php'; ?>
