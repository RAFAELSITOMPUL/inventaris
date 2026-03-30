<?php
require_once 'includes/config.php';
$pageTitle  = 'Dashboard – ' . APP_NAME;
$activePage = 'dashboard';

// Statistik
$totalBarang   = $pdo->query("SELECT COUNT(*) FROM barang WHERE is_active=1")->fetchColumn();
$stokHabis     = $pdo->query("SELECT COUNT(*) FROM barang WHERE stok=0 AND is_active=1")->fetchColumn();
$stokMenipis   = $pdo->query("SELECT COUNT(*) FROM barang WHERE stok>0 AND stok<=stok_minimum AND stok_minimum>0 AND is_active=1")->fetchColumn();
$totalNilai    = $pdo->query("SELECT SUM(stok*harga_beli) FROM barang WHERE is_active=1")->fetchColumn() ?? 0;

$transaksiHariIni = $pdo->query("SELECT (SELECT COUNT(*) FROM transaksi_masuk WHERE DATE(created_at)=CURDATE()) + (SELECT COUNT(*) FROM transaksi_keluar WHERE DATE(created_at)=CURDATE()) as total")->fetchColumn();

// 5 transaksi terakhir
$recentMasuk = $pdo->query("
    SELECT tm.no_transaksi, tm.tanggal, tm.total_item, tm.total_nilai, u.nama as user_nama, 'masuk' as tipe
    FROM transaksi_masuk tm LEFT JOIN users u ON u.id=tm.user_id
    ORDER BY tm.created_at DESC LIMIT 5
")->fetchAll();

$recentKeluar = $pdo->query("
    SELECT tk.no_transaksi, tk.tanggal, tk.total_item, tk.total_nilai, u.nama as user_nama, 'keluar' as tipe
    FROM transaksi_keluar tk LEFT JOIN users u ON u.id=tk.user_id
    ORDER BY tk.created_at DESC LIMIT 5
")->fetchAll();

// Barang stok menipis
$stokMenipisData = $pdo->query("
    SELECT b.kode_barang, b.nama, b.stok, b.stok_minimum, s.singkatan as satuan, k.nama as kategori
    FROM barang b
    LEFT JOIN satuan s ON s.id=b.satuan_id
    LEFT JOIN kategori k ON k.id=b.kategori_id
    WHERE b.stok <= b.stok_minimum AND b.stok_minimum > 0 AND b.is_active=1
    ORDER BY b.stok ASC LIMIT 8
")->fetchAll();

// Top 5 barang terbanyak keluar bulan ini
$topKeluar = $pdo->query("
    SELECT b.nama, SUM(dk.jumlah) as total_keluar
    FROM detail_keluar dk
    JOIN barang b ON b.id=dk.barang_id
    JOIN transaksi_keluar tk ON tk.id=dk.transaksi_keluar_id
    WHERE MONTH(tk.tanggal)=MONTH(CURDATE()) AND YEAR(tk.tanggal)=YEAR(CURDATE())
    GROUP BY dk.barang_id ORDER BY total_keluar DESC LIMIT 5
")->fetchAll();

require_once 'includes/header.php';
?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#eff6ff; color:#1a56db;"><i class="bi bi-box-seam"></i></div>
            <div class="stat-value"><?= number_format($totalBarang) ?></div>
            <div class="stat-label">Total Jenis Barang</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef2f2; color:#dc2626;"><i class="bi bi-exclamation-triangle"></i></div>
            <div class="stat-value text-danger"><?= number_format($stokHabis) ?></div>
            <div class="stat-label">Stok Habis</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fffbeb; color:#d97706;"><i class="bi bi-bell"></i></div>
            <div class="stat-value text-warning"><?= number_format($stokMenipis) ?></div>
            <div class="stat-label">Stok Menipis</div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#f0fdf4; color:#16a34a;"><i class="bi bi-currency-dollar"></i></div>
            <div class="stat-value" style="font-size:18px;"><?= formatRupiah($totalNilai) ?></div>
            <div class="stat-label">Nilai Total Stok</div>
        </div>
    </div>
</div>

<!-- Alert stok habis -->
<?php if ($stokHabis > 0): ?>
<div class="alert-stok-habis mb-4">
    <i class="bi bi-exclamation-circle-fill text-danger" style="font-size:18px;"></i>
    <span>Terdapat <strong><?= $stokHabis ?> barang</strong> dengan stok habis!
    <a href="pages/notifikasi.php" class="text-danger fw-bold">Lihat Detail →</a></span>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Transaksi Terakhir -->
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history text-primary"></i> Transaksi Terakhir
                <a href="pages/history.php" class="ms-auto text-primary text-decoration-none" style="font-size:13px;">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <?php
                $allRecent = array_merge($recentMasuk, $recentKeluar);
                usort($allRecent, fn($a,$b) => strcmp($b['tanggal'], $a['tanggal']));
                $allRecent = array_slice($allRecent, 0, 8);
                ?>
                <?php if (empty($allRecent)): ?>
                <div class="empty-state"><i class="bi bi-inbox"></i><p>Belum ada transaksi</p></div>
                <?php else: ?>
                <table class="table table-hover mb-0">
                    <thead><tr>
                        <th>No. Transaksi</th><th>Tanggal</th><th>Tipe</th><th>Item</th><th>Nilai</th><th>User</th>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($allRecent as $t): ?>
                    <tr>
                        <td class="mono"><?= sanitize($t['no_transaksi']) ?></td>
                        <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
                        <td>
                            <?php if ($t['tipe'] === 'masuk'): ?>
                            <span class="badge-stok stok-ok"><i class="bi bi-arrow-down me-1"></i>Masuk</span>
                            <?php else: ?>
                            <span class="badge-stok stok-habis"><i class="bi bi-arrow-up me-1"></i>Keluar</span>
                            <?php endif; ?>
                        </td>
                        <td><?= $t['total_item'] ?></td>
                        <td><?= formatRupiah($t['total_nilai']) ?></td>
                        <td><?= sanitize($t['user_nama'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sidebar kanan -->
    <div class="col-lg-4">
        <!-- Stok Menipis -->
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-exclamation-triangle text-warning"></i> Stok Menipis
                <a href="pages/notifikasi.php" class="ms-auto text-primary text-decoration-none" style="font-size:13px;">Semua</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($stokMenipisData)): ?>
                <div class="empty-state" style="padding:24px;"><i class="bi bi-check-circle" style="font-size:32px; color:#16a34a;"></i><p>Semua stok aman!</p></div>
                <?php else: ?>
                <?php foreach ($stokMenipisData as $b): ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom" style="font-size:13px;">
                    <div class="flex-grow-1">
                        <div class="fw-600"><?= sanitize($b['nama']) ?></div>
                        <div style="color:var(--text-secondary); font-size:12px;"><?= sanitize($b['kategori'] ?? '-') ?></div>
                    </div>
                    <div class="text-end">
                        <?php if ($b['stok'] == 0): ?>
                        <span class="badge-stok stok-habis">Habis</span>
                        <?php else: ?>
                        <span class="badge-stok stok-low"><?= $b['stok'] ?> <?= sanitize($b['satuan'] ?? '') ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top keluar bulan ini -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-arrow-up-circle text-danger"></i> Top Keluar Bulan Ini
            </div>
            <div class="card-body p-0">
                <?php if (empty($topKeluar)): ?>
                <div class="empty-state" style="padding:24px;"><i class="bi bi-inbox" style="font-size:32px;"></i><p>Belum ada data</p></div>
                <?php else: ?>
                <?php foreach ($topKeluar as $i => $b): ?>
                <div class="d-flex align-items-center px-3 py-2 border-bottom" style="font-size:13px;">
                    <span class="me-2 fw-bold" style="color:var(--text-secondary); width:20px;"><?= $i+1 ?>.</span>
                    <div class="flex-grow-1"><?= sanitize($b['nama']) ?></div>
                    <span class="fw-bold"><?= number_format($b['total_keluar']) ?></span>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
