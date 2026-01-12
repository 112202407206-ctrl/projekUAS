<?php
session_start();
if (!isset($_SESSION['login'])) {
    header("Location: login.php");
    exit;
}
require_once 'config.php';

// Ambil data bahan
$bahan_list = mysqli_query($conn, "SELECT * FROM bahan ORDER BY nama_bahan ASC");

// Proses forecasting
$forecast_result = null;
if (isset($_GET['bahan_id']) && isset($_GET['periode'])) {
    $bahan_id = (int)$_GET['bahan_id'];
    $periode = (int)$_GET['periode'];
    
    // Ambil data bahan
    $bahan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM bahan WHERE id = $bahan_id"));
    
    // Ambil data stok keluar 12 bulan terakhir
    $data_keluar = [];
    for ($i = 11; $i >= 0; $i--) {
        $month = date('Y-m', strtotime("-$i months"));
        $month_name = date('M Y', strtotime("-$i months"));
        
        $total = mysqli_fetch_assoc(mysqli_query($conn, 
            "SELECT SUM(jumlah) as total FROM stok_keluar 
             WHERE bahan_id = $bahan_id AND DATE_FORMAT(tanggal, '%Y-%m') = '$month'"))['total'] ?? 0;
        
        $data_keluar[] = [
            'bulan' => $month_name,
            'jumlah' => $total
        ];
    }
    
    // Hitung Moving Average
    $moving_averages = [];
    for ($i = $periode - 1; $i < count($data_keluar); $i++) {
        $sum = 0;
        for ($j = 0; $j < $periode; $j++) {
            $sum += $data_keluar[$i - $j]['jumlah'];
        }
        $avg = round($sum / $periode, 2);
        $moving_averages[] = [
            'bulan' => $data_keluar[$i]['bulan'],
            'aktual' => $data_keluar[$i]['jumlah'],
            'forecast' => $avg
        ];
    }
    
    // Prediksi bulan depan
    $sum_last = 0;
    for ($i = 0; $i < $periode; $i++) {
        $sum_last += $data_keluar[count($data_keluar) - 1 - $i]['jumlah'];
    }
    $forecast_next = round($sum_last / $periode, 2);
    
    // Hitung akurasi (MAPE - Mean Absolute Percentage Error)
    $total_error = 0;
    $count = 0;
    foreach ($moving_averages as $ma) {
        if ($ma['aktual'] > 0) {
            $error = abs(($ma['aktual'] - $ma['forecast']) / $ma['aktual']) * 100;
            $total_error += $error;
            $count++;
        }
    }
    $mape = $count > 0 ? round($total_error / $count, 2) : 0;
    $akurasi = 100 - $mape;
    
    $forecast_result = [
        'bahan' => $bahan,
        'data_keluar' => $data_keluar,
        'moving_averages' => $moving_averages,
        'forecast_next' => $forecast_next,
        'akurasi' => $akurasi,
        'periode' => $periode
    ];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forecasting - Sistem Manajemen Stok</title>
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
        .forecast-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 30px;
        }
        .accuracy-badge {
            font-size: 24px;
            padding: 10px 20px;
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
                    <a class="nav-link" href="stok_masuk.php">
                        <i class="fas fa-arrow-down"></i> Stok Masuk
                    </a>
                    <a class="nav-link" href="stok_keluar.php">
                        <i class="fas fa-arrow-up"></i> Stok Keluar
                    </a>
                    <a class="nav-link active" href="forecast.php">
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
                        <span class="navbar-brand">Forecasting Stok</span>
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
                    <!-- Form Forecasting -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <h5 class="card-title mb-3">
                                <i class="fas fa-brain"></i> Prediksi Kebutuhan Stok dengan Moving Average
                            </h5>
                            <p class="text-muted mb-4">
                                Pilih bahan dan periode untuk memprediksi kebutuhan stok bulan depan berdasarkan data historis
                            </p>
                            <form method="GET" action="">
                                <div class="row">
                                    <div class="col-md-5 mb-3">
                                        <label class="form-label fw-semibold">Pilih Bahan</label>
                                        <select class="form-select" name="bahan_id" required>
                                            <option value="">-- Pilih Bahan --</option>
                                            <?php 
                                            mysqli_data_seek($bahan_list, 0);
                                            while ($b = mysqli_fetch_assoc($bahan_list)): 
                                            ?>
                                            <option value="<?= $b['id'] ?>" <?= isset($_GET['bahan_id']) && $_GET['bahan_id'] == $b['id'] ? 'selected' : '' ?>>
                                                <?= $b['nama_bahan'] ?>
                                            </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label fw-semibold">Periode Moving Average</label>
                                        <select class="form-select" name="periode" required>
                                            <option value="3" <?= isset($_GET['periode']) && $_GET['periode'] == 3 ? 'selected' : '' ?>>3 Bulan</option>
                                            <option value="4" <?= isset($_GET['periode']) && $_GET['periode'] == 4 ? 'selected' : '' ?>>4 Bulan</option>
                                            <option value="6" <?= isset($_GET['periode']) && $_GET['periode'] == 6 ? 'selected' : '' ?>>6 Bulan</option>
                                        </select>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label class="form-label">&nbsp;</label>
                                        <button type="submit" class="btn btn-gradient w-100">
                                            <i class="fas fa-calculator"></i> Hitung Prediksi
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <?php if ($forecast_result): ?>
                    <!-- Hasil Forecasting -->
                    <div class="row mb-4">
                        <div class="col-md-8">
                            <div class="forecast-card">
                                <h3 class="mb-3">
                                    <i class="fas fa-chart-line"></i> Prediksi Stok Bulan Depan
                                </h3>
                                <h2 class="mb-2"><?= $forecast_result['bahan']['nama_bahan'] ?></h2>
                                <div class="row">
                                    <div class="col-md-6">
                                        <h1 class="display-3 fw-bold"><?= number_format($forecast_result['forecast_next']) ?></h1>
                                        <p class="mb-0"><?= $forecast_result['bahan']['satuan'] ?></p>
                                        <small>Prediksi kebutuhan bulan <?= date('F Y', strtotime('+1 month')) ?></small>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="text-end">
                                            <p class="mb-2">Stok Saat Ini:</p>
                                            <h2><?= number_format($forecast_result['bahan']['stok']) ?> <?= $forecast_result['bahan']['satuan'] ?></h2>
                                            <?php if ($forecast_result['bahan']['stok'] < $forecast_result['forecast_next']): ?>
                                            <span class="badge bg-danger">
                                                <i class="fas fa-exclamation-triangle"></i> Perlu Restock!
                                            </span>
                                            <?php else: ?>
                                            <span class="badge bg-success">
                                                <i class="fas fa-check-circle"></i> Stok Mencukupi
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="card h-100">
                                <div class="card-body text-center d-flex flex-column justify-content-center">
                                    <h5 class="mb-3">Akurasi Prediksi</h5>
                                    <h1 class="display-4 text-primary fw-bold"><?= number_format($forecast_result['akurasi'], 2) ?>%</h1>
                                    <p class="text-muted">Berdasarkan <?= $forecast_result['periode'] ?> bulan data historis</p>
                                    <div class="progress" style="height: 10px;">
                                        <div class="progress-bar bg-primary" style="width: <?= $forecast_result['akurasi'] ?>%"></div>
                                    </div>
                                    <small class="text-muted mt-3">
                                        <?php if ($forecast_result['akurasi'] >= 80): ?>
                                            <i class="fas fa-check-circle text-success"></i> Prediksi sangat akurat
                                        <?php elseif ($forecast_result['akurasi'] >= 70): ?>
                                            <i class="fas fa-check-circle text-warning"></i> Prediksi cukup akurat
                                        <?php else: ?>
                                            <i class="fas fa-exclamation-circle text-danger"></i> Akurasi perlu ditingkatkan
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grafik & Tabel -->
                    <div class="row">
                        <div class="col-md-7 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-4">
                                        <i class="fas fa-chart-area"></i> Grafik Aktual vs Forecast
                                    </h5>
                                    <canvas id="chartForecast"></canvas>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-5 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">
                                        <i class="fas fa-table"></i> Detail Data & Prediksi
                                    </h5>
                                    <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                                        <table class="table table-sm table-hover">
                                            <thead class="table-light sticky-top">
                                                <tr>
                                                    <th>Bulan</th>
                                                    <th>Aktual</th>
                                                    <th>Forecast</th>
                                                    <th>Error</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($forecast_result['moving_averages'] as $ma): 
                                                    $error = $ma['aktual'] - $ma['forecast'];
                                                    $error_pct = $ma['aktual'] > 0 ? round(($error / $ma['aktual']) * 100, 1) : 0;
                                                ?>
                                                <tr>
                                                    <td><?= $ma['bulan'] ?></td>
                                                    <td><strong><?= number_format($ma['aktual']) ?></strong></td>
                                                    <td><?= number_format($ma['forecast'], 2) ?></td>
                                                    <td>
                                                        <small class="<?= $error >= 0 ? 'text-danger' : 'text-success' ?>">
                                                            <?= $error >= 0 ? '+' : '' ?><?= $error_pct ?>%
                                                        </small>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                                <tr class="table-primary fw-bold">
                                                    <td><?= date('M Y', strtotime('+1 month')) ?></td>
                                                    <td>-</td>
                                                    <td><?= number_format($forecast_result['forecast_next'], 2) ?></td>
                                                    <td>-</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Insight & Rekomendasi -->
                    <div class="card">
                        <div class="card-body">
                            <h5 class="card-title mb-3">
                                <i class="fas fa-lightbulb"></i> Insight & Rekomendasi
                            </h5>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="alert alert-info">
                                        <strong><i class="fas fa-info-circle"></i> Rata-rata Penggunaan</strong>
                                        <p class="mb-0">
                                            <?php 
                                            $avg_use = array_sum(array_column($forecast_result['data_keluar'], 'jumlah')) / count($forecast_result['data_keluar']);
                                            echo number_format($avg_use, 2);
                                            ?> <?= $forecast_result['bahan']['satuan'] ?>/bulan
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="alert <?= $forecast_result['bahan']['stok'] < $forecast_result['forecast_next'] ? 'alert-danger' : 'alert-success' ?>">
                                        <strong><i class="fas fa-box"></i> Status Stok</strong>
                                        <p class="mb-0">
                                            <?php if ($forecast_result['bahan']['stok'] < $forecast_result['forecast_next']): ?>
                                                Perlu pembelian <?= number_format($forecast_result['forecast_next'] - $forecast_result['bahan']['stok']) ?> <?= $forecast_result['bahan']['satuan'] ?>
                                            <?php else: ?>
                                                Stok mencukupi untuk <?= round($forecast_result['bahan']['stok'] / $forecast_result['forecast_next'], 1) ?> bulan
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="alert alert-warning">
                                        <strong><i class="fas fa-clock"></i> Lead Time</strong>
                                        <p class="mb-0">
                                            Pesan sekarang jika lead time > 1 bulan
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!$forecast_result): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-chart-line fa-5x text-muted mb-3"></i>
                            <h4 class="text-muted">Pilih bahan dan periode untuk melihat prediksi</h4>
                            <p class="text-muted">Sistem akan menganalisis data historis dan memberikan prediksi kebutuhan stok</p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php if ($forecast_result): ?>
    <script>
        // Chart Forecast
        const ctx = document.getElementById('chartForecast').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: [
                    <?php foreach ($forecast_result['moving_averages'] as $ma): ?>
                    '<?= $ma['bulan'] ?>',
                    <?php endforeach; ?>
                    '<?= date('M Y', strtotime('+1 month')) ?>'
                ],
                datasets: [{
                    label: 'Aktual',
                    data: [
                        <?php foreach ($forecast_result['moving_averages'] as $ma): ?>
                        <?= $ma['aktual'] ?>,
                        <?php endforeach; ?>
                        null
                    ],
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    pointRadius: 5
                }, {
                    label: 'Forecast',
                    data: [
                        <?php foreach ($forecast_result['moving_averages'] as $ma): ?>
                        <?= $ma['forecast'] ?>,
                        <?php endforeach; ?>
                        <?= $forecast_result['forecast_next'] ?>
                    ],
                    borderColor: '#f093fb',
                    backgroundColor: 'rgba(240, 147, 251, 0.1)',
                    borderDash: [5, 5],
                    tension: 0.4,
                    pointRadius: 5
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.dataset.label + ': ' + context.parsed.y.toFixed(2);
                            }
                        }
                    }
                },
                scales: {
                    y: { beginAtZero: true }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>