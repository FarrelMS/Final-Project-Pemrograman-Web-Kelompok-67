<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');
$ta = active_ta($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $mhsId = (int)$_POST['mahasiswa_id'];
    $mkId = (int)$_POST['mata_kuliah_id'];
    $angka = max(0, min(100, (float)$_POST['angka']));
    [$huruf, $bobot] = score_to_grade($angka);
    $stmt = $pdo->prepare("INSERT INTO nilai (mahasiswa_id,mata_kuliah_id,tahun_akademik_id,angka,huruf,bobot) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE angka=VALUES(angka), huruf=VALUES(huruf), bobot=VALUES(bobot)");
    $stmt->execute([$mhsId, $mkId, $ta['id'], $angka, $huruf, $bobot]);
    push_notif($pdo, $mhsId, 'Nilai Mata Kuliah Dirilis', "Nilai Anda ($huruf / $angka) telah diinput oleh Admin.");
    set_flash('success', "Nilai tersimpan: $huruf ($bobot).");
    header('Location: nilai.php?mk_id=' . $mkId);
    exit;
}

$mkList = $pdo->query("SELECT * FROM mata_kuliah ORDER BY kode")->fetchAll();
$mkId = (int)($_GET['mk_id'] ?? ($mkList[0]['id'] ?? 1));
$mhsList = $pdo->query("SELECT * FROM mahasiswa ORDER BY nim")->fetchAll();
render_portal_start($pdo, 'Input Nilai', 'Admin · Evaluasi Akademik', 'nilai.php');
?>
<div class="card-simhs p-4 mb-3">
  <form method="GET" class="d-flex align-items-center gap-3">
    <label class="small fw-bold text-muted text-uppercase mb-0">Mata Kuliah:</label>
    <select name="mk_id" onchange="this.form.submit()" class="form-select form-select-sm" style="max-width:360px;">
      <?php foreach ($mkList as $m): ?><option value="<?= $m['id'] ?>" <?= $mkId===(int)$m['id']?'selected':'' ?>><?= e($m['kode'].' - '.$m['nama']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>
<div class="card-simhs overflow-hidden">
  <table class="table table-hover align-middle mb-0 small">
    <thead class="table-light"><tr><th>NIM</th><th>Mahasiswa</th><th>Nilai Angka (0-100)</th><th>Huruf</th><th>Bobot</th><th class="text-end">Simpan</th></tr></thead>
    <tbody>
      <?php foreach ($mhsList as $m):
        $st = $pdo->prepare("SELECT angka, huruf, bobot FROM nilai WHERE mahasiswa_id=? AND mata_kuliah_id=? AND tahun_akademik_id=?");
        $st->execute([$m['id'], $mkId, $ta['id']]);
        $ex = $st->fetch();
      ?>
      <tr>
        <td class="font-monospace fw-bold text-navy"><?= e($m['nim']) ?></td>
        <td><?= e($m['nama']) ?></td>
        <td colspan="4">
          <form method="POST" class="row g-2 align-items-center">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="mahasiswa_id" value="<?= $m['id'] ?>">
            <input type="hidden" name="mata_kuliah_id" value="<?= $mkId ?>">
            <div class="col-4"><input type="number" name="angka" min="0" max="100" step="0.5" value="<?= e($ex['angka'] ?? 85) ?>" class="form-control form-control-sm"></div>
            <div class="col-3 fw-bold text-teal"><?= e($ex['huruf'] ?? '-') ?></div>
            <div class="col-2 font-monospace"><?= e($ex['bobot'] ?? '-') ?></div>
            <div class="col-3 text-end"><button class="btn btn-sm btn-teal py-0 px-3" type="submit">Simpan</button></div>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php render_portal_end(); ?>
