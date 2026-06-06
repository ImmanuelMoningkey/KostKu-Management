<?php
/* ============================================================
   FILE: project/index.php
   Halaman Beranda / Landing Page (Guest)
   ============================================================ */
session_start();

// Redirect jika sudah login
if (isset($_SESSION['admin_id'])) {
    header('Location: admin/dashboard.php'); exit;
}
if (isset($_SESSION['tenant_id'])) {
    header('Location: tenant/dashboard.php'); exit;
}

require_once 'config/database.php';

$pageTitle = 'Beranda';
$basePath  = '';

// Ambil data kamar untuk statistik & denah
$totalRes   = $conn->query("SELECT COUNT(*) as t FROM rooms");
$total      = $totalRes->fetch_assoc()['t'];
$terisiRes  = $conn->query("SELECT COUNT(*) as t FROM rooms WHERE status='terisi'");
$terisi     = $terisiRes->fetch_assoc()['t'];
$kosong     = $total - $terisi;

// Ambil semua kamar untuk denah
$roomResult = $conn->query("SELECT id, room_number, status FROM rooms ORDER BY room_number");
$rooms = $roomResult ? $roomResult->fetch_all(MYSQLI_ASSOC) : [];
$roomMap = [];
foreach ($rooms as $r) { $roomMap[$r['room_number']] = $r; }

// Helper: render room cell
function renderRoomCell($roomMap, $num, $doorSide = 'right') {
    $room = $roomMap[$num] ?? null;
    $status = $room ? $room['status'] : 'kosong';
    $label = $status === 'kosong' ? 'Kosong' : 'Terisi';
    echo '<div class="room-cell ' . $status . '" title="Kamar ' . htmlspecialchars($num) . ' — ' . $label . '">';
    echo   '<span class="cell-num">' . htmlspecialchars($num) . '</span>';
    echo   '<span class="cell-label">' . $label . '</span>';
    echo   '<span class="cell-door door-' . $doorSide . '"></span>';
    echo '</div>';
}

include 'includes/header.php';
include 'includes/navbar_guest.php';
?>

<!-- HERO -->
<section class="hero">
  <div class="hero-inner">
    <div class="hero-badge"><i class="fa fa-star"></i> Kost Premium & Nyaman</div>
    <h1>Selamat Datang di <span>KostKu</span></h1>
    <p>Hunian nyaman dengan fasilitas lengkap. Temukan kamar yang tepat untuk Anda dan nikmati kemudahan pengelolaan sewa secara digital.</p>
    <div class="hero-actions">
      <a href="guest/denah.php" class="btn btn-accent btn-lg">
        <i class="fa fa-map"></i> Lihat Kamar Tersedia
      </a>
      <a href="register.php" class="btn btn-light btn-lg">
        <i class="fa fa-file-pen"></i> Daftar Sekarang
      </a>
    </div>
  </div>
</section>

<!-- STATS BAR -->
<div style="background:var(--primary);padding:1.2rem 1.5rem;">
  <div style="max-width:1200px;margin:0 auto;display:flex;gap:2rem;justify-content:center;flex-wrap:wrap;">
    <div style="color:#fff;text-align:center;">
      <div style="font-size:1.8rem;font-weight:800;font-family:var(--font-display);"><?= $total ?></div>
      <div style="font-size:.82rem;opacity:.75;">Total Kamar</div>
    </div>
    <div style="color:#fff;text-align:center;">
      <div style="font-size:1.8rem;font-weight:800;font-family:var(--font-display);color:var(--accent);"><?= $kosong ?></div>
      <div style="font-size:.82rem;opacity:.75;">Kamar Tersedia</div>
    </div>
    <div style="color:#fff;text-align:center;">
      <div style="font-size:1.8rem;font-weight:800;font-family:var(--font-display);"><?= $terisi ?></div>
      <div style="font-size:.82rem;opacity:.75;">Kamar Terisi</div>
    </div>
  </div>
</div>

<!-- DENAH GEDUNG -->
<section class="section bg-surface" id="denah">
  <div class="section-inner">
    <div class="section-header">
      <h2>Denah Gedung KostKu</h2>
      <p>Visualisasi tata letak bangunan dan susunan lantai hunian kost.</p>
    </div>

    <div style="text-align: center; margin: 2rem auto; max-width: 850px;">
      <img src="assets/img/denah_gedung.png" alt="Denah Gedung KostKu" style="width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 4px 15px rgba(0,0,0,0.08);">
    </div>

    <div style="text-align: center; margin-top: 2rem;">
      <a href="guest/denah.php" class="btn btn-primary btn-lg">
        <i class="fa fa-search-plus"></i> Lihat Detail Kamar & Ketersediaan Real-Time
      </a>
    </div>
  </div>
</section>

<!-- FASILITAS -->
<section class="section" style="background:var(--surface);">
  <div class="section-inner">
    <div class="section-header">
      <h2>Fasilitas Unggulan</h2>
      <p>Semua yang Anda butuhkan sudah tersedia di sini</p>
    </div>
    <div class="info-grid" style="justify-content:center;">
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-wifi"></i></div>
        <h4>WiFi Gratis 24 Jam</h4>
        <p>Internet cepat tersedia 24 jam untuk semua penghuni.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-droplet"></i></div>
        <h4>Air Bersih</h4>
        <p>Suplai air bersih tanpa gangguan sepanjang hari.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-bolt"></i></div>
        <h4>Listrik 24 Jam</h4>
        <p>Listrik stabil dengan meteran tersendiri per kamar.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-square-parking"></i></div>
        <h4>Parkir Motor</h4>
        <p>Tempat parkir motor yang luas dan aman untuk penghuni.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-toilet"></i></div>
        <h4>Kamar Mandi Dalam</h4>
        <p>Kamar mandi pribadi tersedia di setiap kamar.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-snowflake"></i></div>
        <h4>AC</h4>
        <p>Pendingin udara tersedia di tiap kamar untuk kenyamanan.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-shield-halved"></i></div>
        <h4>Keamanan</h4>
        <p>Lingkungan aman dengan sistem kunci kamar dan penjaga.</p>
      </div>
      <div class="info-card">
        <div class="card-icon"><i class="fa fa-broom"></i></div>
        <h4>Kebersihan</h4>
        <p>Kebersihan lingkungan dijaga secara rutin setiap hari.</p>
      </div>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="section" style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));text-align:center;padding:3.5rem 1.5rem;">
  <h2 style="color:#fff;margin-bottom:.7rem;">Tertarik Tinggal di KostKu?</h2>
  <p style="color:rgba(255,255,255,.75);margin-bottom:1.8rem;max-width:450px;margin-left:auto;margin-right:auto;">Isi formulir pendaftaran online dan kami akan segera menghubungi Anda.</p>
  <a href="register.php" class="btn btn-accent btn-lg">
    <i class="fa fa-file-pen"></i> Daftar Kamar Sekarang
  </a>
</section>

<!-- FOOTER -->
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-grid">
      <div class="footer-brand">
        <div class="brand-name"><i class="fa fa-house-chimney"></i> KostKu</div>
        <p style="font-size:.85rem;margin-top:.4rem;">Sistem Informasi Manajemen Kost berbasis web untuk kemudahan pengelolaan hunian.</p>
      </div>
      <div class="footer-col">
        <h5>Navigasi</h5>
        <ul>
          <li><a href="index.php">Beranda</a></li>
          <li><a href="guest/informasi.php">Informasi</a></li>
          <li><a href="guest/denah.php">Denah Kamar</a></li>
          <li><a href="guest/tim.php">Tim</a></li>
        </ul>
      </div>
      <div class="footer-col">
        <h5>Akun</h5>
        <ul>
          <li><a href="register.php">Daftar Kamar</a></li>
          <li><a href="login.php">Login Penghuni</a></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> KostKu Management. Dibuat untuk tugas akhir.</p>
    </div>
  </div>
</footer>

<?php include 'includes/footer.php'; ?>
