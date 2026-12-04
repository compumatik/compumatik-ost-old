-- 2026-12-04: To Do tab (Modern look, scp/todo.php).
-- One row per technician (private list, staff_id = the tech) + one shared row (staff_id = 0)
-- that every tech can edit. `version` goes up on every save (stops silent overwrites).
CREATE TABLE IF NOT EXISTS ost_cm_todo (
  staff_id   INT UNSIGNED NOT NULL PRIMARY KEY,
  body       MEDIUMTEXT NOT NULL,
  version    INT UNSIGNED NOT NULL DEFAULT 0,
  updated    DATETIME NULL,
  updated_by INT UNSIGNED NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
