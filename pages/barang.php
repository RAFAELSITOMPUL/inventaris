<?php
require_once '../includes/config.php';
$pageTitle  = 'Data Barang';
$activePage = 'barang';

// Handle AJAX/POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // TAMBAH / EDIT BARANG
    if (in_array($action, ['tambah', 'edit'])) {
        $nama         = sanitize($_POST['nama'] ?? '');
        $kode         = sanitize($_POST['kode_barang'] ?? '');
        $barcode      = sanitize($_POST['barcode'] ?? '');
        $kategori_id  = (int)($_POST['kategori_id'] ?? 0) ?: null;
        $satuan_id    = (int)($_POST['satuan_id'] ?? 0) ?: null;
        $supplier_id  = (int)($_POST['supplier_id'] ?? 0) ?: null;
        $lokasi_id    = (int)($_POST['lokasi_id'] ?? 0) ?: null;
        $harga_beli   = (float)str_replace(['.', ','], ['', '.'], $_POST['harga_beli'] ?? 0);
        $harga_jual   = (float)str_replace(['.', ','], ['', '.'], $_POST['harga_jual'] ?? 0);
        $stok_min     = (int)($_POST['stok_minimum'] ?? 0);
        $stok_max     = (int)($_POST['stok_maksimum'] ?? 0);
        $deskripsi    = sanitize($_POST['deskripsi'] ?? '');

        // Upload gambar
        $gambar = $_POST['gambar_lama'] ?? null;
        if (!empty($_FILES['gambar']['name'])) {
            $ext   = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));
            $valid = ['jpg', 'jpeg', 'png', 'webp'];
            if (in_array($ext, $valid) && $_FILES['gambar']['size'] < 2097152) {
                $filename = 'img_' . uniqid() . '.' . $ext;
                move_uploaded_file($_FILES['gambar']['tmp_name'], '../assets/img/' . $filename);
                $gambar = $filename;
            }
        }

        try {
            if ($action === 'tambah') {
                if (!$kode) $kode = generateKode('BRG', $pdo, 'barang', 'kode_barang');
                $stmt = $pdo->prepare("INSERT INTO barang (kode_barang,barcode,nama,kategori_id,satuan_id,supplier_id,lokasi_id,harga_beli,harga_jual,stok_minimum,stok_maksimum,deskripsi,gambar,created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([$kode, $barcode ?: null, $nama, $kategori_id, $satuan_id, $supplier_id, $lokasi_id, $harga_beli, $harga_jual, $stok_min, $stok_max, $deskripsi, $gambar, $_SESSION['user_id']]);
                $id = $pdo->lastInsertId();
                logActivity($pdo, 'TAMBAH_BARANG', 'barang', $id, null, $_POST);
                jsonResponse(['success' => true, 'message' => 'Barang berhasil ditambahkan']);
            } else {
                $id = (int)$_POST['id'];
                $stmt = $pdo->prepare("UPDATE barang SET kode_barang=?,barcode=?,nama=?,kategori_id=?,satuan_id=?,supplier_id=?,lokasi_id=?,harga_beli=?,harga_jual=?,stok_minimum=?,stok_maksimum=?,deskripsi=?,gambar=? WHERE id=?");
                $stmt->execute([$kode, $barcode ?: null, $nama, $kategori_id, $satuan_id, $supplier_id, $lokasi_id, $harga_beli, $harga_jual, $stok_min, $stok_max, $deskripsi, $gambar, $id]);
                logActivity($pdo, 'EDIT_BARANG', 'barang', $id, null, $_POST);
                jsonResponse(['success' => true, 'message' => 'Barang berhasil diperbarui']);
            }
        } catch (PDOException $e) {
            jsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    // HAPUS
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $pdo->prepare("UPDATE barang SET is_active=0 WHERE id=?")->execute([$id]);
        logActivity($pdo, 'HAPUS_BARANG', 'barang', $id);
        jsonResponse(['success' => true, 'message' => 'Barang berhasil dihapus']);
    }

    // GET DATA BARANG (untuk edit)
    if ($action === 'get') {
        $id   = (int)$_POST['id'];
        $stmt = $pdo->prepare("SELECT * FROM barang WHERE id=?");
        $stmt->execute([$id]);
        jsonResponse($stmt->fetch());
    }
}

// Load data untuk dropdown
$kategoris = $pdo->query("SELECT * FROM kategori ORDER BY nama")->fetchAll();
$satuans   = $pdo->query("SELECT * FROM satuan ORDER BY nama")->fetchAll();
$suppliers = $pdo->query("SELECT * FROM supplier ORDER BY nama")->fetchAll();
$lokasis   = $pdo->query("SELECT * FROM lokasi ORDER BY nama")->fetchAll();

// Load semua barang
$barangs = $pdo->query("
    SELECT b.*, k.nama as kategori, s.singkatan as satuan, sp.nama as supplier, l.nama as lokasi
    FROM barang b
    LEFT JOIN kategori k ON k.id=b.kategori_id
    LEFT JOIN satuan s ON s.id=b.satuan_id
    LEFT JOIN supplier sp ON sp.id=b.supplier_id
    LEFT JOIN lokasi l ON l.id=b.lokasi_id
    WHERE b.is_active=1
    ORDER BY b.nama
")->fetchAll();

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="mb-0 fw-800">Data Barang</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Kelola semua data barang gudang</p>
    </div>
    <?php if (hasRole(['admin','gudang'])): ?>
    <button class="btn btn-primary" onclick="bukaTambah()">
        <i class="bi bi-plus-lg me-1"></i> Tambah Barang
    </button>
    <?php endif; ?>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body py-2 px-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-3">
                <select id="filterKategori" class="form-select form-select-sm">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategoris as $k): ?>
                    <option value="<?= $k['id'] ?>"><?= sanitize($k['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="filterStok" class="form-select form-select-sm">
                    <option value="">Semua Status Stok</option>
                    <option value="habis">Stok Habis</option>
                    <option value="menipis">Stok Menipis</option>
                    <option value="aman">Stok Aman</option>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Barang -->
<div class="card">
    <div class="card-body p-0">
        <table id="tblBarang" class="table table-hover mb-0">
            <thead><tr>
                <th width="50">#</th>
                <th>Kode</th>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Satuan</th>
                <th>Harga Beli</th>
                <th>Harga Jual</th>
                <th>Stok</th>
                <th>Min Stok</th>
                <th>Lokasi</th>
                <th width="120">Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($barangs as $i => $b): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><span class="mono"><?= sanitize($b['kode_barang']) ?></span></td>
                <td>
                    <div class="fw-600"><?= sanitize($b['nama']) ?></div>
                    <?php if ($b['barcode']): ?>
                    <div class="mono" style="font-size:11px; color:var(--text-secondary);"><?= sanitize($b['barcode']) ?></div>
                    <?php endif; ?>
                </td>
                <td><?= sanitize($b['kategori'] ?? '-') ?></td>
                <td><?= sanitize($b['satuan'] ?? '-') ?></td>
                <td><?= formatRupiah($b['harga_beli']) ?></td>
                <td><?= formatRupiah($b['harga_jual']) ?></td>
                <td>
                    <?php
                    $stok = (int)$b['stok'];
                    $min  = (int)$b['stok_minimum'];
                    if ($stok == 0) echo '<span class="badge-stok stok-habis">0 – Habis</span>';
                    elseif ($min > 0 && $stok <= $min) echo '<span class="badge-stok stok-low">'.$stok.' – Menipis</span>';
                    else echo '<span class="badge-stok stok-ok">'.$stok.'</span>';
                    ?>
                </td>
                <td><?= $b['stok_minimum'] ?: '-' ?></td>
                <td><?= sanitize($b['lokasi'] ?? '-') ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="lihatBarcode('<?= sanitize($b['barcode'] ?: $b['kode_barang']) ?>', '<?= sanitize($b['nama']) ?>')" title="Barcode"><i class="bi bi-upc-scan"></i></button>
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="bukaEdit(<?= $b['id'] ?>)" title="Edit"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="hapusBarang(<?= $b['id'] ?>)" title="Hapus"><i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah/Edit Barang -->
<div class="modal fade" id="modalBarang" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Tambah Barang</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <form id="formBarang" enctype="multipart/form-data">
        <div class="modal-body">
          <input type="hidden" name="action" id="formAction" value="tambah">
          <input type="hidden" name="id" id="barangId">
          <input type="hidden" name="gambar_lama" id="gambarLama">
          <!-- Tab navigasi -->
          <ul class="nav nav-tabs mb-3" id="tabBarang">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-info">Info Dasar</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-harga">Harga & Stok</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-lain">Lainnya</button></li>
          </ul>

          <div class="tab-content">
            <!-- Tab 1: Info Dasar -->
            <div class="tab-pane fade show active" id="tab-info">
              <div class="row g-3">
                <div class="col-md-5">
                  <label class="form-label">Kode Barang</label>
                  <input type="text" name="kode_barang" id="kodeBarang" class="form-control" placeholder="Otomatis jika kosong">
                  <div class="form-text">Akan digenerate otomatis jika dikosongkan</div>
                </div>
                <div class="col-md-7">
                  <label class="form-label">Barcode / SKU</label>
                  <input type="text" name="barcode" id="barcodeInput" class="form-control" placeholder="Scan barcode atau ketik manual">
                </div>
                <div class="col-12">
                  <label class="form-label">Nama Barang <span class="text-danger">*</span></label>
                  <input type="text" name="nama" id="namaBarang" class="form-control" placeholder="Nama lengkap barang" required>
                </div>
                <div class="col-md-6">
                  <label class="form-label d-flex align-items-center justify-content-between">
                    Kategori
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <a href="kategori.php" target="_blank" class="text-primary" style="font-size:11px;"><i class="bi bi-plus-circle me-1"></i>Tambah baru</a>
                    <?php endif; ?>
                  </label>
                  <select name="kategori_id" id="kategoriId" class="form-select select2-modal">
                    <option value="">– Pilih Kategori –</option>
                    <?php foreach ($kategoris as $k): ?>
                    <option value="<?= $k['id'] ?>"><?= sanitize($k['nama']) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <?php if (empty($kategoris)): ?>
                  <div class="form-text text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada kategori. <a href="kategori.php" target="_blank">Tambah dulu</a></div>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label d-flex align-items-center justify-content-between">
                    Satuan <span class="text-danger">*</span>
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <a href="satuan.php" target="_blank" class="text-primary" style="font-size:11px;"><i class="bi bi-plus-circle me-1"></i>Tambah baru</a>
                    <?php endif; ?>
                  </label>
                  <select name="satuan_id" id="satuanId" class="form-select select2-modal">
                    <option value="">– Pilih Satuan –</option>
                    <?php foreach ($satuans as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= sanitize($s['nama']) ?> (<?= sanitize($s['singkatan']) ?>)</option>
                    <?php endforeach; ?>
                  </select>
                  <?php if (empty($satuans)): ?>
                  <div class="form-text text-warning"><i class="bi bi-exclamation-triangle me-1"></i>Belum ada satuan. <a href="satuan.php" target="_blank">Tambah dulu</a></div>
                  <?php endif; ?>
                </div>
                <div class="col-md-6">
                  <label class="form-label d-flex align-items-center justify-content-between">
                    Supplier
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <a href="supplier.php" target="_blank" class="text-primary" style="font-size:11px;"><i class="bi bi-plus-circle me-1"></i>Tambah baru</a>
                    <?php endif; ?>
                  </label>
                  <select name="supplier_id" id="supplierId" class="form-select select2-modal">
                    <option value="">– Tanpa Supplier –</option>
                    <?php foreach ($suppliers as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= sanitize($s['nama']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label d-flex align-items-center justify-content-between">
                    Lokasi / Rak
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <a href="lokasi.php" target="_blank" class="text-primary" style="font-size:11px;"><i class="bi bi-plus-circle me-1"></i>Tambah baru</a>
                    <?php endif; ?>
                  </label>
                  <select name="lokasi_id" id="lokasiId" class="form-select select2-modal">
                    <option value="">– Tanpa Lokasi –</option>
                    <?php foreach ($lokasis as $l): ?>
                    <option value="<?= $l['id'] ?>"><?= sanitize($l['nama']) ?> (<?= sanitize($l['kode']) ?>)</option>
                    <?php endforeach; ?>
                  </select>
                </div>
              </div>
            </div>

            <!-- Tab 2: Harga & Stok -->
            <div class="tab-pane fade" id="tab-harga">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Harga Beli</label>
                  <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" name="harga_beli" id="hargaBeli" class="form-control" value="0" min="0" step="100">
                  </div>
                  <div class="form-text">Harga pembelian dari supplier</div>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Harga Jual</label>
                  <div class="input-group">
                    <span class="input-group-text">Rp</span>
                    <input type="number" name="harga_jual" id="hargaJual" class="form-control" value="0" min="0" step="100">
                  </div>
                  <div class="form-text">Harga penjualan ke pelanggan</div>
                </div>
                <div class="col-12">
                  <div class="p-3 rounded" style="background:#f0fdf4; border:1px solid #bbf7d0;">
                    <div class="fw-600 mb-1" style="font-size:13px; color:#15803d;"><i class="bi bi-info-circle me-1"></i>Info Stok</div>
                    <div style="font-size:13px; color:#15803d;">Stok awal <strong>tidak diisi di sini</strong>. Tambahkan stok lewat menu <strong>Stok Masuk</strong> setelah barang disimpan.</div>
                  </div>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Stok Minimum <span class="text-secondary fw-normal" style="font-size:12px;">(batas notifikasi)</span></label>
                  <div class="input-group">
                    <input type="number" name="stok_minimum" id="stokMin" class="form-control" value="0" min="0">
                    <span class="input-group-text" id="satuanMin">unit</span>
                  </div>
                  <div class="form-text">Sistem akan notifikasi jika stok ≤ nilai ini</div>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Stok Maksimum <span class="text-secondary fw-normal" style="font-size:12px;">(opsional)</span></label>
                  <div class="input-group">
                    <input type="number" name="stok_maksimum" id="stokMax" class="form-control" value="0" min="0">
                    <span class="input-group-text" id="satuanMax">unit</span>
                  </div>
                </div>
              </div>
            </div>

            <!-- Tab 3: Lainnya -->
            <div class="tab-pane fade" id="tab-lain">
              <div class="row g-3">
                <div class="col-12">
                  <label class="form-label">Deskripsi Barang</label>
                  <textarea name="deskripsi" id="deskripsi" class="form-control" rows="4" placeholder="Spesifikasi, keterangan, atau catatan tentang barang ini..."></textarea>
                </div>
                <div class="col-12">
                  <label class="form-label">Foto Barang <span class="text-secondary fw-normal" style="font-size:12px;">(maks. 2MB – jpg/png/webp)</span></label>
                  <input type="file" name="gambar" id="gambarFile" class="form-control" accept="image/jpeg,image/png,image/webp">
                  <div id="previewGambar" class="mt-2"></div>
                </div>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Barcode -->
<div class="modal fade" id="modalBarcode" tabindex="-1">
  <div class="modal-dialog modal-sm">
    <div class="modal-content text-center">
      <div class="modal-header"><h5 class="modal-title">Barcode</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <svg id="svgBarcode"></svg>
        <div id="barcodeNama" class="mt-2 fw-bold" style="font-size:13px;"></div>
        <div id="barcodeValue" class="mono text-secondary" style="font-size:12px;"></div>
      </div>
      <div class="modal-footer justify-content-center">
        <button class="btn btn-primary btn-sm" onclick="printBarcode()"><i class="bi bi-printer me-1"></i>Print</button>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function () {

    // Update label satuan di stok min/max
    $('#satuanId').on('change', function() {
        const teks = $(this).find('option:selected').text().replace(/\s*\(.*\)/, '').trim() || 'unit';
        document.getElementById('satuanMin').textContent = teks;
        document.getElementById('satuanMax').textContent = teks;
    });

    // ── Inisialisasi DataTable ──────────────────────────────────────────────
    const table = $('#tblBarang').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.7/i18n/id.json' },
        pageLength: 25,
        responsive: true,
        columnDefs: [{ orderable: false, targets: -1 }]
    });

    $('#filterKategori').on('change', function () {
        const teks = $(this).find('option:selected').text();
        table.column(3).search(teks === 'Semua Kategori' ? '' : teks).draw();
    });

    // ── Inisialisasi Select2 di dalam modal ────────────────────────────────
    // (harus diinit setelah modal ditampilkan pertama kali)
    $('#modalBarang').on('shown.bs.modal', function () {
        $(this).find('.select2-modal').each(function () {
            if (!$(this).hasClass('select2-hidden-accessible')) {
                $(this).select2({
                    theme: 'bootstrap-5',
                    dropdownParent: $('#modalBarang')
                });
            }
        });
    });

    // ── Submit form tambah/edit ─────────────────────────────────────────────
    $('#formBarang').on('submit', function (e) {
        e.preventDefault();
        const fd  = new FormData(this);
        const btn = $(this).find('[type=submit]');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');

        fetch('', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    bootstrap.Modal.getInstance(document.getElementById('modalBarang')).hide();
                    showToast(d.message);
                    setTimeout(() => location.reload(), 1200);
                } else {
                    showToast(d.message, 'error');
                    btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i>Simpan');
                }
            })
            .catch(() => {
                showToast('Terjadi kesalahan koneksi!', 'error');
                btn.prop('disabled', false).html('<i class="bi bi-save me-1"></i>Simpan');
            });
    });

    // ── Preview gambar ──────────────────────────────────────────────────────
    $('#gambarFile').on('change', function () {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = e => {
                $('#previewGambar').html(`<img src="${e.target.result}" style="height:60px;border-radius:6px;">`);
            };
            reader.readAsDataURL(file);
        }
    });

}); // end document.ready

// ── Buka modal Tambah ────────────────────────────────────────────────────────
function bukaTambah() {
    $('#modalTitle').text('Tambah Barang');
    $('#formAction').val('tambah');
    $('#formBarang')[0].reset();
    $('#barangId').val('');
    $('#gambarLama').val('');
    $('#previewGambar').html('');

    // Reset select2 dengan aman
    $('#modalBarang .select2-modal').each(function () {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).val(null).trigger('change');
        }
    });

    const modal = new bootstrap.Modal(document.getElementById('modalBarang'));
    modal.show();
}

// ── Buka modal Edit ──────────────────────────────────────────────────────────
function bukaEdit(id) {
    fetch('', { method: 'POST', body: new URLSearchParams({ action: 'get', id }) })
        .then(r => r.json())
        .then(d => {
            if (!d || d.error) { showToast('Gagal mengambil data barang!', 'error'); return; }

            $('#modalTitle').text('Edit Barang');
            $('#formAction').val('edit');
            $('#barangId').val(d.id);
            $('#kodeBarang').val(d.kode_barang || '');
            $('#barcodeInput').val(d.barcode || '');
            $('#namaBarang').val(d.nama || '');
            $('#hargaBeli').val(d.harga_beli || 0);
            $('#hargaJual').val(d.harga_jual || 0);
            $('#stokMin').val(d.stok_minimum || 0);
            $('#stokMax').val(d.stok_maksimum || 0);
            $('#deskripsi').val(d.deskripsi || '');
            $('#gambarLama').val(d.gambar || '');

            if (d.gambar) {
                $('#previewGambar').html(`<img src="../assets/img/${d.gambar}" style="height:60px;border-radius:6px;">`);
            } else {
                $('#previewGambar').html('');
            }

            // Set nilai select2 setelah modal terbuka
            const modal = new bootstrap.Modal(document.getElementById('modalBarang'));
            modal.show();

            // Tunggu modal selesai tampil baru set nilai select2
            $('#modalBarang').one('shown.bs.modal', function () {
                $('#kategoriId').val(d.kategori_id || '').trigger('change');
                $('#satuanId').val(d.satuan_id || '').trigger('change');
                $('#supplierId').val(d.supplier_id || '').trigger('change');
                $('#lokasiId').val(d.lokasi_id || '').trigger('change');
            });
        })
        .catch(() => showToast('Gagal mengambil data!', 'error'));
}

// ── Hapus Barang ─────────────────────────────────────────────────────────────
function hapusBarang(id) {
    konfirmasiHapus(null, () => {
        fetch('', { method: 'POST', body: new URLSearchParams({ action: 'hapus', id }) })
            .then(r => r.json())
            .then(d => {
                if (d.success) { showToast(d.message); setTimeout(() => location.reload(), 1200); }
                else showToast(d.message, 'error');
            });
    });
}

// ── Barcode ───────────────────────────────────────────────────────────────────
function lihatBarcode(value, nama) {
    document.getElementById('barcodeNama').textContent = nama;
    document.getElementById('barcodeValue').textContent = value;
    try {
        JsBarcode('#svgBarcode', value, { format: 'CODE128', width: 2, height: 60, displayValue: false });
    } catch (e) {
        document.getElementById('svgBarcode').innerHTML = '<text x="10" y="30" fill="red">Barcode tidak valid</text>';
    }
    new bootstrap.Modal(document.getElementById('modalBarcode')).show();
}

function printBarcode() {
    const svg  = document.getElementById('svgBarcode').outerHTML;
    const nama = document.getElementById('barcodeNama').textContent;
    const val  = document.getElementById('barcodeValue').textContent;
    const w    = window.open('', '_blank');
    w.document.write(`<html><body style="text-align:center;font-family:sans-serif;padding:20px;">
        <h4>${nama}</h4>${svg}<p style="font-family:monospace;">${val}</p>
        <script>window.onload=function(){window.print()}<\/script></body></html>`);
    w.document.close();
}
</script>

<?php require_once '../includes/footer.php'; ?>
