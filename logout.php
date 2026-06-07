<?php

session_start();

include 'config/koneksi.php';
include 'includes/activity_helper.php';

if(isset($_SESSION['id'])){

    logActivity(
        $conn,
        $_SESSION['id'],
        'Logout'
    );
}

session_destroy();

header("Location: login.php");
exit;