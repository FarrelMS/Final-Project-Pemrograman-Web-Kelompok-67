<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $pdo->prepare("INSERT INTO pengumuman (judul,kategori,target,tanggal,isi) VALUES (?,?,?,?,?)")
            ->execute([trim($_POST['judul']), $_POST['kategori'], $_POST['target'], date('Y-m-d'), trim($_POST['isi'])]);
        set_flash('success', 'Pengumuman dipublikasikan.');
    } elseif ($act === 'delete') {
        $pdo->prepare("DELETE FROM pengumuman WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Pengumuman dihapus.');
    }
    header('Location: pengumuman.php');
    exit;
}

$rows = $pdo->query("SELECT * FROM pengumuman ORDER BY id DESC")->fetchAll();
render_portal_start($pdo, 'Pengumuman', 'Admin · Informasi Kampus', 'pengumuman.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Buat Pengumuman</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <div class="mb-2"><label class="form-label small fw-semibold">Judul *</label><input name="judul" required class="form-control form-control-sm"></div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small fw-semibold">Kategori</label><select name="kategori" class="form-select form-select-sm"><option>Akademik</option><option>Keuangan</option><option>Kegiatan</option><option>Umum</option></select></div>
          <div class="col-6"><label class="form-label small fw-semibold">Target</label><select name="target" class="form-select form-select-sm"><option>Semua</option><option>Mahasiswa</option><option>Admin</option></select></div>
        </div>
        <div class="mb-3"><label class="form-label small fw-semibold">Isi *</label><textarea name="isi" rows="4" required class="form-control form-control-sm"></textarea></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Publikasikan</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8 d-flex flex-column gap-3">
    <?php foreach ($rows as $p): ?>
      <div class="card-simhs p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <span class="badge bg-navy"><?= e($p['kategori'].' · '.$p['target']) ?></span>
          <small class="text-muted"><?= e($p['tanggal']) ?></small>
        </div>
        <h6 class="fw-bold text-navy"><?= e($p['judul']) ?></h6>
        <p class="small text-secondary mb-3"><?= e($p['isi']) ?></p>
        <form method="POST" class="text-end"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
          <button type="submit" data-confirm-delete="Hapus pengumuman ini?" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php render_portal_end(); ?>
