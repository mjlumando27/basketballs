<?php
// Basketball League Management System Configuration

// Database configuration - update these for your local MySQL in XAMPP
define('DB_HOST', 'localhost');
define('DB_NAME', 'basketball');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('APP_NAME', 'Basketball League Management');
define('BASE_URL', '/basketball');

// File uploads (ensure the directory is writable by Apache)
define('UPLOAD_DIR', __DIR__ . '/../public/uploads');
define('UPLOAD_URL', BASE_URL . '/public/uploads');

// Security settings
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);

// Application paths
define('ROOT_PATH', dirname(__DIR__));
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('LIB_PATH', ROOT_PATH . '/lib');

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set timezone
date_default_timezone_set('America/New_York');