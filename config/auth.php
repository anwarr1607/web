<?php
function cek_login() {
    if (!isset($_SESSION['user'])) {
        header("Location: /awayyy/index.php");
        exit;
    }
}

function cek_role(...$roles) {
    cek_login();
    if (!in_array($_SESSION['user']['role'], $roles)) {
        header("Location: /awayyy/dashboard.php");
        exit;
    }
}

function is_admin() {
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function is_petugas() {
    return isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin','petugas']);
}
