-- 2026-12-02: tables for the Modern-look features (presence banner, snooze, timer,
-- saved views, @mentions, onsite board, Claude AI summary, feature settings).
-- New tables only; existing tables are not changed. Safe to run more than once.
SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';

-- Feature settings (SLA targets, auto-close, email signature, Claude AI) as name/value.
CREATE TABLE IF NOT EXISTS ost_cm_setting (
  name    VARCHAR(64)  NOT NULL PRIMARY KEY,
  value   MEDIUMTEXT   NOT NULL,
  updated DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Who has a ticket open right now (heartbeat every ~15 s from the Modern ticket page).
CREATE TABLE IF NOT EXISTS ost_cm_presence (
  ticket_id INT UNSIGNED NOT NULL,
  staff_id  INT UNSIGNED NOT NULL,
  mode      ENUM('viewing','replying') NOT NULL DEFAULT 'viewing',
  since     DATETIME NOT NULL,
  last_seen DATETIME NOT NULL,
  PRIMARY KEY (ticket_id, staff_id),
  KEY last_seen (last_seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Snoozed tickets: hidden from the Modern queues until `until` (or until the customer writes).
CREATE TABLE IF NOT EXISTS ost_cm_snooze (
  ticket_id INT UNSIGNED NOT NULL PRIMARY KEY,
  until     DATETIME NOT NULL,
  staff_id  INT UNSIGNED NOT NULL,
  created   DATETIME NOT NULL,
  KEY until (until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Running work timers (one per tech per ticket).
CREATE TABLE IF NOT EXISTS ost_cm_timer (
  staff_id  INT UNSIGNED NOT NULL,
  ticket_id INT UNSIGNED NOT NULL,
  started   DATETIME NOT NULL,
  PRIMARY KEY (staff_id, ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Saved ticket-list views per tech (name + query string of the list).
CREATE TABLE IF NOT EXISTS ost_cm_view (
  view_id  INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  staff_id INT UNSIGNED NOT NULL,
  name     VARCHAR(40)  NOT NULL,
  query    VARCHAR(1000) NOT NULL,
  sort     INT NOT NULL DEFAULT 0,
  created  DATETIME NOT NULL,
  KEY staff_id (staff_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- @mentions in internal notes.
CREATE TABLE IF NOT EXISTS ost_cm_mention (
  mention_id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ticket_id  INT UNSIGNED NOT NULL,
  from_staff INT UNSIGNED NOT NULL,
  to_staff   INT UNSIGNED NOT NULL,
  excerpt    VARCHAR(255) NOT NULL DEFAULT '',
  created    DATETIME NOT NULL,
  seen       DATETIME NULL,
  KEY to_staff (to_staff, seen)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Onsite visits planned on the schedule board.
CREATE TABLE IF NOT EXISTS ost_cm_onsite (
  ticket_id  INT UNSIGNED NOT NULL PRIMARY KEY,
  visit_date DATETIME NOT NULL,
  staff_id   INT UNSIGNED NOT NULL DEFAULT 0,
  note       VARCHAR(255) NOT NULL DEFAULT '',
  updated    DATETIME NOT NULL,
  KEY visit_date (visit_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Claude AI summary per ticket (latest one).
CREATE TABLE IF NOT EXISTS ost_cm_ai (
  ticket_id         INT UNSIGNED NOT NULL PRIMARY KEY,
  summary           MEDIUMTEXT NOT NULL,
  suggested_subject VARCHAR(256) NOT NULL DEFAULT '',
  model             VARCHAR(64)  NOT NULL DEFAULT '',
  staff_id          INT UNSIGNED NOT NULL,
  created           DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
