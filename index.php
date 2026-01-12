<?php
/**
 * Index.php - Landing Page
 * Auto redirect ke login atau dashboard
 */

session_start();

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {
    header("Location: dashboard.php");
    exit;
}

// Jika belum login, redirect ke login
header("Location: login.php");
exit;
?>