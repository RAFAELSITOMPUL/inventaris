<?php
require_once '../includes/config.php';
$pageTitle  = 'Notifikasi Stok';
$activePage = 'notifikasi';

$stokHabis = $pdo->query("
    SELECT b.*, k.nama as kategori, s.singkatan as satuan, sp.nama as supplier, sp.telepon as supplier_telp
    FROM barang b
    LEFT JOIN kategori k ON k.id = b.kategori_id
    LEFT JOIN satuan s   ON s.id = b.satuan_id
    LEFT JOIN supplier sp ON sp.id = b.supplier_id
    WHERE b.stok = 0 AND b.is_active = 1
    ORDER BY b.nama
")->fetchAll();

$stokMenipis = $pdo->query("
    SELECT b.*, k.nama as kategori, s.singkatan as satuan, sp.nama as supplier, sp.telepon as supplier_telp
    FROM barang b
    LEFT JOIN kategori k ON k.id = b.kategori_id
    LEFT JOIN satuan s   ON s.id = b.satuan_id
    LEFT JOIN supplier sp ON sp.id = b.supplier_id
    WHERE b.stok > 0 AND b.stok <= b.stok_minimum AND b.stok_minimum > 0 AND b.is_active = 1
    ORDER BY (b.stok / b.stok_minimum) ASC
")->fetchAll();

$stokAman    = $pdo->query("SELECT COUNT(*) FROM barang WHERE stok > stok_minimum AND is_active=1")->fetchColumn();
$totalBarang = $pdo->query("SELECT COUNT(*) FROM barang WHERE is_active=1")->fetchColumn();

// ── Export CSV harus SEBELUM header.php (sebelum ada output HTML) ──
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $semua = array_merge(
        array_map(fn($r) => array_merge($r, ['status' => 'HABIS']),   $stokHabis),
        array_map(fn($r) => array_merge($r, ['status' => 'MENIPIS']), $stokMenipis)
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="notifikasi_stok_' . date('Ymd') . '.csv"');
    header('Cache-Control: no-cache, no-store, must-revalidate');
    $out = fopen('php://output', 'w');
    fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // BOM UTF-8
    fputcsv($out, ['Status','Kode Barang','Nama Barang','Kategori','Stok Saat Ini','Stok Minimum','Kekurangan','Satuan','Supplier'], ';');
    foreach ($semua as $r) {
        fputcsv($out, [
            $r['status'],
            $r['kode_barang'],
            $r['nama'],
            $r['kategori'] ?? '-',
            $r['stok'],
            $r['stok_minimum'],
            max(0, $r['stok_minimum'] - $r['stok']),
            $r['satuan'] ?? '-',
            $r['supplier'] ?? '-',
        ], ';');
    }
    fclose($out);
    exit;
}

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-0">Notifikasi Stok</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Pantau barang yang membutuhkan segera di-restock</p>
    </div>
    <a href="stok_masuk.php" class="btn btn-success">
        <i class="bi bi-arrow-down-circle me-1"></i> Input Stok Masuk
    </a>
    <a href="?export=csv" class="btn btn-outline-secondary">
        <i class="bi bi-download me-1"></i> Export
    </a>
</div>




<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#fef2f2;color:#dc2626;margin-bottom:10px;"><i class="bi bi-x-circle-fill"></i></div>
            <div class="stat-value text-danger"><?= count($stokHabis) ?></div>
            <div class="stat-label">Stok Habis</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#fffbeb;color:#d97706;margin-bottom:10px;"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div class="stat-value text-warning"><?= count($stokMenipis) ?></div>
            <div class="stat-label">Stok Menipis</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#f0fdf4;color:#16a34a;margin-bottom:10px;"><i class="bi bi-check-circle-fill"></i></div>
            <div class="stat-value text-success"><?= $stokAman ?></div>
            <div class="stat-label">Stok Aman</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card text-center">
            <div class="stat-icon mx-auto" style="background:#eff6ff;color:#1a56db;margin-bottom:10px;"><i class="bi bi-boxes"></i></div>
            <div class="stat-value"><?= $totalBarang ?></div>
            <div class="stat-label">Total Barang</div>
        </div>
    </div>
</div>

<?php if (count($stokHabis) === 0 && count($stokMenipis) === 0): ?>
<!-- Semua aman -->
<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-shield-check" style="font-size:56px; color:#16a34a; display:block; margin-bottom:16px;"></i>
        <h5 class="fw-bold text-success mb-2">Semua Stok Dalam Kondisi Aman!</h5>
        <p class="text-secondary mb-0">Tidak ada barang yang stoknya habis atau menipis saat ini.</p>
    </div>
</div>

<?php else: ?>

<!-- ===== STOK HABIS ===== -->
<?php if (!empty($stokHabis)): ?>
<div class="card mb-4" style="border-color:#fecaca;">
    <div class="card-header" style="background:#fef2f2; border-bottom-color:#fecaca;">
        <i class="bi bi-x-circle-fill text-danger me-1"></i>
        <span class="text-danger fw-bold">STOK HABIS</span>
        <span class="badge bg-danger ms-2"><?= count($stokHabis) ?> barang</span>
        <span class="ms-auto text-secondary" style="font-size:12px; font-weight:400;">Segera lakukan restock!</span>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="40">#</th>
                    <th>Barang</th>
                    <th width="110">Kategori</th>
                    <th width="90">Stok</th>
                    <th width="90">Min. Stok</th>
                    <th width="100">Harga Beli</th>
                    <th>Supplier</th>
                    <th width="120">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($stokHabis as $i => $b): ?>
            <tr style="background:<?= $i % 2 === 0 ? '#fff' : '#fffafa' ?>;">
                <td><?= $i+1 ?></td>
                <td>
                    <div class="fw-600"><?= sanitize($b['nama']) ?></div>
                    <div class="mono" style="font-size:11px;color:var(--text-secondary);"><?= sanitize($b['kode_barang']) ?></div>
                </td>
                <td><span class="badge bg-secondary bg-opacity-15 text-secondary"><?= sanitize($b['kategori'] ?? '–') ?></span></td>
                <td><span class="badge-stok stok-habis fw-bold">0 – HABIS</span></td>
                <td><?= $b['stok_minimum'] ?: '–' ?> <?= sanitize($b['satuan'] ?? '') ?></td>
                <td><?= formatRupiah($b['harga_beli']) ?></td>
                <td>
                    <?php if ($b['supplier']): ?>
                    <div style="font-size:13px;"><?= sanitize($b['supplier']) ?></div>
                    <?php if ($b['supplier_telp']): ?>
                    <div style="font-size:11px;color:var(--text-secondary);"><i class="bi bi-telephone me-1"></i><?= sanitize($b['supplier_telp']) ?></div>
                    <?php endif; ?>
                    <?php else: ?><span class="text-secondary">–</span><?php endif; ?>
                </td>
                <td>
                    <a href="stok_masuk.php" class="btn btn-sm btn-success">
                        <i class="bi bi-arrow-down-circle me-1"></i>Restock
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ===== STOK MENIPIS ===== -->
<?php if (!empty($stokMenipis)): ?>
<div class="card" style="border-color:#fde68a;">
    <div class="card-header" style="background:#fffbeb; border-bottom-color:#fde68a;">
        <i class="bi bi-exclamation-triangle-fill text-warning me-1"></i>
        <span style="color:#92400e;" class="fw-bold">STOK MENIPIS</span>
        <span class="badge bg-warning text-dark ms-2"><?= count($stokMenipis) ?> barang</span>
        <span class="ms-auto text-secondary" style="font-size:12px; font-weight:400;">Stok di bawah atau sama dengan batas minimum</span>
    </div>
    <div class="card-body p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th width="40">#</th>
                    <th>Barang</th>
                    <th width="110">Kategori</th>
                    <th width="90">Stok</th>
                    <th width="90">Min. Stok</th>
                    <th width="130">Level Stok</th>
                    <th width="100">Kekurangan</th>
                    <th>Supplier</th>
                    <th width="120">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($stokMenipis as $i => $b):
                $persen     = $b['stok_minimum'] > 0 ? round(($b['stok'] / $b['stok_minimum']) * 100) : 100;
                $kekurangan = max(0, $b['stok_minimum'] - $b['stok']);
                $barColor   = $persen <= 30 ? '#dc2626' : ($persen <= 60 ? '#d97706' : '#ca8a04');
            ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td>
                    <div class="fw-600"><?= sanitize($b['nama']) ?></div>
                    <div class="mono" style="font-size:11px;color:var(--text-secondary);"><?= sanitize($b['kode_barang']) ?></div>
                </td>
                <td><span class="badge bg-secondary bg-opacity-15 text-secondary"><?= sanitize($b['kategori'] ?? '–') ?></span></td>
                <td>
                    <span class="badge-stok stok-low fw-bold">
                        <?= $b['stok'] ?> <?= sanitize($b['satuan'] ?? '') ?>
                    </span>
                </td>
                <td><?= $b['stok_minimum'] ?> <?= sanitize($b['satuan'] ?? '') ?></td>
                <td>
                    <!-- Progress bar stok -->
                    <div style="font-size:11px; color:<?= $barColor ?>; font-weight:700; margin-bottom:3px;"><?= $persen ?>% dari minimum</div>
                    <div style="height:8px; background:#f3f4f6; border-radius:99px; overflow:hidden;">
                        <div style="width:<?= min($persen,100) ?>%; height:100%; background:<?= $barColor ?>; border-radius:99px; transition:width .3s;"></div>
                    </div>
                </td>
                <td>
                    <span class="text-danger fw-bold">
                        <?= $kekurangan ?> <?= sanitize($b['satuan'] ?? '') ?>
                    </span>
                </td>
                <td>
                    <?php if ($b['supplier']): ?>
                    <div style="font-size:13px;"><?= sanitize($b['supplier']) ?></div>
                    <?php if ($b['supplier_telp']): ?>
                    <div style="font-size:11px;color:var(--text-secondary);"><i class="bi bi-telephone me-1"></i><?= sanitize($b['supplier_telp']) ?></div>
                    <?php endif; ?>
                    <?php else: ?><span class="text-secondary">–</span><?php endif; ?>
                </td>
                <td>
                    <a href="stok_masuk.php" class="btn btn-sm btn-warning text-dark">
                        <i class="bi bi-arrow-down-circle me-1"></i>Restock
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php endif; ?>

<script>
// Auto refresh setiap 5 menit
setTimeout(() => location.reload(), 5 * 60 * 1000);
</script>

<?php require_once '../includes/footer.php'; ?>
