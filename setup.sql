CREATE DATABASE IF NOT EXISTS edupay;
USE edupay;

-- TABLES
CREATE TABLE kelas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama_kelas VARCHAR(50) NOT NULL,
  tingkat ENUM('X','XI','XII') NOT NULL
);

CREATE TABLE petugas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','petugas') DEFAULT 'petugas',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE siswa (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nis VARCHAR(20) UNIQUE NOT NULL,
  nama VARCHAR(100) NOT NULL,
  id_kelas INT,
  username VARCHAR(50) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  alamat TEXT,
  no_hp VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id)
);

CREATE TABLE tarif_spp (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_kelas INT UNIQUE,
  nominal INT NOT NULL,
  tahun_ajaran VARCHAR(10) NOT NULL,
  FOREIGN KEY (id_kelas) REFERENCES kelas(id)
);

CREATE TABLE transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_siswa INT NOT NULL,
  id_petugas INT,
  bulan VARCHAR(20) NOT NULL,
  tahun INT NOT NULL,
  jumlah INT NOT NULL,
  tanggal DATE NOT NULL,
  keterangan TEXT,
  status ENUM('lunas','cicilan') DEFAULT 'lunas',
  FOREIGN KEY (id_siswa) REFERENCES siswa(id),
  FOREIGN KEY (id_petugas) REFERENCES petugas(id)
);

CREATE TABLE log_transaksi (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_transaksi INT,
  aksi VARCHAR(50),
  waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  keterangan TEXT
);

-- FUNCTION: hitung total pembayaran siswa
DELIMITER $$
CREATE FUNCTION total_bayar_siswa(p_id_siswa INT)
RETURNS INT DETERMINISTIC
BEGIN
  DECLARE total INT DEFAULT 0;
  SELECT COALESCE(SUM(jumlah),0) INTO total FROM transaksi WHERE id_siswa = p_id_siswa;
  RETURN total;
END$$

-- FUNCTION: cek bulan sudah bayar
CREATE FUNCTION sudah_bayar(p_id_siswa INT, p_bulan VARCHAR(20), p_tahun INT)
RETURNS TINYINT DETERMINISTIC
BEGIN
  DECLARE ada INT DEFAULT 0;
  SELECT COUNT(*) INTO ada FROM transaksi WHERE id_siswa=p_id_siswa AND bulan=p_bulan AND tahun=p_tahun;
  RETURN IF(ada>0,1,0);
END$$

-- STORED PROCEDURE: tambah transaksi dengan validasi
CREATE PROCEDURE sp_tambah_transaksi(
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
END$$

-- STORED PROCEDURE: laporan per bulan
CREATE PROCEDURE sp_laporan_bulan(IN p_bulan VARCHAR(20), IN p_tahun INT)
BEGIN
  SELECT t.tanggal, s.nis, s.nama, k.nama_kelas, t.bulan, t.tahun, t.jumlah, t.status
  FROM transaksi t
  JOIN siswa s ON t.id_siswa = s.id
  JOIN kelas k ON s.id_kelas = k.id
  WHERE t.bulan = p_bulan AND t.tahun = p_tahun
  ORDER BY t.tanggal DESC;
END$$

-- TRIGGER: log setiap insert transaksi
CREATE TRIGGER trg_after_transaksi
AFTER INSERT ON transaksi
FOR EACH ROW
BEGIN
  INSERT INTO log_transaksi(id_transaksi, aksi, keterangan)
  VALUES(NEW.id, 'INSERT', CONCAT('Transaksi baru: siswa_id=',NEW.id_siswa,' bulan=',NEW.bulan,' jumlah=',NEW.jumlah));
END$$

-- TRIGGER: log delete transaksi
CREATE TRIGGER trg_before_delete_transaksi
BEFORE DELETE ON transaksi
FOR EACH ROW
BEGIN
  INSERT INTO log_transaksi(id_transaksi, aksi, keterangan)
  VALUES(OLD.id, 'DELETE', CONCAT('Hapus transaksi: siswa_id=',OLD.id_siswa,' bulan=',OLD.bulan));
END$$
DELIMITER ;

-- SEED DATA
INSERT INTO kelas(nama_kelas,tingkat) VALUES
('X RPL 1','X'),('X RPL 2','X'),('XI RPL 1','XI'),('XI RPL 2','XI'),('XII RPL 1','XII'),('XII RPL 2','XII');

INSERT INTO petugas(nama,username,password,role) VALUES
('Administrator','admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Budi Santoso','petugas1','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','petugas');
-- password semua: password

INSERT INTO siswa(nis,nama,id_kelas,username,password,alamat,no_hp) VALUES
('2024001','Ahmad Fauzi',2,'ahmad','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jl. Merdeka No.1','081234567890'),
('2024002','Siti Rahayu',2,'siti','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jl. Sudirman No.2','081234567891'),
('2024003','Budi Prasetyo',1,'budi','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jl. Gatot Subroto No.3','081234567892'),
('2024004','Dewi Lestari',3,'dewi','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jl. Ahmad Yani No.4','081234567893'),
('2026001','Rina Wati',5,'rina','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jl. Diponegoro No.5','081234567894'),
('2026002','BSK Haris',5,'haris','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jl. Pahlawan No.6','081234567895');

INSERT INTO tarif_spp(id_kelas,nominal,tahun_ajaran) VALUES
(1,150000,'2024/2025'),(2,150000,'2024/2025'),(3,160000,'2024/2025'),
(4,160000,'2024/2025'),(5,175000,'2024/2025'),(6,175000,'2024/2025');

INSERT INTO transaksi(id_siswa,id_petugas,bulan,tahun,jumlah,tanggal,status) VALUES
(6,1,'Januari',2026,700000,'2026-04-02','lunas'),
(3,1,'Juli',2026,175000,'2026-04-01','lunas'),
(4,1,'Maret',2024,150000,'2024-03-05','lunas'),
(3,1,'Januari',2024,150000,'2024-01-15','lunas'),
(2,1,'Januari',2024,150000,'2024-01-12','lunas'),
(1,1,'Februari',2024,150000,'2024-02-08','lunas');
