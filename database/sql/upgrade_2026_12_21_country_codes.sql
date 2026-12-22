-- Apollo Review, 21 December 2026: country code for mobile numbers (signup, settings, reseller "Add customer", WhatsApp).
-- Same result as: php artisan migrate --force (migration 2026_12_21_000001_add_country_code_to_mobile_numbers). Use ONE of the two.
-- How to run: back up the database, open it in phpMyAdmin, then Import this file. Safe to run again. Nothing is deleted.
-- Existing users and WhatsApp clients get country code 91 (India), so they keep working exactly as before.

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'country_code') = 0, 'ALTER TABLE `users` ADD COLUMN `country_code` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''91'' AFTER `mobile`', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_clients' AND COLUMN_NAME = 'country_code') = 0, 'ALTER TABLE `whatsapp_clients` ADD COLUMN `country_code` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT ''91'' AFTER `name`', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
ALTER TABLE `whatsapp_clients` MODIFY `mobile` varchar(15) COLLATE utf8mb4_unicode_ci NOT NULL;
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_clients' AND INDEX_NAME = 'wa_clients_account_cc_mobile_unique') = 0, 'ALTER TABLE `whatsapp_clients` ADD UNIQUE KEY `wa_clients_account_cc_mobile_unique` (`business_account_id`, `country_code`, `mobile`)', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
-- The old unique key (business, mobile) has one of two names depending on how the table was created.
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_clients' AND INDEX_NAME = 'wa_clients_account_mobile_unique') > 0, 'ALTER TABLE `whatsapp_clients` DROP INDEX `wa_clients_account_mobile_unique`', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'whatsapp_clients' AND INDEX_NAME = 'whatsapp_clients_business_account_id_mobile_unique') > 0, 'ALTER TABLE `whatsapp_clients` DROP INDEX `whatsapp_clients_business_account_id_mobile_unique`', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT s.* FROM (SELECT '2026_12_21_000001_add_country_code_to_mobile_numbers' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) x WHERE x.`migration` = '2026_12_21_000001_add_country_code_to_mobile_numbers');
