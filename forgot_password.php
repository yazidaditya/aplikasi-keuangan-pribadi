<?php
// Hubungkan ke database dan konfigurasi kamu
include 'config/koneksi.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Forgot Password - Finance App</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            /* Latar belakang abu-abu terang klasik standar web umum */
            background-color: #f8f9fa;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        }

        /* Desain Card Klasik Umum (Garis tegas, sudut halus) */
        .card-classic {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            background-color: #ffffff;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        }

        .card-header-classic {
            background-color: #f1f3f5;
            border-bottom: 1px solid #dee2e6;
            font-weight: 600;
            color: #495057;
            border-top-left-radius: 8px !important;
            border-top-right-radius: 8px !important;
        }

        /* Aturan Khusus Tampilan Layar HP / Mobile */
        @media (max-width: 768px) {
            .container-mobile {
                padding-left: 20px !important;
                padding-right: 20px !important;
                width: 100% !important;
            }
            .card-classic {
                width: 100% !important;
                max-width: 100% !important;
            }
            .card-header-classic {
                font-size: 18px !important;
                padding: 16px !important;
            }
            .card-body {
                padding: 30px 20px !important; /* Jarak padding dalam kotak di HP dibuat lega */
            }
            p.text-muted {
                font-size: 14px !important;
                line-height: 1.5;
            }
            label.form-label {
                font-size: 15px !important;
                font-weight: 500;
            }
            /* Input dibuat tebal & teks ketikan berukuran besar pas (16px+ mencegah auto-zoom iOS) */
            input.form-control {
                font-size: 16px !important; 
                padding: 14px !important;
                border-radius: 6px !important;
            }
            /* Tombol dibuat tebal dan tinggi agar mudah ditekan jempol */
            .btn-primary {
                font-size: 16px !important;
                padding: 14px !important;
                font-weight: 600 !important;
                border-radius: 6px !important;
            }
            .back-to-login {
                font-size: 15px !important;
            }
        }

        /* Aturan Tampilan Layar Laptop / PC */
        @media (min-width: 769px) {
            .card-header-classic {
                padding: 14px 20px;
            }
            .card-body {
                padding: 25px 30px;
            }
            input.form-control, .btn-primary {
                padding: 10px 12px;
            }
        }
    </style>
</head>
<body>

<div class="container container-mobile">
    <div class="row justify-content-center">
        
        <div class="col-12 col-md-5 col-lg-4">

            <div class="card card-classic">
                
                <div class="card-header card-header-classic">
                    Reset Password
                </div>

                <div class="card-body">
                    
                    <p class="text-muted small mb-4">
                        Masukkan alamat email Anda yang terdaftar di bawah ini. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi Anda.
                    </p>

                    <form action="send_reset_link.php" method="POST">

                        <div class="mb-4">
                            <label class="form-label text-dark small mb-2">Alamat E-Mail</label>
                            <input 
                                type="email" 
                                name="email" 
                                class="form-control" 
                                placeholder="nama@example.com"
                                autocomplete="email"
                                required>
                        </div>

                        <button type="submit" name="kirim_link" class="btn btn-primary w-100 mb-2">
                            Send Password Reset Link
                        </button>

                    </form>

                    <div class="text-center mt-4">
                        <a href="login.php" class="text-decoration-none small back-to-login">
                            Back to Login
                        </a>
                    </div>

                </div>
            </div>

        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>