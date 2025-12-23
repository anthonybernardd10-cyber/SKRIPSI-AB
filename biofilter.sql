-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 23, 2025 at 03:43 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.26

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `biofilter`
--

-- --------------------------------------------------------

--
-- Table structure for table `bahanbaku`
--

CREATE TABLE `bahanbaku` (
  `BahanBaku_ID` int NOT NULL,
  `namaBahanBaku` varchar(50) NOT NULL,
  `tanggalMasuk` date NOT NULL,
  `tanggalKadaluwarsa` date NOT NULL,
  `satuan` varchar(50) NOT NULL,
  `stok` int NOT NULL,
  `hargaPerSatuan` decimal(12,2) NOT NULL,
  `totalHarga` decimal(12,2) NOT NULL,
  `Supplier_ID` int NOT NULL,
  `KategoriBB_ID` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bahanbaku`
--

INSERT INTO `bahanbaku` (`BahanBaku_ID`, `namaBahanBaku`, `tanggalMasuk`, `tanggalKadaluwarsa`, `satuan`, `stok`, `hargaPerSatuan`, `totalHarga`, `Supplier_ID`, `KategoriBB_ID`) VALUES
(13, 'Resin 235/235A', '2025-11-18', '2027-11-23', 'Kg', 12, 12000.00, 144000.00, 9, 4),
(29, 'Catalyst', '2025-11-13', '2025-11-22', 'Kg', 5, 14000.00, 70000.00, 9, 4),
(30, 'WR 800', '2025-06-15', '2025-06-17', 'Kg', 90, 15000.00, 1350000.00, 9, 4),
(31, 'Mat 300/300 Jushi', '2025-06-13', '2026-07-23', 'Kg', 107, 13500.00, 1444500.00, 9, 4),
(34, 'Cat Biru', '2025-11-15', '2025-11-27', 'Kg', 10, 20000.00, 200000.00, 9, 4),
(35, 'Yellow Cat', '2025-11-15', '2025-11-18', 'Kg', 2, 10000.00, 20000.00, 9, 5);

-- --------------------------------------------------------

--
-- Table structure for table `detailbahanbakuprodukfrp`
--

CREATE TABLE `detailbahanbakuprodukfrp` (
  `DetailBBFRP_ID` int NOT NULL,
  `Produk_ID` int NOT NULL,
  `BahanBaku_ID` int NOT NULL,
  `QtyPemakaian` float NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `detailbahanbakuprodukfrp`
--

INSERT INTO `detailbahanbakuprodukfrp` (`DetailBBFRP_ID`, `Produk_ID`, `BahanBaku_ID`, `QtyPemakaian`) VALUES
(5, 33, 29, 2),
(6, 33, 13, 1);

-- --------------------------------------------------------

--
-- Table structure for table `historybahanbaku`
--

CREATE TABLE `historybahanbaku` (
  `HistoryBB_ID` int NOT NULL,
  `BahanBaku_ID` int DEFAULT NULL,
  `User_ID` int NOT NULL,
  `Aktivitas` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL DEFAULT 'Update Bahan',
  `Perubahan` text NOT NULL,
  `Tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `historybahanbaku`
--

INSERT INTO `historybahanbaku` (`HistoryBB_ID`, `BahanBaku_ID`, `User_ID`, `Aktivitas`, `Perubahan`, `Tanggal`) VALUES
(1, 13, 14, 'Kurangi Stok', 'Stok: 14 → 13', '2025-11-20 22:19:16'),
(2, 13, 14, 'Kurangi Stok', 'Stok: 13 → 12', '2025-11-20 22:19:23'),
(3, 29, 14, 'Tambah Stok', 'Stok: 2 → 3', '2025-12-10 09:41:40'),
(4, 29, 14, 'Tambah Stok', 'Stok: 3 → 4', '2025-12-10 09:41:41'),
(5, 29, 14, 'Tambah Stok', 'Stok: 4 → 5', '2025-12-10 09:41:42');

-- --------------------------------------------------------

--
-- Table structure for table `historyprodukfrp`
--

CREATE TABLE `historyprodukfrp` (
  `History_ID` int NOT NULL,
  `Produk_ID` int DEFAULT NULL,
  `User_ID` int NOT NULL,
  `Aktivitas` varchar(255) NOT NULL,
  `Perubahan` text NOT NULL,
  `Tanggal` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `historyprodukfrp`
--

INSERT INTO `historyprodukfrp` (`History_ID`, `Produk_ID`, `User_ID`, `Aktivitas`, `Perubahan`, `Tanggal`) VALUES
(1, 32, 13, 'Tambah Unit', 'Unit: 3 → 4', '2025-11-17 19:53:13'),
(2, NULL, 13, 'Tambah Produk', 'Produk baru: UI82', '2025-11-17 19:54:16'),
(3, NULL, 13, 'Hapus Produk', 'Produk dihapus: UI82', '2025-11-17 23:25:36'),
(4, NULL, 13, 'Tambah Produk', 'Produk baru: BFRO-20', '2025-11-17 23:26:32'),
(5, NULL, 13, 'Tambah Produk', 'Produk baru: BT-20422', '2025-11-18 00:19:14'),
(6, NULL, 13, 'Hapus Produk', 'Produk dihapus: BT-20422', '2025-11-18 00:19:32'),
(7, 41, 13, 'Tambah Produk', 'Produk baru: BFRO-250', '2025-11-20 22:04:00'),
(8, 41, 13, 'Tambah Unit', 'Unit: 1 → 2', '2025-11-20 22:04:11'),
(9, 41, 13, 'Update Produk', 'Kategori: BR-SERIES → Water Storage Tank; Nama Produk: BFRO-250 → BFRO-200', '2025-11-20 22:04:28'),
(10, NULL, 13, 'Hapus Produk', 'Produk dihapus: BFRO-20', '2025-11-20 22:04:43'),
(11, NULL, 13, 'Tambah Produk', 'Produk baru: BFRO-220', '2025-11-20 22:14:04'),
(12, NULL, 13, 'Tambah Unit', 'Unit: 2 → 3', '2025-11-20 22:14:10'),
(13, NULL, 13, 'Kurangi Unit', 'Unit: 3 → 2', '2025-11-20 22:14:12'),
(14, NULL, 13, 'Update Produk', 'Kategori: Sewage Treatment Plant → BR-SERIES; Nama Produk: BFRO-220 → BFRO-210', '2025-11-20 22:14:19'),
(15, NULL, 13, 'Hapus Produk', 'Produk dihapus: BFRO-210', '2025-11-20 22:14:23'),
(16, 32, 14, 'Tambah Unit', 'Unit: 4 → 5', '2025-11-20 22:18:42'),
(17, 32, 14, 'Kurangi Unit', 'Unit: 5 → 4', '2025-11-20 22:18:44'),
(18, 32, 13, 'Tambah Unit', 'Unit: 4 → 5', '2025-12-03 22:38:14'),
(19, 32, 13, 'Tambah Unit', 'Unit: 5 → 6', '2025-12-10 04:47:42');

-- --------------------------------------------------------

--
-- Table structure for table `kategoribb`
--

CREATE TABLE `kategoribb` (
  `KategoriBB_ID` int NOT NULL,
  `namaKategoriBB` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategoribb`
--

INSERT INTO `kategoribb` (`KategoriBB_ID`, `namaKategoriBB`) VALUES
(4, 'Serat Fiber'),
(5, 'Kimia Cair');

-- --------------------------------------------------------

--
-- Table structure for table `kategoriprodukfrp`
--

CREATE TABLE `kategoriprodukfrp` (
  `KategoriFRP_ID` int NOT NULL,
  `namaKategoriFRP` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kategoriprodukfrp`
--

INSERT INTO `kategoriprodukfrp` (`KategoriFRP_ID`, `namaKategoriFRP`) VALUES
(13, 'Water Storage Tank'),
(14, 'Sewage Treatment Plant'),
(15, 'BR-SERIES');

-- --------------------------------------------------------

--
-- Table structure for table `produkfrp`
--

CREATE TABLE `produkfrp` (
  `Produk_ID` int NOT NULL,
  `KategoriFRP_ID` int NOT NULL,
  `namaProduk` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `tanggalProduksi` date NOT NULL,
  `spesifikasi` int NOT NULL,
  `satuan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `unit` int NOT NULL,
  `harga` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `produkfrp`
--

INSERT INTO `produkfrp` (`Produk_ID`, `KategoriFRP_ID`, `namaProduk`, `tanggalProduksi`, `spesifikasi`, `satuan`, `unit`, `harga`) VALUES
(32, 15, 'BR-062', '2025-10-24', 121, 'm3', 6, 12000000.00),
(33, 14, 'BFRO-15', '2025-11-19', 1500, 'm3', 1, 35000000.00),
(34, 13, 'GT-2000', '2025-06-19', 2000, 'liter', 2, 25000000.00),
(35, 14, 'BFRO-40', '2025-04-15', 4000, 'm3', 2, 100000000.00),
(41, 13, 'BFRO-200', '2025-11-12', 250, 'm3', 2, 232000000.00);

-- --------------------------------------------------------

--
-- Table structure for table `rop_ss`
--

CREATE TABLE `rop_ss` (
  `KonfigROPSS_ID` int NOT NULL,
  `BahanBaku_ID` int NOT NULL,
  `TotalStok` int NOT NULL,
  `PakaiHariMaks` decimal(12,2) NOT NULL,
  `AvgPakai` decimal(12,2) NOT NULL,
  `latestLeadTime` int NOT NULL,
  `LeadtimeMaks` int NOT NULL,
  `avgLeadTime` decimal(12,2) NOT NULL,
  `leadTimeDemand` decimal(12,2) NOT NULL,
  `ReorderPoint` decimal(12,2) NOT NULL,
  `SafetyStock` decimal(12,2) NOT NULL,
  `Supplier_ID` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `rop_ss`
--

INSERT INTO `rop_ss` (`KonfigROPSS_ID`, `BahanBaku_ID`, `TotalStok`, `PakaiHariMaks`, `AvgPakai`, `latestLeadTime`, `LeadtimeMaks`, `avgLeadTime`, `leadTimeDemand`, `ReorderPoint`, `SafetyStock`, `Supplier_ID`) VALUES
(10, 13, 11, 150.00, 36.30, 3, 3, 3.00, 109.00, 450.10, 341.10, 0),
(13, 31, 5, 35.40, 8.70, 3, 3, 3.00, 26.00, 106.10, 80.10, 0),
(14, 30, 1, 27.10, 6.90, 3, 3, 3.00, 20.60, 81.20, 60.60, 0),
(15, 29, 1, 1.50, 0.30, 3, 3, 3.00, 0.90, 4.50, 3.60, 0),
(18, 34, 10, 5.00, 2.00, 2, 3, 2.00, 10.00, 21.00, 11.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `Supplier_ID` int NOT NULL,
  `fullName` varchar(50) NOT NULL,
  `alamat` text NOT NULL,
  `no_Telp` varchar(20) NOT NULL,
  `no_Rekening` varchar(30) NOT NULL,
  `email` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`Supplier_ID`, `fullName`, `alamat`, `no_Telp`, `no_Rekening`, `email`) VALUES
(9, 'UD Catalyst Solusi', 'Jalan PIk raya dua nomor 10', '081211783506', '75807128395', 'info@catalystsolusi.co.id');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `User_ID` int NOT NULL,
  `fullName` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `no_Telp` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `dob` date NOT NULL,
  `email` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `role` enum('pemilik','karyawan') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`User_ID`, `fullName`, `username`, `password`, `no_Telp`, `dob`, `email`, `role`) VALUES
(13, 'Hendrik Pang', 'Hendrik', 'jualan', '081211783506', '2025-11-03', 'info@catalystsolusi.co.id', 'pemilik'),
(14, 'Bejo Dwiyanto', 'Bejo', 'dono', '08121275406', '2025-10-29', 'jodalykule@bitbox.my.id', 'karyawan');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bahanbaku`
--
ALTER TABLE `bahanbaku`
  ADD PRIMARY KEY (`BahanBaku_ID`);

--
-- Indexes for table `detailbahanbakuprodukfrp`
--
ALTER TABLE `detailbahanbakuprodukfrp`
  ADD PRIMARY KEY (`DetailBBFRP_ID`),
  ADD KEY `fk_detail_produk` (`Produk_ID`),
  ADD KEY `fk_detail_bahan` (`BahanBaku_ID`);

--
-- Indexes for table `historybahanbaku`
--
ALTER TABLE `historybahanbaku`
  ADD PRIMARY KEY (`HistoryBB_ID`),
  ADD KEY `User_ID` (`User_ID`),
  ADD KEY `historybahanbaku_ibfk_1` (`BahanBaku_ID`);

--
-- Indexes for table `historyprodukfrp`
--
ALTER TABLE `historyprodukfrp`
  ADD PRIMARY KEY (`History_ID`),
  ADD KEY `fk_history_user` (`User_ID`),
  ADD KEY `historyprodukfrp_ibfk_1` (`Produk_ID`);

--
-- Indexes for table `kategoribb`
--
ALTER TABLE `kategoribb`
  ADD PRIMARY KEY (`KategoriBB_ID`);

--
-- Indexes for table `kategoriprodukfrp`
--
ALTER TABLE `kategoriprodukfrp`
  ADD PRIMARY KEY (`KategoriFRP_ID`);

--
-- Indexes for table `produkfrp`
--
ALTER TABLE `produkfrp`
  ADD PRIMARY KEY (`Produk_ID`),
  ADD KEY `KategoriFRP_ID` (`KategoriFRP_ID`);

--
-- Indexes for table `rop_ss`
--
ALTER TABLE `rop_ss`
  ADD PRIMARY KEY (`KonfigROPSS_ID`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`Supplier_ID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`User_ID`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bahanbaku`
--
ALTER TABLE `bahanbaku`
  MODIFY `BahanBaku_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `detailbahanbakuprodukfrp`
--
ALTER TABLE `detailbahanbakuprodukfrp`
  MODIFY `DetailBBFRP_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `historybahanbaku`
--
ALTER TABLE `historybahanbaku`
  MODIFY `HistoryBB_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `historyprodukfrp`
--
ALTER TABLE `historyprodukfrp`
  MODIFY `History_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `kategoribb`
--
ALTER TABLE `kategoribb`
  MODIFY `KategoriBB_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `kategoriprodukfrp`
--
ALTER TABLE `kategoriprodukfrp`
  MODIFY `KategoriFRP_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `produkfrp`
--
ALTER TABLE `produkfrp`
  MODIFY `Produk_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `rop_ss`
--
ALTER TABLE `rop_ss`
  MODIFY `KonfigROPSS_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `Supplier_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `User_ID` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `detailbahanbakuprodukfrp`
--
ALTER TABLE `detailbahanbakuprodukfrp`
  ADD CONSTRAINT `fk_detail_bahan` FOREIGN KEY (`BahanBaku_ID`) REFERENCES `bahanbaku` (`BahanBaku_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_detail_produk` FOREIGN KEY (`Produk_ID`) REFERENCES `produkfrp` (`Produk_ID`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `historybahanbaku`
--
ALTER TABLE `historybahanbaku`
  ADD CONSTRAINT `historybahanbaku_ibfk_1` FOREIGN KEY (`BahanBaku_ID`) REFERENCES `bahanbaku` (`BahanBaku_ID`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `historybahanbaku_ibfk_2` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `historyprodukfrp`
--
ALTER TABLE `historyprodukfrp`
  ADD CONSTRAINT `fk_history_user` FOREIGN KEY (`User_ID`) REFERENCES `users` (`User_ID`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `historyprodukfrp_ibfk_1` FOREIGN KEY (`Produk_ID`) REFERENCES `produkfrp` (`Produk_ID`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `produkfrp`
--
ALTER TABLE `produkfrp`
  ADD CONSTRAINT `produkfrp_ibfk_1` FOREIGN KEY (`KategoriFRP_ID`) REFERENCES `kategoriprodukfrp` (`KategoriFRP_ID`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
