<?php
require_once '../includes/config.php';
$pageTitle  = 'Lokasi / Rak';
$activePage = 'lokasi';

// Tipe lokasi untuk dropdown
$tipeLokasi = ['Rak','Lemari','Laci','Gudang','Lantai','Ruangan','Kontainer','Freezer','Lainnya'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['tambah','edit'])) {
        $nama  = sanitize($_POST['nama'] ?? '');
        $kode  = strtoupper(sanitize($_POST['kode'] ?? ''));
        $desk  = sanitize($_POST['deskripsi'] ?? '');
        if (!$nama) jsonResponse(['success'=>false,'message'=>'Nama lokasi wajib diisi!']);
        try {
            if ($action === 'tambah') {
                if (!$kode) $kode = generateKode('LOK', $pdo, 'lokasi', 'kode');
                $pdo->prepare("INSERT INTO lokasi(nama,kode,deskripsi) VALUES(?,?,?)")->execute([$nama,$kode,$desk]);
                jsonResponse(['success'=>true,'message'=>'Lokasi berhasil ditambahkan!']);
            } else {
                $pdo->prepare("UPDATE lokasi SET nama=?,kode=?,deskripsi=? WHERE id=?")->execute([$nama,$kode,$desk,(int)$_POST['id']]);
                jsonResponse(['success'=>true,'message'=>'Lokasi berhasil diperbarui!']);
            }
        } catch (PDOException $e) {
            jsonResponse(['success'=>false,'message'=>str_contains($e->getMessage(),'Duplicate')?'Kode sudah digunakan!':$e->getMessage()]);
        }
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        $cek = $pdo->prepare("SELECT COUNT(*) FROM barang WHERE lokasi_id=? AND is_active=1");
        $cek->execute([$id]);
        if ($cek->fetchColumn() > 0) jsonResponse(['success'=>false,'message'=>'Tidak bisa hapus! Masih ada barang di lokasi ini.']);
        $pdo->prepare("DELETE FROM lokasi WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'Lokasi berhasil dihapus!']);
    }
    if ($action === 'get') {
        $s=$pdo->prepare("SELECT * FROM lokasi WHERE id=?"); $s->execute([(int)$_POST['id']]); jsonResponse($s->fetch());
    }
}

$rows = $pdo->query("SELECT l.*, (SELECT COUNT(*) FROM barang b WHERE b.lokasi_id=l.id AND b.is_active=1) as jml FROM lokasi l ORDER BY l.nama")->fetchAll();
require_once '../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1">
        <h5 class="fw-800 mb-0">Lokasi / Rak Penyimpanan</h5>
        <p class="text-secondary mb-0" style="font-size:13px;">Kelola lokasi penyimpanan barang di gudang</p>
    </div>
    <?php if (hasRole(['admin','gudang'])): ?>
    <button class="btn btn-primary" onclick="bukaTambah()"><i class="bi bi-plus-lg me-1"></i>Tambah Lokasi</button>
    <?php endif; ?>
</div>

<!-- Visual rak -->
<?php if (!empty($rows)): ?>
<div class="row g-3 mb-4">
    <?php foreach ($rows as $r): ?>
    <div class="col-6 col-md-3 col-lg-2">
        <div class="card h-100 text-center p-3" style="cursor:pointer;transition:all .2s;" onmouseover="this.style.borderColor='#1a56db'" onmouseout="this.style.borderColor='#e5e7eb'" onclick="bukaEdit(<?= $r['id'] ?>)">
            <i class="bi bi-archive" style="font-size:28px; color:<?= $r['jml'] > 0 ? '#1a56db' : '#9ca3af' ?>;"></i>
            <div class="fw-bold mt-2" style="font-size:13px;"><?= sanitize($r['nama']) ?></div>
            <div class="mono" style="font-size:11px; color:var(--text-secondary);"><?= sanitize($r['kode']) ?></div>
            <div class="mt-1">
                <span class="badge <?= $r['jml'] > 0 ? 'bg-primary' : 'bg-secondary' ?>" style="font-size:10px; opacity:.85;">
                    <?= $r['jml'] ?> barang
                </span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0">
            <thead><tr><th width="50">#</th><th width="110">Kode</th><th>Nama Lokasi</th><th>Deskripsi</th><th width="130">Jml Barang</th><th width="130">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><span class="badge bg-warning bg-opacity-15 text-warning-emphasis mono fw-bold"><?= sanitize($r['kode']) ?></span></td>
                <td class="fw-600"><?= sanitize($r['nama']) ?></td>
                <td class="text-secondary"><?= sanitize($r['deskripsi'] ?: '–') ?></td>
                <td><span class="badge <?= $r['jml'] > 0 ? 'bg-primary' : 'bg-secondary' ?>" style="opacity:.8;"><?= $r['jml'] ?> barang</span></td>
                <td>
                    <?php if (hasRole(['admin','gudang'])): ?>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="bukaEdit(<?= $r['id'] ?>)"><i class="bi bi-pencil"></i></button>
                    <button class="btn btn-sm btn-outline-danger" onclick="hapus(<?= $r['id'] ?>, '<?= sanitize($r['nama']) ?>')" <?= $r['jml'] > 0 ? 'disabled title="Ada barang di lokasi ini"' : '' ?>><i class="bi bi-trash"></i></button>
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
        <h5 class="modal-title" id="modalTitle">Tambah Lokasi</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="formAction" value="tambah">
        <input type="hidden" id="rowId" value="">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label">Kode Lokasi</label>
            <input type="text" id="fieldKode" class="form-control text-uppercase" placeholder="Otomatis jika kosong" maxlength="20" oninput="this.value=this.value.toUpperCase()">
            <div class="form-text">Contoh: RAK-A1, GDG-01</div>
          </div>
          <div class="col-md-7">
            <label class="form-label">Nama Lokasi <span class="text-danger">*</span></label>
            <input type="text" id="fieldNama" class="form-control" placeholder="Nama lokasi penyimpanan">
          </div>
          <div class="col-12">
            <label class="form-label">Tipe Lokasi</label>
            <select id="fieldTipe" class="form-select" onchange="setNamaFromTipe(this.value)">
              <option value="">– Pilih tipe (opsional) –</option>
              <?php foreach ($tipeLokasi as $t): ?>
              <option value="<?= $t ?>"><?= $t ?></option>
              <?php endforeach; ?>
            </select>
            <div class="form-text">Pilih tipe untuk mengisi nama otomatis, atau ketik manual</div>
          </div>
          <div class="col-12">
            <label class="form-label">Deskripsi / Keterangan</label>
            <textarea id="fieldDesk" class="form-control" rows="3" placeholder="Contoh: Rak A baris 1, untuk barang elektronik..."></textarea>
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

let lokasiCounter = <?= count($rows) + 1 ?>;

function setNamaFromTipe(tipe){
    if(tipe && !document.getElementById('fieldNama').value){
        document.getElementById('fieldNama').value = tipe + ' ' + lokasiCounter;
        document.getElementById('fieldKode').value = tipe.substring(0,3).toUpperCase() + '-' + String(lokasiCounter).padStart(2,'0');
    }
}
function bukaTambah(){
    document.getElementById('modalTitle').textContent='Tambah Lokasi';
    document.getElementById('formAction').value='tambah';
    document.getElementById('rowId').value='';
    document.getElementById('fieldKode').value='';
    document.getElementById('fieldNama').value='';
    document.getElementById('fieldTipe').value='';
    document.getElementById('fieldDesk').value='';
    getModal().show();
    setTimeout(()=>document.getElementById('fieldNama').focus(),400);
}
function bukaEdit(id){
    fetch('',{method:'POST',body:new URLSearchParams({action:'get',id})})
    .then(r=>r.json()).then(d=>{
        document.getElementById('modalTitle').textContent='Edit Lokasi';
        document.getElementById('formAction').value='edit';
        document.getElementById('rowId').value=d.id;
        document.getElementById('fieldKode').value=d.kode||'';
        document.getElementById('fieldNama').value=d.nama||'';
        document.getElementById('fieldTipe').value='';
        document.getElementById('fieldDesk').value=d.deskripsi||'';
        getModal().show();
    });
}
function hapus(id, nama){
    Swal.fire({title:'Hapus Lokasi?',html:`Lokasi <strong>${nama}</strong> akan dihapus.`,icon:'warning',showCancelButton:true,confirmButtonColor:'#dc2626',cancelButtonColor:'#6b7280',confirmButtonText:'Ya, Hapus!',cancelButtonText:'Batal'})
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
    if(!nama){showToast('Nama lokasi wajib diisi!','warning');document.getElementById('fieldNama').focus();return;}
    const btn=document.getElementById('btnSimpan');
    btn.disabled=true; btn.innerHTML='<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...';
    fetch('',{method:'POST',body:new URLSearchParams({
        action:document.getElementById('formAction').value,
        id:document.getElementById('rowId').value,
        kode:document.getElementById('fieldKode').value.trim(),
        nama, deskripsi:document.getElementById('fieldDesk').value.trim()
    })}).then(r=>r.json()).then(d=>{
        btn.disabled=false; btn.innerHTML='<i class="bi bi-save me-1"></i>Simpan';
        if(d.success){getModal().hide();showToast(d.message);setTimeout(()=>location.reload(),1200);}
        else showToast(d.message,'error');
    });
}
</script>

<?php require_once '../includes/footer.php'; ?>
