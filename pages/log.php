<?php
require_once '../includes/config.php';
$pageTitle  = 'Activity Log';
$activePage = 'log';
if (!hasRole('admin')) { header('Location: ../index.php'); exit; }

$logs = $pdo->query("
    SELECT al.*, u.nama as user_nama, u.username
    FROM activity_log al
    LEFT JOIN users u ON u.id=al.user_id
    ORDER BY al.created_at DESC
    LIMIT 500
")->fetchAll();

require_once '../includes/header.php';
?>
<div class="mb-4">
    <h5 class="fw-800 mb-1">Activity Log</h5>
    <p class="text-secondary mb-0" style="font-size:13px;">Riwayat semua aktivitas pengguna dalam sistem</p>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0" style="font-size:13px;">
            <thead><tr><th>#</th><th>Waktu</th><th>User</th><th>Aksi</th><th>Tabel</th><th>Record ID</th><th>IP Address</th></tr></thead>
            <tbody>
            <?php foreach ($logs as $i => $log): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= date('d/m/Y H:i:s', strtotime($log['created_at'])) ?></td>
                <td>
                    <div class="fw-600"><?= sanitize($log['user_nama'] ?? 'System') ?></div>
                    <div class="mono" style="font-size:11px; color:var(--text-secondary);"><?= sanitize($log['username'] ?? '') ?></div>
                </td>
                <td>
                    <?php
                    $aksiColor = [
                        'LOGIN'         => 'bg-primary',
                        'TAMBAH_BARANG' => 'bg-success',
                        'EDIT_BARANG'   => 'bg-warning text-dark',
                        'HAPUS_BARANG'  => 'bg-danger',
                        'STOK_MASUK'    => 'bg-info',
                        'STOK_KELUAR'   => 'bg-danger',
                    ];
                    $color = $aksiColor[$log['aksi']] ?? 'bg-secondary';
                    ?>
                    <span class="badge <?= $color ?>"><?= sanitize($log['aksi']) ?></span>
                </td>
                <td class="mono"><?= sanitize($log['tabel'] ?? '-') ?></td>
                <td><?= $log['record_id'] ?? '-' ?></td>
                <td class="mono" style="font-size:11px;"><?= sanitize($log['ip_address'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
