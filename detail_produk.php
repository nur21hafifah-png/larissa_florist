<?php
require_once 'koneksi.php';

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

$idProduk = (int)($_GET['id'] ?? $_POST['id_produk'] ?? 0);
if ($idProduk <= 0) {
    header("Location: index.php#katalog");
    exit;
}

$stmt = $koneksi->prepare("SELECT id_produk, nama_produk, harga, stok, gambar, deskripsi FROM produk WHERE id_produk = ?");
$stmt->bind_param("i", $idProduk);
$stmt->execute();
$produk = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$produk) {
    $pageTitle = "Produk Tidak Ditemukan";
    include 'header.php';
    echo '<main class="max-w-3xl mx-auto px-4 sm:px-6 py-14 text-center space-y-4">';
    echo '<h1 class="font-editorial text-2xl font-bold text-charcoal">Produk Tidak Ditemukan</h1>';
    echo '<p class="text-xs text-charcoal/70">Buket yang kamu cari tidak tersedia atau sudah dihapus.</p>';
    echo '<a href="index.php#katalog" class="inline-block px-4 py-2 rounded-lg bg-crimsonrose text-white text-xs font-semibold">Kembali ke Katalog</a>';
    echo '</main>';
    include 'footer.php';
    exit;
}

$errorDetail = '';
$stokTersedia = (int)($produk['stok'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_ke_keranjang'])) {
    $qtyInput = max(1, (int)($_POST['qty'] ?? 1));
    $ucapanInput = trim($_POST['ucapan'] ?? '');

    if ($stokTersedia <= 0) {
        $errorDetail = "Maaf, stok buket ini sedang habis.";
    } else {
        $qtyFinal = min($stokTersedia, $qtyInput);
        $namaFix = $produk['nama_produk'] ?? 'Buket';
        $hargaFix = (int)($produk['harga'] ?? 0);
        $gambarFix = $produk['gambar'] ?? '';

        if (isset($_SESSION['keranjang'][$idProduk])) {
            $existingQty = (int)($_SESSION['keranjang'][$idProduk]['qty'] ?? 0);
            $_SESSION['keranjang'][$idProduk]['qty'] = min($stokTersedia, $existingQty + $qtyFinal);
            $_SESSION['keranjang'][$idProduk]['nama'] = $namaFix;
            $_SESSION['keranjang'][$idProduk]['harga'] = $hargaFix;
            $_SESSION['keranjang'][$idProduk]['gambar'] = $gambarFix;
            if ($ucapanInput !== '') {
                $_SESSION['keranjang'][$idProduk]['ucapan'] = $ucapanInput;
            }
        } else {
            $_SESSION['keranjang'][$idProduk] = [
                'id_produk' => $idProduk,
                'nama'      => $namaFix,
                'harga'     => $hargaFix,
                'gambar'    => $gambarFix,
                'qty'       => $qtyFinal,
                'ucapan'    => $ucapanInput
            ];
        }

        header("Location: keranjang.php");
        exit;
    }
}

$ucapanAwal = $_SESSION['keranjang'][$idProduk]['ucapan'] ?? '';
$pageTitle = ($produk['nama_produk'] ?? 'Detail Produk') . " - Detail Buket";
include 'header.php';
?>

  <main class="max-w-4xl mx-auto px-4 sm:px-6 py-10">
    <div class="mb-5">
      <a href="index.php#katalog" class="inline-block px-3.5 py-2 rounded-lg bg-white border border-blush text-xs font-semibold hover:bg-petal">
        &larr; Kembali ke Katalog
      </a>
    </div>

    <?php if ($errorDetail !== ''): ?>
      <div class="mb-5 p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
        <?= e($errorDetail) ?>
      </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-blush p-5 sm:p-6 grid md:grid-cols-12 gap-6 items-start">
      <div class="md:col-span-5">
        <img src="<?= produk_img_src($produk['gambar'] ?? '') ?>"
             alt="<?= e($produk['nama_produk'] ?? 'Buket') ?>"
             class="w-full h-72 sm:h-80 rounded-xl object-cover bg-petal border border-blush">
      </div>

      <div class="md:col-span-7 space-y-4">
        <div>
          <h1 class="font-editorial text-2xl font-bold text-charcoal"><?= e($produk['nama_produk'] ?? 'Buket') ?></h1>
          <p class="text-lg font-bold text-crimsonrose tabular-price mt-1"><?= rupiah((int)($produk['harga'] ?? 0)) ?></p>
          <p class="text-xs text-charcoal/65 mt-1">Stok tersedia: <strong class="text-charcoal"><?= $stokTersedia ?></strong> buket</p>
        </div>

        <p class="text-xs text-charcoal/80 leading-relaxed border-t border-blush pt-3">
          <?= nl2br(e($produk['deskripsi'] ?? 'Rangkaian bunga segar pilihan dari Larissa Florist.')) ?>
        </p>

        <form method="POST" class="space-y-3.5 border-t border-blush pt-4">
          <input type="hidden" name="id_produk" value="<?= $idProduk ?>">

          <div class="w-32">
            <label for="qty" class="block text-[11px] font-semibold text-charcoal/75 mb-1">Jumlah Buket</label>
            <input id="qty" type="number" name="qty" min="1" max="<?= max(1, $stokTersedia) ?>" value="1"
                   <?= $stokTersedia <= 0 ? 'disabled' : '' ?>
                   class="w-full px-3 py-2 rounded-lg border border-blush text-xs tabular-price">
          </div>

          <div>
            <label for="ucapan" class="block text-[11px] font-semibold text-charcoal/75 mb-1">Ucapan / Kartu Ucapan (Opsional)</label>
            <textarea id="ucapan" name="ucapan" rows="3" placeholder="Tulis pesan kartu ucapan untuk buket ini..."
                      class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs"><?= e($ucapanAwal) ?></textarea>
          </div>

          <button type="submit" name="simpan_ke_keranjang" <?= $stokTersedia <= 0 ? 'disabled' : '' ?>
                  class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-crimsonrose hover:bg-crimsonhover disabled:opacity-50 text-white text-xs font-semibold">
            + Masukkan ke Keranjang
          </button>
        </form>
      </div>
    </div>
  </main>

<?php include 'footer.php'; ?>