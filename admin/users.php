<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if ($search != '') {

    $search = mysqli_real_escape_string($conn, $search);

    $query = mysqli_query($conn,"
        SELECT *
        FROM users
        WHERE role='user'
        AND (
            name LIKE '%$search%'
            OR email LIKE '%$search%'
        )
        ORDER BY id DESC
    ");

} else {

    $query = mysqli_query($conn,"
        SELECT *
        FROM users
        WHERE role='user'
        ORDER BY id DESC
    ");
}

$totalUser = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data User - Admin Panel</title>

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

        /* PERBAIKAN: Penyesuaian box profil agar konsisten dengan halaman dashboard */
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
        .badge {
            padding: 6px 12px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 12px;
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
                flex-direction: column !important;
                align-items: stretch !important;
                text-align: center;
                gap: 10px;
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
                padding-left: 45% !important; 
                text-align: right !important;
                font-size: 13px;
            }

            .table-responsive td:last-child {
                border-bottom: none;
                padding-top: 12px !important;
            }

            .table-responsive td:before { 
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                left: 14px;
                width: 40%; 
                padding-right: 10px; 
                white-space: nowrap;
                text-align: left;
                font-weight: 600;
                color: #64748b;
                content: attr(data-label);
            }

            .table-responsive td a.btn {
                display: inline-block;
                width: 100%;
                padding: 8px 16px;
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
                <a href="dashboard.php">🏠 Dashboard</a>
                <a href="users.php" class="active">👥 Data User</a>
                <a href="activity_logs.php">📋 Aktivitas User</a>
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
            <a href="dashboard.php">🏠 Dashboard</a>
            <a href="users.php" class="active">👥 Data User</a>
            <a href="activity_logs.php">📋 Aktivitas User</a>
            <a href="../logout.php" class="text-danger mt-4">🚪 Keluar Sistem</a>
        </div>
    </div>

    <div class="content">

        <div class="d-flex justify-content-between align-items-center mb-4 header-title-mobile">
            <div>
                <h2 class="fw-bold text-dark m-0" style="letter-spacing: -0.5px;">👥 Manajemen Data User</h2>
                <p class="text-secondary small m-0">Gunakan panel ini untuk memonitor akun klien serta menonaktifkan/mengaktifkan hak akses sementara.</p>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-6 col-md-3">
                <div class="card bg-dark text-white shadow-sm" style="background-color: #1e293b !important;">
                    <div class="card-body p-3 px-4">
                        <span class="card-stat-title text-slate-400">Total Records</span>
                        <p class="card-stat-value" style="font-size: 24px;"><?= $totalUser ?> <span style="font-size: 14px; font-weight: normal; opacity:0.7;">Terfilter</span></p>
                    </div>
                </div>
            </div>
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
                                placeholder="Cari berdasarkan nama lengkap atau alamat email resmi..."
                                value="<?= htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-2 col-12">
                            <button type="submit" class="btn btn-primary w-100">Cari Data</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header-clean bg-white">
                <h4>Daftar Member Terdaftar</h4>
            </div>
            <div class="card-body table-responsive p-0">
                <table class="table table-hover align-middle m-0">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Lengkap</th>
                            <th>Alamat Email</th>
                            <th>Status Akun</th>
                            <th>Tanggal Registrasi</th>
                            <th width="180" class="text-center">Tindakan Kontrol</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if(mysqli_num_rows($query) > 0): ?>
                        <?php while($user = mysqli_fetch_assoc($query)): ?>
                        <tr>
                            <td data-label="ID User:"><span class="font-monospace text-secondary">#<?= $user['id']; ?></span></td>
                            <td data-label="Nama:"><strong class="text-dark"><?= htmlspecialchars($user['name']); ?></strong></td>
                            <td data-label="Email:"><span class="text-secondary"><?= htmlspecialchars($user['email']); ?></span></td>
                            <td data-label="Status:">
                                <?php if($user['status'] == 'active'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Tanggal Daftar:"><span class="text-muted small"><?= date('d M Y, H:i', strtotime($user['created_at'])); ?></span></td>
                            <td data-label="Aksi:" class="text-md-center">
                                <?php if($user['status'] == 'active'): ?>
                                    <a href="toggle_user.php?id=<?= $user['id']; ?>"
                                       class="btn btn-sm btn-outline-danger px-3 w-100"
                                       onclick="return confirm('Yakin ingin menonaktifkan akun ini?')">
                                        🔒 Nonaktifkan
                                    </a>
                                <?php else: ?>
                                    <a href="toggle_user.php?id=<?= $user['id']; ?>"
                                       class="btn btn-sm btn-success px-3 w-100"
                                       onclick="return confirm('Aktifkan kembali akun ini?')">
                                        🔓 Aktifkan Akun
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr class="d-block d-md-table-row border-0">
                            <td colspan="6" class="text-center p-5 text-muted border-0" data-label="Status Informasi:">
                                🍃 Tidak ada data pengguna yang cocok dengan kriteria pencarian Anda.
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