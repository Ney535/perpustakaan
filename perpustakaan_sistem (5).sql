-- phpMyAdmin SQL Dump
-- version 5.1.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 24, 2026 at 03:44 PM
-- Server version: 10.4.21-MariaDB
-- PHP Version: 8.0.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `perpustakaan_sistem`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nik` varchar(20) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_telepon` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `jabatan` varchar(50) DEFAULT 'Petugas',
  `foto` varchar(255) DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `password`, `nik`, `nama_lengkap`, `email`, `no_telepon`, `alamat`, `jabatan`, `foto`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'mamannur', '11111', 'ADMIN210669', 'Echa Ardia P', 'ardiawwchacha@gmail.com', '085745770970', '', 'Petugas', NULL, 1, '2026-04-29 13:04:21', '2026-05-17 22:39:11'),
(3, 'ney', '05030', 'ADMIN497621', 'neysa', 'diniartara@gmail.com', '099743788765', 'cihonje', 'Petugas', NULL, 1, '2026-05-11 03:32:35', '2026-05-11 03:32:35'),
(5, 'echaardia', 'alika', '2256487955546', 'Jonathan Soehartono', 'ardiachacha@gmail.com', '085745770970', '', 'Petugas', NULL, 1, '2026-05-18 07:25:07', '2026-05-18 07:25:07');

-- --------------------------------------------------------

--
-- Table structure for table `buku`
--

CREATE TABLE `buku` (
  `id` int(11) NOT NULL,
  `kode_buku` varchar(20) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `penulis` varchar(100) NOT NULL,
  `penerbit` varchar(100) DEFAULT NULL,
  `tahun_terbit` int(11) DEFAULT NULL,
  `isbn` varchar(20) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `jumlah_halaman` int(11) DEFAULT NULL,
  `lokasi_rak` varchar(20) DEFAULT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_tersedia` int(11) NOT NULL DEFAULT 0,
  `gambar` longblob DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `buku`
--

INSERT INTO `buku` (`id`, `kode_buku`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `isbn`, `kategori`, `deskripsi`, `jumlah_halaman`, `lokasi_rak`, `stok`, `stok_tersedia`, `gambar`, `created_at`, `updated_at`) VALUES
(1, 'BK001', 'Pemrograman PHP & MySQL', 'Andi Wijaya', 'Gramedia', 2023, '978-602-04-1234-5', 'Pemrograman', 'Buku panduan lengkap PHP dan MySQL untuk pemula hingga mahir', 350, 'RAK-A1', 5, 5, NULL, '2026-04-25 14:57:43', '2026-04-25 14:57:43'),
(2, 'BK002', 'Database Sistem', 'Rosa A.S.', 'Informa tika', 2022, '978-602-04-5678-9', '', 'Konsep dan implementasi database', 400, 'RAK-A2', 3, 3, '', '2026-04-25 14:57:43', '2026-05-17 22:42:04'),
(3, 'BK003', 'JavaScript Modern', 'David Flanagan', 'O\'Reilly', 2023, '978-059-651-774-8', 'Pemrograman', 'Panduan lengkap JavaScript ES6+', 700, 'RAK-A1', 4, 4, NULL, '2026-04-25 14:57:43', '2026-05-11 04:00:35'),
(4, 'BK004', 'UI/UX Design Principles', 'Don Norman', 'MIT Press', 2021, '978-026-252-675-9', 'Desain', 'Prinsip desain antarmuka pengguna', 300, 'RAK-B1', 2, 2, NULL, '2026-04-25 14:57:43', '2026-04-25 14:57:43'),
(5, 'BK005', 'Artificial Intelligence', 'Stuart Russell', 'Pearson P', 2022, '978-013-461-099-3', '', 'Pengantar kecerdasan buatan', 500, 'RAK-C1', 3, 3, '', '2026-04-25 14:57:43', '2026-05-17 22:41:01'),
(6, 'BK006', 'Network Security', 'William Stallings', 'Pearson', 2023, '978-013-444-428-4', 'Keamanan', 'Keamanan jaringan komputer', 450, 'RAK-C2', 2, 2, NULL, '2026-04-25 14:57:43', '2026-05-13 13:21:29'),
(7, 'BK007', 'Laravel Framework', 'Matt Stauffer', 'O\'Reilly', 2023, '978-149-193-608-5', 'Framework', 'Membangun aplikasi dengan Laravel', 550, 'RAK-A1', 5, 4, NULL, '2026-04-25 14:57:43', '2026-05-17 12:15:55'),
(10, 'BK008', 'Dilan 1990', 'Pidi Baiq', 'aGUNG', 2013, NULL, '', '', NULL, NULL, 10, 0, NULL, '2026-04-27 05:27:58', '2026-05-11 04:19:21'),
(12, 'BK012', 'Ronggeng Dukuh Paruk', 'Ahmad Tohari', 'Gramedia', 2021, NULL, '', '', NULL, NULL, 0, 0, NULL, '2026-04-29 12:54:33', '2026-05-17 12:58:05'),
(13, 'BK013', 'Ancika', 'Pidi Baiq', 'Bentang Pustaka', 2024, NULL, 'Fiksi', '', NULL, NULL, 11, 0, '', '2026-05-11 04:44:59', '2026-05-17 22:41:33'),
(14, 'BK014', 'Helen', 'Pidi Baiq', 'Gramedia', 2023, NULL, 'Novel', '', NULL, NULL, 1, 0, 0x75706c6f6164732f62756b752f313737393632363330305f3939342e77656270, '2026-05-11 04:48:26', '2026-05-24 12:38:20'),
(15, 'BK015', 'Tkp Bicara', 'Pudji Hardjanto', 'Bentang Pustaka', 2022, NULL, '', '', NULL, NULL, 13, 0, 0x75706c6f6164732f62756b752f313737393033303034335f3439302e6a7067, '2026-05-11 04:50:09', '2026-05-17 15:00:43'),
(19, 'BK019', 'Perawan Remaja dalam Cengkeraman Militer', 'Pramoedya Ananta Toer', 'KPG', 2022, NULL, '', '', NULL, NULL, 2, 0, 0x75706c6f6164732f62756b752f313737393035373531345f3532382e6a7067, '2026-05-17 14:48:25', '2026-05-17 22:38:34'),
(20, 'BK020', '1984', 'George Orwell', 'KPG', 1987, NULL, 'Novel', '', NULL, NULL, 1, 0, 0x75706c6f6164732f62756b752f313737393033303436345f3331342e6a7067, '2026-05-17 15:07:44', '2026-05-17 15:07:44'),
(21, 'BK021', 'Bumi Manusia', 'Pramoedya Ananta Toer', 'KPG', 1987, NULL, 'Fiksi', '', NULL, NULL, 1, 0, 0x75706c6f6164732f62756b752f313737393632363632315f3738302e6a7067, '2026-05-24 12:43:41', '2026-05-24 12:43:41'),
(22, 'BK022', 'Kronik Penculikan Aktivis 1998', 'Muhidin M. Dahlan', 'I:BOEKOE', 2024, NULL, 'Non Fiksi', '', NULL, NULL, 1, 0, 0x75706c6f6164732f62756b752f313737393632373136325f3736342e6a7067, '2026-05-24 12:52:42', '2026-05-24 12:52:42'),
(23, 'BK023', 'Metode Jakarta (Terjemahan)', 'Vincent Bevins', 'Marjin Kiri', 2024, NULL, 'Non Fiksi', '', NULL, NULL, 4, 0, 0x75706c6f6164732f62756b752f313737393632373331335f3230312e6a7067, '2026-05-24 12:55:13', '2026-05-24 12:55:13'),
(24, 'BK024', 'Madilog', 'Tan Malaka', 'Marjin Kiri', 2024, NULL, 'Non Fiksi', '', NULL, NULL, 4, 0, 0x75706c6f6164732f62756b752f313737393632373339355f3839392e6a7067, '2026-05-24 12:56:35', '2026-05-24 12:56:35'),
(25, 'BK025', 'Dilan ITB 1997', 'Pidi Baiq', 'KPG', 1998, NULL, 'Fiksi', '', NULL, NULL, 3, 0, 0x75706c6f6164732f62756b752f313737393632383435305f3639362e6a7067, '2026-05-24 13:14:10', '2026-05-24 13:19:44');

-- --------------------------------------------------------

--
-- Table structure for table `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `aktivitas` varchar(255) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id`, `user_id`, `aktivitas`, `deskripsi`, `ip_address`, `created_at`) VALUES
(1, 1, 'Sistem Mulai', 'Database diinisialisasi', 'localhost', '2026-04-25 14:57:43'),
(2, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-25 15:20:32'),
(3, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:02:38'),
(4, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:06:35'),
(5, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:07:30'),
(6, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:08:06'),
(7, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:11:09'),
(8, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:15:56'),
(9, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:22:32'),
(10, NULL, 'Login', 'User login ke sistem', '::1', '2026-04-26 10:25:32'),
(11, 7, 'Tambah Peminjaman', 'Meminjamkan buku Artificial Intelligence kepada Dilan', NULL, '2026-04-27 05:07:42'),
(12, 7, 'Pengembalian Buku', 'Mengembalikan buku ID: 5', NULL, '2026-04-27 05:08:37'),
(13, 7, 'Tambah Peminjaman', 'Meminjamkan buku Artificial Intelligence kepada Siti Aminah', NULL, '2026-04-27 05:09:45'),
(14, 7, 'Tambah Member', 'Menambahkan member baru: lion pratama (242302025)', NULL, '2026-04-27 05:17:39'),
(15, 7, 'Tambah Peminjaman', 'Meminjamkan buku Database Sistem kepada lion pratama', NULL, '2026-04-27 05:18:31'),
(16, 7, 'Pengembalian Buku', 'Mengembalikan buku ID: 2', NULL, '2026-04-27 05:48:25'),
(17, 7, 'Pengembalian Buku', 'Mengembalikan buku ID: 5', NULL, '2026-04-27 05:48:45');

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran_denda`
--

CREATE TABLE `pembayaran_denda` (
  `id` int(11) NOT NULL,
  `peminjaman_id` int(11) NOT NULL,
  `jumlah` decimal(10,2) NOT NULL,
  `metode_pembayaran` enum('tunai','transfer','qris') DEFAULT 'tunai',
  `bukti_transfer` varchar(255) DEFAULT NULL,
  `status` enum('pending','lunas') DEFAULT 'pending',
  `tanggal_bayar` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `peminjaman`
--

CREATE TABLE `peminjaman` (
  `id` int(11) NOT NULL,
  `kode_peminjaman` varchar(50) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `buku_id` int(11) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_jatuh_tempo` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `status` enum('dipinjam','dikembalikan','terlambat','hilang') DEFAULT 'dipinjam',
  `denda` decimal(10,2) DEFAULT 0.00,
  `status_pembayaran` enum('belum_bayar','lunas') DEFAULT 'belum_bayar',
  `catatan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `peminjaman`
--

INSERT INTO `peminjaman` (`id`, `kode_peminjaman`, `user_id`, `buku_id`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `status`, `denda`, `status_pembayaran`, `catatan`) VALUES
(34, NULL, 9, 5, '2026-05-11', '2026-05-18', '2026-05-11', 'dikembalikan', '0.00', 'belum_bayar', NULL),
(37, NULL, 3, 13, '2026-05-13', '2026-05-20', '2026-05-13', 'dikembalikan', '0.00', 'belum_bayar', NULL),
(38, NULL, 3, 15, '2026-05-13', '2026-05-20', '2026-05-17', 'dikembalikan', '0.00', 'belum_bayar', NULL),
(39, NULL, 9, 13, '2026-05-17', '2026-05-24', '2026-05-17', 'dikembalikan', '0.00', 'belum_bayar', NULL),
(40, NULL, 9, 7, '2026-05-17', '2026-05-24', '2026-05-17', 'dikembalikan', '0.00', 'belum_bayar', NULL),
(44, NULL, 9, 12, '2026-05-17', '2026-05-24', NULL, 'dipinjam', '0.00', 'belum_bayar', NULL),
(45, NULL, 9, 25, '2026-05-24', '2026-05-31', NULL, 'dipinjam', '0.00', 'belum_bayar', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pengembalian`
--

CREATE TABLE `pengembalian` (
  `id` int(11) NOT NULL,
  `peminjaman_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `buku_id` int(11) NOT NULL,
  `tanggal_kembali` date NOT NULL,
  `denda` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','disetujui','ditolak') DEFAULT 'pending',
  `admin_id` int(11) DEFAULT NULL,
  `status_pembayaran` enum('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `pengembalian`
--

INSERT INTO `pengembalian` (`id`, `peminjaman_id`, `user_id`, `buku_id`, `tanggal_kembali`, `denda`, `status`, `admin_id`, `status_pembayaran`, `created_at`) VALUES
(1, 31, 9, 10, '2026-05-11', '0.00', 'pending', NULL, 'belum_bayar', '2026-05-11 03:24:26'),
(2, 32, 9, 10, '2026-05-11', '0.00', 'pending', NULL, 'belum_bayar', '2026-05-11 03:25:44'),
(3, 33, 9, 3, '2026-05-11', '0.00', 'pending', NULL, 'belum_bayar', '2026-05-11 04:00:35'),
(4, 36, 3, 16, '2026-05-13', '0.00', 'disetujui', NULL, 'belum_bayar', '2026-05-13 13:46:13'),
(5, 39, 9, 13, '2026-05-17', '0.00', 'disetujui', NULL, 'belum_bayar', '2026-05-17 11:17:13'),
(6, 40, 9, 7, '2026-05-17', '0.00', 'disetujui', NULL, 'belum_bayar', '2026-05-17 11:20:30'),
(7, 41, 9, 17, '2026-05-17', '0.00', 'disetujui', NULL, 'belum_bayar', '2026-05-17 11:24:03'),
(8, 42, 9, 16, '2026-05-17', '0.00', 'disetujui', NULL, 'belum_bayar', '2026-05-17 11:28:57'),
(9, 43, 9, 18, '2026-05-17', '0.00', 'disetujui', NULL, 'belum_bayar', '2026-05-17 12:57:16'),
(10, 44, 9, 12, '2026-05-17', '0.00', 'pending', NULL, 'belum_bayar', '2026-05-17 13:33:20'),
(11, 45, 9, 25, '2026-05-24', '0.00', 'pending', NULL, 'belum_bayar', '2026-05-24 13:20:58');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `nim` varchar(20) DEFAULT NULL,
  `fakultas` varchar(50) DEFAULT NULL,
  `prodi` varchar(100) DEFAULT NULL,
  `nik` varchar(20) DEFAULT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `no_telepon` varchar(15) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `is_active` tinyint(4) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `nim`, `fakultas`, `prodi`, `nik`, `nama_lengkap`, `email`, `no_telepon`, `alamat`, `foto`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin123', 'admin', NULL, NULL, NULL, '1234567890123456', 'Administrator', 'admin@perpustakaan.com', '08123456789', 'Jl. Perpustakaan No. 1', NULL, 1, '2026-04-25 14:57:43', '2026-04-25 14:57:43'),
(3, 'siti', 'member123', 'member', '202410002', NULL, NULL, NULL, 'Siti Aminah', 'siti@email.com', '08123456781', 'Jl. Melati No. 2', NULL, 1, '2026-04-25 14:57:43', '2026-04-25 14:57:43'),
(4, 'agus', 'member123', 'member', '202410003', NULL, NULL, NULL, 'Dilan', 'agus@email.com', '08123456782', 'Jl. Kenanga No. 3', NULL, 1, '2026-04-25 14:57:43', '2026-04-27 04:43:06'),
(6, 'echaaa', '12345', 'admin', NULL, NULL, NULL, NULL, 'Echa Ardia P', 'ardiachacha@gmail.com', '', '', NULL, 1, '2026-04-26 10:43:51', '2026-04-26 10:43:51'),
(7, 'mamang', '12345', 'admin', NULL, NULL, NULL, NULL, 'Echa Ardia P', 'ardiachacha@gmail.com', '', '', NULL, 1, '2026-04-27 04:25:05', '2026-04-27 04:25:05'),
(9, 'kmil', '12345', 'member', '122222', 'FT', 'Teknik Mesin', NULL, 'kamil', 'danuarta@gmail.com', '089776543123', '1111', NULL, 1, '2026-05-05 03:36:32', '2026-05-24 12:44:12'),
(14, 'yerim', '05030', 'member', '24567899', 'FIB', 'Sastra Inggris', NULL, 'kim yerim aaa', 'ney@gmail.com', '085745770970', '', NULL, 1, '2026-05-24 12:41:26', '2026-05-24 13:15:22');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- Indexes for table `buku`
--
ALTER TABLE `buku`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `kode_buku` (`kode_buku`);

--
-- Indexes for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `pembayaran_denda`
--
ALTER TABLE `pembayaran_denda`
  ADD PRIMARY KEY (`id`),
  ADD KEY `peminjaman_id` (`peminjaman_id`);

--
-- Indexes for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `buku_id` (`buku_id`);

--
-- Indexes for table `pengembalian`
--
ALTER TABLE `pengembalian`
  ADD PRIMARY KEY (`id`),
  ADD KEY `peminjaman_id` (`peminjaman_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `buku_id` (`buku_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `nim` (`nim`),
  ADD UNIQUE KEY `nik` (`nik`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `buku`
--
ALTER TABLE `buku`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `pembayaran_denda`
--
ALTER TABLE `pembayaran_denda`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `peminjaman`
--
ALTER TABLE `peminjaman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `pengembalian`
--
ALTER TABLE `pengembalian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `log_aktivitas_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `pembayaran_denda`
--
ALTER TABLE `pembayaran_denda`
  ADD CONSTRAINT `pembayaran_denda_ibfk_1` FOREIGN KEY (`peminjaman_id`) REFERENCES `peminjaman` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `peminjaman`
--
ALTER TABLE `peminjaman`
  ADD CONSTRAINT `peminjaman_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `peminjaman_ibfk_2` FOREIGN KEY (`buku_id`) REFERENCES `buku` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
