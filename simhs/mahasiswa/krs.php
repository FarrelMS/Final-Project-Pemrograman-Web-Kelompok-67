<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
$user = require_role('mahasiswa');
$mhsId = (int)$user['mahasiswa_id'];
$ta = active_ta($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $kelasIds = array_map('intval', $_POST['kelas_ids'] ?? []);
    $status = ($_POST['submit_mode'] ?? 'Draft') === 'Menunggu' ? 'Menunggu' : 'Draft';

    if (empty($kelasIds)) {
        set_flash('danger', 'Pilih minimal 1 kelas mata kuliah.');
    } else {
        $in = implode(',', array_fill(0, count($kelasIds), '?'));
        $st = $pdo->prepare("SELECT SUM(mk.sks) FROM kelas c JOIN mata_kuliah mk ON mk.id=c.mata_kuliah_id WHERE c.id IN ($in)");
        $st->execute($kelasIds);
        $totSks = (int)$st->fetchColumn();
        if ($totSks > 24) {
            set_flash('danger', "Total SKS ($totSks) melebihi batas maksimal 24 SKS.");
        } else {
            $pdo->beginTransaction();
            $cek = $pdo->prepare("SELECT id FROM krs WHERE mahasiswa_id=? AND tahun_akademik_id=?");
            $cek->execute([$mhsId, $ta['id']]);
            $krsId = (int)$cek->fetchColumn();
            if ($krsId) {
                $pdo->prepare("UPDATE krs SET status=? WHERE id=?")->execute([$status, $krsId]);
                $pdo->prepare("DELETE FROM krs_detail WHERE krs_id=?")->execute([$krsId]);
            } else {
                $pdo->prepare("INSERT INTO krs (mahasiswa_id,tahun_akademik_id,status) VALUES (?,?,?)")->execute([$mhsId, $ta['id'], $status]);
                $krsId = (int)$pdo->lastInsertId();
            }
            $ins = $pdo->prepare("INSERT INTO krs_detail (krs_id, kelas_id) VALUES (?,?)");
            foreach ($kelasIds as $cid) $ins->execute([$krsId, $cid]);
            if ($status === 'Menunggu') log_activity($pdo, "{$user['nama']} mengajukan KRS ($totSks SKS)", 'krs');
            $pdo->commit();
            set_flash('success', $status === 'Menunggu' ? 'KRS berhasil diajukan!' : 'Draft KRS tersimpan.');
        }
    }
    header('Location: krs.php');
    exit;
}

$krsRow = $pdo->prepare("SELECT * FROM krs WHERE mahasiswa_id=? AND tahun_akademik_id=?");
$krsRow->execute([$mhsId, $ta['id']]);
$krs = $krsRow->fetch();
$selected = [];
if ($krs) {
    $d = $pdo->prepare("SELECT kelas_id FROM krs_detail WHERE krs_id=?");
    $d->execute([$krs['id']]);
    $selected = array_map('intval', $d->fetchAll(PDO::FETCH_COLUMN));
}
$kelasList = $pdo->query("SELECT c.*, mk.kode, mk.nama AS nama_mk, mk.sks FROM kelas c JOIN mata_kuliah mk ON mk.id=c.mata_kuliah_id ORDER BY mk.kode")->fetchAll();

render_portal_start($pdo, 'Kartu Rencana Studi (KRS)', 'Mahasiswa · KRS', 'krs.php');
?>
<form method="POST">
  <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="card-simhs p-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
    <div>
      <div class="d-flex align-items-center gap-2"><span class="fw-bold text-navy">Status KRS:</span><?= status_badge_html($krs['status'] ?? 'Draft') ?></div>
      <small class="text-muted">Periode: <?= e($ta['periode_krs']) ?> · Batas 24 SKS</small>
      <?php if (!empty($krs['catatan'])): ?><div class="small text-teal mt-1">Catatan: <?= e($krs['catatan']) ?></div><?php endif; ?>
    </div>
    <div class="d-flex align-items-center gap-3 no-print">
      <div id="krsTotalSks" class="fw-bold fs-5 text-navy">0 / 24 SKS</div>
      <button type="submit" name="submit_mode" value="Draft" class="btn btn-sm btn-outline-secondary">Simpan Draft</button>
      <button type="submit" name="submit_mode" value="Menunggu" class="btn btn-sm btn-teal">Ajukan KRS</button>
      <button type="button" onclick="window.print()" class="btn btn-sm btn-navy">Cetak</button>
    </div>
  </div>
  <div class="card-simhs overflow-hidden">
    <table class="table table-hover align-middle mb-0 small">
      <thead class="table-light"><tr><th>Pilih</th><th>Mata Kuliah</th><th>Kls</th><th>SKS</th><th>Jadwal & Ruang</th><th>Kuota</th></tr></thead>
      <tbody>
        <?php foreach ($kelasList as $c):
          $chk = in_array((int)$c['id'], $selected, true);
          $full = ((int)$c['terisi'] >= (int)$c['kuota']) && !$chk;
        ?>
          <tr class="<?= $full ? 'table-light text-muted' : '' ?>">
            <td><input type="checkbox" name="kelas_ids[]" value="<?= $c['id'] ?>" data-sks="<?= $c['sks'] ?>" class="form-check-input krs-checkbox" <?= $chk?'checked':'' ?> <?= $full?'disabled':'' ?>></td>
            <td><div class="fw-semibold text-navy"><?= e($c['nama_mk']) ?></div><small class="text-muted"><?= e($c['kode'].' · '.$c['dosen']) ?></small></td>
            <td class="fw-bold"><?= e($c['nama_kelas']) ?></td>
            <td><?= $c['sks'] ?></td>
            <td><?= e($c['hari'].', '.$c['jam'].' · '.$c['ruang']) ?></td>
            <td><?= $full ? '<span class="badge badge-soft-danger">Penuh</span>' : e($c['terisi'].'/'.$c['kuota']) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</form>
<?php render_portal_end(); ?>
