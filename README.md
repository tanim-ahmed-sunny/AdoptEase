## AdoptEase – Child Adoption Platform (PHP + MySQL)

### Prerequisites
- XAMPP (Apache + MySQL + PHP 8+)
- PHP extensions: mysqli, openssl, fileinfo, mbstring

### Quick Start (macOS XAMPP)
1. Place this folder at: `/Applications/XAMPP/xamppfiles/htdocs/Demo`
2. Start Apache and MySQL from XAMPP Control Panel.
3. Create database and tables:
   - Import `database/schema.sql` into MySQL (via phpMyAdmin or CLI).
4. Configure environment:
   - Copy `config/config.php` and set DB credentials and app URL if needed.
5. Visit `http://localhost/Demo/public/`.

### Default Admin
After seeding, login as admin:
- Email: admin@adoptease.local
- Password: Admin@12345

Change the password immediately after first login.

### Project Structure
```
Demo/
  config/
    config.php        # App config (DB creds, base URL, session settings)
    db.php            # Database connection (mysqli) + helpers
  database/
    schema.sql        # Tables + seed data
  lib/
    auth.php          # Login, register, logout, guards
    csrf.php          # CSRF token utilities
    helpers.php       # Common helpers (redirect, sanitize, flash, uploads)
  public/
    assets/
      css/styles.css
      js/main.js
    uploads/
      photos/.gitkeep
      documents/.gitkeep
    admin/
      index.php       # Dashboard & stats
      children.php    # List + delete children
      child_edit.php  # Create/Edit child profile
      applications.php# Review apps (approve/reject)
    includes/
      header.php
      footer.php
      navbar.php
    index.php         # Home page
    children.php      # Public listing + filters
    child.php         # Child detail
    register.php
    login.php
    logout.php
    apply.php         # Adoption application form
```

### Environment Configuration
Edit `config/config.php`:
```php
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'adoptease');
define('APP_BASE_URL', 'http://localhost/Demo/public');
```

### File Permissions
- Ensure `public/uploads/photos` and `public/uploads/documents` are writable by Apache.

### Security Notes
- Passwords are hashed with `password_hash`.
- All POST forms include CSRF tokens.
- Queries use prepared statements (mysqli).
- Basic input validation and sanitization are included.

### Bootstrap
- CDN used for Bootstrap 5. Prefer pinning versions in production.

### License
For demo/educational purposes. Review and harden before production use.


