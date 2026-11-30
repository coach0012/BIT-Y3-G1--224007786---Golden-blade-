-- =====================================================================
-- Golden Blade Barbershop - schema.sql
-- Student: MUGISHA GAD | Reg No: 224007786
-- Import: phpMyAdmin > Import, or  mysql -u root < database/schema.sql
-- Tables are exactly: users, barbers, services, appointments.
-- Only constraints/indexes were added (no extra columns).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS barber_shop
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barber_shop;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS barbers;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  user_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(50)  NOT NULL,
  email         VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','barber','client') NOT NULL DEFAULT 'client',
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id),
  UNIQUE KEY uq_users_email (email),
  -- username is the link to barbers.full_name / appointments.client_name,
  -- so it must be unique too (index only, no new column).
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_role (role),
  CONSTRAINT chk_users_username CHECK (CHAR_LENGTH(username) >= 3),
  CONSTRAINT chk_users_email CHECK (email LIKE '%_@_%.__%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE barbers (
  barber_id      INT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name      VARCHAR(100) NOT NULL,
  phone          VARCHAR(20)  NOT NULL,
  specialization VARCHAR(100) NOT NULL,
  PRIMARY KEY (barber_id),
  UNIQUE KEY uq_barbers_full_name (full_name),
  CONSTRAINT chk_barbers_name CHECK (CHAR_LENGTH(full_name) >= 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
  service_id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name             VARCHAR(100)  NOT NULL,
  price            DECIMAL(10,2) NOT NULL,
  duration_minutes INT UNSIGNED  NOT NULL,
  PRIMARY KEY (service_id),
  UNIQUE KEY uq_services_name (name),
  CONSTRAINT chk_services_price CHECK (price > 0),
  CONSTRAINT chk_services_duration CHECK (duration_minutes BETWEEN 5 AND 240)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE appointments (
  appointment_id   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_name      VARCHAR(100) NOT NULL,
  client_phone     VARCHAR(20)  NOT NULL,
  barber_id        INT UNSIGNED NOT NULL,
  service_id       INT UNSIGNED NOT NULL,
  appointment_time DATETIME     NOT NULL,
  status           ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  PRIMARY KEY (appointment_id),
  KEY idx_appt_barber_time (barber_id, appointment_time),
  KEY idx_appt_service (service_id),
  KEY idx_appt_client (client_name),
  KEY idx_appt_status (status),
  KEY idx_appt_time (appointment_time),
  CONSTRAINT fk_appt_barber  FOREIGN KEY (barber_id)  REFERENCES barbers  (barber_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_appt_service FOREIGN KEY (service_id) REFERENCES services (service_id)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT chk_appt_client_name CHECK (CHAR_LENGTH(client_name) >= 2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
