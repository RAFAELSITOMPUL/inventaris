<?php
require_once '../includes/config.php';
$pageTitle = 'History Transaksi'; $activePage = 'history';

$masuk = $pdo->query("
    SELECT tm.id, tm.no_transaksi, tm.tanggal, tm.total_item, tm.total_nilai, tm.keterangan,
           sp.nama as supplier, u.nama as user_nama, 'masuk' as tipe,
           tm.created_at
    FROM transaksi_masuk tm
    LEFT JOIN supplier sp ON sp.id=tm.supplier_id
    LEFT JOIN users u ON u.id=tm.user_id
")->fetchAll();

$keluar = $pdo->query("
    SELECT tk.id, tk.no_transaksi, tk.tanggal, tk.total_item, tk.total_nilai, tk.keterangan,
           tk.tujuan as supplier, u.nama as user_nama, 'keluar' as tipe,
           tk.created_at
    FROM transaksi_keluar tk
    LEFT JOIN users u ON u.id=tk.user_id
")->fetchAll();

$all = array_merge($masuk, $keluar);
usort($all, fn($a,$b) => strcmp($b['created_at'], $a['created_at']));

require_once '../includes/header.php';
?>
<div class="mb-4"><h5 class="fw-800 mb-1">History Transaksi</h5><p class="text-secondary mb-0" style="font-size:13px;">Riwayat semua transaksi stok masuk dan keluar</p></div>

<div class="card">
    <div class="card-body p-0">
        <table id="tblHistory" class="table datatable mb-0">
            <thead><tr><th>#</th><th>No. Transaksi</th><th>Tanggal</th><th>Tipe</th><th>Supplier/Tujuan</th><th>Total Item</th><th>Total Nilai</th><th>Keterangan</th><th>User</th><th>Waktu</th></tr></thead>
            <tbody>
            <?php foreach($all as $i=>$t):?>
            <tr>
                <td><?=$i+1?></td>
                <td class="mono"><?=sanitize($t['no_transaksi'])?></td>
                <td><?=date('d/m/Y',strtotime($t['tanggal']))?></td>
                <td><?php if($t['tipe']==='masuk'):?><span class="badge-stok stok-ok"><i class="bi bi-arrow-down me-1"></i>Masuk</span><?php else:?><span class="badge-stok stok-habis"><i class="bi bi-arrow-up me-1"></i>Keluar</span><?php endif;?></td>
                <td><?=sanitize($t['supplier']??'-')?></td>
                <td><?=number_format($t['total_item'])?></td>
                <td><?=formatRupiah($t['total_nilai'])?></td>
                <td><?=sanitize($t['keterangan']??'-')?></td>
                <td><?=sanitize($t['user_nama']??'-')?></td>
                <td style="font-size:12px;"><?=date('d/m/Y H:i',strtotime($t['created_at']))?></td>
            </tr>
            <?php endforeach;?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
