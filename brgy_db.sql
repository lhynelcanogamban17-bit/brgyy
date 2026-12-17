-- =========================================================
-- Barangay Document Request System: FRESH DATABASE
--
-- WARNING: this deletes the existing barangay_simple_db and all of its data,
-- then creates it again with the tables, the document types and one staff account.
--
-- Import in phpMyAdmin (Import tab), or run in the SQL tab.
-- Default staff login: username admin / password admin123
-- (change this password after the first login)
-- =========================================================

DROP DATABASE IF EXISTS barangay_simple_db;
CREATE DATABASE barangay_simple_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE barangay_simple_db;

-- Staff accounts
CREATE TABLE staff (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    username      VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Documents the barangay issues
CREATE TABLE document_types (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name    VARCHAR(100) NOT NULL,
    fee     DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    min_age TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Requests submitted by residents (no account needed)
CREATE TABLE requests (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_no     VARCHAR(20) NOT NULL UNIQUE,
    full_name        VARCHAR(100) NOT NULL,
    birthdate        DATE NOT NULL,
    address          VARCHAR(255) NOT NULL,
    contact_no       VARCHAR(20) NULL,
    document_type_id INT UNSIGNED NOT NULL,
    purpose          VARCHAR(255) NOT NULL,
    appointment_date DATE NOT NULL,
    appointment_time VARCHAR(5) NOT NULL,
    status           ENUM('Pending', 'Approved', 'Ready for Release', 'Released', 'Rejected')
                     NOT NULL DEFAULT 'Pending',
    remarks          VARCHAR(255) NULL,
    or_number        VARCHAR(30) NULL UNIQUE,
    amount_paid      DECIMAL(10,2) NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_requests_type FOREIGN KEY (document_type_id) REFERENCES document_types(id),
    INDEX idx_slot (appointment_date, appointment_time),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- History of every status change (used for tracking)
CREATE TABLE request_logs (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    status     VARCHAR(30) NOT NULL,
    note       VARCHAR(255) NULL,
    staff_id   INT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_logs_request FOREIGN KEY (request_id) REFERENCES requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_logs_staff   FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Documents and fees
INSERT INTO document_types (name, fee, min_age) VALUES
('Barangay Clearance',       50.00, 18),
('Certificate of Residency', 30.00,  0),
('Certificate of Indigency',  0.00,  0),
('Business Clearance',      100.00, 18);

-- The only staff account: username admin, password admin123
INSERT INTO staff (full_name, username, password_hash) VALUES
('Staff Admin', 'admin', '$2y$12$vKK.H2XERc4vecxtibFjGOoLoERxlLmkcdeJERWkECHvGViAKp8aq');