-- Apollo Review — full MySQL 8 database (schema + seed data)
-- Generated 2026-11-30 14:50:44 from database/migrations and database/seeders.
-- Import:  mysql -u root -p -e "CREATE DATABASE apollo_review CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--          mysql -u root -p apollo_review < apollo_review.sql
-- Default Super Admin: admin@example.com / change-me-now-please  (change immediately; 2FA enrolment is forced at first login)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+05:30';

-- ---------------------------------------------------------------- SCHEMA

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group` varchar(60) NOT NULL,
  `key` varchar(120) NOT NULL,
  `value` json NULL,
  `type` varchar(20) NOT NULL DEFAULT 'string',
  `is_restricted` tinyint(1) NOT NULL DEFAULT 0,
  `is_encrypted` tinyint(1) NOT NULL DEFAULT 0,
  `label` varchar(255) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `settings_group_index` (`group`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `roles`;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `label` varchar(255) NOT NULL,
  `is_super` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `permissions`;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `permission_role`;
CREATE TABLE `permission_role` (
  `role_id` bigint unsigned NOT NULL,
  `permission_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `two_factor_secret` text NULL,
  `two_factor_confirmed_at` timestamp NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` timestamp NULL,
  `last_login_ip` varchar(45) NULL,
  `remember_token` varchar(100) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `business_accounts`;
CREATE TABLE `business_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `onboarded_at` timestamp NULL,
  `trial_used` tinyint(1) NOT NULL DEFAULT 0,
  `reseller_access_allowed` tinyint(1) NOT NULL DEFAULT 1,
  `admin_notes` text NULL,
  `deletion_requested_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  `deleted_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NULL,
  `role` varchar(20) NOT NULL DEFAULT 'owner',
  `email_verified_at` timestamp NULL,
  `mobile_verified_at` timestamp NULL,
  `password` varchar(255) NULL,
  `activation_token` varchar(100) NULL,
  `activation_expires_at` timestamp NULL,
  `remember_token` varchar(100) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_mobile_index` (`mobile`),
  UNIQUE KEY `users_activation_token_unique` (`activation_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_password_reset_tokens`;
CREATE TABLE `reseller_password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `admin_password_reset_tokens`;
CREATE TABLE `admin_password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned NULL,
  `ip_address` varchar(45) NULL,
  `user_agent` text NULL,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `audit_logs`;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_type` varchar(20) NULL,
  `actor_id` bigint unsigned NULL,
  `action` varchar(100) NOT NULL,
  `subject_type` varchar(255) NULL,
  `subject_id` bigint unsigned NULL,
  `before` json NULL,
  `after` json NULL,
  `reason` text NULL,
  `ip` varchar(45) NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`, `subject_id`),
  KEY `audit_logs_action_index` (`action`),
  KEY `audit_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`, `notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `industries`;
CREATE TABLE `industries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `category` varchar(255) NULL,
  `description` text NULL,
  `page_content` longtext NULL,
  `icon` varchar(60) NULL,
  `default_products` json NULL,
  `default_services` json NULL,
  `ai_context` text NULL,
  `supported_languages` json NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `industries_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `question_templates`;
CREATE TABLE `question_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `industry_id` bigint unsigned NULL,
  `name` varchar(255) NOT NULL,
  `version` int unsigned NOT NULL DEFAULT 1,
  `questions` json NOT NULL,
  `language` varchar(5) NOT NULL DEFAULT 'en',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `business_profiles`;
CREATE TABLE `business_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `industry_id` bigint unsigned NULL,
  `custom_industry` varchar(255) NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(120) NULL,
  `category` varchar(255) NULL,
  `description` text NULL,
  `logo_path` varchar(255) NULL,
  `address` varchar(255) NULL,
  `city` varchar(100) NULL,
  `state` varchar(100) NULL,
  `country` varchar(80) NOT NULL DEFAULT 'India',
  `website` varchar(255) NULL,
  `contact_number` varchar(20) NULL,
  `preferred_language` varchar(5) NOT NULL DEFAULT 'en',
  `google_review_url` varchar(500) NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `business_profiles_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `business_products_services`;
CREATE TABLE `business_products_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_profile_id` bigint unsigned NOT NULL,
  `type` varchar(10) NOT NULL DEFAULT 'service',
  `name` varchar(255) NOT NULL,
  `description` varchar(500) NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `review_campaigns`;
CREATE TABLE `review_campaigns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `business_profile_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `public_id` varchar(32) NOT NULL,
  `qr_uuid` char(36) NULL,
  `google_review_url` varchar(500) NULL,
  `welcome_message` text NULL,
  `thank_you_message` text NULL,
  `brand_color` varchar(9) NOT NULL DEFAULT '#4f46e5',
  `languages` json NULL,
  `ai_settings` json NULL,
  `active_questionnaire_version_id` bigint unsigned NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `activated_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `review_campaigns_business_account_id_status_index` (`business_account_id`, `status`),
  UNIQUE KEY `review_campaigns_public_id_unique` (`public_id`),
  UNIQUE KEY `review_campaigns_qr_uuid_unique` (`qr_uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `campaign_product_service`;
CREATE TABLE `campaign_product_service` (
  `review_campaign_id` bigint unsigned NOT NULL,
  `business_products_service_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`review_campaign_id`, `business_products_service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `questionnaire_versions`;
CREATE TABLE `questionnaire_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `review_campaign_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `questionnaire_versions_review_campaign_id_version_unique` (`review_campaign_id`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `questions`;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `questionnaire_version_id` bigint unsigned NOT NULL,
  `title` varchar(300) NOT NULL,
  `type` varchar(30) NOT NULL,
  `options` json NULL,
  `placeholder` varchar(255) NULL,
  `help_text` varchar(255) NULL,
  `is_required` tinyint(1) NOT NULL DEFAULT 0,
  `allow_other` tinyint(1) NOT NULL DEFAULT 0,
  `allow_neutral` tinyint(1) NOT NULL DEFAULT 0,
  `min_select` smallint unsigned NULL,
  `max_select` smallint unsigned NULL,
  `max_chars` smallint unsigned NULL,
  `scale` tinyint unsigned NOT NULL DEFAULT 5,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `show_for` json NULL,
  `source` varchar(10) NOT NULL DEFAULT 'manual',
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `feedback_sessions`;
CREATE TABLE `feedback_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) NOT NULL,
  `review_campaign_id` bigint unsigned NOT NULL,
  `questionnaire_version_id` bigint unsigned NULL,
  `business_products_service_id` bigint unsigned NULL,
  `language` varchar(5) NOT NULL DEFAULT 'en',
  `additional_comments` text NULL,
  `review_text` text NULL,
  `review_submitted_at` timestamp NULL,
  `google_redirected_at` timestamp NULL,
  `sentiment_score` decimal(4,2) NULL,
  `sentiment` varchar(10) NULL,
  `overall_rating` tinyint unsigned NULL,
  `overall_rating_max` tinyint unsigned NULL,
  `rating_bucket` varchar(10) NULL,
  `ip_hash` varchar(64) NULL,
  `started_at` timestamp NULL,
  `completed_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `feedback_sessions_uuid_unique` (`uuid`),
  KEY `feedback_sessions_rating_bucket_index` (`rating_bucket`),
  KEY `feedback_sessions_ip_hash_index` (`ip_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `feedback_answers`;
CREATE TABLE `feedback_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `feedback_session_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `value` json NOT NULL,
  `other_text` varchar(500) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `review_drafts`;
CREATE TABLE `review_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `feedback_session_id` bigint unsigned NOT NULL,
  `content` text NOT NULL,
  `language` varchar(5) NOT NULL,
  `attempt` tinyint unsigned NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `review_events`;
CREATE TABLE `review_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `review_campaign_id` bigint unsigned NOT NULL,
  `feedback_session_id` bigint unsigned NULL,
  `type` varchar(30) NOT NULL,
  `event_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `review_events_review_campaign_id_type_event_date_index` (`review_campaign_id`, `type`, `event_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `tax_categories`;
CREATE TABLE `tax_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `hsn_sac` varchar(12) NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `is_inclusive` tinyint(1) NOT NULL DEFAULT 1,
  `effective_from` date NOT NULL,
  `effective_to` date NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `tax_categories_code_effective_from_index` (`code`, `effective_from`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_plans`;
CREATE TABLE `subscription_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text NULL,
  `kind` varchar(20) NOT NULL DEFAULT 'standard',
  `regular_price` bigint unsigned NOT NULL,
  `offer_price` bigint unsigned NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'INR',
  `tax_category_code` varchar(40) NOT NULL DEFAULT 'saas',
  `price_includes_gst` tinyint(1) NOT NULL DEFAULT 1,
  `duration` int unsigned NOT NULL,
  `duration_unit` varchar(10) NOT NULL DEFAULT 'day',
  `qr_allowance` int unsigned NOT NULL DEFAULT 1,
  `profile_allowance` int unsigned NOT NULL DEFAULT 1,
  `ai_allowance` int unsigned NOT NULL,
  `question_generation_allowance` int unsigned NOT NULL DEFAULT 10,
  `regeneration_allowance` int unsigned NOT NULL DEFAULT 2,
  `usage_reset` varchar(10) NOT NULL DEFAULT 'term',
  `features` json NULL,
  `auto_renew_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_public` tinyint(1) NOT NULL DEFAULT 1,
  `offer_starts_at` timestamp NULL,
  `offer_ends_at` timestamp NULL,
  `offer_customer_limit` int unsigned NULL,
  `offer_customers_used` int unsigned NOT NULL DEFAULT 0,
  `razorpay_plan_id` varchar(255) NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_plans_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscriptions`;
CREATE TABLE `subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `review_campaign_id` bigint unsigned NULL,
  `subscription_plan_id` bigint unsigned NULL,
  `plan_snapshot` json NULL,
  `is_trial` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL,
  `source` varchar(20) NOT NULL DEFAULT 'direct',
  `starts_at` timestamp NULL,
  `expires_at` timestamp NULL,
  `grace_ends_at` timestamp NULL,
  `ai_allowance` int unsigned NOT NULL DEFAULT 0,
  `ai_used` int unsigned NOT NULL DEFAULT 0,
  `ai_reserved` int unsigned NOT NULL DEFAULT 0,
  `usage_period_started_at` timestamp NULL,
  `auto_renew` tinyint(1) NOT NULL DEFAULT 0,
  `cancelled_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `subscriptions_business_account_id_status_index` (`business_account_id`, `status`),
  KEY `subscriptions_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `subscription_extensions`;
CREATE TABLE `subscription_extensions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint unsigned NOT NULL,
  `admin_id` bigint unsigned NULL,
  `extension_type` varchar(20) NOT NULL,
  `mode` varchar(20) NOT NULL,
  `previous_expires_at` timestamp NULL,
  `new_expires_at` timestamp NOT NULL,
  `previous_ai_allowance` int unsigned NOT NULL,
  `new_ai_allowance` int unsigned NOT NULL,
  `reason` text NOT NULL,
  `payment_reference` varchar(255) NULL,
  `mandate_resolution` varchar(255) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `complimentary_entitlements`;
CREATE TABLE `complimentary_entitlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `admin_id` bigint unsigned NULL,
  `type` varchar(30) NOT NULL,
  `subscription_id` bigint unsigned NULL,
  `quantity` int unsigned NOT NULL DEFAULT 0,
  `days` int unsigned NULL,
  `reason` text NOT NULL,
  `consumed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_mandates`;
CREATE TABLE `payment_mandates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint unsigned NOT NULL,
  `gateway` varchar(20) NOT NULL DEFAULT 'razorpay',
  `gateway_customer_id` varchar(255) NULL,
  `gateway_subscription_id` varchar(255) NOT NULL,
  `authorized_amount` bigint unsigned NOT NULL,
  `billing_interval` varchar(20) NOT NULL,
  `next_billing_at` timestamp NULL,
  `status` varchar(20) NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_mandates_gateway_subscription_id_unique` (`gateway_subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_model_rates`;
CREATE TABLE `ai_model_rates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `model` varchar(80) NOT NULL,
  `input_per_million_usd` decimal(10,4) NOT NULL,
  `output_per_million_usd` decimal(10,4) NOT NULL,
  `usd_inr` decimal(8,4) NOT NULL DEFAULT 84,
  `effective_from` date NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_prompt_versions`;
CREATE TABLE `ai_prompt_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `purpose` varchar(30) NOT NULL,
  `version` int unsigned NOT NULL,
  `system_prompt` longtext NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_prompt_versions_purpose_version_unique` (`purpose`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_usage_reservations`;
CREATE TABLE `ai_usage_reservations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `subscription_id` bigint unsigned NOT NULL,
  `feedback_session_id` bigint unsigned NULL,
  `idempotency_key` varchar(64) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'reserved',
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_usage_reservations_idempotency_key_unique` (`idempotency_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_usage_logs`;
CREATE TABLE `ai_usage_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NULL,
  `business_profile_id` bigint unsigned NULL,
  `review_campaign_id` bigint unsigned NULL,
  `request_type` varchar(30) NOT NULL,
  `model` varchar(80) NOT NULL,
  `input_tokens` int unsigned NOT NULL DEFAULT 0,
  `output_tokens` int unsigned NOT NULL DEFAULT 0,
  `estimated_cost_inr` decimal(12,6) NOT NULL DEFAULT 0,
  `actual_cost_inr` decimal(12,6) NULL,
  `status` varchar(12) NOT NULL,
  `is_regeneration` tinyint(1) NOT NULL DEFAULT 0,
  `duration_ms` int unsigned NOT NULL DEFAULT 0,
  `error_code` varchar(60) NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `ai_usage_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `ai_allowance_packages`;
CREATE TABLE `ai_allowance_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `generations` int unsigned NOT NULL,
  `price` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_pricing_profiles`;
CREATE TABLE `reseller_pricing_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `resellers`;
CREATE TABLE `resellers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NULL,
  `contact_name` varchar(255) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `business_type` varchar(60) NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NOT NULL,
  `website` varchar(255) NULL,
  `address` varchar(255) NULL,
  `city` varchar(100) NULL,
  `state` varchar(100) NULL,
  `state_code` varchar(2) NULL,
  `pin_code` varchar(10) NULL,
  `country` varchar(80) NOT NULL DEFAULT 'India',
  `gst_registered` tinyint(1) NOT NULL DEFAULT 0,
  `gstin` varchar(15) NULL,
  `pan` text NULL,
  `expected_volume` varchar(60) NULL,
  `reason_for_joining` text NULL,
  `status` varchar(25) NOT NULL DEFAULT 'pending_approval',
  `commission_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `wallet_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `renewal_commission_enabled` tinyint(1) NOT NULL DEFAULT 1,
  `reseller_pricing_profile_id` bigint unsigned NULL,
  `rejection_reason` text NULL,
  `approved_at` timestamp NULL,
  `approved_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `resellers_code_unique` (`code`),
  KEY `resellers_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_users`;
CREATE TABLE `reseller_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'owner',
  `remember_token` varchar(100) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reseller_users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_customer_assignments`;
CREATE TABLE `reseller_customer_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `business_account_id` bigint unsigned NOT NULL,
  `source` varchar(20) NOT NULL,
  `attributed_at` timestamp NOT NULL,
  `ends_at` timestamp NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_customer_assignments_business_account_id_is_current_index` (`business_account_id`, `is_current`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_customer_transfer_logs`;
CREATE TABLE `reseller_customer_transfer_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `from_reseller_id` bigint unsigned NULL,
  `to_reseller_id` bigint unsigned NULL,
  `admin_id` bigint unsigned NOT NULL,
  `reason` text NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_referral_events`;
CREATE TABLE `reseller_referral_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `type` varchar(20) NOT NULL,
  `business_account_id` bigint unsigned NULL,
  `ip_hash` varchar(64) NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_plan_prices`;
CREATE TABLE `reseller_plan_prices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_pricing_profile_id` bigint unsigned NOT NULL,
  `item_type` varchar(20) NOT NULL,
  `item_id` bigint unsigned NOT NULL,
  `wholesale_price` bigint unsigned NOT NULL,
  `max_resale_price` bigint unsigned NULL,
  `min_quantity` int unsigned NOT NULL DEFAULT 1,
  `effective_from` date NOT NULL,
  `effective_to` date NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_commission_rules`;
CREATE TABLE `reseller_commission_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NULL,
  `item_type` varchar(30) NOT NULL,
  `plan_id` bigint unsigned NULL,
  `calc_type` varchar(10) NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `deduct_gateway_fees` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `approved_at` timestamp NULL,
  `approved_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_payout_profiles`;
CREATE TABLE `reseller_payout_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `account_holder` text NULL,
  `bank_name` text NULL,
  `account_number` text NULL,
  `ifsc` text NULL,
  `upi_id` text NULL,
  `verified` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reseller_payout_profiles_reseller_id_unique` (`reseller_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_payout_requests`;
CREATE TABLE `reseller_payout_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `gross_amount` bigint unsigned NOT NULL,
  `gst_amount` bigint unsigned NOT NULL DEFAULT 0,
  `tds_amount` bigint unsigned NOT NULL DEFAULT 0,
  `adjustment_amount` bigint NOT NULL DEFAULT 0,
  `net_amount` bigint NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'requested',
  `payment_reference` varchar(255) NULL,
  `notes` text NULL,
  `processed_by` bigint unsigned NULL,
  `paid_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_commission_transactions`;
CREATE TABLE `reseller_commission_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `business_account_id` bigint unsigned NULL,
  `order_id` bigint unsigned NULL,
  `order_item_id` bigint unsigned NULL,
  `refund_id` bigint unsigned NULL,
  `parent_id` bigint unsigned NULL,
  `entry_type` varchar(15) NOT NULL,
  `basis_amount` bigint NOT NULL DEFAULT 0,
  `rule_snapshot` json NULL,
  `amount` bigint NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `hold_until` timestamp NULL,
  `reseller_payout_request_id` bigint unsigned NULL,
  `dedupe_key` varchar(80) NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `reseller_commission_transactions_reseller_id_status_index` (`reseller_id`, `status`),
  UNIQUE KEY `reseller_commission_transactions_dedupe_key_unique` (`dedupe_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_wallet_transactions`;
CREATE TABLE `reseller_wallet_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reseller_id` bigint unsigned NOT NULL,
  `direction` varchar(6) NOT NULL,
  `amount` bigint unsigned NOT NULL,
  `balance_after` bigint NOT NULL,
  `type` varchar(20) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'confirmed',
  `reference_type` varchar(255) NULL,
  `reference_id` bigint unsigned NULL,
  `idempotency_key` varchar(80) NOT NULL,
  `reason` text NULL,
  `admin_id` bigint unsigned NULL,
  `supporting_reference` varchar(255) NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `reseller_wallet_transactions_reference_type_reference_id_index` (`reference_type`, `reference_id`),
  UNIQUE KEY `reseller_wallet_transactions_idempotency_key_unique` (`idempotency_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `reseller_marketing_materials`;
CREATE TABLE `reseller_marketing_materials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `type` varchar(30) NOT NULL,
  `description` text NULL,
  `file_path` varchar(255) NULL,
  `url` varchar(255) NULL,
  `template_body` longtext NULL,
  `industry_id` bigint unsigned NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `company_tax_profiles`;
CREATE TABLE `company_tax_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `legal_name` varchar(255) NOT NULL,
  `trade_name` varchar(255) NULL,
  `gstin` varchar(15) NULL,
  `pan` varchar(10) NULL,
  `address` text NOT NULL,
  `state` varchar(60) NOT NULL DEFAULT 'Gujarat',
  `state_code` varchar(2) NOT NULL DEFAULT '24',
  `country` varchar(60) NOT NULL DEFAULT 'India',
  `billing_email` varchar(255) NULL,
  `contact_number` varchar(20) NULL,
  `logo_path` varchar(255) NULL,
  `authorized_signatory` varchar(255) NULL,
  `invoice_prefix` varchar(10) NOT NULL DEFAULT 'AR',
  `credit_note_prefix` varchar(10) NOT NULL DEFAULT 'CN',
  `receipt_prefix` varchar(10) NOT NULL DEFAULT 'RV',
  `einvoicing_applicable` tinyint(1) NOT NULL DEFAULT 0,
  `invoice_footer` text NULL,
  `effective_from` date NOT NULL,
  `is_production_ready` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `billing_profiles`;
CREATE TABLE `billing_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `owner_type` varchar(255) NOT NULL,
  `owner_id` bigint unsigned NOT NULL,
  `is_registered` tinyint(1) NOT NULL DEFAULT 0,
  `legal_name` varchar(255) NOT NULL,
  `gstin` varchar(15) NULL,
  `address` varchar(255) NOT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `state_code` varchar(2) NOT NULL,
  `pin_code` varchar(10) NOT NULL,
  `country` varchar(60) NOT NULL DEFAULT 'India',
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `billing_profiles_owner_type_owner_id_index` (`owner_type`, `owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `coupons`;
CREATE TABLE `coupons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `type` varchar(10) NOT NULL,
  `value` decimal(10,2) NOT NULL,
  `max_discount` bigint unsigned NULL,
  `min_order` bigint unsigned NULL,
  `applicable_item_types` json NULL,
  `applicable_plan_ids` json NULL,
  `reseller_id` bigint unsigned NULL,
  `channel` varchar(20) NULL,
  `starts_at` timestamp NULL,
  `expires_at` timestamp NULL,
  `usage_limit` int unsigned NULL,
  `per_customer_limit` int unsigned NOT NULL DEFAULT 1,
  `times_used` int unsigned NOT NULL DEFAULT 0,
  `new_customers_only` tinyint(1) NOT NULL DEFAULT 0,
  `commission_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupons_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(30) NOT NULL,
  `business_account_id` bigint unsigned NULL,
  `reseller_id` bigint unsigned NULL,
  `purchaser_type` varchar(10) NOT NULL,
  `channel` varchar(20) NOT NULL,
  `payment_method` varchar(20) NOT NULL DEFAULT 'gateway',
  `status` varchar(25) NOT NULL DEFAULT 'pending_payment',
  `billing_snapshot` json NOT NULL,
  `shipping_snapshot` json NULL,
  `place_of_supply` varchar(2) NOT NULL,
  `is_interstate` tinyint(1) NOT NULL,
  `is_b2b` tinyint(1) NOT NULL,
  `coupon_id` bigint unsigned NULL,
  `gross_amount` bigint NOT NULL DEFAULT 0,
  `discount_amount` bigint NOT NULL DEFAULT 0,
  `taxable_amount` bigint NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL DEFAULT 0,
  `shipping_amount` bigint NOT NULL DEFAULT 0,
  `refunded_amount` bigint NOT NULL DEFAULT 0,
  `auto_renew_requested` tinyint(1) NOT NULL DEFAULT 0,
  `gateway_order_id` varchar(255) NULL,
  `paid_at` timestamp NULL,
  `fulfilled_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `orders_number_unique` (`number`),
  KEY `orders_status_index` (`status`),
  UNIQUE KEY `orders_gateway_order_id_unique` (`gateway_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `item_type` varchar(30) NOT NULL,
  `item_id` bigint unsigned NULL,
  `subscription_id` bigint unsigned NULL,
  `review_campaign_id` bigint unsigned NULL,
  `description` varchar(255) NOT NULL,
  `tax_category_code` varchar(40) NULL,
  `hsn_sac` varchar(12) NULL,
  `quantity` int unsigned NOT NULL DEFAULT 1,
  `unit_price` bigint NOT NULL DEFAULT 0,
  `gst_rate` decimal(5,2) NOT NULL DEFAULT 0,
  `gross_amount` bigint NOT NULL DEFAULT 0,
  `discount_amount` bigint NOT NULL DEFAULT 0,
  `taxable_amount` bigint NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL DEFAULT 0,
  `meta` json NULL,
  `fulfilled_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `coupon_usages`;
CREATE TABLE `coupon_usages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `business_account_id` bigint unsigned NULL,
  `discount_amount` bigint NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coupon_usages_order_id_unique` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NULL,
  `gateway` varchar(20) NOT NULL DEFAULT 'razorpay',
  `gateway_payment_id` varchar(255) NOT NULL,
  `gateway_order_id` varchar(255) NULL,
  `gateway_subscription_id` varchar(255) NULL,
  `amount` bigint NOT NULL,
  `currency` varchar(3) NOT NULL DEFAULT 'INR',
  `status` varchar(20) NOT NULL,
  `method` varchar(30) NULL,
  `gateway_fee` bigint NULL,
  `gateway_fee_tax` bigint NULL,
  `refunded_amount` bigint NOT NULL DEFAULT 0,
  `captured_at` timestamp NULL,
  `raw` json NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payments_gateway_payment_id_unique` (`gateway_payment_id`),
  KEY `payments_gateway_order_id_index` (`gateway_order_id`),
  KEY `payments_gateway_subscription_id_index` (`gateway_subscription_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `payment_webhooks`;
CREATE TABLE `payment_webhooks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gateway` varchar(20) NOT NULL DEFAULT 'razorpay',
  `event_id` varchar(255) NOT NULL,
  `event` varchar(60) NOT NULL,
  `signature_valid` tinyint(1) NOT NULL,
  `payload` json NOT NULL,
  `processed_at` timestamp NULL,
  `error` text NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_webhooks_event_id_unique` (`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `invoice_sequences`;
CREATE TABLE `invoice_sequences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `series` varchar(20) NOT NULL,
  `financial_year` varchar(4) NOT NULL,
  `last_number` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_sequences_series_financial_year_unique` (`series`, `financial_year`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `invoices`;
CREATE TABLE `invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(16) NOT NULL,
  `financial_year` varchar(4) NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `business_account_id` bigint unsigned NULL,
  `reseller_id` bigint unsigned NULL,
  `supplier_snapshot` json NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `shipping_snapshot` json NULL,
  `place_of_supply` varchar(2) NOT NULL,
  `is_interstate` tinyint(1) NOT NULL,
  `is_b2b` tinyint(1) NOT NULL,
  `reverse_charge` tinyint(1) NOT NULL DEFAULT 0,
  `gross_amount` bigint NOT NULL DEFAULT 0,
  `discount_amount` bigint NOT NULL DEFAULT 0,
  `taxable_amount` bigint NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL DEFAULT 0,
  `shipping_amount` bigint NOT NULL DEFAULT 0,
  `round_off` bigint NOT NULL DEFAULT 0,
  `credited_amount` bigint NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'issued',
  `payment_snapshot` json NULL,
  `subscription_validity` varchar(255) NULL,
  `irn` varchar(64) NULL,
  `ack_no` varchar(30) NULL,
  `ack_date` timestamp NULL,
  `signed_qr` text NULL,
  `pdf_path` varchar(255) NULL,
  `issued_at` timestamp NOT NULL,
  `emailed_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `invoices_financial_year_issued_at_index` (`financial_year`, `issued_at`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  UNIQUE KEY `invoices_order_id_unique` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `invoice_items`;
CREATE TABLE `invoice_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint unsigned NOT NULL,
  `order_item_id` bigint unsigned NULL,
  `description` varchar(255) NOT NULL,
  `hsn_sac` varchar(12) NULL,
  `quantity` int unsigned NOT NULL,
  `unit_price` bigint NOT NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `cgst_rate` decimal(5,2) NOT NULL DEFAULT 0,
  `sgst_rate` decimal(5,2) NOT NULL DEFAULT 0,
  `igst_rate` decimal(5,2) NOT NULL DEFAULT 0,
  `gross_amount` bigint NOT NULL DEFAULT 0,
  `discount_amount` bigint NOT NULL DEFAULT 0,
  `taxable_amount` bigint NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `refunds`;
CREATE TABLE `refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned NULL,
  `amount` bigint NOT NULL,
  `item_allocation` json NULL,
  `status` varchar(20) NOT NULL DEFAULT 'requested',
  `gateway_refund_id` varchar(255) NULL,
  `reason` text NOT NULL,
  `revoke_entitlement` tinyint(1) NOT NULL DEFAULT 1,
  `requested_by_admin` bigint unsigned NULL,
  `approved_by` bigint unsigned NULL,
  `processed_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `refunds_gateway_refund_id_unique` (`gateway_refund_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `credit_notes`;
CREATE TABLE `credit_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(16) NOT NULL,
  `financial_year` varchar(4) NOT NULL,
  `invoice_id` bigint unsigned NOT NULL,
  `refund_id` bigint unsigned NULL,
  `reason` text NOT NULL,
  `supplier_snapshot` json NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `gross_amount` bigint NOT NULL DEFAULT 0,
  `discount_amount` bigint NOT NULL DEFAULT 0,
  `taxable_amount` bigint NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL DEFAULT 0,
  `is_gst_adjustment` tinyint(1) NOT NULL DEFAULT 1,
  `pdf_path` varchar(255) NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `credit_notes_number_unique` (`number`),
  UNIQUE KEY `credit_notes_refund_id_unique` (`refund_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `credit_note_items`;
CREATE TABLE `credit_note_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `credit_note_id` bigint unsigned NOT NULL,
  `invoice_item_id` bigint unsigned NOT NULL,
  `description` varchar(255) NOT NULL,
  `hsn_sac` varchar(12) NULL,
  `gst_rate` decimal(5,2) NOT NULL,
  `gross_amount` bigint NOT NULL DEFAULT 0,
  `discount_amount` bigint NOT NULL DEFAULT 0,
  `taxable_amount` bigint NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `receipt_vouchers`;
CREATE TABLE `receipt_vouchers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(16) NOT NULL,
  `financial_year` varchar(4) NOT NULL,
  `reseller_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned NOT NULL,
  `amount` bigint NOT NULL,
  `recipient_snapshot` json NOT NULL,
  `pdf_path` varchar(255) NULL,
  `issued_at` timestamp NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `receipt_vouchers_number_unique` (`number`),
  UNIQUE KEY `receipt_vouchers_payment_id_unique` (`payment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `gateway_settlements`;
CREATE TABLE `gateway_settlements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `settlement_id` varchar(255) NOT NULL,
  `settlement_date` date NULL,
  `utr` varchar(255) NULL,
  `amount` bigint NOT NULL DEFAULT 0,
  `fees` bigint NOT NULL DEFAULT 0,
  `tax` bigint NOT NULL DEFAULT 0,
  `status` varchar(25) NOT NULL DEFAULT 'pending',
  `notes` text NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `gateway_settlements_settlement_id_unique` (`settlement_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `gateway_settlement_items`;
CREATE TABLE `gateway_settlement_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gateway_settlement_id` bigint unsigned NOT NULL,
  `entity_type` varchar(20) NOT NULL,
  `entity_id` varchar(255) NOT NULL,
  `payment_id` bigint unsigned NULL,
  `amount` bigint NOT NULL,
  `fee` bigint NOT NULL DEFAULT 0,
  `tax` bigint NOT NULL DEFAULT 0,
  `settled_amount` bigint NOT NULL DEFAULT 0,
  `matched` tinyint(1) NOT NULL DEFAULT 0,
  `discrepancy` text NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expense_categories`;
CREATE TABLE `expense_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(40) NOT NULL,
  `is_fixed` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expense_categories_code_unique` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `expenses`;
CREATE TABLE `expenses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `expense_date` date NOT NULL,
  `expense_category_id` bigint unsigned NOT NULL,
  `vendor` varchar(255) NOT NULL,
  `vendor_gstin` varchar(15) NULL,
  `invoice_number` varchar(60) NULL,
  `description` varchar(255) NULL,
  `taxable_amount` bigint NOT NULL,
  `gst_rate` decimal(5,2) NOT NULL DEFAULT 0,
  `cgst_amount` bigint NOT NULL DEFAULT 0,
  `sgst_amount` bigint NOT NULL DEFAULT 0,
  `igst_amount` bigint NOT NULL DEFAULT 0,
  `total_amount` bigint NOT NULL,
  `payment_status` varchar(15) NOT NULL DEFAULT 'paid',
  `payment_method` varchar(30) NULL,
  `attachment_path` varchar(255) NULL,
  `itc_eligible` tinyint(1) NOT NULL DEFAULT 0,
  `itc_status` varchar(20) NOT NULL DEFAULT 'not_claimed',
  `notes` text NULL,
  `created_by` bigint unsigned NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `expenses_vendor_invoice_unique` (`vendor`, `invoice_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `report_exports`;
CREATE TABLE `report_exports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned NULL,
  `reseller_id` bigint unsigned NULL,
  `report` varchar(60) NOT NULL,
  `filters` json NULL,
  `format` varchar(5) NOT NULL,
  `status` varchar(15) NOT NULL DEFAULT 'queued',
  `path` varchar(255) NULL,
  `expires_at` timestamp NULL,
  `error` text NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `physical_products`;
CREATE TABLE `physical_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` text NULL,
  `images` json NULL,
  `specifications` json NULL,
  `regular_price` bigint unsigned NOT NULL,
  `offer_price` bigint unsigned NULL,
  `manufacturing_cost` bigint unsigned NOT NULL DEFAULT 0,
  `packaging_cost` bigint unsigned NOT NULL DEFAULT 0,
  `handling_cost` bigint unsigned NOT NULL DEFAULT 0,
  `tax_category_code` varchar(40) NOT NULL DEFAULT 'acrylic_stand',
  `shipping_charge` bigint unsigned NOT NULL DEFAULT 0,
  `min_quantity` int unsigned NOT NULL DEFAULT 1,
  `max_quantity` int unsigned NOT NULL DEFAULT 10,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `design_template` varchar(60) NOT NULL DEFAULT 'classic',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT 1,
  `dispatch_estimate` varchar(255) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `physical_products_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `approved_print_designs`;
CREATE TABLE `approved_print_designs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `review_campaign_id` bigint unsigned NOT NULL,
  `snapshot` json NOT NULL,
  `artwork_path` varchar(255) NULL,
  `approved_at` timestamp NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `physical_orders`;
CREATE TABLE `physical_orders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `order_id` bigint unsigned NOT NULL,
  `physical_product_id` bigint unsigned NOT NULL,
  `review_campaign_id` bigint unsigned NOT NULL,
  `approved_print_design_id` bigint unsigned NOT NULL,
  `quantity` int unsigned NOT NULL,
  `status` varchar(25) NOT NULL DEFAULT 'payment_pending',
  `shipping_address` json NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `physical_orders_order_id_unique` (`order_id`),
  KEY `physical_orders_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `shipments`;
CREATE TABLE `shipments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `physical_order_id` bigint unsigned NOT NULL,
  `courier` varchar(255) NULL,
  `tracking_number` varchar(255) NULL,
  `tracking_url` varchar(500) NULL,
  `dispatched_on` date NULL,
  `estimated_delivery` date NULL,
  `delivered_on` date NULL,
  `shipping_cost` bigint unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blog_categories`;
CREATE TABLE `blog_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blog_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `blogs`;
CREATE TABLE `blogs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `blog_category_id` bigint unsigned NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text NULL,
  `content` longtext NOT NULL,
  `tags` json NULL,
  `featured_image` varchar(255) NULL,
  `author` varchar(255) NULL,
  `seo_title` varchar(255) NULL,
  `meta_description` varchar(300) NULL,
  `canonical_url` varchar(255) NULL,
  `og_image` varchar(255) NULL,
  `status` varchar(15) NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `blogs_slug_unique` (`slug`),
  KEY `blogs_published_at_index` (`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pages`;
CREATE TABLE `pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) NOT NULL,
  `title` varchar(255) NULL,
  `content` json NOT NULL,
  `seo_title` varchar(255) NULL,
  `meta_description` varchar(300) NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `policy_pages`;
CREATE TABLE `policy_pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `current_version_id` bigint unsigned NULL,
  `is_published` tinyint(1) NOT NULL DEFAULT 1,
  `show_in_footer` tinyint(1) NOT NULL DEFAULT 1,
  `require_customer_signup` tinyint(1) NOT NULL DEFAULT 0,
  `require_reseller_signup` tinyint(1) NOT NULL DEFAULT 0,
  `require_checkout` tinyint(1) NOT NULL DEFAULT 0,
  `seo_title` varchar(255) NULL,
  `meta_description` varchar(300) NULL,
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `policy_pages_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `policy_versions`;
CREATE TABLE `policy_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `policy_page_id` bigint unsigned NOT NULL,
  `version` int unsigned NOT NULL,
  `content` longtext NOT NULL,
  `effective_date` date NOT NULL,
  `requires_reacceptance` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `policy_versions_policy_page_id_version_unique` (`policy_page_id`, `version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `policy_acceptances`;
CREATE TABLE `policy_acceptances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_type` varchar(20) NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `policy_page_id` bigint unsigned NOT NULL,
  `policy_version_id` bigint unsigned NOT NULL,
  `context` varchar(30) NOT NULL,
  `ip` varchar(45) NULL,
  `accepted_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `policy_acceptances_user_type_user_id_index` (`user_type`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `faqs`;
CREATE TABLE `faqs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `audience` varchar(20) NOT NULL DEFAULT 'general',
  `sort_order` int unsigned NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `testimonials`;
CREATE TABLE `testimonials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `business` varchar(255) NULL,
  `quote` text NOT NULL,
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `contact_enquiries`;
CREATE TABLE `contact_enquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `mobile` varchar(20) NULL,
  `subject` varchar(255) NULL,
  `message` text NOT NULL,
  `status` varchar(15) NOT NULL DEFAULT 'new',
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notification_templates`;
CREATE TABLE `notification_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(60) NOT NULL,
  `audience` varchar(15) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `body` longtext NOT NULL,
  `channels` json NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_templates_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `notification_logs`;
CREATE TABLE `notification_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `template_key` varchar(60) NOT NULL,
  `dedupe_key` varchar(120) NOT NULL,
  `recipient` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notification_logs_dedupe_key_unique` (`dedupe_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `support_tickets`;
CREATE TABLE `support_tickets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `requester_type` varchar(20) NOT NULL,
  `requester_id` bigint unsigned NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` varchar(15) NOT NULL DEFAULT 'open',
  `priority` varchar(10) NOT NULL DEFAULT 'normal',
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  KEY `support_tickets_requester_type_requester_id_index` (`requester_type`, `requester_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `support_ticket_messages`;
CREATE TABLE `support_ticket_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `support_ticket_id` bigint unsigned NOT NULL,
  `author_type` varchar(20) NOT NULL,
  `author_id` bigint unsigned NOT NULL,
  `body` text NOT NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `business_api_keys`;
CREATE TABLE `business_api_keys` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned NULL,
  `name` varchar(100) NOT NULL,
  `prefix` varchar(16) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `last_used_at` timestamp NULL,
  `last_used_ip` varchar(45) NULL,
  `revoked_at` timestamp NULL,
  `created_at` timestamp NULL,
  `updated_at` timestamp NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `business_api_keys_token_hash_unique` (`token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------- FOREIGN KEYS

ALTER TABLE `permission_role` ADD CONSTRAINT `permission_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;
ALTER TABLE `permission_role` ADD CONSTRAINT `permission_role_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE;
ALTER TABLE `admins` ADD CONSTRAINT `admins_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
ALTER TABLE `users` ADD CONSTRAINT `users_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `question_templates` ADD CONSTRAINT `question_templates_industry_id_foreign` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL;
ALTER TABLE `business_profiles` ADD CONSTRAINT `business_profiles_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `business_profiles` ADD CONSTRAINT `business_profiles_industry_id_foreign` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL;
ALTER TABLE `business_products_services` ADD CONSTRAINT `business_products_services_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`) ON DELETE CASCADE;
ALTER TABLE `review_campaigns` ADD CONSTRAINT `review_campaigns_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `review_campaigns` ADD CONSTRAINT `review_campaigns_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`);
ALTER TABLE `campaign_product_service` ADD CONSTRAINT `campaign_product_service_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`) ON DELETE CASCADE;
ALTER TABLE `campaign_product_service` ADD CONSTRAINT `campaign_product_service_business_products_service_id_foreign` FOREIGN KEY (`business_products_service_id`) REFERENCES `business_products_services` (`id`) ON DELETE CASCADE;
ALTER TABLE `questionnaire_versions` ADD CONSTRAINT `questionnaire_versions_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`) ON DELETE CASCADE;
ALTER TABLE `questions` ADD CONSTRAINT `questions_questionnaire_version_id_foreign` FOREIGN KEY (`questionnaire_version_id`) REFERENCES `questionnaire_versions` (`id`) ON DELETE CASCADE;
ALTER TABLE `feedback_sessions` ADD CONSTRAINT `feedback_sessions_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);
ALTER TABLE `feedback_sessions` ADD CONSTRAINT `feedback_sessions_questionnaire_version_id_foreign` FOREIGN KEY (`questionnaire_version_id`) REFERENCES `questionnaire_versions` (`id`);
ALTER TABLE `feedback_sessions` ADD CONSTRAINT `feedback_sessions_business_products_service_id_foreign` FOREIGN KEY (`business_products_service_id`) REFERENCES `business_products_services` (`id`) ON DELETE SET NULL;
ALTER TABLE `feedback_answers` ADD CONSTRAINT `feedback_answers_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE CASCADE;
ALTER TABLE `feedback_answers` ADD CONSTRAINT `feedback_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`);
ALTER TABLE `review_drafts` ADD CONSTRAINT `review_drafts_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE CASCADE;
ALTER TABLE `review_events` ADD CONSTRAINT `review_events_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);
ALTER TABLE `review_events` ADD CONSTRAINT `review_events_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE SET NULL;
ALTER TABLE `subscriptions` ADD CONSTRAINT `subscriptions_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `subscriptions` ADD CONSTRAINT `subscriptions_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`) ON DELETE SET NULL;
ALTER TABLE `subscriptions` ADD CONSTRAINT `subscriptions_subscription_plan_id_foreign` FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans` (`id`);
ALTER TABLE `subscription_extensions` ADD CONSTRAINT `subscription_extensions_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);
ALTER TABLE `subscription_extensions` ADD CONSTRAINT `subscription_extensions_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`);
ALTER TABLE `complimentary_entitlements` ADD CONSTRAINT `complimentary_entitlements_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `complimentary_entitlements` ADD CONSTRAINT `complimentary_entitlements_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`);
ALTER TABLE `complimentary_entitlements` ADD CONSTRAINT `complimentary_entitlements_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);
ALTER TABLE `payment_mandates` ADD CONSTRAINT `payment_mandates_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);
ALTER TABLE `ai_usage_reservations` ADD CONSTRAINT `ai_usage_reservations_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);
ALTER TABLE `ai_usage_reservations` ADD CONSTRAINT `ai_usage_reservations_feedback_session_id_foreign` FOREIGN KEY (`feedback_session_id`) REFERENCES `feedback_sessions` (`id`) ON DELETE SET NULL;
ALTER TABLE `ai_usage_logs` ADD CONSTRAINT `ai_usage_logs_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `ai_usage_logs` ADD CONSTRAINT `ai_usage_logs_business_profile_id_foreign` FOREIGN KEY (`business_profile_id`) REFERENCES `business_profiles` (`id`);
ALTER TABLE `ai_usage_logs` ADD CONSTRAINT `ai_usage_logs_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);
ALTER TABLE `resellers` ADD CONSTRAINT `resellers_reseller_pricing_profile_id_foreign` FOREIGN KEY (`reseller_pricing_profile_id`) REFERENCES `reseller_pricing_profiles` (`id`) ON DELETE SET NULL;
ALTER TABLE `reseller_users` ADD CONSTRAINT `reseller_users_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_customer_assignments` ADD CONSTRAINT `reseller_customer_assignments_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_customer_assignments` ADD CONSTRAINT `reseller_customer_assignments_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `reseller_customer_transfer_logs` ADD CONSTRAINT `reseller_customer_transfer_logs_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `reseller_customer_transfer_logs` ADD CONSTRAINT `reseller_customer_transfer_logs_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`);
ALTER TABLE `reseller_referral_events` ADD CONSTRAINT `reseller_referral_events_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_referral_events` ADD CONSTRAINT `reseller_referral_events_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `reseller_plan_prices` ADD CONSTRAINT `reseller_plan_prices_reseller_pricing_profile_id_foreign` FOREIGN KEY (`reseller_pricing_profile_id`) REFERENCES `reseller_pricing_profiles` (`id`) ON DELETE CASCADE;
ALTER TABLE `reseller_commission_rules` ADD CONSTRAINT `reseller_commission_rules_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_payout_profiles` ADD CONSTRAINT `reseller_payout_profiles_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_payout_requests` ADD CONSTRAINT `reseller_payout_requests_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_commission_transactions` ADD CONSTRAINT `reseller_commission_transactions_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_commission_transactions` ADD CONSTRAINT `reseller_commission_transactions_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `reseller_commission_transactions` ADD CONSTRAINT `reseller_commission_transactions_reseller_payout_request_id_foreign` FOREIGN KEY (`reseller_payout_request_id`) REFERENCES `reseller_payout_requests` (`id`) ON DELETE SET NULL;
ALTER TABLE `reseller_wallet_transactions` ADD CONSTRAINT `reseller_wallet_transactions_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `reseller_marketing_materials` ADD CONSTRAINT `reseller_marketing_materials_industry_id_foreign` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL;
ALTER TABLE `coupons` ADD CONSTRAINT `coupons_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `orders` ADD CONSTRAINT `orders_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `orders` ADD CONSTRAINT `orders_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `orders` ADD CONSTRAINT `orders_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`);
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_subscription_id_foreign` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id`);
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);
ALTER TABLE `coupon_usages` ADD CONSTRAINT `coupon_usages_coupon_id_foreign` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`);
ALTER TABLE `coupon_usages` ADD CONSTRAINT `coupon_usages_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);
ALTER TABLE `coupon_usages` ADD CONSTRAINT `coupon_usages_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `payments` ADD CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);
ALTER TABLE `invoices` ADD CONSTRAINT `invoices_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);
ALTER TABLE `invoices` ADD CONSTRAINT `invoices_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`);
ALTER TABLE `invoices` ADD CONSTRAINT `invoices_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `invoice_items` ADD CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`);
ALTER TABLE `invoice_items` ADD CONSTRAINT `invoice_items_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`);
ALTER TABLE `refunds` ADD CONSTRAINT `refunds_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);
ALTER TABLE `refunds` ADD CONSTRAINT `refunds_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `credit_notes` ADD CONSTRAINT `credit_notes_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`);
ALTER TABLE `credit_notes` ADD CONSTRAINT `credit_notes_refund_id_foreign` FOREIGN KEY (`refund_id`) REFERENCES `refunds` (`id`);
ALTER TABLE `credit_note_items` ADD CONSTRAINT `credit_note_items_credit_note_id_foreign` FOREIGN KEY (`credit_note_id`) REFERENCES `credit_notes` (`id`);
ALTER TABLE `credit_note_items` ADD CONSTRAINT `credit_note_items_invoice_item_id_foreign` FOREIGN KEY (`invoice_item_id`) REFERENCES `invoice_items` (`id`);
ALTER TABLE `receipt_vouchers` ADD CONSTRAINT `receipt_vouchers_reseller_id_foreign` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`);
ALTER TABLE `receipt_vouchers` ADD CONSTRAINT `receipt_vouchers_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `gateway_settlement_items` ADD CONSTRAINT `gateway_settlement_items_gateway_settlement_id_foreign` FOREIGN KEY (`gateway_settlement_id`) REFERENCES `gateway_settlements` (`id`) ON DELETE CASCADE;
ALTER TABLE `gateway_settlement_items` ADD CONSTRAINT `gateway_settlement_items_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`);
ALTER TABLE `expenses` ADD CONSTRAINT `expenses_expense_category_id_foreign` FOREIGN KEY (`expense_category_id`) REFERENCES `expense_categories` (`id`);
ALTER TABLE `approved_print_designs` ADD CONSTRAINT `approved_print_designs_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);
ALTER TABLE `physical_orders` ADD CONSTRAINT `physical_orders_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);
ALTER TABLE `physical_orders` ADD CONSTRAINT `physical_orders_physical_product_id_foreign` FOREIGN KEY (`physical_product_id`) REFERENCES `physical_products` (`id`);
ALTER TABLE `physical_orders` ADD CONSTRAINT `physical_orders_review_campaign_id_foreign` FOREIGN KEY (`review_campaign_id`) REFERENCES `review_campaigns` (`id`);
ALTER TABLE `physical_orders` ADD CONSTRAINT `physical_orders_approved_print_design_id_foreign` FOREIGN KEY (`approved_print_design_id`) REFERENCES `approved_print_designs` (`id`);
ALTER TABLE `shipments` ADD CONSTRAINT `shipments_physical_order_id_foreign` FOREIGN KEY (`physical_order_id`) REFERENCES `physical_orders` (`id`);
ALTER TABLE `blogs` ADD CONSTRAINT `blogs_blog_category_id_foreign` FOREIGN KEY (`blog_category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL;
ALTER TABLE `policy_versions` ADD CONSTRAINT `policy_versions_policy_page_id_foreign` FOREIGN KEY (`policy_page_id`) REFERENCES `policy_pages` (`id`) ON DELETE CASCADE;
ALTER TABLE `policy_acceptances` ADD CONSTRAINT `policy_acceptances_policy_page_id_foreign` FOREIGN KEY (`policy_page_id`) REFERENCES `policy_pages` (`id`);
ALTER TABLE `policy_acceptances` ADD CONSTRAINT `policy_acceptances_policy_version_id_foreign` FOREIGN KEY (`policy_version_id`) REFERENCES `policy_versions` (`id`);
ALTER TABLE `support_ticket_messages` ADD CONSTRAINT `support_ticket_messages_support_ticket_id_foreign` FOREIGN KEY (`support_ticket_id`) REFERENCES `support_tickets` (`id`) ON DELETE CASCADE;
ALTER TABLE `business_api_keys` ADD CONSTRAINT `business_api_keys_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`) ON DELETE CASCADE;
ALTER TABLE `business_api_keys` ADD CONSTRAINT `business_api_keys_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

-- ---------------------------------------------------------------- SEED DATA

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1, '2026_01_01_000001_create_identity_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2, '2026_01_01_000002_create_business_and_questionnaire_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3, '2026_01_01_000003_create_subscription_and_ai_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4, '2026_01_01_000004_create_reseller_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5, '2026_01_01_000005_create_commerce_and_finance_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6, '2026_01_01_000006_create_physical_cms_support_tables', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7, '2026_11_28_000001_add_rating_flow_columns', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8, '2026_11_30_000001_add_pretty_qr_urls_and_review_text', 1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9, '2026_11_30_000001_create_business_api_keys_table', 1);
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (1, 'customers.view', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (2, 'customers.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (3, 'subscriptions.extend', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (4, 'entitlements.grant', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (5, 'resellers.view', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (6, 'resellers.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (7, 'commissions.approve', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (8, 'payouts.process', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (9, 'wallets.adjust', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (10, 'finance.view', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (11, 'finance.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (12, 'invoices.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (13, 'refunds.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (14, 'tax.settings', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (15, 'orders.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (16, 'cms.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (17, 'ai.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (18, 'plans.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (19, 'settings.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (20, 'admins.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (21, 'audit.view', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (22, 'reports.export', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permissions` (`id`, `name`, `created_at`, `updated_at`) VALUES (23, 'support.manage', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `roles` (`id`, `name`, `label`, `is_super`, `created_at`, `updated_at`) VALUES (1, 'super_admin', 'Super Admin', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `roles` (`id`, `name`, `label`, `created_at`, `updated_at`) VALUES (2, 'finance', 'Finance & Accounts', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `roles` (`id`, `name`, `label`, `created_at`, `updated_at`) VALUES (3, 'support', 'Customer Support', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `roles` (`id`, `name`, `label`, `created_at`, `updated_at`) VALUES (4, 'reseller_manager', 'Reseller Manager', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `roles` (`id`, `name`, `label`, `created_at`, `updated_at`) VALUES (5, 'content', 'Content Manager', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 1);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 5);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 8);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 10);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 11);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 12);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 13);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 21);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (2, 22);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (3, 1);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (3, 3);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (3, 15);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (3, 23);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (4, 1);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (4, 5);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (4, 6);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (4, 7);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (4, 22);
INSERT INTO `permission_role` (`role_id`, `permission_id`) VALUES (5, 16);
INSERT INTO `admins` (`id`, `name`, `email`, `password`, `role_id`, `created_at`, `updated_at`) VALUES (1, 'Super Admin', 'admin@example.com', '$2y$12$N0PRB.JVZiSW21QMVQotXexIhFryseDN0g9tBiNRWzpRBfjvmqHkW', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (1, 'trial.enabled', 'Free trial', 'true', 'bool', 'Free trial enabled', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (2, 'trial.days', 'Free trial', '7', 'int', 'Trial duration (days)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (3, 'trial.ai_generations', 'Free trial', '5', 'int', 'Successful AI generations in trial', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (4, 'trial.business_profiles', 'Free trial', '1', 'int', 'Business profiles in trial', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (5, 'profiles.max_per_account', 'Free trial', '20', 'int', 'Maximum business profiles per account (each profile needs its own paid plan after the trial)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (6, 'trial.regenerations_per_session', 'Free trial', '1', 'int', 'Regenerations per feedback session (trial)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (7, 'trial.notify_days_before', 'Free trial', '2', 'int', 'Notify owner N days before trial expiry', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (8, 'trial.notify_ai_remaining', 'Free trial', '1', 'int', 'Notify when N AI generations remain', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (9, 'subscription.grace_days', 'Subscriptions', '3', 'int', 'Grace period after failed auto-renewal (days)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (10, 'subscription.reminder_days', 'Subscriptions', '[7,3,1]', 'intlist', 'Renewal reminder days before expiry (comma list)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (11, 'subscription.auto_renew_cycles', 'Subscriptions', '10', 'int', 'Max auto-renew cycles per mandate', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (12, 'commerce.intro_renews_as_plan_code', 'Subscriptions', '"annual"', 'string', 'Introductory plan renews as plan code', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (13, 'commerce.combos', 'Subscriptions', '[{"code":"ANNUAL_STAND","name":"Annual subscription + Premium Acrylic Desk Stand","plan_code":"annual","product_slug":"premium-acrylic-desk-stand","price":179900,"active":true},{"code":"INTRO_STAND","name":"Introductory annual + Premium Acrylic Desk Stand","plan_code":"intro_annual","product_slug":"premium-acrylic-desk-stand","price":129900,"active":true}]', 'json', 'Combination offers (JSON: code,name,plan_code,product_slug,price in paise,active)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (14, 'reseller.auto_approve', 'Resellers', 'false', 'bool', 'Auto-approve reseller applications', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (15, 'reseller.referral_cookie_days', 'Resellers', '30', 'int', 'Referral cookie duration (days)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (16, 'reseller.attribution_months', 'Resellers', '0', 'int', 'Attribution duration in months (0 = lifetime)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (17, 'reseller.commission_hold_days', 'Resellers', '15', 'int', 'Commission hold period (days)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (18, 'reseller.auto_approve_commissions', 'Resellers', 'true', 'bool', 'Auto-approve commissions after hold', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (19, 'reseller.min_payout', 'Resellers', '50000', 'money', 'Minimum payout (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (20, 'reseller.commission_on_wallet_orders', 'Resellers', 'false', 'bool', 'Also pay commission on wallet (wholesale) orders', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (21, 'reseller.invite_valid_days', 'Resellers', '7', 'int', 'Customer invitation validity (days)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (22, 'reseller.show_public_rates', 'Resellers', 'false', 'bool', 'Show commission rates on public reseller page', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (23, 'reseller.commission_gst_rate', 'Reseller tax (CA-approved)', '"0"', 'decimal', 'GST rate on commission for GST-registered resellers (%)', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (24, 'reseller.tds_rate', 'Reseller tax (CA-approved)', '"0"', 'decimal', 'TDS rate on commission (%)', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (25, 'reseller.tds_threshold', 'Reseller tax (CA-approved)', '0', 'money', 'TDS annual threshold (paise)', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (26, 'wallet.min_topup', 'Reseller wallet', '100000', 'money', 'Minimum top-up (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (27, 'wallet.max_topup', 'Reseller wallet', '50000000', 'money', 'Maximum top-up (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (28, 'wallet.low_balance_alert', 'Reseller wallet', '200000', 'money', 'Low-balance alert threshold (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (29, 'tax.shipping_follows_principal', 'Tax & invoicing', 'true', 'bool', 'Shipping taxed as part of the principal supply (composite)', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (30, 'gst.b2cl_threshold', 'Tax & invoicing', '10000000', 'money', 'B2C (large) inter-state invoice threshold for GSTR-1 (paise)', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (31, 'finance.ai_cost_per_generation', 'Finance planning assumptions', '20', 'money', 'AI cost budget per generation (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (32, 'finance.support_cost_per_customer_month', 'Finance planning assumptions', '1500', 'money', 'Support allocation per customer per month (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (33, 'finance.fixed_infra_month', 'Finance planning assumptions', '500000', 'money', 'Fixed infrastructure per month (paise)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (34, 'finance.gateway_fee_percent', 'Finance planning assumptions', '"2"', 'decimal', 'Planning gateway fee (%)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (35, 'finance.gateway_fee_gst_percent', 'Finance planning assumptions', '"18"', 'decimal', 'GST on gateway fee (%)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (36, 'questionnaire.min_questions', 'Questionnaire', '3', 'int', 'Minimum active questions to publish', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (37, 'questionnaire.default_questions', 'Questionnaire', '5', 'int', 'Default number of AI-generated questions', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (38, 'questionnaire.max_questions', 'Questionnaire', '8', 'int', 'Maximum questions asked to everyone', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (39, 'questionnaire.max_followup_questions', 'Questionnaire', '6', 'int', 'Maximum rating-based follow-up questions (poor / average / good)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (40, 'questionnaire.max_text_chars', 'Questionnaire', '500', 'int', 'Maximum characters for text answers', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (41, 'admin.require_2fa', 'Security & retention', 'true', 'bool', 'Require two-factor authentication for admins', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (42, 'abuse.register_per_ip_per_hour', 'Security & retention', '30', 'int', 'Signup attempts allowed per IP per hour', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`) VALUES (43, 'retention.incomplete_feedback_days', 'Security & retention', '30', 'int', 'Delete incomplete feedback sessions after (days)', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (44, 'ai.model', 'AI', '"gpt-4.1-mini"', 'string', 'ai.model', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (45, 'ai.timeout_seconds', 'AI', '20', 'int', 'ai.timeout_seconds', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (46, 'ai.retry_limit', 'AI', '1', 'int', 'ai.retry_limit', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (47, 'ai.max_output_tokens', 'AI', '800', 'int', 'ai.max_output_tokens', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (48, 'ai.max_comment_chars', 'AI', '600', 'int', 'ai.max_comment_chars', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (49, 'ai.review_length', 'AI', '"medium"', 'string', 'ai.review_length', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (50, 'ai.regenerations_per_session', 'AI', '2', 'int', 'ai.regenerations_per_session', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (51, 'ai.question_generations_per_month', 'AI', '10', 'int', 'ai.question_generations_per_month', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (52, 'ai.monthly_budget_inr', 'AI', '"0"', 'string', 'ai.monthly_budget_inr', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (53, 'ai.daily_alert_inr', 'AI', '"0"', 'string', 'ai.daily_alert_inr', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (54, 'ai.monthly_alert_inr', 'AI', '"0"', 'string', 'ai.monthly_alert_inr', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `settings` (`id`, `key`, `group`, `value`, `type`, `label`, `created_at`, `updated_at`) VALUES (55, 'abuse.max_sessions_per_ip_per_hour', 'AI', '20', 'int', 'abuse.max_sessions_per_ip_per_hour', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `company_tax_profiles` (`id`, `effective_from`, `legal_name`, `trade_name`, `gstin`, `address`, `state`, `state_code`, `invoice_prefix`, `credit_note_prefix`, `receipt_prefix`, `einvoicing_applicable`, `invoice_footer`, `is_production_ready`, `created_at`, `updated_at`) VALUES (1, '2026-04-01', 'Apollo Infotech', 'Apollo Review', NULL, 'Registered address to be configured in Admin → GST Settings', 'Gujarat', '24', 'AR', 'CN', 'RV', 0, 'This is a computer-generated invoice.', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (1, 'saas', '2026-04-01', 'SaaS subscription', '998314', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (2, 'additional_qr', '2026-04-01', 'Additional QR subscription', '998314', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (3, 'ai_allowance', '2026-04-01', 'Additional AI allowance', '998314', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (4, 'extension', '2026-04-01', 'Paid subscription extension', '998314', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (5, 'acrylic_stand', '2026-04-01', 'Premium Acrylic Desk Stand (HSN to be confirmed by CA)', '3926', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (6, 'shipping', '2026-04-01', 'Delivery charges', '996812', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (7, 'reseller_wholesale', '2026-04-01', 'Reseller wholesale supply', '998314', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `tax_categories` (`id`, `code`, `effective_from`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `is_active`, `created_at`, `updated_at`) VALUES (8, 'reseller_commission', '2026-04-01', 'Reseller commission (inward)', '996111', '18.00', 1, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `subscription_plans` (`id`, `code`, `name`, `kind`, `regular_price`, `duration`, `duration_unit`, `ai_allowance`, `qr_allowance`, `profile_allowance`, `features`, `sort_order`, `is_featured`, `created_at`, `updated_at`) VALUES (1, 'monthly', 'Monthly', 'standard', 14900, 30, 'day', 100, 1, 1, '["1 QR campaign","AI-generated industry questions","AI review drafting","English, Hindi & Gujarati","Feedback analytics","GST tax invoice"]', 1, 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `subscription_plans` (`id`, `code`, `name`, `kind`, `regular_price`, `duration`, `duration_unit`, `ai_allowance`, `qr_allowance`, `profile_allowance`, `features`, `sort_order`, `is_featured`, `created_at`, `updated_at`) VALUES (2, 'half_yearly', 'Half Yearly', 'standard', 79900, 180, 'day', 600, 1, 1, '["1 QR campaign","AI-generated industry questions","AI review drafting","English, Hindi & Gujarati","Feedback analytics","GST tax invoice"]', 2, 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `subscription_plans` (`id`, `code`, `name`, `kind`, `regular_price`, `duration`, `duration_unit`, `ai_allowance`, `qr_allowance`, `profile_allowance`, `features`, `sort_order`, `is_featured`, `created_at`, `updated_at`) VALUES (3, 'annual', 'Annual', 'standard', 149900, 365, 'day', 1200, 1, 1, '["1 QR campaign","AI-generated industry questions","AI review drafting","English, Hindi & Gujarati","Feedback analytics","GST tax invoice"]', 3, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `subscription_plans` (`id`, `code`, `name`, `description`, `kind`, `regular_price`, `offer_price`, `duration`, `duration_unit`, `ai_allowance`, `features`, `offer_customer_limit`, `sort_order`, `is_featured`, `created_at`, `updated_at`) VALUES (4, 'intro_annual', 'Introductory Annual', 'Launch offer for our first qualifying paying customers.', 'standard', 149900, 99900, 365, 'day', 1200, '["1 QR campaign","AI-generated industry questions","AI review drafting","English, Hindi & Gujarati","Feedback analytics","GST tax invoice"]', 100, 0, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `subscription_plans` (`id`, `code`, `name`, `kind`, `tax_category_code`, `regular_price`, `duration`, `duration_unit`, `ai_allowance`, `features`, `sort_order`, `created_at`, `updated_at`) VALUES (5, 'additional_qr_monthly', 'Additional QR — Monthly', 'additional_qr', 'additional_qr', 14900, 30, 'day', 100, '["1 additional QR campaign under the same login"]', 10, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `subscription_plans` (`id`, `code`, `name`, `kind`, `tax_category_code`, `regular_price`, `duration`, `duration_unit`, `ai_allowance`, `features`, `sort_order`, `created_at`, `updated_at`) VALUES (6, 'additional_qr_annual', 'Additional QR — Annual', 'additional_qr', 'additional_qr', 149900, 365, 'day', 1200, '["1 additional QR campaign under the same login"]', 10, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `ai_allowance_packages` (`id`, `name`, `generations`, `price`, `sort_order`, `created_at`, `updated_at`) VALUES (1, '100 AI generations', 100, 9900, 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `ai_allowance_packages` (`id`, `name`, `generations`, `price`, `sort_order`, `created_at`, `updated_at`) VALUES (2, '500 AI generations', 500, 39900, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `physical_products` (`id`, `slug`, `name`, `description`, `specifications`, `regular_price`, `manufacturing_cost`, `packaging_cost`, `handling_cost`, `shipping_charge`, `min_quantity`, `max_quantity`, `dispatch_estimate`, `created_at`, `updated_at`) VALUES (1, 'premium-acrylic-desk-stand', 'Premium Acrylic Desk Stand', 'A premium 4 × 6 inch, 3 mm acrylic desk stand printed with your business logo, business name and your permanent Apollo Review QR code.', '["Size: 4 × 6 inches","Material: 3 mm premium acrylic","Printed business logo & name","Printed permanent QR code","Apollo Review branding"]', 34900, 11000, 2000, 1500, 0, 1, 20, 'Dispatched within 3–5 working days of artwork approval', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (1, 'openai', 'OpenAI API', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (2, 'hosting', 'Hosting', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (3, 'database', 'Database', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (4, 'storage', 'Storage', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (5, 'email', 'Email', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (6, 'sms', 'SMS', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (7, 'whatsapp', 'WhatsApp', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (8, 'payment_gateway', 'Payment gateway', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (9, 'manufacturing', 'Manufacturing', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (10, 'printing', 'Printing', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (11, 'packaging', 'Packaging', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (12, 'courier', 'Courier', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (13, 'support', 'Customer support', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (14, 'marketing', 'Marketing', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (15, 'reseller_commissions', 'Reseller commissions', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `expense_categories` (`id`, `code`, `name`, `is_fixed`, `created_at`, `updated_at`) VALUES (16, 'other', 'Other operating expenses', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `reseller_commission_rules` (`id`, `reseller_id`, `item_type`, `plan_id`, `calc_type`, `value`, `is_active`, `created_at`, `updated_at`) VALUES (1, NULL, 'subscription_new', NULL, 'percent', '20', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `reseller_commission_rules` (`id`, `reseller_id`, `item_type`, `plan_id`, `calc_type`, `value`, `is_active`, `created_at`, `updated_at`) VALUES (2, NULL, 'subscription_renewal', NULL, 'percent', '10', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `reseller_commission_rules` (`id`, `reseller_id`, `item_type`, `plan_id`, `calc_type`, `value`, `is_active`, `created_at`, `updated_at`) VALUES (3, NULL, 'additional_qr', NULL, 'percent', '10', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `reseller_commission_rules` (`id`, `reseller_id`, `item_type`, `plan_id`, `calc_type`, `value`, `is_active`, `created_at`, `updated_at`) VALUES (4, NULL, 'ai_package', NULL, 'percent', '10', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (1, 'dental-clinics', 'Dental Clinics', '🦷', '["Dental Cleaning","Root Canal Treatment","Dental Implants","Teeth Whitening","Braces & Aligners","Tooth Extraction"]', '[]', 'Use dental terminology; never ask about medical history or outcomes.', 'Collect genuine feedback from your customers and help them share it on Google — built for dental clinics.', '["en","hi","gu"]', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (2, 'hospitals-and-clinics', 'Hospitals and Clinics', '🏥', '["OPD Consultation","Diagnostics","Pharmacy","In-patient Care","Emergency"]', '[]', 'Avoid any health or personal data. Ask about staff, waiting time, cleanliness and communication.', 'Collect genuine feedback from your customers and help them share it on Google — built for hospitals and clinics.', '["en","hi","gu"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (3, 'restaurants', 'Restaurants', '🍽️', '["Dine-in","Takeaway","Home Delivery"]', '[]', 'Ask about food taste, service, ambience, value and hygiene.', 'Collect genuine feedback from your customers and help them share it on Google — built for restaurants.', '["en","hi","gu"]', 2, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (4, 'cafes', 'Cafes', '☕', '["Coffee","Snacks","Desserts","Seating & Wi-Fi"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for cafes.', '["en","hi","gu"]', 3, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (5, 'hotels', 'Hotels', '🏨', '["Room Stay","Restaurant","Banquet","Front Desk"]', '[]', 'Ask about room, cleanliness, check-in, staff and amenities.', 'Collect genuine feedback from your customers and help them share it on Google — built for hotels.', '["en","hi","gu"]', 4, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (6, 'salons', 'Salons', '💇', '["Haircut","Hair Colour","Facial","Manicure & Pedicure","Bridal Makeup"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for salons.', '["en","hi","gu"]', 5, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (7, 'retail-stores', 'Retail Stores', '🛍️', '["In-store Shopping","Billing","Product Range","Returns & Exchange"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for retail stores.', '["en","hi","gu"]', 6, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (8, 'automobile-service-centers', 'Automobile Service Centers', '🚗', '["General Service","Repairs","Body Work","Car Wash","Insurance Claims"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for automobile service centers.', '["en","hi","gu"]', 7, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (9, 'manufacturers', 'Manufacturers', '🏭', '["Product Quality","Order Fulfilment","After-sales Support"]', '[]', 'B2B buyers; ask about quality, delivery timelines, communication.', 'Collect genuine feedback from your customers and help them share it on Google — built for manufacturers.', '["en","hi","gu"]', 8, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (10, 'software-companies', 'Software Companies', '💻', '["Implementation","Custom Development","Support & Maintenance","Training"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for software companies.', '["en","hi","gu"]', 9, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (11, 'real-estate-companies', 'Real Estate Companies', '🏢', '["Site Visit","Booking Process","Documentation","Possession & Handover"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for real estate companies.', '["en","hi","gu"]', 10, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (12, 'educational-institutes', 'Educational Institutes', '🎓', '["Classroom Teaching","Online Classes","Admissions","Study Material"]', '[]', 'Never request student personal data.', 'Collect genuine feedback from your customers and help them share it on Google — built for educational institutes.', '["en","hi","gu"]', 11, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (13, 'professional-services', 'Professional Services', '💼', '["Consultation","Documentation","Advisory","Compliance Filing"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for professional services.', '["en","hi","gu"]', 12, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `industries` (`id`, `slug`, `name`, `icon`, `default_services`, `default_products`, `ai_context`, `description`, `supported_languages`, `sort_order`, `created_at`, `updated_at`) VALUES (14, 'other-businesses', 'Other Businesses', '⭐', '["Product","Service"]', '[]', NULL, 'Collect genuine feedback from your customers and help them share it on Google — built for other businesses.', '["en","hi","gu"]', 13, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (1, 1, 'Dental Clinics — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Dental Cleaning","Root Canal Treatment","Dental Implants","Teeth Whitening","Braces & Aligners","Tooth Extraction"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (2, 2, 'Hospitals and Clinics — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["OPD Consultation","Diagnostics","Pharmacy","In-patient Care","Emergency"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (3, 3, 'Restaurants — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Dine-in","Takeaway","Home Delivery"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (4, 4, 'Cafes — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Coffee","Snacks","Desserts","Seating & Wi-Fi"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (5, 5, 'Hotels — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Room Stay","Restaurant","Banquet","Front Desk"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (6, 6, 'Salons — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Haircut","Hair Colour","Facial","Manicure & Pedicure","Bridal Makeup"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (7, 7, 'Retail Stores — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["In-store Shopping","Billing","Product Range","Returns & Exchange"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (8, 8, 'Automobile Service Centers — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["General Service","Repairs","Body Work","Car Wash","Insurance Claims"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (9, 9, 'Manufacturers — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Product Quality","Order Fulfilment","After-sales Support"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (10, 10, 'Software Companies — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Implementation","Custom Development","Support & Maintenance","Training"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (11, 11, 'Real Estate Companies — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Site Visit","Booking Process","Documentation","Possession & Handover"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (12, 12, 'Educational Institutes — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Classroom Teaching","Online Classes","Admissions","Study Material"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (13, 13, 'Professional Services — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Consultation","Documentation","Advisory","Compliance Filing"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `question_templates` (`id`, `industry_id`, `name`, `version`, `language`, `questions`, `created_at`, `updated_at`) VALUES (14, 14, 'Other Businesses — standard', 1, 'en', '[{"question":"Which service did you use today?","type":"single_select","options":["Product","Service"],"required":true,"allow_other":true},{"question":"How was your overall experience?","type":"star_rating","options":[],"required":true,"allow_other":false},{"question":"How would you describe our staff?","type":"single_select","options":["Very helpful","Helpful","Average","Unhelpful"],"required":false,"allow_other":false},{"question":"What did you like the most?","type":"multi_select","options":["Quality","Staff behaviour","Pricing","Cleanliness","Speed"],"required":false,"allow_other":true,"show_for":["good"]},{"question":"What should we improve?","type":"multi_select","options":["Waiting time","Staff behaviour","Quality","Pricing","Cleanliness"],"required":false,"allow_other":true,"show_for":["poor","average"]},{"question":"Anything else you would like to tell us?","type":"short_text","options":[],"required":false,"allow_other":false}]', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (1, 'trial_activated', 'customer', 'Your Apollo Review free trial has started', 'Hi {{name}},\n\nYour QR campaign is live and your free trial is active until {{expires_on}} with {{ai_allowance}} AI review drafts.\n\nPrint or display your QR code to start collecting genuine feedback.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (2, 'trial_nearing_expiry', 'customer', 'Your free trial ends in {{days}} days', 'Hi {{name}},\n\nYour free trial ends on {{expires_on}}. Upgrade to keep AI review drafting active — your QR code, questions and data are preserved.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (3, 'trial_ai_almost_exhausted', 'customer', '{{remaining}} AI review draft left in your trial', 'Hi {{name}},\n\nYou have {{remaining}} AI review draft left in your free trial. Upgrade anytime to continue.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (4, 'trial_expired', 'customer', 'Your Apollo Review free trial has ended', 'Hi {{name}},\n\nYour trial has ended because {{reason}}. Your QR code keeps working — customers can still go directly to your Google review page. Upgrade to re-enable AI drafting.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (5, 'subscription_purchased', 'customer', 'Payment received — subscription active', 'Hi {{name}},\n\nThank you! Order {{order}} for {{amount}} is confirmed and your subscription is active. Your GST tax invoice has been emailed separately.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (6, 'additional_qr_purchased', 'customer', 'Your additional QR campaign is active', 'Hi {{name}},\n\nOrder {{order}} ({{amount}}) is confirmed. Your additional QR campaign is now active.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (7, 'ai_package_purchased', 'customer', 'AI generations added', 'Hi {{name}},\n\nOrder {{order}} ({{amount}}) is confirmed and the AI generations have been added to your subscription.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (8, 'renewal_successful', 'customer', 'Renewal successful', 'Hi {{name}},\n\nYour renewal (order {{order}}, {{amount}}) was successful. Your existing QR code continues to work.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (9, 'subscription_renewal_reminder', 'customer', 'Your subscription for {{campaign}} expires in {{days}} days', 'Hi {{name}},\n\nYour Apollo Review subscription for "{{campaign}}" expires on {{expires_on}}. Renew to keep AI review drafting active. Your printed QR code never needs replacing.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (10, 'auto_renewal_reminder', 'customer', 'Upcoming auto-renewal for {{campaign}}', 'Hi {{name}},\n\nYour subscription for "{{campaign}}" will auto-renew on {{expires_on}} using your authorised payment method. You can cancel auto-renew anytime from My Subscriptions.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (11, 'payment_failed', 'customer', 'Payment failed', 'Hi {{name}},\n\nWe could not process the payment for {{order}}. Please retry from your dashboard. Your access continues during any grace period.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (12, 'subscription_expired', 'customer', 'Your subscription for {{campaign}} has expired', 'Hi {{name}},\n\nAI drafting is paused for "{{campaign}}". Your QR code, questions and history are preserved, and customers can still review you directly on Google. Renew anytime to reactivate.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (13, 'subscription_extended', 'customer', 'Your subscription has been extended', 'Hi {{name}},\n\nGood news — your subscription for "{{campaign}}" has been extended. New expiry date: {{expires_on}}.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (14, 'complimentary_granted', 'customer', 'A complimentary benefit has been added', 'Hi {{name}},\n\nWe have added {{what}} to your account at no charge.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (15, 'ai_allowance_increased', 'customer', 'AI allowance increased', 'Hi {{name}},\n\n{{credits}} additional AI generations have been added for "{{campaign}}".', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (16, 'refund_requested', 'customer', 'Refund request received', 'Hi {{name}},\n\nA refund of {{amount}} for order {{order}} is being reviewed.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (17, 'refund_processed', 'customer', 'Refund processed', 'Hi {{name}},\n\nA refund of {{amount}} for order {{order}} has been processed. A GST credit note is available in Billing & Invoices. Banks may take 5–7 working days to credit it.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (18, 'stand_order_confirmed', 'customer', 'Your acrylic stand order is confirmed', 'Hi {{name}},\n\nOrder {{order}} is confirmed. We will print your approved artwork, check the QR scan quality and dispatch it soon.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (19, 'stand_dispatched', 'customer', 'Your acrylic stand has been dispatched', 'Hi {{name}},\n\nOrder {{order}} was dispatched via {{courier}}. Tracking number: {{tracking}}. {{tracking_url}}', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (20, 'stand_delivered', 'customer', 'Your acrylic stand has been delivered', 'Hi {{name}},\n\nOrder {{order}} has been delivered. Place it where customers can easily scan it.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (21, 'customer_invitation', 'customer', '{{reseller}} has set up your Apollo Review account', 'Hi {{name}},\n\n{{reseller}} has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (22, 'payment_link', 'customer', 'Payment link for your Apollo Review extension', 'Hi {{name}},\n\nPlease complete the payment of {{amount}} using the secure link below. Your extension applies as soon as payment is verified.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (23, 'support_ticket_updated', 'customer', 'Update on your support ticket: {{subject}}', 'Your support ticket "{{subject}}" is now {{status}}. Log in to view the reply.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (24, 'reseller_application_received', 'reseller', 'We received your Apollo Review partner application', 'Hi {{name}},\n\nThank you for applying. Our team will review your application and notify you once a decision is made.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (25, 'reseller_approved', 'reseller', 'Welcome to the Apollo Review Partner Program', 'Hi {{name}},\n\nYour application is approved. Your partner code is {{code}} and your referral link is {{referral_url}}. Please promote Apollo Review accurately — no guarantees of Google rankings, reviews or income.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (26, 'reseller_rejected', 'reseller', 'Update on your partner application', 'Hi {{name}},\n\nUnfortunately we are unable to approve your application at this time. Reason: {{reason}}', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (27, 'reseller_suspended', 'reseller', 'Your partner account has been suspended', 'Hi {{name}},\n\nYour partner account has been suspended. Reason: {{reason}}. Your customers\' accounts are not affected.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (28, 'reseller_customer_registered', 'reseller', 'New customer registered: {{customer}}', '{{customer}} registered through your referral.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (29, 'reseller_customer_converted', 'reseller', '{{customer}} became a paying customer', '{{customer}} completed a purchase.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (30, 'reseller_customer_renewal_upcoming', 'reseller', 'Upcoming renewal: {{customer}}', '{{customer}}\'s subscription for "{{campaign}}" expires on {{expires_on}}.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (31, 'reseller_customer_expired', 'reseller', 'Subscription expired: {{customer}}', '{{customer}}\'s subscription for "{{campaign}}" has expired.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (32, 'reseller_customer_payment_failed', 'reseller', 'Auto-renewal failed: {{customer}}', 'An auto-renewal payment for {{customer}} failed. You may want to follow up.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (33, 'reseller_commission_pending', 'reseller', 'New commission pending: {{amount}}', 'A commission of {{amount}} was recorded for {{customer}}. It becomes available after {{release_on}}, subject to refunds.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (34, 'reseller_commission_approved', 'reseller', 'Commission approved: {{amount}}', 'A commission of {{amount}} is now available for payout.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (35, 'reseller_commission_reversed', 'reseller', 'Commission adjusted: {{amount}}', 'A commission of {{amount}} was reversed due to a customer refund.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (36, 'payout_approved', 'reseller', 'Payout approved', 'Your payout of {{amount}} has been approved and will be processed shortly.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (37, 'payout_paid', 'reseller', 'Payout sent: {{amount}}', 'Your payout of {{amount}} has been paid. Reference: {{reference}}.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (38, 'payout_failed', 'reseller', 'Payout could not be completed', 'Your payout could not be completed. {{notes}} The amount has been returned to your available balance.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (39, 'wallet_funded', 'reseller', 'Wallet funded: {{amount}}', 'Your purchasing balance was credited with {{amount}} (order {{order}}). A receipt voucher is available in Documents.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (40, 'wallet_low_balance', 'reseller', 'Low wallet balance', 'Your purchasing balance is {{balance}}. Top up to continue purchasing for your customers.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (41, 'reseller_purchase_completed', 'reseller', 'Purchase completed for {{customer}}', 'Order {{order}} ({{amount}}) for {{customer}} is complete and the entitlement is active.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (42, 'payout_requested', 'admin', 'Payout requested by {{reseller}}', '{{reseller}} requested a payout of {{amount}}.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `notification_templates` (`id`, `key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`) VALUES (43, 'ai_budget_alert', 'admin', 'AI cost alert ({{period}})', 'AI spend {{period}} is ₹{{spent}}, reaching the alert threshold of ₹{{limit}}.', '["mail","database"]', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `content`, `created_at`, `updated_at`) VALUES (1, 'site', '{"company":"Apollo Infotech","product":"Apollo Review","address":"Gujarat, India","support_email":"support@example.com","support_phone":"","social":{"linkedin":"","instagram":"","facebook":""}}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `content`, `created_at`, `updated_at`) VALUES (2, 'home', '{"hero_title":"Turn Real Customer Experiences Into Meaningful Reviews With AI.","hero_text":"Create intelligent customer questionnaires, generate AI-assisted review drafts and help customers share their genuine experiences using a simple QR code.","how":["Register your business.","Add products and services.","Generate questions using AI.","Download and display your QR code.","Customers answer simple questions.","AI helps customers write their reviews.","Customers choose whether to publish their reviews on Google."],"features":["AI-generated industry questions","Custom questionnaire builder","Multiple question types","AI review writing assistance","Multilingual support","Dynamic QR codes","Multiple business profiles","Multiple QR campaigns","Google review redirection","Feedback analytics","Subscription automation","GST tax invoices","Premium Acrylic Desk Stand"],"reseller_title":"Grow Your Business With the Apollo Review Partner Program.","reseller_points":["Promote Apollo Review to businesses.","Onboard customers.","Earn eligible commissions.","Earn recurring renewal commissions where enabled.","Manage customer accounts from a dedicated reseller dashboard."]}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `title`, `content`, `created_at`, `updated_at`) VALUES (3, 'about', 'About Us', '{"body_html":"<p>Apollo Review is a product of Apollo Infotech, Gujarat, India. We help businesses collect genuine feedback and make it easy for their customers to share honest reviews.</p>"}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `title`, `content`, `created_at`, `updated_at`) VALUES (4, 'features', 'Features', '{"body_html":""}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `title`, `content`, `created_at`, `updated_at`) VALUES (5, 'how_it_works', 'How It Works', '{"body_html":""}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `title`, `content`, `created_at`, `updated_at`) VALUES (6, 'contact', 'Contact Us', '{"body_html":"<p>Write to us and our team will respond within one business day.</p>"}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `pages` (`id`, `key`, `title`, `content`, `created_at`, `updated_at`) VALUES (7, 'reseller_program', 'Reseller Program', '{"intro_html":"<p>Agencies, freelancers, IT and digital-marketing companies can partner with Apollo Infotech to offer Apollo Review to their clients.</p>","benefits":["Dedicated partner dashboard","Unique referral link and QR","Commission on eligible sales and renewals (where enabled)","Ready-to-use marketing material"],"disclaimer":"Earnings depend entirely on your own sales. Apollo Infotech does not guarantee any income."}', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (1, 'terms-and-conditions', 'Terms and Conditions', 1, 1, 1, 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 1);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (2, 'privacy-policy', 'Privacy Policy', 1, 1, 0, 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 2);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (3, 'refund-and-cancellation-policy', 'Refund and Cancellation Policy', 0, 0, 1, 2, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 3);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (4, 'shipping-and-delivery-policy', 'Shipping and Delivery Policy', 0, 0, 0, 3, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 4);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (5, 'subscription-policy', 'Subscription Policy', 0, 0, 1, 4, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 5);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (6, 'auto-renewal-policy', 'Auto-Renewal Policy', 0, 0, 0, 5, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 6);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (7, 'acceptable-use-policy', 'Acceptable Use Policy', 0, 0, 0, 6, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 7);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (8, 'ai-usage-disclaimer', 'AI Usage Disclaimer', 0, 0, 0, 7, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 8);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (9, 'cookie-policy', 'Cookie Policy', 0, 0, 0, 8, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 9);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (10, 'data-retention-policy', 'Data Retention Policy', 0, 0, 0, 9, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 10);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (11, 'account-deletion-policy', 'Account Deletion Policy', 0, 0, 0, 10, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 11);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (12, 'contact-and-grievance-information', 'Contact and Grievance Information', 0, 0, 0, 11, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 12);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (13, 'reseller-agreement', 'Reseller Agreement', 0, 1, 0, 12, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 13);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (14, 'reseller-terms-and-conditions', 'Reseller Terms and Conditions', 0, 1, 0, 13, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 14);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (15, 'reseller-commission-policy', 'Reseller Commission Policy', 0, 0, 0, 14, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 15);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (16, 'reseller-payout-policy', 'Reseller Payout Policy', 0, 0, 0, 15, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 16);
INSERT INTO `policy_pages` (`id`, `slug`, `title`, `require_customer_signup`, `require_reseller_signup`, `require_checkout`, `sort_order`, `created_at`, `updated_at`, `current_version_id`) VALUES (17, 'reseller-wallet-and-wholesale-purchase-policy', 'Reseller Wallet and Wholesale Purchase Policy', 0, 0, 0, 16, '2026-11-30 14:50:44', '2026-11-30 14:50:44', 17);
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (1, 1, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Terms and Conditions for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (2, 2, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Privacy Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (3, 3, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Refund and Cancellation Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (4, 4, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Shipping and Delivery Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (5, 5, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Subscription Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (6, 6, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Auto-Renewal Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (7, 7, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Acceptable Use Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (8, 8, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This AI Usage Disclaimer for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (9, 9, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Cookie Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (10, 10, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Data Retention Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (11, 11, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Account Deletion Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (12, 12, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Contact and Grievance Information for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (13, 13, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Reseller Agreement for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (14, 14, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Reseller Terms and Conditions for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (15, 15, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Reseller Commission Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (16, 16, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Reseller Payout Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `policy_versions` (`id`, `policy_page_id`, `version`, `effective_date`, `content`, `created_at`, `updated_at`) VALUES (17, 17, 1, '2026-11-30', '<p><strong>Draft template — pending legal review.</strong> This Reseller Wallet and Wholesale Purchase Policy for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>', '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (1, 'Does Apollo Review post reviews on Google for my customers?', 'No. Customers always review you themselves. Apollo Review helps them put their genuine experience into words; they choose whether to publish it and select their own star rating on Google.', 'general', 0, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (2, 'Can unhappy customers still leave a Google review?', 'Yes. Every customer can go directly to your Google review page at any time, whatever they answered. Apollo Review never filters out negative feedback.', 'general', 1, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (3, 'Will Apollo Review improve my Google ranking?', 'We do not guarantee any ranking or SEO outcome. Apollo Review makes it easier for real customers to share genuine feedback.', 'general', 2, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (4, 'Which languages are supported?', 'English, Hindi and Gujarati, with more languages planned.', 'general', 3, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (5, 'Are prices inclusive of GST?', 'Yes. All listed prices include applicable GST, and you receive a GST tax invoice for every purchase.', 'pricing', 4, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (6, 'What happens when my subscription expires?', 'AI drafting pauses, but your QR code, questions and data are kept and customers can still go directly to Google. Renew anytime to reactivate the same QR.', 'pricing', 5, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (7, 'How are commissions calculated?', 'Commissions are calculated on the eligible GST-exclusive sale value after discounts, after the customer\'s payment is verified, and are subject to the hold period and refund rules in the Reseller Commission Policy.', 'reseller', 6, '2026-11-30 14:50:44', '2026-11-30 14:50:44');
INSERT INTO `faqs` (`id`, `question`, `answer`, `audience`, `sort_order`, `created_at`, `updated_at`) VALUES (8, 'Is any income guaranteed?', 'No. Earnings depend entirely on your own sales.', 'reseller', 7, '2026-11-30 14:50:44', '2026-11-30 14:50:44');

SET FOREIGN_KEY_CHECKS = 1;
