<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin');

$msg = $err = '';
$edit = null;

if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    if ($id == $_SESSION['user']['id']) { $err = 'Tidak bisa menghapus akun sendiri!'; }
    else { $conn->query("DELETE FROM petugas WHERE id=$id"); header("Location: petugas.php?msg=hapus"); exit; }
}
if (isset($_GET['edit'])) {
    $edit = $conn->query("SELECT * FROM petugas WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama']);
    $username = trim($_POST['username']);
    $role = $_POST['role'];
    if ($id) {
        $stmt = $conn->prepare("UPDATE petugas SET nama=?,username=?,role=? WHERE id=?");
        $stmt->bind_param("sssi", $nama,$username,$role,$id);
    } else {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO petugas(nama,username,password,role) VALUES(?,?,?,?)");
        $stmt->bind_param("ssss", $nama,$username,$password,$role);
    }
    $stmt->execute() ? $msg = 'Petugas berhasil disimpan!' : $err = $conn->error;
    $edit = null;
}

$list = $conn->query("SELECT * FROM petugas ORDER BY role, nama");
$page_title = 'Data Petugas';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">❌ <?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success">✅ Data berhasil dihapus.</div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2><?= $edit ? 'Edit Petugas' : 'Tambah Petugas' ?></h2>
    <?php if ($edit): ?><a href="petugas.php" class="btn btn-outline btn-sm">+ Tambah Baru</a><?php endif; ?>
  </div>
  <form method="POST">
    <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>"/>
    <div class="form-row">
      <div class="form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($edit['nama'] ?? '') ?>" required/>
      </div>
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" class="form-control" value="<?= htmlspecialchars($edit['username'] ?? '') ?>" required/>
      </div>
    </div>
    <div class="form-row">
      <?php if (!$edit): ?>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" class="form-control" required/>
      </div>
      <?php endif; ?>
      <div class="form-group">
        <label>Role</label>
        <select name="role" class="form-control" required>
          <option value="petugas" <?= ($edit['role']??'')==='petugas'?'selected':'' ?>>Petugas</option>
          <option value="admin" <?= ($edit['role']??'')==='admin'?'selected':'' ?>>Admin</option>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">💾 Simpan</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>Daftar Petugas</h2></div>
  <table>
    <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Dibuat</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while($r = $list->fetch_assoc()): ?>
      <tr>
        <td class="bold"><?= htmlspecialchars($r['nama']) ?></td>
        <td><?= $r['username'] ?></td>
        <td><span class="badge <?= $r['role']==='admin'?'purple':'blue' ?>"><?= ucfirst($r['role']) ?></span></td>
        <td><?= date('d/m/Y', strtotime($r['created_at'])) ?></td>
        <td style="display:flex;gap:8px;">
          <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
          <a href="?hapus=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus petugas ini?')">🗑️</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
