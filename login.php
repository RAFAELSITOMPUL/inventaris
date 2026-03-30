<?php
require_once 'includes/config.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username && $password) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']       = $user['id'];
            $_SESSION['user_nama']     = $user['nama'];
            $_SESSION['user_username'] = $user['username'];
            $_SESSION['user_role']     = $user['role'];

            // Update last_login
            $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
            logActivity($pdo, 'LOGIN', 'users', $user['id']);

            header('Location: ' . BASE_URL . 'index.php');
            exit;
        } else {
            $error = 'Username atau password salah!';
        }
    } else {
        $error = 'Harap isi username dan password!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – <?= APP_NAME ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #0f172a;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            padding: 20px;
        }
        .login-wrapper {
            display: flex;
            width: 100%;
            max-width: 900px;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 25px 60px rgba(0,0,0,.5);
        }
        .login-left {
            flex: 1;
            background: linear-gradient(135deg, #1a56db 0%, #0e40af 100%);
            padding: 48px 40px;
            display: flex; flex-direction: column; justify-content: space-between;
            color: #fff;
        }
        .login-left h1 { font-size: 28px; font-weight: 800; margin: 0; }
        .login-left p { opacity: .7; font-size: 14px; margin-top: 8px; }
        .feature-list { list-style: none; padding: 0; margin: 0; }
        .feature-list li { display: flex; align-items: center; gap: 10px; padding: 8px 0; font-size: 14px; opacity: .85; }
        .feature-list li i { font-size: 16px; opacity: .7; }
        .login-right {
            width: 380px;
            background: #fff;
            padding: 48px 40px;
        }
        .brand-icon {
            width: 50px; height: 50px;
            background: #1a56db;
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 22px; color: #fff; margin-bottom: 20px;
        }
        h2 { font-size: 22px; font-weight: 800; color: #111827; margin-bottom: 4px; }
        .sub { font-size: 13.5px; color: #6b7280; margin-bottom: 28px; }
        .form-label { font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 5px; }
        .form-control {
            border-radius: 8px; border: 1px solid #d1d5db;
            padding: 10px 14px; font-size: 14px;
        }
        .form-control:focus { border-color: #1a56db; box-shadow: 0 0 0 3px rgba(26,86,219,.12); }
        .btn-login {
            width: 100%; background: #1a56db; color: #fff;
            border: none; border-radius: 8px;
            padding: 12px; font-size: 14px; font-weight: 700;
            cursor: pointer; transition: background .2s;
        }
        .btn-login:hover { background: #1240ab; }
        .alert-err {
            background: #fef2f2; border: 1px solid #fecaca;
            border-radius: 8px; padding: 10px 14px;
            font-size: 13px; color: #991b1b; margin-bottom: 20px;
        }
        .info-box {
            background: #eff6ff; border: 1px solid #bfdbfe;
            border-radius: 8px; padding: 12px 14px;
            font-size: 12.5px; color: #1e40af; margin-top: 20px;
        }
        .input-wrap { position: relative; }
        .toggle-pw {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; color: #9ca3af; cursor: pointer;
        }
        @media (max-width: 700px) {
            .login-left { display: none; }
            .login-right { width: 100%; border-radius: 20px; }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <div class="login-left">
        <div>
            <h1>Sistem Inventaris Barang</h1>
            <p>Kelola stok gudang Anda dengan mudah dan efisien</p>
        </div>
        <ul class="feature-list">
            <li><i class="bi bi-check-circle-fill"></i> CRUD Barang & Master Data</li>
            <li><i class="bi bi-check-circle-fill"></i> Transaksi Stok Masuk & Keluar</li>
            <li><i class="bi bi-check-circle-fill"></i> Notifikasi Stok Menipis</li>
            <li><i class="bi bi-check-circle-fill"></i> Generator & Scanner Barcode</li>
            <li><i class="bi bi-check-circle-fill"></i> Laporan & Export Excel/PDF</li>
            <li><i class="bi bi-check-circle-fill"></i> Multi User & Activity Log</li>
            <li><i class="bi bi-check-circle-fill"></i> Import Data dari Excel</li>
        </ul>
        <div style="opacity:.4; font-size:12px;"><?= APP_NAME ?> v<?= APP_VERSION ?> © <?= date('Y') ?></div>
    </div>

    <div class="login-right">
        <div class="brand-icon"><i class="bi bi-boxes"></i></div>
        <h2>Selamat Datang</h2>
        <p class="sub">Silakan masuk ke akun Anda untuk melanjutkan</p>

        <?php if ($error): ?>
        <div class="alert-err"><i class="bi bi-exclamation-circle me-2"></i><?= sanitize($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Masukkan username" value="<?= sanitize($_POST['username'] ?? '') ?>" required autofocus>
            </div>
            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-wrap">
                    <input type="password" name="password" id="pwInput" class="form-control pe-5" placeholder="Masukkan password" required>
                    <button type="button" class="toggle-pw" onclick="togglePw()"><i class="bi bi-eye" id="pwIcon"></i></button>
                </div>
            </div>
            <button type="submit" class="btn-login">Masuk <i class="bi bi-arrow-right ms-1"></i></button>
        </form>

        <div class="info-box">
            <strong>Default Login:</strong><br>
            Username: <code>admin</code> &nbsp;|&nbsp; Password: <code>admin123</code>
        </div>
    </div>
</div>

<script>
function togglePw() {
    const inp = document.getElementById('pwInput');
    const ico = document.getElementById('pwIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
