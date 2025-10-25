<?php
// Diagnostic version of analytics.php - helps identify the issue
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$diagnostic = [
    'php_version' => PHP_VERSION,
    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'unknown',
    'request_method' => $_SERVER['REQUEST_METHOD'],
    'pdo_available' => class_exists('PDO'),
    'pdo_mysql_available' => false,
    'database_connection' => false,
    'tables_created' => false,
    'error' => null
];

try {
    // Check PDO MySQL driver
    $diagnostic['pdo_mysql_available'] = in_array('mysql', PDO::getAvailableDrivers());

    if (!$diagnostic['pdo_mysql_available']) {
        throw new Exception('PDO MySQL driver not available');
    }

    // Database configuration - UPDATE THESE VALUES FOR YOUR SERVER
    $host = 'localhost';
    $dbname = 'railradar'; // Update this to your actual database name
    $username = 'root'; // Update this to your database username
    $password = ''; // Update this to your database password

    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $diagnostic['database_connection'] = true;

    // Test query
    $pdo->query('SELECT 1');

    // Check if tables exist
    $tablesExist = $pdo->query("SHOW TABLES LIKE 'railradarv2_user_sessions'")->rowCount() > 0;
    $diagnostic['tables_exist'] = $tablesExist;

    if (!$tablesExist) {
        // Create tables
        $createSessionsTable = "
            CREATE TABLE IF NOT EXISTS railradarv2_user_sessions (
                session_id VARCHAR(32) PRIMARY KEY,
                ip_address VARCHAR(45) NOT NULL,
                user_agent TEXT,
                device_type ENUM('desktop', 'mobile', 'tablet') DEFAULT 'desktop',
                browser_name VARCHAR(50),
                browser_version VARCHAR(20),
                os_name VARCHAR(50),
                os_version VARCHAR(20),
                screen_resolution VARCHAR(20),
                viewport_size VARCHAR(20),
                timezone VARCHAR(50),
                language VARCHAR(10),
                referrer_url TEXT,
                page_url TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                last_activity TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_created_at (created_at),
                INDEX idx_ip_address (ip_address)
            )";

        $createEventsTable = "
            CREATE TABLE IF NOT EXISTS railradarv2_user_events (
                id INT AUTO_INCREMENT PRIMARY KEY,
                session_id VARCHAR(32) NOT NULL,
                event_type ENUM('page_load', 'click', 'search', 'scroll', 'touch', 'form_submit', 'modal_open', 'modal_close', 'train_select', 'route_view', 'loco_info_view', 'loco_info_update', 'panel_open', 'tab_switch', 'search_input', 'scroll_stop', 'javascript_error', 'promise_rejection', 'page_performance') NOT NULL,
                event_data JSON,
                page_url VARCHAR(500),
                timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_session_id (session_id),
                INDEX idx_event_type (event_type),
                INDEX idx_timestamp (timestamp),
                FOREIGN KEY (session_id) REFERENCES railradarv2_user_sessions(session_id) ON DELETE CASCADE
            )";

        $pdo->exec($createSessionsTable);
        $pdo->exec($createEventsTable);
        $diagnostic['tables_created'] = true;
    }

    $diagnostic['status'] = 'success';

} catch(Exception $e) {
    $diagnostic['status'] = 'error';
    $diagnostic['error'] = $e->getMessage();
    $diagnostic['error_code'] = $e->getCode();
    http_response_code(500);
}

echo json_encode($diagnostic, JSON_PRETTY_PRINT);
?>