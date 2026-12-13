<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');
$ta = active_ta($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $pdo->prepare("INSERT INTO kelas (mata_kuliah_id,tahun_akademik_id,nama_kelas,dosen,hari,jam,ruang,kuota,terisi) VALUES (?,?,?,?,?,?,?,?,0)")
            ->execute([(int)$_POST['mk_id'], $ta['id'], strtoupper(trim($_POST['nama_kelas'])), trim($_POST['dosen']), $_POST['hari'], trim($_POST['jam']), trim($_POST['ruang']), (int)$_POST['kuota']]);
        set_flash('success', 'Kelas & jadwal berhasil ditambahkan.');
    } elseif ($act === 'delete') {
        $pdo->prepare("DELETE FROM kelas WHERE id=?")->execute([(int)$_POST['id']]);
        set_flash('success', 'Kelas dihapus.');
    }
    header('Location: kelas.php');
    exit;
}

$mkList = $pdo->query("SELECT * FROM mata_kuliah ORDER BY kode")->fetchAll();
$rows = $pdo->query("SELECT k.*, mk.kode, mk.nama AS nama_mk, mk.sks FROM kelas k JOIN mata_kuliah mk ON mk.id=k.mata_kuliah_id ORDER BY k.id DESC")->fetchAll();
render_portal_start($pdo, 'Kelas & Jadwal', 'Admin · Master Akademik', 'kelas.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Tambah Kelas</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save">
        <div class="mb-2"><label class="form-label small fw-semibold">Mata Kuliah</label>
          <select name="mk_id" class="form-select form-select-sm"><?php foreach ($mkList as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['kode'].' - '.$m['nama']) ?></option><?php endforeach; ?></select>
        </div>
        <div class="row g-2 mb-2">
          <div class="col-6"><label class="form-label small fw-semibold">Kelas</label><input name="nama_kelas" value="A" required class="form-control form-control-sm"></div>
          <div class="col-6"><label class="form-label small fw-semibold">Kuota</label><input type="number" name="kuota" value="40" required class="form-control form-control-sm"></div>
        </div>
        <div class="mb-2"><label class="form-label small fw-semibold">Dosen *</label><input name="dosen" required class="form-control form-control-sm"></div>
        <div class="row g-2 mb-3">
          <div class="col-4"><label class="form-label small fw-semibold">Hari</label><select name="hari" class="form-select form-select-sm"><?php foreach(['Senin','Selasa','Rabu','Kamis','Jumat'] as $h): ?><option><?= $h ?></option><?php endforeach; ?></select></div>
          <div class="col-4"><label class="form-label small fw-semibold">Jam</label><input name="jam" value="07.30-10.00" required class="form-control form-control-sm"></div>
          <div class="col-4"><label class="form-label small fw-semibold">Ruang</label><input name="ruang" value="IF-101" required class="form-control form-control-sm"></div>
        </div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Simpan Kelas</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-simhs overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light"><tr><th>Mata Kuliah</th><th>Kls</th><th>Jadwal & Ruang</th><th>Kuota</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $k): ?>
              <tr>
                <td><div class="fw-semibold text-navy"><?= e($k['nama_mk']) ?></div><small class="text-muted"><?= e($k['dosen']) ?></small></td>
                <td class="fw-bold"><?= e($k['nama_kelas']) ?></td>
                <td><?= e($k['hari']) ?>, <?= e($k['jam']) ?><br><small class="text-muted"><?= e($k['ruang']) ?></small></td>
                <td><?= $k['terisi'] ?>/<?= $k['kuota'] ?></td>
                <td class="text-end">
                  <form method="POST" class="d-inline"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $k['id'] ?>">
                    <button type="submit" data-confirm-delete="Hapus kelas ini?" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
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
