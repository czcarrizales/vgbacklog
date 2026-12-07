/*M!999999\- enable the sandbox mode */
-- Reference schema for empty databases only; includes later thumbnail, theme and index changes.
-- Do not execute against the populated shared database.
-- Library_History is defined separately in triggers.sql.
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: vgbacklog
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB-0+deb12u1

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
-- Table structure for table `Admin`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Admin` (
  `AdminID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `PermissionLevel` tinyint(3) unsigned NOT NULL,
  `UserID` int(10) unsigned NOT NULL,
  PRIMARY KEY (`AdminID`),
  KEY `idx_Admin_UserID` (`UserID`),
  CONSTRAINT `fk_Admin_User` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Creates`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Creates` (
  `GameID` int(10) unsigned NOT NULL,
  `StudioID` int(10) unsigned NOT NULL,
  `Focus` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`GameID`,`StudioID`),
  KEY `idx_Creates_StudioID` (`StudioID`),
  CONSTRAINT `fk_Creates_Game` FOREIGN KEY (`GameID`) REFERENCES `Game` (`GameID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_Creates_Studio` FOREIGN KEY (`StudioID`) REFERENCES `Dev_Studio` (`StudioID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Dev_Studio`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Dev_Studio` (
  `StudioID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Name` varchar(150) NOT NULL,
  PRIMARY KEY (`StudioID`)
) ENGINE=InnoDB AUTO_INCREMENT=84787 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Developer`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Developer` (
  `DevID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Fname` varchar(50) NOT NULL,
  `Lname` varchar(50) DEFAULT NULL,
  `Role` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`DevID`)
) ENGINE=InnoDB AUTO_INCREMENT=1501 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Game`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Game` (
  `GameID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `EarlyAccess` tinyint(1) NOT NULL DEFAULT 0,
  `Name` varchar(200) NOT NULL,
  `AdminID` int(10) unsigned NOT NULL,
  PRIMARY KEY (`GameID`),
  KEY `idx_Game_AdminID` (`AdminID`),
  CONSTRAINT `fk_Game_Admin` FOREIGN KEY (`AdminID`) REFERENCES `Admin` (`AdminID`) ON UPDATE CASCADE,
  CONSTRAINT `chk_Game_EarlyAccess` CHECK (`EarlyAccess` in (0,1))
) ENGINE=InnoDB AUTO_INCREMENT=417094 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Game_Thumbnail`
--

CREATE TABLE Game_Thumbnail (
    GameID INT UNSIGNED NOT NULL,
    Thumbnail BLOB NOT NULL,
    PRIMARY KEY (GameID),
    FOREIGN KEY (GameID) REFERENCES Game(GameID)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Table structure for table `Genre`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Genre` (
  `GenreType` varchar(50) NOT NULL,
  `GameID` int(10) unsigned NOT NULL,
  PRIMARY KEY (`GenreType`,`GameID`),
  KEY `idx_Genre_GameID` (`GameID`),
  CONSTRAINT `fk_Genre_Game` FOREIGN KEY (`GameID`) REFERENCES `Game` (`GameID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Library`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Library` (
  `UserID` int(10) unsigned NOT NULL,
  `GameID` int(10) unsigned NOT NULL,
  `PlatformID` int(10) unsigned NOT NULL,
  `PlayTime` int(10) unsigned NOT NULL DEFAULT 0,
  `LastTimePlayed` datetime DEFAULT NULL,
  PRIMARY KEY (`UserID`,`GameID`,`PlatformID`),
  KEY `idx_Library_GamePlatform` (`PlatformID`,`GameID`),
  KEY `idx_Library_GameUser` (`GameID`,`UserID`),
  CONSTRAINT `fk_Library_PlayedOn` FOREIGN KEY (`PlatformID`, `GameID`) REFERENCES `Played_On` (`PlatformID`, `GameID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_Library_User` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Platform`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Platform` (
  `PlatformID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Generation` int(11) DEFAULT NULL,
  `Name` varchar(100) NOT NULL,
  PRIMARY KEY (`PlatformID`)
) ENGINE=InnoDB AUTO_INCREMENT=509 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Played_On`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Played_On` (
  `PlatformID` int(10) unsigned NOT NULL,
  `GameID` int(10) unsigned NOT NULL,
  `ReleaseDate` date DEFAULT NULL,
  `OnlinePlaySupport` tinyint(1) DEFAULT NULL,
  `Multiplayer` tinyint(1) DEFAULT NULL,
  `Patch` varchar(64) DEFAULT NULL,
  `PublisherID` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`PlatformID`,`GameID`),
  KEY `idx_PlayedOn_GameID` (`GameID`),
  KEY `idx_PlayedOn_PublisherID` (`PublisherID`),
  CONSTRAINT `fk_PlayedOn_Game` FOREIGN KEY (`GameID`) REFERENCES `Game` (`GameID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_PlayedOn_Platform` FOREIGN KEY (`PlatformID`) REFERENCES `Platform` (`PlatformID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_PlayedOn_Publisher` FOREIGN KEY (`PublisherID`) REFERENCES `Publisher` (`PublisherID`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_PlayedOn_OnlineSupport` CHECK (`OnlinePlaySupport` in (0,1)),
  CONSTRAINT `chk_PlayedOn_Multiplayer` CHECK (`Multiplayer` in (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Publisher`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Publisher` (
  `PublisherID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Name` varchar(150) NOT NULL,
  `Address` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`PublisherID`)
) ENGINE=InnoDB AUTO_INCREMENT=81469 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Studio_Address`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Studio_Address` (
  `StudioID` int(10) unsigned NOT NULL,
  `Address` varchar(255) NOT NULL,
  PRIMARY KEY (`StudioID`,`Address`),
  CONSTRAINT `fk_StudioAddress_Studio` FOREIGN KEY (`StudioID`) REFERENCES `Dev_Studio` (`StudioID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `User`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `User` (
  `UserID` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `Password` varchar(255) NOT NULL,
  `Username` varchar(50) NOT NULL,
  `Email` varchar(254) NOT NULL,
  `DOB` date NOT NULL,
  `Theme` enum('midnight','arcade','forest','light') NOT NULL DEFAULT 'midnight',
  PRIMARY KEY (`UserID`),
  UNIQUE KEY `uq_User_Username` (`Username`),
  UNIQUE KEY `uq_User_Email` (`Email`)
) ENGINE=InnoDB AUTO_INCREMENT=1201 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `User_Model`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `User_Model` (
  `UserID` int(10) unsigned NOT NULL,
  `PlatformID` int(10) unsigned NOT NULL,
  `Model` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`UserID`,`PlatformID`),
  KEY `idx_UserModel_PlatformID` (`PlatformID`),
  CONSTRAINT `fk_UserModel_Platform` FOREIGN KEY (`PlatformID`) REFERENCES `Platform` (`PlatformID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_UserModel_User` FOREIGN KEY (`UserID`) REFERENCES `User` (`UserID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Table structure for table `Works_For`
--

/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `Works_For` (
  `StudioID` int(10) unsigned NOT NULL,
  `DevID` int(10) unsigned NOT NULL,
  PRIMARY KEY (`StudioID`,`DevID`),
  KEY `idx_WorksFor_DevID` (`DevID`),
  CONSTRAINT `fk_WorksFor_Developer` FOREIGN KEY (`DevID`) REFERENCES `Developer` (`DevID`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_WorksFor_Studio` FOREIGN KEY (`StudioID`) REFERENCES `Dev_Studio` (`StudioID`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-03 19:01:54
