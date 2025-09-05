-- AdoptEase Schema (MySQL)
CREATE DATABASE IF NOT EXISTS adoptease CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE adoptease;

-- Users: prospective parents and admins
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','parent','agency') NOT NULL DEFAULT 'parent',
  registration_certificate VARCHAR(255) NULL,
  agency_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  admin_notes TEXT NULL,
  approved_at DATETIME NULL,
  approved_by INT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  CONSTRAINT fk_user_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Children profiles
CREATE TABLE IF NOT EXISTS children (
  id INT AUTO_INCREMENT PRIMARY KEY,
  agency_id INT NULL,
  name VARCHAR(100) NOT NULL,
  gender ENUM('male','female','other') NOT NULL,
  age INT NOT NULL,
  location VARCHAR(120) NOT NULL,
  background TEXT NULL,
  photo VARCHAR(255) NULL,
  status ENUM('available','matched','adopted') NOT NULL DEFAULT 'available',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  CONSTRAINT fk_child_agency FOREIGN KEY (agency_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Adoption applications
CREATE TABLE IF NOT EXISTS applications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  child_id INT NOT NULL,
  message TEXT NULL,
  status ENUM('submitted','under_review','approved','rejected') NOT NULL DEFAULT 'submitted',
  declaration_accepted BOOLEAN NOT NULL DEFAULT FALSE,
  home_study_date DATE NULL,
  home_study_time TIME NULL,
  home_study_notes TEXT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  CONSTRAINT fk_app_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_app_child FOREIGN KEY (child_id) REFERENCES children(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Application documents (multiple files per category)
CREATE TABLE IF NOT EXISTS application_documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  application_id INT NOT NULL,
  category ENUM('personal_info','financial_proof','legal_documents','application_files') NOT NULL,
  filename VARCHAR(255) NOT NULL,
  original_filename VARCHAR(255) NOT NULL,
  file_size INT NOT NULL,
  mime_type VARCHAR(100) NOT NULL,
  uploaded_at DATETIME NOT NULL,
  CONSTRAINT fk_doc_application FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Notifications for users
CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  type ENUM('info','success','warning','error') NOT NULL DEFAULT 'info',
  is_read BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Contact messages from the contact form
CREATE TABLE IF NOT EXISTS contact_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL,
  phone VARCHAR(20),
  subject VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status ENUM('new', 'read', 'replied') DEFAULT 'new'
) ENGINE=InnoDB;

-- Seed admin user (password: Admin@12345)
INSERT INTO users (name, email, password_hash, role, created_at)
VALUES (
  'Administrator',
  'admin@adoptease.local',
  '$2y$10$9qh0wUPOFLZMTDsT.Jc3DeLH3DC9tZOysy4TdCKxyu/XdpSbFf7xm',
  'admin',
  NOW()
) ON DUPLICATE KEY UPDATE email = email;

-- Seed agency user (password: Agency@12345)
INSERT INTO users (name, email, password_hash, role, created_at)
VALUES (
  'Sunrise Orphanage',
  'agency@adoptease.local',
  '$2y$10$uSon1bBCsHac9GZ9r/nfhu/O2ypwF5XMuRWa3sFg5ied3X9ev.hJC',
  'agency',
  NOW()
) ON DUPLICATE KEY UPDATE email = email;

-- Seed children (now with agency_id)
INSERT INTO children (agency_id, name, gender, age, location, background, photo, status, created_at)
VALUES
(2, 'Ayesha', 'female', 5, 'Dhaka', 'Loves drawing and animals', NULL, 'available', NOW()),
(2, 'Rafi', 'male', 7, 'Chattogram', 'Curious and energetic', NULL, 'available', NOW()),
(2, 'Nayem', 'male', 4, 'Sylhet', 'Shy at first, warms up quickly', NULL, 'matched', NOW());
