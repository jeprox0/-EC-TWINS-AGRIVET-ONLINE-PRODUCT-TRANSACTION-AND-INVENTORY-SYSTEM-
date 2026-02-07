-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 07, 2026 at 05:29 AM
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
-- Database: `eltwins`
--

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `branch_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `location` text DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`branch_id`, `name`, `location`, `status`, `created_at`, `created_by`, `updated_at`, `updated_by`) VALUES
(28, 'Baybay-Main', 'Baybay city ', 'Active', '2025-11-19 20:15:06', 15, NULL, NULL),
(29, 'Tacloban', 'tacloban', 'Active', '2025-11-23 16:52:16', 15, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

CREATE TABLE `brands` (
  `brand_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`brand_id`, `name`, `logo`, `description`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(3, 'Superstart ', 'uploads/brands/1763222852_node.png', 'para sa dagko na baboy ', '2025-08-04 15:53:05', '2025-11-19 11:28:47', 5, 15),
(5, 'Pigrolac', 'uploads/brands/1763222824_csbo.jfif', 'para sa baktin', '2025-08-04 22:01:55', '2025-11-15 16:07:04', 5, 15),
(8, 'B-Meg', 'uploads/brands/1763222838_php.jpg', 'vita.', '2025-10-10 16:19:58', '2025-11-15 16:07:18', 15, 15),
(10, 'Unifeeds', 'uploads/brands/1763222891_fccic-removebg-preview.png', '', '2025-11-10 05:09:02', '2025-11-15 16:08:11', 15, 15);

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `cart_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`cart_id`, `customer_id`, `branch_id`, `product_id`, `quantity`, `created_at`, `updated_at`) VALUES
(547, 29, 21, 69, 1, '2025-11-14 07:36:26', '2025-11-14 07:36:26'),
(670, 48, 21, 69, 1, '2025-11-17 10:49:39', '2025-11-17 10:49:39'),
(676, 48, 21, 75, 1, '2025-11-17 10:58:28', '2025-11-17 10:58:28'),
(679, 48, 22, 71, 1, '2025-11-17 11:05:53', '2025-11-18 09:57:01'),
(680, 48, 22, 74, 1, '2025-11-18 09:57:38', '2025-11-18 09:57:38'),
(742, 52, 28, 76, 1, '2025-12-08 01:24:13', '2025-12-08 01:24:13'),
(743, 52, 28, 76, 15, '2025-12-08 01:24:13', '2025-12-08 01:30:16');

-- --------------------------------------------------------

--
-- Table structure for table `cash_flow`
--

CREATE TABLE `cash_flow` (
  `cf_id` int(11) NOT NULL,
  `expense` decimal(10,2) DEFAULT NULL,
  `purchased_date` datetime DEFAULT NULL,
  `supplier` varchar(100) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `description` varchar(250) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `description`) VALUES
(24, 'Poultry Feed', ''),
(25, 'Cattle Feed', ''),
(26, 'Dewormers', ''),
(27, 'Probiotics', ''),
(29, 'Health Testing Kits', ''),
(33, 'Antibiotic', '');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `customer_id` int(11) NOT NULL,
  `password` varchar(100) DEFAULT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `email` varchar(50) DEFAULT NULL,
  `date_birth` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`customer_id`, `password`, `first_name`, `last_name`, `email`, `date_birth`, `created_at`, `created_by`, `updated_at`, `updated_by`) VALUES
(27, '$2y$10$WXYuB/NxLGgPaELqppRL4O7RujLz8GaHsChafpSLC3esmMrqUl5N.', 'Erica', 'Gatoc', 'jonellor@gmail.com', '2003-12-06', '2025-09-01 18:02:26', NULL, '2025-09-01 18:02:26', NULL),
(28, '$2y$10$9AD.kfMr0ipcRmsi78DaYeklyfaUeg3LUhjYJTxLYekmyeBpu/ZQ6', 'Jaya', 'Salazar', 'jayasalazar@gmail.com', '2015-04-12', '2025-09-01 18:04:45', NULL, '2025-09-01 18:04:45', NULL),
(29, '$2y$10$tJ5hCDQrjo8wItGutRK9S.l66YfHz9bPn/kwvBEx.aC3EXo8GD/0e', 'charles', 'delcoro', 'delcoro@gmail.com', '2010-10-05', '2025-09-05 22:40:29', NULL, '2025-11-19 19:12:44', 15),
(30, '$2y$10$VaKjpxyKDO6T9JWazPhBIuablJCx5Dz.bCUw0sAs3UZQw9qn6E.Mu', 'jaya', 'salazar', 'jayasalazar1@gmail.com', '2002-12-23', '2025-09-15 22:55:35', NULL, '2025-09-15 22:55:35', NULL),
(48, '$2y$10$P6OjtQOvKok.l/MOAjjlleVrZDTip8guwGsopXUcuPbtkwonVEL2.', 'jefferson', 'Estor', 'jeffersonestor9@gmail.com', '2000-10-28', '2025-11-15 00:01:36', NULL, '2025-11-17 16:19:14', 48),
(52, '$2y$10$IPZ9YTp9qgKFf92oU8crCeZCYsbDf1EsFlU92lHD/88pg2o7Tbrmy', 'jefferson', 'pana', 'jeffersonestor99@gmail.com', '2002-03-04', '2025-12-04 08:23:12', NULL, '2025-12-04 17:01:30', 52);

-- --------------------------------------------------------

--
-- Table structure for table `customer_address`
--

CREATE TABLE `customer_address` (
  `address_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `province` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_address`
--

INSERT INTO `customer_address` (`address_id`, `customer_id`, `address_line1`, `address_line2`, `city`, `province`, `postal_code`, `phone_number`, `is_default`, `created_at`, `updated_at`) VALUES
(26, 55, 'aw', 'aw', 'aw', 'aw', '211', '21312312', 1, '2025-12-04 12:26:56', '2025-12-04 12:27:10'),
(27, 52, 'Brgy. Higuloan', '', '121', '121', '121', '12121', 1, '2025-12-04 12:33:40', '2025-12-04 12:33:46'),
(28, 48, 'Brgy. Higuloan', '121', 'Baybay', 'Leyte', '6521', '09354125447', 1, '2025-12-29 07:49:47', '2025-12-29 07:49:50');

-- --------------------------------------------------------

--
-- Table structure for table `deliveries`
--

CREATE TABLE `deliveries` (
  `delivery_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `rider_id` int(11) NOT NULL,
  `status` varchar(50) DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL,
  `proof_of_delivery` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `deliveries`
--

INSERT INTO `deliveries` (`delivery_id`, `order_id`, `rider_id`, `status`, `delivered_at`, `proof_of_delivery`, `created_at`, `created_by`, `updated_at`, `updated_by`) VALUES
(110, 676, 10, 'Delivered', '2025-12-07 11:40:01', '../uploads/proofs/1765085946_79d83ab6-7590-4129-815b-0bedffd35d97.jpg', '2025-12-07 11:38:36', 15, '2025-12-07 13:39:06', 0),
(111, 677, 10, 'Delivered', '2025-12-07 14:10:18', '../uploads/proofs/1765085795_bd2c27f9-e243-4e3d-a8b3-a681b84d28ca.jpg', '2025-12-07 12:57:33', 15, '2025-12-07 14:10:18', 0),
(112, 678, 10, 'Shipped', NULL, NULL, '2025-12-07 13:45:01', 15, '2025-12-07 15:04:54', 15),
(113, 679, 10, 'Shipped', NULL, NULL, '2025-12-07 16:28:44', 15, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `inventory_id` int(11) NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `stock_in_date` date NOT NULL,
  `expiration_date` date DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `partial_balance` int(11) DEFAULT 0,
  `quantity_reserved` int(11) DEFAULT NULL,
  `quantity_sold` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`inventory_id`, `branch_id`, `supplier_id`, `product_id`, `stock_in_date`, `expiration_date`, `quantity`, `partial_balance`, `quantity_reserved`, `quantity_sold`, `created_at`, `created_by`, `updated_at`, `updated_by`) VALUES
(169, 28, 7, 73, '2025-12-07', '2026-01-01', 2, 0, 2, 100, '2025-12-07 11:37:32', 15, '2025-12-29 15:55:18', NULL),
(170, 29, 7, 79, '2025-12-07', '2025-12-17', 3, 0, 3, 0, '2025-12-07 16:27:29', 15, '2025-12-07 16:28:17', NULL),
(171, 28, 7, 76, '2025-12-26', '2026-01-01', 227, 0, 2, 0, '2025-12-07 16:27:43', 15, '2025-12-29 15:55:18', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `inventory_log`
--

CREATE TABLE `inventory_log` (
  `log_id` int(11) NOT NULL,
  `inventory_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `action_timestamp` datetime DEFAULT current_timestamp(),
  `action_by` int(11) DEFAULT NULL,
  `transaction_type` varchar(50) DEFAULT NULL,
  `transaction_qty` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory_log`
--

INSERT INTO `inventory_log` (`log_id`, `inventory_id`, `quantity`, `action_timestamp`, `action_by`, `transaction_type`, `transaction_qty`) VALUES
(429, 169, 5, '2025-12-07 11:37:32', 15, 'STOCK-IN', 5),
(430, 169, 4, '2025-12-07 11:38:36', 15, 'STOCK-OUT', 1),
(431, 169, 3, '2025-12-07 12:57:33', 15, 'STOCK-OUT', 1),
(432, 169, 2, '2025-12-07 13:45:01', 15, 'STOCK-OUT', 1),
(433, 170, 3, '2025-12-07 16:27:29', 15, 'STOCK-IN', 3),
(434, 171, 232, '2025-12-07 16:27:43', 15, 'STOCK-IN', 232),
(435, 171, 227, '2025-12-07 16:28:44', 15, 'STOCK-OUT', 5);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `address_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `order_status` varchar(20) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL,
  `order_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `branch_id`, `customer_id`, `address_id`, `total_amount`, `order_status`, `created_at`, `created_by`, `updated_at`, `updated_by`, `order_date`) VALUES
(676, 28, 52, 27, 50.00, 'Delivered', '2025-12-07 04:38:07', 52, '2025-12-07 11:40:01', 0, '2025-12-07'),
(677, 28, 52, 27, 50.00, 'Delivered', '2025-12-07 05:57:13', 52, '2025-12-07 14:10:18', 0, '2025-12-07'),
(678, 28, 52, 27, 50.00, 'Shipped', '2025-12-07 06:44:05', 52, '2025-12-07 13:45:01', 15, '2025-12-07'),
(679, 28, 52, 27, 615.00, 'Shipped', '2025-12-07 09:28:17', 52, '2025-12-07 16:28:44', 15, '2025-12-07'),
(680, 29, 52, 27, 69.00, 'To Ship', '2025-12-07 09:28:17', 52, '2025-12-07 09:28:17', 52, '2025-12-07'),
(684, 28, 48, 28, 173.00, 'To Ship', '2025-12-29 08:53:31', 48, '2025-12-29 08:53:31', 48, '2025-12-29'),
(685, 28, 48, 28, 173.00, 'To Ship', '2025-12-29 08:55:18', 48, '2025-12-29 08:55:18', 48, '2025-12-29');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `branch_id`, `quantity`, `price`) VALUES
(658, 676, 73, 28, 1, 50.00),
(659, 677, 73, 28, 1, 50.00),
(660, 678, 73, 28, 1, 50.00),
(661, 679, 76, 28, 5, 123.00),
(662, 680, 79, 29, 3, 23.00),
(663, 684, 73, 28, 1, 50.00),
(664, 684, 76, 28, 1, 123.00),
(665, 685, 73, 28, 1, 50.00),
(666, 685, 76, 28, 1, 123.00);

--
-- Triggers `order_items`
--
DELIMITER $$
CREATE TRIGGER `trg_delete_empty_order` AFTER DELETE ON `order_items` FOR EACH ROW BEGIN
    -- Check if the order has no more items
    IF NOT EXISTS (
        SELECT 1 FROM order_items WHERE order_id = OLD.order_id
    ) THEN
        DELETE FROM orders WHERE order_id = OLD.order_id;
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` int(11) NOT NULL,
  `image` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `qty_per_unit` int(11) DEFAULT NULL,
  `price_per_qty` decimal(10,2) DEFAULT NULL,
  `unit_type` enum('sack','box') NOT NULL DEFAULT 'sack'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `name`, `description`, `price`, `image`, `created_by`, `created_at`, `updated_at`, `updated_by`, `brand_id`, `qty_per_unit`, `price_per_qty`, `unit_type`) VALUES
(73, 25, 'Dewormers', 'Description\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n72% Cacao Direct Trade\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nNo Added Sugar\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nWelcome to the land of Spring & Mulberry. We\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\'re exploring a world of sweet beyond sugar, using fantastic-for-you ingredients that showcase a depth of flavor and spectrum of sweetness.\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nOther ingredients\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nCacao beans*, dates*, cacao butter*, bee pollen, rose petals, lavender. \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n*Organic\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nMade in a facility that also handles tree nuts, peanuts, milk, soy, and wheat. \\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nWarnings\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nBee pollen may cause an allergic reaction. Not recommended for children under one.\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nNot a low calorie food.\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nDisclaimer\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\nWhile iHerb strives to ensure the accuracy of its product images and information, some manufacturing changes to packaging and/or ingredients may be pending update on our site. Although items may occasionally ship with alternate packaging, freshness is always guaranteed. We recommend that you read labels, warnings and directions of all products before use and not rely solely on the information provided by iHerb.', 50, 'uploads/1763190314_univ.jpg', 15, '2025-11-15 15:05:14', '2025-12-29 15:44:25', 15, 3, 50, 50.00, 'sack'),
(76, 25, 'Nutricost', 'Description\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n72% Cacao Direct Trade\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nNo Added Sugar\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nWelcome to the land of Spring & Mulberry. We\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\\'re exploring a world of sweet beyond sugar, using fantastic-for-you ingredients that showcase a depth of flavor and spectrum of sweetness.\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nOther ingredients\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nCacao beans*, dates*, cacao butter*, bee pollen, rose petals, lavender. \\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n*Organic\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nMade in a facility that also handles tree nuts, peanuts, milk, soy, and wheat. \\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nWarnings\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nBee pollen may cause an allergic reaction. Not recommended for children under one.\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nNot a low calorie food.\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\n\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nDisclaimer\\\\\\\\\\\\\\\\r\\\\\\\\\\\\\\\\nWhile iHerb strives to ensure the accuracy of its product images and information, some manufacturing changes to packaging and/or ingredients may be pending update on our site. Although items may occasionally ship with alternate packaging, freshness is always guaranteed. We recommend that you read labels, warnings and directions of all products before use and not rely solely on the information provided by iHerb.', 123, 'uploads/1766994245_fccic_removebg_preview.png', 15, '2025-11-15 16:41:07', '2025-12-29 15:44:13', 15, 5, 121, 121.00, 'box'),
(79, 25, 'Feeds', '', 23, 'uploads/1763894884_cardbg_unscreen.gif', 15, '2025-11-23 18:48:04', '2025-12-29 15:43:33', 15, 5, 21321, 3232.00, 'sack');

-- --------------------------------------------------------

--
-- Table structure for table `riders`
--

CREATE TABLE `riders` (
  `rider_id` int(10) UNSIGNED NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `username` varchar(50) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password` varchar(255) NOT NULL,
  `branch_id` int(11) NOT NULL,
  `status` enum('Active','Inactive','On Delivery','Unavailable') DEFAULT 'Active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `riders`
--

INSERT INTO `riders` (`rider_id`, `first_name`, `last_name`, `username`, `phone`, `password`, `branch_id`, `status`, `created_at`, `created_by`, `updated_at`) VALUES
(10, 'jefferson', 'estor', 'estor123', '1312312', '$2y$10$IO4XgkeWsd0TDyubclL1BubTHzx0910h6uvod.oCzuF5pKcEe5MLe', 28, 'Active', '2025-12-07 03:04:41', 15, '2025-12-07 07:36:01'),
(11, 'trish', 'yla', 'kyla123', '23131', '$2y$10$bv.eAdy7q64VCWwtMa7LQO8XE2/6vyTcp72TodRgJacbA.2P26X/S', 28, 'Active', '2025-12-07 05:44:38', 15, '2025-12-07 05:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL,
  `supplier_name` varchar(150) NOT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `suppliers`
--

INSERT INTO `suppliers` (`supplier_id`, `supplier_name`, `contact_person`, `email`, `phone_number`, `address`, `status`, `created_at`, `updated_at`) VALUES
(7, 'BGT', 'Lydia', 'lydia@gmail.com', '0987654321', 'Baybay City Leyte', 'active', '2025-11-14 01:16:36', '2025-11-19 11:47:26');

-- --------------------------------------------------------

--
-- Table structure for table `transfers`
--

CREATE TABLE `transfers` (
  `transfer_id` int(11) NOT NULL,
  `from_inventory_id` int(11) NOT NULL,
  `to_inventory_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('Pending','In-Transit','Completed','Cancelled') DEFAULT 'Pending',
  `created_by` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(100) NOT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `status` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `user_type` varchar(50) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` int(11) DEFAULT NULL
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password`, `first_name`, `last_name`, `status`, `address`, `user_type`, `branch_id`, `created_at`, `created_by`, `updated_at`, `updated_by`) VALUES
(7, 'employee', '$2y$10$01MNOql9iA43vImtEc7F4O53y7LFUaHA4xo/sOB4M8zRbZ4Z.cIXK', 'Jill', 'Sabando', 'active', 'brgy. Ciabu Baybay City, Leyte', 'employee', 21, '2025-07-29 16:39:03', 0, '2025-09-24 13:31:52', 15),
(15, 'admin', '$2y$10$OMlhfzY9zw4a5G6tQbv09uOOJUGxePj48PGhxBFzlup59j91qk0n6', 'admin', 'admin', 'active', 'Null', 'owner', 0, '2025-09-05 15:58:53', 7, '2025-11-19 19:05:41', 15),
(19, 'adminn', '$2y$10$6WOQQBHpeqLfsMDiYOtGGuLcAg2cdlvoGMR3ZITZF0nRRlUN/HCAG', 'Charles', 'Delcoro', 'active', 'Brgy. Mapgap Baybay City Leyte', 'owner', 21, '2025-09-24 14:17:01', 15, NULL, NULL),
(20, 'Erica', '$2y$10$0ChrHPaWQzA1CikngrKKk..Vs9jk2AY75uods.Y1tn5jsYPTuDxsm', 'Erica', 'Gatoc', 'active', 'Baybay City Leyte', 'employee', 0, '2025-11-09 21:37:02', 15, '2025-11-19 14:17:55', 15),
(46, 'Jeprox', '$2y$10$y/.T8K8w9M2Um0I10GILIuLT3iMqdg1YXE21xrNxt.Sar0H/SDZAW', '212', '121', 'active', '121', 'owner', 25, '2025-11-19 19:02:36', 15, '2025-11-19 19:06:02', 15);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`branch_id`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`brand_id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`cart_id`),
  ADD KEY `fk_cart_customer` (`customer_id`);

--
-- Indexes for table `cash_flow`
--
ALTER TABLE `cash_flow`
  ADD PRIMARY KEY (`cf_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`customer_id`);

--
-- Indexes for table `customer_address`
--
ALTER TABLE `customer_address`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `fk_customer_address_customer` (`customer_id`);

--
-- Indexes for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD PRIMARY KEY (`delivery_id`),
  ADD KEY `fk_deliveries_order_id` (`order_id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`inventory_id`),
  ADD KEY `fk_inventory_branch` (`branch_id`),
  ADD KEY `fk_inventory_product` (`product_id`),
  ADD KEY `fk_inventory_supplier` (`supplier_id`);

--
-- Indexes for table `inventory_log`
--
ALTER TABLE `inventory_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_inventory` (`inventory_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `address_id` (`address_id`),
  ADD KEY `fk_orders_branch` (`branch_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `fk_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`),
  ADD KEY `fk_order_items_branch` (`branch_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `fk_products_category` (`category_id`),
  ADD KEY `fk_brand_id` (`brand_id`);

--
-- Indexes for table `riders`
--
ALTER TABLE `riders`
  ADD PRIMARY KEY (`rider_id`),
  ADD UNIQUE KEY `phone` (`phone`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD PRIMARY KEY (`supplier_id`);

--
-- Indexes for table `transfers`
--
ALTER TABLE `transfers`
  ADD PRIMARY KEY (`transfer_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `fk_transfers_product` (`product_id`),
  ADD KEY `fk_transfers_from_inventory` (`from_inventory_id`),
  ADD KEY `fk_transfers_to_inventory` (`to_inventory_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_users_branch` (`branch_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `branch_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `brand_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `cart_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=749;

--
-- AUTO_INCREMENT for table `cash_flow`
--
ALTER TABLE `cash_flow`
  MODIFY `cf_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `customer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=56;

--
-- AUTO_INCREMENT for table `customer_address`
--
ALTER TABLE `customer_address`
  MODIFY `address_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `deliveries`
--
ALTER TABLE `deliveries`
  MODIFY `delivery_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=114;

--
-- AUTO_INCREMENT for table `inventory`
--
ALTER TABLE `inventory`
  MODIFY `inventory_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=172;

--
-- AUTO_INCREMENT for table `inventory_log`
--
ALTER TABLE `inventory_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=436;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=686;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=667;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `riders`
--
ALTER TABLE `riders`
  MODIFY `rider_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `suppliers`
--
ALTER TABLE `suppliers`
  MODIFY `supplier_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `transfers`
--
ALTER TABLE `transfers`
  MODIFY `transfer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `fk_cart_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `deliveries`
--
ALTER TABLE `deliveries`
  ADD CONSTRAINT `fk_deliveries_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inventory_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`branch_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_inventory_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `inventory_log`
--
ALTER TABLE `inventory_log`
  ADD CONSTRAINT `fk_inventory` FOREIGN KEY (`inventory_id`) REFERENCES `inventory` (`inventory_id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`branch_id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_branch` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`branch_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_order_id` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_brand_id` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`brand_id`),
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transfers`
--
ALTER TABLE `transfers`
  ADD CONSTRAINT `fk_transfers_from_inventory` FOREIGN KEY (`from_inventory_id`) REFERENCES `inventory` (`inventory_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transfers_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transfers_to_inventory` FOREIGN KEY (`to_inventory_id`) REFERENCES `inventory` (`inventory_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
