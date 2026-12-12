<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $m = $pdo->prepare("SELECT nama, nim FROM mahasiswa WHERE id=?");
    $m->execute([$id]);
    $row = $m->fetch();
    if ($row) {
        $pdo->prepare("DELETE FROM users WHERE mahasiswa_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM mahasiswa WHERE id=?")->execute([$id]);
        log_activity($pdo, "Admin menghapus mahasiswa {$row['nama']} ({$row['nim']})", 'delete');
        set_flash('success', 'Data mahasiswa berhasil dihapus.');
    }
    header('Location: mahasiswa.php');
    exit;
}

$q = trim($_GET['q'] ?? '');
$prodi = (int)($_GET['prodi'] ?? 0);
$status = trim($_GET['status'] ?? '');

$sql = "SELECT m.*, p.nama AS nama_prodi FROM mahasiswa m JOIN program_studi p ON p.id=m.prodi_id WHERE 1=1";
$params = [];
if ($q !== '') { $sql .= " AND (m.nim LIKE ? OR m.nama LIKE ? OR m.email LIKE ?)"; $like = "%$q%"; array_push($params, $like, $like, $like); }
if ($prodi > 0) { $sql .= " AND m.prodi_id = ?"; $params[] = $prodi; }
if ($status !== '') { $sql .= " AND m.status = ?"; $params[] = $status; }
$sql .= " ORDER BY m.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();
$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY nama")->fetchAll();

render_portal_start($pdo, 'Data Mahasiswa', 'Admin · Manajemen Mahasiswa', 'mahasiswa.php');
?>
<div class="card-simhs overflow-hidden">
  <div class="p-3 p-md-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
    <form method="GET" class="d-flex flex-wrap gap-2 flex-grow-1">
      <input name="q" value="<?= e($q) ?>" class="form-control form-control-sm" style="max-width:240px;" placeholder="Cari NIM, nama, email...">
      <select name="prodi" class="form-select form-select-sm" style="max-width:190px;">
        <option value="0">Semua Prodi</option>
        <?php foreach ($prodiList as $p): ?>
          <option value="<?= $p['id'] ?>" <?= $prodi===(int)$p['id']?'selected':'' ?>><?= e($p['nama']) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="status" class="form-select form-select-sm" style="max-width:150px;">
        <option value="">Semua Status</option>
        <?php foreach (['Aktif','Cuti','Lulus','Nonaktif'] as $s): ?>
          <option value="<?= $s ?>" <?= $status===$s?'selected':'' ?>><?= $s ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn btn-sm btn-teal" type="submit">Filter</button>
    </form>
    <a href="mahasiswa_form.php" class="btn btn-sm btn-navy">+ Tambah Mahasiswa</a>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light text-uppercase">
        <tr><th>NIM</th><th>Nama Mahasiswa</th><th>Program Studi</th><th>Angkatan</th><th>Status</th><th class="text-end">Aksi</th></tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td colspan="6" class="text-center py-4 text-muted">Tidak ada data mahasiswa.</td></tr>
        <?php else: foreach ($rows as $m): ?>
          <tr>
            <td class="font-monospace fw-bold text-navy"><?= e($m['nim']) ?></td>
            <td><div class="fw-semibold"><?= e($m['nama']) ?></div><small class="text-muted"><?= e($m['email']) ?></small></td>
            <td><?= e($m['nama_prodi']) ?></td>
            <td><?= e($m['angkatan']) ?></td>
            <td><?= status_badge_html($m['status']) ?></td>
            <td class="text-end text-nowrap">
              <a href="mahasiswa_detail.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-primary py-0 px-2">Detail</a>
              <a href="mahasiswa_form.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-outline-warning py-0 px-2">Edit</a>
              <form method="POST" class="d-inline">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                <button type="submit" data-confirm-delete="Hapus mahasiswa <?= e($m['nama']) ?> (<?= e($m['nim']) ?>)?" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_portal_end(); ?>
