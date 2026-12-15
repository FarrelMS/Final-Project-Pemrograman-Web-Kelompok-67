<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $pdo->prepare("INSERT INTO tahun_akademik (tahun, semester, periode_krs, status) VALUES (?,?,?,'Selesai')")
            ->execute([trim($_POST['tahun']), $_POST['semester'], trim($_POST['periode_krs'])]);
        set_flash('success', 'Tahun akademik ditambahkan.');
    } elseif ($act === 'activate') {
        $id = (int)$_POST['id'];
        $pdo->exec("UPDATE tahun_akademik SET status='Selesai'");
        $pdo->prepare("UPDATE tahun_akademik SET status='Aktif' WHERE id=?")->execute([$id]);
        set_flash('success', 'Tahun akademik aktif diperbarui.');
    }
    header('Location: tahun_akademik.php');
    exit;
}

$rows = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id DESC")->fetchAll();
render_portal_start($pdo, 'Tahun Akademik', 'Admin · Master Akademik', 'tahun_akademik.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Tambah Tahun Akademik</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <div class="mb-2"><label class="form-label small fw-semibold">Tahun *</label><input name="tahun" required placeholder="2025/2026" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Semester</label><select name="semester" class="form-select form-select-sm"><option>Ganjil</option><option>Genap</option></select></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Periode KRS *</label><input name="periode_krs" required placeholder="1–14 Agu 2026" class="form-control form-control-sm"></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Simpan</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-simhs overflow-hidden">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light"><tr><th>Tahun</th><th>Semester</th><th>Periode KRS</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $t): ?>
            <tr>
              <td class="fw-bold text-navy"><?= e($t['tahun']) ?></td>
              <td><?= e($t['semester']) ?></td>
              <td><?= e($t['periode_krs']) ?></td>
              <td><?= status_badge_html($t['status']) ?></td>
              <td class="text-end">
                <?php if ($t['status'] !== 'Aktif'): ?>
                  <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="activate"><input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button class="btn btn-sm btn-teal py-0 px-2" type="submit">Aktifkan</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php render_portal_end(); ?>
