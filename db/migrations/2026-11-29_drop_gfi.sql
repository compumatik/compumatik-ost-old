-- Remove GFI / systemmonitor.us data (integration removed; never to be used again).
-- Apply to the ost_old database, and again to the final production copy at cutover.
-- Before (2026-11-29): 1 client with gfi_id, 119 tickets + 216 time logs with gfi_device, 1 ost_gfi row.
-- old tables use zero-date defaults; strict mode refuses to rebuild them
SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION';

-- (idempotent-ish: run each statement; ost_clients.gfi_id may already be gone)
ALTER TABLE ost_clients DROP COLUMN gfi_id;
ALTER TABLE ost_ticket  DROP COLUMN gfi_device;
ALTER TABLE ost_timelog DROP COLUMN gfi_device;
DROP TABLE IF EXISTS ost_gfi;
