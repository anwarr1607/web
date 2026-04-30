<?php
$role = $_SESSION['user']['role'];
$nama = $_SESSION['user']['nama'];
$current = basename($_SERVER['PHP_SELF']);
function nav($file, $icon, $label, $current) {
    $active = ($current === $file) ? 'active' : '';
    echo "<a href='/awayyy/pages/$file' class='nav-item $active'><span class='icon'>$icon</span> $label</a>";
}
?>
<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">🎓</div>
    <div class="brand-text">
      <h2>SMK Bakti Nusantara 666</h2>
      <span>Sistem Pembayaran</span>
    </div>
  </div>

  <div class="nav-section">Menu</div>
  <?php if ($role === 'siswa'): ?>
    <?php nav('dashboard_siswa.php','🏠','Dashboard',$current); ?>
    <?php nav('history_siswa.php','🕐','Riwayat Bayar',$current); ?>
  <?php else: ?>
    <?php nav('dashboard.php','🏠','Dashboard',$current); ?>
    <?php nav('transaksi.php','💳','Transaksi',$current); ?>
    <?php nav('history.php','🕐','Riwayat',$current); ?>
    <?php nav('laporan.php','📊','Laporan',$current); ?>
  <?php endif; ?>

  <?php if ($role === 'admin'): ?>
  <div class="nav-section">Data Master</div>
  <?php nav('siswa.php','🎒','Siswa',$current); ?>
  <?php nav('kelas.php','🏫','Kelas',$current); ?>
  <?php nav('tarif.php','🏷️','Tarif SPP',$current); ?>
  <?php nav('petugas.php','👤','Petugas',$current); ?>
  <?php endif; ?>

  <div class="sidebar-footer">
    <a href="/awayyy/logout.php" class="logout-btn">🚪 <span>Keluar</span></a>
  </div>
</aside>
