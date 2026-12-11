<?php
// Halaman peminjaman: transaksi multi-perangkat (tabel peminjaman & detail_peminjaman)
require 'config.php';

// Daftar perangkat yang layak dipinjam beserta sisa stok tersedia
function daftar_perangkat($kecuali = 0) {
    $rows = q("SELECT p.id_perangkat, p.nama_perangkat, p.kode_perangkat, p.jumlah, k.nama_kategori,
                      p.jumlah - COALESCE(SUM(CASE WHEN m.status = 'Dipinjam' AND m.id_peminjaman <> ? THEN d.jumlah END), 0) AS sisa
               FROM perangkat p
               JOIN kategori k ON k.id_kategori = p.id_kategori
               LEFT JOIN detail_peminjaman d ON d.id_perangkat = p.id_perangkat
               LEFT JOIN peminjaman m ON m.id_peminjaman = d.id_peminjaman
               WHERE p.kondisi <> 'Rusak Berat'
               GROUP BY p.id_perangkat, p.nama_perangkat, p.kode_perangkat, p.jumlah, k.nama_kategori
               ORDER BY p.nama_perangkat", 'i', [$kecuali]);
    $hasil = [];
    foreach ($rows as $r) $hasil[$r['id_perangkat']] = $r;
    return $hasil;
}

$aksi = $_GET['aksi'] ?? '';

// ---------- PROSES POST ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['aksi'] ?? '';
    $redirect = 'peminjaman.php';
    try {
        verify_csrf();
        if ($a === 'hapus') {
            q("DELETE FROM peminjaman WHERE id_peminjaman = ?", 'i', [(int)$_POST['id']]);
            flash('Transaksi peminjaman berhasil dihapus.');
        } elseif ($a === 'kembali') {
            q("UPDATE peminjaman SET status = 'Dikembalikan', tanggal_kembali = CURDATE() WHERE id_peminjaman = ?", 'i', [(int)$_POST['id']]);
            flash('Perangkat berhasil ditandai sudah dikembalikan.');
            if (!empty($_POST['from']) && $_POST['from'] === 'detail') {
                $redirect = 'peminjaman.php?aksi=detail&id=' . (int)$_POST['id'];
            }
        } elseif ($a === 'simpan') {
            $id = (int)($_POST['id'] ?? 0);
            $item = [];
            foreach (($_POST['perangkat'] ?? []) as $i => $p) {
                $j = (int)($_POST['jumlah'][$i] ?? 0);
                if ($p !== '' && $j > 0) {
                    $item[(int)$p] = ($item[(int)$p] ?? 0) + $j;
                }
            }
            if (!$item) throw new Exception('Pilih minimal satu perangkat beserta jumlahnya.');
            if (empty($_POST['id_peminjam'])) throw new Exception('Peminjam wajib dipilih.');
            if ($_POST['tanggal_rencana_kembali'] < $_POST['tanggal_pinjam']) {
                throw new Exception('Tanggal rencana kembali tidak boleh sebelum tanggal pinjam.');
            }

            $statusSaatIni = 'Dipinjam';
            if ($id > 0) {
                $cek = q("SELECT status FROM peminjaman WHERE id_peminjaman = ?", 'i', [$id]);
                if (!$cek) throw new Exception('Data peminjaman tidak ditemukan.');
                $statusSaatIni = $cek[0]['status'];
            }

            if ($statusSaatIni === 'Dipinjam') {
                $stok = daftar_perangkat($id);
                foreach ($item as $p => $j) {
                    if (!isset($stok[$p])) throw new Exception('Perangkat tidak tersedia atau kondisinya Rusak Berat.');
                    if ($j > (int)$stok[$p]['sisa']) {
                        throw new Exception("Stok {$stok[$p]['nama_perangkat']} tidak mencukupi. Tersedia: {$stok[$p]['sisa']} unit.");
                    }
                }
            }

            $koneksi->begin_transaction();
            $keperluan = trim($_POST['keperluan'] ?? '') ?: null;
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
            flash('Transaksi peminjaman berhasil disimpan.');
            $redirect = 'peminjaman.php?aksi=detail&id=' . $id;
        }
    } catch (Throwable $ex) {
        if ($koneksi->errno === 0) {
            // Rollback hanya aman jika transaksi sedang berjalan
        }
        try { $koneksi->rollback(); } catch (Throwable $ignore) {}
        flash($ex instanceof mysqli_sql_exception ? pesan_error($ex) : $ex->getMessage(), 'danger');
    }
    header('Location: ' . $redirect);
    exit;
}

$judul = $aksi === 'tambah' ? 'Tambah Peminjaman' : ($aksi === 'ubah' ? 'Ubah Peminjaman' : ($aksi === 'detail' ? 'Detail Peminjaman' : 'Data Peminjaman'));
$aktif = 'peminjaman';
require 'layout_atas.php';

// ---------- FORM TAMBAH / UBAH ----------
if ($aksi === 'tambah' || $aksi === 'ubah'):
    $id = (int)($_GET['id'] ?? 0);
    $d = [
        'id_peminjam'             => '',
        'tanggal_pinjam'          => date('Y-m-d'),
        'tanggal_rencana_kembali' => date('Y-m-d', strtotime('+2 days')),
        'keperluan'               => '',
        'status'                  => 'Dipinjam',
    ];
    $baris = [];
    if ($aksi === 'ubah') {
        $r = q("SELECT * FROM peminjaman WHERE id_peminjaman = ?", 'i', [$id]);
        if (!$r) {
            echo '<div class="alert alert-danger">Data peminjaman tidak ditemukan.</div>';
            require 'layout_bawah.php';
            exit;
        }
        $d = $r[0];
        $baris = q("SELECT id_perangkat, jumlah FROM detail_peminjaman WHERE id_peminjaman = ?", 'i', [$id]);
    }
    if (!$baris) $baris = [['id_perangkat' => '', 'jumlah' => 1]];
    $stok = daftar_perangkat($id);
    $peminjam = q("SELECT id_peminjam, nama_peminjam, nomor_induk, jenis FROM peminjam ORDER BY nama_peminjam");

    function baris_item($stok, $pid, $jml) {
        $h = '<div class="row g-2 mb-2 align-items-center baris-item">';
        $h .= '<div class="col-md-8"><select name="perangkat[]" class="form-select select-perangkat" required><option value="">-- Pilih perangkat --</option>';
        foreach ($stok as $s) {
            $sisa = max(0, (int)$s['sisa']);
            $selected = ((string)$pid === (string)$s['id_perangkat']) ? ' selected' : '';
            $h .= '<option value="' . (int)$s['id_perangkat'] . '" data-sisa="' . $sisa . '"' . $selected . '>'
                . '[' . e($s['kode_perangkat']) . '] ' . e($s['nama_perangkat']) . ' — Tersedia: ' . $sisa . ' unit</option>';
        }
        $h .= '</select></div>';
        $h .= '<div class="col-8 col-md-3"><div class="input-group"><input type="number" name="jumlah[]" min="1" value="' . (int)$jml . '" class="form-control input-jumlah" required><span class="input-group-text bg-light small">unit</span></div></div>';
        $h .= '<div class="col-4 col-md-1 text-end"><button type="button" class="btn btn-outline-danger w-100 hapus-baris" title="Hapus baris"><i class="bi bi-trash"></i></button></div>';
        $h .= '</div>';
        return $h;
    }
?>
    <div class="mb-3">
        <a href="peminjaman.php" class="text-decoration-none small text-muted">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Peminjaman
        </a>
        <h4 class="fw-bold mb-0 mt-1"><?= $aksi === 'tambah' ? 'Catat Peminjaman Baru' : 'Ubah Peminjaman #' . $id ?></h4>
    </div>

    <div class="card card-surface">
        <div class="card-header d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2">
                <span class="card-title-icon"><i class="bi bi-arrow-left-right"></i></span>
                <div>
                    <div class="fw-semibold">Formulir Transaksi Peminjaman</div>
                    <div class="text-muted small">Satu transaksi dapat memuat beberapa jenis perangkat sekaligus.</div>
                </div>
            </div>
            <?php if ($aksi === 'ubah'): ?>
                <?= badge($d['status']) ?>
            <?php endif; ?>
        </div>
        <div class="card-body p-4">
            <form method="post" id="formPeminjaman">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="simpan">
                <input type="hidden" name="id" value="<?= $id ?>">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Peminjam <span class="text-danger">*</span></label>
                        <select name="id_peminjam" class="form-select" required>
                            <option value="">-- Pilih peminjam --</option>
                            <?php foreach ($peminjam as $p): ?>
                                <option value="<?= (int)$p['id_peminjam'] ?>" <?= (string)$d['id_peminjam'] === (string)$p['id_peminjam'] ? 'selected' : '' ?>>
                                    <?= e($p['nama_peminjam']) ?> (<?= e($p['nomor_induk']) ?> &bull; <?= e($p['jenis']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Keperluan / Kegiatan</label>
                        <input type="text" name="keperluan" class="form-control" value="<?= e($d['keperluan']) ?>" placeholder="Contoh: Praktikum Jaringan, Presentasi Seminar">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Pinjam <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pinjam" class="form-control" value="<?= e($d['tanggal_pinjam']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Rencana Kembali <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_rencana_kembali" class="form-control" value="<?= e($d['tanggal_rencana_kembali']) ?>" required>
                    </div>
                </div>

                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h6 class="fw-bold mb-0"><i class="bi bi-pc-display me-1 text-primary"></i>Daftar Perangkat yang Dipinjam</h6>
                            <div class="small text-muted">Pilih perangkat dan jumlah unit sesuai stok yang tersedia.</div>
                        </div>
                        <button type="button" id="tambahBaris" class="btn btn-sm btn-outline-primary bg-white">
                            <i class="bi bi-plus-lg me-1"></i>Tambah Perangkat
                        </button>
                    </div>

                    <div id="daftarItem">
                        <?php foreach ($baris as $b) echo baris_item($stok, $b['id_perangkat'], $b['jumlah']); ?>
                    </div>
                    <template id="tplBaris"><?= baris_item($stok, '', 1) ?></template>

                    <div class="d-flex justify-content-between align-items-center pt-2 mt-2 border-top small text-muted">
                        <span>Total terpilih: <strong id="ringkasItem" class="text-dark">0 jenis, 0 unit</strong></span>
                        <span class="text-muted">Perangkat dengan kondisi <em>Rusak Berat</em> tidak dapat dipinjam.</span>
                    </div>
                </div>

                <div class="d-flex flex-wrap gap-2 mt-4">
                    <button type="submit" class="btn btn-brand px-4">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Peminjaman
                    </button>
                    <a href="peminjaman.php" class="btn btn-light border px-4">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const daftar = document.getElementById('daftarItem');
        const tpl = document.getElementById('tplBaris');
        const ringkas = document.getElementById('ringkasItem');

        const updateSummary = () => {
            let jenis = 0;
            let unit = 0;
            daftar.querySelectorAll('.baris-item').forEach(row => {
                const sel = row.querySelector('.select-perangkat');
                const inp = row.querySelector('.input-jumlah');
                if (sel && sel.value) {
                    jenis++;
                    unit += Math.max(0, parseInt(inp?.value || '0', 10));
                    const opt = sel.options[sel.selectedIndex];
                    const sisa = parseInt(opt?.dataset?.sisa || '9999', 10);
                    if (inp && sisa > 0) inp.max = sisa;
                }
            });
            ringkas.textContent = `${jenis} jenis, ${unit} unit`;
        };

        document.getElementById('tambahBaris').addEventListener('click', () => {
            daftar.insertAdjacentHTML('beforeend', tpl.innerHTML);
            updateSummary();
        });

        daftar.addEventListener('click', ev => {
            const btn = ev.target.closest('.hapus-baris');
            if (btn && daftar.querySelectorAll('.baris-item').length > 1) {
                btn.closest('.baris-item').remove();
                updateSummary();
            }
        });

        daftar.addEventListener('change', updateSummary);
        daftar.addEventListener('input', updateSummary);
        updateSummary();
    });
    </script>

<?php
// ---------- DETAIL / BUKTI PEMINJAMAN ----------
elseif ($aksi === 'detail'):
    $id = (int)($_GET['id'] ?? 0);
    $h = q("SELECT m.*, p.nama_peminjam, p.nomor_induk, p.jenis, p.no_telepon, p.email
            FROM peminjaman m
            JOIN peminjam p ON p.id_peminjam = m.id_peminjam
            WHERE m.id_peminjaman = ?", 'i', [$id]);
    if (!$h) {
        echo '<div class="alert alert-danger">Data peminjaman tidak ditemukan.</div>';
        require 'layout_bawah.php';
        exit;
    }
    $h = $h[0];
    $terlambat = $h['status'] === 'Dipinjam' && $h['tanggal_rencana_kembali'] < date('Y-m-d');
    $telatKembali = $h['status'] === 'Dikembalikan' && $h['tanggal_kembali'] && $h['tanggal_kembali'] > $h['tanggal_rencana_kembali'];
    $detailItems = q("
        SELECT p.kode_perangkat, p.nama_perangkat, p.merk, k.nama_kategori AS kategori, l.nama_lokasi AS lokasi, d.jumlah
        FROM detail_peminjaman d
        JOIN perangkat p ON p.id_perangkat = d.id_perangkat
        JOIN kategori k ON k.id_kategori = p.id_kategori
        JOIN lokasi l ON l.id_lokasi = p.id_lokasi
        WHERE d.id_peminjaman = ?
        ORDER BY p.nama_perangkat", 'i', [$id]);
    $totalUnit = array_sum(array_map(fn($x) => (int)$x['jumlah'], $detailItems));
?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 d-print-none">
        <div>
            <a href="peminjaman.php" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar Peminjaman
            </a>
            <h4 class="fw-bold mb-0 mt-1">Detail Transaksi Peminjaman</h4>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button onclick="window.print()" class="btn btn-light border">
                <i class="bi bi-printer me-1"></i> Cetak Bukti
            </button>
            <a href="peminjaman.php?aksi=ubah&id=<?= $id ?>" class="btn btn-light border">
                <i class="bi bi-pencil-square me-1 text-primary"></i> Edit
            </a>
            <?php if ($h['status'] === 'Dipinjam'): ?>
                <form method="post" class="d-inline js-confirm-form"
                      data-tone="success" data-title="Konfirmasi Pengembalian"
                      data-message="Tandai transaksi #<?= $id ?> sudah dikembalikan hari ini?"
                      data-btn-text="Ya, Kembalikan">
                    <?= csrf_field() ?>
                    <input type="hidden" name="aksi" value="kembali">
                    <input type="hidden" name="from" value="detail">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check2-all me-1"></i> Tandai Dikembalikan
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card card-surface mb-4">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
            <div>
                <div class="text-muted small text-uppercase fw-bold">Lembar Bukti Peminjaman Laboratorium</div>
                <div class="fs-5 fw-bold font-mono">PMJ-<?= str_pad((string)$id, 4, '0', STR_PAD_LEFT) ?></div>
            </div>
            <div class="d-flex gap-2 align-items-center">
                <?= badge($h['status']) ?>
                <?php if ($terlambat || $telatKembali): ?>
                    <?= badge('Terlambat') ?>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-muted small fw-bold text-uppercase mb-2"><i class="bi bi-person-badge me-1"></i>Identitas Peminjam</div>
                        <div class="fw-bold fs-6 text-dark"><?= e($h['nama_peminjam']) ?></div>
                        <div class="d-flex flex-wrap gap-2 align-items-center my-2">
                            <span class="code-chip"><?= e($h['nomor_induk']) ?></span>
                            <?= badge($h['jenis']) ?>
                        </div>
                        <div class="small text-muted mt-2">
                            <div><i class="bi bi-telephone me-1"></i><?= e($h['no_telepon'] ?: '-') ?></div>
                            <div><i class="bi bi-envelope me-1"></i><?= e($h['email'] ?: '-') ?></div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 rounded-3 bg-light border h-100">
                        <div class="text-muted small fw-bold text-uppercase mb-2"><i class="bi bi-calendar-range me-1"></i>Jadwal &amp; Keperluan</div>
                        <div class="row g-2 small">
                            <div class="col-6">
                                <div class="text-muted">Tanggal Pinjam</div>
                                <div class="fw-semibold text-dark"><?= tgl_indo($h['tanggal_pinjam']) ?></div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Rencana Kembali</div>
                                <div class="fw-semibold text-dark"><?= tgl_indo($h['tanggal_rencana_kembali']) ?></div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Tanggal Dikembalikan</div>
                                <div class="fw-semibold text-dark"><?= $h['tanggal_kembali'] ? tgl_indo($h['tanggal_kembali']) : '<span class="text-warning-emphasis">Belum kembali</span>' ?></div>
                            </div>
                            <div class="col-6">
                                <div class="text-muted">Total Unit Dipinjam</div>
                                <div class="fw-semibold text-primary"><?= $totalUnit ?> unit (<?= count($detailItems) ?> jenis)</div>
                            </div>
                            <div class="col-12 pt-1">
                                <div class="text-muted">Keperluan</div>
                                <div class="fw-semibold text-dark"><?= e($h['keperluan'] ?: '-') ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php kartu('Rincian Perangkat yang Dipinjam', $detailItems, 'bi-box-seam', 'Daftar perangkat beserta lokasi asal penyimpanannya'); ?>

<?php
// ---------- DAFTAR PEMINJAMAN ----------
else:
    $cari   = trim($_GET['cari'] ?? '');
    $status = $_GET['status'] ?? '';
    $where  = [];
    $types  = '';
    $par    = [];

    if ($cari !== '') {
        $where[] = '(pm.nama_peminjam LIKE ? OR pm.nomor_induk LIKE ? OR m.keperluan LIKE ?)';
        $types .= 'sss';
        $par[] = "%$cari%";
        $par[] = "%$cari%";
        $par[] = "%$cari%";
    }
    if ($status === 'Terlambat') {
        $where[] = "m.status = 'Dipinjam' AND m.tanggal_rencana_kembali < CURDATE()";
    } elseif ($status !== '') {
        $where[] = 'm.status = ?';
        $types .= 's';
        $par[] = $status;
    }

    $rows = q("SELECT m.id_peminjaman, pm.nama_peminjam, pm.nomor_induk, pm.jenis, m.tanggal_pinjam,
                      m.tanggal_rencana_kembali, m.tanggal_kembali, m.status, m.keperluan,
                      COUNT(d.id_detail) AS jenis_item, COALESCE(SUM(d.jumlah), 0) AS total_unit
               FROM peminjaman m
               JOIN peminjam pm ON pm.id_peminjam = m.id_peminjam
               LEFT JOIN detail_peminjaman d ON d.id_peminjaman = m.id_peminjaman"
              . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
               GROUP BY m.id_peminjaman, pm.nama_peminjam, pm.nomor_induk, pm.jenis, m.tanggal_pinjam,
                        m.tanggal_rencana_kembali, m.tanggal_kembali, m.status, m.keperluan
               ORDER BY FIELD(m.status, 'Dipinjam', 'Dikembalikan'), m.tanggal_pinjam DESC, m.id_peminjaman DESC", $types, $par);

    $statTotal    = (int)satu("SELECT COUNT(*) FROM peminjaman");
    $statDipinjam = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'");
    $statTelat    = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tanggal_rencana_kembali < CURDATE()");
    $statKembali  = (int)satu("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dikembalikan'");
?>
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="kpi-icon" style="background:#eef2ff;color:#4f46e5;width:46px;height:46px;border-radius:12px;">
                <i class="bi bi-arrow-left-right fs-5"></i>
            </span>
            <div>
                <h4 class="fw-bold mb-0">Data Peminjaman</h4>
                <div class="text-muted small">Kelola sirkulasi peminjaman dan pengembalian perangkat lab.</div>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" onclick="exportTableCSV('tblPeminjaman', 'data_peminjaman.csv')" class="btn btn-light border">
                <i class="bi bi-download me-1"></i> Export CSV
            </button>
            <a href="peminjaman.php?aksi=tambah" class="btn btn-brand">
                <i class="bi bi-plus-lg me-1"></i> Peminjaman Baru
            </a>
        </div>
    </div>

    <!-- MINI KPI -->
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <div class="col">
            <a href="peminjaman.php" class="kpi-card tone-indigo">
                <div class="kpi-label">Total Transaksi</div>
                <div class="kpi-value mt-1"><?= $statTotal ?></div>
            </a>
        </div>
        <div class="col">
            <a href="peminjaman.php?status=Dipinjam" class="kpi-card tone-sky">
                <div class="kpi-label">Sedang Dipinjam</div>
                <div class="kpi-value mt-1"><?= $statDipinjam ?></div>
            </a>
        </div>
        <div class="col">
            <a href="peminjaman.php?status=Terlambat" class="kpi-card tone-rose">
                <div class="kpi-label">Terlambat Kembali</div>
                <div class="kpi-value mt-1"><?= $statTelat ?></div>
            </a>
        </div>
        <div class="col">
            <a href="peminjaman.php?status=Dikembalikan" class="kpi-card tone-emerald">
                <div class="kpi-label">Sudah Dikembalikan</div>
                <div class="kpi-value mt-1"><?= $statKembali ?></div>
            </a>
        </div>
    </div>

    <!-- FILTER -->
    <div class="card card-surface mb-4">
        <div class="card-body py-3">
            <form class="row g-2 align-items-center" method="get">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                        <input type="search" name="cari" value="<?= e($cari) ?>" class="form-control border-start-0" placeholder="Cari nama peminjam, NIM/NIP, atau keperluan...">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">Semua status</option>
                        <?php foreach (['Dipinjam', 'Terlambat', 'Dikembalikan'] as $s): ?>
                            <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto d-flex gap-2">
                    <button class="btn btn-primary px-3"><i class="bi bi-funnel me-1"></i>Terapkan</button>
                    <a href="peminjaman.php" class="btn btn-light border">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card card-surface">
        <div class="table-responsive">
            <table class="table table-modern align-middle mb-0" id="tblPeminjaman">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Peminjam</th>
                        <th>Tgl Pinjam</th>
                        <th>Tenggat</th>
                        <th>Tgl Kembali</th>
                        <th>Item / Unit</th>
                        <th>Status</th>
                        <th>Keperluan</th>
                        <th class="text-end no-export">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!$rows): ?>
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                Data peminjaman tidak ditemukan.
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r):
                        $terlambat = $r['status'] === 'Dipinjam' && $r['tanggal_rencana_kembali'] < date('Y-m-d');
                        $telatKembali = $r['status'] === 'Dikembalikan' && $r['tanggal_kembali'] && $r['tanggal_kembali'] > $r['tanggal_rencana_kembali'];
                    ?>
                        <tr>
                            <td><span class="code-chip">#<?= (int)$r['id_peminjaman'] ?></span></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($r['nama_peminjam']) ?></div>
                                <div class="small text-muted"><?= e($r['nomor_induk']) ?> &bull; <?= e($r['jenis']) ?></div>
                            </td>
                            <td><?= tgl_indo($r['tanggal_pinjam']) ?></td>
                            <td><?= tgl_indo($r['tanggal_rencana_kembali']) ?></td>
                            <td><?= sel('tanggal', $r['tanggal_kembali']) ?></td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= (int)$r['jenis_item'] ?> jenis</span>
                                <span class="badge bg-primary-subtle text-primary"><?= (int)$r['total_unit'] ?> unit</span>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?= badge($r['status']) ?>
                                    <?php if ($terlambat || $telatKembali): ?>
                                        <?= badge('Terlambat') ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td style="max-width:200px;"><?= e($r['keperluan'] ?: '-') ?></td>
                            <td class="text-end text-nowrap no-export">
                                <a href="peminjaman.php?aksi=detail&id=<?= (int)$r['id_peminjaman'] ?>" class="btn btn-sm btn-light border btn-action" title="Detail &amp; Cetak">
                                    <i class="bi bi-eye text-info"></i>
                                </a>
                                <a href="peminjaman.php?aksi=ubah&id=<?= (int)$r['id_peminjaman'] ?>" class="btn btn-sm btn-light border btn-action" title="Edit">
                                    <i class="bi bi-pencil-square text-primary"></i>
                                </a>
                                <?php if ($r['status'] === 'Dipinjam'): ?>
                                    <form method="post" class="d-inline js-confirm-form"
                                          data-tone="success" data-title="Konfirmasi Pengembalian"
                                          data-message="Tandai peminjaman #<?= (int)$r['id_peminjaman'] ?> oleh <?= e($r['nama_peminjam']) ?> sudah dikembalikan hari ini?"
                                          data-btn-text="Ya, Kembalikan">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="aksi" value="kembali">
                                        <input type="hidden" name="id" value="<?= (int)$r['id_peminjaman'] ?>">
                                        <button type="submit" class="btn btn-sm btn-success btn-action" title="Tandai Dikembalikan">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" class="d-inline js-confirm-form"
                                      data-tone="danger" data-title="Hapus Peminjaman"
                                      data-message="Hapus transaksi peminjaman #<?= (int)$r['id_peminjaman'] ?> beserta seluruh detail perangkatnya?"
                                      data-btn-text="Ya, Hapus">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id" value="<?= (int)$r['id_peminjaman'] ?>">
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
        <div class="card-footer small text-muted">Total: <strong><?= count($rows) ?></strong> transaksi peminjaman</div>
    </div>
<?php endif;
require 'layout_bawah.php'; ?>
