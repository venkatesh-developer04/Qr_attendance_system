-- =====================================================================
--  QR Attendance Management System — Database Schema
--  Import via phpMyAdmin or:  mysql -u root < database.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `attendance_db`
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `attendance_db`;

-- ---------------------------------------------------------------------
--  Admin accounts
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admins` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`   VARCHAR(50)  NOT NULL,
    `password`   VARCHAR(255) NOT NULL,           -- bcrypt hash
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admin_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Classes
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `classes` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(100) NOT NULL,
    `description` VARCHAR(255) DEFAULT NULL,
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_class_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Students
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `students` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`            VARCHAR(120) NOT NULL,
    `register_number` VARCHAR(60)  NOT NULL,      -- also the QR payload
    `class_id`        INT UNSIGNED NOT NULL,
    `qr_code`         VARCHAR(120) DEFAULT NULL,  -- stored PNG file name
    `created_at`      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_student_regno` (`register_number`),
    KEY `idx_student_class` (`class_id`),
    CONSTRAINT `fk_student_class` FOREIGN KEY (`class_id`)
        REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Attendance records
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `attendance` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `date`       DATE         NOT NULL,
    `time_in`    TIME         DEFAULT NULL,
    `status`     ENUM('Present','Late','Skip','Absent') NOT NULL DEFAULT 'Present',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_att_student` (`student_id`),
    KEY `idx_att_date` (`date`),
    KEY `idx_att_status` (`status`),
    CONSTRAINT `fk_att_student` FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Settings (single row, id = 1)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `settings` (
    `id`                    INT UNSIGNED NOT NULL DEFAULT 1,
    `attendance_start_time` TIME          NOT NULL DEFAULT '09:00:00',
    `late_threshold_time`   TIME          NOT NULL DEFAULT '09:15:00',
    `fine_amount`           DECIMAL(10,2) NOT NULL DEFAULT 10.00,
    `max_late_days`         INT UNSIGNED  NOT NULL DEFAULT 3,
    `updated_at`            TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Fines (one running row per student)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fines` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `late_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `amount`     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `status`     ENUM('Clear','Unpaid','Paid') NOT NULL DEFAULT 'Clear',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_fine_student` (`student_id`),
    CONSTRAINT `fk_fine_student` FOREIGN KEY (`student_id`)
        REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Seed data
-- ---------------------------------------------------------------------
--  Default admin -> username: admin  /  password: admin123
INSERT INTO `admins` (`username`, `password`)
VALUES ('admin', '$2y$10$HGu.UfDVtdllx2gEu9m9WOp8cY6KZoFQs.VjTgDvWdi6Uf155rB/e')
ON DUPLICATE KEY UPDATE `username` = `username`;

INSERT INTO `settings` (`id`, `attendance_start_time`, `late_threshold_time`, `fine_amount`, `max_late_days`)
VALUES (1, '09:00:00', '09:15:00', 10.00, 3)
ON DUPLICATE KEY UPDATE `id` = `id`;
