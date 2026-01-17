<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'casino_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Site Configuration
define('SITE_NAME', 'Royal Casino');
define('SITE_URL', 'http://localhost/Nika_Melkoniani');

// Starting balance for new users
define('STARTING_BALANCE', 1000);

// Session configuration
session_start();

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
