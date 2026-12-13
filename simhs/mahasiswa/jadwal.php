<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];
$ta = active_ta($pdo);

$stmt = $pdo->prepare("SELECT c.*, mk.nama AS nama_mk, mk.kode FROM krs k JOIN krs_detail d ON d.krs_id=k.id JOIN kelas c ON c.id=d.kelas_id JOIN mata_kuliah mk ON mk.id=c.mata_kuliah_id WHERE k.mahasiswa_id=? AND k.tahun_akademik_id=?");
$stmt->execute([$mhsId, $ta['id']]);
$items = $stmt->fetchAll();

render_portal_start($pdo, 'Jadwal Kuliah', 'Mahasiswa · Jadwal Mingguan', 'jadwal.php');
?>
<div class="row g-3">
  <?php foreach (['Senin','Selasa','Rabu','Kamis','Jumat'] as $day):
    $dayItems = array_filter($items, fn($x) => $x['hari'] === $day);
  ?>
  <div class="col-md">
    <div class="card-simhs overflow-hidden h-100">
      <div class="bg-navy text-white text-center py-2 fw-bold small"><?= $day ?></div>
      <div class="p-3 d-flex flex-column gap-2">
        <?php if (!$dayItems): ?><small class="text-muted text-center py-4">Tidak ada jadwal</small>
        <?php else: foreach ($dayItems as $c): ?>
          <div class="p-2 rounded-3 border" style="background:#f0fdfa;">
            <div class="fw-bold text-teal" style="font-size:11px;"><?= e($c['jam']) ?></div>
            <div class="fw-bold text-navy small"><?= e($c['nama_mk']) ?></div>
            <small class="text-muted">Kls <?= e($c['nama_kelas'].' · '.$c['ruang']) ?></small>
          </div>
        <?php endforeach; endif; ?>
      </div>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php render_portal_end(); ?>
