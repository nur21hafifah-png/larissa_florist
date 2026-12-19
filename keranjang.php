<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/koneksi.php';

function lfl_keranjang_e($val): string {
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function lfl_is_admin(): bool {
    if (function_exists('is_admin') && is_admin()) {
        return true;
    }
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user)) {
        return false;
    }
    $role = strtolower(trim((string)($user['role'] ?? $user['level'] ?? '')));
    return $role === 'admin';
}

$isAdmin     = lfl_is_admin();
$currentUser = $_SESSION['user'] ?? null;
$idUser      = is_array($currentUser) ? (int)($currentUser['id_user'] ?? $currentUser['id'] ?? 0) : 0;

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Kunci keras di sisi server: admin tidak boleh menambah keranjang, mengubah, atau checkout
    if ($isAdmin) {
        $_SESSION['flash_error'] = 'Akun admin tidak dapat melakukan checkout atau belanja. Silakan keluar lalu masuk sebagai pelanggan.';
        header('Location: keranjang.php');
        exit;
    }

    $isAddCartAction = isset($_POST['add_to_cart'])
        || isset($_POST['tambah_keranjang'])
        || (($_POST['aksi'] ?? '') === 'add_to_cart');

    $isCheckoutAction = isset($_POST['checkout'])
        || isset($_POST['proses_checkout'])
        || isset($_POST['buat_pesanan'])
        || (($_POST['aksi'] ?? '') === 'checkout');

    if ($isAddCartAction) {
        $idProduk = (int)($_POST['id_produk'] ?? $_POST['add_to_cart'] ?? $_POST['tambah_keranjang'] ?? 0);
        $qty      = max(1, (int)($_POST['qty'] ?? 1));
        $ucapan   = trim((string)($_POST['ucapan'] ?? ''));

        if ($idProduk > 0) {
            if (!isset($_SESSION['keranjang'][$idProduk])) {
                $_SESSION['keranjang'][$idProduk] = [
                    'qty'    => $qty,
                    'ucapan' => $ucapan,
                ];
            } else {
                $_SESSION['keranjang'][$idProduk]['qty'] = (int)($_SESSION['keranjang'][$idProduk]['qty'] ?? 0) + $qty;
                if ($ucapan !== '') {
                    $_SESSION['keranjang'][$idProduk]['ucapan'] = $ucapan;
                }
            }
            $_SESSION['flash_success'] = 'Produk berhasil ditambahkan ke keranjang.';
        }
        header('Location: keranjang.php');
        exit;
    }

    if (isset($_POST['hapus_item'])) {
        $idHapus = (int)$_POST['hapus_item'];
        unset($_SESSION['keranjang'][$idHapus]);
        $_SESSION['flash_success'] = 'Item dihapus dari keranjang.';
        header('Location: keranjang.php');
        exit;
    }

    if (isset($_POST['update_qty']) && is_array($_POST['qty'] ?? null)) {
        foreach ($_POST['qty'] as $idProd => $qVal) {
            $idInt  = (int)$idProd;
            $qtyInt = (int)$qVal;
            if ($idInt <= 0) {
                continue;
            }
            if ($qtyInt <= 0) {
                unset($_SESSION['keranjang'][$idInt]);
            } elseif (isset($_SESSION['keranjang'][$idInt])) {
                $_SESSION['keranjang'][$idInt]['qty'] = $qtyInt;
            }
        }
        $_SESSION['flash_success'] = 'Jumlah keranjang diperbarui.';
        header('Location: keranjang.php');
        exit;
    }

    if ($isCheckoutAction) {
        if ($idUser <= 0) {
            $_SESSION['redirect_after_login'] = 'keranjang.php';
            header('Location: login.php?tab=login&redirect=keranjang.php');
            exit;
        }

        if (empty($_SESSION['keranjang'])) {
            $_SESSION['flash_error'] = 'Keranjang masih kosong.';
            header('Location: keranjang.php');
            exit;
        }

        $alamatKirim  = trim((string)($_POST['alamat_pengiriman'] ?? ''));
        $metodeBayar  = trim((string)($_POST['metode_pembayaran'] ?? 'QRIS'));
        $catatanOrder = trim((string)($_POST['catatan'] ?? ''));

        if ($alamatKirim === '') {
            $_SESSION['flash_error'] = 'Alamat pengiriman wajib diisi.';
            header('Location: keranjang.php');
            exit;
        }

        $items      = [];
        $subtotal   = 0;
        $ongkirFlat = 20000;

        foreach ($_SESSION['keranjang'] as $idProd => $rowCart) {
            $idInt  = (int)$idProd;
            $qtyInt = max(1, (int)($rowCart['qty'] ?? 1));
            $stmtP  = $koneksi->prepare("SELECT * FROM produk WHERE id_produk = ? OR id = ? LIMIT 1");
            $prod   = null;
            if ($stmtP) {
                $stmtP->bind_param("ii", $idInt, $idInt);
                $stmtP->execute();
                $prod = $stmtP->get_result()->fetch_assoc();
                $stmtP->close();
            }

            if ($prod) {
                $harga      = (int)($prod['harga'] ?? 0);
                $namaP      = (string)($prod['nama_produk'] ?? $prod['nama'] ?? 'Produk');
                $subtotal  += ($harga * $qtyInt);
                $items[] = [
                    'id_produk' => (int)($prod['id_produk'] ?? $prod['id'] ?? $idInt),
                    'nama'      => $namaP,
                    'harga'     => $harga,
                    'qty'       => $qtyInt,
                    'ucapan'    => (string)($rowCart['ucapan'] ?? ''),
                ];
            }
        }

        if (empty($items)) {
            $_SESSION['flash_error'] = 'Produk di keranjang tidak ditemukan.';
            header('Location: keranjang.php');
            exit;
        }

        $totalBayar = $subtotal + $ongkirFlat;
        $statusAwal = 'Menunggu Pembayaran';

        $stmtOrd = $koneksi->prepare("INSERT INTO pesanan (id_user, total_harga, ongkir, metode_pembayaran, alamat_pengiriman, catatan, status) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmtOrd) {
            $stmtOrd->bind_param("iiissss", $idUser, $totalBayar, $ongkirFlat, $metodeBayar, $alamatKirim, $catatanOrder, $statusAwal);
            if ($stmtOrd->execute()) {
                $idPesanan = (int)$stmtOrd->insert_id;
                $stmtOrd->close();

                $stmtDet = $koneksi->prepare("INSERT INTO detail_pesanan (id_pesanan, id_produk, qty, harga, ucapan) VALUES (?, ?, ?, ?, ?)");
                if ($stmtDet) {
                    foreach ($items as $it) {
                        $stmtDet->bind_param("iiiis", $idPesanan, $it['id_produk'], $it['qty'], $it['harga'], $it['ucapan']);
                        $stmtDet->execute();
                    }
                    $stmtDet->close();
                }

                $_SESSION['keranjang'] = [];
                $_SESSION['flash_success'] = 'Pesanan #' . $idPesanan . ' berhasil dibuat.';
                header('Location: pesanan.php');
                exit;
            }
            $_SESSION['flash_error'] = 'Gagal membuat pesanan: ' . $stmtOrd->error;
            $stmtOrd->close();
        } else {
            $_SESSION['flash_error'] = 'Query pesanan belum sesuai dengan struktur tabel: ' . $koneksi->error;
        }

        header('Location: keranjang.php');
        exit;
    }
}

$flashError   = (string)($_SESSION['flash_error'] ?? '');
$flashSuccess = (string)($_SESSION['flash_success'] ?? '');
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$keranjangView = [];
$subtotalView  = 0;
$ongkirFlat    = 20000;

if (!$isAdmin) {
    foreach ($_SESSION['keranjang'] as $idProd => $rowCart) {
        $idInt  = (int)$idProd;
        $qtyInt = max(1, (int)($rowCart['qty'] ?? 1));
        $stmtP  = $koneksi->prepare("SELECT * FROM produk WHERE id_produk = ? OR id = ? LIMIT 1");
        $prod   = null;
        if ($stmtP) {
            $stmtP->bind_param("ii", $idInt, $idInt);
            $stmtP->execute();
            $prod = $stmtP->get_result()->fetch_assoc();
            $stmtP->close();
        }
        if ($prod) {
            $harga = (int)($prod['harga'] ?? 0);
            $total = $harga * $qtyInt;
            $subtotalView += $total;
            $keranjangView[] = [
                'id'     => (int)($prod['id_produk'] ?? $prod['id'] ?? $idInt),
                'nama'   => (string)($prod['nama_produk'] ?? $prod['nama'] ?? 'Produk'),
                'harga'  => $harga,
                'qty'    => $qtyInt,
                'ucapan' => (string)($rowCart['ucapan'] ?? ''),
                'total'  => $total,
            ];
        }
    }
}

$pageTitle = 'Keranjang - Larissa Florist';
include __DIR__ . '/header.php';
?>

<main class="max-w-5xl mx-auto px-4 py-10 space-y-6">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h1 class="font-editorial text-3xl font-bold text-charcoal">Keranjang Belanja</h1>
      <p class="text-xs sm:text-sm text-charcoal/65">Ongkir flat area Jabodetabek Rp 20.000 • QRIS Instan &amp; COD.</p>
    </div>
    <a href="katalog.php" class="text-xs sm:text-sm font-semibold text-crimsonrose hover:underline">
      &larr; Lanjut Belanja
    </a>
  </div>

  <?php if ($flashError !== ''): ?>
    <div class="px-4 py-3 rounded-xl bg-red-50 border border-red-200 text-red-700 text-xs sm:text-sm font-semibold">
      <?= lfl_keranjang_e($flashError) ?>
    </div>
  <?php endif; ?>

  <?php if ($flashSuccess !== ''): ?>
    <div class="px-4 py-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold">
      <?= lfl_keranjang_e($flashSuccess) ?>
    </div>
  <?php endif; ?>

  <?php if ($isAdmin): ?>
    <div class="bg-white border border-amber-300 rounded-2xl p-6 shadow-sm space-y-3">
      <div class="text-xs font-bold uppercase tracking-wider text-amber-700">Mode Admin Aktif</div>
      <h2 class="font-editorial text-2xl font-bold text-charcoal">Checkout Dinonaktifkan untuk Admin</h2>
      <p class="text-sm text-charcoal/75">
        Akun <strong>Admin Larissa</strong> hanya digunakan untuk mengelola toko, stok, dan pesanan—tidak dapat melakukan checkout.
      </p>
      <div class="flex flex-wrap gap-3 pt-1 text-xs sm:text-sm font-semibold">
        <a href="admin.php" class="px-4 py-2.5 rounded-xl bg-charcoal text-white hover:bg-black transition">
          Buka Dashboard Admin
        </a>
        <a href="logout.php" class="px-4 py-2.5 rounded-xl border border-blush bg-ivory text-charcoal hover:bg-petal transition">
          Keluar &amp; Masuk Pelanggan
        </a>
        <a href="katalog.php" class="px-4 py-2.5 rounded-xl border border-blush text-charcoal/80 hover:bg-petal transition">
          Kembali ke Katalog
        </a>
      </div>
    </div>
  <?php elseif (empty($keranjangView)): ?>
    <div class="bg-white border border-blush rounded-2xl p-8 text-center space-y-3 shadow-sm">
      <p class="text-sm text-charcoal/70">Keranjang kamu masih kosong.</p>
      <a href="katalog.php" class="inline-flex px-5 py-2.5 rounded-xl bg-crimsonrose text-white text-xs sm:text-sm font-semibold hover:bg-crimsonhover transition">
        Lihat Katalog Bunga
      </a>
    </div>
  <?php else: ?>
    <div class="grid lg:grid-cols-12 gap-6 items-start">
      <form method="POST" class="lg:col-span-7 bg-white border border-blush rounded-2xl p-5 shadow-sm space-y-4">
        <div class="divide-y divide-blush/70">
          <?php foreach ($keranjangView as $item): ?>
            <div class="py-3.5 flex items-center justify-between gap-4 text-xs sm:text-sm">
              <div class="space-y-0.5">
                <div class="font-semibold text-charcoal"><?= lfl_keranjang_e($item['nama']) ?></div>
                <div class="text-charcoal/65">Rp <?= number_format($item['harga'], 0, ',', '.') ?> / item</div>
                <?php if ($item['ucapan'] !== ''): ?>
                  <div class="text-[11px] text-crimsonrose">Ucapan: <?= lfl_keranjang_e($item['ucapan']) ?></div>
                <?php endif; ?>
              </div>
              <div class="flex items-center gap-2">
                <input type="number" min="0" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['qty'] ?>"
                       class="w-16 px-2 py-1.5 rounded-lg border border-blush text-center">
                <button type="submit" name="hapus_item" value="<?= (int)$item['id'] ?>"
                        class="px-2.5 py-1.5 rounded-lg border border-red-200 text-red-600 hover:bg-red-50 text-xs font-semibold">
                  Hapus
                </button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
        <button type="submit" name="update_qty" value="1"
                class="px-4 py-2 rounded-xl border border-blush bg-ivory text-charcoal text-xs font-semibold hover:bg-petal transition">
          Perbarui Jumlah
        </button>
      </form>

      <form method="POST" class="lg:col-span-5 bg-white border border-blush rounded-2xl p-5 shadow-sm space-y-4 text-xs sm:text-sm">
        <h2 class="font-editorial text-xl font-bold text-charcoal">Ringkasan &amp; Checkout</h2>
        <div class="space-y-1.5 border-b border-blush/70 pb-3">
          <div class="flex justify-between"><span>Subtotal</span><span>Rp <?= number_format($subtotalView, 0, ',', '.') ?></span></div>
          <div class="flex justify-between"><span>Ongkir (Jabodetabek)</span><span>Rp <?= number_format($ongkirFlat, 0, ',', '.') ?></span></div>
          <div class="flex justify-between font-bold text-charcoal text-base pt-1">
            <span>Total</span>
            <span>Rp <?= number_format($subtotalView + $ongkirFlat, 0, ',', '.') ?></span>
          </div>
        </div>

        <div>
          <label for="alamat_pengiriman" class="block font-semibold text-charcoal mb-1">Alamat Pengiriman</label>
          <textarea id="alamat_pengiriman" name="alamat_pengiriman" rows="3" required
                    placeholder="Jl. ..., RT/RW, Kelurahan, Kecamatan, Kota"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-blush bg-ivory/40 focus:bg-white focus:outline-none focus:border-crimsonrose"></textarea>
        </div>

        <div>
          <label for="metode_pembayaran" class="block font-semibold text-charcoal mb-1">Metode Pembayaran</label>
          <select id="metode_pembayaran" name="metode_pembayaran"
                  class="w-full px-3.5 py-2.5 rounded-xl border border-blush bg-ivory/40 focus:bg-white focus:outline-none focus:border-crimsonrose">
            <option value="QRIS">QRIS Instan</option>
            <option value="COD">COD (Bayar di Tempat)</option>
          </select>
        </div>

        <div>
          <label for="catatan" class="block font-semibold text-charcoal mb-1">Catatan (Opsional)</label>
          <input id="catatan" type="text" name="catatan" placeholder="Contoh: kirim sebelum jam 14.00"
                 class="w-full px-3.5 py-2.5 rounded-xl border border-blush bg-ivory/40 focus:bg-white focus:outline-none focus:border-crimsonrose">
        </div>

        <button type="submit" name="checkout" value="1"
                class="w-full py-3 px-4 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white font-semibold transition">
          Checkout Sekarang &rarr;
        </button>
      </form>
    </div>
  <?php endif; ?>
</main>

<?php include __DIR__ . '/footer.php'; ?>