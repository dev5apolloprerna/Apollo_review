-- ===== Apollo Review: 30-Nov changes (safe to re-run) =====
-- QR link /<business-slug>/<GUID> + saving the customer's final review text.
-- Business slugs are filled in automatically by the app the first time a QR is shown (avoids words like "login").

-- business_profiles.slug
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'business_profiles' AND COLUMN_NAME = 'slug') = 0,
  'ALTER TABLE `business_profiles` ADD COLUMN `slug` varchar(120) NULL AFTER `name`, ADD UNIQUE KEY `business_profiles_slug_unique` (`slug`)', 'SELECT ''slug already exists''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- review_campaigns.qr_uuid
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'review_campaigns' AND COLUMN_NAME = 'qr_uuid') = 0,
  'ALTER TABLE `review_campaigns` ADD COLUMN `qr_uuid` char(36) NULL AFTER `public_id`, ADD UNIQUE KEY `review_campaigns_qr_uuid_unique` (`qr_uuid`)', 'SELECT ''qr_uuid already exists''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- feedback_sessions.review_text / review_submitted_at / google_redirected_at
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback_sessions' AND COLUMN_NAME = 'review_text') = 0,
  'ALTER TABLE `feedback_sessions` ADD COLUMN `review_text` text NULL AFTER `additional_comments`', 'SELECT ''review_text already exists''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback_sessions' AND COLUMN_NAME = 'review_submitted_at') = 0,
  'ALTER TABLE `feedback_sessions` ADD COLUMN `review_submitted_at` timestamp NULL AFTER `review_text`', 'SELECT ''review_submitted_at already exists''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;
SET @s = IF((SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'feedback_sessions' AND COLUMN_NAME = 'google_redirected_at') = 0,
  'ALTER TABLE `feedback_sessions` ADD COLUMN `google_redirected_at` timestamp NULL AFTER `review_submitted_at`', 'SELECT ''google_redirected_at already exists''');
PREPARE st FROM @s; EXECUTE st; DEALLOCATE PREPARE st;

-- Give every existing QR campaign its permanent GUID
UPDATE `review_campaigns` SET `qr_uuid` = UUID() WHERE `qr_uuid` IS NULL;

-- Record the migration so `php artisan migrate` skips it
INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_11_30_000001_add_pretty_qr_urls_and_review_text', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`
WHERE NOT EXISTS (SELECT 1 FROM `migrations` WHERE `migration` = '2026_11_30_000001_add_pretty_qr_urls_and_review_text');
