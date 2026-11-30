<?php
/**
 * Entry Point Utama — TiramKu v3.1
 * Mengarahkan ke pages/dashboard.php jika sudah login, atau pages/login.html jika belum.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['id_user']) && !empty($_SESSION['id_tenant'])) {
    header('Location: pages/dashboard.php');
} else {
    header('Location: pages/login.html');
}
exit;
