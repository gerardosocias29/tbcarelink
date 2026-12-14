-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: tbcarelink
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` enum('Unread','Read') DEFAULT 'Unread',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`notification_id`),
  KEY `fk_notification_patient` (`patient_id`),
  CONSTRAINT `fk_notification_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (13,116,'Medication Reminder','Hello Lisame Sobiono, please remember to take your TB medication today as scheduled.','Unread','2026-10-01 00:51:13'),(14,116,'Follow-up Reminder','Hello Lisame Sobiono, please remember your scheduled follow-up visit at the GETAFE TB-DOTS Center.','Unread','2026-10-01 00:51:13'),(15,116,'Treatment Reminder','Please continue following your prescribed TB treatment and avoid missing your medication.','Unread','2026-10-01 00:51:13'),(16,116,'Treatment Reminder','Please continue following your prescribed TB treatment and avoid missing your medication.','Unread','2026-10-01 00:51:13');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient_api_tokens`
--

DROP TABLE IF EXISTS `patient_api_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patient_api_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_token_hash` (`token_hash`),
  KEY `idx_user_id` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient_api_tokens`
--

LOCK TABLES `patient_api_tokens` WRITE;
/*!40000 ALTER TABLE `patient_api_tokens` DISABLE KEYS */;
INSERT INTO `patient_api_tokens` VALUES (1,3,'3d79db062f3a3a7069bbb2922df0b364beb93211b4c27dd171bd650d6e03b58d','2026-10-30 04:02:40','2026-10-23 03:02:40'),(2,3,'b49c9791193c0e35070fedb9f18f80b6a327b1aebefabbd84e0500bf237d62d6','2026-10-30 04:06:39','2026-10-23 03:06:39'),(3,3,'8578b7644a39de1c1a07abd82d8cd2d01aed4797a60cf6e6e2d84a22556aa760','2026-10-30 04:12:29','2026-10-23 03:12:29'),(4,3,'e1d6a38793fa6947e3c7ab05ceb255957b3e92bc96518ee1a9ad9d15750b3d0e','2026-10-30 04:13:29','2026-10-23 03:13:29');
/*!40000 ALTER TABLE `patient_api_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patient_fcm_tokens`
--

DROP TABLE IF EXISTS `patient_fcm_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patient_fcm_tokens` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `fcm_token` varchar(512) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_fcm_token` (`fcm_token`),
  KEY `idx_patient_id` (`patient_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patient_fcm_tokens`
--

LOCK TABLES `patient_fcm_tokens` WRITE;
/*!40000 ALTER TABLE `patient_fcm_tokens` DISABLE KEYS */;
INSERT INTO `patient_fcm_tokens` VALUES (1,116,'frol5FfjRL6GoKWSQGizNV:APA91bGHQ5TapLGgbKbOICeIFlMZLq04TMpMB2LfnMZKapuRPunb4jKNfx9qnV195ji9-gChL4JpxPsWZMw07Ipwpn9KYIXmPHenv_xQdxKor-Q47Ybjmh4','2026-10-23 03:15:23','2026-10-23 03:15:24');
/*!40000 ALTER TABLE `patient_fcm_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `patients` (
  `patient_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_code` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) NOT NULL,
  `sex` enum('Male','Female') NOT NULL,
  `birthdate` date DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `tb_classification` varchar(100) DEFAULT NULL,
  `diagnosis_date` date DEFAULT NULL,
  `treatment_start` date DEFAULT NULL,
  `treatment_end` date DEFAULT NULL,
  `treatment_status` enum('Ongoing','Completed','Lost to Follow-up','Transferred') DEFAULT 'Ongoing',
  `status` enum('Active','Archived') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`patient_id`),
  UNIQUE KEY `patient_code` (`patient_code`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (15,'TB015','Christian','Navarro','Soriano','Male','1998-03-16',28,'Getafe, Bohol','Campao Oriental','09991000015','Extra-pulmonary TB','2025-08-05','2025-08-08',NULL,'Ongoing','Active'),(16,'TB016','Rose','Aquino','Villanueva','Female','1991-04-19',35,'Getafe, Bohol','Cabasakan','09991000016','Pulmonary TB','2025-08-21','2025-08-24',NULL,'Ongoing','Active'),(17,'TB017','Joy','Navarro','Castillo','Male','1984-05-22',42,'Getafe, Bohol','Handumon','09991000017','Pulmonary TB','2025-09-03','2025-09-06',NULL,'Ongoing','Active'),(18,'TB018','Angela','Mendoza','Bautista','Female','1977-06-25',49,'Getafe, Bohol','Saguise','09991000018','Extra-pulmonary TB','2025-09-17','2025-09-20',NULL,'Ongoing','Active'),(19,'TB019','Ana','Garcia','Garcia','Male','1970-07-28',56,'Getafe, Bohol','Taytay','09991000019','Pulmonary TB','2025-10-02','2025-10-05',NULL,'Ongoing','Active'),(20,'TB020','Maria','Santos','Santos','Female','1963-08-01',63,'Getafe, Bohol','Poblacion','09991000020','Pulmonary TB','2025-10-18','2025-10-21',NULL,'Ongoing','Active'),(21,'TB021','Jessa','Navarro','Mendoza','Male','2005-09-04',20,'Getafe, Bohol','San Jose','09991000021','Extra-pulmonary TB','2025-11-04','2025-11-07',NULL,'Ongoing','Active'),(22,'TB022','Christine','Mendoza','Dela Cruz','Female','1997-10-07',28,'Getafe, Bohol','Jagoliao','09991000022','Pulmonary TB','2025-11-19','2025-11-22',NULL,'Ongoing','Active'),(23,'TB023','Grace','Garcia','Mercado','Male','1990-11-10',35,'Getafe, Bohol','Campao Occidental','09991000023','Pulmonary TB','2025-12-03','2025-12-06',NULL,'Ongoing','Active'),(24,'TB024','Liza','Santos','Cabrera','Female','1983-12-13',42,'Getafe, Bohol','Campao Oriental','09991000024','Extra-pulmonary TB','2025-12-18','2025-12-21',NULL,'Ongoing','Active'),(25,'TB025','Mylene','Aquino','Reyes','Male','1976-01-16',50,'Getafe, Bohol','Cabasakan','09991000025','Pulmonary TB','2026-01-04','2026-01-07',NULL,'Ongoing','Active'),(26,'TB026','Rhea','Navarro','Soriano','Female','1969-02-19',57,'Getafe, Bohol','Handumon','09991000026','Pulmonary TB','2026-01-19','2026-01-22',NULL,'Ongoing','Active'),(27,'TB027','Catherine','Mendoza','Fernandez','Male','1995-03-22',31,'Getafe, Bohol','Saguise','09991000027','Extra-pulmonary TB','2026-02-04','2026-02-07',NULL,'Ongoing','Active'),(28,'TB028','Janice','Garcia','Manalo','Female','1988-04-25',38,'Getafe, Bohol','Taytay','09991000028','Pulmonary TB','2026-02-18','2026-02-21',NULL,'Ongoing','Active'),(29,'TB029','Shiela','Santos','Aquino','Male','1981-05-28',45,'Getafe, Bohol','Villa Arcaya','09991000029','Pulmonary TB','2026-03-04','2026-03-07',NULL,'Ongoing','Active'),(30,'TB030','Maricel','Aquino','Flores','Female','1974-06-01',52,'Getafe, Bohol','Poblacion','09991000030','Extra-pulmonary TB','2026-03-18','2026-03-21',NULL,'Ongoing','Active'),(31,'TB031','Maureen','Navarro','Rivera','Male','1967-07-04',59,'Getafe, Bohol','San Jose','09991000031','Pulmonary TB','2026-04-03','2026-04-06',NULL,'Ongoing','Active'),(32,'TB032','Aira','Mendoza','Ramos','Female','2004-08-07',21,'Getafe, Bohol','Jagoliao','09991000032','Pulmonary TB','2026-04-18','2026-04-21',NULL,'Ongoing','Active'),(33,'TB033','Nicole','Garcia','Navarro','Male','1996-09-10',29,'Getafe, Bohol','Campao Occidental','09991000033','Extra-pulmonary TB','2026-05-04','2026-05-07',NULL,'Ongoing','Active'),(34,'TB034','Katrina','Santos','Torres','Female','1989-10-13',36,'Getafe, Bohol','Campao Oriental','09991000034','Pulmonary TB','2026-05-19','2026-05-22',NULL,'Ongoing','Active'),(35,'TB035','Edgar','Navarro','Rivera','Male','1982-11-16',43,'Getafe, Bohol','Cabasakan','09991000035','Pulmonary TB','2026-06-03','2026-06-06',NULL,'Ongoing','Active'),(36,'TB036','Rogelio','Aquino','Gonzales','Female','1975-12-19',50,'Getafe, Bohol','Handumon','09991000036','Extra-pulmonary TB','2026-06-18','2026-06-21',NULL,'Ongoing','Active'),(37,'TB037','Jerome','Mendoza','Ramos','Male','1968-01-22',58,'Getafe, Bohol','Saguise','09991000037','Pulmonary TB','2026-07-03','2026-07-06',NULL,'Ongoing','Active'),(38,'TB038','Ryan','Garcia','Navarro','Female','2003-02-25',23,'Getafe, Bohol','Taytay','09991000038','Pulmonary TB','2026-07-18','2026-07-21',NULL,'Ongoing','Active'),(39,'TB039','Jayson','Santos','Torres','Male','1994-03-28',32,'Getafe, Bohol','Poblacion','09991000039','Extra-pulmonary TB','2026-08-01','2026-08-04',NULL,'Ongoing','Active'),(40,'TB040','Kevin','Aquino','Reyes','Female','1987-04-01',39,'Getafe, Bohol','San Jose','09991000040','Pulmonary TB','2026-08-03','2026-08-06',NULL,'Ongoing','Active'),(41,'TB041','Christian','Navarro','Soriano','Male','1980-05-04',46,'Getafe, Bohol','Jagoliao','09991000041','Pulmonary TB','2026-08-05','2026-08-08',NULL,'Ongoing','Active'),(42,'TB042','Paolo','Mendoza','Fernandez','Female','1973-06-07',53,'Getafe, Bohol','Campao Occidental','09991000042','Extra-pulmonary TB','2026-08-06','2026-08-09',NULL,'Ongoing','Active'),(43,'TB043','Francis','Garcia','Manalo','Male','1966-07-10',60,'Getafe, Bohol','Campao Oriental','09991000043','Pulmonary TB','2026-08-07','2026-08-10',NULL,'Ongoing','Active'),(44,'TB044','Antonio','Santos','Aquino','Female','1999-08-13',27,'Getafe, Bohol','Cabasakan','09991000044','Pulmonary TB','2026-08-08','2026-08-11',NULL,'Ongoing','Active'),(45,'TB045','Ramon','Aquino','Flores','Male','1992-09-16',33,'Getafe, Bohol','Handumon','09991000045','Extra-pulmonary TB','2026-08-09','2026-08-12',NULL,'Ongoing','Active'),(46,'TB046','Michael','Navarro','Mendoza','Female','1985-10-19',40,'Getafe, Bohol','Saguise','09991000046','Pulmonary TB','2026-08-10','2026-08-13',NULL,'Ongoing','Active'),(47,'TB047','John','Mendoza','Dela Cruz','Male','1978-11-22',47,'Getafe, Bohol','Taytay','09991000047','Pulmonary TB','2026-08-11','2026-08-14',NULL,'Ongoing','Active'),(48,'TB048','Mark','Garcia','Mercado','Female','1971-12-25',54,'Getafe, Bohol','Poblacion','09991000048','Extra-pulmonary TB','2026-08-12','2026-08-15',NULL,'Ongoing','Active'),(49,'TB049','Daniel','Santos','Cabrera','Male','1964-01-28',62,'Getafe, Bohol','San Jose','09991000049','Pulmonary TB','2026-08-13','2026-08-16',NULL,'Ongoing','Active'),(50,'TB050','Carlo','Aquino','Villanueva','Female','2006-02-01',20,'Getafe, Bohol','Jagoliao','09991000050','Pulmonary TB','2026-08-14','2026-08-17',NULL,'Ongoing','Active'),(51,'TB051','Miguel','Navarro','Castillo','Male','1998-03-04',28,'Getafe, Bohol','Campao Occidental','09991000051','Extra-pulmonary TB','2026-08-15','2026-08-18',NULL,'Ongoing','Active'),(52,'TB052','Jose','Mendoza','Bautista','Female','1991-04-07',35,'Getafe, Bohol','Campao Oriental','09991000052','Pulmonary TB','2026-08-16','2026-08-19',NULL,'Ongoing','Active'),(53,'TB053','Pedro','Garcia','Garcia','Male','1984-05-10',42,'Getafe, Bohol','Cabasakan','09991000053','Pulmonary TB','2026-08-17','2026-08-20',NULL,'Ongoing','Active'),(54,'TB054','Juan','Santos','Santos','Female','1977-06-13',49,'Getafe, Bohol','Handumon','09991000054','Extra-pulmonary TB','2026-08-18','2026-08-21',NULL,'Ongoing','Active'),(55,'TB055','Edgar','Navarro','Rivera','Male','1970-07-16',56,'Getafe, Bohol','Saguise','09991000055','Pulmonary TB','2026-08-19','2026-08-22',NULL,'Ongoing','Active'),(56,'TB056','Rogelio','Aquino','Gonzales','Female','1963-08-19',63,'Getafe, Bohol','Taytay','09991000056','Pulmonary TB','2026-08-20','2026-08-23',NULL,'Ongoing','Active'),(57,'TB057','Jerome','Mendoza','Ramos','Male','2005-09-22',20,'Getafe, Bohol','Poblacion','09991000057','Extra-pulmonary TB','2026-08-21','2026-08-24',NULL,'Ongoing','Active'),(58,'TB058','Ryan','Garcia','Navarro','Female','1997-10-25',28,'Getafe, Bohol','San Jose','09991000058','Pulmonary TB','2026-08-22','2026-08-25',NULL,'Ongoing','Active'),(59,'TB059','Jayson','Santos','Torres','Male','1990-11-28',35,'Getafe, Bohol','Jagoliao','09991000059','Pulmonary TB','2026-08-23','2026-08-26',NULL,'Ongoing','Active'),(60,'TB060','Kevin','Aquino','Reyes','Female','1983-12-01',42,'Getafe, Bohol','Campao Occidental','09991000060','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(61,'TB061','Christian','Navarro','Soriano','Male','1976-01-04',50,'Getafe, Bohol','Campao Oriental','09991000061','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(62,'TB062','Paolo','Mendoza','Fernandez','Female','1969-02-07',57,'Getafe, Bohol','Cabasakan','09991000062','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(63,'TB063','Francis','Garcia','Manalo','Male','1995-03-10',31,'Getafe, Bohol','Handumon','09991000063','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(64,'TB064','Antonio','Santos','Aquino','Female','1988-04-13',38,'Getafe, Bohol','Saguise','09991000064','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(65,'TB065','Ramon','Aquino','Flores','Male','1981-05-16',45,'Getafe, Bohol','Taytay','09991000065','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(66,'TB066','Michael','Navarro','Mendoza','Female','1974-06-19',52,'Getafe, Bohol','Poblacion','09991000066','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(67,'TB067','John','Mendoza','Dela Cruz','Male','1967-07-22',59,'Getafe, Bohol','San Jose','09991000067','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(68,'TB068','Mark','Garcia','Mercado','Female','2004-08-25',21,'Getafe, Bohol','Jagoliao','09991000068','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(69,'TB069','Daniel','Santos','Cabrera','Male','1996-09-28',29,'Getafe, Bohol','Campao Occidental','09991000069','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(70,'TB070','Carlo','Aquino','Villanueva','Female','1989-10-01',36,'Getafe, Bohol','Campao Oriental','09991000070','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(71,'TB071','Miguel','Navarro','Castillo','Male','1982-11-04',43,'Getafe, Bohol','Cabasakan','09991000071','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(72,'TB072','Jose','Mendoza','Bautista','Female','1975-12-07',50,'Getafe, Bohol','Handumon','09991000072','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(73,'TB073','Pedro','Garcia','Garcia','Male','1968-01-10',58,'Getafe, Bohol','Saguise','09991000073','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(74,'TB074','Juan','Santos','Santos','Female','2003-02-13',23,'Getafe, Bohol','Taytay','09991000074','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(75,'TB075','Edgar','Navarro','Rivera','Male','1994-03-16',32,'Getafe, Bohol','Poblacion','09991000075','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(76,'TB076','Rogelio','Aquino','Gonzales','Female','1987-04-19',39,'Getafe, Bohol','San Jose','09991000076','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(77,'TB077','Jerome','Mendoza','Ramos','Male','1980-05-22',46,'Getafe, Bohol','Jagoliao','09991000077','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(78,'TB078','Ryan','Garcia','Navarro','Female','1973-06-25',53,'Getafe, Bohol','Campao Occidental','09991000078','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(79,'TB079','Jayson','Santos','Torres','Male','1966-07-28',60,'Getafe, Bohol','Campao Oriental','09991000079','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(80,'TB080','Kevin','Aquino','Reyes','Female','1999-08-01',27,'Getafe, Bohol','Cabasakan','09991000080','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(81,'TB081','Christian','Navarro','Soriano','Male','1992-09-04',33,'Getafe, Bohol','Handumon','09991000081','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(82,'TB082','Paolo','Mendoza','Fernandez','Female','1985-10-07',40,'Getafe, Bohol','Saguise','09991000082','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(83,'TB083','Francis','Garcia','Manalo','Male','1978-11-10',47,'Getafe, Bohol','Taytay','09991000083','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(84,'TB084','Antonio','Santos','Aquino','Female','1971-12-13',54,'Getafe, Bohol','Poblacion','09991000084','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(85,'TB085','Ramon','Aquino','Flores','Male','1964-01-16',62,'Getafe, Bohol','San Jose','09991000085','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(86,'TB086','Michael','Navarro','Mendoza','Female','2006-02-19',20,'Getafe, Bohol','Jagoliao','09991000086','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(87,'TB087','John','Mendoza','Dela Cruz','Male','1998-03-22',28,'Getafe, Bohol','Campao Occidental','09991000087','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(88,'TB088','Mark','Garcia','Mercado','Female','1991-04-25',35,'Getafe, Bohol','Campao Oriental','09991000088','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(89,'TB089','Daniel','Santos','Cabrera','Male','1984-05-28',42,'Getafe, Bohol','Cabasakan','09991000089','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(90,'TB090','Carlo','Aquino','Villanueva','Female','1977-06-01',49,'Getafe, Bohol','Handumon','09991000090','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(91,'TB091','Miguel','Navarro','Castillo','Male','1970-07-04',56,'Getafe, Bohol','Saguise','09991000091','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(92,'TB092','Jose','Mendoza','Bautista','Female','1963-08-07',63,'Getafe, Bohol','Taytay','09991000092','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(93,'TB093','Pedro','Garcia','Garcia','Male','2005-09-10',20,'Getafe, Bohol','Poblacion','09991000093','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(94,'TB094','Juan','Santos','Santos','Female','1997-10-13',28,'Getafe, Bohol','San Jose','09991000094','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(95,'TB095','Edgar','Navarro','Rivera','Male','1990-11-16',35,'Getafe, Bohol','Jagoliao','09991000095','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(96,'TB096','Rogelio','Aquino','Gonzales','Female','1983-12-19',42,'Getafe, Bohol','Campao Occidental','09991000096','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(97,'TB097','Jerome','Mendoza','Ramos','Male','1976-01-22',50,'Getafe, Bohol','Campao Oriental','09991000097','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(98,'TB098','Ryan','Garcia','Navarro','Female','1969-02-25',57,'Getafe, Bohol','Cabasakan','09991000098','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(99,'TB099','Jayson','Santos','Torres','Male','1995-03-28',31,'Getafe, Bohol','Handumon','09991000099','Extra-pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(100,'TB100','Kevin','Aquino','Reyes','Female','1988-04-01',38,'Getafe, Bohol','Saguise','09991000100','Pulmonary TB','2026-08-24','2026-08-27',NULL,'Ongoing','Active'),(101,'TB101','Christian','Navarro','Soriano','Male','1981-05-04',45,'Getafe, Bohol','Taytay','09991000101','Pulmonary TB','2026-08-24','2026-08-27','2026-09-03','Completed','Active'),(116,'TB001','Ma.Lisame','Anuengo','Sobiono','Female','2004-10-22',21,'Cabasakan Getafe, Bohol','Cabasakan','09774675538','Pulmonary TB','2026-08-01','2026-08-05','2026-09-03','Completed','Active'),(117,'TB002','John','Reyes','Santos','Male','1995-11-23',30,'Getafe, Bohol','Alumar','09171234502','Pulmonary TB','2026-08-03','2026-08-07','2026-09-04','Completed','Archived'),(118,'TB003','Angela','Torres','Garcia','Female','2001-02-15',25,'Getafe, Bohol','Banacon','09171234503','Extrapulmonary TB','2026-08-05','2026-08-09','2026-09-04','Completed','Active'),(119,'TB004','Michael','Dela Cruz','Navarro','Male','1990-07-30',36,'Getafe, Bohol','Buyog','09171234504','Pulmonary TB','2026-07-15','2026-07-20','2027-01-20','Completed','Active'),(120,'TB005','Christine','Mendoza','Flores','Female','1999-09-18',26,'Getafe, Bohol','Cabasakan','09171234505','Pulmonary TB','2026-08-10','2026-08-14','2026-09-03','Completed','Archived'),(121,'TB006','Robert','Aquino','Ramos','Male','1987-06-11',39,'Getafe, Bohol','Campao Oriental','09171234506','Pulmonary TB','2026-08-12','2026-08-16','2026-09-05','Completed','Active'),(122,'TB007','Janine','Santos','Castillo','Female','2000-12-05',25,'Getafe, Bohol','Campao Occidental','09171234507','Extrapulmonary TB','2026-07-08','2026-07-12',NULL,'Lost to Follow-up','Active'),(123,'TB008','Daniel','Mercado','Rivera','Male','1993-03-27',33,'Getafe, Bohol','Cangmundo','09171234508','Pulmonary TB','2026-08-16','2026-08-20','2026-09-08','Completed','Active'),(124,'TB009','Rosemarie','Bautista','Gonzales','Female','1985-10-09',40,'Getafe, Bohol','Handumon','09171234509','Pulmonary TB','2026-06-10','2026-06-15','2026-12-15','Completed','Active'),(125,'TB010','Kevin','Soriano','Villanueva','Male','1997-01-21',29,'Getafe, Bohol','Jagoliao','09171234510','Pulmonary TB','2026-08-18','2026-08-22','2026-09-09','Completed','Active'),(126,'TB011','Anne','Garcia','Reyes','Female','2002-05-14',24,'Getafe, Bohol','Alumar','09171234511','Extrapulmonary TB','2026-08-20','2026-08-24','2026-09-23','Completed','Active'),(127,'TB012','Jerome','Flores','Mendoza','Male','1991-08-08',35,'Getafe, Bohol','Nasingin','09171234512','Pulmonary TB','2026-07-20','2026-07-24',NULL,'Transferred','Active'),(128,'TB013','Patricia','Navarro','Aquino','Female','1996-06-19',30,'Getafe, Bohol','Salog','09171234513','Pulmonary TB','2026-08-22','2026-08-26','2026-09-26','Completed','Active'),(129,'TB014','Mark','Torres','Cabrera','Male','1989-04-03',37,'Getafe, Bohol','Taytay','09171234514','Pulmonary TB','2026-08-25','2026-08-29',NULL,'Ongoing','Active'),(130,'TB102','jessica','','anuengo','Female','2000-04-07',26,'San Jose Getafe Bohol','San Jose','09635154022','A','2026-09-27','2026-10-27','2026-10-30','Ongoing','Active');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `treatments`
--

DROP TABLE IF EXISTS `treatments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `treatments` (
  `treatment_id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `treatment_type` varchar(100) DEFAULT NULL,
  `visit_date` date NOT NULL,
  `weight` decimal(5,2) DEFAULT NULL,
  `medicines_given` varchar(255) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `next_visit` date DEFAULT NULL,
  `treatment_status` enum('Ongoing','Completed','Lost to Follow-up','Transferred') DEFAULT 'Ongoing',
  `archive_status` enum('Active','Archived') NOT NULL DEFAULT 'Active',
  PRIMARY KEY (`treatment_id`),
  KEY `fk_treatment_patient` (`patient_id`),
  CONSTRAINT `fk_treatment_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`patient_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `treatments`
--

LOCK TABLES `treatments` WRITE;
/*!40000 ALTER TABLE `treatments` DISABLE KEYS */;
INSERT INTO `treatments` VALUES (5,116,NULL,'2026-09-03',50.00,'HR','Treatment completed successfully.',NULL,'Completed','Active'),(6,117,NULL,'2026-08-07',61.00,'HRZE','Patient started treatment and is responding well.','2026-09-07','Ongoing','Active'),(7,118,NULL,'2026-08-09',48.50,'HRZE','Medication provided. Continue monitoring patient condition.','2026-09-09','Ongoing','Active'),(8,119,NULL,'2026-07-20',64.00,'HR','Treatment completed successfully.',NULL,'Completed','Active'),(9,120,NULL,'2026-08-14',50.00,'HRZE','Patient started treatment with no reported adverse reaction.','2026-09-14','Ongoing','Active'),(10,121,NULL,'2026-08-16',58.50,'HRZE','Patient reminded about medication adherence.','2026-09-16','Ongoing','Active'),(11,122,NULL,'2026-07-12',46.00,'HRZE','Patient missed scheduled follow-up visits.','2026-10-05','Ongoing','Active'),(12,123,NULL,'2026-08-20',60.50,'HRZE','Patient continues medication as instructed.','2026-09-20','Ongoing','Active'),(13,124,NULL,'2026-08-30',53.00,'HR','Treatment completed successfully.',NULL,'Completed','Active'),(14,125,NULL,'2026-08-22',62.00,'HRZE','Patient is compliant with prescribed medication.','2026-09-22','Ongoing','Active'),(15,126,NULL,'2026-08-24',49.50,'HRZE','Medication provided and follow-up scheduled.','2026-10-14','Ongoing','Active'),(16,127,NULL,'2026-07-24',66.00,'HRZE','Patient transferred to another treatment facility.',NULL,'Transferred','Active'),(17,128,NULL,'2026-08-26',51.00,'HRZE','Patient continues treatment with regular monitoring.','2026-10-08','Ongoing','Active'),(18,129,NULL,'2026-08-29',63.50,'HRZE','Patient reminded to follow medication and visit schedule.','2026-09-29','Ongoing','Active');
/*!40000 ALTER TABLE `treatments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fullname` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('Administrator','Staff Nurse','TB Patient') NOT NULL,
  `patient_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','admin','admin123','Administrator',NULL),(2,'MA.LISAME SOBIONO','lisame','12345','Staff Nurse',NULL),(3,'MA. LISAME SOBIONO','patient1','123456','TB Patient',116),(4,'REZA MAE EGOTE','TB-002','e10adc3949ba59abbe56e057f20f883e','TB Patient',2),(5,'Christian Navarro Soriano','TB015','123456','TB Patient',15),(6,'Rose Aquino Villanueva','TB016','e10adc3949ba59abbe56e057f20f883e','TB Patient',16),(7,'Joy Navarro Castillo','TB017','e10adc3949ba59abbe56e057f20f883e','TB Patient',17),(8,'Angela Mendoza Bautista','TB018','e10adc3949ba59abbe56e057f20f883e','TB Patient',18),(9,'Ana Garcia Garcia','TB019','e10adc3949ba59abbe56e057f20f883e','TB Patient',19),(10,'Maria Santos Santos','TB020','e10adc3949ba59abbe56e057f20f883e','TB Patient',20),(11,'Jessa Navarro Mendoza','TB021','e10adc3949ba59abbe56e057f20f883e','TB Patient',21),(12,'Christine Mendoza Dela Cruz','TB022','e10adc3949ba59abbe56e057f20f883e','TB Patient',22),(13,'Grace Garcia Mercado','TB023','e10adc3949ba59abbe56e057f20f883e','TB Patient',23),(14,'Liza Santos Cabrera','TB024','e10adc3949ba59abbe56e057f20f883e','TB Patient',24),(15,'Mylene Aquino Reyes','TB025','e10adc3949ba59abbe56e057f20f883e','TB Patient',25),(16,'Rhea Navarro Soriano','TB026','e10adc3949ba59abbe56e057f20f883e','TB Patient',26),(17,'Catherine Mendoza Fernandez','TB027','e10adc3949ba59abbe56e057f20f883e','TB Patient',27),(18,'Janice Garcia Manalo','TB028','e10adc3949ba59abbe56e057f20f883e','TB Patient',28),(19,'Shiela Santos Aquino','TB029','e10adc3949ba59abbe56e057f20f883e','TB Patient',29),(20,'Maricel Aquino Flores','TB030','e10adc3949ba59abbe56e057f20f883e','TB Patient',30),(21,'Maureen Navarro Rivera','TB031','e10adc3949ba59abbe56e057f20f883e','TB Patient',31),(22,'Aira Mendoza Ramos','TB032','e10adc3949ba59abbe56e057f20f883e','TB Patient',32),(23,'Nicole Garcia Navarro','TB033','e10adc3949ba59abbe56e057f20f883e','TB Patient',33),(24,'Katrina Santos Torres','TB034','e10adc3949ba59abbe56e057f20f883e','TB Patient',34),(25,'Edgar Navarro Rivera','TB035','e10adc3949ba59abbe56e057f20f883e','TB Patient',35),(26,'Rogelio Aquino Gonzales','TB036','e10adc3949ba59abbe56e057f20f883e','TB Patient',36),(27,'Jerome Mendoza Ramos','TB037','e10adc3949ba59abbe56e057f20f883e','TB Patient',37),(28,'Ryan Garcia Navarro','TB038','e10adc3949ba59abbe56e057f20f883e','TB Patient',38),(29,'Jayson Santos Torres','TB039','e10adc3949ba59abbe56e057f20f883e','TB Patient',39),(30,'Kevin Aquino Reyes','TB040','e10adc3949ba59abbe56e057f20f883e','TB Patient',40),(31,'Christian Navarro Soriano','TB041','e10adc3949ba59abbe56e057f20f883e','TB Patient',41),(32,'Paolo Mendoza Fernandez','TB042','e10adc3949ba59abbe56e057f20f883e','TB Patient',42),(33,'Francis Garcia Manalo','TB043','e10adc3949ba59abbe56e057f20f883e','TB Patient',43),(34,'Antonio Santos Aquino','TB044','e10adc3949ba59abbe56e057f20f883e','TB Patient',44),(35,'Ramon Aquino Flores','TB045','e10adc3949ba59abbe56e057f20f883e','TB Patient',45),(36,'Michael Navarro Mendoza','TB046','e10adc3949ba59abbe56e057f20f883e','TB Patient',46),(37,'John Mendoza Dela Cruz','TB047','e10adc3949ba59abbe56e057f20f883e','TB Patient',47),(38,'Mark Garcia Mercado','TB048','e10adc3949ba59abbe56e057f20f883e','TB Patient',48),(39,'Daniel Santos Cabrera','TB049','e10adc3949ba59abbe56e057f20f883e','TB Patient',49),(40,'Carlo Aquino Villanueva','TB050','e10adc3949ba59abbe56e057f20f883e','TB Patient',50),(41,'Miguel Navarro Castillo','TB051','e10adc3949ba59abbe56e057f20f883e','TB Patient',51),(42,'Jose Mendoza Bautista','TB052','e10adc3949ba59abbe56e057f20f883e','TB Patient',52),(43,'Pedro Garcia Garcia','TB053','e10adc3949ba59abbe56e057f20f883e','TB Patient',53),(44,'Juan Santos Santos','TB054','e10adc3949ba59abbe56e057f20f883e','TB Patient',54),(45,'Edgar Navarro Rivera','TB055','e10adc3949ba59abbe56e057f20f883e','TB Patient',55),(46,'Rogelio Aquino Gonzales','TB056','e10adc3949ba59abbe56e057f20f883e','TB Patient',56),(47,'Jerome Mendoza Ramos','TB057','e10adc3949ba59abbe56e057f20f883e','TB Patient',57),(48,'Ryan Garcia Navarro','TB058','e10adc3949ba59abbe56e057f20f883e','TB Patient',58),(49,'Jayson Santos Torres','TB059','e10adc3949ba59abbe56e057f20f883e','TB Patient',59),(50,'Kevin Aquino Reyes','TB060','e10adc3949ba59abbe56e057f20f883e','TB Patient',60),(51,'Christian Navarro Soriano','TB061','e10adc3949ba59abbe56e057f20f883e','TB Patient',61),(52,'Paolo Mendoza Fernandez','TB062','e10adc3949ba59abbe56e057f20f883e','TB Patient',62),(53,'Francis Garcia Manalo','TB063','e10adc3949ba59abbe56e057f20f883e','TB Patient',63),(54,'Antonio Santos Aquino','TB064','e10adc3949ba59abbe56e057f20f883e','TB Patient',64),(55,'Ramon Aquino Flores','TB065','e10adc3949ba59abbe56e057f20f883e','TB Patient',65),(56,'Michael Navarro Mendoza','TB066','e10adc3949ba59abbe56e057f20f883e','TB Patient',66),(57,'John Mendoza Dela Cruz','TB067','e10adc3949ba59abbe56e057f20f883e','TB Patient',67),(58,'Mark Garcia Mercado','TB068','e10adc3949ba59abbe56e057f20f883e','TB Patient',68),(59,'Daniel Santos Cabrera','TB069','e10adc3949ba59abbe56e057f20f883e','TB Patient',69),(60,'Carlo Aquino Villanueva','TB070','e10adc3949ba59abbe56e057f20f883e','TB Patient',70),(61,'Miguel Navarro Castillo','TB071','e10adc3949ba59abbe56e057f20f883e','TB Patient',71),(62,'Jose Mendoza Bautista','TB072','e10adc3949ba59abbe56e057f20f883e','TB Patient',72),(63,'Pedro Garcia Garcia','TB073','e10adc3949ba59abbe56e057f20f883e','TB Patient',73),(64,'Juan Santos Santos','TB074','e10adc3949ba59abbe56e057f20f883e','TB Patient',74),(65,'Edgar Navarro Rivera','TB075','e10adc3949ba59abbe56e057f20f883e','TB Patient',75),(66,'Rogelio Aquino Gonzales','TB076','e10adc3949ba59abbe56e057f20f883e','TB Patient',76),(67,'Jerome Mendoza Ramos','TB077','e10adc3949ba59abbe56e057f20f883e','TB Patient',77),(68,'Ryan Garcia Navarro','TB078','e10adc3949ba59abbe56e057f20f883e','TB Patient',78),(69,'Jayson Santos Torres','TB079','e10adc3949ba59abbe56e057f20f883e','TB Patient',79),(70,'Kevin Aquino Reyes','TB080','e10adc3949ba59abbe56e057f20f883e','TB Patient',80),(71,'Christian Navarro Soriano','TB081','e10adc3949ba59abbe56e057f20f883e','TB Patient',81),(72,'Paolo Mendoza Fernandez','TB082','e10adc3949ba59abbe56e057f20f883e','TB Patient',82),(73,'Francis Garcia Manalo','TB083','e10adc3949ba59abbe56e057f20f883e','TB Patient',83),(74,'Antonio Santos Aquino','TB084','e10adc3949ba59abbe56e057f20f883e','TB Patient',84),(75,'Ramon Aquino Flores','TB085','e10adc3949ba59abbe56e057f20f883e','TB Patient',85),(76,'Michael Navarro Mendoza','TB086','e10adc3949ba59abbe56e057f20f883e','TB Patient',86),(77,'John Mendoza Dela Cruz','TB087','e10adc3949ba59abbe56e057f20f883e','TB Patient',87),(78,'Mark Garcia Mercado','TB088','e10adc3949ba59abbe56e057f20f883e','TB Patient',88),(79,'Daniel Santos Cabrera','TB089','e10adc3949ba59abbe56e057f20f883e','TB Patient',89),(80,'Carlo Aquino Villanueva','TB090','e10adc3949ba59abbe56e057f20f883e','TB Patient',90),(81,'Miguel Navarro Castillo','TB091','e10adc3949ba59abbe56e057f20f883e','TB Patient',91),(82,'Jose Mendoza Bautista','TB092','e10adc3949ba59abbe56e057f20f883e','TB Patient',92),(83,'Pedro Garcia Garcia','TB093','e10adc3949ba59abbe56e057f20f883e','TB Patient',93),(84,'Juan Santos Santos','TB094','e10adc3949ba59abbe56e057f20f883e','TB Patient',94),(85,'Edgar Navarro Rivera','TB095','e10adc3949ba59abbe56e057f20f883e','TB Patient',95),(86,'Rogelio Aquino Gonzales','TB096','e10adc3949ba59abbe56e057f20f883e','TB Patient',96),(87,'Jerome Mendoza Ramos','TB097','e10adc3949ba59abbe56e057f20f883e','TB Patient',97),(88,'Ryan Garcia Navarro','TB098','e10adc3949ba59abbe56e057f20f883e','TB Patient',98),(89,'Jayson Santos Torres','TB099','e10adc3949ba59abbe56e057f20f883e','TB Patient',99),(90,'Kevin Aquino Reyes','TB100','e10adc3949ba59abbe56e057f20f883e','TB Patient',100),(91,'Christian Navarro Soriano','TB101','e10adc3949ba59abbe56e057f20f883e','TB Patient',101),(92,'Angela Torres Garcia','TB003','e10adc3949ba59abbe56e057f20f883e','TB Patient',118),(93,'Michael Dela Cruz Navarro','TB004','e10adc3949ba59abbe56e057f20f883e','TB Patient',119),(94,'Christine Mendoza Flores','TB005','e10adc3949ba59abbe56e057f20f883e','TB Patient',120),(95,'Robert Aquino Ramos','TB006','e10adc3949ba59abbe56e057f20f883e','TB Patient',121),(96,'Janine Santos Castillo','TB007','e10adc3949ba59abbe56e057f20f883e','TB Patient',122),(97,'Daniel Mercado Rivera','TB008','e10adc3949ba59abbe56e057f20f883e','TB Patient',123),(98,'Rosemarie Bautista Gonzales','TB009','e10adc3949ba59abbe56e057f20f883e','TB Patient',124),(99,'Kevin Soriano Villanueva','TB010','e10adc3949ba59abbe56e057f20f883e','TB Patient',125),(100,'Anne Garcia Reyes','TB011','e10adc3949ba59abbe56e057f20f883e','TB Patient',126),(101,'Jerome Flores Mendoza','TB012','e10adc3949ba59abbe56e057f20f883e','TB Patient',127),(102,'Patricia Navarro Aquino','TB013','e10adc3949ba59abbe56e057f20f883e','TB Patient',128),(103,'Mark Torres Cabrera','TB014','e10adc3949ba59abbe56e057f20f883e','TB Patient',129),(104,'jessica anuengo','TB102','$2y$10$ls.Wp7cDMar0vRUcpc9nY.23m.Up1xZ2MCcA9ndAm/.pZt/2.bCKq','TB Patient',130);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-28 10:13:24


--
-- Extended clinical tables for TB CareLink
--

CREATE TABLE IF NOT EXISTS `treatment_medications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `treatment_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `dosage` varchar(150) DEFAULT NULL,
  `phase` varchar(60) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tm_treatment` (`treatment_id`),
  KEY `idx_tm_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `treatment_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `treatment_id` int(11) DEFAULT NULL,
  `month_number` tinyint(4) NOT NULL,
  `phase` enum('Intensive','Continuation') NOT NULL DEFAULT 'Intensive',
  `scheduled_date` date NOT NULL,
  `regimen` varchar(100) NOT NULL,
  `status` enum('Pending','Completed','Missed') NOT NULL DEFAULT 'Pending',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_ts_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `daily_medication_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `medicine_name` varchar(150) NOT NULL,
  `dosage` varchar(150) DEFAULT NULL,
  `taken` tinyint(1) NOT NULL DEFAULT 1,
  `taken_at` datetime DEFAULT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_patient_date_med` (`patient_id`, `log_date`, `medicine_name`),
  KEY `idx_dml_patient_date` (`patient_id`, `log_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE IF NOT EXISTS `patient_documents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `patient_id` int(11) NOT NULL,
  `treatment_id` int(11) DEFAULT NULL,
  `doc_type` varchar(80) NOT NULL DEFAULT 'Other',
  `title` varchar(200) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `uploaded_by` varchar(50) NOT NULL DEFAULT 'Patient',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pd_patient` (`patient_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
