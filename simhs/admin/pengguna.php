<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$curUser = require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $pdo->prepare("INSERT INTO users (username,nama,email,password_hash,role,status) VALUES (?,?,?,?,?,'Aktif')")
            ->execute([trim($_POST['username']), trim($_POST['nama']), trim($_POST['email']), password_hash($_POST['password'], PASSWORD_DEFAULT), $_POST['role']]);
        set_flash('success', 'Pengguna baru ditambahkan.');
    } elseif ($act === 'toggle') {
        $id = (int)$_POST['id'];
        if ($id === (int)$curUser['id']) set_flash('danger', 'Tidak dapat menonaktifkan akun sendiri.');
        else {
            $pdo->prepare("UPDATE users SET status = IF(status='Aktif','Nonaktif','Aktif') WHERE id=?")->execute([$id]);
            set_flash('success', 'Status pengguna diperbarui.');
        }
    }
    header('Location: pengguna.php');
    exit;
}

$rows = $pdo->query("SELECT * FROM users ORDER BY id")->fetchAll();
render_portal_start($pdo, 'Manajemen Pengguna', 'Admin · Sistem', 'pengguna.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Tambah Pengguna</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <div class="mb-2"><label class="form-label small fw-semibold">Username *</label><input name="username" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Nama *</label><input name="nama" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Role</label><select name="role" class="form-select form-select-sm"><option value="admin">Admin</option><option value="mahasiswa">Mahasiswa</option></select></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Password *</label><input type="password" name="password" minlength="6" required class="form-control form-control-sm"></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Simpan Pengguna</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-simhs overflow-hidden">
      <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light"><tr><th>Username</th><th>Nama & Email</th><th>Role</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody>
          <?php foreach ($rows as $u): ?>
            <tr>
              <td class="font-monospace fw-bold text-navy"><?= e($u['username']) ?></td>
              <td><div class="fw-semibold"><?= e($u['nama']) ?></div><small class="text-muted"><?= e($u['email']) ?></small></td>
              <td class="text-capitalize"><?= e($u['role']) ?></td>
              <td><?= status_badge_html($u['status']) ?></td>
              <td class="text-end">
                <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>">
                  <button class="btn btn-sm btn-outline-secondary py-0 px-2" type="submit"><?= $u['status']==='Aktif'?'Nonaktifkan':'Aktifkan' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php render_portal_end(); ?>
