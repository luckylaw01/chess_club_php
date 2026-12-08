-- Migration 006: Change default membership_status to 'active'
-- Run this once against your live database.
-- After applying, all newly created users will default to membership_status = 'active'.

ALTER TABLE `users`
  MODIFY COLUMN `membership_status` ENUM('active','inactive','expired') NOT NULL DEFAULT 'active';
