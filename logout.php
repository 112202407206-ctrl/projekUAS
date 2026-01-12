<?php
session_start();

// Log aktivitas logout
if (isset($_SESSION['user_id'])) {
    require_once 'config.php';
    $user_id = $_SESSION['user_id'];
    $log = "INSERT INTO log_aktivitas (user_id, aktivitas, keterangan, tanggal) 
           VALUES ('$user_id', 'Logout', 'User keluar dari sistem', NOW())";
    mysqli_query($conn, $log);
}

// Hapus semua session
session_unset();
session_destroy();

// Redirect ke login
header("Location: login.php");
exit;
?>