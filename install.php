<?php
require_once 'config/db.php';

$sqls = [
"DROP FUNCTION IF EXISTS total_bayar_siswa",
"DROP FUNCTION IF EXISTS sudah_bayar",
"DROP PROCEDURE IF EXISTS sp_tambah_transaksi",
"DROP PROCEDURE IF EXISTS sp_laporan_bulan",
"DROP TRIGGER IF EXISTS trg_after_transaksi",
"DROP TRIGGER IF EXISTS trg_before_delete_transaksi",

"CREATE FUNCTION total_bayar_siswa(p_id_siswa INT)
RETURNS INT DETERMINISTIC
BEGIN
  DECLARE total INT DEFAULT 0;
  SELECT COALESCE(SUM(jumlah),0) INTO total FROM transaksi WHERE id_siswa = p_id_siswa;
  RETURN total;
END",

"CREATE FUNCTION sudah_bayar(p_id_siswa INT, p_bulan VARCHAR(20), p_tahun INT)
RETURNS TINYINT DETERMINISTIC
BEGIN
  DECLARE ada INT DEFAULT 0;
  SELECT COUNT(*) INTO ada FROM transaksi WHERE id_siswa=p_id_siswa AND bulan=p_bulan AND tahun=p_tahun;
  RETURN IF(ada>0,1,0);
END",

"CREATE PROCEDURE sp_tambah_transaksi(
  IN p_id_siswa INT, IN p_id_petugas INT, IN p_bulan VARCHAR(20),
  IN p_tahun INT, IN p_jumlah INT, IN p_tanggal DATE, IN p_ket TEXT,
  OUT p_result VARCHAR(100)
)
BEGIN
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    SET p_result = 'ERROR: Transaksi gagal';
  END;
  START TRANSACTION;
  IF sudah_bayar(p_id_siswa, p_bulan, p_tahun) = 1 THEN
    SET p_result = 'DUPLICATE: Sudah bayar bulan ini';
    ROLLBACK;
  ELSE
    INSERT INTO transaksi(id_siswa,id_petugas,bulan,tahun,jumlah,tanggal,keterangan)
    VALUES(p_id_siswa,p_id_petugas,p_bulan,p_tahun,p_jumlah,p_tanggal,p_ket);
    COMMIT;
    SET p_result = 'OK';
  END IF;
END",

"CREATE PROCEDURE sp_laporan_bulan(IN p_bulan VARCHAR(20), IN p_tahun INT)
BEGIN
  SELECT t.tanggal, s.nis, s.nama, k.nama_kelas, t.bulan, t.tahun, t.jumlah, t.status
  FROM transaksi t
  JOIN siswa s ON t.id_siswa = s.id
  JOIN kelas k ON s.id_kelas = k.id
  WHERE t.bulan = p_bulan AND t.tahun = p_tahun
  ORDER BY t.tanggal DESC;
END",

"CREATE TRIGGER trg_after_transaksi
AFTER INSERT ON transaksi
FOR EACH ROW
BEGIN
  INSERT INTO log_transaksi(id_transaksi, aksi, keterangan)
  VALUES(NEW.id, 'INSERT', CONCAT('Transaksi baru: siswa_id=',NEW.id_siswa,' bulan=',NEW.bulan,' jumlah=',NEW.jumlah));
END",

"CREATE TRIGGER trg_before_delete_transaksi
BEFORE DELETE ON transaksi
FOR EACH ROW
BEGIN
  INSERT INTO log_transaksi(id_transaksi, aksi, keterangan)
  VALUES(OLD.id, 'DELETE', CONCAT('Hapus transaksi: siswa_id=',OLD.id_siswa,' bulan=',OLD.bulan));
END",
];

$conn->query("SET GLOBAL log_bin_trust_function_creators = 1");

$ok = 0; $fail = 0;
foreach ($sqls as $sql) {
    if ($conn->query($sql)) { $ok++; }
    else { echo "❌ Error: " . $conn->error . "<br>"; $fail++; }
}
echo "<div style='font-family:sans-serif;padding:20px'>";
echo "<h2>✅ Install Selesai</h2>";
echo "<p>Berhasil: $ok | Gagal: $fail</p>";
echo "<a href='/awayyy/index.php' style='color:#6366f1'>→ Ke Halaman Login</a>";
echo "</div>";
