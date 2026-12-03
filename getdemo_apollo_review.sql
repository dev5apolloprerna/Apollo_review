-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2026 at 04:39 PM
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
-- Database: `getdemo_apollo_review`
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
(1, 'Super Admin', 'admin@example.com', '$2y$12$pEo.xUc3D7r2iaD8eoB9Eui7/UrlCelFotgCDCPU.HCLd35WsFE8q', 1, NULL, NULL, 1, '2026-12-03 07:52:57', '152.59.1.108', NULL, '2026-11-24 10:47:37', '2026-12-03 07:52:57');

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
(1, NULL, NULL, NULL, 'connection_test', 'gpt-4.1-mini', 0, 0, 0.000000, NULL, 'failed', 0, 13934, 'rate_limited', '2026-12-03 08:17:42'),
(2, NULL, NULL, NULL, 'connection_test', 'gpt-4.1-mini', 49, 6, 0.000000, NULL, 'success', 0, 1819, NULL, '2026-12-03 08:30:23'),
(3, NULL, NULL, NULL, 'sample_review', 'gpt-4.1-mini', 738, 145, 0.000000, NULL, 'success', 0, 3889, NULL, '2026-12-03 08:43:09'),
(4, 4, 1, 1, 'review_generation', 'gpt-4.1-mini', 906, 166, 0.000000, NULL, 'success', 0, 3320, NULL, '2026-12-03 08:45:01'),
(5, 4, 2, NULL, 'question_generation', 'gpt-4.1-mini', 643, 329, 0.000000, NULL, 'success', 0, 5843, NULL, '2026-12-03 08:47:40'),
(6, 10, 5, 4, 'review_generation', 'gpt-4.1-mini', 882, 121, 0.000000, NULL, 'success', 0, 3022, NULL, '2026-12-03 10:16:16');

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

--
-- Dumping data for table `ai_usage_reservations`
--

INSERT INTO `ai_usage_reservations` (`id`, `subscription_id`, `feedback_session_id`, `idempotency_key`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 21, '908d89f30cb1354c5d1b6a0aed6bcb3247ec5901aeda41d145d41e74a435f8bd', 'released', '2026-11-30 11:47:50', '2026-11-30 11:47:50'),
(2, 2, 27, '4cfa04a0d5a6e11a22feafe3e2abf993ed24901b71f8f199005cac0cca311c9d', 'released', '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(3, 2, 28, 'a0a84e77e1d1ad4c993d428da7f141c0756738de26f54228c63fb48d549481e0', 'released', '2026-11-30 12:08:41', '2026-11-30 12:08:41'),
(4, 1, 29, '27a3c014857c3308bbd2f6f5942785af399a6ccc9580cddc6cc46b4f537b65d3', 'released', '2026-11-30 13:06:52', '2026-11-30 13:06:52'),
(5, 2, 33, 'f603b5d7cc9dd2686013215fe5442d7f1def07e9e71b254b9f5b8350fec4ff14', 'released', '2026-12-01 12:17:24', '2026-12-01 12:17:24'),
(6, 1, 34, '389aa78bad61c64aef01791a07d9b8cf124c3cbd5e34495644ff832d7b75f729', 'released', '2026-12-02 05:11:24', '2026-12-02 05:11:24'),
(7, 2, 35, '2882c17222b5e4c604f9877e61a55e68f5941decefe04a357abefadc34c406a9', 'released', '2026-12-02 05:12:18', '2026-12-02 05:12:18'),
(8, 1, 37, 'b342432c04f754f6ea3b7f1a80ad3f51ce2a160c8bf287100a22a7f86ed5c591', 'released', '2026-12-02 08:23:15', '2026-12-02 08:23:15'),
(9, 1, 38, 'e1e624bc48261c537687cc9bd477c0cbb43a8863ccea0cbb30359f8461a4775e', 'released', '2026-12-02 08:24:40', '2026-12-02 08:24:40'),
(10, 1, 39, '08b5df9d98d7364c02f667971db9268ae073ab81fbbed43e5abe89a3dc8ddd69', 'released', '2026-12-02 08:25:12', '2026-12-02 08:25:12'),
(11, 2, 41, '182540d71164592d67989066015faf033c076ad6bb947abdc94c0325bbdd29e8', 'released', '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(12, 1, 42, '08924189f1659aa766bc2deb20cce1df45436a5dd7280f50dcd87f705ae570b8', 'released', '2026-12-02 08:38:57', '2026-12-02 08:38:57'),
(13, 1, 43, 'b1f04bede1baa74a5dbcd1a822c820c32640f8c95224416985ffee589de043d9', 'released', '2026-12-02 08:55:22', '2026-12-02 08:55:22'),
(14, 1, 46, '1ad8c489963075ae96f4ea16aff58d314e46222e07771e616d9dbd9c82ec1939', 'consumed', '2026-12-03 08:44:57', '2026-12-03 08:45:01'),
(15, 4, 47, 'd2abaa3cc3b6ad0d7d84a71a9f59f31c945c5b06c58498870bed50a041f10010', 'consumed', '2026-12-03 10:16:13', '2026-12-03 10:16:16');

-- --------------------------------------------------------

--
-- Table structure for table `approved_print_designs`
--

CREATE TABLE `approved_print_designs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `review_campaign_id` bigint(20) UNSIGNED NOT NULL,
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
(1, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '127.0.0.1', '2026-11-24 11:37:54'),
(2, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '127.0.0.1', '2026-11-24 11:39:44'),
(3, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '127.0.0.1', '2026-11-24 11:39:53'),
(4, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '127.0.0.1', '2026-11-24 11:41:38'),
(5, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '127.0.0.1', '2026-11-24 11:41:54'),
(6, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@example.com\"}', NULL, '127.0.0.1', '2026-11-24 11:42:11'),
(7, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '127.0.0.1', '2026-11-24 11:43:07'),
(8, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 09:15:17'),
(9, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 09:15:17'),
(10, 'admin', 1, 'admin.password_changed', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 09:25:42'),
(11, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 10:00:19'),
(12, 'system', NULL, 'Reseller.created', 'reseller', 1, NULL, '{\"id\": 1, \"pan\": \"[redacted]\", \"city\": \"Ahmedabad\", \"email\": \"shahkrunal83@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9824773136\", \"status\": \"pending_approval\", \"address\": \"1, anurag flat,\", \"website\": \"https://www.apolloinfotech.com/\", \"pin_code\": \"380060\", \"created_at\": \"2026-11-27 17:10:57\", \"state_code\": \"24\", \"updated_at\": \"2026-11-27 17:10:57\", \"company_name\": \"Apollo\", \"contact_name\": \"Krunal Shah\", \"business_type\": \"IT company\", \"gst_registered\": \"0\", \"expected_volume\": \"1–5\", \"reason_for_joining\": null}', NULL, '49.36.65.114', '2026-11-27 11:40:57'),
(13, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 11:40:57'),
(14, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 11:41:32'),
(15, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"admin@admin.com\"}', NULL, '49.36.65.114', '2026-11-27 11:42:06'),
(16, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 11:42:14'),
(17, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 11:42:14'),
(18, 'admin', 1, 'Reseller.updated', 'reseller', 1, '{\"code\": null, \"status\": \"pending_approval\", \"approved_at\": null, \"approved_by\": null}', '{\"code\": \"APOL5780\", \"status\": \"active\", \"approved_at\": \"2026-11-27 17:36:46\", \"approved_by\": 1}', NULL, '49.36.65.114', '2026-11-27 12:06:46'),
(19, 'admin', 1, 'reseller.approved', 'reseller', 1, NULL, '{\"code\": \"APOL5780\"}', NULL, '49.36.65.114', '2026-11-27 12:06:46'),
(20, 'admin', 1, 'reseller.status', 'reseller', 1, '{\"status\": \"active\"}', '{\"status\": \"active\"}', 'personal reason', '49.36.65.114', '2026-11-27 12:07:05'),
(21, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '49.36.65.114', '2026-11-27 12:07:41'),
(22, 'reseller', 1, 'reseller.customer_invited', 'business_account', 5, NULL, '{\"reseller_id\": 1}', NULL, '49.36.65.114', '2026-11-27 12:10:08'),
(23, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 07:48:12'),
(24, 'reseller', 1, 'ResellerPayoutProfile.created', 'payout_profile', 1, NULL, '{\"id\": 1, \"ifsc\": \"[redacted]\", \"upi_id\": \"[redacted]\", \"verified\": false, \"bank_name\": \"eyJpdiI6Im9DZHFjT0VSOGt2bXRvYzNlWHR0ZVE9PSIsInZhbHVlIjoiMCtaVlhjMk04MENrWjBqSzhNZE5iQT09IiwibWFjIjoiZThlZGNlNDVlMjZjNzMzMzc5NTFkZGIyYzY0ZjhjNjJhMDI0MzBiODE3ZGE0ZWE5ODI1ODYwMmY5MDc0NDNmMiIsInRhZyI6IiJ9\", \"created_at\": \"2026-11-28 13:25:50\", \"updated_at\": \"2026-11-28 13:25:50\", \"reseller_id\": 1, \"account_holder\": \"eyJpdiI6IlRUYjBHUmxxWHVvRXdvVy9vc0RQWUE9PSIsInZhbHVlIjoiRlNkTnZIaXNtMlRWVlFRQUxMQktiZz09IiwibWFjIjoiM2ZkYzIxOGNmYjYyYTBlNmUxYzg3ZTZhOTVjNGFjNjAxM2IyMTVlNTlmYmQ2YTAxODNkOTAxZDMzMzViNTZkYyIsInRhZyI6IiJ9\", \"account_number\": \"[redacted]\"}', NULL, '49.36.65.78', '2026-11-28 07:55:50'),
(25, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:00:10'),
(26, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:00:10'),
(27, 'admin', 1, 'ResellerPayoutProfile.updated', 'payout_profile', 1, '{\"verified\": false}', '{\"verified\": true}', NULL, '49.36.65.78', '2026-11-28 08:01:39'),
(28, 'admin', 1, 'reseller.payout_profile_verified', 'reseller', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:01:39'),
(29, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:03:31'),
(30, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:03:54'),
(31, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:09:01'),
(32, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:09:01'),
(33, 'admin', 1, 'reseller.customer_transferred', 'business_account', 4, '{\"reseller_id\": null}', '{\"reseller_id\": 1}', 'business', '49.36.65.78', '2026-11-28 08:11:08'),
(34, 'admin', 1, 'entitlement.qr_granted', 'business_account', 4, NULL, '{\"ai\": 5, \"days\": 5}', 'test', '49.36.65.78', '2026-11-28 08:11:33'),
(35, 'admin', 1, 'subscription.complimentary_granted', 'subscription', 1, NULL, '{\"ai\": 5, \"days\": 5}', 'test', '49.36.65.78', '2026-11-28 08:11:58'),
(36, 'admin', 1, 'subscription.extended', 'subscription', 1, '{\"expires_at\": \"2026-12-03T13:41:58+05:30\", \"campaign_id\": 1, \"ai_allowance\": 5}', '{\"type\": \"complimentary\", \"expires_at\": \"2026-12-10T13:41:58+05:30\", \"ai_allowance\": 1005, \"payment_reference\": null}', 'audited', '49.36.65.78', '2026-11-28 08:13:31'),
(37, 'admin', 1, 'subscription.ai_credits_granted', 'subscription', 1, '{\"ai_allowance\": 1005}', '{\"ai_allowance\": 13505}', 'test', '49.36.65.78', '2026-11-28 08:14:30'),
(38, 'admin', 1, 'reseller.customer_transferred', 'business_account', 4, '{\"reseller_id\": 1}', '{\"reseller_id\": 1}', 'audited', '49.36.65.78', '2026-11-28 08:15:56'),
(39, 'admin', 1, 'report.export_requested', 'App\\Models\\ReportExport', 1, NULL, '{\"fy\": \"2026\", \"to\": \"2026-12-28\", \"b2b\": null, \"from\": \"2026-11-28\", \"gstin\": \"24AASCS2460H1ZO\", \"state\": \"24\", \"format\": \"xlsx\", \"report\": \"b2c_sales\", \"customer_id\": \"123456890\", \"reseller_id\": \"1\"}', NULL, '49.36.65.78', '2026-11-28 08:17:40'),
(40, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:18:34'),
(41, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '49.36.65.78', '2026-11-28 08:59:14'),
(42, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.0.253', '2026-11-30 10:40:40'),
(43, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.0.253', '2026-11-30 10:40:40'),
(44, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.0.205', '2026-11-30 11:12:08'),
(45, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.10', '2026-12-01 07:58:31'),
(46, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.10', '2026-12-01 07:58:31'),
(47, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.5.10', '2026-12-01 08:01:53'),
(48, 'system', NULL, 'admin.login_failed', NULL, NULL, NULL, '{\"email\": \"angelrathod96@gmail.com\"}', NULL, '152.59.5.10', '2026-12-01 08:02:04'),
(49, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.3.90', '2026-12-01 08:02:21'),
(50, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.223', '2026-12-01 08:41:27'),
(51, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.223', '2026-12-01 08:41:27'),
(52, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.5.73', '2026-12-01 10:16:12'),
(53, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.3.89', '2026-12-01 10:16:40'),
(54, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.3.89', '2026-12-01 10:16:40'),
(55, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.3.89', '2026-12-01 10:20:02'),
(56, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.5.73', '2026-12-01 10:20:27'),
(57, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.73', '2026-12-01 10:22:44'),
(58, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.73', '2026-12-01 10:22:44'),
(59, 'admin', 1, 'ResellerProductDiscount.created', 'App\\Models\\ResellerProductDiscount', 1, NULL, '{\"id\": 1, \"value\": \"[redacted]\", \"is_active\": true, \"created_at\": \"2026-12-01 15:53:14\", \"product_id\": 1, \"updated_at\": \"2026-12-01 15:53:14\", \"updated_by\": 1, \"reseller_id\": 1, \"product_type\": \"plan\", \"discount_type\": \"percent\", \"applies_to_renewal\": true}', NULL, '152.59.5.73', '2026-12-01 10:23:14'),
(60, 'admin', 1, 'reseller.discounts_updated', 'reseller', 1, '{\"discounts\": []}', '{\"discounts\": [{\"value\": \"20.00\", \"product_id\": 1, \"product_type\": \"plan\", \"discount_type\": \"percent\", \"applies_to_renewal\": true}]}', NULL, '152.59.5.73', '2026-12-01 10:23:14'),
(61, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.5.73', '2026-12-01 10:23:22'),
(62, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.5.73', '2026-12-01 10:23:44'),
(63, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.5.227', '2026-12-01 11:00:48'),
(64, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.5.227', '2026-12-01 11:03:11'),
(65, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.19', '2026-12-01 11:13:59'),
(66, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.5.19', '2026-12-01 11:13:59'),
(67, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.5.19', '2026-12-01 11:15:23'),
(68, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 11:58:07'),
(69, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 11:58:07'),
(70, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 11:59:05'),
(71, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 11:59:51'),
(72, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 12:04:54'),
(73, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 12:04:54'),
(74, 'admin', 1, 'commission.approve', 'App\\Models\\ResellerCommissionTransaction', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 12:09:08'),
(75, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.0.171', '2026-12-01 12:09:35'),
(76, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.2.41', '2026-12-02 09:27:52'),
(77, 'reseller', 1, 'reseller.customer_invited', 'business_account', 7, NULL, '{\"reseller_id\": 1}', NULL, '152.59.2.41', '2026-12-02 09:31:12'),
(78, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.3.171', '2026-12-02 10:34:40'),
(79, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.3.171', '2026-12-02 10:34:40'),
(80, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.3.171', '2026-12-02 10:36:23'),
(81, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.1.108', '2026-12-03 07:52:57'),
(82, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '152.59.1.108', '2026-12-03 07:52:57'),
(83, 'admin', 1, 'Setting.created', 'setting', 55, NULL, '{\"id\": 55, \"key\": \"ai.openai_api_key\", \"group\": \"ai\", \"value\": \"[redacted]\", \"created_at\": \"2026-12-03 13:46:55\", \"updated_at\": \"2026-12-03 13:46:55\", \"is_encrypted\": true, \"is_restricted\": true}', NULL, '152.59.1.108', '2026-12-03 08:16:55'),
(84, 'admin', 1, 'ai.api_key_updated', NULL, NULL, NULL, '{\"key_end\": \"AvwA\"}', NULL, '152.59.1.108', '2026-12-03 08:16:55'),
(85, 'admin', 1, 'Setting.created', 'setting', 56, NULL, '{\"id\": 56, \"key\": \"ai.base_url\", \"group\": \"ai\", \"value\": \"[redacted]\", \"created_at\": \"2026-12-03 13:46:55\", \"updated_at\": \"2026-12-03 13:46:55\"}', NULL, '152.59.1.108', '2026-12-03 08:16:55'),
(86, 'admin', 1, 'Setting.created', 'setting', 57, NULL, '{\"id\": 57, \"key\": \"ai.enabled\", \"group\": \"ai\", \"value\": \"[redacted]\", \"created_at\": \"2026-12-03 13:46:55\", \"updated_at\": \"2026-12-03 13:46:55\"}', NULL, '152.59.1.108', '2026-12-03 08:16:55'),
(87, 'admin', 1, 'Setting.updated', 'setting', 55, '{\"value\": \"[redacted]\"}', '{\"value\": \"[redacted]\"}', NULL, '152.59.1.108', '2026-12-03 08:30:17'),
(88, 'admin', 1, 'ai.api_key_updated', NULL, NULL, NULL, '{\"key_end\": \"AvwA\"}', NULL, '152.59.1.108', '2026-12-03 08:30:17'),
(89, 'admin', 1, 'admin.logout', 'admin', 1, NULL, NULL, NULL, '152.59.1.108', '2026-12-03 08:43:51'),
(90, 'reseller', 1, 'reseller.login', 'reseller_user', 1, NULL, NULL, NULL, '152.59.1.254', '2026-12-03 09:37:10'),
(91, 'reseller', 1, 'reseller.customer_created', 'business_account', 10, NULL, '{\"login\": \"auto_password\", \"reseller_id\": 1}', NULL, '152.59.1.254', '2026-12-03 09:45:40');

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
(1, 'business_account', 4, 0, 'Shree Motors', NULL, 'Shop No. 12, Green Park, Nadiad - 387001', 'Nadiad', 'Gujarat', '24', '387001', 'India', 'dev5.apolloinfotech@gmail.com', '9876543210', 1, '2026-11-30 09:40:56', '2026-11-30 09:40:56');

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
(3, 'apollo', 'active', NULL, 0, 1, NULL, NULL, '2026-11-26 11:49:19', '2026-11-26 11:49:19', NULL),
(4, 'prerna', 'active', '2026-11-28 10:18:24', 0, 1, NULL, NULL, '2026-11-26 12:16:00', '2026-11-26 12:16:00', NULL),
(6, 'Apollo', 'active', NULL, 0, 1, NULL, NULL, '2026-11-30 10:39:35', '2026-11-30 10:39:35', NULL),
(7, 'Royal Glow Beauty Studio', 'active', '2026-12-02 10:15:24', 0, 1, NULL, NULL, '2026-12-02 09:31:12', '2026-12-02 10:15:24', NULL),
(8, 'Test', 'active', NULL, 0, 1, NULL, NULL, '2026-12-02 11:40:38', '2026-12-02 11:40:38', NULL),
(10, 'Prime Auto Care', 'active', '2026-12-03 10:31:18', 0, 1, NULL, NULL, '2026-12-03 09:45:40', '2026-12-03 10:31:18', NULL);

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
(1, 1, 'service', 'General Dental Checkup', NULL, 0, 1, '2026-11-26 12:19:08', '2026-11-30 09:36:46'),
(2, 1, 'service', 'Teeth Cleaning & Scaling', NULL, 1, 1, '2026-11-26 12:19:08', '2026-11-30 09:37:04'),
(3, 2, 'service', 'Car Servicing & Repair', NULL, 1, 1, '2026-11-30 09:26:24', '2026-11-30 09:26:24'),
(4, 2, 'service', 'Tyre & Wheel Care', NULL, 2, 1, '2026-11-30 09:26:29', '2026-11-30 09:26:29'),
(5, 2, 'service', 'Battery Replacement', NULL, 3, 1, '2026-11-30 09:26:35', '2026-11-30 09:26:35'),
(6, 2, 'service', 'AC Service & Repair', NULL, 4, 1, '2026-11-30 09:26:42', '2026-11-30 09:26:42'),
(7, 2, 'service', 'Engine Oil Change', NULL, 5, 1, '2026-11-30 09:26:48', '2026-11-30 09:26:48'),
(8, 2, 'service', 'Brake Inspection & Repair', NULL, 6, 1, '2026-11-30 09:26:54', '2026-11-30 09:26:54'),
(9, 2, 'service', 'Car Washing & Detailing', NULL, 7, 1, '2026-11-30 09:27:00', '2026-11-30 09:27:00'),
(10, 2, 'service', 'Genuine Spare Parts', NULL, 8, 1, '2026-11-30 09:27:06', '2026-11-30 09:27:06'),
(11, 2, 'service', 'Car Accessories', NULL, 9, 1, '2026-11-30 09:27:13', '2026-11-30 09:27:13'),
(12, 2, 'service', 'Bike Servicing', NULL, 10, 1, '2026-11-30 09:27:20', '2026-11-30 09:27:20'),
(13, 1, 'service', 'Teeth Whitening', NULL, 2, 1, '2026-11-30 09:37:16', '2026-11-30 09:37:16'),
(14, 1, 'service', 'Root Canal Treatment', NULL, 3, 1, '2026-11-30 09:37:22', '2026-11-30 09:37:22'),
(15, 1, 'service', 'Dental Filling', NULL, 4, 1, '2026-11-30 09:37:29', '2026-11-30 09:37:29'),
(16, 1, 'service', 'Tooth Extraction', NULL, 5, 1, '2026-11-30 09:37:33', '2026-11-30 09:37:33'),
(17, 1, 'service', 'Dental Implants', NULL, 6, 1, '2026-11-30 09:37:38', '2026-11-30 09:37:38'),
(18, 1, 'service', 'Braces & Orthodontic Treatment', NULL, 7, 1, '2026-11-30 09:37:42', '2026-11-30 09:37:42'),
(19, 1, 'service', 'Dentures', NULL, 8, 1, '2026-11-30 09:37:46', '2026-11-30 09:37:46'),
(20, 1, 'service', 'Dental Crowns & Bridges', NULL, 9, 1, '2026-11-30 09:37:52', '2026-11-30 09:37:52'),
(21, 1, 'service', 'Kids Dental Care', NULL, 10, 1, '2026-11-30 09:38:00', '2026-11-30 09:38:00'),
(22, 1, 'service', 'Gum Disease Treatment', NULL, 11, 1, '2026-11-30 09:38:09', '2026-11-30 09:38:09'),
(25, 3, 'service', 'Hair Styling', NULL, 0, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(26, 3, 'service', 'Bridal Makeup', NULL, 1, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(27, 3, 'service', 'Facial & Cleanup', NULL, 2, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(28, 3, 'service', 'Hair Spa', NULL, 3, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(29, 3, 'service', 'Manicure & Pedicure', NULL, 4, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(30, 3, 'service', 'Skin Care Treatments', NULL, 5, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(31, 3, 'service', 'Waxing', NULL, 6, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(32, 3, 'service', 'Party Makeup', NULL, 7, 1, '2026-12-02 09:57:59', '2026-12-02 09:57:59'),
(34, 5, 'service', 'Car Repair', NULL, 0, 1, '2026-12-03 10:15:48', '2026-12-03 10:15:48'),
(35, 5, 'service', 'Car Servicing', NULL, 1, 1, '2026-12-03 10:15:48', '2026-12-03 10:15:48'),
(36, 5, 'service', 'Oil Change', NULL, 2, 1, '2026-12-03 10:15:48', '2026-12-03 10:15:48'),
(37, 5, 'service', 'Wheel Alignment', NULL, 3, 1, '2026-12-03 10:15:48', '2026-12-03 10:15:48'),
(38, 5, 'service', 'Washing', NULL, 4, 1, '2026-12-03 10:15:48', '2026-12-03 10:15:48');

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
(1, 4, 2, 'Dental Clinic', 'Smile Care Dental Clinic', 'smile-care-dental-clinic', 'Dentist', 'Smile Care Dental Clinic is your trusted dental care center in Nadiad. We provide comprehensive dental treatments, preventive care, cosmetic dentistry, and advanced oral healthcare services. Our experienced dental professionals focus on patient comfort, hygiene, and quality treatment. From routine dental checkups to advanced dental procedures, we are committed to giving you a healthy and beautiful smile.', 'smile-care-dental-clinic/logo/logo-20261203162014-eho6vf.jpg', 'Shop No. 5, Green Park Complex, Nadiad - 387001', 'Nadiad', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '9876543211', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-11-26 12:19:08', '2026-12-03 10:50:14', NULL),
(2, 4, 8, 'Automobile', 'Shree Motors', 'shree-motors', 'Car & Bike Service', 'Shree Motors is your trusted automobile service center in Nadiad. We provide professional car and bike servicing, vehicle repairs, genuine spare parts, and multi-brand automobile maintenance. Our experienced technicians ensure quality service, affordable pricing, and complete customer satisfaction. Visit us for reliable automotive solutions and keep your vehicle running smoothly.', 'logos/xZpi87qhzsjpjfzfdZ61kVUSwtPAvlmYO3CwkAgp.png', 'Shop No. 12, Green Park, Nadiad - 387001', 'Nadiad', 'Gujarat', 'India', 'https://www.apolloinfotech.com', '9876543210', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-11-30 09:17:52', '2026-11-30 09:48:37', NULL),
(3, 7, 14, 'Beauty & Personal Care', 'Royal Glow Beauty Studio', 'royal-glow-beauty-studio', NULL, 'Royal Glow Beauty Studio is a premium beauty and wellness salon in Vadodara. Owned by Priya Shah, we offer professional hair styling, skincare, facials, bridal makeup, manicure, pedicure, and beauty treatments. Our goal is to provide personalized beauty services in a comfortable and welcoming environment.', 'royal-glow-beauty-studio/logo/logo-20261203162131-l8kuxt.png', 'Shop No. 8, Sunrise Complex', 'Vadodara', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '09987654321', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-12-02 09:57:08', '2026-12-03 10:51:31', NULL),
(4, 8, NULL, 'Test', 'Test', 'test', 'test', 'test', NULL, 'test', 'tets', 'Gujarat', 'India', 'https://test.com', 'test', 'en', NULL, 1, '2026-12-02 11:49:35', '2026-12-02 11:49:35', NULL),
(5, 10, NULL, 'Automobile', 'Prime Auto Care', 'prime-auto-care', NULL, NULL, 'prime-auto-care/logo/logo-20261203160601-fyvo6o.jpg', '101, Auto Plaza, Anand Road', 'Nadiad', 'Gujarat', 'India', 'https://www.apolloinfotech.com/', '90000 10002', 'en', 'https://g.page/r/CbbuesPWArGiEAI/review', 1, '2026-12-03 10:10:51', '2026-12-03 10:36:01', NULL);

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
('apollo_review_cache_0092f1cb90512cb6c8f36a6841cbcbdd', 'i:7;', 1796044042),
('apollo_review_cache_0092f1cb90512cb6c8f36a6841cbcbdd:timer', 'i:1796044042;', 1796044042),
('apollo_review_cache_01026fd292431e7aee5cb10b4ce1ad4e', 'i:1;', 1796211280),
('apollo_review_cache_01026fd292431e7aee5cb10b4ce1ad4e:timer', 'i:1796211280;', 1796211280),
('apollo_review_cache_011e90a6b154e17fcc97ce1b9076c9f9', 'i:1;', 1796112183),
('apollo_review_cache_011e90a6b154e17fcc97ce1b9076c9f9:timer', 'i:1796112183;', 1796112183),
('apollo_review_cache_047fa6597de816eaa6a833952d6b0e68', 'i:1;', 1795779793),
('apollo_review_cache_05955619b628f0293fa5bf55f6d7f5b3', 'i:1;', 1796293919),
('apollo_review_cache_05955619b628f0293fa5bf55f6d7f5b3:timer', 'i:1796293919;', 1796293919),
('apollo_review_cache_059c08fa8dfdc3caca1dbbf5de35cfd7', 'i:1;', 1795779752),
('apollo_review_cache_0ade7c2cf97f75d009975f4d720d1fa6c19f4897', 'i:1;', 1796294477),
('apollo_review_cache_0ade7c2cf97f75d009975f4d720d1fa6c19f4897:timer', 'i:1796294477;', 1796294477),
('apollo_review_cache_0beac80605e8518c9a86d5ff080c53bf', 'i:1;', 1796127504),
('apollo_review_cache_0beac80605e8518c9a86d5ff080c53bf:timer', 'i:1796127504;', 1796127504),
('apollo_review_cache_0da177dd0925069494f16cab78b50fd0', 'i:1;', 1796120684),
('apollo_review_cache_0da177dd0925069494f16cab78b50fd0:timer', 'i:1796120684;', 1796120684),
('apollo_review_cache_0edd5077ebd2c07c83ed85b430ebf342', 'i:1;', 1796199611),
('apollo_review_cache_0edd5077ebd2c07c83ed85b430ebf342:timer', 'i:1796199611;', 1796199611),
('apollo_review_cache_129bae28127f7bd2d1e650fb7e21dcbc', 'i:1;', 1796044072),
('apollo_review_cache_129bae28127f7bd2d1e650fb7e21dcbc:timer', 'i:1796044072;', 1796044072),
('apollo_review_cache_138deaa3463864006da94353015596fc', 'i:1;', 1796026042),
('apollo_review_cache_148f2cd1db34d707671798838faa9d6d', 'i:1;', 1796126451),
('apollo_review_cache_148f2cd1db34d707671798838faa9d6d:timer', 'i:1796126451;', 1796126451),
('apollo_review_cache_19df1164defc963ab4ad3eb55dedb5d6', 'i:1;', 1796206583),
('apollo_review_cache_19df1164defc963ab4ad3eb55dedb5d6:timer', 'i:1796206583;', 1796206583),
('apollo_review_cache_1a7a02563ab4a57aea8dc97caa1880c6', 'i:1;', 1796037407),
('apollo_review_cache_1a7a02563ab4a57aea8dc97caa1880c6:timer', 'i:1796037407;', 1796037407),
('apollo_review_cache_1b6453892473a467d07372d45eb05abc2031647a', 'i:1;', 1796288254),
('apollo_review_cache_1b6453892473a467d07372d45eb05abc2031647a:timer', 'i:1796288254;', 1796288254),
('apollo_review_cache_1b7abbcd38fbd44f204e5dbee7a60023', 'i:1;', 1796212165),
('apollo_review_cache_1b7abbcd38fbd44f204e5dbee7a60023:timer', 'i:1796212165;', 1796212165),
('apollo_review_cache_1ecb41e77483ad5711a959439dda15a0', 'i:1;', 1796040581),
('apollo_review_cache_1ecb41e77483ad5711a959439dda15a0:timer', 'i:1796040581;', 1796040581),
('apollo_review_cache_1ede3c1f0669db1813f647039bb58100', 'i:1;', 1795853401),
('apollo_review_cache_20e47a8997b0ff479a307a3a52ebaffb', 'i:3;', 1796035074),
('apollo_review_cache_20e47a8997b0ff479a307a3a52ebaffb:timer', 'i:1796035074;', 1796035074),
('apollo_review_cache_218244f85308d73aa56e5196fea52982', 'i:1;', 1795779786),
('apollo_review_cache_241a6ff5b9da769ce28790868ea67ad535c9f489', 'i:1;', 1795686206),
('apollo_review_cache_24b51f3080f76306d0f64dc43d41036a', 'i:3;', 1796042870),
('apollo_review_cache_24b51f3080f76306d0f64dc43d41036a:timer', 'i:1796042870;', 1796042870),
('apollo_review_cache_27ad38865b3864e68c2758f026a4416a', 'i:1;', 1796201782),
('apollo_review_cache_27ad38865b3864e68c2758f026a4416a:timer', 'i:1796201782;', 1796201782),
('apollo_review_cache_2937cc2840a2ef09c9fb81b82d887c70', 'i:1;', 1796211652),
('apollo_review_cache_2937cc2840a2ef09c9fb81b82d887c70:timer', 'i:1796211652;', 1796211652),
('apollo_review_cache_2cf012262c3b6212404a5ea0385a3d62', 'i:1;', 1796111971),
('apollo_review_cache_2cf012262c3b6212404a5ea0385a3d62:timer', 'i:1796111971;', 1796111971),
('apollo_review_cache_317fb61ac2cbf9d9d23a49f8ee3fa64e', 'i:7;', 1796201770),
('apollo_review_cache_317fb61ac2cbf9d9d23a49f8ee3fa64e:timer', 'i:1796201770;', 1796201770),
('apollo_review_cache_32ff7c27bf3caf0e61240d16949f465a', 'i:1;', 1796223215),
('apollo_review_cache_32ff7c27bf3caf0e61240d16949f465a:timer', 'i:1796223215;', 1796223215),
('apollo_review_cache_33f8daa3cb3cb71df7478d2fb353f295', 'i:1;', 1796123050),
('apollo_review_cache_33f8daa3cb3cb71df7478d2fb353f295:timer', 'i:1796123050;', 1796123050),
('apollo_review_cache_343a31f03c91206339c583f4d9c2304c', 'i:1;', 1796295185),
('apollo_review_cache_343a31f03c91206339c583f4d9c2304c:timer', 'i:1796295185;', 1796295185),
('apollo_review_cache_356a192b7913b04c54574d18c28d46e6395428ab', 'i:5;', 1796294578),
('apollo_review_cache_356a192b7913b04c54574d18c28d46e6395428ab:timer', 'i:1796294578;', 1796294578),
('apollo_review_cache_381fd04e440c1bcd807a535fd9517b7d', 'i:1;', 1796123699),
('apollo_review_cache_381fd04e440c1bcd807a535fd9517b7d:timer', 'i:1796123699;', 1796123699),
('apollo_review_cache_3af03bcffee73c95a028a55703ec22a9', 'i:1;', 1796206650),
('apollo_review_cache_3af03bcffee73c95a028a55703ec22a9:timer', 'i:1796206650;', 1796206650),
('apollo_review_cache_3b4e4b70b0c880d05a30eb10010bd053', 'i:1;', 1796037226),
('apollo_review_cache_3b4e4b70b0c880d05a30eb10010bd053:timer', 'i:1796037226;', 1796037226),
('apollo_review_cache_3f472b5201dd4f15f65d1de34ffdd5f9', 'i:1;', 1796206667),
('apollo_review_cache_3f472b5201dd4f15f65d1de34ffdd5f9:timer', 'i:1796206667;', 1796206667),
('apollo_review_cache_4273d0c28326daa24b38c15f5bfb436e', 'i:1;', 1796287977),
('apollo_review_cache_4273d0c28326daa24b38c15f5bfb436e:timer', 'i:1796287977;', 1796287977),
('apollo_review_cache_427d286901dbc6bfd36e982d5d707edc', 'i:1;', 1796205322),
('apollo_review_cache_427d286901dbc6bfd36e982d5d707edc:timer', 'i:1796205322;', 1796205322),
('apollo_review_cache_45903308daeca2a6c9b887827fedabae', 'i:1;', 1796037509),
('apollo_review_cache_45903308daeca2a6c9b887827fedabae:timer', 'i:1796037509;', 1796037509),
('apollo_review_cache_477904476abd0252ac143104764ee3a4', 'i:1;', 1796035262),
('apollo_review_cache_477904476abd0252ac143104764ee3a4:timer', 'i:1796035262;', 1796035262),
('apollo_review_cache_4ea2dd3cdb5cb29eb2b6f7f113983bfa', 'i:1;', 1796215238),
('apollo_review_cache_4ea2dd3cdb5cb29eb2b6f7f113983bfa:timer', 'i:1796215238;', 1796215238),
('apollo_review_cache_4eaa6e91c36cd840eb1a229313cb8f58', 'i:1;', 1796120623),
('apollo_review_cache_4eaa6e91c36cd840eb1a229313cb8f58:timer', 'i:1796120623;', 1796120623),
('apollo_review_cache_56e69eb2d0551fc7ae54814833cb00ec', 'i:1;', 1796120684),
('apollo_review_cache_56e69eb2d0551fc7ae54814833cb00ec:timer', 'i:1796120684;', 1796120684),
('apollo_review_cache_57cec6b4de711da00b518feff4ffbf6a', 'i:1;', 1796295347),
('apollo_review_cache_57cec6b4de711da00b518feff4ffbf6a:timer', 'i:1796295347;', 1796295347),
('apollo_review_cache_599769619fc1d5690ec52341b1a04c12', 'i:5;', 1795696950),
('apollo_review_cache_5d3d91aa88876a391dd41a4922d47e6a', 'i:1;', 1796199611),
('apollo_review_cache_5d3d91aa88876a391dd41a4922d47e6a:timer', 'i:1796199611;', 1796199611),
('apollo_review_cache_684e16acca93d5184c0bbd4f5c181498', 'i:1;', 1796132528),
('apollo_review_cache_684e16acca93d5184c0bbd4f5c181498:timer', 'i:1796132528;', 1796132528),
('apollo_review_cache_6d2acdb43b8e5884df08fc326870e7a3', 'i:1;', 1796124163),
('apollo_review_cache_6d2acdb43b8e5884df08fc326870e7a3:timer', 'i:1796124163;', 1796124163),
('apollo_review_cache_6dba3b5fbcddb040911dcc205e52d640', 'i:8;', 1796287546),
('apollo_review_cache_6dba3b5fbcddb040911dcc205e52d640:timer', 'i:1796287546;', 1796287546),
('apollo_review_cache_6ec3bf851e104ed253f54b66c2b69d2f', 'i:1;', 1796035262),
('apollo_review_cache_6ec3bf851e104ed253f54b66c2b69d2f:timer', 'i:1796035262;', 1796035262),
('apollo_review_cache_6f7cf182907152124e109dabe8da70ed', 'i:5;', 1796203395),
('apollo_review_cache_6f7cf182907152124e109dabe8da70ed:timer', 'i:1796203395;', 1796203395),
('apollo_review_cache_70abdb08c8dde14c9aac39847d6a254d', 'i:1;', 1796291097),
('apollo_review_cache_70abdb08c8dde14c9aac39847d6a254d:timer', 'i:1796291097;', 1796291097),
('apollo_review_cache_727cb7c658c36632c5d79139f3e22a77', 'i:1;', 1795765640),
('apollo_review_cache_73731615cad10edbc89c359e416416b9', 'i:1;', 1796037226),
('apollo_review_cache_73731615cad10edbc89c359e416416b9:timer', 'i:1796037226;', 1796037226),
('apollo_review_cache_737edcce481c3b7787296d451ac4c2d0', 'i:1;', 1796206583),
('apollo_review_cache_737edcce481c3b7787296d451ac4c2d0:timer', 'i:1796206583;', 1796206583),
('apollo_review_cache_73f347c330796d8ef12e31f92dd567e8', 'i:1;', 1796123050),
('apollo_review_cache_73f347c330796d8ef12e31f92dd567e8:timer', 'i:1796123050;', 1796123050),
('apollo_review_cache_7e21f1edb4c8d7cda520e41b53b2c27b', 'i:2;', 1796188344),
('apollo_review_cache_7e21f1edb4c8d7cda520e41b53b2c27b:timer', 'i:1796188344;', 1796188344),
('apollo_review_cache_7e98fe3b368a74c33d834cf7116d3005', 'i:1;', 1796131044),
('apollo_review_cache_7e98fe3b368a74c33d834cf7116d3005:timer', 'i:1796131044;', 1796131044),
('apollo_review_cache_82a34f69aeb3e679c9e5d4a8b03a69c3', 'i:2;', 1796129887),
('apollo_review_cache_82a34f69aeb3e679c9e5d4a8b03a69c3:timer', 'i:1796129887;', 1796129887),
('apollo_review_cache_850ebe95632a4ba1920b080eb23303cd', 'i:1;', 1796123799),
('apollo_review_cache_850ebe95632a4ba1920b080eb23303cd:timer', 'i:1796123799;', 1796123799),
('apollo_review_cache_8983cd0bc452b165bc265d97662ab339', 'i:1;', 1796215238),
('apollo_review_cache_8983cd0bc452b165bc265d97662ab339:timer', 'i:1796215238;', 1796215238),
('apollo_review_cache_8d556235eb26a83f5b8d10cabc466d55', 'i:3;', 1796032464),
('apollo_review_cache_902ba3cda1883801594b6e1b452790cc53948fda', 'i:1;', 1796207073),
('apollo_review_cache_902ba3cda1883801594b6e1b452790cc53948fda:timer', 'i:1796207073;', 1796207073),
('apollo_review_cache_919b4dfc905998441cbf2c2c653be0c6', 'i:1;', 1796207740),
('apollo_review_cache_919b4dfc905998441cbf2c2c653be0c6:timer', 'i:1796207740;', 1796207740),
('apollo_review_cache_95fba2d66688214557813f58bcf46587', 'i:1;', 1795779752),
('apollo_review_cache_988ab8d91e666762cc55666be7be212e', 'i:4;', 1796200794),
('apollo_review_cache_988ab8d91e666762cc55666be7be212e:timer', 'i:1796200794;', 1796200794),
('apollo_review_cache_994ecb9b8bbf6b5f2869d22e70bcc89b', 'i:1;', 1796111197),
('apollo_review_cache_994ecb9b8bbf6b5f2869d22e70bcc89b:timer', 'i:1796111197;', 1796111197),
('apollo_review_cache_9950722e2c34332c098398861bf7b367', 'i:1;', 1796038840),
('apollo_review_cache_9950722e2c34332c098398861bf7b367:timer', 'i:1796038840;', 1796038840),
('apollo_review_cache_9e8453e369c7d1572642991746695dab', 'i:2;', 1796038745),
('apollo_review_cache_9e8453e369c7d1572642991746695dab:timer', 'i:1796038745;', 1796038745),
('apollo_review_cache_a1b0d2b27ff450534bc95a8bee6a8823', 'i:1;', 1796054136),
('apollo_review_cache_a1b0d2b27ff450534bc95a8bee6a8823:timer', 'i:1796054136;', 1796054136),
('apollo_review_cache_a459bb7c73ab14d2345ded1a654aa685', 'i:1;', 1796206650),
('apollo_review_cache_a459bb7c73ab14d2345ded1a654aa685:timer', 'i:1796206650;', 1796206650),
('apollo_review_cache_a6dfa78f673e7e8800bec8964dcabf0f', 'i:1;', 1796295185),
('apollo_review_cache_a6dfa78f673e7e8800bec8964dcabf0f:timer', 'i:1796295185;', 1796295185),
('apollo_review_cache_a8749c70b11849577996f28e24424dba', 'i:3;', 1796223390),
('apollo_review_cache_a8749c70b11849577996f28e24424dba:timer', 'i:1796223390;', 1796223390),
('apollo_review_cache_a8ab70a93d200210eb1f40300dda7ccd', 'i:1;', 1795783257),
('apollo_review_cache_apollo.settings', 'a:57:{s:13:\"trial.enabled\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:10:\"trial.days\";a:2:{s:1:\"v\";i:7;s:3:\"enc\";b:0;}s:20:\"trial.ai_generations\";a:2:{s:1:\"v\";i:5;s:3:\"enc\";b:0;}s:23:\"trial.business_profiles\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:31:\"trial.regenerations_per_session\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:24:\"trial.notify_days_before\";a:2:{s:1:\"v\";i:2;s:3:\"enc\";b:0;}s:25:\"trial.notify_ai_remaining\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:23:\"subscription.grace_days\";a:2:{s:1:\"v\";i:3;s:3:\"enc\";b:0;}s:26:\"subscription.reminder_days\";a:2:{s:1:\"v\";a:3:{i:0;i:7;i:1;i:3;i:2;i:1;}s:3:\"enc\";b:0;}s:30:\"subscription.auto_renew_cycles\";a:2:{s:1:\"v\";i:10;s:3:\"enc\";b:0;}s:34:\"commerce.intro_renews_as_plan_code\";a:2:{s:1:\"v\";s:6:\"annual\";s:3:\"enc\";b:0;}s:15:\"commerce.combos\";a:2:{s:1:\"v\";a:2:{i:0;a:6:{s:4:\"code\";s:12:\"ANNUAL_STAND\";s:4:\"name\";s:48:\"Annual subscription + Premium Acrylic Desk Stand\";s:5:\"price\";i:179900;s:6:\"active\";b:1;s:9:\"plan_code\";s:6:\"annual\";s:12:\"product_slug\";s:26:\"premium-acrylic-desk-stand\";}i:1;a:6:{s:4:\"code\";s:11:\"INTRO_STAND\";s:4:\"name\";s:48:\"Introductory annual + Premium Acrylic Desk Stand\";s:5:\"price\";i:129900;s:6:\"active\";b:1;s:9:\"plan_code\";s:12:\"intro_annual\";s:12:\"product_slug\";s:26:\"premium-acrylic-desk-stand\";}}s:3:\"enc\";b:0;}s:21:\"reseller.auto_approve\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:29:\"reseller.referral_cookie_days\";a:2:{s:1:\"v\";i:30;s:3:\"enc\";b:0;}s:27:\"reseller.attribution_months\";a:2:{s:1:\"v\";i:0;s:3:\"enc\";b:0;}s:29:\"reseller.commission_hold_days\";a:2:{s:1:\"v\";i:15;s:3:\"enc\";b:0;}s:33:\"reseller.auto_approve_commissions\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:19:\"reseller.min_payout\";a:2:{s:1:\"v\";i:50000;s:3:\"enc\";b:0;}s:36:\"reseller.commission_on_wallet_orders\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:26:\"reseller.invite_valid_days\";a:2:{s:1:\"v\";i:7;s:3:\"enc\";b:0;}s:26:\"reseller.show_public_rates\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:28:\"reseller.commission_gst_rate\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:17:\"reseller.tds_rate\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:22:\"reseller.tds_threshold\";a:2:{s:1:\"v\";i:0;s:3:\"enc\";b:0;}s:16:\"wallet.min_topup\";a:2:{s:1:\"v\";i:100000;s:3:\"enc\";b:0;}s:16:\"wallet.max_topup\";a:2:{s:1:\"v\";i:50000000;s:3:\"enc\";b:0;}s:24:\"wallet.low_balance_alert\";a:2:{s:1:\"v\";i:200000;s:3:\"enc\";b:0;}s:30:\"tax.shipping_follows_principal\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:18:\"gst.b2cl_threshold\";a:2:{s:1:\"v\";i:10000000;s:3:\"enc\";b:0;}s:30:\"finance.ai_cost_per_generation\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:39:\"finance.support_cost_per_customer_month\";a:2:{s:1:\"v\";i:1500;s:3:\"enc\";b:0;}s:25:\"finance.fixed_infra_month\";a:2:{s:1:\"v\";i:500000;s:3:\"enc\";b:0;}s:27:\"finance.gateway_fee_percent\";a:2:{s:1:\"v\";s:1:\"2\";s:3:\"enc\";b:0;}s:31:\"finance.gateway_fee_gst_percent\";a:2:{s:1:\"v\";s:2:\"18\";s:3:\"enc\";b:0;}s:17:\"admin.require_2fa\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:34:\"retention.incomplete_feedback_days\";a:2:{s:1:\"v\";i:30;s:3:\"enc\";b:0;}s:8:\"ai.model\";a:2:{s:1:\"v\";s:12:\"gpt-4.1-mini\";s:3:\"enc\";b:0;}s:18:\"ai.timeout_seconds\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:14:\"ai.retry_limit\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:20:\"ai.max_output_tokens\";a:2:{s:1:\"v\";i:800;s:3:\"enc\";b:0;}s:20:\"ai.max_comment_chars\";a:2:{s:1:\"v\";i:600;s:3:\"enc\";b:0;}s:16:\"ai.review_length\";a:2:{s:1:\"v\";s:6:\"medium\";s:3:\"enc\";b:0;}s:28:\"ai.regenerations_per_session\";a:2:{s:1:\"v\";i:2;s:3:\"enc\";b:0;}s:33:\"ai.question_generations_per_month\";a:2:{s:1:\"v\";i:10;s:3:\"enc\";b:0;}s:21:\"ai.monthly_budget_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:18:\"ai.daily_alert_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:20:\"ai.monthly_alert_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:34:\"abuse.max_sessions_per_ip_per_hour\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:27:\"questionnaire.min_questions\";a:2:{s:1:\"v\";i:3;s:3:\"enc\";b:0;}s:27:\"questionnaire.max_questions\";a:2:{s:1:\"v\";i:8;s:3:\"enc\";b:0;}s:31:\"questionnaire.default_questions\";a:2:{s:1:\"v\";i:5;s:3:\"enc\";b:0;}s:28:\"questionnaire.max_text_chars\";a:2:{s:1:\"v\";i:500;s:3:\"enc\";b:0;}s:24:\"profiles.max_per_account\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:36:\"questionnaire.max_followup_questions\";a:2:{s:1:\"v\";i:6;s:3:\"enc\";b:0;}s:17:\"ai.openai_api_key\";a:2:{s:1:\"v\";s:484:\"eyJpdiI6Im92L200Sm9kVUNUOFFlRmp3R0VzZ3c9PSIsInZhbHVlIjoiVzNsNUF2VTd0aE81TDJTSndYcU4yRndaK3JIelZRTzFZL05HSW5HUUdzL2Y2b2VuWjJTdXlBUjJJK3VPdzUvb3ZYaEdCUml4MmplWmpMWUhNOGJ0ay81MFZaM0hMNUR4ZFF3ZjNqUFQ3QnIwRUJqaWFVWGFQbERYUWV1TG9kQXFSbzgwdmk4QVRFNVFpTy9BN28zQ1BIRnZRM3FuVHZ5d2xJdWhrWHZZaW5tVSswQUdWMXZoajN2bi94UTBHVDRSOGxJL0NWYS82b24zbkl6b1JNQ2w5SHVrTXpIa0pKWFNuRkJzd3k1RHZGdz0iLCJtYWMiOiI2ZGViYzIyN2FiMGU1YjE4ZWNjMzUzNzliMTlkODA4MWZhMDkwZjNkNDFiNTI4MDk2MWI1OGU4NDg0YTdhZTAxIiwidGFnIjoiIn0=\";s:3:\"enc\";b:1;}s:11:\"ai.base_url\";a:2:{s:1:\"v\";s:0:\"\";s:3:\"enc\";b:0;}s:10:\"ai.enabled\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}}', 2111646617),
('apollo_review_cache_b01d196564d32fb28a815c8c6517e9ea', 'i:1;', 1795856414),
('apollo_review_cache_b3735048579702ca694a94da9e0dcb38', 'i:1;', 1796111197),
('apollo_review_cache_b3735048579702ca694a94da9e0dcb38:timer', 'i:1796111197;', 1796111197),
('apollo_review_cache_b48e72a6aae05baba1be4067f140ea8e', 'i:1;', 1796200797),
('apollo_review_cache_b48e72a6aae05baba1be4067f140ea8e:timer', 'i:1796200797;', 1796200797),
('apollo_review_cache_b596851ad12047b351a33016f3cd116d', 'i:1;', 1795857850),
('apollo_review_cache_b628238410f463c63ad6d2643ac4806b', 'i:1;', 1796293033),
('apollo_review_cache_b628238410f463c63ad6d2643ac4806b:timer', 'i:1796293033;', 1796293033),
('apollo_review_cache_b7608c8bfd05bff7495cd8874acad7d1', 'i:1;', 1796035497),
('apollo_review_cache_b7608c8bfd05bff7495cd8874acad7d1:timer', 'i:1796035497;', 1796035497),
('apollo_review_cache_b76c2f5f1448e75a6d4b68782ba7698e', 'i:1;', 1796127051),
('apollo_review_cache_b76c2f5f1448e75a6d4b68782ba7698e:timer', 'i:1796127051;', 1796127051),
('apollo_review_cache_b95cd370efcdece21569bbc0a6e262f3', 'i:4;', 1795526693),
('apollo_review_cache_bb5b0178b5665e1bebd80e552f5506e6', 'i:1;', 1796122939),
('apollo_review_cache_bb5b0178b5665e1bebd80e552f5506e6:timer', 'i:1796122939;', 1796122939),
('apollo_review_cache_bb6a7d3e78bcbbee086af0632a31c694', 'i:1;', 1796203732),
('apollo_review_cache_bb6a7d3e78bcbbee086af0632a31c694:timer', 'i:1796203732;', 1796203732),
('apollo_review_cache_c30734a4b11631f4e6b3d8db60d7d856', 'i:1;', 1796112200),
('apollo_review_cache_c30734a4b11631f4e6b3d8db60d7d856:timer', 'i:1796112200;', 1796112200),
('apollo_review_cache_c345bf46f0b778a195de5a70971b89a3', 'i:1;', 1795783257),
('apollo_review_cache_c351868fe61564cd7d3f9a6da9a0edfe', 'i:1;', 1796035300),
('apollo_review_cache_c351868fe61564cd7d3f9a6da9a0edfe:timer', 'i:1796035300;', 1796035300),
('apollo_review_cache_c35e70ee7248d1af553ffd0bb9c5e61e', 'i:1;', 1796295200),
('apollo_review_cache_c35e70ee7248d1af553ffd0bb9c5e61e:timer', 'i:1796295200;', 1796295200),
('apollo_review_cache_c46b80ebbadf47c3cbb62107337480dc', 'i:1;', 1796126753),
('apollo_review_cache_c46b80ebbadf47c3cbb62107337480dc:timer', 'i:1796126753;', 1796126753),
('apollo_review_cache_c49ae9a6be2d3c3af48f1e0ba3b7eaa9', 'i:1;', 1796120259),
('apollo_review_cache_c49ae9a6be2d3c3af48f1e0ba3b7eaa9:timer', 'i:1796120259;', 1796120259),
('apollo_review_cache_c8d767437b7e5d5782379061fe74c237', 'i:2;', 1796115511),
('apollo_review_cache_c8d767437b7e5d5782379061fe74c237:timer', 'i:1796115511;', 1796115511),
('apollo_review_cache_c9626ad6e3ad30d1eb17832717d96d47', 'i:1;', 1796203732),
('apollo_review_cache_c9626ad6e3ad30d1eb17832717d96d47:timer', 'i:1796203732;', 1796203732),
('apollo_review_cache_cc55b4035225d03f0f0c2cf1f569c070', 'i:1;', 1796287557),
('apollo_review_cache_cc55b4035225d03f0f0c2cf1f569c070:timer', 'i:1796287557;', 1796287557),
('apollo_review_cache_cd8cd90c3332e6e1382201850aa5837b', 'i:1;', 1796223215),
('apollo_review_cache_cd8cd90c3332e6e1382201850aa5837b:timer', 'i:1796223215;', 1796223215),
('apollo_review_cache_ce49b79d3932a5de31ee030dbf817026', 'i:1;', 1796026988),
('apollo_review_cache_ce8fb8c3f16e5a40ce6866d61eb5d0b3', 'i:1;', 1796038745),
('apollo_review_cache_ce8fb8c3f16e5a40ce6866d61eb5d0b3:timer', 'i:1796038745;', 1796038745),
('apollo_review_cache_cf596f2736d345c900eceff7382e91d6', 'i:1;', 1796118087),
('apollo_review_cache_cf596f2736d345c900eceff7382e91d6:timer', 'i:1796118087;', 1796118087),
('apollo_review_cache_d172ea7e0b613abc89046dec51d1c4a1', 'i:1;', 1796290690),
('apollo_review_cache_d172ea7e0b613abc89046dec51d1c4a1:timer', 'i:1796290690;', 1796290690),
('apollo_review_cache_d7ae147676d4c7326c23679385348caa', 'i:1;', 1796038775),
('apollo_review_cache_d7ae147676d4c7326c23679385348caa:timer', 'i:1796038775;', 1796038775),
('apollo_review_cache_d86762d1b81b31289c1e4d0a536495f7', 'i:1;', 1796287521),
('apollo_review_cache_d86762d1b81b31289c1e4d0a536495f7:timer', 'i:1796287521;', 1796287521),
('apollo_review_cache_d98a65948264403d87c9d6a26cef7713', 'i:2;', 1795856409),
('apollo_review_cache_da3d67e24a16a845b9ed6722acdb1a13', 'i:1;', 1796114547),
('apollo_review_cache_da3d67e24a16a845b9ed6722acdb1a13:timer', 'i:1796114547;', 1796114547),
('apollo_review_cache_dbd23cdaa4b598f87320b8cf518fd26a', 'i:2;', 1795783326),
('apollo_review_cache_dc40bb5e0b988240a2bd8dd1626713a5', 'i:1;', 1796127051),
('apollo_review_cache_dc40bb5e0b988240a2bd8dd1626713a5:timer', 'i:1796127051;', 1796127051),
('apollo_review_cache_e11adfbbddba915b5141d2d8c79cfa1f', 'i:1;', 1796047612),
('apollo_review_cache_e11adfbbddba915b5141d2d8c79cfa1f:timer', 'i:1796047612;', 1796047612),
('apollo_review_cache_e22db9408d52ac893c673260d5b1fa13', 'i:1;', 1795857850),
('apollo_review_cache_e2ca22aeaaaf2fb0a901e90d6da41c8c', 'i:1;', 1796040826),
('apollo_review_cache_e2ca22aeaaaf2fb0a901e90d6da41c8c:timer', 'i:1796040826;', 1796040826),
('apollo_review_cache_e4663588223d2a5c84f756bd3c5c5831', 'i:1;', 1795764140),
('apollo_review_cache_e640990b812d3420a6740c4e5712f04c', 'i:2;', 1796191884),
('apollo_review_cache_e640990b812d3420a6740c4e5712f04c:timer', 'i:1796191884;', 1796191884),
('apollo_review_cache_e703015ab54da53043c4cbb5bce9ff4a', 'i:6;', 1796127476),
('apollo_review_cache_e703015ab54da53043c4cbb5bce9ff4a:timer', 'i:1796127476;', 1796127476),
('apollo_review_cache_e82f2becb8e9e1b190d6d707fe73202a', 'i:1;', 1796127239),
('apollo_review_cache_e82f2becb8e9e1b190d6d707fe73202a:timer', 'i:1796127239;', 1796127239),
('apollo_review_cache_eaf9e79968431c5f94ae78a57168a778', 'i:1;', 1796028142),
('apollo_review_cache_ecb91068620e1edc60941fea51528f8b', 'i:1;', 1796284437),
('apollo_review_cache_ecb91068620e1edc60941fea51528f8b:timer', 'i:1796284437;', 1796284437),
('apollo_review_cache_ed5cd4db19b8eb21a06e36333f59d037', 'i:1;', 1796206506),
('apollo_review_cache_ed5cd4db19b8eb21a06e36333f59d037:timer', 'i:1796206506;', 1796206506),
('apollo_review_cache_ef160ded71aedeb9de6ad47b5973274a', 'i:1;', 1796287521),
('apollo_review_cache_ef160ded71aedeb9de6ad47b5973274a:timer', 'i:1796287521;', 1796287521),
('apollo_review_cache_f30ca97e4c8b360bf2260648e5b56988', 'i:1;', 1796112200),
('apollo_review_cache_f30ca97e4c8b360bf2260648e5b56988:timer', 'i:1796112200;', 1796112200),
('apollo_review_cache_f42a3995daaa4dc7ead5b5f7e1d17ae1', 'i:1;', 1796296573),
('apollo_review_cache_f42a3995daaa4dc7ead5b5f7e1d17ae1:timer', 'i:1796296573;', 1796296573),
('apollo_review_cache_fb70f6af5f0c44d687ea87f722e0f277', 'i:1;', 1796290690),
('apollo_review_cache_fb70f6af5f0c44d687ea87f722e0f277:timer', 'i:1796290690;', 1796290690),
('apollo_review_cache_fdc66ffc239f6b578a3b90d4fb1fc3db', 'i:1;', 1796054136),
('apollo_review_cache_fdc66ffc239f6b578a3b90d4fb1fc3db:timer', 'i:1796054136;', 1796054136),
('apollo_review_cache_qgen:4:202612', 'i:1;', 1798741800);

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
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-1', 'ymguHQRLa0tbsf1c', 1796118334),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-2', 'UpFFv7BYaLJH0gyr', 1796209343),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-3', 'W70n5yYnb5KzQpSm', 1796286261),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-4', 'rEr4PNuQ7Ca5tTpP', 1796291951),
('apollo_review_cache_laravel_unique_job:App\\Jobs\\RenderAndEmailInvoice:invoice-email-5', 'O4AQnEFg0kmkZLJX', 1796379313);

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
(2, 3),
(2, 4),
(2, 5),
(2, 6),
(2, 7),
(2, 8),
(2, 9),
(2, 10),
(2, 11),
(2, 12),
(1, 13),
(1, 14),
(1, 15),
(1, 16),
(1, 17),
(1, 18),
(1, 19),
(1, 20),
(1, 21),
(1, 22),
(3, 25),
(3, 26),
(3, 27),
(3, 28),
(3, 29),
(3, 30),
(3, 31),
(3, 32),
(4, 34),
(4, 35),
(4, 36),
(4, 37),
(4, 38);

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

--
-- Dumping data for table `complimentary_entitlements`
--

INSERT INTO `complimentary_entitlements` (`id`, `business_account_id`, `admin_id`, `type`, `subscription_id`, `quantity`, `days`, `reason`, `consumed`, `created_at`, `updated_at`) VALUES
(1, 4, 1, 'qr_campaign', NULL, 5, 5, 'test', 0, '2026-11-28 08:11:33', '2026-11-28 08:11:33'),
(2, 4, 1, 'subscription', 1, 5, 5, 'test', 1, '2026-11-28 08:11:58', '2026-11-28 08:11:58'),
(3, 4, 1, 'subscription', 1, 1000, 7, 'audited', 0, '2026-11-28 08:13:31', '2026-11-28 08:13:31'),
(4, 4, 1, 'ai_credits', 1, 12500, NULL, 'test', 0, '2026-11-28 08:14:30', '2026-11-28 08:14:30');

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
(1, 17, 60, '\"Repairs\"', NULL, '2026-11-30 11:41:42', '2026-11-30 11:41:42'),
(2, 17, 61, '3', NULL, '2026-11-30 11:41:42', '2026-11-30 11:41:42'),
(3, 18, 60, '\"General Service\"', NULL, '2026-11-30 11:42:06', '2026-11-30 11:42:06'),
(4, 18, 61, '3', NULL, '2026-11-30 11:42:06', '2026-11-30 11:42:06'),
(5, 18, 62, '\"Very helpful\"', NULL, '2026-11-30 11:42:06', '2026-11-30 11:42:06'),
(6, 21, 60, '\"Other\"', 'https://getdemo.in/apollo_review/r/fgqw7lq33z/session', '2026-11-30 11:47:49', '2026-11-30 11:47:49'),
(7, 21, 61, '5', NULL, '2026-11-30 11:47:49', '2026-11-30 11:47:49'),
(8, 21, 62, '\"Other\"', 'https://getdemo.in/apollo_review/r/fgqw7lq33z/session', '2026-11-30 11:47:49', '2026-11-30 11:47:49'),
(9, 21, 64, '\"https://getdemo.in/apollo_review/r/fgqw7lq33z/session\"', NULL, '2026-11-30 11:47:49', '2026-11-30 11:47:49'),
(10, 22, 60, '\"Other\"', 'https://getdemo.in/apollo_review/r/fgqw7lq33z/session', '2026-11-30 11:48:08', '2026-11-30 11:48:08'),
(11, 22, 61, '1', NULL, '2026-11-30 11:48:08', '2026-11-30 11:48:08'),
(12, 22, 62, '\"Other\"', 'https://getdemo.in/apollo_review/r/fgqw7lq33z/session', '2026-11-30 11:48:08', '2026-11-30 11:48:08'),
(13, 22, 64, '\"https://getdemo.in/apollo_review/r/fgqw7lq33z/session\"', NULL, '2026-11-30 11:48:08', '2026-11-30 11:48:08'),
(14, 22, 68, '\"https://getdemo.in/apollo_review/r/fgqw7lq33z/session\"', NULL, '2026-11-30 11:48:08', '2026-11-30 11:48:08'),
(15, 23, 60, '\"Other\"', 'Shree Motors', '2026-11-30 11:58:20', '2026-11-30 11:58:20'),
(16, 23, 61, '3', NULL, '2026-11-30 11:58:20', '2026-11-30 11:58:20'),
(17, 23, 62, '\"Other\"', 'Shree Motors', '2026-11-30 11:58:20', '2026-11-30 11:58:20'),
(18, 23, 64, '\"Shree Motors\"', NULL, '2026-11-30 11:58:20', '2026-11-30 11:58:20'),
(19, 23, 68, '\"Shree Motors\"', NULL, '2026-11-30 11:58:20', '2026-11-30 11:58:20'),
(20, 24, 60, '\"Other\"', 'Shree Motors', '2026-11-30 11:58:44', '2026-11-30 11:58:44'),
(21, 24, 61, '3', NULL, '2026-11-30 11:58:44', '2026-11-30 11:58:44'),
(22, 24, 62, '\"Other\"', 'Shree Motors', '2026-11-30 11:58:44', '2026-11-30 11:58:44'),
(23, 24, 64, '\"Shree Motors\"', NULL, '2026-11-30 11:58:44', '2026-11-30 11:58:44'),
(24, 24, 68, '\"Shree Motors\"', NULL, '2026-11-30 11:58:44', '2026-11-30 11:58:44'),
(25, 25, 60, '\"Other\"', 'Shree Motors', '2026-11-30 11:58:53', '2026-11-30 11:58:53'),
(26, 25, 61, '1', NULL, '2026-11-30 11:58:53', '2026-11-30 11:58:53'),
(27, 25, 62, '\"Other\"', 'Shree Motors', '2026-11-30 11:58:53', '2026-11-30 11:58:53'),
(28, 25, 64, '\"Shree Motors\"', NULL, '2026-11-30 11:58:53', '2026-11-30 11:58:53'),
(29, 25, 68, '\"Shree Motors\"', NULL, '2026-11-30 11:58:53', '2026-11-30 11:58:53'),
(30, 26, 60, '\"Other\"', 'Shree Motors', '2026-11-30 11:59:00', '2026-11-30 11:59:00'),
(31, 26, 61, '5', NULL, '2026-11-30 11:59:00', '2026-11-30 11:59:00'),
(32, 26, 62, '\"Other\"', 'Shree Motors', '2026-11-30 11:59:00', '2026-11-30 11:59:00'),
(33, 26, 64, '\"Shree Motors\"', NULL, '2026-11-30 11:59:00', '2026-11-30 11:59:00'),
(34, 27, 60, '\"Repairs\"', NULL, '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(35, 27, 61, '5', NULL, '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(36, 27, 62, '\"Helpful\"', NULL, '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(37, 27, 63, '[\"Quality\", \"Pricing\"]', NULL, '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(38, 27, 64, '\"Will come again\"', NULL, '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(39, 27, 65, '[\"Friendly staff\", \"Quick service\"]', NULL, '2026-11-30 11:59:54', '2026-11-30 11:59:54'),
(40, 28, 60, '\"General Service\"', NULL, '2026-11-30 12:08:40', '2026-11-30 12:08:40'),
(41, 28, 61, '5', NULL, '2026-11-30 12:08:40', '2026-11-30 12:08:40'),
(42, 28, 62, '\"Very helpful\"', NULL, '2026-11-30 12:08:40', '2026-11-30 12:08:40'),
(43, 28, 63, '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\"]', NULL, '2026-11-30 12:08:40', '2026-11-30 12:08:40'),
(44, 28, 64, '\"test review\"', NULL, '2026-11-30 12:08:40', '2026-11-30 12:08:40'),
(45, 28, 65, '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, '2026-11-30 12:08:40', '2026-11-30 12:08:40'),
(46, 29, 41, '4', NULL, '2026-11-30 13:06:51', '2026-11-30 13:06:51'),
(47, 29, 42, '\"Product\"', NULL, '2026-11-30 13:06:51', '2026-11-30 13:06:51'),
(48, 29, 43, '\"Very helpful\"', NULL, '2026-11-30 13:06:51', '2026-11-30 13:06:51'),
(49, 29, 44, '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\"]', NULL, '2026-11-30 13:06:51', '2026-11-30 13:06:51'),
(50, 29, 45, '\"nice service\"', NULL, '2026-11-30 13:06:51', '2026-11-30 13:06:51'),
(51, 29, 46, '[\"Quality of service / product\", \"Quick service\", \"Friendly staff\", \"Cleanliness\", \"Value for money\"]', NULL, '2026-11-30 13:06:51', '2026-11-30 13:06:51'),
(52, 32, 60, '\"Repairs\"', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(53, 32, 61, '2', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(54, 32, 62, '\"Average\"', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(55, 32, 63, '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\"]', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(56, 32, 64, '\"quantity\"', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(57, 32, 67, '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(58, 32, 68, '\"qantity\"', NULL, '2026-12-01 12:16:56', '2026-12-01 12:16:56'),
(59, 33, 60, '\"Body Work\"', NULL, '2026-12-01 12:17:23', '2026-12-01 12:17:23'),
(60, 33, 61, '5', NULL, '2026-12-01 12:17:23', '2026-12-01 12:17:23'),
(61, 33, 62, '\"Very helpful\"', NULL, '2026-12-01 12:17:23', '2026-12-01 12:17:23'),
(62, 33, 63, '[\"Quality\", \"Speed\", \"Cleanliness\", \"Pricing\", \"Staff behaviour\"]', NULL, '2026-12-01 12:17:23', '2026-12-01 12:17:23'),
(63, 33, 64, '\"nothing\"', NULL, '2026-12-01 12:17:23', '2026-12-01 12:17:23'),
(64, 33, 65, '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, '2026-12-01 12:17:23', '2026-12-01 12:17:23'),
(65, 35, 60, '\"General Service\"', NULL, '2026-12-02 05:12:18', '2026-12-02 05:12:18'),
(66, 35, 61, '4', NULL, '2026-12-02 05:12:18', '2026-12-02 05:12:18'),
(67, 35, 62, '\"Very helpful\"', NULL, '2026-12-02 05:12:18', '2026-12-02 05:12:18'),
(68, 35, 63, '[\"Quality\", \"Pricing\", \"Cleanliness\", \"Speed\"]', NULL, '2026-12-02 05:12:18', '2026-12-02 05:12:18'),
(69, 35, 65, '[\"Friendly staff\", \"Quick service\", \"Value for money\"]', NULL, '2026-12-02 05:12:18', '2026-12-02 05:12:18'),
(70, 41, 60, '\"Repairs\"', NULL, '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(71, 41, 61, '4', NULL, '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(72, 41, 62, '\"Average\"', NULL, '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(73, 41, 63, '[\"Quality\", \"Staff behaviour\", \"Pricing\"]', NULL, '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(74, 41, 64, '\"no\"', NULL, '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(75, 41, 65, '[\"Friendly staff\", \"Quality of service / product\"]', NULL, '2026-12-02 08:36:03', '2026-12-02 08:36:03'),
(76, 45, 87, '5', NULL, '2026-12-02 14:53:11', '2026-12-02 14:53:11'),
(77, 45, 74, '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\"]', NULL, '2026-12-02 14:53:11', '2026-12-02 14:53:11'),
(78, 46, 97, '5', NULL, '2026-12-03 08:44:57', '2026-12-03 08:44:57'),
(79, 46, 93, '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, '2026-12-03 08:44:57', '2026-12-03 08:44:57'),
(80, 47, 120, '5', NULL, '2026-12-03 10:16:12', '2026-12-03 10:16:12'),
(81, 47, 121, '[\"Overall experience\"]', NULL, '2026-12-03 10:16:12', '2026-12-03 10:16:12');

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
  `rating_bucket` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `feedback_sessions`
--

INSERT INTO `feedback_sessions` (`id`, `uuid`, `review_campaign_id`, `questionnaire_version_id`, `business_products_service_id`, `language`, `additional_comments`, `review_text`, `review_submitted_at`, `google_redirected_at`, `sentiment_score`, `sentiment`, `overall_rating`, `overall_rating_max`, `ip_hash`, `started_at`, `completed_at`, `created_at`, `updated_at`, `rating_bucket`) VALUES
(1, '0ab2da19-3f77-43d0-b09e-1e0eb2ba0eef', 1, 6, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '52f300e5de3dcdcc445ff45ca069aa0674a5a1fa49d497945e41d6377a56ef2e', '2026-11-30 08:21:14', NULL, '2026-11-30 08:21:14', '2026-11-30 08:21:14', NULL),
(2, '310ab36d-2886-4cd5-a1c8-1487581d1652', 1, 6, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 08:22:30', NULL, '2026-11-30 08:22:30', '2026-11-30 08:22:30', NULL),
(3, 'e60d9f66-d266-45c4-9565-8f0ca8b00411', 1, 6, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 08:55:59', NULL, '2026-11-30 08:55:59', '2026-11-30 08:55:59', NULL),
(4, '56ffa944-b0d3-45e4-bff8-0abc44d77fa1', 1, 6, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 08:56:00', NULL, '2026-11-30 08:56:00', '2026-11-30 08:56:00', NULL),
(5, 'f470822c-b6ff-4907-b842-3128f41c1cae', 1, 6, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '93d88a36aac73f1fcb023c8f97596215e830cbb340cc5406621c9c561506ed2d', '2026-11-30 09:49:29', NULL, '2026-11-30 09:49:29', '2026-11-30 09:49:29', NULL),
(6, 'e6788dd1-e3f5-4215-82ab-1564e8c50f64', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '93d88a36aac73f1fcb023c8f97596215e830cbb340cc5406621c9c561506ed2d', '2026-11-30 09:53:56', NULL, '2026-11-30 09:53:56', '2026-11-30 09:53:56', NULL),
(7, 'ececb103-2928-4b79-adda-a6f43821ce48', 1, 7, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 09:55:15', NULL, '2026-11-30 09:55:15', '2026-11-30 09:55:15', NULL),
(8, '9dee697d-e263-4d5b-b8a4-8bf9e451fa77', 1, 7, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:05:20', NULL, '2026-11-30 10:05:20', '2026-11-30 10:05:20', NULL),
(9, 'fe2c54c2-5fd8-4a79-bba8-0f12daa1701c', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:08:01', NULL, '2026-11-30 10:08:01', '2026-11-30 10:08:01', NULL),
(10, '89e78485-e50d-46ea-817d-be8863ba1b8a', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:12:27', NULL, '2026-11-30 10:12:27', '2026-11-30 10:12:27', NULL),
(11, '70cb14c5-bc06-404c-9dbb-155dafddac89', 1, 7, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:13:37', NULL, '2026-11-30 10:13:37', '2026-11-30 10:13:37', NULL),
(12, 'd48afd5d-4bd6-4483-b350-405d00e5ba87', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:25:31', NULL, '2026-11-30 10:25:31', '2026-11-30 10:25:31', NULL),
(13, 'bc723d42-f5bc-4eaa-aaab-2b1b6bcd252e', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:26:07', NULL, '2026-11-30 10:26:07', '2026-11-30 10:26:07', NULL),
(14, '05286d45-d4d2-43dd-9d73-6eb7db39b609', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '53fbe0197610e1c7194cadd84a71b3a4929a80eaccc14af9ef5e9eb8840cd0f6', '2026-11-30 10:36:59', NULL, '2026-11-30 10:36:59', '2026-11-30 10:36:59', NULL),
(15, '5e0f50e9-5f75-4349-95a8-ee3b4885c4b9', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'b20a06cd9a3680c16b07368d3588868cd8bc90842073e7fe601cc7a644ebd0be', '2026-11-30 11:14:34', NULL, '2026-11-30 11:14:34', '2026-11-30 11:14:34', NULL),
(16, '5d5056cc-e2af-483a-a9e1-ebc47b0829b1', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '7cb738ac0221a3d2d5d8306af344779be106126591a30d10721baf669818cf79', '2026-11-30 11:16:31', NULL, '2026-11-30 11:16:31', '2026-11-30 11:16:31', NULL),
(17, 'b12bff26-7a9e-459e-99b0-da04cff7eebe', 2, 9, NULL, 'en', 'test by claude', NULL, NULL, NULL, 0.50, 'neutral', 3, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:41:42', '2026-11-30 11:41:42', '2026-11-30 11:41:42', '2026-11-30 11:41:42', 'average'),
(18, '42d29ee1-e969-462b-bf3a-814c306092e6', 2, 9, 3, 'en', 'Test by Claude', NULL, '2026-11-30 11:42:07', NULL, 0.50, 'neutral', 3, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:42:05', '2026-11-30 11:42:06', '2026-11-30 11:42:05', '2026-11-30 11:42:07', 'average'),
(19, 'd9372eec-e59d-4605-ac8f-887030a2fe84', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:42:31', NULL, '2026-11-30 11:42:31', '2026-11-30 11:42:31', NULL),
(20, '15839016-68aa-40a1-86d8-b145caa1725c', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:46:20', NULL, '2026-11-30 11:46:20', '2026-11-30 11:46:20', NULL),
(21, 'cd5cccfa-de0e-4910-9022-5630db93c3d8', 2, 9, 3, 'en', 'Quick service, friendly staff (test by Claude)', 'Quick service, friendly staff (test by Claude)', '2026-11-30 11:47:50', '2026-11-30 11:47:50', 1.00, 'positive', 5, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:47:32', '2026-11-30 11:47:49', '2026-11-30 11:47:32', '2026-11-30 11:47:50', 'good'),
(22, 'fa7b7b49-58f1-41e3-b83d-05f4ce291586', 2, 9, 4, 'en', 'Waited too long (test by Claude)', NULL, '2026-11-30 11:48:08', NULL, 0.00, 'negative', 1, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:48:04', '2026-11-30 11:48:08', '2026-11-30 11:48:04', '2026-11-30 11:48:08', 'poor'),
(23, 'c1408ebe-c2ef-456e-9d34-e431be277d28', 2, 9, 3, 'en', NULL, NULL, '2026-11-30 11:58:20', NULL, 0.50, 'neutral', 3, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:57:57', '2026-11-30 11:58:20', '2026-11-30 11:57:57', '2026-11-30 11:58:20', 'average'),
(24, '470ec0a0-152b-4fef-b32e-d0f214c6c411', 2, 9, 3, 'en', NULL, NULL, '2026-11-30 11:58:44', NULL, 0.50, 'neutral', 3, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:58:38', '2026-11-30 11:58:44', '2026-11-30 11:58:38', '2026-11-30 11:58:44', 'average'),
(25, '1e938707-4a8d-4c1b-a673-0881dc1927b2', 2, 9, 3, 'en', NULL, NULL, '2026-11-30 11:58:53', NULL, 0.00, 'negative', 1, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:58:46', '2026-11-30 11:58:53', '2026-11-30 11:58:46', '2026-11-30 11:58:53', 'poor'),
(26, '0dc30cf1-a95d-414f-89fd-ad20685c45ae', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, 1.00, 'positive', 5, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:58:56', '2026-11-30 11:59:00', '2026-11-30 11:58:56', '2026-11-30 11:59:00', 'good'),
(27, '7d6d9e72-3ab6-4a6c-a185-6cb9f785d4b2', 2, 9, 3, 'en', NULL, 'Had a great experience at Shree Motors! Highlights: Car Servicing & Repair, Repairs, Helpful, Quality, Pricing, Friendly staff, Quick service. Will come again.', '2026-11-30 11:59:54', '2026-11-30 11:59:54', 1.00, 'positive', 5, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 11:59:50', '2026-11-30 11:59:54', '2026-11-30 11:59:50', '2026-11-30 11:59:54', 'good'),
(28, '4e088cb3-ce42-4ffa-b939-121d19a48285', 2, 9, 3, 'en', NULL, 'Had a great experience at Shree Motors! Highlights: Car Servicing & Repair, General Service, Very helpful, Quality, Staff behaviour, Pricing, Cleanliness, Speed, Friendly staff, Quality of service / product, Quick service, Value for money, Overall experience. test review.', '2026-11-30 12:08:41', '2026-11-30 12:08:41', 1.00, 'positive', 5, 5, 'd431b95858fe0f1710df49f66b7dc8a842ae8f20de0cc5aa6dde698b80086ad2', '2026-11-30 12:08:12', '2026-11-30 12:08:40', '2026-11-30 12:08:12', '2026-11-30 12:08:41', 'good'),
(29, 'e65f7677-7068-419b-a16c-90860b621ef9', 1, 7, 1, 'en', NULL, 'Had a great experience at Smile Care Dental Clinic! Highlights: General Dental Checkup, Product, Very helpful, Quality, Staff behaviour, Pricing, Cleanliness, Quality of service / product, Quick service, Friendly staff, Value for money. nice service.', '2026-11-30 13:07:04', '2026-11-30 13:07:04', 0.75, 'positive', 4, 5, '0a7d0ec38007f53f417fd71d532be41e354c66273b168e94d4c7ff559b0a32fc', '2026-11-30 13:06:26', '2026-11-30 13:06:51', '2026-11-30 13:06:26', '2026-11-30 13:07:04', 'good'),
(30, 'ed81deb7-4e17-441b-90b6-e293ab380f3d', 2, 9, 4, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '8c1ac366f1451a42ad474b3bd79e621f333086ba0507d0d5bfae7046e16dbea3', '2026-12-01 12:11:10', NULL, '2026-12-01 12:11:10', '2026-12-01 12:11:10', NULL),
(31, '4b160845-2dac-4092-ba8c-bb3cc2141501', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '8c1ac366f1451a42ad474b3bd79e621f333086ba0507d0d5bfae7046e16dbea3', '2026-12-01 12:11:36', NULL, '2026-12-01 12:11:36', '2026-12-01 12:11:36', NULL),
(32, 'd2b58de6-a212-42c6-aa9e-c4297c83ab66', 2, 9, 3, 'en', NULL, NULL, '2026-12-01 12:16:56', NULL, 0.25, 'negative', 2, 5, '8c1ac366f1451a42ad474b3bd79e621f333086ba0507d0d5bfae7046e16dbea3', '2026-12-01 12:14:54', '2026-12-01 12:16:56', '2026-12-01 12:14:54', '2026-12-01 12:16:56', 'poor'),
(33, '7695fed2-06f7-4fa2-9615-f82aebdb9f7d', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, 1.00, 'positive', 5, 5, '8c1ac366f1451a42ad474b3bd79e621f333086ba0507d0d5bfae7046e16dbea3', '2026-12-01 12:17:03', '2026-12-01 12:17:23', '2026-12-01 12:17:03', '2026-12-01 12:17:23', 'good'),
(34, 'f201e2e0-4ebd-45b2-9875-18195bbd7272', 1, 11, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ecc0af8339b06748694a8bab742e2f0d4f7a532bd3b54288999f63183a164730', '2026-12-02 05:11:20', '2026-12-02 05:11:24', '2026-12-02 05:11:20', '2026-12-02 05:11:24', NULL),
(35, '5fb6cbd3-37b8-4ca8-a0e5-5539113f43ff', 2, 9, 3, 'en', NULL, 'Had a great experience at Shree Motors! Highlights: Car Servicing & Repair, General Service, Very helpful, Quality, Pricing, Cleanliness, Speed, Friendly staff, Quick service, Value for money.', '2026-12-02 05:12:38', '2026-12-02 05:12:38', 0.75, 'positive', 4, 5, 'ecc0af8339b06748694a8bab742e2f0d4f7a532bd3b54288999f63183a164730', '2026-12-02 05:12:02', '2026-12-02 05:12:18', '2026-12-02 05:12:02', '2026-12-02 05:12:38', 'good'),
(36, '8e6f65d9-0627-4c01-a241-451230fad5ff', 1, 11, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:19:24', NULL, '2026-12-02 08:19:24', '2026-12-02 08:19:24', NULL),
(37, '9f0a9641-3dc1-4de8-abe3-9b9421e67978', 1, 11, NULL, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:23:14', '2026-12-02 08:23:15', '2026-12-02 08:23:14', '2026-12-02 08:23:15', NULL),
(38, '3c994f87-80cc-4f21-9c73-bcde6bf65c65', 1, 11, NULL, 'en', NULL, 'I recently visited Smile Care Dental Clinic and had a good experience.', '2026-12-02 08:24:45', '2026-12-02 08:24:45', NULL, NULL, NULL, NULL, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:24:39', '2026-12-02 08:24:39', '2026-12-02 08:24:39', '2026-12-02 08:24:45', NULL),
(39, '628b56e6-5954-4fef-abbf-41bbe042a253', 1, 11, NULL, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:25:11', '2026-12-02 08:25:11', '2026-12-02 08:25:11', '2026-12-02 08:25:11', NULL),
(40, '1bb3533b-34e6-4225-9659-5d1f3b3a9160', 2, 9, NULL, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:26:31', NULL, '2026-12-02 08:26:31', '2026-12-02 08:26:31', NULL),
(41, '6469d565-cba5-4859-9582-edec446f835a', 2, 9, 3, 'en', NULL, 'I recently visited Shree Motors for car servicing & repair and had a good experience. I particularly appreciated the repairs, average, quality, staff behaviour, pricing, friendly staff and quality of service / product. No.', '2026-12-02 08:36:10', '2026-12-02 08:36:10', 0.75, 'positive', 4, 5, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:35:27', '2026-12-02 08:36:03', '2026-12-02 08:35:27', '2026-12-02 08:36:10', 'good'),
(42, '9593f484-5c2e-4866-a1f0-c3a85f089c22', 1, 11, 1, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'ba801ec125be14e6cc60144f986329d7983c71534716888de270c2fd1d8d3fbc', '2026-12-02 08:38:56', '2026-12-02 08:38:57', '2026-12-02 08:38:56', '2026-12-02 08:38:57', NULL),
(43, 'a0dd69f5-7f0d-4e85-87b2-d6beffbc1c09', 1, 11, 1, 'en', NULL, 'I recently visited Smile Care Dental Clinic for general dental checkup and had a good experience.', '2026-12-02 08:55:41', NULL, NULL, NULL, NULL, NULL, '8a79b5dd65d9ebbb73df01aa0dad6682a79a375bc0abb8bf36a81e8b788d045d', '2026-12-02 08:55:22', '2026-12-02 08:55:22', '2026-12-02 08:55:22', '2026-12-02 08:55:41', NULL),
(44, 'e8c02534-03ab-4c7c-a624-81b474f8061a', 2, 9, 3, 'en', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '8a79b5dd65d9ebbb73df01aa0dad6682a79a375bc0abb8bf36a81e8b788d045d', '2026-12-02 08:55:59', NULL, '2026-12-02 08:55:59', '2026-12-02 08:55:59', NULL),
(45, '821a2b5d-1397-432d-97dc-e38d24a821f1', 2, 10, 3, 'en', NULL, 'My recent experience with Shree Motors was a pleasant one. I visited for car servicing & repair. What stood out most was the friendly staff, quality of service / product, quick service and value for money. Overall, I was satisfied with how everything was handled.', '2026-12-02 14:55:30', '2026-12-02 14:55:30', 1.00, 'positive', 5, 5, 'ecc0af8339b06748694a8bab742e2f0d4f7a532bd3b54288999f63183a164730', '2026-12-02 14:53:07', '2026-12-02 14:53:11', '2026-12-02 14:53:07', '2026-12-02 14:55:30', 'good'),
(46, '274f4fb2-f18d-4e56-ab8f-5662e5d2e7e0', 1, 13, 1, 'en', NULL, 'My visit to Smile Care Dental Clinic for a General Dental Checkup was outstanding, earning a five-star rating from me. I was particularly impressed by the friendly staff who made me feel comfortable throughout. The quality of service was excellent, and the promptness of the service ensured I didn’t have to wait long. The clinic maintained high standards of cleanliness, and overall, I found the experience to be very worthwhile and good value for money.', '2026-12-03 08:45:16', '2026-12-03 08:45:16', 1.00, 'positive', 5, 5, 'ce80e4bab6a55b2849a598432df32e40bbba8b95d648595297076b99d7153931', '2026-12-03 08:44:51', '2026-12-03 08:44:57', '2026-12-03 08:44:51', '2026-12-03 08:45:16', 'good'),
(47, '649b3272-63c1-4ab6-94a3-05e9f8de1bd7', 4, 17, 36, 'en', NULL, 'I had a very positive experience with Prime Auto Care\'s Oil Change service. The entire process was smooth and met all my expectations. What I appreciated the most was the overall experience, which was efficient and professional, making it easy to trust them with my vehicle.', '2026-12-03 10:17:10', '2026-12-03 10:17:10', 1.00, 'positive', 5, 5, 'b007692a31d7dc9b6c56ec8953b90bfc37a1798903a7ad669c0a252bd8533226', '2026-12-03 10:15:59', '2026-12-03 10:16:12', '2026-12-03 10:15:59', '2026-12-03 10:17:10', 'good');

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
(1, 'AR/2627/000001', '2627', 4, 4, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261130-N4YXJE\", \"transaction_id\": \"pay_U6LGAN54xmoeb8\"}', 'service center — Main QR: valid until 30 Dec 2026', NULL, NULL, NULL, NULL, 'invoices/2627/AR-2627-000001.pdf', '2026-11-30 09:45:34', NULL, '2026-11-30 09:45:34', '2026-11-30 09:45:38'),
(2, 'AR/2627/000002', '2627', 7, 4, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261201-CLDEGF\", \"transaction_id\": \"pay_U6l6VaCeIiaDiv\"}', 'service center — Main QR: valid until 29 Jan 2027', NULL, NULL, NULL, NULL, NULL, '2026-12-01 11:02:23', NULL, '2026-12-01 11:02:23', '2026-12-01 11:02:23'),
(3, 'AR/2627/000003', '2627', 9, 4, NULL, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261202-W7JIMW\", \"transaction_id\": \"pay_U76wZXqbu1ZH1b\"}', 'prerna — Main QR: valid until 09 Jan 2027', NULL, NULL, NULL, NULL, 'invoices/2627/AR-2627-000003.pdf', '2026-12-02 08:24:21', NULL, '2026-12-02 08:24:21', '2026-12-02 15:03:23'),
(4, 'AR/2627/000004', '2627', 10, NULL, 1, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Ahmedabad\", \"email\": \"shahkrunal83@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380060\", \"legal_name\": \"Apollo\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 2980, 10102, 909, 909, 0, 11920, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261202-AXNDRI\", \"transaction_id\": \"pay_U78Yq5obX6NgO1\"}', 'Royal Glow Beauty Studio — Main QR: valid until 01 Jan 2027', NULL, NULL, NULL, NULL, NULL, '2026-12-02 09:59:11', NULL, '2026-12-02 09:59:11', '2026-12-02 09:59:11'),
(5, 'AR/2627/000005', '2627', 11, NULL, 1, '{\"pan\": null, \"gstin\": null, \"state\": \"Gujarat\", \"address\": \"Registered address to be configured in Admin → GST Settings\", \"country\": \"India\", \"logo_path\": null, \"legal_name\": \"Apollo Infotech\", \"state_code\": \"24\", \"trade_name\": \"Apollo Review\", \"gst_enabled\": true, \"billing_email\": null, \"contact_number\": null, \"invoice_footer\": \"This is a computer-generated invoice.\", \"invoice_prefix\": \"AR\", \"receipt_prefix\": \"RV\", \"credit_note_prefix\": \"CN\", \"is_production_ready\": false, \"authorized_signatory\": null, \"einvoicing_applicable\": false}', '{\"city\": \"Ahmedabad\", \"email\": \"shahkrunal83@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380060\", \"legal_name\": \"Apollo\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, 0, 14900, 2980, 10102, 909, 909, 0, 11920, 0, 0, 0, 'issued', '{\"method\": \"card\", \"status\": \"Paid\", \"order_number\": \"ORD-261203-RPBTCO\", \"transaction_id\": \"pay_U7XMunwTuXRBYe\"}', 'Prime Auto Care — Main QR: valid until 02 Jan 2027', NULL, NULL, NULL, NULL, NULL, '2026-12-03 10:15:13', NULL, '2026-12-03 10:15:13', '2026-12-03 10:15:13');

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
(1, 1, 4, 'Monthly — Apollo Review subscription (30 days) for QR \"service center — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '2026-11-30 09:45:34', '2026-11-30 09:45:34'),
(2, 2, 7, 'Monthly — Apollo Review subscription (30 days) for QR \"service center — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '2026-12-01 11:02:23', '2026-12-01 11:02:23'),
(3, 3, 9, 'Monthly — Apollo Review subscription (30 days) for QR \"prerna — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '2026-12-02 08:24:21', '2026-12-02 08:24:21'),
(4, 4, 10, 'Monthly — Apollo Review subscription (30 days) for QR \"Royal Glow Beauty Studio — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 2980, 10102, 909, 909, 0, 11920, '2026-12-02 09:59:11', '2026-12-02 09:59:11'),
(5, 5, 11, 'Monthly — Apollo Review subscription (30 days) for QR \"Prime Auto Care — Main QR\"', '998314', 1, 14900, 18.00, 9.00, 9.00, 0.00, 14900, 2980, 10102, 909, 909, 0, 11920, '2026-12-03 10:15:13', '2026-12-03 10:15:13');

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
(1, 'AR', '2627', 5, '2026-11-30 09:45:34', '2026-12-03 10:15:13');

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
(1, 'default', '{\"uuid\":\"b546f928-e9c2-4840-922f-ac9cdad915b4\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:50:\\\"We received your Apollo Review partner application\\\";s:4:\\\"body\\\";s:118:\\\"Hi Krunal Shah,\\n\\nThank you for applying. Our team will review your application and notify you once a decision is made.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"ab0bd6bd-cc49-4273-bf75-bf572f5d5b67\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795779657, 1795779657),
(2, 'default', '{\"uuid\":\"1092ac36-0d96-4d23-8091-408af7d72748\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:50:\\\"We received your Apollo Review partner application\\\";s:4:\\\"body\\\";s:118:\\\"Hi Krunal Shah,\\n\\nThank you for applying. Our team will review your application and notify you once a decision is made.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"ab0bd6bd-cc49-4273-bf75-bf572f5d5b67\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795779657, 1795779657),
(3, 'default', '{\"uuid\":\"777c872c-ce95-44f6-8481-fc39cf901659\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Welcome to the Apollo Review Partner Program\\\";s:4:\\\"body\\\";s:253:\\\"Hi Krunal Shah,\\n\\nYour application is approved. Your partner code is APOL5780 and your referral link is https:\\/\\/getdemo.in\\/apollo_review\\/signup?ref=APOL5780. Please promote Apollo Review accurately — no guarantees of Google rankings, reviews or income.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:47:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/reseller\\/login\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"242da13b-8750-4c2d-8527-f5dd272377c8\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795781206, 1795781206),
(4, 'default', '{\"uuid\":\"7912aa8e-ccb2-40f7-bc68-3c155a9219ab\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Welcome to the Apollo Review Partner Program\\\";s:4:\\\"body\\\";s:253:\\\"Hi Krunal Shah,\\n\\nYour application is approved. Your partner code is APOL5780 and your referral link is https:\\/\\/getdemo.in\\/apollo_review\\/signup?ref=APOL5780. Please promote Apollo Review accurately — no guarantees of Google rankings, reviews or income.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:47:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/reseller\\/login\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"242da13b-8750-4c2d-8527-f5dd272377c8\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795781206, 1795781206),
(5, 'default', '{\"uuid\":\"bf03f7cf-4930-418c-b109-eba4590d6af1\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:5;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Apollo has set up your Apollo Review account\\\";s:4:\\\"body\\\";s:155:\\\"Hi prerna parekh,\\n\\nApollo has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:90:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/activate\\/Q3VjzTvLeHHXONJQUVTO4u74SCgexBGj4TWp6181NP2QhTvc\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"161a9750-dd23-4941-98e9-fb411097fe98\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795781408, 1795781408),
(6, 'default', '{\"uuid\":\"2e105017-73c7-4f8e-8102-42aaf09700bb\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:5;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Apollo has set up your Apollo Review account\\\";s:4:\\\"body\\\";s:155:\\\"Hi prerna parekh,\\n\\nApollo has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:90:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/activate\\/Q3VjzTvLeHHXONJQUVTO4u74SCgexBGj4TWp6181NP2QhTvc\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"161a9750-dd23-4941-98e9-fb411097fe98\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795781408, 1795781408),
(7, 'default', '{\"uuid\":\"81d16a9b-9a0e-4c5c-893f-082c9bf077aa\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:5;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Apollo has set up your Apollo Review account\\\";s:4:\\\"body\\\";s:155:\\\"Hi prerna parekh,\\n\\nApollo has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:90:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/activate\\/29qQKPS22Vmr69YdsclCwKaSdPvisDjokeN6p033xrPIQuXt\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"c34536c3-cc60-46b0-9270-39884cfeb6a8\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795853058, 1795853058),
(8, 'default', '{\"uuid\":\"81078c56-cd72-4517-9e44-3163ca7de3ff\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:5;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Apollo has set up your Apollo Review account\\\";s:4:\\\"body\\\";s:155:\\\"Hi prerna parekh,\\n\\nApollo has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:90:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/activate\\/29qQKPS22Vmr69YdsclCwKaSdPvisDjokeN6p033xrPIQuXt\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"c34536c3-cc60-46b0-9270-39884cfeb6a8\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795853058, 1795853058),
(9, 'default', '{\"uuid\":\"1fa5e398-9d4b-4b91-b786-2e08b00ba087\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:38:\\\"A complimentary benefit has been added\\\";s:4:\\\"body\\\";s:114:\\\"Hi Prerna Parekh,\\n\\nWe have added 1 additional QR campaign (5 days, 5 AI generations) to your account at no charge.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"cd396b94-150c-47d0-94d4-dc8561571fa4\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795853493, 1795853493),
(10, 'default', '{\"uuid\":\"4b5aa005-c08d-4afc-8755-b971f25a320d\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:38:\\\"A complimentary benefit has been added\\\";s:4:\\\"body\\\";s:114:\\\"Hi Prerna Parekh,\\n\\nWe have added 1 additional QR campaign (5 days, 5 AI generations) to your account at no charge.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"cd396b94-150c-47d0-94d4-dc8561571fa4\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795853493, 1795853493),
(11, 'default', '{\"uuid\":\"6440199f-a2a5-4556-b1af-734cae4dbd63\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:35:\\\"Your subscription has been extended\\\";s:4:\\\"body\\\";s:124:\\\"Hi Prerna Parekh,\\n\\nGood news — your subscription for \\\"prerna — Main QR\\\" has been extended. New expiry date: 10 Dec 2026.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:46:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/subscriptions\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"0d06deb4-c9d1-4a21-9b6f-eb59f0222447\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795853611, 1795853611),
(12, 'default', '{\"uuid\":\"0703b4cd-5ff5-4f99-81de-4f125f4b7c94\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:35:\\\"Your subscription has been extended\\\";s:4:\\\"body\\\";s:124:\\\"Hi Prerna Parekh,\\n\\nGood news — your subscription for \\\"prerna — Main QR\\\" has been extended. New expiry date: 10 Dec 2026.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:46:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/subscriptions\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"0d06deb4-c9d1-4a21-9b6f-eb59f0222447\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795853611, 1795853611),
(13, 'default', '{\"uuid\":\"4d52e43d-49f2-4c8f-aee2-0762878ecb93\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:22:\\\"AI allowance increased\\\";s:4:\\\"body\\\";s:92:\\\"Hi Prerna Parekh,\\n\\n12500 additional AI generations have been added for \\\"prerna — Main QR\\\".\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"0ef47e68-03cc-4d20-b868-ff3e01eb3dc1\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1795853670, 1795853670),
(14, 'default', '{\"uuid\":\"68d11f2a-9325-4527-80ea-9f86901386c5\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:22:\\\"AI allowance increased\\\";s:4:\\\"body\\\";s:92:\\\"Hi Prerna Parekh,\\n\\n12500 additional AI generations have been added for \\\"prerna — Main QR\\\".\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"0ef47e68-03cc-4d20-b868-ff3e01eb3dc1\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1795853670, 1795853670),
(15, 'default', '{\"uuid\":\"19eafd0c-3eeb-4a3d-ae74-27f4b627eceb\",\"displayName\":\"App\\\\Jobs\\\\GenerateReportExport\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":600,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\GenerateReportExport\",\"command\":\"O:29:\\\"App\\\\Jobs\\\\GenerateReportExport\\\":12:{s:7:\\\"timeout\\\";i:600;s:8:\\\"exportId\\\";i:1;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"}}', 0, NULL, 1795853860, 1795853860),
(16, 'default', '{\"uuid\":\"f0d5406d-32cd-4017-8926-8983a0a60310\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:1;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-1\\\";\"}}}', 0, NULL, 1796031934, 1796031934),
(17, 'default', '{\"uuid\":\"ce6ed7df-aef3-44f2-82ed-06ab867c0696\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:31:\\\"prerna became a paying customer\\\";s:4:\\\"body\\\";s:28:\\\"prerna completed a purchase.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"6896824f-fc76-4548-a738-df0f3d7fd12a\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796031934, 1796031934),
(18, 'default', '{\"uuid\":\"31837c20-3f7c-4734-8033-d5f764f6319a\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:31:\\\"prerna became a paying customer\\\";s:4:\\\"body\\\";s:28:\\\"prerna completed a purchase.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"6896824f-fc76-4548-a738-df0f3d7fd12a\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796031934, 1796031934),
(19, 'default', '{\"uuid\":\"45bad091-d2c8-48e2-82e0-ef606186a069\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:163:\\\"Hi Prerna Parekh,\\n\\nThank you! Order ORD-261130-N4YXJE for ₹149.00 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"a4ad4b76-ec9f-40e1-ba94-8adc1c969892\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796031934, 1796031934),
(20, 'default', '{\"uuid\":\"262b37ca-a73c-4580-a614-421958703970\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:163:\\\"Hi Prerna Parekh,\\n\\nThank you! Order ORD-261130-N4YXJE for ₹149.00 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"a4ad4b76-ec9f-40e1-ba94-8adc1c969892\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796031934, 1796031934),
(21, 'default', '{\"uuid\":\"9615e190-21e7-49f6-aa0b-084c08abd56e\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:67:\\\"Your subscription for service center — Main QR expires in 28 days\\\";s:4:\\\"body\\\";s:192:\\\"Hi Prerna Parekh,\\n\\nYour Apollo Review subscription for \\\"service center — Main QR\\\" expires on 30 Dec 2026. Renew to keep AI review drafting active. Your printed QR code never needs replacing.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:59:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/checkout?plan=1&campaign=2\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"a12742ab-05c6-4cf7-b02f-0523cd77d5df\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796121544, 1796121544),
(22, 'default', '{\"uuid\":\"5ee82ca2-d261-447c-a000-400c5dbb6e59\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:67:\\\"Your subscription for service center — Main QR expires in 28 days\\\";s:4:\\\"body\\\";s:192:\\\"Hi Prerna Parekh,\\n\\nYour Apollo Review subscription for \\\"service center — Main QR\\\" expires on 30 Dec 2026. Renew to keep AI review drafting active. Your printed QR code never needs replacing.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:59:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/checkout?plan=1&campaign=2\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"a12742ab-05c6-4cf7-b02f-0523cd77d5df\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796121544, 1796121544),
(23, 'default', '{\"uuid\":\"b58d5382-db98-4514-8f15-868de4cb6ea9\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:2;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-2\\\";\"}}}', 0, NULL, 1796122943, 1796122943),
(24, 'default', '{\"uuid\":\"0a966dbc-204b-472e-b6a0-d30cb6daa104\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:32:\\\"New commission pending: ₹25.25\\\";s:4:\\\"body\\\";s:109:\\\"A commission of ₹25.25 was recorded for prerna. It becomes available after 16 Dec 2026, subject to refunds.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"dccf8129-d477-4e02-87bf-25ea810bdc8c\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796122943, 1796122943),
(25, 'default', '{\"uuid\":\"0005c07c-3738-4b26-ad15-e22d37a0e691\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:32:\\\"New commission pending: ₹25.25\\\";s:4:\\\"body\\\";s:109:\\\"A commission of ₹25.25 was recorded for prerna. It becomes available after 16 Dec 2026, subject to refunds.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"dccf8129-d477-4e02-87bf-25ea810bdc8c\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796122943, 1796122943),
(26, 'default', '{\"uuid\":\"8c57f790-7caa-49f4-893a-0a06523d4964\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:18:\\\"Renewal successful\\\";s:4:\\\"body\\\";s:125:\\\"Hi Prerna Parekh,\\n\\nYour renewal (order ORD-261201-CLDEGF, ₹149.00) was successful. Your existing QR code continues to work.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"4b9e060c-433f-4c47-9138-c5cd7b643d2e\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796122943, 1796122943),
(27, 'default', '{\"uuid\":\"0eb303b3-646e-42b3-97b2-c9ad452b82f6\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:18:\\\"Renewal successful\\\";s:4:\\\"body\\\";s:125:\\\"Hi Prerna Parekh,\\n\\nYour renewal (order ORD-261201-CLDEGF, ₹149.00) was successful. Your existing QR code continues to work.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"4b9e060c-433f-4c47-9138-c5cd7b643d2e\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796122943, 1796122943),
(28, 'default', '{\"uuid\":\"1a4b19c0-b64b-4880-be31-268bc766539e\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:3;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-3\\\";\"}}}', 0, NULL, 1796199861, 1796199861),
(29, 'default', '{\"uuid\":\"1082dacc-1f0b-4435-8b73-f1af6b4220db\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:32:\\\"New commission pending: ₹25.25\\\";s:4:\\\"body\\\";s:109:\\\"A commission of ₹25.25 was recorded for prerna. It becomes available after 17 Dec 2026, subject to refunds.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"ba3f93ba-c238-4d37-a12a-5f8fb52b2aa7\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796199861, 1796199861),
(30, 'default', '{\"uuid\":\"d1636443-a269-44c1-a93e-e609a10b5645\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:32:\\\"New commission pending: ₹25.25\\\";s:4:\\\"body\\\";s:109:\\\"A commission of ₹25.25 was recorded for prerna. It becomes available after 17 Dec 2026, subject to refunds.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"ba3f93ba-c238-4d37-a12a-5f8fb52b2aa7\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796199861, 1796199861),
(31, 'default', '{\"uuid\":\"ebd575f6-820c-4a84-902d-af12e55221f3\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:163:\\\"Hi Prerna Parekh,\\n\\nThank you! Order ORD-261202-W7JIMW for ₹149.00 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"9a044cb9-1d37-4bfa-a870-ec92f2520f3a\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796199861, 1796199861),
(32, 'default', '{\"uuid\":\"4e40d3c8-2faa-4cc8-9e63-e79f77888c71\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:4;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:163:\\\"Hi Prerna Parekh,\\n\\nThank you! Order ORD-261202-W7JIMW for ₹149.00 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"9a044cb9-1d37-4bfa-a870-ec92f2520f3a\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796199861, 1796199861),
(33, 'default', '{\"uuid\":\"30cf5844-b1c0-4fe2-a5d5-debaff83bd8c\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:7;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Apollo has set up your Apollo Review account\\\";s:4:\\\"body\\\";s:152:\\\"Hi Priya Shah,\\n\\nApollo has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:90:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/activate\\/zqR5RbtU2OInxOrbLqYcpf3HduVCqEkkw7vnZ2FW6tXO1e5a\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"8ba0df7a-0682-4a32-893d-46633e7cecf0\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796203872, 1796203872),
(34, 'default', '{\"uuid\":\"57549d36-3f0c-4bf2-9985-26a784bb6adf\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:7;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:44:\\\"Apollo has set up your Apollo Review account\\\";s:4:\\\"body\\\";s:152:\\\"Hi Priya Shah,\\n\\nApollo has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:90:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/activate\\/zqR5RbtU2OInxOrbLqYcpf3HduVCqEkkw7vnZ2FW6tXO1e5a\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"8ba0df7a-0682-4a32-893d-46633e7cecf0\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796203872, 1796203872),
(35, 'default', '{\"uuid\":\"3d267a4c-f2d3-4f78-a413-cbd4a9da62a1\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:4;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-4\\\";\"}}}', 0, NULL, 1796205551, 1796205551),
(36, 'default', '{\"uuid\":\"a6b40ecf-66fb-4722-8a09-d06ff97eb27a\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:47:\\\"Purchase completed for Royal Glow Beauty Studio\\\";s:4:\\\"body\\\";s:107:\\\"Order ORD-261202-AXNDRI (₹119.20) for Royal Glow Beauty Studio is complete and the entitlement is active.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:48:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/reseller\\/orders\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"d36afff5-7bf3-41c2-b867-9fe9850f6824\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796205551, 1796205551);
INSERT INTO `jobs` (`id`, `queue`, `payload`, `attempts`, `reserved_at`, `available_at`, `created_at`) VALUES
(37, 'default', '{\"uuid\":\"53cd0070-0f81-447d-8c58-0fb26f6e9195\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:47:\\\"Purchase completed for Royal Glow Beauty Studio\\\";s:4:\\\"body\\\";s:107:\\\"Order ORD-261202-AXNDRI (₹119.20) for Royal Glow Beauty Studio is complete and the entitlement is active.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:48:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/reseller\\/orders\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"d36afff5-7bf3-41c2-b867-9fe9850f6824\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796205551, 1796205551),
(38, 'default', '{\"uuid\":\"77e97482-cdd9-45b8-aa20-832942f23dd1\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:49:\\\"Royal Glow Beauty Studio became a paying customer\\\";s:4:\\\"body\\\";s:46:\\\"Royal Glow Beauty Studio completed a purchase.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"e79e2ed2-d828-42e7-865e-a93420f00304\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796205551, 1796205551),
(39, 'default', '{\"uuid\":\"56873d8e-7a8e-46a8-a944-ecf7b4866e9a\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:49:\\\"Royal Glow Beauty Studio became a paying customer\\\";s:4:\\\"body\\\";s:46:\\\"Royal Glow Beauty Studio completed a purchase.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"e79e2ed2-d828-42e7-865e-a93420f00304\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796205551, 1796205551),
(40, 'default', '{\"uuid\":\"94159fa0-a903-44d2-80dd-6775ccf8afea\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:7;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:160:\\\"Hi Priya Shah,\\n\\nThank you! Order ORD-261202-AXNDRI for ₹119.20 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"7ce61931-1b08-4f0e-b009-814006f87193\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796205551, 1796205551),
(41, 'default', '{\"uuid\":\"8a8307c6-0bcf-48bd-a9ee-fa6cbb87940d\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:7;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:160:\\\"Hi Priya Shah,\\n\\nThank you! Order ORD-261202-AXNDRI for ₹119.20 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"7ce61931-1b08-4f0e-b009-814006f87193\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796205551, 1796205551),
(42, 'default', '{\"uuid\":\"4097902e-87a1-4cc0-85be-8cb59b0f2810\",\"displayName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":5,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":\"30,120,600\",\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"App\\\\Jobs\\\\RenderAndEmailInvoice\",\"command\":\"O:30:\\\"App\\\\Jobs\\\\RenderAndEmailInvoice\\\":13:{s:5:\\\"tries\\\";i:5;s:7:\\\"backoff\\\";a:3:{i:0;i:30;i:1;i:120;i:2;i:600;}s:9:\\\"invoiceId\\\";i:5;s:3:\\\"job\\\";N;s:10:\\\"connection\\\";N;s:5:\\\"queue\\\";N;s:5:\\\"delay\\\";N;s:11:\\\"afterCommit\\\";N;s:10:\\\"middleware\\\";a:0:{}s:7:\\\"chained\\\";a:0:{}s:15:\\\"chainConnection\\\";N;s:10:\\\"chainQueue\\\";N;s:19:\\\"chainCatchCallbacks\\\";N;}\"},\"illuminate:log:context\":{\"data\":[],\"hidden\":{\"laravel_unique_job_cache_store\":\"s:8:\\\"database\\\";\",\"laravel_unique_job_key\":\"s:65:\\\"laravel_unique_job:App\\\\Jobs\\\\RenderAndEmailInvoice:invoice-email-5\\\";\"}}}', 0, NULL, 1796292913, 1796292913),
(43, 'default', '{\"uuid\":\"147556ad-a902-46ba-9e03-3195fd947621\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:38:\\\"Purchase completed for Prime Auto Care\\\";s:4:\\\"body\\\";s:98:\\\"Order ORD-261203-RPBTCO (₹119.20) for Prime Auto Care is complete and the entitlement is active.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:48:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/reseller\\/orders\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"efce909f-55ea-4a4f-b6d3-7fe5e9eb574e\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796292913, 1796292913),
(44, 'default', '{\"uuid\":\"e29f663b-b137-441d-a94a-151b867a011b\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:38:\\\"Purchase completed for Prime Auto Care\\\";s:4:\\\"body\\\";s:98:\\\"Order ORD-261203-RPBTCO (₹119.20) for Prime Auto Care is complete and the entitlement is active.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:48:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/reseller\\/orders\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"efce909f-55ea-4a4f-b6d3-7fe5e9eb574e\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796292913, 1796292913),
(45, 'default', '{\"uuid\":\"e545e42f-b98a-47df-a7ef-a7773c62112a\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Prime Auto Care became a paying customer\\\";s:4:\\\"body\\\";s:37:\\\"Prime Auto Care completed a purchase.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"9573e022-1193-4aff-8694-f86f30dc4c53\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796292913, 1796292913),
(46, 'default', '{\"uuid\":\"5af29852-ada0-4205-ae56-dda2e0ab2c7b\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:23:\\\"App\\\\Models\\\\ResellerUser\\\";s:2:\\\"id\\\";a:1:{i:0;i:1;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Prime Auto Care became a paying customer\\\";s:4:\\\"body\\\";s:37:\\\"Prime Auto Care completed a purchase.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";N;s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"9573e022-1193-4aff-8694-f86f30dc4c53\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796292913, 1796292913),
(47, 'default', '{\"uuid\":\"f34cf8bb-cf1d-40eb-923c-da20eb3d9eb5\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:9;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:161:\\\"Hi Rahul Mehta,\\n\\nThank you! Order ORD-261203-RPBTCO for ₹119.20 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"6d583c8f-c5af-423e-ab74-b918aa150054\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:4:\\\"mail\\\";}}\"}}', 0, NULL, 1796292913, 1796292913),
(48, 'default', '{\"uuid\":\"c8822c10-511f-4587-923d-165542a1aa0d\",\"displayName\":\"App\\\\Notifications\\\\TemplateNotification\",\"job\":\"Illuminate\\\\Queue\\\\CallQueuedHandler@call\",\"maxTries\":null,\"maxExceptions\":null,\"failOnTimeout\":false,\"backoff\":null,\"timeout\":null,\"retryUntil\":null,\"data\":{\"commandName\":\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\",\"command\":\"O:48:\\\"Illuminate\\\\Notifications\\\\SendQueuedNotifications\\\":3:{s:11:\\\"notifiables\\\";O:45:\\\"Illuminate\\\\Contracts\\\\Database\\\\ModelIdentifier\\\":5:{s:5:\\\"class\\\";s:15:\\\"App\\\\Models\\\\User\\\";s:2:\\\"id\\\";a:1:{i:0;i:9;}s:9:\\\"relations\\\";a:0:{}s:10:\\\"connection\\\";s:5:\\\"mysql\\\";s:15:\\\"collectionClass\\\";N;}s:12:\\\"notification\\\";O:38:\\\"App\\\\Notifications\\\\TemplateNotification\\\":6:{s:7:\\\"subject\\\";s:40:\\\"Payment received — subscription active\\\";s:4:\\\"body\\\";s:161:\\\"Hi Rahul Mehta,\\n\\nThank you! Order ORD-261203-RPBTCO for ₹119.20 is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.\\\";s:8:\\\"channels\\\";a:2:{i:0;s:4:\\\"mail\\\";i:1;s:8:\\\"database\\\";}s:9:\\\"actionUrl\\\";s:40:\\\"https:\\/\\/getdemo.in\\/apollo_review\\/billing\\\";s:11:\\\"attachments\\\";a:0:{}s:2:\\\"id\\\";s:36:\\\"6d583c8f-c5af-423e-ab74-b918aa150054\\\";}s:8:\\\"channels\\\";a:1:{i:0;s:8:\\\"database\\\";}}\"}}', 0, NULL, 1796292913, 1796292913);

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
(9, '2026_11_30_000001_add_pretty_qr_urls_and_review_text', 4);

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
(1, 'reseller_application_received', 'rs_app:1', 'shahkrunal83@gmail.com', '2026-11-27 11:40:57'),
(2, 'reseller_approved', 'rs_approved:1', 'shahkrunal83@gmail.com', '2026-11-27 12:06:46'),
(3, 'customer_invitation', 'invite:5', 'angelrathod96@gmail.com', '2026-11-27 12:10:08'),
(4, 'customer_invitation', 'invite:5:1795853058', 'angelrathod96@gmail.com', '2026-11-28 08:04:18'),
(5, 'complimentary_granted', 'comp_qr:1', 'dev5.apolloinfotech@gmail.com', '2026-11-28 08:11:33'),
(6, 'subscription_extended', 'sub_ext:1', 'dev5.apolloinfotech@gmail.com', '2026-11-28 08:13:31'),
(7, 'ai_allowance_increased', 'ai_grant:1:1795853670', 'dev5.apolloinfotech@gmail.com', '2026-11-28 08:14:30'),
(8, 'reseller_customer_converted', 'rs_converted:4', 'shahkrunal83@gmail.com', '2026-11-30 09:45:34'),
(9, 'subscription_purchased', 'order_done_c:4', 'dev5.apolloinfotech@gmail.com', '2026-11-30 09:45:34'),
(10, 'subscription_renewal_reminder', 'rs_manual_remind:2:2026-12-01', 'dev5.apolloinfotech@gmail.com', '2026-12-01 10:39:04'),
(11, 'reseller_commission_pending', 'comm_pending:1', 'shahkrunal83@gmail.com', '2026-12-01 11:02:23'),
(12, 'renewal_successful', 'order_done_c:7', 'dev5.apolloinfotech@gmail.com', '2026-12-01 11:02:23'),
(13, 'reseller_commission_pending', 'comm_pending:2', 'shahkrunal83@gmail.com', '2026-12-02 08:24:21'),
(14, 'subscription_purchased', 'order_done_c:9', 'dev5.apolloinfotech@gmail.com', '2026-12-02 08:24:21'),
(15, 'customer_invitation', 'invite:7', 'priya.shah.demo@example.com', '2026-12-02 09:31:12'),
(16, 'reseller_purchase_completed', 'order_done_r:10', 'shahkrunal83@gmail.com', '2026-12-02 09:59:11'),
(17, 'reseller_customer_converted', 'rs_converted:7', 'shahkrunal83@gmail.com', '2026-12-02 09:59:11'),
(18, 'subscription_purchased', 'order_done_c:10', 'priya.shah.demo@example.com', '2026-12-02 09:59:11'),
(19, 'reseller_purchase_completed', 'order_done_r:11', 'shahkrunal83@gmail.com', '2026-12-03 10:15:13'),
(20, 'reseller_customer_converted', 'rs_converted:10', 'shahkrunal83@gmail.com', '2026-12-03 10:15:13'),
(21, 'subscription_purchased', 'order_done_c:11', 'angelrathod96@gmail.com', '2026-12-03 10:15:13');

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
(43, 'ai_budget_alert', 'admin', 'AI cost alert ({{period}})', 'AI spend {{period}} is ₹{{spent}}, reaching the alert threshold of ₹{{limit}}.', '[\"mail\", \"database\"]', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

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
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `number`, `business_account_id`, `reseller_id`, `purchaser_type`, `channel`, `payment_method`, `status`, `billing_snapshot`, `shipping_snapshot`, `place_of_supply`, `is_interstate`, `is_b2b`, `coupon_id`, `gross_amount`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `shipping_amount`, `refunded_amount`, `auto_renew_requested`, `gateway_order_id`, `paid_at`, `fulfilled_at`, `created_at`, `updated_at`) VALUES
(2, 'ORD-261130-UGMHFI', 4, 1, 'customer', 'reseller_referral', 'gateway', 'pending_payment', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 1, 'order_U6LFQ1nD9EKsgc', NULL, NULL, '2026-11-30 09:41:06', '2026-11-30 09:44:26'),
(4, 'ORD-261130-N4YXJE', 4, 1, 'customer', 'reseller_referral', 'gateway', 'fulfilled', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 1, 'order_U6LFuNYVvXvyhG', '2026-11-30 09:45:34', '2026-11-30 09:45:34', '2026-11-30 09:44:53', '2026-11-30 09:45:34'),
(7, 'ORD-261201-CLDEGF', 4, 1, 'customer', 'reseller_referral', 'gateway', 'fulfilled', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 1, 'order_U6l6HAyyv7JMoF', '2026-12-01 11:02:23', '2026-12-01 11:02:23', '2026-12-01 11:01:48', '2026-12-01 11:02:23'),
(9, 'ORD-261202-W7JIMW', 4, 1, 'customer', 'reseller_referral', 'gateway', 'fulfilled', '{\"city\": \"Nadiad\", \"email\": \"dev5.apolloinfotech@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9876543210\", \"address\": \"Shop No. 12, Green Park, Nadiad - 387001\", \"country\": \"India\", \"pin_code\": \"387001\", \"legal_name\": \"Shree Motors\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 0, 12627, 1137, 1136, 0, 14900, 0, 0, 1, 'order_U76wEaxnOZV5EG', '2026-12-02 08:24:21', '2026-12-02 08:24:21', '2026-12-02 08:23:33', '2026-12-02 08:24:21'),
(10, 'ORD-261202-AXNDRI', 7, 1, 'reseller', 'reseller_referral', 'gateway', 'fulfilled', '{\"city\": \"Ahmedabad\", \"email\": \"shahkrunal83@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380060\", \"legal_name\": \"Apollo\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 2980, 10102, 909, 909, 0, 11920, 0, 0, 0, 'order_U78YbFz1F1sDF9', '2026-12-02 09:59:11', '2026-12-02 09:59:11', '2026-12-02 09:58:34', '2026-12-02 09:59:11'),
(11, 'ORD-261203-RPBTCO', 10, 1, 'reseller', 'reseller_referral', 'gateway', 'fulfilled', '{\"city\": \"Ahmedabad\", \"email\": \"shahkrunal83@gmail.com\", \"gstin\": null, \"state\": \"Gujarat\", \"mobile\": \"9824773136\", \"address\": \"1, anurag flat,\", \"country\": \"India\", \"pin_code\": \"380060\", \"legal_name\": \"Apollo\", \"state_code\": \"24\", \"is_registered\": false}', NULL, '24', 0, 0, NULL, 14900, 2980, 10102, 909, 909, 0, 11920, 0, 0, 0, 'order_U7XMhkntpNfwRf', '2026-12-03 10:15:12', '2026-12-03 10:15:13', '2026-12-03 10:14:38', '2026-12-03 10:15:13');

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
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `item_type`, `item_id`, `subscription_id`, `review_campaign_id`, `description`, `tax_category_code`, `hsn_sac`, `quantity`, `unit_price`, `gst_rate`, `gross_amount`, `discount_amount`, `taxable_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `meta`, `fulfilled_at`, `created_at`, `updated_at`) VALUES
(2, 2, 'subscription_new', 1, NULL, 2, 'Monthly — Apollo Review subscription (30 days) for QR \"service center — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '{\"plan_code\": \"monthly\", \"regular_price\": 14900}', NULL, '2026-11-30 09:41:06', '2026-11-30 09:41:06'),
(4, 4, 'subscription_new', 1, 2, 2, 'Monthly — Apollo Review subscription (30 days) for QR \"service center — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '{\"plan_code\": \"monthly\", \"regular_price\": 14900}', '2026-11-30 09:45:34', '2026-11-30 09:44:53', '2026-11-30 09:45:34'),
(7, 7, 'subscription_renewal', 1, 2, 2, 'Monthly — Apollo Review subscription (30 days) for QR \"service center — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '{\"plan_code\": \"monthly\", \"regular_price\": 14900}', '2026-12-01 11:02:23', '2026-12-01 11:01:48', '2026-12-01 11:02:23'),
(9, 9, 'subscription_new', 1, 1, 1, 'Monthly — Apollo Review subscription (30 days) for QR \"prerna — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 0, 12627, 1137, 1136, 0, 14900, '{\"plan_code\": \"monthly\", \"regular_price\": 14900}', '2026-12-02 08:24:21', '2026-12-02 08:23:33', '2026-12-02 08:24:21'),
(10, 10, 'subscription_new', 1, 3, 3, 'Monthly — Apollo Review subscription (30 days) for QR \"Royal Glow Beauty Studio — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 2980, 10102, 909, 909, 0, 11920, '{\"plan_code\": \"monthly\", \"regular_price\": 14900, \"paid_by_reseller\": true, \"reseller_discount\": 2980}', '2026-12-02 09:59:11', '2026-12-02 09:58:34', '2026-12-02 09:59:11'),
(11, 11, 'subscription_new', 1, 4, 4, 'Monthly — Apollo Review subscription (30 days) for QR \"Prime Auto Care — Main QR\"', 'saas', '998314', 1, 14900, 18.00, 14900, 2980, 10102, 909, 909, 0, 11920, '{\"plan_code\": \"monthly\", \"regular_price\": 14900, \"paid_by_reseller\": true, \"reseller_discount\": 2980}', '2026-12-03 10:15:13', '2026-12-03 10:14:38', '2026-12-03 10:15:13');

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
(1, 4, 'razorpay', 'pay_U6LGAN54xmoeb8', 'order_U6LFuNYVvXvyhG', NULL, 14900, 'INR', 'captured', 'card', 298, 0, 0, '2026-11-30 04:15:10', '{\"id\": \"pay_U6LGAN54xmoeb8\", \"fee\": 298, \"tax\": 0, \"bank\": null, \"amount\": 14900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_U6LFuNYVvXvyhG\", \"created_at\": 1796031910}', '2026-11-30 09:45:34', '2026-11-30 09:45:34'),
(2, 7, 'razorpay', 'pay_U6l6VaCeIiaDiv', 'order_U6l6HAyyv7JMoF', NULL, 14900, 'INR', 'captured', 'card', 298, 0, 0, '2026-12-01 05:32:03', '{\"id\": \"pay_U6l6VaCeIiaDiv\", \"fee\": 298, \"tax\": 0, \"bank\": null, \"amount\": 14900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_U6l6HAyyv7JMoF\", \"created_at\": 1796122923}', '2026-12-01 11:02:23', '2026-12-01 11:02:23'),
(3, 9, 'razorpay', 'pay_U76wZXqbu1ZH1b', 'order_U76wEaxnOZV5EG', NULL, 14900, 'INR', 'captured', 'card', 298, 0, 0, '2026-12-02 02:53:54', '{\"id\": \"pay_U76wZXqbu1ZH1b\", \"fee\": 298, \"tax\": 0, \"bank\": null, \"amount\": 14900, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_U76wEaxnOZV5EG\", \"created_at\": 1796199834}', '2026-12-02 08:24:21', '2026-12-02 08:24:21'),
(4, 10, 'razorpay', 'pay_U78Yq5obX6NgO1', 'order_U78YbFz1F1sDF9', NULL, 11920, 'INR', 'captured', 'card', 239, 0, 0, '2026-12-02 04:28:49', '{\"id\": \"pay_U78Yq5obX6NgO1\", \"fee\": 239, \"tax\": 0, \"bank\": null, \"amount\": 11920, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_U78YbFz1F1sDF9\", \"created_at\": 1796205529}', '2026-12-02 09:59:11', '2026-12-02 09:59:11'),
(5, 11, 'razorpay', 'pay_U7XMunwTuXRBYe', 'order_U7XMhkntpNfwRf', NULL, 11920, 'INR', 'captured', 'card', 239, 0, 0, '2026-12-03 04:44:53', '{\"id\": \"pay_U7XMunwTuXRBYe\", \"fee\": 239, \"tax\": 0, \"bank\": null, \"amount\": 11920, \"method\": \"card\", \"status\": \"captured\", \"wallet\": null, \"currency\": \"INR\", \"order_id\": \"order_U7XMhkntpNfwRf\", \"created_at\": 1796292893}', '2026-12-03 10:15:12', '2026-12-03 10:15:12');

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
  `review_campaign_id` bigint(20) UNSIGNED NOT NULL,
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
  `accepted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `policy_acceptances`
--

INSERT INTO `policy_acceptances` (`id`, `user_type`, `user_id`, `policy_page_id`, `policy_version_id`, `context`, `ip`, `accepted_at`) VALUES
(1, 'customer', 1, 1, 1, 'signup', '127.0.0.1', '2026-11-24 12:25:38'),
(2, 'customer', 1, 2, 2, 'signup', '127.0.0.1', '2026-11-24 12:25:38'),
(3, 'customer', 2, 1, 1, 'signup', '49.36.65.114', '2026-11-26 11:43:33'),
(4, 'customer', 2, 2, 2, 'signup', '49.36.65.114', '2026-11-26 11:43:33'),
(5, 'customer', 3, 1, 1, 'signup', '49.36.65.114', '2026-11-26 11:49:19'),
(6, 'customer', 3, 2, 2, 'signup', '49.36.65.114', '2026-11-26 11:49:19'),
(7, 'customer', 4, 1, 1, 'signup', '49.36.65.114', '2026-11-26 12:16:00'),
(8, 'customer', 4, 2, 2, 'signup', '49.36.65.114', '2026-11-26 12:16:00'),
(9, 'reseller', 1, 1, 1, 'reseller_signup', '49.36.65.114', '2026-11-27 11:40:57'),
(10, 'reseller', 1, 2, 2, 'reseller_signup', '49.36.65.114', '2026-11-27 11:40:57'),
(11, 'reseller', 1, 13, 13, 'reseller_signup', '49.36.65.114', '2026-11-27 11:40:57'),
(12, 'reseller', 1, 14, 14, 'reseller_signup', '49.36.65.114', '2026-11-27 11:40:57'),
(13, 'customer', 4, 1, 1, 'checkout', '152.59.0.253', '2026-11-30 09:41:06'),
(14, 'customer', 4, 3, 3, 'checkout', '152.59.0.253', '2026-11-30 09:41:06'),
(15, 'customer', 4, 5, 5, 'checkout', '152.59.0.253', '2026-11-30 09:41:06'),
(16, 'customer', 4, 1, 1, 'checkout', '152.59.0.253', '2026-11-30 09:44:53'),
(17, 'customer', 4, 3, 3, 'checkout', '152.59.0.253', '2026-11-30 09:44:53'),
(18, 'customer', 4, 5, 5, 'checkout', '152.59.0.253', '2026-11-30 09:44:53'),
(19, 'customer', 6, 1, 1, 'signup', '152.59.0.253', '2026-11-30 10:39:35'),
(20, 'customer', 6, 2, 2, 'signup', '152.59.0.253', '2026-11-30 10:39:35'),
(21, 'customer', 4, 1, 1, 'checkout', '152.59.5.227', '2026-12-01 11:01:48'),
(22, 'customer', 4, 3, 3, 'checkout', '152.59.5.227', '2026-12-01 11:01:48'),
(23, 'customer', 4, 5, 5, 'checkout', '152.59.5.227', '2026-12-01 11:01:48'),
(24, 'customer', 4, 1, 1, 'checkout', '152.59.3.117', '2026-12-02 08:23:33'),
(25, 'customer', 4, 3, 3, 'checkout', '152.59.3.117', '2026-12-02 08:23:33'),
(26, 'customer', 4, 5, 5, 'checkout', '152.59.3.117', '2026-12-02 08:23:33'),
(27, 'customer', 8, 1, 1, 'signup', '103.1.100.226', '2026-12-02 11:40:38'),
(28, 'customer', 8, 2, 2, 'signup', '103.1.100.226', '2026-12-02 11:40:38'),
(29, 'customer', 9, 1, 1, 'signup', '152.59.1.80', '2026-12-03 10:31:18'),
(30, 'customer', 9, 2, 2, 'signup', '152.59.1.80', '2026-12-03 10:31:18');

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
(1, 'Terms and Conditions', 'terms-and-conditions', 1, 1, 1, 1, 1, 1, NULL, NULL, 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'Privacy Policy', 'privacy-policy', 2, 1, 1, 1, 1, 0, NULL, NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'Refund and Cancellation Policy', 'refund-and-cancellation-policy', 3, 1, 1, 0, 0, 1, NULL, NULL, 2, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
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
(17, 17, 1, '<p><strong>Draft template — pending legal review.</strong> This Reseller Wallet and Wholesale Purchase Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-24', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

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
(1, 1, 1, 'superseded', NULL, NULL, '2026-11-26 12:49:42', '2026-11-26 12:23:55', '2026-11-28 08:27:19'),
(2, 1, 2, 'superseded', NULL, NULL, '2026-11-28 08:27:19', '2026-11-26 12:49:43', '2026-11-28 08:51:31'),
(3, 1, 3, 'superseded', NULL, NULL, '2026-11-28 08:51:31', '2026-11-28 08:27:19', '2026-11-28 08:56:26'),
(4, 1, 4, 'superseded', NULL, NULL, '2026-11-28 08:56:26', '2026-11-28 08:51:31', '2026-11-28 08:56:58'),
(5, 1, 5, 'superseded', NULL, NULL, '2026-11-28 08:56:58', '2026-11-28 08:56:27', '2026-11-28 09:07:18'),
(6, 1, 6, 'superseded', NULL, NULL, '2026-11-28 09:07:18', '2026-11-28 08:56:58', '2026-11-30 09:54:57'),
(7, 1, 7, 'superseded', NULL, NULL, '2026-11-30 09:54:57', '2026-11-28 09:07:18', '2026-12-01 12:21:08'),
(8, 2, 1, 'superseded', NULL, NULL, '2026-11-30 09:53:04', '2026-11-30 09:17:52', '2026-11-30 09:53:43'),
(9, 2, 2, 'superseded', NULL, NULL, '2026-11-30 09:53:43', '2026-11-30 09:53:33', '2026-12-02 09:01:04'),
(10, 2, 3, 'published', NULL, NULL, '2026-12-02 09:01:04', '2026-11-30 09:53:48', '2026-12-02 09:01:04'),
(11, 1, 8, 'superseded', NULL, NULL, '2026-12-01 12:21:08', '2026-11-30 09:55:45', '2026-12-02 09:01:48'),
(12, 2, 4, 'draft', NULL, NULL, NULL, '2026-12-02 09:01:07', '2026-12-02 09:01:07'),
(13, 1, 9, 'published', NULL, NULL, '2026-12-02 09:01:48', '2026-12-02 09:01:17', '2026-12-02 09:01:48'),
(14, 1, 10, 'draft', NULL, NULL, NULL, '2026-12-02 09:01:52', '2026-12-02 09:01:52'),
(15, 3, 1, 'published', NULL, NULL, '2026-12-02 09:58:19', '2026-12-02 09:57:08', '2026-12-02 09:58:19'),
(16, 3, 2, 'draft', NULL, NULL, NULL, '2026-12-02 09:58:19', '2026-12-02 09:58:19'),
(17, 4, 1, 'published', NULL, 'manual', '2026-12-03 10:14:25', '2026-12-03 10:10:51', '2026-12-03 10:14:25'),
(18, 4, 2, 'draft', NULL, 'manual', NULL, '2026-12-03 10:14:25', '2026-12-03 10:14:25');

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
(6, 1, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-26 12:49:39', '2026-11-26 12:49:39'),
(7, 1, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-26 12:49:39', '2026-11-26 12:49:39'),
(8, 1, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-26 12:49:39', '2026-11-26 12:49:39'),
(9, 1, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-26 12:49:39', '2026-11-26 12:49:39'),
(10, 1, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-26 12:49:39', '2026-11-26 12:49:39'),
(16, 2, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-28 08:27:08', '2026-11-28 08:27:08'),
(17, 2, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-28 08:27:08', '2026-11-28 08:27:08'),
(18, 2, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-28 08:27:08', '2026-11-28 08:27:08'),
(19, 2, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-28 08:27:08', '2026-11-28 08:27:08'),
(20, 2, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-28 08:27:08', '2026-11-28 08:27:08'),
(21, 3, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-28 08:27:19', '2026-11-28 08:27:19'),
(22, 3, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-28 08:27:19', '2026-11-28 08:27:19'),
(23, 3, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-28 08:27:19', '2026-11-28 08:27:19'),
(24, 3, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-28 08:27:19', '2026-11-28 08:27:19'),
(25, 3, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-28 08:27:19', '2026-11-28 08:27:19'),
(26, 4, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-28 08:51:31', '2026-11-28 08:55:07'),
(27, 4, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-28 08:51:31', '2026-11-28 08:55:07'),
(28, 4, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-28 08:51:31', '2026-11-28 08:55:07'),
(29, 4, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-28 08:51:31', '2026-11-28 08:55:07'),
(30, 4, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-28 08:51:31', '2026-11-28 08:55:07'),
(31, 5, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-28 08:56:27', '2026-11-28 08:56:27'),
(32, 5, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-28 08:56:27', '2026-11-28 08:56:27'),
(33, 5, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-28 08:56:27', '2026-11-28 08:56:27'),
(34, 5, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-28 08:56:27', '2026-11-28 08:56:27'),
(35, 5, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-28 08:56:27', '2026-11-28 08:56:27'),
(36, 6, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-28 08:56:58', '2026-11-28 08:56:58'),
(37, 6, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-28 08:56:58', '2026-11-28 08:56:58'),
(38, 6, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-28 08:56:58', '2026-11-28 08:56:58'),
(39, 6, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-28 08:56:58', '2026-11-28 08:56:58'),
(40, 6, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-28 08:56:58', '2026-11-28 08:56:58'),
(41, 7, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-28 09:07:18', '2026-11-28 09:07:18'),
(42, 7, 'Which service did you use today?', 'single_select', '[\"Product\", \"Service\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-28 09:07:18', '2026-11-28 09:07:18'),
(43, 7, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-28 09:07:18', '2026-11-28 09:07:18'),
(44, 7, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-28 09:07:18', '2026-11-28 09:07:18'),
(45, 7, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-28 09:07:18', '2026-11-28 09:07:18'),
(46, 7, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 6, 1, '[\"good\"]', 'template', '2026-11-30 08:20:34', '2026-11-30 08:20:34'),
(47, 7, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 7, 1, '[\"average\"]', 'template', '2026-11-30 08:20:34', '2026-11-30 08:20:34'),
(48, 7, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 8, 1, '[\"poor\"]', 'template', '2026-11-30 08:20:34', '2026-11-30 08:20:34'),
(49, 7, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 9, 1, '[\"poor\", \"average\"]', 'template', '2026-11-30 08:20:34', '2026-11-30 08:20:34'),
(55, 8, 'Which service did you use today?', 'single_select', '[\"General Service\", \"Repairs\", \"Body Work\", \"Car Wash\", \"Insurance Claims\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-30 09:53:00', '2026-11-30 09:53:00'),
(56, 8, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-30 09:53:00', '2026-11-30 09:53:00'),
(57, 8, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-30 09:53:00', '2026-11-30 09:53:00'),
(58, 8, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-30 09:53:00', '2026-11-30 09:53:00'),
(59, 8, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-30 09:53:00', '2026-11-30 09:53:00'),
(60, 9, 'Which service did you use today?', 'single_select', '[\"General Service\", \"Repairs\", \"Body Work\", \"Car Wash\", \"Insurance Claims\"]', NULL, NULL, 1, 1, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-11-30 09:53:33', '2026-11-30 09:53:33'),
(61, 9, 'How was your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, NULL, 'template', '2026-11-30 09:53:33', '2026-11-30 09:53:33'),
(62, 9, 'How would you describe our staff?', 'single_select', '[\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"]', NULL, NULL, 0, 0, 0, NULL, NULL, NULL, 5, 3, 1, NULL, 'template', '2026-11-30 09:53:33', '2026-11-30 09:53:33'),
(63, 9, 'What stood out about your visit?', 'multi_select', '[\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, NULL, 'template', '2026-11-30 09:53:33', '2026-11-30 09:53:33'),
(64, 9, 'Anything we could improve?', 'short_text', '[]', NULL, NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, NULL, 'template', '2026-11-30 09:53:33', '2026-11-30 09:53:33'),
(65, 9, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 6, 1, '[\"good\"]', 'template', '2026-11-30 09:53:39', '2026-11-30 09:53:39'),
(66, 9, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 7, 1, '[\"average\"]', 'template', '2026-11-30 09:53:39', '2026-11-30 09:53:39'),
(67, 9, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 8, 1, '[\"poor\"]', 'template', '2026-11-30 09:53:39', '2026-11-30 09:53:39'),
(68, 9, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 9, 1, '[\"poor\", \"average\"]', 'template', '2026-11-30 09:53:39', '2026-11-30 09:53:39'),
(74, 10, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 7, 1, '[\"good\"]', 'template', '2026-11-30 09:53:48', '2026-12-02 09:00:53'),
(75, 10, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 8, 1, '[\"average\"]', 'template', '2026-11-30 09:53:48', '2026-12-02 09:00:53'),
(76, 10, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 9, 1, '[\"poor\"]', 'template', '2026-11-30 09:53:48', '2026-12-02 09:00:53'),
(77, 10, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 10, 1, '[\"poor\", \"average\"]', 'template', '2026-11-30 09:53:48', '2026-12-02 09:00:53'),
(83, 11, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 1, 1, '[\"good\"]', 'template', '2026-11-30 09:55:45', '2026-12-01 12:20:44'),
(84, 11, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"average\"]', 'template', '2026-11-30 09:55:45', '2026-12-01 12:20:44'),
(85, 11, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"poor\"]', 'template', '2026-11-30 09:55:45', '2026-12-01 12:20:44'),
(86, 11, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 4, 1, '[\"poor\", \"average\"]', 'template', '2026-11-30 09:55:45', '2026-12-01 12:20:44'),
(87, 10, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-02 09:00:53', '2026-12-02 09:00:53'),
(93, 13, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-02 09:01:17', '2026-12-02 09:01:43'),
(94, 13, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-02 09:01:17', '2026-12-02 09:01:43'),
(95, 13, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-02 09:01:17', '2026-12-02 09:01:43'),
(96, 13, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-02 09:01:17', '2026-12-02 09:01:43'),
(97, 13, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-02 09:01:43', '2026-12-02 09:01:43'),
(98, 14, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-02 09:01:52', '2026-12-02 09:01:52'),
(99, 14, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-02 09:01:52', '2026-12-02 09:01:52'),
(100, 14, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-02 09:01:52', '2026-12-02 09:01:52'),
(101, 14, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-02 09:01:52', '2026-12-02 09:01:52'),
(102, 14, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-02 09:01:52', '2026-12-02 09:01:52'),
(103, 15, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-02 09:58:14', '2026-12-02 09:58:14'),
(104, 15, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-02 09:58:14', '2026-12-02 09:58:14'),
(105, 15, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-02 09:58:14', '2026-12-02 09:58:14'),
(106, 15, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-02 09:58:14', '2026-12-02 09:58:14'),
(107, 15, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-02 09:58:14', '2026-12-02 09:58:14'),
(108, 16, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-02 09:58:19', '2026-12-02 09:58:19'),
(109, 16, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-02 09:58:19', '2026-12-02 09:58:19'),
(110, 16, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-02 09:58:19', '2026-12-02 09:58:19'),
(111, 16, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-02 09:58:19', '2026-12-02 09:58:19'),
(112, 16, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-02 09:58:19', '2026-12-02 09:58:19'),
(113, 12, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(114, 12, 'What did you like about our service?', 'multi_select', '[\"Quality of work\", \"Friendly staff\", \"Reasonable pricing\", \"Quick service\", \"Genuine spare parts\"]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(115, 12, 'Which service did you appreciate the most?', 'single_select', '[\"Car servicing & repair\", \"Tyre & wheel care\", \"Battery replacement\", \"AC service & repair\", \"Car washing & detailing\"]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 3, 1, '[\"good\"]', 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(116, 12, 'What would have improved your experience with us?', 'multi_select', '[\"Faster service time\", \"More affordable pricing\", \"Better communication\", \"Expanded service options\", \"Improved waiting area\"]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 4, 1, '[\"average\"]', 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(117, 12, 'Which aspect could we enhance for you?', 'single_select', '[\"Service quality\", \"Customer support\", \"Appointment scheduling\", \"Genuine parts availability\", \"Billing process\"]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 5, 1, '[\"average\"]', 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(118, 12, 'What went wrong during your visit?', 'multi_select', '[\"Delayed service\", \"Unsatisfactory repairs\", \"Rude staff behavior\", \"Higher than expected cost\", \"Lack of genuine parts\"]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 6, 1, '[\"poor\"]', 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(119, 12, 'Which issue should we prioritize fixing?', 'single_select', '[\"Service delays\", \"Repair quality\", \"Customer communication\", \"Pricing transparency\", \"Facility cleanliness\"]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 7, 1, '[\"poor\"]', 'ai', '2026-12-03 08:47:40', '2026-12-03 08:47:40'),
(120, 17, 'How would you rate your overall experience?', 'star_rating', '[]', NULL, NULL, 1, 0, 0, NULL, NULL, NULL, 5, 1, 1, NULL, 'template', '2026-12-03 10:14:17', '2026-12-03 10:14:17'),
(121, 17, 'Glad you liked it! What did you like the most?', 'multi_select', '[\"Friendly staff\", \"Quality of service / product\", \"Quick service\", \"Value for money\", \"Cleanliness\", \"Overall experience\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 2, 1, '[\"good\"]', 'template', '2026-12-03 10:14:17', '2026-12-03 10:14:17'),
(122, 17, 'What would have made it a 5-star experience?', 'multi_select', '[\"Shorter waiting time\", \"Better staff support\", \"Better quality\", \"Better pricing\", \"Cleaner place\", \"Clearer communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 3, 1, '[\"average\"]', 'template', '2026-12-03 10:14:17', '2026-12-03 10:14:17'),
(123, 17, 'Sorry about that. What went wrong?', 'multi_select', '[\"Long waiting time\", \"Staff behaviour\", \"Quality of service / product\", \"Pricing\", \"Cleanliness\", \"Communication\"]', NULL, NULL, 0, 1, 0, NULL, NULL, NULL, 5, 4, 1, '[\"poor\"]', 'template', '2026-12-03 10:14:17', '2026-12-03 10:14:17'),
(124, 17, 'Please tell us a little more so we can improve', 'long_text', '[]', 'What happened and what should we do better?', NULL, 0, 0, 0, NULL, NULL, 500, 5, 5, 1, '[\"poor\", \"average\"]', 'template', '2026-12-03 10:14:17', '2026-12-03 10:14:17');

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

--
-- Dumping data for table `report_exports`
--

INSERT INTO `report_exports` (`id`, `admin_id`, `reseller_id`, `report`, `filters`, `format`, `status`, `path`, `expires_at`, `error`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 'b2c_sales', '{\"fy\": \"2026\", \"to\": \"2026-12-28\", \"from\": \"2026-11-28\", \"gstin\": \"24AASCS2460H1ZO\", \"state\": \"24\", \"customer_id\": \"123456890\", \"reseller_id\": \"1\"}', 'xlsx', 'queued', NULL, NULL, NULL, '2026-11-28 08:17:40', '2026-11-28 08:17:40');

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
(1, 'APOL5780', 'Krunal Shah', 'Apollo', 'IT company', 'shahkrunal83@gmail.com', '9824773136', 'https://www.apolloinfotech.com/', '1, anurag flat,', 'Ahmedabad', 'Gujarat', '24', '380060', 'India', 0, NULL, NULL, '1–5', NULL, 'active', 1, 0, 1, NULL, NULL, '2026-11-27 12:06:46', 1, '2026-11-27 11:40:57', '2026-11-27 12:06:46');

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

--
-- Dumping data for table `reseller_commission_transactions`
--

INSERT INTO `reseller_commission_transactions` (`id`, `reseller_id`, `business_account_id`, `order_id`, `order_item_id`, `refund_id`, `parent_id`, `entry_type`, `basis_amount`, `rule_snapshot`, `amount`, `status`, `hold_until`, `reseller_payout_request_id`, `dedupe_key`, `created_at`, `updated_at`) VALUES
(1, 1, 4, 7, 7, NULL, NULL, 'earning', 12627, '{\"basis\": \"taxable_after_discount\", \"value\": \"20.00\", \"source\": \"reseller_product_discount\", \"calc_type\": \"percent\", \"item_type\": \"subscription_renewal\", \"discount_id\": 1}', 2525, 'available', '2026-12-16 11:02:23', NULL, 'earn:7', '2026-12-01 11:02:23', '2026-12-01 12:09:08'),
(2, 1, 4, 9, 9, NULL, NULL, 'earning', 12627, '{\"basis\": \"taxable_after_discount\", \"value\": \"20.00\", \"source\": \"reseller_product_discount\", \"calc_type\": \"percent\", \"item_type\": \"subscription_new\", \"discount_id\": 1}', 2525, 'pending', '2026-12-17 08:24:21', NULL, 'earn:9', '2026-12-02 08:24:21', '2026-12-02 08:24:21');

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
(2, 1, 4, 'admin', '2026-11-28 08:15:56', '2026-11-28 08:15:56', 0, '2026-11-28 08:11:08', '2026-11-28 08:15:56'),
(3, 1, 4, 'admin', '2026-11-28 08:15:56', NULL, 1, '2026-11-28 08:15:56', '2026-11-28 08:15:56'),
(4, 1, 7, 'reseller_onboarding', '2026-12-02 09:31:12', NULL, 1, '2026-12-02 09:31:12', '2026-12-02 09:31:12'),
(5, 1, 10, 'reseller_onboarding', '2026-12-03 09:45:40', NULL, 1, '2026-12-03 09:45:40', '2026-12-03 09:45:40');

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

--
-- Dumping data for table `reseller_customer_transfer_logs`
--

INSERT INTO `reseller_customer_transfer_logs` (`id`, `business_account_id`, `from_reseller_id`, `to_reseller_id`, `admin_id`, `reason`, `created_at`, `updated_at`) VALUES
(1, 4, NULL, 1, 1, 'business', '2026-11-28 08:11:08', '2026-11-28 08:11:08'),
(2, 4, 1, 1, 1, 'audited', '2026-11-28 08:15:56', '2026-11-28 08:15:56');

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

--
-- Dumping data for table `reseller_payout_profiles`
--

INSERT INTO `reseller_payout_profiles` (`id`, `reseller_id`, `account_holder`, `bank_name`, `account_number`, `ifsc`, `upi_id`, `verified`, `created_at`, `updated_at`) VALUES
(1, 1, 'eyJpdiI6IlRUYjBHUmxxWHVvRXdvVy9vc0RQWUE9PSIsInZhbHVlIjoiRlNkTnZIaXNtMlRWVlFRQUxMQktiZz09IiwibWFjIjoiM2ZkYzIxOGNmYjYyYTBlNmUxYzg3ZTZhOTVjNGFjNjAxM2IyMTVlNTlmYmQ2YTAxODNkOTAxZDMzMzViNTZkYyIsInRhZyI6IiJ9', 'eyJpdiI6Im9DZHFjT0VSOGt2bXRvYzNlWHR0ZVE9PSIsInZhbHVlIjoiMCtaVlhjMk04MENrWjBqSzhNZE5iQT09IiwibWFjIjoiZThlZGNlNDVlMjZjNzMzMzc5NTFkZGIyYzY0ZjhjNjJhMDI0MzBiODE3ZGE0ZWE5ODI1ODYwMmY5MDc0NDNmMiIsInRhZyI6IiJ9', 'eyJpdiI6ImhHNWNoeWtwZ0c2NjAwSy9XY3FWL1E9PSIsInZhbHVlIjoiSEJHeGRYc0JOKzFnVTlJMVBVWld1QT09IiwibWFjIjoiZjIyMDQyMTUwZDQ1NTY0YjQzN2RlYmQzMTdhN2U0MjExNjhiM2FjZGYzYTUxYjg2NWVlNTU3ZTU0ZWI4MmVjYiIsInRhZyI6IiJ9', 'eyJpdiI6ImpPR2RjMlNUbXN0VnVzWjZHc3U0TEE9PSIsInZhbHVlIjoiSE1VRFpoWk5uajdmQ1dQSG1weTAyZz09IiwibWFjIjoiYzg5YWQ4ZDYxNDg2OWU2YzQxNzA5ZGNjM2VkZGQ0OTMyNjAyN2U1ZWVkZjQ4NDA4ZTQwMTBmMDEwMzUyMjlkNCIsInRhZyI6IiJ9', NULL, 1, '2026-11-28 07:55:50', '2026-11-28 08:01:39');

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
(1, 1, 'plan', 1, 'percent', 20.00, 1, 1, 1, '2026-12-01 10:23:14', '2026-12-01 10:23:14');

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
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_users`
--

INSERT INTO `reseller_users` (`id`, `reseller_id`, `name`, `email`, `password`, `must_change_password`, `credentials_sent_at`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 1, 'Krunal Shah', 'shahkrunal83@gmail.com', '$2y$12$xk.kC98CRjTtXLSY7NRzF.OMVYO/RWgwuh7DFUL3P4VCk4KpqzLuu', 0, NULL, 'owner', NULL, '2026-11-27 11:40:57', '2026-11-27 11:40:57');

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
(1, 4, 1, 'prerna — Main QR', 'swfjh5b7nh', '03bad810-eca3-11f1-af27-5254000a39b3', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 13, 'active', '2026-11-28 08:11:58', '2026-11-26 12:23:55', '2026-12-02 09:01:48'),
(2, 4, 2, 'service center — Main QR', 'fgqw7lq33z', '03badae2-eca3-11f1-af27-5254000a39b3', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 10, 'active', '2026-11-30 09:45:34', '2026-11-30 09:17:52', '2026-12-02 09:01:04'),
(3, 7, 3, 'Royal Glow Beauty Studio — Main QR', 'w5bivnjxxc', 'ee5436a6-6713-442f-808d-0309a71b435b', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 15, 'active', '2026-12-02 09:59:11', '2026-12-02 09:57:08', '2026-12-02 09:59:11'),
(4, 10, 5, 'Prime Auto Care — Main QR', 'ezdinhx1vg', '2fe86d6f-2e6a-4064-bf91-190bb4f503f6', NULL, NULL, NULL, '#4f46e5', NULL, NULL, 17, 'active', '2026-12-03 10:15:13', '2026-12-03 10:10:51', '2026-12-03 10:15:13');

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

--
-- Dumping data for table `review_drafts`
--

INSERT INTO `review_drafts` (`id`, `feedback_session_id`, `content`, `language`, `attempt`, `created_at`, `updated_at`) VALUES
(1, 46, 'I had a great overall experience at Smile Care Dental Clinic during my General Dental Checkup, rating it a full five stars. What stood out most was the friendly staff and the quality of service I received. The service was prompt and offered good value for money. Additionally, the clinic was very clean, which contributed to a positive overall experience.', 'en', 1, '2026-12-03 08:45:01', '2026-12-03 08:45:01'),
(2, 46, 'My visit to Smile Care Dental Clinic for a General Dental Checkup was outstanding, earning a five-star rating from me. I was particularly impressed by the friendly staff who made me feel comfortable throughout. The quality of service was excellent, and the promptness of the service ensured I didn’t have to wait long. The clinic maintained high standards of cleanliness, and overall, I found the experience to be very worthwhile and good value for money.', 'en', 1, '2026-12-03 08:45:01', '2026-12-03 08:45:01'),
(3, 47, 'I had a very positive experience with Prime Auto Care\'s Oil Change service. The entire process was smooth and met all my expectations. What I appreciated the most was the overall experience, which was efficient and professional, making it easy to trust them with my vehicle.', 'en', 1, '2026-12-03 10:16:16', '2026-12-03 10:16:16'),
(4, 47, 'My recent visit to Prime Auto Care for an Oil Change was outstanding. I was impressed by the seamless service and attention to detail throughout my visit. The aspect I valued most was the overall experience, which was both thorough and convenient, reflecting a high standard of care for customers and their vehicles.', 'en', 1, '2026-12-03 10:16:16', '2026-12-03 10:16:16');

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
(1, 1, NULL, 'visit', '2026-11-30', '2026-11-30 08:21:06'),
(2, 1, 1, 'started', '2026-11-30', '2026-11-30 08:21:14'),
(3, 1, NULL, 'visit', '2026-11-30', '2026-11-30 08:22:26'),
(4, 1, 2, 'started', '2026-11-30', '2026-11-30 08:22:30'),
(5, 1, NULL, 'visit', '2026-11-30', '2026-11-30 08:41:22'),
(6, 1, NULL, 'visit', '2026-11-30', '2026-11-30 08:55:32'),
(7, 1, 3, 'started', '2026-11-30', '2026-11-30 08:55:59'),
(8, 1, 4, 'started', '2026-11-30', '2026-11-30 08:56:00'),
(9, 1, NULL, 'visit', '2026-11-30', '2026-11-30 09:49:20'),
(10, 1, 5, 'started', '2026-11-30', '2026-11-30 09:49:29'),
(11, 2, NULL, 'visit', '2026-11-30', '2026-11-30 09:53:24'),
(12, 2, 6, 'started', '2026-11-30', '2026-11-30 09:53:56'),
(13, 1, NULL, 'visit', '2026-11-30', '2026-11-30 09:55:06'),
(14, 1, 7, 'started', '2026-11-30', '2026-11-30 09:55:15'),
(15, 1, NULL, 'visit', '2026-11-30', '2026-11-30 10:05:14'),
(16, 1, 8, 'started', '2026-11-30', '2026-11-30 10:05:20'),
(17, 2, NULL, 'visit', '2026-11-30', '2026-11-30 10:07:55'),
(18, 2, 9, 'started', '2026-11-30', '2026-11-30 10:08:01'),
(19, 2, NULL, 'visit', '2026-11-30', '2026-11-30 10:12:20'),
(20, 2, 10, 'started', '2026-11-30', '2026-11-30 10:12:27'),
(21, 1, NULL, 'visit', '2026-11-30', '2026-11-30 10:13:33'),
(22, 1, 11, 'started', '2026-11-30', '2026-11-30 10:13:37'),
(23, 2, NULL, 'visit', '2026-11-30', '2026-11-30 10:25:26'),
(24, 2, 12, 'started', '2026-11-30', '2026-11-30 10:25:31'),
(25, 2, NULL, 'visit', '2026-11-30', '2026-11-30 10:26:03'),
(26, 2, 13, 'started', '2026-11-30', '2026-11-30 10:26:07'),
(27, 2, NULL, 'visit', '2026-11-30', '2026-11-30 10:36:54'),
(28, 2, 14, 'started', '2026-11-30', '2026-11-30 10:36:59'),
(29, 2, NULL, 'visit', '2026-11-30', '2026-11-30 10:43:57'),
(30, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:14:29'),
(31, 2, 15, 'started', '2026-11-30', '2026-11-30 11:14:34'),
(32, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:16:25'),
(33, 2, 16, 'started', '2026-11-30', '2026-11-30 11:16:31'),
(34, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:41:24'),
(35, 2, 17, 'started', '2026-11-30', '2026-11-30 11:41:42'),
(36, 2, 17, 'completed', '2026-11-30', '2026-11-30 11:41:42'),
(37, 2, 18, 'started', '2026-11-30', '2026-11-30 11:42:05'),
(38, 2, 18, 'completed', '2026-11-30', '2026-11-30 11:42:06'),
(39, 2, 18, 'review_submitted', '2026-11-30', '2026-11-30 11:42:07'),
(40, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:42:21'),
(41, 2, 19, 'started', '2026-11-30', '2026-11-30 11:42:31'),
(42, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:45:29'),
(43, 2, 20, 'started', '2026-11-30', '2026-11-30 11:46:20'),
(44, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:46:46'),
(45, 2, 21, 'started', '2026-11-30', '2026-11-30 11:47:32'),
(46, 2, 21, 'completed', '2026-11-30', '2026-11-30 11:47:49'),
(47, 2, 21, 'ai_requested', '2026-11-30', '2026-11-30 11:47:50'),
(48, 2, 21, 'ai_failed', '2026-11-30', '2026-11-30 11:47:50'),
(49, 2, 21, 'review_to_google', '2026-11-30', '2026-11-30 11:47:50'),
(50, 2, 22, 'started', '2026-11-30', '2026-11-30 11:48:04'),
(51, 2, 22, 'completed', '2026-11-30', '2026-11-30 11:48:08'),
(52, 2, 22, 'review_submitted', '2026-11-30', '2026-11-30 11:48:08'),
(53, 2, NULL, 'visit', '2026-11-30', '2026-11-30 11:56:59'),
(54, 2, 23, 'started', '2026-11-30', '2026-11-30 11:57:57'),
(55, 2, 23, 'completed', '2026-11-30', '2026-11-30 11:58:20'),
(56, 2, 23, 'review_submitted', '2026-11-30', '2026-11-30 11:58:20'),
(57, 2, 24, 'started', '2026-11-30', '2026-11-30 11:58:38'),
(58, 2, 24, 'completed', '2026-11-30', '2026-11-30 11:58:44'),
(59, 2, 24, 'review_submitted', '2026-11-30', '2026-11-30 11:58:44'),
(60, 2, 25, 'started', '2026-11-30', '2026-11-30 11:58:46'),
(61, 2, 25, 'completed', '2026-11-30', '2026-11-30 11:58:53'),
(62, 2, 25, 'review_submitted', '2026-11-30', '2026-11-30 11:58:53'),
(63, 2, 26, 'started', '2026-11-30', '2026-11-30 11:58:56'),
(64, 2, 26, 'completed', '2026-11-30', '2026-11-30 11:59:00'),
(65, 2, 27, 'started', '2026-11-30', '2026-11-30 11:59:50'),
(66, 2, 27, 'completed', '2026-11-30', '2026-11-30 11:59:54'),
(67, 2, 27, 'ai_requested', '2026-11-30', '2026-11-30 11:59:54'),
(68, 2, 27, 'ai_failed', '2026-11-30', '2026-11-30 11:59:54'),
(69, 2, 27, 'review_to_google', '2026-11-30', '2026-11-30 11:59:54'),
(70, 2, NULL, 'visit', '2026-11-30', '2026-11-30 12:08:08'),
(71, 2, 28, 'started', '2026-11-30', '2026-11-30 12:08:12'),
(72, 2, 28, 'completed', '2026-11-30', '2026-11-30 12:08:40'),
(73, 2, 28, 'ai_requested', '2026-11-30', '2026-11-30 12:08:41'),
(74, 2, 28, 'ai_failed', '2026-11-30', '2026-11-30 12:08:41'),
(75, 2, 28, 'copied', '2026-11-30', '2026-11-30 12:08:41'),
(76, 2, 28, 'review_to_google', '2026-11-30', '2026-11-30 12:08:41'),
(77, 2, 28, 'google_click', '2026-11-30', '2026-11-30 12:08:43'),
(78, 2, 28, 'google_click', '2026-11-30', '2026-11-30 12:08:43'),
(79, 2, NULL, 'visit', '2026-11-30', '2026-11-30 12:09:08'),
(80, 2, NULL, 'visit', '2026-11-30', '2026-11-30 12:12:46'),
(81, 1, NULL, 'visit', '2026-11-30', '2026-11-30 13:06:22'),
(82, 1, 29, 'started', '2026-11-30', '2026-11-30 13:06:26'),
(83, 1, 29, 'completed', '2026-11-30', '2026-11-30 13:06:51'),
(84, 1, 29, 'ai_requested', '2026-11-30', '2026-11-30 13:06:52'),
(85, 1, 29, 'ai_failed', '2026-11-30', '2026-11-30 13:06:52'),
(86, 1, 29, 'copied', '2026-11-30', '2026-11-30 13:07:04'),
(87, 1, 29, 'review_to_google', '2026-11-30', '2026-11-30 13:07:04'),
(88, 1, 29, 'google_click', '2026-11-30', '2026-11-30 13:07:06'),
(89, 2, NULL, 'visit', '2026-12-01', '2026-12-01 12:10:53'),
(90, 2, 30, 'started', '2026-12-01', '2026-12-01 12:11:10'),
(91, 2, NULL, 'visit', '2026-12-01', '2026-12-01 12:11:17'),
(92, 2, 31, 'started', '2026-12-01', '2026-12-01 12:11:36'),
(93, 2, NULL, 'visit', '2026-12-01', '2026-12-01 12:14:50'),
(94, 2, 32, 'started', '2026-12-01', '2026-12-01 12:14:54'),
(95, 2, 32, 'completed', '2026-12-01', '2026-12-01 12:16:56'),
(96, 2, 32, 'review_submitted', '2026-12-01', '2026-12-01 12:16:56'),
(97, 2, NULL, 'visit', '2026-12-01', '2026-12-01 12:16:59'),
(98, 2, 33, 'started', '2026-12-01', '2026-12-01 12:17:03'),
(99, 2, 33, 'completed', '2026-12-01', '2026-12-01 12:17:23'),
(100, 2, 33, 'ai_requested', '2026-12-01', '2026-12-01 12:17:24'),
(101, 2, 33, 'ai_failed', '2026-12-01', '2026-12-01 12:17:24'),
(102, 2, NULL, 'visit', '2026-12-01', '2026-12-01 13:41:08'),
(103, 1, NULL, 'visit', '2026-12-02', '2026-12-02 05:11:12'),
(104, 1, 34, 'started', '2026-12-02', '2026-12-02 05:11:20'),
(105, 1, 34, 'completed', '2026-12-02', '2026-12-02 05:11:24'),
(106, 1, 34, 'ai_requested', '2026-12-02', '2026-12-02 05:11:24'),
(107, 1, 34, 'ai_failed', '2026-12-02', '2026-12-02 05:11:24'),
(108, 2, NULL, 'visit', '2026-12-02', '2026-12-02 05:11:44'),
(109, 2, 35, 'started', '2026-12-02', '2026-12-02 05:12:02'),
(110, 2, 35, 'completed', '2026-12-02', '2026-12-02 05:12:18'),
(111, 2, 35, 'ai_requested', '2026-12-02', '2026-12-02 05:12:18'),
(112, 2, 35, 'ai_failed', '2026-12-02', '2026-12-02 05:12:18'),
(113, 2, 35, 'copied', '2026-12-02', '2026-12-02 05:12:38'),
(114, 2, 35, 'review_to_google', '2026-12-02', '2026-12-02 05:12:38'),
(115, 2, 35, 'google_click', '2026-12-02', '2026-12-02 05:12:40'),
(116, 2, NULL, 'visit', '2026-12-02', '2026-12-02 05:13:01'),
(117, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:19:16'),
(118, 1, 36, 'started', '2026-12-02', '2026-12-02 08:19:24'),
(119, 2, NULL, 'visit', '2026-12-02', '2026-12-02 08:19:45'),
(120, 2, NULL, 'visit', '2026-12-02', '2026-12-02 08:23:00'),
(121, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:23:12'),
(122, 1, 37, 'started', '2026-12-02', '2026-12-02 08:23:14'),
(123, 1, 37, 'completed', '2026-12-02', '2026-12-02 08:23:15'),
(124, 1, 37, 'ai_requested', '2026-12-02', '2026-12-02 08:23:15'),
(125, 1, 37, 'ai_failed', '2026-12-02', '2026-12-02 08:23:15'),
(126, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:23:20'),
(127, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:24:28'),
(128, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:24:37'),
(129, 1, 38, 'started', '2026-12-02', '2026-12-02 08:24:39'),
(130, 1, 38, 'completed', '2026-12-02', '2026-12-02 08:24:39'),
(131, 1, 38, 'ai_requested', '2026-12-02', '2026-12-02 08:24:40'),
(132, 1, 38, 'ai_failed', '2026-12-02', '2026-12-02 08:24:40'),
(133, 1, 38, 'copied', '2026-12-02', '2026-12-02 08:24:45'),
(134, 1, 38, 'review_to_google', '2026-12-02', '2026-12-02 08:24:45'),
(135, 1, 38, 'google_click', '2026-12-02', '2026-12-02 08:24:47'),
(136, 1, 38, 'google_click', '2026-12-02', '2026-12-02 08:24:47'),
(137, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:25:09'),
(138, 1, 39, 'started', '2026-12-02', '2026-12-02 08:25:11'),
(139, 1, 39, 'completed', '2026-12-02', '2026-12-02 08:25:11'),
(140, 1, 39, 'ai_requested', '2026-12-02', '2026-12-02 08:25:12'),
(141, 1, 39, 'ai_failed', '2026-12-02', '2026-12-02 08:25:12'),
(142, 2, NULL, 'visit', '2026-12-02', '2026-12-02 08:26:07'),
(143, 2, 40, 'started', '2026-12-02', '2026-12-02 08:26:31'),
(144, 2, NULL, 'visit', '2026-12-02', '2026-12-02 08:35:23'),
(145, 2, 41, 'started', '2026-12-02', '2026-12-02 08:35:27'),
(146, 2, 41, 'completed', '2026-12-02', '2026-12-02 08:36:03'),
(147, 2, 41, 'ai_requested', '2026-12-02', '2026-12-02 08:36:03'),
(148, 2, 41, 'ai_failed', '2026-12-02', '2026-12-02 08:36:03'),
(149, 2, 41, 'review_to_google', '2026-12-02', '2026-12-02 08:36:10'),
(150, 2, 41, 'google_click', '2026-12-02', '2026-12-02 08:36:10'),
(151, 2, 41, 'copied', '2026-12-02', '2026-12-02 08:36:11'),
(152, 2, 41, 'google_click', '2026-12-02', '2026-12-02 08:36:55'),
(153, 2, NULL, 'visit', '2026-12-02', '2026-12-02 08:37:05'),
(154, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:37:15'),
(155, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:38:54'),
(156, 1, 42, 'started', '2026-12-02', '2026-12-02 08:38:56'),
(157, 1, 42, 'completed', '2026-12-02', '2026-12-02 08:38:57'),
(158, 1, 42, 'ai_requested', '2026-12-02', '2026-12-02 08:38:57'),
(159, 1, 42, 'ai_failed', '2026-12-02', '2026-12-02 08:38:57'),
(160, 1, NULL, 'visit', '2026-12-02', '2026-12-02 08:55:10'),
(161, 1, 43, 'started', '2026-12-02', '2026-12-02 08:55:22'),
(162, 1, 43, 'completed', '2026-12-02', '2026-12-02 08:55:22'),
(163, 1, 43, 'ai_requested', '2026-12-02', '2026-12-02 08:55:22'),
(164, 1, 43, 'ai_failed', '2026-12-02', '2026-12-02 08:55:22'),
(165, 1, 43, 'review_submitted', '2026-12-02', '2026-12-02 08:55:41'),
(166, 2, NULL, 'visit', '2026-12-02', '2026-12-02 08:55:52'),
(167, 2, 44, 'started', '2026-12-02', '2026-12-02 08:55:59'),
(168, 1, NULL, 'visit', '2026-12-02', '2026-12-02 09:55:30'),
(169, 2, NULL, 'visit', '2026-12-02', '2026-12-02 09:55:30'),
(170, 3, NULL, 'visit', '2026-12-02', '2026-12-02 10:16:47'),
(171, 2, NULL, 'visit', '2026-12-02', '2026-12-02 14:53:03'),
(172, 2, 45, 'started', '2026-12-02', '2026-12-02 14:53:07'),
(173, 2, 45, 'completed', '2026-12-02', '2026-12-02 14:53:11'),
(174, 2, 45, 'copied', '2026-12-02', '2026-12-02 14:55:30'),
(175, 2, 45, 'review_to_google', '2026-12-02', '2026-12-02 14:55:30'),
(176, 2, 45, 'google_click', '2026-12-02', '2026-12-02 14:55:31'),
(177, 1, NULL, 'visit', '2026-12-03', '2026-12-03 08:44:46'),
(178, 1, 46, 'started', '2026-12-03', '2026-12-03 08:44:51'),
(179, 1, 46, 'completed', '2026-12-03', '2026-12-03 08:44:57'),
(180, 1, 46, 'ai_requested', '2026-12-03', '2026-12-03 08:44:57'),
(181, 1, 46, 'ai_success', '2026-12-03', '2026-12-03 08:45:01'),
(182, 1, 46, 'google_click', '2026-12-03', '2026-12-03 08:45:16'),
(183, 1, 46, 'review_to_google', '2026-12-03', '2026-12-03 08:45:16'),
(184, 1, 46, 'copied', '2026-12-03', '2026-12-03 08:45:16'),
(185, 1, 46, 'google_click', '2026-12-03', '2026-12-03 08:45:34'),
(186, 4, NULL, 'visit', '2026-12-03', '2026-12-03 10:15:18'),
(187, 4, NULL, 'visit', '2026-12-03', '2026-12-03 10:15:51'),
(188, 4, 47, 'started', '2026-12-03', '2026-12-03 10:15:59'),
(189, 4, 47, 'completed', '2026-12-03', '2026-12-03 10:16:12'),
(190, 4, 47, 'ai_requested', '2026-12-03', '2026-12-03 10:16:13'),
(191, 4, 47, 'ai_success', '2026-12-03', '2026-12-03 10:16:16'),
(192, 4, 47, 'google_click', '2026-12-03', '2026-12-03 10:17:10'),
(193, 4, 47, 'review_to_google', '2026-12-03', '2026-12-03 10:17:10'),
(194, 4, 47, 'copied', '2026-12-03', '2026-12-03 10:17:10'),
(195, 3, NULL, 'visit', '2026-12-03', '2026-12-03 10:52:20'),
(196, 3, NULL, 'visit', '2026-12-03', '2026-12-03 10:54:47');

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
('0NVSfX1hKZK9F83MO8skriUqWfdFjSjPQeZJqgJq', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJazl1ZHpJcmFsSnFSRVpXYldaSFJGUXJUREpTU1hjOVBTSXNJblpoYkhWbElqb2lPVzVtV1hsQmFIbEJObHBUZDI1VWRsUk5VMFE1ZVV0dGJWbFpUakJPVUZsbGNVWjJhazlDUjFkSmRFTlllbGxFU0hCc2RGQnhaM0ZGWkNzeVkzUkhUMHBtU3pKMmJtdFpRWFZXUlRnck9IbE9RbFE1ZDBOclRGWkVNbHBGWmtGUlFqbHZPRVZSUWtsM2RGUnlabFZLVld0MmNuRlVibE5pV0RscVozcFFlbEZCZDBOb2R6Sm1SVEUxVVZKMmFXVkdhV3BCU1haWE5HazRkVEJJU0ZCQmQxaEdSWGhMVW5rMmJrcFFiSGg0TW5WNmRuTXlkRGhFYXpoNU5YbE5PRTlDWlhsdFUwVndhMmRXVmxwVEsxaDNkelI2TmsxYVdWTklaSHB1T0c5R1JuRmlVbFF6Y1ZwMlREZzFaRWMxVkc5R1UzZG9WeXRSTlRoaWJGQnNlVmxIWmxCU2MweGtXVFJSTUVaMVptbDVSa3BIUWtoRlpVc3hVaTlJVUVOSlVrVm9iMnQ2YzNVd1VWUnBUR2M5SWl3aWJXRmpJam9pTWprM05tVTJZemsyWkdJNE1XTTRZemRsTUdabU16RmtZV0ZsTWpaall6ZzFZamhoTmpaak5qZGxPVEJpTVdFeE4yTTNabVF6T0dZNU9XUmxaRGhpTUNJc0luUmhaeUk2SWlKOQ==', 1795765258),
('2yUpRqpFjKvyB5Hbz6PaAEChBq88sB1V5hpwqltQ', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJblZEU1RoT1MwUmhjSEZMU25WNU5GQktMMWRIVVdjOVBTSXNJblpoYkhWbElqb2lRbmc1WXl0cU9FY3JkSGhuVUVKRVkycEJhRFZNY1ZoUFNYRkhhRzloYVV0RFFrODJOblpTV1ZCVFFsQmFORlZVWTAxdksyVnVXRE50YURaVE5FMUNjRzFKTW5CamNXUlNOMEZYY1d4bk5ISnJSbkZXU3pnME5EbFhUbW94Yml0Vk9GSnNZalJYV1hGUlVFSmpLM05ZTmpscGEwMTVNemR4ZWtNMlVrSk5ObU55UkZGRWIzaDJXRE0xUzBWSGNIbHJZbFpZVWs4cmQxbFJkWHBRUlVkSVJYbDRjeXQxUmpOT2EyRjFiM2t2V0RSNlZsSjJSMGg1UWtSbmMwMUhOVGxwY0dJMFIyOTZlSEZSZEZOb2JXMVVRbkpQV25kR2FDOUVTemN4T1ROUlpqaDRTRlJxZFZodVQzWlJiVkJ4UVN0UlNrMVBPV2hLVEdGRmVIaFRSa2d4ZFVnelVGVnhURXhDVFRWV2JGbHFXVUphT1RKMk5VVkNObGw0VW1SaVUyeGxiRzVNWXpOdlJtMURObTg5SWl3aWJXRmpJam9pT1daalkyVXlObUZtTVRJMlpURm1aRGRrWXpNNE56RXlZelV4WW1VM1pHVXlZakF4WldGbU1tRTNNbVptWkdFeU1tVXdObVZoTkdZMU5HSXdaV1ZoTXlJc0luUmhaeUk2SWlKOQ==', 1795764904),
('484UHLg6bXnxVrDZlkpLfCam993ykONyGhLKl5D5', NULL, '49.36.65.114', 'WhatsApp/2.23.20.0', 'ZXlKcGRpSTZJamQyTkZSWVdsbHhkbFJMVVhCeVUydFliQzlMY2xFOVBTSXNJblpoYkhWbElqb2lNMEV4VGtoYWFXdFpibFZKWWtSamRVcGxOVmgwTjNkcFRrVmFOMk0wUW1zNWJXWkpTbVZvZFZFd1pUaG5kbmN6UWk5WFlrOXpRak5CYTJFMVRGQmlhakpCZFRoUk4xRTVRblpMWjIxTk5rSndUelpKUXpkUE1FOVpRMWx1UVZJeE9XMHphVFZIY1c1cFJ6RkZkVlk1ZVd0bE0zSnBkMmxqTUdaMmQwUXdSbE5rUjJrMGEydzFSR2RsYW1kclExbFVWekJYU0UxU1FrNUNaWEpQVFVRclVtWkZabTB3YkdSaE4yUm1Ta2hyVDI0NWVUUjZObVYzYVdkSWVVOU9WelJVYjA1T2JqRjBjRkkxYUVaNmFFRnFMekoyUW1OUGNXSndLMWMzZUc1c1FXRXlha280YmtkQlJuZG5LemgxWVU1T09WRmxRVmxqWlRjeFYyMW9iR1p6WjBVeWVHTjJibkZzUnpVck5rOU9UMlpKWkdKVFZVaGhWMlJOZHpCYVRuSXZOM1JHWnpoNmJHTjNiMVU5SWl3aWJXRmpJam9pWldZeU1HTmlPRFpoWmpnek5HSmlOMkkwT0dRNE5tRmpabUl3T0dKallqVXhaalJoWVRJNE0yRmhPRGN3Wm1FMU5qRmtNMkUwTldObU1HSXdPRGt3TlNJc0luUmhaeUk2SWlKOQ==', 1795764914),
('4RyLavcbOJdxULLl2Hi2UkZQy17seEztflVlu4e0', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbFY1U21FelV6WnVTMDVhVlRCTFRYRk9lRlJzVm5jOVBTSXNJblpoYkhWbElqb2lkVVJpTlN0S2JXc3hRMUp5WjNaRVUwb3ZSRkU0Ukhac2NHNXJkelowVWsxUlFUaFZVamRzTmk4d1NuSnpWR1ZFYkhNclpqbElPVWs1ZEd3eVoxUXhUelZxVmxnNGRYRnBNMWRMTWxoallXOXZabTA1ZFRVcmRYZHJTMU5yZHpsc2RrZG5UblJSU0VkSFMxcERiRUo2YjBoa1RuaFBlVU50TTJwNVZXSjFUMlI2TDJadVlraFhNU3N4TWs5clZHcE9UMUV3WTFOWWRVSmpia0pGYW14VWMyNXhZWGR4TlROcFFYQlVRWEF5YUZaVFkwUXJlSGx6TTBKSlZWZDFVVkV4V0V4RFRFUldVMWxpY3pKbmFWcFpRbGRCZWtabGFrbEhlbTk1V2xVcllWTmtlV3N6TWxRNWFXUXhZVEZEU1dOaE0yWk9TVW94V0V4TmFtVXJhVFZUZGpOQmJGQkJNbEJ1Wm5sMVRVNVBjM2xDY0haelpHaHVRVUZ0Tmt4RFdHMHhPRGhoYlVsNVVHSkZPREE5SWl3aWJXRmpJam9pWmpReE1UZzJPVE01TUdRM1lUazBPVGxpWW1NMk0ySmtNbVV3TVRCbE5tVTVZMlkwWWpkbFpESXlaRGMzTXpnNE1qZzBNbUkyTVRNeVl6TXpZamhtTWlJc0luUmhaeUk2SWlKOQ==', 1795764924),
('AjNiLy5lxZn2di1d3kB4HsnJ1cGHcfASZ6JS99TY', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbkpCZDJ4SVkwdGpRMGdyWW5rellqTlVTV1ozZW5jOVBTSXNJblpoYkhWbElqb2lhRTluYnpWcVFTOXFTVmRPVjIxUVowNUNXRXNyU0ROSmQwODBRMDVtZWtGblFqSTJObTFsVjJwSldsVTFNVGhsY1V4Q1YxUktlVXBpZDFSMFZYVjFWMVI1U0dOa01VTjZXSEJaY21Wb1ExTkZaa2hvVkRobVZHWlVaR3ROTkd3MU1FTlFRM1ZKUTBsdFNtSkhhSEZOSzFkaU1tWXpWbWdyT0hvMVZsQlRkVFphYUZCNFMweG1NMWRYVFhCRlMyTjRhVVp3TURORlNubE9hbTl0U2paR2RVdE9WMEpYWkZwT1JWSm5QU0lzSW0xaFl5STZJalF4T1RjM09HTmtNV0U0WWpabVpXUTVPV0l4TW1FeE5USXdNREE0WW1Wa1kyWTBNMkZsT1RKa09XRTFaR1JtWm1FeFlqZzFZakZqT1ROaE1Ua3dOVFlpTENKMFlXY2lPaUlpZlE9PQ==', 1795765254),
('Ap6Y6AWivn2qwZiBGsdaniZnI3wMttRw1hH82iiA', NULL, '49.36.65.114', 'WhatsApp/2.23.20.0', 'ZXlKcGRpSTZJa1o2V1RGTFVqTXJibFJPTVRGeWFGQjZVRTQzVUZFOVBTSXNJblpoYkhWbElqb2lSM1JqTVZGQlEzZEthMFIxYkM5c1lsbDJjM2RCWVM5SFppOW9ZV3BMY2tsalRYYzFWRkExVDNaVVUxVk5Wa2hUVVhONFREQlVURUpTVFRSMVVrcGlRMWd2YkhSVk9GTmFlbXA2UkhWdFQwdFBNRkJSTUdWQ1lVTkVaMjAwTWpZeWFUbE5hRFo0ZHpab04zVnZhVkZETDBoQ01FRmhSMnd3YzIxNU1uSlBTV0UwUmpoWk1URXJUWEZ5UzBveGQzb3ZTbWxuYlV3cmRXczFWRkYwTTFOSlNEZ3lWWGh2UVU5NGRFZ3lkRlpUWnpsSWFXeExRVmxKY1V3eWFtOHhObWhoU1haRGNEVnhUR1ZhVUc5aWVHcERZVFJFU21GbGRXMUdUbmRDZUdKaWRTdERXRzlSUkRsMmFreDBlRTVCY1daMGFVaG9iMEZrVlhOcVIyOW9aemg0ZFhkdmNqQlFZWG93UTFCT2JVczJPVlpDU3pGaVpGRTlQU0lzSW0xaFl5STZJbUUwTXpnMVpEVTBZVFZsTkRkbVpUa3dZamcwTURoall6ZzNObUUyWkRRd09EazJNRGhpTURNM1pqUm1NVFEwWkRBeE4ySTBNemMyWW1SaFlXSXdPR1VpTENKMFlXY2lPaUlpZlE9PQ==', 1795764722),
('H0vgAyIsMVYTs7sFYzmFXHYUFZambZiRwE2Hgr16', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJa00yVjFsVVIwRk5hbkZoTUZGaVJHYzBkSEJ4Um1jOVBTSXNJblpoYkhWbElqb2lSemxUZDI5NVVHaERkM0JhZFRkUmRYaGFlbFpLYTJKS1RITXhjWGh4U2xKNlVsRkxabGs1WVVsclJEQm5VRFJzVDB0TmRuZHBNVWxuYkZJMmNVa3dhMmRqUVRGbWVFMHdNekZXUWpCeFRGWjNhWGhFUVhCTE0xRXdURFZET0RsSVpUQkpXRlUzTWxaU2VVRkRWVmx0VkhSeFp6UlRlV0pZZDNkUGNuUTNSWEZRYkRKbFNYWndlVEpHVDI5UVZIQnJSVzU0TlN0WmNFRXdOWFptTHpCTlQyMVBibGd5Y2tsNWVscENjbmw0WVRrelFuRjVUR0U0UW1OQlNEZ3hSbHB6VEhjM2JGWldWbVo0UWxKR2NrRnNla1ZQZFRnelRYUTJTVXM0UnpSc2EzUmFSVWN2YlhKSmFFeHVhVzAwU2tsNVJISkhXRGR0VTFoNmVEWTBTV0pyVnpnMWNEZERRak5RU3pOTGVTOHpZbHA2ZW1kYWFVZFNkMFo2U1hCUlFXMVhLemxCYUhKdlZpdHdVMFU5SWl3aWJXRmpJam9pTUdZd04yVXlaVFpqTW1SbE16ZGhOVEZtTURaaU5tRTJZMkZtWXpRME56STJNekkzWlRabVpXRTVPV0k0Wm1ZM056RTNZVEk0WW1JME1qRTFaR001TVNJc0luUmhaeUk2SWlKOQ==', 1795693924),
('IrynsfC3IM4Jme7g3IQyWIEmzwtufuW4lspvRAi2', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJa3cwTVdsak5EZEVUMjVvUzJZMGIwTktjMmRqZUZFOVBTSXNJblpoYkhWbElqb2lOR04xZDA5eWRGUkphemt4WWtsVk5GaFFVREJLYVRjMGJHcHVaVFZ5TWxWcU1Tc3lTRkU0WVhab1RrZGlPVFJhYzFsaVNGcDZLMFZ2WVVkbVZFVnhSMkpJYlV4U2JGWXpSbnBySzA5NVRXbFZlRW96VG0xWlJYbFRXRU4wWnk5TlNHOVRSVFJNVDBvemVIZHVhRGh2T1c1VlJrcHVjMFo1UzJGS1FtNUpPRUpYWWtKQmFDOVhVV05zUTNkSlEyTXJVMjF0U0ZwaVMwOVhOMWh1UzJwVWRHVnFNV294T1ZkcVlUSjNSVGxPUTJkbGExZHJORVZxS3poMVVWTnRVa2RsVEV4R1QwVjVVWFpoTTI5cVZHRjFiRzB4Wm1SQ2IxQnpNVUlyVkU5WGJVdDJUMjUxY0c1cGRXbGxSSFEyYkhSb1psQXljR1JMY1hwNFVGcHpTR2cwYlRWa1NXSmtVMWhDUVc0MGFVWnZVa3BVVUdWeWNIYzlQU0lzSW0xaFl5STZJbU5qWTJJd1pXVmtOV1U1TVRWaU56TmpZakU0T1dNNU5UQXhNVGxoT0RJNFpUWTVNV1ZtWWpBNE5XUmxZelptTURJeFpqRTNNelkzTXpnelpqTTJOalVpTENKMFlXY2lPaUlpZlE9PQ==', 1795764835),
('kb7eqZ6s7BmheiG6vOVVMT5yfvkkggt9xm7QawLY', NULL, '49.36.65.114', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbmx0ZWpNdk9IcDZXV05oV1RoNVZYZG1XR0ZSUlVFOVBTSXNJblpoYkhWbElqb2lha1ZCU0hRMUswbzRPRmxpTDJSdlJETmtjbU53U0hwNlYyUndSaTl4VHpFdlRXWlJhV3RFVlZSb1NrNVhkRmRSV1RoSVoyRlNVU3MzYlVoT2VGUXZUbUowWkhCWmRuTllaSGxsZEZGM0swaFBTM0lyTURVelNteFdhRkE1V0ZSdU9UbFBTMUJ1U2s4eFQwSnVXWGd3UjJkRlVsbElkMmxqWVRNNFF6TTFTbmxwTWpSTFQwczJVbTlyZWpSblExbHllRkF2WVVFeFpYQkpkRGxMTTBkaWQzRldTUzlqYjJjMFlXVkhZemhzV1dkbk9VVXZNa2h4TnpjNWIwUk1iMVZyZVU4NVIyVkVUbkkzUVhsdFFtUnZLMDlQYkhsdVkxTlZPVmRhZG5GUFlpODFLMnN6TjNvMmJTOWljak5VWXpsTk1HdE5VVFJuUWk5Q1lrVmhVSE12TkdZd2NqUjRhMEpEVW1GSEsySTJZV2x6VkdKR1prRTlQU0lzSW0xaFl5STZJbUV3Tm1ZMVl6UmhPREU0WWpnNU5qQXhaVEkyWlRFM1pUSXdZelprWlRnM056TmtOMkkzWmpNME5EVmpNRGt3TURBMllUazJNRGd6WmprMVkyUmlNakVpTENKMFlXY2lPaUlpZlE9PQ==', 1795699695),
('LfRCqI2QILWVnCrjkoEzRTvL9DsOA4iN3Xawrdls', NULL, '103.1.100.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJamh3ZUVKdE4yTlJiV2QzZVZjek5GaEJhMVUyUkZFOVBTSXNJblpoYkhWbElqb2lkWFpaYXpobGEzTkNVRVJyYkhKTE1YTXpkVU5KUkdwWmEyRnZkblJMTXpaSlMxVlVSM0oxVFVOYVVqSlVTamx2YVhGcGRucE9UR05pYlZCcFJtZEdhM1JQYlVOS1RubG5kR2MxVVRGeFRtaEJjVTVOU1dkMFV5dEdUR3hJZDJKMlFXcExNekJuT1VFeEwwUjNiazhyYUZCRWVsTlVkRWt2V25KSGJUaFdUM2xWYjBaelp6SjJlR0l2VHpKeFIwWk1Rak5pWldaVWQwazFRekpZZDJkQ1VrWnVaMEk0TDBKb00wSXhZWE5tVFdrMmJrcEpSMEpIV0VKUk5YZEJUVk5vWlRObmVYQTJRVXBsVGl0TmMxQklUemszVkhaM01sbE1iMDFLY2pWSVpXTXJXbU5MUkZGdFdIaEZURUZIYkc1elIwZFFOWE5TTjJSUldURlFVRFZKYTJSYWVFOXpiWGxPVWtaVE0wcEhjRWQxTVVadWJuaE9iWGhKUmpKMVlXZFRaRzFuWjFNd1VVeDZjazA5SWl3aWJXRmpJam9pTkRZNE56SmlNMlUyWmpJM1pUbG1PREF5WkdVek5EazBNR0poTjJJd1pESTVabUptWmpGbVlUWmpZak0zWlRobE9XUmpaamRqT0RKaE56STJOamxoWlNJc0luUmhaeUk2SWlKOQ==', 1795765026),
('njS9I9bfYiU3TYBBv5de39O0n6yc11gxtbXwOL9q', NULL, '103.1.100.226', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbWt3ZFdOelZFcEJMMmRpV25jM1IyMXpVR3B1Um1jOVBTSXNJblpoYkhWbElqb2lUbk0yWVhoT1lVRXhLM05QUkd0d1VuVlpXbVY1TWs5WGQxSkllVlUwVEZaeFUxUktVSFV6YmxwSWFWQmphVmN6VUhKUGVFd3lWMHhySzNodVpXMVFlVlZ3Ykc1bGRFeFpMemRPV1hFeWJIUnFXalpST0hOM00zcHhVemRPTUdsYVNsQTVVa00zUzFKWlptZFdNMHRLVVdKVVVGQXpSa1J2TkdsMmNVeGhWM3AwVjNaa1ZrcHlhMEpQVERSU2RIaElRVzR6YWtGUksxTk1VSFpIUVhkb1FtOUZSRm8wU1U1aVNXUnFUM3B0TDNGaWVrUXlTRGxWYzFOTWNHWnliRTVPUzBzMVpUSndhSGxxTjJ0bU0xaElRVUpuZDFSNVpsb3JlR3h4T0dGTFZEaEhlVFJFZFhsTU9XMXdVa3B3TkV0WlpXTnBWRVlyTVhRMk1rOUdWR3B5U2poUWVETjVUVFpoVmtrMVNFY3hiblI2WVcxcGRtYzlQU0lzSW0xaFl5STZJbUU1WWpKaU56YzJaamc1TldJMk16UmxZMkl6T1RBM05EVmpaREV6TkRObVlXUmhNekl4TkRZM056TXpNRGM0TmpGaFlUWTFNRGczWWpreU9HTmtaRGdpTENKMFlXY2lPaUlpZlE9PQ==', 1795765492),
('OEdisGNfX8BYBi2fDK8kZqT5i9X8rJvZ4i7fW54h', NULL, '49.36.65.114', 'WhatsApp/2.23.20.0', 'ZXlKcGRpSTZJbUU1Umt0VWRucFlNbkZ1ZUdWQ1EzUnFlRmR0WVZFOVBTSXNJblpoYkhWbElqb2lXamhrZFZKM1VYTXlURkZIY0VOYWQyMHZPR1phUm5sb1dXSjRWMVowVjBadVpIYzJRazFuZW1kVlVUZGtiRTh6Vm5ZMlFscGFTbUZhWmpKMGNIcFFOa05xTlVKek1uaGhOMEZDY3poUmJDdFllR2dyV0VkRFNqSk1iMjFITTB0a1NHOUpTMVJXZEZNMFpIUkhNUzlxU0U0ek5VZG9WamgxUTNwUlNYWXpTekZWTlc0MFFqVXZlRlpyTkRCMVRsTjJPR3A0ZWl0aWFsVnhNVU5xYjNrd1ZHeE9VSFZoTkdwQ1UyWklNbVpPVEZsTmVrNUtPVkZZZVhCQ1Z6WkVOa3BNZFU4d2RHMXJjalJSVEZoSFpFaFdLMlp5VXpWWWMwbFBlbWRMV1Vwb00wY3dlR1JWZERsbkt6SjNlbTVzYjNwalFsVmtZblZLV0dST2RGYzNVVlZUV1dWU2NFTTBPRlZuVlc1WVJFNVhZbXRrYVdGSWFsRTlQU0lzSW0xaFl5STZJbVV5TUdVNE1tVXdNRFl5WkdObE1qQTFNRFJoTldFeU9XWTBPRFZtTXpBMVlXRmxZMlF4TURRMk1HWmxORGd6Tm1Nd1ptTmxNRFZsT0RBNVlXWm1PRE1pTENKMFlXY2lPaUlpZlE9PQ==', 1795764721),
('qfReQfpqxdxj4gT8RljQeJSqZKN0Ieq3GZi9YGdg', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbTVMU0RkeWVsWkJiek5vTTJ3NFVYQjNSMGd3ZFdjOVBTSXNJblpoYkhWbElqb2lVSGRIUVc1d1NXcFVNR1k0VTFobGJXMXZUbXhhWjFSMVEzZEdNak5oTVVsdkx6QXJibWQ2TTJ0S05tcDJTV3BsTTFONmJXWkxjRmMyVTBKd1RXMVlTVzlrUXpKSmREZzJZMUZRTkZSMFIzZHBRUzlIY2xCbk0yRTNSV2hKTjBSYWEzZG9RMHBOYVVveGMyMHhUVnBETWpnNEsyZHZhRVp4U0VSNWVXRlZWVVpWV1dsVGVsVnVObWRhVURoVmVrUTBRVlZrTVZRdk4zbHdMek5uVGpkclRXMWFjMEZQZUd4MGNGTm5QU0lzSW0xaFl5STZJak5tTkRGbFlqQTNZalUyWVRJeE1XVmhOelk1TVdSbE4yWmlaV00zWkdJd1pHRmxZMkppTm1VeE1EZGhZamxqTURrM01UVXdNMlptT1dNeE5tSmpNMk1pTENKMFlXY2lPaUlpZlE9PQ==', 1795765288),
('sPxnVtGOlOtfAFQkomfldQcJoioLUoXJAFaq5mBZ', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbTFNV0cwMksxVlhNVGxsYlV3dk5VcHVRMmc1YkVFOVBTSXNJblpoYkhWbElqb2lLek1ySzFweU1sWkhkbFo2WlhSSFEzTXZOV1JYVG1WSmJtaHhNSEV2UjIxclRHSkxPRGRJZEM5d00wWTNhMVowTm13eGNraHdkSEU0VGk5bVdVOW9ZbFl6V2pSTU1ITkNXbVZSYW5OT1EwSlliVGg0YzFBMlNrMUtMMFJyTmtFNFVHZEVOMlpVUlZKd1lWbEVVV293Ym1aUGN5OUZWR3gyTXpobGVVcG1TRlZrYjA1TWFGaHVkM0pXV1dwVlMzZGxjakJ2Vm0wMFoxRlpTVXhaWjA1S09XUjFaMVZsV1dScE9FOHdjREpaVlZOMWVuVlJhUzlJV2pkSGNHeEJiWGhTUjJKTFlXb3dRbmQ1WTA5RmFtTm9Ua3MzUnk4MmFrcEpkWEUxUVZrMVJEUkhlV0pTVDNkaVJ6RmtURWhqVEZSSE9ETTNXbnBEWXpKV2QxRnZjSEJwWWtGS1YyMVNZWE0xUVd3eFJrZFpiamxYYkZsclZYcDRVRVJWZEZVclN6TndTMDF0UzBSbFVYTk9UR2M5SWl3aWJXRmpJam9pT1dJek56Vmxaak5sWW1JME9ETTBOelEyWkdNME5EQmpaakptWlRJeVlqUTFZV0U1WVRkbFl6RmlOV000T1RKaU5Ea3paR1EwTVROaE1URmhaV1k1TlNJc0luUmhaeUk2SWlKOQ==', 1795765313),
('tFfyCn1BvdynZYHStcojWlkRpoYcYn0Jt3BJkgn3', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJalZNUmpsaU9YRlRVak5TVjFkaWRHRnBRemd3TWxFOVBTSXNJblpoYkhWbElqb2lhWFJXTUhBelRpOTVNamxGSzJSQlZYTlFhVU5ZTldNMmJEQlJNMlJ6VVRFeldHeHVaMkZyZW1kdWNGTlVjbWx0WlhGdVVpdFpaQzlJYlhCYWIyTjJRbVJIT0hwQlNVTlFhMHRXUmpKUFNtRjJjVWs1TDBVM0wyeGllSEUyVW1wdE5YVkNSVlppTW5kek9Ib3pVRWx4TUdaWWFrRTFZMWg0VEZGWFVHcFNOV0o0YTNaMlRGSkRiV3RKVVdFM0wwNHpaRlozTUhBNWJWaE9UVTkwUkhabWNXcEhkVVJxVUZKMk9HUldVM1JxVGl0QlQyOWhkSEYzUWtsNVNrSXdZVnBMUkdabU1UTkhUQzl1ZVRWNmVWRjNjRFJXUW1OdGNqRkpOVVpsY2pkWlUzcHZSbXd5VjFKUlJsSjVVek5wTUc0MlRWSndjM0p6WkhBeGVsUkdZbkphYWxScVJuaFVWM0ZuZUVKWGNpOWhiekZOVDNCdU5WZDFkMmREVW5sTlIwWXdUSEZGTTFOUk9ETmhka2s5SWl3aWJXRmpJam9pWkRReE5tTTFOekppWlRKbE5EWTNNak5sTm1ZMVltRXpNekZrT1RJeVl6UmtNV0ZtTW1RMlpXUTJaVGd3TlRjME16UXlZbVV5T1RaalkyVmxaR0V6WWlJc0luUmhaeUk2SWlKOQ==', 1795764907),
('VBZze2LmmF4CBhXqE071dEc4HeDjlIzqCfwnKSGv', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJamxrY20xRlpuQk5kWEpVYldSU1JVdFNha1ZwTjBFOVBTSXNJblpoYkhWbElqb2lZV05FUTFOM1JVSXJNWGg1U0ZZMFdYSlRRMEZ1VVZkd1lsbEtibWgzYzJKVlRHVjRlR1JoWVZWbFRHd3haazVuUlZVeFdVbEhTM2h1VkZSWVNGbEZRV3BFVFdZNWFESXhXVmMxZWtaMVdtdG9jRGxzWWtnMU9UUnJVazlyYzFGNGRUWk1jVGNyWVVzd1FVOWhZWFZpTkRoUVJFOURTMmxrZW10blNXNHlUMUY0YldwWlpYZFVTbHAxZDIweVpuQXJiR2hPTW5oT2NuVjNlR1oyT1hFdlYxZEZjMHRSTlVkeFRIRlpkMXBaVW5oRU1saDZiVGxyVWt0RWNuVnFjMjlSTWpGcGVHZzJWREZFVUd3d1JIRjZSRVJwUjBsS2JUaHpiRWRaYUZKWWJHZFVUaloyTDJaRlNrOVNUREpFZHl0Q1pGTkRTMFJKTUhobGFTdElTM1ZEYm1zMVZtNHlSMFpsVXprM2FtZFdhVGsxYjBWaGN6WXdVemxVTTI1bE1FaG9jbW8wYW1ORFJHSjRMelE5SWl3aWJXRmpJam9pTTJGbE5tVTVOR0V3TjJVNFpqZzJZalU0Wm1abE1tSTRNekk1WmpWa01XWXhPVFJsTnpaaU9XUmpZek16WldaallUWmpNMlpsWXprek9EazRNMk0wTWlJc0luUmhaeUk2SWlKOQ==', 1795764887),
('WPhBzcxIHFSoc5cZwhe9JqzbxjcBHyOuBTC3veyY', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbFp6ZEdSblEyNVZWVVZuZUhaYWRqRjVWMUZzZEdjOVBTSXNJblpoYkhWbElqb2lNRXBCT0U5TWJEaG5kblF6VlUwMVZIbElVakZ5YnpGcWMzSlBkRFY2U1hSRlkwNVllbHBXVVRWbWJIcFJjRXBJZUd0MFlYUTNOblpJZWtGRWFVODBaMFJLWVhoRE1qVm5aV2x2WmxWTVVIRTFNMVpLUkZkbGFWcFRVVzkxTldGMWFIWk9jR3g0V0dSc1pUWkRTbkpPYVdadk16QXlUR3Q2Y0M4d2JraFRNMGhsVGxCM1VHTm5jakZtZVV4V1ZtNXBUVWswZFU5a01tOXRWMlZWTlZkTE9WWXpLMHRSTjJsTVNFRkNZbTV5V1RCRVNVRjBkVXRIVkRkSU16QnVSR1pJTVVSR1RHdE9XVnAxZDBOWGQwdzNNV3RqTUZwWmNXMVdNV1Z0TW1sRGVrcGtaazR6VWtWalV5OHlNR2g2VVM5dFV5dHVUblZMZFZreFZHbHRXbGxIVjFSbGNFeDJaa0ZvUlRSaGIwb3JWVk5aVlRKa05qSmlNek50ZFc1TEswb3lSM3B0Ylcxb2MxTnRMelE5SWl3aWJXRmpJam9pTVdaaU1tWmhOVE16TmprM09UUmpORGN5TjJFeFptVTRNREpqTW1NeU5UY3lNV1JoTTJGa016UTBZamhoTXpZd1l6YzBNR05oWVdNMVlUWTBORFZrTUNJc0luUmhaeUk2SWlKOQ==', 1795764897),
('wxwi75Tpk6Ry9O8xdIEPA1pxoqZHN0N90xkk2ZOz', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbXdyYzBGRGVtZHhSMHd3YzFrdldGbFpiVVpxY2xFOVBTSXNJblpoYkhWbElqb2laVFpsYUVkSkwzRXZjbHBGVERjM2EyUjNjMEZGVkVwYU1UTlpWa1pxT1V4aVpHSTNXRkZXVldsS1QxVlFUWE5IY1dwRGVHWkhhMUZUWmxNeVRHOXdTaXRFYVhwbGVISnBOMm8wTnpKT01sbFhVVXBLUkRkSk1YZHpaekZHVTNsek9XaHdZbHBIVWxOVFp6STRRMWhyUkVoeFlUaDBXRzkzVEU1dWNUSk1ZakUyVnpsbFFYWTRORWd6YWt4Q1QyTkdPSEZWVUN0S2RVSlRiWHA0Wm13d2JYWmpaMUpPV1dOUlIycHFRMWszWm5GeVQza3dTWGMyU1d4cksyUmlSbWxWZFVNdmNtMTNOU3RsZVUxSGVVcExVbGhSVlZSUVFsZG1RV1pTVlM4NE0wRlRXWGNyT0hSelJVeFpaV0UzWVRGbU1USkxXRFZ6ZUhwSGFUUlBXRXc0U0hsc1FUSkNha2xCTnpsc1puZG1ObU4zZUM4M00ybzBhR1pxWkc1MVRsaGlhM0U0Tkd3M1kyNUJZa0U5SWl3aWJXRmpJam9pWmpVM01qVTFZemt5WWpFMk1XTTFORE5qTmpNMU9UTTNZams0TWpneVpUQXdPRFZsWlRoall6UTJOekEzT0dRd1lqSTNaREkwTmpobE9UZzJZMlkyT1NJc0luUmhaeUk2SWlKOQ==', 1795765291),
('x4Jv6QUL5jLelcdq7jf156QKRVXTONxbaz7jDNDT', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJalIxWmpCR1oyUmlhVkJHTXk5TmFVbHJjelI1UkZFOVBTSXNJblpoYkhWbElqb2liVFo0VkZaa2RXOXpUR0phUWtFcmFsazJRME5tUjAxdWREVndLMk0yZG0xcFVIRjZUekoyY2tKQ1p5OUpWbVZHVVRNMFpGaGlNRFpZYTFKbWJuQTJSVmhyTmpsdmJVY3dhV2xITWtSalNIQXdPR0pMTkhnck5sQnVVbm95Vm1FNVQzVjJkVm8wVFhvclpWUXZVMmQwTURkc09GSjRhRmxGWTA5Mkx6TkhiblJoTDB4aGFsWkdWSFZ0U1NzMlRVSkVablZaY0VjeFRsUjBTSGdyTDJOdVoyUnhaRkpHU1ZCeFVqY3dQU0lzSW0xaFl5STZJbUV4TWpJNFpXVXlNR0ZpTURRMk1qZ3lOV0V5TnpJd1pqWmhNR000TnpoaFpXTmlPRFkyTURObE5UZG1OV1l5Tm1WaE9ESmtNekptWkRoak5tRTNObVVpTENKMFlXY2lPaUlpZlE9PQ==', 1795764895),
('xAYjybaLj7XR1kcT01cqj9zrnQCCAasbXdcUAsdx', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbmRSTkVkclEzRktjamhwVEZkTWJVWk9XVEJKVVZFOVBTSXNJblpoYkhWbElqb2ljemxxUkdWT1l6ZFFWWEZyYVdRNFpYUkNURlJEVTFOeFJqZHhTMWw0ZW1FeFZTdFVUa3BaYjBzNFRXc3JTQzlKUVVKb0szbDNaWGhGUjNnNWIwNDJRMFV2ZDNSS2VFczViamxoYXpGaGFtNUNjRWx5ZVVKM1EzbFFNbUZGWjJOdE9EbHlhazF2ZVVVdk5HMU1UaXRWZFdwck1HdElPU3RVYVZscFZEbE9OVEJxTkhCNlVUVjRNV1ZQUWtoMFpVRlZZMElyU1RGalZscFFSWGhsVms5RVFqRjRTR3BsVDBWcGJVVTRZMjFHWlVWRGR5OUpiVmQ2TlZjd01VODJSaXR6VGt0aVV6ZHFhakZZTDNCMGFtWjRhak1yZFVwSGR5dFJkSE5rZVhFMGFVTnhkbGhZZEVkalEySmxSbTVPYVhSWmFtbDJOV281V0RkYWR5dFFaMlJPVWt0VFl6RnBWa0pqTkV3M0swdzRSMDFNWWxkdlUzYzlQU0lzSW0xaFl5STZJalZsTldObE16UTRNamxsTURaa01HVXpOakF6TmpObVlXRmhNMkUwTVRJek1UQTJNREJqWkdNNVpHVmxaRGd4WkdJd05ERXpZbU14T0RVek0ySTVNVGdpTENKMFlXY2lPaUlpZlE9PQ==', 1795697396),
('yXh2JV0APYF59cNi2R72Ji9gM8wTGcnv3LRhXLLS', NULL, '49.36.65.114', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJa1J1WVd3d1JYZFhVMHBNTUVGRmNEQXdjbXh6UjBFOVBTSXNJblpoYkhWbElqb2lWMmxUVVVKdUszbENRMVpGTkZwdVNVWkdhR1JWVjJ0WlNXWjZUU3RzZDNGak5Ib3pkWHA0TkdoMlpHSllSa3RDWW1wMVdVTjVVVkYwVFRCV01VdHhhbTlLYTJ0eFVVMDFNR0l4VmprMFlqaEpjMFphVml0MmEwc3pWVlZaV1hkT2FDOW1hSEppTUhsR1pHNDRSVXRuVGk4ck1IaFNkMmxUTUd4blRXUmtjRUZxUVdaM2JsSmFSamg1WjFWcU1GaHlXbmxhVDBZclMwTlpiRWR3TjNWaWRDdHBabGhwVlZoMGJIUlZQU0lzSW0xaFl5STZJalU0TjJVMFlUQXpOamhqWkRRME9USTRPR0ZoWVdFek9USTFZV1JrWmpFeU1XUmxOV1ppTmpoaFltTTNOVFV3TkRobU1qZzFOemRsT1RFM1kyVTJaR0lpTENKMFlXY2lPaUlpZlE9PQ==', 1795765331);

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
(55, 'ai', 'ai.openai_api_key', '\"eyJpdiI6Im92L200Sm9kVUNUOFFlRmp3R0VzZ3c9PSIsInZhbHVlIjoiVzNsNUF2VTd0aE81TDJTSndYcU4yRndaK3JIelZRTzFZL05HSW5HUUdzL2Y2b2VuWjJTdXlBUjJJK3VPdzUvb3ZYaEdCUml4MmplWmpMWUhNOGJ0ay81MFZaM0hMNUR4ZFF3ZjNqUFQ3QnIwRUJqaWFVWGFQbERYUWV1TG9kQXFSbzgwdmk4QVRFNVFpTy9BN28zQ1BIRnZRM3FuVHZ5d2xJdWhrWHZZaW5tVSswQUdWMXZoajN2bi94UTBHVDRSOGxJL0NWYS82b24zbkl6b1JNQ2w5SHVrTXpIa0pKWFNuRkJzd3k1RHZGdz0iLCJtYWMiOiI2ZGViYzIyN2FiMGU1YjE4ZWNjMzUzNzliMTlkODA4MWZhMDkwZjNkNDFiNTI4MDk2MWI1OGU4NDg0YTdhZTAxIiwidGFnIjoiIn0=\"', 'string', 1, 1, NULL, '2026-12-03 08:16:55', '2026-12-03 08:30:17'),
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
(1, 4, 1, 1, '{\"code\": \"monthly\", \"kind\": \"standard\", \"name\": \"Monthly\", \"plan_id\": 1, \"duration\": 30, \"features\": [\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"], \"price_paid\": 14900, \"captured_at\": \"2026-12-02T13:54:21+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'active', 'complimentary', '2026-11-28 08:11:58', '2027-01-09 08:11:58', NULL, 13605, 1, 0, '2026-11-28 08:11:58', 1, NULL, '2026-11-28 08:11:58', '2026-12-03 08:45:01'),
(2, 4, 2, 1, '{\"code\": \"monthly\", \"kind\": \"standard\", \"name\": \"Monthly\", \"plan_id\": 1, \"duration\": 30, \"features\": [\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"], \"price_paid\": 14900, \"captured_at\": \"2026-12-01T16:32:23+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'active', 'direct', '2026-11-30 09:45:34', '2027-01-29 09:45:34', NULL, 200, 0, 0, '2026-11-30 09:45:34', 1, NULL, '2026-11-30 09:45:34', '2026-12-02 08:36:03'),
(3, 7, 3, 1, '{\"code\": \"monthly\", \"kind\": \"standard\", \"name\": \"Monthly\", \"plan_id\": 1, \"duration\": 30, \"features\": [\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"], \"price_paid\": 11920, \"captured_at\": \"2026-12-02T15:29:11+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'active', 'direct', '2026-12-02 09:59:11', '2027-01-01 09:59:11', NULL, 100, 0, 0, '2026-12-02 09:59:11', 0, NULL, '2026-12-02 09:59:11', '2026-12-02 09:59:11'),
(4, 10, 4, 1, '{\"code\": \"monthly\", \"kind\": \"standard\", \"name\": \"Monthly\", \"plan_id\": 1, \"duration\": 30, \"features\": [\"1 QR campaign\", \"AI-generated industry questions\", \"AI review drafting\", \"English, Hindi & Gujarati\", \"Feedback analytics\", \"GST tax invoice\"], \"price_paid\": 11920, \"captured_at\": \"2026-12-03T15:45:12+05:30\", \"usage_reset\": \"term\", \"ai_allowance\": 100, \"qr_allowance\": 1, \"duration_unit\": \"day\", \"profile_allowance\": 1, \"regeneration_allowance\": 2, \"question_generation_allowance\": 10}', 0, 'active', 'direct', '2026-12-03 10:15:12', '2027-01-02 10:15:12', NULL, 100, 1, 0, '2026-12-03 10:15:12', 0, NULL, '2026-12-03 10:15:12', '2026-12-03 10:16:16');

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

--
-- Dumping data for table `subscription_extensions`
--

INSERT INTO `subscription_extensions` (`id`, `subscription_id`, `admin_id`, `extension_type`, `mode`, `previous_expires_at`, `new_expires_at`, `previous_ai_allowance`, `new_ai_allowance`, `reason`, `payment_reference`, `mandate_resolution`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'complimentary', 'days', '2026-12-03 08:11:58', '2026-12-10 08:11:58', 5, 1005, 'audited', NULL, NULL, '2026-11-28 08:13:31', '2026-11-28 08:13:31');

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
(8, 'reseller_commission', 'Reseller commission (inward)', '996111', 18.00, 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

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
  `credentials_sent_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `business_account_id`, `name`, `email`, `mobile`, `role`, `email_verified_at`, `mobile_verified_at`, `password`, `activation_token`, `activation_expires_at`, `remember_token`, `created_at`, `updated_at`, `must_change_password`, `credentials_sent_at`) VALUES
(3, 3, 'Krunal Shah', 'shahkrunal83@gmail.com', '9824773136', 'owner', NULL, NULL, '$2y$12$a53GnuVJycJ5ZxHG7bjTeuaT0TGhX1aUqCu3qTgtNBavYAcM8Efty', NULL, NULL, NULL, '2026-11-26 11:49:19', '2026-11-26 11:49:19', 0, NULL),
(4, 4, 'Prerna Parekh', 'dev5.apolloinfotech@gmail.com', '9723391747', 'owner', '2026-11-26 12:16:11', NULL, '$2y$12$vItdXRF4xaF0QbOPkVMnB.PxrXJ68fMH9MLfaCrvGnXLhEDEVMHG6', NULL, NULL, NULL, '2026-11-26 12:16:00', '2026-11-26 12:16:11', 0, NULL),
(6, 6, 'Krupa Shah', 'krupashah@gmail.com', '9790954014', 'owner', NULL, NULL, '$2y$12$9zLtR6uPLbzHBXyWle.ttOmloGESNItO9VDxRZ6izJZnUA/ZcGRR2', NULL, NULL, NULL, '2026-11-30 10:39:35', '2026-11-30 10:39:35', 0, NULL),
(7, 7, 'Priya Shah', 'priya.shah.demo@example.com', '9876501234', 'owner', '2026-12-02 10:15:24', NULL, '$2y$12$vItdXRF4xaF0QbOPkVMnB.PxrXJ68fMH9MLfaCrvGnXLhEDEVMHG6', NULL, '2026-12-09 09:31:12', NULL, '2026-12-02 09:31:12', '2026-12-02 10:15:24', 0, NULL),
(8, 8, 'Manoj', 'manojchaudhary74383@gmail.com', '9662448926', 'owner', '2026-12-02 11:48:26', NULL, '$2y$12$GEDmj9tAEkjE30ZCHWKcJe0s2c6QeMom2xCyH./aPFaU6bS4JN2Py', NULL, NULL, NULL, '2026-12-02 11:40:38', '2026-12-02 11:48:26', 0, NULL),
(9, 10, 'Rahul Mehta', 'angelrathod96@gmail.com', '9000010002', 'owner', '2026-12-03 09:45:40', NULL, '$2y$12$6e7rbjK0FjKnsHQTj1MUU.Bmaz4GDQpfXxto8dmAi5h5jMIk8nc6u', NULL, NULL, 'qOjzIEJQOtgrePoBuz4qigMehmStGcZ6FBwVdjRCGDjAQRnGLH4Idf6E0uMQ', '2026-12-03 09:45:40', '2026-12-03 10:31:18', 0, '2026-12-03 09:45:40');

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
  ADD KEY `feedback_sessions_rating_bucket_index` (`rating_bucket`);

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
  ADD KEY `users_mobile_index` (`mobile`),
  ADD KEY `users_business_account_id_foreign` (`business_account_id`);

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ai_usage_logs`
--
ALTER TABLE `ai_usage_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `ai_usage_reservations`
--
ALTER TABLE `ai_usage_reservations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `approved_print_designs`
--
ALTER TABLE `approved_print_designs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=92;

--
-- AUTO_INCREMENT for table `billing_profiles`
--
ALTER TABLE `billing_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blog_categories`
--
ALTER TABLE `blog_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_accounts`
--
ALTER TABLE `business_accounts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `business_api_keys`
--
ALTER TABLE `business_api_keys`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `business_products_services`
--
ALTER TABLE `business_products_services`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `business_profiles`
--
ALTER TABLE `business_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `company_tax_profiles`
--
ALTER TABLE `company_tax_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `complimentary_entitlements`
--
ALTER TABLE `complimentary_entitlements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=82;

--
-- AUTO_INCREMENT for table `feedback_sessions`
--
ALTER TABLE `feedback_sessions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `notification_logs`
--
ALTER TABLE `notification_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `notification_templates`
--
ALTER TABLE `notification_templates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `policy_pages`
--
ALTER TABLE `policy_pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `policy_versions`
--
ALTER TABLE `policy_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `questionnaire_versions`
--
ALTER TABLE `questionnaire_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `questions`
--
ALTER TABLE `questions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=130;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reseller_customer_assignments`
--
ALTER TABLE `reseller_customer_assignments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `reseller_customer_transfer_logs`
--
ALTER TABLE `reseller_customer_transfer_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reseller_marketing_materials`
--
ALTER TABLE `reseller_marketing_materials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reseller_payout_profiles`
--
ALTER TABLE `reseller_payout_profiles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reseller_referral_events`
--
ALTER TABLE `reseller_referral_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `review_drafts`
--
ALTER TABLE `review_drafts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `review_events`
--
ALTER TABLE `review_events`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=197;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `subscription_extensions`
--
ALTER TABLE `subscription_extensions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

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
-- Constraints for table `campaign_product_service`
--
ALTER TABLE `campaign_product_service`
  ADD CONSTRAINT `campaign_product_service_business_products_service_id_foreign` FOREIGN KEY (`business_products_service_id`) REFERENCES `business_products_services` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `campaign_product_service_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `complimentary_entitlements`
--
ALTER TABLE `complimentary_entitlements`
  ADD CONSTRAINT `complimentary_entitlements_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`),
  ADD CONSTRAINT `complimentary_entitlements_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `complimentary_entitlements_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);

--
-- Constraints for table `coupons`
--
ALTER TABLE `coupons`
  ADD CONSTRAINT `coupons_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `coupon_usages`
--
ALTER TABLE `coupon_usages`
  ADD CONSTRAINT `coupon_usages_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `coupon_usages_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`),
  ADD CONSTRAINT `coupon_usages_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `credit_notes`
--
ALTER TABLE `credit_notes`
  ADD CONSTRAINT `credit_notes_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  ADD CONSTRAINT `credit_notes_refund_id_foreign` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`);

--
-- Constraints for table `credit_note_items`
--
ALTER TABLE `credit_note_items`
  ADD CONSTRAINT `credit_note_items_credit_note_id_foreign` FOREIGN KEY (`credit_note_id`) REFERENCES `credit_notes` (`id`),
  ADD CONSTRAINT `credit_note_items_invoice_item_id_foreign` FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items` (`id`);

--
-- Constraints for table `expenses`
--
ALTER TABLE `expenses`
  ADD CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`);

--
-- Constraints for table `feedback_answers`
--
ALTER TABLE `feedback_answers`
  ADD CONSTRAINT `feedback_answers_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedback_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`);

--
-- Constraints for table `feedback_sessions`
--
ALTER TABLE `feedback_sessions`
  ADD CONSTRAINT `feedback_sessions_business_products_service_id_foreign` FOREIGN KEY (`business_products_service_id`) REFERENCES `business_products_services` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `feedback_sessions_questionnaire_version_id_foreign` FOREIGN KEY (`questionnaire_version_id`) REFERENCES `questionnaire_versions` (`id`),
  ADD CONSTRAINT `feedback_sessions_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);

--
-- Constraints for table `gateway_settlement_items`
--
ALTER TABLE `gateway_settlement_items`
  ADD CONSTRAINT `gateway_settlement_items_gateway_settlement_id_foreign` FOREIGN KEY (`gateway_settlement_id`) REFERENCES `gateway_settlements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `gateway_settlement_items_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);

--
-- Constraints for table `invoices`
--
ALTER TABLE `invoices`
  ADD CONSTRAINT `invoices_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `invoices_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `invoices_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `invoice_items`
--
ALTER TABLE `invoice_items`
  ADD CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`),
  ADD CONSTRAINT `invoice_items_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`);

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `orders_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`),
  ADD CONSTRAINT `orders_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`),
  ADD CONSTRAINT `order_items_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

--
-- Constraints for table `payment_mandates`
--
ALTER TABLE `payment_mandates`
  ADD CONSTRAINT `payment_mandates_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);

--
-- Constraints for table `permission_role`
--
ALTER TABLE `permission_role`
  ADD CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `physical_orders`
--
ALTER TABLE `physical_orders`
  ADD CONSTRAINT `physical_orders_approved_print_design_id_foreign` FOREIGN KEY (`approved_print_design_id`) REFERENCES `approved_print_designs` (`id`),
  ADD CONSTRAINT `physical_orders_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `physical_orders_physical_product_id_foreign` FOREIGN KEY (`physical_product_id`) REFERENCES `physical_products` (`id`),
  ADD CONSTRAINT `physical_orders_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);

--
-- Constraints for table `policy_acceptances`
--
ALTER TABLE `policy_acceptances`
  ADD CONSTRAINT `policy_acceptances_policy_page_id_foreign` FOREIGN KEY (`policy_page_id`) REFERENCES `policy_pages` (`id`),
  ADD CONSTRAINT `policy_acceptances_policy_version_id_foreign` FOREIGN KEY (`policy_version_id`) REFERENCES `policy_versions` (`id`);

--
-- Constraints for table `policy_versions`
--
ALTER TABLE `policy_versions`
  ADD CONSTRAINT `policy_versions_policy_page_id_foreign` FOREIGN KEY (`policy_page_id`) REFERENCES `policy_pages` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questionnaire_versions`
--
ALTER TABLE `questionnaire_versions`
  ADD CONSTRAINT `questionnaire_versions_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `questions`
--
ALTER TABLE `questions`
  ADD CONSTRAINT `questions_questionnaire_version_id_foreign` FOREIGN KEY (`questionnaire_version_id`) REFERENCES `questionnaire_versions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `question_templates`
--
ALTER TABLE `question_templates`
  ADD CONSTRAINT `question_templates_industry_id_foreign` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `receipt_vouchers`
--
ALTER TABLE `receipt_vouchers`
  ADD CONSTRAINT `receipt_vouchers_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`),
  ADD CONSTRAINT `receipt_vouchers_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `refunds`
--
ALTER TABLE `refunds`
  ADD CONSTRAINT `refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`),
  ADD CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);

--
-- Constraints for table `resellers`
--
ALTER TABLE `resellers`
  ADD CONSTRAINT `resellers_reseller_pricing_profile_id_foreign` FOREIGN KEY (`reseller_pricing_profile_id`) REFERENCES `reseller_pricing_profiles` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reseller_commission_rules`
--
ALTER TABLE `reseller_commission_rules`
  ADD CONSTRAINT `reseller_commission_rules_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_commission_transactions`
--
ALTER TABLE `reseller_commission_transactions`
  ADD CONSTRAINT `rct_payout_request_fk` FOREIGN KEY (`reseller_payout_request_id`) REFERENCES `reseller_payout_requests` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reseller_commission_transactions_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `reseller_commission_transactions_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_customer_assignments`
--
ALTER TABLE `reseller_customer_assignments`
  ADD CONSTRAINT `reseller_customer_assignments_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `reseller_customer_assignments_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_customer_transfer_logs`
--
ALTER TABLE `reseller_customer_transfer_logs`
  ADD CONSTRAINT `reseller_customer_transfer_logs_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`),
  ADD CONSTRAINT `reseller_customer_transfer_logs_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);

--
-- Constraints for table `reseller_marketing_materials`
--
ALTER TABLE `reseller_marketing_materials`
  ADD CONSTRAINT `reseller_marketing_materials_industry_id_foreign` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `reseller_payout_profiles`
--
ALTER TABLE `reseller_payout_profiles`
  ADD CONSTRAINT `reseller_payout_profiles_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_payout_requests`
--
ALTER TABLE `reseller_payout_requests`
  ADD CONSTRAINT `reseller_payout_requests_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_plan_prices`
--
ALTER TABLE `reseller_plan_prices`
  ADD CONSTRAINT `reseller_plan_prices_reseller_pricing_profile_id_foreign` FOREIGN KEY (`reseller_pricing_profile_id`) REFERENCES `reseller_pricing_profiles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reseller_product_discounts`
--
ALTER TABLE `reseller_product_discounts`
  ADD CONSTRAINT `reseller_product_discounts_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `reseller_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reseller_referral_events`
--
ALTER TABLE `reseller_referral_events`
  ADD CONSTRAINT `reseller_referral_events_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `reseller_referral_events_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_users`
--
ALTER TABLE `reseller_users`
  ADD CONSTRAINT `reseller_users_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `reseller_wallet_transactions`
--
ALTER TABLE `reseller_wallet_transactions`
  ADD CONSTRAINT `reseller_wallet_transactions_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);

--
-- Constraints for table `review_campaigns`
--
ALTER TABLE `review_campaigns`
  ADD CONSTRAINT `review_campaigns_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `review_campaigns_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`);

--
-- Constraints for table `review_drafts`
--
ALTER TABLE `review_drafts`
  ADD CONSTRAINT `review_drafts_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `review_events`
--
ALTER TABLE `review_events`
  ADD CONSTRAINT `review_events_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `review_events_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);

--
-- Constraints for table `shipments`
--
ALTER TABLE `shipments`
  ADD CONSTRAINT `shipments_physical_order_id_foreign` FOREIGN KEY (`physical_order_id`) REFERENCES `physical_orders` (`id`);

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`),
  ADD CONSTRAINT `subscriptions_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `subscriptions_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`);

--
-- Constraints for table `subscription_extensions`
--
ALTER TABLE `subscription_extensions`
  ADD CONSTRAINT `subscription_extensions_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`),
  ADD CONSTRAINT `subscription_extensions_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);

--
-- Constraints for table `support_ticket_messages`
--
ALTER TABLE `support_ticket_messages`
  ADD CONSTRAINT `support_ticket_messages_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
