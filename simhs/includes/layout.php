<?php
function render_head(string $title, string $base = ''): void {
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> · SIMHS Portal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="<?= e($base) ?>assets/css/style.css" rel="stylesheet">
</head>
<body>
<?php
}

function render_portal_start(PDO $pdo, string $title, string $breadcrumb, string $activeFile): void {
    $user = current_user();
    $isAdmin = ($user['role'] ?? '') === 'admin';
    $ta = active_ta($pdo);
    $base = '../';

    $adminMenu = [
        'Utama' => [
            ['dashboard.php', 'Dashboard', 'bi-speedometer2'],
            ['mahasiswa.php', 'Data Mahasiswa', 'bi-people'],
            ['mahasiswa_form.php', 'Form Mahasiswa', 'bi-person-plus'],
            ['mahasiswa_detail.php', 'Detail Mahasiswa', 'bi-person-vcard'],
        ],
        'Master Akademik' => [
            ['prodi.php', 'Program Studi', 'bi-building'],
            ['matakuliah.php', 'Mata Kuliah', 'bi-book'],
            ['tahun_akademik.php', 'Tahun Akademik', 'bi-calendar3'],
            ['kelas.php', 'Kelas & Jadwal', 'bi-clock-history'],
        ],
        'Operasional' => [
            ['krs.php', 'Persetujuan KRS', 'bi-clipboard-check'],
            ['nilai.php', 'Input Nilai', 'bi-award'],
            ['ukt.php', 'Tagihan UKT', 'bi-wallet2'],
            ['layanan.php', 'Pengajuan Layanan', 'bi-file-earmark-text'],
        ],
        'Sistem' => [
            ['pengumuman.php', 'Pengumuman', 'bi-megaphone'],
            ['pengguna.php', 'Pengguna', 'bi-shield-lock'],
        ],
    ];

    $mhsMenu = [
        'Akademik' => [
            ['dashboard.php', 'Dashboard', 'bi-speedometer2'],
            ['profil.php', 'Profil Saya', 'bi-person-circle'],
            ['krs.php', 'KRS', 'bi-clipboard-data'],
            ['jadwal.php', 'Jadwal Kuliah', 'bi-calendar-week'],
            ['khs.php', 'KHS', 'bi-file-earmark-spreadsheet'],
            ['transkrip.php', 'Transkrip Nilai', 'bi-mortarboard'],
        ],
        'Keuangan & Layanan' => [
            ['ukt.php', 'Tagihan UKT', 'bi-credit-card'],
            ['layanan.php', 'Pengajuan Layanan', 'bi-file-check'],
            ['notifikasi.php', 'Notifikasi', 'bi-bell'],
        ],
    ];

    $menu = $isAdmin ? $adminMenu : $mhsMenu;
    $flash = get_flash();
    render_head($title, $base);
?>
<div class="simhs-shell">
  <div id="sidebarBackdrop" class="sidebar-backdrop no-print"></div>

  <aside id="simhsSidebar" class="simhs-sidebar no-print">
    <div class="gold-stripe"></div>
    <div class="px-3 py-3 border-bottom border-white border-opacity-10 d-flex align-items-center justify-content-between">
      <div class="d-flex align-items-center gap-2">
        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:38px;height:38px;background:#133556;border:2px solid #D97706;">
          <i class="bi bi-mortarboard-fill text-teal fs-5"></i>
        </div>
        <div>
          <div class="fw-bold lh-1">SIMHS</div>
          <small class="text-warning-emphasis text-white-50" style="font-size:11px;"><?= $isAdmin ? 'Portal Administrator' : 'Portal Mahasiswa' ?></small>
        </div>
      </div>
      <button type="button" id="sidebarClose" class="btn btn-sm text-white d-lg-none"><i class="bi bi-x-lg"></i></button>
    </div>

    <nav class="simhs-nav">
      <?php foreach ($menu as $group => $items): ?>
        <div class="simhs-nav-group"><?= e($group) ?></div>
        <?php foreach ($items as [$file, $label, $icon]): ?>
          <a href="<?= e($file) ?>" class="simhs-nav-link <?= $activeFile === $file ? 'active' : '' ?>">
            <i class="bi <?= e($icon) ?>"></i>
            <span><?= e($label) ?></span>
          </a>
        <?php endforeach; ?>
      <?php endforeach; ?>
    </nav>

    <div class="p-3 border-top border-white border-opacity-10">
      <a href="../logout.php" class="btn btn-sm btn-outline-light w-100 d-flex align-items-center justify-content-center gap-2">
        <i class="bi bi-box-arrow-right"></i> Keluar (Logout)
      </a>
    </div>
  </aside>

  <div class="simhs-main">
    <header class="simhs-topbar d-flex align-items-center justify-content-between gap-3 no-print">
      <div class="d-flex align-items-center gap-3">
        <button type="button" id="sidebarToggle" class="btn btn-outline-secondary btn-sm d-lg-none">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div>
          <div class="text-uppercase fw-bold text-teal" style="font-size:11px;letter-spacing:.05em;"><?= e($breadcrumb) ?></div>
          <h1 class="h5 fw-bold text-navy mb-0"><?= e($title) ?></h1>
        </div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <span class="badge rounded-pill text-bg-light border px-3 py-2 d-none d-md-inline-flex align-items-center gap-1 text-navy">
          <i class="bi bi-calendar-event text-teal"></i>
          <?= e($ta['tahun']) ?> · <?= e($ta['semester']) ?>
        </span>
        <div class="d-flex align-items-center gap-2">
          <div class="rounded-circle bg-navy text-white fw-bold d-flex align-items-center justify-content-center" style="width:34px;height:34px;font-size:12px;">
            <?= e(strtoupper(substr($user['nama'], 0, 2))) ?>
          </div>
          <div class="d-none d-sm-block lh-sm">
            <div class="fw-bold small"><?= e($user['nama']) ?></div>
            <div class="text-muted text-capitalize" style="font-size:11px;"><?= e($user['role']) ?></div>
          </div>
        </div>
      </div>
    </header>

    <main class="p-3 p-md-4 flex-grow-1">
      <div class="container-fluid px-0" style="max-width:1280px;">
        <?php if ($flash): ?>
          <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible alert-autodismiss shadow-sm border-0 rounded-3" role="alert">
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>
<?php
}

function render_portal_end(string $extraScripts = ''): void {
?>
      </div>
    </main>
  </div>
</div>

<!-- Reusable Delete Confirmation Modal -->
<div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content rounded-4 border-0 shadow">
      <div class="modal-header bg-navy text-white">
        <h5 class="modal-title fs-6 fw-bold">Konfirmasi Hapus</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p id="confirmDeleteMsg" class="mb-0 text-secondary small">Yakin ingin menghapus data ini?</p>
      </div>
      <div class="modal-footer border-0">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="button" id="confirmDeleteBtn" class="btn btn-sm btn-danger fw-semibold">Ya, Hapus</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script src="../assets/js/app.js"></script>
<?= $extraScripts ?>
</body>
</html>
<?php
}
