-- Portable SQL Dump for notice_board
-- Generated for migration/import on another system
-- Server: MariaDB/MySQL compatible

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";
SET FOREIGN_KEY_CHECKS=0;
SET UNIQUE_CHECKS=0;

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Create database and select it
CREATE DATABASE IF NOT EXISTS `notice_board` /*!40100 DEFAULT CHARACTER SET utf8mb4 */;
USE `notice_board`;

START TRANSACTION;

-- --------------------------------------------------------
-- Drop dependent objects (views) if exist to avoid conflicts
DROP VIEW IF EXISTS `active_notices`;

-- --------------------------------------------------------
-- Table structure for table `audit_logs`
CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `comments`
CREATE TABLE IF NOT EXISTS `comments` (
  `id` int(11) NOT NULL,
  `notice_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `comment` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `comment_approval_logs`
CREATE TABLE IF NOT EXISTS `comment_approval_logs` (
  `id` int(11) NOT NULL,
  `comment_id` int(11) NOT NULL,
  `approved_by` int(11) NOT NULL,
  `action` enum('approved','rejected') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------
-- Table structure for table `departments`
CREATE TABLE IF NOT EXISTS `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------
-- Table structure for table `notices`
CREATE TABLE IF NOT EXISTS `notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `type` enum('global','department') NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_scheduled` tinyint(1) DEFAULT 0,
  `scheduled_start` datetime DEFAULT NULL,
  `scheduled_end` datetime DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;



-- --------------------------------------------------------
-- Table structure for table `notice_schedule_log`
CREATE TABLE IF NOT EXISTS `notice_schedule_log` (
  `id` int(11) NOT NULL,
  `notice_id` int(11) NOT NULL,
  `action` varchar(20) NOT NULL,
  `action_time` datetime DEFAULT current_timestamp(),
  `triggered_by` varchar(50) DEFAULT 'system',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- --------------------------------------------------------
-- Table structure for table `users`
CREATE TABLE IF NOT EXISTS `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','hod','student') NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'default.jpg',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data for table `users`
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `department_id`, `profile_image`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$qJ0hv2sfVq89fqvyrIf7eeSXrdtK.AgPs0K/P6UDI4.tnFDBUlgAy', 'System Administrator', 'admin@kkkuk.edu.pk', 'admin', NULL, 'default.jpg', '2025-05-10 04:20:12', '2025-08-05 07:12:45');

-- --------------------------------------------------------
-- Indexes
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notice_id` (`notice_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `approved_by` (`approved_by`);

ALTER TABLE `comment_approval_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `comment_id` (`comment_id`),
  ADD KEY `approved_by` (`approved_by`);

ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_active_notices` (`created_at`),
  ADD KEY `idx_scheduled_start` (`scheduled_start`),
  ADD KEY `idx_scheduled_end` (`scheduled_end`),
  ADD KEY `idx_is_scheduled` (`is_scheduled`),
  ADD KEY `idx_is_active` (`is_active`);

ALTER TABLE `notice_schedule_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notice_id` (`notice_id`),
  ADD KEY `idx_action_time` (`action_time`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`);

-- --------------------------------------------------------
-- AUTO_INCREMENT
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=183;

ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `comment_approval_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

ALTER TABLE `notice_schedule_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

-- --------------------------------------------------------
-- Foreign Keys
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `comments_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

ALTER TABLE `comment_approval_logs`
  ADD CONSTRAINT `comment_approval_logs_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comment_approval_logs_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `notices`
  ADD CONSTRAINT `notices_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notices_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

ALTER TABLE `notice_schedule_log`
  ADD CONSTRAINT `notice_schedule_log_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE;

ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;

-- --------------------------------------------------------
-- Views (create after tables exist)
CREATE ALGORITHM=UNDEFINED SQL SECURITY DEFINER VIEW `active_notices` AS
SELECT 
  n.id,
  n.title,
  n.description,
  n.type,
  n.department_id,
  n.attachment,
  n.created_by,
  n.is_scheduled,
  n.scheduled_start,
  n.scheduled_end,
  n.is_active,
  n.created_at,
  n.updated_at,
  u.full_name AS created_by_name,
  d.name AS department_name
FROM `notices` n
LEFT JOIN `users` u ON n.created_by = u.id
LEFT JOIN `departments` d ON n.department_id = d.id
WHERE
  n.is_active = 1
  AND (
    n.is_scheduled = 0
    OR (
      n.is_scheduled = 1
      AND n.scheduled_start <= CURRENT_TIMESTAMP()
      AND (n.scheduled_end IS NULL OR n.scheduled_end >= CURRENT_TIMESTAMP())
    )
  );

COMMIT;

SET FOREIGN_KEY_CHECKS=1;
SET UNIQUE_CHECKS=1;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
