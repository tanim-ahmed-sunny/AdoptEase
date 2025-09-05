# Database Migration Guide

## New Application Document System

The application system has been enhanced to support categorized file uploads and better document management.

### Changes Made:

1. **Applications Table Updates:**
   - Removed `document` column (single file)
   - Added `declaration_accepted` boolean column

2. **New Table: `application_documents`**
   - Supports multiple files per application
   - Categorized uploads (personal_info, financial_proof, legal_documents, application_files)
   - Tracks original filename, file size, and MIME type

### Migration Steps:

1. **Run the migration script:**
   ```sql
   -- Execute the commands in database/migrate.sql
   ```

2. **Or manually run these commands:**
   ```sql
   -- Add declaration_accepted column
   ALTER TABLE applications 
   ADD COLUMN declaration_accepted BOOLEAN NOT NULL DEFAULT FALSE AFTER message;
   
   -- Drop old document column
   ALTER TABLE applications 
   DROP COLUMN IF EXISTS document;
   
   -- Create new documents table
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
   ```

### File Upload Categories:

- **Personal Info:** NID, passport-size photos, marriage certificate
- **Financial Proof:** Bank statements, salary certificates  
- **Legal Documents:** Police clearance, affidavits
- **Application Files:** Filled adoption/guardianship forms

### Supported File Types:
- PDF files
- JPG/JPEG images
- PNG images
- Maximum file size: 5MB per file

### Directory Structure:
```
public/uploads/
├── photos/          # Child photos
└── documents/       # Application documents
```

### Notes:
- Existing applications will show "No documents uploaded"
- New applications will support the enhanced document system
- Agencies can view all uploaded documents in categorized format
- Parents can see their uploaded documents in their profile
