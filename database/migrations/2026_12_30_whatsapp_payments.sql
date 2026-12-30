-- Migration: Add 'whatsapp' to payments.payment_method ENUM and set as default
USE `savourly_db`;

ALTER TABLE `payments`
  MODIFY COLUMN `payment_method` ENUM('whatsapp', 'jazzcash', 'easypaisa', 'card', 'bank_transfer', 'raast')
  NOT NULL DEFAULT 'whatsapp';
