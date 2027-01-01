-- Personal Fitness Tracker | Initial production schema (MariaDB)
-- Import once into a new, empty database. No accounts or sample records.
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- ============================================================
-- PART 1: SCHEMA (Tables)
-- ============================================================

-- --------------------------------------------------------
-- Table structure for table `activity_logs`
-- --------------------------------------------------------
CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL COMMENT 'e.g., login, create_routine, update_profile',
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `fitness_tips`
-- --------------------------------------------------------
CREATE TABLE `fitness_tips` (
  `tip_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `category` enum('nutrition','workout','mental_health','general','recovery') NOT NULL,
  `author_id` int(11) DEFAULT NULL COMMENT 'Admin who created the tip',
  `image_url` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) DEFAULT 0,
  `views` int(11) DEFAULT 0,
  `status` enum('published','draft','archived') NOT NULL DEFAULT 'published',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `meal_logs`
-- --------------------------------------------------------
CREATE TABLE `meal_logs` (
  `meal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `meal_date` date NOT NULL,
  `meal_type` enum('breakfast','lunch','dinner','snack') NOT NULL,
  `meal_name` varchar(255) NOT NULL,
  `calories` int(11) DEFAULT NULL,
  `protein_grams` decimal(6,2) DEFAULT NULL,
  `carbs_grams` decimal(6,2) DEFAULT NULL,
  `fats_grams` decimal(6,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('feedback_reply','routine_update','achievement','reminder','system') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL COMMENT 'ID of related entity (feedback_id, routine_id, etc)',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `password_resets`
-- --------------------------------------------------------
CREATE TABLE `password_resets` (
  `reset_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `routine_exercises`
-- --------------------------------------------------------
CREATE TABLE `routine_exercises` (
  `exercise_id` int(11) NOT NULL,
  `routine_id` int(11) NOT NULL,
  `exercise_name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sets` int(11) DEFAULT NULL,
  `reps` int(11) DEFAULT NULL,
  `duration_seconds` int(11) DEFAULT NULL,
  `rest_seconds` int(11) DEFAULT NULL,
  `order_position` int(11) NOT NULL DEFAULT 1 COMMENT 'Order in the routine',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `trainers`
-- --------------------------------------------------------
CREATE TABLE `trainers` (
  `trainer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `specialization` varchar(255) DEFAULT NULL COMMENT 'e.g., Yoga, Cardio, Strength Training',
  `certification` varchar(255) DEFAULT NULL,
  `experience_years` int(11) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `rating` decimal(3,2) DEFAULT 0.00 COMMENT 'Average rating out of 5',
  `total_reviews` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `trainer_responses`
-- --------------------------------------------------------
CREATE TABLE `trainer_responses` (
  `response_id` int(11) NOT NULL,
  `feedback_id` int(11) NOT NULL,
  `trainer_id` int(11) NOT NULL,
  `response_text` text NOT NULL,
  `suggestions` text DEFAULT NULL COMMENT 'Suggested modifications to routine',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `role` enum('admin','trainer','user') NOT NULL DEFAULT 'user',
  `status` enum('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `height` decimal(5,2) DEFAULT NULL COMMENT 'Height in cm',
  `weight` decimal(5,2) DEFAULT NULL COMMENT 'Weight in kg',
  `phone` varchar(20) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `fitness_goal` enum('weight_loss','muscle_gain','maintain','endurance','flexibility') DEFAULT NULL,
  `target_weight` decimal(5,2) DEFAULT NULL COMMENT 'Target weight in kg',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `user_feedback`
-- --------------------------------------------------------
CREATE TABLE `user_feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `routine_id` int(11) NOT NULL,
  `trainer_id` int(11) DEFAULT NULL COMMENT 'Trainer who created the routine',
  `rating` int(11) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `status` enum('pending','reviewed','replied') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `user_progress`
-- --------------------------------------------------------
CREATE TABLE `user_progress` (
  `progress_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `record_date` date NOT NULL,
  `current_weight` decimal(5,2) DEFAULT NULL,
  `weight_change` decimal(5,2) DEFAULT NULL COMMENT 'Change from previous record',
  `total_workouts` int(11) DEFAULT 0,
  `total_calories_burned` int(11) DEFAULT 0,
  `total_workout_minutes` int(11) DEFAULT 0,
  `avg_daily_calories` int(11) DEFAULT NULL,
  `avg_water_intake_ml` int(11) DEFAULT NULL,
  `streak_days` int(11) DEFAULT 0 COMMENT 'Consecutive days with activity',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `user_routines`
-- --------------------------------------------------------
CREATE TABLE `user_routines` (
  `user_routine_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `routine_id` int(11) NOT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) DEFAULT 1,
  `progress_percentage` decimal(5,2) DEFAULT 0.00,
  `last_workout_date` date DEFAULT NULL,
  `total_workouts_completed` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `water_intake_logs`
-- --------------------------------------------------------
CREATE TABLE `water_intake_logs` (
  `water_log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `log_date` date NOT NULL,
  `intake_ml` int(11) NOT NULL COMMENT 'Water intake in milliliters',
  `target_ml` int(11) DEFAULT 2000 COMMENT 'Daily target in ml',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `workout_logs`
-- --------------------------------------------------------
CREATE TABLE `workout_logs` (
  `log_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `routine_id` int(11) DEFAULT NULL COMMENT 'NULL if custom workout',
  `workout_date` date NOT NULL,
  `workout_type` varchar(100) NOT NULL COMMENT 'e.g., Running, Gym, Yoga',
  `duration_minutes` int(11) NOT NULL,
  `calories_burned` int(11) DEFAULT NULL,
  `intensity` enum('low','moderate','high','very_high') DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table structure for table `workout_routines`
-- --------------------------------------------------------
CREATE TABLE `workout_routines` (
  `routine_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `creator_id` int(11) DEFAULT NULL COMMENT 'Trainer or Admin who created it (NULL if creator deleted)',
  `difficulty_level` enum('beginner','intermediate','advanced') NOT NULL,
  `duration_minutes` int(11) NOT NULL COMMENT 'Estimated duration in minutes',
  `category` enum('cardio','strength','flexibility','hiit','yoga','mixed') NOT NULL,
  `equipment_needed` text DEFAULT NULL COMMENT 'Comma-separated list of equipment',
  `target_muscle_groups` text DEFAULT NULL COMMENT 'Comma-separated muscle groups',
  `calories_burned_estimate` int(11) DEFAULT NULL COMMENT 'Estimated calories per session',
  `is_public` tinyint(1) DEFAULT 1,
  `views` int(11) DEFAULT 0,
  `followers_count` int(11) DEFAULT 0,
  `status` enum('active','draft','archived') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Indexes
-- --------------------------------------------------------
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_created` (`created_at`);

ALTER TABLE `fitness_tips`
  ADD PRIMARY KEY (`tip_id`),
  ADD KEY `author_id` (`author_id`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_featured` (`is_featured`);
ALTER TABLE `fitness_tips` ADD FULLTEXT KEY `idx_search` (`title`,`content`);

ALTER TABLE `meal_logs`
  ADD PRIMARY KEY (`meal_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`meal_date`),
  ADD KEY `idx_type` (`meal_type`),
  ADD KEY `idx_meal_user_date` (`user_id`,`meal_date`);

ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_read` (`is_read`),
  ADD KEY `idx_type` (`type`);

ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`reset_id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user` (`user_id`);

ALTER TABLE `routine_exercises`
  ADD PRIMARY KEY (`exercise_id`),
  ADD KEY `idx_routine` (`routine_id`),
  ADD KEY `idx_order` (`order_position`);

ALTER TABLE `trainers`
  ADD PRIMARY KEY (`trainer_id`),
  ADD UNIQUE KEY `unique_user_id` (`user_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_rating` (`rating`);

ALTER TABLE `trainer_responses`
  ADD PRIMARY KEY (`response_id`),
  ADD KEY `idx_feedback` (`feedback_id`),
  ADD KEY `idx_trainer` (`trainer_id`);

ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_status` (`status`);

ALTER TABLE `user_feedback`
  ADD PRIMARY KEY (`feedback_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_routine` (`routine_id`),
  ADD KEY `idx_trainer` (`trainer_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_rating` (`rating`),
  ADD KEY `idx_feedback_routine_user` (`routine_id`,`user_id`);

ALTER TABLE `user_progress`
  ADD PRIMARY KEY (`progress_id`),
  ADD UNIQUE KEY `unique_user_date` (`user_id`,`record_date`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`record_date`);

ALTER TABLE `user_routines`
  ADD PRIMARY KEY (`user_routine_id`),
  ADD UNIQUE KEY `unique_user_routine` (`user_id`,`routine_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_routine` (`routine_id`),
  ADD KEY `idx_is_active` (`is_active`);

ALTER TABLE `water_intake_logs`
  ADD PRIMARY KEY (`water_log_id`),
  ADD UNIQUE KEY `unique_user_date` (`user_id`,`log_date`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`log_date`);

ALTER TABLE `workout_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `routine_id` (`routine_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_date` (`workout_date`),
  ADD KEY `idx_type` (`workout_type`),
  ADD KEY `idx_workout_user_date` (`user_id`,`workout_date`);

ALTER TABLE `workout_routines`
  ADD PRIMARY KEY (`routine_id`),
  ADD KEY `idx_creator` (`creator_id`),
  ADD KEY `idx_difficulty` (`difficulty_level`),
  ADD KEY `idx_category` (`category`),
  ADD KEY `idx_public` (`is_public`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_routine_creator_status` (`creator_id`,`status`);
ALTER TABLE `workout_routines` ADD FULLTEXT KEY `idx_search` (`title`,`description`);

-- --------------------------------------------------------
-- AUTO_INCREMENT
-- --------------------------------------------------------
ALTER TABLE `activity_logs` MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `fitness_tips` MODIFY `tip_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `meal_logs` MODIFY `meal_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `notifications` MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `password_resets` MODIFY `reset_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `routine_exercises` MODIFY `exercise_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `trainers` MODIFY `trainer_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `trainer_responses` MODIFY `response_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `users` MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `user_feedback` MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `user_progress` MODIFY `progress_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `user_routines` MODIFY `user_routine_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `water_intake_logs` MODIFY `water_log_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `workout_logs` MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `workout_routines` MODIFY `routine_id` int(11) NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------
-- Foreign Key Constraints
-- --------------------------------------------------------
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

ALTER TABLE `fitness_tips`
  ADD CONSTRAINT `fitness_tips_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

ALTER TABLE `meal_logs`
  ADD CONSTRAINT `meal_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `password_resets`
  ADD CONSTRAINT `password_resets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `routine_exercises`
  ADD CONSTRAINT `routine_exercises_ibfk_1` FOREIGN KEY (`routine_id`) REFERENCES `workout_routines` (`routine_id`) ON DELETE CASCADE;

ALTER TABLE `trainers`
  ADD CONSTRAINT `trainers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `trainer_responses`
  ADD CONSTRAINT `trainer_responses_ibfk_1` FOREIGN KEY (`feedback_id`) REFERENCES `user_feedback` (`feedback_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `trainer_responses_ibfk_2` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`trainer_id`) ON DELETE CASCADE;

ALTER TABLE `user_feedback`
  ADD CONSTRAINT `user_feedback_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_feedback_ibfk_2` FOREIGN KEY (`routine_id`) REFERENCES `workout_routines` (`routine_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_feedback_ibfk_3` FOREIGN KEY (`trainer_id`) REFERENCES `trainers` (`trainer_id`) ON DELETE SET NULL;

ALTER TABLE `user_progress`
  ADD CONSTRAINT `user_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `user_routines`
  ADD CONSTRAINT `user_routines_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_routines_ibfk_2` FOREIGN KEY (`routine_id`) REFERENCES `workout_routines` (`routine_id`) ON DELETE CASCADE;

ALTER TABLE `water_intake_logs`
  ADD CONSTRAINT `water_intake_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

ALTER TABLE `workout_logs`
  ADD CONSTRAINT `workout_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `workout_logs_ibfk_2` FOREIGN KEY (`routine_id`) REFERENCES `workout_routines` (`routine_id`) ON DELETE SET NULL;

ALTER TABLE `workout_routines`
  ADD CONSTRAINT `fk_workout_routines_creator` FOREIGN KEY (`creator_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
