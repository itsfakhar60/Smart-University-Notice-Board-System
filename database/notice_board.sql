-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 21, 2025 at 08:56 AM
-- Server version: 10.4.24-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `notice_board`
--

-- --------------------------------------------------------

--
-- Stand-in structure for view `active_notices`
-- (See below for the actual view)
--
CREATE TABLE `active_notices` (
);

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `details`, `created_at`) VALUES
(1, 1, 'User logged in', '', '2025-05-10 04:34:14'),
(2, 1, 'Created new department: Computer Science And Bio informatic', 'ID: 6', '2025-05-10 04:36:20'),
(3, 1, 'Created new HOD user: CS Hod', 'ID: 4', '2025-05-10 04:37:42'),
(4, 1, 'Created new STUDENT user: Afaq', 'ID: 5', '2025-05-10 04:38:34'),
(5, 1, 'User logged out', '', '2025-05-10 04:39:07'),
(6, 5, 'User logged in', '', '2025-05-10 04:39:24'),
(7, 5, 'User logged out', '', '2025-05-10 04:40:29'),
(8, 4, 'User logged in', '', '2025-05-10 04:40:45'),
(9, 4, 'Reset password for student: Afaq', 'ID: 5', '2025-05-10 04:42:42'),
(10, 4, 'Reset password for student: Afaq', 'ID: 5', '2025-05-10 04:42:55'),
(11, 4, 'User logged out', '', '2025-05-10 04:44:07'),
(12, 1, 'User logged in', '', '2025-05-10 04:44:13'),
(13, 1, 'Updated department: Computer Science And Bioinformatics', 'ID: 6', '2025-05-10 04:44:42'),
(14, 1, 'Created new notice: Test', 'ID: 1', '2025-05-10 17:20:31'),
(15, 1, 'Created new notice: test 2 dept by admin', 'ID: 2', '2025-05-10 17:21:33'),
(16, 1, 'User logged out', '', '2025-05-10 17:22:10'),
(17, 4, 'User logged in', '', '2025-05-10 17:22:16'),
(18, 4, 'User logged out', '', '2025-05-10 17:23:12'),
(19, 5, 'User logged in', '', '2025-05-10 17:23:25'),
(20, 5, 'User logged out', '', '2025-05-10 17:25:28'),
(21, 4, 'User logged in', '', '2025-05-10 17:25:30'),
(22, 4, 'Created new department notice: post by hod', 'ID: 3', '2025-05-10 17:27:03'),
(23, 4, 'Created new student: afakoo', 'ID: 6', '2025-05-10 17:30:12'),
(24, 4, 'User logged out', '', '2025-05-10 17:30:42'),
(25, 6, 'User logged in', '', '2025-05-10 17:30:50'),
(26, 6, 'User logged out', '', '2025-05-10 17:34:39'),
(27, 1, 'User logged in', '', '2025-05-10 17:34:48'),
(28, 1, 'User logged out', '', '2025-05-10 17:42:36'),
(29, 4, 'User logged in', '', '2025-05-10 17:42:41'),
(30, 4, 'User logged out', '', '2025-05-10 17:43:47'),
(31, 6, 'User logged in', '', '2025-05-10 17:43:59'),
(32, 6, 'User logged out', '', '2025-05-10 17:50:16'),
(33, 4, 'User logged in', '', '2025-05-10 17:50:21'),
(34, 4, 'User logged out', '', '2025-05-11 03:46:28'),
(35, 4, 'User logged in', '', '2025-05-11 03:46:37'),
(36, 4, 'Changed password', '', '2025-05-11 03:47:09'),
(37, 4, 'User logged out', '', '2025-05-11 03:47:27'),
(38, 4, 'User logged in', '', '2025-05-11 03:47:29'),
(39, 4, 'User logged out', '', '2025-05-11 03:48:00'),
(40, 6, 'User logged in', '', '2025-05-11 03:48:08'),
(41, 6, 'Changed password', '', '2025-05-11 03:48:42'),
(42, 6, 'User logged out', '', '2025-05-11 04:00:10'),
(43, 1, 'User logged in', '', '2025-05-11 04:00:15'),
(44, 1, 'Created new notice: preview test', 'ID: 4', '2025-05-11 04:02:12'),
(45, 1, 'Viewed attachment', 'Notice ID: 4', '2025-05-11 04:05:04'),
(46, 1, 'Viewed attachment', 'Notice ID: 3', '2025-05-11 04:06:05'),
(47, 1, 'Viewed attachment', 'Notice ID: 4', '2025-05-11 04:06:23'),
(48, 1, 'Viewed attachment', 'Notice ID: 4', '2025-05-11 04:08:31'),
(49, 1, 'Viewed attachment', 'Notice ID: 3', '2025-05-11 04:08:55'),
(50, 1, 'Viewed attachment', 'Notice ID: 2', '2025-05-11 04:10:28'),
(51, 1, 'Created new notice: pdf preview', 'ID: 5', '2025-05-11 04:11:08'),
(52, 1, 'Viewed attachment', 'Notice ID: 5', '2025-05-11 04:11:14'),
(53, 1, 'Created new notice: try of docx', 'ID: 6', '2025-05-11 04:12:17'),
(54, 1, 'Viewed attachment', 'Notice ID: 6', '2025-05-11 04:12:23'),
(55, 1, 'Viewed attachment', 'Notice ID: 6', '2025-05-11 04:46:38'),
(56, 1, 'Viewed attachment', 'Notice ID: 1', '2025-05-11 04:47:04'),
(57, 1, 'User logged out', '', '2025-05-11 04:53:02'),
(58, 1, 'User logged in', '', '2025-05-11 05:02:44'),
(59, 4, 'User logged in', '', '2025-05-11 05:15:38'),
(60, 1, 'User logged out', '', '2025-05-11 05:21:46'),
(61, 1, 'User logged in', '', '2025-05-11 05:23:56'),
(62, 1, 'Created new department: Engish', 'ID: 7', '2025-05-11 05:24:46'),
(63, 1, 'Created new HOD user: Fasii', 'ID: 7', '2025-05-11 05:25:29'),
(64, 1, 'Updated department: English', 'ID: 7', '2025-05-11 05:25:43'),
(65, 1, 'Created new STUDENT user: khan', 'ID: 8', '2025-05-11 05:26:15'),
(66, 1, 'Viewed attachment', 'Notice ID: 5', '2025-05-11 05:27:36'),
(67, 1, 'Viewed attachment', 'Notice ID: 3', '2025-05-11 05:27:54'),
(68, 1, 'User logged out', '', '2025-05-11 05:28:06'),
(69, 4, 'User logged in', '', '2025-05-11 05:28:14'),
(70, 4, 'Created new department notice: exam', 'ID: 7', '2025-05-11 05:28:54'),
(71, 4, 'Viewed attachment', 'Notice ID: 7', '2025-05-11 05:29:01'),
(72, 4, 'User logged out', '', '2025-05-11 05:29:10'),
(73, 8, 'User logged in', '', '2025-05-11 05:29:24'),
(74, 8, 'Changed password', '', '2025-05-11 05:29:51'),
(75, 8, 'Viewed attachment', 'Notice ID: 5', '2025-05-11 05:30:22'),
(76, 8, 'Viewed attachment', 'Notice ID: 1', '2025-05-11 05:30:51'),
(77, 8, 'User logged out', '', '2025-05-11 05:31:20'),
(78, 1, 'User logged in', '', '2025-05-11 05:31:26'),
(79, 1, 'Reset password for STUDENT user: khan', 'ID: 8', '2025-05-11 05:31:42'),
(80, 1, 'User logged out', '', '2025-05-11 05:31:46'),
(81, 8, 'User logged in', '', '2025-05-11 05:32:00'),
(82, 8, 'Changed password', '', '2025-05-11 05:32:24'),
(83, 8, 'User logged out', '', '2025-05-11 05:35:01'),
(84, 1, 'User logged in', '', '2025-05-11 05:35:06'),
(85, 1, 'User logged out', '', '2025-05-12 04:58:09'),
(86, 6, 'User logged in', '', '2025-05-12 04:58:18'),
(87, 6, 'Viewed attachment', 'Notice ID: 5', '2025-05-12 04:58:58'),
(88, 6, 'Viewed attachment', 'Notice ID: 3', '2025-05-12 04:59:17'),
(89, 6, 'User logged in', '', '2025-05-12 11:23:30'),
(90, 6, 'User logged out', '', '2025-05-12 12:55:14'),
(91, 1, 'User logged in', '', '2025-05-12 12:55:20'),
(92, 8, 'User logged in', '', '2025-05-12 15:21:22'),
(93, 1, 'Created new notice: schedule try', 'ID: 8', '2025-05-12 15:22:12'),
(94, 1, 'Created new notice: schedule try', 'ID: 9', '2025-05-12 15:31:50'),
(95, 1, 'Auto-published scheduled notice', 'Notice ID: 9, Title: schedule try', '2025-05-12 15:33:37'),
(96, 1, 'Created new notice: s try 3', 'ID: 10', '2025-05-12 15:35:07'),
(97, 1, 'Created new notice: try4', 'ID: 11', '2025-05-12 15:43:19'),
(98, 1, 'Manually published scheduled notice', 'Notice ID: 10, Title: s try 3', '2025-05-12 15:46:03'),
(99, 1, 'Updated notice: try4', 'ID: 11', '2025-05-12 15:52:42'),
(100, 1, 'Updated notice: try4', 'ID: 11', '2025-05-12 15:53:33'),
(101, 1, 'Created new notice: s 5', 'ID: 12', '2025-05-12 15:55:18'),
(102, 1, 'Auto-published scheduled notice', 'Notice ID: 11, Title: try4', '2025-05-12 16:00:47'),
(103, 8, 'User logged out', '', '2025-05-14 07:22:46'),
(104, 4, 'User logged in', '', '2025-05-14 07:22:50'),
(105, 4, 'User logged out', '', '2025-05-16 06:31:37'),
(106, 4, 'User logged in', '', '2025-05-16 06:32:01'),
(107, 1, 'User logged out', '', '2025-05-18 13:55:42'),
(108, 4, 'User logged in', '', '2025-05-18 13:56:55'),
(109, 4, 'User logged out', '', '2025-05-18 13:57:57'),
(110, 4, 'User logged in', '', '2025-05-18 22:45:40'),
(111, 4, 'User logged out', '', '2025-05-18 22:59:40'),
(112, 4, 'User logged in', '', '2025-05-18 23:11:29'),
(113, 4, 'User logged out', '', '2025-05-18 23:11:32'),
(114, 6, 'User logged in', '', '2025-05-18 23:11:38'),
(115, 6, 'User logged out', '', '2025-05-18 23:11:47'),
(116, 6, 'User logged in', '', '2025-05-18 23:14:46'),
(117, 6, 'User logged out', '', '2025-05-18 23:14:50'),
(118, 4, 'User logged in', '', '2025-05-18 23:14:55'),
(119, 4, 'User logged out', '', '2025-05-18 23:14:59'),
(120, 4, 'User logged in', '', '2025-05-18 23:15:05'),
(121, 4, 'User logged out', '', '2025-05-18 23:15:08'),
(122, 4, 'User logged out', '', '2025-05-18 23:17:38'),
(123, 1, 'User logged in', '', '2025-05-18 23:17:52'),
(124, 1, 'User logged out', '', '2025-05-18 23:20:43'),
(125, 1, 'User logged out', '', '2025-05-18 23:21:19'),
(126, 1, 'User logged in', '', '2025-05-18 23:21:22'),
(127, 1, 'Created new notice: s1', 'ID: 14', '2025-05-18 23:47:43'),
(128, 6, 'User logged in', '', '2025-05-18 23:48:31'),
(129, 6, 'User logged in', '', '2025-08-03 04:13:15'),
(130, 6, 'Viewed attachment', 'Notice ID: 5', '2025-08-03 04:14:01'),
(131, 6, 'Viewed attachment', 'Notice ID: 7', '2025-08-03 04:14:28'),
(132, 6, 'User logged out', '', '2025-08-03 04:15:12'),
(133, 1, 'User logged in', '', '2025-08-03 04:15:48'),
(134, 1, 'Created new notice: try', 'ID: 15', '2025-08-03 19:32:20'),
(135, 1, 'Viewed attachment', 'Notice ID: 15', '2025-08-03 19:33:10'),
(136, 1, 'Updated notice: try', 'ID: 15', '2025-08-03 19:33:58'),
(137, 1, 'Created new department: Ai', 'ID: 8', '2025-08-03 19:35:00'),
(138, 1, 'Created new HOD user: sajid', 'ID: 9', '2025-08-03 19:43:43'),
(139, 1, 'Reset password for STUDENT user: afakoo', 'ID: 6', '2025-08-03 19:49:23'),
(140, 1, 'Created new HOD user: sk', 'ID: 10', '2025-08-05 06:46:31'),
(141, 10, 'User logged in', '', '2025-08-05 06:47:30'),
(142, 10, 'Changed password', '', '2025-08-05 06:48:01'),
(143, 10, 'Created new student: af', 'ID: 11', '2025-08-05 06:48:50'),
(144, 10, 'Changed password', '', '2025-08-05 06:49:23'),
(145, 10, 'User logged out', '', '2025-08-05 06:49:33'),
(146, 10, 'User logged in', '', '2025-08-05 06:49:45'),
(147, 11, 'User logged in', '', '2025-08-05 06:51:11'),
(148, 11, 'Changed password', '', '2025-08-05 06:53:28'),
(149, 11, 'Changed password', '', '2025-08-05 06:57:22'),
(150, 11, 'User logged out', '', '2025-08-05 06:57:37'),
(151, 11, 'User logged in', '', '2025-08-05 06:57:49'),
(152, 11, 'User logged out', '', '2025-08-05 07:11:47'),
(153, 1, 'Updated profile information', '', '2025-08-05 07:12:45'),
(154, 1, 'User logged in', '', '2025-08-05 07:52:32'),
(155, 11, 'User logged in', '', '2025-08-05 08:05:23'),
(156, 11, 'Viewed attachment', 'Notice ID: 17', '2025-08-05 08:05:36'),
(157, 1, 'Deleted notice: schedule', 'ID: 16', '2025-08-05 08:06:55'),
(158, 1, 'User logged in', '', '2025-08-15 07:00:19'),
(159, 1, 'Created new notice: s16', 'ID: 63', '2025-08-15 07:01:29'),
(160, 1, 'Created new notice: s17', 'ID: 64', '2025-08-15 07:05:04'),
(161, 11, 'User logged out', '', '2025-08-15 07:06:02'),
(162, 4, 'User logged in', '', '2025-08-15 07:06:10'),
(163, 1, 'Created new notice: s18', 'ID: 74', '2025-08-16 04:55:47'),
(164, 10, 'User logged out', '', '2025-08-16 04:56:34'),
(165, 1, 'Reset password for STUDENT user: afakoo', 'ID: 6', '2025-08-16 04:58:14'),
(166, 6, 'User logged in', '', '2025-08-16 04:58:29'),
(167, 6, 'Changed password', '', '2025-08-16 04:59:01'),
(168, 1, 'Created new notice: s19', 'ID: 75', '2025-08-16 05:04:54'),
(169, 1, 'Created new notice: s20', 'ID: 76', '2025-08-16 05:10:38'),
(170, 1, 'Created new notice: s21', 'ID: 77', '2025-08-16 05:16:41'),
(171, 1, 'Created new notice: s22', 'ID: 81', '2025-08-16 05:19:46'),
(172, 1, 'Created new notice: s23', 'ID: 82', '2025-08-16 05:30:39'),
(173, 1, 'Created new notice: s24', 'ID: 83', '2025-08-16 05:33:45'),
(174, 1, 'Created new notice: s25', 'ID: 84', '2025-08-16 05:44:43'),
(175, 1, 'Created new notice: s26', 'ID: 85', '2025-08-16 06:09:27'),
(176, 1, 'Created new notice: s27', 'ID: 86', '2025-08-16 06:34:21'),
(177, 1, 'Updated notice: s27', 'ID: 86', '2025-08-16 06:43:48'),
(178, 1, 'Deleted notice: s24', 'ID: 83', '2025-08-16 06:44:21'),
(179, 4, 'Created new department notice: d1', 'ID: 87', '2025-08-16 06:52:56'),
(180, 6, 'User logged out', '', '2025-08-21 06:52:37'),
(181, 4, 'User logged out', '', '2025-08-21 06:52:43'),
(182, 1, 'User logged out', '', '2025-08-21 06:52:49');

-- --------------------------------------------------------

--
-- Table structure for table `comments`
--

CREATE TABLE `comments` (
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

--
-- Table structure for table `comment_approval_logs`
--

CREATE TABLE `comment_approval_logs` (
  `id` int(11) NOT NULL,
  `comment_id` int(11) NOT NULL,
  `approved_by` int(11) NOT NULL,
  `action` enum('approved','rejected') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `description`, `created_at`) VALUES
(1, 'Computer Science', 'Department of Computer Science and Engineering', '2025-05-10 04:20:12'),
(2, 'Electrical', 'Department of Electrical Engineering', '2025-05-10 04:20:12'),
(3, 'Mechanical', 'Department of Mechanical Engineering', '2025-05-10 04:20:12'),
(4, 'Civil', 'Department of Civil Engineering', '2025-05-10 04:20:12'),
(5, 'Electronics', 'Department of Electronics Engineering', '2025-05-10 04:20:12'),
(6, 'Computer Science And Bioinformatics', '', '2025-05-10 04:36:20'),
(7, 'English', '', '2025-05-11 05:24:46'),
(8, 'Ai', '', '2025-08-03 19:35:00');

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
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

--
-- Dumping data for table `notices`
--

INSERT INTO `notices` (`id`, `title`, `description`, `type`, `department_id`, `attachment`, `created_by`, `created_at`, `updated_at`, `is_scheduled`, `scheduled_start`, `scheduled_end`, `is_active`) VALUES
(77, 's21', 'test', 'global', NULL, NULL, 1, '2025-08-16 05:16:41', '2025-08-16 05:16:41', 1, '2025-08-16 10:18:00', '2025-08-16 10:20:00', 0),
(81, 's22', 'test', 'global', NULL, NULL, 1, '2025-08-16 05:19:46', '2025-08-16 05:27:10', 1, '2025-08-16 10:21:00', NULL, 1),
(82, 's23', 'test', 'global', NULL, NULL, 1, '2025-08-16 05:30:39', '2025-08-16 05:30:39', 1, '2025-08-16 10:32:00', '2025-08-16 10:35:00', 0),
(84, 's25', 'test', 'global', NULL, NULL, 1, '2025-08-16 05:44:43', '2025-08-16 05:58:08', 1, '2025-08-16 10:46:00', '2025-08-16 10:50:00', 0),
(85, 's26', 'test', 'global', NULL, NULL, 1, '2025-08-16 06:09:27', '2025-08-16 06:09:27', 1, '2025-08-16 11:11:00', '2025-08-16 11:15:00', 0),
(86, 's27', 'test', 'global', NULL, NULL, 1, '2025-08-16 06:34:21', '2025-08-16 06:46:00', 1, '2025-08-16 11:36:00', '2025-08-16 11:46:00', 0),
(87, 'd1', 'test', 'department', 6, NULL, 4, '2025-08-16 06:52:56', '2025-08-16 06:56:00', 1, '2025-08-16 11:56:00', NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `notice_schedule_log`
--

CREATE TABLE `notice_schedule_log` (
  `id` int(11) NOT NULL,
  `notice_id` int(11) NOT NULL,
  `action` varchar(20) NOT NULL,
  `action_time` datetime DEFAULT current_timestamp(),
  `triggered_by` varchar(50) DEFAULT 'system',
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- Dumping data for table `notice_schedule_log`
--

INSERT INTO `notice_schedule_log` (`id`, `notice_id`, `action`, `action_time`, `triggered_by`, `notes`) VALUES
(1, 86, 'activated', '2025-08-16 11:36:00', 'system', '2025-08-16 11:36:00'),
(2, 86, 'deactivated', '2025-08-16 11:38:00', 'system', '2025-08-16 11:38:00'),
(3, 86, 'activated', '2025-08-16 11:44:00', 'system', '2025-08-16 11:36:00'),
(4, 86, 'deactivated', '2025-08-16 11:46:00', 'system', '2025-08-16 11:46:00'),
(5, 87, 'activated', '2025-08-16 11:56:00', 'system', '2025-08-16 11:56:00');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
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

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `role`, `department_id`, `profile_image`, `created_at`, `updated_at`) VALUES
(1, 'admin', '$2y$10$qJ0hv2sfVq89fqvyrIf7eeSXrdtK.AgPs0K/P6UDI4.tnFDBUlgAy', 'System Administrator', 'admin@kkkuk.edu.pk', 'admin', NULL, 'default.jpg', '2025-05-10 04:20:12', '2025-08-05 07:12:45'),
(4, 'CS Hod', '$2y$10$HR4BunReBkuLSLcG.3NnLuKaJbACYqB7zln.Z8WET6R/Yk9ggFaIm', 'Dr Inam Ul Haq', 'Inam@kkkuk.edu.pk', 'hod', 6, 'default.jpg', '2025-05-10 04:37:42', '2025-05-11 03:47:09'),
(5, 'Afaq', '$2y$10$9ranlVBp8GmPaCY5MtYqQeQ5SB7xUnb1PoWYx3BMaxgVpQ.fRQhwO', 'Afaq Munir', 'khanafaq4850@gmail.com', 'student', 6, 'default.jpg', '2025-05-10 04:38:34', '2025-05-10 04:42:55'),
(6, 'afakoo', '$2y$10$tLPNqq39k4mm4dvGd9Eny.yY.Rb8r7F5.r0tWOkjB41F7H3BYVxGC', 'Afaq Munir', 'afaqktk4850@gmail.com', 'student', 6, 'default.jpg', '2025-05-10 17:30:12', '2025-08-16 04:59:01'),
(7, 'Fasii', '$2y$10$Hje8yJ6mx2G2tvhSyQWG/OhKJK4BO0khkKLjB8.TfNLJxAPpk/osO', 'Fasii ur Rehman', 'ksjdf@gmail.com', 'hod', 7, 'default.jpg', '2025-05-11 05:25:29', '2025-05-11 05:25:29'),
(8, 'khan', '$2y$10$yxPW4Q7wHuCkS.HyQ7O8/O/oSOJeisFuEKrzh2uHcEhTjnuSdDkYe', 'Khan ktk', 'khan@gmail.com', 'student', 7, 'default.jpg', '2025-05-11 05:26:15', '2025-05-11 05:32:24'),
(9, 'sajid', '$2y$10$.ujo9zTjwKv2AA5leniZbuoTsXyQCLmw.fR49Xd5.hz8l1a0/m8Am', 'Sajid Sharif', 'sajid@gmail.com', 'hod', 8, 'default.jpg', '2025-08-03 19:43:43', '2025-08-03 19:43:43'),
(10, 'sk', '$2y$10$5Rg/IW4HMgyQPnFzdRqEgOKpmbTz9G.5Ep6k3N7majxZ3BK1m5BGu', 'saqib', 'saqib@kkkuk.edu.pk', 'hod', 2, 'default.jpg', '2025-08-05 06:46:31', '2025-08-05 06:49:23'),
(11, 'af', '$2y$10$fXN0MOSdqGv3KHhoP7jxSOsmLdFm2v4RVvsJc.mjcUVvyBlY03qlq', 'afaq', 'af@kkkuk.edu.pk', 'student', 2, 'default.jpg', '2025-08-05 06:48:50', '2025-08-05 06:57:22');

-- --------------------------------------------------------

--
-- Structure for view `active_notices`
--
DROP TABLE IF EXISTS `active_notices`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `active_notices`  AS SELECT `n`.`id` AS `id`, `n`.`title` AS `title`, `n`.`description` AS `description`, `n`.`type` AS `type`, `n`.`department_id` AS `department_id`, `n`.`attachment` AS `attachment`, `n`.`created_by` AS `created_by`, `n`.`is_scheduled` AS `is_scheduled`, `n`.`scheduled_date` AS `scheduled_date`, `n`.`is_active` AS `is_active`, `n`.`activation_status` AS `activation_status`, `n`.`created_at` AS `created_at`, `n`.`updated_at` AS `updated_at`, `u`.`full_name` AS `created_by_name`, `d`.`name` AS `department_name` FROM ((`notices` `n` left join `users` `u` on(`n`.`created_by` = `u`.`id`)) left join `departments` `d` on(`n`.`department_id` = `d`.`id`)) WHERE `n`.`is_active` = 1 AND `n`.`activation_status` = 'active' AND (`n`.`is_scheduled` = 0 OR `n`.`is_scheduled` = 1 AND `n`.`scheduled_date` <= current_timestamp())  ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `comments`
--
ALTER TABLE `comments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notice_id` (`notice_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `parent_id` (`parent_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `comment_approval_logs`
--
ALTER TABLE `comment_approval_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `comment_id` (`comment_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_active_notices` (`created_at`),
  ADD KEY `idx_scheduled_start` (`scheduled_start`),
  ADD KEY `idx_scheduled_end` (`scheduled_end`),
  ADD KEY `idx_is_scheduled` (`is_scheduled`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Indexes for table `notice_schedule_log`
--
ALTER TABLE `notice_schedule_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notice_id` (`notice_id`),
  ADD KEY `idx_action_time` (`action_time`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `department_id` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=183;

--
-- AUTO_INCREMENT for table `comments`
--
ALTER TABLE `comments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `comment_approval_logs`
--
ALTER TABLE `comment_approval_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=88;

--
-- AUTO_INCREMENT for table `notice_schedule_log`
--
ALTER TABLE `notice_schedule_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `comments`
--
ALTER TABLE `comments`
  ADD CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `comments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `comments_ibfk_4` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `comment_approval_logs`
--
ALTER TABLE `comment_approval_logs`
  ADD CONSTRAINT `comment_approval_logs_ibfk_1` FOREIGN KEY (`comment_id`) REFERENCES `comments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `comment_approval_logs_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notices`
--
ALTER TABLE `notices`
  ADD CONSTRAINT `notices_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notices_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notice_schedule_log`
--
ALTER TABLE `notice_schedule_log`
  ADD CONSTRAINT `notice_schedule_log_ibfk_1` FOREIGN KEY (`notice_id`) REFERENCES `notices` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
