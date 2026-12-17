<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();
require_once __DIR__ . '/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

function lfl_e($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

$modeLogin  = strtolower(trim((string)($_GET['mode'] ?? $_POST['mode'] ?? 'pelanggan')));
if (!in_array($modeLogin, ['pelanggan', 'admin'], true)) {
    $modeLogin = 'pelanggan';
}

$errorMsg   = '';
$emailInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailInput = trim((string)($_POST['email'] ?? ''));
    $password   = (string)($_POST['password'] ?? '');

    if ($emailInput === '' || $password === '') {
        $errorMsg = 'Email dan kata sandi wajib diisi.';
    } else {
        $stmt = $koneksi->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $emailInput);
            if ($stmt->execute()) {
                $res  = $stmt->get_result();
                $user = $res ? $res->fetch_assoc() : null;

                $storedPass = '';
                if ($user) {
                    $storedPass = (string)($user['password'] ?? $user['kata_sandi'] ?? '');
                }

                $passwordValid = false;
                if ($user && $storedPass !== '') {
                    if (password_verify($password, $storedPass)) {
                        $passwordValid = true;
                    } elseif (hash_equals($storedPass, $password)) {
                        $passwordValid = true;
                    }
                }

                if ($user && $passwordValid) {
                    $role = strtolower(trim((string)($user['role'] ?? 'pelanggan')));
                    if ($role === '') {
                        $role = 'pelanggan';
                    }

                    if ($modeLogin === 'admin' && $role !== 'admin') {
                        $errorMsg = 'Akun ini bukan akun admin.';
                    } else {
                        session_regenerate_id(true);
                        $idUser   = (int)($user['id_user'] ?? $user['id'] ?? 0);
                        $namaAkun = (string)($user['nama'] ?? $user['nama_lengkap'] ?? $user['username'] ?? 'Pengguna');

                        $_SESSION['user'] = [
                            'id_user' => $idUser,
                            'nama'    => $namaAkun,
                            'email'   => (string)($user['email'] ?? $emailInput),
                            'role'    => $role
                        ];

                        header("Location: index.php");
                        exit;
                    }
                } else {
                    $errorMsg = 'Email atau kata sandi tidak sesuai.';
                }
            } else {
                $errorMsg = 'Gagal menjalankan query login: ' . $stmt->error;
            }
            $stmt->close();
        } else {
            $errorMsg = 'Query login gagal disiapkan: ' . $koneksi->error;
        }
    }
}

$pageTitle = $modeLogin === 'admin' ? "Masuk Admin" : "Masuk Pelanggan";
include __DIR__ . '/header.php';
?>

<main class="max-w-md mx-auto px-4 py-12">
  <div class="bg-white border border-blush rounded-2xl p-6 sm:p-7 space-y-5 shadow-sm">
    <div>
      <span class="block text-[10.5px] font-bold uppercase tracking-[0.16em] text-crimsonrose">Akses Larissa Florist</span>
      <h1 class="font-editorial text-3xl font-bold text-charcoal mt-1">
        <?= $modeLogin === 'admin' ? 'Masuk Admin' : 'Masuk Pelanggan' ?>
      </h1>
      <p class="text-xs text-charcoal/65 mt-1">
        <?= $modeLogin === 'admin'
            ? 'Masuk menggunakan akun pengelola toko untuk langsung ke Beranda.'
            : 'Masuk menggunakan akun pelanggan untuk langsung ke Beranda.' ?>
      </p>
    </div>

    <div class="grid grid-cols-2 gap-2 p-1 rounded-xl bg-ivory border border-blush text-xs font-semibold">
      <a href="login.php?mode=pelanggan"
         class="py-2 px-3 rounded-lg text-center transition <?= $modeLogin === 'pelanggan' ? 'bg-crimsonrose text-white' : 'text-charcoal/75 hover:bg-petal' ?>">
        Login Pelanggan
      </a>
      <a href="login.php?mode=admin"
         class="py-2 px-3 rounded-lg text-center transition <?= $modeLogin === 'admin' ? 'bg-crimsonrose text-white' : 'text-charcoal/75 hover:bg-petal' ?>">
        Login Admin
      </a>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
        <?= lfl_e($errorMsg) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4 text-xs">
      <input type="hidden" name="mode" value="<?= lfl_e($modeLogin) ?>">

      <div>
        <label for="email" class="block font-semibold text-charcoal mb-1">Email</label>
        <input id="email" type="email" name="email" required value="<?= lfl_e($emailInput) ?>"
               placeholder="<?= $modeLogin === 'admin' ? 'admin@larissaflorist.local' : 'pelanggan@email.com' ?>"
               class="w-full px-3.5 py-2.5 rounded-xl border border-blush bg-ivory/40 focus:bg-white focus:outline-none focus:border-crimsonrose">
      </div>

      <div>
        <label for="password" class="block font-semibold text-charcoal mb-1">Kata Sandi</label>
        <input id="password" type="password" name="password" required placeholder="Masukkan kata sandi"
               class="w-full px-3.5 py-2.5 rounded-xl border border-blush bg-ivory/40 focus:bg-white focus:outline-none focus:border-crimsonrose">
      </div>

      <button type="submit"
              class="w-full py-2.5 px-4 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white font-semibold transition">
        <?= $modeLogin === 'admin' ? 'Masuk sebagai Admin' : 'Masuk sebagai Pelanggan' ?>
      </button>
    </form>

    <div class="pt-3 border-t border-blush/70 flex items-center justify-between text-xs text-charcoal/65">
      <a href="katalog.php" class="hover:text-crimsonrose font-semibold">&larr; Lihat Katalog</a>
      <a href="register.php" class="hover:text-crimsonrose font-semibold">Daftar Akun Pelanggan</a>
    </div>
  </div>
</main>

<?php include __DIR__ . '/footer.php'; ?>