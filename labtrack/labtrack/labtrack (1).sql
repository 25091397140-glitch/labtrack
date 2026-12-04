-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 09:20 AM
-- Server version: 10.4.32-MariaDB-log
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `labtrack`
--

-- --------------------------------------------------------

--
-- Table structure for table `alat`
--

CREATE TABLE `alat` (
  `id_alat` int(11) NOT NULL,
  `id_kategori` int(11) NOT NULL,
  `nama_alat` varchar(100) NOT NULL,
  `merek` varchar(100) DEFAULT NULL,
  `model` varchar(100) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alat`
--

INSERT INTO `alat` (`id_alat`, `id_kategori`, `nama_alat`, `merek`, `model`, `deskripsi`) VALUES
(1, 1, 'Komputer Desktop', 'Lenovo', 'ThinkCentre', 'Komputer untuk praktikum Laboratorium Informatika'),
(3, 1, 'router', 'TP-Link', 'WR840', NULL),
(4, 1, 'router', 'TP-Link', 'WR840', NULL),
(5, 2, 'router', 'TP-Link', 'WR840', NULL),
(6, 1, 'komputer desktop', 'lenovo', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `detail_peminjaman`
--

CREATE TABLE `detail_peminjaman` (
  `id_detail` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_unit` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_peminjaman`
--

INSERT INTO `detail_peminjaman` (`id_detail`, `id_peminjaman`, `id_unit`) VALUES
(1, 1, 1),
(5, 2, 1),
(6, 2, 2),
(7, 3, 1),
(8, 3, 2),
(9, 4, 1),
(10, 5, 9),
(11, 6, 10),
(12, 7, 1);

-- --------------------------------------------------------

--
-- Table structure for table `detail_pengembalian`
--

CREATE TABLE `detail_pengembalian` (
  `id_detail_pengembalian` int(11) NOT NULL,
  `id_pengembalian` int(11) NOT NULL,
  `id_detail` int(11) NOT NULL,
  `kondisi_saat_kembali` enum('baik','rusak','perlu_perbaikan') NOT NULL,
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `detail_pengembalian`
--

INSERT INTO `detail_pengembalian` (`id_detail_pengembalian`, `id_pengembalian`, `id_detail`, `kondisi_saat_kembali`, `catatan`) VALUES
(1, 1, 1, 'baik', 'Unit PC001 dikembalikan dalam kondisi baik'),
(3, 2, 7, 'baik', NULL),
(4, 3, 8, 'rusak', 'layar retak'),
(5, 4, 10, 'baik', NULL),
(6, 5, 9, 'baik', NULL),
(7, 6, 11, 'baik', NULL),
(8, 7, 12, 'baik', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `kategori`
--

CREATE TABLE `kategori` (
  `id_kategori` int(11) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `kategori`
--

INSERT INTO `kategori` (`id_kategori`, `nama_kategori`, `deskripsi`) VALUES
(1, 'Komputer dan Periferal', 'Perangkat komputer dan aksesorinya'),
(2, 'Jaringan Komputer', 'Perangkat untuk kebutuhan jaringan komputer'),
(3, 'Elektronika dan Mikrokontroler', 'Perangkat elektronika dan mikrokontroler'),
(4, 'Perangkat Multimedia', 'Perangkat pendukung multimedia'),
(5, 'Peralatan Praktik', 'Peralatan untuk kegiatan praktikum'),
(6, 'Media Penyimpanan', 'Perangkat penyimpanan data');

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id_peminjaman` int(11) NOT NULL,
  `id_user` int(11) NOT NULL,
  `id_admin` int(11) DEFAULT NULL,
  `tanggal_pengajuan` datetime DEFAULT current_timestamp(),
  `tanggal_pinjam` date NOT NULL,
  `tanggal_rencana_kembali` date NOT NULL,
  `status` enum('menunggu','disetujui','ditolak','berlangsung','selesai') NOT NULL DEFAULT 'menunggu',
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id_peminjaman`, `id_user`, `id_admin`, `tanggal_pengajuan`, `tanggal_pinjam`, `tanggal_rencana_kembali`, `status`, `catatan`) VALUES
(1, 3, 1, '2026-11-30 20:26:28', '2026-12-01', '2026-12-03', 'selesai', 'Pengujian transaksi peminjaman LABTRACK'),
(2, 3, 1, '2026-12-01 06:52:58', '2026-12-01', '2026-12-03', 'ditolak', 'tes pengajuan'),
(3, 3, 1, '2026-12-01 07:04:07', '2026-12-01', '2026-12-03', 'selesai', 'tes'),
(4, 3, 1, '2026-12-01 07:51:14', '2026-12-01', '2026-12-02', 'selesai', NULL),
(5, 3, 1, '2026-12-01 09:36:48', '2026-12-01', '2026-12-02', 'selesai', NULL),
(6, 3, 1, '2026-12-01 09:40:30', '2026-12-01', '2026-12-03', 'selesai', NULL),
(7, 3, 1, '2026-12-01 11:31:46', '2026-12-01', '2026-12-02', 'selesai', 'tes pengajuan');

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id_pengembalian` int(11) NOT NULL,
  `id_peminjaman` int(11) NOT NULL,
  `id_admin` int(11) NOT NULL,
  `tanggal_pengembalian` datetime DEFAULT current_timestamp(),
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id_pengembalian`, `id_peminjaman`, `id_admin`, `tanggal_pengembalian`, `catatan`) VALUES
(1, 1, 1, '2026-11-30 20:32:11', 'Pengujian proses pengembalian LABTRACK'),
(2, 3, 1, '2026-12-01 07:19:20', NULL),
(3, 3, 1, '2026-12-01 07:22:16', NULL),
(4, 5, 1, '2026-12-01 09:52:12', NULL),
(5, 4, 1, '2026-12-01 09:52:41', NULL),
(6, 6, 1, '2026-12-01 09:54:03', NULL),
(7, 7, 1, '2026-12-01 11:33:15', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `unit_alat`
--

CREATE TABLE `unit_alat` (
  `id_unit` int(11) NOT NULL,
  `id_alat` int(11) NOT NULL,
  `kode_unit` varchar(30) NOT NULL,
  `nomor_seri` varchar(100) DEFAULT NULL,
  `lokasi_penyimpanan` varchar(100) NOT NULL,
  `kondisi` enum('baik','rusak','perlu_perbaikan') NOT NULL DEFAULT 'baik',
  `status_unit` enum('tersedia','dipinjam','tidak_tersedia') NOT NULL DEFAULT 'tersedia',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `unit_alat`
--

INSERT INTO `unit_alat` (`id_unit`, `id_alat`, `kode_unit`, `nomor_seri`, `lokasi_penyimpanan`, `kondisi`, `status_unit`, `created_at`) VALUES
(1, 1, 'PC001', 'SN-PC-001', 'Lab Komputer 1', 'baik', 'tersedia', '2026-11-30 13:05:44'),
(2, 1, 'PC002', 'SN-PC-002', 'Lab Komputer 1', 'rusak', 'tidak_tersedia', '2026-11-30 13:05:44'),
(9, 3, 'R001', 'SN-R-001', 'Lab Komputer 1', 'baik', 'tersedia', '2026-12-01 02:33:42'),
(10, 1, 'PC006', 'SN-PC-006', 'Lab Komputer 1', 'baik', 'tersedia', '2026-12-01 02:39:36');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','peminjam') NOT NULL DEFAULT 'peminjam',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `nama`, `username`, `password`, `role`, `created_at`) VALUES
(1, 'Admin Pengujian', 'adminlab', '$2y$10$C6/1G.hSr0ByfEGNPO6F0OwxzC1oCnYwzxTFuOJ10UUhJIieMnzDO', 'admin', '2026-11-30 13:10:11'),
(3, 'Peminjam Pengujian', 'peminjam01', '$2y$10$HMoo.0PaJ3DCwkPI3bqENOX5oj0ltc/z99YqEoPZb.pzupq5ETnX2', 'peminjam', '2026-11-30 13:11:46'),
(5, 'Budi tes', 'budi01', '$2y$10$WlbqpmcVVqZ2fBLdtAtbs.M9b0x/qQT9IBbKBI.b7vAev0niiy0uG', 'peminjam', '2026-11-30 20:48:20'),
(6, 'jacin', 'jacin8', '$2y$10$x14lWOtuf2QU83fX.bU3EOSXgsiqmuCY7SAZsbQGqxhvBFtQ372Mu', 'peminjam', '2026-11-30 20:59:23'),
(7, 'dafa', 'dapo', '$2y$10$Sez27VpMI5uZJpDy.cqj9.e7BrDRbNVNIO25r4SRBH54AcIlbLEX.', 'peminjam', '2026-12-01 04:29:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alat`
--
ALTER TABLE `alat`
  ADD PRIMARY KEY (`id_alat`),
  ADD KEY `fk_alat_kategori` (`id_kategori`);

--
-- Indexes for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD PRIMARY KEY (`id_detail`),
  ADD UNIQUE KEY `id_peminjaman` (`id_peminjaman`,`id_unit`),
  ADD KEY `fk_detail_unit` (`id_unit`);

--
-- Indexes for table `detail_pengembalian`
--
ALTER TABLE `detail_pengembalian`
  ADD PRIMARY KEY (`id_detail_pengembalian`),
  ADD UNIQUE KEY `id_detail` (`id_detail`),
  ADD KEY `fk_detail_pengembalian` (`id_pengembalian`);

--
-- Indexes for table `kategori`
--
ALTER TABLE `kategori`
  ADD PRIMARY KEY (`id_kategori`),
  ADD UNIQUE KEY `nama_kategori` (`nama_kategori`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id_peminjaman`),
  ADD KEY `fk_peminjaman_user` (`id_user`),
  ADD KEY `fk_peminjaman_admin` (`id_admin`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id_pengembalian`),
  ADD KEY `fk_pengembalian_peminjaman` (`id_peminjaman`),
  ADD KEY `fk_pengembalian_admin` (`id_admin`);

--
-- Indexes for table `unit_alat`
--
ALTER TABLE `unit_alat`
  ADD PRIMARY KEY (`id_unit`),
  ADD UNIQUE KEY `kode_unit` (`kode_unit`),
  ADD UNIQUE KEY `nomor_seri` (`nomor_seri`),
  ADD KEY `fk_unit_alat` (`id_alat`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `alat`
--
ALTER TABLE `alat`
  MODIFY `id_alat` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  MODIFY `id_detail` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `detail_pengembalian`
--
ALTER TABLE `detail_pengembalian`
  MODIFY `id_detail_pengembalian` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `kategori`
--
ALTER TABLE `kategori`
  MODIFY `id_kategori` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id_peminjaman` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id_pengembalian` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `unit_alat`
--
ALTER TABLE `unit_alat`
  MODIFY `id_unit` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alat`
--
ALTER TABLE `alat`
  ADD CONSTRAINT `fk_alat_kategori` FOREIGN KEY (`id_kategori`) REFERENCES `kategori` (`id_kategori`) ON UPDATE CASCADE;

--
-- Constraints for table `detail_peminjaman`
--
ALTER TABLE `detail_peminjaman`
  ADD CONSTRAINT `fk_detail_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_unit` FOREIGN KEY (`id_unit`) REFERENCES `unit_alat` (`id_unit`) ON UPDATE CASCADE;

--
-- Constraints for table `detail_pengembalian`
--
ALTER TABLE `detail_pengembalian`
  ADD CONSTRAINT `fk_detail_peminjaman_kembali` FOREIGN KEY (`id_detail`) REFERENCES `detail_peminjaman` (`id_detail`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_pengembalian` FOREIGN KEY (`id_pengembalian`) REFERENCES `pengembalian` (`id_pengembalian`) ON UPDATE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `fk_peminjaman_admin` FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_peminjaman_user` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE;

--
-- Constraints for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD CONSTRAINT `fk_pengembalian_admin` FOREIGN KEY (`id_admin`) REFERENCES `users` (`id_user`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengembalian_peminjaman` FOREIGN KEY (`id_peminjaman`) REFERENCES `peminjaman` (`id_peminjaman`) ON UPDATE CASCADE;

--
-- Constraints for table `unit_alat`
--
ALTER TABLE `unit_alat`
  ADD CONSTRAINT `fk_unit_alat` FOREIGN KEY (`id_alat`) REFERENCES `alat` (`id_alat`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
