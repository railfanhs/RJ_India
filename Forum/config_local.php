<?php
/**
 * LOCAL TESTING Configuration
 * Use this for local development, then switch back to production
 */

// Uncomment for LOCAL testing (requires XAMPP/MAMP)
/*
define('DB_HOST', 'localhost');
define('DB_NAME', 'railjournal_local');  
define('DB_USER', 'root');
define('DB_PASS', '');
*/

// Production database (current)
define('DB_HOST', 'srv1648.hstgr.io');
define('DB_NAME', 'u975532886_newsportal');  
define('DB_USER', 'u975532886_newsportal');
define('DB_PASS', 'Newsportal@123');

// Rest of config remains the same...
define('SMTP_HOST', 'smtp.hostinger.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'verification@railjournal.in');
define('SMTP_PASS', 'Marshallmatherslp@2');
define('SMTP_FROM_EMAIL', 'verification@railjournal.in');
define('SMTP_FROM_NAME', 'RailJournal');

define('JWT_SECRET', 'railjournal_super_secret_key_2025');
define('CSRF_SECRET', 'csrf_secret_railjournal_2025');

if (!function_exists('resolveAppUrl')) {
	function resolveAppUrl(): string
	{
		$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ||
			(isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
			(isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

		$scheme = $isHttps ? 'https' : 'http';
		$host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');

		$scriptName = $_SERVER['SCRIPT_NAME'] ?? ($_SERVER['PHP_SELF'] ?? '');
		$baseDir = str_replace('\\', '/', dirname($scriptName));

		if ($baseDir === '/' || $baseDir === '.') {
			$baseDir = '';
		}

		return rtrim($scheme . '://' . $host . $baseDir, '/');
	}
}

define('APP_NAME', 'RailJournal');
define('APP_URL', resolveAppUrl());
define('TIMEZONE', 'Asia/Kolkata');

define('UPLOAD_DIR', __DIR__ . '/uploads');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);
define('ALLOWED_MIME_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

define('POSTS_PER_PAGE', 20);

date_default_timezone_set(TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', 1);

ini_set('session.cookie_httponly', 1);
ini_set('session.cookie_secure', 1);
ini_set('session.cookie_samesite', 'Strict');

session_start();
?>