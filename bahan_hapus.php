<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data bahan untuk log
$query = mysqli_query($conn, "SELECT nama_bahan FROM bahan WHERE id = $id");
if (mysqli_num_rows($query) > 0) {
    $bahan = mysqli_fetch_assoc($query);
    $nama_bahan = $bahan['nama_bahan'];
    
    // Hapus bahan
    $delete = mysqli_query($conn, "DELETE FROM bahan WHERE id = $id");
    
    if ($delete) {
        // Log aktivitas
        $user_id = $_SESSION['user_id'];
        $log = "INSERT INTO log_aktivitas (user_id, aktivitas, keterangan, tanggal) 
               VALUES ('$user_id', 'Hapus Bahan', 'Menghapus bahan: $nama_bahan', NOW())";
        mysqli_query($conn, $log);
        
        $_SESSION['success'] = "Bahan berhasil dihapus!";
    } else {
        $_SESSION['error'] = "Gagal menghapus bahan!";
    }
} else {
    $_SESSION['error'] = "Data bahan tidak ditemukan!";
}

header("Location: bahan.php");
exit;
?>