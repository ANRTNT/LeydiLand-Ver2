<?php
/**
 * LeydiLand (لیدیلند) Configuration
 * Compatible with ParsPack Shared/Cloud PHP Hosting (MySQL) and Local Development (JSON fallback).
 */

define('APP_NAME_FA', 'لیدیلند۸۶۶');
define('APP_NAME_EN', 'LeydiLand866');
define('APP_TAGLINE', 'فروشگاه تخصصی پوشاک اسپورت و استایل مینیمال');
define('BASE_PATH', dirname(__DIR__));
define('STORAGE_PATH', BASE_PATH . '/storage');
define('UPLOAD_PATH', BASE_PATH . '/assets/images/uploads');

// Dynamically detect base URL (including reverse proxies like Render)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
$scheme = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost:8080';
define('BASE_URL', $scheme . '://' . $host);

// Database Configuration
// For ParsPack production: set DB_DRIVER to 'mysql' and fill in your cPanel/DirectAdmin MySQL credentials.
// If DB_DRIVER is 'auto', it uses MySQL when pdo_mysql + credentials work, otherwise uses local JSON storage.
define('DB_DRIVER', getenv('LEYDILAND_DB_DRIVER') ?: 'auto'); // 'auto' | 'mysql' | 'json'
define('DB_HOST', getenv('LEYDILAND_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('LEYDILAND_DB_NAME') ?: 'leydiland_db');
define('DB_USER', getenv('LEYDILAND_DB_USER') ?: 'root');
define('DB_PASS', getenv('LEYDILAND_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// Default Admin Seed Credentials (change immediately after first login in production!)
define('DEFAULT_ADMIN_USERNAME', 'leydiland_mgr');
define('DEFAULT_ADMIN_MOBILE', '09120000000');
define('DEFAULT_ADMIN_PASSWORD', 'LeydiAdmin@2026');

// OTP & Security
define('OTP_EXPIRY_SECONDS', 120);
define('OTP_MAX_ATTEMPTS', 5);
define('LOW_STOCK_DEFAULT', 3);
