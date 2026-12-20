-- LUXE FASHION - demo database
-- Schema + demo catalogue (products, categories, brands, banners, coupons)
-- All customers, orders, reviews and messages are fictional.
--
-- Demo logins:
--   Admin panel   /admin   ->  admin / Admin@123
--   Customers     emma@example.com, james@example.com, sophie@example.com  ->  Demo@123
--
-- Import:  phpMyAdmin -> Import, or:  mysql -u root < database/luxe_fashion.sql

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `luxe_fashion`
--
CREATE DATABASE IF NOT EXISTS `luxe_fashion` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `luxe_fashion`;

-- Re-runnable: remove old copies of the tables first
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `admins`;
DROP TABLE IF EXISTS `banners`;
DROP TABLE IF EXISTS `brands`;
DROP TABLE IF EXISTS `cart`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `coupons`;
DROP TABLE IF EXISTS `newsletter_subscribers`;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `password_resets`;
DROP TABLE IF EXISTS `product_genders`;
DROP TABLE IF EXISTS `product_ratings`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `wishlist`;
SET FOREIGN_KEY_CHECKS = 1;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('super_admin','admin','editor') DEFAULT 'admin',
  `avatar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `full_name`, `role`, `avatar`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@luxefashion.com', '$2y$10$a.8WtduN9b8od7ysL3d0HuyaLFO2qb.P8zSFf1p8dgrwl3RWk6eWS', 'Super Admin', 'super_admin', NULL, 1, NULL, '2026-05-17 21:02:22', '2026-06-03 11:54:08');

-- --------------------------------------------------------

--
-- Table structure for table `banners`
--

DROP TABLE IF EXISTS `banners`;
CREATE TABLE `banners` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(300) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_link` varchar(255) DEFAULT NULL,
  `image` varchar(255) NOT NULL,
  `position` enum('hero','promo','sidebar') DEFAULT 'hero',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `banners`
--

INSERT INTO `banners` (`id`, `title`, `subtitle`, `button_text`, `button_link`, `image`, `position`, `sort_order`, `is_active`, `starts_at`, `ends_at`, `created_at`) VALUES
(1, 'New Season. New You.', 'Discover our latest collection — where minimalism meets luxury.', 'Shop Now', '/pages/products.php', 'banner-hero-1-a65e2d78.jpg', 'hero', 1, 1, NULL, NULL, '2026-05-17 21:02:23'),
(2, 'The Jacket Edit', 'Investment pieces crafted to last a lifetime.', 'Explore Jackets', '/pages/products.php?category=jackets', 'banner-hero-2-2e30fcfa.jpg', 'hero', 2, 1, NULL, NULL, '2026-05-17 21:02:23'),
(3, 'Sneaker Drop', 'Limited edition styles. Get them before they are gone.', 'Shop Sneakers', '/pages/products.php?category=sneakers', 'banner-hero-4.avif', 'hero', 3, 1, NULL, NULL, '2026-05-17 21:02:23');

-- --------------------------------------------------------

--
-- Table structure for table `brands`
--

DROP TABLE IF EXISTS `brands`;
CREATE TABLE `brands` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `brands`
--

INSERT INTO `brands` (`id`, `name`, `slug`, `logo`, `description`, `is_active`, `created_at`) VALUES
(1, 'LuxeCore', 'luxecore', NULL, 'Our premium in-house label', 1, '2026-05-17 21:02:22'),
(2, 'UrbanEdge', 'urbanedge', NULL, 'Urban street fashion', 1, '2026-05-17 21:02:22'),
(3, 'Klassik', 'klassik', NULL, 'Classic European styling', 1, '2026-05-17 21:02:22'),
(4, 'AeroFlex', 'aeroflex', NULL, 'Performance athletic wear', 1, '2026-05-17 21:02:22'),
(5, 'NordStyle', 'nordstyle', NULL, 'Scandinavian minimalism', 1, '2026-05-17 21:02:22');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `session_id` varchar(100) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `size` varchar(20) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `parent_id`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'All Clothing', 'all-clothing', 'Full clothing collection', NULL, NULL, 1, 1, '2026-05-17 21:02:22'),
(2, 'T-Shirts', 't-shirts', 'Premium cotton and designer t-shirts', NULL, 1, 2, 1, '2026-05-17 21:02:22'),
(3, 'Hoodies & Sweatshirts', 'hoodies-sweatshirts', 'Cozy hoodies and sweatshirts for every season', NULL, 1, 3, 1, '2026-05-17 21:02:22'),
(4, 'Jackets & Coats', 'jackets-coats', 'Stylish outerwear for any weather', NULL, 1, 4, 1, '2026-05-17 21:02:22'),
(5, 'Pants & Trousers', 'pants-trousers', 'Casual and formal pants collection', NULL, 1, 5, 1, '2026-05-17 21:02:22'),
(6, 'Shoes', 'shoes', 'Footwear for every occasion', NULL, 1, 6, 1, '2026-05-17 21:02:22'),
(7, 'Sneakers', 'sneakers', 'Athletic and lifestyle sneakers', NULL, 1, 7, 1, '2026-05-17 21:02:22'),
(8, 'Accessories', 'accessories', 'Bags, belts, hats, and more', NULL, 1, 8, 1, '2026-05-17 21:02:22'),
(9, 'New Arrivals', 'new-arrivals', 'Latest additions to our collection', NULL, 1, 9, 1, '2026-05-17 21:02:22'),
(10, 'Sale', 'sale', 'Special discounted items', NULL, 1, 10, 1, '2026-05-17 21:02:22');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `replied` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `subject`, `message`, `is_read`, `replied`, `created_at`) VALUES
(1, 'Anna Keller', 'anna@example.com', 'General', 'Hi! Do you ship to Europe? Loving the new arrivals.', 0, 0, '2026-05-18 11:35:50'),
(2, 'Mark Bennett', 'mark@example.com', 'Order', 'Could you tell me when my order LUX-2024-00003 will arrive?', 1, 0, '2026-05-19 09:12:04');

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `type` enum('percentage','fixed') DEFAULT 'percentage',
  `value` decimal(10,2) NOT NULL,
  `min_order` decimal(10,2) DEFAULT 0.00,
  `max_uses` int(11) DEFAULT NULL,
  `used_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `expires_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `type`, `value`, `min_order`, `max_uses`, `used_count`, `is_active`, `expires_at`, `created_at`) VALUES
(1, 'WELCOME10', 'percentage', 10.00, 50.00, 1000, 0, 1, NULL, '2026-05-17 21:02:23'),
(2, 'SAVE20', 'fixed', 20.00, 100.00, 500, 0, 1, NULL, '2026-05-17 21:02:23'),
(3, 'LUXE15', 'percentage', 15.00, 75.00, 200, 0, 1, NULL, '2026-05-17 21:02:23');

-- --------------------------------------------------------

--
-- Table structure for table `newsletter_subscribers`
--

DROP TABLE IF EXISTS `newsletter_subscribers`;
CREATE TABLE `newsletter_subscribers` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `newsletter_subscribers`
--

INSERT INTO `newsletter_subscribers` (`id`, `email`, `name`, `is_active`, `created_at`) VALUES
(1, 'fashion@example.com', 'Fashion Fan', 1, '2026-05-17 21:02:23'),
(2, 'style@example.com', 'Style Guru', 1, '2026-05-17 21:02:23'),
(3, 'luxe@example.com', NULL, 1, '2026-05-17 21:02:23');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `guest_email` varchar(100) DEFAULT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled','refunded') DEFAULT 'pending',
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `payment_method` varchar(50) DEFAULT 'card',
  `shipping_first_name` varchar(50) NOT NULL,
  `shipping_last_name` varchar(50) NOT NULL,
  `shipping_email` varchar(100) NOT NULL,
  `shipping_phone` varchar(20) DEFAULT NULL,
  `shipping_address` text NOT NULL,
  `shipping_city` varchar(50) NOT NULL,
  `shipping_country` varchar(50) NOT NULL,
  `shipping_zip` varchar(20) DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `shipping_cost` decimal(10,2) DEFAULT 0.00,
  `tax` decimal(10,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `total` decimal(10,2) NOT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `user_id`, `guest_email`, `status`, `payment_status`, `payment_method`, `shipping_first_name`, `shipping_last_name`, `shipping_email`, `shipping_phone`, `shipping_address`, `shipping_city`, `shipping_country`, `shipping_zip`, `subtotal`, `shipping_cost`, `tax`, `discount`, `total`, `coupon_code`, `notes`, `tracking_number`, `created_at`, `updated_at`) VALUES
(1, 'LUX-2024-00001', 1, NULL, 'delivered', 'paid', 'card', 'Emma', 'Johnson', 'emma@example.com', '+1-555-0101', '123 Fashion Ave', 'New York', 'US', '10001', 229.97, 0.00, 18.40, 0.00, 248.37, NULL, NULL, NULL, '2026-05-17 21:02:23', '2026-05-17 21:02:23'),
(2, 'LUX-2024-00002', 2, NULL, 'shipped', 'paid', 'card', 'James', 'Williams', 'james@example.com', '+1-555-0102', '456 Style Street', 'Los Angeles', 'US', '90001', 549.99, 0.00, 44.00, 0.00, 593.99, NULL, NULL, NULL, '2026-05-17 21:02:23', '2026-05-17 21:02:23'),
(3, 'LUX-2024-00003', 3, NULL, 'processing', 'paid', 'card', 'Sophie', 'Brown', 'sophie@example.com', '+1-555-0103', '789 Luxe Boulevard', 'Chicago', 'US', '60601', 348.97, 9.99, 28.72, 0.00, 387.68, NULL, NULL, NULL, '2026-05-17 21:02:23', '2026-05-17 21:02:23');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL,
  `product_image` varchar(255) DEFAULT NULL,
  `size` varchar(20) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `product_image`, `size`, `color`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 1, 1, 'Essential Cotton Crew Tee', NULL, 'M', 'White', 2, 49.99, 99.98),
(2, 1, 4, 'Heavyweight Fleece Pullover Hoodie', NULL, 'L', 'Charcoal', 1, 129.99, 129.99),
(3, 2, 7, 'Premium Leather Biker Jacket', NULL, 'M', 'Black', 1, 549.99, 549.99),
(4, 3, 13, 'Classic Leather Low-Top Sneaker', NULL, '42', 'White', 1, 189.99, 189.99),
(5, 3, 17, 'Structured Leather Tote Bag', NULL, 'One Size', 'Black', 1, 349.99, 349.99);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

DROP TABLE IF EXISTS `password_resets`;
CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--


-- --------------------------------------------------------

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `slug` varchar(200) NOT NULL,
  `description` text NOT NULL,
  `short_description` varchar(500) DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `sale_price` decimal(10,2) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `brand_id` int(11) DEFAULT NULL,
  `sku` varchar(100) DEFAULT NULL,
  `stock` int(11) DEFAULT 0,
  `main_image` varchar(255) DEFAULT NULL,
  `images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`images`)),
  `sizes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`sizes`)),
  `colors` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`colors`)),
  `material` varchar(200) DEFAULT NULL,
  `gender` varchar(100) DEFAULT 'unisex',
  `is_featured` tinyint(1) DEFAULT 0,
  `is_new` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `views` int(11) DEFAULT 0,
  `rating_avg` decimal(3,2) DEFAULT 0.00,
  `rating_count` int(11) DEFAULT 0,
  `weight` decimal(8,2) DEFAULT NULL,
  `tags` varchar(500) DEFAULT NULL,
  `meta_title` varchar(200) DEFAULT NULL,
  `meta_description` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `name`, `slug`, `description`, `short_description`, `price`, `sale_price`, `category_id`, `brand_id`, `sku`, `stock`, `main_image`, `images`, `sizes`, `colors`, `material`, `gender`, `is_featured`, `is_new`, `is_active`, `views`, `rating_avg`, `rating_count`, `weight`, `tags`, `meta_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(1, 'Essential Cotton Crew Tee', 'essential-cotton-crew-tee', 'Crafted from 100% organic Egyptian cotton, this essential crew-neck tee delivers unparalleled softness and breathability. Features a relaxed fit with reinforced shoulder seams for lasting durability. Pre-washed for minimal shrinkage. Perfect for everyday wear, dress it up or down effortlessly.', '100% organic Egyptian cotton crew-neck. Ultra-soft, pre-washed, minimal shrinkage.', 49.99, NULL, 2, 1, 'LUX-TEE-001', 82, 'essential-cotton-crew-tee-1.avif', '[\"essential-cotton-crew-tee-1.avif\", \"essential-cotton-crew-tee-2.avif\", \"essential-cotton-crew-tee-3.avif\"]', '[\"XS\",\"S\",\"M\",\"L\",\"XL\",\"XXL\"]', '[\"Cream\", \"Gray\", \"White\"]', '', 'men', 1, 0, 1, 17, 4.67, 3, NULL, 'tshirt,cotton,essential,casual', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 16:54:53'),
(2, 'Oversized Graphic Statement Tee', 'oversized-graphic-statement-tee', 'Bold oversized silhouette featuring exclusive hand-drawn artwork printed with water-based inks for vibrant, long-lasting color. Made from heavyweight 280gsm cotton jersey. Dropped shoulders, extended hem — designed to make a statement.', 'Exclusive hand-drawn graphic on heavyweight 280gsm cotton. Oversized fit.', 79.99, 59.99, 2, 2, 'URB-TEE-002', 42, 'oversized-graphic-statement-tee-1.avif', '[\"oversized-graphic-statement-tee-1.avif\", \"oversized-graphic-statement-tee-2.avif\", \"oversized-graphic-statement-tee-3.avif\", \"oversized-graphic-statement-tee-4.avif\"]', '[\"S\",\"M\",\"L\",\"XL\",\"XXL\"]', '[\"Black\", \"Blue\", \"Green\", \"Purple\"]', '', 'men', 1, 1, 1, 11, 5.00, 1, NULL, 'tshirt,graphic,oversized,streetwear', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:24:50'),
(3, 'Luxe Rib-Knit Tank Top', 'luxe-rib-knit-tank-top', 'Elevated ribbed tank in a slim fit silhouette. Made from a premium stretch-rib fabric blend (95% cotton, 5% elastane) that moves with your body. Reinforced straps, clean-finish hem. The perfect layering piece or standalone summer staple.', 'Premium stretch-rib fabric. Slim fit, reinforced straps. Perfect layering piece.', 39.99, NULL, 2, 1, 'LUX-TNK-003', 110, 'luxe-rib-knit-tank-top-1.avif', '[\"luxe-rib-knit-tank-top-1.avif\", \"luxe-rib-knit-tank-top-2.avif\", \"luxe-rib-knit-tank-top-3.avif\", \"luxe-rib-knit-tank-top-4.avif\", \"luxe-rib-knit-tank-top-5.avif\"]', '[\"XS\",\"S\",\"M\",\"L\",\"XL\"]', '[\"Black\", \"Blue\", \"Brown\", \"Cream\", \"Yellow\"]', '', 'men', 0, 1, 1, 0, 4.80, 89, NULL, 'tank,ribknit,summer,layering', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 16:55:25'),
(4, 'Heavyweight Fleece Pullover Hoodie', 'heavyweight-fleece-pullover-hoodie', 'Our best-selling hoodie, now available year-round. Constructed from 450gsm heavyweight fleece — thick, cozy, and built to last. Features a kangaroo pocket, adjustable drawstring, and ribbed cuffs. Garment-dyed for a rich, lived-in color payoff.', '450gsm heavyweight fleece, garment-dyed. Thick, cozy, built to last.', 129.99, NULL, 3, 1, 'LUX-HOD-001', 65, 'heavyweight-fleece-pullover-hoodie-1.avif', '[\"heavyweight-fleece-pullover-hoodie-1.avif\", \"heavyweight-fleece-pullover-hoodie-2.avif\"]', '[\"XS\",\"S\",\"M\",\"L\",\"XL\",\"XXL\"]', '[\"Black\", \"Red\"]', '', 'men', 1, 0, 1, 2, 4.90, 203, NULL, 'hoodie,fleece,heavyweight,cozy,winter', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 16:54:44'),
(5, 'Zip-Up Tech Fleece Hoodie', 'zip-up-tech-fleece-hoodie', 'High-performance tech fleece construction offers exceptional warmth-to-weight ratio. Full-length YKK zipper, contrast-lined hood, zippered hand pockets. Modern slim fit that transitions seamlessly from gym to street.', 'Tech fleece construction. Full YKK zip, slim fit. Gym to street.', 149.99, 119.99, 3, 4, 'AFX-HOD-002', 38, 'zip-up-tech-fleece-hoodie-1.avif', '[\"zip-up-tech-fleece-hoodie-1.avif\", \"zip-up-tech-fleece-hoodie-2.avif\", \"zip-up-tech-fleece-hoodie-3.avif\", \"zip-up-tech-fleece-hoodie-4.avif\", \"zip-up-tech-fleece-hoodie-5.avif\"]', '[\"S\",\"M\",\"L\",\"XL\",\"XXL\"]', '[\"Black\", \"Blue\", \"Coffee\", \"Gray\", \"Light Gray\"]', '', 'women', 1, 1, 1, 2, 4.60, 91, NULL, 'hoodie,zipup,tech,athletic,fleece', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:00:38'),
(6, 'Cropped French Terry Hoodie', 'cropped-french-terry-hoodie', 'A contemporary cropped cut in premium French terry fabric. Slightly boxy fit ends at the waist for a modern silhouette. Soft brushed interior, clean minimalist design with tonal embroidery. Pairs effortlessly with high-waisted bottoms.', 'Cropped cut in French terry. Boxy fit, tonal embroidery. Modern silhouette.', 99.99, NULL, 3, 1, 'LUX-HOD-003', 55, 'cropped-french-terry-hoodie-1.avif', '[\"cropped-french-terry-hoodie-1.avif\", \"cropped-french-terry-hoodie-2.avif\", \"cropped-french-terry-hoodie-3.avif\"]', '[\"XS\",\"S\",\"M\",\"L\"]', '[\"Black\", \"Brown\", \"White\"]', NULL, 'women', 0, 1, 1, 13, 5.00, 1, NULL, 'hoodie,cropped,french terry,women', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:25:21'),
(7, 'Premium Leather Biker Jacket', 'premium-leather-biker-jacket', 'Crafted from full-grain genuine leather, this biker jacket is an investment piece built to outlast trends. Features an asymmetric zip closure, multiple external and internal pockets, quilted shoulder panels, and a belted waist for shape. The lining is 100% viscose for smooth wear.', 'Full-grain leather biker jacket. Asymmetric zip, quilted shoulders. Investment piece.', 549.99, NULL, 4, 3, 'KLS-JAK-001', 20, 'premium-leather-biker-jacket-1.avif', '[\"premium-leather-biker-jacket-1.avif\", \"premium-leather-biker-jacket-2.avif\"]', '[\"XS\",\"S\",\"M\",\"L\",\"XL\"]', '[\"Black\", \"Cognac Brown\"]', '', 'unisex', 1, 0, 1, 6, 4.80, 45, NULL, 'jacket,leather,biker,premium,classic', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:27:58'),
(8, 'Technical Windbreaker Jacket', 'technical-windbreaker-jacket', 'Engineered for urban exploration, this lightweight windbreaker packs down into its own pocket. 100% waterproof shell with taped seams, a mesh-lined interior for breathability, and adjustable hood. Reflective detailing for low-light visibility.', '100% waterproof, packable. Taped seams, mesh lining. Reflective details.', 199.99, 159.99, 4, 4, 'AFX-JAK-002', 48, 'technical-windbreaker-jacket-1.avif', '[\"technical-windbreaker-jacket-1.avif\", \"technical-windbreaker-jacket-2.avif\", \"technical-windbreaker-jacket-3.avif\"]', '[\"S\",\"M\",\"L\",\"XL\",\"XXL\"]', '[\"Black\", \"Blue\", \"Gray\"]', '', 'unisex', 0, 1, 1, 3, 4.50, 72, NULL, 'jacket,windbreaker,waterproof,technical', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:02:42'),
(9, 'Oversized Wool-Blend Overcoat', 'oversized-wool-blend-overcoat', 'A timeless overcoat executed in a 60% wool, 40% polyester blend for the perfect balance of warmth and structure. Single-breasted with notch lapels, two welt pockets, and a fully lined interior. The relaxed, oversized cut gives a contemporary feel to a classic silhouette.', '60% wool overcoat. Single-breasted, fully lined. Contemporary oversized cut.', 379.99, NULL, 4, 3, 'KLS-JAK-003', 25, 'oversized-wool-blend-overcoat-1.avif', '[\"oversized-wool-blend-overcoat-1.avif\", \"oversized-wool-blend-overcoat-2.avif\", \"oversized-wool-blend-overcoat-3.avif\"]', '[\"XS\",\"S\",\"M\",\"L\",\"XL\"]', '[\"Camel\", \"Charcoal\", \"Cream\"]', NULL, 'women', 1, 0, 1, 12, 4.90, 38, NULL, 'coat,overcoat,wool,winter,classic', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:28:02'),
(10, 'Slim-Fit Tailored Trousers', 'slim-fit-tailored-trousers', 'Sharp slim-fit trousers cut from a premium stretch-wool blend (65% wool, 30% polyester, 5% elastane). Flat-front design with a mid-rise, side pockets and back welt pockets. Fully lined for smooth drape. Ideal for office to evening wear.', 'Stretch-wool blend slim fit trousers. Flat-front, fully lined. Office to evening.', 179.99, NULL, 5, 3, 'KLS-PNT-001', 60, 'slim-fit-tailored-trousers-1.avif', '[\"slim-fit-tailored-trousers-1.avif\", \"slim-fit-tailored-trousers-2.avif\", \"slim-fit-tailored-trousers-3.avif\"]', '[\"28\",\"30\",\"32\",\"34\",\"36\",\"38\"]', '[\"Black\", \"Blue\", \"Gray\"]', NULL, 'men', 0, 0, 1, 0, 4.60, 84, NULL, 'pants,trousers,slim,tailored,formal', NULL, NULL, '2026-05-17 21:02:23', '2026-05-18 10:10:19'),
(11, 'Wide-Leg Linen Pants', 'wide-leg-linen-pants', 'Easy, breezy wide-leg trousers in 100% European linen. The relaxed, palazzo-inspired cut flows beautifully with movement. Elasticated waistband with a tie-front detail. Perfect for warm-weather dressing.', '100% European linen. Wide-leg, elasticated waist with tie-front. Palazzo inspired.', 119.99, 89.99, 5, 1, 'LUX-PNT-002', 75, 'wide-leg-linen-pants-1.avif', '[\"wide-leg-linen-pants-1.avif\", \"wide-leg-linen-pants-2.avif\", \"wide-leg-linen-pants-3.avif\", \"wide-leg-linen-pants-4.avif\"]', '[\"XS\",\"S\",\"M\",\"L\",\"XL\"]', '[\"Black\", \"Blue\", \"Cream\", \"White\"]', '', 'unisex', 0, 1, 1, 3, 4.70, 56, NULL, 'pants,linen,wide-leg,summer,relaxed', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:02:45'),
(12, 'Cargo Utility Pants', 'cargo-utility-pants', 'Contemporary take on the cargo pant in durable 100% cotton ripstop. Six functional pockets — two front, two back, two cargo — with clean flap closures. Tapered ankle for a modern silhouette. Adjustable waist tabs for a precise fit.', 'Cotton ripstop cargo pants. Six functional pockets, tapered ankle.', 139.99, NULL, 5, 2, 'URB-PNT-003', 90, 'cargo-utility-pants-1.avif', '[\"cargo-utility-pants-1.avif\", \"cargo-utility-pants-2.avif\", \"cargo-utility-pants-3.avif\", \"cargo-utility-pants-4.avif\"]', '[\"28\",\"30\",\"32\",\"34\",\"36\"]', '[\"Black\", \"Brown\", \"Gray\", \"Green\"]', '', 'unisex', 1, 1, 1, 5, 4.50, 109, NULL, 'pants,cargo,utility,streetwear,casual', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:28:04'),
(13, 'Classic Leather Low-Top Sneaker', 'classic-leather-low-top-sneaker', 'A timeless low-profile sneaker in buttery soft full-grain leather. Clean, minimal design with a vulcanized rubber sole and tonal laces. Features a cushioned insole and padded collar for all-day comfort. The sneaker that goes with everything.', 'Full-grain leather, vulcanized rubber sole. Minimal, timeless design.', 189.99, NULL, 7, 3, 'KLS-SNK-001', 55, 'classic-leather-low-top-sneaker-1.avif', '[\"classic-leather-low-top-sneaker-1.avif\", \"classic-leather-low-top-sneaker-2.avif\"]', '[\"38\",\"39\",\"40\",\"41\",\"42\",\"43\",\"44\",\"45\"]', '[\"Black\", \"Brown\"]', '', 'men', 1, 0, 1, 3, 4.80, 167, NULL, 'sneakers,leather,classic,minimal', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 16:58:59'),
(14, 'Performance Running Sneaker', 'performance-running-sneaker', 'Engineered for runners, built for style. Features a breathable engineered mesh upper, responsive foam midsole for energy return, and a multi-directional rubber outsole for grip. Reflective details for safety. Lightweight at just 280g.', 'Engineered mesh, responsive foam midsole. Lightweight 280g. Reflective details.', 229.99, 189.99, 7, 4, 'AFX-SNK-002', 40, 'performance-running-sneaker-1.avif', '[\"performance-running-sneaker-1.avif\", \"performance-running-sneaker-2.avif\", \"performance-running-sneaker-3.avif\"]', '[\"38\",\"39\",\"40\",\"41\",\"42\",\"43\",\"44\",\"45\",\"46\"]', '[\"Black\", \"Light Blue\", \"Orange\"]', '', 'unisex', 1, 1, 1, 3, 4.70, 93, NULL, 'sneakers,running,athletic,performance', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 16:59:07'),
(15, 'High-Top Canvas Street Sneaker', 'high-top-canvas-street-sneaker', 'A street-ready high-top in heavyweight canvas with a vulcanized rubber sole. Features a padded ankle collar, metal eyelets, flat laces. Classic silhouette with a fresh colorblock approach. Rubber toe cap for added protection.', 'Heavyweight canvas high-top. Padded ankle collar, metal eyelets.', 109.99, NULL, 7, 2, 'URB-SNK-003', 70, 'high-top-canvas-street-sneaker-1.avif', '[\"high-top-canvas-street-sneaker-1.avif\", \"high-top-canvas-street-sneaker-2.avif\"]', '[\"37\",\"38\",\"39\",\"40\",\"41\",\"42\",\"43\",\"44\",\"45\"]', '[\"Black\", \"Brown\"]', '', 'unisex', 0, 1, 1, 0, 4.40, 78, NULL, 'sneakers,canvas,high-top,streetwear', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 16:59:37'),
(16, 'Suede Chelsea Boot', 'suede-chelsea-boot', 'Premium suede Chelsea boot with an elastic gore panel for easy slip-on wear. Stacked leather heel, almond toe, and a durable rubber lug sole. Treated with water-resistant coating. The perfect transition boot from season to season.', 'Premium suede Chelsea boot. Elastic gore, stacked heel, lug sole.', 299.99, NULL, 6, 3, 'KLS-BT-001', 35, 'suede-chelsea-boot-1.avif', '[\"suede-chelsea-boot-1.avif\", \"suede-chelsea-boot-2.avif\"]', '[\"38\",\"39\",\"40\",\"41\",\"42\",\"43\",\"44\",\"45\"]', '[\"Black\", \"Brown\"]', 'lether', 'men', 1, 0, 1, 9, 5.00, 2, NULL, 'boots,chelsea,suede,premium', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:28:24'),
(17, 'Structured Leather Tote Bag', 'structured-leather-tote-bag', 'A sophisticated tote bag in full-grain vegetable-tanned leather that develops a beautiful patina over time. Roomy main compartment with a zip closure, interior zip pocket and two open pockets. Carry handles with a 25cm drop. Includes a removable zip pouch.', 'Full-grain vegetable-tanned leather. Zip closure, removable zip pouch.', 349.99, NULL, 8, 3, 'KLS-BAG-001', 28, 'structured-leather-tote-bag-1.avif', '[\"structured-leather-tote-bag-1.avif\", \"structured-leather-tote-bag-2.avif\"]', '[\"One Size\"]', '[\"Black\", \"Brown\"]', '', 'unisex', 1, 0, 1, 2, 4.90, 41, NULL, 'bag,tote,leather,accessories', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:01:49'),
(18, 'Reversible Wool Beanie', 'reversible-wool-beanie', 'Crafted from 100% merino wool, this reversible beanie offers two looks in one. Fine-knit construction for a sleek fit, with a ribbed fold-up cuff. Naturally temperature-regulating — warm without the bulk.', '100% merino wool, reversible. Fine-knit, ribbed cuff. Temperature-regulating.', 69.99, NULL, 8, 1, 'LUX-ACC-002', 150, 'reversible-wool-beanie-1.avif', '[\"reversible-wool-beanie-1.avif\", \"reversible-wool-beanie-2.avif\", \"reversible-wool-beanie-3.avif\", \"reversible-wool-beanie-4.avif\"]', '[\"One Size\"]', '[\"Black\", \"Gray\", \"Green\", \"Purple\"]', NULL, 'unisex', 0, 1, 1, 6, 4.60, 88, NULL, 'beanie,hat,wool,accessories,winter', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:01:24'),
(19, 'Woven Leather Belt', 'woven-leather-belt', 'Expertly crafted woven leather belt with a polished gunmetal buckle. Full-grain leather strips are hand-woven for texture and durability. 3.5cm width. Fits waist sizes 70–110cm with ample adjustment holes.', 'Hand-woven full-grain leather. Gunmetal buckle. 3.5cm width.', 89.99, NULL, 8, 3, 'KLS-ACC-003', 80, 'woven-leather-belt-1.avif', '[\"woven-leather-belt-1.avif\", \"woven-leather-belt-2.avif\", \"woven-leather-belt-3.avif\"]', '[\"S (70-80cm)\",\"M (80-90cm)\",\"L (90-100cm)\",\"XL (100-110cm)\"]', '[\"Black\", \"Brown\", \"Wheat\"]', NULL, 'unisex', 0, 0, 1, 0, 4.70, 63, NULL, 'belt,leather,woven,accessories', NULL, NULL, '2026-05-17 21:02:23', '2026-05-18 10:10:19'),
(20, 'Polarized Aviator Sunglasses', 'polarized-aviator-sunglasses', 'Classic aviator-style sunglasses with polarized UV400 lenses for superior eye protection. Lightweight titanium frame in a timeless silhouette. Spring hinges for a comfortable, secure fit. Includes a premium hard case and cleaning cloth.', 'Polarized UV400 lenses. Titanium frame, spring hinges. Classic aviator.', 159.99, 129.99, 8, 5, 'NRD-ACC-004', 95, 'polarized-aviator-sunglasses-1.avif', '[\"polarized-aviator-sunglasses-1.avif\", \"polarized-aviator-sunglasses-2.avif\", \"polarized-aviator-sunglasses-3.avif\"]', '[\"One Size\"]', '[\"Black\", \"Blue\", \"Gold\"]', NULL, 'unisex', 1, 0, 1, 1, 4.80, 115, NULL, 'sunglasses,aviator,polarized,accessories', NULL, NULL, '2026-05-17 21:02:23', '2026-06-01 17:02:30'),
(22, 'Sweatsuit', 'sweatsuit', 'Girls\' Daily Casual Outing Fashion Printed Bow Pattern Drop Shoulder Stand Collar Long Sleeve Sweatshirt and Long Pants 2pcs Set, Large Sweatshirt and Long Pants Set for Girls, Autumn/Winter, Perfect for Outdoor', 'half-zip sweatshirt and sweatpants set', 190.00, 150.00, 4, 1, 'LUX_SUX_011', 44, '244aec54-d783-41cc-9e1b-3feb00099d9c-16efa7c03067.avif', '{\"Blue\":[\"s-van-i-blue-7b71a45bf9a1.avif\",\"s-van-i-blue-1f404597caa7.avif\",\"s-van-i-blue-41dd74ad236a.avif\"],\"Red\":[\"s-van-i-red-4fa406baf61f.avif\",\"s-van-i-red-ecc2f73977d7.avif\",\"s-van-i-red-885e53a4658e.avif\"],\"Green\":[\"s-van-i-green-60925dcbd746.avif\",\"s-van-i-green-571e971153f8.avif\",\"s-van-i-green-a99bf7f9f1ec.avif\"],\"Pink\":[\"s-van-i-pink-3f5d42ac47f0.avif\",\"s-van-i-pink-5d2d06451b8d.avif\",\"s-van-i-pink-70a7a8d14720.avif\"]}', '[\"XS\",\"S\",\"M\",\"L\",\"XL\",\"XXL\"]', '[\"Red\",\"Blue\",\"Green\",\"Pink\"]', 'coton', 'women', 0, 0, 1, 13, 0.00, 0, NULL, 'cotton', NULL, NULL, '2026-05-18 20:38:45', '2026-06-01 14:20:48'),
(25, 'Girls\' Black Faux Denim Trousers', 'girls-black-faux-denim-trousers', 'Girls\' Faux Denim Faux Denim - Girls\' Black Faux Denim Trousers, Side-Pocket Design, Convenient And Practical, Cherry Embroidery Detail, Girly Cute Style, Suitable for Ages 5-15', '', 200.00, 150.00, 5, 4, 'LUX_SUX_0100', 21, '71ee31c0-95a2-4a80-a0f8-54ebc39f8925-f751241f63ac.avif', '{\"Gray\":[\"girls-black-faux-denim-trousers-gray-134ff1bfdae0.avif\",\"girls-black-faux-denim-trousers-gray-beb5f4ec5130.avif\",\"girls-black-faux-denim-trousers-gray-a9ee7ad41744.avif\"]}', '[\"6-7\",\"8-9\",\"10-11\",\"12-13\"]', '[\"Gray\"]', 'coton', 'kids', 0, 1, 1, 4, 0.00, 0, NULL, 'Girls, Faux ,Denim ,Faux Denim', NULL, NULL, '2026-06-01 17:15:01', '2026-06-01 17:19:40'),
(26, 'Classic Loose Fit Wide Leg Pants', 'classic-loose-fit-wide-leg-pants', 'Boys\' Non-Stretch Jeans - Classic Loose Fit Wide Leg Pants, Mid-Rise Belt Loops for Everyday & Formal Outfits - Machine Washable All-Season Casual Trousers for & Preteen Boys, Relaxed Style, Trendy Design, Quality Stitching, Kids\' Clothing', 'Boys\' Non-Stretch Jeans - Classic Loose Fit Wide Leg Pants, Mid-Rise Belt Loops for Everyday & Formal Outfits', 180.00, NULL, 5, 1, 'LUX_SUX_20', 30, 'classic-loose-fit-wide-leg-pants-blue-f94e02054d26.avif', '{\"Blue\":[\"classic-loose-fit-wide-leg-pants-blue-f94e02054d26.avif\",\"classic-loose-fit-wide-leg-pants-blue-b6fc5434e5ad.avif\",\"classic-loose-fit-wide-leg-pants-blue-aeef1778be98.avif\"]}', '[\"6-7\",\"8-9\",\"-10-11\",\"-12-13\"]', '[\"Blue\"]', 'jeans', 'kids', 0, 0, 1, 8, 0.00, 0, NULL, 'jeans,pants', NULL, NULL, '2026-06-01 17:19:11', '2026-06-01 17:22:10');

-- --------------------------------------------------------

--
-- Table structure for table `product_genders`
--

DROP TABLE IF EXISTS `product_genders`;
CREATE TABLE `product_genders` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_genders`
--

INSERT INTO `product_genders` (`id`, `name`, `slug`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Men', 'men', 1, 1, '2026-05-27 19:14:57'),
(2, 'Women', 'women', 2, 1, '2026-05-27 19:14:57'),
(3, 'Unisex', 'unisex', 3, 1, '2026-05-27 19:14:57'),
(4, 'Kids', 'kids', 4, 1, '2026-05-27 19:14:57');

-- --------------------------------------------------------

--
-- Table structure for table `product_ratings`
--

DROP TABLE IF EXISTS `product_ratings`;
CREATE TABLE `product_ratings` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `review` text DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_ratings`
--

INSERT INTO `product_ratings` (`id`, `product_id`, `user_id`, `rating`, `review`, `is_approved`, `created_at`) VALUES
(1, 1, 1, 5, 'Absolutely love this tee! The fabric is incredibly soft and it washes beautifully. Perfect fit.', 1, '2026-05-17 21:02:23'),
(2, 1, 2, 4, 'Great quality for the price. Sizing runs slightly large, went down one size.', 1, '2026-05-17 21:02:23'),
(3, 4, 1, 5, 'Best hoodie I have ever owned. The fleece weight is perfect — not too thin, not too bulky.', 1, '2026-05-17 21:02:23'),
(4, 4, 3, 5, 'Bought in charcoal and immediately ordered chocolate brown too. Worth every penny.', 1, '2026-05-17 21:02:23'),
(5, 13, 2, 5, 'These are my go-to sneakers now. Look great dressed up or casual.', 1, '2026-05-17 21:02:23'),
(6, 7, 3, 5, 'The leather quality is outstanding. Has already aged beautifully after 6 months of wear.', 1, '2026-05-17 21:02:23'),
(7, 16, 1, 5, 'Perfect Chelsea boots. Comfortable from day one, which is rare for leather shoes.', 1, '2026-05-17 21:02:23');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `google_id` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `country` varchar(50) DEFAULT 'US',
  `zip_code` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `email_verified` tinyint(1) DEFAULT 0,
  `newsletter` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `first_name`, `last_name`, `email`, `password`, `google_id`, `phone`, `avatar`, `address`, `city`, `country`, `zip_code`, `is_active`, `email_verified`, `newsletter`, `created_at`, `updated_at`) VALUES
(1, 'Emma', 'Johnson', 'emma@example.com', '$2y$10$pKA524fhmE0mVshvGCEw.OvDcAACMf25KhVtvXQMeASGYx6yLVpHy', NULL, '+1-555-0101', NULL, '123 Fashion Ave', 'New York', 'US', '10001', 1, 0, 1, '2026-05-17 21:02:23', '2026-05-17 21:02:23'),
(2, 'James', 'Williams', 'james@example.com', '$2y$10$pKA524fhmE0mVshvGCEw.OvDcAACMf25KhVtvXQMeASGYx6yLVpHy', NULL, '+1-555-0102', NULL, '456 Style Street', 'Los Angeles', 'US', '90001', 1, 0, 0, '2026-05-17 21:02:23', '2026-05-17 21:02:23'),
(3, 'Sophie', 'Brown', 'sophie@example.com', '$2y$10$pKA524fhmE0mVshvGCEw.OvDcAACMf25KhVtvXQMeASGYx6yLVpHy', NULL, '+1-555-0103', NULL, '789 Luxe Boulevard', 'Chicago', 'US', '60601', 1, 0, 1, '2026-05-17 21:02:23', '2026-05-17 21:02:23');

-- --------------------------------------------------------

--
-- Table structure for table `wishlist`
--

DROP TABLE IF EXISTS `wishlist`;
CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `wishlist`
--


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
-- Indexes for table `banners`
--
ALTER TABLE `banners`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `brands`
--
ALTER TABLE `brands`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_cart_user` (`user_id`),
  ADD KEY `idx_cart_session` (`session_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_status` (`status`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_password_resets_token` (`token_hash`),
  ADD KEY `idx_password_resets_user` (`user_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `brand_id` (`brand_id`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_featured` (`is_featured`),
  ADD KEY `idx_products_active` (`is_active`);

--
-- Indexes for table `product_genders`
--
ALTER TABLE `product_genders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `product_ratings`
--
ALTER TABLE `product_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_review` (`product_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `google_id` (`google_id`);

--
-- Indexes for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_wishlist` (`user_id`,`product_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_wishlist_user` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `banners`
--
ALTER TABLE `banners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `brands`
--
ALTER TABLE `brands`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `newsletter_subscribers`
--
ALTER TABLE `newsletter_subscribers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `product_genders`
--
ALTER TABLE `product_genders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `product_ratings`
--
ALTER TABLE `product_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wishlist`
--
ALTER TABLE `wishlist`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `categories`
--
ALTER TABLE `categories`
  ADD CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;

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
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `products_ibfk_2` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `product_ratings`
--
ALTER TABLE `product_ratings`
  ADD CONSTRAINT `product_ratings_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_ratings_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `wishlist`
--
ALTER TABLE `wishlist`
  ADD CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
-- --------------------------------------------------------
-- Recalculate product rating aggregates (demo data only)
-- --------------------------------------------------------
UPDATE `products` p SET
  `rating_avg`   = COALESCE((SELECT AVG(`rating`) FROM `product_ratings` r WHERE r.`product_id` = p.`id`), 0),
  `rating_count` = (SELECT COUNT(*) FROM `product_ratings` r WHERE r.`product_id` = p.`id`);

-- --------------------------------------------------------
-- Keep the demo orders "fresh": spread them over the last months relative to
-- the import date, so the dashboard revenue chart (last 6 months) always has data.
-- --------------------------------------------------------
UPDATE `orders` SET `created_at` = NOW() - INTERVAL 4 MONTH, `updated_at` = NOW() - INTERVAL 4 MONTH WHERE `id` = 1;
UPDATE `orders` SET `created_at` = NOW() - INTERVAL 2 MONTH, `updated_at` = NOW() - INTERVAL 2 MONTH WHERE `id` = 2;
UPDATE `orders` SET `created_at` = NOW() - INTERVAL 9 DAY,   `updated_at` = NOW() - INTERVAL 9 DAY   WHERE `id` = 3;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
