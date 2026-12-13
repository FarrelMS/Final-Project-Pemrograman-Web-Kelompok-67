<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];
$q = trim($_GET['q'] ?? '');
$gpa = calc_gpa($pdo, $mhsId);
$predikat = (float)$gpa['ip'] >= 3.51 ? 'Cum Laude' : ((float)$gpa['ip'] >= 3.0 ? 'Sangat Memuaskan' : 'Memuaskan');

$sql = "SELECT n.*, mk.kode, mk.nama, mk.sks, t.tahun, t.semester FROM nilai n JOIN mata_kuliah mk ON mk.id=n.mata_kuliah_id JOIN tahun_akademik t ON t.id=n.tahun_akademik_id WHERE n.mahasiswa_id=?";
$params = [$mhsId];
if ($q !== '') { $sql .= " AND (mk.kode LIKE ? OR mk.nama LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
$sql .= " ORDER BY t.id, mk.kode";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

render_portal_start($pdo, 'Transkrip Nilai', 'Mahasiswa · Transkrip', 'transkrip.php');
?>
<div class="row g-3 mb-3">
  <div class="col-md-4"><div class="card-simhs p-3"><small class="text-muted fw-semibold">IPK KUMULATIF</small><div class="h2 fw-bold text-navy mb-0"><?= e($gpa['ip']) ?></div></div></div>
  <div class="col-md-4"><div class="card-simhs p-3"><small class="text-muted fw-semibold">TOTAL SKS LULUS</small><div class="h2 fw-bold text-teal mb-0"><?= $gpa['sks'] ?> SKS</div></div></div>
  <div class="col-md-4"><div class="card-simhs p-3"><small class="text-muted fw-semibold">PREDIKAT</small><div class="h4 fw-bold text-amber mb-0 mt-1"><?= e($predikat) ?></div></div></div>
</div>
<div class="card-simhs overflow-hidden">
  <div class="p-3 border-bottom d-flex justify-content-between gap-2 no-print">
    <form method="GET" class="d-flex gap-2"><input name="q" value="<?= e($q) ?>" placeholder="Cari mata kuliah..." class="form-control form-control-sm"><button class="btn btn-sm btn-teal" type="submit">Cari</button></form>
    <button onclick="window.print()" class="btn btn-sm btn-navy">Cetak Transkrip</button>
  </div>
  <table class="table align-middle mb-0 small">
    <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th>Periode</th><th>SKS</th><th>Huruf</th><th class="text-end">Bobot</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $r): ?>
        <tr>
          <td class="font-monospace fw-bold text-navy"><?= e($r['kode']) ?></td>
          <td><?= e($r['nama']) ?></td>
          <td class="text-muted"><?= e($r['tahun'].' '.$r['semester']) ?></td>
          <td><?= $r['sks'] ?></td>
          <td class="fw-bold text-teal"><?= e($r['huruf']) ?></td>
          <td class="text-end font-monospace"><?= e($r['bobot']) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_portal_end(); ?>
