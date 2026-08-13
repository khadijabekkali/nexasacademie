-- =====================================================================
-- Nexas Académie — Rate limiting for register/forgot-password (safe on
-- an existing install)
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_13_rate_limiting.sql
--
-- Additive and idempotent: adds one table used by rate_limit_check()/
-- rate_limit_record() in includes/auth.php to throttle register.php and
-- forgot-password.php, the same way login_attempts already throttles
-- login.php. A fresh install can just use the current db/schema.sql
-- directly instead — it already includes this table.
-- =====================================================================

USE nexas_academie;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS action_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  action VARCHAR(30) NOT NULL,
  email VARCHAR(190) DEFAULT NULL,
  ip_address VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_action_attempts_action_email (action, email),
  KEY idx_action_attempts_action_ip (action, ip_address),
  KEY idx_action_attempts_time (attempted_at)
) ENGINE=InnoDB;
