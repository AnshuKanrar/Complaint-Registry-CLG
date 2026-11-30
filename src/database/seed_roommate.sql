-- Dev-only: a second occupant of riya's room (Panini Block B, room 204), so room-specific
-- upvote-by-roommates-only can actually be tested. Login: roomie@test.com / test123
INSERT INTO users (email, password_hash, full_name, phone)
 SELECT 'roomie@test.com', password_hash, 'Roomie Patel', '9000000002' FROM users WHERE email = 'test@test.com';
SET @m = LAST_INSERT_ID();
INSERT INTO student_profiles (user_id, roll_no, branch, admission_year, hostel_id, room_no)
 VALUES (@m, '25BCS003', 'Computer Science', 2025, 2, '204');
INSERT INTO user_roles (user_id, role, hostel_id) VALUES (@m, 'student', 2);
