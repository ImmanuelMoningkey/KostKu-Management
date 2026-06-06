<?php
/* ============================================================
   FILE: project/tenant/profile.php
   Profil Penghuni — Edit Identitas & Ganti Password Mandiri
   ============================================================ */
$basePath = '../';
include '../includes/auth_tenant.php';
require_once '../config/database.php';

$tid = (int)$_SESSION['tenant_id'];
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // AKSI A: PERBARUI BIODATA MANDIRI (NAMA & USERNAME)
    if ($action === 'update_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $username  = trim($_POST['username'] ?? '');

        if (!$full_name || !$username) {
            $err = 'Nama lengkap dan Username wajib diisi.';
        } else {
            // Validasi keunikan username agar tidak bentrok dengan user aktif lain
            $chk = $conn->prepare("SELECT id FROM tenants WHERE username = ? AND id != ? AND account_status = 'aktif' LIMIT 1");
            $chk->bind_param('si', $username, $tid);
            $chk->execute();
            if ($chk->get_result()->num_rows > 0) {
                $err = 'Username tersebut sudah terpakai. Silakan pilih nama lain.';
            } else {
                $u = $conn->prepare("UPDATE tenants SET full_name = ?, username = ? WHERE id = ?");
                $u->bind_param('ssi', $full_name, $username, $tid);
                if ($u->execute()) {
                    $msg = 'Profil identitas Anda berhasil diperbarui.';
                    $_SESSION['tenant_name'] = $full_name; // Sinkronisasi nama di sidebar/navbar
                } else {
                    $err = 'Gagal memperbarui identitas.';
                }
                $u->close();
            }
            $chk->close();
        }

    // AKSI B: GANTI PASSWORD 
    } elseif ($action === 'change_password') {
        $oldPw  = $_POST['old_password']  ?? '';
        $newPw  = $_POST['new_password']  ?? '';
        $confPw = $_POST['confirm_password'] ?? '';

        if (!$oldPw || !$newPw || !$confPw) {
            $err = 'Semua field password wajib diisi.';
        } elseif (strlen($newPw) < 6) {
            $err = 'Password baru minimal 6 karakter.';
        } elseif ($newPw !== $confPw) {
            $err = 'Konfirmasi password tidak cocok.';
        } else {
            $stmt = $conn->prepare("SELECT password FROM tenants WHERE id=?");
            $stmt->bind_param('i', $tid); $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc(); $stmt->close();

            if (!$row || !password_verify($oldPw, $row['password'])) {
                $err = 'Password lama salah.';
            } else {
                $hashed = password_hash($newPw, PASSWORD_DEFAULT);
                $u = $conn->prepare("UPDATE tenants SET password=? WHERE id=?");
                $u->bind_param('si', $hashed, $tid);
                $u->execute() ? $msg = 'Password Anda berhasil diperbarui.' : $err = 'Gagal memperbarui password.';
                $u->close();
            }
        }
    }
}

// Ambil data terbaru untuk dilempar ke form value
$stmt = $conn->prepare("SELECT t.*, r.room_number FROM tenants t LEFT JOIN rooms r ON t.room_id = r.id WHERE t.id = ?");
$stmt->bind_param('i', $tid);
$stmt->execute();
$me = $stmt->get_result()->fetch_assoc();
$stmt->close();

$pageTitle = 'Profil Saya';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_tenant.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-user-gear fa-fw"></i> Pengaturan Profil</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Profil</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fa fa-check"></i> <?= $msg ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"  data-auto-dismiss><i class="fa fa-xmark"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.5rem; align-items:start;">
      
      <div class="card">
        <div class="card-header"><h4><i class="fa fa-id-card fa-fw" style="color:var(--primary)"></i> Identitas Akun</h4></div>
        <div class="card-body" style="padding:1.5rem;">
          <div style="background:var(--bg); padding:.8rem 1rem; border-radius:var(--radius); margin-bottom:1.2rem; border:1px dashed var(--border);">
            <small style="color:var(--text-muted); text-transform:uppercase; font-weight:700; font-size:.75rem; letter-spacing:0.5px;">Nomor Kamar</small>
            <strong style="display:block; font-size:1.2rem; color:var(--primary);">Kamar <?= htmlspecialchars($me['room_number'] ?? '-') ?></strong>
          </div>
          
          <form method="POST">
            <input type="hidden" name="action" value="update_profile">
            <div class="form-group">
              <label>Nama Lengkap Penghuni <span style="color:var(--danger)">*</span></label>
              <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($me['full_name']) ?>" required>
            </div>
            <div class="form-group">
              <label>Username Akun <span style="color:var(--danger)">*</span></label>
              <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($me['username']) ?>" required>
              <div class="form-hint">Gunakan nama pengguna tanpa spasi untuk akses login.</div>
            </div>
            <button type="submit" class="btn btn-primary" style="margin-top:1rem; width:100%;">
              <i class="fa fa-floppy-disk"></i> Simpan Identitas Baru
            </button>
          </form>
        </div>
      </div>

      <div class="card">
        <div class="card-header"><h4><i class="fa fa-lock fa-fw" style="color:var(--primary)"></i> Keamanan Password</h4></div>
        <div class="card-body" style="padding:1.5rem;">
          <form method="POST">
            <input type="hidden" name="action" value="change_password">
            <div class="form-group">
              <label for="old_password">Password Saat Ini <span style="color:var(--danger)">*</span></label>
              <input type="password" id="old_password" name="old_password" class="form-control" placeholder="Masukkan password saat ini" required>
            </div>
            <div class="form-group">
              <label for="new_password">Password Baru <span style="color:var(--danger)">*</span></label>
              <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Minimal 6 karakter" required>
            </div>
            <div class="form-group">
              <label for="confirm_password">Konfirmasi Password Baru <span style="color:var(--danger)">*</span></label>
              <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Ulangi password baru" required>
            </div>
            <div class="alert alert-info" style="font-size:.85rem; margin-top:.5rem;">
              <i class="fa fa-circle-info"></i> Password default saat pertama kali adalah username Anda.
            </div>
            <button type="submit" class="btn btn-primary btn-block" style="margin-top:.5rem; width:100%;">
              <i class="fa fa-save"></i> Simpan Password Baru
            </button>
          </form>
        </div>
      </div>

    </div>
  </div>
</div>
</div>
<style>@media(max-width:750px){.page-content > div{grid-template-columns:1fr!important;}}</style>
<?php include '../includes/footer.php'; ?>