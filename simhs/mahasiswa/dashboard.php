<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];
$ta = active_ta($pdo);

$mStmt = $pdo->prepare("SELECT m.*, p.nama AS prodi FROM mahasiswa m JOIN program_studi p ON p.id=m.prodi_id WHERE m.id=?");
$mStmt->execute([$mhsId]);
$m = $mStmt->fetch();
$gpa = calc_gpa($pdo, $mhsId);

$krs = $pdo->prepare("SELECT * FROM krs WHERE mahasiswa_id=? AND tahun_akademik_id=? LIMIT 1");
$krs->execute([$mhsId, $ta['id']]);
$krsRow = $krs->fetch();

$ukt = $pdo->prepare("SELECT * FROM tagihan_ukt WHERE mahasiswa_id=? AND tahun_akademik_id=? LIMIT 1");
$ukt->execute([$mhsId, $ta['id']]);
$uktRow = $ukt->fetch();

$allTa = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id")->fetchAll();
$ipsLabels = []; $ipsVals = [];
foreach ($allTa as $t) {
    $ipsLabels[] = $t['tahun'] . ' ' . $t['semester'];
    $ipsVals[] = (float)calc_gpa($pdo, $mhsId, (int)$t['id'])['ip'];
}
$pengumuman = $pdo->query("SELECT * FROM pengumuman WHERE target != 'Admin' ORDER BY id DESC LIMIT 3")->fetchAll();

render_portal_start($pdo, 'Dashboard Mahasiswa', 'Mahasiswa · Beranda', 'dashboard.php');
?>
<div class="hero-pattern text-white rounded-4 p-4 mb-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <div>
    <div class="text-warning fw-bold text-uppercase" style="font-size:11px;"><?= e($m['prodi'] ?? '') ?> · Angkatan <?= e($m['angkatan'] ?? '') ?></div>
    <h2 class="h4 fw-bold mb-1">Halo, <?= e($m['nama'] ?? $user['nama']) ?></h2>
    <p class="mb-0 small text-white-50">NIM <?= e($m['nim'] ?? $user['username']) ?> · Status: <?= e($m['status'] ?? 'Aktif') ?></p>
  </div>
  <div class="d-flex gap-2">
    <a href="krs.php" class="btn btn-teal btn-sm">Isi / Cek KRS</a>
    <a href="ukt.php" class="btn btn-outline-light btn-sm">Tagihan UKT</a>
  </div>
</div>

<div class="row g-3 mb-4">
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">IPK KUMULATIF</small><div class="h2 fw-bold text-navy mb-0 mt-1"><?= e($gpa['ip']) ?></div><small class="text-teal">Skala 4.00</small></div></div>
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">SKS LULUS</small><div class="h2 fw-bold text-teal mb-0 mt-1"><?= $gpa['sks'] ?></div><small class="text-muted"><?= $gpa['count'] ?> MK dinilai</small></div></div>
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">STATUS KRS</small><div class="mt-2"><?= status_badge_html($krsRow['status'] ?? 'Draft') ?></div></div></div>
  <div class="col-6 col-lg-3"><div class="card-simhs p-3"><small class="text-muted fw-semibold">STATUS UKT</small><div class="mt-2"><?= status_badge_html($uktRow['status'] ?? 'Lunas') ?></div></div></div>
</div>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Tren IPS per Semester</h6>
      <div class="chart-box"><canvas id="ipsChart"></canvas></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card-simhs p-4 h-100">
      <h6 class="fw-bold text-navy mb-3">Pengumuman Terbaru</h6>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($pengumuman as $p): ?>
          <div class="p-3 rounded-3 bg-light border">
            <div class="small text-amber fw-semibold"><?= e($p['kategori'].' · '.$p['tanggal']) ?></div>
            <div class="fw-bold small text-navy"><?= e($p['judul']) ?></div>
            <small class="text-muted"><?= e($p['isi']) ?></small>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php
$script = "<script>
new Chart(document.getElementById('ipsChart'), {
  type: 'line',
  data: { labels: " . json_encode($ipsLabels) . ", datasets: [{ label: 'IPS', data: " . json_encode($ipsVals) . ", borderColor: '#0D9488', backgroundColor: 'rgba(13,148,136,0.14)', fill: true, tension: 0.35 }] },
  options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { min: 0, max: 4 } } }
});
</script>";
render_portal_end($script);
