<?php
session_start();
include '../config/koneksi.php';

if (!isset($_SESSION['id'])) {
    die("Akses ditolak");
}

$user_id = $_SESSION['id'];
$user_name = $_SESSION['name'];

$bulan = $_GET['bulan'] ?? date('m');
$tahun = $_GET['tahun'] ?? date('Y');
$download = $_GET['download'] ?? '';

$bulan = (int)$bulan;
$tahun = (int)$tahun;

$data = mysqli_query(
    $conn,
    "SELECT t.*, c.category_name
     FROM transactions t
     JOIN categories c ON t.category_id = c.id
     WHERE t.user_id='$user_id'
     AND MONTH(t.transaction_date)='$bulan'
     AND YEAR(t.transaction_date)='$tahun'
     ORDER BY t.transaction_date DESC"
);

if ($download == "yes") {

    header("Content-Type: application/vnd.ms-excel");
    header("Content-Disposition: attachment; filename=Laporan-Keuangan-$bulan-$tahun.xls");
    header("Pragma: no-cache");
    header("Expires: 0");
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Laporan Excel</title>

<?php if($download != "yes"): ?>

<style>

body{
    font-family: Arial, sans-serif;
    background:#f4f6f9;
    padding:20px;
}

.card{
    background:#fff;
    padding:25px;
    border-radius:10px;
    box-shadow:0 0 15px rgba(0,0,0,0.1);
}

.btn{
    padding:10px 15px;
    border:none;
    border-radius:5px;
    color:white;
    text-decoration:none;
    cursor:pointer;
    display:inline-block;
}

.btn-primary{
    background:#0d6efd;
}

.btn-success{
    background:#198754;
}

table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}

table th{
    background:#198754;
    color:white;
}

table th,
table td{
    border:1px solid #ddd;
    padding:10px;
}

.info-table{
    width:auto;
    margin-top:20px;
}

.info-table td{
    border:none;
    padding:5px 10px;
}

</style>

<?php endif; ?>

</head>
<body>

<?php if($download != "yes"): ?>

<div class="card">

<!-- Tombol Kembali -->
<div style="margin-bottom:15px;">

    <a href="laporan.php" class="btn btn-primary">
        ← Kembali ke Laporan
    </a>

</div>

<h2>📊 Preview Laporan Excel</h2>

<form method="GET">

    <label><b>Bulan :</b></label>

    <select name="bulan">

        <?php for($i=1;$i<=12;$i++): ?>

        <option
            value="<?= $i ?>"
            <?= $bulan == $i ? 'selected' : '' ?>>

            <?= date('F', mktime(0,0,0,$i,1)) ?>

        </option>

        <?php endfor; ?>

    </select>

    &nbsp;&nbsp;

    <label><b>Tahun :</b></label>

    <select name="tahun">

        <?php for($t=2024;$t<=2035;$t++): ?>

        <option
            value="<?= $t ?>"
            <?= $tahun == $t ? 'selected' : '' ?>>

            <?= $t ?>

        </option>

        <?php endfor; ?>

    </select>

    &nbsp;&nbsp;

    <button class="btn btn-primary">
        Preview
    </button>

</form>

<br>

<a
    class="btn btn-success"
    href="export_excel.php?bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&download=yes">

    📥 Download Excel

</a>

<hr>

<?php endif; ?>

<?php

$total = 0;
$total_pemasukan = 0;
$total_pengeluaran = 0;

$rows = [];

while($row = mysqli_fetch_assoc($data)) {

    $rows[] = $row;

    $total += $row['amount'];

    if($row['type'] == 'income'){
        $total_pemasukan += $row['amount'];
    } else {
        $total_pengeluaran += $row['amount'];
    }
}

?>

<h2 align="center">
    LAPORAN KEUANGAN
</h2>

<table border="1">

<tr>

    <th>No</th>
    <th>Tanggal</th>
    <th>Kategori</th>
    <th>Jenis</th>
    <th>Nominal</th>

</tr>

<?php
$no = 1;

foreach($rows as $row):
?>

<tr>

    <td><?= $no++ ?></td>

    <td>
        <?= date('d-m-Y', strtotime($row['transaction_date'])) ?>
    </td>

    <td>
        <?= htmlspecialchars($row['category_name']) ?>
    </td>

    <td>
        <?= $row['type'] == 'income'
            ? 'Pemasukan'
            : 'Pengeluaran' ?>
    </td>

    <td>
        Rp <?= number_format($row['amount'],0,',','.') ?>
    </td>

</tr>

<?php endforeach; ?>

<tr>

    <td colspan="4">
        <b>TOTAL TRANSAKSI</b>
    </td>

    <td>
        <b>
            Rp <?= number_format($total,0,',','.') ?>
        </b>
    </td>

</tr>

</table>

<br><br>

<table class="info-table">

<tr>
    <td><b>Nama User</b></td>
    <td>: <?= htmlspecialchars($user_name) ?></td>
</tr>

<tr>
    <td><b>Periode</b></td>
    <td>: <?= date('F', mktime(0,0,0,$bulan,1)) ?> <?= $tahun ?></td>
</tr>

<tr>
    <td><b>Total Pemasukan</b></td>
    <td>: Rp <?= number_format($total_pemasukan,0,',','.') ?></td>
</tr>

<tr>
    <td><b>Total Pengeluaran</b></td>
    <td>: Rp <?= number_format($total_pengeluaran,0,',','.') ?></td>
</tr>

<tr>
    <td><b>Saldo Akhir</b></td>
    <td>: Rp <?= number_format($total_pemasukan - $total_pengeluaran,0,',','.') ?></td>
</tr>

</table>

<?php if($download != "yes"): ?>
</div>
<?php endif; ?>

</body>
</html>