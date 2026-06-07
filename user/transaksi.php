<?php
session_start();
include '../config/koneksi.php';

# =========================================================================
# 1. PROTEKSI HALAMAN (CEK LOGIN & ROLE USER)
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
# 2. PROSES TAMBAH TRANSAKSI
# =========================================================================
if (isset($_POST['tambah'])) {

    $type = mysqli_real_escape_string($conn, $_POST['type']);
    $category_id = mysqli_real_escape_string($conn, $_POST['category_id']);
    $amount = (int)mysqli_real_escape_string($conn, $_POST['amount']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $date = mysqli_real_escape_string($conn, $_POST['transaction_date']);

    # VALIDASI INPUT KOSONG
    if (empty($type) || empty($category_id) || empty($amount) || empty($date)) {
        echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'warning', title: 'Data Belum Lengkap', text: 'Semua kolom data wajib kamu isi!', confirmButtonText: 'Mengerti', confirmButtonColor: '#3b82f6'}).then(() => { window.location='transaksi.php'; });</script></body></html>";
        exit;
    }

    # VALIDASI NOMINAL MINIMAL
    if ($amount <= 0) {
        echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'warning', title: 'Nominal Tidak Valid', text: 'Jumlah uang harus lebih besar dari Rp 0 ya!', confirmButtonText: 'Coba Lagi', confirmButtonColor: '#3b82f6'}).then(() => { window.location='transaksi.php'; });</script></body></html>";
        exit;
    }

    # LOGIKA KHUSUS JIKA JENIS TRANSAKSI ADALAH PENGELUARAN (EXPENSE)
    if ($type == 'expense') {
        
        # -----------------------------------------------------------------
        # A. VALIDASI SISA SALDO KESELURUHAN (Dompet tidak boleh minus)
        # -----------------------------------------------------------------
        $query_pemasukan = mysqli_query($conn, "SELECT SUM(amount) AS total_masuk FROM transactions WHERE user_id = '$user_id' AND type = 'income'");
        $data_pemasukan = mysqli_fetch_assoc($query_pemasukan);
        $total_masuk = $data_pemasukan['total_masuk'] ?? 0;

        $query_pengeluaran = mysqli_query($conn, "SELECT SUM(amount) AS total_keluar FROM transactions WHERE user_id = '$user_id' AND type = 'expense'");
        $data_pengeluaran = mysqli_fetch_assoc($query_pengeluaran);
        $total_keluar = $data_pengeluaran['total_keluar'] ?? 0;

        $sisa_saldo_saat_ini = $total_masuk - $total_keluar;

        if ($amount > $sisa_saldo_saat_ini) {
            echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'error', title: 'Saldo Tidak Cukup!', text: 'Transaksi ditolak karena sisa saldo dompet kamu tidak mencukupi. Saldo aktif saat ini: Rp " . number_format($sisa_saldo_saat_ini, 0, ',', '.') . "', confirmButtonText: 'Perbaiki', confirmButtonColor: '#ef4444'}).then(() => { window.location='transaksi.php'; });</script></body></html>";
            exit;
        }

        # -----------------------------------------------------------------
        # B. VALIDASI LIMIT ANGGARAN BULANAN
        # -----------------------------------------------------------------
        $format_bulan_input = date('Y-m', strtotime($date)); 
        $bulan_angka = date('m', strtotime($date));
        $tahun_angka = date('Y', strtotime($date));

        // Ambil data budget yang sesuai user_id, category_id, dan bulan berjalan
        $query_budget = mysqli_query($conn, "SELECT budget_amount FROM budgets WHERE user_id = '$user_id' AND category_id = '$category_id' AND budget_month = '$format_bulan_input' LIMIT 1");
        
        if (mysqli_num_rows($query_budget) > 0) {
            $data_budget = mysqli_fetch_assoc($query_budget);
            $limit_anggaran = (float)$data_budget['budget_amount'];

            // Hitung total pengeluaran riil kategori ini di bulan berjalan khusus untuk user terkait
            $query_terpakai = mysqli_query($conn, "SELECT SUM(amount) AS total_terpakai FROM transactions WHERE user_id = '$user_id' AND category_id = '$category_id' AND type = 'expense' AND MONTH(transaction_date) = '$bulan_angka' AND YEAR(transaction_date) = '$tahun_angka'");
            $data_terpakai = mysqli_fetch_assoc($query_terpakai);
            $total_terpakai = $data_terpakai['total_terpakai'] ?? 0;

            $total_prediksi = $total_terpakai + $amount;

            // Jika pengeluaran baru mengakibatkan anggaran over-limit
            if ($total_prediksi > $limit_anggaran) {
                $sisa_budget_tersisa = $limit_anggaran - $total_terpakai;
                if ($sisa_budget_tersisa < 0) { $sisa_budget_tersisa = 0; }

                echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'error', title: 'Transaksi Ditolak!', text: 'Pengeluaran ini melebihi limit dana bulanan. Batas Limit Anda: Rp " . number_format($limit_anggaran, 0, ',', '.') . ", Terpakai: Rp " . number_format($total_terpakai, 0, ',', '.') . ", Sisa Kuota Kategori: Rp " . number_format($sisa_budget_tersisa, 0, ',', '.') . ".', confirmButtonText: 'Perbaiki Anggaran', confirmButtonColor: '#ef4444'}).then(() => { window.location='transaksi.php'; });</script></body></html>";
                exit;
            }
        } else {
            # JIKA BELUM ADA ANGGARAN SAMA SEKALI UNTUK BULAN DAN KATEGORI INI
            echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'error', title: 'Anggaran Belum Diatur!', text: 'Kamu belum menentukan limit anggaran bulanan untuk kategori ini di bulan " . date('F Y', strtotime($date)) . ". Silakan atur kuota dana terlebih dahulu.', confirmButtonText: 'Atur Anggaran', confirmButtonColor: '#f59e0b'}).then(() => { window.location='budget.php'; });</script></body></html>";
            exit;
        }
    }

    # SIMPAN DATA KE DATABASE JIKA LOLOS SEMUA VALIDASI
    mysqli_query($conn, "INSERT INTO transactions (user_id, type, category_id, amount, description, transaction_date) VALUES ('$user_id', '$type', '$category_id', '$amount', '$description', '$date')");

    echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'success', title: 'Berhasil!', text: 'Transaksi kamu sudah berhasil disimpan.', confirmButtonText: 'Mantap', confirmButtonColor: '#10b981'}).then(() => { window.location='transaksi.php'; });</script></body></html>";
    exit;
}

# =========================================================================
# 3. PROSES HAPUS TRANSAKSI
# =========================================================================
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    mysqli_query($conn, "DELETE FROM transactions WHERE id='$id' AND user_id='$user_id'");
    echo "<!DOCTYPE html><html><head><script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script></head><body><script>Swal.fire({icon: 'success', title: 'Terhapus!', text: 'Data transaksi berhasil dihapus dari sistem.', confirmButtonText: 'Oke', confirmButtonColor: '#3b82f6'}).then(() => { window.location='transaksi.php'; });</script></body></html>";
    exit;
}

# AMBIL DATA TRANSAKSI KHUSUS USER YANG SEDANG LOGIN UNTUK DITAMPILKAN DI TABEL
$data = mysqli_query($conn, "SELECT transactions.*, categories.category_name FROM transactions JOIN categories ON transactions.category_id = categories.id WHERE transactions.user_id='$user_id' ORDER BY transactions.id DESC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Keuangan - E-Finance</title>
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
        .form-control, .form-select { padding: 10px 14px; border-color: #cbd5e1; border-radius: 8px; color: #334155; }
        .form-control:focus, .form-select:focus { border-color: #3b82f6; box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15); }
        .table th { background-color: #0b1329; color: #ffffff; font-weight: 500; padding: 14px 20px; font-size: 14px; }
        .table td { padding: 16px 20px; vertical-align: middle; color: #334155; border-bottom: 1px solid #f1f5f9; }
        .badge-income { background-color: #d1fae5; color: #065f46; padding: 6px 12px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block; }
        .badge-expense { background-color: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 6px; font-weight: 500; font-size: 13px; display: inline-block; }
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
            <li class="nav-item mb-1"><a href="transaksi.php" class="nav-link text-warning">💰 Transaksi</a></li>
            <li class="nav-item mb-1"><a href="kategori.php" class="nav-link">📂 Kategori</a></li>
            <li class="nav-item mb-1"><a href="budget.php" class="nav-link">📊 Budget Bulanan</a></li>
            <li class="nav-item mb-1 mt-5"><a href="../logout.php" class="nav-link text-danger">🚪 Keluar Sistem</a></li>
        </ul>
    </div>

    <div class="content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="m-0 fw-bold text-dark" style="letter-spacing: -0.5px;">Pencatatan Transaksi</h2>
        </div>

        <div class="card mb-4">
            <div class="card-header-clean">Tambah Transaksi Baru</div>
            <div class="card-body p-4">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Jenis Transaksi</label>
                            <select name="type" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="income">Pemasukan</option>
                                <option value="expense">Pengeluaran</option>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Kategori</label>
                            <select name="category_id" class="form-select" required>
                                <option value="">-- Pilih Kategori --</option>
                                <?php
                                $kategori = mysqli_query($conn, "SELECT * FROM categories WHERE user_id='$user_id' OR user_id IS NULL OR user_id = '0' OR user_id = '' ORDER BY category_name ASC");
                                while($k = mysqli_fetch_assoc($kategori)) {
                                    echo "<option value='".$k['id']."'>".htmlspecialchars($k['category_name'])."</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Nominal Uang (Rp)</label>
                            <input type="number" name="amount" class="form-control" placeholder="Contoh: 50000" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="transaction_date" value="<?= date('Y-m-d'); ?>" class="form-control" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Keterangan Catatan</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="Catatan opsional transaksi..."></textarea>
                    </div>
                    <button type="submit" name="tambah" class="btn btn-primary px-4 fw-medium" style="border-radius:8px;">Simpan Transaksi</button>
                </form>
            </div>
        </div>

        <div class="card" style="overflow: hidden;">
            <div class="card-header-clean bg-white">Riwayat Riil Transaksi</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped align-middle m-0">
                        <thead>
                            <tr>
                                <th class="text-center" width="70">No</th>
                                <th>Jenis</th>
                                <th>Kategori</th>
                                <th>Nominal</th>
                                <th>Tanggal</th>
                                <th>Keterangan</th>
                                <th class="text-center" width="100">Aksi</th>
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
                                    <td>
                                        <?php if($row['type'] == 'income'): ?>
                                            <span class="badge-income">Pemasukan</span>
                                        <?php else: ?>
                                            <span class="badge-expense">Pengeluaran</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fw-medium text-dark"><?= htmlspecialchars($row['category_name']); ?></td>
                                    <td class="fw-bold text-dark">Rp <?= number_format($row['amount'],0,',','.'); ?></td>
                                    <td class="text-secondary"><?= date('d-m-Y', strtotime($row['transaction_date'])); ?></td>
                                    <td class="text-secondary"><?= htmlspecialchars($row['description']); ?></td>
                                    <td class="text-center">
                                        <a class="btn btn-sm btn-danger px-2" style="border-radius:6px;" href="?hapus=<?= $row['id']; ?>" onclick="return confirm('Apakah Anda yakin ingin menghapus data transaksi ini?')">🗑️ Hapus</a>
                                    </td>
                                </tr>
                            <?php 
                            endwhile; 
                        } else {
                            echo "<tr><td colspan='7' class='text-center text-muted py-4'>Belum ada riwayat data transaksi untuk user ini.</td></tr>";
                        }
                        ?>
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