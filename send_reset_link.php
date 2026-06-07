<?php

include 'config/koneksi.php';

require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_POST['email'])) {
    die("Email tidak ditemukan.");
}

$email = mysqli_real_escape_string(
    $conn,
    trim($_POST['email'])
);

$cek = mysqli_query($conn, "
    SELECT *
    FROM users
    WHERE email = '$email'
");

if (mysqli_num_rows($cek) == 0) {

    echo "
    <script>
        alert('Email tidak terdaftar');
        window.location='forgot_password.php';
    </script>";
    exit;
}

$token = bin2hex(random_bytes(32));

$expired_at = date(
    'Y-m-d H:i:s',
    strtotime('+1 hour')
);

/* Hapus token lama */
mysqli_query($conn, "
    DELETE FROM password_resets
    WHERE email = '$email'
");

/* Simpan token baru */
mysqli_query($conn, "
    INSERT INTO password_resets (
        email,
        token,
        expired_at
    )
    VALUES (
        '$email',
        '$token',
        '$expired_at'
    )
");

/* Link reset password */
$link = "http://localhost:8000/reset_password.php?token=" . $token;

$mail = new PHPMailer(true);

try {

    $mail->isSMTP();
    $mail->Host = 'smtp.gmail.com';
    $mail->SMTPAuth = true;

    $mail->Username = 'gannputraa76@gmail.com';

    // App Password Gmail
    $mail->Password = 'gasncfjhtplekgto';

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom(
        'gannputraa76@gmail.com',
        'Finance App'
    );

    $mail->addAddress($email);

    $mail->isHTML(true);

    $mail->Subject = 'Reset Password';

    $mail->Body = "
    <h3>Reset Password</h3>

    <p>Halo,</p>

    <p>Klik tombol berikut untuk membuat password baru:</p>

    <p>
        <a href='$link'>
            Reset Password
        </a>
    </p>

    <p>Jika tombol tidak berfungsi, copy link berikut:</p>

    <p>$link</p>

    <p>Link berlaku selama 1 jam.</p>
    ";

    $mail->send();

    echo "
    <script>
        alert('Link reset password berhasil dikirim ke email');
        window.location='login.php';
    </script>";

} catch (Exception $e) {

    echo "
    <h3>Gagal Mengirim Email</h3>
    <p>" . $mail->ErrorInfo . "</p>
    ";
}