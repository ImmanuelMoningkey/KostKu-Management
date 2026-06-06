<?php
/* ============================================================
   FILE: project/login.php
   Halaman Login (Admin & Penghuni)
   ============================================================ */
session_start();

if (isset($_SESSION['admin_id']))  { header('Location: admin/dashboard.php');  exit; }
if (isset($_SESSION['tenant_id'])) { header('Location: tenant/dashboard.php'); exit; }

require_once 'config/database.php';

$error   = '';
$success = '';

// Error dari middleware
$errorMap = [
    'unauthorized' => 'Sesi berakhir atau Anda tidak memiliki akses.',
    'nonaktif'     => 'Akun Anda telah dinonaktifkan. Hubungi admin.',
];
if (!empty($_GET['error']) && isset($errorMap[$_GET['error']])) {
    $error = $errorMap[$_GET['error']];
}
if (!empty($_GET['success']) && $_GET['success'] === 'registered') {
    $success = 'Pendaftaran berhasil! Tunggu konfirmasi dari admin.';
}

// Proses Login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$username || !$password) {
        $error = 'Username dan password wajib diisi.';
    } else {
        // Cek admin
        $stmt = $conn->prepare("SELECT id, username, password FROM admins WHERE username = ?");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['role']           = 'admin';
            header('Location: admin/dashboard.php'); exit;
        }

        // Cek tenant
        $stmt = $conn->prepare("
            SELECT t.id, t.username, t.password, t.full_name, t.account_status,
                   t.rent_status, r.room_number
            FROM tenants t
            LEFT JOIN rooms r ON t.room_id = r.id
            WHERE t.username = ?
        ");
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $tenant = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($tenant && password_verify($password, $tenant['password'])) {
            if ($tenant['account_status'] !== 'aktif') {
                $error = 'Akun Anda telah dinonaktifkan. Hubungi admin.';
            } else {
                $_SESSION['tenant_id']          = $tenant['id'];
                $_SESSION['tenant_name']        = $tenant['full_name'];
                $_SESSION['tenant_room']        = $tenant['room_number'];
                $_SESSION['tenant_rent_status'] = $tenant['rent_status'];
                $_SESSION['role']               = 'tenant';
                header('Location: tenant/dashboard.php'); exit;
            }
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

$pageTitle = 'Login';
$basePath  = '';
include 'includes/header.php';
?>

<div class="auth-wrap">
  <div class="auth-card">
    <div class="auth-header">
      <div class="auth-logo"><i class="fa fa-house-chimney"></i></div>
      <h2>KostKu Login</h2>
      <p>Masuk ke dashboard Anda</p>
    </div>
    <div class="auth-body">
      <?php if ($error): ?>
        <div class="alert alert-danger" data-auto-dismiss="6000">
          <i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success" data-auto-dismiss="6000">
          <i class="fa fa-circle-check"></i> <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <form method="POST" data-validate>
        <div class="form-group">
          <label for="username"><i class="fa fa-user fa-fw"></i> Username</label>
          <input type="text" id="username" name="username" class="form-control"
                 placeholder="Masukkan username" required
                 value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="password"><i class="fa fa-lock fa-fw"></i> Password</label>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Masukkan password" required>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg" style="margin-top:.5rem;">
          <i class="fa fa-right-to-bracket"></i> Masuk
        </button>
      </form>
    </div>
    <div class="auth-footer">
      Belum punya kamar? <a href="register.php">Daftar sekarang</a>
      &nbsp;·&nbsp; <a href="index.php">← Kembali ke Beranda</a>
    </div>
  </div>
</div>

<?php include 'includes/footer.php'; ?>
