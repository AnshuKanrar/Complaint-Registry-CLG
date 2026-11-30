-- Priority defaults from how long a complaint has sat open (<2 days = low, 2-4 = mid, 5+ = high,
-- computed live in PHP — see dashboard.php), but a warden/caretaker can pin it with an override.
-- NULL = still auto; low/mid/high = warden-set, stays fixed regardless of age.
ALTER TABLE complaints ADD COLUMN priority_override ENUM('low','mid','high') NULL DEFAULT NULL AFTER status;
