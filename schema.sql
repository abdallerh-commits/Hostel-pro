-- =====================================================
-- HOSTEL PRO - COMPLETE PRODUCTION DATABASE SCHEMA
-- MySQL 7+ Compatible
-- =====================================================

CREATE DATABASE IF NOT EXISTS `hostel_pro`;
USE `hostel_pro`;

-- =====================================================
-- 1. USERS TABLE (Students & Admins)
-- =====================================================
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `role` ENUM('admin','student') NOT NULL DEFAULT 'student',
  `student_id` VARCHAR(50) DEFAULT NULL,
  `first_name` VARCHAR(100) NOT NULL,
  `last_name` VARCHAR(100) NOT NULL,
  `other_name` VARCHAR(100) DEFAULT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `gender` ENUM('Male','Female') NOT NULL,
  `dob` DATE DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `department` VARCHAR(150) DEFAULT NULL,
  `course` VARCHAR(150) DEFAULT NULL,
  `level` VARCHAR(20) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `photo` VARCHAR(255) DEFAULT 'default.png',
  `status` ENUM('pending','verified','active','disabled') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `student_id` (`student_id`),
  KEY `idx_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 2. PASSWORD RESETS
-- =====================================================
CREATE TABLE `password_resets` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(150) NOT NULL,
  `token` VARCHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  KEY `token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 3. HOSTELS
-- =====================================================
CREATE TABLE `hostels` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `block` VARCHAR(50) NOT NULL,
  `gender_type` ENUM('Male','Female') NOT NULL,
  `status` ENUM('active','maintenance') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 4. ROOMS
-- =====================================================
CREATE TABLE `rooms` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `hostel_id` INT(11) NOT NULL,
  `room_number` VARCHAR(50) NOT NULL,
  `capacity` INT(11) NOT NULL CHECK (`capacity` BETWEEN 1 AND 10),
  `status` ENUM('active','maintenance') DEFAULT 'active',
  PRIMARY KEY (`id`),
  FOREIGN KEY (`hostel_id`) REFERENCES `hostels`(`id`) ON DELETE CASCADE,
  KEY `idx_hostel_status` (`hostel_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 5. APPLICATIONS
-- =====================================================
CREATE TABLE `applications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `student_id` INT(11) NOT NULL,
  `session` VARCHAR(20) NOT NULL,
  `semester` ENUM('First','Second') NOT NULL,
  `preference_hostel_id` INT(11) DEFAULT NULL,
  `special_request` TEXT,
  `medical_condition` TEXT,
  `status` ENUM('pending','approved','allocated','rejected') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`preference_hostel_id`) REFERENCES `hostels`(`id`) ON DELETE SET NULL,
  KEY `idx_status` (`status`),
  KEY `idx_student_session` (`student_id`, `session`, `semester`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 6. ALLOCATIONS
-- =====================================================
CREATE TABLE `allocations` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `application_id` INT(11) DEFAULT NULL,
  `student_id` INT(11) NOT NULL,
  `room_id` INT(11) NOT NULL,
  `status` ENUM('active','revoked') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`application_id`) REFERENCES `applications`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`student_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`room_id`) REFERENCES `rooms`(`id`) ON DELETE CASCADE,
  KEY `idx_student_active` (`student_id`, `status`),
  KEY `idx_room_active` (`room_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 7. ANNOUNCEMENTS
-- =====================================================
CREATE TABLE `announcements` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(255) NOT NULL,
  `category` VARCHAR(100) NOT NULL,
  `message` TEXT NOT NULL,
  `audience` ENUM('all','students','admins') DEFAULT 'all',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 8. NOTIFICATIONS
-- =====================================================
CREATE TABLE `notifications` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  KEY `idx_user_unread` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 9. ACTIVITY LOGS
-- =====================================================
CREATE TABLE `activity_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) DEFAULT NULL,
  `admin_id` INT(11) DEFAULT NULL,
  `action` VARCHAR(255) NOT NULL,
  `details` TEXT,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_admin` (`admin_id`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 10. CONTACT MESSAGES (with reply fields)
-- =====================================================
CREATE TABLE `contact_messages` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `message` TEXT NOT NULL,
  `admin_reply` TEXT NULL,
  `replied_at` DATETIME NULL,
  `replied_by` INT(11) NULL,
  `is_replied` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- =====================================================
-- 11. SYSTEM SETTINGS
-- =====================================================
CREATE TABLE `system_settings` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` TEXT NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `system_settings` (`setting_key`, `setting_value`) VALUES
('current_session', '2025/2026'),
('application_deadline', '2025-12-31 23:59:59'),
('applications_open', '1');

-- =====================================================
-- 12. DEFAULT ADMIN (password: Admin@123)
-- =====================================================
INSERT INTO `users` (`role`, `first_name`, `last_name`, `email`, `phone`, `gender`, `password`, `status`) 
VALUES ('admin', 'System', 'Administrator', 'admin@hostelpro.com', '08000000000', 'Male', '$2y$10$UoO/0J4XvM2S8.Z/yY7/OenJ.eE7I9C7tT0e8hPZ4r4q3tK8R.Q6m', 'active');

-- =====================================================
-- SAMPLE HOSTEL DATA
-- =====================================================
INSERT INTO `hostels` (`name`, `block`, `gender_type`) VALUES
('Independence Hall', 'Block A', 'Male'),
('Independence Hall', 'Block B', 'Male'),
('Queen Elizabeth Hall', 'Block C', 'Female'),
('Queen Elizabeth Hall', 'Block D', 'Female');

INSERT INTO `rooms` (`hostel_id`, `room_number`, `capacity`) VALUES
(1, 'A101', 4), (1, 'A102', 4), (1, 'A103', 4),
(2, 'B201', 4), (2, 'B202', 4),
(3, 'C301', 4), (3, 'C302', 4),
(4, 'D401', 4), (4, 'D402', 4);