<?php
session_start();
include '../config/koneksi.php';

# =========================
# CEK LOGIN
# =========================
if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['id'];
$name = $_SESSION['name'];

# =========================
# TOTAL PEMASUKAN
# =========================
$pemasukan = mysqli_query($conn,
    "SELECT SUM(amount) as total
     FROM transactions
     WHERE user_id='$user_id'
     AND type='income'"
);

$data_pemasukan = mysqli_fetch_assoc($pemasukan);
$total_pemasukan = $data_pemasukan['total'] ?? 0;

# =========================
# TOTAL PENGELUARAN
# =========================
$pengeluaran = mysqli_query($conn,
    "SELECT SUM(amount) as total
     FROM transactions
     WHERE user_id='$user_id'
     AND type='expense'"
);

$data_pengeluaran = mysqli_fetch_assoc($pengeluaran);
$total_pengeluaran = $data_pengeluaran['total'] ?? 0;

# =========================
# SALDO
# =========================
$saldo = $total_pemasukan - $total_pengeluaran;

# =========================
# TOTAL TRANSAKSI
# =========================
$total_transaksi = mysqli_query($conn,
    "SELECT COUNT(*) as total
     FROM transactions
     WHERE user_id='$user_id'"
);

$jumlah_transaksi = mysqli_fetch_assoc($total_transaksi)['total'];

# =========================
# DATA BUDGET
# =========================
$notif_budget = mysqli_query($conn,
    "SELECT
        budgets.*,
        categories.category_name
     FROM budgets
     JOIN categories
     ON budgets.category_id = categories.id
     WHERE budgets.user_id='$user_id'
     ORDER BY budgets.id DESC"
);

# =========================
# PIE CHART
# =========================
$pie = mysqli_query($conn,
    "SELECT
        categories.category_name,
        SUM(transactions.amount) as total
     FROM transactions
     JOIN categories
     ON transactions.category_id = categories.id
     WHERE transactions.user_id='$user_id'
     AND transactions.type='expense'
     GROUP BY
        transactions.category_id,
        categories.category_name"
);

$kategori_chart = [];
$total_chart = [];

while($p = mysqli_fetch_assoc($pie)) {
    $kategori_chart[] = $p['category_name'];
    $total_chart[] = $p['total'];
}

# =========================
# GRAFIK BULANAN
# FIX ONLY_FULL_GROUP_BY
# =========================
$bulanan = mysqli_query($conn,
    "SELECT
        MONTH(transaction_date) as nomor_bulan,
        DATE_FORMAT(transaction_date,'%M') as bulan,
        SUM(amount) as total
     FROM transactions
     WHERE user_id='$user_id'
     AND type='expense'
     GROUP BY
        MONTH(transaction_date),
        DATE_FORMAT(transaction_date,'%M')
     ORDER BY
        MONTH(transaction_date) ASC"
);

$bulan_chart = [];
$total_bulan = [];

while($b = mysqli_fetch_assoc($bulanan)) {
    $bulan_chart[] = $b['bulan'];
    $total_bulan[] = $b['total'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Analisis - E-Finance</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        body { 
            background: #f8fafc; 
            color: #334155;
            font-family: system-ui, -apple-system, sans-serif;
        }
        
        .sidebar { 
            width: 260px; 
            min-height: 100vh; 
            background-color: #0b1329;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 999;
            transition: 0.3s;
        }
        .sidebar-brand {
            font-size: 24px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: -0.5px;
        }
        .sidebar-brand span {
            color: #38bdf8;
        }
        
        .user-profile-box {
            background-color: rgba(255, 255, 255, 0.06);
            border-radius: 12px;
            padding: 12px 16px;
            margin: 0 10px 20px 10px;
        }
        .user-profile-box .label-role {
            font-size: 11px;
            text-transform: uppercase;
            color: #64748b;
            letter-spacing: 1px;
            display: block;
            margin-bottom: 2px;
        }
        .user-profile-box .user-name {
            font-size: 16px;
            font-weight: 600;
            color: #f8fafc;
        }

        .sidebar .nav-link {
            color: #94a3b8 !important;
            padding: 12px 20px;
            border-radius: 8px;
            margin: 4px 12px;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .sidebar .nav-link:hover {
            background: rgba(255, 255, 255, 0.04);
            color: #f1f5f9 !important;
            padding-left: 24px;
        }
        .sidebar .nav-link.text-warning {
            color: #fbbf24 !important; 
            background: rgba(251, 191, 36, 0.08);
        }
        .sidebar .nav-link.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
        }

        .content { 
            margin-left: 260px;
            width: calc(100% - 260px);
        }

        .menu-btn {
            display: none;
        }

        .card-stat {
            border: none;
            border-radius: 14px;
            padding: 24px;
            color: #ffffff;
            box-shadow: 0 4px 14px rgba(0,0,0,0.03);
        }
        .stat-title {
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .stat-value {
            font-size: 24px;
            font-weight: 700;
        }
        .bg-pemasukan { background-color: #10b981; }
        .bg-pengeluaran { background-color: #ef4444; }
        .bg-saldo { background-color: #3b82f6; }
        .bg-volume { background-color: #334155; }

        .card-clean {
            border: none;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            overflow: hidden;
        }
        .card-clean-header {
            padding: 20px 24px;
            background: transparent;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 600;
            font-size: 15px;
            color: #1e293b;
        }

        .chart-container {
            position: relative;
            height: 340px;
            width: 100%;
        }

        @media (max-width: 768px) {
            .sidebar {
                left: -260px;
            }
            .sidebar.show {
                left: 0;
            }
            .content {
                margin-left: 0;
                width: 100%;
                padding-top: 70px !important;
            }
            .menu-btn {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 9999;
                box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            }
        }
    </style>
</head>
<body>

<div class="d-flex">
    
    <div id="sidebar" class="sidebar p-3">
        <div class="sidebar-brand text-center py-4 m-0">E-Finance<span>.</span></div>
        
        <div class="user-profile-box">
            <span class="label-role">PENGGUNA SISTEM</span>
            <div class="user-name"><?= htmlspecialchars($name); ?></div>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item mb-1">
                <a href="dashboard.php" class="nav-link text-warning">🏠 Dashboard</a>
            </li>
            <li class="nav-item mb-1">
                <a href="transaksi.php" class="nav-link text-white">💰 Transaksi</a>
            </li>
            <li class="nav-item mb-1">
                <a href="kategori.php" class="nav-link text-white">📂 Kategori</a>
            </li>
            <li class="nav-item mb-1">
                <a href="budget.php" class="nav-link text-white">📊 Budget Bulanan</a>
            </li>
            <li class="nav-item mb-1">
                <a href="tabungan.php" class="nav-link text-white">🎯 Target Tabungan</a>
            </li>
            <li class="nav-item mb-1">
                <a href="laporan.php" class="nav-link text-white">📑 Laporan</a>
            </li>
            <li class="nav-item mb-1 mt-4">
                <a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a>
            </li>
        </ul>
    </div>

    <div class="content p-4">
        
        <button class="btn btn-light border menu-btn" onclick="toggleSidebar()">
            ☰ Menu
        </button>

        <div class="mb-4">
            <h2 class="m-0 fw-bold text-dark" style="letter-spacing: -0.5px;">Dashboard Analisis</h2>
            <p class="text-secondary small m-0">Ringkasan berkala performa pengelolaan anggaran dana Anda</p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-stat bg-pemasukan">
                    <div class="stat-title">Total Pemasukan</div>
                    <div class="stat-value">Rp <?= number_format($total_pemasukan, 0, ',', '.'); ?></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-stat bg-pengeluaran">
                    <div class="stat-title">Total Pengeluaran</div>
                    <div class="stat-value">Rp <?= number_format($total_pengeluaran, 0, ',', '.'); ?></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-stat bg-saldo">
                    <div class="stat-title">Sisa Saldo</div>
                    <div class="stat-value">Rp <?= number_format($saldo, 0, ',', '.'); ?></div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card-stat bg-volume">
                    <div class="stat-title">Total Transaksi</div>
                    <div class="stat-value"><?= $jumlah_transaksi; ?> Data</div>
                </div>
            </div>
        </div>

        <div class="card card-clean mb-4">
            <div class="card-clean-header">🔔 Peringatan Anggaran Budget Bulanan</div>
            <div class="card-body p-4">
                <?php
                $ada_notif = false;

                while($budget = mysqli_fetch_assoc($notif_budget)) :
                    $pengeluaran_budget = mysqli_query($conn,
                        "SELECT SUM(amount) as total
                         FROM transactions
                         WHERE user_id='$user_id'
                         AND category_id='".$budget['category_id']."'
                         AND type='expense'
                         AND DATE_FORMAT(transaction_date,'%Y-%m') = '".$budget['budget_month']."'"
                    );

                    $total_budget_keluar = mysqli_fetch_assoc($pengeluaran_budget)['total'] ?? 0;
                    $persen = 0;

                    if ($budget['budget_amount'] > 0) {
                        $persen = ($total_budget_keluar / $budget['budget_amount']) * 100;
                    }

                    # LOGIKA DIUBAH: Hanya muncul jika penggunaan budget berada di rentang 80% sampai maksimal 120%
                    if ($persen >= 80 && $persen <= 120) :
                        $ada_notif = true;
                ?>
                <div class="alert <?= $persen >= 100 ? 'alert-danger' : 'alert-warning'; ?> mb-2 m-0 border-0 shadow-sm" style="border-radius: 8px;">
                    🎯 Kategori <strong><?= htmlspecialchars($budget['category_name']); ?></strong> telah terpakai sebanyak <strong><?= round($persen); ?>%</strong> dari total alokasi budget bulanan kamu.
                </div>
                <?php
                    endif;
                endwhile;

                if (!$ada_notif) :
                ?>
                <div class="alert alert-success m-0 border-0 text-success bg-success bg-opacity-10 fw-medium" style="border-radius: 8px;">
                    ✅ Status Aman! Semua batas penggunaan anggaran kategori belum ada yang menyentuh angka limit 80%.
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <div class="col-12 col-lg-5 mb-4">
                <div class="card card-clean">
                    <div class="card-clean-header">📊 Distribusi Pengeluaran per Kategori</div>
                    <div class="card-body p-4 d-flex align-items-center justify-content-center">
                        <div class="chart-container">
                            <canvas id="pieChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7 mb-4">
                <div class="card card-clean">
                    <div class="card-clean-header">📈 Tren Fluktuasi Pengeluaran Bulanan</div>
                    <div class="card-body p-4">
                        <div class="chart-container">
                            <canvas id="lineChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
const pieChart = document.getElementById('pieChart');
new Chart(pieChart, {
    type: 'pie',
    data: {
        labels: <?= json_encode($kategori_chart); ?>,
        datasets: [{
            data: <?= json_encode($total_chart); ?>,
            backgroundColor: [
                '#3b82f6', '#10b981', '#ef4444', '#fbbf24', '#6366f1', '#14b8a6', '#f43f5e'
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { boxWidth: 12, padding: 12 } }
        }
    }
});

const lineChart = document.getElementById('lineChart');
new Chart(lineChart, {
    type: 'line',
    data: {
        labels: <?= json_encode($bulan_chart); ?>,
        datasets: [{
            label: 'Total Pengeluaran Uang',
            data: <?= json_encode($total_bulan); ?>,
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.06)',
            fill: true,
            tension: 0.4,
            pointRadius: 5,
            pointBackgroundColor: '#10b981'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
            x: { grid: { display: false } }
        }
    }
});

function toggleSidebar(){
    document.getElementById('sidebar').classList.toggle('show');
}
</script>
</body>
</html>