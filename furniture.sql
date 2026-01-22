-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 24, 2025 at 01:47 PM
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
-- Database: `furniture`
--

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(100) DEFAULT NULL,
  `product_price` decimal(10,2) DEFAULT NULL,
  `product_image` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `user_id`, `product_id`, `product_name`, `product_price`, `product_image`, `quantity`, `created_at`) VALUES
(53, 2, 1, 'Chair', 499.00, 'assets/images/img_68d762c1d9888.jpeg', 1, '2025-10-05 17:37:51'),
(55, 2, 33, 'Table', 500.99, 'assets/images/img_68e7c1288bd16.avif', 1, '2025-10-09 14:07:15'),
(57, 1, 33, 'Table', 500.99, 'assets/images/img_68e7c1288bd16.avif', 1, '2025-11-10 02:22:42');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `user_id`, `name`, `email`, `message`, `created_at`) VALUES
(2, 1, 'montu', 'mt352750@gmail.com', 'nice!', '2025-09-25 18:25:07'),
(6, 2, 'raj', 'rahulp352002@gmail.com', 'good items', '2025-09-27 16:57:44'),
(7, 2, 'kiran', 'kiran@gmail.com', 'this is good website for buying any furniture item.', '2025-10-02 05:52:26'),
(8, 2, 'bad boy', 'mt@gmail.com', 'good', '2025-10-02 09:38:40');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(100) NOT NULL,
  `product_price` decimal(10,2) NOT NULL,
  `product_image` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` enum('pending','confirmed','shipped','delivered','cancelled') DEFAULT 'pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `address` varchar(255) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `mobile` varchar(20) DEFAULT NULL,
  `payment_method` enum('cod','prepaid') DEFAULT 'cod'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `product_id`, `product_name`, `product_price`, `product_image`, `quantity`, `total_amount`, `order_status`, `order_date`, `address`, `pincode`, `mobile`, `payment_method`) VALUES
(53, 2, 1, 'Chair', 499.00, 'assets/images/img_68d762c1d9888.jpeg', 1, 499.00, 'cancelled', '2025-10-09 13:48:36', 'Anhil Bharvad Boys Hostel, H.N.G.U., Patan', '384265', '5896587454', 'cod'),
(54, 2, 33, 'Table', 500.00, 'assets/images/img_68e7c1288bd16.avif', 1, 500.00, 'confirmed', '2025-10-09 14:07:48', 'Anhil Bharvad Boys Hostel, H.N.G.U., Patan', '384255', '7861853890', 'cod');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `category` varchar(50) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `name`, `description`, `price`, `image`, `category`, `stock`, `created_at`, `updated_at`) VALUES
(1, 'Chair', 'this is chair.', 499.00, 'assets/images/img_68d762c1d9888.jpeg', 'Chairs', 100, '2025-09-08 05:37:17', '2025-09-27 04:06:25'),
(2, 'Table', 'table', 299.00, 'assets/images/img_68d762311e2c0.jpg', 'Tables', 100, '2025-09-08 05:37:17', '2025-09-27 04:04:01'),
(3, 'Dining Table', 'Dining Table', 199.00, 'assets/images/img_68d761cd407de.webp', 'Tables', 100, '2025-09-08 05:37:17', '2025-09-27 04:02:21'),
(4, 'Sofa', 'this is sofa.', 149.00, 'assets/images/img_68d761a1c8404.webp', 'Sofas', 100, '2025-09-08 05:37:17', '2025-09-27 04:06:48'),
(33, 'Table', 'this is table', 500.99, 'assets/images/img_68e7c1288bd16.avif', 'Tables', 0, '2025-10-09 13:27:40', '2025-10-09 14:05:28');

-- --------------------------------------------------------

--
-- Table structure for table `profile`
--

CREATE TABLE `profile` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `bio` text DEFAULT 'No bio provided.',
  `mobile` varchar(10) NOT NULL,
  `address` varchar(100) NOT NULL,
  `pincode` varchar(10) NOT NULL,
  `profile_pic` varchar(255) DEFAULT 'uploads/default.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `profile`
--

INSERT INTO `profile` (`profile_id`, `user_id`, `bio`, `mobile`, `address`, `pincode`, `profile_pic`, `created_at`, `updated_at`) VALUES
(5, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 10:56:11', '2025-10-02 11:51:47'),
(6, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 10:56:16', '2025-10-02 11:51:47'),
(7, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:07:35', '2025-10-02 11:51:47'),
(8, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:07:37', '2025-10-02 11:51:47'),
(9, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:13:01', '2025-10-02 11:51:47'),
(10, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:13:15', '2025-10-02 11:51:47'),
(11, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:15:53', '2025-10-02 11:51:47'),
(12, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:17:23', '2025-10-02 11:51:47'),
(13, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:22:49', '2025-10-02 11:51:47'),
(14, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:23:20', '2025-10-02 11:51:47'),
(15, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:23:51', '2025-10-02 11:51:47'),
(16, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:24:31', '2025-10-02 11:51:47'),
(17, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:24:35', '2025-10-02 11:51:47'),
(18, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:26:58', '2025-10-02 11:51:47'),
(19, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:27:24', '2025-10-02 11:51:47'),
(20, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:27:58', '2025-10-02 11:51:47'),
(21, 1, 'I am IT student.', '', '', '', 'uploads/profile_1_1759405907.jpg', '2025-10-02 11:46:26', '2025-10-02 11:51:47'),
(22, 2, 'I am IT Student.i am apply for web devlopement.', '7698523658', 'Anhil Bharvad Boys Hostel, H.N.G.U., Patan', '384265', 'uploads/profile_2_1759408355.png', '2025-10-02 12:15:14', '2025-10-07 13:50:42'),
(23, 4, 'No bio provided.', '5896587452', 'Anhil Bharvad Boys Hostel, H.N.G.U., Patan', '384265', 'uploads/profile_4_1759844944.jpg', '2025-10-07 13:32:51', '2025-10-07 13:49:04');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `site_name` varchar(255) NOT NULL,
  `site_email` varchar(255) NOT NULL,
  `site_phone` varchar(50) NOT NULL,
  `site_mo` varchar(50) NOT NULL,
  `site_address` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `site_name`, `site_email`, `site_phone`, `site_mo`, `site_address`) VALUES
(3, 'Furniture Store', 'admin@furniturestore.com', '+1 (555) 123-4567', '9876543210', '123 Furniture Street, Mumbai, Maharashtra 400001');

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `reset_token` varchar(255) DEFAULT NULL,
  `reset_expires` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `username`, `email`, `password`, `reset_token`, `reset_expires`, `created_at`, `updated_at`) VALUES
(1, 'montu', 'montu@gmail.com', '$2y$10$vjCLEQ9BAji1tMZdDvAiB.4hZ87X0eqQDZh66G9fFZ5gYYxduq3D6', NULL, NULL, '2025-09-08 05:36:55', '2025-10-02 11:07:35'),
(2, 'rahul', 'rahul@gmail.com', '$2y$10$Q.yQHem2zA4xoz6ZNjpuU.d3fRSQIffdi.CA6xkzAnD5N90aXWkc6', 'd7dd448c2412231fcc3ab73bc27afd06fc85b786b54932853e916c8ac5e84c40', '2025-10-03 15:04:43', '2025-09-08 05:55:14', '2025-10-05 15:48:53'),
(4, 'raj', 'raj@gmail.com', '$2y$10$C2Tbn5rMeLEdvcEJfpBaLeT.gF9aG/uDQl5p9bamDo5PgUSWUg2A.', NULL, NULL, '2025-09-23 12:09:43', '2025-10-07 13:31:59'),
(9, 'montuprj', 'prj@gmail.com', '$2y$10$N/5dq3W9xOHkzCvLZ9kHMOD7BfDoGzZ3yj1S0PDBH6P53kdySMFJm', NULL, NULL, '2025-10-03 17:26:12', '2025-10-03 17:26:12'),
(10, 'admin', 'admin@gmail.com', '$2y$10$Kfb5CvxosAP6enW9UDPmSeWPBrfvLu7heW/M6B7r/eszfyp31YRlK', NULL, NULL, '2025-10-05 04:11:29', '2025-10-05 04:11:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_feedback_user` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `profile`
--
ALTER TABLE `profile`
  ADD PRIMARY KEY (`profile_id`),
  ADD KEY `fk_profile_user` (`user_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `profile`
--
ALTER TABLE `profile`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `fk_feedback_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `profile`
--
ALTER TABLE `profile`
  ADD CONSTRAINT `fk_profile_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
