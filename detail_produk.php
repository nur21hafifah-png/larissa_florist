<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/koneksi.php';

function det_e($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function det_rupiah($angka): string {
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}

function det_img($gambar): string {
    if (!empty($gambar) && file_exists(__DIR__ . '/uploads/' . $gambar)) {
        return 'uploads/' . det_e($gambar);
    }
    return 'uploads/velvet_blush.svg';
}

function det_is_admin(): bool {
    if (function_exists('is_admin') && is_admin()) {
        return true;
    }
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        return false;
    }
    return strtolower(trim((string)($user['role'] ?? $user['level'] ?? ''))) === 'admin';
}

$isAdminDetail = det_is_admin();

$idProduk = (int)($_GET['id'] ?? $_POST['id_produk'] ?? 0);
if ($idProduk <= 0) {
    header('Location: katalog.php');
    exit;
}

$produk = null;
$stmt = $koneksi->prepare("SELECT * FROM produk WHERE id_produk = ? LIMIT 1");
if ($stmt) {
    $stmt->bind_param("i", $idProduk);
    $stmt->execute();
    $res = $stmt->get_result();
    $produk = $res ? $res->fetch_assoc() : null;
    $stmt->close();
}

if (!$produk) {
    header('Location: katalog.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($isAdminDetail) {
        $_SESSION['flash_error'] = 'Akun admin tidak dapat menambahkan produk ke keranjang.';
        header('Location: detail_produk.php?id=' . $idProduk);
        exit;
    }

    $qty    = max(1, (int)($_POST['qty'] ?? 1));
    $ucapan = trim((string)($_POST['ucapan'] ?? ''));
    $stok   = (int)($produk['stok'] ?? 0);

    if ($stok <= 0) {
        $_SESSION['flash_error'] = 'Maaf, stok produk ini sedang habis.';
    } else {
        if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
            $_SESSION['keranjang'] = [];
        }

        $existing = $_SESSION['keranjang'][$idProduk] ?? null;
        $qtyLama  = is_array($existing) ? (int)($existing['qty'] ?? 0) : (int)$existing;
        $qtyBaru  = min($stok, $qtyLama + $qty);

        $_SESSION['keranjang'][$idProduk] = [
            'id_produk'   => (int)$produk['id_produk'],
            'nama_produk' => (string)($produk['nama_produk'] ?? ''),
            'harga'       => (int)($produk['harga'] ?? 0),
            'gambar'      => (string)($produk['gambar'] ?? ''),
            'qty'         => $qtyBaru,
            'ucapan'      => $ucapan !== '' ? $ucapan : (is_array($existing) ? (string)($existing['ucapan'] ?? '') : ''),
        ];
        $_SESSION['flash_sukses'] = ($produk['nama_produk'] ?? 'Produk') . ' berhasil ditambahkan ke keranjang.';
    }

    header('Location: detail_produk.php?id=' . $idProduk);
    exit;
}

$flashSukses = (string)($_SESSION['flash_sukses'] ?? '');
$flashError  = (string)($_SESSION['flash_error'] ?? '');
unset($_SESSION['flash_sukses'], $_SESSION['flash_error']);

$namaProduk = (string)($produk['nama_produk'] ?? 'Produk');
$kategori   = (string)($produk['kategori'] ?? 'Buket');
$harga      = (int)($produk['harga'] ?? 0);
$stok       = (int)($produk['stok'] ?? 0);
$deskripsi  = (string)($produk['deskripsi'] ?? '');
$imgSrc     = det_img($produk['gambar'] ?? '');

$pageTitle = $namaProduk;
include __DIR__ . '/header.php';
?>

<main class="max-w-5xl mx-auto px-4 sm:px-6 py-9 space-y-6">
  <a href="katalog.php" class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-charcoal/75 hover:text-crimsonrose">
    &larr; Kembali ke Katalog
  </a>

  <?php if ($flashSukses !== ''): ?>
    <div class="px-4 py-3 rounded-xl bg-petal border border-crimsonrose/30 text-crimsonrose text-xs sm:text-sm font-semibold">
      <?= det_e($flashSukses) ?>
    </div>
  <?php endif; ?>

  <?php if ($flashError !== ''): ?>
    <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-semibold">
      <?= det_e($flashError) ?>
    </div>
  <?php endif; ?>

  <section class="bg-white border border-blush rounded-3xl p-5 sm:p-8 shadow-sm grid md:grid-cols-12 gap-7 items-start">
    <div class="md:col-span-5">
      <div class="aspect-[4/5] rounded-2xl overflow-hidden bg-petal border border-blush/60">
        <img src="<?= $imgSrc ?>" alt="<?= det_e($namaProduk) ?>" class="w-full h-full object-cover object-center block">
      </div>
    </div>

    <div class="md:col-span-7 space-y-4">
      <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
        <span class="px-3 py-1 rounded-full bg-petal text-crimsonrose font-semibold"><?= det_e($kategori) ?></span>
        <span class="font-semibold <?= $stok > 0 ? 'text-charcoal/70' : 'text-red-600' ?>">
          Stok Tersedia: <?= $stok ?>
        </span>
      </div>

      <div>
        <h1 class="font-editorial text-3xl font-bold text-charcoal"><?= det_e($namaProduk) ?></h1>
        <p class="text-xl font-bold text-crimsonrose tabular-price mt-1"><?= det_rupiah($harga) ?></p>
      </div>

      <p class="text-sm text-charcoal/75 leading-relaxed"><?= det_e($deskripsi) ?></p>

      <?php if ($isAdminDetail): ?>
        <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs sm:text-sm space-y-2">
          <div class="font-bold">Mode Admin Aktif</div>
          <p>Fitur keranjang dan checkout disembunyikan untuk akun pengelola.</p>
          <div class="flex flex-wrap gap-3 pt-1 font-semibold">
            <a href="admin.php" class="underline">Kelola di Dashboard Admin</a>
            <a href="katalog.php" class="underline">Kembali ke Katalog</a>
          </div>
        </div>
      <?php else: ?>
        <form method="POST" class="space-y-4 pt-2">
          <input type="hidden" name="id_produk" value="<?= $idProduk ?>">

          <div>
            <label for="qty" class="block text-xs font-semibold text-charcoal mb-1">Jumlah Buket</label>
            <input id="qty" type="number" name="qty" min="1" max="<?= max(1, $stok) ?>" value="1"
                   <?= $stok <= 0 ? 'disabled' : '' ?>
                   class="w-28 px-3.5 py-2 rounded-xl border border-blush bg-ivory/40 text-sm focus:outline-none focus:border-crimsonrose">
          </div>

          <div>
            <label for="ucapan" class="block text-xs font-semibold text-charcoal mb-1">Kartu Ucapan (Opsional)</label>
            <textarea id="ucapan" name="ucapan" rows="3" placeholder="Tulis pesan ucapan untuk penerima..."
                      <?= $stok <= 0 ? 'disabled' : '' ?>
                      class="w-full px-3.5 py-2.5 rounded-xl border border-blush bg-ivory/40 text-sm focus:outline-none focus:border-crimsonrose"></textarea>
          </div>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <?php if ($stok > 0): ?>
              <button type="submit" class="px-5 py-2.5 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white text-xs sm:text-sm font-semibold transition">
                + Masukkan ke Keranjang
              </button>
            <?php else: ?>
              <button type="button" disabled class="px-5 py-2.5 rounded-xl bg-gray-100 text-gray-400 text-xs sm:text-sm font-semibold cursor-not-allowed">
                Stok Habis
              </button>
            <?php endif; ?>

            <a href="keranjang.php" class="px-5 py-2.5 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs sm:text-sm font-semibold transition">
              Lihat Keranjang
            </a>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </section>
</main>

<?php include __DIR__ . '/footer.php'; ?>
