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
# TAMBAH TARGET
# =========================
if (isset($_POST['tambah'])) {
    $target_name = $_POST['target_name'];
    $target_amount = $_POST['target_amount'];
    $deadline = $_POST['deadline'];

    mysqli_query($conn,
        "INSERT INTO savings_targets
        (user_id, target_name, target_amount, deadline, current_amount)
        VALUES
        ('$user_id','$target_name','$target_amount','$deadline',0)"
    );

    echo "
    <script>
        alert('Target tabungan berhasil dibuat');
        window.location='tabungan.php';
    </script>
    ";
}

# =========================
# TAMBAH TABUNGAN
# =========================
if (isset($_POST['tambah_tabungan'])) {
    $id = $_POST['id'];
    $nominal = $_POST['nominal'];

    mysqli_query($conn,
        "UPDATE savings_targets
         SET current_amount = current_amount + '$nominal'
         WHERE id='$id'
         AND user_id='$user_id'"
    );

    echo "
    <script>
        alert('Tabungan berhasil ditambahkan');
        window.location='tabungan.php';
    </script>
    ";
}

# =========================
# HAPUS TARGET
# =========================
if (isset($_GET['hapus'])) {
    $id = $_GET['hapus'];

    mysqli_query($conn,
        "DELETE FROM savings_targets
         WHERE id='$id'
         AND user_id='$user_id'"
    );

    echo "
    <script>
        alert('Target berhasil dihapus');
        window.location='tabungan.php';
    </script>
    ";
}

# =========================
# DATA TARGET
# =========================
$data = mysqli_query($conn,
    "SELECT *
     FROM savings_targets
     WHERE user_id='$user_id'
     ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Target Tabungan - E-Finance</title>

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
        .sidebar-brand span {
            color: #38bdf8;
        }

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
        /* Penanda Menu Aktif (Target Tabungan) */
        .sidebar .nav-link.text-warning {
            color: #fbbf24 !important;
            background: rgba(251, 191, 36, 0.08);
        }
        .sidebar .nav-link.text-danger:hover {
            background: rgba(239, 68, 68, 0.1);
        }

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
        .card-custom {
            border: none;
            border-radius: 14px;
            background: #ffffff;
            box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02);
            overflow: hidden;
        }
        .card-header-clean {
            padding: 20px 24px;
            background: transparent;
            border-bottom: 1px solid #f1f5f9;
            font-weight: 600;
            font-size: 15px;
            color: #1e293b;
        }

        /* Formulir */
        .form-label { color: #475569; font-size: 14px; font-weight: 500; margin-bottom: 6px; }
        .form-control { padding: 10px 14px; border-color: #cbd5e1; border-radius: 8px; color: #334155; }
        .form-control:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }
        
        /* Input Group Kustomisasi */
        .input-group-text { background-color: #f1f5f9; border-color: #cbd5e1; color: #64748b; font-weight: 500; }

        /* Progress Bar Tipis Elegan */
        .progress { height: 12px; border-radius: 50px; background-color: #e2e8f0; }

        /* Pengaturan Khusus Tampilan Layar HP (Mobile) */
        @media (max-width: 768px) {
            .sidebar {
                left: -260px;
            }
            .sidebar.show {
                left: 0;
            }
            .content-mobile {
                margin-left: 0;
                width: 100%;
                padding-top: 70px !important;
            }
            .mobile-menu-btn {
                display: block;
                position: fixed;
                top: 15px;
                left: 15px;
                z-index: 9999;
                box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            }
            .btn-action-mobile {
                width: 100%;
            }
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
            <li class="nav-item mb-1"><a href="tabungan.php" class="nav-link text-warning">🎯 Target Tabungan</a></li>
            <li class="nav-item mb-1"><a href="laporan.php" class="nav-link text-white">📑 Laporan</a></li>
            <li class="nav-item mb-1 mt-3"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>
</div>

<div class="d-flex">

    <div id="sidebar" class="sidebar p-3 d-none d-md-block">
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
            <li class="nav-item mb-1"><a href="tabungan.php" class="nav-link text-warning">🎯 Target Tabungan</a></li>
            <li class="nav-item mb-1"><a href="laporan.php" class="nav-link text-white">📑 Laporan</a></li>
            <li class="nav-item mb-1 mt-4"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="p-4 content-mobile">

        <div class="mb-4">
            <h2 class="m-0 fw-bold text-dark" style="letter-spacing: -0.5px;">Target Anggaran Tabungan</h2>
            <p class="text-secondary small m-0">Rencanakan dan pantau pencapaian impian masa depan Anda</p>
        </div>

        <div class="card card-custom shadow-sm mb-4">
            <div class="card-header-clean bg-white">✨ Buat Rencana Target Baru</div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Nama Rencana / Impian</label>
                            <input type="text" name="target_name" class="form-control" placeholder="Contoh: Beli Laptop Baru" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Nominal Dana Dibutuhkan (Rp)</label>
                            <input type="number" name="target_amount" class="form-control" placeholder="Contoh: 8500000" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Batas Waktu Target (Deadline)</label>
                            <input type="date" name="deadline" class="form-control" required>
                        </div>
                    </div>
                    <div class="mt-4">
                        <button class="btn btn-primary btn-action-mobile px-4 fw-medium" name="tambah" style="border-radius: 8px;">Simpan Target Rencana</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="row">
            <?php while($row = mysqli_fetch_assoc($data)) :
                $current = $row['current_amount'];
                $target = $row['target_amount'];
                $persen = ($target > 0) ? ($current / $target) * 100 : 0;
                $sisa = $target - $current;
                $melebihi = ($current >= $target);
            ?>

            <div class="col-md-6 mb-4">
                <div class="card card-custom shadow-sm">
                    <div class="card-body p-4">

                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4 class="mb-0 text-truncate fw-bold text-dark" style="max-width: 75%; letter-spacing: -0.5px;">🎯 <?= htmlspecialchars($row['target_name']); ?></h4>
                            <a href="?hapus=<?= $row['id']; ?>" class="btn btn-light text-danger btn-sm border fw-medium px-3" style="border-radius:6px;" onclick="return confirm('Yakin ingin menghapus target tabungan ini?')">Hapus</a>
                        </div>

                        <div class="mb-3 d-flex align-items-center gap-2">
                            <span class="text-secondary small font-monospace">Batas Waktu:</span>
                            <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 py-1 px-2 fw-medium"><?= date('d M Y', strtotime($row['deadline'])); ?></span>
                        </div>

                        <div class="row g-2 mb-3 bg-light p-3 rounded-3 border">
                            <div class="col-6">
                                <span class="text-muted d-block small" style="font-size:12px;">Total Kebutuhan</span>
                                <span class="fw-bold text-dark">Rp <?= number_format($target,0,',','.'); ?></span>
                            </div>
                            <div class="col-6">
                                <span class="text-muted d-block small" style="font-size:12px;">Dana Terkumpul</span>
                                <span class="fw-bold text-success">Rp <?= number_format($current,0,',','.'); ?></span>
                            </div>
                        </div>

                        <?php if ($melebihi): ?>
                            <div class="alert alert-success py-3 px-3 border-0 text-success bg-success bg-opacity-10 mb-3 fw-medium" style="border-radius: 8px; font-size:14px;">
                                🎉 <strong>Selamat!</strong> Akumulasi celengan kamu sudah memenuhi atau melebihi ekspektasi target tabungan ini. Tetap konsisten! 💪
                            </div>
                        <?php else: ?>
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="text-muted small">Kekurangan Dana: <b class="text-danger font-monospace">Rp <?= number_format($sisa,0,',','.'); ?></b></span>
                                <span class="text-primary fw-bold small"><?= round($persen); ?>%</span>
                            </div>
                            <div class="progress mb-4">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: <?= min($persen, 100); ?>%;"></div>
                            </div>
                        <?php endif; ?>

                        <form method="POST">
                            <input type="hidden" name="id" value="<?= $row['id']; ?>">
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="nominal" class="form-control" placeholder="Masukkan nominal uang..." required>
                                <button class="btn btn-success fw-medium px-4" name="tambah_tabungan">Setor Uang</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <?php endwhile; ?>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Fungsi toggle pemicu sidebar khusus layar perangkat mobile
function toggleSidebar(){
    var myOffcanvas = document.getElementById('mobileMenu');
    var bsOffcanvas = new bootstrap.Offcanvas(myOffcanvas);
    bsOffcanvas.toggle();
}
// Hubungkan tombol burger asli ke fungsi offcanvas bootstrap
document.getElementById('menuBtn').setAttribute('onclick', 'toggleSidebar()');
</script>
</body>
</html>