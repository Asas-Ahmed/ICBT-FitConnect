-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 25, 2025 at 12:07 PM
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
-- Database: `fitconnect_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `attendance_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `class_id` int(11) DEFAULT NULL,
  `date` date DEFAULT NULL,
  `status` enum('Present','Absent','Excused') DEFAULT NULL,
  `check_in_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`attendance_id`, `member_id`, `class_id`, `date`, `status`, `check_in_time`) VALUES
(1, 3, 1, '2025-06-20', 'Present', '09:00:00'),
(2, 3, 2, '2025-06-21', 'Absent', NULL),
(3, 3, 1, '2025-06-22', 'Excused', '09:15:00'),
(5, 3, 6, '2025-06-25', 'Present', '13:42:15');

-- --------------------------------------------------------

--
-- Table structure for table `classbooking`
--

CREATE TABLE `classbooking` (
  `booking_id` int(11) NOT NULL,
  `class_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `booking_date` datetime DEFAULT current_timestamp(),
  `status` enum('booked','cancelled','attended') DEFAULT 'booked'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classbooking`
--

INSERT INTO `classbooking` (`booking_id`, `class_id`, `member_id`, `booking_date`, `status`) VALUES
(1, 1, 3, '2025-06-20 08:00:00', 'booked'),
(2, 2, 3, '2025-06-21 08:00:00', 'cancelled'),
(3, 1, 3, '2025-06-22 08:00:00', 'attended'),
(4, 1, 3, '2025-06-20 08:00:00', 'booked'),
(5, 2, 3, '2025-06-21 08:00:00', 'cancelled'),
(6, 1, 3, '2025-06-22 08:00:00', 'attended'),
(7, 3, 3, '2025-06-22 09:00:00', 'booked');

-- --------------------------------------------------------

--
-- Table structure for table `classsession`
--

CREATE TABLE `classsession` (
  `class_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `schedule_time` datetime DEFAULT NULL,
  `trainer_id` int(11) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') DEFAULT 'scheduled',
  `created_on` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classsession`
--

INSERT INTO `classsession` (`class_id`, `title`, `description`, `schedule_time`, `trainer_id`, `capacity`, `location`, `status`, `created_on`) VALUES
(1, 'Yoga Class', 'A relaxing yoga session.', '2025-06-20 09:00:00', 2, 20, 'Studio A', 'scheduled', '2025-06-23 12:48:13'),
(2, 'HIIT Training', 'High-intensity interval training.', '2025-06-21 09:00:00', 1, 15, 'Gym Floor', 'scheduled', '2025-06-23 12:48:13'),
(3, 'Pilates', 'A core strengthening class.', '2025-06-22 10:00:00', 1, 10, 'Studio B', 'scheduled', '2025-06-23 12:48:13'),
(4, 'Strength Training', 'Build muscle and strength.', '2025-06-23 07:00:00', 2, 12, 'Weight Room', 'scheduled', '2025-06-23 12:48:13'),
(5, 'Zumba', 'Dance your way to fitness.', '2025-06-24 06:00:00', 1, 25, 'Dance Studio', 'scheduled', '2025-06-23 12:48:13'),
(6, 'Kickboxing', 'A high-energy workout.', '2025-06-25 08:00:00', 2, 15, 'Gym Floor', 'scheduled', '2025-06-23 12:48:13');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `submitted_on` datetime DEFAULT current_timestamp(),
  `type` enum('feedback','inquiry') DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`feedback_id`, `member_id`, `message`, `submitted_on`, `type`) VALUES
(1, 3, 'Great class! Really enjoyed the yoga session.', '2025-06-20 10:00:00', 'feedback'),
(2, 3, 'Would love to see more HIIT classes.', '2025-06-21 10:00:00', 'inquiry');

-- --------------------------------------------------------

--
-- Table structure for table `goals`
--

CREATE TABLE `goals` (
  `goal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `goal_description` text NOT NULL,
  `target_date` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `goals`
--

INSERT INTO `goals` (`goal_id`, `user_id`, `goal_description`, `target_date`) VALUES
(1, 3, 'Lose 5 kg', '2025-09-20'),
(2, 3, 'Run a 5K', '2025-08-15');

-- --------------------------------------------------------

--
-- Table structure for table `member`
--

CREATE TABLE `member` (
  `member_id` int(11) NOT NULL,
  `age` int(11) DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `fitness_goal` varchar(255) DEFAULT NULL,
  `health_issues` text DEFAULT NULL,
  `join_date` date DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `qr_token` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `member`
--

INSERT INTO `member` (`member_id`, `age`, `gender`, `fitness_goal`, `health_issues`, `join_date`, `user_id`, `qr_token`) VALUES
(3, 21, 'male', 'Weight Loss', 'test', '2025-06-14', 3, 'f69437d3df0f30611b4b77e1184156ac');

-- --------------------------------------------------------

--
-- Table structure for table `nutrition_plan`
--

CREATE TABLE `nutrition_plan` (
  `plan_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `trainer_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  `created_on` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nutrition_plan`
--

INSERT INTO `nutrition_plan` (`plan_id`, `member_id`, `trainer_id`, `title`, `details`, `start_date`, `end_date`, `status`, `created_on`) VALUES
(1, 3, 2, 'Weight Loss Plan', 'A balanced diet plan for weight loss.', '2025-06-20', '2025-09-20', 'active', '2025-06-23 12:51:05');

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_method` enum('cash','card','online') DEFAULT NULL,
  `date` date DEFAULT NULL,
  `status` enum('Paid','Pending','Failed') DEFAULT NULL,
  `receipt_no` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment`
--

INSERT INTO `payment` (`payment_id`, `member_id`, `amount`, `payment_method`, `date`, `status`, `receipt_no`) VALUES
(1, 3, 5000.00, 'card', '2025-06-01', 'Paid', 'R12345'),
(2, 3, 2000.00, 'cash', '2025-06-15', 'Paid', 'R12346'),
(3, 3, 3500.00, 'cash', '2025-06-23', 'Pending', 'REC1750679866538');

-- --------------------------------------------------------

--
-- Table structure for table `performance_log`
--

CREATE TABLE `performance_log` (
  `log_id` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `workout_date` date DEFAULT NULL,
  `duration` int(11) DEFAULT NULL,
  `intensity` enum('low','medium','high') DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_on` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `performance_log`
--

INSERT INTO `performance_log` (`log_id`, `member_id`, `workout_date`, `duration`, `intensity`, `notes`, `created_on`) VALUES
(1, 3, '2025-06-20', 60, 'medium', 'Felt great after the workout.', '2025-06-23 12:51:37'),
(2, 3, '2025-06-21', 45, 'high', 'Pushed myself harder today!', '2025-06-23 12:51:37');

-- --------------------------------------------------------

--
-- Table structure for table `report`
--

CREATE TABLE `report` (
  `report_id` int(11) NOT NULL,
  `generated_by` int(11) DEFAULT NULL,
  `report_type` varchar(100) DEFAULT NULL,
  `created_on` datetime DEFAULT current_timestamp(),
  `content` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `report`
--

INSERT INTO `report` (`report_id`, `generated_by`, `report_type`, `created_on`, `content`) VALUES
(1, 1, 'Monthly Attendance', '2025-06-22 12:00:00', 'Attendance report for June 2025.');

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `reward_description` text NOT NULL,
  `earned_date` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`reward_id`, `user_id`, `reward_description`, `earned_date`) VALUES
(1, 3, 'Free Personal Training Session', '2025-06-22 12:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `store_products`
--

CREATE TABLE `store_products` (
  `product_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `category` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `store_products`
--

INSERT INTO `store_products` (`product_id`, `name`, `description`, `price`, `stock`, `created_at`, `category`) VALUES
(1, 'Fitness Tracker', 'A smart fitness tracker to monitor your health and activity.', 4999.99, 150, '2025-06-23 12:34:19', 'Wearables'),
(2, 'Yoga Mat', 'High-quality yoga mat for comfort and stability during workouts.', 1999.99, 75, '2025-06-23 12:34:19', 'Fitness Equipment'),
(3, 'Dumbbell Set', 'Adjustable dumbbell set for versatile strength training.', 7999.99, 50, '2025-06-23 12:34:19', 'Weights'),
(4, 'Resistance Bands', 'Durable resistance bands for strength training and flexibility.', 1499.99, 200, '2025-06-23 12:34:19', 'Fitness Equipment'),
(5, 'Protein Powder', 'High-quality protein powder for muscle recovery and growth.', 2999.99, 100, '2025-06-23 12:34:19', 'Nutrition'),
(6, 'Water Bottle', 'Insulated water bottle to keep your drinks cold or hot.', 999.99, 300, '2025-06-23 12:34:19', 'Accessories'),
(7, 'Jump Rope', 'Lightweight jump rope for cardio workouts.', 499.99, 120, '2025-06-23 12:34:19', 'Fitness Equipment'),
(8, 'Kettlebell', 'Cast iron kettlebell for strength and conditioning workouts.', 3499.99, 80, '2025-06-23 12:34:19', 'Weights'),
(9, 'Foam Roller', 'Foam roller for muscle recovery and tension relief.', 1499.99, 60, '2025-06-23 12:34:19', 'Recovery'),
(10, 'Gym Bag', 'Spacious gym bag to carry all your workout essentials.', 1999.99, 40, '2025-06-23 12:34:19', 'Accessories');

-- --------------------------------------------------------

--
-- Table structure for table `trainer`
--

CREATE TABLE `trainer` (
  `trainer_id` int(11) NOT NULL,
  `specialization` varchar(255) DEFAULT NULL,
  `experience_years` int(11) DEFAULT NULL,
  `certifications` text DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainer`
--

INSERT INTO `trainer` (`trainer_id`, `specialization`, `experience_years`, `certifications`, `bio`, `user_id`) VALUES
(1, 'Fitness Trainer', 5, 'Certified Personal Trainer', 'Passionate about helping clients achieve their fitness goals.', 4),
(2, 'Yoga Instructor', 3, 'Yoga Alliance Certified', 'Specializes in Hatha and Vinyasa yoga.', 5),
(3, 'Personal Trainer', 5, 'ACE Certified, NASM Certified', 'Passionate about fitness and helping clients achieve their goals.', 3);

-- --------------------------------------------------------

--
-- Table structure for table `trainer_members`
--

CREATE TABLE `trainer_members` (
  `trainer_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainer_members`
--

INSERT INTO `trainer_members` (`trainer_id`, `member_id`) VALUES
(1, 3),
(2, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','trainer','member') NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `status` enum('active','inactive') DEFAULT 'active',
  `reset_token` varchar(255) DEFAULT NULL,
  `token_expiry` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `phone_number`, `password`, `role`, `profile_picture`, `created_at`, `status`, `reset_token`, `token_expiry`) VALUES
(1, 'Asas', 'asas@gmail.com', '0712345678', '$2y$10$pbU6WB2HH57MeylWUD38XukExs5SZQ/YjB.CT7wuikyDaC12pwjIi', 'admin', NULL, '0000-00-00 00:00:00', 'active', '1e6a56d6ddfcedc5a08f8cace6a35494b396473332fdb988940c58c9297279d6', '2025-06-12 12:19:52'),
(2, 'Alice', 'alice@sample.com', '0771234567', '$2y$10$AvR1Lz2.Al0g3yQJiQN4su0NzJDX.maZOkgsKqDr3cWlo5BO9YNXO', 'trainer', NULL, '2025-06-09 15:42:37', 'active', NULL, NULL),
(3, 'Bob', 'bob@example.com', '0812345678', '$2y$10$YeGSzm1.UUrKXyv.btyUp.ltiYcO77eH21iTWu8k/tQ9PzXTsXAlW', 'member', NULL, '2025-06-14 18:49:27', 'active', NULL, NULL),
(4, 'Daniel Perera', 'daniel@gmail.com', '0717489537', '$2y$10$7Fmuyq.szDrrvO3RwJiQcepChAcl1eOXhMIWX2V8O/uIT.50v53ui', 'trainer', NULL, '2025-06-23 10:32:51', 'active', NULL, NULL),
(5, 'Ravi Desai', 'ravi@outlook.com', '0777925327', '$2y$10$Aucf3LzFNihxUST8IqLawu1O4CjxaRGPUi31oAxC7U8KeXNxH/yO2', 'trainer', NULL, '2025-06-23 10:33:31', 'active', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `workoutplan`
--

CREATE TABLE `workoutplan` (
  `plan_id` int(11) NOT NULL,
  `trainer_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `plan_title` varchar(255) DEFAULT NULL,
  `plan_details` text DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('active','completed','cancelled') DEFAULT 'active',
  `created_on` datetime DEFAULT current_timestamp(),
  `updated_on` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `workoutplan`
--

INSERT INTO `workoutplan` (`plan_id`, `trainer_id`, `member_id`, `plan_title`, `plan_details`, `start_date`, `end_date`, `status`, `created_on`, `updated_on`) VALUES
(5, 1, 3, 'Beginner Strength Training', '[{\"exercise\":\"Push Up\",\"sets\":\"3\",\"reps\":\"10\"},{\"exercise\":\"Squat\",\"sets\":\"3\",\"reps\":\"15\"},{\"exercise\":\"Plank\",\"sets\":\"3\",\"reps\":\"30 seconds\"}]', '2023-10-01', '2023-10-31', 'active', '2025-06-23 17:56:03', '2025-06-23 19:12:10'),
(6, 2, 3, 'Advanced Cardio Routine', '[{\"exercise\":\"Running\",\"sets\":\"5\",\"reps\":\"5 minutes\"},{\"exercise\":\"Jump Rope\",\"sets\":\"4\",\"reps\":\"1 minute\"},{\"exercise\":\"Burpees\",\"sets\":\"3\",\"reps\":\"10\"}]', '2023-09-15', '2023-10-15', 'active', '2025-06-23 17:56:03', '2025-06-23 19:12:10'),
(7, 1, 3, 'Weight Loss Program', '[{\"exercise\":\"Lunges\",\"sets\":\"3\",\"reps\":\"12\"},{\"exercise\":\"Mountain Climbers\",\"sets\":\"4\",\"reps\":\"30 seconds\"},{\"exercise\":\"Sit Up\",\"sets\":\"3\",\"reps\":\"15\"}]', '2023-10-05', '2023-11-05', 'active', '2025-06-23 17:56:03', '2025-06-23 19:12:10'),
(8, 2, 3, 'Full Body Workout', '[{\"exercise\":\"Deadlift\",\"sets\":\"4\",\"reps\":\"8\"},{\"exercise\":\"Bench Press\",\"sets\":\"4\",\"reps\":\"10\"},{\"exercise\":\"Pull Up\",\"sets\":\"3\",\"reps\":\"5\"}]', '2023-10-10', '2023-11-10', 'active', '2025-06-23 17:56:03', '2025-06-25 09:57:27'),
(9, 2, 3, 'Flexibility and Mobility', '[{\"exercise\":\"Yoga\",\"sets\":\"3\",\"reps\":\"30 minutes\"},{\"exercise\":\"Dynamic Stretching\",\"sets\":\"3\",\"reps\":\"10\"},{\"exercise\":\"Foam Rolling\",\"sets\":\"3\",\"reps\":\"15 minutes\"}]', '2023-10-12', '2023-11-12', 'active', '2025-06-23 17:56:03', '2025-06-23 19:14:28'),
(12, 1, 3, 'Powerlifting Program', '[{\"exercise\":\"Squat\",\"sets\":\"5\",\"reps\":\"5\"},{\"exercise\":\"Deadlift\",\"sets\":\"5\",\"reps\":\"5\"},{\"exercise\":\"Bench Press\",\"sets\":\"5\",\"reps\":\"5\"}]', '2023-10-15', '2023-11-15', 'active', '2025-06-23 18:03:08', '2025-06-23 19:12:10');

-- --------------------------------------------------------

--
-- Table structure for table `workouts`
--

CREATE TABLE `workouts` (
  `workout_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `workout_date` date NOT NULL,
  `duration` int(11) NOT NULL,
  `calories_burned` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `workouts`
--

INSERT INTO `workouts` (`workout_id`, `user_id`, `workout_date`, `duration`, `calories_burned`) VALUES
(1, 3, '2025-06-20', 60, 500),
(2, 3, '2025-06-21', 45, 400);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`attendance_id`),
  ADD KEY `fk_attendance_member` (`member_id`),
  ADD KEY `fk_attendance_class` (`class_id`);

--
-- Indexes for table `classbooking`
--
ALTER TABLE `classbooking`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `classsession`
--
ALTER TABLE `classsession`
  ADD PRIMARY KEY (`class_id`),
  ADD KEY `fk_classsession_trainer` (`trainer_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `goals`
--
ALTER TABLE `goals`
  ADD PRIMARY KEY (`goal_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `member`
--
ALTER TABLE `member`
  ADD PRIMARY KEY (`member_id`),
  ADD UNIQUE KEY `qr_token` (`qr_token`);

--
-- Indexes for table `nutrition_plan`
--
ALTER TABLE `nutrition_plan`
  ADD PRIMARY KEY (`plan_id`),
  ADD KEY `member_id` (`member_id`),
  ADD KEY `trainer_id` (`trainer_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_payment_member` (`member_id`);

--
-- Indexes for table `performance_log`
--
ALTER TABLE `performance_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `report`
--
ALTER TABLE `report`
  ADD PRIMARY KEY (`report_id`),
  ADD KEY `generated_by` (`generated_by`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`reward_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `store_products`
--
ALTER TABLE `store_products`
  ADD PRIMARY KEY (`product_id`);

--
-- Indexes for table `trainer`
--
ALTER TABLE `trainer`
  ADD PRIMARY KEY (`trainer_id`);

--
-- Indexes for table `trainer_members`
--
ALTER TABLE `trainer_members`
  ADD PRIMARY KEY (`trainer_id`,`member_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `workoutplan`
--
ALTER TABLE `workoutplan`
  ADD PRIMARY KEY (`plan_id`),
  ADD KEY `trainer_id` (`trainer_id`),
  ADD KEY `member_id` (`member_id`);

--
-- Indexes for table `workouts`
--
ALTER TABLE `workouts`
  ADD PRIMARY KEY (`workout_id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `attendance_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `classbooking`
--
ALTER TABLE `classbooking`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `classsession`
--
ALTER TABLE `classsession`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `goals`
--
ALTER TABLE `goals`
  MODIFY `goal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `member`
--
ALTER TABLE `member`
  MODIFY `member_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `nutrition_plan`
--
ALTER TABLE `nutrition_plan`
  MODIFY `plan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `performance_log`
--
ALTER TABLE `performance_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `report`
--
ALTER TABLE `report`
  MODIFY `report_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `store_products`
--
ALTER TABLE `store_products`
  MODIFY `product_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `workoutplan`
--
ALTER TABLE `workoutplan`
  MODIFY `plan_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `workouts`
--
ALTER TABLE `workouts`
  MODIFY `workout_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classsession` (`class_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_attendance_class` FOREIGN KEY (`class_id`) REFERENCES `classsession` (`class_id`),
  ADD CONSTRAINT `fk_attendance_member` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`);

--
-- Constraints for table `classbooking`
--
ALTER TABLE `classbooking`
  ADD CONSTRAINT `classbooking_ibfk_1` FOREIGN KEY (`class_id`) REFERENCES `classsession` (`class_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `classbooking_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `classsession`
--
ALTER TABLE `classsession`
  ADD CONSTRAINT `classsession_ibfk_1` FOREIGN KEY (`trainer_id`) REFERENCES `trainer` (`trainer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_classsession_trainer` FOREIGN KEY (`trainer_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `goals`
--
ALTER TABLE `goals`
  ADD CONSTRAINT `goals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `member`
--
ALTER TABLE `member`
  ADD CONSTRAINT `fk_member_user` FOREIGN KEY (`member_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `member_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `nutrition_plan`
--
ALTER TABLE `nutrition_plan`
  ADD CONSTRAINT `nutrition_plan_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `nutrition_plan_ibfk_2` FOREIGN KEY (`trainer_id`) REFERENCES `trainer` (`trainer_id`) ON DELETE SET NULL;

--
-- Constraints for table `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_member` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `performance_log`
--
ALTER TABLE `performance_log`
  ADD CONSTRAINT `performance_log_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `report`
--
ALTER TABLE `report`
  ADD CONSTRAINT `report_ibfk_1` FOREIGN KEY (`generated_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `rewards`
--
ALTER TABLE `rewards`
  ADD CONSTRAINT `rewards_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `trainer_members`
--
ALTER TABLE `trainer_members`
  ADD CONSTRAINT `trainer_members_ibfk_1` FOREIGN KEY (`trainer_id`) REFERENCES `trainer` (`trainer_id`),
  ADD CONSTRAINT `trainer_members_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`);

--
-- Constraints for table `workoutplan`
--
ALTER TABLE `workoutplan`
  ADD CONSTRAINT `workoutplan_ibfk_1` FOREIGN KEY (`trainer_id`) REFERENCES `trainer` (`trainer_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `workoutplan_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `member` (`member_id`) ON DELETE CASCADE;

--
-- Constraints for table `workouts`
--
ALTER TABLE `workouts`
  ADD CONSTRAINT `workouts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
