<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('admin');
$ta = active_ta($pdo);

$mhsAktif = (int)$pdo->query("SELECT COUNT(*) FROM mahasiswa WHERE status='Aktif'")->fetchColumn();
$mhsTotal = (int)$pdo->query("SELECT COUNT(*) FROM mahasiswa")->fetchColumn();
$kelasAktif = (int)$pdo->query("SELECT COUNT(*) FROM kelas")->fetchColumn();
$krsWait = (int)$pdo->query("SELECT COUNT(*) FROM krs WHERE status='Menunggu'")->fetchColumn();
$uktUnpaid = (int)$pdo->query("SELECT COUNT(*) FROM tagihan_ukt WHERE status='Belum Lunas'")->fetchColumn();

$prodiChart = $pdo->query("SELECT p.kode, COUNT(m.id) AS jml FROM program_studi p LEFT JOIN mahasiswa m ON m.prodi_id=p.id GROUP BY p.id ORDER BY p.id")->fetchAll();
$aktivitas = $pdo->query("SELECT * FROM aktivitas_log ORDER BY id DESC LIMIT 7")->fetchAll();
$pengumuman = $pdo->query("SELECT * FROM pengumuman ORDER BY id DESC LIMIT 3")->fetchAll();

render_portal_start($pdo, 'Dashboard Admin', 'Admin · Beranda', 'dashboard.php');
?>
<div class="hero-pattern text-white rounded-4 p-4 mb-4 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
  <div>
    <div class="text-warning fw-bold text-uppercase" style="font-size:11px;">Ringkasan Akademik</div>
    <h2 class="h4 fw-bold mb-1">Selamat Datang, <?= e($user['nama']) ?></h2>
    <p class="mb-0 small text-white-50">Periode Aktif: <?= e($ta['tahun']) ?> <?= e($ta['semester']) ?> (<?= e($ta['periode_krs']) ?>)</p>
  </div>
  <div class="d-flex gap-2">
    <a href="mahasiswa_form.php" class="btn btn-teal btn-sm">+ Tambah Mahasiswa</a>
    <a href="krs.php" class="btn btn-outline-light btn-sm">Cek KRS (<?= $krsWait ?>)</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">MAHASISWA AKTIF</small><div class="h2 fw-bold text-navy mb-0 mt-1"><?= $mhsAktif ?></div><small class="text-muted">Total: <?= $mhsTotal ?></small></div></div>
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">KELAS DIBUKA</small><div class="h2 fw-bold text-teal mb-0 mt-1"><?= $kelasAktif ?></div><small class="text-muted">Semester aktif</small></div></div>
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">KRS MENUNGGU</small><div class="h2 fw-bold text-amber mb-0 mt-1"><?= $krsWait ?></div><small class="text-muted">Perlu persetujuan</small></div></div>
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">UKT BELUM LUNAS</small><div class="h2 fw-bold text-danger mb-0 mt-1"><?= $uktUnpaid ?></div><small class="text-muted">Tagihan aktif</small></div></div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-7">
    <div class="card-simhs p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="h6 fw-bold text-navy mb-0">Distribusi Mahasiswa per Program Studi</h3>
        <a href="prodi.php" class="small text-teal text-decoration-none fw-semibold">Kelola Prodi →</a>
      </div>
      <div class="chart-box"><canvas id="prodiChart"></canvas></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-simhs p-4 h-100">
      <h3 class="h6 fw-bold text-navy mb-3">Aktivitas Terbaru</h3>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($aktivitas as $a): ?>
          <div class="p-2 px-3 rounded-3 bg-light border d-flex justify-content-between gap-2 small">
            <span><?= e($a['teks']) ?></span>
            <span class="text-muted font-monospace"><?= e(substr($a['created_at'], 11, 5)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<div class="card-simhs p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="h6 fw-bold text-navy mb-0">Pengumuman Terbaru</h3>
    <a href="pengumuman.php" class="small text-teal text-decoration-none fw-semibold">Kelola Pengumuman →</a>
  </div>
  <div class="row g-3">
    <?php foreach ($pengumuman as $p): ?>
      <div class="col-md-4">
        <div class="p-3 rounded-3 bg-light border h-100">
          <div class="d-flex justify-content-between small mb-1"><span class="badge bg-navy"><?= e($p['kategori']) ?></span><span class="text-muted"><?= e($p['tanggal']) ?></span></div>
          <div class="fw-bold small text-navy mb-1"><?= e($p['judul']) ?></div>
          <p class="small text-muted mb-0"><?= e($p['isi']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php
$labelsJson = json_encode(array_column($prodiChart, 'kode'));
$valuesJson = json_encode(array_map('intval', array_column($prodiChart, 'jml')));
$script = "<script>
new Chart(document.getElementById('prodiChart'), {
  type: 'bar',
  data: { labels: $labelsJson, datasets: [{ label: 'Mahasiswa', data: $valuesJson, backgroundColor: ['#0F2942','#0D9488','#D97706','#133556','#14b8a6'], borderRadius: 8, maxBarThickness: 44 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } } }
});
</script>";
render_portal_end($script);
