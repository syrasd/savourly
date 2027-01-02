-- =====================================================================
-- Savourly — Pakistani Recipe Generator Database Schema
-- Engine: MySQL / MariaDB (InnoDB, utf8mb4_unicode_ci for Urdu & English)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `savourly_db`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `savourly_db`;

-- 1. Users (normal members + 3 seeded admins; role checked server-side)
CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(190) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `plan` ENUM('free', 'premium') NOT NULL DEFAULT 'free',
  `status` ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
  `preferred_lang` ENUM('en', 'ur') NOT NULL DEFAULT 'en',
  `bio` VARCHAR(300) DEFAULT '',
  `phone` VARCHAR(30) DEFAULT '',
  `plan_expires_at` DATETIME NULL,
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_users_role` (`role`),
  INDEX `idx_users_plan` (`plan`),
  INDEX `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Recipes (synced from https://pakistani.recipes/api/recipes.json + video URLs)
CREATE TABLE IF NOT EXISTS `recipes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(190) NOT NULL UNIQUE,
  `title` VARCHAR(220) NOT NULL,
  `dish_slug` VARCHAR(120) DEFAULT '',
  `dish_name` VARCHAR(120) DEFAULT '',
  `region_slug` VARCHAR(100) DEFAULT '',
  `region_name` VARCHAR(160) DEFAULT '',
  `category` VARCHAR(60) NOT NULL DEFAULT 'main-course',
  `description` TEXT,
  `prep_time` INT UNSIGNED DEFAULT 0,
  `cook_time` INT UNSIGNED DEFAULT 0,
  `servings` INT UNSIGNED DEFAULT 4,
  `difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
  `ingredient_count` INT UNSIGNED DEFAULT 0,
  `image_url` VARCHAR(500) DEFAULT '',
  `source_url` VARCHAR(500) DEFAULT '',
  `video_url` VARCHAR(500) DEFAULT '',
  `steps_json` LONGTEXT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `published_at` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_recipes_category` (`category`),
  INDEX `idx_recipes_region` (`region_slug`),
  INDEX `idx_recipes_difficulty` (`difficulty`),
  INDEX `idx_recipes_featured` (`is_featured`),
  FULLTEXT KEY `ft_recipes_search` (`title`, `dish_name`, `description`, `region_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Normalized Recipe Ingredients (one row per ingredient for SQL smart search)
CREATE TABLE IF NOT EXISTS `recipe_ingredients` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `recipe_id` INT UNSIGNED NOT NULL,
  `ingredient_name` VARCHAR(150) NOT NULL,
  `quantity` VARCHAR(80) DEFAULT '',
  CONSTRAINT `fk_ing_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes`(`id`) ON DELETE CASCADE,
  INDEX `idx_ingredient_name` (`ingredient_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. User Favourites
CREATE TABLE IF NOT EXISTS `favourites` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `recipe_slug` VARCHAR(190) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_user_recipe` (`user_id`, `recipe_slug`),
  CONSTRAINT `fk_fav_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Payments & Premium Upgrade Orders
CREATE TABLE IF NOT EXISTS `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_ref` VARCHAR(40) NOT NULL UNIQUE,
  `user_id` INT UNSIGNED NULL,
  `payer_name` VARCHAR(120) NOT NULL,
  `payer_email` VARCHAR(190) NOT NULL,
  `payer_phone` VARCHAR(40) DEFAULT '',
  `billing_cycle` ENUM('monthly', 'yearly') NOT NULL DEFAULT 'monthly',
  `amount_pkr` DECIMAL(10,2) NOT NULL,
  `payment_method` ENUM('whatsapp', 'jazzcash', 'easypaisa', 'card', 'bank_transfer', 'raast') NOT NULL DEFAULT 'whatsapp',
  `transaction_id` VARCHAR(100) DEFAULT '',
  `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
  `notes` VARCHAR(300) DEFAULT '',
  `reviewed_by` INT UNSIGNED NULL,
  `reviewed_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX `idx_payments_status` (`status`),
  INDEX `idx_payments_method` (`payment_method`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. AI Chatbot Interaction Logs (for admin monitoring & training review)
CREATE TABLE IF NOT EXISTS `chatbot_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `session_key` VARCHAR(64) DEFAULT '',
  `language` ENUM('en', 'ur') NOT NULL DEFAULT 'en',
  `user_message` TEXT NOT NULL,
  `bot_reply` TEXT NOT NULL,
  `intent` VARCHAR(60) DEFAULT 'general',
  `source_engine` ENUM('local_rag', 'external_ai') NOT NULL DEFAULT 'local_rag',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_chat_intent` (`intent`),
  INDEX `idx_chat_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Contact Messages
CREATE TABLE IF NOT EXISTS `contact_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_name` VARCHAR(120) NOT NULL,
  `sender_email` VARCHAR(190) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('unread', 'read', 'resolved') NOT NULL DEFAULT 'unread',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_contact_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Brute-force Login Rate Limiting
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(190) DEFAULT '',
  `ip_address` VARCHAR(45) NOT NULL,
  `attempted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_attempts_ip_time` (`ip_address`, `attempted_at`),
  INDEX `idx_attempts_email_time` (`email`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Site Settings (editable from Admin Dashboard)
CREATE TABLE IF NOT EXISTS `site_settings` (
  `setting_key` VARCHAR(80) PRIMARY KEY,
  `setting_value` TEXT,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
  ('site_name', 'Savourly'),
  ('premium_price_monthly', '499'),
  ('premium_price_yearly', '4499'),
  ('recipes_api_url', 'https://pakistani.recipes/api/recipes.json'),
  ('default_language', 'en'),
  ('maintenance_mode', '0'),
  ('ai_assistant_enabled', '1'),
  ('featured_recipe_slug', 'karachi-biryani');

-- 10. AI Kitchen: User Taste Profiles
CREATE TABLE IF NOT EXISTS `user_taste_profiles` (
  `user_id` INT UNSIGNED PRIMARY KEY,
  `spice_level` ENUM('mild', 'medium', 'spicy') NOT NULL DEFAULT 'medium',
  `dietary_prefs` VARCHAR(255) DEFAULT '',
  `favourite_cuisines` VARCHAR(255) DEFAULT 'Pakistani',
  `favourite_ingredients` VARCHAR(300) DEFAULT '',
  `disliked_ingredients` VARCHAR(300) DEFAULT '',
  `allergies` VARCHAR(255) DEFAULT '',
  `preferred_cook_time` INT UNSIGNED DEFAULT 45,
  `preferred_difficulty` ENUM('easy', 'medium', 'hard') DEFAULT 'medium',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_taste_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. AI Kitchen: Saved Customized & AI-Generated Recipes
CREATE TABLE IF NOT EXISTS `ai_saved_recipes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `source_type` ENUM('customized', 'ai_generated') NOT NULL DEFAULT 'ai_generated',
  `base_recipe_slug` VARCHAR(190) DEFAULT '',
  `title` VARCHAR(220) NOT NULL,
  `servings` INT UNSIGNED DEFAULT 4,
  `content_text` LONGTEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_aisaved_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX `idx_aisaved_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. AI Kitchen: Shared Cooking Mode & Voice Sessions
CREATE TABLE IF NOT EXISTS `ai_cooking_sessions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NULL,
  `session_key` VARCHAR(64) NOT NULL,
  `recipe_slug` VARCHAR(190) NOT NULL,
  `current_step` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_steps` INT UNSIGNED NOT NULL DEFAULT 1,
  `servings` INT UNSIGNED NOT NULL DEFAULT 4,
  `status` ENUM('awaiting_confirm', 'active', 'paused', 'completed') NOT NULL DEFAULT 'awaiting_confirm',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uq_cook_sess` (`session_key`),
  INDEX `idx_cook_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Database-backed Sessions (for Vercel serverless multi-instance persistence)
CREATE TABLE IF NOT EXISTS `sessions` (
  `id` VARCHAR(128) PRIMARY KEY,
  `data` MEDIUMTEXT NOT NULL,
  `last_activity` INT UNSIGNED NOT NULL,
  INDEX `idx_sessions_activity` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
