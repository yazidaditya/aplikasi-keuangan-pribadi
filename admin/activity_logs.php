<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

/*
|--------------------------------------------------------------------------
| PENCARIAN
|--------------------------------------------------------------------------
*/
$search = isset($_GET['search'])
    ? mysqli_real_escape_string($conn, trim($_GET['search']))
    : '';

$sql = "
SELECT
    activity_logs.*,
    users.name,
    users.email
FROM activity_logs
INNER JOIN users
ON users.id = activity_logs.user_id
";

if ($search != '') {

    $sql .= "
    WHERE
        users.name LIKE '%$search%'
        OR users.email LIKE '%$search%'
        OR activity_logs.activity LIKE '%$search%'
    ";
}

$sql .= "
ORDER BY activity_logs.created_at DESC
";

$query = mysqli_query($conn, $sql);

$totalLog = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aktivitas User - Admin Panel</title>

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

        /* PERBAIKAN UTAMA: Box Profil Tunggal Anti-Dobel */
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
            color: #ef4444;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .sidebar-profile .admin-name {
            font-size: 15px;
            font-weight: 600;
            color: #f8fafc;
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

        .sidebar a.active-menu {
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

        /* Desain Kartu Ringkas & Notifikasi */
        .card {
            border: none;
            border-radius: 16px;
            background: #ffffff;
            box-shadow: 0 4px 20px rgba(15, 23, 42, 0.02);
            overflow: hidden;
        }

        .alert-info-custom {
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            color: #0369a1;
            border-radius: 12px;
            padding: 14px 20px;
            font-size: 14px;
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

        /* Desain Input & Tombol */
        .form-control {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 10px 16px;
            font-size: 14px;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }
        .btn-primary {
            background: #3b82f6;
            border: none;
            border-radius: 10px;
            padding: 10px 24px;
            font-weight: 600;
            font-size: 14px;
        }
        .btn-primary:hover {
            background: #2563eb;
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
        
        /* Badge Aktivitas Modern */
        .badge-activity {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 500;
            font-size: 13px;
            display: inline-block;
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
            
            .header-title-mobile {
                text-align: center;
                margin-bottom: 20px !important;
            }
            
            .header-title-mobile h2 {
                font-size: 24px;
            }
            
            .form-search-mobile .col-md-10, 
            .form-search-mobile .col-md-2 {
                margin-bottom: 10px;
            }

            /* Modifikasi Kustom Tabel HP Responsif Tanpa Geser */
            .table-responsive {
                overflow-x: visible !important;
            }

            .table-responsive table, 
            .table-responsive thead, 
            .table-responsive tbody, 
            .table-responsive th, 
            .table-responsive td, 
            .table-responsive tr { 
                display: block; 
            }

            .table-responsive thead tr { 
                position: absolute;
                top: -9999px;
                left: -9999px;
            }

            .table-responsive tr {
                border: 1px solid #e2e8f0;
                margin-bottom: 16px;
                border-radius: 14px;
                background: #fff;
                padding: 12px;
                box-shadow: 0 2px 8px rgba(15, 23, 42, 0.01);
            }

            .table-responsive td { 
                border: none;
                border-bottom: 1px solid #f1f5f9; 
                position: relative;
                padding-left: 40% !important; 
                text-align: right !important;
                font-size: 13px;
            }

            .table-responsive td:last-child {
                border-bottom: none;
            }

            .table-responsive td:before { 
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                left: 14px;
                width: 35%; 
                padding-right: 10px; 
                white-space: nowrap;
                text-align: left;
                font-weight: 600;
                color: #64748b;
                content: attr(data-label);
            }

            .table-responsive td .badge-activity {
                text-align: right !important;
                white-space: normal;
                word-break: break-word;
                max-width: 100%;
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
        .offcanvas a.active-menu { background: rgba(239, 68, 68, 0.08); color: #f87171; }
    </style>
</head>
<body>

<button class="btn btn-white border d-md-none btn-menu-floating" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileAdminMenu">
    ☰ Menu
</button>

<div class="d-flex">

    <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileAdminMenu">
        <div class="offcanvas-header border-bottom border-secondary border-opacity-10">
            <h5 class="offcanvas-title fw-bold">ADMIN PANEL<span class="text-danger">.</span></h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            <div class="sidebar-profile mx-0 mb-4">
                <div class="role-tag">Role Admin</div>
                <div class="admin-name"><?= htmlspecialchars($_SESSION['name'] ?? 'Super Admin'); ?></div>
            </div>
            <div class="d-flex flex-column">
                <a href="dashboard.php">🏠 Dashboard</a>
                <a href="users.php">👥 Data User</a>
                <a href="activity_logs.php" class="active-menu">📋 Log Aktivitas</a>
                <a href="../logout.php" class="text-danger mt-3">🚪 Keluar Sistem</a>
            </div>
        </div>
    </div>

    <div class="sidebar d-none d-md-block">
        <div class="sidebar-brand text-center fw-bold">ADMIN PANEL<span class="text-danger">.</span></div>
        
        <div class="sidebar-profile">
            <div class="role-tag">Role Admin</div>
            <div class="admin-name"><?= htmlspecialchars($_SESSION['name'] ?? 'Super Admin'); ?></div>
        </div>

        <div class="d-flex flex-column mt-2">
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="users.php">👥 Data User</a>
            <a href="activity_logs.php" class="active-menu">📋 Log Aktivitas</a>
            <a href="../logout.php" class="text-danger mt-4">🚪 Keluar Sistem</a>
        </div>
    </div>

    <div class="content">

        <div class="mb-4 header-title-mobile">
            <h2 class="fw-bold text-dark m-0" style="letter-spacing: -0.5px;">📋 Log Aktivitas Pengguna</h2>
            <p class="text-secondary small m-0">Audit jejak digital aktivitas sistem real-time untuk memantau keamanan akun member.</p>
        </div>

        <div class="alert alert-info-custom shadow-sm mb-4 d-flex align-items-center justify-content-between">
            <span>🔍 Menampilkan log operasional dari seluruh interaksi database sistem.</span>
            <strong>Total Rekam Jejak: <?= $totalLog; ?></strong>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-body p-3">
                <form method="GET">
                    <div class="row form-search-mobile align-items-center">
                        <div class="col-md-10 col-12 mb-md-0 mb-2">
                            <input
                                type="text"
                                name="search"
                                class="form-control"
                                placeholder="Cari nama user, email instansi, atau rincian aktivitas spesifik..."
                                value="<?= htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2 col-12">
                            <button type="submit" class="btn btn-primary w-100">Cari Log</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header-clean bg-white">
                <h4>Data Aktivitas Transaksional</h4>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover align-middle m-0">
                    <thead>
                        <tr>
                            <th width="70" class="text-center">No</th>
                            <th>Nama User</th>
                            <th>Alamat Email</th>
                            <th>Aktivitas Tersemat</th>
                            <th width="200">Waktu Operasi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(mysqli_num_rows($query) > 0): ?>
                        <?php
                        $no = 1;
                        while($row = mysqli_fetch_assoc($query)):
                        ?>
                        <tr>
                            <td data-label="No:" class="text-md-center"><span class="text-secondary small"><?= $no++; ?>.</span></td>
                            <td data-label="Nama User:"><strong class="text-dark"><?= htmlspecialchars($row['name']); ?></strong></td>
                            <td data-label="Email:"><span class="text-secondary"><?= htmlspecialchars($row['email']); ?></span></td>
                            <td data-label="Aktivitas:">
                                <span class="badge-activity">
                                    ⚙️ <?= htmlspecialchars($row['activity']); ?>
                                </span>
                            </td>
                            <td data-label="Waktu:">
                                <span class="text-muted small font-monospace">
                                    <?= date('d M Y | H:i', strtotime($row['created_at'])); ?> WIB
                                </span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="d-block d-md-table-row border-0">
                            <td colspan="5" class="text-center p-5 text-muted border-0" data-label="Status Informasi:">
                                🍃 Jam log kosong. Tidak ditemukan rekam jejak aktivitas pengguna yang sesuai.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>