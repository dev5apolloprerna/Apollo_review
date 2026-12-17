-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 17, 2026 at 05:45 PM
-- Server version: 5.7.23-23
-- PHP Version: 8.1.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `myairevi_myaireviews`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role_id`, `two_factor_secret`, `two_factor_confirmed_at`, `is_active`, `last_login_at`, `last_login_ip`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin', 'admin@example.com', '$2y$12$pEo.xUc3D7r2iaD8eoB9Eui7/UrlCelFotgCDCPU.HCLd35WsFE8q', 1, NULL, NULL, 1, '2026-12-17 09:52:28', '152.59.4.102', NULL, '2026-11-24 10:47:37', '2026-12-17 09:52:28');

-- --------------------------------------------------------

--
-- Table structure for table `admin_password_reset_tokens`
--

CREATE TABLE `admin_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_allowance_packages`
--

CREATE TABLE `ai_allowance_packages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `generations` int(10) UNSIGNED NOT NULL,
  `price` bigint(20) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_allowance_packages`
--

INSERT INTO `ai_allowance_packages` (`id`, `name`, `generations`, `price`, `is_active`, `reseller_eligible`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, '100 AI generations', 100, 9900, 1, 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, '500 AI generations', 500, 39900, 1, 1, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `ai_model_rates`
--

CREATE TABLE `ai_model_rates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `model` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_per_million_usd` decimal(10,4) NOT NULL,
  `output_per_million_usd` decimal(10,4) NOT NULL,
  `usd_inr` decimal(8,4) NOT NULL DEFAULT '84.0000',
  `effective_from` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_prompt_versions`
--

CREATE TABLE `ai_prompt_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `purpose` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int(10) UNSIGNED NOT NULL,
  `system_prompt` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_prompt_versions`
--

INSERT INTO `ai_prompt_versions` (`id`, `purpose`, `version`, `system_prompt`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'review_generation', 1, 'REVIEW_GENERATION', 1, '2026-12-11 10:53:58', '2026-12-11 10:53:58');

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage_logs`
--

CREATE TABLE `ai_usage_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `business_profile_id` bigint(20) UNSIGNED DEFAULT NULL,
  `review_campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `request_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_tokens` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `output_tokens` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `estimated_cost_inr` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `actual_cost_inr` decimal(12,6) DEFAULT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_regeneration` tinyint(1) NOT NULL DEFAULT '0',
  `duration_ms` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `error_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ai_usage_logs`
--

INSERT INTO `ai_usage_logs` (`id`, `business_account_id`, `business_profile_id`, `review_campaign_id`, `request_type`, `model`, `input_tokens`, `output_tokens`, `estimated_cost_inr`, `actual_cost_inr`, `status`, `is_regeneration`, `duration_ms`, `error_code`, `created_at`) VALUES
(1, NULL, NULL, NULL, 'connection_test', 'gpt-4.1-mini', 49, 6, 0.000000, NULL, 'success', 0, 2156, NULL, '2026-12-17 10:02:59');

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage_reservations`
--

CREATE TABLE `ai_usage_reservations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `feedback_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reserved',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `approved_print_designs`
--

CREATE TABLE `approved_print_designs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `snapshot` json NOT NULL,
  `artwork_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint(20) UNSIGNED DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint(20) UNSIGNED DEFAULT NULL,
  `before` json DEFAULT NULL,
  `after` json DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `actor_type`, `actor_id`, `action`, `subject_type`, `subject_id`, `before`, `after`, `reason`, `ip`, `created_at`) VALUES
(1, 'customer', 2, 'campaign.status', 'campaign', 1, '{\"status\": \"draft\"}', '{\"status\": \"active\"}', NULL, '103.1.100.226', '2026-12-11 06:34:08'),
(2, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '103.1.100.226', '2026-12-11 06:43:20'),
(3, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-11 06:43:28'),
(4, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-11 06:43:28'),
(5, 'customer', 1, 'campaign.status', 'campaign', 2, '{\"status\": \"draft\"}', '{\"status\": \"active\"}', NULL, '152.59.5.97', '2026-12-11 07:38:22'),
(6, 'customer', 1, 'business_profile.deleted', 'App\\Models\\BusinessProfile', 2, '{\"name\": \"Apollo\", \"slug\": \"apollo\", \"business_account_id\": 1}', NULL, 'Deleted by customer', '152.59.5.97', '2026-12-11 09:30:41'),
(7, 'customer', 3, 'campaign.status', 'campaign', 3, '{\"status\": \"draft\"}', '{\"status\": \"active\"}', NULL, '152.59.5.97', '2026-12-11 09:46:54'),
(8, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.97', '2026-12-11 10:36:50'),
(9, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.97', '2026-12-11 10:36:50'),
(10, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.5.97', '2026-12-11 10:37:10'),
(11, 'customer', 1, 'business_profile.deleted', 'App\\Models\\BusinessProfile', 4, '{\"name\": \"Smile Care Dental Clinic\", \"slug\": \"smile-care-dental-clinic\", \"deleted\": {\"answers\": 2, \"campaigns\": 1, \"questions\": 10, \"review_drafts\": 0, \"feedback_sessions\": 1, \"products_services\": 7}, \"business_account_id\": 1}', NULL, 'Deleted by customer', '152.59.5.97', '2026-12-11 11:08:23'),
(12, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-12 13:41:29'),
(13, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-12 13:41:29'),
(14, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-12 13:43:15'),
(15, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '103.1.100.226', '2026-12-12 13:44:15'),
(16, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-12 13:44:25'),
(17, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '103.1.100.226', '2026-12-12 13:44:25'),
(18, 'customer', 4, 'customer.google_connected', 'business_account', 4, NULL, '{\"mode\": \"login\", \"google_email\": \"mysoftwaredesign@gmail.com\"}', NULL, '103.1.100.226', '2026-12-14 10:25:17'),
(19, 'customer', 4, 'customer.google_connected', 'business_account', 4, NULL, '{\"mode\": \"connect\", \"google_email\": \"mysoftwaredesign@gmail.com\"}', NULL, '103.1.100.226', '2026-12-14 10:28:26'),
(20, 'customer', 1, 'customer.google_connected', 'business_account', 1, NULL, '{\"mode\": \"login\", \"google_email\": \"dev5.apolloinfotech@gmail.com\"}', NULL, '103.1.100.226', '2026-12-14 10:52:04'),
(21, 'customer', 4, 'customer.google_connected', 'business_account', 4, NULL, '{\"mode\": \"login\", \"google_email\": \"mysoftwaredesign@gmail.com\"}', NULL, '103.1.100.226', '2026-12-14 11:07:08'),
(22, 'customer', 5, 'customer.google_connected', 'business_account', 5, NULL, '{\"mode\": \"login\", \"google_email\": \"angelrathod96@gmail.com\"}', NULL, '103.1.100.226', '2026-12-14 11:08:28'),
(23, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.4.54', '2026-12-15 09:03:21'),
(24, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.4.54', '2026-12-15 09:03:21'),
(25, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.4.159', '2026-12-15 10:22:38'),
(26, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.4.159', '2026-12-15 10:22:38'),
(27, 'admin', 1, 'Reseller.created', 'reseller', 1, NULL, '{\"id\": 1, \"pan\": \"[redacted]\", \"city\": \"Chennai\", \"code\": \"ALOH7716\", \"email\": \"dev4.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Tamil Nadu\", \"mobile\": \"9987654321\", \"status\": \"active\", \"address\": \"3/2, Barnaby Road, Kilpauk,\", \"website\": \"https://www.apolloinfotech.com/\", \"pin_code\": \"600010\", \"created_at\": \"2026-12-15 15:53:13\", \"state_code\": \"33\", \"updated_at\": \"2026-12-15 15:53:13\", \"approved_at\": \"2026-12-15 15:53:13\", \"approved_by\": 1, \"company_name\": \"Aloha to Omega Learning Center\", \"contact_name\": \"test reseller\", \"business_type\": \"Digital marketing agency\", \"gst_registered\": \"0\", \"expected_volume\": \"1–5\", \"commission_enabled\": true, \"renewal_commission_enabled\": true, \"reseller_pricing_profile_id\": null}', NULL, '152.59.4.159', '2026-12-15 10:23:13'),
(28, 'admin', 1, 'ResellerProductDiscount.created', 'App\\Models\\ResellerProductDiscount', 1, NULL, '{\"id\": 1, \"value\": \"[redacted]\", \"is_active\": true, \"created_at\": \"2026-12-15 15:53:14\", \"product_id\": 4, \"updated_at\": \"2026-12-15 15:53:14\", \"updated_by\": 1, \"reseller_id\": 1, \"product_type\": \"plan\", \"discount_type\": \"percent\", \"applies_to_renewal\": true}', NULL, '152.59.4.159', '2026-12-15 10:23:14'),
(29, 'admin', 1, 'ResellerProductDiscount.created', 'App\\Models\\ResellerProductDiscount', 2, NULL, '{\"id\": 2, \"value\": \"[redacted]\", \"is_active\": true, \"created_at\": \"2026-12-15 15:53:14\", \"product_id\": 1, \"updated_at\": \"2026-12-15 15:53:14\", \"updated_by\": 1, \"reseller_id\": 1, \"product_type\": \"plan\", \"discount_type\": \"percent\", \"applies_to_renewal\": true}', NULL, '152.59.4.159', '2026-12-15 10:23:14'),
(30, 'admin', 1, 'reseller.discounts_updated', 'reseller', 1, '{\"discounts\": []}', '{\"discounts\": [{\"value\": \"10.00\", \"product_id\": 1, \"product_type\": \"plan\", \"discount_type\": \"percent\", \"applies_to_renewal\": true}, {\"value\": \"30.00\", \"product_id\": 4, \"product_type\": \"plan\", \"discount_type\": \"percent\", \"applies_to_renewal\": true}]}', NULL, '152.59.4.159', '2026-12-15 10:23:14'),
(31, 'admin', 1, 'reseller.created_by_admin', 'reseller', 1, NULL, '{\"code\": \"ALOH7716\", \"admin_id\": 1}', NULL, '152.59.4.159', '2026-12-15 10:23:14'),
(32, 'customer', 2, 'customer.google_connected', 'business_account', 2, NULL, '{\"mode\": \"login\", \"google_email\": \"shahkrunal83@gmail.com\"}', NULL, '103.1.100.226', '2026-12-16 05:44:37'),
(33, 'customer', 4, 'customer.google_connected', 'business_account', 4, NULL, '{\"mode\": \"login\", \"google_email\": \"mysoftwaredesign@gmail.com\"}', NULL, '103.1.100.226', '2026-12-16 05:45:13'),
(34, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.40', '2026-12-17 08:08:30'),
(35, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.40', '2026-12-17 08:08:30'),
(36, 'admin', 1, 'WhatsappPackage.updated', 'whatsapp_package', 2, '{\"price\": 0, \"is_active\": false, \"validity_days\": 365}', '{\"price\": 200000, \"is_active\": true, \"validity_days\": 60}', NULL, '152.59.5.40', '2026-12-17 08:09:00'),
(37, 'admin', 1, 'whatsapp_packages.updated', 'whatsapp_package', 2, NULL, '{\"price\": 200000, \"is_active\": true, \"updated_at\": \"2026-12-17 13:39:00\", \"validity_days\": 60}', NULL, '152.59.5.40', '2026-12-17 08:09:00'),
(38, 'admin', 1, 'WhatsappPackage.updated', 'whatsapp_package', 3, '{\"price\": 0, \"is_active\": false, \"validity_days\": 365}', '{\"price\": 550000, \"is_active\": true, \"validity_days\": 90}', NULL, '152.59.5.40', '2026-12-17 08:09:18'),
(39, 'admin', 1, 'whatsapp_packages.updated', 'whatsapp_package', 3, NULL, '{\"price\": 550000, \"is_active\": true, \"updated_at\": \"2026-12-17 13:39:18\", \"validity_days\": 90}', NULL, '152.59.5.40', '2026-12-17 08:09:18'),
(40, 'admin', 1, 'WhatsappPackage.updated', 'whatsapp_package', 4, '{\"price\": 0, \"is_active\": false}', '{\"price\": 950000, \"is_active\": true}', NULL, '152.59.5.40', '2026-12-17 08:09:32'),
(41, 'admin', 1, 'whatsapp_packages.updated', 'whatsapp_package', 4, NULL, '{\"price\": 950000, \"is_active\": true, \"updated_at\": \"2026-12-17 13:39:32\"}', NULL, '152.59.5.40', '2026-12-17 08:09:32'),
(42, 'admin', 1, 'WhatsappPackage.updated', 'whatsapp_package', 1, '{\"is_active\": false}', '{\"is_active\": true}', NULL, '152.59.5.40', '2026-12-17 08:09:47'),
(43, 'admin', 1, 'whatsapp_packages.updated', 'whatsapp_package', 1, NULL, '{\"is_active\": true, \"updated_at\": \"2026-12-17 13:39:47\"}', NULL, '152.59.5.40', '2026-12-17 08:09:47'),
(44, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.5.40', '2026-12-17 08:10:04'),
(45, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.5.40', '2026-12-17 08:14:23'),
(46, 'reseller', 1, 'reseller.customer_created', 'business_account', 6, NULL, '{\"login\": \"auto_password\", \"reseller_id\": 1}', NULL, '152.59.5.40', '2026-12-17 08:44:14'),
(47, 'customer', 6, 'campaign.status', 'campaign', 6, '{\"status\": \"active\"}', '{\"status\": \"active\"}', NULL, '152.59.5.40', '2026-12-17 09:04:11'),
(48, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.5.40', '2026-12-17 09:29:02'),
(49, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.4.102', '2026-12-17 09:52:28'),
(50, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.4.102', '2026-12-17 09:52:28'),
(51, 'admin', 1, 'Setting.updated', 'setting', 55, '{\"value\": \"[redacted]\"}', '{\"value\": \"[redacted]\"}', NULL, '152.59.4.102', '2026-12-17 10:02:51'),
(52, 'admin', 1, 'ai.api_key_updated', NULL, NULL, NULL, '{\"key_end\": \"GnAA\"}', NULL, '152.59.4.102', '2026-12-17 10:02:51'),
(53, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.4.102', '2026-12-17 10:04:16'),
(54, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.4.102', '2026-12-17 12:00:52');

-- --------------------------------------------------------

--
-- Table structure for table `billing_profiles`
--

CREATE TABLE `billing_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `owner_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint(20) UNSIGNED NOT NULL,
  `is_registered` tinyint(1) NOT NULL DEFAULT '0',
  `legal_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pin_code` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `country` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'India',
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `billing_profiles`
--

INSERT INTO `billing_profiles` (`id`, `owner_type`, `owner_id`, `is_registered`, `legal_name`, `gstin`, `address`, `city`, `state`, `state_code`, `pin_code`, `country`, `email`, `mobile`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 'business_account', 1, 0, 'smile dental care', NULL, '1, anurag flat,', 'Ahmedabad', 'Gujarat', '24', '380008', 'India', 'dev5.apolloinfotech@gmail.com', '09824773136', 1, '2026-12-11 11:02:06', '2026-12-11 11:02:06');

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

CREATE TABLE `blogs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `blog_category_id` bigint(20) UNSIGNED DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `tags` json DEFAULT NULL,
  `featured_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `canonical_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `og_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blogs`
--

INSERT INTO `blogs` (`id`, `blog_category_id`, `title`, `slug`, `excerpt`, `content`, `tags`, `featured_image`, `author`, `seo_title`, `meta_description`, `canonical_url`, `og_image`, `status`, `published_at`, `created_at`, `updated_at`) VALUES
(2, NULL, 'Lorem ipsum dolor sit amet, consectetur adipiscing elit', 'Lorem-ipsum-dolor-sit-amet', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.', 'Lorem ipsum dolor sit amet, consectetur adipiscing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat. Duis aute irure dolor in reprehenderit in voluptate velit esse cillum dolore eu fugiat nulla pariatur. Excepteur sint occaecat cupidatat non proident, sunt in culpa qui officia deserunt mollit anim id est laborum.\nCurabitur pretium tincidunt lacus. Nulla gravida orci a odio. Nullam varius, turpis et commodo pharetra, est eros bibendum elit, nec luctus magna felis sollicitudin mauris. Integer in mauris eu nibh euismod gravida. Duis ac tellus et risus vulputate vehicula. Donec lobortis risus a elit. Etiam tempor. Ut ullamcorper, ligula eu tempor congue, eros est euismod turpis, id tincidunt sapien risus a quam. Maecenas fermentum consequat mi. Donec fermentum. Pellentesque malesuada nulla a mi. Duis sapien sem, aliquet nec, commodo eget, consequat quis, neque.', '[]', NULL, NULL, NULL, NULL, NULL, NULL, 'published', '2026-12-09 06:22:00', '2026-12-09 06:23:01', '2026-12-09 10:38:59');

-- --------------------------------------------------------

--
-- Table structure for table `blog_categories`
--

CREATE TABLE `blog_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_accounts`
--

CREATE TABLE `business_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `onboarded_at` timestamp NULL DEFAULT NULL,
  `trial_used` tinyint(1) NOT NULL DEFAULT '0',
  `reseller_access_allowed` tinyint(1) NOT NULL DEFAULT '1',
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `deletion_requested_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_accounts`
--

INSERT INTO `business_accounts` (`id`, `name`, `status`, `onboarded_at`, `trial_used`, `reseller_access_allowed`, `admin_notes`, `deletion_requested_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Apollo', 'active', '2026-12-11 07:38:22', 1, 1, NULL, NULL, '2026-12-10 09:43:23', '2026-12-11 07:38:22', NULL),
(2, 'Apollo Infotech', 'active', '2026-12-11 06:34:08', 1, 1, NULL, NULL, '2026-12-11 05:33:00', '2026-12-11 06:34:08', NULL),
(3, 'Apollo', 'active', '2026-12-11 09:46:54', 1, 1, NULL, NULL, '2026-12-11 09:34:33', '2026-12-11 09:46:54', NULL),
(4, 'Apollo Infotech', 'active', NULL, 0, 1, NULL, NULL, '2026-12-14 10:25:17', '2026-12-14 10:25:17', NULL),
(5, 'Prerna Rathod', 'active', NULL, 0, 1, NULL, NULL, '2026-12-14 11:08:28', '2026-12-14 11:08:28', NULL),
(6, 'Test Business name', 'active', '2026-12-17 09:03:03', 0, 1, NULL, NULL, '2026-12-17 08:44:14', '2026-12-17 09:03:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `business_api_keys`
--

CREATE TABLE `business_api_keys` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prefix` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `last_used_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_products_services`
--

CREATE TABLE `business_products_services` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_profile_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_products_services`
--

INSERT INTO `business_products_services` (`id`, `business_profile_id`, `type`, `name`, `description`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'service', 'Website Design & Development', NULL, 0, 1, '2026-12-11 06:19:17', '2026-12-11 06:20:36'),
(2, 1, 'service', 'Custom Software Development', NULL, 1, 1, '2026-12-11 06:19:17', '2026-12-11 06:20:36'),
(3, 1, 'service', 'Mobile Application Development', NULL, 2, 1, '2026-12-11 06:19:17', '2026-12-11 06:20:36'),
(4, 1, 'service', 'SEO', NULL, 3, 1, '2026-12-11 06:19:17', '2026-12-11 06:20:36'),
(5, 2, 'service', 'service 1', NULL, 0, 1, '2026-12-11 07:27:22', '2026-12-11 07:27:51'),
(6, 2, 'service', 'Service 2', NULL, 1, 1, '2026-12-11 07:27:22', '2026-12-11 07:27:51'),
(7, 2, 'service', 'service 3', NULL, 2, 1, '2026-12-11 07:37:34', '2026-12-11 07:37:34'),
(8, 2, 'service', 'service 4', NULL, 3, 1, '2026-12-11 07:37:34', '2026-12-11 07:37:34'),
(9, 2, 'service', 'service 5', NULL, 4, 1, '2026-12-11 07:37:45', '2026-12-11 07:37:45'),
(10, 3, 'service', 'Dental Cleaning', NULL, 0, 1, '2026-12-11 09:37:53', '2026-12-11 09:37:53'),
(11, 3, 'service', 'Root Canal Treatment', NULL, 1, 1, '2026-12-11 09:37:53', '2026-12-11 09:37:53'),
(12, 3, 'service', 'Dental Implants', NULL, 2, 1, '2026-12-11 09:37:53', '2026-12-11 09:37:53'),
(13, 3, 'service', 'Teeth Whitening', NULL, 3, 1, '2026-12-11 09:37:53', '2026-12-11 09:37:53'),
(14, 3, 'service', 'Braces & Aligners', NULL, 4, 1, '2026-12-11 09:37:53', '2026-12-11 09:37:53'),
(15, 3, 'service', 'Tooth Extraction', NULL, 5, 1, '2026-12-11 09:37:53', '2026-12-11 09:37:53'),
(16, 3, 'service', 'Dentur and bridge', NULL, 6, 1, '2026-12-11 09:40:12', '2026-12-11 09:40:12'),
(24, 5, 'service', 'Hair Styling', NULL, 0, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(25, 5, 'service', 'Bridal Makeup', NULL, 1, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(26, 5, 'service', 'Facial & Cleanup', NULL, 2, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(27, 5, 'service', 'Hair Spa', NULL, 3, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(28, 5, 'service', 'Manicure & Pedicure', NULL, 4, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(29, 5, 'service', 'Skin Care Treatments', NULL, 5, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(30, 5, 'service', 'Waxing', NULL, 6, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(31, 5, 'service', 'Party Makeup', NULL, 7, 1, '2026-12-15 08:35:11', '2026-12-15 08:35:11'),
(33, 6, 'service', 'Root Canal Treatment', NULL, 2, 1, '2026-12-17 08:58:32', '2026-12-17 09:00:01'),
(34, 6, 'service', 'Dental Implants', NULL, 4, 1, '2026-12-17 08:58:32', '2026-12-17 09:00:01'),
(35, 6, 'service', 'Teeth Whitening', NULL, 3, 1, '2026-12-17 08:58:32', '2026-12-17 08:58:32'),
(36, 6, 'service', 'Braces & Aligners', NULL, 5, 1, '2026-12-17 08:58:32', '2026-12-17 09:00:01'),
(37, 6, 'service', 'Tooth Extraction', NULL, 6, 1, '2026-12-17 08:58:32', '2026-12-17 09:00:01'),
(38, 6, 'service', 'General Dental Checkup', NULL, 0, 1, '2026-12-17 09:00:01', '2026-12-17 09:00:01'),
(39, 6, 'service', 'Teeth Cleaning & Scaling', NULL, 1, 1, '2026-12-17 09:00:01', '2026-12-17 09:00:01'),
(40, 6, 'service', 'Kids Dental Care', NULL, 7, 1, '2026-12-17 09:00:01', '2026-12-17 09:00:01'),
(41, 6, 'service', 'Dental Crowns & Bridges', NULL, 8, 1, '2026-12-17 09:00:01', '2026-12-17 09:00:01'),
(42, 6, 'service', 'Cosmetic Dentistry', NULL, 9, 1, '2026-12-17 09:00:01', '2026-12-17 09:00:01');

-- --------------------------------------------------------

--
-- Table structure for table `business_profiles`
--

CREATE TABLE `business_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `industry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `custom_industry` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'India',
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `preferred_language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `google_review_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_profiles`
--

INSERT INTO `business_profiles` (`id`, `business_account_id`, `industry_id`, `custom_industry`, `name`, `slug`, `category`, `description`, `logo_path`, `address`, `city`, `state`, `country`, `website`, `contact_number`, `preferred_language`, `google_review_url`, `is_active`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 2, 10, NULL, 'Apollo Infotech', 'apollo-infotech', NULL, NULL, 'apollo-infotech/logo/logo-20261211114917-ob21gu.png', NULL, 'Ahmedabad', 'Gujarat', 'India', NULL, NULL, 'en', 'https://google.com', 1, '2026-12-11 06:19:17', '2026-12-11 06:31:33', NULL),
(2, 1, 14, NULL, 'Apollo', 'apollo-deleted-2', 'beauti and care', 'test description', 'apollo/logo/logo-20261211125722-pskefi.png', '3/176, Samathuva Nagar Main Road, 14, Kazhipathur, Padur Post', 'Chennai', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '09790954014', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 0, '2026-12-11 07:27:22', '2026-12-11 09:30:41', '2026-12-11 09:30:41'),
(3, 3, 1, NULL, 'Apollo', 'apollo', 'Dentist', NULL, 'apollo/logo/logo-20261211150753-rshbme.jpg', '1, anurag flat,', 'Ahmedabad', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '9824773136', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-12-11 09:37:53', '2026-12-11 09:40:22', NULL),
(5, 1, NULL, 'Beauty & Personal Care', 'Royal Glow Beauty Studio', 'royal-glow-beauty-studio', 'Beauty Salon', 'Royal Glow Beauty Studio is a premium beauty and wellness salon in Vadodara. Owned by Priya Shah, we offer professional hair styling, skincare, facials, bridal makeup, manicure, pedicure, and beauty treatments. Our goal is to provide personalized beauty services in a comfortable and welcoming environment.', 'royal-glow-beauty-studio/logo/logo-20261215140127-z5dlg0.png', 'Shop No. 8, Sunrise Complex', 'Vadodara', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '9987654321', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-12-15 08:31:27', '2026-12-15 08:35:20', NULL),
(6, 6, 1, 'Dental Care', 'Pearl Smile Dental Clinic', 'pearl-smile-dental-clinic', NULL, 'Pearl Smile Dental Clinic is a trusted dental care center in Vadodara, Gujarat. Owned by Dr. Neha Patel, the clinic provides comprehensive dental care, including routine checkups, teeth cleaning, root canal treatment, teeth whitening, dental implants, braces, and cosmetic dentistry. We focus on patient comfort, hygiene, modern dental technology, and personalized treatment to help every patient achieve a healthy and beautiful smile.', 'pearl-smile-dental-clinic/logo/logo-20261217142832-b7wgem.jpg', '3/176, Samathuva Nagar Main Road, 14, Kazhipathur, Padur Post', 'Vadodara', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '9876543210', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-12-17 08:58:32', '2026-12-17 08:58:32', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('my_ai_review_cache_09a9d0e99f3a4b36add63cbb903af20b', 'i:2;', 1797508637),
('my_ai_review_cache_09a9d0e99f3a4b36add63cbb903af20b:timer', 'i:1797508637;', 1797508637),
('my_ai_review_cache_20fdde0a31afbf6858510f8c31764090', 'i:1;', 1797508912),
('my_ai_review_cache_20fdde0a31afbf6858510f8c31764090:timer', 'i:1797508912;', 1797508912),
('my_ai_review_cache_356a192b7913b04c54574d18c28d46e6395428ab', 'i:1;', 1797501129),
('my_ai_review_cache_356a192b7913b04c54574d18c28d46e6395428ab:timer', 'i:1797501129;', 1797501129),
('my_ai_review_cache_4785eb1662c5f9982593ca01c5eb0958', 'i:1;', 1797499802),
('my_ai_review_cache_4785eb1662c5f9982593ca01c5eb0958:timer', 'i:1797499802;', 1797499802),
('my_ai_review_cache_554581ec8b5afe008a2fc06eba8ed5d1', 'i:2;', 1797508518),
('my_ai_review_cache_554581ec8b5afe008a2fc06eba8ed5d1:timer', 'i:1797508518;', 1797508518),
('my_ai_review_cache_8be87ff5b8cbbe018a305258de722225', 'i:1;', 1797501208),
('my_ai_review_cache_8be87ff5b8cbbe018a305258de722225:timer', 'i:1797501208;', 1797501208),
('my_ai_review_cache_8c3192ccd545f96b61a470cee011615c', 'i:1;', 1797504748),
('my_ai_review_cache_8c3192ccd545f96b61a470cee011615c:timer', 'i:1797504748;', 1797504748),
('my_ai_review_cache_9d9e8870b293a1e06950cd9d3c2c8a67', 'i:1;', 1797499802),
('my_ai_review_cache_9d9e8870b293a1e06950cd9d3c2c8a67:timer', 'i:1797499802;', 1797499802),
('my_ai_review_cache_apollo.settings', 'a:57:{s:13:\"trial.enabled\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:10:\"trial.days\";a:2:{s:1:\"v\";i:7;s:3:\"enc\";b:0;}s:20:\"trial.ai_generations\";a:2:{s:1:\"v\";i:5;s:3:\"enc\";b:0;}s:23:\"trial.business_profiles\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:31:\"trial.regenerations_per_session\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:24:\"trial.notify_days_before\";a:2:{s:1:\"v\";i:2;s:3:\"enc\";b:0;}s:25:\"trial.notify_ai_remaining\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:23:\"subscription.grace_days\";a:2:{s:1:\"v\";i:3;s:3:\"enc\";b:0;}s:26:\"subscription.reminder_days\";a:2:{s:1:\"v\";a:3:{i:0;i:7;i:1;i:3;i:2;i:1;}s:3:\"enc\";b:0;}s:30:\"subscription.auto_renew_cycles\";a:2:{s:1:\"v\";i:10;s:3:\"enc\";b:0;}s:34:\"commerce.intro_renews_as_plan_code\";a:2:{s:1:\"v\";s:6:\"annual\";s:3:\"enc\";b:0;}s:15:\"commerce.combos\";a:2:{s:1:\"v\";a:2:{i:0;a:6:{s:4:\"code\";s:12:\"ANNUAL_STAND\";s:4:\"name\";s:48:\"Annual subscription + Premium Acrylic Desk Stand\";s:5:\"price\";i:179900;s:6:\"active\";b:1;s:9:\"plan_code\";s:6:\"annual\";s:12:\"product_slug\";s:26:\"premium-acrylic-desk-stand\";}i:1;a:6:{s:4:\"code\";s:11:\"INTRO_STAND\";s:4:\"name\";s:48:\"Introductory annual + Premium Acrylic Desk Stand\";s:5:\"price\";i:129900;s:6:\"active\";b:1;s:9:\"plan_code\";s:12:\"intro_annual\";s:12:\"product_slug\";s:26:\"premium-acrylic-desk-stand\";}}s:3:\"enc\";b:0;}s:21:\"reseller.auto_approve\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:29:\"reseller.referral_cookie_days\";a:2:{s:1:\"v\";i:30;s:3:\"enc\";b:0;}s:27:\"reseller.attribution_months\";a:2:{s:1:\"v\";i:0;s:3:\"enc\";b:0;}s:29:\"reseller.commission_hold_days\";a:2:{s:1:\"v\";i:15;s:3:\"enc\";b:0;}s:33:\"reseller.auto_approve_commissions\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:19:\"reseller.min_payout\";a:2:{s:1:\"v\";i:50000;s:3:\"enc\";b:0;}s:36:\"reseller.commission_on_wallet_orders\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:26:\"reseller.invite_valid_days\";a:2:{s:1:\"v\";i:7;s:3:\"enc\";b:0;}s:26:\"reseller.show_public_rates\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:28:\"reseller.commission_gst_rate\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:17:\"reseller.tds_rate\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:22:\"reseller.tds_threshold\";a:2:{s:1:\"v\";i:0;s:3:\"enc\";b:0;}s:16:\"wallet.min_topup\";a:2:{s:1:\"v\";i:100000;s:3:\"enc\";b:0;}s:16:\"wallet.max_topup\";a:2:{s:1:\"v\";i:50000000;s:3:\"enc\";b:0;}s:24:\"wallet.low_balance_alert\";a:2:{s:1:\"v\";i:200000;s:3:\"enc\";b:0;}s:30:\"tax.shipping_follows_principal\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:18:\"gst.b2cl_threshold\";a:2:{s:1:\"v\";i:10000000;s:3:\"enc\";b:0;}s:30:\"finance.ai_cost_per_generation\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:39:\"finance.support_cost_per_customer_month\";a:2:{s:1:\"v\";i:1500;s:3:\"enc\";b:0;}s:25:\"finance.fixed_infra_month\";a:2:{s:1:\"v\";i:500000;s:3:\"enc\";b:0;}s:27:\"finance.gateway_fee_percent\";a:2:{s:1:\"v\";s:1:\"2\";s:3:\"enc\";b:0;}s:31:\"finance.gateway_fee_gst_percent\";a:2:{s:1:\"v\";s:2:\"18\";s:3:\"enc\";b:0;}s:17:\"admin.require_2fa\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:34:\"retention.incomplete_feedback_days\";a:2:{s:1:\"v\";i:30;s:3:\"enc\";b:0;}s:8:\"ai.model\";a:2:{s:1:\"v\";s:12:\"gpt-4.1-mini\";s:3:\"enc\";b:0;}s:18:\"ai.timeout_seconds\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:14:\"ai.retry_limit\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:20:\"ai.max_output_tokens\";a:2:{s:1:\"v\";i:800;s:3:\"enc\";b:0;}s:20:\"ai.max_comment_chars\";a:2:{s:1:\"v\";i:600;s:3:\"enc\";b:0;}s:16:\"ai.review_length\";a:2:{s:1:\"v\";s:6:\"medium\";s:3:\"enc\";b:0;}s:28:\"ai.regenerations_per_session\";a:2:{s:1:\"v\";i:2;s:3:\"enc\";b:0;}s:33:\"ai.question_generations_per_month\";a:2:{s:1:\"v\";i:10;s:3:\"enc\";b:0;}s:21:\"ai.monthly_budget_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:18:\"ai.daily_alert_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:20:\"ai.monthly_alert_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:34:\"abuse.max_sessions_per_ip_per_hour\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:27:\"questionnaire.min_questions\";a:2:{s:1:\"v\";i:3;s:3:\"enc\";b:0;}s:27:\"questionnaire.max_questions\";a:2:{s:1:\"v\";i:8;s:3:\"enc\";b:0;}s:31:\"questionnaire.default_questions\";a:2:{s:1:\"v\";i:5;s:3:\"enc\";b:0;}s:28:\"questionnaire.max_text_chars\";a:2:{s:1:\"v\";i:500;s:3:\"enc\";b:0;}s:24:\"profiles.max_per_account\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:36:\"questionnaire.max_followup_questions\";a:2:{s:1:\"v\";i:6;s:3:\"enc\";b:0;}s:17:\"ai.openai_api_key\";a:2:{s:1:\"v\";s:484:\"eyJpdiI6InJNakRIRXNMYVJQRk96UHpEVzd0Znc9PSIsInZhbHVlIjoiYWRwSXhEZitJdlVBYzNxa1VrRnJZOU55aS90dEhWTHRyVzE5bUpGTmJYN0lTcVlnUnl0T0dTVE5mZjNFSkFpeXBBbWNSMk4wMXNkNzNhVytFbVdDVkh2RzhZUFVMNnRyM2U4Z2hQOEFLd0I1MENGMWJCUVdUTExvOW5ubEtycDFMVWRvdVdaK0R1MVd6aG4zbGZ5TUVrYlZESVVKMEZ4Yms0MjVoRXN2QVlpa1lmOElKOXRsWUVTdEpKNFJEZkUyaE9ZaTdMaUV1Nmc5ZjdhMGFiNU45TzhhSjNFUUxiOG51MFJvYk1KczlwWT0iLCJtYWMiOiIwOTVmNWRjZTcwYThiYjJhYzMxNGUyZmQ5ZjljYWE2MmNmYTQ2NjU1MjVmZjUwNzAyN2YwMGM5NDc3NzhlNzM1IiwidGFnIjoiIn0=\";s:3:\"enc\";b:1;}s:11:\"ai.base_url\";a:2:{s:1:\"v\";s:0:\"\";s:3:\"enc\";b:0;}s:10:\"ai.enabled\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}}', 2112861772),
('my_ai_review_cache_b0fd23627513a318222229d3e181b574', 'i:1;', 1797508912),
('my_ai_review_cache_b0fd23627513a318222229d3e181b574:timer', 'i:1797508912;', 1797508912);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache_locks`
--

INSERT INTO `cache_locks` (`key`, `owner`, `expiration`) VALUES
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-2', 'UpFFv7BYaLJH0gyr', 1796209343),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-3', 'W70n5yYnb5KzQpSm', 1796286261),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-4', 'rEr4PNuQ7Ca5tTpP', 1796291951),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-5', 'O4AQnEFg0kmkZLJX', 1796379313),
('my_ai_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-2', 'nyyWRSkGvmf1b5I3', 1797410780),
('my_ai_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-3', '6vm9LLtRYg9iuBAV', 1797581495),
('my_ai_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-4', 'fNHTYQmknkhWH3qu', 1797584478),
('my_ai_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-5', 'R6Sx0TrF9BldDJmX', 1797587501);

-- --------------------------------------------------------

--
-- Table structure for table `campaign_product_service`
--

CREATE TABLE `campaign_product_service` (
  `review_campaign_id` bigint(20) UNSIGNED NOT NULL,
  `business_products_service_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `campaign_product_service`
--

INSERT INTO `campaign_product_service` (`review_campaign_id`, `business_products_service_id`) VALUES
(1, 1),
(1, 2),
(1, 3),
(1, 4),
(2, 5),
(2, 6),
(3, 10),
(3, 11),
(3, 12),
(3, 13),
(3, 14),
(3, 15),
(3, 16),
(5, 24),
(5, 25),
(5, 26),
(5, 27),
(5, 28),
(5, 29),
(5, 30),
(5, 31),
(6, 33),
(6, 34),
(6, 35),
(6, 36),
(6, 37),
(6, 38),
(6, 39),
(6, 40),
(6, 41),
(6, 42);

-- --------------------------------------------------------

--
-- Table structure for table `company_tax_profiles`
--

CREATE TABLE `company_tax_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `legal_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trade_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pan` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `state` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Gujarat',
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '24',
  `country` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'India',
  `billing_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `authorized_signatory` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_prefix` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'AR',
  `credit_note_prefix` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CN',
  `receipt_prefix` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'RV',
  `einvoicing_applicable` tinyint(1) NOT NULL DEFAULT '0',
  `invoice_footer` text COLLATE utf8mb4_unicode_ci,
  `effective_from` date NOT NULL,
  `is_production_ready` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_tax_profiles`
--

INSERT INTO `company_tax_profiles` (`id`, `legal_name`, `trade_name`, `gstin`, `pan`, `address`, `state`, `state_code`, `country`, `billing_email`, `contact_number`, `logo_path`, `authorized_signatory`, `invoice_prefix`, `credit_note_prefix`, `receipt_prefix`, `einvoicing_applicable`, `invoice_footer`, `effective_from`, `is_production_ready`, `created_at`, `updated_at`) VALUES
(1, 'Apollo Infotech', 'Apollo Review', NULL, NULL, 'Registered address to be configured in Admin → GST Settings', 'Gujarat', '24', 'India', NULL, NULL, NULL, NULL, 'AR', 'CN', 'RV', 0, 'This is a computer-generated invoice.', '2026-04-01', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `complimentary_entitlements`
--

CREATE TABLE `complimentary_entitlements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `days` int(10) UNSIGNED DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `consumed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_enquiries`
--

CREATE TABLE `contact_enquiries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `max_discount` bigint(20) UNSIGNED DEFAULT NULL,
  `min_order` bigint(20) UNSIGNED DEFAULT NULL,
  `applicable_item_types` json DEFAULT NULL,
  `applicable_plan_ids` json DEFAULT NULL,
  `reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `usage_limit` int(10) UNSIGNED DEFAULT NULL,
  `per_customer_limit` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `times_used` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `new_customers_only` tinyint(1) NOT NULL DEFAULT '0',
  `commission_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usages`
--

CREATE TABLE `coupon_usages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `coupon_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `discount_amount` bigint(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `credit_notes`
--

CREATE TABLE `credit_notes` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `number` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `refund_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_snapshot` json NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `gross_amount` bigint(20) NOT NULL DEFAULT '0',
  `discount_amount` bigint(20) NOT NULL DEFAULT '0',
  `taxable_amount` bigint(20) NOT NULL DEFAULT '0',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL DEFAULT '0',
  `is_gst_adjustment` tinyint(1) NOT NULL DEFAULT '1',
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `credit_note_items`
--

CREATE TABLE `credit_note_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `credit_note_id` bigint(20) UNSIGNED NOT NULL,
  `invoice_item_id` bigint(20) UNSIGNED NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `gross_amount` bigint(20) NOT NULL DEFAULT '0',
  `discount_amount` bigint(20) NOT NULL DEFAULT '0',
  `taxable_amount` bigint(20) NOT NULL DEFAULT '0',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

CREATE TABLE `expenses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `expense_date` date NOT NULL,
  `expense_category_id` bigint(20) UNSIGNED NOT NULL,
  `vendor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vendor_gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taxable_amount` bigint(20) NOT NULL,
  `gst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL,
  `payment_status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `itc_eligible` tinyint(1) NOT NULL DEFAULT '0',
  `itc_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_claimed',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

CREATE TABLE `expense_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_fixed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `expense_categories`
--

INSERT INTO `expense_categories` (`id`, `name`, `code`, `is_fixed`, `created_at`, `updated_at`) VALUES
(1, 'OpenAI API', 'openai', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'Hosting', 'hosting', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'Database', 'database', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'Storage', 'storage', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'Email', 'email', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'SMS', 'sms', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'WhatsApp', 'whatsapp', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'Payment gateway', 'payment_gateway', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'Manufacturing', 'manufacturing', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 'Printing', 'printing', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 'Packaging', 'packaging', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 'Courier', 'courier', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 'Customer support', 'support', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 'Marketing', 'marketing', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(15, 'Reseller commissions', 'reseller_commissions', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(16, 'Other operating expenses', 'other', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `question` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Does Apollo Review post reviews on Google for my customers?', 'No. Customers always review you themselves. Apollo Review helps them put their genuine experience into words; they choose whether to publish it and select their own star rating on Google.', 'general', 0, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'Can unhappy customers still leave a Google review?', 'Yes. Every customer can go directly to your Google review page at any time, whatever they answered. Apollo Review never filters out negative feedback.', 'general', 1, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'Will Apollo Review improve my Google ranking?', 'We do not guarantee any ranking or SEO outcome. Apollo Review makes it easier for real customers to share genuine feedback.', 'general', 2, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'Which languages are supported?', 'English, Hindi and Gujarati, with more languages planned.', 'general', 3, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'Are prices inclusive of GST?', 'Yes. All listed prices include applicable GST, and you receive a GST tax invoice for every purchase.', 'pricing', 4, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'What happens when my subscription expires?', 'AI drafting pauses, but your QR code, questions and data are kept and customers can still go directly to Google. Renew anytime to reactivate the same QR.', 'pricing', 5, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'How are commissions calculated?', 'Commissions are calculated on the eligible GST-exclusive sale value after discounts, after the customer\'s payment is verified, and are subject to the hold period and refund rules in the Reseller Commission Policy.', 'reseller', 6, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'Is any income guaranteed?', 'No. Earnings depend entirely on your own sales.', 'reseller', 7, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `feedback_answers`
--

CREATE TABLE `feedback_answers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `feedback_session_id` bigint(20) UNSIGNED NOT NULL,
  `question_id` bigint(20) UNSIGNED NOT NULL,
  `value` json NOT NULL,
  `other_text` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback_answers`
--

INSERT INTO `feedback_answers` (`id`, `feedback_session_id`, `question_id`, `value`, `other_text`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '[\"Domain & Hosting\", \"Website Design\", \"SEO\"]', NULL, '2026-12-11 06:35:36', '2026-12-11 06:35:36'),
(2, 1, 2, '5', NULL, '2026-12-11 06:35:36', '2026-12-11 06:35:36'),
(3, 1, 3, '\"Very helpful\"', NULL, '2026-12-11 06:35:36', '2026-12-11 06:35:36'),
(4, 1, 4, '[\"Staff behaviour\", \"Pricing\", \"Speed\", \"Quality\"]', NULL, '2026-12-11 06:35:36', '2026-12-11 06:35:36'),
(5, 1, 5, '\"Best of the best services\"', NULL, '2026-12-11 06:35:36', '2026-12-11 06:35:36'),
(6, 1, 6, '[\"Friendly staff\", \"Quick service\", \"Value for money\", \"Overall experience\", \"Quality of service / product\"]', NULL, '2026-12-11 06:35:36', '2026-12-11 06:35:36'),
(9, 3, 54, '5', NULL, '2026-12-15 08:47:46', '2026-12-15 08:47:46'),
(10, 3, 55, '[\"Skilled stylist\", \"Relaxing ambience\", \"On-time appointment\", \"Hygienic tools & setup\"]', NULL, '2026-12-15 08:47:46', '2026-12-15 08:47:46'),
(11, 4, 54, '3', NULL, '2026-12-16 08:45:53', '2026-12-16 08:45:53'),
(12, 4, 56, '[\"Better consultation\", \"Better pricing\", \"More relaxing ambience\"]', NULL, '2026-12-16 08:45:53', '2026-12-16 08:45:53'),
(13, 4, 58, '\"good service\"', NULL, '2026-12-16 08:45:53', '2026-12-16 08:45:53'),
(14, 5, 54, '4', NULL, '2026-12-16 08:48:36', '2026-12-16 08:48:36'),
(15, 5, 55, '[\"Exactly the look I wanted\", \"Relaxing ambience\", \"Hygienic tools & setup\", \"On-time appointment\"]', NULL, '2026-12-16 08:48:36', '2026-12-16 08:48:36'),
(16, 6, 54, '5', NULL, '2026-12-16 08:57:31', '2026-12-16 08:57:31'),
(17, 6, 55, '[\"Skilled stylist\", \"Exactly the look I wanted\", \"Relaxing ambience\"]', NULL, '2026-12-16 08:57:31', '2026-12-16 08:57:31'),
(18, 7, 54, '2', NULL, '2026-12-16 08:59:29', '2026-12-16 08:59:29'),
(19, 7, 57, '[\"Long waiting time\", \"Hygiene concerns\", \"Rushed service\"]', NULL, '2026-12-16 08:59:29', '2026-12-16 08:59:29'),
(20, 8, 54, '2', NULL, '2026-12-16 09:50:11', '2026-12-16 09:50:11'),
(21, 8, 57, '[\"Long waiting time\"]', NULL, '2026-12-16 09:50:11', '2026-12-16 09:50:11'),
(22, 9, 54, '5', NULL, '2026-12-16 09:50:22', '2026-12-16 09:50:22'),
(23, 9, 55, '[\"Relaxing ambience\"]', NULL, '2026-12-16 09:50:22', '2026-12-16 09:50:22'),
(24, 10, 54, '3', NULL, '2026-12-16 09:54:31', '2026-12-16 09:54:31'),
(25, 10, 56, '[\"More relaxing ambience\"]', NULL, '2026-12-16 09:54:31', '2026-12-16 09:54:31'),
(26, 11, 54, '4', NULL, '2026-12-16 12:11:32', '2026-12-16 12:11:32'),
(27, 11, 55, '[\"Skilled stylist\", \"Exactly the look I wanted\"]', NULL, '2026-12-16 12:11:32', '2026-12-16 12:11:32');

-- --------------------------------------------------------

--
-- Table structure for table `feedback_sessions`
--

CREATE TABLE `feedback_sessions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED NOT NULL,
  `questionnaire_version_id` bigint(20) UNSIGNED DEFAULT NULL,
  `business_products_service_id` bigint(20) UNSIGNED DEFAULT NULL,
  `language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `customer_name` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `additional_comments` text COLLATE utf8mb4_unicode_ci,
  `review_text` text COLLATE utf8mb4_unicode_ci,
  `review_submitted_at` timestamp NULL DEFAULT NULL,
  `google_redirected_at` timestamp NULL DEFAULT NULL,
  `sentiment_score` decimal(4,2) DEFAULT NULL,
  `sentiment` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `overall_rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `overall_rating_max` tinyint(3) UNSIGNED DEFAULT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `rating_bucket` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `owner_notified_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback_sessions`
--

INSERT INTO `feedback_sessions` (`id`, `uuid`, `review_campaign_id`, `questionnaire_version_id`, `business_products_service_id`, `language`, `customer_name`, `additional_comments`, `review_text`, `review_submitted_at`, `google_redirected_at`, `sentiment_score`, `sentiment`, `overall_rating`, `overall_rating_max`, `ip_hash`, `started_at`, `completed_at`, `created_at`, `updated_at`, `rating_bucket`, `owner_notified_at`) VALUES
(1, '1a1e0a8b-b324-413b-970c-91f7f67ec55f', 1, 1, 2, 'en', NULL, NULL, NULL, NULL, NULL, 1.00, 'positive', 5, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-11 06:34:39', '2026-12-11 06:35:36', '2026-12-11 06:34:39', '2026-12-11 06:35:36', 'good', '2026-12-11 06:35:36'),
(3, '7ac65e3b-e938-49d2-b3cc-130d2478935b', 5, 10, 24, 'en', NULL, NULL, 'Had a really good experience at Royal Glow Beauty Studio for hair styling. I especially liked the skilled stylist, the relaxing ambience, the on-time appointment and the hygienic tools & setup. Thanks to Prerna Parekh and the team.', '2026-12-15 08:47:50', '2026-12-15 08:47:50', 1.00, 'positive', 5, 5, 'dc54c776c7cec6255891d8f0a5704b19750014e6cf76fa8bc5e249201eca16dd', '2026-12-15 08:47:35', '2026-12-15 08:47:46', '2026-12-15 08:47:35', '2026-12-15 08:47:50', 'good', '2026-12-15 08:47:50'),
(4, 'f22e6380-f150-4d4c-a43d-6df486b98031', 5, 10, 24, 'en', NULL, NULL, NULL, NULL, NULL, 0.50, 'neutral', 3, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 08:44:51', '2026-12-16 08:45:53', '2026-12-16 08:44:51', '2026-12-16 08:45:53', 'average', NULL),
(5, '200766ef-2cf0-49d3-a642-7e5d4d57dc63', 5, 10, 29, 'en', NULL, NULL, 'I went to Royal Glow Beauty Studio for skin care treatments and came away really happy. I especially appreciated the exactly the look i wanted, the relaxing ambience, the hygienic tools & setup and the on-time appointment.\n\nThanks to Prerna Parekh and the team for taking such good care of me. If you are looking for a good beauty salon in Vadodara, I can recommend it.', '2026-12-16 08:49:09', '2026-12-16 08:49:09', 0.75, 'positive', 4, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 08:48:29', '2026-12-16 08:48:36', '2026-12-16 08:48:29', '2026-12-16 08:49:09', 'good', '2026-12-16 08:49:09'),
(6, 'd67f8484-9b29-414d-9ff1-7cefe8842408', 5, 10, 27, 'en', NULL, NULL, NULL, NULL, NULL, 1.00, 'positive', 5, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 08:55:50', '2026-12-16 08:57:31', '2026-12-16 08:55:50', '2026-12-16 08:57:31', 'good', NULL),
(7, 'ccb942a0-de89-4d16-82ff-f04e507f9b5b', 5, 10, 24, 'en', NULL, NULL, 'My visit to Royal Glow Beauty Studio for hair styling did not meet my expectations. In particular, there were problems with the long waiting time, the hygiene concerns and the rushed service.\n\nSharing this so Prerna Parekh and the team can fix it for future customers.', '2026-12-16 09:00:01', NULL, 0.25, 'negative', 2, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 08:59:21', '2026-12-16 08:59:29', '2026-12-16 08:59:21', '2026-12-16 09:00:01', 'poor', '2026-12-16 09:00:01'),
(8, '5027e695-2f01-43ef-9c66-55903330ab74', 5, 10, 29, 'en', NULL, NULL, NULL, NULL, NULL, 0.25, 'negative', 2, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 09:50:06', '2026-12-16 09:50:11', '2026-12-16 09:50:06', '2026-12-16 09:50:11', 'poor', NULL),
(9, 'b2681324-f532-4b54-857b-f45acc1afefb', 5, 10, 27, 'en', NULL, NULL, NULL, NULL, NULL, 1.00, 'positive', 5, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 09:50:19', '2026-12-16 09:50:22', '2026-12-16 09:50:19', '2026-12-16 09:50:22', 'good', NULL),
(10, 'f5d68416-d2b7-4a9c-bf55-944799664c72', 5, 10, 29, 'en', NULL, NULL, NULL, NULL, NULL, 0.50, 'neutral', 3, 5, 'e3c01e4f5b7134a559cc6a6b0c38e4a3e3dc9be89be699ceee0488bb58a3d06d', '2026-12-16 09:54:24', '2026-12-16 09:54:31', '2026-12-16 09:54:24', '2026-12-16 09:54:31', 'average', NULL),
(11, '0b8da7f8-0338-462a-80c7-b9a5421bcf9a', 5, 10, 24, 'en', NULL, NULL, 'Had a really good experience at Royal Glow Beauty Studio for hair styling. I really appreciated the skilled stylist and the exactly the look i wanted. Thanks to Prerna Parekh and the team.', '2026-12-16 12:11:49', '2026-12-16 12:11:49', 0.75, 'positive', 4, 5, 'e5d9d5bbf63019dc20e88d1e057a9eefd779e3ce95016dac68ee4e2a6d82be15', '2026-12-16 12:11:22', '2026-12-16 12:11:32', '2026-12-16 12:11:22', '2026-12-16 12:11:49', 'good', '2026-12-16 12:11:49');

-- --------------------------------------------------------

--
-- Table structure for table `gateway_settlements`
--

CREATE TABLE `gateway_settlements` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `settlement_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `settlement_date` date DEFAULT NULL,
  `utr` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` bigint(20) NOT NULL DEFAULT '0',
  `fees` bigint(20) NOT NULL DEFAULT '0',
  `tax` bigint(20) NOT NULL DEFAULT '0',
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gateway_settlement_items`
--

CREATE TABLE `gateway_settlement_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `gateway_settlement_id` bigint(20) UNSIGNED NOT NULL,
  `entity_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` bigint(20) NOT NULL,
  `fee` bigint(20) NOT NULL DEFAULT '0',
  `tax` bigint(20) NOT NULL DEFAULT '0',
  `settled_amount` bigint(20) NOT NULL DEFAULT '0',
  `matched` tinyint(1) NOT NULL DEFAULT '0',
  `discrepancy` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `google_accounts`
--

CREATE TABLE `google_accounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `google_id` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `access_token` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `refresh_token` text COLLATE utf8mb4_unicode_ci,
  `token_expires_at` timestamp NULL DEFAULT NULL,
  `scopes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `last_error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `locations_synced_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `google_accounts`
--

INSERT INTO `google_accounts` (`id`, `business_account_id`, `user_id`, `google_id`, `email`, `name`, `avatar_url`, `access_token`, `refresh_token`, `token_expires_at`, `scopes`, `status`, `last_error`, `locations_synced_at`, `created_at`, `updated_at`) VALUES
(1, 4, 4, '108014810210453973201', 'mysoftwaredesign@gmail.com', 'Apollo Infotech', 'https://lh3.googleusercontent.com/a/ACg8ocIKY49nuKBabnR4nVzVH4OhdheKpGxzP5rPzkr9AeoDO80_tHsk=s96-c', 'eyJpdiI6ImRJNmJrQ2xFMDdhR002aEMxVEZXWGc9PSIsInZhbHVlIjoiUmV2OHR6RGEyaXJBQWpYL3dobzJWVTNYWjBGZTdLaldmV1Bwa3lkTnBYcXcyYkp1QS9QWmFqYW05OVR5Z2FZSXJBUWk1NmVBNDNhZ0lqM0J2NkZLWHRMQzREVjZXNGp5OFVuVFM1Z085WjJZZldML1g2cFUvU3NVTkxGVnJpNW1ETDRIeU1leWU2bTJpVUliVmRDQzQrYThtZVdickU4SGlscS9ZOVZBL2w4c0pnSTMrcU85Z3kzY0c5VXRlaHRyWDRCV1NneXpMendteGhJNHJ5ODV4UjRQZVNTTkd1WWsweDY2OXpIVTRpYThmalFmTXFuanFUMzRqRnI0OFlSM2x2K3FTUFBsOWlldHFGcTA2RWdZZjdhS2NIcTIrUTZwalhtN2w4bUFRclBxNUw1MjFRakJncUhXRU82TlUrVWNoYXBGNGZjdmMvZ1RtNGFGSDRuU2NnPT0iLCJtYWMiOiJjNTljMjc5MmNlNDg2ZWFkZTM2OWJmNDQzZmNhODdkMGRiMzIxOWMwY2Q5NGYwNWViNTdjYjdiZGE4OTBkMzIyIiwidGFnIjoiIn0=', 'eyJpdiI6ImNxbGZJNVMxUFhmOVZCYTJqRExQTUE9PSIsInZhbHVlIjoiV0pNU0hEYUlBRXNVK2tJTVpUS0tHRC9JQUsyVnQvM1RCazAvY1NGRHFSQWNueXhaaTBMNEdYSmJqZXZ6d2RNOWs3azNyMXE4dEtOU3dJRG41Zzk4ZDV4S0NmTnNQWkI5Ymx4Sk13amlHYlFMdGNuUkp5UUx3cVZRKzQrdlExQnRMZUZMaG9WOUxtNGhuRldVbnI5TGZsT3dlN0E2SVR0SWxhWjhlWDNvVC9FPSIsIm1hYyI6ImI3ODRlYzE3ZjNkYWE5ZGQ4ZWVlZGEyMGQ0NDVhZmUwOGZmNTFmZTAwNzc2ZjkyZjZlYWQxZGIzYWI0ZWZmZmMiLCJ0YWciOiIifQ==', '2026-12-16 06:45:12', 'openid https://www.googleapis.com/auth/business.manage https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email', 'active', '429 RESOURCE_EXHAUSTED Quota exceeded for quota metric \'Requests\' and limit \'Requests per minute\' of service \'mybusinessaccountmanagement.googleapis.com\' for consumer \'project_number:996894794091\'.', NULL, '2026-12-14 10:25:17', '2026-12-16 05:45:13'),
(2, 1, 1, '100781453181179378378', 'dev5.apolloinfotech@gmail.com', 'Prerna Parekh', 'https://lh3.googleusercontent.com/a/ACg8ocIxUbQnmDhluyVcySvKO4KnedaLY5rI290UFeobsh4s6Zi8URo3=s96-c', 'eyJpdiI6IlA4bC91ZG1nNTU4K0VWUmNYdmQrYlE9PSIsInZhbHVlIjoiRVJMOUsxSlVCSXZ3NDJpMUVGQXFHMDBjZk1ibytBdEpnZ01GQXpDMDl2c1l3RDZ5cWpHR0JoenBrbUg0aWRyQ3ozVndpN3ROYU1zWU9uVTFaMGh4Qk5oUFYrMXBlWkRtYlNtOUQ5dmw4eTQ4RE9lZmMxNktxZXhubm5KV0tWQ0pMMUdocHVHRnplL1gyeitjNHdveVpLZDZ2d045MTYxSnJRdFQ3MlUzNWVzM29BdHk0aldqU081bmZldzJmRUY0WHc2UVNVNE1Hd2g4ZHlCbko0S09UeHY2UmQwakE0cXpoekl6dHBJNU5ITEhIY2UvT20xWWFQSFpvK25SRjZzT1lkVDhRNXA1NkdIY0o3eDRPQitibVI3N202eENCSkg4bGFIV0VuZkRja2RSMVdzVis1d2hobnh6bXdwV3NNRmJYZXFCNnIyK05ud0QrQ0FyTWZzZWhBPT0iLCJtYWMiOiI4MWMyZDY3NWQyMGZiZDE2ZTNmNTRiYTZjZDRiZGY1ZDZmOGVlNjVmOTFlZTdkM2FkMTJlNzI0YjA4Njc3ZDlkIiwidGFnIjoiIn0=', 'eyJpdiI6IllVY0V4djdTeUdiZVV6Nnlab21vanc9PSIsInZhbHVlIjoiVUlJMkZNclhzdkF1bEREY2IzbGsxaTgxWFVGSGFWQkEvUjlKSWJLdHk2WjNxY1JhcWhQM0lOa3hDRjdVSW1ncG1udXhDZUg2SEpPZGY2UHN6WXhDc0N1NDhieHRucy96dTBHN2N2ZlFBZnRLelhLUk5IVGZOTDV0TC9RUVZpSU1TMkEyZUU3R1R0SU9xT2s0UU9Xb0xMTnJiSHVyb0ZlOFYyVk1pTkF0N3owPSIsIm1hYyI6ImM0MWY4YjAxNmRmNTFmNzk4MmI2Yzk0NDAyYjY3MTg1YWNjMmEzOGMzNmZlYjc0ODAxN2FmZjUzYThiMTBjMjUiLCJ0YWciOiIifQ==', '2026-12-14 11:52:03', 'https://www.googleapis.com/auth/business.manage https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile openid', 'active', '429 RESOURCE_EXHAUSTED Quota exceeded for quota metric \'Requests\' and limit \'Requests per minute\' of service \'mybusinessaccountmanagement.googleapis.com\' for consumer \'project_number:996894794091\'.', NULL, '2026-12-14 10:52:04', '2026-12-14 10:52:04'),
(3, 5, 5, '107103847620942567036', 'angelrathod96@gmail.com', 'Prerna Rathod', 'https://lh3.googleusercontent.com/a/ACg8ocIaG6WT4PvbYgOX4q3vvcd2VIs8N1hPV-zR-mzpLgnUVJ44Abrx=s96-c', 'eyJpdiI6IkFGeWxCdElhdEdYcWJVd1B4Ujl5S0E9PSIsInZhbHVlIjoiOVV4Z01oalFvUGU2eWxwbDFYYzlBNDMrZCtQZndmd2xJMS81b2VpcXNkTmluUjBPRnZIS0dRbUt6RWtYdjFSUzVPMDM1YUZocFJ3VHNQYUhmYVlTMUg2bGhWdGpvSU9rdzdJWTRtNHVwOFQrQy9JK01DblZ1WHB1TzBTY01uT2hYdFdDYW9ENE5ZN0JWYjYreTJRRWFxUnRiSnFreUlsTG9sdHhtVUVGY2tVNW11eWlaR2NIUk9NMTA0TlNXSnV5L0hKdkRkQTdYR29PcFJwemxSUXRmZWM0THZzV1VnSkRDWXp0LzFaaW5tbVZodWx3ekJaSEFYRVl2TWtxVmgyV2lnempIbEd1ZU9FZVU4cEpFcFZFWER4SmxPL2xlT3ZOSjcvVVZSZzdkdWJsYlpWL2tmRldReTdqUWcwMXM1QXZnRzh0TmwwdTlYUlZSUVBsL3RsaHBBPT0iLCJtYWMiOiJhMDhkZGE0ZjNjOWI2YWI4NmY4MGNlZTI3ZjY5ZmUwMDQ0MTRjZTEwNDk3YmZiNmY1ODJiMWMzYzM2MDc5OGUyIiwidGFnIjoiIn0=', 'eyJpdiI6InpKNndxU1Rud2FmcmswS1JCLzZzVnc9PSIsInZhbHVlIjoiQXl4TnZnSWkzMFFTYWY5c3BPRS8rdXNoUHRhTEhoVDFpL1psUnB5UkZkanZycUpoUGE4cHVkbEFDMEdXTkFDZU8vWkQ2dzlaOWJpdmt6NHJ1dGpZM1dSR29CZDhmSnJYeVM5dFF5YUIreThGMmQwS0lkYWllbEVtRGhKb3dlM2JhVnc3MkhpcTZBK2t1R0VQcWpNc0pBMG1Fa0o1ZUxCeEdKbzNNdzJRWmRZPSIsIm1hYyI6ImE5MTFiMzM5ZGU3ZTQ2NjJkZjcyZmU3YzU1YzEzMmY4ZTM3NjFjZGQ3OWM5ZDcxZTRkMGJiZTZlY2Q1YTYzZmYiLCJ0YWciOiIifQ==', '2026-12-14 12:08:27', 'openid https://www.googleapis.com/auth/business.manage https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email', 'active', '429 RESOURCE_EXHAUSTED Quota exceeded for quota metric \'Requests\' and limit \'Requests per minute\' of service \'mybusinessaccountmanagement.googleapis.com\' for consumer \'project_number:996894794091\'.', NULL, '2026-12-14 11:08:28', '2026-12-14 11:08:28'),
(4, 2, 2, '114341735219259706440', 'shahkrunal83@gmail.com', 'krunal shah', 'https://lh3.googleusercontent.com/a/ACg8ocJ-hncXn5arZ1_dQudY7YSYBoaN5OpiyzYCrcYyxRZSmez1rw=s96-c', 'eyJpdiI6Ikg5YlptR0xESEc1LzM0SWVZQWR2Wmc9PSIsInZhbHVlIjoiR1BiK2ZTWDFreXZwaDBQZHpQbitrOUkzOEpCQTRkc09qUFcrQittYTVDc1BEWHdQbUNTb0dpazZDR2UydkpOeEFWZUpYakxBZTAycE5IZFg1TmsxVWJSMTlJM0w3T0pyVmJ2bXoxSUZhVXZjTm0xZEN2VklPTkNDMlpPN1pqUXJXSUJ4My9BSStCUVlaQXRLOVVCT3hsaENnSE5KdDZNRTZMbGV3Q1FDaUZXaDVGMmhCSmJEeWFqcWVqOVRQbHgvY0ZpNVJCcklhc1hrM3B5QVZXWHFqTTFHSU1LZGdCdzJvdXJJelAxMWYvSDJ4Y2J5cENtMDVnbCtSNUxxZ0pFdUl3YmlIbmpOYWovVTU1RVprWnRLREJFWUpTNUFJL2RYV2ZpNE5qdEVvOUd5TEY2aVZTc2cxanBMQzJGT01PVHg0UlBZYU5SNm5NbDJteE5kbytyK0dnPT0iLCJtYWMiOiJhY2FmYWQzYmE0ZTFjNGMxYzYxYzFhZjliNDZhNTAwMzUwNDYwMjdiNjA3Yzg0YzQyYjU5NzRiYzM0YjM3NjRhIiwidGFnIjoiIn0=', 'eyJpdiI6Ik1tSkZhK3FhK05aSUlYUG5TQVhWWEE9PSIsInZhbHVlIjoiWDdoMHJUSFNTSWtNbFlCMHNWVlRMM0lYOElpbm8wbmpvQ0c4Vlh5QitnV0haRkU5N3lydXV6QVFjVXJpUllRVWlFcS9tZzVWU01Venk3WHZ0bWFjSWNSZmZOUHBwUzhkdU5SL3daV2YxWWxMYmVqOTBmSmlKTU1QSWluUVlGTytDZEttbHRzdTBDaHV1KzJFc1Q1N0hRUFZidC9nLzBhMGdBUzFjZkx4bnpzPSIsIm1hYyI6IjIzMWZkYjFiODJkODNkMzQ4N2UzODk1ZWMzNjEwNDFmYjNkYjdlNmY5ZTkxNWVkZGJkYjgyZGJjYTRjNjdjOWIiLCJ0YWciOiIifQ==', '2026-12-16 06:44:36', 'https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email openid https://www.googleapis.com/auth/business.manage', 'active', '429 RESOURCE_EXHAUSTED Quota exceeded for quota metric \'Requests\' and limit \'Requests per minute\' of service \'mybusinessaccountmanagement.googleapis.com\' for consumer \'project_number:996894794091\'.', NULL, '2026-12-16 05:44:37', '2026-12-16 05:44:38');

-- --------------------------------------------------------

--
-- Table structure for table `google_locations`
--

CREATE TABLE `google_locations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `google_account_id` bigint(20) UNSIGNED NOT NULL,
  `business_profile_id` bigint(20) UNSIGNED DEFAULT NULL,
  `account_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `place_id` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `review_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `maps_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `average_rating` decimal(2,1) DEFAULT NULL,
  `total_review_count` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `last_synced_at` timestamp NULL DEFAULT NULL,
  `sync_error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `google_reviews`
--

CREATE TABLE `google_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `google_location_id` bigint(20) UNSIGNED NOT NULL,
  `review_id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_name` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reviewer_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewer_photo_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT '0',
  `star_rating` tinyint(3) UNSIGNED DEFAULT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci,
  `review_created_at` timestamp NULL DEFAULT NULL,
  `review_updated_at` timestamp NULL DEFAULT NULL,
  `has_reply` tinyint(1) NOT NULL DEFAULT '0',
  `reply_comment` text COLLATE utf8mb4_unicode_ci,
  `reply_updated_at` timestamp NULL DEFAULT NULL,
  `replied_via` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `replied_by_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ai_reply_draft` text COLLATE utf8mb4_unicode_ci,
  `ai_draft_generated_at` timestamp NULL DEFAULT NULL,
  `ai_draft_count` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `industries`
--

CREATE TABLE `industries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `page_content` longtext COLLATE utf8mb4_unicode_ci,
  `icon` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `default_products` json DEFAULT NULL,
  `default_services` json DEFAULT NULL,
  `ai_context` text COLLATE utf8mb4_unicode_ci,
  `supported_languages` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `industries`
--

INSERT INTO `industries` (`id`, `name`, `slug`, `category`, `description`, `page_content`, `icon`, `default_products`, `default_services`, `ai_context`, `supported_languages`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Dental Clinics', 'dental-clinics', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for dental clinics.', NULL, '🦷', '[]', '[\"Dental Cleaning\", \"Root Canal Treatment\", \"Dental Implants\", \"Teeth Whitening\", \"Braces & Aligners\", \"Tooth Extraction\"]', 'Use dental terminology; never ask about medical history or outcomes.', '[\"en\", \"hi\", \"gu\"]', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'Hospitals and Clinics', 'hospitals-and-clinics', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for hospitals and clinics.', NULL, '🏥', '[]', '[\"OPD Consultation\", \"Diagnostics\", \"Pharmacy\", \"In-patient Care\", \"Emergency\"]', 'Avoid any health or personal data. Ask about staff, waiting time, cleanliness and communication.', '[\"en\", \"hi\", \"gu\"]', 1, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'Restaurants', 'restaurants', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for restaurants.', NULL, '🍽️', '[]', '[\"Dine-in\", \"Takeaway\", \"Home Delivery\"]', 'Ask about food taste, service, ambience, value and hygiene.', '[\"en\", \"hi\", \"gu\"]', 1, 2, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'Cafes', 'cafes', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for cafes.', NULL, '☕', '[]', '[\"Coffee\", \"Snacks\", \"Desserts\", \"Seating & Wi-Fi\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 3, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'Hotels', 'hotels', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for hotels.', NULL, '🏨', '[]', '[\"Room Stay\", \"Restaurant\", \"Banquet\", \"Front Desk\"]', 'Ask about room, cleanliness, check-in, staff and amenities.', '[\"en\", \"hi\", \"gu\"]', 1, 4, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'Salons', 'salons', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for salons.', NULL, '💇', '[]', '[\"Haircut\", \"Hair Colour\", \"Facial\", \"Manicure & Pedicure\", \"Bridal Makeup\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 5, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'Retail Stores', 'retail-stores', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for retail stores.', NULL, '🛍️', '[]', '[\"In-store Shopping\", \"Billing\", \"Product Range\", \"Returns & Exchange\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 6, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'Automobile Service Centers', 'automobile-service-centers', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for automobile service centers.', NULL, '🚗', '[]', '[\"General Service\", \"Repairs\", \"Body Work\", \"Car Wash\", \"Insurance Claims\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 7, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'Manufacturers', 'manufacturers', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for manufacturers.', NULL, '🏭', '[]', '[\"Product Quality\", \"Order Fulfilment\", \"After-sales Support\"]', 'B2B buyers; ask about quality, delivery timelines, communication.', '[\"en\", \"hi\", \"gu\"]', 1, 8, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 'Software Companies', 'software-companies', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for software companies.', NULL, '💻', '[]', '[\"Implementation\", \"Custom Development\", \"Support & Maintenance\", \"Training\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 9, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 'Real Estate Companies', 'real-estate-companies', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for real estate companies.', NULL, '🏢', '[]', '[\"Site Visit\", \"Booking Process\", \"Documentation\", \"Possession & Handover\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 10, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 'Educational Institutes', 'educational-institutes', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for educational institutes.', NULL, '🎓', '[]', '[\"Classroom Teaching\", \"Online Classes\", \"Admissions\", \"Study Material\"]', 'Never request student personal data.', '[\"en\", \"hi\", \"gu\"]', 1, 11, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 'Professional Services', 'professional-services', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for professional services.', NULL, '💼', '[]', '[\"Consultation\", \"Documentation\", \"Advisory\", \"Compliance Filing\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 12, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 'Other Businesses', 'other-businesses', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for other businesses.', NULL, '⭐', '[]', '[\"Product\", \"Service\"]', NULL, '[\"en\", \"hi\", \"gu\"]', 1, 13, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `invoices`
--

CREATE TABLE `invoices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `number` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `supplier_snapshot` json NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `shipping_snapshot` json DEFAULT NULL,
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_interstate` tinyint(1) NOT NULL,
  `is_b2b` tinyint(1) NOT NULL,
  `reverse_charge` tinyint(1) NOT NULL DEFAULT '0',
  `gross_amount` bigint(20) NOT NULL DEFAULT '0',
  `discount_amount` bigint(20) NOT NULL DEFAULT '0',
  `taxable_amount` bigint(20) NOT NULL DEFAULT '0',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL DEFAULT '0',
  `shipping_amount` bigint(20) NOT NULL DEFAULT '0',
  `round_off` bigint(20) NOT NULL DEFAULT '0',
  `credited_amount` bigint(20) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `payment_snapshot` json DEFAULT NULL,
  `subscription_validity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `irn` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ack_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ack_date` timestamp NULL DEFAULT NULL,
  `signed_qr` text COLLATE utf8mb4_unicode_ci,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `emailed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoices`
--

INSERT INTO `invoices` (`id`, `number`, `financial_year`, `order_id`, `business_account_id`, `reseller_id`, `supplier_snapshot`, `recipient_snapshot`, `shipping_snapshot`, `place_of_supply`, `is_interstate`, `is_b2b`, `reverse_charge`, `gross_amount`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `shipping_amount`, `round_off`, `credited_amount`, `status`, `payment_snapshot`, `subscription_validity`, `irn`, `ack_no`, `ack_date`, `signed_qr`, `pdf_path`, `issued_at`, `emailed_at`, `created_at`, `updated_at`) VALUES
(1, 'AR/2627/000001', '2627', 2, 1, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261211-U07MD1\", \"transaction_id\": \"pay_UAiSaHiYrkWlhg\"}', 'Smile Care Dental Clinic — Main QR: valid until 10 Jan 2027', NULL, NULL, NULL, NULL, 'invoices/2627/AR-2627-000001.pdf', '2026-12-11 11:03:17', '2026-12-11 11:04:02', '2026-12-11 11:03:17', '2026-12-11 11:04:02'),
(2, 'AR/2627/000002', '2627', 4, 1, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261215-LSACE9\", \"transaction_id\": \"pay_UCGGTGvftGZL4I\"}', 'Royal Glow Beauty Studio — Main QR: valid until 14 Jan 2027', NULL, NULL, NULL, NULL, NULL, '2026-12-15 08:46:20', NULL, '2026-12-15 08:46:20', '2026-12-15 08:46:20'),
(3, 'AR/2627/000003', '2627', 6, 1, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 100000, 0, 84746, 7627, 7627, 0, 100000, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261217-VURTLA\", \"transaction_id\": \"pay_UD2k1D4O2p7scr\"}', NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-17 08:11:35', NULL, '2026-12-17 08:11:35', '2026-12-17 08:11:35'),
(4, 'AR/2627/000004', '2627', 7, NULL, 1, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Chennai\", \"email\": \"dev4.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Tamil Nadu\", \"mobile\": \"9987654321\", \"address\": \"3/2, Barnaby Road, Kilpauk,\", \"country\": \"India\", \"pin_code\": \"600010\", \"legal_name\": \"Aloha to Omega Learning Center\", \"state_code\": \"33\", \"is_registered\": false}', NULL, '33', 1, 0, 0, 14900, 0, 12627, 0, 0, 2273, 14900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261217-V91XLH\", \"transaction_id\": \"pay_UD3aUP1aqmfaiA\"}', 'Pearl Smile Dental Clinic — Main QR: valid until 16 Jan 2027', NULL, NULL, NULL, NULL, 'invoices/2627/AR-2627-000004.pdf', '2026-12-17 09:01:18', NULL, '2026-12-17 09:01:18', '2026-12-17 09:01:46'),
(5, 'AR/2627/000005', '2627', 9, 1, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 9900, 0, 8390, 755, 755, 0, 9900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261217-CZPA8I\", \"transaction_id\": \"pay_UD4Rkzgfkhd5Qs\"}', 'Royal Glow Beauty Studio — Main QR: valid until 14 Jan 2027', NULL, NULL, NULL, NULL, NULL, '2026-12-17 09:51:41', NULL, '2026-12-17 09:51:41', '2026-12-17 09:51:41');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

CREATE TABLE `invoice_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `invoice_id` bigint(20) UNSIGNED NOT NULL,
  `order_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `unit_price` bigint(20) NOT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `igst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `gross_amount` bigint(20) NOT NULL DEFAULT '0',
  `discount_amount` bigint(20) NOT NULL DEFAULT '0',
  `taxable_amount` bigint(20) NOT NULL DEFAULT '0',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_items`
--

INSERT INTO `invoice_items` (`id`, `invoice_id`, `order_item_id`, `description`, `hsn_sac`, `quantity`, `unit_price`, `gst_rate`, `cgst_rate`, `sgst_rate`, `igst_rate`, `gross_amount`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'Monthly — Apollo Review subscription (30 days) for QR \"Smile Care Dental Clinic — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '2026-12-11 11:03:17', '2026-12-11 11:03:17'),
(2, 2, 4, 'Monthly — Apollo Review subscription (30 days) for QR \"Royal Glow Beauty Studio — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '2026-12-15 08:46:20', '2026-12-15 08:46:20'),
(3, 3, 6, 'Starter: 1,000 WhatsApp messages, valid 365 days', '998314', 1, 100000, 18.00, 9.00, 9.00, 0.00, 100000, 0, 84746, 7627, 7627, 0, 100000, '2026-12-17 08:11:35', '2026-12-17 08:11:35'),
(4, 4, 7, 'Additional QR — Monthly — Apollo Review subscription (30 days) for QR \"Pearl Smile Dental Clinic — Main QR\"', '998314', 1, 14900, 18.00, 0.00, 0.00, 18.00, 14900, 0, 12627, 0, 0, 2273, 14900, '2026-12-17 09:01:18', '2026-12-17 09:01:18'),
(5, 5, 9, '100 AI generations — 100 additional AI review generations', '998314', 1, 9900, 18.00, 9.00, 9.00, 0.00, 9900, 0, 8390, 755, 755, 0, 9900, '2026-12-17 09:51:41', '2026-12-17 09:51:41');

-- --------------------------------------------------------

--
-- Table structure for table `invoice_sequences`
--

CREATE TABLE `invoice_sequences` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `series` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_number` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `invoice_sequences`
--

INSERT INTO `invoice_sequences` (`id`, `series`, `financial_year`, `last_number`, `created_at`, `updated_at`) VALUES
(1, 'AR', '2627', 5, '2026-12-11 11:03:17', '2026-12-17 09:51:41');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `jobs`
--

INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(7, 'default', '{\"uuid\":\"f57ddd98-690e-407f-b57b-20288fb8cd2c\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:2;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-2\\\";\"}}}', 0, NULL, 1797324380, 1797324380),
(8, 'default', '{\"uuid\":\"e5b6cf86-f2e7-46fc-872a-5941cbc262e8\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:3;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-3\\\";\"}}}', 0, NULL, 1797495095, 1797495095),
(9, 'default', '{\"uuid\":\"b6b27378-b834-4779-ab85-729b36b7545b\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:4;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-4\\\";\"}}}', 0, NULL, 1797498078, 1797498078),
(10, 'default', '{\"uuid\":\"723f8f7c-e968-41c8-aa58-9a4af69ab70a\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:5;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-5\\\";\"}}}', 0, NULL, 1797501101, 1797501101);

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_01_01_000001_create_identity_tables', 1),
(2, '2026_01_01_000002_create_business_and_questionnaire_tables', 1),
(3, '2026_01_01_000003_create_subscription_and_ai_tables', 1),
(4, '2026_01_01_000004_create_reseller_tables', 1),
(5, '2026_01_01_000005_create_commerce_and_finance_tables', 1),
(6, '2026_01_01_000006_create_physical_cms_support_tables', 1),
(7, '2026_11_28_000001_add_rating_flow_columns', 2),
(8, '2026_11_30_000001_create_business_api_keys_table', 3),
(9, '2026_11_30_000001_add_pretty_qr_urls_and_review_text', 4),
(10, '2026_12_17_000001_whatsapp_packages_and_purchase_ownership', 5),
(11, '2026_12_17_000002_publish_website_policies', 6);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint(20) UNSIGNED NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('0ae0b2b4-51d3-41c7-902e-3dbbf60079b9', 'App\\Notifications\\TemplateNotification', 'user', 1, '{\"subject\":\"Your Apollo Review free trial has started\",\"body\":\"Hi Prerna Parekh,\\n\\nYour QR campaign is live and your free trial is active until 18 Dec 2026 with 5 AI review drafts.\\n\\nPrint or display your QR code to start collecting genuine feedback.\",\"url\":\"https:\\/\\/getdemo.in\\/apollo_review\\/dashboard\"}', NULL, '2026-12-11 09:13:02', '2026-12-11 09:13:02'),
('128ca267-1f42-4287-b55b-5396815562e9', 'App\\Notifications\\TemplateNotification', 'user', 2, '{\"subject\":\"Your Apollo Review free trial has started\",\"body\":\"Hi Krunal Shah,\\n\\nYour QR campaign is live and your free trial is active until 18 Dec 2026 with 5 AI review drafts.\\n\\nPrint or display your QR code to start collecting genuine feedback.\",\"url\":\"https:\\/\\/getdemo.in\\/apollo_review\\/dashboard\"}', NULL, '2026-12-11 09:13:02', '2026-12-11 09:13:02');

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

CREATE TABLE `notification_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `template_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dedupe_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_logs`
--

INSERT INTO `notification_logs` (`id`, `template_key`, `dedupe_key`, `recipient`, `created_at`) VALUES
(1, 'trial_activated', 'trial_activated:1', 'shahkrunal83@gmail.com', '2026-12-11 06:34:08'),
(2, 'trial_activated', 'trial_activated:2', 'dev5.apolloinfotech@gmail.com', '2026-12-11 07:38:22');

-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

CREATE TABLE `notification_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `channels` json NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_templates`
--

INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'trial_activated', 'customer', 'Your Apollo Review free trial has started', 'Hi {{name}},\n\nYour QR campaign is live and your free trial is active until {{expires_on}} with {{ai_allowance}} AI review drafts.\n\nPrint or display your QR code to start collecting genuine feedback.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'trial_nearing_expiry', 'customer', 'Your free trial ends in {{days}} days', 'Hi {{name}},\n\nYour free trial ends on {{expires_on}}. Upgrade to keep AI review drafting active — your QR code, questions and data are preserved.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'trial_ai_almost_exhausted', 'customer', '{{remaining}} AI review draft left in your trial', 'Hi {{name}},\n\nYou have {{remaining}} AI review draft left in your free trial. Upgrade anytime to continue.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'trial_expired', 'customer', 'Your Apollo Review free trial has ended', 'Hi {{name}},\n\nYour trial has ended because {{reason}}. Your QR code keeps working — customers can still go directly to your Google review page. Upgrade to re-enable AI drafting.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'subscription_purchased', 'customer', 'Payment received — subscription active', 'Hi {{name}},\n\nThank you! Order {{order}} for {{amount}} is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'additional_qr_purchased', 'customer', 'Your additional QR campaign is active', 'Hi {{name}},\n\nOrder {{order}} ({{amount}}) is confirmed. Your additional QR campaign is now active.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'ai_package_purchased', 'customer', 'AI generations added', 'Hi {{name}},\n\nOrder {{order}} ({{amount}}) is confirmed and the AI generations have been added to your subscription.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'renewal_successful', 'customer', 'Renewal successful', 'Hi {{name}},\n\nYour renewal (order {{order}}, {{amount}}) was successful. Your existing QR code continues to work.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'subscription_renewal_reminder', 'customer', 'Your subscription for {{campaign}} expires in {{days}} days', 'Hi {{name}},\n\nYour Apollo Review subscription for \"{{campaign}}\" expires on {{expires_on}}. Renew to keep AI review drafting active. Your printed QR code never needs replacing.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 'auto_renewal_reminder', 'customer', 'Upcoming auto-renewal for {{campaign}}', 'Hi {{name}},\n\nYour subscription for \"{{campaign}}\" will auto-renew on {{expires_on}} using your authorised payment method. You can cancel auto-renew anytime from My Subscriptions.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 'payment_failed', 'customer', 'Payment failed', 'Hi {{name}},\n\nWe could not process the payment for {{order}}. Please retry from your dashboard. Your access continues during any grace period.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 'subscription_expired', 'customer', 'Your subscription for {{campaign}} has expired', 'Hi {{name}},\n\nAI drafting is paused for \"{{campaign}}\". Your QR code, questions and history are preserved, and customers can still review you directly on Google. Renew anytime to reactivate.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 'subscription_extended', 'customer', 'Your subscription has been extended', 'Hi {{name}},\n\nGood news — your subscription for \"{{campaign}}\" has been extended. New expiry date: {{expires_on}}.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 'complimentary_granted', 'customer', 'A complimentary benefit has been added', 'Hi {{name}},\n\nWe have added {{what}} to your account at no charge.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(15, 'ai_allowance_increased', 'customer', 'AI allowance increased', 'Hi {{name}},\n\n{{credits}} additional AI generations have been added for \"{{campaign}}\".', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(16, 'refund_requested', 'customer', 'Refund request received', 'Hi {{name}},\n\nA refund of {{amount}} for order {{order}} is being reviewed.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(17, 'refund_processed', 'customer', 'Refund processed', 'Hi {{name}},\n\nA refund of {{amount}} for order {{order}} has been processed. A GST credit note is available in Billing & Invoices. Banks may take 5–7 working days to credit it.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(18, 'stand_order_confirmed', 'customer', 'Your acrylic stand order is confirmed', 'Hi {{name}},\n\nOrder {{order}} is confirmed. We will print your approved artwork, check the QR scan quality and dispatch it soon.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(19, 'stand_dispatched', 'customer', 'Your acrylic stand has been dispatched', 'Hi {{name}},\n\nOrder {{order}} was dispatched via {{courier}}. Tracking number: {{tracking}}. {{tracking_url}}', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(20, 'stand_delivered', 'customer', 'Your acrylic stand has been delivered', 'Hi {{name}},\n\nOrder {{order}} has been delivered. Place it where customers can easily scan it.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(21, 'customer_invitation', 'customer', '{{reseller}} has set up your Apollo Review account', 'Hi {{name}},\n\n{{reseller}} has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(22, 'payment_link', 'customer', 'Payment link for your Apollo Review extension', 'Hi {{name}},\n\nPlease complete the payment of {{amount}} using the secure link below. Your extension applies as soon as payment is verified.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(23, 'support_ticket_updated', 'customer', 'Update on your support ticket: {{subject}}', 'Your support ticket \"{{subject}}\" is now {{status}}. Log in to view the reply.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(24, 'reseller_application_received', 'reseller', 'We received your Apollo Review partner application', 'Hi {{name}},\n\nThank you for applying. Our team will review your application and notify you once a decision is made.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(25, 'reseller_approved', 'reseller', 'Welcome to the Apollo Review Partner Program', 'Hi {{name}},\n\nYour application is approved. Your partner code is {{code}} and your referral link is {{referral_url}}. Please promote Apollo Review accurately — no guarantees of Google rankings, reviews or income.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(26, 'reseller_rejected', 'reseller', 'Update on your partner application', 'Hi {{name}},\n\nUnfortunately we are unable to approve your application at this time. Reason: {{reason}}', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(27, 'reseller_suspended', 'reseller', 'Your partner account has been suspended', 'Hi {{name}},\n\nYour partner account has been suspended. Reason: {{reason}}. Your customers\' accounts are not affected.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(28, 'reseller_customer_registered', 'reseller', 'New customer registered: {{customer}}', '{{customer}} registered through your referral.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(29, 'reseller_customer_converted', 'reseller', '{{customer}} became a paying customer', '{{customer}} completed a purchase.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(30, 'reseller_customer_renewal_upcoming', 'reseller', 'Upcoming renewal: {{customer}}', '{{customer}}\'s subscription for \"{{campaign}}\" expires on {{expires_on}}.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(31, 'reseller_customer_expired', 'reseller', 'Subscription expired: {{customer}}', '{{customer}}\'s subscription for \"{{campaign}}\" has expired.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(32, 'reseller_customer_payment_failed', 'reseller', 'Auto-renewal failed: {{customer}}', 'An auto-renewal payment for {{customer}} failed. You may want to follow up.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(33, 'reseller_commission_pending', 'reseller', 'New commission pending: {{amount}}', 'A commission of {{amount}} was recorded for {{customer}}. It becomes available after {{release_on}}, subject to refunds.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(34, 'reseller_commission_approved', 'reseller', 'Commission approved: {{amount}}', 'A commission of {{amount}} is now available for payout.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(35, 'reseller_commission_reversed', 'reseller', 'Commission adjusted: {{amount}}', 'A commission of {{amount}} was reversed due to a customer refund.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(36, 'payout_approved', 'reseller', 'Payout approved', 'Your payout of {{amount}} has been approved and will be processed shortly.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(37, 'payout_paid', 'reseller', 'Payout sent: {{amount}}', 'Your payout of {{amount}} has been paid. Reference: {{reference}}.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(38, 'payout_failed', 'reseller', 'Payout could not be completed', 'Your payout could not be completed. {{notes}} The amount has been returned to your available balance.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(39, 'wallet_funded', 'reseller', 'Wallet funded: {{amount}}', 'Your purchasing balance was credited with {{amount}} (order {{order}}). A receipt voucher is available in Documents.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(40, 'wallet_low_balance', 'reseller', 'Low wallet balance', 'Your purchasing balance is {{balance}}. Top up to continue purchasing for your customers.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(41, 'reseller_purchase_completed', 'reseller', 'Purchase completed for {{customer}}', 'Order {{order}} ({{amount}}) for {{customer}} is complete and the entitlement is active.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(42, 'payout_requested', 'admin', 'Payout requested by {{reseller}}', '{{reseller}} requested a payout of {{amount}}.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(43, 'ai_budget_alert', 'admin', 'AI cost alert ({{period}})', 'AI spend {{period}} is ₹{{spent}}, reaching the alert threshold of ₹{{limit}}.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(44, 'whatsapp_package_purchased', 'customer', 'Your WhatsApp message package is active', 'Hi {{name}},\n\nWe received your payment of {{amount}} for order {{order}}. Your WhatsApp messages are ready to use.', '[\"mail\", \"database\"]', 1, '2026-12-17 07:17:10', '2026-12-17 07:17:10');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `purchaser_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gateway',
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_payment',
  `billing_snapshot` json NOT NULL,
  `shipping_snapshot` json DEFAULT NULL,
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_interstate` tinyint(1) NOT NULL,
  `is_b2b` tinyint(1) NOT NULL,
  `coupon_id` bigint(20) UNSIGNED DEFAULT NULL,
  `gross_amount` bigint(20) NOT NULL DEFAULT '0',
  `discount_amount` bigint(20) NOT NULL DEFAULT '0',
  `taxable_amount` bigint(20) NOT NULL DEFAULT '0',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL DEFAULT '0',
  `shipping_amount` bigint(20) NOT NULL DEFAULT '0',
  `refunded_amount` bigint(20) NOT NULL DEFAULT '0',
  `auto_renew_requested` tinyint(1) NOT NULL DEFAULT '0',
  `gateway_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `purchaser_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `number`, `business_account_id`, `reseller_id`, `purchaser_type`, `channel`, `payment_method`, `status`, `billing_snapshot`, `shipping_snapshot`, `place_of_supply`, `is_interstate`, `is_b2b`, `coupon_id`, `gross_amount`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `shipping_amount`, `refunded_amount`, `auto_renew_requested`, `gateway_order_id`, `paid_at`, `fulfilled_at`, `created_at`, `updated_at`, `purchaser_id`) VALUES
(2, 'ORD-261211-U07MD1', 1, NULL, 'customer', 'direct', 'gateway', 'fulfilled', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 1, 'order_UAiRzYJsrRSwG9', '2026-12-11 11:03:17', '2026-12-11 11:03:17', '2026-12-11 11:02:16', '2026-12-11 11:03:17', 1),
(4, 'ORD-261215-LSACE9', 1, NULL, 'customer', 'direct', 'gateway', 'fulfilled', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 1, 'order_UCGG97owUz3ubw', '2026-12-15 08:46:20', '2026-12-15 08:46:20', '2026-12-15 08:45:39', '2026-12-15 08:46:20', 1),
(6, 'ORD-261217-VURTLA', 1, NULL, 'customer', 'direct', 'gateway', 'fulfilled', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 100000, 0, 84746, 7627, 7627, 0, 100000, 0, 0, 0, 'order_UD2ji5psy69WQr', '2026-12-17 08:11:35', '2026-12-17 08:11:35', '2026-12-17 08:10:56', '2026-12-17 08:11:35', 1),
(7, 'ORD-261217-V91XLH', 6, 1, 'reseller', 'reseller_referral', 'gateway', 'fulfilled', '{\"city\": \"Chennai\", \"email\": \"dev4.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Tamil Nadu\", \"mobile\": \"9987654321\", \"address\": \"3/2, Barnaby Road, Kilpauk,\", \"country\": \"India\", \"pin_code\": \"600010\", \"legal_name\": \"Aloha to Omega Learning Center\", \"state_code\": \"33\", \"is_registered\": false}', NULL, '33', 1, 0, NULL, 14900, 0, 12627, 0, 0, 2273, 14900, 0, 0, 0, 'order_UD3aEGBocJImVB', '2026-12-17 09:01:18', '2026-12-17 09:01:18', '2026-12-17 09:00:38', '2026-12-17 09:01:18', 1),
(9, 'ORD-261217-CZPA8I', 1, NULL, 'customer', 'direct', 'gateway', 'fulfilled', '{\"city\": \"Ahmedabad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"09824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380008\", \"legal_name\": \"smile dental care\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 9900, 0, 8390, 755, 755, 0, 9900, 0, 0, 0, 'order_UD4RaOh9hrDSXu', '2026-12-17 09:51:41', '2026-12-17 09:51:41', '2026-12-17 09:51:09', '2026-12-17 09:51:41', 1);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `item_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subscription_id` bigint(20) UNSIGNED DEFAULT NULL,
  `review_campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tax_category_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `unit_price` bigint(20) NOT NULL DEFAULT '0',
  `gst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `gross_amount` bigint(20) NOT NULL DEFAULT '0',
  `discount_amount` bigint(20) NOT NULL DEFAULT '0',
  `taxable_amount` bigint(20) NOT NULL DEFAULT '0',
  `cgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `sgst_amount` bigint(20) NOT NULL DEFAULT '0',
  `igst_amount` bigint(20) NOT NULL DEFAULT '0',
  `total_amount` bigint(20) NOT NULL DEFAULT '0',
  `meta` json DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `term_starts_at` timestamp NULL DEFAULT NULL,
  `term_ends_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `item_type`, `item_id`, `subscription_id`, `review_campaign_id`, `description`, `tax_category_code`, `hsn_sac`, `quantity`, `unit_price`, `gst_rate`, `gross_amount`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `meta`, `fulfilled_at`, `created_at`, `updated_at`, `term_starts_at`, `term_ends_at`) VALUES
(2, 2, 'subscription_new', 1, 4, NULL, 'Monthly — Apollo Review subscription (30 days) for QR \"Smile Care Dental Clinic — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '{\"plan_code\": \"monthly\", \"regular_price\": 14900}', '2026-12-11 11:03:17', '2026-12-11 11:02:16', '2026-12-11 11:08:23', NULL, NULL),
(4, 4, 'subscription_new', 1, 5, 5, 'Monthly — Apollo Review subscription (30 days) for QR \"Royal Glow Beauty Studio — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '{\"plan_code\": \"monthly\", \"regular_price\": 14900}', '2026-12-15 08:46:20', '2026-12-15 08:45:39', '2026-12-15 08:46:20', NULL, NULL),
(6, 6, 'whatsapp_package', 1, NULL, NULL, 'Starter: 1,000 WhatsApp messages, valid 365 days', 'whatsapp_messages', '998314', 1, 100000, 18.00, 100000, 0, 84746, 7627, 7627, 0, 100000, '{\"messages\": 1000, \"package_name\": \"Starter\", \"validity_days\": 365}', '2026-12-17 08:11:35', '2026-12-17 08:10:56', '2026-12-17 08:11:35', NULL, NULL),
(7, 7, 'additional_qr', 5, 6, 6, 'Additional QR — Monthly — Apollo Review subscription (30 days) for QR \"Pearl Smile Dental Clinic — Main QR\"', 'additional_qr', '998314', 1, 14900, 18.00, 14900, 0, 12627, 0, 0, 2273, 14900, '{\"plan_code\": \"additional_qr_monthly\", \"plan_name\": \"Additional QR — Monthly\", \"regular_price\": 14900, \"paid_by_reseller\": true, \"reseller_discount\": 0}', '2026-12-17 09:01:18', '2026-12-17 09:00:38', '2026-12-17 09:01:18', '2026-12-17 09:01:18', '2027-01-16 09:01:18'),
(9, 9, 'ai_package', 1, 5, 5, '100 AI generations — 100 additional AI review generations', 'ai_allowance', '998314', 1, 9900, 18.00, 9900, 0, 8390, 755, 755, 0, 9900, '{\"generations\": 100}', '2026-12-17 09:51:41', '2026-12-17 09:51:09', '2026-12-17 09:51:41', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` json NOT NULL,
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `key`, `title`, `content`, `seo_title`, `meta_description`, `created_at`, `updated_at`) VALUES
(1, 'site', NULL, '{\"social\": {\"facebook\": \"\", \"linkedin\": \"\", \"instagram\": \"\"}, \"address\": \"Gujarat, India\", \"company\": \"Apollo Infotech\", \"product\": \"Apollo Review\", \"support_email\": \"support@example.com\", \"support_phone\": \"\"}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'home', NULL, '{\"how\": [\"Register your business.\", \"Add products and services.\", \"Generate questions using AI.\", \"Download and display your QR code.\", \"Customers answer simple questions.\", \"AI helps customers write their reviews.\", \"Customers choose whether to publish their reviews on Google.\"], \"features\": [\"AI-generated industry questions\", \"Custom questionnaire builder\", \"Multiple question types\", \"AI review writing assistance\", \"Multilingual support\", \"Dynamic QR codes\", \"Multiple business profiles\", \"Multiple QR campaigns\", \"Google review redirection\", \"Feedback analytics\", \"Subscription automation\", \"GST tax invoices\", \"Premium Acrylic Desk Stand\"], \"hero_text\": \"Create intelligent customer questionnaires, generate AI-assisted review drafts and help customers share their genuine experiences using a simple QR code.\", \"hero_title\": \"Turn Real Customer Experiences Into Meaningful Reviews With AI.\", \"reseller_title\": \"Grow Your Business With the Apollo Review Partner Program.\", \"reseller_points\": [\"Promote Apollo Review to businesses.\", \"Onboard customers.\", \"Earn eligible commissions.\", \"Earn recurring renewal commissions where enabled.\", \"Manage customer accounts from a dedicated reseller dashboard.\"]}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'about', 'About Us', '{\"body_html\": \"<p>Apollo Review is a product of Apollo Infotech, Gujarat, India. We help businesses collect genuine feedback and make it easy for their customers to share honest reviews.</p>\"}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'features', 'Features', '{\"body_html\": \"\"}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'how_it_works', 'How It Works', '{\"body_html\": \"\"}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'contact', 'Contact Us', '{\"body_html\": \"<p>Write to us and our team will respond within one business day.</p>\"}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'reseller_program', 'Reseller Program', '{\"benefits\": [\"Dedicated partner dashboard\", \"Unique referral link and QR\", \"Commission on eligible sales and renewals (where enabled)\", \"Ready-to-use marketing material\"], \"disclaimer\": \"Earnings depend entirely on your own sales. Apollo Infotech does not guarantee any income.\", \"intro_html\": \"<p>Agencies, freelancers, IT and digital-marketing companies can partner with Apollo Infotech to offer Apollo Review to their clients.</p>\"}', NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_reset_tokens`
--

INSERT INTO `password_reset_tokens` (`email`, `token`, `created_at`) VALUES
('dev5.apolloinfotech@gmail.com', '$2y$12$Q4kmIZ86uPyFngAbX5rqG.jb3EoTU4/YZUnkNLSoY0RWf4JSQoJhG', '2026-12-11 08:35:49');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `gateway_payment_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gateway_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_subscription_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` bigint(20) NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_fee` bigint(20) DEFAULT NULL,
  `gateway_fee_tax` bigint(20) DEFAULT NULL,
  `refunded_amount` bigint(20) NOT NULL DEFAULT '0',
  `captured_at` timestamp NULL DEFAULT NULL,
  `raw` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `gateway`, `gateway_payment_id`, `gateway_order_id`, `gateway_subscription_id`, `amount`, `currency`, `status`, `method`, `gateway_fee`, `gateway_fee_tax`, `refunded_amount`, `captured_at`, `raw`, `created_at`, `updated_at`) VALUES
(1, 2, 'razorpay', 'pay_UAiSaHiYrkWlhg', 'order_UAiRzYJsrRSwG9', NULL, 14900, 'INR', 'captured', 'card', 298, 0, 0, '2026-12-11 05:32:53', '{\"id\": \"pay_UAiSaHiYrkWlhg\", \"fee\": 298, \"tax\": 0, \"bank\": null, \"amount\": 14900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_UAiRzYJsrRSwG9\", \"created_at\": 1796986973}', '2026-12-11 11:03:17', '2026-12-11 11:03:17'),
(2, 4, 'razorpay', 'pay_UCGGTGvftGZL4I', 'order_UCGG97owUz3ubw', NULL, 14900, 'INR', 'captured', 'card', 298, 0, 0, '2026-12-15 03:15:59', '{\"id\": \"pay_UCGGTGvftGZL4I\", \"fee\": 298, \"tax\": 0, \"bank\": null, \"amount\": 14900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_UCGG97owUz3ubw\", \"created_at\": 1797324359}', '2026-12-15 08:46:20', '2026-12-15 08:46:20'),
(3, 6, 'razorpay', 'pay_UD2k1D4O2p7scr', 'order_UD2ji5psy69WQr', NULL, 100000, 'INR', 'captured', 'card', 2000, 0, 0, '2026-12-17 02:41:15', '{\"id\": \"pay_UD2k1D4O2p7scr\", \"fee\": 2000, \"tax\": 0, \"bank\": null, \"amount\": 100000, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_UD2ji5psy69WQr\", \"created_at\": 1797495075}', '2026-12-17 08:11:35', '2026-12-17 08:11:35'),
(4, 7, 'razorpay', 'pay_UD3aUP1aqmfaiA', 'order_UD3aEGBocJImVB', NULL, 14900, 'INR', 'captured', 'card', 298, 0, 0, '2026-12-17 03:30:56', '{\"id\": \"pay_UD3aUP1aqmfaiA\", \"fee\": 298, \"tax\": 0, \"bank\": null, \"amount\": 14900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_UD3aEGBocJImVB\", \"created_at\": 1797498056}', '2026-12-17 09:01:18', '2026-12-17 09:01:18'),
(5, 9, 'razorpay', 'pay_UD4Rkzgfkhd5Qs', 'order_UD4RaOh9hrDSXu', NULL, 9900, 'INR', 'captured', 'card', 198, 0, 0, '2026-12-17 04:21:21', '{\"id\": \"pay_UD4Rkzgfkhd5Qs\", \"fee\": 198, \"tax\": 0, \"bank\": null, \"amount\": 9900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_UD4RaOh9hrDSXu\", \"created_at\": 1797501081}', '2026-12-17 09:51:41', '2026-12-17 09:51:41');

-- --------------------------------------------------------

--
-- Table structure for table `payment_mandates`
--

CREATE TABLE `payment_mandates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `gateway_customer_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_subscription_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `authorized_amount` bigint(20) UNSIGNED NOT NULL,
  `billing_interval` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `next_billing_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_webhooks`
--

CREATE TABLE `payment_webhooks` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `event_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `signature_valid` tinyint(1) NOT NULL,
  `payload` json NOT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

CREATE TABLE `permissions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permissions`
--

INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES
(1, 'customers.view', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'customers.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'subscriptions.extend', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'entitlements.grant', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'resellers.view', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'resellers.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'commissions.approve', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'payouts.process', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'wallets.adjust', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 'finance.view', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 'finance.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 'invoices.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 'refunds.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 'tax.settings', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(15, 'orders.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(16, 'cms.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(17, 'ai.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(18, 'plans.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(19, 'settings.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(20, 'admins.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(21, 'audit.view', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(22, 'reports.export', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(23, 'support.manage', '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `permission_role`
--

CREATE TABLE `permission_role` (
  `role_id` bigint(20) UNSIGNED NOT NULL,
  `permission_id` bigint(20) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permission_role`
--

INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES
(2, 1),
(3, 1),
(4, 1),
(3, 3),
(2, 5),
(4, 5),
(4, 6),
(4, 7),
(2, 8),
(2, 10),
(2, 11),
(2, 12),
(2, 13),
(3, 15),
(5, 16),
(2, 21),
(2, 22),
(4, 22),
(3, 23);

-- --------------------------------------------------------

--
-- Table structure for table `physical_orders`
--

CREATE TABLE `physical_orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `physical_product_id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_print_design_id` bigint(20) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'payment_pending',
  `shipping_address` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `physical_products`
--

CREATE TABLE `physical_products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `images` json DEFAULT NULL,
  `specifications` json DEFAULT NULL,
  `regular_price` bigint(20) UNSIGNED NOT NULL,
  `offer_price` bigint(20) UNSIGNED DEFAULT NULL,
  `manufacturing_cost` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `packaging_cost` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `handling_cost` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `tax_category_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'acrylic_stand',
  `shipping_charge` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `min_quantity` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `max_quantity` int(10) UNSIGNED NOT NULL DEFAULT '10',
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `design_template` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classic',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `dispatch_estimate` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `physical_products`
--

INSERT INTO `physical_products` (`id`, `name`, `slug`, `description`, `images`, `specifications`, `regular_price`, `offer_price`, `manufacturing_cost`, `packaging_cost`, `handling_cost`, `tax_category_code`, `shipping_charge`, `min_quantity`, `max_quantity`, `is_available`, `design_template`, `reseller_eligible`, `dispatch_estimate`, `created_at`, `updated_at`) VALUES
(1, 'Premium Acrylic Desk Stand', 'premium-acrylic-desk-stand', 'A premium 4 × 6 inch, 3 mm acrylic desk stand printed with your business logo, business name and your permanent Apollo Review QR code.', NULL, '[\"Size: 4 × 6 inches\", \"Material: 3 mm premium acrylic\", \"Printed business logo & name\", \"Printed permanent QR code\", \"Apollo Review branding\"]', 34900, NULL, 11000, 2000, 1500, 'acrylic_stand', 0, 1, 20, 1, 'classic', 1, 'Dispatched within 3–5 working days of artwork approval', '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `policy_acceptances`
--

CREATE TABLE `policy_acceptances` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `policy_page_id` bigint(20) UNSIGNED NOT NULL,
  `policy_version_id` bigint(20) UNSIGNED NOT NULL,
  `context` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accepted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `policy_acceptances`
--

INSERT INTO `policy_acceptances` (`id`, `user_type`, `user_id`, `policy_page_id`, `policy_version_id`, `context`, `ip`, `accepted_at`, `user_agent`) VALUES
(1, 'customer', 1, 1, 1, 'signup', '152.59.3.202', '2026-12-10 09:43:23', NULL),
(2, 'customer', 1, 2, 2, 'signup', '152.59.3.202', '2026-12-10 09:43:23', NULL),
(3, 'customer', 2, 1, 1, 'signup', '103.1.100.226', '2026-12-11 05:33:00', NULL),
(4, 'customer', 2, 2, 2, 'signup', '103.1.100.226', '2026-12-11 05:33:00', NULL),
(5, 'customer', 3, 1, 1, 'signup', '152.59.5.97', '2026-12-11 09:34:33', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(6, 'customer', 3, 2, 2, 'signup', '152.59.5.97', '2026-12-11 09:34:33', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(7, 'customer', 1, 1, 1, 'checkout', '152.59.5.97', '2026-12-11 11:02:16', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(8, 'customer', 1, 3, 3, 'checkout', '152.59.5.97', '2026-12-11 11:02:16', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(9, 'customer', 1, 5, 5, 'checkout', '152.59.5.97', '2026-12-11 11:02:16', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(10, 'customer', 4, 1, 1, 'signup', '103.1.100.226', '2026-12-14 10:25:25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(11, 'customer', 4, 2, 2, 'signup', '103.1.100.226', '2026-12-14 10:25:25', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(12, 'customer', 5, 1, 1, 'signup', '103.1.100.226', '2026-12-14 11:08:37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(13, 'customer', 5, 2, 2, 'signup', '103.1.100.226', '2026-12-14 11:08:37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(14, 'customer', 1, 1, 1, 'checkout', '152.59.4.54', '2026-12-15 08:45:39', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(15, 'customer', 1, 3, 3, 'checkout', '152.59.4.54', '2026-12-15 08:45:39', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(16, 'customer', 1, 5, 5, 'checkout', '152.59.4.54', '2026-12-15 08:45:39', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(17, 'customer', 1, 1, 1, 'checkout', '152.59.5.40', '2026-12-17 08:10:56', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(18, 'customer', 1, 3, 3, 'checkout', '152.59.5.40', '2026-12-17 08:10:56', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(19, 'customer', 1, 5, 5, 'checkout', '152.59.5.40', '2026-12-17 08:10:56', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(20, 'reseller', 1, 1, 1, 'reseller_signup', '152.59.5.40', '2026-12-17 08:39:22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(21, 'reseller', 1, 2, 2, 'reseller_signup', '152.59.5.40', '2026-12-17 08:39:22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(22, 'reseller', 1, 13, 13, 'reseller_signup', '152.59.5.40', '2026-12-17 08:39:22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(23, 'reseller', 1, 14, 14, 'reseller_signup', '152.59.5.40', '2026-12-17 08:39:22', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(24, 'customer', 6, 1, 1, 'signup', '152.59.5.40', '2026-12-17 09:03:03', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(25, 'customer', 6, 2, 2, 'signup', '152.59.5.40', '2026-12-17 09:03:03', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(26, 'reseller', 1, 1, 18, 'reseller_signup', '152.59.5.40', '2026-12-17 09:29:14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(27, 'reseller', 1, 2, 19, 'reseller_signup', '152.59.5.40', '2026-12-17 09:29:14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(28, 'reseller', 1, 13, 13, 'reseller_signup', '152.59.5.40', '2026-12-17 09:29:14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(29, 'reseller', 1, 14, 14, 'reseller_signup', '152.59.5.40', '2026-12-17 09:29:14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(30, 'customer', 1, 1, 18, 'checkout', '152.59.4.102', '2026-12-17 09:51:09', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(31, 'customer', 1, 3, 20, 'checkout', '152.59.4.102', '2026-12-17 09:51:09', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(32, 'customer', 1, 5, 5, 'checkout', '152.59.4.102', '2026-12-17 09:51:09', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `policy_pages`
--

CREATE TABLE `policy_pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_version_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `show_in_footer` tinyint(1) NOT NULL DEFAULT '1',
  `require_customer_signup` tinyint(1) NOT NULL DEFAULT '0',
  `require_reseller_signup` tinyint(1) NOT NULL DEFAULT '0',
  `require_checkout` tinyint(1) NOT NULL DEFAULT '0',
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `policy_pages`
--

INSERT INTO `policy_pages` (`id`, `title`, `slug`, `current_version_id`, `is_published`, `show_in_footer`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `seo_title`, `meta_description`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Terms and Conditions', 'terms-and-conditions', 18, 1, 1, 1, 1, 1, NULL, NULL, 0, '2026-11-24 10:47:37', '2026-12-17 09:26:42'),
(2, 'Privacy Policy', 'privacy-policy', 19, 1, 1, 1, 1, 0, NULL, NULL, 1, '2026-11-24 10:47:37', '2026-12-17 09:26:42'),
(3, 'Refund and Cancellation Policy', 'refund-and-cancellation-policy', 20, 1, 1, 0, 0, 1, NULL, NULL, 2, '2026-11-24 10:47:37', '2026-12-17 09:26:42'),
(4, 'Shipping and Delivery Policy', 'shipping-and-delivery-policy', 4, 1, 1, 0, 0, 0, NULL, NULL, 3, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'Subscription Policy', 'subscription-policy', 5, 1, 1, 0, 0, 1, NULL, NULL, 4, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'Auto-Renewal Policy', 'auto-renewal-policy', 6, 1, 1, 0, 0, 0, NULL, NULL, 5, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'Acceptable Use Policy', 'acceptable-use-policy', 7, 1, 1, 0, 0, 0, NULL, NULL, 6, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'AI Usage Disclaimer', 'ai-usage-disclaimer', 8, 1, 1, 0, 0, 0, NULL, NULL, 7, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'Cookie Policy', 'cookie-policy', 9, 1, 1, 0, 0, 0, NULL, NULL, 8, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 'Data Retention Policy', 'data-retention-policy', 10, 1, 1, 0, 0, 0, NULL, NULL, 9, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 'Account Deletion Policy', 'account-deletion-policy', 11, 1, 1, 0, 0, 0, NULL, NULL, 10, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 'Contact and Grievance Information', 'contact-and-grievance-information', 12, 1, 1, 0, 0, 0, NULL, NULL, 11, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 'Reseller Agreement', 'reseller-agreement', 13, 1, 1, 0, 1, 0, NULL, NULL, 12, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 'Reseller Terms and Conditions', 'reseller-terms-and-conditions', 14, 1, 1, 0, 1, 0, NULL, NULL, 13, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(15, 'Reseller Commission Policy', 'reseller-commission-policy', 15, 1, 1, 0, 0, 0, NULL, NULL, 14, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(16, 'Reseller Payout Policy', 'reseller-payout-policy', 16, 1, 1, 0, 0, 0, NULL, NULL, 15, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(17, 'Reseller Wallet and Wholesale Purchase Policy', 'reseller-wallet-and-wholesale-purchase-policy', 17, 1, 1, 0, 0, 0, NULL, NULL, 16, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `policy_versions`
--

CREATE TABLE `policy_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `policy_page_id` bigint(20) UNSIGNED NOT NULL,
  `version` int(10) UNSIGNED NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `effective_date` date NOT NULL,
  `requires_reacceptance` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `policy_versions`
--

INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '<p><strong>Draft template — pending legal review.</strong> This Terms and Conditions for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 2, 1, '<p><strong>Draft template — pending legal review.</strong> This Privacy Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 3, 1, '<p><strong>Draft template — pending legal review.</strong> This Refund and Cancellation Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 4, 1, '<p><strong>Draft template — pending legal review.</strong> This Shipping and Delivery Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 5, 1, '<p><strong>Draft template — pending legal review.</strong> This Subscription Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 6, 1, '<p><strong>Draft template — pending legal review.</strong> This Auto-Renewal Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 7, 1, '<p><strong>Draft template — pending legal review.</strong> This Acceptable Use Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 8, 1, '<p><strong>Draft template — pending legal review.</strong> This AI Usage Disclaimer for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 9, 1, '<p><strong>Draft template — pending legal review.</strong> This Cookie Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 10, 1, '<p><strong>Draft template — pending legal review.</strong> This Data Retention Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 11, 1, '<p><strong>Draft template — pending legal review.</strong> This Account Deletion Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 12, 1, '<p><strong>Draft template — pending legal review.</strong> This Contact and Grievance Information for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 13, 1, '<p><strong>Draft template — pending legal review.</strong> This Reseller Agreement for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 14, 1, '<p><strong>Draft template — pending legal review.</strong> This Reseller Terms and Conditions for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(15, 15, 1, '<p><strong>Draft template — pending legal review.</strong> This Reseller Commission Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(16, 16, 1, '<p><strong>Draft template — pending legal review.</strong> This Reseller Payout Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(17, 17, 1, '<p><strong>Draft template — pending legal review.</strong> This Reseller Wallet and Wholesale Purchase Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(18, 1, 2, '<p>These Terms of Service (\"Terms\") govern your use of My AI Reviews at <a href=\"https://myaireviews.in\">https://myaireviews.in</a> (the \"Service\"), operated by Apollo Infotech (\"we\", \"us\", \"our\"). By signing in or using the Service you agree to these Terms and to our <a href=\"/policies/privacy-policy\">Privacy Policy</a>. If you do not agree, do not use the Service.</p>\r\n\r\n<h2>1. The Service</h2>\r\n<p>My AI Reviews connects to your Google Business Profile through Google\'s official API. It lets you see the reviews of the business profiles you manage, generate suggested replies with artificial intelligence (AI), edit them, and post, update or delete owner replies on Google.</p>\r\n\r\n<h2>2. Eligibility and authority</h2>\r\n<p>You must be at least 18 years old and able to enter a binding contract. You may connect only Google accounts and Business Profiles that you own or are authorised to manage. If you use the Service for a business or a client, you confirm that you have the authority to accept these Terms on their behalf.</p>\r\n\r\n<h2>3. Your account and Google access</h2>\r\n<ul>\r\n    <li>You sign in with Google. You are responsible for keeping your Google account secure and for all activity under your account.</li>\r\n    <li>You grant the Service permission to manage your Business Profile (the <code>business.manage</code> scope). We use this permission only to list your profiles, read reviews and post, update or delete replies when you choose to.</li>\r\n    <li>OAuth tokens are stored encrypted. You can revoke access at any time at <a href=\"https://myaccount.google.com/permissions\" target=\"_blank\" rel=\"noreferrer noopener\">https://myaccount.google.com/permissions</a>, disconnect a Google account in the Service, or delete your account.</li>\r\n</ul>\r\n\r\n<h2>4. AI-generated replies</h2>\r\n<ul>\r\n    <li>Reply drafts are created by a third-party AI provider (OpenAI) from the review and your settings. AI output can be inaccurate, incomplete or unsuitable.</li>\r\n    <li>Drafts are suggestions only. Nothing is posted to Google until you review it and click to post. <strong>You are solely responsible for every reply posted from your account</strong>, including its accuracy and its compliance with law.</li>\r\n    <li>Replies must follow Google\'s <a href=\"https://support.google.com/contributionpolicy/answer/7400114\" target=\"_blank\" rel=\"noreferrer noopener\">contribution and content policies</a>.</li>\r\n</ul>\r\n\r\n<h2>5. Acceptable use</h2>\r\n<p>You agree not to:</p>\r\n<ul>\r\n    <li>use the Service for profiles you are not authorised to manage;</li>\r\n    <li>post replies that are false, misleading, defamatory, harassing, hateful, spam, or that disclose personal information of reviewers or others;</li>\r\n    <li>offer incentives for reviews, post fake reviews or otherwise manipulate ratings;</li>\r\n    <li>break, probe or overload the Service, bypass its security or rate limits, or access other users\' data;</li>\r\n    <li>use the Service in violation of Google\'s terms, the <a href=\"https://developers.google.com/terms/api-services-user-data-policy\" target=\"_blank\" rel=\"noreferrer noopener\">Google API Services User Data Policy</a>, OpenAI\'s usage policies, or any applicable law.</li>\r\n</ul>\r\n\r\n<h2>6. Third-party services</h2>\r\n<p>The Service relies on Google and OpenAI. Your use of Google services is also governed by <a href=\"https://policies.google.com/terms\" target=\"_blank\" rel=\"noreferrer noopener\">Google\'s Terms of Service</a>. We are not responsible for the availability, changes, limits or decisions of these third parties, including Google\'s moderation of replies. My AI Reviews is not affiliated with, endorsed by or sponsored by Google LLC or OpenAI. Google and Google Business Profile are trademarks of Google LLC.</p>\r\n\r\n<h2>7. Your data</h2>\r\n<p>You keep all rights in your business information, reviews data and replies. You allow us to process them only to provide the Service, as described in our <a href=\"/policies/privacy-policy\">Privacy Policy</a>. Our use of information received from Google APIs adheres to the Google API Services User Data Policy, including the Limited Use requirements.</p>\r\n\r\n<h2>8. Fees</h2>\r\n<p>New accounts may get a free trial of 7 days. Paid plans are charged only when you choose to buy one, and the price and applicable GST are shown before you pay. Payments are not refundable, except as stated in our <a href=\"/policies/refund-and-cancellation-policy\">Refund and Cancellation Policy</a>.</p>\r\n\r\n<h2>9. Our intellectual property</h2>\r\n<p>The Service, including its software, design and content (excluding your data), belongs to Apollo Infotech. We grant you a limited, non-exclusive, non-transferable right to use the Service under these Terms.</p>\r\n\r\n<h2>10. Termination and account deletion</h2>\r\n<ul>\r\n    <li>You may stop using the Service at any time. You can delete your account from <strong>Account → Delete my account</strong>. This revokes our Google access, deletes all stored tokens and deletes all of your data from our database, as described in the Privacy Policy. Replies already posted on Google remain on Google.</li>\r\n    <li>We may suspend or terminate your access if you breach these Terms, if required by law, or if Google revokes the Service\'s API access. Where reasonable we will tell you in advance.</li>\r\n</ul>\r\n\r\n<h2>11. Disclaimer</h2>\r\n<p>The Service is provided \"as is\" and \"as available\". To the fullest extent permitted by law, we disclaim all warranties, express or implied, including fitness for a particular purpose, accuracy of AI output, and uninterrupted or error-free operation. We do not guarantee any effect on your ratings, rankings or search visibility.</p>\r\n\r\n<h2>12. Limitation of liability</h2>\r\n<p>To the fullest extent permitted by law, Apollo Infotech will not be liable for any indirect, incidental, special, consequential or punitive damages, or for loss of profits, revenue, data or goodwill, arising from your use of the Service or any reply posted from your account. Our total liability for any claim relating to the Service is limited to the amount you paid us for the Service in the 12 months before the claim, or INR 1,000 if you paid nothing.</p>\r\n\r\n<h2>13. Indemnity</h2>\r\n<p>You agree to indemnify and hold harmless Apollo Infotech from claims, damages and expenses (including reasonable legal fees) arising from your replies, your use of the Service, or your breach of these Terms.</p>\r\n\r\n<h2>14. Changes to these Terms</h2>\r\n<p>We may update these Terms. We will change the effective date above and, for material changes, notify you in the Service or by email before they apply. Continuing to use the Service after that means you accept the updated Terms.</p>\r\n\r\n<h2>15. Governing law</h2>\r\n<p>These Terms are governed by the laws of India, and the courts in Gujarat, India have exclusive jurisdiction over any dispute, subject to any mandatory consumer protections where you live.</p>\r\n\r\n<h2>16. Contact</h2>\r\n<p>Apollo Infotech<br>\r\n    Gujarat, India<br>\r\n    Contact: <a href=\"/contact\">Contact us page</a><br>\r\n    Website: <a href=\"https://myaireviews.in\">https://myaireviews.in</a></p>\r\n', '2026-12-17', 1, '2026-12-17 09:26:42', '2026-12-17 09:26:42'),
(19, 2, 2, '<p>This Privacy Policy explains how Apollo Infotech (\"we\", \"us\", \"our\") collects, uses, stores, shares and deletes information when you use My AI Reviews at <a href=\"https://myaireviews.in\">https://myaireviews.in</a> (the \"Service\"). My AI Reviews helps business owners read the Google reviews of their Google Business Profiles, draft replies with AI, and post the replies they approve.</p>\r\n\r\n<h2>1. Information we collect</h2>\r\n<h3>a) Information from Google Sign-In</h3>\r\n<p>When you sign in with Google we receive your Google account ID, name, email address and profile photo URL (the <code>openid</code>, <code>email</code> and <code>profile</code> scopes). We use these to create your account, sign you in and show who is signed in.</p>\r\n\r\n<h3>b) Information from the Google Business Profile API</h3>\r\n<p>With your permission we use the Google Business Profile API with the <code>https://www.googleapis.com/auth/business.manage</code> scope. Through it we access:</p>\r\n<ul>\r\n    <li>The Business Profile accounts and locations you manage: business name, address, primary category, website, Place ID and Google Maps link.</li>\r\n    <li>Reviews of the locations you choose to manage: reviewer display name and profile photo URL (as published on Google), star rating, review text, review dates, and any existing owner reply.</li>\r\n    <li>Average rating and total review count for those locations.</li>\r\n</ul>\r\n<p>We use this scope only to list your business profiles, read their reviews, and post, update or delete an owner reply <strong>when you click to do so</strong>. We never change your business information, and we never post a reply without your action.</p>\r\n\r\n<h3>c) OAuth tokens</h3>\r\n<p>Google gives us an access token and a refresh token so the Service can keep working without asking you to sign in every hour. Both tokens are <strong>encrypted (AES-256) before they are stored in our database</strong> and are never shown in the app, sent to any third party or used for any other purpose. We also store the token expiry time and the list of permissions you granted.</p>\r\n\r\n<h3>d) Information you enter</h3>\r\n<p>Reply settings for each business profile (SEO keywords, tone, signature), AI-drafted replies, replies you edit and post, and an activity log of drafts generated and replies posted or deleted.</p>\r\n\r\n<h3>e) Technical information</h3>\r\n<p>Session data needed to keep you signed in, including your IP address and browser user agent, and standard server and error logs.</p>\r\n\r\n<h3>WhatsApp review requests</h3>\r\n<p>When a business shares its review link, it gives us its client\'s name and mobile number. We store them with the date, the link type, the delivery status and whether the link was opened, and send them to Meta (WhatsApp) to deliver the message. The business can delete a client at any time. A client can reply STOP to receive no more messages; we keep the number only to respect that request.</p>\r\n\r\n<h2>2. How we use information</h2>\r\n<ul>\r\n    <li>To sign you in and keep your account secure.</li>\r\n    <li>To show your business profiles and reviews inside the Service.</li>\r\n    <li>To draft reply suggestions with AI when you click \"Generate\".</li>\r\n    <li>To post, update or delete replies on Google when you click to do so.</li>\r\n    <li>To keep your connection to Google working by refreshing the access token.</li>\r\n    <li>To troubleshoot errors, prevent abuse and comply with the law.</li>\r\n</ul>\r\n<p>We do not use your information for advertising, we do not sell it, and we do not build user profiles for any purpose other than providing the Service.</p>\r\n\r\n<h2>3. AI reply drafts (OpenAI)</h2>\r\n<p>When you ask for an AI draft, we send the following to OpenAI\'s API so it can write a suggested reply: the review text, star rating and reviewer display name, the business name, category and address, and your reply settings (keywords, tone, signature, and any extra instruction you type). We do not send your OAuth tokens, your email address or any other account data. OpenAI processes this data as our service provider under its API terms; according to OpenAI\'s API data policy, data sent through the API is not used to train OpenAI\'s models by default and may be kept by OpenAI for a limited time (up to 30 days) for abuse monitoring. A draft is only a suggestion: nothing is posted to Google until you review it and click \"Post reply\".</p>\r\n\r\n<h2>4. Google API Services User Data Policy and Limited Use</h2>\r\n<blockquote><p>My AI Reviews\' use and transfer to any other app of information received from Google APIs will adhere to the <a href=\"https://developers.google.com/terms/api-services-user-data-policy\" target=\"_blank\" rel=\"noreferrer noopener\">Google API Services User Data Policy</a>, including the Limited Use requirements.</p></blockquote>\r\n<p>In particular:</p>\r\n<ul>\r\n    <li>We use Google user data only to provide and improve the user-facing features of the Service described in this policy.</li>\r\n    <li>We transfer Google user data to others only as needed to provide those features (for example, review text to OpenAI to draft a reply you asked for), to comply with applicable law, or as part of a merger or acquisition with notice to you.</li>\r\n    <li>We do not use or transfer Google user data for serving advertisements, including retargeting, personalised or interest-based advertising.</li>\r\n    <li>We do not sell Google user data, and we do not use it to determine credit-worthiness or for lending purposes.</li>\r\n    <li>We do not allow humans to read Google user data unless you give us explicit permission (for example, when you ask for support), it is necessary for security purposes such as investigating abuse, or it is required to comply with law.</li>\r\n    <li>We do not use Google user data to develop, improve or train generalised artificial intelligence or machine learning models, and we do not allow our AI provider to do so.</li>\r\n</ul>\r\n\r\n<h2>5. How we share information</h2>\r\n<p>We share information only with:</p>\r\n<ul>\r\n    <li><strong>Google</strong>, to read your business profiles and reviews and to post the replies you approve.</li>\r\n    <li><strong>OpenAI</strong>, to draft reply suggestions as described in section 3.</li>\r\n    <li><strong>Our hosting provider</strong>, which stores the Service\'s database and files on our behalf.</li>\r\n    <li><strong>Authorities</strong>, when required by law, court order or to protect the rights, safety and security of our users or the Service.</li>\r\n</ul>\r\n\r\n<h2>6. Storage and security</h2>\r\n<p>All traffic to the Service uses HTTPS. OAuth access and refresh tokens are encrypted at rest with an application key that is kept outside the database. Access to the server and database is limited to authorised administrators. No method of transmission or storage is completely secure, but we take reasonable measures to protect your information.</p>\r\n\r\n<h2>7. Data retention</h2>\r\n<ul>\r\n    <li>We keep your account data, connected Google accounts, business profiles, reviews, drafts and reply settings for as long as your account is active.</li>\r\n    <li>Review data is refreshed from Google each time you sync, so it reflects what is currently on Google.</li>\r\n    <li>If you disconnect a Google account in the Service, its tokens, business profiles and saved reviews are deleted immediately.</li>\r\n    <li>If you delete your account, all of your data and tokens are deleted immediately from our live database (see section 8). Copies in server backups are overwritten within 30 days.</li>\r\n    <li>Server and error logs are kept for up to 30 days.</li>\r\n    <li>If an account is inactive for 12 months, we may delete it and all related data.</li>\r\n</ul>\r\n\r\n<h2>8. Your choices: revoke access or delete your account</h2>\r\n<h3>Delete my account</h3>\r\n<p>Sign in and open <strong>Account → Delete my account</strong>. This immediately:</p>\r\n<ul>\r\n    <li>revokes the Service\'s access tokens with Google for every connected Google account,</li>\r\n    <li>deletes all stored access and refresh tokens,</li>\r\n    <li>deletes your user account, connected Google accounts, business profiles, saved reviews, AI drafts, reply settings and activity logs, and</li>\r\n    <li>signs you out of all sessions.</li>\r\n</ul>\r\n<p>Replies you already posted on Google stay on Google, because they are part of your public Business Profile. You can delete them on Google, or delete them in the Service before deleting your account. If you cannot sign in, write to us through our <a href=\"/contact\">Contact us page</a> from the email address of your Google account and we will delete your data within 30 days.</p>\r\n\r\n<h3>Revoke Google access</h3>\r\n<p>You can remove My AI Reviews\' access to your Google account at any time at <a href=\"https://myaccount.google.com/permissions\" target=\"_blank\" rel=\"noreferrer noopener\">https://myaccount.google.com/permissions</a>. After you revoke access the Service can no longer read your reviews or post replies. Revoking access does not delete the data already stored with us; use \"Delete my account\" for that.</p>\r\n\r\n<h3>Other rights</h3>\r\n<p>You may ask us for a copy of your information, ask us to correct it, or withdraw your consent at any time through our <a href=\"/contact\">Contact us page</a>. We will respond within 30 days.</p>\r\n\r\n<h2>9. Cookies</h2>\r\n<p>We use only essential cookies: a session cookie to keep you signed in, a security (CSRF) cookie, and an optional \"remember me\" cookie. We do not use advertising or analytics cookies. The Google sign-in button loads Google\'s script from accounts.google.com, which is governed by <a href=\"https://policies.google.com/privacy\" target=\"_blank\" rel=\"noreferrer noopener\">Google\'s Privacy Policy</a>.</p>\r\n\r\n<h2>10. International processing</h2>\r\n<p>Your information may be processed in countries other than your own, including the country where our servers are hosted and the United States (where Google and OpenAI process data). We rely on these providers\' safeguards for such transfers.</p>\r\n\r\n<h2>11. Children</h2>\r\n<p>The Service is meant for businesses and is not directed to anyone under 18. We do not knowingly collect data from children.</p>\r\n\r\n<h2>12. Changes to this policy</h2>\r\n<p>We may update this policy. We will change the effective date above and, for material changes, notify you in the Service or by email before the change applies.</p>\r\n\r\n<h2>13. Contact us</h2>\r\n<p>Apollo Infotech<br>\r\n    Gujarat, India<br>\r\n    Contact: <a href=\"/contact\">Contact us page</a><br>\r\n    Website: <a href=\"https://myaireviews.in\">https://myaireviews.in</a></p>\r\n\r\n<p>See also our <a href=\"/policies/terms-and-conditions\">Terms of Service</a>.</p>\r\n', '2026-12-17', 1, '2026-12-17 09:26:42', '2026-12-17 09:26:42'),
(20, 3, 2, '<p><strong>All sales are final. We do not offer returns, refunds or exchanges</strong> on any purchase from Apollo Infotech for My AI Reviews, except in the few cases listed in section 4. This policy is part of our <a href=\"/policies/terms-and-conditions\">Terms and Conditions</a>. Please read it before you pay.</p>\r\n\r\n<h2>1. Try before you pay</h2>\r\n<p>New accounts may get a free trial of 7 days. Please use it to check that the Service suits your business before you buy.</p>\r\n\r\n<h2>2. No refund</h2>\r\n<p>Once a payment is made, it is not refundable. This applies to:</p>\r\n<ul>\r\n<li>subscription plans, additional QR plans and renewals, including auto-renewal;</li>\r\n<li>AI credit packs and WhatsApp message packages, whether used, partly used or unused;</li>\r\n<li>printed acrylic stands, because each one is made with your own name, logo and QR code.</li>\r\n</ul>\r\n<p>We do not give a refund if you:</p>\r\n<ul>\r\n<li>changed your mind, chose the wrong plan, or did not use the Service;</li>\r\n<li>closed your account or stopped using the Service before your plan ended;</li>\r\n<li>did not get a particular number of reviews, rating or search position;</li>\r\n<li>had a review, reply or message delayed, removed or restricted by Google or WhatsApp;</li>\r\n<li>had your account suspended for breaking our Terms.</li>\r\n</ul>\r\n\r\n<h2>3. No return or exchange</h2>\r\n<p>Printed stands cannot be returned or exchanged. Please check the name, logo, QR code and artwork carefully before you approve printing. We are not responsible for a mistake in artwork that you approved.</p>\r\n\r\n<h2>4. The only exceptions</h2>\r\n<ul>\r\n<li><strong>Payment error:</strong> you were charged twice or charged the wrong amount. We return the extra amount.</li>\r\n<li><strong>Plan not activated:</strong> you paid, but we could not activate what you bought.</li>\r\n<li><strong>Faulty stand:</strong> your stand arrived damaged, defective or different from the approved artwork. Contact us within 7 days of delivery with your order number and clear photos, and we will replace it free of charge.</li>\r\n<li><strong>Required by law:</strong> any other case where the law gives you a right to a return or refund. Nothing in this policy takes away that right.</li>\r\n</ul>\r\n<p>Any amount due in these cases is sent to the original payment method. Banks usually take 5 to 7 working days to credit it.</p>\r\n\r\n<h2>5. Cancelling a subscription</h2>\r\n<ul>\r\n<li>You can switch off auto-renewal at any time in My Subscriptions. Do this before the renewal date, because a renewal charge is not refunded.</li>\r\n<li>After you cancel, your plan keeps working until the end of the period you paid for. The unused part is not refunded.</li>\r\n</ul>\r\n\r\n<h2>6. Purchases through a reseller</h2>\r\n<p>The same policy applies to a plan bought through a reseller. If you paid a reseller directly, please contact the reseller first.</p>\r\n\r\n<h2>7. Contact</h2>\r\n<p>To report a case under section 4, use our <a href=\"/contact\">Contact us page</a> or open a ticket in Help &amp; Support with your order or invoice number. We will acknowledge it within 48 hours and aim to resolve it within one month.</p>\r\n<p>Apollo Infotech<br>Gujarat, India<br>Contact: <a href=\"/contact\">Contact us page</a></p>\r\n', '2026-12-17', 0, '2026-12-17 09:26:42', '2026-12-17 09:26:42');

-- --------------------------------------------------------

--
-- Table structure for table `questionnaire_versions`
--

CREATE TABLE `questionnaire_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED NOT NULL,
  `version` int(10) UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `question_template_id` bigint(20) UNSIGNED DEFAULT NULL,
  `template_mode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questionnaire_versions`
--

INSERT INTO `questionnaire_versions` (`id`, `review_campaign_id`, `version`, `status`, `question_template_id`, `template_mode`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'published', 10, 'manual', '2026-12-11 06:33:57', '2026-12-11 06:31:33', '2026-12-11 06:33:57'),
(2, 1, 2, 'draft', 10, 'manual', NULL, '2026-12-11 06:33:58', '2026-12-11 06:33:58'),
(3, 2, 1, 'superseded', 14, 'manual', '2026-12-11 07:34:58', '2026-12-11 07:28:09', '2026-12-11 07:38:18'),
(4, 2, 2, 'published', 14, 'manual', '2026-12-11 07:38:18', '2026-12-11 07:34:59', '2026-12-11 07:38:18'),
(5, 2, 3, 'draft', 14, 'manual', NULL, '2026-12-11 07:38:18', '2026-12-11 07:38:18'),
(6, 3, 1, 'published', 1, 'manual', '2026-12-11 09:44:50', '2026-12-11 09:40:22', '2026-12-11 09:44:50'),
(7, 3, 2, 'draft', 1, 'manual', NULL, '2026-12-11 09:44:51', '2026-12-11 09:44:51'),
(10, 5, 1, 'published', NULL, 'manual', '2026-12-15 08:38:35', '2026-12-15 08:35:20', '2026-12-15 08:38:35'),
(11, 5, 2, 'draft', NULL, 'manual', NULL, '2026-12-15 08:38:36', '2026-12-15 08:38:36'),
(12, 6, 1, 'published', NULL, 'manual', '2026-12-17 09:04:03', '2026-12-17 08:58:32', '2026-12-17 09:04:03'),
(13, 6, 2, 'draft', NULL, 'manual', NULL, '2026-12-17 09:04:04', '2026-12-17 09:04:04');

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

CREATE TABLE `questions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `questionnaire_version_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` json DEFAULT NULL,
  `placeholder` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `help_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `allow_other` tinyint(1) NOT NULL DEFAULT '0',
  `allow_neutral` tinyint(1) NOT NULL DEFAULT '0',
  `min_select` smallint(5) UNSIGNED DEFAULT NULL,
  `max_select` smallint(5) UNSIGNED DEFAULT NULL,
  `max_chars` smallint(5) UNSIGNED DEFAULT NULL,
  `scale` tinyint(3) UNSIGNED NOT NULL DEFAULT '5',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `show_for` json DEFAULT NULL,
  `source` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `questions`
--

INSERT INTO `questions` (`id`, `questionnaire_version_id`, `title`, `type`, `options`, `placeholder`, `help_text`, `is_required`, `allow_other`, `allow_neutral`, `min_select`, `max_select`, `max_chars`, `scale`, `sort_order`, `is_active`, `show_for`, `source`, `created_at`, `updated_at`) VALUES
(1, 1, 'Which service did you use today?', 'multi_select', '[\"Website Design\", \"Domain & Hosting\", \"Mobile Application Development\", \"SEO\", \"Social Media Marketing\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 06:32:03', '2026-12-11 06:33:28'),
(2, 1, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 06:32:03', '2026-12-11 06:32:03'),
(3, 1, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 06:32:03', '2026-12-11 06:32:03'),
(4, 1, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 06:32:03', '2026-12-11 06:32:03'),
(5, 1, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-12-11 06:32:03', '2026-12-11 06:32:03'),
(6, 1, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 6, 1, '[\"good\"]', 'template', '2026-12-11 06:33:44', '2026-12-11 06:33:44'),
(7, 1, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 7, 1, '[\"average\"]', 'template', '2026-12-11 06:33:44', '2026-12-11 06:33:44'),
(8, 1, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 8, 1, '[\"poor\"]', 'template', '2026-12-11 06:33:44', '2026-12-11 06:33:44'),
(9, 1, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 9, 1, '[\"poor\", \"average\"]', 'template', '2026-12-11 06:33:44', '2026-12-11 06:33:44'),
(10, 2, 'Which service did you use today?', 'multi_select', '[\"Website Design\", \"Domain & Hosting\", \"Mobile Application Development\", \"SEO\", \"Social Media Marketing\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(11, 2, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(12, 2, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(13, 2, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(14, 2, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 6, 1, NULL, 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(15, 2, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 5, 1, '[\"good\"]', 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(16, 2, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 7, 1, '[\"average\"]', 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(17, 2, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 8, 1, '[\"poor\"]', 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(18, 2, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 9, 1, '[\"poor\", \"average\"]', 'template', '2026-12-11 06:33:58', '2026-12-11 06:38:09'),
(19, 3, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 07:28:16', '2026-12-11 07:28:16'),
(20, 3, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 07:28:16', '2026-12-11 07:28:16'),
(21, 3, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 07:28:16', '2026-12-11 07:28:16'),
(22, 3, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 07:28:16', '2026-12-11 07:28:16'),
(23, 3, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-12-11 07:28:16', '2026-12-11 07:28:16'),
(24, 4, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 07:34:59', '2026-12-11 07:34:59'),
(25, 4, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 07:34:59', '2026-12-11 07:34:59'),
(26, 4, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 07:34:59', '2026-12-11 07:34:59'),
(27, 4, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 07:34:59', '2026-12-11 07:34:59'),
(28, 4, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-12-11 07:34:59', '2026-12-11 07:34:59'),
(29, 5, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 07:38:18', '2026-12-11 07:38:18'),
(30, 5, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 07:38:18', '2026-12-11 07:38:18'),
(31, 5, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 07:38:18', '2026-12-11 07:38:18'),
(32, 5, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 07:38:18', '2026-12-11 07:38:18'),
(33, 5, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-12-11 07:38:18', '2026-12-11 07:38:18'),
(34, 6, 'Which service did you use today?', 'single_select', '[\"Dental Cleaning\", \"Root Canal Treatment\", \"Dental Implants\", \"Teeth Whitening\", \"Braces & Aligners\", \"Tooth Extraction\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 09:40:37', '2026-12-11 09:40:37'),
(35, 6, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 09:40:37', '2026-12-11 09:40:37'),
(36, 6, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 09:40:37', '2026-12-11 09:40:37'),
(37, 6, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 09:40:37', '2026-12-11 09:40:37'),
(38, 6, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-12-11 09:40:37', '2026-12-11 09:40:37'),
(39, 7, 'Which service did you use today?', 'single_select', '[\"Dental Cleaning\", \"Root Canal Treatment\", \"Dental Implants\", \"Teeth Whitening\", \"Braces & Aligners\", \"Tooth Extraction\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-11 09:44:51', '2026-12-11 09:44:51'),
(40, 7, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-12-11 09:44:51', '2026-12-11 09:44:51'),
(41, 7, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-12-11 09:44:51', '2026-12-11 09:44:51'),
(42, 7, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-12-11 09:44:51', '2026-12-11 09:44:51'),
(43, 7, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-12-11 09:44:51', '2026-12-11 09:44:51'),
(54, 10, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 0, 1, NULL, 'manual', '2026-12-15 08:35:24', '2026-12-15 08:35:24'),
(55, 10, 'Glad you had a good experience at Royal Glow Beauty Studio! What did you like the most?', 'multi_select', '[\"Skilled stylist\", \"Exactly the look I wanted\", \"Hygienic tools & setup\", \"Relaxing ambience\", \"On-time appointment\", \"Value for money\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 1, 1, '[\"good\"]', 'template', '2026-12-15 08:36:03', '2026-12-15 08:36:03'),
(56, 10, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better consultation\", \"Better hygiene\", \"More relaxing ambience\", \"Better pricing\", \"Better quality products\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"average\"]', 'template', '2026-12-15 08:36:03', '2026-12-15 08:36:03'),
(57, 10, 'Sorry about that. What went wrong?', 'multi_select', '[\"Not the result I asked for\", \"Long waiting time\", \"Hygiene concerns\", \"Rushed service\", \"Overpriced\", \"Rude staff\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"poor\"]', 'template', '2026-12-15 08:36:03', '2026-12-15 08:36:03'),
(58, 10, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 4, 1, '[\"poor\", \"average\"]', 'template', '2026-12-15 08:36:03', '2026-12-15 08:36:03'),
(59, 11, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 0, 1, NULL, 'manual', '2026-12-15 08:38:36', '2026-12-15 08:38:36'),
(60, 11, 'Glad you had a good experience at Royal Glow Beauty Studio! What did you like the most?', 'multi_select', '[\"Skilled stylist\", \"Exactly the look I wanted\", \"Hygienic tools & setup\", \"Relaxing ambience\", \"On-time appointment\", \"Value for money\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 1, 1, '[\"good\"]', 'template', '2026-12-15 08:38:36', '2026-12-15 08:38:36'),
(61, 11, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better consultation\", \"Better hygiene\", \"More relaxing ambience\", \"Better pricing\", \"Better quality products\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"average\"]', 'template', '2026-12-15 08:38:36', '2026-12-15 08:38:36'),
(62, 11, 'Sorry about that. What went wrong?', 'multi_select', '[\"Not the result I asked for\", \"Long waiting time\", \"Hygiene concerns\", \"Rushed service\", \"Overpriced\", \"Rude staff\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"poor\"]', 'template', '2026-12-15 08:38:36', '2026-12-15 08:38:36'),
(63, 11, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 4, 1, '[\"poor\", \"average\"]', 'template', '2026-12-15 08:38:36', '2026-12-15 08:38:36'),
(64, 12, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-17 09:00:16', '2026-12-17 09:00:16'),
(65, 12, 'Glad you had a good experience at Pearl Smile Dental Clinic! What did you like the most?', 'multi_select', '[\"Gentle, painless treatment\", \"Doctor explained everything clearly\", \"Clean & hygienic clinic\", \"Friendly staff\", \"On-time appointment\", \"Fair & transparent charges\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-17 09:00:16', '2026-12-17 09:00:16'),
(66, 12, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Clearer treatment explanation\", \"More transparent charges\", \"Better appointment scheduling\", \"Friendlier front desk\", \"Better follow-up care\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-17 09:00:16', '2026-12-17 09:00:16'),
(67, 12, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Treatment not explained\", \"Discomfort during treatment\", \"Hygiene concerns\", \"Charges higher than told\", \"Rude staff behaviour\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-17 09:00:16', '2026-12-17 09:00:16'),
(68, 12, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-17 09:00:16', '2026-12-17 09:00:16'),
(69, 13, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-17 09:04:04', '2026-12-17 09:04:04'),
(70, 13, 'Glad you had a good experience at Pearl Smile Dental Clinic! What did you like the most?', 'multi_select', '[\"Gentle, painless treatment\", \"Doctor explained everything clearly\", \"Clean & hygienic clinic\", \"Friendly staff\", \"On-time appointment\", \"Fair & transparent charges\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-17 09:04:04', '2026-12-17 09:04:04'),
(71, 13, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Clearer treatment explanation\", \"More transparent charges\", \"Better appointment scheduling\", \"Friendlier front desk\", \"Better follow-up care\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-17 09:04:04', '2026-12-17 09:04:04'),
(72, 13, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Treatment not explained\", \"Discomfort during treatment\", \"Hygiene concerns\", \"Charges higher than told\", \"Rude staff behaviour\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-17 09:04:04', '2026-12-17 09:04:04'),
(73, 13, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-17 09:04:04', '2026-12-17 09:04:04');

-- --------------------------------------------------------

--
-- Table structure for table `question_templates`
--

CREATE TABLE `question_templates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `industry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `services` json DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `questions` json NOT NULL,
  `language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_templates`
--

INSERT INTO `question_templates` (`id`, `industry_id`, `category`, `services`, `name`, `version`, `questions`, `language`, `is_active`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, NULL, 'Dental Clinics — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Dental Cleaning\", \"Root Canal Treatment\", \"Dental Implants\", \"Teeth Whitening\", \"Braces & Aligners\", \"Tooth Extraction\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 2, NULL, NULL, 'Hospitals and Clinics — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"OPD Consultation\", \"Diagnostics\", \"Pharmacy\", \"In-patient Care\", \"Emergency\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 3, NULL, NULL, 'Restaurants — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Dine-in\", \"Takeaway\", \"Home Delivery\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 4, NULL, NULL, 'Cafes — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Coffee\", \"Snacks\", \"Desserts\", \"Seating & Wi-Fi\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 5, NULL, NULL, 'Hotels — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Room Stay\", \"Restaurant\", \"Banquet\", \"Front Desk\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 6, NULL, NULL, 'Salons — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Haircut\", \"Hair Colour\", \"Facial\", \"Manicure & Pedicure\", \"Bridal Makeup\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 7, NULL, NULL, 'Retail Stores — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"In-store Shopping\", \"Billing\", \"Product Range\", \"Returns & Exchange\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 8, NULL, NULL, 'Automobile Service Centers — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"General Service\", \"Repairs\", \"Body Work\", \"Car Wash\", \"Insurance Claims\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 9, NULL, NULL, 'Manufacturers — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Product Quality\", \"Order Fulfilment\", \"After-sales Support\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 10, NULL, NULL, 'Software Companies — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Implementation\", \"Custom Development\", \"Support & Maintenance\", \"Training\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 11, NULL, NULL, 'Real Estate Companies — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Site Visit\", \"Booking Process\", \"Documentation\", \"Possession & Handover\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 12, NULL, NULL, 'Educational Institutes — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Classroom Teaching\", \"Online Classes\", \"Admissions\", \"Study Material\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 13, NULL, NULL, 'Professional Services — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Consultation\", \"Documentation\", \"Advisory\", \"Compliance Filing\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 14, NULL, NULL, 'Other Businesses — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Product\", \"Service\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `receipt_vouchers`
--

CREATE TABLE `receipt_vouchers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `number` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED NOT NULL,
  `amount` bigint(20) NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `amount` bigint(20) NOT NULL,
  `item_allocation` json DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `gateway_refund_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoke_entitlement` tinyint(1) NOT NULL DEFAULT '1',
  `requested_by_admin` bigint(20) UNSIGNED DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `report_exports`
--

CREATE TABLE `report_exports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `report` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filters` json DEFAULT NULL,
  `format` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resellers`
--

CREATE TABLE `resellers` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_type` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `website` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state_code` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pin_code` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'India',
  `gst_registered` tinyint(1) NOT NULL DEFAULT '0',
  `gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pan` text COLLATE utf8mb4_unicode_ci,
  `expected_volume` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason_for_joining` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_approval',
  `commission_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `wallet_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `renewal_commission_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_pricing_profile_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `resellers`
--

INSERT INTO `resellers` (`id`, `code`, `contact_name`, `company_name`, `business_type`, `email`, `mobile`, `website`, `address`, `city`, `state`, `state_code`, `pin_code`, `country`, `gst_registered`, `gstin`, `pan`, `expected_volume`, `reason_for_joining`, `status`, `commission_enabled`, `wallet_enabled`, `renewal_commission_enabled`, `reseller_pricing_profile_id`, `rejection_reason`, `approved_at`, `approved_by`, `created_at`, `updated_at`) VALUES
(1, 'ALOH7716', 'test reseller', 'Aloha to Omega Learning Center', 'Digital marketing agency', 'dev4.apolloinfotech@gmail.com', '9987654321', 'https://www.apolloinfotech.com/', '3/2, Barnaby Road, Kilpauk,', 'Chennai', 'Tamil Nadu', '33', '600010', 'India', 0, NULL, 'eyJpdiI6IkRDcFZRY3BVWjh1ZjZmdkZFWG5OUWc9PSIsInZhbHVlIjoiMTN1MVBYU3JJcUtwWDNKYnhkK0t5QT09IiwibWFjIjoiNmUxMDIzMjA5MDMwYjFmMWRkMGI4M2M2MzJlMDhiMmU1MGEyMjljOTg4ZGQ4ZDBlOWJjYTI5ZTQ1OTQ3NGRhMCIsInRhZyI6IiJ9', '1–5', NULL, 'active', 1, 0, 1, NULL, NULL, '2026-12-15 10:23:13', 1, '2026-12-15 10:23:13', '2026-12-15 10:23:13');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_commission_rules`
--

CREATE TABLE `reseller_commission_rules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `item_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `calc_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `deduct_gateway_fees` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_commission_rules`
--

INSERT INTO `reseller_commission_rules` (`id`, `reseller_id`, `item_type`, `plan_id`, `calc_type`, `value`, `deduct_gateway_fees`, `is_active`, `approved_at`, `approved_by`, `created_at`, `updated_at`) VALUES
(1, NULL, 'subscription_new', NULL, 'percent', 20.00, 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, NULL, 'subscription_renewal', NULL, 'percent', 10.00, 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, NULL, 'additional_qr', NULL, 'percent', 10.00, 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, NULL, 'ai_package', NULL, 'percent', 10.00, 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_commission_transactions`
--

CREATE TABLE `reseller_commission_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `order_item_id` bigint(20) UNSIGNED DEFAULT NULL,
  `refund_id` bigint(20) UNSIGNED DEFAULT NULL,
  `parent_id` bigint(20) UNSIGNED DEFAULT NULL,
  `entry_type` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `basis_amount` bigint(20) NOT NULL DEFAULT '0',
  `rule_snapshot` json DEFAULT NULL,
  `amount` bigint(20) NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `hold_until` timestamp NULL DEFAULT NULL,
  `reseller_payout_request_id` bigint(20) UNSIGNED DEFAULT NULL,
  `dedupe_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_customer_assignments`
--

CREATE TABLE `reseller_customer_assignments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attributed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_customer_assignments`
--

INSERT INTO `reseller_customer_assignments` (`id`, `reseller_id`, `business_account_id`, `source`, `attributed_at`, `ends_at`, `is_current`, `created_at`, `updated_at`) VALUES
(1, 1, 6, 'reseller_onboarding', '2026-12-17 08:44:14', NULL, 1, '2026-12-17 08:44:14', '2026-12-17 08:44:14');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_customer_transfer_logs`
--

CREATE TABLE `reseller_customer_transfer_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `from_reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `admin_id` bigint(20) UNSIGNED NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_marketing_materials`
--

CREATE TABLE `reseller_marketing_materials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `template_body` longtext COLLATE utf8mb4_unicode_ci,
  `industry_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_password_reset_tokens`
--

CREATE TABLE `reseller_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_payout_profiles`
--

CREATE TABLE `reseller_payout_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `account_holder` text COLLATE utf8mb4_unicode_ci,
  `bank_name` text COLLATE utf8mb4_unicode_ci,
  `account_number` text COLLATE utf8mb4_unicode_ci,
  `ifsc` text COLLATE utf8mb4_unicode_ci,
  `upi_id` text COLLATE utf8mb4_unicode_ci,
  `verified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_payout_requests`
--

CREATE TABLE `reseller_payout_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `gross_amount` bigint(20) UNSIGNED NOT NULL,
  `gst_amount` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `tds_amount` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `adjustment_amount` bigint(20) NOT NULL DEFAULT '0',
  `net_amount` bigint(20) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `processed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_plan_prices`
--

CREATE TABLE `reseller_plan_prices` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_pricing_profile_id` bigint(20) UNSIGNED NOT NULL,
  `item_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint(20) UNSIGNED NOT NULL,
  `wholesale_price` bigint(20) UNSIGNED NOT NULL,
  `max_resale_price` bigint(20) UNSIGNED DEFAULT NULL,
  `min_quantity` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_pricing_profiles`
--

CREATE TABLE `reseller_pricing_profiles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_product_discounts`
--

CREATE TABLE `reseller_product_discounts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `product_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'plan | ai_package | physical_product',
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `discount_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'percent | fixed',
  `value` decimal(10,2) NOT NULL,
  `applies_to_renewal` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_product_discounts`
--

INSERT INTO `reseller_product_discounts` (`id`, `reseller_id`, `product_type`, `product_id`, `discount_type`, `value`, `applies_to_renewal`, `is_active`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 'plan', 4, 'percent', 30.00, 1, 1, 1, '2026-12-15 10:23:14', '2026-12-15 10:23:14'),
(2, 1, 'plan', 1, 'percent', 10.00, 1, 1, 1, '2026-12-15 10:23:14', '2026-12-15 10:23:14');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_referral_events`
--

CREATE TABLE `reseller_referral_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_account_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_referral_events`
--

INSERT INTO `reseller_referral_events` (`id`, `reseller_id`, `type`, `business_account_id`, `ip_hash`, `created_at`) VALUES
(1, 1, 'click', NULL, 'fa2c170e1c0aa7cd1efbaadfe0434faf6779ec998a8e807ba5dd85caa3b738df', '2026-12-17 12:01:10');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_users`
--

CREATE TABLE `reseller_users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `credentials_sent_at` timestamp NULL DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'owner',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `terms_accepted_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terms_accepted_user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_users`
--

INSERT INTO `reseller_users` (`id`, `reseller_id`, `name`, `email`, `password`, `must_change_password`, `credentials_sent_at`, `role`, `remember_token`, `created_at`, `updated_at`, `terms_accepted_at`, `terms_accepted_ip`, `terms_accepted_user_agent`) VALUES
(1, 1, 'test reseller', 'dev4.apolloinfotech@gmail.com', '$2y$12$dX6zgDW/rNTZ0oFDpSvCUOqNsJ.xNRp8gmWtn9sGlpvHggQavKLd.', 0, '2026-12-15 10:23:14', 'owner', 'zcPGOibO1Dz0NrgKOs7ufg8ZZZrWWuAU2uQT5ZveKrglyrZ3XXcfblBupYoQ', '2026-12-15 10:23:14', '2026-12-17 09:29:14', '2026-12-17 09:29:14', '152.59.5.40', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_wallet_transactions`
--

CREATE TABLE `reseller_wallet_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED NOT NULL,
  `direction` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint(20) UNSIGNED NOT NULL,
  `balance_after` bigint(20) NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint(20) UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `supporting_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `review_campaigns`
--

CREATE TABLE `review_campaigns` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `business_profile_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `public_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qr_uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `google_review_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `welcome_message` text COLLATE utf8mb4_unicode_ci,
  `thank_you_message` text COLLATE utf8mb4_unicode_ci,
  `brand_color` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#4f46e5',
  `languages` json DEFAULT NULL,
  `ai_settings` json DEFAULT NULL,
  `active_questionnaire_version_id` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `activated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `review_campaigns`
--

INSERT INTO `review_campaigns` (`id`, `business_account_id`, `business_profile_id`, `name`, `public_id`, `qr_uuid`, `google_review_url`, `welcome_message`, `thank_you_message`, `brand_color`, `languages`, `ai_settings`, `active_questionnaire_version_id`, `status`, `activated_at`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'Apollo Infotech — Main QR', 'oqlwlgsnp8', '935a3b2f-3f78-43b7-a707-4753d403b80f', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 1, 'active', '2026-12-11 06:34:08', '2026-12-11 06:31:33', '2026-12-11 06:34:08'),
(2, 1, 2, 'Apollo — Main QR', 'l6112gid6v', '40436b32-366f-44fd-84c1-383dd969bc8f', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 4, 'archived', '2026-12-11 07:38:22', '2026-12-11 07:28:09', '2026-12-11 09:30:41'),
(3, 3, 3, 'Apollo — Main QR', 'qyyebtycez', 'b69113a2-acc4-453a-a3d5-e8025b08d4e0', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 6, 'active', '2026-12-11 09:46:54', '2026-12-11 09:40:22', '2026-12-11 09:46:54'),
(5, 1, 5, 'Royal Glow Beauty Studio — Main QR', 'gva0hqikml', '8f699b27-27a9-49cb-ac13-f0f7d84ee19b', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 10, 'active', '2026-12-15 08:46:20', '2026-12-15 08:35:20', '2026-12-15 08:46:20'),
(6, 6, 6, 'Pearl Smile Dental Clinic — Main QR', 'fwfenr0ms9', '7d60901c-32b4-4fd3-a097-f510267e1dac', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 12, 'active', '2026-12-17 09:01:18', '2026-12-17 08:58:32', '2026-12-17 09:04:03');

-- --------------------------------------------------------

--
-- Table structure for table `review_drafts`
--

CREATE TABLE `review_drafts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `feedback_session_id` bigint(20) UNSIGNED NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempt` tinyint(3) UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `review_events`
--

CREATE TABLE `review_events` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED NOT NULL,
  `feedback_session_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `review_events`
--

INSERT INTO `review_events` (`id`, `review_campaign_id`, `feedback_session_id`, `type`, `event_date`, `created_at`) VALUES
(1, 1, NULL, 'visit', '2026-12-11', '2026-12-11 06:34:30'),
(2, 1, 1, 'started', '2026-12-11', '2026-12-11 06:34:39'),
(3, 1, 1, 'completed', '2026-12-11', '2026-12-11 06:35:36'),
(12, 2, NULL, 'visit', '2026-12-12', '2026-12-12 13:59:12'),
(13, 2, NULL, 'visit', '2026-12-12', '2026-12-12 13:59:36'),
(14, 2, NULL, 'visit', '2026-12-12', '2026-12-12 14:00:47'),
(15, 2, NULL, 'visit', '2026-12-12', '2026-12-12 14:00:58'),
(16, 2, NULL, 'visit', '2026-12-13', '2026-12-13 12:34:34'),
(17, 2, NULL, 'visit', '2026-12-15', '2026-12-15 08:46:58'),
(18, 2, NULL, 'visit', '2026-12-15', '2026-12-15 08:47:05'),
(19, 2, NULL, 'visit', '2026-12-15', '2026-12-15 08:47:15'),
(20, 5, NULL, 'visit', '2026-12-15', '2026-12-15 08:47:28'),
(21, 5, 3, 'started', '2026-12-15', '2026-12-15 08:47:35'),
(22, 5, 3, 'completed', '2026-12-15', '2026-12-15 08:47:46'),
(23, 5, 3, 'review_to_google', '2026-12-15', '2026-12-15 08:47:50'),
(24, 5, 3, 'google_click', '2026-12-15', '2026-12-15 08:47:50'),
(25, 5, 3, 'copied', '2026-12-15', '2026-12-15 08:47:50'),
(26, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:41:57'),
(27, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:43:33'),
(28, 5, 4, 'started', '2026-12-16', '2026-12-16 08:44:51'),
(29, 5, 4, 'completed', '2026-12-16', '2026-12-16 08:45:53'),
(30, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:47:02'),
(31, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:47:53'),
(32, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:48:08'),
(33, 5, 5, 'started', '2026-12-16', '2026-12-16 08:48:29'),
(34, 5, 5, 'completed', '2026-12-16', '2026-12-16 08:48:36'),
(35, 5, 5, 'google_click', '2026-12-16', '2026-12-16 08:49:09'),
(36, 5, 5, 'review_to_google', '2026-12-16', '2026-12-16 08:49:09'),
(37, 5, 5, 'copied', '2026-12-16', '2026-12-16 08:49:09'),
(38, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:55:30'),
(39, 5, 6, 'started', '2026-12-16', '2026-12-16 08:55:50'),
(40, 5, 6, 'completed', '2026-12-16', '2026-12-16 08:57:31'),
(41, 5, 6, 'write_own', '2026-12-16', '2026-12-16 08:58:06'),
(42, 5, NULL, 'visit', '2026-12-16', '2026-12-16 08:59:16'),
(43, 5, 7, 'started', '2026-12-16', '2026-12-16 08:59:21'),
(44, 5, 7, 'completed', '2026-12-16', '2026-12-16 08:59:29'),
(45, 5, 7, 'review_submitted', '2026-12-16', '2026-12-16 09:00:01'),
(46, 5, NULL, 'visit', '2026-12-16', '2026-12-16 09:04:53'),
(47, 5, NULL, 'visit', '2026-12-16', '2026-12-16 09:50:02'),
(48, 5, 8, 'started', '2026-12-16', '2026-12-16 09:50:06'),
(49, 5, 8, 'completed', '2026-12-16', '2026-12-16 09:50:11'),
(50, 5, NULL, 'visit', '2026-12-16', '2026-12-16 09:50:15'),
(51, 5, 9, 'started', '2026-12-16', '2026-12-16 09:50:19'),
(52, 5, 9, 'completed', '2026-12-16', '2026-12-16 09:50:22'),
(53, 5, NULL, 'visit', '2026-12-16', '2026-12-16 09:54:20'),
(54, 5, 10, 'started', '2026-12-16', '2026-12-16 09:54:24'),
(55, 5, 10, 'completed', '2026-12-16', '2026-12-16 09:54:31'),
(56, 5, NULL, 'visit', '2026-12-16', '2026-12-16 12:08:21'),
(57, 5, NULL, 'visit', '2026-12-16', '2026-12-16 12:11:09'),
(58, 5, 11, 'started', '2026-12-16', '2026-12-16 12:11:22'),
(59, 5, 11, 'completed', '2026-12-16', '2026-12-16 12:11:32'),
(60, 5, 11, 'google_click', '2026-12-16', '2026-12-16 12:11:49'),
(61, 5, 11, 'copied', '2026-12-16', '2026-12-16 12:11:49'),
(62, 5, 11, 'review_to_google', '2026-12-16', '2026-12-16 12:11:49'),
(63, 5, NULL, 'visit', '2026-12-16', '2026-12-16 12:20:53'),
(64, 5, NULL, 'visit', '2026-12-16', '2026-12-16 12:21:06'),
(65, 5, NULL, 'visit', '2026-12-16', '2026-12-16 12:35:44'),
(66, 6, NULL, 'visit', '2026-12-17', '2026-12-17 09:04:28'),
(67, 5, NULL, 'visit', '2026-12-17', '2026-12-17 11:54:48'),
(68, 5, NULL, 'visit', '2026-12-17', '2026-12-17 11:55:10'),
(69, 5, NULL, 'direct_google_click', '2026-12-17', '2026-12-17 11:56:17'),
(70, 5, NULL, 'visit', '2026-12-17', '2026-12-17 11:56:29');

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_super` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `label`, `is_super`, `created_at`, `updated_at`) VALUES
(1, 'super_admin', 'Super Admin', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'finance', 'Finance & Accounts', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'support', 'Customer Support', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'reseller_manager', 'Reseller Manager', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'content', 'Content Manager', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('03Oy2TA4tFGeNDcB83c38EBjEeA3oMKia7vrgwJK', NULL, '207.46.13.92', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm) Chrome/116.0.1938.76 Safari/537.36', 'ZXlKcGRpSTZJalZLT0d4Nk0ydERiSHBTUzBkQk5FSlViRGhtZGxFOVBTSXNJblpoYkhWbElqb2lNVnBOYVN0VmMzaE9MMmhxZURkQ1NsWkJUVEZSUTNGVGJtcDBhWEpCU1hwcGVtNDViV0UxUWtaSFkyZzBlbVV3TTNBNGRUWmpWR3RJVmtoR00yRXdOVFF6TlRsTlJXVnFjVTlMTjBvNVVHOXZabkZrUmxGbmRGWk1RbXRrZDJ0UFEwdGFXVVJtVTFsUGRVRjRhMlZYVlhGSlpWVklaMHhJZWxGb1FtZE1Xbk5tUVVKNFVubHBkMlk0U0ROcE9EQnBaRVV2VnpReVdGcFVRVXc0WmpOVFEwUkllVXRtWmxaT0swSnFUMGRKYVZkelVUbHlSVFoxT1ZWM1lWSTJlRXRGT0daWVYxUnFNVGxWVlZOSFdreERXbTh3ZDNwaVRUZE5VMVZLUkhReFkxWXZaMHhQVkU1blZrOXVWSFpyZGxwMlMwbEdTVTFJTHl0RWJXbHliazFSWWlJc0ltMWhZeUk2SW1VeU16RTFNV1kyTTJGak4ySTRZVE15TnpVM05tVXdZakJoTnpBek1tSTRZekF3WldWak1HRTNNRGt6WXpVMU1tVTJNMlpsWmpVMlltSXlaREl6WWpRaUxDSjBZV2NpT2lJaWZRPT0=', 1797502467),
('18qGuvEZx02NcFq2dTNbqfz0KCmS9HtLpFvsppNZ', NULL, '40.160.21.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJaXM1UjJkMFFYZzJUVVoyZDBGeU1XVk9hRTlGY1hjOVBTSXNJblpoYkhWbElqb2lLekZRVnpGaVFUaENiU3RxUkZReVZERXZURnBuWTBSc1lYVkhOVEpRV2s5VVdFOUtTRlJYT0hWclFtMDVhVkJLVkZSNmJIQXlUalp3VnpSalpVcERWRWhvVDBGNGJFNVRhU3REUnl0NFYwRndOMUpFZEdKblMzcG9RVkJ5YWxZcmNGaHFTa1IyTDFaeFlWaHpiM1JJWjB4RlV6VkVPVmswVjB0a01VVk5VazlZZUN0T1dHSmxVelpUVjFnd1FXMHZaR1paU0V0UVdHTTRiMGRTWjNoSVl5dHNZM3BvSzNWWFNsWjJTRVYzV1doM1lubFFNMUZqV1hwUGVtTjRXR2x2VFVoYU9YQjRhalF2TTNWQlVsWlpTRGxKWmxFNFlsbDZhVzlIUTFSa1VIVlpSWHBTTVZaMlZHVkdTMjAxVnk5WFExSnhVbUpqZVhGbFVsbExRV0l3Ukd0a1pFNVdMM3BaTTFkWk4ycElhWFl5YUZwQ0wyYzlQU0lzSW0xaFl5STZJamc1WkRBME1EYzNZV1k1TkRnMVpqRXlPVGRrWkRBeU56STNZakU0Wm1Ka1ltVTNabVF6WWpVek5tWTBaV0kyTTJZM1lUWTVPVE0xTVRSalpUSTFPVFlpTENKMFlXY2lPaUlpZlE9PQ==', 1797497748),
('1tBQRprqjh7M5rJe5ynBvK5Vhi8EzdDA1vd0dn2m', NULL, '130.61.227.149', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbXRYU0dWVlR6ZzBUVWg2Y3pKeFpEWjRPR052ZVdjOVBTSXNJblpoYkhWbElqb2lSWEZ2YlZkamVVY3JkalJCUzNWakt6UnJORGRQUTI1c1psWlhOVVpoU0hZck0xWlZZalZaUzFSS2JsZ3ZPV1J1TTFaRU1sQjFObXB1YlVaNmRERk1VVEpoTWt3elZHRk5hWEZEUkZwM04xVnBlUzlRSzJsR2FtRXhhSFJxV0dNNGN6QkZOR0ZSVlRaRlozWmhWVTkyVjJwRVUxSlFLMHhZUW1jNFRXWjBXbGxwVFZSaGJXSnNjWEZYVVRKRWRsRm1kaTlQYTNKS1ptVTVaMUJsVFRoMlVHWlpPVWhZVXpaR1pEbFRZVTlFZEhRd1RXOWhabUpyZWpZMVUzSjVVV0l4YUdORWRVcDVTMmQxUVM4MmVuUjBjRTFtY1ZVelpIbHllRmszS3k5bFozSTRPWFpKWkRCdFRHbHNObkIyYTNneU5IQlNNRlo1WmpkdVEwcFFUVmRPUmlJc0ltMWhZeUk2SWpobFpHSTNNbVE0TldWaFpqZGpNR0l6TkRNeU1XRTNaV0l4TXpaallXWmpZamsxTmpFMU16Tm1Oakl4T0dRM056a3hNRGd4TTJRM1l6UTRORFl6WVRVaUxDSjBZV2NpT2lJaWZRPT0=', 1797496096),
('3CR0OqSvzXTz0MqCfH3IJqw6gGmn4dL8eyntt72M', NULL, '45.248.172.4', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbWxpWWl0TWVFMXZVVGhZV0hoTlQyWXphekpoY0VFOVBTSXNJblpoYkhWbElqb2lWV2hzVkVvcmVDOXJUelJCWXpObmNGRmlVM0pZUW1Wa1YwSnRiV2Q0YjJRNFpsbFdkVFpCZHk5VmVrZ3lPVGt5UWxkVVpraEhVbGN4ZEZSNGVFMU1iamRZTUN0MFdub3JNa3RqVjNkM05rdFhOV0ZYZGtNMGJWcHphR1JEYkVkdlJERjRNVXRrU1U1dVQyaG1PRzVpVWtSeE9FUm9NV05YYUdoeU9ITkhaVE5USzB4R01TdDFNVWx5TWpWb2MxZGtWbkJSUms5V1dIVnJRMHhZYWxOaVpVRTNkR1k1YTFsbWFGTnZiRk0xUTJzeWFpdE5SMHRGUnpacldXVldZakZKTmxoaVJrSkVTRXc0TWxCcmFqVXhRbTFDT1M5R2FWcHVRWFY1UTJ0UE1UQjBUWEY0YTBnd2FIZHJibU5vZDJOa2JrbFZUMHhRV1RoTVRFUldUR3RsTkZGQmVVa3JSbXA1VVRCaFMwczNOR0pCZDFSbWNUTm1TRTF3T0RSaE1rOWFOM3BxVjNCTlVURXJXa2hzZUc5SFYyZzFLM0ZsV0ZkblpqVlVjbmxuU1hZMlFWaEdOMjAzUzFGak1YaERSV05uWkd4MWVuZFlWRlU1Y0U4NFkxWTNRMHQwUzFaNlRWbFdNVFpKVUhaNWNsbzJTMWR2UkV0bVJ6VmhVRGt3WTBSc0lpd2liV0ZqSWpvaVpqRmhPRE5tT1RVMlkyTmhOek5pWVdFeVpXWmtNak0yTXpCbU1tTmlabUkwTnpFeE9ESmlPR0ZqTmpJellUVmtObUkxWTJFMk1HTmtPV013T1RaaU9TSXNJblJoWnlJNklpSjk=', 1797508866),
('4scJJBOPvIa15V64pvW8jBjV7lkljeM3auck1goK', NULL, '152.59.4.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbTR3VFZneWJ6QlRWMDFCUkU5SlJqRjJUalUwUjJjOVBTSXNJblpoYkhWbElqb2lWRlJtZVVsbk9YQlpkbEExUkd0WlREbHNVRTlYY3poc2FYWTBSbkpNY20xWWVWazFORloxTlU1UWRUUjBRVFZCZEhGVlluRnhXRmwyUmpOSVZFUTBaSFpDTjNCQlExSnZPRWQwTnpsNlFtaENWMjV5S3pOb1lXZHdkMk5ITkZSVlQxTjNlakp2Vld0QmFFVTJNSFZvZW5wRlNVTlhiMGcxTUdkSlRrcFRZVzUyUzBoRFJYcEVTM05ZUmpCNGIwOHZSbEJyYWxCbFkySm9VV3R5Tm1ZMmNFdEpZamc0TW5aMGQyVTVVREF3TTJWc2NHNDFjVU1yZDB0c2RGTmlNREI1Tlc5RlVWWm1hVVpaTkVWUlIweGthekJHTjJSeFprOWxiM0pRU0dWNU1rRmpOVFZhUW04M1RqTXJTRE0wZUV4V1ZFRndSRFExYzJVeGNreGtkVEIxYjFWNldEQm1ObkJDWjFOSmRGbG5WRmN2YkcwMVkyYzlQU0lzSW0xaFl5STZJakEzTVdJNU1XSmxaRFF3WWpFME5qZGhNRGhpWkdFeE1qUTBNbUZoTlRVMk4yWTVPRE0wTmpFMk1UTXhPVFkwT0RZMllUYzVOakV5WWpZMk0ySmpOMllpTENKMFlXY2lPaUlpZlE9PQ==', 1797500426),
('5ebeCgiP002rWwNznzRxUWuX9kHKPFtPRhqrX6SN', 1, '152.59.5.40', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbWxrWXl0bVJuSXdXbVpJT1U5WFdUQXphbFpEYzFFOVBTSXNJblpoYkhWbElqb2lRVUU0YjJoM1lrWXhlVEpGWTFNMGQwNTFjMFIyTUZZMWEyTmFNa2c1VTFwcWRuVkNaMDFVYzNOWVJITlBhRlpUWmxZNEwwaFBjMXBoWmpGbE5uWlljeTgxYlhaTWQwTk9XRVZJYUVSTVpFNW1RekpFWm5wVFJVUkxNRWxRV25sd1kxbHJkMlZVUTNaTVlVNU5RVmxsYW5KSWNqRjNNMGhVVWtVd2FVNDBUbkpHZW5SSFpFVm1jWEZMWlhab1oydDJTa05oUkhCaldpOWtOMVJtTURsWWIzQXplRkZFSzNsV01WRjVZMjl1TTJjdlVuRjNaVmMxVkhkNVVWZ3djMnRPYVdoV1FURnVjMWt6ZFRkUU4yaEJZVTlLZGpaNFJFMUtkVXBHV21ocVN6ZG5ZemwxUTJGRFoyNUNOazA0YkdVeWFWSnZkbVppZVZSQ0wxaHFiRVpRVUU1ck9HdFdRbWhMTnk4NVpuTTBkMHB0TW14clV6UllRV3BOTm5jMFpsSnhjMlV2VEdaM1RXRlpWR1l6WjBOV05rUnhPRzFCZVhWVVFuQXpSV3BTV2xGNk0wdzRVRzF4ZEdNeVQwbG1iV3cwVkRSNFIwUjRPV3RtUkVOTVpqQm9WRUZWWnpSaVdrOWFWV1JuV0hSbFdWRXZPVVpEZHpkbFpqaHVWbU5QUlZoS0lpd2liV0ZqSWpvaVpUQm1OMkptTURjM01EWTNPRFU1TkdZeU56QXdaVE00TkdZM01ERmxPVGhtTkRRMFltRmpORGRpTnpaalltWTNOVEk0TVRJNU5UbGtZekppTjJVM1ppSXNJblJoWnlJNklpSjk=', 1797495278),
('6fB8IBWqWcJvy56JjOf1oTzt57KTfO2NIs4venx3', NULL, '116.74.91.6', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbkY1Y0dvMEwzcElVMUZ2U2tReFdXRmxXRUkzYmxFOVBTSXNJblpoYkhWbElqb2lRMGxhV1dGWWFHUkJWV3hZTWk5bVVYQlZaVlpRSzNwWVZ6aFZUMkp2Y1dkM2FFRjRWREJDWkhKNWRFVk9URWhyVFZOMlIzUTBabXRPVUM5R2JtWm9TRk5FSzNsMUswbHZkRFpSYlhkd1dWUm5ia1l6WlV4c1IwZExOalJIZFVwbGNXbFFRUzlCYkM5UmJuUnhlRm94T1VoUFEyTjBkbEY1ZFRFMGQwdFlUbEY0SzFkS2VpdHRPRkJvWjA5RFJFdElNR2hLYVVkQlpWTlFkVWRWV0c0M1IybE9jRWQ2Um5OSGJXRkRWVXRHYjJsc1VXVXdlRXhpUXpaMlVIVjBkMGhqWTJaQlJteFRkVFpZY2xsME5qQktjWFpZZUZKdlZuUnFhMFphVm5GbVlXOW5RMG92YldOdWFuQk1kRzRyVjNWc016ZDNVM0J5Y21GV1JrbEJVMU5CVTJwUWFIUkdRUzlWTjFORFUzY3lNU3N5ZEhOalJrTlRhekJ1VVRaV1JITTNORGRoTUU1V1RsVXdjbGxJVDBoM1RrOUdlazVJZFdkQlNIQXJUVWszUVc5bVp6SkRTa2xqY0VWNlpVaGtLM2RtZG5SeGRXSnpjV2c1VDNWTFNVZFFiMlpKV2paTFNEWTBZM0pIY1d0eWRFMTJZall6Y2poRkwxZ3hlRll2TTJaek5Wa3hSMGhqTTBKRk5VcHVNMU00TkVGWU1XSXJRVDA5SWl3aWJXRmpJam9pWW1VeFlXUTBNMlF5TkdRMFlqZzBOMkkyTVRGaVpUTXlaR1EzTkdJNU9UQXpaRFZsTUdWbVpqUXhaV015WmpRMU1XSTJOV016TURkalpERm1ZemRrTnlJc0luUmhaeUk2SWlKOQ==', 1797496947),
('aFyjoPLUCuXjk5N6MM7NFbS1eQcbmGiTjGe1Geo6', NULL, '202.133.51.68', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbmx6WTFCNGEzTlJXV3RWV25SaGFHaHdTU3NyWlZFOVBTSXNJblpoYkhWbElqb2lSRUpTYVRGUWVUVTRWSHBvVGxCaVRWcDVhblJ2Y0ZwbmFYVTVSREpJV2pkaVFqYzBSMWhWZUVwc05DdE9jVlpDTWtSQmNXWkROWEZ0WTNKaU9XMXBkMjVZUnpKa1VrRlJXREpaUWtJd1luZHFMM05IVFUxUVRYZ3JXV1J3ZDJsb01ta3hhbmxOZW5kV2VuZGlZelZGY1hwNFIxUnpOVlYzV2k5VlkwWlJVa2x3Y1ZJeVdFWkhXRmxJYjIxTWFtaERTRnBqZG5KMWVrMW1Ua1l6VmpWaVppOTNVVXN3YkRsalF6QkdURTF0Y1ZSVWVHeGhSR2c0UzBWMGIzSlFRM1ZETjJoUlR6SjVhRXd3U0dWM1FtcFpNbTV6YUZNd1IxUlNLMUpGYUd0WWMyOWxaMWhDTVc1NlZVOUpWakZGVXpkNFoxaHVWRkkzUkdVeGVUSjRSbkV2VTJGVU9GQkZaMmR6ZUZaSGFsUnJkVmR0UzJ0aVJqbGxTbE5vU0dndk9HTklOM2ROYkRkeGEyaFRZMGxuVEVoRmNtOURhbFpOTDJsb01UZzFjSFJ6Tnl0dVNuWldka2M0TjBKTlluaDFjVXBwTHpaUFJXeHJPWFJ3WkdkdmNWYzVjR0pPVUZsaU1sZ3dRamt3WTBScVdWVlRTelFyV1hOb1lVczNPRmhPVjFkcElpd2liV0ZqSWpvaU5UVmlaak00T0dabVlqRTRNV0UxTVRFek1USXlPV1U0TkdVNE1EWXdNVEZpTldJME9HVmhNMlU1TVROa05ESmtPREJtWTJRNU1qWTFNelJqWTJSaU1pSXNJblJoWnlJNklpSjk=', 1797495309),
('bKG0kGJIK5LSIux8WQPF9CwAZwHJvlG6jOlNFaKi', NULL, '40.160.21.14', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbEZpUlZscmFVNW1iM0Z4ZERsNVpEazRkMEZvWlZFOVBTSXNJblpoYkhWbElqb2ljMHAxWlc5bVZHTkRjR0Z3VFZOVk5YZHVkbFJYVFdwNVRuaHBWRkZqYzBkSGVtTkpNRXBGVkZJMVFtSkxRbXMwU25vek5VazBhMXBVZWxSaGJsTmlWVlZ5U2xCMVJGWk5SMDk1T1ZONU5FSjZSVFF6YzNwdllXVlpWMjUzTDNCalIyVlZhRU5UVjBveFFuRlBRaTlKZW14cVlsUXdka2hqY0N0bFFWWTVUa1YxU0haNWJUSndkRVZHT1ZaelQwcFBlVVJrTkU1NlNqbE1kRzF1TjBodFJEQklSREpHTDFoSlYwUnlSR1pLZUhkd1dVSjBXSFpNYldWeVkzVXlLMGhXU1cwMU5XdG9TVFJoWTNKa1RWcDVka3hyTUN0MVRGSTBlWGx6Vlc1WVluUkRVVFJUTVd0WFdXUnVVV1ZTZGtOWVdYRlNObWRTYUhsallVWnVSelJyTUdabGJVdHZObVJ1YkhVd1R6ZG9Zbk5OUWpGbVdtYzlQU0lzSW0xaFl5STZJbVk0TURVNFl6YzRNRFU0WmpkbU9HUmhOR0UyWWpReFpUTXpNemRpTVRnMlpUY3pZVFJrTldabFl6QTJORGRpWkdZelptSTRabVJsTVdKaE56SXhNbU1pTENKMFlXY2lPaUlpZlE9PQ==', 1797498173),
('dzYF6eBK7yAXnFvXtwwyI3oauOyRg6B1L1438Jfb', NULL, '15.204.183.221', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJblZQY1hWeFVIbEpMMmx5UXpOdFZsSmxRMlJrZVVFOVBTSXNJblpoYkhWbElqb2lNWE5XVFhOTFRGbHRaVkpyVG5seWFWUnRibXRvWVVkUmNDOU9iWHBxTUVkd2MyOTBUVVptYkdOSVMyUldNblJISzB3eWVqRlFaMHB6U1VKS2R6WjNXVWhOYUU1TU1UZ3JlWFpvV0dOdVdYSktObmcyY1V0UE9Hd3dkREF5ZFZZdk0zZ3lNVGhPVVZobGMzRmxhblZRUjFaSGNHTTFWbXh2V0U5blVrUnpjbk5xVUd0a2VXZ3dablpHV0ZNeVozbE1USGQzVEdwemNXZEtMeTlzUlU1RlMzTlFSRFZyYW5oVU1uSm9aSGRETmxsdFZtMUVXRVpKUTJWWlFubFNSVWRUZEVkM1prRlBWa1pvZG1KcWNFWTJVWE5MWW00d09IY3pTelJrVFc5VFltTmhPRVpSWjJKYWRFVjRPRUZOWVRKUkwyMWpWRWhKYjJKbFJqTTRjemxIVkhFMGMyMWhTMmx6VWxKbGFqRmlUV3QyVlVjMWNuYzlQU0lzSW0xaFl5STZJall3TTJFM05ETmpOVEl4WldVeE1EbGxaV1ZoT1dOaE5UY3hNbVUyWkdZM016WTRPR1UzTWpkalkyUXlOV1V5TjJNNU9UZ3pPR1EwTURnNU56QTNOMllpTENKMFlXY2lPaUlpZlE9PQ==', 1797498644),
('FAleVD1X0dYDZVwGtbcoGrVZP6l8oOa4Q7gLuNpJ', NULL, '34.67.234.242', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/89.0.4389.114 Safari/537.36', 'ZXlKcGRpSTZJakZIVW1wd1pDdFhkekJ3ZFZaVk5VeHFWVlZCWTFFOVBTSXNJblpoYkhWbElqb2lhVzU0ZWxST1owNVBORUpSZG1WT1ZrRkdTVVJEU25kUGFuTmtVa2wwWkdvcmRXTjVPVzlOY2sxVGNpOTFlWGRRV1VJMFIyTXlXbVpyTmtRNFl6VlBXSE5DTm1reGMyUlhVbTlJZUhCR1JEbGpSbXN2TkhWcmVXcE5MM0l5Ykc5VFNsbEhRM2c0VXpCNWNIZHZVM0ZKVkhaRFNrVXZWSGh0TmpGQlpGSXJLMVpQTUU5MlVtc3dOSFoyUlVKemRHVXhOVEZzTjJoVFp6bFFkME5qYjBaSlluQjVSSFUyU2s1MVIwUTJNMkpOUmpSUFIzcE5OR2hCWVZKUWJFVnhNV3hWZVhKTU1WRjRXbXhsUXpSYVExWXdhVTVxYzI4M2RFUm5jMGhVU0hkdlRuUktNRGRwTDFkV1JVNVphMjlUY1VKS2RsSlpTRVY2ZDFsb2JFVk5XRTFyTUNJc0ltMWhZeUk2SWpreE1qRm1aamhqWldWaE0yUTNaVFpoTnpBMU0yVTFPREU1WW1ZeU56ZGxZVEUxTURnNU9XRXdPR1JtTTJOa1pqUTRaV1ZrWXprMllUVXpZamN6TldJaUxDSjBZV2NpT2lJaWZRPT0=', 1797495629),
('GpMDoYt9uhEBUYBXlfR1DEQcg1hXYKw7N37RzR63', NULL, '69.171.230.48', 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)', 'ZXlKcGRpSTZJblJIZEVrcllWTnVhRkJvTmtKV05VZGlhMGxXUmtFOVBTSXNJblpoYkhWbElqb2lVMGwxTWxOWVUxaHpNVEUzWTNneFlrdHhXQzk1VjB4WFVqQkVhRmhCYTBoVVZtUnlWRmN2VVcxWWRISXhOWEF3UTBOclV5dFVPVmMzWkU1NVRrWldWVEIxV1RWdE5VVkxRV05xTldndlVETTBaVm93WVhCa2IwODFRbWxMYUZWaFFsVjJOSFkwYUZkelVVUTBZV1poZEdwaVUyRTViVE01Vm5GMmRTdEVXR2RQUlRsNVdFWXlOV3hYUmtkcVlsVXdkWEJ5UTJveVExRnFkV1JpYzNNdlJraEhkbVEyTmpoeFZsSTVSaTgwVldoRlRUa3Jiek56TTBKeVVEQm9LMXB0UjBkUWVXeE9UU3MyVFdWMWNUSTJTazF6TldwUFYweDBWekpGU2tsa01VdERhWFpaZFU5QlVHdDRlVVVyZFZNclJHNVdiM2xpVDB0blZVbFlUVEJxTjAwNUt5dFRWMUZEWVZaM2VtZExlRFoxU21GeU1VRTlQU0lzSW0xaFl5STZJalZtT0RZMFl6Z3pZMlpoTkRFeFptUmxOMk13WlRBM09HUmxOMlppWTJRek1UUTFNek5rWVRReE4yVmlOVGhpTkdaak1EbGpOR1ZrWkdObFpXSXpZMllpTENKMFlXY2lPaUlpZlE9PQ==', 1797499568),
('KS5ZUGXAHGTra2OjnukfpbxGlxrGeZPp2B4q3aGF', 1, '152.59.4.53', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbVoxUnk5bk9HbENWMVJKYUVneGMzRlBURXQxVjNjOVBTSXNJblpoYkhWbElqb2lhRFJtY2t3NE0xWXpPVVpGU0Zoc1pWcDFjVmd4VmpWdWVuZEtZVE5OUmtGelF5OXplblV4Ym0wMlRVMHdjbWxZZGtWMWFqWXlUek5xTmpjMU55OUpVSGRpWkVRclJVcE1iVGRYV1hWcVpWRXZjMVZVVVZVNFZVRnhNMnRQT0ZJMmFUUlVkR1p3TTBVNFZrVkVVV1E1ZDNaRmVXOVRVRlV5U1doeFNUaERWVXM1U201eVdGcHBiSFpsT0ZwS2QyY3hUbkp4TmxwSVlUSk5kMjUwUjJzd2FUSmljVTA0TjJOUGNqWndkRkZyVUhGbVluZFBWMHhaT0VkUFJsWlVaWEJSVkdKUVdIRjRPSEJvTTJWWVZXZGlNbWhDU3pKS05XVm5VSFE0UlZCdlFrNXhZbkJPUm1sblNrOXRNMEk1TUd0aE1FMVpSaTgyVFd3cmR6SjFOa2RLTWtZM01Hb3pSa014TlhjeldGWkhSalEzTmxOalJFbERhMlpoYkN0aU5VRklUMnR5TWpOVFR6bFBhMUV4ZW1FNVpsSkNTVTFhTXpCRFlqaDVXRkY0Y2tzMFdGTXZTMDlsYjAxMU1ubFlXSGR0YTJ0NVNUTlFVSEJ5UVdSclRIcE5iVUpEUnpCMmVVUTJlRE5KUTNjMlVrUkxTVmwwTDJ0MFpUVldhbFp5YlZkcUlpd2liV0ZqSWpvaVltRXpaVEE1WkdWaFl6ZGxZV1ZpTkROak5HVmhObUUwTlRrelpXUmxOMkkxTlRJeFlqUTVZelE0TjJGbE9EUXpZall3TW1RMk16QXhZMlUwTmpVMU5pSXNJblJoWnlJNklpSjk=', 1797509328),
('LZ7kFghkcbodLByyEnzoVuKAZg8CHpsiIZkSHUM8', NULL, '152.59.4.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbTlWVGpWVlVHRXdUVlpMWVZsUE9WTlFSVmwwVGxFOVBTSXNJblpoYkhWbElqb2laRzVaWVRWR2R5czNhVnBsVEd0VFQwOVFjVlJqTDFFeGREUldiV0p5UkVkc1RGWkpMMlp6ZEU1aWEweG9hVU5zV2xKVmNrbEZNVXh5YjA5UUsyeE5OekJLYzJWVVNHMXFVelZXVGsxYWRIQTRUVlZ5Y1VGT1NEbENiV1ZSUkU1MWFrTmlWR051VUhaWE5rMUhkREVyU0dwWVlVUkRUbVpNWlUxNmVIbEZjRlJsU2xkc1pHaFBRV2s1V1dkMGFtVk9UMGM0UWt0Nk9GWXpXa0oxUzIxSlNYSnVNa2R0ZDA5dFZrOVlSMDFFUjBFNWEzbElPUzlEWWl0NGFsZFRkamRsY2xKWmVqUlRUVmg2VFVaMWRIRnFXazQwYldaM1ExRjFlR0kxU2xjelluZFZaV0Z6YzJWNWNTdHViMWhLZFhFeFNTdE9NV3hoYVhWU01rMVhSRU5tVVdKNmJtWXdRVEIxVjFKVU5rZ3ZSM2hZY1hoa2FWaEtUbXRtZWtwb2FrVm9SMXBHT1hoWVJuUnhXRkU5SWl3aWJXRmpJam9pWkRFMk9HVXdNVGxrT1RGaU1qbGhNRE15TUdJM01EbG1NREJoTXpFeVpXSTBNemt4TWpjeVlUUm1aR1E0T0dabU1EZGlNVEJrWWpWa01EaGtOell4TUNJc0luUmhaeUk2SWlKOQ==', 1797508870),
('mEaovVQYWCyMYZJdmsf1CuaU2MJvkovH1GsnI5pH', NULL, '15.204.183.221', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbEJaZGxacU4ydFRkR3g1YnpBeldHTTViazVoWlhjOVBTSXNJblpoYkhWbElqb2lURll3VERkRlNDOVVkWGN2UzNRMGVDOU1kVWd5WjBSdEwzTllObFZFWlRkcE5saDFVbVV6UVZkWFpIVXhOVloxZGxORWFXaDBXbVJyWW1aUU5FMVJhREZvVTFCSFptTklhSHBsYm10SVMzbG9Tamc1YTBWS2MzaDBiMmhVYjNGcldYUnJaRmhVUVdkd1RYUndPVVpwYTFaclpXZEJMMWxXVjFCck0wMVlUWFpZUVN0RmVIQmxVVFJwVDNZMVRVZHVaMlZOVTAxbWRVeHVkbGQwZFhSNmVqTmFWREl6U1U1dFdqRXJiekJrTUhFMU9GTmlPSEYyTDA1UVFURjVVSEZ1VWxGdWFFZDBXRU5IY21SdllqbE1MMmh0Y2pSdllXNU9hQ3N3VVd3eVUzVXdkMkZ3UkZCT1lqbFNXbUpKY1V0UVUxSkVOVkZPSzFCWWN6UXlibTl2WW05alVEWXhSRTg1WTNVM2RGVnhXbVpoU0dVNWFXYzlQU0lzSW0xaFl5STZJbVl5WVdNMk5HUXpaVGxtTnpVMFpqaGxaV0ZqTkRBeE1qWXlPV0ZsWWpsak9XWmlNMlEwTm1Nd09UUmxNV0UzWmpaaU1EbGtOV1k0WTJFeU5EWmlNemdpTENKMFlXY2lPaUlpZlE9PQ==', 1797498010),
('nf4Ue7m8Tnk7lOfGwGEpkYZWNzmIVRHsOvJZJ67W', NULL, '42.106.160.171', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbTk0U1ZZNGQyRnBRM04yUm1GcmFHUnFTbVp4VVZFOVBTSXNJblpoYkhWbElqb2lZemg2Y0ZKek9EWTFNbGxVWTB0NE5HVnROR2xRTldGalprNWpZbkZRZURkblkzTnRTbko0TnpsSVlVdDBPR0pIZFcxV1lrNUxTVVJSWkVocFdrSlZWR2d6V1VKblNrcE1lRzB2WmpGSFQzUm1TVk5aUzI5M1psUjZZMDlZVlZwalJDOUhTV2cyV0d4SVZWSTVlR0Z3ZUZGcVFuSnZhM1ZYT0dabWVFWmhiRXBLYTBaT1UwMXpiRUkwZUZSS1VVaGhjM3BpY20wNGRXMHdZa1o2VEVKUFVEQk9PV3g1UzBkcGNHTkJMMGROVTJGVVdVOXpNR0ZXWVZoVVQwSlFUVUZqVFV0ck0ycDRjazU1U0VzclpUWmhjbUp6TVhwemFHazVUR1JaYWk5SWJHMU9XRmhxWkZWUmNYSnBTVzVxTVhkc01rMHhha2hIZUdGcVkzWmtiV1IyZG04M1ZGSjJPVGhwTmpOS1UzcHhWalU1TDJreGJUbDJLekZhZUcxSldVSkVOeXRaU0VzNVVYWlhhbVZLVEVwRVVYaEhNMUIyYkRocE0xbEpjbTl1TWxWeGJtTnNPRGhwYWl0TFpEY3dXVXgyYjFWM1dpOVNkVU51YUhab2QzTlRZbVJ6ZFN0alFYWlhTM056WVRWb1pIaE1VVFo1VFdWaVJIUktVRzR6VkVWbUlpd2liV0ZqSWpvaU1qWmlZVEF5WkROaFl6UTNZbVpqWXpRME9EQmtOakF4TldGa01UUmxZV0l6WXpBMFl6VTRObUk1Wm1aa05HUTNOalJoTkRZMVpHVTRaR0poTjJObE1pSXNJblJoWnlJNklpSjk=', 1797496942),
('RNqmGQkgLyzCwxW2r1ZbeFxNQgmAkrcL1oxo2Rk8', 6, '152.59.5.40', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJa3MwUm1zNGFXWjBRV3czSzIxV1REQlBOMWNyUTBFOVBTSXNJblpoYkhWbElqb2lMMjh4WVZWbVQxbHdVM05EZW1ob1lXaFJWM2N3UmpSRFowNXFRakJNVWt0YVdVWkVUVmhRVjNGVmF6VlZkWGtyUlhSbWFYcHBOMGxTTlVsVVJVUjNVREJQTldOU2NYaFlObUUzWmtrMFIxWTNXQ3RyT1RZekswVXdaMnBSVUV0VGFXZFZabU4zSzFNMmNXRTNPVnBoTVVWUVVTdFhlVTFOYjBKdVF6bDJWMGxMZDB3eldFaG5VVXhSTTJGT2RXcG9SRnB3Y21SR1RHUTFLMEp1ZDBKS1VqQnFSM1l5ZFVSSmVURm5VREJ2UkVOM2IxWjRWWEYxWVdJMVFteGlkSGhuT0VzM2NVODNjbmh1Y25oaVNXSkZSREl6UzB4TllrRmxNSFozZFZreFZFcDBjVTB2Wlc1NE9HUldRbkJLS3pWcE1uUk1VWGhTSzNveVdscERlbEZzVEdKTGFISkxNR2RWVkRWQ2NuVTBUbU16TjFRMVJUZ3hja1Y1WWtkTVZFcDVjV2RXV0cxQ09HcENkRzlrYzJZM1RrczVPWEpGWTJ3MWJGVnVXSHBZY1VwUFRqVTJjRkIwU3poWVkwWnNiMHBFTnpOUE5XNTJUR1F6ZWpSSWNGWnNObmMwZEVjNVlpdFNlSGxWUFNJc0ltMWhZeUk2SWpZM1pEWmtNak5oWlRjeFltVXhaV0poWmpCaU1EZGhNMk16T0dZM05XSmpNVFUxTW1FNU5UQmxZalF5WlRKbU1tWTFZV1UzTW1OaFltUTBORE0zWWpjaUxDSjBZV2NpT2lJaWZRPT0=', 1797498171),
('UBhXjoDRaAvVQWMBZx1F1UFqZkRpRr8p0qHDSXmb', NULL, '42.106.161.37', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbTlxZVdOUFoxZE5aRTlwUld0M2MzcERkbWx1ZGtFOVBTSXNJblpoYkhWbElqb2lVRmRWUmsxTlNsUmFTa2t4U25WR1RTdGpUVFJEYkV0R1pVMXFlR1ptZEdsWFdHaGxWMDQwYVdFeVIwVm9OekEwYjFVM1pIaEVUSFZrTURsaFpVVnVkVWxsVWlzeVRVdHpNMVV5UlV4UU5EVlpNeTlpTldkS2VqRklObE54TlZVMmJtZFZUa3h0ZEdsMWMxaGhiMmxXY21kMGFIcHZabTl6Ykd0bGFYWnVjemxXUTI1RlZXc3JVWGhpV2tKV2JHWnFZVEpQU0dzNU1EWkROamgzZFZReU5uRXJWREU1VFdoSU1YWnZSRmxSYlVvM2NXdG1aMGxYT0RSUVFWRjRTRXhCUjNoR1N6TlRSalpPTUZkUWNYTnBUbEJ1YUdrNGJuaG5Ua1kwWjBGRVIwMUJSMkZaT0VnNU1VOW5lRXgzY20xVldXUjZhblZ0V0dNdmVYUkNSVXRUVFZWWlpYUkVZM2d3TVVWdmVrWjBaWEJWY1hSMGJqRlhlREV5VDJGMFZtbEZjRVZUVFRGcU9IcDRWbnA0WlM4dlZVTmhibEptYTFFdlRXZ3ZTa1JqYWl0R04yNUtVVEJZVHpWa1JWVlZlVGxFVjNKT1FVczNkVVZvUmxWSWJqRklUbWc1ZEZWUFdWZEJRVzVpS3paM1dFRm9OekZTT0ZRNE9YWkpRbWxEUmpSVklpd2liV0ZqSWpvaU1EVTRPVE5tWVRreU56UTRaRE5qWWpReVltRmpZamt6WXpReU1qWTFOR1prTWpZeVl6SmxNMkppWWpWbE56TTNabVptWTJVellXUTBPVEZtWkRRMFlTSXNJblJoWnlJNklpSjk=', 1797495270),
('UfxB6NGP7Luq7RM1YilpxsUMPRdKucD7DcDHc4PS', NULL, '15.204.161.7', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJa05hUjNCRGNEVnFTSGd3T0c1MVptTnBaV0ZZU21jOVBTSXNJblpoYkhWbElqb2lWV1UyYTFkM1R6VnpiM056Tm1OTGRqSjJVM00zTkVWbE9FWTVWRk4wUlV0dFRrRnJRamhFUjNaTE5HVk9hM2RPYVRBNGJWWmpaMGczZFhkcE16TmhORkY0VGxkMmRsZERRV1JCYmpobFdVVllkbm94YldKT1FtcFNURFZzTWs5ak4wVkxla3RGSzJwRE0xSkZSbmRtTlZoUFMyRTVTVFJxVEZkSmREQmlTRWxXWlhoMllrOHlXV0ZSYXpWUFZIbFBUMWhUVTJGWE0xRktORUZrY2t3clZVeG9SRFZrY21aNGIyVTJUMmhUZERoNmJub3JObmwzY0ZVeVRXdERTbE5JTW1wQk1uZGxNMXBGYjJ4SlFUWTNjakZ3VFM5QmQwOWxkalprTkRsV09FSXlVVlJKV0VOWllYTnJSR0Z6YUVFeFoyZFhRMFFyVDJZcmMwbEpOM2hRZUhOWVFtWlFWVkl4ZUc5MWJtMW9SRXhPY1RsRE1rRTlQU0lzSW0xaFl5STZJamsyTVdFMlkySmtOalkxWkRKbE5UazFaakpqTnpCbE5ETTNaVGN3TURoallXTmhPRFUyWkRjMk1tTmxPVE00WTJJNVlqTm1ZV05rWVRJd05UWm1abVFpTENKMFlXY2lPaUlpZlE9PQ==', 1797497982),
('V0Yl24ykeiS1hMku8GmmTUt3NMCREVpU10RKDEdo', NULL, '51.68.248.16', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_13_6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/61.0.3163.100 Safari/537.36', 'ZXlKcGRpSTZJbVZEU0hwQ01UQm9VMGgzZDBGTGNXTmFhVTFxTkhjOVBTSXNJblpoYkhWbElqb2liRW9yUVVSS2NXaG1TbHBZYkdGRldWUXpZVzVMV0hwRVREUXJLMHhrWlVaTWVGZFJaR0pUZGtjMFVXRkJaazV4Y1hSYVowVnZjVlF2YVZGelpuWkZTMjFHVlZCaFNIQlhaREp5TlRKSFZsTXdiakJtT0hOdWQzUlNiakpxVVVZdmVXOTZRbGMyY1VWMGVsTnNXRW94U0hOdFMwRTFLME54U21wSlMwdHZZazE2V0ZaWk9VcEhVMDVxSzBSVU5WQmxURTlaYnk4emQxSnhkMUVyTVVkWVRrSlZOVGh1VGt0eWFISjBZVzFpTmxSME16VmFjMlJpY1dzMlRISlNlSEF4U2xvclNFeEpjVElyUmxWS05qTkVWWEl3YWxNNVVVdExXbTltZWpaQkwyMVVUSEptYTB0SVQwRmxTV3R3ZFdkNlRYbHVRa3N4TkhsU2NtZG5iMlUyYmlJc0ltMWhZeUk2SW1FMk1UaG1OekZtTkRjeU0yWTNNRGxqWlRWa1lqazVNRGt4WTJNMVpXUXlPV00wT0dFd01qQXlZVEkxTnpsbFpqRmhNelF4TW1Sa1lqZ3lNbVl6WXpraUxDSjBZV2NpT2lJaWZRPT0=', 1797509504),
('V5lsVEhP8sxedPxWrvA3xFHRvVv1GTYFlC9Km1CN', NULL, '152.59.4.102', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJamh0U1doeE56WnBjM2MyTUdaUk16QnZZbmN4WkVFOVBTSXNJblpoYkhWbElqb2lXaTgxUVVkQlIzbzNNMDQzT1RseWNVVjRlV2xWT1dsMU1HOWtRWFkxYVZWaFFVTjJWbXM1TVZNcmREaEJUbWRwV0VGVU5WVk1aMjFVY201aGQzVnhWRUowV1V0R016aERaMDVWSzBkMFVqWkZLMlZ1WVdzeU9FcFpWRkVyZERKS2JqWkhSbXNyZWtocWNDc3hlVXgxTmpCSlptNUdUM295VEZWeWVGa3lWRmc0Y0c5NlowbHlUM0EwYm1KbVQyTkZUekJEU1hGWGNYRlJOblpFWjBOT2NtbFdZVGh5UkhsNGVYVkpZWEUzUmpreVNFTkZVRXB6Vm5WbVRFUm5RbnBMTnpRdlVuWTBUWFJEUldaRFkyWlZZbVZxV1hKbGVISnVRVzlQZVRkTmFXWk9jekl2VTFacGJrcHRkRUZGTjFSbUszVjBSbVZxSzBKNGVrbE9LMk5VWlVvMlNsWTNWVlI0ZVVzMVYyZHlXRzR2TUd4bE0wRTlQU0lzSW0xaFl5STZJamN4TldZd1l6aGhZek0yWVdJNU5EQmhZVEEyWXprM1lURmxaalZsWTJGak56RmhabVJqTWpFMlpUQmlaalk1WkRJd1pUY3dOalE0TnpJMVltRTRZakFpTENKMFlXY2lPaUlpZlE9PQ==', 1797501857),
('vfrLQmlCLnG1IHXTncuy76JkUbmKJ2kKMw9oZgfd', NULL, '103.154.234.7', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Cobrowsing/2.7', 'ZXlKcGRpSTZJbU4zSzBGeFUzTnBUR05ITVZabVRGWTNRbHBTWTBFOVBTSXNJblpoYkhWbElqb2liRzh4UW5OWlRtdzNiV1ZLYTBSeFRGVXhPRzVCTkhKUFluRTBUWFZ0V2s5NmJWQm9Za1Z5UW0wMk9GcEhOR2gxTlZsdEwzVnhUbXh3WlhFMU1VSjFabWh3VmtSRmVtOTFXRlF4U1ZacUwwOTZSREpRUzBKdGIzY3JTeXRtUjI1M1ExVnhVRkl6VEU1YVNtUm5lRm8zWnl0b1RuRjVkalJ5ZVdsMFUweDFhVWRXUWt4aFRXRmtjMWxFV0N0S1NVTmhjV2xZWVRaVVRXZzNUVXgxTVdWU1ZWWlJZVzVuWkZGVlJqWnVVVkpuVG5keWJXWXJZbVU0YlhkeVQwYzRRMmhaTkV4QlQwdFhUM2hHZEM5R2FHRTJLM2xyVHpOU2RteFpPR0ptWVdwSk1WRmFjbEFyZVZCWlkwUkRUMlpzY3pOdWQybHNZbVp5YTJsS2JXdGpZMHRXVUdwQk5XRnRiemxuUkZoNkwwdEZTa0pMUW1waVREUXlSMDVHUTBzd2FGWXJWVTh3VFZaWFpqVlhOM2h2VDBoVVJrOTZVRFJTYXpaelJXVjZhbWRFV0hsU1FVOUlUa05OVDI5VVpXaEJabmhIVTNGR1dESk5ia0ZyVmxCcVJHMVdkMWxpZVVSSGJWZEZUa1ZwU2twek5TdFlVekJTVVZoaFRWSXJWemhUUVZWUUlpd2liV0ZqSWpvaVpEQXlPRFF5TW1Fek5UWmtZVGcxTVRZeVptUTVPREF4TXpNeFlXSmtaamcwTUdOak9EYzRNVGt4WXpFell6RTVOelZrTkRFeFlqSTNaR016WlRKalppSXNJblJoWnlJNklpSjk=', 1797498108),
('vNqMMtBy5zJkIAHH2A3LDSIsPNdwU5xQY7KFpsvB', NULL, '202.88.157.198', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbXBDWlRJeVYweFNZa05CTDBScmVVUkVkbVoyZVVFOVBTSXNJblpoYkhWbElqb2lkRk50V0VRcmNWVnJSVTVNYTNONE4xSnhURVpRT1hKRFMzbGpNa1pXUWxCc05ubzFVR05zZFU1alZuUjVOV3AyUkRsME5rWlNXRFZEWmtGWVpuUnhhR0pCT0hKWFRETkhVRk0wV2pjM2QyeEdhRGg1UkdsamVsQlhRak53TmtsS1kwVkxVbHBLVkhodmJXOVhSMnhWVDBkbE0yOWhUVk4zZFRCaU9FTTVlRUZJTHpBd1RHUlJURzVMTVZCNlZIaHZWRk5LUTJsWlFtVndNMmhFV1RCcU1sRXZRblpyVFdKTGRHbE1PV1pYZERWclNXcG9Welp1VDNWWmVGbE5kVXBNVTFwa2JIUkRNbUkxTXpnd1lsVkRObFZRWjA5Mk5DdFlaR05UV1c1dFlXMW9ha1JUV0ZOcGFFSjZXbE13UXlzM1JuaElSVGhDUzBwMlpFcFFSa1pSUnpNMlZtTmpTbUZSVkVzemFrWlFVMWR6VjA1ME5XMUplVUpVZURaUWVub3hlbE15U214VU5Ua3ZLMmR0Y1ZGWVdtNXJiVTFwVDNJM05WQllla05IU2xBM2FVcFdTVmRFY2tGelR5OU9XVU5zY1dseFNuSklWbnBKVGtvM1pEaFBjbVl5VDJSM2FFRm1UV3hoTTFGbFYzbEVRbmRRWkZod1VGZGliVVp1TkZSaklpd2liV0ZqSWpvaU1qZG1ORE0zTURCaU1XVTVNRE0wTkdRMk5tSTJObUprTURaak4yTmlOakV6Tm1GaFl6SmhNekU1Tnpaak1tUTFNVFE0TmpBeU56ZGhaRGMzT0dZd055SXNJblJoWnlJNklpSjk=', 1797498134),
('vtMw8qaHxto7bFhTlDXK5elf0ODoJAzr8FRyBqRU', NULL, '15.204.161.7', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbWN2VmtKMWN6ZFhkbkEyWTBaT1QyWTRVRlpPUlVFOVBTSXNJblpoYkhWbElqb2lSVzlsUXlzMllpOUZaV3haUTBkdVF6WkNaREpHU25CU2JsaHlkVlZEVVN0aWNFUm1aUzh5UzNNd2VHaGtaMGQwZDFNMGVHaDJUalp4ZEZaQ1EwZG1hMWxSWkdWRVJHdDZaU3N4ZHl0S2VFbFRUMEpaVjFsU2FWTmxiblkyVFdwVFNDdHlUelpSTUhreFpWQkhVVzFoTm1GV2NqQlJPVTVNU0ROYVVqUmxSRVZZWTJ0a1NHcHNOazUxYWk5Uk1sRXZXa1JVYlRoalozTXlWbkZsUmpKeGR5c3ZWalZxYzJoYVVVNTFTV0ZQYkVwTmEzVk9WWFIzVEVSNVdWZzJRekUxT1dSVFNsSkRVWEl4UkVWTlNrRTBSV3hvU1VKVFZEZFZiRVZSUjNaeFNERmliak5FTjBaSlRHazFSMXBaYzFCQ1RuVlNjMmhCYlN0cFRsUmtZbFpSVTNwWmVWbEJkbFpaUlUwMFZVZFhibTlLT0Zwa1ZIQnlTRlpQWTJOMFVHbHpNMmxJWm1ob1IydFJORkU5SWl3aWJXRmpJam9pTVdJNFpUbGtaV0l5WVdFNE1HTTVOVFpsTmpKaVlXUmxNalZrWmpRNE5qVTBaRE5qWWpsbU1EWmhPVFExTXpjNU5XSm1PRE5sT1RBd05USTJZakEzT1NJc0luUmhaeUk2SWlKOQ==', 1797498782),
('X8cDomNOuwaFKalTJYgOP1LrEjfmprJonpl1SAK9', NULL, '40.77.167.181', 'Mozilla/5.0 AppleWebKit/537.36 (KHTML, like Gecko; compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm) Chrome/116.0.1938.76 Safari/537.36', 'ZXlKcGRpSTZJblJ1V201dVNVRm5iWEZpY0c5a05YaFBaM1o0TDJjOVBTSXNJblpoYkhWbElqb2labFJEUjJ0b2RWazRMMVpZU0drMFVYVlNXWHBvUjBaalVIaHNMMkpVYjJSdFpUTkNaRkJUWjNSNlRVVktibXhVYmpSSU1uQkNVQ3RGT0RCclNXeFNTREZ5SzFWaFFuSlRTa2hVY0dwaVRHSXJOall5ZVRaVU5HUktTMXBEZFZSVFdUaHFjVlpqZW01S1RFeEpVVlU0TTNCTFFVbFRkRVJJU1ZSV2FVbHJkVmhIU2xOb05GQXZXa3cxYUhCcWIzUlhiVmdyVjFVNWJWTkRNMFpDYkdOSVNXVnNkRE0xU0VoQmNHNUNhWE5TT0Rod1praFlSbXhxU1RKclUwSk1iR3N3VVZadldWSlNaV0pZSzFKSmRVNTZWbTAyY2xwME16QnhUak14YXpjMk1VMWFObTFZVlhJeVIwZEhNa3hQYWpSd2JpOHZlbTlUTUZNMVl6SXpVWE13ZG5GYVpVRk9XbkZwTW5abGJIbGpZMHRHYVVOdFEyYzlQU0lzSW0xaFl5STZJamd3WmpSa1l6QmpOek0xTmpNNU56UmxaRGxrWlRrd01tWXdaalV5TWpnek1XTmtaalJtWVRJMk9XRmpaalE1WlRnME9XUTNOemt4T0RGaVptUmpaRFFpTENKMFlXY2lPaUlpZlE9PQ==', 1797502458),
('yBRbkd4TkTsBqqjqpnDOyE531GmyGGvbOY3lj3QL', NULL, '130.61.227.149', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbkZoYWtkTGNqRnNXREZhUjBwUGNXNVVLM05UTm5jOVBTSXNJblpoYkhWbElqb2lUVGx4VEVoMU9HeHVRVTB3U2pKdVJFUkVSWEp3WW5GTFZVbEtZVTB4VkVsd0syWnZORVF2VUhCRVRWbzBTR2d5Tm1sUFMyUTVjVXBKY21KUmFFazJNbHBaY1daVWNuVnFaMjAwWlRKMFEzWnhUekpPVjBjMVpFbzRZa1V5VkVvMmQwOHJjVUkxYmtrd2RESmlVa2hWZHpjeGR6QXZVMDQwVkZGUFpqTXpNeTkzYlUxRmJqUmtURWhqTUhCeE5rUkZRVmswUmxsRFNHczBRMWM0T0ZKSVZXbHBOMHR5ZVd4UWRXNU5SMDh3VjJKMlFVRnJkbVJTTVhwaVQzSjNaVFppTVROWk5UVnRTak12TUdKblpIWmFVbUUzYldKMWFWZFZUMkpYTUZWT2NsTnZNek5KVHpCRlRFcFZNbVoxWW0xVFJYRklVVmd2WTI0cldVOWxNV0pPY1NJc0ltMWhZeUk2SW1NM00yRTFOakJtWW1aaU5tSXdOREF3WWpKbVlUVmhOR1EzTmpFMU5UUXdNMkptTkRKbU5HUTFPVFEzTWpVeE56RXhaR05sWlRsa1ltTmpOV1JpWVdVaUxDSjBZV2NpT2lJaWZRPT0=', 1797496097);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `group` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `is_restricted` tinyint(1) NOT NULL DEFAULT '0',
  `is_encrypted` tinyint(1) NOT NULL DEFAULT '0',
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `is_restricted`, `is_encrypted`, `label`, `created_at`, `updated_at`) VALUES
(1, 'Free trial', 'trial.enabled', 'true', 'bool', 0, 0, 'Free trial enabled', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'Free trial', 'trial.days', '7', 'int', 0, 0, 'Trial duration (days)', '2026-11-24 10:47:37', '2026-11-28 10:18:24'),
(3, 'Free trial', 'trial.ai_generations', '5', 'int', 0, 0, 'Successful AI generations in trial', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'Free trial', 'trial.business_profiles', '1', 'int', 0, 0, 'Business profiles in trial', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'Free trial', 'trial.regenerations_per_session', '1', 'int', 0, 0, 'Regenerations per feedback session (trial)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'Free trial', 'trial.notify_days_before', '2', 'int', 0, 0, 'Notify owner N days before trial expiry', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'Free trial', 'trial.notify_ai_remaining', '1', 'int', 0, 0, 'Notify when N AI generations remain', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'Subscriptions', 'subscription.grace_days', '3', 'int', 0, 0, 'Grace period after failed auto-renewal (days)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'Subscriptions', 'subscription.reminder_days', '[7, 3, 1]', 'intlist', 0, 0, 'Renewal reminder days before expiry (comma list)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 'Subscriptions', 'subscription.auto_renew_cycles', '10', 'int', 0, 0, 'Max auto-renew cycles per mandate', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 'Subscriptions', 'commerce.intro_renews_as_plan_code', '\"annual\"', 'string', 0, 0, 'Introductory plan renews as plan code', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 'Subscriptions', 'commerce.combos', '[{\"code\": \"ANNUAL_STAND\", \"name\": \"Annual subscription + Premium Acrylic Desk Stand\", \"price\": 179900, \"active\": true, \"plan_code\": \"annual\", \"product_slug\": \"premium-acrylic-desk-stand\"}, {\"code\": \"INTRO_STAND\", \"name\": \"Introductory annual + Premium Acrylic Desk Stand\", \"price\": 129900, \"active\": true, \"plan_code\": \"intro_annual\", \"product_slug\": \"premium-acrylic-desk-stand\"}]', 'json', 0, 0, 'Combination offers (JSON: code,name,plan_code,product_slug,price in paise,active)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 'Resellers', 'reseller.auto_approve', 'false', 'bool', 0, 0, 'Auto-approve reseller applications', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 'Resellers', 'reseller.referral_cookie_days', '30', 'int', 0, 0, 'Referral cookie duration (days)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(15, 'Resellers', 'reseller.attribution_months', '0', 'int', 0, 0, 'Attribution duration in months (0 = lifetime)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(16, 'Resellers', 'reseller.commission_hold_days', '15', 'int', 0, 0, 'Commission hold period (days)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(17, 'Resellers', 'reseller.auto_approve_commissions', 'true', 'bool', 0, 0, 'Auto-approve commissions after hold', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(18, 'Resellers', 'reseller.min_payout', '50000', 'money', 0, 0, 'Minimum payout (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(19, 'Resellers', 'reseller.commission_on_wallet_orders', 'false', 'bool', 0, 0, 'Also pay commission on wallet (wholesale) orders', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(20, 'Resellers', 'reseller.invite_valid_days', '7', 'int', 0, 0, 'Customer invitation validity (days)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(21, 'Resellers', 'reseller.show_public_rates', 'false', 'bool', 0, 0, 'Show commission rates on public reseller page', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(22, 'Reseller tax (CA-approved)', 'reseller.commission_gst_rate', '\"0\"', 'decimal', 1, 0, 'GST rate on commission for GST-registered resellers (%)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(23, 'Reseller tax (CA-approved)', 'reseller.tds_rate', '\"0\"', 'decimal', 1, 0, 'TDS rate on commission (%)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(24, 'Reseller tax (CA-approved)', 'reseller.tds_threshold', '0', 'money', 1, 0, 'TDS annual threshold (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(25, 'Reseller wallet', 'wallet.min_topup', '100000', 'money', 0, 0, 'Minimum top-up (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(26, 'Reseller wallet', 'wallet.max_topup', '50000000', 'money', 0, 0, 'Maximum top-up (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(27, 'Reseller wallet', 'wallet.low_balance_alert', '200000', 'money', 0, 0, 'Low-balance alert threshold (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(28, 'Tax & invoicing', 'tax.shipping_follows_principal', 'true', 'bool', 1, 0, 'Shipping taxed as part of the principal supply (composite)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(29, 'Tax & invoicing', 'gst.b2cl_threshold', '10000000', 'money', 1, 0, 'B2C (large) inter-state invoice threshold for GSTR-1 (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(30, 'Finance planning assumptions', 'finance.ai_cost_per_generation', '20', 'money', 0, 0, 'AI cost budget per generation (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(31, 'Finance planning assumptions', 'finance.support_cost_per_customer_month', '1500', 'money', 0, 0, 'Support allocation per customer per month (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(32, 'Finance planning assumptions', 'finance.fixed_infra_month', '500000', 'money', 0, 0, 'Fixed infrastructure per month (paise)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(33, 'Finance planning assumptions', 'finance.gateway_fee_percent', '\"2\"', 'decimal', 0, 0, 'Planning gateway fee (%)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(34, 'Finance planning assumptions', 'finance.gateway_fee_gst_percent', '\"18\"', 'decimal', 0, 0, 'GST on gateway fee (%)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(35, 'Security & retention', 'admin.require_2fa', 'false', 'bool', 1, 0, 'Require two-factor authentication for admins', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(36, 'Security & retention', 'retention.incomplete_feedback_days', '30', 'int', 0, 0, 'Delete incomplete feedback sessions after (days)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(37, 'AI', 'ai.model', '\"gpt-4.1-mini\"', 'string', 0, 0, 'ai.model', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(38, 'AI', 'ai.timeout_seconds', '20', 'int', 0, 0, 'ai.timeout_seconds', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(39, 'AI', 'ai.retry_limit', '1', 'int', 0, 0, 'ai.retry_limit', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(40, 'AI', 'ai.max_output_tokens', '800', 'int', 0, 0, 'ai.max_output_tokens', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(41, 'AI', 'ai.max_comment_chars', '600', 'int', 0, 0, 'ai.max_comment_chars', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(42, 'AI', 'ai.review_length', '\"medium\"', 'string', 0, 0, 'ai.review_length', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(43, 'AI', 'ai.regenerations_per_session', '2', 'int', 0, 0, 'ai.regenerations_per_session', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(44, 'AI', 'ai.question_generations_per_month', '10', 'int', 0, 0, 'ai.question_generations_per_month', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(45, 'AI', 'ai.monthly_budget_inr', '\"0\"', 'string', 0, 0, 'ai.monthly_budget_inr', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(46, 'AI', 'ai.daily_alert_inr', '\"0\"', 'string', 0, 0, 'ai.daily_alert_inr', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(47, 'AI', 'ai.monthly_alert_inr', '\"0\"', 'string', 0, 0, 'ai.monthly_alert_inr', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(48, 'AI', 'abuse.max_sessions_per_ip_per_hour', '20', 'int', 0, 0, 'abuse.max_sessions_per_ip_per_hour', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(49, 'AI', 'questionnaire.min_questions', '3', 'int', 0, 0, 'questionnaire.min_questions', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(50, 'AI', 'questionnaire.max_questions', '8', 'int', 0, 0, 'questionnaire.max_questions', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(51, 'AI', 'questionnaire.default_questions', '5', 'int', 0, 0, 'questionnaire.default_questions', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(52, 'AI', 'questionnaire.max_text_chars', '500', 'int', 0, 0, 'questionnaire.max_text_chars', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(53, 'Free trial', 'profiles.max_per_account', '20', 'int', 0, 0, 'Maximum business profiles per account (each profile needs its own paid plan after the trial)', '2026-11-28 10:18:24', '2026-11-28 10:18:24'),
(54, 'Questionnaire', 'questionnaire.max_followup_questions', '6', 'int', 0, 0, 'Maximum rating-based follow-up questions (poor / average / good)', '2026-11-28 10:18:24', '2026-11-28 10:18:24'),
(55, 'ai', 'ai.openai_api_key', '\"eyJpdiI6InJNakRIRXNMYVJQRk96UHpEVzd0Znc9PSIsInZhbHVlIjoiYWRwSXhEZitJdlVBYzNxa1VrRnJZOU55aS90dEhWTHRyVzE5bUpGTmJYN0lTcVlnUnl0T0dTVE5mZjNFSkFpeXBBbWNSMk4wMXNkNzNhVytFbVdDVkh2RzhZUFVMNnRyM2U4Z2hQOEFLd0I1MENGMWJCUVdUTExvOW5ubEtycDFMVWRvdVdaK0R1MVd6aG4zbGZ5TUVrYlZESVVKMEZ4Yms0MjVoRXN2QVlpa1lmOElKOXRsWUVTdEpKNFJEZkUyaE9ZaTdMaUV1Nmc5ZjdhMGFiNU45TzhhSjNFUUxiOG51MFJvYk1KczlwWT0iLCJtYWMiOiIwOTVmNWRjZTcwYThiYjJhYzMxNGUyZmQ5ZjljYWE2MmNmYTQ2NjU1MjVmZjUwNzAyN2YwMGM5NDc3NzhlNzM1IiwidGFnIjoiIn0=\"', 'string', 1, 1, NULL, '2026-12-03 08:16:55', '2026-12-17 10:02:51'),
(56, 'ai', 'ai.base_url', '\"\"', 'string', 0, 0, NULL, '2026-12-03 08:16:55', '2026-12-03 08:16:55'),
(57, 'ai', 'ai.enabled', 'true', 'string', 0, 0, NULL, '2026-12-03 08:16:55', '2026-12-03 08:16:55');

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

CREATE TABLE `shipments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `physical_order_id` bigint(20) UNSIGNED NOT NULL,
  `courier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dispatched_on` date DEFAULT NULL,
  `estimated_delivery` date DEFAULT NULL,
  `delivered_on` date DEFAULT NULL,
  `shipping_cost` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `subscription_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `plan_snapshot` json DEFAULT NULL,
  `is_trial` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direct',
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `grace_ends_at` timestamp NULL DEFAULT NULL,
  `ai_allowance` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `ai_used` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `ai_reserved` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `usage_period_started_at` timestamp NULL DEFAULT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id`, `business_account_id`, `review_campaign_id`, `subscription_plan_id`, `plan_snapshot`, `is_trial`, `status`, `source`, `starts_at`, `expires_at`, `grace_ends_at`, `ai_allowance`, `ai_used`, `ai_reserved`, `usage_period_started_at`, `auto_renew`, `cancelled_at`, `created_at`, `updated_at`) VALUES
(1, 2, 1, NULL, '{\"days\": 7, \"name\": \"Free Trial\", \"ai_allowance\": 5, \"qr_allowance\": 1, \"profile_allowance\": 1, \"regeneration_allowance\": 1}', 1, 'trial', 'trial', '2026-12-11 06:34:08', '2026-12-18 06:34:08', NULL, 5, 0, 0, '2026-12-11 06:34:08', 0, NULL, '2026-12-11 06:34:08', '2026-12-11 06:34:08'),
(2, 1, 2, NULL, '{\"days\": 7, \"name\": \"Free Trial\", \"ai_allowance\": 5, \"qr_allowance\": 1, \"profile_allowance\": 1, \"regeneration_allowance\": 1}', 1, 'trial', 'trial', '2026-12-11 07:38:22', '2026-12-18 07:38:22', NULL, 5, 0, 0, '2026-12-11 07:38:22', 0, NULL, '2026-12-11 07:38:22', '2026-12-11 07:38:22'),
(3, 3, 3, NULL, '{\"days\": 7, \"name\": \"Free Trial\", \"ai_allowance\": 5, \"qr_allowance\": 1, \"profile_allowance\": 1, \"regeneration_allowance\": 1}', 1, 'trial', 'trial', '2026-12-11 09:46:54', '2026-12-18 09:46:54', NULL, 5, 0, 0, '2026-12-11 09:46:54', 0, NULL, '2026-12-11 09:46:54', '2026-12-11 09:46:54'),
(4, 1, NULL, 1, '{\"code\": \"monthly\", \"kind\": \"standard\", \"name\": \"Monthly\", \"plan_id\": 1, \"duration\": 30, \"features\": [\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"], \"price_paid\": 14900, \"captured_at\": \"2026-12-11T16:33:17+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'cancelled', 'direct', '2026-12-11 11:03:17', '2027-01-10 11:03:17', NULL, 100, 0, 0, '2026-12-11 11:03:17', 1, NULL, '2026-12-11 11:03:17', '2026-12-11 11:08:23'),
(5, 1, 5, 1, '{\"code\": \"monthly\", \"kind\": \"standard\", \"name\": \"Monthly\", \"plan_id\": 1, \"duration\": 30, \"features\": [\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"], \"price_paid\": 14900, \"captured_at\": \"2026-12-15T14:16:20+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'active', 'direct', '2026-12-15 08:46:20', '2027-01-14 08:46:20', NULL, 200, 0, 0, '2026-12-15 08:46:20', 1, NULL, '2026-12-15 08:46:20', '2026-12-17 09:51:41'),
(6, 6, 6, 5, '{\"code\": \"additional_qr_monthly\", \"kind\": \"additional_qr\", \"name\": \"Additional QR — Monthly\", \"plan_id\": 5, \"duration\": 30, \"features\": [\"1 additional QR campaign under the same login\"], \"price_paid\": 14900, \"captured_at\": \"2026-12-17T14:31:18+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'active', 'direct', '2026-12-17 09:01:18', '2027-01-16 09:01:18', NULL, 100, 0, 0, '2026-12-17 09:01:18', 0, NULL, '2026-12-17 09:01:18', '2026-12-17 09:01:18');

-- --------------------------------------------------------

--
-- Table structure for table `subscription_extensions`
--

CREATE TABLE `subscription_extensions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `subscription_id` bigint(20) UNSIGNED NOT NULL,
  `admin_id` bigint(20) UNSIGNED DEFAULT NULL,
  `extension_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_expires_at` timestamp NULL DEFAULT NULL,
  `new_expires_at` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `previous_ai_allowance` int(10) UNSIGNED NOT NULL,
  `new_ai_allowance` int(10) UNSIGNED NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mandate_resolution` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

CREATE TABLE `subscription_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standard',
  `regular_price` bigint(20) UNSIGNED NOT NULL,
  `offer_price` bigint(20) UNSIGNED DEFAULT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `tax_category_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'saas',
  `price_includes_gst` tinyint(1) NOT NULL DEFAULT '1',
  `duration` int(10) UNSIGNED NOT NULL,
  `duration_unit` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'day',
  `qr_allowance` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `profile_allowance` int(10) UNSIGNED NOT NULL DEFAULT '1',
  `ai_allowance` int(10) UNSIGNED NOT NULL,
  `question_generation_allowance` int(10) UNSIGNED NOT NULL DEFAULT '10',
  `regeneration_allowance` int(10) UNSIGNED NOT NULL DEFAULT '2',
  `usage_reset` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'term',
  `features` json DEFAULT NULL,
  `auto_renew_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  `offer_starts_at` timestamp NULL DEFAULT NULL,
  `offer_ends_at` timestamp NULL DEFAULT NULL,
  `offer_customer_limit` int(10) UNSIGNED DEFAULT NULL,
  `offer_customers_used` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `razorpay_plan_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `subscription_plans`
--

INSERT INTO `subscription_plans` (`id`, `code`, `name`, `description`, `kind`, `regular_price`, `offer_price`, `currency`, `tax_category_code`, `price_includes_gst`, `duration`, `duration_unit`, `qr_allowance`, `profile_allowance`, `ai_allowance`, `question_generation_allowance`, `regeneration_allowance`, `usage_reset`, `features`, `auto_renew_eligible`, `reseller_eligible`, `is_featured`, `is_active`, `is_public`, `offer_starts_at`, `offer_ends_at`, `offer_customer_limit`, `offer_customers_used`, `razorpay_plan_id`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'monthly', 'Monthly', NULL, 'standard', 14900, NULL, 'INR', 'saas', 1, 30, 'day', 1, 1, 100, 10, 2, 'term', '[\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"]', 1, 1, 0, 1, 1, NULL, NULL, NULL, 0, NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'half_yearly', 'Half Yearly', NULL, 'standard', 79900, NULL, 'INR', 'saas', 1, 180, 'day', 1, 1, 600, 10, 2, 'term', '[\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"]', 1, 1, 0, 1, 1, NULL, NULL, NULL, 0, NULL, 2, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'annual', 'Annual', NULL, 'standard', 149900, NULL, 'INR', 'saas', 1, 365, 'day', 1, 1, 1200, 10, 2, 'term', '[\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"]', 1, 1, 1, 1, 1, NULL, NULL, NULL, 0, NULL, 3, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'intro_annual', 'Introductory Annual', 'Launch offer for our first qualifying paying customers.', 'standard', 149900, 99900, 'INR', 'saas', 1, 365, 'day', 1, 1, 1200, 10, 2, 'term', '[\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"]', 1, 1, 1, 1, 1, NULL, NULL, 100, 0, NULL, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'additional_qr_monthly', 'Additional QR — Monthly', NULL, 'additional_qr', 14900, NULL, 'INR', 'additional_qr', 1, 30, 'day', 1, 1, 100, 10, 2, 'term', '[\"1 additional QR campaign under the same login\"]', 1, 1, 0, 1, 1, NULL, NULL, NULL, 0, NULL, 10, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'additional_qr_annual', 'Additional QR — Annual', NULL, 'additional_qr', 149900, NULL, 'INR', 'additional_qr', 1, 365, 'day', 1, 1, 1200, 10, 2, 'term', '[\"1 additional QR campaign under the same login\"]', 1, 1, 0, 1, 1, NULL, NULL, NULL, 0, NULL, 10, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `support_tickets`
--

CREATE TABLE `support_tickets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `requester_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requester_id` bigint(20) UNSIGNED NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `priority` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_messages`
--

CREATE TABLE `support_ticket_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `support_ticket_id` bigint(20) UNSIGNED NOT NULL,
  `author_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_id` bigint(20) UNSIGNED NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tax_categories`
--

CREATE TABLE `tax_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `is_inclusive` tinyint(1) NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tax_categories`
--

INSERT INTO `tax_categories` (`id`, `code`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `effective_from`, `effective_to`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'saas', 'SaaS subscription', '998314', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'additional_qr', 'Additional QR subscription', '998314', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'ai_allowance', 'Additional AI allowance', '998314', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'extension', 'Paid subscription extension', '998314', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'acrylic_stand', 'Premium Acrylic Desk Stand (HSN to be confirmed by CA)', '3926', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'shipping', 'Delivery charges', '996812', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'reseller_wholesale', 'Reseller wholesale supply', '998314', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'reseller_commission', 'Reseller commission (inward)', '996111', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 'whatsapp_messages', 'WhatsApp message package (SAC to be confirmed by CA)', '998314', 18.00, 1, '2026-04-01', NULL, 1, '2026-12-17 07:17:10', '2026-12-17 07:17:10');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quote` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `google_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'owner',
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `mobile_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activation_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `activation_expires_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `must_change_password` tinyint(1) NOT NULL DEFAULT '0',
  `credentials_sent_at` timestamp NULL DEFAULT NULL,
  `terms_accepted_at` timestamp NULL DEFAULT NULL,
  `terms_accepted_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `terms_accepted_user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `business_account_id`, `name`, `email`, `google_id`, `avatar_url`, `mobile`, `role`, `email_verified_at`, `mobile_verified_at`, `password`, `activation_token`, `activation_expires_at`, `remember_token`, `created_at`, `updated_at`, `must_change_password`, `credentials_sent_at`, `terms_accepted_at`, `terms_accepted_ip`, `terms_accepted_user_agent`) VALUES
(1, 1, 'Prerna Parekh', 'dev5.apolloinfotech@gmail.com', '100781453181179378378', 'https://lh3.googleusercontent.com/a/ACg8ocIxUbQnmDhluyVcySvKO4KnedaLY5rI290UFeobsh4s6Zi8URo3=s96-c', '9987654321', 'owner', '2026-12-11 06:16:10', NULL, '$2y$12$OOUyM2u.g90YOdFzNOCszO4/bY7puWzi3Vu6JqpMkCrr./jlKNiCK', NULL, NULL, 'TVkOj2lTXOjxWkrbgWEAS3ud5kZOl1w7kgHXzZEFSOAIscOzY98KdNaNyGfM', '2026-12-10 09:43:23', '2026-12-14 10:52:04', 0, NULL, '2026-12-10 09:43:23', '152.59.3.202', NULL),
(2, 2, 'Krunal Shah', 'shahkrunal83@gmail.com', '114341735219259706440', 'https://lh3.googleusercontent.com/a/ACg8ocJ-hncXn5arZ1_dQudY7YSYBoaN5OpiyzYCrcYyxRZSmez1rw=s96-c', '9824773136', 'owner', '2026-12-11 06:16:52', NULL, '$2y$12$5g9mT4rRmToZeuyW/5/y6uaQmjkmGEzm4VzXxlvEzlm04Vks6Ht6u', NULL, NULL, 'A1l5twJ358EzeGlsKT4vH0rtBoPpYCkFEDrcmCqoO9AgRKyIAwITWDcTL5Jg', '2026-12-11 05:33:00', '2026-12-16 05:44:37', 0, NULL, '2026-12-11 05:33:00', '103.1.100.226', NULL),
(3, 3, 'mehul patel', 'k.krupa0101@gmail.com', NULL, NULL, '9427534693', 'owner', '2026-12-11 06:16:52', NULL, '$2y$12$Rrk7nHE7itfhn0MGXsyjuezvX9DTEu.JMRdRBDfpGnXQBieIijmj2', NULL, NULL, NULL, '2026-12-11 09:34:33', '2026-12-11 09:34:33', 0, NULL, '2026-12-11 09:34:33', '152.59.5.97', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(4, 4, 'Apollo Infotech', 'mysoftwaredesign@gmail.com', '108014810210453973201', 'https://lh3.googleusercontent.com/a/ACg8ocIKY49nuKBabnR4nVzVH4OhdheKpGxzP5rPzkr9AeoDO80_tHsk=s96-c', NULL, 'owner', '2026-12-14 10:25:17', NULL, NULL, NULL, NULL, 'fTLT9Ufdom0znYRjuenljoZxbISf3DY35kf9RtujkBufIk9cssihaimdeRCf', '2026-12-14 10:25:17', '2026-12-14 10:25:25', 0, NULL, '2026-12-14 10:25:25', '103.1.100.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(5, 5, 'Prerna Rathod', 'angelrathod96@gmail.com', '107103847620942567036', 'https://lh3.googleusercontent.com/a/ACg8ocIaG6WT4PvbYgOX4q3vvcd2VIs8N1hPV-zR-mzpLgnUVJ44Abrx=s96-c', NULL, 'owner', '2026-12-14 11:08:28', NULL, NULL, NULL, NULL, 'OYcw7qPjYBxzgmbNASgCyc8WKvURZzoZDF8tRphNut3CbAKWJYDpLgEladdu', '2026-12-14 11:08:28', '2026-12-14 11:08:37', 0, NULL, '2026-12-14 11:08:37', '103.1.100.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36'),
(6, 6, 'Test user', 'dev8.apolloinfotech@gmail.com', NULL, NULL, '9876543210', 'owner', '2026-12-17 08:44:14', NULL, '$2y$12$WAqYHA68tYK2YxHXhCHGd.Yx5gpSSuHeqhf0IM56bAy4ZtNk6DQlq', NULL, NULL, 'pgcKBhIk9DwRznjlrrlAnzJrkCZ17SlYoshhL2tyuYxet8a8iFeiLBUV5bvp', '2026-12-17 08:44:14', '2026-12-17 09:03:03', 0, '2026-12-17 08:44:15', '2026-12-17 09:03:03', '152.59.5.40', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_clients`
--

CREATE TABLE `whatsapp_clients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `consent_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `opted_out_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_clients`
--

INSERT INTO `whatsapp_clients` (`id`, `business_account_id`, `name`, `mobile`, `consent_at`, `opted_out_at`, `created_at`, `updated_at`) VALUES
(4, 1, 'krunal', '9824773136', '2026-12-16 11:55:24', NULL, '2026-12-16 11:55:24', '2026-12-16 11:55:24'),
(6, 1, 'nisha', '7486984607', '2026-12-16 12:10:13', NULL, '2026-12-16 12:10:13', '2026-12-16 12:10:13'),
(7, 1, 'prerna parekh', '9723391747', '2026-12-17 08:12:47', NULL, '2026-12-17 08:12:47', '2026-12-17 08:12:47');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_credit_transactions`
--

CREATE TABLE `whatsapp_credit_transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `whatsapp_package_purchase_id` bigint(20) UNSIGNED NOT NULL,
  `whatsapp_message_id` bigint(20) UNSIGNED DEFAULT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credits` int(11) NOT NULL,
  `balance_after` int(10) UNSIGNED NOT NULL,
  `dedupe_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `note` varchar(190) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_credit_transactions`
--

INSERT INTO `whatsapp_credit_transactions` (`id`, `business_account_id`, `whatsapp_package_purchase_id`, `whatsapp_message_id`, `type`, `credits`, `balance_after`, `dedupe_key`, `note`, `created_at`) VALUES
(1, 1, 1, NULL, 'purchase', 1000, 1000, 'purchase:6', 'Order ORD-261217-VURTLA', '2026-12-17 08:11:35'),
(2, 1, 1, 8, 'usage', -1, 999, 'usage:8', NULL, '2026-12-17 08:12:49');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_messages`
--

CREATE TABLE `whatsapp_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `whatsapp_client_id` bigint(20) UNSIGNED NOT NULL,
  `business_profile_id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED DEFAULT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `token` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `wa_message_id` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `error_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `error` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `opened_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `whatsapp_package_purchase_id` bigint(20) UNSIGNED DEFAULT NULL,
  `credit_status` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_messages`
--

INSERT INTO `whatsapp_messages` (`id`, `business_account_id`, `whatsapp_client_id`, `business_profile_id`, `review_campaign_id`, `user_id`, `token`, `review_type`, `status`, `wa_message_id`, `error_code`, `error`, `opened_at`, `created_at`, `updated_at`, `whatsapp_package_purchase_id`, `credit_status`) VALUES
(5, 1, 4, 5, 5, 1, 'q7gmjktowiq68s', 'ai', 'sent', 'wamid.HBgMOTE5ODI0NzczMTM2FQIAERgSMDlGQTBBRjgxNjQ1QTAyMzIyAA==', NULL, NULL, NULL, '2026-12-16 11:55:24', '2026-12-16 11:55:26', NULL, NULL),
(7, 1, 6, 5, 5, 1, 'j803cqdschoqam', 'ai', 'sent', 'wamid.HBgMOTE3NDg2OTg0NjA3FQIAERgSNkQyRTQwQzVDMDI4MDg1MTREAA==', NULL, NULL, '2026-12-16 12:11:08', '2026-12-16 12:10:13', '2026-12-16 12:11:08', NULL, NULL),
(8, 1, 7, 5, 5, 1, 'zgcsih4sd04fhx', 'ai', 'sent', 'wamid.HBgMOTE5NzIzMzkxNzQ3FQIAERgSNUFBN0U2Q0JFQTlEQjkwODdFAA==', NULL, NULL, NULL, '2026-12-17 08:12:47', '2026-12-17 08:12:49', 1, 'used');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_packages`
--

CREATE TABLE `whatsapp_packages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `messages` int(10) UNSIGNED NOT NULL,
  `price` bigint(20) UNSIGNED NOT NULL,
  `validity_days` int(10) UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_packages`
--

INSERT INTO `whatsapp_packages` (`id`, `name`, `description`, `messages`, `price`, `validity_days`, `is_active`, `reseller_eligible`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'Starter', NULL, 1000, 100000, 365, 1, 1, 1, '2026-12-17 07:17:10', '2026-12-17 08:09:47'),
(2, 'Growth', NULL, 2500, 200000, 60, 1, 1, 2, '2026-12-17 07:17:10', '2026-12-17 08:09:00'),
(3, 'Professional', NULL, 5000, 550000, 90, 1, 1, 3, '2026-12-17 07:17:10', '2026-12-17 08:09:18'),
(4, 'Enterprise', NULL, 10000, 950000, 365, 1, 1, 4, '2026-12-17 07:17:10', '2026-12-17 08:09:32');

-- --------------------------------------------------------

--
-- Table structure for table `whatsapp_package_purchases`
--

CREATE TABLE `whatsapp_package_purchases` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `business_account_id` bigint(20) UNSIGNED NOT NULL,
  `whatsapp_package_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `order_item_id` bigint(20) UNSIGNED NOT NULL,
  `payment_id` bigint(20) UNSIGNED DEFAULT NULL,
  `purchaser_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchaser_id` bigint(20) UNSIGNED NOT NULL,
  `reseller_id` bigint(20) UNSIGNED DEFAULT NULL,
  `package_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `messages_total` int(10) UNSIGNED NOT NULL,
  `messages_used` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `messages_reserved` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `amount_paid` bigint(20) UNSIGNED NOT NULL DEFAULT '0',
  `status` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `whatsapp_package_purchases`
--

INSERT INTO `whatsapp_package_purchases` (`id`, `business_account_id`, `whatsapp_package_id`, `order_id`, `order_item_id`, `payment_id`, `purchaser_type`, `purchaser_id`, `reseller_id`, `package_name`, `messages_total`, `messages_used`, `messages_reserved`, `amount_paid`, `status`, `starts_at`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 6, 6, 3, 'customer', 1, NULL, 'Starter', 1000, 1, 0, 100000, 'active', '2026-12-17 08:11:35', '2027-12-17 08:11:35', '2026-12-17 08:11:35', '2026-12-17 08:12:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `admins_email_unique` (`email`),
  ADD KEY `admins_role_id_foreign` (`role_id`);

--
-- Indexes for table `admin_password_reset_tokens`
--
ALTER TABLE `admin_password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `ai_allowance_packages`
--
ALTER TABLE `ai_allowance_packages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_model_rates`
--
ALTER TABLE `ai_model_rates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ai_prompt_versions`
--
ALTER TABLE `ai_prompt_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_prompt_versions_purpose_version_unique` (`purpose`,`version`);

--
-- Indexes for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ai_usage_logs_created_at_index` (`created_at`),
  ADD KEY `ai_usage_logs_business_account_id_foreign` (`business_account_id`),
  ADD KEY `ai_usage_logs_business_profile_id_foreign` (`business_profile_id`),
  ADD KEY `ai_usage_logs_review_campaign_id_foreign` (`review_campaign_id`);

--
-- Indexes for table `ai_usage_reservations`
--
ALTER TABLE `ai_usage_reservations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `ai_usage_reservations_idempotency_key_unique` (`idempotency_key`),
  ADD KEY `ai_usage_reservations_subscription_id_foreign` (`subscription_id`),
  ADD KEY `ai_usage_reservations_feedback_session_id_foreign` (`feedback_session_id`);

--
-- Indexes for table `approved_print_designs`
--
ALTER TABLE `approved_print_designs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `approved_print_designs_review_campaign_id_foreign` (`review_campaign_id`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  ADD KEY `audit_logs_action_index` (`action`),
  ADD KEY `audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `billing_profiles`
--
ALTER TABLE `billing_profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `billing_profiles_owner_type_owner_id_index` (`owner_type`,`owner_id`);

--
-- Indexes for table `blogs`
--
ALTER TABLE `blogs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `blogs_slug_unique` (`slug`),
  ADD KEY `blogs_published_at_index` (`published_at`),
  ADD KEY `blogs_blog_category_id_foreign` (`blog_category_id`);

--
-- Indexes for table `blog_categories`
--
ALTER TABLE `blog_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `blog_categories_slug_unique` (`slug`);

--
-- Indexes for table `business_accounts`
--
ALTER TABLE `business_accounts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `business_api_keys`
--
ALTER TABLE `business_api_keys`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `business_api_keys_token_hash_unique` (`token_hash`),
  ADD KEY `business_api_keys_business_account_id_foreign` (`business_account_id`),
  ADD KEY `business_api_keys_created_by_foreign` (`created_by`);

--
-- Indexes for table `business_products_services`
--
ALTER TABLE `business_products_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `business_products_services_business_profile_id_foreign` (`business_profile_id`);

--
-- Indexes for table `business_profiles`
--
ALTER TABLE `business_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `business_profiles_slug_unique` (`slug`),
  ADD KEY `business_profiles_business_account_id_foreign` (`business_account_id`),
  ADD KEY `business_profiles_industry_id_foreign` (`industry_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `campaign_product_service`
--
ALTER TABLE `campaign_product_service`
  ADD PRIMARY KEY (`review_campaign_id`,`business_products_service_id`),
  ADD KEY `campaign_product_service_business_products_service_id_foreign` (`business_products_service_id`);

--
-- Indexes for table `company_tax_profiles`
--
ALTER TABLE `company_tax_profiles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `complimentary_entitlements`
--
ALTER TABLE `complimentary_entitlements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `complimentary_entitlements_business_account_id_foreign` (`business_account_id`),
  ADD KEY `complimentary_entitlements_admin_id_foreign` (`admin_id`),
  ADD KEY `complimentary_entitlements_subscription_id_foreign` (`subscription_id`);

--
-- Indexes for table `contact_enquiries`
--
ALTER TABLE `contact_enquiries`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `coupons_code_unique` (`code`),
  ADD KEY `coupons_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `coupon_usages_order_id_unique` (`order_id`),
  ADD KEY `coupon_usages_coupon_id_foreign` (`coupon_id`),
  ADD KEY `coupon_usages_business_account_id_foreign` (`business_account_id`);

--
-- Indexes for table `credit_notes`
--
ALTER TABLE `credit_notes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `credit_notes_number_unique` (`number`),
  ADD UNIQUE KEY `credit_notes_refund_id_unique` (`refund_id`),
  ADD KEY `credit_notes_invoice_id_foreign` (`invoice_id`);

--
-- Indexes for table `credit_note_items`
--
ALTER TABLE `credit_note_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `credit_note_items_credit_note_id_foreign` (`credit_note_id`),
  ADD KEY `credit_note_items_invoice_item_id_foreign` (`invoice_item_id`);

--
-- Indexes for table `expenses`
--
ALTER TABLE `expenses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `expenses_vendor_invoice_unique` (`vendor`,`invoice_number`),
  ADD KEY `expenses_expense_category_id_foreign` (`expense_category_id`);

--
-- Indexes for table `expense_categories`
--
ALTER TABLE `expense_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `expense_categories_code_unique` (`code`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `feedback_answers`
--
ALTER TABLE `feedback_answers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `feedback_answers_feedback_session_id_foreign` (`feedback_session_id`),
  ADD KEY `feedback_answers_question_id_foreign` (`question_id`);

--
-- Indexes for table `feedback_sessions`
--
ALTER TABLE `feedback_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `feedback_sessions_uuid_unique` (`uuid`),
  ADD KEY `feedback_sessions_ip_hash_index` (`ip_hash`),
  ADD KEY `feedback_sessions_review_campaign_id_foreign` (`review_campaign_id`),
  ADD KEY `feedback_sessions_questionnaire_version_id_foreign` (`questionnaire_version_id`),
  ADD KEY `feedback_sessions_business_products_service_id_foreign` (`business_products_service_id`),
  ADD KEY `feedback_sessions_rating_bucket_index` (`rating_bucket`),
  ADD KEY `feedback_sessions_owner_notified_at_index` (`owner_notified_at`);

--
-- Indexes for table `gateway_settlements`
--
ALTER TABLE `gateway_settlements`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `gateway_settlements_settlement_id_unique` (`settlement_id`);

--
-- Indexes for table `gateway_settlement_items`
--
ALTER TABLE `gateway_settlement_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gateway_settlement_items_gateway_settlement_id_foreign` (`gateway_settlement_id`),
  ADD KEY `gateway_settlement_items_payment_id_foreign` (`payment_id`);

--
-- Indexes for table `google_accounts`
--
ALTER TABLE `google_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `google_accounts_business_google_unique` (`business_account_id`,`google_id`),
  ADD KEY `google_accounts_user_id_foreign` (`user_id`);

--
-- Indexes for table `google_locations`
--
ALTER TABLE `google_locations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `google_locations_account_location_unique` (`google_account_id`,`location_name`),
  ADD KEY `google_locations_business_enabled_index` (`business_account_id`,`is_enabled`),
  ADD KEY `google_locations_business_profile_id_foreign` (`business_profile_id`);

--
-- Indexes for table `google_reviews`
--
ALTER TABLE `google_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `google_reviews_location_review_unique` (`google_location_id`,`review_id`),
  ADD KEY `google_reviews_business_has_reply_index` (`business_account_id`,`has_reply`),
  ADD KEY `google_reviews_location_created_index` (`google_location_id`,`review_created_at`),
  ADD KEY `google_reviews_replied_by_user_id_foreign` (`replied_by_user_id`);

--
-- Indexes for table `industries`
--
ALTER TABLE `industries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `industries_slug_unique` (`slug`);

--
-- Indexes for table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoices_number_unique` (`number`),
  ADD UNIQUE KEY `invoices_order_id_unique` (`order_id`),
  ADD KEY `invoices_financial_year_issued_at_index` (`financial_year`,`issued_at`),
  ADD KEY `invoices_business_account_id_foreign` (`business_account_id`),
  ADD KEY `invoices_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  ADD KEY `invoice_items_order_item_id_foreign` (`order_item_id`);

--
-- Indexes for table `invoice_sequences`
--
ALTER TABLE `invoice_sequences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_sequences_series_financial_year_unique` (`series`,`financial_year`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`);

--
-- Indexes for table `notification_logs`
--
ALTER TABLE `notification_logs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `notification_logs_dedupe_key_unique` (`dedupe_key`);

--
-- Indexes for table `notification_templates`
--
ALTER TABLE `notification_templates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `notification_templates_key_unique` (`key`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_number_unique` (`number`),
  ADD UNIQUE KEY `orders_gateway_order_id_unique` (`gateway_order_id`),
  ADD KEY `orders_status_index` (`status`),
  ADD KEY `orders_business_account_id_foreign` (`business_account_id`),
  ADD KEY `orders_reseller_id_foreign` (`reseller_id`),
  ADD KEY `orders_coupon_id_foreign` (`coupon_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_items_order_id_foreign` (`order_id`),
  ADD KEY `order_items_subscription_id_foreign` (`subscription_id`),
  ADD KEY `order_items_review_campaign_id_foreign` (`review_campaign_id`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pages_key_unique` (`key`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payments_gateway_payment_id_unique` (`gateway_payment_id`),
  ADD KEY `payments_gateway_order_id_index` (`gateway_order_id`),
  ADD KEY `payments_gateway_subscription_id_index` (`gateway_subscription_id`),
  ADD KEY `payments_order_id_foreign` (`order_id`);

--
-- Indexes for table `payment_mandates`
--
ALTER TABLE `payment_mandates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_mandates_gateway_subscription_id_unique` (`gateway_subscription_id`),
  ADD KEY `payment_mandates_subscription_id_foreign` (`subscription_id`);

--
-- Indexes for table `payment_webhooks`
--
ALTER TABLE `payment_webhooks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_webhooks_event_id_unique` (`event_id`);

--
-- Indexes for table `permissions`
--
ALTER TABLE `permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permissions_name_unique` (`name`);

--
-- Indexes for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD PRIMARY KEY (`role_id`,`permission_id`),
  ADD KEY `permission_role_permission_id_foreign` (`permission_id`);

--
-- Indexes for table `physical_orders`
--
ALTER TABLE `physical_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `physical_orders_order_id_unique` (`order_id`),
  ADD KEY `physical_orders_status_index` (`status`),
  ADD KEY `physical_orders_physical_product_id_foreign` (`physical_product_id`),
  ADD KEY `physical_orders_review_campaign_id_foreign` (`review_campaign_id`),
  ADD KEY `physical_orders_approved_print_design_id_foreign` (`approved_print_design_id`);

--
-- Indexes for table `physical_products`
--
ALTER TABLE `physical_products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `physical_products_slug_unique` (`slug`);

--
-- Indexes for table `policy_acceptances`
--
ALTER TABLE `policy_acceptances`
  ADD PRIMARY KEY (`id`),
  ADD KEY `policy_acceptances_user_type_user_id_index` (`user_type`,`user_id`),
  ADD KEY `policy_acceptances_policy_page_id_foreign` (`policy_page_id`),
  ADD KEY `policy_acceptances_policy_version_id_foreign` (`policy_version_id`);

--
-- Indexes for table `policy_pages`
--
ALTER TABLE `policy_pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `policy_pages_slug_unique` (`slug`);

--
-- Indexes for table `policy_versions`
--
ALTER TABLE `policy_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `policy_versions_policy_page_id_version_unique` (`policy_page_id`,`version`);

--
-- Indexes for table `questionnaire_versions`
--
ALTER TABLE `questionnaire_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `questionnaire_versions_review_campaign_id_version_unique` (`review_campaign_id`,`version`),
  ADD KEY `question_template_id` (`question_template_id`);

--
-- Indexes for table `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `questions_questionnaire_version_id_foreign` (`questionnaire_version_id`);

--
-- Indexes for table `question_templates`
--
ALTER TABLE `question_templates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_templates_industry_id_foreign` (`industry_id`),
  ADD KEY `question_templates_default_lookup` (`is_default`,`is_active`,`industry_id`);

--
-- Indexes for table `receipt_vouchers`
--
ALTER TABLE `receipt_vouchers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `receipt_vouchers_number_unique` (`number`),
  ADD UNIQUE KEY `receipt_vouchers_payment_id_unique` (`payment_id`),
  ADD KEY `receipt_vouchers_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `refunds_gateway_refund_id_unique` (`gateway_refund_id`),
  ADD KEY `refunds_order_id_foreign` (`order_id`),
  ADD KEY `refunds_payment_id_foreign` (`payment_id`);

--
-- Indexes for table `report_exports`
--
ALTER TABLE `report_exports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resellers`
--
ALTER TABLE `resellers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `resellers_code_unique` (`code`),
  ADD KEY `resellers_status_index` (`status`),
  ADD KEY `resellers_reseller_pricing_profile_id_foreign` (`reseller_pricing_profile_id`);

--
-- Indexes for table `reseller_commission_rules`
--
ALTER TABLE `reseller_commission_rules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reseller_commission_rules_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `reseller_commission_transactions`
--
ALTER TABLE `reseller_commission_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reseller_commission_transactions_dedupe_key_unique` (`dedupe_key`),
  ADD KEY `reseller_commission_transactions_reseller_id_status_index` (`reseller_id`,`status`),
  ADD KEY `reseller_commission_transactions_business_account_id_foreign` (`business_account_id`),
  ADD KEY `rct_payout_request_fk` (`reseller_payout_request_id`);

--
-- Indexes for table `reseller_customer_assignments`
--
ALTER TABLE `reseller_customer_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `rca_business_account_current_idx` (`business_account_id`,`is_current`),
  ADD KEY `reseller_customer_assignments_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `reseller_customer_transfer_logs`
--
ALTER TABLE `reseller_customer_transfer_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reseller_customer_transfer_logs_business_account_id_foreign` (`business_account_id`),
  ADD KEY `reseller_customer_transfer_logs_admin_id_foreign` (`admin_id`);

--
-- Indexes for table `reseller_marketing_materials`
--
ALTER TABLE `reseller_marketing_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reseller_marketing_materials_industry_id_foreign` (`industry_id`);

--
-- Indexes for table `reseller_password_reset_tokens`
--
ALTER TABLE `reseller_password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `reseller_payout_profiles`
--
ALTER TABLE `reseller_payout_profiles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reseller_payout_profiles_reseller_id_unique` (`reseller_id`);

--
-- Indexes for table `reseller_payout_requests`
--
ALTER TABLE `reseller_payout_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reseller_payout_requests_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `reseller_plan_prices`
--
ALTER TABLE `reseller_plan_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reseller_plan_prices_reseller_pricing_profile_id_foreign` (`reseller_pricing_profile_id`);

--
-- Indexes for table `reseller_pricing_profiles`
--
ALTER TABLE `reseller_pricing_profiles`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reseller_product_discounts`
--
ALTER TABLE `reseller_product_discounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reseller_product_unique` (`reseller_id`,`product_type`,`product_id`);

--
-- Indexes for table `reseller_referral_events`
--
ALTER TABLE `reseller_referral_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reseller_referral_events_reseller_id_foreign` (`reseller_id`),
  ADD KEY `reseller_referral_events_business_account_id_foreign` (`business_account_id`);

--
-- Indexes for table `reseller_users`
--
ALTER TABLE `reseller_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reseller_users_email_unique` (`email`),
  ADD KEY `reseller_users_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `reseller_wallet_transactions`
--
ALTER TABLE `reseller_wallet_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reseller_wallet_transactions_idempotency_key_unique` (`idempotency_key`),
  ADD KEY `reseller_wallet_transactions_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  ADD KEY `reseller_wallet_transactions_reseller_id_foreign` (`reseller_id`);

--
-- Indexes for table `review_campaigns`
--
ALTER TABLE `review_campaigns`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `review_campaigns_public_id_unique` (`public_id`),
  ADD UNIQUE KEY `review_campaigns_qr_uuid_unique` (`qr_uuid`),
  ADD KEY `review_campaigns_business_account_id_status_index` (`business_account_id`,`status`),
  ADD KEY `review_campaigns_business_profile_id_foreign` (`business_profile_id`);

--
-- Indexes for table `review_drafts`
--
ALTER TABLE `review_drafts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `review_drafts_feedback_session_id_foreign` (`feedback_session_id`);

--
-- Indexes for table `review_events`
--
ALTER TABLE `review_events`
  ADD PRIMARY KEY (`id`),
  ADD KEY `review_events_review_campaign_id_type_event_date_index` (`review_campaign_id`,`type`,`event_date`),
  ADD KEY `review_events_feedback_session_id_foreign` (`feedback_session_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_name_unique` (`name`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`),
  ADD KEY `settings_group_index` (`group`);

--
-- Indexes for table `shipments`
--
ALTER TABLE `shipments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `shipments_physical_order_id_foreign` (`physical_order_id`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscriptions_business_account_id_status_index` (`business_account_id`,`status`),
  ADD KEY `subscriptions_expires_at_index` (`expires_at`),
  ADD KEY `subscriptions_review_campaign_id_foreign` (`review_campaign_id`),
  ADD KEY `subscriptions_subscription_plan_id_foreign` (`subscription_plan_id`);

--
-- Indexes for table `subscription_extensions`
--
ALTER TABLE `subscription_extensions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `subscription_extensions_subscription_id_foreign` (`subscription_id`),
  ADD KEY `subscription_extensions_admin_id_foreign` (`admin_id`);

--
-- Indexes for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `subscription_plans_code_unique` (`code`);

--
-- Indexes for table `support_tickets`
--
ALTER TABLE `support_tickets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_tickets_requester_type_requester_id_index` (`requester_type`,`requester_id`);

--
-- Indexes for table `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `support_ticket_messages_support_ticket_id_foreign` (`support_ticket_id`);

--
-- Indexes for table `tax_categories`
--
ALTER TABLE `tax_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tax_categories_code_effective_from_index` (`code`,`effective_from`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_activation_token_unique` (`activation_token`),
  ADD UNIQUE KEY `google_id` (`google_id`),
  ADD KEY `users_mobile_index` (`mobile`),
  ADD KEY `users_business_account_id_foreign` (`business_account_id`);

--
-- Indexes for table `whatsapp_clients`
--
ALTER TABLE `whatsapp_clients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `whatsapp_clients_business_account_id_mobile_unique` (`business_account_id`,`mobile`),
  ADD KEY `whatsapp_clients_mobile_index` (`mobile`);

--
-- Indexes for table `whatsapp_credit_transactions`
--
ALTER TABLE `whatsapp_credit_transactions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wa_credit_tx_dedupe_unique` (`dedupe_key`),
  ADD KEY `wa_credit_tx_account_index` (`business_account_id`,`id`),
  ADD KEY `wa_credit_tx_message_index` (`whatsapp_message_id`),
  ADD KEY `wa_credit_tx_purchase_fk` (`whatsapp_package_purchase_id`);

--
-- Indexes for table `whatsapp_messages`
--
ALTER TABLE `whatsapp_messages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wa_messages_token_unique` (`token`),
  ADD KEY `wa_messages_wa_id_index` (`wa_message_id`),
  ADD KEY `wa_messages_client_index` (`whatsapp_client_id`),
  ADD KEY `wa_messages_profile_index` (`business_profile_id`),
  ADD KEY `wa_messages_account_created_index` (`business_account_id`,`created_at`),
  ADD KEY `wa_messages_purchase_fk` (`whatsapp_package_purchase_id`);

--
-- Indexes for table `whatsapp_packages`
--
ALTER TABLE `whatsapp_packages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `wa_packages_active_index` (`is_active`,`sort_order`);

--
-- Indexes for table `whatsapp_package_purchases`
--
ALTER TABLE `whatsapp_package_purchases`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `wa_purchases_order_item_unique` (`order_item_id`),
  ADD KEY `wa_purchases_account_index` (`business_account_id`,`status`,`expires_at`),
  ADD KEY `wa_purchases_purchaser_index` (`purchaser_type`,`purchaser_id`),
  ADD KEY `wa_purchases_package_fk` (`whatsapp_package_id`),
  ADD KEY `wa_purchases_order_fk` (`order_id`),
  ADD KEY `wa_purchases_payment_fk` (`payment_id`),
  ADD KEY `wa_purchases_reseller_fk` (`reseller_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_allowance_packages`
--
ALTER TABLE `ai_allowance_packages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `ai_model_rates`
--
ALTER TABLE `ai_model_rates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_prompt_versions`
--
ALTER TABLE `ai_prompt_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `ai_usage_reservations`
--
ALTER TABLE `ai_usage_reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `approved_print_designs`
--
ALTER TABLE `approved_print_designs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT for table `billing_profiles`
--
ALTER TABLE `billing_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `blog_categories`
--
ALTER TABLE `blog_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_accounts`
--
ALTER TABLE `business_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `business_api_keys`
--
ALTER TABLE `business_api_keys`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_products_services`
--
ALTER TABLE `business_products_services`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `business_profiles`
--
ALTER TABLE `business_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `company_tax_profiles`
--
ALTER TABLE `company_tax_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `complimentary_entitlements`
--
ALTER TABLE `complimentary_entitlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_enquiries`
--
ALTER TABLE `contact_enquiries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `credit_notes`
--
ALTER TABLE `credit_notes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `credit_note_items`
--
ALTER TABLE `credit_note_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expenses`
--
ALTER TABLE `expenses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `expense_categories`
--
ALTER TABLE `expense_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `feedback_answers`
--
ALTER TABLE `feedback_answers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `feedback_sessions`
--
ALTER TABLE `feedback_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `gateway_settlements`
--
ALTER TABLE `gateway_settlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gateway_settlement_items`
--
ALTER TABLE `gateway_settlement_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `google_accounts`
--
ALTER TABLE `google_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `google_locations`
--
ALTER TABLE `google_locations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `google_reviews`
--
ALTER TABLE `google_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `industries`
--
ALTER TABLE `industries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `invoice_items`
--
ALTER TABLE `invoice_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `invoice_sequences`
--
ALTER TABLE `invoice_sequences`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `notification_templates`
--
ALTER TABLE `notification_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payment_mandates`
--
ALTER TABLE `payment_mandates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_webhooks`
--
ALTER TABLE `payment_webhooks`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `permissions`
--
ALTER TABLE `permissions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `physical_orders`
--
ALTER TABLE `physical_orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `physical_products`
--
ALTER TABLE `physical_products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `policy_acceptances`
--
ALTER TABLE `policy_acceptances`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `policy_pages`
--
ALTER TABLE `policy_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `policy_versions`
--
ALTER TABLE `policy_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `questionnaire_versions`
--
ALTER TABLE `questionnaire_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `question_templates`
--
ALTER TABLE `question_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `receipt_vouchers`
--
ALTER TABLE `receipt_vouchers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `report_exports`
--
ALTER TABLE `report_exports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resellers`
--
ALTER TABLE `resellers`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reseller_commission_rules`
--
ALTER TABLE `reseller_commission_rules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `reseller_commission_transactions`
--
ALTER TABLE `reseller_commission_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_customer_assignments`
--
ALTER TABLE `reseller_customer_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reseller_customer_transfer_logs`
--
ALTER TABLE `reseller_customer_transfer_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_marketing_materials`
--
ALTER TABLE `reseller_marketing_materials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_payout_profiles`
--
ALTER TABLE `reseller_payout_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_payout_requests`
--
ALTER TABLE `reseller_payout_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_plan_prices`
--
ALTER TABLE `reseller_plan_prices`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_pricing_profiles`
--
ALTER TABLE `reseller_pricing_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_product_discounts`
--
ALTER TABLE `reseller_product_discounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reseller_referral_events`
--
ALTER TABLE `reseller_referral_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reseller_users`
--
ALTER TABLE `reseller_users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reseller_wallet_transactions`
--
ALTER TABLE `reseller_wallet_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `review_campaigns`
--
ALTER TABLE `review_campaigns`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `review_drafts`
--
ALTER TABLE `review_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `review_events`
--
ALTER TABLE `review_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT for table `shipments`
--
ALTER TABLE `shipments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `subscription_extensions`
--
ALTER TABLE `subscription_extensions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscription_plans`
--
ALTER TABLE `subscription_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `support_tickets`
--
ALTER TABLE `support_tickets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tax_categories`
--
ALTER TABLE `tax_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `whatsapp_clients`
--
ALTER TABLE `whatsapp_clients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `whatsapp_credit_transactions`
--
ALTER TABLE `whatsapp_credit_transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `whatsapp_messages`
--
ALTER TABLE `whatsapp_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `whatsapp_packages`
--
ALTER TABLE `whatsapp_packages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `whatsapp_package_purchases`
--
ALTER TABLE `whatsapp_package_purchases`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admins`
--
ALTER TABLE `admins`
  ADD CONSTRAINT `admins_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);

--
-- Constraints for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  ADD CONSTRAINT `ai_usage_logs_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `ai_usage_logs_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`),
  ADD CONSTRAINT `ai_usage_logs_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);

--
-- Constraints for table `ai_usage_reservations`
--
ALTER TABLE `ai_usage_reservations`
  ADD CONSTRAINT `ai_usage_reservations_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `ai_usage_reservations_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);

--
-- Constraints for table `approved_print_designs`
--
ALTER TABLE `approved_print_designs`
  ADD CONSTRAINT `approved_print_designs_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);

--
-- Constraints for table `blogs`
--
ALTER TABLE `blogs`
  ADD CONSTRAINT `blogs_blog_category_id_foreign` FOREIGN KEY (`blog_category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `business_api_keys`
--
ALTER TABLE `business_api_keys`
  ADD CONSTRAINT `business_api_keys_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `business_api_keys_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `business_products_services`
--
ALTER TABLE `business_products_services`
  ADD CONSTRAINT `business_products_services_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `business_profiles`
--
ALTER TABLE `business_profiles`
  ADD CONSTRAINT `business_profiles_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `business_profiles_industry_id_foreign` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `whatsapp_clients`
--
ALTER TABLE `whatsapp_clients`
  ADD CONSTRAINT `whatsapp_clients_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `whatsapp_credit_transactions`
--
ALTER TABLE `whatsapp_credit_transactions`
  ADD CONSTRAINT `wa_credit_tx_account_fk` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `wa_credit_tx_purchase_fk` FOREIGN KEY (`whatsapp_package_purchase_id`) REFERENCES `whatsapp_package_purchases` (`id`);

--
-- Constraints for table `whatsapp_messages`
--
ALTER TABLE `whatsapp_messages`
  ADD CONSTRAINT `wa_messages_purchase_fk` FOREIGN KEY (`whatsapp_package_purchase_id`) REFERENCES `whatsapp_package_purchases` (`id`);

--
-- Constraints for table `whatsapp_package_purchases`
--
ALTER TABLE `whatsapp_package_purchases`
  ADD CONSTRAINT `wa_purchases_account_fk` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `wa_purchases_item_fk` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`),
  ADD CONSTRAINT `wa_purchases_order_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `wa_purchases_package_fk` FOREIGN KEY (`whatsapp_package_id`) REFERENCES `whatsapp_packages` (`id`),
  ADD CONSTRAINT `wa_purchases_payment_fk` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  ADD CONSTRAINT `wa_purchases_reseller_fk` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
