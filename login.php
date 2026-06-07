<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

include 'config/koneksi.php';
include 'includes/activity_helper.php';

if (isset($_POST['login'])) {

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = md5($_POST['password']);

    $query = mysqli_query(
        $conn,
        "SELECT * FROM users
         WHERE email='$email'
         AND password='$password'"
    );

    if (!$query) {
        die("Query Error : " . mysqli_error($conn));
    }

    $data = mysqli_fetch_assoc($query);

    if ($data) {

        // Cek akun nonaktif
        if (
            isset($data['status']) &&
            $data['status'] == 'inactive'
        ) {

            echo "
            <script>
                alert('Akun Anda dinonaktifkan oleh administrator');
                window.location='login.php';
            </script>
            ";
            exit;
        }

        // Session
        $_SESSION['id'] = $data['id'];
        $_SESSION['name'] = $data['name'];
        $_SESSION['role'] = $data['role'];

        // Simpan log aktivitas login
        logActivity(
            $conn,
            $data['id'],
            'Login'
        );

        // Redirect berdasarkan role
        if ($data['role'] == 'admin') {

            header("Location: admin/dashboard.php");
            exit;

        } else {

            header("Location: user/dashboard.php");
            exit;
        }

    } else {

        echo "
        <script>
            alert('Email atau Password salah!');
        </script>
        ";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Finance - Sistem Informasi Keuangan Modern</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body, html {
            height: 100%;
            font-family: 'Inter', sans-serif;
            margin: 0;
            overflow-x: hidden;
            background-color: #0b0f19;
        }

        /* HERO LAYOUT CONTAINER */
        .hero-section {
            height: 100vh;
            color: white;
            display: flex;
            align-items: center;
            position: relative;
            overflow: hidden;
        }

        /* CONTAINER SLIDESHOW SLIDE OTOMATIS */
        .bg-carousel {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            z-index: 1;
        }

        .carousel-inner, .carousel-item {
            height: 100%;
        }

        /* STYLING GAMBAR DI CAROUSEL */
        .carousel-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        /* OVERLAY GRADIENT MODERN BIAR TEKS TETAP JELAS DIBACA */
        .hero-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(11, 15, 25, 0.92) 0%, rgba(19, 26, 42, 0.85) 100%);
            z-index: 2;
        }

        /* BLOB GLOW DEKORASI BIAR LEBIH FUTURISTIK */
        .glow-blob {
            position: absolute;
            width: 400px;
            height: 400px;
            background: radial-gradient(circle, rgba(56, 189, 248, 0.15) 0%, rgba(0,0,0,0) 70%);
            top: 20%;
            left: -10%;
            z-index: 3;
            pointer-events: none;
        }

        /* NAVBAR ATAS KANAN */
        .custom-navbar {
            padding: 30px 60px;
            background: transparent;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            z-index: 10;
        }

        .navbar-brand {
            font-weight: 700;
            font-size: 1.7rem;
            color: #ffffff !important;
            letter-spacing: -0.5px;
            text-decoration: none;
        }
        
        .navbar-brand span {
            color: #38bdf8;
        }

        /* MENU NAVIGASI KANAN */
        .btn-nav-outline {
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.15);
            padding: 9px 24px;
            border-radius: 12px;
            font-weight: 500;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.02);
        }
        .btn-nav-outline:hover {
            background: rgba(255, 255, 255, 0.08);
            border-color: rgba(255, 255, 255, 0.5);
            color: #ffffff;
        }

        .btn-nav-solid {
            background: linear-gradient(135deg, #38bdf8 0%, #0284c7 100%);
            color: #0f172a;
            padding: 9px 24px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            text-decoration: none;
            transition: all 0.3s ease;
            box-shadow: 0 4px 20px rgba(56, 189, 248, 0.25);
        }
        .btn-nav-solid:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 25px rgba(56, 189, 248, 0.4);
            color: #0f172a;
        }

        /* TEXT LANDING PAGE UTAMA */
        .hero-content-wrapper {
            position: relative;
            z-index: 4; /* Di atas carousel dan overlay */
        }

        .hero-title {
            font-size: 4rem;
            font-weight: 800;
            line-height: 1.15;
            margin-bottom: 24px;
            letter-spacing: -1px;
            background: linear-gradient(180deg, #ffffff 0%, #cbd5e1 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .hero-subtitle {
            font-size: 1.25rem;
            color: #94a3b8;
            font-weight: 400;
            margin-bottom: 40px;
            max-width: 620px;
            line-height: 1.6;
        }

        .brand-badge {
            display: inline-flex;
            align-items: center;
            background: rgba(56, 189, 248, 0.06);
            border: 1px solid rgba(56, 189, 248, 0.2);
            padding: 8px 18px;
            border-radius: 12px;
            color: #38bdf8;
            font-size: 13px;
            font-weight: 600;
            letter-spacing: 0.5px;
            margin-bottom: 25px;
        }

        /* ULTRA MODERN MODAL LOGIN CONTAINER (GLASSMORPHISM) */
        .modal-content {
            background: rgba(15, 23, 42, 0.8) !important; 
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 24px;
            box-shadow: 0 30px 60px -15px rgba(0, 0, 0, 0.8);
        }

        .modal-header {
            border-bottom: none;
            padding: 45px 45px 10px 45px;
        }

        .modal-body {
            padding: 10px 45px 45px 45px;
        }

        .modal-title-custom {
            font-weight: 700;
            color: #ffffff;
            font-size: 30px;
            letter-spacing: -0.5px;
        }

        .form-label {
            font-size: 12px;
            font-weight: 600;
            color: #94a3b8;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }

        /* FIELD INPUT STYLING */
        .form-control {
            height: 52px;
            background: rgba(30, 41, 59, 0.5) !important;
            border: 1px solid rgba(255, 255, 255, 0.08) !important;
            border-radius: 12px;
            font-size: 14px;
            color: #ffffff !important;
            padding-left: 16px;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            background: rgba(30, 41, 59, 0.8) !important;
            border-color: #38bdf8 !important;
            box-shadow: 0 0 0 4px rgba(56, 189, 248, 0.15);
        }

        .form-control::placeholder {
            color: #475569;
        }

        /* TOMBOL LOGIN UTAMA */
        .btn-login {
            height: 52px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 15px;
            background: linear-gradient(135deg, #38bdf8 0%, #0284c7 100%);
            border: none;
            color: #0f172a;
            box-shadow: 0 4px 15px rgba(56, 189, 248, 0.2);
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, #7dd3fc 0%, #03a9f4 100%);
            color: #0f172a;
            transform: translateY(-1px);
            box-shadow: 0 6px 20px rgba(56, 189, 248, 0.3);
        }

        .footer-link {
            color: #38bdf8;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s ease;
        }
        .footer-link:hover {
            color: #7dd3fc;
            text-decoration: underline;
        }

        /* RESPONSIVE LAYAR HP */
        @media (max-width: 768px) {
            .custom-navbar {
                padding: 20px;
            }
            .hero-title {
                font-size: 2.6rem;
            }
            .hero-subtitle {
                font-size: 1.05rem;
            }
            .navbar-nav {
                background: #0f172a;
                padding: 25px;
                border-radius: 20px;
                margin-top: 15px;
                border: 1px solid rgba(255,255,255,0.08);
            }
        }
    </style>

</head>
<body>

<section class="hero-section">
    
    <div id="bgSlideshow" class="carousel slide carousel-fade bg-carousel" data-bs-ride="carousel" data-bs-interval="5000">
        <div class="carousel-inner">
            <div class="carousel-item active">
                <img src="https://images.unsplash.com/photo-1590283603385-17ffb3a7f29f?q=80&w=1920&auto=format&fit=crop" alt="Slide 1">
            </div>
            <div class="carousel-item">
                <img src="https://images.unsplash.com/photo-1551836022-d5d88e9218df?q=80&w=1920&auto=format&fit=crop" alt="Slide 2">
            </div>
            <div class="carousel-item">
                <img src="https://images.unsplash.com/photo-1460925895917-afdab827c52f?q=80&w=1920&auto=format&fit=crop" alt="Slide 3">
            </div>
        </div>
    </div>

    <div class="hero-overlay"></div>

    <div class="glow-blob"></div>

    <nav class="navbar navbar-expand-md custom-navbar">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">E-Finance<span>.</span></a>
            
            <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon" style="filter: invert(1);"></span>
            </button>
            
            <div class="collapse navbar-collapse justify-content-end" id="navbarNav">
                <ul class="navbar-nav align-items-center gap-3 mt-2 mt-md-0">
                    <li class="nav-item">
                        <a class="btn-nav-outline" href="register.php">Registrasi</a>
                    </li>
                    <li class="nav-item">
                        <a class="btn-nav-solid" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">Login Aplikasi</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container hero-content-wrapper">
        <div class="row">
            <div class="col-lg-8">
                <div class="brand-badge">
                    <span>✨ DIGITAL FINANCIAL HUB v2.0</span>
                </div>
                <h1 class="hero-title">Sistem Informasi <br>Manajemen Keuangan Terpadu.</h1>
                <p class="hero-subtitle">Pantau seluruh pencatatan transaksi masuk, pelacakan anggaran berkala, kendali operasional, serta log aktivitas akun sistem secara real-time dan transparan.</p>
                <div class="d-flex gap-3">
                    <button class="btn btn-nav-solid py-3 px-4 rounded-pill fw-bold" data-bs-toggle="modal" data-bs-target="#loginModal">Masuk ke Dashboard ➔</button>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="modal fade" id="loginModal" tabindex="-1" aria-labelledby="loginModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title-custom" id="loginModalLabel">E-Finance</h2>
                    <p style="color: #94a3b8 !important; font-size: 14px; margin: 0; font-weight: 400;">Silakan login untuk mengelola sistem data keuangan</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                
                <form method="POST">
                    
                    <div class="mb-3">
                        <label class="form-label">ALAMAT EMAIL</label>
                        <input
                            type="email"
                            name="email"
                            class="form-control"
                            placeholder="nama@email.com"
                            required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label">KATA SANDI</label>
                        <input
                            type="password"
                            name="password"
                            class="form-control"
                            placeholder="Masukkan kata sandi..."
                            required>
                    </div>

                    <button
                        type="submit"
                        name="login"
                        class="btn btn-primary btn-login w-100">
                        Login Sekarang
                    </button>

                </form>

                <div class="text-center mt-4">
                    <span style="color: #64748b; font-size: 14px;">Masalah Akses Akun?</span>
                    <a href="forgot_password.php" class="footer-link ms-1" style="font-size: 14px;">
                        Lupa Password?
                    </a>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>