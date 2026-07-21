-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jul 16, 2026 at 09:08 PM
-- Server version: 10.11.18-MariaDB
-- PHP Version: 8.4.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ktqagbbg_hater`
--

-- --------------------------------------------------------

--
-- Table structure for table `api_keys`
--

CREATE TABLE `api_keys` (
  `id` int(11) NOT NULL,
  `key_name` varchar(100) NOT NULL,
  `api_key_hash` varchar(255) NOT NULL,
  `api_secret_hash` varchar(255) NOT NULL,
  `owner` varchar(100) NOT NULL,
  `permissions` enum('read','write','admin') DEFAULT 'read',
  `status` enum('active','revoked','expired') DEFAULT 'active',
  `expiry_date` date NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `usage_count` int(11) DEFAULT 0,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `revoked_at` timestamp NULL DEFAULT NULL,
  `revoked_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bills`
--

CREATE TABLE `bills` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `bill_number` varchar(50) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `gst_rate` decimal(5,2) DEFAULT 18.00,
  `gst_amount` decimal(12,2) NOT NULL,
  `cgst_amount` decimal(12,2) NOT NULL,
  `sgst_amount` decimal(12,2) NOT NULL,
  `discount` decimal(12,2) DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) DEFAULT 0.00,
  `payment_method` enum('cash','card','upi','netbanking','wallet') DEFAULT 'cash',
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('unpaid','partial','paid','cancelled') DEFAULT 'unpaid',
  `bill_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `bills`
--

INSERT INTO `bills` (`id`, `booking_id`, `bill_number`, `subtotal`, `gst_rate`, `gst_amount`, `cgst_amount`, `sgst_amount`, `discount`, `total_amount`, `paid_amount`, `payment_method`, `transaction_id`, `status`, `bill_date`, `created_at`) VALUES
(1, 1, 'BILL-20260617-0378B1', 1500.00, 18.00, 270.00, 135.00, 135.00, 0.00, 1770.00, 1770.00, 'cash', '', 'paid', '2026-06-17', '2026-06-16 19:45:20'),
(2, 1, 'BILL-20260617-70229E', 1500.00, 18.00, 270.00, 135.00, 135.00, 0.00, 1770.00, 1770.00, 'cash', '', 'paid', '2026-06-17', '2026-06-16 19:45:27'),
(3, 2, 'BILL-20260619-A6FAFF', 2500.00, 18.00, 450.00, 225.00, 225.00, 0.00, 2950.00, 2950.00, 'cash', '', 'paid', '2026-06-19', '2026-06-18 20:15:54'),
(4, 3, 'BILL-20260619-D2C484', 2500.00, 18.00, 450.00, 225.00, 225.00, 0.00, 2950.00, 2950.00, 'cash', '', 'paid', '2026-06-19', '2026-06-18 21:43:25'),
(5, 4, 'BILL-20260621-D246D1', 3000.00, 18.00, 540.00, 270.00, 270.00, 0.00, 3540.00, 3540.00, 'upi', '', 'paid', '2026-06-21', '2026-06-20 20:12:29'),
(6, 5, 'BILL-20260621-B72268', 22500.00, 18.00, 4050.00, 2025.00, 2025.00, 0.00, 26550.00, 26550.00, 'cash', '', 'paid', '2026-06-21', '2026-06-20 20:35:07'),
(7, 6, 'BILL-20260714-3A81BF', 8000.00, 18.00, 1440.00, 720.00, 720.00, 0.00, 9440.00, 0.00, 'cash', NULL, 'unpaid', '2026-07-14', '2026-07-14 11:50:11'),
(8, 6, 'BILL-20260714-2A4D95', 8000.00, 18.00, 1440.00, 720.00, 720.00, 0.00, 9440.00, 0.00, 'cash', NULL, 'unpaid', '2026-07-14', '2026-07-14 11:50:26');

-- --------------------------------------------------------

--
-- Table structure for table `bill_items`
--

CREATE TABLE `bill_items` (
  `id` int(11) NOT NULL,
  `bill_id` int(11) NOT NULL,
  `description` varchar(255) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `item_type` enum('room','food','service','tax','other') DEFAULT 'other',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `bill_items`
--

INSERT INTO `bill_items` (`id`, `bill_id`, `description`, `quantity`, `unit_price`, `total_price`, `item_type`, `created_at`) VALUES
(1, 1, 'Room Charges', 1, 1500.00, 1500.00, 'room', '2026-06-16 19:45:20'),
(2, 2, 'Room Charges', 1, 1500.00, 1500.00, 'room', '2026-06-16 19:45:27'),
(3, 3, 'Room Charges', 1, 2500.00, 2500.00, 'room', '2026-06-18 20:15:54'),
(4, 4, 'Room Charges', 1, 2500.00, 2500.00, 'room', '2026-06-18 21:43:25'),
(5, 5, 'Room Charges', 2, 1500.00, 3000.00, 'room', '2026-06-20 20:12:29'),
(6, 6, 'Room Charges', 9, 2500.00, 22500.00, 'room', '2026-06-20 20:35:07'),
(7, 7, 'Room Charges', 2, 4000.00, 8000.00, 'room', '2026-07-14 11:50:11'),
(8, 8, 'Room Charges', 2, 4000.00, 8000.00, 'room', '2026-07-14 11:50:26');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `adults` int(11) DEFAULT 1,
  `children` int(11) DEFAULT 0,
  `total_amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) DEFAULT 0.00,
  `payment_status` enum('pending','partial','paid','refunded') DEFAULT 'pending',
  `booking_status` enum('confirmed','checked_in','checked_out','cancelled') DEFAULT 'confirmed',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `guest_id`, `room_id`, `check_in`, `check_out`, `adults`, `children`, `total_amount`, `paid_amount`, `payment_status`, `booking_status`, `created_by`, `created_at`) VALUES
(1, 1, 1, '2026-06-17', '2026-06-18', 1, 0, 1500.00, 0.00, 'pending', 'checked_out', 1, '2026-06-16 19:44:28'),
(2, 2, 2, '2026-06-19', '2026-06-19', 1, 0, 0.00, 0.00, 'pending', 'checked_out', 1, '2026-06-18 20:15:23'),
(3, 3, 2, '2026-06-19', '2026-06-20', 1, 0, 2500.00, 0.00, 'pending', 'checked_out', 1, '2026-06-18 21:43:08'),
(4, 4, 1, '2026-06-21', '2026-06-23', 1, 0, 3000.00, 0.00, 'pending', 'checked_out', 1, '2026-06-20 20:12:07'),
(5, 5, 2, '2026-06-21', '2026-06-30', 1, 0, 22500.00, 0.00, 'pending', 'checked_out', 1, '2026-06-20 20:34:39'),
(6, 6, 5, '2026-07-13', '2026-07-15', 1, 0, 8000.00, 0.00, 'pending', 'checked_out', 1, '2026-07-12 10:26:09');

-- --------------------------------------------------------

--
-- Stand-in structure for view `daily_payment_summary`
-- (See below for the actual view)
--
CREATE TABLE `daily_payment_summary` (
`payment_date` date
,`total_transactions` bigint(21)
,`total_successful` decimal(34,2)
,`total_failed` decimal(34,2)
,`total_refunded` decimal(34,2)
,`unique_bills_paid` bigint(21)
);

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `expense_date` date NOT NULL,
  `payment_method` enum('cash','card','upi','bank_transfer','cheque') DEFAULT 'cash',
  `bill_number` varchar(100) DEFAULT NULL,
  `vendor_name` varchar(200) DEFAULT NULL,
  `gst_amount` decimal(12,2) DEFAULT 0.00,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `food_categories`
--

CREATE TABLE `food_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `food_categories`
--

INSERT INTO `food_categories` (`id`, `name`, `description`, `status`, `created_at`) VALUES
(1, 'Breakfast', 'Morning breakfast items', 'active', '2026-06-16 19:23:09'),
(2, 'Lunch', 'Lunch menu items', 'active', '2026-06-16 19:23:09'),
(3, 'Dinner', 'Dinner specialties', 'active', '2026-06-16 19:23:09'),
(4, 'Snacks', 'Evening snacks and beverages', 'active', '2026-06-16 19:23:09'),
(5, 'Desserts', 'Sweet dishes and desserts', 'active', '2026-06-16 19:23:09'),
(6, 'Beverages', 'Hot and cold drinks', 'active', '2026-06-16 19:23:09');

-- --------------------------------------------------------

--
-- Table structure for table `food_items`
--

CREATE TABLE `food_items` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `cost_price` decimal(10,2) DEFAULT 0.00,
  `image` varchar(255) DEFAULT NULL,
  `is_veg` tinyint(1) DEFAULT 1,
  `status` enum('available','unavailable') DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `food_items`
--

INSERT INTO `food_items` (`id`, `category_id`, `name`, `description`, `price`, `cost_price`, `image`, `is_veg`, `status`, `created_at`) VALUES
(1, 1, 'Masala Dosa', 'Crispy rice crepe with potato filling', 120.00, 40.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(2, 1, 'Idli Sambar', 'Steamed rice cakes with lentil soup', 80.00, 25.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(3, 1, 'Poha', 'Flattened rice with spices and peanuts', 60.00, 20.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(4, 2, 'Veg Thali', 'Complete vegetarian meal with rice, roti, dal, sabzi', 250.00, 100.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(5, 2, 'Chicken Biryani', 'Aromatic rice with tender chicken pieces', 350.00, 150.00, NULL, 0, 'available', '2026-06-16 19:23:09'),
(6, 2, 'Paneer Butter Masala', 'Cottage cheese in rich tomato gravy', 280.00, 120.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(7, 3, 'Butter Chicken', 'Tandoori chicken in buttery tomato gravy', 400.00, 180.00, NULL, 0, 'available', '2026-06-16 19:23:09'),
(8, 3, 'Dal Makhani', 'Creamy black lentils', 220.00, 80.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(9, 4, 'Samosa', 'Crispy pastry with spiced potato filling', 30.00, 10.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(10, 4, 'Vada Pav', 'Spiced potato fritter in bun', 40.00, 15.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(11, 5, 'Gulab Jamun', 'Sweet milk solids in sugar syrup', 80.00, 30.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(12, 5, 'Rasmalai', 'Soft cheese patties in sweetened milk', 120.00, 50.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(14, 6, 'Cold Coffee', 'Iced coffee with cream', 100.00, 35.00, NULL, 1, 'available', '2026-06-16 19:23:09'),
(17, 6, 'Raj Giri', '', 223.00, 119.00, 'uploads/food/food_6a346715630154.62405054.png', 1, 'available', '2026-06-18 21:45:57');

-- --------------------------------------------------------

--
-- Table structure for table `food_orders`
--

CREATE TABLE `food_orders` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) DEFAULT NULL,
  `guest_id` int(11) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `order_type` enum('dine_in','room_service','takeaway') DEFAULT 'room_service',
  `total_amount` decimal(12,2) NOT NULL,
  `gst_amount` decimal(12,2) DEFAULT 0.00,
  `discount` decimal(10,2) DEFAULT 0.00,
  `final_amount` decimal(12,2) NOT NULL,
  `payment_status` enum('pending','paid') DEFAULT 'pending',
  `order_status` enum('placed','preparing','ready','delivered','cancelled') DEFAULT 'placed',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `food_orders`
--

INSERT INTO `food_orders` (`id`, `booking_id`, `guest_id`, `room_id`, `order_type`, `total_amount`, `gst_amount`, `discount`, `final_amount`, `payment_status`, `order_status`, `created_at`) VALUES
(1, NULL, NULL, NULL, 'room_service', 2760.00, 496.80, 0.00, 3256.80, 'paid', 'delivered', '2026-06-18 20:52:46'),
(2, 3, 3, 2, 'room_service', 12300.00, 2214.00, 0.00, 14514.00, 'paid', 'placed', '2026-06-18 21:43:50'),
(3, NULL, NULL, NULL, 'dine_in', 3200.00, 576.00, 0.00, 3776.00, 'pending', 'placed', '2026-06-20 20:32:01'),
(4, NULL, NULL, NULL, 'room_service', 480.00, 86.40, 0.00, 566.40, 'pending', 'placed', '2026-06-21 13:18:41'),
(5, 5, 5, 2, 'room_service', 869.00, 156.42, 0.00, 1025.42, 'paid', 'placed', '2026-06-21 17:20:13'),
(6, NULL, NULL, NULL, 'room_service', 9999999999.99, 9999999999.99, 0.00, 9999999999.99, 'paid', 'ready', '2026-06-21 18:42:50');

-- --------------------------------------------------------

--
-- Table structure for table `food_order_items`
--

CREATE TABLE `food_order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `food_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `special_instructions` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `food_order_items`
--

INSERT INTO `food_order_items` (`id`, `order_id`, `food_item_id`, `quantity`, `unit_price`, `total_price`, `special_instructions`) VALUES
(1, 1, 1, 23, 120.00, 2760.00, ''),
(2, 2, 14, 123, 100.00, 12300.00, ''),
(3, 3, 7, 8, 400.00, 3200.00, ''),
(4, 4, 10, 12, 40.00, 480.00, ''),
(5, 5, 14, 2, 100.00, 200.00, ''),
(6, 5, 17, 3, 223.00, 669.00, ''),
(7, 6, 10, -1, 40.00, 99999999.99, '');

-- --------------------------------------------------------

--
-- Table structure for table `gst_reports`
--

CREATE TABLE `gst_reports` (
  `id` int(11) NOT NULL,
  `report_period` varchar(50) NOT NULL,
  `report_type` enum('monthly','quarterly','yearly') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_sales` decimal(12,2) NOT NULL,
  `total_purchases` decimal(12,2) NOT NULL,
  `cgst_collected` decimal(12,2) DEFAULT 0.00,
  `sgst_collected` decimal(12,2) DEFAULT 0.00,
  `igst_collected` decimal(12,2) DEFAULT 0.00,
  `cgst_paid` decimal(12,2) DEFAULT 0.00,
  `sgst_paid` decimal(12,2) DEFAULT 0.00,
  `igst_paid` decimal(12,2) DEFAULT 0.00,
  `net_gst_payable` decimal(12,2) DEFAULT 0.00,
  `status` enum('draft','filed','paid') DEFAULT 'draft',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `guests`
--

CREATE TABLE `guests` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `id_proof_type` varchar(50) DEFAULT NULL,
  `id_proof_number` varchar(100) DEFAULT NULL,
  `nationality` varchar(50) DEFAULT 'Indian',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `guests`
--

INSERT INTO `guests` (`id`, `full_name`, `email`, `phone`, `address`, `id_proof_type`, `id_proof_number`, `nationality`, `created_at`) VALUES
(1, 'raj', 'rg8947012ghma@gmail.com', '7777954183', 'Gida sr', 'Aadhar', '330867655394', 'Indian', '2026-06-16 19:44:28'),
(2, 'enk', 'rhgh@gmail.com', '8707837574', 'rg78488@gmail.com', 'Aadhar', '330867655394', 'Indian', '2026-06-18 20:15:23'),
(3, 'raj', 'rg829@gmail.com', '8787979722', 'rdgdn', 'Aadhar', '2329377229', 'Indian', '2026-06-18 21:43:08'),
(4, '7t8879', 'rg@gmail.com', '7777954183', 'sbdjk', 'Aadhar', '678987678967n', 'Indian', '2026-06-20 20:12:07'),
(5, '2e2qwe', 'rg@gmail.com', 'r32345633', '', 'Aadhar', '5432117756543423', 'Indian', '2026-06-20 20:34:39'),
(6, 'Raj Giri', 'rg894710@gmail.com', '8707837574', 'Gida see', 'Aadhar', '330867655394', 'Indian', '2026-07-12 10:26:09');

-- --------------------------------------------------------

--
-- Table structure for table `hotels`
--

CREATE TABLE `hotels` (
  `id` int(11) NOT NULL,
  `name` varchar(200) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `gst_number` varchar(50) DEFAULT NULL,
  `logo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `hotels`
--

INSERT INTO `hotels` (`id`, `name`, `address`, `phone`, `email`, `gst_number`, `logo`, `created_at`) VALUES
(1, 'Royal Hotel & Resorts', '123 Main Street, City Center', '9876543210', 'info@royalhotel.com', '27AABCU9603R1ZM', 'uploads/logo/hotel_logo_6a36f0b45f392.png', '2026-06-16 19:23:09');

-- --------------------------------------------------------

--
-- Table structure for table `income`
--

CREATE TABLE `income` (
  `id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `income_date` date NOT NULL,
  `payment_method` enum('cash','card','upi','bank_transfer','wallet') DEFAULT 'cash',
  `reference_number` varchar(100) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `type` enum('salary','booking','order','bill','system','payment') NOT NULL,
  `title` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `sent_via` enum('app','sms','email') DEFAULT 'app',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_logs`
--

CREATE TABLE `payment_logs` (
  `id` int(11) NOT NULL,
  `reference_id` int(11) DEFAULT NULL,
  `reference_type` enum('booking','bill','salary','subscription') NOT NULL,
  `gateway` varchar(50) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'INR',
  `status` enum('initiated','success','failed','refunded') DEFAULT 'initiated',
  `gateway_response` text DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `code` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `name`, `code`, `description`, `icon`, `is_active`, `sort_order`, `created_at`) VALUES
(1, 'UPI', 'upi', 'Unified Payments Interface', 'fa-mobile-alt', 1, 1, '2026-06-21 11:10:32'),
(2, 'Credit/Debit Card', 'card', 'Card payments', 'fa-credit-card', 1, 2, '2026-06-21 11:10:32'),
(3, 'Net Banking', 'netbanking', 'Internet banking', 'fa-university', 1, 3, '2026-06-21 11:10:32'),
(4, 'Wallet', 'wallet', 'Digital wallet', 'fa-wallet', 1, 4, '2026-06-21 11:10:32'),
(5, 'Cash', 'cash', 'Cash payment', 'fa-money-bill-wave', 1, 5, '2026-06-21 11:10:32'),
(6, 'Cheque', 'cheque', 'Cheque payment', 'fa-money-check', 1, 6, '2026-06-21 11:10:32'),
(7, 'Bank Transfer', 'bank_transfer', 'Direct bank transfer', 'fa-exchange-alt', 1, 7, '2026-06-21 11:10:32');

-- --------------------------------------------------------

--
-- Table structure for table `payment_orders`
--

CREATE TABLE `payment_orders` (
  `id` int(11) NOT NULL,
  `order_id` varchar(100) NOT NULL,
  `transaction_token` varchar(100) NOT NULL,
  `bill_id` int(11) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(10) DEFAULT 'INR',
  `status` enum('created','paid','failed','refunded','cancelled') DEFAULT 'created',
  `customer_name` varchar(100) DEFAULT NULL,
  `customer_email` varchar(100) DEFAULT NULL,
  `customer_phone` varchar(20) DEFAULT NULL,
  `payment_method` enum('upi','card','netbanking','wallet','cash','cheque','bank_transfer') DEFAULT 'cash',
  `description` text DEFAULT NULL,
  `payment_id` varchar(100) DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `payment_orders`
--

INSERT INTO `payment_orders` (`id`, `order_id`, `transaction_token`, `bill_id`, `amount`, `currency`, `status`, `customer_name`, `customer_email`, `customer_phone`, `payment_method`, `description`, `payment_id`, `transaction_id`, `paid_at`, `created_by`, `created_at`, `updated_at`) VALUES
(4, 'RHPAY_QR_20260621_D1151F97', 'e21b127a9755f0e1b415c668d149109cd5ff4a362df4ecb4', NULL, 1.00, 'INR', 'created', 'raj', 'rg894710@gmail.com', '8707837574', 'upi', 'royal', NULL, NULL, NULL, 1, '2026-06-21 11:37:53', '2026-06-21 11:37:53'),
(5, 'RHPAY_QR_20260621_D6A29AA3', 'a569930d34ebd9a3a48e4e62371f606f4db6245afedf9105', NULL, 1.00, 'INR', 'created', 'raj', 'rg894710@gmail.com', '8707837574', 'upi', 'royal', NULL, NULL, NULL, 1, '2026-06-21 11:39:22', '2026-06-21 11:39:22'),
(6, 'RHPAY_QR_20260621_DAF8F807', '1bed95fece9b746675fc724c6d045d5c5e43a4e28262f2d0', NULL, 1.00, 'INR', 'created', 'raj', 'rg894710@gmail.com', '8707837574', 'upi', 'royal', NULL, NULL, NULL, 1, '2026-06-21 11:40:31', '2026-06-21 11:40:31'),
(7, 'RHPAY_QR_20260621_E6927E14', '0ba262f3e117d1dbfae1d939cd0f3425777487bc4b581d9f', NULL, 1.00, 'INR', 'created', 'raj', 'rg894710@gmail.com', '8707837574', 'upi', 'royal', NULL, NULL, NULL, 1, '2026-06-21 11:43:37', '2026-06-21 11:43:37'),
(8, 'RHPAY_QR_20260621_357D7780', '1b8ed4a6bced99ce1b75b59ac62c2dfd053d7d6cefe1eb57', NULL, 1.00, 'INR', 'created', 'raj', 'rg894710@gmail.com', '8707837574', 'upi', 'royal', NULL, NULL, NULL, 1, '2026-06-21 12:04:39', '2026-06-21 12:04:39'),
(9, 'RHPAY_20260621_41CA5B80', 'dfa5d75e214d49e15f59d5ab6ea2f454b4b5f108a9818087', 6, 26550.00, 'INR', 'created', '2e2qwe', 'rg@gmail.com', 'r32345633', 'upi', 'Payment for Bill BILL-20260621-B72268', NULL, NULL, NULL, 1, '2026-06-21 12:07:56', '2026-06-21 12:07:56'),
(10, 'RHPAY_QR_20260621_55A5D79D', '2210fdcbb3e67880b7def52e35c04e0714a542ce7d3acc6f', NULL, 123.00, 'INR', 'created', 'ROYAL', 'RGB89@GMAIL.COM', '8707837574', 'upi', 'RAJ', NULL, NULL, NULL, 1, '2026-06-21 13:21:30', '2026-06-21 13:21:30'),
(11, 'RHPAY_QR_20260621_0457655A', 'ca12abedf5e948d38fd7565b9d1d76eea3070cf9a4418b0b', NULL, 1000.00, 'INR', 'created', 'Raj Giri', 'rg894710@gmail.com', '8707837574', 'upi', 'rg', NULL, NULL, NULL, 1, '2026-06-21 17:32:53', '2026-06-21 17:32:53'),
(12, 'RHPAY_20260714_2B168C23', '611ce314f42e29b05e09a83991fe5fbf66b31cd16b1f592a', 8, 9440.00, 'INR', 'created', 'Raj Giri', 'rg894710@gmail.com', '8707837574', 'upi', 'Payment for Bill BILL-20260714-2A4D95', NULL, NULL, NULL, 1, '2026-07-14 11:51:13', '2026-07-14 11:51:13'),
(13, 'RHPAY_QR_20260714_2E211CFE', 'bdd1a560b0866383aefa83a98e8dcf9d67edb7f088a1c89e', NULL, 1000.00, 'INR', 'created', 'raj', 'rg@gmail.com', '', 'upi', '232', NULL, NULL, NULL, 1, '2026-07-14 11:52:02', '2026-07-14 11:52:02'),
(14, 'RHPAY_20260714_511F4166', 'f229c30023f39089965d23e2c2274a5a8f565cacb3392636', 8, 9440.00, 'INR', 'created', 'Raj Giri', 'rg894710@gmail.com', '8707837574', 'upi', 'Payment for Bill BILL-20260714-2A4D95', NULL, NULL, NULL, 1, '2026-07-14 12:01:21', '2026-07-14 12:01:21'),
(15, 'RHPAY_QR_20260714_60B4411F', 'de70f88d386357bb88a8e7652e609dc3611d74c0f3022e51', NULL, 1000.00, 'INR', 'created', 'giddy', 'rg@gmail.com', '777944183', 'upi', '32', NULL, NULL, NULL, 1, '2026-07-14 12:05:31', '2026-07-14 12:05:31'),
(16, 'RHPAY_QR_20260714_6ACB73F5', '1a0b6c73d96c49ccde98640e1d9b81f2811ecafd25f8e684', NULL, 1.00, 'INR', 'created', 'giddy', 'rg@gmail.com', '777944183', 'upi', '32', NULL, NULL, NULL, 1, '2026-07-14 12:08:12', '2026-07-14 12:08:12'),
(17, 'RHPAY_20260714_5E9D1EA6', '82e362b5cdcd1dab4adeb8ddf2bd03193d8b24665c1b587c', 8, 9440.00, 'INR', 'created', 'Raj Giri', 'rg894710@gmail.com', '8707837574', 'upi', 'Payment for Bill BILL-20260714-2A4D95', NULL, NULL, NULL, 1, '2026-07-14 13:13:13', '2026-07-14 13:13:13'),
(18, 'RHPAY_20260714_89F168D7', '08259736d9d9eef3c92ed5f87486fad88b3f4a1cad3f6dd4', 8, 9440.00, 'INR', 'created', 'Raj Giri', 'rg894710@gmail.com', '8707837574', 'cash', 'Payment for Bill BILL-20260714-2A4D95', NULL, NULL, NULL, 1, '2026-07-14 13:24:47', '2026-07-14 13:24:47'),
(19, 'RHPAY_QR_20260715_022D3A52', '6557d3b6a5df0af604dff493f59cb90f5e392f5f9b1e823e', NULL, 1000.00, 'INR', 'created', 'Rh', '', '', 'upi', 'Raj', NULL, NULL, NULL, 1, '2026-07-15 11:33:54', '2026-07-15 11:33:54'),
(20, 'RHPAY_QR_20260715_05817377', 'cbba908b06c76efdd1f56143360a8a96560ef6ee92f710b2', NULL, 1000.00, 'INR', 'created', 'Rjaj', '', '', 'upi', 'Roaj', NULL, NULL, NULL, 1, '2026-07-15 11:34:48', '2026-07-15 11:34:48'),
(21, 'RHPAY_QR_20260715_0E946D4F', '3fce0dd9a33ae8ae5be838e0815b62f0e3694f644adbec09', NULL, 100.00, 'INR', 'created', 'Raj', '', '870787574', 'upi', '108', NULL, NULL, NULL, 1, '2026-07-15 11:37:13', '2026-07-15 11:37:13');

-- --------------------------------------------------------

--
-- Table structure for table `payment_settings`
--

CREATE TABLE `payment_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `payment_settings`
--

INSERT INTO `payment_settings` (`id`, `setting_key`, `setting_value`, `created_at`, `updated_at`) VALUES
(1, 'upi_id', '87078375741@ybl', '2026-06-21 12:06:59', '2026-07-14 12:08:54'),
(2, 'upi_payee_name', 'Royal Hotel', '2026-06-21 12:06:59', '2026-06-21 12:06:59');

-- --------------------------------------------------------

--
-- Table structure for table `rooms`
--

CREATE TABLE `rooms` (
  `id` int(11) NOT NULL,
  `hotel_id` int(11) DEFAULT NULL,
  `room_number` varchar(20) NOT NULL,
  `room_type` enum('single','double','suite','deluxe','family') DEFAULT 'single',
  `price_per_night` decimal(10,2) NOT NULL,
  `capacity` int(11) DEFAULT 2,
  `description` text DEFAULT NULL,
  `amenities` text DEFAULT NULL,
  `status` enum('available','occupied','maintenance','cleaning') DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `rooms`
--

INSERT INTO `rooms` (`id`, `hotel_id`, `room_number`, `room_type`, `price_per_night`, `capacity`, `description`, `amenities`, `status`, `created_at`) VALUES
(1, 1, '101', 'single', 1500.00, 1, 'Comfortable single room with city view', 'AC, TV, WiFi, Attached Bathroom', 'available', '2026-06-16 19:23:09'),
(2, 1, '102', 'double', 2500.00, 2, 'Spacious double room with balcony', 'AC, TV, WiFi, Mini Fridge, Attached Bathroom', 'available', '2026-06-16 19:23:09'),
(3, 1, '201', 'suite', 5000.00, 4, 'Luxury suite with living area', 'AC, TV, WiFi, Mini Bar, Jacuzzi, Living Room, Kitchenette', 'available', '2026-06-16 19:23:09'),
(4, 1, '202', 'deluxe', 3500.00, 2, 'Deluxe room with premium amenities', 'AC, Smart TV, WiFi, Mini Bar, Coffee Maker, Attached Bathroom', 'available', '2026-06-16 19:23:09'),
(5, 1, '301', 'family', 4000.00, 5, 'Family room with multiple beds', 'AC, TV, WiFi, Mini Fridge, Attached Bathroom, Extra Bed', 'available', '2026-06-16 19:23:09');

-- --------------------------------------------------------

--
-- Table structure for table `salary_payments`
--

CREATE TABLE `salary_payments` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `month` int(11) NOT NULL,
  `year` int(11) NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL,
  `hra` decimal(12,2) DEFAULT 0.00,
  `da` decimal(12,2) DEFAULT 0.00,
  `ta` decimal(12,2) DEFAULT 0.00,
  `overtime_amount` decimal(12,2) DEFAULT 0.00,
  `bonus` decimal(12,2) DEFAULT 0.00,
  `deductions` decimal(12,2) DEFAULT 0.00,
  `advance_deduction` decimal(12,2) DEFAULT 0.00,
  `pf_amount` decimal(12,2) DEFAULT 0.00,
  `esi_amount` decimal(12,2) DEFAULT 0.00,
  `tds_amount` decimal(12,2) DEFAULT 0.00,
  `gross_salary` decimal(12,2) NOT NULL,
  `net_salary` decimal(12,2) NOT NULL,
  `payment_date` date DEFAULT NULL,
  `payment_method` enum('cash','bank_transfer','cheque') DEFAULT 'bank_transfer',
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('pending','paid','failed') DEFAULT 'pending',
  `notification_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `salary_payments`
--

INSERT INTO `salary_payments` (`id`, `staff_id`, `month`, `year`, `basic_salary`, `hra`, `da`, `ta`, `overtime_amount`, `bonus`, `deductions`, `advance_deduction`, `pf_amount`, `esi_amount`, `tds_amount`, `gross_salary`, `net_salary`, `payment_date`, `payment_method`, `transaction_id`, `status`, `notification_sent`, `created_at`) VALUES
(1, 3, 6, 2026, 50000.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 0.00, 50000.00, 50000.00, '2026-06-19', 'cash', '', 'paid', 0, '2026-06-18 22:02:14'),
(2, 1, 6, 2026, 11250.00, 4500.00, 2250.00, 1350.00, 1500.00, 0.00, 0.00, 0.00, 5400.00, 0.00, 0.00, 20850.00, 15450.00, '2026-06-21', 'cash', '', 'paid', 0, '2026-06-20 19:28:24');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) DEFAULT NULL,
  `setting_value` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`) VALUES
(1, 'maintenance_mode', '0');

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `employee_id` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `designation` varchar(100) NOT NULL,
  `department` enum('front_office','housekeeping','kitchen','maintenance','management','security','other') DEFAULT 'other',
  `join_date` date NOT NULL,
  `salary` decimal(12,2) NOT NULL,
  `bank_account` varchar(50) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `ifsc_code` varchar(20) DEFAULT NULL,
  `emergency_contact` varchar(20) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','on_leave','terminated') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `employee_id`, `full_name`, `email`, `phone`, `address`, `designation`, `department`, `join_date`, `salary`, `bank_account`, `bank_name`, `ifsc_code`, `emergency_contact`, `image_path`, `status`, `created_at`) VALUES
(1, 'EMP001', 'Rajesh Kumar', 'rajesh@hotel.com', '9876543211', '45 Staff Quarters, Hotel Campus', 'Front Office Manager', 'front_office', '2023-01-15', 45000.00, '12345678901', 'State Bank of India', 'SBIN0001234', '9876543212', NULL, 'active', '2026-06-16 19:23:09'),
(2, 'EMP002', 'Priya Sharma', 'priya@hotel.com', '9876543213', '46 Staff Quarters, Hotel Campus', 'Housekeeping Supervisor', 'housekeeping', '2023-02-01', 28000.00, '12345678902', 'HDFC Bank', 'HDFC0005678', '9876543214', NULL, 'active', '2026-06-16 19:23:09'),
(3, 'EMP003', 'Amit Singh', 'amit@hotel.com', '9876543215', '47 Staff Quarters, Hotel Campus', 'Head Chef', 'kitchen', '2023-01-10', 50000.00, '12345678903', 'ICICI Bank', 'ICIC0009012', '9876543216', NULL, 'active', '2026-06-16 19:23:09'),
(4, 'EMP004', 'Sunita Devi', 'sunita@hotel.com', '9876543217', '48 Staff Quarters, Hotel Campus', 'Receptionist', 'front_office', '2023-03-01', 22000.00, '12345678904', 'Axis Bank', 'UTIB0003456', '9876543218', NULL, 'active', '2026-06-16 19:23:09'),
(5, 'EMP005', 'Vikram Patel', 'vikram@hotel.com', '9876543219', '49 Staff Quarters, Hotel Campus', 'Security Guard', 'security', '2023-01-20', 18000.00, '12345678905', 'State Bank of India', 'SBIN0001234', '9876543220', NULL, 'active', '2026-06-16 19:23:09');

-- --------------------------------------------------------

--
-- Table structure for table `staff_attendance`
--

CREATE TABLE `staff_attendance` (
  `id` int(11) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `status` enum('present','absent','half_day','leave','holiday') DEFAULT 'present',
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `overtime_hours` decimal(4,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `staff_attendance`
--

INSERT INTO `staff_attendance` (`id`, `staff_id`, `date`, `status`, `check_in`, `check_out`, `overtime_hours`, `notes`, `created_at`) VALUES
(1, 1, '2026-06-17', 'present', NULL, NULL, 0.00, '', '2026-06-16 19:41:03'),
(2, 2, '2026-07-31', 'present', NULL, NULL, 0.00, '', '2026-06-16 19:41:49'),
(3, 2, '2026-06-19', 'present', NULL, NULL, 0.00, '', '2026-06-18 20:07:46'),
(4, 1, '2026-06-19', 'present', NULL, NULL, 0.00, '', '2026-06-18 20:08:22'),
(5, 1, '2026-06-19', 'present', '20:20:00', '07:20:00', 8.00, '', '2026-06-18 20:46:12'),
(6, 1, '2026-06-19', 'absent', NULL, NULL, 0.00, '', '2026-06-18 21:57:06'),
(7, 1, '2026-06-19', 'half_day', NULL, NULL, 0.00, '', '2026-06-18 21:57:19'),
(8, 5, '2026-06-19', 'present', '09:00:00', '12:00:00', 0.00, '', '2026-06-18 22:06:18'),
(9, 1, '2026-06-19', 'present', '09:00:00', '14:00:00', 0.00, '', '2026-06-18 22:13:30'),
(10, 1, '2026-06-19', 'present', '09:00:00', '15:00:00', 0.00, '', '2026-06-18 22:15:59'),
(11, 1, '2026-06-19', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-18 22:16:48'),
(12, 4, '2026-06-19', 'present', '09:00:00', '23:00:00', 0.00, '', '2026-06-18 22:17:13'),
(13, 5, '2026-06-19', 'present', '09:00:00', '13:00:00', 0.00, '', '2026-06-18 22:17:52'),
(14, 5, '2026-06-20', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-18 22:21:23'),
(15, 4, '2026-06-20', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-18 22:22:08'),
(16, 4, '2026-06-20', 'present', '09:00:00', '23:00:00', 0.00, '', '2026-06-18 22:41:50'),
(17, 3, '2026-06-20', 'present', '09:00:00', '13:00:00', 0.00, '', '2026-06-18 22:42:49'),
(18, 1, '2026-06-20', 'present', '09:32:00', '16:02:00', 0.00, '', '2026-06-18 22:47:40'),
(19, 3, '2026-06-21', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-20 19:30:11'),
(20, 3, '2026-06-22', 'present', '09:00:00', '14:00:00', 0.00, '', '2026-06-20 19:30:44'),
(21, 3, '2026-06-22', 'present', '09:00:00', '14:00:00', 0.00, '', '2026-06-20 19:59:43'),
(22, 3, '2026-06-21', 'present', '09:00:00', '14:00:00', 0.00, '', '2026-06-21 18:39:34'),
(23, 3, '2026-06-22', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-21 18:39:44'),
(24, 2, '2026-06-22', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-21 18:39:49'),
(25, 1, '2026-06-22', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-21 18:39:54'),
(26, 5, '2026-06-22', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-21 18:39:59'),
(27, 4, '2026-06-22', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-21 18:40:03'),
(28, 3, '2026-06-23', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-23 03:00:37'),
(29, 2, '2026-06-23', 'present', '09:00:00', '17:00:00', 0.00, '', '2026-06-23 17:41:25');

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_name` varchar(100) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','expired','cancelled') DEFAULT 'active',
  `payment_status` enum('pending','paid','failed') DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('admin','manager','receptionist','staff') DEFAULT 'staff',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `phone`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@hotel.com', '$2b$10$3SyuixytcK2mUy3pvkUndO/MoAwBMTlydjY5SsQwb3H6SX7DUWmAS', 'System Administrator', '9876543210', 'admin', 'active', '2026-06-16 19:23:09', '2026-07-16 05:37:57'),
(2, 'royal@0001', 'rg894710@gmail.com', '$2y$10$4NuXAVsUvNwbbkv9z7lndO7Hf2mFe0hoqWUajgljC4wdkCDQFAF2u', 'ROYAL', '8707837574', 'manager', 'active', '2026-06-21 13:37:52', '2026-06-23 03:09:06'),
(4, 'royal00890', 'rg894712@gmail.com', '$2y$10$CxmSkFxyr223ayOEqLjsdeeRnpwTEZO9EYaOvXtSSJf830NMU2xYW', 'royal', '7770954182', 'manager', 'active', '2026-06-23 17:51:27', '2026-06-23 17:51:27');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `api_keys`
--
ALTER TABLE `api_keys`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `api_key_hash` (`api_key_hash`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `revoked_by` (`revoked_by`);

--
-- Indexes for table `bills`
--
ALTER TABLE `bills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bill_number` (`bill_number`),
  ADD KEY `booking_id` (`booking_id`);

--
-- Indexes for table `bill_items`
--
ALTER TABLE `bill_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bill_id` (`bill_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `guest_id` (`guest_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `food_categories`
--
ALTER TABLE `food_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `food_items`
--
ALTER TABLE `food_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `food_orders`
--
ALTER TABLE `food_orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `guest_id` (`guest_id`),
  ADD KEY `room_id` (`room_id`);

--
-- Indexes for table `food_order_items`
--
ALTER TABLE `food_order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `food_item_id` (`food_item_id`);

--
-- Indexes for table `gst_reports`
--
ALTER TABLE `gst_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `guests`
--
ALTER TABLE `guests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hotels`
--
ALTER TABLE `hotels`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `income`
--
ALTER TABLE `income`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `payment_logs`
--
ALTER TABLE `payment_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `payment_orders`
--
ALTER TABLE `payment_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `bill_id` (`bill_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `payment_settings`
--
ALTER TABLE `payment_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `rooms`
--
ALTER TABLE `rooms`
  ADD PRIMARY KEY (`id`),
  ADD KEY `hotel_id` (`hotel_id`);

--
-- Indexes for table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_id` (`employee_id`);

--
-- Indexes for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `api_keys`
--
ALTER TABLE `api_keys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bills`
--
ALTER TABLE `bills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bill_items`
--
ALTER TABLE `bill_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `food_categories`
--
ALTER TABLE `food_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `food_items`
--
ALTER TABLE `food_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `food_orders`
--
ALTER TABLE `food_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `food_order_items`
--
ALTER TABLE `food_order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `gst_reports`
--
ALTER TABLE `gst_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `guests`
--
ALTER TABLE `guests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `hotels`
--
ALTER TABLE `hotels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `income`
--
ALTER TABLE `income`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_logs`
--
ALTER TABLE `payment_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `payment_orders`
--
ALTER TABLE `payment_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `payment_settings`
--
ALTER TABLE `payment_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `rooms`
--
ALTER TABLE `rooms`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `salary_payments`
--
ALTER TABLE `salary_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

-- --------------------------------------------------------

--
-- Structure for view `daily_payment_summary`
--
DROP TABLE IF EXISTS `daily_payment_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`ktqagbbg`@`localhost` SQL SECURITY DEFINER VIEW `daily_payment_summary`  AS SELECT cast(`payment_orders`.`created_at` as date) AS `payment_date`, count(0) AS `total_transactions`, sum(case when `payment_orders`.`status` = 'paid' then `payment_orders`.`amount` else 0 end) AS `total_successful`, sum(case when `payment_orders`.`status` = 'failed' then `payment_orders`.`amount` else 0 end) AS `total_failed`, sum(case when `payment_orders`.`status` = 'refunded' then `payment_orders`.`amount` else 0 end) AS `total_refunded`, count(distinct `payment_orders`.`bill_id`) AS `unique_bills_paid` FROM `payment_orders` GROUP BY cast(`payment_orders`.`created_at` as date) ORDER BY cast(`payment_orders`.`created_at` as date) DESC ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `api_keys`
--
ALTER TABLE `api_keys`
  ADD CONSTRAINT `api_keys_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `api_keys_ibfk_2` FOREIGN KEY (`revoked_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `bills`
--
ALTER TABLE `bills`
  ADD CONSTRAINT `bills_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Constraints for table `bill_items`
--
ALTER TABLE `bill_items`
  ADD CONSTRAINT `bill_items_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `food_items`
--
ALTER TABLE `food_items`
  ADD CONSTRAINT `food_items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `food_categories` (`id`);

--
-- Constraints for table `food_orders`
--
ALTER TABLE `food_orders`
  ADD CONSTRAINT `food_orders_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `food_orders_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`id`),
  ADD CONSTRAINT `food_orders_ibfk_3` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`);

--
-- Constraints for table `food_order_items`
--
ALTER TABLE `food_order_items`
  ADD CONSTRAINT `food_order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `food_orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `food_order_items_ibfk_2` FOREIGN KEY (`food_item_id`) REFERENCES `food_items` (`id`);

--
-- Constraints for table `income`
--
ALTER TABLE `income`
  ADD CONSTRAINT `income_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`);

--
-- Constraints for table `payment_orders`
--
ALTER TABLE `payment_orders`
  ADD CONSTRAINT `payment_orders_ibfk_1` FOREIGN KEY (`bill_id`) REFERENCES `bills` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payment_orders_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `rooms`
--
ALTER TABLE `rooms`
  ADD CONSTRAINT `rooms_ibfk_1` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `salary_payments`
--
ALTER TABLE `salary_payments`
  ADD CONSTRAINT `salary_payments_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`);

--
-- Constraints for table `staff_attendance`
--
ALTER TABLE `staff_attendance`
  ADD CONSTRAINT `staff_attendance_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`);

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
