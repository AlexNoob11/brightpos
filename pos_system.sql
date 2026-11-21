-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql100.infinityfree.com
-- Generation Time: Nov 21, 2026 at 07:21 AM
-- Server version: 11.4.13-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_41608828_pos_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `emp_code` varchar(20) NOT NULL,
  `first_name` varchar(60) NOT NULL,
  `last_name` varchar(60) NOT NULL,
  `position` varchar(80) DEFAULT NULL,
  `department` varchar(80) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `hire_date` date DEFAULT NULL,
  `daily_rate` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `emp_code`, `first_name`, `last_name`, `position`, `department`, `email`, `phone`, `password`, `hire_date`, `daily_rate`, `status`, `created_at`) VALUES
(3, 'EMP-003', 'John', 'Doe', 'sdawdaw', 'awdawdwadaw', 'johndoe@gmail.com', '092921677921', '$2y$10$swzKfs/Nivm29j/1Kb.gl.XzDRD7mPxsJIw/L6WtOJG.QMjdbF/tS', '2026-11-17', '450.00', 'active', '2026-11-18 05:00:32');

-- --------------------------------------------------------

--
-- Table structure for table `payroll`
--

CREATE TABLE `payroll` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `period_start` date NOT NULL,
  `period_end` date NOT NULL,
  `days_worked` decimal(5,2) NOT NULL,
  `gross` decimal(12,2) NOT NULL,
  `deductions` decimal(12,2) DEFAULT 0.00,
  `net` decimal(12,2) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `sku` varchar(40) NOT NULL,
  `name` varchar(120) NOT NULL,
  `category` varchar(40) NOT NULL DEFAULT 'Kitchen Utensils',
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `sku`, `name`, `category`, `price`, `stock`, `image`, `active`) VALUES
(1, 'P001', 'Coffee', 'Kitchen Utensils', '60.00', 98, 'assets/products/43b1e4c017b9762c.jpg', 1),
(2, 'P002', 'Sandwich', 'Kitchen Utensils', '95.00', 50, 'assets/products/0e8378d9a8c9b274.jpg', 1),
(3, 'P003', 'Bottled Water', 'Kitchen Utensils', '25.00', 196, 'assets/products/6a849052e0c02896.jpg', 1),
(4, 'P004', 'Pastry', 'Kitchen Utensils', '45.00', 78, 'assets/products/bd431e9de04fdd85.jpg', 1),
(5, 'P005', 'Scentswatch Perfume', 'Perfumes', '499.00', 19, 'assets/products/8ac47cfb8b070f4f.webp', 1),
(6, 'P0053', 'PREMIUM OIL-BASED PERFUME FOR WOMEN &MEN BY FRAGRANCELAB', 'Perfumes', '235.00', 10, 'assets/products/25cc1245bc81e4df.webp', 1),
(7, 'P0054', 'Overdose MNL', 'Perfumes', '1200.00', 17, 'assets/products/42e036f9498dbb39.jpg', 1),
(8, 'P0055', 'Symmetry Lab', 'Perfumes', '1285.00', 20, 'assets/products/757100a87e9ebd3d.jpg', 1),
(9, 'P0056', 'Cotidiano', 'Perfumes', '680.00', 23, 'assets/products/72e81f058030b370.jpg', 1),
(10, 'P0057', 'Florence Perfume', 'Perfumes', '165.00', 6, 'assets/products/a1560d1bfbdcb747.jpg', 1),
(11, 'P0058', 'Enzo Scents', 'Perfumes', '120.00', 19, 'assets/products/0de0d5d46d7f6826.jpg', 1),
(12, 'P0059', 'Elyxr Fragrance', 'Perfumes', '560.00', 20, 'assets/products/56baee3e574c42f4.jpg', 1),
(13, 'P00510', 'Imahenacion Scents', 'Perfumes', '1240.00', 8, 'assets/products/5bedd04bf2265886.jpg', 1),
(14, 'P00511', 'The Fragrance Bar 50ml', 'Perfumes', '364.00', 20, 'assets/products/b4528874472ca9ca.jpg', 1),
(15, 'P00512', 'Armaf Club de Nuit Intense Man (CDNIM)', 'Perfumes', '2955.00', 19, 'assets/products/a7e29544ced853f0.jpg', 1),
(16, 'P00513', 'Afnan 9PM', 'Perfumes', '3490.00', 25, 'assets/products/5df7deea18ce41b0.webp', 1),
(17, 'P00514', 'Lattafa Asad', 'Perfumes', '2620.00', 10, 'assets/products/0e22e9ce3032f4b1.jpg', 1),
(18, 'P00515', 'Lattafa Khamrah', 'Perfumes', '3474.00', 10, 'assets/products/d6ad1aa655279d49.jpg', 1),
(19, 'P00516', 'Penshoppe Denim Love (EDT)', 'Perfumes', '442.72', 21, 'assets/products/232eb58be42de3f1.webp', 1),
(20, 'P00517', 'Scentsmith Perfumery', 'Perfumes', '98.50', 21, 'assets/products/c9499ef34049c101.jpg', 1),
(21, 'P0060', 'Legazy Street PH | Sukbit Convertible Crossbody', 'Local Bag Products', '995.00', 15, 'assets/products/d4a338bd8ce053c2.webp', 1),
(22, 'P0061', 'Mariqueño PH | Lorenzo Laptop Bag', 'Local Bag Products', '1450.00', 15, 'assets/products/efd550030f9ed17c.jpg', 1),
(23, 'P0062', 'Bayonciaga | Banig John Tote', 'Local Bag Products', '1200.00', 15, 'assets/products/eeef2bad853834f2.webp', 1),
(24, 'P0063', 'Eve and Adam | Ava Mini Shoulder Bag', 'Local Bag Products', '1850.00', 14, 'assets/products/9dca68863559f96f.jpg', 1),
(25, 'P0066', 'Loire PH | Love Letter Canvas Hand Bag', 'Local Bag Products', '670.00', 10, 'assets/products/a339a77f3c2f3c6e.jpg', 1),
(26, 'P0067', 'New Earth PH | SLING Washable Paper Bag', 'Local Bag Products', '450.00', 20, 'assets/products/bdc1befb85fd4567.jpg', 1),
(27, 'P0068', 'Rags2Riches (R2R) | Buslo Line / Wonton Charm', 'Local Bag Products', '690.00', 15, 'assets/products/5022777b5550e755.jpg', 1),
(29, 'P0069', 'Kultura Filipino | Embroidered Souvenir Canvas Totes', 'Local Bag Products', '299.00', 15, 'assets/products/d13f6611e6c6add6.webp', 1),
(30, 'P0070', 'Viajecito | Splashkit™ Crossbody', 'Local Bag Products', '2850.00', 9, 'assets/products/c9e201ed1a00d052.jpg', 1),
(31, 'P0080', 'World Balance | Easy Soft (Kyoto / Tokyo)', 'Shoes', '799.00', 20, 'assets/products/7c01bee32c3b439e.jpg', 1),
(33, 'P0082', 'One Up by World Balance | Kelley / Bassey Sneakers', 'Shoes', '999.00', 15, 'assets/products/07d62e641d63377e.jpg', 1),
(35, 'P0088', 'CLN | Bryce / Ilya Lace-Up Sneakers', 'Shoes', '999.00', 14, 'assets/products/184c6c109ffc217d.jpg', 1),
(36, 'P0090', 'Call It Spring | Mahalo Low-Top Sneakers', 'Shoes', '799.00', 15, 'assets/products/3f5418c174e5bc50.webp', 1),
(37, 'P0091', 'Doll Me Up Shoes | Simply Black Flats / Wedges', 'Shoes', '305.00', 15, 'assets/products/1fead8ae4b52ed0b.jpg', 1),
(38, 'P0092', 'Mishka Shoes Philippines | Casual Slip-ons', 'Shoes', '465.00', 10, 'assets/products/797115f38780b867.jpg', 1),
(39, 'P0093', 'Parisian (SM Department Store) | Everyday Flat Sandals & Pumps', 'Shoes', '399.00', 14, 'assets/products/81751d535d84d62b.jpg', 1),
(40, 'P0094', 'Rusty Lopez | Men\'s & Women\'s Casual Loafers', 'Shoes', '999.00', 10, 'assets/products/6ba3c74ebaee1ba7.webp', 1),
(41, 'P0099', 'Gibi | Classic Leather School Shoes', 'Shoes', '2999.00', 10, 'assets/products/258795323a20f0b7.jpg', 1),
(42, 'P00100', 'urator | Men\'s Lifestyle Athleisure Shoes', 'Shoes', '1299.00', 22, 'assets/products/294912b9a4140cfd.jpg', 1),
(43, 'P00101', 'Pash Footwear | Locally Made Canvas Sneakers', 'Shoes', '699.00', 15, 'assets/products/57061739544579f0.jpg', 1),
(44, 'P00102', 'Milagros Shoes | Marikina Handmade Sandals', 'Shoes', '450.00', 10, 'assets/products/c1aea5ba3f9db5bd.jpg', 1),
(45, 'P00104', 'Сан and Sail | Canvas Slip-Ons', 'Shoes', '299.00', 18, 'assets/products/24ff7bc7465f3794.jpg', 1),
(46, 'P00105', 'Yosi Samra (Sales / Outlet) | Foldable Flats', 'Shoes', '1500.00', 10, 'assets/products/7922dc3e171e7f0c.jpg', 1),
(47, 'P00010', 'Philips Essential LED Bulb (9W, Cool Daylight)', 'Lights', '150.00', 40, 'assets/products/a37471736ca014a7.jpg', 1),
(48, 'P00011', 'Generic Ultra-Thin LED Recessed Pin Lights (3W – 15W)', 'Lights', '50.00', 50, 'assets/products/bec59a77613d782f.jpg', 1),
(49, 'P000102', 'Foldable Fan Blade LED Bulb (28W – 75W)', 'Lights', '75.00', 20, 'assets/products/47f69a8a8bcd7f2b.jpg', 1),
(50, 'P000103', 'RGB Bluetooth / App-Controlled LED Strip Lights (5M – 10M)', 'Lights', '145.00', 20, 'assets/products/c659e5a72fec50df.jpg', 1),
(51, 'P000104', 'Waterproof 220V LED Cove / Rope Lights', 'Lights', '250.00', 20, 'assets/products/9251000db33fe386.jpg', 1),
(52, 'P000105', 'Omni LED Bulb (7W – 14W)', 'Lights', '90.00', 20, 'assets/products/840659b2421122ad.jpg', 1),
(53, 'P000106', 'Akari LED Bulb Series', 'Lights', '170.00', 20, 'assets/products/f14f0c8124d163de.jpg', 1),
(55, 'P000107', 'Alphalux T5 LED Batten (1ft – 4ft)', 'Lights', '290.00', 20, 'assets/products/12a8dd19d0629ac1.jpg', 1),
(56, 'P00109', 'UFO LED High Bay / Ceiling Bulb', 'Lights', '160.00', 20, 'assets/products/52a00ee6cea5e789.jpg', 1),
(57, 'P00110', 'USB-Powered Backlight LED Strips (1M – 3M)', 'Lights', '380.00', 20, 'assets/products/204997dd46215cc5.jpg', 1),
(58, 'P00111', 'Solar-Powered Outdoor Fairy / String Lights (7M – 32M)', 'Lights', '199.00', 19, 'assets/products/eea5615a2fde67f6.jpg', 1),
(59, 'P00112', 'Minimalist Tri-Color Surface-Mounted Ceiling Lamp', 'Lights', '260.00', 15, 'assets/products/8a5e83bd2b71ce41.jpg', 1),
(60, 'P00113', 'Rechargeable Motion Sensor Cabinet Lights', 'Lights', '520.00', 10, 'assets/products/f0164503cf86550f.jpg', 1),
(61, 'P00114', 'Firework-Effect Smart LED Strip Lights', 'Lights', '299.00', 15, 'assets/products/e61ee8266bf37cf9.jpg', 1),
(62, 'P00115', 'Philips LEDBright Bulb (15W)', 'Lights', '320.00', 10, 'assets/products/f6daad3c44fb3027.jpg', 1),
(63, 'P00120', 'Silicone Spatula (Rubber Spatula)', 'Kitchen Utensils', '90.00', 50, 'assets/products/02a43f293f584927.jpg', 1),
(64, 'P00121', 'Stainless Steel Tongs', 'Kitchen Utensils', '128.00', 40, 'assets/products/f802e083bbd5d354.webp', 1),
(65, 'P00123', 'Chef\'s Knife (8-inch)', 'Kitchen Utensils', '350.00', 22, 'assets/products/6956040b0489d415.jpg', 1),
(66, 'P00124', 'Wooden Cooking Spoon / Turner', 'Kitchen Utensils', '70.00', 18, 'assets/products/62d28316ee728070.jpg', 1),
(67, 'P00125', 'tainless Steel Whisk', 'Kitchen Utensils', '239.00', 32, 'assets/products/7f4cef69815e60ac.jpg', 1),
(68, 'P00126', 'Stainless Steel Fine-Mesh Strainer', 'Kitchen Utensils', '150.00', 20, 'assets/products/2dfeb346da5a377f.jpg', 1),
(69, 'P00127', 'Multi-Purpose Kitchen Shears (Scissors)', 'Kitchen Utensils', '150.00', 20, 'assets/products/019cd93fcc0ddece.jpg', 1),
(70, 'P00128', 'Stainless Steel Peeler (Y-Peeler or Straight)', 'Kitchen Utensils', '140.00', 20, 'assets/products/1d3023c64bb16c7e.webp', 1),
(71, 'P00129', 'Plastic or Bamboo Cutting Boards', 'Kitchen Utensils', '169.00', 20, 'assets/products/4d8940cce5fb7d6e.jpg', 1),
(72, 'P00130', 'Can Opener', 'Kitchen Utensils', '160.00', 18, 'assets/products/ee61c1c3329da730.jpg', 1),
(73, 'P00131', 'Stainless Steel Ladle (Spoonula / Soup Ladle)', 'Kitchen Utensils', '150.00', 11, 'assets/products/5239a0aa53219f8b.webp', 1),
(74, 'P00132', 'Slotted Turner / Spatula', 'Kitchen Utensils', '150.00', 20, 'assets/products/723a26d5f2b69bbe.webp', 1),
(76, 'P00140', 'Box Grater', 'Kitchen Utensils', '220.00', 20, 'assets/products/075f6b3519eaee3a.webp', 1),
(77, 'P00141', 'Liquid Measuring Cups & Dry Measuring Spoons Set', 'Kitchen Utensils', '180.00', 20, 'assets/products/01c04d86a7be043c.jpg', 1),
(78, 'P00150', 'Meat Mallet / Pounder', 'Kitchen Utensils', '230.00', 20, 'assets/products/a5a6ce9bc025fbdb.jpg', 1),
(79, 'P00152', 'Potato Masher', 'Kitchen Utensils', '150.00', 20, 'assets/products/553eda8d2b5d660c.jpg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `sales`
--

CREATE TABLE `sales` (
  `id` int(11) NOT NULL,
  `receipt_no` varchar(30) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount_type` varchar(20) NOT NULL DEFAULT 'none',
  `discount_amt` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total` decimal(12,2) NOT NULL,
  `cash` decimal(12,2) NOT NULL,
  `change_amt` decimal(12,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sales`
--

INSERT INTO `sales` (`id`, `receipt_no`, `user_id`, `employee_id`, `subtotal`, `discount_type`, `discount_amt`, `total`, `cash`, `change_amt`, `created_at`) VALUES
(2, 'RCP-20261119-073833-620', NULL, 3, '350.00', 'none', '0.00', '392.00', '500.00', '108.00', '2026-11-18 23:38:33'),
(3, 'RCP-20261119-074239-489', NULL, 3, '999.00', 'none', '0.00', '1118.88', '2000.00', '881.12', '2026-11-18 23:42:39'),
(5, 'RCP-20261119-082107-950', NULL, 3, '25.00', 'none', '0.00', '28.00', '50.00', '22.00', '2026-11-19 00:21:07'),
(6, 'RCP-20261119-082216-983', NULL, 3, '60.00', 'none', '0.00', '67.20', '500.00', '432.80', '2026-11-19 00:22:16'),
(7, 'RCP-20261119-045500-224', NULL, 3, '369.00', 'none', '0.00', '413.28', '500.00', '86.72', '2026-11-19 12:55:00'),
(8, 'RCP-20261120-004158-664', NULL, 3, '720.00', 'none', '0.00', '806.40', '1000.00', '193.60', '2026-11-20 08:41:58'),
(9, 'RCP-20261120-152116-214', NULL, 3, '70.00', 'none', '0.00', '78.40', '100.00', '21.60', '2026-11-20 07:21:16');

-- --------------------------------------------------------

--
-- Table structure for table `sale_items`
--

CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL,
  `sale_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `name` varchar(120) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `subtotal` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sale_items`
--

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `name`, `price`, `qty`, `subtotal`) VALUES
(1, 2, 65, 'Chef\'s Knife (8-inch)', '350.00', 1, '350.00'),
(2, 3, 35, 'CLN | Bryce / Ilya Lace-Up Sneakers', '999.00', 1, '999.00'),
(5, 5, 3, 'Bottled Water', '25.00', 1, '25.00'),
(6, 6, 1, 'Coffee', '60.00', 1, '60.00'),
(7, 7, 45, 'Сан and Sail | Canvas Slip-Ons', '299.00', 1, '299.00'),
(8, 7, 66, 'Wooden Cooking Spoon / Turner', '70.00', 1, '70.00'),
(9, 8, 1, 'Coffee', '60.00', 1, '60.00'),
(10, 8, 3, 'Bottled Water', '25.00', 1, '25.00'),
(11, 8, 10, 'Florence Perfume', '165.00', 1, '165.00'),
(12, 8, 11, 'Enzo Scents', '120.00', 1, '120.00'),
(13, 8, 65, 'Chef\'s Knife (8-inch)', '350.00', 1, '350.00'),
(14, 9, 66, 'Wooden Cooking Spoon / Turner', '70.00', 1, '70.00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('admin','hr','cashier') NOT NULL DEFAULT 'cashier',
  `status` enum('active','disabled') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `role`, `status`, `created_at`) VALUES
(1, 'admin', '$2y$10$pavtpPYNsHEkJInPxJVmMuAP39I6sQd2iKd6Iu9mcNJ8ZJrNVqOOW', 'System Administrator', 'admin', 'active', '2026-11-18 04:16:39');

-- --------------------------------------------------------

--
-- Table structure for table `user_logs`
--

CREATE TABLE `user_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_type` enum('user','employee') NOT NULL DEFAULT 'user',
  `user_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `role` varchar(40) NOT NULL,
  `action` varchar(80) NOT NULL,
  `details` text DEFAULT NULL,
  `page_url` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_logs`
--

INSERT INTO `user_logs` (`id`, `actor_type`, `user_id`, `employee_id`, `username`, `full_name`, `role`, `action`, `details`, `page_url`, `ip_address`, `user_agent`, `created_at`) VALUES
(38, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened dashboard.php', '/dashboard.php', '120.28.244.169', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:01:35'),
(39, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened user_logs.php', '/user_logs.php', '120.28.244.169', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-20 16:01:40'),
(40, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened dashboard.php', '/dashboard.php', '103.109.184.5', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 07:05:07'),
(41, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened user_logs.php', '/user_logs.php', '103.109.184.5', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 07:05:12'),
(42, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened dashboard.php', '/dashboard.php', '103.109.184.5', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 08:43:15'),
(43, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened user_logs.php', '/user_logs.php', '103.109.184.5', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 08:43:17'),
(44, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened products.php', '/products.php?i=1', '103.109.184.5', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:22:53'),
(45, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened user_logs.php', '/user_logs.php', '103.109.184.5', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:34:25'),
(46, 'user', 1, NULL, 'admin', 'System Administrator', 'admin', 'page_view', 'Opened dashboard.php', '/dashboard.php', '103.109.184.5', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', '2026-11-21 11:45:10');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `emp_code` (`emp_code`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `payroll`
--
ALTER TABLE `payroll`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`);

--
-- Indexes for table `sales`
--
ALTER TABLE `sales`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_no` (`receipt_no`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `fk_sales_emp` (`employee_id`);

--
-- Indexes for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sale_id` (`sale_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_logs_user` (`user_id`),
  ADD KEY `idx_user_logs_emp` (`employee_id`),
  ADD KEY `idx_user_logs_created` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payroll`
--
ALTER TABLE `payroll`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=80;

--
-- AUTO_INCREMENT for table `sales`
--
ALTER TABLE `sales`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `sale_items`
--
ALTER TABLE `sale_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `user_logs`
--
ALTER TABLE `user_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `payroll`
--
ALTER TABLE `payroll`
  ADD CONSTRAINT `payroll_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`);

--
-- Constraints for table `sales`
--
ALTER TABLE `sales`
  ADD CONSTRAINT `fk_sales_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `sales_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `sale_items`
--
ALTER TABLE `sale_items`
  ADD CONSTRAINT `sale_items_ibfk_1` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_logs`
--
ALTER TABLE `user_logs`
  ADD CONSTRAINT `fk_user_logs_emp` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_user_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
