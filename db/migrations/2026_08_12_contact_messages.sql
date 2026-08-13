-- =====================================================================
-- Nexas Académie — Public contact form migration (safe on an existing
-- install)
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_12_contact_messages.sql
--
-- Additive and idempotent: adds the table backing the public "Contact
-- us" form (contact.php), which now accepts submissions from anyone,
-- logged in or not. A fresh install can just use the current
-- db/schema.sql directly instead — it already includes this table.
-- =====================================================================

USE nexas_academie;
SET NAMES utf8mb4;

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
) ENGINE=InnoDB;
