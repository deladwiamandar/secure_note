-- Database dump: Secure Notes
-- Import file ini melalui phpMyAdmin atau MySQL CLI.

CREATE DATABASE IF NOT EXISTS secure_notes
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE secure_notes;

DROP TABLE IF EXISTS notes;

CREATE TABLE notes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title_encrypted LONGTEXT NOT NULL,
    content_encrypted LONGTEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;
