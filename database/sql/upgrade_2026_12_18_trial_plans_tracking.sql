-- Apollo Review updates of 18 December 2026
--   WhatsApp messages in plans and the free trial, billing contact person, WhatsApp review tracking (GUID).
-- Same result as: php artisan migrate --force (migration 2026_12_18_000001). Use ONE of the two.
--
-- How to run: back up the database, open it in phpMyAdmin, then Import this file (or paste it in the SQL tab).
-- Works on MySQL 5.7+, MySQL 8 and MariaDB. Safe to run again: existing columns and indexes are skipped.
-- Needs the earlier updates first, including upgrade_2026_12_17_whatsapp_packages.sql.
-- Nothing is deleted. Existing customers, business profiles, packages and messages keep working.

-- 1. Plans: WhatsApp messages included (Admin → Catalogue → Subscription plans)
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subscription_plans' AND COLUMN_NAME = 'whatsapp_messages') = 0, 'ALTER TABLE `subscription_plans` ADD COLUMN `whatsapp_messages` int unsigned NOT NULL DEFAULT 0', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 2. Message balances: free trial and plan messages use the same table as packages.
--    grant_key is unique, so a payment callback or activation that runs twice never adds credits twice.
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_package_purchases' AND COLUMN_NAME = 'source') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD COLUMN `source` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''package''', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_package_purchases' AND COLUMN_NAME = 'grant_key') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD COLUMN `grant_key` varchar(60) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_package_purchases' AND COLUMN_NAME = 'subscription_id') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD COLUMN `subscription_id` bigint unsigned NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_package_purchases' AND INDEX_NAME = 'wa_purchases_grant_key_unique') = 0, 'ALTER TABLE `whatsapp_package_purchases` ADD UNIQUE KEY `wa_purchases_grant_key_unique` (`grant_key`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
-- A free trial balance has no package and no order (the foreign keys stay; empty values are allowed).
ALTER TABLE `whatsapp_package_purchases`
  MODIFY `whatsapp_package_id` bigint unsigned NULL DEFAULT NULL,
  MODIFY `order_id` bigint unsigned NULL DEFAULT NULL,
  MODIFY `order_item_id` bigint unsigned NULL DEFAULT NULL;

-- 3. Billing details: contact person (shown on invoices)
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'billing_profiles' AND COLUMN_NAME = 'contact_name') = 0, 'ALTER TABLE `billing_profiles` ADD COLUMN `contact_name` varchar(120) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

-- 4. WhatsApp review tracking: one unique GUID per WhatsApp message, and its review status
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'review_guid') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `review_guid` char(36) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'review_status') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `review_status` varchar(10) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'review_opened_at') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `review_opened_at` timestamp NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'review_submitted_at') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `review_submitted_at` timestamp NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND COLUMN_NAME = 'feedback_session_id') = 0, 'ALTER TABLE `whatsapp_messages` ADD COLUMN `feedback_session_id` bigint unsigned NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
-- Messages sent before this update get their own GUID; AI review links start as "pending".
UPDATE `whatsapp_messages` SET `review_guid` = LOWER(UUID()) WHERE `review_guid` IS NULL;
UPDATE `whatsapp_messages` SET `review_status` = 'pending' WHERE `review_status` IS NULL AND `review_type` = 'ai';
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND INDEX_NAME = 'wa_messages_review_guid_unique') = 0, 'ALTER TABLE `whatsapp_messages` ADD UNIQUE KEY `wa_messages_review_guid_unique` (`review_guid`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_messages' AND INDEX_NAME = 'wa_messages_feedback_session_index') = 0, 'ALTER TABLE `whatsapp_messages` ADD KEY `wa_messages_feedback_session_index` (`feedback_session_id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback_sessions' AND COLUMN_NAME = 'whatsapp_message_id') = 0, 'ALTER TABLE `feedback_sessions` ADD COLUMN `whatsapp_message_id` bigint unsigned NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback_sessions' AND INDEX_NAME = 'feedback_sessions_wa_message_index') = 0, 'ALTER TABLE `feedback_sessions` ADD KEY `feedback_sessions_wa_message_index` (`whatsapp_message_id`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT s.* FROM (SELECT '2026_12_18_000001_trial_plan_whatsapp_credits_billing_and_review_tracking' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) x WHERE x.`migration` = '2026_12_18_000001_trial_plan_whatsapp_credits_billing_and_review_tracking');
