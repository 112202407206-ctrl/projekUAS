<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';

// Proses tambah stok masuk
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_stok'])) {
    $bahan_id = (int)$_POST['bahan_id'];
    $jumlah = (int)$_POST['jumlah'];
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $supplier = mysqli_real_escape_string($conn, $_POST['supplier']);
    $keterangan = mysqli_real_escape_string($conn, $_POST['keterangan']);
    
    // Insert stok masuk
    $query = "INSERT INTO stok_masuk (bahan_id, jumlah, tanggal, supplier, keterangan) 
              VALUES ($bahan_id, $jumlah, '$tanggal', '$supplier', '$keterangan')";
    
    if (mysqli_query($conn, $query)) {
        // Update stok bahan
        mysqli_query($conn, "UPDATE bahan SET stok = stok + $jumlah WHERE id = $bahan_id");
        
        // Log aktivitas
        $bahan_name = mysqli_fetch_assoc(mysqli_query($conn, "SELECT nama_bahan FROM bahan WHERE id = $bahan_id"))['nama_bahan'];
        $user_id = $_SESSION['user_id'];
        $log = "INSERT INTO log_aktivitas (user_id, aktivitas, keterangan, tanggal) 
               VALUES ('$user_id', 'Stok Masuk', 'Menambah stok $bahan_name sebanyak $jumlah unit', NOW())";
        mysqli_query($conn, $log);
        
        $_SESSION['success'] = "Stok berhasil ditambahkan!";
    } else {
        $_SESSION['error'] = "Gagal menambahkan stok!";
    }
    header("Location: stok_masuk.php");
    exit;
}

// Ambil data stok masuk
$stok_masuk = mysqli_query($conn, "SELECT sm.*, b.nama_bahan, b.satuan 
                                   FROM stok_masuk sm 
                                   JOIN bahan b ON sm.bahan_id = b.id 
                                   ORDER BY sm.tanggal DESC, sm.id DESC");

// Ambil data bahan untuk dropdown
$bahan_list = mysqli_query($conn, "SELECT * FROM bahan ORDER BY nama_bahan ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stok Masuk - Sistem Manajemen Stok</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="stylesheet">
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
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border: none;
            color: white;
        }
        .btn-gradient:hover {
            background: linear-gradient(135deg, #00f2fe 0%, #4facfe 100%);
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
                    <a class="nav-link" href="bahan.php">
                        <i class="fas fa-box"></i> Data Bahan
                    </a>
                    <a class="nav-link active" href="stok_masuk.php">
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
                        <span class="navbar-brand">Stok Masuk</span>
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
                    <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle"></i> <?= $_SESSION['success'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); endif; ?>

                    <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show">
                        <i class="fas fa-exclamation-circle"></i> <?= $_SESSION['error'] ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); endif; ?>

                    <!-- Form Tambah Stok -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-3">
                                <i class="fas fa-plus-circle"></i> Tambah Stok Masuk
                            </h5>
                            <form method="POST" action="">
                                <div class="row">
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">Bahan</label>
                                        <select class="form-select" name="bahan_id" required>
                                            <option value="">-- Pilih Bahan --</option>
                                            <?php 
                                            mysqli_data_seek($bahan_list, 0);
                                            while ($b = mysqli_fetch_assoc($bahan_list)): 
                                            ?>
                                            <option value="<?= $b['id'] ?>"><?= $b['nama_bahan'] ?> (<?= $b['satuan'] ?>)</option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Jumlah</label>
                                        <input type="number" class="form-control" name="jumlah" min="1" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Tanggal</label>
                                        <input type="date" class="form-control" name="tanggal" value="<?= date('Y-m-d') ?>" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Supplier</label>
                                        <input type="text" class="form-control" name="supplier" placeholder="Nama supplier" required>
                                    </div>
                                    <div class="col-md-2 mb-3">
                                        <label class="form-label">Keterangan</label>
                                        <input type="text" class="form-control" name="keterangan" placeholder="Opsional">
                                    </div>
                                    <div class="col-md-1 mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <button type="submit" name="tambah_stok" class="btn btn-gradient w-100">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Tabel Stok Masuk -->
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">
                                <i class="fas fa-list"></i> Riwayat Stok Masuk
                            </h5>
                            <div class="table-responsive">
                                <table id="tableStokMasuk" class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Tanggal</th>
                                            <th>Nama Bahan</th>
                                            <th>Jumlah</th>
                                            <th>Supplier</th>
                                            <th>Keterangan</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        while ($row = mysqli_fetch_assoc($stok_masuk)): 
                                        ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= date('d/m/Y', strtotime($row['tanggal'])) ?></td>
                                            <td><?= $row['nama_bahan'] ?></td>
                                            <td>
                                                <span class="badge bg-success">
                                                    <i class="fas fa-arrow-down"></i> <?= number_format($row['jumlah']) ?> <?= $row['satuan'] ?>
                                                </span>
                                            </td>
                                            <td><?= $row['supplier'] ?></td>
                                            <td><?= $row['keterangan'] ?: '-' ?></td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#tableStokMasuk').DataTable({
                language: {
                    url: '//cdn.datatables.net/plug-ins/1.13.6/i18n/id.json'
                },
                order: [[1, 'desc']]
            });
        });
    </script>
</body>
</html>