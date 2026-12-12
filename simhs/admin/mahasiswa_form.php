<?php
require_once '../includes/auth.php';
require_once '../includes/layout.php';
require_role('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$m = null;
if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM mahasiswa WHERE id=?");
    $stmt->execute([$id]);
    $m = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $nim = trim($_POST['nim'] ?? '');
    $nisn = trim($_POST['nisn'] ?? '');
    $nama = trim($_POST['nama'] ?? '');
    $prodiId = (int)($_POST['prodi_id'] ?? 1);
    $angkatan = (int)($_POST['angkatan'] ?? date('Y'));
    $status = $_POST['status'] ?? 'Aktif';
    $jk = $_POST['jenis_kelamin'] ?? 'Laki-laki';
    $tmp = trim($_POST['tempat_lahir'] ?? '-');
    $tgl = $_POST['tanggal_lahir'] ?: '2006-01-01';
    $email = trim($_POST['email'] ?? '');
    $hp = trim($_POST['hp'] ?? '-');
    $wali = trim($_POST['nama_wali'] ?? '-');
    $hpWali = trim($_POST['hp_wali'] ?? '-');
    $alamat = trim($_POST['alamat'] ?? '-');

    try {
        if ($id > 0) {
            $pdo->prepare("UPDATE mahasiswa SET nim=?,nisn=?,nama=?,prodi_id=?,angkatan=?,status=?,jenis_kelamin=?,tempat_lahir=?,tanggal_lahir=?,email=?,hp=?,nama_wali=?,hp_wali=?,alamat=? WHERE id=?")
                ->execute([$nim,$nisn,$nama,$prodiId,$angkatan,$status,$jk,$tmp,$tgl,$email,$hp,$wali,$hpWali,$alamat,$id]);
            $pdo->prepare("UPDATE users SET username=?, nama=?, email=? WHERE mahasiswa_id=?")->execute([$nim,$nama,$email,$id]);
            log_activity($pdo, "Admin memperbarui data mahasiswa $nama", 'update');
            set_flash('success', 'Data mahasiswa berhasil diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO mahasiswa (nim,nisn,nama,prodi_id,angkatan,status,jenis_kelamin,tempat_lahir,tanggal_lahir,email,hp,nama_wali,hp_wali,alamat) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)")
                ->execute([$nim,$nisn,$nama,$prodiId,$angkatan,$status,$jk,$tmp,$tgl,$email,$hp,$wali,$hpWali,$alamat]);
            $newId = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO users (username,nama,email,password_hash,role,status,mahasiswa_id) VALUES (?,?,?,?,'mahasiswa','Aktif',?)")
                ->execute([$nim,$nama,$email,password_hash('mhs123', PASSWORD_DEFAULT),$newId]);
            log_activity($pdo, "Admin menambahkan mahasiswa $nama ($nim)", 'create');
            set_flash('success', 'Mahasiswa baru berhasil ditambahkan (password default: mhs123).');
        }
        header('Location: mahasiswa.php');
        exit;
    } catch (PDOException $e) {
        set_flash('danger', 'Gagal menyimpan: NIM atau Email mungkin sudah digunakan.');
    }
}

$prodiList = $pdo->query("SELECT * FROM program_studi ORDER BY nama")->fetchAll();
render_portal_start($pdo, $m ? 'Edit Mahasiswa' : 'Form Mahasiswa', 'Admin · Form Mahasiswa', 'mahasiswa_form.php');
?>
<div class="card-simhs p-4" style="max-width:900px;">
  <form method="POST" class="needs-validation" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <div class="row g-3 mb-3">
      <div class="col-md-4"><label class="form-label small fw-semibold">NIM *</label><input name="nim" required value="<?= e($m['nim'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">NISN</label><input name="nisn" value="<?= e($m['nisn'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Angkatan *</label><input type="number" name="angkatan" required value="<?= e($m['angkatan'] ?? date('Y')) ?>" class="form-control"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Nama Lengkap *</label><input name="nama" required value="<?= e($m['nama'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Email *</label><input type="email" name="email" required value="<?= e($m['email'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Program Studi *</label>
        <select name="prodi_id" class="form-select">
          <?php foreach ($prodiList as $p): ?><option value="<?= $p['id'] ?>" <?= ($m['prodi_id'] ?? 0)==$p['id']?'selected':'' ?>><?= e($p['nama']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Status *</label>
        <select name="status" class="form-select">
          <?php foreach (['Aktif','Cuti','Lulus','Nonaktif'] as $s): ?><option value="<?= $s ?>" <?= ($m['status'] ?? 'Aktif')===$s?'selected':'' ?>><?= $s ?></option><?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="form-select">
          <option value="Laki-laki" <?= ($m['jenis_kelamin'] ?? '')==='Laki-laki'?'selected':'' ?>>Laki-laki</option>
          <option value="Perempuan" <?= ($m['jenis_kelamin'] ?? '')==='Perempuan'?'selected':'' ?>>Perempuan</option>
        </select>
      </div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Tempat Lahir</label><input name="tempat_lahir" value="<?= e($m['tempat_lahir'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">Tanggal Lahir</label><input type="date" name="tanggal_lahir" value="<?= e($m['tanggal_lahir'] ?? '2006-01-01') ?>" class="form-control"></div>
      <div class="col-md-4"><label class="form-label small fw-semibold">No. HP</label><input name="hp" value="<?= e($m['hp'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">Nama Orang Tua / Wali</label><input name="nama_wali" value="<?= e($m['nama_wali'] ?? '') ?>" class="form-control"></div>
      <div class="col-md-6"><label class="form-label small fw-semibold">No. HP Wali</label><input name="hp_wali" value="<?= e($m['hp_wali'] ?? '') ?>" class="form-control"></div>
      <div class="col-12"><label class="form-label small fw-semibold">Alamat Lengkap</label><textarea name="alamat" rows="2" class="form-control"><?= e($m['alamat'] ?? '') ?></textarea></div>
    </div>
    <div class="d-flex justify-content-end gap-2">
      <a href="mahasiswa.php" class="btn btn-outline-secondary">Batal</a>
      <button type="submit" class="btn btn-teal"><?= $m ? 'Simpan Perubahan' : 'Simpan Mahasiswa' ?></button>
    </div>
  </form>
</div>
<?php render_portal_end(); ?>
