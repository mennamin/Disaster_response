-- Disaster Response System - full database setup (safe to run more than once).
-- Creates the database, all tables, and four starter accounts.
-- Starter logins (CHANGE THESE PASSWORDS before any real use):
--   admin@gmail.com / admin123        manager@gmail.com  / manager123
--   department@gmail.com / department123   reporter@gmail.com / reporter123
CREATE DATABASE IF NOT EXISTS disaster_response CHARACTER SET utf8mb4;
USE disaster_response;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE IF NOT EXISTS `allocations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `incident_id` int(11) NOT NULL,
  `resource_supply_id` int(10) unsigned NOT NULL,
  `supplier_department` varchar(80) NOT NULL,
  `resource_name` varchar(120) NOT NULL,
  `quantity` int(10) unsigned NOT NULL,
  `returned_quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `status` enum('active','partially_returned','returned') NOT NULL DEFAULT 'active',
  `allocated_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `returned_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_allocations_incident` (`incident_id`),
  KEY `idx_allocations_supply` (`resource_supply_id`),
  KEY `idx_allocations_status` (`status`),
  CONSTRAINT `fk_allocations_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_allocations_supply` FOREIGN KEY (`resource_supply_id`) REFERENCES `resource_supplies` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_allocations_quantity` CHECK (`quantity` > 0),
  CONSTRAINT `chk_allocations_returned` CHECK (`returned_quantity` <= `quantity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(60) NOT NULL,
  `entity_type` varchar(40) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `backup_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `incident_id` int(11) NOT NULL,
  `department` varchar(60) NOT NULL,
  `requested_by` int(11) NOT NULL,
  `resource_type` varchar(30) NOT NULL,
  `quantity` int(11) NOT NULL,
  `priority` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status` enum('waiting','approved','solved','rejected') NOT NULL DEFAULT 'waiting',
  `reason` text NOT NULL,
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `departments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `incidents` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reporter_id` int(10) unsigned NOT NULL,
  `type` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `severity` enum('low','medium','high','critical') NOT NULL DEFAULT 'low',
  `status` enum('open','assigned','resolved','closed') NOT NULL DEFAULT 'open',
  `department_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `injured` int(11) DEFAULT NULL,
  `dead` int(11) DEFAULT NULL,
  `note` varchar(200) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `reporter_id` (`reporter_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `incidents_ibfk_1` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`),
  CONSTRAINT `incidents_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `resource_supplies` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `department` varchar(80) NOT NULL,
  `resource_name` varchar(120) NOT NULL,
  `total_quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `available_quantity` int(10) unsigned NOT NULL DEFAULT 0,
  `unit` varchar(30) NOT NULL DEFAULT 'unit',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_department_resource` (`department`,`resource_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `FirstName` varchar(20) NOT NULL,
  `LastName` varchar(20) NOT NULL,
  `CreatedAt` timestamp NOT NULL DEFAULT current_timestamp(),
  `URL_ID` varchar(60) DEFAULT NULL,
  `Gender` varchar(6) NOT NULL,
  `Role` varchar(40) NOT NULL CHECK (`Role` in ('incident_managment','department','reporter','admin')),
  `Birthdate` date NOT NULL,
  `shift_time` varchar(7) NOT NULL CHECK (`shift_time` in ('morning','night')),
  `Email` varchar(255) NOT NULL,
  `Psswd` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `Email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




SET FOREIGN_KEY_CHECKS=1;

INSERT IGNORE INTO users (id, FirstName, LastName, CreatedAt, Email, Psswd, shift_time, Role, Birthdate, Gender) VALUES
  (1,'Admin','User','2026-01-01','admin@gmail.com','$2y$10$2k5FmE2r5D.YPAMn1NGhSu6Jjx52.Y8hRfJQNpIwPW363/jzzdWJ6','night','admin','2000-01-01','female'),
  (2,'Department','Staff','2026-01-01','department@gmail.com','$2y$10$BTnQpnWkKNbIWc5gfZUKZ.P7tfTghTZ5lS5fnZJ91c6060RB1Vpya','night','department','2000-01-01','male'),
  (3,'Incident','Manager','2026-01-01','manager@gmail.com','$2y$10$oRX49Szih9mvrh/E0h8Jz.bAi517hh0GGhnZtcxvg0hHU/AAT6Xki','night','incident_managment','2000-01-01','female'),
  (4,'Reporter','User','2026-01-01','reporter@gmail.com','$2y$10$arRwOxi5J1MMyPK2Ishm.OJMMCfpmnEumAL.BnqX5hTlRqWt3w8Sa','night','reporter','2000-01-01','male');
