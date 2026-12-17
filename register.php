<?php
require_once 'koneksi.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $noHp  = trim($_POST['no_hp'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($nama === '' || $email === '' || $noHp === '' || strlen($pass) < 6) {
        $error = "Lengkapi semua data dan password minimal 6 karakter.";
    } else {
        $cek = $koneksi->prepare("SELECT id_user FROM users WHERE email = ? LIMIT 1");
        $cek->bind_param("s", $email);
        $cek->execute();
        if ($cek->get_result()->num_rows > 0) {
            $error = "Email sudah terdaftar.";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, 'customer')");
            $stmt->bind_param("ssss", $nama, $email, $noHp, $hash);
            $stmt->execute();
            $stmt->close();
            header("Location: login.php?registered=1");
            exit;
        }
        $cek->close();
    }
}

$pageTitle = "Daftar Akun";
include 'header.php';
?>

  <main class="max-w-sm mx-auto px-4 py-12">
    <div class="bg-white rounded-2xl border border-blush p-6 space-y-5">
      <div class="text-center">
        <h1 class="font-editorial text-2xl font-bold">Daftar Pelanggan</h1>
        <p class="text-xs text-charcoal/65 mt-0.5">Buat akun untuk riwayat pesanan lebih mudah</p>
      </div>

      <?php if ($error !== ''): ?>
        <div class="p-3 rounded-lg bg-red-50 text-red-600 text-xs font-semibold text-center">
          <?= e($error) ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-3">
        <input type="text" name="nama" required placeholder="Nama lengkap" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs">
        <input type="email" name="email" required placeholder="Email" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs">
        <input type="tel" name="no_hp" required placeholder="Nomor WhatsApp" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs">
        <input type="password" name="password" required minlength="6" placeholder="Password (min. 6 karakter)" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs">
        <button type="submit" class="w-full py-2.5 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">
          Daftar
        </button>
      </form>

      <p class="text-center text-xs text-charcoal/65">
        Sudah punya akun? <a href="login.php" class="text-crimsonrose font-bold hover:underline">Masuk</a>
      </p>
    </div>
  </main>

<?php include 'footer.php'; ?>
