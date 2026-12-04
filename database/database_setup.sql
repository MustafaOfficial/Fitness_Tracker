-- ============================================================
-- Personal Fitness Tracker - Full Project Setup
-- ============================================================
-- Generated: February 25, 2026
-- Server version: MariaDB 10.4+
-- PHP Version: 8.x
--
-- HOW TO USE:
--   1. Open phpMyAdmin (http://localhost/phpmyadmin)
--   2. Click "New" to create a new database named: fitness_tracker_db
--   3. Select that database and click "Import"
--   4. Choose THIS file and click "Go"
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Target Database: `fitness_tracker_db`
-- Note: Select or create your target database before importing (e.g., via phpMyAdmin
-- or `mysql -u user -p your_db_name < database/database_setup.sql`) so imports work
-- on shared/managed hosts with pre-provisioned database names.
--
-- CREATE DATABASE IF NOT EXISTS `fitness_tracker_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- -- USE `fitness_tracker_db`; (uses currently selected database)

-- ============================================================
-- PART 1: SCHEMA (Tables, Views, Triggers)
-- ============================================================

-- --------------------------------------------------------
-- Table structure for table `activity_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `activity_logs`;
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
DROP TABLE IF EXISTS `fitness_tips`;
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
DROP TABLE IF EXISTS `meal_logs`;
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
DROP TABLE IF EXISTS `notifications`;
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
DROP TABLE IF EXISTS `password_resets`;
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
DROP TABLE IF EXISTS `routine_exercises`;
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
DROP TABLE IF EXISTS `trainers`;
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
DROP TABLE IF EXISTS `trainer_responses`;
CREATE TABLE `trainer_responses` (
  `response_id` int(11) NOT NULL,
  `feedback_id` int(11) NOT NULL,
  `trainer_id` int(11) NOT NULL,
  `response_text` text NOT NULL,
  `suggestions` text DEFAULT NULL COMMENT 'Suggested modifications to routine',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `trainer_responses`
--
DROP TRIGGER IF EXISTS `trg_notify_feedback_reply`;
DELIMITER $$
CREATE TRIGGER `trg_notify_feedback_reply` AFTER INSERT ON `trainer_responses` FOR EACH ROW BEGIN
    DECLARE v_user_id INT;
    DECLARE v_routine_title VARCHAR(255);
    
    SELECT uf.user_id, wr.title
    INTO v_user_id, v_routine_title
    FROM user_feedback uf
    INNER JOIN workout_routines wr ON uf.routine_id = wr.routine_id
    WHERE uf.feedback_id = NEW.feedback_id;
    
    INSERT INTO notifications (user_id, type, title, message, related_id)
    VALUES (
        v_user_id,
        'feedback_reply',
        'Trainer Response Received',
        CONCAT('You received a response for your feedback on "', v_routine_title, '"'),
        NEW.feedback_id
    );
END
$$
DELIMITER ;

DROP TRIGGER IF EXISTS `trg_update_feedback_status`;
DELIMITER $$
CREATE TRIGGER `trg_update_feedback_status` AFTER INSERT ON `trainer_responses` FOR EACH ROW BEGIN
    UPDATE user_feedback
    SET status = 'replied'
    WHERE feedback_id = NEW.feedback_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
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

--
-- Triggers `users`
--
DROP TRIGGER IF EXISTS `trg_create_trainer_profile`;
DELIMITER $$
CREATE TRIGGER `trg_create_trainer_profile` AFTER INSERT ON `users` FOR EACH ROW BEGIN
    IF NEW.role = 'trainer' THEN
        INSERT INTO trainers (user_id) VALUES (NEW.user_id);
    END IF;
END
$$
DELIMITER ;

DROP TRIGGER IF EXISTS `trg_create_trainer_profile_on_update`;
DELIMITER $$
CREATE TRIGGER `trg_create_trainer_profile_on_update` AFTER UPDATE ON `users` FOR EACH ROW BEGIN
    IF NEW.role = 'trainer' AND (OLD.role != 'trainer' OR OLD.role IS NULL) THEN
        INSERT IGNORE INTO trainers (user_id) VALUES (NEW.user_id);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------
-- Table structure for table `user_feedback`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `user_feedback`;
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
DROP TABLE IF EXISTS `user_progress`;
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
DROP TABLE IF EXISTS `user_routines`;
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

--
-- Triggers `user_routines`
--
DROP TRIGGER IF EXISTS `trg_update_routine_followers`;
DELIMITER $$
CREATE TRIGGER `trg_update_routine_followers` AFTER INSERT ON `user_routines` FOR EACH ROW BEGIN
    UPDATE workout_routines
    SET followers_count = followers_count + 1
    WHERE routine_id = NEW.routine_id;
END
$$
DELIMITER ;

-- --------------------------------------------------------
-- Table structure for table `water_intake_logs`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `water_intake_logs`;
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
DROP TABLE IF EXISTS `workout_logs`;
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
DROP TABLE IF EXISTS `workout_routines`;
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
-- Views
-- --------------------------------------------------------
DROP VIEW IF EXISTS `view_popular_routines`;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW `view_popular_routines` AS
  SELECT `wr`.`routine_id`, `wr`.`title`, `wr`.`difficulty_level`, `wr`.`category`,
    `wr`.`duration_minutes`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `creator_name`,
    `wr`.`followers_count`, `wr`.`views`,
    count(distinct `uf`.`feedback_id`) AS `total_feedback`,
    coalesce(avg(`uf`.`rating`),0) AS `avg_rating`
  FROM ((`workout_routines` `wr`
    JOIN `users` `u` ON(`wr`.`creator_id` = `u`.`user_id`))
    LEFT JOIN `user_feedback` `uf` ON(`wr`.`routine_id` = `uf`.`routine_id`))
  WHERE `wr`.`is_public` = 1 AND `wr`.`status` = 'active'
  GROUP BY `wr`.`routine_id`, `wr`.`title`, `wr`.`difficulty_level`, `wr`.`category`,
    `wr`.`duration_minutes`, `u`.`first_name`, `u`.`last_name`, `wr`.`followers_count`, `wr`.`views`;

DROP VIEW IF EXISTS `view_trainer_performance`;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW `view_trainer_performance` AS
  SELECT `t`.`trainer_id`, `u`.`user_id`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `trainer_name`,
    `t`.`specialization`, `t`.`rating`, `t`.`total_reviews`,
    count(distinct `wr`.`routine_id`) AS `total_routines`,
    count(distinct `ur`.`user_id`) AS `total_followers`,
    count(distinct `uf`.`feedback_id`) AS `total_feedback_received`,
    count(distinct `tr`.`response_id`) AS `total_responses_given`
  FROM (((((`trainers` `t`
    JOIN `users` `u` ON(`t`.`user_id` = `u`.`user_id`))
    LEFT JOIN `workout_routines` `wr` ON(`t`.`user_id` = `wr`.`creator_id`))
    LEFT JOIN `user_routines` `ur` ON(`wr`.`routine_id` = `ur`.`routine_id`))
    LEFT JOIN `user_feedback` `uf` ON(`t`.`trainer_id` = `uf`.`trainer_id`))
    LEFT JOIN `trainer_responses` `tr` ON(`t`.`trainer_id` = `tr`.`trainer_id`))
  GROUP BY `t`.`trainer_id`, `u`.`user_id`, `u`.`first_name`, `u`.`last_name`,
    `t`.`specialization`, `t`.`rating`, `t`.`total_reviews`;

DROP VIEW IF EXISTS `view_user_statistics`;
CREATE OR REPLACE SQL SECURITY INVOKER VIEW `view_user_statistics` AS
  SELECT `u`.`user_id`, `u`.`email`, concat(`u`.`first_name`,' ',`u`.`last_name`) AS `full_name`,
    `u`.`role`, `u`.`created_at` AS `registration_date`,
    count(distinct `wl`.`log_id`) AS `total_workouts`,
    count(distinct `ml`.`meal_id`) AS `total_meals_logged`,
    coalesce(sum(`wl`.`calories_burned`),0) AS `total_calories_burned`,
    coalesce(avg(`wl`.`duration_minutes`),0) AS `avg_workout_duration`,
    max(`wl`.`workout_date`) AS `last_workout_date`
  FROM ((`users` `u`
    LEFT JOIN `workout_logs` `wl` ON(`u`.`user_id` = `wl`.`user_id`))
    LEFT JOIN `meal_logs` `ml` ON(`u`.`user_id` = `ml`.`user_id`))
  WHERE `u`.`role` = 'user'
  GROUP BY `u`.`user_id`, `u`.`email`, `u`.`first_name`, `u`.`last_name`, `u`.`role`, `u`.`created_at`;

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

-- ============================================================
-- PART 2: SAMPLE DATA
-- ============================================================
-- Password for ALL accounts below: password123
-- ============================================================

-- USE `fitness_tracker_db`; (uses currently selected database)

-- ============================================================
-- USERS
-- ============================================================

-- Admin Accounts
INSERT INTO users (email, password_hash, first_name, last_name, role, status, phone, created_at) VALUES
('admin@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'User', 'admin', 'active', '+92-300-1111111', NOW()),
('admin2@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sarah', 'Johnson', 'admin', 'active', '+92-300-2222222', NOW());

-- Trainer Accounts
INSERT INTO users (email, password_hash, first_name, last_name, role, status, date_of_birth, gender, phone, profile_picture, created_at) VALUES
('trainer@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Smith', 'trainer', 'active', '1985-03-15', 'male', '+92-300-3333333', NULL, NOW()),
('trainer2@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emily', 'Davis', 'trainer', 'active', '1990-07-22', 'female', '+92-300-4444444', NULL, NOW()),
('trainer3@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Michael', 'Brown', 'trainer', 'active', '1988-11-30', 'male', '+92-300-5555555', NULL, NOW());

-- Regular User Accounts
INSERT IGNORE INTO users (email, password_hash, first_name, last_name, role, status, date_of_birth, gender, height, weight, phone, fitness_goal, target_weight, created_at) VALUES
('user@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Alice', 'Wilson', 'user', 'active', '1995-05-10', 'female', 165.00, 68.00, '+92-300-6666666', 'weight_loss', 60.00, NOW()),
('user2@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Bob', 'Martinez', 'user', 'active', '1992-08-25', 'male', 178.00, 75.00, '+92-300-7777777', 'muscle_gain', 80.00, NOW()),
('user3@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carol', 'Garcia', 'user', 'active', '1998-02-14', 'female', 160.00, 55.00, '+92-300-8888888', 'maintain', 55.00, NOW()),
('user4@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'David', 'Lee', 'user', 'active', '1993-12-05', 'male', 175.00, 82.00, '+92-300-9999999', 'endurance', 78.00, NOW()),
('user5@fitness.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Emma', 'Taylor', 'user', 'active', '1996-09-18', 'female', 168.00, 62.00, '+92-311-1111111', 'flexibility', 60.00, NOW());

-- ============================================================
-- TRAINER PROFILES
-- ============================================================
INSERT INTO trainers (user_id, specialization, certification, experience_years, bio, rating, total_reviews) VALUES
(3, 'Strength Training, Powerlifting', 'NASM Certified Personal Trainer', 8, 'Specialized in building strength and muscle mass. Former competitive powerlifter with a passion for helping others achieve their strength goals.', 4.85, 24),
(4, 'Yoga, Flexibility, Meditation', 'RYT-500 Yoga Alliance, ACE Certified', 6, 'Yoga instructor dedicated to improving flexibility, balance, and mental wellness. Combining traditional yoga with modern fitness techniques.', 4.92, 18),
(5, 'HIIT, Cardio, Weight Loss', 'ACE Certified, CrossFit Level 1', 5, 'High-energy trainer focusing on HIIT workouts and cardiovascular fitness. Helping clients lose weight and improve overall fitness.', 4.78, 15)
ON DUPLICATE KEY UPDATE
    specialization = VALUES(specialization),
    certification = VALUES(certification),
    experience_years = VALUES(experience_years),
    bio = VALUES(bio),
    rating = VALUES(rating),
    total_reviews = VALUES(total_reviews);

-- ============================================================
-- FITNESS TIPS
-- ============================================================
INSERT INTO fitness_tips (title, content, category, author_id, is_featured, status) VALUES
('Stay Hydrated During Workouts', 'Drinking water before, during, and after exercise is crucial for optimal performance. Aim for 7-10 ounces every 10-20 minutes during exercise. Proper hydration helps maintain body temperature, lubricates joints, and transports nutrients.', 'general', 1, TRUE, 'published'),
('Importance of Rest Days', 'Your muscles need time to recover and grow. Taking 1-2 rest days per week is essential for preventing injury and avoiding burnout. Active recovery like light walking or stretching can be beneficial on rest days.', 'recovery', 1, TRUE, 'published'),
('Protein Intake for Muscle Growth', 'For muscle building, aim for 1.6-2.2 grams of protein per kilogram of body weight daily. Good sources include lean meats, fish, eggs, dairy, legumes, and nuts. Distribute protein intake throughout the day for best results.', 'nutrition', 2, TRUE, 'published'),
('Warm-Up Before Exercise', 'Always spend 5-10 minutes warming up before intense exercise. A proper warm-up increases blood flow, improves flexibility, and reduces injury risk. Include dynamic stretches and light cardio.', 'workout', 1, FALSE, 'published'),
('Benefits of Morning Workouts', 'Exercising in the morning can boost your metabolism, improve mood, and help establish a consistent routine. Morning workouts also ensure you complete your exercise before daily distractions arise.', 'general', 2, FALSE, 'published'),
('Proper Form Over Heavy Weights', 'Maintaining proper form is more important than lifting heavy weights. Poor form increases injury risk and reduces exercise effectiveness. Start with lighter weights and gradually increase as your form improves.', 'workout', 1, FALSE, 'published'),
('Sleep and Fitness Recovery', 'Quality sleep is crucial for fitness recovery and muscle growth. Aim for 7-9 hours per night. During sleep, your body repairs muscle tissue and releases growth hormones. Poor sleep can hinder progress and increase injury risk.', 'recovery', 2, TRUE, 'published'),
('Meal Timing for Workouts', 'Eat a balanced meal 2-3 hours before exercise, or a light snack 30-60 minutes before. After workouts, consume protein and carbs within 30-60 minutes to support recovery and muscle growth.', 'nutrition', 1, FALSE, 'published');

-- ============================================================
-- WORKOUT ROUTINES
-- ============================================================
INSERT INTO workout_routines (title, description, creator_id, difficulty_level, duration_minutes, category, equipment_needed, target_muscle_groups, calories_burned_estimate, is_public, status) VALUES
('Beginner Full Body Workout', 'A comprehensive full-body routine perfect for beginners. This workout targets all major muscle groups and can be done at home with minimal equipment. Includes exercises like squats, push-ups, lunges, and planks.', 3, 'beginner', 30, 'strength', 'Dumbbells, Exercise Mat', 'Full Body, Core, Legs, Chest, Back', 250, TRUE, 'active'),
('Morning Yoga Flow', 'A gentle 20-minute yoga sequence perfect for starting your day. This routine improves flexibility, balance, and mental clarity. Suitable for all levels. Focuses on breathing and mindful movement.', 4, 'beginner', 20, 'yoga', 'Yoga Mat', 'Full Body, Core, Flexibility', 100, TRUE, 'active'),
('HIIT Fat Burner', 'High-intensity interval training designed to maximize calorie burn in minimal time. 25 minutes of intense cardio with short rest periods. Great for weight loss and cardiovascular fitness.', 5, 'intermediate', 25, 'hiit', 'None', 'Cardio, Full Body, Core', 350, TRUE, 'active'),
('Strength Building Program', 'An intermediate strength training routine focusing on progressive overload. Build muscle and increase strength with compound movements. Requires gym equipment like barbells and dumbbells.', 3, 'intermediate', 45, 'strength', 'Barbell, Dumbbells, Bench', 'Chest, Back, Legs, Shoulders, Arms', 300, TRUE, 'active'),
('Advanced Core Workout', 'Intense core strengthening routine for experienced fitness enthusiasts. Targets abs, obliques, and lower back. Improves core stability and functional strength.', 3, 'advanced', 20, 'strength', 'Exercise Mat, Ab Wheel', 'Core, Abs, Obliques', 180, TRUE, 'active'),
('Cardio Blast', 'A heart-pumping cardio routine combining running intervals, jumping jacks, and burpees. Perfect for improving cardiovascular endurance and burning calories.', 5, 'intermediate', 30, 'cardio', 'None', 'Cardio, Full Body', 400, TRUE, 'active'),
('Evening Relaxation Yoga', 'A calming yoga practice perfect for unwinding after a long day. Gentle stretches and breathing exercises promote relaxation and better sleep. Suitable for all levels.', 4, 'beginner', 15, 'yoga', 'Yoga Mat', 'Full Body, Flexibility', 80, TRUE, 'active');

-- ============================================================
-- ROUTINE EXERCISES
-- ============================================================
-- Beginner Full Body Workout
INSERT INTO routine_exercises (routine_id, exercise_name, description, sets, reps, duration_seconds, rest_seconds, order_position) VALUES
(1, 'Bodyweight Squats', 'Stand with feet shoulder-width apart, lower your body by bending knees and hips, then return to standing.', 3, 12, NULL, 60, 1),
(1, 'Push-ups', 'Start in plank position, lower your chest to ground, then push back up. Modify on knees if needed.', 3, 10, NULL, 60, 2),
(1, 'Walking Lunges', 'Step forward with one leg, lower your hips until both knees are bent at 90 degrees, then step forward with other leg.', 3, 10, NULL, 60, 3),
(1, 'Plank Hold', 'Hold plank position with forearms on ground, body straight from head to heels.', 3, NULL, 30, 60, 4),
(1, 'Dumbbell Rows', 'Bend forward at hips, pull dumbbells to sides of chest, squeezing shoulder blades together.', 3, 12, NULL, 60, 5);

-- Morning Yoga Flow
INSERT INTO routine_exercises (routine_id, exercise_name, description, sets, reps, duration_seconds, rest_seconds, order_position) VALUES
(2, 'Sun Salutation A', 'Flow through mountain pose, forward fold, plank, chaturanga, upward dog, downward dog.', 3, 5, NULL, 30, 1),
(2, 'Warrior II Flow', 'Hold warrior II pose on each side, focusing on breath and alignment.', 2, NULL, 60, 30, 2),
(2, 'Tree Pose', 'Balance on one leg with other foot placed on inner thigh, hands in prayer position.', 2, NULL, 30, 30, 3),
(2, 'Seated Forward Fold', 'Sit with legs extended, fold forward from hips, reaching for feet.', 1, NULL, 60, 0, 4),
(2, 'Savasana', 'Lie on back, arms at sides, focus on breath and relaxation.', 1, NULL, 120, 0, 5);

-- HIIT Fat Burner
INSERT INTO routine_exercises (routine_id, exercise_name, description, sets, reps, duration_seconds, rest_seconds, order_position) VALUES
(3, 'Jumping Jacks', 'Jump while spreading legs and raising arms overhead, then return to start.', 4, NULL, 45, 15, 1),
(3, 'Burpees', 'Squat down, kick feet back to plank, do push-up, jump feet forward, jump up.', 4, NULL, 45, 15, 2),
(3, 'Mountain Climbers', 'From plank position, alternate bringing knees to chest quickly.', 4, NULL, 45, 15, 3),
(3, 'High Knees', 'Run in place, bringing knees up to hip level as fast as possible.', 4, NULL, 45, 15, 4),
(3, 'Squat Jumps', 'Perform a squat, then explode upward into a jump.', 4, NULL, 45, 15, 5);

-- ============================================================
-- USER ROUTINES (Users following routines)
-- ============================================================
INSERT INTO user_routines (user_id, routine_id, is_active, progress_percentage, total_workouts_completed, last_workout_date) VALUES
(6, 1, TRUE, 35.00, 7, DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(6, 2, TRUE, 50.00, 10, CURDATE()),
(7, 3, TRUE, 40.00, 8, DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(7, 4, TRUE, 25.00, 5, DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(8, 2, FALSE, 100.00, 20, DATE_SUB(CURDATE(), INTERVAL 3 DAY)),
(8, 1, TRUE, 60.00, 12, CURDATE()),
(9, 6, TRUE, 45.00, 9, DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(10, 2, TRUE, 30.00, 6, DATE_SUB(CURDATE(), INTERVAL 2 DAY));

-- ============================================================
-- WORKOUT LOGS
-- ============================================================
INSERT INTO workout_logs (user_id, routine_id, workout_date, workout_type, duration_minutes, calories_burned, intensity, notes) VALUES
(6, 1, CURDATE(), 'Full Body Strength', 30, 250, 'moderate', 'Felt great! Form is improving.'),
(6, 2, CURDATE(), 'Morning Yoga', 20, 100, 'low', 'Very relaxing start to the day.'),
(6, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Full Body Strength', 32, 260, 'moderate', 'Added extra set to push-ups.'),
(6, NULL, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Walking', 45, 180, 'low', 'Evening walk in the park.'),
(7, 3, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'HIIT Training', 25, 350, 'high', 'Tough but worth it!'),
(7, 4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Strength Training', 45, 300, 'high', 'New PR on bench press!'),
(7, NULL, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Running', 30, 320, 'moderate', '5K run, good pace.'),
(8, 2, CURDATE(), 'Yoga', 20, 100, 'low', 'Finally mastered tree pose!'),
(8, 1, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Full Body', 28, 230, 'moderate', 'Getting stronger each day.'),
(8, NULL, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'Swimming', 40, 280, 'moderate', 'Great cardio workout.'),
(9, 6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'Cardio Blast', 30, 400, 'very_high', 'Absolutely exhausted but satisfied.'),
(9, NULL, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Cycling', 60, 450, 'moderate', 'Long bike ride, beautiful weather.'),
(10, 2, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'Yoga Flow', 20, 100, 'low', 'So peaceful and centering.');

-- ============================================================
-- MEAL LOGS
-- ============================================================
INSERT INTO meal_logs (user_id, meal_date, meal_type, meal_name, calories, protein_grams, carbs_grams, fats_grams) VALUES
(6, CURDATE(), 'breakfast', 'Oatmeal with berries and almonds', 350, 12, 52, 10),
(6, CURDATE(), 'lunch', 'Grilled chicken salad', 420, 35, 25, 18),
(6, CURDATE(), 'snack', 'Greek yogurt with honey', 180, 15, 22, 4),
(6, CURDATE(), 'dinner', 'Salmon with vegetables', 480, 38, 32, 22),
(7, CURDATE(), 'breakfast', 'Protein shake and banana', 320, 30, 38, 6),
(7, CURDATE(), 'lunch', 'Turkey sandwich with whole grain bread', 450, 32, 48, 12),
(7, CURDATE(), 'dinner', 'Steak with sweet potato', 620, 48, 52, 24),
(8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'breakfast', 'Scrambled eggs with toast', 380, 22, 35, 16),
(8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'lunch', 'Quinoa bowl with chickpeas', 440, 18, 58, 14),
(8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'dinner', 'Pasta with vegetables', 520, 16, 72, 18);

-- ============================================================
-- WATER INTAKE LOGS
-- ============================================================
INSERT INTO water_intake_logs (user_id, log_date, intake_ml, target_ml) VALUES
(6, CURDATE(), 2400, 2000),
(6, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2100, 2000),
(7, CURDATE(), 2800, 2500),
(7, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2600, 2500),
(8, CURDATE(), 1900, 2000),
(8, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2200, 2000),
(9, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 2500, 2500),
(10, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 1800, 2000);

-- ============================================================
-- USER FEEDBACK
-- ============================================================
INSERT INTO user_feedback (user_id, routine_id, trainer_id, rating, comment, status) VALUES
(6, 1, 1, 5, 'Amazing routine for beginners! The exercises are well-explained and effective. I can already see improvements in my strength.', 'replied'),
(7, 3, 3, 5, 'Best HIIT workout I have tried! Really gets the heart pumping. Lost 3kg in a month!', 'replied'),
(8, 2, 2, 5, 'Perfect morning routine. Helps me feel energized and centered for the day. Highly recommend!', 'replied'),
(9, 6, 3, 4, 'Great cardio workout but a bit intense for me. Maybe could have a modified version?', 'pending'),
(10, 2, 2, 5, 'Love this yoga flow! Very calming and perfect for stress relief.', 'reviewed'),
(6, 2, 2, 4, 'Good routine but would like more advanced variations for some poses.', 'pending');

-- ============================================================
-- TRAINER RESPONSES
-- ============================================================
INSERT INTO trainer_responses (feedback_id, trainer_id, response_text, suggestions) VALUES
(1, 1, 'Thank you so much for your positive feedback! I am thrilled to hear about your progress. Keep up the excellent work!', 'Consider increasing reps by 2-3 as you get stronger. Focus on proper form over speed.'),
(2, 3, 'Congratulations on your weight loss! That is fantastic progress. Your dedication really shows!', 'To continue progressing, try adding 5 seconds to each interval every week.'),
(3, 2, 'I am so glad this routine is working well for you! Starting the day with yoga is a wonderful habit.', 'Try incorporating some balance poses like crow pose as you advance in your practice.');

-- ============================================================
-- NOTIFICATIONS
-- ============================================================
INSERT INTO notifications (user_id, type, title, message, is_read, related_id) VALUES
(6, 'feedback_reply', 'Trainer Response', 'John Smith responded to your feedback on "Beginner Full Body Workout"', FALSE, 1),
(7, 'feedback_reply', 'Trainer Response', 'Michael Brown responded to your feedback on "HIIT Fat Burner"', FALSE, 2),
(8, 'feedback_reply', 'Trainer Response', 'Emily Davis responded to your feedback on "Morning Yoga Flow"', TRUE, 3),
(6, 'achievement', 'Milestone Reached!', 'Congratulations! You have completed 10 workouts this month!', TRUE, NULL),
(7, 'achievement', 'Streak Achievement', 'Amazing! You maintained a 7-day workout streak!', FALSE, NULL),
(8, 'routine_update', 'Routine Updated', 'The "Morning Yoga Flow" routine has been updated with new exercises.', FALSE, 2),
(9, 'reminder', 'Daily Reminder', 'Do not forget to log your workout today!', FALSE, NULL);

-- ============================================================
-- ACTIVITY LOGS
-- ============================================================
INSERT INTO activity_logs (user_id, action, details, ip_address) VALUES
(1, 'login', 'Admin login successful', '192.168.1.1'),
(6, 'login', 'User login successful', '192.168.1.10'),
(6, 'log_workout', 'Logged workout: Full Body Strength - 30 mins', '192.168.1.10'),
(7, 'login', 'User login successful', '192.168.1.11'),
(3, 'login', 'Trainer login successful', '192.168.1.20'),
(3, 'create_routine', 'Created new routine: Advanced Core Workout', '192.168.1.20'),
(1, 'create_tip', 'Created fitness tip: Stay Hydrated During Workouts', '192.168.1.1'),
(8, 'update_profile', 'Updated profile information', '192.168.1.12');

-- ============================================================
-- USER PROGRESS (Historical data)
-- ============================================================
INSERT INTO user_progress (user_id, record_date, current_weight, weight_change, total_workouts, total_calories_burned, total_workout_minutes, avg_daily_calories, avg_water_intake_ml, streak_days) VALUES
(6, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 70.00, -1.00, 28, 7200, 840, 1450, 2100, 7),
(6, CURDATE(), 68.00, -2.00, 35, 9000, 1050, 1430, 2250, 14),
(7, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 76.00, 0.50, 22, 6800, 800, 2200, 2600, 5),
(7, CURDATE(), 75.00, -0.50, 30, 9300, 1125, 2180, 2700, 7),
(8, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 56.00, 0.50, 18, 4200, 540, 1800, 1950, 4),
(8, CURDATE(), 55.00, -0.50, 25, 5800, 720, 1780, 2050, 8);

-- ============================================================
-- Update routine stats
-- ============================================================
UPDATE workout_routines
SET
  views = FLOOR(50 + RAND() * 200),
  followers_count = (SELECT COUNT(*) FROM user_routines WHERE user_routines.routine_id = workout_routines.routine_id);

-- ============================================================
-- SETUP COMPLETE
-- ============================================================
SELECT 'Database setup complete!' AS status;
SELECT 'Default password for all accounts: password123' AS note;
