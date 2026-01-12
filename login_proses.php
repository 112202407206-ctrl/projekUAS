<?php
/**
 * Login Process - Sistem Manajemen Stok
 * File untuk memproses autentikasi user
 */

// Enable error reporting untuk debugging (hapus di production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Include config database
require_once 'config.php';

// Cek apakah form sudah disubmit dengan method POST
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Ambil data dari form dan bersihkan
    $username = isset($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) ? trim($_POST['password']) : '';
    
    // Validasi: Cek apakah username dan password diisi
    if (empty($username) || empty($password)) {
        $_SESSION['error'] = "Username dan password harus diisi!";
        header("Location: login.php");
        exit;
    }
    
    // Escape string untuk mencegah SQL injection
    $username = mysqli_real_escape_string($conn, $username);
    
    // Query untuk mencari user berdasarkan username
    $query = "SELECT * FROM users WHERE username = '$username' LIMIT 1";
    $result = mysqli_query($conn, $query);
    
    // Cek apakah query berhasil dijalankan
    if (!$result) {
        $_SESSION['error'] = "Terjadi kesalahan sistem. Silakan coba lagi.";
        header("Location: login.php");
        exit;
    }
    
    // Cek apakah user ditemukan di database
    if (mysqli_num_rows($result) === 1) {
        // Ambil data user
        $user = mysqli_fetch_assoc($result);
        
        // Variable untuk cek kecocokan password
        $password_cocok = false;
        
        // Cek format password di database
        // Jika password di-hash dengan bcrypt (dimulai dengan $2y$)
        if (substr($user['password'], 0, 4) === '$2y$') {
            // Verifikasi password dengan password_verify (untuk hashed password)
            $password_cocok = password_verify($password, $user['password']);
        } else {
            // Jika password masih plain text, bandingkan langsung
            $password_cocok = ($password === $user['password']);
            
            // Jika cocok, update password ke format hash untuk keamanan
            if ($password_cocok) {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $update_query = "UPDATE users SET password = '$hashed_password' WHERE id = {$user['id']}";
                mysqli_query($conn, $update_query);
            }
        }
        
        // Jika password cocok
        if ($password_cocok) {
            // Set session untuk user yang berhasil login
            $_SESSION['login'] = true;
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['level'] = isset($user['level']) ? $user['level'] : 'User';
            
            // Simpan log aktivitas login (optional - jika tabel log_aktivitas ada)
            $user_id = $user['id'];
            $log_query = "INSERT INTO log_aktivitas (user_id, aktivitas, keterangan, tanggal) 
                         VALUES ('$user_id', 'Login', 'User berhasil login ke sistem', NOW())";
            @mysqli_query($conn, $log_query); // @ untuk suppress error jika tabel belum ada
            
            // Set pesan sukses
            $_SESSION['success'] = "Selamat datang, " . $user['nama'] . "!";
            
            // Redirect ke dashboard
            header("Location: dashboard.php");
            exit;
            
        } else {
            // Password tidak cocok
            $_SESSION['error'] = "Username atau password salah!";
            header("Location: login.php");
            exit;
        }
        
    } else {
        // User tidak ditemukan
        $_SESSION['error'] = "Username atau password salah!";
        header("Location: login.php");
        exit;
    }
    
} else {
    // Jika akses file ini tanpa POST (akses langsung)
    $_SESSION['error'] = "Akses tidak valid!";
    header("Location: login.php");
    exit;
}
?>