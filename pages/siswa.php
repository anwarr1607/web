<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin');

$msg = $err = '';
$edit = null;

// DELETE
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM siswa WHERE id=$id");
    header("Location: siswa.php?msg=hapus"); exit;
}

// EDIT load
if (isset($_GET['edit'])) {
    $edit = $conn->query("SELECT * FROM siswa WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}

// SAVE
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id       = (int)($_POST['id'] ?? 0);
    $nis      = trim($_POST['nis']);
    $nama     = trim($_POST['nama']);
    $id_kelas = (int)$_POST['id_kelas'];
    $username = trim($_POST['username']);
    $alamat   = trim($_POST['alamat']);
    $no_hp    = trim($_POST['no_hp']);

    if ($id) {
        $sql = "UPDATE siswa SET nis=?,nama=?,id_kelas=?,username=?,alamat=?,no_hp=? WHERE id=?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssisssi", $nis,$nama,$id_kelas,$username,$alamat,$no_hp,$id);
    } else {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $sql = "INSERT INTO siswa(nis,nama,id_kelas,username,password,alamat,no_hp) VALUES(?,?,?,?,?,?,?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssissss", $nis,$nama,$id_kelas,$username,$password,$alamat,$no_hp);
    }
    if ($stmt->execute()) { $msg = 'Data siswa berhasil disimpan!'; $edit = null; }
    else $err = $conn->error;
}

$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY tingkat, nama_kelas");
$siswa_list = $conn->query("SELECT s.*, k.nama_kelas FROM siswa s JOIN kelas k ON s.id_kelas=k.id ORDER BY s.nama");
$page_title = 'Data Siswa';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">❌ <?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success">✅ Data berhasil dihapus.</div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2><?= $edit ? 'Edit Siswa' : 'Tambah Siswa' ?></h2>
    <?php if ($edit): ?><a href="siswa.php" class="btn btn-outline btn-sm">+ Tambah Baru</a><?php endif; ?>
  </div>
  <form method="POST">
    <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>"/>
    <div class="form-row">
      <div class="form-group">
        <label>NIS</label>
        <input type="text" name="nis" class="form-control" value="<?= htmlspecialchars($edit['nis'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" required/>
      </div>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Kelas</label>
        <select name="id_kelas" class="form-control" required>
          <option value="">-- Pilih Kelas --</option>
          <?php $kelas_list->data_seek(0); while($k=$kelas_list->fetch_assoc()): ?>
          <option value="<?= $k['id'] ?>" <?= ($edit['id_kelas']??'')==$k['id']?'selected':'' ?>><?= $k['nama_kelas'] ?></option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($edit['username'] ?? '') ?>" required/>
      </div>
    </div>
    <?php if (!$edit): ?>
    <div class="form-group">
      <label>Password</label>
      <input type="password" name="password" class="form-control" placeholder="Password login siswa" required/>
    </div>
    <?php endif; ?>
    <div class="form-row">
      <div class="form-group">
        <label>Alamat</label>
        <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($edit['alamat'] ?? '') ?>"/>
      </div>
      <div class="form-group">
        <label>No. HP</label>
        <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($edit['no_hp'] ?? '') ?>"/>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">💾 Simpan</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>Daftar Siswa</h2></div>
  <table>
    <thead><tr><th>NIS</th><th>Nama</th><th>Kelas</th><th>Username</th><th>No. HP</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while($r = $siswa_list->fetch_assoc()): ?>
      <tr>
        <td><?= $r['nis'] ?></td>
        <td class="bold"><?= htmlspecialchars($r['nama']) ?></td>
        <td><?= $r['nama_kelas'] ?></td>
        <td><?= $r['username'] ?></td>
        <td><?= $r['no_hp'] ?></td>
        <td style="display:flex;gap:8px;">
          <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
          <a href="?hapus=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus siswa ini?')">🗑️</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
