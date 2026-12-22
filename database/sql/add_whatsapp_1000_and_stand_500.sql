-- Apollo Review: add 2 products (21 Dec 2026, v2: WhatsApp package without expiry). phpMyAdmin -> your database -> SQL tab (or Import). Safe to run twice.
-- Prices are stored in paise: Rs 500 = 50000.

-- 1) WhatsApp message package: 1000 messages for Rs 500, NO EXPIRY (validity_days = 0 means the messages never expire).
--    Needs the 21 Dec v10 files (they understand validity 0). If you already ran the earlier version of this file
--    (365 days), running this one switches the package to no expiry; messages bought before keep their old expiry.
INSERT INTO `whatsapp_packages` (`name`, `description`, `messages`, `price`, `validity_days`, `is_active`, `reseller_eligible`, `sort_order`, `created_at`, `updated_at`)
SELECT '1000 Messages', '1000 WhatsApp review-link messages, no expiry', 1000, 50000, 0, 1, 1,
       (SELECT COALESCE(MAX(`sort_order`), 0) + 1 FROM `whatsapp_packages` w), NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `whatsapp_packages` WHERE `name` = '1000 Messages');

UPDATE `whatsapp_packages`
SET `messages` = 1000, `price` = 50000, `validity_days` = 0, `description` = '1000 WhatsApp review-link messages, no expiry', `is_active` = 1, `updated_at` = NOW()
WHERE `name` = '1000 Messages';

-- 2) Acrylic stand product for Rs 500.
--    The website, the business portal and the reseller portal show ONE stand (the first available product),
--    so the new Rs 500 stand is added (copying the description, specifications, costs and GST category of the
--    current stand) and the old stand is switched off. Old orders keep their product. Nothing is deleted.
INSERT INTO `physical_products` (`name`, `slug`, `description`, `images`, `specifications`, `regular_price`, `offer_price`, `manufacturing_cost`, `packaging_cost`,
    `handling_cost`, `tax_category_code`, `shipping_charge`, `min_quantity`, `max_quantity`, `is_available`, `design_template`, `reseller_eligible`, `dispatch_estimate`, `created_at`, `updated_at`)
SELECT 'Acrylic QR Stand', 'acrylic-qr-stand', p.`description`, p.`images`, p.`specifications`, 50000, NULL, p.`manufacturing_cost`, p.`packaging_cost`,
    p.`handling_cost`, p.`tax_category_code`, p.`shipping_charge`, p.`min_quantity`, p.`max_quantity`, 1, p.`design_template`, 1, p.`dispatch_estimate`, NOW(), NOW()
FROM `physical_products` p
WHERE p.`id` = (SELECT MIN(`id`) FROM `physical_products` WHERE `slug` <> 'acrylic-qr-stand')
  AND NOT EXISTS (SELECT 1 FROM `physical_products` WHERE `slug` = 'acrylic-qr-stand');

UPDATE `physical_products` SET `is_available` = 0, `updated_at` = NOW()
WHERE `slug` <> 'acrylic-qr-stand' AND EXISTS (SELECT 1 FROM (SELECT `id` FROM `physical_products` WHERE `slug` = 'acrylic-qr-stand') n);

-- Check:
SELECT `id`, `name`, `messages`, `price` / 100 AS price_rs, IF(`validity_days` = 0, 'no expiry', CONCAT(`validity_days`, ' days')) AS validity, `is_active` FROM `whatsapp_packages` ORDER BY `sort_order`;
SELECT `id`, `name`, `slug`, `regular_price` / 100 AS price_rs, `is_available` FROM `physical_products`;
