<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int)$_POST['id'];
    $pdo->prepare("UPDATE tagihan_ukt SET status='Lunas', tanggal_bayar=CURDATE() WHERE id=? AND mahasiswa_id=?")->execute([$id, $mhsId]);
    log_activity($pdo, "{$user['nama']} melunasi Tagihan UKT #$id", 'ukt');
    push_notif($pdo, $mhsId, 'Pembayaran UKT Berhasil', 'Tagihan UKT Anda telah diverifikasi Lunas.');
    set_flash('success', 'Simulasi pembayaran UKT berhasil! Status kini Lunas.');
    header('Location: ukt.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM tagihan_ukt WHERE mahasiswa_id=? ORDER BY id DESC");
$stmt->execute([$mhsId]);
$rows = $stmt->fetchAll();
render_portal_start($pdo, 'Tagihan UKT', 'Mahasiswa · Keuangan', 'ukt.php');
?>
<div class="d-flex flex-column gap-3">
  <?php foreach ($rows as $t): ?>
    <div class="card-simhs p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
      <div>
        <div class="d-flex align-items-center gap-2 mb-1"><span class="fw-bold text-navy"><?= e($t['deskripsi']) ?></span><?= status_badge_html($t['status']) ?></div>
        <div class="small text-muted">Virtual Account: <b class="font-monospace"><?= e($t['virtual_account']) ?></b> · Jatuh Tempo: <?= e($t['jatuh_tempo']) ?></div>
      </div>
      <div class="d-flex align-items-center gap-3">
        <div class="h5 fw-bold text-navy mb-0"><?= rupiah($t['nominal']) ?></div>
        <?php if ($t['status'] !== 'Lunas'): ?>
          <form method="POST"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="id" value="<?= $t['id'] ?>">
            <button class="btn btn-sm btn-teal" type="submit">Bayar Sekarang (Simulasi)</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php render_portal_end(); ?>
