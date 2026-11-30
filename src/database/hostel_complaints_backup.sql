-- Complaint Box — complete schema (no data), consolidated from the original dump plus every
-- migration applied since (deleted_at, priority_override, and the view fixes).
-- This is the ONLY file you need to run to get a fresh, fully up-to-date, empty database:
--   mysql -u root -e "CREATE DATABASE IF NOT EXISTS hostel_complaints"
--   mysql -u root hostel_complaints < hostel_complaints_backup.sql
-- Then run whichever seed scripts you want (seed_test_user.sql, seed_students.php, seed_staff.sql,
-- seed_emergency_contacts.sql) to add demo/real data.
--
-- NOTE on the two stored procedures at the very end of this file: on a MariaDB/XAMPP install that
-- has never had `mysql_upgrade` run on it, CREATE PROCEDURE can fail with a
-- "Column count of mysql.proc is wrong" error. That's a pre-existing MariaDB/XAMPP quirk, not a bug
-- in this schema — the procedures aren't called by the website at all (only by the manual yearly
-- cleanup routine described in the DB docs), so if they fail, everything else in this file has
-- already succeeded and the website works fine. Run `mysql_upgrade -u root` to fix it if you want
-- the procedures too.

USE hostel_complaints;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `scope` enum('global','room') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `complaint_proofs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaint_proofs` (
  `proof_id` int(11) NOT NULL AUTO_INCREMENT,
  `complaint_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `file_name` varchar(100) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`proof_id`),
  UNIQUE KEY `file_name` (`file_name`),
  KEY `user_id` (`user_id`),
  KEY `fk_proofs_complaint` (`complaint_id`),
  CONSTRAINT `complaint_proofs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_proofs_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`complaint_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `complaint_supporters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaint_supporters` (
  `complaint_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`complaint_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `complaint_supporters_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_supporters_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`complaint_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `complaint_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaint_updates` (
  `update_id` int(11) NOT NULL AUTO_INCREMENT,
  `complaint_id` int(11) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `old_status` enum('unresolved','in_progress','finished') DEFAULT NULL,
  `new_status` enum('unresolved','in_progress','finished') NOT NULL,
  `message` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`update_id`),
  KEY `changed_by` (`changed_by`),
  KEY `fk_updates_complaint` (`complaint_id`),
  CONSTRAINT `complaint_updates_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`),
  CONSTRAINT `fk_updates_complaint` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`complaint_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaints` (
  `complaint_id` int(11) NOT NULL AUTO_INCREMENT,
  `hostel_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `room_no` varchar(10) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('unresolved','in_progress','finished') NOT NULL DEFAULT 'unresolved',
  `priority_override` enum('low','mid','high') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`complaint_id`),
  KEY `hostel_id` (`hostel_id`),
  KEY `category_id` (`category_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`),
  CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  CONSTRAINT `complaints_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER check_complaint_validity
BEFORE INSERT ON complaints
FOR EACH ROW
BEGIN
  DECLARE cat_scope VARCHAR(10);
  SELECT scope INTO cat_scope FROM categories WHERE category_id = NEW.category_id;

  IF cat_scope = 'room' AND (NEW.room_no IS NULL OR NEW.room_no = '') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Room number is required for room-level complaints';
  END IF;

  IF NOT EXISTS (SELECT 1 FROM hostel_categories
                 WHERE hostel_id = NEW.hostel_id AND category_id = NEW.category_id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'This hostel does not offer that category';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER create_log
AFTER INSERT ON complaints
FOR EACH ROW
BEGIN
  INSERT INTO complaint_updates (complaint_id, changed_by, old_status, new_status, message)
  VALUES (NEW.complaint_id, NEW.user_id, NULL, NEW.status, 'Complaint created');
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`localhost`*/ /*!50003 TRIGGER set_finish_time
BEFORE UPDATE ON complaints
FOR EACH ROW
BEGIN
  IF NEW.status = 'finished' AND OLD.status <> 'finished' THEN
    SET NEW.finished_at = CURRENT_TIMESTAMP;
  ELSEIF NEW.status <> 'finished' AND OLD.status = 'finished' THEN
    SET NEW.finished_at = NULL;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
DROP TABLE IF EXISTS `emergency_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `emergency_contacts` (
  `contact_id` int(11) NOT NULL AUTO_INCREMENT,
  `hostel_id` int(11) DEFAULT NULL,
  `label` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `verified_on` date DEFAULT NULL,
  PRIMARY KEY (`contact_id`),
  KEY `hostel_id` (`hostel_id`),
  CONSTRAINT `emergency_contacts_ibfk_1` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hostel_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_categories` (
  `hostel_id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  PRIMARY KEY (`hostel_id`,`category_id`),
  KEY `category_id` (`category_id`),
  CONSTRAINT `hostel_categories_ibfk_1` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`),
  CONSTRAINT `hostel_categories_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hostels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostels` (
  `hostel_id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `code` varchar(10) NOT NULL,
  PRIMARY KEY (`hostel_id`),
  UNIQUE KEY `name` (`name`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `student_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_profiles` (
  `user_id` int(11) NOT NULL,
  `roll_no` varchar(20) NOT NULL,
  `branch` varchar(50) DEFAULT NULL,
  `admission_year` smallint(6) DEFAULT NULL,
  `hostel_id` int(11) DEFAULT NULL,
  `room_no` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `roll_no` (`roll_no`),
  KEY `hostel_id` (`hostel_id`),
  CONSTRAINT `student_profiles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `student_profiles_ibfk_2` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_roles` (
  `user_role_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `role` enum('student','professor','teacher','dsa','caretaker','warden','admin') NOT NULL,
  `hostel_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`user_role_id`),
  KEY `user_id` (`user_id`),
  KEY `hostel_id` (`hostel_id`),
  CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

-- Real view definitions (replacing the mysqldump placeholder-stub pattern entirely) --

-- Replaces the 11 stub views (`SELECT 1 AS col, ...`) with the real queries described in the DB docs.
-- They were never implemented, so anything querying them (including the warden/caretaker check) got
-- back nothing. Safe to re-run: CREATE OR REPLACE.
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

-- Stored procedures (see note above if these fail) --

--
-- Dumping routines for database 'hostel_complaints'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `remove_student_from_hostel` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `remove_student_from_hostel`(
  IN p_user_id INT,
  IN p_hostel_code VARCHAR(10),
  IN p_deactivate TINYINT
)
BEGIN
  DECLARE v_hostel_id INT;
  SELECT hostel_id INTO v_hostel_id FROM hostels WHERE code = p_hostel_code;

  UPDATE student_profiles
  SET hostel_id = NULL, room_no = NULL
  WHERE user_id = p_user_id AND hostel_id = v_hostel_id;

  IF ROW_COUNT() = 1 AND p_deactivate = 1 THEN
    UPDATE users SET is_active = 0 WHERE user_id = p_user_id;
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `wipe_departed_student_complaints` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `wipe_departed_student_complaints`(IN p_hostel_code VARCHAR(10))
BEGIN
  DELETE c
  FROM complaints c
  JOIN hostels h           ON h.hostel_id = c.hostel_id
  JOIN student_profiles sp ON sp.user_id  = c.user_id
  WHERE h.code = p_hostel_code
    AND (sp.hostel_id IS NULL OR sp.hostel_id <> h.hostel_id);

  SELECT ROW_COUNT() AS complaints_deleted;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--

-- Restore settings mysqldump normally saves/restores around a dump.
SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT;
SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS;
SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION;
SET SQL_NOTES=@OLD_SQL_NOTES;
