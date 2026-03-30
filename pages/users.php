<?php
// pages/users.php
require_once '../includes/config.php';
$pageTitle  = 'Manajemen User';
$activePage = 'users';
if (!hasRole('admin')) { header('Location: ../index.php'); exit; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['tambah','edit'])) {
        $nama     = sanitize($_POST['nama']);
        $username = sanitize($_POST['username']);
        $email    = sanitize($_POST['email'] ?? '');
        $role     = $_POST['role'] ?? 'viewer';
        $password = $_POST['password'] ?? '';

        try {
            if ($action === 'tambah') {
                if (!$password) jsonResponse(['success'=>false,'message'=>'Password wajib diisi!']);
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare("INSERT INTO users (nama,username,password,email,role) VALUES (?,?,?,?,?)")->execute([$nama,$username,$hash,$email,$role]);
                jsonResponse(['success'=>true,'message'=>'User berhasil ditambahkan']);
            } else {
                $id = (int)$_POST['id'];
                if ($password) {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $pdo->prepare("UPDATE users SET nama=?,username=?,password=?,email=?,role=? WHERE id=?")->execute([$nama,$username,$hash,$email,$role,$id]);
                } else {
                    $pdo->prepare("UPDATE users SET nama=?,username=?,email=?,role=? WHERE id=?")->execute([$nama,$username,$email,$role,$id]);
                }
                jsonResponse(['success'=>true,'message'=>'User berhasil diperbarui']);
            }
        } catch (PDOException $e) { jsonResponse(['success'=>false,'message'=>$e->getMessage()]); }
    }
    if ($action === 'hapus') {
        $id = (int)$_POST['id'];
        if ($id == $_SESSION['user_id']) jsonResponse(['success'=>false,'message'=>'Tidak bisa hapus akun sendiri!']);
        $pdo->prepare("UPDATE users SET is_active=0 WHERE id=?")->execute([$id]);
        jsonResponse(['success'=>true,'message'=>'User dinonaktifkan']);
    }
    if ($action === 'get') {
        $stmt = $pdo->prepare("SELECT id,nama,username,email,role FROM users WHERE id=?");
        $stmt->execute([(int)$_POST['id']]);
        jsonResponse($stmt->fetch());
    }
}

$users = $pdo->query("SELECT * FROM users WHERE is_active=1 ORDER BY nama")->fetchAll();
require_once '../includes/header.php';
?>
<div class="d-flex align-items-center gap-3 mb-4">
    <div class="flex-grow-1"><h5 class="fw-800 mb-0">Manajemen User</h5></div>
    <button class="btn btn-primary" onclick="bukaTambah()"><i class="bi bi-plus-lg me-1"></i>Tambah User</button>
</div>
<div class="card">
    <div class="card-body p-0">
        <table class="table datatable mb-0">
            <thead><tr><th>#</th><th>Nama</th><th>Username</th><th>Email</th><th>Role</th><th>Last Login</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($users as $i => $u): ?>
            <tr>
                <td><?= $i+1 ?></td>
                <td><?= sanitize($u['nama']) ?></td>
                <td class="mono"><?= sanitize($u['username']) ?></td>
                <td><?= sanitize($u['email'] ?? '-') ?></td>
                <td><span class="badge <?= $u['role']==='admin'?'bg-danger':($u['role']==='gudang'?'bg-warning text-dark':'bg-secondary') ?>"><?= ucfirst($u['role']) ?></span></td>
                <td><?= $u['last_login'] ? date('d/m/Y H:i', strtotime($u['last_login'])) : '-' ?></td>
                <td>
                    <button class="btn btn-sm btn-outline-warning me-1" onclick="bukaEdit(<?= $u['id'] ?>)"><i class="bi bi-pencil"></i></button>
                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                    <button class="btn btn-sm btn-outline-danger" onclick="hapusUser(<?= $u['id'] ?>)"><i class="bi bi-trash"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalUser" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="modalTitle">Tambah User</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="formUser">
        <div class="modal-body">
          <input type="hidden" name="action" id="formAction" value="tambah">
          <input type="hidden" name="id" id="userId">
          <div class="row g-3">
            <div class="col-12"><label class="form-label">Nama Lengkap</label><input type="text" name="nama" id="userName" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Username</label><input type="text" name="username" id="userUsername" class="form-control" required></div>
            <div class="col-md-6"><label class="form-label">Role</label>
              <select name="role" id="userRole" class="form-select">
                <option value="viewer">Viewer</option>
                <option value="gudang">Gudang</option>
                <option value="admin">Admin</option>
              </select>
            </div>
            <div class="col-12"><label class="form-label">Email</label><input type="email" name="email" id="userEmail" class="form-control"></div>
            <div class="col-12"><label class="form-label">Password <span id="pwNote" class="text-secondary fw-normal" style="font-size:12px;">(kosongkan jika tidak diubah)</span></label><input type="password" name="password" id="userPassword" class="form-control"></div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>
</div>
<script>
function getModal(){return bootstrap.Modal.getOrCreateInstance(document.getElementById('modalUser'));}
function bukaTambah(){document.getElementById('modalTitle').textContent='Tambah User';document.getElementById('formAction').value='tambah';document.getElementById('formUser').reset();document.getElementById('userId').value='';document.getElementById('pwNote').style.display='none';getModal().show();}
function bukaEdit(id){fetch('',{method:'POST',body:new URLSearchParams({action:'get',id})}).then(r=>r.json()).then(d=>{document.getElementById('modalTitle').textContent='Edit User';document.getElementById('formAction').value='edit';document.getElementById('userId').value=d.id;document.getElementById('userName').value=d.nama||'';document.getElementById('userUsername').value=d.username||'';document.getElementById('userEmail').value=d.email||'';document.getElementById('userRole').value=d.role||'viewer';document.getElementById('userPassword').value='';document.getElementById('pwNote').style.display='';getModal().show();});}
function hapusUser(id){konfirmasiHapus(null,()=>{fetch('',{method:'POST',body:new URLSearchParams({action:'hapus',id})}).then(r=>r.json()).then(d=>{if(d.success){showToast(d.message);setTimeout(()=>location.reload(),1200);}else showToast(d.message,'error');});});}
$(document).ready(function(){$('#formUser').on('submit',function(e){e.preventDefault();fetch('',{method:'POST',body:new URLSearchParams(new FormData(this))}).then(r=>r.json()).then(d=>{if(d.success){getModal().hide();showToast(d.message);setTimeout(()=>location.reload(),1200);}else showToast(d.message,'error');});});});
</script>
<?php require_once '../includes/footer.php'; ?>
