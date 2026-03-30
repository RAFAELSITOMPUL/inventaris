<?php
requireLogin();
$user = getCurrentUser();

$stmtNotif  = $pdo->query("SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum AND stok_minimum > 0 AND is_active = 1");
$notifCount = $stmtNotif->fetchColumn() ?? 0;

$ap = $activePage ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?? APP_NAME ?></title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://cdn.datatables.net/1.13.7/css/dataTables.bootstrap5.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════
   ROOT & RESET
═══════════════════════════════════════════ */
:root {
  --sb-w: 240px;
  --sb-mini: 64px;
  --sb-bg: #16181d;
  --sb-border: rgba(255,255,255,.06);
  --sb-text: rgba(255,255,255,.5);
  --sb-text-hover: rgba(255,255,255,.9);
  --sb-active-bg: rgba(99,102,241,.18);
  --sb-active-text: #818cf8;
  --sb-section: rgba(255,255,255,.2);
  --accent: #6366f1;
  --accent-dark: #4f46e5;
  --accent-light: #eef2ff;
  --top-h: 58px;
  --page-bg: #f4f6fb;
  --card-bg: #fff;
  --border: #e8eaf0;
  --text: #1e2330;
  --text-2: #6b7280;
  --text-3: #9ca3af;
  --radius: 10px;
  --shadow: 0 1px 4px rgba(0,0,0,.06), 0 4px 16px rgba(0,0,0,.04);
  --shadow-md: 0 4px 24px rgba(0,0,0,.08);
  --mono: 'JetBrains Mono', monospace;
  --sans: 'Inter', sans-serif;
  --transition: .22s cubic-bezier(.4,0,.2,1);
}

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
  font-family: var(--sans);
  background: var(--page-bg);
  color: var(--text);
  font-size: 13.5px;
  overflow-x: hidden;
  -webkit-font-smoothing: antialiased;
}

/* ═══════════════════════════════════════════
   SIDEBAR WRAPPER
═══════════════════════════════════════════ */
#sidebar {
  position: fixed;
  top: 0; left: 0;
  width: var(--sb-w);
  height: 100vh;
  background: var(--sb-bg);
  display: flex;
  flex-direction: column;
  z-index: 1050;
  transition: width var(--transition), transform var(--transition);
  overflow: hidden;
}

body.sb-mini #sidebar { width: var(--sb-mini); }
body.sb-mini #sidebar .sb-label,
body.sb-mini #sidebar .sb-section-label,
body.sb-mini #sidebar .sb-brand-text,
body.sb-mini #sidebar .sb-badge,
body.sb-mini #sidebar .sb-user-info,
body.sb-mini #sidebar .sb-chevron { opacity: 0; width: 0; overflow: hidden; white-space: nowrap; }
body.sb-mini #sidebar .sb-user-logout { opacity: 0; pointer-events: none; }
body.sb-mini #sidebar .nav-item a { justify-content: center; padding: 10px; }
body.sb-mini #sidebar .nav-item a i { margin: 0; width: auto; }
body.sb-mini #sidebar .sb-section { margin-top: 8px; }
body.sb-mini #sidebar .sb-section-label { height: 0; margin: 0; padding: 0; }
body.sb-mini #sidebar .sb-separator { margin: 0 8px; }
body.sb-mini #sidebar .sb-group-children { display: none !important; }

/* ── Brand ── */
.sb-brand {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 18px 16px 14px;
  border-bottom: 1px solid var(--sb-border);
  flex-shrink: 0;
  min-height: 62px;
  cursor: pointer;
  user-select: none;
}
.sb-brand:hover .sb-brand-icon { background: var(--accent-dark); }
.sb-brand-icon {
  width: 34px; height: 34px;
  background: var(--accent);
  border-radius: 9px;
  display: flex; align-items: center; justify-content: center;
  font-size: 16px; color: #fff;
  flex-shrink: 0;
  transition: background var(--transition);
}
.sb-brand-text { flex: 1; overflow: hidden; white-space: nowrap; transition: opacity var(--transition), width var(--transition); }
.sb-brand-name { color: #fff; font-weight: 700; font-size: 13.5px; letter-spacing: -.01em; line-height: 1.2; }
.sb-brand-sub  { color: rgba(255,255,255,.3); font-size: 10.5px; font-weight: 400; margin-top: 1px; }

/* ── Nav scroll area ── */
.sb-nav {
  flex: 1;
  overflow-y: auto;
  overflow-x: hidden;
  padding: 10px 8px 16px;
  scrollbar-width: none;
}
.sb-nav::-webkit-scrollbar { display: none; }

/* ── Section labels ── */
.sb-section { margin-top: 4px; }
.sb-section-label {
  font-size: 9.5px;
  font-weight: 700;
  letter-spacing: .1em;
  text-transform: uppercase;
  color: var(--sb-section);
  padding: 10px 10px 4px;
  white-space: nowrap;
  overflow: hidden;
  transition: opacity var(--transition), height var(--transition);
  line-height: 1.4;
}

/* ── Nav item ── */
.nav-item { margin-bottom: 1px; }

.nav-item > a, .sb-group-trigger {
  display: flex;
  align-items: center;
  gap: 9px;
  padding: 8px 10px;
  border-radius: 8px;
  color: var(--sb-text);
  text-decoration: none;
  font-size: 13px;
  font-weight: 500;
  transition: background var(--transition), color var(--transition);
  cursor: pointer;
  border: none;
  background: none;
  width: 100%;
  white-space: nowrap;
  overflow: hidden;
  position: relative;
}
.nav-item > a:hover, .sb-group-trigger:hover {
  background: rgba(255,255,255,.06);
  color: var(--sb-text-hover);
}
.nav-item > a.active {
  background: var(--sb-active-bg);
  color: var(--sb-active-text);
}
.nav-item > a.active i { color: var(--sb-active-text); }
.nav-item > a i, .sb-group-trigger i {
  font-size: 15px;
  width: 20px;
  flex-shrink: 0;
  transition: color var(--transition);
  text-align: center;
}

/* ── Label ── */
.sb-label {
  flex: 1;
  overflow: hidden;
  white-space: nowrap;
  transition: opacity var(--transition), width var(--transition);
}

/* ── Badge ── */
.sb-badge {
  background: #ef4444;
  color: #fff;
  font-size: 9.5px;
  font-weight: 700;
  padding: 1px 6px;
  border-radius: 20px;
  flex-shrink: 0;
  white-space: nowrap;
  transition: opacity var(--transition);
  margin-left: auto;
}

/* ── Chevron ── */
.sb-chevron {
  font-size: 11px;
  margin-left: auto;
  transition: transform var(--transition), opacity var(--transition);
  flex-shrink: 0;
  color: rgba(255,255,255,.25);
}
.sb-group.open > .sb-group-trigger .sb-chevron { transform: rotate(90deg); }
.sb-group.open > .sb-group-trigger { color: rgba(255,255,255,.75); }

/* ── Group children ── */
.sb-group-children {
  overflow: hidden;
  max-height: 0;
  transition: max-height .28s cubic-bezier(.4,0,.2,1);
  padding-left: 12px;
}
.sb-group.open > .sb-group-children { max-height: 400px; }
.sb-group-children .nav-item > a {
  font-size: 12.5px;
  padding: 7px 10px;
  gap: 8px;
}
.sb-group-children .nav-item > a i { font-size: 13px; width: 17px; }

/* ── Separator ── */
.sb-separator {
  height: 1px;
  background: var(--sb-border);
  margin: 8px 6px;
}

/* ── Tooltip for mini mode ── */
body.sb-mini .nav-item > a,
body.sb-mini .sb-group-trigger { position: relative; }
body.sb-mini .nav-item > a::after,
body.sb-mini .sb-group-trigger::after {
  content: attr(data-tip);
  position: absolute;
  left: calc(100% + 12px);
  top: 50%; transform: translateY(-50%);
  background: #1e2330;
  color: #fff;
  font-size: 12px;
  font-weight: 500;
  white-space: nowrap;
  padding: 5px 10px;
  border-radius: 6px;
  pointer-events: none;
  opacity: 0;
  z-index: 9999;
  box-shadow: 0 4px 12px rgba(0,0,0,.25);
  transition: opacity .15s;
}
body.sb-mini .nav-item > a:hover::after,
body.sb-mini .sb-group-trigger:hover::after { opacity: 1; }

/* ── User panel ── */
.sb-user {
  border-top: 1px solid var(--sb-border);
  padding: 12px 10px;
  display: flex;
  align-items: center;
  gap: 9px;
  flex-shrink: 0;
  min-height: 60px;
  overflow: hidden;
}
.sb-avatar {
  width: 32px; height: 32px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), #8b5cf6);
  display: flex; align-items: center; justify-content: center;
  color: #fff;
  font-weight: 700;
  font-size: 13px;
  flex-shrink: 0;
}
.sb-user-info { flex: 1; overflow: hidden; white-space: nowrap; transition: opacity var(--transition); }
.sb-user-name  { color: rgba(255,255,255,.85); font-size: 12.5px; font-weight: 600; overflow: hidden; text-overflow: ellipsis; }
.sb-user-role  { color: rgba(255,255,255,.3); font-size: 10.5px; margin-top: 1px; }
.sb-user-logout {
  width: 28px; height: 28px;
  border-radius: 7px;
  display: flex; align-items: center; justify-content: center;
  color: rgba(255,255,255,.3);
  text-decoration: none;
  transition: background var(--transition), color var(--transition), opacity var(--transition);
  flex-shrink: 0;
}
.sb-user-logout:hover { background: rgba(239,68,68,.18); color: #f87171; }

/* ═══════════════════════════════════════════
   MAIN CONTENT
═══════════════════════════════════════════ */
#main-wrap {
  margin-left: var(--sb-w);
  min-height: 100vh;
  transition: margin var(--transition);
  display: flex;
  flex-direction: column;
}
body.sb-mini #main-wrap { margin-left: var(--sb-mini); }

/* ── Topbar ── */
#topbar {
  height: var(--top-h);
  background: var(--card-bg);
  border-bottom: 1px solid var(--border);
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 0 20px;
  position: sticky; top: 0;
  z-index: 1040;
  flex-shrink: 0;
}
.top-toggle {
  width: 34px; height: 34px;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: none;
  display: flex; align-items: center; justify-content: center;
  color: var(--text-2);
  cursor: pointer;
  font-size: 17px;
  transition: background var(--transition), color var(--transition), border-color var(--transition);
  flex-shrink: 0;
}
.top-toggle:hover { background: var(--accent-light); color: var(--accent); border-color: #c7d2fe; }

.top-breadcrumb { flex: 1; }
.top-page { font-weight: 600; font-size: 15px; color: var(--text); }
.top-sub   { font-size: 11.5px; color: var(--text-3); margin-top: 1px; }

.top-actions { display: flex; align-items: center; gap: 8px; }
.top-btn {
  width: 34px; height: 34px;
  border-radius: 8px;
  border: 1px solid var(--border);
  background: none;
  display: flex; align-items: center; justify-content: center;
  color: var(--text-2);
  cursor: pointer;
  font-size: 16px;
  position: relative;
  text-decoration: none;
  transition: background var(--transition), color var(--transition), border-color var(--transition);
}
.top-btn:hover { background: var(--accent-light); color: var(--accent); border-color: #c7d2fe; }
.top-btn .notif-dot {
  position: absolute;
  top: 5px; right: 5px;
  width: 7px; height: 7px;
  background: #ef4444;
  border-radius: 50%;
  border: 2px solid #fff;
}

.top-divider { width: 1px; height: 22px; background: var(--border); }

.top-user {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  border-radius: 8px;
  padding: 4px 8px 4px 4px;
  transition: background var(--transition);
  border: none; background: none;
}
.top-user:hover { background: var(--accent-light); }
.top-user-avatar {
  width: 30px; height: 30px;
  border-radius: 50%;
  background: linear-gradient(135deg, var(--accent), #8b5cf6);
  display: flex; align-items: center; justify-content: center;
  color: #fff; font-weight: 700; font-size: 12px;
}
.top-user-name { font-size: 12.5px; font-weight: 600; color: var(--text); }
.top-user-role { font-size: 10.5px; color: var(--text-3); }

/* ── Page Content ── */
.page-content { padding: 22px 24px; flex: 1; }

/* ── Overlay mobile ── */
#sb-overlay {
  display: none;
  position: fixed;
  inset: 0;
  background: rgba(0,0,0,.45);
  z-index: 1049;
  backdrop-filter: blur(2px);
}

/* ═══════════════════════════════════════════
   CARDS & COMPONENTS
═══════════════════════════════════════════ */
.card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
}
.card-header {
  background: none;
  border-bottom: 1px solid var(--border);
  padding: 14px 18px;
  font-weight: 600;
  font-size: 13.5px;
  display: flex;
  align-items: center;
  gap: 8px;
}
.card-body { padding: 18px; }

/* Stat cards */
.stat-card {
  background: var(--card-bg);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 18px 20px;
  box-shadow: var(--shadow);
  transition: transform .2s, box-shadow .2s;
}
.stat-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-md); }
.stat-icon {
  width: 42px; height: 42px;
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 19px;
  margin-bottom: 12px;
}
.stat-value { font-size: 24px; font-weight: 700; line-height: 1; letter-spacing: -.02em; }
.stat-label { font-size: 12px; color: var(--text-2); margin-top: 4px; font-weight: 500; }

/* Tables */
.table th {
  font-size: 11.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: var(--text-2);
  background: #f8f9fc;
  border-bottom: 1px solid var(--border);
  padding: 10px 14px;
  white-space: nowrap;
}
.table td { padding: 10px 14px; vertical-align: middle; font-size: 13px; border-bottom: 1px solid #f0f2f7; }
.table tbody tr:last-child td { border-bottom: none; }
.table tbody tr:hover td { background: #f8f9fc; }

/* Badges stok */
.badge-stok { padding: 3px 9px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; }
.stok-ok     { background: #dcfce7; color: #15803d; }
.stok-low    { background: #fef9c3; color: #854d0e; }
.stok-habis  { background: #fee2e2; color: #991b1b; }

/* Buttons */
.btn { font-size: 13px; font-weight: 600; border-radius: 8px; padding: 7px 14px; transition: all .18s; }
.btn-primary { background: var(--accent); border-color: var(--accent); color: #fff; }
.btn-primary:hover { background: var(--accent-dark); border-color: var(--accent-dark); color: #fff; }
.btn-sm { padding: 4px 10px; font-size: 12px; }

/* Forms */
.form-control, .form-select {
  border-radius: 8px;
  border: 1.5px solid #e5e7eb;
  font-size: 13px;
  padding: 8px 12px;
  transition: border-color .18s, box-shadow .18s;
  background: #fff;
}
.form-control:focus, .form-select:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(99,102,241,.12);
  outline: none;
}
.form-label { font-weight: 600; font-size: 12.5px; color: #374151; margin-bottom: 5px; display: block; }

/* Modal */
.modal-content { border-radius: 12px; border: none; box-shadow: 0 20px 60px rgba(0,0,0,.15); }
.modal-header  { border-bottom: 1px solid var(--border); padding: 16px 20px; }
.modal-title   { font-weight: 700; font-size: 15px; }
.modal-body    { padding: 20px; }
.modal-footer  { border-top: 1px solid var(--border); padding: 14px 20px; }

/* Misc */
.mono { font-family: var(--mono); font-size: 12px; }
.empty-state { text-align: center; padding: 48px 24px; color: var(--text-3); }
.empty-state i { font-size: 44px; opacity: .25; display: block; margin-bottom: 10px; }
.empty-state p { margin: 0; font-size: 13.5px; }
.alert-stok-habis { background: #fef2f2; border: 1px solid #fecaca; border-radius: var(--radius); padding: 12px 16px; display: flex; align-items: center; gap: 10px; font-size: 13px; }
.fw-600 { font-weight: 600; }

/* ═══════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════ */
@media (max-width: 991px) {
  #sidebar { transform: translateX(-100%); width: var(--sb-w) !important; }
  #sidebar.mobile-open { transform: translateX(0); }
  #main-wrap { margin-left: 0 !important; }
  body.sb-mini #sidebar { transform: translateX(-100%); }
  #sb-overlay.show { display: block; }
}
</style>
</head>
<body>

<div id="sb-overlay" onclick="closeSidebar()"></div>

<!-- ══════════════════════ SIDEBAR ══════════════════════ -->
<aside id="sidebar">

  <!-- Brand / Toggle -->
  <div class="sb-brand" onclick="toggleMini()" title="Klik untuk perkecil/perbesar">
    <div class="sb-brand-icon"><i class="bi bi-boxes"></i></div>
    <div class="sb-brand-text">
      <div class="sb-brand-name"><?= APP_NAME ?></div>
      <div class="sb-brand-sub">v<?= APP_VERSION ?> · Sistem Inventaris</div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sb-nav" id="sbNav">

    <!-- UTAMA -->
    <div class="sb-section">
      <div class="sb-section-label">Utama</div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>index.php"
           class="<?= $ap==='dashboard'?'active':'' ?>"
           data-tip="Dashboard">
          <i class="bi bi-speedometer2"></i>
          <span class="sb-label">Dashboard</span>
        </a>
      </div>
    </div>

    <div class="sb-separator"></div>

    <!-- MASTER DATA (collapsible) -->
    <div class="sb-section">
      <div class="sb-section-label">Master Data</div>
      <div class="sb-group <?= in_array($ap,['barang','kategori','supplier','satuan','lokasi'])?'open':'' ?>" id="grpMaster">
        <button class="sb-group-trigger" onclick="toggleGroup('grpMaster')" data-tip="Master Data">
          <i class="bi bi-database"></i>
          <span class="sb-label">Master Data</span>
          <i class="bi bi-chevron-right sb-chevron"></i>
        </button>
        <div class="sb-group-children">
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/barang.php" class="<?= $ap==='barang'?'active':'' ?>" data-tip="Data Barang">
              <i class="bi bi-box-seam"></i><span class="sb-label">Data Barang</span>
            </a>
          </div>
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/kategori.php" class="<?= $ap==='kategori'?'active':'' ?>" data-tip="Kategori">
              <i class="bi bi-tag"></i><span class="sb-label">Kategori</span>
            </a>
          </div>
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/supplier.php" class="<?= $ap==='supplier'?'active':'' ?>" data-tip="Supplier">
              <i class="bi bi-truck"></i><span class="sb-label">Supplier</span>
            </a>
          </div>
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/satuan.php" class="<?= $ap==='satuan'?'active':'' ?>" data-tip="Satuan">
              <i class="bi bi-rulers"></i><span class="sb-label">Satuan</span>
            </a>
          </div>
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/lokasi.php" class="<?= $ap==='lokasi'?'active':'' ?>" data-tip="Lokasi / Rak">
              <i class="bi bi-geo-alt"></i><span class="sb-label">Lokasi / Rak</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="sb-separator"></div>

    <!-- TRANSAKSI (collapsible) -->
    <div class="sb-section">
      <div class="sb-section-label">Transaksi</div>
      <div class="sb-group <?= in_array($ap,['masuk','keluar','history'])?'open':'' ?>" id="grpTrx">
        <button class="sb-group-trigger" onclick="toggleGroup('grpTrx')" data-tip="Transaksi">
          <i class="bi bi-arrow-left-right"></i>
          <span class="sb-label">Transaksi</span>
          <i class="bi bi-chevron-right sb-chevron"></i>
        </button>
        <div class="sb-group-children">
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/stok_masuk.php" class="<?= $ap==='masuk'?'active':'' ?>" data-tip="Stok Masuk">
              <i class="bi bi-arrow-down-circle"></i><span class="sb-label">Stok Masuk</span>
            </a>
          </div>
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/stok_keluar.php" class="<?= $ap==='keluar'?'active':'' ?>" data-tip="Stok Keluar">
              <i class="bi bi-arrow-up-circle"></i><span class="sb-label">Stok Keluar</span>
            </a>
          </div>
          <div class="nav-item">
            <a href="<?= BASE_URL ?>pages/history.php" class="<?= $ap==='history'?'active':'' ?>" data-tip="History">
              <i class="bi bi-clock-history"></i><span class="sb-label">History</span>
            </a>
          </div>
        </div>
      </div>
    </div>

    <div class="sb-separator"></div>

    <!-- LAPORAN & TOOLS -->
    <div class="sb-section">
      <div class="sb-section-label">Laporan & Tools</div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/laporan.php" class="<?= $ap==='laporan'?'active':'' ?>" data-tip="Laporan">
          <i class="bi bi-bar-chart-line"></i>
          <span class="sb-label">Laporan</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/notifikasi.php" class="<?= $ap==='notifikasi'?'active':'' ?>" data-tip="Stok Menipis">
          <i class="bi bi-bell<?= $notifCount>0?'-fill':'' ?>" <?= $notifCount>0?'style="color:#f87171"':'' ?>></i>
          <span class="sb-label">Stok Menipis</span>
          <?php if ($notifCount > 0): ?>
          <span class="sb-badge"><?= $notifCount ?></span>
          <?php endif; ?>
        </a>
      </div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/barcode.php" class="<?= $ap==='barcode'?'active':'' ?>" data-tip="Generator Barcode">
          <i class="bi bi-upc"></i>
          <span class="sb-label">Generator Barcode</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/scanner.php" class="<?= $ap==='scanner'?'active':'' ?>" data-tip="Scanner Kamera">
          <i class="bi bi-camera-video"></i>
          <span class="sb-label">Scanner Kamera</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/import.php" class="<?= $ap==='import'?'active':'' ?>" data-tip="Import Excel">
          <i class="bi bi-file-earmark-excel"></i>
          <span class="sb-label">Import Excel</span>
        </a>
      </div>
    </div>

    <?php if (hasRole('admin')): ?>
    <div class="sb-separator"></div>
    <div class="sb-section">
      <div class="sb-section-label">Pengaturan</div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/users.php" class="<?= $ap==='users'?'active':'' ?>" data-tip="Manajemen User">
          <i class="bi bi-people"></i>
          <span class="sb-label">Manajemen User</span>
        </a>
      </div>
      <div class="nav-item">
        <a href="<?= BASE_URL ?>pages/log.php" class="<?= $ap==='log'?'active':'' ?>" data-tip="Activity Log">
          <i class="bi bi-journal-text"></i>
          <span class="sb-label">Activity Log</span>
        </a>
      </div>
    </div>
    <?php endif; ?>

  </nav>

  <!-- User Panel -->
  <div class="sb-user">
    <div class="sb-avatar"><?= strtoupper(substr($user['nama'],0,1)) ?></div>
    <div class="sb-user-info">
      <div class="sb-user-name"><?= sanitize($user['nama']) ?></div>
      <div class="sb-user-role"><?= ucfirst($user['role']) ?></div>
    </div>
    <a href="<?= BASE_URL ?>logout.php" class="sb-user-logout" title="Logout">
      <i class="bi bi-power" style="font-size:15px;"></i>
    </a>
  </div>

</aside>

<!-- ══════════════════════ MAIN ══════════════════════ -->
<div id="main-wrap">

  <!-- Topbar -->
  <div id="topbar">
    <!-- Hamburger / toggle -->
    <button class="top-toggle" onclick="handleToggle()" id="topToggle" title="Toggle sidebar">
      <i class="bi bi-list" id="toggleIcon"></i>
    </button>

    <!-- Page info -->
    <div class="top-breadcrumb">
      <div class="top-page"><?= $pageTitle ?? APP_NAME ?></div>
      <div class="top-sub"><?= date('l, d F Y') ?></div>
    </div>

    <!-- Actions -->
    <div class="top-actions">
      <!-- Notifikasi -->
      <a href="<?= BASE_URL ?>pages/notifikasi.php" class="top-btn" title="Notifikasi Stok (<?= $notifCount ?>)">
        <i class="bi bi-bell"></i>
        <?php if ($notifCount > 0): ?><span class="notif-dot"></span><?php endif; ?>
      </a>

      <div class="top-divider"></div>

      <!-- User dropdown -->
      <div class="dropdown">
        <button class="top-user" data-bs-toggle="dropdown" aria-expanded="false">
          <div class="top-user-avatar"><?= strtoupper(substr($user['nama'],0,1)) ?></div>
          <div class="d-none d-md-block text-start">
            <div class="top-user-name"><?= sanitize($user['nama']) ?></div>
            <div class="top-user-role"><?= ucfirst($user['role']) ?></div>
          </div>
          <i class="bi bi-chevron-down ms-1" style="font-size:10px; color:var(--text-3); display:none;" class="d-md-block"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-1" style="border-radius:10px; min-width:190px; box-shadow: 0 8px 30px rgba(0,0,0,.12) !important;">
          <li>
            <div class="px-3 py-2 border-bottom" style="border-color:#f0f2f7 !important;">
              <div style="font-weight:600; font-size:13px;"><?= sanitize($user['nama']) ?></div>
              <div style="font-size:11px; color:var(--text-3);"><?= sanitize($user['username']) ?> · <?= ucfirst($user['role']) ?></div>
            </div>
          </li>
          <li><a class="dropdown-item" style="font-size:13px;" href="<?= BASE_URL ?>pages/profile.php"><i class="bi bi-person me-2 text-primary"></i>Profil Saya</a></li>
          <li><a class="dropdown-item" style="font-size:13px;" href="<?= BASE_URL ?>pages/notifikasi.php"><i class="bi bi-bell me-2 text-warning"></i>Notifikasi <?php if($notifCount>0):?><span class="badge bg-danger ms-1"><?=$notifCount?></span><?php endif;?></a></li>
          <li><hr class="dropdown-divider my-1"></li>
          <li><a class="dropdown-item text-danger" style="font-size:13px;" href="<?= BASE_URL ?>logout.php"><i class="bi bi-power me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </div>

  <!-- Page Content -->
  <div class="page-content">
