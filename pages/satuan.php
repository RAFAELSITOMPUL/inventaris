<?php
require_once '../includes/config.php';
$pageTitle  = 'Master Satuan';
$activePage = 'satuan';

// Daftar satuan umum untuk dropdown saran
$satuanUmum = [
    ['nama'=>'Piece','singkatan'=>'Pcs'],
    ['nama'=>'Unit','singkatan'=>'Unit'],
    ['nama'=>'Kilogram','singkatan'=>'Kg'],
    ['nama'=>'Gram','singkatan'=>'gr'],
    ['nama'=>'Liter','singkatan'=>'Ltr'],
    ['nama'=>'Mililiter','singkatan'=>'ml'],
    ['nama'=>'Meter','singkatan'=>'Mtr'],
    ['nama'=>'Centimeter','singkatan'=>'Cm'],
    ['nama'=>'Box','singkatan'=>'Box'],
    ['nama'=>'Karton','singkatan'=>'Ktn'],
    ['nama'=>'Lusin','singkatan'=>'Lsn'],
    ['nama'=>'Rim','singkatan'=>'Rim'],
    ['nama'=>'Lembar','singkatan'=>'Lbr'],
    ['nama'=>'Botol','singkatan'=>'Btl'],
    ['nama'=>'Kaleng','singkatan'=>'Klg'],
    ['nama'=>'Pak','singkatan'=>'Pak'],
    ['nama'=>'Rol','singkatan'=>'Rol'],
    ['nama'=>'Set','singkatan'=>'Set'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['tambah','edit'])) {
        $nama = sanitize($_POST['nama'] ?? '');
        $sing = sanitize($_POST['singkatan'] ?? '');
        if (!$nama || !$sing) jsonResponse(['success'=>false,'message'=>'Nama dan singkatan wajib diisi!']);
        try {
            if ($action === 'tambah') {
                $pdo->prepare("INSERT INTO satuan(nama,singkatan) VALUES(?,?)")->execute([$nama,$sing]);
                jsonResponse(['success'=>true,'message'=>'Satuan berhasil ditambahkan!']);
            } else {
                $pdo->prepare("UPDATE satuan SET nama=?,singkatan=? WHERE id=?")->execute([$nama,$sing,(int)$_POST['id']]);
                jsonResponse(['success'=>true,'message'=>'Satuan berhasil diperbarui!']);
            }
        } catch (PDOException $e) {
            jsonResponse(['success'=>false,'message'=>$e->getMessage()]);
        }
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $cek = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE satuan_id=? AND is_active=1");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) jsonResponse(['success'=>false,'message'=>'Tidak bisa hapus! Masih ada barang yang memakai satuan ini.']);
        $pdo->prepare("DELETE FROM satuan WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Satuan berhasil dihapus!']);
    }
    if ($action === 'get') {
        $s=$pdo->prepare("SELECT * FROM satuan WHERE id=?"); $s->execute([(int)$_POST['id']]); jsonResponse($s->fetch());
    }
}

$rows = $pdo->query("SELECT s.*, (SELECT COUNT(*) FROM barang b WHERE b.satuan_id=s.id AND b.is_active=1) as jml FROM satuan s ORDER BY s.nama")->fetchAll();
// Satuan yg sudah ada (untuk filter template)
$sudahAda = array_column($rows, 'nama');

require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-0">Master Satuan</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Kelola satuan pengukuran barang</p>
    </div>
    <?php if (hasRole(['admin','gudang'])): ?>
    <button class="btn btn-primary" onclick="bukaTambah()"><i class="bi bi-plus-lg me-1"></i>Tambah Satuan</button>
    <?php endif; ?>
</div>

<div class="row g-3 mb-4">
    <!-- Template satuan cepat -->
    <div class="col-12">
        <div class="card">
            <div class="card-header" style="font-size:13px;">
                <i class="bi bi-lightning-charge text-warning"></i> Tambah Cepat – Pilih dari template satuan umum
            </div>
            <div class="card-body py-3">
                <div class="d-flex flex-wrap gap-2">
                <?php foreach ($satuanUmum as $su): ?>
                    <?php $sudah = in_array($su['nama'], $sudahAda); ?>
                    <button class="btn btn-sm <?= $sudah ? 'btn-success' : 'btn-outline-primary' ?>"
                            <?= $sudah ? 'disabled title="Sudah ditambahkan"' : "onclick=\"tambahCepat('" . $su['nama'] . "','" . $su['singkatan'] . "')\"" ?>>
                        <?php if ($sudah): ?><i class="bi bi-check me-1"></i><?php endif; ?>
                        <?= $su['nama'] ?> <span class="opacity-75">(<?= $su['singkatan'] ?>)</span>
                    </button>
                <?php endforeach; ?>
                </div>
                <div class="form-text mt-2">Klik satuan untuk langsung menambahkan. Tombol hijau = sudah ada.</div>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0">
            <thead><tr><th width="50">#</th><th>Nama Satuan</th><th width="150">Singkatan</th><th width="150">Jml Barang</th><th width="130">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td class="fw-600"><?= sanitize($r['nama']) ?></td>
                <td><span class="badge bg-dark bg-opacity-10 text-dark mono fw-bold"><?= sanitize($r['singkatan']) ?></span></td>
                <td><span class="badge <?= $r['jml'] > 0 ? 'bg-success' : 'bg-secondary' ?>" style="opacity:.8;"><?= $r['jml'] ?> barang</span></td>
                <td>
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="bukaEdit(<?= $r['id'] ?>)"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="hapus(<?= $r['id'] ?>, '<?= sanitize($r['nama']) ?>')" <?= $r['jml'] > 0 ? 'disabled title="Ada barang terkait"' : '' ?>><i class="bi bi-trash"></i></button>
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
        <h5 class="modal-title" id="modalTitle">Tambah Satuan</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="formAction" value="tambah">
        <input type="hidden" id="rowId" value="">
        <div class="row g-3">
          <div class="col-12">
            <label class="form-label">Nama Satuan <span class="text-danger">*</span></label>
            <input type="text" id="fieldNama" class="form-control" placeholder="Contoh: Kilogram, Box, Lusin">
          </div>
          <div class="col-12">
            <label class="form-label">Singkatan <span class="text-danger">*</span></label>
            <input type="text" id="fieldSing" class="form-control" placeholder="Contoh: Kg, Box, Lsn" maxlength="10">
            <div class="form-text">Singkatan yang akan tampil di tabel barang</div>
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

<script>
function getModal(){ return bootstrap.Modal.getOrCreateInstance(document.getElementById('modalForm')); }
function bukaTambah(){
    document.getElementById('modalTitle').textContent='Tambah Satuan';
    document.getElementById('formAction').value='tambah';
    document.getElementById('rowId').value='';
    document.getElementById('fieldNama').value='';
    document.getElementById('fieldSing').value='';
    getModal().show();
    setTimeout(()=>document.getElementById('fieldNama').focus(),400);
}
function tambahCepat(nama, singkatan){
    Swal.fire({title:'Tambah Satuan?',html:`Tambahkan satuan <strong>${nama}</strong> (${singkatan})?`,icon:'question',showCancelButton:true,confirmButtonText:'Ya, Tambahkan',cancelButtonText:'Batal',confirmButtonColor:'#1a56db'})
    .then(r=>{
        if(!r.isConfirmed) return;
        fetch('',{method:'POST',body:new URLSearchParams({action:'tambah',nama,singkatan})})
        .then(r=>r.json()).then(d=>{
            if(d.success){showToast(d.message);setTimeout(()=>location.reload(),1200);}
            else showToast(d.message,'error');
        });
    });
}
function bukaEdit(id){
    fetch('',{method:'POST',body:new URLSearchParams({action:'get',id})})
    .then(r=>r.json()).then(d=>{
        document.getElementById('modalTitle').textContent='Edit Satuan';
        document.getElementById('formAction').value='edit';
        document.getElementById('rowId').value=d.id;
        document.getElementById('fieldNama').value=d.nama||'';
        document.getElementById('fieldSing').value=d.singkatan||'';
        getModal().show();
    });
}
function hapus(id, nama){
    Swal.fire({title:'Hapus Satuan?',html:`Satuan <strong>${nama}</strong> akan dihapus.`,icon:'warning',showCancelButton:true,confirmButtonColor:'#dc2626',cancelButtonColor:'#6b7280',confirmButtonText:'Ya, Hapus!',cancelButtonText:'Batal'})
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
    const sing=document.getElementById('fieldSing').value.trim();
    if(!nama){showToast('Nama satuan wajib diisi!','warning');return;}
    if(!sing){showToast('Singkatan wajib diisi!','warning');return;}
    const btn=document.getElementById('btnSimpan');
    btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
    fetch('',{method:'POST',body:new URLSearchParams({
        action:document.getElementById('formAction').value,
        id:document.getElementById('rowId').value,
        nama, singkatan:sing
    })}).then(r=>r.json()).then(d=>{
        btn.disabled=false; btn.innerHTML='<i class="bi bi-save me-1"></i>Simpan';
        if(d.success){getModal().hide();showToast(d.message);setTimeout(()=>location.reload(),1200);}
        else showToast(d.message,'error');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
