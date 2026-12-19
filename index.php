<?php
require_once __DIR__ . '/koneksi.php';

$isAdminHome = (function_exists('is_admin') && is_admin())
    || (!empty($_SESSION['user']) && is_array($_SESSION['user'])
        && strtolower(trim((string)($_SESSION['user']['role'] ?? ''))) === 'admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_id'])) {
    if ($isAdminHome) {
        header("Location: index.php?admin_blocked=1#katalog");
        exit;
    }

    $id = (int)$_POST['tambah_id'];
    $qty = max(1, (int)($_POST['qty'] ?? 1));
    $ucapan = trim($_POST['ucapan'] ?? '');
    $tujuan = $_POST['tujuan'] ?? 'katalog';

    $stmt = $koneksi->prepare("SELECT id_produk, nama_produk, harga, stok, gambar FROM produk WHERE id_produk = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $prod = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($prod && (int)$prod['stok'] > 0) {
        if (!isset($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }
        if (isset($_SESSION['keranjang'][$id])) {
            $_SESSION['keranjang'][$id]['qty'] = min((int)$prod['stok'], $_SESSION['keranjang'][$id]['qty'] + $qty);
            if ($ucapan !== '') {
                $_SESSION['keranjang'][$id]['ucapan'] = $ucapan;
            }
        } else {
            $_SESSION['keranjang'][$id] = [
                'id_produk' => (int)$prod['id_produk'],
                'nama'      => $prod['nama_produk'],
                'harga'     => (int)$prod['harga'],
                'gambar'    => $prod['gambar'],
                'qty'       => min((int)$prod['stok'], $qty),
                'ucapan'    => $ucapan
            ];
        }
    }

    if ($tujuan === 'keranjang') {
        header("Location: keranjang.php");
    } else {
        header("Location: index.php?added=" . urlencode($prod['nama_produk'] ?? 'Buket') . "#katalog");
    }
    exit;
}

$kat = $_GET['kategori'] ?? 'Semua';
$cari = trim($_GET['cari'] ?? '');
$urut = $_GET['urut'] ?? 'default';

$sql = "SELECT * FROM produk WHERE 1=1";
$params = [];
$types = "";

if ($kat !== 'Semua' && $kat !== '') {
    $sql .= " AND kategori = ?";
    $params[] = $kat;
    $types .= "s";
}
if ($cari !== '') {
    $sql .= " AND (nama_produk LIKE ? OR kategori LIKE ? OR deskripsi LIKE ?)";
    $like = "%" . $cari . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
}

if ($urut === 'harga_rendah') {
    $sql .= " ORDER BY harga ASC, id_produk ASC";
} elseif ($urut === 'harga_tinggi') {
    $sql .= " ORDER BY harga DESC, id_produk ASC";
} elseif ($urut === 'nama_az') {
    $sql .= " ORDER BY nama_produk ASC";
} else {
    $sql .= " ORDER BY id_produk ASC";
}

$stmt = $koneksi->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$produkList = $stmt->get_result();

$katCounts = ['Semua' => 0, 'Buket Mawar' => 0, 'Wisuda' => 0, 'Bloom Box' => 0, 'Wedding' => 0];
$cntRes = $koneksi->query("SELECT kategori, COUNT(*) AS jml FROM produk GROUP BY kategori");
if ($cntRes) {
    while ($rc = $cntRes->fetch_assoc()) {
        $kName = $rc['kategori'];
        $jVal = (int)$rc['jml'];
        $katCounts['Semua'] += $jVal;
        if (isset($katCounts[$kName])) {
            $katCounts[$kName] = $jVal;
        }
    }
}

$featuredRes = $koneksi->query("SELECT * FROM produk WHERE nama_produk LIKE '%La Vie%' LIMIT 1");
$featuredProd = ($featuredRes && $featuredRes->num_rows > 0)
    ? $featuredRes->fetch_assoc()
    : $koneksi->query("SELECT * FROM produk ORDER BY id_produk DESC LIMIT 1")->fetch_assoc();

$bannerFile = file_exists(__DIR__ . '/uploads/banner.jpeg')
    ? 'uploads/banner.jpeg'
    : (file_exists(__DIR__ . '/uploads/banner') ? 'uploads/banner' : '');
$hasBannerBg = file_exists(__DIR__ . '/assets/img/banner-bg.jpg');

$pageTitle = "Beranda";
include __DIR__ . '/header.php';
?>

<style>
  :root {
    --lf-rose: #8b2244;
    --lf-rose-dark: #691631;
    --lf-rose-glow: rgba(139, 34, 68, 0.22);
    --lf-blush: #f7e6ec;
    --lf-cream: #fdf7f9;
    --lf-ink: #241218;
    --lf-border: #edd3dc;
  }

  html {
    scroll-behavior: smooth;
    overflow-x: hidden;
  }

  body {
    background-color: var(--lf-cream) !important;
    background-image:
      radial-gradient(circle at 10% 6%, rgba(244, 188, 207, 0.42), transparent 36%),
      radial-gradient(circle at 90% 14%, rgba(139, 34, 68, 0.09), transparent 38%),
      radial-gradient(circle at 50% 85%, rgba(235, 173, 194, 0.22), transparent 45%);
    color: var(--lf-ink);
    overflow-x: hidden;
  }

  header.lf-nav-glass,
  nav.lf-nav-glass {
    background: rgba(255, 250, 252, 0.88) !important;
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    box-shadow: 0 8px 24px -12px rgba(105, 22, 49, 0.14);
    transition: background-color 0.25s ease, box-shadow 0.25s ease;
  }

  /* Banner utama Larissa Florist - bagian banner saja */
  .lf-hero-banner {
    position: relative;
    isolation: isolate;
    overflow: hidden;
    min-height: 340px;
    border-bottom: 1px solid var(--lf-border);
    background-color: #fbf1ed;
    background-image:
      linear-gradient(90deg, rgba(255, 249, 245, .84) 0%, rgba(255, 248, 245, .60) 52%, rgba(255, 246, 242, .22) 100%),
      url('<?= $bannerFile !== '' ? e($bannerFile) : 'uploads/banner.jpeg' ?>');
    background-size: cover;
    background-position: center;
  }

  .lf-hero-banner::before,
  .lf-hero-banner::after {
    content: "";
    position: absolute;
    z-index: 0;
    pointer-events: none;
    background-repeat: no-repeat;
    background-size: cover;
    opacity: .48;
    filter: saturate(.78);
  }
  .lf-hero-banner::before {
    width: 230px;
    height: 230px;
    left: -88px;
    bottom: -75px;
    background-image: url('<?= $bannerFile !== '' ? e($bannerFile) : 'uploads/banner.jpeg' ?>');
    border-radius: 50%;
    mask-image: radial-gradient(circle, #000 40%, transparent 72%);
  }
  .lf-hero-banner::after {
    width: 260px;
    height: 260px;
    right: -95px;
    top: -85px;
    background-image: url('<?= $bannerFile !== '' ? e($bannerFile) : 'uploads/banner.jpeg' ?>');
    border-radius: 50%;
    mask-image: radial-gradient(circle, #000 42%, transparent 74%);
  }

  .lf-hero-veil {
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    background: linear-gradient(90deg, rgba(255, 249, 245, .18), rgba(255, 249, 245, .05) 68%, transparent);
  }

  .lf-hero-banner .hero-enter,
  .lf-hero-banner .hero-enter-sub {
    position: relative;
    z-index: 2;
  }
  .lf-hero-banner .showcase-float {
    max-width: 360px;
    padding: 10px;
    border: 1px solid rgba(255,255,255,.95);
    border-radius: 15px;
    background: rgba(255,255,255,.94);
    box-shadow: 0 18px 40px rgba(91, 45, 54, .18);
  }
  .lf-hero-banner .bouquet-media {
    height: 205px;
    border-radius: 10px;
  }
  .lf-hero-banner h1 {
    max-width: 620px;
    font-size: clamp(2rem, 4vw, 3.25rem);
    line-height: 1.08;
    letter-spacing: -.035em;
    color: #68243a;
  }
  .lf-hero-banner .hero-enter > p {
    max-width: 520px;
    font-size: 12px;
    line-height: 1.75;
  }
  .lf-hero-banner .hero-enter > div:first-child {
    gap: 7px;
  }
  .lf-hero-banner .hero-enter > div:first-child a,
  .lf-hero-banner .hero-enter > div:first-child span {
    font-size: 10px;
  }

  @media (max-width: 1023px) {
    .lf-hero-banner { min-height: 0; }
    .lf-hero-banner .bouquet-media { height: 190px; }
  }
  @media (max-width: 640px) {
    .lf-hero-banner { padding-top: 22px; padding-bottom: 30px; }
    .lf-hero-banner h1 { font-size: 2.15rem; }
    .lf-hero-banner .showcase-float { max-width: 100%; }
    .lf-hero-banner .bouquet-media { height: 190px; }
  }

  @keyframes heroRise {
    0% { opacity: 0; transform: translateY(24px) scale(0.985); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
  }
  @keyframes gentleDrift {
    0%, 100% { transform: translateY(0px); }
    50% { transform: translateY(-8px); }
  }
  @keyframes shimmerSweep {
    0% { transform: translateX(-130%) skewX(-18deg); }
    100% { transform: translateX(250%) skewX(-18deg); }
  }

  .hero-enter { animation: heroRise 0.78s cubic-bezier(0.22, 1, 0.36, 1) both; }
  .hero-enter-sub { animation: heroRise 0.92s cubic-bezier(0.22, 1, 0.36, 1) 0.14s both; }
  .showcase-float {
    animation: gentleDrift 5.2s ease-in-out infinite;
    box-shadow: 0 20px 42px -18px rgba(105, 22, 49, 0.18);
  }

  .reveal-card {
    opacity: 0;
    transform: translateY(24px) scale(0.99);
    transition: opacity 0.65s cubic-bezier(0.22, 1, 0.36, 1),
                transform 0.65s cubic-bezier(0.22, 1, 0.36, 1);
    will-change: opacity, transform;
  }
  .reveal-card.in-view {
    opacity: 1;
    transform: translateY(0) scale(1);
  }

  .bouquet-card {
    border-color: var(--lf-border);
    box-shadow: 0 10px 26px -14px rgba(105, 22, 49, 0.12);
    transition: transform 0.34s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.34s cubic-bezier(0.22, 1, 0.36, 1),
                border-color 0.25s ease;
  }
  .bouquet-card:hover {
    transform: translateY(-7px);
    box-shadow: 0 22px 40px -16px rgba(105, 22, 49, 0.24);
    border-color: #e3a7bc;
  }

  .bouquet-media { position: relative; overflow: hidden; }
  .bouquet-media::after {
    content: "";
    position: absolute;
    inset: 0;
    width: 45%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.42), transparent);
    transform: translateX(-140%) skewX(-18deg);
    pointer-events: none;
  }
  .bouquet-card:hover .bouquet-media::after {
    animation: shimmerSweep 0.85s cubic-bezier(0.22, 1, 0.36, 1);
  }
  .bouquet-media img { transition: transform 0.55s cubic-bezier(0.22, 1, 0.36, 1); }
  .bouquet-card:hover .bouquet-media img { transform: scale(1.07); }

  .tap-btn {
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1),
                background-color 0.22s ease,
                box-shadow 0.22s ease,
                border-color 0.22s ease;
  }
  .tap-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 18px -6px var(--lf-rose-glow);
  }
  .tap-btn:active {
    transform: translateY(0) scale(0.96);
  }

  #readProgress {
    width: 0%;
    background: linear-gradient(90deg, #c23b66, #8b2244, #5c0f28);
    transition: width 0.1s linear;
  }

  @media (prefers-reduced-motion: reduce) {
    html { scroll-behavior: auto; }
    .hero-enter, .hero-enter-sub, .showcase-float, .reveal-card, .bouquet-card, .tap-btn {
      animation: none !important;
      transition: none !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<div class="fixed top-0 left-0 right-0 z-50 h-1 bg-blush/50 pointer-events-none">
  <div id="readProgress" class="h-full"></div>
</div>

<section class="lf-hero-banner pt-7 pb-10">
  <?php if ($hasBannerBg): ?>
    <img
      src="assets/img/banner-bg.jpg"
      alt=""
      aria-hidden="true"
      class="absolute inset-0 w-full h-full object-cover object-center opacity-35 pointer-events-none z-0"
    >
  <?php endif; ?>

  <div class="lf-hero-veil"></div>

  <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6">
    <div class="grid lg:grid-cols-12 gap-7 items-center">
      <div class="lg:col-span-7 space-y-4 hero-enter min-w-0">
        <div class="flex flex-wrap items-center gap-2 text-[11.5px] font-semibold text-crimsonrose">
          <a href="https://www.google.com/maps/search/?api=1&query=Jl.+Layur+Selatan+No.18+Rawamangun+Jakarta+Timur"
             target="_blank" rel="noopener"
             class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 border border-blush hover:bg-petal transition shadow-sm">
            <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
            Studio Bunga Segar, Jl. Layur Selatan No.18, Rawamangun
          </a>
          <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 border border-blush shadow-sm">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
            Buka 08.30 – 20.00 WIB
          </span>
        </div>

        <h1 class="font-editorial text-2xl sm:text-4xl lg:text-5xl font-bold leading-[1.15] break-words">
          Bunga Segar Pilihan untuk <span class="italic font-semibold text-crimsonrose">Cerita Paling Berarti</span>
        </h1>

        <p class="text-xs sm:text-sm text-charcoal/75 max-w-lg leading-relaxed">
          Setiap buket dirangkai langsung oleh florist kami dari tangkai segar harian—pas untuk kejutan ulang tahun, wisuda, anniversary, maupun dekorasi hari bahagia.
        </p>

        <div class="flex flex-wrap items-center gap-3 pt-2">
          <a href="#katalog" class="tap-btn px-5 py-2.5 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold shadow-sm">
            Lihat Semua &rarr;
          </a>
          <?php if ($isAdminHome): ?>
            <a href="admin.php" class="tap-btn px-4 py-2.5 rounded-lg bg-white/95 hover:bg-petal text-charcoal border border-blush text-xs font-semibold">
              Kelola di Admin
            </a>
          <?php else: ?>
            <a href="keranjang.php?custom=1" class="tap-btn px-4 py-2.5 rounded-lg bg-white/95 hover:bg-petal text-charcoal border border-blush text-xs font-semibold">
              + Pesan Buket Custom
            </a>
          <?php endif; ?>
        </div>
      </div>

      <div class="lg:col-span-5 hero-enter-sub min-w-0">
        <?php if ($featuredProd): ?>
          <div class="mx-auto lg:ml-auto bg-white/95 backdrop-blur-sm showcase-float">
            <div class="bouquet-media relative rounded-xl bg-petal flex items-center justify-center">
              <span class="absolute top-2.5 left-2.5 z-10 px-2.5 py-1 rounded-full bg-white/95 text-charcoal text-[11px] font-semibold shadow-sm">
                Pilihan Favorit
              </span>
              <img src="<?= produk_img_src($featuredProd['gambar']) ?>" alt="<?= e($featuredProd['nama_produk']) ?>" class="w-full h-full object-cover">
            </div>
            <div class="pt-3 px-1 flex items-end justify-between gap-2">
              <div>
                <span class="text-[11px] text-charcoal/55 block">Rangkaian Unggulan</span>
                <p class="font-editorial text-base font-bold text-charcoal leading-tight"><?= e($featuredProd['nama_produk']) ?></p>
              </div>
              <div class="text-right">
                <span class="text-xs font-bold text-crimsonrose tabular-price block"><?= rupiah($featuredProd['harga']) ?></span>
                <span class="text-[11px] text-charcoal/55">Siap kirim hari ini</span>
              </div>
            </div>
            <?php if (!$isAdminHome): ?>
              <form method="POST" class="mt-3 pt-2.5 border-t border-blush/70 flex gap-2">
                <input type="hidden" name="tambah_id" value="<?= (int)$featuredProd['id_produk'] ?>">
                <input type="hidden" name="tujuan" value="keranjang">
                <button type="submit" class="tap-btn w-full py-2.5 rounded-lg bg-petal hover:bg-blush text-crimsonrose text-xs font-bold">
                  Pesan Rangkaian Ini &rarr;
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="max-w-6xl mx-auto px-4 sm:px-6 pt-6 pb-6 reveal-card overflow-hidden">
  <div class="bg-petal/80 border border-blush rounded-xl px-4 py-3 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
    <div class="flex flex-wrap items-center justify-between md:justify-start gap-1.5 min-w-0">
      <span class="font-bold text-crimsonrose shrink-0">Kirim Hari Sama</span>
      <span class="text-charcoal/70">Checkout sebelum 15.00 WIB</span>
    </div>
    <div class="flex flex-wrap items-center justify-between md:justify-center gap-1.5 md:border-x md:border-blush/80 md:px-3 min-w-0">
      <span class="font-bold text-crimsonrose shrink-0">Kartu Ucapan Gratis</span>
      <span class="text-charcoal/70">Custom pesan untuk penerima</span>
    </div>
    <div class="flex flex-wrap items-center justify-between md:justify-end gap-1.5 min-w-0">
      <span class="font-bold text-crimsonrose shrink-0">Transaksi Praktis</span>
      <span class="text-charcoal/70">QRIS Instan &amp; COD</span>
    </div>
  </div>
</section>

<section id="katalog" class="max-w-6xl mx-auto px-4 sm:px-6 py-8 border-t border-blush">
  <?php if (!$isAdminHome && isset($_GET['added'])): ?>
    <div class="mb-5 p-3.5 rounded-xl bg-petal border border-crimsonrose/30 text-crimsonrose text-xs font-semibold flex flex-wrap items-center justify-between gap-2 hero-enter">
      <span><strong><?= e($_GET['added']) ?></strong> ditambahkan ke keranjang (Total: <span class="tabular-price"><?= cart_count() ?></span> item).</span>
      <a href="keranjang.php" class="tap-btn px-3.5 py-1.5 rounded-lg bg-crimsonrose text-white font-bold hover:bg-crimsonhover">Lihat Keranjang &amp; Checkout &rarr;</a>
    </div>
  <?php endif; ?>

  <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-5 reveal-card">
    <div>
      <h2 class="font-editorial text-2xl sm:text-3xl font-bold text-charcoal">Katalog Bunga &amp; Buket</h2>
      <p class="text-xs text-charcoal/65 mt-0.5">
        Menampilkan <strong class="text-charcoal tabular-price"><?= (int)$produkList->num_rows ?></strong> rangkaian segar &bull; Saring berdasarkan momen, harga, atau tulis ucapan langsung.
      </p>
    </div>

    <form method="GET" action="#katalog" class="flex flex-wrap sm:flex-nowrap gap-2 w-full lg:w-auto">
      <input type="hidden" name="kategori" value="<?= e($kat) ?>">
      <select name="urut" onchange="this.form.submit()" class="px-3 py-2 rounded-lg bg-white border border-blush text-xs font-medium text-charcoal focus:outline-none focus:border-crimsonrose">
        <option value="default" <?= $urut === 'default' ? 'selected' : '' ?>>Urutkan: Terbaru / Populer</option>
        <option value="harga_rendah" <?= $urut === 'harga_rendah' ? 'selected' : '' ?>>Harga: Terendah ke Tinggi</option>
        <option value="harga_tinggi" <?= $urut === 'harga_tinggi' ? 'selected' : '' ?>>Harga: Tertinggi ke Rendah</option>
        <option value="nama_az" <?= $urut === 'nama_az' ? 'selected' : '' ?>>Nama: A - Z</option>
      </select>
      <input type="text" name="cari" value="<?= e($cari) ?>" placeholder="Cari mawar, wisuda, box..." class="w-full sm:w-52 px-3.5 py-2 rounded-lg bg-white border border-blush text-xs focus:outline-none focus:border-crimsonrose">
      <button type="submit" class="tap-btn px-3.5 py-2 rounded-lg bg-petal text-crimsonrose text-xs font-semibold hover:bg-blush shrink-0">Cari</button>
      <?php if ($cari !== '' || $kat !== 'Semua' || $urut !== 'default'): ?>
        <a href="index.php#katalog" class="px-3 py-2 rounded-lg border border-blush bg-white text-xs text-charcoal/70 hover:bg-petal shrink-0">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="flex items-center gap-2 overflow-x-auto pb-3 mb-6 reveal-card">
    <?php foreach (['Semua', 'Buket Mawar', 'Wisuda', 'Bloom Box', 'Wedding'] as $c): ?>
      <a href="index.php?kategori=<?= urlencode($c) ?>&urut=<?= urlencode($urut) ?>#katalog"
         class="tap-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap <?= $kat === $c ? 'bg-crimsonrose text-white' : 'bg-white text-charcoal/75 border border-blush hover:bg-petal' ?>">
        <?= e($c) ?> <span class="opacity-75 tabular-price">(<?= (int)($katCounts[$c] ?? 0) ?>)</span>
      </a>
    <?php endforeach; ?>
  </div>

  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php if ($produkList->num_rows === 0): ?>
      <div class="col-span-full bg-white rounded-xl border border-blush p-10 text-center space-y-2 text-xs text-charcoal/65 reveal-card">
        <p>Belum ada rangkaian yang cocok dengan kata kunci atau kategori ini.</p>
        <a href="index.php#katalog" class="inline-block px-4 py-2 rounded-lg bg-petal text-crimsonrose font-semibold">Reset Filter Katalog</a>
      </div>
    <?php else: ?>
      <?php $idx = 0; ?>
      <?php while ($p = $produkList->fetch_assoc()): ?>
        <?php
          $stok = (int)$p['stok'];
          $delayMs = ($idx % 3) * 80;
          $idx++;
        ?>
        <article style="transition-delay: <?= $delayMs ?>ms;" class="reveal-card bouquet-card bg-white rounded-2xl border border-blush p-4 flex flex-col justify-between">
          <div>
            <div class="bouquet-media relative h-52 rounded-xl bg-petal mb-3.5">
              <span class="absolute top-2.5 left-2.5 z-10 px-2.5 py-0.5 rounded-full bg-white/95 text-charcoal text-[11px] font-semibold">
                <?= e($p['kategori']) ?>
              </span>
              <span class="absolute top-2.5 right-2.5 z-10 px-2.5 py-0.5 rounded-full bg-white/95 text-charcoal/75 text-[11px] font-medium tabular-price">
                Stok: <?= $stok > 0 ? $stok : 'Habis' ?>
              </span>
              <img src="<?= produk_img_src($p['gambar']) ?>" alt="<?= e($p['nama_produk']) ?>" class="w-full h-full object-cover">
            </div>

            <div class="px-0.5">
              <div class="flex items-start justify-between gap-2">
                <h3 class="font-editorial text-base font-bold text-charcoal"><?= e($p['nama_produk']) ?></h3>
                <span class="text-xs font-bold text-crimsonrose tabular-price shrink-0"><?= rupiah($p['harga']) ?></span>
              </div>

              <p class="text-xs text-charcoal/65 mt-1.5 leading-relaxed"><?= e($p['deskripsi']) ?></p>

              <div class="mt-3 pt-2.5 border-t border-blush/60 flex items-center justify-between text-[11px] text-charcoal/60">
                <span>Kartu Ucapan: <strong class="text-charcoal/80">Gratis</strong></span>
                <span>Kemasan: <strong class="text-charcoal/80">Wrapping &amp; Pita</strong></span>
              </div>
            </div>
          </div>

          <div class="pt-3.5 mt-3 flex items-center gap-2">
            <button type="button"
                    onclick="openDetailModal(<?= (int)$p['id_produk'] ?>, '<?= e(addslashes($p['nama_produk'])) ?>', '<?= e(addslashes($p['kategori'])) ?>', '<?= rupiah($p['harga']) ?>', '<?= e(addslashes($p['deskripsi'])) ?>', <?= $stok ?>)"
                    class="tap-btn flex-1 py-2 px-2.5 rounded-lg border border-blush bg-white hover:bg-petal text-xs font-semibold text-charcoal text-center">
              Detail &amp; Ucapan
            </button>

            <?php if (!$isAdminHome): ?>
              <?php if ($stok > 0): ?>
                <form method="POST" class="flex-1">
                  <input type="hidden" name="tambah_id" value="<?= (int)$p['id_produk'] ?>">
                  <button type="submit" class="tap-btn w-full py-2 px-2.5 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-xs font-semibold text-white">
                    + Keranjang
                  </button>
                </form>
              <?php else: ?>
                <span class="flex-1 py-2 px-2.5 rounded-lg bg-gray-100 text-gray-400 text-xs font-semibold text-center">Habis</span>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </article>
      <?php endwhile; ?>
    <?php endif; ?>
  </div>
</section>

<?php if (!$isAdminHome): ?>
<section class="max-w-6xl mx-auto px-4 sm:px-6 pb-6 reveal-card">
  <div class="bg-white rounded-2xl border border-blush p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div class="space-y-1">
      <span class="text-[11px] font-bold uppercase tracking-wider text-crimsonrose">Pesanan Disesuaikan</span>
      <h3 class="font-editorial text-lg font-bold text-charcoal">Ingin Kombinasi Warna atau Jumlah Tangkai Khusus?</h3>
      <p class="text-xs text-charcoal/65">Atur catatan ucapan, jadwal pengiriman, dan metode pembayaran QRIS atau COD saat checkout.</p>
    </div>
    <div class="flex flex-wrap gap-2 shrink-0">
      <a href="keranjang.php" class="tap-btn px-4 py-2 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">Buka Keranjang</a>
      <a href="pesanan.php" class="tap-btn px-4 py-2 rounded-lg border border-blush bg-petal/60 hover:bg-petal text-charcoal text-xs font-semibold">Lacak Pesanan</a>
    </div>
  </div>
</section>
<?php endif; ?>

<section id="keunggulan" class="bg-petal/75 border-t border-blush py-10 mt-6">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="mb-6 reveal-card">
      <h2 class="font-editorial text-2xl font-bold text-charcoal">Keunggulan Larissa Florist</h2>
      <p class="text-xs text-charcoal/65 mt-0.5">Dirangkai rapi dengan bunga segar dan pengiriman terjadwal area Jabodetabek.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <div style="transition-delay: 0ms;" class="reveal-card bouquet-card bg-white rounded-2xl border border-blush p-5 space-y-2">
        <div class="w-8 h-8 rounded-lg bg-petal text-crimsonrose flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        </div>
        <h3 class="font-editorial text-sm font-bold text-charcoal">Kesegaran Terjaga</h3>
        <p class="text-xs text-charcoal/65 leading-relaxed">Bunga diseleksi harian dan disimpan pada suhu sejuk agar mekar tahan lama.</p>
      </div>

      <div style="transition-delay: 80ms;" class="reveal-card bouquet-card bg-white rounded-2xl border border-blush p-5 space-y-2">
        <div class="w-8 h-8 rounded-lg bg-petal text-crimsonrose flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
        </div>
        <h3 class="font-editorial text-sm font-bold text-charcoal">Kartu Ucapan Personal</h3>
        <p class="text-xs text-charcoal/65 leading-relaxed">Sertakan pesan hangat gratis untuk setiap buket atau bloom box yang dikirim.</p>
      </div>

      <div style="transition-delay: 160ms;" class="reveal-card bouquet-card bg-white rounded-2xl border border-blush p-5 space-y-2">
        <div class="w-8 h-8 rounded-lg bg-petal text-crimsonrose flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
        </div>
        <h3 class="font-editorial text-sm font-bold text-charcoal">Slot Waktu Fleksibel</h3>
        <p class="text-xs text-charcoal/65 leading-relaxed">Atur tanggal dan rentang jam pengantaran sesuai momen acara Anda.</p>
      </div>

      <div style="transition-delay: 240ms;" class="reveal-card bouquet-card bg-white rounded-2xl border border-blush p-5 space-y-2">
        <div class="w-8 h-8 rounded-lg bg-petal text-crimsonrose flex items-center justify-center">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"/></svg>
        </div>
        <h3 class="font-editorial text-sm font-bold text-charcoal">QRIS &amp; Bayar di Tempat</h3>
        <p class="text-xs text-charcoal/65 leading-relaxed">Pilihan pembayaran QRIS instan atau COD yang memudahkan transaksi.</p>
      </div>
    </div>
  </div>
</section>

<div id="detailModal" class="fixed inset-0 z-50 hidden bg-charcoal/45 backdrop-blur-[2px] flex items-center justify-center p-4">
  <div class="bg-white rounded-2xl border border-blush max-w-md w-full p-6 space-y-4 relative shadow-xl hero-enter">
    <button type="button" onclick="closeDetailModal()" class="absolute top-4 right-4 w-7 h-7 rounded-lg bg-petal text-charcoal text-xs font-bold flex items-center justify-center">&times;</button>
    <div class="flex items-center gap-2">
      <span id="modalKat" class="inline-block px-2.5 py-0.5 rounded-full bg-petal text-crimsonrose text-[11px] font-bold"></span>
      <span id="modalStok" class="inline-block px-2.5 py-0.5 rounded-full bg-ivory border border-blush text-charcoal/70 text-[11px] font-medium tabular-price"></span>
    </div>
    <h3 id="modalNama" class="font-editorial text-xl font-bold text-charcoal"></h3>
    <p id="modalHarga" class="text-sm font-bold text-crimsonrose tabular-price"></p>
    <p id="modalDesk" class="text-xs text-charcoal/70 leading-relaxed"></p>

    <?php if (!$isAdminHome): ?>
      <form method="POST" class="space-y-3 pt-2 border-t border-blush">
        <input type="hidden" id="modalProdId" name="tambah_id" value="">
        <div>
          <label class="block text-xs font-semibold mb-1">Pesan Kartu Ucapan (Gratis)</label>
          <textarea name="ucapan" rows="2" placeholder="Tulis pesan kartu ucapan untuk penerima..." class="w-full px-3 py-2 rounded-lg border border-blush text-xs focus:outline-none focus:border-crimsonrose"></textarea>
        </div>
        <div class="flex items-center gap-2">
          <input type="number" name="qty" value="1" min="1" max="20" class="w-20 px-3 py-2 rounded-lg border border-blush text-xs tabular-price">
          <button type="submit" name="tujuan" value="katalog" class="tap-btn flex-1 py-2.5 px-3 rounded-lg border border-crimsonrose text-crimsonrose hover:bg-petal text-xs font-semibold">
            + Keranjang
          </button>
          <button type="submit" name="tujuan" value="keranjang" class="tap-btn flex-1 py-2.5 px-3 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">
            Beli Langsung
          </button>
        </div>
      </form>
    <?php endif; ?>
  </div>
</div>

<script>
  function openDetailModal(id, nama, kat, harga, desk, stok) {
    const prodInput = document.getElementById('modalProdId');
    if (prodInput) prodInput.value = id;
    document.getElementById('modalNama').textContent = nama;
    document.getElementById('modalKat').textContent = kat;
    document.getElementById('modalStok').textContent = 'Stok: ' + stok;
    document.getElementById('modalHarga').textContent = harga;
    document.getElementById('modalDesk').textContent = desk;
    document.getElementById('detailModal').classList.remove('hidden');
  }
  function closeDetailModal() {
    document.getElementById('detailModal').classList.add('hidden');
  }

  const revealCards = document.querySelectorAll('.reveal-card');
  const cardObserver = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add('in-view');
        cardObserver.unobserve(entry.target);
      }
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
  revealCards.forEach((el) => cardObserver.observe(el));

  const headerBar = document.querySelector('header, nav');
  let scrollTicking = false;
  window.addEventListener('scroll', () => {
    if (!scrollTicking) {
      window.requestAnimationFrame(() => {
        const scrollMax = document.documentElement.scrollHeight - window.innerHeight;
        const progress = scrollMax > 0 ? Math.min(100, Math.max(0, (window.scrollY / scrollMax) * 100)) : 0;
        document.getElementById('readProgress').style.width = progress + '%';
        if (headerBar) {
          headerBar.classList.toggle('lf-nav-glass', window.scrollY > 14);
        }
        scrollTicking = false;
      });
      scrollTicking = true;
    }
  }, { passive: true });
</script>

<?php include __DIR__ . '/footer.php'; ?>