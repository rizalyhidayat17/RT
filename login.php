<?php
ob_start();
session_start();

require_once 'config/db.php';
if (function_exists('sirt_restore_session_from_cookie')) {
    sirt_restore_session_from_cookie();
}

if (isset($_SESSION['login'])) {
    header("Location: index.php");
    exit;
}

$error = "";

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password_input = md5($_POST['password']); 

    $query  = "SELECT * FROM users WHERE username = '$username' AND password = '$password_input' LIMIT 1";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) === 1) {
        $row = mysqli_fetch_assoc($result);
        
        // Simpan data ke Session + Signed Cookie (Vercel Serverless)
        $_SESSION['login']        = true;
        $_SESSION['user']         = $row['username'];
        $_SESSION['nama_lengkap'] = $row['nama_lengkap'] ?? 'Administrator';
        $_SESSION['role']         = $row['role'] ?? 'admin';

        if (function_exists('sirt_set_auth_cookie')) {
            sirt_set_auth_cookie($_SESSION['user'], $_SESSION['nama_lengkap'], $_SESSION['role']);
        }
        
        if (function_exists('catat_log')) {
            catat_log($conn, 'Login Berhasil', "Pengguna '{$row['username']}' ({$_SESSION['nama_lengkap']}) berhasil masuk ke sistem.", 'primary', 'Autentikasi', 'LOGIN', 'index.php');
        }
        
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau Password tidak cocok!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - SI-RT Dashboard</title>

    <!-- PWA (Progressive Web App) Manifest & Meta -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#1E3A8A">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="SI-RT UNEJ">
    <link rel="apple-touch-icon" href="assets/img/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="assets/img/icon-192.png">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/feather-icons"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F3F4F6; /* Background abu-abu lembut Laravel */
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            color: #111827;
        }
        .login-wrapper {
            width: 100%;
            max-width: 420px;
            padding: 20px;
        }
        .login-card {
            border-radius: 1rem; /* Sudut lebih membulat */
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
            background: #ffffff;
            padding: 40px 32px;
            border: 1px solid #E5E7EB;
        }
        .form-control {
            padding: 12px 16px;
            background-color: #ffffff;
            border-color: #D1D5DB;
            border-radius: 0.5rem;
            font-size: 0.875rem;
        }
        .form-control:focus {
            border-color: #6366F1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
        .input-group-text {
            background-color: #F9FAFB;
            border-color: #D1D5DB;
            color: #6B7280;
            border-top-left-radius: 0.5rem;
            border-bottom-left-radius: 0.5rem;
        }
        .btn-dark {
            background-color: #111827;
            border: none;
            padding: 12px;
            font-weight: 500;
            letter-spacing: 0.025em;
            border-radius: 0.5rem;
            transition: all 0.2s;
        }
        .btn-dark:hover {
            background-color: #374151;
        }
    </style>
</head>
<body>

    <div class="login-wrapper">
        <div class="login-card">
            
            <div class="text-center mb-4 pb-2">
                <img src="assets/img/unej.png" alt="Logo UNEJ" style="width: 75px; height: auto; margin-bottom: 16px;">
                <h4 class="fw-bold m-0" style="color: #111827; letter-spacing: -0.025em;">SI-RT Login</h4>
                <p class="mt-1 mb-0" style="color: #6B7280; font-size: 0.875rem;">Sistem Informasi Rumah Tangga</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger p-3 mb-4 small border-0 rounded-3 d-flex align-items-center" style="background-color: #FEF2F2; color: #991B1B;">
                    <i data-feather="alert-circle" style="width: 18px;" class="me-2"></i> <?= $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label fw-semibold" style="color: #374151; font-size: 0.875rem;">Username</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0">
                            <i data-feather="user" style="width: 18px;"></i>
                        </span>
                        <input type="text" name="username" class="form-control border-start-0 ps-0" placeholder="Masukkan username" required autofocus autocomplete="off">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold" style="color: #374151; font-size: 0.875rem;">Password</label>
                    <div class="input-group">
                        <span class="input-group-text border-end-0">
                            <i data-feather="lock" style="width: 18px;"></i>
                        </span>
                        <input type="password" name="password" class="form-control border-start-0 ps-0" placeholder="••••••••" required>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-dark w-100 mt-2">
                    Masuk ke Sistem
                </button>
            </form>
            
        </div>
        
        <div class="text-center mt-4">
            <p style="color: #9CA3AF; font-size: 0.75rem;">&copy; <?= date('Y'); ?> UPA TIK Universitas Jember</p>
        </div>
    </div>

    <script>
        feather.replace();

        // PWA Service Worker Registration
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                navigator.serviceWorker.register('sw.js')
                    .then(function(reg) {
                        console.log('[PWA] Service Worker terdaftar:', reg.scope);
                    })
                    .catch(function(err) {
                        console.warn('[PWA] Service Worker gagal:', err);
                    });
            });
        }
    </script>
</body>
</html>