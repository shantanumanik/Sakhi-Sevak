-- Sakhi Sevak Production Database Import Dump for Hostinger Shared Hosting (MySQL 8.0+)
-- Generated for SaatKrupa Sakhi Sevak Platform

SET FOREIGN_KEY_CHECKS=0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `role` varchar(255) NOT NULL DEFAULT 'customer',
  `avatar` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `kyc_status` varchar(255) NOT NULL DEFAULT 'pending',
  `kyc_rejection_reason` text DEFAULT NULL,
  `skills` json DEFAULT NULL,
  `hourly_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `address` text DEFAULT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `wallet_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `membership_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `membership_expires_at` timestamp NULL DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`),
  KEY `users_role_index` (`role`),
  KEY `users_is_active_index` (`is_active`),
  KEY `users_kyc_status_index` (`kyc_status`),
  KEY `users_city_index` (`city`),
  KEY `users_pincode_index` (`pincode`),
  KEY `users_membership_plan_id_index` (`membership_plan_id`),
  KEY `users_membership_expires_at_index` (`membership_expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_sort_order_index` (`sort_order`),
  KEY `categories_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `services`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `services`;
CREATE TABLE `services` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `discount_price` decimal(10,2) DEFAULT NULL,
  `duration_minutes` int(11) NOT NULL DEFAULT 60,
  `image` varchar(255) DEFAULT NULL,
  `is_popular` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `services_slug_unique` (`slug`),
  KEY `services_category_id_foreign` (`category_id`),
  KEY `services_is_popular_index` (`is_popular`),
  KEY `services_is_active_index` (`is_active`),
  CONSTRAINT `services_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `membership_plans`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `membership_plans`;
CREATE TABLE `membership_plans` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `badge` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `duration_days` int(11) NOT NULL DEFAULT 30,
  `discount_percentage` decimal(5,2) NOT NULL DEFAULT 10.00,
  `perks` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `membership_plans_slug_unique` (`slug`),
  KEY `membership_plans_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `bookings`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `bookings`;
CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_number` varchar(255) NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED DEFAULT NULL,
  `service_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `scheduled_at` datetime NOT NULL,
  `address` text NOT NULL,
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `service_amount` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `payment_mode` varchar(255) NOT NULL DEFAULT 'cash',
  `payment_status` varchar(255) NOT NULL DEFAULT 'pending',
  `start_otp` varchar(6) DEFAULT NULL,
  `otp_verified_at` timestamp NULL DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL,
  `offer_sent_at` timestamp NULL DEFAULT NULL,
  `offer_expires_at` timestamp NULL DEFAULT NULL,
  `reminder_24h_sent` tinyint(1) NOT NULL DEFAULT 0,
  `reminder_1h_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookings_booking_number_unique` (`booking_number`),
  KEY `bookings_customer_id_foreign` (`customer_id`),
  KEY `bookings_provider_id_foreign` (`provider_id`),
  KEY `bookings_service_id_foreign` (`service_id`),
  KEY `bookings_status_index` (`status`),
  KEY `bookings_scheduled_at_index` (`scheduled_at`),
  KEY `bookings_city_index` (`city`),
  KEY `bookings_pincode_index` (`pincode`),
  KEY `bookings_payment_mode_index` (`payment_mode`),
  KEY `bookings_payment_status_index` (`payment_status`),
  KEY `bookings_offer_expires_at_index` (`offer_expires_at`),
  KEY `bookings_reminder_24h_sent_index` (`reminder_24h_sent`),
  KEY `bookings_reminder_1h_sent_index` (`reminder_1h_sent`),
  KEY `bookings_status_scheduled_at_index` (`status`,`scheduled_at`),
  KEY `bookings_customer_id_status_index` (`customer_id`,`status`),
  KEY `bookings_provider_id_status_index` (`provider_id`,`status`),
  CONSTRAINT `bookings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `booking_offers`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `booking_offers`;
CREATE TABLE `booking_offers` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `sent_at` timestamp NOT NULL,
  `expires_at` timestamp NOT NULL,
  `responded_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_offers_booking_id_foreign` (`booking_id`),
  KEY `booking_offers_provider_id_foreign` (`provider_id`),
  KEY `booking_offers_status_index` (`status`),
  KEY `booking_offers_expires_at_index` (`expires_at`),
  KEY `booking_offers_booking_id_status_index` (`booking_id`,`status`),
  KEY `booking_offers_provider_id_status_index` (`provider_id`,`status`),
  CONSTRAINT `booking_offers_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_offers_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `booking_status_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `booking_status_logs`;
CREATE TABLE `booking_status_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(255) DEFAULT NULL,
  `to_status` varchar(255) NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `booking_status_logs_booking_id_foreign` (`booking_id`),
  KEY `booking_status_logs_changed_by_foreign` (`changed_by`),
  KEY `booking_status_logs_booking_id_index` (`booking_id`),
  CONSTRAINT `booking_status_logs_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `booking_status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `payments`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaction_id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED DEFAULT NULL,
  `membership_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'booking_payment',
  `method` varchar(255) NOT NULL DEFAULT 'razorpay',
  `gateway_order_id` varchar(255) DEFAULT NULL,
  `gateway_payment_id` varchar(255) DEFAULT NULL,
  `gateway_signature` text DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tax` decimal(10,2) NOT NULL DEFAULT 0.00,
  `net_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_transaction_id_unique` (`transaction_id`),
  KEY `payments_user_id_foreign` (`user_id`),
  KEY `payments_booking_id_foreign` (`booking_id`),
  KEY `payments_membership_plan_id_foreign` (`membership_plan_id`),
  KEY `payments_type_index` (`type`),
  KEY `payments_method_index` (`method`),
  KEY `payments_gateway_order_id_index` (`gateway_order_id`),
  KEY `payments_gateway_payment_id_index` (`gateway_payment_id`),
  KEY `payments_status_index` (`status`),
  KEY `payments_user_id_status_index` (`user_id`,`status`),
  KEY `payments_booking_id_status_index` (`booking_id`,`status`),
  CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payments_membership_plan_id_foreign` FOREIGN KEY (`membership_plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `wallet_transactions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `wallet_transactions`;
CREATE TABLE `wallet_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `type` varchar(255) NOT NULL,
  `balance_after` decimal(12,2) NOT NULL,
  `description` varchar(255) NOT NULL,
  `reference_type` varchar(255) DEFAULT NULL,
  `reference_id` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wallet_transactions_user_id_foreign` (`user_id`),
  KEY `wallet_transactions_type_index` (`type`),
  KEY `wallet_transactions_reference_type_index` (`reference_type`),
  KEY `wallet_transactions_reference_id_index` (`reference_id`),
  KEY `wallet_transactions_user_id_created_at_index` (`user_id`,`created_at`),
  CONSTRAINT `wallet_transactions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `reviews`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `customer_id` bigint(20) UNSIGNED NOT NULL,
  `provider_id` bigint(20) UNSIGNED NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `comment` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reviews_booking_id_unique` (`booking_id`),
  KEY `reviews_customer_id_foreign` (`customer_id`),
  KEY `reviews_provider_id_foreign` (`provider_id`),
  KEY `reviews_provider_id_rating_index` (`provider_id`,`rating`),
  KEY `reviews_customer_id_index` (`customer_id`),
  CONSTRAINT `reviews_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_provider_id_foreign` FOREIGN KEY (`provider_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(255) NOT NULL DEFAULT 'general',
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `action_url` varchar(255) DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_user_id_foreign` (`user_id`),
  KEY `notifications_type_index` (`type`),
  KEY `notifications_read_at_index` (`read_at`),
  KEY `notifications_user_id_read_at_index` (`user_id`,`read_at`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `kyc_documents`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `kyc_documents`;
CREATE TABLE `kyc_documents` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` varchar(255) NOT NULL,
  `document_number` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `mime_type` varchar(255) DEFAULT NULL,
  `file_size` int(10) UNSIGNED DEFAULT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kyc_documents_user_id_foreign` (`user_id`),
  KEY `kyc_documents_document_type_index` (`document_type`),
  KEY `kyc_documents_status_index` (`status`),
  KEY `kyc_documents_user_id_status_index` (`user_id`,`status`),
  CONSTRAINT `kyc_documents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `cron_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `cron_logs`;
CREATE TABLE `cron_logs` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `task_name` varchar(255) NOT NULL,
  `items_processed` int(11) NOT NULL DEFAULT 0,
  `status` varchar(255) NOT NULL DEFAULT 'success',
  `error_message` text DEFAULT NULL,
  `details` json DEFAULT NULL,
  `executed_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cron_logs_task_name_index` (`task_name`),
  KEY `cron_logs_status_index` (`status`),
  KEY `cron_logs_executed_at_index` (`executed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `sessions`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Initial Production Seed Data
-- --------------------------------------------------------

-- Membership Plans
INSERT INTO `membership_plans` (`id`, `name`, `slug`, `badge`, `description`, `price`, `duration_days`, `discount_percentage`, `perks`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Sakhi Sevak Silver', 'sakhi-sevak-silver', 'Silver', 'Great value for regular home maintenance with 10% discount on all bookings.', 199.00, 30, 10.00, '[\"10% off on all service bookings\", \"Standard priority booking queue\", \"Dedicated customer support assistance\"]', 1, NOW(), NOW()),
(2, 'Sakhi Sevak Gold', 'sakhi-sevak-gold', 'Gold', 'Most popular! 15% discount with zero cancellation fees for 3 months.', 499.00, 90, 15.00, '[\"15% off on all service bookings\", \"Zero cancellation fee on first 3 cancellations\", \"Priority dispatch for emergency jobs\", \"Free monthly electrical checkup coupon\"]', 1, NOW(), NOW()),
(3, 'Sakhi Sevak Platinum', 'sakhi-sevak-platinum', 'Platinum', 'VIP annual home care bundle with 20% discount and immediate technician dispatch.', 999.00, 180, 20.00, '[\"20% off on all service bookings\", \"Guaranteed technician arrival within 45 minutes\", \"Unlimited zero-fee cancellations\", \"VIP personal concierge hotline\"]', 1, NOW(), NOW());

-- Users (Admin, Customer, Providers)
-- Password for all seed users is: password
INSERT INTO `users` (`id`, `name`, `email`, `phone`, `role`, `is_active`, `kyc_status`, `skills`, `hourly_rate`, `address`, `city`, `state`, `pincode`, `wallet_balance`, `membership_plan_id`, `membership_expires_at`, `password`, `email_verified_at`, `created_at`, `updated_at`) VALUES
(1, 'Sakhi Sevak Admin', 'admin@sakhisevak.com', '9999900000', 'admin', 1, 'approved', NULL, 0.00, '701 SaatKrupa Corporate Tower, SG Highway', 'Ahmedabad', 'Gujarat', '380054', 10000.00, NULL, NULL, '$2y$12$uL5ZPq2k6UfyOF8tdw3zNO1/cgytbjuu57kHLlwhtwk6tT2Ki4him', NOW(), NOW(), NOW()),
(2, 'Amit Sharma', 'customer@sakhisevak.com', '9876543210', 'customer', 1, 'approved', NULL, 0.00, 'B-402, Shivalik Residency, Vastrapur', 'Ahmedabad', 'Gujarat', '380015', 1500.00, 2, DATE_ADD(NOW(), INTERVAL 75 DAY), '$2y$12$uL5ZPq2k6UfyOF8tdw3zNO1/cgytbjuu57kHLlwhtwk6tT2Ki4him', NOW(), NOW(), NOW()),
(3, 'Rajesh Verma (Technician)', 'provider@sakhisevak.com', '9876543211', 'provider', 1, 'approved', '[\"electrical\", \"plumbing\", \"appliance-repair\"]', 350.00, '12, Ganesh Krupa Society, Satellite', 'Ahmedabad', 'Gujarat', '380015', 4200.00, NULL, NULL, '$2y$12$uL5ZPq2k6UfyOF8tdw3zNO1/cgytbjuu57kHLlwhtwk6tT2Ki4him', NOW(), NOW(), NOW()),
(4, 'Ramesh Kumar (Plumber & Cleaner)', 'ramesh.kumar@sakhisevak.com', '9876543212', 'provider', 1, 'approved', '[\"plumbing\", \"cleaning\", \"carpentry\"]', 300.00, '45, Radhe Shyam Nagar, Memnagar', 'Ahmedabad', 'Gujarat', '380052', 2800.00, NULL, NULL, '$2y$12$uL5ZPq2k6UfyOF8tdw3zNO1/cgytbjuu57kHLlwhtwk6tT2Ki4him', NOW(), NOW(), NOW());

-- Categories
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `icon`, `image`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Electrical & Wiring', 'electrical', 'Certified electricians for fan repair, switchboard replacement, short circuits, and complete house wiring.', 'bolt', 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(2, 'Plumbing & Pipework', 'plumbing', 'Expert plumbers for leaky taps, blocked drains, flush tank issues, and motor pumps.', 'wrench', 'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=600&q=80', 2, 1, NOW(), NOW()),
(3, 'Home Cleaning & Hygiene', 'cleaning', 'Deep cleaning for bathrooms, kitchens, sofas, and full apartment sanitization.', 'sparkles', 'https://images.unsplash.com/photo-1581578731548-c64695cc6952?auto=format&fit=crop&w=600&q=80', 3, 1, NOW(), NOW()),
(4, 'Appliance Repair & AC Service', 'appliance-repair', 'Certified technicians for Split/Window AC, washing machines, microwaves, and refrigerators.', 'cpu', 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=600&q=80', 4, 1, NOW(), NOW()),
(5, 'Carpentry & Woodwork', 'carpentry', 'Precision woodwork, door lock repairs, hinge replacements, and custom furniture fixes.', 'hammer', 'https://images.unsplash.com/photo-1538688525198-9b88f6f53126?auto=format&fit=crop&w=600&q=80', 5, 1, NOW(), NOW()),
(6, 'Painting & Wall Treatment', 'painting', 'Waterproofing, wall putty touchups, room repainting, and dampness treatment.', 'paint', 'https://images.unsplash.com/photo-1589939705384-5185137a7f0f?auto=format&fit=crop&w=600&q=80', 6, 1, NOW(), NOW()),
(7, 'Pest Control Services', 'pest-control', 'Eco-friendly and odourless pest control for cockroaches, termites, bed bugs, and mosquitoes.', 'bug', 'https://images.unsplash.com/photo-1587393855524-087f83d95bc9?auto=format&fit=crop&w=600&q=80', 7, 1, NOW(), NOW()),
(8, 'Beauty & Wellness', 'beauty-wellness', 'Salon at home, relaxing massages, facials, waxing, and bridal grooming by certified beauticians.', 'flower', 'https://images.unsplash.com/photo-1560750588-73207b1ef5b8?auto=format&fit=crop&w=600&q=80', 8, 1, NOW(), NOW());

-- Services
INSERT INTO `services` (`id`, `category_id`, `name`, `slug`, `description`, `price`, `discount_price`, `duration_minutes`, `image`, `is_popular`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Ceiling Fan Repair & Installation', 'fan-repair-installation', 'Complete diagnosis of humming noise, bearing lubrication, capacitor replacement, regulator testing or installation of new decorative ceiling fans.', 199.00, 149.00, 45, 'https://images.unsplash.com/photo-1590490360182-c33d57733427?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(2, 1, 'Switchboard Installation & Repair', 'switchboard-repair', 'Modular switchboard wiring, replacement of burnt switches/sockets, MCB breaker inspection and earthing leakage check.', 249.00, 199.00, 40, 'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW()),
(3, 1, 'Complete House Wiring Inspection', 'house-wiring-check', 'Complete whole-home wiring audit with multimeter load analysis, main panel breaker testing, earthing spike check, and safety certification.', 699.00, 549.00, 120, 'https://images.unsplash.com/photo-1621905251189-08b45d6a269e?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(4, 2, 'Tap & Water Leakage Repair', 'tap-leak-repair', 'Fix dripping kitchen mixer faucets, spindle replacement, shower head leaks, concealed wall pipe seepage, and Teflon seal reinforcement.', 199.00, 149.00, 30, 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(5, 2, 'Drain & Basin Unblocking', 'drain-basin-unblock', 'High pressure rotary cable declogging of kitchen sink traps, floor bathroom gully traps, and main wastewater drainage lines.', 349.00, 299.00, 60, 'https://images.unsplash.com/photo-1507652313519-d4e9174996dd?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(6, 2, 'Toilet Flush Tank Repair & Fitting', 'toilet-flush-repair', 'Overhaul of dual-flush buttons, inlet siphon float valves, ballcock replacement, and cistern leak proofing for western & Indian commodes.', 399.00, 329.00, 50, 'https://images.unsplash.com/photo-1585704032915-c3400ca199e7?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW()),
(7, 3, 'Intense Bathroom Deep Cleaning', 'bathroom-deep-cleaning', 'Removal of stubborn hard water scale, tile grout machine scrubbing, mirror de-clouding, chrome descaling, and medical-grade sanitization.', 499.00, 399.00, 90, 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(8, 3, 'Modular Kitchen Deep Cleaning', 'kitchen-deep-cleaning', 'High-power degreasing of chimney filters, stainless steel hob, modular cabinets exterior, backsplash wall tiles, and sink disinfection.', 899.00, 749.00, 150, 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(9, 3, 'Sofa & Fabric Deep Shampooing', 'sofa-shampoo-cleaning', 'Industrial deep vacuum extraction, organic fabric shampoo injection, stain spot treatment, and high-velocity moisture drying.', 599.00, 499.00, 90, 'https://images.unsplash.com/photo-1555041469-a586c61ea9bc?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW()),
(10, 4, 'Split AC Foam Jet Deep Service', 'ac-foam-jet-service', 'Urban-grade high pressure 2X foam jet coil cleaning, blower wash, outdoor condenser unit pressure wash, drain pipe flush, and gas pressure audit.', 599.00, 449.00, 60, 'https://images.unsplash.com/photo-1621905252507-b35492cc74b4?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(11, 4, 'AC Gas Refilling & Leak Test', 'ac-gas-refill-leak-test', 'Nitrogen 350 PSI pressure test, copper pipe brazing leak fix, vacuum pump dehydration, and genuine R32/R410A refrigerant charge with digital gauge.', 1499.00, 1299.00, 90, 'https://images.unsplash.com/photo-1581092918056-0c4c3acd3789?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW()),
(12, 4, 'Washing Machine Repair & Checkup', 'washing-machine-repair', 'Diagnostic scan for front/top load machines, drum bearing fix, motor belt alignment, water drain pump blockage, and PCB sensor repair.', 399.00, 299.00, 60, 'https://images.unsplash.com/photo-1626806787461-102c1bfaaea1?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(13, 5, 'Door Lock & Handle Installation', 'door-lock-repair', 'Precision mortise lock fitting, cylindrical lock repair, latch realignment, electronic smart lock fitting, and key cylinder replacement.', 299.00, 249.00, 45, 'https://images.unsplash.com/photo-1582139329536-e7284fece509?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(14, 5, 'Cabinet & Wardrobe Hinge Repair', 'hinge-repair', 'Soft-close hydraulic hinge installation, sagging wardrobe door leveling, magnet catch alignment, and stripped screw wood dowel reinforcement.', 249.00, 199.00, 40, 'https://images.unsplash.com/photo-1538688525198-9b88f6f53126?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW()),
(15, 6, 'Single Room Touch-up & Waterproofing', 'room-painting-waterproofing', 'Anti-efflorescence scraping, damp-block primer injection, acrylic wall putty smoothing, and double-coat luxury emulsion paint with masking tape protection.', 1299.00, 999.00, 180, 'https://images.unsplash.com/photo-1589939705384-5185137a7f0f?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(16, 7, 'Cockroach & Ant Herbal Control', 'cockroach-pest-control', 'Herbal gel baiting in kitchen cabinets, spray barrier around drain traps, and long-lasting odourless treatment.', 799.00, 599.00, 60, 'https://images.unsplash.com/photo-1587393855524-087f83d95bc9?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(17, 7, 'Bed Bug Comprehensive Treatment', 'bed-bug-control', 'Two-visit chemical spray process covering mattresses, bedframes, crevices, and baseboards.', 1199.00, 999.00, 90, 'https://images.unsplash.com/photo-1587393855524-087f83d95bc9?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW()),
(18, 8, 'Glow Facial & De-tan Therapy', 'glow-facial-detan', 'Custom fruit scrub exfoliation, de-tan cleansing pack, relaxing facial acupressure massage, and brightening serum application.', 899.00, 699.00, 60, 'https://images.unsplash.com/photo-1560750588-73207b1ef5b8?auto=format&fit=crop&w=600&q=80', 1, 1, NOW(), NOW()),
(19, 8, 'Full Body Relaxing Ayurvedic Massage', 'body-massage-therapy', 'Stress-relief deep tissue session using warm essential sesame and almond herbal oils, soothing tired muscles and boosting circulation.', 1499.00, 1199.00, 75, 'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=600&q=80', 0, 1, NOW(), NOW());

SET FOREIGN_KEY_CHECKS=1;
COMMIT;
