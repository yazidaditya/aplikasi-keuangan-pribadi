<?php
include 'config/koneksi.php';

if (isset($_POST['register'])) {

    $name     = htmlspecialchars($_POST['name']);
    $email    = htmlspecialchars($_POST['email']);
    
    // 1. Ambil password mentah terlebih dahulu untuk dihitung karakternya
    $password_raw = $_POST['password'];

    // 2. Cek apakah password kurang dari 5 karakter
    if (strlen($password_raw) < 5) {
        echo "
        <script>
            alert('Pendaftaran Gagal! Password harus minimal 5 karakter.');
            window.history.back();
        </script>
        ";
        exit; // Hentikan script agar tidak melanjutkan proses insert ke database
    }

    // 3. Jika lolos 5 karakter, baru enkripsi menggunakan MD5
    $password = md5($password_raw);

    // Cek email sudah ada atau belum
    $cek = mysqli_query($conn,
        "SELECT * FROM users WHERE email='$email'"
    );

    if (mysqli_num_rows($cek) > 0) {

        echo "
        <script>
            alert('Email sudah digunakan!');
            window.location='register.php';
        </script>
        ";

    } else {

        $simpan = mysqli_query($conn,
            "INSERT INTO users(name,email,password,role)
             VALUES('$name','$email','$password','user')"
        );

        if ($simpan) {

            echo "
            <script>
                alert('Register berhasil!');
                window.location='login.php';
            </script>
            ";

        } else {

            echo "
            <script>
                alert('Register gagal!');
            </script>
            ";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register User</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background-color: #212529;
        }
        .card-register {
            border: none;
            border-radius: 15px;
        }
    </style>
</head>

<body>

<div class="container mt-5">
    <div class="card col-12 col-md-5 mx-auto shadow-lg card-register">
        <div class="card-body p-4">

            <h2 class="text-center mb-4 fw-bold">Register User</h2>

            <form method="POST">

                <div class="mb-3">
                    <label class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" required placeholder="Masukkan nama lengkap">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" required placeholder="name@example.com">
                </div>

                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input 
                        type="password" 
                        name="password" 
                        class="form-control" 
                        minlength="5" 
                        required 
                        placeholder="Masukkan password (minimal 5 karakter)">
                </div>

                <button type="submit" name="register" class="btn btn-primary w-100 py-2 fw-bold mt-2">
                    Register
                </button>

            </form>

            <div class="text-center mt-4">
                <span class="text-muted">Sudah punya akun?</span>
                <a href="login.php" class="text-decoration-none fw-bold">Login</a>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>