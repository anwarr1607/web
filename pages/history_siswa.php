<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('siswa');

$id = $_SESSION['user']['id'];
$data = $conn->query("SELECT * FROM transaksi WHERE id_siswa=$id ORDER BY tanggal DESC");
$bulan_colors = ['Januari'=>'green','Februari'=>'purple','Maret'=>'orange','April'=>'blue','Mei'=>'green','Juni'=>'blue','Juli'=>'orange','Agustus'=>'purple','September'=>'green','Oktober'=>'blue','November'=>'orange','Desember'=>'purple'];

$page_title = 'Riwayat Pembayaran';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>
<div class="card">
  <div class="card-header"><h2>Riwayat Pembayaran Saya</h2></div>
  <table>
    <thead><tr><th>Tanggal</th><th>Bulan</th><th>Tahun</th><th>Keterangan</th><th>Status</th><th style="text-align:right">Jumlah</th></tr></thead>
    <tbody>
      <?php while($r = $data->fetch_assoc()): ?>
      <tr>
        <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
        <td><span class="badge <?= $bulan_colors[$r['bulan']] ?? 'gray' ?>"><?= $r['bulan'] ?></span></td>
        <td><?= $r['tahun'] ?></td>
        <td><?= htmlspecialchars($r['keterangan'] ?? '-') ?></td>
        <td><span class="badge <?= $r['status']==='lunas'?'green':'orange' ?>"><?= ucfirst($r['status']) ?></span></td>
        <td class="amount" style="text-align:right"><?= rupiah($r['jumlah']) ?></td>
      </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</div>
<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
