<?php
/* ============================================================
   FILE: project/includes/navbar_guest.php
   Navigasi publik (Guest) — semua halaman guest
   ============================================================ */
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
  <div class="navbar-inner">
    <!-- Brand -->
    <a href="<?= $basePath ?? '../' ?>index.php" class="navbar-brand">
      <div class="brand-icon"><i class="fa-solid fa-house-chimney"></i></div>
      <span class="brand-text">KostKu</span>
    </a>

    <!-- Links Desktop -->
    <div class="navbar-links">
      <a href="<?= $basePath ?? '../' ?>index.php"
         class="<?= ($currentPage === 'index.php') ? 'active' : '' ?>">
        <i class="fa fa-home fa-fw"></i> Beranda
      </a>
      <a href="<?= $basePath ?? '../' ?>guest/informasi.php"
         class="<?= ($currentPage === 'informasi.php') ? 'active' : '' ?>">
        <i class="fa fa-circle-info fa-fw"></i> Informasi
      </a>
      <a href="<?= $basePath ?? '../' ?>guest/denah.php"
         class="<?= ($currentPage === 'denah.php') ? 'active' : '' ?>">
        <i class="fa fa-map fa-fw"></i> Denah Kamar
      </a>
      <a href="<?= $basePath ?? '../' ?>guest/tim.php"
         class="<?= ($currentPage === 'tim.php') ? 'active' : '' ?>">
        <i class="fa fa-users fa-fw"></i> Tim
      </a>
    </div>

    <!-- Actions Desktop -->
    <div class="navbar-actions">
      <a href="<?= $basePath ?? '../' ?>register.php" class="btn btn-light btn-sm">
        <i class="fa fa-file-pen"></i> Daftar
      </a>
      <a href="<?= $basePath ?? '../' ?>login.php" class="btn btn-accent btn-sm">
        <i class="fa fa-right-to-bracket"></i> Login
      </a>
    </div>

    <!-- Mobile Toggle -->
    <button class="navbar-toggle" aria-label="Menu"><i class="fa fa-bars"></i></button>
  </div>

  <!-- Mobile Menu -->
  <div class="mobile-nav" id="mobileNav">
    <a href="<?= $basePath ?? '../' ?>index.php"><i class="fa fa-home fa-fw"></i> Beranda</a>
    <a href="<?= $basePath ?? '../' ?>guest/informasi.php"><i class="fa fa-circle-info fa-fw"></i> Informasi</a>
    <a href="<?= $basePath ?? '../' ?>guest/denah.php"><i class="fa fa-map fa-fw"></i> Denah Kamar</a>
    <a href="<?= $basePath ?? '../' ?>guest/tim.php"><i class="fa fa-users fa-fw"></i> Tim</a>
    <a href="<?= $basePath ?? '../' ?>register.php"><i class="fa fa-file-pen fa-fw"></i> Daftar Kamar</a>
    <a href="<?= $basePath ?? '../' ?>login.php"><i class="fa fa-right-to-bracket fa-fw"></i> Login</a>
  </div>
</nav>
