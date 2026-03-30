<?php
require_once '../includes/config.php';
$pageTitle  = 'Import Excel';
$activePage = 'import';

// Handle import
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file_excel'])) {
    // Note: Requires PhpSpreadsheet -> composer require phpoffice/phpspreadsheet
    // Fallback: CSV import tanpa library
    $tipe = $_POST['tipe'] ?? 'barang';
    $file = $_FILES['file_excel'];
    $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if ($ext === 'csv') {
        $handle = fopen($file['tmp_name'], 'r');
        $header = fgetcsv($handle, 0, ';'); // skip header row
        $berhasil = 0; $gagal = 0; $errors = [];

        if ($tipe === 'barang') {
            while (($row = fgetcsv($handle, 0, ';')) !== false) {
                if (count($row) < 3) continue;
                try {
                    $kode = sanitize($row[0] ?? '');
                    $nama = sanitize($row[1] ?? '');
                    if (!$nama) { $gagal++; continue; }
                    if (!$kode) $kode = generateKode('BRG', $pdo, 'barang', 'kode_barang');
                    $harga_beli = (float)($row[2] ?? 0);
                    $harga_jual = (float)($row[3] ?? 0);
                    $stok_min   = (int)($row[4] ?? 0);

                    $stmt = $pdo->prepare("INSERT IGNORE INTO barang (kode_barang, nama, harga_beli, harga_jual, stok_minimum, created_by) VALUES (?,?,?,?,?,?)");
                    $stmt->execute([$kode, $nama, $harga_beli, $harga_jual, $stok_min, $_SESSION['user_id']]);
                    $berhasil++;
                } catch (Exception $e) {
                    $gagal++; $errors[] = $e->getMessage();
                }
            }
        }
        fclose($handle);

        $_SESSION['import_result'] = ['berhasil' => $berhasil, 'gagal' => $gagal, 'errors' => $errors];
        header('Location: import.php');
        exit;
    }
}

$importResult = $_SESSION['import_result'] ?? null;
unset($_SESSION['import_result']);

// ── Download template CSV harus SEBELUM header.php ──
if (isset($_GET['download'])) {
    $tipe = $_GET['download'];
    $templates = [
        'barang'   => "Kode Barang;Nama Barang;Harga Beli;Harga Jual;Stok Minimum\n",
        'kategori' => "Kode Kategori;Nama Kategori;Deskripsi\n",
        'supplier' => "Kode Supplier;Nama Supplier;Telepon;Email;Alamat\n",
    ];
    if (isset($templates[$tipe])) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="template_' . $tipe . '.csv"');
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo chr(0xEF) . chr(0xBB) . chr(0xBF); // BOM UTF-8
        echo $templates[$tipe];
        exit;
    }
}

require_once '../includes/header.php';
?>

<div class="mb-4">
    <h5 class="fw-800 mb-1">Import Data dari Excel</h5>
    <p class="text-secondary" style="font-size:13px;">Upload file Excel/CSV untuk import data massal</p>
</div>

<?php if ($importResult): ?>
<div class="alert <?= $importResult['berhasil'] > 0 ? 'alert-success' : 'alert-danger' ?> mb-4">
    <strong>Hasil Import:</strong>
    <?= $importResult['berhasil'] ?> data berhasil, <?= $importResult['gagal'] ?> gagal.
    <?php if (!empty($importResult['errors'])): ?>
    <ul class="mt-2 mb-0">
        <?php foreach (array_slice($importResult['errors'], 0, 5) as $e): ?>
        <li><?= sanitize($e) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Upload Form -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-upload text-primary"></i> Upload File</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Tipe Data</label>
                        <select name="tipe" class="form-select">
                            <option value="barang">Data Barang</option>
                            <option value="kategori">Kategori</option>
                            <option value="supplier">Supplier</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">File Excel / CSV</label>
                        <input type="file" name="file_excel" class="form-control" accept=".csv,.xlsx,.xls" required>
                        <div class="form-text">Maks. 5MB. Format CSV dengan pemisah titik koma (;)</div>
                    </div>

                    <!-- Drop zone -->
                    <div id="dropZone" style="border:2px dashed #d1d5db; border-radius:10px; padding:32px; text-align:center; color:var(--text-secondary); font-size:13px; margin-bottom:16px; cursor:pointer;" onclick="document.querySelector('[name=file_excel]').click()">
                        <i class="bi bi-file-earmark-excel" style="font-size:32px; color:#16a34a; display:block; margin-bottom:8px;"></i>
                        Klik atau drag file ke sini
                        <div id="namaFile" class="mt-1 fw-bold text-primary"></div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-cloud-upload me-1"></i> Import Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Template Download -->
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><i class="bi bi-file-earmark-arrow-down text-success"></i> Download Template</div>
            <div class="card-body">
                <p style="font-size:13.5px; color:var(--text-secondary);">
                    Download template CSV sesuai format yang dibutuhkan sistem. Isi data sesuai kolom yang tersedia, lalu upload kembali.
                </p>

                <div class="d-grid gap-2">
                    <a href="?download=barang" class="btn btn-outline-success">
                        <i class="bi bi-file-earmark-excel me-2"></i> Template Barang (CSV)
                    </a>
                    <a href="?download=kategori" class="btn btn-outline-primary">
                        <i class="bi bi-file-earmark-excel me-2"></i> Template Kategori (CSV)
                    </a>
                    <a href="?download=supplier" class="btn btn-outline-info">
                        <i class="bi bi-file-earmark-excel me-2"></i> Template Supplier (CSV)
                    </a>
                </div>

                <div class="mt-4">
                    <div class="fw-bold mb-2" style="font-size:13px;">Format Kolom Barang:</div>
                    <table class="table table-sm" style="font-size:12px;">
                        <tr><th>Kolom</th><th>Keterangan</th><th>Wajib</th></tr>
                        <tr><td class="mono">A</td><td>Kode Barang</td><td>—</td></tr>
                        <tr><td class="mono">B</td><td>Nama Barang</td><td><span class="text-danger">✓</span></td></tr>
                        <tr><td class="mono">C</td><td>Harga Beli</td><td>—</td></tr>
                        <tr><td class="mono">D</td><td>Harga Jual</td><td>—</td></tr>
                        <tr><td class="mono">E</td><td>Stok Minimum</td><td>—</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>


<script>
document.querySelector('[name=file_excel]').addEventListener('change', function() {
    document.getElementById('namaFile').textContent = this.files[0]?.name || '';
});
</script>

<?php require_once '../includes/footer.php'; ?>
