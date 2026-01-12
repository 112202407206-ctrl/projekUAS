<?php
/**
 * Register User - Sistem Manajemen Stok
 * Halaman untuk membuat user baru
 */

session_start();
require_once 'config.php';

// Proses form register
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $password_confirm = trim($_POST['password_confirm']);
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $level = $_POST['level'];
    
    // Validasi
    $errors = [];
    
    if (empty($username)) {
        $errors[] = "Username harus diisi!";
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi!";
    }
    
    if ($password !== $password_confirm) {
        $errors[] = "Password dan konfirmasi password tidak cocok!";
    }
    
    if (empty($nama)) {
        $errors[] = "Nama harus diisi!";
    }
    
    // Cek username sudah ada atau belum
    if (empty($errors)) {
        $username_escaped = mysqli_real_escape_string($conn, $username);
        $check = mysqli_query($conn, "SELECT * FROM users WHERE username = '$username_escaped'");
        
        if (mysqli_num_rows($check) > 0) {
            $errors[] = "Username sudah digunakan!";
        }
    }
    
    // Jika tidak ada error, simpan user
    if (empty($errors)) {
        $username_escaped = mysqli_real_escape_string($conn, $username);
        $password_escaped = mysqli_real_escape_string($conn, $password); // Plain text untuk testing
        $nama_escaped = mysqli_real_escape_string($conn, $nama);
        $email_escaped = mysqli_real_escape_string($conn, $email);
        $level_escaped = mysqli_real_escape_string($conn, $level);
        
        $query = "INSERT INTO users (username, password, nama, email, level) 
                  VALUES ('$username_escaped', '$password_escaped', '$nama_escaped', '$email_escaped', '$level_escaped')";
        
        if (mysqli_query($conn, $query)) {
            $_SESSION['success'] = "User berhasil dibuat! Silakan login.";
            header("Location: login.php");
            exit;
        } else {
            $errors[] = "Gagal membuat user: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat User Baru - Sistem Manajemen Stok</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .register-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            padding: 40px;
            max-width: 500px;
            width: 90%;
        }
        .register-title {
            color: #667eea;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            text-align: center;
        }
        .register-subtitle {
            color: #666;
            text-align: center;
            margin-bottom: 30px;
        }
        .form-control, .form-select {
            border-radius: 10px;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            transition: all 0.3s;
        }
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .input-group-text {
            background: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
            border-radius: 10px 0 0 10px;
        }
        .input-group .form-control, .input-group .form-select {
            border-left: none;
            border-radius: 0 10px 10px 0;
        }
        .btn-register {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: transform 0.2s;
        }
        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .alert {
            border-radius: 10px;
            border: none;
        }
        .icon-box {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 40px;
            color: white;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="icon-box">
            <i class="fas fa-user-plus"></i>
        </div>
        
        <div class="register-title">Buat User Baru</div>
        <div class="register-subtitle">Lengkapi form di bawah untuk membuat akun</div>
        
        <?php if (isset($errors) && count($errors) > 0): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> 
            <?php foreach ($errors as $error): ?>
                <?= $error ?><br>
            <?php endforeach; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <i class="fas fa-user"></i> Username <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-at"></i>
                    </span>
                    <input type="text" class="form-control" name="username" 
                           placeholder="Masukkan username" 
                           value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>"
                           required autofocus>
                </div>
                <small class="text-muted">Username untuk login ke sistem</small>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <i class="fas fa-lock"></i> Password <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-key"></i>
                    </span>
                    <input type="password" class="form-control" name="password" 
                           id="password" placeholder="Masukkan password" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password', 'icon1')">
                        <i class="fas fa-eye" id="icon1"></i>
                    </button>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <i class="fas fa-lock"></i> Konfirmasi Password <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-check"></i>
                    </span>
                    <input type="password" class="form-control" name="password_confirm" 
                           id="password_confirm" placeholder="Ulangi password" required>
                    <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('password_confirm', 'icon2')">
                        <i class="fas fa-eye" id="icon2"></i>
                    </button>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <i class="fas fa-id-card"></i> Nama Lengkap <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-user-circle"></i>
                    </span>
                    <input type="text" class="form-control" name="nama" 
                           placeholder="Masukkan nama lengkap"
                           value="<?= isset($_POST['nama']) ? htmlspecialchars($_POST['nama']) : '' ?>"
                           required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-semibold">
                    <i class="fas fa-envelope"></i> Email
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-at"></i>
                    </span>
                    <input type="email" class="form-control" name="email" 
                           placeholder="email@example.com (opsional)"
                           value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-semibold">
                    <i class="fas fa-user-tag"></i> Level Akses <span class="text-danger">*</span>
                </label>
                <div class="input-group">
                    <span class="input-group-text">
                        <i class="fas fa-shield-alt"></i>
                    </span>
                    <select class="form-select" name="level" required>
                        <option value="Admin" <?= isset($_POST['level']) && $_POST['level'] == 'Admin' ? 'selected' : '' ?>>
                            Admin (Full Access)
                        </option>
                        <option value="User" <?= isset($_POST['level']) && $_POST['level'] == 'User' ? 'selected' : 'selected' ?>>
                            User (Limited Access)
                        </option>
                    </select>
                </div>
            </div>
            
            <button type="submit" class="btn btn-register">
                <i class="fas fa-user-plus"></i> Buat User Sekarang
            </button>
            
            <div class="mt-3 text-center">
                <small class="text-muted">
                    Sudah punya akun? <a href="login.php" style="color: #667eea; text-decoration: none;"><strong>Login di sini</strong></a>
                </small>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function togglePassword(fieldId, iconId) {
            const field = document.getElementById(fieldId);
            const icon = document.getElementById(iconId);
            
            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }
    </script>
</body>
</html>