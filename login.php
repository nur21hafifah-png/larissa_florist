<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();
require_once __DIR__ . '/koneksi.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$allowedRedirects = ['index.php', 'katalog.php', 'keranjang.php', 'pesanan.php'];
$redirectTarget = $_GET['redirect'] ?? $_POST['redirect'] ?? ($_SESSION['redirect_after_login'] ?? 'index.php');
if (!is_string($redirectTarget) || !in_array($redirectTarget, $allowedRedirects, true)) {
    $redirectTarget = 'index.php';
}

if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    $roleCurrent = strtolower(trim((string)($_SESSION['user']['role'] ?? 'pelanggan')));
    header("Location: " . ($roleCurrent === 'admin' ? 'admin.php' : $redirectTarget));
    exit;
}

function lfl_auth_e($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

$tab = strtolower(trim((string)($_GET['tab'] ?? $_POST['aksi'] ?? 'login')));
if (!in_array($tab, ['login', 'register'], true)) {
    $tab = 'login';
}

$errorMsg = '';
$nama     = '';
$email    = '';
$noHp     = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));

    if ($tab === 'register') {
        $nama     = trim((string)($_POST['nama_lengkap'] ?? ''));
        $noHp     = trim((string)($_POST['no_hp'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $konfirm  = (string)($_POST['konfirmasi_password'] ?? '');

        if ($nama === '' || $email === '' || $noHp === '' || $password === '' || $konfirm === '') {
            $errorMsg = 'Semua kolom wajib diisi.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMsg = 'Format email tidak valid.';
        } elseif (strlen($password) < 6) {
            $errorMsg = 'Password minimal 6 karakter.';
        } elseif ($password !== $konfirm) {
            $errorMsg = 'Konfirmasi password tidak cocok.';
        } else {
            $stmtCek = $koneksi->prepare("SELECT id_user FROM users WHERE email = ? LIMIT 1");
            if ($stmtCek) {
                $stmtCek->bind_param("s", $email);
                $stmtCek->execute();
                $ada = $stmtCek->get_result()->fetch_assoc();
                $stmtCek->close();

                if ($ada) {
                    $errorMsg = 'Email sudah terdaftar. Silakan masuk.';
                    $tab = 'login';
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $role = 'pelanggan';

                    $stmtIns = $koneksi->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES (?, ?, ?, ?, ?)");
                    if ($stmtIns) {
                        $stmtIns->bind_param("sssss", $nama, $email, $noHp, $hash, $role);
                        if ($stmtIns->execute()) {
                            $newId = (int)$stmtIns->insert_id;
                            $stmtIns->close();

                            session_regenerate_id(true);
                            $_SESSION['user'] = [
                                'id_user' => $newId,
                                'nama'    => $nama,
                                'email'   => $email,
                                'no_hp'   => $noHp,
                                'role'    => $role,
                            ];
                            unset($_SESSION['redirect_after_login']);
                            header("Location: " . $redirectTarget);
                            exit;
                        }
                        $errorMsg = 'Gagal mendaftar: ' . $stmtIns->error;
                        $stmtIns->close();
                    } else {
                        $stmtIns2 = $koneksi->prepare("INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, ?)");
                        if ($stmtIns2) {
                            $stmtIns2->bind_param("ssss", $nama, $email, $hash, $role);
                            if ($stmtIns2->execute()) {
                                $newId = (int)$stmtIns2->insert_id;
                                $stmtIns2->close();

                                session_regenerate_id(true);
                                $_SESSION['user'] = [
                                    'id_user' => $newId,
                                    'nama'    => $nama,
                                    'email'   => $email,
                                    'role'    => $role,
                                ];
                                unset($_SESSION['redirect_after_login']);
                                header("Location: " . $redirectTarget);
                                exit;
                            }
                            $errorMsg = 'Gagal mendaftar: ' . $stmtIns2->error;
                            $stmtIns2->close();
                        } else {
                            $errorMsg = 'Query pendaftaran gagal disiapkan: ' . $koneksi->error;
                        }
                    }
                }
            } else {
                $errorMsg = 'Gagal memeriksa email: ' . $koneksi->error;
            }
        }
    } else {
        $password = (string)($_POST['password'] ?? '');
        if ($email === '' || $password === '') {
            $errorMsg = 'Email dan kata sandi wajib diisi.';
        } else {
            $stmt = $koneksi->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("s", $email);
                if ($stmt->execute()) {
                    $user = $stmt->get_result()->fetch_assoc();
                    $storedPass = (string)($user['password'] ?? $user['kata_sandi'] ?? '');
                    $valid = $user && $storedPass !== '' && (
                        password_verify($password, $storedPass) || hash_equals($storedPass, $password)
                    );

                    if ($valid) {
                        $role = strtolower(trim((string)($user['role'] ?? 'pelanggan'))) ?: 'pelanggan';
                        session_regenerate_id(true);
                        $_SESSION['user'] = [
                            'id_user' => (int)($user['id_user'] ?? $user['id'] ?? 0),
                            'nama'    => (string)($user['nama'] ?? $user['nama_lengkap'] ?? $user['username'] ?? 'Pengguna'),
                            'email'   => (string)($user['email'] ?? $email),
                            'no_hp'   => (string)($user['no_hp'] ?? ''),
                            'role'    => $role,
                        ];
                        unset($_SESSION['redirect_after_login']);
                        header("Location: " . ($role === 'admin' ? 'admin.php' : $redirectTarget));
                        exit;
                    }
                    $errorMsg = 'Email atau kata sandi tidak sesuai.';
                } else {
                    $errorMsg = 'Gagal menjalankan query login: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $errorMsg = 'Query login gagal disiapkan: ' . $koneksi->error;
            }
        }
    }
}

$redirQuery = $redirectTarget !== 'index.php' ? '&redirect=' . urlencode($redirectTarget) : '';
$pageTitle  = $tab === 'register' ? 'Daftar Akun - Larissa Florist' : 'Masuk Akun - Larissa Florist';
include __DIR__ . '/header.php';
?>

<main class="max-w-md mx-auto px-4 py-12">
  <div class="bg-white border border-blush rounded-2xl p-6 sm:p-8 shadow-sm space-y-6">
    <div>
      <h1 class="font-editorial text-3xl font-bold text-charcoal tracking-tight">
        <?= $tab === 'register' ? 'Buat Akun Baru' : 'Masuk ke Akun Anda' ?>
      </h1>
      <p class="text-xs sm:text-sm text-charcoal/65 mt-1">
        <?= $tab === 'register'
            ? 'Daftar sekarang dan nikmati pengalaman belanja yang lebih mudah.'
            : 'Nikmati pengalaman belanja yang lebih mudah di Larissa Florist.' ?>
      </p>
    </div>

    <div class="grid grid-cols-2 border-b border-blush text-sm font-semibold">
      <a href="?tab=login<?= $redirQuery ?>"
         class="pb-3 text-center border-b-2 transition <?= $tab === 'login' ? 'text-charcoal border-crimsonrose' : 'text-charcoal/55 hover:text-charcoal border-transparent' ?>">
        Login
      </a>
      <a href="?tab=register<?= $redirQuery ?>"
         class="pb-3 text-center border-b-2 transition <?= $tab === 'register' ? 'text-charcoal border-crimsonrose' : 'text-charcoal/55 hover:text-charcoal border-transparent' ?>">
        Register
      </a>
    </div>

    <?php if ($errorMsg !== ''): ?>
      <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
        <?= lfl_auth_e($errorMsg) ?>
      </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4 text-xs sm:text-sm">
      <input type="hidden" name="aksi" value="<?= lfl_auth_e($tab) ?>">
      <input type="hidden" name="redirect" value="<?= lfl_auth_e($redirectTarget) ?>">

      <?php if ($tab === 'register'): ?>
        <div>
          <label for="nama_lengkap" class="block font-semibold text-charcoal mb-1.5">Nama Lengkap</label>
          <input id="nama_lengkap" type="text" name="nama_lengkap" required value="<?= lfl_auth_e($nama) ?>"
                 placeholder="Masukkan nama lengkap"
                 class="w-full px-3.5 py-3 rounded-xl bg-petal/60 border border-blush/80 text-charcoal focus:bg-white focus:outline-none focus:border-crimsonrose">
        </div>
      <?php endif; ?>

      <div>
        <label for="email" class="block font-semibold text-charcoal mb-1.5">Email</label>
        <input id="email" type="email" name="email" required value="<?= lfl_auth_e($email) ?>"
               placeholder="Masukkan email"
               class="w-full px-3.5 py-3 rounded-xl bg-petal/60 border border-blush/80 text-charcoal focus:bg-white focus:outline-none focus:border-crimsonrose">
      </div>

      <?php if ($tab === 'register'): ?>
        <div>
          <label for="no_hp" class="block font-semibold text-charcoal mb-1.5">No. HP</label>
          <input id="no_hp" type="tel" name="no_hp" required value="<?= lfl_auth_e($noHp) ?>"
                 placeholder="Contoh: 081234567890"
                 class="w-full px-3.5 py-3 rounded-xl bg-petal/60 border border-blush/80 text-charcoal focus:bg-white focus:outline-none focus:border-crimsonrose">
        </div>
      <?php endif; ?>

      <div>
        <label for="password" class="block font-semibold text-charcoal mb-1.5">Password</label>
        <div class="relative">
          <input id="password" type="password" name="password" <?= $tab === 'register' ? 'minlength="6"' : '' ?> required
                 placeholder="<?= $tab === 'register' ? 'Minimal 6 karakter' : 'Masukkan kata sandi' ?>"
                 class="w-full px-3.5 pr-11 py-3 rounded-xl bg-petal/60 border border-blush/80 text-charcoal focus:bg-white focus:outline-none focus:border-crimsonrose">
          <button type="button" data-toggle-target="password" aria-label="Tampilkan password"
                  class="toggle-pass absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded-lg text-charcoal/55 hover:text-crimsonrose transition">
            <svg class="icon-show w-4 h-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg class="icon-hide w-4 h-4 pointer-events-none hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17.9 17.9A10.9 10.9 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 4.1-5.1M9.9 5.2A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M1 1l22 22"/>
              <path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/>
            </svg>
          </button>
        </div>
      </div>

      <?php if ($tab === 'register'): ?>
        <div>
          <label for="konfirmasi_password" class="block font-semibold text-charcoal mb-1.5">Konfirmasi Password</label>
          <div class="relative">
            <input id="konfirmasi_password" type="password" name="konfirmasi_password" minlength="6" required
                   placeholder="Ulangi password"
                   class="w-full px-3.5 pr-11 py-3 rounded-xl bg-petal/60 border border-blush/80 text-charcoal focus:bg-white focus:outline-none focus:border-crimsonrose">
            <button type="button" data-toggle-target="konfirmasi_password" aria-label="Tampilkan konfirmasi password"
                    class="toggle-pass absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 flex items-center justify-center rounded-lg text-charcoal/55 hover:text-crimsonrose transition">
              <svg class="icon-show w-4 h-4 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                <circle cx="12" cy="12" r="3"/>
              </svg>
              <svg class="icon-hide w-4 h-4 pointer-events-none hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17.9 17.9A10.9 10.9 0 0 1 12 19c-6.4 0-10-7-10-7a18.5 18.5 0 0 1 4.1-5.1M9.9 5.2A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a18.6 18.6 0 0 1-2.2 3.2M1 1l22 22"/>
                <path d="M14.1 14.1a3 3 0 1 1-4.2-4.2"/>
              </svg>
            </button>
          </div>
        </div>
      <?php endif; ?>

      <button type="submit"
              class="w-full py-3 px-4 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white font-semibold transition flex items-center justify-center gap-2">
        <span><?= $tab === 'register' ? 'Daftar' : 'Masuk' ?></span>
        <span aria-hidden="true">&rarr;</span>
      </button>
    </form>

    <div class="pt-1 text-center text-xs text-charcoal/65 space-y-2">
      <p>
        <?= $tab === 'register' ? 'Sudah punya akun?' : 'Belum punya akun?' ?>
        <a href="?tab=<?= $tab === 'register' ? 'login' : 'register' ?><?= $redirQuery ?>"
           class="font-semibold text-charcoal underline hover:text-crimsonrose">
          <?= $tab === 'register' ? 'Masuk sekarang' : 'Daftar sekarang' ?>
        </a>
      </p>
      <div class="flex items-center justify-center gap-4 text-[11px] text-charcoal/55">
        <a href="katalog.php" class="hover:text-crimsonrose">&larr; Lihat Katalog</a>
        <span>&bull;</span>
        <a href="login_admin.php" class="hover:text-crimsonrose">Login Admin</a>
      </div>
    </div>
  </div>
</main>

<script>
  document.querySelectorAll('.toggle-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const input = document.getElementById(btn.getAttribute('data-toggle-target'));
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.querySelector('.icon-show')?.classList.toggle('hidden', show);
      btn.querySelector('.icon-hide')?.classList.toggle('hidden', !show);
      btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
  });
</script>

<?php include __DIR__ . '/footer.php'; ?>