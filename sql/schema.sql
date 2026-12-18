-- CampusConnect database schema (MySQL 8.x, InnoDB, utf8mb4)
-- Run:  mysql -u root -p < sql/schema.sql
-- Safe to run again: existing tables and data are kept.

CREATE DATABASE IF NOT EXISTS campusconnect
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE campusconnect;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------- Lost & Found

CREATE TABLE IF NOT EXISTS item_reports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    report_type ENUM('Lost', 'Found') NOT NULL,
    item_name VARCHAR(120) NOT NULL,
    category VARCHAR(60) NOT NULL,
    description TEXT NOT NULL,
    location VARCHAR(180) NOT NULL,
    event_date DATE NOT NULL,
    photo_path VARCHAR(255) DEFAULT NULL,
    status ENUM('Pending', 'Approved', 'Rejected', 'Resolved')
        NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reports_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    INDEX idx_report_browse (status, report_type, category),
    INDEX idx_report_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS claims (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_report_id INT UNSIGNED NOT NULL,
    claimant_user_id INT UNSIGNED NOT NULL,
    claim_message TEXT NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected')
        NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_claim_item
        FOREIGN KEY (item_report_id) REFERENCES item_reports(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_claim_user
        FOREIGN KEY (claimant_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    -- One claim per student per item.
    UNIQUE KEY uq_claim_once (item_report_id, claimant_user_id),
    INDEX idx_claim_item (item_report_id),
    INDEX idx_claim_user (claimant_user_id)
) ENGINE=InnoDB;

-- -------------------------------------------------------------------- Bio-data

CREATE TABLE IF NOT EXISTS biodata (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(100) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    dob DATE NOT NULL,
    gender ENUM('Female', 'Male', 'Other', 'Prefer not to say') NOT NULL,
    father_name VARCHAR(100) DEFAULT NULL,
    mother_name VARCHAR(100) DEFAULT NULL,
    nationality VARCHAR(60) DEFAULT NULL,
    languages VARCHAR(200) DEFAULT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150) NOT NULL,
    address VARCHAR(400) NOT NULL,
    objective TEXT,
    skills TEXT,
    experience TEXT,
    hobbies VARCHAR(400) DEFAULT NULL,
    photo_path VARCHAR(255) DEFAULT NULL,
    -- Customization: PHP only ever stores values from fixed lists here.
    template VARCHAR(20) NOT NULL DEFAULT 'classic',
    font_family VARCHAR(30) NOT NULL DEFAULT 'Helvetica',
    font_size TINYINT UNSIGNED NOT NULL DEFAULT 11,
    heading_color CHAR(7) NOT NULL DEFAULT '#1f4e5f',
    text_color CHAR(7) NOT NULL DEFAULT '#222222',
    photo_position ENUM('left', 'right') NOT NULL DEFAULT 'right',
    line_spacing DECIMAL(2,1) NOT NULL DEFAULT 1.4,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_biodata_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    INDEX idx_biodata_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS biodata_education (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    biodata_id INT UNSIGNED NOT NULL,
    qualification VARCHAR(100) NOT NULL,
    institution VARCHAR(150) NOT NULL,
    board VARCHAR(100) DEFAULT NULL,
    year VARCHAR(20) DEFAULT NULL,
    score VARCHAR(30) DEFAULT NULL,
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
    CONSTRAINT fk_education_biodata
        FOREIGN KEY (biodata_id) REFERENCES biodata(id)
        ON DELETE CASCADE,
    INDEX idx_education_biodata (biodata_id, sort_order)
) ENGINE=InnoDB;
