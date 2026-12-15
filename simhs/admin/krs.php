<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $krsId = (int)$_POST['krs_id'];
    $status = $_POST['status'] === 'Disetujui' ? 'Disetujui' : 'Ditolak';
    $catatan = trim($_POST['catatan'] ?? ($status === 'Disetujui' ? 'KRS disetujui oleh Admin.' : 'Mohon perbaiki pilihan KRS.'));
    $pdo->prepare("UPDATE krs SET status=?, catatan=? WHERE id=?")->execute([$status, $catatan, $krsId]);
    $mhsId = (int)$pdo->query("SELECT mahasiswa_id FROM krs WHERE id=$krsId")->fetchColumn();
    if ($mhsId) {
        push_notif($pdo, $mhsId, "KRS Anda $status", $catatan);
        log_activity($pdo, "Admin mengubah status KRS #$krsId menjadi $status", 'krs');
    }
    set_flash('success', "Status KRS diperbarui menjadi $status.");
    header('Location: krs.php');
    exit;
}

$rows = $pdo->query("SELECT k.*, m.nim, m.nama, p.nama AS prodi FROM krs k JOIN mahasiswa m ON m.id=k.mahasiswa_id JOIN program_studi p ON p.id=m.prodi_id ORDER BY k.id DESC")->fetchAll();
render_portal_start($pdo, 'Persetujuan KRS', 'Admin · Operasional Akademik', 'krs.php');
?>
<div class="d-flex flex-column gap-3">
  <?php foreach ($rows as $k):
    $det = $pdo->prepare("SELECT mk.kode, mk.nama, mk.sks, c.nama_kelas FROM krs_detail d JOIN kelas c ON c.id=d.kelas_id JOIN mata_kuliah mk ON mk.id=c.mata_kuliah_id WHERE d.krs_id=?");
    $det->execute([$k['id']]);
    $items = $det->fetchAll();
    $totSks = array_sum(array_column($items, 'sks'));
  ?>
  <div class="card-simhs p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 border-bottom pb-3 mb-3">
      <div>
        <div class="d-flex align-items-center gap-2"><span class="fw-bold text-navy"><?= e($k['nama']) ?></span><?= status_badge_html($k['status']) ?></div>
        <small class="text-muted"><?= e($k['nim']) ?> · <?= e($k['prodi']) ?> · Total <b><?= $totSks ?> SKS</b></small>
      </div>
      <div class="d-flex gap-2">
        <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="krs_id" value="<?= $k['id'] ?>"><input type="hidden" name="status" value="Disetujui">
          <button class="btn btn-sm btn-teal" type="submit">Setujui KRS</button>
        </form>
        <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="krs_id" value="<?= $k['id'] ?>"><input type="hidden" name="status" value="Ditolak">
          <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
        </form>
      </div>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <?php foreach ($items as $it): ?>
        <span class="badge bg-light text-dark border fw-normal px-2 py-1"><?= e($it['kode'].' '.$it['nama'].' ('.$it['sks'].' SKS) · Kls '.$it['nama_kelas']) ?></span>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php render_portal_end(); ?>
