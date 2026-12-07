CREATE DATABASE IF NOT EXISTS campus_print_centre CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_print_centre;

CREATE TABLE IF NOT EXISTS Users (
  user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('requester','operator') NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS PrintRequests (
  request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_id INT UNSIGNED NOT NULL,
  document_title VARCHAR(180) NOT NULL,
  page_count INT UNSIGNED NOT NULL,
  copies INT UNSIGNED NOT NULL,
  print_mode ENUM('black_white','colour') NOT NULL,
  file_path VARCHAR(255) NOT NULL,
  status ENUM('pending','in_progress','ready') NOT NULL DEFAULT 'pending',
  delete_at DATETIME NULL DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_print_request_user FOREIGN KEY (requester_id) REFERENCES Users(user_id) ON UPDATE RESTRICT ON DELETE RESTRICT,
  INDEX idx_active_status (delete_at, status),
  INDEX idx_requester_active (requester_id, delete_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS ApiTokens (
  token_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES Users(user_id) ON UPDATE RESTRICT ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Exactly two preconfigured accounts. Run this seed once on an empty database.
INSERT INTO Users (full_name, username, password_hash, role) VALUES
('Campus Staff Requester', 'staff.requester', '$2y$12$G.GAPa.gbco7udv1gFBwDOYMb68c3F8fGCQ03wB2WyqwE/3oQEkbq', 'requester'),
('Campus Print Operator', 'print.operator', '$2y$12$AGHigwoQGvYhPaZyLyyByeBkGw8xJ54/W9bv35cDZfbtUy6y85Vf.', 'operator');
