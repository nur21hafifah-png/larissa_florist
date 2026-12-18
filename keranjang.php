<?php
require_once 'koneksi.php';

if (!isset($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

if (isset($_GET['tambah'])) {
    $idAdd = (int)$_GET['tambah'];
    $stmt = $koneksi->prepare("SELECT id_produk, nama_produk, harga, stok, gambar FROM produk WHERE id_produk = ?");
    $stmt->bind_param("i", $idAdd);
    $stmt->execute();
    $prod = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($prod && (int)$prod['stok'] > 0) {
        if (isset($_SESSION['keranjang'][$idAdd])) {
            $_SESSION['keranjang'][$idAdd]['qty'] = min((int)$prod['stok'], $_SESSION['keranjang'][$idAdd]['qty'] + 1);
        } else {
            $_SESSION['keranjang'][$idAdd] = [
                'id_produk' => (int)$prod['id_produk'],
                'nama'      => $prod['nama_produk'],
                'harga'     => (int)$prod['harga'],
                'gambar'    => $prod['gambar'],
                'qty'       => 1,
                'ucapan'    => ''
            ];
        }
    }
    header("Location: keranjang.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_cart'])) {
    $id = (int)($_POST['id_produk'] ?? 0);
    $aksi = $_POST['aksi_cart'];
    if (isset($_SESSION['keranjang'][$id])) {
        if ($aksi === 'tambah') {
            $cekStok = $koneksi->prepare("SELECT stok FROM produk WHERE id_produk = ?");
            $cekStok->bind_param("i", $id);
            $cekStok->execute();
            $dataStok = $cekStok->get_result()->fetch_assoc();
            $cekStok->close();

            $stokTersedia = (int)($dataStok['stok'] ?? 0);
            if ($stokTersedia > (int)$_SESSION['keranjang'][$id]['qty']) {
                $_SESSION['keranjang'][$id]['qty']++;
            }
        } elseif ($aksi === 'kurang') {
            $_SESSION['keranjang'][$id]['qty']--;
            if ($_SESSION['keranjang'][$id]['qty'] <= 0) {
                unset($_SESSION['keranjang'][$id]);
            }
        } elseif ($aksi === 'hapus') {
            unset($_SESSION['keranjang'][$id]);
        }
    }
    header("Location: keranjang.php");
    exit;
}

$errorCheckout = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buat_pesanan'])) {
    if (empty($_SESSION['keranjang'])) {
        $errorCheckout = "Keranjang belanja masih kosong. Pilih buket terlebih dahulu.";
    } else {
        $nama = trim($_POST['nama_penerima'] ?? '');
        $noHp = trim($_POST['no_hp'] ?? '');
        $alamat = trim($_POST['alamat'] ?? '');
        $tanggal = trim($_POST['tanggal_kirim'] ?? '');
        $slotWaktu = trim($_POST['slot_waktu'] ?? 'Pagi (09.00 - 12.00 WIB)');
        $metode = ($_POST['metode_bayar'] ?? 'QRIS') === 'COD' ? 'COD' : 'QRIS';
        $ucapan = trim($_POST['kartu_ucapan'] ?? '');

        if ($nama === '' || $noHp === '' || $alamat === '' || $tanggal === '') {
            $errorCheckout = "Mohon lengkapi nama penerima, nomor WhatsApp, alamat pengiriman, dan tanggal kirim.";
        } else {
            $ongkir = 20000;
            $kode = "LRS-" . random_int(100000, 999999);
            $idUser = $_SESSION['user']['id_user'] ?? null;
            $status = ($metode === 'QRIS') ? 'Sedang Dirangkai' : 'Menunggu Pembayaran';

            // Kunci dan periksa stok di dalam transaksi agar tidak terjadi overselling.
            $koneksi->begin_transaction();
            try {
                $subtotal = 0;
                $itemsDesc = [];
                $produkTerkunci = [];

                $stmtCek = $koneksi->prepare(
                    "SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? FOR UPDATE"
                );

                foreach ($_SESSION['keranjang'] as $it) {
                    $pid = (int)$it['id_produk'];
                    $qty = (int)$it['qty'];

                    if ($qty < 1) {
                        throw new RuntimeException("Jumlah produk di keranjang tidak valid.");
                    }

                    $stmtCek->bind_param("i", $pid);
                    $stmtCek->execute();
                    $produk = $stmtCek->get_result()->fetch_assoc();

                    if (!$produk) {
                        throw new RuntimeException("Salah satu produk sudah tidak tersedia. Silakan periksa keranjang.");
                    }

                    if ((int)$produk['stok'] < $qty) {
                        throw new RuntimeException(
                            "Stok " . $produk['nama_produk'] . " tidak mencukupi. Stok tersedia: " . (int)$produk['stok'] . ". Silakan kurangi jumlah pesanan."
                        );
                    }

                    $produkTerkunci[] = ['id' => $pid, 'qty' => $qty];
                    $subtotal += (int)$produk['harga'] * $qty;

                    $line = $produk['nama_produk'] . " (" . $qty . "x)";
                    if (!empty($it['ucapan'])) {
                        $line .= ' [Ucapan: "' . $it['ucapan'] . '"]';
                    }
                    $itemsDesc[] = $line;
                }
                $stmtCek->close();

                if ($ucapan !== '') {
                    $itemsDesc[] = 'Catatan/Ucapan: "' . $ucapan . '"';
                }

                $detailStr = implode(", ", $itemsDesc);
                $totalBayar = $subtotal + $ongkir;

                $stmt = $koneksi->prepare("INSERT INTO pesanan (kode_pesanan, id_user, nama_penerima, no_hp, alamat, tanggal_kirim, slot_waktu, metode_bayar, detail_item, subtotal, ongkir, total_bayar, status_pesanan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sisssssssiiis", $kode, $idUser, $nama, $noHp, $alamat, $tanggal, $slotWaktu, $metode, $detailStr, $subtotal, $ongkir, $totalBayar, $status);
                $stmt->execute();
                $stmt->close();

                $stmtStok = $koneksi->prepare(
                    "UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?"
                );

                foreach ($produkTerkunci as $item) {
                    $q = $item['qty'];
                    $pid = $item['id'];
                    $stmtStok->bind_param("iii", $q, $pid, $q);
                    $stmtStok->execute();

                    if ($stmtStok->affected_rows !== 1) {
                        throw new RuntimeException("Stok berubah saat checkout. Silakan ulangi pesanan.");
                    }
                }
                $stmtStok->close();

                $koneksi->commit();
                $_SESSION['keranjang'] = [];
                header("Location: pesanan.php?kode=" . urlencode($kode));
                exit;
            } catch (Throwable $e) {
                $koneksi->rollback();
                $errorCheckout = $e instanceof RuntimeException
                    ? $e->getMessage()
                    : "Terjadi kesalahan saat menyimpan pesanan. Silakan coba kembali.";
            }
        }
    }
}

$subtotal = 0;
foreach ($_SESSION['keranjang'] as $it) {
    $subtotal += (int)$it['harga'] * (int)$it['qty'];
}
$ongkir = empty($_SESSION['keranjang']) ? 0 : 20000;
$total = $subtotal + $ongkir;

$defaultMetode = (($_GET['bayar'] ?? '') === 'COD') ? 'COD' : 'QRIS';
$rekomendasi = $koneksi->query("SELECT id_produk, nama_produk, harga, gambar FROM produk WHERE stok > 0 ORDER BY id_produk ASC LIMIT 4");

$pageTitle = "Keranjang & Checkout";
include 'header.php';
?>

  <main class="max-w-5xl mx-auto px-4 sm:px-6 py-10">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
      <div>
        <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-charcoal">Keranjang &amp; Checkout</h1>
        <p class="text-xs text-charcoal/65 mt-0.5">Atur jumlah buket, isi alamat pengiriman, dan pilih metode pembayaran QRIS atau COD.</p>
      </div>
      <a href="index.php#katalog" class="px-4 py-2 rounded-lg bg-white border border-blush text-xs font-semibold hover:bg-petal">
        &larr; Tambah Buket Lain
      </a>
    </div>

    <?php if ($errorCheckout !== ''): ?>
      <div class="mb-5 p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
        <?= e($errorCheckout) ?>
      </div>
    <?php endif; ?>

    <?php if (empty($_SESSION['keranjang'])): ?>
      <div class="bg-white rounded-2xl border border-blush p-8 space-y-6">
        <div class="text-center space-y-2">
          <h2 class="font-editorial text-xl font-bold">Keranjang Belanja Masih Kosong</h2>
          <p class="text-xs text-charcoal/65">Pilih langsung salah satu buket di bawah ini atau kembali ke katalog lengkap.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
          <?php if ($rekomendasi): ?>
            <?php while ($rk = $rekomendasi->fetch_assoc()): ?>
              <div class="border border-blush rounded-xl p-3 flex flex-col justify-between bg-ivory">
                <div>
                  <img src="<?= produk_img_src($rk['gambar']) ?>" alt="<?= e($rk['nama_produk']) ?>" class="w-full h-32 rounded-lg object-cover bg-petal mb-2.5">
                  <p class="font-editorial text-sm font-bold text-charcoal"><?= e($rk['nama_produk']) ?></p>
                  <p class="text-xs font-bold text-crimsonrose tabular-price mt-0.5"><?= rupiah($rk['harga']) ?></p>
                </div>
                <a href="keranjang.php?tambah=<?= (int)$rk['id_produk'] ?>" class="mt-3 block text-center py-2 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">
                  + Pilih Buket Ini
                </a>
              </div>
            <?php endwhile; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php else: ?>
      <div class="grid lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-3">
          <?php foreach ($_SESSION['keranjang'] as $id => $it): ?>
            <?php $lineSubtotal = (int)$it['harga'] * (int)$it['qty']; ?>
            <div class="bg-white rounded-2xl border border-blush p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
              <div class="flex items-center gap-3.5">
                <img src="<?= produk_img_src($it['gambar'] ?? '') ?>" alt="<?= e($it['nama']) ?>" class="w-16 h-16 rounded-xl object-cover bg-petal shrink-0">
                <div>
                  <h3 class="font-editorial text-base font-bold text-charcoal"><?= e($it['nama']) ?></h3>
                  <p class="text-xs text-charcoal/65 tabular-price"><?= rupiah($it['harga']) ?> / buket</p>
                  <p class="text-xs font-bold text-crimsonrose tabular-price mt-0.5">Subtotal: <?= rupiah($lineSubtotal) ?></p>
                  <?php if (!empty($it['ucapan'])): ?>
                    <p class="text-[11px] text-charcoal/70 italic mt-1 bg-petal/70 px-2 py-0.5 rounded">Ucapan: "<?= e($it['ucapan']) ?>"</p>
                  <?php endif; ?>
                </div>
              </div>

              <form method="POST" class="flex items-center gap-2 self-end sm:self-center">
                <input type="hidden" name="id_produk" value="<?= (int)$id ?>">
                <button type="submit" name="aksi_cart" value="kurang" class="w-8 h-8 rounded-lg border border-blush text-xs font-bold hover:bg-petal">-</button>
                <span class="w-7 text-center text-xs font-bold tabular-price"><?= (int)$it['qty'] ?></span>
                <button type="submit" name="aksi_cart" value="tambah" class="w-8 h-8 rounded-lg border border-blush text-xs font-bold hover:bg-petal">+</button>
                <button type="submit" name="aksi_cart" value="hapus" class="ml-1.5 px-2.5 py-1.5 rounded-lg border border-red-200 text-xs text-red-600 hover:bg-red-50">Hapus</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="lg:col-span-5 bg-white rounded-2xl border border-blush p-5 space-y-4">
          <h2 class="font-editorial text-lg font-bold border-b border-blush pb-2.5">Pengiriman &amp; Pembayaran</h2>
          <form method="POST" class="space-y-3">
            <div>
              <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Nama Penerima</label>
              <input type="text" name="nama_penerima" required value="<?= e($_SESSION['user']['nama'] ?? '') ?>" placeholder="Nama lengkap penerima" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs">
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Nomor WhatsApp</label>
              <input type="tel" name="no_hp" required value="<?= e($_SESSION['user']['no_hp'] ?? '') ?>" placeholder="08xxxxxxxxxx" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs">
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Alamat Pengiriman Lengkap</label>
              <textarea name="alamat" rows="2" required placeholder="Jalan, nomor rumah, kelurahan, patokan..." class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs"></textarea>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
              <div>
                <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Tanggal Kirim</label>
                <input type="date" name="tanggal_kirim" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>" required class="w-full px-3 py-2 rounded-lg border border-blush text-xs">
              </div>
              <div>
                <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Slot Waktu Kirim</label>
                <select name="slot_waktu" class="w-full px-2.5 py-2 rounded-lg border border-blush text-xs">
                  <option value="Pagi (09.00 - 12.00 WIB)">Pagi (09.00 - 12.00)</option>
                  <option value="Siang (12.00 - 15.00 WIB)">Siang (12.00 - 15.00)</option>
                  <option value="Sore (15.00 - 19.00 WIB)">Sore (15.00 - 19.00)</option>
                </select>
              </div>
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Metode Pembayaran</label>
              <div class="grid grid-cols-2 gap-2">
                <label class="cursor-pointer border border-blush rounded-lg p-2.5 flex items-center gap-2 text-xs font-semibold hover:bg-petal/50">
                  <input type="radio" name="metode_bayar" value="QRIS" <?= $defaultMetode === 'QRIS' ? 'checked' : '' ?> onchange="togglePaymentBox('QRIS')">
                  <span>QRIS Instan</span>
                </label>
                <label class="cursor-pointer border border-blush rounded-lg p-2.5 flex items-center gap-2 text-xs font-semibold hover:bg-petal/50">
                  <input type="radio" name="metode_bayar" value="COD" <?= $defaultMetode === 'COD' ? 'checked' : '' ?> onchange="togglePaymentBox('COD')">
                  <span>COD (Bayar di Tempat)</span>
                </label>
              </div>
            </div>

            <div id="qrisPreviewBox" class="<?= $defaultMetode === 'COD' ? 'hidden' : '' ?> p-3.5 rounded-xl bg-petal border border-blush text-center space-y-2">
              <p class="text-xs font-bold text-crimsonrose">Scan QRIS Larissa Florist</p>
              <div class="w-28 h-28 mx-auto bg-white p-2 rounded-lg border border-blush flex items-center justify-center">
                <svg viewBox="0 0 100 100" class="w-full h-full fill-charcoal" aria-label="QRIS Code">
                  <rect x="6" y="6" width="26" height="26" fill="none" stroke="#261D21" stroke-width="5"/>
                  <rect x="13" y="13" width="12" height="12"/>
                  <rect x="68" y="6" width="26" height="26" fill="none" stroke="#261D21" stroke-width="5"/>
                  <rect x="75" y="13" width="12" height="12"/>
                  <rect x="6" y="68" width="26" height="26" fill="none" stroke="#261D21" stroke-width="5"/>
                  <rect x="13" y="75" width="12" height="12"/>
                  <rect x="42" y="10" width="8" height="8"/><rect x="54" y="18" width="8" height="8"/>
                  <rect x="10" y="42" width="10" height="8"/><rect x="26" y="46" width="12" height="8"/>
                  <rect x="44" y="44" width="12" height="12" fill="#A62C5B"/>
                  <rect x="64" y="42" width="10" height="10"/><rect x="82" y="46" width="10" height="8"/>
                  <rect x="44" y="66" width="8" height="12"/><rect x="60" y="70" width="14" height="8"/>
                  <rect x="78" y="66" width="12" height="12"/><rect x="66" y="84" width="24" height="8"/>
                </svg>
              </div>
              <p class="text-[11px] text-charcoal/70">Nominal bayar: <strong class="text-crimsonrose tabular-price"><?= rupiah($total) ?></strong></p>
            </div>

            <div id="codPreviewBox" class="<?= $defaultMetode === 'COD' ? '' : 'hidden' ?> p-3.5 rounded-xl bg-petal border border-blush text-xs space-y-1">
              <p class="font-bold text-crimsonrose">Bayar di Tempat (COD)</p>
              <p class="text-[11px] text-charcoal/75 leading-relaxed">Siapkan uang pas sebesar <strong class="tabular-price"><?= rupiah($total) ?></strong> saat kurir Larissa Florist tiba di alamat tujuan.</p>
            </div>

            <div>
              <label class="block text-[11px] font-semibold text-charcoal/75 mb-1">Kartu Ucapan / Request Khusus</label>
              <textarea name="kartu_ucapan" rows="2" placeholder="<?= isset($_GET['custom']) ? 'Tulis request warna bunga, pita, atau kartu ucapan...' : 'Pesan kartu ucapan (opsional)...' ?>" class="w-full px-3.5 py-2 rounded-lg border border-blush text-xs"></textarea>
            </div>

            <div class="border-t border-blush pt-3 space-y-1.5 text-xs">
              <div class="flex justify-between"><span>Subtotal Produk</span><span class="tabular-price"><?= rupiah($subtotal) ?></span></div>
              <div class="flex justify-between"><span>Ongkos Kirim (Flat)</span><span class="tabular-price"><?= rupiah($ongkir) ?></span></div>
              <div class="flex justify-between font-bold text-sm text-crimsonrose pt-1.5 border-t border-blush/60">
                <span>Total Bayar</span>
                <span class="tabular-price"><?= rupiah($total) ?></span>
              </div>
            </div>

            <button type="submit" name="buat_pesanan" class="w-full py-2.5 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">
              Konfirmasi &amp; Buat Pesanan
            </button>
          </form>
        </div>
      </div>
    <?php endif; ?>
  </main>

  <script>
    function togglePaymentBox(mode) {
      const qrisBox = document.getElementById('qrisPreviewBox');
      const codBox = document.getElementById('codPreviewBox');
      if (mode === 'QRIS') {
        qrisBox.classList.remove('hidden');
        codBox.classList.add('hidden');
      } else {
        qrisBox.classList.add('hidden');
        codBox.classList.remove('hidden');
      }
    }
  </script>

<?php include 'footer.php'; ?>
