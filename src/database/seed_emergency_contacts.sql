-- Emergency contacts: campus-wide (hostel_id NULL) + one warden/caretaker per hostel.
-- Replaces the hardcoded list in emergency.html; emergency.php fetches this at runtime.

INSERT INTO emergency_contacts (hostel_id, label, phone, verified_on) VALUES
(NULL, 'Campus Ambulance / Medical Emergency', '+91 98765 43200', CURDATE()),
(NULL, 'Campus Security Control Room',         '+91 98765 43201', CURDATE());

INSERT INTO emergency_contacts (hostel_id, label, phone, verified_on)
SELECT hostel_id, 'Warden',        CONCAT('+91 98765 432', LPAD(hostel_id * 2, 2, '0')),     CURDATE() FROM hostels
UNION ALL
SELECT hostel_id, 'Day Caretaker', CONCAT('+91 98765 432', LPAD(hostel_id * 2 + 1, 2, '0')), CURDATE() FROM hostels;

