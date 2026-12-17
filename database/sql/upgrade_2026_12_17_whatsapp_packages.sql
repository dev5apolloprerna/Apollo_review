-- WhatsApp message packages, purchase ownership and reseller Terms & Conditions (17 Dec 2026)
-- Same result as: php artisan migrate --force. Use ONE of the two.
--
-- How to run: back up the database, open it in phpMyAdmin, then Import this file (or paste it in the SQL tab).
-- Works on MySQL 5.7+, MySQL 8 and MariaDB. Safe to run again: existing tables, columns and rows are skipped.
-- Needs the earlier updates first, including upgrade_2026_12_16_whatsapp.sql.
-- If phpMyAdmin stops inside PART 2 (foreign keys), everything the app needs is already in place.

-- ---------------------------------------------------------------- PART 1: tables, columns and data

CREATE TABLE IF NOT EXISTS `whatsapp_packages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `description` text,
  `messages` int unsigned NOT NULL,
  `price` bigint unsigned NOT NULL,
  `validity_days` int unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `reseller_eligible` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `wa_packages_active_index` (`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_package_purchases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `whatsapp_package_id` bigint unsigned NOT NULL,
  `order_id` bigint unsigned NOT NULL,
  `order_item_id` bigint unsigned NOT NULL,
  `payment_id` bigint unsigned DEFAULT NULL,
  `purchaser_type` varchar(10) NOT NULL,
  `purchaser_id` bigint unsigned NOT NULL,
  `reseller_id` bigint unsigned DEFAULT NULL,
  `package_name` varchar(120) NOT NULL,
  `messages_total` int unsigned NOT NULL,
  `messages_used` int unsigned NOT NULL DEFAULT '0',
  `messages_reserved` int unsigned NOT NULL DEFAULT '0',
  `amount_paid` bigint unsigned NOT NULL DEFAULT '0',
  `status` varchar(10) NOT NULL DEFAULT 'active',
  `starts_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wa_purchases_order_item_unique` (`order_item_id`),
  KEY `wa_purchases_account_index` (`business_account_id`,`status`,`expires_at`),
  KEY `wa_purchases_purchaser_index` (`purchaser_type`,`purchaser_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `whatsapp_credit_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `business_account_id` bigint unsigned NOT NULL,
  `whatsapp_package_purchase_id` bigint unsigned NOT NULL,
  `whatsapp_message_id` bigint unsigned DEFAULT NULL,
  `type` varchar(10) NOT NULL,
  `credits` int NOT NULL,
  `balance_after` int unsigned NOT NULL,
  `dedupe_key` varchar(60) NOT NULL,
  `note` varchar(190) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `wa_credit_tx_dedupe_unique` (`dedupe_key`),
  KEY `wa_credit_tx_account_index` (`business_account_id`,`id`),
  KEY `wa_credit_tx_message_index` (`whatsapp_message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- New columns (each one is added only if it is missing)
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'whatsapp_package_purchase_id') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `whatsapp_package_purchase_id` bigint unsigned NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'credit_status') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `credit_status` varchar(10) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'purchaser_id') = 0, 'ALTER TABLE `orders` ADD COLUMN `purchaser_id` bigint unsigned NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'term_starts_at') = 0, 'ALTER TABLE `order_items` ADD COLUMN `term_starts_at` timestamp NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'order_items' AND COLUMN_NAME = 'term_ends_at') = 0, 'ALTER TABLE `order_items` ADD COLUMN `term_ends_at` timestamp NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reseller_users' AND COLUMN_NAME = 'terms_accepted_at') = 0, 'ALTER TABLE `reseller_users` ADD COLUMN `terms_accepted_at` timestamp NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reseller_users' AND COLUMN_NAME = 'terms_accepted_ip') = 0, 'ALTER TABLE `reseller_users` ADD COLUMN `terms_accepted_ip` varchar(45) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'reseller_users' AND COLUMN_NAME = 'terms_accepted_user_agent') = 0, 'ALTER TABLE `reseller_users` ADD COLUMN `terms_accepted_user_agent` varchar(500) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- Existing orders: who bought them
UPDATE `orders` SET `purchaser_id` = `reseller_id` WHERE `purchaser_id` IS NULL AND `purchaser_type` = 'reseller';
UPDATE `orders` SET `purchaser_id` = `business_account_id` WHERE `purchaser_id` IS NULL AND `purchaser_type` = 'customer';

-- Resellers who already accepted the terms on their first login are not asked again
UPDATE `reseller_users` u
JOIN (SELECT `user_id`, MIN(`id`) AS `id` FROM `policy_acceptances` WHERE `user_type` = 'reseller' GROUP BY `user_id`) f ON f.`user_id` = u.`id`
JOIN `policy_acceptances` a ON a.`id` = f.`id`
SET u.`terms_accepted_at` = a.`accepted_at`, u.`terms_accepted_ip` = a.`ip`, u.`terms_accepted_user_agent` = a.`user_agent`
WHERE u.`terms_accepted_at` IS NULL;

-- Sample packages: switched off and without a price. Set a price in Admin, then activate.
INSERT INTO `whatsapp_packages` (`name`, `description`, `messages`, `price`, `validity_days`, `is_active`, `reseller_eligible`, `sort_order`, `created_at`, `updated_at`)
SELECT s.* FROM (
  SELECT 'Starter' AS n, NULL AS d, 1000 AS m, 0 AS p, 365 AS v, 0 AS a, 1 AS r, 1 AS o, NOW() AS c, NOW() AS u
  UNION ALL SELECT 'Growth', NULL, 2500, 0, 365, 0, 1, 2, NOW(), NOW()
  UNION ALL SELECT 'Professional', NULL, 5000, 0, 365, 0, 1, 3, NOW(), NOW()
  UNION ALL SELECT 'Enterprise', NULL, 10000, 0, 365, 0, 1, 4, NOW(), NOW()
) s WHERE NOT EXISTS (SELECT 1 FROM (SELECT `id` FROM `whatsapp_packages` LIMIT 1) x);

INSERT INTO `tax_categories` (`code`, `name`, `hsn_sac`, `gst_rate`, `is_inclusive`, `effective_from`, `is_active`, `created_at`, `updated_at`)
SELECT s.* FROM (SELECT 'whatsapp_messages' AS a, 'WhatsApp message package (SAC to be confirmed by CA)' AS b, '998314' AS c, 18.00 AS d, 1 AS e, '2026-04-01' AS f, 1 AS g, NOW() AS h, NOW() AS i) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `code` FROM `tax_categories`) x WHERE x.`code` = 'whatsapp_messages');

INSERT INTO `notification_templates` (`key`, `audience`, `subject`, `body`, `channels`, `is_active`, `created_at`, `updated_at`)
SELECT s.* FROM (SELECT 'whatsapp_package_purchased' AS a, 'customer' AS b, 'Your WhatsApp message package is active' AS c,
  CONCAT('Hi {{name}},', CHAR(10), CHAR(10), 'We received your payment of {{amount}} for order {{order}}. Your WhatsApp messages are ready to use.') AS d, '["mail","database"]' AS e, 1 AS f, NOW() AS g, NOW() AS h) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `key` FROM `notification_templates`) x WHERE x.`key` = 'whatsapp_package_purchased');

-- The old fixed monthly limit is replaced by packages
DELETE FROM `settings` WHERE `key` = 'whatsapp.monthly_limit';

INSERT INTO `migrations` (`migration`, `batch`)
SELECT s.* FROM (SELECT '2026_12_17_000001_whatsapp_packages_and_purchase_ownership' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) x WHERE x.`migration` = '2026_12_17_000001_whatsapp_packages_and_purchase_ownership');

-- ---------------------------------------------------------------- PART 2: foreign keys

SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_purchases_account_fk') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD CONSTRAINT `wa_purchases_account_fk` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_purchases_package_fk') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD CONSTRAINT `wa_purchases_package_fk` FOREIGN KEY (`whatsapp_package_id`) REFERENCES `whatsapp_packages` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_purchases_order_fk') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD CONSTRAINT `wa_purchases_order_fk` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_purchases_item_fk') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD CONSTRAINT `wa_purchases_item_fk` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_purchases_payment_fk') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD CONSTRAINT `wa_purchases_payment_fk` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_purchases_reseller_fk') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD CONSTRAINT `wa_purchases_reseller_fk` FOREIGN KEY (`reseller_id`) REFERENCES `resellers` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_credit_tx_account_fk') = 0, 'ALTER TABLE `whatsapp_credit_transactions` ADD CONSTRAINT `wa_credit_tx_account_fk` FOREIGN KEY (`business_account_id`) REFERENCES `business_accounts` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_credit_tx_purchase_fk') = 0, 'ALTER TABLE `whatsapp_credit_transactions` ADD CONSTRAINT `wa_credit_tx_purchase_fk` FOREIGN KEY (`whatsapp_package_purchase_id`) REFERENCES `whatsapp_package_purchases` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND CONSTRAINT_NAME = 'wa_messages_purchase_fk') = 0, 'ALTER TABLE `whatsapp_messages` ADD CONSTRAINT `wa_messages_purchase_fk` FOREIGN KEY (`whatsapp_package_purchase_id`) REFERENCES `whatsapp_package_purchases` (`id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
