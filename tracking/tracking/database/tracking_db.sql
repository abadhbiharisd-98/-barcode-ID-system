-- phpMyAdmin SQL Dump (Aiven MySQL 8.0 & MariaDB Compatible)
-- Host: Aiven Cloud MySQL
-- Database: `tracking_db` (or Aiven defaultdb)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------
-- Table structure for table `establishments`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `establishments` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `address` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `establishments` (`id`, `name`, `address`) VALUES
(1, 'Sample Mall', 'Sample Only'),
(2, 'Sample Mall 2', 'Sample Address 2');

-- --------------------------------------------------------
-- Table structure for table `persons`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `persons` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `firstname` varchar(100) NOT NULL,
  `middlename` varchar(100) NOT NULL,
  `lastname` varchar(100) NOT NULL,
  `tracking_id` text NOT NULL,
  `address` text NOT NULL,
  `street` text NOT NULL,
  `baranggay` text NOT NULL,
  `city` text NOT NULL,
  `state` text NOT NULL,
  `zip_code` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `persons` (`id`, `firstname`, `middlename`, `lastname`, `tracking_id`, `address`, `street`, `baranggay`, `city`, `state`, `zip_code`) VALUES
(1, 'John', 'C', 'Smith', '2101911383', 'My Home', 'Here St.', 'Barangay', 'Manila', 'Metro Manila', '7100'),
(2, 'George', 'D', 'Wilson', '0315270880', 'G/F Campbridge Building1370 ', 'Jose Abad Santos Avenue 1012', '', 'Manila', 'Manila', '7100');

-- --------------------------------------------------------
-- Table structure for table `person_tracks`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `person_tracks` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `person_id` int(30) NOT NULL,
  `establishment_id` int(30) NOT NULL,
  `temperature` varchar(10) NOT NULL,
  `transaction` text NOT NULL,
  `date_created` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `person_tracks` (`id`, `person_id`, `establishment_id`, `temperature`, `transaction`, `date_created`) VALUES
(1, 1, 1, '36.7', '', '2020-10-06 14:59:22'),
(2, 1, 2, '38.6', '', '2020-10-06 15:46:21'),
(3, 2, 1, '36.6', '', '2020-10-06 15:46:41'),
(4, 2, 2, '36.6', '', '2020-10-06 16:00:32');

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `users` (
  `id` int(30) NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `type` tinyint(4) NOT NULL DEFAULT 2 COMMENT '1 = Admin, 2= establishment_staff',
  `username` varchar(100) NOT NULL,
  `password` text NOT NULL,
  `establishment_id` int(30) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `users` (`id`, `name`, `type`, `username`, `password`, `establishment_id`) VALUES
(1, 'Administrator', 1, 'admin', '0192023a7bbd73250516f069df18b500', 0),
(2, 'Staff User', 2, 'staff', '1253208465b1efa876f982d8a9e73eef', 2);

COMMIT;
SET FOREIGN_KEY_CHECKS = 1;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
