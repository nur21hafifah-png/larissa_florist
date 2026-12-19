<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/koneksi.php';

function kat_e($val) {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function kat_rupiah($angka) {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

function kat_img($gambar) {
    if (!empty($gambar) && file_exists(__DIR__ . '/uploads/' . $gambar)) {
        return 'uploads/' . kat_e($gambar);
    }
    return 'uploads/velvet_blush.svg';
}

function kat_is_admin_session(): bool {
    if (function_exists('is_admin') && is_admin()) {
        return true;
    }
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        return false;
    }
    return strtolower(trim((string)($user['role'] ?? $user['level'] ?? ''))) === 'admin';
}

function kat_skor_rekomendasi(array $item): int {
    $skor = 0;

    foreach (['is_rekomendasi', 'rekomendasi', 'is_unggulan', 'unggulan', 'featured'] as $col) {
        if (isset($item[$col]) && (int)$item[$col] === 1) {
            $skor += 100;
            break;
        }
    }

    foreach (['terjual', 'jumlah_terjual', 'sold_count'] as $col) {
        if (isset($item[$col]) && is_numeric($item[$col])) {
            $skor += min(50, (int)$item[$col]);
            break;
        }
    }

    $stok = (int)($item['stok'] ?? 0);
    if ($stok > 0) {
        $skor += 25;
        $skor += min(15, $stok);
    }

    return $skor;
}

$isAdminCatalog = kat_is_admin_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'tambah_keranjang') {
    if ($isAdminCatalog) {
        $_SESSION['flash_error'] = 'Akun admin tidak dapat menambahkan produk ke keranjang.';
    } else {
        $idProduk = (int)($_POST['id_produk'] ?? 0);
        $qty      = max(1, (int)($_POST['qty'] ?? 1));

        if ($idProduk > 0) {
            $stmt = $koneksi->prepare("SELECT id_produk, nama_produk, harga, stok, gambar FROM produk WHERE id_produk = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param("i", $idProduk);
                if ($stmt->execute()) {
                    $resP = $stmt->get_result();
                    $prod = $resP ? $resP->fetch_assoc() : null;
                    if ($prod) {
                        $stokTersedia = (int)($prod['stok'] ?? 0);
                        if ($stokTersedia <= 0) {
                            $_SESSION['flash_error'] = 'Maaf, stok ' . $prod['nama_produk'] . ' sedang habis.';
                        } else {
                            if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
                                $_SESSION['keranjang'] = [];
                            }
                            $qtyLama = 0;
                            if (isset($_SESSION['keranjang'][$idProduk])) {
                                $itemLama = $_SESSION['keranjang'][$idProduk];
                                $qtyLama = is_array($itemLama) ? (int)($itemLama['qty'] ?? 1) : (int)$itemLama;
                            }
                            $qtyBaru = min($stokTersedia, $qtyLama + $qty);
                            $_SESSION['keranjang'][$idProduk] = [
                                'id_produk'   => (int)$prod['id_produk'],
                                'nama_produk' => (string)$prod['nama_produk'],
                                'harga'       => (int)$prod['harga'],
                                'gambar'      => (string)($prod['gambar'] ?? ''),
                                'qty'         => $qtyBaru
                            ];
                            $_SESSION['flash_sukses'] = $prod['nama_produk'] . ' berhasil ditambahkan ke keranjang.';
                        }
                    }
                }
                $stmt->close();
            }
        }
    }

    $redirectUrl = $_SERVER['REQUEST_URI'] ?? 'katalog.php';
    header("Location: " . $redirectUrl);
    exit;
}

$flashSukses = $_SESSION['flash_sukses'] ?? '';
$flashError  = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_sukses'], $_SESSION['flash_error']);

$kategoriAktif = trim($_GET['kategori'] ?? 'Semua');
$cariKata      = trim($_GET['cari'] ?? '');
$urutanRaw     = strtolower(trim((string)($_GET['urutan'] ?? 'rekomendasi')));
$allowedUrutan = ['rekomendasi', 'harga_rendah', 'harga_tinggi', 'nama_az'];
$urutan        = in_array($urutanRaw, $allowedUrutan, true) ? $urutanRaw : 'rekomendasi';

$allProduk = [];
$resAll = $koneksi->query("SELECT * FROM produk ORDER BY id_produk ASC");
if ($resAll) {
    while ($row = $resAll->fetch_assoc()) {
        $allProduk[] = $row;
    }
}

$kategoriCounts = [
    'Semua'       => count($allProduk),
    'Buket Mawar' => 0,
    'Wisuda'      => 0,
    'Bloom Box'   => 0,
    'Wedding'     => 0,
];

foreach ($allProduk as $item) {
    $kat = trim((string)($item['kategori'] ?? ''));
    if ($kat !== '') {
        if (!isset($kategoriCounts[$kat])) {
            $kategoriCounts[$kat] = 0;
        }
        $kategoriCounts[$kat]++;
    }
}

$filteredProduk = array_filter($allProduk, function ($item) use ($kategoriAktif, $cariKata) {
    $kat  = trim((string)($item['kategori'] ?? ''));
    $nama = (string)($item['nama_produk'] ?? '');
    $desk = (string)($item['deskripsi'] ?? '');

    if ($kategoriAktif !== '' && strcasecmp($kategoriAktif, 'Semua') !== 0) {
        if (strcasecmp($kat, $kategoriAktif) !== 0) {
            return false;
        }
    }

    if ($cariKata !== '') {
        $matchNama = stripos($nama, $cariKata) !== false;
        $matchDesk = stripos($desk, $cariKata) !== false;
        $matchKat  = stripos($kat, $cariKata) !== false;
        if (!$matchNama && !$matchDesk && !$matchKat) {
            return false;
        }
    }

    return true;
});

$filteredProduk = array_values($filteredProduk);

if ($urutan === 'harga_rendah') {
    usort($filteredProduk, function ($a, $b) {
        return ((int)($a['harga'] ?? 0)) <=> ((int)($b['harga'] ?? 0));
    });
} elseif ($urutan === 'harga_tinggi') {
    usort($filteredProduk, function ($a, $b) {
        return ((int)($b['harga'] ?? 0)) <=> ((int)($a['harga'] ?? 0));
    });
} elseif ($urutan === 'nama_az') {
    usort($filteredProduk, function ($a, $b) {
        return strcasecmp((string)($a['nama_produk'] ?? ''), (string)($b['nama_produk'] ?? ''));
    });
} else {
    usort($filteredProduk, function ($a, $b) {
        $skorA = kat_skor_rekomendasi($a);
        $skorB = kat_skor_rekomendasi($b);
        if ($skorA !== $skorB) {
            return $skorB <=> $skorA;
        }
        return ((int)($a['id_produk'] ?? 0)) <=> ((int)($b['id_produk'] ?? 0));
    });
}

$filterChipsHtml = '';
foreach ($kategoriCounts as $katName => $jmlKat) {
    $isActiveKat = (strcasecmp($kategoriAktif, $katName) === 0);
    $queryArr = [];
    if (strcasecmp($katName, 'Semua') !== 0) {
        $queryArr['kategori'] = $katName;
    }
    if ($cariKata !== '') {
        $queryArr['cari'] = $cariKata;
    }
    if ($urutan !== 'rekomendasi') {
        $queryArr['urutan'] = $urutan;
    }
    $hrefKat = 'katalog.php' . (!empty($queryArr) ? '?' . http_build_query($queryArr) : '');
    $clsChip = $isActiveKat
        ? 'bg-crimsonrose text-white shadow-sm'
        : 'bg-white text-charcoal/80 border border-blush hover:bg-petal';

    $filterChipsHtml .= '<a href="' . kat_e($hrefKat) . '" class="kat-btn px-3.5 py-1.5 rounded-full text-xs font-semibold tabular-price ' . $clsChip . '">'
        . kat_e($katName) . ' (' . (int)$jmlKat . ')</a>';
}

$cardsHtml = '';
if (empty($filteredProduk)) {
    $cardsHtml = '<div class="kat-enter bg-white border border-blush rounded-2xl p-10 text-center space-y-3">'
        . '<p class="text-sm font-semibold text-charcoal">Tidak ada rangkaian bunga yang sesuai dengan filter ini.</p>'
        . '<a href="katalog.php" class="kat-btn inline-block px-4 py-2 rounded-xl bg-crimsonrose text-white text-xs font-semibold">Tampilkan Semua Buket</a>'
        . '</div>';
} else {
    $cardsHtml .= '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">';
    $idx = 0;
    foreach ($filteredProduk as $pr) {
        $idP    = (int)($pr['id_produk'] ?? 0);
        $namaP  = kat_e($pr['nama_produk'] ?? '');
        $katP   = kat_e($pr['kategori'] ?? '');
        $hargaP = kat_rupiah((int)($pr['harga'] ?? 0));
        $stokP  = (int)($pr['stok'] ?? 0);
        $deskP  = kat_e($pr['deskripsi'] ?? '');
        $imgSrc = kat_img($pr['gambar'] ?? '');
        $delay  = min($idx * 65, 390);
        $idx++;

        $stokCls = $stokP <= 0 ? 'text-red-600' : 'text-charcoal/65';
        $actionGridCls = $isAdminCatalog ? 'grid-cols-1' : 'grid-cols-2';
        $actionBtnHtml = '';

        if (!$isAdminCatalog) {
            $actionBtnHtml = $stokP > 0
                ? '<form method="POST" class="m-0">'
                    . '<input type="hidden" name="aksi" value="tambah_keranjang">'
                    . '<input type="hidden" name="id_produk" value="' . $idP . '">'
                    . '<input type="hidden" name="qty" value="1">'
                    . '<button type="submit" class="kat-btn w-full py-2 px-3 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">+ Keranjang</button>'
                    . '</form>'
                : '<button type="button" disabled class="w-full py-2 px-3 rounded-xl bg-gray-100 text-gray-400 text-xs font-semibold cursor-not-allowed">Stok Habis</button>';
        }

        $cardsHtml .= '<article style="animation-delay: ' . $delay . 'ms;" class="kat-card-anim bg-white border border-blush rounded-2xl p-4 flex flex-col justify-between gap-4">'
            . '<div class="space-y-3">'
            . '<div class="flex items-center justify-between text-[11.5px]">'
            . '<span class="font-medium text-charcoal/60">' . $katP . '</span>'
            . '<span class="font-semibold tabular-price ' . $stokCls . '">Stok: ' . $stokP . '</span>'
            . '</div>'
            . '<div class="kat-thumb-wrap aspect-[4/3]">'
            . '<img src="' . $imgSrc . '" alt="' . $namaP . '" class="w-full h-full object-cover object-center block" loading="lazy">'
            . '</div>'
            . '<div class="flex items-baseline justify-between gap-2 pt-1">'
            . '<h2 class="font-editorial text-lg font-bold text-charcoal leading-snug">' . $namaP . '</h2>'
            . '<span class="text-sm font-bold text-crimsonrose tabular-price shrink-0">' . $hargaP . '</span>'
            . '</div>'
            . '<p class="text-xs text-charcoal/65 leading-relaxed line-clamp-2">' . $deskP . '</p>'
            . '</div>'
            . '<div class="grid ' . $actionGridCls . ' gap-2.5 pt-2 border-t border-blush/60">'
            . '<a href="detail.produk.php?id=' . $idP . '" class="kat-btn py-2 px-3 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs font-semibold text-center">Detail &amp; Ucapan</a>'
            . $actionBtnHtml
            . '</div>'
            . '</article>';
    }
    $cardsHtml .= '</div>';
}

$pageTitle = "Katalog Bunga & Buket";
include __DIR__ . '/header.php';
?>

<style>
  :root {
    --kat-ease: cubic-bezier(0.22, 1, 0.36, 1);
  }

  @keyframes katRiseIn {
    0% {
      opacity: 0;
      transform: translateY(16px) scale(0.99);
    }
    100% {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  }

  .kat-enter {
    animation: katRiseIn 0.55s var(--kat-ease) both;
  }

  .kat-card-anim {
    animation: katRiseIn 0.6s var(--kat-ease) both;
    transition: transform 0.28s var(--kat-ease),
                box-shadow 0.28s var(--kat-ease),
                border-color 0.24s ease;
  }

  .kat-card-anim:hover {
    transform: translateY(-5px);
    box-shadow: 0 20px 36px -18px rgba(139, 34, 68, 0.24);
    border-color: #dfa8bc;
  }

  .kat-thumb-wrap {
    overflow: hidden;
    border-radius: 14px;
    background: #fdf2f6;
  }

  .kat-thumb-wrap img {
    transition: transform 0.42s var(--kat-ease);
  }

  .kat-card-anim:hover .kat-thumb-wrap img {
    transform: scale(1.05);
  }

  .kat-btn {
    transition: transform 0.18s var(--kat-ease),
                background-color 0.2s ease,
                box-shadow 0.2s ease,
                border-color 0.2s ease;
  }

  .kat-btn:hover {
    transform: translateY(-1.5px);
  }

  .kat-btn:active {
    transform: translateY(0) scale(0.97);
  }

  @media (prefers-reduced-motion: reduce) {
    .kat-enter,
    .kat-card-anim,
    .kat-thumb-wrap img,
    .kat-btn {
      animation: none !important;
      transition: none !important;
      transform: none !important;
    }
  }
</style>

<main class="max-w-6xl mx-auto px-4 sm:px-6 py-9 space-y-6">
  <?php if ($flashSukses !== ''): ?>
    <div class="kat-enter px-4 py-3 rounded-xl bg-petal border border-crimsonrose/30 text-crimsonrose text-xs font-semibold">
      <?= kat_e($flashSukses) ?>
    </div>
  <?php endif; ?>

  <?php if ($flashError !== ''): ?>
    <div class="kat-enter px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
      <?= kat_e($flashError) ?>
    </div>
  <?php endif; ?>

  <div class="kat-enter flex flex-col lg:flex-row lg:items-end justify-between gap-4">
    <div>
      <span class="block text-[10.5px] font-bold uppercase tracking-[0.16em] text-crimsonrose/80">Halaman Katalog</span>
      <h1 class="font-editorial text-3xl sm:text-4xl font-bold text-charcoal mt-1">Katalog Bunga &amp; Buket</h1>
      <p class="text-xs sm:text-sm text-charcoal/65 mt-1 tabular-price">
        Menampilkan <strong><?= count($filteredProduk) ?></strong> rangkaian tersedia.
      </p>
    </div>

    <form method="GET" class="flex flex-wrap sm:flex-nowrap items-center gap-2">
      <?php if ($kategoriAktif !== '' && strcasecmp($kategoriAktif, 'Semua') !== 0): ?>
        <input type="hidden" name="kategori" value="<?= kat_e($kategoriAktif) ?>">
      <?php endif; ?>
      <select name="urutan" onchange="this.form.submit()" aria-label="Urutan katalog"
              class="kat-btn px-3.5 py-2.5 rounded-xl bg-white border border-blush text-xs font-medium text-charcoal focus:outline-none focus:border-crimsonrose">
        <option value="rekomendasi" <?= $urutan === 'rekomendasi' ? 'selected' : '' ?>>Urutan: Rekomendasi</option>
        <option value="harga_rendah" <?= $urutan === 'harga_rendah' ? 'selected' : '' ?>>Harga: Terendah</option>
        <option value="harga_tinggi" <?= $urutan === 'harga_tinggi' ? 'selected' : '' ?>>Harga: Tertinggi</option>
        <option value="nama_az" <?= $urutan === 'nama_az' ? 'selected' : '' ?>>Nama: A &ndash; Z</option>
      </select>

      <input type="text" name="cari" value="<?= kat_e($cariKata) ?>" placeholder="Cari buket..."
             class="w-full sm:w-48 px-3.5 py-2.5 rounded-xl bg-white border border-blush text-xs text-charcoal focus:outline-none focus:border-crimsonrose">

      <button type="submit" class="kat-btn px-4 py-2.5 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold shrink-0">
        Cari
      </button>
    </form>
  </div>

  <div class="kat-enter flex flex-wrap items-center gap-2" style="animation-delay: 80ms;">
    <?= $filterChipsHtml ?>
  </div>

  <?= $cardsHtml ?>
</main>

<?php include __DIR__ . '/footer.php'; ?>