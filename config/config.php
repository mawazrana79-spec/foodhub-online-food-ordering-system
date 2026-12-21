<?php
/**
 * FoodHub - Online Food Ordering & Delivery System
 * Configuration file
 *
 * For InfinityFree: copy the values from
 * Control Panel -> MySQL Databases (host looks like sqlXXX.infinityfree.com)
 */

define('DB_HOST', getenv('FH_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('FH_DB_NAME') ?: 'foodhub');
define('DB_USER', getenv('FH_DB_USER') ?: 'root');
define('DB_PASS', getenv('FH_DB_PASS') ?: '');

define('APP_NAME', 'FoodHub');
define('CURRENCY', 'Rs. ');
define('TAX_RATE', 0.05);          // 5% GST on food
define('FREE_DELIVERY_ABOVE', 2000); // free delivery above this subtotal

date_default_timezone_set('Asia/Karachi');

// Auto-detect base URL so the app works in root or in a sub folder
$__script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$__script = preg_replace('#/(admin|rider|api)$#', '', $__script);
define('BASE_URL', rtrim($__script, '/'));

// Show errors only while developing
ini_set('display_errors', getenv('FH_DEBUG') ? '1' : '0');
error_reporting(E_ALL);
