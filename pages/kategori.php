<?php
require_once '../includes/config.php';
$pageTitle  = 'Master Kategori';
$activePage = 'kategori';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['tambah', 'edit'])) {
        $nama = sanitize($_POST['nama'] ?? '');
        $kode = strtoupper(sanitize($_POST['kode'] ?? ''));
        $desk = sanitize($_POST['deskripsi'] ?? '');
        if (!$nama) jsonResponse(['success'=>false,'message'=>'Nama kategori wajib diisi!']);
        try {
            if ($action === 'tambah') {
                if (!$kode) $kode = generateKode('KAT', $pdo, 'kategori', 'kode');
                $pdo->prepare("INSERT INTO kategori (nama,kode,deskripsi) VALUES (?,?,?)")->execute([$nama,$kode,$desk]);
                jsonResponse(['success'=>true,'message'=>'Kategori berhasil ditambahkan!']);
            } else {
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE kategori SET nama=?,kode=?,deskripsi=? WHERE id=?")->execute([$nama,$kode,$desk,$id]);
                jsonResponse(['success'=>true,'message'=>'Kategori berhasil diperbarui!']);
            }
        } catch (PDOException $e) {
            jsonResponse(['success'=>false,'message'=>str_contains($e->getMessage(),'Duplicate')?'Kode sudah digunakan!':$e->getMessage()]);
        }
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $cek = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE kategori_id=? AND is_active=1");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) jsonResponse(['success'=>false,'message'=>'Tidak bisa hapus! Masih ada barang terkait.']);
        $pdo->prepare("DELETE FROM kategori WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Kategori berhasil dihapus!']);
    }
    if ($action === 'get') {
        $s = $pdo->prepare("SELECT * FROM kategori WHERE id=?");
        $s->execute([(int)$_POST['id']]);
        jsonResponse($s->fetch());
    }
}

$rows = $pdo->query("SELECT k.*, (SELECT COUNT(*) FROM barang b WHERE b.kategori_id=k.id AND b.is_active=1) as jml_barang FROM kategori k ORDER BY k.nama")->fetchAll();
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-0">Master Kategori</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Kelola kategori pengelompokan barang</p>
    </div>
    <?php if (hasRole(['admin','gudang'])): ?>
    <button class="btn btn-primary" onclick="bukaTambah()"><i class="bi bi-plus-lg me-1"></i>Tambah Kategori</button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#eff6ff;color:#1a56db;margin-bottom:10px;"><i class="bi bi-tag"></i></div>
            <div class="stat-value"><?= count($rows) ?></div>
            <div class="stat-label">Total Kategori</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#f0fdf4;color:#16a34a;margin-bottom:10px;"><i class="bi bi-boxes"></i></div>
            <div class="stat-value"><?= array_sum(array_column($rows,'jml_barang')) ?></div>
            <div class="stat-label">Total Barang Terkategori</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef2f2;color:#dc2626;margin-bottom:10px;"><i class="bi bi-tag-x"></i></div>
            <div class="stat-value"><?= count(array_filter($rows, fn($r) => $r['jml_barang'] == 0)) ?></div>
            <div class="stat-label">Kategori Kosong</div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0">
            <thead><tr><th width="50">#</th><th width="130">Kode</th><th>Nama Kategori</th><th>Deskripsi</th><th width="130">Jml Barang</th><th width="130">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><span class="badge bg-primary bg-opacity-10 text-primary mono fw-bold px-2 py-1"><?= sanitize($r['kode']) ?></span></td>
                <td class="fw-600"><?= sanitize($r['nama']) ?></td>
                <td class="text-secondary"><?= sanitize($r['deskripsi'] ?: '–') ?></td>
                <td>
                    <span class="badge <?= $r['jml_barang'] > 0 ? 'bg-success' : 'bg-secondary' ?>" style="opacity:.8;">
                        <?= $r['jml_barang'] ?> barang
                    </span>
                </td>
                <td>
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="bukaEdit(<?= $r['id'] ?>)" title="Edit"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="hapus(<?= $r['id'] ?>, '<?= sanitize($r['nama']) ?>')" <?= $r['jml_barang'] > 0 ? 'disabled title="Ada barang terkait"' : 'title="Hapus"' ?>><i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalForm" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Tambah Kategori</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="formAction" value="tambah">
        <input type="hidden" id="rowId" value="">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label">Kode Kategori</label>
            <input type="text" id="fieldKode" class="form-control text-uppercase" placeholder="Otomatis jika kosong" maxlength="20" oninput="this.value=this.value.toUpperCase()">
            <div class="form-text">Contoh: ELEKT, ATK, MAKAN</div>
          </div>
          <div class="col-md-7">
            <label class="form-label">Nama Kategori <span class="text-danger">*</span></label>
            <input type="text" id="fieldNama" class="form-control" placeholder="Nama kategori">
          </div>
          <div class="col-12">
            <label class="form-label">Deskripsi <span class="text-secondary fw-normal" style="font-size:12px;">(opsional)</span></label>
            <textarea id="fieldDesk" class="form-control" rows="3" placeholder="Keterangan tambahan..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="bi bi-x me-1"></i>Batal</button>
        <button type="button" class="btn btn-primary" id="btnSimpan" onclick="simpan()"><i class="bi bi-save me-1"></i>Simpan</button>
      </div>
    </div>
  </div>
</div>

<script>
function getModal(){ return bootstrap.Modal.getOrCreateInstance(document.getElementById('modalForm')); }
function bukaTambah(){
    document.getElementById('modalTitle').textContent='Tambah Kategori';
    document.getElementById('formAction').value='tambah';
    document.getElementById('rowId').value='';
    document.getElementById('fieldKode').value='';
    document.getElementById('fieldNama').value='';
    document.getElementById('fieldDesk').value='';
    getModal().show();
    setTimeout(()=>document.getElementById('fieldNama').focus(),400);
}
function bukaEdit(id){
    fetch('',{method:'POST',body:new URLSearchParams({action:'get',id})})
    .then(r=>r.json()).then(d=>{
        document.getElementById('modalTitle').textContent='Edit Kategori';
        document.getElementById('formAction').value='edit';
        document.getElementById('rowId').value=d.id;
        document.getElementById('fieldKode').value=d.kode||'';
        document.getElementById('fieldNama').value=d.nama||'';
        document.getElementById('fieldDesk').value=d.deskripsi||'';
        getModal().show();
    });
}
function hapus(id, nama){
    Swal.fire({title:'Hapus Kategori?',html:`Kategori <strong>${nama}</strong> akan dihapus.`,icon:'warning',showCancelButton:true,confirmButtonColor:'#dc2626',cancelButtonColor:'#6b7280',confirmButtonText:'Ya, Hapus!',cancelButtonText:'Batal'})
    .then(r=>{
        if(!r.isConfirmed) return;
        fetch('',{method:'POST',body:new URLSearchParams({action:'hapus',id})})
        .then(r=>r.json()).then(d=>{
            if(d.success){showToast(d.message);setTimeout(()=>location.reload(),1200);}
            else showToast(d.message,'error');
        });
    });
}
function simpan(){
    const nama = document.getElementById('fieldNama').value.trim();
    if(!nama){showToast('Nama kategori wajib diisi!','warning');document.getElementById('fieldNama').focus();return;}
    const btn=document.getElementById('btnSimpan');
    btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
    fetch('',{method:'POST',body:new URLSearchParams({
        action:document.getElementById('formAction').value,
        id:document.getElementById('rowId').value,
        kode:document.getElementById('fieldKode').value.trim(),
        nama:nama,
        deskripsi:document.getElementById('fieldDesk').value.trim()
    })}).then(r=>r.json()).then(d=>{
        btn.disabled=false; btn.innerHTML='<i class="bi bi-save me-1"></i>Simpan';
        if(d.success){getModal().hide();showToast(d.message);setTimeout(()=>location.reload(),1200);}
        else showToast(d.message,'error');
    });
}
$(document).ready(function(){
    $('#fieldNama').on('keydown',function(e){if(e.key==='Enter')simpan();});
});
</script>

<?php require_once '../includes/footer.php'; ?>
