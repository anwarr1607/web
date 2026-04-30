<?php
session_start();
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/db.php';
require_once '/Applications/XAMPP/xamppfiles/htdocs/awayyy/config/auth.php';
cek_role('admin', 'petugas');

$msg = $err = '';
$bulan_list = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_siswa   = (int)$_POST['id_siswa'];
    $bulan      = $_POST['bulan'];
    $tahun      = (int)$_POST['tahun'];
    $jumlah     = (int)$_POST['jumlah'];
    $tanggal    = $_POST['tanggal'];
    $keterangan = $_POST['keterangan'] ?? '';
    $id_petugas = $_SESSION['user']['id'];

    // Cek duplikat manual (fallback jika SP belum terinstall)
    $cek = $conn->prepare("SELECT COUNT(*) FROM transaksi WHERE id_siswa=? AND bulan=? AND tahun=?");
    $cek->bind_param("isi", $id_siswa, $bulan, $tahun);
    $cek->execute();
    $ada = $cek->get_result()->fetch_row()[0];

    if ($ada > 0) {
        $err = 'Siswa sudah membayar untuk bulan ' . $bulan . ' ' . $tahun;
    } else {
        // Coba pakai stored procedure dulu
        $use_sp = $conn->query("SELECT COUNT(*) FROM information_schema.ROUTINES WHERE ROUTINE_SCHEMA='edupay' AND ROUTINE_NAME='sp_tambah_transaksi'")->fetch_row()[0];
        if ($use_sp) {
            $stmt = $conn->prepare("CALL sp_tambah_transaksi(?,?,?,?,?,?,?,@result)");
            $stmt->bind_param("iisiiss", $id_siswa, $id_petugas, $bulan, $tahun, $jumlah, $tanggal, $keterangan);
            $stmt->execute();
            $conn->next_result();
            $result = $conn->query("SELECT @result AS r")->fetch_assoc()['r'];
            if ($result === 'OK') $msg = 'Transaksi berhasil disimpan!';
            else $err = $result;
        } else {
            $conn->begin_transaction();
            try {
                $ins = $conn->prepare("INSERT INTO transaksi(id_siswa,id_petugas,bulan,tahun,jumlah,tanggal,keterangan) VALUES(?,?,?,?,?,?,?)");
                $ins->bind_param("iisiiss", $id_siswa,$id_petugas,$bulan,$tahun,$jumlah,$tanggal,$keterangan);
                $ins->execute();
                $conn->commit();
                $msg = 'Transaksi berhasil disimpan!';
            } catch (Exception $e) {
                $conn->rollback();
                $err = 'Transaksi gagal: ' . $e->getMessage();
            }
        }
    }
}

$siswa_list = $conn->query("SELECT s.id, s.nis, s.nama, k.nama_kelas FROM siswa s JOIN kelas k ON s.id_kelas=k.id ORDER BY s.nama");
$page_title = 'Transaksi Pembayaran';
include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/header.php';
?>

<?php if ($msg): ?><div class="alert alert-success">✅ <?= $msg ?></div><?php endif; ?>
<?php if ($err): ?><div class="alert alert-danger">❌ <?= $err ?></div><?php endif; ?>

<div class="card">
  <div class="card-header"><h2>Form Pembayaran SPP</h2></div>
  <form method="POST">
    <div class="form-row">
      <div class="form-group">
        <label>Siswa</label>
        <select name="id_siswa" class="form-control" required onchange="loadTarif(this)">
          <option value="">-- Pilih Siswa --</option>
          <?php while($s = $siswa_list->fetch_assoc()): ?>
          <option value="<?= $s['id'] ?>" data-kelas="<?= $s['id'] ?>"><?= $s['nis'] ?> - <?= htmlspecialchars($s['nama']) ?> (<?= $s['nama_kelas'] ?>)</option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Tanggal Bayar</label>
        <input type="date" name="tanggal" class="form-control" value="<?= date('Y-m-d') ?>" required/>
      </div>
    </div>
    <div class="form-row-3">
      <div class="form-group">
        <label>Bulan</label>
        <select name="bulan" class="form-control" required>
          <?php foreach($bulan_list as $b): ?>
          <option value="<?= $b ?>"><?= $b ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Tahun</label>
        <input type="number" name="tahun" class="form-control" value="<?= date('Y') ?>" min="2020" max="2030" required/>
      </div>
      <div class="form-group">
        <label>Jumlah (Rp)</label>
        <input type="number" name="jumlah" id="jumlah" class="form-control" placeholder="150000" required/>
      </div>
    </div>
    <div class="form-group">
      <label>Keterangan (opsional)</label>
      <input type="text" name="keterangan" class="form-control" placeholder="Catatan tambahan..."/>
    </div>
    <button type="submit" class="btn btn-primary">💾 Simpan Transaksi</button>
  </form>
</div>

<script>
const tarif = <?php
  $t = $conn->query("SELECT id_kelas, nominal FROM tarif_spp");
  $arr = [];
  while($r=$t->fetch_assoc()) $arr[$r['id_kelas']] = $r['nominal'];
  echo json_encode($arr);
?>;
function loadTarif(sel) {
  const opt = sel.options[sel.selectedIndex];
  const kelas = opt.getAttribute('data-kelas');
  if (tarif[kelas]) document.getElementById('jumlah').value = tarif[kelas];
}
</script>

<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/footer.php'; ?>
