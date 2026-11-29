-- 2026-11-29: repair text corrupted by the old db_query() bug.
-- db_query() ran str_ireplace("SELECT","SELECT DISTINCT") on every query, so saved
-- text like "selected" became "SELECT DISTINCTed" (2013-2026, ~800 tickets/replies,
-- ~24k mail headers). Code fixed in include/mysql.php (db_add_distinct).
-- Originals are kept in zz_bak_select_distinct (drop it once checked).
-- MySQL 8 only (REGEXP_REPLACE, ICU). Re-run on the prod copy at cutover.
-- ost_syslog is NOT touched: it holds real SQL from error logs.

SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';

CREATE TABLE IF NOT EXISTS zz_bak_select_distinct (
  tbl VARCHAR(64) NOT NULL, pk INT NOT NULL, col VARCHAR(64) NOT NULL,
  val LONGTEXT, saved DATETIME NOT NULL,
  PRIMARY KEY (tbl, pk, col)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- ost_kb_premade.answer
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_kb_premade', `premade_id`, 'answer', `answer`, NOW() FROM `ost_kb_premade` WHERE CAST(`answer` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_kb_premade` SET `answer` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`answer`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`answer` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_rss.content
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_rss', `id`, 'content', `content`, NOW() FROM `ost_rss` WHERE CAST(`content` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_rss` SET `content` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`content`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`content` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_rss.extra
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_rss', `id`, 'extra', `extra`, NOW() FROM `ost_rss` WHERE CAST(`extra` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_rss` SET `extra` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`extra`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`extra` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_rss.subject
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_rss', `id`, 'subject', `subject`, NOW() FROM `ost_rss` WHERE CAST(`subject` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_rss` SET `subject` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`subject`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`subject` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_ticket.subject
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_ticket', `ticket_id`, 'subject', `subject`, NOW() FROM `ost_ticket` WHERE CAST(`subject` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_ticket` SET `subject` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`subject`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`subject` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_ticket_attachment.file_name
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_ticket_attachment', `attach_id`, 'file_name', `file_name`, NOW() FROM `ost_ticket_attachment` WHERE CAST(`file_name` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_ticket_attachment` SET `file_name` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`file_name`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`file_name` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_ticket_message.message
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_ticket_message', `msg_id`, 'message', `message`, NOW() FROM `ost_ticket_message` WHERE CAST(`message` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_ticket_message` SET `message` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`message`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`message` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_ticket_message.headers
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_ticket_message', `msg_id`, 'headers', `headers`, NOW() FROM `ost_ticket_message` WHERE CAST(`headers` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_ticket_message` SET `headers` = REGEXP_REPLACE(REGEXP_REPLACE(`headers`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`headers` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_ticket_note.note
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_ticket_note', `note_id`, 'note', `note`, NOW() FROM `ost_ticket_note` WHERE CAST(`note` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_ticket_note` SET `note` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`note`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`note` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_ticket_response.response
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_ticket_response', `response_id`, 'response', `response`, NOW() FROM `ost_ticket_response` WHERE CAST(`response` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_ticket_response` SET `response` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`response`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`response` AS BINARY) LIKE '%SELECT DISTINCT%';

-- ost_timelog.description
INSERT IGNORE INTO zz_bak_select_distinct (tbl,pk,col,val,saved)
  SELECT 'ost_timelog', `id`, 'description', `description`, NOW() FROM `ost_timelog` WHERE CAST(`description` AS BINARY) LIKE '%SELECT DISTINCT%';
UPDATE `ost_timelog` SET `description` = REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(REGEXP_REPLACE(`description`,'SELECT DISTINCT( DISTINCT)+','SELECT DISTINCT',1,0,'c'),'SELECT DISTINCT(?=[A-Z])','SELECT',1,0,'c'),'SELECT DISTINCT(?= [^\\n<]{0,200}\\bFROM\\b)','SELECT',1,0,'c'),'([a-z])SELECT DISTINCT','$1Select',1,0,'c'),'(^|[.!?:]\\s+|>\\s*|\\n\\s*)SELECT DISTINCT','$1Select',1,0,'c'),'SELECT DISTINCT','select',1,0,'c') WHERE CAST(`description` AS BINARY) LIKE '%SELECT DISTINCT%';


-- Undo (if ever needed):
-- UPDATE <tbl> t JOIN zz_bak_select_distinct b ON b.tbl='<tbl>' AND b.pk=t.<pk> AND b.col='<col>' SET t.<col>=b.val;
