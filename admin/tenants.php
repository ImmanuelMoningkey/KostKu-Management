<?php
/* ============================================================
   FILE: project/admin/tenants.php
   Manajemen Penghuni (Admin) — CRUD + Nonaktifkan
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

if ($action === 'toggle_status') {
        $tid    = (int)$_POST['tenant_id'];
        $newSt  = $_POST['new_status'];
        
        if (!in_array($newSt, ['aktif','nonaktif'])) { 
            $err = 'Status pengoperasian akun tidak valid.'; 
        } else {
            $conn->begin_transaction();
            try {
                // AMBIL DATA RUANGAN DAN NAMA AKUN SAAT INI
                $tRes = $conn->query("
                    SELECT t.username, t.room_id, r.room_number, r.status as room_status 
                    FROM tenants t 
                    LEFT JOIN rooms r ON t.room_id = r.id 
                    WHERE t.id = $tid
                ")->fetch_assoc();
                
                $curr_username = $tRes['username'] ?? '';
                $room_id       = $tRes['room_id'] ?? 0;
                $room_number   = $tRes['room_number'] ?? '';
                $room_status   = $tRes['room_status'] ?? 'kosong';

                if ($newSt === 'nonaktif') {
                    // Skenario A: Akun Dinonaktifkan (Penghuni Keluar Kost)
                    if (strpos($curr_username, '_nonaktif_') === false) {
                        $archived_name = $curr_username . '_nonaktif_' . $tid;
                        $uName = $conn->prepare("UPDATE tenants SET username = ? WHERE id = ?");
                        $uName->bind_param('si', $archived_name, $tid);
                        $uName->execute(); $uName->close();
                    }

                    // Ubah status hunian akun & kosongkan kamar fisik
                    $s = $conn->prepare("UPDATE tenants SET account_status='nonaktif' WHERE id=?");
                    $s->bind_param('i', $tid); $s->execute(); $s->close();

                    $uRoom = $conn->prepare("UPDATE rooms SET status='kosong' WHERE id=?");
                    $uRoom->bind_param('i', $room_id); $uRoom->execute(); $uRoom->close();

                } else {
                    // Skenario B: Akun Diaktifkan Kembali (Penghuni Lama Kembali Menyewa)
                    // 1. Validasi: Pastikan kamar lamanya saat ini sedang kosong
                    if ($room_status !== 'kosong') {
                        throw new Exception("Gagal mengaktifkan! Kamar $room_number saat ini sedang diisi oleh penghuni aktif lain.");
                    }

                    // 2. Kembalikan nama akun bersih semula (contoh: kamar01)
                    $clean_username = 'kamar' . $room_number;

                    // 3. Validasi: Pastikan nama akun bersih tersebut tidak sedang dipakai orang lain
                    $uChk = $conn->prepare("SELECT id FROM tenants WHERE username = ? AND account_status = 'aktif' LIMIT 1");
                    $uChk->bind_param('s', $clean_username);
                    $uChk->execute();
                    if ($uChk->get_result()->num_rows > 0) {
                        throw new Exception("Nama akun '$clean_username' sedang digunakan oleh penghuni aktif lain.");
                    }
                    $uChk->close();

                    // Restore nama akun & kembalikan status menjadi aktif
                    $uName = $conn->prepare("UPDATE tenants SET username = ?, account_status = 'aktif' WHERE id = ?");
                    $uName->bind_param('si', $clean_username, $tid);
                    $uName->execute(); $uName->close();

                    // Ubah kembali status fisik kamar menjadi terisi
                    $uRoom = $conn->prepare("UPDATE rooms SET status='terisi' WHERE id=?");
                    $uRoom->bind_param('i', $room_id); $uRoom->execute(); $uRoom->close();
                }

                $conn->commit();
                $msg = "Status hunian akun berhasil diperbarui dan disinkronkan.";
              } catch (Exception $e) {
                $conn->rollback();
                $err = $e->getMessage();
              }
            }
          } elseif ($action === 'edit') {
        $tid   = (int)$_POST['tenant_id'];
        $name  = trim($_POST['full_name'] ?? '');
        $cont  = trim($_POST['contact']   ?? '');
        if (!$name) { $err = 'Nama tidak boleh kosong.'; }
        else {
            $s = $conn->prepare("UPDATE tenants SET full_name=?, contact=? WHERE id=?");
            $s->bind_param('ssi', $name, $cont, $tid);
            $s->execute() ? $msg = 'Data penghuni diperbarui.' : $err = 'Gagal memperbarui.';
        }

    } elseif ($action === 'reset_password') {
        $tid = (int)$_POST['tenant_id'];
        $pwText = trim($_POST['new_password'] ?? '');
        if (!$pwText) { $err = 'Password baru tidak boleh kosong.'; }
        else {
            $pw  = password_hash($pwText, PASSWORD_DEFAULT);
            $s   = $conn->prepare("UPDATE tenants SET password=? WHERE id=?");
            $s->bind_param('si', $pw, $tid);
            $s->execute() ? $msg = "Password berhasil diubah." : $err = 'Gagal reset password.';
        }

    } elseif ($action === 'add_manual') {
        $room_id    = (int)$_POST['room_id'];
        $full_name  = trim($_POST['full_name'] ?? '');
        $contact    = trim($_POST['contact']   ?? '');
        $start_date = $_POST['start_date'] ?? '';
        $dur        = (int)$_POST['duration_month'];

        if (!$room_id || !$full_name || !$start_date || !$dur) {
            $err = 'Semua field wajib diisi.';
        } else {
            $rRow = $conn->query("SELECT room_number FROM rooms WHERE id=$room_id")->fetch_assoc();
            $defaultUser = 'kamar' . strtolower($rRow['room_number'] ?? $room_id);
            $username = !empty($_POST['custom_username']) ? trim($_POST['custom_username']) : $defaultUser;
            $password = !empty($_POST['custom_password']) ? $_POST['custom_password'] : $username;
            $pw       = password_hash($password, PASSWORD_DEFAULT);
            
            if (date('m-d', strtotime($start_date)) === '02-29') {
                $start_date = date('Y-03-01', strtotime($start_date));
            }
            $due      = date('Y-m-d', strtotime("+$dur months", strtotime($start_date)));

            $conn->begin_transaction();
            try {
                $s = $conn->prepare("INSERT INTO tenants (room_id,full_name,contact,username,password,start_date,due_date) VALUES (?,?,?,?,?,?,?)");
                $s->bind_param('issssss', $room_id, $full_name, $contact, $username, $pw, $start_date, $due);
                $s->execute(); $s->close();
                $u = $conn->prepare("UPDATE rooms SET status='terisi' WHERE id=?");
                $u->bind_param('i', $room_id); $u->execute(); $u->close();
                $conn->commit();
                $msg = "Penghuni ditambahkan. Login: <strong>$username</strong> / Password: <strong>$password</strong>";
              } catch (Exception $e) {
                $conn->rollback();
                $err = 'Gagal: '.$e->getMessage();
              }
            }
          }
        }

        $filter = $_GET['filter'] ?? 'aktif';
$where  = $filter === 'all' ? '' : ($filter === 'nonaktif' ? "WHERE t.account_status='nonaktif'" : "WHERE t.account_status='aktif'");

$res = $conn->query("
    SELECT t.*, r.room_number
    FROM tenants t LEFT JOIN rooms r ON t.room_id = r.id
    $where ORDER BY r.room_number
");
$tenants = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

// Kamar kosong untuk tambah manual
$kosongRes = $conn->query("SELECT id, room_number FROM rooms WHERE status='kosong' ORDER BY room_number");
$kosongRooms = $kosongRes ? $kosongRes->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Kelola Penghuni';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-users fa-fw"></i> Kelola Penghuni</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Penghuni</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fa fa-check"></i> <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"  data-auto-dismiss><i class="fa fa-xmark"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div class="page-header">
      <div>
        <h3 class="page-heading">Daftar Penghuni</h3>
        <p class="page-sub"><?= count($tenants) ?> penghuni ditemukan</p>
      </div>
      <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
        <?php foreach (['aktif'=>'Aktif','nonaktif'=>'Nonaktif','all'=>'Semua'] as $k=>$v): ?>
        <a href="?filter=<?= $k ?>" class="btn btn-sm <?= $filter===$k?'btn-primary':'btn-secondary' ?>"><?= $v ?></a>
        <?php endforeach; ?>
        <button class="btn btn-primary btn-sm" onclick="openModal('addTenantModal')"><i class="fa fa-plus"></i> Tambah Manual</button>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h4>Penghuni</h4>
        <input type="text" class="form-control" style="max-width:240px;" placeholder="Cari nama/kamar…" data-table-search="tenantTable">
      </div>
      <div class="table-wrapper">
        <table class="table" id="tenantTable">
          <thead><tr><th>#</th><th>Nama</th><th>Kamar</th><th>Username</th><th>Kontak</th><th>Mulai</th><th>Jatuh Tempo</th><th>Status Sewa</th><th>Akun</th><th>Aksi</th></tr></thead>
          <tbody>
          <?php if (empty($tenants)): ?>
            <tr><td colspan="10" class="text-center text-muted" style="padding:2rem;">Tidak ada penghuni.</td></tr>
          <?php else: ?>
          <?php foreach ($tenants as $i => $t): ?>
          <tr>
            <td><?= $i+1 ?></td>
            <td><strong><?= htmlspecialchars($t['full_name']) ?></strong></td>
            <td>Kamar <?= htmlspecialchars($t['room_number'] ?? '?') ?></td>
            <td><code style="font-size:.82rem;"><?= htmlspecialchars($t['username']) ?></code></td>
            <td><?= htmlspecialchars($t['contact']) ?></td>
            <td><?= date('d M Y', strtotime($t['start_date'])) ?></td>
            <td><?= date('d M Y', strtotime($t['due_date'])) ?></td>
            <td><span class="badge badge-<?= $t['rent_status'] ?>"><?= ucfirst($t['rent_status']) ?></span></td>
            <td><span class="badge <?= $t['account_status']==='aktif'?'badge-aktif':'badge-keluar' ?>"><?= $t['account_status'] ?></span></td>
            <td class="actions" style="min-width:180px;">
              <button class="btn btn-sm btn-outline" onclick="openEditModal(<?= $t['id'] ?>,'<?= htmlspecialchars($t['full_name'],ENT_QUOTES) ?>','<?= htmlspecialchars($t['contact'],ENT_QUOTES) ?>')">
                <i class="fa fa-pen"></i>
              </button>
              <!-- Toggle status -->
              <form method="POST" style="display:inline">
                <input type="hidden" name="action" value="toggle_status">
                <input type="hidden" name="tenant_id" value="<?= $t['id'] ?>">
                <input type="hidden" name="new_status" value="<?= $t['account_status']==='aktif'?'nonaktif':'aktif' ?>">
                <button type="submit" class="btn btn-sm <?= $t['account_status']==='aktif'?'btn-warning':'btn-success' ?>"
                        title="<?= $t['account_status']==='aktif'?'Nonaktifkan':'Aktifkan' ?>"
                        onclick="return confirm('<?= $t['account_status']==='aktif'?'Nonaktifkan':'Aktifkan' ?> akun <?= htmlspecialchars($t['full_name'],ENT_QUOTES) ?>?')">
                  <i class="fa <?= $t['account_status']==='aktif'?'fa-ban':'fa-circle-check' ?>"></i>
                </button>
              </form>
              <!-- Reset PW -->
              <button type="button" class="btn btn-sm btn-secondary" title="Reset Password" onclick="openResetModal(<?= $t['id'] ?>,'<?= htmlspecialchars($t['username'],ENT_QUOTES) ?>')">
                <i class="fa fa-key"></i>
              </button>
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

<!-- Modal Edit -->
<div class="modal-overlay" id="editModal">
  <div class="modal">
    <div class="modal-header"><h3>Edit Data Penghuni</h3><button class="btn-close" onclick="closeModal('editModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="tenant_id" id="edit_tenant_id">
      <div class="modal-body">
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="full_name" id="edit_full_name" class="form-control" required></div>
        <div class="form-group"><label>Nomor Kontak</label><input type="text" name="contact" id="edit_contact" class="form-control"></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal Tambah Manual -->
<div class="modal-overlay" id="addTenantModal">
  <div class="modal">
    <div class="modal-header"><h3>Tambah Penghuni Manual</h3><button class="btn-close" onclick="closeModal('addTenantModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="add_manual">
      <div class="modal-body">
        <div class="form-group"><label>Nama Lengkap</label><input type="text" name="full_name" class="form-control" required></div>
        <div class="form-group"><label>Kontak</label><input type="text" name="contact" class="form-control"></div>
        <div class="form-group">
          <label>Pilih Kamar Kosong</label>
          <select name="room_id" class="form-control" required>
            <option value="">-- Pilih kamar --</option>
            <?php foreach ($kosongRooms as $kr): ?>
            <option value="<?= $kr['id'] ?>">Kamar <?= htmlspecialchars($kr['room_number']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Tanggal Mulai</label><input type="date" name="start_date" id="start_date" class="form-control" required value="<?= date('Y-m-d') ?>"></div>
          <div class="form-group"><label>Durasi (bulan)</label><input type="number" name="duration_month" id="duration_month" class="form-control" min="1" max="24" value="1" required></div>
        </div>
        <div class="form-row">
          <div class="form-group"><label>Username Akun</label><input type="text" name="custom_username" class="form-control" placeholder="Biarkan kosong untuk kamar[no]"></div>
          <div class="form-group"><label>Password Akun</label><input type="password" name="custom_password" class="form-control" placeholder="Biarkan kosong (sama dgn username)"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addTenantModal')">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-plus"></i> Tambahkan</button>
      </div>
    </form>
  </div>
</div>

<script>
function openEditModal(id, name, contact) {
  document.getElementById('edit_tenant_id').value = id;
  document.getElementById('edit_full_name').value = name;
  document.getElementById('edit_contact').value   = contact;
  openModal('editModal');
}
function openResetModal(id, username) {
  document.getElementById('reset_tenant_id').value = id;
  document.getElementById('reset_username').value = username;
  openModal('resetModal');
}
</script>

<!-- Modal Reset Password -->
<div class="modal-overlay" id="resetModal">
  <div class="modal">
    <div class="modal-header"><h3>Reset Password</h3><button class="btn-close" onclick="closeModal('resetModal')">✕</button></div>
    <form method="POST">
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="tenant_id" id="reset_tenant_id">
      <div class="modal-body">
        <div class="form-group"><label>Username Penghuni</label><input type="text" id="reset_username" class="form-control" disabled></div>
        <div class="form-group"><label>Password Baru <span style="color:var(--danger)">*</span></label><input type="password" name="new_password" class="form-control" required></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('resetModal')">Batal</button>
        <button type="submit" class="btn btn-primary"><i class="fa fa-key"></i> Ubah Password</button>
      </div>
    </form>
  </div>
</div>

<?php include '../includes/footer.php'; ?>
