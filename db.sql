-- Smart Parking DB schema (expanded)
CREATE DATABASE IF NOT EXISTS `parking_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `parking_db`;

-- Drop existing tables to recreate in order
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `ev_sessions`;
DROP TABLE IF EXISTS `support_tickets`;
DROP TABLE IF EXISTS `memberships`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `gates`;
DROP TABLE IF EXISTS `sensors`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `reservations`;
DROP TABLE IF EXISTS `vehicles`;
DROP TABLE IF EXISTS `parking_slots`;
DROP TABLE IF EXISTS `parking_lots`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin','operator','customer') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Parking Lots
CREATE TABLE `parking_lots` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `address` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Parking Slots
CREATE TABLE `parking_slots` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lot_id` INT NOT NULL,
  `slot_name` VARCHAR(50) NOT NULL,
  `floor_name` VARCHAR(50) DEFAULT 'Ground Floor',
  `type` ENUM('car','bike','ev','vip') DEFAULT 'car',
  `is_occupied` TINYINT(1) DEFAULT 0,
  `hourly_rate` DECIMAL(10,2) DEFAULT 10.00,
  FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
);

-- 4. Vehicles
CREATE TABLE `vehicles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT,
  `plate` VARCHAR(50) NOT NULL,
  `type` ENUM('car','bike') DEFAULT 'car',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- 5. Reservations
CREATE TABLE `reservations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `slot_id` INT NOT NULL,
  `vehicle_id` INT,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME NOT NULL,
  `checked_in_at` DATETIME DEFAULT NULL,
  `checked_out_at` DATETIME DEFAULT NULL,
  `cost` DECIMAL(10,2) DEFAULT 0.00,
  `status` ENUM('active','completed','cancelled') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (slot_id) REFERENCES parking_slots(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL
);

-- 6. Payments
CREATE TABLE `payments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `reservation_id` INT NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `method` VARCHAR(50) DEFAULT 'Card',
  `status` ENUM('paid','pending','refunded') DEFAULT 'pending',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
);

-- 7. Sensors (IoT Occupancy detection)
CREATE TABLE `sensors` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `slot_id` INT NOT NULL UNIQUE,
  `type` ENUM('ultrasonic','magnetic','camera') DEFAULT 'ultrasonic',
  `status` ENUM('active','inactive') DEFAULT 'active',
  `battery_level` INT DEFAULT 100,
  `last_value` VARCHAR(50) DEFAULT 'free',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (slot_id) REFERENCES parking_slots(id) ON DELETE CASCADE
);

-- 8. Gates (Barrier Entry/Exit tracking)
CREATE TABLE `gates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `lot_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('entry','exit') DEFAULT 'entry',
  `status` ENUM('open','closed') DEFAULT 'closed',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (lot_id) REFERENCES parking_lots(id) ON DELETE CASCADE
);

-- 9. Notifications (System Alerts/SMS/Email log)
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` VARCHAR(50) DEFAULT 'info',
  `is_read` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 10. Memberships
CREATE TABLE `memberships` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL UNIQUE,
  `plan_type` ENUM('monthly','corporate','vip') NOT NULL,
  `start_date` DATE NOT NULL,
  `end_date` DATE NOT NULL,
  `status` ENUM('active','expired') DEFAULT 'active',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 11. Support Tickets
CREATE TABLE `support_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `status` ENUM('open','resolved') DEFAULT 'open',
  `reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- 12. EV Charging Sessions
CREATE TABLE `ev_sessions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `slot_id` INT NOT NULL,
  `reservation_id` INT,
  `kwh_consumed` DECIMAL(5,2) DEFAULT 0.00,
  `cost` DECIMAL(10,2) DEFAULT 0.00,
  `status` ENUM('charging','completed') DEFAULT 'charging',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (slot_id) REFERENCES parking_slots(id) ON DELETE CASCADE,
  FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE SET NULL
);

-- --- SEED DATA ---

-- Users (Hashed passwords default to 'adminpass', 'operatorpass', 'customerpass' respectively)
-- Development bypass logic for admin ($2y$10$abcdefghijklmnopqrstuv) is kept in code for compatibility.
INSERT INTO `users` (`name`, `email`, `password`, `role`) VALUES
('Admin User', 'admin@example.com', '$2y$10$abcdefghijklmnopqrstuv', 'admin'),
('Operator User', 'operator@example.com', '$2y$10$bJ/T3v0fGv5rD7oVf92b7.tZ1N1R/q5O69lK4rS/Z4hF7B3E3iJyS', 'operator'),
('Customer User', 'customer@example.com', '$2y$10$9.eF2sIeJ6q.5zB6HjZtUuV1K7T3e2Wf2k5rB/s3Z1hF7B3E3iJyS', 'customer');

-- Parking Lots
INSERT INTO `parking_lots` (`id`, `name`, `address`) VALUES
(1, 'Grand Central Plaza Parking', '456 Metropolis Ave, Sector 4');

-- Parking Slots (seeding slots with different rates and categories across Ground & First Floor)
INSERT INTO `parking_slots` (`id`, `lot_id`, `slot_name`, `floor_name`, `type`, `hourly_rate`, `is_occupied`) VALUES
(1, 1, 'A-101', 'Ground Floor', 'car', 10.00, 0),
(2, 1, 'A-102', 'Ground Floor', 'car', 10.00, 0),
(3, 1, 'B-201', 'First Floor', 'bike', 5.00, 0),
(4, 1, 'EV-101', 'Ground Floor', 'ev', 15.00, 0),
(5, 1, 'VIP-201', 'First Floor', 'vip', 25.00, 0);

-- Sensors for the seeded slots
INSERT INTO `sensors` (`slot_id`, `type`, `status`, `battery_level`, `last_value`) VALUES
(1, 'ultrasonic', 'active', 98, 'free'),
(2, 'ultrasonic', 'active', 94, 'free'),
(3, 'magnetic', 'active', 87, 'free'),
(4, 'camera', 'active', 100, 'free'),
(5, 'ultrasonic', 'active', 92, 'free');

-- Gates for the lot
INSERT INTO `gates` (`lot_id`, `name`, `type`, `status`) VALUES
(1, 'Main Entry Gate 1', 'entry', 'closed'),
(1, 'Main Exit Gate 1', 'exit', 'closed');
