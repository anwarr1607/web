<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin', 'petugas');

$total_siswa = $conn->query("SELECT COUNT(*) FROM siswa")->fetch_row()[0];
$total_transaksi = $conn->query("SELECT COUNT(*) FROM transaksi")->fetch_row()[0];
$bulan_ini = $conn->query("SELECT COUNT(*) FROM transaksi WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())")->fetch_row()[0];
$total_pemasukan = $conn->query("SELECT COALESCE(SUM(jumlah),0) FROM transaksi")->fetch_row()[0];

$transaksi = $conn->query("
  SELECT t.tanggal, s.nama, s.nis, k.nama_kelas, t.bulan, t.jumlah, t.status
  FROM transaksi t
  JOIN siswa s ON t.id_siswa=s.id
  JOIN kelas k ON s.id_kelas=k.id
  ORDER BY t.tanggal DESC LIMIT 10
");

$bulan_colors = ['Januari'=>'green','Februari'=>'purple','Maret'=>'orange','April'=>'blue','Mei'=>'green','Juni'=>'blue','Juli'=>'orange','Agustus'=>'purple','September'=>'green','Oktober'=>'blue','November'=>'orange','Desember'=>'purple'];

$page_title = 'Dashboard';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<div class="stats">
  <div class="stat-card">
    <div class="stat-icon blue">👨‍🎓</div>
    <div class="stat-info"><div class="value"><?= $total_siswa ?></div><div class="label">Total Siswa</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon purple">🔄</div>
    <div class="stat-info"><div class="value"><?= $total_transaksi ?></div><div class="label">Total Transaksi</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber">📅</div>
    <div class="stat-info"><div class="value"><?= $bulan_ini ?></div><div class="label">Transaksi Bulan Ini</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon rose">💰</div>
    <div class="stat-info"><div class="value" style="font-size:18px"><?= rupiah($total_pemasukan) ?></div><div class="label">Total Pemasukan</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Transaksi Terbaru</h2>
    <a href="/awayyy/pages/history.php" class="btn btn-outline btn-sm">Lihat semua →</a>
  </div>
  <table>
    <thead>
      <tr>
        <th>Tanggal</th><th>Nama Siswa</th><th>NIS</th><th>Kelas</th><th>Bulan</th><th>Status</th><th style="text-align:right">Jumlah</th>
      </tr>
    </thead>
    <tbody>
      <?php while($r = $transaksi->fetch_assoc()): ?>
      <tr>
        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
        <td class="bold"><?= htmlspecialchars($r['nama']) ?></td>
        <td><?= $r['nis'] ?></td>
        <td><?= $r['nama_kelas'] ?></td>
        <td><span class="badge <?= $bulan_colors[$r['bulan']] ?? 'gray' ?>"><?= $r['bulan'] ?></span></td>
        <td><span class="badge <?= $r['status']==='lunas'?'green':'orange' ?>"><?= ucfirst($r['status']) ?></span></td>
        <td class="amount" style="text-align:right"><?= rupiah($r['jumlah']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
