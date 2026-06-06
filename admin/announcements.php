<?php
/* ============================================================
   FILE: project/admin/announcements.php
   Manajemen Pengumuman (Admin) — CRUD
   ============================================================ */
$basePath = '../';
include '../includes/auth_admin.php';
require_once '../config/database.php';

$msg = ''; $err = '';
$editData = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action  = $_POST['action'] ?? '';
    $title   = trim($_POST['title']   ?? '');
    $content = trim($_POST['content'] ?? '');

    if ($action === 'add') {
        if (!$title || !$content) { $err = 'Judul dan isi pengumuman wajib diisi.'; }
        else {
            $s = $conn->prepare("INSERT INTO announcements (title, content) VALUES (?, ?)");
            $s->bind_param('ss', $title, $content);
            $s->execute() ? $msg = 'Pengumuman berhasil ditambahkan.' : $err = 'Gagal menyimpan.';
        }

    } elseif ($action === 'edit') {
        $id = (int)$_POST['ann_id'];
        if (!$title || !$content) { $err = 'Judul dan isi tidak boleh kosong.'; }
        else {
            $s = $conn->prepare("UPDATE announcements SET title=?, content=? WHERE id=?");
            $s->bind_param('ssi', $title, $content, $id);
            $s->execute() ? $msg = 'Pengumuman diperbarui.' : $err = 'Gagal memperbarui.';
        }

    } elseif ($action === 'delete') {
        $id = (int)$_POST['ann_id'];
        $s  = $conn->prepare("DELETE FROM announcements WHERE id=?");
        $s->bind_param('i', $id);
        $s->execute() ? $msg = 'Pengumuman dihapus.' : $err = 'Gagal menghapus.';
    }
}

// Load untuk edit
if (!empty($_GET['edit'])) {
    $eid = (int)$_GET['edit'];
    $r   = $conn->prepare("SELECT * FROM announcements WHERE id=?");
    $r->bind_param('i', $eid); $r->execute();
    $editData = $r->get_result()->fetch_assoc();
    $r->close();
}

// Semua pengumuman
$res  = $conn->query("SELECT * FROM announcements ORDER BY created_at DESC");
$anns = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

$pageTitle = 'Pengumuman';
include '../includes/header.php';
?>
<div class="layout">
<?php include '../includes/sidebar_admin.php'; ?>
<div class="main-content">
  <div class="topbar">
    <div>
      <div class="page-title"><i class="fa fa-bullhorn fa-fw"></i> Pengumuman</div>
      <div class="breadcrumb"><a href="dashboard.php">Dashboard</a><span class="sep">/</span> Pengumuman</div>
    </div>
    <button class="menu-toggle"><i class="fa fa-bars"></i></button>
  </div>

  <div class="page-content">
    <?php if ($msg): ?><div class="alert alert-success" data-auto-dismiss><i class="fa fa-check"></i> <?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-danger"  data-auto-dismiss><i class="fa fa-xmark"></i> <?= htmlspecialchars($err) ?></div><?php endif; ?>

    <div style="display:grid;grid-template-columns:1fr 1.6fr;gap:1.5rem;">

      <!-- Form Tambah / Edit -->
      <div>
        <div class="card">
          <div class="card-header">
            <h4><?= $editData ? '<i class="fa fa-pen"></i> Edit Pengumuman' : '<i class="fa fa-plus"></i> Tambah Pengumuman' ?></h4>
            <?php if ($editData): ?>
            <a href="announcements.php" class="btn btn-secondary btn-sm">Batal Edit</a>
            <?php endif; ?>
          </div>
          <div class="card-body">
            <form method="POST">
              <input type="hidden" name="action" value="<?= $editData ? 'edit' : 'add' ?>">
              <?php if ($editData): ?>
              <input type="hidden" name="ann_id" value="<?= $editData['id'] ?>">
              <?php endif; ?>
              <div class="form-group">
                <label>Judul Pengumuman <span style="color:var(--danger)">*</span></label>
                <input type="text" name="title" class="form-control" required maxlength="150"
                       placeholder="Masukkan judul pengumuman"
                       value="<?= htmlspecialchars($editData['title'] ?? $_POST['title'] ?? '') ?>">
              </div>
              <div class="form-group">
                <label>Isi Pengumuman <span style="color:var(--danger)">*</span></label>
                <textarea name="content" class="form-control" rows="6" required
                          placeholder="Tulis isi pengumuman untuk penghuni..."><?= htmlspecialchars($editData['content'] ?? $_POST['content'] ?? '') ?></textarea>
              </div>
              <button type="submit" class="btn btn-primary btn-block">
                <i class="fa <?= $editData ? 'fa-save' : 'fa-paper-plane' ?>"></i>
                <?= $editData ? 'Simpan Perubahan' : 'Publikasikan' ?>
              </button>
            </form>
          </div>
        </div>
      </div>

      <!-- Daftar Pengumuman -->
      <div>
        <div class="card">
          <div class="card-header">
            <h4>Semua Pengumuman <span style="font-size:.82rem;color:var(--text-muted);font-weight:400;">(<?= count($anns) ?>)</span></h4>
          </div>
          <div style="max-height:600px;overflow-y:auto;">
            <?php if (empty($anns)): ?>
              <div class="empty-state"><i class="fa fa-bullhorn"></i><p>Belum ada pengumuman.</p></div>
            <?php else: ?>
            <?php foreach ($anns as $a): ?>
            <div style="padding:1.1rem 1.3rem;border-bottom:1px solid var(--border);<?= ($editData && $editData['id']==$a['id']) ? 'background:var(--info-bg);' : '' ?>">
              <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:.7rem;">
                <div style="flex:1;min-width:0;">
                  <div style="font-weight:700;font-size:.95rem;margin-bottom:.25rem;"><?= htmlspecialchars($a['title']) ?></div>
                  <div style="font-size:.85rem;color:var(--text-muted);margin-bottom:.5rem;white-space:pre-wrap;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($a['content']) ?></div>
                  <div style="font-size:.75rem;color:var(--text-light);"><i class="fa fa-clock"></i> <?= date('d M Y, H:i', strtotime($a['created_at'])) ?></div>
                </div>
                <div class="actions" style="flex-shrink:0;">
                  <a href="?edit=<?= $a['id'] ?>" class="btn btn-outline btn-sm"><i class="fa fa-pen"></i></a>
                  <form method="POST" style="display:inline" onsubmit="return confirmDelete('Hapus pengumuman ini?')">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="ann_id" value="<?= $a['id'] ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                  </form>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

<style>@media(max-width:800px){.page-content > div{grid-template-columns:1fr!important;}}</style>

<?php include '../includes/footer.php'; ?>
