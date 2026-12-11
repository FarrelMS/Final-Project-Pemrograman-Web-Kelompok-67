<?php
require_once 'includes/auth.php';
require_once 'includes/layout.php';

$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY nama")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nama = trim($_POST['nama'] ?? '');
    $nisn = trim($_POST['nisn'] ?? '');
    $nim = trim($_POST['nim'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $hp = trim($_POST['hp'] ?? '-');
    $prodiId = (int)($_POST['prodi_id'] ?? 1);
    $pass = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$nama || !$nim || !$email || strlen($pass) < 6) {
        set_flash('danger', 'Lengkapi seluruh data wajib (password minimal 6 karakter).');
    } elseif ($pass !== $confirm) {
        set_flash('danger', 'Konfirmasi password tidak cocok.');
    } else {
        $cek = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $cek->execute([$nim, $email]);
        if ((int)$cek->fetchColumn() > 0) {
            set_flash('danger', 'NIM atau Email sudah terdaftar.');
        } else {
            $pdo->beginTransaction();
            try {
                $insM = $pdo->prepare("INSERT INTO mahasiswa (nim, nisn, nama, prodi_id, angkatan, status, email, hp) VALUES (?,?,?,?,?,'Aktif',?,?)");
                $insM->execute([$nim, $nisn, $nama, $prodiId, (int)date('Y'), $email, $hp ?: '-']);
                $mhsId = (int)$pdo->lastInsertId();

                $insU = $pdo->prepare("INSERT INTO users (username, nama, email, password_hash, role, status, mahasiswa_id) VALUES (?,?,?,?,'mahasiswa','Aktif',?)");
                $insU->execute([$nim, $nama, $email, password_hash($pass, PASSWORD_DEFAULT), $mhsId]);

                $ta = active_ta($pdo);
                $va = '88010' . preg_replace('/\D/', '', $nim);
                $insT = $pdo->prepare("INSERT INTO tagihan_ukt (mahasiswa_id, tahun_akademik_id, deskripsi, nominal, jatuh_tempo, status, virtual_account) VALUES (?,?,?,5000000,'2025-08-20','Belum Lunas',?)");
                $insT->execute([$mhsId, $ta['id'], 'UKT Semester ' . $ta['semester'] . ' ' . $ta['tahun'], $va]);

                log_activity($pdo, "$nama ($nim) mendaftar akun mahasiswa baru", 'register');
                $pdo->commit();
                set_flash('success', 'Registrasi berhasil! Silakan login dengan NIM dan password Anda.');
                header('Location: login.php');
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                set_flash('danger', 'Gagal mendaftar: ' . $e->getMessage());
            }
        }
    }
    header('Location: register.php');
    exit;
}

$pageTitle = 'Registrasi Mahasiswa';
$activeNav = 'register';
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

        <span class="badge bg-light text-teal border mb-2">Halaman 2/4 · Registrasi</span>
        <h2 class="h4 fw-bold text-navy mb-1">Daftar Akun Mahasiswa</h2>
        <p class="text-muted small mb-3">Isi biodata berikut untuk membuat akun portal SIMHS.</p>
        <form method="POST" class="needs-validation" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <div class="mb-2"><label class="form-label small fw-semibold">Nama Lengkap *</label><input name="nama" required class="form-control form-control-sm"></div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">NISN *</label><input name="nisn" required class="form-control form-control-sm"></div>
            <div class="col-6"><label class="form-label small fw-semibold">NIM (Username) *</label><input name="nim" required class="form-control form-control-sm"></div>
          </div>
          <div class="row g-2 mb-2">
            <div class="col-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" required class="form-control form-control-sm"></div>
            <div class="col-6"><label class="form-label small fw-semibold">No. HP</label><input name="hp" class="form-control form-control-sm"></div>
          </div>
          <div class="mb-2">
            <label class="form-label small fw-semibold">Program Studi *</label>
            <select name="prodi_id" class="form-select form-select-sm" required>
              <?php foreach ($prodiList as $p): ?>
                <option value="<?= $p['id'] ?>"><?= e($p['kode'] . ' - ' . $p['nama']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="row g-2 mb-3">
            <div class="col-6"><label class="form-label small fw-semibold">Password *</label><input type="password" name="password" data-match-source minlength="6" required class="form-control form-control-sm"></div>
            <div class="col-6"><label class="form-label small fw-semibold">Konfirmasi Password *</label><input type="password" name="confirm_password" data-match-target minlength="6" required class="form-control form-control-sm"></div>
          </div>
          <button type="submit" class="btn btn-teal w-100 py-2">Daftar Akun</button>
        </form>
        <hr class="my-3">
        <p class="text-center small text-muted mb-0">Sudah punya akun? <a href="login.php" class="text-navy fw-bold text-decoration-none">← Kembali ke Login</a></p>

      </div>
    </div>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
