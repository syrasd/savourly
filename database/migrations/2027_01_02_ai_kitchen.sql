-- Migration: AI Kitchen (Taste Profiles, Saved AI/Customized Recipes, Cooking Sessions)
USE `savourly_db`;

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
