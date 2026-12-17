-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 17, 2026 at 06:57 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `larissa_florist`
--

-- --------------------------------------------------------

--
-- Table structure for table `pesanan`
--

CREATE TABLE `pesanan` (
  `id_pesanan` int(11) NOT NULL,
  `kode_pesanan` varchar(30) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `nama_penerima` varchar(120) NOT NULL,
  `no_hp` varchar(25) NOT NULL,
  `alamat` text NOT NULL,
  `tanggal_kirim` date NOT NULL,
  `slot_waktu` varchar(50) NOT NULL DEFAULT 'Pagi (09.00 - 12.00 WIB)',
  `metode_bayar` enum('QRIS','COD') NOT NULL DEFAULT 'QRIS',
  `detail_item` text NOT NULL,
  `subtotal` int(11) NOT NULL,
  `ongkir` int(11) NOT NULL DEFAULT 20000,
  `total_bayar` int(11) NOT NULL,
  `status_pesanan` enum('Menunggu Pembayaran','Sedang Dirangkai','Dalam Pengiriman','Selesai','Dibatalkan') NOT NULL DEFAULT 'Sedang Dirangkai',
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pesanan`
--

INSERT INTO `pesanan` (`id_pesanan`, `kode_pesanan`, `id_user`, `nama_penerima`, `no_hp`, `alamat`, `tanggal_kirim`, `slot_waktu`, `metode_bayar`, `detail_item`, `subtotal`, `ongkir`, `total_bayar`, `status_pesanan`, `dibuat_pada`) VALUES
(1, 'LRS-967881', 2, 'putri riyanti', '0895391387143', 'jl sasak', '2026-12-14', 'Pagi (09.00 - 12.00 WIB)', 'QRIS', 'bunga lily (1x), Catatan/Ucapan: \"hbd\"', 485000, 20000, 505000, 'Dalam Pengiriman', '2026-12-14 07:05:53'),
(2, 'LRS-989183', 2, 'putri riyanti', '081234567890', 'jl raya', '2026-12-15', 'Pagi (09.00 - 12.00 WIB)', 'COD', 'bunga mawar pastel (1x)', 540000, 20000, 560000, 'Selesai', '2026-12-14 07:37:38'),
(3, 'LRS-360696', NULL, 'mnda', '0895391387143', 'jl.condet', '2026-12-17', 'Pagi (09.00 - 12.00 WIB)', 'COD', 'bunga lily (1x), Catatan/Ucapan: \"hbd\"', 485000, 20000, 505000, 'Sedang Dirangkai', '2026-12-17 04:41:14'),
(4, 'LRS-273910', 3, 'nur hafifah', '0897657865', 'jl.kemang', '2026-12-17', 'Pagi (09.00 - 12.00 WIB)', 'QRIS', 'baby breath (1x), Catatan/Ucapan: \"hbd\"', 385000, 20000, 405000, 'Selesai', '2026-12-17 04:44:18'),
(5, 'LRS-240838', 3, 'nur hafifah', '08958044324', 'jl.kemang', '2026-12-17', 'Pagi (09.00 - 12.00 WIB)', 'COD', ' (1x), Catatan/Ucapan: \"hbd\"', 295000, 20000, 315000, 'Dalam Pengiriman', '2026-12-17 05:04:26'),
(6, 'LRS-687028', 3, 'nur hafifah', '0895391387143', 'jl.kemang', '2026-12-17', 'Pagi (09.00 - 12.00 WIB)', 'COD', 'bunga tulip (1x), Catatan/Ucapan: \"happy birthday\"', 350000, 20000, 370000, 'Menunggu Pembayaran', '2026-12-17 11:37:12');

-- --------------------------------------------------------

--
-- Table structure for table `produk`
--

CREATE TABLE `produk` (
  `id_produk` int(11) NOT NULL,
  `nama_produk` varchar(150) NOT NULL,
  `kategori` varchar(80) NOT NULL,
  `harga` int(11) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 15,
  `gambar` varchar(255) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `produk`
--

INSERT INTO `produk` (`id_produk`, `nama_produk`, `kategori`, `harga`, `stok`, `gambar`, `deskripsi`, `dibuat_pada`) VALUES
(1, 'baby breath', 'Wedding', 385000, 15, 'baby breath.jpeg', 'Rangkaian bunga bernuansa putih lembut dengan aksen baby breath yang anggun untuk momen istimewa atau wedding.', '2026-12-14 06:57:04'),
(2, 'bunga aster putih', 'Wisuda', 295000, 19, 'bunga aster putih.jpeg', 'Buket bunga aster putih segar dengan nuansa lembut dan manis, cocok untuk hadiah wisuda maupun momen spesial.', '2026-12-14 06:57:04'),
(3, 'bunga mawar pastel', 'Bloom Box', 540000, 10, 'bunga mawar pastel.jpeg', 'Rangkaian bunga bernuansa pastel lembut yang manis dan menawan untuk kado spesial.', '2026-12-14 06:57:04'),
(5, 'bunga peony', 'Buket Mawar', 420000, 14, 'bunga peony.jpeg', 'Buket bunga bernuansa merah muda lembut yang manis dan elegan untuk hadiah ulang tahun atau apresiasi.', '2026-12-14 06:57:04'),
(6, 'bunga lily', 'Bloom Box', 485000, 10, 'bunga lily.jpeg', 'Rangkaian bunga lily pink-putih yang mencolok dan elegan, cocok untuk momen istimewa atau hadiah berkesan.', '2026-12-14 06:57:04'),
(7, 'bunga pom pom', 'Buket Mawar', 250000, 23, 'bunga pom pom.jpeg', 'Rangkaian bunga pom-pom putih bertekstur lembut dan penuh, pas untuk kado ulang tahun atau ucapan apresiasi.', '2026-12-14 07:20:00'),
(8, 'bunga tulip', 'Buket Mawar', 350000, 14, 'bunga tulip.jpeg', ' Buket bunga tulip pink dan putih dengan balutan wrapping pastel yang segar, manis, dan menawan.', '2026-12-14 07:21:23'),
(9, 'carnations pastel', 'Wisuda', 150000, 30, 'carnations pastel.jpeg', 'Buket bunga anyelir (carnation) bernuansa pastel lembut dengan pita rapi, cocok untuk hadiah penuh perhatian.', '2026-12-14 07:22:00'),
(10, 'spray rose', 'Wedding', 250000, 20, 'spray rose.jpeg', 'Buket spray rose bernuansa peachy pink lembut dengan wrapping minimalis yang manis dan hangat.', '2026-12-14 07:22:26'),
(11, 'sunflower', 'Buket Mawar', 230000, 15, 'sunflower.jpeg', 'Buket bunga matahari cerah dengan wrapping kraft yang hangat, pas untuk memberi semangat atau ucapan selamat.', '2026-12-14 07:22:52');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(120) NOT NULL,
  `no_hp` varchar(25) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') NOT NULL DEFAULT 'customer',
  `dibuat_pada` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `email`, `no_hp`, `password`, `role`, `dibuat_pada`) VALUES
(1, 'Admin Larissa', 'admin@larissa.com', '081234567890', 'admin123', 'admin', '2026-12-14 06:57:47'),
(2, 'putri riyanti', 'futtrie@larissa.com', '0895391387143', '$2y$10$wsadeY8394NKF3W.gemJn.guqVBCFEeA0RH/fuUgI4Oy.TK7eQhIK', 'customer', '2026-12-14 07:00:16'),
(3, 'nur hafifah', 'fifah@gmail.com', '08958044324', '$2y$10$zCJfYK48d6fEiDLPsYkSGu8PT/YAesT.RungzOoe.oI9QhFckSURm', 'customer', '2026-12-17 04:24:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD UNIQUE KEY `kode_pesanan` (`kode_pesanan`);

--
-- Indexes for table `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id_produk`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id_pesanan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `produk`
--
ALTER TABLE `produk`
  MODIFY `id_produk` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
