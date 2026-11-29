-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: hostel_complaints
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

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

--
-- Current Database: `hostel_complaints`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `hostel_complaints` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `hostel_complaints`;

--
-- Table structure for table `categories`
--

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

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaint_proofs`
--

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

--
-- Dumping data for table `complaint_proofs`
--

LOCK TABLES `complaint_proofs` WRITE;
/*!40000 ALTER TABLE `complaint_proofs` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaint_proofs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaint_supporters`
--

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

--
-- Dumping data for table `complaint_supporters`
--

LOCK TABLES `complaint_supporters` WRITE;
/*!40000 ALTER TABLE `complaint_supporters` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaint_supporters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaint_updates`
--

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

--
-- Dumping data for table `complaint_updates`
--

LOCK TABLES `complaint_updates` WRITE;
/*!40000 ALTER TABLE `complaint_updates` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaint_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaints`
--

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
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `finished_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`complaint_id`),
  KEY `hostel_id` (`hostel_id`),
  KEY `category_id` (`category_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`hostel_id`),
  CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`),
  CONSTRAINT `complaints_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaints`
--

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;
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

--
-- Table structure for table `emergency_contacts`
--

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

--
-- Dumping data for table `emergency_contacts`
--

LOCK TABLES `emergency_contacts` WRITE;
/*!40000 ALTER TABLE `emergency_contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `emergency_contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_categories`
--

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

--
-- Dumping data for table `hostel_categories`
--

LOCK TABLES `hostel_categories` WRITE;
/*!40000 ALTER TABLE `hostel_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostels`
--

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
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostels`
--

LOCK TABLES `hostels` WRITE;
/*!40000 ALTER TABLE `hostels` DISABLE KEYS */;
INSERT INTO `hostels` VALUES (1,'Panini Block A','P1'),(2,'Panini Block B','P2'),(3,'Nagarjuna','N1'),(4,'Maa Saraswati','MS'),(5,'Aryabhatta','H3'),(6,'Vivekananda','H4'),(7,'Vasishtha','H1');
/*!40000 ALTER TABLE `hostels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_profiles`
--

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

--
-- Dumping data for table `student_profiles`
--

LOCK TABLES `student_profiles` WRITE;
/*!40000 ALTER TABLE `student_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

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

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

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

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `v_complaint_details`
--

DROP TABLE IF EXISTS `v_complaint_details`;
/*!50001 DROP VIEW IF EXISTS `v_complaint_details`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_complaint_details` AS SELECT
 1 AS `complaint_id`,
  1 AS `title`,
  1 AS `description`,
  1 AS `status`,
  1 AS `room_no`,
  1 AS `created_at`,
  1 AS `finished_at`,
  1 AS `hostel_id`,
  1 AS `hostel_name`,
  1 AS `hostel_code`,
  1 AS `category_id`,
  1 AS `category_name`,
  1 AS `scope`,
  1 AS `user_id`,
  1 AS `raised_by`,
  1 AS `supporter_count`,
  1 AS `proof_count` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_complaint_timeline`
--

DROP TABLE IF EXISTS `v_complaint_timeline`;
/*!50001 DROP VIEW IF EXISTS `v_complaint_timeline`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_complaint_timeline` AS SELECT
 1 AS `complaint_id`,
  1 AS `update_id`,
  1 AS `old_status`,
  1 AS `new_status`,
  1 AS `message`,
  1 AS `created_at`,
  1 AS `changed_by_name` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_hostel_status_summary`
--

DROP TABLE IF EXISTS `v_hostel_status_summary`;
/*!50001 DROP VIEW IF EXISTS `v_hostel_status_summary`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_hostel_status_summary` AS SELECT
 1 AS `hostel_id`,
  1 AS `hostel_name`,
  1 AS `hostel_code`,
  1 AS `unresolved`,
  1 AS `in_progress`,
  1 AS `finished`,
  1 AS `total` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_h1`
--

DROP TABLE IF EXISTS `v_students_h1`;
/*!50001 DROP VIEW IF EXISTS `v_students_h1`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_h1` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_h3`
--

DROP TABLE IF EXISTS `v_students_h3`;
/*!50001 DROP VIEW IF EXISTS `v_students_h3`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_h3` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_h4`
--

DROP TABLE IF EXISTS `v_students_h4`;
/*!50001 DROP VIEW IF EXISTS `v_students_h4`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_h4` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_ms`
--

DROP TABLE IF EXISTS `v_students_ms`;
/*!50001 DROP VIEW IF EXISTS `v_students_ms`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_ms` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_n1`
--

DROP TABLE IF EXISTS `v_students_n1`;
/*!50001 DROP VIEW IF EXISTS `v_students_n1`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_n1` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_p1`
--

DROP TABLE IF EXISTS `v_students_p1`;
/*!50001 DROP VIEW IF EXISTS `v_students_p1`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_p1` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_students_p2`
--

DROP TABLE IF EXISTS `v_students_p2`;
/*!50001 DROP VIEW IF EXISTS `v_students_p2`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_students_p2` AS SELECT
 1 AS `user_id`,
  1 AS `full_name`,
  1 AS `email`,
  1 AS `phone`,
  1 AS `roll_no`,
  1 AS `branch`,
  1 AS `admission_year`,
  1 AS `room_no` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_user_access`
--

DROP TABLE IF EXISTS `v_user_access`;
/*!50001 DROP VIEW IF EXISTS `v_user_access`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_user_access` AS SELECT
 1 AS `user_id`,
  1 AS `email`,
  1 AS `full_name`,
  1 AS `is_active`,
  1 AS `role`,
  1 AS `hostel_id`,
  1 AS `hostel_name` */;
SET character_set_client = @saved_cs_client;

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
-- Current Database: `hostel_complaints`
--

USE `hostel_complaints`;

--
-- Final view structure for view `v_complaint_details`
--

/*!50001 DROP VIEW IF EXISTS `v_complaint_details`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_complaint_details` AS select `c`.`complaint_id` AS `complaint_id`,`c`.`title` AS `title`,`c`.`description` AS `description`,`c`.`status` AS `status`,`c`.`room_no` AS `room_no`,`c`.`created_at` AS `created_at`,`c`.`finished_at` AS `finished_at`,`h`.`hostel_id` AS `hostel_id`,`h`.`name` AS `hostel_name`,`h`.`code` AS `hostel_code`,`cat`.`category_id` AS `category_id`,`cat`.`name` AS `category_name`,`cat`.`scope` AS `scope`,`u`.`user_id` AS `user_id`,`u`.`full_name` AS `raised_by`,(select count(0) from `complaint_supporters` `s` where `s`.`complaint_id` = `c`.`complaint_id`) AS `supporter_count`,(select count(0) from `complaint_proofs` `p` where `p`.`complaint_id` = `c`.`complaint_id`) AS `proof_count` from (((`complaints` `c` join `hostels` `h` on(`h`.`hostel_id` = `c`.`hostel_id`)) join `categories` `cat` on(`cat`.`category_id` = `c`.`category_id`)) join `users` `u` on(`u`.`user_id` = `c`.`user_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_complaint_timeline`
--

/*!50001 DROP VIEW IF EXISTS `v_complaint_timeline`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_complaint_timeline` AS select `cu`.`complaint_id` AS `complaint_id`,`cu`.`update_id` AS `update_id`,`cu`.`old_status` AS `old_status`,`cu`.`new_status` AS `new_status`,`cu`.`message` AS `message`,`cu`.`created_at` AS `created_at`,`u`.`full_name` AS `changed_by_name` from (`complaint_updates` `cu` join `users` `u` on(`u`.`user_id` = `cu`.`changed_by`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_hostel_status_summary`
--

/*!50001 DROP VIEW IF EXISTS `v_hostel_status_summary`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_hostel_status_summary` AS select `h`.`hostel_id` AS `hostel_id`,`h`.`name` AS `hostel_name`,`h`.`code` AS `hostel_code`,coalesce(sum(`c`.`status` = 'unresolved'),0) AS `unresolved`,coalesce(sum(`c`.`status` = 'in_progress'),0) AS `in_progress`,coalesce(sum(`c`.`status` = 'finished'),0) AS `finished`,count(`c`.`complaint_id`) AS `total` from (`hostels` `h` left join `complaints` `c` on(`c`.`hostel_id` = `h`.`hostel_id`)) group by `h`.`hostel_id`,`h`.`name`,`h`.`code` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_h1`
--

/*!50001 DROP VIEW IF EXISTS `v_students_h1`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_h1` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'H1' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_h3`
--

/*!50001 DROP VIEW IF EXISTS `v_students_h3`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_h3` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'H3' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_h4`
--

/*!50001 DROP VIEW IF EXISTS `v_students_h4`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_h4` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'H4' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_ms`
--

/*!50001 DROP VIEW IF EXISTS `v_students_ms`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_ms` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'MS' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_n1`
--

/*!50001 DROP VIEW IF EXISTS `v_students_n1`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_n1` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'N1' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_p1`
--

/*!50001 DROP VIEW IF EXISTS `v_students_p1`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_p1` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'P1' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_students_p2`
--

/*!50001 DROP VIEW IF EXISTS `v_students_p2`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_students_p2` AS select `u`.`user_id` AS `user_id`,`u`.`full_name` AS `full_name`,`u`.`email` AS `email`,`u`.`phone` AS `phone`,`sp`.`roll_no` AS `roll_no`,`sp`.`branch` AS `branch`,`sp`.`admission_year` AS `admission_year`,`sp`.`room_no` AS `room_no` from ((`student_profiles` `sp` join `users` `u` on(`u`.`user_id` = `sp`.`user_id`)) join `hostels` `h` on(`h`.`hostel_id` = `sp`.`hostel_id`)) where `h`.`code` = 'P2' */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_user_access`
--

/*!50001 DROP VIEW IF EXISTS `v_user_access`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_user_access` AS select `u`.`user_id` AS `user_id`,`u`.`email` AS `email`,`u`.`full_name` AS `full_name`,`u`.`is_active` AS `is_active`,`r`.`role` AS `role`,`r`.`hostel_id` AS `hostel_id`,`h`.`name` AS `hostel_name` from ((`users` `u` join `user_roles` `r` on(`r`.`user_id` = `u`.`user_id`)) left join `hostels` `h` on(`h`.`hostel_id` = `r`.`hostel_id`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-29 20:50:39
