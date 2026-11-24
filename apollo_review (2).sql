-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Nov 24, 2026 at 12:55 PM
-- Server version: 8.0.31
-- PHP Version: 8.1.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `apollo_review`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
CREATE TABLE IF NOT EXISTS `admins` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL,
  `two_factor_secret` text COLLATE utf8mb4_unicode_ci,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `last_login_ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`),
  KEY `admins_role_id_foreign` (`role_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role_id`, `two_factor_secret`, `two_factor_confirmed_at`, `is_active`, `last_login_at`, `last_login_ip`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Super Admin', 'admin@example.com', '$2y$12$XDnQ5NH5y44/nZOJWtFiROP1srK9iC6UOJ4JAdrb6Kv2ZMJdMoO36', 1, NULL, NULL, 1, '2026-11-24 11:43:07', '127.0.0.1', NULL, '2026-11-24 10:47:37', '2026-11-24 11:43:07');

-- --------------------------------------------------------

--
-- Table structure for table `admin_password_reset_tokens`
--

DROP TABLE IF EXISTS `admin_password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `admin_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_allowance_packages`
--

DROP TABLE IF EXISTS `ai_allowance_packages`;
CREATE TABLE IF NOT EXISTS `ai_allowance_packages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `generations` int UNSIGNED NOT NULL,
  `price` bigint UNSIGNED NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `ai_model_rates`;
CREATE TABLE IF NOT EXISTS `ai_model_rates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `model` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_per_million_usd` decimal(10,4) NOT NULL,
  `output_per_million_usd` decimal(10,4) NOT NULL,
  `usd_inr` decimal(8,4) NOT NULL DEFAULT '84.0000',
  `effective_from` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_prompt_versions`
--

DROP TABLE IF EXISTS `ai_prompt_versions`;
CREATE TABLE IF NOT EXISTS `ai_prompt_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `purpose` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int UNSIGNED NOT NULL,
  `system_prompt` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_prompt_versions_purpose_version_unique` (`purpose`,`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage_logs`
--

DROP TABLE IF EXISTS `ai_usage_logs`;
CREATE TABLE IF NOT EXISTS `ai_usage_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED DEFAULT NULL,
  `business_profile_id` bigint UNSIGNED DEFAULT NULL,
  `review_campaign_id` bigint UNSIGNED DEFAULT NULL,
  `request_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `input_tokens` int UNSIGNED NOT NULL DEFAULT '0',
  `output_tokens` int UNSIGNED NOT NULL DEFAULT '0',
  `estimated_cost_inr` decimal(12,6) NOT NULL DEFAULT '0.000000',
  `actual_cost_inr` decimal(12,6) DEFAULT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_regeneration` tinyint(1) NOT NULL DEFAULT '0',
  `duration_ms` int UNSIGNED NOT NULL DEFAULT '0',
  `error_code` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ai_usage_logs_created_at_index` (`created_at`),
  KEY `ai_usage_logs_business_account_id_foreign` (`business_account_id`),
  KEY `ai_usage_logs_business_profile_id_foreign` (`business_profile_id`),
  KEY `ai_usage_logs_review_campaign_id_foreign` (`review_campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ai_usage_reservations`
--

DROP TABLE IF EXISTS `ai_usage_reservations`;
CREATE TABLE IF NOT EXISTS `ai_usage_reservations` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint UNSIGNED NOT NULL,
  `feedback_session_id` bigint UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reserved',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_usage_reservations_idempotency_key_unique` (`idempotency_key`),
  KEY `ai_usage_reservations_subscription_id_foreign` (`subscription_id`),
  KEY `ai_usage_reservations_feedback_session_id_foreign` (`feedback_session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `approved_print_designs`
--

DROP TABLE IF EXISTS `approved_print_designs`;
CREATE TABLE IF NOT EXISTS `approved_print_designs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_campaign_id` bigint UNSIGNED NOT NULL,
  `snapshot` json NOT NULL,
  `artwork_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `approved_print_designs_review_campaign_id_foreign` (`review_campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `actor_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_id` bigint UNSIGNED DEFAULT NULL,
  `action` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject_id` bigint UNSIGNED DEFAULT NULL,
  `before` json DEFAULT NULL,
  `after` json DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
(7, 'admin', 1, 'admin.login', 'admin', 1, NULL, NULL, NULL, '127.0.0.1', '2026-11-24 11:43:07');

-- --------------------------------------------------------

--
-- Table structure for table `billing_profiles`
--

DROP TABLE IF EXISTS `billing_profiles`;
CREATE TABLE IF NOT EXISTS `billing_profiles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint UNSIGNED NOT NULL,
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
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `billing_profiles_owner_type_owner_id_index` (`owner_type`,`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

DROP TABLE IF EXISTS `blogs`;
CREATE TABLE IF NOT EXISTS `blogs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `blog_category_id` bigint UNSIGNED DEFAULT NULL,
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
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blogs_slug_unique` (`slug`),
  KEY `blogs_published_at_index` (`published_at`),
  KEY `blogs_blog_category_id_foreign` (`blog_category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_categories`
--

DROP TABLE IF EXISTS `blog_categories`;
CREATE TABLE IF NOT EXISTS `blog_categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_accounts`
--

DROP TABLE IF EXISTS `business_accounts`;
CREATE TABLE IF NOT EXISTS `business_accounts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `onboarded_at` timestamp NULL DEFAULT NULL,
  `trial_used` tinyint(1) NOT NULL DEFAULT '0',
  `reseller_access_allowed` tinyint(1) NOT NULL DEFAULT '1',
  `admin_notes` text COLLATE utf8mb4_unicode_ci,
  `deletion_requested_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `business_accounts`
--

INSERT INTO `business_accounts` (`id`, `name`, `status`, `onboarded_at`, `trial_used`, `reseller_access_allowed`, `admin_notes`, `deletion_requested_at`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Apollo infotech', 'active', NULL, 0, 1, NULL, NULL, '2026-11-24 12:25:37', '2026-11-24 12:25:37', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `business_products_services`
--

DROP TABLE IF EXISTS `business_products_services`;
CREATE TABLE IF NOT EXISTS `business_products_services` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_profile_id` bigint UNSIGNED NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `business_products_services_business_profile_id_foreign` (`business_profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `business_profiles`
--

DROP TABLE IF EXISTS `business_profiles`;
CREATE TABLE IF NOT EXISTS `business_profiles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED NOT NULL,
  `industry_id` bigint UNSIGNED DEFAULT NULL,
  `custom_industry` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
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
  PRIMARY KEY (`id`),
  KEY `business_profiles_business_account_id_foreign` (`business_account_id`),
  KEY `business_profiles_industry_id_foreign` (`industry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
CREATE TABLE IF NOT EXISTS `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cache`
--

INSERT INTO `cache` (`key`, `value`, `expiration`) VALUES
('apollo_review_cache_apollo.settings', 'a:52:{s:13:\"trial.enabled\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:10:\"trial.days\";a:2:{s:1:\"v\";i:14;s:3:\"enc\";b:0;}s:20:\"trial.ai_generations\";a:2:{s:1:\"v\";i:5;s:3:\"enc\";b:0;}s:23:\"trial.business_profiles\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:31:\"trial.regenerations_per_session\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:24:\"trial.notify_days_before\";a:2:{s:1:\"v\";i:2;s:3:\"enc\";b:0;}s:25:\"trial.notify_ai_remaining\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:23:\"subscription.grace_days\";a:2:{s:1:\"v\";i:3;s:3:\"enc\";b:0;}s:26:\"subscription.reminder_days\";a:2:{s:1:\"v\";a:3:{i:0;i:7;i:1;i:3;i:2;i:1;}s:3:\"enc\";b:0;}s:30:\"subscription.auto_renew_cycles\";a:2:{s:1:\"v\";i:10;s:3:\"enc\";b:0;}s:34:\"commerce.intro_renews_as_plan_code\";a:2:{s:1:\"v\";s:6:\"annual\";s:3:\"enc\";b:0;}s:15:\"commerce.combos\";a:2:{s:1:\"v\";a:2:{i:0;a:6:{s:4:\"code\";s:12:\"ANNUAL_STAND\";s:4:\"name\";s:48:\"Annual subscription + Premium Acrylic Desk Stand\";s:5:\"price\";i:179900;s:6:\"active\";b:1;s:9:\"plan_code\";s:6:\"annual\";s:12:\"product_slug\";s:26:\"premium-acrylic-desk-stand\";}i:1;a:6:{s:4:\"code\";s:11:\"INTRO_STAND\";s:4:\"name\";s:48:\"Introductory annual + Premium Acrylic Desk Stand\";s:5:\"price\";i:129900;s:6:\"active\";b:1;s:9:\"plan_code\";s:12:\"intro_annual\";s:12:\"product_slug\";s:26:\"premium-acrylic-desk-stand\";}}s:3:\"enc\";b:0;}s:21:\"reseller.auto_approve\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:29:\"reseller.referral_cookie_days\";a:2:{s:1:\"v\";i:30;s:3:\"enc\";b:0;}s:27:\"reseller.attribution_months\";a:2:{s:1:\"v\";i:0;s:3:\"enc\";b:0;}s:29:\"reseller.commission_hold_days\";a:2:{s:1:\"v\";i:15;s:3:\"enc\";b:0;}s:33:\"reseller.auto_approve_commissions\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:19:\"reseller.min_payout\";a:2:{s:1:\"v\";i:50000;s:3:\"enc\";b:0;}s:36:\"reseller.commission_on_wallet_orders\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:26:\"reseller.invite_valid_days\";a:2:{s:1:\"v\";i:7;s:3:\"enc\";b:0;}s:26:\"reseller.show_public_rates\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:28:\"reseller.commission_gst_rate\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:17:\"reseller.tds_rate\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:22:\"reseller.tds_threshold\";a:2:{s:1:\"v\";i:0;s:3:\"enc\";b:0;}s:16:\"wallet.min_topup\";a:2:{s:1:\"v\";i:100000;s:3:\"enc\";b:0;}s:16:\"wallet.max_topup\";a:2:{s:1:\"v\";i:50000000;s:3:\"enc\";b:0;}s:24:\"wallet.low_balance_alert\";a:2:{s:1:\"v\";i:200000;s:3:\"enc\";b:0;}s:30:\"tax.shipping_follows_principal\";a:2:{s:1:\"v\";b:1;s:3:\"enc\";b:0;}s:18:\"gst.b2cl_threshold\";a:2:{s:1:\"v\";i:10000000;s:3:\"enc\";b:0;}s:30:\"finance.ai_cost_per_generation\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:39:\"finance.support_cost_per_customer_month\";a:2:{s:1:\"v\";i:1500;s:3:\"enc\";b:0;}s:25:\"finance.fixed_infra_month\";a:2:{s:1:\"v\";i:500000;s:3:\"enc\";b:0;}s:27:\"finance.gateway_fee_percent\";a:2:{s:1:\"v\";s:1:\"2\";s:3:\"enc\";b:0;}s:31:\"finance.gateway_fee_gst_percent\";a:2:{s:1:\"v\";s:2:\"18\";s:3:\"enc\";b:0;}s:17:\"admin.require_2fa\";a:2:{s:1:\"v\";b:0;s:3:\"enc\";b:0;}s:34:\"retention.incomplete_feedback_days\";a:2:{s:1:\"v\";i:30;s:3:\"enc\";b:0;}s:8:\"ai.model\";a:2:{s:1:\"v\";s:12:\"gpt-4.1-mini\";s:3:\"enc\";b:0;}s:18:\"ai.timeout_seconds\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:14:\"ai.retry_limit\";a:2:{s:1:\"v\";i:1;s:3:\"enc\";b:0;}s:20:\"ai.max_output_tokens\";a:2:{s:1:\"v\";i:800;s:3:\"enc\";b:0;}s:20:\"ai.max_comment_chars\";a:2:{s:1:\"v\";i:600;s:3:\"enc\";b:0;}s:16:\"ai.review_length\";a:2:{s:1:\"v\";s:6:\"medium\";s:3:\"enc\";b:0;}s:28:\"ai.regenerations_per_session\";a:2:{s:1:\"v\";i:2;s:3:\"enc\";b:0;}s:33:\"ai.question_generations_per_month\";a:2:{s:1:\"v\";i:10;s:3:\"enc\";b:0;}s:21:\"ai.monthly_budget_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:18:\"ai.daily_alert_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:20:\"ai.monthly_alert_inr\";a:2:{s:1:\"v\";s:1:\"0\";s:3:\"enc\";b:0;}s:34:\"abuse.max_sessions_per_ip_per_hour\";a:2:{s:1:\"v\";i:20;s:3:\"enc\";b:0;}s:27:\"questionnaire.min_questions\";a:2:{s:1:\"v\";i:3;s:3:\"enc\";b:0;}s:27:\"questionnaire.max_questions\";a:2:{s:1:\"v\";i:8;s:3:\"enc\";b:0;}s:31:\"questionnaire.default_questions\";a:2:{s:1:\"v\";i:5;s:3:\"enc\";b:0;}s:28:\"questionnaire.max_text_chars\";a:2:{s:1:\"v\";i:500;s:3:\"enc\";b:0;}}', 2110881532),
('apollo_review_cache_b95cd370efcdece21569bbc0a6e262f3', 'i:4;', 1795526693),
('apollo_review_cache_b95cd370efcdece21569bbc0a6e262f3:timer', 'i:1795526692;', 1795526692);

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE IF NOT EXISTS `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `campaign_product_service`
--

DROP TABLE IF EXISTS `campaign_product_service`;
CREATE TABLE IF NOT EXISTS `campaign_product_service` (
  `review_campaign_id` bigint UNSIGNED NOT NULL,
  `business_products_service_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`review_campaign_id`,`business_products_service_id`),
  KEY `campaign_product_service_business_products_service_id_foreign` (`business_products_service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `company_tax_profiles`
--

DROP TABLE IF EXISTS `company_tax_profiles`;
CREATE TABLE IF NOT EXISTS `company_tax_profiles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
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
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `company_tax_profiles`
--

INSERT INTO `company_tax_profiles` (`id`, `legal_name`, `trade_name`, `gstin`, `pan`, `address`, `state`, `state_code`, `country`, `billing_email`, `contact_number`, `logo_path`, `authorized_signatory`, `invoice_prefix`, `credit_note_prefix`, `receipt_prefix`, `einvoicing_applicable`, `invoice_footer`, `effective_from`, `is_production_ready`, `created_at`, `updated_at`) VALUES
(1, 'Apollo Infotech', 'Apollo Review', NULL, NULL, 'Registered address to be configured in Admin → GST Settings', 'Gujarat', '24', 'India', NULL, NULL, NULL, NULL, 'AR', 'CN', 'RV', 0, 'This is a computer-generated invoice.', '2026-04-01', 0, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `complimentary_entitlements`
--

DROP TABLE IF EXISTS `complimentary_entitlements`;
CREATE TABLE IF NOT EXISTS `complimentary_entitlements` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED NOT NULL,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subscription_id` bigint UNSIGNED DEFAULT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `days` int UNSIGNED DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `consumed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complimentary_entitlements_business_account_id_foreign` (`business_account_id`),
  KEY `complimentary_entitlements_admin_id_foreign` (`admin_id`),
  KEY `complimentary_entitlements_subscription_id_foreign` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `contact_enquiries`
--

DROP TABLE IF EXISTS `contact_enquiries`;
CREATE TABLE IF NOT EXISTS `contact_enquiries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE IF NOT EXISTS `coupons` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `max_discount` bigint UNSIGNED DEFAULT NULL,
  `min_order` bigint UNSIGNED DEFAULT NULL,
  `applicable_item_types` json DEFAULT NULL,
  `applicable_plan_ids` json DEFAULT NULL,
  `reseller_id` bigint UNSIGNED DEFAULT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `usage_limit` int UNSIGNED DEFAULT NULL,
  `per_customer_limit` int UNSIGNED NOT NULL DEFAULT '1',
  `times_used` int UNSIGNED NOT NULL DEFAULT '0',
  `new_customers_only` tinyint(1) NOT NULL DEFAULT '0',
  `commission_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`),
  KEY `coupons_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupon_usages`
--

DROP TABLE IF EXISTS `coupon_usages`;
CREATE TABLE IF NOT EXISTS `coupon_usages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint UNSIGNED NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `business_account_id` bigint UNSIGNED DEFAULT NULL,
  `discount_amount` bigint NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupon_usages_order_id_unique` (`order_id`),
  KEY `coupon_usages_coupon_id_foreign` (`coupon_id`),
  KEY `coupon_usages_business_account_id_foreign` (`business_account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `credit_notes`
--

DROP TABLE IF EXISTS `credit_notes`;
CREATE TABLE IF NOT EXISTS `credit_notes` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_id` bigint UNSIGNED NOT NULL,
  `refund_id` bigint UNSIGNED DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `supplier_snapshot` json NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `gross_amount` bigint NOT NULL DEFAULT '0',
  `discount_amount` bigint NOT NULL DEFAULT '0',
  `taxable_amount` bigint NOT NULL DEFAULT '0',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL DEFAULT '0',
  `is_gst_adjustment` tinyint(1) NOT NULL DEFAULT '1',
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_notes_number_unique` (`number`),
  UNIQUE KEY `credit_notes_refund_id_unique` (`refund_id`),
  KEY `credit_notes_invoice_id_foreign` (`invoice_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `credit_note_items`
--

DROP TABLE IF EXISTS `credit_note_items`;
CREATE TABLE IF NOT EXISTS `credit_note_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `credit_note_id` bigint UNSIGNED NOT NULL,
  `invoice_item_id` bigint UNSIGNED NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `gross_amount` bigint NOT NULL DEFAULT '0',
  `discount_amount` bigint NOT NULL DEFAULT '0',
  `taxable_amount` bigint NOT NULL DEFAULT '0',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `credit_note_items_credit_note_id_foreign` (`credit_note_id`),
  KEY `credit_note_items_invoice_item_id_foreign` (`invoice_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expenses`
--

DROP TABLE IF EXISTS `expenses`;
CREATE TABLE IF NOT EXISTS `expenses` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `expense_category_id` bigint UNSIGNED NOT NULL,
  `vendor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `vendor_gstin` varchar(15) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `taxable_amount` bigint NOT NULL,
  `gst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL,
  `payment_status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'paid',
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `itc_eligible` tinyint(1) NOT NULL DEFAULT '0',
  `itc_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_claimed',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expenses_vendor_invoice_unique` (`vendor`,`invoice_number`),
  KEY `expenses_expense_category_id_foreign` (`expense_category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `expense_categories`
--

DROP TABLE IF EXISTS `expense_categories`;
CREATE TABLE IF NOT EXISTS `expense_categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_fixed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expense_categories_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE IF NOT EXISTS `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

DROP TABLE IF EXISTS `faqs`;
CREATE TABLE IF NOT EXISTS `faqs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `feedback_answers`;
CREATE TABLE IF NOT EXISTS `feedback_answers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `feedback_session_id` bigint UNSIGNED NOT NULL,
  `question_id` bigint UNSIGNED NOT NULL,
  `value` json NOT NULL,
  `other_text` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `feedback_answers_feedback_session_id_foreign` (`feedback_session_id`),
  KEY `feedback_answers_question_id_foreign` (`question_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `feedback_sessions`
--

DROP TABLE IF EXISTS `feedback_sessions`;
CREATE TABLE IF NOT EXISTS `feedback_sessions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_campaign_id` bigint UNSIGNED NOT NULL,
  `questionnaire_version_id` bigint UNSIGNED DEFAULT NULL,
  `business_products_service_id` bigint UNSIGNED DEFAULT NULL,
  `language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `additional_comments` text COLLATE utf8mb4_unicode_ci,
  `sentiment_score` decimal(4,2) DEFAULT NULL,
  `sentiment` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `feedback_sessions_uuid_unique` (`uuid`),
  KEY `feedback_sessions_ip_hash_index` (`ip_hash`),
  KEY `feedback_sessions_review_campaign_id_foreign` (`review_campaign_id`),
  KEY `feedback_sessions_questionnaire_version_id_foreign` (`questionnaire_version_id`),
  KEY `feedback_sessions_business_products_service_id_foreign` (`business_products_service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gateway_settlements`
--

DROP TABLE IF EXISTS `gateway_settlements`;
CREATE TABLE IF NOT EXISTS `gateway_settlements` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `settlement_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `settlement_date` date DEFAULT NULL,
  `utr` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` bigint NOT NULL DEFAULT '0',
  `fees` bigint NOT NULL DEFAULT '0',
  `tax` bigint NOT NULL DEFAULT '0',
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gateway_settlements_settlement_id_unique` (`settlement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gateway_settlement_items`
--

DROP TABLE IF EXISTS `gateway_settlement_items`;
CREATE TABLE IF NOT EXISTS `gateway_settlement_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `gateway_settlement_id` bigint UNSIGNED NOT NULL,
  `entity_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_id` bigint UNSIGNED DEFAULT NULL,
  `amount` bigint NOT NULL,
  `fee` bigint NOT NULL DEFAULT '0',
  `tax` bigint NOT NULL DEFAULT '0',
  `settled_amount` bigint NOT NULL DEFAULT '0',
  `matched` tinyint(1) NOT NULL DEFAULT '0',
  `discrepancy` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gateway_settlement_items_gateway_settlement_id_foreign` (`gateway_settlement_id`),
  KEY `gateway_settlement_items_payment_id_foreign` (`payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `industries`
--

DROP TABLE IF EXISTS `industries`;
CREATE TABLE IF NOT EXISTS `industries` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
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
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `industries_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `invoices`;
CREATE TABLE IF NOT EXISTS `invoices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `order_id` bigint UNSIGNED NOT NULL,
  `business_account_id` bigint UNSIGNED DEFAULT NULL,
  `reseller_id` bigint UNSIGNED DEFAULT NULL,
  `supplier_snapshot` json NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `shipping_snapshot` json DEFAULT NULL,
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_interstate` tinyint(1) NOT NULL,
  `is_b2b` tinyint(1) NOT NULL,
  `reverse_charge` tinyint(1) NOT NULL DEFAULT '0',
  `gross_amount` bigint NOT NULL DEFAULT '0',
  `discount_amount` bigint NOT NULL DEFAULT '0',
  `taxable_amount` bigint NOT NULL DEFAULT '0',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL DEFAULT '0',
  `shipping_amount` bigint NOT NULL DEFAULT '0',
  `round_off` bigint NOT NULL DEFAULT '0',
  `credited_amount` bigint NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `payment_snapshot` json DEFAULT NULL,
  `subscription_validity` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `irn` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ack_no` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ack_date` timestamp NULL DEFAULT NULL,
  `signed_qr` text COLLATE utf8mb4_unicode_ci,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `emailed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  UNIQUE KEY `invoices_order_id_unique` (`order_id`),
  KEY `invoices_financial_year_issued_at_index` (`financial_year`,`issued_at`),
  KEY `invoices_business_account_id_foreign` (`business_account_id`),
  KEY `invoices_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint UNSIGNED NOT NULL,
  `order_item_id` bigint UNSIGNED DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `unit_price` bigint NOT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `igst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `gross_amount` bigint NOT NULL DEFAULT '0',
  `discount_amount` bigint NOT NULL DEFAULT '0',
  `taxable_amount` bigint NOT NULL DEFAULT '0',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_items_invoice_id_foreign` (`invoice_id`),
  KEY `invoice_items_order_item_id_foreign` (`order_item_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `invoice_sequences`
--

DROP TABLE IF EXISTS `invoice_sequences`;
CREATE TABLE IF NOT EXISTS `invoice_sequences` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `series` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_number` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_sequences_series_financial_year_unique` (`series`,`financial_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE IF NOT EXISTS `jobs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE IF NOT EXISTS `migrations` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_01_01_000001_create_identity_tables', 1),
(2, '2026_01_01_000002_create_business_and_questionnaire_tables', 1),
(3, '2026_01_01_000003_create_subscription_and_ai_tables', 1),
(4, '2026_01_01_000004_create_reseller_tables', 1),
(5, '2026_01_01_000005_create_commerce_and_finance_tables', 1),
(6, '2026_01_01_000006_create_physical_cms_support_tables', 1);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE IF NOT EXISTS `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint UNSIGNED NOT NULL,
  `data` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_logs`
--

DROP TABLE IF EXISTS `notification_logs`;
CREATE TABLE IF NOT EXISTS `notification_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dedupe_key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_logs_dedupe_key_unique` (`dedupe_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_templates`
--

DROP TABLE IF EXISTS `notification_templates`;
CREATE TABLE IF NOT EXISTS `notification_templates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `audience` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `channels` json NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_templates_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_account_id` bigint UNSIGNED DEFAULT NULL,
  `reseller_id` bigint UNSIGNED DEFAULT NULL,
  `purchaser_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gateway',
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_payment',
  `billing_snapshot` json NOT NULL,
  `shipping_snapshot` json DEFAULT NULL,
  `place_of_supply` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_interstate` tinyint(1) NOT NULL,
  `is_b2b` tinyint(1) NOT NULL,
  `coupon_id` bigint UNSIGNED DEFAULT NULL,
  `gross_amount` bigint NOT NULL DEFAULT '0',
  `discount_amount` bigint NOT NULL DEFAULT '0',
  `taxable_amount` bigint NOT NULL DEFAULT '0',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL DEFAULT '0',
  `shipping_amount` bigint NOT NULL DEFAULT '0',
  `refunded_amount` bigint NOT NULL DEFAULT '0',
  `auto_renew_requested` tinyint(1) NOT NULL DEFAULT '0',
  `gateway_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_number_unique` (`number`),
  UNIQUE KEY `orders_gateway_order_id_unique` (`gateway_order_id`),
  KEY `orders_status_index` (`status`),
  KEY `orders_business_account_id_foreign` (`business_account_id`),
  KEY `orders_reseller_id_foreign` (`reseller_id`),
  KEY `orders_coupon_id_foreign` (`coupon_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED NOT NULL,
  `item_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint UNSIGNED DEFAULT NULL,
  `subscription_id` bigint UNSIGNED DEFAULT NULL,
  `review_campaign_id` bigint UNSIGNED DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tax_category_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `unit_price` bigint NOT NULL DEFAULT '0',
  `gst_rate` decimal(5,2) NOT NULL DEFAULT '0.00',
  `gross_amount` bigint NOT NULL DEFAULT '0',
  `discount_amount` bigint NOT NULL DEFAULT '0',
  `taxable_amount` bigint NOT NULL DEFAULT '0',
  `cgst_amount` bigint NOT NULL DEFAULT '0',
  `sgst_amount` bigint NOT NULL DEFAULT '0',
  `igst_amount` bigint NOT NULL DEFAULT '0',
  `total_amount` bigint NOT NULL DEFAULT '0',
  `meta` json DEFAULT NULL,
  `fulfilled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `order_items_subscription_id_foreign` (`subscription_id`),
  KEY `order_items_review_campaign_id_foreign` (`review_campaign_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
CREATE TABLE IF NOT EXISTS `pages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` json NOT NULL,
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
CREATE TABLE IF NOT EXISTS `payments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `gateway_payment_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gateway_order_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_subscription_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` bigint NOT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_fee` bigint DEFAULT NULL,
  `gateway_fee_tax` bigint DEFAULT NULL,
  `refunded_amount` bigint NOT NULL DEFAULT '0',
  `captured_at` timestamp NULL DEFAULT NULL,
  `raw` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_gateway_payment_id_unique` (`gateway_payment_id`),
  KEY `payments_gateway_order_id_index` (`gateway_order_id`),
  KEY `payments_gateway_subscription_id_index` (`gateway_subscription_id`),
  KEY `payments_order_id_foreign` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_mandates`
--

DROP TABLE IF EXISTS `payment_mandates`;
CREATE TABLE IF NOT EXISTS `payment_mandates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint UNSIGNED NOT NULL,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `gateway_customer_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_subscription_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `authorized_amount` bigint UNSIGNED NOT NULL,
  `billing_interval` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `next_billing_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_mandates_gateway_subscription_id_unique` (`gateway_subscription_id`),
  KEY `payment_mandates_subscription_id_foreign` (`subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_webhooks`
--

DROP TABLE IF EXISTS `payment_webhooks`;
CREATE TABLE IF NOT EXISTS `payment_webhooks` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `gateway` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'razorpay',
  `event_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `signature_valid` tinyint(1) NOT NULL,
  `payload` json NOT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_webhooks_event_id_unique` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE IF NOT EXISTS `permissions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `permission_role`;
CREATE TABLE IF NOT EXISTS `permission_role` (
  `role_id` bigint UNSIGNED NOT NULL,
  `permission_id` bigint UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_role_permission_id_foreign` (`permission_id`)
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

DROP TABLE IF EXISTS `physical_orders`;
CREATE TABLE IF NOT EXISTS `physical_orders` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED NOT NULL,
  `physical_product_id` bigint UNSIGNED NOT NULL,
  `review_campaign_id` bigint UNSIGNED NOT NULL,
  `approved_print_design_id` bigint UNSIGNED NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `status` varchar(25) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'payment_pending',
  `shipping_address` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `physical_orders_order_id_unique` (`order_id`),
  KEY `physical_orders_status_index` (`status`),
  KEY `physical_orders_physical_product_id_foreign` (`physical_product_id`),
  KEY `physical_orders_review_campaign_id_foreign` (`review_campaign_id`),
  KEY `physical_orders_approved_print_design_id_foreign` (`approved_print_design_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `physical_products`
--

DROP TABLE IF EXISTS `physical_products`;
CREATE TABLE IF NOT EXISTS `physical_products` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `images` json DEFAULT NULL,
  `specifications` json DEFAULT NULL,
  `regular_price` bigint UNSIGNED NOT NULL,
  `offer_price` bigint UNSIGNED DEFAULT NULL,
  `manufacturing_cost` bigint UNSIGNED NOT NULL DEFAULT '0',
  `packaging_cost` bigint UNSIGNED NOT NULL DEFAULT '0',
  `handling_cost` bigint UNSIGNED NOT NULL DEFAULT '0',
  `tax_category_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'acrylic_stand',
  `shipping_charge` bigint UNSIGNED NOT NULL DEFAULT '0',
  `min_quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `max_quantity` int UNSIGNED NOT NULL DEFAULT '10',
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `design_template` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classic',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `dispatch_estimate` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `physical_products_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `physical_products`
--

INSERT INTO `physical_products` (`id`, `name`, `slug`, `description`, `images`, `specifications`, `regular_price`, `offer_price`, `manufacturing_cost`, `packaging_cost`, `handling_cost`, `tax_category_code`, `shipping_charge`, `min_quantity`, `max_quantity`, `is_available`, `design_template`, `reseller_eligible`, `dispatch_estimate`, `created_at`, `updated_at`) VALUES
(1, 'Premium Acrylic Desk Stand', 'premium-acrylic-desk-stand', 'A premium 4 × 6 inch, 3 mm acrylic desk stand printed with your business logo, business name and your permanent Apollo Review QR code.', NULL, '[\"Size: 4 × 6 inches\", \"Material: 3 mm premium acrylic\", \"Printed business logo & name\", \"Printed permanent QR code\", \"Apollo Review branding\"]', 34900, NULL, 11000, 2000, 1500, 'acrylic_stand', 0, 1, 20, 1, 'classic', 1, 'Dispatched within 3–5 working days of artwork approval', '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `policy_acceptances`
--

DROP TABLE IF EXISTS `policy_acceptances`;
CREATE TABLE IF NOT EXISTS `policy_acceptances` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED NOT NULL,
  `policy_page_id` bigint UNSIGNED NOT NULL,
  `policy_version_id` bigint UNSIGNED NOT NULL,
  `context` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accepted_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `policy_acceptances_user_type_user_id_index` (`user_type`,`user_id`),
  KEY `policy_acceptances_policy_page_id_foreign` (`policy_page_id`),
  KEY `policy_acceptances_policy_version_id_foreign` (`policy_version_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `policy_acceptances`
--

INSERT INTO `policy_acceptances` (`id`, `user_type`, `user_id`, `policy_page_id`, `policy_version_id`, `context`, `ip`, `accepted_at`) VALUES
(1, 'customer', 1, 1, 1, 'signup', '127.0.0.1', '2026-11-24 12:25:38'),
(2, 'customer', 1, 2, 2, 'signup', '127.0.0.1', '2026-11-24 12:25:38');

-- --------------------------------------------------------

--
-- Table structure for table `policy_pages`
--

DROP TABLE IF EXISTS `policy_pages`;
CREATE TABLE IF NOT EXISTS `policy_pages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `current_version_id` bigint UNSIGNED DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `show_in_footer` tinyint(1) NOT NULL DEFAULT '1',
  `require_customer_signup` tinyint(1) NOT NULL DEFAULT '0',
  `require_reseller_signup` tinyint(1) NOT NULL DEFAULT '0',
  `require_checkout` tinyint(1) NOT NULL DEFAULT '0',
  `seo_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `policy_pages_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `policy_versions`;
CREATE TABLE IF NOT EXISTS `policy_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `policy_page_id` bigint UNSIGNED NOT NULL,
  `version` int UNSIGNED NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `effective_date` date NOT NULL,
  `requires_reacceptance` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `policy_versions_policy_page_id_version_unique` (`policy_page_id`,`version`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `questionnaire_versions`;
CREATE TABLE IF NOT EXISTS `questionnaire_versions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_campaign_id` bigint UNSIGNED NOT NULL,
  `version` int UNSIGNED NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `questionnaire_versions_review_campaign_id_version_unique` (`review_campaign_id`,`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
CREATE TABLE IF NOT EXISTS `questions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `questionnaire_version_id` bigint UNSIGNED NOT NULL,
  `title` varchar(300) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` json DEFAULT NULL,
  `placeholder` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `help_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT '0',
  `allow_other` tinyint(1) NOT NULL DEFAULT '0',
  `allow_neutral` tinyint(1) NOT NULL DEFAULT '0',
  `min_select` smallint UNSIGNED DEFAULT NULL,
  `max_select` smallint UNSIGNED DEFAULT NULL,
  `max_chars` smallint UNSIGNED DEFAULT NULL,
  `scale` tinyint UNSIGNED NOT NULL DEFAULT '5',
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `source` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_questionnaire_version_id_foreign` (`questionnaire_version_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `question_templates`
--

DROP TABLE IF EXISTS `question_templates`;
CREATE TABLE IF NOT EXISTS `question_templates` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `industry_id` bigint UNSIGNED DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `version` int UNSIGNED NOT NULL DEFAULT '1',
  `questions` json NOT NULL,
  `language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `question_templates_industry_id_foreign` (`industry_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `question_templates`
--

INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `questions`, `language`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Dental Clinics — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Dental Cleaning\", \"Root Canal Treatment\", \"Dental Implants\", \"Teeth Whitening\", \"Braces & Aligners\", \"Tooth Extraction\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 2, 'Hospitals and Clinics — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"OPD Consultation\", \"Diagnostics\", \"Pharmacy\", \"In-patient Care\", \"Emergency\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 3, 'Restaurants — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Dine-in\", \"Takeaway\", \"Home Delivery\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 4, 'Cafes — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Coffee\", \"Snacks\", \"Desserts\", \"Seating & Wi-Fi\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 5, 'Hotels — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Room Stay\", \"Restaurant\", \"Banquet\", \"Front Desk\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 6, 'Salons — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Haircut\", \"Hair Colour\", \"Facial\", \"Manicure & Pedicure\", \"Bridal Makeup\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 7, 'Retail Stores — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"In-store Shopping\", \"Billing\", \"Product Range\", \"Returns & Exchange\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 8, 'Automobile Service Centers — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"General Service\", \"Repairs\", \"Body Work\", \"Car Wash\", \"Insurance Claims\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(9, 9, 'Manufacturers — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Product Quality\", \"Order Fulfilment\", \"After-sales Support\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(10, 10, 'Software Companies — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Implementation\", \"Custom Development\", \"Support & Maintenance\", \"Training\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(11, 11, 'Real Estate Companies — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Site Visit\", \"Booking Process\", \"Documentation\", \"Possession & Handover\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(12, 12, 'Educational Institutes — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Classroom Teaching\", \"Online Classes\", \"Admissions\", \"Study Material\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(13, 13, 'Professional Services — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Consultation\", \"Documentation\", \"Advisory\", \"Compliance Filing\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(14, 14, 'Other Businesses — standard', 1, '[{\"type\": \"single_select\", \"options\": [\"Product\", \"Service\"], \"question\": \"Which service did you use today?\", \"required\": true, \"allow_other\": true}, {\"type\": \"star_rating\", \"options\": [], \"question\": \"How was your overall experience?\", \"required\": true, \"allow_other\": false}, {\"type\": \"single_select\", \"options\": [\"Very helpful\", \"Helpful\", \"Average\", \"Unhelpful\"], \"question\": \"How would you describe our staff?\", \"required\": false, \"allow_other\": false}, {\"type\": \"multi_select\", \"options\": [\"Quality\", \"Staff behaviour\", \"Pricing\", \"Cleanliness\", \"Speed\", \"Nothing in particular\"], \"question\": \"What stood out about your visit?\", \"required\": false, \"allow_other\": true}, {\"type\": \"short_text\", \"options\": [], \"question\": \"Anything we could improve?\", \"required\": false, \"allow_other\": false}]', 'en', 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `receipt_vouchers`
--

DROP TABLE IF EXISTS `receipt_vouchers`;
CREATE TABLE IF NOT EXISTS `receipt_vouchers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `number` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `financial_year` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `payment_id` bigint UNSIGNED NOT NULL,
  `amount` bigint NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `pdf_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipt_vouchers_number_unique` (`number`),
  UNIQUE KEY `receipt_vouchers_payment_id_unique` (`payment_id`),
  KEY `receipt_vouchers_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE IF NOT EXISTS `refunds` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` bigint UNSIGNED NOT NULL,
  `payment_id` bigint UNSIGNED DEFAULT NULL,
  `amount` bigint NOT NULL,
  `item_allocation` json DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `gateway_refund_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `revoke_entitlement` tinyint(1) NOT NULL DEFAULT '1',
  `requested_by_admin` bigint UNSIGNED DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `processed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_gateway_refund_id_unique` (`gateway_refund_id`),
  KEY `refunds_order_id_foreign` (`order_id`),
  KEY `refunds_payment_id_foreign` (`payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `report_exports`
--

DROP TABLE IF EXISTS `report_exports`;
CREATE TABLE IF NOT EXISTS `report_exports` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `reseller_id` bigint UNSIGNED DEFAULT NULL,
  `report` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filters` json DEFAULT NULL,
  `format` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `error` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resellers`
--

DROP TABLE IF EXISTS `resellers`;
CREATE TABLE IF NOT EXISTS `resellers` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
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
  `reseller_pricing_profile_id` bigint UNSIGNED DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resellers_code_unique` (`code`),
  KEY `resellers_status_index` (`status`),
  KEY `resellers_reseller_pricing_profile_id_foreign` (`reseller_pricing_profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_commission_rules`
--

DROP TABLE IF EXISTS `reseller_commission_rules`;
CREATE TABLE IF NOT EXISTS `reseller_commission_rules` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED DEFAULT NULL,
  `item_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` bigint UNSIGNED DEFAULT NULL,
  `calc_type` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `deduct_gateway_fees` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_commission_rules_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reseller_commission_rules`
--

INSERT INTO `reseller_commission_rules` (`id`, `reseller_id`, `item_type`, `plan_id`, `calc_type`, `value`, `deduct_gateway_fees`, `is_active`, `approved_at`, `approved_by`, `created_at`, `updated_at`) VALUES
(1, NULL, 'subscription_new', NULL, 'percent', '20.00', 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, NULL, 'subscription_renewal', NULL, 'percent', '10.00', 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, NULL, 'additional_qr', NULL, 'percent', '10.00', 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, NULL, 'ai_package', NULL, 'percent', '10.00', 0, 0, NULL, NULL, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `reseller_commission_transactions`
--

DROP TABLE IF EXISTS `reseller_commission_transactions`;
CREATE TABLE IF NOT EXISTS `reseller_commission_transactions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `business_account_id` bigint UNSIGNED DEFAULT NULL,
  `order_id` bigint UNSIGNED DEFAULT NULL,
  `order_item_id` bigint UNSIGNED DEFAULT NULL,
  `refund_id` bigint UNSIGNED DEFAULT NULL,
  `parent_id` bigint UNSIGNED DEFAULT NULL,
  `entry_type` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL,
  `basis_amount` bigint NOT NULL DEFAULT '0',
  `rule_snapshot` json DEFAULT NULL,
  `amount` bigint NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `hold_until` timestamp NULL DEFAULT NULL,
  `reseller_payout_request_id` bigint UNSIGNED DEFAULT NULL,
  `dedupe_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reseller_commission_transactions_dedupe_key_unique` (`dedupe_key`),
  KEY `reseller_commission_transactions_reseller_id_status_index` (`reseller_id`,`status`),
  KEY `reseller_commission_transactions_business_account_id_foreign` (`business_account_id`),
  KEY `rct_payout_request_fk` (`reseller_payout_request_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_customer_assignments`
--

DROP TABLE IF EXISTS `reseller_customer_assignments`;
CREATE TABLE IF NOT EXISTS `reseller_customer_assignments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `business_account_id` bigint UNSIGNED NOT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attributed_at` timestamp NOT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rca_business_account_current_idx` (`business_account_id`,`is_current`),
  KEY `reseller_customer_assignments_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_customer_transfer_logs`
--

DROP TABLE IF EXISTS `reseller_customer_transfer_logs`;
CREATE TABLE IF NOT EXISTS `reseller_customer_transfer_logs` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED NOT NULL,
  `from_reseller_id` bigint UNSIGNED DEFAULT NULL,
  `to_reseller_id` bigint UNSIGNED DEFAULT NULL,
  `admin_id` bigint UNSIGNED NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_customer_transfer_logs_business_account_id_foreign` (`business_account_id`),
  KEY `reseller_customer_transfer_logs_admin_id_foreign` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_marketing_materials`
--

DROP TABLE IF EXISTS `reseller_marketing_materials`;
CREATE TABLE IF NOT EXISTS `reseller_marketing_materials` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `template_body` longtext COLLATE utf8mb4_unicode_ci,
  `industry_id` bigint UNSIGNED DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_marketing_materials_industry_id_foreign` (`industry_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_password_reset_tokens`
--

DROP TABLE IF EXISTS `reseller_password_reset_tokens`;
CREATE TABLE IF NOT EXISTS `reseller_password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_payout_profiles`
--

DROP TABLE IF EXISTS `reseller_payout_profiles`;
CREATE TABLE IF NOT EXISTS `reseller_payout_profiles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `account_holder` text COLLATE utf8mb4_unicode_ci,
  `bank_name` text COLLATE utf8mb4_unicode_ci,
  `account_number` text COLLATE utf8mb4_unicode_ci,
  `ifsc` text COLLATE utf8mb4_unicode_ci,
  `upi_id` text COLLATE utf8mb4_unicode_ci,
  `verified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reseller_payout_profiles_reseller_id_unique` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_payout_requests`
--

DROP TABLE IF EXISTS `reseller_payout_requests`;
CREATE TABLE IF NOT EXISTS `reseller_payout_requests` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `gross_amount` bigint UNSIGNED NOT NULL,
  `gst_amount` bigint UNSIGNED NOT NULL DEFAULT '0',
  `tds_amount` bigint UNSIGNED NOT NULL DEFAULT '0',
  `adjustment_amount` bigint NOT NULL DEFAULT '0',
  `net_amount` bigint NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `processed_by` bigint UNSIGNED DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_payout_requests_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_plan_prices`
--

DROP TABLE IF EXISTS `reseller_plan_prices`;
CREATE TABLE IF NOT EXISTS `reseller_plan_prices` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_pricing_profile_id` bigint UNSIGNED NOT NULL,
  `item_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` bigint UNSIGNED NOT NULL,
  `wholesale_price` bigint UNSIGNED NOT NULL,
  `max_resale_price` bigint UNSIGNED DEFAULT NULL,
  `min_quantity` int UNSIGNED NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_plan_prices_reseller_pricing_profile_id_foreign` (`reseller_pricing_profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_pricing_profiles`
--

DROP TABLE IF EXISTS `reseller_pricing_profiles`;
CREATE TABLE IF NOT EXISTS `reseller_pricing_profiles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_referral_events`
--

DROP TABLE IF EXISTS `reseller_referral_events`;
CREATE TABLE IF NOT EXISTS `reseller_referral_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business_account_id` bigint UNSIGNED DEFAULT NULL,
  `ip_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `reseller_referral_events_reseller_id_foreign` (`reseller_id`),
  KEY `reseller_referral_events_business_account_id_foreign` (`business_account_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_users`
--

DROP TABLE IF EXISTS `reseller_users`;
CREATE TABLE IF NOT EXISTS `reseller_users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'owner',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reseller_users_email_unique` (`email`),
  KEY `reseller_users_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reseller_wallet_transactions`
--

DROP TABLE IF EXISTS `reseller_wallet_transactions`;
CREATE TABLE IF NOT EXISTS `reseller_wallet_transactions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint UNSIGNED NOT NULL,
  `direction` varchar(6) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` bigint UNSIGNED NOT NULL,
  `balance_after` bigint NOT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'confirmed',
  `reference_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_id` bigint UNSIGNED DEFAULT NULL,
  `idempotency_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `supporting_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reseller_wallet_transactions_idempotency_key_unique` (`idempotency_key`),
  KEY `reseller_wallet_transactions_reference_type_reference_id_index` (`reference_type`,`reference_id`),
  KEY `reseller_wallet_transactions_reseller_id_foreign` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `review_campaigns`
--

DROP TABLE IF EXISTS `review_campaigns`;
CREATE TABLE IF NOT EXISTS `review_campaigns` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED NOT NULL,
  `business_profile_id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `public_id` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `google_review_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `welcome_message` text COLLATE utf8mb4_unicode_ci,
  `thank_you_message` text COLLATE utf8mb4_unicode_ci,
  `brand_color` varchar(9) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#4f46e5',
  `languages` json DEFAULT NULL,
  `ai_settings` json DEFAULT NULL,
  `active_questionnaire_version_id` bigint UNSIGNED DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `activated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `review_campaigns_public_id_unique` (`public_id`),
  KEY `review_campaigns_business_account_id_status_index` (`business_account_id`,`status`),
  KEY `review_campaigns_business_profile_id_foreign` (`business_profile_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `review_drafts`
--

DROP TABLE IF EXISTS `review_drafts`;
CREATE TABLE IF NOT EXISTS `review_drafts` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `feedback_session_id` bigint UNSIGNED NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `language` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempt` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `review_drafts_feedback_session_id_foreign` (`feedback_session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `review_events`
--

DROP TABLE IF EXISTS `review_events`;
CREATE TABLE IF NOT EXISTS `review_events` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_campaign_id` bigint UNSIGNED NOT NULL,
  `feedback_session_id` bigint UNSIGNED DEFAULT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `event_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `review_events_review_campaign_id_type_event_date_index` (`review_campaign_id`,`type`,`event_date`),
  KEY `review_events_feedback_session_id_foreign` (`feedback_session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
CREATE TABLE IF NOT EXISTS `roles` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_super` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('4ssB1Pnm3Fc9LQkbzBD32OZICUZXAWBBijfirSar', NULL, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJa0pTVERGbmNYWjJaVFZ6Umt3NWRsSTJSR050VWxFOVBTSXNJblpoYkhWbElqb2lTWE5TTVV4RlYybGljMUJqYlhCdWVuRk9PRTlIYjJoblEyUkdSSGxYU0hjM2VXaGlla3hpY1V0clp6RnpWbk41U2tOSFpXczNVMWRrYTBzMVkzZEhPWFZpVkVSeVlsZHhLM2xqUnpWcmFIcE1WbTV0VWpKTlRFbHJOakJtZW5KVVFsVk5OemRrVVcxTGMwdHROR2hXZEdkSU5EZEJPWE4yTjJab2JqQTJjWEpFVTNWcVVVUTRPVlozYVhRNGVURjRXVWROU0VoUk1WbG1NVUoyZDFadE5GWjJlVE5aU0hWWlpqWnVRVTh3TkdOVk1uSTNSM0l6Um5CVlVGUTRXV0pWVUhVNFJFaFFUR054UVV0UGJXdHNTVU4wWTJZdmQyNXlhMjVaWlZwRmFVNW9TMjFHTldSUFpuSnlRbGh4TUhZelYwSkhVemh5UTIxT2NIazRUbUZ6UkV0bmRHWnJOM3B0WlhSS2ExSkpZMVo1VlhJeE5VRTlQU0lzSW0xaFl5STZJakJpWVRZek9HWTBOMk5pWkRjeFl6SXdZemsxWWpoaU1tWXdaRFUwTURGbVpEbG1ZMk5rTlRneU0yWTFZalJrT0Rsa05EQm1NV1psTUdJNE1qTmpaakFpTENKMFlXY2lPaUlpZlE9PQ==', 1795524878),
('wjRuD3ghDSqNaD48YSgTiOoINGewsdynvhD0Ckmp', 1, '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36', 'ZXlKcGRpSTZJbE5UVTJaak9IUTRZMGhOV0dJeGVrOXdMMVpHUVhjOVBTSXNJblpoYkhWbElqb2lLMUZxZVRGcmNVdFhPVEIyYWxRM1dIaFFXRXh4TXk5M2MyWlVZekZ6YWxGb1IwOXpNRUYxWlRKNkszZFBSRFIwUlROdmVGSnBkR1Z4VVVaV1lURmFaVEJSTm5OTVdXbHlhMVk1UkhkRU16ZFNla1JxUkRFNFlYZHBTVWh3WlVsQ1pqQkxXR3RMY2pnNWIweFJNekU1WkN0aFdsQkxUMVIxVHpGUE0yRk9RV3d5VFZrNVp6ZHNObm81UTAxMVJUSkViako2V201UWJIcE1kVTFaVTJaeWFEVjRXakZxU0V4T1VXeEhjeTg1VEhNd1JHcFZZVEI1VEZvdmJXaEljRlJvUzBrNFdVZEdNRnBET1hKWWQxSjZMMmMxYTA1UGNsTkdWR2h5VG1sTGRVOXRXamhaWkRKcVVWRkVVSGgxVmpaT01ubEVPSGRRWWpWa1lWUkVUazVPUmxOSFVYTXhLMHBTWVN0emVFeElaRXR6UWpKMlRtNUhORkpvZW5FNVlXOVRkMlZuVkVzMFN6VkRhWEJMVEc5ak5EVk9Rek56ZEhneU5URTNjbXh2WjNoNFJHeElURFpsWW1GSmRGZFhWRlpuTkdaWWJXVnZialJMUm5kMmNUWTBaV1pHV2xSMFJXTlBlSFptY1c5WlRGUnVkVEJvYjNaNFZscHVVV3A2U1ZoTWJuQXlSSEJQZDFaT2RXZFhhbTFxYkdKVVNIcFlkRzlWYkVkd1prcFNMMjlNVlVSdFZXUnlaWE5oZDFCMGVtUnNla054TkRGU05IUmhaRmszWVM5T2NpSXNJbTFoWXlJNklqTm1ZV0V3WldabU16QTBZVEEzT0dGaU9USm1ZakZrTW1SaE16UTJPRGd4T0Rnd1l6UTBPR1UzWWpsaE5XVmxZV000WXpSbE1ETmtObU0yT1RVMVlqRWlMQ0owWVdjaU9pSWlmUT09', 1795522826);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
CREATE TABLE IF NOT EXISTS `settings` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `group` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` json DEFAULT NULL,
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'string',
  `is_restricted` tinyint(1) NOT NULL DEFAULT '0',
  `is_encrypted` tinyint(1) NOT NULL DEFAULT '0',
  `label` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`),
  KEY `settings_group_index` (`group`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `group`, `key`, `value`, `type`, `is_restricted`, `is_encrypted`, `label`, `created_at`, `updated_at`) VALUES
(1, 'Free trial', 'trial.enabled', 'true', 'bool', 0, 0, 'Free trial enabled', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'Free trial', 'trial.days', '14', 'int', 0, 0, 'Trial duration (days)', '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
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
(52, 'AI', 'questionnaire.max_text_chars', '500', 'int', 0, 0, 'questionnaire.max_text_chars', '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `shipments`
--

DROP TABLE IF EXISTS `shipments`;
CREATE TABLE IF NOT EXISTS `shipments` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `physical_order_id` bigint UNSIGNED NOT NULL,
  `courier` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tracking_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dispatched_on` date DEFAULT NULL,
  `estimated_delivery` date DEFAULT NULL,
  `delivered_on` date DEFAULT NULL,
  `shipping_cost` bigint UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shipments_physical_order_id_foreign` (`physical_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

DROP TABLE IF EXISTS `subscriptions`;
CREATE TABLE IF NOT EXISTS `subscriptions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED NOT NULL,
  `review_campaign_id` bigint UNSIGNED DEFAULT NULL,
  `subscription_plan_id` bigint UNSIGNED DEFAULT NULL,
  `plan_snapshot` json DEFAULT NULL,
  `is_trial` tinyint(1) NOT NULL DEFAULT '0',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'direct',
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `grace_ends_at` timestamp NULL DEFAULT NULL,
  `ai_allowance` int UNSIGNED NOT NULL DEFAULT '0',
  `ai_used` int UNSIGNED NOT NULL DEFAULT '0',
  `ai_reserved` int UNSIGNED NOT NULL DEFAULT '0',
  `usage_period_started_at` timestamp NULL DEFAULT NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT '0',
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_business_account_id_status_index` (`business_account_id`,`status`),
  KEY `subscriptions_expires_at_index` (`expires_at`),
  KEY `subscriptions_review_campaign_id_foreign` (`review_campaign_id`),
  KEY `subscriptions_subscription_plan_id_foreign` (`subscription_plan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_extensions`
--

DROP TABLE IF EXISTS `subscription_extensions`;
CREATE TABLE IF NOT EXISTS `subscription_extensions` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint UNSIGNED NOT NULL,
  `admin_id` bigint UNSIGNED DEFAULT NULL,
  `extension_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `previous_expires_at` timestamp NULL DEFAULT NULL,
  `new_expires_at` timestamp NOT NULL,
  `previous_ai_allowance` int UNSIGNED NOT NULL,
  `new_ai_allowance` int UNSIGNED NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mandate_resolution` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subscription_extensions_subscription_id_foreign` (`subscription_id`),
  KEY `subscription_extensions_admin_id_foreign` (`admin_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscription_plans`
--

DROP TABLE IF EXISTS `subscription_plans`;
CREATE TABLE IF NOT EXISTS `subscription_plans` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standard',
  `regular_price` bigint UNSIGNED NOT NULL,
  `offer_price` bigint UNSIGNED DEFAULT NULL,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'INR',
  `tax_category_code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'saas',
  `price_includes_gst` tinyint(1) NOT NULL DEFAULT '1',
  `duration` int UNSIGNED NOT NULL,
  `duration_unit` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'day',
  `qr_allowance` int UNSIGNED NOT NULL DEFAULT '1',
  `profile_allowance` int UNSIGNED NOT NULL DEFAULT '1',
  `ai_allowance` int UNSIGNED NOT NULL,
  `question_generation_allowance` int UNSIGNED NOT NULL DEFAULT '10',
  `regeneration_allowance` int UNSIGNED NOT NULL DEFAULT '2',
  `usage_reset` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'term',
  `features` json DEFAULT NULL,
  `auto_renew_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_public` tinyint(1) NOT NULL DEFAULT '1',
  `offer_starts_at` timestamp NULL DEFAULT NULL,
  `offer_ends_at` timestamp NULL DEFAULT NULL,
  `offer_customer_limit` int UNSIGNED DEFAULT NULL,
  `offer_customers_used` int UNSIGNED NOT NULL DEFAULT '0',
  `razorpay_plan_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int UNSIGNED NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_plans_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

DROP TABLE IF EXISTS `support_tickets`;
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `requester_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requester_id` bigint UNSIGNED NOT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `priority` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_tickets_requester_type_requester_id_index` (`requester_type`,`requester_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `support_ticket_messages`
--

DROP TABLE IF EXISTS `support_ticket_messages`;
CREATE TABLE IF NOT EXISTS `support_ticket_messages` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `support_ticket_id` bigint UNSIGNED NOT NULL,
  `author_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_id` bigint UNSIGNED NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `support_ticket_messages_support_ticket_id_foreign` (`support_ticket_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tax_categories`
--

DROP TABLE IF EXISTS `tax_categories`;
CREATE TABLE IF NOT EXISTS `tax_categories` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hsn_sac` varchar(12) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `is_inclusive` tinyint(1) NOT NULL DEFAULT '1',
  `effective_from` date NOT NULL,
  `effective_to` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tax_categories_code_effective_from_index` (`code`,`effective_from`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tax_categories`
--

INSERT INTO `tax_categories` (`id`, `code`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `effective_from`, `effective_to`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'saas', 'SaaS subscription', '998314', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(2, 'additional_qr', 'Additional QR subscription', '998314', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(3, 'ai_allowance', 'Additional AI allowance', '998314', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(4, 'extension', 'Paid subscription extension', '998314', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(5, 'acrylic_stand', 'Premium Acrylic Desk Stand (HSN to be confirmed by CA)', '3926', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(6, 'shipping', 'Delivery charges', '996812', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(7, 'reseller_wholesale', 'Reseller wholesale supply', '998314', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37'),
(8, 'reseller_commission', 'Reseller commission (inward)', '996111', '18.00', 1, '2026-04-01', NULL, 1, '2026-11-24 10:47:37', '2026-11-24 10:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `business` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quote` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint UNSIGNED NOT NULL,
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
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_activation_token_unique` (`activation_token`),
  KEY `users_mobile_index` (`mobile`),
  KEY `users_business_account_id_foreign` (`business_account_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `business_account_id`, `name`, `email`, `mobile`, `role`, `email_verified_at`, `mobile_verified_at`, `password`, `activation_token`, `activation_expires_at`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 1, 'Prerna Parekh', 'dev5.apolloinfotech@gmail.com', '9723391747', 'owner', NULL, NULL, '$2y$12$yFNn0gBF0jOeXW7gXQqmhOBW6ASe3FV2n9oE6axxEL0F8.NrDU1v2', NULL, NULL, NULL, '2026-11-24 12:25:38', '2026-11-24 12:25:38');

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
