<?php
/**
 * CEK SESSION - Halaman debug sementara
 * Akses: http://localhost/inventaris/cek_session.php
 * HAPUS file ini setelah masalah terselesaikan!
 */
require_once 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cek Session</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="p-4" style="background:#f8f9fa;">
<div class="container" style="max-width:700px;">

<h4 class="mb-4">🔍 Debug Session & Akses</h4>

<div class="card mb-3">
  <div class="card-header fw-bold">Session Saat Ini</div>
  <div class="card-body">
    <table class="table table-sm mb-0">
      <tr><th>user_id</th><td><?= $_SESSION['user_id'] ?? '<span class="text-danger">KOSONG</span>' ?></td></tr>
      <tr><th>user_nama</th><td><?= $_SESSION['user_nama'] ?? '<span class="text-danger">KOSONG</span>' ?></td></tr>
      <tr><th>user_username</th><td><?= $_SESSION['user_username'] ?? '<span class="text-danger">KOSONG</span>' ?></td></tr>
      <tr><th>user_role</th><td>
        <?php $role = $_SESSION['user_role'] ?? ''; ?>
        <?= $role ? "<strong class='text-success'>$role</strong>" : "<span class='text-danger'>KOSONG</span>" ?>
      </td></tr>
      <tr><th>isLoggedIn()</th><td><?= isLoggedIn() ? "<span class='text-success'>✅ true</span>" : "<span class='text-danger'>❌ false</span>" ?></td></tr>
    </table>
  </div>
</div>

<div class="card mb-3">
  <div class="card-header fw-bold">Test hasRole()</div>
  <div class="card-body">
    <table class="table table-sm mb-0">
      <tr><th>hasRole('admin')</th><td><?= hasRole('admin') ? "✅ true" : "❌ false" ?></td></tr>
      <tr><th>hasRole('gudang')</th><td><?= hasRole('gudang') ? "✅ true" : "❌ false" ?></td></tr>
      <tr><th>hasRole(['admin','gudang'])</th><td><?= hasRole(['admin','gudang']) ? "✅ true" : "❌ false" ?></td></tr>
    </table>
  </div>
</div>

<?php if (isLoggedIn()): ?>
<div class="card mb-3">
  <div class="card-header fw-bold">Data User di Database</div>
  <div class="card-body">
    <?php
    $stmt = $pdo->prepare("SELECT id, nama, username, role, is_active FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    if ($u):
    ?>
    <table class="table table-sm mb-0">
      <tr><th>id</th><td><?= $u['id'] ?></td></tr>
      <tr><th>nama</th><td><?= $u['nama'] ?></td></tr>
      <tr><th>username</th><td><?= $u['username'] ?></td></tr>
      <tr><th>role (DB)</th><td><strong class="text-primary"><?= $u['role'] ?></strong></td></tr>
      <tr><th>is_active</th><td><?= $u['is_active'] ? '✅ aktif' : '❌ nonaktif' ?></td></tr>
    </table>
    <?php else: ?>
    <div class="text-danger">User ID <?= $_SESSION['user_id'] ?> tidak ditemukan di database!</div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="card mb-3">
  <div class="card-header fw-bold">Semua Session Data</div>
  <div class="card-body">
    <pre style="font-size:12px; margin:0;"><?= htmlspecialchars(print_r($_SESSION, true)) ?></pre>
  </div>
</div>

<div class="d-flex gap-2 mt-3">
  <?php if (!isLoggedIn()): ?>
  <a href="login.php" class="btn btn-primary">Login Dulu</a>
  <?php else: ?>
  <a href="index.php" class="btn btn-success">Ke Dashboard</a>
  <a href="logout.php" class="btn btn-outline-danger">Logout & Login Ulang</a>
  <?php endif; ?>
</div>

<div class="alert alert-warning mt-4" style="font-size:13px;">
  ⚠️ <strong>Hapus file <code>cek_session.php</code> setelah selesai debug!</strong>
</div>

</div>
</body>
</html>
