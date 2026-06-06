<?php
/* ============================================================
   FILE: project/includes/sidebar_admin.php
   Sidebar navigasi Admin — semua halaman admin/
   ============================================================ */
$currentPage = basename($_SERVER['PHP_SELF']);
$adminName   = $_SESSION['admin_username'] ?? 'Admin';

// Hitung pendaftaran menunggu (badge)
require_once $basePath . 'config/database.php';
$badgeRes = $conn->query("SELECT COUNT(*) as total FROM registrations WHERE status = 'menunggu'");
$pendingCount = $badgeRes ? $badgeRes->fetch_assoc()['total'] : 0;

// Hitung pengaduan menunggu
$pengaduanRes = $conn->query("SELECT COUNT(*) as total FROM complaints WHERE status = 'menunggu'");
$pengaduanCount = $pengaduanRes ? $pengaduanRes->fetch_assoc()['total'] : 0;
?>
<aside class="sidebar" id="adminSidebar">
  <!-- Brand -->
  <div class="sidebar-brand">
    <a href="<?= $basePath ?>admin/dashboard.php" class="brand-logo">
      <div class="brand-icon"><i class="fa-solid fa-house-chimney"></i></div>
      <div>
        <div class="brand-name">KostKu</div>
        <div class="brand-sub">Management System</div>
      </div>
    </a>
  </div>

  <!-- User Info -->
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($adminName, 0, 1)) ?></div>
    <div>
      <div class="user-name"><?= htmlspecialchars($adminName) ?></div>
      <div class="user-role">Administrator</div>
    </div>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">
    <div class="nav-section">Menu Utama</div>

    <a href="<?= $basePath ?>admin/dashboard.php"
       class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
      <i class="fa fa-gauge"></i> Dashboard
    </a>

    <a href="<?= $basePath ?>admin/rooms.php"
       class="<?= $currentPage === 'rooms.php' ? 'active' : '' ?>">
      <i class="fa fa-door-open"></i> Kamar
    </a>

    <a href="<?= $basePath ?>admin/registrations.php"
       class="<?= $currentPage === 'registrations.php' ? 'active' : '' ?>">
      <i class="fa fa-file-pen"></i> Pendaftaran
      <?php if ($pendingCount > 0): ?>
        <span class="nav-badge"><?= $pendingCount ?></span>
      <?php endif; ?>
    </a>

    <a href="<?= $basePath ?>admin/tenants.php"
       class="<?= $currentPage === 'tenants.php' ? 'active' : '' ?>">
      <i class="fa fa-users"></i> Penghuni
    </a>

    <a href="<?= $basePath ?>admin/payments.php"
       class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">
      <i class="fa fa-money-bill-wave"></i> Pembayaran
    </a>

    <div class="nav-section">Konten</div>

    <a href="<?= $basePath ?>admin/announcements.php"
       class="<?= $currentPage === 'announcements.php' ? 'active' : '' ?>">
      <i class="fa fa-bullhorn"></i> Pengumuman
    </a>

    <a href="<?= $basePath ?>admin/complaints.php"
       class="<?= $currentPage === 'complaints.php' ? 'active' : '' ?>">
      <i class="fa fa-triangle-exclamation"></i> Pengaduan
      <?php if ($pengaduanCount > 0): ?>
        <span class="nav-badge"><?= $pengaduanCount ?></span>
      <?php endif; ?>
    </a>

    <a href="<?= $basePath ?>admin/reports.php"
       class="<?= $currentPage === 'reports.php' ? 'active' : '' ?>">
      <i class="fa fa-chart-bar"></i> Laporan
    </a>
  </nav>

  <!-- Sidebar Footer -->
  <div class="sidebar-footer">
    <a href="<?= $basePath ?>logout.php">
      <i class="fa fa-right-from-bracket"></i> Keluar
    </a>
  </div>
</aside>

<!-- Overlay for mobile -->
<div id="sidebar-overlay"></div>
