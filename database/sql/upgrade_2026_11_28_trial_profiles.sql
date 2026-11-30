-- Apollo Review upgrade: 7-day free trial + multiple business profiles (each with its own plan).
-- Run once in phpMyAdmin on the apollo_review database, then clear the cache (last line).

UPDATE `settings` SET `value` = '7', `updated_at` = NOW() WHERE `key` = 'trial.days';

INSERT INTO `settings` (`key`, `group`, `value`, `type`, `label`, `is_restricted`, `created_at`, `updated_at`)
SELECT 'profiles.max_per_account', 'Free trial', '20', 'int', 'Maximum business profiles per account (each profile needs its own paid plan after the trial)', 0, NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `key` = 'profiles.max_per_account');

-- Accounts whose QR is already live count as "setup done" (they go straight to the dashboard).
UPDATE `business_accounts` ba SET ba.onboarded_at = NOW()
WHERE ba.onboarded_at IS NULL AND EXISTS (SELECT 1 FROM `review_campaigns` rc WHERE rc.business_account_id = ba.id AND rc.status = 'active');

-- Clear cached settings (same as `php artisan cache:clear` when CACHE_STORE=database).
DELETE FROM `cache` WHERE `key` LIKE '%apollo.settings%';
