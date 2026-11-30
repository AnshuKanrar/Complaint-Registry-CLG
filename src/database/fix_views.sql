-- Replaces the 11 stub views (`SELECT 1 AS col, ...`) with the real queries described in the DB docs.
-- They were never implemented, so anything querying them (including the warden/caretaker check) got
-- back nothing. Safe to re-run: CREATE OR REPLACE.
USE hostel_complaints;

CREATE OR REPLACE VIEW v_students_p1 AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'P1';

CREATE OR REPLACE VIEW v_students_p2 AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'P2';

CREATE OR REPLACE VIEW v_students_n1 AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'N1';

CREATE OR REPLACE VIEW v_students_ms AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'MS';

CREATE OR REPLACE VIEW v_students_h3 AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'H3';

CREATE OR REPLACE VIEW v_students_h4 AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'H4';

CREATE OR REPLACE VIEW v_students_h1 AS
SELECT u.user_id, u.full_name, u.email, u.phone, sp.roll_no, sp.branch, sp.admission_year, sp.room_no
FROM student_profiles sp JOIN users u ON u.user_id = sp.user_id JOIN hostels h ON h.hostel_id = sp.hostel_id
WHERE h.code = 'H1';

CREATE OR REPLACE VIEW v_user_access AS
SELECT u.user_id, u.email, u.full_name, u.is_active, ur.role, ur.hostel_id, h.name AS hostel_name
FROM users u
JOIN user_roles ur ON ur.user_id = u.user_id
LEFT JOIN hostels h ON h.hostel_id = ur.hostel_id;

CREATE OR REPLACE VIEW v_complaint_details AS
SELECT c.complaint_id, c.title, c.description, c.status, c.room_no, c.created_at, c.finished_at,
       h.hostel_id, h.name AS hostel_name, h.code AS hostel_code,
       cat.category_id, cat.name AS category_name, cat.scope,
       u.user_id, u.full_name AS raised_by,
       (SELECT COUNT(*) FROM complaint_supporters s WHERE s.complaint_id = c.complaint_id) AS supporter_count,
       (SELECT COUNT(*) FROM complaint_proofs p WHERE p.complaint_id = c.complaint_id) AS proof_count
FROM complaints c
JOIN hostels h ON h.hostel_id = c.hostel_id
JOIN categories cat ON cat.category_id = c.category_id
JOIN users u ON u.user_id = c.user_id
WHERE c.deleted_at IS NULL;

CREATE OR REPLACE VIEW v_complaint_timeline AS
SELECT u.complaint_id, u.update_id, u.old_status, u.new_status, u.message, u.created_at, usr.full_name AS changed_by_name
FROM complaint_updates u
JOIN users usr ON usr.user_id = u.changed_by;

CREATE OR REPLACE VIEW v_hostel_status_summary AS
SELECT h.hostel_id, h.name AS hostel_name, h.code AS hostel_code,
       SUM(c.status = 'unresolved')  AS unresolved,
       SUM(c.status = 'in_progress') AS in_progress,
       SUM(c.status = 'finished')    AS finished,
       COUNT(c.complaint_id)         AS total
FROM hostels h
LEFT JOIN complaints c ON c.hostel_id = h.hostel_id AND c.deleted_at IS NULL
GROUP BY h.hostel_id, h.name, h.code;
