<?php
// Application settings (one place to change them)

// Database (XAMPP default: user root, empty password)
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'dormitory_nhom6');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'Dormitory Management - Group 6');

// Project root folder on disk, e.g. D:\xampp2\htdocs\dormitory_nhom6
define('ROOT', dirname(__DIR__));

// URL of the public folder, e.g. /dormitory_nhom6/public
// Detected automatically so the same code works on every member's machine.
define('BASE_URL', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'));

// Billing (Module 4): unit prices used to build a monthly invoice
define('ELECTRICITY_PRICE', 3000);  // VND per kWh
define('WATER_PRICE', 15000);       // VND per m3

// Violations (Module 4): total points >= this value -> contract goes to 'under_review'
define('VIOLATION_THRESHOLD', 10);
