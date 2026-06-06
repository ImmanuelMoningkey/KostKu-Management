<?php
/* ============================================================
   FILE: project/guest/informasi.php
   Halaman Informasi Kost (Guest)
   ============================================================ */
session_start();
if (isset($_SESSION['admin_id']))  { header('Location: ../admin/dashboard.php');  exit; }
if (isset($_SESSION['tenant_id'])) { header('Location: ../tenant/dashboard.php'); exit; }

$pageTitle = 'Informasi Kost';
$basePath  = '../';
include '../includes/header.php';
include '../includes/navbar_guest.php';
?>

<!-- Page Hero -->
<div style="background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:3rem 1.5rem;text-align:center;color:#fff;">
  <h1 style="color:#fff;margin-bottom:.5rem;">Informasi Kost</h1>
  <p style="opacity:.8;max-width:500px;margin:0 auto;">Semua yang perlu Anda ketahui tentang KostKu</p>
</div>

<section class="section">
  <div class="section-inner">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:2rem;margin-bottom:2rem;">
      <!-- Profil Kost -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fa fa-house-chimney fa-fw" style="color:var(--primary)"></i> Profil Kost</h3>
        </div>
        <div class="card-body">
          <table style="width:100%;font-size:.9rem;border-collapse:collapse;">
            <tr><td style="padding:.5rem .5rem .5rem 0;color:var(--text-muted);width:40%;font-weight:600;">Nama</td><td>KostKu</td></tr>
            <tr><td style="padding:.5rem .5rem .5rem 0;color:var(--text-muted);font-weight:600;">Alamat</td><td>Wangurer Barat, Madidir, Bitung City, North Sulawesi</td></tr>
            <tr><td style="padding:.5rem .5rem .5rem 0;color:var(--text-muted);font-weight:600;">Total Kamar</td><td>12 kamar</td></tr>
            <tr><td style="padding:.5rem .5rem .5rem 0;color:var(--text-muted);font-weight:600;">Jenis</td><td>Kost Putra/Putri</td></tr>
            <tr><td style="padding:.5rem .5rem .5rem 0;color:var(--text-muted);font-weight:600;">Harga Sewa</td><td style="color:var(--primary);font-weight:700;">Rp 1.000.000 / bulan</td></tr>
          </table>
        </div>
      </div>

      <!-- Kontak -->
      <div class="card">
        <div class="card-header">
          <h3><i class="fa fa-phone fa-fw" style="color:var(--primary)"></i> Kontak & Lokasi</h3>
        </div>
        <div class="card-body">
          <div style="display:flex;flex-direction:column;gap:.9rem;">
            <div style="display:flex;align-items:flex-start;gap:.8rem;">
              <div style="width:36px;height:36px;border-radius:8px;background:var(--info-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--info);"><i class="fa fa-phone"></i></div>
              <div>
                <div style="font-weight:600;font-size:.88rem;color:var(--text-muted);">Telepon / WhatsApp</div>
                <div>0896-9780-9365</div>
              </div>
            </div>
            <div style="display:flex;align-items:flex-start;gap:.8rem;">
              <div style="width:36px;height:36px;border-radius:8px;background:var(--success-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--success);"><i class="fa fa-envelope"></i></div>
              <div>
                <div style="font-weight:600;font-size:.88rem;color:var(--text-muted);">Email</div>
                <div>immanuelmoningkey@gmail.com</div>
              </div>
            </div>
            <div style="display:flex;align-items:flex-start;gap:.8rem;">
              <div style="width:36px;height:36px;border-radius:8px;background:var(--warning-bg);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:var(--warning);"><i class="fa fa-clock"></i></div>
              <div>
                <div style="font-weight:600;font-size:.88rem;color:var(--text-muted);">Jam Operasional</div>
                <div>Senin – Minggu, 08.00 – 21.00</div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Fasilitas Detail -->
    <div class="card" style="margin-bottom:2rem;">
      <div class="card-header">
        <h3><i class="fa fa-star fa-fw" style="color:var(--accent)"></i> Fasilitas Lengkap</h3>
      </div>
      <div class="card-body">
        <div class="info-grid" style="justify-content:center;">
          <?php
          $fasilitas = [
            ['fa-wifi','WiFi Gratis 24 Jam','Internet cepat'],
            ['fa-droplet','Air Bersih','Suplai non-stop'],
            ['fa-bolt','Listrik 24 Jam','Meteran sendiri'],
            ['fa-square-parking','Parkir Motor','Luas & aman'],
            ['fa-toilet','Kamar Mandi Dalam','Per kamar'],
            ['fa-snowflake','AC','Di tiap kamar'],
            ['fa-shield-halved','Keamanan','Sistem kunci & penjaga'],
            ['fa-broom','Kebersihan','Dibersihkan rutin'],
          ];
          foreach ($fasilitas as [$icon, $name, $desc]): ?>
          <div class="info-card" style="text-align:left;display:flex;align-items:flex-start;gap:.8rem;padding:1.2rem;background:var(--bg);border-radius:var(--radius);border:1px solid var(--border);width:100%;">
            <div style="width:36px;height:36px;border-radius:8px;background:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#fff;font-size:.9rem;"><i class="fa <?= $icon ?>"></i></div>
            <div>
              <div style="font-weight:700;font-size:.88rem;margin-bottom:0;"><?= $name ?></div>
              <div style="font-size:.78rem;color:var(--text-muted);margin:0;"><?= $desc ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Peraturan -->
    <div class="card">
      <div class="card-header">
        <h3><i class="fa fa-scroll fa-fw" style="color:var(--primary)"></i> Peraturan Kost</h3>
      </div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
          <div>
            <h4 style="color:var(--primary);margin-bottom:.8rem;font-size:.95rem;"><i class="fa fa-check-circle"></i> Wajib Dilakukan</h4>
            <ul style="list-style:none;display:flex;flex-direction:column;gap:.5rem;font-size:.9rem;">
              <?php foreach (['Membayar sewa tepat waktu', 'Menjaga kebersihan kamar dan lingkungan', 'Melapor kepada pengelola jika ada tamu', 'Mematikan lampu saat meninggalkan kamar', 'Menghormati penghuni lain'] as $r): ?>
              <li style="display:flex;align-items:flex-start;gap:.5rem;"><i class="fa fa-circle-check" style="color:var(--success);margin-top:.2rem;"></i><?= $r ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div>
            <h4 style="color:var(--danger);margin-bottom:.8rem;font-size:.95rem;"><i class="fa fa-ban"></i> Dilarang</h4>
            <ul style="list-style:none;display:flex;flex-direction:column;gap:.5rem;font-size:.9rem;">
              <?php foreach (['Membawa tamu menginap tanpa izin', 'Membuat keributan di atas jam 22.00', 'Memindahkan/merusak inventaris kost', 'Menyalakan musik keras-keras', 'Membuang sampah sembarangan'] as $r): ?>
              <li style="display:flex;align-items:flex-start;gap:.5rem;"><i class="fa fa-circle-xmark" style="color:var(--danger);margin-top:.2rem;"></i><?= $r ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        </div>
      </div>
    </div>

    <div style="text-align:center;margin-top:2rem;">
      <a href="../register.php" class="btn btn-primary btn-lg"><i class="fa fa-file-pen"></i> Daftar Kamar Sekarang</a>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-bottom"><p>&copy; <?= date('Y') ?> KostKu Management</p></div>
  </div>
</footer>

<style>
@media(max-width:700px){
  .section-inner > div:first-child { grid-template-columns:1fr!important; }
  .card-body > div:last-of-type { grid-template-columns:1fr!important; }
}
</style>

<?php include '../includes/footer.php'; ?>
