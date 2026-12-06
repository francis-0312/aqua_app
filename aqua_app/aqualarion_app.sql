-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 06, 2026 at 10:31 AM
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
-- Database: `aqualarion_app`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `created_at`) VALUES
(1, 'admin', '$2y$10$rikt29UpJgtN/81M3dD26.4mNKbBjL6kFbOWAoHjQ9InJqymQNf0S', '2026-07-15 01:05:48');

-- --------------------------------------------------------

--
-- Table structure for table `alerts`
--

CREATE TABLE `alerts` (
  `id` int(11) NOT NULL,
  `water_diagnostic_id` int(11) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `details` text DEFAULT NULL,
  `severity` enum('warning','danger') NOT NULL DEFAULT 'warning',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  `location` varchar(20) NOT NULL DEFAULT 'CHS'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `alerts`
--

INSERT INTO `alerts` (`id`, `water_diagnostic_id`, `title`, `details`, `severity`, `created_at`, `is_read`, `location`) VALUES
(6, NULL, 'Unsafe water detected', 'pH 9.72 above safe range. Turbidity 7.38 NTU above safe limit. TDS 628.00 ppm above safe limit.', 'warning', '2026-07-19 01:05:48', 1, 'CHS'),
(7, NULL, 'Unsafe water detected', 'pH 9.82 above safe range. Turbidity 7.55 NTU above safe limit. TDS 652.00 ppm above safe limit.', 'warning', '2026-07-20 01:05:48', 1, 'CHS'),
(8, NULL, 'Unsafe water detected', 'pH 9.82 above safe range. Turbidity 7.55 NTU above safe limit. TDS 652.00 ppm above safe limit.', 'warning', '2026-02-20 01:05:48', 1, 'CHS'),
(9, NULL, 'Unsafe water detected', 'pH 9.72 above safe range. Turbidity 7.38 NTU above safe limit. TDS 628.00 ppm above safe limit.', 'warning', '2026-07-19 01:05:48', 1, 'CHS'),
(10, NULL, 'Unsafe water detected', 'pH 9.80 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', '2026-07-14 01:05:48', 1, 'CHS'),
(11, NULL, 'Unsafe water detected', 'pH 9.80 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', '2026-10-20 01:05:48', 1, 'CHS'),
(16, 262, 'Unsafe water detected', 'pH 4.80 below safe range. Turbidity 8.20 NTU above safe limit. TDS 650.00 ppm above safe limit. Fluorescence 2050.00 above safe limit.', 'warning', '2026-10-22 10:30:00', 1, 'CHS'),
(17, 264, 'Unsafe water detected', 'pH 5.50 below safe range. Turbidity 8.00 NTU above safe limit. TDS 620.00 ppm above safe limit. Temperature 33.00°C above safe range. Fluorescence 2600.00 above safe limit.', 'warning', '2026-10-22 14:06:13', 1, 'CHS'),
(18, 267, 'Unsafe water detected', 'Turbidity 6.20 NTU above safe limit.', 'warning', '2026-10-22 02:30:00', 1, 'CHS'),
(19, NULL, 'Water Status Normal', 'All parameters within safe range. pH 7.25, Turbidity 1.90 NTU', 'warning', '2026-10-22 01:15:00', 1, 'MIFO'),
(20, NULL, 'Water Status Normal', 'All parameters within safe range. pH 7.15, Turbidity 2.30 NTU', 'warning', '2026-10-22 02:30:00', 1, 'CAS'),
(21, NULL, 'Water Status Normal', 'All parameters within safe range. pH 6.95, Turbidity 2.10 NTU', 'warning', '2026-10-22 03:45:00', 1, 'HEB'),
(22, NULL, 'Water Status Normal', 'All parameters within safe range. pH 7.05, Turbidity 2.40 NTU', 'warning', '2026-10-22 04:00:00', 1, 'CAFETERIA'),
(23, NULL, 'Water Status Normal', 'All parameters within safe range. pH 7.30, Turbidity 1.80 NTU', 'warning', '2026-10-22 05:15:00', 1, 'CTEB'),
(24, NULL, 'Unsafe water detected', 'pH 5.20 below safe range. Turbidity 9.80 NTU above safe limit. TDS 780.00 ppm above safe limit. Temperature 18.50°C below safe range.', 'warning', '2026-10-24 08:19:17', 1, 'CHS'),
(27, NULL, 'CRITICAL: DANGER — All Water Quality Parameters Out of Range', 'pH 9.20 above safe range. Turbidity 12.00 NTU above safe limit. TDS 950.00 ppm above safe limit. Temperature 32.50°C above safe range.', 'danger', '2026-10-24 13:25:11', 1, 'CHS'),
(34, NULL, 'NOTICE: UNSAFE Water Conditions Detected', 'pH 9.50 above safe range. Turbidity 6.80 NTU above safe limit. TDS 610.00 ppm above safe limit.', 'warning', '2026-10-22 09:00:00', 1, 'CHS'),
(35, NULL, 'NOTICE: UNSAFE Water Conditions Detected', 'pH 9.40 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', '2026-11-10 16:46:31', 1, 'CHS'),
(36, NULL, 'NOTICE: UNSAFE Water Conditions Detected', 'pH 4.50 below safe range. Turbidity 8.50 NTU above safe limit. TDS 660.00 ppm above safe limit.', 'warning', '2026-11-10 16:46:31', 1, 'CHS'),
(37, NULL, 'NOTICE: UNSAFE Water Conditions Detected', 'pH 4.50 below safe range. Turbidity 8.50 NTU above safe limit. TDS 660.00 ppm above safe limit.', 'warning', '2026-11-10 16:47:08', 1, 'CHS');

-- --------------------------------------------------------

--
-- Table structure for table `maintenance`
--

CREATE TABLE `maintenance` (
  `id` int(11) NOT NULL,
  `title` varchar(180) NOT NULL,
  `details` text DEFAULT NULL,
  `status` enum('in_progress','done') NOT NULL DEFAULT 'in_progress',
  `scheduled_for` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `proof_photo` varchar(255) DEFAULT NULL,
  `location` varchar(20) NOT NULL DEFAULT 'CHS'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `maintenance`
--

INSERT INTO `maintenance` (`id`, `title`, `details`, `status`, `scheduled_for`, `created_at`, `proof_photo`, `location`) VALUES
(7, 'Water Filtration Replacement', '', 'done', '2026-10-10 18:23:00', '2026-10-04 10:23:23', 'uploads/maintenance/proof_7_1791113439.webp', 'CHS'),
(8, 'Water Filtration Replacement', 'Replace old water filters to ensure clean, safe water flow.', 'done', '2026-10-02 19:29:00', '2026-10-04 11:29:00', 'uploads/maintenance/proof_8_1791184703.png', 'CHS'),
(9, 'Repairing Sensors Cable', 'Inspect, repair, and restore signal cables for pH, TDS, turbidity, fluorescence, and temperature sensors — including diagnosing damage, splicing conductors, restoring shielding, waterproofing connections, testing continuity, verifying readings, and recalibrating to ensure accurate, stable water quality measurements.', 'done', '2026-10-01 12:15:00', '2026-10-04 12:35:10', 'uploads/maintenance/proof_9_1791117352.jpg', 'CHS'),
(10, 'Improve System Design', 'Design, develop, and deploy an integrated smart system to monitor, control, and sustain aquatic environments and water resources through real-time data, automation, and analytics.', 'done', '2026-09-15 10:15:00', '2026-10-04 14:22:34', 'uploads/maintenance/proof_10_1791123837.png', 'CHS'),
(18, 'Replacement of Filtration', '', 'done', '2026-10-20 15:55:00', '2026-10-22 17:53:35', 'uploads/maintenance/proof_18_1792691678.png', 'CAS');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `title` varchar(180) NOT NULL,
  `message` text NOT NULL,
  `severity` enum('info','warning','danger') NOT NULL DEFAULT 'info',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `student_id`, `title`, `message`, `severity`, `is_read`, `created_at`) VALUES
(48, NULL, 'Unsafe water alert', 'Water was flagged as UNSAFE on the latest reading. pH 9.50 above safe range. Turbidity 6.80 NTU above safe limit. TDS 610.00 ppm above safe limit.', 'warning', 0, '2026-10-22 09:00:00'),
(55, NULL, 'Unsafe water alert', 'Water was flagged as UNSAFE on the latest reading. pH 4.80 below safe range. Turbidity 8.20 NTU above safe limit. TDS 650.00 ppm above safe limit. Fluorescence 2050.00 above safe limit.', 'warning', 0, '2026-10-22 10:30:00'),
(62, NULL, 'Unsafe water alert', 'Water was flagged as UNSAFE on the latest reading. pH 5.50 below safe range. Turbidity 8.00 NTU above safe limit. TDS 620.00 ppm above safe limit. Temperature 33.00°C above safe range. Fluorescence 2600.00 above safe limit.', 'warning', 0, '2026-10-22 14:06:13'),
(69, NULL, 'Unsafe water alert — CHS', 'Location: CHS | Water was flagged as UNSAFE. Turbidity 6.20 NTU above safe limit.', 'warning', 0, '2026-10-22 02:30:00'),
(71, 6, 'Unsafe water alert — CHS', 'Location: CHS | Water was flagged as UNSAFE. Turbidity 6.20 NTU above safe limit.', 'warning', 1, '2026-10-22 02:30:00'),
(75, NULL, 'Unsafe water alert — CHS', 'Location: CHS | Water was flagged as UNSAFE. pH 5.20 below safe range. Turbidity 9.80 NTU above safe limit. TDS 780.00 ppm above safe limit. Temperature 18.50°C below safe range.', 'warning', 0, '2026-10-24 08:19:17'),
(96, 6, 'DANGER ALERT — CHS', 'Location: CHS | Water Status: DANGER — pH 9.20 above safe range. Turbidity 12.00 NTU above safe limit. TDS 950.00 ppm above safe limit. Temperature 32.50°C above safe range.', 'danger', 1, '2026-10-24 13:25:11'),
(107, 5, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.50 above safe range. Turbidity 6.80 NTU above safe limit. TDS 610.00 ppm above safe limit.', 'warning', 1, '2026-10-22 09:00:00'),
(110, 8, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.50 above safe range. Turbidity 6.80 NTU above safe limit. TDS 610.00 ppm above safe limit.', 'warning', 1, '2026-10-22 09:00:00'),
(111, NULL, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.50 above safe range. Turbidity 6.80 NTU above safe limit. TDS 610.00 ppm above safe limit.', 'warning', 1, '2026-10-22 09:00:00'),
(114, 5, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.40 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', 1, '2026-11-10 16:46:31'),
(115, 6, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.40 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', 1, '2026-11-10 16:46:31'),
(117, 8, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.40 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', 1, '2026-11-10 16:46:31'),
(118, NULL, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 9.40 above safe range. Turbidity 7.20 NTU above safe limit. TDS 620.00 ppm above safe limit.', 'warning', 0, '2026-11-10 16:46:31'),
(122, 5, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 4.50 below safe range. Turbidity 8.50 NTU above safe limit. TDS 660.00 ppm above safe limit.', 'warning', 1, '2026-11-10 16:47:08'),
(126, NULL, 'UNSAFE Water Alert — CHS', 'Location: CHS | Water Status: UNSAFE / WARNING — pH 4.50 below safe range. Turbidity 8.50 NTU above safe limit. TDS 660.00 ppm above safe limit.', 'warning', 0, '2026-11-10 16:47:08');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `sr_code` varchar(64) NOT NULL,
  `portal_code` varchar(64) NOT NULL,
  `full_name` varchar(120) DEFAULT NULL,
  `school_name` varchar(120) DEFAULT 'Batangas State University - Nasugbu Campus',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `sr_code`, `portal_code`, `full_name`, `school_name`, `is_active`, `created_at`) VALUES
(1, '23-79538', '23-79538', 'Rea Casinillo', 'Batangas State University - Nasugbu Campus', 1, '2026-07-15 01:05:48'),
(5, '23-71069', '23-71069', 'Angelito Calisnao', 'Batangas State University - Nasugbu Campus', 1, '2026-07-15 02:23:17'),
(6, '23-78570', '23-78570', 'Francis Cupo', 'Batangas State University - Nasugbu Campus', 1, '2026-07-15 02:55:57'),
(7, '23-70170', '23-70170', 'Lea Montano', 'Batangas State University - Nasugbu Campus', 1, '2026-07-25 05:32:50'),
(8, '23-77494', '23-77494', 'Micford Asuncion', 'Batangas State University - Nasugbu Campus', 1, '2026-07-27 02:30:35'),
(13, '23-73667', '23-73667', 'Eman Esguerra', 'Batangas State University - Nasugbu Campus', 1, '2026-11-13 20:05:14');

-- --------------------------------------------------------

--
-- Table structure for table `water_diagnostics`
--

CREATE TABLE `water_diagnostics` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `ph` decimal(5,2) DEFAULT NULL,
  `turbidity` decimal(6,2) DEFAULT NULL,
  `tds` decimal(8,2) DEFAULT NULL,
  `temperature_c` decimal(5,2) DEFAULT NULL,
  `safe_status` enum('safe','unsafe') NOT NULL DEFAULT 'safe',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `location` varchar(20) NOT NULL DEFAULT 'CHS'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `water_diagnostics`
--

INSERT INTO `water_diagnostics` (`id`, `student_id`, `ph`, `turbidity`, `tds`, `temperature_c`, `safe_status`, `created_at`, `location`) VALUES
(1, 6, 7.20, 1.80, 320.00, 26.50, 'safe', '2026-07-10 01:05:48', 'CHS'),
(2, 1, 7.50, 2.10, 340.00, 27.00, 'safe', '2026-07-11 01:05:48', 'CHS'),
(3, 1, 6.80, 3.50, 410.00, 25.80, 'safe', '2026-07-12 01:05:48', 'CHS'),
(4, NULL, 7.10, 1.50, 290.00, 26.00, 'safe', '2026-07-13 01:05:48', 'CHS'),
(261, 5, 9.50, 6.80, 610.00, 29.00, 'unsafe', '2026-10-22 09:00:00', 'CHS'),
(262, 1, 4.80, 8.20, 650.00, 21.50, 'unsafe', '2026-10-22 10:30:00', 'CHS'),
(263, NULL, 7.20, 2.10, 280.00, 25.00, 'safe', '2026-10-22 14:06:13', 'CHS'),
(264, 7, 5.50, 8.00, 620.00, 33.00, 'unsafe', '2026-10-22 14:06:13', 'CHS'),
(265, 1, 7.20, 2.10, 280.00, 25.00, 'safe', '2026-10-22 14:18:09', 'CHS'),
(266, 1, 7.25, 1.90, 310.00, 26.00, 'safe', '2026-10-22 01:15:00', 'MIFO'),
(267, NULL, 7.10, 6.20, 450.00, 27.50, 'unsafe', '2026-10-22 02:30:00', 'CAS'),
(269, NULL, 7.25, 1.90, 310.00, 26.00, 'safe', '2026-10-22 01:15:00', 'MIFO'),
(270, NULL, 7.15, 2.30, 360.00, 27.00, 'safe', '2026-10-22 02:30:00', 'CAS'),
(271, NULL, 6.95, 2.10, 380.00, 25.00, 'safe', '2026-10-22 03:45:00', 'HEB'),
(272, NULL, 7.05, 2.40, 420.00, 24.50, 'safe', '2026-10-22 04:00:00', 'CAFETERIA'),
(273, 7, 7.30, 1.80, 340.00, 28.00, 'safe', '2026-10-22 05:15:00', 'CTEB');

--
-- Triggers `water_diagnostics`
--
DELIMITER $$
CREATE TRIGGER `water_diagnostics_after_insert` AFTER INSERT ON `water_diagnostics` FOR EACH ROW BEGIN
    -- Only process when record is flagged as unsafe
    IF NEW.safe_status = 'unsafe' THEN
        
        -- Initialize variables
        SET @details_msg       = '';
        SET @out_of_range_count = 0;
        SET @total_sensors     = 4; -- Parameters: pH, Turbidity, TDS, Temperature

        -- Check pH (safe range: 6.5 – 8.5)
        IF NEW.ph < 6.5 OR NEW.ph > 8.5 THEN
            SET @details_msg = CONCAT(
                @details_msg,
                'pH ', NEW.ph,
                IF(NEW.ph < 6.5, ' below safe range. ', ' above safe range. ')
            );
            SET @out_of_range_count = @out_of_range_count + 1;
        END IF;

        -- Check Turbidity (safe limit: ≤ 5 NTU)
        IF NEW.turbidity > 5 THEN
            SET @details_msg = CONCAT(
                @details_msg,
                'Turbidity ', NEW.turbidity, ' NTU above safe limit. '
            );
            SET @out_of_range_count = @out_of_range_count + 1;
        END IF;

        -- Check TDS (safe limit: ≤ 500 ppm)
        IF NEW.tds > 500 THEN
            SET @details_msg = CONCAT(
                @details_msg,
                'TDS ', NEW.tds, ' ppm above safe limit. '
            );
            SET @out_of_range_count = @out_of_range_count + 1;
        END IF;

        -- Check Temperature (safe range: 20°C – 30°C)
        IF NEW.temperature_c < 20 OR NEW.temperature_c > 30 THEN
            SET @details_msg = CONCAT(
                @details_msg,
                'Temperature ', NEW.temperature_c, '°C ',
                IF(NEW.temperature_c < 20, 'below', 'above'), ' safe range. '
            );
            SET @out_of_range_count = @out_of_range_count + 1;
        END IF;

        -- Determine severity level
        -- DANGER  = All 4 parameters out of range
        -- WARNING = 1 to 3 parameters out of range
        IF @out_of_range_count = @total_sensors THEN
            SET @severity     = 'danger';
            SET @alert_title  = 'CRITICAL: DANGER — All Water Quality Parameters Out of Range';
            SET @notif_title  = 'DANGER ALERT — CHS';
            SET @status_label = 'DANGER';
        ELSE
            SET @severity     = 'warning';
            SET @alert_title  = 'NOTICE: UNSAFE Water Conditions Detected';
            SET @notif_title  = 'UNSAFE Water Alert — CHS';
            SET @status_label = 'UNSAFE / WARNING';
        END IF;

        -- Record alert in alerts table
        INSERT IGNORE INTO alerts 
            (water_diagnostic_id, location, title, details, severity, created_at)
        VALUES 
            (NEW.id, 'CHS', @alert_title, TRIM(@details_msg), @severity, NEW.created_at);

        -- Distribute notification to all students
        INSERT IGNORE INTO notifications 
            (student_id, title, message, severity, is_read, created_at)
        SELECT 
            s.id,
            @notif_title,
            CONCAT('Location: CHS | Water Status: ', @status_label, ' — ', TRIM(@details_msg)),
            @severity,
            0,
            NEW.created_at
        FROM students s;

    END IF;
END
$$
DELIMITER ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `alerts`
--
ALTER TABLE `alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_alert_severity` (`severity`),
  ADD KEY `idx_alert_created` (`created_at`),
  ADD KEY `fk_alert_diag` (`water_diagnostic_id`);

--
-- Indexes for table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_maint_status` (`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_no_duplicates` (`student_id`,`title`,`created_at`),
  ADD KEY `idx_notif_student` (`student_id`),
  ADD KEY `idx_notif_created` (`created_at`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sr_code` (`sr_code`),
  ADD UNIQUE KEY `portal_code` (`portal_code`),
  ADD KEY `idx_students_active` (`is_active`);

--
-- Indexes for table `water_diagnostics`
--
ALTER TABLE `water_diagnostics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_diag_student` (`student_id`),
  ADD KEY `idx_diag_status` (`safe_status`),
  ADD KEY `idx_diag_created` (`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `alerts`
--
ALTER TABLE `alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=146;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `water_diagnostics`
--
ALTER TABLE `water_diagnostics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=286;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `alerts`
--
ALTER TABLE `alerts`
  ADD CONSTRAINT `fk_alert_diag` FOREIGN KEY (`water_diagnostic_id`) REFERENCES `water_diagnostics` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notif_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `water_diagnostics`
--
ALTER TABLE `water_diagnostics`
  ADD CONSTRAINT `fk_water_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
