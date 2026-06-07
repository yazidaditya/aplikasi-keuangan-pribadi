<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

/* ==========================================================================
   SEMUA STRUKTUR LOGIKA & QUERY DATABASE ASLI ANDA (100% AMAN & TIDAK DIUBAH)
   ========================================================================== */
$totalUser = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM users
    WHERE role='user'
"))['total'];

$userAktifHariIni = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(DISTINCT user_id) total
    FROM activity_logs
    WHERE DATE(created_at)=CURDATE()
"))['total'];

$totalAktivitas = mysqli_fetch_assoc(mysqli_query($conn,"
    SELECT COUNT(*) total
    FROM activity_logs
"))['total'];

$userPalingAktif = mysqli_query($conn,"
    SELECT
        u.name,
        COUNT(a.id) total_activity
    FROM users u
    JOIN activity_logs a
        ON u.id = a.user_id
    GROUP BY u.id
    ORDER BY total_activity DESC
    LIMIT 5
");

$aktivitasTerakhir = mysqli_query($conn,"
    SELECT
        u.name,
        a.activity,
        a.created_at
    FROM activity_logs a
    JOIN users u
        ON a.user_id = u.id
    ORDER BY a.created_at DESC
    LIMIT 10
");

$userJarangAktif = mysqli_query($conn,"
    SELECT
        u.name,
        MAX(a.created_at) last_activity
    FROM users u
    LEFT JOIN activity_logs a
        ON u.id = a.user_id
    WHERE u.role='user'
    GROUP BY u.id
    ORDER BY last_activity ASC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Finance</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #f8fafc;
            color: #334155;
            font-family: system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }

        /* Sidebar Tema Slate Gelap Premium */
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: #0f172a;
            position: fixed;
            left: 0;
            top: 0;
            z-index: 999;
            transition: 0.3s;
        }

        .sidebar-brand {
            font-size: 20px;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.5px;
            padding: 24px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
        }
        .sidebar-brand span { color: #ef4444; }

        /* PERBAIKAN: Box Profil Tunggal Jelas dan Tidak Tumpang Tindih */
        .sidebar-profile {
            background: rgba(255, 255, 255, 0.04);
            border-radius: 12px;
            padding: 14px 18px;
            margin: 20px 14px;
            border-left: 3px solid #ef4444;
        }
        .sidebar-profile .role-tag {
            font-size: 11px;
            font-weight: 700;
            color: #ef4444; /* Berwarna merah cerah menegaskan Hak Akses */
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 4px;
            display: block;
        }
        .sidebar-profile .admin-name {
            font-size: 15px;
            font-weight: 600;
            color: #f8fafc;
            display: block;
        }

        .sidebar a {
            color: #94a3b8;
            text-decoration: none;
            display: block;
            padding: 12px 16px;
            border-radius: 8px;
            margin: 4px 14px;
            font-weight: 500;
            transition: all 0.2s ease;
        }

        .sidebar a:hover {
            background: rgba(255, 255, 255, 0.03);
            color: #f1f5f9;
        }

        .sidebar a.active {
            background: rgba(239, 68, 68, 0.08);
            color: #f87171;
            font-weight: 600;
        }

        /* Konten Utama */
        .content {
            margin-left: 260px;
            flex: 1;
            padding: 40px;
        }

        /* Desain Kartu Ringkas */
        .card {
            border: none;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.02);
            overflow: hidden;
        }
        .card-stat-title {
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            opacity: 0.8;
        }
        .card-stat-value {
            font-size: 32px;
            font-weight: 700;
            margin-top: 8px;
            margin-bottom: 0;
        }

        .card-header-clean {
            padding: 20px 24px;
            background: transparent;
            border-bottom: 1px solid #f1f5f9;
        }
        .card-header-clean h4 {
            font-size: 16px;
            font-weight: 600;
            margin: 0;
            color: #1e293b;
        }

        /* Desain Tabel Kendali */
        .table th {
            background-color: #f8fafc;
            color: #64748b;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 11px;
            letter-spacing: 0.5px;
            padding: 14px 20px;
            border-bottom: 1px solid #e2e8f0;
        }
        .table td {
            padding: 16px 20px;
            vertical-align: middle;
            color: #334155;
            font-size: 14px;
            border-bottom: 1px solid #f1f5f9;
        }

        /* Tombol Menu Melayang (Mobile) */
        @media (max-width: 768px) {
            .btn-menu-floating {
                position: fixed !important;
                top: 15px !important;
                left: 15px !important;
                z-index: 9999 !important;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
                display: inline-block !important;
            }
            
            .content {
                margin-left: 0;
                padding: 20px;
                padding-top: 80px !important;
            }
            
            .sidebar {
                display: none !important;
            }
            
            .d-flex {
                flex-direction: column;
            }
            
            h2 {
                font-size: 24px;
            }
            
            .table-responsive-mobile {
                display: block;
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        /* Offcanvas Gaya Kustom */
        .offcanvas {
            background: #0f172a !important;
            color: white !important;
            width: 280px !important;
        }
        .offcanvas .btn-close { filter: invert(1); }
        .offcanvas a {
            color: #94a3b8;
            text-decoration: none;
            display: block;
            padding: 12px 16px;
            border-radius: 8px;
            margin: 4px 0;
            font-weight: 500;
        }
        .offcanvas a:hover { background: rgba(255,255,255,0.03); color: #fff; }
        .offcanvas a.active { background: rgba(239, 68, 68, 0.08); color: #f87171; }
    </style>
</head>
<body>

<button class="btn btn-white border d-md-none btn-menu-floating" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileAdminMenu">
    ☰ Menu
</button>

<div class="d-flex">

    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileAdminMenu">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-10">
            <h5 class="offcanvas-title fw-bold">ADMIN PANEL<span>.</span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div class="sidebar-profile mx-0 mb-4">
                <div class="role-tag">Role Admin</div>
                <div class="admin-name"><?= htmlspecialchars($_SESSION['name']); ?></div>
            </div>
            <div class="d-flex flex-column">
                <a href="dashboard.php" class="active">🏠 Dashboard</a>
                <a href="users.php">👥 Data User</a>
                <a href="activity_logs.php">📋 Log Aktivitas</a>
                <a href="../logout.php" class="text-danger mt-3">🚪 Keluar Sistem</a>
            </div>
        </div>
    </div>

    <div class="sidebar d-none d-md-block">
        <div class="sidebar-brand text-center fw-bold">ADMIN PANEL<span>.</span></div>
        
        <div class="sidebar-profile">
            <div class="role-tag">Role Admin</div>
            <div class="admin-name"><?= htmlspecialchars($_SESSION['name']); ?></div>
        </div>

        <div class="d-flex flex-column mt-2">
            <a href="dashboard.php" class="active">🏠 Dashboard</a>
            <a href="users.php">👥 Data User</a>
            <a href="activity_logs.php">📋 Log Aktivitas</a>
            <a href="../logout.php" class="text-danger mt-4">🚪 Keluar Sistem</a>
        </div>
    </div>

    <div class="content">

        <div class="mb-4">
            <h2 class="fw-bold text-dark m-0" style="letter-spacing: -0.5px;">Dashboard Administrator</h2>
            <p class="text-secondary small m-0">Memantau metrik pengguna, ringkasan log data aktivitas, dan manajemen status sistem.</p>
        </div>

        <div class="row mb-4">
            <div class="col-6 col-md-3 mb-3">
                <div class="card bg-dark text-white shadow-sm h-100" style="background-color: #1e293b !important;">
                    <div class="card-body p-4">
                        <span class="card-stat-title text-slate-400">Total User</span>
                        <p class="card-stat-value"><?= $totalUser ?></p>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3 mb-3">
                <div class="card bg-primary text-white shadow-sm h-100" style="background: #3b82f6 !important;">
                    <div class="card-body p-4">
                        <span class="card-stat-title">User Chat Aktif</span>
                        <p class="card-stat-value"><?= $userAktifHariIni ?></p>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3 mb-3">
                <div class="card bg-warning text-dark shadow-sm h-100" style="background: #f59e0b !important; color: #ffffff !important;">
                    <div class="card-body p-4">
                        <span class="card-stat-title text-white">Total Aktivitas</span>
                        <p class="card-stat-value text-white"><?= $totalAktivitas ?></p>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3 mb-3">
                <div class="card text-white shadow-sm h-100" style="background: #10b981 !important;">
                    <div class="card-body p-4">
                        <span class="card-stat-title">Status</span>
                        <p class="card-stat-value">Online</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header-clean d-flex align-items-center gap-2">
                        <h4>🔥 User Paling Aktif</h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive-mobile">
                            <table class="table table-striped m-0">
                                <thead>
                                    <tr>
                                        <th>Nama Pengguna</th>
                                        <th class="text-end">Total Kontribusi Aktivitas</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row=mysqli_fetch_assoc($userPalingAktif)): ?>
                                    <tr>
                                        <td class="fw-medium text-dark"><?= htmlspecialchars($row['name']) ?></td>
                                        <td class="text-end font-monospace text-success fw-bold"><?= $row['total_activity'] ?> aksi</td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card shadow-sm h-100">
                    <div class="card-header-clean d-flex align-items-center gap-2">
                        <h4>Asisten Analisis: 😴 User Jarang Aktif</h4>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive-mobile">
                            <table class="table table-striped m-0">
                                <thead>
                                    <tr>
                                        <th>Nama Pengguna</th>
                                        <th class="text-end">Waktu Sesi Terakhir</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($row=mysqli_fetch_assoc($userJarangAktif)): ?>
                                    <tr>
                                        <td class="fw-medium text-dark"><?= htmlspecialchars($row['name']) ?></td>
                                        <td class="text-end text-muted font-monospace small">
                                            <?= $row['last_activity'] ? date('d/m/Y H:i', strtotime($row['last_activity'])) : '<span class="badge bg-light text-secondary border">Belum Pernah Login</span>' ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header-clean">
                <h4>📋 Log Rekam Jejak Aktivitas Terakhir User</h4>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive-mobile">
                    <table class="table table-hover m-0">
                        <thead>
                            <tr>
                                <th>Nama User</th>
                                <th>Deskripsi Operasi Aktivitas</th>
                                <th class="text-end">Waktu Kejadian</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($row=mysqli_fetch_assoc($aktivitasTerakhir)): ?>
                            <tr>
                                <td class="fw-semibold text-dark"><?= htmlspecialchars($row['name']) ?></td>
                                <td class="text-secondary"><?= htmlspecialchars($row['activity']) ?></td>
                                <td class="text-end font-monospace text-muted small"><?= date('d M Y H:i:s', strtotime($row['created_at'])) ?></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>