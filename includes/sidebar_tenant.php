<?php
/* ============================================================
   FILE: project/includes/sidebar_tenant.php
   Sidebar navigasi Penghuni — semua halaman tenant/
   ============================================================ */
$currentPage  = basename($_SERVER['PHP_SELF']);
$tenantName   = $_SESSION['tenant_name']  ?? 'Penghuni';
$tenantRoom   = $_SESSION['tenant_room']  ?? '-';
$tenantStatus = $_SESSION['tenant_rent_status'] ?? 'aktif';

$statusLabel = ['aktif'=>'Aktif','h3'=>'H-3 Jatuh Tempo','menunggak'=>'Menunggak','keluar'=>'Keluar'];
$statusClass = ['aktif'=>'badge-aktif','h3'=>'badge-h3','menunggak'=>'badge-menunggak','keluar'=>'badge-keluar'];
?>
<aside class="sidebar" id="tenantSidebar">
  <!-- Brand -->
  <div class="sidebar-brand">
    <a href="<?= $basePath ?>tenant/dashboard.php" class="brand-logo">
      <div class="brand-icon"><i class="fa-solid fa-house-chimney"></i></div>
      <div>
        <div class="brand-name">KostKu</div>
        <div class="brand-sub">Portal Penghuni</div>
      </div>
    </a>
  </div>

  <!-- User Info -->
  <div class="sidebar-user">
    <div class="user-avatar"><?= strtoupper(substr($tenantName, 0, 1)) ?></div>
    <div>
      <div class="user-name"><?= htmlspecialchars($tenantName) ?></div>
      <div class="user-role">Kamar <?= htmlspecialchars($tenantRoom) ?></div>
    </div>
  </div>

  <!-- Status Sewa Badge -->
  <div style="padding:.5rem .8rem .3rem;">
    <span class="badge <?= $statusClass[$tenantStatus] ?? 'badge-aktif' ?>" style="font-size:.75rem;">
      <?= $statusLabel[$tenantStatus] ?? 'Aktif' ?>
    </span>
  </div>

  <!-- Navigation -->
  <nav class="sidebar-nav">
    <div class="nav-section">Menu</div>

    <a href="<?= $basePath ?>tenant/dashboard.php"
       class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
      <i class="fa fa-gauge"></i> Dashboard
    </a>

    <a href="<?= $basePath ?>tenant/profile.php"
       class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">
      <i class="fa fa-user-circle"></i> Profil Saya
    </a>

    <a href="<?= $basePath ?>tenant/payments.php"
       class="<?= $currentPage === 'payments.php' ? 'active' : '' ?>">
      <i class="fa fa-receipt"></i> Riwayat Bayar
    </a>

    <a href="<?= $basePath ?>tenant/announcements.php"
       class="<?= $currentPage === 'announcements.php' ? 'active' : '' ?>">
      <i class="fa fa-bullhorn"></i> Pengumuman
    </a>

    <a href="<?= $basePath ?>tenant/complaints.php"
       class="<?= $currentPage === 'complaints.php' ? 'active' : '' ?>">
      <i class="fa fa-triangle-exclamation"></i> Pengaduan
    </a>

    <a href="<?= $basePath ?>tenant/info.php"
       class="<?= $currentPage === 'info.php' ? 'active' : '' ?>">
      <i class="fa fa-circle-info"></i> Info Kost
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
