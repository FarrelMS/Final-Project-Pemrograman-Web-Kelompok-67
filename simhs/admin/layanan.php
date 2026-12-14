<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)$_POST['id'];
    $status = $_POST['status'];
    $catatan = $status === 'Selesai' ? 'Dokumen telah selesai diproses.' : ($status === 'Diproses' ? 'Sedang diverifikasi akademik.' : 'Pengajuan ditolak.');
    $pdo->prepare("UPDATE pengajuan_layanan SET status=?, catatan_admin=? WHERE id=?")->execute([$status, $catatan, $id]);
    $row = $pdo->query("SELECT mahasiswa_id, jenis FROM pengajuan_layanan WHERE id=$id")->fetch();
    if ($row) push_notif($pdo, (int)$row['mahasiswa_id'], "Update Layanan: {$row['jenis']}", "Status kini: $status. $catatan");
    set_flash('success', "Status layanan diubah menjadi $status.");
    header('Location: layanan.php');
    exit;
}

$rows = $pdo->query("SELECT l.*, m.nim, m.nama FROM pengajuan_layanan l JOIN mahasiswa m ON m.id=l.mahasiswa_id ORDER BY l.id DESC")->fetchAll();
render_portal_start($pdo, 'Pengajuan Layanan', 'Admin · Layanan Mahasiswa', 'layanan.php');
?>
<div class="card-simhs overflow-hidden">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light"><tr><th>Mahasiswa</th><th>Jenis & Keterangan</th><th>Tanggal</th><th>Status</th><th class="text-end">Tindak Lanjut</th></tr></thead>
      <tbody>
        <?php foreach ($rows as $l): ?>
          <tr>
            <td><div class="fw-semibold text-navy"><?= e($l['nama']) ?></div><small class="text-muted"><?= e($l['nim']) ?></small></td>
            <td><div class="fw-semibold"><?= e($l['jenis']) ?></div><small class="text-muted"><?= e($l['keterangan']) ?></small></td>
            <td><?= e($l['tanggal']) ?></td>
            <td><?= status_badge_html($l['status']) ?></td>
            <td class="text-end text-nowrap">
              <?php foreach (['Diproses'=>'outline-primary','Selesai'=>'teal','Ditolak'=>'outline-danger'] as $st => $cls): ?>
                <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $l['id'] ?>"><input type="hidden" name="status" value="<?= $st ?>">
                  <button class="btn btn-sm btn-<?= $cls ?> py-0 px-2" type="submit"><?= $st ?></button>
                </form>
              <?php endforeach; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php render_portal_end(); ?>
