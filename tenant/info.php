<?php
/* ============================================================
   FILE: project/tenant/info.php
   Info Kost untuk Penghuni (versi login)
   ============================================================ */
$basePath = '../';
include '../includes/auth_tenant.php';
require_once '../config/database.php';

// Fetch rooms for denah
$roomResult = $conn->query("SELECT id, room_number, status FROM rooms ORDER BY room_number");
$rooms = $roomResult ? $roomResult->fetch_all(MYSQLI_ASSOC) : [];
$roomMap = [];
foreach ($rooms as $r) { $roomMap[$r['room_number']] = $r; }

$pageTitle = 'Info Kost';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_tenant.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-circle-info fa-fw"></i> Info Kost</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Info Kost</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

<div class="page-content">
  
<div class="card" style="margin-bottom: 2rem;">
    <div class="card-header">
      <h4><i class="fa fa-circle-info fa-fw" style="color:var(--primary)"></i> Fasilitas & Tata Letak Isi Kamar</h4>
    </div>
    <div class="card-body" style="text-align: center; padding: 1.5rem;">
      <p style="color: var(--text-muted); margin-bottom: 1rem; font-size: 0.9rem;">Berikut adalah susunan denah fasilitas standar di dalam setiap kamar KostKu.</p>
      <img src="../assets/img/denah_isi_kamar.png" alt="Denah Isi Kamar" style="max-width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
    </div>
  </div>

<div class="card">
    <div class="card-header">
      <h4><i class="fa fa-map fa-fw" style="color:var(--primary)"></i> Denah Hunian Kost & Status Real-Time</h4>
    </div>
<div class="card-body" style="padding: 1.5rem; text-align: left;">
  
  <div style="margin-bottom: 2rem; text-align: center;">
    <img src="../assets/img/denah_kamar.png" alt="Denah Kamar" style="max-width: 100%; height: auto; border-radius: var(--radius); box-shadow: 0 2px 8px rgba(0,0,0,0.05);">
  </div>

  <?php
  // Mengambil data status kamar secara independen untuk mencegah bentrok variabel antar halaman
  $mapResult = $conn->query("SELECT room_number, status FROM rooms");
  $roomStatusMap = [];
  if ($mapResult) {
      while ($row = $mapResult->fetch_assoc()) {
          $roomStatusMap[$row['room_number']] = $row['status'];
      }
  }
  ?>

  <div style="background: var(--surface); padding: 1.5rem; border: 1px solid var(--border); border-radius: var(--radius); overflow-x: auto; width: 100%; box-sizing: border-box; display: block;">
    <div style="min-width: 650px; display: flex; flex-direction: column; gap: 15px;">
      
      <div style="display: grid; grid-template-columns: repeat(6, 1fr); gap: 15px;">
        <?php
        $odds = ['01', '03', '05', '07', '09', '11'];
        foreach($odds as $num) {
            $status = $roomStatusMap[$num] ?? 'kosong';
            $label = $status === 'kosong' ? 'Kosong' : 'Terisi';
            $color = $status === 'kosong' ? 'var(--success)' : 'var(--danger)';
            $bg    = $status === 'kosong' ? 'var(--success-bg)' : 'var(--danger-bg)';
            $icon  = $status === 'kosong' ? 'fa-door-open' : 'fa-door-closed';
            
            echo '<div style="background: '.$bg.'; border: 2px solid '.$color.'; border-radius: 8px; padding: 1.2rem 0.5rem; text-align: center; color: '.$color.'; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center;">';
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
            
            echo '<div style="background: '.$bg.'; border: 2px solid '.$color.'; border-radius: 8px; padding: 1.2rem 0.5rem; text-align: center; color: '.$color.'; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; flex-direction: column; align-items: center; justify-content: center;">';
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

  <?php if (basename($_SERVER['PHP_SELF']) === 'denah.php'): ?>
  <div style="text-align:center; margin-top: 2rem;">
    <?php if (in_array('kosong', $roomStatusMap)): ?>
      <a href="../register.php" class="btn btn-primary btn-lg">
        <i class="fa fa-file-pen"></i> Daftar Kamar Sekarang
      </a>
    <?php else: ?>
      <div class="alert alert-warning" style="display:inline-flex;">
        <i class="fa fa-triangle-exclamation"></i> Semua kamar sudah terisi penuh. Hubungi admin kost.
      </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

</div>

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;margin-bottom:1.5rem;">
      <!-- Profil Kost -->
      <div class="card">
        <div class="card-header"><h4><i class="fa fa-house-chimney fa-fw" style="color:var(--primary)"></i> Profil Kost</h4></div>
        <div class="card-body">
          <table style="width:100%;font-size:.9rem;border-collapse:collapse;">
            <?php $info = [
              ['Nama Kost',    'KostKu'],
              ['Alamat',       'Wangurer Barat, Madidir, Bitung City, North Sulawesi'],
              ['Total Kamar',  '12 Kamar'],
              ['Jenis Kost',   'Putra / Putri'],
              ['Harga Sewa',   'Rp 1.000.000 / bulan'],
              ['Telepon/WA',   '0896-9780-9365'],
              ['Email',        'immanuelmoningkey@gmail.com'],
              ['Jam Admin',    'Senin–Minggu, 08.00–21.00'],
            ];
            foreach ($info as [$lbl, $val]): ?>
            <tr>
              <td style="padding:.5rem 0;color:var(--text-muted);font-weight:600;width:42%;font-size:.85rem;"><?= $lbl ?></td>
              <td style="padding:.5rem 0;"><?= $val ?></td>
            </tr>
            <?php endforeach; ?>
          </table>
        </div>
      </div>

      <!-- Kontak Darurat -->
      <div class="card">
        <div class="card-header"><h4><i class="fa fa-phone fa-fw" style="color:var(--success)"></i> Kontak Penting</h4></div>
        <div class="card-body">
          <?php $contacts = [
            ['fa-user-tie','Admin Kost','0896-9780-9365','Pengelola utama'],
            ['fa-wrench',  'Teknisi',   '0888-0458-7759','Untuk perbaikan fasilitas'],
            ['fa-shield',  'Keamanan',  '0895-3952-7019','Laporan keamanan 24 jam'],
          ];
          foreach ($contacts as [$icon, $name, $num, $desc]): ?>
          <div style="display:flex;align-items:center;gap:.9rem;padding:.7rem 0;border-bottom:1px solid var(--border);">
            <div style="width:40px;height:40px;border-radius:50%;background:var(--primary);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#fff;">
              <i class="fa <?= $icon ?>"></i>
            </div>
            <div>
              <div style="font-weight:700;font-size:.9rem;"><?= $name ?></div>
              <div style="font-size:.95rem;font-weight:600;color:var(--primary);"><?= $num ?></div>
              <div style="font-size:.78rem;color:var(--text-muted);"><?= $desc ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Fasilitas -->
    <div class="card" style="margin-bottom:1.5rem;">
      <div class="card-header"><h4><i class="fa fa-star fa-fw" style="color:var(--accent)"></i> Fasilitas Tersedia</h4></div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:.8rem;">
          <?php $fas = [
            ['fa-wifi',          'WiFi Gratis 24 Jam',  'Internet cepat'],
            ['fa-droplet',       'Air Bersih',          'Suplai non-stop'],
            ['fa-bolt',          'Listrik 24 Jam',      'Meteran sendiri'],
            ['fa-square-parking','Parkir Motor',        'Luas & aman'],
            ['fa-toilet',        'Kamar Mandi Dalam',   'Per kamar'],
            ['fa-snowflake',     'AC',                  'Di tiap kamar'],
            ['fa-shield-halved', 'Keamanan',            'Sistem kunci & penjaga'],
            ['fa-broom',         'Kebersihan',          'Dibersihkan rutin'],
          ];
          foreach ($fas as [$ic, $nm, $ds]): ?>
          <div style="display:flex;gap:.7rem;align-items:center;padding:.7rem;background:var(--bg);border-radius:var(--radius);border:1px solid var(--border);">
            <div style="width:32px;height:32px;border-radius:8px;background:var(--primary);color:#fff;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:.85rem;">
              <i class="fa <?= $ic ?>"></i>
            </div>
            <div>
              <div style="font-weight:700;font-size:.82rem;"><?= $nm ?></div>
              <div style="font-size:.72rem;color:var(--text-muted);"><?= $ds ?></div>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>

    <!-- Peraturan -->
    <div class="card">
      <div class="card-header"><h4><i class="fa fa-scroll fa-fw" style="color:var(--primary)"></i> Tata Tertib Penghuni</h4></div>
      <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1.5rem;">
          <div>
            <h4 style="color:var(--success);font-size:.92rem;margin-bottom:.8rem;"><i class="fa fa-check-circle"></i> Wajib Dilakukan</h4>
            <?php $do = ['Membayar sewa tepat waktu sesuai jatuh tempo','Menjaga kebersihan kamar dan lingkungan sekitar','Melapor ke admin jika ada tamu yang menginap','Mematikan listrik saat meninggalkan kamar','Menghormati dan tidak mengganggu penghuni lain','Lapor jika ada kerusakan fasilitas segera'];
            foreach ($do as $r): ?>
            <div style="display:flex;gap:.5rem;margin-bottom:.45rem;font-size:.87rem;">
              <i class="fa fa-circle-check" style="color:var(--success);margin-top:.18rem;flex-shrink:0;"></i>
              <span><?= $r ?></span>
            </div>
            <?php endforeach; ?>
          </div>
          <div>
            <h4 style="color:var(--danger);font-size:.92rem;margin-bottom:.8rem;"><i class="fa fa-ban"></i> Dilarang</h4>
            <?php $dont = ['Membawa tamu menginap tanpa izin admin','Membuat keributan atau suara keras di atas jam 22.00','Memindahkan atau merusak inventaris kost','Membuang sampah sembarangan di lingkungan kost','Melakukan kegiatan yang melanggar hukum','Menggunakan fasilitas umum secara berlebihan'];
            foreach ($dont as $r): ?>
            <div style="display:flex;gap:.5rem;margin-bottom:.45rem;font-size:.87rem;">
              <i class="fa fa-circle-xmark" style="color:var(--danger);margin-top:.18rem;flex-shrink:0;"></i>
              <span><?= $r ?></span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="alert alert-warning" style="margin-top:1rem;font-size:.85rem;">
          <i class="fa fa-triangle-exclamation"></i>
          Pelanggaran tata tertib dapat berakibat pada penonaktifan akun dan permintaan pindah kamar.
        </div>
      </div>
    </div>

    <!-- Tim Pengembang -->
    <div class="card" style="margin-top:1.5rem;">
      <div class="card-header"><h4><i class="fa fa-users fa-fw" style="color:var(--primary)"></i> Tim Pengembang</h4></div>
      <div class="card-body">
        <?php
        $tim = [
            ['nama' => 'Immanuel Gracio Moningkey', 'nim' => '240211060069'],
            ['nama' => 'Vaughn Samuel Christopher Toy', 'nim' => '240211060082'],
            ['nama' => 'Marchel Rafelino Kotta', 'nim' => '240211060111'],
        ];
        ?>
        <div class="team-grid">
          <?php foreach ($tim as $index => $t): ?>
          <div class="team-card">
            <div class="team-avatar">
              <i class="fa fa-user"></i>
            </div>
            <div class="team-name"><?= htmlspecialchars($t['nama']) ?></div>
            <div class="team-nim">NIM: <?= htmlspecialchars($t['nim']) ?></div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

<style>@media(max-width:750px){.page-content > div:first-child{grid-template-columns:1fr!important;}.card .card-body > div{grid-template-columns:1fr!important;}}</style>

<?php include '../includes/footer.php'; ?>
