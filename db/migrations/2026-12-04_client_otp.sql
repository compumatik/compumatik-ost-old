-- 2026-12-04: client portal login by 6-digit email code (include/class.clientotp.php).
-- code_hash = HMAC-SHA256(email|code, SECRET_SALT); valid=0 rows are requests for emails
-- that may not log in (kept only so rate limits treat every email the same). Purged after 2 days.
CREATE TABLE IF NOT EXISTS ost_cm_client_otp (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email     VARCHAR(190) NOT NULL,
  code_hash CHAR(64) NOT NULL DEFAULT '',
  created   DATETIME NOT NULL,
  expires   DATETIME NOT NULL,
  attempts  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  used      TINYINT(1) NOT NULL DEFAULT 0,
  valid     TINYINT(1) NOT NULL DEFAULT 0,
  ip        VARCHAR(45) NOT NULL DEFAULT '',
  KEY email_id (email, id),
  KEY ip_created (ip, created)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
