<?php
// api/transaksi.php - handles JSON body requests for stok masuk/keluar
require_once '../includes/config.php';
requireLogin();

header('Content-Type: application/json');

$raw    = file_get_contents('php://input');
$data   = json_decode($raw, true);
$action = $data['action'] ?? $_POST['action'] ?? '';

if (!$action) jsonResponse(['success' => false, 'message' => 'Action tidak valid']);

// =================== DETAIL TRANSAKSI ===================
if ($action === 'detail') {
    $id   = (int)($data['id'] ?? 0);
    $tipe = $data['tipe'] ?? 'masuk';

    if ($tipe === 'masuk') {
        $header = $pdo->prepare("SELECT tm.*, sp.nama as supplier, u.nama as user_nama FROM transaksi_masuk tm LEFT JOIN supplier sp ON sp.id=tm.supplier_id LEFT JOIN users u ON u.id=tm.user_id WHERE tm.id=?");
        $header->execute([$id]);
        $h = $header->fetch();

        $detail = $pdo->prepare("SELECT dm.*, b.nama as barang, b.kode_barang, s.singkatan as satuan FROM detail_masuk dm JOIN barang b ON b.id=dm.barang_id LEFT JOIN satuan s ON s.id=b.satuan_id WHERE dm.transaksi_masuk_id=?");
        $detail->execute([$id]);
        $d = $detail->fetchAll();
    } else {
        $header = $pdo->prepare("SELECT tk.*, u.nama as user_nama FROM transaksi_keluar tk LEFT JOIN users u ON u.id=tk.user_id WHERE tk.id=?");
        $header->execute([$id]);
        $h = $header->fetch();

        $detail = $pdo->prepare("SELECT dk.*, b.nama as barang, b.kode_barang, s.singkatan as satuan FROM detail_keluar dk JOIN barang b ON b.id=dk.barang_id LEFT JOIN satuan s ON s.id=b.satuan_id WHERE dk.transaksi_keluar_id=?");
        $detail->execute([$id]);
        $d = $detail->fetchAll();
    }

    jsonResponse(['success' => true, 'header' => $h, 'detail' => $d]);
}

// =================== SEARCH BARANG ===================
if ($action === 'search_barang') {
    $q = '%' . sanitize($data['q'] ?? '') . '%';
    $stmt = $pdo->prepare("
        SELECT b.id, b.kode_barang, b.barcode, b.nama, b.stok, b.harga_beli, b.harga_jual, s.singkatan as satuan
        FROM barang b
        LEFT JOIN satuan s ON s.id=b.satuan_id
        WHERE b.is_active=1 AND (b.nama LIKE ? OR b.kode_barang LIKE ? OR b.barcode LIKE ?)
        LIMIT 20
    ");
    $stmt->execute([$q, $q, $q]);
    jsonResponse($stmt->fetchAll());
}

// =================== DASHBOARD CHART DATA ===================
if ($action === 'chart_data') {
    $bulan = [];
    for ($i = 5; $i >= 0; $i--) {
        $m   = date('Y-m', strtotime("-$i months"));
        $lbl = date('M Y', strtotime("-$i months"));

        $masuk = $pdo->prepare("SELECT COALESCE(SUM(total_nilai),0) FROM transaksi_masuk WHERE DATE_FORMAT(tanggal,'%Y-%m')=?");
        $masuk->execute([$m]);
        $keluar = $pdo->prepare("SELECT COALESCE(SUM(total_nilai),0) FROM transaksi_keluar WHERE DATE_FORMAT(tanggal,'%Y-%m')=?");
        $keluar->execute([$m]);

        $bulan[] = [
            'label'  => $lbl,
            'masuk'  => (float)$masuk->fetchColumn(),
            'keluar' => (float)$keluar->fetchColumn(),
        ];
    }
    jsonResponse(['success' => true, 'data' => $bulan]);
}

jsonResponse(['success' => false, 'message' => 'Action tidak dikenal']);
