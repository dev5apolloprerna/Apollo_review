-- Only if "php artisan migrate" cannot be used: run once in phpMyAdmin on the app's database. Safe to repeat.
CREATE TABLE IF NOT EXISTS `whatsapp_clients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `name` varchar(60) NOT NULL,
  `mobile` varchar(10) NOT NULL,
  `consent_at` timestamp NULL DEFAULT NULL,
  `opted_out_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wa_clients_account_mobile_unique` (`business_account_id`,`mobile`),
  KEY `wa_clients_mobile_index` (`mobile`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `whatsapp_client_id` bigint unsigned NOT NULL,
  `business_profile_id` bigint unsigned NOT NULL,
  `review_campaign_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `token` varchar(16) NOT NULL,
  `review_type` varchar(10) NOT NULL,
  `status` varchar(12) NOT NULL DEFAULT 'queued',
  `wa_message_id` varchar(191) DEFAULT NULL,
  `error_code` varchar(20) DEFAULT NULL,
  `error` varchar(500) DEFAULT NULL,
  `opened_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wa_messages_token_unique` (`token`),
  KEY `wa_messages_wa_id_index` (`wa_message_id`),
  KEY `wa_messages_client_index` (`whatsapp_client_id`),
  KEY `wa_messages_profile_index` (`business_profile_id`),
  KEY `wa_messages_account_created_index` (`business_account_id`,`created_at`)
) DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
