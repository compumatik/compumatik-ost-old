-- 2026-12-04: time clock (Modern look): techs punch in / out under the DA menu.
-- One row per shift; punch_out NULL = still clocked in. Times are DB time (NOW()).
CREATE TABLE IF NOT EXISTS ost_cm_punch (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  staff_id  INT UNSIGNED NOT NULL,
  punch_in  DATETIME NOT NULL,
  punch_out DATETIME NULL,
  KEY staff_in (staff_id, punch_in),
  KEY open_shift (staff_id, punch_out)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
