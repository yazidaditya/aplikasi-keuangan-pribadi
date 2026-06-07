<?php

include 'config/koneksi.php';

$token = $_POST['token'];

$password = $_POST['password'];

$data = mysqli_query($conn,"
    SELECT *
    FROM password_resets
    WHERE token='$token'
");

if(mysqli_num_rows($data) == 0){

    die("Token tidak valid");

}

$row = mysqli_fetch_assoc($data);

$email = $row['email'];

$newPassword = md5($password);

mysqli_query($conn,"
    UPDATE users
    SET password='$newPassword'
    WHERE email='$email'
");

mysqli_query($conn,"
    DELETE FROM password_resets
    WHERE token='$token'
");

echo "
<script>
alert('Password berhasil diperbarui');
window.location='login.php';
</script>
";