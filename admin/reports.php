<?php
/* ============================================================
   FILE: project/admin/reports.php
   Laporan Pemasukan (Admin)
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

// Filter bulan/tahun
$filterMonth = (int)($_GET['month'] ?? date('m'));
$filterYear  = (int)($_GET['year']  ?? date('Y'));
if ($filterMonth < 1 || $filterMonth > 12) $filterMonth = (int)date('m');
if ($filterYear  < 2020 || $filterYear > 2099) $filterYear = (int)date('Y');

// Pemasukan bulan/tahun yang dipilih
$monthRes = $conn->prepare("
    SELECT p.*, t.full_name, r.room_number
    FROM payments p
    LEFT JOIN tenants t ON p.tenant_id = t.id
    LEFT JOIN rooms   r ON t.room_id   = r.id
    WHERE MONTH(p.payment_date)=? AND YEAR(p.payment_date)=?
    ORDER BY p.payment_date DESC
");
$monthRes->bind_param('ii', $filterMonth, $filterYear);
$monthRes->execute();
$monthPayments = $monthRes->get_result()->fetch_all(MYSQLI_ASSOC);
$monthRes->close();
$totalMonth = array_sum(array_column($monthPayments, 'amount'));

// Total keseluruhan
$allRes = $conn->query("SELECT SUM(amount) as total, COUNT(*) as cnt FROM payments");
$allRow = $allRes->fetch_assoc();
$totalAll = $allRow['total'] ?? 0;
$totalTrx = $allRow['cnt']   ?? 0;

// Ringkasan per bulan (12 bulan terakhir)
$monthlyRes = $conn->query("
    SELECT
        DATE_FORMAT(payment_date, '%Y-%m') as ym,
        DATE_FORMAT(payment_date, '%b %Y') as label,
        SUM(amount) as total,
        COUNT(*) as cnt
    FROM payments
    WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY ym, label
    ORDER BY ym DESC
");
$monthly = $monthlyRes ? $monthlyRes->fetch_all(MYSQLI_ASSOC) : [];

// Daftar tahun tersedia
$yearRes = $conn->query("SELECT DISTINCT YEAR(payment_date) as y FROM payments ORDER BY y DESC");
$years   = $yearRes ? array_column($yearRes->fetch_all(MYSQLI_ASSOC), 'y') : [date('Y')];
if (!in_array(date('Y'), $years)) $years[] = date('Y');
rsort($years);

$monthNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',
               7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

$pageTitle = 'Laporan Pemasukan';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-chart-bar fa-fw"></i> Laporan</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Laporan</div>
    </div>
    <div style="display:flex;align-items:center;gap:.8rem;">
      <button onclick="printArea('printArea')" class="btn btn-secondary btn-sm">
        <i class="fa fa-print"></i> Cetak
      </button>
      <button class="menu-toggle"><i class="fa fa-bars"></i></button>
    </div>
  </div>

  <div class="page-content">

    <!-- Ringkasan Total -->
    <div class="stat-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:1.5rem;">
      <div class="stat-card" style="--stat-color:var(--accent);">
        <div class="stat-icon" style="background:var(--accent)"><i class="fa fa-coins"></i></div>
        <div class="stat-value" style="font-size:1.25rem;">Rp <?= number_format($totalAll,0,',','.') ?></div>
        <div class="stat-label">Total Pemasukan Keseluruhan</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--primary);">
        <div class="stat-icon"><i class="fa fa-receipt"></i></div>
        <div class="stat-value"><?= number_format($totalTrx) ?></div>
        <div class="stat-label">Total Transaksi</div>
      </div>
      <div class="stat-card" style="--stat-color:var(--success);">
        <div class="stat-icon" style="background:var(--success)"><i class="fa fa-calendar-check"></i></div>
        <div class="stat-value" style="font-size:1.25rem;">Rp <?= number_format($totalMonth,0,',','.') ?></div>
        <div class="stat-label">Bulan <?= $monthNames[$filterMonth] ?> <?= $filterYear ?></div>
      </div>
    </div>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.5rem;">

      <!-- Detail Bulan Dipilih -->
      <div>
        <div class="card">
          <div class="card-header" style="flex-wrap:wrap;gap:.8rem;">
            <h4><i class="fa fa-calendar fa-fw" style="color:var(--primary)"></i>
              Pemasukan — <?= $monthNames[$filterMonth] ?> <?= $filterYear ?>
            </h4>
            <!-- Filter Form -->
            <form method="GET" style="display:flex;gap:.5rem;flex-wrap:wrap;align-items:flex-end;">
              <select name="month" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <?php foreach ($monthNames as $m => $mn): ?>
                <option value="<?= $m ?>" <?= $m==$filterMonth?'selected':'' ?>><?= $mn ?></option>
                <?php endforeach; ?>
              </select>
              <select name="year" class="form-control" style="width:auto;" onchange="this.form.submit()">
                <?php foreach ($years as $y): ?>
                <option value="<?= $y ?>" <?= $y==$filterYear?'selected':'' ?>><?= $y ?></option>
                <?php endforeach; ?>
              </select>
            </form>
          </div>

          <div id="printArea">
            <!-- Print Header (tersembunyi di layar) -->
            <div style="display:none;" class="print-header">
              <h2>Laporan Pemasukan KostKu</h2>
              <p>Periode: <?= $monthNames[$filterMonth] ?> <?= $filterYear ?></p>
              <p>Dicetak: <?= date('d M Y H:i') ?></p>
            </div>

            <div class="table-wrapper">
              <table class="table">
                <thead>
                  <tr><th>#</th><th>Tanggal</th><th>Penghuni</th><th>Kamar</th><th>Durasi</th><th>Jatuh Tempo</th><th>Jumlah</th></tr>
                </thead>
                <tbody>
                <?php if (empty($monthPayments)): ?>
                  <tr><td colspan="7" class="text-center text-muted" style="padding:2rem;">Tidak ada pembayaran pada periode ini.</td></tr>
                <?php else: ?>
                <?php foreach ($monthPayments as $i => $p): ?>
                <tr>
                  <td><?= $i+1 ?></td>
                  <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                  <td><?= htmlspecialchars($p['full_name']) ?></td>
                  <td>Kamar <?= htmlspecialchars($p['room_number'] ?? '?') ?></td>
                  <td><?= $p['duration_month'] ?> bulan</td>
                  <td><?= date('d M Y', strtotime($p['due_date'])) ?></td>
                  <td style="font-weight:700;color:var(--success);">Rp <?= number_format($p['amount'],0,',','.') ?></td>
                </tr>
                <?php endforeach; ?>
                <tr style="background:var(--bg);">
                  <td colspan="6" style="text-align:right;font-weight:700;padding:.9rem 1rem;">Total <?= $monthNames[$filterMonth] ?> <?= $filterYear ?>:</td>
                  <td style="font-weight:800;color:var(--success);font-size:1.05rem;padding:.9rem 1rem;">Rp <?= number_format($totalMonth,0,',','.') ?></td>
                </tr>
                <?php endif; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>

      <!-- Ringkasan Bulanan -->
      <div>
        <div class="card">
          <div class="card-header"><h4><i class="fa fa-chart-line fa-fw" style="color:var(--primary)"></i> 12 Bulan Terakhir</h4></div>
          <div style="padding:0;">
            <?php if (empty($monthly)): ?>
              <div class="empty-state"><i class="fa fa-chart-bar"></i><p>Belum ada data.</p></div>
            <?php else: ?>
            <?php
            $maxVal = max(array_column($monthly, 'total')) ?: 1;
            foreach ($monthly as $m):
              $pct = round(($m['total'] / $maxVal) * 100);
            ?>
            <div style="padding:.75rem 1.2rem;border-bottom:1px solid var(--border);">
              <div style="display:flex;justify-content:space-between;margin-bottom:.35rem;font-size:.85rem;">
                <span style="font-weight:600;"><?= htmlspecialchars($m['label']) ?></span>
                <span style="color:var(--success);font-weight:700;">Rp <?= number_format($m['total'],0,',','.') ?></span>
              </div>
              <div style="background:var(--bg);border-radius:4px;height:8px;overflow:hidden;">
                <div style="height:100%;width:<?= $pct ?>%;background:linear-gradient(to right,var(--primary),var(--primary-light));border-radius:4px;transition:width .5s;"></div>
              </div>
              <div style="font-size:.75rem;color:var(--text-muted);margin-top:.25rem;"><?= $m['cnt'] ?> transaksi</div>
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

<style>
@media(max-width:900px){.page-content > div:last-child{grid-template-columns:1fr!important;}}
@media print{
  .sidebar,.topbar,.menu-toggle,.btn{display:none!important;}
  .main-content{margin-left:0!important;}
  .print-header{display:block!important;}
  .card{box-shadow:none!important;border:1px solid #ddd!important;}
}
</style>

<?php include '../includes/footer.php'; ?>
