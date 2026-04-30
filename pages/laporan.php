<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin');

$bulan_list = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$filter_bulan = $_GET['bulan'] ?? date('n') > 0 ? $bulan_list[date('n')-1] : 'Januari';
$filter_tahun = (int)($_GET['tahun'] ?? date('Y'));

$data = $conn->query("
  SELECT t.tanggal, s.nis, s.nama, k.nama_kelas, t.bulan, t.tahun, t.jumlah, t.status
  FROM transaksi t
  JOIN siswa s ON t.id_siswa=s.id
  JOIN kelas k ON s.id_kelas=k.id
  WHERE t.bulan='$filter_bulan' AND t.tahun=$filter_tahun
  ORDER BY t.tanggal DESC
");

$total = $conn->query("SELECT COALESCE(SUM(jumlah),0) FROM transaksi WHERE bulan='$filter_bulan' AND tahun=$filter_tahun")->fetch_row()[0];
$jml = $conn->query("SELECT COUNT(*) FROM transaksi WHERE bulan='$filter_bulan' AND tahun=$filter_tahun")->fetch_row()[0];

// Rekap per kelas
$rekap = $conn->query("
  SELECT k.nama_kelas, COUNT(t.id) as jml, SUM(t.jumlah) as total
  FROM transaksi t
  JOIN siswa s ON t.id_siswa=s.id
  JOIN kelas k ON s.id_kelas=k.id
  WHERE t.bulan='$filter_bulan' AND t.tahun=$filter_tahun
  GROUP BY k.id ORDER BY k.tingkat, k.nama_kelas
");

$page_title = 'Laporan Pembayaran';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<div class="card">
  <div class="card-header"><h2>Filter Laporan</h2></div>
  <form method="GET" style="display:flex;gap:12px;align-items:flex-end;">
    <div class="form-group" style="margin:0">
      <label>Bulan</label>
      <select name="bulan" class="form-control">
        <?php foreach($bulan_list as $b): ?>
        <option value="<?= $b ?>" <?= $filter_bulan===$b?'selected':'' ?>><?= $b ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group" style="margin:0">
      <label>Tahun</label>
      <input type="number" name="tahun" class="form-control" value="<?= $filter_tahun ?>" min="2020" max="2030" style="width:100px"/>
    </div>
    <button type="submit" class="btn btn-primary">🔍 Tampilkan</button>
    <button type="button" class="btn btn-outline" onclick="window.print()">🖨️ Cetak</button>
  </form>
</div>

<div class="stats" style="grid-template-columns:repeat(3,1fr)">
  <div class="stat-card">
    <div class="stat-icon purple">📋</div>
    <div class="stat-info"><div class="value"><?= $jml ?></div><div class="label">Transaksi <?= $filter_bulan ?> <?= $filter_tahun ?></div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon blue">💰</div>
    <div class="stat-info"><div class="value" style="font-size:18px"><?= rupiah($total) ?></div><div class="label">Total Pemasukan</div></div>
  </div>
  <div class="stat-card">
    <div class="stat-icon amber">🏫</div>
    <div class="stat-info"><div class="value"><?= $rekap->num_rows ?></div><div class="label">Kelas Membayar</div></div>
  </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;">
  <div class="card">
    <div class="card-header"><h2>Detail Transaksi - <?= $filter_bulan ?> <?= $filter_tahun ?></h2></div>
    <table>
      <thead><tr><th>Tanggal</th><th>NIS</th><th>Nama</th><th>Kelas</th><th>Status</th><th style="text-align:right">Jumlah</th></tr></thead>
      <tbody>
        <?php while($r = $data->fetch_assoc()): ?>
        <tr>
          <td><?= date('d/m/Y', strtotime($r['tanggal'])) ?></td>
          <td><?= $r['nis'] ?></td>
          <td class="bold"><?= htmlspecialchars($r['nama']) ?></td>
          <td><?= $r['nama_kelas'] ?></td>
          <td><span class="badge <?= $r['status']==='lunas'?'green':'orange' ?>"><?= ucfirst($r['status']) ?></span></td>
          <td class="amount" style="text-align:right"><?= rupiah($r['jumlah']) ?></td>
        </tr>
        <?php endwhile; ?>
        <tr style="background:#f8fafc;font-weight:700;">
          <td colspan="5" style="text-align:right;padding:13px 14px;color:#1e293b;">Total</td>
          <td class="amount" style="text-align:right"><?= rupiah($total) ?></td>
        </tr>
      </tbody>
    </table>
  </div>

  <div class="card">
    <div class="card-header"><h2>Rekap per Kelas</h2></div>
    <table>
      <thead><tr><th>Kelas</th><th>Jml</th><th style="text-align:right">Total</th></tr></thead>
      <tbody>
        <?php while($r = $rekap->fetch_assoc()): ?>
        <tr>
          <td class="bold"><?= $r['nama_kelas'] ?></td>
          <td><?= $r['jml'] ?></td>
          <td class="amount" style="text-align:right"><?= rupiah($r['total']) ?></td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<style>
@media print {
  .sidebar, .topbar, form, .btn { display: none !important; }
  .main { margin-left: 0 !important; }
}
</style>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
