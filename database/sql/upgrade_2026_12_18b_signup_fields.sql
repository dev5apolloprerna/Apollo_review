-- Apollo Review, 18 December 2026 (second part): optional City, State, Country and GST number on the signup page.
-- Same result as: php artisan migrate --force (migration 2026_12_18_000002_add_signup_location_and_gst_to_business_accounts). Use ONE of the two.
-- How to run: back up the database, open it in phpMyAdmin, then Import this file. Safe to run again.
-- Run it after upgrade_2026_12_18_trial_plans_tracking.sql. Nothing is deleted.

SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'business_accounts' AND COLUMN_NAME = 'city') = 0, 'ALTER TABLE `business_accounts` ADD COLUMN `city` varchar(100) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'business_accounts' AND COLUMN_NAME = 'state') = 0, 'ALTER TABLE `business_accounts` ADD COLUMN `state` varchar(100) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'business_accounts' AND COLUMN_NAME = 'country') = 0, 'ALTER TABLE `business_accounts` ADD COLUMN `country` varchar(80) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;
SET @q = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'business_accounts' AND COLUMN_NAME = 'gstin') = 0, 'ALTER TABLE `business_accounts` ADD COLUMN `gstin` varchar(15) COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL', 'DO 0'); PREPARE s FROM @q; EXECUTE s; DEALLOCATE PREPARE s;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT s.* FROM (SELECT '2026_12_18_000002_add_signup_location_and_gst_to_business_accounts' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) x WHERE x.`migration` = '2026_12_18_000002_add_signup_location_and_gst_to_business_accounts');
