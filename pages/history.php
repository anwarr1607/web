<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin', 'petugas');

// Hapus transaksi (admin only)
if (isset($_GET['hapus']) && is_admin()) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM transaksi WHERE id=$id");
    header("Location: history.php?msg=hapus");
    exit;
}

$search = $_GET['search'] ?? '';
$filter_bulan = $_GET['bulan'] ?? '';
$where = "WHERE 1=1";
if ($search) $where .= " AND (s.nama LIKE '%$search%' OR s.nis LIKE '%$search%')";
if ($filter_bulan) $where .= " AND t.bulan='$filter_bulan'";

$data = $conn->query("
  SELECT t.id, t.tanggal, s.nama, s.nis, k.nama_kelas, t.bulan, t.tahun, t.jumlah, t.status, p.nama as petugas
  FROM transaksi t
  JOIN siswa s ON t.id_siswa=s.id
  JOIN kelas k ON s.id_kelas=k.id
  LEFT JOIN petugas p ON t.id_petugas=p.id
  $where ORDER BY t.tanggal DESC
");

$bulan_list = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$bulan_colors = ['Januari'=>'green','Februari'=>'purple','Maret'=>'orange','April'=>'blue','Mei'=>'green','Juni'=>'blue','Juli'=>'orange','Agustus'=>'purple','September'=>'green','Oktober'=>'blue','November'=>'orange','Desember'=>'purple'];

$page_title = 'Riwayat Transaksi';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<?php if (isset($_GET['msg'])): ?>
<div class="alert alert-success">✅ Data berhasil dihapus.</div>
<?php endif; ?>

<div class="card">
  <div class="card-header">
    <h2>Riwayat Transaksi</h2>
    <a href="/awayyy/pages/transaksi.php" class="btn btn-primary btn-sm">+ Tambah</a>
  </div>
  <form method="GET" style="display:flex;gap:12px;margin-bottom:20px;">
    <input type="text" name="search" class="form-control" placeholder="Cari nama / NIS..." value="<?= htmlspecialchars($search) ?>" style="max-width:250px"/>
    <select name="bulan" class="form-control" style="max-width:160px">
      <option value="">Semua Bulan</option>
      <?php foreach($bulan_list as $b): ?>
      <option value="<?= $b ?>" <?= $filter_bulan===$b?'selected':'' ?>><?= $b ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline">🔍 Filter</button>
    <a href="history.php" class="btn btn-outline">Reset</a>
  </form>
  <table>
    <thead>
      <tr><th>Tanggal</th><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Bulan</th><th>Tahun</th><th>Petugas</th><th>Status</th><th style="text-align:right">Jumlah</th><?php if(is_admin()):?><th>Aksi</th><?php endif;?></tr>
    </thead>
    <tbody>
      <?php while($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
        <td class="bold"><?= htmlspecialchars($r['nama']) ?></td>
        <td><?= $r['nis'] ?></td>
        <td><?= $r['nama_kelas'] ?></td>
        <td><span class="badge <?= $bulan_colors[$r['bulan']] ?? 'gray' ?>"><?= $r['bulan'] ?></span></td>
        <td><?= $r['tahun'] ?></td>
        <td><?= htmlspecialchars($r['petugas'] ?? '-') ?></td>
        <td><span class="badge <?= $r['status']==='lunas'?'green':'orange' ?>"><?= ucfirst($r['status']) ?></span></td>
        <td class="amount" style="text-align:right"><?= rupiah($r['jumlah']) ?></td>
        <?php if(is_admin()):?>
        <td><a href="?hapus=<?= $r['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus transaksi ini?')">🗑️</a></td>
        <?php endif;?>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
