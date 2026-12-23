<?php
require_once __DIR__ . '/koneksi.php';

if (!isset($conn) && isset($koneksi) && ($koneksi instanceof mysqli)) {
    $conn = $koneksi;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        $error = 'Koneksi database belum tersedia di koneksi.php.';
    } elseif ($email === '' || $password === '') {
        $error = 'Email dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare('SELECT id_user, nama, email, password, role FROM users WHERE email = ? LIMIT 1');
        if (!$stmt) {
            $error = 'Query gagal disiapkan: ' . $conn->error;
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $result = $stmt->get_result();
            $user   = $result ? $result->fetch_assoc() : null;
            $stmt->close();

            $stored = (string) ($user['password'] ?? '');
            $passwordValid = false;

            if ($user) {
                if (password_verify($password, $stored)) {
                    $passwordValid = true;
                } elseif (hash_equals($stored, $password) || hash_equals($stored, md5($password))) {
                    $passwordValid = true;
                }
            }

            if ($user && $passwordValid) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id_user'];
                $_SESSION['nama']    = $user['nama'];
                $_SESSION['email']   = $user['email'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['user']    = [
                    'id_user' => (int) $user['id_user'],
                    'nama'    => $user['nama'],
                    'email'   => $user['email'],
                    'role'    => $user['role'],
                ];

                if ($user['role'] === 'admin') {
                    header('Location: admin.php');
                } else {
                    header('Location: index.php');
                }
                exit;
            }

            $error = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Masuk Akun - Larissa Florist</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-[#f6e3e8] text-[#2b1b22]">
  <header class="max-w-6xl mx-auto px-4 pt-5">
    <nav class="bg-white rounded-full px-6 py-3 shadow-sm flex flex-wrap items-center justify-between gap-4">
      <a href="index.php" class="flex items-center gap-3">
        <span class="w-8 h-8 rounded-full bg-[#7c1338] text-white flex items-center justify-center text-sm">&#10047;</span>
        <div>
          <div class="font-semibold text-sm leading-tight">Larissa Florist</div>
          <div class="text-[11px] text-neutral-500 leading-tight">Fresh flowers, made with love</div>
        </div>
      </a>
      <div class="flex items-center gap-6 text-sm">
        <a href="index.php" class="hover:text-[#7c1338]">Beranda</a>
        <a href="katalog.php" class="hover:text-[#7c1338]">Katalog Bunga</a>
        <a href="pesanan.php" class="hover:text-[#7c1338]">Pesanan Saya</a>
      </div>
      <div class="flex items-center gap-2 text-sm">
        <a href="login.php" class="px-4 py-1.5 rounded-full border border-neutral-200 hover:border-[#7c1338]">Masuk</a>
        <a href="keranjang.php" class="px-4 py-1.5 rounded-full bg-[#7c1338] text-white hover:bg-[#620d2b]">Keranjang</a>
      </div>
    </nav>
  </header>

  <main class="max-w-md mx-auto px-4 py-12">
    <div class="bg-white rounded-3xl p-8 shadow-sm">
      <h1 class="text-2xl font-bold text-center">Masuk ke Akun Anda</h1>
      <p class="text-sm text-neutral-500 text-center mt-1">
        Nikmati pengalaman belanja yang lebih mudah di Larissa Florist.
      </p>

      <div class="grid grid-cols-2 border-b border-neutral-200 mt-6 text-sm font-medium">
        <a href="login.php" class="pb-3 border-b-2 border-[#7c1338] text-[#2b1b22] text-center">Login</a>
        <a href="register.php" class="pb-3 border-b-2 border-transparent text-neutral-400 text-center hover:text-[#2b1b22]">Register</a>
      </div>

      <?php if ($error !== ''): ?>
        <div class="mt-5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="login.php" class="mt-5 space-y-4">
        <div>
          <label class="block text-sm font-medium mb-1">Email</label>
          <input type="email" name="email" required
            value="<?= e($_POST['email'] ?? '') ?>"
            class="w-full rounded-xl bg-slate-100 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-[#7c1338]">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Password</label>
          <div class="relative">
            <input type="password" id="password" name="password" required
              class="w-full rounded-xl bg-slate-100 px-4 py-3 pr-11 text-sm focus:outline-none focus:ring-2 focus:ring-[#7c1338]">
            <button type="button" onclick="togglePass()"
              class="absolute right-3 top-1/2 -translate-y-1/2 text-neutral-500 text-sm" aria-label="Lihat password">&#128065;</button>
          </div>
        </div>
        <button type="submit"
          class="w-full rounded-xl bg-[#7c1338] hover:bg-[#620d2b] text-white font-medium py-3 text-sm transition">
          Masuk &rarr;
        </button>
      </form>

      <div class="mt-6 text-center text-xs text-neutral-500 space-y-2">
        <div>
          Belum punya akun?
          <a href="register.php" class="underline font-medium text-[#2b1b22]">Daftar sekarang</a>
        </div>
        <div>
          <a href="katalog.php" class="hover:underline">&larr; Lihat Katalog</a>
        </div>
      </div>
    </div>
  </main>

  <script>
    function togglePass() {
      const el = document.getElementById('password');
      el.type = el.type === 'password' ? 'text' : 'password';
    }
  </script>
</body>
</html>