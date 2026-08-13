-- =====================================================================
-- Nexas Académie — Forced password change support (safe on an existing
-- install)
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_13_admin_security.sql
--
-- Additive and idempotent. Adds users.must_change_password, used to force
-- a fresh password on next login for:
--   - any account still using the old published demo password
--     (detected and flagged automatically by attempt_login() the next
--     time that account logs in — this migration cannot know a plaintext
--     password, only the app can check it via password_verify()),
--   - accounts newly created by the Admin via the Users API (temp
--     password, see api/users.php).
-- A fresh install can just use the current db/schema.sql directly
-- instead — it already includes this column.
-- =====================================================================

USE nexas_academie;
SET NAMES utf8mb4;

ALTER TABLE users
  ADD COLUMN IF NOT EXISTS must_change_password TINYINT(1) NOT NULL DEFAULT 0;
