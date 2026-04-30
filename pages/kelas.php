<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin');

$msg = $err = '';
$edit = null;

if (isset($_GET['hapus'])) {
    $conn->query("DELETE FROM kelas WHERE id=".(int)$_GET['hapus']);
    header("Location: kelas.php?msg=hapus"); exit;
}
if (isset($_GET['edit'])) {
    $edit = $conn->query("SELECT * FROM kelas WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama_kelas']);
    $tingkat = $_POST['tingkat'];
    if ($id) {
        $stmt = $conn->prepare("UPDATE kelas SET nama_kelas=?,tingkat=? WHERE id=?");
        $stmt->bind_param("ssi", $nama,$tingkat,$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO kelas(nama_kelas,tingkat) VALUES(?,?)");
        $stmt->bind_param("ss", $nama,$tingkat);
    }
    $stmt->execute() ? $msg = 'Kelas berhasil disimpan!' : $err = $conn->error;
    $edit = null;
}

$list = $conn->query("SELECT k.*, COUNT(s.id) as jml_siswa FROM kelas k LEFT JOIN siswa s ON k.id=s.id_kelas GROUP BY k.id ORDER BY k.tingkat, k.nama_kelas");
$page_title = 'Data Kelas';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">❌ <?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success">✅ Data berhasil dihapus.</div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2><?= $edit ? 'Edit Kelas' : 'Tambah Kelas' ?></h2>
    <?php if ($edit): ?><a href="kelas.php" class="btn btn-outline btn-sm">+ Tambah Baru</a><?php endif; ?>
  </div>
  <form method="POST">
    <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>"/>
    <div class="form-row">
      <div class="form-group">
        <label>Nama Kelas</label>
        <input type="text" name="nama_kelas" class="form-control" value="<?= htmlspecialchars($edit['nama_kelas'] ?? '') ?>" placeholder="Contoh: X RPL 1" required/>
      </div>
      <div class="form-group">
        <label>Tingkat</label>
        <select name="tingkat" class="form-control" required>
          <?php foreach(['X','XI','XII'] as $t): ?>
          <option value="<?= $t ?>" <?= ($edit['tingkat']??'')===$t?'selected':'' ?>><?= $t ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">💾 Simpan</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>Daftar Kelas</h2></div>
  <table>
    <thead><tr><th>Nama Kelas</th><th>Tingkat</th><th>Jumlah Siswa</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while($r = $list->fetch_assoc()): ?>
      <tr>
        <td class="bold"><?= $r['nama_kelas'] ?></td>
        <td><span class="badge blue"><?= $r['tingkat'] ?></span></td>
        <td><?= $r['jml_siswa'] ?> siswa</td>
        <td style="display:flex;gap:8px;">
          <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
          <a href="?hapus=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus kelas ini?')">🗑️</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
