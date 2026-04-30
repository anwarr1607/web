<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin');

$msg = $err = '';
$edit = null;

if (isset($_GET['hapus'])) {
    $conn->query("DELETE FROM tarif_spp WHERE id=".(int)$_GET['hapus']);
    header("Location: tarif.php?msg=hapus"); exit;
}
if (isset($_GET['edit'])) {
    $edit = $conn->query("SELECT * FROM tarif_spp WHERE id=".(int)$_GET['edit'])->fetch_assoc();
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $id_kelas = (int)$_POST['id_kelas'];
    $nominal = (int)$_POST['nominal'];
    $ta = trim($_POST['tahun_ajaran']);
    if ($id) {
        $stmt = $conn->prepare("UPDATE tarif_spp SET id_kelas=?,nominal=?,tahun_ajaran=? WHERE id=?");
        $stmt->bind_param("iisi", $id_kelas,$nominal,$ta,$id);
    } else {
        $stmt = $conn->prepare("INSERT INTO tarif_spp(id_kelas,nominal,tahun_ajaran) VALUES(?,?,?)");
        $stmt->bind_param("iis", $id_kelas,$nominal,$ta);
    }
    $stmt->execute() ? $msg = 'Tarif berhasil disimpan!' : $err = $conn->error;
    $edit = null;
}

$kelas_list = $conn->query("SELECT * FROM kelas ORDER BY tingkat, nama_kelas");
$list = $conn->query("SELECT t.*, k.nama_kelas FROM tarif_spp t JOIN kelas k ON t.id_kelas=k.id ORDER BY k.tingkat, k.nama_kelas");
$page_title = 'Tarif SPP';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">❌ <?= $err ?></div><?php endif; ?>
<?php if (isset($_GET['msg'])): ?><div class="alert alert-success">✅ Data berhasil dihapus.</div><?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2><?= $edit ? 'Edit Tarif' : 'Tambah Tarif SPP' ?></h2>
    <?php if ($edit): ?><a href="tarif.php" class="btn btn-outline btn-sm">+ Tambah Baru</a><?php endif; ?>
  </div>
  <form method="POST">
    <input type="hidden" name="id" value="<?= $edit['id'] ?? '' ?>"/>
    <div class="form-row-3">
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
        <label>Nominal (Rp)</label>
        <input type="number" name="nominal" class="form-control" value="<?= $edit['nominal'] ?? '' ?>" placeholder="150000" required/>
      </div>
      <div class="form-group">
        <label>Tahun Ajaran</label>
        <input type="text" name="tahun_ajaran" class="form-control" value="<?= htmlspecialchars($edit['tahun_ajaran'] ?? '2024/2025') ?>" placeholder="2024/2025" required/>
      </div>
    </div>
    <button type="submit" class="btn btn-primary">💾 Simpan</button>
  </form>
</div>

<div class="card">
  <div class="card-header"><h2>Daftar Tarif SPP</h2></div>
  <table>
    <thead><tr><th>Kelas</th><th>Tahun Ajaran</th><th>Nominal</th><th>Aksi</th></tr></thead>
    <tbody>
      <?php while($r = $list->fetch_assoc()): ?>
      <tr>
        <td class="bold"><?= $r['nama_kelas'] ?></td>
        <td><?= $r['tahun_ajaran'] ?></td>
        <td class="amount"><?= rupiah($r['nominal']) ?></td>
        <td style="display:flex;gap:8px;">
          <a href="?edit=<?= $r['id'] ?>" class="btn btn-warning btn-sm">✏️</a>
          <a href="?hapus=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tarif ini?')">🗑️</a>
        </td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
