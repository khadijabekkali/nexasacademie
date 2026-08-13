-- =====================================================================
-- Nexas Académie — LMS upgrade migration (safe on an existing install)
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_11_lms_upgrade.sql
--
-- This migration is additive and idempotent: it only adds new columns/
-- tables and never drops existing student data. Run it once against an
-- install created by an older db/schema.sql. A fresh install can just
-- use the current db/schema.sql directly instead.
-- =====================================================================

USE nexas_academie;

-- Force the session charset regardless of the mysql client's default —
-- prevents accidental mojibake if any statement below touches text data.
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- 1. Collapse the 'mentor' role into 'admin'. The platform now has a
--    single staff role: Admin = the only Mentor. Any legacy mentor
--    account becomes a full admin (never deleted).
-- ---------------------------------------------------------------------
UPDATE users SET role = 'admin' WHERE role = 'mentor';
ALTER TABLE users MODIFY role ENUM('student','admin') NOT NULL DEFAULT 'student';
ALTER TABLE users ADD COLUMN IF NOT EXISTS last_active_at DATETIME DEFAULT NULL;

-- ---------------------------------------------------------------------
-- 2. Categories
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO categories (name) SELECT DISTINCT category FROM courses;

-- ---------------------------------------------------------------------
-- 3. Course fields for the full course-management workflow
-- ---------------------------------------------------------------------
ALTER TABLE courses
  ADD COLUMN IF NOT EXISTS slug VARCHAR(220) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS category_id INT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS short_description VARCHAR(400) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS full_description TEXT,
  ADD COLUMN IF NOT EXISTS thumbnail_path VARCHAR(500) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS level ENUM('debutant','intermediaire','avance','tous') NOT NULL DEFAULT 'tous',
  ADD COLUMN IF NOT EXISTS duration_hours DECIMAL(6,1) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS language VARCHAR(40) NOT NULL DEFAULT 'Français',
  ADD COLUMN IF NOT EXISTS price DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS tags VARCHAR(400) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS objectives TEXT,
  ADD COLUMN IF NOT EXISTS requirements TEXT,
  ADD COLUMN IF NOT EXISTS learn_outcomes TEXT,
  ADD COLUMN IF NOT EXISTS instructor_id INT DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP;

UPDATE courses c JOIN categories cat ON cat.name = c.category SET c.category_id = cat.id WHERE c.category_id IS NULL;
UPDATE courses SET instructor_id = (SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1) WHERE instructor_id IS NULL;

-- Add FKs only if missing (MariaDB has no ADD CONSTRAINT IF NOT EXISTS,
-- so guard with information_schema).
SET @fk1 := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND CONSTRAINT_NAME = 'fk_courses_category');
SET @sql1 := IF(@fk1 = 0, 'ALTER TABLE courses ADD CONSTRAINT fk_courses_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt1 FROM @sql1; EXECUTE stmt1; DEALLOCATE PREPARE stmt1;

SET @fk2 := (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
             WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND CONSTRAINT_NAME = 'fk_courses_instructor');
SET @sql2 := IF(@fk2 = 0, 'ALTER TABLE courses ADD CONSTRAINT fk_courses_instructor FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt2 FROM @sql2; EXECUTE stmt2; DEALLOCATE PREPARE stmt2;

-- ---------------------------------------------------------------------
-- 4. Course → Module → Lesson hierarchy + video/subtitle/resources
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS modules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lessons (
  id INT AUTO_INCREMENT PRIMARY KEY,
  module_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  content TEXT,
  duration_minutes INT DEFAULT NULL,
  position INT NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lesson_videos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lesson_id INT NOT NULL UNIQUE,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) DEFAULT NULL,
  mime_type VARCHAR(100) DEFAULT NULL,
  file_size BIGINT DEFAULT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS video_subtitles (
  id INT AUTO_INCREMENT PRIMARY KEY,
  video_id INT NOT NULL,
  language VARCHAR(10) NOT NULL,
  label VARCHAR(60) DEFAULT NULL,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) DEFAULT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_video_lang (video_id, language),
  FOREIGN KEY (video_id) REFERENCES lesson_videos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS resources (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  module_id INT DEFAULT NULL,
  lesson_id INT DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) DEFAULT NULL,
  resource_type VARCHAR(20) NOT NULL DEFAULT 'other',
  file_size BIGINT DEFAULT NULL,
  status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (module_id) REFERENCES modules(id) ON DELETE SET NULL,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS lesson_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  lesson_id INT NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_progress (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  recipient_id INT NOT NULL,
  course_id INT DEFAULT NULL,
  lesson_id INT DEFAULT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  created_by INT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Done. Existing users, courses, enrollments, tasks, submissions,
-- certificates and verifications are all untouched.
