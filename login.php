<?php
session_start();

// Jika sudah login, arahkan ke dashboard
if (isset($_SESSION['id_user'])) {
    header("Location: dashboard.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KantinKu</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 25px;
            background: linear-gradient(135deg, #172554, #1e40af, #312e81);
        }

        .login-container {
            width: 100%;
            max-width: 1050px;
            min-height: 550px;
            display: flex;
            background: #ffffff;
            border-radius: 25px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
        }

        /* Panel kiri */
        .welcome-panel {
            width: 50%;
            padding: 65px 50px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: white;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
        }

        .welcome-panel h1 {
            font-size: 43px;
            margin-bottom: 20px;
            font-weight: 750;
        }

        .welcome-panel h2 {
            font-size: 25px;
            margin-bottom: 15px;
        }

        .welcome-panel p {
            font-size: 15px;
            line-height: 1.8;
            color: #e0e7ff;
        }

        .welcome-icon {
            font-size: 55px;
            margin-bottom: 25px;
        }

        /* Panel kanan */
        .form-panel {
            width: 50%;
            padding: 65px 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-panel h2 {
            font-size: 32px;
            color: #172554;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #64748b;
            margin-bottom: 35px;
            font-size: 14px;
        }

        .form-group {
            margin-bottom: 22px;
        }

        .form-group label {
            display: block;
            margin-bottom: 9px;
            font-weight: 600;
            font-size: 14px;
            color: #334155;
        }

        .form-group input {
            width: 100%;
            padding: 15px;
            border: 1px solid #cbd5e1;
            border-radius: 11px;
            outline: none;
            font-size: 14px;
            transition: 0.3s;
        }

        .form-group input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }

        .btn-login {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 11px;
            background: linear-gradient(135deg, #2563eb, #7c3aed);
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(79, 70, 229, 0.3);
        }

        .footer {
            margin-top: 30px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .login-container {
                flex-direction: column;
            }

            .welcome-panel,
            .form-panel {
                width: 100%;
                padding: 40px 30px;
            }

            .welcome-panel h1 {
                font-size: 34px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <div class="welcome-panel">
        <div class="welcome-icon">🛒</div>

        <h1>KantinKu</h1>

        <h2>Kelola Kantin Lebih Mudah!</h2>

        <p>
            Selamat datang di aplikasi KantinKu.
            Masuk untuk mengelola data makanan, minuman,
            stok, dan aktivitas kantin dengan lebih mudah
            dan praktis.
        </p>
    </div>

    <div class="form-panel">

        <h2>Selamat Datang!</h2>
        <p class="subtitle">Silakan masuk ke akun kamu.</p>

        <form action="proses_login.php" method="POST">

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    placeholder="Masukkan username"
                    required
                    autocomplete="username"
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    placeholder="Masukkan password"
                    required
                    autocomplete="current-password"
                >
            </div>

            <button type="submit" name="login" class="btn-login">
                Masuk Sekarang →
            </button>

        </form>

        <div class="footer">
            © 2026 KantinKu. All Rights Reserved.
        </div>

    </div>

</div>

</body>
</html>