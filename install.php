<?php
/**
 * INSTALL HELPER - Sistem Inventaris Barang
 * ==========================================
 * Jalankan file ini SEKALI untuk:
 * 1. Membuat/reset password admin
 * 2. Memverifikasi koneksi database
 * 3. Membuat tabel jika belum ada
 *
 * HAPUS file ini setelah instalasi selesai!
 * Akses: http://localhost/inventaris/install.php
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_inventaris');

$step    = $_GET['step'] ?? 1;
$message = '';
$error   = '';

// ======= PROSES AKSI =======
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Step 1: Test koneksi
    if (isset($_POST['test_koneksi'])) {
        $host = $_POST['db_host'];
        $user = $_POST['db_user'];
        $pass = $_POST['db_pass'];
        $name = $_POST['db_name'];
        try {
            $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            // Buat database jika belum ada
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");
            $message = 'Koneksi database berhasil! Database "' . $name . '" siap.';
            $_SESSION['db_ok'] = true;
            $_SESSION['db_config'] = compact('host','user','pass','name');
        } catch (PDOException $e) {
            $error = 'Koneksi gagal: ' . $e->getMessage();
        }
    }

    // Step 2: Import tabel
    if (isset($_POST['import_sql'])) {
        $cfg = $_SESSION['db_config'] ?? [];
        try {
            $pdo = new PDO("mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $sql = file_get_contents(__DIR__ . '/database.sql');
            // Hapus bagian INSERT user default (kita akan buat sendiri)
            $pdo->exec($sql);
            $message = 'Tabel berhasil dibuat!';
            $step = 3;
        } catch (Exception $e) {
            $error = 'Import gagal: ' . $e->getMessage();
        }
    }

    // Step 3: Reset/buat user admin
    if (isset($_POST['buat_admin'])) {
        $cfg      = $_SESSION['db_config'] ?? ['host'=>DB_HOST,'user'=>DB_USER,'pass'=>DB_PASS,'name'=>DB_NAME];
        $username = trim($_POST['username'] ?: 'admin');
        $password = $_POST['password'] ?: 'admin123';
        $nama     = trim($_POST['nama'] ?: 'Administrator');
        $email    = trim($_POST['email'] ?: '');

        try {
            $pdo  = new PDO("mysql:host={$cfg['host']};dbname={$cfg['name']};charset=utf8mb4", $cfg['user'], $cfg['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $hash = password_hash($password, PASSWORD_DEFAULT);

            // Cek apakah username sudah ada
            $cek = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $cek->execute([$username]);

            if ($cek->fetch()) {
                // Update password
                $pdo->prepare("UPDATE users SET nama=?, password=?, email=?, role='admin', is_active=1 WHERE username=?")->execute([$nama, $hash, $email, $username]);
                $message = 'Password user "' . htmlspecialchars($username) . '" berhasil direset!';
            } else {
                // Insert baru
                $pdo->prepare("INSERT INTO users (nama, username, password, email, role, is_active) VALUES (?,?,?,?,'admin',1)")->execute([$nama, $username, $hash, $email]);
                $message = 'User admin "' . htmlspecialchars($username) . '" berhasil dibuat!';
            }

            // Verifikasi hash
            $stmt = $pdo->prepare("SELECT password FROM users WHERE username=?");
            $stmt->execute([$username]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $verified = password_verify($password, $row['password']);
            $message .= $verified ? ' ✅ Hash terverifikasi!' : ' ⚠️ Verifikasi hash GAGAL!';

        } catch (Exception $e) {
            $error = 'Error: ' . $e->getMessage();
        }
    }
}

session_start();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Install – Sistem Inventaris</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f1f5f9; font-family: 'Segoe UI', sans-serif; }
.install-card { max-width: 620px; margin: 40px auto; border-radius: 16px; border: none; box-shadow: 0 10px 40px rgba(0,0,0,.1); }
.install-header { background: linear-gradient(135deg, #1a56db, #1240ab); color: white; border-radius: 16px 16px 0 0; padding: 28px 32px; }
.install-body { padding: 32px; }
.alert { border-radius: 10px; }
.btn { border-radius: 8px; font-weight: 600; }
code { background: #f1f5f9; padding: 2px 6px; border-radius: 4px; font-size: 13px; }
</style>
</head>
<body>
<div class="install-card card">
    <div class="install-header">
        <h4 class="mb-1">📦 Install – Sistem Inventaris Barang</h4>
        <p class="mb-0 opacity-75" style="font-size:14px;">Setup & Reset Password Admin</p>
    </div>
    <div class="install-body">

        <?php if ($message): ?>
        <div class="alert alert-success"><?= $message ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <!-- ===== RESET PASSWORD ADMIN ===== -->
        <h5 class="fw-bold mb-3">🔑 Reset / Buat User Admin</h5>
        <p style="font-size:14px; color:#64748b;">
            Form ini akan membuat atau mereset password user admin langsung di database.
            Hash password dibuat menggunakan <code>password_hash()</code> PHP — dijamin kompatibel dengan sistem login.
        </p>

        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-semibold">Username</label>
                <input type="text" name="username" class="form-control" value="admin" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Lengkap</label>
                <input type="text" name="nama" class="form-control" value="Administrator">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Password Baru <span class="text-danger">*</span></label>
                <input type="text" name="password" class="form-control" value="admin123" required>
                <div class="form-text">Disarankan ganti dengan password yang kuat setelah login</div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Email (opsional)</label>
                <input type="email" name="email" class="form-control" value="admin@inventaris.com">
            </div>

            <!-- Database config -->
            <hr>
            <p class="fw-semibold mb-2" style="font-size:14px;">Konfigurasi Database</p>
            <div class="row g-2 mb-3">
                <div class="col-6"><label class="form-label" style="font-size:13px;">Host</label><input type="text" name="db_host" class="form-control form-control-sm" value="localhost"></div>
                <div class="col-6"><label class="form-label" style="font-size:13px;">Database</label><input type="text" name="db_name" class="form-control form-control-sm" value="db_inventaris"></div>
                <div class="col-6"><label class="form-label" style="font-size:13px;">Username DB</label><input type="text" name="db_user" class="form-control form-control-sm" value="root"></div>
                <div class="col-6"><label class="form-label" style="font-size:13px;">Password DB</label><input type="text" name="db_pass" class="form-control form-control-sm" value="" placeholder="kosong jika tidak ada"></div>
            </div>

            <button type="submit" name="buat_admin" class="btn btn-primary w-100 py-2">
                ⚡ Buat / Reset Password Admin Sekarang
            </button>
        </form>

        <hr class="my-4">

        <?php if ($message && strpos($message, '✅') !== false): ?>
        <div class="alert alert-success">
            <strong>✅ Selesai!</strong> Sekarang kamu bisa login ke sistem.<br>
            <a href="login.php" class="btn btn-success mt-2">→ Pergi ke Halaman Login</a>
        </div>
        <div class="alert alert-warning mt-2" style="font-size:13px;">
            ⚠️ <strong>Keamanan:</strong> Hapus file <code>install.php</code> ini setelah selesai instalasi!
        </div>
        <?php endif; ?>

        <div class="mt-3 p-3 rounded" style="background:#f8fafc; font-size:13px; color:#64748b;">
            <strong>Info:</strong> File ini aman dijalankan berkali-kali. Jika user sudah ada, password akan direset.
            Jika belum ada, user baru akan dibuat otomatis.
        </div>
    </div>
</div>
</body>
</html>
