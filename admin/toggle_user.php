<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit;
}

include '../config/koneksi.php';

$id = (int) $_GET['id'];

// Ambil status user
$query = mysqli_query($conn, "
    SELECT status
    FROM users
    WHERE id = $id
    AND role = 'user'
");

$user = mysqli_fetch_assoc($query);

if(!$user){
    header("Location: users.php");
    exit;
}

// Toggle status
$newStatus = ($user['status'] == 'active')
    ? 'inactive'
    : 'active';

mysqli_query($conn, "
    UPDATE users
    SET status = '$newStatus'
    WHERE id = $id
");

header("Location: users.php");
exit;