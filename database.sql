-- ============================================================================
-- CSCU9B3 PHP Assignment 2 - Database Schema & Seed Data
-- Database: cscu9b3_php (MySQL 8.0, InnoDB, utf8mb4_unicode_ci)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `cscu9b3_php`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `cscu9b3_php`;

-- Drop in reverse dependency order for clean re-import during development
DROP TABLE IF EXISTS `bookings`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. users: Stores registered user accounts and hashed credentials
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `user_id`       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(50)  NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(100) NOT NULL,
  `email`         VARCHAR(120) NOT NULL,
  `created_at`    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. categories: Lookup table for event categories (eliminates repetition in events)
-- ----------------------------------------------------------------------------
CREATE TABLE `categories` (
  `category_id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_name` VARCHAR(60)  NOT NULL,
  `description`   VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `uq_categories_name` (`category_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. events: Stores pre-populated events, capacity, and remaining places
-- ----------------------------------------------------------------------------
CREATE TABLE `events` (
  `event_id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id`      INT UNSIGNED NOT NULL,
  `title`            VARCHAR(120) NOT NULL,
  `event_date`       DATETIME     NOT NULL,
  `location`         VARCHAR(120) NOT NULL,
  `capacity`         INT UNSIGNED NOT NULL,
  `remaining_places` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`event_id`),
  KEY `idx_events_category` (`category_id`),
  KEY `idx_events_remaining` (`remaining_places`),
  CONSTRAINT `fk_events_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `chk_events_capacity`
    CHECK (`capacity` > 0 AND `remaining_places` <= `capacity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. bookings: Associative table resolving M:N relationship between users & events
-- ----------------------------------------------------------------------------
CREATE TABLE `bookings` (
  `booking_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `event_id`   INT UNSIGNED NOT NULL,
  `booked_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `uq_bookings_user_event` (`user_id`, `event_id`),
  KEY `idx_bookings_event` (`event_id`),
  CONSTRAINT `fk_bookings_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE,
  CONSTRAINT `fk_bookings_event`
    FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data
-- ============================================================================

-- Categories (3)
INSERT INTO `categories` (`category_id`, `category_name`, `description`) VALUES
(1, 'Sports & Fitness',  'Campus sports sessions and physical activities'),
(2, 'Tech Workshop',     'Hands-on computing, web, and database workshops'),
(3, 'Academic & Career', 'Study skills and graduate employability talks');

-- Users (3)
-- All demo accounts use password: password123
INSERT INTO `users` (`user_id`, `username`, `password_hash`, `full_name`, `email`) VALUES
(1, 'alice',     '$2y$10$5uA1ZpbMQ7kx8V.kvXnstel3ZcTwFNCqBynH3ObNAqfix8YKRlhYG',     'Alice Chen',   'alice@example.edu'),
(2, 'bob',       '$2y$10$5uA1ZpbMQ7kx8V.kvXnstel3ZcTwFNCqBynH3ObNAqfix8YKRlhYG',       'Bob Patel',    'bob@example.edu'),
(3, 'u30068298', '$2y$10$5uA1ZpbMQ7kx8V.kvXnstel3ZcTwFNCqBynH3ObNAqfix8YKRlhYG',   'Student Demo', '30068298@example.edu');

-- Events (Exactly 5 as specified by the assignment brief)
-- Note: Event 5 intentionally has remaining_places = 0 to test exclusion of full events.
-- Note: Event 4 has capacity = 1, remaining_places = 1 to test last-place boundary booking.
INSERT INTO `events` (`event_id`, `category_id`, `title`, `event_date`, `location`, `capacity`, `remaining_places`) VALUES
(1, 2, 'PHP & MySQL Clinic',      '2026-12-01 14:00:00', 'Cottrell 2B87',           15, 14),
(2, 1, 'Badminton Social Night',  '2026-12-03 18:30:00', 'Sports Centre Hall A',    20, 20),
(3, 3, 'CV & Interview Workshop', '2026-12-05 10:00:00', 'Pathfoot Lecture Hall',   10,  9),
(4, 2, 'SQL Query Tuning Lab',    '2026-12-08 15:00:00', 'Computing Lab 4A',         1,  1),
(5, 1, 'Campus Climbing Taster',  '2026-12-10 16:00:00', 'Sports Centre Wall',       2,  0);

-- Bookings (4 rows; matches capacity - remaining_places for every event)
INSERT INTO `bookings` (`booking_id`, `user_id`, `event_id`) VALUES
(1, 1, 1),
(2, 1, 5),
(3, 2, 5),
(4, 2, 3);
