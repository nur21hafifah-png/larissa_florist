<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "larissa_florist";

$koneksi = @new mysqli($host, $user, $pass);
if ($koneksi->connect_error) {
    die("Koneksi MySQL gagal. Pastikan MySQL di XAMPP sudah Start. Error: " . $koneksi->connect_error);
}
$koneksi->set_charset("utf8mb4");

$koneksi->query("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$koneksi->select_db($db);

$isCli = (PHP_SAPI === 'cli');
$shouldInitSchema = (!$isCli && basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'koneksi.php' && isset($_GET['init_db']) && $_GET['init_db'] === '1');

if ($shouldInitSchema) {
    $koneksi->query("CREATE TABLE IF NOT EXISTS users (
      id_user INT AUTO_INCREMENT PRIMARY KEY,
      nama VARCHAR(100) NOT NULL,
      email VARCHAR(120) NOT NULL UNIQUE,
      no_hp VARCHAR(25) NOT NULL,
      password VARCHAR(255) NOT NULL,
      role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
      dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $koneksi->query("CREATE TABLE IF NOT EXISTS produk (
      id_produk INT AUTO_INCREMENT PRIMARY KEY,
      nama_produk VARCHAR(150) NOT NULL,
      kategori VARCHAR(80) NOT NULL,
      harga INT NOT NULL,
      stok INT NOT NULL DEFAULT 15,
      gambar VARCHAR(255) DEFAULT NULL,
      deskripsi TEXT NOT NULL,
      dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $koneksi->query("CREATE TABLE IF NOT EXISTS pesanan (
      id_pesanan INT AUTO_INCREMENT PRIMARY KEY,
      kode_pesanan VARCHAR(30) NOT NULL UNIQUE,
      id_user INT DEFAULT NULL,
      nama_penerima VARCHAR(120) NOT NULL,
      no_hp VARCHAR(25) NOT NULL,
      alamat TEXT NOT NULL,
      tanggal_kirim DATE NOT NULL,
      slot_waktu VARCHAR(50) NOT NULL DEFAULT 'Pagi (09.00 - 12.00 WIB)',
      metode_bayar ENUM('QRIS', 'COD') NOT NULL DEFAULT 'QRIS',
      detail_item TEXT NOT NULL,
      subtotal INT NOT NULL,
      ongkir INT NOT NULL DEFAULT 20000,
      total_bayar INT NOT NULL,
      status_pesanan ENUM('Menunggu Pembayaran', 'Sedang Dirangkai', 'Dalam Pengiriman', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Sedang Dirangkai',
      dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $cekCol = $koneksi->query("SHOW COLUMNS FROM pesanan LIKE 'slot_waktu'");
    if ($cekCol && $cekCol->num_rows === 0) {
        $koneksi->query("ALTER TABLE pesanan ADD COLUMN slot_waktu VARCHAR(50) NOT NULL DEFAULT 'Pagi (09.00 - 12.00 WIB)' AFTER tanggal_kirim");
    }

    $cekProd = $koneksi->query("SELECT COUNT(*) AS jml FROM produk");
    if ($cekProd && (int)$cekProd->fetch_assoc()['jml'] === 0) {
        $koneksi->query("INSERT INTO produk (nama_produk, kategori, harga, stok, gambar, deskripsi) VALUES
        ('Velvet Blush Rose', 'Buket Mawar', 385000, 15, 'velvet_blush.svg', '20 tangkai mawar blush & eucalyptus segar dengan wrapping linen dan pita satin lembut.'),
        ('Pastel Scholar Bouquet', 'Wisuda', 295000, 20, 'pastel_scholar.svg', 'Peony & mawar pink muda, baby breath impor & kartu ucapan wisuda eksklusif.'),
        ('Peony Velvet Bloom Box', 'Bloom Box', 540000, 10, 'peony_bloombox.svg', 'Kotak beludru blush mewah berisi peony, garden rose & hydrangea segar.'),
        ('Ivory Ranunculus Bridal', 'Wedding', 690000, 8, 'ivory_bridal.svg', 'Buket pengantin elegan dengan ranunculus gading, sweet pea & anggrek putih.'),
        ('Pink Lily & Tulip Whisper', 'Buket Mawar', 420000, 14, 'pink_lily.svg', 'Lily & tulip merah muda pastel dengan balutan kertas sutra Korea & pita satin.'),
        ('La Vie en Rose Signature', 'Bloom Box', 485000, 12, 'lavie_signature.svg', 'Rangkaian mawar dusty rose signature dengan wrapping linen premium.')");
    }

    $cekAdmin = $koneksi->query("SELECT id_user FROM users WHERE email = 'admin@larissa.com' LIMIT 1");
    if ($cekAdmin && $cekAdmin->num_rows === 0) {
        $hashAdmin = password_hash('admin123', PASSWORD_DEFAULT);
        $stmtAdm = $koneksi->prepare("INSERT INTO users (nama, email, no_hp, password, role) VALUES ('Admin Larissa', 'admin@larissa.com', '081234567890', ?, 'admin')");
        if ($stmtAdm) {
            $stmtAdm->bind_param("s", $hashAdmin);
            $stmtAdm->execute();
            $stmtAdm->close();
        }
    }

    echo "Database & tabel siap.";
    exit;
}

if (!function_exists('e')) {
    function e($str) {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('rupiah')) {
    function rupiah($angka) {
        return 'Rp ' . number_format((int)$angka, 0, ',', '.');
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in() {
        return isset($_SESSION['user']);
    }
}

if (!function_exists('is_admin')) {
    function is_admin() {
        return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
    }
}

if (!function_exists('cart_count')) {
    function cart_count() {
        $total = 0;
        foreach ($_SESSION['keranjang'] ?? [] as $item) {
            if (is_array($item)) {
                $total += (int)($item['qty'] ?? $item['jumlah'] ?? 1);
            } else {
                $total += (int)$item;
            }
        }
        return $total;
    }
}

if (!function_exists('produk_img_src')) {
    function produk_img_src($gambar) {
        if (!empty($gambar) && file_exists(__DIR__ . '/uploads/' . $gambar)) {
            return 'uploads/' . e($gambar);
        }
        return 'uploads/velvet_blush.svg';
    }
}
?>