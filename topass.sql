-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2025 at 09:56 PM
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
-- Database: `topass`
--

DELIMITER $$
--
-- Procedures
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `update_user_total_points` (IN `p_user_id` VARCHAR(50))   BEGIN
    DECLARE total_quiz INT DEFAULT 0;
    DECLARE total_mission INT DEFAULT 0;
    DECLARE total_waste INT DEFAULT 0;
    DECLARE redeemed_points INT DEFAULT 0;
    DECLARE total INT DEFAULT 0;

    -- Get total quiz points
    SELECT COALESCE(SUM(quiz_points),0) INTO total_quiz
    FROM user_quiz_answers
    WHERE user_id = p_user_id;

    -- Get total mission points
    SELECT COALESCE(SUM(points_earned),0) INTO total_mission
    FROM user_missions
    WHERE user_id = p_user_id;

    -- Get waste points
    SELECT COALESCE(waste_points,0) INTO total_waste
    FROM user_points
    WHERE user_id = p_user_id;

    -- Get total redeemed points for done rewards
    SELECT COALESCE(SUM(redeemed_points),0) INTO redeemed_points
    FROM reward_redemptions
    WHERE user_id = p_user_id AND status = 'done';

    -- Calculate total points
    SET total = total_quiz + total_mission + total_waste - redeemed_points;
    IF total < 0 THEN SET total = 0; END IF;

    -- Update user_points table
    INSERT INTO user_points(user_id, quiz_points, mission_points, waste_points, total_points)
    VALUES(p_user_id, total_quiz, total_mission, total_waste, total)
    ON DUPLICATE KEY UPDATE
        quiz_points = VALUES(quiz_points),
        mission_points = VALUES(mission_points),
        waste_points = VALUES(waste_points),
        total_points = VALUES(total_points);
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` varchar(50) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_by` varchar(50) DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp(),
  `updated_by` varchar(50) DEFAULT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'Admin',
  `status` enum('active','removed') NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `first_name`, `last_name`, `email`, `password`, `created_at`, `created_by`, `updated_at`, `updated_by`, `role`, `status`) VALUES
('ADM_6912988bcda55', 'Admin', 'One', 'Admin1@gmail.com', '$2y$10$WgyI1z4fvJ58z5JQ6Orumuf96qz0pCDw7EYsvtVmnbAV0EXeGiWsO', '2025-11-11 01:59:39', NULL, NULL, NULL, 'Admin', 'active'),
('ADM_692361131f4de', 'chervie', 'bucao', 'cherviebucao1@gmail.com', '$2y$10$CDTQl3jlMGeWQbk9pPhDR.Dndt48aEknL/jAZpPJYC0npYofjU/ZK', '2025-11-23 19:31:31', 'ADM_691d366ae6462', NULL, NULL, 'Admin', 'active');

-- --------------------------------------------------------

--
-- Table structure for table `admin_keys`
--

CREATE TABLE `admin_keys` (
  `id` int(11) NOT NULL,
  `key_name` varchar(50) NOT NULL,
  `key_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_keys`
--

INSERT INTO `admin_keys` (`id`, `key_name`, `key_hash`, `is_active`, `created_at`) VALUES
(1, 'Main Key', '$2y$10$/pOgcxQ.9PUJV2n2DMlqo.i7EollZWAcsB8UnRqv4PcKOWaSO8366', 1, '2025-11-11 01:43:54'),
(2, 'Backup Key', '$2y$10$iEitUbbYGTD2.Dh3T3SX/OvwnDis8coIQ5ok/VbEoX8c2jWkiB7nO', 1, '2025-11-11 01:43:54'),
(3, 'Admin Access', '$2y$10$jKMbcZDsyHQRCqWK/bvVL.IhEbqqJIEdIXbqYSuiFfNQ3.BV7mNqy', 1, '2025-11-11 01:43:54'),
(4, 'Root Key', '$2y$10$xQFgPJXx9tMa7cwyo6ZZsOYfJ5Vnh.5gsopE9m4YDfVA8XtF.D.N.', 1, '2025-11-11 01:43:54'),
(5, 'Override Key', '$2y$10$FV4fi790zcoM0OmjzuN7n.TgC1SNj8JyI5zUKPL7kmF3f0t1c5BvO', 1, '2025-11-11 01:43:54');

-- --------------------------------------------------------

--
-- Table structure for table `campaign_overview`
--

CREATE TABLE `campaign_overview` (
  `id` int(11) NOT NULL,
  `campaign_title` varchar(255) NOT NULL,
  `raised` decimal(10,2) NOT NULL DEFAULT 0.00,
  `spend` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_left` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('Active','Inactive','Completed') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donations`
--

CREATE TABLE `donations` (
  `donation_id` int(11) NOT NULL,
  `donor_id` int(11) NOT NULL,
  `reward_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `allocated_amount` decimal(10,2) DEFAULT NULL,
  `donation_left` decimal(10,2) DEFAULT NULL,
  `method` varchar(50) DEFAULT NULL,
  `donated_at` datetime DEFAULT current_timestamp(),
  `is_leftover` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `donors`
--

CREATE TABLE `donors` (
  `donor_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `engagement_report`
--

CREATE TABLE `engagement_report` (
  `engagement_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `base_survey_completed` tinyint(1) DEFAULT 0,
  `missions_done` int(11) DEFAULT 0,
  `quizzes_done` int(11) DEFAULT 0,
  `total_score` int(11) DEFAULT 0,
  `level` int(11) DEFAULT 1,
  `last_active` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `engagement_report`
--

INSERT INTO `engagement_report` (`engagement_id`, `user_id`, `base_survey_completed`, `missions_done`, `quizzes_done`, `total_score`, `level`, `last_active`) VALUES
(84, 'U0003', 1, 6, 1, 60, 1, '2025-11-25 02:24:51'),
(92, 'U0004', 1, 0, 0, 60, 1, '2025-11-25 17:16:33');

-- --------------------------------------------------------

--
-- Table structure for table `engagement_summary`
--

CREATE TABLE `engagement_summary` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) DEFAULT NULL,
  `fullname` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `purok` varchar(100) DEFAULT NULL,
  `missions_done` int(11) DEFAULT 0,
  `quizzes_done` int(11) DEFAULT 0,
  `survey_score` float DEFAULT 0,
  `total` int(11) DEFAULT 0,
  `level` int(11) DEFAULT 1,
  `avg_activity` float DEFAULT 0,
  `improvement_percent` float DEFAULT 0,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `sender` enum('user','admin') NOT NULL,
  `message` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `user_id`, `sender`, `message`, `sent_at`) VALUES
(12, 'U0003', 'user', 'hello', '2025-11-25 00:55:38'),
(13, 'U0003', 'admin', 'helllo user', '2025-11-25 12:24:51'),
(14, 'U0003', 'admin', 'hi', '2025-11-25 12:28:42'),
(15, 'U0003', 'admin', 'hi', '2025-11-25 12:29:46'),
(16, 'U0003', 'user', 'hi', '2025-11-25 13:05:05'),
(17, 'U0003', 'admin', 'hello user', '2025-11-25 13:23:38');

-- --------------------------------------------------------

--
-- Table structure for table `missions`
--

CREATE TABLE `missions` (
  `mission_id` int(11) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `waste_type` varchar(100) DEFAULT NULL,
  `weight` decimal(10,2) DEFAULT NULL,
  `points` int(11) DEFAULT NULL,
  `launch_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `missions`
--

INSERT INTO `missions` (`mission_id`, `title`, `description`, `waste_type`, `weight`, `points`, `launch_date`, `end_date`, `qr_code`, `is_deleted`) VALUES
(15, 'Ecotrack Mission 1', 'Magbigay ng 1kg na Malinis na  Plastic bottles kapalit ng 100 Eco Points', 'Plastic Bottles (informal) - 100 pts/kg', 1.00, 100, '2025-11-23', '2025-11-29', 'ET-MSN-39222', 0);

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token`, `expires_at`, `created_at`) VALUES
(1, 'U0003', '53a98f489a5a23805759413758f0f911112de0690508338a4dd93a20b8a56360', '2025-11-25 19:02:44', '2025-11-25 17:02:44'),
(2, 'U0003', 'e88560a21e2fb65c025d344d2c02f738eb6fec0a93907e5a08b152d79384ca80', '2025-11-25 19:02:47', '2025-11-25 17:02:47'),
(3, 'U0003', '9dd0e9980b1a47f5967e9cd03637f2af9601ffa58bb7046f3c093a36dbcfb693', '2025-11-25 19:03:49', '2025-11-25 17:03:49'),
(4, 'U0003', '1714139cbf08af72e2bb49b992111cc47c9b47e24fc7a9a918bbaf89489b8046', '2025-11-25 19:03:50', '2025-11-25 17:03:50'),
(5, 'U0003', 'e73c3ec5d776cd6f46c594f56ce7adaad4d033cfb9f95e7eb13aef3b8e03e7c2', '2025-11-25 19:03:51', '2025-11-25 17:03:51'),
(6, 'U0003', 'aff2b375f52dc2a62fa5c50ecbd65305d146c155514ccdb2456458870788445b', '2025-11-25 19:03:51', '2025-11-25 17:03:51'),
(7, 'U0003', '329d4766cb0de9fb66a6cbf6a9304883f4ede414af558400e3d454df01ec5d2e', '2025-11-25 19:03:51', '2025-11-25 17:03:51'),
(8, 'U0003', '856ad98a4a388c60e3770e1dbb23195fd67ab6a510c4c0d170327983b543a643', '2025-11-25 19:03:52', '2025-11-25 17:03:52'),
(9, 'U0003', 'c4307b3d941d9ebb9a50e7bd50e27ecbd89253a9357051c7dfd73410d63da92c', '2025-11-25 19:03:52', '2025-11-25 17:03:52'),
(10, 'U0003', 'ae96b16381d15e408fe9f283147596e8ae446e977e0ffaaf13512d1f5648978f', '2025-11-25 19:14:58', '2025-11-25 17:14:58'),
(11, 'U0004', '9ff29f0e411d885c40bcb112935d3d97986c4cb6410c897c8da52766c2dd4f45', '2025-11-25 19:18:04', '2025-11-25 17:18:04'),
(12, 'U0004', '4779d8e0d2deef0c00c978e45a56fd5cecbbfe7f8b30cfd6120ff4a8eb26c3f1', '2025-11-25 19:18:17', '2025-11-25 17:18:17'),
(13, 'U0004', 'eda46695af4f715768e10412816df2d6d68167f9488fb66588cc84b77ce0bcd0', '2025-11-25 19:18:57', '2025-11-25 17:18:57');

-- --------------------------------------------------------

--
-- Table structure for table `push_notifications`
--

CREATE TABLE `push_notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `active_from` date NOT NULL,
  `active_to` date NOT NULL,
  `status` enum('Active','Inactive') DEFAULT 'Inactive',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `quiz_id` int(11) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `total_points` int(11) DEFAULT NULL,
  `launch_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quizzes`
--

INSERT INTO `quizzes` (`quiz_id`, `title`, `description`, `total_points`, `launch_date`, `end_date`, `qr_code`, `is_deleted`) VALUES
(12, 'Ecotrack Quiz 1', 'Sagutan ang mga katanungan upang maka-earn ng points', 50, '2025-11-23', '2025-11-29', 'ET-QZ-75505', 0);

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `question_id` int(11) NOT NULL,
  `quiz_id` int(11) DEFAULT NULL,
  `question_text` text DEFAULT NULL,
  `choice_a` varchar(255) DEFAULT NULL,
  `choice_b` varchar(255) DEFAULT NULL,
  `choice_c` varchar(255) DEFAULT NULL,
  `choice_d` varchar(255) DEFAULT NULL,
  `correct_answer` char(1) DEFAULT NULL,
  `point_per_correct` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `quiz_questions`
--

INSERT INTO `quiz_questions` (`question_id`, `quiz_id`, `question_text`, `choice_a`, `choice_b`, `choice_c`, `choice_d`, `correct_answer`, `point_per_correct`) VALUES
(22, 12, 'Alin sa mga sumusunod ang tamang gawin bago i-recycle ang plastik na bote?', 'Itapon agad sa basurahan', 'Hugasan at alisin ang takip at label', 'I-freeze muna', 'Ihalo sa ibang basura', 'B', 10),
(23, 12, 'Ano ang dapat gawin sa mga papel na may mantika o pagkain bago i-recycle?', 'I-recycle agad', 'Itapon sa basurang nabubulok', 'Ibabad sa tubig', 'Sunugin', 'B', 10),
(24, 12, 'Alin sa mga sumusunod ang hindi dapat ihalo sa recycled na basurang plastik?', 'Plastik na malinis', 'Styrofoam', 'Plastik na bote', 'Plastik na lalagyan ng pagkain (malinis)', 'B', 10),
(25, 12, 'Paano dapat i-recycle ang mga lata ng softdrinks o de lata na pagkain?', 'Itapon nang buo at marumi', 'Hugasan at patuyuin bago i-recycle', 'Sunugin', 'Ilagay sa compost', 'B', 10),
(26, 12, 'Bakit mahalaga ang paghihiwalay ng basura bago i-recycle?', 'Para mas mabilis ang proseso ng recycling', 'Para mas maraming basura sa landfill', 'Para mas mahal ang basura', 'Para mas mahal ang basura', 'A', 10);

-- --------------------------------------------------------

--
-- Table structure for table `rewards`
--

CREATE TABLE `rewards` (
  `reward_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `points` int(11) NOT NULL,
  `money` decimal(10,2) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('inactive','active','completed','ended') NOT NULL DEFAULT 'inactive',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `mission_id` int(11) DEFAULT NULL,
  `goal` int(11) NOT NULL DEFAULT 0,
  `spent` int(11) NOT NULL DEFAULT 0,
  `total_left` int(11) NOT NULL DEFAULT 0,
  `raised` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `rewards`
--

INSERT INTO `rewards` (`reward_id`, `name`, `description`, `points`, `money`, `start_date`, `end_date`, `status`, `created_at`, `mission_id`, `goal`, `spent`, `total_left`, `raised`) VALUES
(49, 'Reward 1', 'Para sa Reward 1, Ipalit ang 100 Eco-points para sa 10 pesos e-money.ilagay ang iyong pangalan at gcash number, ang iyong reward ay makukuha sa loob ng 24 hours', 100, 10.00, '2025-11-24', NULL, 'active', '2025-11-24 04:03:46', 15, 20, 10, 0, 20.00);

-- --------------------------------------------------------

--
-- Table structure for table `reward_redemptions`
--

CREATE TABLE `reward_redemptions` (
  `redemption_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `reward_id` int(11) NOT NULL,
  `redeemed_points` int(11) NOT NULL DEFAULT 0,
  `money` decimal(10,2) NOT NULL,
  `gcash_name` varchar(255) NOT NULL,
  `gcash_number` varchar(20) NOT NULL,
  `status` enum('pending','done') NOT NULL DEFAULT 'pending',
  `approved_by` varchar(255) DEFAULT NULL,
  `proof_file` varchar(255) DEFAULT NULL,
  `redeemed_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reward_redemptions`
--

INSERT INTO `reward_redemptions` (`redemption_id`, `user_id`, `reward_id`, `redeemed_points`, `money`, `gcash_name`, `gcash_number`, `status`, `approved_by`, `proof_file`, `redeemed_at`) VALUES
(44, 'U0003', 49, 100, 10.00, 'hershey', '09623284198', 'done', 'Admin One', 'proof_1764078911.png', '2025-11-25 15:54:48');

--
-- Triggers `reward_redemptions`
--
DELIMITER $$
CREATE TRIGGER `trg_set_redeemed_points` BEFORE INSERT ON `reward_redemptions` FOR EACH ROW BEGIN
    DECLARE pts INT DEFAULT 0;
    SELECT points INTO pts
    FROM rewards
    WHERE reward_id = NEW.reward_id
    LIMIT 1;

    SET NEW.redeemed_points = pts;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_update_points_after_redeem` AFTER UPDATE ON `reward_redemptions` FOR EACH ROW BEGIN
    IF OLD.status <> 'done' AND NEW.status = 'done' THEN
        CALL update_user_total_points(NEW.user_id);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `survey_responses`
--

CREATE TABLE `survey_responses` (
  `survey_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `q1` enum('oo','hindi') DEFAULT NULL,
  `q2` enum('oo','hindi') DEFAULT NULL,
  `q3` enum('oo','hindi') DEFAULT NULL,
  `q4` enum('oo','hindi') DEFAULT NULL,
  `q5` enum('oo','hindi') DEFAULT NULL,
  `base_survey_score` float DEFAULT NULL,
  `description` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `survey_responses`
--

INSERT INTO `survey_responses` (`survey_id`, `user_id`, `q1`, `q2`, `q3`, `q4`, `q5`, `base_survey_score`, `description`, `submitted_at`) VALUES
(35, 'U0003', 'oo', 'hindi', 'oo', 'hindi', 'oo', 60, 'Understands key ideas; can apply in some cases.', '2025-11-24 06:35:28'),
(36, 'U0004', 'oo', 'hindi', 'oo', 'hindi', 'oo', 60, 'Understands key ideas; can apply in some cases.', '2025-11-25 17:16:33');

-- --------------------------------------------------------

--
-- Table structure for table `trivia`
--

CREATE TABLE `trivia` (
  `trivia_id` int(11) NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `launch_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `is_deleted` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('user','facilitator','admin','superAdmin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `first_name`, `last_name`, `email`, `password`, `role`, `created_at`) VALUES
(34, 'U0002', 'facil', 'one', 'facil1@gmail.com', '$2y$10$WP1f2ioFJfFZLzNdFwGT1.8P8SvXzDu8b5WTPcx3wLw/zb6garuQK', 'facilitator', '2025-11-23 22:30:01'),
(37, 'U0003', 'hershey', 'cristobal', 'hershey1@gmail.com', '$2y$10$KwxW1dff1JBKAiiRqekNTuzFZyogndSWdIKGkdFZ4O4M1WrmQli9i', 'user', '2025-11-24 06:35:11'),
(38, 'U0004', 'hershey', 'cristobal', 'hersheycristobal15@gmail.com', '$2y$10$4TMT7b6K2O2BUWi5caqhSu8sme6EubQrezRHeoh93yKWlavfbr1cS', 'user', '2025-11-25 17:15:59');

-- --------------------------------------------------------

--
-- Table structure for table `user_bans`
--

CREATE TABLE `user_bans` (
  `ban_id` int(11) NOT NULL,
  `user_id` varchar(255) NOT NULL,
  `reason` text NOT NULL,
  `duration` varchar(50) NOT NULL,
  `banned_at` datetime NOT NULL,
  `expires_at` datetime GENERATED ALWAYS AS (case when `duration` = '7 days' then `banned_at` + interval 7 day when `duration` = '1 month' then `banned_at` + interval 1 month when `duration` = '3 months' then `banned_at` + interval 3 month when `duration` = '6 months' then `banned_at` + interval 6 month when `duration` = '1 year' then `banned_at` + interval 1 year else NULL end) STORED,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_details`
--

CREATE TABLE `user_details` (
  `detail_id` int(11) NOT NULL,
  `user_id` varchar(20) NOT NULL,
  `referral_code` varchar(20) DEFAULT NULL,
  `referred_by` varchar(20) DEFAULT NULL,
  `reward_points` int(11) DEFAULT 0,
  `last_login` timestamp NULL DEFAULT NULL,
  `last_password_change` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(50) DEFAULT NULL,
  `device_info` varchar(255) DEFAULT NULL,
  `date_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_details`
--

INSERT INTO `user_details` (`detail_id`, `user_id`, `referral_code`, `referred_by`, `reward_points`, `last_login`, `last_password_change`, `ip_address`, `device_info`, `date_updated`) VALUES
(27, 'U0002', 'FAC701', NULL, 0, NULL, NULL, NULL, NULL, '2025-11-23 22:30:01'),
(30, 'U0003', 'HER664', NULL, 0, NULL, NULL, NULL, NULL, '2025-11-24 06:35:11'),
(31, 'U0004', 'HER580', NULL, 0, NULL, NULL, NULL, NULL, '2025-11-25 17:15:59');

-- --------------------------------------------------------

--
-- Table structure for table `user_engagement_history`
--

CREATE TABLE `user_engagement_history` (
  `history_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `date` date NOT NULL,
  `total_engagement` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_engagement_history`
--

INSERT INTO `user_engagement_history` (`history_id`, `user_id`, `date`, `total_engagement`) VALUES
(4, 'U0003', '2025-11-25', 7),
(7, 'U0004', '2025-11-25', 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_info`
--

CREATE TABLE `user_info` (
  `info_id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `barangay` varchar(100) DEFAULT NULL,
  `street` varchar(150) DEFAULT NULL,
  `id_type` varchar(50) DEFAULT NULL,
  `id_front` varchar(255) DEFAULT NULL,
  `id_back` varchar(255) DEFAULT NULL,
  `selfie_with_id` varchar(255) DEFAULT NULL,
  `profile` varchar(255) DEFAULT NULL,
  `verification_status` enum('pending','verified','rejected','banned') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_info`
--

INSERT INTO `user_info` (`info_id`, `user_id`, `phone`, `date_of_birth`, `gender`, `province`, `city`, `barangay`, `street`, `id_type`, `id_front`, `id_back`, `selfie_with_id`, `profile`, `verification_status`) VALUES
(42, 'U0002', '09123456671', '2025-11-17', 'Female', 'bulacan', 'malolos', 'banga', 'purok 4', 'Student', 'uploads/id_front_69238b1632118_6de5e86d-f5fb-4c74-819d-684312a38ec5.jpg', 'uploads/id_back_69238b1632f90_b62bbfc5-6eb5-4574-82bb-6c458a070161 (1).jpg', 'uploads/selfie_69238b163450d.png', NULL, 'verified'),
(44, 'U0003', '09111122222', '2025-11-17', 'Female', 'bulacan', 'malolos', 'banga', 'purok 4', 'Student', 'uploads/id_front_6923fcd40964d_b62bbfc5-6eb5-4574-82bb-6c458a070161 (1).jpg', 'uploads/id_back_6923fcd40a91b_6de5e86d-f5fb-4c74-819d-684312a38ec5.jpg', 'uploads/selfie_6923fcd40be2b.png', 'uploads/profile/U0003_1764081615.png', 'verified'),
(46, 'U0004', '09123456789', '2025-11-16', 'Male', 'Bulacan', 'Plaridel', 'Lagundi', 'Purok 5, pinyhanan', 'Student', 'uploads/id_front_6925e497b5a57_b62bbfc5-6eb5-4574-82bb-6c458a070161 (1).jpg', 'uploads/id_back_6925e497b8477_6de5e86d-f5fb-4c74-819d-684312a38ec5.jpg', 'uploads/selfie_6925e497bb06a.png', NULL, 'verified');

-- --------------------------------------------------------

--
-- Table structure for table `user_missions`
--

CREATE TABLE `user_missions` (
  `user_mission_id` int(11) NOT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  `mission_id` int(11) DEFAULT NULL,
  `facil_id` varchar(50) DEFAULT NULL,
  `status` enum('pending','done','rejected') DEFAULT 'pending',
  `proof_image` varchar(255) DEFAULT NULL,
  `facil_proof_image` varchar(255) DEFAULT NULL,
  `points_earned` int(11) DEFAULT 0,
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_missions`
--

INSERT INTO `user_missions` (`user_mission_id`, `user_id`, `mission_id`, `facil_id`, `status`, `proof_image`, `facil_proof_image`, `points_earned`, `completed_at`) VALUES
(67, 'U0003', 15, 'U0002', 'done', 'data:,', 'uploads/proof/proof_1763969430_7007.png', 100, '2025-11-24 07:30:30');

-- --------------------------------------------------------

--
-- Table structure for table `user_points`
--

CREATE TABLE `user_points` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) DEFAULT NULL,
  `waste_points` int(11) DEFAULT 0,
  `quiz_points` int(11) DEFAULT 0,
  `mission_points` int(11) DEFAULT 0,
  `total_earned` decimal(10,2) GENERATED ALWAYS AS (`waste_points` + `quiz_points` + `mission_points`) STORED,
  `total_points` int(11) NOT NULL DEFAULT 0,
  `waste_real_money` decimal(10,2) DEFAULT 0.00,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_waste_collected` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_points`
--

INSERT INTO `user_points` (`id`, `user_id`, `waste_points`, `quiz_points`, `mission_points`, `total_points`, `waste_real_money`, `last_updated`, `last_waste_collected`) VALUES
(360, 'U0003', 0, 40, 100, 40, 0.00, '2025-11-25 13:55:57', '2025-11-25');

--
-- Triggers `user_points`
--
DELIMITER $$
CREATE TRIGGER `trg_update_points_after_waste` AFTER UPDATE ON `user_points` FOR EACH ROW BEGIN
    IF OLD.waste_points <> NEW.waste_points THEN
        CALL update_user_total_points(NEW.user_id);
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `user_quiz_answers`
--

CREATE TABLE `user_quiz_answers` (
  `answer_id` int(11) NOT NULL,
  `user_id` varchar(100) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `user_answer` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`user_answer`)),
  `quiz_points` int(11) DEFAULT 0,
  `answered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_quiz_answers`
--

INSERT INTO `user_quiz_answers` (`answer_id`, `user_id`, `quiz_id`, `user_answer`, `quiz_points`, `answered_at`) VALUES
(68, 'U0003', 12, '{\"22\":\"B\",\"23\":\"B\",\"24\":\"B\",\"25\":\"C\",\"26\":\"A\"}', 40, '2025-11-25 02:24:51');

-- --------------------------------------------------------

--
-- Table structure for table `waste_collection`
--

CREATE TABLE `waste_collection` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `points` int(11) NOT NULL DEFAULT 0,
  `collected_at` datetime NOT NULL DEFAULT current_timestamp(),
  `collected_date` date GENERATED ALWAYS AS (cast(`collected_at` as date)) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `admin_keys`
--
ALTER TABLE `admin_keys`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `campaign_overview`
--
ALTER TABLE `campaign_overview`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `donations`
--
ALTER TABLE `donations`
  ADD PRIMARY KEY (`donation_id`),
  ADD KEY `fk_donations_reward` (`reward_id`),
  ADD KEY `fk_donations_donor` (`donor_id`);

--
-- Indexes for table `donors`
--
ALTER TABLE `donors`
  ADD PRIMARY KEY (`donor_id`);

--
-- Indexes for table `engagement_report`
--
ALTER TABLE `engagement_report`
  ADD PRIMARY KEY (`engagement_id`),
  ADD UNIQUE KEY `unique_user` (`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `engagement_summary`
--
ALTER TABLE `engagement_summary`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user` (`user_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_messages_user` (`user_id`);

--
-- Indexes for table `missions`
--
ALTER TABLE `missions`
  ADD PRIMARY KEY (`mission_id`),
  ADD UNIQUE KEY `uq_qr_code` (`qr_code`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `push_notifications`
--
ALTER TABLE `push_notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`quiz_id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`question_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `rewards`
--
ALTER TABLE `rewards`
  ADD PRIMARY KEY (`reward_id`),
  ADD KEY `fk_rewards_mission` (`mission_id`);

--
-- Indexes for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD PRIMARY KEY (`redemption_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `reward_id` (`reward_id`);

--
-- Indexes for table `survey_responses`
--
ALTER TABLE `survey_responses`
  ADD PRIMARY KEY (`survey_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `trivia`
--
ALTER TABLE `trivia`
  ADD PRIMARY KEY (`trivia_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `email` (`email`);

--
-- Indexes for table `user_bans`
--
ALTER TABLE `user_bans`
  ADD PRIMARY KEY (`ban_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `user_details`
--
ALTER TABLE `user_details`
  ADD PRIMARY KEY (`detail_id`),
  ADD KEY `fk_userdetails_userid` (`user_id`);

--
-- Indexes for table `user_engagement_history`
--
ALTER TABLE `user_engagement_history`
  ADD PRIMARY KEY (`history_id`),
  ADD UNIQUE KEY `user_date_unique` (`user_id`,`date`);

--
-- Indexes for table `user_info`
--
ALTER TABLE `user_info`
  ADD PRIMARY KEY (`info_id`),
  ADD UNIQUE KEY `unique_user_id` (`user_id`);

--
-- Indexes for table `user_missions`
--
ALTER TABLE `user_missions`
  ADD PRIMARY KEY (`user_mission_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `mission_id` (`mission_id`),
  ADD KEY `fk_facil_id` (`facil_id`);

--
-- Indexes for table `user_points`
--
ALTER TABLE `user_points`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `user_id_2` (`user_id`),
  ADD UNIQUE KEY `user_id_3` (`user_id`);

--
-- Indexes for table `user_quiz_answers`
--
ALTER TABLE `user_quiz_answers`
  ADD PRIMARY KEY (`answer_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `waste_collection`
--
ALTER TABLE `waste_collection`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_daily` (`user_id`,`collected_date`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_keys`
--
ALTER TABLE `admin_keys`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `campaign_overview`
--
ALTER TABLE `campaign_overview`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `donations`
--
ALTER TABLE `donations`
  MODIFY `donation_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `donors`
--
ALTER TABLE `donors`
  MODIFY `donor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `engagement_report`
--
ALTER TABLE `engagement_report`
  MODIFY `engagement_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `engagement_summary`
--
ALTER TABLE `engagement_summary`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `missions`
--
ALTER TABLE `missions`
  MODIFY `mission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `push_notifications`
--
ALTER TABLE `push_notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `quiz_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `question_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT for table `rewards`
--
ALTER TABLE `rewards`
  MODIFY `reward_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  MODIFY `redemption_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT for table `survey_responses`
--
ALTER TABLE `survey_responses`
  MODIFY `survey_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `trivia`
--
ALTER TABLE `trivia`
  MODIFY `trivia_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `user_bans`
--
ALTER TABLE `user_bans`
  MODIFY `ban_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `user_details`
--
ALTER TABLE `user_details`
  MODIFY `detail_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT for table `user_engagement_history`
--
ALTER TABLE `user_engagement_history`
  MODIFY `history_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `user_info`
--
ALTER TABLE `user_info`
  MODIFY `info_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `user_missions`
--
ALTER TABLE `user_missions`
  MODIFY `user_mission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `user_points`
--
ALTER TABLE `user_points`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=386;

--
-- AUTO_INCREMENT for table `user_quiz_answers`
--
ALTER TABLE `user_quiz_answers`
  MODIFY `answer_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=69;

--
-- AUTO_INCREMENT for table `waste_collection`
--
ALTER TABLE `waste_collection`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `donations`
--
ALTER TABLE `donations`
  ADD CONSTRAINT `fk_donations_donor` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`donor_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_donations_reward` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`reward_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `engagement_report`
--
ALTER TABLE `engagement_report`
  ADD CONSTRAINT `engagement_report_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_messages_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`);

--
-- Constraints for table `rewards`
--
ALTER TABLE `rewards`
  ADD CONSTRAINT `fk_rewards_mission` FOREIGN KEY (`mission_id`) REFERENCES `missions` (`mission_id`) ON DELETE SET NULL;

--
-- Constraints for table `reward_redemptions`
--
ALTER TABLE `reward_redemptions`
  ADD CONSTRAINT `reward_redemptions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user_info` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `reward_redemptions_ibfk_2` FOREIGN KEY (`reward_id`) REFERENCES `rewards` (`reward_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `survey_responses`
--
ALTER TABLE `survey_responses`
  ADD CONSTRAINT `survey_responses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `user_bans`
--
ALTER TABLE `user_bans`
  ADD CONSTRAINT `user_bans_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_details`
--
ALTER TABLE `user_details`
  ADD CONSTRAINT `fk_userdetails_userid` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_info`
--
ALTER TABLE `user_info`
  ADD CONSTRAINT `user_info_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `user_missions`
--
ALTER TABLE `user_missions`
  ADD CONSTRAINT `fk_facil_id` FOREIGN KEY (`facil_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `user_missions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `user_missions_ibfk_2` FOREIGN KEY (`mission_id`) REFERENCES `missions` (`mission_id`);

--
-- Constraints for table `user_points`
--
ALTER TABLE `user_points`
  ADD CONSTRAINT `user_points_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_quiz_answers`
--
ALTER TABLE `user_quiz_answers`
  ADD CONSTRAINT `user_quiz_answers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `user_quiz_answers_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`quiz_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `waste_collection`
--
ALTER TABLE `waste_collection`
  ADD CONSTRAINT `fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
