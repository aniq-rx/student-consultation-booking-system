-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 23, 2026 at 06:22 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `consultation_booking_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `full_name`, `username`, `password`, `email`) VALUES
('ADM001', 'System Administrator', 'admin', '123', 'admin@uum.edu.my'),
('ADM002', 'Siti Aminah', 'siti_admin', '123', 'siti.aminah@uum.edu.my');

-- --------------------------------------------------------

--
-- Table structure for table `consultation_booking`
--

CREATE TABLE `consultation_booking` (
  `booking_id` int(11) NOT NULL,
  `matric_no` varchar(20) NOT NULL,
  `slot_id` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `status` enum('Pending','Approved','Rejected','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `lecturer_remarks` varchar(255) DEFAULT NULL,
  `booked_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `consultation_request`
--

CREATE TABLE `consultation_request` (
  `request_id` int(11) NOT NULL,
  `matric_no` varchar(20) NOT NULL,
  `course_id` int(11) NOT NULL,
  `staff_no` varchar(20) NOT NULL,
  `requested_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `consultation_type` enum('Face-to-Face','Online') NOT NULL,
  `reason` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `consultation_slot`
--

CREATE TABLE `consultation_slot` (
  `slot_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `staff_no` varchar(20) NOT NULL,
  `slot_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `consultation_type` enum('Face-to-Face','Online') NOT NULL,
  `location` varchar(150) DEFAULT NULL,
  `meeting_link` varchar(255) DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course`
--

CREATE TABLE `course` (
  `course_id` int(11) NOT NULL,
  `staff_no` varchar(20) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `course_group` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course`
--

INSERT INTO `course` (`course_id`, `staff_no`, `course_code`, `course_name`, `course_group`) VALUES
(1, 'LEC101', 'STIWK2014', 'Software Engineering', 'A'),
(2, 'LEC102', 'STID3014', 'Database Systems', 'A'),
(3, 'LEC103', 'STIW2044', 'Human-Computer Interaction', 'B'),
(4, 'LEC104', 'STIW3084', 'Web Engineering', 'A'),
(5, 'STF001', 'STIA1123', 'Programming 2', 'C'),
(6, 'STF001', 'STIWK2014', 'Software Engineering', 'B');

-- --------------------------------------------------------

--
-- Table structure for table `enrollment`
--

CREATE TABLE `enrollment` (
  `enrollment_id` int(11) NOT NULL,
  `matric_no` varchar(20) NOT NULL,
  `course_id` int(11) NOT NULL,
  `enrollment_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollment`
--

INSERT INTO `enrollment` (`enrollment_id`, `matric_no`, `course_id`, `enrollment_date`) VALUES
(1, '294812', 1, '2026-10-01'),
(2, '294812', 2, '2026-10-01'),
(3, '294812', 3, '2026-10-01'),
(4, '294812', 5, '2026-10-01'),
(5, '294990', 6, '2026-10-02'),
(6, '295211', 1, '2026-10-02'),
(7, '294711', 1, '2026-10-03'),
(8, '309732', 5, '2026-10-04'),
(9, '309732', 6, '2026-12-03'),
(11, '295211', 5, '2026-12-04');

-- --------------------------------------------------------

--
-- Table structure for table `lecturer`
--

CREATE TABLE `lecturer` (
  `staff_no` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `department` varchar(100) NOT NULL,
  `office_location` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lecturer`
--

INSERT INTO `lecturer` (`staff_no`, `full_name`, `username`, `password`, `email`, `department`, `office_location`) VALUES
('LEC101', 'Dr. Nurul Huda', 'nurul_huda', '123', 'nurul.huda@uum.edu.my', 'School of Computing', 'SOC Building, Room 4.02'),
('LEC102', 'Assoc. Prof. Dr. Hafizuddin', 'hafizuddin', '123', 'hafizuddin@uum.edu.my', 'School of Computing', 'SOC Building, Room 3.14'),
('LEC103', 'Dr. Syafiqah Roslan', 'syafiqah_roslan', '123', 'syafiqah@uum.edu.my', 'School of Computing', 'SOC Building, Room 2.05'),
('LEC104', 'Dr. Amirul Hakim', 'amirul_hakim', '123', 'amirul.hakim@uum.edu.my', 'School of Computing', 'SOC Building, Room 3.01'),
('STF001', 'Dr. Ahmad Faris bin Ismail', 'ahmad_faris', '123', 'ahmad.faris@uum.edu.my', 'School of Computing', 'SOC Building, Room 4.10');

-- --------------------------------------------------------

--
-- Table structure for table `notification`
--

CREATE TABLE `notification` (
  `notification_id` int(11) NOT NULL,
  `recipient_role` enum('student','lecturer','admin') NOT NULL,
  `recipient_id` varchar(20) NOT NULL,
  `message` varchar(255) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `matric_no` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `department` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`matric_no`, `full_name`, `username`, `password`, `email`, `department`) VALUES
('294711', 'Haziq Zulkifli', 'haziq_zulkifli', '123', 'haziq_zulkifli@student.uum.edu.my', NULL),
('294812', 'Aina Sofea', 'aina_sofea', '123', 'aina_sofea@student.uum.edu.my', NULL),
('294990', 'Nurul Izzah', 'nurul_izzah', '123', 'nurul_izzah@student.uum.edu.my', NULL),
('295211', 'Faris Haikal', 'faris_haikal', '123', 'faris_haikal@student.uum.edu.my', NULL),
('301234', 'Muhammad Khairul Amar', 'khairul_amar', '123', 'khairul_amar@soc.uum.edu.my', NULL),
('30456', 'Jun Hwa', 'jun_hwa', '123', 'jun_hwa@soc.uum.edu.my', 'SE'),
('309732', 'Muhammad Aniq Raizal bin Abdullah', 'aniq_raizal', '1234', 'aniq_raizal@student.uum.edu.my', 'School Of Computing'),
('546254', 'Khai', 'khai_mai', '123', 'khai_mai@soc.uum.edu.my', 'SE');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `consultation_booking`
--
ALTER TABLE `consultation_booking`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `fk_booking_student` (`matric_no`),
  ADD KEY `idx_slot_id` (`slot_id`);

--
-- Indexes for table `consultation_request`
--
ALTER TABLE `consultation_request`
  ADD PRIMARY KEY (`request_id`),
  ADD KEY `fk_request_student` (`matric_no`),
  ADD KEY `fk_request_course` (`course_id`),
  ADD KEY `fk_request_lecturer` (`staff_no`);

--
-- Indexes for table `consultation_slot`
--
ALTER TABLE `consultation_slot`
  ADD PRIMARY KEY (`slot_id`),
  ADD KEY `fk_slot_course` (`course_id`),
  ADD KEY `fk_slot_lecturer` (`staff_no`);

--
-- Indexes for table `course`
--
ALTER TABLE `course`
  ADD PRIMARY KEY (`course_id`),
  ADD KEY `fk_course_lecturer` (`staff_no`);

--
-- Indexes for table `enrollment`
--
ALTER TABLE `enrollment`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD UNIQUE KEY `uq_student_course` (`matric_no`,`course_id`),
  ADD KEY `fk_enrollment_course` (`course_id`);

--
-- Indexes for table `lecturer`
--
ALTER TABLE `lecturer`
  ADD PRIMARY KEY (`staff_no`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_recipient` (`recipient_role`,`recipient_id`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`matric_no`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `consultation_booking`
--
ALTER TABLE `consultation_booking`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `consultation_request`
--
ALTER TABLE `consultation_request`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `consultation_slot`
--
ALTER TABLE `consultation_slot`
  MODIFY `slot_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `course`
--
ALTER TABLE `course`
  MODIFY `course_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `enrollment`
--
ALTER TABLE `enrollment`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `notification`
--
ALTER TABLE `notification`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `consultation_booking`
--
ALTER TABLE `consultation_booking`
  ADD CONSTRAINT `fk_booking_slot` FOREIGN KEY (`slot_id`) REFERENCES `consultation_slot` (`slot_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_student` FOREIGN KEY (`matric_no`) REFERENCES `student` (`matric_no`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `consultation_request`
--
ALTER TABLE `consultation_request`
  ADD CONSTRAINT `fk_request_course` FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_request_lecturer` FOREIGN KEY (`staff_no`) REFERENCES `lecturer` (`staff_no`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_request_student` FOREIGN KEY (`matric_no`) REFERENCES `student` (`matric_no`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `consultation_slot`
--
ALTER TABLE `consultation_slot`
  ADD CONSTRAINT `fk_slot_course` FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_slot_lecturer` FOREIGN KEY (`staff_no`) REFERENCES `lecturer` (`staff_no`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `course`
--
ALTER TABLE `course`
  ADD CONSTRAINT `fk_course_lecturer` FOREIGN KEY (`staff_no`) REFERENCES `lecturer` (`staff_no`) ON UPDATE CASCADE;

--
-- Constraints for table `enrollment`
--
ALTER TABLE `enrollment`
  ADD CONSTRAINT `fk_enrollment_course` FOREIGN KEY (`course_id`) REFERENCES `course` (`course_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_enrollment_student` FOREIGN KEY (`matric_no`) REFERENCES `student` (`matric_no`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
