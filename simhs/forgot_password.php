<?php
require_once 'includes/auth.php';
require_once 'includes/layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = trim($_POST['email'] ?? '');
    $stmt = $pdo->prepare("SELECT id, email FROM users WHERE email = ? LIMIT 1");
    $stmt->execute([$email]);
    $u = $stmt->fetch();
    if (!$u) {
        set_flash('danger', 'Email tidak ditemukan di sistem.');
        header('Location: forgot_password.php');
        exit;
    }
    $otp = (string)random_int(100000, 999999);
    $exp = date('Y-m-d H:i:s', time() + 600);
    $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires_at = ? WHERE id = ?")->execute([$otp, $exp, $u['id']]);
    $_SESSION['reset_email'] = $u['email'];
    $_SESSION['demo_otp'] = $otp;
    set_flash('info', 'Kode OTP 6 digit telah dibuat (Simulasi OTP: ' . $otp . ').');
    header('Location: reset_password.php');
    exit;
}

$pageTitle = 'Lupa Password';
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

        <span class="badge bg-warning-subtle text-warning-emphasis border mb-2">Halaman 3/4 · Pemulihan Akun</span>
        <h2 class="h4 fw-bold text-navy mb-1">Lupa Password</h2>
        <p class="text-muted small mb-4">Masukkan email akun terdaftar untuk membuat kode OTP 6 digit.</p>
        <form method="POST" class="needs-validation" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="mb-3">
            <label class="form-label small fw-semibold">Email Akun *</label>
            <input type="email" name="email" required class="form-control" placeholder="bayu.nugroho@student.its.ac.id">
          </div>
          <button type="submit" class="btn btn-amber w-100 py-2">Kirim Kode OTP</button>
        </form>
        <hr class="my-4">
        <div class="d-flex justify-content-between small">
          <a href="login.php" class="text-muted text-decoration-none">← Kembali ke Login</a>
          <a href="reset_password.php" class="text-teal fw-semibold text-decoration-none">Sudah punya OTP?</a>
        </div>

      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
