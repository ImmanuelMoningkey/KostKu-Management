<?php
/* ============================================================
   FILE: project/tenant/complaints.php
   Pengaduan Penghuni — Buat & Lihat Riwayat
   ============================================================ */
$basePath = '../';
include '../includes/auth_tenant.php';
require_once '../config/database.php';

$tid = (int)$_SESSION['tenant_id'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = trim($_POST['content'] ?? '');
    if (!$content) {
        $err = 'Isi pengaduan tidak boleh kosong.';
    } elseif (strlen($content) < 10) {
        $err = 'Pengaduan terlalu singkat. Mohon jelaskan dengan lebih detail.';
    } else {
        $s = $conn->prepare("INSERT INTO complaints (tenant_id, content, status) VALUES (?, ?, 'menunggu')");
        $s->bind_param('is', $tid, $content);
        $s->execute() ? $msg = 'Pengaduan berhasil dikirim. Admin akan segera menindaklanjuti.' : $err = 'Gagal mengirim pengaduan.';
        $s->close();
    }
}

// Riwayat pengaduan penghuni ini
$stmt = $conn->prepare("SELECT * FROM complaints WHERE tenant_id=? ORDER BY created_at DESC");
$stmt->bind_param('i', $tid); $stmt->execute();
$complaints = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Count per status
$menunggu  = count(array_filter($complaints, fn($c) => $c['status'] === 'menunggu'));
$diproses  = count(array_filter($complaints, fn($c) => $c['status'] === 'diproses'));
$selesai   = count(array_filter($complaints, fn($c) => $c['status'] === 'selesai'));

$pageTitle = 'Pengaduan';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_tenant.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-triangle-exclamation fa-fw"></i> Pengaduan</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pengaduan</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fa fa-check"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"  data-auto-dismiss><i class="fa fa-xmark"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1.5fr;gap:1.5rem;">

      <!-- Form Pengaduan -->
      <div>
        <div class="card">
          <div class="card-header"><h4><i class="fa fa-pen fa-fw" style="color:var(--primary)"></i> Kirim Pengaduan</h4></div>
          <div class="card-body">
            <form method="POST" data-validate>
              <div class="form-group">
                <label for="content">Isi Pengaduan <span style="color:var(--danger)">*</span></label>
                <textarea id="content" name="content" class="form-control" rows="6" required
                          placeholder="Ceritakan masalah atau keluhan yang Anda alami secara jelas dan detail..."></textarea>
                <div class="form-hint">Contoh: kerusakan fasilitas, gangguan kebersihan, masalah listrik, dll.</div>
              </div>
              <div class="alert alert-info" style="font-size:.85rem;">
                <i class="fa fa-circle-info"></i> Admin akan meninjau dan menindaklanjuti pengaduan Anda secepatnya.
              </div>
              <button type="submit" class="btn btn-primary btn-block">
                <i class="fa fa-paper-plane"></i> Kirim Pengaduan
              </button>
            </form>
          </div>
        </div>

        <!-- Stat kecil -->
        <?php if (!empty($complaints)): ?>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:.7rem;margin-top:1rem;">
          <div style="background:var(--warning-bg);border-radius:var(--radius);padding:.8rem;text-align:center;border:1px solid var(--warning);">
            <div style="font-size:1.4rem;font-weight:800;color:var(--warning);font-family:var(--font-display);"><?= $menunggu ?></div>
            <div style="font-size:.75rem;color:var(--warning);">Menunggu</div>
          </div>
          <div style="background:var(--info-bg);border-radius:var(--radius);padding:.8rem;text-align:center;border:1px solid var(--info);">
            <div style="font-size:1.4rem;font-weight:800;color:var(--info);font-family:var(--font-display);"><?= $diproses ?></div>
            <div style="font-size:.75rem;color:var(--info);">Diproses</div>
          </div>
          <div style="background:var(--success-bg);border-radius:var(--radius);padding:.8rem;text-align:center;border:1px solid var(--success);">
            <div style="font-size:1.4rem;font-weight:800;color:var(--success);font-family:var(--font-display);"><?= $selesai ?></div>
            <div style="font-size:.75rem;color:var(--success);">Selesai</div>
          </div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Riwayat Pengaduan -->
      <div>
        <div class="card">
          <div class="card-header"><h4><i class="fa fa-list fa-fw" style="color:var(--primary)"></i> Riwayat Pengaduan</h4></div>
          <?php if (empty($complaints)): ?>
            <div class="card-body">
              <div class="empty-state"><i class="fa fa-triangle-exclamation"></i><p>Anda belum pernah mengirim pengaduan.</p></div>
            </div>
          <?php else: ?>
          <div style="max-height:520px;overflow-y:auto;">
            <?php
            $borderColor = ['menunggu'=>'var(--warning)','diproses'=>'var(--primary)','selesai'=>'var(--success)'];
            foreach ($complaints as $c):
            ?>
            <div style="padding:1rem 1.2rem;border-bottom:1px solid var(--border);border-left:3px solid <?= $borderColor[$c['status']] ?? 'var(--border)' ?>;">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.7rem;margin-bottom:.5rem;flex-wrap:wrap;">
                <div style="font-size:.78rem;color:var(--text-muted);"><i class="fa fa-clock"></i> <?= date('d M Y, H:i', strtotime($c['created_at'])) ?></div>
                <span class="badge badge-<?= $c['status'] ?>"><?= ucfirst($c['status']) ?></span>
              </div>
              <div style="font-size:.9rem;line-height:1.65;color:var(--text);white-space:pre-wrap;"><?= htmlspecialchars($c['content']) ?></div>
              <?php if ($c['status'] === 'selesai'): ?>
              <div style="margin-top:.5rem;font-size:.78rem;color:var(--success);font-weight:600;"><i class="fa fa-circle-check"></i> Pengaduan ini telah diselesaikan.</div>
              <?php elseif ($c['status'] === 'diproses'): ?>
              <div style="margin-top:.5rem;font-size:.78rem;color:var(--info);font-weight:600;"><i class="fa fa-spinner fa-spin"></i> Sedang ditangani oleh admin.</div>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

<style>@media(max-width:800px){.page-content > div{grid-template-columns:1fr!important;}}</style>

<?php include '../includes/footer.php'; ?>
