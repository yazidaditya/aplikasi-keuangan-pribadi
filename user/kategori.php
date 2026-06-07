<?php
session_start();
include '../config/koneksi.php';

# =========================================================================
# 1. PROTECTIONS (CEK LOGIN & ROLE USER)
# =========================================================================
if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SESSION['role'] != 'user') {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['id'];

# =========================================================================
# OTOMATIS & DINAMIS: Mengambil nama akun yang sedang aktif login saat ini
# =========================================================================
$user_name = $_SESSION['nama'] ?? $_SESSION['username'] ?? $_SESSION['name'] ?? 'Pengguna';

# =========================================================================
# 2. PROSES TAMBAH KATEGORI
# =========================================================================
if (isset($_POST['tambah'])) {
    $category_name = mysqli_real_escape_string($conn, $_POST['category_name']);

    if (empty($category_name)) {
        echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'warning', title: 'Data Kosong', text: 'Nama kategori tidak boleh kosong!', confirmButtonText: 'Mengerti', confirmButtonColor: '#3b82f6'}).then(() => { window.location='kategori.php'; });</script></body></html>";
        exit;
    }

    // Cek apakah kategori dengan nama yang sama sudah ada untuk user ini
    $cek = mysqli_query($conn, "SELECT * FROM categories WHERE category_name='$category_name' AND user_id='$user_id'");
    if (mysqli_num_rows($cek) > 0) {
        echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'error', title: 'Gagal', text: 'Nama kategori ini sudah ada!', confirmButtonText: 'Coba Lagi', confirmButtonColor: '#ef4444'}).then(() => { window.location='kategori.php'; });</script></body></html>";
        exit;
    }

    mysqli_query($conn, "INSERT INTO categories (user_id, category_name) VALUES ('$user_id', '$category_name')");
    echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'success', title: 'Berhasil!', text: 'Kategori baru berhasil ditambahkan.', confirmButtonText: 'Oke', confirmButtonColor: '#10b981'}).then(() => { window.location='kategori.php'; });</script></body></html>";
    exit;
}

# =========================================================================
# 3. PROSES HAPUS KATEGORI
# =========================================================================
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM categories WHERE id='$id' AND user_id='$user_id'");
    echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'success', title: 'Terhapus!', text: 'Kategori berhasil dihapus.', confirmButtonText: 'Oke', confirmButtonColor: '#3b82f6'}).then(() => { window.location='kategori.php'; });</script></body></html>";
    exit;
}

# AMBIL DATA KATEGORI KHUSUS USER AKTIF ATAU KATEGORI GLOBAL
$data = mysqli_query($conn, "SELECT * FROM categories WHERE user_id='$user_id' OR user_id IS NULL OR user_id = '0' OR user_id = '' ORDER BY category_name ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - E-Finance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background: #f8fafc; color: #334155; font-family: system-ui, -apple-system, sans-serif; }
        .sidebar { width: 260px; min-height: 100vh; background-color: #0b1329; }
        .sidebar-brand { font-size: 24px; font-weight: 700; color: #ffffff; letter-spacing: -0.5px; text-align: center; padding: 24px 0; }
        .sidebar-brand span { color: #38bdf8; }
        .user-profile-box { background-color: rgba(255, 255, 255, 0.06); border-radius: 12px; padding: 12px 16px; margin: 0 10px 20px 10px; }
        .user-profile-box .label-role { font-size: 11px; text-transform: uppercase; color: #64748b; letter-spacing: 1px; display: block; margin-bottom: 2px; }
        .user-profile-box .user-name { font-size: 16px; font-weight: 600; color: #f8fafc; }
        .sidebar .nav-link { color: #94a3b8 !important; padding: 12px 20px; border-radius: 8px; margin: 4px 12px; font-weight: 500; transition: all 0.2s ease; text-decoration: none; display: block; }
        .sidebar .nav-link:hover { background: rgba(255, 255, 255, 0.04); color: #f1f5f9 !important; }
        .sidebar .nav-link.text-warning { color: #fbbf24 !important; background: rgba(251, 191, 36, 0.08); }
        .sidebar .nav-link.text-danger:hover { background: rgba(239, 68, 68, 0.1); }
        .content { flex: 1; padding: 30px; }
        .card { border: none; border-radius: 14px; background-color: #ffffff; box-shadow: 0 4px 18px rgba(0, 0, 0, 0.02); }
        .card-header-clean { padding: 20px 24px; background: transparent; border-bottom: 1px solid #f1f5f9; font-weight: 600; font-size: 16px; color: #1e293b; }
        .form-label { color: #475569; font-size: 14px; font-weight: 500; margin-bottom: 6px; }
        .form-control { padding: 10px 14px; border-color: #cbd5e1; border-radius: 8px; color: #334155; }
        .form-control:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }
        .table th { background-color: #0b1329; color: #ffffff; font-weight: 500; padding: 14px 20px; font-size: 14px; }
        .table td { padding: 16px 20px; vertical-align: middle; color: #334155; border-bottom: 1px solid #f1f5f9; }
    </style>
</head>
<body>

<div class="d-flex">
    <div class="sidebar p-3">
        <div class="sidebar-brand">E-Finance<span>.</span></div>
        <div class="user-profile-box">
            <span class="label-role">PENGGUNA SISTEM</span>
            <div class="user-name"><?= htmlspecialchars($user_name); ?></div>
        </div>
        <ul class="nav flex-column">
            <li class="nav-item mb-1"><a href="dashboard.php" class="nav-link">🏠 Dashboard</a></li>
            <li class="nav-item mb-1"><a href="transaksi.php" class="nav-link">💰 Transaksi</a></li>
            <li class="nav-item mb-1"><a href="kategori.php" class="nav-link text-warning">📂 Kategori</a></li>
            <li class="nav-item mb-1"><a href="budget.php" class="nav-link">📊 Budget Bulanan</a></li>
            <li class="nav-item mb-1 mt-5"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="m-0 fw-bold text-dark" style="letter-spacing: -0.5px;">Manajemen Kategori</h2>
        </div>

        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="card">
                    <div class="card-header-clean">Tambah Kategori</div>
                    <div class="card-body p-4">
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Nama Kategori</label>
                                <input type="text" name="category_name" class="form-control" placeholder="Contoh: Makanan, Gajian" required>
                            </div>
                            <button type="submit" name="tambah" class="btn btn-primary w-100 fw-medium" style="border-radius:8px;">Simpan Kategori</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8 mb-4">
                <div class="card" style="overflow: hidden;">
                    <div class="card-header-clean bg-white">Daftar Kategori Tersedia</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-striped align-middle m-0">
                                <thead>
                                    <tr>
                                        <th class="text-center" width="70">No</th>
                                        <th>Nama Kategori</th>
                                        <th class="text-center" width="120">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $no = 1;
                                if ($data && mysqli_num_rows($data) > 0) {
                                    while($row = mysqli_fetch_assoc($data)) :
                                    ?>
                                        <tr>
                                            <td class="text-center text-muted fw-medium"><?= $no++; ?></td>
                                            <td class="fw-bold text-dark"><?= htmlspecialchars($row['category_name']); ?></td>
                                            <td class="text-center">
                                                <?php if($row['user_id'] == $user_id): ?>
                                                    <a class="btn btn-sm btn-danger px-2" style="border-radius:6px;" href="?hapus=<?= $row['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus kategori ini?')">🗑️ Hapus</a>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Bawaan Sistem</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php 
                                    endwhile; 
                                } else {
                                    echo "<tr><td colspan='3' class='text-center text-muted py-4'>Belum ada data kategori.</td></tr>";
                                }
                                ?>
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
</body>
</html>