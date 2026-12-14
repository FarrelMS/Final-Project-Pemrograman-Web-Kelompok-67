<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');
$ta = active_ta($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'create') {
        $mhsId = (int)$_POST['mahasiswa_id'];
        $nim = $pdo->query("SELECT nim FROM mahasiswa WHERE id=$mhsId")->fetchColumn();
        $va = '88010' . preg_replace('/\D/', '', (string)$nim);
        $pdo->prepare("INSERT INTO tagihan_ukt (mahasiswa_id,tahun_akademik_id,deskripsi,nominal,jatuh_tempo,status,virtual_account) VALUES (?,?,?,?,?,'Belum Lunas',?)")
            ->execute([$mhsId, $ta['id'], trim($_POST['deskripsi']), (int)$_POST['nominal'], $_POST['jatuh_tempo'], $va]);
        push_notif($pdo, $mhsId, 'Tagihan UKT Baru', trim($_POST['deskripsi']));
        set_flash('success', 'Tagihan UKT baru dibuat.');
    } elseif ($act === 'toggle') {
        $id = (int)$_POST['id'];
        $cur = $pdo->query("SELECT status, mahasiswa_id, deskripsi FROM tagihan_ukt WHERE id=$id")->fetch();
        if ($cur) {
            $next = $cur['status'] === 'Lunas' ? 'Belum Lunas' : 'Lunas';
            $tgl = $next === 'Lunas' ? date('Y-m-d') : null;
            $pdo->prepare("UPDATE tagihan_ukt SET status=?, tanggal_bayar=? WHERE id=?")->execute([$next, $tgl, $id]);
            if ($next === 'Lunas') push_notif($pdo, (int)$cur['mahasiswa_id'], 'UKT Terverifikasi Lunas', $cur['deskripsi']);
            set_flash('success', "Status tagihan diperbarui menjadi $next.");
        }
    }
    header('Location: ukt.php');
    exit;
}

$mhsList = $pdo->query("SELECT id, nim, nama FROM mahasiswa ORDER BY nim")->fetchAll();
$rows = $pdo->query("SELECT t.*, m.nim, m.nama FROM tagihan_ukt t JOIN mahasiswa m ON m.id=t.mahasiswa_id ORDER BY t.id DESC")->fetchAll();
render_portal_start($pdo, 'Tagihan UKT', 'Admin · Keuangan', 'ukt.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Buat Tagihan UKT</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create">
        <div class="mb-2"><label class="form-label small fw-semibold">Mahasiswa</label>
          <select name="mahasiswa_id" class="form-select form-select-sm"><?php foreach ($mhsList as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['nim'].' - '.$m['nama']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Deskripsi *</label><input name="deskripsi" value="UKT Semester <?= e($ta['semester'].' '.$ta['tahun']) ?>" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Nominal (Rp) *</label><input type="number" name="nominal" value="7500000" required class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Jatuh Tempo *</label><input type="date" name="jatuh_tempo" value="2025-08-30" required class="form-control form-control-sm"></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Buat Tagihan</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-simhs overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light"><tr><th>Mahasiswa</th><th>Tagihan</th><th>Nominal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $t): ?>
              <tr>
                <td><div class="fw-semibold text-navy"><?= e($t['nama']) ?></div><small class="text-muted font-monospace"><?= e($t['nim']) ?></small></td>
                <td><?= e($t['deskripsi']) ?><br><small class="text-muted">Tempo: <?= e($t['jatuh_tempo']) ?></small></td>
                <td class="fw-bold"><?= rupiah($t['nominal']) ?></td>
                <td><?= status_badge_html($t['status']) ?></td>
                <td class="text-end">
                  <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= $t['id'] ?>">
                    <button class="btn btn-sm <?= $t['status']==='Lunas'?'btn-outline-secondary':'btn-teal' ?> py-0 px-2" type="submit"><?= $t['status']==='Lunas'?'Batalkan':'Tandai Lunas' ?></button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php render_portal_end(); ?>
