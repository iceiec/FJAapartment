-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 16, 2024 at 09:45 AM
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
-- Database: `fja_database`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `timestamp` datetime DEFAULT current_timestamp(),
  `name` varchar(255) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`id`, `user_id`, `timestamp`, `name`, `action`) VALUES
(1, 2, '2024-10-16 04:21:03', 'Villangca, Mar ', 'Login'),
(2, 2, '2024-10-16 04:21:10', 'Villangca, Mar ', 'Applied for unit'),
(3, 2, '2024-10-16 04:21:27', 'Mar Villangca', 'Logout'),
(4, 1, '2024-10-16 04:21:31', 'Garcia, Edward ', 'Login'),
(5, 2, '2024-10-16 04:28:50', 'Villangca, Mar ', 'Login'),
(6, 2, '2024-10-16 04:29:08', 'Mar Villangca', 'Logout'),
(7, 1, '2024-10-16 04:29:12', 'Garcia, Edward ', 'Login'),
(8, 1, '2024-10-16 08:39:08', 'Garcia, Edward ', 'Login'),
(9, 2, '2024-10-16 09:39:31', 'Villangca, Mar ', 'Login'),
(10, 2, '2024-10-16 09:39:50', 'Mar Villangca', 'Logout'),
(11, 1, '2024-10-16 09:39:54', 'Garcia, Edward ', 'Login'),
(12, 1, '2024-10-16 10:51:49', 'Garcia, Edward ', 'Login'),
(13, 2, '2024-10-16 12:25:32', 'Villangca, Mar ', 'Login'),
(14, 2, '2024-10-16 12:26:58', 'Mar Villangca', 'Logout'),
(15, 1, '2024-10-16 12:27:01', 'Garcia, Edward ', 'Login'),
(16, 3, '2024-10-16 12:27:35', 'Tanaka, Kim ', 'Login'),
(17, 3, '2024-10-16 12:27:41', 'Tanaka, Kim ', 'Applied for unit'),
(18, 3, '2024-10-16 12:28:14', 'Kim Tanaka', 'Logout'),
(19, 1, '2024-10-16 12:28:19', 'Garcia, Edward ', 'Login'),
(20, 2, '2024-10-16 12:29:20', 'Villangca, Mar ', 'Login'),
(21, 2, '2024-10-16 12:29:47', 'Mar Villangca', 'Logout'),
(22, 1, '2024-10-16 12:30:58', 'Garcia, Edward ', 'Login'),
(23, 3, '2024-10-16 12:43:23', 'Tanaka, Kim ', 'Login'),
(24, 3, '2024-10-16 12:43:39', 'Kim Tanaka', 'Logout'),
(25, 1, '2024-10-16 12:43:42', 'Garcia, Edward ', 'Login'),
(26, 2, '2024-10-16 14:48:26', 'Villangca, Mar ', 'Login'),
(27, 2, '2024-10-16 14:48:31', 'Mar Villangca', 'Logout'),
(28, 1, '2024-10-16 14:48:34', 'Garcia, Edward ', 'Login'),
(29, 1, '2024-10-16 15:03:20', 'Garcia, Edward ', 'Login'),
(30, 1, '2024-10-16 15:34:24', 'Garcia, Edward ', 'Login'),
(31, 1, '2024-10-16 15:39:23', 'Garcia, Edward ', 'Login'),
(32, 2, '2024-10-16 15:39:35', 'Villangca, Mar ', 'Login'),
(33, 2, '2024-10-16 15:39:37', 'Mar Villangca', 'Logout');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_requests`
--

CREATE TABLE `maintenance_requests` (
  `id` int(11) NOT NULL,
  `user_Id` int(11) NOT NULL,
  `worker_id` int(11) DEFAULT NULL,
  `utility_type` varchar(50) DEFAULT NULL,
  `priority` enum('Low','Medium','High') DEFAULT 'Medium',
  `location` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `cause` enum('Tenant','Wear and tear','Other') DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `estimated_cost` decimal(10,2) DEFAULT NULL,
  `request_status` enum('Pending','Approved','In progress','Completed') DEFAULT 'Pending',
  `access_time` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `maintenance_requests`
--

INSERT INTO `maintenance_requests` (`id`, `user_Id`, `worker_id`, `utility_type`, `priority`, `location`, `description`, `cause`, `photo`, `estimated_cost`, `request_status`, `access_time`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Plumbing', 'Medium', 'Kitchen', 'Description', NULL, NULL, NULL, 'Approved', '9 AM - 12 PM', '2024-10-16 09:39:46', '2024-10-16 14:53:54');

-- --------------------------------------------------------

--
-- Table structure for table `otp_verification`
--

CREATE TABLE `otp_verification` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `otp` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `reset_token` varchar(255) NOT NULL,
  `reset_expiry` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_Id` int(11) NOT NULL,
  `trans_Id` int(11) DEFAULT NULL,
  `payment_method` varchar(50) NOT NULL,
  `payment_tc` enum('DOWN_Payment','DEPOSIT_Payment','BALANCE_Payment','ADVANCE_Payment') NOT NULL,
  `payment_status` enum('pending','completed','failed') NOT NULL,
  `payment_amount` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_Id`, `trans_Id`, `payment_method`, `payment_tc`, `payment_status`, `payment_amount`, `created_at`) VALUES
(1, 1, 'gcash', 'DOWN_Payment', 'completed', 1000.00, '2024-10-15 20:21:19'),
(2, 1, 'gcash', 'DEPOSIT_Payment', 'completed', 1000.00, '2024-10-15 20:21:19'),
(3, 1, 'gcash', 'BALANCE_Payment', 'completed', 1000.00, '2024-10-15 20:21:19'),
(4, 1, 'paymaya', 'BALANCE_Payment', 'completed', 2000.00, '2024-10-15 20:29:02'),
(5, 1, 'paymaya', 'BALANCE_Payment', 'completed', 2000.00, '2024-10-16 04:26:04'),
(6, 2, 'paymaya', 'DOWN_Payment', 'completed', 4000.00, '2024-10-16 04:27:59'),
(7, 2, 'paymaya', 'DEPOSIT_Payment', 'completed', 1000.00, '2024-10-16 04:27:59'),
(8, 2, 'paymaya', 'ADVANCE_Payment', 'completed', 2000.00, '2024-10-16 04:27:59');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_Id` int(11) NOT NULL,
  `user_Id` int(11) DEFAULT NULL,
  `unit_code` varchar(50) DEFAULT NULL,
  `transaction_total` decimal(10,2) NOT NULL,
  `contract_range` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','canceled') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `paid_months` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_Id`, `user_Id`, `unit_code`, `transaction_total`, `contract_range`, `status`, `created_at`, `updated_at`, `paid_months`) VALUES
(1, 2, 'BLOCK-1', 6000.00, '6', 'completed', '2024-10-15 20:21:10', '2024-10-16 04:26:19', 6),
(2, 3, 'BLOCK-2', 12000.00, '6', 'completed', '2024-10-16 04:27:41', '2024-10-16 04:27:59', 2);

-- --------------------------------------------------------

--
-- Table structure for table `units`
--

CREATE TABLE `units` (
  `unit_code` varchar(50) NOT NULL,
  `unit_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `unit_status` enum('available','occupied','maintenance') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `units`
--

INSERT INTO `units` (`unit_code`, `unit_name`, `description`, `price`, `unit_status`) VALUES
('BLOCK-1', 'BLOCK_1_FJA_Apartment', 'Description', 1000.00, 'occupied'),
('BLOCK-2', 'BLOCK_2_FJA_Apartment', 'Description', 2000.00, 'occupied'),
('BLOCK-3', 'BLOCK-3-FJA-Apartment', 'Description', 3000.00, 'available');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_Id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `contact_number` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `lname` varchar(50) NOT NULL,
  `fname` varchar(50) NOT NULL,
  `mname` varchar(50) DEFAULT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `civil_status` enum('Single','Married','Divorced','Widowed','Separated') NOT NULL,
  `nationality` varchar(50) DEFAULT NULL,
  `dob` date NOT NULL,
  `role` enum('admin','tenant') DEFAULT 'tenant',
  `status` int(11) DEFAULT 2,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_Id`, `email`, `contact_number`, `password`, `lname`, `fname`, `mname`, `gender`, `civil_status`, `nationality`, `dob`, `role`, `status`, `created_at`) VALUES
(1, 'edwardjomari@gmail.com', '09123456789', '$2y$10$R/oVHUSt2gTsDxKBokSlw.YVGqdMihIK/T47Qif9kKASv15WvWRIe', 'Garcia', 'Edward', '', 'Male', 'Single', 'Filipino', '2012-12-12', 'admin', 1, '2024-10-15 12:56:53'),
(2, 'ashbellashveil@gmail.com', '09221232222', '$2y$10$UHKMjF2Ogn81PR0xMTxSQOlHIhoFLLBrN2ZeN6OWc8NmRSlnBFexG', 'Villangca', 'Mar', '', 'Male', 'Single', 'Filipino', '2012-12-12', 'tenant', 1, '2024-10-15 12:58:30'),
(3, 'garciaej197@gmail.com', '09123456789', '$2y$10$msfjHZu1c/Ie2A409ZMLaOSSiAEP1t3e985js.O4xpyREVJKhOySu', 'Tanaka', 'Kim', '', 'Male', 'Single', 'Filipino', '2012-12-12', 'tenant', 2, '2024-10-15 12:59:09');

-- --------------------------------------------------------

--
-- Table structure for table `user_tokens`
--

CREATE TABLE `user_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `workers`
--

CREATE TABLE `workers` (
  `worker_id` int(11) NOT NULL,
  `lname` varchar(100) NOT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` varchar(100) DEFAULT NULL,
  `phone` varchar(20) NOT NULL,
  `specialization` varchar(100) NOT NULL,
  `photo` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `workers`
--

INSERT INTO `workers` (`worker_id`, `lname`, `fname`, `mname`, `phone`, `specialization`, `photo`, `created_at`) VALUES
(1, 'Cabance', 'Paul John', 'DC', '09663082907', 'Ewan', 'uploads/owner2.jpg', '2024-10-16 06:53:29');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_Id` (`user_Id`),
  ADD KEY `fk_worker_id` (`worker_id`);

--
-- Indexes for table `otp_verification`
--
ALTER TABLE `otp_verification`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_Id`),
  ADD KEY `trans_Id` (`trans_Id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_Id`),
  ADD KEY `user_Id` (`user_Id`),
  ADD KEY `unit_code` (`unit_code`);

--
-- Indexes for table `units`
--
ALTER TABLE `units`
  ADD PRIMARY KEY (`unit_code`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_Id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `workers`
--
ALTER TABLE `workers`
  ADD PRIMARY KEY (`worker_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `otp_verification`
--
ALTER TABLE `otp_verification`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_Id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `user_tokens`
--
ALTER TABLE `user_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `workers`
--
ALTER TABLE `workers`
  MODIFY `worker_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_Id`);

--
-- Constraints for table `maintenance_requests`
--
ALTER TABLE `maintenance_requests`
  ADD CONSTRAINT `fk_worker_id` FOREIGN KEY (`worker_id`) REFERENCES `workers` (`worker_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `maintenance_requests_ibfk_1` FOREIGN KEY (`user_Id`) REFERENCES `users` (`user_Id`) ON DELETE CASCADE;

--
-- Constraints for table `otp_verification`
--
ALTER TABLE `otp_verification`
  ADD CONSTRAINT `otp_verification_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_Id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`trans_Id`) REFERENCES `transactions` (`transaction_Id`);

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_Id`) REFERENCES `users` (`user_Id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`unit_code`) REFERENCES `units` (`unit_code`);

--
-- Constraints for table `user_tokens`
--
ALTER TABLE `user_tokens`
  ADD CONSTRAINT `user_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_Id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
