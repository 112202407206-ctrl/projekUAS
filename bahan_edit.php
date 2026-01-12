<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';

// Ambil ID
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Ambil data bahan
$query = mysqli_query($conn, "SELECT * FROM bahan WHERE id = $id");
if (mysqli_num_rows($query) == 0) {
    $_SESSION['error'] = "Data bahan tidak ditemukan!";
    header("Location: bahan.php");
    exit;
}
$bahan = mysqli_fetch_assoc($query);

// Proses form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $kode_bahan = mysqli_real_escape_string($conn, $_POST['kode_bahan']);
    $nama_bahan = mysqli_real_escape_string($conn, $_POST['nama_bahan']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $stok = (int)$_POST['stok'];
    $satuan = mysqli_real_escape_string($conn, $_POST['satuan']);
    $harga = (int)$_POST['harga'];
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Cek kode bahan duplikat (kecuali kode sendiri)
    $cek = mysqli_query($conn, "SELECT * FROM bahan WHERE kode_bahan = '$kode_bahan' AND id != $id");
    if (mysqli_num_rows($cek) > 0) {
        $_SESSION['error'] = "Kode bahan sudah digunakan!";
    } else {
        $update = "UPDATE bahan SET 
                   kode_bahan = '$kode_bahan',
                   nama_bahan = '$nama_bahan',
                   kategori = '$kategori',
                   stok = $stok,
                   satuan = '$satuan',
                   harga = $harga,
                   keterangan = '$keterangan'
                   WHERE id = $id";
        
        if (mysqli_query($conn, $update)) {
            // Log aktivitas
            $user_id = $_SESSION['user_id'];
            $log = "INSERT INTO log_aktivitas (user_id, aktivitas, keterangan, tanggal) 
                   VALUES ('$user_id', 'Edit Bahan', 'Mengubah data bahan: $nama_bahan', NOW())";
            mysqli_query($conn, $log);
            
            $_SESSION['success'] = "Bahan berhasil diupdate!";
            header("Location: bahan.php");
            exit;
        } else {
            $_SESSION['error'] = "Gagal mengupdate bahan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Bahan - Sistem Manajemen Stok</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        body { background: #f8f9fa; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar {
            min-height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 0;
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 5px 15px;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .navbar-custom {
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }
        .btn-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
        }
        .btn-gradient:hover {
            background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
            color: white;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 sidebar">
                <div class="text-center mb-4">
                    <h4><i class="fas fa-boxes"></i> Stok System</h4>
                    <small>v1.0</small>
                </div>
                <nav class="nav flex-column">
                    <a class="nav-link" href="dashboard.php">
                        <i class="fas fa-home"></i> Dashboard
                    </a>
                    <a class="nav-link active" href="bahan.php">
                        <i class="fas fa-box"></i> Data Bahan
                    </a>
                    <a class="nav-link" href="stok_masuk.php">
                        <i class="fas fa-arrow-down"></i> Stok Masuk
                    </a>
                    <a class="nav-link" href="stok_keluar.php">
                        <i class="fas fa-arrow-up"></i> Stok Keluar
                    </a>
                    <a class="nav-link" href="forecast.php">
                        <i class="fas fa-chart-line"></i> Forecasting
                    </a>
                    <hr class="text-white">
                    <a class="nav-link" href="logout.php" onclick="return confirm('Yakin ingin logout?')">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-0">
                <nav class="navbar navbar-expand-lg navbar-custom">
                    <div class="container-fluid">
                        <span class="navbar-brand">Edit Bahan</span>
                        <div class="d-flex align-items-center">
                            <span class="me-3">
                                <i class="fas fa-calendar"></i> <?= date('d F Y') ?>
                            </span>
                            <div class="dropdown">
                                <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-user-circle"></i> <?= $_SESSION['nama'] ?>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="#"><i class="fas fa-user"></i> Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </nav>

                <div class="p-4">
                    <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); endif; ?>

                    <div class="card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div>
                                    <h4 class="mb-1">
                                        <i class="fas fa-edit"></i> Edit Bahan
                                    </h4>
                                    <p class="text-muted mb-0">Update data bahan yang diperlukan</p>
                                </div>
                                <a href="bahan.php" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                            </div>

                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Kode Bahan</label>
                                        <input type="text" class="form-control" name="kode_bahan" 
                                               value="<?= $bahan['kode_bahan'] ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Nama Bahan</label>
                                        <input type="text" class="form-control" name="nama_bahan" 
                                               value="<?= $bahan['nama_bahan'] ?>" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Kategori</label>
                                        <select class="form-select" name="kategori" required>
                                            <option value="Bahan Baku" <?= $bahan['kategori'] == 'Bahan Baku' ? 'selected' : '' ?>>Bahan Baku</option>
                                            <option value="Bahan Pembantu" <?= $bahan['kategori'] == 'Bahan Pembantu' ? 'selected' : '' ?>>Bahan Pembantu</option>
                                            <option value="Alat" <?= $bahan['kategori'] == 'Alat' ? 'selected' : '' ?>>Alat</option>
                                            <option value="Perlengkapan" <?= $bahan['kategori'] == 'Perlengkapan' ? 'selected' : '' ?>>Perlengkapan</option>
                                            <option value="Lainnya" <?= $bahan['kategori'] == 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Stok</label>
                                        <input type="number" class="form-control" name="stok" 
                                               value="<?= $bahan['stok'] ?>" min="0" required>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Satuan</label>
                                        <select class="form-select" name="satuan" required>
                                            <option value="Pcs" <?= $bahan['satuan'] == 'Pcs' ? 'selected' : '' ?>>Pcs</option>
                                            <option value="Kg" <?= $bahan['satuan'] == 'Kg' ? 'selected' : '' ?>>Kg</option>
                                            <option value="Liter" <?= $bahan['satuan'] == 'Liter' ? 'selected' : '' ?>>Liter</option>
                                            <option value="Meter" <?= $bahan['satuan'] == 'Meter' ? 'selected' : '' ?>>Meter</option>
                                            <option value="Box" <?= $bahan['satuan'] == 'Box' ? 'selected' : '' ?>>Box</option>
                                            <option value="Pak" <?= $bahan['satuan'] == 'Pak' ? 'selected' : '' ?>>Pak</option>
                                            <option value="Unit" <?= $bahan['satuan'] == 'Unit' ? 'selected' : '' ?>>Unit</option>
                                            <option value="Karung" <?= $bahan['satuan'] == 'Karung' ? 'selected' : '' ?>>Karung</option>
                                        </select>
                                    </div>
                                    
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold">Harga Satuan</label>
                                        <input type="number" class="form-control" name="harga" 
                                               value="<?= $bahan['harga'] ?>" min="0" required>
                                    </div>
                                    
                                    <div class="col-md-12 mb-3">
                                        <label class="form-label fw-semibold">Keterangan</label>
                                        <textarea class="form-control" name="keterangan" rows="3"><?= $bahan['keterangan'] ?></textarea>
                                    </div>
                                </div>

                                <hr>

                                <div class="d-flex justify-content-end gap-2">
                                    <a href="bahan.php" class="btn btn-secondary">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                    <button type="submit" class="btn btn-gradient">
                                        <i class="fas fa-save"></i> Update Bahan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>