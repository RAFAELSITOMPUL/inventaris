<?php
require_once '../includes/config.php';
$pageTitle  = 'Laporan';
$activePage = 'laporan';

$tipe       = $_GET['tipe'] ?? 'stok';
$dari       = $_GET['dari'] ?? date('Y-m-01');
$sampai     = $_GET['sampai'] ?? date('Y-m-d');
$export     = $_GET['export'] ?? '';

// ==================== QUERY DATA ====================
if ($tipe === 'stok') {
    $data = $pdo->query("
        SELECT b.kode_barang, b.barcode, b.nama, k.nama as kategori,
               s.singkatan as satuan, l.nama as lokasi,
               b.stok, b.harga_beli, b.harga_jual,
               (b.stok * b.harga_beli) as nilai_stok
        FROM barang b
        LEFT JOIN kategori k ON k.id=b.kategori_id
        LEFT JOIN satuan s ON s.id=b.satuan_id
        LEFT JOIN lokasi l ON l.id=b.lokasi_id
        WHERE b.is_active=1
        ORDER BY b.nama
    ")->fetchAll();
} elseif ($tipe === 'masuk') {
    $stmt = $pdo->prepare("
        SELECT tm.no_transaksi, tm.tanggal, sp.nama as supplier,
               b.nama as barang, b.kode_barang,
               dm.jumlah, s.singkatan as satuan, dm.harga_satuan, dm.subtotal,
               u.nama as user_nama
        FROM detail_masuk dm
        JOIN transaksi_masuk tm ON tm.id=dm.transaksi_masuk_id
        JOIN barang b ON b.id=dm.barang_id
        LEFT JOIN satuan s ON s.id=b.satuan_id
        LEFT JOIN supplier sp ON sp.id=tm.supplier_id
        LEFT JOIN users u ON u.id=tm.user_id
        WHERE tm.tanggal BETWEEN ? AND ?
        ORDER BY tm.tanggal DESC
    ");
    $stmt->execute([$dari, $sampai]);
    $data = $stmt->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT tk.no_transaksi, tk.tanggal, tk.tujuan,
               b.nama as barang, b.kode_barang,
               dk.jumlah, s.singkatan as satuan, dk.harga_satuan, dk.subtotal,
               u.nama as user_nama
        FROM detail_keluar dk
        JOIN transaksi_keluar tk ON tk.id=dk.transaksi_keluar_id
        JOIN barang b ON b.id=dk.barang_id
        LEFT JOIN satuan s ON s.id=b.satuan_id
        LEFT JOIN users u ON u.id=tk.user_id
        WHERE tk.tanggal BETWEEN ? AND ?
        ORDER BY tk.tanggal DESC
    ");
    $stmt->execute([$dari, $sampai]);
    $data = $stmt->fetchAll();
}

// ==================== EXPORT CSV ====================
if ($export === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan_'.$tipe.'_'.date('Ymd').'.csv"');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM UTF-8

    if ($tipe === 'stok') {
        fputcsv($out, ['Kode','Nama','Kategori','Satuan','Lokasi','Stok','Harga Beli','Harga Jual','Nilai Stok'], ';');
        foreach ($data as $r) {
            fputcsv($out, [$r['kode_barang'],$r['nama'],$r['kategori'],$r['satuan'],$r['lokasi'],$r['stok'],$r['harga_beli'],$r['harga_jual'],$r['nilai_stok']], ';');
        }
    } elseif ($tipe === 'masuk') {
        fputcsv($out, ['No. Transaksi','Tanggal','Supplier','Barang','Jumlah','Satuan','Harga Satuan','Subtotal','User'], ';');
        foreach ($data as $r) {
            fputcsv($out, [$r['no_transaksi'],$r['tanggal'],$r['supplier'],$r['barang'],$r['jumlah'],$r['satuan'],$r['harga_satuan'],$r['subtotal'],$r['user_nama']], ';');
        }
    } else {
        fputcsv($out, ['No. Transaksi','Tanggal','Tujuan','Barang','Jumlah','Satuan','Harga Satuan','Subtotal','User'], ';');
        foreach ($data as $r) {
            fputcsv($out, [$r['no_transaksi'],$r['tanggal'],$r['tujuan'],$r['barang'],$r['jumlah'],$r['satuan'],$r['harga_satuan'],$r['subtotal'],$r['user_nama']], ';');
        }
    }
    fclose($out);
    exit;
}

// Total nilai
$totalNilai = array_sum(array_column($data, 'subtotal') ?: array_column($data, 'nilai_stok'));

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-1">Laporan Inventaris</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Generate dan ekspor laporan data inventaris</p>
    </div>
    <a href="?tipe=<?= $tipe ?>&dari=<?= $dari ?>&sampai=<?= $sampai ?>&export=csv" class="btn btn-success">
        <i class="bi bi-file-earmark-excel me-1"></i> Export CSV
    </a>
    <button class="btn btn-outline-secondary" onclick="window.print()">
        <i class="bi bi-printer me-1"></i> Print
    </button>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Jenis Laporan</label>
                <select name="tipe" class="form-select">
                    <option value="stok" <?= $tipe==='stok'?'selected':'' ?>>Laporan Stok Barang</option>
                    <option value="masuk" <?= $tipe==='masuk'?'selected':'' ?>>Laporan Stok Masuk</option>
                    <option value="keluar" <?= $tipe==='keluar'?'selected':'' ?>>Laporan Stok Keluar</option>
                </select>
            </div>
            <?php if ($tipe !== 'stok'): ?>
            <div class="col-md-3">
                <label class="form-label">Dari Tanggal</label>
                <input type="date" name="dari" class="form-control" value="<?= $dari ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Sampai Tanggal</label>
                <input type="date" name="sampai" class="form-control" value="<?= $sampai ?>">
            </div>
            <?php endif; ?>
            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#eff6ff; color:#1a56db; margin-bottom:10px;"><i class="bi bi-list-ul"></i></div>
            <div class="stat-value"><?= number_format(count($data)) ?></div>
            <div class="stat-label">Total Record</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#f0fdf4; color:#16a34a; margin-bottom:10px;"><i class="bi bi-currency-dollar"></i></div>
            <div class="stat-value" style="font-size:18px;"><?= formatRupiah($totalNilai) ?></div>
            <div class="stat-label"><?= $tipe==='stok' ? 'Total Nilai Stok' : 'Total Nilai' ?></div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fdf4ff; color:#9333ea; margin-bottom:10px;"><i class="bi bi-calendar-check"></i></div>
            <div class="stat-value" style="font-size:15px;"><?= date('d M Y') ?></div>
            <div class="stat-label">Tanggal Cetak</div>
        </div>
    </div>
</div>

<!-- Tabel Laporan -->
<div class="card">
    <div class="card-header">
        <i class="bi bi-table text-primary"></i>
        <?php
        $titles = ['stok'=>'Laporan Stok Barang', 'masuk'=>'Laporan Stok Masuk', 'keluar'=>'Laporan Stok Keluar'];
        echo $titles[$tipe] ?? 'Laporan';
        ?>
        <?php if ($tipe !== 'stok'): ?>
        <span class="ms-2 text-secondary" style="font-size:12px;"><?= date('d/m/Y', strtotime($dari)) ?> – <?= date('d/m/Y', strtotime($sampai)) ?></span>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($data)): ?>
        <div class="empty-state"><i class="bi bi-inbox"></i><p>Tidak ada data untuk ditampilkan</p></div>
        <?php else: ?>
        <div class="table-responsive">
        <?php if ($tipe === 'stok'): ?>
        <table class="table datatable mb-0">
            <thead><tr><th>#</th><th>Kode</th><th>Nama Barang</th><th>Kategori</th><th>Satuan</th><th>Lokasi</th><th>Stok</th><th>Harga Beli</th><th>Harga Jual</th><th>Nilai Stok</th></tr></thead>
            <tbody>
            <?php foreach ($data as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td class="mono"><?= sanitize($r['kode_barang']) ?></td>
                <td><?= sanitize($r['nama']) ?></td>
                <td><?= sanitize($r['kategori'] ?? '-') ?></td>
                <td><?= sanitize($r['satuan'] ?? '-') ?></td>
                <td><?= sanitize($r['lokasi'] ?? '-') ?></td>
                <td><?= number_format($r['stok']) ?></td>
                <td><?= formatRupiah($r['harga_beli']) ?></td>
                <td><?= formatRupiah($r['harga_jual']) ?></td>
                <td><?= formatRupiah($r['nilai_stok']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php elseif ($tipe === 'masuk'): ?>
        <table class="table datatable mb-0">
            <thead><tr><th>#</th><th>No. Transaksi</th><th>Tanggal</th><th>Supplier</th><th>Barang</th><th>Jumlah</th><th>Satuan</th><th>Harga Satuan</th><th>Subtotal</th><th>User</th></tr></thead>
            <tbody>
            <?php foreach ($data as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td class="mono"><?= sanitize($r['no_transaksi']) ?></td>
                <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                <td><?= sanitize($r['supplier'] ?? '-') ?></td>
                <td><?= sanitize($r['barang']) ?></td>
                <td><?= number_format($r['jumlah']) ?></td>
                <td><?= sanitize($r['satuan'] ?? '-') ?></td>
                <td><?= formatRupiah($r['harga_satuan']) ?></td>
                <td><?= formatRupiah($r['subtotal']) ?></td>
                <td><?= sanitize($r['user_nama'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <table class="table datatable mb-0">
            <thead><tr><th>#</th><th>No. Transaksi</th><th>Tanggal</th><th>Tujuan</th><th>Barang</th><th>Jumlah</th><th>Satuan</th><th>Subtotal</th><th>User</th></tr></thead>
            <tbody>
            <?php foreach ($data as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td class="mono"><?= sanitize($r['no_transaksi']) ?></td>
                <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
                <td><?= sanitize($r['tujuan'] ?? '-') ?></td>
                <td><?= sanitize($r['barang']) ?></td>
                <td><?= number_format($r['jumlah']) ?></td>
                <td><?= sanitize($r['satuan'] ?? '-') ?></td>
                <td><?= formatRupiah($r['subtotal']) ?></td>
                <td><?= sanitize($r['user_nama'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
