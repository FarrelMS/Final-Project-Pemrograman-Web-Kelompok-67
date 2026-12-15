<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];
$taList = $pdo->query("SELECT * FROM tahun_akademik ORDER BY id DESC")->fetchAll();
$taId = (int)($_GET['ta_id'] ?? ($taList[0]['id'] ?? 1));

$stmt = $pdo->prepare("SELECT n.*, mk.kode, mk.nama, mk.sks FROM nilai n JOIN mata_kuliah mk ON mk.id=n.mata_kuliah_id WHERE n.mahasiswa_id=? AND n.tahun_akademik_id=?");
$stmt->execute([$mhsId, $taId]);
$rows = $stmt->fetchAll();
$gpa = calc_gpa($pdo, $mhsId, $taId);

render_portal_start($pdo, 'Kartu Hasil Studi (KHS)', 'Mahasiswa · KHS', 'khs.php');
?>
<div class="card-simhs p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
  <form method="GET" class="d-flex align-items-center gap-2">
    <label class="small fw-bold text-muted mb-0">Semester:</label>
    <select name="ta_id" onchange="this.form.submit()" class="form-select form-select-sm" style="width:220px;">
      <?php foreach ($taList as $t): ?><option value="<?= $t['id'] ?>" <?= $taId===(int)$t['id']?'selected':'' ?>><?= e($t['tahun'].' · '.$t['semester']) ?></option><?php endforeach; ?>
    </select>
  </form>
  <div class="d-flex align-items-center gap-3">
    <div class="text-end"><small class="text-muted d-block">IPS Semester</small><span class="h4 fw-bold text-teal mb-0"><?= e($gpa['ip']) ?></span></div>
    <button onclick="window.print()" class="btn btn-sm btn-navy no-print">Cetak KHS</button>
  </div>
</div>
<div class="card-simhs overflow-hidden">
  <table class="table align-middle mb-0 small">
    <thead class="table-light"><tr><th>Kode</th><th>Mata Kuliah</th><th>SKS</th><th>Angka</th><th>Huruf</th><th>Bobot</th><th class="text-end">Mutu</th></tr></thead>
    <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="text-center py-4 text-muted">Belum ada nilai pada semester ini.</td></tr>
      <?php else: foreach ($rows as $r): ?>
        <tr>
          <td class="font-monospace fw-bold text-navy"><?= e($r['kode']) ?></td>
          <td><?= e($r['nama']) ?></td><td><?= $r['sks'] ?></td><td><?= $r['angka'] ?></td>
          <td class="fw-bold text-teal"><?= e($r['huruf']) ?></td><td><?= e($r['bobot']) ?></td>
          <td class="text-end fw-semibold"><?= number_format($r['sks'] * $r['bobot'], 1) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table>
</div>
<?php render_portal_end(); ?>
