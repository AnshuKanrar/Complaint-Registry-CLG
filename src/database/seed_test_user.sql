-- Dev-only test student. Login: test@test.com / test123
USE hostel_complaints;
INSERT INTO users (email, password_hash, full_name, phone) VALUES ('test@test.com', '$2y$10$fCZCdYszo4k1Ecz3RUpNL.syhlWiT9up4Nv5oNR.ekaP30MFNL.ty', 'Test Student', '9876543210');
SET @u = LAST_INSERT_ID();
INSERT INTO student_profiles (user_id, roll_no, branch, admission_year, hostel_id, room_no) VALUES (@u, '25BCS001', 'Computer Science', 2025, 1, '312');
INSERT INTO user_roles (user_id, role, hostel_id) VALUES (@u, 'student', 1);

-- Dev-only sample data so the dashboard has something to show (all of it is read from these tables).
INSERT IGNORE INTO categories (category_id, name, scope) VALUES
 (1,'Water / Plumbing','room'),(2,'Electrical','room'),(3,'Internet / Wi-Fi','global'),
 (4,'Mess / Food','global'),(5,'Cleanliness','global'),(6,'Noise','global');
INSERT IGNORE INTO hostel_categories (hostel_id, category_id)
 SELECT h.hostel_id, c.category_id FROM hostels h CROSS JOIN categories c;

INSERT INTO users (email, password_hash, full_name, phone)
 SELECT 'riya@test.com', password_hash, 'Riya Sharma', '9000000001' FROM users WHERE email='test@test.com';
SET @r = LAST_INSERT_ID();
SET @u = (SELECT user_id FROM users WHERE email='test@test.com');
INSERT INTO student_profiles (user_id, roll_no, branch, admission_year, hostel_id, room_no) VALUES (@r,'25BCS002','Computer Science',2025,2,'204');

INSERT INTO complaints (hostel_id, category_id, user_id, room_no, title, description, status, created_at) VALUES
 (1,1,@u,'312','Water leakage in Room 312','Ceiling pipe leaks whenever the floor above uses water.','unresolved',NOW() - INTERVAL 2 DAY),
 (1,4,@u,NULL,'Mess food quality concern','Rice and dal served cold for the past week.','in_progress',NOW() - INTERVAL 5 HOUR),
 (2,3,@r,NULL,'Wi-Fi not working - Block B','No connectivity on the 2nd floor since Monday.','finished',NOW() - INTERVAL 4 DAY),
 (2,6,@r,NULL,'Noise complaint - night hours','Loud music after midnight in the common room.','unresolved',NOW() - INTERVAL 1 WEEK),
 (1,2,@u,'312','Ceiling fan regulator not working','Regulator stuck at max speed and sparks.','in_progress',NOW() - INTERVAL 3 WEEK),
 (2,5,@r,NULL,'Cleanliness issue - common washroom','Washroom not cleaned for three days.','finished',NOW() - INTERVAL 2 MONTH);
INSERT INTO complaint_updates (complaint_id, changed_by, old_status, new_status, message)
 SELECT complaint_id, @r, 'unresolved', status, 'Maintenance team has picked this up.' FROM complaints WHERE status <> 'unresolved';
INSERT INTO complaint_supporters (complaint_id, user_id) SELECT complaint_id, @r FROM complaints WHERE user_id=@u;
INSERT INTO complaint_supporters (complaint_id, user_id) SELECT complaint_id, @u FROM complaints WHERE user_id=@r AND status='finished';
