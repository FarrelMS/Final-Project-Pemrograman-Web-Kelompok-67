<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $pdo->prepare("UPDATE notifikasi SET dibaca=1 WHERE user_id=?")->execute([$user['id']]);
    set_flash('info', 'Semua notifikasi ditandai sudah dibaca.');
    header('Location: notifikasi.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY id DESC");
$stmt->execute([$user['id']]);
$rows = $stmt->fetchAll();
render_portal_start($pdo, 'Notifikasi', 'Mahasiswa · Pemberitahuan', 'notifikasi.php');
?>
<div class="d-flex justify-content-end mb-3">
  <form method="POST"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button class="btn btn-sm btn-outline-primary" type="submit">Tandai Semua Dibaca</button></form>
</div>
<div class="d-flex flex-column gap-2">
  <?php foreach ($rows as $n): ?>
    <div class="card-simhs p-3 <?= $n['dibaca'] ? 'opacity-75' : 'border-info' ?>">
      <div class="d-flex justify-content-between"><span class="fw-bold small text-navy"><?= e($n['judul']) ?></span><small class="text-muted font-monospace"><?= e($n['created_at']) ?></small></div>
      <div class="small text-secondary mt-1"><?= e($n['pesan']) ?></div>
    </div>
  <?php endforeach; ?>
</div>
<?php render_portal_end(); ?>
