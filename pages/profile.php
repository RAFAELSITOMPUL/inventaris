<?php
// pages/profile.php
require_once '../includes/config.php';
$pageTitle  = 'Profil Saya';
$activePage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = sanitize($_POST['nama'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $pwLama  = $_POST['pw_lama'] ?? '';
    $pwBaru  = $_POST['pw_baru'] ?? '';
    $pwKonfirm = $_POST['pw_konfirm'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    // Update profil
    $pdo->prepare("UPDATE users SET nama=?, email=? WHERE id=?")->execute([$nama, $email, $_SESSION['user_id']]);
    $_SESSION['user_nama'] = $nama;

    // Update password jika diisi
    if ($pwLama && $pwBaru) {
        if (!password_verify($pwLama, $user['password'])) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Password lama tidak sesuai!'];
        } elseif ($pwBaru !== $pwKonfirm) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Konfirmasi password tidak cocok!'];
        } else {
            $hash = password_hash($pwBaru, PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE id=?")->execute([$hash, $_SESSION['user_id']]);
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Password berhasil diperbarui!'];
        }
    } else {
        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Profil berhasil diperbarui!'];
    }

    header('Location: profile.php');
    exit;
}

$flashMessage = null;
if (isset($_SESSION['flash'])) {
    $flashMessage = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$_SESSION['user_id']]);
$userData = $stmt->fetch();

require_once '../includes/header.php';
?>
<div class="mb-4"><h5 class="fw-800 mb-1">Profil Saya</h5></div>
<div class="row g-3">
    <div class="col-md-4">
        <div class="card text-center p-4">
            <div style="width:80px;height:80px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:32px;color:#fff;font-weight:800;margin:0 auto 16px;">
                <?= strtoupper(substr($userData['nama'], 0, 1)) ?>
            </div>
            <div class="fw-bold fs-5"><?= sanitize($userData['nama']) ?></div>
            <div class="text-secondary"><?= sanitize($userData['username']) ?></div>
            <span class="badge <?= $userData['role']==='admin'?'bg-danger':($userData['role']==='gudang'?'bg-warning text-dark':'bg-secondary') ?> mt-2"><?= ucfirst($userData['role']) ?></span>
            <hr>
            <div style="font-size:13px; color:var(--text-secondary);">
                <div>Email: <?= sanitize($userData['email'] ?? '-') ?></div>
                <div class="mt-1">Last login: <?= $userData['last_login'] ? date('d/m/Y H:i', strtotime($userData['last_login'])) : '-' ?></div>
                <div class="mt-1">Bergabung: <?= date('d/m/Y', strtotime($userData['created_at'])) ?></div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-gear text-primary"></i> Edit Profil</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?= sanitize($userData['nama']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= sanitize($userData['email'] ?? '') ?>">
                        </div>
                        <div class="col-12"><hr><div class="fw-bold mb-2">Ganti Password <span class="text-secondary fw-normal" style="font-size:12px;">(kosongkan jika tidak diubah)</span></div></div>
                        <div class="col-md-4">
                            <label class="form-label">Password Lama</label>
                            <input type="password" name="pw_lama" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="pw_baru" class="form-control">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Konfirmasi Password</label>
                            <input type="password" name="pw_konfirm" class="form-control">
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i>Simpan Perubahan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require_once '../includes/footer.php'; ?>
