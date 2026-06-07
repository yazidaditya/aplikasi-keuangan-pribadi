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
# PROSES TAMBAH BUDGET
# =========================
if (isset($_POST['tambah_budget'])) {
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id']);
    $budget_amount = mysqli_real_escape_string($conn, $_POST['budget_amount']);
    $budget_month = mysqli_real_escape_string($conn, $_POST['budget_month']); // Format: YYYY-MM

    if (empty($category_id) || empty($budget_amount) || empty($budget_month)) {
        echo "
        <!DOCTYPE html>
        <html>
        <head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head>
        <body>
            <script>
                Swal.fire({
                    icon: 'warning',
                    title: 'Data Belum Lengkap',
                    text: 'Semua kolom wajib diisi!',
                    confirmButtonText: 'Mengerti',
                    confirmButtonColor: '#3b82f6'
                }).then(() => { window.location='budget.php'; });
            </script>
        </body>
        </html>
        ";
        exit;
    }

    // Insert budget baru
    mysqli_query($conn, "INSERT INTO budgets (user_id, category_id, budget_amount, budget_month) VALUES ('$user_id', '$category_id', '$budget_amount', '$budget_month')");

    echo "
    <!DOCTYPE html>
    <html>
    <head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: 'Target alokasi budget berhasil disimpan.',
                confirmButtonText: 'Mantap',
                confirmButtonColor: '#10b981'
            }).then(() => { window.location='budget.php'; });
        </script>
    </body>
    </html>
    ";
    exit;
}

# =========================
# PROSES HAPUS BUDGET
# =========================
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    mysqli_query($conn, "DELETE FROM budgets WHERE id='$id' AND user_id='$user_id'");

    echo "
    <!DOCTYPE html>
    <html>
    <head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head>
    <body>
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Terhapus!',
                text: 'Data budget berhasil dihapus.',
                confirmButtonText: 'Oke',
                confirmButtonColor: '#3b82f6'
            }).then(() => { window.location='budget.php'; });
        </script>
    </body>
    </html>
    ";
    exit;
}

# =========================
# QUERY AMBIL DATA BUDGET
# =========================
$data_budget = mysqli_query($conn, "
    SELECT budgets.*, categories.category_name 
    FROM budgets 
    JOIN categories ON budgets.category_id = categories.id 
    WHERE budgets.user_id='$user_id' 
    ORDER BY budgets.id DESC
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Bulanan - E-Finance</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        body { 
            background: #f8fafc; 
            color: #334155;
            font-family: system-ui, -apple-system, sans-serif;
        }
        
        /* Tema Warna Gelap Kebiruan Menyesuaikan Dashboard */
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
        /* Penanda Menu Aktif (Budget Bulanan) */
        .sidebar .nav-link.text-warning {
            color: #fbbf24 !important; 
            background: rgba(251, 191, 36, 0.08);
        }
        .sidebar .nav-link.text-danger:hover { background: rgba(239, 68, 68, 0.1); }

        /* Ruang Konten Utama */
        .content { 
            margin-left: 260px;
            width: calc(100% - 260px);
        }
        .menu-btn { display: none; }

        /* Desain Kartu Elegan */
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

        /* Formulir */
        .form-label { color: #475569; font-size: 14px; font-weight: 500; margin-bottom: 6px; }
        .form-control, .form-select { padding: 10px 14px; border-color: #cbd5e1; border-radius: 8px; color: #334155; }
        .form-control:focus, .form-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }

        /* Progress Bar Kustom */
        .progress { height: 10px; border-radius: 50px; background-color: #e2e8f0; }

        /* Desain Tabel */
        .table th { background-color: #0b1329; color: #ffffff; font-weight: 500; padding: 14px 20px; font-size: 14px; border: none; }
        .table td { padding: 16px 20px; vertical-align: middle; color: #334155; border-bottom: 1px solid #f1f5f9; }
        .table-striped tbody tr:nth-of-type(odd) { background-color: #fafafa; }

        .btn-action-trigger {
            background: #f1f5f9; border: none; color: #64748b; width: 32px; height: 32px; border-radius: 8px;
            display: inline-flex; align-items: center; justify-content: center;
        }
        .btn-action-trigger:hover { background: #e2e8f0; color: #1e293b; }

        @media (max-width: 768px) {
            .sidebar { left: -260px; }
            .sidebar.show { left: 0; }
            .content { margin-left: 0; width: 100%; padding-top: 70px !important; }
            .menu-btn { display: block; position: fixed; top: 15px; left: 15px; z-index: 9999; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
            .table-responsive table, .table-responsive thead, .table-responsive tbody, .table-responsive th, .table-responsive td, .table-responsive tr { display: block; }
            .table-responsive thead tr { position: absolute; top: -9999px; left: -9999px; }
            .table-responsive tr { border: 1px solid #e2e8f0; margin-bottom: 12px; border-radius: 10px; background: #fff; padding: 8px; }
            .table-responsive td { border: none; border-bottom: 1px solid #f1f5f9; position: relative; padding-left: 45% !important; text-align: right !important; }
            .table-responsive td:last-child { border-bottom: none; }
            .table-responsive td:before { position: absolute; top: 50%; transform: translateY(-50%); left: 15px; width: 40%; text-align: left; font-weight: 600; color: #64748b; content: attr(data-label); }
        }
        .dropdown-toggle::after { display: none; }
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
            <li class="nav-item mb-1"><a href="dashboard.php" class="nav-link text-white">🏠 Dashboard</a></li>
            <li class="nav-item mb-1"><a href="transaksi.php" class="nav-link text-white">💰 Transaksi</a></li>
            <li class="nav-item mb-1"><a href="kategori.php" class="nav-link text-white">📂 Kategori</a></li>
            <li class="nav-item mb-1"><a href="budget.php" class="nav-link text-warning">📊 Budget Bulanan</a></li>
            <li class="nav-item mb-1"><a href="tabungan.php" class="nav-link text-white">🎯 Target Tabungan</a></li>
            <li class="nav-item mb-1"><a href="laporan.php" class="nav-link text-white">📑 Laporan</a></li>
            <li class="nav-item mb-1 mt-4"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="content p-4">
        
        <button class="btn btn-light border menu-btn" onclick="toggleSidebar()">
            ☰ Menu
        </button>

        <div class="mb-4">
            <h2 class="m-0 fw-bold text-dark" style="letter-spacing: -0.5px;">Budget Anggaran Bulanan</h2>
            <p class="text-secondary small m-0">Batasi alokasi dana keluar agar pengeluaran terkendali</p>
        </div>

        <div class="row">
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-header-clean">Set Limit Anggaran</div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Pilih Kategori</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php
                                    $kategori = mysqli_query($conn, "SELECT * FROM categories WHERE user_id='$user_id' OR user_id IS NULL ORDER BY category_name ASC");
                                    while($k = mysqli_fetch_assoc($kategori)) :
                                    ?>
                                    <option value="<?= $k['id']; ?>"><?= htmlspecialchars($k['category_name']); ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Batas Maksimal Dana (Rp)</label>
                                <input type="number" name="budget_amount" class="form-control" placeholder="Contoh: 1500000" required>
                            </div>
                            <div class="mb-4">
                                <label class="form-label">Untuk Bulan & Tahun</label>
                                <input type="month" name="budget_month" value="<?= date('Y-m'); ?>" class="form-control" required>
                            </div>
                            <button type="submit" name="tambah_budget" class="btn btn-primary w-100 fw-medium" style="border-radius:8px;">Simpan Batas Anggaran</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-lg-8 mb-4">
                <div class="card">
                    <div class="card-header-clean bg-white">Status Penggunaan Anggaran</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" width="60">No</th>
                                        <th>Kategori</th>
                                        <th>Bulan</th>
                                        <th>Alokasi Limit</th>
                                        <th>Terpakai (Real-time)</th>
                                        <th class="text-center" width="80">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $no = 1;
                                while($row = mysqli_fetch_assoc($data_budget)) :
                                    
                                    // Hitung akumulasi pengeluaran real-time berdasarkan transaksi user di kategori & bulan terkait
                                    $query_terpakai = mysqli_query($conn, "
                                        SELECT SUM(amount) as total 
                                        FROM transactions 
                                        WHERE user_id='$user_id' 
                                        AND category_id='".$row['category_id']."' 
                                        AND type='expense' 
                                        AND DATE_FORMAT(transaction_date, '%Y-%m') = '".$row['budget_month']."'
                                    ");
                                    $res_terpakai = mysqli_fetch_assoc($query_terpakai);
                                    $terpakai = $res_terpakai['total'] ?? 0;

                                    // Hitung persentase bar
                                    $persen = 0;
                                    if ($row['budget_amount'] > 0) {
                                        $persen = ($terpakai / $row['budget_amount']) * 100;
                                    }
                                    
                                    // Beri warna bar dinamis berdasarkan pemakaian
                                    $bar_color = "bg-success";
                                    if ($persen >= 100) { $bar_color = "bg-danger"; }
                                    elseif ($persen >= 80) { $bar_color = "bg-warning"; }
                                ?>
                                    <tr>
                                        <td data-label="No:" class="text-md-center text-muted fw-medium"><?= $no++; ?></td>
                                        <td data-label="Kategori:">
                                            <span class="fw-bold text-dark d-block"><?= htmlspecialchars($row['category_name']); ?></span>
                                            <div class="d-flex align-items-center mt-1">
                                                <div class="progress w-100 me-2">
                                                    <div class="progress-bar <?= $bar_color; ?>" role="progressbar" style="width: <?= min($persen, 100); ?>%"></div>
                                                </div>
                                                <small class="text-muted fw-bold" style="font-size:11px;"><?= round($persen); ?>%</small>
                                            </div>
                                        </td>
                                        <td data-label="Bulan:" class="text-secondary font-monospace"><?= date('M Y', strtotime($row['budget_month'].'-01')); ?></td>
                                        <td data-label="Alokasi Limit:" class="fw-semibold text-dark">Rp <?= number_format($row['budget_amount'], 0, ',', '.'); ?></td>
                                        <td data-label="Terpakai:" class="fw-bold <?= $persen >= 100 ? 'text-danger' : 'text-primary'; ?>">
                                            Rp <?= number_format($terpakai, 0, ',', '.'); ?>
                                        </td>
                                        <td data-label="Aksi:" class="text-md-center">
                                            <div class="dropdown">
                                                <button class="btn-action-trigger" type="button" data-bs-toggle="dropdown">⋮</button>
                                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm">
                                                    <li>
                                                        <a class="dropdown-item text-danger py-2" href="?hapus=<?= $row['id']; ?>" onclick="return confirm('Hakin ingin menghapus settingan budget anggaran ini?')">🗑️ Hapus</a>
                                                    </li>
                                                </ul>
                                            </div>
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

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function toggleSidebar(){
    document.getElementById('sidebar').classList.toggle('show');
}
</script>
</body>
</html>