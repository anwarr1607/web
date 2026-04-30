<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('siswa');

$id = $_SESSION['user']['id'];
$siswa = $conn->query("SELECT s.*, k.nama_kelas FROM siswa s JOIN kelas k ON s.id_kelas=k.id WHERE s.id=$id")->fetch_assoc();
$total_bayar = $conn->query("SELECT total_bayar_siswa($id)")->fetch_row()[0];
$total_transaksi = $conn->query("SELECT COUNT(*) FROM transaksi WHERE id_siswa=$id")->fetch_row()[0];
$tarif = $conn->query("SELECT nominal FROM tarif_spp WHERE id_kelas={$siswa['id_kelas']}")->fetch_assoc();

$transaksi = $conn->query("SELECT * FROM transaksi WHERE id_siswa=$id ORDER BY tanggal DESC LIMIT 6");
$bulan_colors = ['Januari'=>'green','Februari'=>'purple','Maret'=>'orange','April'=>'blue','Mei'=>'green','Juni'=>'blue','Juli'=>'orange','Agustus'=>'purple','September'=>'green','Oktober'=>'blue','November'=>'orange','Desember'=>'purple'];

$page_title = 'Dashboard Siswa';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<div class="card" style="margin-bottom:24px;background:linear-gradient(135deg,#6366f1,#8b5cf6);color:#fff;border-radius:14px;padding:24px;">
  <div style="display:flex;align-items:center;gap:16px;">
    <div style="width:60px;height:60px;background:rgba(255,255,255,0.2);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:28px;">🎒</div>
    <div>
      <h2 style="color:#fff;font-size:20px;"><?= htmlspecialchars($siswa['nama']) ?></h2>
      <p style="color:rgba(255,255,255,0.8);font-size:13px;">NIS: <?= $siswa['nis'] ?> &nbsp;|&nbsp; <?= $siswa['nama_kelas'] ?></p>
    </div>
  </div>
</div>

<div class="stats" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat-card">
    <div class="stat-icon purple">💳</div>
    <div class="stat-info"><div class="value"><?= $total_transaksi ?></div><div class="label">Total Pembayaran</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">💰</div>
    <div class="stat-info"><div class="value" style="font-size:18px"><?= rupiah($total_bayar) ?></div><div class="label">Total Dibayar</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber">🏷️</div>
    <div class="stat-info"><div class="value" style="font-size:18px"><?= rupiah($tarif['nominal'] ?? 0) ?></div><div class="label">Tarif SPP/Bulan</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h2>Riwayat Pembayaran</h2>
    <a href="/awayyy/pages/history_siswa.php" class="link">Lihat semua →</a>
  </div>
  <table>
    <thead><tr><th>Tanggal</th><th>Bulan</th><th>Tahun</th><th>Status</th><th style="text-align:right">Jumlah</th></tr></thead>
    <tbody>
      <?php while($r = $transaksi->fetch_assoc()): ?>
      <tr>
        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
        <td><span class="badge <?= $bulan_colors[$r['bulan']] ?? 'gray' ?>"><?= $r['bulan'] ?></span></td>
        <td><?= $r['tahun'] ?></td>
        <td><span class="badge <?= $r['status']==='lunas'?'green':'orange' ?>"><?= ucfirst($r['status']) ?></span></td>
        <td class="amount" style="text-align:right"><?= rupiah($r['jumlah']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
