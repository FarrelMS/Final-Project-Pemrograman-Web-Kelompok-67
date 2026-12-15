<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $act = $_POST['action'] ?? '';
    if ($act === 'save') {
        $id = (int)($_POST['id'] ?? 0);
        $kode = strtoupper(trim($_POST['kode'] ?? ''));
        $nama = trim($_POST['nama'] ?? '');
        $jenjang = $_POST['jenjang'] ?? 'S1';
        $fak = trim($_POST['fakultas'] ?? 'FTEIC');
        $kap = trim($_POST['kaprodi'] ?? '-');
        if ($id > 0) {
            $pdo->prepare("UPDATE program_studi SET kode=?,nama=?,jenjang=?,fakultas=?,kaprodi=? WHERE id=?")->execute([$kode,$nama,$jenjang,$fak,$kap,$id]);
        } else {
            $pdo->prepare("INSERT INTO program_studi (kode,nama,jenjang,fakultas,kaprodi) VALUES (?,?,?,?,?)")->execute([$kode,$nama,$jenjang,$fak,$kap]);
        }
        set_flash('success', 'Data Program Studi berhasil disimpan.');
    } elseif ($act === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $cnt = (int)$pdo->query("SELECT COUNT(*) FROM mahasiswa WHERE prodi_id=$id")->fetchColumn();
        if ($cnt > 0) set_flash('danger', 'Tidak dapat menghapus Prodi yang masih memiliki mahasiswa.');
        else { $pdo->prepare("DELETE FROM program_studi WHERE id=?")->execute([$id]); set_flash('success', 'Program Studi dihapus.'); }
    }
    header('Location: prodi.php');
    exit;
}

$rows = $pdo->query("SELECT p.*, (SELECT COUNT(*) FROM mahasiswa m WHERE m.prodi_id=p.id) AS jml_mhs FROM program_studi p ORDER BY p.id")->fetchAll();
render_portal_start($pdo, 'Program Studi', 'Admin · Master Akademik', 'prodi.php');
?>
<div class="row g-4">
  <div class="col-lg-4">
    <div class="card-simhs p-4">
      <h6 class="fw-bold text-navy mb-3">Tambah Program Studi</h6>
      <form method="POST" class="needs-validation" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <div class="mb-2"><label class="form-label small fw-semibold">Kode *</label><input name="kode" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Nama Prodi *</label><input name="nama" required class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Jenjang</label><select name="jenjang" class="form-select form-select-sm"><option>S1</option><option>S2</option><option>D4</option></select></div>
        <div class="mb-2"><label class="form-label small fw-semibold">Fakultas</label><input name="fakultas" value="FTEIC" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label small fw-semibold">Kaprodi</label><input name="kaprodi" class="form-control form-control-sm"></div>
        <button class="btn btn-teal btn-sm w-100" type="submit">Simpan Prodi</button>
      </form>
    </div>
  </div>
  <div class="col-lg-8">
    <div class="card-simhs overflow-hidden">
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
          <thead class="table-light"><tr><th>Kode</th><th>Program Studi</th><th>Jenjang</th><th>Mahasiswa</th><th class="text-end">Aksi</th></tr></thead>
          <tbody>
            <?php foreach ($rows as $p): ?>
              <tr>
                <td class="font-monospace fw-bold text-navy"><?= e($p['kode']) ?></td>
                <td><div class="fw-semibold"><?= e($p['nama']) ?></div><small class="text-muted"><?= e($p['kaprodi']) ?></small></td>
                <td><?= e($p['jenjang']) ?></td>
                <td><span class="badge bg-light text-navy border"><?= (int)$p['jml_mhs'] ?> mhs</span></td>
                <td class="text-end">
                  <form method="POST" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                    <button type="submit" data-confirm-delete="Hapus prodi <?= e($p['nama']) ?>?" class="btn btn-sm btn-outline-danger py-0 px-2">Hapus</button>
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
