<?php
require_once '../includes/config.php';
$pageTitle  = 'Scanner Barcode';
$activePage = 'barcode';

// AJAX: cari barang berdasarkan barcode/kode
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'cari') {
        $q = sanitize($_POST['q'] ?? '');
        if (!$q) jsonResponse(['found' => false, 'message' => 'Kode kosong']);

        $stmt = $pdo->prepare("
            SELECT b.*, k.nama as kategori, s.singkatan as satuan, l.nama as lokasi, sp.nama as supplier
            FROM barang b
            LEFT JOIN kategori k  ON k.id = b.kategori_id
            LEFT JOIN satuan s    ON s.id = b.satuan_id
            LEFT JOIN lokasi l    ON l.id = b.lokasi_id
            LEFT JOIN supplier sp ON sp.id = b.supplier_id
            WHERE (b.barcode = ? OR b.kode_barang = ?) AND b.is_active = 1
            LIMIT 1
        ");
        $stmt->execute([$q, $q]);
        $barang = $stmt->fetch();

        if ($barang) {
            // Hitung riwayat transaksi singkat
            $masuk  = $pdo->prepare("SELECT COALESCE(SUM(dm.jumlah),0) FROM detail_masuk dm JOIN transaksi_masuk tm ON tm.id=dm.transaksi_masuk_id WHERE dm.barang_id=?");
            $masuk->execute([$barang['id']]);
            $keluar = $pdo->prepare("SELECT COALESCE(SUM(dk.jumlah),0) FROM detail_keluar dk JOIN transaksi_keluar tk ON tk.id=dk.transaksi_keluar_id WHERE dk.barang_id=?");
            $keluar->execute([$barang['id']]);
            $barang['total_masuk']  = (int)$masuk->fetchColumn();
            $barang['total_keluar'] = (int)$keluar->fetchColumn();
            jsonResponse(['found' => true, 'barang' => $barang]);
        } else {
            jsonResponse(['found' => false, 'message' => "Barang dengan kode \"$q\" tidak ditemukan"]);
        }
    }

    if ($action === 'log_scan') {
        $barang_id = (int)($_POST['barang_id'] ?? 0);
        if ($barang_id) logActivity($pdo, 'SCAN_BARCODE', 'barang', $barang_id);
        jsonResponse(['success' => true]);
    }
}

require_once '../includes/header.php';
?>

<style>
/* ── Scanner Layout ── */
.scanner-wrap {
    display: grid;
    grid-template-columns: 1fr 380px;
    gap: 20px;
    align-items: start;
}
@media (max-width: 991px) {
    .scanner-wrap { grid-template-columns: 1fr; }
}

/* ── Camera Box ── */
.cam-box {
    position: relative;
    background: #0a0a0f;
    border-radius: 14px;
    overflow: hidden;
    aspect-ratio: 4/3;
    display: flex;
    align-items: center;
    justify-content: center;
}
#video {
    width: 100%; height: 100%;
    object-fit: cover;
    display: block;
}
.cam-overlay {
    position: absolute; inset: 0;
    pointer-events: none;
}
/* Sudut scanner */
.scan-frame {
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -50%);
    width: min(60%, 280px);
    aspect-ratio: 1;
}
.scan-frame::before, .scan-frame::after,
.scan-frame-inner::before, .scan-frame-inner::after {
    content: '';
    position: absolute;
    width: 28px; height: 28px;
    border-color: #6366f1;
    border-style: solid;
}
.scan-frame::before  { top: 0; left: 0;  border-width: 3px 0 0 3px; border-radius: 4px 0 0 0; }
.scan-frame::after   { top: 0; right: 0; border-width: 3px 3px 0 0; border-radius: 0 4px 0 0; }
.scan-frame-inner::before { bottom: 0; left: 0;  border-width: 0 0 3px 3px; border-radius: 0 0 0 4px; }
.scan-frame-inner::after  { bottom: 0; right: 0; border-width: 0 3px 3px 0; border-radius: 0 0 4px 0; }

/* Laser line animation */
.laser {
    position: absolute;
    left: 20%; right: 20%;
    height: 2px;
    background: linear-gradient(90deg, transparent, #6366f1, #8b5cf6, #6366f1, transparent);
    box-shadow: 0 0 8px #6366f1, 0 0 20px rgba(99,102,241,.4);
    animation: laser 2s ease-in-out infinite;
    border-radius: 2px;
}
@keyframes laser {
    0%   { top: 20%; opacity: 1; }
    45%  { top: 78%; opacity: 1; }
    50%  { opacity: .3; }
    55%  { top: 78%; opacity: 1; }
    100% { top: 20%; opacity: 1; }
}

/* Status bar */
.cam-status {
    position: absolute;
    bottom: 0; left: 0; right: 0;
    padding: 10px 16px;
    background: linear-gradient(to top, rgba(0,0,0,.75), transparent);
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12.5px;
    color: rgba(255,255,255,.8);
}
.status-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    background: #6b7280;
    flex-shrink: 0;
    transition: background .3s;
}
.status-dot.scanning { background: #6366f1; animation: pulse-dot 1.2s ease-in-out infinite; }
.status-dot.found    { background: #22c55e; }
.status-dot.error    { background: #ef4444; }
@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: .5; transform: scale(.7); }
}

/* Cam controls */
.cam-controls {
    position: absolute;
    top: 12px; right: 12px;
    display: flex; gap: 8px;
}
.cam-btn {
    width: 36px; height: 36px;
    border-radius: 50%;
    background: rgba(0,0,0,.5);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(255,255,255,.15);
    color: rgba(255,255,255,.85);
    display: flex; align-items: center; justify-content: center;
    font-size: 15px;
    cursor: pointer;
    transition: all .2s;
}
.cam-btn:hover { background: rgba(99,102,241,.5); border-color: #6366f1; }
.cam-btn.active { background: rgba(99,102,241,.7); border-color: #818cf8; color: #fff; }

/* Placeholder saat kamera mati */
.cam-placeholder {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
    color: rgba(255,255,255,.4);
    padding: 32px;
    text-align: center;
}
.cam-placeholder i { font-size: 52px; }
.cam-placeholder p { font-size: 14px; margin: 0; }

/* ── Input manual ── */
.scan-input-wrap {
    position: relative;
    margin-top: 12px;
}
.scan-input {
    width: 100%;
    padding: 10px 44px 10px 14px;
    border: 1.5px solid #e5e7eb;
    border-radius: 10px;
    font-size: 14px;
    font-family: var(--mono, monospace);
    background: #fff;
    transition: border-color .2s, box-shadow .2s;
    outline: none;
}
.scan-input:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.12); }
.scan-input-icon {
    position: absolute;
    right: 12px; top: 50%;
    transform: translateY(-50%);
    color: #9ca3af; font-size: 17px;
    pointer-events: none;
}

/* ── History list ── */
.history-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 8px;
    cursor: pointer;
    transition: background .15s;
    border: 1px solid transparent;
}
.history-item:hover { background: #f5f3ff; border-color: #e0e7ff; }
.history-icon {
    width: 32px; height: 32px;
    border-radius: 8px;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px;
    flex-shrink: 0;
}
.history-item .item-name  { font-size: 13px; font-weight: 600; line-height: 1.2; }
.history-item .item-kode  { font-size: 11px; color: #9ca3af; font-family: monospace; }

/* ── Result card ── */
.result-card {
    background: linear-gradient(135deg, #f5f3ff, #ede9fe);
    border: 1.5px solid #c4b5fd;
    border-radius: 14px;
    padding: 20px;
    animation: slideIn .3s ease;
}
@keyframes slideIn {
    from { opacity: 0; transform: translateY(8px); }
    to   { opacity: 1; transform: translateY(0); }
}
.result-badge {
    display: inline-flex; align-items: center; gap: 5px;
    background: #6366f1; color: #fff;
    padding: 3px 10px; border-radius: 20px;
    font-size: 11px; font-weight: 700;
    letter-spacing: .03em;
    margin-bottom: 12px;
}
.result-name { font-size: 17px; font-weight: 700; color: #1e1b4b; line-height: 1.3; margin-bottom: 4px; }
.result-kode { font-family: monospace; font-size: 12px; color: #7c3aed; margin-bottom: 14px; }
.result-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
.result-field { background: rgba(255,255,255,.6); border-radius: 8px; padding: 8px 10px; }
.result-field-label { font-size: 10.5px; font-weight: 600; color: #7c3aed; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 2px; }
.result-field-value { font-size: 13.5px; font-weight: 600; color: #1e1b4b; }
.stok-badge {
    display: inline-flex; align-items: center; gap: 4px;
    padding: 3px 9px; border-radius: 20px;
    font-size: 12px; font-weight: 700;
}
.stok-ok-v    { background: #dcfce7; color: #15803d; }
.stok-low-v   { background: #fef9c3; color: #854d0e; }
.stok-habis-v { background: #fee2e2; color: #991b1b; }

/* Sound indicator */
.beep-anim { animation: beep .3s ease; }
@keyframes beep {
    0%,100% { transform: scale(1); }
    50%      { transform: scale(1.04); }
}
</style>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-0">Scanner Barcode</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Scan barcode via kamera untuk mencari data barang</p>
    </div>
    <a href="barcode.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-upc me-1"></i>Generator
    </a>
</div>

<div class="scanner-wrap">

    <!-- ── KIRI: Kamera + Input ── -->
    <div>
        <!-- Camera box -->
        <div class="cam-box" id="camBox">
            <div class="cam-placeholder" id="camPlaceholder">
                <i class="bi bi-camera-video-off"></i>
                <p>Kamera belum aktif</p>
                <button class="btn btn-primary btn-sm px-4" onclick="startCamera()">
                    <i class="bi bi-camera-video me-1"></i>Aktifkan Kamera
                </button>
            </div>
            <video id="video" autoplay playsinline muted style="display:none;"></video>
            <canvas id="canvas" style="display:none;"></canvas>

            <!-- Overlay frame & laser -->
            <div class="cam-overlay" id="camOverlay" style="display:none;">
                <div class="scan-frame"><div class="scan-frame-inner"></div></div>
                <div class="laser"></div>
            </div>

            <!-- Camera controls -->
            <div class="cam-controls" id="camControls" style="display:none;">
                <button class="cam-btn" onclick="switchCamera()" id="btnSwitch" title="Ganti kamera">
                    <i class="bi bi-arrow-repeat"></i>
                </button>
                <button class="cam-btn active" onclick="toggleTorch()" id="btnTorch" title="Lampu flash" style="display:none;">
                    <i class="bi bi-lightning-charge"></i>
                </button>
                <button class="cam-btn" onclick="stopCamera()" title="Matikan kamera" style="background:rgba(239,68,68,.4);">
                    <i class="bi bi-x-lg"></i>
                </button>
            </div>

            <!-- Status bar -->
            <div class="cam-status" id="camStatus" style="display:none;">
                <div class="status-dot" id="statusDot"></div>
                <span id="statusText">Siap scan...</span>
                <span class="ms-auto" id="fpsText" style="font-size:11px; opacity:.6;"></span>
            </div>
        </div>

        <!-- Manual input -->
        <div class="scan-input-wrap">
            <input type="text" id="manualInput" class="scan-input"
                   placeholder="Atau ketik / paste kode barcode di sini lalu Enter..."
                   autocomplete="off" spellcheck="false">
            <i class="bi bi-upc scan-input-icon"></i>
        </div>

        <!-- Kamera selector -->
        <div id="camSelectorWrap" style="display:none; margin-top:10px;">
            <select id="camSelector" class="form-select form-select-sm">
                <option>Memuat daftar kamera...</option>
            </select>
        </div>

        <!-- Info tips -->
        <div class="mt-3 p-3 rounded" style="background:#f8f9fc; border:1px solid #e8eaf0; font-size:12.5px; color:#6b7280; line-height:1.6;">
            <i class="bi bi-lightbulb text-warning me-1"></i>
            <strong>Tips:</strong> Arahkan barcode ke dalam kotak scan · Pastikan pencahayaan cukup ·
            Di HP gunakan kamera belakang · Klik 🔁 untuk ganti kamera
        </div>
    </div>

    <!-- ── KANAN: Result + History ── -->
    <div>
        <!-- Hasil scan -->
        <div id="resultArea">
            <div class="card mb-3">
                <div class="card-body text-center py-4" style="color:#9ca3af;">
                    <i class="bi bi-upc-scan" style="font-size:40px; display:block; margin-bottom:10px; opacity:.3;"></i>
                    <div style="font-size:13.5px;">Belum ada hasil scan</div>
                    <div style="font-size:12px; margin-top:4px;">Aktifkan kamera atau ketik kode manual</div>
                </div>
            </div>
        </div>

        <!-- Riwayat scan sesi ini -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history" style="color:#6366f1;"></i>
                Riwayat Sesi
                <span id="historyCount" class="badge ms-1" style="background:#e0e7ff; color:#4338ca; font-size:11px;">0</span>
                <button class="btn btn-sm ms-auto" style="font-size:11px; color:#9ca3af;" onclick="clearHistory()">
                    <i class="bi bi-trash me-1"></i>Hapus
                </button>
            </div>
            <div id="historyList" style="max-height:340px; overflow-y:auto;">
                <div class="text-center py-4" style="color:#9ca3af; font-size:13px;">
                    <i class="bi bi-inbox" style="display:block; font-size:28px; opacity:.3; margin-bottom:6px;"></i>
                    Belum ada scan
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Hidden audio for beep -->
<audio id="beepSound" preload="auto">
    <source src="data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAA..." type="audio/wav">
</audio>

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
<!-- ZXing library untuk scan barcode dari kamera -->
<script src="https://cdn.jsdelivr.net/npm/@zxing/library@0.18.6/umd/index.min.js"></script>

<script>
// ═══════════════════════════════════════════
//  STATE
// ═══════════════════════════════════════════
let codeReader   = null;
let currentStream = null;
let cameras      = [];
let currentCamIdx = 0;
let isScanning   = false;
let scanHistory  = [];
let lastScanned  = '';
let lastScannedTime = 0;
let torchOn      = false;
let scanCount    = 0;

// ═══════════════════════════════════════════
//  KAMERA
// ═══════════════════════════════════════════
async function startCamera() {
    try {
        document.getElementById('camPlaceholder').style.display = 'none';

        // Deteksi kamera yang tersedia
        const devices = await navigator.mediaDevices.enumerateDevices();
        cameras = devices.filter(d => d.kind === 'videoinput');

        if (cameras.length === 0) {
            showCamError('Tidak ada kamera ditemukan di perangkat ini.');
            return;
        }

        // Isi selector kamera
        if (cameras.length > 1) {
            const sel = document.getElementById('camSelector');
            sel.innerHTML = cameras.map((c, i) =>
                `<option value="${i}">${c.label || 'Kamera ' + (i+1)}</option>`
            ).join('');
            // Pilih kamera belakang secara default (untuk HP)
            const backIdx = cameras.findIndex(c =>
                c.label.toLowerCase().includes('back') ||
                c.label.toLowerCase().includes('belakang') ||
                c.label.toLowerCase().includes('rear') ||
                c.label.toLowerCase().includes('environment')
            );
            if (backIdx >= 0) {
                currentCamIdx = backIdx;
                sel.value = backIdx;
            }
            document.getElementById('camSelectorWrap').style.display = 'block';
            sel.onchange = () => { currentCamIdx = parseInt(sel.value); restartCamera(); };
        }

        await openCamera(currentCamIdx);

    } catch (err) {
        console.error(err);
        if (err.name === 'NotAllowedError') {
            showCamError('Akses kamera ditolak. Izinkan akses kamera di browser lalu coba lagi.');
        } else if (err.name === 'NotFoundError') {
            showCamError('Kamera tidak ditemukan.');
        } else {
            showCamError('Gagal membuka kamera: ' + err.message);
        }
    }
}

async function openCamera(idx) {
    stopCamera(false);

    const camId = cameras[idx]?.deviceId;
    const constraints = {
        video: {
            deviceId: camId ? { exact: camId } : undefined,
            facingMode: camId ? undefined : { ideal: 'environment' },
            width:  { ideal: 1280 },
            height: { ideal: 720 },
        }
    };

    currentStream = await navigator.mediaDevices.getUserMedia(constraints);
    const video   = document.getElementById('video');
    video.srcObject = currentStream;
    video.style.display = 'block';

    // Cek torch support
    const track = currentStream.getVideoTracks()[0];
    const caps  = track.getCapabilities?.() || {};
    document.getElementById('btnTorch').style.display = caps.torch ? 'flex' : 'none';

    // Tampilkan UI kamera
    document.getElementById('camOverlay').style.display = 'block';
    document.getElementById('camControls').style.display = 'flex';
    document.getElementById('camStatus').style.display   = 'flex';
    setStatus('scanning', 'Mencari barcode...');

    // Mulai ZXing scan
    startZXing(video);
}

function startZXing(video) {
    if (!window.ZXing) { console.error('ZXing tidak tersedia'); return; }

    codeReader = new ZXing.BrowserMultiFormatReader();
    isScanning = true;

    codeReader.decodeFromVideoElement(video, (result, err) => {
        if (!isScanning) return;

        if (result) {
            const now   = Date.now();
            const kode  = result.getText();
            // Debounce: abaikan scan yang sama dalam 2 detik
            if (kode === lastScanned && now - lastScannedTime < 2000) return;

            lastScanned     = kode;
            lastScannedTime = now;
            onBarcodeDetected(kode);
        }
    });
}

function stopCamera(showPlaceholder = true) {
    isScanning = false;
    if (codeReader) { try { codeReader.reset(); } catch(e){} codeReader = null; }
    if (currentStream) {
        currentStream.getTracks().forEach(t => t.stop());
        currentStream = null;
    }
    const video = document.getElementById('video');
    video.srcObject = null;
    video.style.display = 'none';

    document.getElementById('camOverlay').style.display  = 'none';
    document.getElementById('camControls').style.display = 'none';
    document.getElementById('camStatus').style.display   = 'none';

    if (showPlaceholder) {
        document.getElementById('camSelectorWrap').style.display = 'none';
        document.getElementById('camPlaceholder').innerHTML = `
            <i class="bi bi-camera-video-off"></i>
            <p>Kamera dimatikan</p>
            <button class="btn btn-primary btn-sm px-4" onclick="startCamera()">
                <i class="bi bi-camera-video me-1"></i>Aktifkan Kamera
            </button>`;
        document.getElementById('camPlaceholder').style.display = 'flex';
    }
}

async function switchCamera() {
    if (cameras.length < 2) { showToast('Hanya ada 1 kamera', 'info'); return; }
    currentCamIdx = (currentCamIdx + 1) % cameras.length;
    document.getElementById('camSelector').value = currentCamIdx;
    await openCamera(currentCamIdx);
}

async function restartCamera() {
    await openCamera(currentCamIdx);
}

async function toggleTorch() {
    if (!currentStream) return;
    const track = currentStream.getVideoTracks()[0];
    torchOn = !torchOn;
    try {
        await track.applyConstraints({ advanced: [{ torch: torchOn }] });
        document.getElementById('btnTorch').classList.toggle('active', torchOn);
    } catch(e) {
        showToast('Flash tidak didukung kamera ini', 'warning');
        torchOn = false;
    }
}

function showCamError(msg) {
    document.getElementById('camPlaceholder').innerHTML = `
        <i class="bi bi-exclamation-triangle" style="color:#f87171;"></i>
        <p style="color:#f87171;">${msg}</p>
        <button class="btn btn-outline-light btn-sm" onclick="startCamera()">Coba Lagi</button>`;
    document.getElementById('camPlaceholder').style.display = 'flex';
}

function setStatus(type, text) {
    const dot  = document.getElementById('statusDot');
    const span = document.getElementById('statusText');
    dot.className  = 'status-dot ' + type;
    span.textContent = text;
}

// ═══════════════════════════════════════════
//  BARCODE DETECTED
// ═══════════════════════════════════════════
function onBarcodeDetected(kode) {
    playBeep();
    setStatus('found', 'Ditemukan: ' + kode);
    // Flash efek
    const overlay = document.getElementById('camOverlay');
    overlay.style.background = 'rgba(99,102,241,.15)';
    setTimeout(() => overlay.style.background = '', 200);

    cariBarang(kode);
}

// ── Input manual ──
document.getElementById('manualInput').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        const val = this.value.trim();
        if (val) { cariBarang(val); this.value = ''; }
    }
});
// Auto-submit jika input berubah cepat (dari barcode scanner USB/BT)
let manualTimer;
document.getElementById('manualInput').addEventListener('input', function() {
    clearTimeout(manualTimer);
    const val = this.value.trim();
    if (val.length >= 6) {
        manualTimer = setTimeout(() => {
            // Jika tidak ada input selama 300ms → submit otomatis
            cariBarang(val);
            this.value = '';
        }, 300);
    }
});

// ═══════════════════════════════════════════
//  CARI BARANG
// ═══════════════════════════════════════════
function cariBarang(kode) {
    setStatus('scanning', 'Mencari: ' + kode + '...');

    fetch('', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({ action: 'cari', q: kode })
    })
    .then(r => r.json())
    .then(d => {
        if (d.found) {
            setStatus('found', '✓ ' + d.barang.nama);
            tampilkanHasil(d.barang, kode);
            tambahHistory(d.barang, kode);
            // Log aktivitas
            fetch('', { method:'POST', body: new URLSearchParams({ action:'log_scan', barang_id: d.barang.id }) });
        } else {
            setStatus('error', d.message);
            tampilkanTidakDitemukan(kode, d.message);
            tambahHistoryTidakDitemukan(kode);
        }
    })
    .catch(() => {
        setStatus('error', 'Koneksi error');
        showToast('Gagal terhubung ke server', 'error');
    });
}

// ═══════════════════════════════════════════
//  TAMPILKAN HASIL
// ═══════════════════════════════════════════
function tampilkanHasil(b, kode) {
    const stokClass = b.stok == 0 ? 'stok-habis-v' : (b.stok_minimum > 0 && b.stok <= b.stok_minimum ? 'stok-low-v' : 'stok-ok-v');
    const stokLabel = b.stok == 0 ? 'Habis' : (b.stok_minimum > 0 && b.stok <= b.stok_minimum ? 'Menipis' : 'Aman');

    document.getElementById('resultArea').innerHTML = `
    <div class="result-card mb-3">
        <div class="result-badge"><i class="bi bi-check-circle-fill me-1"></i>Barang Ditemukan</div>
        <div class="result-name">${escHtml(b.nama)}</div>
        <div class="result-kode">${escHtml(b.kode_barang)}${b.barcode && b.barcode !== b.kode_barang ? ' · ' + escHtml(b.barcode) : ''}</div>

        <div class="result-grid">
            <div class="result-field">
                <div class="result-field-label">Stok Saat Ini</div>
                <div class="result-field-value">
                    <span class="stok-badge ${stokClass}">${b.stok} ${escHtml(b.satuan||'')} · ${stokLabel}</span>
                </div>
            </div>
            <div class="result-field">
                <div class="result-field-label">Kategori</div>
                <div class="result-field-value">${escHtml(b.kategori||'–')}</div>
            </div>
            <div class="result-field">
                <div class="result-field-label">Harga Jual</div>
                <div class="result-field-value">Rp ${Number(b.harga_jual).toLocaleString('id-ID')}</div>
            </div>
            <div class="result-field">
                <div class="result-field-label">Lokasi</div>
                <div class="result-field-value">${escHtml(b.lokasi||'–')}</div>
            </div>
            <div class="result-field">
                <div class="result-field-label">Total Masuk</div>
                <div class="result-field-value" style="color:#15803d;">▲ ${Number(b.total_masuk).toLocaleString('id-ID')}</div>
            </div>
            <div class="result-field">
                <div class="result-field-label">Total Keluar</div>
                <div class="result-field-value" style="color:#dc2626;">▼ ${Number(b.total_keluar).toLocaleString('id-ID')}</div>
            </div>
        </div>

        <div class="d-flex gap-2 mt-3">
            <a href="barang.php" class="btn btn-sm btn-outline-primary flex-fill">
                <i class="bi bi-pencil me-1"></i>Edit
            </a>
            <a href="stok_masuk.php" class="btn btn-sm btn-outline-success flex-fill">
                <i class="bi bi-arrow-down-circle me-1"></i>Stok Masuk
            </a>
            <a href="stok_keluar.php" class="btn btn-sm btn-outline-danger flex-fill">
                <i class="bi bi-arrow-up-circle me-1"></i>Stok Keluar
            </a>
        </div>
    </div>`;
}

function tampilkanTidakDitemukan(kode, msg) {
    document.getElementById('resultArea').innerHTML = `
    <div class="card mb-3" style="border-color:#fecaca;">
        <div class="card-body text-center py-4">
            <i class="bi bi-exclamation-circle" style="font-size:36px; color:#f87171; display:block; margin-bottom:8px;"></i>
            <div style="font-weight:600; color:#dc2626;">${escHtml(msg)}</div>
            <div class="mono mt-2 p-2 rounded" style="background:#fef2f2; font-size:12px; color:#9ca3af;">${escHtml(kode)}</div>
            <a href="barang.php" class="btn btn-sm btn-primary mt-3">
                <i class="bi bi-plus me-1"></i>Tambah Barang Baru
            </a>
        </div>
    </div>`;
}

// ═══════════════════════════════════════════
//  HISTORY
// ═══════════════════════════════════════════
function tambahHistory(barang, kode) {
    scanHistory.unshift({ type:'found', barang, kode, time: new Date() });
    renderHistory();
}

function tambahHistoryTidakDitemukan(kode) {
    scanHistory.unshift({ type:'notfound', kode, time: new Date() });
    renderHistory();
}

function renderHistory() {
    const list = document.getElementById('historyList');
    document.getElementById('historyCount').textContent = scanHistory.length;

    if (!scanHistory.length) {
        list.innerHTML = `<div class="text-center py-4" style="color:#9ca3af; font-size:13px;"><i class="bi bi-inbox" style="display:block; font-size:28px; opacity:.3; margin-bottom:6px;"></i>Belum ada scan</div>`;
        return;
    }

    list.innerHTML = scanHistory.slice(0, 20).map(item => {
        const t = item.time.toLocaleTimeString('id-ID', {hour:'2-digit', minute:'2-digit', second:'2-digit'});
        if (item.type === 'found') {
            const stokColor = item.barang.stok == 0 ? '#ef4444' : (item.barang.stok <= item.barang.stok_minimum && item.barang.stok_minimum > 0 ? '#f59e0b' : '#22c55e');
            return `
            <div class="history-item" onclick="cariBarang('${escHtml(item.kode)}')">
                <div class="history-icon" style="background:#f0fdf4; color:#16a34a;"><i class="bi bi-check-circle-fill"></i></div>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="item-name text-truncate">${escHtml(item.barang.nama)}</div>
                    <div class="item-kode">${escHtml(item.kode)} · ${t}</div>
                </div>
                <div style="font-size:11px; font-weight:700; color:${stokColor};">${item.barang.stok}</div>
            </div>`;
        } else {
            return `
            <div class="history-item" onclick="cariBarang('${escHtml(item.kode)}')">
                <div class="history-icon" style="background:#fef2f2; color:#ef4444;"><i class="bi bi-x-circle-fill"></i></div>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="item-name text-truncate" style="color:#ef4444;">Tidak ditemukan</div>
                    <div class="item-kode">${escHtml(item.kode)} · ${t}</div>
                </div>
            </div>`;
        }
    }).join('');
}

function clearHistory() {
    scanHistory = [];
    renderHistory();
}

// ═══════════════════════════════════════════
//  HELPERS
// ═══════════════════════════════════════════
function escHtml(str) {
    if (!str) return '';
    return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function playBeep() {
    // Web Audio API beep
    try {
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();
        osc.connect(gain);
        gain.connect(ctx.destination);
        osc.type = 'sine';
        osc.frequency.value = 1200;
        gain.gain.setValueAtTime(0.3, ctx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.15);
        osc.start(ctx.currentTime);
        osc.stop(ctx.currentTime + 0.15);
    } catch(e) {}
    // Animasi
    document.getElementById('camBox').classList.add('beep-anim');
    setTimeout(() => document.getElementById('camBox').classList.remove('beep-anim'), 300);
}

// Cleanup saat halaman ditutup
window.addEventListener('beforeunload', () => stopCamera(false));

// Auto-fokus ke input manual
document.getElementById('manualInput').focus();
</script>

<?php require_once '../includes/footer.php'; ?>
