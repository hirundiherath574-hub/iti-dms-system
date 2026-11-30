-- ITI DMS schema + seed data (MySQL 5.7+ / MariaDB 10.3+)
CREATE DATABASE IF NOT EXISTS iti_dms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE iti_dms;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','staff','viewer') NOT NULL DEFAULT 'staff',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  failed_attempts INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  retention_years SMALLINT NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ref_no VARCHAR(30) NOT NULL UNIQUE,
  title VARCHAR(255) NOT NULL,
  description TEXT NULL,
  category_id INT NULL,
  owner_id INT NOT NULL,
  doc_date DATE NOT NULL,
  confidentiality ENUM('public','internal','confidential') NOT NULL DEFAULT 'internal',
  status ENUM('active','archived') NOT NULL DEFAULT 'active',
  current_version INT NOT NULL DEFAULT 1,
  is_deleted TINYINT(1) NOT NULL DEFAULT 0,
  deleted_at DATETIME NULL,
  deleted_by INT NULL,
  archived_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX (category_id), INDEX (owner_id), INDEX (doc_date), INDEX (is_deleted, status), INDEX (title),
  FOREIGN KEY (category_id) REFERENCES categories(id),
  FOREIGN KEY (owner_id) REFERENCES users(id),
  FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE document_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  document_id INT NOT NULL,
  version_no INT NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_path VARCHAR(255) NOT NULL,
  mime VARCHAR(100) NOT NULL,
  size BIGINT NOT NULL,
  file_hash CHAR(64) NOT NULL,
  uploaded_by INT NOT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  note VARCHAR(255) NULL,
  UNIQUE KEY uq_doc_ver (document_id, version_no),
  INDEX (file_hash),
  FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE CASCADE,
  FOREIGN KEY (uploaded_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE file_tracking (
  id INT AUTO_INCREMENT PRIMARY KEY,
  document_id INT NULL,
  file_title VARCHAR(255) NOT NULL,
  physical_ref VARCHAR(100) NULL,
  issued_to INT NOT NULL,
  issued_by INT NOT NULL,
  issued_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  due_date DATE NULL,
  returned_at DATETIME NULL,
  received_by INT NULL,
  issue_notes TEXT NULL,
  return_notes TEXT NULL,
  INDEX (returned_at, due_date),
  FOREIGN KEY (document_id) REFERENCES documents(id) ON DELETE SET NULL,
  FOREIGN KEY (issued_to) REFERENCES users(id),
  FOREIGN KEY (issued_by) REFERENCES users(id),
  FOREIGN KEY (received_by) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE activity_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  username VARCHAR(50) NULL,
  action VARCHAR(50) NOT NULL,
  entity VARCHAR(50) NULL,
  entity_id INT NULL,
  details VARCHAR(500) NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id), INDEX (action), INDEX (created_at)
) ENGINE=InnoDB;

-- Seed categories (retention_years: 0 = permanent)
INSERT INTO categories (name, retention_years) VALUES
 ('Administration', 10), ('Finance & Accounts', 7), ('Examinations', 0), ('Student Records', 0),
 ('Staff / HR', 10), ('Procurement', 7), ('Curriculum & Training', 5), ('Correspondence', 3);

-- Default admin:  username = admin   password = Admin@123   (must be changed at first login)
INSERT INTO users (username, full_name, email, password_hash, role, must_change_password)
VALUES ('admin', 'System Administrator', NULL,
 '$6$AckwWhnelwoFyXCc$fVzUcMaSw0xo0tRQo6mgWnwgdYb4TKZpVVID0.Qda.SmsaKEqA/QoadLBJyL5qM2xxceDSV5mkwleE3xWBQua1', 'admin', 1);
