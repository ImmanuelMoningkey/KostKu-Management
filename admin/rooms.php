<?php
/* ============================================================
   FILE: project/admin/rooms.php
   Manajemen Kamar (Admin)
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

$msg = '';
$err = '';

// Mengatasi aksi hapus kamar kosong jika dibutuhkan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)$_POST['room_id'];
        // Pastikan kamar tidak sedang ditempati akun aktif
        $chk = $conn->prepare("SELECT id FROM tenants WHERE room_id = ? AND account_status = 'aktif' LIMIT 1");
        $chk->bind_param('i', $id);
        $chk->execute();
        if ($chk->get_result()->num_rows) {
            $err = "Kamar tidak bisa dihapus karena sedang dihuni.";
        } else {
            $s = $conn->prepare("DELETE FROM rooms WHERE id = ?");
            $s->bind_param('i', $id);
            $s->execute() ? $msg = "Kamar berhasil dihapus." : $err = "Gagal menghapus kamar.";
        }
    }
}

// Pengambilan data status kamar terkini
$roomResult = $conn->query("SELECT id, room_number, status FROM rooms ORDER BY room_number");
$rooms = $roomResult ? $roomResult->fetch_all(MYSQLI_ASSOC) : [];
$roomStatusMap = [];
foreach ($rooms as $r) {
    $roomStatusMap[$r['room_number']] = $r['status'];
}

$pageTitle = 'Manajemen Kamar';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content" style="width: 100%; box-sizing: border-box; flex: 1; min-width: 0;">
  
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-door-open fa-fw"></i> Manajemen Kamar</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Kamar</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content" style="max-width: 100%; margin: 0; padding: 1.5rem; box-sizing: border-box;">
    <?php if ($msg): ?>
      <div class="alert alert-success" data-auto-dismiss="5000"><i class="fa fa-circle-check"></i> <?= $msg ?></div>
    <?php endif; ?>
    <?php if ($err): ?>
      <div class="alert alert-danger" data-auto-dismiss="5000"><i class="fa fa-circle-exclamation"></i> <?= $err ?></div>
    <?php endif; ?>

    <div class="card" style="width: 100%; margin: 0 0 2rem 0; box-sizing: border-box;">
      <div class="card-header">
        <h4><i class="fa fa-map fa-fw" style="color:var(--primary)"></i> Visualisasi Denah Hunian Kost Real-Time</h4>
      </div>
      <div class="card-body" style="padding: 1.5rem; box-sizing: border-box;">
        
        <div style="margin-bottom: 2rem; text-align: center;">
          <img src="../assets/img/denah_kamar.png" alt="Denah Kamar" style="max-width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
        </div>

        <div style="background: var(--surface); padding: 1.5rem; border: 1px solid var(--border); border-radius: var(--radius); overflow-x: auto; width: 100%; box-sizing: border-box;">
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

    <div class="card" style="width: 100%; box-sizing: border-box;">
      <div class="card-header">
        <h3>Daftar Kamar</h3>
      </div>
      <div class="card-body" style="overflow-x: auto; padding: 1.5rem;">
        <table class="table" style="width:100%;">
          <thead>
            <tr>
              <th>No</th>
              <th>Nomor Kamar</th>
              <th>Status Hunian</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($rooms)): ?>
              <tr><td colspan="4" class="text-center text-muted" style="padding:2rem;">Data kamar tidak ditemukan.</td></tr>
            <?php else: ?>
              <?php foreach ($rooms as $i => $r): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td style="font-weight:700;">Kamar <?= htmlspecialchars($r['room_number']) ?></td>
                <td>
                  <span class="badge badge-<?= $r['status'] === 'terisi' ? 'danger' : 'aktif' ?>">
                    <?= $r['status'] === 'terisi' ? 'Terisi' : 'Kosong' ?>
                  </span>
                </td>
                <td>
                  <?php if ($r['status'] === 'kosong'): ?>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Hapus kamar <?= $r['room_number'] ?>?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="room_id" value="<?= $r['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                  </form>
                  <?php else: ?>
                  <span class="text-muted" style="font-size:.8rem;">Dihuni</span>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</div>
</div>
<?php include '../includes/footer.php'; ?>