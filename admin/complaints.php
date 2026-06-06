<?php
/* ============================================================
   FILE: project/admin/complaints.php
   Manajemen Pengaduan (Admin) — Lihat & Update Status
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action'] ?? '';
    $comp_id    = (int)$_POST['comp_id'];

    if ($action === 'update_status') {
        $newStatus = $_POST['new_status'] ?? '';
        if (!in_array($newStatus, ['menunggu','diproses','selesai'])) {
            $err = 'Status tidak valid.';
        } else {
            $s = $conn->prepare("UPDATE complaints SET status=? WHERE id=?");
            $s->bind_param('si', $newStatus, $comp_id);
            $s->execute() ? $msg = "Status pengaduan diperbarui ke <strong>$newStatus</strong>." : $err = 'Gagal memperbarui.';
        }
    }
}

// Filter status
$filter  = $_GET['filter'] ?? 'menunggu';
$allowed = ['menunggu', 'diproses', 'selesai', 'all'];
if (!in_array($filter, $allowed)) $filter = 'menunggu';

// Menentukan klausa WHERE berdasarkan filter aktif
$where   = $filter !== 'all' ? "WHERE c.status = '$filter'" : '';

$res = $conn->query("
    SELECT c.*, t.full_name, r.room_number
    FROM complaints c
    LEFT JOIN tenants t ON c.tenant_id = t.id
    LEFT JOIN rooms   r ON t.room_id   = r.id
    $where
    ORDER BY
        CASE c.status WHEN 'menunggu' THEN 0 WHEN 'diproses' THEN 1 ELSE 2 END,
        c.created_at DESC
");
$complaints = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

// Badge counts
$counts = [];
foreach (['menunggu','diproses','selesai'] as $st) {
    $r = $conn->query("SELECT COUNT(*) as t FROM complaints WHERE status='$st'");
    $counts[$st] = $r->fetch_assoc()['t'];
}

$pageTitle = 'Pengaduan';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-triangle-exclamation fa-fw"></i> Pengaduan</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pengaduan</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fa fa-check"></i> <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"  data-auto-dismiss><i class="fa fa-xmark"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="page-header">
      <div>
        <h3 class="page-heading">Daftar Pengaduan</h3>
        <p class="page-sub"><?= count($complaints) ?> pengaduan ditampilkan</p>
      </div>
    </div>

    <!-- Filter Tabs -->
<div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-bottom:1.3rem;">
      
      <?php
      // Menampilkan Menunggu, Diproses, dan Selesai terlebih dahulu
      $tabInfo = [
          'menunggu' => ['btn-warning', 'fa-clock'],
          'diproses' => ['btn-warning', 'fa-spinner'],
          'selesai'  => ['btn-success', 'fa-check-circle']
      ];
      foreach ($tabInfo as $st => [$btnClass, $icon]): ?>
      <a href="?filter=<?= $st ?>" class="btn btn-sm <?= $filter === $st ? $btnClass : 'btn-secondary' ?>">
        <i class="fa <?= $icon ?>"></i> <?= ucfirst($st) ?>
        <?php if (!empty($counts[$st])): ?>
          <span style="background:rgba(255,255,255,.3);border-radius:99px;padding:0 .45rem;font-size:.75rem;"><?= $counts[$st] ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>

      <a href="?filter=all" class="btn btn-sm <?= $filter === 'all' ? 'btn-primary' : 'btn-secondary' ?>">
        <i class="fa fa-list fa-fw"></i> Semua 
        <span style="background:rgba(255,255,255,.25);border-radius:99px;padding:0 .5rem;font-size:.75rem;"><?= array_sum($counts) ?></span>
      </a>

    </div>

    <!-- Complaints List -->
    <?php if (empty($complaints)): ?>
      <div class="card">
        <div class="card-body">
          <div class="empty-state"><i class="fa fa-circle-check"></i><p>Tidak ada pengaduan <?= $filter !== 'all' ? "dengan status <strong>$filter</strong>" : '' ?>.</p></div>
        </div>
      </div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:1rem;">
      <?php foreach ($complaints as $c): ?>
      <div class="card" style="border-left:4px solid <?= $c['status']==='menunggu'?'var(--warning)':($c['status']==='diproses'?'var(--primary)':'var(--success)') ?>;">
        <div class="card-body">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
              <!-- Header -->
              <div style="display:flex;align-items:center;gap:.7rem;margin-bottom:.7rem;flex-wrap:wrap;">
                <div style="width:36px;height:36px;border-radius:50%;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;flex-shrink:0;">
                  <?= strtoupper(substr($c['full_name'] ?? 'T', 0, 1)) ?>
                </div>
                <div>
                  <div style="font-weight:700;"><?= htmlspecialchars($c['full_name'] ?? 'Penghuni') ?></div>
                  <div style="font-size:.78rem;color:var(--text-muted);">Kamar <?= htmlspecialchars($c['room_number'] ?? '?') ?> · <?= date('d M Y, H:i', strtotime($c['created_at'])) ?></div>
                </div>
                <span class="badge badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
              </div>
              <!-- Content -->
              <div style="background:var(--bg);border-radius:var(--radius);padding:.9rem 1rem;font-size:.9rem;line-height:1.65;white-space:pre-wrap;">
                <?= htmlspecialchars($c['content']) ?>
              </div>
            </div>

            <!-- Action Panel -->
            <div style="min-width:200px;flex-shrink:0;">
              <div style="font-size:.8rem;font-weight:600;color:var(--text-muted);margin-bottom:.5rem;">Perbarui Status</div>
              <form method="POST" style="display:flex;flex-direction:column;gap:.5rem;">
                <input type="hidden" name="action"   value="update_status">
                <input type="hidden" name="comp_id"  value="<?= $c['id'] ?>">
                <?php
                $nextMap = ['menunggu'=>['diproses','Tandai Diproses','btn-primary','fa-play'],
                            'diproses'=>['selesai','Tandai Selesai','btn-success','fa-check']];
                if (isset($nextMap[$c['status']])): [$ns, $label, $btnCls, $ico] = $nextMap[$c['status']]; ?>
                <input type="hidden" name="new_status" value="<?= $ns ?>">
                <button type="submit" class="btn <?= $btnCls ?> btn-sm">
                  <i class="fa <?= $ico ?>"></i> <?= $label ?>
                </button>
                <?php endif; ?>
              </form>
              <?php if ($c['status'] !== 'menunggu'): ?>
              <form method="POST" style="margin:0;margin-top:.5rem;">
                <input type="hidden" name="action"     value="update_status">
                <input type="hidden" name="comp_id"    value="<?= $c['id'] ?>">
                <input type="hidden" name="new_status" value="menunggu">
                <button type="submit" class="btn btn-secondary btn-sm" style="width:100%;">
                  <i class="fa fa-rotate-left"></i> Reset ke Menunggu
                </button>
              </form>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>
