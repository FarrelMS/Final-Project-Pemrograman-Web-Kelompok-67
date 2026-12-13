<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $pdo->prepare("INSERT INTO mata_kuliah (kode,nama,sks,semester,prodi_id,prasyarat) VALUES (?,?,?,?,?,?)")
            ->execute([strtoupper(trim($_POST['kode'])), trim($_POST['nama']), (int)$_POST['sks'], (int)$_POST['semester'], (int)$_POST['prodi_id'], trim($_POST['prasyarat'] ?: '-')]);
        set_flash('success', 'Mata kuliah berhasil ditambahkan.');
    } elseif ($act === 'delete') {
        $pdo->prepare("DELETE FROM mata_kuliah WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Mata kuliah dihapus.');
    }
    header('Location: matakuliah.php');
    exit;
}

$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY nama")->fetchAll();
$rows = $pdo->query("SELECT mk.*, p.kode AS kode_prodi FROM mata_kuliah mk JOIN program_studi p ON p.id=mk.prodi_id ORDER BY mk.semester, mk.kode")->fetchAll();
render_portal_start($pdo, 'Mata Kuliah', 'Admin · Master Akademik', 'matakuliah.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Tambah Mata Kuliah</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <div class="mb-2"><label class="form-label small fw-semibold">Kode MK *</label><input name="kode" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Nama MK *</label><input name="nama" required class="form-control form-control-sm"></div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small fw-semibold">SKS *</label><input type="number" name="sks" value="3" min="1" max="6" class="form-control form-control-sm"></div>
          <div class="col-6"><label class="form-label small fw-semibold">Semester *</label><input type="number" name="semester" value="3" min="1" max="8" class="form-control form-control-sm"></div>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Program Studi</label>
          <select name="prodi_id" class="form-select form-select-sm"><?php foreach ($prodiList as $p): ?><option value="<?= $p['id'] ?>"><?= e($p['nama']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-3"><label class="form-label small fw-semibold">Prasyarat</label><input name="prasyarat" value="-" class="form-control form-control-sm"></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Simpan MK</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-simhs overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Sem</th><th>Prodi</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $mk): ?>
              <tr>
                <td class="font-monospace fw-bold text-navy"><?= e($mk['kode']) ?></td>
                <td class="fw-semibold"><?= e($mk['nama']) ?></td>
                <td><?= $mk['sks'] ?></td><td><?= $mk['semester'] ?></td><td><?= e($mk['kode_prodi']) ?></td>
                <td class="text-end">
                  <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $mk['id'] ?>">
                    <button type="submit" data-confirm-delete="Hapus MK <?= e($mk['nama']) ?>?" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php render_portal_end(); ?>
