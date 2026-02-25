-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 18, 2026 at 11:00 AM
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
-- Database: `smms_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `role_name` varchar(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`role_name`) VALUES
('ADMIN'),
('MANAGER'),
('CASHIER'),
('INVENTORY'),
('ACCOUNTANT');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(50) NOT NULL UNIQUE,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `status` enum('ACTIVE','BLOCKED') DEFAULT 'ACTIVE',
  `verification_status` enum('PENDING','APPROVED','REJECTED') DEFAULT 'PENDING',
  `verified_at` timestamp NULL,
  `verified_by` int(11) NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`role_id`),
  CONSTRAINT `fk_users_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`username`, `password_hash`, `role_id`, `status`, `verification_status`, `verified_at`, `verified_by`) VALUES
('clints', '$2y$10$KAtqznXCrf7YXHvLfLdk9OD/wdTdWPQHy.fDWogCqfYluBAUUVfIW', 1, 'ACTIVE', 'APPROVED', NOW(), 1),
('amazing', '$2y$10$qcP/sj3nT0esFMhCsic0heHcKFfuEpJ5c7cHOJtEhEbU.QV0YKPzm', 2, 'ACTIVE', 'APPROVED', NOW(), 1),
('law', '$2y$10$kK4JT1aeBYxYf5tcrhjITet3z0Q8UZ/fbeU/841DDvaMgKTbhsV82', 3, 'ACTIVE', 'APPROVED', NOW(), 2),
('mars', '$2y$10$U72DTykrgp4KJuK29reRBOenAHr6bNFNniZBZkn/vWYIvedfsKQ6G', 4, 'ACTIVE', 'APPROVED', NOW(), 2),
('desire', '$2y$10$Elt7ouIkwRJNlrWC66h3qO1GA6UdeNjNt5wFzasAWgNjr/nXZV.lm', 5, 'ACTIVE', 'APPROVED', NOW(), 1),
('oli', '$2y$10$MAHTe7h8.HlK6x1hXenMSemsqSnof1J4X3BYHSitnPLzIruhJcQW2', 3, 'ACTIVE', 'APPROVED', NOW(), 2);

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `category_name` varchar(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_name`) VALUES
('foods'),
('drinks');

-- --------------------------------------------------------

--
-- Table structure for table `product`
--

CREATE TABLE `product` (
  `product_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `product_name` varchar(150) NOT NULL,
  `barcode` varchar(50) DEFAULT NULL UNIQUE,
  `category_id` int(11) DEFAULT NULL,
  `supplier_name` varchar(100) DEFAULT NULL,
  `cost_price` decimal(10,2) DEFAULT NULL,
  `selling_price` decimal(10,2) DEFAULT NULL,
  `status` enum('ACTIVE','INACTIVE') DEFAULT 'ACTIVE',
  `tax_percent` decimal(5,2) DEFAULT 0.00,
  `expiry_date` date DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `product`
--

INSERT INTO `product` (`product_name`, `barcode`, `supplier_name`, `cost_price`, `selling_price`, `status`, `tax_percent`) VALUES
('book', '30', NULL, 300.00, 500.00, 'ACTIVE', 0.00),
('rice', '31', NULL, 3000.00, 5000.00, 'ACTIVE', 0.00),
('cake', '32', NULL, 700.00, 1000.00, 'ACTIVE', 0.00),
('pc', '33', NULL, 1000000.00, 1200000.00, 'ACTIVE', 0.00),
('abook', '068119536269', NULL, 700.00, 900.00, 'INACTIVE', 0.00),
('pin', '34', NULL, 300.00, 500.00, 'ACTIVE', 0.00),
('soda', '54492868', NULL, 900.00, 1000.00, 'ACTIVE', 0.00),
('nivana', '6164001011305', NULL, 300.00, 500.00, 'ACTIVE', 0.00),
('fanta pineapple', '90491023', NULL, 900.00, 1000.00, 'ACTIVE', 0.00),
('rwenzori', '6009622620027', NULL, 900.00, 1000.00, 'ACTIVE', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `inventory`
--

CREATE TABLE `inventory` (
  `inventory_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 0,
  `reorder_level` int(11) NOT NULL DEFAULT 10,
  `last_updated` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `inventory`
--

INSERT INTO `inventory` (`product_id`, `quantity`, `reorder_level`) VALUES
(1, 19, 10),
(2, 20, 5),
(3, 20, 5),
(4, 7, 5),
(5, 3, 2),
(6, 6, 10),
(7, 20, 5),
(8, 10, 10),
(9, 0, 10),
(10, 12, 4);

-- --------------------------------------------------------

--
-- Table structure for table `sale`
--

CREATE TABLE `sale` (
  `sale_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(11) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `tax_amount` decimal(12,2) DEFAULT 0.00,
  `payment_method` enum('CASH','CARD','MOBILE_MONEY') DEFAULT 'CASH',
  `sale_date` timestamp DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_sale_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale`
--

INSERT INTO `sale` (`user_id`, `total_amount`, `tax_amount`, `payment_method`, `sale_date`) VALUES
(3, 590.00, 90.00, 'CASH', '2026-02-13 06:40:14'),
(3, 11800.00, 1800.00, 'CASH', '2026-02-13 07:06:02'),
(3, 17700.00, 2700.00, 'CASH', '2026-02-13 07:06:50'),
(3, 590.00, 90.00, 'CASH', '2026-02-16 12:22:34'),
(3, 590.00, 90.00, 'CARD', '2026-02-16 12:25:29'),
(3, 1770.00, 270.00, 'CARD', '2026-02-16 12:26:39'),
(3, 7670.00, 1170.00, 'CASH', '2026-02-16 12:58:11'),
(3, 21830.00, 3330.00, 'CASH', '2026-02-17 06:40:35'),
(3, 1416000.00, 216000.00, 'CASH', '2026-02-17 06:44:21'),
(3, 1437240.00, 219240.00, 'MOBILE_MONEY', '2026-02-17 09:26:44'),
(6, 590.00, 90.00, 'CASH', '2026-02-17 09:47:32'),
(3, 3540.00, 540.00, 'CASH', '2026-02-17 10:46:18');

-- --------------------------------------------------------

--
-- Table structure for table `sale_item`
--

CREATE TABLE `sale_item` (
  `sale_item_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  CONSTRAINT `fk_sale_item_sale` FOREIGN KEY (`sale_id`) REFERENCES `sale`(`sale_id`),
  CONSTRAINT `fk_sale_item_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_item`
--

INSERT INTO `sale_item` (`sale_id`, `product_id`, `quantity`, `selling_price`) VALUES
(1, 1, 1, 500.00),
(2, 2, 2, 5000.00),
(3, 2, 3, 5000.00),
(4, 1, 1, 500.00),
(5, 1, 1, 500.00),
(6, 1, 3, 500.00),
(7, 1, 1, 500.00),
(7, 2, 1, 5000.00),
(7, 3, 1, 1000.00),
(8, 1, 15, 500.00),
(8, 2, 2, 5000.00),
(8, 3, 1, 1000.00),
(9, 4, 1, 1200000.00),
(10, 1, 4, 500.00),
(10, 2, 3, 5000.00),
(10, 3, 1, 1000.00),
(10, 4, 1, 1200000.00),
(11, 1, 1, 500.00),
(12, 7, 2, 1000.00),
(12, 8, 2, 500.00);

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `emp_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(11) NOT NULL UNIQUE,
  `emp_name` varchar(100) NOT NULL,
  `emp_phone` varchar(20) DEFAULT NULL,
  `emp_email` varchar(100) DEFAULT NULL,
  `emp_salary` decimal(10,2) DEFAULT NULL,
  `role` varchar(50) NOT NULL,
  `shift` varchar(50) NOT NULL,
  `attendance` int(11) DEFAULT 0,
  `status` enum('ACTIVE', 'INACTIVE', 'ON_LEAVE') DEFAULT 'ACTIVE',
  `hire_date` date DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`user_id`, `emp_name`, `emp_phone`, `emp_email`, `emp_salary`, `role`, `shift`, `status`, `hire_date`) VALUES
(2, 'Amazing Manager', '+256701234567', 'amazing@smms.com', 2500000.00, 'MANAGER', 'MORNING', 'ACTIVE', '2026-01-09'),
(3, 'Law Cashier', '+256702345678', 'law@smms.com', 1500000.00, 'CASHIER', 'AFTERNOON', 'ACTIVE', '2026-01-10'),
(4, 'Mars Inventory', '+256703456789', 'mars@smms.com', 1500000.00, 'INVENTORY', 'EVENING', 'ACTIVE', '2026-02-13'),
(5, 'Desire Accountant', '+256704567890', 'desire@smms.com', 2000000.00, 'ACCOUNTANT', 'MORNING', 'ACTIVE', '2026-02-17'),
(6, 'Oli Cashier', '+256705678901', 'oli@smms.com', 1500000.00, 'CASHIER', 'AFTERNOON', 'ACTIVE', '2026-02-17');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `cust_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `id` varchar(50) NOT NULL UNIQUE,
  `name` varchar(100) NOT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `points` int(11) DEFAULT 0,
  `discount` int(11) DEFAULT 0,
  `purchase_history` longtext DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suppliers`
--

CREATE TABLE `suppliers` (
  `supplier_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `supplier_name` varchar(100) NOT NULL UNIQUE,
  `contact_person` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `status` enum('ACTIVE', 'INACTIVE') DEFAULT 'ACTIVE',
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `reset_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(11) NOT NULL,
  `otp` varchar(10) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `expires_at` timestamp NOT NULL,
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_password_resets_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `expense_id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `amount` decimal(12,2) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `note` text DEFAULT NULL,
  `expense_date` date NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_expenses_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `s_key` varchar(100) NOT NULL,
  `s_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`s_key`, `s_value`) VALUES
('RECEIPT_FOOTER', 'Thank you for your purchase.'),
('VAT_RATE', '0.18');

-- --------------------------------------------------------

--
-- Indexes for dumped tables
--

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `fk_users_role` (`role_id`),
  ADD KEY `fk_users_verified_by` (`verified_by`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `product`
--
ALTER TABLE `product`
  ADD UNIQUE KEY `barcode` (`barcode`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `inventory`
--
ALTER TABLE `inventory`
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `sale`
--
ALTER TABLE `sale`
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `sale_item`
--
ALTER TABLE `sale_item`
  ADD KEY `sale_id` (`sale_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD UNIQUE KEY `id` (`id`);

--
-- Indexes for table `suppliers`
--
ALTER TABLE `suppliers`
  ADD UNIQUE KEY `supplier_name` (`supplier_name`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`role_id`),
  ADD CONSTRAINT `fk_users_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `users`(`user_id`);

--
-- Constraints for table `product`
--
ALTER TABLE `product`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`category_id`);

--
-- Constraints for table `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inventory_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`product_id`);

--
-- Constraints for table `sale`
--
ALTER TABLE `sale`
  ADD CONSTRAINT `fk_sale_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`);

--
-- Constraints for table `sale_item`
--
ALTER TABLE `sale_item`
  ADD CONSTRAINT `fk_sale_item_sale` FOREIGN KEY (`sale_id`) REFERENCES `sale`(`sale_id`),
  ADD CONSTRAINT `fk_sale_item_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`product_id`);

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

--
-- Constraints for table `sale_item`
--
ALTER TABLE `sale_item`
  ADD CONSTRAINT `fk_sale_item_product` FOREIGN KEY (`product_id`) REFERENCES `product`(`product_id`),
  ADD CONSTRAINT `fk_sale_item_sale` FOREIGN KEY (`sale_id`) REFERENCES `sale`(`sale_id`);

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `fk_employees_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
