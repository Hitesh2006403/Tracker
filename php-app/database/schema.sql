-- =====================================================================
-- Choose Yourself — MySQL / MariaDB Schema (XAMPP & phpMyAdmin Ready)
-- Database: choose_yourself
-- Tables start completely EMPTY (no demo/seed data).
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `choose_yourself`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `choose_yourself`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- 1. Users table (replaces Supabase auth.users)
CREATE TABLE IF NOT EXISTS `users` (
  `id` CHAR(36) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `reset_token_hash` CHAR(64) DEFAULT NULL,
  `reset_expires_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_reset_token` (`reset_token_hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Profiles table
CREATE TABLE IF NOT EXISTS `profiles` (
  `id` CHAR(36) NOT NULL,
  `timezone` VARCHAR(64) NOT NULL DEFAULT 'UTC',
  `theme` ENUM('light', 'dark', 'system') NOT NULL DEFAULT 'system',
  `reduced_motion` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_profiles_user`
    FOREIGN KEY (`id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Activities table
CREATE TABLE IF NOT EXISTS `activities` (
  `id` CHAR(36) NOT NULL,
  `user_id` CHAR(36) NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `category` VARCHAR(80) DEFAULT NULL,
  `icon` VARCHAR(64) DEFAULT NULL,
  `color` VARCHAR(32) DEFAULT NULL,
  `schedule_type` ENUM('daily', 'selected_days', 'once') NOT NULL,
  `scheduled_days` JSON DEFAULT NULL,
  `target_type` ENUM('none', 'duration', 'quantity') NOT NULL DEFAULT 'none',
  `target_value` DECIMAL(12, 3) DEFAULT NULL,
  `target_unit` VARCHAR(32) DEFAULT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE DEFAULT NULL,
  `archived_at` DATETIME DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activities_user` (`user_id`),
  KEY `idx_activities_user_active` (`user_id`, `deleted_at`, `archived_at`),
  CONSTRAINT `fk_activities_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Activity Schedule Versions table (preserves history when schedule changes)
CREATE TABLE IF NOT EXISTS `activity_schedule_versions` (
  `id` CHAR(36) NOT NULL,
  `activity_id` CHAR(36) NOT NULL,
  `schedule_type` ENUM('daily', 'selected_days', 'once') NOT NULL,
  `scheduled_days` JSON DEFAULT NULL,
  `valid_from` DATE NOT NULL,
  `valid_to` DATE DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_sched_activity_from` (`activity_id`, `valid_from`),
  CONSTRAINT `fk_sched_activity`
    FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Activity Completions table (UNIQUE per activity + date for idempotency)
CREATE TABLE IF NOT EXISTS `activity_completions` (
  `id` CHAR(36) NOT NULL,
  `activity_id` CHAR(36) NOT NULL,
  `completion_date` DATE NOT NULL,
  `completed_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `actual_value` DECIMAL(12, 3) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_activity_completion_date` (`activity_id`, `completion_date`),
  KEY `idx_completions_activity_date` (`activity_id`, `completion_date`),
  KEY `idx_completions_completed_at` (`completed_at`),
  CONSTRAINT `fk_completions_activity`
    FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Activity Events table (Audit Log)
CREATE TABLE IF NOT EXISTS `activity_events` (
  `id` CHAR(36) NOT NULL,
  `activity_id` CHAR(36) DEFAULT NULL,
  `user_id` CHAR(36) NOT NULL,
  `event_type` ENUM('created', 'completed', 'undone', 'edited', 'archived', 'restored', 'deleted') NOT NULL,
  `event_date` DATE DEFAULT NULL,
  `metadata` JSON DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_activity_created` (`activity_id`, `created_at`),
  KEY `idx_events_user_created` (`user_id`, `created_at`),
  CONSTRAINT `fk_events_activity`
    FOREIGN KEY (`activity_id`) REFERENCES `activities` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_events_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
