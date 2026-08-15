-- =====================================================================
-- Nexas Académie — Phase 3: multilingual content + payment-provider
-- abstraction (safe on an existing install)
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_13_phase3_i18n_payments.sql
--
-- Additive and idempotent. Base tables (courses.title, lessons.content,
-- etc.) remain the single source of "default language" content —
-- translations are an optional overlay, never a duplicated copy of the
-- whole table. Never touches existing student/course/payment data.
-- A fresh install can just use the current db/schema.sql directly
-- instead — it already includes everything below.
-- =====================================================================

USE nexas_academie;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Multilingual content overlay tables
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS course_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  title VARCHAR(200) DEFAULT NULL,
  short_description VARCHAR(400) DEFAULT NULL,
  full_description TEXT,
  objectives TEXT,
  requirements TEXT,
  learn_outcomes TEXT,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_course_translations (course_id, language_code),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS module_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  module_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  title VARCHAR(200) DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_module_translations (module_id, language_code),
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lesson_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lesson_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  title VARCHAR(200) DEFAULT NULL,
  content TEXT,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_lesson_translations (lesson_id, language_code),
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  title VARCHAR(200) DEFAULT NULL,
  description TEXT,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_quiz_translations (quiz_id, language_code),
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_question_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  question_text TEXT,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_quiz_question_translations (question_id, language_code),
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_option_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  option_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  option_text VARCHAR(500) DEFAULT NULL,
  UNIQUE KEY uq_quiz_option_translations (option_id, language_code),
  FOREIGN KEY (option_id) REFERENCES quiz_options(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcement_translations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  announcement_id INT NOT NULL,
  language_code ENUM('en','fr','ar') NOT NULL,
  title VARCHAR(200) DEFAULT NULL,
  body TEXT,
  UNIQUE KEY uq_announcement_translations (announcement_id, language_code),
  FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Payment-provider abstraction — bank transfer stays the default;
--    these columns let the same `payments` table also carry Stripe/
--    PayPal transactions without a parallel table.
-- ---------------------------------------------------------------------
ALTER TABLE payments
  ADD COLUMN IF NOT EXISTS provider VARCHAR(20) NOT NULL DEFAULT 'bank_transfer',
  ADD COLUMN IF NOT EXISTS provider_payment_id VARCHAR(191) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS currency VARCHAR(3) NOT NULL DEFAULT 'MAD',
  ADD COLUMN IF NOT EXISTS idempotency_key VARCHAR(191) DEFAULT NULL,
  MODIFY COLUMN status ENUM('pending','approved','rejected','failed') NOT NULL DEFAULT 'pending';

SET @uq1 := (SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND INDEX_NAME = 'uq_payments_provider_ref');
SET @sql1 := IF(@uq1 = 0, 'ALTER TABLE payments ADD UNIQUE KEY uq_payments_provider_ref (provider, provider_payment_id)', 'SELECT 1');
PREPARE stmt1 FROM @sql1; EXECUTE stmt1; DEALLOCATE PREPARE stmt1;

SET @uq2 := (SELECT COUNT(*) FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND INDEX_NAME = 'uq_payments_idempotency');
SET @sql2 := IF(@uq2 = 0, 'ALTER TABLE payments ADD UNIQUE KEY uq_payments_idempotency (idempotency_key)', 'SELECT 1');
PREPARE stmt2 FROM @sql2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

-- Every provider webhook/callback event, stored for idempotency
-- (never process the same provider event id twice) and audit.
CREATE TABLE IF NOT EXISTS payment_events (
  id INT AUTO_INCREMENT PRIMARY KEY,
  provider VARCHAR(20) NOT NULL,
  event_id VARCHAR(191) NOT NULL,
  payment_id INT DEFAULT NULL,
  event_type VARCHAR(60) DEFAULT NULL,
  raw_payload TEXT,
  processed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_events (provider, event_id),
  FOREIGN KEY (payment_id) REFERENCES payments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Done. Existing bank-transfer payments (provider defaults to
-- 'bank_transfer') and all course/lesson/quiz/announcement content are
-- untouched — translations are purely additive overlays.
