-- MySQL dump 10.13  Distrib 8.4.11, for Linux (aarch64)
--
-- Host: localhost    Database: warehouse_system
-- ------------------------------------------------------
-- Server version	8.4.11

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint unsigned DEFAULT NULL,
  `resource_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resource_id` bigint unsigned NOT NULL,
  `action` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `before_data` json DEFAULT NULL,
  `after_data` json DEFAULT NULL,
  `request_id` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  KEY `ix_audit_logs_1` (`resource_type`,`resource_id`,`created_at`),
  KEY `fk_audit_logs_actor_id` (`actor_id`),
  CONSTRAINT `fk_audit_logs_actor_id` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_1` (`code`),
  UNIQUE KEY `uq_categories_2` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'NVL','Nguyên vật liệu',NULL,1,'2026-10-09 02:42:05.551510','2026-10-09 02:42:05.551510'),(2,'TP','Thành phẩm',NULL,1,'2026-10-09 02:42:05.551918','2026-10-09 02:42:05.551918'),(3,'BAO-BI','Bao bì','Danh mục mẫu phục vụ kiểm thử giao diện',1,'2026-10-09 02:42:05.558538','2026-10-09 02:42:05.558538'),(4,'PHU-KIEN','Phụ kiện','Danh mục mẫu phục vụ kiểm thử giao diện',1,'2026-10-09 02:42:05.558712','2026-10-09 02:42:05.558712');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `customers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_1` (`user_id`),
  UNIQUE KEY `uq_customers_2` (`code`),
  CONSTRAINT `fk_customers_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,1,'KH-customer','Khách hàng',NULL,NULL,'2026-10-09 02:42:05.543790','2026-10-09 02:42:05.543790'),(2,10,'KH-customer2','Khách hàng thứ hai',NULL,NULL,'2026-10-09 02:42:05.549751','2026-10-09 02:42:05.549751');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `idempotency_records`
--

DROP TABLE IF EXISTS `idempotency_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `idempotency_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `operation` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `idempotency_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `response_status` smallint NOT NULL,
  `response_body` json NOT NULL,
  `expires_at` datetime(6) NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_idempotency_records_1` (`user_id`,`operation`,`idempotency_key`),
  CONSTRAINT `fk_idempotency_records_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `idempotency_records`
--

LOCK TABLES `idempotency_records` WRITE;
/*!40000 ALTER TABLE `idempotency_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `idempotency_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `items`
--

DROP TABLE IF EXISTS `items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `unit_id` bigint unsigned NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `kind` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `reference_price` decimal(19,4) NOT NULL,
  `is_sample` tinyint(1) NOT NULL,
  `image_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_published` tinyint(1) NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `version` int NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_items_1` (`code`),
  UNIQUE KEY `uq_items_2` (`category_id`,`name`),
  KEY `fk_items_unit_id` (`unit_id`),
  CONSTRAINT `fk_items_category_id` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_items_unit_id` FOREIGN KEY (`unit_id`) REFERENCES `units` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ck_items_1` CHECK ((`kind` in (_utf8mb4'MATERIAL',_utf8mb4'FINISHED_PRODUCT'))),
  CONSTRAINT `ck_items_2` CHECK ((`reference_price` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `items`
--

LOCK TABLES `items` WRITE;
/*!40000 ALTER TABLE `items` DISABLE KEYS */;
INSERT INTO `items` VALUES (1,1,1,'NVL-001','Thép tấm','MATERIAL',NULL,25000.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.557284','2026-10-09 02:42:05.557284'),(2,2,2,'TP-001','Kệ kho tiêu chuẩn','FINISHED_PRODUCT',NULL,1250000.0000,1,NULL,1,1,1,'2026-10-09 02:42:05.557470','2026-10-09 02:42:05.557470'),(3,1,3,'NVL-002','Thép hộp 40 × 40','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',85000.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.562066','2026-10-09 02:42:05.562066'),(4,1,1,'NVL-003','Sơn tĩnh điện','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',120000.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.562771','2026-10-09 02:42:05.562771'),(5,4,2,'PK-001','Bu lông M8','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',2500.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.563086','2026-10-09 02:42:05.563086'),(6,4,4,'PK-002','Bộ chân tăng chỉnh','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',45000.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.563298','2026-10-09 02:42:05.563298'),(7,3,2,'BB-001','Thùng carton đóng kệ','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',18000.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.563571','2026-10-09 02:42:05.563571'),(8,3,5,'BB-002','Hộp phụ kiện','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',5000.0000,0,NULL,1,1,1,'2026-10-09 02:42:05.564404','2026-10-09 02:42:05.564404'),(9,2,2,'TP-002','Kệ kho 4 tầng','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',1850000.0000,1,NULL,1,1,1,'2026-10-09 02:42:05.564734','2026-10-09 02:42:05.564734'),(10,2,2,'TP-003','Bàn thao tác cơ khí','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',3200000.0000,1,NULL,1,1,1,'2026-10-09 02:42:05.564933','2026-10-09 02:42:05.564933'),(11,2,2,'TP-004','Xe đẩy hàng 2 tầng','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',2100000.0000,1,NULL,1,1,1,'2026-10-09 02:42:05.565185','2026-10-09 02:42:05.565185'),(12,2,2,'TP-005','Kệ thử nghiệm nội bộ','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',0.0000,1,NULL,0,1,1,'2026-10-09 02:42:05.565380','2026-10-09 02:42:05.565380'),(13,1,1,'NVL-004','Vật liệu mẫu ngừng sử dụng','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',10000.0000,0,NULL,0,0,1,'2026-10-09 02:42:05.565682','2026-10-09 02:42:05.565682');
/*!40000 ALTER TABLE `items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `attempt_key` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `window_start` bigint unsigned NOT NULL,
  `attempts` int unsigned NOT NULL,
  PRIMARY KEY (`attempt_key`),
  KEY `ix_login_attempts_window` (`window_start`),
  CONSTRAINT `login_attempts_chk_1` CHECK ((`attempts` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `resource_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `resource_id` bigint unsigned NOT NULL,
  `read_at` datetime(6) DEFAULT NULL,
  `business_key` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_notifications_1` (`user_id`,`business_key`),
  KEY `ix_notifications_1` (`user_id`,`read_at`,`created_at`),
  CONSTRAINT `fk_notifications_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,1,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',1,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.544575','2026-10-09 02:42:05.544575'),(2,2,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',2,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.545323','2026-10-09 02:42:05.545323'),(3,3,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',3,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.546014','2026-10-09 02:42:05.546014'),(4,4,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',4,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.546526','2026-10-09 02:42:05.546526'),(5,5,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',5,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.547042','2026-10-09 02:42:05.547042'),(6,6,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',6,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.547481','2026-10-09 02:42:05.547481'),(7,7,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',7,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.547843','2026-10-09 02:42:05.547843'),(8,8,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',8,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.548744','2026-10-09 02:42:05.548744'),(9,9,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',9,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.549235','2026-10-09 02:42:05.549235'),(10,10,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',10,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.549950','2026-10-09 02:42:05.549950'),(11,11,'Chào mừng đến hệ thống','Bạn có thể sử dụng các chức năng theo vai trò được cấp.','users',11,NULL,'foundation-welcome-v1','2026-10-09 02:42:05.550686','2026-10-09 02:42:05.550686');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_1` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'CUSTOMER','Khách hàng','2026-10-09 02:42:05.191447','2026-10-09 02:42:05.191447'),(2,'PLANNER','Lập kế hoạch','2026-10-09 02:42:05.192264','2026-10-09 02:42:05.192264'),(3,'PURCHASER','Mua hàng','2026-10-09 02:42:05.193457','2026-10-09 02:42:05.193457'),(4,'WAREHOUSE_MANAGER','Quản lý kho','2026-10-09 02:42:05.194155','2026-10-09 02:42:05.194155'),(5,'WAREHOUSE_STAFF','Nhân viên kho','2026-10-09 02:42:05.194760','2026-10-09 02:42:05.194760'),(6,'QC_INSPECTOR','QC/AC','2026-10-09 02:42:05.195344','2026-10-09 02:42:05.195344'),(7,'STOCKTAKER','Ban kiểm kê','2026-10-09 02:42:05.195923','2026-10-09 02:42:05.195923'),(8,'WORKSHOP_OWNER','Chủ xưởng','2026-10-09 02:42:05.196667','2026-10-09 02:42:05.196667'),(9,'DIRECTOR','Giám đốc','2026-10-09 02:42:05.197258','2026-10-09 02:42:05.197258');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schema_migrations`
--

DROP TABLE IF EXISTS `schema_migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `schema_migrations` (
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `checksum` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applied_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schema_migrations`
--

LOCK TABLES `schema_migrations` WRITE;
/*!40000 ALTER TABLE `schema_migrations` DISABLE KEYS */;
INSERT INTO `schema_migrations` VALUES ('001_foundation.sql','0416612b4c292c506c312ca9f83fca97b24717f71dfb09bc250835682772924a','2026-10-09 02:42:05.187671');
/*!40000 ALTER TABLE `schema_migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `session_id` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` bigint unsigned NOT NULL,
  `data` json NOT NULL,
  PRIMARY KEY (`session_id`),
  KEY `ix_sessions_expiry` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('y6ldNTpRJbLR4eQZzB_NyPgdTuppvS3W',1791515743759,'{\"csrf\": \"290929c5ef9c8dfc8907553501d61984e5f0fba70e9460bd\", \"cookie\": {\"path\": \"/\", \"secure\": false, \"expires\": \"2026-10-09T03:15:43.713Z\", \"httpOnly\": true, \"sameSite\": \"lax\", \"originalMaxAge\": 1800000}}');
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suppliers`
--

DROP TABLE IF EXISTS `suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tax_code` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_suppliers_1` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suppliers`
--

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
INSERT INTO `suppliers` VALUES (1,'NCC-01','Công ty Nguyên liệu Việt',NULL,NULL,NULL,NULL,1,'2026-10-09 02:42:05.555526','2026-10-09 02:42:05.555526'),(2,'NCC-02','Nhà cung cấp Bao bì Minh An',NULL,'ncc-02@example.test','Địa chỉ minh họa — không phải thông tin giao dịch thật',NULL,1,'2026-10-09 02:42:05.560710','2026-10-09 02:42:05.560710'),(3,'NCC-03','Nhà cung cấp Phụ kiện Đông Nam',NULL,'ncc-03@example.test','Địa chỉ minh họa — không phải thông tin giao dịch thật',NULL,1,'2026-10-09 02:42:05.561000','2026-10-09 02:42:05.561000'),(4,'NCC-04','Nhà cung cấp Sơn và Vật tư Thành Công',NULL,'ncc-04@example.test','Địa chỉ minh họa — không phải thông tin giao dịch thật',NULL,1,'2026-10-09 02:42:05.561148','2026-10-09 02:42:05.561148');
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `units`
--

DROP TABLE IF EXISTS `units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_units_1` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `units`
--

LOCK TABLES `units` WRITE;
/*!40000 ALTER TABLE `units` DISABLE KEYS */;
INSERT INTO `units` VALUES (1,'UNI-0001','kg','2026-10-09 02:42:05.552703','2026-10-09 02:42:05.552703'),(2,'UNI-0002','cái','2026-10-09 02:42:05.553437','2026-10-09 02:42:05.553437'),(3,'M','mét','2026-10-09 02:42:05.558138','2026-10-09 02:42:05.558138'),(4,'BO','bộ','2026-10-09 02:42:05.558219','2026-10-09 02:42:05.558219'),(5,'HOP','hộp','2026-10-09 02:42:05.558277','2026-10-09 02:42:05.558277');
/*!40000 ALTER TABLE `units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_roles`
--

DROP TABLE IF EXISTS `user_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_roles_1` (`user_id`,`role_id`),
  KEY `fk_user_roles_role_id` (`role_id`),
  CONSTRAINT `fk_user_roles_role_id` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_user_roles_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_roles`
--

LOCK TABLES `user_roles` WRITE;
/*!40000 ALTER TABLE `user_roles` DISABLE KEYS */;
INSERT INTO `user_roles` VALUES (1,1,1,'2026-10-09 02:42:05.543338','2026-10-09 02:42:05.543338'),(2,2,2,'2026-10-09 02:42:05.545090','2026-10-09 02:42:05.545090'),(3,3,3,'2026-10-09 02:42:05.545827','2026-10-09 02:42:05.545827'),(4,4,4,'2026-10-09 02:42:05.546392','2026-10-09 02:42:05.546392'),(5,5,5,'2026-10-09 02:42:05.546928','2026-10-09 02:42:05.546928'),(6,6,6,'2026-10-09 02:42:05.547396','2026-10-09 02:42:05.547396'),(7,7,7,'2026-10-09 02:42:05.547743','2026-10-09 02:42:05.547743'),(8,8,8,'2026-10-09 02:42:05.548131','2026-10-09 02:42:05.548131'),(9,9,9,'2026-10-09 02:42:05.549085','2026-10-09 02:42:05.549085'),(10,10,1,'2026-10-09 02:42:05.549611','2026-10-09 02:42:05.549611'),(11,11,5,'2026-10-09 02:42:05.550438','2026-10-09 02:42:05.550438');
/*!40000 ALTER TABLE `user_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(254) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_login_count` int NOT NULL,
  `locked_until` datetime(6) DEFAULT NULL,
  `session_version` int NOT NULL,
  `version` int NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_1` (`username`),
  UNIQUE KEY `uq_users_2` (`email`),
  CONSTRAINT `ck_users_1` CHECK ((`status` in (_utf8mb4'ACTIVE',_utf8mb4'LOCKED'))),
  CONSTRAINT `ck_users_2` CHECK ((`failed_login_count` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'customer','b707d1c4ec76ca80b76971dd07ceaf5c:3b494604abcb32b5427ea2c431a4c24499cc7d7a99f7d652a12662e261dfbd5fa5f55458ebc7c4391a9ac82f9e781589d1360dc7d120f6bdf3bf7f357b218fa0','Khách hàng',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.542571','2026-10-09 02:42:05.542571'),(2,'planner','b7da74d63a3b07bccef0892d6c02f199:289abb7638e7f5092c7a398754899efcc03f43526189ab6470ff8ea9d910b39bd5f736467a58cf930e849e582e03ac3463314e4ce73710417d89699dafe428f8','Lập kế hoạch',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.544749','2026-10-09 02:42:05.544749'),(3,'purchaser','4be1aba6beff4dd8cd1396f710a2e44e:73a4cbd8a8160a4dbf11a7cec921504dc869bae74a7f0a70035d7cc4904c2664a9e26717a18957446eb028837c667d5d9c186eea123827d25d84eb17796369cf','Mua hàng',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.545552','2026-10-09 02:42:05.545552'),(4,'manager','e82b7788e97e51b457840481a1a888b2:9fa8768e2548370a8b0b5d7ea9e1c11e2317b328b813a13f5ee8d24fd5de2e63f8bfca2de38e52840c6c3fb393d501c18df185d161b02916376da13bcddeb527','Quản lý kho',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.546165','2026-10-09 02:42:05.546165'),(5,'staff','923c7de3ce6b5d9f47c6609103cb12ca:1a610088eeff4c4b6dfa11cba1a5bcec6fb4d1c8113da966dbff4f39b613892a1ac252848c83e0cfd0fe005bec9eded70147c1388999a4d970f5a12253db8fa2','Nhân viên kho',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.546672','2026-10-09 02:42:05.546672'),(6,'qc','9454c2505bee086ad339a451c32ff610:6503c4d5139209a70cf154434b7209c2bef3686d323b935ebe1efa77780efa1848bcc709ad14ab8330fc8bf40d76ae40410d606101706dfd18caa3edc6e0054f','Kiểm tra QC/AC',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.547168','2026-10-09 02:42:05.547168'),(7,'stocktaker','c01fc828780afc99df765f1ee4a7c19e:c7adb91c8dd57dfec6d9478572c6f143dd27c0f44c7ad5f3c3447cde068b6a8ef938e25cd146f0bf16e8a1c0efa7a6f159fc04868420ff272fd742043c7855f3','Ban kiểm kê',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.547552','2026-10-09 02:42:05.547552'),(8,'workshop','c48b7c41b019f3e28432a40a3a9a49f1:c1f9e0870a159ba6537eaebbbc662da1db003c125a2195face364e1f4a2642457f7262043d6e3c8e1fb31f668e5348d451f7d90f2421569c4ffbbed5b01947b7','Chủ xưởng',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.547917','2026-10-09 02:42:05.547917'),(9,'director','b52b665c918616d4e6a260d12a708b5b:cc587c005ba872a00b8b2078443a88716874a9a5417e1b421b9ccfeb2a1c326c9ee2cbe658b8308b3ca7fe1d61c77852d42760ac729d36fb154becebe57ed634','Giám đốc',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.548824','2026-10-09 02:42:05.548824'),(10,'customer2','2a5f2f640ae4796e425b2a9020dc82e8:0541a406e87704564c318c1f6a7dd3b47d9569377a0b4803d54282a27883c89f2835e0b98aa4bd4c31d639e9ea99e0bc1bdde1dbb5d32ee27d4f85aa943206fc','Khách hàng thứ hai',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.549327','2026-10-09 02:42:05.549327'),(11,'staff2','30d13d7ff1e37af8d1fb90db9e412e38:b28e2e93c3c710789464f258afffc028e09674ba975b9c90437f733b6669b2973c1023895739efd2811fbb7fd23bb23ea00e03be8536db821d08cc1c834f8aa2','Nhân viên kho 2',NULL,'ACTIVE',0,NULL,1,1,'2026-10-09 02:42:05.550138','2026-10-09 02:42:05.550138');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouse_locations`
--

DROP TABLE IF EXISTS `warehouse_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouse_locations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `warehouse_id` bigint unsigned NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_warehouse_locations_1` (`warehouse_id`,`code`),
  CONSTRAINT `fk_warehouse_locations_warehouse_id` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouse_locations`
--

LOCK TABLES `warehouse_locations` WRITE;
/*!40000 ALTER TABLE `warehouse_locations` DISABLE KEYS */;
INSERT INTO `warehouse_locations` VALUES (1,1,'A-01','Kệ A · Ô 01',1,'2026-10-09 02:42:05.556158','2026-10-09 02:42:05.556158'),(2,2,'B-01','Kệ B · Ô 01',1,'2026-10-09 02:42:05.556286','2026-10-09 02:42:05.556286'),(3,1,'A-02','Kệ A · Ô 02',1,'2026-10-09 02:42:05.559532','2026-10-09 02:42:05.559532'),(4,1,'A-03','Kệ A · Ô 03',1,'2026-10-09 02:42:05.559736','2026-10-09 02:42:05.559736'),(5,2,'B-02','Kệ B · Ô 02',1,'2026-10-09 02:42:05.559870','2026-10-09 02:42:05.559870'),(6,3,'C-01','Kệ C · Ô 01',1,'2026-10-09 02:42:05.560050','2026-10-09 02:42:05.560050'),(7,3,'C-02','Kệ C · Ô 02',1,'2026-10-09 02:42:05.560283','2026-10-09 02:42:05.560283');
/*!40000 ALTER TABLE `warehouse_locations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `warehouses`
--

DROP TABLE IF EXISTS `warehouses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `warehouses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_warehouses_1` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `warehouses`
--

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
INSERT INTO `warehouses` VALUES (1,'KHO-01','Kho trung tâm',NULL,1,'2026-10-09 02:42:05.554623','2026-10-09 02:42:05.554623'),(2,'KHO-02','Kho thành phẩm',NULL,1,'2026-10-09 02:42:05.554871','2026-10-09 02:42:05.554871'),(3,'KHO-03','Kho bao bì và phụ kiện','Khu công nghiệp Sóng Thần, Bình Dương (địa chỉ mẫu)',1,'2026-10-09 02:42:05.559072','2026-10-09 02:42:05.559072');
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workshop_users`
--

DROP TABLE IF EXISTS `workshop_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `workshop_users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `workshop_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_workshop_users_1` (`workshop_id`,`user_id`),
  KEY `fk_workshop_users_user_id` (`user_id`),
  CONSTRAINT `fk_workshop_users_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `fk_workshop_users_workshop_id` FOREIGN KEY (`workshop_id`) REFERENCES `workshops` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workshop_users`
--

LOCK TABLES `workshop_users` WRITE;
/*!40000 ALTER TABLE `workshop_users` DISABLE KEYS */;
INSERT INTO `workshop_users` VALUES (1,1,8,'2026-10-09 02:42:05.548661','2026-10-09 02:42:05.548661');
/*!40000 ALTER TABLE `workshop_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workshops`
--

DROP TABLE IF EXISTS `workshops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `workshops` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `updated_at` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_workshops_1` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workshops`
--

LOCK TABLES `workshops` WRITE;
/*!40000 ALTER TABLE `workshops` DISABLE KEYS */;
INSERT INTO `workshops` VALUES (1,'XUONG-01','Xưởng sản xuất 1',NULL,1,'2026-10-09 02:42:05.540854','2026-10-09 02:42:05.540854'),(2,'XUONG-02','Xưởng gia công và lắp ráp','Địa chỉ xưởng mẫu',1,'2026-10-09 02:42:05.561425','2026-10-09 02:42:05.561425');
/*!40000 ALTER TABLE `workshops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'warehouse_system'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-10-09  3:04:53
