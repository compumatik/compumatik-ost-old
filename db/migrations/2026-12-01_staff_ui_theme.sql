-- 2026-12-01: per-staff choice of interface look (Classic / Modern). Run once.
SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';
ALTER TABLE ost_staff ADD COLUMN ui_theme VARCHAR(16) NOT NULL DEFAULT 'classic';
