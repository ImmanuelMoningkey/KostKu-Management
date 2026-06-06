<?php
/* ============================================================
   FILE: project/admin/registrations.php
   Manajemen Pendaftaran (Admin)
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $reg_id = (int)($_POST['reg_id'] ?? 0);

    if ($action === 'tolak') {
        $s = $conn->prepare("UPDATE registrations SET status='ditolak' WHERE id=?");
        $s->bind_param('i', $reg_id);
        $s->execute() ? $msg = 'Pendaftaran ditolak.' : $err = 'Gagal memperbarui.';

    } elseif ($action === 'setujui') {
        $start_date     = $_POST['start_date'] ?? '';
        $duration_month = (int)($_POST['duration_month'] ?? 1);

        if (!$start_date || !$duration_month) {
            $err = 'Tanggal masuk dan durasi sewa wajib diisi.';
        } else {
            $s = $conn->prepare("SELECT * FROM registrations WHERE id=? AND status='menunggu'");
            $s->bind_param('i', $reg_id); $s->execute();
            $reg = $s->get_result()->fetch_assoc(); $s->close();

            if (!$reg) {
                $err = 'Data pendaftaran tidak ditemukan atau sudah diproses.';
            } else {
                if (date('m-d', strtotime($start_date)) === '02-29') {
                    $start_date = date('Y-03-01', strtotime($start_date));
                }
                $due = date('Y-m-d', strtotime("+$duration_month months", strtotime($start_date)));

                $rRes = $conn->prepare("SELECT room_number FROM rooms WHERE id=?");
                $rRes->bind_param('i', $reg['room_id']); $rRes->execute();
                $roomRow = $rRes->get_result()->fetch_assoc(); $rRes->close();
                
                $defaultUser = 'kamar' . strtolower($roomRow['room_number']);
                $username = !empty($_POST['custom_username']) ? trim($_POST['custom_username']) : $defaultUser;
                $passwordText = !empty($_POST['custom_password']) ? $_POST['custom_password'] : $username;
                $password = password_hash($passwordText, PASSWORD_DEFAULT);

                $conn->begin_transaction();
                try {
                    $ins = $conn->prepare("
                        INSERT INTO tenants (room_id, full_name, contact, username, password, start_date, due_date, rent_status, account_status)
                        VALUES (?, ?, ?, ?, ?, ?, ?, 'aktif', 'aktif')
                    ");
                    $ins->bind_param('issssss', $reg['room_id'], $reg['full_name'], $reg['contact'], $username, $password, $start_date, $due);
                    $ins->execute(); $ins->close();

                    $u1 = $conn->prepare("UPDATE rooms SET status='terisi' WHERE id=?");
                    $u1->bind_param('i', $reg['room_id']); $u1->execute(); $u1->close();

                    $u2 = $conn->prepare("UPDATE registrations SET status='disetujui' WHERE id=?");
                    $u2->bind_param('i', $reg_id); $u2->execute(); $u2->close();

                    $conn->commit();
                    $msg = "Pendaftaran disetujui. Akun: <strong>$username</strong>";
                } catch (Exception $e) {
                    $conn->rollback();
                    $err = 'Terjadi kesalahan: ' . $e->getMessage();
                }
            }
        }
    }
}

// Filter
$filter = $_GET['filter'] ?? 'menunggu';
$allowed = ['menunggu','disetujui','ditolak','all'];
if (!in_array($filter, $allowed)) $filter = 'menunggu';

$where = $filter !== 'all' ? "WHERE reg.status = '$filter'" : '';
$res = $conn->query("
    SELECT reg.*, r.room_number
    FROM registrations reg
    LEFT JOIN rooms r ON reg.room_id = r.id
    $where
    ORDER BY reg.created_at DESC
");
$regs = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

$pendingCount = $conn->query("SELECT COUNT(*) as t FROM registrations WHERE status='menunggu'")->fetch_assoc()['t'];

$pageTitle = 'Pendaftaran';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-file-pen fa-fw"></i> Pendaftaran</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pendaftaran</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fa fa-check"></i> <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"  data-auto-dismiss><i class="fa fa-triangle-exclamation"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div style="display:flex;gap:.5rem;margin-bottom:1.2rem;flex-wrap:wrap;">
      <?php foreach (['menunggu'=>'Menunggu','disetujui'=>'Disetujui','ditolak'=>'Ditolak','all'=>'Semua'] as $k=>$v): ?>
      <a href="?filter=<?= $k ?>" class="btn btn-sm <?= $filter===$k?'btn-primary':'btn-secondary' ?>">
        <?= $v ?>
        <?php if ($k==='menunggu' && $pendingCount > 0): ?>
          <span style="background:#fff;color:var(--primary);border-radius:99px;padding:0 .4rem;font-size:.75rem;font-weight:800;"><?= $pendingCount ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <div class="card-header"><h4>Daftar Pendaftaran</h4></div>
      <div class="table-wrapper">
        <table class="table">
          <thead><tr><th>#</th><th>Nama</th><th>Kontak</th><th>Kamar</th><th>Catatan</th><th>Tanggal</th><th>Status</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if (empty($regs)): ?>
            <tr><td colspan="8" class="text-center text-muted" style="padding:2rem;">Tidak ada data pendaftaran <?= $filter !== 'all' ? "dengan status <strong>$filter</strong>" : '' ?>.</td></tr>
          <?php else: ?>
          <?php foreach ($regs as $i => $r): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($r['full_name']) ?></strong></td>
            <td><?= htmlspecialchars($r['contact']) ?></td>
            <td>Kamar <?= htmlspecialchars($r['room_number'] ?? '?') ?></td>
            <td style="max-width:160px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= $r['notes'] ? htmlspecialchars($r['notes']) : '<span class="text-muted">—</span>' ?></td>
            <td style="white-space:nowrap;"><?= date('d M Y', strtotime($r['created_at'])) ?></td>
            <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
            <td class="actions">
              <?php if ($r['status'] === 'menunggu'): ?>
              <button class="btn btn-success btn-sm" onclick="openApproveModal(<?= $r['id'] ?>,'<?= htmlspecialchars($r['full_name'], ENT_QUOTES) ?>','<?= htmlspecialchars($r['room_number'], ENT_QUOTES) ?>')">
                <i class="fa fa-check"></i> Setujui
              </button>
              <form method="POST" style="display:inline" onsubmit="return confirmDelete('Tolak pendaftaran ini?')">
                <input type="hidden" name="action" value="tolak">
                <input type="hidden" name="reg_id" value="<?= $r['id'] ?>">
                <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-xmark"></i> Tolak</button>
              </form>
              <?php else: ?>
              <span class="text-muted" style="font-size:.8rem;">—</span>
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

<div class="modal-overlay" id="approveModal">
  <div class="modal">
    <div class="modal-header">
      <h3>Setujui Pendaftaran</h3>
      <button class="btn-close" onclick="closeModal('approveModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="setujui">
      <input type="hidden" name="reg_id" id="approve_reg_id">
      <div class="modal-body">
        <div id="approveInfo" style="background:var(--bg);border-radius:var(--radius);padding:.9rem 1rem;margin-bottom:1.1rem;font-size:.9rem;"></div>
        <div class="form-group">
          <label>Tanggal Mulai Sewa <span style="color:var(--danger)">*</span></label>
          <input type="date" id="start_date" name="start_date" class="form-control" required
                 value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>Durasi Sewa (bulan) <span style="color:var(--danger)">*</span></label>
          <input type="number" id="duration_month" name="duration_month" class="form-control"
                 min="1" max="24" value="1" required>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Username Akun</label><input type="text" name="custom_username" class="form-control" placeholder="Biarkan kosong untuk kamar[no]"></div>
          <div class="form-group"><label>Password Akun</label><input type="password" name="custom_password" class="form-control" placeholder="Biarkan kosong (sama dgn username)"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('approveModal')">Batal</button>
        <button type="submit" class="btn btn-success"><i class="fa fa-check"></i> Konfirmasi Setujui</button>
      </div>
    </form>
  </div>
</div>

<script>
function openApproveModal(id, name, room) {
  document.getElementById('approve_reg_id').value = id;
  document.getElementById('approveInfo').innerHTML =
    '<strong>Calon Penghuni:</strong> ' + name + '<br><strong>Kamar:</strong> ' + room;
  openModal('approveModal');
}
</script>

<?php include '../includes/footer.php'; ?>