<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/koneksi.php';

if (!function_exists('lf_contains')) {
    function lf_contains($haystack, $needle): bool {
        if (!is_string($haystack) || !is_string($needle)) {
            return false;
        }
        return $needle === '' || stripos($haystack, $needle) !== false;
    }
}

if (!function_exists('lf_e')) {
    function lf_e($val): string {
        if (function_exists('e')) {
            return (string)e($val);
        }
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('lf_rupiah')) {
    function lf_rupiah($angka): string {
        if (function_exists('rupiah')) {
            return (string)rupiah((int)$angka);
        }
        return 'Rp ' . number_format((int)$angka, 0, ',', '.');
    }
}

if (!function_exists('lf_is_admin')) {
    function lf_is_admin(): bool {
        if (function_exists('is_admin')) {
            return (bool)is_admin();
        }
        return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
    }
}

if (!lf_is_admin()) {
    header("Location: login.php");
    exit;
}

$tab = $_GET['tab'] ?? 'ringkasan';
$allowedTabs = ['ringkasan', 'produk', 'pesanan', 'pelanggan', 'laporan'];
if (!in_array($tab, $allowedTabs, true)) {
    $tab = 'ringkasan';
}

$tglDari   = $_GET['dari'] ?? date('Y-01-01');
$tglSampai = $_GET['sampai'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglDari)) {
    $tglDari = date('Y-01-01');
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglSampai)) {
    $tglSampai = date('Y-m-d');
}

$pesanSukses = '';
$pesanError  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah_produk') {
        $nama      = trim($_POST['nama_produk'] ?? '');
        $kategori  = trim($_POST['kategori'] ?? 'Buket Mawar');
        $harga     = max(0, (int)($_POST['harga'] ?? 0));
        $stok      = max(0, (int)($_POST['stok'] ?? 0));
        $deskripsi = trim($_POST['deskripsi'] ?? '');
        $gambar    = trim($_POST['gambar'] ?? '');

        if ($nama === '' || $harga <= 0) {
            $pesanError = 'Nama produk dan harga wajib diisi dengan benar.';
        } else {
            $stmt = $koneksi->prepare("INSERT INTO produk (nama_produk, kategori, harga, stok, deskripsi, gambar) VALUES (?, ?, ?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssiiss", $nama, $kategori, $harga, $stok, $deskripsi, $gambar);
                if ($stmt->execute()) {
                    $pesanSukses = 'Produk baru berhasil ditambahkan ke katalog.';
                } else {
                    $pesanError = 'Gagal menyimpan produk: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $pesanError = 'Query tambah produk gagal disiapkan: ' . $koneksi->error;
            }
        }
        $tab = 'produk';
    } elseif ($aksi === 'update_stok') {
        $idProd   = (int)($_POST['id_produk'] ?? 0);
        $stokBaru = max(0, (int)($_POST['stok'] ?? 0));
        if ($idProd > 0) {
            $stmt = $koneksi->prepare("UPDATE produk SET stok = ? WHERE id_produk = ?");
            if ($stmt) {
                $stmt->bind_param("ii", $stokBaru, $idProd);
                if ($stmt->execute()) {
                    $pesanSukses = 'Stok produk diperbarui menjadi ' . $stokBaru . ' unit.';
                } else {
                    $pesanError = 'Gagal memperbarui stok: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $pesanError = 'Query update stok gagal disiapkan: ' . $koneksi->error;
            }
        }
        $tab = 'produk';
    } elseif ($aksi === 'tambah_stok') {
        $idProd    = (int)($_POST['id_produk'] ?? 0);
        $jumlahAdd = max(1, (int)($_POST['jumlah_tambah'] ?? 1));
        if ($idProd > 0) {
            $stmt = $koneksi->prepare("UPDATE produk SET stok = stok + ? WHERE id_produk = ?");
            if ($stmt) {
                $stmt->bind_param("ii", $jumlahAdd, $idProd);
                if ($stmt->execute()) {
                    $pesanSukses = 'Stok berhasil ditambahkan sebanyak +' . $jumlahAdd . ' unit.';
                } else {
                    $pesanError = 'Gagal menambah stok: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $pesanError = 'Query tambah stok gagal disiapkan: ' . $koneksi->error;
            }
        }
        $tab = 'produk';
    } elseif ($aksi === 'hapus_produk') {
        $idProd = (int)($_POST['id_produk'] ?? 0);
        if ($idProd > 0) {
            $stmt = $koneksi->prepare("DELETE FROM produk WHERE id_produk = ?");
            if ($stmt) {
                $stmt->bind_param("i", $idProd);
                if ($stmt->execute()) {
                    $pesanSukses = 'Produk telah dihapus dari katalog butik.';
                } else {
                    $pesanError = 'Gagal menghapus produk: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $pesanError = 'Query hapus produk gagal disiapkan: ' . $koneksi->error;
            }
        }
        $tab = 'produk';
    } elseif ($aksi === 'update_status_pesanan') {
        $idOrder    = (int)($_POST['id_pesanan'] ?? 0);
        $statusBaru = trim($_POST['status'] ?? 'Sedang Dirangkai');
        if ($idOrder > 0 && $statusBaru !== '') {
            $stmt = $koneksi->prepare("UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?");
            if ($stmt) {
                $stmt->bind_param("si", $statusBaru, $idOrder);
                if ($stmt->execute()) {
                    $pesanSukses = 'Status pesanan berhasil diperbarui.';
                } else {
                    $pesanError = 'Gagal memperbarui status: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $pesanError = 'Query status pesanan gagal disiapkan: ' . $koneksi->error;
            }
        }
        $tab = 'pesanan';
    }
}

$totalProduk = 0;
$resProdukCnt = $koneksi->query("SELECT COUNT(*) AS jml FROM produk");
if ($resProdukCnt && ($row = $resProdukCnt->fetch_assoc())) {
    $totalProduk = (int)$row['jml'];
}

$totalPesanan    = 0;
$pendapatanKotor = 0;
$totalPendapatan = 0;
$totalOngkirLap  = 0;
$qrisCount       = 0;
$codCount        = 0;
$pesananRows     = [];
$pemasukanHarian = [];

$resPesanan = $koneksi->query("SELECT * FROM pesanan ORDER BY id_pesanan DESC");
if ($resPesanan) {
    while ($pRow = $resPesanan->fetch_assoc()) {
        $pesananRows[] = $pRow;
        $totalPesanan++;

        $st       = strtolower((string)($pRow['status_pesanan'] ?? $pRow['status'] ?? ''));
        $tot      = (int)($pRow['total_bayar'] ?? $pRow['total'] ?? 0);
        $subtotal = (int)($pRow['subtotal'] ?? 0);
        $ongkir   = (int)($pRow['ongkir'] ?? 0);
        $kotorRow = $tot > 0 ? $tot : ($subtotal + $ongkir);
        $isBatal  = lf_contains($st, 'batal');

        if (!$isBatal) {
            $pendapatanKotor += $kotorRow;
            $totalOngkirLap  += $ongkir;

            $bersihRow = $tot > 0 ? max(0, $tot - $ongkir) : max(0, $subtotal);
            $totalPendapatan += $bersihRow;

            $tglRaw = (string)($pRow['dibuat_pada'] ?? $pRow['tanggal_kirim'] ?? '');
            $tglKey = $tglRaw !== '' ? date('d M', strtotime($tglRaw)) : '14 Dec';
            if (!isset($pemasukanHarian[$tglKey])) {
                $pemasukanHarian[$tglKey] = 0;
            }
            $pemasukanHarian[$tglKey] += $bersihRow;
        }

        $metode = strtoupper(trim((string)($pRow['metode_bayar'] ?? $pRow['metode_pembayaran'] ?? $pRow['metode'] ?? '')));
        if (lf_contains($metode, 'QRIS')) {
            $qrisCount++;
        } elseif (lf_contains($metode, 'COD') || lf_contains($metode, 'TEMPAT')) {
            $codCount++;
        }
    }
} elseif (!empty($koneksi->error)) {
    $pesanError = ($pesanError ? $pesanError . ' | ' : '') . 'Info pesanan: ' . $koneksi->error;
}

$selisihKeuangan = max(0, $pendapatanKotor - ($totalPendapatan + $totalOngkirLap));

$laporanRows = [];
foreach ($pesananRows as $ordItem) {
    $stItem = strtolower((string)($ordItem['status_pesanan'] ?? $ordItem['status'] ?? ''));
    if (lf_contains($stItem, 'batal')) {
        continue;
    }
    $rawDate = (string)($ordItem['dibuat_pada'] ?? $ordItem['tanggal_kirim'] ?? '');
    $ymdDate = $rawDate !== '' ? date('Y-m-d', strtotime($rawDate)) : date('Y-m-d');
    if ($ymdDate >= $tglDari && $ymdDate <= $tglSampai) {
        $laporanRows[] = $ordItem;
    }
}

$lapJumlahTransaksi = count($laporanRows);
$lapTotalPenjualan  = 0;
$lapTotalOngkir     = 0;
$rekapProdukMap     = [];

$detailTableExists = false;
$resChkDetail = $koneksi->query("SHOW TABLES LIKE 'detail_pesanan'");
if ($resChkDetail && $resChkDetail->num_rows > 0) {
    $detailTableExists = true;
}

if ($detailTableExists) {
    $detailRes = $koneksi->query("SELECT dp.*, pr.nama_produk, pr.harga AS harga_produk, ps.status_pesanan, ps.dibuat_pada
                                  FROM detail_pesanan dp
                                  LEFT JOIN produk pr ON pr.id_produk = dp.id_produk
                                  LEFT JOIN pesanan ps ON ps.id_pesanan = dp.id_pesanan");
    if ($detailRes) {
        while ($dRow = $detailRes->fetch_assoc()) {
            $stDet = strtolower((string)($dRow['status_pesanan'] ?? ''));
            if (lf_contains($stDet, 'batal')) {
                continue;
            }
            $rawDet = (string)($dRow['dibuat_pada'] ?? '');
            $tglDet = $rawDet !== '' ? date('Y-m-d', strtotime($rawDet)) : date('Y-m-d');
            if ($tglDet < $tglDari || $tglDet > $tglSampai) {
                continue;
            }
            $namaPr = (string)($dRow['nama_produk'] ?? ('Produk #' . ($dRow['id_produk'] ?? '')));
            $qtyPr  = (int)($dRow['jumlah'] ?? $dRow['qty'] ?? 1);
            $hrgPr  = (int)($dRow['harga_satuan'] ?? $dRow['harga'] ?? $dRow['harga_produk'] ?? 0);
            $subPr  = (int)($dRow['subtotal'] ?? ($qtyPr * $hrgPr));

            if (!isset($rekapProdukMap[$namaPr])) {
                $rekapProdukMap[$namaPr] = ['nama' => $namaPr, 'terjual' => 0, 'omzet' => 0];
            }
            $rekapProdukMap[$namaPr]['terjual'] += $qtyPr;
            $rekapProdukMap[$namaPr]['omzet']   += $subPr;
        }
    }
}

foreach ($laporanRows as $lRow) {
    $totL   = (int)($lRow['total_bayar'] ?? $lRow['total'] ?? 0);
    $subL   = (int)($lRow['subtotal'] ?? 0);
    $ongL   = (int)($lRow['ongkir'] ?? 0);
    $kotorL = $totL > 0 ? $totL : ($subL + $ongL);

    $lapTotalPenjualan += $kotorL;
    $lapTotalOngkir    += $ongL;

    if (empty($rekapProdukMap)) {
        $ringkasanItem = trim((string)($lRow['ringkasan_produk'] ?? $lRow['produk'] ?? 'Rangkaian Bunga Larissa'));
        if ($ringkasanItem === '') {
            $ringkasanItem = 'Rangkaian Bunga Larissa';
        }
        $qtyL = max(1, (int)($lRow['jumlah_item'] ?? $lRow['qty'] ?? 1));
        if (!isset($rekapProdukMap[$ringkasanItem])) {
            $rekapProdukMap[$ringkasanItem] = ['nama' => $ringkasanItem, 'terjual' => 0, 'omzet' => 0];
        }
        $rekapProdukMap[$ringkasanItem]['terjual'] += $qtyL;
        $rekapProdukMap[$ringkasanItem]['omzet']   += ($subL > 0 ? $subL : max(0, $kotorL - $ongL));
    }
}

$lapKotor  = $lapTotalPenjualan;
$lapBersih = max(0, $lapTotalPenjualan - $lapTotalOngkir);

usort($rekapProdukMap, static function ($a, $b) {
    return ($b['omzet'] ?? 0) <=> ($a['omzet'] ?? 0);
});

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-keuangan-larissa-' . $tglDari . '-sd-' . $tglSampai . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Kode', 'Tanggal', 'Pelanggan', 'Pembayaran', 'Subtotal', 'Ongkir', 'Total', 'Status']);
    foreach ($laporanRows as $cRow) {
        $cId  = (int)($cRow['id_pesanan'] ?? $cRow['id'] ?? 0);
        $cTot = (int)($cRow['total_bayar'] ?? $cRow['total'] ?? 0);
        $cOng = (int)($cRow['ongkir'] ?? 0);
        $cSub = (int)($cRow['subtotal'] ?? max(0, $cTot - $cOng));
        $rawC = (string)($cRow['dibuat_pada'] ?? '');
        fputcsv($out, [
            $cRow['kode_pesanan'] ?? ('#LF-' . $cId),
            date('d M Y', strtotime($rawC !== '' ? $rawC : date('Y-m-d'))),
            $cRow['nama_penerima'] ?? $cRow['nama_pemesan'] ?? 'Pelanggan',
            $cRow['metode_bayar'] ?? $cRow['metode_pembayaran'] ?? '-',
            $cSub,
            $cOng,
            $cTot,
            $cRow['status_pesanan'] ?? $cRow['status'] ?? 'Selesai'
        ]);
    }
    fclose($out);
    exit;
}

$pemasukanHarian = array_reverse($pemasukanHarian, true);
$chartLabelsPemasukan = array_keys($pemasukanHarian);
$chartValuesPemasukan = array_values($pemasukanHarian);

if (empty($chartValuesPemasukan)) {
    $chartLabelsPemasukan = ['14 Dec'];
    $chartValuesPemasukan = [0];
}

$maxChartVal = !empty($chartValuesPemasukan) ? max($chartValuesPemasukan) : 0;
$suggestedChartMax = $maxChartVal > 1400000 ? (int)ceil(($maxChartVal * 1.2) / 200000) * 200000 : 1400000;

$qrisPct = $totalPesanan > 0 ? round(($qrisCount / $totalPesanan) * 100) : 0;
$codPct  = $totalPesanan > 0 ? round(($codCount / $totalPesanan) * 100) : 0;

$produkRows = [];
$resProdukAll = $koneksi->query("SELECT * FROM produk ORDER BY id_produk ASC");
if ($resProdukAll) {
    while ($pr = $resProdukAll->fetch_assoc()) {
        $produkRows[] = $pr;
    }
}

$pelangganRows = [];
$resPelanggan = $koneksi->query("SELECT * FROM users WHERE role <> 'admin' OR role IS NULL");
if ($resPelanggan) {
    while ($ur = $resPelanggan->fetch_assoc()) {
        $pelangganRows[] = $ur;
    }
}

$pageTitle = "Admin Dashboard";
include __DIR__ . '/header.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,500;0,600;1,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

<style>
  :root {
    --adm-ease: cubic-bezier(0.22, 1, 0.36, 1);
    --adm-serif: 'Lora', Georgia, serif;
    --adm-sans: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
  }

  body {
    font-family: var(--adm-sans);
    background-color: #fdf6f8;
    background-image:
      radial-gradient(circle at 10% 4%, rgba(244, 187, 207, 0.34), transparent 38%),
      radial-gradient(circle at 92% 10%, rgba(139, 34, 68, 0.08), transparent 44%);
    color: #241218;
    overflow-x: hidden;
    -webkit-font-smoothing: antialiased;
  }

  .adm-serif {
    font-family: var(--adm-serif);
    font-weight: 500;
    letter-spacing: -0.01em;
  }

  .adm-eyebrow {
    font-size: 10.5px;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #8b2244;
  }

  .adm-scroll-line {
    position: fixed;
    top: 0;
    left: 0;
    height: 3px;
    width: 0%;
    z-index: 60;
    background: linear-gradient(90deg, #d85a86, #8b2244);
    transition: width 0.12s linear;
    pointer-events: none;
  }

  @keyframes admRiseIn {
    0% { opacity: 0; transform: translateY(12px); }
    100% { opacity: 1; transform: translateY(0); }
  }

  @keyframes admBarGrow {
    0% { transform: scaleX(0); transform-origin: left center; }
    100% { transform: scaleX(1); transform-origin: left center; }
  }

  .adm-anim-in { animation: admRiseIn 0.58s var(--adm-ease) both; }
  .adm-bar-anim { animation: admBarGrow 0.85s var(--adm-ease) 0.15s both; }

  .adm-card {
    background: rgba(255, 255, 255, 0.98);
    border: 1px solid #ebd0da;
    border-radius: 22px;
    box-shadow: 0 14px 34px -22px rgba(139, 34, 68, 0.2);
    transition: transform 0.28s var(--adm-ease), box-shadow 0.28s var(--adm-ease), border-color 0.22s ease;
  }

  .adm-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 22px 42px -20px rgba(139, 34, 68, 0.26);
    border-color: #deaec0;
  }

  .adm-btn {
    transition: transform 0.18s var(--adm-ease), box-shadow 0.2s ease, background-color 0.2s ease, border-color 0.2s ease;
  }

  .adm-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 8px 18px -6px rgba(139, 34, 68, 0.26);
  }

  .adm-btn:active { transform: translateY(0) scale(0.98); }

  .adm-row-item {
    transition: background-color 0.2s ease, opacity 0.28s ease, transform 0.28s var(--adm-ease);
  }

  .adm-row-item:hover { background-color: rgba(252, 235, 241, 0.5); }
  .adm-row-removing { opacity: 0 !important; transform: translateX(16px) scale(0.98) !important; }

  .adm-chart-wrap {
    position: relative;
    height: 270px;
    width: 100%;
    padding: 14px 16px 8px;
    border-radius: 18px;
    background: linear-gradient(180deg, rgba(252, 235, 241, 0.34) 0%, rgba(255, 255, 255, 0.85) 100%);
    border: 1px solid #f0d7e0;
  }

  .adm-kpi-grid {
    display: grid;
    grid-template-columns: repeat(1, minmax(0, 1fr));
    gap: 1rem;
  }

  @media (min-width: 640px) {
    .adm-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  }

  @media (min-width: 1280px) {
    .adm-kpi-grid { grid-template-columns: 0.72fr 1.22fr 1.22fr 1fr; }
  }

  .adm-kpi-value {
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
    font-size: clamp(1.15rem, 1.45vw, 1.45rem);
    line-height: 1.25;
  }

  .adm-kpi-value .currency {
    font-size: 0.85em;
    opacity: 0.85;
    margin-right: 3px;
  }

  @media print {
    aside, .no-print, #admScrollBar { display: none !important; }
    .lg\:col-span-9 { grid-column: span 12 / span 12 !important; }
    body { background: #ffffff !important; }
  }

  @media (prefers-reduced-motion: reduce) {
    .adm-anim-in, .adm-bar-anim, .adm-card, .adm-btn, .adm-row-item {
      animation: none !important;
      transition: none !important;
      opacity: 1 !important;
      transform: none !important;
    }
  }
</style>

<div id="admScrollBar" class="adm-scroll-line" aria-hidden="true"></div>

<main class="max-w-6xl mx-auto px-4 sm:px-6 py-8">
  <?php if ($pesanSukses !== ''): ?>
    <div class="adm-anim-in mb-5 px-4 py-3.5 rounded-2xl bg-petal border border-crimsonrose/30 text-crimsonrose text-xs font-semibold">
      <?= lf_e($pesanSukses) ?>
    </div>
  <?php endif; ?>

  <?php if ($pesanError !== ''): ?>
    <div class="adm-anim-in mb-5 px-4 py-3.5 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs font-semibold">
      <?= lf_e($pesanError) ?>
    </div>
  <?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
    <aside class="lg:col-span-3 adm-card adm-anim-in p-5 space-y-5">
      <div class="pb-4 border-b border-blush/80">
        <span class="adm-eyebrow">Atelier &amp; Butik</span>
        <h2 class="adm-serif text-xl font-semibold text-charcoal mt-1 leading-snug">Larissa Rawamangun</h2>
        <p class="text-xs text-charcoal/70 mt-1">Status Operasional: <strong class="text-crimsonrose font-semibold">Buka &bull; Aktif</strong></p>
        <p class="text-[11.5px] text-charcoal/60 mt-2 leading-relaxed">
          Jl. Layur Selatan No.18, Rawamangun, Pulo Gadung, Jakarta Timur 13220
        </p>
      </div>

      <nav class="space-y-2 text-xs font-semibold" aria-label="Menu Admin">
        <a href="admin.php?tab=ringkasan"
           class="adm-btn flex items-center justify-between px-4 py-3 rounded-full <?= $tab === 'ringkasan' ? 'bg-crimsonrose text-white' : 'bg-ivory/80 hover:bg-petal text-charcoal/85 border border-blush/70' ?>">
          <span>Ringkasan Toko</span>
        </a>
        <a href="admin.php?tab=produk"
           class="adm-btn flex items-center justify-between px-4 py-3 rounded-full <?= $tab === 'produk' ? 'bg-crimsonrose text-white' : 'bg-ivory/80 hover:bg-petal text-charcoal/85 border border-blush/70' ?>">
          <span>Kelola Produk</span>
          <span class="px-2.5 py-0.5 rounded-full text-[11px] tabular-price <?= $tab === 'produk' ? 'bg-white/20 text-white' : 'bg-petal text-crimsonrose' ?>"><?= $totalProduk ?></span>
        </a>
        <a href="admin.php?tab=pesanan"
           class="adm-btn flex items-center justify-between px-4 py-3 rounded-full <?= $tab === 'pesanan' ? 'bg-crimsonrose text-white' : 'bg-ivory/80 hover:bg-petal text-charcoal/85 border border-blush/70' ?>">
          <span>Pesanan Masuk</span>
          <span class="px-2.5 py-0.5 rounded-full text-[11px] tabular-price <?= $tab === 'pesanan' ? 'bg-white/20 text-white' : 'bg-petal text-crimsonrose' ?>"><?= $totalPesanan ?></span>
        </a>
        <a href="admin.php?tab=pelanggan"
           class="adm-btn flex items-center justify-between px-4 py-3 rounded-full <?= $tab === 'pelanggan' ? 'bg-crimsonrose text-white' : 'bg-ivory/80 hover:bg-petal text-charcoal/85 border border-blush/70' ?>">
          <span>Data Pelanggan</span>
          <span class="px-2.5 py-0.5 rounded-full text-[11px] tabular-price <?= $tab === 'pelanggan' ? 'bg-white/20 text-white' : 'bg-petal text-crimsonrose' ?>"><?= count($pelangganRows) ?></span>
        </a>
        <a href="admin.php?tab=laporan&amp;dari=<?= urlencode($tglDari) ?>&amp;sampai=<?= urlencode($tglSampai) ?>"
           class="adm-btn flex items-center justify-between px-4 py-3 rounded-full <?= $tab === 'laporan' ? 'bg-crimsonrose text-white' : 'bg-ivory/80 hover:bg-petal text-charcoal/85 border border-blush/70' ?>">
          <span>Laporan Keuangan</span>
          <span class="px-2.5 py-0.5 rounded-full text-[11px] <?= $tab === 'laporan' ? 'bg-white/20 text-white' : 'bg-petal text-crimsonrose' ?>">Rp</span>
        </a>
      </nav>

      <div class="pt-3 border-t border-blush/80 text-[11.5px] text-charcoal/65 space-y-1.5">
        <div class="flex items-center justify-between">
          <span>Ongkir Flat Area</span>
          <strong class="text-charcoal tabular-price">Rp 20.000</strong>
        </div>
        <div class="flex items-center justify-between">
          <span>WhatsApp CS</span>
          <strong class="text-charcoal">0895803160504</strong>
        </div>
      </div>
    </aside>

    <div class="lg:col-span-9 space-y-6">
      <?php if ($tab === 'laporan'): ?>
        <div class="adm-card adm-anim-in p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="adm-eyebrow">Rekap &amp; Analitik</span>
            <h1 class="adm-serif text-2xl sm:text-[32px] font-semibold text-charcoal mt-0.5 leading-tight">Laporan Keuangan</h1>
          </div>
          <a href="admin.php?tab=ringkasan" class="adm-btn px-4 py-2 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs font-semibold shrink-0 no-print">
            &larr; Kembali ke Ringkasan
          </a>
        </div>

        <div class="adm-card adm-anim-in p-5 no-print" style="animation-delay: 50ms;">
          <form method="GET" class="flex flex-wrap items-end gap-3 text-xs">
            <input type="hidden" name="tab" value="laporan">
            <div>
              <label class="block text-[11px] font-semibold text-charcoal/70 mb-1">Dari</label>
              <input type="date" name="dari" value="<?= lf_e($tglDari) ?>" class="px-3.5 py-2 rounded-xl border border-blush bg-white text-charcoal tabular-price">
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-charcoal/70 mb-1">Sampai</label>
              <input type="date" name="sampai" value="<?= lf_e($tglSampai) ?>" class="px-3.5 py-2 rounded-xl border border-blush bg-white text-charcoal tabular-price">
            </div>
            <button type="submit" class="adm-btn px-4 py-2 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white font-semibold cursor-pointer">
              Tampilkan
            </button>
            <a href="admin.php?tab=laporan&amp;dari=<?= urlencode($tglDari) ?>&amp;sampai=<?= urlencode($tglSampai) ?>&amp;export=csv"
               class="adm-btn px-4 py-2 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal font-semibold">
              Export CSV
            </a>
            <button type="button" onclick="window.print()"
                    class="adm-btn px-4 py-2 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal font-semibold cursor-pointer">
              Cetak
            </button>
          </form>
        </div>

        <div class="adm-kpi-grid">
          <div class="adm-card adm-anim-in p-5 min-w-0" style="animation-delay: 80ms;">
            <span class="adm-eyebrow text-charcoal/60 whitespace-nowrap">Jumlah Transaksi</span>
            <p class="adm-serif adm-kpi-value font-semibold text-charcoal mt-1.5"><?= (int)$lapJumlahTransaksi ?></p>
          </div>
          <div class="adm-card adm-anim-in p-5 min-w-0" style="animation-delay: 120ms;">
            <span class="adm-eyebrow text-charcoal/60 whitespace-nowrap">Pendapatan Kotor</span>
            <p class="adm-serif adm-kpi-value font-semibold text-charcoal mt-1.5">
              <span class="currency">Rp</span><?= number_format((int)$lapKotor, 0, ',', '.') ?>
            </p>
          </div>
          <div class="adm-card adm-anim-in p-5 min-w-0" style="animation-delay: 160ms;">
            <span class="adm-eyebrow text-charcoal/60 whitespace-nowrap">Pendapatan Bersih</span>
            <p class="adm-serif adm-kpi-value font-semibold text-crimsonrose mt-1.5">
              <span class="currency">Rp</span><?= number_format((int)$lapBersih, 0, ',', '.') ?>
            </p>
          </div>
          <div class="adm-card adm-anim-in p-5 min-w-0" style="animation-delay: 200ms;">
            <span class="adm-eyebrow text-charcoal/60 whitespace-nowrap">Total Ongkir</span>
            <p class="adm-serif adm-kpi-value font-semibold text-charcoal mt-1.5">
              <span class="currency">Rp</span><?= number_format((int)$lapTotalOngkir, 0, ',', '.') ?>
            </p>
          </div>
        </div>

        <div class="adm-card adm-anim-in p-6 space-y-3.5" style="animation-delay: 230ms;">
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div>
              <span class="adm-eyebrow">Visualisasi Pendapatan</span>
              <h3 class="adm-serif text-xl sm:text-2xl font-semibold text-charcoal mt-0.5">Grafik Pemasukan Toko</h3>
            </div>
          </div>
          <div class="adm-chart-wrap">
            <canvas id="grafikLaporanKeuangan"></canvas>
          </div>
        </div>

        <div class="adm-card adm-anim-in p-6 overflow-x-auto" style="animation-delay: 260ms;">
          <h3 class="adm-serif text-lg sm:text-xl font-semibold text-charcoal mb-4">Rekap per Produk</h3>
          <?php if (empty($rekapProdukMap)): ?>
            <p class="text-xs text-charcoal/60">Belum ada rekap penjualan produk pada rentang tanggal ini.</p>
          <?php else: ?>
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-blush text-[11px] uppercase tracking-wider text-charcoal/60">
                  <th class="py-2.5 pr-3">Produk</th>
                  <th class="py-2.5 px-3 text-right">Terjual</th>
                  <th class="py-2.5 pl-3 text-right">Omzet</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-blush/60">
                <?php foreach ($rekapProdukMap as $rk): ?>
                  <tr class="adm-row-item">
                    <td class="py-3 pr-3 font-medium text-charcoal"><?= lf_e($rk['nama']) ?></td>
                    <td class="py-3 px-3 text-right tabular-price"><?= (int)$rk['terjual'] ?></td>
                    <td class="py-3 pl-3 text-right font-bold text-charcoal tabular-price"><?= lf_rupiah((int)$rk['omzet']) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>

        <div class="adm-card adm-anim-in p-6 overflow-x-auto" style="animation-delay: 290ms;">
          <h3 class="adm-serif text-lg sm:text-xl font-semibold text-charcoal mb-4">Daftar Transaksi</h3>
          <?php if (empty($laporanRows)): ?>
            <p class="text-xs text-charcoal/60">Belum ada transaksi tercatat pada periode ini.</p>
          <?php else: ?>
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-blush text-[11px] uppercase tracking-wider text-charcoal/60">
                  <th class="py-2.5 pr-3">Kode</th>
                  <th class="py-2.5 px-3">Tanggal</th>
                  <th class="py-2.5 px-3">Pelanggan</th>
                  <th class="py-2.5 px-3">Pembayaran</th>
                  <th class="py-2.5 px-3 text-right">Subtotal</th>
                  <th class="py-2.5 px-3 text-right">Ongkir</th>
                  <th class="py-2.5 px-3 text-right">Total</th>
                  <th class="py-2.5 pl-3">Status</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-blush/60">
                <?php
                $sumSub = 0;
                $sumOng = 0;
                $sumTot = 0;
                ?>
                <?php foreach ($laporanRows as $tRow): ?>
                  <?php
                  $tId  = (int)($tRow['id_pesanan'] ?? $tRow['id'] ?? 0);
                  $tTot = (int)($tRow['total_bayar'] ?? $tRow['total'] ?? 0);
                  $tOng = (int)($tRow['ongkir'] ?? 0);
                  $tSub = (int)($tRow['subtotal'] ?? max(0, $tTot - $tOng));
                  $tSt  = (string)($tRow['status_pesanan'] ?? $tRow['status'] ?? 'Selesai');
                  $sumSub += $tSub;
                  $sumOng += $tOng;
                  $sumTot += $tTot;
                  ?>
                  <tr class="adm-row-item">
                    <td class="py-3 pr-3 font-semibold text-charcoal tabular-price"><?= lf_e($tRow['kode_pesanan'] ?? ('#LF-' . $tId)) ?></td>
                    <td class="py-3 px-3 text-charcoal/75"><?= lf_e(date('d M Y', strtotime((string)($tRow['dibuat_pada'] ?? date('Y-m-d'))))) ?></td>
                    <td class="py-3 px-3 text-charcoal"><?= lf_e($tRow['nama_penerima'] ?? $tRow['nama_pemesan'] ?? 'Pelanggan') ?></td>
                    <td class="py-3 px-3 text-charcoal/75"><?= lf_e($tRow['metode_bayar'] ?? $tRow['metode_pembayaran'] ?? '-') ?></td>
                    <td class="py-3 px-3 text-right tabular-price"><?= lf_rupiah($tSub) ?></td>
                    <td class="py-3 px-3 text-right tabular-price"><?= $tOng > 0 ? lf_rupiah($tOng) : 'Gratis' ?></td>
                    <td class="py-3 px-3 text-right font-bold text-charcoal tabular-price"><?= lf_rupiah($tTot) ?></td>
                    <td class="py-3 pl-3">
                      <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-petal text-crimsonrose">
                        <?= lf_e($tSt) ?>
                      </span>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
              <tfoot>
                <tr class="border-t-2 border-blush bg-ivory/60 font-bold text-charcoal">
                  <td colspan="4" class="py-3 pr-3 text-right uppercase tracking-wider text-[11px] text-charcoal/70">Total Periode</td>
                  <td class="py-3 px-3 text-right tabular-price"><?= lf_rupiah($sumSub) ?></td>
                  <td class="py-3 px-3 text-right tabular-price"><?= lf_rupiah($sumOng) ?></td>
                  <td class="py-3 px-3 text-right tabular-price text-crimsonrose"><?= lf_rupiah($sumTot) ?></td>
                  <td class="py-3 pl-3"></td>
                </tr>
              </tfoot>
            </table>
          <?php endif; ?>
        </div>

      <?php elseif ($tab === 'produk'): ?>
        <div class="adm-card adm-anim-in p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="adm-eyebrow">Katalog Butik</span>
            <h1 class="adm-serif text-2xl sm:text-[32px] font-semibold text-charcoal mt-0.5 leading-tight">Kelola Produk</h1>
          </div>
          <a href="admin.php?tab=ringkasan" class="adm-btn px-4 py-2 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs font-semibold shrink-0">
            &larr; Kembali ke Ringkasan
          </a>
        </div>

        <div class="adm-card adm-anim-in p-6 overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-blush text-[11px] uppercase tracking-wider text-charcoal/60">
                <th class="py-2.5 pr-3">Produk</th>
                <th class="py-2.5 px-3">Kategori</th>
                <th class="py-2.5 px-3 text-right">Harga</th>
                <th class="py-2.5 px-3 text-right">Stok</th>
                <th class="py-2.5 pl-3 text-right">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-blush/60">
              <?php foreach ($produkRows as $pr): ?>
                <tr class="adm-row-item">
                  <td class="py-3 pr-3 font-semibold text-charcoal"><?= lf_e($pr['nama_produk'] ?? '') ?></td>
                  <td class="py-3 px-3 text-charcoal/70"><?= lf_e($pr['kategori'] ?? '-') ?></td>
                  <td class="py-3 px-3 text-right tabular-price"><?= lf_rupiah($pr['harga'] ?? 0) ?></td>
                  <td class="py-3 px-3 text-right tabular-price font-semibold"><?= (int)($pr['stok'] ?? 0) ?></td>
                  <td class="py-3 pl-3 text-right">
                    <form method="POST" class="inline-flex items-center gap-1.5">
                      <input type="hidden" name="aksi" value="update_stok">
                      <input type="hidden" name="id_produk" value="<?= (int)($pr['id_produk'] ?? 0) ?>">
                      <input type="number" name="stok" min="0" value="<?= (int)($pr['stok'] ?? 0) ?>" class="w-16 px-2 py-1 rounded-lg border border-blush text-right tabular-price">
                      <button type="submit" class="adm-btn px-2.5 py-1 rounded-lg bg-crimsonrose text-white font-semibold cursor-pointer">Simpan</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($tab === 'pesanan'): ?>
        <div class="adm-card adm-anim-in p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="adm-eyebrow">Transaksi Masuk</span>
            <h1 class="adm-serif text-2xl sm:text-[32px] font-semibold text-charcoal mt-0.5 leading-tight">Pesanan Masuk</h1>
          </div>
          <a href="admin.php?tab=ringkasan" class="adm-btn px-4 py-2 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs font-semibold shrink-0">
            &larr; Kembali ke Ringkasan
          </a>
        </div>

        <div class="adm-card adm-anim-in p-6 overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-blush text-[11px] uppercase tracking-wider text-charcoal/60">
                <th class="py-2.5 pr-3">Kode</th>
                <th class="py-2.5 px-3">Pelanggan</th>
                <th class="py-2.5 px-3 text-right">Total</th>
                <th class="py-2.5 px-3">Status</th>
                <th class="py-2.5 pl-3 text-right">Update</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-blush/60">
              <?php foreach ($pesananRows as $ps): ?>
                <?php
                $psId  = (int)($ps['id_pesanan'] ?? 0);
                $psSt  = (string)($ps['status_pesanan'] ?? $ps['status'] ?? 'Menunggu');
                $psTot = (int)($ps['total_bayar'] ?? $ps['total'] ?? 0);
                ?>
                <tr class="adm-row-item">
                  <td class="py-3 pr-3 font-semibold text-charcoal tabular-price"><?= lf_e($ps['kode_pesanan'] ?? ('#LF-' . $psId)) ?></td>
                  <td class="py-3 px-3 text-charcoal"><?= lf_e($ps['nama_penerima'] ?? $ps['nama_pemesan'] ?? 'Pelanggan') ?></td>
                  <td class="py-3 px-3 text-right font-bold tabular-price"><?= lf_rupiah($psTot) ?></td>
                  <td class="py-3 px-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-petal text-crimsonrose"><?= lf_e($psSt) ?></span>
                  </td>
                  <td class="py-3 pl-3 text-right">
                    <form method="POST" class="inline-flex items-center gap-1.5">
                      <input type="hidden" name="aksi" value="update_status_pesanan">
                      <input type="hidden" name="id_pesanan" value="<?= $psId ?>">
                      <select name="status" class="px-2.5 py-1 rounded-lg border border-blush bg-white">
                        <?php foreach (['Menunggu Pembayaran', 'Sedang Dirangkai', 'Dikirim', 'Selesai', 'Dibatalkan'] as $optSt): ?>
                          <option value="<?= lf_e($optSt) ?>" <?= strcasecmp($psSt, $optSt) === 0 ? 'selected' : '' ?>><?= lf_e($optSt) ?></option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="adm-btn px-2.5 py-1 rounded-lg bg-crimsonrose text-white font-semibold cursor-pointer">Simpan</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php elseif ($tab === 'pelanggan'): ?>
        <div class="adm-card adm-anim-in p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="adm-eyebrow">Direktori Akun</span>
            <h1 class="adm-serif text-2xl sm:text-[32px] font-semibold text-charcoal mt-0.5 leading-tight">Data Pelanggan</h1>
          </div>
          <a href="admin.php?tab=ringkasan" class="adm-btn px-4 py-2 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs font-semibold shrink-0">
            &larr; Kembali ke Ringkasan
          </a>
        </div>

        <div class="adm-card adm-anim-in p-6 overflow-x-auto">
          <table class="w-full text-left text-xs">
            <thead>
              <tr class="border-b border-blush text-[11px] uppercase tracking-wider text-charcoal/60">
                <th class="py-2.5 pr-3">Nama</th>
                <th class="py-2.5 px-3">Email</th>
                <th class="py-2.5 pl-3">Telepon</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-blush/60">
              <?php $uIdx = 0; ?>
              <?php foreach ($pelangganRows as $pl): ?>
                <tr class="adm-row-item">
                  <td class="py-3 pr-3 font-semibold text-charcoal"><?= lf_e($pl['nama'] ?? $pl['nama_lengkap'] ?? '-') ?></td>
                  <td class="py-3 px-3 text-charcoal/75"><?= lf_e($pl['email'] ?? '-') ?></td>
                  <td class="py-3 pl-3 text-charcoal/75 tabular-price"><?= lf_e($pl['no_hp'] ?? $pl['telepon'] ?? '-') ?></td>
                </tr>
                <?php $uIdx++; ?>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

      <?php else: ?>
        <div class="adm-card adm-anim-in p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div>
            <span class="adm-eyebrow">Kurasi &amp; Performa Butik</span>
            <h1 class="adm-serif text-2xl sm:text-[32px] font-semibold text-charcoal mt-0.5 leading-tight">Ringkasan Toko</h1>
            <p class="text-xs text-charcoal/65 mt-1">Tinjauan pendapatan, distribusi metode pembayaran, serta rangkaian pesanan terkini.</p>
          </div>
          <div class="flex items-center gap-2.5 shrink-0">
            <a href="admin.php?tab=produk" class="adm-btn px-4 py-2.5 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">
              + Tambah Buket
            </a>
            <a href="admin.php?tab=pesanan" class="adm-btn px-4 py-2.5 rounded-xl border border-blush bg-white hover:bg-petal text-charcoal text-xs font-semibold">
              Cek Pesanan
            </a>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
          <div class="adm-card adm-anim-in p-5">
            <span class="adm-eyebrow text-charcoal/60">Katalog Rangkaian</span>
            <p class="adm-serif text-3xl font-semibold text-charcoal mt-1.5 tabular-price"><?= (int)$totalProduk ?></p>
            <p class="text-xs text-charcoal/60 mt-1">Varian bunga aktif</p>
          </div>
          <div class="adm-card adm-anim-in p-5">
            <span class="adm-eyebrow text-charcoal/60">Pesanan Tercatat</span>
            <p class="adm-serif text-3xl font-semibold text-charcoal mt-1.5 tabular-price"><?= (int)$totalPesanan ?></p>
            <p class="text-xs text-charcoal/60 mt-1">Total transaksi masuk</p>
          </div>
          <div class="adm-card adm-anim-in p-5">
            <span class="adm-eyebrow text-charcoal/60">Pendapatan Bersih</span>
            <p class="adm-serif text-3xl font-semibold text-crimsonrose mt-1.5 tabular-price"><?= lf_rupiah((int)$totalPendapatan) ?></p>
            <p class="text-xs text-charcoal/60 mt-1">Di luar pesanan dibatalkan</p>
          </div>
        </div>

        <div class="adm-card adm-anim-in p-6 space-y-3.5">
          <div class="flex flex-wrap items-baseline justify-between gap-2">
            <div>
              <span class="adm-eyebrow">Laporan Keuangan</span>
              <h3 class="adm-serif text-xl sm:text-2xl font-semibold text-charcoal mt-0.5">Grafik Pemasukan Toko</h3>
            </div>
            <div class="text-right">
              <span class="text-[11px] text-charcoal/60 block">Akumulasi Bersih</span>
              <strong class="text-sm font-bold text-charcoal tabular-price"><?= lf_rupiah((int)$totalPendapatan) ?></strong>
            </div>
          </div>
          <div class="adm-chart-wrap">
            <canvas id="grafikPemasukan"></canvas>
          </div>
        </div>

        <div class="adm-card adm-anim-in p-6 space-y-4">
          <div class="flex items-center justify-between">
            <div>
              <span class="adm-eyebrow">Kanal Pembayaran</span>
              <h3 class="adm-serif text-xl font-semibold text-charcoal mt-0.5">Distribusi Metode Bayar</h3>
            </div>
            <span class="text-xs text-charcoal/65 tabular-price"><?= (int)$totalPesanan ?> Total Transaksi</span>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
            <div class="p-4 rounded-2xl border border-blush/80 bg-ivory/50">
              <div class="flex items-center justify-between mb-1">
                <span class="font-bold text-charcoal uppercase tracking-wide text-[11px]">QRIS Instan</span>
                <span class="font-semibold text-crimsonrose tabular-price"><?= (int)$qrisPct ?>%</span>
              </div>
              <p class="text-lg font-bold text-charcoal tabular-price"><?= (int)$qrisCount ?> Transaksi</p>
            </div>
            <div class="p-4 rounded-2xl border border-blush/80 bg-ivory/50">
              <div class="flex items-center justify-between mb-1">
                <span class="font-bold text-charcoal uppercase tracking-wide text-[11px]">COD (Bayar di Tempat)</span>
                <span class="font-semibold text-crimsonrose tabular-price"><?= (int)$codPct ?>%</span>
              </div>
              <p class="text-lg font-bold text-charcoal tabular-price"><?= (int)$codCount ?> Transaksi</p>
            </div>
          </div>
          <div class="w-full h-2.5 rounded-full bg-blush/60 overflow-hidden flex">
            <div class="adm-bar-anim h-full bg-crimsonrose" style="width: <?= (int)$qrisPct ?>%;"></div>
            <div class="adm-bar-anim h-full bg-[#d85a86]" style="width: <?= (int)$codPct ?>%;"></div>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <div class="adm-card adm-anim-in p-6 space-y-3">
            <div class="flex items-center justify-between">
              <h3 class="adm-serif text-lg font-semibold text-charcoal">Pesanan Terbaru</h3>
              <a href="admin.php?tab=pesanan" class="text-xs font-semibold text-crimsonrose hover:underline">Lihat Semua &rarr;</a>
            </div>
            <div class="divide-y divide-blush/60 text-xs">
              <?php foreach (array_slice($pesananRows, 0, 4) as $pTerbaru): ?>
                <div class="py-2.5 flex items-center justify-between gap-2">
                  <div>
                    <p class="font-bold text-charcoal tabular-price"><?= lf_e($pTerbaru['kode_pesanan'] ?? ('#LF-' . ($pTerbaru['id_pesanan'] ?? ''))) ?></p>
                    <p class="text-charcoal/60"><?= lf_e($pTerbaru['nama_penerima'] ?? $pTerbaru['nama_pemesan'] ?? 'Pelanggan') ?></p>
                  </div>
                  <div class="text-right">
                    <p class="font-bold text-charcoal tabular-price"><?= lf_rupiah($pTerbaru['total_bayar'] ?? $pTerbaru['total'] ?? 0) ?></p>
                    <p class="text-charcoal/65"><?= lf_e($pTerbaru['status_pesanan'] ?? $pTerbaru['status'] ?? 'Menunggu') ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            </div>
          </div>

          <div class="adm-card adm-anim-in p-6 space-y-3">
            <div class="flex items-center justify-between">
              <h3 class="adm-serif text-lg font-semibold text-charcoal">Pantauan Stok</h3>
              <a href="admin.php?tab=produk" class="text-xs font-semibold text-crimsonrose hover:underline">Atur &rarr;</a>
            </div>
            <div class="divide-y divide-blush/60 text-xs">
              <?php foreach (array_slice($produkRows, 0, 5) as $pStok): ?>
                <div class="py-2.5 flex items-center justify-between gap-2">
                  <span class="text-charcoal font-medium"><?= lf_e($pStok['nama_produk'] ?? '') ?></span>
                  <span class="font-bold text-crimsonrose tabular-price">Sisa <?= (int)($pStok['stok'] ?? 0) ?></span>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<script>
  function confirmDeleteRow(formEl) {
    if (!confirm('Hapus produk ini dari katalog?')) {
      return false;
    }
    const row = formEl.closest('tr');
    if (row) {
      row.classList.add('adm-row-removing');
    }
    return true;
  }

  (function () {
    const bar = document.getElementById('admScrollBar');
    if (bar) {
      window.addEventListener('scroll', function () {
        const doc = document.documentElement;
        const maxScroll = doc.scrollHeight - doc.clientHeight;
        const pct = maxScroll > 0 ? (doc.scrollTop / maxScroll) * 100 : 0;
        bar.style.width = Math.min(100, Math.max(0, pct)) + '%';
      }, { passive: true });
    }

    function renderRevenueChart(canvasId) {
      const canvas = document.getElementById(canvasId);
      if (!canvas || typeof Chart === 'undefined') return;

      const ctx = canvas.getContext('2d');
      const labels = <?= json_encode($chartLabelsPemasukan, JSON_UNESCAPED_UNICODE) ?>;
      const values = <?= json_encode($chartValuesPemasukan, JSON_UNESCAPED_UNICODE) ?>;
      const suggestedMax = <?= (int)$suggestedChartMax ?>;

      const barGradient = ctx.createLinearGradient(0, 0, 0, 260);
      barGradient.addColorStop(0, '#9e264d');
      barGradient.addColorStop(1, '#e68aa9');

      const barValuePlugin = {
        id: 'barValuePlugin_' + canvasId,
        afterDatasetsDraw(chart) {
          const { ctx: c, data } = chart;
          const meta = chart.getDatasetMeta(0);
          c.save();
          c.font = "600 11px 'Plus Jakarta Sans', sans-serif";
          c.fillStyle = '#241218';
          c.textAlign = 'center';
          c.textBaseline = 'bottom';
          meta.data.forEach((barEl, i) => {
            const val = Number(data.datasets[0].data[i] || 0);
            if (val > 0) {
              c.fillText('Rp ' + val.toLocaleString('id-ID'), barEl.x, barEl.y - 6);
            }
          });
          c.restore();
        }
      };

      new Chart(ctx, {
        type: 'bar',
        data: {
          labels: labels,
          datasets: [{
            label: 'Pemasukan Bersih',
            data: values,
            backgroundColor: barGradient,
            hoverBackgroundColor: '#8b2244',
            borderColor: '#8b2244',
            borderWidth: 1,
            borderRadius: { topLeft: 10, topRight: 10, bottomLeft: 0, bottomRight: 0 },
            borderSkipped: 'bottom',
            maxBarThickness: 64
          }]
        },
        plugins: [barValuePlugin],
        options: {
          responsive: true,
          maintainAspectRatio: false,
          layout: {
            padding: { top: 22, right: 14, left: 4, bottom: 2 }
          },
          plugins: {
            legend: { display: false },
            tooltip: {
              backgroundColor: '#241218',
              titleColor: '#fcebf1',
              bodyColor: '#ffffff',
              padding: 11,
              cornerRadius: 12,
              displayColors: false,
              callbacks: {
                title: function (items) {
                  return items.length ? 'Tanggal: ' + items[0].label : '';
                },
                label: function (context) {
                  const val = Number(context.parsed.y || 0);
                  return 'Pemasukan: Rp ' + val.toLocaleString('id-ID');
                }
              }
            }
          },
          scales: {
            x: {
              grid: { display: false },
              border: { display: false },
              ticks: {
                color: '#3d242d',
                padding: 6,
                font: { family: "'Plus Jakarta Sans', sans-serif", size: 11.5, weight: 600 }
              }
            },
            y: {
              beginAtZero: true,
              suggestedMax: suggestedMax,
              border: { display: false },
              grid: { color: 'rgba(139, 34, 68, 0.09)' },
              ticks: {
                color: '#6e525c',
                padding: 8,
                font: { family: "'Plus Jakarta Sans', sans-serif", size: 11.5, weight: 500 },
                callback: function (value) {
                  return 'Rp ' + Number(value).toLocaleString('id-ID');
                }
              }
            }
          }
        }
      });
    }

    renderRevenueChart('grafikPemasukan');
    renderRevenueChart('grafikLaporanKeuangan');
  })();
</script>

<?php include __DIR__ . '/footer.php'; ?>