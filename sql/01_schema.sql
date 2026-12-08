-- ============================================================
-- MClass - Core Schema v1.0.0
-- Database: mclass_db
-- Charset: utf8mb4 / utf8mb4_unicode_ci
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1) admins
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL DEFAULT '',
  `last_name` varchar(100) NOT NULL DEFAULT '',
  `phone` varchar(20) NOT NULL DEFAULT '',
  `line_id` varchar(50) NOT NULL DEFAULT '',
  `facebook_id` varchar(100) NOT NULL DEFAULT '',
  `wechat_id` varchar(100) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2) admin_logs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `admin_logs`;
CREATE TABLE `admin_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) unsigned NOT NULL,
  `action` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_logs_admin` (`admin_id`),
  KEY `idx_logs_created` (`created_at`),
  CONSTRAINT `fk_logs_admin` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3) site_settings
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `site_settings`;
CREATE TABLE `site_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_settings_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4) core_modules
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_modules`;
CREATE TABLE `core_modules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `module_key` varchar(50) NOT NULL,
  `module_name` varchar(100) NOT NULL,
  `version` varchar(20) NOT NULL DEFAULT '1.0.0',
  `author` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `is_core` tinyint(1) NOT NULL DEFAULT 0,
  `installed_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_module_key` (`module_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5) module_menus
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `module_menus`;
CREATE TABLE `module_menus` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `module_key` varchar(50) NOT NULL,
  `menu_label` varchar(100) NOT NULL,
  `menu_icon` varchar(50) NOT NULL DEFAULT 'bi-circle',
  `menu_url` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_menu_module` (`module_key`),
  KEY `idx_menu_sort` (`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 6) core_prefixes
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_prefixes`;
CREATE TABLE `core_prefixes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `prefix_name` varchar(100) NOT NULL,
  `abbreviation` varchar(30) NOT NULL,
  `gender` enum('male','female','other') NOT NULL DEFAULT 'other',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_prefix_name` (`prefix_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 7) core_positions
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_positions`;
CREATE TABLE `core_positions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `position_name` varchar(150) NOT NULL,
  `workload_type` enum('ฝ่ายบริการ','ฝ่ายการสอน','ฝ่ายสนับสนุน') NOT NULL DEFAULT 'ฝ่ายการสอน',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_position_name` (`position_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 8) core_faculties
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_faculties`;
CREATE TABLE `core_faculties` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `faculty_name` varchar(150) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 9) core_programs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_programs`;
CREATE TABLE `core_programs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `faculty_id` int(10) unsigned NOT NULL,
  `program_name` varchar(150) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_prog_faculty` (`faculty_id`),
  CONSTRAINT `fk_prog_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `core_faculties` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 10) core_branches
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_branches`;
CREATE TABLE `core_branches` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `program_id` int(10) unsigned NOT NULL,
  `branch_name` varchar(150) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_branch_program` (`program_id`),
  CONSTRAINT `fk_branch_program` FOREIGN KEY (`program_id`) REFERENCES `core_programs` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 11) core_classrooms
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_classrooms`;
CREATE TABLE `core_classrooms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `room_code` varchar(50) NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_room_code` (`room_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 12) core_academic_terms
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_academic_terms`;
CREATE TABLE `core_academic_terms` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `academic_year` varchar(10) NOT NULL COMMENT 'ปีการศึกษา เช่น 2569',
  `semester` tinyint(1) unsigned NOT NULL COMMENT 'ภาคเรียน 1, 2, 3',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_term_year_sem` (`academic_year`,`semester`),
  KEY `idx_term_dates` (`start_date`,`end_date`),
  KEY `idx_term_current` (`is_current`,`is_active`,`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 13) core_academic_term_events
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_academic_term_events`;
CREATE TABLE `core_academic_term_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `term_id` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `category` enum('general','register','payment','exam','grade') NOT NULL DEFAULT 'general',
  `target_audience` enum('all','personnel','student') NOT NULL DEFAULT 'all',
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `notify_days_before` tinyint(3) unsigned NOT NULL DEFAULT 7,
  `link_url` varchar(500) DEFAULT NULL,
  `note` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_term_date` (`term_id`,`start_date`),
  KEY `idx_audience` (`target_audience`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 14) core_personnels
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_personnels`;
CREATE TABLE `core_personnels` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `personnel_code` varchar(20) NOT NULL,
  `personnel_type` enum('teacher','staff') NOT NULL,
  `prefix_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) NOT NULL DEFAULT '0123456789',
  `line_id` varchar(50) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `password_hint` varchar(30) NOT NULL,
  `faculty_id` int(10) unsigned DEFAULT NULL,
  `program_id` int(10) unsigned DEFAULT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `position` varchar(150) DEFAULT NULL,
  `position_detail` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_personnel_code` (`personnel_code`),
  UNIQUE KEY `uk_personnel_email` (`email`),
  KEY `fk_personnel_prefix` (`prefix_id`),
  KEY `fk_personnel_faculty` (`faculty_id`),
  KEY `fk_personnel_program` (`program_id`),
  KEY `fk_personnel_branch` (`branch_id`),
  CONSTRAINT `fk_personnel_branch`   FOREIGN KEY (`branch_id`)   REFERENCES `core_branches` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_personnel_faculty`  FOREIGN KEY (`faculty_id`)  REFERENCES `core_faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_personnel_prefix`   FOREIGN KEY (`prefix_id`)   REFERENCES `core_prefixes` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_personnel_program`  FOREIGN KEY (`program_id`)  REFERENCES `core_programs` (`id`)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 15) core_students
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_students`;
CREATE TABLE `core_students` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_code` varchar(20) NOT NULL,
  `prefix_id` int(10) unsigned DEFAULT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(20) DEFAULT '0123456789',
  `password_hash` varchar(255) NOT NULL,
  `password_hint` varchar(20) NOT NULL,
  `branch_id` int(10) unsigned DEFAULT NULL,
  `study_type` enum('weekday','weekend') NOT NULL DEFAULT 'weekday' COMMENT 'ภาคการเรียน',
  `profile_image` varchar(255) DEFAULT NULL,
  `program_id` int(10) unsigned DEFAULT NULL,
  `faculty_id` int(10) unsigned DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `deleted_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_code` (`student_code`),
  UNIQUE KEY `uk_student_email` (`email`),
  KEY `idx_student_faculty` (`faculty_id`),
  KEY `idx_student_program` (`program_id`),
  KEY `idx_student_branch`  (`branch_id`),
  CONSTRAINT `fk_student_prefix`  FOREIGN KEY (`prefix_id`)  REFERENCES `core_prefixes` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_student_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `core_faculties` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_student_program` FOREIGN KEY (`program_id`) REFERENCES `core_programs` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `fk_student_branch`  FOREIGN KEY (`branch_id`)  REFERENCES `core_branches` (`id`)  ON DELETE SET NULL,
  CONSTRAINT `chk_student_code_numeric` CHECK (`student_code` regexp '^[0-9]+$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 16) core_login_logs
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `core_login_logs`;
CREATE TABLE `core_login_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_type` enum('admin','student','teacher','staff') NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `ip_address` varchar(45) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `login_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_login_user` (`user_type`,`user_id`),
  KEY `idx_login_time` (`login_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin: สร้างผ่าน installer (step3) หรือ admin/reset_system.php
-- (ไม่ seed ที่นี่เพื่อความปลอดภัย)
-- NOTE: ต้องรัน sql/02_reset_admin_password.sql หลัง import เพื่อตั้ง password จริง

-- Site settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name',            'MClass'),
('site_description',     'ระบบจัดการการศึกษา'),
('site_status',          'on'),
('theme_color',          '#0d6efd'),
('font_family',          'Sarabun'),
('logo_path',            ''),
('favicon_path',         ''),
('email_domain',         '@crru.ac.th'),
('login_max_attempts_admin',     '5'),
('login_max_attempts_personnel', '5'),
('login_max_attempts_student',   '5'),
('login_lockout_minutes',        '15'),
('academic_year_current',        '2569'),
('semester_current',             '2');

-- Modules
INSERT INTO `core_modules` (`module_key`, `module_name`, `version`, `author`, `description`, `is_active`, `is_core`) VALUES
('core_system',       'Core System',        '1.0.0', 'MClass Team', 'ระบบแกนกลาง (Admin, Settings, Classrooms)', 1, 1),
('portfolio_module',  'Student Portfolio',  '3.0.0', 'MClass Team', 'ระบบแฟ้มสะสมงานนักศึกษา',                  0, 0),
('document_module',   'Document Management','2.0.0', 'MClass Team', 'ระบบจัดเก็บเอกสารและแฟ้มผลงานบุคลากร',     0, 0),
('news_module',       'News & Activities',  '1.0.0', 'MClass Team', 'ระบบโพสข่าวสารและกิจกรรม',                0, 0),
('elearning_module',  'E-Learning System',  '1.0.0', 'MClass Team', 'ระบบการเรียนการสอนออนไลน์',                0, 0);

-- Prefixes
INSERT INTO `core_prefixes` (`prefix_name`, `abbreviation`, `gender`, `sort_order`, `is_active`) VALUES
('นาย',                     'นาย',      'male',   100, 1),
('นาง',                     'นาง',      'female', 101, 1),
('นางสาว',                  'น.ส.',     'female', 102, 1),
('พระ',                     'พระ',      'other',  200, 1),
('สามเณร',                  'สามเณร',   'other',  201, 1),
('ดร.',                     'ดร.',      'other',   10, 1),
('อาจารย์',                 'อ.',       'other',   20, 1),
('อาจารย์ ดร.',             'อ.ดร.',    'other',   21, 1),
('ผู้ช่วยศาสตราจารย์',      'ผศ.',      'other',   30, 1),
('ผู้ช่วยศาสตราจารย์ ดร.',  'ผศ.ดร.',   'other',   31, 1),
('รองศาสตราจารย์',          'รศ.',      'other',   40, 1),
('รองศาสตราจารย์ ดร.',      'รศ.ดร.',   'other',   41, 1),
('ศาสตราจารย์',             'ศ.',       'other',   50, 1),
('ศาสตราจารย์ ดร.',         'ศ.ดร.',    'other',   51, 1);

-- Positions
INSERT INTO `core_positions` (`position_name`, `workload_type`, `sort_order`, `is_active`) VALUES
('คณบดี',                   'ฝ่ายบริการ',    10, 1),
('รองคณบดี',                'ฝ่ายบริการ',    20, 1),
('ผู้ช่วยคณบดี',             'ฝ่ายบริการ',    30, 1),
('หัวหน้าสำนักงาน',          'ฝ่ายบริการ',    40, 1),
('ประธานโปรแกรมวิชา',       'ฝ่ายบริการ',    50, 1),
('ประธานแขนงวิชา',          'ฝ่ายบริการ',    55, 1),
('อาจารย์ผู้สอน',            'ฝ่ายการสอน',    60, 1),
('เจ้าหน้าที่ฝ่ายสนับสนุน',  'ฝ่ายสนับสนุน',  70, 1);

-- Faculties
INSERT INTO `core_faculties` (`faculty_name`) VALUES
('คณะเทคโนโลยีดิจิทัล');

-- Programs
INSERT INTO `core_programs` (`faculty_id`, `program_name`) VALUES
(1, 'กราฟิกดีไซน์');

-- Branches
INSERT INTO `core_branches` (`program_id`, `branch_name`) VALUES
(1, 'สื่อศิลปะและการออกแบบ'),
(1, 'เทคโนโลยีสื่อดิจิทัล');