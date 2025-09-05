<?php
// Basic configuration for AdoptEase

// Database credentials
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'adoptease');

// Base URL to the public directory (no trailing slash)
define('APP_BASE_URL', 'http://localhost/Demo/public');

// Session settings
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');
// For HTTPS in production:
// ini_set('session.cookie_secure', 1);

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

date_default_timezone_set('Asia/Dhaka');


