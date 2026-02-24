-- ============================================================
-- PegaU 休暇管理システム - Database Schema & Seed Data
-- Character Set: utf8mb4 (full Japanese + emoji support)
-- Run: mysql -u root -p < database.sql
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `pegau_project`
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE `pegau_project`;

-- ============================
-- DROP existing tables (order matters for FK)
-- ============================
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `leave_requests`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `leave_types`;

-- ============================
-- Table: leave_types
-- ============================
CREATE TABLE `leave_types` (
  `id`                  INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `code`                VARCHAR(50)      NOT NULL,
  `name_jp`             VARCHAR(100)     NOT NULL,
  `name_en`             VARCHAR(100)     NOT NULL DEFAULT '',
  `requires_time`       TINYINT(1)       NOT NULL DEFAULT 0  COMMENT '1 = requires time input (遅刻/早退)',
  `is_single_day`       TINYINT(1)       NOT NULL DEFAULT 0  COMMENT '1 = single day only (半休/遅刻/早退)',
  `requires_attachment` TINYINT(1)       NOT NULL DEFAULT 0  COMMENT '1 = attachment recommended',
  `is_active`           TINYINT(1)       NOT NULL DEFAULT 1,
  `sort_order`          INT              NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Leave type master table';

-- ============================
-- Table: users
-- ============================
CREATE TABLE `users` (
  `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `employee_id` VARCHAR(20)   NOT NULL                COMMENT 'Company employee number',
  `name`        VARCHAR(100)  NOT NULL,
  `name_kana`   VARCHAR(100)  DEFAULT NULL             COMMENT 'Furigana',
  `email`       VARCHAR(150)  NOT NULL,
  `password`    VARCHAR(255)  NOT NULL                 COMMENT 'bcrypt hash',
  `department`  VARCHAR(100)  DEFAULT NULL,
  `position`    VARCHAR(100)  DEFAULT NULL,
  `role`        ENUM('employee','admin','superadmin') NOT NULL DEFAULT 'employee',
  `is_active`   TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_employee_id` (`employee_id`),
  UNIQUE KEY `uk_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='System users (employees + admins)';

-- ============================
-- Table: leave_requests
-- ============================
CREATE TABLE `leave_requests` (
  `id`                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`                INT UNSIGNED NOT NULL,
  `leave_type_id`          INT UNSIGNED NOT NULL,
  `start_date`             DATE         NOT NULL,
  `end_date`               DATE         NOT NULL,
  `start_time`             TIME         DEFAULT NULL COMMENT '遅刻: 出勤予定時刻',
  `end_time`               TIME         DEFAULT NULL COMMENT '早退: 退社予定時刻',
  `reason`                 TEXT         DEFAULT NULL,
  `attachment_path`        VARCHAR(500) DEFAULT NULL COMMENT 'Stored filename (random hex)',
  `attachment_original_name` VARCHAR(255) DEFAULT NULL COMMENT 'Original uploaded filename',
  `status`                 ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `admin_comment`          TEXT         DEFAULT NULL,
  `reviewed_by`            INT UNSIGNED DEFAULT NULL,
  `reviewed_at`            TIMESTAMP    NULL DEFAULT NULL,
  `created_at`             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`             TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user_id`      (`user_id`),
  KEY `idx_type_id`      (`leave_type_id`),
  KEY `idx_status`       (`status`),
  KEY `idx_start_date`   (`start_date`),
  KEY `idx_created_at`   (`created_at`),
  CONSTRAINT `fk_lr_user`     FOREIGN KEY (`user_id`)      REFERENCES `users`       (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lr_type`     FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`),
  CONSTRAINT `fk_lr_reviewer` FOREIGN KEY (`reviewed_by`)  REFERENCES `users`       (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Leave/absence requests';

-- ============================
-- Table: notifications
-- ============================
CREATE TABLE `notifications` (
  `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `leave_request_id`  INT UNSIGNED NOT NULL,
  `recipient_email`   VARCHAR(150) NOT NULL,
  `notification_type` ENUM('submitted','approved','rejected') NOT NULL,
  `sent_at`           TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status`            ENUM('sent','failed') NOT NULL DEFAULT 'sent',
  `error_message`     TEXT         DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_request_id` (`leave_request_id`),
  KEY `idx_sent_at`    (`sent_at`),
  CONSTRAINT `fk_notif_request` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Email notification log';

-- ============================
-- Seed: leave_types
-- ============================
INSERT INTO `leave_types` (`code`, `name_jp`, `name_en`, `requires_time`, `is_single_day`, `requires_attachment`, `sort_order`) VALUES
('absence_personal', '欠勤 - 私用',      'Absence (Personal)',                0, 0, 0, 1),
('absence_sick',     '欠勤 - 病欠',      'Absence (Sick)',                    0, 0, 1, 2),
('paid_leave',       '有給休暇',          'Paid Leave (Full Day)',             0, 0, 0, 3),
('paid_leave_am',    '有給休暇（前半）',  'Paid Leave (Morning Half-Day)',     0, 1, 0, 4),
('paid_leave_pm',    '有給休暇（後半）',  'Paid Leave (Afternoon Half-Day)',   0, 1, 0, 5),
('special_leave',    '慶弔休暇',          'Special Leave (Condolence/Celebration)', 0, 0, 1, 6),
('work_from_home',   '在宅勤務',          'Work From Home',                   0, 0, 0, 7),
('late_arrival',     '遅刻',              'Late Arrival',                     1, 1, 0, 8),
('early_departure',  '早退',              'Early Departure',                  1, 1, 0, 9);

-- ============================
-- NOTE: User accounts are created by setup.php
-- which handles bcrypt password hashing.
-- Run:  php setup.php  (from project root)
-- ============================

SET FOREIGN_KEY_CHECKS = 1;
