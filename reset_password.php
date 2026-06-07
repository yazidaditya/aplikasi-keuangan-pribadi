<?php

include 'config/koneksi.php';

$token = $_GET['token'];

$data = mysqli_query($conn,"
    SELECT *
    FROM password_resets
    WHERE token='$token'
");

if(mysqli_num_rows($data) == 0){

    die("Token tidak valid");

}

$row = mysqli_fetch_assoc($data);

if(strtotime($row['expired_at']) < time()){

    die("Link reset sudah kadaluarsa");

}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<div class="container mt-5">

    <div class="row justify-content-center">

        <div class="col-md-5">

            <div class="card">

                <div class="card-header">
                    Password Baru
                </div>

                <div class="card-body">

                    <form action="update_password.php" method="POST">

                        <input
                            type="hidden"
                            name="token"
                            value="<?= $token ?>">

                        <label>Password Baru</label>

                        <input
                            type="password"
                            name="password"
                            class="form-control mb-3"
                            required>

                        <button
                            class="btn btn-success">

                            Simpan Password

                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>

</body>
</html>