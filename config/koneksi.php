<?php

$conn = mysqli_connect(
    "localhost",
    "root",
    "",
    "keuangan"
);

if (!$conn) {
    die("Koneksi gagal");
}
?>