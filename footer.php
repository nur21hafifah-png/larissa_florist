<?php
$waNumberDisplay = "0895803160504";
$waNumberIntl    = "62895803160504";
$waDefaultText   = rawurlencode("Halo Larissa Florist, saya ingin bertanya mengenai rangkaian bunga.");
$waUrl           = "https://wa.me/{$waNumberIntl}?text={$waDefaultText}";
$igUrl           = "https://www.instagram.com/larissa_florist?gwpx=czM1NWE1NDBwOGhy/";
$alamatToko      = "Jl. Layur Selatan No.18, Rawamangun, Pulo Gadung, Jakarta Timur 13220";
?>

<style>
  .lf-footer {
    background: linear-gradient(180deg, #fcf2f5 0%, #f7e6ec 100%);
    border-top: 1px solid #ecd3dc;
    color: #5c474f;
    font-size: 13.5px;
    line-height: 1.6;
    margin-top: 40px;
  }
  .lf-footer-inner {
    max-width: 1140px;
    margin: 0 auto;
    padding: 40px 24px 30px;
    display: grid;
    grid-template-columns: 1.55fr 1fr 1.15fr 1.25fr;
    gap: 28px;
  }
  .lf-brand {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 10px;
  }
  .lf-mark {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #fff;
    border: 1px solid #e7ccd6;
    color: #8b2244;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }
  .lf-brand-name {
    font-family: Georgia, "Times New Roman", serif;
    font-size: 19px;
    font-weight: 700;
    color: #241218;
  }
  .lf-desc {
    color: #67525a;
    font-size: 13px;
    margin-bottom: 8px;
  }
  .lf-meta {
    font-size: 12px;
    color: #866f77;
    margin-bottom: 14px;
  }
  .lf-socials {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }
  .lf-soc-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    text-decoration: none;
    font-size: 12px;
    font-weight: 600;
    border-radius: 999px;
    padding: 6px 12px;
    background: #fff;
    border: 1px solid #e5c8d3;
    color: #241218;
    transition: transform 0.2s cubic-bezier(0.22, 1, 0.36, 1),
                box-shadow 0.2s cubic-bezier(0.22, 1, 0.36, 1),
                background-color 0.2s ease,
                border-color 0.2s ease,
                color 0.2s ease;
  }
  .lf-soc-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px -6px rgba(139, 34, 68, 0.24);
    border-color: #8b2244;
    color: #8b2244;
  }
  .lf-col h4 {
    font-size: 13.5px;
    font-weight: 700;
    color: #241218;
    margin-bottom: 12px;
  }
  .lf-col ul {
    list-style: none;
    padding: 0;
    margin: 0;
  }
  .lf-col li {
    margin-bottom: 7px;
  }
  .lf-col a {
    color: #67525a;
    text-decoration: none;
    transition: color 0.2s ease;
  }
  .lf-col a:hover {
    color: #8b2244;
    text-decoration: underline;
    text-underline-offset: 3px;
  }
  .lf-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 12px;
  }
  .lf-pills span {
    background: #fff;
    border: 1px solid #e5c8d3;
    color: #241218;
    font-size: 12px;
    font-weight: 600;
    padding: 5px 10px;
    border-radius: 7px;
  }
  .lf-concierge {
    font-size: 12.5px;
    color: #79626a;
    margin-bottom: 4px;
  }
  .lf-concierge a {
    color: #4b343c;
    font-weight: 600;
    text-decoration: none;
  }
  .lf-concierge a:hover {
    color: #8b2244;
    text-decoration: underline;
  }
  .lf-footer-bottom {
    border-top: 1px solid #e8ced8;
    background: #f5e2e9;
    font-size: 12.5px;
    color: #7c656d;
  }
  .lf-footer-bottom-inner {
    max-width: 1140px;
    margin: 0 auto;
    padding: 13px 24px;
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
  }
  .lf-bottom-right {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .lf-bottom-right a {
    color: #8b2244;
    font-weight: 600;
    text-decoration: none;
  }
  .lf-bottom-right a:hover {
    text-decoration: underline;
  }
  .lf-sep {
    opacity: 0.5;
  }
  @media (max-width: 860px) {
    .lf-footer-inner {
      grid-template-columns: 1fr 1fr;
    }
  }
  @media (max-width: 520px) {
    .lf-footer-inner {
      grid-template-columns: 1fr;
    }
  }
</style>

<footer class="lf-footer">
  <div class="lf-footer-inner">
    <div class="lf-col lf-brand-col">
      <div class="lf-brand">
        <span class="lf-mark" aria-hidden="true">
          <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 3c2.4 2.6 2.4 6.2 0 8.8-2.4-2.6-2.4-6.2 0-8.8z"></path>
            <path d="M12 11.8c2.6-2.4 6.2-2.4 8.8 0-2.6 2.4-6.2 2.4-8.8 0z"></path>
            <path d="M12 11.8c-2.4 2.6-2.4 6.2 0 8.8 2.4-2.6 2.4-6.2 0-8.8z"></path>
            <path d="M12 11.8c-2.6-2.4-6.2-2.4-8.8 0 2.6 2.4 6.2 2.4 8.8 0z"></path>
            <circle cx="12" cy="11.8" r="1.4" fill="currentColor"></circle>
          </svg>
        </span>
        <span class="lf-brand-name">Larissa Florist</span>
      </div>
      <p class="lf-desc">
        Butik bunga segar di Rawamangun, Jakarta Timur. Merangkai kebahagiaan di setiap hari dengan bunga pilihan dan layanan ramah.
      </p>
      <p class="lf-meta"><?= htmlspecialchars($alamatToko, ENT_QUOTES, 'UTF-8') ?> &bull; 08.30 &ndash; 20.00 WIB</p>

      <div class="lf-socials" aria-label="Media Sosial Larissa Florist">
        <a href="<?= htmlspecialchars($igUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="lf-soc-btn lf-ig" title="Instagram Larissa Florist">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect>
            <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path>
            <line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line>
          </svg>
          <span>@larissaflorist.jkt</span>
        </a>

        <a href="<?= htmlspecialchars($waUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="lf-soc-btn lf-wa" title="Chat WhatsApp Larissa Florist">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
          </svg>
          <span>WhatsApp</span>
        </a>
      </div>
    </div>

    <div class="lf-col">
      <h4>Kategori</h4>
      <ul>
        <li><a href="katalog.php?kategori=Buket%20Mawar">Buket Mawar</a></li>
        <li><a href="katalog.php?kategori=Wisuda">Buket Wisuda</a></li>
        <li><a href="katalog.php?kategori=Bloom%20Box">Bloom Box</a></li>
        <li><a href="katalog.php?kategori=Wedding">Wedding Flower</a></li>
      </ul>
    </div>

    <div class="lf-col">
      <h4>Layanan Pelanggan</h4>
      <ul>
        <li><a href="index.php#keunggulan">Panduan Perawatan Bunga</a></li>
        <li><a href="keranjang.php">Jadwal Pengiriman &amp; Slot</a></li>
        <li><a href="keranjang.php?custom=1">Request Buket Custom</a></li>
        <li><a href="pesanan.php">Lacak Status Pesanan</a></li>
      </ul>
    </div>

    <div class="lf-col">
      <h4>Pembayaran &amp; Bantuan</h4>
      <div class="lf-pills">
        <span>QRIS Instan</span>
        <span>COD (Bayar di Tempat)</span>
      </div>
      <p class="lf-concierge">
        WhatsApp Concierge:
        <a href="<?= htmlspecialchars($waUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($waNumberDisplay, ENT_QUOTES, 'UTF-8') ?></a>
      </p>
      <p class="lf-concierge">
        Instagram:
        <a href="<?= htmlspecialchars($igUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">@larissaflorist.jkt</a>
      </p>
    </div>
  </div>

  <div class="lf-footer-bottom">
    <div class="lf-footer-bottom-inner">
      <span>&copy; 2026 Larissa Florist. Seluruh hak cipta dilindungi.</span>
      <div class="lf-bottom-right">
        <span>Ongkir flat area Jabodetabek Rp 20.000</span>
        <span class="lf-sep">&bull;</span>
        <a href="<?= htmlspecialchars($igUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">IG</a>
        <a href="<?= htmlspecialchars($waUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">WA</a>
      </div>
    </div>
  </div>
</footer>
</body>
</html>