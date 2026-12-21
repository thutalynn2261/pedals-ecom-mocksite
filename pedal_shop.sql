-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 21, 2026 at 05:55 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pedal_shop`
--

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `shipping_address` text NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('Pending','Shipped') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `customer_name`, `customer_email`, `shipping_address`, `total_amount`, `status`, `created_at`) VALUES
(1, 2, 'Mg Mg', 'mgmg@gmail.com', 'infomyanmar college, 12345', 327.90, 'Shipped', '2026-12-10 08:02:32');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `pedal_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price_at_purchase` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `pedal_id`, `quantity`, `price_at_purchase`) VALUES
(1, 1, 7, 1, 119.90),
(2, 1, 1, 1, 99.00),
(3, 1, 2, 1, 109.00);

-- --------------------------------------------------------

--
-- Table structure for table `pedals`
--

CREATE TABLE `pedals` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `brand` varchar(80) NOT NULL,
  `category` enum('Drive','Fuzz','Modulation','Delay','Reverb','Utility') NOT NULL,
  `vibe_tag` varchar(60) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `current_draw_ma` int(11) NOT NULL,
  `bypass_type` enum('True Bypass','Buffered') DEFAULT 'True Bypass',
  `controls` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `image_url` varchar(255) NOT NULL DEFAULT 'public/images/pedals/default.png',
  `stock` int(11) NOT NULL DEFAULT 10,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pedals`
--

INSERT INTO `pedals` (`id`, `name`, `brand`, `category`, `vibe_tag`, `price`, `current_draw_ma`, `bypass_type`, `controls`, `description`, `image_url`, `stock`, `created_at`) VALUES
(1, 'Op-Amp Big Muff Pi', 'Electro-Harmonix', 'Fuzz', '90s Grunge', 99.00, 10, 'True Bypass', 'Volume, Sustain, Tone, Tone Bypass Switch', 'Massive, wall-of-sound op-amp fuzz famous for 90s alternative rock rhythm tones.', 'public/images/pedals/opamp-muff.jpg', 7, '2026-12-09 07:26:21'),
(2, 'BD-2 Blues Driver', 'BOSS', 'Drive', 'Indie / Edge of Breakup', 109.00, 20, 'Buffered', 'Level, Tone, Gain', 'Touch-sensitive overdrive that responds dynamically to pick attack and guitar volume.', 'public/images/pedals/bd2.jpg', 11, '2026-12-09 07:26:21'),
(3, 'Slo Multi-Texture Reverb', 'Walrus Audio', 'Reverb', 'Shoegaze', 209.00, 100, 'True Bypass', 'Decay, Filter, Mix, X, Depth, Mode Toggle', 'Lush, modulated ambient reverb with Dark, Rise, and Dream modes built for washes of sound.', 'public/images/pedals/slo.jpg', 5, '2026-12-09 07:26:21'),
(4, 'Carbon Copy Analog Delay', 'MXR', 'Delay', 'Ambient', 159.00, 26, 'True Bypass', 'Regen, Mix, Delay, Mod Button', 'Warm bucket-brigade analog delay with up to 600ms delay time and subtle tape-style modulation.', 'public/images/pedals/carbon-copy.jpg', 9, '2026-12-09 07:26:21'),
(5, 'CE-2W Waza Craft Chorus', 'BOSS', 'Modulation', '80s / Dream Pop', 229.00, 25, 'Buffered', 'Rate, Depth, Standard/CE-1 Switch', 'All-analog Japanese chorus delivering shimmering stereo width and classic CE-1 vibrato.', 'public/images/pedals/ce2w.jpg', 6, '2026-12-09 07:26:21'),
(6, 'Polytune 3 Mini', 'TC Electronic', 'Utility', 'Essential', 99.00, 40, 'True Bypass', 'Footswitch, BonaFide Buffer Dip Switch', 'Compact polyphonic tuner with ultra-bright LED display and switchable BonaFide buffer.', 'public/images/pedals/polytune3.jpg', 15, '2026-12-09 07:26:21'),
(7, 'RAT 2 distortion', 'ProCo', 'Fuzz', '90s grunge', 119.90, 2, 'True Bypass', 'Distortion, Filter, Volume', 'rat', 'public/images/pedals/pedal_bb7d75b87c6b.webp', 9, '2026-12-10 07:53:56');

-- --------------------------------------------------------

--
-- Table structure for table `pedal_images`
--

CREATE TABLE `pedal_images` (
  `id` int(11) NOT NULL,
  `pedal_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pedal_images`
--

INSERT INTO `pedal_images` (`id`, `pedal_id`, `image_url`, `sort_order`, `created_at`) VALUES
(1, 7, 'public/images/pedals/pedal_8d278a0788a0.webp', 0, '2026-12-20 14:53:26'),
(2, 7, 'public/images/pedals/pedal_3437debc6b1a.webp', 1, '2026-12-20 14:53:26'),
(3, 7, 'public/images/pedals/pedal_a59ee11fa516.webp', 2, '2026-12-20 14:53:26');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('customer','admin') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Thuta Lynn', 'thuta0507@gmail.com', '$2y$10$OG.N5WmlB/NEQQ4/CvZEreyBfIcidvdXcdXrgwO1Tc9xjjrD3huEC', 'admin', '2026-12-10 07:36:28'),
(2, 'Mg Mg', 'mgmg@gmail.com', '$2y$10$ggk6ySTkuRnQZdUhDsf.FeAHCLPa1hTktzWrGi.UW4PklB9LmbRQC', 'customer', '2026-12-10 08:01:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `pedal_id` (`pedal_id`);

--
-- Indexes for table `pedals`
--
ALTER TABLE `pedals`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pedal_images`
--
ALTER TABLE `pedal_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pedal_id` (`pedal_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `pedals`
--
ALTER TABLE `pedals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `pedal_images`
--
ALTER TABLE `pedal_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`pedal_id`) REFERENCES `pedals` (`id`);

--
-- Constraints for table `pedal_images`
--
ALTER TABLE `pedal_images`
  ADD CONSTRAINT `pedal_images_ibfk_1` FOREIGN KEY (`pedal_id`) REFERENCES `pedals` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
