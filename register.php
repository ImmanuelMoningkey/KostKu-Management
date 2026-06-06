<?php
/* ============================================================
   FILE: project/register.php
   Halaman Pendaftaran Calon Penghuni (Guest)
   ============================================================ */
session_start();
if (isset($_SESSION['admin_id']))  { header('Location: admin/dashboard.php');  exit; }
if (isset($_SESSION['tenant_id'])) { header('Location: tenant/dashboard.php'); exit; }

require_once 'config/database.php';

$error   = '';
$success = '';

// Ambil daftar kamar kosong
$roomsRes = $conn->query("SELECT id, room_number FROM rooms WHERE status='kosong' ORDER BY room_number");
$rooms    = $roomsRes ? $roomsRes->fetch_all(MYSQLI_ASSOC) : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $contact   = trim($_POST['contact']   ?? '');
    $room_id   = (int)($_POST['room_id']  ?? 0);
    $notes     = trim($_POST['notes']     ?? '');

    if (!$full_name || !$contact || !$room_id) {
        $error = 'Nama lengkap, nomor kontak, dan pilihan kamar wajib diisi.';
    } elseif (!ctype_digit($contact)) {
        $error = 'Nomor kontak hanya boleh berisi angka.';
    } else {
        // Cek kamar masih kosong
        $chk = $conn->prepare("SELECT status FROM rooms WHERE id = ?");
        $chk->bind_param('i', $room_id);
        $chk->execute();
        $roomRow = $chk->get_result()->fetch_assoc();
        $chk->close();

        if (!$roomRow || $roomRow['status'] !== 'kosong') {
            $error = 'Kamar yang dipilih sudah tidak tersedia. Pilih kamar lain.';
        } else {
            $stmt = $conn->prepare("
                INSERT INTO registrations (full_name, contact, room_id, notes, status)
                VALUES (?, ?, ?, ?, 'menunggu')
            ");
            $stmt->bind_param('ssis', $full_name, $contact, $room_id, $notes);
            if ($stmt->execute()) {
                header('Location: login.php?success=registered'); exit;
            } else {
                $error = 'Terjadi kesalahan sistem. Coba lagi.';
            }
            $stmt->close();
        }
    }
}

$pageTitle = 'Daftar Kamar';
$basePath  = '';
include 'includes/header.php';
include 'includes/navbar_guest.php';
?>

<section class="section">
  <div class="section-inner" style="max-width:640px;">
    <div class="section-header" style="text-align:left;margin-bottom:1.5rem;">
      <h2>Daftar Kamar</h2>
      <p style="color:var(--text-muted);">Isi form di bawah untuk mendaftarkan diri. Admin akan menghubungi Anda setelah ditinjau.</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-danger" data-auto-dismiss="7000">
        <i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if (empty($rooms)): ?>
      <div class="alert alert-warning">
        <i class="fa fa-triangle-exclamation"></i>
        Saat ini semua kamar sudah terisi. Silakan hubungi admin untuk informasi lebih lanjut.
      </div>
    <?php else: ?>
    <div class="card">
      <div class="card-body">
        <form method="POST" data-validate>
          <div class="form-group">
            <label for="full_name">Nama Lengkap <span style="color:var(--danger)">*</span></label>
            <input type="text" id="full_name" name="full_name" class="form-control"
                   placeholder="Contoh: Budi Santoso" required
                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="contact">Nomor HP / WhatsApp <span style="color:var(--danger)">*</span></label>
            <input type="tel" id="contact" name="contact" class="form-control"
                   placeholder="Contoh: 08123456789" required
                   pattern="[0-9]*" inputmode="numeric" oninput="this.value = this.value.replace(/[^0-9]/g, '');"
                   value="<?= htmlspecialchars($_POST['contact'] ?? '') ?>">
          </div>
          <div class="form-group">
            <label for="room_id">Pilih Kamar <span style="color:var(--danger)">*</span></label>
            <select id="room_id" name="room_id" class="form-control" required>
              <option value="">-- Pilih kamar yang tersedia --</option>
              <?php foreach ($rooms as $room): ?>
                <option value="<?= $room['id'] ?>"
                  <?= (isset($_POST['room_id']) && $_POST['room_id'] == $room['id']) ? 'selected' : '' ?>>
                  Kamar <?= htmlspecialchars($room['room_number']) ?>
                </option>
              <?php endforeach; ?>
            </select>
            <div class="form-hint">Hanya kamar yang masih kosong yang ditampilkan.</div>
          </div>
          <div class="form-group">
            <label for="notes">Catatan Tambahan</label>
            <textarea id="notes" name="notes" class="form-control" rows="3"
                      placeholder="Opsional: tulis catatan atau pertanyaan untuk admin..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
          </div>
          <div style="display:flex;gap:.8rem;flex-wrap:wrap;margin-top:1rem;">
            <button type="submit" class="btn btn-primary btn-lg">
              <i class="fa fa-paper-plane"></i> Kirim Pendaftaran
            </button>
            <a href="index.php" class="btn btn-secondary btn-lg">Batal</a>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <div class="card" style="margin-top:1.2rem;background:var(--info-bg);border-color:var(--info);">
      <div class="card-body" style="color:var(--info);font-size:.88rem;">
        <strong><i class="fa fa-circle-info"></i> Informasi Proses Pendaftaran</strong>
        <ul style="margin-top:.6rem;padding-left:1.2rem;list-style:disc;">
          <li>Pendaftaran akan ditinjau oleh admin.</li>
          <li>Admin akan menghubungi Anda via nomor yang didaftarkan.</li>
          <li>Setelah disetujui, admin akan membuat akun login untuk Anda.</li>
          <li>Pembayaran dilakukan secara langsung kepada pengelola kost.</li>
        </ul>
      </div>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-bottom">
      <p>&copy; <?= date('Y') ?> KostKu Management</p>
    </div>
  </div>
</footer>

<?php include 'includes/footer.php'; ?>
