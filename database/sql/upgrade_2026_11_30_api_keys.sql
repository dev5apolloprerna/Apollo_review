-- Apollo Review upgrade: REST API keys (Business → Account → API Access). Safe to run more than once.
-- Use only if you cannot run `php artisan migrate`.

CREATE TABLE IF NOT EXISTS `business_api_keys` (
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
  UNIQUE KEY `business_api_keys_token_hash_unique` (`token_hash`),
  KEY `business_api_keys_business_account_id_foreign` (`business_account_id`),
  KEY `business_api_keys_created_by_foreign` (`created_by`),
  CONSTRAINT `business_api_keys_business_account_id_foreign` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `business_api_keys_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_30_000001_create_business_api_keys_table', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000001_create_business_api_keys_table');
