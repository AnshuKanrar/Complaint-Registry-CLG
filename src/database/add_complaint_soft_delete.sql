-- "Delete" on a complaint now hides it instead of removing it, so the record survives as proof.
-- NULL = visible everywhere; a timestamp = hidden from the dashboard feed and My Issues.
ALTER TABLE complaints ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL AFTER finished_at;
