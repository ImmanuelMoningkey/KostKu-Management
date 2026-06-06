<?php
/* ============================================================
   FILE: project/tenant/announcements.php
   Pengumuman untuk Penghuni
   ============================================================ */
$basePath = '../';
include '../includes/auth_tenant.php';
require_once '../config/database.php';

// Ambil semua pengumuman
$res  = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
$anns = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

// Untuk detail: klik satu pengumuman
$viewId   = (int)($_GET['id'] ?? 0);
$viewAnn  = null;
if ($viewId) {
    $s = $conn->prepare("SELECT * FROM announcements WHERE id=?");
    $s->bind_param('i', $viewId); $s->execute();
    $viewAnn = $s->get_result()->fetch_assoc(); $s->close();
}

$pageTitle = 'Pengumuman';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_tenant.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-bullhorn fa-fw"></i> Pengumuman</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pengumuman</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($viewAnn): ?>
    <!-- Detail Pengumuman -->
    <div style="margin-bottom:1rem;">
      <a href="announcements.php" class="btn btn-secondary btn-sm"><i class="fa fa-arrow-left"></i> Kembali ke Daftar</a>
    </div>
    <div class="card">
      <div class="card-body">
        <div style="margin-bottom:1rem;">
          <h2 style="margin-bottom:.4rem;"><?= htmlspecialchars($viewAnn['title']) ?></h2>
          <div style="font-size:.82rem;color:var(--text-muted);">
            <i class="fa fa-clock"></i> Diterbitkan: <?= date('d M Y, H:i', strtotime($viewAnn['created_at'])) ?>
          </div>
        </div>
        <hr class="divider">
        <div style="font-size:.95rem;line-height:1.8;white-space:pre-wrap;"><?= htmlspecialchars($viewAnn['content']) ?></div>
      </div>
    </div>

    <?php else: ?>
    <!-- Daftar Pengumuman -->
    <div class="page-header">
      <div>
        <h3 class="page-heading">Semua Pengumuman</h3>
        <p class="page-sub"><?= count($anns) ?> pengumuman tersedia</p>
      </div>
    </div>

    <?php if (empty($anns)): ?>
      <div class="card"><div class="card-body"><div class="empty-state"><i class="fa fa-bullhorn"></i><p>Belum ada pengumuman dari admin.</p></div></div></div>
    <?php else: ?>
    <div style="display:flex;flex-direction:column;gap:.9rem;">
      <?php foreach ($anns as $i => $a): ?>
      <a href="?id=<?= $a['id'] ?>" style="text-decoration:none;">
        <div class="card" style="transition:transform var(--transition),box-shadow var(--transition);cursor:pointer;" onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='var(--shadow)'" onmouseout="this.style.transform='';this.style.boxShadow=''">
          <div class="card-body" style="display:flex;align-items:flex-start;gap:1rem;">
            <div style="width:44px;height:44px;border-radius:var(--radius);background:<?= $i===0?'var(--accent)':'var(--primary)' ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#fff;">
              <i class="fa fa-bullhorn"></i>
            </div>
            <div style="flex:1;min-width:0;">
              <div style="display:flex;align-items:center;gap:.6rem;flex-wrap:wrap;margin-bottom:.3rem;">
                <div style="font-weight:700;color:var(--text);"><?= htmlspecialchars($a['title']) ?></div>
                <?php if ($i === 0): ?>
                <span style="background:var(--accent);color:#fff;font-size:.7rem;font-weight:700;padding:.15rem .5rem;border-radius:99px;">TERBARU</span>
                <?php endif; ?>
              </div>
              <div style="font-size:.85rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                <?= htmlspecialchars(substr($a['content'], 0, 120)) ?><?= strlen($a['content']) > 120 ? '…' : '' ?>
              </div>
              <div style="font-size:.75rem;color:var(--text-light);margin-top:.4rem;"><i class="fa fa-clock"></i> <?= date('d M Y', strtotime($a['created_at'])) ?></div>
            </div>
            <i class="fa fa-chevron-right" style="color:var(--border);flex-shrink:0;margin-top:.3rem;"></i>
          </div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</div>
</div>

<?php include '../includes/footer.php'; ?>
