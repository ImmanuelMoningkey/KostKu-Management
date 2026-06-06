<?php
/* ============================================================
   FILE: project/guest/tim.php
   Halaman Tim Pengembang (Guest) — halaman statis
   ============================================================ */
session_start();
if (isset($_SESSION['admin_id']))  { header('Location: ../admin/dashboard.php');  exit; }
if (isset($_SESSION['tenant_id'])) { header('Location: ../tenant/dashboard.php'); exit; }

$pageTitle = 'Tim Pengembang';
$basePath  = '../';
include '../includes/header.php';
include '../includes/navbar_guest.php';

$tim = [
    ['nama' => 'Immanuel Gracio Moningkey', 'nim' => '240211060069'],
    ['nama' => 'Vaughn Samuel Christopher Toy', 'nim' => '240211060082'],
    ['nama' => 'Marchel Rafelino Kotta', 'nim' => '240211060111'],
];
?>

<div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:3rem 1.5rem;text-align:center;color:#fff;">
  <h1 style="color:#fff;margin-bottom:.5rem;">Tim Pengembang</h1>
  <p style="opacity:.8;max-width:500px;margin:0 auto;">Kelompok yang mengembangkan sistem KostKu Management</p>
</div>

<section class="section">
  <div class="section-inner">
    <div class="section-header">
      <h2>Anggota Kelompok</h2>
      <p>KostKu Management dikembangkan oleh tim berikut</p>
    </div>

    <div class="team-grid" style="max-width:800px;margin:0 auto;">
      <?php foreach ($tim as $anggota): 
        $initials = implode('', array_map(fn($w) => strtoupper($w[0]), explode(' ', $anggota['nama'])));
        $initials = substr($initials, 0, 2);
      ?>
      <div class="team-card">
        <div class="team-avatar"><?= htmlspecialchars($initials) ?></div>
        <div class="team-name"><?= htmlspecialchars($anggota['nama']) ?></div>
        <div class="team-nim"><?= htmlspecialchars($anggota['nim']) ?></div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- Info Proyek -->
    <div class="card" style="margin-top:2.5rem;max-width:700px;margin-left:auto;margin-right:auto;">
      <div class="card-header">
        <h3><i class="fa fa-code fa-fw" style="color:var(--primary)"></i> Tentang Proyek</h3>
      </div>
      <div class="card-body">
        <table style="width:100%;font-size:.9rem;border-collapse:collapse;">
          <tr><td style="padding:.5rem 0;color:var(--text-muted);font-weight:600;width:35%;">Nama Proyek</td><td>KostKu Management</td></tr>
          <tr><td style="padding:.5rem 0;color:var(--text-muted);font-weight:600;">Teknologi</td><td>PHP Native, MySQL, HTML/CSS/JS</td></tr>
          <tr><td style="padding:.5rem 0;color:var(--text-muted);font-weight:600;">Tahun</td><td><?= date('Y') ?></td></tr>
          <tr><td style="padding:.5rem 0;color:var(--text-muted);font-weight:600;">Deskripsi</td><td>Sistem Informasi Manajemen Kost Berbasis Web dengan fitur multi-user</td></tr>
        </table>
      </div>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-bottom"><p>&copy; <?= date('Y') ?> KostKu Management</p></div>
  </div>
</footer>

<?php include '../includes/footer.php'; ?>
