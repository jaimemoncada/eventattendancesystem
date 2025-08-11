-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 08, 2025 at 12:46 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `attendance_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `role` enum('admin','super_admin','user') DEFAULT 'user',
  `status` enum('active','inactive') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `first_name`, `last_name`, `password`, `full_name`, `email`, `phone`, `profile_photo`, `role`, `status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'System', 'Administrator', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'advanceitservices15@gmail.com', '(+63)991 358 1097', 'profile_1_1754638738.jpg', 'super_admin', 'active', '2025-08-08 07:38:23', '2025-08-07 03:55:04', '2025-08-08 07:39:00'),
(2, 'ailenemoncada', 'Ailene', 'Moncada', '$2y$10$Q7aK7FCMn.udzlloTjJcoOrEcI0MTXz1jcp0FQSpK6v1oNzw7Dymu', 'Ailene Moncada', 'ailenemoncada@gmail.com', '', 'profile_2_1754640529.jpg', 'user', 'active', '2025-08-08 08:08:41', '2025-08-07 10:44:30', '2025-08-08 08:08:52');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `expected_visitors` int(11) DEFAULT 0,
  `location` varchar(255) DEFAULT NULL,
  `event_logo` varchar(255) DEFAULT NULL COMMENT 'Event logo filename',
  `background_image` varchar(255) DEFAULT NULL,
  `background_video` varchar(255) DEFAULT NULL,
  `background_media_type` enum('image','video') DEFAULT 'image',
  `video_autoplay` tinyint(1) DEFAULT 1,
  `video_loop` tinyint(1) DEFAULT 1,
  `video_muted` tinyint(1) DEFAULT 1,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `show_rfid_scanner` tinyint(1) DEFAULT 1,
  `show_background_image` tinyint(1) DEFAULT 1,
  `show_checkin_card` tinyint(1) DEFAULT 1,
  `show_event_title` tinyint(1) DEFAULT 1,
  `show_time_date` tinyint(1) DEFAULT 1,
  `show_current_datetime` tinyint(1) DEFAULT 1,
  `show_admin_link` tinyint(1) DEFAULT 1,
  `show_footer` tinyint(1) DEFAULT 1,
  `background_size` enum('cover','contain') DEFAULT 'cover' COMMENT 'Background image size mode: cover or contain',
  `background_color` varchar(7) DEFAULT '#667eea' COMMENT 'Background color for check-in page (hex format)',
  `background_type` enum('solid','gradient') DEFAULT 'solid',
  `gradient_color1` varchar(7) DEFAULT '#667eea',
  `gradient_color2` varchar(7) DEFAULT '#764ba2',
  `gradient_direction` varchar(50) DEFAULT 'to bottom',
  `show_welcome_modal` tinyint(1) DEFAULT 1 COMMENT 'Show/hide welcome modal on check-in',
  `show_confetti_effect` tinyint(1) NOT NULL DEFAULT 1,
  `welcome_modal_interval` int(11) DEFAULT 0 COMMENT 'Welcome modal display interval in seconds (0 = immediate)',
  `welcome_modal_duration` int(11) DEFAULT 8 COMMENT 'Welcome modal display duration in seconds',
  `welcome_speech` text DEFAULT NULL COMMENT 'Custom welcome speech/message for visitors',
  `welcome_message` text DEFAULT NULL,
  `welcome_modal_background` varchar(255) DEFAULT NULL COMMENT 'Welcome modal background image filename',
  `show_welcome_modal_background` tinyint(1) DEFAULT 1 COMMENT 'Show/hide welcome modal background image',
  `welcome_modal_bg_color` varchar(7) DEFAULT '#ffffff' COMMENT 'Welcome modal background color (hex)',
  `welcome_modal_bg_opacity` decimal(3,2) DEFAULT 0.90 COMMENT 'Welcome modal background opacity (0.00-1.00)',
  `voice_enabled` tinyint(1) DEFAULT 0 COMMENT 'Enable/disable voice reading of welcome speech',
  `show_background_video` tinyint(1) DEFAULT 1 COMMENT 'Show/hide background video on check-in page',
  `show_background_color` tinyint(1) DEFAULT 1 COMMENT 'Show/hide background color on check-in page',
  `show_custom_bg_styling` tinyint(1) DEFAULT 1 COMMENT 'Show/hide custom background styling (.checkin-container.custom-bg)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`id`, `name`, `description`, `event_date`, `start_time`, `end_time`, `expected_visitors`, `location`, `event_logo`, `background_image`, `background_video`, `background_media_type`, `video_autoplay`, `video_loop`, `video_muted`, `status`, `created_at`, `updated_at`, `show_rfid_scanner`, `show_background_image`, `show_checkin_card`, `show_event_title`, `show_time_date`, `show_current_datetime`, `show_admin_link`, `show_footer`, `background_size`, `background_color`, `background_type`, `gradient_color1`, `gradient_color2`, `gradient_direction`, `show_welcome_modal`, `show_confetti_effect`, `welcome_modal_interval`, `welcome_modal_duration`, `welcome_speech`, `welcome_message`, `welcome_modal_background`, `show_welcome_modal_background`, `welcome_modal_bg_color`, `welcome_modal_bg_opacity`, `voice_enabled`, `show_background_video`, `show_background_color`, `show_custom_bg_styling`) VALUES
(1, 'Aduana De Cebu Founding Anniversary', 'Annual Foundation Day Celebration', '2025-08-07', '09:00:00', '18:00:00', 420, 'Nustar Convention Center', '68948a8791883.png', '6895c4ede87fb.jpg', '6895be1b09b64.mp4', 'image', 1, 1, 1, 'active', '2025-08-07 03:55:04', '2025-08-08 10:45:01', 0, 1, 0, 0, 0, 0, 0, 0, 'contain', '#000000', 'solid', '#00990a', '#764ba2', 'to left', 1, 1, 0, 3, 'Welcome [First Name]! We are delighted to have you with us today.', 'Welcome to our [Event Name]!', '68959593b924e.jpg', 0, '#ffffff', 1.00, 1, 0, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `event_attendance`
--

CREATE TABLE `event_attendance` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `visitor_id` int(11) NOT NULL,
  `check_in_time` timestamp NULL DEFAULT NULL,
  `check_out_time` timestamp NULL DEFAULT NULL,
  `status` enum('checked_in','checked_out','absent') DEFAULT 'absent',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_attendance`
--

INSERT INTO `event_attendance` (`id`, `event_id`, `visitor_id`, `check_in_time`, `check_out_time`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 1, '2025-08-07 07:52:47', '2025-08-07 09:06:21', 'checked_out', '2025-08-07 04:08:39', '2025-08-07 09:06:21'),
(3, 1, 2, '2025-08-08 10:39:15', NULL, 'checked_in', '2025-08-07 07:37:44', '2025-08-08 10:39:15'),
(5, 1, 12, '2025-08-07 09:34:24', '2025-08-07 09:34:34', 'checked_out', '2025-08-07 09:21:26', '2025-08-07 09:34:34'),
(6, 1, 13, '2025-08-08 10:44:02', '2025-08-08 10:45:04', 'checked_out', '2025-08-08 10:39:24', '2025-08-08 10:45:04');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('text','file','boolean','number') DEFAULT 'text',
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `setting_type`, `description`, `created_at`, `updated_at`) VALUES
(1, 'system_name', 'Event Attendance System', 'text', 'The name of the system displayed throughout the application', '2025-08-07 10:50:58', '2025-08-08 09:12:02'),
(2, 'system_logo', 'system_logo_1754564341.jpg', 'file', 'Path to the system logo file', '2025-08-07 10:50:58', '2025-08-07 10:59:01'),
(3, 'system_tagline', 'Advance Information Technology Services', 'text', 'Tagline displayed on login page', '2025-08-07 10:50:58', '2025-08-08 09:12:02'),
(4, 'system_description', 'Manage events, track attendance, and generate comprehensive reports', 'text', 'System description on login page', '2025-08-07 10:50:58', '2025-08-08 09:12:02'),
(5, 'login_background_color', '#007bff', 'text', 'Background color for login page', '2025-08-07 10:50:58', '2025-08-08 09:12:02'),
(6, 'enable_logo', '1', 'boolean', 'Enable/disable system logo display', '2025-08-07 10:50:58', '2025-08-08 09:12:02');

-- --------------------------------------------------------

--
-- Table structure for table `user_activity_log`
--

CREATE TABLE `user_activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_activity_log`
--

INSERT INTO `user_activity_log` (`id`, `user_id`, `action`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'profile_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:08:51'),
(2, 1, 'preferences_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:09:11'),
(3, 1, 'photo_upload', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:09:25'),
(4, 1, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:14:49'),
(5, 1, 'user_created', 'Created user: ailenemoncada (ID: 2)', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:44:30'),
(6, 2, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:44:56'),
(7, 2, 'photo_upload', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:45:10'),
(8, 2, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:56:53'),
(9, 1, 'system_settings_update', 'Updated system settings', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 10:59:01'),
(10, 1, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-07 12:42:13'),
(11, 1, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 03:10:05'),
(12, 1, 'profile_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 03:10:23'),
(13, 1, 'profile_photo_removed', 'Removed profile photo for user: ailenemoncada', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 03:53:33'),
(14, 2, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 03:54:42'),
(15, 2, 'photo_upload', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 03:55:00'),
(16, 1, 'photo_upload', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 06:15:46'),
(17, 1, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 07:38:23'),
(18, 1, 'photo_upload', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 07:38:58'),
(19, 1, 'profile_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 07:39:00'),
(20, 2, 'login', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 08:08:41'),
(21, 2, 'photo_upload', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 08:08:49'),
(22, 2, 'profile_update', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 08:08:52'),
(23, 1, 'system_settings_update', 'Updated system settings', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 09:11:52'),
(24, 1, 'system_settings_update', 'Updated system settings', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/138.0.0.0 Safari/537.36', '2025-08-08 09:12:02');

-- --------------------------------------------------------

--
-- Table structure for table `user_preferences`
--

CREATE TABLE `user_preferences` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `timezone` varchar(50) DEFAULT 'UTC',
  `date_format` varchar(20) DEFAULT 'Y-m-d',
  `notifications_enabled` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_preferences`
--

INSERT INTO `user_preferences` (`id`, `user_id`, `timezone`, `date_format`, `notifications_enabled`, `created_at`, `updated_at`) VALUES
(1, 1, 'America/Los_Angeles', 'm/d/Y', 1, '2025-08-07 10:09:11', '2025-08-07 10:09:11');

-- --------------------------------------------------------

--
-- Table structure for table `visitors`
--

CREATE TABLE `visitors` (
  `id` int(11) NOT NULL,
  `rfid_tag` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `organization` varchar(200) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `seat_number` varchar(20) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `visitor_type` enum('VIP','Non-VIP') NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `visitors`
--

INSERT INTO `visitors` (`id`, `rfid_tag`, `first_name`, `last_name`, `email`, `phone`, `organization`, `position`, `seat_number`, `photo`, `visitor_type`, `status`, `created_at`, `updated_at`) VALUES
(1, 'tag1', 'Rodrigo', 'Roa Duterte', 'john.doe@email.com', '+1-234-567-8901', 'Tech Solutions Inc', 'President', '777', '689447932d395_1754548115.jpg', 'VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 09:19:53'),
(2, '0447230682', 'Gov. Pamela', 'Baricuatro', 'pbaricuatro@email.com', '+1-234-567-8902', 'Governador ng Pinoy', 'Governador', '001', '68945749d2825_1754552137.png', 'VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 08:38:20'),
(3, 'RF003', 'Michael', 'Johnson', 'm.johnson@email.com', '+1-234-567-8903', 'Design Studio', NULL, NULL, NULL, 'VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(4, 'RF004', 'Sarah', 'Williams', 'sarah.w@email.com', '+1-234-567-8904', 'Finance Corp', NULL, NULL, NULL, 'Non-VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(5, 'RF005', 'David', 'Brown', 'david.brown@email.com', '+1-234-567-8905', 'Innovation Labs', NULL, NULL, NULL, 'VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(6, 'RF006', 'Lisa', 'Davis', 'lisa.davis@email.com', '+1-234-567-8906', 'Consulting Group', NULL, NULL, NULL, 'Non-VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(7, 'RF007', 'Robert', 'Miller', 'robert.m@email.com', '+1-234-567-8907', 'Software Solutions', NULL, NULL, NULL, 'Non-VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(8, 'RF008', 'Emily', 'Wilson', 'emily.wilson@email.com', '+1-234-567-8908', 'Creative Agency', NULL, NULL, NULL, 'VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(9, 'RF009', 'James', 'Moore', 'james.moore@email.com', '+1-234-567-8909', 'Business Partners', NULL, NULL, NULL, 'Non-VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(10, 'RF010', 'Amanda', 'Taylor', 'amanda.t@email.com', '+1-234-567-8910', 'Strategic Advisors', NULL, NULL, NULL, 'VIP', 'active', '2025-08-07 04:04:29', '2025-08-07 04:04:29'),
(12, '0435553107', 'Advance IT', 'Services', '', '', 'Advance IT Services', '', '15', '68946fd731339_1754558423.jpg', 'VIP', 'active', '2025-08-07 09:20:23', '2025-08-07 09:20:23'),
(13, '0706293518', 'Kile', 'Otoc', 'kile@gmail.com', '08129837198237123', 'JVC Company', 'Manager', '892', '6895d3c191160_1754649537.jpg', 'VIP', 'active', '2025-08-08 10:38:57', '2025-08-08 10:38:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `event_attendance`
--
ALTER TABLE `event_attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_event_visitor` (`event_id`,`visitor_id`),
  ADD KEY `visitor_id` (`visitor_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`);

--
-- Indexes for table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_action` (`user_id`,`action`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user_preferences` (`user_id`);

--
-- Indexes for table `visitors`
--
ALTER TABLE `visitors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rfid_tag` (`rfid_tag`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `event_attendance`
--
ALTER TABLE `event_attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_preferences`
--
ALTER TABLE `user_preferences`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `visitors`
--
ALTER TABLE `visitors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `event_attendance`
--
ALTER TABLE `event_attendance`
  ADD CONSTRAINT `event_attendance_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_attendance_ibfk_2` FOREIGN KEY (`visitor_id`) REFERENCES `visitors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  ADD CONSTRAINT `user_activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_preferences`
--
ALTER TABLE `user_preferences`
  ADD CONSTRAINT `user_preferences_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
