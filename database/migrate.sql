-- Migration script to update existing database
USE adoptease;

-- Add agency_id column if it doesn't exist
ALTER TABLE children ADD COLUMN IF NOT EXISTS agency_id INT NULL;

-- Add foreign key constraint if it doesn't exist
SET @constraint_exists = (
    SELECT COUNT(*)
    FROM information_schema.TABLE_CONSTRAINTS
    WHERE CONSTRAINT_SCHEMA = 'adoptease'
    AND TABLE_NAME = 'children'
    AND CONSTRAINT_NAME = 'fk_child_agency'
);

SET @sql = IF(@constraint_exists = 0,
    'ALTER TABLE children ADD CONSTRAINT fk_child_agency FOREIGN KEY (agency_id) REFERENCES users(id) ON DELETE SET NULL',
    'SELECT "Foreign key constraint already exists" as message'
);

PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Update existing children to have agency_id = 2 (Sunrise Orphanage)
UPDATE children SET agency_id = 2 WHERE agency_id IS NULL;

-- Verify the update
SELECT id, name, agency_id, status FROM children;

-- Add notifications table if it doesn't exist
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

-- Update applications table for new document structure
ALTER TABLE applications 
ADD COLUMN declaration_accepted BOOLEAN NOT NULL DEFAULT FALSE AFTER message;

-- Add home study scheduling fields
ALTER TABLE applications 
ADD COLUMN home_study_date DATE NULL AFTER declaration_accepted;

ALTER TABLE applications 
ADD COLUMN home_study_time TIME NULL AFTER home_study_date;

ALTER TABLE applications 
ADD COLUMN home_study_notes TEXT NULL AFTER home_study_time;

-- Add registration certificate field for agencies
ALTER TABLE users 
ADD COLUMN registration_certificate VARCHAR(255) NULL AFTER role;

-- Add agency approval fields
ALTER TABLE users 
ADD COLUMN agency_status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending' AFTER registration_certificate;

ALTER TABLE users 
ADD COLUMN admin_notes TEXT NULL AFTER agency_status;

ALTER TABLE users 
ADD COLUMN approved_at DATETIME NULL AFTER admin_notes;

ALTER TABLE users 
ADD COLUMN approved_by INT NULL AFTER approved_at;

-- Add foreign key constraint for approved_by
ALTER TABLE users 
ADD CONSTRAINT fk_user_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;

-- Update existing agencies to approved status
UPDATE users SET agency_status = 'approved' WHERE role = 'agency';

-- Update admin password to correct hash
UPDATE users 
SET password_hash = '$2y$10$9qh0wUPOFLZMTDsT.Jc3DeLH3DC9tZOysy4TdCKxyu/XdpSbFf7xm' 
WHERE email = 'admin@adoptease.local';

-- Drop the old document column if it exists
ALTER TABLE applications 
DROP COLUMN IF EXISTS document;

-- Add application_documents table if it doesn't exist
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

-- Update or create agency user with correct password
INSERT INTO users (name, email, password_hash, role, created_at)
VALUES (
  'Sunrise Orphanage',
  'agency@adoptease.local',
  '$2y$10$uSon1bBCsHac9GZ9r/nfhu/O2ypwF5XMuRWa3sFg5ied3X9ev.hJC',
  'agency',
  NOW()
) ON DUPLICATE KEY UPDATE 
  password_hash = '$2y$10$uSon1bBCsHac9GZ9r/nfhu/O2ypwF5XMuRWa3sFg5ied3X9ev.hJC',
  updated_at = NOW();
