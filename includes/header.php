<?php
$nama = $_SESSION['user']['nama'];
$initial = strtoupper(substr($nama, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= $page_title ?? 'SMK Bakti Nusantara 666' ?> - SMK Bakti Nusantara 666</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="/awayyy/assets/css/style.css"/>
</head>
<body>
<?php include '/Applications/XAMPP/xamppfiles/htdocs/awayyy/includes/sidebar.php'; ?>
<div class="main">
  <div class="topbar">
    <h1><?= $page_title ?? 'Dashboard' ?></h1>
    <div class="user-badge">
      <div class="avatar"><?= $initial ?></div>
      <span><?= htmlspecialchars($nama) ?></span>
    </div>
  </div>
  <div class="content">
