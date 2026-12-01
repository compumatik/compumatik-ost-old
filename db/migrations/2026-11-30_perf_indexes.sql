-- 2026-11-30: indexes for hot queries found while profiling the staff pages.
-- Run once per database (CREATE/DROP INDEX are not idempotent).
SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'; -- legacy zero dates in these tables

-- Time-tracking strip on ticket list / ticket view: staff_id + day range (was a full scan, ~250ms per page).
CREATE INDEX staff_timein ON ost_timelog (staff_id, timein);
-- Contract-hours box on ticket view and date-range reports/invoicing filter time logs by date.
CREATE INDEX timein ON ost_timelog (timein);
ALTER TABLE ost_timelog DROP INDEX ticket_id, ADD INDEX ticket_id (ticket_id, timein);

-- Ticket list: every list sorts by date with ticket_id as tie-breaker. Explicit ticket_id lets
-- MySQL read the index backwards instead of sorting 74k rows (~300ms -> a few ms).
ALTER TABLE ost_ticket
  DROP INDEX created, ADD INDEX created (created, ticket_id),
  DROP INDEX status,  ADD INDEX status (status, created, ticket_id),
  ADD INDEX status_closed_created (status, closed, created, ticket_id),
  -- Ticket view counts the requester's other tickets by email (was a full scan, ~350ms).
  ADD INDEX email (email);

-- Clients admin page / contact lookups by company (374 full scans per page load).
CREATE INDEX client_id ON ost_contacts (client_id);

ANALYZE TABLE ost_ticket, ost_timelog, ost_contacts;
