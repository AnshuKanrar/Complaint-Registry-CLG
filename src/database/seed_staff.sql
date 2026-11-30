-- Wardens and caretakers. Default password for every account below: student123 (change via Settings).
USE hostel_complaints;

INSERT INTO users (email, password_hash, full_name) VALUES
  -- wardens
  ('gowthaman.s@example.com',      '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Dr. Gowthaman S'),
  ('sachin.kumar@example.com',     '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Dr. Sachin Kumar'),
  ('akshay.pandey@example.com',    '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Dr. Akshay Pandey'),
  ('ponappa.k@example.com',        '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Dr. Ponappa K.'),
  ('pushpa.raikwal@example.com',   '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Dr. Pushpa Raikwal'),
  -- caretakers
  ('shyam.saini@example.com',      '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Shyam Saini'),
  ('dina.nath.singh@example.com',  '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Dina Nath Singh'),
  ('jayprakash.rinayat@example.com','$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Jayprakash Rinayat'),
  ('manoj.tiwari@example.com',     '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Manoj Tiwari'),
  ('ashwini.garg@example.com',     '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Ashwini Garg'),
  ('ramnivas.mishra@example.com',  '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Ramnivas Mishra'),
  ('avinash.sharma@example.com',   '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Avinash Sharma'),
  ('neha.jaitly@example.com',      '$2y$10$wcdsZXjpK.hmv.pwWy7zW.EBHAHjOH4vgaAp4PNMrBIl06p7Bli5a', 'Neha Jaitly');

INSERT INTO user_roles (user_id, role, hostel_id)
SELECT u.user_id, r.role_name, h.hostel_id
FROM (
  SELECT 'gowthaman.s@example.com'       AS email, 'warden'    AS role_name, 'H1' AS code
  UNION ALL SELECT 'sachin.kumar@example.com',        'warden',    'H3'
  UNION ALL SELECT 'akshay.pandey@example.com',       'warden',    'H4'
  UNION ALL SELECT 'akshay.pandey@example.com',       'warden',    'P1'
  UNION ALL SELECT 'akshay.pandey@example.com',       'warden',    'P2'
  UNION ALL SELECT 'ponappa.k@example.com',           'warden',    'N1'
  UNION ALL SELECT 'pushpa.raikwal@example.com',      'warden',    'MS'
  UNION ALL SELECT 'shyam.saini@example.com',         'caretaker', 'H1'
  UNION ALL SELECT 'dina.nath.singh@example.com',     'caretaker', 'H1'
  UNION ALL SELECT 'jayprakash.rinayat@example.com',  'caretaker', 'H3'
  UNION ALL SELECT 'manoj.tiwari@example.com',        'caretaker', 'H3'
  UNION ALL SELECT 'ashwini.garg@example.com',        'caretaker', 'H4'
  UNION ALL SELECT 'ramnivas.mishra@example.com',     'caretaker', 'H4'
  UNION ALL SELECT 'avinash.sharma@example.com',      'caretaker', 'P1'
  UNION ALL SELECT 'avinash.sharma@example.com',      'caretaker', 'P2'
  UNION ALL SELECT 'neha.jaitly@example.com',         'caretaker', 'MS'
) r
JOIN users u   ON u.email = r.email
JOIN hostels h ON h.code  = r.code;
