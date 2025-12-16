-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2025 at 05:54 PM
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
-- Database: `velvet_vouge_admin_1`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `full_name`, `email`, `password_hash`, `last_login`, `created_at`) VALUES
(1, 'admin', 'Velvet Vogue Admin', 'admin@velvetvogue.lk', '$2y$10$GDI7lwetoBhNbmhvClhM5OLZwonbNOq2e0QJv9y0klxeNX9vLHesy', '2025-10-02 19:32:34', '2025-09-27 19:39:42');

-- --------------------------------------------------------

--
-- Table structure for table `billing_details`
--

CREATE TABLE `billing_details` (
  `billing_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `street_address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `country` varchar(100) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `billing_details`
--

INSERT INTO `billing_details` (`billing_id`, `user_id`, `full_name`, `email`, `phone_number`, `street_address`, `city`, `country`, `created_at`) VALUES
(1, 1, 'Janith Lakshsiri', 'user@example.com', '+94774990391', '123 Main Street', 'Galle', 'Sri Lanka', '2025-09-28 17:29:38'),
(2, 1, 'Janith Lakshsiri', 'user@example.com', '+94774990391', '123 Main Street', 'Galle', 'Sri Lanka', '2025-09-28 23:55:42'),
(3, 1, 'Janith Lakshsiri', 'user@example.com', '+94774990391', '123 Main Street', 'Galle', 'Sri Lanka', '2025-09-29 11:44:44'),
(4, 1, 'Janith Lakshsiri', 'arjunjanith@gmail.com', '+94774990391', '123 Main Street', 'Galle', 'Sri Lanka', '2025-10-02 19:00:39');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`) VALUES
(1, 'Men\'s'),
(2, 'Women\'s'),
(3, 'Unisex'),
(4, 'Accessories');

-- --------------------------------------------------------

--
-- Table structure for table `discount_codes`
--

CREATE TABLE `discount_codes` (
  `discount_id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` enum('percentage','fixed') NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `max_uses` int(11) DEFAULT 0,
  `used_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `discount_codes`
--

INSERT INTO `discount_codes` (`discount_id`, `code`, `type`, `value`, `expiry_date`, `max_uses`, `used_count`, `created_at`) VALUES
(1, 'OCTOBERBLAST', 'percentage', 25.00, '2025-10-31', 5, 0, '2025-10-02 13:25:23');

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','in_progress','resolved') NOT NULL DEFAULT 'new',
  `received_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inquiries`
--

INSERT INTO `inquiries` (`id`, `name`, `email`, `subject`, `message`, `status`, `received_at`) VALUES
(1, 'Hasantha Janith Lakshsiri', 'arjunjanith@gmail.com', ' Order # 1 - Delivery Inquiry', 'Dear Velvet Vogue,\r\n\r\nI hope this message finds you well. I am writing to inquire about the status of my recent order, #1, placed on 15.09.2025. My dress has not yet arrived, and I was wondering if you could provide an update on its estimated delivery.\r\n\r\nThank you for your time and assistance.\r\n\r\nSincerely,\r\nHassantha Janith Lakshiri', 'new', '2025-09-28 15:12:36'),
(2, 'Hasantha Janith Lakshsiri', 'arjunjanith@gmail.com', ' Order # 1 - Delivery Inquiry', 'Dear Velvet Vogue,\r\n\r\nI hope this message finds you well. I am writing to inquire about the status of my recent order, #1, placed on 15.09.2025. My dress has not yet arrived, and I was wondering if you could provide an update on its estimated delivery.\r\n\r\nThank you for your time and assistance.\r\n\r\nSincerely,\r\nHassantha Janith Lakshiri', 'new', '2025-09-28 16:31:00');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

CREATE TABLE `newsletter_subscribers` (
  `subscriber_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `is_blacklisted` tinyint(1) DEFAULT 0,
  `subscribed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`subscriber_id`, `email`, `is_blacklisted`, `subscribed_at`) VALUES
(1, 'arjunjanith@gmail.com', 0, '2025-09-28 14:52:32'),
(2, 'janithjp5@gmail.com', 0, '2025-09-28 14:53:12');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `billing_id` int(11) NOT NULL,
  `payment_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` varchar(50) NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `billing_id`, `payment_id`, `total_amount`, `order_status`, `created_at`) VALUES
(1, 1, 1, 1, 15400.00, 'shipped', '2025-09-28 11:59:38'),
(2, 1, 2, 2, 11700.00, 'pending', '2025-09-28 18:25:42'),
(3, 1, 3, 3, 3900.00, 'pending', '2025-09-29 06:14:44'),
(4, 1, 4, 4, 6775.00, 'pending', '2025-10-02 13:30:39');

-- --------------------------------------------------------

--
-- Table structure for table `order_history`
--

CREATE TABLE `order_history` (
  `history_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status_old` varchar(50) NOT NULL,
  `status_new` varchar(50) NOT NULL,
  `change_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `changed_by_admin_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_history`
--

INSERT INTO `order_history` (`history_id`, `order_id`, `status_old`, `status_new`, `change_timestamp`, `changed_by_admin_id`, `notes`) VALUES
(1, 1, 'pending', 'shipped', '2025-09-28 15:07:37', 1, '');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `item_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `variation_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price_at_purchase` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`item_id`, `order_id`, `product_id`, `variation_id`, `quantity`, `price_at_purchase`) VALUES
(1, 1, 4, 95, 1, 6500.00),
(2, 1, 7, 175, 1, 8500.00),
(3, 2, 3, 68, 1, 7800.00),
(4, 2, 6, 151, 1, 3500.00),
(5, 3, 6, 150, 1, 3500.00),
(6, 4, 7, 165, 1, 8500.00);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_details`
--

CREATE TABLE `payment_details` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_status` varchar(50) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_details`
--

INSERT INTO `payment_details` (`payment_id`, `order_id`, `payment_method`, `payment_status`, `transaction_id`, `created_at`) VALUES
(1, 1, 'Bank Transfer', 'pending', 'ORD_68d9232ad6f1b', '2025-09-28 11:59:38'),
(2, 2, 'Bank Transfer', 'pending', 'ORD_68d97da6d1ce5', '2025-09-28 18:25:42'),
(3, 3, 'Bank Transfer', 'pending', 'ORD_68da23d4e55b1', '2025-09-29 06:14:44'),
(4, 4, 'Bank Transfer', 'pending', 'ORD_68de7e7f33271', '2025-10-02 13:30:39');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `is_new_arrival` enum('yes','no') DEFAULT 'no',
  `is_top_product` enum('yes','no') DEFAULT 'no',
  `is_hot_deal` enum('yes','no') DEFAULT 'no',
  `discount_percentage` int(11) DEFAULT 0,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `guide_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `name`, `description`, `price`, `image_path`, `is_new_arrival`, `is_top_product`, `is_hot_deal`, `discount_percentage`, `updated_at`, `guide_id`) VALUES
(1, 'Bottom Down - Men\'s', 'A classic button-down shirt, perfect for both casual and formal occasions.', 4500.00, 'Uploads/product_68d8f44c3d36b.png', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(2, 'Linen Shirt - Men\'s', 'A breathable and stylish linen shirt, ideal for warm weather.', 5200.00, 'Uploads/product_68d8f441e003a.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(3, 'Loose Fit Men\'s Cargo', 'Comfortable and functional loose-fit cargo pants with ample storage.', 7800.00, 'Uploads/product_68d8f42ed7a42.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(4, 'Men\'s Casual Denim', 'Classic casual denim jeans for a timeless look.', 6500.00, 'Uploads/product_68d8f41d086c2.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(5, 'Men\'s Casual Linen Shirt', 'A relaxed and comfortable linen shirt for everyday wear.', 5300.00, 'Uploads/product_68d8f410566e9.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(6, 'Men\'s Graphic Print T-Shirt', 'A stylish t-shirt featuring a unique graphic print.', 3500.00, 'Uploads/product_68d8e4fa67a07.jpg', 'no', 'no', 'yes', 0, '2025-09-28 08:41:04', NULL),
(7, 'Men\'s Hooded Sweatshirt', 'A cozy and warm hooded sweatshirt for a relaxed style.', 8500.00, 'Uploads/product_68d8e4dd3a524.jpg', 'yes', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(8, 'Men\'s Slim Fit Chinos', 'Modern and stylish slim-fit chinos for a sharp look.', 6800.00, 'Uploads/product_68d8e4bb40f80.jpg', 'yes', 'yes', 'yes', 0, '2025-09-28 08:41:04', NULL),
(9, 'Men\'s Classic Leather Belt', 'A timeless leather belt to complete any outfit.', 3200.00, 'Uploads/product_68d8f3ebe5e2b.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(10, 'Men\'s Leather Wallet', 'A durable and stylish leather wallet with multiple compartments.', 4100.00, 'Uploads/product_68d8c247e9461.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:41:04', NULL),
(11, 'Unisex Aviator Sunglass', 'Classic aviator sunglasses offering UV protection and style.', 3800.00, 'Uploads/product_68d8f3e213d2f.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:37:54', NULL),
(12, 'Unisex Knitted Beanie Hat', 'A warm and comfortable knitted beanie for a modern look.', 2500.00, 'Uploads/product_68d8f3d2c2d96.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:37:38', NULL),
(13, 'Women\'s Statement Necklace', 'A bold and beautiful statement necklace to elevate your look.', 4800.00, 'Uploads/product_68d8f3c8d3ac3.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:42:14', NULL),
(14, 'Women\'s Silk Scarf', 'An elegant silk scarf with a vibrant and luxurious pattern.', 3600.00, 'Uploads/product_68d8f3a9248cb.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:42:14', NULL),
(15, 'Unisex Athletic Jogger Pants', 'Comfortable and stylish jogger pants for an active lifestyle.', 7200.00, 'Uploads/product_68d8f39cbed87.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:36:44', NULL),
(16, 'Unisex Basic Crewneck Sweatshirt', 'A versatile and soft crewneck sweatshirt for everyday comfort.', 6800.00, 'Uploads/product_68d8f38e46bdc.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:36:30', NULL),
(17, 'Unisex Classic Striped T-Shirt', 'A timeless striped t-shirt for a classic, casual look.', 3800.00, 'Uploads/product_68d8f38356294.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:36:19', NULL),
(18, 'Unisex Denim Overalls', 'Stylish and durable denim overalls for a trendy, relaxed fit.', 9500.00, 'Uploads/product_68d8f37491434.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:36:04', NULL),
(19, 'Unisex Graphic Hoodie', 'A comfortable hoodie with a unique graphic design.', 8900.00, 'Uploads/product_68d8f36804a90.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:35:52', NULL),
(20, 'Unisex Loose Fit Cargo Pants', 'Functional and comfortable cargo pants with a modern loose fit.', 7900.00, 'Uploads/product_68d8f354a9de8.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:35:32', NULL),
(21, 'Women\'s Floral Midi Dress', 'An elegant floral midi dress, perfect for any special occasion.', 9200.00, 'Uploads/product_68d8c2217c85c.jpg', 'no', 'yes', 'yes', 0, '2025-09-28 08:42:14', NULL),
(22, 'Women\'s High-Waisted Jeans', 'Flattering high-waisted jeans for a modern and stylish silhouette.', 7500.00, 'Uploads/product_68d8c2094c0d7.jpg', 'yes', 'no', 'no', 5, '2025-09-28 08:42:14', NULL),
(23, 'Women\'s Knit Sweater', 'A cozy and chic knit sweater, perfect for cooler weather.', 8100.00, 'Uploads/product_68d8c1f74e4ca.jpg', 'yes', 'yes', 'yes', 0, '2025-09-28 08:42:14', NULL),
(24, 'Women\'s Maxi Dress', 'A beautiful and flowing maxi dress for an effortlessly elegant look.', 9800.00, 'Uploads/product_68d8c1e6cd534.jpg', 'yes', 'yes', 'no', 0, '2025-09-28 08:42:14', NULL),
(25, 'Women\'s Pencil Skirt', 'A classic pencil skirt for a sophisticated and professional style.', 6500.00, 'Uploads/product_68d8c1d0016ba.jpg', 'no', 'no', 'no', 0, '2025-09-28 08:42:14', NULL),
(26, 'Blue Casual Jacket', 'Light blue button-up jacket with flap chest pockets and a shirt-style collar', 3499.00, 'Uploads/product_68de8adbbc035.jpg', 'yes', 'no', 'yes', 0, '2025-10-02 14:30:56', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `product_attributes`
--

CREATE TABLE `product_attributes` (
  `attribute_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `attribute_type` varchar(50) NOT NULL COMMENT 'e.g., ''size'' or ''color''',
  `attribute_value` varchar(100) NOT NULL COMMENT 'e.g., ''L'' or ''Blue'''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_attributes`
--

INSERT INTO `product_attributes` (`attribute_id`, `product_id`, `attribute_type`, `attribute_value`) VALUES
(11, 1, 'size', 'S'),
(12, 1, 'size', 'M'),
(13, 1, 'size', 'L'),
(14, 1, 'size', 'XL'),
(15, 1, 'color', 'Red'),
(16, 1, 'color', 'Black'),
(17, 1, 'color', 'Green'),
(18, 1, 'color', 'White'),
(19, 1, 'color', 'Blue'),
(20, 1, 'color', 'Yellow'),
(21, 2, 'size', 'S'),
(22, 2, 'size', 'M'),
(23, 2, 'size', 'L'),
(24, 2, 'size', 'XL'),
(25, 2, 'color', 'Red'),
(26, 2, 'color', 'Black'),
(27, 2, 'color', 'Green'),
(28, 2, 'color', 'White'),
(29, 2, 'color', 'Blue'),
(30, 2, 'color', 'Yellow'),
(31, 3, 'size', 'S'),
(32, 3, 'size', 'M'),
(33, 3, 'size', 'L'),
(34, 3, 'size', 'XL'),
(35, 3, 'color', 'Red'),
(36, 3, 'color', 'Black'),
(37, 3, 'color', 'Green'),
(38, 3, 'color', 'White'),
(39, 3, 'color', 'Blue'),
(40, 3, 'color', 'Yellow'),
(41, 4, 'size', 'S'),
(42, 4, 'size', 'M'),
(43, 4, 'size', 'L'),
(44, 4, 'size', 'XL'),
(45, 4, 'color', 'Red'),
(46, 4, 'color', 'Black'),
(47, 4, 'color', 'Green'),
(48, 4, 'color', 'White'),
(49, 4, 'color', 'Blue'),
(50, 4, 'color', 'Yellow'),
(51, 5, 'size', 'S'),
(52, 5, 'size', 'M'),
(53, 5, 'size', 'L'),
(54, 5, 'size', 'XL'),
(55, 5, 'color', 'Red'),
(56, 5, 'color', 'Black'),
(57, 5, 'color', 'Green'),
(58, 5, 'color', 'White'),
(59, 5, 'color', 'Blue'),
(60, 5, 'color', 'Yellow'),
(61, 9, 'size', 'S'),
(62, 9, 'size', 'M'),
(63, 9, 'size', 'L'),
(64, 9, 'size', 'XL'),
(65, 9, 'color', 'Black'),
(66, 9, 'color', 'Brown'),
(67, 6, 'size', 'S'),
(68, 6, 'size', 'M'),
(69, 6, 'size', 'L'),
(70, 6, 'size', 'XL'),
(71, 6, 'color', 'Red'),
(72, 6, 'color', 'Black'),
(73, 6, 'color', 'Green'),
(74, 6, 'color', 'White'),
(75, 6, 'color', 'Blue'),
(76, 6, 'color', 'Yellow'),
(77, 7, 'size', 'S'),
(78, 7, 'size', 'M'),
(79, 7, 'size', 'L'),
(80, 7, 'size', 'XL'),
(81, 7, 'color', 'Red'),
(82, 7, 'color', 'Black'),
(83, 7, 'color', 'Green'),
(84, 7, 'color', 'White'),
(85, 7, 'color', 'Blue'),
(86, 7, 'color', 'Yellow');

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `product_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_categories`
--

INSERT INTO `product_categories` (`product_id`, `category_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 4),
(10, 4),
(11, 4),
(12, 4),
(13, 4),
(14, 4),
(15, 3),
(16, 3),
(17, 3),
(18, 3),
(19, 3),
(20, 3),
(21, 2),
(22, 2),
(23, 2),
(24, 2),
(25, 2),
(26, 1);

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `review_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `review_text` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `image_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_reviews`
--

INSERT INTO `product_reviews` (`review_id`, `product_id`, `user_id`, `rating`, `review_text`, `status`, `image_path`, `created_at`) VALUES
(1, 6, 1, 5, 'This Under Armour t-shirt arrived perfectly packaged and looks great. The design is exactly as pictured, making it a stylish and comfortable addition to my wardrobe.', 'approved', 'Uploads/reviews/review_68d94d8939fdb.png', '2025-09-28 15:00:25'),
(2, 3, 1, 5, 'This cargo pants arrived well-packaged and are exactly what I was looking for. The fit is comfortable and the quality feels great for everyday wear.', 'approved', 'Uploads/reviews/review_68d94e8c29e22.png', '2025-09-28 15:04:44');

-- --------------------------------------------------------

--
-- Table structure for table `product_variations`
--

CREATE TABLE `product_variations` (
  `variation_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(50) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `stock_quantity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product_variations`
--

INSERT INTO `product_variations` (`variation_id`, `product_id`, `size`, `color`, `stock_quantity`) VALUES
(1, 1, 'S', 'Red', 50),
(2, 1, 'S', 'Black', 50),
(3, 1, 'S', 'Green', 50),
(4, 1, 'S', 'White', 50),
(5, 1, 'S', 'Blue', 50),
(6, 1, 'S', 'Yellow', 50),
(7, 1, 'M', 'Red', 50),
(8, 1, 'M', 'Black', 50),
(9, 1, 'M', 'Green', 50),
(10, 1, 'M', 'White', 50),
(11, 1, 'M', 'Blue', 50),
(12, 1, 'M', 'Yellow', 50),
(13, 1, 'L', 'Red', 50),
(14, 1, 'L', 'Black', 50),
(15, 1, 'L', 'Green', 50),
(16, 1, 'L', 'White', 50),
(17, 1, 'L', 'Blue', 50),
(18, 1, 'L', 'Yellow', 50),
(19, 1, 'XL', 'Red', 50),
(20, 1, 'XL', 'Black', 50),
(21, 1, 'XL', 'Green', 50),
(22, 1, 'XL', 'White', 50),
(23, 1, 'XL', 'Blue', 50),
(24, 1, 'XL', 'Yellow', 50),
(25, 2, 'S', 'Red', 50),
(26, 2, 'S', 'Black', 50),
(27, 2, 'S', 'Green', 50),
(28, 2, 'S', 'White', 50),
(29, 2, 'S', 'Blue', 50),
(30, 2, 'S', 'Yellow', 50),
(31, 2, 'M', 'Red', 50),
(32, 2, 'M', 'Black', 50),
(33, 2, 'M', 'Green', 50),
(34, 2, 'M', 'White', 50),
(35, 2, 'M', 'Blue', 50),
(36, 2, 'M', 'Yellow', 50),
(37, 2, 'L', 'Red', 50),
(38, 2, 'L', 'Black', 50),
(39, 2, 'L', 'Green', 50),
(40, 2, 'L', 'White', 50),
(41, 2, 'L', 'Blue', 50),
(42, 2, 'L', 'Yellow', 50),
(43, 2, 'XL', 'Red', 50),
(44, 2, 'XL', 'Black', 50),
(45, 2, 'XL', 'Green', 50),
(46, 2, 'XL', 'White', 50),
(47, 2, 'XL', 'Blue', 50),
(48, 2, 'XL', 'Yellow', 50),
(49, 3, 'S', 'Red', 50),
(50, 3, 'S', 'Black', 50),
(51, 3, 'S', 'Green', 50),
(52, 3, 'S', 'White', 50),
(53, 3, 'S', 'Blue', 50),
(54, 3, 'S', 'Yellow', 50),
(55, 3, 'M', 'Red', 50),
(56, 3, 'M', 'Black', 50),
(57, 3, 'M', 'Green', 50),
(58, 3, 'M', 'White', 50),
(59, 3, 'M', 'Blue', 50),
(60, 3, 'M', 'Yellow', 50),
(61, 3, 'L', 'Red', 50),
(62, 3, 'L', 'Black', 50),
(63, 3, 'L', 'Green', 50),
(64, 3, 'L', 'White', 50),
(65, 3, 'L', 'Blue', 50),
(66, 3, 'L', 'Yellow', 50),
(67, 3, 'XL', 'Red', 50),
(68, 3, 'XL', 'Black', 50),
(69, 3, 'XL', 'Green', 50),
(70, 3, 'XL', 'White', 50),
(71, 3, 'XL', 'Blue', 50),
(72, 3, 'XL', 'Yellow', 50),
(73, 4, 'S', 'Red', 50),
(74, 4, 'S', 'Black', 50),
(75, 4, 'S', 'Green', 50),
(76, 4, 'S', 'White', 50),
(77, 4, 'S', 'Blue', 50),
(78, 4, 'S', 'Yellow', 50),
(79, 4, 'M', 'Red', 50),
(80, 4, 'M', 'Black', 50),
(81, 4, 'M', 'Green', 50),
(82, 4, 'M', 'White', 50),
(83, 4, 'M', 'Blue', 50),
(84, 4, 'M', 'Yellow', 50),
(85, 4, 'L', 'Red', 50),
(86, 4, 'L', 'Black', 50),
(87, 4, 'L', 'Green', 50),
(88, 4, 'L', 'White', 50),
(89, 4, 'L', 'Blue', 50),
(90, 4, 'L', 'Yellow', 50),
(91, 4, 'XL', 'Red', 50),
(92, 4, 'XL', 'Black', 50),
(93, 4, 'XL', 'Green', 50),
(94, 4, 'XL', 'White', 50),
(95, 4, 'XL', 'Blue', 50),
(96, 4, 'XL', 'Yellow', 50),
(97, 5, 'S', 'Red', 50),
(98, 5, 'S', 'Black', 50),
(99, 5, 'S', 'Green', 50),
(100, 5, 'S', 'White', 50),
(101, 5, 'S', 'Blue', 50),
(102, 5, 'S', 'Yellow', 50),
(103, 5, 'M', 'Red', 50),
(104, 5, 'M', 'Black', 50),
(105, 5, 'M', 'Green', 50),
(106, 5, 'M', 'White', 50),
(107, 5, 'M', 'Blue', 50),
(108, 5, 'M', 'Yellow', 50),
(109, 5, 'L', 'Red', 50),
(110, 5, 'L', 'Black', 50),
(111, 5, 'L', 'Green', 50),
(112, 5, 'L', 'White', 50),
(113, 5, 'L', 'Blue', 50),
(114, 5, 'L', 'Yellow', 50),
(115, 5, 'XL', 'Red', 50),
(116, 5, 'XL', 'Black', 50),
(117, 5, 'XL', 'Green', 50),
(118, 5, 'XL', 'White', 50),
(119, 5, 'XL', 'Blue', 50),
(120, 5, 'XL', 'Yellow', 50),
(121, 9, 'S', 'Black', 50),
(122, 9, 'S', 'Brown', 50),
(123, 9, 'M', 'Black', 50),
(124, 9, 'M', 'Brown', 50),
(125, 9, 'L', 'Black', 50),
(126, 9, 'L', 'Brown', 50),
(127, 9, 'XL', 'Black', 50),
(128, 9, 'XL', 'Brown', 50),
(129, 6, 'S', 'Red', 50),
(130, 6, 'S', 'Black', 50),
(131, 6, 'S', 'Green', 50),
(132, 6, 'S', 'White', 50),
(133, 6, 'S', 'Blue', 50),
(134, 6, 'S', 'Yellow', 50),
(135, 6, 'M', 'Red', 50),
(136, 6, 'M', 'Black', 50),
(137, 6, 'M', 'Green', 50),
(138, 6, 'M', 'White', 50),
(139, 6, 'M', 'Blue', 50),
(140, 6, 'M', 'Yellow', 50),
(141, 6, 'L', 'Red', 50),
(142, 6, 'L', 'Black', 50),
(143, 6, 'L', 'Green', 50),
(144, 6, 'L', 'White', 50),
(145, 6, 'L', 'Blue', 50),
(146, 6, 'L', 'Yellow', 50),
(147, 6, 'XL', 'Red', 50),
(148, 6, 'XL', 'Black', 50),
(149, 6, 'XL', 'Green', 50),
(150, 6, 'XL', 'White', 50),
(151, 6, 'XL', 'Blue', 50),
(152, 6, 'XL', 'Yellow', 50),
(153, 7, 'S', 'Red', 50),
(154, 7, 'S', 'Black', 50),
(155, 7, 'S', 'Green', 50),
(156, 7, 'S', 'White', 50),
(157, 7, 'S', 'Blue', 50),
(158, 7, 'S', 'Yellow', 50),
(159, 7, 'M', 'Red', 50),
(160, 7, 'M', 'Black', 50),
(161, 7, 'M', 'Green', 50),
(162, 7, 'M', 'White', 50),
(163, 7, 'M', 'Blue', 50),
(164, 7, 'M', 'Yellow', 50),
(165, 7, 'L', 'Red', 50),
(166, 7, 'L', 'Black', 50),
(167, 7, 'L', 'Green', 50),
(168, 7, 'L', 'White', 50),
(169, 7, 'L', 'Blue', 50),
(170, 7, 'L', 'Yellow', 50),
(171, 7, 'XL', 'Red', 50),
(172, 7, 'XL', 'Black', 50),
(173, 7, 'XL', 'Green', 50),
(174, 7, 'XL', 'White', 50),
(175, 7, 'XL', 'Blue', 50),
(176, 7, 'XL', 'Yellow', 50);

-- --------------------------------------------------------

--
-- Table structure for table `related_products`
--

CREATE TABLE `related_products` (
  `product_id` int(11) NOT NULL,
  `related_product_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `related_products`
--

INSERT INTO `related_products` (`product_id`, `related_product_id`) VALUES
(18, 3);

-- --------------------------------------------------------

--
-- Table structure for table `responses`
--

CREATE TABLE `responses` (
  `response_id` int(11) NOT NULL,
  `inquiry_id` int(11) NOT NULL,
  `response` text NOT NULL,
  `responded_by` varchar(100) NOT NULL,
  `responded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `size_guides`
--

CREATE TABLE `size_guides` (
  `guide_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone_number` varchar(20) DEFAULT NULL,
  `town_city` varchar(100) DEFAULT NULL,
  `shipping_address` varchar(255) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `full_name`, `email`, `password_hash`, `phone_number`, `town_city`, `shipping_address`, `zip_code`, `last_login`, `created_at`) VALUES
(1, 'Janith', 'Janith Lakshsiri', 'arjunjanith@gmail.com', '$2y$10$v0I.9La1NaQMy7xWA4xJ5uoRFxkoAuH3b6G8tqETzSKoFlecCzoeC', '+94774990391', 'Galle', '123 Main Street', '80000', NULL, '2025-09-28 01:15:04');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

CREATE TABLE `wishlist` (
  `wishlist_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `billing_details`
--
ALTER TABLE `billing_details`
  ADD PRIMARY KEY (`billing_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `discount_codes`
--
ALTER TABLE `discount_codes`
  ADD PRIMARY KEY (`discount_id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`subscriber_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `billing_id` (`billing_id`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `order_history`
--
ALTER TABLE `order_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `changed_by_admin_id` (`changed_by_admin_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `variation_id` (`variation_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `payment_details`
--
ALTER TABLE `payment_details`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `guide_id` (`guide_id`);

--
-- Indexes for table `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD PRIMARY KEY (`attribute_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`product_id`,`category_id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `product_variations`
--
ALTER TABLE `product_variations`
  ADD PRIMARY KEY (`variation_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `related_products`
--
ALTER TABLE `related_products`
  ADD PRIMARY KEY (`product_id`,`related_product_id`),
  ADD KEY `related_product_id` (`related_product_id`);

--
-- Indexes for table `responses`
--
ALTER TABLE `responses`
  ADD PRIMARY KEY (`response_id`),
  ADD KEY `inquiry_id` (`inquiry_id`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `size_guides`
--
ALTER TABLE `size_guides`
  ADD PRIMARY KEY (`guide_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`wishlist_id`),
  ADD UNIQUE KEY `user_product_unique` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `billing_details`
--
ALTER TABLE `billing_details`
  MODIFY `billing_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `discount_codes`
--
ALTER TABLE `discount_codes`
  MODIFY `discount_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `subscriber_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `order_history`
--
ALTER TABLE `order_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_details`
--
ALTER TABLE `payment_details`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `product_attributes`
--
ALTER TABLE `product_attributes`
  MODIFY `attribute_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=87;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `review_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `product_variations`
--
ALTER TABLE `product_variations`
  MODIFY `variation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=177;

--
-- AUTO_INCREMENT for table `responses`
--
ALTER TABLE `responses`
  MODIFY `response_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `site_settings`
--
ALTER TABLE `site_settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `size_guides`
--
ALTER TABLE `size_guides`
  MODIFY `guide_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `wishlist_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `billing_details`
--
ALTER TABLE `billing_details`
  ADD CONSTRAINT `billing_details_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`billing_id`) REFERENCES `billing_details` (`billing_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payment_details` (`payment_id`) ON DELETE SET NULL;

--
-- Constraints for table `order_history`
--
ALTER TABLE `order_history`
  ADD CONSTRAINT `order_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_history_ibfk_2` FOREIGN KEY (`changed_by_admin_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_3` FOREIGN KEY (`variation_id`) REFERENCES `product_variations` (`variation_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_details`
--
ALTER TABLE `payment_details`
  ADD CONSTRAINT `payment_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`guide_id`) REFERENCES `size_guides` (`guide_id`) ON DELETE SET NULL;

--
-- Constraints for table `product_attributes`
--
ALTER TABLE `product_attributes`
  ADD CONSTRAINT `fk_attributes_to_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD CONSTRAINT `product_categories_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE CASCADE;

--
-- Constraints for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `product_variations`
--
ALTER TABLE `product_variations`
  ADD CONSTRAINT `product_variations_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `related_products`
--
ALTER TABLE `related_products`
  ADD CONSTRAINT `related_products_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `related_products_ibfk_2` FOREIGN KEY (`related_product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;

--
-- Constraints for table `responses`
--
ALTER TABLE `responses`
  ADD CONSTRAINT `responses_ibfk_1` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
