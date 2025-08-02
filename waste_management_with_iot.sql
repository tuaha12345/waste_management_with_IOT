-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 02, 2025 at 06:50 AM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `waste_management_with_iot`
--

-- --------------------------------------------------------

--
-- Table structure for table `bin_status`
--

CREATE TABLE `bin_status` (
  `id` int(11) NOT NULL,
  `wet` int(11) DEFAULT NULL,
  `metal` int(11) DEFAULT NULL,
  `others` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bin_status`
--

INSERT INTO `bin_status` (`id`, `wet`, `metal`, `others`) VALUES
(1, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `lid_control`
--

CREATE TABLE `lid_control` (
  `id` int(11) NOT NULL,
  `status` enum('open','close') NOT NULL DEFAULT 'close',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lid_control`
--

INSERT INTO `lid_control` (`id`, `status`, `updated_at`, `user_id`) VALUES
(1, 'close', '2025-08-01 11:54:37', 4);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `user_type` enum('admin','user') DEFAULT 'user',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `phone`, `address`, `user_type`, `status`, `created_at`, `updated_at`) VALUES
(2, 'Sayed MD Towaha', 'sayedmdtowaha@gmail.com', '$2y$10$YTuDj8M6ivKM28VFQWqG8e5s5/Rz5Vw.3YdQOIewlmk2tEZW6aU62', '01845998025', 'Fatullah, Narayangonj, Dhaka, Bangladesh', 'user', 'active', '2025-06-11 06:22:05', '2025-08-02 04:41:24'),
(3, 'robot', 'robotprojectbd@gmail.com', '$2y$10$DIJ6Uz3yRUD5/80ETDh0/.31wlpSUtC2xTelb737/Q6Alu.C6K./G', '01521569365', 'Dhaka', 'admin', 'active', '2025-06-11 08:06:46', '2025-06-11 08:07:33'),
(4, 'syeed', 'syeedmdtuaha@gmail.com', '$2y$10$uyVYZQdOtvIX3aF6oarDduYJlsFlprx4rjdzI8J5gabhRtudOGeje', '01521569362', 'Fatullah,Narayangonj,Dhaka,Bangladesh', 'user', 'active', '2025-06-11 11:55:20', '2025-06-11 11:55:20');

-- --------------------------------------------------------

--
-- Table structure for table `waste_data`
--

CREATE TABLE `waste_data` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `waste_type` enum('metal','wet','others') NOT NULL,
  `weight` decimal(10,2) DEFAULT 0.00,
  `time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_data`
--

INSERT INTO `waste_data` (`id`, `user_id`, `user_name`, `waste_type`, `weight`, `time`) VALUES
(33, 4, 'syeed', 'others', '0.00', '2025-07-26 07:53:40'),
(34, 4, 'syeed', 'metal', '0.00', '2025-07-26 07:54:52'),
(35, 4, 'syeed', 'wet', '0.00', '2025-07-26 07:56:55'),
(36, 4, 'syeed', 'others', '0.00', '2025-07-26 09:40:27'),
(37, 4, 'syeed', 'others', '0.00', '2025-07-26 09:41:59'),
(38, 4, 'syeed', 'metal', '0.00', '2025-07-26 09:43:17'),
(39, 4, 'syeed', 'wet', '0.00', '2025-07-26 09:45:26'),
(40, 4, 'syeed', 'metal', '0.00', '2025-07-26 15:36:03'),
(41, 4, 'syeed', 'others', '0.00', '2025-07-26 15:38:31'),
(42, 4, 'syeed', 'metal', '0.00', '2025-07-31 12:19:38'),
(43, 4, 'syeed', 'metal', '0.00', '2025-07-31 12:36:05'),
(44, 4, 'syeed', 'others', '0.00', '2025-07-31 12:37:05'),
(45, 4, 'syeed', 'wet', '0.00', '2025-07-31 12:38:05'),
(46, 4, 'syeed', 'others', '0.00', '2025-07-31 12:40:22'),
(47, 4, 'syeed', 'others', '0.00', '2025-07-31 12:44:16');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bin_status`
--
ALTER TABLE `bin_status`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `lid_control`
--
ALTER TABLE `lid_control`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `waste_data`
--
ALTER TABLE `waste_data`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `waste_data`
--
ALTER TABLE `waste_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `waste_data`
--
ALTER TABLE `waste_data`
  ADD CONSTRAINT `waste_data_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
