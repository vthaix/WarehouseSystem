-- MySQL dump 10.13  Distrib 8.4.11, for Linux (aarch64)
--
-- Host: localhost    Database: warehouse_db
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
-- Current Database: `warehouse_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `warehouse_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `warehouse_db`;

--
-- Table structure for table `BanBaoCaoSanXuat`
--

DROP TABLE IF EXISTS `BanBaoCaoSanXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `BanBaoCaoSanXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaKeHoachSanXuat` bigint unsigned NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayGui` datetime(6) DEFAULT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `LoaiBaoCao` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'SAN_XUAT',
  `NgayHoanThanh` date DEFAULT NULL,
  `MaThanhPhamCu` bigint unsigned DEFAULT NULL,
  `MucDichBaoCao` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PhanTramTienDo` decimal(5,2) DEFAULT NULL,
  `GuiBoPhanLapKeHoach` tinyint(1) NOT NULL DEFAULT '0',
  `XacNhanHoanTat` tinyint(1) DEFAULT NULL,
  `KieuThanhPham` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'FINAL',
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_BaoCaoSanXuat_1` (`Ma`),
  UNIQUE KEY `MaThanhPhamCu` (`MaThanhPhamCu`),
  KEY `KhoaNgoai_BaoCaoSanXuat_MaKeHoachSanXuat` (`MaKeHoachSanXuat`),
  KEY `KhoaNgoai_BaoCaoSanXuat_MaNguoiTao` (`MaNguoiTao`),
  CONSTRAINT `KhoaNgoai_BaoCaoSanXuat_MaKeHoachSanXuat` FOREIGN KEY (`MaKeHoachSanXuat`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_BaoCaoSanXuat_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `BanBaoCaoSanXuat_chk_1` CHECK ((`LoaiBaoCao` in (_utf8mb4'SAN_XUAT',_utf8mb4'THANH_PHAM'))),
  CONSTRAINT `BanBaoCaoSanXuat_chk_2` CHECK (((`MucDichBaoCao` is null) or (`MucDichBaoCao` in (_utf8mb4'NHU_CAU',_utf8mb4'TIEN_DO',_utf8mb4'SU_CO')))),
  CONSTRAINT `BanBaoCaoSanXuat_chk_3` CHECK (((`PhanTramTienDo` is null) or (`PhanTramTienDo` between 0 and 100))),
  CONSTRAINT `BanBaoCaoSanXuat_chk_4` CHECK ((`TrangThai` in (_utf8mb4'DRAFT',_utf8mb4'SUBMITTED')))
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `BanBaoCaoSanXuat`
--

LOCK TABLES `BanBaoCaoSanXuat` WRITE;
/*!40000 ALTER TABLE `BanBaoCaoSanXuat` DISABLE KEYS */;
INSERT INTO `BanBaoCaoSanXuat` VALUES (2,'BCSX-KHACHHANG-01',4,9,'Đối chiếu nguyên vật liệu kế hoạch KHSX-KHACHHANG-01: còn thiếu nguyên vật liệu.','SUBMITTED','2026-11-04 07:09:12.548223',2,'2026-11-04 07:09:05.832949','2026-11-04 07:09:12.548223','SAN_XUAT',NULL,NULL,'NHU_CAU',NULL,1,NULL,'FINAL'),(3,'BCSX-KHACHHANG-02',5,9,'Đối chiếu nguyên vật liệu kế hoạch KHSX-KHACHHANG-04: còn thiếu nguyên vật liệu.\n![Ảnh báo cáo](/images/production-reports/1d4c001e-7f5d-487c-b75a-c63ed858c3d4.png)\n','SUBMITTED','2026-11-04 08:24:59.143633',2,'2026-11-04 08:24:54.495722','2026-11-04 08:24:59.143633','SAN_XUAT',NULL,NULL,'NHU_CAU',NULL,1,NULL,'FINAL'),(4,'BCSX-KHACHHANG-03',7,9,'Đối chiếu nguyên vật liệu kế hoạch KHSX-KHACHHANG-05-02: còn thiếu nguyên vật liệu.','SUBMITTED','2026-11-24 09:32:49.030534',2,'2026-11-24 09:31:19.728684','2026-11-24 09:32:49.030534','SAN_XUAT',NULL,NULL,'NHU_CAU',NULL,1,NULL,'FINAL');
/*!40000 ALTER TABLE `BanBaoCaoSanXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `BanDeXuatXuLyNgoaiLe`
--

DROP TABLE IF EXISTS `BanDeXuatXuLyNgoaiLe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `BanDeXuatXuLyNgoaiLe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Kieu` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaChiTietKiemTraChatLuong` bigint unsigned DEFAULT NULL,
  `MaChiTietKiemKe` bigint unsigned DEFAULT NULL,
  `MaXuong` bigint unsigned DEFAULT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `HanhDong` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `LyDo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `GhiChuXuLy` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNguoiDuyet` bigint unsigned DEFAULT NULL,
  `NgayDuyet` datetime(6) DEFAULT NULL,
  `LyDoTuChoi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgayApDung` datetime(6) DEFAULT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_DeXuatXuLy_1` (`Ma`),
  KEY `KhoaNgoai_DeXuatXuLy_MaChiTietKiemKe` (`MaChiTietKiemKe`),
  KEY `KhoaNgoai_DeXuatXuLy_MaChiTietKiemTraChatLuong` (`MaChiTietKiemTraChatLuong`),
  KEY `KhoaNgoai_DeXuatXuLy_MaNguoiDuyet` (`MaNguoiDuyet`),
  KEY `KhoaNgoai_DeXuatXuLy_MaNguoiTao` (`MaNguoiTao`),
  KEY `FK_DeXuatXuLy_Xuong` (`MaXuong`),
  CONSTRAINT `FK_DeXuatXuLy_Xuong` FOREIGN KEY (`MaXuong`) REFERENCES `Xuong` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_DeXuatXuLy_MaChiTietKiemKe` FOREIGN KEY (`MaChiTietKiemKe`) REFERENCES `ChiTietPhieuKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DeXuatXuLy_MaChiTietKiemTraChatLuong` FOREIGN KEY (`MaChiTietKiemTraChatLuong`) REFERENCES `ChiTietKetQuaKiemTraQCAC` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DeXuatXuLy_MaNguoiDuyet` FOREIGN KEY (`MaNguoiDuyet`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DeXuatXuLy_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `BanDeXuatXuLyNgoaiLe_chk_1` CHECK ((`SoLuong` > 0)),
  CONSTRAINT `BanDeXuatXuLyNgoaiLe_chk_4` CHECK ((`TrangThai` in (_utf8mb4'PENDING_APPROVAL',_utf8mb4'APPROVED',_utf8mb4'REJECTED',_utf8mb4'APPLIED'))),
  CONSTRAINT `CK_NgoaiLe_HanhDong006` CHECK ((`HanhDong` in (_utf8mb4'ADJUST_TO_ACTUAL',_utf8mb4'SCRAP',_utf8mb4'RETURN_SUPPLIER',_utf8mb4'RELEASE',_utf8mb4'QUARANTINE'))),
  CONSTRAINT `CK_NgoaiLe_Loai005` CHECK ((`Kieu` in (_utf8mb4'QC_FAILURE',_utf8mb4'STOCKTAKE_DIFFERENCE',_utf8mb4'QUARANTINE_DISPOSITION'))),
  CONSTRAINT `CK_NgoaiLe_Nguon005` CHECK ((((`Kieu` in (_utf8mb4'QC_FAILURE',_utf8mb4'QUARANTINE_DISPOSITION')) and (`MaChiTietKiemTraChatLuong` is not null) and (`MaChiTietKiemKe` is null)) or ((`Kieu` = _utf8mb4'STOCKTAKE_DIFFERENCE') and (`MaChiTietKiemTraChatLuong` is null) and (`MaChiTietKiemKe` is not null))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `BanDeXuatXuLyNgoaiLe`
--

LOCK TABLES `BanDeXuatXuLyNgoaiLe` WRITE;
/*!40000 ALTER TABLE `BanDeXuatXuLyNgoaiLe` DISABLE KEYS */;
/*!40000 ALTER TABLE `BanDeXuatXuLyNgoaiLe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `BaoCaoSanXuat`
--

DROP TABLE IF EXISTS `BaoCaoSanXuat`;
/*!50001 DROP VIEW IF EXISTS `BaoCaoSanXuat`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `BaoCaoSanXuat` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `Ma`,
 1 AS `MaKeHoachSanXuat`,
 1 AS `MaNguoiTao`,
 1 AS `GhiChu`,
 1 AS `TrangThai`,
 1 AS `NgayGui`,
 1 AS `PhienBan`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`,
 1 AS `MucDichBaoCao`,
 1 AS `PhanTramTienDo`,
 1 AS `GuiBoPhanLapKeHoach`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `BaoCaoThanhPham`
--

DROP TABLE IF EXISTS `BaoCaoThanhPham`;
/*!50001 DROP VIEW IF EXISTS `BaoCaoThanhPham`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `BaoCaoThanhPham` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `Ma`,
 1 AS `MaKeHoachSanXuat`,
 1 AS `MaNguoiTao`,
 1 AS `GhiChu`,
 1 AS `TrangThai`,
 1 AS `NgayGui`,
 1 AS `PhienBan`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`,
 1 AS `NgayHoanThanh`,
 1 AS `LoaiBaoCao`,
 1 AS `XacNhanHoanTat`,
 1 AS `KieuThanhPham`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `BienBanKiemKe`
--

DROP TABLE IF EXISTS `BienBanKiemKe`;
/*!50001 DROP VIEW IF EXISTS `BienBanKiemKe`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `BienBanKiemKe` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `Ma`,
 1 AS `MaKhoKiemKe`,
 1 AS `MaNguoiTao`,
 1 AS `TrangThai`,
 1 AS `NhanXet`,
 1 AS `NgayGui`,
 1 AS `PhienBan`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `BienDongKho`
--

DROP TABLE IF EXISTS `BienDongKho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `BienDongKho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `MaViTriKho` bigint unsigned NOT NULL,
  `NhomChatLuong` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `BienDongSoLuong` decimal(18,3) NOT NULL,
  `MaChiTietPhieuKho` bigint unsigned DEFAULT NULL,
  `MaDeXuatXuLy` bigint unsigned DEFAULT NULL,
  `MaChiTietKiemKe` bigint unsigned DEFAULT NULL,
  `NgayGhiSo` datetime(6) NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `KhoaNghiepVu` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_BienDongKho_1` (`KhoaNghiepVu`),
  KEY `ChiMuc_BienDongKho_1` (`MaChiTietLo`,`MaViTriKho`,`NgayGhiSo`),
  KEY `ChiMuc_BienDongKho_2` (`NgayGhiSo`),
  KEY `KhoaNgoai_BienDongKho_MaChiTietKiemKe` (`MaChiTietKiemKe`),
  KEY `KhoaNgoai_BienDongKho_MaChiTietPhieuKho` (`MaChiTietPhieuKho`),
  KEY `KhoaNgoai_BienDongKho_MaDeXuatXuLy` (`MaDeXuatXuLy`),
  KEY `KhoaNgoai_BienDongKho_MaNguoiTao` (`MaNguoiTao`),
  KEY `KhoaNgoai_BienDongKho_MaViTriKho` (`MaViTriKho`),
  CONSTRAINT `KhoaNgoai_BienDongKho_MaChiTietKiemKe` FOREIGN KEY (`MaChiTietKiemKe`) REFERENCES `ChiTietPhieuKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_BienDongKho_MaChiTietPhieuKho` FOREIGN KEY (`MaChiTietPhieuKho`) REFERENCES `ChiTietPhieuKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_BienDongKho_MaDeXuatXuLy` FOREIGN KEY (`MaDeXuatXuLy`) REFERENCES `BanDeXuatXuLyNgoaiLe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_BienDongKho_MaLoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_BienDongKho_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_BienDongKho_MaViTriKho` FOREIGN KEY (`MaViTriKho`) REFERENCES `ViTriKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `BienDongKho_chk_1` CHECK ((`BienDongSoLuong` <> 0)),
  CONSTRAINT `BienDongKho_chk_2` CHECK ((`NhomChatLuong` in (_utf8mb4'AVAILABLE',_utf8mb4'QUARANTINE'))),
  CONSTRAINT `BienDongKho_chk_3` CHECK (((((`MaChiTietPhieuKho` is not null) + (`MaDeXuatXuLy` is not null)) + (`MaChiTietKiemKe` is not null)) = 1))
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `BienDongKho`
--

LOCK TABLES `BienDongKho` WRITE;
/*!40000 ALTER TABLE `BienDongKho` DISABLE KEYS */;
INSERT INTO `BienDongKho` VALUES (61,65,11,'AVAILABLE',20.000,61,NULL,NULL,'2026-10-23 02:00:00.000000',6,'DEMO-Q-BOT-SOM','2026-11-04 07:08:04.182360','2026-11-04 07:08:04.182360'),(62,66,11,'AVAILABLE',15.000,62,NULL,NULL,'2026-10-25 02:00:00.000000',6,'DEMO-Q-BOT-CUNG-HAN-1','2026-11-04 07:08:04.184796','2026-11-04 07:08:04.184796'),(63,67,11,'AVAILABLE',15.000,63,NULL,NULL,'2026-10-30 02:00:00.000000',6,'DEMO-Q-BOT-CUNG-HAN-2','2026-11-04 07:08:04.186577','2026-11-04 07:08:04.186577'),(64,68,59,'AVAILABLE',30.000,64,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-BOT-HAN-XA','2026-11-04 07:08:04.188373','2026-11-04 07:08:04.188373'),(65,69,17,'AVAILABLE',10.000,65,NULL,NULL,'2026-10-27 02:00:00.000000',6,'DEMO-Q-BO-SOM','2026-11-04 07:08:04.189858','2026-11-04 07:08:04.189858'),(66,70,17,'AVAILABLE',15.000,66,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-BO-HAN-XA','2026-11-04 07:08:04.191596','2026-11-04 07:08:04.191596'),(67,71,59,'AVAILABLE',4.000,67,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-BOT-BAP','2026-11-04 07:08:04.193122','2026-11-04 07:08:04.193122'),(68,72,59,'AVAILABLE',3.000,68,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-BOT-CACAO','2026-11-04 07:08:04.194434','2026-11-04 07:08:04.194434'),(69,73,73,'AVAILABLE',5.000,69,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-DUONG-CAT','2026-11-04 07:08:04.196154','2026-11-04 07:08:04.196154'),(70,74,73,'AVAILABLE',3.000,70,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-DUONG-BOT','2026-11-04 07:08:04.197758','2026-11-04 07:08:04.197758'),(71,75,73,'AVAILABLE',3.000,71,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-MUOI','2026-11-04 07:08:04.199310','2026-11-04 07:08:04.199310'),(72,76,17,'AVAILABLE',4.000,72,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-SUA-TUOI','2026-11-04 07:08:04.201046','2026-11-04 07:08:04.201046'),(73,77,17,'AVAILABLE',3.000,73,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-SUA-DAC','2026-11-04 07:08:04.202548','2026-11-04 07:08:04.202548'),(74,78,17,'AVAILABLE',12.000,74,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-TRUNG','2026-11-04 07:08:04.203886','2026-11-04 07:08:04.203886'),(75,79,89,'AVAILABLE',500.000,75,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-MEN-NO','2026-11-04 07:08:04.205559','2026-11-04 07:08:04.205559'),(76,80,89,'AVAILABLE',300.000,76,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-BOT-NO','2026-11-04 07:08:04.207133','2026-11-04 07:08:04.207133'),(77,81,23,'AVAILABLE',3.000,77,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-NHAN-DAU-DO','2026-11-04 07:08:04.208486','2026-11-04 07:08:04.208486'),(78,82,23,'AVAILABLE',3.000,78,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-NHAN-DAU-XANH','2026-11-04 07:08:04.209927','2026-11-04 07:08:04.209927'),(79,83,23,'AVAILABLE',2.000,79,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-NHAN-CHOCOLATE','2026-11-04 07:08:04.211299','2026-11-04 07:08:04.211299'),(80,84,23,'AVAILABLE',2.000,80,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-NHAN-MUT-DAU','2026-11-04 07:08:04.212547','2026-11-04 07:08:04.212547'),(81,85,26,'AVAILABLE',3.000,81,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-KEM-WHIPPING','2026-11-04 07:08:04.214123','2026-11-04 07:08:04.214123'),(82,86,26,'AVAILABLE',2.000,82,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-HANH-NHAN','2026-11-04 07:08:04.215588','2026-11-04 07:08:04.215588'),(83,87,26,'AVAILABLE',2.000,83,NULL,NULL,'2026-11-03 02:00:00.000000',6,'DEMO-Q-COM-MAU','2026-11-04 07:08:04.216922','2026-11-04 07:08:04.216922'),(84,88,53,'AVAILABLE',12.000,84,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-HOP-BANH','2026-11-04 07:08:04.218111','2026-11-04 07:08:04.218111'),(85,89,53,'AVAILABLE',20.000,85,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-TUI-BANH','2026-11-04 07:08:04.219824','2026-11-04 07:08:04.219824'),(86,90,53,'AVAILABLE',10.000,86,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-DE-BANH','2026-11-04 07:08:04.221262','2026-11-04 07:08:04.221262'),(87,91,53,'AVAILABLE',20.000,87,NULL,NULL,'2026-11-02 02:00:00.000000',6,'DEMO-Q-TEM-NHAN','2026-11-04 07:08:04.222416','2026-11-04 07:08:04.222416');
/*!40000 ALTER TABLE `BienDongKho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `BoDemMaNghiepVu`
--

DROP TABLE IF EXISTS `BoDemMaNghiepVu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `BoDemMaNghiepVu` (
  `Nhom` varchar(140) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoThuTu` bigint unsigned NOT NULL,
  PRIMARY KEY (`Nhom`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `BoDemMaNghiepVu`
--

LOCK TABLES `BoDemMaNghiepVu` WRITE;
/*!40000 ALTER TABLE `BoDemMaNghiepVu` DISABLE KEYS */;
INSERT INTO `BoDemMaNghiepVu` VALUES ('lot_headers:LO-NVL-BAO-BI-AN-PHUC',2),('lot_headers:LO-NVL-MINH-CHAU',1),('lot_headers:LO-NVL-TAM-ANH',2),('lots:NVL-BAO-BI-AN-PHUC-DE-BANH',1),('lots:NVL-BAO-BI-AN-PHUC-HOP-BANH',2),('lots:NVL-MINH-CHAU-CHOCOLATE',1),('lots:NVL-MINH-CHAU-KEM-WHIPPING',1),('lots:NVL-TAM-ANH-DUONG-CAT',2),('qc_inspections:QC-NVL-BAO-BI-AN-PHUC',3),('qc_inspections:QC-NVL-MINH-CHAU',2),('qc_inspections:QC-NVL-TAM-ANH',2),('stock_requests:YC-NHAP-NVL-AHTOR',2),('stock_requests:YC-XUAT-NVL-AHTOR',2),('stocktakes:DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG',2),('tasks:CV-KIEM-TRA-NGUYEN-VAT-LIEU-NGUYE',2),('tasks:CV-NHAP-AHTOR',2),('tasks:CV-XUAT-AHTOR',7);
/*!40000 ALTER TABLE `BoDemMaNghiepVu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `BoPhan`
--

DROP TABLE IF EXISTS `BoPhan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `BoPhan` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `Ma` (`Ma`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `BoPhan`
--

LOCK TABLES `BoPhan` WRITE;
/*!40000 ALTER TABLE `BoPhan` DISABLE KEYS */;
/*!40000 ALTER TABLE `BoPhan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietBaoCaoSanXuat`
--

DROP TABLE IF EXISTS `ChiTietBaoCaoSanXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietBaoCaoSanXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaBaoCaoSanXuat` bigint unsigned NOT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `SoLuongHienCo` decimal(18,3) DEFAULT NULL,
  `SoLuongCan` decimal(18,3) DEFAULT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `LoaiChiTiet` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NHU_CAU',
  `SoLuong` decimal(18,3) DEFAULT NULL,
  `SoLuongSuDung` decimal(18,3) DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietBaoCaoSanXuat_1` (`MaBaoCaoSanXuat`,`MaMatHang`),
  KEY `KhoaNgoai_ChiTietBaoCaoSanXuat_MaMatHang` (`MaMatHang`),
  CONSTRAINT `KhoaNgoai_ChiTietBaoCaoSanXuat_MaBaoCaoSanXuat` FOREIGN KEY (`MaBaoCaoSanXuat`) REFERENCES `BanBaoCaoSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietBaoCaoSanXuat_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietBaoCaoSanXuat_chk_1` CHECK ((((`LoaiChiTiet` = _utf8mb4'NHU_CAU') and (`SoLuongCan` is not null) and (`SoLuongCan` > 0) and (`SoLuongHienCo` is not null) and (`SoLuongHienCo` >= 0) and (`SoLuong` is null) and (`SoLuongSuDung` is null)) or ((`LoaiChiTiet` = _utf8mb4'THANH_PHAM') and (`SoLuong` is not null) and (`SoLuong` > 0) and (`SoLuongCan` is null) and (`SoLuongHienCo` is null) and (`SoLuongSuDung` is null)) or ((`LoaiChiTiet` = _utf8mb4'NVL_SU_DUNG') and (`SoLuongSuDung` is not null) and (`SoLuongSuDung` > 0) and (`SoLuongCan` is null) and (`SoLuongHienCo` is null) and (`SoLuong` is null)))),
  CONSTRAINT `ChiTietBaoCaoSanXuat_chk_2` CHECK ((`SoLuongHienCo` >= 0)),
  CONSTRAINT `ChiTietBaoCaoSanXuat_chk_3` CHECK ((`SoLuongCan` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietBaoCaoSanXuat`
--

LOCK TABLES `ChiTietBaoCaoSanXuat` WRITE;
/*!40000 ALTER TABLE `ChiTietBaoCaoSanXuat` DISABLE KEYS */;
INSERT INTO `ChiTietBaoCaoSanXuat` VALUES (6,2,1,80.000,22.000,'2026-11-04 07:09:05.834140','2026-11-04 07:09:05.834140','NHU_CAU',NULL,NULL),(7,2,3,5.000,11.000,'2026-11-04 07:09:05.834557','2026-11-04 07:09:05.834557','NHU_CAU',NULL,NULL),(8,2,4,25.000,11.000,'2026-11-04 07:09:05.834905','2026-11-04 07:09:05.834905','NHU_CAU',NULL,NULL),(9,2,30,3.000,55.000,'2026-11-04 07:09:05.835411','2026-11-04 07:09:05.835411','NHU_CAU',NULL,NULL),(10,2,28,2.000,16.500,'2026-11-04 07:09:05.835669','2026-11-04 07:09:05.835669','NHU_CAU',NULL,NULL),(11,2,35,10.000,110.000,'2026-11-04 07:09:05.835941','2026-11-04 07:09:05.835941','NHU_CAU',NULL,NULL),(12,2,8,12.000,110.000,'2026-11-04 07:09:05.836276','2026-11-04 07:09:05.836276','NHU_CAU',NULL,NULL),(13,3,1,60.000,2.420,'2026-11-04 08:24:54.496266','2026-11-04 08:24:54.496266','NHU_CAU',NULL,NULL),(14,3,3,0.000,0.715,'2026-11-04 08:24:54.496500','2026-11-04 08:24:54.496500','NHU_CAU',NULL,NULL),(15,3,4,15.000,0.715,'2026-11-04 08:24:54.496645','2026-11-04 08:24:54.496645','NHU_CAU',NULL,NULL),(16,3,5,12.000,5.500,'2026-11-04 08:24:54.496756','2026-11-04 08:24:54.496756','NHU_CAU',NULL,NULL),(17,3,8,0.000,22.000,'2026-11-04 08:24:54.496898','2026-11-04 08:24:54.496898','NHU_CAU',NULL,NULL),(18,4,1,57.600,22.000,'2026-11-24 09:31:19.730648','2026-11-24 09:31:19.730648','NHU_CAU',NULL,NULL),(19,4,3,0.000,8.250,'2026-11-24 09:31:19.731455','2026-11-24 09:31:19.731455','NHU_CAU',NULL,NULL),(20,4,4,14.285,8.250,'2026-11-24 09:31:19.731726','2026-11-24 09:31:19.731726','NHU_CAU',NULL,NULL),(21,4,27,3.000,6.600,'2026-11-24 09:31:19.732124','2026-11-24 09:31:19.732124','NHU_CAU',NULL,NULL),(22,4,34,20.000,110.000,'2026-11-24 09:31:19.732489','2026-11-24 09:31:19.732489','NHU_CAU',NULL,NULL),(23,4,30,0.000,27.500,'2026-11-24 09:31:19.732812','2026-11-24 09:31:19.732812','NHU_CAU',NULL,NULL),(24,4,28,0.000,8.250,'2026-11-24 09:31:19.733054','2026-11-24 09:31:19.733054','NHU_CAU',NULL,NULL),(25,4,35,0.000,55.000,'2026-11-24 09:31:19.733220','2026-11-24 09:31:19.733220','NHU_CAU',NULL,NULL),(26,4,8,0.000,55.000,'2026-11-24 09:31:19.733346','2026-11-24 09:31:19.733346','NHU_CAU',NULL,NULL);
/*!40000 ALTER TABLE `ChiTietBaoCaoSanXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietDonHang`
--

DROP TABLE IF EXISTS `ChiTietDonHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietDonHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDonHang` bigint unsigned NOT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `DonGia` decimal(19,4) NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietDonHang_1` (`MaDonHang`,`MaMatHang`),
  KEY `KhoaNgoai_ChiTietDonHang_MaMatHang` (`MaMatHang`),
  CONSTRAINT `KhoaNgoai_ChiTietDonHang_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietDonHang_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietDonHang_chk_1` CHECK ((`SoLuong` > 0)),
  CONSTRAINT `ChiTietDonHang_chk_2` CHECK ((`DonGia` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietDonHang`
--

LOCK TABLES `ChiTietDonHang` WRITE;
/*!40000 ALTER TABLE `ChiTietDonHang` DISABLE KEYS */;
INSERT INTO `ChiTietDonHang` VALUES (8,7,44,100.000,250000.0000,NULL,'2026-11-04 07:08:17.784100','2026-11-04 07:08:17.784100'),(9,8,46,1.000,18000.0000,NULL,'2026-11-04 07:13:58.989971','2026-11-04 07:13:58.989971'),(10,9,46,1.000,18000.0000,NULL,'2026-11-04 07:19:27.783602','2026-11-04 07:19:27.783602'),(11,10,11,10.000,18000.0000,NULL,'2026-11-04 08:23:44.902924','2026-11-04 08:23:44.902924'),(12,10,10,10.000,50000.0000,NULL,'2026-11-04 08:23:44.903145','2026-11-04 08:23:44.903145'),(13,11,46,100.000,18000.0000,NULL,'2026-11-24 09:21:54.469462','2026-11-24 09:21:54.469462'),(14,11,44,50.000,250000.0000,NULL,'2026-11-24 09:21:54.470342','2026-11-24 09:21:54.470342');
/*!40000 ALTER TABLE `ChiTietDonHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietDonMuaHang`
--

DROP TABLE IF EXISTS `ChiTietDonMuaHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietDonMuaHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDonMuaHang` bigint unsigned NOT NULL,
  `MaChiTietKeHoachKinhDoanh` bigint unsigned DEFAULT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `DonGia` decimal(19,4) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaNhaCungCap` bigint unsigned DEFAULT NULL,
  `SoNgayHanDung` int DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietDonMuaHang_1` (`MaDonMuaHang`,`MaMatHang`),
  KEY `KhoaNgoai_ChiTietDonMuaHang_MaChiTietKeHoachKinhDoanh` (`MaChiTietKeHoachKinhDoanh`),
  KEY `KhoaNgoai_ChiTietDonMuaHang_MaMatHang` (`MaMatHang`),
  KEY `FK_ChiTietDonMua_NCC008` (`MaNhaCungCap`),
  CONSTRAINT `FK_ChiTietDonMua_NCC008` FOREIGN KEY (`MaNhaCungCap`) REFERENCES `NhaCungCap` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_ChiTietDonMuaHang_MaChiTietKeHoachKinhDoanh` FOREIGN KEY (`MaChiTietKeHoachKinhDoanh`) REFERENCES `ChiTietKeHoachMuaBan` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietDonMuaHang_MaDonMuaHang` FOREIGN KEY (`MaDonMuaHang`) REFERENCES `DonMuaHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietDonMuaHang_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietDonMuaHang_chk_1` CHECK ((`SoLuong` > 0)),
  CONSTRAINT `ChiTietDonMuaHang_chk_2` CHECK ((`DonGia` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietDonMuaHang`
--

LOCK TABLES `ChiTietDonMuaHang` WRITE;
/*!40000 ALTER TABLE `ChiTietDonMuaHang` DISABLE KEYS */;
INSERT INTO `ChiTietDonMuaHang` VALUES (70,64,70,1,20.000,18000.0000,'2026-11-04 07:08:04.179765','2026-11-04 07:08:04.179765',1,90),(71,65,71,1,15.000,18000.0000,'2026-11-04 07:08:04.183596','2026-11-04 07:08:04.183596',3,180),(72,66,72,1,15.000,18000.0000,'2026-11-04 07:08:04.185763','2026-11-04 07:08:04.185763',3,180),(73,67,73,1,30.000,18000.0000,'2026-11-04 07:08:04.187452','2026-11-04 07:08:04.187452',3,180),(74,68,74,4,10.000,180000.0000,'2026-11-04 07:08:04.189171','2026-11-04 07:08:04.189171',2,60),(75,69,75,4,15.000,180000.0000,'2026-11-04 07:08:04.190669','2026-11-04 07:08:04.190669',2,60),(76,70,76,15,4.000,24000.0000,'2026-11-04 07:08:04.192278','2026-11-04 07:08:04.192278',1,180),(77,71,77,16,3.000,180000.0000,'2026-11-04 07:08:04.193793','2026-11-04 07:08:04.193793',3,180),(78,72,78,3,5.000,22000.0000,'2026-11-04 07:08:04.195363','2026-11-04 07:08:04.195363',1,365),(79,73,79,18,3.000,30000.0000,'2026-11-04 07:08:04.196918','2026-11-04 07:08:04.196918',1,365),(80,74,80,19,3.000,12000.0000,'2026-11-04 07:08:04.198515','2026-11-04 07:08:04.198515',1,365),(81,75,81,21,4.000,35000.0000,'2026-11-04 07:08:04.199922','2026-11-04 07:08:04.199922',2,30),(82,76,82,22,3.000,65000.0000,'2026-11-04 07:08:04.201808','2026-11-04 07:08:04.201808',2,30),(83,77,83,5,12.000,2500.0000,'2026-11-04 07:08:04.203187','2026-11-04 07:08:04.203187',2,30),(84,78,84,24,500.000,180.0000,'2026-11-04 07:08:04.204728','2026-11-04 07:08:04.204728',1,180),(85,79,85,25,300.000,120.0000,'2026-11-04 07:08:04.206358','2026-11-04 07:08:04.206358',1,180),(86,80,86,26,3.000,55000.0000,'2026-11-04 07:08:04.207825','2026-11-04 07:08:04.207825',3,90),(87,81,87,27,3.000,45000.0000,'2026-11-04 07:08:04.209316','2026-11-04 07:08:04.209316',3,90),(88,82,88,28,2.000,150000.0000,'2026-11-04 07:08:04.210611','2026-11-04 07:08:04.210611',3,90),(89,83,89,29,2.000,95000.0000,'2026-11-04 07:08:04.211870','2026-11-04 07:08:04.211870',3,90),(90,84,90,30,3.000,140000.0000,'2026-11-04 07:08:04.213377','2026-11-04 07:08:04.213377',2,30),(91,85,91,31,2.000,240000.0000,'2026-11-04 07:08:04.214953','2026-11-04 07:08:04.214953',2,30),(92,86,92,32,2.000,85000.0000,'2026-11-04 07:08:04.216163','2026-11-04 07:08:04.216163',2,30),(93,87,93,8,12.000,5000.0000,'2026-11-04 07:08:04.217537','2026-11-04 07:08:04.217537',4,730),(94,88,94,34,20.000,500.0000,'2026-11-04 07:08:04.219086','2026-11-04 07:08:04.219086',4,730),(95,89,95,35,10.000,3500.0000,'2026-11-04 07:08:04.220501','2026-11-04 07:08:04.220501',4,730),(96,90,96,36,20.000,300.0000,'2026-11-04 07:08:04.221839','2026-11-04 07:08:04.221839',4,730),(97,91,97,3,6.000,22000.0000,'2026-11-04 07:10:02.378666','2026-11-04 07:10:02.378666',1,365),(98,91,98,30,52.000,140000.0000,'2026-11-04 07:10:02.378875','2026-11-04 07:10:02.378875',3,30),(99,91,99,28,14.500,150000.0000,'2026-11-04 07:10:02.379014','2026-11-04 07:10:02.379014',3,90),(100,91,100,35,100.000,3500.0000,'2026-11-04 07:10:02.379149','2026-11-04 07:10:02.379149',4,730),(101,91,101,8,98.000,5000.0000,'2026-11-04 07:10:02.379280','2026-11-04 07:10:02.379280',4,730),(102,92,102,3,0.715,22000.0000,'2026-11-04 08:25:59.653627','2026-11-04 08:25:59.653627',1,365),(103,92,103,8,22.000,5000.0000,'2026-11-04 08:25:59.654724','2026-11-04 08:25:59.654724',4,730);
/*!40000 ALTER TABLE `ChiTietDonMuaHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietKeHoachMuaBan`
--

DROP TABLE IF EXISTS `ChiTietKeHoachMuaBan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietKeHoachMuaBan` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKeHoachKinhDoanh` bigint unsigned NOT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `DonGia` decimal(19,4) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `BangGiaUocLuong` json DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietKeHoachKinhDoanh_1` (`MaKeHoachKinhDoanh`,`MaMatHang`),
  KEY `KhoaNgoai_ChiTietKeHoachKinhDoanh_MaMatHang` (`MaMatHang`),
  CONSTRAINT `KhoaNgoai_ChiTietKeHoachKinhDoanh_MaKeHoachKinhDoanh` FOREIGN KEY (`MaKeHoachKinhDoanh`) REFERENCES `KeHoachMuaBan` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietKeHoachKinhDoanh_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietKeHoachMuaBan_chk_1` CHECK ((`SoLuong` > 0)),
  CONSTRAINT `ChiTietKeHoachMuaBan_chk_2` CHECK ((`DonGia` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietKeHoachMuaBan`
--

LOCK TABLES `ChiTietKeHoachMuaBan` WRITE;
/*!40000 ALTER TABLE `ChiTietKeHoachMuaBan` DISABLE KEYS */;
INSERT INTO `ChiTietKeHoachMuaBan` VALUES (70,64,1,20.000,18000.0000,'2026-11-04 07:08:04.179269','2026-11-04 07:08:04.179269',NULL),(71,65,1,15.000,18000.0000,'2026-11-04 07:08:04.183348','2026-11-04 07:08:04.183348',NULL),(72,66,1,15.000,18000.0000,'2026-11-04 07:08:04.185616','2026-11-04 07:08:04.185616',NULL),(73,67,1,30.000,18000.0000,'2026-11-04 07:08:04.187320','2026-11-04 07:08:04.187320',NULL),(74,68,4,10.000,180000.0000,'2026-11-04 07:08:04.188999','2026-11-04 07:08:04.188999',NULL),(75,69,4,15.000,180000.0000,'2026-11-04 07:08:04.190505','2026-11-04 07:08:04.190505',NULL),(76,70,15,4.000,24000.0000,'2026-11-04 07:08:04.192122','2026-11-04 07:08:04.192122',NULL),(77,71,16,3.000,180000.0000,'2026-11-04 07:08:04.193659','2026-11-04 07:08:04.193659',NULL),(78,72,3,5.000,22000.0000,'2026-11-04 07:08:04.195180','2026-11-04 07:08:04.195180',NULL),(79,73,18,3.000,30000.0000,'2026-11-04 07:08:04.196768','2026-11-04 07:08:04.196768',NULL),(80,74,19,3.000,12000.0000,'2026-11-04 07:08:04.198365','2026-11-04 07:08:04.198365',NULL),(81,75,21,4.000,35000.0000,'2026-11-04 07:08:04.199799','2026-11-04 07:08:04.199799',NULL),(82,76,22,3.000,65000.0000,'2026-11-04 07:08:04.201642','2026-11-04 07:08:04.201642',NULL),(83,77,5,12.000,2500.0000,'2026-11-04 07:08:04.203051','2026-11-04 07:08:04.203051',NULL),(84,78,24,500.000,180.0000,'2026-11-04 07:08:04.204579','2026-11-04 07:08:04.204579',NULL),(85,79,25,300.000,120.0000,'2026-11-04 07:08:04.206189','2026-11-04 07:08:04.206189',NULL),(86,80,26,3.000,55000.0000,'2026-11-04 07:08:04.207705','2026-11-04 07:08:04.207705',NULL),(87,81,27,3.000,45000.0000,'2026-11-04 07:08:04.209155','2026-11-04 07:08:04.209155',NULL),(88,82,28,2.000,150000.0000,'2026-11-04 07:08:04.210494','2026-11-04 07:08:04.210494',NULL),(89,83,29,2.000,95000.0000,'2026-11-04 07:08:04.211760','2026-11-04 07:08:04.211760',NULL),(90,84,30,3.000,140000.0000,'2026-11-04 07:08:04.213251','2026-11-04 07:08:04.213251',NULL),(91,85,31,2.000,240000.0000,'2026-11-04 07:08:04.214787','2026-11-04 07:08:04.214787',NULL),(92,86,32,2.000,85000.0000,'2026-11-04 07:08:04.216053','2026-11-04 07:08:04.216053',NULL),(93,87,8,12.000,5000.0000,'2026-11-04 07:08:04.217426','2026-11-04 07:08:04.217426',NULL),(94,88,34,20.000,500.0000,'2026-11-04 07:08:04.218869','2026-11-04 07:08:04.218869',NULL),(95,89,35,10.000,3500.0000,'2026-11-04 07:08:04.220345','2026-11-04 07:08:04.220345',NULL),(96,90,36,20.000,300.0000,'2026-11-04 07:08:04.221728','2026-11-04 07:08:04.221728',NULL),(97,91,3,6.000,22000.0000,'2026-11-04 07:09:29.433779','2026-11-04 07:09:29.433779','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"supplier_name\": \"Nguyên liệu Tâm Anh\", \"shelf_life_days\": 365}], \"unit_price\": \"22000.0000\", \"max_unit_price\": \"22000.0000\", \"min_unit_price\": \"22000.0000\"}'),(98,91,30,52.000,140000.0000,'2026-11-04 07:09:29.434167','2026-11-04 07:09:29.434167','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"140000.0000\", \"supplier_id\": \"2\", \"supplier_name\": \"Thực phẩm Xuân Hoài\", \"shelf_life_days\": 30}, {\"unit_price\": \"140000.0000\", \"supplier_id\": \"3\", \"supplier_name\": \"Nguyên liệu Minh Châu\", \"shelf_life_days\": 30}], \"unit_price\": \"140000.0000\", \"max_unit_price\": \"140000.0000\", \"min_unit_price\": \"140000.0000\"}'),(99,91,28,14.500,150000.0000,'2026-11-04 07:09:29.434446','2026-11-04 07:09:29.434446','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"150000.0000\", \"supplier_id\": \"3\", \"supplier_name\": \"Nguyên liệu Minh Châu\", \"shelf_life_days\": 90}], \"unit_price\": \"150000.0000\", \"max_unit_price\": \"150000.0000\", \"min_unit_price\": \"150000.0000\"}'),(100,91,35,100.000,3500.0000,'2026-11-04 07:09:29.434684','2026-11-04 07:09:29.434684','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"3500.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"3500.0000\", \"max_unit_price\": \"3500.0000\", \"min_unit_price\": \"3500.0000\"}'),(101,91,8,98.000,5000.0000,'2026-11-04 07:09:29.434890','2026-11-04 07:09:29.434890','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"5000.0000\", \"max_unit_price\": \"5000.0000\", \"min_unit_price\": \"5000.0000\"}'),(102,92,3,0.715,22000.0000,'2026-11-04 08:25:14.886597','2026-11-04 08:25:14.886597','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"supplier_name\": \"Nguyên liệu Tâm Anh\", \"shelf_life_days\": 365}], \"unit_price\": \"22000.0000\", \"max_unit_price\": \"22000.0000\", \"min_unit_price\": \"22000.0000\"}'),(103,92,8,22.000,5000.0000,'2026-11-04 08:25:14.886907','2026-11-04 08:25:14.886907','{\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"5000.0000\", \"max_unit_price\": \"5000.0000\", \"min_unit_price\": \"5000.0000\"}');
/*!40000 ALTER TABLE `ChiTietKeHoachMuaBan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietKeHoachSanXuat`
--

DROP TABLE IF EXISTS `ChiTietKeHoachSanXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietKeHoachSanXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKeHoachSanXuat` bigint unsigned NOT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) DEFAULT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `LoaiChiTiet` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'THANH_PHAM',
  `SoLuongCan` decimal(18,3) DEFAULT NULL,
  `SoLuongConThieu` decimal(18,3) DEFAULT NULL,
  `MaNguyenLieuCu` bigint unsigned DEFAULT NULL,
  `SoLuongGoc` decimal(18,3) DEFAULT NULL,
  `TyLeDuPhong` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ThanhPhamKeHoach_1` (`MaKeHoachSanXuat`,`MaMatHang`),
  UNIQUE KEY `UQ_ChiTietKeHoachSanXuat_NguonCu` (`MaNguyenLieuCu`),
  KEY `KhoaNgoai_ThanhPhamKeHoach_MaMatHang` (`MaMatHang`),
  CONSTRAINT `KhoaNgoai_ThanhPhamKeHoach_MaKeHoachSanXuat` FOREIGN KEY (`MaKeHoachSanXuat`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ThanhPhamKeHoach_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietKeHoachSanXuat_chk_1` CHECK ((((`LoaiChiTiet` = _utf8mb4'THANH_PHAM') and (`SoLuong` is not null) and (`SoLuong` > 0) and (`SoLuongCan` is null) and (`SoLuongConThieu` is null)) or ((`LoaiChiTiet` = _utf8mb4'NGUYEN_VAT_LIEU') and (`SoLuong` is null) and (`SoLuongCan` is not null) and (`SoLuongCan` > 0) and ((`SoLuongConThieu` is null) or ((`SoLuongConThieu` >= 0) and (`SoLuongConThieu` <= `SoLuongCan`)))))),
  CONSTRAINT `ChiTietKeHoachSanXuat_chk_2` CHECK ((`SoLuong` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=83 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietKeHoachSanXuat`
--

LOCK TABLES `ChiTietKeHoachSanXuat` WRITE;
/*!40000 ALTER TABLE `ChiTietKeHoachSanXuat` DISABLE KEYS */;
INSERT INTO `ChiTietKeHoachSanXuat` VALUES (24,4,44,100.000,'2026-11-04 07:08:43.043500','2026-11-04 07:08:43.043500','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(25,4,1,NULL,'2026-11-04 07:08:43.044137','2026-11-04 07:08:43.044137','NGUYEN_VAT_LIEU',22.000,0.000,NULL,20.000,10.00),(26,4,3,NULL,'2026-11-04 07:08:43.044444','2026-11-04 07:08:43.044444','NGUYEN_VAT_LIEU',11.000,6.000,NULL,10.000,10.00),(27,4,4,NULL,'2026-11-04 07:08:43.044705','2026-11-04 07:08:43.044705','NGUYEN_VAT_LIEU',11.000,0.000,NULL,10.000,10.00),(28,4,30,NULL,'2026-11-04 07:08:43.044947','2026-11-04 07:08:43.044947','NGUYEN_VAT_LIEU',55.000,52.000,NULL,50.000,10.00),(29,4,28,NULL,'2026-11-04 07:08:43.045173','2026-11-04 07:08:43.045173','NGUYEN_VAT_LIEU',16.500,14.500,NULL,15.000,10.00),(30,4,35,NULL,'2026-11-04 07:08:43.045398','2026-11-04 07:08:43.045398','NGUYEN_VAT_LIEU',110.000,100.000,NULL,100.000,10.00),(31,4,8,NULL,'2026-11-04 07:08:43.045557','2026-11-04 07:08:43.045557','NGUYEN_VAT_LIEU',110.000,98.000,NULL,100.000,10.00),(32,5,11,10.000,'2026-11-04 08:24:23.287374','2026-11-04 08:24:23.287374','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(33,5,10,10.000,'2026-11-04 08:24:23.287873','2026-11-04 08:24:23.287873','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(34,5,1,NULL,'2026-11-04 08:24:23.291517','2026-11-04 08:24:23.291517','NGUYEN_VAT_LIEU',2.420,0.000,NULL,2.200,10.00),(35,5,3,NULL,'2026-11-04 08:24:23.291691','2026-11-04 08:24:23.291691','NGUYEN_VAT_LIEU',0.715,0.715,NULL,0.650,10.00),(36,5,4,NULL,'2026-11-04 08:24:23.291784','2026-11-04 08:24:23.291784','NGUYEN_VAT_LIEU',0.715,0.000,NULL,0.650,10.00),(37,5,5,NULL,'2026-11-04 08:24:23.291876','2026-11-04 08:24:23.291876','NGUYEN_VAT_LIEU',5.500,0.000,NULL,5.000,10.00),(38,5,8,NULL,'2026-11-04 08:24:23.291978','2026-11-04 08:24:23.291978','NGUYEN_VAT_LIEU',22.000,22.000,NULL,20.000,10.00),(61,6,46,100.000,'2026-11-24 09:29:14.043496','2026-11-24 09:29:14.043496','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(62,6,44,50.000,'2026-11-24 09:29:14.043949','2026-11-24 09:29:14.043949','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(63,6,1,NULL,'2026-11-24 09:29:14.044818','2026-11-24 09:29:14.044818','NGUYEN_VAT_LIEU',22.000,0.000,NULL,20.000,10.00),(64,6,3,NULL,'2026-11-24 09:29:14.045104','2026-11-24 09:29:14.045104','NGUYEN_VAT_LIEU',8.250,8.250,NULL,7.500,10.00),(65,6,4,NULL,'2026-11-24 09:29:14.045307','2026-11-24 09:29:14.045307','NGUYEN_VAT_LIEU',8.250,0.000,NULL,7.500,10.00),(66,6,27,NULL,'2026-11-24 09:29:14.045537','2026-11-24 09:29:14.045537','NGUYEN_VAT_LIEU',6.600,3.600,NULL,6.000,10.00),(67,6,34,NULL,'2026-11-24 09:29:14.045756','2026-11-24 09:29:14.045756','NGUYEN_VAT_LIEU',110.000,90.000,NULL,100.000,10.00),(68,6,30,NULL,'2026-11-24 09:29:14.045930','2026-11-24 09:29:14.045930','NGUYEN_VAT_LIEU',27.500,27.500,NULL,25.000,10.00),(69,6,28,NULL,'2026-11-24 09:29:14.046097','2026-11-24 09:29:14.046097','NGUYEN_VAT_LIEU',8.250,8.250,NULL,7.500,10.00),(70,6,35,NULL,'2026-11-24 09:29:14.046269','2026-11-24 09:29:14.046269','NGUYEN_VAT_LIEU',55.000,55.000,NULL,50.000,10.00),(71,6,8,NULL,'2026-11-24 09:29:14.046434','2026-11-24 09:29:14.046434','NGUYEN_VAT_LIEU',55.000,55.000,NULL,50.000,10.00),(72,7,46,100.000,'2026-11-24 09:30:13.554271','2026-11-24 09:30:13.554271','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(73,7,44,50.000,'2026-11-24 09:30:13.554438','2026-11-24 09:30:13.554438','THANH_PHAM',NULL,NULL,NULL,NULL,NULL),(74,7,1,NULL,'2026-11-24 09:30:13.554778','2026-11-24 09:30:13.554778','NGUYEN_VAT_LIEU',22.000,0.000,NULL,20.000,10.00),(75,7,3,NULL,'2026-11-24 09:30:13.554901','2026-11-24 09:30:13.554901','NGUYEN_VAT_LIEU',8.250,8.250,NULL,7.500,10.00),(76,7,4,NULL,'2026-11-24 09:30:13.554994','2026-11-24 09:30:13.554994','NGUYEN_VAT_LIEU',8.250,0.000,NULL,7.500,10.00),(77,7,27,NULL,'2026-11-24 09:30:13.555160','2026-11-24 09:30:13.555160','NGUYEN_VAT_LIEU',6.600,3.600,NULL,6.000,10.00),(78,7,34,NULL,'2026-11-24 09:30:13.555289','2026-11-24 09:30:13.555289','NGUYEN_VAT_LIEU',110.000,90.000,NULL,100.000,10.00),(79,7,30,NULL,'2026-11-24 09:30:13.555543','2026-11-24 09:30:13.555543','NGUYEN_VAT_LIEU',27.500,27.500,NULL,25.000,10.00),(80,7,28,NULL,'2026-11-24 09:30:13.555734','2026-11-24 09:30:13.555734','NGUYEN_VAT_LIEU',8.250,8.250,NULL,7.500,10.00),(81,7,35,NULL,'2026-11-24 09:30:13.555940','2026-11-24 09:30:13.555940','NGUYEN_VAT_LIEU',55.000,55.000,NULL,50.000,10.00),(82,7,8,NULL,'2026-11-24 09:30:13.556116','2026-11-24 09:30:13.556116','NGUYEN_VAT_LIEU',55.000,55.000,NULL,50.000,10.00);
/*!40000 ALTER TABLE `ChiTietKeHoachSanXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietKetQuaKiemTraQCAC`
--

DROP TABLE IF EXISTS `ChiTietKetQuaKiemTraQCAC`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietKetQuaKiemTraQCAC` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaPhieuKiemTraChatLuong` bigint unsigned NOT NULL,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `SoLuongKiemTra` decimal(18,3) NOT NULL,
  `SoLuongDat` decimal(18,3) NOT NULL,
  `SoLuongLoi` decimal(18,3) NOT NULL,
  `Loi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietKiemTraChatLuong_1` (`MaPhieuKiemTraChatLuong`,`MaChiTietLo`),
  UNIQUE KEY `DuyNhat_ChiTietKiemTraChatLuong_2` (`MaChiTietLo`),
  CONSTRAINT `KhoaNgoai_ChiTietKiemTraChatLuong_MaLoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietKiemTraChatLuong_MaPhieuKiemTraChatLuong` FOREIGN KEY (`MaPhieuKiemTraChatLuong`) REFERENCES `KetQuaKiemTraQCAC` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietKetQuaKiemTraQCAC_chk_1` CHECK ((`SoLuongKiemTra` > 0)),
  CONSTRAINT `ChiTietKetQuaKiemTraQCAC_chk_2` CHECK ((`SoLuongDat` >= 0)),
  CONSTRAINT `ChiTietKetQuaKiemTraQCAC_chk_3` CHECK ((`SoLuongLoi` >= 0)),
  CONSTRAINT `ChiTietKetQuaKiemTraQCAC_chk_4` CHECK ((`SoLuongKiemTra` = (`SoLuongDat` + `SoLuongLoi`)))
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietKetQuaKiemTraQCAC`
--

LOCK TABLES `ChiTietKetQuaKiemTraQCAC` WRITE;
/*!40000 ALTER TABLE `ChiTietKetQuaKiemTraQCAC` DISABLE KEYS */;
INSERT INTO `ChiTietKetQuaKiemTraQCAC` VALUES (65,65,65,20.000,20.000,0.000,NULL,'2026-11-04 07:08:04.180739','2026-11-04 07:08:04.180739'),(66,66,66,15.000,15.000,0.000,NULL,'2026-11-04 07:08:04.184177','2026-11-04 07:08:04.184177'),(67,67,67,15.000,15.000,0.000,NULL,'2026-11-04 07:08:04.186047','2026-11-04 07:08:04.186047'),(68,68,68,30.000,30.000,0.000,NULL,'2026-11-04 07:08:04.187813','2026-11-04 07:08:04.187813'),(69,69,69,10.000,10.000,0.000,NULL,'2026-11-04 07:08:04.189453','2026-11-04 07:08:04.189453'),(70,70,70,15.000,15.000,0.000,NULL,'2026-11-04 07:08:04.191006','2026-11-04 07:08:04.191006'),(71,71,71,4.000,4.000,0.000,NULL,'2026-11-04 07:08:04.192592','2026-11-04 07:08:04.192592'),(72,72,72,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.194029','2026-11-04 07:08:04.194029'),(73,73,73,5.000,5.000,0.000,NULL,'2026-11-04 07:08:04.195687','2026-11-04 07:08:04.195687'),(74,74,74,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.197261','2026-11-04 07:08:04.197261'),(75,75,75,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.198903','2026-11-04 07:08:04.198903'),(76,76,76,4.000,4.000,0.000,NULL,'2026-11-04 07:08:04.200387','2026-11-04 07:08:04.200387'),(77,77,77,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.202069','2026-11-04 07:08:04.202069'),(78,78,78,12.000,12.000,0.000,NULL,'2026-11-04 07:08:04.203453','2026-11-04 07:08:04.203453'),(79,79,79,500.000,500.000,0.000,NULL,'2026-11-04 07:08:04.204978','2026-11-04 07:08:04.204978'),(80,80,80,300.000,300.000,0.000,NULL,'2026-11-04 07:08:04.206772','2026-11-04 07:08:04.206772'),(81,81,81,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.208042','2026-11-04 07:08:04.208042'),(82,82,82,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.209583','2026-11-04 07:08:04.209583'),(83,83,83,2.000,2.000,0.000,NULL,'2026-11-04 07:08:04.210932','2026-11-04 07:08:04.210932'),(84,84,84,2.000,2.000,0.000,NULL,'2026-11-04 07:08:04.212099','2026-11-04 07:08:04.212099'),(85,85,85,3.000,3.000,0.000,NULL,'2026-11-04 07:08:04.213624','2026-11-04 07:08:04.213624'),(86,86,86,2.000,2.000,0.000,NULL,'2026-11-04 07:08:04.215237','2026-11-04 07:08:04.215237'),(87,87,87,2.000,2.000,0.000,NULL,'2026-11-04 07:08:04.216460','2026-11-04 07:08:04.216460'),(88,88,88,12.000,12.000,0.000,NULL,'2026-11-04 07:08:04.217753','2026-11-04 07:08:04.217753'),(89,89,89,20.000,20.000,0.000,NULL,'2026-11-04 07:08:04.219385','2026-11-04 07:08:04.219385'),(90,90,90,10.000,10.000,0.000,NULL,'2026-11-04 07:08:04.220871','2026-11-04 07:08:04.220871'),(91,91,91,20.000,20.000,0.000,NULL,'2026-11-04 07:08:04.222049','2026-11-04 07:08:04.222049'),(92,92,92,6.000,6.000,0.000,NULL,'2026-11-04 07:11:02.592843','2026-11-04 07:11:02.592843'),(93,93,93,52.000,52.000,0.000,NULL,'2026-11-04 07:11:02.598080','2026-11-04 07:11:02.598080'),(94,94,94,14.500,14.500,0.000,NULL,'2026-11-04 07:11:02.600681','2026-11-04 07:11:02.600681'),(95,95,95,100.000,100.000,0.000,NULL,'2026-11-04 07:11:02.604152','2026-11-04 07:11:02.604152'),(96,96,96,98.000,98.000,0.000,NULL,'2026-11-04 07:11:02.605890','2026-11-04 07:11:02.605890'),(97,97,97,0.715,0.715,0.000,NULL,'2026-11-04 08:27:00.713735','2026-11-04 08:27:00.713735'),(98,98,98,22.000,22.000,0.000,NULL,'2026-11-04 08:27:00.721523','2026-11-04 08:27:00.721523');
/*!40000 ALTER TABLE `ChiTietKetQuaKiemTraQCAC` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietLo`
--

DROP TABLE IF EXISTS `ChiTietLo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietLo` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `MaChiTietDonMuaHang` bigint unsigned DEFAULT NULL,
  `MaKeHoachSanXuat` bigint unsigned DEFAULT NULL,
  `NgaySanXuat` date DEFAULT NULL,
  `HanSuDung` date DEFAULT NULL,
  `SoLuongNhan` decimal(18,3) NOT NULL,
  `TrangThaiKiemTra` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaLoHang` bigint unsigned DEFAULT NULL,
  `MaYeuCauNhapThanhPham` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_LoHang_1` (`Ma`),
  KEY `FK_ChiTietLo_Header` (`MaLoHang`),
  KEY `KhoaNgoai_LoHang_MaChiTietDonMuaHang` (`MaChiTietDonMuaHang`),
  KEY `KhoaNgoai_LoHang_MaKeHoachSanXuat` (`MaKeHoachSanXuat`),
  KEY `KhoaNgoai_LoHang_MaMatHang` (`MaMatHang`),
  KEY `FK_Lo_NhapThanhPham` (`MaYeuCauNhapThanhPham`),
  CONSTRAINT `FK_ChiTietLo_Header` FOREIGN KEY (`MaLoHang`) REFERENCES `LoHang` (`MaBanGhi`),
  CONSTRAINT `FK_Lo_NhapThanhPham` FOREIGN KEY (`MaYeuCauNhapThanhPham`) REFERENCES `PhieuYeuCauNhapXuat` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_LoHang_MaChiTietDonMuaHang` FOREIGN KEY (`MaChiTietDonMuaHang`) REFERENCES `ChiTietDonMuaHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_LoHang_MaKeHoachSanXuat` FOREIGN KEY (`MaKeHoachSanXuat`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_LoHang_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietLo_chk_1` CHECK ((`SoLuongNhan` > 0)),
  CONSTRAINT `ChiTietLo_chk_2` CHECK ((`TrangThaiKiemTra` in (_utf8mb4'PENDING',_utf8mb4'PASSED',_utf8mb4'PARTIAL',_utf8mb4'FAILED'))),
  CONSTRAINT `ChiTietLo_chk_3` CHECK (((`HanSuDung` is null) or (`NgaySanXuat` is null) or (`HanSuDung` >= `NgaySanXuat`))),
  CONSTRAINT `ChiTietLo_chk_4` CHECK ((((`MaChiTietDonMuaHang` is not null) and (`MaKeHoachSanXuat` is null)) or ((`MaChiTietDonMuaHang` is null) and (`MaKeHoachSanXuat` is not null))))
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietLo`
--

LOCK TABLES `ChiTietLo` WRITE;
/*!40000 ALTER TABLE `ChiTietLo` DISABLE KEYS */;
INSERT INTO `ChiTietLo` VALUES (65,'DEMO-Q-BOT-SOM',1,70,NULL,'2026-08-21','2026-11-19',20.000,'PASSED',1,'2026-11-04 07:08:04.180274','2026-11-04 07:08:04.180274',64,NULL),(66,'DEMO-Q-BOT-CUNG-HAN-1',1,71,NULL,'2026-06-22','2026-12-19',15.000,'PASSED',1,'2026-11-04 07:08:04.183943','2026-11-04 07:08:04.183943',65,NULL),(67,'DEMO-Q-BOT-CUNG-HAN-2',1,72,NULL,'2026-06-22','2026-12-19',15.000,'PASSED',1,'2026-11-04 07:08:04.185889','2026-11-04 07:08:04.185889',66,NULL),(68,'DEMO-Q-BOT-HAN-XA',1,73,NULL,'2026-09-05','2027-03-04',30.000,'PASSED',1,'2026-11-04 07:08:04.187594','2026-11-04 07:08:04.187594',67,NULL),(69,'DEMO-Q-BO-SOM',4,74,NULL,'2026-09-15','2026-11-14',10.000,'PASSED',1,'2026-11-04 07:08:04.189329','2026-11-04 07:08:04.189329',68,NULL),(70,'DEMO-Q-BO-HAN-XA',4,75,NULL,'2026-10-15','2026-12-14',15.000,'PASSED',1,'2026-11-04 07:08:04.190836','2026-11-04 07:08:04.190836',69,NULL),(71,'DEMO-Q-BOT-BAP',15,76,NULL,'2026-10-05','2027-04-03',4.000,'PASSED',1,'2026-11-04 07:08:04.192428','2026-11-04 07:08:04.192428',70,NULL),(72,'DEMO-Q-BOT-CACAO',16,77,NULL,'2026-09-25','2027-03-24',3.000,'PASSED',1,'2026-11-04 07:08:04.193909','2026-11-04 07:08:04.193909',71,NULL),(73,'DEMO-Q-DUONG-CAT',3,78,NULL,'2026-08-31','2027-08-31',5.000,'PASSED',1,'2026-11-04 07:08:04.195517','2026-11-04 07:08:04.195517',72,NULL),(74,'DEMO-Q-DUONG-BOT',18,79,NULL,'2026-08-31','2027-08-31',3.000,'PASSED',1,'2026-11-04 07:08:04.197083','2026-11-04 07:08:04.197083',73,NULL),(75,'DEMO-Q-MUOI',19,80,NULL,'2026-08-31','2027-08-31',3.000,'PASSED',1,'2026-11-04 07:08:04.198690','2026-11-04 07:08:04.198690',74,NULL),(76,'DEMO-Q-SUA-TUOI',21,81,NULL,'2026-10-30','2026-11-29',4.000,'PASSED',1,'2026-11-04 07:08:04.200120','2026-11-04 07:08:04.200120',75,NULL),(77,'DEMO-Q-SUA-DAC',22,82,NULL,'2026-10-29','2026-11-28',3.000,'PASSED',1,'2026-11-04 07:08:04.201939','2026-11-04 07:08:04.201939',76,NULL),(78,'DEMO-Q-TRUNG',5,83,NULL,'2026-10-30','2026-11-29',12.000,'PASSED',1,'2026-11-04 07:08:04.203305','2026-11-04 07:08:04.203305',77,NULL),(79,'DEMO-Q-MEN-NO',24,84,NULL,'2026-10-05','2027-04-03',500.000,'PASSED',1,'2026-11-04 07:08:04.204847','2026-11-04 07:08:04.204847',78,NULL),(80,'DEMO-Q-BOT-NO',25,85,NULL,'2026-10-05','2027-04-03',300.000,'PASSED',1,'2026-11-04 07:08:04.206632','2026-11-04 07:08:04.206632',79,NULL),(81,'DEMO-Q-NHAN-DAU-DO',26,86,NULL,'2026-10-20','2027-01-18',3.000,'PASSED',1,'2026-11-04 07:08:04.207932','2026-11-04 07:08:04.207932',80,NULL),(82,'DEMO-Q-NHAN-DAU-XANH',27,87,NULL,'2026-10-20','2027-01-18',3.000,'PASSED',1,'2026-11-04 07:08:04.209463','2026-11-04 07:08:04.209463',81,NULL),(83,'DEMO-Q-NHAN-CHOCOLATE',28,88,NULL,'2026-10-19','2027-01-17',2.000,'PASSED',1,'2026-11-04 07:08:04.210765','2026-11-04 07:08:04.210765',82,NULL),(84,'DEMO-Q-NHAN-MUT-DAU',29,89,NULL,'2026-10-19','2027-01-17',2.000,'PASSED',1,'2026-11-04 07:08:04.211976','2026-11-04 07:08:04.211976',83,NULL),(85,'DEMO-Q-KEM-WHIPPING',30,90,NULL,'2026-10-29','2026-11-28',3.000,'PASSED',1,'2026-11-04 07:08:04.213509','2026-11-04 07:08:04.213509',84,NULL),(86,'DEMO-Q-HANH-NHAN',31,91,NULL,'2026-10-29','2026-11-28',2.000,'PASSED',1,'2026-11-04 07:08:04.215116','2026-11-04 07:08:04.215116',85,NULL),(87,'DEMO-Q-COM-MAU',32,92,NULL,'2026-10-29','2026-11-28',2.000,'PASSED',1,'2026-11-04 07:08:04.216273','2026-11-04 07:08:04.216273',86,NULL),(88,'DEMO-Q-HOP-BANH',8,93,NULL,'2026-06-27','2028-06-26',12.000,'PASSED',1,'2026-11-04 07:08:04.217644','2026-11-04 07:08:04.217644',87,NULL),(89,'DEMO-Q-TUI-BANH',34,94,NULL,'2026-06-27','2028-06-26',20.000,'PASSED',1,'2026-11-04 07:08:04.219260','2026-11-04 07:08:04.219260',88,NULL),(90,'DEMO-Q-DE-BANH',35,95,NULL,'2026-06-27','2028-06-26',10.000,'PASSED',1,'2026-11-04 07:08:04.220674','2026-11-04 07:08:04.220674',89,NULL),(91,'DEMO-Q-TEM-NHAN',36,96,NULL,'2026-06-27','2028-06-26',20.000,'PASSED',1,'2026-11-04 07:08:04.221943','2026-11-04 07:08:04.221943',90,NULL),(92,'NVL-TAM-ANH-DUONG-CAT-001',3,97,NULL,'2026-11-04','2027-11-04',6.000,'PASSED',1,'2026-11-04 07:11:02.589769','2026-11-04 07:11:02.589769',91,NULL),(93,'NVL-MINH-CHAU-KEM-WHIPPING-001',30,98,NULL,'2026-11-04','2026-12-04',52.000,'PASSED',1,'2026-11-04 07:11:02.596899','2026-11-04 07:11:02.596899',92,NULL),(94,'NVL-MINH-CHAU-CHOCOLATE-001',28,99,NULL,'2026-11-04','2027-02-02',14.500,'PASSED',1,'2026-11-04 07:11:02.599531','2026-11-04 07:11:02.599531',92,NULL),(95,'NVL-BAO-BI-AN-PHUC-DE-BANH-001',35,100,NULL,'2026-11-04','2028-11-03',100.000,'PASSED',1,'2026-11-04 07:11:02.602783','2026-11-04 07:11:02.602783',93,NULL),(96,'NVL-BAO-BI-AN-PHUC-HOP-BANH-001',8,101,NULL,'2026-11-04','2028-11-03',98.000,'PASSED',1,'2026-11-04 07:11:02.605135','2026-11-04 07:11:02.605135',93,NULL),(97,'NVL-TAM-ANH-DUONG-CAT-002',3,102,NULL,'2026-11-04','2027-11-04',0.715,'PASSED',1,'2026-11-04 08:27:00.703371','2026-11-04 08:27:00.703371',94,NULL),(98,'NVL-BAO-BI-AN-PHUC-HOP-BANH-002',8,103,NULL,'2026-11-04','2028-11-03',22.000,'PASSED',1,'2026-11-04 08:27:00.719469','2026-11-04 08:27:00.719469',95,NULL);
/*!40000 ALTER TABLE `ChiTietLo` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietLoBaoCaoSanXuat`
--

DROP TABLE IF EXISTS `ChiTietLoBaoCaoSanXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietLoBaoCaoSanXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaBaoCaoThanhPham` bigint unsigned NOT NULL,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaChiTietBaoCao` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ThanhPhamBaoCao_1` (`MaBaoCaoThanhPham`,`MaChiTietLo`),
  UNIQUE KEY `DuyNhat_ThanhPhamBaoCao_2` (`MaChiTietLo`),
  KEY `FK_ChiTietLoBaoCao_Dong` (`MaChiTietBaoCao`),
  CONSTRAINT `FK_ChiTietLoBaoCao_Dong` FOREIGN KEY (`MaChiTietBaoCao`) REFERENCES `ChiTietBaoCaoSanXuat` (`MaBanGhi`),
  CONSTRAINT `FK_ThanhPhamBaoCao_Chung` FOREIGN KEY (`MaBaoCaoThanhPham`) REFERENCES `BanBaoCaoSanXuat` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_ThanhPhamBaoCao_MaLoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietLoBaoCaoSanXuat_chk_1` CHECK ((`SoLuong` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietLoBaoCaoSanXuat`
--

LOCK TABLES `ChiTietLoBaoCaoSanXuat` WRITE;
/*!40000 ALTER TABLE `ChiTietLoBaoCaoSanXuat` DISABLE KEYS */;
/*!40000 ALTER TABLE `ChiTietLoBaoCaoSanXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietLoTraVe`
--

DROP TABLE IF EXISTS `ChiTietLoTraVe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietLoTraVe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaLoHang` bigint unsigned NOT NULL,
  `MaChiTietLoGoc` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `MaDeXuatXuLy` bigint unsigned DEFAULT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `MaChiTietKiemTraChatLuong` bigint unsigned DEFAULT NULL,
  `MaChiTietPhieuXuat` bigint unsigned DEFAULT NULL,
  `MaChiTietLoNhan` bigint unsigned DEFAULT NULL,
  `MaViTriNhan` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `UQ_LoTraVe_DeXuat` (`MaDeXuatXuLy`),
  UNIQUE KEY `UQ_TraVe_QC` (`MaChiTietKiemTraChatLuong`),
  UNIQUE KEY `UQ_TraKhach_LoNhan` (`MaChiTietLoNhan`),
  KEY `FK_LoTraVe_Goc` (`MaChiTietLoGoc`),
  KEY `FK_LoTraVe_Header` (`MaLoHang`),
  KEY `FK_TraKhach_PhieuXuat` (`MaChiTietPhieuXuat`),
  KEY `FK_TraKhach_ViTri` (`MaViTriNhan`),
  CONSTRAINT `FK_LoTraVe_DeXuat` FOREIGN KEY (`MaDeXuatXuLy`) REFERENCES `BanDeXuatXuLyNgoaiLe` (`MaBanGhi`),
  CONSTRAINT `FK_LoTraVe_Goc` FOREIGN KEY (`MaChiTietLoGoc`) REFERENCES `ChiTietLo` (`MaBanGhi`),
  CONSTRAINT `FK_LoTraVe_Header` FOREIGN KEY (`MaLoHang`) REFERENCES `LoHang` (`MaBanGhi`),
  CONSTRAINT `FK_TraKhach_LoNhan` FOREIGN KEY (`MaChiTietLoNhan`) REFERENCES `ChiTietLo` (`MaBanGhi`),
  CONSTRAINT `FK_TraKhach_PhieuXuat` FOREIGN KEY (`MaChiTietPhieuXuat`) REFERENCES `ChiTietPhieuKho` (`MaBanGhi`),
  CONSTRAINT `FK_TraKhach_ViTri` FOREIGN KEY (`MaViTriNhan`) REFERENCES `ViTriKho` (`MaBanGhi`),
  CONSTRAINT `FK_TraVe_QC` FOREIGN KEY (`MaChiTietKiemTraChatLuong`) REFERENCES `ChiTietKetQuaKiemTraQCAC` (`MaBanGhi`),
  CONSTRAINT `ChiTietLoTraVe_chk_1` CHECK ((`SoLuong` > 0)),
  CONSTRAINT `ChiTietLoTraVe_chk_2` CHECK (((((`MaDeXuatXuLy` is not null) + (`MaChiTietKiemTraChatLuong` is not null)) + (`MaChiTietPhieuXuat` is not null)) = 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietLoTraVe`
--

LOCK TABLES `ChiTietLoTraVe` WRITE;
/*!40000 ALTER TABLE `ChiTietLoTraVe` DISABLE KEYS */;
/*!40000 ALTER TABLE `ChiTietLoTraVe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `ChiTietNguyenLieuKeHoachSanXuat`
--

DROP TABLE IF EXISTS `ChiTietNguyenLieuKeHoachSanXuat`;
/*!50001 DROP VIEW IF EXISTS `ChiTietNguyenLieuKeHoachSanXuat`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `ChiTietNguyenLieuKeHoachSanXuat` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `MaKeHoachSanXuat`,
 1 AS `MaMatHang`,
 1 AS `SoLuongCan`,
 1 AS `LoaiChiTiet`,
 1 AS `SoLuongConThieu`,
 1 AS `SoLuongGoc`,
 1 AS `TyLeDuPhong`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `ChiTietNhuCauSanXuat`
--

DROP TABLE IF EXISTS `ChiTietNhuCauSanXuat`;
/*!50001 DROP VIEW IF EXISTS `ChiTietNhuCauSanXuat`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `ChiTietNhuCauSanXuat` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `MaBaoCaoSanXuat`,
 1 AS `MaMatHang`,
 1 AS `SoLuongHienCo`,
 1 AS `SoLuongCan`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `ChiTietPhieuKho`
--

DROP TABLE IF EXISTS `ChiTietPhieuKho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietPhieuKho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaPhieuKho` bigint unsigned NOT NULL,
  `MaChiTietYeuCauKho` bigint unsigned DEFAULT NULL,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `MaViTriKho` bigint unsigned NOT NULL,
  `NhomChatLuong` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `LyDoChenhLech` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaPhanCongKho` bigint unsigned DEFAULT NULL,
  `MaChiTietTraVe` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietPhieuKho_1` (`MaPhieuKho`,`MaChiTietYeuCauKho`,`MaChiTietLo`,`MaViTriKho`,`NhomChatLuong`),
  KEY `FK_PhieuKho_DongTra` (`MaChiTietTraVe`),
  KEY `KhoaNgoai_ChiTietPhieuKho_MaChiTietYeuCauKho` (`MaChiTietYeuCauKho`),
  KEY `KhoaNgoai_ChiTietPhieuKho_MaLoHang` (`MaChiTietLo`),
  KEY `KhoaNgoai_ChiTietPhieuKho_MaViTriKho` (`MaViTriKho`),
  KEY `KhoaNgoai_ChiTietPhieuKho_PhanCong` (`MaPhanCongKho`),
  CONSTRAINT `FK_PhieuKho_DongTra` FOREIGN KEY (`MaChiTietTraVe`) REFERENCES `ChiTietLoTraVe` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_ChiTietPhieuKho_MaChiTietYeuCauKho` FOREIGN KEY (`MaChiTietYeuCauKho`) REFERENCES `ChiTietPhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietPhieuKho_MaLoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietPhieuKho_MaPhieuKho` FOREIGN KEY (`MaPhieuKho`) REFERENCES `PhieuKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietPhieuKho_MaViTriKho` FOREIGN KEY (`MaViTriKho`) REFERENCES `ViTriKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietPhieuKho_PhanCong` FOREIGN KEY (`MaPhanCongKho`) REFERENCES `PhanCongKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietPhieuKho_chk_1` CHECK ((((`MaChiTietYeuCauKho` is not null) + (`MaChiTietTraVe` is not null)) = 1)),
  CONSTRAINT `ChiTietPhieuKho_chk_2` CHECK ((`SoLuong` > 0)),
  CONSTRAINT `ChiTietPhieuKho_chk_3` CHECK ((`NhomChatLuong` in (_utf8mb4'AVAILABLE',_utf8mb4'QUARANTINE')))
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietPhieuKho`
--

LOCK TABLES `ChiTietPhieuKho` WRITE;
/*!40000 ALTER TABLE `ChiTietPhieuKho` DISABLE KEYS */;
INSERT INTO `ChiTietPhieuKho` VALUES (61,61,79,65,11,'AVAILABLE',20.000,NULL,'2026-11-04 07:08:04.181887','2026-11-04 07:08:04.181887',NULL,NULL),(62,62,80,66,11,'AVAILABLE',15.000,NULL,'2026-11-04 07:08:04.184629','2026-11-04 07:08:04.184629',NULL,NULL),(63,63,81,67,11,'AVAILABLE',15.000,NULL,'2026-11-04 07:08:04.186401','2026-11-04 07:08:04.186401',NULL,NULL),(64,64,82,68,59,'AVAILABLE',30.000,NULL,'2026-11-04 07:08:04.188197','2026-11-04 07:08:04.188197',NULL,NULL),(65,65,83,69,17,'AVAILABLE',10.000,NULL,'2026-11-04 07:08:04.189728','2026-11-04 07:08:04.189728',NULL,NULL),(66,66,84,70,17,'AVAILABLE',15.000,NULL,'2026-11-04 07:08:04.191466','2026-11-04 07:08:04.191466',NULL,NULL),(67,67,85,71,59,'AVAILABLE',4.000,NULL,'2026-11-04 07:08:04.192952','2026-11-04 07:08:04.192952',NULL,NULL),(68,68,86,72,59,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.194300','2026-11-04 07:08:04.194300',NULL,NULL),(69,69,87,73,73,'AVAILABLE',5.000,NULL,'2026-11-04 07:08:04.196000','2026-11-04 07:08:04.196000',NULL,NULL),(70,70,88,74,73,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.197613','2026-11-04 07:08:04.197613',NULL,NULL),(71,71,89,75,73,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.199186','2026-11-04 07:08:04.199186',NULL,NULL),(72,72,90,76,17,'AVAILABLE',4.000,NULL,'2026-11-04 07:08:04.200820','2026-11-04 07:08:04.200820',NULL,NULL),(73,73,91,77,17,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.202426','2026-11-04 07:08:04.202426',NULL,NULL),(74,74,92,78,17,'AVAILABLE',12.000,NULL,'2026-11-04 07:08:04.203770','2026-11-04 07:08:04.203770',NULL,NULL),(75,75,93,79,89,'AVAILABLE',500.000,NULL,'2026-11-04 07:08:04.205388','2026-11-04 07:08:04.205388',NULL,NULL),(76,76,94,80,89,'AVAILABLE',300.000,NULL,'2026-11-04 07:08:04.207019','2026-11-04 07:08:04.207019',NULL,NULL),(77,77,95,81,23,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.208361','2026-11-04 07:08:04.208361',NULL,NULL),(78,78,96,82,23,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.209819','2026-11-04 07:08:04.209819',NULL,NULL),(79,79,97,83,23,'AVAILABLE',2.000,NULL,'2026-11-04 07:08:04.211188','2026-11-04 07:08:04.211188',NULL,NULL),(80,80,98,84,23,'AVAILABLE',2.000,NULL,'2026-11-04 07:08:04.212377','2026-11-04 07:08:04.212377',NULL,NULL),(81,81,99,85,26,'AVAILABLE',3.000,NULL,'2026-11-04 07:08:04.213938','2026-11-04 07:08:04.213938',NULL,NULL),(82,82,100,86,26,'AVAILABLE',2.000,NULL,'2026-11-04 07:08:04.215472','2026-11-04 07:08:04.215472',NULL,NULL),(83,83,101,87,26,'AVAILABLE',2.000,NULL,'2026-11-04 07:08:04.216752','2026-11-04 07:08:04.216752',NULL,NULL),(84,84,102,88,53,'AVAILABLE',12.000,NULL,'2026-11-04 07:08:04.217981','2026-11-04 07:08:04.217981',NULL,NULL),(85,85,103,89,53,'AVAILABLE',20.000,NULL,'2026-11-04 07:08:04.219630','2026-11-04 07:08:04.219630',NULL,NULL),(86,86,104,90,53,'AVAILABLE',10.000,NULL,'2026-11-04 07:08:04.221139','2026-11-04 07:08:04.221139',NULL,NULL),(87,87,105,91,53,'AVAILABLE',20.000,NULL,'2026-11-04 07:08:04.222307','2026-11-04 07:08:04.222307',NULL,NULL);
/*!40000 ALTER TABLE `ChiTietPhieuKho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietPhieuKiemKe`
--

DROP TABLE IF EXISTS `ChiTietPhieuKiemKe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietPhieuKiemKe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKhoKiemKe` bigint unsigned NOT NULL,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `MaViTriKho` bigint unsigned NOT NULL,
  `NhomChatLuong` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoLuongHeThong` decimal(18,3) NOT NULL,
  `SoLuongThucTe` decimal(18,3) DEFAULT NULL,
  `MaNguoiDem` bigint unsigned DEFAULT NULL,
  `NgayDem` datetime(6) DEFAULT NULL,
  `NguyenNhan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TrangThaiXuLy` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietKiemKe_1` (`MaKhoKiemKe`,`MaChiTietLo`,`MaViTriKho`,`NhomChatLuong`),
  KEY `KhoaNgoai_ChiTietKiemKe_MaLoHang` (`MaChiTietLo`),
  KEY `KhoaNgoai_ChiTietKiemKe_MaNguoiDem` (`MaNguoiDem`),
  KEY `KhoaNgoai_ChiTietKiemKe_MaViTriKho` (`MaViTriKho`),
  CONSTRAINT `KhoaNgoai_ChiTietKiemKe_MaKhoKiemKe` FOREIGN KEY (`MaKhoKiemKe`) REFERENCES `PhieuKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietKiemKe_MaLoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietKiemKe_MaNguoiDem` FOREIGN KEY (`MaNguoiDem`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietKiemKe_MaViTriKho` FOREIGN KEY (`MaViTriKho`) REFERENCES `ViTriKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietPhieuKiemKe_chk_1` CHECK ((`SoLuongHeThong` >= 0)),
  CONSTRAINT `ChiTietPhieuKiemKe_chk_2` CHECK (((`SoLuongThucTe` is null) or (`SoLuongThucTe` >= 0))),
  CONSTRAINT `ChiTietPhieuKiemKe_chk_3` CHECK ((`NhomChatLuong` in (_utf8mb4'AVAILABLE',_utf8mb4'QUARANTINE'))),
  CONSTRAINT `ChiTietPhieuKiemKe_chk_4` CHECK ((`TrangThaiXuLy` in (_utf8mb4'NONE',_utf8mb4'PENDING_APPROVAL',_utf8mb4'RESOLVED')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietPhieuKiemKe`
--

LOCK TABLES `ChiTietPhieuKiemKe` WRITE;
/*!40000 ALTER TABLE `ChiTietPhieuKiemKe` DISABLE KEYS */;
/*!40000 ALTER TABLE `ChiTietPhieuKiemKe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChiTietPhieuYeuCauNhapXuat`
--

DROP TABLE IF EXISTS `ChiTietPhieuYeuCauNhapXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChiTietPhieuYeuCauNhapXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaYeuCauKho` bigint unsigned NOT NULL,
  `MaMatHang` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ChiTietYeuCauKho_1` (`MaYeuCauKho`,`MaMatHang`),
  KEY `KhoaNgoai_ChiTietYeuCauKho_MaMatHang` (`MaMatHang`),
  CONSTRAINT `KhoaNgoai_ChiTietYeuCauKho_MaMatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_ChiTietYeuCauKho_MaYeuCauKho` FOREIGN KEY (`MaYeuCauKho`) REFERENCES `PhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `ChiTietPhieuYeuCauNhapXuat_chk_1` CHECK ((`SoLuong` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=132 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChiTietPhieuYeuCauNhapXuat`
--

LOCK TABLES `ChiTietPhieuYeuCauNhapXuat` WRITE;
/*!40000 ALTER TABLE `ChiTietPhieuYeuCauNhapXuat` DISABLE KEYS */;
INSERT INTO `ChiTietPhieuYeuCauNhapXuat` VALUES (79,65,1,20.000,NULL,'2026-11-04 07:08:04.181396','2026-11-04 07:08:04.181396'),(80,66,1,15.000,NULL,'2026-11-04 07:08:04.184419','2026-11-04 07:08:04.184419'),(81,67,1,15.000,NULL,'2026-11-04 07:08:04.186215','2026-11-04 07:08:04.186215'),(82,68,1,30.000,NULL,'2026-11-04 07:08:04.188006','2026-11-04 07:08:04.188006'),(83,69,4,10.000,NULL,'2026-11-04 07:08:04.189594','2026-11-04 07:08:04.189594'),(84,70,4,15.000,NULL,'2026-11-04 07:08:04.191167','2026-11-04 07:08:04.191167'),(85,71,15,4.000,NULL,'2026-11-04 07:08:04.192759','2026-11-04 07:08:04.192759'),(86,72,16,3.000,NULL,'2026-11-04 07:08:04.194173','2026-11-04 07:08:04.194173'),(87,73,3,5.000,NULL,'2026-11-04 07:08:04.195854','2026-11-04 07:08:04.195854'),(88,74,18,3.000,NULL,'2026-11-04 07:08:04.197411','2026-11-04 07:08:04.197411'),(89,75,19,3.000,NULL,'2026-11-04 07:08:04.199042','2026-11-04 07:08:04.199042'),(90,76,21,4.000,NULL,'2026-11-04 07:08:04.200610','2026-11-04 07:08:04.200610'),(91,77,22,3.000,NULL,'2026-11-04 07:08:04.202265','2026-11-04 07:08:04.202265'),(92,78,5,12.000,NULL,'2026-11-04 07:08:04.203613','2026-11-04 07:08:04.203613'),(93,79,24,500.000,NULL,'2026-11-04 07:08:04.205199','2026-11-04 07:08:04.205199'),(94,80,25,300.000,NULL,'2026-11-04 07:08:04.206900','2026-11-04 07:08:04.206900'),(95,81,26,3.000,NULL,'2026-11-04 07:08:04.208191','2026-11-04 07:08:04.208191'),(96,82,27,3.000,NULL,'2026-11-04 07:08:04.209703','2026-11-04 07:08:04.209703'),(97,83,28,2.000,NULL,'2026-11-04 07:08:04.211062','2026-11-04 07:08:04.211062'),(98,84,29,2.000,NULL,'2026-11-04 07:08:04.212252','2026-11-04 07:08:04.212252'),(99,85,30,3.000,NULL,'2026-11-04 07:08:04.213807','2026-11-04 07:08:04.213807'),(100,86,31,2.000,NULL,'2026-11-04 07:08:04.215357','2026-11-04 07:08:04.215357'),(101,87,32,2.000,NULL,'2026-11-04 07:08:04.216592','2026-11-04 07:08:04.216592'),(102,88,8,12.000,NULL,'2026-11-04 07:08:04.217870','2026-11-04 07:08:04.217870'),(103,89,34,20.000,NULL,'2026-11-04 07:08:04.219506','2026-11-04 07:08:04.219506'),(104,90,35,10.000,NULL,'2026-11-04 07:08:04.220997','2026-11-04 07:08:04.220997'),(105,91,36,20.000,NULL,'2026-11-04 07:08:04.222194','2026-11-04 07:08:04.222194'),(106,92,3,6.000,NULL,'2026-11-04 07:11:24.948381','2026-11-04 07:11:24.948381'),(107,92,8,98.000,NULL,'2026-11-04 07:11:24.948969','2026-11-04 07:11:24.948969'),(108,92,28,14.500,NULL,'2026-11-04 07:11:24.949190','2026-11-04 07:11:24.949190'),(109,92,30,52.000,NULL,'2026-11-04 07:11:24.949348','2026-11-04 07:11:24.949348'),(110,92,35,100.000,NULL,'2026-11-04 07:11:24.949541','2026-11-04 07:11:24.949541'),(118,93,1,22.000,NULL,'2026-11-04 07:12:11.496232','2026-11-04 07:12:11.496232'),(119,93,3,5.000,NULL,'2026-11-04 07:12:11.496685','2026-11-04 07:12:11.496685'),(120,93,4,11.000,NULL,'2026-11-04 07:12:11.496933','2026-11-04 07:12:11.496933'),(121,93,8,12.000,NULL,'2026-11-04 07:12:11.497269','2026-11-04 07:12:11.497269'),(122,93,28,2.000,NULL,'2026-11-04 07:12:11.497480','2026-11-04 07:12:11.497480'),(123,93,30,3.000,NULL,'2026-11-04 07:12:11.497682','2026-11-04 07:12:11.497682'),(124,93,35,10.000,NULL,'2026-11-04 07:12:11.497963','2026-11-04 07:12:11.497963'),(127,94,3,0.715,NULL,'2026-11-04 08:27:25.725885','2026-11-04 08:27:25.725885'),(128,94,8,22.000,NULL,'2026-11-04 08:27:25.726427','2026-11-04 08:27:25.726427'),(129,95,1,2.420,NULL,'2026-11-04 08:27:49.240256','2026-11-04 08:27:49.240256'),(130,95,4,0.715,NULL,'2026-11-04 08:27:49.240621','2026-11-04 08:27:49.240621'),(131,95,5,5.500,NULL,'2026-11-04 08:27:49.240830','2026-11-04 08:27:49.240830');
/*!40000 ALTER TABLE `ChiTietPhieuYeuCauNhapXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ChungTuBuQC`
--

DROP TABLE IF EXISTS `ChungTuBuQC`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ChungTuBuQC` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKetQuaKiemTra` bigint unsigned NOT NULL,
  `PhienBanGoc` int NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `LyDo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `DuLieuTruoc` json NOT NULL,
  `DuLieuSau` json NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `UQ_BuQC_PhienBan` (`MaKetQuaKiemTra`,`PhienBanGoc`),
  KEY `FK_BuQC_Nguoi` (`MaNguoiTao`),
  CONSTRAINT `FK_BuQC_KetQua` FOREIGN KEY (`MaKetQuaKiemTra`) REFERENCES `KetQuaKiemTraQCAC` (`MaBanGhi`),
  CONSTRAINT `FK_BuQC_Nguoi` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ChungTuBuQC`
--

LOCK TABLES `ChungTuBuQC` WRITE;
/*!40000 ALTER TABLE `ChungTuBuQC` DISABLE KEYS */;
/*!40000 ALTER TABLE `ChungTuBuQC` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `CongViec`
--

DROP TABLE IF EXISTS `CongViec`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `CongViec` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TieuDe` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `BatDauLuc` datetime(6) NOT NULL,
  `KetThucLuc` datetime(6) NOT NULL,
  `MucDoUuTien` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaDotKiemKe` bigint unsigned DEFAULT NULL,
  `MaDonMuaHang` bigint unsigned DEFAULT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaYeuCauKho` bigint unsigned DEFAULT NULL,
  `LoaiCongViec` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `MaNguoiPhuTrach` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_CongViec_1` (`Ma`),
  KEY `KhoaNgoai_CongViec_MaDonMuaHang` (`MaDonMuaHang`),
  KEY `KhoaNgoai_CongViec_MaDotKiemKe` (`MaDotKiemKe`),
  KEY `KhoaNgoai_CongViec_MaNguoiTao` (`MaNguoiTao`),
  KEY `KhoaNgoai_CongViec_NguoiPhuTrach` (`MaNguoiPhuTrach`),
  KEY `KhoaNgoai_CongViec_YeuCauKho` (`MaYeuCauKho`),
  CONSTRAINT `KhoaNgoai_CongViec_MaDonMuaHang` FOREIGN KEY (`MaDonMuaHang`) REFERENCES `DonMuaHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_CongViec_MaDotKiemKe` FOREIGN KEY (`MaDotKiemKe`) REFERENCES `DotKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_CongViec_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_CongViec_NguoiPhuTrach` FOREIGN KEY (`MaNguoiPhuTrach`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_CongViec_YeuCauKho` FOREIGN KEY (`MaYeuCauKho`) REFERENCES `PhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `CongViec_chk_1` CHECK ((`KetThucLuc` > `BatDauLuc`)),
  CONSTRAINT `CongViec_chk_2` CHECK ((`MucDoUuTien` in (_utf8mb4'LOW',_utf8mb4'NORMAL',_utf8mb4'HIGH'))),
  CONSTRAINT `CongViec_chk_3` CHECK ((`TrangThai` in (_utf8mb4'PLANNED',_utf8mb4'IN_PROGRESS',_utf8mb4'COMPLETED',_utf8mb4'CANCELLED')))
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `CongViec`
--

LOCK TABLES `CongViec` WRITE;
/*!40000 ALTER TABLE `CongViec` DISABLE KEYS */;
INSERT INTO `CongViec` VALUES (8,'CV-KIEM-TRA-NGUYEN-VAT-LIEU-NGUYE-001','Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-28',NULL,'2026-11-05 01:00:00.000000','2026-11-05 02:00:00.000000','NORMAL','COMPLETED',4,NULL,10,3,'2026-11-04 07:10:24.278470','2026-11-04 07:10:39.521639',NULL,'LOT_INSPECTION',NULL),(9,'CV-XUAT-AHTOR-001','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-001',NULL,'2026-11-04 07:12:40.127000','2026-11-04 08:12:40.127000','NORMAL','CANCELLED',NULL,NULL,5,2,'2026-11-04 07:12:40.146828','2026-11-04 07:12:45.530281',93,'WAREHOUSE_OUT',5),(10,'CV-XUAT-AHTOR-002','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-001',NULL,'2026-11-04 07:12:40.127000','2026-11-04 08:12:40.127000','NORMAL','CANCELLED',NULL,NULL,5,2,'2026-11-04 07:12:40.149703','2026-11-04 07:12:45.530674',93,'WAREHOUSE_OUT',5),(11,'CV-XUAT-AHTOR-003','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-001',NULL,'2026-11-04 07:20:11.979000','2026-11-04 08:20:11.979000','NORMAL','IN_PROGRESS',NULL,NULL,5,2,'2026-11-04 07:12:45.536605','2026-11-04 07:20:11.995171',93,'WAREHOUSE_OUT',5),(12,'CV-XUAT-AHTOR-004','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-001',NULL,'2026-11-04 07:20:11.979000','2026-11-04 08:20:11.979000','NORMAL','IN_PROGRESS',NULL,NULL,5,2,'2026-11-04 07:12:45.538155','2026-11-04 07:20:11.995554',93,'WAREHOUSE_OUT',5),(13,'CV-NHAP-AHTOR-001','Xử lý yêu cầu kho YC-NHAP-NVL-AHTOR-001',NULL,'2026-11-04 07:19:56.294000','2026-11-04 08:19:56.294000','NORMAL','IN_PROGRESS',NULL,NULL,5,1,'2026-11-04 07:19:56.314384','2026-11-04 07:19:56.314384',92,'WAREHOUSE_IN',5),(14,'CV-KIEM-TRA-NGUYEN-VAT-LIEU-NGUYE-002','Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-29',NULL,'2026-11-06 01:00:00.000000','2026-11-06 02:00:00.000000','NORMAL','COMPLETED',5,NULL,10,3,'2026-11-04 08:26:23.028234','2026-11-04 08:26:40.068866',NULL,'LOT_INSPECTION',NULL),(15,'CV-NHAP-AHTOR-002','Xử lý yêu cầu kho YC-NHAP-NVL-AHTOR-002',NULL,'2026-11-04 08:53:38.137000','2026-11-04 09:53:38.137000','NORMAL','IN_PROGRESS',NULL,NULL,5,1,'2026-11-04 08:53:38.161239','2026-11-04 08:53:38.161239',94,'WAREHOUSE_IN',5),(16,'CV-XUAT-AHTOR-005','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-002',NULL,'2026-11-04 08:54:31.549000','2026-11-04 09:54:31.549000','NORMAL','CANCELLED',NULL,NULL,5,2,'2026-11-04 08:54:31.590179','2026-11-04 08:54:50.334301',95,'WAREHOUSE_OUT',5),(17,'CV-XUAT-AHTOR-006','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-002',NULL,'2026-11-04 08:54:50.309000','2026-11-04 09:54:50.309000','NORMAL','IN_PROGRESS',NULL,NULL,5,1,'2026-11-04 08:54:50.341497','2026-11-04 08:54:50.341497',95,'WAREHOUSE_OUT',5),(18,'CV-XUAT-AHTOR-007','Xử lý yêu cầu kho YC-XUAT-NVL-AHTOR-002',NULL,'2026-11-04 08:54:50.309000','2026-11-04 09:54:50.309000','NORMAL','IN_PROGRESS',NULL,NULL,5,1,'2026-11-04 08:54:50.343667','2026-11-04 08:54:50.343667',95,'WAREHOUSE_OUT',5);
/*!40000 ALTER TABLE `CongViec` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `DonHang`
--

DROP TABLE IF EXISTS `DonHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `DonHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaKhachHang` bigint unsigned NOT NULL,
  `DiaChiGiaoHang` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaTinhThanhGiao` int DEFAULT NULL,
  `MaPhuongXaGiao` int DEFAULT NULL,
  `SoNhaTenDuongGiao` varchar(300) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NgayGiaoChamNhat` date NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNguoiTiepNhan` bigint unsigned DEFAULT NULL,
  `NgayTiepNhan` datetime(6) DEFAULT NULL,
  `MaNguoiDuyet` bigint unsigned DEFAULT NULL,
  `NgayDuyet` datetime(6) DEFAULT NULL,
  `LyDoTuChoi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TongTienBaoGia` decimal(19,4) NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_DonHang_1` (`Ma`),
  KEY `ChiMuc_DonHang_1` (`MaKhachHang`,`TrangThai`,`NgayTao`),
  KEY `ChiMuc_DonHang_2` (`TrangThai`,`NgayTao`),
  KEY `KhoaNgoai_DonHang_MaNguoiDuyet` (`MaNguoiDuyet`),
  KEY `KhoaNgoai_DonHang_MaNguoiTiepNhan` (`MaNguoiTiepNhan`),
  CONSTRAINT `KhoaNgoai_DonHang_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DonHang_MaNguoiDuyet` FOREIGN KEY (`MaNguoiDuyet`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DonHang_MaNguoiTiepNhan` FOREIGN KEY (`MaNguoiTiepNhan`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `DonHang_chk_1` CHECK ((`TrangThai` in (_utf8mb4'SUBMITTED',_utf8mb4'RECEIVED',_utf8mb4'APPROVED',_utf8mb4'REJECTED',_utf8mb4'IN_PROGRESS',_utf8mb4'COMPLETED'))),
  CONSTRAINT `DonHang_chk_2` CHECK ((`TongTienBaoGia` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `DonHang`
--

LOCK TABLES `DonHang` WRITE;
/*!40000 ALTER TABLE `DonHang` DISABLE KEYS */;
INSERT INTO `DonHang` VALUES (7,'DH-KHACHHANG-01',1,'nha trang',NULL,NULL,NULL,'2026-11-30',NULL,'APPROVED',3,'2026-11-04 07:08:27.834210',10,'2026-11-04 07:08:51.406445',NULL,25000000.0000,3,'2026-11-04 07:08:17.783366','2026-11-04 07:08:51.406445'),(8,'DH-KHACHHANG-02',1,'nha trang',NULL,NULL,NULL,'2026-11-04',NULL,'SUBMITTED',NULL,NULL,NULL,NULL,NULL,18000.0000,1,'2026-11-04 07:13:58.989065','2026-11-04 07:13:58.989065'),(9,'DH-KHACHHANG-03',1,'nha trang',NULL,NULL,NULL,'2026-11-04',NULL,'SUBMITTED',NULL,NULL,NULL,NULL,NULL,18000.0000,1,'2026-11-04 07:19:27.782611','2026-11-04 07:19:27.782611'),(10,'DH-KHACHHANG-04',1,'nha trang',NULL,NULL,NULL,'2026-11-30',NULL,'APPROVED',3,'2026-11-04 08:23:58.948819',10,'2026-11-04 08:24:31.109966',NULL,680000.0000,3,'2026-11-04 08:23:44.902133','2026-11-04 08:24:31.109966'),(11,'DH-KHACHHANG-05',1,'12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa',56,22366,'12 trần quý cáp','2026-12-30',NULL,'APPROVED',3,'2026-11-24 09:24:45.208246',10,'2026-11-24 09:30:37.625940',NULL,14300000.0000,3,'2026-11-24 09:21:54.466871','2026-11-24 09:30:37.625940');
/*!40000 ALTER TABLE `DonHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `DonMuaHang`
--

DROP TABLE IF EXISTS `DonMuaHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `DonMuaHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaKeHoachKinhDoanh` bigint unsigned DEFAULT NULL,
  `MaNhaCungCap` bigint unsigned DEFAULT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `NgayGiaoDuKien` date NOT NULL,
  `DieuKhoanGiaoHang` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `TongTien` decimal(19,4) NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaBaoCaoSanXuat` bigint unsigned DEFAULT NULL,
  `LoaiNguonDonMua` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PLAN',
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_DonMuaHang_1` (`Ma`),
  UNIQUE KEY `DuyNhat_DonMuaHang_2` (`MaKeHoachKinhDoanh`),
  KEY `FK_DonMuaHang_BaoCaoSanXuat` (`MaBaoCaoSanXuat`),
  KEY `KhoaNgoai_DonMuaHang_MaNguoiTao` (`MaNguoiTao`),
  KEY `KhoaNgoai_DonMuaHang_MaNhaCungCap` (`MaNhaCungCap`),
  CONSTRAINT `FK_DonMuaHang_BaoCaoSanXuat` FOREIGN KEY (`MaBaoCaoSanXuat`) REFERENCES `BanBaoCaoSanXuat` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_DonMuaHang_MaKeHoachKinhDoanh` FOREIGN KEY (`MaKeHoachKinhDoanh`) REFERENCES `KeHoachMuaBan` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DonMuaHang_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_DonMuaHang_MaNhaCungCap` FOREIGN KEY (`MaNhaCungCap`) REFERENCES `NhaCungCap` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `DonMuaHang_chk_1` CHECK ((((`LoaiNguonDonMua` = _utf8mb4'PLAN') and (`MaKeHoachKinhDoanh` is not null)) or ((`LoaiNguonDonMua` = _utf8mb4'REPORT') and (`MaKeHoachKinhDoanh` is null) and (`MaBaoCaoSanXuat` is not null)) or ((`LoaiNguonDonMua` = _utf8mb4'MANUAL') and (`MaKeHoachKinhDoanh` is null) and (`MaBaoCaoSanXuat` is null)))),
  CONSTRAINT `DonMuaHang_chk_2` CHECK ((`TrangThai` in (_utf8mb4'PENDING',_utf8mb4'PARTIALLY_RECEIVED',_utf8mb4'RECEIVED',_utf8mb4'CANCELLED'))),
  CONSTRAINT `DonMuaHang_chk_3` CHECK ((`TongTien` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `DonMuaHang`
--

LOCK TABLES `DonMuaHang` WRITE;
/*!40000 ALTER TABLE `DonMuaHang` DISABLE KEYS */;
INSERT INTO `DonMuaHang` VALUES (64,'DEMO-Q-BOT-SOM',64,1,4,'2026-10-23','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',360000.0000,1,'2026-11-04 07:08:04.179510','2026-11-04 07:08:04.179510',NULL,'PLAN'),(65,'DEMO-Q-BOT-CUNG-HAN-1',65,3,4,'2026-10-25','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',270000.0000,1,'2026-11-04 07:08:04.183483','2026-11-04 07:08:04.183483',NULL,'PLAN'),(66,'DEMO-Q-BOT-CUNG-HAN-2',66,3,4,'2026-10-30','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',270000.0000,1,'2026-11-04 07:08:04.185691','2026-11-04 07:08:04.185691',NULL,'PLAN'),(67,'DEMO-Q-BOT-HAN-XA',67,3,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',540000.0000,1,'2026-11-04 07:08:04.187383','2026-11-04 07:08:04.187383',NULL,'PLAN'),(68,'DEMO-Q-BO-SOM',68,2,4,'2026-10-27','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',1800000.0000,1,'2026-11-04 07:08:04.189064','2026-11-04 07:08:04.189064',NULL,'PLAN'),(69,'DEMO-Q-BO-HAN-XA',69,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',2700000.0000,1,'2026-11-04 07:08:04.190594','2026-11-04 07:08:04.190594',NULL,'PLAN'),(70,'DEMO-Q-BOT-BAP',70,1,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',96000.0000,1,'2026-11-04 07:08:04.192188','2026-11-04 07:08:04.192188',NULL,'PLAN'),(71,'DEMO-Q-BOT-CACAO',71,3,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',540000.0000,1,'2026-11-04 07:08:04.193727','2026-11-04 07:08:04.193727',NULL,'PLAN'),(72,'DEMO-Q-DUONG-CAT',72,1,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',110000.0000,1,'2026-11-04 07:08:04.195262','2026-11-04 07:08:04.195262',NULL,'PLAN'),(73,'DEMO-Q-DUONG-BOT',73,1,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',90000.0000,1,'2026-11-04 07:08:04.196830','2026-11-04 07:08:04.196830',NULL,'PLAN'),(74,'DEMO-Q-MUOI',74,1,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',36000.0000,1,'2026-11-04 07:08:04.198439','2026-11-04 07:08:04.198439',NULL,'PLAN'),(75,'DEMO-Q-SUA-TUOI',75,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',140000.0000,1,'2026-11-04 07:08:04.199858','2026-11-04 07:08:04.199858',NULL,'PLAN'),(76,'DEMO-Q-SUA-DAC',76,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',195000.0000,1,'2026-11-04 07:08:04.201702','2026-11-04 07:08:04.201702',NULL,'PLAN'),(77,'DEMO-Q-TRUNG',77,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',30000.0000,1,'2026-11-04 07:08:04.203118','2026-11-04 07:08:04.203118',NULL,'PLAN'),(78,'DEMO-Q-MEN-NO',78,1,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',90000.0000,1,'2026-11-04 07:08:04.204647','2026-11-04 07:08:04.204647',NULL,'PLAN'),(79,'DEMO-Q-BOT-NO',79,1,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',36000.0000,1,'2026-11-04 07:08:04.206260','2026-11-04 07:08:04.206260',NULL,'PLAN'),(80,'DEMO-Q-NHAN-DAU-DO',80,3,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',165000.0000,1,'2026-11-04 07:08:04.207761','2026-11-04 07:08:04.207761',NULL,'PLAN'),(81,'DEMO-Q-NHAN-DAU-XANH',81,3,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',135000.0000,1,'2026-11-04 07:08:04.209239','2026-11-04 07:08:04.209239',NULL,'PLAN'),(82,'DEMO-Q-NHAN-CHOCOLATE',82,3,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',300000.0000,1,'2026-11-04 07:08:04.210548','2026-11-04 07:08:04.210548',NULL,'PLAN'),(83,'DEMO-Q-NHAN-MUT-DAU',83,3,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',190000.0000,1,'2026-11-04 07:08:04.211811','2026-11-04 07:08:04.211811',NULL,'PLAN'),(84,'DEMO-Q-KEM-WHIPPING',84,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',420000.0000,1,'2026-11-04 07:08:04.213314','2026-11-04 07:08:04.213314',NULL,'PLAN'),(85,'DEMO-Q-HANH-NHAN',85,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',480000.0000,1,'2026-11-04 07:08:04.214866','2026-11-04 07:08:04.214866',NULL,'PLAN'),(86,'DEMO-Q-COM-MAU',86,2,4,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',170000.0000,1,'2026-11-04 07:08:04.216105','2026-11-04 07:08:04.216105',NULL,'PLAN'),(87,'DEMO-Q-HOP-BANH',87,4,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',60000.0000,1,'2026-11-04 07:08:04.217479','2026-11-04 07:08:04.217479',NULL,'PLAN'),(88,'DEMO-Q-TUI-BANH',88,4,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',10000.0000,1,'2026-11-04 07:08:04.218986','2026-11-04 07:08:04.218986',NULL,'PLAN'),(89,'DEMO-Q-DE-BANH',89,4,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',35000.0000,1,'2026-11-04 07:08:04.220407','2026-11-04 07:08:04.220407',NULL,'PLAN'),(90,'DEMO-Q-TEM-NHAN',90,4,4,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECEIVED',6000.0000,1,'2026-11-04 07:08:04.221782','2026-11-04 07:08:04.221782',NULL,'PLAN'),(91,'DM-NHIEUNHACUNGCAP-01',91,NULL,4,'2026-11-05','k','PENDING',10427000.0000,1,'2026-11-04 07:10:02.378220','2026-11-04 07:10:02.378220',2,'PLAN'),(92,'DM-NHIEUNHACUNGCAP-02',92,NULL,4,'2026-11-06','k','PENDING',125730.0000,1,'2026-11-04 08:25:59.651710','2026-11-04 08:25:59.651710',3,'PLAN');
/*!40000 ALTER TABLE `DonMuaHang` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_unicode_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'IGNORE_SPACE,ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`warehouse`@`%`*/ /*!50003 TRIGGER `KiemDuyetDonMua` BEFORE INSERT ON `DonMuaHang` FOR EACH ROW BEGIN IF NEW.LoaiNguonDonMua='MANUAL' THEN  IF NEW.MaKeHoachKinhDoanh IS NOT NULL OR NEW.MaBaoCaoSanXuat IS NOT NULL THEN   SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Don mua lap truc tiep khong gan ke hoach hoac bao cao';  END IF; ELSEIF NEW.LoaiNguonDonMua<>'PLAN' OR NEW.MaKeHoachKinhDoanh IS NULL OR  NOT EXISTS (SELECT 1 FROM KeHoachMuaBan WHERE MaBanGhi=NEW.MaKeHoachKinhDoanh AND Kieu='PURCHASE' AND TrangThai='APPROVED') THEN  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Chi mua NVL tu ke hoach da duoc phe duyet'; END IF; END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `DonViTinh`
--

DROP TABLE IF EXISTS `DonViTinh`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `DonViTinh` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_DonViTinh_1` (`Ma`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `DonViTinh`
--

LOCK TABLES `DonViTinh` WRITE;
/*!40000 ALTER TABLE `DonViTinh` DISABLE KEYS */;
INSERT INTO `DonViTinh` VALUES (1,'UNI-0001','kg','2026-11-04 06:53:40.315156','2026-11-04 06:53:40.315156'),(2,'UNI-0002','cái','2026-11-04 06:53:40.316242','2026-11-04 06:53:40.316242'),(3,'M','mét','2026-11-04 06:53:40.317075','2026-11-04 06:53:40.317075'),(4,'BO','bộ','2026-11-04 06:53:40.318344','2026-11-04 06:53:40.318344'),(5,'HOP','hộp','2026-11-04 06:53:40.319056','2026-11-04 06:53:40.319056'),(6,'KG','kg','2026-11-04 06:53:40.319835','2026-11-04 06:53:40.319835'),(7,'LIT','lít','2026-11-04 06:53:40.320205','2026-11-04 06:53:40.320205'),(8,'QUA','quả','2026-11-04 06:53:40.321037','2026-11-04 06:53:40.321037'),(9,'G','g','2026-11-04 06:53:40.321557','2026-11-04 06:53:40.321557'),(10,'CAI','cái','2026-11-04 06:53:40.322043','2026-11-04 06:53:40.322043'),(11,'O','ổ','2026-11-04 06:53:40.322725','2026-11-04 06:53:40.322725');
/*!40000 ALTER TABLE `DonViTinh` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `DotKiemKe`
--

DROP TABLE IF EXISTS `DotKiemKe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `DotKiemKe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `NgayDuKien` date NOT NULL,
  `BatDauLuc` datetime(6) DEFAULT NULL,
  `KetThucLuc` datetime(6) DEFAULT NULL,
  `LoaiMatHang` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `LoaiDot` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'COUNT',
  `LoaiKiemTra` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DiaDiem` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `MaKeHoachMuaQC` bigint unsigned DEFAULT NULL,
  `MaKeHoachSanXuatQC` bigint unsigned DEFAULT NULL,
  `KiemSoLuong` tinyint(1) NOT NULL DEFAULT '0',
  `KiemChatLuong` tinyint(1) NOT NULL DEFAULT '1',
  `BienBanKetLuan` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `BienBanTrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DRAFT',
  `BienBanNguoiLap` bigint unsigned DEFAULT NULL,
  `BienBanNgayGui` datetime(6) DEFAULT NULL,
  `BienBanDuLieu` json DEFAULT NULL,
  `NgoaiLeMoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgoaiLeTrangThai` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NONE',
  `NgoaiLeCachXuLy` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgoaiLeMaXuong` bigint unsigned DEFAULT NULL,
  `NgoaiLeNguoiXuLy` bigint unsigned DEFAULT NULL,
  `NgoaiLeYKienPheDuyet` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgoaiLeNguoiDuyet` bigint unsigned DEFAULT NULL,
  `NguoiLapBienBanDuocChon` bigint unsigned DEFAULT NULL,
  `KiemTheoKeHoach` tinyint NOT NULL DEFAULT '0',
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_DotKiemKe_1` (`Ma`),
  KEY `KhoaNgoai_DotKiemKe_MaNguoiTao` (`MaNguoiTao`),
  KEY `FK_QC009_MaKeHoachMuaQC` (`MaKeHoachMuaQC`),
  KEY `FK_QC009_MaKeHoachSanXuatQC` (`MaKeHoachSanXuatQC`),
  CONSTRAINT `FK_QC009_MaKeHoachMuaQC` FOREIGN KEY (`MaKeHoachMuaQC`) REFERENCES `KeHoachMuaBan` (`MaBanGhi`),
  CONSTRAINT `FK_QC009_MaKeHoachSanXuatQC` FOREIGN KEY (`MaKeHoachSanXuatQC`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_DotKiemKe_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `DotKiemKe_chk_1` CHECK ((`TrangThai` in (_utf8mb4'PLANNED',_utf8mb4'IN_PROGRESS',_utf8mb4'COMPLETED',_utf8mb4'CLOSED',_utf8mb4'CANCELLED'))),
  CONSTRAINT `DotKiemKe_chk_2` CHECK (((`LoaiMatHang` is null) or (`LoaiMatHang` in (_utf8mb4'MATERIAL',_utf8mb4'FINISHED_PRODUCT')))),
  CONSTRAINT `DotKiemKe_chk_3` CHECK ((`LoaiDot` in (_utf8mb4'COUNT',_utf8mb4'QUALITY_CHECK'))),
  CONSTRAINT `DotKiemKe_chk_4` CHECK (((`LoaiKiemTra` is null) or (`LoaiKiemTra` in (_utf8mb4'MATERIAL',_utf8mb4'FINISHED_PRODUCT'))))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `DotKiemKe`
--

LOCK TABLES `DotKiemKe` WRITE;
/*!40000 ALTER TABLE `DotKiemKe` DISABLE KEYS */;
INSERT INTO `DotKiemKe` VALUES (4,'DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-001',10,'2026-11-05','2026-11-05 01:00:00.000000','2026-11-05 02:00:00.000000','MATERIAL','COMPLETED',NULL,6,'2026-11-04 07:10:24.271815','2026-11-04 07:11:02.606659','QUALITY_CHECK','MATERIAL','Khu kiểm tra lô hàng',91,NULL,0,1,'ok\n','SUBMITTED',7,'2026-11-04 07:10:52.834263','[{\"unit\": \"kg\", \"issue\": null, \"lot_id\": null, \"item_id\": \"3\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Đường cát\", \"expiry_date\": \"2027-11-04\", \"supplier_id\": \"1\", \"inspected_at\": \"2026-11-04T07:10:39.511Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"6.000\", \"saved_life_days\": 365, \"shelf_life_days\": 365, \"system_quantity\": \"6.000\", \"usable_quantity\": \"6.000\", \"counted_quantity\": null, \"planned_quantity\": \"6.000\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"6.000\", \"required_quantity\": \"6.000\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"6.000\", \"remaining_quantity\": \"6.000\", \"supplier_life_days\": 365, \"difference_quantity\": null, \"purchase_order_line_id\": \"97\", \"missing_received_quantity\": \"0.000\"}, {\"unit\": \"lít\", \"issue\": null, \"lot_id\": null, \"item_id\": \"30\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Kem whipping\", \"expiry_date\": \"2026-12-04\", \"supplier_id\": \"3\", \"inspected_at\": \"2026-11-04T07:10:39.514Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"52.000\", \"saved_life_days\": 30, \"shelf_life_days\": 30, \"system_quantity\": \"52.000\", \"usable_quantity\": \"52.000\", \"counted_quantity\": null, \"planned_quantity\": \"52.000\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"52.000\", \"required_quantity\": \"52.000\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"52.000\", \"remaining_quantity\": \"52.000\", \"supplier_life_days\": 30, \"difference_quantity\": null, \"purchase_order_line_id\": \"98\", \"missing_received_quantity\": \"0.000\"}, {\"unit\": \"kg\", \"issue\": null, \"lot_id\": null, \"item_id\": \"28\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Chocolate\", \"expiry_date\": \"2027-02-02\", \"supplier_id\": \"3\", \"inspected_at\": \"2026-11-04T07:10:39.516Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"14.500\", \"saved_life_days\": 90, \"shelf_life_days\": 90, \"system_quantity\": \"14.500\", \"usable_quantity\": \"14.500\", \"counted_quantity\": null, \"planned_quantity\": \"14.500\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"14.500\", \"required_quantity\": \"14.500\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"14.500\", \"remaining_quantity\": \"14.500\", \"supplier_life_days\": 90, \"difference_quantity\": null, \"purchase_order_line_id\": \"99\", \"missing_received_quantity\": \"0.000\"}, {\"unit\": \"cái\", \"issue\": null, \"lot_id\": null, \"item_id\": \"35\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Đế bánh\", \"expiry_date\": \"2028-11-03\", \"supplier_id\": \"4\", \"inspected_at\": \"2026-11-04T07:10:39.517Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"100.000\", \"saved_life_days\": 730, \"shelf_life_days\": 730, \"system_quantity\": \"100.000\", \"usable_quantity\": \"100.000\", \"counted_quantity\": null, \"planned_quantity\": \"100.000\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"100.000\", \"required_quantity\": \"100.000\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"100.000\", \"remaining_quantity\": \"100.000\", \"supplier_life_days\": 730, \"difference_quantity\": null, \"purchase_order_line_id\": \"100\", \"missing_received_quantity\": \"0.000\"}, {\"unit\": \"cái\", \"issue\": null, \"lot_id\": null, \"item_id\": \"8\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Hộp bánh\", \"expiry_date\": \"2028-11-03\", \"supplier_id\": \"4\", \"inspected_at\": \"2026-11-04T07:10:39.518Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"98.000\", \"saved_life_days\": 730, \"shelf_life_days\": 730, \"system_quantity\": \"98.000\", \"usable_quantity\": \"98.000\", \"counted_quantity\": null, \"planned_quantity\": \"98.000\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"98.000\", \"required_quantity\": \"98.000\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"98.000\", \"remaining_quantity\": \"98.000\", \"supplier_life_days\": 730, \"difference_quantity\": null, \"purchase_order_line_id\": \"101\", \"missing_received_quantity\": \"0.000\"}]',NULL,'NONE',NULL,NULL,NULL,NULL,NULL,7,1),(5,'DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-002',10,'2026-11-06','2026-11-06 01:00:00.000000','2026-11-06 02:00:00.000000','MATERIAL','COMPLETED',NULL,6,'2026-11-04 08:26:22.983987','2026-11-04 08:27:00.722565','QUALITY_CHECK','MATERIAL','Khu kiểm tra lô hàng',92,NULL,0,1,'ok\n\n','SUBMITTED',7,'2026-11-04 08:26:49.337999','[{\"unit\": \"kg\", \"issue\": null, \"lot_id\": null, \"item_id\": \"3\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Đường cát\", \"expiry_date\": \"2027-11-04\", \"supplier_id\": \"1\", \"inspected_at\": \"2026-11-04T08:26:40.062Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"0.715\", \"saved_life_days\": 365, \"shelf_life_days\": 365, \"system_quantity\": \"0.715\", \"usable_quantity\": \"0.715\", \"counted_quantity\": null, \"planned_quantity\": \"0.715\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"0.715\", \"required_quantity\": \"0.715\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"0.715\", \"remaining_quantity\": \"0.715\", \"supplier_life_days\": 365, \"difference_quantity\": null, \"purchase_order_line_id\": \"102\", \"missing_received_quantity\": \"0.000\"}, {\"unit\": \"cái\", \"issue\": null, \"lot_id\": null, \"item_id\": \"8\", \"lot_code\": \"Thực kiểm theo kế hoạch\", \"item_name\": \"Hộp bánh\", \"expiry_date\": \"2028-11-03\", \"supplier_id\": \"4\", \"inspected_at\": \"2026-11-04T08:26:40.065Z\", \"inspector_id\": \"7\", \"failed_quantity\": \"0.000\", \"passed_quantity\": \"22.000\", \"saved_life_days\": 730, \"shelf_life_days\": 730, \"system_quantity\": \"22.000\", \"usable_quantity\": \"22.000\", \"counted_quantity\": null, \"planned_quantity\": \"22.000\", \"manufactured_date\": \"2026-11-04\", \"received_quantity\": \"22.000\", \"required_quantity\": \"22.000\", \"shortage_quantity\": \"0.000\", \"inspected_quantity\": \"22.000\", \"remaining_quantity\": \"22.000\", \"supplier_life_days\": 730, \"difference_quantity\": null, \"purchase_order_line_id\": \"103\", \"missing_received_quantity\": \"0.000\"}]',NULL,'NONE',NULL,NULL,NULL,NULL,NULL,7,1);
/*!40000 ALTER TABLE `DotKiemKe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `HoSoKho`
--

DROP TABLE IF EXISTS `HoSoKho`;
/*!50001 DROP VIEW IF EXISTS `HoSoKho`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `HoSoKho` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `MaYeuCauKho`,
 1 AS `MaNguoiPhuTrach`,
 1 AS `GhiChu`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `KeHoachMuaBan`
--

DROP TABLE IF EXISTS `KeHoachMuaBan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `KeHoachMuaBan` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Kieu` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNhaCungCap` bigint unsigned DEFAULT NULL,
  `MaKhachHang` bigint unsigned DEFAULT NULL,
  `MaDonHang` bigint unsigned DEFAULT NULL,
  `NgayDuKien` date NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `MaNguoiDuyet` bigint unsigned DEFAULT NULL,
  `NgayDuyet` datetime(6) DEFAULT NULL,
  `LyDoTuChoi` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TongTien` decimal(19,4) NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaYeuCauNguon` bigint unsigned DEFAULT NULL,
  `MaKeHoachSanXuat` bigint unsigned DEFAULT NULL,
  `MaBaoCaoSanXuat` bigint unsigned DEFAULT NULL,
  `MaBaoCaoThanhPham` bigint unsigned DEFAULT NULL,
  `MaBienBanBu` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_KeHoachKinhDoanh_1` (`Ma`),
  KEY `ChiMuc_KeHoachKinhDoanh_1` (`Kieu`,`TrangThai`,`NgayDuKien`),
  KEY `ChiMuc_KeHoachMuaBan_SanXuat` (`MaKeHoachSanXuat`,`TrangThai`),
  KEY `IX_KeHoachMuaBan_BaoCaoSanXuat` (`MaBaoCaoSanXuat`,`Kieu`,`TrangThai`),
  KEY `FK_KeHoachMuaBan_ThanhPham` (`MaBaoCaoThanhPham`),
  KEY `KhoaNgoai_KeHoachKinhDoanh_MaDonHang` (`MaDonHang`),
  KEY `KhoaNgoai_KeHoachKinhDoanh_MaKhachHang` (`MaKhachHang`),
  KEY `KhoaNgoai_KeHoachKinhDoanh_MaNguoiDuyet` (`MaNguoiDuyet`),
  KEY `KhoaNgoai_KeHoachKinhDoanh_MaNguoiTao` (`MaNguoiTao`),
  KEY `KhoaNgoai_KeHoachKinhDoanh_MaNhaCungCap` (`MaNhaCungCap`),
  KEY `KhoaNgoai_KeHoachKinhDoanh_YeuCauNguon` (`MaYeuCauNguon`),
  KEY `FK_MuaBan_BienBanBu` (`MaBienBanBu`),
  CONSTRAINT `FK_KeHoachMuaBan_BaoCaoSanXuat` FOREIGN KEY (`MaBaoCaoSanXuat`) REFERENCES `BanBaoCaoSanXuat` (`MaBanGhi`),
  CONSTRAINT `FK_KeHoachMuaBan_ThanhPham` FOREIGN KEY (`MaBaoCaoThanhPham`) REFERENCES `BanBaoCaoSanXuat` (`MaBanGhi`),
  CONSTRAINT `FK_MuaBan_BienBanBu` FOREIGN KEY (`MaBienBanBu`) REFERENCES `DotKiemKe` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_KeHoachKinhDoanh_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachKinhDoanh_MaKhachHang` FOREIGN KEY (`MaKhachHang`) REFERENCES `KhachHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachKinhDoanh_MaNguoiDuyet` FOREIGN KEY (`MaNguoiDuyet`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachKinhDoanh_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachKinhDoanh_MaNhaCungCap` FOREIGN KEY (`MaNhaCungCap`) REFERENCES `NhaCungCap` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachKinhDoanh_YeuCauNguon` FOREIGN KEY (`MaYeuCauNguon`) REFERENCES `PhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachMuaBan_SanXuat` FOREIGN KEY (`MaKeHoachSanXuat`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `CK_KeHoach_DoiTac008` CHECK ((((`Kieu` = _utf8mb4'PURCHASE') and (`MaKhachHang` is null) and (`MaDonHang` is null)) or ((`Kieu` = _utf8mb4'SALE') and (`MaNhaCungCap` is null) and (`MaKhachHang` is not null) and (`MaDonHang` is not null)))),
  CONSTRAINT `KeHoachMuaBan_chk_1` CHECK ((((`Kieu` = _utf8mb4'PURCHASE') and (`MaBaoCaoThanhPham` is null)) or ((`Kieu` = _utf8mb4'SALE') and (`MaBaoCaoSanXuat` is null)))),
  CONSTRAINT `KeHoachMuaBan_chk_2` CHECK ((`Kieu` in (_utf8mb4'PURCHASE',_utf8mb4'SALE'))),
  CONSTRAINT `KeHoachMuaBan_chk_3` CHECK ((`TrangThai` in (_utf8mb4'PENDING_APPROVAL',_utf8mb4'APPROVED',_utf8mb4'REJECTED',_utf8mb4'IN_PROGRESS',_utf8mb4'COMPLETED',_utf8mb4'CANCELLED'))),
  CONSTRAINT `KeHoachMuaBan_chk_4` CHECK ((`TongTien` >= 0)),
  CONSTRAINT `KeHoachMuaBan_chk_6` CHECK (((`Kieu` = _utf8mb4'PURCHASE') or ((`MaKeHoachSanXuat` is null) and (`MaYeuCauNguon` is null))))
) ENGINE=InnoDB AUTO_INCREMENT=93 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `KeHoachMuaBan`
--

LOCK TABLES `KeHoachMuaBan` WRITE;
/*!40000 ALTER TABLE `KeHoachMuaBan` DISABLE KEYS */;
INSERT INTO `KeHoachMuaBan` VALUES (64,'DEMO-Q-BOT-SOM','PURCHASE',NULL,NULL,NULL,'2026-10-23','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-10-23 02:00:00.000000',NULL,360000.0000,1,'2026-11-04 07:08:04.178910','2026-11-04 07:08:04.182553',NULL,NULL,NULL,NULL,NULL),(65,'DEMO-Q-BOT-CUNG-HAN-1','PURCHASE',NULL,NULL,NULL,'2026-10-25','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-10-25 02:00:00.000000',NULL,270000.0000,1,'2026-11-04 07:08:04.183267','2026-11-04 07:08:04.184896',NULL,NULL,NULL,NULL,NULL),(66,'DEMO-Q-BOT-CUNG-HAN-2','PURCHASE',NULL,NULL,NULL,'2026-10-30','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-10-30 02:00:00.000000',NULL,270000.0000,1,'2026-11-04 07:08:04.185503','2026-11-04 07:08:04.186702',NULL,NULL,NULL,NULL,NULL),(67,'DEMO-Q-BOT-HAN-XA','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,540000.0000,1,'2026-11-04 07:08:04.187241','2026-11-04 07:08:04.188441',NULL,NULL,NULL,NULL,NULL),(68,'DEMO-Q-BO-SOM','PURCHASE',NULL,NULL,NULL,'2026-10-27','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-10-27 02:00:00.000000',NULL,1800000.0000,1,'2026-11-04 07:08:04.188916','2026-11-04 07:08:04.189919',NULL,NULL,NULL,NULL,NULL),(69,'DEMO-Q-BO-HAN-XA','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,2700000.0000,1,'2026-11-04 07:08:04.190401','2026-11-04 07:08:04.191663',NULL,NULL,NULL,NULL,NULL),(70,'DEMO-Q-BOT-BAP','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,96000.0000,1,'2026-11-04 07:08:04.192039','2026-11-04 07:08:04.193194',NULL,NULL,NULL,NULL,NULL),(71,'DEMO-Q-BOT-CACAO','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,540000.0000,1,'2026-11-04 07:08:04.193573','2026-11-04 07:08:04.194495',NULL,NULL,NULL,NULL,NULL),(72,'DEMO-Q-DUONG-CAT','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,110000.0000,1,'2026-11-04 07:08:04.195087','2026-11-04 07:08:04.196218',NULL,NULL,NULL,NULL,NULL),(73,'DEMO-Q-DUONG-BOT','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,90000.0000,1,'2026-11-04 07:08:04.196692','2026-11-04 07:08:04.197827',NULL,NULL,NULL,NULL,NULL),(74,'DEMO-Q-MUOI','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,36000.0000,1,'2026-11-04 07:08:04.198265','2026-11-04 07:08:04.199370',NULL,NULL,NULL,NULL,NULL),(75,'DEMO-Q-SUA-TUOI','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,140000.0000,1,'2026-11-04 07:08:04.199731','2026-11-04 07:08:04.201143',NULL,NULL,NULL,NULL,NULL),(76,'DEMO-Q-SUA-DAC','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,195000.0000,1,'2026-11-04 07:08:04.201566','2026-11-04 07:08:04.202610',NULL,NULL,NULL,NULL,NULL),(77,'DEMO-Q-TRUNG','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,30000.0000,1,'2026-11-04 07:08:04.202982','2026-11-04 07:08:04.203947',NULL,NULL,NULL,NULL,NULL),(78,'DEMO-Q-MEN-NO','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,90000.0000,1,'2026-11-04 07:08:04.204491','2026-11-04 07:08:04.205653',NULL,NULL,NULL,NULL,NULL),(79,'DEMO-Q-BOT-NO','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,36000.0000,1,'2026-11-04 07:08:04.206111','2026-11-04 07:08:04.207198',NULL,NULL,NULL,NULL,NULL),(80,'DEMO-Q-NHAN-DAU-DO','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,165000.0000,1,'2026-11-04 07:08:04.207614','2026-11-04 07:08:04.208552',NULL,NULL,NULL,NULL,NULL),(81,'DEMO-Q-NHAN-DAU-XANH','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,135000.0000,1,'2026-11-04 07:08:04.209045','2026-11-04 07:08:04.209984',NULL,NULL,NULL,NULL,NULL),(82,'DEMO-Q-NHAN-CHOCOLATE','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,300000.0000,1,'2026-11-04 07:08:04.210423','2026-11-04 07:08:04.211356',NULL,NULL,NULL,NULL,NULL),(83,'DEMO-Q-NHAN-MUT-DAU','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,190000.0000,1,'2026-11-04 07:08:04.211695','2026-11-04 07:08:04.212616',NULL,NULL,NULL,NULL,NULL),(84,'DEMO-Q-KEM-WHIPPING','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,420000.0000,1,'2026-11-04 07:08:04.213155','2026-11-04 07:08:04.214215',NULL,NULL,NULL,NULL,NULL),(85,'DEMO-Q-HANH-NHAN','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,480000.0000,1,'2026-11-04 07:08:04.214680','2026-11-04 07:08:04.215653',NULL,NULL,NULL,NULL,NULL),(86,'DEMO-Q-COM-MAU','PURCHASE',NULL,NULL,NULL,'2026-11-03','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-03 02:00:00.000000',NULL,170000.0000,1,'2026-11-04 07:08:04.215988','2026-11-04 07:08:04.217000',NULL,NULL,NULL,NULL,NULL),(87,'DEMO-Q-HOP-BANH','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,60000.0000,1,'2026-11-04 07:08:04.217359','2026-11-04 07:08:04.218215',NULL,NULL,NULL,NULL,NULL),(88,'DEMO-Q-TUI-BANH','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,10000.0000,1,'2026-11-04 07:08:04.218781','2026-11-04 07:08:04.219884',NULL,NULL,NULL,NULL,NULL),(89,'DEMO-Q-DE-BANH','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,35000.0000,1,'2026-11-04 07:08:04.220276','2026-11-04 07:08:04.221320',NULL,NULL,NULL,NULL,NULL),(90,'DEMO-Q-TEM-NHAN','PURCHASE',NULL,NULL,NULL,'2026-11-02','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','COMPLETED',3,10,'2026-11-02 02:00:00.000000',NULL,6000.0000,1,'2026-11-04 07:08:04.221663','2026-11-04 07:08:04.222479',NULL,NULL,NULL,NULL,NULL),(91,'KHMUA-NOIBO-28','PURCHASE',NULL,NULL,NULL,'2026-11-05',NULL,'APPROVED',3,10,'2026-11-04 07:09:39.082883',NULL,10427000.0000,2,'2026-11-04 07:09:29.432692','2026-11-04 07:09:39.082883',NULL,4,2,NULL,NULL),(92,'KHMUA-NOIBO-29','PURCHASE',NULL,NULL,NULL,'2026-11-06',NULL,'APPROVED',3,10,'2026-11-04 08:25:43.440099',NULL,125730.0000,2,'2026-11-04 08:25:14.885629','2026-11-04 08:25:43.440099',NULL,5,3,NULL,NULL);
/*!40000 ALTER TABLE `KeHoachMuaBan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `KeHoachSanXuat`
--

DROP TABLE IF EXISTS `KeHoachSanXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `KeHoachSanXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaDonHang` bigint unsigned NOT NULL,
  `MaXuong` bigint unsigned NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `NgayBatDau` date NOT NULL,
  `NgayKetThuc` date NOT NULL,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `MaBienBanBu` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_KeHoachSanXuat_1` (`Ma`),
  KEY `KhoaNgoai_KeHoachSanXuat_MaDonHang` (`MaDonHang`),
  KEY `KhoaNgoai_KeHoachSanXuat_MaNguoiTao` (`MaNguoiTao`),
  KEY `KhoaNgoai_KeHoachSanXuat_MaXuong` (`MaXuong`),
  KEY `FK_SanXuat_BienBanBu` (`MaBienBanBu`),
  CONSTRAINT `FK_SanXuat_BienBanBu` FOREIGN KEY (`MaBienBanBu`) REFERENCES `DotKiemKe` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_KeHoachSanXuat_MaDonHang` FOREIGN KEY (`MaDonHang`) REFERENCES `DonHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachSanXuat_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KeHoachSanXuat_MaXuong` FOREIGN KEY (`MaXuong`) REFERENCES `Xuong` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KeHoachSanXuat_chk_1` CHECK ((`NgayKetThuc` >= `NgayBatDau`)),
  CONSTRAINT `KeHoachSanXuat_chk_2` CHECK ((`TrangThai` in (_utf8mb4'DRAFT',_utf8mb4'APPROVED',_utf8mb4'IN_PROGRESS',_utf8mb4'COMPLETED',_utf8mb4'CANCELLED')))
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `KeHoachSanXuat`
--

LOCK TABLES `KeHoachSanXuat` WRITE;
/*!40000 ALTER TABLE `KeHoachSanXuat` DISABLE KEYS */;
INSERT INTO `KeHoachSanXuat` VALUES (4,'KHSX-KHACHHANG-01',7,1,3,'2026-11-05','2026-11-30','IN_PROGRESS',3,'2026-11-04 07:08:43.042392','2026-11-04 07:09:12.549403',NULL,NULL),(5,'KHSX-KHACHHANG-04',10,1,3,'2026-11-17','2026-11-24','IN_PROGRESS',3,'2026-11-04 08:24:23.286658','2026-11-04 08:24:59.144173',NULL,NULL),(6,'KHSX-KHACHHANG-05',11,1,3,'2026-11-29','2026-12-26','CANCELLED',4,'2026-11-24 09:27:11.672816','2026-11-24 09:29:39.387975',NULL,NULL),(7,'KHSX-KHACHHANG-05-02',11,1,3,'2026-11-29','2026-12-30','IN_PROGRESS',3,'2026-11-24 09:30:13.553795','2026-11-24 09:32:49.031558',NULL,NULL);
/*!40000 ALTER TABLE `KeHoachSanXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `KetQuaKiemTraQCAC`
--

DROP TABLE IF EXISTS `KetQuaKiemTraQCAC`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `KetQuaKiemTraQCAC` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNguoiKiemTra` bigint unsigned NOT NULL,
  `NgayKiemTra` datetime(6) NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaLichKiemTra` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_PhieuKiemTraChatLuong_1` (`Ma`),
  KEY `KhoaNgoai_PhieuKiemTraChatLuong_Lich` (`MaLichKiemTra`),
  KEY `KhoaNgoai_PhieuKiemTraChatLuong_MaNguoiKiemTra` (`MaNguoiKiemTra`),
  CONSTRAINT `KhoaNgoai_PhieuKiemTraChatLuong_Lich` FOREIGN KEY (`MaLichKiemTra`) REFERENCES `DotKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhieuKiemTraChatLuong_MaNguoiKiemTra` FOREIGN KEY (`MaNguoiKiemTra`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KetQuaKiemTraQCAC_chk_1` CHECK ((`TrangThai` in (_utf8mb4'RECORDED',_utf8mb4'VOID')))
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `KetQuaKiemTraQCAC`
--

LOCK TABLES `KetQuaKiemTraQCAC` WRITE;
/*!40000 ALTER TABLE `KetQuaKiemTraQCAC` DISABLE KEYS */;
INSERT INTO `KetQuaKiemTraQCAC` VALUES (65,'DEMO-Q-BOT-SOM',7,'2026-10-23 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.180476','2026-11-04 07:08:04.180476',NULL),(66,'DEMO-Q-BOT-CUNG-HAN-1',7,'2026-10-25 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.184064','2026-11-04 07:08:04.184064',NULL),(67,'DEMO-Q-BOT-CUNG-HAN-2',7,'2026-10-30 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.185958','2026-11-04 07:08:04.185958',NULL),(68,'DEMO-Q-BOT-HAN-XA',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.187712','2026-11-04 07:08:04.187712',NULL),(69,'DEMO-Q-BO-SOM',7,'2026-10-27 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.189394','2026-11-04 07:08:04.189394',NULL),(70,'DEMO-Q-BO-HAN-XA',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.190924','2026-11-04 07:08:04.190924',NULL),(71,'DEMO-Q-BOT-BAP',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.192498','2026-11-04 07:08:04.192498',NULL),(72,'DEMO-Q-BOT-CACAO',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.193973','2026-11-04 07:08:04.193973',NULL),(73,'DEMO-Q-DUONG-CAT',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.195617','2026-11-04 07:08:04.195617',NULL),(74,'DEMO-Q-DUONG-BOT',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.197180','2026-11-04 07:08:04.197180',NULL),(75,'DEMO-Q-MUOI',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.198780','2026-11-04 07:08:04.198780',NULL),(76,'DEMO-Q-SUA-TUOI',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.200282','2026-11-04 07:08:04.200282',NULL),(77,'DEMO-Q-SUA-DAC',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.202010','2026-11-04 07:08:04.202010',NULL),(78,'DEMO-Q-TRUNG',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.203387','2026-11-04 07:08:04.203387',NULL),(79,'DEMO-Q-MEN-NO',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.204911','2026-11-04 07:08:04.204911',NULL),(80,'DEMO-Q-BOT-NO',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.206714','2026-11-04 07:08:04.206714',NULL),(81,'DEMO-Q-NHAN-DAU-DO',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.207989','2026-11-04 07:08:04.207989',NULL),(82,'DEMO-Q-NHAN-DAU-XANH',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.209524','2026-11-04 07:08:04.209524',NULL),(83,'DEMO-Q-NHAN-CHOCOLATE',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.210857','2026-11-04 07:08:04.210857',NULL),(84,'DEMO-Q-NHAN-MUT-DAU',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.212033','2026-11-04 07:08:04.212033',NULL),(85,'DEMO-Q-KEM-WHIPPING',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.213569','2026-11-04 07:08:04.213569',NULL),(86,'DEMO-Q-HANH-NHAN',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.215182','2026-11-04 07:08:04.215182',NULL),(87,'DEMO-Q-COM-MAU',7,'2026-11-03 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.216350','2026-11-04 07:08:04.216350',NULL),(88,'DEMO-Q-HOP-BANH',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.217701','2026-11-04 07:08:04.217701',NULL),(89,'DEMO-Q-TUI-BANH',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.219329','2026-11-04 07:08:04.219329',NULL),(90,'DEMO-Q-DE-BANH',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.220790','2026-11-04 07:08:04.220790',NULL),(91,'DEMO-Q-TEM-NHAN',7,'2026-11-02 02:00:00.000000','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','RECORDED',1,'2026-11-04 07:08:04.221998','2026-11-04 07:08:04.221998',NULL),(92,'QC-NVL-TAM-ANH-001',7,'2026-11-04 07:10:39.511000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 07:11:02.592055','2026-11-04 07:11:02.592055',4),(93,'QC-NVL-MINH-CHAU-001',7,'2026-11-04 07:10:39.514000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 07:11:02.597841','2026-11-04 07:11:02.597841',4),(94,'QC-NVL-MINH-CHAU-002',7,'2026-11-04 07:10:39.516000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 07:11:02.600475','2026-11-04 07:11:02.600475',4),(95,'QC-NVL-BAO-BI-AN-PHUC-001',7,'2026-11-04 07:10:39.517000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 07:11:02.603547','2026-11-04 07:11:02.603547',4),(96,'QC-NVL-BAO-BI-AN-PHUC-002',7,'2026-11-04 07:10:39.518000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 07:11:02.605728','2026-11-04 07:11:02.605728',4),(97,'QC-NVL-TAM-ANH-002',7,'2026-11-04 08:26:40.062000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 08:27:00.706032','2026-11-04 08:27:00.706032',5),(98,'QC-NVL-BAO-BI-AN-PHUC-003',7,'2026-11-04 08:26:40.065000','Phần đạt từ thực kiểm kế hoạch; lượng lỗi giữ trên kết quả gốc.','RECORDED',1,'2026-11-04 08:27:00.721236','2026-11-04 08:27:00.721236',5);
/*!40000 ALTER TABLE `KetQuaKiemTraQCAC` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `KetQuaXuLyNgoaiLe`
--

DROP TABLE IF EXISTS `KetQuaXuLyNgoaiLe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `KetQuaXuLyNgoaiLe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDeXuatXuLy` bigint unsigned NOT NULL,
  `PhienBanDeXuat` int NOT NULL,
  `QuyetDinh` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaNguoiDuyet` bigint unsigned NOT NULL,
  `LyDo` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `NgayDuyet` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `UQ_KetQuaNgoaiLe_PhienBan` (`MaDeXuatXuLy`,`PhienBanDeXuat`),
  KEY `FK_KetQuaNgoaiLe_Nguoi` (`MaNguoiDuyet`),
  CONSTRAINT `FK_KetQuaNgoaiLe_DeXuat` FOREIGN KEY (`MaDeXuatXuLy`) REFERENCES `BanDeXuatXuLyNgoaiLe` (`MaBanGhi`),
  CONSTRAINT `FK_KetQuaNgoaiLe_Nguoi` FOREIGN KEY (`MaNguoiDuyet`) REFERENCES `NguoiDung` (`MaBanGhi`),
  CONSTRAINT `KetQuaXuLyNgoaiLe_chk_1` CHECK ((`QuyetDinh` in (_utf8mb4'APPROVED',_utf8mb4'REJECTED')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `KetQuaXuLyNgoaiLe`
--

LOCK TABLES `KetQuaXuLyNgoaiLe` WRITE;
/*!40000 ALTER TABLE `KetQuaXuLyNgoaiLe` DISABLE KEYS */;
/*!40000 ALTER TABLE `KetQuaXuLyNgoaiLe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `KhachHang`
--

DROP TABLE IF EXISTS `KhachHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `KhachHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoDienTho` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DiaChi` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_KhachHang_1` (`MaNguoiDung`),
  UNIQUE KEY `DuyNhat_KhachHang_2` (`Ma`),
  CONSTRAINT `KhoaNgoai_KhachHang_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `KhachHang`
--

LOCK TABLES `KhachHang` WRITE;
/*!40000 ALTER TABLE `KhachHang` DISABLE KEYS */;
INSERT INTO `KhachHang` VALUES (1,2,'KH-customer','Khách hàng',NULL,NULL,'2026-11-04 06:53:40.466899','2026-11-04 06:53:40.466899'),(2,11,'KH-customer2','Khách hàng thứ hai',NULL,NULL,'2026-11-04 06:53:40.467677','2026-11-04 06:53:40.467677');
/*!40000 ALTER TABLE `KhachHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Kho`
--

DROP TABLE IF EXISTS `Kho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Kho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `DiaChi` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ConHoatDong` tinyint(1) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaXuong` bigint unsigned DEFAULT NULL,
  `LoaiKho` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_Kho_1` (`Ma`),
  UNIQUE KEY `UQ_Kho_Xuong_Loai` (`MaXuong`,`LoaiKho`),
  CONSTRAINT `FK_Kho_Xuong` FOREIGN KEY (`MaXuong`) REFERENCES `Xuong` (`MaBanGhi`),
  CONSTRAINT `CK_Kho_Loai` CHECK (((`LoaiKho` is null) or (`LoaiKho` in (_utf8mb4'MATERIAL',_utf8mb4'FINISHED_PRODUCT',_utf8mb4'RETURN'))))
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Kho`
--

LOCK TABLES `Kho` WRITE;
/*!40000 ALTER TABLE `Kho` DISABLE KEYS */;
INSERT INTO `Kho` VALUES (1,'KHO-01','Kho nguyên vật liệu',NULL,1,'2026-11-04 06:53:40.478066','2026-11-04 06:53:40.478066',1,'MATERIAL'),(2,'KHO-02','Kho thành phẩm',NULL,1,'2026-11-04 06:53:40.478912','2026-11-04 06:53:40.478912',1,'FINISHED_PRODUCT'),(3,'KHO-03','Kho hàng trả về','Khu công nghiệp Sóng Thần, Bình Dương (địa chỉ mẫu)',1,'2026-11-04 06:53:40.479420','2026-11-04 06:53:40.479420',1,'RETURN'),(7,'XUONG-02-NVL','Kho nguyên vật liệu',NULL,1,'2026-11-04 06:53:40.480464','2026-11-04 06:53:40.480464',2,'MATERIAL'),(8,'XUONG-02-TP','Kho thành phẩm',NULL,1,'2026-11-04 06:53:40.480937','2026-11-04 06:53:40.480937',2,'FINISHED_PRODUCT'),(9,'XUONG-02-TRA','Kho hàng trả về',NULL,1,'2026-11-04 06:53:40.481907','2026-11-04 06:53:40.481907',2,'RETURN'),(10,'XUONG-03-NVL','Kho nguyên vật liệu',NULL,1,'2026-11-04 06:53:40.482614','2026-11-04 06:53:40.482614',5,'MATERIAL'),(11,'XUONG-03-TP','Kho thành phẩm',NULL,1,'2026-11-04 06:53:40.483345','2026-11-04 06:53:40.483345',5,'FINISHED_PRODUCT'),(12,'XUONG-03-TRA','Kho hàng trả về',NULL,1,'2026-11-04 06:53:40.484110','2026-11-04 06:53:40.484110',5,'RETURN');
/*!40000 ALTER TABLE `Kho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LanThuDangNhap`
--

DROP TABLE IF EXISTS `LanThuDangNhap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LanThuDangNhap` (
  `KhoaLanThu` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `BatDauCuaSo` bigint unsigned NOT NULL,
  `SoLan` int unsigned NOT NULL,
  PRIMARY KEY (`KhoaLanThu`),
  KEY `ChiMuc_LanThuDangNhap_BatDauCuaSo` (`BatDauCuaSo`),
  CONSTRAINT `LanThuDangNhap_chk_1` CHECK ((`SoLan` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LanThuDangNhap`
--

LOCK TABLES `LanThuDangNhap` WRITE;
/*!40000 ALTER TABLE `LanThuDangNhap` DISABLE KEYS */;
INSERT INTO `LanThuDangNhap` VALUES ('099be0d288cab5faf827b42ba33d2ce14bf5f04c163148e45dc3074320cb7ec7',1795512836022,0),('0bc2deae46cc1f4a720bd45acc9f1d43f7900ecf2578ecddba8d756eeb13d0f5',1795512053798,0),('3de39f3fade478b981efe92adbd888ecbae496ffc8b08c9253b0a68289132340',1793776428013,2),('6912a55a1e7ef1cebadbdc6a3524ed9909ad8b9cfba00b9612d7054f49cf8d0c',1793780749701,0),('7668da04ed2ec09b487c8b647ef181b5a38b4e4b9ada8e2d47372f1748c88b00',1795512669697,0),('7b6500e8c207870d0dc09024f00a282938005814d520654355cb464c2aeebf1d',1795512161938,0),('9dbfe03ddb339d31d84dd0318ddf1edc8a4a0ed960249899b85f0ca40ea33be4',1795513087102,0),('a4ee4a4b0864f8e164bcee130e1d966643ada9fcd43168347d8bb1672db7a365',1795512075469,0),('ab12c95e21567f61fe7c5a301118087c578bf8c30c6a7a7b06c83cc11ee026a7',1795513087102,0),('d9fe35e27a033662c83930ed5a28b0e822ea888401913e3b5795b168a89803d9',1795512440113,0);
/*!40000 ALTER TABLE `LanThuDangNhap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LichSuCSDL`
--

DROP TABLE IF EXISTS `LichSuCSDL`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LichSuCSDL` (
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaBam` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayApDung` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`Ten`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LichSuCSDL`
--

LOCK TABLES `LichSuCSDL` WRITE;
/*!40000 ALTER TABLE `LichSuCSDL` DISABLE KEYS */;
INSERT INTO `LichSuCSDL` VALUES ('001_schema.sql','4a9e47c7c3a5c3f36737fcc04416578aa24cf2ecc4b514f893e9218ebafbcfd6','2026-11-04 06:53:40.504127'),('002_item_inheritance.sql','02f2319de0e4435b624e5d77165751b62ca80194c70f84333f605f73808449ee','2026-11-04 06:53:40.504983'),('003_purchase_approval.sql','5e646f62265776d982fcae20d0fed6e99a4bc188452eb3ebfd7b34fa5cac1eb2','2026-11-04 06:53:40.505481'),('004_item_type_integrity.sql','bc0f30a81eada896b426c96063ce19627adaddfe239022f17242feade4fb8e46','2026-11-04 06:53:40.506884'),('005_material_supplier_prices.sql','bd01e7e42afc9bf83aad9e669774b86cfc85a3cb4e06f5e16af881f80b63050b','2026-11-04 06:53:40.507384'),('006_storage_zones.sql','33eef8b371d94ccd61acbe4576b446df22e95508d31d2db1b2a7c95209b80d0b','2026-11-04 06:53:40.507815'),('007_workshop_warehouses.sql','5f5eddffdc0ab12a340c06c8a0b7578369f7f2f86f63550872170396ee0d80bb','2026-11-04 06:53:40.508300'),('008_purchase_plan_checks.sql','8ff6d0182ec5406c457c598b96468443a41b2c33726c69acbe0b2bd387b66152','2026-11-04 06:53:40.508831'),('009_supplier_shelf_life_estimates.sql','11eb63da750032167f58f25aa08d3780da0165e2c2ae894f9047e10b199e796e','2026-11-04 06:53:40.509510'),('010_minute_compensation_sources.sql','a3e418a008175b451e0ee646bc7a397a516eaccf0d993941a05028b454966635','2026-11-04 06:53:40.510116'),('011_readable_codes.sql','1dfeb7ad970a20b9e8c4bbd2239c3be57de16e84caf2534a8fc0cbc17a311570','2026-11-04 06:53:40.510646'),('012_readable_codes.cjs','ea3f5c938b04d542401fa9cbdd17a9c61554f04e0c062f5aff8ce58a9e4d78f5','2026-11-04 06:53:40.511123'),('013_readable_document_references.cjs','88cef35835137962b4e249a2262c8d39fc54b6a4eacfcfd2dc9ead65fcca2d2f','2026-11-04 06:53:40.511497'),('014_exception_proposal_workshop.cjs','29fc14e5fbf9a4ea6a504d23d459b7149bb17aa91b84c595f4ba61f7fadf75c9','2026-11-18 08:12:56.682415'),('015_category_version.cjs','05f142f12d5a1ca190dff16cf70b7f9e2cabd483b665f6ea0f87052bae479d5a','2026-11-18 08:12:56.702882'),('016_order_address_parts.cjs','dd083aa3d46bd8b3bcde9b352f1ca4c77d07ce712f5ca55677508d25a3278601','2026-11-18 08:12:56.730181'),('017_manual_purchase_orders.cjs','5cf8daebef8b30df24e1eef45d89d041dccb0f27450db498183af35a9569a3f3','2026-11-24 09:20:41.030436'),('demo_item_images_v1','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 06:53:40.512055'),('demo_material_queue_v1','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 06:53:40.512780'),('demo_material_queue_v2','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 07:08:04.222677'),('demo_monolith_v1','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 06:53:40.513943'),('demo_storage_profiles_v1','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 06:53:40.514437'),('demo_supplier_terms_v1','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 06:53:40.514803'),('demo_workshop_warehouses_v1','0000000000000000000000000000000000000000000000000000000000000000','2026-11-04 06:53:40.515657');
/*!40000 ALTER TABLE `LichSuCSDL` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LichSuDoiMa`
--

DROP TABLE IF EXISTS `LichSuDoiMa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LichSuDoiMa` (
  `BangDuLieu` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaBanGhiNguon` bigint unsigned NOT NULL,
  `MaCu` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaMoi` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayDoi` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`BangDuLieu`,`MaBanGhiNguon`,`MaCu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LichSuDoiMa`
--

LOCK TABLES `LichSuDoiMa` WRITE;
/*!40000 ALTER TABLE `LichSuDoiMa` DISABLE KEYS */;
/*!40000 ALTER TABLE `LichSuDoiMa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LoHang`
--

DROP TABLE IF EXISTS `LoHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LoHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `LoaiLo` varchar(24) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `HuongTra` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TrangThaiTra` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PhienBanTra` int NOT NULL DEFAULT '1',
  `MaNguoiNhanTra` bigint unsigned DEFAULT NULL,
  `MaKhoNhanTra` bigint unsigned DEFAULT NULL,
  `MaNguoiLapTra` bigint unsigned DEFAULT NULL,
  `MaKeHoachNhapThanhPham` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `Ma` (`Ma`),
  UNIQUE KEY `MaKeHoachNhapThanhPham` (`MaKeHoachNhapThanhPham`),
  KEY `FK_TraHang_Kho` (`MaKhoNhanTra`),
  KEY `FK_TraHang_NguoiLap` (`MaNguoiLapTra`),
  KEY `FK_TraHang_NguoiNhan` (`MaNguoiNhanTra`),
  CONSTRAINT `FK_LoHang_NhapThanhPham` FOREIGN KEY (`MaKeHoachNhapThanhPham`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`),
  CONSTRAINT `FK_TraHang_Kho` FOREIGN KEY (`MaKhoNhanTra`) REFERENCES `Kho` (`MaBanGhi`),
  CONSTRAINT `FK_TraHang_NguoiLap` FOREIGN KEY (`MaNguoiLapTra`) REFERENCES `NguoiDung` (`MaBanGhi`),
  CONSTRAINT `FK_TraHang_NguoiNhan` FOREIGN KEY (`MaNguoiNhanTra`) REFERENCES `NguoiDung` (`MaBanGhi`),
  CONSTRAINT `LoHang_chk_1` CHECK (((`HuongTra` is null) or ((`LoaiLo` = _utf8mb4'TRA_VE') and (`HuongTra` in (_utf8mb4'NCC',_utf8mb4'KHACH_HANG'))))),
  CONSTRAINT `LoHang_chk_2` CHECK ((`LoaiLo` in (_utf8mb4'NGUYEN_VAT_LIEU',_utf8mb4'THANH_PHAM',_utf8mb4'TRA_VE'))),
  CONSTRAINT `LoHang_chk_3` CHECK (((`TrangThaiTra` is null) or ((`LoaiLo` = _utf8mb4'TRA_VE') and (`HuongTra` = _utf8mb4'KHACH_HANG') and (`TrangThaiTra` in (_utf8mb4'PENDING',_utf8mb4'POSTED',_utf8mb4'CANCELLED')) and (`MaNguoiNhanTra` is not null) and (`MaKhoNhanTra` is not null) and (`MaNguoiLapTra` is not null))))
) ENGINE=InnoDB AUTO_INCREMENT=96 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LoHang`
--

LOCK TABLES `LoHang` WRITE;
/*!40000 ALTER TABLE `LoHang` DISABLE KEYS */;
INSERT INTO `LoHang` VALUES (64,'DEMO-Q-BOT-SOM','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.180023','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(65,'DEMO-Q-BOT-CUNG-HAN-1','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.183803','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(66,'DEMO-Q-BOT-CUNG-HAN-2','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.185821','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(67,'DEMO-Q-BOT-HAN-XA','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.187524','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(68,'DEMO-Q-BO-SOM','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.189256','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(69,'DEMO-Q-BO-HAN-XA','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.190748','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(70,'DEMO-Q-BOT-BAP','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.192359','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(71,'DEMO-Q-BOT-CACAO','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.193847','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(72,'DEMO-Q-DUONG-CAT','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.195444','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(73,'DEMO-Q-DUONG-BOT','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.196986','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(74,'DEMO-Q-MUOI','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.198595','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(75,'DEMO-Q-SUA-TUOI','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.200009','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(76,'DEMO-Q-SUA-DAC','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.201873','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(77,'DEMO-Q-TRUNG','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.203244','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(78,'DEMO-Q-MEN-NO','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.204783','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(79,'DEMO-Q-BOT-NO','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.206531','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(80,'DEMO-Q-NHAN-DAU-DO','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.207875','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(81,'DEMO-Q-NHAN-DAU-XANH','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.209396','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(82,'DEMO-Q-NHAN-CHOCOLATE','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.210676','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(83,'DEMO-Q-NHAN-MUT-DAU','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.211919','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(84,'DEMO-Q-KEM-WHIPPING','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.213437','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(85,'DEMO-Q-HANH-NHAN','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.215025','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(86,'DEMO-Q-COM-MAU','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.216211','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(87,'DEMO-Q-HOP-BANH','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.217587','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(88,'DEMO-Q-TUI-BANH','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.219178','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(89,'DEMO-Q-DE-BANH','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.220590','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(90,'DEMO-Q-TEM-NHAN','NGUYEN_VAT_LIEU','2026-11-04 07:08:04.221888','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',NULL,NULL,1,NULL,NULL,NULL,NULL),(91,'LO-NVL-TAM-ANH-001','NGUYEN_VAT_LIEU','2026-11-04 07:11:02.587335',NULL,NULL,NULL,1,NULL,NULL,NULL,NULL),(92,'LO-NVL-MINH-CHAU-001','NGUYEN_VAT_LIEU','2026-11-04 07:11:02.595723',NULL,NULL,NULL,1,NULL,NULL,NULL,NULL),(93,'LO-NVL-BAO-BI-AN-PHUC-001','NGUYEN_VAT_LIEU','2026-11-04 07:11:02.601940',NULL,NULL,NULL,1,NULL,NULL,NULL,NULL),(94,'LO-NVL-TAM-ANH-002','NGUYEN_VAT_LIEU','2026-11-04 08:27:00.699203',NULL,NULL,NULL,1,NULL,NULL,NULL,NULL),(95,'LO-NVL-BAO-BI-AN-PHUC-002','NGUYEN_VAT_LIEU','2026-11-04 08:27:00.717788',NULL,NULL,NULL,1,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `LoHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LoLichKiemTra`
--

DROP TABLE IF EXISTS `LoLichKiemTra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LoLichKiemTra` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaLichKiemTra` bigint unsigned NOT NULL,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `SoLuongDem` decimal(18,3) DEFAULT NULL,
  `NguoiDem` bigint unsigned DEFAULT NULL,
  `ThoiDiemDem` datetime(6) DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_LoLichKiemTra` (`MaLichKiemTra`,`MaChiTietLo`),
  KEY `KhoaNgoai_LoLichKiemTra_LoHang` (`MaChiTietLo`),
  CONSTRAINT `KhoaNgoai_LoLichKiemTra_DotKiemKe` FOREIGN KEY (`MaLichKiemTra`) REFERENCES `DotKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_LoLichKiemTra_LoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LoLichKiemTra`
--

LOCK TABLES `LoLichKiemTra` WRITE;
/*!40000 ALTER TABLE `LoLichKiemTra` DISABLE KEYS */;
INSERT INTO `LoLichKiemTra` VALUES (5,4,92,'2026-11-04 07:11:02.594228','2026-11-04 07:11:02.594228',NULL,NULL,NULL),(6,4,93,'2026-11-04 07:11:02.598580','2026-11-04 07:11:02.598580',NULL,NULL,NULL),(7,4,94,'2026-11-04 07:11:02.601101','2026-11-04 07:11:02.601101',NULL,NULL,NULL),(8,4,95,'2026-11-04 07:11:02.604485','2026-11-04 07:11:02.604485',NULL,NULL,NULL),(9,4,96,'2026-11-04 07:11:02.606234','2026-11-04 07:11:02.606234',NULL,NULL,NULL),(10,5,97,'2026-11-04 08:27:00.715724','2026-11-04 08:27:00.715724',NULL,NULL,NULL),(11,5,98,'2026-11-04 08:27:00.722191','2026-11-04 08:27:00.722191',NULL,NULL,NULL);
/*!40000 ALTER TABLE `LoLichKiemTra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `LoaiHang`
--

DROP TABLE IF EXISTS `LoaiHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `LoaiHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `ConHoatDong` tinyint(1) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `DuongDanAnh` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `LoaiDanhMuc` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `PhienBan` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_LoaiHang_1` (`Ma`),
  UNIQUE KEY `DuyNhat_LoaiHang_2` (`Ten`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `LoaiHang`
--

LOCK TABLES `LoaiHang` WRITE;
/*!40000 ALTER TABLE `LoaiHang` DISABLE KEYS */;
INSERT INTO `LoaiHang` VALUES (1,'NVL','Nguyên vật liệu',NULL,0,'2026-11-04 06:53:40.575903','2026-11-04 06:53:40.575903',NULL,NULL,1),(2,'TP','Thành phẩm',NULL,0,'2026-11-04 06:53:40.576547','2026-11-04 06:53:40.576547',NULL,NULL,1),(3,'BAO-BI','Bao bì','Danh mục mẫu phục vụ kiểm thử giao diện',1,'2026-11-04 06:53:40.577176','2026-11-04 06:53:40.577176','/images/items/hop-banh.png','MATERIAL',1),(4,'PHU-KIEN','Phụ liệu làm bánh','Danh mục mẫu phục vụ kiểm thử giao diện',0,'2026-11-04 06:53:40.577787','2026-11-04 06:53:40.577787',NULL,NULL,1),(5,'BOT','Bột',NULL,1,'2026-11-04 06:53:40.578357','2026-11-04 06:53:40.578357','/images/items/bot-mi.jpg','MATERIAL',1),(6,'DUONG-MUOI','Đường, muối',NULL,1,'2026-11-04 06:53:40.579017','2026-11-04 06:53:40.579017','/images/items/duong-cat.jpeg','MATERIAL',1),(7,'BO-SUA-TRUNG','Bơ, sữa, trứng',NULL,1,'2026-11-04 06:53:40.579681','2026-11-04 06:53:40.579681','/images/items/bo-lat.webp','MATERIAL',1),(8,'MEN-NO','Men và chất tạo nở',NULL,1,'2026-11-04 06:53:40.580390','2026-11-04 06:53:40.580390','/images/items/men-no.webp','MATERIAL',1),(9,'NHAN','Nhân bánh',NULL,1,'2026-11-04 06:53:40.580771','2026-11-04 06:53:40.580771','/images/items/dau-do.jpg','MATERIAL',1),(10,'TRANG-TRI','Kem và trang trí',NULL,1,'2026-11-04 06:53:40.581741','2026-11-04 06:53:40.581741','/images/items/whipping.jpg','MATERIAL',1),(12,'BANH-MI','Bánh mì',NULL,1,'2026-11-04 06:53:40.582460','2026-11-04 06:53:40.582460','/images/items/banh-mi-sandwich.jpeg','FINISHED_PRODUCT',1),(13,'BONG-LAN','Bánh bông lan',NULL,1,'2026-11-04 06:53:40.583345','2026-11-04 06:53:40.583345','/images/items/bong-lan-cuon.jpg','FINISHED_PRODUCT',1),(14,'BANH-QUY','Bánh quy',NULL,1,'2026-11-04 06:53:40.584187','2026-11-04 06:53:40.584187','/images/items/banh-quy-bo.jpg','FINISHED_PRODUCT',1),(15,'BANH-KEM','Bánh kem',NULL,1,'2026-11-04 06:53:40.585027','2026-11-04 06:53:40.585027','/images/items/banh-kem-vani.jpg','FINISHED_PRODUCT',1),(16,'BANH-NHAN','Bánh nhân',NULL,1,'2026-11-04 06:53:40.586188','2026-11-04 06:53:40.586188','/images/items/banh-nahn-dau-do.webp','FINISHED_PRODUCT',1);
/*!40000 ALTER TABLE `LoaiHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `MatHang`
--

DROP TABLE IF EXISTS `MatHang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `MatHang` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaLoaiHang` bigint unsigned NOT NULL,
  `MaDonViTinh` bigint unsigned NOT NULL,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Loai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MoTa` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `DonGiaThamKhao` decimal(19,4) NOT NULL,
  `LaHangMau` tinyint(1) NOT NULL,
  `DuongDanAnh` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DaCongBo` tinyint(1) NOT NULL,
  `ConHoatDong` tinyint(1) NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_MatHang_1` (`Ma`),
  UNIQUE KEY `DuyNhat_MatHang_2` (`MaLoaiHang`,`Ten`),
  KEY `KhoaNgoai_MatHang_MaDonViTinh` (`MaDonViTinh`),
  CONSTRAINT `KhoaNgoai_MatHang_MaDonViTinh` FOREIGN KEY (`MaDonViTinh`) REFERENCES `DonViTinh` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_MatHang_MaLoaiHang` FOREIGN KEY (`MaLoaiHang`) REFERENCES `LoaiHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `MatHang_chk_1` CHECK ((`Loai` in (_utf8mb4'MATERIAL',_utf8mb4'FINISHED_PRODUCT'))),
  CONSTRAINT `MatHang_chk_2` CHECK ((`DonGiaThamKhao` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `MatHang`
--

LOCK TABLES `MatHang` WRITE;
/*!40000 ALTER TABLE `MatHang` DISABLE KEYS */;
INSERT INTO `MatHang` VALUES (1,5,6,'NVL-001','Bột mì','MATERIAL',NULL,18000.0000,0,'/images/items/bot-mi.jpg',0,1,1,'2026-11-04 06:53:40.604186','2026-11-04 06:53:40.604186'),(2,14,5,'TP-001','Bánh quy bơ','FINISHED_PRODUCT',NULL,45000.0000,1,'/images/items/banh-quy-bo.jpg',1,1,1,'2026-11-04 06:53:40.605625','2026-11-04 06:53:40.605625'),(3,6,6,'NVL-002','Đường cát','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',22000.0000,0,'/images/items/duong-cat.jpeg',0,1,1,'2026-11-04 06:53:40.606173','2026-11-04 06:53:40.606173'),(4,7,6,'NVL-003','Bơ lạt','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',180000.0000,0,'/images/items/bo-lat.webp',0,1,1,'2026-11-04 06:53:40.606686','2026-11-04 06:53:40.606686'),(5,7,8,'PK-001','Trứng gà','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',2500.0000,0,'/images/items/trung-ga.jpg',0,1,1,'2026-11-04 06:53:40.607231','2026-11-04 06:53:40.607231'),(6,4,1,'PK-002','Sữa bột nguyên kem','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',95000.0000,0,NULL,0,0,1,'2026-11-04 06:53:40.608107','2026-11-04 06:53:40.608107'),(7,3,2,'BB-001','Thùng carton đựng bánh','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',18000.0000,0,NULL,0,0,1,'2026-11-04 06:53:40.608642','2026-11-04 06:53:40.608642'),(8,3,10,'BB-002','Hộp bánh','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',5000.0000,0,'/images/items/hop-banh.png',0,1,1,'2026-11-04 06:53:40.609395','2026-11-04 06:53:40.609395'),(9,13,10,'TP-002','Bông lan cuộn','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',45000.0000,1,'/images/items/bong-lan-cuon.jpg',1,1,1,'2026-11-04 06:53:40.609868','2026-11-04 06:53:40.609868'),(10,14,5,'TP-003','Bánh quy chocolate','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',50000.0000,1,'/images/items/banh-quy-sicula.jpg',1,1,1,'2026-11-04 06:53:40.610589','2026-11-04 06:53:40.610589'),(11,16,10,'TP-004','Bánh nhân đậu đỏ','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',18000.0000,1,'/images/items/banh-nahn-dau-do.webp',1,1,1,'2026-11-04 06:53:40.611297','2026-11-04 06:53:40.611297'),(12,2,2,'TP-005','Bánh quy yến mạch thử nghiệm','FINISHED_PRODUCT','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',0.0000,1,NULL,0,0,1,'2026-11-04 06:53:40.612428','2026-11-04 06:53:40.612428'),(13,1,1,'NVL-004','Hương vani mẫu ngừng sử dụng','MATERIAL','Dữ liệu mẫu để thử tìm kiếm, lọc và phân quyền hiển thị.',10000.0000,0,NULL,0,0,1,'2026-11-04 06:53:40.613322','2026-11-04 06:53:40.613322'),(15,5,6,'NL-BOT-02','Bột bắp','MATERIAL',NULL,24000.0000,0,'/images/items/bot-bap.webp',0,1,1,'2026-11-04 06:53:40.613983','2026-11-04 06:53:40.613983'),(16,5,6,'NL-BOT-03','Bột cacao','MATERIAL',NULL,180000.0000,0,'/images/items/bot-cacao.webp',0,1,1,'2026-11-04 06:53:40.614443','2026-11-04 06:53:40.614443'),(18,6,6,'NL-DUONG-02','Đường bột','MATERIAL',NULL,30000.0000,0,'/images/items/duong-bot.jpg',0,1,1,'2026-11-04 06:53:40.615128','2026-11-04 06:53:40.615128'),(19,6,6,'NL-MUOI','Muối','MATERIAL',NULL,12000.0000,0,'/images/items/muoi.jpg',0,1,1,'2026-11-04 06:53:40.615704','2026-11-04 06:53:40.615704'),(21,7,7,'NL-SUA-01','Sữa tươi','MATERIAL',NULL,35000.0000,0,'/images/items/sua-tuoi.webp',0,1,1,'2026-11-04 06:53:40.616176','2026-11-04 06:53:40.616176'),(22,7,6,'NL-SUA-02','Sữa đặc','MATERIAL',NULL,65000.0000,0,'/images/items/sua-dac.jpg',0,1,1,'2026-11-04 06:53:40.616663','2026-11-04 06:53:40.616663'),(24,8,9,'NL-MEN','Men nở','MATERIAL',NULL,180.0000,0,'/images/items/men-no.webp',0,1,1,'2026-11-04 06:53:40.617833','2026-11-04 06:53:40.617833'),(25,8,9,'NL-BOT-NO','Bột nở','MATERIAL',NULL,120.0000,0,'/images/items/bot-no.jpg',0,1,1,'2026-11-04 06:53:40.618821','2026-11-04 06:53:40.618821'),(26,9,6,'NL-NHAN-01','Đậu đỏ','MATERIAL',NULL,55000.0000,0,'/images/items/dau-do.jpg',0,1,1,'2026-11-04 06:53:40.619321','2026-11-04 06:53:40.619321'),(27,9,6,'NL-NHAN-02','Đậu xanh','MATERIAL',NULL,45000.0000,0,'/images/items/dau-xanh.jpg',0,1,1,'2026-11-04 06:53:40.619895','2026-11-04 06:53:40.619895'),(28,9,6,'NL-NHAN-03','Chocolate','MATERIAL',NULL,150000.0000,0,'/images/items/sicula.jpg',0,1,1,'2026-11-04 06:53:40.620531','2026-11-04 06:53:40.620531'),(29,9,6,'NL-NHAN-04','Mứt dâu','MATERIAL',NULL,95000.0000,0,'/images/items/mut-dau.webp',0,1,1,'2026-11-04 06:53:40.621280','2026-11-04 06:53:40.621280'),(30,10,7,'NL-KEM','Kem whipping','MATERIAL',NULL,140000.0000,0,'/images/items/whipping.jpg',0,1,1,'2026-11-04 06:53:40.621801','2026-11-04 06:53:40.621801'),(31,10,6,'NL-HANH-NHAN','Hạnh nhân lát','MATERIAL',NULL,240000.0000,0,'/images/items/hanh-nhan.jpg',0,1,1,'2026-11-04 06:53:40.622588','2026-11-04 06:53:40.622588'),(32,10,6,'NL-COM-MAU','Cốm màu','MATERIAL',NULL,85000.0000,0,'/images/items/com-mau.webp',0,1,1,'2026-11-04 06:53:40.623263','2026-11-04 06:53:40.623263'),(34,3,10,'BB-TUI','Túi bánh','MATERIAL',NULL,500.0000,0,'/images/items/tui-banh-sweet-taste.png',0,1,1,'2026-11-04 06:53:40.623684','2026-11-04 06:53:40.623684'),(35,3,10,'BB-DE','Đế bánh','MATERIAL',NULL,3500.0000,0,'/images/items/de-banh.jpg',0,1,1,'2026-11-04 06:53:40.624258','2026-11-04 06:53:40.624258'),(36,3,10,'BB-TEM','Tem nhãn','MATERIAL',NULL,300.0000,0,'/images/items/tem-nhan-sweet-taste.png',0,1,1,'2026-11-04 06:53:40.624737','2026-11-04 06:53:40.624737'),(37,12,11,'TP-MI-01','Bánh mì sandwich','FINISHED_PRODUCT',NULL,30000.0000,1,'/images/items/banh-mi-sandwich.jpeg',1,1,1,'2026-11-04 06:53:40.625363','2026-11-04 06:53:40.625363'),(38,12,10,'TP-MI-02','Bánh mì bơ sữa','FINISHED_PRODUCT',NULL,15000.0000,1,'/images/items/banh-mi-bo-sua.jpg',1,1,1,'2026-11-04 06:53:40.626028','2026-11-04 06:53:40.626028'),(40,13,10,'TP-CUPCAKE','Cupcake','FINISHED_PRODUCT',NULL,18000.0000,1,'/images/items/cup-cake.jpg',1,1,1,'2026-11-04 06:53:40.626521','2026-11-04 06:53:40.626521'),(43,15,10,'TP-KEM-01','Bánh kem vani','FINISHED_PRODUCT',NULL,220000.0000,1,'/images/items/banh-kem-vani.jpg',1,1,1,'2026-11-04 06:53:40.627456','2026-11-04 06:53:40.627456'),(44,15,10,'TP-KEM-02','Bánh kem chocolate','FINISHED_PRODUCT',NULL,250000.0000,1,'/images/items/banh-kem-sicula.webp',1,1,1,'2026-11-04 06:53:40.627963','2026-11-04 06:53:40.627963'),(46,16,10,'TP-NHAN-02','Bánh nhân đậu xanh','FINISHED_PRODUCT',NULL,18000.0000,1,'/images/items/banh-nhan-dau-xanh.webp',1,1,1,'2026-11-04 06:53:40.628802','2026-11-04 06:53:40.628802');
/*!40000 ALTER TABLE `MatHang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `NguoiDung`
--

DROP TABLE IF EXISTS `NguoiDung`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NguoiDung` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `TenDangNhap` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MatKhauBam` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `HoTen` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ThuDienTu` varchar(254) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `TrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoLanDangNhapSai` int NOT NULL,
  `KhoaDen` datetime(6) DEFAULT NULL,
  `PhienBanPhien` int NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `DaXoa` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_NguoiDung_1` (`TenDangNhap`),
  UNIQUE KEY `DuyNhat_NguoiDung_2` (`ThuDienTu`),
  CONSTRAINT `NguoiDung_chk_1` CHECK ((`TrangThai` in (_utf8mb4'ACTIVE',_utf8mb4'LOCKED'))),
  CONSTRAINT `NguoiDung_chk_2` CHECK ((`SoLanDangNhapSai` >= 0))
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NguoiDung`
--

LOCK TABLES `NguoiDung` WRITE;
/*!40000 ALTER TABLE `NguoiDung` DISABLE KEYS */;
INSERT INTO `NguoiDung` VALUES (1,'admin','d7bf9f9bf3d5049a9f1aa4bf4d1d7df4:9a152fee71c871832c5459a4d982fd558d0ff7ccf58ab5c59f22f38b066a7cc08898435ca096e6cee34f94ca162c45a44cd32cb1e654c474e610362cabb332ea','Quản trị hệ thống',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.658072','2026-11-04 06:53:40.658072',0),(2,'customer','b3a874826a6eaa8eda7b74a9c4612c30:d8684562c4ccb554c4359cf96e81a37e42e384c8a10db702f95e77f9da65128bcb8b82a9ad1ced3041f98b3a8d408f65e6e50cc7d393bf41ecf3d94973ddba70','Khách hàng',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.660877','2026-11-04 06:53:40.660877',0),(3,'planner','87be10043b1126c7cca02847129eb641:c3679c0bafc5b543e50a4bc49aec3b40d7e732f76cf73d48cba20e0bf8e2e6b3741eed827ec90753212857a8f894c313524497863dde48dd9cbc8d0c3a7e4f7f','Lập kế hoạch',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.661473','2026-11-04 06:53:40.661473',0),(4,'purchaser','d4ee7c01c87efeefb4874c47142ccee3:489d6cd3d0f4c596eec96a676005fe8676021c0414600deaf86df0c0e25adb3e1d910da60f8fb5b640602ea48d07b55ac04ab4b69d570b136708103da1ccf180','Mua hàng',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.661916','2026-11-04 06:53:40.661916',0),(5,'manager','a7889232fc314b9381793433c91c8ab7:e7959e555b93bdb83b9f0c2441c3360878d790dc65d760367772f570539592540e4d42e9b52c34ea26433fe39c69216259403552b4cc914c816fdc102c66b487','Quản lý kho',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.662427','2026-11-04 06:53:40.662427',0),(6,'staff','5fcb98f4286a6f4372895fca55942bae:5a8ca9d6a8a3aa4caac98be72002468c4ad10cc8e2855c7c96fa5482ff0bd540de5017987bd16d3fa58c61430084d29bcff3df83b5b5c2bb20f041d5a2c349ca','Nhân viên kho',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.663718','2026-11-04 06:53:40.663718',0),(7,'qc','4465817badd3e9873fef1c9669ba65eb:2ff3b7aad990ad0d9eb1d1e433924296fcad8ed95de283d9399d2997d89ed635ef4efe07934e989736f8690e118337227286e4814341c3db2dc32a35abbd1c8b','Kiểm tra QC/AC',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.664183','2026-11-04 06:53:40.664183',0),(8,'stocktaker','2d27941465c26608e2163d7fc350a9aa:a88dc00b8dd4352d498bb1651bd34180bb19246ec50ecc1d7d914d627322b0a3e56535211d9b8a35f6aa3e565994c71e87ae5954e109b10ae2785579e87f0260','Ban kiểm kê',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.664623','2026-11-04 06:53:40.664623',0),(9,'workshop','5ab6f7bb9763df94d7fd293485b6322a:ec69cff467298e4f92c601e8f61f03979ca2b38eb84b0dc45d2b5833cc22ed3ebe7831c9a65419a89737c2288d87e15c385205ce507b3b93c7d44b6b26b47a7c','Chủ xưởng ahtor',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.665118','2026-11-04 06:53:40.665118',0),(10,'director','8da8532908b0d2549ecf91722ca9816d:a350bb7adeede9cdcb0a78c78dbda1b4110b2a3868bd6c02232d20ef5eb0be4cc652a02207654a176c4a110d7c09019246dae21b6ca4b2f6a30d09faedf9bf92','Giám đốc',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.665615','2026-11-04 06:53:40.665615',0),(11,'customer2','a4cfdfd7c9a33e47f84bb38c8a599225:4bc10b2605c1ba5ecbb1149718b23cfd95def4d774c82c79e1dccc49dfb5ad1bb08b803763abf236f6046b65847a14578258071a88be7af30382df98d7c1b542','Khách hàng thứ hai',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.666303','2026-11-04 06:53:40.666303',0),(12,'staff2','e68d0457b8f6c2d147c6413898f896e3:dd38a3ee33585f70756afa2df6f6d4dfd19291b368b60c4c61c6add9923a092f59b6c9f64f50a8c99da6cc5d888080dfc4f4c9be673bd7cfac591a5cdd92a006','Nhân viên kho 2',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.666867','2026-11-04 06:53:40.666867',0),(13,'qc2','452f177122cf3fa1a67f858c94482583:d90038e8c6d2a0a624ac1caa11469cd269a3b916555cd0a6ad619f6e77e63baf78e7ae84977ebe43548b7b56c7f1a950ae80dba4c8d546cb2cd99b9d62366f30','Nguyễn Minh Anh',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.667329','2026-11-04 06:53:40.667329',0),(14,'qc3','df2ba9e03218db04359446b06cdc81d7:158b5acafa25a26d377a16d060451f29be3ee88da3d51f1968f15a74e9e3d379795a8b60a13232e89ec4ac79fefde596dc1d0044c32165a51d868baee2d470e6','Trần Ngọc Hà',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.667682','2026-11-04 06:53:40.667682',0),(15,'stocktaker2','665f23949c2d160749b31bed0d1279fc:59692116ad31c9e514adb6520849d48be496ff4c900348dc55049282bb865bf9d548f41583580a827f2ab490ed9b5bef544e5955223d7a87f56f803ec188dbea','Lê Hoàng Nam',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.668327','2026-11-04 06:53:40.668327',0),(16,'stocktaker3','6e3be5bd8bfd63718821fa6852cb0e27:9e61d04882dc357a8b0b318723d7964fa98a7a8da85e3b1b5405470a79db93e8ca10523145d3c6385980d32c83b6a8ec3fc029c2fe4e9dcd3bb1f6205c77b282','Phạm Thanh Mai',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.668801','2026-11-04 06:53:40.668801',0),(17,'workshop2','3a46e5e8aff21b18affde490fd9f711e:38f39398e33762039b329045e7d40e9134fe899dee42d7f570a27e7d19d51baad3ed3bfa5cdf60c04ef6dbdabaa15fc0246228ac7c3a84560b885a4d5a896d20','Chủ xưởng edxn',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.669471','2026-11-04 06:53:40.669471',0),(18,'workshop3','5fbee4bf4499a6fc0f7770d2a0e5fb22:e5a671270137a2d3c0bf9cce2dad413e9e2c64ddc4a1f9a32b97f0fe0484beae5c315af07a92682099ed79be9c3c2e0c3c8556eb5831f5e8749a386830099627','Chủ xưởng trnvnth',NULL,'ACTIVE',0,NULL,1,1,'2026-11-04 06:53:40.669950','2026-11-04 06:53:40.669950',0);
/*!40000 ALTER TABLE `NguoiDung` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `NguoiDungVaiTro`
--

DROP TABLE IF EXISTS `NguoiDungVaiTro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NguoiDungVaiTro` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `MaVaiTro` bigint unsigned NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_NguoiDungVaiTro_1` (`MaNguoiDung`,`MaVaiTro`),
  KEY `KhoaNgoai_NguoiDungVaiTro_MaVaiTro` (`MaVaiTro`),
  CONSTRAINT `KhoaNgoai_NguoiDungVaiTro_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_NguoiDungVaiTro_MaVaiTro` FOREIGN KEY (`MaVaiTro`) REFERENCES `VaiTro` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NguoiDungVaiTro`
--

LOCK TABLES `NguoiDungVaiTro` WRITE;
/*!40000 ALTER TABLE `NguoiDungVaiTro` DISABLE KEYS */;
INSERT INTO `NguoiDungVaiTro` VALUES (1,1,1,'2026-11-04 06:53:40.678193','2026-11-04 06:53:40.678193'),(2,2,2,'2026-11-04 06:53:40.679013','2026-11-04 06:53:40.679013'),(3,3,3,'2026-11-04 06:53:40.680505','2026-11-04 06:53:40.680505'),(4,4,4,'2026-11-04 06:53:40.681048','2026-11-04 06:53:40.681048'),(5,5,5,'2026-11-04 06:53:40.681743','2026-11-04 06:53:40.681743'),(6,6,6,'2026-11-04 06:53:40.682212','2026-11-04 06:53:40.682212'),(7,7,7,'2026-11-04 06:53:40.682826','2026-11-04 06:53:40.682826'),(8,8,8,'2026-11-04 06:53:40.683333','2026-11-04 06:53:40.683333'),(9,9,9,'2026-11-04 06:53:40.683851','2026-11-04 06:53:40.683851'),(10,10,10,'2026-11-04 06:53:40.684487','2026-11-04 06:53:40.684487'),(11,11,2,'2026-11-04 06:53:40.684949','2026-11-04 06:53:40.684949'),(12,12,6,'2026-11-04 06:53:40.685532','2026-11-04 06:53:40.685532'),(13,13,7,'2026-11-04 06:53:40.686001','2026-11-04 06:53:40.686001'),(14,14,7,'2026-11-04 06:53:40.686654','2026-11-04 06:53:40.686654'),(15,15,8,'2026-11-04 06:53:40.687140','2026-11-04 06:53:40.687140'),(16,16,8,'2026-11-04 06:53:40.687598','2026-11-04 06:53:40.687598'),(17,17,9,'2026-11-04 06:53:40.688112','2026-11-04 06:53:40.688112'),(18,18,9,'2026-11-04 06:53:40.688721','2026-11-04 06:53:40.688721');
/*!40000 ALTER TABLE `NguoiDungVaiTro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `NguoiDungXuong`
--

DROP TABLE IF EXISTS `NguoiDungXuong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NguoiDungXuong` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaXuong` bigint unsigned NOT NULL,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_NguoiDungXuong_1` (`MaXuong`,`MaNguoiDung`),
  KEY `KhoaNgoai_NguoiDungXuong_MaNguoiDung` (`MaNguoiDung`),
  CONSTRAINT `KhoaNgoai_NguoiDungXuong_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_NguoiDungXuong_MaXuong` FOREIGN KEY (`MaXuong`) REFERENCES `Xuong` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NguoiDungXuong`
--

LOCK TABLES `NguoiDungXuong` WRITE;
/*!40000 ALTER TABLE `NguoiDungXuong` DISABLE KEYS */;
INSERT INTO `NguoiDungXuong` VALUES (1,1,9,'2026-11-04 06:53:40.697239','2026-11-04 06:53:40.697239'),(2,2,17,'2026-11-04 06:53:40.698275','2026-11-04 06:53:40.698275'),(3,5,18,'2026-11-04 06:53:40.699321','2026-11-04 06:53:40.699321');
/*!40000 ALTER TABLE `NguoiDungXuong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `NguyenLieuSuDung`
--

DROP TABLE IF EXISTS `NguyenLieuSuDung`;
/*!50001 DROP VIEW IF EXISTS `NguyenLieuSuDung`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `NguyenLieuSuDung` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `MaBaoCaoThanhPham`,
 1 AS `MaMatHang`,
 1 AS `SoLuongSuDung`,
 1 AS `LoaiChiTiet`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `NguyenVatLieu`
--

DROP TABLE IF EXISTS `NguyenVatLieu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NguyenVatLieu` (
  `MaMatHang` bigint unsigned NOT NULL,
  `TieuChuanNhap` varchar(1000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `BangGiaNCC` json DEFAULT NULL,
  PRIMARY KEY (`MaMatHang`),
  CONSTRAINT `FK_NguyenVatLieu_MatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NguyenVatLieu`
--

LOCK TABLES `NguyenVatLieu` WRITE;
/*!40000 ALTER TABLE `NguyenVatLieu` DISABLE KEYS */;
INSERT INTO `NguyenVatLieu` VALUES (1,NULL,'[{\"unit_price\": \"18000.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 90}, {\"unit_price\": \"18000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 180}]'),(3,NULL,'[{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 365}]'),(4,NULL,'[{\"unit_price\": \"180000.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 60}]'),(5,NULL,'[{\"unit_price\": \"2500.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 30}]'),(6,NULL,NULL),(7,NULL,'[{\"unit_price\": \"18000.0000\", \"supplier_id\": \"4\"}]'),(8,NULL,'[{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"shelf_life_days\": 730}]'),(13,NULL,NULL),(15,NULL,'[{\"unit_price\": \"24000.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 180}, {\"unit_price\": \"24000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 180}]'),(16,NULL,'[{\"unit_price\": \"180000.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 180}, {\"unit_price\": \"180000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 180}]'),(18,NULL,'[{\"unit_price\": \"30000.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 365}]'),(19,NULL,'[{\"unit_price\": \"12000.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 365}]'),(21,NULL,'[{\"unit_price\": \"35000.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 30}]'),(22,NULL,'[{\"unit_price\": \"65000.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 30}]'),(24,NULL,'[{\"unit_price\": \"180.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 180}]'),(25,NULL,'[{\"unit_price\": \"120.0000\", \"supplier_id\": \"1\", \"shelf_life_days\": 180}]'),(26,NULL,'[{\"unit_price\": \"55000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 90}]'),(27,NULL,'[{\"unit_price\": \"45000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 90}]'),(28,NULL,'[{\"unit_price\": \"150000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 90}]'),(29,NULL,'[{\"unit_price\": \"95000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 90}]'),(30,NULL,'[{\"unit_price\": \"140000.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 30}, {\"unit_price\": \"140000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 30}]'),(31,NULL,'[{\"unit_price\": \"240000.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 30}, {\"unit_price\": \"240000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 30}]'),(32,NULL,'[{\"unit_price\": \"85000.0000\", \"supplier_id\": \"2\", \"shelf_life_days\": 30}, {\"unit_price\": \"85000.0000\", \"supplier_id\": \"3\", \"shelf_life_days\": 30}]'),(34,NULL,'[{\"unit_price\": \"500.0000\", \"supplier_id\": \"4\", \"shelf_life_days\": 730}]'),(35,NULL,'[{\"unit_price\": \"3500.0000\", \"supplier_id\": \"4\", \"shelf_life_days\": 730}]'),(36,NULL,'[{\"unit_price\": \"300.0000\", \"supplier_id\": \"4\", \"shelf_life_days\": 730}]');
/*!40000 ALTER TABLE `NguyenVatLieu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `NhaCungCap`
--

DROP TABLE IF EXISTS `NhaCungCap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NhaCungCap` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoDienTho` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ThuDienTu` varchar(254) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `DiaChi` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `MaSoThue` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ConHoatDong` tinyint(1) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_NhaCungCap_1` (`Ma`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NhaCungCap`
--

LOCK TABLES `NhaCungCap` WRITE;
/*!40000 ALTER TABLE `NhaCungCap` DISABLE KEYS */;
INSERT INTO `NhaCungCap` VALUES (1,'NCC-01','Nguyên liệu Tâm Anh',NULL,NULL,NULL,NULL,1,'2026-11-04 06:53:40.730289','2026-11-04 06:53:40.730289'),(2,'NCC-02','Thực phẩm Xuân Hoài',NULL,'ncc-02@example.test','Địa chỉ minh họa — không phải thông tin giao dịch thật',NULL,1,'2026-11-04 06:53:40.731223','2026-11-04 06:53:40.731223'),(3,'NCC-03','Nguyên liệu Minh Châu',NULL,'ncc-03@example.test','Địa chỉ minh họa — không phải thông tin giao dịch thật',NULL,1,'2026-11-04 06:53:40.731689','2026-11-04 06:53:40.731689'),(4,'NCC-04','Bao bì An Phúc',NULL,'ncc-04@example.test','Địa chỉ minh họa — không phải thông tin giao dịch thật',NULL,1,'2026-11-04 06:53:40.732185','2026-11-04 06:53:40.732185');
/*!40000 ALTER TABLE `NhaCungCap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `NhanVien`
--

DROP TABLE IF EXISTS `NhanVien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NhanVien` (
  `MaNguoiDung` bigint unsigned NOT NULL,
  `MaNhanVien` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaBoPhan` bigint unsigned DEFAULT NULL,
  `ChucVu` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`MaNguoiDung`),
  UNIQUE KEY `MaNhanVien` (`MaNhanVien`),
  KEY `FK_NhanVien_BoPhan` (`MaBoPhan`),
  CONSTRAINT `FK_NhanVien_BoPhan` FOREIGN KEY (`MaBoPhan`) REFERENCES `BoPhan` (`MaBanGhi`),
  CONSTRAINT `FK_NhanVien_NguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NhanVien`
--

LOCK TABLES `NhanVien` WRITE;
/*!40000 ALTER TABLE `NhanVien` DISABLE KEYS */;
INSERT INTO `NhanVien` VALUES (1,'NV-1',NULL,NULL),(3,'NV-3',NULL,NULL),(4,'NV-4',NULL,NULL),(5,'NV-5',NULL,NULL),(6,'NV-6',NULL,NULL),(7,'NV-7',NULL,NULL),(8,'NV-8',NULL,NULL),(9,'NV-9',NULL,NULL),(10,'NV-10',NULL,NULL),(12,'NV-12',NULL,NULL),(13,'NV-13',NULL,NULL),(14,'NV-14',NULL,NULL),(15,'NV-15',NULL,NULL),(16,'NV-16',NULL,NULL),(17,'NV-17',NULL,NULL),(18,'NV-18',NULL,NULL);
/*!40000 ALTER TABLE `NhanVien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `NhatKyHeThong`
--

DROP TABLE IF EXISTS `NhatKyHeThong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `NhatKyHeThong` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaNguoiThucHien` bigint unsigned DEFAULT NULL,
  `LoaiTaiNguyen` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaTaiNguyen` bigint unsigned NOT NULL,
  `HanhDong` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `DuLieuTruoc` json DEFAULT NULL,
  `DuLieuSau` json DEFAULT NULL,
  `MaYeuCau` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  KEY `ChiMuc_NhatKyHeThong_1` (`LoaiTaiNguyen`,`MaTaiNguyen`,`NgayTao`),
  KEY `KhoaNgoai_NhatKyHeThong_MaNguoiThucHien` (`MaNguoiThucHien`),
  CONSTRAINT `KhoaNgoai_NhatKyHeThong_MaNguoiThucHien` FOREIGN KEY (`MaNguoiThucHien`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=253 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `NhatKyHeThong`
--

LOCK TABLES `NhatKyHeThong` WRITE;
/*!40000 ALTER TABLE `NhatKyHeThong` DISABLE KEYS */;
INSERT INTO `NhatKyHeThong` VALUES (142,2,'users',2,'LOGIN',NULL,NULL,'e97a1f5b-0c2f-49dc-a683-b04e5ac47687','2026-11-04 07:08:08.771565','2026-11-04 07:08:08.771565'),(143,2,'customer-orders',7,'CREATE','{}','{\"code\": \"DH-KHACHHANG-01\", \"status\": \"SUBMITTED\"}','a379f2ef-8d8e-4061-aac6-807282599433','2026-11-04 07:08:17.784711','2026-11-04 07:08:17.784711'),(144,3,'users',3,'LOGIN',NULL,NULL,'4b799ebb-3690-4d3d-9662-be4f0e3d2a75','2026-11-04 07:08:23.975503','2026-11-04 07:08:23.975503'),(145,3,'customer-orders',7,'RECEIVE','{\"status\": \"SUBMITTED\"}','{\"status\": \"RECEIVED\"}','10d43cbb-bc4a-41fa-a86f-78c7b1474fce','2026-11-04 07:08:27.835067','2026-11-04 07:08:27.835067'),(146,3,'production-plans',4,'CREATE',NULL,'{\"code\": \"KHSX-KHACHHANG-01\", \"customer_order_id\": \"7\"}','dd1934de-a1cd-4b8a-991f-c0be48df2d8e','2026-11-04 07:08:43.046094','2026-11-04 07:08:43.046094'),(147,10,'users',10,'LOGIN',NULL,NULL,'491f75c2-21c1-46ac-b735-d67349a0d5c0','2026-11-04 07:08:47.647201','2026-11-04 07:08:47.647201'),(148,10,'customer-orders',7,'PLAN_APPROVED','{\"status\": \"RECEIVED\"}','{\"status\": \"APPROVED\", \"production_plan_id\": \"4\"}','12f7284e-ada4-4bf6-87fb-d334bf1bbdf2','2026-11-04 07:08:51.406794','2026-11-04 07:08:51.406794'),(149,10,'production-plans',4,'REVIEW','{\"status\": \"DRAFT\"}','{\"reason\": null, \"decision\": \"APPROVE\", \"confirm_plan_overage\": false}','12f7284e-ada4-4bf6-87fb-d334bf1bbdf2','2026-11-04 07:08:51.407772','2026-11-04 07:08:51.407772'),(150,9,'users',9,'LOGIN',NULL,NULL,'5b2c4d04-904e-46bb-999d-73a6c06d192b','2026-11-04 07:09:01.213294','2026-11-04 07:09:01.213294'),(151,9,'production-reports',2,'CREATE',NULL,'{\"code\": \"BCSX-KHACHHANG-01\", \"production_plan_id\": \"4\"}','98bd6922-d2cc-4389-a596-cf268ace46d7','2026-11-04 07:09:05.836915','2026-11-04 07:09:05.836915'),(152,9,'production-reports',2,'SUBMIT','{\"status\": \"DRAFT\"}','{\"status\": \"SUBMITTED\"}','9a284f88-ba09-47d6-bd38-01b6bb25d4da','2026-11-04 07:09:12.549994','2026-11-04 07:09:12.549994'),(153,3,'users',3,'LOGIN',NULL,NULL,'a96e01e0-aaaf-4fbe-863b-485f379f73bb','2026-11-04 07:09:16.298572','2026-11-04 07:09:16.298572'),(154,3,'business-plans',91,'CREATE',NULL,'{\"code\": \"KHMUA-NOIBO-28\", \"type\": \"PURCHASE\", \"confirm_plan_overage\": false}','130f33e8-90c6-4d86-9a57-de5f89b71f36','2026-11-04 07:09:29.435335','2026-11-04 07:09:29.435335'),(155,10,'users',10,'LOGIN',NULL,NULL,'cc42aa63-7df2-476c-a982-684776de5bf8','2026-11-04 07:09:36.549718','2026-11-04 07:09:36.549718'),(156,10,'business-plans',91,'REVIEW','{\"status\": \"PENDING_APPROVAL\"}','{\"reason\": null, \"status\": \"APPROVED\", \"confirm_plan_overage\": false}','dd6c1fdf-9ff2-47af-8552-4c3f8a553985','2026-11-04 07:09:39.083564','2026-11-04 07:09:39.083564'),(157,4,'users',4,'LOGIN',NULL,NULL,'95174be2-ae8f-4de0-9465-b6bf6d1e5a32','2026-11-04 07:09:44.275371','2026-11-04 07:09:44.275371'),(158,4,'purchase-orders',91,'CREATE',NULL,'{\"code\": \"DM-NHIEUNHACUNGCAP-01\", \"suppliers\": [\"1\", \"3\", \"4\"], \"source_mode\": \"PLAN\", \"business_plan_id\": \"91\"}','6e72657e-b509-4aa7-8460-b9f1c457d46e','2026-11-04 07:10:02.379733','2026-11-04 07:10:02.379733'),(159,10,'users',10,'LOGIN',NULL,NULL,'aa8ede0b-93a1-4d35-9aa5-ee6f3c641656','2026-11-04 07:10:11.199703','2026-11-04 07:10:11.199703'),(160,10,'stocktakes',4,'CREATE',NULL,'{\"code\": \"DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-001\", \"campaign_type\": \"QUALITY_CHECK\"}','9f723151-c56b-414f-abb2-f9d702a0782d','2026-11-04 07:10:24.273371','2026-11-04 07:10:24.273371'),(161,10,'tasks',8,'CREATE',NULL,'{\"title\": \"Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-28\", \"end_at\": \"2026-11-05T02:00:00.000Z\", \"location\": \"Khu kiểm tra lô hàng\", \"priority\": \"NORMAL\", \"start_at\": \"2026-11-05T01:00:00.000Z\", \"description\": \"\", \"assignee_ids\": [\"7\"], \"inspection_type\": \"MATERIAL\", \"material_source\": \"PLAN:91\", \"material_lot_ids\": [], \"minute_author_id\": \"7\"}','9f723151-c56b-414f-abb2-f9d702a0782d','2026-11-04 07:10:24.279670','2026-11-04 07:10:24.279670'),(162,10,'stocktakes',4,'START','{\"status\": \"PLANNED\"}','{\"status\": \"IN_PROGRESS\", \"simulate_early_start\": true}','a08e8526-b336-4257-bf16-6c9577e31f0b','2026-11-04 07:10:28.717551','2026-11-04 07:10:28.717551'),(163,7,'users',7,'LOGIN',NULL,NULL,'758850e4-dc2a-48db-9919-53147ddd50e4','2026-11-04 07:10:30.879712','2026-11-04 07:10:30.879712'),(164,7,'stocktakes',4,'PURCHASE_PLAN_CHECK_QUALITY',NULL,'{\"action\": \"PURCHASE_PLAN_CHECK_QUALITY\"}','3653f53c-6165-42c8-aab9-dd1547613917','2026-11-04 07:10:39.523700','2026-11-04 07:10:39.523700'),(165,7,'stocktakes',4,'INSPECTION_MINUTE_CREATE',NULL,'{\"action\": \"INSPECTION_MINUTE_CREATE\"}','a11d40a3-6906-4e49-8f27-cada6ad1738c','2026-11-04 07:10:48.317796','2026-11-04 07:10:48.317796'),(166,7,'stocktakes',4,'INSPECTION_MINUTE_SUBMIT',NULL,'{\"action\": \"INSPECTION_MINUTE_SUBMIT\"}','06446e24-20e6-4c91-97e1-b67679d77c3e','2026-11-04 07:10:52.835440','2026-11-04 07:10:52.835440'),(167,5,'users',5,'LOGIN',NULL,NULL,'12df7aa0-086b-4dc5-9ca9-77784bc6b40c','2026-11-04 07:10:57.139404','2026-11-04 07:10:57.139404'),(168,5,'stocktakes',4,'CREATE_PASSED_MATERIAL_LOTS',NULL,'{\"action\": \"CREATE_PASSED_MATERIAL_LOTS\"}','de761239-1843-4b59-8500-6e282e584ebc','2026-11-04 07:11:02.607087','2026-11-04 07:11:02.607087'),(169,9,'users',9,'LOGIN',NULL,NULL,'b7049850-2576-4cc9-bec9-03b65ac03915','2026-11-04 07:11:08.650720','2026-11-04 07:11:08.650720'),(170,9,'stock-requests',92,'CREATE',NULL,'{\"code\": \"YC-NHAP-NVL-AHTOR-001\", \"purpose\": \"PURCHASE_RECEIPT\"}','9fec5d9d-0621-45e0-be69-79d1df11e800','2026-11-04 07:11:24.951171','2026-11-04 07:11:24.951171'),(171,5,'users',5,'LOGIN',NULL,NULL,'460fab9a-c788-4278-8669-54b4b0466ca9','2026-11-04 07:11:30.072499','2026-11-04 07:11:30.072499'),(172,9,'users',9,'LOGIN',NULL,NULL,'367a5f3a-12c3-4ed4-9f14-4ab52a43d5b4','2026-11-04 07:11:47.473413','2026-11-04 07:11:47.473413'),(173,9,'stock-requests',93,'CREATE',NULL,'{\"code\": \"YC-XUAT-NVL-AHTOR-001\", \"purpose\": \"PRODUCTION_ISSUE\"}','d63efb82-1347-4baf-a348-54c5bf0c23b4','2026-11-04 07:12:00.024168','2026-11-04 07:12:00.024168'),(174,9,'stock-requests',93,'UPDATE','{\"version\": 1}','{\"note\": \"\", \"lines\": [{\"item_id\": \"1\", \"quantity\": \"22\"}, {\"item_id\": \"3\", \"quantity\": \"5\"}, {\"item_id\": \"4\", \"quantity\": \"11\"}, {\"item_id\": \"8\", \"quantity\": \"12\"}, {\"item_id\": \"28\", \"quantity\": \"2\"}, {\"item_id\": \"30\", \"quantity\": \"3\"}, {\"item_id\": \"35\", \"quantity\": \"10\"}], \"version\": 1, \"manager_id\": \"5\", \"requested_at\": \"2026-11-05T07:11:00.000Z\", \"warehouse_id\": \"1\", \"requested_date\": \"2026-11-05\"}','bd40b6c6-792a-4a85-82e6-502bcf2a4f32','2026-11-04 07:12:11.501067','2026-11-04 07:12:11.501067'),(175,5,'users',5,'LOGIN',NULL,NULL,'a0fce864-4cf8-46b9-a1b8-e1e901c64c67','2026-11-04 07:12:19.151353','2026-11-04 07:12:19.151353'),(176,5,'stock-requests',93,'DISPATCH',NULL,'{\"count\": 7, \"tasks\": [{\"id\": \"9\", \"code\": \"CV-XUAT-AHTOR-001\", \"assignee_id\": \"12\"}, {\"id\": \"10\", \"code\": \"CV-XUAT-AHTOR-002\", \"assignee_id\": \"6\"}]}','5a2ee4ae-fa5d-44a8-b6bc-dd4ebbc16504','2026-11-04 07:12:40.152493','2026-11-04 07:12:40.152493'),(177,5,'stock-requests',93,'REPLACE_PENDING_DISPATCH',NULL,'{\"superseded_task_ids\": [\"9\", \"10\"]}','bdce940e-9432-44df-972d-cf01bd5c4977','2026-11-04 07:12:45.531125','2026-11-04 07:12:45.531125'),(178,5,'stock-requests',93,'DISPATCH',NULL,'{\"count\": 7, \"tasks\": [{\"id\": \"11\", \"code\": \"CV-XUAT-AHTOR-003\", \"assignee_id\": \"12\"}, {\"id\": \"12\", \"code\": \"CV-XUAT-AHTOR-004\", \"assignee_id\": \"6\"}]}','bdce940e-9432-44df-972d-cf01bd5c4977','2026-11-04 07:12:45.540147','2026-11-04 07:12:45.540147'),(179,2,'users',2,'LOGIN',NULL,NULL,'77085cc8-8254-46ef-aa3b-1379b8538201','2026-11-04 07:13:49.778250','2026-11-04 07:13:49.778250'),(180,2,'customer-orders',8,'CREATE','{}','{\"code\": \"DH-KHACHHANG-02\", \"status\": \"SUBMITTED\"}','e05c3600-458f-46ee-bb55-1994c88714e9','2026-11-04 07:13:58.990831','2026-11-04 07:13:58.990831'),(181,2,'customer-orders',9,'CREATE','{}','{\"code\": \"DH-KHACHHANG-03\", \"status\": \"SUBMITTED\"}','1043fbb7-fbf1-42c4-a122-3b04675533d6','2026-11-04 07:19:27.784275','2026-11-04 07:19:27.784275'),(182,5,'users',5,'LOGIN',NULL,NULL,'8fc91958-1e02-48b0-91db-83d3479347b3','2026-11-04 07:19:35.325223','2026-11-04 07:19:35.325223'),(183,5,'stock-requests',92,'DISPATCH',NULL,'{\"count\": 5, \"tasks\": [{\"id\": \"13\", \"code\": \"CV-NHAP-AHTOR-001\", \"assignee_id\": \"6\"}]}','a29597c4-b4fe-42fc-ab53-3834fa8ad54f','2026-11-04 07:19:56.317754','2026-11-04 07:19:56.317754'),(184,5,'stock-requests',93,'CONFIRM_DISPATCH',NULL,'{\"tasks\": [{\"id\": \"11\", \"code\": \"CV-XUAT-AHTOR-003\", \"assignee_id\": \"12\"}, {\"id\": \"12\", \"code\": \"CV-XUAT-AHTOR-004\", \"assignee_id\": \"6\"}]}','750a0c73-f42d-4896-9dd4-17795fb45c78','2026-11-04 07:20:11.995910','2026-11-04 07:20:11.995910'),(185,2,'users',2,'LOGIN',NULL,NULL,'b0b1d295-ef8f-414c-aaa5-bc8b37f90cdd','2026-11-04 08:23:25.133881','2026-11-04 08:23:25.133881'),(186,2,'customer-orders',10,'CREATE','{}','{\"code\": \"DH-KHACHHANG-04\", \"status\": \"SUBMITTED\"}','844bb2b6-00b2-4932-bd06-24fce3ccaeac','2026-11-04 08:23:44.903719','2026-11-04 08:23:44.903719'),(187,3,'users',3,'LOGIN',NULL,NULL,'ca5ef685-a624-4f84-b38f-9d9ecb6e27e9','2026-11-04 08:23:53.440416','2026-11-04 08:23:53.440416'),(188,3,'customer-orders',10,'RECEIVE','{\"status\": \"SUBMITTED\"}','{\"status\": \"RECEIVED\"}','13f536fc-5b41-4e98-a582-d61c0e70700c','2026-11-04 08:23:58.950142','2026-11-04 08:23:58.950142'),(189,3,'production-plans',5,'CREATE',NULL,'{\"code\": \"KHSX-KHACHHANG-04\", \"customer_order_id\": \"10\"}','66b0d769-1584-48fc-a2f1-49fd0cddd41c','2026-11-04 08:24:23.292426','2026-11-04 08:24:23.292426'),(190,10,'users',10,'LOGIN',NULL,NULL,'97fbeb65-e7c5-41f1-b3fe-093c4aed9f4b','2026-11-04 08:24:28.002899','2026-11-04 08:24:28.002899'),(191,10,'customer-orders',10,'PLAN_APPROVED','{\"status\": \"RECEIVED\"}','{\"status\": \"APPROVED\", \"production_plan_id\": \"5\"}','88f70bf6-fef6-4d17-8801-02ba53356555','2026-11-04 08:24:31.110457','2026-11-04 08:24:31.110457'),(192,10,'production-plans',5,'REVIEW','{\"status\": \"DRAFT\"}','{\"reason\": null, \"decision\": \"APPROVE\", \"confirm_plan_overage\": false}','88f70bf6-fef6-4d17-8801-02ba53356555','2026-11-04 08:24:31.113058','2026-11-04 08:24:31.113058'),(193,9,'users',9,'LOGIN',NULL,NULL,'e634f153-4379-4413-b305-e7a9bb803225','2026-11-04 08:24:40.701943','2026-11-04 08:24:40.701943'),(194,9,'production-reports',3,'CREATE',NULL,'{\"code\": \"BCSX-KHACHHANG-02\", \"production_plan_id\": \"5\"}','4a3eb031-8b6e-4fce-9b3a-484e4757b701','2026-11-04 08:24:54.497240','2026-11-04 08:24:54.497240'),(195,9,'production-reports',3,'SUBMIT','{\"status\": \"DRAFT\"}','{\"status\": \"SUBMITTED\"}','4792809a-8cb2-4b46-9546-5eff825dc902','2026-11-04 08:24:59.144522','2026-11-04 08:24:59.144522'),(196,3,'users',3,'LOGIN',NULL,NULL,'206701eb-c911-4ce0-b61d-9ad1ca981028','2026-11-04 08:25:02.359707','2026-11-04 08:25:02.359707'),(197,3,'business-plans',92,'CREATE',NULL,'{\"code\": \"KHMUA-NOIBO-29\", \"type\": \"PURCHASE\", \"confirm_plan_overage\": false}','04780603-9770-432c-b4e5-e9793fac56c2','2026-11-04 08:25:14.887199','2026-11-04 08:25:14.887199'),(198,10,'users',10,'LOGIN',NULL,NULL,'589cb649-547e-4e0f-904d-606e0c90c968','2026-11-04 08:25:24.920988','2026-11-04 08:25:24.920988'),(199,10,'business-plans',92,'REVIEW','{\"status\": \"PENDING_APPROVAL\"}','{\"reason\": null, \"status\": \"APPROVED\", \"confirm_plan_overage\": false}','3ea137dc-352d-48e2-a575-5a04d5a3c3da','2026-11-04 08:25:43.441412','2026-11-04 08:25:43.441412'),(200,4,'users',4,'LOGIN',NULL,NULL,'b32389cf-2601-4c0b-be58-331689ea383b','2026-11-04 08:25:49.761125','2026-11-04 08:25:49.761125'),(201,4,'purchase-orders',92,'CREATE',NULL,'{\"code\": \"DM-NHIEUNHACUNGCAP-02\", \"suppliers\": [\"1\", \"4\"], \"source_mode\": \"PLAN\", \"business_plan_id\": \"92\"}','9ba6ce95-5d44-4d64-8b23-bd4c5f9fccea','2026-11-04 08:25:59.655208','2026-11-04 08:25:59.655208'),(202,10,'users',10,'LOGIN',NULL,NULL,'98ad80cf-0b13-45e9-ab81-90359014fec4','2026-11-04 08:26:05.176861','2026-11-04 08:26:05.176861'),(203,10,'stocktakes',5,'CREATE',NULL,'{\"code\": \"DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-002\", \"campaign_type\": \"QUALITY_CHECK\"}','d9b868d3-0f4e-4024-a5c4-8621d34fc4c2','2026-11-04 08:26:22.986062','2026-11-04 08:26:22.986062'),(204,10,'tasks',14,'CREATE',NULL,'{\"title\": \"Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-29\", \"end_at\": \"2026-11-06T02:00:00.000Z\", \"location\": \"Khu kiểm tra lô hàng\", \"priority\": \"NORMAL\", \"start_at\": \"2026-11-06T01:00:00.000Z\", \"description\": \"\", \"assignee_ids\": [\"7\"], \"inspection_type\": \"MATERIAL\", \"material_source\": \"PLAN:92\", \"material_lot_ids\": [], \"minute_author_id\": \"7\"}','d9b868d3-0f4e-4024-a5c4-8621d34fc4c2','2026-11-04 08:26:23.028936','2026-11-04 08:26:23.028936'),(205,10,'stocktakes',5,'START','{\"status\": \"PLANNED\"}','{\"status\": \"IN_PROGRESS\", \"simulate_early_start\": true}','2eede7fc-98ec-41af-b189-9905602bfd5a','2026-11-04 08:26:27.129978','2026-11-04 08:26:27.129978'),(206,7,'users',7,'LOGIN',NULL,NULL,'052efbba-f890-4d15-912b-b4171f15dacc','2026-11-04 08:26:33.525726','2026-11-04 08:26:33.525726'),(207,7,'stocktakes',5,'PURCHASE_PLAN_CHECK_QUALITY',NULL,'{\"action\": \"PURCHASE_PLAN_CHECK_QUALITY\"}','c2707ad4-329e-4e00-9bbf-2a807b735291','2026-11-04 08:26:40.071724','2026-11-04 08:26:40.071724'),(208,7,'stocktakes',5,'INSPECTION_MINUTE_CREATE',NULL,'{\"action\": \"INSPECTION_MINUTE_CREATE\"}','7ef8d75d-f1af-4abc-9b75-eb5f461dee5d','2026-11-04 08:26:45.442477','2026-11-04 08:26:45.442477'),(209,7,'stocktakes',5,'INSPECTION_MINUTE_SUBMIT',NULL,'{\"action\": \"INSPECTION_MINUTE_SUBMIT\"}','ed960c49-71e1-4db4-b99a-c1b31fdad0dc','2026-11-04 08:26:49.338954','2026-11-04 08:26:49.338954'),(210,5,'users',5,'LOGIN',NULL,NULL,'2a8561e8-d589-4b25-aca3-10f259b81614','2026-11-04 08:26:53.339281','2026-11-04 08:26:53.339281'),(211,5,'stocktakes',5,'CREATE_PASSED_MATERIAL_LOTS',NULL,'{\"action\": \"CREATE_PASSED_MATERIAL_LOTS\"}','fbf018ef-fcd4-4727-b514-29af2fef7be1','2026-11-04 08:27:00.723505','2026-11-04 08:27:00.723505'),(212,9,'users',9,'LOGIN',NULL,NULL,'369e2a50-d1d6-4a6e-baa1-b8fdcaa8c1a6','2026-11-04 08:27:04.981461','2026-11-04 08:27:04.981461'),(213,9,'stock-requests',94,'CREATE',NULL,'{\"code\": \"YC-NHAP-NVL-AHTOR-002\", \"purpose\": \"PURCHASE_RECEIPT\"}','a8a6e9e7-cabd-499e-a960-6f18ce9f4a22','2026-11-04 08:27:15.614333','2026-11-04 08:27:15.614333'),(214,9,'stock-requests',94,'UPDATE','{\"version\": 1}','{\"note\": \"\", \"lines\": [{\"item_id\": \"3\", \"quantity\": \"0.715\"}, {\"item_id\": \"8\", \"quantity\": \"22\"}], \"version\": 1, \"manager_id\": \"5\", \"requested_at\": \"2026-11-05T08:27:00.000Z\", \"warehouse_id\": \"1\", \"requested_date\": \"2026-11-05\"}','de2ca2cc-6ee3-4c7d-aaba-c0d4f7e0087d','2026-11-04 08:27:25.728194','2026-11-04 08:27:25.728194'),(215,9,'users',9,'LOGIN',NULL,NULL,'d7fd38ad-52bf-4b69-8a8c-da1120b8d465','2026-11-04 08:27:38.280313','2026-11-04 08:27:38.280313'),(216,9,'stock-requests',95,'CREATE',NULL,'{\"code\": \"YC-XUAT-NVL-AHTOR-002\", \"purpose\": \"PRODUCTION_ISSUE\"}','ae8c7bf1-6a27-4076-a32a-91ae462b69b4','2026-11-04 08:27:49.241787','2026-11-04 08:27:49.241787'),(217,5,'users',5,'LOGIN',NULL,NULL,'f122cbb4-8a7c-4af6-b2d0-8c06a2adfe42','2026-11-04 08:27:53.304332','2026-11-04 08:27:53.304332'),(218,9,'users',9,'LOGIN',NULL,NULL,'c1589d8a-f12e-4ccf-a8c4-8b3aaff2fb04','2026-11-04 08:29:54.624010','2026-11-04 08:29:54.624010'),(219,5,'users',5,'LOGIN',NULL,NULL,'c37eb00d-8d14-43ce-9b72-b18c3fc628a5','2026-11-04 08:30:30.405443','2026-11-04 08:30:30.405443'),(220,5,'stock-requests',94,'DISPATCH',NULL,'{\"count\": 2, \"tasks\": [{\"id\": \"15\", \"code\": \"CV-NHAP-AHTOR-002\", \"assignee_id\": \"6\"}]}','de878c7d-0551-43b7-a50d-f8c66a4247ec','2026-11-04 08:53:38.164813','2026-11-04 08:53:38.164813'),(221,5,'stock-requests',95,'DISPATCH',NULL,'{\"count\": 3, \"tasks\": [{\"id\": \"16\", \"code\": \"CV-XUAT-AHTOR-005\", \"assignee_id\": \"6\"}]}','dcef0e54-214d-4bb4-96a5-096e90b6a48a','2026-11-04 08:54:31.592924','2026-11-04 08:54:31.592924'),(222,5,'stock-requests',95,'REPLACE_PENDING_DISPATCH',NULL,'{\"superseded_task_ids\": [\"16\"]}','99b9efd8-d37a-471e-aaa7-76f16a7dd4cc','2026-11-04 08:54:50.335815','2026-11-04 08:54:50.335815'),(223,5,'stock-requests',95,'DISPATCH',NULL,'{\"count\": 3, \"tasks\": [{\"id\": \"17\", \"code\": \"CV-XUAT-AHTOR-006\", \"assignee_id\": \"12\"}, {\"id\": \"18\", \"code\": \"CV-XUAT-AHTOR-007\", \"assignee_id\": \"6\"}]}','99b9efd8-d37a-471e-aaa7-76f16a7dd4cc','2026-11-04 08:54:50.345129','2026-11-04 08:54:50.345129'),(224,2,'users',2,'LOGIN',NULL,NULL,'6c3840b2-8f7e-4768-806b-6f56b3c1a245','2026-11-18 08:13:09.802393','2026-11-18 08:13:09.802393'),(225,7,'users',7,'LOGIN',NULL,NULL,'b369b983-1fea-4ca6-b599-1f8fe34c5fd7','2026-11-24 09:20:53.856865','2026-11-24 09:20:53.856865'),(226,2,'users',2,'LOGIN',NULL,NULL,'d44809c8-c87f-45d7-99b3-1dc17886cc1e','2026-11-24 09:21:15.511179','2026-11-24 09:21:15.511179'),(227,2,'customer-orders',11,'CREATE','{}','{\"code\": \"DH-KHACHHANG-05\", \"status\": \"SUBMITTED\"}','ddb128bf-269e-4ed0-af4a-810ff55a5390','2026-11-24 09:21:54.471200','2026-11-24 09:21:54.471200'),(228,3,'users',3,'LOGIN',NULL,NULL,'67d9b18b-b293-47d7-a26e-1b1fdda16a3d','2026-11-24 09:22:42.003261','2026-11-24 09:22:42.003261'),(229,2,'users',2,'LOGIN',NULL,NULL,'694b408f-a63f-4dcb-99bd-82c93959018a','2026-11-24 09:23:08.360562','2026-11-24 09:23:08.360562'),(230,3,'users',3,'LOGIN',NULL,NULL,'665000df-4a6b-4bd2-a695-0e4152d890f1','2026-11-24 09:24:30.382194','2026-11-24 09:24:30.382194'),(231,3,'customer-orders',11,'RECEIVE','{\"status\": \"SUBMITTED\"}','{\"status\": \"RECEIVED\"}','6089f6eb-9787-4c19-a1b4-7cce937fd86b','2026-11-24 09:24:45.210085','2026-11-24 09:24:45.210085'),(232,3,'production-plans',6,'CREATE',NULL,'{\"code\": \"KHSX-KHACHHANG-05\", \"customer_order_id\": \"11\"}','854fc9dc-2910-4fe3-a76c-80c6776bd3b0','2026-11-24 09:27:11.684854','2026-11-24 09:27:11.684854'),(233,10,'users',10,'LOGIN',NULL,NULL,'f4aa728f-f991-4493-bdae-482e851d5d6f','2026-11-24 09:27:20.178067','2026-11-24 09:27:20.178067'),(234,3,'users',3,'LOGIN',NULL,NULL,'316788ad-2da8-4c77-aee5-ac92ba4181bb','2026-11-24 09:27:50.376196','2026-11-24 09:27:50.376196'),(235,3,'production-plans',6,'UPDATE','{\"version\": 1}','{\"note\": \"\", \"outputs\": [{\"item_id\": \"46\", \"quantity\": \"105\"}, {\"item_id\": \"44\", \"quantity\": \"55\"}], \"version\": 1, \"end_date\": \"2026-12-26\", \"materials\": [{\"item_id\": \"1\", \"required_quantity\": \"21.5\"}, {\"item_id\": \"3\", \"required_quantity\": \"8.125\"}, {\"item_id\": \"4\", \"required_quantity\": \"8.125\"}, {\"item_id\": \"27\", \"required_quantity\": \"6.3\"}, {\"item_id\": \"34\", \"required_quantity\": \"105\"}, {\"item_id\": \"30\", \"required_quantity\": \"27.5\"}, {\"item_id\": \"28\", \"required_quantity\": \"8.25\"}, {\"item_id\": \"35\", \"required_quantity\": \"55\"}, {\"item_id\": \"8\", \"required_quantity\": \"55\"}], \"start_date\": \"2026-11-29\", \"confirm_plan_overage\": true}','8a6707e8-70f2-4538-8811-ff6a644062a0','2026-11-24 09:28:08.826332','2026-11-24 09:28:08.826332'),(236,10,'users',10,'LOGIN',NULL,NULL,'7dafd02d-a856-4a18-8370-74d29d7ad1a9','2026-11-24 09:28:37.057453','2026-11-24 09:28:37.057453'),(237,3,'users',3,'LOGIN',NULL,NULL,'0fbde33e-e6ab-4d58-88b2-8a3141f1828f','2026-11-24 09:28:52.324905','2026-11-24 09:28:52.324905'),(238,3,'production-plans',6,'UPDATE','{\"version\": 2}','{\"note\": \"\", \"outputs\": [{\"item_id\": \"46\", \"quantity\": \"100\"}, {\"item_id\": \"44\", \"quantity\": \"50\"}], \"version\": 2, \"end_date\": \"2026-12-26\", \"materials\": [{\"item_id\": \"1\", \"required_quantity\": \"20\"}, {\"item_id\": \"3\", \"required_quantity\": \"7.5\"}, {\"item_id\": \"4\", \"required_quantity\": \"7.5\"}, {\"item_id\": \"27\", \"required_quantity\": \"6\"}, {\"item_id\": \"34\", \"required_quantity\": \"100\"}, {\"item_id\": \"30\", \"required_quantity\": \"25\"}, {\"item_id\": \"28\", \"required_quantity\": \"7.5\"}, {\"item_id\": \"35\", \"required_quantity\": \"50\"}, {\"item_id\": \"8\", \"required_quantity\": \"50\"}], \"start_date\": \"2026-11-29\"}','9ffa3b45-ac54-4542-968e-fa31949d8693','2026-11-24 09:29:14.047469','2026-11-24 09:29:14.047469'),(239,3,'production-plans',6,'CANCEL','{\"status\": \"DRAFT\"}','{\"status\": \"CANCELLED\"}','4f235eb9-7850-41bb-bf85-6f47b72c3992','2026-11-24 09:29:39.388560','2026-11-24 09:29:39.388560'),(240,3,'production-plans',7,'CREATE',NULL,'{\"code\": \"KHSX-KHACHHANG-05-02\", \"customer_order_id\": \"11\"}','13ecfe11-01a6-4bbd-af7e-0eef1c3d2b67','2026-11-24 09:30:13.556556','2026-11-24 09:30:13.556556'),(241,10,'users',10,'LOGIN',NULL,NULL,'23bb97fe-6b77-407f-ab0d-75982b398939','2026-11-24 09:30:23.346185','2026-11-24 09:30:23.346185'),(242,10,'customer-orders',11,'PLAN_APPROVED','{\"status\": \"RECEIVED\"}','{\"status\": \"APPROVED\", \"production_plan_id\": \"7\"}','51dba2b0-49f9-41bc-a16f-cb48a6f22c9a','2026-11-24 09:30:37.626898','2026-11-24 09:30:37.626898'),(243,10,'production-plans',7,'REVIEW','{\"status\": \"DRAFT\"}','{\"reason\": null, \"decision\": \"APPROVE\", \"confirm_plan_overage\": false}','51dba2b0-49f9-41bc-a16f-cb48a6f22c9a','2026-11-24 09:30:37.629558','2026-11-24 09:30:37.629558'),(244,9,'users',9,'LOGIN',NULL,NULL,'60b5768d-8dae-4f76-994e-bc9b2afb7cac','2026-11-24 09:31:09.757567','2026-11-24 09:31:09.757567'),(245,9,'production-reports',4,'CREATE',NULL,'{\"code\": \"BCSX-KHACHHANG-03\", \"production_plan_id\": \"7\"}','7fa8403a-83ae-4945-b76a-73ddec9aaf15','2026-11-24 09:31:19.733850','2026-11-24 09:31:19.733850'),(246,3,'users',3,'LOGIN',NULL,NULL,'58811354-ca5a-4d6a-a0c7-89db78266d1a','2026-11-24 09:31:26.630600','2026-11-24 09:31:26.630600'),(247,9,'users',9,'LOGIN',NULL,NULL,'3b48d2db-cabf-4f2c-a410-1dc398ffb89f','2026-11-24 09:32:22.519895','2026-11-24 09:32:22.519895'),(248,9,'production-reports',4,'SUBMIT','{\"status\": \"DRAFT\"}','{\"status\": \"SUBMITTED\"}','d3511217-07e2-496c-8fcd-94f40c20a3f2','2026-11-24 09:32:49.032255','2026-11-24 09:32:49.032255'),(249,3,'users',3,'LOGIN',NULL,NULL,'c9f7b3bc-8dc8-405d-8330-1f8dde7910f0','2026-11-24 09:32:53.296566','2026-11-24 09:32:53.296566'),(250,5,'users',5,'LOGIN',NULL,NULL,'11c6bc79-b9b2-474e-93d9-7551739da9ad','2026-11-24 09:33:56.084839','2026-11-24 09:33:56.084839'),(251,6,'users',6,'LOGIN',NULL,NULL,'5d6b53fa-c52f-4678-a6ea-38dbc45c02e2','2026-11-24 09:38:07.175706','2026-11-24 09:38:07.175706'),(252,5,'users',5,'LOGIN',NULL,NULL,'70253841-51e3-40c7-ba6d-4fa6b6deea78','2026-11-24 09:38:36.179683','2026-11-24 09:38:36.179683');
/*!40000 ALTER TABLE `NhatKyHeThong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhanBoXuLy`
--

DROP TABLE IF EXISTS `PhanBoXuLy`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhanBoXuLy` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDeXuatXuLy` bigint unsigned NOT NULL,
  `MaViTriKho` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_PhanBoXuLy_1` (`MaDeXuatXuLy`,`MaViTriKho`),
  KEY `KhoaNgoai_PhanBoXuLy_MaViTriKho` (`MaViTriKho`),
  CONSTRAINT `KhoaNgoai_PhanBoXuLy_MaDeXuatXuLy` FOREIGN KEY (`MaDeXuatXuLy`) REFERENCES `BanDeXuatXuLyNgoaiLe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanBoXuLy_MaViTriKho` FOREIGN KEY (`MaViTriKho`) REFERENCES `ViTriKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `PhanBoXuLy_chk_1` CHECK ((`SoLuong` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhanBoXuLy`
--

LOCK TABLES `PhanBoXuLy` WRITE;
/*!40000 ALTER TABLE `PhanBoXuLy` DISABLE KEYS */;
/*!40000 ALTER TABLE `PhanBoXuLy` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhanCongCongViec`
--

DROP TABLE IF EXISTS `PhanCongCongViec`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhanCongCongViec` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaCongViec` bigint unsigned NOT NULL,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_PhanCongCongViec_1` (`MaCongViec`,`MaNguoiDung`),
  KEY `KhoaNgoai_PhanCongCongViec_MaNguoiDung` (`MaNguoiDung`),
  CONSTRAINT `KhoaNgoai_PhanCongCongViec_MaCongViec` FOREIGN KEY (`MaCongViec`) REFERENCES `CongViec` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongCongViec_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhanCongCongViec`
--

LOCK TABLES `PhanCongCongViec` WRITE;
/*!40000 ALTER TABLE `PhanCongCongViec` DISABLE KEYS */;
INSERT INTO `PhanCongCongViec` VALUES (10,8,7,'2026-11-04 07:10:24.279382','2026-11-04 07:10:24.279382'),(11,9,12,'2026-11-04 07:12:40.147312','2026-11-04 07:12:40.147312'),(12,10,6,'2026-11-04 07:12:40.149901','2026-11-04 07:12:40.149901'),(13,11,12,'2026-11-04 07:12:45.536852','2026-11-04 07:12:45.536852'),(14,12,6,'2026-11-04 07:12:45.538320','2026-11-04 07:12:45.538320'),(15,13,6,'2026-11-04 07:19:56.314766','2026-11-04 07:19:56.314766'),(16,14,7,'2026-11-04 08:26:23.028732','2026-11-04 08:26:23.028732'),(17,15,6,'2026-11-04 08:53:38.161799','2026-11-04 08:53:38.161799'),(18,16,6,'2026-11-04 08:54:31.590644','2026-11-04 08:54:31.590644'),(19,17,12,'2026-11-04 08:54:50.341868','2026-11-04 08:54:50.341868'),(20,18,6,'2026-11-04 08:54:50.343836','2026-11-04 08:54:50.343836');
/*!40000 ALTER TABLE `PhanCongCongViec` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhanCongKetLuanKiemKe`
--

DROP TABLE IF EXISTS `PhanCongKetLuanKiemKe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhanCongKetLuanKiemKe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaPhieuKiemKe` bigint unsigned NOT NULL,
  `MaNguoiDung` bigint unsigned NOT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `UQ_KetLuan_PhanCong` (`MaPhieuKiemKe`,`MaNguoiDung`),
  KEY `FK_KetLuan_PhanCong_Nguoi` (`MaNguoiDung`),
  CONSTRAINT `FK_KetLuan_PhanCong_Nguoi` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`),
  CONSTRAINT `FK_KetLuan_PhanCong_Phieu` FOREIGN KEY (`MaPhieuKiemKe`) REFERENCES `PhieuKiemKe` (`MaBanGhi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhanCongKetLuanKiemKe`
--

LOCK TABLES `PhanCongKetLuanKiemKe` WRITE;
/*!40000 ALTER TABLE `PhanCongKetLuanKiemKe` DISABLE KEYS */;
/*!40000 ALTER TABLE `PhanCongKetLuanKiemKe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhanCongKho`
--

DROP TABLE IF EXISTS `PhanCongKho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhanCongKho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaYeuCauKho` bigint unsigned NOT NULL,
  `MaCongViec` bigint unsigned NOT NULL,
  `MaChiTietYeuCauKho` bigint unsigned NOT NULL,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `MaViTriKho` bigint unsigned NOT NULL,
  `NhomChatLuong` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `SoLuongDaGhi` decimal(18,3) NOT NULL DEFAULT '0.000',
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  KEY `ChiMuc_PhanCongKho_YeuCau` (`MaYeuCauKho`,`MaChiTietYeuCauKho`),
  KEY `ChiMuc_PhanCongKho_Ton` (`MaChiTietLo`,`MaViTriKho`,`NhomChatLuong`),
  KEY `KhoaNgoai_PhanCongKho_CongViec` (`MaCongViec`),
  KEY `KhoaNgoai_PhanCongKho_Dong` (`MaChiTietYeuCauKho`),
  KEY `KhoaNgoai_PhanCongKho_Nguoi` (`MaNguoiDung`),
  KEY `KhoaNgoai_PhanCongKho_ViTri` (`MaViTriKho`),
  CONSTRAINT `KhoaNgoai_PhanCongKho_CongViec` FOREIGN KEY (`MaCongViec`) REFERENCES `CongViec` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongKho_Dong` FOREIGN KEY (`MaChiTietYeuCauKho`) REFERENCES `ChiTietPhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongKho_Lo` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongKho_Nguoi` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongKho_ViTri` FOREIGN KEY (`MaViTriKho`) REFERENCES `ViTriKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongKho_YeuCauKho` FOREIGN KEY (`MaYeuCauKho`) REFERENCES `PhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `PhanCongKho_chk_1` CHECK ((`NhomChatLuong` = _utf8mb4'AVAILABLE')),
  CONSTRAINT `PhanCongKho_chk_2` CHECK (((`SoLuong` > 0) and (`SoLuongDaGhi` >= 0) and (`SoLuongDaGhi` <= `SoLuong`)))
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhanCongKho`
--

LOCK TABLES `PhanCongKho` WRITE;
/*!40000 ALTER TABLE `PhanCongKho` DISABLE KEYS */;
INSERT INTO `PhanCongKho` VALUES (19,93,9,118,12,65,11,'AVAILABLE',15.000,0.000,'2026-11-04 07:12:40.148464','2026-11-04 07:12:40.148464'),(20,93,10,119,6,73,73,'AVAILABLE',5.000,0.000,'2026-11-04 07:12:40.150413','2026-11-04 07:12:40.150413'),(21,93,10,120,6,69,17,'AVAILABLE',10.000,0.000,'2026-11-04 07:12:40.150662','2026-11-04 07:12:40.150662'),(22,93,10,121,6,88,53,'AVAILABLE',12.000,0.000,'2026-11-04 07:12:40.150885','2026-11-04 07:12:40.150885'),(23,93,10,122,6,83,23,'AVAILABLE',2.000,0.000,'2026-11-04 07:12:40.151060','2026-11-04 07:12:40.151060'),(24,93,10,123,6,85,26,'AVAILABLE',3.000,0.000,'2026-11-04 07:12:40.151275','2026-11-04 07:12:40.151275'),(25,93,10,124,6,90,53,'AVAILABLE',10.000,0.000,'2026-11-04 07:12:40.151503','2026-11-04 07:12:40.151503'),(26,93,11,118,12,65,11,'AVAILABLE',20.000,0.000,'2026-11-04 07:12:45.537344','2026-11-04 07:12:45.537344'),(27,93,12,119,6,73,73,'AVAILABLE',5.000,0.000,'2026-11-04 07:12:45.538644','2026-11-04 07:12:45.538644'),(28,93,12,120,6,69,17,'AVAILABLE',10.000,0.000,'2026-11-04 07:12:45.538849','2026-11-04 07:12:45.538849'),(29,93,12,121,6,88,53,'AVAILABLE',12.000,0.000,'2026-11-04 07:12:45.539018','2026-11-04 07:12:45.539018'),(30,93,12,122,6,83,23,'AVAILABLE',2.000,0.000,'2026-11-04 07:12:45.539164','2026-11-04 07:12:45.539164'),(31,93,12,123,6,85,26,'AVAILABLE',3.000,0.000,'2026-11-04 07:12:45.539298','2026-11-04 07:12:45.539298'),(32,93,12,124,6,90,53,'AVAILABLE',10.000,0.000,'2026-11-04 07:12:45.539492','2026-11-04 07:12:45.539492'),(33,92,13,106,6,92,73,'AVAILABLE',6.000,0.000,'2026-11-04 07:19:56.315906','2026-11-04 07:19:56.315906'),(34,92,13,107,6,96,53,'AVAILABLE',98.000,0.000,'2026-11-04 07:19:56.316439','2026-11-04 07:19:56.316439'),(35,92,13,108,6,94,97,'AVAILABLE',14.500,0.000,'2026-11-04 07:19:56.316686','2026-11-04 07:19:56.316686'),(36,92,13,109,6,93,107,'AVAILABLE',52.000,0.000,'2026-11-04 07:19:56.317000','2026-11-04 07:19:56.317000'),(37,92,13,110,6,95,53,'AVAILABLE',100.000,0.000,'2026-11-04 07:19:56.317144','2026-11-04 07:19:56.317144'),(38,94,15,127,6,97,73,'AVAILABLE',0.715,0.000,'2026-11-04 08:53:38.163346','2026-11-04 08:53:38.163346'),(39,94,15,128,6,98,53,'AVAILABLE',22.000,0.000,'2026-11-04 08:53:38.164071','2026-11-04 08:53:38.164071'),(40,95,16,129,6,66,11,'AVAILABLE',2.420,0.000,'2026-11-04 08:54:31.591417','2026-11-04 08:54:31.591417'),(41,95,16,130,6,70,17,'AVAILABLE',0.715,0.000,'2026-11-04 08:54:31.591838','2026-11-04 08:54:31.591838'),(42,95,16,131,6,78,17,'AVAILABLE',5.500,0.000,'2026-11-04 08:54:31.592023','2026-11-04 08:54:31.592023'),(43,95,17,129,12,66,11,'AVAILABLE',2.400,0.000,'2026-11-04 08:54:50.342563','2026-11-04 08:54:50.342563'),(44,95,18,130,6,70,17,'AVAILABLE',0.715,0.000,'2026-11-04 08:54:50.344379','2026-11-04 08:54:50.344379'),(45,95,18,131,6,78,17,'AVAILABLE',5.500,0.000,'2026-11-04 08:54:50.344596','2026-11-04 08:54:50.344596');
/*!40000 ALTER TABLE `PhanCongKho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhanCongKiemKe`
--

DROP TABLE IF EXISTS `PhanCongKiemKe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhanCongKiemKe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKhoKiemKe` bigint unsigned NOT NULL,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_PhanCongKiemKe_1` (`MaKhoKiemKe`,`MaNguoiDung`),
  KEY `KhoaNgoai_PhanCongKiemKe_MaNguoiDung` (`MaNguoiDung`),
  CONSTRAINT `KhoaNgoai_PhanCongKiemKe_MaKhoKiemKe` FOREIGN KEY (`MaKhoKiemKe`) REFERENCES `PhieuKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongKiemKe_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhanCongKiemKe`
--

LOCK TABLES `PhanCongKiemKe` WRITE;
/*!40000 ALTER TABLE `PhanCongKiemKe` DISABLE KEYS */;
/*!40000 ALTER TABLE `PhanCongKiemKe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhanCongLichKiemTra`
--

DROP TABLE IF EXISTS `PhanCongLichKiemTra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhanCongLichKiemTra` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaLichKiemTra` bigint unsigned NOT NULL,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_PhanCongLichKiemTra` (`MaLichKiemTra`,`MaNguoiDung`),
  KEY `KhoaNgoai_PhanCongLichKiemTra_NguoiDung` (`MaNguoiDung`),
  CONSTRAINT `KhoaNgoai_PhanCongLichKiemTra_DotKiemKe` FOREIGN KEY (`MaLichKiemTra`) REFERENCES `DotKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhanCongLichKiemTra_NguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhanCongLichKiemTra`
--

LOCK TABLES `PhanCongLichKiemTra` WRITE;
/*!40000 ALTER TABLE `PhanCongLichKiemTra` DISABLE KEYS */;
INSERT INTO `PhanCongLichKiemTra` VALUES (6,4,7,'2026-11-04 07:10:24.273018','2026-11-04 07:10:24.273018'),(7,5,7,'2026-11-04 08:26:22.985226','2026-11-04 08:26:22.985226');
/*!40000 ALTER TABLE `PhanCongLichKiemTra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhienDangNhap`
--

DROP TABLE IF EXISTS `PhienDangNhap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhienDangNhap` (
  `MaPhien` varchar(128) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `HetHanLuc` bigint unsigned NOT NULL,
  `DuLieu` json NOT NULL,
  PRIMARY KEY (`MaPhien`),
  KEY `ChiMuc_PhienDangNhap_HetHanLuc` (`HetHanLuc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhienDangNhap`
--

LOCK TABLES `PhienDangNhap` WRITE;
/*!40000 ALTER TABLE `PhienDangNhap` DISABLE KEYS */;
INSERT INTO `PhienDangNhap` VALUES ('SXGM9CYBHCX_eMuesPUbOZ6w_N7kUAj8',1795515498780,'{\"born\": 1795513116182, \"csrf\": \"666d73eaf93de95e2edf71b59876ddcc06e36fc0e9f09274\", \"cookie\": {\"path\": \"/\", \"secure\": false, \"expires\": \"2026-11-24T10:08:36.183Z\", \"httpOnly\": true, \"sameSite\": \"lax\", \"originalMaxAge\": 1800000}, \"user_id\": \"5\", \"session_version\": 1}');
/*!40000 ALTER TABLE `PhienDangNhap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhieuKho`
--

DROP TABLE IF EXISTS `PhieuKho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhieuKho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Kieu` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaYeuCauKho` bigint unsigned DEFAULT NULL,
  `MaKho` bigint unsigned NOT NULL,
  `MaNguoiGhiSo` bigint unsigned NOT NULL,
  `NgayGhiSo` datetime(6) NOT NULL,
  `TrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `KhoaChongLap` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaCongViec` bigint unsigned DEFAULT NULL,
  `MaLoTraVe` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_PhieuKho_1` (`Ma`),
  UNIQUE KEY `DuyNhat_PhieuKho_2` (`KhoaChongLap`),
  UNIQUE KEY `UQ_PhieuKho_LoTraVe` (`MaLoTraVe`),
  KEY `ChiMuc_PhieuKho_1` (`MaKho`,`Kieu`,`NgayGhiSo`),
  KEY `KhoaNgoai_PhieuKho_CongViec` (`MaCongViec`),
  KEY `KhoaNgoai_PhieuKho_MaNguoiGhiSo` (`MaNguoiGhiSo`),
  KEY `KhoaNgoai_PhieuKho_MaYeuCauKho` (`MaYeuCauKho`),
  CONSTRAINT `FK_PhieuKho_LoTraVe` FOREIGN KEY (`MaLoTraVe`) REFERENCES `LoHang` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_PhieuKho_CongViec` FOREIGN KEY (`MaCongViec`) REFERENCES `CongViec` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhieuKho_MaKho` FOREIGN KEY (`MaKho`) REFERENCES `Kho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhieuKho_MaNguoiGhiSo` FOREIGN KEY (`MaNguoiGhiSo`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_PhieuKho_MaYeuCauKho` FOREIGN KEY (`MaYeuCauKho`) REFERENCES `PhieuYeuCauNhapXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `PhieuKho_chk_1` CHECK ((((`MaYeuCauKho` is not null) + (`MaLoTraVe` is not null)) = 1)),
  CONSTRAINT `PhieuKho_chk_2` CHECK ((`Kieu` in (_utf8mb4'IN',_utf8mb4'OUT'))),
  CONSTRAINT `PhieuKho_chk_3` CHECK ((`TrangThai` = _utf8mb4'POSTED'))
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhieuKho`
--

LOCK TABLES `PhieuKho` WRITE;
/*!40000 ALTER TABLE `PhieuKho` DISABLE KEYS */;
INSERT INTO `PhieuKho` VALUES (61,'DEMO-Q-BOT-SOM','IN',65,1,6,'2026-10-23 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-SOM','2026-11-04 07:08:04.181684','2026-11-04 07:08:04.181684',NULL,NULL),(62,'DEMO-Q-BOT-CUNG-HAN-1','IN',66,1,6,'2026-10-25 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-CUNG-HAN-1','2026-11-04 07:08:04.184517','2026-11-04 07:08:04.184517',NULL,NULL),(63,'DEMO-Q-BOT-CUNG-HAN-2','IN',67,1,6,'2026-10-30 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-CUNG-HAN-2','2026-11-04 07:08:04.186315','2026-11-04 07:08:04.186315',NULL,NULL),(64,'DEMO-Q-BOT-HAN-XA','IN',68,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-HAN-XA','2026-11-04 07:08:04.188085','2026-11-04 07:08:04.188085',NULL,NULL),(65,'DEMO-Q-BO-SOM','IN',69,1,6,'2026-10-27 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BO-SOM','2026-11-04 07:08:04.189658','2026-11-04 07:08:04.189658',NULL,NULL),(66,'DEMO-Q-BO-HAN-XA','IN',70,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BO-HAN-XA','2026-11-04 07:08:04.191230','2026-11-04 07:08:04.191230',NULL,NULL),(67,'DEMO-Q-BOT-BAP','IN',71,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-BAP','2026-11-04 07:08:04.192851','2026-11-04 07:08:04.192851',NULL,NULL),(68,'DEMO-Q-BOT-CACAO','IN',72,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-CACAO','2026-11-04 07:08:04.194230','2026-11-04 07:08:04.194230',NULL,NULL),(69,'DEMO-Q-DUONG-CAT','IN',73,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-DUONG-CAT','2026-11-04 07:08:04.195930','2026-11-04 07:08:04.195930',NULL,NULL),(70,'DEMO-Q-DUONG-BOT','IN',74,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-DUONG-BOT','2026-11-04 07:08:04.197485','2026-11-04 07:08:04.197485',NULL,NULL),(71,'DEMO-Q-MUOI','IN',75,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-MUOI','2026-11-04 07:08:04.199111','2026-11-04 07:08:04.199111',NULL,NULL),(72,'DEMO-Q-SUA-TUOI','IN',76,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-SUA-TUOI','2026-11-04 07:08:04.200706','2026-11-04 07:08:04.200706',NULL,NULL),(73,'DEMO-Q-SUA-DAC','IN',77,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-SUA-DAC','2026-11-04 07:08:04.202349','2026-11-04 07:08:04.202349',NULL,NULL),(74,'DEMO-Q-TRUNG','IN',78,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-TRUNG','2026-11-04 07:08:04.203694','2026-11-04 07:08:04.203694',NULL,NULL),(75,'DEMO-Q-MEN-NO','IN',79,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-MEN-NO','2026-11-04 07:08:04.205281','2026-11-04 07:08:04.205281',NULL,NULL),(76,'DEMO-Q-BOT-NO','IN',80,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-BOT-NO','2026-11-04 07:08:04.206953','2026-11-04 07:08:04.206953',NULL,NULL),(77,'DEMO-Q-NHAN-DAU-DO','IN',81,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-NHAN-DAU-DO','2026-11-04 07:08:04.208263','2026-11-04 07:08:04.208263',NULL,NULL),(78,'DEMO-Q-NHAN-DAU-XANH','IN',82,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-NHAN-DAU-XANH','2026-11-04 07:08:04.209754','2026-11-04 07:08:04.209754',NULL,NULL),(79,'DEMO-Q-NHAN-CHOCOLATE','IN',83,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-NHAN-CHOCOLATE','2026-11-04 07:08:04.211120','2026-11-04 07:08:04.211120',NULL,NULL),(80,'DEMO-Q-NHAN-MUT-DAU','IN',84,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-NHAN-MUT-DAU','2026-11-04 07:08:04.212313','2026-11-04 07:08:04.212313',NULL,NULL),(81,'DEMO-Q-KEM-WHIPPING','IN',85,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-KEM-WHIPPING','2026-11-04 07:08:04.213870','2026-11-04 07:08:04.213870',NULL,NULL),(82,'DEMO-Q-HANH-NHAN','IN',86,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-HANH-NHAN','2026-11-04 07:08:04.215408','2026-11-04 07:08:04.215408',NULL,NULL),(83,'DEMO-Q-COM-MAU','IN',87,1,6,'2026-11-03 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-COM-MAU','2026-11-04 07:08:04.216663','2026-11-04 07:08:04.216663',NULL,NULL),(84,'DEMO-Q-HOP-BANH','IN',88,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-HOP-BANH','2026-11-04 07:08:04.217920','2026-11-04 07:08:04.217920',NULL,NULL),(85,'DEMO-Q-TUI-BANH','IN',89,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-TUI-BANH','2026-11-04 07:08:04.219558','2026-11-04 07:08:04.219558',NULL,NULL),(86,'DEMO-Q-DE-BANH','IN',90,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-DE-BANH','2026-11-04 07:08:04.221051','2026-11-04 07:08:04.221051',NULL,NULL),(87,'DEMO-Q-TEM-NHAN','IN',91,1,6,'2026-11-02 02:00:00.000000','POSTED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.','DEMO-Q-TEM-NHAN','2026-11-04 07:08:04.222245','2026-11-04 07:08:04.222245',NULL,NULL);
/*!40000 ALTER TABLE `PhieuKho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhieuKiemKe`
--

DROP TABLE IF EXISTS `PhieuKiemKe`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhieuKiemKe` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDotKiemKe` bigint unsigned NOT NULL,
  `MaKho` bigint unsigned NOT NULL,
  `TrangThai` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayChotSo` datetime(6) DEFAULT NULL,
  `NgayHoanTat` datetime(6) DEFAULT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `NhanXet` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `TrangThaiBienBan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'DRAFT',
  `NgayGui` datetime(6) DEFAULT NULL,
  `MaNguoiTao` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_KhoKiemKe_1` (`MaDotKiemKe`,`MaKho`),
  KEY `KhoaNgoai_KhoKiemKe_MaKho` (`MaKho`),
  CONSTRAINT `KhoaNgoai_KhoKiemKe_MaDotKiemKe` FOREIGN KEY (`MaDotKiemKe`) REFERENCES `DotKiemKe` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_KhoKiemKe_MaKho` FOREIGN KEY (`MaKho`) REFERENCES `Kho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `PhieuKiemKe_chk_1` CHECK ((`TrangThai` in (_utf8mb4'PLANNED',_utf8mb4'COUNTING',_utf8mb4'COMPLETED',_utf8mb4'CLOSED')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhieuKiemKe`
--

LOCK TABLES `PhieuKiemKe` WRITE;
/*!40000 ALTER TABLE `PhieuKiemKe` DISABLE KEYS */;
/*!40000 ALTER TABLE `PhieuKiemKe` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `PhieuYeuCauNhapXuat`
--

DROP TABLE IF EXISTS `PhieuYeuCauNhapXuat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `PhieuYeuCauNhapXuat` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Kieu` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `PhuongThuc` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaDonMuaHang` bigint unsigned DEFAULT NULL,
  `MaKeHoachKinhDoanh` bigint unsigned DEFAULT NULL,
  `MaKeHoachSanXuat` bigint unsigned DEFAULT NULL,
  `MaXuong` bigint unsigned NOT NULL,
  `MaKho` bigint unsigned NOT NULL,
  `MaNguoiTao` bigint unsigned NOT NULL,
  `NgayYeuCau` date NOT NULL,
  `TrangThai` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `MaBaoCaoSanXuat` bigint unsigned DEFAULT NULL,
  `MaNguoiPhuTrach` bigint unsigned DEFAULT NULL,
  `LoaiNguonSanXuat` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'REPORT',
  `ThoiDiemThucHien` datetime(6) DEFAULT NULL,
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_YeuCauKho_1` (`Ma`),
  KEY `ChiMuc_YeuCauKho_1` (`MaKho`,`Kieu`,`TrangThai`),
  KEY `ChiMuc_YeuCauKho_2` (`MaNguoiTao`,`NgayTao`),
  KEY `KhoaNgoai_YeuCauKho_BaoCao` (`MaBaoCaoSanXuat`),
  KEY `KhoaNgoai_YeuCauKho_MaDonMuaHang` (`MaDonMuaHang`),
  KEY `KhoaNgoai_YeuCauKho_MaKeHoachKinhDoanh` (`MaKeHoachKinhDoanh`),
  KEY `KhoaNgoai_YeuCauKho_MaKeHoachSanXuat` (`MaKeHoachSanXuat`),
  KEY `KhoaNgoai_YeuCauKho_MaXuong` (`MaXuong`),
  KEY `KhoaNgoai_YeuCauKho_NguoiPhuTrach` (`MaNguoiPhuTrach`),
  CONSTRAINT `KhoaNgoai_YeuCauKho_BaoCao` FOREIGN KEY (`MaBaoCaoSanXuat`) REFERENCES `BanBaoCaoSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_MaDonMuaHang` FOREIGN KEY (`MaDonMuaHang`) REFERENCES `DonMuaHang` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_MaKeHoachKinhDoanh` FOREIGN KEY (`MaKeHoachKinhDoanh`) REFERENCES `KeHoachMuaBan` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_MaKeHoachSanXuat` FOREIGN KEY (`MaKeHoachSanXuat`) REFERENCES `KeHoachSanXuat` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_MaKho` FOREIGN KEY (`MaKho`) REFERENCES `Kho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_MaNguoiTao` FOREIGN KEY (`MaNguoiTao`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_MaXuong` FOREIGN KEY (`MaXuong`) REFERENCES `Xuong` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_YeuCauKho_NguoiPhuTrach` FOREIGN KEY (`MaNguoiPhuTrach`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `CK_NguonNhapThanhPham004` CHECK (((`LoaiNguonSanXuat` = _utf8mb4'REPORT') or ((`LoaiNguonSanXuat` = _utf8mb4'PLAN') and (`PhuongThuc` = _utf8mb4'PRODUCTION_ISSUE') and (`MaKeHoachSanXuat` is not null) and (`MaBaoCaoSanXuat` is null)) or ((`LoaiNguonSanXuat` = _utf8mb4'MANUAL') and (`PhuongThuc` = _utf8mb4'PRODUCTION_RECEIPT') and (`Kieu` = _utf8mb4'IN') and (`MaKeHoachSanXuat` is not null) and (`MaBaoCaoSanXuat` is null)))),
  CONSTRAINT `PhieuYeuCauNhapXuat_chk_2` CHECK ((((`PhuongThuc` = _utf8mb4'PURCHASE_RECEIPT') and (`Kieu` = _utf8mb4'IN') and (`MaDonMuaHang` is not null) and (`MaKeHoachKinhDoanh` is null) and (`MaKeHoachSanXuat` is null) and (`MaBaoCaoSanXuat` is null)) or ((`PhuongThuc` = _utf8mb4'SALE_ISSUE') and (`Kieu` = _utf8mb4'OUT') and (`MaDonMuaHang` is null) and (`MaKeHoachKinhDoanh` is not null) and (`MaKeHoachSanXuat` is null) and (`MaBaoCaoSanXuat` is null)) or ((`PhuongThuc` in (_utf8mb4'PRODUCTION_ISSUE',_utf8mb4'PRODUCTION_RECEIPT')) and (((`PhuongThuc` = _utf8mb4'PRODUCTION_ISSUE') and (`Kieu` = _utf8mb4'OUT')) or ((`PhuongThuc` = _utf8mb4'PRODUCTION_RECEIPT') and (`Kieu` = _utf8mb4'IN'))) and (`MaDonMuaHang` is null) and (`MaKeHoachKinhDoanh` is null) and (`MaKeHoachSanXuat` is not null)) or ((`PhuongThuc` = _utf8mb4'MATERIAL_PURCHASE') and (`Kieu` = _utf8mb4'PROCUREMENT') and (`MaDonMuaHang` is null) and (`MaKeHoachKinhDoanh` is null) and (`MaKeHoachSanXuat` is null) and (`MaBaoCaoSanXuat` is not null)))),
  CONSTRAINT `PhieuYeuCauNhapXuat_chk_3` CHECK ((`TrangThai` in (_utf8mb4'PENDING',_utf8mb4'PARTIALLY_FULFILLED',_utf8mb4'FULFILLED',_utf8mb4'CANCELLED')))
) ENGINE=InnoDB AUTO_INCREMENT=96 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `PhieuYeuCauNhapXuat`
--

LOCK TABLES `PhieuYeuCauNhapXuat` WRITE;
/*!40000 ALTER TABLE `PhieuYeuCauNhapXuat` DISABLE KEYS */;
INSERT INTO `PhieuYeuCauNhapXuat` VALUES (65,'DEMO-Q-BOT-SOM','IN','PURCHASE_RECEIPT',64,NULL,NULL,1,1,9,'2026-10-23','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.181160','2026-11-04 07:08:04.181160',NULL,5,'REPORT',NULL),(66,'DEMO-Q-BOT-CUNG-HAN-1','IN','PURCHASE_RECEIPT',65,NULL,NULL,1,1,9,'2026-10-25','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.184317','2026-11-04 07:08:04.184317',NULL,5,'REPORT',NULL),(67,'DEMO-Q-BOT-CUNG-HAN-2','IN','PURCHASE_RECEIPT',66,NULL,NULL,1,1,9,'2026-10-30','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.186130','2026-11-04 07:08:04.186130',NULL,5,'REPORT',NULL),(68,'DEMO-Q-BOT-HAN-XA','IN','PURCHASE_RECEIPT',67,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.187914','2026-11-04 07:08:04.187914',NULL,5,'REPORT',NULL),(69,'DEMO-Q-BO-SOM','IN','PURCHASE_RECEIPT',68,NULL,NULL,1,1,9,'2026-10-27','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.189517','2026-11-04 07:08:04.189517',NULL,5,'REPORT',NULL),(70,'DEMO-Q-BO-HAN-XA','IN','PURCHASE_RECEIPT',69,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.191085','2026-11-04 07:08:04.191085',NULL,5,'REPORT',NULL),(71,'DEMO-Q-BOT-BAP','IN','PURCHASE_RECEIPT',70,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.192671','2026-11-04 07:08:04.192671',NULL,5,'REPORT',NULL),(72,'DEMO-Q-BOT-CACAO','IN','PURCHASE_RECEIPT',71,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.194101','2026-11-04 07:08:04.194101',NULL,5,'REPORT',NULL),(73,'DEMO-Q-DUONG-CAT','IN','PURCHASE_RECEIPT',72,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.195764','2026-11-04 07:08:04.195764',NULL,5,'REPORT',NULL),(74,'DEMO-Q-DUONG-BOT','IN','PURCHASE_RECEIPT',73,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.197326','2026-11-04 07:08:04.197326',NULL,5,'REPORT',NULL),(75,'DEMO-Q-MUOI','IN','PURCHASE_RECEIPT',74,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.198973','2026-11-04 07:08:04.198973',NULL,5,'REPORT',NULL),(76,'DEMO-Q-SUA-TUOI','IN','PURCHASE_RECEIPT',75,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.200507','2026-11-04 07:08:04.200507',NULL,5,'REPORT',NULL),(77,'DEMO-Q-SUA-DAC','IN','PURCHASE_RECEIPT',76,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.202167','2026-11-04 07:08:04.202167',NULL,5,'REPORT',NULL),(78,'DEMO-Q-TRUNG','IN','PURCHASE_RECEIPT',77,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.203535','2026-11-04 07:08:04.203535',NULL,5,'REPORT',NULL),(79,'DEMO-Q-MEN-NO','IN','PURCHASE_RECEIPT',78,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.205082','2026-11-04 07:08:04.205082',NULL,5,'REPORT',NULL),(80,'DEMO-Q-BOT-NO','IN','PURCHASE_RECEIPT',79,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.206832','2026-11-04 07:08:04.206832',NULL,5,'REPORT',NULL),(81,'DEMO-Q-NHAN-DAU-DO','IN','PURCHASE_RECEIPT',80,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.208103','2026-11-04 07:08:04.208103',NULL,5,'REPORT',NULL),(82,'DEMO-Q-NHAN-DAU-XANH','IN','PURCHASE_RECEIPT',81,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.209639','2026-11-04 07:08:04.209639',NULL,5,'REPORT',NULL),(83,'DEMO-Q-NHAN-CHOCOLATE','IN','PURCHASE_RECEIPT',82,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.210995','2026-11-04 07:08:04.210995',NULL,5,'REPORT',NULL),(84,'DEMO-Q-NHAN-MUT-DAU','IN','PURCHASE_RECEIPT',83,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.212175','2026-11-04 07:08:04.212175',NULL,5,'REPORT',NULL),(85,'DEMO-Q-KEM-WHIPPING','IN','PURCHASE_RECEIPT',84,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.213692','2026-11-04 07:08:04.213692',NULL,5,'REPORT',NULL),(86,'DEMO-Q-HANH-NHAN','IN','PURCHASE_RECEIPT',85,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.215294','2026-11-04 07:08:04.215294',NULL,5,'REPORT',NULL),(87,'DEMO-Q-COM-MAU','IN','PURCHASE_RECEIPT',86,NULL,NULL,1,1,9,'2026-11-03','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.216527','2026-11-04 07:08:04.216527',NULL,5,'REPORT',NULL),(88,'DEMO-Q-HOP-BANH','IN','PURCHASE_RECEIPT',87,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.217806','2026-11-04 07:08:04.217806',NULL,5,'REPORT',NULL),(89,'DEMO-Q-TUI-BANH','IN','PURCHASE_RECEIPT',88,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.219442','2026-11-04 07:08:04.219442',NULL,5,'REPORT',NULL),(90,'DEMO-Q-DE-BANH','IN','PURCHASE_RECEIPT',89,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.220934','2026-11-04 07:08:04.220934',NULL,5,'REPORT',NULL),(91,'DEMO-Q-TEM-NHAN','IN','PURCHASE_RECEIPT',90,NULL,NULL,1,1,9,'2026-11-02','FULFILLED','Dữ liệu mẫu queue: tồn đầu kỳ đã kiểm tra và nhập kho; không tự bổ sung khi đã xuất.',1,'2026-11-04 07:08:04.222120','2026-11-04 07:08:04.222120',NULL,5,'REPORT',NULL),(92,'YC-NHAP-NVL-AHTOR-001','IN','PURCHASE_RECEIPT',91,NULL,NULL,1,1,9,'2026-11-05','PENDING',NULL,2,'2026-11-04 07:11:24.946212','2026-11-04 07:19:56.317377',NULL,5,'REPORT','2026-11-05 07:11:00.000000'),(93,'YC-XUAT-NVL-AHTOR-001','OUT','PRODUCTION_ISSUE',NULL,NULL,4,1,1,9,'2026-11-05','PENDING',NULL,4,'2026-11-04 07:12:00.019511','2026-11-04 07:12:45.539687',NULL,5,'PLAN','2026-11-05 07:11:00.000000'),(94,'YC-NHAP-NVL-AHTOR-002','IN','PURCHASE_RECEIPT',92,NULL,NULL,1,1,9,'2026-11-05','PENDING',NULL,3,'2026-11-04 08:27:15.611274','2026-11-04 08:53:38.164383',NULL,5,'REPORT','2026-11-05 08:27:00.000000'),(95,'YC-XUAT-NVL-AHTOR-002','OUT','PRODUCTION_ISSUE',NULL,NULL,5,1,1,9,'2026-11-05','PENDING',NULL,3,'2026-11-04 08:27:49.238789','2026-11-04 08:54:50.344752',NULL,5,'PLAN','2026-11-05 08:27:00.000000');
/*!40000 ALTER TABLE `PhieuYeuCauNhapXuat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `TaiKiemChatLuong`
--

DROP TABLE IF EXISTS `TaiKiemChatLuong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `TaiKiemChatLuong` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaDeXuatXuLy` bigint unsigned NOT NULL,
  `PhienBanDeXuat` int NOT NULL,
  `MaNguoiKiemTra` bigint unsigned NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `KetLuan` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `GhiChu` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `UQ_TaiKiem_PhienBan` (`MaDeXuatXuLy`,`PhienBanDeXuat`),
  KEY `FK_TaiKiem_Nguoi` (`MaNguoiKiemTra`),
  CONSTRAINT `FK_TaiKiem_DeXuat` FOREIGN KEY (`MaDeXuatXuLy`) REFERENCES `BanDeXuatXuLyNgoaiLe` (`MaBanGhi`),
  CONSTRAINT `FK_TaiKiem_Nguoi` FOREIGN KEY (`MaNguoiKiemTra`) REFERENCES `NguoiDung` (`MaBanGhi`),
  CONSTRAINT `TaiKiemChatLuong_chk_1` CHECK ((`KetLuan` in (_utf8mb4'PASSED',_utf8mb4'FAILED'))),
  CONSTRAINT `TaiKiemChatLuong_chk_2` CHECK ((`SoLuong` > 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `TaiKiemChatLuong`
--

LOCK TABLES `TaiKiemChatLuong` WRITE;
/*!40000 ALTER TABLE `TaiKiemChatLuong` DISABLE KEYS */;
/*!40000 ALTER TABLE `TaiKiemChatLuong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ThanhPham`
--

DROP TABLE IF EXISTS `ThanhPham`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ThanhPham` (
  `MaMatHang` bigint unsigned NOT NULL,
  `HanSuDungMacDinhNgay` int unsigned DEFAULT NULL,
  PRIMARY KEY (`MaMatHang`),
  CONSTRAINT `FK_ThanhPham_MatHang` FOREIGN KEY (`MaMatHang`) REFERENCES `MatHang` (`MaBanGhi`) ON DELETE CASCADE,
  CONSTRAINT `CK_ThanhPham_HanSuDung` CHECK (((`HanSuDungMacDinhNgay` is null) or (`HanSuDungMacDinhNgay` > 0)))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ThanhPham`
--

LOCK TABLES `ThanhPham` WRITE;
/*!40000 ALTER TABLE `ThanhPham` DISABLE KEYS */;
INSERT INTO `ThanhPham` VALUES (2,NULL),(9,NULL),(10,NULL),(11,NULL),(12,NULL),(37,NULL),(38,NULL),(40,NULL),(43,NULL),(44,NULL),(46,NULL);
/*!40000 ALTER TABLE `ThanhPham` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `ThanhPhamKeHoachTuongThich`
--

DROP TABLE IF EXISTS `ThanhPhamKeHoachTuongThich`;
/*!50001 DROP VIEW IF EXISTS `ThanhPhamKeHoachTuongThich`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `ThanhPhamKeHoachTuongThich` AS SELECT 
 1 AS `MaBanGhi`,
 1 AS `MaKeHoachSanXuat`,
 1 AS `MaMatHang`,
 1 AS `SoLuong`,
 1 AS `NgayTao`,
 1 AS `NgayCapNhat`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `ThongBao`
--

DROP TABLE IF EXISTS `ThongBao`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ThongBao` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `TieuDeThongBao` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NoiDung` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `LoaiTaiNguyen` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaTaiNguyen` bigint unsigned NOT NULL,
  `NgayDoc` datetime(6) DEFAULT NULL,
  `KhoaThongBao` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ThongBao_1` (`MaNguoiDung`,`KhoaThongBao`),
  KEY `ChiMuc_ThongBao_1` (`MaNguoiDung`,`NgayDoc`,`NgayTao`),
  CONSTRAINT `KhoaNgoai_ThongBao_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=117 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ThongBao`
--

LOCK TABLES `ThongBao` WRITE;
/*!40000 ALTER TABLE `ThongBao` DISABLE KEYS */;
INSERT INTO `ThongBao` VALUES (64,3,'Đơn hàng mới DH-KHACHHANG-01','Đơn hàng mới DH-KHACHHANG-01','customer-orders',7,'2026-11-04 07:08:25.972660','order-7-created','2026-11-04 07:08:17.785427','2026-11-04 07:08:25.972660'),(65,10,'KHSX KHSX-KHACHHANG-01 chờ phê duyệt','Xem đơn hàng và xưởng của kế hoạch KHSX-KHACHHANG-01 để phê duyệt tại UC-31.','production-plans',4,NULL,'plan-4-pending-review','2026-11-04 07:08:43.046916','2026-11-04 07:08:43.046916'),(66,2,'Đơn hàng DH-KHACHHANG-01: đã phê duyệt','Kế hoạch sản xuất KHSX-KHACHHANG-01 đã được duyệt.','customer-orders',7,'2026-11-04 07:19:29.455104','order-7-review-APPROVED','2026-11-04 07:08:51.407082','2026-11-04 07:19:29.455104'),(67,9,'KHSX KHSX-KHACHHANG-01 đã duyệt','Kiểm tra nguyên vật liệu cho KHSX KHSX-KHACHHANG-01.','production-plans',4,'2026-11-04 07:09:02.801691','plan-4-approved','2026-11-04 07:08:51.407349','2026-11-04 07:09:02.801691'),(68,3,'KHSX KHSX-KHACHHANG-01: đã duyệt','Kế hoạch đã được phê duyệt.','production-plans',4,'2026-11-04 07:09:18.642322','plan-4-review-1-APPROVE','2026-11-04 07:08:51.407583','2026-11-04 07:09:18.642322'),(69,10,'Báo cáo sản xuất BCSX-KHACHHANG-01 đã gửi','Báo cáo sản xuất BCSX-KHACHHANG-01 đã gửi','production-reports',2,NULL,'report-2-submitted','2026-11-04 07:09:12.550814','2026-11-04 07:09:12.550814'),(70,3,'Báo cáo sản xuất BCSX-KHACHHANG-01 đã gửi','Báo cáo sản xuất BCSX-KHACHHANG-01 đã gửi','production-reports',2,'2026-11-04 07:09:22.210039','report-2-submitted','2026-11-04 07:09:12.550814','2026-11-04 07:09:22.210039'),(72,10,'Kế hoạch KHMUA-NOIBO-28 chờ phê duyệt','Xem kế hoạch KHMUA-NOIBO-28 tại UC-32.','business-plans',91,NULL,'business-plan-91-pending-review','2026-11-04 07:09:29.435921','2026-11-04 07:09:29.435921'),(73,4,'Kế hoạch mua KHMUA-NOIBO-28 đã duyệt','Lập đơn mua nguyên vật liệu theo kế hoạch KHMUA-NOIBO-28.','business-plans',91,'2026-11-04 07:09:46.543367','buy-plan-91-approved','2026-11-04 07:09:39.081918','2026-11-04 07:09:46.543367'),(74,7,'Công việc mới: Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-28','Bạn được phân công thực hiện công việc.','tasks',8,NULL,'task-8-assigned','2026-11-04 07:10:24.279900','2026-11-04 07:10:24.279900'),(75,7,'Bạn được phân công lập biên bản chung','Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-28','tasks',8,NULL,'task-8-minute-author-created','2026-11-04 07:10:24.280110','2026-11-04 07:10:24.280110'),(76,5,'Kết quả thực kiểm DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-001','Đã có kết quả theo kế hoạch mua. Kiểm tra phần đạt để tạo lô, phần lỗi giữ riêng.','purchase-checks',4,NULL,'purchase-check-ready-4','2026-11-04 07:10:39.522478','2026-11-04 07:10:39.522478'),(77,7,'Lập biên bản DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-001','Đã đủ kết quả thực kiểm theo kế hoạch mua.','stocktake-minutes',4,NULL,'plan-minute-ready-4','2026-11-04 07:10:39.523254','2026-11-04 07:10:39.523254'),(78,10,'Biên bản kiểm kê mới: DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-001','ok\n','stocktake-minutes',4,NULL,'minute-4-submitted','2026-11-04 07:10:52.832034','2026-11-04 07:10:52.832034'),(79,5,'Yêu cầu YC-NHAP-NVL-AHTOR-001 cần phân công','Chủ xưởng đề nghị nhập kho; xem lô hàng và ngày giờ thực hiện.','stock-requests',92,'2026-11-04 07:11:32.214430','stock-request-92-created','2026-11-04 07:11:24.950095','2026-11-04 07:11:32.214430'),(80,5,'Yêu cầu YC-XUAT-NVL-AHTOR-001 cần phân công','Chủ xưởng đề nghị xuất kho; xem lô hàng và ngày giờ thực hiện.','stock-requests',93,'2026-11-04 07:12:25.047448','stock-request-93-created','2026-11-04 07:12:00.023551','2026-11-04 07:12:25.047448'),(81,12,'Phân công xuất kho YC-XUAT-NVL-AHTOR-001','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',9,NULL,'warehouse-task-9-assigned','2026-11-04 07:12:40.148013','2026-11-04 07:12:40.148013'),(82,6,'Phân công xuất kho YC-XUAT-NVL-AHTOR-001','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',10,NULL,'warehouse-task-10-assigned','2026-11-04 07:12:40.150110','2026-11-04 07:12:40.150110'),(83,12,'Phân công xuất kho YC-XUAT-NVL-AHTOR-001','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',11,NULL,'warehouse-task-11-assigned','2026-11-04 07:12:45.537069','2026-11-04 07:12:45.537069'),(84,6,'Phân công xuất kho YC-XUAT-NVL-AHTOR-001','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',12,NULL,'warehouse-task-12-assigned','2026-11-04 07:12:45.538490','2026-11-04 07:12:45.538490'),(85,3,'Đơn hàng mới DH-KHACHHANG-02','Đơn hàng mới DH-KHACHHANG-02','customer-orders',8,NULL,'order-8-created','2026-11-04 07:13:58.991682','2026-11-04 07:13:58.991682'),(86,3,'Đơn hàng mới DH-KHACHHANG-03','Đơn hàng mới DH-KHACHHANG-03','customer-orders',9,NULL,'order-9-created','2026-11-04 07:19:27.785090','2026-11-04 07:19:27.785090'),(87,6,'Phân công nhập kho YC-NHAP-NVL-AHTOR-001','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',13,NULL,'warehouse-task-13-assigned','2026-11-04 07:19:56.315359','2026-11-04 07:19:56.315359'),(88,3,'Đơn hàng mới DH-KHACHHANG-04','Đơn hàng mới DH-KHACHHANG-04','customer-orders',10,'2026-11-04 08:23:56.165816','order-10-created','2026-11-04 08:23:44.904219','2026-11-04 08:23:56.165816'),(89,10,'KHSX KHSX-KHACHHANG-04 chờ phê duyệt','Xem đơn hàng và xưởng của kế hoạch KHSX-KHACHHANG-04 để phê duyệt tại UC-31.','production-plans',5,NULL,'plan-5-pending-review','2026-11-04 08:24:23.292877','2026-11-04 08:24:23.292877'),(90,2,'Đơn hàng DH-KHACHHANG-04: đã phê duyệt','Kế hoạch sản xuất KHSX-KHACHHANG-04 đã được duyệt.','customer-orders',10,'2026-11-24 09:22:02.264034','order-10-review-APPROVED','2026-11-04 08:24:31.112014','2026-11-24 09:22:02.264034'),(91,9,'KHSX KHSX-KHACHHANG-04 đã duyệt','Kiểm tra nguyên vật liệu cho KHSX KHSX-KHACHHANG-04.','production-plans',5,'2026-11-04 08:24:47.307632','plan-5-approved','2026-11-04 08:24:31.112463','2026-11-04 08:24:47.307632'),(92,3,'KHSX KHSX-KHACHHANG-04: đã duyệt','Kế hoạch đã được phê duyệt.','production-plans',5,'2026-11-24 09:29:15.001414','plan-5-review-1-APPROVE','2026-11-04 08:24:31.112850','2026-11-24 09:29:15.001414'),(93,10,'Báo cáo sản xuất BCSX-KHACHHANG-02 đã gửi','Báo cáo sản xuất BCSX-KHACHHANG-02 đã gửi','production-reports',3,NULL,'report-3-submitted','2026-11-04 08:24:59.144932','2026-11-04 08:24:59.144932'),(94,3,'Báo cáo sản xuất BCSX-KHACHHANG-02 đã gửi','Báo cáo sản xuất BCSX-KHACHHANG-02 đã gửi','production-reports',3,'2026-11-04 08:25:07.439728','report-3-submitted','2026-11-04 08:24:59.144932','2026-11-04 08:25:07.439728'),(96,10,'Kế hoạch KHMUA-NOIBO-29 chờ phê duyệt','Xem kế hoạch KHMUA-NOIBO-29 tại UC-32.','business-plans',92,NULL,'business-plan-92-pending-review','2026-11-04 08:25:14.887757','2026-11-04 08:25:14.887757'),(97,4,'Kế hoạch mua KHMUA-NOIBO-29 đã duyệt','Lập đơn mua nguyên vật liệu theo kế hoạch KHMUA-NOIBO-29.','business-plans',92,'2026-11-04 08:25:52.644820','buy-plan-92-approved','2026-11-04 08:25:43.439411','2026-11-04 08:25:52.644820'),(98,7,'Công việc mới: Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-29','Bạn được phân công thực hiện công việc.','tasks',14,NULL,'task-14-assigned','2026-11-04 08:26:23.029161','2026-11-04 08:26:23.029161'),(99,7,'Bạn được phân công lập biên bản chung','Kiểm tra nguyên vật liệu nguyên vật liệu dự kiến · KHMUA-NOIBO-29','tasks',14,NULL,'task-14-minute-author-created','2026-11-04 08:26:23.029298','2026-11-04 08:26:23.029298'),(100,5,'Kết quả thực kiểm DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-002','Đã có kết quả theo kế hoạch mua. Kiểm tra phần đạt để tạo lô, phần lỗi giữ riêng.','purchase-checks',5,NULL,'purchase-check-ready-5','2026-11-04 08:26:40.069907','2026-11-04 08:26:40.069907'),(101,7,'Lập biên bản DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-002','Đã đủ kết quả thực kiểm theo kế hoạch mua.','stocktake-minutes',5,NULL,'plan-minute-ready-5','2026-11-04 08:26:40.071037','2026-11-04 08:26:40.071037'),(102,10,'Biên bản kiểm kê mới: DOT-KIEM-NVL-KHU-KIEM-TRA-LO-HANG-002','ok\n\n','stocktake-minutes',5,NULL,'minute-5-submitted','2026-11-04 08:26:49.336656','2026-11-04 08:26:49.336656'),(103,5,'Yêu cầu YC-NHAP-NVL-AHTOR-002 cần phân công','Chủ xưởng đề nghị nhập kho; xem lô hàng và ngày giờ thực hiện.','stock-requests',94,'2026-11-04 08:27:58.297954','stock-request-94-created','2026-11-04 08:27:15.613669','2026-11-04 08:27:58.297954'),(104,5,'Yêu cầu YC-XUAT-NVL-AHTOR-002 cần phân công','Chủ xưởng đề nghị xuất kho; xem lô hàng và ngày giờ thực hiện.','stock-requests',95,'2026-11-04 08:54:01.011977','stock-request-95-created','2026-11-04 08:27:49.241237','2026-11-04 08:54:01.011977'),(105,6,'Phân công nhập kho YC-NHAP-NVL-AHTOR-002','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',15,NULL,'warehouse-task-15-assigned','2026-11-04 08:53:38.162878','2026-11-04 08:53:38.162878'),(106,6,'Phân công xuất kho YC-XUAT-NVL-AHTOR-002','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',16,NULL,'warehouse-task-16-assigned','2026-11-04 08:54:31.590942','2026-11-04 08:54:31.590942'),(107,12,'Phân công xuất kho YC-XUAT-NVL-AHTOR-002','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',17,NULL,'warehouse-task-17-assigned','2026-11-04 08:54:50.342248','2026-11-04 08:54:50.342248'),(108,6,'Phân công xuất kho YC-XUAT-NVL-AHTOR-002','Đối chiếu giấy tờ và ghi lượng thực tế trong công việc được giao.','tasks',18,NULL,'warehouse-task-18-assigned','2026-11-04 08:54:50.344069','2026-11-04 08:54:50.344069'),(109,3,'Đơn hàng mới DH-KHACHHANG-05','Đơn hàng mới DH-KHACHHANG-05','customer-orders',11,'2026-11-24 09:24:38.896135','order-11-created','2026-11-24 09:21:54.474781','2026-11-24 09:24:38.896135'),(110,10,'KHSX KHSX-KHACHHANG-05 chờ phê duyệt','Xem đơn hàng và xưởng của kế hoạch KHSX-KHACHHANG-05 để phê duyệt tại UC-31.','production-plans',6,'2026-11-24 09:27:25.895954','plan-6-pending-review','2026-11-24 09:27:11.685462','2026-11-24 09:27:25.895954'),(111,10,'KHSX KHSX-KHACHHANG-05-02 chờ phê duyệt','Xem đơn hàng và xưởng của kế hoạch KHSX-KHACHHANG-05-02 để phê duyệt tại UC-31.','production-plans',7,'2026-11-24 09:30:34.904620','plan-7-pending-review','2026-11-24 09:30:13.557170','2026-11-24 09:30:34.904620'),(112,2,'Đơn hàng DH-KHACHHANG-05: đã phê duyệt','Kế hoạch sản xuất KHSX-KHACHHANG-05-02 đã được duyệt.','customer-orders',11,NULL,'order-11-review-APPROVED','2026-11-24 09:30:37.627668','2026-11-24 09:30:37.627668'),(113,9,'KHSX KHSX-KHACHHANG-05-02 đã duyệt','Kiểm tra nguyên vật liệu cho KHSX KHSX-KHACHHANG-05-02.','production-plans',7,'2026-11-24 09:31:14.429493','plan-7-approved','2026-11-24 09:30:37.628315','2026-11-24 09:31:14.429493'),(114,3,'KHSX KHSX-KHACHHANG-05-02: đã duyệt','Kế hoạch đã được phê duyệt.','production-plans',7,'2026-11-24 09:31:47.288699','plan-7-review-1-APPROVE','2026-11-24 09:30:37.629294','2026-11-24 09:31:47.288699'),(115,10,'Báo cáo sản xuất BCSX-KHACHHANG-03 đã gửi','Báo cáo sản xuất BCSX-KHACHHANG-03 đã gửi','production-reports',4,NULL,'report-4-submitted','2026-11-24 09:32:49.033427','2026-11-24 09:32:49.033427'),(116,3,'Báo cáo sản xuất BCSX-KHACHHANG-03 đã gửi','Báo cáo sản xuất BCSX-KHACHHANG-03 đã gửi','production-reports',4,'2026-11-24 09:32:56.593763','report-4-submitted','2026-11-24 09:32:49.033427','2026-11-24 09:32:56.593763');
/*!40000 ALTER TABLE `ThongBao` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ThucKiemKeHoachMua`
--

DROP TABLE IF EXISTS `ThucKiemKeHoachMua`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ThucKiemKeHoachMua` (
  `MaDot` bigint unsigned NOT NULL,
  `MaDongDonMua` bigint unsigned NOT NULL,
  `SoDem` decimal(18,3) DEFAULT NULL,
  `ThucNhan` decimal(18,3) DEFAULT NULL,
  `SoDat` decimal(18,3) DEFAULT NULL,
  `SoLoi` decimal(18,3) DEFAULT NULL,
  `MoTaLoi` varchar(5000) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `NguoiDem` bigint unsigned DEFAULT NULL,
  `NguoiQC` bigint unsigned DEFAULT NULL,
  `NgayDem` datetime(6) DEFAULT NULL,
  `NgayQC` datetime(6) DEFAULT NULL,
  `MaLo` bigint unsigned DEFAULT NULL,
  `NgaySanXuat` date DEFAULT NULL,
  `HanSuDung` date DEFAULT NULL,
  `SoNgayHanDung` int DEFAULT NULL,
  PRIMARY KEY (`MaDot`,`MaDongDonMua`),
  KEY `MaDongDonMua` (`MaDongDonMua`),
  KEY `MaLo` (`MaLo`),
  CONSTRAINT `ThucKiemKeHoachMua_ibfk_1` FOREIGN KEY (`MaDot`) REFERENCES `DotKiemKe` (`MaBanGhi`),
  CONSTRAINT `ThucKiemKeHoachMua_ibfk_2` FOREIGN KEY (`MaDongDonMua`) REFERENCES `ChiTietDonMuaHang` (`MaBanGhi`),
  CONSTRAINT `ThucKiemKeHoachMua_ibfk_3` FOREIGN KEY (`MaLo`) REFERENCES `ChiTietLo` (`MaBanGhi`),
  CONSTRAINT `ThucKiemKeHoachMua_chk_1` CHECK (((`SoDem` is null) or (`SoDem` >= 0))),
  CONSTRAINT `ThucKiemKeHoachMua_chk_2` CHECK (((`ThucNhan` is null) or ((`ThucNhan` >= 0) and (`SoDat` >= 0) and (`SoLoi` >= 0) and ((`SoDat` + `SoLoi`) = `ThucNhan`))))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ThucKiemKeHoachMua`
--

LOCK TABLES `ThucKiemKeHoachMua` WRITE;
/*!40000 ALTER TABLE `ThucKiemKeHoachMua` DISABLE KEYS */;
INSERT INTO `ThucKiemKeHoachMua` VALUES (4,97,NULL,6.000,6.000,0.000,NULL,NULL,7,NULL,'2026-11-04 07:10:39.511933',92,'2026-11-04','2027-11-04',365),(4,98,NULL,52.000,52.000,0.000,NULL,NULL,7,NULL,'2026-11-04 07:10:39.514935',93,'2026-11-04','2026-12-04',30),(4,99,NULL,14.500,14.500,0.000,NULL,NULL,7,NULL,'2026-11-04 07:10:39.516465',94,'2026-11-04','2027-02-02',90),(4,100,NULL,100.000,100.000,0.000,NULL,NULL,7,NULL,'2026-11-04 07:10:39.517898',95,'2026-11-04','2028-11-03',730),(4,101,NULL,98.000,98.000,0.000,NULL,NULL,7,NULL,'2026-11-04 07:10:39.518980',96,'2026-11-04','2028-11-03',730),(5,102,NULL,0.715,0.715,0.000,NULL,NULL,7,NULL,'2026-11-04 08:26:40.062286',97,'2026-11-04','2027-11-04',365),(5,103,NULL,22.000,22.000,0.000,NULL,NULL,7,NULL,'2026-11-04 08:26:40.065745',98,'2026-11-04','2028-11-03',730);
/*!40000 ALTER TABLE `ThucKiemKeHoachMua` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `TonKho`
--

DROP TABLE IF EXISTS `TonKho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `TonKho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaChiTietLo` bigint unsigned NOT NULL,
  `MaViTriKho` bigint unsigned NOT NULL,
  `NhomChatLuong` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `SoLuong` decimal(18,3) NOT NULL,
  `PhienBan` int NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_TonKho_1` (`MaChiTietLo`,`MaViTriKho`,`NhomChatLuong`),
  KEY `KhoaNgoai_TonKho_MaViTriKho` (`MaViTriKho`),
  CONSTRAINT `KhoaNgoai_TonKho_MaLoHang` FOREIGN KEY (`MaChiTietLo`) REFERENCES `ChiTietLo` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `KhoaNgoai_TonKho_MaViTriKho` FOREIGN KEY (`MaViTriKho`) REFERENCES `ViTriKho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `TonKho_chk_1` CHECK ((`SoLuong` >= 0)),
  CONSTRAINT `TonKho_chk_2` CHECK ((`NhomChatLuong` in (_utf8mb4'AVAILABLE',_utf8mb4'QUARANTINE')))
) ENGINE=InnoDB AUTO_INCREMENT=88 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `TonKho`
--

LOCK TABLES `TonKho` WRITE;
/*!40000 ALTER TABLE `TonKho` DISABLE KEYS */;
INSERT INTO `TonKho` VALUES (61,65,11,'AVAILABLE',20.000,1,'2026-11-04 07:08:04.182111','2026-11-04 07:08:04.182111'),(62,66,11,'AVAILABLE',15.000,1,'2026-11-04 07:08:04.184726','2026-11-04 07:08:04.184726'),(63,67,11,'AVAILABLE',15.000,1,'2026-11-04 07:08:04.186490','2026-11-04 07:08:04.186490'),(64,68,59,'AVAILABLE',30.000,1,'2026-11-04 07:08:04.188299','2026-11-04 07:08:04.188299'),(65,69,17,'AVAILABLE',10.000,1,'2026-11-04 07:08:04.189794','2026-11-04 07:08:04.189794'),(66,70,17,'AVAILABLE',15.000,1,'2026-11-04 07:08:04.191536','2026-11-04 07:08:04.191536'),(67,71,59,'AVAILABLE',4.000,1,'2026-11-04 07:08:04.193023','2026-11-04 07:08:04.193023'),(68,72,59,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.194367','2026-11-04 07:08:04.194367'),(69,73,73,'AVAILABLE',5.000,1,'2026-11-04 07:08:04.196061','2026-11-04 07:08:04.196061'),(70,74,73,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.197698','2026-11-04 07:08:04.197698'),(71,75,73,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.199251','2026-11-04 07:08:04.199251'),(72,76,17,'AVAILABLE',4.000,1,'2026-11-04 07:08:04.200972','2026-11-04 07:08:04.200972'),(73,77,17,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.202489','2026-11-04 07:08:04.202489'),(74,78,17,'AVAILABLE',12.000,1,'2026-11-04 07:08:04.203830','2026-11-04 07:08:04.203830'),(75,79,89,'AVAILABLE',500.000,1,'2026-11-04 07:08:04.205489','2026-11-04 07:08:04.205489'),(76,80,89,'AVAILABLE',300.000,1,'2026-11-04 07:08:04.207077','2026-11-04 07:08:04.207077'),(77,81,23,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.208431','2026-11-04 07:08:04.208431'),(78,82,23,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.209875','2026-11-04 07:08:04.209875'),(79,83,23,'AVAILABLE',2.000,1,'2026-11-04 07:08:04.211245','2026-11-04 07:08:04.211245'),(80,84,23,'AVAILABLE',2.000,1,'2026-11-04 07:08:04.212460','2026-11-04 07:08:04.212460'),(81,85,26,'AVAILABLE',3.000,1,'2026-11-04 07:08:04.214029','2026-11-04 07:08:04.214029'),(82,86,26,'AVAILABLE',2.000,1,'2026-11-04 07:08:04.215535','2026-11-04 07:08:04.215535'),(83,87,26,'AVAILABLE',2.000,1,'2026-11-04 07:08:04.216837','2026-11-04 07:08:04.216837'),(84,88,53,'AVAILABLE',12.000,1,'2026-11-04 07:08:04.218036','2026-11-04 07:08:04.218036'),(85,89,53,'AVAILABLE',20.000,1,'2026-11-04 07:08:04.219760','2026-11-04 07:08:04.219760'),(86,90,53,'AVAILABLE',10.000,1,'2026-11-04 07:08:04.221209','2026-11-04 07:08:04.221209'),(87,91,53,'AVAILABLE',20.000,1,'2026-11-04 07:08:04.222363','2026-11-04 07:08:04.222363');
/*!40000 ALTER TABLE `TonKho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `VaiTro`
--

DROP TABLE IF EXISTS `VaiTro`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `VaiTro` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_VaiTro_1` (`Ma`)
) ENGINE=InnoDB AUTO_INCREMENT=431 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `VaiTro`
--

LOCK TABLES `VaiTro` WRITE;
/*!40000 ALTER TABLE `VaiTro` DISABLE KEYS */;
INSERT INTO `VaiTro` VALUES (1,'ADMIN','Quản trị hệ thống','2026-11-04 06:53:41.130478','2026-11-04 06:53:41.130478'),(2,'CUSTOMER','Khách hàng','2026-11-04 06:53:41.131562','2026-11-04 06:53:41.131562'),(3,'PLANNER','Lập kế hoạch','2026-11-04 06:53:41.132161','2026-11-04 06:53:41.132161'),(4,'PURCHASER','Mua hàng','2026-11-04 06:53:41.133236','2026-11-04 06:53:41.133236'),(5,'WAREHOUSE_MANAGER','Quản lý kho','2026-11-04 06:53:41.133751','2026-11-04 06:53:41.133751'),(6,'WAREHOUSE_STAFF','Nhân viên kho','2026-11-04 06:53:41.134226','2026-11-04 06:53:41.134226'),(7,'QC_INSPECTOR','QC/AC','2026-11-04 06:53:41.134975','2026-11-04 06:53:41.134975'),(8,'STOCKTAKER','Ban kiểm kê','2026-11-04 06:53:41.135618','2026-11-04 06:53:41.135618'),(9,'WORKSHOP_OWNER','Chủ xưởng','2026-11-04 06:53:41.136110','2026-11-04 06:53:41.136110'),(10,'DIRECTOR','Giám đốc','2026-11-04 06:53:41.136617','2026-11-04 06:53:41.136617');
/*!40000 ALTER TABLE `VaiTro` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ViTriKho`
--

DROP TABLE IF EXISTS `ViTriKho`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ViTriKho` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaKho` bigint unsigned NOT NULL,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `ConHoatDong` tinyint(1) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  `TenKhu` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `MaLoaiHangPhuTrach` bigint unsigned DEFAULT NULL,
  `DoSau` int NOT NULL DEFAULT '1',
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_ViTriKho_1` (`MaKho`,`Ma`),
  KEY `FK_ViTriKho_NhomHang` (`MaLoaiHangPhuTrach`),
  CONSTRAINT `FK_ViTriKho_NhomHang` FOREIGN KEY (`MaLoaiHangPhuTrach`) REFERENCES `LoaiHang` (`MaBanGhi`),
  CONSTRAINT `KhoaNgoai_ViTriKho_MaKho` FOREIGN KEY (`MaKho`) REFERENCES `Kho` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT `CK_ViTriKho_DoSau` CHECK ((`DoSau` > 0))
) ENGINE=InnoDB AUTO_INCREMENT=494 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ViTriKho`
--

LOCK TABLES `ViTriKho` WRITE;
/*!40000 ALTER TABLE `ViTriKho` DISABLE KEYS */;
INSERT INTO `ViTriKho` VALUES (1,1,'A-01','Kệ A · Ô 01',1,'2026-11-04 06:53:41.153208','2026-11-04 06:53:41.153208',NULL,NULL,1),(2,2,'B-01','Kệ B · Ô 01',1,'2026-11-04 06:53:41.154145','2026-11-04 06:53:41.154145',NULL,NULL,1),(3,1,'A-02','Kệ A · Ô 02',1,'2026-11-04 06:53:41.154717','2026-11-04 06:53:41.154717',NULL,NULL,1),(4,1,'A-03','Kệ A · Ô 03',1,'2026-11-04 06:53:41.155329','2026-11-04 06:53:41.155329',NULL,NULL,1),(5,2,'B-02','Kệ B · Ô 02',1,'2026-11-04 06:53:41.156482','2026-11-04 06:53:41.156482',NULL,NULL,1),(6,3,'C-01','Kệ C · Ô 01',1,'2026-11-04 06:53:41.157024','2026-11-04 06:53:41.157024',NULL,NULL,1),(7,3,'C-02','Kệ C · Ô 02',1,'2026-11-04 06:53:41.157691','2026-11-04 06:53:41.157691',NULL,NULL,1),(8,1,'A01','A01 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.158218','2026-11-04 06:53:41.158218','Khu A · vật tư đóng gói',3,1),(9,1,'A02','A02 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.158725','2026-11-04 06:53:41.158725','Khu A · vật tư đóng gói',3,2),(10,1,'A03','A03 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.159274','2026-11-04 06:53:41.159274','Khu A · vật tư đóng gói',3,3),(11,1,'B01','B01 · Khu B · bột',1,'2026-11-04 06:53:41.159848','2026-11-04 06:53:41.159848','Khu B · bột',5,1),(12,1,'B02','B02 · Khu B · bột',1,'2026-11-04 06:53:41.160368','2026-11-04 06:53:41.160368','Khu B · bột',5,2),(13,1,'B03','B03 · Khu B · bột',1,'2026-11-04 06:53:41.161574','2026-11-04 06:53:41.161574','Khu B · bột',5,3),(14,1,'C01','C01 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.162143','2026-11-04 06:53:41.162143','Khu C · đường và gia vị',6,1),(15,1,'C02','C02 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.162641','2026-11-04 06:53:41.162641','Khu C · đường và gia vị',6,2),(16,1,'C03','C03 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.163515','2026-11-04 06:53:41.163515','Khu C · đường và gia vị',6,3),(17,1,'D01','D01 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.164042','2026-11-04 06:53:41.164042','Khu D · bơ, sữa và trứng',7,1),(18,1,'D02','D02 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.164488','2026-11-04 06:53:41.164488','Khu D · bơ, sữa và trứng',7,2),(19,1,'D03','D03 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.164998','2026-11-04 06:53:41.164998','Khu D · bơ, sữa và trứng',7,3),(20,1,'E01','E01 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.165775','2026-11-04 06:53:41.165775','Khu E · men và chất tạo nở',8,1),(21,1,'E02','E02 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.166338','2026-11-04 06:53:41.166338','Khu E · men và chất tạo nở',8,2),(22,1,'E03','E03 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.166758','2026-11-04 06:53:41.166758','Khu E · men và chất tạo nở',8,3),(23,1,'F01','F01 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.167454','2026-11-04 06:53:41.167454','Khu F · nhân bánh',9,1),(24,1,'F02','F02 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.167962','2026-11-04 06:53:41.167962','Khu F · nhân bánh',9,2),(25,1,'F03','F03 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.168589','2026-11-04 06:53:41.168589','Khu F · nhân bánh',9,3),(26,1,'G01','G01 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.169176','2026-11-04 06:53:41.169176','Khu G · kem và trang trí',10,1),(27,1,'G02','G02 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.170035','2026-11-04 06:53:41.170035','Khu G · kem và trang trí',10,2),(28,1,'G03','G03 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.170558','2026-11-04 06:53:41.170558','Khu G · kem và trang trí',10,3),(29,2,'A01','A01 · Khu A · bánh mì',1,'2026-11-04 06:53:41.171237','2026-11-04 06:53:41.171237','Khu A · bánh mì',12,1),(30,2,'A02','A02 · Khu A · bánh mì',1,'2026-11-04 06:53:41.171983','2026-11-04 06:53:41.171983','Khu A · bánh mì',12,2),(31,2,'A03','A03 · Khu A · bánh mì',1,'2026-11-04 06:53:41.172476','2026-11-04 06:53:41.172476','Khu A · bánh mì',12,3),(32,2,'B01','B01 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.173722','2026-11-04 06:53:41.173722','Khu B · bánh bông lan',13,1),(33,2,'B02','B02 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.174400','2026-11-04 06:53:41.174400','Khu B · bánh bông lan',13,2),(34,2,'B03','B03 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.175068','2026-11-04 06:53:41.175068','Khu B · bánh bông lan',13,3),(35,2,'C01','C01 · Khu C · bánh quy',1,'2026-11-04 06:53:41.175556','2026-11-04 06:53:41.175556','Khu C · bánh quy',14,1),(36,2,'C02','C02 · Khu C · bánh quy',1,'2026-11-04 06:53:41.176254','2026-11-04 06:53:41.176254','Khu C · bánh quy',14,2),(37,2,'C03','C03 · Khu C · bánh quy',1,'2026-11-04 06:53:41.176622','2026-11-04 06:53:41.176622','Khu C · bánh quy',14,3),(38,2,'D01','D01 · Khu D · bánh kem',1,'2026-11-04 06:53:41.177141','2026-11-04 06:53:41.177141','Khu D · bánh kem',15,1),(39,2,'D02','D02 · Khu D · bánh kem',1,'2026-11-04 06:53:41.177652','2026-11-04 06:53:41.177652','Khu D · bánh kem',15,2),(40,2,'D03','D03 · Khu D · bánh kem',1,'2026-11-04 06:53:41.178198','2026-11-04 06:53:41.178198','Khu D · bánh kem',15,3),(41,2,'E01','E01 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.178699','2026-11-04 06:53:41.178699','Khu E · bánh nhân',16,1),(42,2,'E02','E02 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.179196','2026-11-04 06:53:41.179196','Khu E · bánh nhân',16,2),(43,2,'E03','E03 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.179747','2026-11-04 06:53:41.179747','Khu E · bánh nhân',16,3),(47,1,'A04','A04 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.180268','2026-11-04 06:53:41.180268','Khu A · vật tư đóng gói',3,4),(48,1,'A05','A05 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.180709','2026-11-04 06:53:41.180709','Khu A · vật tư đóng gói',3,5),(49,1,'A06','A06 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.181838','2026-11-04 06:53:41.181838','Khu A · vật tư đóng gói',3,6),(50,1,'A07','A07 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.182510','2026-11-04 06:53:41.182510','Khu A · vật tư đóng gói',3,7),(51,1,'A08','A08 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.183195','2026-11-04 06:53:41.183195','Khu A · vật tư đóng gói',3,8),(52,1,'A09','A09 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.184397','2026-11-04 06:53:41.184397','Khu A · vật tư đóng gói',3,9),(53,1,'A10','A10 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.184903','2026-11-04 06:53:41.184903','Khu A · vật tư đóng gói',3,10),(57,1,'B04','B04 · Khu B · bột',1,'2026-11-04 06:53:41.185711','2026-11-04 06:53:41.185711','Khu B · bột',5,4),(58,1,'B05','B05 · Khu B · bột',1,'2026-11-04 06:53:41.186188','2026-11-04 06:53:41.186188','Khu B · bột',5,5),(59,1,'B06','B06 · Khu B · bột',1,'2026-11-04 06:53:41.186673','2026-11-04 06:53:41.186673','Khu B · bột',5,6),(60,1,'B07','B07 · Khu B · bột',1,'2026-11-04 06:53:41.187689','2026-11-04 06:53:41.187689','Khu B · bột',5,7),(61,1,'B08','B08 · Khu B · bột',1,'2026-11-04 06:53:41.188139','2026-11-04 06:53:41.188139','Khu B · bột',5,8),(62,1,'B09','B09 · Khu B · bột',1,'2026-11-04 06:53:41.188777','2026-11-04 06:53:41.188777','Khu B · bột',5,9),(63,1,'B10','B10 · Khu B · bột',1,'2026-11-04 06:53:41.189230','2026-11-04 06:53:41.189230','Khu B · bột',5,10),(67,1,'C04','C04 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.189596','2026-11-04 06:53:41.189596','Khu C · đường và gia vị',6,4),(68,1,'C05','C05 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.190132','2026-11-04 06:53:41.190132','Khu C · đường và gia vị',6,5),(69,1,'C06','C06 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.190816','2026-11-04 06:53:41.190816','Khu C · đường và gia vị',6,6),(70,1,'C07','C07 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.191522','2026-11-04 06:53:41.191522','Khu C · đường và gia vị',6,7),(71,1,'C08','C08 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.192191','2026-11-04 06:53:41.192191','Khu C · đường và gia vị',6,8),(72,1,'C09','C09 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.192665','2026-11-04 06:53:41.192665','Khu C · đường và gia vị',6,9),(73,1,'C10','C10 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.193140','2026-11-04 06:53:41.193140','Khu C · đường và gia vị',6,10),(77,1,'D04','D04 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.193514','2026-11-04 06:53:41.193514','Khu D · bơ, sữa và trứng',7,4),(78,1,'D05','D05 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.195083','2026-11-04 06:53:41.195083','Khu D · bơ, sữa và trứng',7,5),(79,1,'D06','D06 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.195509','2026-11-04 06:53:41.195509','Khu D · bơ, sữa và trứng',7,6),(80,1,'D07','D07 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.196084','2026-11-04 06:53:41.196084','Khu D · bơ, sữa và trứng',7,7),(81,1,'D08','D08 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.196795','2026-11-04 06:53:41.196795','Khu D · bơ, sữa và trứng',7,8),(82,1,'D09','D09 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.197301','2026-11-04 06:53:41.197301','Khu D · bơ, sữa và trứng',7,9),(83,1,'D10','D10 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.197768','2026-11-04 06:53:41.197768','Khu D · bơ, sữa và trứng',7,10),(87,1,'E04','E04 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.198399','2026-11-04 06:53:41.198399','Khu E · men và chất tạo nở',8,4),(88,1,'E05','E05 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.198943','2026-11-04 06:53:41.198943','Khu E · men và chất tạo nở',8,5),(89,1,'E06','E06 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.199396','2026-11-04 06:53:41.199396','Khu E · men và chất tạo nở',8,6),(90,1,'E07','E07 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.199936','2026-11-04 06:53:41.199936','Khu E · men và chất tạo nở',8,7),(91,1,'E08','E08 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.200789','2026-11-04 06:53:41.200789','Khu E · men và chất tạo nở',8,8),(92,1,'E09','E09 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.201407','2026-11-04 06:53:41.201407','Khu E · men và chất tạo nở',8,9),(93,1,'E10','E10 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.201939','2026-11-04 06:53:41.201939','Khu E · men và chất tạo nở',8,10),(97,1,'F04','F04 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.203400','2026-11-04 06:53:41.203400','Khu F · nhân bánh',9,4),(98,1,'F05','F05 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.205333','2026-11-04 06:53:41.205333','Khu F · nhân bánh',9,5),(99,1,'F06','F06 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.205860','2026-11-04 06:53:41.205860','Khu F · nhân bánh',9,6),(100,1,'F07','F07 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.206939','2026-11-04 06:53:41.206939','Khu F · nhân bánh',9,7),(101,1,'F08','F08 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.207444','2026-11-04 06:53:41.207444','Khu F · nhân bánh',9,8),(102,1,'F09','F09 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.208323','2026-11-04 06:53:41.208323','Khu F · nhân bánh',9,9),(103,1,'F10','F10 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.208859','2026-11-04 06:53:41.208859','Khu F · nhân bánh',9,10),(107,1,'G04','G04 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.209410','2026-11-04 06:53:41.209410','Khu G · kem và trang trí',10,4),(108,1,'G05','G05 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.209976','2026-11-04 06:53:41.209976','Khu G · kem và trang trí',10,5),(109,1,'G06','G06 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.210561','2026-11-04 06:53:41.210561','Khu G · kem và trang trí',10,6),(110,1,'G07','G07 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.211106','2026-11-04 06:53:41.211106','Khu G · kem và trang trí',10,7),(111,1,'G08','G08 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.211829','2026-11-04 06:53:41.211829','Khu G · kem và trang trí',10,8),(112,1,'G09','G09 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.212556','2026-11-04 06:53:41.212556','Khu G · kem và trang trí',10,9),(113,1,'G10','G10 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.213145','2026-11-04 06:53:41.213145','Khu G · kem và trang trí',10,10),(117,2,'A04','A04 · Khu A · bánh mì',1,'2026-11-04 06:53:41.213657','2026-11-04 06:53:41.213657','Khu A · bánh mì',12,4),(118,2,'A05','A05 · Khu A · bánh mì',1,'2026-11-04 06:53:41.214145','2026-11-04 06:53:41.214145','Khu A · bánh mì',12,5),(119,2,'A06','A06 · Khu A · bánh mì',1,'2026-11-04 06:53:41.214536','2026-11-04 06:53:41.214536','Khu A · bánh mì',12,6),(120,2,'A07','A07 · Khu A · bánh mì',1,'2026-11-04 06:53:41.215127','2026-11-04 06:53:41.215127','Khu A · bánh mì',12,7),(121,2,'A08','A08 · Khu A · bánh mì',1,'2026-11-04 06:53:41.215642','2026-11-04 06:53:41.215642','Khu A · bánh mì',12,8),(122,2,'A09','A09 · Khu A · bánh mì',1,'2026-11-04 06:53:41.216322','2026-11-04 06:53:41.216322','Khu A · bánh mì',12,9),(123,2,'A10','A10 · Khu A · bánh mì',1,'2026-11-04 06:53:41.217140','2026-11-04 06:53:41.217140','Khu A · bánh mì',12,10),(127,2,'B04','B04 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.217969','2026-11-04 06:53:41.217969','Khu B · bánh bông lan',13,4),(128,2,'B05','B05 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.218484','2026-11-04 06:53:41.218484','Khu B · bánh bông lan',13,5),(129,2,'B06','B06 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.219033','2026-11-04 06:53:41.219033','Khu B · bánh bông lan',13,6),(130,2,'B07','B07 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.219801','2026-11-04 06:53:41.219801','Khu B · bánh bông lan',13,7),(131,2,'B08','B08 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.220495','2026-11-04 06:53:41.220495','Khu B · bánh bông lan',13,8),(132,2,'B09','B09 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.221281','2026-11-04 06:53:41.221281','Khu B · bánh bông lan',13,9),(133,2,'B10','B10 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.221837','2026-11-04 06:53:41.221837','Khu B · bánh bông lan',13,10),(137,2,'C04','C04 · Khu C · bánh quy',1,'2026-11-04 06:53:41.222349','2026-11-04 06:53:41.222349','Khu C · bánh quy',14,4),(138,2,'C05','C05 · Khu C · bánh quy',1,'2026-11-04 06:53:41.222746','2026-11-04 06:53:41.222746','Khu C · bánh quy',14,5),(139,2,'C06','C06 · Khu C · bánh quy',1,'2026-11-04 06:53:41.223463','2026-11-04 06:53:41.223463','Khu C · bánh quy',14,6),(140,2,'C07','C07 · Khu C · bánh quy',1,'2026-11-04 06:53:41.224431','2026-11-04 06:53:41.224431','Khu C · bánh quy',14,7),(141,2,'C08','C08 · Khu C · bánh quy',1,'2026-11-04 06:53:41.224992','2026-11-04 06:53:41.224992','Khu C · bánh quy',14,8),(142,2,'C09','C09 · Khu C · bánh quy',1,'2026-11-04 06:53:41.225488','2026-11-04 06:53:41.225488','Khu C · bánh quy',14,9),(143,2,'C10','C10 · Khu C · bánh quy',1,'2026-11-04 06:53:41.226034','2026-11-04 06:53:41.226034','Khu C · bánh quy',14,10),(147,2,'D04','D04 · Khu D · bánh kem',1,'2026-11-04 06:53:41.226561','2026-11-04 06:53:41.226561','Khu D · bánh kem',15,4),(148,2,'D05','D05 · Khu D · bánh kem',1,'2026-11-04 06:53:41.227137','2026-11-04 06:53:41.227137','Khu D · bánh kem',15,5),(149,2,'D06','D06 · Khu D · bánh kem',1,'2026-11-04 06:53:41.227518','2026-11-04 06:53:41.227518','Khu D · bánh kem',15,6),(150,2,'D07','D07 · Khu D · bánh kem',1,'2026-11-04 06:53:41.228974','2026-11-04 06:53:41.228974','Khu D · bánh kem',15,7),(151,2,'D08','D08 · Khu D · bánh kem',1,'2026-11-04 06:53:41.229759','2026-11-04 06:53:41.229759','Khu D · bánh kem',15,8),(152,2,'D09','D09 · Khu D · bánh kem',1,'2026-11-04 06:53:41.230627','2026-11-04 06:53:41.230627','Khu D · bánh kem',15,9),(153,2,'D10','D10 · Khu D · bánh kem',1,'2026-11-04 06:53:41.231110','2026-11-04 06:53:41.231110','Khu D · bánh kem',15,10),(157,2,'E04','E04 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.231652','2026-11-04 06:53:41.231652','Khu E · bánh nhân',16,4),(158,2,'E05','E05 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.232131','2026-11-04 06:53:41.232131','Khu E · bánh nhân',16,5),(159,2,'E06','E06 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.232784','2026-11-04 06:53:41.232784','Khu E · bánh nhân',16,6),(160,2,'E07','E07 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.233320','2026-11-04 06:53:41.233320','Khu E · bánh nhân',16,7),(161,2,'E08','E08 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.233789','2026-11-04 06:53:41.233789','Khu E · bánh nhân',16,8),(162,2,'E09','E09 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.235505','2026-11-04 06:53:41.235505','Khu E · bánh nhân',16,9),(163,2,'E10','E10 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.236358','2026-11-04 06:53:41.236358','Khu E · bánh nhân',16,10),(164,3,'A01','A01 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.236884','2026-11-04 06:53:41.236884','Khu A · Chờ kiểm tra',NULL,1),(165,3,'A02','A02 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.237589','2026-11-04 06:53:41.237589','Khu A · Chờ kiểm tra',NULL,2),(166,3,'A03','A03 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.238198','2026-11-04 06:53:41.238198','Khu A · Chờ kiểm tra',NULL,3),(167,3,'A04','A04 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.238735','2026-11-04 06:53:41.238735','Khu A · Chờ kiểm tra',NULL,4),(168,3,'A05','A05 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.239290','2026-11-04 06:53:41.239290','Khu A · Chờ kiểm tra',NULL,5),(169,3,'A06','A06 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.239943','2026-11-04 06:53:41.239943','Khu A · Chờ kiểm tra',NULL,6),(170,3,'A07','A07 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.240434','2026-11-04 06:53:41.240434','Khu A · Chờ kiểm tra',NULL,7),(171,3,'A08','A08 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.241388','2026-11-04 06:53:41.241388','Khu A · Chờ kiểm tra',NULL,8),(172,3,'A09','A09 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.241991','2026-11-04 06:53:41.241991','Khu A · Chờ kiểm tra',NULL,9),(173,3,'A10','A10 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.242831','2026-11-04 06:53:41.242831','Khu A · Chờ kiểm tra',NULL,10),(174,3,'B01','B01 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.243276','2026-11-04 06:53:41.243276','Khu B · Chờ xử lý',NULL,1),(175,3,'B02','B02 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.244424','2026-11-04 06:53:41.244424','Khu B · Chờ xử lý',NULL,2),(176,3,'B03','B03 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.244955','2026-11-04 06:53:41.244955','Khu B · Chờ xử lý',NULL,3),(177,3,'B04','B04 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.245588','2026-11-04 06:53:41.245588','Khu B · Chờ xử lý',NULL,4),(178,3,'B05','B05 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.246091','2026-11-04 06:53:41.246091','Khu B · Chờ xử lý',NULL,5),(179,3,'B06','B06 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.246770','2026-11-04 06:53:41.246770','Khu B · Chờ xử lý',NULL,6),(180,3,'B07','B07 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.247452','2026-11-04 06:53:41.247452','Khu B · Chờ xử lý',NULL,7),(181,3,'B08','B08 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.247906','2026-11-04 06:53:41.247906','Khu B · Chờ xử lý',NULL,8),(182,3,'B09','B09 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.248348','2026-11-04 06:53:41.248348','Khu B · Chờ xử lý',NULL,9),(183,3,'B10','B10 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.248741','2026-11-04 06:53:41.248741','Khu B · Chờ xử lý',NULL,10),(184,3,'C01','C01 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.249290','2026-11-04 06:53:41.249290','Khu C · Chờ trả nhà cung cấp',NULL,1),(185,3,'C02','C02 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.249988','2026-11-04 06:53:41.249988','Khu C · Chờ trả nhà cung cấp',NULL,2),(186,3,'C03','C03 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.250506','2026-11-04 06:53:41.250506','Khu C · Chờ trả nhà cung cấp',NULL,3),(187,3,'C04','C04 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.251234','2026-11-04 06:53:41.251234','Khu C · Chờ trả nhà cung cấp',NULL,4),(188,3,'C05','C05 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.251793','2026-11-04 06:53:41.251793','Khu C · Chờ trả nhà cung cấp',NULL,5),(189,3,'C06','C06 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.252342','2026-11-04 06:53:41.252342','Khu C · Chờ trả nhà cung cấp',NULL,6),(190,3,'C07','C07 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.252737','2026-11-04 06:53:41.252737','Khu C · Chờ trả nhà cung cấp',NULL,7),(191,3,'C08','C08 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.253485','2026-11-04 06:53:41.253485','Khu C · Chờ trả nhà cung cấp',NULL,8),(192,3,'C09','C09 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.254386','2026-11-04 06:53:41.254386','Khu C · Chờ trả nhà cung cấp',NULL,9),(193,3,'C10','C10 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.254998','2026-11-04 06:53:41.254998','Khu C · Chờ trả nhà cung cấp',NULL,10),(194,7,'A01','A01 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.255732','2026-11-04 06:53:41.255732','Khu A · vật tư đóng gói',3,1),(195,7,'A02','A02 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.256303','2026-11-04 06:53:41.256303','Khu A · vật tư đóng gói',3,2),(196,7,'A03','A03 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.256922','2026-11-04 06:53:41.256922','Khu A · vật tư đóng gói',3,3),(197,7,'A04','A04 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.257440','2026-11-04 06:53:41.257440','Khu A · vật tư đóng gói',3,4),(198,7,'A05','A05 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.258048','2026-11-04 06:53:41.258048','Khu A · vật tư đóng gói',3,5),(199,7,'A06','A06 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.258635','2026-11-04 06:53:41.258635','Khu A · vật tư đóng gói',3,6),(200,7,'A07','A07 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.259319','2026-11-04 06:53:41.259319','Khu A · vật tư đóng gói',3,7),(201,7,'A08','A08 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.259807','2026-11-04 06:53:41.259807','Khu A · vật tư đóng gói',3,8),(202,7,'A09','A09 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.260294','2026-11-04 06:53:41.260294','Khu A · vật tư đóng gói',3,9),(203,7,'A10','A10 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.260751','2026-11-04 06:53:41.260751','Khu A · vật tư đóng gói',3,10),(204,7,'B01','B01 · Khu B · bột',1,'2026-11-04 06:53:41.261237','2026-11-04 06:53:41.261237','Khu B · bột',5,1),(205,7,'B02','B02 · Khu B · bột',1,'2026-11-04 06:53:41.261709','2026-11-04 06:53:41.261709','Khu B · bột',5,2),(206,7,'B03','B03 · Khu B · bột',1,'2026-11-04 06:53:41.262189','2026-11-04 06:53:41.262189','Khu B · bột',5,3),(207,7,'B04','B04 · Khu B · bột',1,'2026-11-04 06:53:41.262900','2026-11-04 06:53:41.262900','Khu B · bột',5,4),(208,7,'B05','B05 · Khu B · bột',1,'2026-11-04 06:53:41.263358','2026-11-04 06:53:41.263358','Khu B · bột',5,5),(209,7,'B06','B06 · Khu B · bột',1,'2026-11-04 06:53:41.264649','2026-11-04 06:53:41.264649','Khu B · bột',5,6),(210,7,'B07','B07 · Khu B · bột',1,'2026-11-04 06:53:41.265187','2026-11-04 06:53:41.265187','Khu B · bột',5,7),(211,7,'B08','B08 · Khu B · bột',1,'2026-11-04 06:53:41.265717','2026-11-04 06:53:41.265717','Khu B · bột',5,8),(212,7,'B09','B09 · Khu B · bột',1,'2026-11-04 06:53:41.266459','2026-11-04 06:53:41.266459','Khu B · bột',5,9),(213,7,'B10','B10 · Khu B · bột',1,'2026-11-04 06:53:41.267073','2026-11-04 06:53:41.267073','Khu B · bột',5,10),(214,7,'C01','C01 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.267563','2026-11-04 06:53:41.267563','Khu C · đường và gia vị',6,1),(215,7,'C02','C02 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.268072','2026-11-04 06:53:41.268072','Khu C · đường và gia vị',6,2),(216,7,'C03','C03 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.268643','2026-11-04 06:53:41.268643','Khu C · đường và gia vị',6,3),(217,7,'C04','C04 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.269257','2026-11-04 06:53:41.269257','Khu C · đường và gia vị',6,4),(218,7,'C05','C05 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.270150','2026-11-04 06:53:41.270150','Khu C · đường và gia vị',6,5),(219,7,'C06','C06 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.270815','2026-11-04 06:53:41.270815','Khu C · đường và gia vị',6,6),(220,7,'C07','C07 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.271360','2026-11-04 06:53:41.271360','Khu C · đường và gia vị',6,7),(221,7,'C08','C08 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.272462','2026-11-04 06:53:41.272462','Khu C · đường và gia vị',6,8),(222,7,'C09','C09 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.272945','2026-11-04 06:53:41.272945','Khu C · đường và gia vị',6,9),(223,7,'C10','C10 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.273426','2026-11-04 06:53:41.273426','Khu C · đường và gia vị',6,10),(224,7,'D01','D01 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.273939','2026-11-04 06:53:41.273939','Khu D · bơ, sữa và trứng',7,1),(225,7,'D02','D02 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.274810','2026-11-04 06:53:41.274810','Khu D · bơ, sữa và trứng',7,2),(226,7,'D03','D03 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.275757','2026-11-04 06:53:41.275757','Khu D · bơ, sữa và trứng',7,3),(227,7,'D04','D04 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.276435','2026-11-04 06:53:41.276435','Khu D · bơ, sữa và trứng',7,4),(228,7,'D05','D05 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.276972','2026-11-04 06:53:41.276972','Khu D · bơ, sữa và trứng',7,5),(229,7,'D06','D06 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.277478','2026-11-04 06:53:41.277478','Khu D · bơ, sữa và trứng',7,6),(230,7,'D07','D07 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.278028','2026-11-04 06:53:41.278028','Khu D · bơ, sữa và trứng',7,7),(231,7,'D08','D08 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.278552','2026-11-04 06:53:41.278552','Khu D · bơ, sữa và trứng',7,8),(232,7,'D09','D09 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.279099','2026-11-04 06:53:41.279099','Khu D · bơ, sữa và trứng',7,9),(233,7,'D10','D10 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.279493','2026-11-04 06:53:41.279493','Khu D · bơ, sữa và trứng',7,10),(234,7,'E01','E01 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.280344','2026-11-04 06:53:41.280344','Khu E · men và chất tạo nở',8,1),(235,7,'E02','E02 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.280942','2026-11-04 06:53:41.280942','Khu E · men và chất tạo nở',8,2),(236,7,'E03','E03 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.281480','2026-11-04 06:53:41.281480','Khu E · men và chất tạo nở',8,3),(237,7,'E04','E04 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.281978','2026-11-04 06:53:41.281978','Khu E · men và chất tạo nở',8,4),(238,7,'E05','E05 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.282645','2026-11-04 06:53:41.282645','Khu E · men và chất tạo nở',8,5),(239,7,'E06','E06 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.283134','2026-11-04 06:53:41.283134','Khu E · men và chất tạo nở',8,6),(240,7,'E07','E07 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.283516','2026-11-04 06:53:41.283516','Khu E · men và chất tạo nở',8,7),(241,7,'E08','E08 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.284318','2026-11-04 06:53:41.284318','Khu E · men và chất tạo nở',8,8),(242,7,'E09','E09 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.284837','2026-11-04 06:53:41.284837','Khu E · men và chất tạo nở',8,9),(243,7,'E10','E10 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.285974','2026-11-04 06:53:41.285974','Khu E · men và chất tạo nở',8,10),(244,7,'F01','F01 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.286514','2026-11-04 06:53:41.286514','Khu F · nhân bánh',9,1),(245,7,'F02','F02 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.286915','2026-11-04 06:53:41.286915','Khu F · nhân bánh',9,2),(246,7,'F03','F03 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.287456','2026-11-04 06:53:41.287456','Khu F · nhân bánh',9,3),(247,7,'F04','F04 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.287974','2026-11-04 06:53:41.287974','Khu F · nhân bánh',9,4),(248,7,'F05','F05 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.288500','2026-11-04 06:53:41.288500','Khu F · nhân bánh',9,5),(249,7,'F06','F06 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.289201','2026-11-04 06:53:41.289201','Khu F · nhân bánh',9,6),(250,7,'F07','F07 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.289927','2026-11-04 06:53:41.289927','Khu F · nhân bánh',9,7),(251,7,'F08','F08 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.290461','2026-11-04 06:53:41.290461','Khu F · nhân bánh',9,8),(252,7,'F09','F09 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.290979','2026-11-04 06:53:41.290979','Khu F · nhân bánh',9,9),(253,7,'F10','F10 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.291728','2026-11-04 06:53:41.291728','Khu F · nhân bánh',9,10),(254,7,'G01','G01 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.292611','2026-11-04 06:53:41.292611','Khu G · kem và trang trí',10,1),(255,7,'G02','G02 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.293152','2026-11-04 06:53:41.293152','Khu G · kem và trang trí',10,2),(256,7,'G03','G03 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.293820','2026-11-04 06:53:41.293820','Khu G · kem và trang trí',10,3),(257,7,'G04','G04 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.294372','2026-11-04 06:53:41.294372','Khu G · kem và trang trí',10,4),(258,7,'G05','G05 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.295428','2026-11-04 06:53:41.295428','Khu G · kem và trang trí',10,5),(259,7,'G06','G06 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.295912','2026-11-04 06:53:41.295912','Khu G · kem và trang trí',10,6),(260,7,'G07','G07 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.296656','2026-11-04 06:53:41.296656','Khu G · kem và trang trí',10,7),(261,7,'G08','G08 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.297127','2026-11-04 06:53:41.297127','Khu G · kem và trang trí',10,8),(262,7,'G09','G09 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.297497','2026-11-04 06:53:41.297497','Khu G · kem và trang trí',10,9),(263,7,'G10','G10 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.298190','2026-11-04 06:53:41.298190','Khu G · kem và trang trí',10,10),(264,8,'A01','A01 · Khu A · bánh mì',1,'2026-11-04 06:53:41.298858','2026-11-04 06:53:41.298858','Khu A · bánh mì',12,1),(265,8,'A02','A02 · Khu A · bánh mì',1,'2026-11-04 06:53:41.299522','2026-11-04 06:53:41.299522','Khu A · bánh mì',12,2),(266,8,'A03','A03 · Khu A · bánh mì',1,'2026-11-04 06:53:41.300202','2026-11-04 06:53:41.300202','Khu A · bánh mì',12,3),(267,8,'A04','A04 · Khu A · bánh mì',1,'2026-11-04 06:53:41.300738','2026-11-04 06:53:41.300738','Khu A · bánh mì',12,4),(268,8,'A05','A05 · Khu A · bánh mì',1,'2026-11-04 06:53:41.301236','2026-11-04 06:53:41.301236','Khu A · bánh mì',12,5),(269,8,'A06','A06 · Khu A · bánh mì',1,'2026-11-04 06:53:41.301649','2026-11-04 06:53:41.301649','Khu A · bánh mì',12,6),(270,8,'A07','A07 · Khu A · bánh mì',1,'2026-11-04 06:53:41.302541','2026-11-04 06:53:41.302541','Khu A · bánh mì',12,7),(271,8,'A08','A08 · Khu A · bánh mì',1,'2026-11-04 06:53:41.303185','2026-11-04 06:53:41.303185','Khu A · bánh mì',12,8),(272,8,'A09','A09 · Khu A · bánh mì',1,'2026-11-04 06:53:41.303777','2026-11-04 06:53:41.303777','Khu A · bánh mì',12,9),(273,8,'A10','A10 · Khu A · bánh mì',1,'2026-11-04 06:53:41.304641','2026-11-04 06:53:41.304641','Khu A · bánh mì',12,10),(274,8,'B01','B01 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.305166','2026-11-04 06:53:41.305166','Khu B · bánh bông lan',13,1),(275,8,'B02','B02 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.306155','2026-11-04 06:53:41.306155','Khu B · bánh bông lan',13,2),(276,8,'B03','B03 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.306695','2026-11-04 06:53:41.306695','Khu B · bánh bông lan',13,3),(277,8,'B04','B04 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.307371','2026-11-04 06:53:41.307371','Khu B · bánh bông lan',13,4),(278,8,'B05','B05 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.307901','2026-11-04 06:53:41.307901','Khu B · bánh bông lan',13,5),(279,8,'B06','B06 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.308383','2026-11-04 06:53:41.308383','Khu B · bánh bông lan',13,6),(280,8,'B07','B07 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.308865','2026-11-04 06:53:41.308865','Khu B · bánh bông lan',13,7),(281,8,'B08','B08 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.309363','2026-11-04 06:53:41.309363','Khu B · bánh bông lan',13,8),(282,8,'B09','B09 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.310067','2026-11-04 06:53:41.310067','Khu B · bánh bông lan',13,9),(283,8,'B10','B10 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.310811','2026-11-04 06:53:41.310811','Khu B · bánh bông lan',13,10),(284,8,'C01','C01 · Khu C · bánh quy',1,'2026-11-04 06:53:41.311819','2026-11-04 06:53:41.311819','Khu C · bánh quy',14,1),(285,8,'C02','C02 · Khu C · bánh quy',1,'2026-11-04 06:53:41.312523','2026-11-04 06:53:41.312523','Khu C · bánh quy',14,2),(286,8,'C03','C03 · Khu C · bánh quy',1,'2026-11-04 06:53:41.313035','2026-11-04 06:53:41.313035','Khu C · bánh quy',14,3),(287,8,'C04','C04 · Khu C · bánh quy',1,'2026-11-04 06:53:41.313540','2026-11-04 06:53:41.313540','Khu C · bánh quy',14,4),(288,8,'C05','C05 · Khu C · bánh quy',1,'2026-11-04 06:53:41.314017','2026-11-04 06:53:41.314017','Khu C · bánh quy',14,5),(289,8,'C06','C06 · Khu C · bánh quy',1,'2026-11-04 06:53:41.314677','2026-11-04 06:53:41.314677','Khu C · bánh quy',14,6),(290,8,'C07','C07 · Khu C · bánh quy',1,'2026-11-04 06:53:41.315170','2026-11-04 06:53:41.315170','Khu C · bánh quy',14,7),(291,8,'C08','C08 · Khu C · bánh quy',1,'2026-11-04 06:53:41.316357','2026-11-04 06:53:41.316357','Khu C · bánh quy',14,8),(292,8,'C09','C09 · Khu C · bánh quy',1,'2026-11-04 06:53:41.317881','2026-11-04 06:53:41.317881','Khu C · bánh quy',14,9),(293,8,'C10','C10 · Khu C · bánh quy',1,'2026-11-04 06:53:41.318467','2026-11-04 06:53:41.318467','Khu C · bánh quy',14,10),(294,8,'D01','D01 · Khu D · bánh kem',1,'2026-11-04 06:53:41.318969','2026-11-04 06:53:41.318969','Khu D · bánh kem',15,1),(295,8,'D02','D02 · Khu D · bánh kem',1,'2026-11-04 06:53:41.319499','2026-11-04 06:53:41.319499','Khu D · bánh kem',15,2),(296,8,'D03','D03 · Khu D · bánh kem',1,'2026-11-04 06:53:41.320028','2026-11-04 06:53:41.320028','Khu D · bánh kem',15,3),(297,8,'D04','D04 · Khu D · bánh kem',1,'2026-11-04 06:53:41.320721','2026-11-04 06:53:41.320721','Khu D · bánh kem',15,4),(298,8,'D05','D05 · Khu D · bánh kem',1,'2026-11-04 06:53:41.321282','2026-11-04 06:53:41.321282','Khu D · bánh kem',15,5),(299,8,'D06','D06 · Khu D · bánh kem',1,'2026-11-04 06:53:41.321933','2026-11-04 06:53:41.321933','Khu D · bánh kem',15,6),(300,8,'D07','D07 · Khu D · bánh kem',1,'2026-11-04 06:53:41.322441','2026-11-04 06:53:41.322441','Khu D · bánh kem',15,7),(301,8,'D08','D08 · Khu D · bánh kem',1,'2026-11-04 06:53:41.322984','2026-11-04 06:53:41.322984','Khu D · bánh kem',15,8),(302,8,'D09','D09 · Khu D · bánh kem',1,'2026-11-04 06:53:41.323472','2026-11-04 06:53:41.323472','Khu D · bánh kem',15,9),(303,8,'D10','D10 · Khu D · bánh kem',1,'2026-11-04 06:53:41.323965','2026-11-04 06:53:41.323965','Khu D · bánh kem',15,10),(304,8,'E01','E01 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.324453','2026-11-04 06:53:41.324453','Khu E · bánh nhân',16,1),(305,8,'E02','E02 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.325072','2026-11-04 06:53:41.325072','Khu E · bánh nhân',16,2),(306,8,'E03','E03 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.325814','2026-11-04 06:53:41.325814','Khu E · bánh nhân',16,3),(307,8,'E04','E04 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.326337','2026-11-04 06:53:41.326337','Khu E · bánh nhân',16,4),(308,8,'E05','E05 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.326709','2026-11-04 06:53:41.326709','Khu E · bánh nhân',16,5),(309,8,'E06','E06 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.327363','2026-11-04 06:53:41.327363','Khu E · bánh nhân',16,6),(310,8,'E07','E07 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.328682','2026-11-04 06:53:41.328682','Khu E · bánh nhân',16,7),(311,8,'E08','E08 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.329254','2026-11-04 06:53:41.329254','Khu E · bánh nhân',16,8),(312,8,'E09','E09 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.329775','2026-11-04 06:53:41.329775','Khu E · bánh nhân',16,9),(313,8,'E10','E10 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.330307','2026-11-04 06:53:41.330307','Khu E · bánh nhân',16,10),(314,9,'A01','A01 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.331008','2026-11-04 06:53:41.331008','Khu A · Chờ kiểm tra',NULL,1),(315,9,'A02','A02 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.331924','2026-11-04 06:53:41.331924','Khu A · Chờ kiểm tra',NULL,2),(316,9,'A03','A03 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.332370','2026-11-04 06:53:41.332370','Khu A · Chờ kiểm tra',NULL,3),(317,9,'A04','A04 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.333024','2026-11-04 06:53:41.333024','Khu A · Chờ kiểm tra',NULL,4),(318,9,'A05','A05 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.333470','2026-11-04 06:53:41.333470','Khu A · Chờ kiểm tra',NULL,5),(319,9,'A06','A06 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.333841','2026-11-04 06:53:41.333841','Khu A · Chờ kiểm tra',NULL,6),(320,9,'A07','A07 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.334530','2026-11-04 06:53:41.334530','Khu A · Chờ kiểm tra',NULL,7),(321,9,'A08','A08 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.335230','2026-11-04 06:53:41.335230','Khu A · Chờ kiểm tra',NULL,8),(322,9,'A09','A09 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.336051','2026-11-04 06:53:41.336051','Khu A · Chờ kiểm tra',NULL,9),(323,9,'A10','A10 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.336567','2026-11-04 06:53:41.336567','Khu A · Chờ kiểm tra',NULL,10),(324,9,'B01','B01 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.337012','2026-11-04 06:53:41.337012','Khu B · Chờ xử lý',NULL,1),(325,9,'B02','B02 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.337807','2026-11-04 06:53:41.337807','Khu B · Chờ xử lý',NULL,2),(326,9,'B03','B03 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.338286','2026-11-04 06:53:41.338286','Khu B · Chờ xử lý',NULL,3),(327,9,'B04','B04 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.339511','2026-11-04 06:53:41.339511','Khu B · Chờ xử lý',NULL,4),(328,9,'B05','B05 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.340409','2026-11-04 06:53:41.340409','Khu B · Chờ xử lý',NULL,5),(329,9,'B06','B06 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.340898','2026-11-04 06:53:41.340898','Khu B · Chờ xử lý',NULL,6),(330,9,'B07','B07 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.341830','2026-11-04 06:53:41.341830','Khu B · Chờ xử lý',NULL,7),(331,9,'B08','B08 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.342343','2026-11-04 06:53:41.342343','Khu B · Chờ xử lý',NULL,8),(332,9,'B09','B09 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.342711','2026-11-04 06:53:41.342711','Khu B · Chờ xử lý',NULL,9),(333,9,'B10','B10 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.343214','2026-11-04 06:53:41.343214','Khu B · Chờ xử lý',NULL,10),(334,9,'C01','C01 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.343741','2026-11-04 06:53:41.343741','Khu C · Chờ trả nhà cung cấp',NULL,1),(335,9,'C02','C02 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.344736','2026-11-04 06:53:41.344736','Khu C · Chờ trả nhà cung cấp',NULL,2),(336,9,'C03','C03 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.345420','2026-11-04 06:53:41.345420','Khu C · Chờ trả nhà cung cấp',NULL,3),(337,9,'C04','C04 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.345932','2026-11-04 06:53:41.345932','Khu C · Chờ trả nhà cung cấp',NULL,4),(338,9,'C05','C05 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.346446','2026-11-04 06:53:41.346446','Khu C · Chờ trả nhà cung cấp',NULL,5),(339,9,'C06','C06 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.347018','2026-11-04 06:53:41.347018','Khu C · Chờ trả nhà cung cấp',NULL,6),(340,9,'C07','C07 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.347588','2026-11-04 06:53:41.347588','Khu C · Chờ trả nhà cung cấp',NULL,7),(341,9,'C08','C08 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.348278','2026-11-04 06:53:41.348278','Khu C · Chờ trả nhà cung cấp',NULL,8),(342,9,'C09','C09 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.348854','2026-11-04 06:53:41.348854','Khu C · Chờ trả nhà cung cấp',NULL,9),(343,9,'C10','C10 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.350475','2026-11-04 06:53:41.350475','Khu C · Chờ trả nhà cung cấp',NULL,10),(344,10,'A01','A01 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.351142','2026-11-04 06:53:41.351142','Khu A · vật tư đóng gói',3,1),(345,10,'A02','A02 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.351781','2026-11-04 06:53:41.351781','Khu A · vật tư đóng gói',3,2),(346,10,'A03','A03 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.352491','2026-11-04 06:53:41.352491','Khu A · vật tư đóng gói',3,3),(347,10,'A04','A04 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.353023','2026-11-04 06:53:41.353023','Khu A · vật tư đóng gói',3,4),(348,10,'A05','A05 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.354081','2026-11-04 06:53:41.354081','Khu A · vật tư đóng gói',3,5),(349,10,'A06','A06 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.354607','2026-11-04 06:53:41.354607','Khu A · vật tư đóng gói',3,6),(350,10,'A07','A07 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.355399','2026-11-04 06:53:41.355399','Khu A · vật tư đóng gói',3,7),(351,10,'A08','A08 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.356983','2026-11-04 06:53:41.356983','Khu A · vật tư đóng gói',3,8),(352,10,'A09','A09 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.358360','2026-11-04 06:53:41.358360','Khu A · vật tư đóng gói',3,9),(353,10,'A10','A10 · Khu A · vật tư đóng gói',1,'2026-11-04 06:53:41.359243','2026-11-04 06:53:41.359243','Khu A · vật tư đóng gói',3,10),(354,10,'B01','B01 · Khu B · bột',1,'2026-11-04 06:53:41.360210','2026-11-04 06:53:41.360210','Khu B · bột',5,1),(355,10,'B02','B02 · Khu B · bột',1,'2026-11-04 06:53:41.361368','2026-11-04 06:53:41.361368','Khu B · bột',5,2),(356,10,'B03','B03 · Khu B · bột',1,'2026-11-04 06:53:41.362073','2026-11-04 06:53:41.362073','Khu B · bột',5,3),(357,10,'B04','B04 · Khu B · bột',1,'2026-11-04 06:53:41.362814','2026-11-04 06:53:41.362814','Khu B · bột',5,4),(358,10,'B05','B05 · Khu B · bột',1,'2026-11-04 06:53:41.363430','2026-11-04 06:53:41.363430','Khu B · bột',5,5),(359,10,'B06','B06 · Khu B · bột',1,'2026-11-04 06:53:41.363843','2026-11-04 06:53:41.363843','Khu B · bột',5,6),(360,10,'B07','B07 · Khu B · bột',1,'2026-11-04 06:53:41.365598','2026-11-04 06:53:41.365598','Khu B · bột',5,7),(361,10,'B08','B08 · Khu B · bột',1,'2026-11-04 06:53:41.366780','2026-11-04 06:53:41.366780','Khu B · bột',5,8),(362,10,'B09','B09 · Khu B · bột',1,'2026-11-04 06:53:41.367464','2026-11-04 06:53:41.367464','Khu B · bột',5,9),(363,10,'B10','B10 · Khu B · bột',1,'2026-11-04 06:53:41.368054','2026-11-04 06:53:41.368054','Khu B · bột',5,10),(364,10,'C01','C01 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.369099','2026-11-04 06:53:41.369099','Khu C · đường và gia vị',6,1),(365,10,'C02','C02 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.370111','2026-11-04 06:53:41.370111','Khu C · đường và gia vị',6,2),(366,10,'C03','C03 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.371224','2026-11-04 06:53:41.371224','Khu C · đường và gia vị',6,3),(367,10,'C04','C04 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.372478','2026-11-04 06:53:41.372478','Khu C · đường và gia vị',6,4),(368,10,'C05','C05 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.373152','2026-11-04 06:53:41.373152','Khu C · đường và gia vị',6,5),(369,10,'C06','C06 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.374634','2026-11-04 06:53:41.374634','Khu C · đường và gia vị',6,6),(370,10,'C07','C07 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.375302','2026-11-04 06:53:41.375302','Khu C · đường và gia vị',6,7),(371,10,'C08','C08 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.375975','2026-11-04 06:53:41.375975','Khu C · đường và gia vị',6,8),(372,10,'C09','C09 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.376659','2026-11-04 06:53:41.376659','Khu C · đường và gia vị',6,9),(373,10,'C10','C10 · Khu C · đường và gia vị',1,'2026-11-04 06:53:41.377321','2026-11-04 06:53:41.377321','Khu C · đường và gia vị',6,10),(374,10,'D01','D01 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.377965','2026-11-04 06:53:41.377965','Khu D · bơ, sữa và trứng',7,1),(375,10,'D02','D02 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.378640','2026-11-04 06:53:41.378640','Khu D · bơ, sữa và trứng',7,2),(376,10,'D03','D03 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.379288','2026-11-04 06:53:41.379288','Khu D · bơ, sữa và trứng',7,3),(377,10,'D04','D04 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.380087','2026-11-04 06:53:41.380087','Khu D · bơ, sữa và trứng',7,4),(378,10,'D05','D05 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.380799','2026-11-04 06:53:41.380799','Khu D · bơ, sữa và trứng',7,5),(379,10,'D06','D06 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.381506','2026-11-04 06:53:41.381506','Khu D · bơ, sữa và trứng',7,6),(380,10,'D07','D07 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.382224','2026-11-04 06:53:41.382224','Khu D · bơ, sữa và trứng',7,7),(381,10,'D08','D08 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.383269','2026-11-04 06:53:41.383269','Khu D · bơ, sữa và trứng',7,8),(382,10,'D09','D09 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.384403','2026-11-04 06:53:41.384403','Khu D · bơ, sữa và trứng',7,9),(383,10,'D10','D10 · Khu D · bơ, sữa và trứng',1,'2026-11-04 06:53:41.385019','2026-11-04 06:53:41.385019','Khu D · bơ, sữa và trứng',7,10),(384,10,'E01','E01 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.386153','2026-11-04 06:53:41.386153','Khu E · men và chất tạo nở',8,1),(385,10,'E02','E02 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.387869','2026-11-04 06:53:41.387869','Khu E · men và chất tạo nở',8,2),(386,10,'E03','E03 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.388465','2026-11-04 06:53:41.388465','Khu E · men và chất tạo nở',8,3),(387,10,'E04','E04 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.389193','2026-11-04 06:53:41.389193','Khu E · men và chất tạo nở',8,4),(388,10,'E05','E05 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.390345','2026-11-04 06:53:41.390345','Khu E · men và chất tạo nở',8,5),(389,10,'E06','E06 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.391156','2026-11-04 06:53:41.391156','Khu E · men và chất tạo nở',8,6),(390,10,'E07','E07 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.391855','2026-11-04 06:53:41.391855','Khu E · men và chất tạo nở',8,7),(391,10,'E08','E08 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.393068','2026-11-04 06:53:41.393068','Khu E · men và chất tạo nở',8,8),(392,10,'E09','E09 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.394221','2026-11-04 06:53:41.394221','Khu E · men và chất tạo nở',8,9),(393,10,'E10','E10 · Khu E · men và chất tạo nở',1,'2026-11-04 06:53:41.396104','2026-11-04 06:53:41.396104','Khu E · men và chất tạo nở',8,10),(394,10,'F01','F01 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.397266','2026-11-04 06:53:41.397266','Khu F · nhân bánh',9,1),(395,10,'F02','F02 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.398326','2026-11-04 06:53:41.398326','Khu F · nhân bánh',9,2),(396,10,'F03','F03 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.399071','2026-11-04 06:53:41.399071','Khu F · nhân bánh',9,3),(397,10,'F04','F04 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.399848','2026-11-04 06:53:41.399848','Khu F · nhân bánh',9,4),(398,10,'F05','F05 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.401084','2026-11-04 06:53:41.401084','Khu F · nhân bánh',9,5),(399,10,'F06','F06 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.401848','2026-11-04 06:53:41.401848','Khu F · nhân bánh',9,6),(400,10,'F07','F07 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.403060','2026-11-04 06:53:41.403060','Khu F · nhân bánh',9,7),(401,10,'F08','F08 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.403823','2026-11-04 06:53:41.403823','Khu F · nhân bánh',9,8),(402,10,'F09','F09 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.404447','2026-11-04 06:53:41.404447','Khu F · nhân bánh',9,9),(403,10,'F10','F10 · Khu F · nhân bánh',1,'2026-11-04 06:53:41.405325','2026-11-04 06:53:41.405325','Khu F · nhân bánh',9,10),(404,10,'G01','G01 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.406344','2026-11-04 06:53:41.406344','Khu G · kem và trang trí',10,1),(405,10,'G02','G02 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.407460','2026-11-04 06:53:41.407460','Khu G · kem và trang trí',10,2),(406,10,'G03','G03 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.408211','2026-11-04 06:53:41.408211','Khu G · kem và trang trí',10,3),(407,10,'G04','G04 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.409166','2026-11-04 06:53:41.409166','Khu G · kem và trang trí',10,4),(408,10,'G05','G05 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.409886','2026-11-04 06:53:41.409886','Khu G · kem và trang trí',10,5),(409,10,'G06','G06 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.410597','2026-11-04 06:53:41.410597','Khu G · kem và trang trí',10,6),(410,10,'G07','G07 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.411511','2026-11-04 06:53:41.411511','Khu G · kem và trang trí',10,7),(411,10,'G08','G08 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.412049','2026-11-04 06:53:41.412049','Khu G · kem và trang trí',10,8),(412,10,'G09','G09 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.413206','2026-11-04 06:53:41.413206','Khu G · kem và trang trí',10,9),(413,10,'G10','G10 · Khu G · kem và trang trí',1,'2026-11-04 06:53:41.414341','2026-11-04 06:53:41.414341','Khu G · kem và trang trí',10,10),(414,11,'A01','A01 · Khu A · bánh mì',1,'2026-11-04 06:53:41.415054','2026-11-04 06:53:41.415054','Khu A · bánh mì',12,1),(415,11,'A02','A02 · Khu A · bánh mì',1,'2026-11-04 06:53:41.416224','2026-11-04 06:53:41.416224','Khu A · bánh mì',12,2),(416,11,'A03','A03 · Khu A · bánh mì',1,'2026-11-04 06:53:41.416886','2026-11-04 06:53:41.416886','Khu A · bánh mì',12,3),(417,11,'A04','A04 · Khu A · bánh mì',1,'2026-11-04 06:53:41.418153','2026-11-04 06:53:41.418153','Khu A · bánh mì',12,4),(418,11,'A05','A05 · Khu A · bánh mì',1,'2026-11-04 06:53:41.419283','2026-11-04 06:53:41.419283','Khu A · bánh mì',12,5),(419,11,'A06','A06 · Khu A · bánh mì',1,'2026-11-04 06:53:41.420150','2026-11-04 06:53:41.420150','Khu A · bánh mì',12,6),(420,11,'A07','A07 · Khu A · bánh mì',1,'2026-11-04 06:53:41.421342','2026-11-04 06:53:41.421342','Khu A · bánh mì',12,7),(421,11,'A08','A08 · Khu A · bánh mì',1,'2026-11-04 06:53:41.422304','2026-11-04 06:53:41.422304','Khu A · bánh mì',12,8),(422,11,'A09','A09 · Khu A · bánh mì',1,'2026-11-04 06:53:41.423043','2026-11-04 06:53:41.423043','Khu A · bánh mì',12,9),(423,11,'A10','A10 · Khu A · bánh mì',1,'2026-11-04 06:53:41.423783','2026-11-04 06:53:41.423783','Khu A · bánh mì',12,10),(424,11,'B01','B01 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.424499','2026-11-04 06:53:41.424499','Khu B · bánh bông lan',13,1),(425,11,'B02','B02 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.425273','2026-11-04 06:53:41.425273','Khu B · bánh bông lan',13,2),(426,11,'B03','B03 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.426930','2026-11-04 06:53:41.426930','Khu B · bánh bông lan',13,3),(427,11,'B04','B04 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.428278','2026-11-04 06:53:41.428278','Khu B · bánh bông lan',13,4),(428,11,'B05','B05 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.429448','2026-11-04 06:53:41.429448','Khu B · bánh bông lan',13,5),(429,11,'B06','B06 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.430159','2026-11-04 06:53:41.430159','Khu B · bánh bông lan',13,6),(430,11,'B07','B07 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.430911','2026-11-04 06:53:41.430911','Khu B · bánh bông lan',13,7),(431,11,'B08','B08 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.431644','2026-11-04 06:53:41.431644','Khu B · bánh bông lan',13,8),(432,11,'B09','B09 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.432359','2026-11-04 06:53:41.432359','Khu B · bánh bông lan',13,9),(433,11,'B10','B10 · Khu B · bánh bông lan',1,'2026-11-04 06:53:41.432946','2026-11-04 06:53:41.432946','Khu B · bánh bông lan',13,10),(434,11,'C01','C01 · Khu C · bánh quy',1,'2026-11-04 06:53:41.433660','2026-11-04 06:53:41.433660','Khu C · bánh quy',14,1),(435,11,'C02','C02 · Khu C · bánh quy',1,'2026-11-04 06:53:41.434367','2026-11-04 06:53:41.434367','Khu C · bánh quy',14,2),(436,11,'C03','C03 · Khu C · bánh quy',1,'2026-11-04 06:53:41.434750','2026-11-04 06:53:41.434750','Khu C · bánh quy',14,3),(437,11,'C04','C04 · Khu C · bánh quy',1,'2026-11-04 06:53:41.435521','2026-11-04 06:53:41.435521','Khu C · bánh quy',14,4),(438,11,'C05','C05 · Khu C · bánh quy',1,'2026-11-04 06:53:41.436236','2026-11-04 06:53:41.436236','Khu C · bánh quy',14,5),(439,11,'C06','C06 · Khu C · bánh quy',1,'2026-11-04 06:53:41.437386','2026-11-04 06:53:41.437386','Khu C · bánh quy',14,6),(440,11,'C07','C07 · Khu C · bánh quy',1,'2026-11-04 06:53:41.438614','2026-11-04 06:53:41.438614','Khu C · bánh quy',14,7),(441,11,'C08','C08 · Khu C · bánh quy',1,'2026-11-04 06:53:41.439260','2026-11-04 06:53:41.439260','Khu C · bánh quy',14,8),(442,11,'C09','C09 · Khu C · bánh quy',1,'2026-11-04 06:53:41.440786','2026-11-04 06:53:41.440786','Khu C · bánh quy',14,9),(443,11,'C10','C10 · Khu C · bánh quy',1,'2026-11-04 06:53:41.441545','2026-11-04 06:53:41.441545','Khu C · bánh quy',14,10),(444,11,'D01','D01 · Khu D · bánh kem',1,'2026-11-04 06:53:41.443244','2026-11-04 06:53:41.443244','Khu D · bánh kem',15,1),(445,11,'D02','D02 · Khu D · bánh kem',1,'2026-11-04 06:53:41.444361','2026-11-04 06:53:41.444361','Khu D · bánh kem',15,2),(446,11,'D03','D03 · Khu D · bánh kem',1,'2026-11-04 06:53:41.445119','2026-11-04 06:53:41.445119','Khu D · bánh kem',15,3),(447,11,'D04','D04 · Khu D · bánh kem',1,'2026-11-04 06:53:41.446326','2026-11-04 06:53:41.446326','Khu D · bánh kem',15,4),(448,11,'D05','D05 · Khu D · bánh kem',1,'2026-11-04 06:53:41.447387','2026-11-04 06:53:41.447387','Khu D · bánh kem',15,5),(449,11,'D06','D06 · Khu D · bánh kem',1,'2026-11-04 06:53:41.448118','2026-11-04 06:53:41.448118','Khu D · bánh kem',15,6),(450,11,'D07','D07 · Khu D · bánh kem',1,'2026-11-04 06:53:41.449227','2026-11-04 06:53:41.449227','Khu D · bánh kem',15,7),(451,11,'D08','D08 · Khu D · bánh kem',1,'2026-11-04 06:53:41.450429','2026-11-04 06:53:41.450429','Khu D · bánh kem',15,8),(452,11,'D09','D09 · Khu D · bánh kem',1,'2026-11-04 06:53:41.451188','2026-11-04 06:53:41.451188','Khu D · bánh kem',15,9),(453,11,'D10','D10 · Khu D · bánh kem',1,'2026-11-04 06:53:41.452960','2026-11-04 06:53:41.452960','Khu D · bánh kem',15,10),(454,11,'E01','E01 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.453983','2026-11-04 06:53:41.453983','Khu E · bánh nhân',16,1),(455,11,'E02','E02 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.454764','2026-11-04 06:53:41.454764','Khu E · bánh nhân',16,2),(456,11,'E03','E03 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.456820','2026-11-04 06:53:41.456820','Khu E · bánh nhân',16,3),(457,11,'E04','E04 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.457477','2026-11-04 06:53:41.457477','Khu E · bánh nhân',16,4),(458,11,'E05','E05 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.458206','2026-11-04 06:53:41.458206','Khu E · bánh nhân',16,5),(459,11,'E06','E06 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.459011','2026-11-04 06:53:41.459011','Khu E · bánh nhân',16,6),(460,11,'E07','E07 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.459599','2026-11-04 06:53:41.459599','Khu E · bánh nhân',16,7),(461,11,'E08','E08 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.460749','2026-11-04 06:53:41.460749','Khu E · bánh nhân',16,8),(462,11,'E09','E09 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.461377','2026-11-04 06:53:41.461377','Khu E · bánh nhân',16,9),(463,11,'E10','E10 · Khu E · bánh nhân',1,'2026-11-04 06:53:41.462004','2026-11-04 06:53:41.462004','Khu E · bánh nhân',16,10),(464,12,'A01','A01 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.463041','2026-11-04 06:53:41.463041','Khu A · Chờ kiểm tra',NULL,1),(465,12,'A02','A02 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.463765','2026-11-04 06:53:41.463765','Khu A · Chờ kiểm tra',NULL,2),(466,12,'A03','A03 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.464685','2026-11-04 06:53:41.464685','Khu A · Chờ kiểm tra',NULL,3),(467,12,'A04','A04 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.465260','2026-11-04 06:53:41.465260','Khu A · Chờ kiểm tra',NULL,4),(468,12,'A05','A05 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.465975','2026-11-04 06:53:41.465975','Khu A · Chờ kiểm tra',NULL,5),(469,12,'A06','A06 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.467229','2026-11-04 06:53:41.467229','Khu A · Chờ kiểm tra',NULL,6),(470,12,'A07','A07 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.467927','2026-11-04 06:53:41.467927','Khu A · Chờ kiểm tra',NULL,7),(471,12,'A08','A08 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.468823','2026-11-04 06:53:41.468823','Khu A · Chờ kiểm tra',NULL,8),(472,12,'A09','A09 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.469376','2026-11-04 06:53:41.469376','Khu A · Chờ kiểm tra',NULL,9),(473,12,'A10','A10 · Khu A · Chờ kiểm tra',1,'2026-11-04 06:53:41.469873','2026-11-04 06:53:41.469873','Khu A · Chờ kiểm tra',NULL,10),(474,12,'B01','B01 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.470662','2026-11-04 06:53:41.470662','Khu B · Chờ xử lý',NULL,1),(475,12,'B02','B02 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.471359','2026-11-04 06:53:41.471359','Khu B · Chờ xử lý',NULL,2),(476,12,'B03','B03 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.471754','2026-11-04 06:53:41.471754','Khu B · Chờ xử lý',NULL,3),(477,12,'B04','B04 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.472480','2026-11-04 06:53:41.472480','Khu B · Chờ xử lý',NULL,4),(478,12,'B05','B05 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.473330','2026-11-04 06:53:41.473330','Khu B · Chờ xử lý',NULL,5),(479,12,'B06','B06 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.473879','2026-11-04 06:53:41.473879','Khu B · Chờ xử lý',NULL,6),(480,12,'B07','B07 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.474451','2026-11-04 06:53:41.474451','Khu B · Chờ xử lý',NULL,7),(481,12,'B08','B08 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.474836','2026-11-04 06:53:41.474836','Khu B · Chờ xử lý',NULL,8),(482,12,'B09','B09 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.475352','2026-11-04 06:53:41.475352','Khu B · Chờ xử lý',NULL,9),(483,12,'B10','B10 · Khu B · Chờ xử lý',1,'2026-11-04 06:53:41.476072','2026-11-04 06:53:41.476072','Khu B · Chờ xử lý',NULL,10),(484,12,'C01','C01 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.476594','2026-11-04 06:53:41.476594','Khu C · Chờ trả nhà cung cấp',NULL,1),(485,12,'C02','C02 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.477250','2026-11-04 06:53:41.477250','Khu C · Chờ trả nhà cung cấp',NULL,2),(486,12,'C03','C03 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.477907','2026-11-04 06:53:41.477907','Khu C · Chờ trả nhà cung cấp',NULL,3),(487,12,'C04','C04 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.478363','2026-11-04 06:53:41.478363','Khu C · Chờ trả nhà cung cấp',NULL,4),(488,12,'C05','C05 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.478859','2026-11-04 06:53:41.478859','Khu C · Chờ trả nhà cung cấp',NULL,5),(489,12,'C06','C06 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.479635','2026-11-04 06:53:41.479635','Khu C · Chờ trả nhà cung cấp',NULL,6),(490,12,'C07','C07 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.480181','2026-11-04 06:53:41.480181','Khu C · Chờ trả nhà cung cấp',NULL,7),(491,12,'C08','C08 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.480841','2026-11-04 06:53:41.480841','Khu C · Chờ trả nhà cung cấp',NULL,8),(492,12,'C09','C09 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.481505','2026-11-04 06:53:41.481505','Khu C · Chờ trả nhà cung cấp',NULL,9),(493,12,'C10','C10 · Khu C · Chờ trả nhà cung cấp',1,'2026-11-04 06:53:41.482099','2026-11-04 06:53:41.482099','Khu C · Chờ trả nhà cung cấp',NULL,10);
/*!40000 ALTER TABLE `ViTriKho` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `Xuong`
--

DROP TABLE IF EXISTS `Xuong`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `Xuong` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `Ma` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `Ten` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `DiaChi` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ConHoatDong` tinyint(1) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_Xuong_1` (`Ma`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `Xuong`
--

LOCK TABLES `Xuong` WRITE;
/*!40000 ALTER TABLE `Xuong` DISABLE KEYS */;
INSERT INTO `Xuong` VALUES (1,'XUONG-01','Xưởng ahtor',NULL,1,'2026-11-04 06:53:41.494032','2026-11-04 06:53:41.494032'),(2,'XUONG-02','Xưởng edxn','Địa chỉ xưởng mẫu',1,'2026-11-04 06:53:41.495231','2026-11-04 06:53:41.495231'),(5,'XUONG-03','Xưởng trnvnth',NULL,1,'2026-11-04 06:53:41.496003','2026-11-04 06:53:41.496003');
/*!40000 ALTER TABLE `Xuong` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `YeuCauChongLap`
--

DROP TABLE IF EXISTS `YeuCauChongLap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `YeuCauChongLap` (
  `MaBanGhi` bigint unsigned NOT NULL AUTO_INCREMENT,
  `MaNguoiDung` bigint unsigned NOT NULL,
  `ThaoTac` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `KhoaChongLap` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaBamYeuCau` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `MaPhanHoi` smallint NOT NULL,
  `NoiDungPhanHoi` json NOT NULL,
  `HetHanLuc` datetime(6) NOT NULL,
  `NgayTao` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  `NgayCapNhat` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),
  PRIMARY KEY (`MaBanGhi`),
  UNIQUE KEY `DuyNhat_YeuCauChongLap_1` (`MaNguoiDung`,`ThaoTac`,`KhoaChongLap`),
  CONSTRAINT `KhoaNgoai_YeuCauChongLap_MaNguoiDung` FOREIGN KEY (`MaNguoiDung`) REFERENCES `NguoiDung` (`MaBanGhi`) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=66 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `YeuCauChongLap`
--

LOCK TABLES `YeuCauChongLap` WRITE;
/*!40000 ALTER TABLE `YeuCauChongLap` DISABLE KEYS */;
INSERT INTO `YeuCauChongLap` VALUES (44,10,'production-plan-review','e22b578f-3fb6-4406-86a6-b57284b38b45','013bbc48e906ebba961c91a7c5a12a7cf9d0091b528c61c88387d933a687669a',200,'{\"id\": \"4\", \"code\": \"KHSX-KHACHHANG-01\", \"note\": null, \"status\": \"APPROVED\", \"actions\": [], \"details\": [{\"id\": \"24\", \"item_id\": \"44\", \"quantity\": \"100.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-04T07:08:43.043Z\", \"updated_at\": \"2026-11-04T07:08:43.043Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"4\"}, {\"id\": \"25\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"26\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"10.000\", \"required_quantity\": \"11.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"6.000\"}, {\"id\": \"27\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"10.000\", \"required_quantity\": \"11.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"28\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"52.000\"}, {\"id\": \"29\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-04T07:08:43.045Z\", \"updated_at\": \"2026-11-04T07:08:43.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"15.000\", \"required_quantity\": \"16.500\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"14.500\"}, {\"id\": \"30\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-04T07:08:43.045Z\", \"updated_at\": \"2026-11-04T07:08:43.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"100.000\"}, {\"id\": \"31\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-04T07:08:43.045Z\", \"updated_at\": \"2026-11-04T07:08:43.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"98.000\"}], \"outputs\": [{\"id\": \"24\", \"item_id\": \"44\", \"quantity\": \"100.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-04T07:08:43.043Z\", \"updated_at\": \"2026-11-04T07:08:43.043Z\", \"production_plan_id\": \"4\"}], \"version\": 2, \"end_date\": \"2026-11-30\", \"materials\": [{\"id\": \"25\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"26\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"10.000\", \"required_quantity\": \"11.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"6.000\"}, {\"id\": \"27\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"10.000\", \"required_quantity\": \"11.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"28\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-04T07:08:43.044Z\", \"updated_at\": \"2026-11-04T07:08:43.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"52.000\"}, {\"id\": \"29\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-04T07:08:43.045Z\", \"updated_at\": \"2026-11-04T07:08:43.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"15.000\", \"required_quantity\": \"16.500\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"14.500\"}, {\"id\": \"30\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-04T07:08:43.045Z\", \"updated_at\": \"2026-11-04T07:08:43.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"100.000\"}, {\"id\": \"31\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-04T07:08:43.045Z\", \"updated_at\": \"2026-11-04T07:08:43.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"4\", \"estimated_shortage_quantity\": \"98.000\"}], \"created_at\": \"2026-11-04T07:08:43.042Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-05\", \"updated_at\": \"2026-11-04T07:08:51.406Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"44\", \"quantity\": \"100.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\"}], \"order_total\": \"25000000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-01\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"1\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"1\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"nha trang\", \"customer_order_id\": \"7\", \"customer_order_code\": \"DH-KHACHHANG-01\", \"latest_delivery_date\": \"2026-11-30\", \"customer_order_status\": \"APPROVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-01\"}','2026-11-05 07:08:51.401414','2026-11-04 07:08:51.401414','2026-11-04 07:08:51.410543'),(45,10,'business-plan-review','97980e07-1f83-4cda-bbc6-ab5144859dff','8e754d7605d522ed763a3c12bc07c658c6d0733935c8179bb4ba8c798bc6f4d0',200,'{\"id\": \"91\", \"code\": \"KHMUA-NOIBO-28\", \"note\": null, \"type\": \"PURCHASE\", \"lines\": [{\"id\": \"97\", \"item_id\": \"3\", \"quantity\": \"6.000\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-04T07:09:29.433Z\", \"unit_price\": \"22000.0000\", \"updated_at\": \"2026-11-04T07:09:29.433Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"supplier_name\": \"Nguyên liệu Tâm Anh\", \"shelf_life_days\": 365}], \"unit_price\": \"22000.0000\", \"max_unit_price\": \"22000.0000\", \"min_unit_price\": \"22000.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"supplier_name\": \"Nguyên liệu Tâm Anh\", \"shelf_life_days\": 365}], \"unit_price\": \"22000.0000\", \"max_unit_price\": \"22000.0000\", \"min_unit_price\": \"22000.0000\"}, \"business_plan_id\": \"91\"}, {\"id\": \"98\", \"item_id\": \"30\", \"quantity\": \"52.000\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-04T07:09:29.434Z\", \"unit_price\": \"140000.0000\", \"updated_at\": \"2026-11-04T07:09:29.434Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"140000.0000\", \"supplier_id\": \"2\", \"supplier_name\": \"Thực phẩm Xuân Hoài\", \"shelf_life_days\": 30}, {\"unit_price\": \"140000.0000\", \"supplier_id\": \"3\", \"supplier_name\": \"Nguyên liệu Minh Châu\", \"shelf_life_days\": 30}], \"unit_price\": \"140000.0000\", \"max_unit_price\": \"140000.0000\", \"min_unit_price\": \"140000.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"140000.0000\", \"supplier_id\": \"2\", \"supplier_name\": \"Thực phẩm Xuân Hoài\", \"shelf_life_days\": 30}, {\"unit_price\": \"140000.0000\", \"supplier_id\": \"3\", \"supplier_name\": \"Nguyên liệu Minh Châu\", \"shelf_life_days\": 30}], \"unit_price\": \"140000.0000\", \"max_unit_price\": \"140000.0000\", \"min_unit_price\": \"140000.0000\"}, \"business_plan_id\": \"91\"}, {\"id\": \"99\", \"item_id\": \"28\", \"quantity\": \"14.500\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-04T07:09:29.434Z\", \"unit_price\": \"150000.0000\", \"updated_at\": \"2026-11-04T07:09:29.434Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"150000.0000\", \"supplier_id\": \"3\", \"supplier_name\": \"Nguyên liệu Minh Châu\", \"shelf_life_days\": 90}], \"unit_price\": \"150000.0000\", \"max_unit_price\": \"150000.0000\", \"min_unit_price\": \"150000.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"150000.0000\", \"supplier_id\": \"3\", \"supplier_name\": \"Nguyên liệu Minh Châu\", \"shelf_life_days\": 90}], \"unit_price\": \"150000.0000\", \"max_unit_price\": \"150000.0000\", \"min_unit_price\": \"150000.0000\"}, \"business_plan_id\": \"91\"}, {\"id\": \"100\", \"item_id\": \"35\", \"quantity\": \"100.000\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-04T07:09:29.434Z\", \"unit_price\": \"3500.0000\", \"updated_at\": \"2026-11-04T07:09:29.434Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"3500.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"3500.0000\", \"max_unit_price\": \"3500.0000\", \"min_unit_price\": \"3500.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"3500.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"3500.0000\", \"max_unit_price\": \"3500.0000\", \"min_unit_price\": \"3500.0000\"}, \"business_plan_id\": \"91\"}, {\"id\": \"101\", \"item_id\": \"8\", \"quantity\": \"98.000\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-04T07:09:29.434Z\", \"unit_price\": \"5000.0000\", \"updated_at\": \"2026-11-04T07:09:29.434Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"5000.0000\", \"max_unit_price\": \"5000.0000\", \"min_unit_price\": \"5000.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"5000.0000\", \"max_unit_price\": \"5000.0000\", \"min_unit_price\": \"5000.0000\"}, \"business_plan_id\": \"91\"}], \"status\": \"APPROVED\", \"actions\": [], \"version\": 2, \"created_at\": \"2026-11-04T07:09:29.432Z\", \"created_by\": \"3\", \"updated_at\": \"2026-11-04T07:09:39.082Z\", \"MaBienBanBu\": null, \"customer_id\": null, \"reviewed_at\": \"2026-11-04T07:09:39.082Z\", \"reviewed_by\": \"10\", \"supplier_id\": null, \"planned_date\": \"2026-11-05\", \"total_amount\": \"10427000.0000\", \"rejection_reason\": null, \"customer_order_id\": null, \"source_request_id\": null, \"finished_report_id\": null, \"production_plan_id\": \"4\", \"production_report_id\": \"2\"}','2026-11-05 07:09:39.070084','2026-11-04 07:09:39.070084','2026-11-04 07:09:39.084834'),(46,5,'stock-dispatch','b920ed70-7260-4840-86c7-8e8bcec2fc54','33982cc9f3b98a5ba6256f8be90dc967e2ae09264e31a16e8c7fc37172113cd2',200,'{\"tasks\": [{\"id\": \"9\", \"code\": \"CV-XUAT-AHTOR-001\", \"assignee_id\": \"12\"}, {\"id\": \"10\", \"code\": \"CV-XUAT-AHTOR-002\", \"assignee_id\": \"6\"}], \"version\": 3, \"request_id\": \"93\"}','2026-11-05 07:12:40.129134','2026-11-04 07:12:40.129134','2026-11-04 07:12:40.152771'),(47,5,'stock-dispatch','226c16c8-b816-455b-ba15-dc4902271061','d3945b5c8aa3885d8ffc274931b24aab32a4be82086cfa3168c57443a3d32003',200,'{\"tasks\": [{\"id\": \"11\", \"code\": \"CV-XUAT-AHTOR-003\", \"assignee_id\": \"12\"}, {\"id\": \"12\", \"code\": \"CV-XUAT-AHTOR-004\", \"assignee_id\": \"6\"}], \"version\": 4, \"request_id\": \"93\"}','2026-11-05 07:12:45.520927','2026-11-04 07:12:45.520927','2026-11-04 07:12:45.540379'),(48,5,'stock-dispatch','f508b255-536a-4b1b-add3-772026e4ce36','7f2e9989d2445ac68587d40dc685aebb5508ce0ee202828bba55830236c4d19a',200,'{\"tasks\": [{\"id\": \"13\", \"code\": \"CV-NHAP-AHTOR-001\", \"assignee_id\": \"6\"}], \"version\": 2, \"request_id\": \"92\"}','2026-11-05 07:19:56.296442','2026-11-04 07:19:56.296442','2026-11-04 07:19:56.318021'),(49,5,'stock-dispatch','4268dcba-55a6-4d06-a468-ee87d365adbc','61b44166211e385148dde082018d2b886df0e367235b0273d45c8ac59a452717',200,'{\"tasks\": [{\"id\": \"11\", \"code\": \"CV-XUAT-AHTOR-003\", \"assignee_id\": \"12\"}, {\"id\": \"12\", \"code\": \"CV-XUAT-AHTOR-004\", \"assignee_id\": \"6\"}], \"version\": 4, \"request_id\": \"93\"}','2026-11-05 07:20:11.981269','2026-11-04 07:20:11.981269','2026-11-04 07:20:11.996300'),(50,10,'production-plan-review','67af2f10-71dd-4eae-b1c5-635f29fbffcd','c6fe36a742ef7bca2bbae7b64898f1a007c6a63880a8317da810ab3c8364f77d',200,'{\"id\": \"5\", \"code\": \"KHSX-KHACHHANG-04\", \"note\": null, \"status\": \"APPROVED\", \"actions\": [], \"details\": [{\"id\": \"32\", \"item_id\": \"11\", \"quantity\": \"10.000\", \"item_code\": \"TP-004\", \"item_name\": \"Bánh nhân đậu đỏ\", \"created_at\": \"2026-11-04T08:24:23.287Z\", \"updated_at\": \"2026-11-04T08:24:23.287Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"5\"}, {\"id\": \"33\", \"item_id\": \"10\", \"quantity\": \"10.000\", \"item_code\": \"TP-003\", \"item_name\": \"Bánh quy chocolate\", \"created_at\": \"2026-11-04T08:24:23.287Z\", \"updated_at\": \"2026-11-04T08:24:23.287Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"5\"}, {\"id\": \"34\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"2.200\", \"required_quantity\": \"2.420\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"35\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"0.650\", \"required_quantity\": \"0.715\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.715\"}, {\"id\": \"36\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"0.650\", \"required_quantity\": \"0.715\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"37\", \"item_id\": \"5\", \"item_code\": \"PK-001\", \"item_name\": \"Trứng gà\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"5.000\", \"required_quantity\": \"5.500\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"38\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"22.000\"}], \"outputs\": [{\"id\": \"32\", \"item_id\": \"11\", \"quantity\": \"10.000\", \"item_code\": \"TP-004\", \"item_name\": \"Bánh nhân đậu đỏ\", \"created_at\": \"2026-11-04T08:24:23.287Z\", \"updated_at\": \"2026-11-04T08:24:23.287Z\", \"production_plan_id\": \"5\"}, {\"id\": \"33\", \"item_id\": \"10\", \"quantity\": \"10.000\", \"item_code\": \"TP-003\", \"item_name\": \"Bánh quy chocolate\", \"created_at\": \"2026-11-04T08:24:23.287Z\", \"updated_at\": \"2026-11-04T08:24:23.287Z\", \"production_plan_id\": \"5\"}], \"version\": 2, \"end_date\": \"2026-11-24\", \"materials\": [{\"id\": \"34\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"2.200\", \"required_quantity\": \"2.420\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"35\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"0.650\", \"required_quantity\": \"0.715\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.715\"}, {\"id\": \"36\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"0.650\", \"required_quantity\": \"0.715\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"37\", \"item_id\": \"5\", \"item_code\": \"PK-001\", \"item_name\": \"Trứng gà\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"5.000\", \"required_quantity\": \"5.500\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"38\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-04T08:24:23.291Z\", \"updated_at\": \"2026-11-04T08:24:23.291Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"5\", \"estimated_shortage_quantity\": \"22.000\"}], \"created_at\": \"2026-11-04T08:24:23.286Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-17\", \"updated_at\": \"2026-11-04T08:24:31.109Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"11\", \"quantity\": \"10.000\", \"item_code\": \"TP-004\", \"item_name\": \"Bánh nhân đậu đỏ\", \"unit_price\": \"18000.0000\"}, {\"note\": null, \"item_id\": \"10\", \"quantity\": \"10.000\", \"item_code\": \"TP-003\", \"item_name\": \"Bánh quy chocolate\", \"unit_price\": \"50000.0000\"}], \"order_total\": \"680000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-04\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"1\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"4\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"nha trang\", \"customer_order_id\": \"10\", \"customer_order_code\": \"DH-KHACHHANG-04\", \"latest_delivery_date\": \"2026-11-30\", \"customer_order_status\": \"APPROVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-04\"}','2026-11-05 08:24:31.097455','2026-11-04 08:24:31.097455','2026-11-04 08:24:31.117065'),(51,10,'business-plan-review','191eae55-6ede-47cb-ba02-4f76ace5b486','f575eb2da8415eb517ad8a741209716b2f14db8c89dc00d2d8c6238794d10de6',200,'{\"id\": \"92\", \"code\": \"KHMUA-NOIBO-29\", \"note\": null, \"type\": \"PURCHASE\", \"lines\": [{\"id\": \"102\", \"item_id\": \"3\", \"quantity\": \"0.715\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-04T08:25:14.886Z\", \"unit_price\": \"22000.0000\", \"updated_at\": \"2026-11-04T08:25:14.886Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"supplier_name\": \"Nguyên liệu Tâm Anh\", \"shelf_life_days\": 365}], \"unit_price\": \"22000.0000\", \"max_unit_price\": \"22000.0000\", \"min_unit_price\": \"22000.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"22000.0000\", \"supplier_id\": \"1\", \"supplier_name\": \"Nguyên liệu Tâm Anh\", \"shelf_life_days\": 365}], \"unit_price\": \"22000.0000\", \"max_unit_price\": \"22000.0000\", \"min_unit_price\": \"22000.0000\"}, \"business_plan_id\": \"92\"}, {\"id\": \"103\", \"item_id\": \"8\", \"quantity\": \"22.000\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-04T08:25:14.886Z\", \"unit_price\": \"5000.0000\", \"updated_at\": \"2026-11-04T08:25:14.886Z\", \"price_estimate\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"5000.0000\", \"max_unit_price\": \"5000.0000\", \"min_unit_price\": \"5000.0000\"}, \"BangGiaUocLuong\": {\"method\": \"SUPPLIER_AVERAGE\", \"offers\": [{\"unit_price\": \"5000.0000\", \"supplier_id\": \"4\", \"supplier_name\": \"Bao bì An Phúc\", \"shelf_life_days\": 730}], \"unit_price\": \"5000.0000\", \"max_unit_price\": \"5000.0000\", \"min_unit_price\": \"5000.0000\"}, \"business_plan_id\": \"92\"}], \"status\": \"APPROVED\", \"actions\": [], \"version\": 2, \"created_at\": \"2026-11-04T08:25:14.885Z\", \"created_by\": \"3\", \"updated_at\": \"2026-11-04T08:25:43.440Z\", \"MaBienBanBu\": null, \"customer_id\": null, \"reviewed_at\": \"2026-11-04T08:25:43.440Z\", \"reviewed_by\": \"10\", \"supplier_id\": null, \"planned_date\": \"2026-11-06\", \"total_amount\": \"125730.0000\", \"rejection_reason\": null, \"customer_order_id\": null, \"source_request_id\": null, \"finished_report_id\": null, \"production_plan_id\": \"5\", \"production_report_id\": \"3\"}','2026-11-05 08:25:43.428476','2026-11-04 08:25:43.428476','2026-11-04 08:25:43.442294'),(52,5,'stock-dispatch','ebcce5b6-bf2d-401c-af3b-2627194b1e95','b82c008d4cd44e09ecd8816122612f41835ef6a391ed6709e20cc4770fc0fb75',200,'{\"tasks\": [{\"id\": \"15\", \"code\": \"CV-NHAP-AHTOR-002\", \"assignee_id\": \"6\"}], \"version\": 3, \"request_id\": \"94\"}','2026-11-05 08:53:38.141316','2026-11-04 08:53:38.141316','2026-11-04 08:53:38.165234'),(53,5,'stock-dispatch','648caac9-2e78-4488-b029-b4ed7c2de2e7','2410d84560f91d1cf5b7e0020c037aea0249c03aad31f0430bbceab56d4500d7',200,'{\"tasks\": [{\"id\": \"16\", \"code\": \"CV-XUAT-AHTOR-005\", \"assignee_id\": \"6\"}], \"version\": 2, \"request_id\": \"95\"}','2026-11-05 08:54:31.552929','2026-11-04 08:54:31.552929','2026-11-04 08:54:31.593538'),(54,5,'stock-dispatch','ead766e7-1fcb-4671-8e4c-e3c7221e3a66','7eb49694f3b0deded41d1b07f6b8ecf11aba9c5396b865a1b8c360db4bc9b368',200,'{\"tasks\": [{\"id\": \"17\", \"code\": \"CV-XUAT-AHTOR-006\", \"assignee_id\": \"12\"}, {\"id\": \"18\", \"code\": \"CV-XUAT-AHTOR-007\", \"assignee_id\": \"6\"}], \"version\": 3, \"request_id\": \"95\"}','2026-11-05 08:54:50.311475','2026-11-04 08:54:50.311475','2026-11-04 08:54:50.345376'),(55,2,'customer-order-create','ab69b5bc-cc78-4084-8d38-02abf7d59232','22661b74a25a6d4fd15fbe08c4d7e396b25910da7a43616c41e575d53f565765',200,'11','2026-11-25 09:21:54.439461','2026-11-24 09:21:54.439461','2026-11-24 09:21:54.476363'),(56,2,'http:/api/v1/customer-orders','ab69b5bc-cc78-4084-8d38-02abf7d59232','22661b74a25a6d4fd15fbe08c4d7e396b25910da7a43616c41e575d53f565765',201,'{\"data\": {\"id\": \"11\", \"code\": \"DH-KHACHHANG-05\", \"note\": null, \"lines\": [{\"id\": \"13\", \"unit\": \"cái\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\", \"total_amount\": \"1800000.0000\", \"customer_order_id\": \"11\"}, {\"id\": \"14\", \"unit\": \"cái\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\", \"total_amount\": \"12500000.0000\", \"customer_order_id\": \"11\"}], \"status\": \"SUBMITTED\", \"actions\": [\"edit\"], \"version\": 1, \"created_at\": \"2026-11-24T09:21:54.466Z\", \"updated_at\": \"2026-11-24T09:21:54.466Z\", \"customer_id\": \"1\", \"received_at\": null, \"received_by\": null, \"reviewed_at\": null, \"reviewed_by\": null, \"display_code\": \"DH-KHACHHANG-05\", \"quoted_total\": \"14300000.0000\", \"customer_name\": \"Khách hàng\", \"order_sequence\": \"5\", \"delivery_street\": \"12 trần quý cáp\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"rejection_reason\": null, \"delivery_ward_code\": 22366, \"latest_delivery_date\": \"2026-12-30\", \"delivery_province_code\": 56}, \"meta\": {\"request_id\": \"ddb128bf-269e-4ed0-af4a-810ff55a5390\"}}','2026-11-25 09:21:54.480831','2026-11-24 09:21:54.480831','2026-11-24 09:21:54.480831'),(57,3,'http:/api/v1/customer-orders/11/receive','38696296-bc2b-47d4-b6c3-a7dc86f6ecd5','2430f1a2ad2982d0067885488a4c89e21ad1d7c83b115ba8f1b20acc88dfaea8',200,'{\"data\": {\"id\": \"11\", \"code\": \"DH-KHACHHANG-05\", \"note\": null, \"lines\": [{\"id\": \"13\", \"unit\": \"cái\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\", \"total_amount\": \"1800000.0000\", \"customer_order_id\": \"11\"}, {\"id\": \"14\", \"unit\": \"cái\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\", \"total_amount\": \"12500000.0000\", \"customer_order_id\": \"11\"}], \"status\": \"RECEIVED\", \"actions\": [], \"version\": 2, \"created_at\": \"2026-11-24T09:21:54.466Z\", \"updated_at\": \"2026-11-24T09:24:45.208Z\", \"customer_id\": \"1\", \"received_at\": \"2026-11-24T09:24:45.208Z\", \"received_by\": \"3\", \"reviewed_at\": null, \"reviewed_by\": null, \"display_code\": \"DH-KHACHHANG-05\", \"quoted_total\": \"14300000.0000\", \"customer_name\": \"Khách hàng\", \"order_sequence\": \"5\", \"delivery_street\": \"12 trần quý cáp\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"production_plans\": [], \"rejection_reason\": null, \"delivery_ward_code\": 22366, \"latest_delivery_date\": \"2026-12-30\", \"delivery_province_code\": 56}, \"meta\": {\"request_id\": \"6089f6eb-9787-4c19-a1b4-7cce937fd86b\"}}','2026-11-25 09:24:45.219581','2026-11-24 09:24:45.219581','2026-11-24 09:24:45.219581'),(58,3,'http:/api/v1/production-plans','58850dcf-1503-4cb5-85f0-4254bff9076c','fa1f10b2b032244ebd28e96b616b368869b8f40a16fd92f97476c9d292025a22',201,'{\"data\": {\"id\": \"6\", \"code\": \"KHSX-KHACHHANG-05\", \"note\": null, \"status\": \"DRAFT\", \"actions\": [\"edit\", \"cancel\"], \"details\": [{\"id\": \"39\", \"item_id\": \"46\", \"quantity\": \"105.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:27:11.674Z\", \"updated_at\": \"2026-11-24T09:27:11.674Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"6\"}, {\"id\": \"40\", \"item_id\": \"44\", \"quantity\": \"55.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:27:11.677Z\", \"updated_at\": \"2026-11-24T09:27:11.677Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"6\"}, {\"id\": \"41\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:27:11.682Z\", \"updated_at\": \"2026-11-24T09:27:11.682Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"21.500\", \"required_quantity\": \"23.650\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"42\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:27:11.682Z\", \"updated_at\": \"2026-11-24T09:27:11.682Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"8.125\", \"required_quantity\": \"8.938\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"8.938\"}, {\"id\": \"43\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:27:11.682Z\", \"updated_at\": \"2026-11-24T09:27:11.682Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"8.125\", \"required_quantity\": \"8.938\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"44\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:27:11.683Z\", \"updated_at\": \"2026-11-24T09:27:11.683Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.300\", \"required_quantity\": \"6.930\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"3.930\"}, {\"id\": \"45\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:27:11.683Z\", \"updated_at\": \"2026-11-24T09:27:11.683Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"105.000\", \"required_quantity\": \"115.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"95.500\"}, {\"id\": \"46\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:27:11.683Z\", \"updated_at\": \"2026-11-24T09:27:11.683Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"27.500\", \"required_quantity\": \"30.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"30.250\"}, {\"id\": \"47\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:27:11.684Z\", \"updated_at\": \"2026-11-24T09:27:11.684Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"8.250\", \"required_quantity\": \"9.075\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"9.075\"}, {\"id\": \"48\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:27:11.684Z\", \"updated_at\": \"2026-11-24T09:27:11.684Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"55.000\", \"required_quantity\": \"60.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"60.500\"}, {\"id\": \"49\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:27:11.684Z\", \"updated_at\": \"2026-11-24T09:27:11.684Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"55.000\", \"required_quantity\": \"60.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"60.500\"}], \"outputs\": [{\"id\": \"39\", \"item_id\": \"46\", \"quantity\": \"105.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:27:11.674Z\", \"updated_at\": \"2026-11-24T09:27:11.674Z\", \"production_plan_id\": \"6\"}, {\"id\": \"40\", \"item_id\": \"44\", \"quantity\": \"55.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:27:11.677Z\", \"updated_at\": \"2026-11-24T09:27:11.677Z\", \"production_plan_id\": \"6\"}], \"version\": 1, \"end_date\": \"2026-12-26\", \"materials\": [{\"id\": \"41\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:27:11.682Z\", \"updated_at\": \"2026-11-24T09:27:11.682Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"21.500\", \"required_quantity\": \"23.650\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"42\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:27:11.682Z\", \"updated_at\": \"2026-11-24T09:27:11.682Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"8.125\", \"required_quantity\": \"8.938\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"8.938\"}, {\"id\": \"43\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:27:11.682Z\", \"updated_at\": \"2026-11-24T09:27:11.682Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"8.125\", \"required_quantity\": \"8.938\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"44\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:27:11.683Z\", \"updated_at\": \"2026-11-24T09:27:11.683Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.300\", \"required_quantity\": \"6.930\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"3.930\"}, {\"id\": \"45\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:27:11.683Z\", \"updated_at\": \"2026-11-24T09:27:11.683Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"105.000\", \"required_quantity\": \"115.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"95.500\"}, {\"id\": \"46\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:27:11.683Z\", \"updated_at\": \"2026-11-24T09:27:11.683Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"27.500\", \"required_quantity\": \"30.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"30.250\"}, {\"id\": \"47\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:27:11.684Z\", \"updated_at\": \"2026-11-24T09:27:11.684Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"8.250\", \"required_quantity\": \"9.075\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"9.075\"}, {\"id\": \"48\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:27:11.684Z\", \"updated_at\": \"2026-11-24T09:27:11.684Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"55.000\", \"required_quantity\": \"60.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"60.500\"}, {\"id\": \"49\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:27:11.684Z\", \"updated_at\": \"2026-11-24T09:27:11.684Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"55.000\", \"required_quantity\": \"60.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"60.500\"}], \"created_at\": \"2026-11-24T09:27:11.672Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-29\", \"updated_at\": \"2026-11-24T09:27:11.672Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\"}, {\"note\": null, \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\"}], \"order_total\": \"14300000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-05\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"1\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"customer_order_id\": \"11\", \"customer_order_code\": \"DH-KHACHHANG-05\", \"latest_delivery_date\": \"2026-12-30\", \"customer_order_status\": \"RECEIVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-05\"}, \"meta\": {\"request_id\": \"854fc9dc-2910-4fe3-a76c-80c6776bd3b0\"}}','2026-11-25 09:27:11.699449','2026-11-24 09:27:11.699449','2026-11-24 09:27:11.699449'),(59,3,'http:/api/v1/production-plans/6/cancel','fc8765a6-d591-47db-8a0a-a1143caa20ba','9af23cea10a478f3bb916ff35c07a36debe444adf9b56814ab63861ec674ab8b',200,'{\"data\": {\"id\": \"6\", \"code\": \"KHSX-KHACHHANG-05\", \"note\": null, \"status\": \"CANCELLED\", \"actions\": [], \"details\": [{\"id\": \"61\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:29:14.043Z\", \"updated_at\": \"2026-11-24T09:29:14.043Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"6\"}, {\"id\": \"62\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:29:14.043Z\", \"updated_at\": \"2026-11-24T09:29:14.043Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"6\"}, {\"id\": \"63\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:29:14.044Z\", \"updated_at\": \"2026-11-24T09:29:14.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"64\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"65\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"66\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"67\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"68\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"69\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:29:14.046Z\", \"updated_at\": \"2026-11-24T09:29:14.046Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"70\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:29:14.046Z\", \"updated_at\": \"2026-11-24T09:29:14.046Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"71\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:29:14.046Z\", \"updated_at\": \"2026-11-24T09:29:14.046Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"55.000\"}], \"outputs\": [{\"id\": \"61\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:29:14.043Z\", \"updated_at\": \"2026-11-24T09:29:14.043Z\", \"production_plan_id\": \"6\"}, {\"id\": \"62\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:29:14.043Z\", \"updated_at\": \"2026-11-24T09:29:14.043Z\", \"production_plan_id\": \"6\"}], \"version\": 4, \"end_date\": \"2026-12-26\", \"materials\": [{\"id\": \"63\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:29:14.044Z\", \"updated_at\": \"2026-11-24T09:29:14.044Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"64\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"65\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"66\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"67\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"68\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:29:14.045Z\", \"updated_at\": \"2026-11-24T09:29:14.045Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"69\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:29:14.046Z\", \"updated_at\": \"2026-11-24T09:29:14.046Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"70\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:29:14.046Z\", \"updated_at\": \"2026-11-24T09:29:14.046Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"71\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:29:14.046Z\", \"updated_at\": \"2026-11-24T09:29:14.046Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"6\", \"estimated_shortage_quantity\": \"55.000\"}], \"created_at\": \"2026-11-24T09:27:11.672Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-29\", \"updated_at\": \"2026-11-24T09:29:39.387Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\"}, {\"note\": null, \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\"}], \"order_total\": \"14300000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-05\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"1\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"customer_order_id\": \"11\", \"customer_order_code\": \"DH-KHACHHANG-05\", \"latest_delivery_date\": \"2026-12-30\", \"customer_order_status\": \"RECEIVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-05\"}, \"meta\": {\"request_id\": \"4f235eb9-7850-41bb-bf85-6f47b72c3992\"}}','2026-11-25 09:29:39.395013','2026-11-24 09:29:39.395013','2026-11-24 09:29:39.395013'),(60,3,'http:/api/v1/production-plans','4aa15e0a-e51b-4f99-bfb9-9bf7552e6777','d9d24f96e6f1fdf968a1f4fe6869491aa55645ca908fed66bfd98cbd66f95d3a',201,'{\"data\": {\"id\": \"7\", \"code\": \"KHSX-KHACHHANG-05-02\", \"note\": null, \"status\": \"DRAFT\", \"actions\": [\"edit\", \"cancel\"], \"details\": [{\"id\": \"72\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"7\"}, {\"id\": \"73\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"7\"}, {\"id\": \"74\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"75\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"76\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"77\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"78\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"79\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"80\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"81\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"82\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:30:13.556Z\", \"updated_at\": \"2026-11-24T09:30:13.556Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}], \"outputs\": [{\"id\": \"72\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"production_plan_id\": \"7\"}, {\"id\": \"73\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"production_plan_id\": \"7\"}], \"version\": 1, \"end_date\": \"2026-12-30\", \"materials\": [{\"id\": \"74\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"75\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"76\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"77\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"78\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"79\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"80\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"81\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"82\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:30:13.556Z\", \"updated_at\": \"2026-11-24T09:30:13.556Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}], \"created_at\": \"2026-11-24T09:30:13.553Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-29\", \"updated_at\": \"2026-11-24T09:30:13.553Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\"}, {\"note\": null, \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\"}], \"order_total\": \"14300000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-05-02\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"2\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"customer_order_id\": \"11\", \"customer_order_code\": \"DH-KHACHHANG-05\", \"latest_delivery_date\": \"2026-12-30\", \"customer_order_status\": \"RECEIVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-05\"}, \"meta\": {\"request_id\": \"13ecfe11-01a6-4bbd-af7e-0eef1c3d2b67\"}}','2026-11-25 09:30:13.563752','2026-11-24 09:30:13.563752','2026-11-24 09:30:13.563752'),(61,10,'production-plan-review','6db068c7-d9be-4ce7-a745-5b21f88ad3a1','96b0f1abfb8ecc868e461dd97516529210f115bff298cfa07dbd38d155de1a57',200,'{\"id\": \"7\", \"code\": \"KHSX-KHACHHANG-05-02\", \"note\": null, \"status\": \"APPROVED\", \"actions\": [], \"details\": [{\"id\": \"72\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"7\"}, {\"id\": \"73\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"7\"}, {\"id\": \"74\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"75\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"76\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"77\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"78\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"79\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"80\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"81\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"82\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:30:13.556Z\", \"updated_at\": \"2026-11-24T09:30:13.556Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}], \"outputs\": [{\"id\": \"72\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"production_plan_id\": \"7\"}, {\"id\": \"73\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"production_plan_id\": \"7\"}], \"version\": 2, \"end_date\": \"2026-12-30\", \"materials\": [{\"id\": \"74\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"75\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"76\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"77\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"78\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"79\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"80\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"81\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"82\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:30:13.556Z\", \"updated_at\": \"2026-11-24T09:30:13.556Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}], \"created_at\": \"2026-11-24T09:30:13.553Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-29\", \"updated_at\": \"2026-11-24T09:30:37.624Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\"}, {\"note\": null, \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\"}], \"order_total\": \"14300000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-05-02\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"2\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"customer_order_id\": \"11\", \"customer_order_code\": \"DH-KHACHHANG-05\", \"latest_delivery_date\": \"2026-12-30\", \"customer_order_status\": \"APPROVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-05\"}','2026-11-25 09:30:37.617836','2026-11-24 09:30:37.617836','2026-11-24 09:30:37.634735'),(62,10,'http:/api/v1/production-plans/7/review','6db068c7-d9be-4ce7-a745-5b21f88ad3a1','89455a207fa4932319e3e2545d6439b50a294eefa1a5b912df3399cdf9394771',200,'{\"data\": {\"id\": \"7\", \"code\": \"KHSX-KHACHHANG-05-02\", \"note\": null, \"status\": \"APPROVED\", \"actions\": [], \"details\": [{\"id\": \"72\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"7\"}, {\"id\": \"73\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"THANH_PHAM\", \"production_plan_id\": \"7\"}, {\"id\": \"74\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"75\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"76\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"77\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"78\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"79\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"80\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"81\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"82\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:30:13.556Z\", \"updated_at\": \"2026-11-24T09:30:13.556Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}], \"outputs\": [{\"id\": \"72\", \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"production_plan_id\": \"7\"}, {\"id\": \"73\", \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"production_plan_id\": \"7\"}], \"version\": 2, \"end_date\": \"2026-12-30\", \"materials\": [{\"id\": \"74\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"20.000\", \"required_quantity\": \"22.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"75\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"76\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"created_at\": \"2026-11-24T09:30:13.554Z\", \"updated_at\": \"2026-11-24T09:30:13.554Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"0.000\"}, {\"id\": \"77\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"6.000\", \"required_quantity\": \"6.600\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"3.600\"}, {\"id\": \"78\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"100.000\", \"required_quantity\": \"110.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"90.000\"}, {\"id\": \"79\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"25.000\", \"required_quantity\": \"27.500\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"27.500\"}, {\"id\": \"80\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"7.500\", \"required_quantity\": \"8.250\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"8.250\"}, {\"id\": \"81\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"created_at\": \"2026-11-24T09:30:13.555Z\", \"updated_at\": \"2026-11-24T09:30:13.555Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}, {\"id\": \"82\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"created_at\": \"2026-11-24T09:30:13.556Z\", \"updated_at\": \"2026-11-24T09:30:13.556Z\", \"detail_kind\": \"NGUYEN_VAT_LIEU\", \"reserve_rate\": \"10.00\", \"base_quantity\": \"50.000\", \"required_quantity\": \"55.000\", \"production_plan_id\": \"7\", \"estimated_shortage_quantity\": \"55.000\"}], \"created_at\": \"2026-11-24T09:30:13.553Z\", \"created_by\": \"3\", \"start_date\": \"2026-11-29\", \"updated_at\": \"2026-11-24T09:30:37.624Z\", \"MaBienBanBu\": null, \"order_lines\": [{\"note\": null, \"item_id\": \"46\", \"quantity\": \"100.000\", \"item_code\": \"TP-NHAN-02\", \"item_name\": \"Bánh nhân đậu xanh\", \"unit_price\": \"18000.0000\"}, {\"note\": null, \"item_id\": \"44\", \"quantity\": \"50.000\", \"item_code\": \"TP-KEM-02\", \"item_name\": \"Bánh kem chocolate\", \"unit_price\": \"250000.0000\"}], \"order_total\": \"14300000.0000\", \"workshop_id\": \"1\", \"display_code\": \"KHSX-KHACHHANG-05-02\", \"customer_name\": \"Khách hàng\", \"customer_note\": null, \"plan_sequence\": \"2\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"created_by_name\": \"Lập kế hoạch\", \"delivery_address\": \"12 trần quý cáp, Phường Nha Trang, Tỉnh Khánh Hòa\", \"customer_order_id\": \"11\", \"customer_order_code\": \"DH-KHACHHANG-05\", \"latest_delivery_date\": \"2026-12-30\", \"customer_order_status\": \"APPROVED\", \"finished_report_progress\": {\"issued_materials\": [], \"reported_outputs\": [], \"reported_materials\": []}, \"customer_order_display_code\": \"DH-KHACHHANG-05\"}, \"meta\": {\"request_id\": \"51dba2b0-49f9-41bc-a16f-cb48a6f22c9a\"}}','2026-11-25 09:30:37.642237','2026-11-24 09:30:37.642237','2026-11-24 09:30:37.642237'),(63,9,'http:/api/v1/production-reports','d8e31464-5a4b-4e74-b499-e5b731c849da','a913b6e3b3fd51210d3dc44cf7681e6c568112625e681c756e6ce0630980ab29',201,'{\"data\": {\"id\": \"4\", \"code\": \"BCSX-KHACHHANG-03\", \"note\": \"Đối chiếu nguyên vật liệu kế hoạch KHSX-KHACHHANG-05-02: còn thiếu nguyên vật liệu.\", \"lines\": [{\"id\": \"18\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.730Z\", \"updated_at\": \"2026-11-24T09:31:19.730Z\", \"required_quantity\": \"22.000\", \"shortage_quantity\": \"0.000\", \"available_quantity\": \"57.600\", \"production_report_id\": \"4\"}, {\"id\": \"19\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.731Z\", \"updated_at\": \"2026-11-24T09:31:19.731Z\", \"required_quantity\": \"8.250\", \"shortage_quantity\": \"8.250\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"20\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.731Z\", \"updated_at\": \"2026-11-24T09:31:19.731Z\", \"required_quantity\": \"8.250\", \"shortage_quantity\": \"0.000\", \"available_quantity\": \"14.285\", \"production_report_id\": \"4\"}, {\"id\": \"21\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.732Z\", \"updated_at\": \"2026-11-24T09:31:19.732Z\", \"required_quantity\": \"6.600\", \"shortage_quantity\": \"3.600\", \"available_quantity\": \"3.000\", \"production_report_id\": \"4\"}, {\"id\": \"22\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"unit_name\": \"cái\", \"created_at\": \"2026-11-24T09:31:19.732Z\", \"updated_at\": \"2026-11-24T09:31:19.732Z\", \"required_quantity\": \"110.000\", \"shortage_quantity\": \"90.000\", \"available_quantity\": \"20.000\", \"production_report_id\": \"4\"}, {\"id\": \"23\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"unit_name\": \"lít\", \"created_at\": \"2026-11-24T09:31:19.732Z\", \"updated_at\": \"2026-11-24T09:31:19.732Z\", \"required_quantity\": \"27.500\", \"shortage_quantity\": \"27.500\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"24\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.733Z\", \"updated_at\": \"2026-11-24T09:31:19.733Z\", \"required_quantity\": \"8.250\", \"shortage_quantity\": \"8.250\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"25\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"unit_name\": \"cái\", \"created_at\": \"2026-11-24T09:31:19.733Z\", \"updated_at\": \"2026-11-24T09:31:19.733Z\", \"required_quantity\": \"55.000\", \"shortage_quantity\": \"55.000\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"26\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"unit_name\": \"cái\", \"created_at\": \"2026-11-24T09:31:19.733Z\", \"updated_at\": \"2026-11-24T09:31:19.733Z\", \"required_quantity\": \"55.000\", \"shortage_quantity\": \"55.000\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}], \"status\": \"DRAFT\", \"actions\": [\"edit\", \"submit\"], \"version\": 1, \"created_at\": \"2026-11-24T09:31:19.728Z\", \"created_by\": \"9\", \"updated_at\": \"2026-11-24T09:31:19.728Z\", \"workshop_id\": \"1\", \"display_code\": \"BCSX-KHACHHANG-03\", \"submitted_at\": null, \"customer_name\": \"Khách hàng\", \"plan_sequence\": \"2\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"report_purpose\": \"NHU_CAU\", \"created_by_name\": \"Chủ xưởng ahtor\", \"report_sequence\": \"3\", \"send_to_planner\": true, \"production_plan_id\": \"7\", \"progress_percentage\": null, \"production_plan_code\": \"KHSX-KHACHHANG-05-02\", \"production_plan_display_code\": \"KHSX-KHACHHANG-05-02\"}, \"meta\": {\"request_id\": \"7fa8403a-83ae-4945-b76a-73ddec9aaf15\"}}','2026-11-25 09:31:19.739941','2026-11-24 09:31:19.739941','2026-11-24 09:31:19.739941'),(64,9,'http:/api/v1/production-reports/4/submit','9d2a796b-64a2-4816-9f2c-0754e6ceb025','2430f1a2ad2982d0067885488a4c89e21ad1d7c83b115ba8f1b20acc88dfaea8',200,'{\"data\": {\"id\": \"4\", \"code\": \"BCSX-KHACHHANG-03\", \"note\": \"Đối chiếu nguyên vật liệu kế hoạch KHSX-KHACHHANG-05-02: còn thiếu nguyên vật liệu.\", \"lines\": [{\"id\": \"18\", \"item_id\": \"1\", \"item_code\": \"NVL-001\", \"item_name\": \"Bột mì\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.730Z\", \"updated_at\": \"2026-11-24T09:31:19.730Z\", \"required_quantity\": \"22.000\", \"shortage_quantity\": \"0.000\", \"available_quantity\": \"57.600\", \"production_report_id\": \"4\"}, {\"id\": \"19\", \"item_id\": \"3\", \"item_code\": \"NVL-002\", \"item_name\": \"Đường cát\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.731Z\", \"updated_at\": \"2026-11-24T09:31:19.731Z\", \"required_quantity\": \"8.250\", \"shortage_quantity\": \"8.250\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"20\", \"item_id\": \"4\", \"item_code\": \"NVL-003\", \"item_name\": \"Bơ lạt\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.731Z\", \"updated_at\": \"2026-11-24T09:31:19.731Z\", \"required_quantity\": \"8.250\", \"shortage_quantity\": \"0.000\", \"available_quantity\": \"14.285\", \"production_report_id\": \"4\"}, {\"id\": \"21\", \"item_id\": \"27\", \"item_code\": \"NL-NHAN-02\", \"item_name\": \"Đậu xanh\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.732Z\", \"updated_at\": \"2026-11-24T09:31:19.732Z\", \"required_quantity\": \"6.600\", \"shortage_quantity\": \"3.600\", \"available_quantity\": \"3.000\", \"production_report_id\": \"4\"}, {\"id\": \"22\", \"item_id\": \"34\", \"item_code\": \"BB-TUI\", \"item_name\": \"Túi bánh\", \"unit_name\": \"cái\", \"created_at\": \"2026-11-24T09:31:19.732Z\", \"updated_at\": \"2026-11-24T09:31:19.732Z\", \"required_quantity\": \"110.000\", \"shortage_quantity\": \"90.000\", \"available_quantity\": \"20.000\", \"production_report_id\": \"4\"}, {\"id\": \"23\", \"item_id\": \"30\", \"item_code\": \"NL-KEM\", \"item_name\": \"Kem whipping\", \"unit_name\": \"lít\", \"created_at\": \"2026-11-24T09:31:19.732Z\", \"updated_at\": \"2026-11-24T09:31:19.732Z\", \"required_quantity\": \"27.500\", \"shortage_quantity\": \"27.500\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"24\", \"item_id\": \"28\", \"item_code\": \"NL-NHAN-03\", \"item_name\": \"Chocolate\", \"unit_name\": \"kg\", \"created_at\": \"2026-11-24T09:31:19.733Z\", \"updated_at\": \"2026-11-24T09:31:19.733Z\", \"required_quantity\": \"8.250\", \"shortage_quantity\": \"8.250\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"25\", \"item_id\": \"35\", \"item_code\": \"BB-DE\", \"item_name\": \"Đế bánh\", \"unit_name\": \"cái\", \"created_at\": \"2026-11-24T09:31:19.733Z\", \"updated_at\": \"2026-11-24T09:31:19.733Z\", \"required_quantity\": \"55.000\", \"shortage_quantity\": \"55.000\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}, {\"id\": \"26\", \"item_id\": \"8\", \"item_code\": \"BB-002\", \"item_name\": \"Hộp bánh\", \"unit_name\": \"cái\", \"created_at\": \"2026-11-24T09:31:19.733Z\", \"updated_at\": \"2026-11-24T09:31:19.733Z\", \"required_quantity\": \"55.000\", \"shortage_quantity\": \"55.000\", \"available_quantity\": \"0.000\", \"production_report_id\": \"4\"}], \"status\": \"SUBMITTED\", \"actions\": [], \"version\": 2, \"created_at\": \"2026-11-24T09:31:19.728Z\", \"created_by\": \"9\", \"updated_at\": \"2026-11-24T09:32:49.030Z\", \"workshop_id\": \"1\", \"display_code\": \"BCSX-KHACHHANG-03\", \"submitted_at\": \"2026-11-24T09:32:49.030Z\", \"customer_name\": \"Khách hàng\", \"plan_sequence\": \"2\", \"workshop_name\": \"Xưởng ahtor\", \"order_sequence\": \"5\", \"report_purpose\": \"NHU_CAU\", \"created_by_name\": \"Chủ xưởng ahtor\", \"report_sequence\": \"3\", \"send_to_planner\": true, \"production_plan_id\": \"7\", \"progress_percentage\": null, \"production_plan_code\": \"KHSX-KHACHHANG-05-02\", \"production_plan_display_code\": \"KHSX-KHACHHANG-05-02\"}, \"meta\": {\"request_id\": \"d3511217-07e2-496c-8fcd-94f40c20a3f2\"}}','2026-11-25 09:32:49.041883','2026-11-24 09:32:49.041883','2026-11-24 09:32:49.041883');
/*!40000 ALTER TABLE `YeuCauChongLap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'warehouse_db'
--

--
-- Dumping routines for database 'warehouse_db'
--

--
-- Current Database: `warehouse_db`
--

USE `warehouse_db`;

--
-- Final view structure for view `BaoCaoSanXuat`
--

/*!50001 DROP VIEW IF EXISTS `BaoCaoSanXuat`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `BaoCaoSanXuat` AS select `BanBaoCaoSanXuat`.`MaBanGhi` AS `MaBanGhi`,`BanBaoCaoSanXuat`.`Ma` AS `Ma`,`BanBaoCaoSanXuat`.`MaKeHoachSanXuat` AS `MaKeHoachSanXuat`,`BanBaoCaoSanXuat`.`MaNguoiTao` AS `MaNguoiTao`,`BanBaoCaoSanXuat`.`GhiChu` AS `GhiChu`,`BanBaoCaoSanXuat`.`TrangThai` AS `TrangThai`,`BanBaoCaoSanXuat`.`NgayGui` AS `NgayGui`,`BanBaoCaoSanXuat`.`PhienBan` AS `PhienBan`,`BanBaoCaoSanXuat`.`NgayTao` AS `NgayTao`,`BanBaoCaoSanXuat`.`NgayCapNhat` AS `NgayCapNhat`,`BanBaoCaoSanXuat`.`MucDichBaoCao` AS `MucDichBaoCao`,`BanBaoCaoSanXuat`.`PhanTramTienDo` AS `PhanTramTienDo`,`BanBaoCaoSanXuat`.`GuiBoPhanLapKeHoach` AS `GuiBoPhanLapKeHoach` from `BanBaoCaoSanXuat` where (`BanBaoCaoSanXuat`.`LoaiBaoCao` = 'SAN_XUAT') */
/*!50002 WITH CASCADED CHECK OPTION */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `BaoCaoThanhPham`
--

/*!50001 DROP VIEW IF EXISTS `BaoCaoThanhPham`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `BaoCaoThanhPham` AS select `BanBaoCaoSanXuat`.`MaBanGhi` AS `MaBanGhi`,`BanBaoCaoSanXuat`.`Ma` AS `Ma`,`BanBaoCaoSanXuat`.`MaKeHoachSanXuat` AS `MaKeHoachSanXuat`,`BanBaoCaoSanXuat`.`MaNguoiTao` AS `MaNguoiTao`,`BanBaoCaoSanXuat`.`GhiChu` AS `GhiChu`,`BanBaoCaoSanXuat`.`TrangThai` AS `TrangThai`,`BanBaoCaoSanXuat`.`NgayGui` AS `NgayGui`,`BanBaoCaoSanXuat`.`PhienBan` AS `PhienBan`,`BanBaoCaoSanXuat`.`NgayTao` AS `NgayTao`,`BanBaoCaoSanXuat`.`NgayCapNhat` AS `NgayCapNhat`,`BanBaoCaoSanXuat`.`NgayHoanThanh` AS `NgayHoanThanh`,`BanBaoCaoSanXuat`.`LoaiBaoCao` AS `LoaiBaoCao`,`BanBaoCaoSanXuat`.`XacNhanHoanTat` AS `XacNhanHoanTat`,`BanBaoCaoSanXuat`.`KieuThanhPham` AS `KieuThanhPham` from `BanBaoCaoSanXuat` where (`BanBaoCaoSanXuat`.`LoaiBaoCao` = 'THANH_PHAM') */
/*!50002 WITH CASCADED CHECK OPTION */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `BienBanKiemKe`
--

/*!50001 DROP VIEW IF EXISTS `BienBanKiemKe`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `BienBanKiemKe` AS select `PhieuKiemKe`.`MaBanGhi` AS `MaBanGhi`,concat('BB-',`PhieuKiemKe`.`MaBanGhi`) AS `Ma`,`PhieuKiemKe`.`MaBanGhi` AS `MaKhoKiemKe`,`PhieuKiemKe`.`MaNguoiTao` AS `MaNguoiTao`,`PhieuKiemKe`.`TrangThaiBienBan` AS `TrangThai`,`PhieuKiemKe`.`NhanXet` AS `NhanXet`,`PhieuKiemKe`.`NgayGui` AS `NgayGui`,`PhieuKiemKe`.`PhienBan` AS `PhienBan`,`PhieuKiemKe`.`NgayTao` AS `NgayTao`,`PhieuKiemKe`.`NgayCapNhat` AS `NgayCapNhat` from `PhieuKiemKe` where (`PhieuKiemKe`.`NhanXet` is not null) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `ChiTietNguyenLieuKeHoachSanXuat`
--

/*!50001 DROP VIEW IF EXISTS `ChiTietNguyenLieuKeHoachSanXuat`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `ChiTietNguyenLieuKeHoachSanXuat` AS select `ChiTietKeHoachSanXuat`.`MaBanGhi` AS `MaBanGhi`,`ChiTietKeHoachSanXuat`.`MaKeHoachSanXuat` AS `MaKeHoachSanXuat`,`ChiTietKeHoachSanXuat`.`MaMatHang` AS `MaMatHang`,`ChiTietKeHoachSanXuat`.`SoLuongCan` AS `SoLuongCan`,`ChiTietKeHoachSanXuat`.`LoaiChiTiet` AS `LoaiChiTiet`,`ChiTietKeHoachSanXuat`.`SoLuongConThieu` AS `SoLuongConThieu`,`ChiTietKeHoachSanXuat`.`SoLuongGoc` AS `SoLuongGoc`,`ChiTietKeHoachSanXuat`.`TyLeDuPhong` AS `TyLeDuPhong`,`ChiTietKeHoachSanXuat`.`NgayTao` AS `NgayTao`,`ChiTietKeHoachSanXuat`.`NgayCapNhat` AS `NgayCapNhat` from `ChiTietKeHoachSanXuat` where (`ChiTietKeHoachSanXuat`.`LoaiChiTiet` = 'NGUYEN_VAT_LIEU') */
/*!50002 WITH CASCADED CHECK OPTION */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `ChiTietNhuCauSanXuat`
--

/*!50001 DROP VIEW IF EXISTS `ChiTietNhuCauSanXuat`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `ChiTietNhuCauSanXuat` AS select `ChiTietBaoCaoSanXuat`.`MaBanGhi` AS `MaBanGhi`,`ChiTietBaoCaoSanXuat`.`MaBaoCaoSanXuat` AS `MaBaoCaoSanXuat`,`ChiTietBaoCaoSanXuat`.`MaMatHang` AS `MaMatHang`,`ChiTietBaoCaoSanXuat`.`SoLuongHienCo` AS `SoLuongHienCo`,`ChiTietBaoCaoSanXuat`.`SoLuongCan` AS `SoLuongCan`,`ChiTietBaoCaoSanXuat`.`NgayTao` AS `NgayTao`,`ChiTietBaoCaoSanXuat`.`NgayCapNhat` AS `NgayCapNhat` from `ChiTietBaoCaoSanXuat` where (`ChiTietBaoCaoSanXuat`.`LoaiChiTiet` = 'NHU_CAU') */
/*!50002 WITH CASCADED CHECK OPTION */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `HoSoKho`
--

/*!50001 DROP VIEW IF EXISTS `HoSoKho`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `HoSoKho` AS select `r`.`MaBanGhi` AS `MaBanGhi`,`r`.`MaBanGhi` AS `MaYeuCauKho`,`r`.`MaNguoiPhuTrach` AS `MaNguoiPhuTrach`,`r`.`GhiChu` AS `GhiChu`,`r`.`NgayTao` AS `NgayTao`,`r`.`NgayCapNhat` AS `NgayCapNhat` from `PhieuYeuCauNhapXuat` `r` where exists(select 1 from `PhieuKho` `d` where (`d`.`MaYeuCauKho` = `r`.`MaBanGhi`)) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `NguyenLieuSuDung`
--

/*!50001 DROP VIEW IF EXISTS `NguyenLieuSuDung`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `NguyenLieuSuDung` AS select `ChiTietBaoCaoSanXuat`.`MaBanGhi` AS `MaBanGhi`,`ChiTietBaoCaoSanXuat`.`MaBaoCaoSanXuat` AS `MaBaoCaoThanhPham`,`ChiTietBaoCaoSanXuat`.`MaMatHang` AS `MaMatHang`,`ChiTietBaoCaoSanXuat`.`SoLuongSuDung` AS `SoLuongSuDung`,`ChiTietBaoCaoSanXuat`.`LoaiChiTiet` AS `LoaiChiTiet`,`ChiTietBaoCaoSanXuat`.`NgayTao` AS `NgayTao`,`ChiTietBaoCaoSanXuat`.`NgayCapNhat` AS `NgayCapNhat` from `ChiTietBaoCaoSanXuat` where (`ChiTietBaoCaoSanXuat`.`LoaiChiTiet` = 'NVL_SU_DUNG') */
/*!50002 WITH CASCADED CHECK OPTION */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `ThanhPhamKeHoachTuongThich`
--

/*!50001 DROP VIEW IF EXISTS `ThanhPhamKeHoachTuongThich`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_0900_ai_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `ThanhPhamKeHoachTuongThich` AS select `ChiTietKeHoachSanXuat`.`MaBanGhi` AS `MaBanGhi`,`ChiTietKeHoachSanXuat`.`MaKeHoachSanXuat` AS `MaKeHoachSanXuat`,`ChiTietKeHoachSanXuat`.`MaMatHang` AS `MaMatHang`,`ChiTietKeHoachSanXuat`.`SoLuong` AS `SoLuong`,`ChiTietKeHoachSanXuat`.`NgayTao` AS `NgayTao`,`ChiTietKeHoachSanXuat`.`NgayCapNhat` AS `NgayCapNhat` from `ChiTietKeHoachSanXuat` where (`ChiTietKeHoachSanXuat`.`LoaiChiTiet` = 'THANH_PHAM') */
/*!50002 WITH CASCADED CHECK OPTION */;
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

-- Dump completed on 2026-11-30 16:42:32
