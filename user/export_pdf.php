<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['id'])) {
    die("Akses ditolak");
}

$user_id = $_SESSION['id'];

# =========================
# FILTER
# =========================
$bulan = $_GET['bulan'] ?? '';
$tahun = $_GET['tahun'] ?? '';

if ($bulan === '' || $bulan === null) {
    $bulan = date('m');
}

if ($tahun === '' || $tahun === null) {
    $tahun = date('Y');
}

$bulan = (int)$bulan;
$tahun = (int)$tahun;

# =========================
# QUERY DATA
# =========================
$data = mysqli_query($conn,"
    SELECT t.*, c.category_name
    FROM transactions t
    JOIN categories c
        ON t.category_id = c.id
    WHERE t.user_id='$user_id'
    AND MONTH(t.transaction_date)='$bulan'
    AND YEAR(t.transaction_date)='$tahun'
    ORDER BY t.transaction_date DESC
");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>.</title>

<style>

body{
    font-family:Arial, sans-serif;
    padding:20px;
    color:#333;
}

h2{
    text-align:center;
    margin-bottom:20px;
}

.filter-box{
    margin-bottom:20px;
    padding:15px;
    background:#f5f5f5;
    border-radius:8px;
}

select,
button{
    padding:8px 12px;
    margin-right:5px;
}

button{
    cursor:pointer;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

table,
th,
td{
    border:1px solid #000;
}

th{
    background:#f2f2f2;
}

th,
td{
    padding:10px;
    text-align:left;
}

.total-row{
    background:#f9f9f9;
    font-weight:bold;
}

.btn-primary{
    background:#0d6efd;
    color:white;
    border:none;
}

.btn-success{
    background:#198754;
    color:white;
    border:none;
}

.periode{
    margin-bottom:15px;
}

.btn-back{
    display:inline-block;
    background:#0d6efd;
    color:white;
    padding:10px 15px;
    text-decoration:none;
    border-radius:8px;
    font-weight:bold;
}

@media print {

    .no-print{
        display:none !important;
    }

    body{
        margin:0;
        padding:20px;
    }

    h2{
        text-align:center;
        margin-bottom:10px;
    }

    table{
        width:100%;
    }

    th{
        background:#eaeaea !important;
        -webkit-print-color-adjust:exact;
        print-color-adjust:exact;
    }
}

</style>
</head>

<body>

<!-- Tombol Kembali -->
<div class="no-print" style="margin-bottom:15px;">

    <a href="laporan.php" class="btn-back">
        ← Kembali ke Laporan
    </a>

</div>

<h2>LAPORAN KEUANGAN</h2>

<!-- FILTER -->
<div class="filter-box no-print">

    <form method="GET">

        <label>Bulan :</label>

        <select name="bulan">

            <?php for($i=1;$i<=12;$i++): ?>

                <option
                    value="<?= $i; ?>"
                    <?= $bulan == $i ? 'selected' : ''; ?>>

                    <?= date('F', mktime(0,0,0,$i,1)); ?>

                </option>

            <?php endfor; ?>

        </select>

        <label>Tahun :</label>

        <select name="tahun">

            <?php for($t=2024;$t<=2035;$t++): ?>

                <option
                    value="<?= $t; ?>"
                    <?= $tahun == $t ? 'selected' : ''; ?>>

                    <?= $t; ?>

                </option>

            <?php endfor; ?>

        </select>

        <button
            type="submit"
            class="btn-primary">

            Tampilkan

        </button>

        <button
            type="button"
            class="btn-success"
            onclick="window.print()">

            Print / Save PDF

        </button>

    </form>

</div>

<!-- PERIODE -->
<div class="periode no-print">

    <strong>Periode:</strong>

    <?= date('F', mktime(0,0,0,$bulan,1)); ?>
    <?= $tahun; ?>

</div>

<table>

    <thead>

        <tr>

            <th width="20%">Tanggal</th>
            <th width="30%">Kategori</th>
            <th width="20%">Jenis</th>
            <th width="30%">Nominal</th>

        </tr>

    </thead>

    <tbody>

        <?php
        $total = 0;

        while($row = mysqli_fetch_assoc($data)) :

            $total += $row['amount'];
        ?>

        <tr>

            <td>
                <?= date('d-m-Y', strtotime($row['transaction_date'])); ?>
            </td>

            <td>
                <?= htmlspecialchars($row['category_name']); ?>
            </td>

            <td>

                <?= $row['type'] == 'income'
                    ? 'Pemasukan'
                    : 'Pengeluaran'; ?>

            </td>

            <td>

                Rp <?= number_format(
                    $row['amount'],
                    0,
                    ',',
                    '.'
                ); ?>

            </td>

        </tr>

        <?php endwhile; ?>

        <tr class="total-row">

            <td colspan="3">

                TOTAL

            </td>

            <td>

                Rp <?= number_format(
                    $total,
                    0,
                    ',',
                    '.'
                ); ?>

            </td>

        </tr>

    </tbody>

</table>

</body>
</html>