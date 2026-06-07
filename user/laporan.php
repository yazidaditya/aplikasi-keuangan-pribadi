<?php
session_start();
include '../config/koneksi.php';

# =========================
# CEK LOGIN & ROLE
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
# FILTER INPUT
# =========================
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';
$search = $_GET['search'] ?? '';
$kategori = $_GET['kategori'] ?? '';

# =========================
# BUILD QUERY DINAMIS
# =========================
$where = "WHERE t.user_id='$user_id'";

if (!empty($bulan)) {
    $where .= " AND MONTH(t.transaction_date)='$bulan'";
}

if (!empty($tahun)) {
    $where .= " AND YEAR(t.transaction_date)='$tahun'";
}

if (!empty($search)) {
    $where .= " AND (t.description LIKE '%$search%' OR c.category_name LIKE '%$search%')";
}

if (!empty($kategori)) {
    $where .= " AND c.category_name LIKE '%$kategori%'";
}

$query = mysqli_query($conn,
    "SELECT t.*, c.category_name
     FROM transactions t
     JOIN categories c ON t.category_id = c.id
     $where
     ORDER BY t.transaction_date DESC"
);

# TOTAL PEMASUKAN
$pemasukan = mysqli_query($conn,
    "SELECT SUM(amount) as total
     FROM transactions
     WHERE user_id='$user_id'
     AND type='income'"
);

$total_pemasukan = mysqli_fetch_assoc($pemasukan)['total'] ?? 0;

# TOTAL PENGELUARAN
$pengeluaran = mysqli_query($conn,
    "SELECT SUM(amount) as total
     FROM transactions
     WHERE user_id='$user_id'
     AND type='expense'"
);

$total_pengeluaran = mysqli_fetch_assoc($pengeluaran)['total'] ?? 0;

$saldo = $total_pemasukan - $total_pengeluaran;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan - E-Finance</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { 
            background: #f8fafc; 
            color: #334155;
            font-family: system-ui, -apple-system, sans-serif;
            overflow-x: hidden;
        }
        
        /* Tema Warna Gelap Kebiruan Menyesuaikan Halaman Sebelumnya */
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
        .sidebar-brand span { color: #38bdf8; }
        
        /* Box Pengguna / Profil */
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

        /* Navigasi Link Menu */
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
        /* Penanda Menu Aktif (Laporan Keuangan) */
        .sidebar .nav-link.text-warning {
            color: #fbbf24 !important; 
            background: rgba(251, 191, 36, 0.08);
        }
        .sidebar .nav-link.text-danger:hover { background: rgba(239, 68, 68, 0.1); }

        /* Ruang Konten Utama */
        .content-mobile { 
            margin-left: 260px;
            width: calc(100% - 260px);
        }

        /* Tombol Burger Menu Khusus HP */
        .mobile-menu-btn {
            display: none;
        }

        /* Desain Kartu Bersih Elegan */
        .card { 
            border: none; 
            border-radius: 14px; 
            background-color: #ffffff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            overflow: hidden;
        }
        .card-header-clean {
            padding: 20px 24px;
            background: transparent;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 600;
            font-size: 16px;
            color: #1e293b;
        }

        /* Formulir Filter */
        .form-control, .form-select { padding: 10px 14px; border-color: #cbd5e1; border-radius: 8px; color: #334155; font-size: 14px; }
        .form-control:focus, .form-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }

        /* Desain Tabel Premium */
        .table th { background-color: #0b1329; color: #ffffff; font-weight: 500; padding: 14px 20px; font-size: 14px; border: none; }
        .table td { padding: 16px 20px; vertical-align: middle; color: #334155; border-bottom: 1px solid #f1f5f9; border-top: none; }
        .table-striped tbody tr:nth-of-type(odd) { background-color: #fafafa; }

        /* Pengaturan Khusus Tampilan Layar HP (Mobile) */
        @media (max-width: 768px) {
            .sidebar { left: -260px; }
            .sidebar.show { left: 0; }
            .content-mobile { margin-left: 0; width: 100%; padding-top: 70px !important; }
            .mobile-menu-btn {
                display: block; position: fixed; top: 15px; left: 15px; z-index: 9999; box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            }
            .btn-action-mobile { width: 100%; margin-bottom: 10px; }
            .table { min-width: 800px; }
        }

        .offcanvas { background: #0b1329 !important; color: white !important; }
        .offcanvas .nav-link { color: #94a3b8 !important; padding: 12px; border-radius: 8px; }
        .offcanvas .nav-link:hover { background: rgba(255,255,255,0.04); color: #fff !important; }
        .offcanvas .nav-link.text-warning { color: #fbbf24 !important; background: rgba(251, 191, 36, 0.08); }
    </style>
</head>

<body>

<button id="menuBtn" class="btn btn-light border mobile-menu-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu">
    ☰ Menu
</button>

<div class="offcanvas offcanvas-start" tabindex="-1" id="mobileMenu">
    <div class="offcanvas-header border-bottom border-secondary border-opacity-25">
        <h5 class="offcanvas-title fw-bold text-white">E-Finance<span>.</span></h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        <div class="user-profile-box mx-0">
            <span class="label-role">PENGGUNA SISTEM</span>
            <div class="user-name"><?= htmlspecialchars($name); ?></div>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item mb-1"><a href="dashboard.php" class="nav-link text-white">🏠 Dashboard</a></li>
            <li class="nav-item mb-1"><a href="transaksi.php" class="nav-link text-white">💰 Transaksi</a></li>
            <li class="nav-item mb-1"><a href="kategori.php" class="nav-link text-white">📂 Kategori</a></li>
            <li class="nav-item mb-1"><a href="budget.php" class="nav-link text-white">📊 Budget Bulanan</a></li>
            <li class="nav-item mb-1"><a href="tabungan.php" class="nav-link text-white">🎯 Target Tabungan</a></li>
            <li class="nav-item mb-1"><a href="laporan.php" class="nav-link text-warning">📑 Laporan</a></li>
            <li class="nav-item mb-1 mt-3"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>
</div>

<div class="d-flex">

    <div class="sidebar p-3 d-none d-md-block">
        <div class="sidebar-brand text-center py-4 m-0">E-Finance<span>.</span></div>
        
        <div class="user-profile-box">
            <span class="label-role">PENGGUNA SISTEM</span>
            <div class="user-name"><?= htmlspecialchars($name); ?></div>
        </div>

        <ul class="nav flex-column">
            <li class="nav-item mb-1"><a href="dashboard.php" class="nav-link text-white">🏠 Dashboard</a></li>
            <li class="nav-item mb-1"><a href="transaksi.php" class="nav-link text-white">💰 Transaksi</a></li>
            <li class="nav-item mb-1"><a href="kategori.php" class="nav-link text-white">📂 Kategori</a></li>
            <li class="nav-item mb-1"><a href="budget.php" class="nav-link text-white">📊 Budget Bulanan</a></li>
            <li class="nav-item mb-1"><a href="tabungan.php" class="nav-link text-white">🎯 Target Tabungan</a></li>
            <li class="nav-item mb-1"><a href="laporan.php" class="nav-link text-warning">📑 Laporan</a></li>
            <li class="nav-item mb-1 mt-4"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="p-4 content-mobile">

        <div class="mb-4">
            <h2 class="m-0 fw-bold text-dark" style="letter-spacing: -0.5px;">Laporan Ringkasan Keuangan</h2>
            <p class="text-secondary small m-0">Saring data, pantau pergerakan arus kas, dan unduh dokumen laporan resmi</p>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-body p-4">
                <form method="GET" class="row g-2">
                    <div class="col-6 col-md-2">
                        <select name="bulan" class="form-select">
                            <option value="">Pilih Bulan</option>
                            <?php for($i=1;$i<=12;$i++): ?>
                                <option value="<?= $i; ?>" <?= ($bulan==$i?'selected':''); ?>>
                                    <?= date('F', mktime(0, 0, 0, $i, 10)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="col-6 col-md-2">
                        <input type="number" name="tahun" value="<?= $tahun; ?>" class="form-control" placeholder="Tahun (Ex: 2026)">
                    </div>

                    <div class="col-12 col-md-3">
                        <input type="text" name="kategori" value="<?= $kategori; ?>" class="form-control" placeholder="Ketik nama kategori...">
                    </div>

                    <div class="col-12 col-md-3">
                        <input type="text" name="search" value="<?= $search; ?>" class="form-control" placeholder="Cari deskripsi keterangan...">
                    </div>

                    <div class="col-12 col-md-2">
                        <button class="btn btn-primary w-100 fw-medium" style="border-radius: 8px;">Terapkan Filter</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="laporan.php" class="btn btn-light text-secondary border fw-medium px-3" style="border-radius:8px;">🔄 Reset Filter</a>
            <a href="export_pdf.php?bulan=<?= $bulan; ?>&tahun=<?= $tahun; ?>" class="btn btn-outline-danger fw-medium px-3" style="border-radius:8px;">📕 Cetak PDF</a>
            <a href="export_excel.php?bulan=<?= $bulan; ?>&tahun=<?= $tahun; ?>" class="btn btn-outline-success fw-medium px-3" style="border-radius:8px;">📗 Cetak Excel</a>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm text-white" style="background: #10b981;">
                    <div class="card-body p-4">
                        <small class="text-white text-opacity-75 d-block mb-1 text-uppercase fw-bold tracking-wider" style="font-size:11px;">Total Pemasukan</small>
                        <h3 class="mb-0 fw-bold">Rp <?= number_format($total_pemasukan,0,',','.'); ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm text-white" style="background: #ef4444;">
                    <div class="card-body p-4">
                        <small class="text-white text-opacity-75 d-block mb-1 text-uppercase fw-bold tracking-wider" style="font-size:11px;">Total Pengeluaran</small>
                        <h3 class="mb-0 fw-bold">Rp <?= number_format($total_pengeluaran,0,',','.'); ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-4">
                <div class="card border-0 shadow-sm text-white" style="background: #3b82f6;">
                    <div class="card-body p-4">
                        <small class="text-white text-opacity-75 d-block mb-1 text-uppercase fw-bold tracking-wider" style="font-size:11px;">Sisa Saldo Bersih</small>
                        <h3 class="mb-0 fw-bold">Rp <?= number_format($saldo,0,',','.'); ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <div class="card shadow-sm border-0">
            <div class="card-header-clean bg-white">📑 Rincian Alur Rekam Jejak Transaksi</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 60px;">No</th>
                                <th>Tanggal</th>
                                <th>Jenis Kas</th>
                                <th>Kategori</th>
                                <th>Nominal Anggaran</th>
                                <th>Keterangan Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $no = 1;
                            if(mysqli_num_rows($query) > 0):
                                while($row = mysqli_fetch_assoc($query)) :
                            ?>
                            <tr>
                                <td class="text-center text-muted fw-medium"><?= $no++; ?></td>
                                <td class="font-monospace text-secondary"><?= date('d M Y', strtotime($row['transaction_date'])); ?></td>
                                <td>
                                    <?= $row['type']=='income'
                                    ? '<span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 fw-medium">Pemasukan</span>'
                                    : '<span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 fw-medium">Pengeluaran</span>'; ?>
                                </td>
                                <td class="fw-medium text-dark"><?= htmlspecialchars($row['category_name']); ?></td>
                                <td class="fw-bold <?= $row['type']=='income' ? 'text-success' : 'text-danger'; ?>">
                                    <?= $row['type']=='income' ? '+' : '-'; ?> Rp <?= number_format($row['amount'],0,',','.'); ?>
                                </td>
                                <td class="text-muted small"><?= htmlspecialchars($row['description']); ?></td>
                            </tr>
                            <?php 
                                endwhile; 
                            else:
                            ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    🔍 Tidak ada riwayat data laporan keuangan yang ditemukan pada filter ini.
                                </td>
                            </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fungsi pemicu toggle menu offcanvas bootstrap di perangkat mobile
function toggleSidebar(){
    var myOffcanvas = document.getElementById('mobileMenu');
    var bsOffcanvas = new bootstrap.Offcanvas(myOffcanvas);
    bsOffcanvas.toggle();
}
document.getElementById('menuBtn').setAttribute('onclick', 'toggleSidebar()');
</script>
</body>
</html>