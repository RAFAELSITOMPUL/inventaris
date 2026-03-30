<?php
require_once '../includes/config.php';
$pageTitle  = 'Stok Masuk';
$activePage = 'masuk';

// Handle simpan transaksi masuk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'simpan') {
    $tanggal    = $_POST['tanggal'] ?? date('Y-m-d');
    $supplier   = (int)($_POST['supplier_id'] ?? 0) ?: null;
    $keterangan = sanitize($_POST['keterangan'] ?? '');
    $items      = $_POST['items'] ?? [];

    if (empty($items)) jsonResponse(['success' => false, 'message' => 'Tambahkan minimal 1 barang!']);

    try {
        $pdo->beginTransaction();

        $noTransaksi  = generateNoTransaksi($pdo, 'TM');
        $totalItem    = 0;
        $totalNilai   = 0;

        // Insert header
        $stmt = $pdo->prepare("INSERT INTO transaksi_masuk (no_transaksi, tanggal, supplier_id, keterangan, user_id) VALUES (?,?,?,?,?)");
        $stmt->execute([$noTransaksi, $tanggal, $supplier, $keterangan, $_SESSION['user_id']]);
        $masukId = $pdo->lastInsertId();

        // Insert detail + update stok
        $stmtDetail = $pdo->prepare("INSERT INTO detail_masuk (transaksi_masuk_id, barang_id, jumlah, harga_satuan, subtotal) VALUES (?,?,?,?,?)");
        $stmtStok   = $pdo->prepare("UPDATE barang SET stok = stok + ? WHERE id = ?");
        $stmtHarga  = $pdo->prepare("UPDATE barang SET harga_beli = ? WHERE id = ?");

        foreach ($items as $item) {
            $bId   = (int)$item['barang_id'];
            $jml   = (int)$item['jumlah'];
            $harga = (float)$item['harga_satuan'];
            $sub   = $jml * $harga;
            $stmtDetail->execute([$masukId, $bId, $jml, $harga, $sub]);
            $stmtStok->execute([$jml, $bId]);
            if ($harga > 0) $stmtHarga->execute([$harga, $bId]);
            $totalItem  += $jml;
            $totalNilai += $sub;
        }

        // Update totals
        $pdo->prepare("UPDATE transaksi_masuk SET total_item=?, total_nilai=? WHERE id=?")->execute([$totalItem, $totalNilai, $masukId]);

        $pdo->commit();
        logActivity($pdo, 'STOK_MASUK', 'transaksi_masuk', $masukId);
        jsonResponse(['success' => true, 'message' => 'Transaksi stok masuk berhasil disimpan!', 'no_transaksi' => $noTransaksi]);
    } catch (Exception $e) {
        $pdo->rollBack();
        jsonResponse(['success' => false, 'message' => $e->getMessage()]);
    }
}

// Daftar transaksi masuk
$transaksis = $pdo->query("
    SELECT tm.*, sp.nama as supplier_nama, u.nama as user_nama
    FROM transaksi_masuk tm
    LEFT JOIN supplier sp ON sp.id=tm.supplier_id
    LEFT JOIN users u ON u.id=tm.user_id
    ORDER BY tm.created_at DESC
")->fetchAll();

$barangs   = $pdo->query("SELECT b.id, b.kode_barang, b.nama, s.singkatan as satuan, b.harga_beli FROM barang b LEFT JOIN satuan s ON s.id=b.satuan_id WHERE b.is_active=1 ORDER BY b.nama")->fetchAll();
$suppliers = $pdo->query("SELECT * FROM supplier ORDER BY nama")->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="mb-0 fw-800">Stok Masuk</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Pencatatan barang masuk ke gudang</p>
    </div>
    <?php if (hasRole(['admin','gudang'])): ?>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalMasuk">
        <i class="bi bi-plus-lg me-1"></i> Transaksi Masuk
    </button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <table id="tblMasuk" class="table datatable mb-0">
            <thead><tr>
                <th>#</th><th>No. Transaksi</th><th>Tanggal</th><th>Supplier</th><th>Total Item</th><th>Total Nilai</th><th>User</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($transaksis as $i => $t): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td class="mono"><?= sanitize($t['no_transaksi']) ?></td>
                <td><?= date('d/m/Y', strtotime($t['tanggal'])) ?></td>
                <td><?= sanitize($t['supplier_nama'] ?? '-') ?></td>
                <td><?= number_format($t['total_item']) ?></td>
                <td><?= formatRupiah($t['total_nilai']) ?></td>
                <td><?= sanitize($t['user_nama'] ?? '-') ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary" onclick="lihatDetail(<?= $t['id'] ?>,'masuk')">
                        <i class="bi bi-eye"></i>
                    </button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Input Stok Masuk -->
<div class="modal fade" id="modalMasuk" tabindex="-1" data-bs-backdrop="static">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="bi bi-arrow-down-circle-fill text-success me-2"></i>Input Stok Masuk</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="row g-3 mb-4">
          <div class="col-md-3">
            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
            <input type="date" id="tglMasuk" class="form-control" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select id="supplierMasuk" class="form-select select2">
              <option value="">– Tanpa Supplier –</option>
              <?php foreach ($suppliers as $s): ?>
              <option value="<?= $s['id'] ?>"><?= sanitize($s['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-5">
            <label class="form-label">Keterangan</label>
            <input type="text" id="keteranganMasuk" class="form-control" placeholder="Opsional">
          </div>
        </div>

        <!-- Tambah item -->
        <div class="card mb-3">
          <div class="card-body">
            <div class="row g-2 align-items-end">
              <div class="col-md-5">
                <label class="form-label">Pilih Barang</label>
                <select id="pilihanBarang" class="form-select select2">
                  <option value="">– Pilih Barang –</option>
                  <?php foreach ($barangs as $b): ?>
                  <option value="<?= $b['id'] ?>" data-harga="<?= $b['harga_beli'] ?>" data-satuan="<?= sanitize($b['satuan'] ?? '') ?>">
                    [<?= sanitize($b['kode_barang']) ?>] <?= sanitize($b['nama']) ?>
                  </option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-2">
                <label class="form-label">Jumlah</label>
                <input type="number" id="jumlahItem" class="form-control" value="1" min="1">
              </div>
              <div class="col-md-3">
                <label class="form-label">Harga Satuan</label>
                <div class="input-group">
                  <span class="input-group-text">Rp</span>
                  <input type="number" id="hargaItem" class="form-control" value="0">
                </div>
              </div>
              <div class="col-md-2">
                <button class="btn btn-success w-100" onclick="tambahItemMasuk()"><i class="bi bi-plus-lg"></i> Tambah</button>
              </div>
            </div>
          </div>
        </div>

        <!-- Tabel item -->
        <table class="table" id="tblItemMasuk">
          <thead><tr><th>Barang</th><th>Jumlah</th><th>Satuan</th><th>Harga Satuan</th><th>Subtotal</th><th></th></tr></thead>
          <tbody id="bodyItemMasuk"><tr><td colspan="6" class="text-center text-secondary py-3">Belum ada item</td></tr></tbody>
          <tfoot><tr><td colspan="4" class="text-end fw-bold">Total:</td><td id="totalMasuk" class="fw-bold">Rp 0</td><td></td></tr></tfoot>
        </table>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-primary" onclick="simpanMasuk()"><i class="bi bi-save me-1"></i>Simpan Transaksi</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Detail Transaksi -->
<div class="modal fade" id="modalDetail" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Detail Transaksi</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="detailContent">Loading...</div>
    </div>
  </div>
</div>

<script>
let itemsMasuk = [];

$('#pilihanBarang').on('change', function() {
    const opt = $(this).find('option:selected');
    document.getElementById('hargaItem').value = opt.data('harga') || 0;
});

function tambahItemMasuk() {
    const sel    = document.getElementById('pilihanBarang');
    const opt    = sel.options[sel.selectedIndex];
    const bId    = sel.value;
    const bNama  = opt.text;
    const jumlah = parseInt(document.getElementById('jumlahItem').value) || 1;
    const harga  = parseFloat(document.getElementById('hargaItem').value) || 0;
    const satuan = $(sel).find('option:selected').data('satuan') || '';

    if (!bId) { showToast('Pilih barang terlebih dahulu!', 'warning'); return; }

    // cek duplikat
    const existing = itemsMasuk.findIndex(i => i.barang_id === bId);
    if (existing >= 0) { itemsMasuk[existing].jumlah += jumlah; }
    else itemsMasuk.push({barang_id: bId, nama: bNama.replace(/^\[.*?\] /, ''), jumlah, harga_satuan: harga, satuan});

    renderItemMasuk();
}

function renderItemMasuk() {
    const tbody = document.getElementById('bodyItemMasuk');
    if (!itemsMasuk.length) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center text-secondary py-3">Belum ada item</td></tr>';
        document.getElementById('totalMasuk').textContent = 'Rp 0';
        return;
    }
    let total = 0;
    tbody.innerHTML = itemsMasuk.map((it, i) => {
        const sub = it.jumlah * it.harga_satuan;
        total += sub;
        return `<tr>
            <td>${it.nama}</td>
            <td><input type="number" class="form-control form-control-sm" style="width:80px;" value="${it.jumlah}" onchange="ubahJumlahMasuk(${i}, this.value)" min="1"></td>
            <td>${it.satuan}</td>
            <td>Rp ${it.harga_satuan.toLocaleString('id-ID')}</td>
            <td>Rp ${sub.toLocaleString('id-ID')}</td>
            <td><button class="btn btn-sm btn-outline-danger" onclick="hapusItemMasuk(${i})"><i class="bi bi-trash"></i></button></td>
        </tr>`;
    }).join('');
    document.getElementById('totalMasuk').textContent = 'Rp ' + total.toLocaleString('id-ID');
}

function ubahJumlahMasuk(idx, val) { itemsMasuk[idx].jumlah = parseInt(val) || 1; renderItemMasuk(); }
function hapusItemMasuk(idx) { itemsMasuk.splice(idx, 1); renderItemMasuk(); }

function simpanMasuk() {
    if (!itemsMasuk.length) { showToast('Tambahkan minimal 1 barang!', 'warning'); return; }
    const data = {
        action: 'simpan',
        tanggal: document.getElementById('tglMasuk').value,
        supplier_id: document.getElementById('supplierMasuk').value,
        keterangan: document.getElementById('keteranganMasuk').value,
        items: itemsMasuk
    };
    fetch('', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(data)
    }).then(r => r.json()).then(d => {
        if (d.success) {
            bootstrap.Modal.getInstance(document.getElementById('modalMasuk')).hide();
            Swal.fire({icon:'success', title:'Berhasil!', text: d.message + ' (' + d.no_transaksi + ')', timer:2500, showConfirmButton:false});
            setTimeout(() => location.reload(), 2500);
        } else showToast(d.message, 'error');
    });
}

// Override fetch for JSON body
const origFetch = window.fetch;
</script>
<?php require_once '../includes/footer.php'; ?>
