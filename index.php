<?php
session_start();
require_once 'config/db.php';

// Auto login sebagai admin
$user = $conn->query("SELECT id, nama, username, role FROM petugas WHERE role='admin' LIMIT 1")->fetch_assoc();
$_SESSION['user'] = ['id' => $user['id'], 'nama' => $user['nama'], 'username' => $user['username'], 'role' => $user['role']];
header("Location: /awayyy/pages/dashboard.php");
exit;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Login - SMK Bakti Nusantara 666</title>
  <link rel="stylesheet" href="/awayyy/assets/css/style.css"/>
</head>
<body class="login-page">
  <div class="login-card">
    <div class="login-logo">
      <div class="icon">🎓</div>
      <h1>SMK Bakti Nusantara 666</h1>
      <p>Sistem Pembayaran SPP</p>
    </div>
    <?php if ($error): ?>
      <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" class="form-control" placeholder="Masukkan username" required autofocus/>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" class="form-control" placeholder="Masukkan password" required/>
      </div>
      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:12px;">
        🔐 Masuk
      </button>
    </form>
    <p style="text-align:center;margin-top:16px;font-size:12px;color:#94a3b8;">
      Demo: admin / password &nbsp;|&nbsp; ahmad / password
    </p>
  </div>
</body>
</html>
