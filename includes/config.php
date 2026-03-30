<?php
// =============================================
// KONFIGURASI DATABASE
// File: includes/config.php
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_inventaris');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'SIM Inventaris');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/inventaris/');

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Koneksi PDO
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    die(json_encode(['error' => true, 'message' => 'Koneksi database gagal: ' . $e->getMessage()]));
}

// =============================================
// FUNGSI HELPER
// =============================================

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function hasRole($role) {
    if (!isLoggedIn()) return false;

    $userRole = $_SESSION['user_role'] ?? '';

    // Jika session role kosong, ambil ulang dari database
    if (empty($userRole) && !empty($_SESSION['user_id'])) {
        global $pdo;
        try {
            $s = $pdo->prepare("SELECT role FROM users WHERE id = ? AND is_active = 1");
            $s->execute([$_SESSION['user_id']]);
            $row = $s->fetch();
            if ($row) {
                $_SESSION['user_role'] = $row['role'];
                $userRole = $row['role'];
            }
        } catch (Exception $e) {}
    }

    if ($userRole === 'admin') return true;
    if (is_array($role)) return in_array($userRole, $role);
    return $userRole === $role;
}

function getCurrentUser() {
    return [
        'id'       => $_SESSION['user_id'] ?? null,
        'nama'     => $_SESSION['user_nama'] ?? '',
        'username' => $_SESSION['user_username'] ?? '',
        'role'     => $_SESSION['user_role'] ?? '',
    ];
}

function logActivity($pdo, $aksi, $tabel = null, $recordId = null, $dataLama = null, $dataBaru = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, aksi, tabel, record_id, data_lama, data_baru, ip_address) VALUES (?,?,?,?,?,?,?)");
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $aksi,
            $tabel,
            $recordId,
            $dataLama ? json_encode($dataLama) : null,
            $dataBaru  ? json_encode($dataBaru)  : null,
            $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    } catch (Exception $e) { /* silent */ }
}

function generateKode($prefix, $pdo, $tabel, $kolomKode) {
    $stmt = $pdo->query("SELECT MAX(CAST(SUBSTRING($kolomKode, " . (strlen($prefix)+1) . ") AS UNSIGNED)) as max_num FROM $tabel WHERE $kolomKode LIKE '$prefix%'");
    $row = $stmt->fetch();
    $num = ($row['max_num'] ?? 0) + 1;
    return $prefix . str_pad($num, 5, '0', STR_PAD_LEFT);
}

function generateNoTransaksi($pdo, $prefix) {
    $tanggal = date('Ymd');
    $kode = $prefix . $tanggal;
    $tabel = ($prefix === 'TM') ? 'transaksi_masuk' : 'transaksi_keluar';
    $stmt = $pdo->prepare("SELECT COUNT(*) as cnt FROM $tabel WHERE no_transaksi LIKE ?");
    $stmt->execute([$kode . '%']);
    $row = $stmt->fetch();
    $num = ($row['cnt'] ?? 0) + 1;
    return $kode . str_pad($num, 4, '0', STR_PAD_LEFT);
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function sanitize($str) {
    return htmlspecialchars(strip_tags(trim($str)), ENT_QUOTES, 'UTF-8');
}

function jsonResponse($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
