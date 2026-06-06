<?php
/* ============================================================
   FILE: project/admin/dashboard.php
   Dashboard Admin — Statistik & Denah Kamar
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

// ── Statistik ──────────────────────────────────────────────
$totalRooms    = $conn->query("SELECT COUNT(*) as t FROM rooms")->fetch_assoc()['t'];
$terisiRooms   = $conn->query("SELECT COUNT(*) as t FROM rooms WHERE status='terisi'")->fetch_assoc()['t'];
$kosongRooms   = $totalRooms - $terisiRooms;
$activeTenants = $conn->query("SELECT COUNT(*) as t FROM tenants WHERE account_status='aktif'")->fetch_assoc()['t'];
$menunggak     = $conn->query("SELECT COUNT(*) as t FROM tenants WHERE rent_status='menunggak' AND account_status='aktif'")->fetch_assoc()['t'];
$pendingReg    = $conn->query("SELECT COUNT(*) as t FROM registrations WHERE status='menunggu'")->fetch_assoc()['t'];

$incomeRes  = $conn->query("SELECT SUM(amount) as total FROM payments WHERE MONTH(payment_date)=MONTH(CURDATE()) AND YEAR(payment_date)=YEAR(CURDATE())");
$incomeBulan = $incomeRes->fetch_assoc()['total'] ?? 0;

$incomeAllRes  = $conn->query("SELECT SUM(amount) as total FROM payments");
$incomeAll     = $incomeAllRes->fetch_assoc()['total'] ?? 0;

// Denah kamar dengan rent_status 
$denahRes  = $conn->query("
    SELECT r.id, r.room_number, r.status as room_status,
           t.rent_status, t.full_name
    FROM rooms r
    LEFT JOIN tenants t ON r.id = t.room_id AND t.account_status = 'aktif'
    ORDER BY r.room_number
");
$rooms = $denahRes ? $denahRes->fetch_all(MYSQLI_ASSOC) : [];

// Penghuni H-3 & Menunggak 
$warningRes = $conn->query("
    SELECT t.full_name, t.rent_status, r.room_number, t.due_date
    FROM tenants t
    LEFT JOIN rooms r ON t.room_id = r.id
    WHERE t.rent_status IN ('h3','menunggak') AND t.account_status = 'aktif'
    ORDER BY t.rent_status DESC
    LIMIT 8
");
$warnings = $warningRes ? $warningRes->fetch_all(MYSQLI_ASSOC) : [];



$pageTitle = 'Dashboard Admin';
include '../includes/header.php';
?>
<div class="layout">
<?php 
include '../includes/sidebar_admin.php'; 
?>

<div class="main-content">
  <!-- Topbar -->
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-gauge fa-fw"></i> Dashboard</div>
      <div class="breadcrumb"><a href="../index.php">KostKu</a><span class="sep">/</span> Dashboard Admin</div>
    </div>
    <div class="topbar-right">
      <span style="font-size:.85rem;color:var(--text-muted);"><?= date('d M Y') ?></span>
      <button class="menu-toggle"><i class="fa fa-bars"></i></button>
    </div>
  </div>

  <div class="page-content">
    <!-- Welcome -->
    <div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:var(--radius-lg);padding:1.5rem 1.8rem;margin-bottom:1.5rem;color:#fff;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;">
      <div>
        <h2 style="color:#fff;margin:0;">Selamat Datang, <?= htmlspecialchars($_SESSION['admin_username']) ?>!</h2>
        <p style="opacity:.8;margin:.3rem 0 0;font-size:.9rem;">Berikut ringkasan kondisi kost hari ini.</p>
      </div>
      <div style="text-align:right;font-size:.82rem;opacity:.75;"><?= date('l, d F Y') ?></div>
    </div>

    <!-- Stat Cards -->
    <div class="stat-grid">
      <div class="stat-card" style="--stat-color:var(--primary);">
        <div class="stat-icon"><i class="fa fa-door-open"></i></div>
        <div class="stat-value"><?= $totalRooms ?></div>
        <div class="stat-label">Total Kamar</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--success);">
        <div class="stat-icon" style="background:var(--success)"><i class="fa fa-door-closed"></i></div>
        <div class="stat-value"><?= $terisiRooms ?></div>
        <div class="stat-label">Kamar Terisi</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--info);">
        <div class="stat-icon" style="background:var(--info)"><i class="fa fa-door-open"></i></div>
        <div class="stat-value"><?= $kosongRooms ?></div>
        <div class="stat-label">Kamar Kosong</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--primary-light);">
        <div class="stat-icon" style="background:var(--primary-light)"><i class="fa fa-users"></i></div>
        <div class="stat-value"><?= $activeTenants ?></div>
        <div class="stat-label">Penghuni Aktif</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--danger);">
        <div class="stat-icon" style="background:var(--danger)"><i class="fa fa-triangle-exclamation"></i></div>
        <div class="stat-value"><?= $menunggak ?></div>
        <div class="stat-label">Menunggak</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--warning);">
        <div class="stat-icon" style="background:var(--warning)"><i class="fa fa-file-pen"></i></div>
        <div class="stat-value"><?= $pendingReg ?></div>
        <div class="stat-label">Pendaftaran Menunggu</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--accent);">
        <div class="stat-icon" style="background:var(--accent)"><i class="fa fa-money-bill-wave"></i></div>
        <div class="stat-value" style="font-size:1.3rem;">Rp <?= number_format($incomeBulan,0,',','.') ?></div>
        <div class="stat-label">Pemasukan Bulan Ini</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--success);">
        <div class="stat-icon" style="background:var(--success)"><i class="fa fa-chart-bar"></i></div>
        <div class="stat-value" style="font-size:1.3rem;">Rp <?= number_format($incomeAll,0,',','.') ?></div>
        <div class="stat-label">Total Pemasukan</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1.2fr 1fr;gap:1.5rem;">
      <!-- Denah Kamar -->
<div class="card" style="grid-column: 1 / -1; margin-top: 1.5rem;">
        <div class="card-header">
          <h4><i class="fa fa-map fa-fw" style="color:var(--primary)"></i> Denah Kost & Status Kamar Real-Time</h4>
        </div>
        <div class="card-body" style="padding: 1.5rem; box-sizing: border-box;">
          
          <div style="margin-bottom: 2rem; text-align: center;">
            <img src="../assets/img/denah_gedung.png" alt="Denah Gedung KostKu" style="max-width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
          </div>

          <?php
          // Mengambil data status kamar secara mandiri agar sinkronisasi data selalu akurat dan real-time
          $mapResult = $conn->query("SELECT room_number, status FROM rooms");
          $roomStatusMap = [];
          if ($mapResult) {
              while ($row = $mapResult->fetch_assoc()) {
                  $roomStatusMap[$row['room_number']] = $row['status'];
              }
          }
          ?>
          
          <div style="background: var(--surface); padding: 1.5rem; border: 1px solid var(--border); border-radius: var(--radius); overflow-x: auto; width: 100%; box-sizing: border-box; display: block; text-align: left;">
            <div style="min-width: 650px; display: flex; flex-direction: column; gap: 15px; box-sizing: border-box;">
              
              <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 15px;">
                <?php
                $odds = ['01', '03', '05', '07', '09', '11'];
                foreach($odds as $num) {
                    $status = $roomStatusMap[$num] ?? 'kosong';
                    $label = $status === 'kosong' ? 'Kosong' : 'Terisi';
                    $color = $status === 'kosong' ? 'var(--success)' : 'var(--danger)';
                    $bg    = $status === 'kosong' ? 'var(--success-bg)' : 'var(--danger-bg)';
                    $icon  = $status === 'kosong' ? 'fa-door-open' : 'fa-door-closed';
                    
                    echo '<div style="background: '.$bg.'; border: 2px solid '.$color.'; border-radius: 8px; padding: 1.2rem 0.5rem; text-align: center; color: '.$color.'; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center; box-sizing: border-box;">';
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
                    
                    echo '<div style="background: '.$bg.'; border: 2px solid '.$color.'; border-radius: 8px; padding: 1.2rem 0.5rem; text-align: center; color: '.$color.'; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center; box-sizing: border-box;">';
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

        </div>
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

      <!-- Perhatian Khusus -->
      <div class="card">
        <div class="card-header">
          <h4><i class="fa fa-triangle-exclamation fa-fw" style="color:var(--warning)"></i> Perlu Perhatian</h4>
          <a href="tenants.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>
        <div class="card-body" style="padding:0;">
          <?php if (empty($warnings)): ?>
            <div class="empty-state"><i class="fa fa-circle-check"></i><p>Semua penghuni dalam kondisi baik!</p></div>
          <?php else: ?>
          <div style="overflow:hidden;">
            <?php foreach ($warnings as $w): ?>
            <div style="display:flex;align-items:center;gap:.9rem;padding:.85rem 1.2rem;border-bottom:1px solid var(--border);">
              <div style="width:38px;height:38px;border-radius:50%;background:<?= $w['rent_status']==='menunggak'?'var(--danger-bg)':'var(--warning-bg)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="fa fa-user" style="color:<?= $w['rent_status']==='menunggak'?'var(--danger)':'var(--warning)' ?>"></i>
              </div>
              <div style="flex:1;min-width:0;">
                <div style="font-weight:600;font-size:.88rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($w['full_name']) ?></div>
                <div style="font-size:.78rem;color:var(--text-muted);">Kamar <?= htmlspecialchars($w['room_number']) ?> · JT <?= date('d M Y', strtotime($w['due_date'])) ?></div>
              </div>
              <span class="badge badge-<?= $w['rent_status'] ?>"><?= $w['rent_status'] === 'menunggak' ? 'Menunggak' : 'H-3' ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Shortcut Links -->
    <?php if ($pendingReg > 0): ?>
    <div class="alert alert-warning" style="margin-top:1.2rem;">
      <i class="fa fa-bell"></i>
      Ada <strong><?= $pendingReg ?> pendaftaran</strong> yang menunggu persetujuan.
      <a href="registrations.php" style="font-weight:700;margin-left:.5rem;">Tinjau sekarang →</a>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>

<style>@media(max-width:900px){.layout > div:last-child > .page-content > div:nth-child(3){grid-template-columns:1fr!important;}}</style>

<?php include '../includes/footer.php'; ?>
