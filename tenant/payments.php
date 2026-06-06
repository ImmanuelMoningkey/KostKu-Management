<?php
/* ============================================================
   FILE: project/tenant/payments.php
   Riwayat Pembayaran Penghuni
   ============================================================ */
$basePath = '../';
include '../includes/auth_tenant.php';
require_once '../config/database.php';

$tid = (int)$_SESSION['tenant_id'];

// Ambil semua pembayaran penghuni ini
$stmt = $conn->prepare("
    SELECT p.*, t.full_name, r.room_number, t.due_date as current_due
    FROM payments p
    LEFT JOIN tenants t ON p.tenant_id = t.id
    LEFT JOIN rooms   r ON t.room_id   = r.id
    WHERE p.tenant_id = ?
    ORDER BY p.payment_date DESC
");
$stmt->bind_param('i', $tid); $stmt->execute();
$payments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Statistik
$totalBayar = array_sum(array_column($payments, 'amount'));
$totalTrx   = count($payments);

// Data penghuni untuk header
$tStmt = $conn->prepare("SELECT t.*, r.room_number FROM tenants t LEFT JOIN rooms r ON t.room_id=r.id WHERE t.id=?");
$tStmt->bind_param('i', $tid); $tStmt->execute();
$tenant = $tStmt->get_result()->fetch_assoc(); $tStmt->close();

$pageTitle = 'Riwayat Pembayaran';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_tenant.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-receipt fa-fw"></i> Riwayat Pembayaran</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pembayaran</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">

    <!-- Summary Cards -->
    <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
      <div class="stat-card" style="--stat-color:var(--success);">
        <div class="stat-icon" style="background:var(--success)"><i class="fa fa-coins"></i></div>
        <div class="stat-value" style="font-size:1.1rem;">Rp <?= number_format($totalBayar,0,',','.') ?></div>
        <div class="stat-label">Total Dibayar</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--primary);">
        <div class="stat-icon"><i class="fa fa-receipt"></i></div>
        <div class="stat-value"><?= $totalTrx ?></div>
        <div class="stat-label">Jumlah Transaksi</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--accent);">
        <div class="stat-icon" style="background:var(--accent)"><i class="fa fa-calendar-check"></i></div>
        <div class="stat-value" style="font-size:1.1rem;"><?= date('d M Y', strtotime($tenant['due_date'])) ?></div>
        <div class="stat-label">Jatuh Tempo Saat Ini</div>
      </div>
    </div>

    <!-- Status Sewa -->
    <?php
    $rs     = $tenant['rent_status'];
    $sbg    = ['aktif'=>'var(--success-bg)','h3'=>'var(--warning-bg)','menunggak'=>'var(--danger-bg)'];
    $scolor = ['aktif'=>'var(--success)','h3'=>'var(--warning)','menunggak'=>'var(--danger)'];
    $slabel = ['aktif'=>'Sewa Aktif — pembayaran Anda tercatat dengan baik.','h3'=>'Jatuh tempo dalam 3 hari — segera lakukan pembayaran.','menunggak'=>'Anda menunggak — segera hubungi admin untuk pembayaran.'];
    if (isset($sbg[$rs])): ?>
    <div style="background:<?= $sbg[$rs] ?>;border-left:4px solid <?= $scolor[$rs] ?>;border-radius:var(--radius);padding:.9rem 1.1rem;margin-bottom:1.3rem;font-size:.9rem;font-weight:600;color:<?= $scolor[$rs] ?>;">
      <i class="fa fa-circle-info"></i> <?= $slabel[$rs] ?>
    </div>
    <?php endif; ?>

    <!-- Tabel Riwayat -->
    <div class="card">
      <div class="card-header">
        <h4>Detail Pembayaran</h4>
        <input type="text" class="form-control" style="max-width:220px;" placeholder="Cari…" data-table-search="payTable">
      </div>
      <div class="table-wrapper">
        <table class="table" id="payTable">
          <thead>
            <tr><th>#</th><th>Tanggal Bayar</th><th>Jumlah</th><th>Durasi</th><th>Jatuh Tempo</th></tr>
          </thead>
          <tbody>
          <?php if (empty($payments)): ?>
            <tr><td colspan="5" class="text-center text-muted" style="padding:2rem;">Belum ada riwayat pembayaran.</td></tr>
          <?php else: ?>
          <?php foreach ($payments as $i => $p): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
            <td style="font-weight:700;color:var(--success);">Rp <?= number_format($p['amount'],0,',','.') ?></td>
            <td><?= $p['duration_month'] ?> bulan</td>
            <td><?= date('d M Y', strtotime($p['due_date'])) ?></td>
          </tr>
          <?php endforeach; ?>
          <!-- Total Row -->
          <tr style="background:var(--bg);font-weight:700;">
            <td colspan="2" style="text-align:right;padding:.9rem 1rem;">Total Dibayar:</td>
            <td style="color:var(--success);font-size:1.05rem;padding:.9rem 1rem;">Rp <?= number_format($totalBayar,0,',','.') ?></td>
            <td colspan="2"></td>
          </tr>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="alert alert-info" style="margin-top:1rem;font-size:.88rem;">
      <i class="fa fa-circle-info"></i>
      Pembayaran dilakukan langsung kepada pengelola kost. Setelah membayar, admin akan mencatat dan memperbarui status Anda.
    </div>
  </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>
