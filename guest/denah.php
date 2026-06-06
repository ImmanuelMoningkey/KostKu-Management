<?php
/* ============================================================
   FILE: project/guest/denah.php
   Halaman Denah Kamar (Guest) — visualisasi denah gedung 12 kamar
   ============================================================ */
session_start();
if (isset($_SESSION['admin_id']))  { header('Location: ../admin/dashboard.php');  exit; }
if (isset($_SESSION['tenant_id'])) { header('Location: ../tenant/dashboard.php'); exit; }

require_once '../config/database.php';

// Ambil semua kamar
$result = $conn->query("SELECT id, room_number, status FROM rooms ORDER BY room_number");
$rooms  = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

// Index by room number for easy lookup
$roomMap = [];
foreach ($rooms as $r) { $roomMap[$r['room_number']] = $r; }

// Hitung statistik
$kosong  = array_filter($rooms, fn($r) => $r['status'] === 'kosong');
$terisi  = array_filter($rooms, fn($r) => $r['status'] === 'terisi');

$pageTitle = 'Denah Kamar';
$basePath  = '../';
include '../includes/header.php';
include '../includes/navbar_guest.php';

?>
<div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:3rem 1.5rem;text-align:center;color:#fff;">
  <h1 style="color:#fff;margin-bottom:.5rem;">Denah Kamar</h1>
  <p style="opacity:.8;max-width:500px;margin:0 auto;">Lihat ketersediaan kamar secara real-time</p>
</div>

<section class="section">
  <div class="section-inner">
    
    <div style="margin-bottom: 2rem;">
      <a href="../index.php" class="btn btn-secondary">
        <i class="fa fa-arrow-left"></i> Kembali ke Beranda
      </a>
    </div>

    <div class="card" style="margin-bottom: 2.5rem;">
      <div class="card-header">
        <h3><i class="fa fa-circle-info fa-fw" style="color:var(--primary)"></i> Informasi Isi Kamar</h3>
      </div>
      <div class="card-body" style="text-align: center; padding: 1.5rem;">
        <p style="color: var(--text-muted); margin-bottom: 1rem; font-size: 0.9rem;">Berikut adalah tata letak fasilitas standar di dalam setiap kamar.</p>
        <img src="../assets/img/denah_isi_kamar.png" alt="Denah Isi Kamar" style="max-width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h3><i class="fa fa-map fa-fw" style="color:var(--primary)"></i> Denah Letak Kamar & Ketersediaan Real-Time</h3>
      </div>
<div class="card-body" style="padding: 1.5rem; text-align: left;">
  
  <div style="margin-bottom: 2rem; text-align: center;">
    <img src="../assets/img/denah_kamar.png" alt="Denah Kamar" style="max-width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
  </div>

  <?php
  // Mengambil data status kamar secara independen untuk mencegah bentrok variabel antar halaman
  $mapResult = $conn->query("SELECT room_number, status FROM rooms");
  $roomStatusMap = [];
  if ($mapResult) {
      while ($row = $mapResult->fetch_assoc()) {
          $roomStatusMap[$row['room_number']] = $row['status'];
      }
  }
  ?>

  <div style="background: var(--surface); padding: 1.5rem; border: 1px solid var(--border); border-radius: var(--radius); overflow-x: auto; width: 100%; box-sizing: border-box; display: block;">
    <div style="min-width: 650px; display: flex; flex-direction: column; gap: 15px;">
      
      <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 15px;">
        <?php
        $odds = ['01', '03', '05', '07', '09', '11'];
        foreach($odds as $num) {
            $status = $roomStatusMap[$num] ?? 'kosong';
            $label = $status === 'kosong' ? 'Kosong' : 'Terisi';
            $color = $status === 'kosong' ? 'var(--success)' : 'var(--danger)';
            $bg    = $status === 'kosong' ? 'var(--success-bg)' : 'var(--danger-bg)';
            $icon  = $status === 'kosong' ? 'fa-door-open' : 'fa-door-closed';
            
            echo '<div style="background: '.$bg.'; border: 2px solid '.$color.'; border-radius: 8px; padding: 1.2rem 0.5rem; text-align: center; color: '.$color.'; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center;">';
            echo '<div style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.4rem; line-height: 1;">' . $num . '</div>';
            echo '<div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; line-height: 1;"><i class="fa '.$icon.'" style="margin-right:4px;"></i>' . $label . '</div>';
            echo '</div>';
        }
        ?>
      </div>

      <div style="background: var(--bg); height: 70px; display: flex; align-items: center; justify-content: center; border-radius: 8px; font-weight: 800; color: #94a3b8; letter-spacing: 3px; border: 2px dashed #cbd5e1; width: 100%; box-sizing: border-box;">
        <i class="fa fa-person-walking" style="margin-right: 12px; font-size: 1.2rem;"></i> KORIDOR UTAMA <i class="fa fa-person-walking" style="margin-left: 12px; transform: scaleX(-1); font-size: 1.2rem;"></i>
      </div>

      <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 15px;">
        <?php
        $evens = ['02', '04', '06', '08', '10', '12'];
        foreach($evens as $num) {
            $status = $roomStatusMap[$num] ?? 'kosong';
            $label = $status === 'kosong' ? 'Kosong' : 'Terisi';
            $color = $status === 'kosong' ? 'var(--success)' : 'var(--danger)';
            $bg    = $status === 'kosong' ? 'var(--success-bg)' : 'var(--danger-bg)';
            $icon  = $status === 'kosong' ? 'fa-door-open' : 'fa-door-closed';
            
            echo '<div style="background: '.$bg.'; border: 2px solid '.$color.'; border-radius: 8px; padding: 1.2rem 0.5rem; text-align: center; color: '.$color.'; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center;">';
            echo '<div style="font-size: 1.25rem; font-weight: 800; margin-bottom: 0.4rem; line-height: 1;">' . $num . '</div>';
            echo '<div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; line-height: 1;"><i class="fa '.$icon.'" style="margin-right:4px;"></i>' . $label . '</div>';
            echo '</div>';
        }
        ?>
      </div>

    </div>
  </div>

  <div class="denah-legend" style="justify-content:center; margin-top: 1.5rem; display: flex; gap: 1rem;">
    <div class="legend-item" style="display: flex; align-items: center; gap: 0.5rem;"><div class="legend-dot" style="background:var(--success); width: 12px; height: 12px; border-radius: 50%;"></div> Tersedia</div>
    <div class="legend-item" style="display: flex; align-items: center; gap: 0.5rem;"><div class="legend-dot" style="background:var(--danger); width: 12px; height: 12px; border-radius: 50%;"></div> Terisi</div>
  </div>

  <?php if (basename($_SERVER['PHP_SELF']) === 'denah.php'): ?>
  <div style="text-align:center; margin-top: 2rem;">
    <?php if (in_array('kosong', $roomStatusMap)): ?>
      <a href="../register.php" class="btn btn-primary btn-lg">
        <i class="fa fa-file-pen"></i> Daftar Kamar Sekarang
      </a>
    <?php else: ?>
      <div class="alert alert-warning" style="display:inline-flex;">
        <i class="fa fa-triangle-exclamation"></i> Semua kamar sudah terisi penuh. Hubungi admin kost.
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</div>
</section>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-bottom"><p>&copy; <?= date('Y') ?> KostKu Management</p></div>
  </div>
</footer>

<?php include '../includes/footer.php'; ?>
