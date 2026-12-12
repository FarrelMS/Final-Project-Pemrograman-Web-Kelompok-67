<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

$allMhs = $pdo->query("SELECT id, nim, nama FROM mahasiswa ORDER BY nama")->fetchAll();
$id = (int)($_GET['id'] ?? ($allMhs[0]['id'] ?? 0));
$stmt = $pdo->prepare("SELECT m.*, p.nama AS nama_prodi FROM mahasiswa m JOIN program_studi p ON p.id=m.prodi_id WHERE m.id=?");
$stmt->execute([$id]);
$m = $stmt->fetch();

render_portal_start($pdo, 'Detail Mahasiswa', 'Admin · Detail Mahasiswa', 'mahasiswa_detail.php');
if (!$m) { echo '<div class="card-simhs p-4">Data mahasiswa tidak ditemukan.</div>'; render_portal_end(); exit; }
$gpa = calc_gpa($pdo, (int)$m['id']);
$ta = active_ta($pdo);
$ukt = $pdo->prepare("SELECT status FROM tagihan_ukt WHERE mahasiswa_id=? AND tahun_akademik_id=? LIMIT 1");
$ukt->execute([$m['id'], $ta['id']]);
$uktStatus = $ukt->fetchColumn() ?: 'Lunas';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <form method="GET" class="d-flex align-items-center gap-2">
    <select name="id" onchange="this.form.submit()" class="form-select form-select-sm" style="max-width:300px;">
      <?php foreach ($allMhs as $x): ?>
        <option value="<?= $x['id'] ?>" <?= (int)$x['id']===(int)$m['id']?'selected':'' ?>><?= e($x['nim'] . ' — ' . $x['nama']) ?></option>
      <?php endforeach; ?>
    </select>
  </form>
  <div class="d-flex gap-2">
    <a href="mahasiswa_form.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-amber">Edit Biodata</a>
    <a href="mahasiswa.php" class="btn btn-sm btn-outline-secondary">← Daftar Mahasiswa</a>
  </div>
</div>
<div class="card-simhs overflow-hidden">
  <div class="hero-pattern text-white p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="d-flex align-items-center gap-2"><h2 class="h4 fw-bold mb-0"><?= e($m['nama']) ?></h2><?= status_badge_html($m['status']) ?></div>
      <div class="small text-white-50 mt-1"><?= e($m['nim']) ?> · <?= e($m['nama_prodi']) ?> · Angkatan <?= e($m['angkatan']) ?></div>
    </div>
    <div class="d-flex gap-3 text-center">
      <div class="px-3 py-2 rounded-3 bg-white bg-opacity-10"><div class="h5 fw-bold text-warning mb-0"><?= e($gpa['ip']) ?></div><small class="text-white-50">IPK</small></div>
      <div class="px-3 py-2 rounded-3 bg-white bg-opacity-10"><div class="h5 fw-bold text-info mb-0"><?= $gpa['sks'] ?></div><small class="text-white-50">SKS</small></div>
      <div class="px-3 py-2 rounded-3 bg-white bg-opacity-10"><div class="small fw-bold"><?= e($uktStatus) ?></div><small class="text-white-50">UKT</small></div>
    </div>
  </div>
  <div class="p-4 row g-4 small">
    <div class="col-md-6">
      <h6 class="fw-bold text-navy border-bottom pb-2">Biodata Pribadi</h6>
      <p class="mb-1"><b>NISN:</b> <?= e($m['nisn'] ?: '-') ?></p>
      <p class="mb-1"><b>TTL:</b> <?= e($m['tempat_lahir']) ?>, <?= e($m['tanggal_lahir']) ?></p>
      <p class="mb-1"><b>Jenis Kelamin:</b> <?= e($m['jenis_kelamin']) ?></p>
      <p class="mb-1"><b>Email:</b> <?= e($m['email']) ?></p>
      <p class="mb-0"><b>No. HP:</b> <?= e($m['hp']) ?></p>
    </div>
    <div class="col-md-6">
      <h6 class="fw-bold text-navy border-bottom pb-2">Kontak Wali & Alamat</h6>
      <p class="mb-1"><b>Nama Wali:</b> <?= e($m['nama_wali']) ?></p>
      <p class="mb-1"><b>No. HP Wali:</b> <?= e($m['hp_wali']) ?></p>
      <p class="mb-0"><b>Alamat:</b> <?= e($m['alamat']) ?></p>
    </div>
  </div>
</div>
<?php render_portal_end(); ?>
