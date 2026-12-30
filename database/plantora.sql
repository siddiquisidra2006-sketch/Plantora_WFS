-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 30, 2026 at 08:56 AM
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
-- Database: `plantora`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_mast`
--

CREATE TABLE `admin_mast` (
  `admin_id` int(5) NOT NULL,
  `admin_name` varchar(50) NOT NULL,
  `username` varchar(30) NOT NULL,
  `password` varchar(255) NOT NULL,
  `mobile` varchar(10) NOT NULL,
  `email` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_mast`
--

INSERT INTO `admin_mast` (`admin_id`, `admin_name`, `username`, `password`, `mobile`, `email`) VALUES
(1001, 'Rutvi Patel', 'Sidra', 'abcd12', '1234567890', ''),
(1002, 'Sidra Siddiqui', 'sidra@gmail.com', '$2y$10$iuyHpv1cSaUUrNaYg3i4ne9mNQJkIlwFxhtycNLawcyTQWPynZ.Ki', '9978018265', 'sidra@gmail.com'),
(1003, 'Sidra Siddiqui', 'sidra2006@gmail.com', '$2y$10$ZTTyShCTtgw0sX.nHF7GFOKVo2zkWWwufQopqarVOomxvD5tE7xTC', '5454545454', 'sidra2006@gmail.com');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `image`, `status`, `created_at`) VALUES
(1, 'Plants', 'Indoor, outdoor and flowering plants', 'category_1788785926_f3e945b6d4.jpg', 1, '2026-09-07 11:24:38'),
(2, 'Pots & Planters', 'Decorative and regular pots and planters', 'category_1788785996_a4c5a5431c.jpg', 1, '2026-09-07 11:24:38'),
(3, 'Soils', 'Potting soil, garden soil and growing media', 'category_1788786103_63453da42f.jpg', 1, '2026-09-07 11:24:38'),
(4, 'Fertilizers', 'Organic and chemical fertilizers', 'category_1788786115_8f10125ab5.jpg', 1, '2026-09-07 11:24:38'),
(5, 'Seeds', 'Flower, vegetable and herb seeds', 'category_1788786130_c419999135.jpg', 1, '2026-09-07 11:24:38'),
(6, 'Garden Tools', 'Tools and equipment for gardening', 'category_1788786143_ffe9d76fcd.jpg', 1, '2026-09-07 11:24:38'),
(7, 'Watering', 'Watering cans, sprayers and irrigation items', 'category_1788786184_ab0e722810.jpg', 1, '2026-09-07 11:24:38'),
(8, 'Pest Control', 'Products for plant pest and disease control', 'category_1788786570_def7ad9118.jpg', 1, '2026-09-07 11:24:38'),
(9, 'Gardening Decor', 'Decorative items for gardens and plants', 'category_1788786619_d1376771bd.jpg', 1, '2026-09-07 11:24:38'),
(10, 'Indoor Plants', 'Plants suitable for indoor spaces', 'category_1788786984_24490c651d.jpg', 1, '2026-09-07 12:01:41');

-- --------------------------------------------------------

--
-- Table structure for table `customer_mast`
--

CREATE TABLE `customer_mast` (
  `customer_id` int(5) NOT NULL,
  `customer_name` varchar(50) NOT NULL,
  `address` varchar(100) NOT NULL,
  `city` varchar(30) NOT NULL,
  `pincode` int(6) NOT NULL,
  `mobile` int(10) NOT NULL,
  `email` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_mast`
--

INSERT INTO `customer_mast` (`customer_id`, `customer_name`, `address`, `city`, `pincode`, `mobile`, `email`, `password`) VALUES
(1, 'rutvi patel', '', '', 0, 987654321, 'rutvi@gmail.com', '$2y$10$pW0gYsLe.N2QAiDQpkEjC.DWxOpV6oc.0TSh8bGu.MV.7OLc1jJYO');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `invoice_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `invoice_number` varchar(50) NOT NULL,
  `invoice_status` varchar(30) NOT NULL DEFAULT 'Generated',
  `invoice_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`invoice_id`, `order_id`, `invoice_number`, `invoice_status`, `invoice_date`, `updated_at`) VALUES
(6, 2, 'INV-2026-000002', 'Generated', '2026-09-07 14:26:34', '2026-09-07 14:26:34'),
(8, 3, 'INV-2026-000003', 'Generated', '2026-09-09 22:23:12', '2026-09-09 22:23:12'),
(9, 1, 'INV-2026-000001', 'Generated', '2026-09-09 22:25:23', '2026-09-09 22:25:23'),
(10, 4, 'INV-2026-000004', 'Generated', '2026-09-16 15:24:35', '2026-09-16 15:24:35'),
(11, 5, 'INV-2026-000005', 'Generated', '2026-09-16 15:24:35', '2026-09-16 15:24:35'),
(12, 6, 'INV-2026-000006', 'Generated', '2026-09-16 15:24:35', '2026-09-16 15:24:35'),
(13, 7, 'INV-2026-000007', 'Generated', '2026-12-07 06:03:39', '2026-12-07 06:03:39');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `customer_email` varchar(150) NOT NULL,
  `customer_phone` varchar(15) NOT NULL,
  `delivery_address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `pincode` varchar(10) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` varchar(30) NOT NULL DEFAULT 'Pending',
  `order_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `customer_name`, `customer_email`, `customer_phone`, `delivery_address`, `city`, `state`, `pincode`, `total_amount`, `order_status`, `order_date`) VALUES
(1, NULL, 'Nitiksha Patel', 'nitikshap08@gmail.com', '8989564433', 'valsad', 'valsad', 'gujarat', '396001', 329.00, 'Confirmed', '2026-09-03 12:15:35'),
(2, 2, 'Nitiksha Patel', 'nitikshap08@gmail.com', '8989564433', 'valsad', 'valsad', 'gujarat', '396001', 119.00, 'Confirmed', '2026-09-03 13:30:05'),
(3, 11, 'rutvi patel', 'rutvi@gmail.com', '0987654321', 'abc', 'valsad', 'gujarat', '396001', 649.00, 'Confirmed', '2026-09-09 03:58:39'),
(4, 11, 'rutvi patel', 'rutvi@gmail.com', '0987654321', 'abc', 'valsad', 'gujarat', '396001', 649.00, 'Pending', '2026-09-09 23:06:28'),
(5, 11, 'rutvi patel', 'rutvi@gmail.com', '0987654321', 'abc', 'valsad', 'gujarat', '396001', 649.00, 'Confirmed', '2026-09-10 06:01:05'),
(6, 11, 'rutvi patel', 'rutvi@gmail.com', '0987654321', 'abc', 'valsad', 'gujarat', '396001', 799.00, 'Confirmed', '2026-09-11 10:59:45'),
(7, 11, 'rutvi patel', 'rutvi@gmail.com', '0987654321', 'abc', 'valsad', 'Gujarat', '396001', 649.00, 'Pending', '2026-12-07 05:59:00');

-- --------------------------------------------------------

--
-- Table structure for table `order_details`
--

CREATE TABLE `order_details` (
  `order_detail_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_details`
--

INSERT INTO `order_details` (`order_detail_id`, `order_id`, `product_id`, `product_name`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 47, 'Organic Growth Fertilizer', 1, 329.00, 329.00),
(2, 2, 34, 'Jasmine Seeds', 1, 119.00, 119.00),
(3, 3, 15, 'Alocasia Polly (Alocasia Amazonica)', 1, 649.00, 649.00),
(4, 4, 15, 'Alocasia Polly (Alocasia Amazonica)', 1, 649.00, 649.00),
(5, 5, 15, 'Alocasia Polly (Alocasia Amazonica)', 1, 649.00, 649.00),
(6, 6, 13, 'Phalaenopsis Orchid (Moth Orchid)', 1, 799.00, 799.00),
(7, 7, 15, 'Alocasia Polly (Alocasia Amazonica)', 1, 649.00, 649.00);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `payment_status` varchar(30) NOT NULL DEFAULT 'Pending',
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `order_id`, `payment_method`, `payment_amount`, `payment_status`, `transaction_id`, `payment_date`) VALUES
(1, 1, 'Cash on Delivery', 329.00, 'Paid', 'TXN1788437769', '2026-09-03 12:16:09'),
(2, 1, 'Cash on Delivery', 329.00, 'Pending', NULL, '2026-09-03 12:24:04'),
(3, 1, 'UPI', 329.00, 'Paid', 'TXN1788438262', '2026-09-03 12:24:22'),
(4, 1, 'Debit/Credit Card', 329.00, 'Paid', 'TXN1788438273', '2026-09-03 12:24:33'),
(5, 1, 'Cash on Delivery', 329.00, 'Pending', NULL, '2026-09-03 12:24:44'),
(6, 1, 'Cash on Delivery', 329.00, 'Pending', '', '2026-09-03 12:26:42'),
(7, 2, 'UPI', 119.00, 'Paid', 'TXN1788442213', '2026-09-03 13:30:13'),
(8, 2, 'Cash on Delivery', 119.00, 'Pending', '', '2026-09-03 13:30:36'),
(9, 3, 'Cash on Delivery', 649.00, 'Pending', '', '2026-09-09 03:59:26'),
(10, 5, 'Cash on Delivery', 649.00, 'Pending', '', '2026-09-10 06:01:32'),
(11, 5, 'UPI', 649.00, 'Paid', 'TXN1789020096', '2026-09-10 06:01:36'),
(12, 6, 'Cash on Delivery', 799.00, 'Pending', '', '2026-09-11 11:00:03');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int(11) NOT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `product_name` varchar(150) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` varchar(50) DEFAULT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `supplier_id`, `product_name`, `category`, `description`, `price`, `quantity`, `stock`, `image`, `status`, `created_at`) VALUES
(1, 3, 'Monstera Deliciosa (Swiss Cheese Plant)', 'Plants', 'A beautiful tropical indoor plant with large green leaves featuring natural splits and holes. Perfect for adding a fresh and stylish look to homes and offices.', 499.00, NULL, 20, 'p1.jpg', 'Active', '2026-09-02 13:50:44'),
(2, 3, 'Ceramic Plant Pot', 'Pots', 'A stylish ceramic plant pot with a smooth finish, perfect for indoor plants, home decoration and office spaces.', 399.00, '20', 20, 'pot1.jpg', 'Active', '2026-09-02 13:50:44'),
(4, 3, 'Osmocote / Controlled-Release Granules', 'Fertilizers', 'Controlled-release fertilizer granules that gradually provide nutrients to plants for healthy and sustained growth.', 499.00, NULL, 20, 'f1.jpg', 'Active', '2026-09-02 13:50:44'),
(5, 3, 'Snake Plant (Sansevieria Trifasciata)', 'Plants', 'A hardy and low-maintenance indoor plant with tall attractive leaves. It is suitable for beginners and can tolerate low-light conditions.', 399.00, NULL, 25, 'p2.jpg', 'Active', '2026-09-02 15:02:46'),
(6, 3, 'Chinese Money Plant (Pilea Peperomioides)', 'Plants', 'A compact indoor plant with beautiful round coin-shaped leaves. Ideal for desks, shelves and small indoor spaces.', 349.00, NULL, 18, 'p3.jpg', 'Active', '2026-09-02 15:02:46'),
(7, 3, 'ZZ Plant (Zamioculcas Zamiifolia)', 'Plants', 'An elegant and durable indoor plant with glossy green leaves. It requires minimal maintenance and is suitable for homes and offices.', 449.00, NULL, 22, 'p4.jpg', 'Active', '2026-09-02 15:02:46'),
(8, 3, 'Fiddle Leaf Fig (Ficus Lyrata)', 'Plants', 'A popular decorative indoor plant with large violin-shaped green leaves. It creates a beautiful tropical appearance indoors.', 699.00, NULL, 12, 'p5.jpg', 'Active', '2026-09-02 15:02:46'),
(9, 3, 'Golden Pothos (Epipremnum Aureum)', 'Plants', 'A fast-growing trailing plant with attractive green and golden leaves. Perfect for hanging baskets, shelves and indoor corners.', 299.00, NULL, 30, 'p6.jpg', 'Active', '2026-09-02 15:02:46'),
(10, 3, 'Calathea Orbifolia', 'Plants', 'A stunning tropical indoor plant with large rounded leaves and beautiful silver-green stripes. Excellent for indoor decoration.', 599.00, NULL, 15, 'p7.jpg', 'Active', '2026-09-02 15:02:46'),
(11, 3, 'Spider Plant (Chlorophytum Comosum)', 'Plants', 'An easy-care indoor plant with long arching leaves and small baby plants. Perfect for hanging baskets and home decoration.', 299.00, NULL, 28, 'p8.jpg', 'Active', '2026-09-02 15:02:46'),
(12, 3, 'Anthurium (Anthurium Andraeanum)', 'Plants', 'A beautiful flowering indoor plant with glossy leaves and attractive heart-shaped flowers. Perfect for adding colour and elegance indoors.', 549.00, NULL, 16, 'p9.jpg', 'Active', '2026-09-02 15:02:46'),
(13, 3, 'Phalaenopsis Orchid (Moth Orchid)', 'Plants', 'A graceful flowering orchid with elegant blooms that brighten homes and indoor spaces. An excellent decorative plant and gift.', 799.00, NULL, 9, 'p10.jpg', 'Active', '2026-09-02 15:04:12'),
(14, 3, 'Calathea / Stromanthe (Prayer Plant)', 'Plants', 'A decorative tropical plant with colourful patterned foliage. It adds a vibrant and natural appearance to indoor spaces.', 499.00, NULL, 14, 'p11.jpg', 'Active', '2026-09-02 15:04:12'),
(15, 3, 'Alocasia Polly (Alocasia Amazonica)', 'Plants', 'A striking ornamental indoor plant with arrow-shaped dark green leaves and prominent light veins. Perfect for plant lovers.', 649.00, NULL, 8, 'p12.jpg', 'Active', '2026-09-02 15:04:12'),
(16, 3, 'Ceramic White Pot', 'Pots', 'A simple and elegant white ceramic pot that complements a wide range of indoor plants and modern interiors.', 349.00, '20', 25, 'pot2.jpg', 'Active', '2026-09-02 15:06:28'),
(17, 3, 'Terracotta Pot', 'Pots', 'A traditional terracotta pot suitable for growing plants and maintaining a natural, earthy appearance in your garden.', 199.00, '20', 30, 'pot3.jpg', 'Active', '2026-09-02 15:06:28'),
(18, 3, 'Hanging Plant Pot', 'Pots', 'A decorative hanging plant pot ideal for balconies, windows and indoor spaces. Perfect for trailing and hanging plants.', 299.00, '20', 18, 'pot4.jpg', 'Active', '2026-09-02 15:06:28'),
(19, 3, 'Decorative Planter', 'Pots', 'A beautiful decorative planter designed to add an attractive touch to your plants and home interiors.', 449.00, '20', 15, 'pot5.jpg', 'Active', '2026-09-02 15:06:28'),
(20, 3, 'Round Plastic Pot', 'Pots', 'A lightweight and durable round plastic pot suitable for everyday gardening and growing a variety of plants.', 149.00, '20', 40, 'pot6.jpg', 'Active', '2026-09-02 15:06:28'),
(21, 3, 'Self Watering Pot', 'Pots', 'A convenient self-watering pot designed to provide plants with a steady water supply while reducing frequent watering.', 499.00, '20', 20, 'pot7.jpg', 'Active', '2026-09-02 15:06:28'),
(22, 3, 'Marble Finish Pot', 'Pots', 'A premium-looking planter with a marble finish that brings a modern and elegant appearance to indoor and outdoor spaces.', 549.00, '20', 12, 'pot8.jpg', 'Active', '2026-09-02 15:06:28'),
(23, 3, 'Mini Table Pot', 'Pots', 'A compact plant pot perfect for small plants, succulents and desks, shelves or small tables.', 179.00, '20', 30, 'pot9.jpg', 'Active', '2026-09-02 15:06:28'),
(24, 3, 'Square Garden Pot', 'Pots', 'A sturdy square-shaped garden pot suitable for growing ornamental plants, herbs and small garden plants.', 299.00, '20', 22, 'pot10.jpg', 'Active', '2026-09-02 15:06:28'),
(25, 3, 'Colorful Plant Pot', 'Pots', 'A colourful and attractive plant pot designed to add brightness and personality to your home, balcony or garden.', 249.00, '20', 25, 'pot11.jpg', 'Active', '2026-09-02 15:06:28'),
(26, 3, 'Large Garden Planter', 'Pots', 'A large and spacious planter suitable for bigger plants and outdoor gardening. Ideal for balconies, patios and gardens.', 699.00, '20', 10, 'pot12.jpg', 'Active', '2026-09-02 15:06:28'),
(38, 3, 'Vermicompost (Worm Castings)', 'Fertilizers', 'Natural organic fertilizer made from worm castings that improves soil fertility and supports healthy plant growth.', 249.00, NULL, 30, 'f2.jpg', 'Active', '2026-09-02 15:06:28'),
(39, 3, 'Seaweed / Kelp Extract', 'Fertilizers', 'Seaweed-based plant fertilizer that supports root development, plant growth and overall plant health.', 299.00, NULL, 25, 'f3.jpg', 'Active', '2026-09-02 15:06:28'),
(40, 3, 'Balanced Water-Soluble NPK', 'Fertilizers', 'Balanced water-soluble NPK fertilizer providing essential nutrients for strong roots, healthy foliage and plant growth.', 349.00, NULL, 25, 'f4.jpg', 'Active', '2026-09-02 15:06:28'),
(41, 3, 'Bone Meal', 'Fertilizers', 'Organic bone meal fertilizer rich in phosphorus and calcium, supporting strong root development and flowering.', 229.00, NULL, 30, 'f5.jpg', 'Active', '2026-09-02 15:06:28'),
(42, 3, 'Fish Amino Acid', 'Fertilizers', 'Organic fish-based fertilizer containing nutrients that support vigorous plant growth and healthy foliage.', 299.00, NULL, 20, 'f6.jpg', 'Active', '2026-09-02 15:06:28'),
(43, 3, 'Neem Cake', 'Fertilizers', 'Natural neem-based organic fertilizer that enriches soil and supports healthy plant growth.', 199.00, NULL, 35, 'f7.jpg', 'Active', '2026-09-02 15:06:28'),
(44, 3, 'Epsom Salt (Magnesium Sulfate)', 'Fertilizers', 'Magnesium sulfate fertilizer that provides magnesium and sulfur to support healthy leaves and plant development.', 179.00, NULL, 30, 'f8.jpg', 'Active', '2026-09-02 15:06:28'),
(45, 3, 'Calcium Nitrate', 'Fertilizers', 'Water-soluble fertilizer providing calcium and nitrogen to support healthy plant growth and development.', 249.00, NULL, 25, 'f9.jpg', 'Active', '2026-09-02 15:06:28'),
(46, 3, 'Mustard Cake (Powder or Tea)', 'Fertilizers', 'Organic mustard cake fertilizer that enriches soil with natural nutrients and supports plant growth.', 199.00, NULL, 30, 'f10.jpg', 'Active', '2026-09-02 15:06:28'),
(47, 3, 'High-Phosphorus Bloom Booster', 'Fertilizers', 'High-phosphorus fertilizer formulated to encourage flowering and support healthy plant development.', 329.00, NULL, 20, 'f11.jpg', 'Active', '2026-09-02 15:06:28'),
(48, 3, 'Humic & Fulvic Acid Concentrate', 'Fertilizers', 'Concentrated humic and fulvic acid fertilizer designed to improve nutrient absorption and support healthy plant growth.', 399.00, NULL, 20, 'f12.jpg', 'Active', '2026-09-02 15:06:28'),
(49, 3, 'Alluvial Soil', 'Soils', 'Fertile soil suitable for growing a wide variety of plants, vegetables, flowers and garden crops.', 199.00, '1 kg', 30, 'alluvial soil.jpg', 'Active', '2026-09-04 13:45:17'),
(50, 3, 'Black Soil (Regur)', 'Soils', 'Nutrient-rich black soil with excellent moisture retention, suitable for growing vegetables, flowers and a variety of plants.', 229.00, '1 kg', 25, 'Black Soil (Regur).jpg', 'Active', '2026-09-04 13:45:17'),
(51, 3, 'Cactus & Succulent Soil', 'Soils', 'A fast-draining soil mix specially designed for cactus and succulent plants, helping prevent excess moisture around the roots.', 249.00, '1 kg', 25, 'Cactus & Succulent Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(52, 3, 'Chalky (Calcareous) Soil', 'Soils', 'Chalky soil suitable for plants that prefer alkaline growing conditions and good drainage.', 179.00, '1 kg', 20, 'Chalky_(Calcareous)_Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(53, 3, 'Clay Soil', 'Soils', 'Dense and moisture-retaining clay soil suitable for plants that thrive in nutrient-rich soil conditions.', 159.00, '1 kg', 30, 'Clay_Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(54, 3, 'Forest Leaf Mold Soil', 'Soils', 'Organic leaf-mold soil rich in natural matter, suitable for improving soil structure and supporting healthy plant growth.', 219.00, '1 kg', 25, 'Forest_Leaf Mold Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(55, 3, 'Loam Soil', 'Soils', 'Balanced loam soil offering good drainage, moisture retention and nutrient availability for a wide range of plants.', 249.00, '1 kg', 30, 'loam_soil.jpg', 'Active', '2026-09-04 13:45:17'),
(56, 3, 'Red Soil', 'Soils', 'Natural red soil suitable for gardening and outdoor plants, providing good support for healthy root development.', 149.00, '1 kg', 30, 'Red Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(57, 3, 'Sandy Soil', 'Soils', 'Light and well-draining sandy soil suitable for plants that require good drainage and less moisture retention.', 129.00, '1 kg', 35, 'Sandy_Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(58, 3, 'Silt Soil', 'Soils', 'Fine-textured silt soil with good moisture retention and nutrient-holding capacity for healthy plant growth.', 159.00, '1 kg', 25, 'Silt Soil.jpg', 'Active', '2026-09-04 13:45:17'),
(59, 3, 'Peat Mix', 'Soils', 'Lightweight peat-based growing mix that provides good moisture retention and aeration for container plants.', 229.00, '1 kg', 25, 'peat_mix.jpg', 'Active', '2026-09-04 13:45:17'),
(60, 3, 'Standard Potting Mix', 'Soils', 'A versatile potting mix suitable for indoor plants, outdoor plants, flowers and container gardening.', 199.00, '1 kg', 30, 'Standard_Potting_Mix.jpg', 'Active', '2026-09-04 13:45:17'),
(75, 3, 'Sunflower Seeds', 'Seeds', 'High-quality sunflower seeds suitable for growing healthy sunflower plants in gardens and containers.', 99.00, '100 g', 40, 's1.jpg', 'Active', '2026-09-04 18:25:47'),
(76, 3, 'Pumpkin Seeds', 'Seeds', 'Quality pumpkin seeds suitable for growing healthy pumpkin plants in home and vegetable gardens.', 89.00, '100 g', 40, 's2.jpg', 'Active', '2026-09-04 18:25:47'),
(77, 3, 'Flax Seeds', 'Seeds', 'Quality flax seeds suitable for planting and growing flax plants in suitable garden conditions.', 79.00, '100 g', 35, 's3.jpg', 'Active', '2026-09-04 18:25:47'),
(78, 3, 'Chia Seeds', 'Seeds', 'Small chia seeds suitable for growing chia plants in containers and home gardens.', 99.00, '100 g', 35, 's4.jpg', 'Active', '2026-09-04 18:25:47'),
(79, 3, 'White Sesame Seeds', 'Seeds', 'White sesame seeds suitable for growing sesame plants in suitable warm growing conditions.', 69.00, '100 g', 40, 's5.jpg', 'Active', '2026-09-04 18:25:47'),
(80, 3, 'Black Sesame Seeds', 'Seeds', 'Black sesame seeds suitable for planting and growing sesame plants in home and outdoor gardens.', 69.00, '100 g', 40, 's6.jpg', 'Active', '2026-09-04 18:25:47'),
(81, 3, 'Mustard Seeds', 'Seeds', 'Quality mustard seeds suitable for growing mustard plants in home vegetable gardens.', 59.00, '100 g', 45, 's7.jpg', 'Active', '2026-09-04 18:25:47'),
(82, 3, 'Coriander Seeds', 'Seeds', 'Fresh coriander seeds suitable for growing coriander plants in pots, containers and kitchen gardens.', 49.00, '100 g', 50, 's8.jpg', 'Active', '2026-09-04 18:25:47'),
(83, 3, 'Cumin Seeds', 'Seeds', 'Quality cumin seeds suitable for growing cumin plants under suitable gardening conditions.', 59.00, '100 g', 40, 's9.jpg', 'Active', '2026-09-04 18:25:47'),
(84, 3, 'Fennel Seeds', 'Seeds', 'Quality fennel seeds suitable for growing fennel plants in home gardens and containers.', 59.00, '100 g', 40, 's10.jpg', 'Active', '2026-09-04 18:25:47'),
(85, 3, 'Pumpkin Seeds', 'Seeds', 'Premium pumpkin seeds suitable for growing healthy pumpkin plants in gardens and containers.', 99.00, '100 g', 35, 's11.jpg', 'Active', '2026-09-04 18:25:47'),
(86, 3, 'Chickpea Seeds', 'Seeds', 'Quality chickpea seeds suitable for growing chickpea plants in home and vegetable gardens.', 89.00, '100 g', 40, 's12.jpg', 'Active', '2026-09-04 18:25:47'),
(87, 3, 'Black Cumin (Nigella) Seeds', 'Seeds', 'Black cumin seeds suitable for growing Nigella plants in home gardens and suitable growing conditions.', 79.00, '100 g', 35, 's13.jpg', 'Active', '2026-09-04 18:25:47'),
(88, 3, 'Poppy Seeds', 'Seeds', 'Quality poppy seeds suitable for gardening and growing poppy plants under suitable conditions.', 99.00, '100 g', 30, 's14.jpg', 'Active', '2026-09-04 18:25:47'),
(89, 3, 'Green Pea Seeds', 'Seeds', 'Fresh green pea seeds suitable for growing healthy pea plants in home vegetable gardens and containers.', 79.00, '100 g', 45, 's15.jpg', 'Active', '2026-09-04 18:25:47'),
(90, 3, 'Black Sunflower Seeds', 'Seeds', 'Black sunflower seeds suitable for growing healthy sunflower plants in gardens and outdoor spaces.', 109.00, '100 g', 35, 's16.jpg', 'Active', '2026-09-04 18:25:47'),
(91, 3, 'White Pumpkin Seeds', 'Seeds', 'Quality white pumpkin seeds suitable for growing pumpkin plants in home and vegetable gardens.', 99.00, '100 g', 35, 's17.jpg', 'Active', '2026-09-04 18:25:47'),
(92, 3, 'Carrot Seeds', 'Seeds', 'Quality carrot seeds suitable for growing fresh carrots in home vegetable gardens and containers.', 59.00, '100 g', 45, 's18.jpg', 'Active', '2026-09-04 18:25:47'),
(93, 3, 'Yellow Lentil Seeds', 'Seeds', 'Quality yellow lentil seeds suitable for planting and growing lentil crops under suitable conditions.', 89.00, '100 g', 35, 's19.jpg', 'Active', '2026-09-04 18:25:47'),
(94, 3, 'White Radish Seeds', 'Seeds', 'Quality white radish seeds suitable for growing fresh radishes in vegetable gardens and containers.', 59.00, '100 g', 45, 's20.jpg', 'Active', '2026-09-04 18:25:47'),
(95, 3, 'Fenugreek Seeds', 'Seeds', 'Quality fenugreek seeds suitable for growing fresh fenugreek in home gardens and containers.', 49.00, '100 g', 50, 's21.jpg', 'Active', '2026-09-04 18:25:47'),
(96, 3, 'Orange Lentil Seeds', 'Seeds', 'Quality orange lentil seeds suitable for planting and growing lentil crops under suitable conditions.', 89.00, '100 g', 35, 's22.jpg', 'Active', '2026-09-04 18:25:47'),
(97, 3, 'Black Bean Seeds', 'Seeds', 'Quality black bean seeds suitable for growing healthy bean plants in vegetable and home gardens.', 99.00, '100 g', 35, 's23.jpg', 'Active', '2026-09-04 18:25:47'),
(98, 3, 'Beetroot Seeds', 'Seeds', 'Quality beetroot seeds suitable for growing fresh beetroot in home vegetable gardens and containers.', 69.00, '100 g', 40, 's24.jpg', 'Active', '2026-09-04 18:25:47'),
(99, 3, 'Caraway Seeds', 'Seeds', 'Quality caraway seeds suitable for growing caraway plants in suitable garden conditions.', 79.00, '100 g', 35, 's25.jpg', 'Active', '2026-09-04 18:25:47'),
(100, 3, 'Dill Seeds', 'Seeds', 'Quality dill seeds suitable for growing fresh dill in home gardens, containers and kitchen gardens.', 59.00, '100 g', 40, 's26.jpg', 'Active', '2026-09-04 18:25:47'),
(101, 3, 'Radish Seeds', 'Seeds', 'Quality radish seeds suitable for growing fresh radishes in gardens and containers.', 59.00, '100 g', 45, 's27.jpg', 'Active', '2026-09-04 18:25:47'),
(102, 3, 'Tomato Seeds', 'Seeds', 'Quality tomato seeds suitable for growing healthy tomato plants in home vegetable gardens and containers.', 69.00, '100 g', 45, 's28.jpg', 'Active', '2026-09-04 18:25:47'),
(103, 3, 'Cabbage Seeds', 'Seeds', 'Quality cabbage seeds suitable for growing fresh cabbage in home and vegetable gardens.', 69.00, '100 g', 40, 's29.jpg', 'Active', '2026-09-04 18:25:47'),
(104, 3, 'Red Mustard Seeds', 'Seeds', 'Quality red mustard seeds suitable for growing mustard plants in home vegetable gardens.', 59.00, '100 g', 45, 's30.jpg', 'Active', '2026-09-04 18:25:47'),
(105, 3, 'Hand Trowel', 'Garden Tools', 'A compact hand tool ideal for digging small holes, planting seedlings and transferring soil.', 149.00, NULL, 30, 'tools1.jpg', 'Active', '2026-09-05 06:43:39'),
(106, 3, 'Transplanting Trowel', 'Garden Tools', 'A narrow-bladed trowel designed for transplanting seedlings and working in small spaces.', 169.00, NULL, 25, 'tools2.jpg', 'Active', '2026-09-05 06:43:39'),
(107, 3, 'Hori-Hori (Japanese Soil Knife)', 'Garden Tools', 'A versatile Japanese gardening knife useful for digging, cutting roots, planting and weeding.', 399.00, NULL, 20, 'tools3.jpg', 'Active', '2026-09-05 06:43:39'),
(108, 3, 'Hand Cultivator (Hand Claw)', 'Garden Tools', 'A three-prong hand cultivator for loosening soil, aerating garden beds and removing weeds.', 179.00, NULL, 25, 'tools4.jpg', 'Active', '2026-09-05 06:43:39'),
(109, 3, 'Fishtail / Dandelion Weeder', 'Garden Tools', 'A long narrow weeder designed to remove deep-rooted weeds such as dandelions.', 159.00, NULL, 20, 'tools5.jpg', 'Active', '2026-09-05 06:43:39'),
(110, 3, 'Dibber (Dibble)', 'Garden Tools', 'A pointed planting tool used for making precise holes for seeds, bulbs and seedlings.', 129.00, NULL, 30, 'tools6.jpg', 'Active', '2026-09-05 06:43:39'),
(111, 3, 'Round-Point Shovel', 'Garden Tools', 'A strong round-point shovel suitable for digging, moving soil and planting in garden beds.', 329.00, NULL, 18, 'tools7.jpg', 'Active', '2026-09-05 06:43:39'),
(112, 3, 'Mattock / Pickaxe', 'Garden Tools', 'A heavy-duty digging tool designed for breaking hard soil, roots and compacted ground.', 499.00, NULL, 12, 'tools8.jpg', 'Active', '2026-09-05 06:43:39'),
(113, 3, 'Square Garden Spade', 'Garden Tools', 'A sturdy square-bladed spade ideal for edging, digging and moving soil.', 349.00, NULL, 18, 'tools9.jpg', 'Active', '2026-09-05 06:43:39'),
(114, 3, 'Draw Hoe (Dutch / Paddle Hoe)', 'Garden Tools', 'A garden hoe designed for cultivating soil, creating planting rows and removing weeds.', 279.00, NULL, 20, 'tools10.jpg', 'Active', '2026-09-05 06:43:39'),
(115, 3, 'Stirrup Hoe (Scuffle / Action Hoe)', 'Garden Tools', 'A lightweight push-pull hoe designed for quickly cutting weeds just below the soil surface.', 299.00, NULL, 18, 'tools11.jpg', 'Active', '2026-09-05 06:43:39'),
(116, 3, 'Broadfork (U-Bar)', 'Garden Tools', 'A sturdy broadfork used for loosening and aerating large areas of garden soil.', 799.00, NULL, 10, 'tools12.jpg', 'Active', '2026-09-05 06:43:39'),
(117, 3, 'Digging Fork (Garden Fork)', 'Garden Tools', 'A strong garden fork for loosening soil, turning compost and lifting roots.', 399.00, NULL, 16, 'tools13.jpg', 'Active', '2026-09-05 06:43:39'),
(118, 3, 'Bypass Pruners (Secateurs)', 'Garden Tools', 'Sharp bypass pruning shears designed for cleanly cutting stems, branches and garden plants.', 299.00, NULL, 22, 'tools14.jpg', 'Active', '2026-09-05 06:43:39'),
(119, 3, 'Anvil Pruners', 'Garden Tools', 'Durable anvil-style pruning shears suitable for cutting tougher and woody stems.', 319.00, NULL, 20, 'tools15.jpg', 'Active', '2026-09-05 06:43:39'),
(120, 3, 'Hedge Shears', 'Garden Tools', 'Long-bladed garden shears designed for trimming and shaping hedges and shrubs.', 449.00, NULL, 15, 'tools16.jpg', 'Active', '2026-09-05 06:43:39'),
(121, 3, 'Drip Emitters & Micro-Tubing (Spaghetti Tubing)', 'Watering', 'Drip irrigation components that deliver water directly to plant roots with efficient and controlled watering.', 199.00, NULL, 30, 'd1.jpg', 'Active', '2026-09-05 07:32:35'),
(122, 3, 'Overhead Micro-Sprinkler (Riser-Mounted)', 'Watering', 'Riser-mounted micro-sprinkler designed for gentle and uniform watering of plants and garden beds.', 249.00, NULL, 25, 'd2.jpg', 'Active', '2026-09-05 07:32:35'),
(123, 3, 'Digital Irrigation Timer / Controller', 'Watering', 'Digital irrigation controller for automatically scheduling garden watering at convenient intervals.', 899.00, NULL, 15, 'd3.jpg', 'Active', '2026-09-05 07:32:35'),
(124, 3, 'Disc / Screen Filter (Stacked Ring Irrigation Filter)', 'Watering', 'Irrigation filter designed to remove dirt and particles from water before it reaches irrigation systems.', 599.00, NULL, 18, 'd4.jpg', 'Active', '2026-09-05 07:32:35'),
(125, 3, 'Fertilizer Injector (Dosatron / Water-Powered Dosing Pump)', 'Watering', 'Water-powered fertilizer injector for delivering nutrients through an irrigation system.', 1499.00, NULL, 10, 'd5.jpg', 'Active', '2026-09-05 07:32:35'),
(126, 3, 'Hose Reel Cart', 'Watering', 'Portable hose reel cart for convenient storage, movement and organized use of garden hoses.', 1299.00, NULL, 12, 'd6.jpg', 'Active', '2026-09-05 07:32:35'),
(127, 3, 'Overhead Mist Nozzles (Greenhouse Foggers)', 'Watering', 'Fine mist nozzles designed for greenhouse humidity control and gentle watering.', 349.00, NULL, 20, 'd7.jpg', 'Active', '2026-09-05 07:32:35'),
(128, 3, 'Compression Pump Sprayer (Hand-Pump Pressure Sprayer)', 'Watering', 'Hand-pump pressure sprayer suitable for watering plants and applying liquid garden solutions.', 499.00, NULL, 20, 'd8.jpg', 'Active', '2026-09-05 07:32:35'),
(129, 3, 'Backpack Sprayer (Knapsack Pressure Sprayer)', 'Watering', 'Comfortable backpack-style sprayer designed for covering larger garden areas with ease.', 999.00, NULL, 12, 'd9.jpg', 'Active', '2026-09-05 07:32:35'),
(130, 3, 'Capillary Sub-Irrigation Watering Tray / Ebb-and-Flow Bench Tray', 'Watering', 'Watering tray designed to provide plants with controlled water through capillary or sub-irrigation.', 699.00, NULL, 15, 'd10.jpg', 'Active', '2026-09-05 07:32:35'),
(131, 3, 'Traditional Galvanized Steel Watering Can', 'Watering', 'Classic galvanized steel watering can suitable for watering indoor and outdoor plants.', 549.00, NULL, 18, 'd11.jpg', 'Active', '2026-09-05 07:32:35'),
(132, 3, 'Mini Ceramic Indoor Pitcher / Cruet', 'Watering', 'Compact ceramic watering pitcher designed for precise watering of indoor plants and small pots.', 299.00, NULL, 20, 'd12.jpg', 'Active', '2026-09-05 07:32:35'),
(133, 3, 'Glass Plant Mister / Atomizer', 'Watering', 'Elegant glass plant mister that produces a fine spray for gently misting indoor plants.', 349.00, NULL, 22, 'd13.jpg', 'Active', '2026-09-05 07:32:35'),
(134, 3, 'Ergonomic Outdoor Nursery Can with Detachable Rose', 'Watering', 'Ergonomic watering can with detachable rose for controlled watering of nursery plants and garden beds.', 449.00, NULL, 18, 'd14.jpg', 'Active', '2026-09-05 07:32:35'),
(135, 3, 'Wand-Assisted Long-Reach Sprayer Can', 'Watering', 'Long-reach watering sprayer designed to make watering hanging baskets and hard-to-reach plants easier.', 599.00, NULL, 15, 'd15.jpg', 'Active', '2026-09-05 07:32:35'),
(136, 3, 'Heavy-Duty Molded Plastic Garden Can', 'Watering', 'Durable molded plastic watering can designed for regular outdoor gardening use.', 399.00, NULL, 20, 'd16.jpg', 'Active', '2026-09-05 07:32:35'),
(137, 3, 'Long-Stem Copper / Brass Watering Can', 'Watering', 'Decorative long-stem watering can offering precise watering for indoor plants and delicate seedlings.', 799.00, NULL, 12, 'd17.jpg', 'Active', '2026-09-05 07:32:35'),
(138, 3, 'Cold-Pressed Neem Oil (Azadirachtin)', 'Pest Control', 'Natural neem-based pest control solution useful for managing common garden insects and pests.', 249.00, NULL, 25, 'a1.jpg', 'Active', '2026-09-05 07:37:06'),
(139, 3, 'Potassium Salts of Fatty Acids (Insecticidal Soap)', 'Pest Control', 'Insecticidal soap that helps control soft-bodied insects such as aphids, mealybugs and whiteflies.', 299.00, NULL, 20, 'a2.jpg', 'Active', '2026-09-05 07:37:06'),
(140, 3, 'Horticultural / Dormant Mineral Oil', 'Pest Control', 'Horticultural oil used to manage insect pests and their eggs on plants during active or dormant periods.', 349.00, NULL, 18, 'a3.jpg', 'Active', '2026-09-05 07:37:06'),
(141, 3, 'Pyrethrin Spray', 'Pest Control', 'Plant-based insect control spray suitable for managing a variety of common garden pests.', 399.00, NULL, 20, 'a4.jpg', 'Active', '2026-09-05 07:37:06'),
(142, 3, 'Bacillus thuringiensis (Bt - kurstaki / israelensis)', 'Pest Control', 'Biological pest control product containing Bt strains used for managing certain insect larvae.', 449.00, NULL, 15, 'a5.jpg', 'Active', '2026-09-05 07:37:06'),
(143, 3, 'Trichoderma viride / harzianum (Bio-Fungicide Powder)', 'Pest Control', 'Biological fungicide powder containing beneficial Trichoderma strains for supporting healthy plant roots and soil.', 299.00, NULL, 20, 'a8.jpg', 'Active', '2026-09-05 07:37:06'),
(144, 3, 'Beneficial Parasitic Nematodes (Steinernema feltiae - Insulated Shipping Pack)', 'Pest Control', 'Beneficial nematode treatment designed for biological management of soil-dwelling garden pests.', 699.00, NULL, 12, 'a9.jpg', 'Active', '2026-09-05 07:37:06'),
(145, 3, 'Beneficial Parasitic Nematodes (Steinernema feltiae - Inspection Pack)', 'Pest Control', 'Inspection pack containing beneficial nematodes for biological pest management and soil applications.', 499.00, NULL, 12, 'a10.jpg', 'Active', '2026-09-05 07:37:06'),
(146, 3, 'Copper Fungicide (Copper Hydroxide / Copper Octanoate)', 'Pest Control', 'Copper-based fungicide suitable for helping protect plants against various fungal and bacterial diseases.', 399.00, NULL, 18, 'a11.jpg', 'Active', '2026-09-05 07:37:06'),
(147, 3, 'Wettable Sulfur Dust / Spray', 'Pest Control', 'Wettable sulfur formulation used for managing certain fungal diseases and plant pests.', 349.00, NULL, 20, 'a12.jpg', 'Active', '2026-09-05 07:37:06'),
(148, 3, 'Terracotta Urns & Pots', 'Gardening Decor', 'Classic terracotta decorative pots and urns that add a natural and traditional look to gardens and plant displays.', 699.00, NULL, 15, 'decor1.jpg', 'Active', '2026-09-05 12:48:18'),
(149, 3, 'Decorative Metal Trellis (Garden Arch Trellis)', 'Gardening Decor', 'Decorative metal trellis designed to support climbing plants while adding an attractive structure to the garden.', 999.00, NULL, 12, 'decor2.jpg', 'Active', '2026-09-05 12:48:18'),
(150, 3, 'Weathered Stone Garden Gnomes', 'Gardening Decor', 'Decorative weathered stone garden gnomes that bring a charming character to outdoor spaces.', 499.00, NULL, 20, 'decor3.jpg', 'Active', '2026-09-05 12:48:18'),
(151, 3, 'Cast-Stone Bird Bath', 'Gardening Decor', 'Durable cast-stone bird bath designed to attract birds and enhance garden surroundings.', 899.00, NULL, 10, 'decor4.jpg', 'Active', '2026-09-05 12:48:18'),
(152, 3, 'Solar-Powered Pathway Lanterns (Crackled Glass Globe Stakes)', 'Gardening Decor', 'Solar-powered decorative pathway lights with crackled glass globes for illuminating garden walkways.', 799.00, NULL, 15, 'decor5.jpg', 'Active', '2026-09-05 12:48:18'),
(153, 3, 'Rocking Chair Reading Planter (Novelty Ceramic Pot)', 'Gardening Decor', 'Novelty ceramic planter designed in a charming rocking chair style for decorative plant displays.', 599.00, NULL, 12, 'decor6.jpg', 'Active', '2026-09-05 12:48:18'),
(154, 3, 'Bicycle Plant Stand (Tricycle Metal Planter)', 'Gardening Decor', 'Decorative tricycle-style metal plant stand for displaying potted plants in gardens and balconies.', 899.00, NULL, 10, 'decor7.jpg', 'Active', '2026-09-05 12:48:18'),
(155, 3, 'Glazed Ceramic Planters', 'Gardening Decor', 'Stylish glazed ceramic planters suitable for displaying indoor and outdoor ornamental plants.', 549.00, NULL, 18, 'decor8.jpg', 'Active', '2026-09-05 12:48:18'),
(156, 3, 'Cast-Iron Garden Stakes (Bird & Dragonfly Toppers)', 'Gardening Decor', 'Decorative cast-iron garden stakes featuring bird and dragonfly designs for outdoor decoration.', 449.00, NULL, 20, 'decor9.jpg', 'Active', '2026-09-05 12:48:18'),
(157, 3, 'Solar-Powered Kinetic Wind Spinners', 'Gardening Decor', 'Decorative solar-powered kinetic wind spinners that add movement and visual interest to outdoor spaces.', 699.00, NULL, 15, 'decor10.jpg', 'Active', '2026-09-05 12:48:18'),
(158, 3, 'Wooden Hanging Bird House & Feeder Box', 'Gardening Decor', 'Rustic wooden bird house and feeder designed to provide a decorative shelter and feeding space for garden birds.', 499.00, NULL, 15, 'decor11.jpg', 'Active', '2026-09-05 12:48:18'),
(159, 3, 'Rustic Copper Torch Stakes (Bamboo/Metal Garden Torches)', 'Gardening Decor', 'Rustic decorative torch stakes designed to create a warm outdoor atmosphere in garden areas.', 599.00, NULL, 12, 'decor12.jpg', 'Active', '2026-09-05 12:48:18'),
(160, 3, 'Handmade Macramé Plant Hangers', 'Gardening Decor', 'Handmade macramé plant hangers for stylishly displaying hanging plants indoors or outdoors.', 349.00, NULL, 20, 'decor13.jpg', 'Active', '2026-09-05 12:48:18'),
(161, 3, 'Reflective Gazing Mirror Globes & Pedestals', 'Gardening Decor', 'Decorative reflective garden globes and pedestals that create an elegant focal point in outdoor spaces.', 999.00, NULL, 10, 'decor14.jpg', 'Active', '2026-09-05 12:48:18'),
(162, 3, 'Tiered Stone Cascading Water Fountain', 'Gardening Decor', 'Decorative tiered stone fountain that adds a peaceful water feature to gardens and outdoor spaces.', 2499.00, NULL, 8, 'decor15.jpg', 'Active', '2026-09-05 12:48:18'),
(163, 3, 'Beneficial Insect & Bee Hotel (Bug House)', 'Gardening Decor', 'Decorative insect hotel designed to provide shelter for beneficial garden insects and solitary bees.', 449.00, NULL, 15, 'decor16.jpg', 'Active', '2026-09-05 12:48:18'),
(164, 3, 'Rectangular Wooden Floating Wall Shelves (Wall-Mounted Plant Frames)', 'Gardening Decor', 'Wooden floating shelves designed for displaying small plants and decorative items on walls.', 699.00, NULL, 12, 'decor18.jpg', 'Active', '2026-09-05 12:48:18'),
(165, 3, 'Cute Character Ceramic Mini Planters (Novelty Succulent Pots)', 'Gardening Decor', 'Cute character-themed ceramic mini planters ideal for succulents and small decorative plants.', 299.00, NULL, 25, 'decor19.jpg', 'Active', '2026-09-05 12:48:18'),
(166, 3, 'Geometric Twisted Modern Flower Vase (Origami Ceramic/Resin Vase)', 'Gardening Decor', 'Modern geometric twisted vase with an artistic origami-inspired design for decorative flower arrangements.', 499.00, NULL, 18, 'decor20.jpg', 'Active', '2026-09-05 12:48:18'),
(167, 3, 'Modern Minimalist Ceramic Bud Vases (Abstract Spiral Swirl Vases)', 'Gardening Decor', 'Minimalist ceramic bud vases featuring abstract spiral and swirl designs for elegant plant and flower displays.', 399.00, NULL, 20, 'decor21.jpg', 'Active', '2026-09-05 12:48:18'),
(168, 3, 'Decorative Metal Trellis (Garden Arch Trellis)', 'Gardening Decor', 'Decorative metal garden arch trellis suitable for supporting climbing plants and creating an attractive garden feature.', 999.00, NULL, 10, 'decor22.jpg', 'Active', '2026-09-05 12:48:18'),
(169, 3, 'Modern Circular Wall Planter (Wood Plank & Metal Ring Hanging Pot)', 'Gardening Decor', 'Modern wall-mounted planter combining a wooden plank with a decorative metal ring for hanging plants.', 599.00, NULL, 15, 'decor22.jpg', 'Active', '2026-09-05 12:48:18'),
(170, 3, 'Multi-Tier Vertical Wall Plant Shelf (Slatted Wood Display Rack)', 'Gardening Decor', 'Multi-tier wooden wall shelf designed to display multiple small plants vertically while saving space.', 899.00, NULL, 10, 'decor23.jpg', 'Active', '2026-09-05 12:48:18'),
(171, 3, 'Rustic Pallet Wood Wall Shelf (Reclaimed Wood Display Ledge)', 'Gardening Decor', 'Rustic reclaimed-wood wall shelf for displaying plants, pots and decorative gardening accessories.', 649.00, NULL, 12, 'decor24.jpg', 'Active', '2026-09-05 12:48:18'),
(172, 3, 'Sitting Humanoid Succulent Planters (Ceramic Shelf-Sitter Mini Pots)', 'Gardening Decor', 'Novelty ceramic shelf-sitter planters designed for displaying small succulents and decorative plants.', 349.00, '4', 30, 'decor25.jpg', '0', '2026-09-05 12:48:18'),
(173, 3, 'Rustic Wooden Trough Planter Caddy (with Twisted Rope Handles)', 'Plants', 'Portable, low-profile design ideal for windowsill displays, kitchen counters, or dining tables; doubles as an elegant display organizer for multiple flowering plants.', 349.00, '1', 50, '1788630210_add1.jpg', '0', '2026-09-05 17:43:30'),
(174, 3, 'Decorative Pot 1', 'Pots & Planters', 'Beautiful pot suitable for indoor and outdoor plants.', 199.00, '20', 0, 'pot1.jpg', 'Active', '2026-09-10 00:14:26'),
(175, 3, 'Decorative Pot 2', 'Pots & Planters', 'Stylish planter for home and garden decoration.', 249.00, '20', 0, 'pot2.jpg', 'Active', '2026-09-10 00:14:26'),
(176, 3, 'Decorative Pot 3', 'Pots & Planters', 'Durable pot suitable for different types of plants.', 299.00, '20', 0, 'pot3.jpg', 'Active', '2026-09-10 00:14:26'),
(177, 3, 'Decorative Pot 4', 'Pots & Planters', 'Modern planter designed for indoor plants.', 349.00, '20', 0, 'pot4.jpg', 'Active', '2026-09-10 00:14:26'),
(178, 3, 'Decorative Pot 5', 'Pots & Planters', 'Elegant pot for decorating your living space.', 399.00, '20', 0, 'pot5.jpg', 'Active', '2026-09-10 00:14:26'),
(179, 3, 'Decorative Pot 6', 'Pots & Planters', 'Compact planter suitable for small plants.', 179.00, '20', 0, 'pot6.jpg', 'Active', '2026-09-10 00:14:26'),
(180, 3, 'Decorative Pot 7', 'Pots & Planters', 'Attractive pot for balcony and garden plants.', 229.00, '20', 0, 'pot7.jpg', 'Active', '2026-09-10 00:14:26'),
(181, 3, 'Decorative Pot 8', 'Pots & Planters', 'Premium-looking planter for indoor gardening.', 449.00, '20', 0, 'pot8.jpg', 'Active', '2026-09-10 00:14:26'),
(182, 3, 'Decorative Pot 9', 'Pots & Planters', 'Simple and stylish pot for everyday gardening.', 199.00, '20', 0, 'pot9.jpg', 'Active', '2026-09-10 00:14:26'),
(183, 3, 'Decorative Pot 10', 'Pots & Planters', 'Beautiful planter suitable for home gardens.', 299.00, '20', 0, 'pot10.jpg', 'Active', '2026-09-10 00:14:26'),
(184, 3, 'Decorative Pot 11', 'Pots & Planters', 'Lightweight planter for indoor and outdoor use.', 249.00, '20', 0, 'pot11.jpg', 'Active', '2026-09-10 00:14:26'),
(185, 3, 'Decorative Pot 12', 'Pots & Planters', 'Elegant decorative planter for your plants.', 329.00, '20', 0, 'pot12.jpg', 'Active', '2026-09-10 00:14:26'),
(186, 3, 'Decorative Pot 13', 'Pots & Planters', 'Strong and attractive pot for gardening.', 379.00, '20', 0, 'pot13.jpg', 'Active', '2026-09-10 00:14:26'),
(187, 3, 'Decorative Pot 14', 'Pots & Planters', 'Stylish planter perfect for home decoration.', 299.00, '20', 0, 'pot14.jpg', 'Active', '2026-09-10 00:14:26'),
(188, 3, 'Decorative Pot 15', 'Pots & Planters', 'Premium decorative pot for indoor and outdoor plants.', 499.00, '20', 10, 'pot15.jpg', 'Active', '2026-09-10 00:14:26');

-- --------------------------------------------------------

--
-- Table structure for table `stock_requests`
--

CREATE TABLE `stock_requests` (
  `request_id` int(11) NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `requested_quantity` int(11) NOT NULL,
  `message` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `request_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `response_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_requests`
--

INSERT INTO `stock_requests` (`request_id`, `supplier_id`, `product_id`, `requested_quantity`, `message`, `status`, `request_date`, `response_date`) VALUES
(1, 3, 5, 20, 'Please supply 20 units of this product.', 'Pending', '2026-09-16 15:32:29', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `supplier_mast`
--

CREATE TABLE `supplier_mast` (
  `supplier_id` int(5) NOT NULL,
  `supplier_name` varchar(50) NOT NULL COMMENT '5\r\n',
  `address` varchar(100) NOT NULL,
  `mobile` int(10) NOT NULL,
  `email` varchar(50) NOT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `supplier_mast`
--

INSERT INTO `supplier_mast` (`supplier_id`, `supplier_name`, `address`, `mobile`, `email`, `username`, `password`, `status`) VALUES
(3, 'urmi patel', '', 1234567890, 'urmi@gmail.com', NULL, '$2y$10$l12Q.uD1BP8nmoppljLPB.lZm.b5Qjcd0FYVp/1vup8LPVLZJZglm', 1);

-- --------------------------------------------------------

--
-- Table structure for table `supplier_tasks`
--

CREATE TABLE `supplier_tasks` (
  `task_id` int(11) NOT NULL,
  `supplier_id` int(5) NOT NULL,
  `task_title` varchar(150) NOT NULL,
  `task_details` text DEFAULT NULL,
  `task_status` varchar(30) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'Customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `phone`, `password`, `role`, `created_at`, `status`) VALUES
(9, 'urmi patel', 'urmi@gmail.com', '1234567890', '$2y$10$l12Q.uD1BP8nmoppljLPB.lZm.b5Qjcd0FYVp/1vup8LPVLZJZglm', 'Supplier', '2026-09-07 18:38:02', 1),
(10, 'Sidra Siddiqui', 'sidra@gmail.com', '9978018265', '$2y$10$iuyHpv1cSaUUrNaYg3i4ne9mNQJkIlwFxhtycNLawcyTQWPynZ.Ki', 'Admin', '2026-09-07 20:15:38', 1),
(11, 'rutvi patel', 'rutvi@gmail.com', '0987654321', '$2y$10$pW0gYsLe.N2QAiDQpkEjC.DWxOpV6oc.0TSh8bGu.MV.7OLc1jJYO', 'Customer', '2026-09-07 18:40:40', 1),
(12, 'Sidra Siddiqui', 'sidra2006@gmail.com', '5454545454', '$2y$10$ZTTyShCTtgw0sX.nHF7GFOKVo2zkWWwufQopqarVOomxvD5tE7xTC', 'Admin', '2026-12-07 03:50:03', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_mast`
--
ALTER TABLE `admin_mast`
  ADD PRIMARY KEY (`admin_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `customer_mast`
--
ALTER TABLE `customer_mast`
  ADD PRIMARY KEY (`customer_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`invoice_id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD UNIQUE KEY `invoice_number` (`invoice_number`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`);

--
-- Indexes for table `order_details`
--
ALTER TABLE `order_details`
  ADD PRIMARY KEY (`order_detail_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `fk_products_supplier` (`supplier_id`);

--
-- Indexes for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `supplier_mast`
--
ALTER TABLE `supplier_mast`
  ADD PRIMARY KEY (`supplier_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `supplier_tasks`
--
ALTER TABLE `supplier_tasks`
  ADD PRIMARY KEY (`task_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_mast`
--
ALTER TABLE `admin_mast`
  MODIFY `admin_id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1004;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `customer_mast`
--
ALTER TABLE `customer_mast`
  MODIFY `customer_id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `invoice_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `order_details`
--
ALTER TABLE `order_details`
  MODIFY `order_detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=189;

--
-- AUTO_INCREMENT for table `stock_requests`
--
ALTER TABLE `stock_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `supplier_mast`
--
ALTER TABLE `supplier_mast`
  MODIFY `supplier_id` int(5) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `supplier_tasks`
--
ALTER TABLE `supplier_tasks`
  MODIFY `task_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_details`
--
ALTER TABLE `order_details`
  ADD CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_mast` (`supplier_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `stock_requests`
--
ALTER TABLE `stock_requests`
  ADD CONSTRAINT `stock_requests_ibfk_1` FOREIGN KEY (`supplier_id`) REFERENCES `supplier_mast` (`supplier_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_requests_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
