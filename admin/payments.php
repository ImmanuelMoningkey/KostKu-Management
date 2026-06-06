<?php
/* ============================================================
   FILE: project/admin/payments.php
   Manajemen Pembayaran (Admin) — Catat, Riwayat & Edit Transaksi
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

$msg = ''; 
$err = '';

// PROSES AKSI FORM (POST) 
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // Aksi Tambah Pembayaran
    if ($action === 'add') {
        $tenant_id      = (int)$_POST['tenant_id'];
        $payment_date   = $_POST['payment_date']   ?? '';
        $amount         = (float)str_replace(['.', ','], ['', '.'], $_POST['amount'] ?? '0');
        $duration_month = (int)$_POST['duration_month'];

        if (!$tenant_id || !$payment_date || !$amount || !$duration_month) {
            $err = 'Semua field wajib diisi.';
        } else {
            $due = date('Y-m-d', strtotime("+$duration_month months", strtotime($payment_date)));

            $conn->begin_transaction();
            try {
                $s = $conn->prepare("
                    INSERT INTO payments (tenant_id, payment_date, amount, duration_month, due_date)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $s->bind_param('isdis', $tenant_id, $payment_date, $amount, $duration_month, $due);
                $s->execute();
                $s->close();

                // Sinkronisasi due_date terbaru ke data penghuni
                $uTenant = $conn->prepare("UPDATE tenants SET due_date = ? WHERE id = ?");
                $uTenant->bind_param('si', $due, $tenant_id);
                $uTenant->execute();
                $uTenant->close();

                $conn->commit();
                $msg = 'Pembayaran berhasil dicatat.';
            } catch (Exception $e) {
                $conn->rollback();
                $err = 'Gagal mencatat pembayaran: ' . $e->getMessage();
            }
        }
    }

    // Aksi Edit/Koreksi Pembayaran
    if ($action === 'edit') {
        $payment_id     = (int)$_POST['payment_id'];
        $tenant_id      = (int)$_POST['tenant_id'];
        $payment_date   = $_POST['payment_date']   ?? '';
        $amount         = (float)str_replace(['.', ','], ['', '.'], $_POST['amount'] ?? '0');
        $duration_month = (int)$_POST['duration_month'];

        if (!$payment_id || !$tenant_id || !$payment_date || !$amount || !$duration_month) {
            $err = 'Semua field wajib diisi untuk memperbarui data.';
        } else {
            $due = date('Y-m-d', strtotime("+$duration_month months", strtotime($payment_date)));

            $conn->begin_transaction();
            try {
                // Update baris transaksi pembayaran terkait
                $s = $conn->prepare("UPDATE payments SET payment_date = ?, amount = ?, duration_month = ?, due_date = ? WHERE id = ?");
                $s->bind_param('sdisi', $payment_date, $amount, $duration_month, $due, $payment_id);
                $s->execute();
                $s->close();

                // Hitung & sinkronkan ulang due_date terakhir milik tenant berdasarkan transaksi paling barunya
                $resLatest = $conn->query("SELECT due_date FROM payments WHERE tenant_id = $tenant_id ORDER BY payment_date DESC, id DESC LIMIT 1");
                if ($resLatest && $resLatest->num_rows > 0) {
                    $latestDue = $resLatest->fetch_assoc()['due_date'];
                    $uTenant = $conn->prepare("UPDATE tenants SET due_date = ? WHERE id = ?");
                    $uTenant->bind_param('si', $latestDue, $tenant_id);
                    $uTenant->execute();
                    $uTenant->close();
                }

                $conn->commit();
                $msg = 'Riwayat pembayaran berhasil dikoreksi dan disinkronkan.';
            } catch (Exception $e) {
                $conn->rollback();
                $err = 'Gagal memperbarui riwayat pembayaran: ' . $e->getMessage();
            }
        }
    }
}

// AMBIL DATA UNTUK TABEL & DROPDOWN 
$res = $conn->query("
    SELECT p.*, t.full_name, r.room_number
    FROM payments p
    LEFT JOIN tenants t ON p.tenant_id = t.id
    LEFT JOIN rooms   r ON t.room_id   = r.id
    ORDER BY p.payment_date DESC, p.id DESC
");
$payments = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

$tenantsRes = $conn->query("
    SELECT t.id, t.full_name, r.room_number 
    FROM tenants t 
    LEFT JOIN rooms r ON t.room_id = r.id 
    WHERE t.account_status = 'aktif' 
    ORDER BY r.room_number
");
$activeTenants = $tenantsRes ? $tenantsRes->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Manajemen Pembayaran';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content" style="width: 100%; box-sizing: border-box; flex: 1; min-width: 0;">
  
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-money-bill-wave fa-fw"></i> Manajemen Pembayaran</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pembayaran</div>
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

    <div style="margin-bottom: 1.5rem;">
      <button class="btn btn-primary" onclick="openModal('addPayModal')">
        <i class="fa fa-plus"></i> Catat Pembayaran Baru
      </button>
    </div>

    <div class="card" style="width: 100%; box-sizing: border-box;">
      <div class="card-header">
        <h3>Riwayat Transaksi</h3>
      </div>
      <div class="card-body" style="overflow-x: auto; padding: 1.5rem;">
        <table class="table" style="width:100%;">
          <thead>
            <tr>
              <th>No</th>
              <th>Nama Penghuni</th>
              <th>Kamar</th>
              <th>Tanggal Bayar</th>
              <th>Jumlah Dibayar</th>
              <th>Durasi</th>
              <th>Jatuh Tempo</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($payments)): ?>
              <tr><td colspan="8" class="text-center text-muted" style="padding:2rem;">Belum ada riwayat pembayaran.</td></tr>
            <?php else: ?>
              <?php foreach ($payments as $i => $p): ?>
              <tr>
                <td><?= $i + 1 ?></td>
                <td style="font-weight:600;"><?= htmlspecialchars($p['full_name'] ?? 'Umum/Keluar') ?></td>
                <td><span class="badge badge-aktif">Kamar <?= htmlspecialchars($p['room_number'] ?? '-') ?></span></td>
                <td><?= date('d M Y', strtotime($p['payment_date'])) ?></td>
                <td style="font-weight:700; color:var(--success);">Rp <?= number_format($p['amount'], 0, ',', '.') ?></td>
                <td><?= $p['duration_month'] ?> bulan</td>
                <td><?= date('d M Y', strtotime($p['due_date'])) ?></td>
                <td>
                  <button class="btn btn-outline btn-sm" title="Edit Transaksi" 
                          onclick="openEditPayModal(<?= $p['id'] ?>, <?= $p['tenant_id'] ?>, '<?= htmlspecialchars($p['full_name'] ?? '', ENT_QUOTES) ?>', '<?= $p['payment_date'] ?>', <?= (int)$p['amount'] ?>, <?= $p['duration_month'] ?>)">
                    <i class="fa fa-pen"></i> Edit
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

<div class="modal-overlay" id="addPayModal">
  <div class="modal">
    <div class="modal-header">
      <h3>Catat Pembayaran Baru</h3>
      <button type="button" class="btn-close" onclick="closeModal('addPayModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="add">
      <div class="modal-body">
        <div class="form-group">
          <label>Pilih Penghuni <span style="color:var(--danger)">*</span></label>
          <select name="tenant_id" class="form-control" required>
            <option value="">-- Pilih Penghuni Aktif --</option>
            <?php foreach ($activeTenants as $at): ?>
              <option value="<?= $at['id'] ?>">Kamar <?= htmlspecialchars($at['room_number']) ?> - <?= htmlspecialchars($at['full_name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label>Tanggal Pembayaran <span style="color:var(--danger)">*</span></label>
          <input type="date" name="payment_date" class="form-control" required value="<?= date('Y-m-d') ?>">
        </div>
        <div class="form-group">
          <label>Jumlah Dibayar (Rp) <span style="color:var(--danger)">*</span></label>
          <input type="text" name="amount" class="form-control" placeholder="Contoh: 1.500.000" oninput="formatThousand(this)" required>
        </div>
        <div class="form-group">
          <label>Durasi Sewa (bulan) <span style="color:var(--danger)">*</span></label>
          <input type="number" name="duration_month" class="form-control" min="1" max="24" value="1" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('addPayModal')">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Transaksi</button>
      </div>
    </form>
  </div>
</div>

<div class="modal-overlay" id="editPayModal">
  <div class="modal">
    <div class="modal-header">
      <h3>Koreksi Riwayat Pembayaran</h3>
      <button type="button" class="btn-close" onclick="closeModal('editPayModal')">✕</button>
    </div>
    <form method="POST">
      <input type="hidden" name="action" value="edit">
      <input type="hidden" name="payment_id" id="edit_payment_id">
      <input type="hidden" name="tenant_id" id="edit_tenant_id">
      <div class="modal-body">
        <div class="form-group">
          <label>Nama Penghuni</label>
          <input type="text" id="edit_tenant_name" class="form-control" disabled style="background:#e9ecef; font-weight:600;">
        </div>
        <div class="form-group">
          <label>Tanggal Pembayaran <span style="color:var(--danger)">*</span></label>
          <input type="date" id="edit_payment_date" name="payment_date" class="form-control" required>
        </div>
        <div class="form-group">
          <label>Jumlah Dibayar (Rp) <span style="color:var(--danger)">*</span></label>
          <input type="text" id="edit_amount" name="amount" class="form-control" oninput="formatThousand(this)" required>
        </div>
        <div class="form-group">
          <label>Durasi Sewa (bulan) <span style="color:var(--danger)">*</span></label>
          <input type="number" id="edit_duration_month" name="duration_month" class="form-control" min="1" max="24" required>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="closeModal('editPayModal')">Batal</button>
        <button type="submit" class="btn btn-success">Simpan Perubahan</button>
      </div>
    </form>
  </div>
</div>

<script>
// Fungsi Pemisah Ribuan Otomatis (Titik) Saat Diketik
function formatThousand(input) {
    let value = input.value.replace(/\D/g, ""); // Buang karakter non-angka
    input.value = value.replace(/\B(?=(\d{3})+(?!\d))/g, "."); // Suntikkan tanda titik
}

// Membuka modal edit dan menyuntikkan data lama
function openEditPayModal(id, tenantId, tenantName, date, amount, duration) {
    document.getElementById('edit_payment_id').value = id;
    document.getElementById('edit_tenant_id').value = tenantId;
    document.getElementById('edit_tenant_name').value = tenantName;
    document.getElementById('edit_payment_date').value = date;
    
    // Format nominal ke ribuan sebelum ditampilkan di input teks modal edit
    let amountStr = amount.toString();
    document.getElementById('edit_amount').value = amountStr.replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    
    document.getElementById('edit_duration_month').value = duration;
    openModal('editPayModal');
}
</script>

<?php include '../includes/footer.php'; ?>