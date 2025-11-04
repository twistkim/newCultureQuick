-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- 호스트: localhost
-- 생성 시간: 25-11-04 14:52
-- 서버 버전: 10.1.13-MariaDB
-- PHP 버전: 7.4.5p1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- 데이터베이스: `aconsulting`
--
CREATE DATABASE IF NOT EXISTS `aconsulting` DEFAULT CHARACTER SET utf8 COLLATE utf8_general_ci;
USE `aconsulting`;

-- --------------------------------------------------------

--
-- 테이블 구조 `bulk_jobs`
--

CREATE TABLE `bulk_jobs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `show_id` int(11) NOT NULL,
  `token` varchar(32) NOT NULL,
  `payload_json` mediumtext NOT NULL,
  `status` enum('pending','used') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 테이블의 덤프 데이터 `bulk_jobs`
--

INSERT INTO `bulk_jobs` (`id`, `user_id`, `show_id`, `token`, `payload_json`, `status`, `created_at`, `expires_at`) VALUES
(1, 5, 7, 'ac48811d68919b20', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[],\"inventory\":[]}', 'pending', '2025-11-04 12:18:35', '2025-11-04 14:18:35'),
(2, 5, 7, 'a7453b6da8952183', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[],\"inventory\":[]}', 'pending', '2025-11-04 12:18:49', '2025-11-04 14:18:49'),
(3, 5, 7, '6157f88856ceafc4', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[],\"inventory\":[]}', 'pending', '2025-11-04 12:23:59', '2025-11-04 14:23:59'),
(4, 5, 5, '4e7e5c3791e81bb9', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[],\"inventory\":[]}', 'pending', '2025-11-04 12:24:25', '2025-11-04 14:24:25'),
(5, 5, 6, 'b4c625018f5f1525', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[],\"inventory\":[]}', 'pending', '2025-11-04 12:24:29', '2025-11-04 14:24:29'),
(6, 5, 7, '37a234dd939b218a', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 12:35:57', '2025-11-04 14:35:57'),
(7, 5, 7, '353b8d6730e87faf', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 12:37:48', '2025-11-04 14:37:48'),
(8, 5, 7, '5f0099fe12ee0af6', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 12:43:40', '2025-11-04 14:43:40'),
(9, 5, 7, 'b37f4e8b91deca0d', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":null}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 12:43:55', '2025-11-04 14:43:55'),
(10, 5, 7, 'c9192c3ff48f78fb', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'used', '2025-11-04 12:45:13', '2025-11-04 14:45:13'),
(11, 5, 8, '46c15d45e85f4d10', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'used', '2025-11-04 12:49:41', '2025-11-04 14:49:41'),
(12, 4, 9, 'dffd09d9e81c694a', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'used', '2025-11-04 13:23:20', '2025-11-04 15:23:20'),
(13, 4, 10, 'a1148b39362ed97a', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 13:42:26', '2025-11-04 15:42:26'),
(14, 4, 10, '9339834f2fa2ba27', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'used', '2025-11-04 13:45:23', '2025-11-04 15:45:23'),
(15, 4, 11, 'f9f243304471bdfe', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 13:47:41', '2025-11-04 15:47:41'),
(16, 4, 11, '7096a9d0b5482212', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 13:48:22', '2025-11-04 15:48:22'),
(17, 4, 11, '9d96d822977c62014de3375a136ce858', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'used', '2025-11-04 14:04:03', '2025-11-04 16:04:03'),
(18, 5, 12, '0835ee29f5ed1cc72841f312d9c39805', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:06:56', '2025-11-04 16:06:56'),
(19, 5, 12, '5b88a9ae44af1ee0645a505ce24e4c95', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:07:01', '2025-11-04 16:07:01'),
(20, 5, 12, 'cb28e7217c23ed8b91ea51bf905b3ab8', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:09:29', '2025-11-04 16:09:29'),
(21, 5, 12, '331c5a5f4876eee88e582ad12bb893bf', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:11:08', '2025-11-04 16:11:08'),
(22, 5, 12, '08f95b82b86dc1a672dbecef456307bc', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:13:09', '2025-11-04 16:13:09'),
(23, 5, 12, '5f8c26b1a05eb52e5f7926929f07bc6b', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:13:51', '2025-11-04 16:13:51'),
(24, 5, 12, 'c49aff576513ccbb35b84d67e117de0c', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:16:10', '2025-11-04 16:16:10'),
(25, 5, 12, '41bf0d3359c2a49cb8c6934a0b426254', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:16:17', '2025-11-04 16:16:17'),
(26, 5, 12, '833000eac7cde8e591b3f6172097ba25', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:16:21', '2025-11-04 16:16:21'),
(27, 5, 12, '47301d53c5efa83f0dde81a0f3c6b27f', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:17:43', '2025-11-04 16:17:43'),
(28, 5, 12, '54f907539a20fc47dd4724d892a4c8ec', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:17:47', '2025-11-04 16:17:47'),
(29, 5, 12, '05eeb409affc5897e716e5fc99acccd6', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:19:37', '2025-11-04 16:19:37'),
(30, 5, 12, '2b1a8fa6c39ae7be6cb0a0f46632152d', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'used', '2025-11-04 14:45:25', '2025-11-04 16:45:25'),
(31, 4, 12, '525af990a8d899da2764670a843b9599', '{\"tiers\":[{\"tier_key\":\"vip\",\"name\":\"VIP\",\"price\":80000,\"sort_order\":1,\"is_active\":1},{\"tier_key\":\"r\",\"name\":\"R석\",\"price\":60000,\"sort_order\":2,\"is_active\":1},{\"tier_key\":\"s\",\"name\":\"S석\",\"price\":40000,\"sort_order\":3,\"is_active\":1}],\"schedules\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-06 19:30:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"18:30:00\"},{\"starts_at\":\"2025-11-07 15:00:00\",\"status\":\"on_sale\",\"cutoff_general_minutes\":60,\"cutoff_invite_time\":\"14:00:00\"}],\"inventory\":[{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-05 19:30:00\",\"tier_key\":\"s\",\"capacity\":50},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"vip\",\"capacity\":20},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"r\",\"capacity\":30},{\"starts_at\":\"2025-11-06 19:30:00\",\"tier_key\":\"s\",\"capacity\":50}]}', 'pending', '2025-11-04 14:45:58', '2025-11-04 16:45:58');

-- --------------------------------------------------------

--
-- 테이블 구조 `carts`
--

CREATE TABLE `carts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `carts`
--

INSERT INTO `carts` (`id`, `user_id`, `created_at`) VALUES
(1, 3, '2025-10-30 11:22:38'),
(2, 4, '2025-10-30 15:16:56'),
(3, 5, '2025-11-04 11:02:06');

-- --------------------------------------------------------

--
-- 테이블 구조 `cart_items`
--

CREATE TABLE `cart_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `cart_id` bigint(20) UNSIGNED NOT NULL,
  `show_id` bigint(20) UNSIGNED NOT NULL,
  `schedule_id` bigint(20) UNSIGNED NOT NULL,
  `seat_tier_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int(11) NOT NULL,
  `ticket_type` enum('GENERAL','INVITE','ONE_PLUS_ONE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GENERAL',
  `unit_price` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- 테이블 구조 `coupons`
--

CREATE TABLE `coupons` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(40) NOT NULL,
  `name` varchar(120) NOT NULL,
  `type` enum('AMOUNT','PERCENT') NOT NULL,
  `amount` int(11) DEFAULT NULL,
  `percent` int(11) DEFAULT NULL,
  `percent_cap` int(11) DEFAULT NULL,
  `min_order_amount` int(11) DEFAULT '0',
  `max_uses` int(11) DEFAULT '0',
  `per_user_limit` int(11) DEFAULT '1',
  `starts_at` datetime DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  `scope` enum('ALL','SHOW','PARTNER') NOT NULL DEFAULT 'ALL',
  `partner_id` bigint(20) UNSIGNED DEFAULT NULL,
  `show_id` bigint(20) UNSIGNED DEFAULT NULL,
  `allow_ticket_type` enum('GENERAL_ONLY','GENERAL_AND_ONE_PLUS_ONE') NOT NULL DEFAULT 'GENERAL_ONLY',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

--
-- 테이블의 덤프 데이터 `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `name`, `type`, `amount`, `percent`, `percent_cap`, `min_order_amount`, `max_uses`, `per_user_limit`, `starts_at`, `expires_at`, `scope`, `partner_id`, `show_id`, `allow_ticket_type`, `is_active`, `created_at`) VALUES
(1, 'CQ-5K-NEW', '신규 5천원 쿠폰', 'AMOUNT', 5000, NULL, NULL, 20000, 0, 1, NULL, NULL, 'ALL', NULL, NULL, 'GENERAL_ONLY', 1, '2025-10-30 11:48:31');

-- --------------------------------------------------------

--
-- 테이블 구조 `coupon_redemptions`
--

CREATE TABLE `coupon_redemptions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `coupon_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED DEFAULT NULL,
  `used_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `amount_off` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- 테이블 구조 `inventory`
--

CREATE TABLE `inventory` (
  `schedule_id` bigint(20) UNSIGNED NOT NULL,
  `seat_tier_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT '0',
  `sold` int(11) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `inventory`
--

INSERT INTO `inventory` (`schedule_id`, `seat_tier_id`, `capacity`, `sold`) VALUES
(1, 'r', 80, 0),
(1, 's', 120, 0),
(1, 'vip', 50, 2),
(2, 'r', 80, 0),
(2, 's', 120, 0),
(2, 'vip', 50, 3),
(3, 'r', 80, 1),
(3, 's', 120, 0),
(3, 'vip', 50, 0),
(4, 'r', 3, 0),
(4, 's', 3, 0),
(4, 'vip', 3, 0),
(5, 'r', 3, 0),
(5, 's', 3, 0),
(5, 'vip', 3, 0),
(6, 'r', 3, 0),
(6, 's', 3, 0),
(6, 'vip', 3, 0),
(7, 'r', 3, 0),
(7, 's', 3, 0),
(7, 'vip', 3, 1),
(8, 'r', 0, 0),
(8, 's', 0, 0),
(8, 'vip', 0, 0),
(9, 'r', 0, 0),
(9, 's', 0, 0),
(9, 'vip', 0, 0),
(10, 'r', 0, 0),
(10, 's', 0, 0),
(10, 'vip', 0, 0),
(11, 'r', 0, 0),
(11, 's', 0, 0),
(11, 'vip', 0, 0),
(12, 'r', 22, 0),
(12, 's', 22, 0),
(12, 'vip', 22, 0),
(13, 'r', 22, 0),
(13, 's', 22, 0),
(13, 'vip', 22, 3),
(14, 'r', 0, 0),
(14, 's', 0, 0),
(14, 'vip', 0, 0),
(15, 'r', 0, 0),
(15, 's', 0, 0),
(15, 'vip', 0, 0),
(16, 'r', 0, 0),
(16, 's', 0, 0),
(16, 'vip', 0, 0),
(17, 'r', 0, 0),
(17, 's', 0, 0),
(17, 'vip', 0, 0),
(18, 'r', 0, 0),
(18, 's', 0, 0),
(18, 'vip', 0, 0),
(19, 'r', 12, 0),
(19, 's', 12, 0),
(19, 'vip', 12, 0),
(20, 'r', 12, 0),
(20, 's', 12, 0),
(20, 'vip', 12, 2),
(21, 'r', 0, 0),
(21, 's', 0, 0),
(21, 'vip', 0, 0),
(22, 'r', 0, 0),
(22, 's', 0, 0),
(22, 'vip', 0, 0),
(23, 'r', 0, 0),
(23, 's', 0, 0),
(23, 'vip', 0, 0),
(24, 'r', 0, 0),
(24, 's', 0, 0),
(24, 'vip', 0, 0),
(25, 'r', 0, 0),
(25, 's', 0, 0),
(25, 'vip', 0, 0),
(26, 'r', 30, 0),
(26, 's', 50, 0),
(26, 'vip', 20, 0),
(27, 'r', 30, 0),
(27, 's', 50, 0),
(27, 'vip', 20, 0),
(29, 'r', 30, 0),
(29, 's', 50, 0),
(29, 'vip', 20, 0),
(30, 'r', 30, 0),
(30, 's', 50, 0),
(30, 'vip', 20, 0),
(32, 'r', 30, 0),
(32, 's', 50, 0),
(32, 'vip', 20, 0),
(33, 'r', 30, 0),
(33, 's', 50, 0),
(33, 'vip', 20, 0),
(35, 'r', 30, 0),
(35, 's', 50, 0),
(35, 'vip', 20, 0),
(36, 'r', 30, 0),
(36, 's', 50, 0),
(36, 'vip', 20, 0),
(38, 'r', 30, 0),
(38, 's', 50, 0),
(38, 'vip', 20, 0),
(39, 'r', 30, 0),
(39, 's', 50, 0),
(39, 'vip', 20, 1),
(41, 'r', 30, 0),
(41, 's', 50, 0),
(41, 'vip', 20, 0),
(42, 'r', 30, 0),
(42, 's', 50, 0),
(42, 'vip', 20, 0);

-- --------------------------------------------------------

--
-- 테이블 구조 `invite_codes`
--

CREATE TABLE `invite_codes` (
  `id` int(11) NOT NULL,
  `code` varchar(64) NOT NULL,
  `type` enum('INVITE','ONE_PLUS_ONE') NOT NULL DEFAULT 'INVITE',
  `assigned_user_id` int(11) DEFAULT NULL,
  `status` enum('unused','used','void') NOT NULL DEFAULT 'unused',
  `expires_at` datetime DEFAULT NULL,
  `used_by_user_id` int(11) DEFAULT NULL,
  `used_order_id` int(11) DEFAULT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- --------------------------------------------------------

--
-- 테이블 구조 `invite_tokens`
--

CREATE TABLE `invite_tokens` (
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `balance` int(11) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `invite_tokens`
--

INSERT INTO `invite_tokens` (`user_id`, `balance`) VALUES
(3, 3);

-- --------------------------------------------------------

--
-- 테이블 구조 `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `status` enum('pending','paid','cancelled','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `total_amount` int(11) NOT NULL DEFAULT '0',
  `ticket_type` enum('GENERAL','INVITE','ONE_PLUS_ONE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GENERAL',
  `invite_token_used` int(11) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `coupon_code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coupon_amount` int(11) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `status`, `total_amount`, `ticket_type`, `invite_token_used`, `created_at`, `coupon_code`, `coupon_amount`) VALUES
(1, 3, 'pending', 140000, 'GENERAL', 0, '2025-10-30 11:22:38', NULL, 0),
(2, 3, 'paid', 50000, 'ONE_PLUS_ONE', 1, '2025-10-30 11:22:38', NULL, 0),
(3, 4, 'paid', 210000, 'GENERAL', 0, '2025-10-30 15:48:40', NULL, 0),
(4, 4, 'pending', 80000, 'GENERAL', 0, '2025-11-04 09:59:26', NULL, 0),
(5, 4, 'pending', 80000, 'GENERAL', 0, '2025-11-04 10:14:36', NULL, 0),
(6, 4, 'pending', 80000, 'GENERAL', 0, '2025-11-04 10:15:14', NULL, 0),
(7, 4, 'pending', 80000, 'GENERAL', 0, '2025-11-04 10:18:07', NULL, 0),
(8, 4, 'pending', 50000, 'GENERAL', 0, '2025-11-04 11:15:28', NULL, 0),
(9, 5, 'pending', 50000, 'GENERAL', 0, '2025-11-04 12:15:08', NULL, 0),
(10, 5, 'pending', 80000, 'GENERAL', 0, '2025-11-04 14:06:07', NULL, 0);

-- --------------------------------------------------------

--
-- 테이블 구조 `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `show_id` bigint(20) UNSIGNED NOT NULL,
  `schedule_id` bigint(20) UNSIGNED NOT NULL,
  `seat_tier_id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `qty` int(11) NOT NULL,
  `unit_price` int(11) NOT NULL,
  `line_amount` int(11) NOT NULL,
  `ticket_type` enum('GENERAL','INVITE','ONE_PLUS_ONE') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'GENERAL',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `show_id`, `schedule_id`, `seat_tier_id`, `qty`, `unit_price`, `line_amount`, `ticket_type`, `created_at`) VALUES
(1, 1, 1, 2, 'vip', 2, 70000, 140000, 'GENERAL', '2025-10-30 11:22:38'),
(2, 2, 1, 3, 'r', 2, 50000, 50000, 'ONE_PLUS_ONE', '2025-10-30 11:22:38'),
(3, 3, 1, 1, 'vip', 2, 70000, 0, 'GENERAL', '2025-10-30 15:48:40'),
(4, 3, 1, 2, 'vip', 1, 70000, 0, 'GENERAL', '2025-10-30 15:48:40'),
(5, 4, 3, 7, 'vip', 1, 80000, 0, 'GENERAL', '2025-11-04 09:59:26'),
(6, 5, 4, 13, 'vip', 1, 80000, 0, 'GENERAL', '2025-11-04 10:14:36'),
(7, 6, 4, 13, 'vip', 1, 80000, 0, 'GENERAL', '2025-11-04 10:15:14'),
(8, 7, 4, 13, 'vip', 1, 80000, 0, 'GENERAL', '2025-11-04 10:18:07'),
(9, 8, 7, 20, 'vip', 1, 50000, 0, 'GENERAL', '2025-11-04 11:15:28'),
(10, 9, 7, 20, 'vip', 1, 50000, 0, 'GENERAL', '2025-11-04 12:15:08'),
(11, 10, 11, 39, 'vip', 1, 80000, 0, 'GENERAL', '2025-11-04 14:06:07');

-- --------------------------------------------------------

--
-- 테이블 구조 `partners`
--

CREATE TABLE `partners` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `biz_doc_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `partners`
--

INSERT INTO `partners` (`id`, `user_id`, `name`, `contact_email`, `status`, `biz_doc_url`, `created_at`) VALUES
(1, 2, '햇살컴퍼니', 'biz@sunnyco.test', 'approved', NULL, '2025-10-30 11:22:38'),
(2, 5, 'www', 'black01khs@naver.com', 'approved', '/uploads/partner_docs/20251104_103315_2f415bbae2c5bb24.jpg', '2025-11-04 10:33:15');

-- --------------------------------------------------------

--
-- 테이블 구조 `seat_tiers`
--

CREATE TABLE `seat_tiers` (
  `show_id` bigint(20) UNSIGNED NOT NULL,
  `id` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` int(11) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `seat_tiers`
--

INSERT INTO `seat_tiers` (`show_id`, `id`, `name`, `price`, `sort_order`, `is_active`) VALUES
(3, 'r', 'R석', 60000, 2, 1),
(3, 's', 'S석', 40000, 3, 1),
(3, 'vip', 'VIP', 80000, 1, 1),
(4, 'r', 'R석', 60000, 2, 1),
(4, 's', 'S석', 40000, 3, 1),
(4, 'vip', 'VIP', 80000, 1, 1),
(7, 'r', 'R석', 60000, 2, 1),
(7, 's', 'S석', 40000, 3, 1),
(7, 'vip', 'VIP', 80000, 1, 1),
(8, 'r', 'R석', 60000, 2, 1),
(8, 's', 'S석', 40000, 3, 1),
(8, 'vip', 'VIP', 80000, 1, 1),
(9, 'r', 'R석', 60000, 2, 1),
(9, 's', 'S석', 40000, 3, 1),
(9, 'vip', 'VIP', 80000, 1, 1),
(10, 'r', 'R석', 60000, 2, 1),
(10, 's', 'S석', 40000, 3, 1),
(10, 'vip', 'VIP', 80000, 1, 1),
(11, 'r', 'R석', 60000, 2, 1),
(11, 's', 'S석', 40000, 3, 1),
(11, 'vip', 'VIP', 80000, 1, 1),
(12, 'r', 'R석', 60000, 2, 1),
(12, 's', 'S석', 40000, 3, 1),
(12, 'vip', 'VIP', 80000, 1, 1);

-- --------------------------------------------------------

--
-- 테이블 구조 `shows`
--

CREATE TABLE `shows` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `partner_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `poster_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `detail_image_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `venue` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `age_limit` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `running_time` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `admin_hide` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `shows`
--

INSERT INTO `shows` (`id`, `partner_id`, `title`, `poster_url`, `detail_image_url`, `venue`, `age_limit`, `running_time`, `is_active`, `admin_hide`, `created_at`, `updated_at`) VALUES
(1, 1, '연극 <어쩌다 명탐정>', '/uploads/posters/sample_poster.webp', '/uploads/show_details/sample_detail.webp', '컬쳐퀵 씨어터 A관', '12세 이상', 110, 1, 1, '2025-10-30 11:22:38', '2025-11-04 01:27:41'),
(2, 1, '써니텐', '/uploads/posters/c41cef1792e4590b42b1ad59ae02eb2c.png', '/uploads/show_details/97f429d821c271ef3a7d2625852b20f1.jpeg', '대학로 라온아트홀', '15', 120, 1, 1, '2025-10-30 16:59:22', '2025-11-04 01:27:41'),
(3, 1, '써니텐', '/uploads/posters/0f7228465097bc61282d8e2b4f0ad9a4.png', '/uploads/show_details/7c6427a1608e31efc42a876dc74e9a2c.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 01:28:54', '2025-11-04 01:40:33'),
(4, 1, '알사탕', '/uploads/posters/177e5637e1c6226e7275ad6a04647903.jpg', '/uploads/show_details/68905c47a2db5d954c06d024a0f2a155.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 10:02:05', '2025-11-04 10:05:09'),
(5, 2, '한뼘사이', '/uploads/posters/c943a82decf13f21f3d517f74e216bb1.jpg', '/uploads/show_details/589d4f59a10d2d38331cd7e67d1d5db3.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 11:07:37', '2025-11-04 11:07:37'),
(6, 2, '죽여주는 이야기', '/uploads/posters/1542c2566b7eb39540e79cd1fbd87623.jpg', '/uploads/show_details/3713de9a82be9c886532c34a37116b4b.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 11:10:20', '2025-11-04 11:11:22'),
(7, 2, '운빨로맨스', '/uploads/posters/57d25bfc2334bdd10cfb92687bfdde0f.jpg', '/uploads/show_details/8db5ff927e20ca3b976042b7af1b0cda.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 11:14:00', '2025-11-04 11:14:00'),
(8, 2, '뱀프 X 헌터', '/uploads/posters/afe2eaff991104d8fa507eed66057a54.jpg', '/uploads/show_details/cfe84509c97e8d37435b47e56ec55c03.jpg', '대학로 라온아트홀', '13', 90, 1, 0, '2025-11-04 12:49:22', '2025-11-04 12:49:22'),
(9, 1, '호두까기인형', '/uploads/posters/480403112342ed25fd3856077eb97901.jpg', '/uploads/show_details/92dd6e11b53520a3ccc25a84a2ed2d9d.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 13:23:02', '2025-11-04 13:23:02'),
(10, 2, '김창완밴드 콘서트(인천)', '/uploads/posters/159610a3ee5ddd61fd2482e02c1d49c3.jpg', '/uploads/show_details/ddaf40ce03b10263a583eaa10f674b1c.jpg', '대학로 라온아트홀', '15', 120, 1, 0, '2025-11-04 13:42:11', '2025-11-04 13:42:11'),
(11, 2, '과속스캔들', '/uploads/posters/d767ea79738820c2c466240d66bd0ed1.jpg', '/uploads/show_details/a7c957c2d743eb339483958d83e8fd53.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 13:47:27', '2025-11-04 13:47:27'),
(12, 2, '김종욱 찾기', '/uploads/posters/9bc6c9cb128afe2c7cd38584c7ba2ecb.jpg', '/uploads/show_details/528c350db2dc4675ceea75ca46f755e2.jpg', '대학로 라온아트홀', '13', 120, 1, 0, '2025-11-04 14:06:41', '2025-11-04 14:06:41');

-- --------------------------------------------------------

--
-- 테이블 구조 `show_schedules`
--

CREATE TABLE `show_schedules` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `show_id` bigint(20) UNSIGNED NOT NULL,
  `starts_at` datetime NOT NULL,
  `status` enum('on_sale','sold_out','closed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'on_sale',
  `cutoff_general_minutes` int(11) NOT NULL DEFAULT '60',
  `cutoff_invite_time` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `show_schedules`
--

INSERT INTO `show_schedules` (`id`, `show_id`, `starts_at`, `status`, `cutoff_general_minutes`, `cutoff_invite_time`) VALUES
(1, 1, '2025-11-10 19:30:00', 'on_sale', 120, '17:00:00'),
(2, 1, '2025-11-12 15:00:00', 'on_sale', 120, '12:00:00'),
(3, 1, '2025-11-15 19:00:00', 'on_sale', 90, '16:00:00'),
(4, 3, '2025-11-04 15:00:00', 'on_sale', 60, '02:34:00'),
(5, 3, '2025-11-04 10:00:00', 'on_sale', 120, NULL),
(6, 3, '2025-11-05 10:00:00', 'on_sale', 120, NULL),
(7, 3, '2025-11-06 10:00:00', 'on_sale', 120, NULL),
(8, 3, '2025-11-07 10:00:00', 'on_sale', 120, NULL),
(9, 3, '2025-11-08 10:00:00', 'on_sale', 120, NULL),
(10, 3, '2025-11-09 10:00:00', 'on_sale', 120, NULL),
(11, 3, '2025-11-10 10:00:00', 'on_sale', 120, NULL),
(12, 4, '2025-11-04 10:00:00', 'on_sale', 120, NULL),
(13, 4, '2025-11-05 10:00:00', 'on_sale', 120, NULL),
(14, 4, '2025-11-06 10:00:00', 'on_sale', 120, NULL),
(15, 4, '2025-11-07 10:00:00', 'on_sale', 120, NULL),
(16, 4, '2025-11-08 10:00:00', 'on_sale', 120, NULL),
(17, 4, '2025-11-09 10:00:00', 'on_sale', 120, NULL),
(18, 4, '2025-11-10 10:00:00', 'on_sale', 120, NULL),
(19, 7, '2025-11-04 10:00:00', 'on_sale', 120, NULL),
(20, 7, '2025-11-05 10:00:00', 'on_sale', 120, NULL),
(21, 7, '2025-11-06 10:00:00', 'on_sale', 120, NULL),
(22, 7, '2025-11-07 10:00:00', 'on_sale', 120, NULL),
(23, 7, '2025-11-08 10:00:00', 'on_sale', 120, NULL),
(24, 7, '2025-11-09 10:00:00', 'on_sale', 120, NULL),
(25, 7, '2025-11-10 10:00:00', 'on_sale', 120, NULL),
(26, 7, '2025-11-05 19:30:00', 'on_sale', 60, '18:30:00'),
(27, 7, '2025-11-06 19:30:00', 'on_sale', 60, '18:30:00'),
(28, 7, '2025-11-07 15:00:00', 'on_sale', 60, '14:00:00'),
(29, 8, '2025-11-05 19:30:00', 'on_sale', 60, '18:30:00'),
(30, 8, '2025-11-06 19:30:00', 'on_sale', 60, '18:30:00'),
(31, 8, '2025-11-07 15:00:00', 'on_sale', 60, '14:00:00'),
(32, 9, '2025-11-05 19:30:00', 'on_sale', 60, '18:30:00'),
(33, 9, '2025-11-06 19:30:00', 'on_sale', 60, '18:30:00'),
(34, 9, '2025-11-07 15:00:00', 'on_sale', 60, '14:00:00'),
(35, 10, '2025-11-05 19:30:00', 'on_sale', 60, '18:30:00'),
(36, 10, '2025-11-06 19:30:00', 'on_sale', 60, '18:30:00'),
(37, 10, '2025-11-07 15:00:00', 'on_sale', 60, '14:00:00'),
(38, 11, '2025-11-05 19:30:00', 'on_sale', 60, '18:30:00'),
(39, 11, '2025-11-06 19:30:00', 'on_sale', 60, '18:30:00'),
(40, 11, '2025-11-07 15:00:00', 'on_sale', 60, '14:00:00'),
(41, 12, '2025-11-05 19:30:00', 'on_sale', 60, '18:30:00'),
(42, 12, '2025-11-06 19:30:00', 'on_sale', 60, '18:30:00'),
(43, 12, '2025-11-07 15:00:00', 'on_sale', 60, '14:00:00');

-- --------------------------------------------------------

--
-- 테이블 구조 `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(190) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('user','partner','admin') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- 테이블의 덤프 데이터 `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `name`, `role`, `created_at`) VALUES
(1, 'admin@cq.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '관리자', 'admin', '2025-10-30 11:22:38'),
(2, 'partner@cq.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '컬쳐파트너', 'partner', '2025-10-30 11:22:38'),
(3, 'user@cq.test', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '홍길동', 'user', '2025-10-30 11:22:38'),
(4, 'black00khs@naver.com', '$2y$10$fx3JQ0HaR7YbtVqUd6lQ/.UM/j79k9c1WZjArPrixdL7GT.tGzAnu', '김회석', 'admin', '2025-10-30 14:02:52'),
(5, 'black01khs@naver.com', '$2y$10$BJEk.sStTtitj/U7OvVH5uBrUpAMx3FMYU1zjoSER.6jS7Dv9Zpkm', '김파트너', 'user', '2025-11-04 10:24:33');

--
-- 덤프된 테이블의 인덱스
--

--
-- 테이블의 인덱스 `bulk_jobs`
--
ALTER TABLE `bulk_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`);

--
-- 테이블의 인덱스 `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_carts_user` (`user_id`);

--
-- 테이블의 인덱스 `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_ci_cart` (`cart_id`),
  ADD KEY `idx_ci_sched` (`schedule_id`),
  ADD KEY `fk_ci_show` (`show_id`);

--
-- 테이블의 인덱스 `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_coupon_code` (`code`),
  ADD KEY `idx_coupon_active` (`is_active`,`starts_at`,`expires_at`),
  ADD KEY `fk_coupon_partner` (`partner_id`),
  ADD KEY `fk_coupon_show` (`show_id`);

--
-- 테이블의 인덱스 `coupon_redemptions`
--
ALTER TABLE `coupon_redemptions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_coupon_user` (`coupon_id`,`user_id`),
  ADD KEY `idx_coupon_order` (`order_id`),
  ADD KEY `fk_redemp_user` (`user_id`);

--
-- 테이블의 인덱스 `inventory`
--
ALTER TABLE `inventory`
  ADD PRIMARY KEY (`schedule_id`,`seat_tier_id`),
  ADD KEY `idx_inv_tier` (`seat_tier_id`);

--
-- 테이블의 인덱스 `invite_codes`
--
ALTER TABLE `invite_codes`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `status` (`status`),
  ADD KEY `code_2` (`code`),
  ADD KEY `assigned_user_id` (`assigned_user_id`),
  ADD KEY `used_by_user_id` (`used_by_user_id`);

--
-- 테이블의 인덱스 `invite_tokens`
--
ALTER TABLE `invite_tokens`
  ADD PRIMARY KEY (`user_id`);

--
-- 테이블의 인덱스 `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_status` (`status`);

--
-- 테이블의 인덱스 `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_oi_order` (`order_id`),
  ADD KEY `idx_oi_sched` (`schedule_id`),
  ADD KEY `fk_oi_show` (`show_id`);

--
-- 테이블의 인덱스 `partners`
--
ALTER TABLE `partners`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_partners_user` (`user_id`),
  ADD UNIQUE KEY `uq_partners_user` (`user_id`);

--
-- 테이블의 인덱스 `seat_tiers`
--
ALTER TABLE `seat_tiers`
  ADD PRIMARY KEY (`show_id`,`id`),
  ADD KEY `idx_seat_tiers_active` (`show_id`,`is_active`);

--
-- 테이블의 인덱스 `shows`
--
ALTER TABLE `shows`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_shows_partner` (`partner_id`),
  ADD KEY `idx_shows_active` (`is_active`,`admin_hide`);

--
-- 테이블의 인덱스 `show_schedules`
--
ALTER TABLE `show_schedules`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_schedule` (`show_id`,`starts_at`),
  ADD KEY `idx_sched_show` (`show_id`),
  ADD KEY `idx_sched_status_dt` (`status`,`starts_at`);

--
-- 테이블의 인덱스 `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_users_email` (`email`);

--
-- 덤프된 테이블의 AUTO_INCREMENT
--

--
-- 테이블의 AUTO_INCREMENT `bulk_jobs`
--
ALTER TABLE `bulk_jobs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- 테이블의 AUTO_INCREMENT `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- 테이블의 AUTO_INCREMENT `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- 테이블의 AUTO_INCREMENT `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- 테이블의 AUTO_INCREMENT `coupon_redemptions`
--
ALTER TABLE `coupon_redemptions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- 테이블의 AUTO_INCREMENT `invite_codes`
--
ALTER TABLE `invite_codes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- 테이블의 AUTO_INCREMENT `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- 테이블의 AUTO_INCREMENT `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- 테이블의 AUTO_INCREMENT `partners`
--
ALTER TABLE `partners`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- 테이블의 AUTO_INCREMENT `shows`
--
ALTER TABLE `shows`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- 테이블의 AUTO_INCREMENT `show_schedules`
--
ALTER TABLE `show_schedules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=44;

--
-- 테이블의 AUTO_INCREMENT `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- 덤프된 테이블의 제약사항
--

--
-- 테이블의 제약사항 `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_ci_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ci_sched` FOREIGN KEY (`schedule_id`) REFERENCES `show_schedules` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ci_show` FOREIGN KEY (`show_id`) REFERENCES `shows` (`id`) ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `coupons`
--
ALTER TABLE `coupons`
  ADD CONSTRAINT `fk_coupon_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_coupon_show` FOREIGN KEY (`show_id`) REFERENCES `shows` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `coupon_redemptions`
--
ALTER TABLE `coupon_redemptions`
  ADD CONSTRAINT `fk_redemp_coupon` FOREIGN KEY (`coupon_id`) REFERENCES `coupons` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_redemp_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_redemp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- 테이블의 제약사항 `inventory`
--
ALTER TABLE `inventory`
  ADD CONSTRAINT `fk_inv_schedule` FOREIGN KEY (`schedule_id`) REFERENCES `show_schedules` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `invite_tokens`
--
ALTER TABLE `invite_tokens`
  ADD CONSTRAINT `fk_invite_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_oi_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_oi_sched` FOREIGN KEY (`schedule_id`) REFERENCES `show_schedules` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_oi_show` FOREIGN KEY (`show_id`) REFERENCES `shows` (`id`) ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `partners`
--
ALTER TABLE `partners`
  ADD CONSTRAINT `fk_partners_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `seat_tiers`
--
ALTER TABLE `seat_tiers`
  ADD CONSTRAINT `fk_seat_tiers_show` FOREIGN KEY (`show_id`) REFERENCES `shows` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `shows`
--
ALTER TABLE `shows`
  ADD CONSTRAINT `fk_shows_partner` FOREIGN KEY (`partner_id`) REFERENCES `partners` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- 테이블의 제약사항 `show_schedules`
--
ALTER TABLE `show_schedules`
  ADD CONSTRAINT `fk_schedule_show` FOREIGN KEY (`show_id`) REFERENCES `shows` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
