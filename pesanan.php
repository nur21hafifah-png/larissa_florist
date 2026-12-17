<?php
require_once __DIR__ . '/koneksi.php';

if (!function_exists('lf_e')) {
    function lf_e($val): string {
        return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('lf_rupiah')) {
    function lf_rupiah($angka): string {
        return 'Rp ' . number_format((int)$angka, 0, ',', '.');
    }
}

if (!function_exists('lf_logged_in')) {
    function lf_logged_in(): bool {
        if (function_exists('is_logged_in')) {
            return (bool)is_logged_in();
        }
        return !empty($_SESSION['user']) && is_array($_SESSION['user']);
    }
}

if (!function_exists('lf_is_admin')) {
    function lf_is_admin(): bool {
        if (function_exists('is_admin')) {
            return (bool)is_admin();
        }
        $role = strtolower((string)($_SESSION['user']['role'] ?? ''));
        return $role === 'admin';
    }
}

$kodeBaru = trim($_GET['kode'] ?? '');
$cariKode = trim($_GET['lacak'] ?? '');
$filterStatus = trim($_GET['status'] ?? 'Semua');

$sql = "SELECT * FROM pesanan WHERE 1=1";
$params = [];
$types = "";

if ($cariKode !== '') {
    $sql .= " AND (kode_pesanan LIKE ? OR nama_penerima LIKE ? OR no_hp LIKE ?)";
    $like = "%" . $cariKode . "%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= "sss";
} elseif (lf_logged_in() && !lf_is_admin()) {
    $uid = (int)($_SESSION['user']['id_user'] ?? $_SESSION['user']['id'] ?? 0);
    if ($uid > 0) {
        if ($kodeBaru !== '') {
            $sql .= " AND (id_user = ? OR kode_pesanan = ?)";
            $params[] = $uid;
            $params[] = $kodeBaru;
            $types .= "is";
        } else {
            $sql .= " AND id_user = ?";
            $params[] = $uid;
            $types .= "i";
        }
    }
}

$allowedStatus = ['Menunggu Pembayaran', 'Sedang Dirangkai', 'Dalam Pengiriman', 'Selesai', 'Dibatalkan'];
if ($filterStatus !== '' && $filterStatus !== 'Semua' && in_array($filterStatus, $allowedStatus, true)) {
    $sql .= " AND status_pesanan = ?";
    $params[] = $filterStatus;
    $types .= "s";
}

$sql .= " ORDER BY id_pesanan DESC LIMIT 30";

$ordersList = [];
$stmt = $koneksi->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    if ($stmt->execute()) {
        $resOrders = $stmt->get_result();
        if ($resOrders) {
            while ($rowOrd = $resOrders->fetch_assoc()) {
                $ordersList[] = $rowOrd;
            }
        }
    }
    $stmt->close();
}

$pageTitle = "Pesanan Saya";
include __DIR__ . '/header.php';
?>

<style>
  @keyframes pesananRise {
    from { opacity: 0; transform: translateY(16px); }
    to { opacity: 1; transform: translateY(0); }
  }
  .pesanan-enter { animation: pesananRise 0.55s cubic-bezier(0.16, 1, 0.3, 1) both; }
  .order-card {
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1),
                box-shadow 0.25s ease,
                border-color 0.25s ease;
  }
  .order-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px -12px rgba(166, 44, 91, 0.14);
    border-color: #EBB5C5;
  }
  .tap-btn { transition: transform 0.15s ease, background-color 0.2s ease; }
  .tap-btn:active { transform: scale(0.97); }

  .lf-tx-backdrop {
    position: fixed;
    inset: 0;
    z-index: 70;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 16px;
    background: rgba(38, 29, 33, 0.45);
    backdrop-filter: blur(3px);
    animation: lfTxFadeIn 0.25s ease-out both;
  }
  .lf-tx-backdrop.is-hidden {
    display: none;
  }
  .lf-tx-card {
    position: relative;
    width: 100%;
    max-width: 420px;
    background: #ffffff;
    border: 1px solid #FADCE4;
    border-radius: 22px;
    padding: 28px 24px 24px;
    text-align: center;
    box-shadow: 0 24px 50px -18px rgba(139, 34, 68, 0.32);
    animation: lfTxPopCard 0.48s cubic-bezier(0.22, 1, 0.36, 1) both;
  }
  .lf-tx-badge-wrap {
    position: relative;
    width: 72px;
    height: 72px;
    margin: 0 auto 16px;
    display: flex;
    align-items: center;
    justify-content: center;
  }
  .lf-tx-ring {
    position: absolute;
    inset: 0;
    border-radius: 999px;
    border: 2px solid rgba(139, 34, 68, 0.35);
    animation: lfTxRippleOut 1.4s cubic-bezier(0.16, 1, 0.3, 1) infinite;
  }
  .lf-tx-circle {
    position: relative;
    width: 64px;
    height: 64px;
    border-radius: 999px;
    background: linear-gradient(135deg, #a62c5b 0%, #8b2244 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 12px 24px -8px rgba(139, 34, 68, 0.45);
    animation: lfTxCheckBounce 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) 0.08s both;
  }
  .lf-tx-check-path {
    stroke-dasharray: 36;
    stroke-dashoffset: 36;
    animation: lfTxDrawCheck 0.45s ease-out 0.22s forwards;
  }
  @keyframes lfTxFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
  }
  @keyframes lfTxPopCard {
    0% { opacity: 0; transform: translateY(18px) scale(0.94); }
    100% { opacity: 1; transform: translateY(0) scale(1); }
  }
  @keyframes lfTxCheckBounce {
    0% { transform: scale(0.5); opacity: 0; }
    100% { transform: scale(1); opacity: 1; }
  }
  @keyframes lfTxDrawCheck {
    to { stroke-dashoffset: 0; }
  }
  @keyframes lfTxRippleOut {
    0% { transform: scale(0.88); opacity: 0.75; }
    100% { transform: scale(1.38); opacity: 0; }
  }
  @media (prefers-reduced-motion: reduce) {
    .pesanan-enter,
    .order-card,
    .tap-btn,
    .lf-tx-backdrop,
    .lf-tx-card,
    .lf-tx-ring,
    .lf-tx-circle,
    .lf-tx-check-path {
      animation: none !important;
      transition: none !important;
      stroke-dashoffset: 0 !important;
    }
  }
</style>

<main class="max-w-5xl mx-auto px-4 sm:px-6 py-10 space-y-5 pesanan-enter">
  <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
    <div>
      <h1 class="font-editorial text-2xl sm:text-3xl font-bold text-charcoal">Pesanan Saya</h1>
      <p class="text-xs text-charcoal/65 mt-0.5">Pantau status rangkaian, metode pembayaran QRIS/COD, dan jadwal pengiriman buket Anda.</p>
    </div>

    <form method="GET" class="flex flex-wrap sm:flex-nowrap gap-2">
      <input type="hidden" name="status" value="<?= lf_e($filterStatus) ?>">
      <input type="text" name="lacak" value="<?= lf_e($cariKode) ?>" placeholder="Cari kode LRS-xxxxxx..." class="w-full sm:w-56 px-3.5 py-2 rounded-lg bg-white border border-blush text-xs focus:outline-none focus:border-crimsonrose">
      <button type="submit" class="tap-btn px-4 py-2 rounded-lg bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold shrink-0">Lacak</button>
      <?php if ($cariKode !== '' || $filterStatus !== 'Semua'): ?>
        <a href="pesanan.php" class="px-3 py-2 rounded-lg border border-blush bg-white text-xs text-charcoal/70 hover:bg-petal shrink-0">Reset</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="flex items-center gap-2 overflow-x-auto pb-1">
    <?php foreach (array_merge(['Semua'], $allowedStatus) as $st): ?>
      <a href="pesanan.php?status=<?= urlencode($st) ?><?= $cariKode !== '' ? '&lacak=' . urlencode($cariKode) : '' ?>"
         class="tap-btn px-3 py-1.5 rounded-lg text-[11px] font-semibold whitespace-nowrap <?= $filterStatus === $st ? 'bg-crimsonrose text-white' : 'bg-white text-charcoal/75 border border-blush hover:bg-petal' ?>">
        <?= lf_e($st) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if ($kodeBaru !== ''): ?>
    <div class="p-4 rounded-xl bg-petal border border-crimsonrose/30 text-charcoal text-xs flex flex-col sm:flex-row sm:items-center justify-between gap-2">
      <div>
        <p class="font-bold text-crimsonrose">Pesanan <?= lf_e($kodeBaru) ?> Berhasil Dibuat!</p>
        <p class="text-charcoal/75 mt-0.5">Tim florist kami segera memproses rangkaian bunga sesuai jadwal kirim yang kamu pilih.</p>
      </div>
      <a href="katalog.php" class="tap-btn px-3.5 py-2 rounded-lg bg-white border border-blush text-xs font-semibold text-crimsonrose hover:bg-ivory shrink-0">Pesan Lagi</a>
    </div>
  <?php endif; ?>

  <?php if (empty($ordersList)): ?>
    <div class="bg-white rounded-2xl border border-blush p-10 text-center space-y-2.5 text-xs text-charcoal/65">
      <p>Belum ada pesanan yang cocok dengan pencarian atau filter ini.</p>
      <a href="katalog.php" class="tap-btn inline-block px-4 py-2 rounded-lg bg-crimsonrose text-white font-semibold">Lihat Katalog Bunga</a>
    </div>
  <?php else: ?>
    <div class="space-y-3.5">
      <?php $rowIdx = 0; ?>
      <?php foreach ($ordersList as $o): ?>
        <?php
          $statusText = (string)($o['status_pesanan'] ?? 'Sedang Dirangkai');
          $badgeClass = 'bg-petal text-crimsonrose';
          if ($statusText === 'Selesai') {
              $badgeClass = 'bg-emerald-50 text-emerald-700 border border-emerald-200';
          } elseif ($statusText === 'Dibatalkan') {
              $badgeClass = 'bg-red-50 text-red-600 border border-red-200';
          } elseif ($statusText === 'Dalam Pengiriman') {
              $badgeClass = 'bg-amber-50 text-amber-800 border border-amber-200';
          }
          $delay = min($rowIdx * 60, 300);
          $rowIdx++;
        ?>
        <article style="animation-delay: <?= $delay ?>ms;" class="pesanan-enter order-card bg-white rounded-2xl border border-blush p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-bold text-xs text-charcoal tabular-price"><?= lf_e($o['kode_pesanan'] ?? '') ?></span>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold <?= $badgeClass ?>"><?= lf_e($statusText) ?></span>
              <span class="px-2 py-0.5 rounded-full bg-ivory border border-blush text-[11px] font-semibold"><?= lf_e($o['metode_bayar'] ?? '-') ?></span>
            </div>
            <p class="text-xs text-charcoal/80">
              Penerima: <strong><?= lf_e($o['nama_penerima'] ?? '-') ?></strong> (<?= lf_e($o['no_hp'] ?? '-') ?>) &bull; Kirim: <strong><?= lf_e($o['tanggal_kirim'] ?? '-') ?></strong> (<?= lf_e($o['slot_waktu'] ?? 'Pagi') ?>)
            </p>
            <p class="text-xs text-charcoal/65"><?= lf_e($o['detail_item'] ?? '') ?></p>
            <p class="text-[11px] text-charcoal/55">Alamat: <?= lf_e($o['alamat'] ?? '-') ?></p>
          </div>
          <div class="sm:text-right shrink-0">
            <span class="text-[11px] text-charcoal/55 block">Total Bayar</span>
            <span class="font-editorial text-lg font-bold text-crimsonrose tabular-price"><?= lf_rupiah($o['total_bayar'] ?? 0) ?></span>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</main>

<div id="lfTxSuccessModal" class="lf-tx-backdrop is-hidden" role="dialog" aria-modal="true" aria-labelledby="lfTxTitle" onclick="closeLfTxModal()">
  <div class="lf-tx-card" onclick="event.stopPropagation()">
    <div class="lf-tx-badge-wrap" aria-hidden="true">
      <span class="lf-tx-ring"></span>
      <div class="lf-tx-circle">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
          <path class="lf-tx-check-path" d="M5 13l4 4L19 7"></path>
        </svg>
      </div>
    </div>

    <h3 id="lfTxTitle" class="font-editorial text-2xl font-bold text-charcoal">Transaksi Berhasil!</h3>
    <p id="lfTxSubtitle" class="text-xs text-charcoal/70 leading-relaxed mt-1.5 mb-5">
      <?= $kodeBaru !== '' ? 'Pesanan <strong>' . lf_e($kodeBaru) . '</strong> telah tercatat. ' : '' ?>Terima kasih sudah berbelanja di Larissa Florist. Rangkaian bunga pesananmu sedang kami siapkan.
    </p>

    <div class="space-y-2">
      <button type="button" onclick="closeLfTxModal()" class="tap-btn w-full py-2.5 px-4 rounded-xl bg-crimsonrose hover:bg-crimsonhover text-white text-xs font-semibold">
        Lihat Daftar Pesanan
      </button>
      <a href="katalog.php" class="tap-btn block w-full py-2 px-4 rounded-xl bg-petal text-crimsonrose border border-blush text-xs font-semibold">
        Kembali ke Katalog
      </a>
    </div>
  </div>
</div>

<script>
  function openLfTxModal(customHtml) {
    const modal = document.getElementById('lfTxSuccessModal');
    const desc = document.getElementById('lfTxSubtitle');
    if (customHtml && desc) {
      desc.innerHTML = customHtml;
    }
    if (modal) {
      modal.classList.remove('is-hidden');
    }
  }

  function closeLfTxModal() {
    const modal = document.getElementById('lfTxSuccessModal');
    if (modal) {
      modal.classList.add('is-hidden');
    }
  }

  document.addEventListener('DOMContentLoaded', function () {
    const hasNewCode = <?= $kodeBaru !== '' ? 'true' : 'false' ?>;
    const params = new URLSearchParams(window.location.search);
    if (hasNewCode || params.get('sukses') === '1' || params.get('transaksi') === 'selesai') {
      openLfTxModal();
    }
  });
</script>

<?php include __DIR__ . '/footer.php'; ?>