-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 17, 2026 at 10:06 AM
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
-- Database: `supermarket_pos`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `uid` varchar(100) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `added_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `entry_logs`
--

CREATE TABLE `entry_logs` (
  `id` int(11) NOT NULL,
  `uid` varchar(100) DEFAULT NULL,
  `entry_time` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `card_uid` varchar(100) DEFAULT NULL,
  `user_code` varchar(100) DEFAULT NULL,
  `login_time` datetime DEFAULT NULL,
  `logout_time` datetime DEFAULT NULL,
  `status` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `entry_logs`
--

INSERT INTO `entry_logs` (`id`, `uid`, `entry_time`) VALUES
(1, '', '2026-04-16 21:45:05'),
(2, '509E6E30', '2026-04-16 21:45:12'),
(3, '509E6E30', '2026-04-16 21:45:21'),
(4, '509E6E30', '2026-04-16 21:46:55'),
(5, '509E6E30', '2026-04-16 21:46:59'),
(6, '509E6E30', '2026-04-16 21:47:01'),
(7, '509E6E30', '2026-04-16 21:47:08'),
(8, '509E6E30', '2026-04-16 21:48:41'),
(9, '509E6E30', '2026-04-16 21:50:31'),
(10, '509E6E30', '2026-04-16 21:50:56'),
(11, '509E6E30', '2026-04-16 21:52:02'),
(12, '509E6E30', '2026-04-16 21:57:18'),
(13, '509E6E30', '2026-04-16 21:57:23'),
(14, '509E6E30', '2026-04-17 00:25:35'),
(15, '509E6E30', '2026-04-17 00:26:08'),
(16, '509E6E30', '2026-04-17 00:26:49'),
(17, '509E6E30', '2026-04-17 00:33:08'),
(18, '509E6E30', '2026-04-17 00:33:44'),
(19, '509E6E30', '2026-04-17 00:34:28'),
(20, '509E6E30', '2026-04-17 00:44:51'),
(21, '509E6E30', '2026-04-17 00:52:58'),
(22, '509E6E30', '2026-04-17 00:53:07'),
(23, '509E6E30', '2026-04-17 01:04:48'),
(24, '509E6E30', '2026-04-17 01:08:09');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `uid` varchar(100) DEFAULT NULL,
  `total` double DEFAULT NULL,
  `payment_status` varchar(20) DEFAULT NULL,
  `txn_id` varchar(100) DEFAULT NULL,
  `qr_code` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `used` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `uid`, `total`, `payment_status`, `txn_id`, `qr_code`, `created_at`, `used`) VALUES
(1, '509E6E30', 100, 'PAID', 'TXN_1776381590418', 'qr/TXN_1776381590418.png', '2026-04-16 16:19:50', 0),
(2, '509E6E30', 210, 'PAID', 'TXN_17763818674529', 'qr/TXN_17763818674529.png', '2026-04-16 16:24:27', 0),
(3, '509E6E30', 140, 'PAID', 'TXN_17763827197410', 'qr/TXN_17763827197410.png', '2026-04-16 16:38:39', 0),
(4, '509E6E30', 60, 'PAID', 'TXN_17763828951359', 'qr/TXN_17763828951359.png', '2026-04-16 16:41:35', 0),
(5, '509E6E30', 120, 'PAID', 'TXN_17763830498474', 'qr/TXN_17763830498474.png', '2026-04-16 16:44:09', 0),
(6, '509E6E30', 120, 'PAID', 'TXN_17763832448031', 'qr/TXN_17763832448031.png', '2026-04-16 16:47:24', 0),
(7, '509E6E30', 150, 'PAID', 'TXN_17763834253395', 'qr/TXN_17763834253395.png', '2026-04-16 16:50:25', 1);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `price` double DEFAULT NULL,
  `barcode` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `price`, `barcode`) VALUES
(1, 'Milk', 30, '111'),
(2, 'Bread', 20, '222'),
(3, 'Rice 1kg', 80, '333'),
(4, 'Sugar', 50, '444');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `uid` varchar(100) DEFAULT NULL,
  `user_code` varchar(100) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `uid`, `user_code`, `name`, `phone`, `email`, `address`) VALUES
(1, '509E6E30', 'USER1', 'Alemineh Tadesse', '0911000001', 'alem1@example.com', 'Addis Ababa'),
(2, '509E6E30', 'USER2', 'Lily Chen', '0911000002', 'lily2@example.com', 'Bole'),
(3, '509E6E30', 'USER3', 'Samuel Getachew', '0911000003', 'sam3@example.com', 'Gullele'),
(4, '509E6E30', 'USER4', 'Maya Kidane', '0911000004', 'maya4@example.com', 'Kazanchis'),
(5, '509E6E30', 'USER5', 'Daniel Bekele', '0911000005', 'dan5@example.com', 'Megenagna'),
(6, '509E6E30', 'USER6', 'Sara Alem', '0911000006', 'sara6@example.com', 'Piassa'),
(7, '509E6E30', 'USER7', 'Abebe Fikru', '0911000007', 'abebe7@example.com', 'Bole'),
(8, '509E6E30', 'USER8', 'Hanna Desta', '0911000008', 'hanna8@example.com', 'Sar Bet'),
(9, '509E6E30', 'USER9', 'Michael Tefera', '0911000009', 'michael9@example.com', 'Bole'),
(10, '509E6E30', 'USER10', 'Eyerusalem Worku', '0911000010', 'eyer10@example.com', 'Guzo');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `entry_logs`
--
ALTER TABLE `entry_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uid` (`uid`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `entry_logs`
--
ALTER TABLE `entry_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
