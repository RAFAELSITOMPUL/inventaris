<?php
// pages/barcode.php
require_once '../includes/config.php';
$pageTitle = 'Barcode Generator'; $activePage = 'barcode';
$barangs = $pdo->query("SELECT id, kode_barang, barcode, nama FROM barang WHERE is_active=1 ORDER BY nama")->fetchAll();
require_once '../includes/header.php';
?>
<div class="mb-4"><h5 class="fw-800 mb-1">Barcode Generator</h5><p class="text-secondary mb-0" style="font-size:13px;">Generate dan print barcode untuk label barang</p></div>
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-upc-scan text-primary"></i> Generate Barcode</div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Pilih Barang</label>
                    <select id="pilihBarang" class="form-select select2">
                        <option value="">– Pilih Barang –</option>
                        <?php foreach($barangs as $b):?>
                        <option value="<?=sanitize($b['barcode']?:$b['kode_barang'])?>" data-nama="<?=sanitize($b['nama'])?>" data-kode="<?=sanitize($b['kode_barang'])?>">
                            [<?=sanitize($b['kode_barang'])?>] <?=sanitize($b['nama'])?>
                        </option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">atau Ketik Manual</label>
                    <input type="text" id="inputManual" class="form-control" placeholder="Ketik nilai barcode...">
                </div>
                <div class="mb-3">
                    <label class="form-label">Format</label>
                    <select id="formatBarcode" class="form-select">
                        <option value="CODE128">CODE128 (Universal)</option>
                        <option value="EAN13">EAN-13</option>
                        <option value="EAN8">EAN-8</option>
                        <option value="CODE39">CODE39</option>
                        <option value="QR" disabled>QR Code (coming soon)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jumlah Label</label>
                    <input type="number" id="jumlahLabel" class="form-control" value="1" min="1" max="100">
                </div>
                <button class="btn btn-primary w-100" onclick="generateBarcode()">
                    <i class="bi bi-upc me-1"></i> Generate Barcode
                </button>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-eye text-success"></i> Preview
                <button class="btn btn-sm btn-outline-primary ms-auto" onclick="printSemua()"><i class="bi bi-printer me-1"></i>Print</button>
            </div>
            <div class="card-body">
                <div id="previewArea" style="display:flex; flex-wrap:wrap; gap:12px; min-height:200px; align-content:flex-start;">
                    <div class="empty-state w-100"><i class="bi bi-upc-scan"></i><p>Pilih barang dan generate barcode</p></div>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
$('#pilihBarang').on('change', function() {
    const opt = $(this).find('option:selected');
    if (opt.val()) document.getElementById('inputManual').value = opt.val();
});

function generateBarcode() {
    const nilai  = document.getElementById('inputManual').value.trim();
    const nama   = $('#pilihBarang').find('option:selected').data('nama') || nilai;
    const format = document.getElementById('formatBarcode').value;
    const jumlah = parseInt(document.getElementById('jumlahLabel').value) || 1;

    if (!nilai) { showToast('Masukkan nilai barcode!', 'warning'); return; }

    const area = document.getElementById('previewArea');
    area.innerHTML = '';

    for (let i = 0; i < Math.min(jumlah, 50); i++) {
        const div = document.createElement('div');
        div.style.cssText = 'border:1px solid #e5e7eb;border-radius:8px;padding:10px;text-align:center;background:#fff;';
        const svgId = 'bc_' + i;
        div.innerHTML = `<svg id="${svgId}"></svg><div style="font-size:11px;font-weight:600;margin-top:4px;max-width:120px;">${nama}</div>`;
        area.appendChild(div);
        try {
            JsBarcode('#' + svgId, nilai, { format, width: 1.8, height: 50, displayValue: true, fontSize: 10 });
        } catch(e) {
            div.innerHTML = `<div class="text-danger" style="font-size:12px;">Format tidak valid</div>`;
        }
    }
}

function printSemua() {
    const html = document.getElementById('previewArea').innerHTML;
    const w = window.open('', '_blank');
    w.document.write(`<html><head><style>body{font-family:sans-serif;} .label{display:inline-block;border:1px solid #ddd;padding:8px;margin:4px;text-align:center;}</style></head><body>${html}<script>window.print();<\/script></body></html>`);
    w.document.close();
}
</script>
<?php require_once '../includes/footer.php'; ?>
