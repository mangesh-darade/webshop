-- Migration: Add ElintOm Image Settings columns to webshop_settings table
-- Run this SQL on your database to enable the UI-based image configuration

ALTER TABLE `sma_webshop_settings` 
ADD COLUMN `elintom_image_domain` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Full URL where ElintOm is deployed (e.g., https://admin.yourdomain.com)' AFTER `biller_id`,
ADD COLUMN `elintom_base_url` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Base URL if ElintOm is in subfolder (e.g., https://yourdomain.com/ElintOm)' AFTER `elintom_image_domain`,
ADD COLUMN `elintom_image_path` VARCHAR(255) NULL DEFAULT 'assets/mdata' COMMENT 'Path to images folder relative to ElintOm root' AFTER `elintom_base_url`;

-- Verify the columns were added
-- SELECT elintom_image_domain, elintom_base_url, elintom_image_path FROM sma_webshop_settings WHERE id = 1;
