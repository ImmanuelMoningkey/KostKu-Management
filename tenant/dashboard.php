<?php
/* ============================================================
   FILE: project/tenant/dashboard.php
   Dashboard Penghuni
   ============================================================ */
$basePath = '../';
include '../includes/auth_tenant.php';
require_once '../config/database.php';

$tid = (int)$_SESSION['tenant_id'];

// Ambil data lengkap penghuni + kamar
$stmt = $conn->prepare("
    SELECT t.*, r.room_number
    FROM tenants t
    LEFT JOIN rooms r ON t.room_id = r.id
    WHERE t.id = ?
");
$stmt->bind_param('i', $tid);
$stmt->execute();
$tenant = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Pembayaran terakhir
$lastPayStmt = $conn->prepare("
    SELECT * FROM payments WHERE tenant_id=? ORDER BY payment_date DESC LIMIT 1
");
$lastPayStmt->bind_param('i', $tid);
$lastPayStmt->execute();
$lastPay = $lastPayStmt->get_result()->fetch_assoc();
$lastPayStmt->close();

// Jumlah total pembayaran
$totalPayStmt = $conn->prepare("SELECT COUNT(*) as cnt, SUM(amount) as total FROM payments WHERE tenant_id=?");
$totalPayStmt->bind_param('i', $tid);
$totalPayStmt->execute();
$payStats = $totalPayStmt->get_result()->fetch_assoc();
$totalPayStmt->close();

// Pengumuman terbaru (3)
$annRes = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC LIMIT 3");
$anns   = $annRes ? $annRes->fetch_all(MYSQLI_ASSOC) : [];

// Hitung sisa hari
$due     = new DateTime($tenant['due_date']);
$now     = new DateTime('today');
$diffObj = $now->diff($due);
$diffDays = (int)$diffObj->days * ($now <= $due ? 1 : -1);

$statusLabel = ['aktif'=>'Aktif','h3'=>'H-3 Jatuh Tempo','menunggak'=>'Menunggak','keluar'=>'Keluar'];
$statusColor = ['aktif'=>'var(--success)','h3'=>'var(--warning)','menunggak'=>'var(--danger)','keluar'=>'var(--text-muted)'];
$statusBg    = ['aktif'=>'var(--success-bg)','h3'=>'var(--warning-bg)','menunggak'=>'var(--danger-bg)','keluar'=>'#EEE'];
$rs = $tenant['rent_status'];

$pageTitle = 'Dashboard Penghuni';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_tenant.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-gauge fa-fw"></i> Dashboard</div>
      <div class="breadcrumb"><a href="../index.php">KostKu</a><span class="sep">/</span> Penghuni</div>
    </div>
    <div class="topbar-right">
      <span style="font-size:.85rem;color:var(--text-muted);"><?= date('d M Y') ?></span>
      <button class="menu-toggle"><i class="fa fa-bars"></i></button>
    </div>
  </div>

  <div class="page-content">
    <!-- Welcome Banner -->
    <div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));border-radius:var(--radius-lg);padding:1.5rem 1.8rem;margin-bottom:1.5rem;color:#fff;">
      <h2 style="color:#fff;margin:0 0 .3rem;">Halo, <?= htmlspecialchars(explode(' ', $tenant['full_name'])[0]) ?>!</h2>
      <p style="opacity:.8;margin:0;font-size:.9rem;">Kamar <?= htmlspecialchars($tenant['room_number']) ?> · Bergabung sejak <?= date('d M Y', strtotime($tenant['start_date'])) ?></p>
    </div>

    <!-- Status Card (prominent) -->
    <div style="background:<?= $statusBg[$rs] ?? '#EEE' ?>;border:2px solid <?= $statusColor[$rs] ?? '#999' ?>;border-radius:var(--radius-lg);padding:1.3rem 1.5rem;margin-bottom:1.5rem;display:flex;align-items:center;gap:1.2rem;flex-wrap:wrap;">
      <div style="width:52px;height:52px;border-radius:50%;background:<?= $statusColor[$rs] ?? '#999' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
        <?php $icons = ['aktif'=>'fa-circle-check','h3'=>'fa-bell','menunggak'=>'fa-triangle-exclamation','keluar'=>'fa-door-closed']; ?>
        <i class="fa <?= $icons[$rs] ?? 'fa-circle' ?>" style="color:#fff;font-size:1.3rem;"></i>
      </div>
      <div style="flex:1;">
        <div style="font-size:1.1rem;font-weight:800;color:<?= $statusColor[$rs] ?>;font-family:var(--font-display);">
          Status Sewa: <?= $statusLabel[$rs] ?? 'Aktif' ?>
        </div>
        <div style="font-size:.88rem;color:var(--text-muted);margin-top:.2rem;">
          Jatuh tempo: <strong data-due-date="<?= $tenant['due_date'] ?>"><?= date('d M Y', strtotime($tenant['due_date'])) ?></strong>
          <?php if ($diffDays < 0): ?>
            · <span style="color:var(--danger);font-weight:700;">Terlambat <?= abs($diffDays) ?> hari</span>
          <?php elseif ($diffDays <= 3): ?>
            · <span style="color:var(--warning);font-weight:700;">Sisa <?= $diffDays ?> hari</span>
          <?php else: ?>
            · <span style="color:var(--success);">Sisa <?= $diffDays ?> hari</span>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($rs === 'menunggak' || $rs === 'h3'): ?>
      <div style="text-align:right;">
        <div style="font-size:.8rem;color:var(--text-muted);margin-bottom:.3rem;">Segera hubungi admin</div>
        <div style="font-weight:700;font-size:.9rem;">0812-3456-7890</div>
      </div>
      <?php endif; ?>
    </div>

    <!-- Info Cards -->
    <div class="stat-grid" style="margin-bottom:1.5rem;">
      <div class="stat-card" style="--stat-color:var(--primary);">
        <div class="stat-icon"><i class="fa fa-door-open"></i></div>
        <div class="stat-value"><?= htmlspecialchars($tenant['room_number']) ?></div>
        <div class="stat-label">Nomor Kamar</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--success);">
        <div class="stat-icon" style="background:var(--success)"><i class="fa fa-receipt"></i></div>
        <div class="stat-value"><?= (int)$payStats['cnt'] ?></div>
        <div class="stat-label">Total Pembayaran</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--accent);">
        <div class="stat-icon" style="background:var(--accent)"><i class="fa fa-coins"></i></div>
        <div class="stat-value" style="font-size:1.1rem;">Rp <?= number_format($payStats['total'] ?? 0, 0, ',', '.') ?></div>
        <div class="stat-label">Total Dibayar</div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
      <!-- Info Kamar & Sewa -->
      <div class="card">
        <div class="card-header"><h4><i class="fa fa-house fa-fw" style="color:var(--primary)"></i> Info Sewa</h4></div>
        <div class="card-body">
          <table style="width:100%;font-size:.9rem;border-collapse:collapse;">
            <?php $rows = [
              ['Nama Lengkap',  htmlspecialchars($tenant['full_name'])],
              ['Username',      '<code>'.htmlspecialchars($tenant['username']).'</code>'],
              ['Nomor Kamar',   'Kamar '.htmlspecialchars($tenant['room_number'])],
              ['Kontak',        htmlspecialchars($tenant['contact'])],
              ['Mulai Sewa',    date('d M Y', strtotime($tenant['start_date']))],
              ['Jatuh Tempo',   date('d M Y', strtotime($tenant['due_date']))],
            ];
            foreach ($rows as [$label, $val]): ?>
            <tr>
              <td style="padding:.5rem 0;color:var(--text-muted);font-weight:600;width:45%;font-size:.85rem;"><?= $label ?></td>
              <td style="padding:.5rem 0;"><?= $val ?></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>

      <!-- Pembayaran Terakhir + Pengumuman -->
      <div style="display:flex;flex-direction:column;gap:1.2rem;">
        <!-- Pembayaran terakhir -->
        <div class="card">
          <div class="card-header">
            <h4><i class="fa fa-receipt fa-fw" style="color:var(--success)"></i> Pembayaran Terakhir</h4>
            <a href="payments.php" class="btn btn-outline btn-sm">Riwayat</a>
          </div>
          <div class="card-body">
            <?php if ($lastPay): ?>
            <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:.5rem;">
              <div>
                <div style="font-size:.82rem;color:var(--text-muted);">Tanggal Bayar</div>
                <div style="font-weight:700;"><?= date('d M Y', strtotime($lastPay['payment_date'])) ?></div>
              </div>
              <div>
                <div style="font-size:.82rem;color:var(--text-muted);">Jumlah</div>
                <div style="font-weight:700;color:var(--success);">Rp <?= number_format($lastPay['amount'],0,',','.') ?></div>
              </div>
              <div>
                <div style="font-size:.82rem;color:var(--text-muted);">Durasi</div>
                <div style="font-weight:700;"><?= $lastPay['duration_month'] ?> bulan</div>
              </div>
            </div>
            <?php else: ?>
            <div class="empty-state" style="padding:1.2rem 0;"><i class="fa fa-receipt"></i><p>Belum ada pembayaran.</p></div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Pengumuman terbaru -->
        <div class="card" style="flex:1;">
          <div class="card-header">
            <h4><i class="fa fa-bullhorn fa-fw" style="color:var(--accent)"></i> Pengumuman</h4>
            <a href="announcements.php" class="btn btn-outline btn-sm">Semua</a>
          </div>
          <div>
            <?php if (empty($anns)): ?>
              <div class="empty-state" style="padding:1.2rem;"><i class="fa fa-bullhorn"></i><p>Belum ada pengumuman.</p></div>
            <?php else: ?>
            <?php foreach ($anns as $a): ?>
            <div style="padding:.8rem 1.2rem;border-bottom:1px solid var(--border);">
              <div style="font-weight:600;font-size:.9rem;"><?= htmlspecialchars($a['title']) ?></div>
              <div style="font-size:.78rem;color:var(--text-muted);margin-top:.2rem;"><i class="fa fa-clock"></i> <?= date('d M Y', strtotime($a['created_at'])) ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

<style>@media(max-width:800px){.page-content > div:last-child{grid-template-columns:1fr!important;}}</style>

<?php include '../includes/footer.php'; ?>
