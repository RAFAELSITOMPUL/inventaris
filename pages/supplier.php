<?php
require_once '../includes/config.php';
$pageTitle  = 'Master Supplier';
$activePage = 'supplier';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['tambah','edit'])) {
        $nama   = sanitize($_POST['nama'] ?? '');
        $kode   = strtoupper(sanitize($_POST['kode'] ?? ''));
        $telp   = sanitize($_POST['telepon'] ?? '');
        $email  = sanitize($_POST['email'] ?? '');
        $alamat = sanitize($_POST['alamat'] ?? '');
        $kontak = sanitize($_POST['kontak'] ?? '');
        if (!$nama) jsonResponse(['success'=>false,'message'=>'Nama supplier wajib diisi!']);
        try {
            if ($action === 'tambah') {
                if (!$kode) $kode = generateKode('SUP', $pdo, 'supplier', 'kode');
                $pdo->prepare("INSERT INTO supplier (nama,kode,telepon,email,alamat) VALUES (?,?,?,?,?)")->execute([$nama,$kode,$telp,$email,$alamat]);
                jsonResponse(['success'=>true,'message'=>'Supplier berhasil ditambahkan!']);
            } else {
                $id = (int)$_POST['id'];
                $pdo->prepare("UPDATE supplier SET nama=?,kode=?,telepon=?,email=?,alamat=? WHERE id=?")->execute([$nama,$kode,$telp,$email,$alamat,$id]);
                jsonResponse(['success'=>true,'message'=>'Supplier berhasil diperbarui!']);
            }
        } catch (PDOException $e) {
            jsonResponse(['success'=>false,'message'=>str_contains($e->getMessage(),'Duplicate')?'Kode sudah digunakan!':$e->getMessage()]);
        }
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $cek = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE supplier_id=? AND is_active=1");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) jsonResponse(['success'=>false,'message'=>'Tidak bisa hapus! Masih ada barang dari supplier ini.']);
        $pdo->prepare("DELETE FROM supplier WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Supplier berhasil dihapus!']);
    }
    if ($action === 'get') {
        $s=$pdo->prepare("SELECT * FROM supplier WHERE id=?"); $s->execute([(int)$_POST['id']]); jsonResponse($s->fetch());
    }
}

$rows = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM barang b WHERE b.supplier_id=s.id AND b.is_active=1) as jml_barang FROM supplier s ORDER BY s.nama")->fetchAll();
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-0">Master Supplier</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Kelola data pemasok / supplier barang</p>
    </div>
    <?php if (hasRole(['admin','gudang'])): ?>
    <button class="btn btn-primary" onclick="bukaTambah()"><i class="bi bi-plus-lg me-1"></i>Tambah Supplier</button>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0">
            <thead><tr><th width="50">#</th><th width="110">Kode</th><th>Nama Supplier</th><th>Telepon</th><th>Email</th><th>Alamat</th><th width="120">Barang</th><th width="130">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><span class="badge bg-info bg-opacity-15 text-info mono fw-bold"><?= sanitize($r['kode']) ?></span></td>
                <td class="fw-600"><?= sanitize($r['nama']) ?></td>
                <td><?= sanitize($r['telepon'] ?: '–') ?></td>
                <td><?= $r['email'] ? "<a href='mailto:{$r['email']}'>" . sanitize($r['email']) . "</a>" : '–' ?></td>
                <td class="text-secondary" style="max-width:200px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= sanitize($r['alamat'] ?: '–') ?></td>
                <td><span class="badge <?= $r['jml_barang'] > 0 ? 'bg-success' : 'bg-secondary' ?>" style="opacity:.8;"><?= $r['jml_barang'] ?> barang</span></td>
                <td>
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <button class="btn btn-sm btn-outline-primary me-1" onclick="lihat(<?= $r['id'] ?>)" title="Detail"><i class="bi bi-eye"></i></button>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="bukaEdit(<?= $r['id'] ?>)" title="Edit"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="hapus(<?= $r['id'] ?>, '<?= sanitize($r['nama']) ?>')" <?= $r['jml_barang'] > 0 ? 'disabled title="Ada barang terkait"' : '' ?>><i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Form Tambah/Edit -->
<div class="modal fade" id="modalForm" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalTitle">Tambah Supplier</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="formAction" value="tambah">
        <input type="hidden" id="rowId" value="">
        <div class="row g-3">
          <div class="col-md-4">
            <label class="form-label">Kode Supplier</label>
            <input type="text" id="fieldKode" class="form-control text-uppercase" placeholder="Otomatis jika kosong" maxlength="20" oninput="this.value=this.value.toUpperCase()">
          </div>
          <div class="col-md-8">
            <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
            <input type="text" id="fieldNama" class="form-control" placeholder="Nama perusahaan / supplier">
          </div>
          <div class="col-md-6">
            <label class="form-label">Nomor Telepon</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-telephone"></i></span>
              <input type="tel" id="fieldTelp" class="form-control" placeholder="08xx-xxxx-xxxx">
            </div>
          </div>
          <div class="col-md-6">
            <label class="form-label">Email</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-envelope"></i></span>
              <input type="email" id="fieldEmail" class="form-control" placeholder="email@supplier.com">
            </div>
          </div>
          <div class="col-12">
            <label class="form-label">Alamat Lengkap</label>
            <textarea id="fieldAlamat" class="form-control" rows="3" placeholder="Jalan, Kota, Provinsi..."></textarea>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="btnSimpan" onclick="simpan()"><i class="bi bi-save me-1"></i>Simpan</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal Detail -->
<div class="modal fade" id="modalDetail" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Detail Supplier</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body" id="detailContent"></div>
    </div>
  </div>
</div>

<script>
function getModal(){ return bootstrap.Modal.getOrCreateInstance(document.getElementById('modalForm')); }
function bukaTambah(){
    document.getElementById('modalTitle').textContent='Tambah Supplier';
    document.getElementById('formAction').value='tambah';
    document.getElementById('rowId').value='';
    ['fieldKode','fieldNama','fieldTelp','fieldEmail','fieldAlamat'].forEach(id=>document.getElementById(id).value='');
    getModal().show();
    setTimeout(()=>document.getElementById('fieldNama').focus(),400);
}
function bukaEdit(id){
    fetch('',{method:'POST',body:new URLSearchParams({action:'get',id})})
    .then(r=>r.json()).then(d=>{
        document.getElementById('modalTitle').textContent='Edit Supplier';
        document.getElementById('formAction').value='edit';
        document.getElementById('rowId').value=d.id;
        document.getElementById('fieldKode').value=d.kode||'';
        document.getElementById('fieldNama').value=d.nama||'';
        document.getElementById('fieldTelp').value=d.telepon||'';
        document.getElementById('fieldEmail').value=d.email||'';
        document.getElementById('fieldAlamat').value=d.alamat||'';
        getModal().show();
    });
}
function lihat(id){
    fetch('',{method:'POST',body:new URLSearchParams({action:'get',id})})
    .then(r=>r.json()).then(d=>{
        document.getElementById('detailContent').innerHTML=`
        <table class="table table-sm mb-0">
          <tr><th width="130">Kode</th><td><span class="mono fw-bold">${d.kode}</span></td></tr>
          <tr><th>Nama</th><td class="fw-bold">${d.nama}</td></tr>
          <tr><th>Telepon</th><td>${d.telepon||'–'}</td></tr>
          <tr><th>Email</th><td>${d.email?`<a href="mailto:${d.email}">${d.email}</a>`:'–'}</td></tr>
          <tr><th>Alamat</th><td>${d.alamat||'–'}</td></tr>
        </table>`;
        bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetail')).show();
    });
}
function hapus(id, nama){
    Swal.fire({title:'Hapus Supplier?',html:`Supplier <strong>${nama}</strong> akan dihapus.`,icon:'warning',showCancelButton:true,confirmButtonColor:'#dc2626',cancelButtonColor:'#6b7280',confirmButtonText:'Ya, Hapus!',cancelButtonText:'Batal'})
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
    const nama=document.getElementById('fieldNama').value.trim();
    if(!nama){showToast('Nama supplier wajib diisi!','warning');document.getElementById('fieldNama').focus();return;}
    const btn=document.getElementById('btnSimpan');
    btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
    fetch('',{method:'POST',body:new URLSearchParams({
        action:document.getElementById('formAction').value,
        id:document.getElementById('rowId').value,
        kode:document.getElementById('fieldKode').value.trim(),
        nama, telepon:document.getElementById('fieldTelp').value.trim(),
        email:document.getElementById('fieldEmail').value.trim(),
        alamat:document.getElementById('fieldAlamat').value.trim()
    })}).then(r=>r.json()).then(d=>{
        btn.disabled=false; btn.innerHTML='<i class="bi bi-save me-1"></i>Simpan';
        if(d.success){getModal().hide();showToast(d.message);setTimeout(()=>location.reload(),1200);}
        else showToast(d.message,'error');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
