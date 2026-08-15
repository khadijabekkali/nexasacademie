-- =====================================================================
-- Nexas Académie — Remove the community forum feature
-- Run with:  mysql -u root -p nexas_academie < db/migrations/2026_08_15_remove_community.sql
--
-- The community forum (community.php, community_posts/community_replies)
-- has been removed from the application. Safe to run on any install,
-- whether or not 2026_08_13_phase2_features.sql (which created these
-- tables) was ever applied — DROP TABLE IF EXISTS is a no-op if they
-- don't exist. Drops community_replies first (it has a foreign key
-- onto community_posts). Every other table/column this migration set
-- introduced (Google OAuth linkage, bank-transfer payments, the quiz
-- engine, student settings columns) is untouched. A fresh install just
-- needs the current db/schema.sql — it no longer includes these tables.
-- =====================================================================

USE nexas_academie;

DROP TABLE IF EXISTS community_replies;
DROP TABLE IF EXISTS community_posts;
