<?php
session_start();

// Opsional: hubungkan ke koneksi database Anda jika dibutuhkan
// require_once 'config/database.php';

$error = '';
$activeTab = (isset($_GET['tab']) && $_GET['tab'] === 'register') ? 'register' : 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mode = $_POST['mode'] ?? 'login';

    if ($mode === 'login') {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $error = 'Email dan password wajib diisi.';
        } else {
            // Contoh autentikasi (ganti dengan query database + password_verify)
            // $_SESSION['user_email'] = $email;
            // header('Location: index.php');
            // exit;
            $error = 'Silakan hubungkan logika autentikasi database Anda.';
        }
        $activeTab = 'login';
    } elseif ($mode === 'register') {
        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name === '' || $email === '' || $password === '') {
            $error = 'Semua field pendaftaran wajib diisi.';
        } else {
            // Contoh registrasi (ganti dengan INSERT + password_hash)
            $error = 'Silakan hubungkan logika pendaftaran database Anda.';
        }
        $activeTab = 'register';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Akun - Larissa Florist</title>
    <style>
        :root {
            --maroon: #7d1739;
            --maroon-hover: #64112d;
            --pink-bg: #f6dde4;
            --card-bg: #ffffff;
            --text-main: #222222;
            --text-muted: #777777;
            --input-bg: #e9eef7;
            --border: #ece6e8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: "Segoe UI", Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            background: var(--pink-bg);
            color: var(--text-main);
        }

        /* Navbar */
        .navbar-wrap {
            padding: 16px 32px;
        }

        .navbar {
            max-width: 1180px;
            margin: 0 auto;
            background: var(--card-bg);
            border-radius: 999px;
            padding: 10px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 18px rgba(125, 23, 57, 0.06);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text-main);
        }

        .brand-icon {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: var(--maroon);
            color: #fff;
            display: grid;
            place-items: center;
            font-size: 16px;
        }

        .brand-name {
            font-weight: 700;
            font-size: 14px;
            line-height: 1.2;
        }

        .brand-sub {
            font-size: 10px;
            color: var(--text-muted);
        }

        .nav-links {
            display: flex;
            gap: 24px;
            list-style: none;
        }

        .nav-links a {
            text-decoration: none;
            color: #333;
            font-size: 13px;
            font-weight: 500;
        }

        .nav-actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .btn-outline {
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            color: var(--maroon);
            border: 1px solid #e3cbd3;
            padding: 7px 16px;
            border-radius: 999px;
            background: #fff;
        }

        .btn-pill {
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            color: #fff;
            background: var(--maroon);
            padding: 8px 18px;
            border-radius: 999px;
        }

        /* Auth Card */
        .auth-container {
            display: flex;
            justify-content: center;
            padding: 36px 16px 60px;
        }

        .auth-card {
            width: 100%;
            max-width: 410px;
            background: var(--card-bg);
            border-radius: 14px;
            padding: 36px 32px 30px;
            box-shadow: 0 12px 32px rgba(125, 23, 57, 0.08);
        }

        .auth-title {
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .auth-subtitle {
            text-align: center;
            font-size: 12.5px;
            color: var(--text-muted);
            margin-bottom: 24px;
            line-height: 1.5;
        }

        /* Tabs */
        .tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            border-bottom: 1px solid var(--border);
            margin-bottom: 22px;
        }

        .tab-btn {
            background: none;
            border: none;
            padding: 10px 0;
            font-size: 13.5px;
            font-weight: 600;
            color: var(--text-muted);
            cursor: pointer;
            border-bottom: 2px solid transparent;
            margin-bottom: -1px;
        }

        .tab-btn.active {
            color: var(--text-main);
            border-bottom-color: var(--maroon);
        }

        .alert-error {
            background: #fdecef;
            color: #9b1c3b;
            border: 1px solid #f5c2cf;
            padding: 10px 12px;
            border-radius: 8px;
            font-size: 12.5px;
            margin-bottom: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            margin-bottom: 6px;
            color: #333;
        }

        .input-wrap {
            position: relative;
        }

        .form-control {
            width: 100%;
            height: 44px;
            border: 1px solid #dce3f0;
            border-radius: 8px;
            background: var(--input-bg);
            padding: 0 42px 0 14px;
            font-size: 13.5px;
            color: var(--text-main);
            outline: none;
        }

        .form-control:focus {
            border-color: var(--maroon);
            background: #f3f6fc;
        }

        .toggle-pass {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            cursor: pointer;
            color: #555;
            font-size: 15px;
        }

        .btn-submit {
            width: 100%;
            height: 44px;
            border: none;
            border-radius: 8px;
            background: var(--maroon);
            color: #fff;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 6px;
        }

        .btn-submit:hover {
            background: var(--maroon-hover);
        }

        .auth-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
        }

        .auth-footer a {
            color: var(--text-main);
            text-decoration: none;
        }

        .auth-footer .register-link {
            font-weight: 700;
            text-decoration: underline;
        }

        .footer-links {
            margin-top: 10px;
            display: flex;
            justify-content: center;
            gap: 10px;
            color: #888;
        }

        .hidden {
            display: none;
        }
    </style>
</head>
<body>

    <div class="navbar-wrap">
        <nav class="navbar">
            <a href="index.php" class="brand">
                <div class="brand-icon">&#10047;</div>
                <div>
                    <div class="brand-name">Larissa Florist</div>
                    <div class="brand-sub">Fresh flowers, made with love</div>
                </div>
            </a>

            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="katalog.php">Katalog Bunga</a></li>
                <li><a href="pesanan.php">Pesanan Saya</a></li>
            </ul>

            <div class="nav-actions">
                <a href="login.php" class="btn-outline">Masuk</a>
                <a href="keranjang.php" class="btn-pill">Keranjang</a>
            </div>
        </nav>
    </div>

    <main class="auth-container">
        <div class="auth-card">
            <h1 class="auth-title">Masuk ke Akun Anda</h1>
            <p class="auth-subtitle">Nikmati pengalaman belanja yang lebih mudah di Larissa Florist.</p>

            <div class="tabs">
                <button type="button" class="tab-btn <?= $activeTab === 'login' ? 'active' : '' ?>" id="tabLogin">Login</button>
                <button type="button" class="tab-btn <?= $activeTab === 'register' ? 'active' : '' ?>" id="tabRegister">Register</button>
            </div>

            <?php if ($error !== ''): ?>
                <div class="alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <!-- Form Login -->
            <form method="POST" action="" id="formLogin" class="<?= $activeTab === 'login' ? '' : 'hidden' ?>">
                <input type="hidden" name="mode" value="login">

                <div class="form-group">
                    <label for="loginEmail">Email</label>
                    <div class="input-wrap">
                        <input
                            type="email"
                            id="loginEmail"
                            name="email"
                            class="form-control"
                            placeholder="nama@email.com"
                            value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            required
                        >
                    </div>
                </div>

                <div class="form-group">
                    <label for="loginPassword">Password</label>
                    <div class="input-wrap">
                        <input
                            type="password"
                            id="loginPassword"
                            name="password"
                            class="form-control"
                            placeholder="Masukkan password"
                            required
                        >
                        <button type="button" class="toggle-pass" data-target="loginPassword" aria-label="Tampilkan password">&#128065;</button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Masuk &rarr;</button>
            </form>

            <!-- Form Register -->
            <form method="POST" action="" id="formRegister" class="<?= $activeTab === 'register' ? '' : 'hidden' ?>">
                <input type="hidden" name="mode" value="register">

                <div class="form-group">
                    <label for="regName">Nama Lengkap</label>
                    <div class="input-wrap">
                        <input type="text" id="regName" name="name" class="form-control" placeholder="Nama lengkap Anda" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="regEmail">Email</label>
                    <div class="input-wrap">
                        <input type="email" id="regEmail" name="email" class="form-control" placeholder="nama@email.com" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="regPassword">Password</label>
                    <div class="input-wrap">
                        <input type="password" id="regPassword" name="password" class="form-control" placeholder="Buat password" required>
                        <button type="button" class="toggle-pass" data-target="regPassword" aria-label="Tampilkan password">&#128065;</button>
                    </div>
                </div>

                <button type="submit" class="btn-submit">Daftar &rarr;</button>
            </form>

            <div class="auth-footer">
                <div>
                    Belum punya akun?
                    <a href="?tab=register" class="register-link" id="switchToRegister">Daftar sekarang</a>
                </div>
                <div class="footer-links">
                    <a href="katalog.php">&larr; Lihat Katalog</a>
                </div>
            </div>
        </div>
    </main>

    <script>
        const tabLogin = document.getElementById('tabLogin');
        const tabRegister = document.getElementById('tabRegister');
        const formLogin = document.getElementById('formLogin');
        const formRegister = document.getElementById('formRegister');
        const switchToRegister = document.getElementById('switchToRegister');

        function setTab(mode) {
            const isLogin = mode === 'login';
            tabLogin.classList.toggle('active', isLogin);
            tabRegister.classList.toggle('active', !isLogin);
            formLogin.classList.toggle('hidden', !isLogin);
            formRegister.classList.toggle('hidden', isLogin);
        }

        tabLogin.addEventListener('click', () => setTab('login'));
        tabRegister.addEventListener('click', () => setTab('register'));
        switchToRegister.addEventListener('click', (e) => {
            e.preventDefault();
            setTab('register');
        });

        document.querySelectorAll('.toggle-pass').forEach((btn) => {
            btn.addEventListener('click', () => {
                const input = document.getElementById(btn.dataset.target);
                input.type = input.type === 'password' ? 'text' : 'password';
            });
        });
    </script>
</body>
</html>