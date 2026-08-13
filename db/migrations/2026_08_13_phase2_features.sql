-- =====================================================================
-- Nexas Académie — Phase 2 features (safe on an existing install)
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_13_phase2_features.sql
--
-- Additive and idempotent: adds Google OAuth linkage, bank-transfer
-- payments, the quiz engine, the community forum, student settings
-- columns, and announcement publish state. Never touches existing
-- student/course/enrollment data. A fresh install can just use the
-- current db/schema.sql directly instead — it already includes
-- everything below.
-- =====================================================================

USE nexas_academie;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Users: Google OAuth linkage + settings (language, notifications)
-- ---------------------------------------------------------------------
ALTER TABLE users
  ADD COLUMN IF NOT EXISTS google_id VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS oauth_provider VARCHAR(20) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS preferred_language ENUM('fr','en','ar') NOT NULL DEFAULT 'fr',
  ADD COLUMN IF NOT EXISTS notify_email TINYINT(1) NOT NULL DEFAULT 1;

SET @uq := (SELECT COUNT(*) FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND INDEX_NAME = 'uq_users_google_id');
SET @sql := IF(@uq = 0, 'ALTER TABLE users ADD UNIQUE KEY uq_users_google_id (google_id)', 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ---------------------------------------------------------------------
-- 2. Payments — bank transfer (virement bancaire)
-- ---------------------------------------------------------------------

-- Single-row admin-configured bank/payment instructions. Never rendered
-- from a hardcoded frontend value — always read from this table.
CREATE TABLE IF NOT EXISTS payment_settings (
  id TINYINT PRIMARY KEY DEFAULT 1,
  bank_name VARCHAR(150) DEFAULT NULL,
  account_holder VARCHAR(150) DEFAULT NULL,
  iban VARCHAR(60) DEFAULT NULL,
  account_number VARCHAR(60) DEFAULT NULL,
  instructions TEXT,
  reference_note VARCHAR(300) DEFAULT NULL,
  contact_email VARCHAR(190) DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT chk_payment_settings_singleton CHECK (id = 1)
) ENGINE=InnoDB;
INSERT IGNORE INTO payment_settings (id) VALUES (1);

CREATE TABLE IF NOT EXISTS payments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  course_id INT NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  reference VARCHAR(120) DEFAULT NULL,
  transfer_date DATE DEFAULT NULL,
  note TEXT,
  proof_file_path VARCHAR(500) DEFAULT NULL,
  proof_original_name VARCHAR(255) DEFAULT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_feedback TEXT,
  reviewed_by INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_payments_status (status),
  KEY idx_payments_user (user_id),
  KEY idx_payments_course (course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. Quiz engine
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS quizzes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  module_id INT DEFAULT NULL,
  lesson_id INT DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  passing_score INT NOT NULL DEFAULT 70,
  max_attempts INT NOT NULL DEFAULT 3,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_quizzes_course (course_id),
  KEY idx_quizzes_lesson (lesson_id),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  question_text TEXT NOT NULL,
  points INT NOT NULL DEFAULT 1,
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_options (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  option_text VARCHAR(500) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  position INT NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  user_id INT NOT NULL,
  attempt_number INT NOT NULL,
  score_percent INT DEFAULT NULL,
  passed TINYINT(1) DEFAULT NULL,
  started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  submitted_at DATETIME DEFAULT NULL,
  KEY idx_quiz_attempts_quiz_user (quiz_id, user_id),
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS quiz_attempt_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  selected_option_id INT DEFAULT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
  FOREIGN KEY (selected_option_id) REFERENCES quiz_options(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. Community forum
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS community_posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT DEFAULT NULL,
  user_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  is_pinned TINYINT(1) NOT NULL DEFAULT 0,
  is_locked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_community_posts_course (course_id),
  KEY idx_community_posts_pinned (is_pinned, created_at),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS community_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_community_replies_post (post_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. Announcements: publish state
-- ---------------------------------------------------------------------
ALTER TABLE announcements
  ADD COLUMN IF NOT EXISTS status ENUM('draft','published') NOT NULL DEFAULT 'published',
  ADD COLUMN IF NOT EXISTS published_at DATETIME DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;
UPDATE announcements SET published_at = created_at WHERE status = 'published' AND published_at IS NULL;

-- Done. Existing users, courses, enrollments, tasks, submissions,
-- certificates, verifications, messages and prior announcements are
-- all untouched.
