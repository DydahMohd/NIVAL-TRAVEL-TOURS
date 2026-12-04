CREATE DATABASE IF NOT EXISTS nival_travel
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE nival_travel;

CREATE TABLE IF NOT EXISTS booking_inquiries (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  reference_code CHAR(14) NOT NULL,
  customer_name VARCHAR(120) NOT NULL,
  email VARCHAR(254) NOT NULL,
  destination VARCHAR(40) NOT NULL,
  traveller_count SMALLINT UNSIGNED NOT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  message TEXT NULL,
  status ENUM('new', 'contacted', 'confirmed', 'cancelled') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_booking_inquiries_reference (reference_code),
  KEY idx_booking_inquiries_status_created (status, created_at),
  KEY idx_booking_inquiries_email (email)
) ENGINE=InnoDB;
