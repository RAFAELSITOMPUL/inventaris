<?php
require_once '../includes/config.php';
$pageTitle  = 'Stok Keluar';
$activePage = 'keluar';

// Handle simpan transaksi keluar (JSON body)
$rawInput = file_get_contents('php://input');
$isJson   = !empty($rawInput) && $_SERVER['CONTENT_TYPE'] ?? '' !== '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postData = json_decode($rawInput, true);
    if (!$postData) $postData = $_POST;
    $action = $postData['action'] ?? '';

    if ($action === 'simpan') {
        $tanggal    = $postData['tanggal'] ?? date('Y-m-d');
        $tujuan     = sanitize($postData['tujuan'] ?? '');
        $keterangan = sanitize($postData['keterangan'] ?? '');
        $items      = $postData['items'] ?? [];

        if (empty($items)) jsonResponse(['success' => false, 'message' => 'Tambahkan minimal 1 barang!']);

        try {
            $pdo->beginTransaction();

            $noTransaksi = generateNoTransaksi($pdo, 'TK');
            $totalItem   = 0;
            $totalNilai  = 0;

            $stmt = $pdo->prepare("INSERT INTO transaksi_keluar (no_transaksi, tanggal, tujuan, keterangan, user_id) VALUES (?,?,?,?,?)");
            $stmt->execute([$noTransaksi, $tanggal, $tujuan, $keterangan, $_SESSION['user_id']]);
            $keluarId = $pdo->lastInsertId();

            $stmtDetail  = $pdo->prepare("INSERT INTO detail_keluar (transaksi_keluar_id, barang_id, jumlah, harga_satuan, subtotal) VALUES (?,?,?,?,?)");
            $stmtStok    = $pdo->prepare("UPDATE barang SET stok = stok - ? WHERE id = ? AND stok >= ?");
            $stmtCekStok = $pdo->prepare("SELECT stok, nama FROM barang WHERE id = ?");

            foreach ($items as $item) {
                $bId   = (int)$item['barang_id'];
                $jml   = (int)$item['jumlah'];
                $harga = (float)$item['harga_satuan'];
                $sub   = $jml * $harga;

                // Cek stok mencukupi
                $stmtCekStok->execute([$bId]);
                $cek = $stmtCekStok->fetch();
                if (!$cek || $cek['stok'] < $jml) {
                    $pdo->rollBack();
                    jsonResponse(['success' => false, 'message' => 'Stok ' . ($cek['nama'] ?? 'barang') . ' tidak mencukupi! (stok: ' . ($cek['stok'] ?? 0) . ')']);
                }

                $stmtDetail->execute([$keluarId, $bId, $jml, $harga, $sub]);
                $stmtStok->execute([$jml, $bId, $jml]);
                $totalItem  += $jml;
                $totalNilai += $sub;
            }

            $pdo->prepare("UPDATE transaksi_keluar SET total_item=?, total_nilai=? WHERE id=?")->execute([$totalItem, $totalNilai, $keluarId]);
            $pdo->commit();
            logActivity($pdo, 'STOK_KELUAR', 'transaksi_keluar', $keluarId);
            jsonResponse(['success' => true, 'message' => 'Transaksi stok keluar berhasil disimpan!', 'no_transaksi' => $noTransaksi]);
        } catch (Exception $e) {
            $pdo->rollBack();
            jsonResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // Cek stok barang
    if ($action === 'cek_stok') {
        $bId  = (int)($postData['barang_id'] ?? 0);
        $stmt = $pdo->prepare("SELECT b.stok, b.harga_jual, s.singkatan as satuan FROM barang b LEFT JOIN satuan s ON s.id=b.satuan_id WHERE b.id=?");
        $stmt->execute([$bId]);
        jsonResponse($stmt->fetch());
    }
}

// Daftar transaksi keluar
$transaksis = $pdo->query("
    SELECT tk.*, u.nama as user_nama
    FROM transaksi_keluar tk
    LEFT JOIN users u ON u.id=tk.user_id
    ORDER BY tk.created_at DESC
")->fetchAll();

$barangs = $pdo->query("
    SELECT b.id, b.kode_barang, b.nama, b.stok, b.harga_jual, s.singkatan as satuan
    FROM barang b
    LEFT JOIN satuan s ON s.id=b.satuan_id
    WHERE b.is_active=1 AND b.stok > 0
    ORDER BY b.nama
")->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="mb-0 fw-800">Stok Keluar</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Pencatatan barang keluar dari gudang</p>
    </div>
    <?php if (hasRole(['admin', 'gudang'])): ?>
    <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalKeluar">
        <i class="bi bi-plus-lg me-1"></i> Transaksi Keluar
    </button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0">
            <thead><tr><th>#</th><th>No. Transaksi</th><th>Tanggal</th><th>Tujuan</th><th>Total Item</th><th>Total Nilai</th><th>Keterangan</th><th>User</th></tr></thead>
            <tbody>
            <?php foreach ($transaksis as $i => $t): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td class="mono"><?= sanitize($t['no_transaksi']) ?></td>
                <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
                <td><?= sanitize($t['tujuan'] ?? '-') ?></td>
                <td><?= number_format($t['total_item']) ?></td>
                <td><?= formatRupiah($t['total_nilai']) ?></td>
                <td><?= sanitize($t['keterangan'] ?? '-') ?></td>
                <td><?= sanitize($t['user_nama'] ?? '-') ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Input Stok Keluar -->
<div class="modal fade" id="modalKeluar" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-arrow-up-circle-fill text-danger me-2"></i>Input Stok Keluar</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-4">
          <div class="col-md-3">
            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
            <input type="date" id="tglKeluar" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Tujuan / Penerima</label>
            <input type="text" id="tujuanKeluar" class="form-control" placeholder="Departemen, nama, dll.">
          </div>
          <div class="col-md-5">
            <label class="form-label">Keterangan</label>
            <input type="text" id="keteranganKeluar" class="form-control" placeholder="Opsional">
          </div>
        </div>

        <div class="card mb-3">
          <div class="card-body">
            <div class="row g-2 align-items-end">
              <div class="col-md-6">
                <label class="form-label">Pilih Barang</label>
                <select id="pilihanBarangK" class="form-select select2">
                  <option value="">– Pilih Barang (hanya yg punya stok) –</option>
                  <?php foreach ($barangs as $b): ?>
                  <option value="<?= $b['id'] ?>"
                    data-harga="<?= $b['harga_jual'] ?>"
                    data-satuan="<?= sanitize($b['satuan'] ?? '') ?>"
                    data-stok="<?= $b['stok'] ?>">
                    [<?= sanitize($b['kode_barang']) ?>] <?= sanitize($b['nama']) ?> (stok: <?= $b['stok'] ?>)
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Jumlah</label>
                <input type="number" id="jumlahItemK" class="form-control" value="1" min="1">
                <div id="infostok" class="form-text text-primary"></div>
              </div>
              <div class="col-md-2">
                <label class="form-label">Harga Satuan</label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" id="hargaItemK" class="form-control" value="0">
                </div>
              </div>
              <div class="col-md-2">
                <button class="btn btn-danger w-100" onclick="tambahItemKeluar()"><i class="bi bi-plus-lg"></i> Tambah</button>
              </div>
            </div>
          </div>
        </div>

        <table class="table">
          <thead><tr><th>Barang</th><th>Jumlah</th><th>Satuan</th><th>Harga Satuan</th><th>Subtotal</th><th></th></tr></thead>
          <tbody id="bodyItemKeluar"><tr><td colspan="6" class="text-center text-secondary py-3">Belum ada item</td></tr></tbody>
          <tfoot><tr><td colspan="4" class="text-end fw-bold">Total:</td><td id="totalKeluar" class="fw-bold">Rp 0</td><td></td></tr></tfoot>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-danger" onclick="simpanKeluar()"><i class="bi bi-save me-1"></i>Simpan Transaksi</button>
      </div>
    </div>
  </div>
</div>

<script>
let itemsKeluar = [];

$('#pilihanBarangK').on('change', function() {
    const opt = $(this).find('option:selected');
    document.getElementById('hargaItemK').value  = opt.data('harga') || 0;
    document.getElementById('jumlahItemK').value = 1;
    const stok = opt.data('stok');
    document.getElementById('infostok').textContent = stok ? 'Stok tersedia: ' + stok + ' ' + (opt.data('satuan')||'') : '';
});

function tambahItemKeluar() {
    const sel    = document.getElementById('pilihanBarangK');
    const opt    = sel.options[sel.selectedIndex];
    const bId    = sel.value;
    const bNama  = opt.text.replace(/\s*\(stok:.*\)$/, '').replace(/^\[.*?\] /, '');
    const jumlah = parseInt(document.getElementById('jumlahItemK').value) || 1;
    const harga  = parseFloat(document.getElementById('hargaItemK').value) || 0;
    const satuan = $(sel).find('option:selected').data('satuan') || '';
    const stok   = parseInt($(sel).find('option:selected').data('stok')) || 0;

    if (!bId) { showToast('Pilih barang terlebih dahulu!', 'warning'); return; }
    if (jumlah > stok) { showToast('Jumlah melebihi stok tersedia (' + stok + ')!', 'error'); return; }

    const existing = itemsKeluar.findIndex(i => i.barang_id === bId);
    if (existing >= 0) {
        if ((itemsKeluar[existing].jumlah + jumlah) > stok) { showToast('Total jumlah melebihi stok!', 'error'); return; }
        itemsKeluar[existing].jumlah += jumlah;
    } else {
        itemsKeluar.push({ barang_id: bId, nama: bNama, jumlah, harga_satuan: harga, satuan, stok_max: stok });
    }
    renderItemKeluar();
}

function renderItemKeluar() {
    const tbody = document.getElementById('bodyItemKeluar');
    if (!itemsKeluar.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-3">Belum ada item</td></tr>';
        document.getElementById('totalKeluar').textContent = 'Rp 0';
        return;
    }
    let total = 0;
    tbody.innerHTML = itemsKeluar.map((it, i) => {
        const sub = it.jumlah * it.harga_satuan;
        total += sub;
        return `<tr>
            <td>${it.nama}</td>
            <td><input type="number" class="form-control form-control-sm" style="width:80px;" value="${it.jumlah}" max="${it.stok_max}" onchange="ubahJumlahKeluar(${i}, this.value)" min="1"></td>
            <td>${it.satuan}</td>
            <td>Rp ${it.harga_satuan.toLocaleString('id-ID')}</td>
            <td>Rp ${sub.toLocaleString('id-ID')}</td>
            <td><button class="btn btn-sm btn-outline-danger" onclick="hapusItemKeluar(${i})"><i class="bi bi-trash"></i></button></td>
        </tr>`;
    }).join('');
    document.getElementById('totalKeluar').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function ubahJumlahKeluar(idx, val) {
    const jml = parseInt(val) || 1;
    if (jml > itemsKeluar[idx].stok_max) { showToast('Melebihi stok tersedia!', 'warning'); return; }
    itemsKeluar[idx].jumlah = jml;
    renderItemKeluar();
}

function hapusItemKeluar(idx) { itemsKeluar.splice(idx, 1); renderItemKeluar(); }

function simpanKeluar() {
    if (!itemsKeluar.length) { showToast('Tambahkan minimal 1 barang!', 'warning'); return; }
    const data = {
        action: 'simpan',
        tanggal: document.getElementById('tglKeluar').value,
        tujuan: document.getElementById('tujuanKeluar').value,
        keterangan: document.getElementById('keteranganKeluar').value,
        items: itemsKeluar
    };
    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    }).then(r => r.json()).then(d => {
        if (d.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalKeluar')).hide();
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: d.message + ' (' + d.no_transaksi + ')', timer: 2500, showConfirmButton: false });
            setTimeout(() => location.reload(), 2500);
        } else showToast(d.message, 'error');
    });
}
</script>
<?php require_once '../includes/footer.php'; ?>
