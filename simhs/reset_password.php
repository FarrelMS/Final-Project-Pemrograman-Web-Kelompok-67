<?php
require_once 'includes/auth.php';
require_once 'includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $otp = trim($_POST['otp'] ?? '');
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (strlen($pass) < 6 || $pass !== $confirm) {
        set_flash('danger', 'Password minimal 6 karakter dan harus cocok dengan konfirmasi.');
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE otp_code = ? AND otp_expires_at >= NOW() LIMIT 1");
        $stmt->execute([$otp]);
        $u = $stmt->fetch();
        if (!$u) {
            set_flash('danger', 'Kode OTP tidak valid atau sudah kedaluwarsa.');
        } else {
            $pdo->prepare("UPDATE users SET password_hash = ?, otp_code = NULL, otp_expires_at = NULL WHERE id = ?")
                ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            unset($_SESSION['demo_otp'], $_SESSION['reset_email']);
            set_flash('success', 'Password berhasil diperbarui! Silakan login.');
            header('Location: login.php');
            exit;
        }
    }
    header('Location: reset_password.php');
    exit;
}

$pageTitle = 'Reset Password';
$activeNav = 'forgot';
?>
<?php
$ta = active_ta($pdo);
$totMhs = (int)$pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
$totPrd = (int)$pdo->query("SELECT COUNT(*) FROM program_studi")->fetchColumn();
$totKls = (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();
$flash = get_flash();
render_head($pageTitle, '');
?>
<div class="gold-stripe"></div>
<nav class="navbar navbar-expand navbar-dark bg-navy shadow-sm">
  <div class="container py-1">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="login.php">
      <span class="rounded-3 d-inline-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#133556;border:2px solid #D97706;">
        <i class="bi bi-mortarboard-fill text-teal"></i>
      </span>
      <span class="lh-sm">SIMHS PORTAL<br><small class="fw-normal text-white-50" style="font-size:11px;">Sistem Informasi Manajemen Mahasiswa</small></span>
    </a>
    <div class="d-flex gap-2">
      <a href="login.php" class="btn btn-sm <?= $activeNav==='login'?'btn-teal':'btn-outline-light' ?>">Login</a>
      <a href="register.php" class="btn btn-sm <?= $activeNav==='register'?'btn-teal':'btn-outline-light' ?>">Registrasi</a>
      <a href="forgot_password.php" class="btn btn-sm d-none d-sm-inline-block <?= $activeNav==='forgot'?'btn-amber':'btn-outline-light' ?>">Lupa Password</a>
    </div>
  </div>
</nav>
<div class="container py-4 py-lg-5">
  <div class="row g-4 align-items-center">
    <div class="col-lg-6">
      <div class="hero-pattern text-white rounded-4 p-4 p-md-5 shadow">
        <span class="badge rounded-pill bg-white bg-opacity-10 border border-white border-opacity-25 px-3 py-2 mb-3">
          <i class="bi bi-mortarboard text-warning me-1"></i> Tahun Akademik <?= e($ta['tahun']) ?> <?= e($ta['semester']) ?>
        </span>
        <h1 class="h2 fw-bold mb-3">Kelola Data Akademik Mahasiswa Lebih Cepat & Terstruktur</h1>
        <p class="text-white-50 small mb-4">Portal resmi administrasi mahasiswa, program studi, KRS, nilai KHS & transkrip, tagihan UKT, dan layanan kampus berbasis PHP Native + MySQL.</p>
        <div class="row g-2 mb-4 text-center">
          <div class="col-4"><div class="p-3 rounded-3 bg-white bg-opacity-10"><div class="h4 fw-bold text-warning mb-0"><?= $totMhs ?></div><small class="text-white-50">Mahasiswa</small></div></div>
          <div class="col-4"><div class="p-3 rounded-3 bg-white bg-opacity-10"><div class="h4 fw-bold text-info mb-0"><?= $totPrd ?></div><small class="text-white-50">Prodi</small></div></div>
          <div class="col-4"><div class="p-3 rounded-3 bg-white bg-opacity-10"><div class="h4 fw-bold text-white mb-0"><?= $totKls ?></div><small class="text-white-50">Kelas</small></div></div>
        </div>
        <div class="p-3 rounded-3 bg-black bg-opacity-25 border border-white border-opacity-10">
          <div class="text-warning fw-bold text-uppercase mb-2" style="font-size:11px;">Akses Cepat Akun Demo</div>
          <div class="row g-2">
            <div class="col-sm-6">
              <button type="button" data-demo-user="admin" data-demo-pass="admin123" class="btn btn-sm btn-outline-light w-100 text-start">
                <div class="fw-bold">Login Admin</div><small class="text-white-50">admin · admin123</small>
              </button>
            </div>
            <div class="col-sm-6">
              <button type="button" data-demo-user="5025241001" data-demo-pass="mhs123" class="btn btn-sm btn-outline-light w-100 text-start">
                <div class="fw-bold">Login Mahasiswa</div><small class="text-white-50">5025241001 · mhs123</small>
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-6">
      <div class="card-simhs p-4 p-md-5 shadow-sm mx-auto" style="max-width:500px;">
        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?> small py-2"><?= e($flash['message']) ?></div>
        <?php endif; ?>

        <span class="badge bg-warning-subtle text-warning-emphasis border mb-2">Halaman 4/4 · Reset Password</span>
        <h2 class="h4 fw-bold text-navy mb-1">Atur Ulang Password</h2>
        <p class="text-muted small mb-3">Masukkan kode OTP 6 digit dan buat password baru.</p>
        <?php if (!empty($_SESSION['demo_otp'])): ?>
          <div class="alert alert-warning small py-2">Simulasi OTP untuk <b><?= e($_SESSION['reset_email'] ?? '') ?></b>: <code class="fw-bold fs-6"><?= e($_SESSION['demo_otp']) ?></code></div>
        <?php endif; ?>
        <form method="POST" class="needs-validation" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="mb-3"><label class="form-label small fw-semibold">Kode OTP (6 digit) *</label><input name="otp" maxlength="6" required class="form-control font-monospace" value="<?= e($_SESSION['demo_otp'] ?? '') ?>"></div>
          <div class="mb-3"><label class="form-label small fw-semibold">Password Baru *</label><input type="password" name="password" data-match-source minlength="6" required class="form-control"></div>
          <div class="mb-3"><label class="form-label small fw-semibold">Konfirmasi Password Baru *</label><input type="password" name="confirm_password" data-match-target minlength="6" required class="form-control"></div>
          <button type="submit" class="btn btn-navy w-100 py-2">Simpan Password Baru</button>
        </form>
        <hr class="my-4">
        <a href="login.php" class="small text-muted text-decoration-none">← Kembali ke Login</a>

      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
