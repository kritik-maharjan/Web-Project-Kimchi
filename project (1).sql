-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 09, 2025 at 03:23 AM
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
-- Database: `project`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'admin', 'admin12@gmail.com', '$2y$10$I6v/0vz9vTwqca72P4uNSO30S1itLq0wD0SkuTYPwvynzVYp9r4WS', '2025-05-10 18:26:20');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `created_at`) VALUES
(1, 'Momo', '2025-02-02 14:43:51'),
(2, 'Chowmin', '2025-02-02 14:43:51'),
(3, 'Pizza', '2025-02-02 14:43:51'),
(4, 'Bakery', '2025-02-02 14:43:51'),
(5, 'Beverage', '2025-02-02 14:43:51'),
(6, 'Snacks', '2025-02-02 14:43:51'),
(7, 'Thukpa', '2025-02-02 14:43:51'),
(8, 'Fried Rice', '2025-02-02 14:43:51');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `feedback` text NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `name`, `feedback`, `user_id`, `created_at`) VALUES
(3, 'Sujata Timsina', ' Canteen is simply outstanding! The variety and deliciousness of their\r\n          meals are unparalleled, offering something for every palate. What sets\r\n          Canteen apart is their exceptional service. The delivery is impressively\r\n          fast, ensuring your food arrives hot and fresh.', 1, '2025-01-25 11:30:43');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `img_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') DEFAULT NULL,
  `category` varchar(255) NOT NULL,
  `unit` enum('Per Plate','Per Piece','Per Cup','Per Packet','Per Bowl','None') NOT NULL DEFAULT 'None',
  `Quantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `name`, `price`, `img_url`, `created_at`, `day_of_week`, `category`, `unit`, `Quantity`) VALUES
(1, 'Chicken Momo', 140.00, 'uploads/momo.jpg', '2025-01-23 16:18:17', 'Sunday', 'Momo', 'Per Plate', 40),
(2, 'Samosa', 80.00, 'photos/Samosa.jpg', '2025-01-23 16:18:17', 'Wednesday', 'Snacks', 'Per Piece', 48),
(3, 'Aalu Paratha', 80.00, 'photos/paratha.jpg', '2025-01-23 16:18:17', 'Monday', 'Snacks', 'Per Plate', 49),
(4, 'Veg Chowmin', 120.00, 'uploads/menu6.png', '2025-01-23 16:18:17', 'Tuesday', 'Chowmin', 'Per Plate', 20),
(5, 'ChauChau Sadeko', 60.00, 'photos/Chauchau.jpg', '2025-01-23 16:18:17', 'Tuesday', 'Snacks', 'Per Plate', 25),
(6, 'Black Tea', 30.00, 'uploads/blacktea.jpg', '2025-01-25 18:36:33', NULL, 'Beverage ', 'Per Cup', 21),
(7, 'Milk Tea', 45.00, 'uploads/milktea.jpg', '2025-01-25 18:37:26', 'Sunday', 'Beverage', 'Per Cup', 25),
(10, 'Chicken Jhol Momo', 160.00, 'uploads/jhol momo.jpg', '2025-02-04 17:22:28', 'Thursday', 'Momo', 'Per Plate', 30),
(12, 'Chicken Thukpa', 150.00, 'uploads/Thukpa.jpg', '2025-02-04 18:01:54', 'Friday', 'Thukpa', 'Per Bowl', 20),
(13, 'Chips', 50.00, 'uploads/Chips.jpg', '2025-02-05 13:52:22', 'Tuesday', 'Snacks', 'Per Packet', 20),
(15, 'Chicken Pizza', 60.00, 'uploads/Pizza.jpg', '2025-02-05 14:27:00', 'Monday', 'Pizza', 'Per Piece', 30),
(17, 'Chicken Chowmin', 150.00, 'uploads/Chowmin.jpg', '2025-02-05 17:56:38', 'Thursday', 'Chowmin', 'Per Plate', 20),
(18, 'Milk Coffee', 60.00, 'uploads/Coffee.jpg', '2025-02-05 18:00:59', NULL, 'Beverage', 'Per Cup', 50),
(26, 'Veg pizza', 50.00, 'uploads/Veg.jpg', '2025-02-19 08:56:51', 'Tuesday', 'Pizza', 'Per Piece', 24),
(27, 'Black Coffee', 40.00, 'uploads/black-coffee.jpg', '2025-02-19 16:09:58', NULL, 'Beverage', 'Per Cup', 50),
(28, 'Veg Fried Rice', 80.00, 'uploads/fried.jpg', '2025-02-19 16:13:30', NULL, 'Fried Rice', 'Per Plate', 15),
(29, 'Chicken Fried Rice', 100.00, 'uploads/nonveg.jpg', '2025-02-19 16:14:32', NULL, 'Fried Rice', 'Per Plate', 15);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `payment_method` enum('Khalti','Cash') NOT NULL,
  `status` enum('Pending','Accepted','Preparing','Completed','Cancelled') DEFAULT 'Pending',
  `time_of_day` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `quantity` int(11) NOT NULL DEFAULT 1,
  `menu_item` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `name`, `email`, `total_price`, `payment_method`, `status`, `time_of_day`, `created_at`, `quantity`, `menu_item`) VALUES
(3, 3, 'Joy', 'joy12@gmail.com', 140.00, 'Cash', 'Completed', '12:20:00', '2025-02-09 06:14:10', 1, 'Momo x 1'),
(5, 3, 'Joy', 'joy12@gmail.com', 780.00, 'Cash', 'Completed', '15:20:00', '2025-02-14 09:02:11', 6, 'Momo x 5,Samosa x 1'),
(68, 3, 'Joy', 'joy12@gmail.com', 120.00, 'Khalti', 'Completed', '18:30:30', '2025-02-17 17:30:30', 2, 'Milk Coffee x 1,ChauChau Sadeko x 1'),
(69, 3, 'Joy', 'joy12@gmail.com', 300.00, 'Cash', 'Completed', '23:38:00', '2025-02-17 17:31:35', 2, 'Jhol Momo x 1, Thukpa x 1'),
(80, 1, 'Sujata', 'sujata23@gmail.com', 80.00, 'Khalti', 'Completed', '10:32:59', '2025-02-18 04:32:59', 1, 'Samosa x 1'),
(82, 4, 'Sujata Rijal', 'sujata333@gmail.com', 60.00, 'Khalti', 'Completed', '10:44:19', '2025-02-18 04:44:19', 1, 'ChauChau Sadeko x 1'),
(83, 1, 'Sujata', 'sujata23@gmail.com', 280.00, 'Khalti', 'Completed', '03:20:00', '2025-02-18 06:03:53', 2, 'Momo x 2'),
(85, 1, 'Sujata', 'sujata23@gmail.com', 140.00, 'Khalti', 'Completed', '02:32:34', '2025-02-19 08:32:34', 1, 'Momo x 1'),
(93, 4, 'Sujata Rijal', 'sujata333@gmail.com', 80.00, 'Cash', 'Completed', '19:10:00', '2025-02-19 12:24:13', 1, 'Paratha x 1'),
(97, 4, 'Sujata Rijal', 'sujata333@gmail.com', 150.00, 'Khalti', 'Completed', '19:55:00', '2025-02-19 13:11:06', 1, 'Jhol Momo x 1'),
(114, 1, 'Sujata', 'sujata23@gmail.com', 180.00, 'Khalti', 'Completed', '15:43:00', '2025-03-17 09:27:52', 3, 'Pizza x 3'),
(119, 2, 'Riona', 'riona19@gmail.com', 400.00, 'Khalti', 'Completed', '21:19:00', '2025-03-18 15:35:23', 5, 'Samosa  x 5'),
(120, 1, 'Sujata', 'sujata23@gmail.com', 2320.00, 'Cash', 'Completed', '13:16:00', '2025-03-19 06:35:38', 29, 'Samosa x 29'),
(122, 3, 'Joy', 'joy12@gmail.com', 150.00, 'Khalti', 'Completed', '03:28:00', '2025-03-19 19:43:55', 1, 'Chicken Chowmin  x 1'),
(128, 2, 'Riona', 'riona19@gmail.com', 240.00, 'Khalti', 'Completed', '15:33:00', '2025-03-22 08:49:19', 2, 'Veg Chowmin'),
(129, 2, 'Riona', 'riona19@gmail.com', 80.00, 'Cash', 'Completed', '15:39:00', '2025-03-22 08:54:51', 1, 'Samosa x 1'),
(137, 1, 'Sujata', 'sujata23@gmail.com', 150.00, 'Khalti', 'Completed', '22:13:00', '2025-04-20 15:29:08', 3, '3 x Chips'),
(138, 1, 'Sujata', 'sujata23@gmail.com', 80.00, 'Cash', 'Completed', '23:15:00', '2025-04-20 15:30:51', 1, 'Aalu Paratha x 1'),
(144, 6, 'Riona Rijal', 'riona119999@gmail.com', 240.00, 'Khalti', 'Completed', '15:36:00', '2025-05-10 18:51:49', 3, '3 x Samosa'),
(145, 6, 'Riona Rijal', 'riona119999@gmail.com', 7000.00, 'Cash', 'Completed', '15:04:00', '2025-05-13 16:19:31', 50, 'Chicken Momo x 50'),
(146, 1, 'Sujata', 'sujata23@gmail.com', 280.00, 'Khalti', 'Completed', '14:51:00', '2025-05-21 19:05:12', 2, '2 x Chicken Momo'),
(148, 1, 'Sujata', 'sujata23@gmail.com', 140.00, 'Khalti', 'Completed', '15:07:00', '2025-05-27 15:23:01', 1, '1 x Chicken Momo'),
(149, 2, 'Riona', 'riona19@gmail.com', 140.00, 'Khalti', 'Completed', '15:00:00', '2025-05-27 18:14:40', 1, '1 x Chicken Momo'),
(150, 2, 'Riona', 'riona19@gmail.com', 140.00, 'Cash', 'Completed', '15:05:00', '2025-05-27 18:17:30', 1, 'Chicken Momo x 1'),
(151, 6, 'Riona Rijal', 'riona119999@gmail.com', 800.00, 'Khalti', 'Completed', '15:50:00', '2025-06-03 15:01:48', 5, '5 x Chicken Jhol Momo'),
(152, 7, 'Hari', 'hari33@gmail.com', 120.00, 'Cash', 'Completed', '10:09:00', '2025-06-07 15:24:43', 4, 'Black Tea x 4'),
(153, 8, 'Ram', 'ramr694279@gmail.com', 480.00, 'Khalti', 'Completed', '15:15:00', '2025-06-07 15:26:51', 4, '4 x Veg Chowmin'),
(154, 8, 'Ram', 'ramr694279@gmail.com', 80.00, 'Cash', 'Completed', '10:12:00', '2025-06-07 15:28:00', 1, 'Samosa x 1'),
(157, 9, 'Hari Bahadur', 'hari12@gmail.com', 80.00, 'Khalti', 'Completed', '15:25:00', '2025-06-07 15:38:33', 1, '1 x Aalu Paratha'),
(158, 1, 'Sujata', 'sujata23@gmail.com', 80.00, 'Khalti', 'Completed', '10:40:00', '2025-06-07 15:56:09', 1, '1 x Samosa'),
(159, 1, 'Sujata', 'sujata23@gmail.com', 2000.00, 'Cash', 'Completed', '11:20:00', '2025-06-07 16:34:26', 19, 'Chicken Momo x 8, Samosa x 11'),
(160, 1, 'Sujata', 'sujata23@gmail.com', 2960.00, 'Cash', 'Completed', '06:52:00', '2025-06-07 19:05:46', 37, 'Samosa x 37'),
(161, 6, 'Riona Rijal', 'riona119999@gmail.com', 360.00, 'Khalti', 'Completed', '06:10:00', '2025-06-08 12:23:16', 3, '2 x Chicken Momo, 1 x Samosa'),
(162, 6, 'Riona Rijal', 'riona119999@gmail.com', 80.00, 'Cash', 'Completed', '19:14:00', '2025-06-08 12:29:37', 1, 'Samosa x 1');

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `name`, `address`, `image`, `created_at`) VALUES
(1, 'Zayka', 'Khusibun,Nayabazar,Kathmandu', 'about.jpg', '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` enum('Khalti','Cash') NOT NULL,
  `payment_status` enum('Pending','Success','Failed') DEFAULT 'Success',
  `transaction_id` varchar(255) DEFAULT NULL,
  `phone` varchar(15) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `payment_method`, `payment_status`, `transaction_id`, `phone`, `created_at`) VALUES
(35, 68, 'Khalti', 'Success', 'GqMT9zKLC3YYJ6yoHRFbQT', '', '2025-02-17 17:30:30'),
(36, 69, 'Cash', 'Success', NULL, '', '2025-02-17 17:31:35'),
(47, 80, 'Khalti', 'Success', 'yLEHQ4AFVmZojJXo7ohTqG', '', '2025-02-18 04:32:59'),
(49, 82, 'Khalti', 'Success', 'SDvAxrnFj8bgq2mAktTKP6', '', '2025-02-18 04:44:19'),
(50, 83, 'Khalti', 'Success', 'KZboe5yff6GbNy2Du6VAsa', '', '2025-02-18 06:03:53'),
(51, 85, 'Khalti', 'Success', 'ymwxuuDFf2z6QDHSmXTChe', '', '2025-02-19 08:32:34'),
(59, 93, 'Cash', 'Success', NULL, '', '2025-02-19 12:24:13'),
(63, 97, 'Khalti', 'Success', 'RJZ9koe4o6UXk7heiTV6RQ', '', '2025-02-19 13:11:06'),
(80, 114, 'Khalti', 'Success', 'ybMvfmfDxxenXo6edzHC7h', '', '2025-03-17 09:27:52'),
(85, 119, 'Khalti', 'Success', 'GPbJymZmH6DFjJLYNd53qQ', '', '2025-03-18 15:35:23'),
(86, 120, 'Cash', 'Success', NULL, '', '2025-03-19 06:35:48'),
(87, 122, 'Khalti', 'Success', 'GbFb9DDNCY2QJbPqcRz8C9', '9800000001', '2025-03-19 19:43:55'),
(90, 128, 'Khalti', 'Success', 'yNpRRDxpsqujH59bgePYNd', '9800000002', '2025-03-22 08:49:19'),
(91, 129, 'Cash', 'Success', NULL, '9800000002', '2025-03-22 08:54:56'),
(99, 137, 'Khalti', 'Success', 'wnDu8MevynJ2po7trXMsL4', '9810000000', '2025-04-20 15:29:08'),
(100, 138, 'Cash', 'Success', NULL, '9810000000', '2025-04-20 15:31:00'),
(106, 144, 'Khalti', 'Success', '4RHVkxYAhCwtBFDxAWAuwG', '9800000005', '2025-05-10 18:51:49'),
(107, 145, 'Cash', 'Success', NULL, '9800000005', '2025-05-13 16:19:31'),
(108, 146, 'Khalti', 'Success', 'N85rw7Arr6cWPEgKrRHhCA', '9810000000', '2025-05-21 19:05:12'),
(110, 148, 'Khalti', 'Success', '9hdsCac33YuLvEE5CWMkok', '9810000000', '2025-05-27 15:23:01'),
(111, 149, 'Khalti', 'Success', 'rD5ihuuyZiVpg62kWDxepg', '9800000002', '2025-05-27 18:14:40'),
(112, 150, 'Cash', 'Success', NULL, '9800000002', '2025-05-27 18:17:30'),
(113, 151, 'Khalti', 'Success', '9RNWZvehqmhdmiUkXwuJYe', '9800000005', '2025-06-03 15:01:48'),
(114, 152, 'Cash', 'Pending', NULL, '9870000000', '2025-06-07 15:24:43'),
(115, 153, 'Khalti', 'Success', 'w77cNGAjKbiR6TiVi4CwAL', '9860000000', '2025-06-07 15:26:51'),
(116, 154, 'Cash', 'Success', NULL, '9860000000', '2025-06-07 15:28:00'),
(119, 157, 'Khalti', 'Success', 'BkfPYngCcFZLzyB9QjTgd7', '9850000000', '2025-06-07 15:38:33'),
(120, 158, 'Khalti', 'Success', 'RZGohTrYD5afHXeQGUse6M', '9810000000', '2025-06-07 15:56:09'),
(121, 159, 'Cash', 'Success', NULL, '9810000000', '2025-06-07 16:34:26'),
(122, 160, 'Cash', 'Success', NULL, '9810000000', '2025-06-07 19:05:46'),
(123, 161, 'Khalti', 'Success', 'CpEBfZT6bF5bYK4PGPi6kN', '9800000005', '2025-06-08 12:23:16'),
(124, 162, 'Cash', 'Success', NULL, '9800000005', '2025-06-08 12:29:37');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Student','Staff','Teacher') DEFAULT 'Student',
  `phone` varchar(15) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `phone`, `created_at`) VALUES
(1, 'Sujata', 'sujata23@gmail.com', '$2y$10$YtmzMTM49OOft/CVWp2hIuKAOVyC6uLeK4p5.qeHKRiH0L8rwwt92', 'Student', '9810000000', '2025-01-20 17:44:54'),
(2, 'Riona', 'riona19@gmail.com', '$2y$10$HBPfLVpfS0gNzxSqw7215OrCWUq/oInhJ.NsLYOC7tZoz74POwZ8y', 'Student', '9800000002', '2025-02-05 07:21:52'),
(3, 'Joy', 'joy12@gmail.com', '$2y$10$fJcbTF9tcTqE1XPkaCzMtuRfzVhWaS/vnw4CSW48oADeFwublx6Ka', 'Teacher', '9710000000', '2025-02-08 16:41:05'),
(4, 'Sujata Rijal', 'sujata333@gmail.com', '$2y$10$OATH799jv2/7HTW7Iu83zunnEfxNHBHaY0.QMIfaE/XiK9Zb.Fa3W', 'Student', '9800000001', '2025-02-15 05:33:39'),
(6, 'Riona Rijal', 'riona119999@gmail.com', '$2y$10$1trrKwk3fTfJaep3Gf3J/uAcZGT4hsvVYiUk0mDzOW94hguJ9o6Oa', 'Student', '9800000005', '2025-05-10 18:47:20'),
(7, 'Hari', 'hari33@gmail.com', '$2y$10$PzLHw5v0CIQC/6vJa4GeXeuXrTXy2C6R9g.MUfASnv3G.Xe5r8azy', 'Student', '9870000000', '2025-06-07 14:56:46'),
(8, 'Ram', 'ramr694279@gmail.com', '$2y$10$a1S6k8d917bpUnXR9GIDBugtF/h2.DOl2WBQKTbycQEIdG3df1j0W', 'Student', '9860000000', '2025-06-07 15:25:51'),
(9, 'Hari Bahadur', 'hari12@gmail.com', '$2y$10$csmpKeDVIaHMS/vvRF8IDeTuwbbHxeN8UyS/JF1PhyeSRN/m2mk1y', 'Student', '9850000000', '2025-06-07 15:29:07');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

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
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=163;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
