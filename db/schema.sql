-- =====================================================================
-- Nexas Académie — Full base schema (fresh install)
-- Run with:  mysql -u root -p < db/schema.sql
--
-- Equivalent to: an older base schema + every migration under
-- db/migrations/ already applied (LMS upgrade, security/notifications,
-- contact form, forced password-change support, register/forgot-password
-- rate limiting). A fresh install only ever needs this one file — the
-- migrations exist purely to upgrade an *existing* install created by an
-- older version of this file; they are not re-run against a database
-- created from this script.
--
-- Creates: the nexas_academie database, every table the app reads/
-- writes, the nexas_user MySQL account config.php expects by default,
-- and a small set of demo users/courses/tasks/verifications so the app
-- is immediately usable after import.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS nexas_academie CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexas_academie;
SET NAMES utf8mb4;

-- ---------------------------------------------------------------------
-- MySQL account used by config.php (DB_USER/DB_PASS defaults)
-- ---------------------------------------------------------------------
CREATE USER IF NOT EXISTS 'nexas_user'@'localhost' IDENTIFIED BY 'nexas_pass_2026';
GRANT ALL PRIVILEGES ON nexas_academie.* TO 'nexas_user'@'localhost';
FLUSH PRIVILEGES;

-- =====================================================================
-- 1. Auth / users
-- =====================================================================

-- Single staff role: 'admin' is both platform administrator and the
-- only mentor/instructor. No separate 'mentor' role exists.
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  email_verified TINYINT(1) NOT NULL DEFAULT 0,
  avatar_seed VARCHAR(100) DEFAULT NULL,
  last_active_at DATETIME DEFAULT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  google_id VARCHAR(255) DEFAULT NULL,
  oauth_provider VARCHAR(20) DEFAULT NULL,
  preferred_language ENUM('fr','en','ar') NOT NULL DEFAULT 'fr',
  notify_email TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_google_id (google_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 2. Courses / content
-- =====================================================================

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `category` is kept as a plain string alongside `category_id` on
-- purpose (legacy display column the catalog/search code still reads
-- directly) — both are populated together by api/courses.php.
CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(100) NOT NULL,
  category_id INT DEFAULT NULL,
  description TEXT,
  short_description VARCHAR(400) DEFAULT NULL,
  full_description TEXT,
  slug VARCHAR(220) DEFAULT NULL,
  thumbnail_path VARCHAR(500) DEFAULT NULL,
  level ENUM('debutant','intermediaire','avance','tous') NOT NULL DEFAULT 'tous',
  duration_hours DECIMAL(6,1) DEFAULT NULL,
  language VARCHAR(40) NOT NULL DEFAULT 'Français',
  price DECIMAL(10,2) NOT NULL DEFAULT 0,
  tags VARCHAR(400) DEFAULT NULL,
  objectives TEXT,
  requirements TEXT,
  learn_outcomes TEXT,
  instructor_id INT DEFAULT NULL,
  modules_count INT NOT NULL DEFAULT 0,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_courses_status (status),
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS modules (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT NOT NULL,
  title VARCHAR(200) NOT NULL,
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lesson_videos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  lesson_id INT NOT NULL UNIQUE,
  file_path VARCHAR(500) NOT NULL,
  original_name VARCHAR(255) DEFAULT NULL,
  mime_type VARCHAR(100) DEFAULT NULL,
  file_size BIGINT DEFAULT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Multilingual content overlay tables. Base columns above (courses.title,
-- lessons.content, ...) remain the single source of default-language
-- content — a row here is only needed for a language an Admin has
-- actually translated. Resolution: requested language row -> English
-- row -> base column (see includes/i18n_content.php resolve_translation()).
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

-- =====================================================================
-- 3. Enrollment / progress / tasks / certificates
-- =====================================================================

CREATE TABLE IF NOT EXISTS enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  course_id INT NOT NULL,
  progress_percent INT NOT NULL DEFAULT 0,
  enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_enrollment (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lesson_progress (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  lesson_id INT NOT NULL,
  completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_progress (user_id, lesson_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (lesson_id) REFERENCES lessons(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Assignments a student submits work against (task.php / mentor-review.php).
-- There is currently no admin UI to author tasks — they are seeded
-- directly, and task.php's Task #1 is hardcoded to id=1.
CREATE TABLE IF NOT EXISTS tasks (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  description TEXT,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  task_id INT NOT NULL,
  user_id INT NOT NULL,
  link_or_file VARCHAR(500) DEFAULT NULL,
  message TEXT,
  status ENUM('pending','approved','revision','rejected') NOT NULL DEFAULT 'pending',
  feedback TEXT,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME DEFAULT NULL,
  KEY idx_submissions_status (status),
  FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS certificates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  course_id INT NOT NULL,
  status ENUM('issued','revoked') NOT NULL DEFAULT 'issued',
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_certificate (user_id, course_id),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Admin oversight queue: new-account approvals AND submission-review
-- pointers both land here (see includes/auth.php / task.php / api/verifications.php).
CREATE TABLE IF NOT EXISTS verifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(30) NOT NULL,
  title VARCHAR(200) NOT NULL,
  detail TEXT,
  user_id INT DEFAULT NULL,
  status ENUM('pending','verified','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at DATETIME DEFAULT NULL,
  KEY idx_verifications_status (status),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 4. Messaging / announcements
-- =====================================================================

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  course_id INT DEFAULT NULL,
  title VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  created_by INT DEFAULT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'published',
  published_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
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

-- Public "Contact us" form (contact.php) — open to anyone, logged in or not.
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  user_id INT DEFAULT NULL,
  status ENUM('new','read','replied') NOT NULL DEFAULT 'new',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  KEY idx_contact_messages_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 5. Security / notifications
-- =====================================================================

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts_email (email),
  KEY idx_login_attempts_ip (ip_address),
  KEY idx_login_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Generic rate limiting for register.php / forgot-password.php (same
-- shape as login_attempts, shared across every non-login throttled
-- action via rate_limit_check()/rate_limit_record() in includes/auth.php).
CREATE TABLE IF NOT EXISTS action_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(30) NOT NULL,
  email VARCHAR(190) DEFAULT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_action_attempts_action_email (action, email),
  KEY idx_action_attempts_action_ip (action, ip_address),
  KEY idx_action_attempts_time (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS email_verifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_email_verif_token (token_hash),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS password_resets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_password_reset_token (token_hash),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(40) NOT NULL,
  text VARCHAR(400) NOT NULL,
  link VARCHAR(300) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  read_at DATETIME DEFAULT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  KEY idx_notifications_user (user_id, read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 6. Payments — bank transfer (virement bancaire)
-- =====================================================================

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
  status ENUM('pending','approved','rejected','failed') NOT NULL DEFAULT 'pending',
  admin_feedback TEXT,
  reviewed_by INT DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  provider VARCHAR(20) NOT NULL DEFAULT 'bank_transfer',
  provider_payment_id VARCHAR(191) DEFAULT NULL,
  currency VARCHAR(3) NOT NULL DEFAULT 'MAD',
  idempotency_key VARCHAR(191) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_payments_status (status),
  KEY idx_payments_user (user_id),
  KEY idx_payments_course (course_id),
  UNIQUE KEY uq_payments_provider_ref (provider, provider_payment_id),
  UNIQUE KEY uq_payments_idempotency (idempotency_key),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every provider webhook/callback event, stored for idempotency (never
-- process the same provider event id twice) and audit.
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

-- =====================================================================
-- 7. Quiz engine
-- =====================================================================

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_questions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  quiz_id INT NOT NULL,
  question_text TEXT NOT NULL,
  points INT NOT NULL DEFAULT 1,
  position INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_options (
  id INT AUTO_INCREMENT PRIMARY KEY,
  question_id INT NOT NULL,
  option_text VARCHAR(500) NOT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  position INT NOT NULL DEFAULT 0,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quiz_attempt_answers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  attempt_id INT NOT NULL,
  question_id INT NOT NULL,
  selected_option_id INT DEFAULT NULL,
  is_correct TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (attempt_id) REFERENCES quiz_attempts(id) ON DELETE CASCADE,
  FOREIGN KEY (question_id) REFERENCES quiz_questions(id) ON DELETE CASCADE,
  FOREIGN KEY (selected_option_id) REFERENCES quiz_options(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 8. Community forum
-- =====================================================================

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS community_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_community_replies_post (post_id),
  FOREIGN KEY (post_id) REFERENCES community_posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- 9. Demo seed data
--
-- Passwords below are demo-only placeholders, already hashed with
-- password_hash(..., PASSWORD_DEFAULT) — never plaintext. Change them
-- immediately on any real deployment (see SETUP.md's pre-launch
-- checklist). The plaintext values used to generate these hashes are
-- NOT the same as anything ever committed to this repo's history.
-- =====================================================================

-- must_change_password = 1 on every seeded account: these hashes are
-- committed to the repo, so none of them are safe to leave active on a
-- real deployment — each one is forced through change-password.php the
-- first time it logs in (see includes/auth.php / change-password.php).
INSERT IGNORE INTO users (name, email, password_hash, role, status, email_verified, avatar_seed, must_change_password) VALUES
('Admin Nexas', 'admin@nexasacademie.com', '$2y$12$YZ/rlEAyC1t2nljdSkPgGupSnv.f22TlBd28g0BIirhPHjFju8Zuy', 'admin', 'active', 1, 'admin-nexas', 1),
('Amine El Idrissi', 'amine@example.com', '$2y$12$iH4nBaT18v49Jb3aTW8Ebe4Qr3bzFWRBFqjc401NaT/57GAHR//cy', 'student', 'active', 1, 'amine-el-idrissi', 1),
('Yassine Bennani', 'yassine@example.com', '$2y$12$51cYDijKaxEuQquB1MnGAOvTe4hXB0cgVXos0DnIzC73BUrj7Qfum', 'student', 'active', 1, 'yassine-bennani', 1);

INSERT IGNORE INTO categories (name) VALUES ('Revues systématiques'), ('Data Science');

INSERT IGNORE INTO courses
  (title, category, category_id, description, short_description, full_description,
   level, duration_hours, language, price, tags, objectives, requirements, learn_outcomes,
   instructor_id, modules_count, status)
VALUES (
  'Maîtriser la revue systématique de littérature (PRISMA)',
  'Revues systématiques',
  (SELECT id FROM categories WHERE name = 'Revues systématiques'),
  'Apprenez à mener une revue systématique de la littérature scientifique de bout en bout, selon la méthodologie PRISMA.',
  'De la question de recherche a la publication : la methode PRISMA pas a pas.',
  'Ce cours complet vous accompagne a travers toutes les etapes d''une revue systematique de la litterature : formulation de la question de recherche, recherche documentaire, criblage, extraction des donnees et redaction selon les lignes directrices PRISMA 2020.',
  'intermediaire', 12.5, 'Français', 0,
  'PRISMA,revue systematique,recherche',
  'Formuler une question de recherche selon un cadre reconnu (PICO, PICo, SPIDER). Concevoir une equation de recherche reproductible.',
  'Aucun prerequis technique. Un projet de revue de litterature en cours est recommande.',
  'A l''issue du cours, vous saurez planifier, mener et documenter une revue systematique conforme a PRISMA 2020.',
  (SELECT id FROM users WHERE email = 'admin@nexasacademie.com'),
  1, 'published'
);

UPDATE courses SET slug = 'maitriser-la-revue-systematique-de-litterature-prisma'
  WHERE title = 'Maîtriser la revue systématique de littérature (PRISMA)' AND slug IS NULL;

INSERT IGNORE INTO courses
  (title, category, category_id, description, short_description, full_description,
   level, duration_hours, language, price, tags, objectives, requirements, learn_outcomes,
   instructor_id, modules_count, status)
VALUES (
  'Introduction a la Data Science pour la recherche',
  'Data Science',
  (SELECT id FROM categories WHERE name = 'Data Science'),
  'Les bases de la data science appliquees a l''analyse de donnees de recherche.',
  'Statistiques, visualisation et outils pour vos donnees de recherche.',
  'Une introduction pratique aux outils de data science (statistiques descriptives, visualisation, nettoyage de donnees) utiles pour tout projet de recherche.',
  'debutant', 8.0, 'Français', 0,
  'data science,statistiques',
  'Nettoyer et visualiser un jeu de donnees de recherche.',
  'Aucun prerequis.',
  'Comprendre les bases de l''analyse de donnees appliquee a la recherche.',
  (SELECT id FROM users WHERE email = 'admin@nexasacademie.com'),
  0, 'draft'
);

UPDATE courses SET slug = 'introduction-a-la-data-science-pour-la-recherche'
  WHERE title = 'Introduction a la Data Science pour la recherche' AND slug IS NULL;

INSERT IGNORE INTO modules (course_id, title, position) VALUES
  ((SELECT id FROM courses WHERE title = 'Maîtriser la revue systématique de littérature (PRISMA)'),
   'Module 1 — Fondations de la revue systématique', 1);

INSERT IGNORE INTO lessons (module_id, title, content, duration_minutes, position, status) VALUES
  ((SELECT id FROM modules WHERE title = 'Module 1 — Fondations de la revue systématique'),
   'Définir votre question de recherche',
   'Formulez votre question de recherche a l''aide d''un cadre reconnu (PICO, PICo, SPIDER).',
   25, 1, 'published'),
  ((SELECT id FROM modules WHERE title = 'Module 1 — Fondations de la revue systématique'),
   'Choisir vos bases de données',
   'Identifiez les bases de donnees pertinentes pour votre domaine (PubMed, Scopus, Web of Science).',
   20, 2, 'published');

-- task.php hardcodes TASK_ID = 1, so this row's id must be 1 on a fresh install.
INSERT IGNORE INTO tasks (id, course_id, title, description) VALUES (
  1,
  (SELECT id FROM courses WHERE title = 'Maîtriser la revue systématique de littérature (PRISMA)'),
  'Définir votre question de recherche',
  'Formulez la question de recherche de votre revue systematique a l''aide d''un cadre reconnu (PICO, PICo, SPIDER, etc.), avec la justification du cadre choisi, 3 mots-cles par concept et un paragraphe de contexte.'
);

INSERT IGNORE INTO enrollments (user_id, course_id, progress_percent) VALUES
  ((SELECT id FROM users WHERE email = 'amine@example.com'),
   (SELECT id FROM courses WHERE title = 'Maîtriser la revue systématique de littérature (PRISMA)'), 50),
  ((SELECT id FROM users WHERE email = 'yassine@example.com'),
   (SELECT id FROM courses WHERE title = 'Maîtriser la revue systématique de littérature (PRISMA)'), 0);

INSERT IGNORE INTO lesson_progress (user_id, lesson_id) VALUES
  ((SELECT id FROM users WHERE email = 'amine@example.com'),
   (SELECT id FROM lessons WHERE title = 'Définir votre question de recherche'));

INSERT IGNORE INTO submissions (task_id, user_id, link_or_file, message, status) VALUES (
  1,
  (SELECT id FROM users WHERE email = 'amine@example.com'),
  'https://docs.google.com/document/d/demo-question-recherche',
  'Voici ma premiere ebauche, merci pour vos retours.',
  'pending'
);

INSERT IGNORE INTO verifications (type, title, detail, user_id, status, resolved_at) VALUES
  ('submission', 'Définir votre question de recherche',
   'Nouvelle soumission de Amine El Idrissi a reviser.',
   (SELECT id FROM users WHERE email = 'amine@example.com'), 'pending', NULL),
  ('account', 'Nouveau compte étudiant',
   'Verification d''e-mail pour Yassine Bennani (yassine@example.com).',
   (SELECT id FROM users WHERE email = 'yassine@example.com'), 'verified', NOW());

-- Empty row so the Admin's "Paiements" settings form always has
-- something to load/update — real bank details are entered via the UI,
-- never hardcoded here or in any frontend file.
INSERT IGNORE INTO payment_settings (id) VALUES (1);

-- Done. mysql -u root -p < db/schema.sql now produces a database the
-- app can run against immediately: log in as admin@nexasacademie.com
-- or either demo student (see SETUP.md's pre-launch checklist — change
-- these demo passwords before any real deployment).
