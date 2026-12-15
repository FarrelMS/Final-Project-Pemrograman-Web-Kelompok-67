<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $jenis = $_POST['jenis'];
    $ket = trim($_POST['keterangan']);
    $pdo->prepare("INSERT INTO pengajuan_layanan (mahasiswa_id,jenis,keterangan,tanggal,status) VALUES (?,?,?,CURDATE(),'Menunggu')")
        ->execute([$mhsId, $jenis, $ket]);
    log_activity($pdo, "{$user['nama']} mengajukan $jenis", 'layanan');
    set_flash('success', 'Pengajuan layanan berhasil dikirim ke Admin.');
    header('Location: layanan.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM pengajuan_layanan WHERE mahasiswa_id=? ORDER BY id DESC");
$stmt->execute([$mhsId]);
$rows = $stmt->fetchAll();
render_portal_start($pdo, 'Pengajuan Layanan', 'Mahasiswa · Layanan Akademik', 'layanan.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Buat Pengajuan Baru</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="mb-2"><label class="form-label small fw-semibold">Jenis Layanan</label>
          <select name="jenis" class="form-select form-select-sm">
            <option>Surat Keterangan Aktif Kuliah</option>
            <option>Surat Pengantar Magang</option>
            <option>Pengajuan Cuti Akademik</option>
            <option>Transkrip Nilai Resmi</option>
            <option>Legalisir Dokumen</option>
          </select>
        </div>
        <div class="mb-3"><label class="form-label small fw-semibold">Keperluan *</label><textarea name="keterangan" rows="3" required class="form-control form-control-sm"></textarea></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Kirim Pengajuan</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8 d-flex flex-column gap-3">
    <?php foreach ($rows as $l): ?>
      <div class="card-simhs p-4">
        <div class="d-flex justify-content-between align-items-center mb-1"><span class="fw-bold text-navy"><?= e($l['jenis']) ?></span><?= status_badge_html($l['status']) ?></div>
        <p class="small text-secondary mb-1"><?= e($l['keterangan']) ?></p>
        <small class="text-muted">Tanggal: <?= e($l['tanggal']) ?></small>
        <?php if ($l['catatan_admin']): ?><div class="mt-2 p-2 rounded bg-light small text-navy"><b>Catatan Admin:</b> <?= e($l['catatan_admin']) ?></div><?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php render_portal_end(); ?>
