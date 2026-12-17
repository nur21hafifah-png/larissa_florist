<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF'] ?? 'index.php');
$pageTitle   = isset($pageTitle) && is_string($pageTitle) && $pageTitle !== '' ? $pageTitle : "Larissa Florist";

$isLoggedIn  = !empty($_SESSION['user']) && is_array($_SESSION['user']);
$userRole    = strtolower((string)($_SESSION['user']['role'] ?? ''));
$isAdminUser = $isLoggedIn && ($userRole === 'admin');
$userName    = trim((string)($_SESSION['user']['nama'] ?? $_SESSION['user']['name'] ?? 'Akun'));
if ($userName === '') {
    $userName = 'Akun';
}

$cartCount = 0;
if (!$isAdminUser) {
    if (function_exists('cart_count')) {
        $cartCount = (int)cart_count();
    } elseif (!empty($_SESSION['keranjang']) && is_array($_SESSION['keranjang'])) {
        foreach ($_SESSION['keranjang'] as $qtyItem) {
            if (is_array($qtyItem)) {
                $cartCount += (int)($qtyItem['qty'] ?? $qtyItem['jumlah'] ?? 1);
            } else {
                $cartCount += (int)$qtyItem;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - Larissa Florist</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            crimsonrose: '#8b2244',
            crimsonhover: '#6e1834',
            charcoal: '#241218',
            blush: '#ebd1da',
            petal: '#fcebf1',
            ivory: '#fdf6f8'
          },
          fontFamily: {
            editorial: ['Georgia', 'Times New Roman', 'serif']
          }
        }
      }
    };
  </script>
  <style>
    .tabular-price {
      font-variant-numeric: tabular-nums;
    }
    .lf-site-header-wrap {
      background: linear-gradient(135deg, #fcebf1 0%, #f9dce6 100%);
      padding: 16px 20px 18px;
      border-bottom: 1px solid #ecd0da;
    }
    .lf-header-pill {
      max-width: 1140px;
      margin: 0 auto;
      background: rgba(255, 255, 255, 0.96);
      border: 1px solid #f0d7e0;
      border-radius: 999px;
      padding: 8px 14px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      box-shadow: 0 12px 28px -18px rgba(139, 34, 68, 0.25);
    }
    .lf-header-brand {
      display: flex;
      align-items: center;
      gap: 10px;
      text-decoration: none;
    }
    .lf-header-mark {
      width: 36px;
      height: 36px;
      border-radius: 999px;
      background: linear-gradient(135deg, #a62c5b 0%, #8b2244 100%);
      color: #ffffff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      box-shadow: 0 6px 14px -6px rgba(139, 34, 68, 0.45);
    }
    .lf-header-title {
      display: block;
      font-size: 14.5px;
      font-weight: 700;
      color: #241218;
      line-height: 1.15;
    }
    .lf-header-sub {
      display: block;
      font-size: 11px;
      font-weight: 600;
      color: #8b2244;
      line-height: 1.25;
    }
    .lf-header-nav {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px;
      font-size: 13px;
      font-weight: 600;
    }
    .lf-header-nav a {
      text-decoration: none;
      color: #3d242d;
      padding: 7px 14px;
      border-radius: 999px;
      transition: background-color 0.2s ease, color 0.2s ease;
    }
    .lf-header-nav a:hover,
    .lf-header-nav a.is-active {
      background: #fce7ee;
      color: #8b2244;
    }
    .lf-header-actions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0;
    }
    .lf-header-user-badge {
      font-size: 12px;
      font-weight: 600;
      color: #3d242d;
      background: #fdf4f7;
      border: 1px solid #ecd4dd;
      padding: 7px 12px;
      border-radius: 999px;
      white-space: nowrap;
      max-width: 160px;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .lf-header-auth-btn {
      text-decoration: none;
      color: #8b2244;
      background: #fff5f8;
      border: 1px solid #e7ccd6;
      font-size: 12.5px;
      font-weight: 600;
      padding: 8px 15px;
      border-radius: 999px;
      transition: background-color 0.2s ease, border-color 0.2s ease;
      white-space: nowrap;
    }
    .lf-header-auth-btn:hover {
      background: #fce7ee;
      border-color: #8b2244;
    }
    .lf-header-cart {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      text-decoration: none;
      background: #8b2244;
      color: #ffffff;
      font-size: 12.5px;
      font-weight: 600;
      padding: 8px 16px;
      border-radius: 999px;
      transition: transform 0.18s ease, background-color 0.2s ease;
      white-space: nowrap;
    }
    .lf-header-cart:hover {
      background: #6e1834;
      transform: translateY(-1px);
    }
    .lf-cart-badge {
      background: #ffffff;
      color: #8b2244;
      font-size: 11px;
      font-weight: 700;
      padding: 1px 7px;
      border-radius: 999px;
    }
    @media (max-width: 760px) {
      .lf-header-pill {
        border-radius: 24px;
      }
    }
  </style>
</head>
<body class="bg-ivory text-charcoal antialiased">
  <div class="lf-site-header-wrap">
    <header class="lf-header-pill">
      <a href="index.php" class="lf-header-brand">
        <span class="lf-header-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3c2.4 2.6 2.4 6.2 0 8.8-2.4-2.6-2.4-6.2 0-8.8z"></path>
            <path d="M12 11.8c2.6-2.4 6.2-2.4 8.8 0-2.6 2.4-6.2 2.4-8.8 0z"></path>
            <path d="M12 11.8c-2.4 2.6-2.4 6.2 0 8.8 2.4-2.6 2.4-6.2 0-8.8z"></path>
            <path d="M12 11.8c-2.6-2.4-6.2-2.4-8.8 0 2.6 2.4 6.2 2.4 8.8 0z"></path>
            <circle cx="12" cy="11.8" r="1.4" fill="currentColor"></circle>
          </svg>
        </span>
        <span>
          <span class="lf-header-title">Larissa Florist</span>
          <span class="lf-header-sub">Fresh flowers, made with love</span>
        </span>
      </a>

      <nav class="lf-header-nav" aria-label="Navigasi Utama">
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'is-active' : '' ?>">Beranda</a>
        <a href="katalog.php" class="<?= $currentPage === 'katalog.php' ? 'is-active' : '' ?>">Katalog Bunga</a>
        <?php if (!$isAdminUser): ?>
          <a href="pesanan.php" class="<?= $currentPage === 'pesanan.php' ? 'is-active' : '' ?>">Pesanan Saya</a>
        <?php endif; ?>
        <?php if ($isAdminUser): ?>
          <a href="admin.php" class="<?= $currentPage === 'admin.php' ? 'is-active' : '' ?>">Admin</a>
        <?php endif; ?>
      </nav>

      <div class="lf-header-actions">
        <?php if ($isLoggedIn): ?>
          <span class="lf-header-user-badge" title="<?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') ?>
          </span>
          <a href="logout.php" class="lf-header-auth-btn">Keluar</a>
        <?php else: ?>
          <a href="login.php" class="lf-header-auth-btn">Masuk</a>
        <?php endif; ?>

        <?php if (!$isAdminUser): ?>
          <a href="keranjang.php" class="lf-header-cart">
            <span>Keranjang</span>
            <?php if ($cartCount > 0): ?>
              <span class="lf-cart-badge"><?= $cartCount ?></span>
            <?php endif; ?>
          </a>
        <?php endif; ?>
      </div>
    </header>
  </div>