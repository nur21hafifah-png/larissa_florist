<?php
require_once 'koneksi.php';

if (is_logged_in()) {
    header("Location: " . (is_admin() ? "admin.php" : "index.php"));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    $stmt = $koneksi->prepare("SELECT id_user, nama, email, no_hp, password, role FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($pass, $user['password'])) {
        if ($user['role'] !== 'admin') {
            $error = "Akses ditolak. Akun ini terdaftar sebagai Pelanggan, bukan Admin.";
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id_user' => (int)$user['id_user'],
                'nama'    => $user['nama'],
                'email'   => $user['email'],
                'no_hp'   => $user['no_hp'],
                'role'    => 'admin'
            ];
            header("Location: admin.php");
            exit;
        }
    } else {
        $error = "Email atau password Admin tidak valid.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portal Login Admin - Larissa Florist</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            ivory: '#FFFDFD',
            petal: '#FCEEF2',
            blush: '#FADCE4',
            crimsonrose: '#A62C5B',
            crimsonhover: '#8B214A',
            charcoal: '#261D21',
          },
          fontFamily: {
            serif: ['"Playfair Display"', 'Georgia', 'serif'],
            sans: ['"Plus Jakarta Sans"', 'system-ui', 'sans-serif'],
          }
        }
      }
    }
  </script>
</head>
<body class="min-h-screen bg-gradient-to-br from-petal via-ivory to-blush/50 text-charcoal font-sans flex items-center justify-center p-4">

  <div class="max-w-sm w-full bg-white rounded-2xl border border-blush p-6 sm:p-7 space-y-5 shadow-sm">
    <div class="text-center space-y-2">
      <div class="w-11 h-11 mx-auto rounded-2xl bg-crimsonrose text-white flex items-center justify-center">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
        </svg>
      </div>
      <div>
        <span class="text-[10px] font-bold uppercase tracking-widest text-crimsonrose">Staff &amp; Florist Only</span>
        <h1 class="font-serif text-2xl font-bold text-charcoal mt-0.5">Portal Admin</h1>
        <p class="text-xs text-charcoal/65">Larissa Florist Boutique Management</p>
      </div>
    </div>

    <?php if ($error !== ''): ?>
      <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-red-600 text-xs font-semibold text-center">
        <?= e($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-3.5">
      <div>
        <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Email Admin</label>
        <input type="email" name="email" required placeholder="admin@larissa.com" class="w-full px-3.5 py-2.5 rounded-xl border border-blush text-xs focus:outline-none focus:border-crimsonrose">
      </div>
      <div>
        <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Password Admin</label>
        <input type="password" name="password" required placeholder="••••••••" class="w-full px-3.5 py-2.5 rounded-xl border border-blush text-xs focus:outline-none focus:border-crimsonrose">
      </div>
      <button type="submit" class="w-full py-2.5 rounded-xl bg-charcoal hover:bg-crimsonrose text-white text-xs font-semibold transition-colors">
        Masuk ke Dashboard Admin &rarr;
      </button>
    </form>

    <div class="pt-3 border-t border-blush flex items-center justify-between text-[11px]">
      <a href="index.php" class="text-charcoal/65 hover:text-crimsonrose font-medium">&larr; Kembali ke Toko</a>
      <a href="login.php" class="text-crimsonrose font-semibold hover:underline">Login Pelanggan</a>
    </div>
  </div>

</body>
</html>