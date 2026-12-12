<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'profile') {
        $email = trim($_POST['email']);
        $pdo->prepare("UPDATE mahasiswa SET email=?, hp=?, nama_wali=?, hp_wali=?, alamat=? WHERE id=?")
            ->execute([$email, trim($_POST['hp']), trim($_POST['nama_wali']), trim($_POST['hp_wali']), trim($_POST['alamat']), $mhsId]);
        $pdo->prepare("UPDATE users SET email=? WHERE id=?")->execute([$email, $user['id']]);
        set_flash('success', 'Profil berhasil diperbarui.');
    } elseif ($act === 'password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $conf = $_POST['confirm_password'] ?? '';
        $hash = $pdo->query("SELECT password_hash FROM users WHERE id=" . (int)$user['id'])->fetchColumn();
        if (!password_verify($old, $hash)) set_flash('danger', 'Password lama salah.');
        elseif (strlen($new) < 6 || $new !== $conf) set_flash('danger', 'Password baru tidak cocok atau kurang dari 6 karakter.');
        else {
            $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            set_flash('success', 'Password berhasil diubah.');
        }
    }
    header('Location: profil.php');
    exit;
}

$m = $pdo->query("SELECT m.*, p.nama AS prodi FROM mahasiswa m JOIN program_studi p ON p.id=m.prodi_id WHERE m.id=$mhsId")->fetch();
render_portal_start($pdo, 'Profil Mahasiswa', 'Mahasiswa · Profil', 'profil.php');
?>
<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Biodata Mahasiswa</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="profile">
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label small text-muted">NIM (Otomatis)</label><input disabled value="<?= e($m['nim']) ?>" class="form-control bg-light"></div>
          <div class="col-md-6"><label class="form-label small text-muted">Prodi (Otomatis)</label><input disabled value="<?= e($m['prodi']) ?>" class="form-control bg-light"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" required value="<?= e($m['email']) ?>" class="form-control"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">No. HP *</label><input name="hp" required value="<?= e($m['hp']) ?>" class="form-control"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">Nama Wali</label><input name="nama_wali" value="<?= e($m['nama_wali']) ?>" class="form-control"></div>
          <div class="col-md-6"><label class="form-label small fw-semibold">No. HP Wali</label><input name="hp_wali" value="<?= e($m['hp_wali']) ?>" class="form-control"></div>
          <div class="col-12"><label class="form-label small fw-semibold">Alamat</label><textarea name="alamat" rows="2" class="form-control"><?= e($m['alamat']) ?></textarea></div>
        </div>
        <button class="btn btn-teal mt-3" type="submit">Simpan Perubahan</button>
      </form>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Ubah Password</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="password">
        <div class="mb-2"><label class="form-label small fw-semibold">Password Lama *</label><input type="password" name="old_password" required class="form-control"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Password Baru *</label><input type="password" name="new_password" data-match-source minlength="6" required class="form-control"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Konfirmasi Password *</label><input type="password" name="confirm_password" data-match-target minlength="6" required class="form-control"></div>
        <button class="btn btn-navy w-100" type="submit">Perbarui Password</button>
      </form>
    </div>
  </div>
</div>
<?php render_portal_end(); ?>
