<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight OPTIONS request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// Database configuration - UPDATED WITH YOUR CREDENTIALS
$host = 'localhost';
$dbname = 'u975532886_newsportal';
$username = 'u975532886_newsportal';
$password = 'Newsportal@123';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Test the connection
    $pdo->query('SELECT 1');

    // Check if tables exist, create them if they don't
    $tablesExist = $pdo->query("SHOW TABLES LIKE 'railradarv2_user_sessions'")->rowCount() > 0;

    if (!$tablesExist) {
        // Create tables if they don't exist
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
    }

} catch(PDOException $e) {
    error_log('Database setup failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database setup failed',
        'details' => $e->getMessage()
    ]);
    exit;
}

// Get client IP address
function getClientIP() {
    $ip = '';
    if (isset($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_X_FORWARDED'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED'];
    } elseif (isset($_SERVER['HTTP_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_FORWARDED_FOR'];
    } elseif (isset($_SERVER['HTTP_FORWARDED'])) {
        $ip = $_SERVER['HTTP_FORWARDED'];
    } elseif (isset($_SERVER['REMOTE_ADDR'])) {
        $ip = $_SERVER['REMOTE_ADDR'];
    }
    return $ip;
}

// Parse user agent for device/browser info
function parseUserAgent($userAgent) {
    $browser = 'Unknown';
    $browserVersion = '';
    $os = 'Unknown';
    $osVersion = '';

    // Browser detection
    if (preg_match('/Chrome\/([0-9.]+)/', $userAgent, $matches)) {
        $browser = 'Chrome';
        $browserVersion = $matches[1];
    } elseif (preg_match('/Firefox\/([0-9.]+)/', $userAgent, $matches)) {
        $browser = 'Firefox';
        $browserVersion = $matches[1];
    } elseif (preg_match('/Safari\/([0-9.]+)/', $userAgent, $matches) && !preg_match('/Chrome/', $userAgent)) {
        $browser = 'Safari';
        $browserVersion = $matches[1];
    } elseif (preg_match('/Edge\/([0-9.]+)/', $userAgent, $matches)) {
        $browser = 'Edge';
        $browserVersion = $matches[1];
    } elseif (preg_match('/MSIE ([0-9.]+)/', $userAgent, $matches)) {
        $browser = 'Internet Explorer';
        $browserVersion = $matches[1];
    }

    // OS detection
    if (preg_match('/Windows NT ([0-9.]+)/', $userAgent, $matches)) {
        $os = 'Windows';
        $osVersion = $matches[1];
    } elseif (preg_match('/Mac OS X ([0-9_]+)/', $userAgent, $matches)) {
        $os = 'macOS';
        $osVersion = str_replace('_', '.', $matches[1]);
    } elseif (preg_match('/Linux/', $userAgent)) {
        $os = 'Linux';
    } elseif (preg_match('/Android ([0-9.]+)/', $userAgent, $matches)) {
        $os = 'Android';
        $osVersion = $matches[1];
    } elseif (preg_match('/iPhone|iPad|iPod/', $userAgent)) {
        $os = 'iOS';
        if (preg_match('/OS ([0-9_]+)/', $userAgent, $matches)) {
            $osVersion = str_replace('_', '.', $matches[1]);
        }
    }

    return [
        'browser' => $browser,
        'browser_version' => $browserVersion,
        'os' => $os,
        'os_version' => $osVersion
    ];
}

// Determine device type
function getDeviceType($userAgent) {
    if (preg_match('/Mobile|Android|iPhone|iPad|iPod/', $userAgent)) {
        if (preg_match('/iPad/', $userAgent)) {
            return 'tablet';
        }
        return 'mobile';
    }
    return 'desktop';
}

$method = $_SERVER['REQUEST_METHOD'];
$response = ['success' => false];

if ($method === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);

    if (!$input) {
        $response['error'] = 'Invalid JSON input';
        echo json_encode($response);
        exit;
    }

    $action = $input['action'] ?? '';

    if ($action === 'create_session') {
        // Create new session
        $sessionId = $input['session_id'] ?? '';
        $userAgent = $input['user_agent'] ?? '';
        $screenResolution = $input['screen_resolution'] ?? '';
        $viewportSize = $input['viewport_size'] ?? '';
        $timezone = $input['timezone'] ?? '';
        $language = $input['language'] ?? '';
        $referrerUrl = $input['referrer_url'] ?? '';
        $pageUrl = $input['page_url'] ?? '';

        if (empty($sessionId) || empty($userAgent)) {
            $response['error'] = 'Missing required session data';
            echo json_encode($response);
            exit;
        }

        $ip = getClientIP();
        $deviceType = getDeviceType($userAgent);
        $parsedUA = parseUserAgent($userAgent);

        try {
            $stmt = $pdo->prepare("
                INSERT INTO railradarv2_user_sessions
                (session_id, ip_address, user_agent, device_type, browser_name, browser_version,
                 os_name, os_version, screen_resolution, viewport_size, timezone, language,
                 referrer_url, page_url)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                last_activity = CURRENT_TIMESTAMP
            ");

            $stmt->execute([
                $sessionId,
                $ip,
                $userAgent,
                $deviceType,
                $parsedUA['browser'],
                $parsedUA['browser_version'],
                $parsedUA['os'],
                $parsedUA['os_version'],
                $screenResolution,
                $viewportSize,
                $timezone,
                $language,
                $referrerUrl,
                $pageUrl
            ]);

            $response['success'] = true;
            $response['session_id'] = $sessionId;

        } catch(PDOException $e) {
            $response['error'] = 'Failed to create session: ' . $e->getMessage();
        }

    } elseif ($action === 'log_event') {
        // Log user event
        $sessionId = $input['session_id'] ?? '';
        $eventType = $input['event_type'] ?? '';
        $eventData = $input['event_data'] ?? [];
        $pageUrl = $input['page_url'] ?? '';
        $timestampIst = $input['timestamp_ist'] ?? null;

        if (empty($sessionId) || empty($eventType)) {
            $response['error'] = 'Missing required event data';
            echo json_encode($response);
            exit;
        }

        try {
            $stmt = $pdo->prepare("
                INSERT INTO railradarv2_user_events
                (session_id, event_type, event_data, page_url, timestamp)
                VALUES (?, ?, ?, ?, ?)
            ");

            // Use provided IST timestamp or fallback to current time
            $timestamp = $timestampIst ? date('Y-m-d H:i:s', strtotime($timestampIst)) : date('Y-m-d H:i:s');

            $stmt->execute([
                $sessionId,
                $eventType,
                json_encode($eventData),
                $pageUrl,
                $timestamp
            ]);

            // Update session last activity
            $updateStmt = $pdo->prepare("
                UPDATE railradarv2_user_sessions
                SET last_activity = CURRENT_TIMESTAMP
                WHERE session_id = ?
            ");
            $updateStmt->execute([$sessionId]);

            $response['success'] = true;

        } catch(PDOException $e) {
            $response['error'] = 'Failed to log event: ' . $e->getMessage();
        }

    } elseif ($action === 'batch_log_events') {
        // Log multiple events at once
        $events = $input['events'] ?? [];

        if (empty($events) || !is_array($events)) {
            $response['error'] = 'No events to log';
            echo json_encode($response);
            exit;
        }

        $successCount = 0;
        $errors = [];

        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO railradarv2_user_events
                (session_id, event_type, event_data, page_url, timestamp)
                VALUES (?, ?, ?, ?, ?)
            ");

            foreach ($events as $event) {
                $sessionId = $event['session_id'] ?? '';
                $eventType = $event['event_type'] ?? '';
                $eventData = $event['event_data'] ?? [];
                $pageUrl = $event['page_url'] ?? '';
                $timestampIst = $event['timestamp_ist'] ?? null;

                if (empty($sessionId) || empty($eventType)) {
                    $errors[] = 'Missing required data for event';
                    continue;
                }

                try {
                    // Use provided IST timestamp or fallback to current time
                    $timestamp = $timestampIst ? date('Y-m-d H:i:s', strtotime($timestampIst)) : date('Y-m-d H:i:s');

                    $stmt->execute([
                        $sessionId,
                        $eventType,
                        json_encode($eventData),
                        $pageUrl,
                        $timestamp
                    ]);
                    $successCount++;
                } catch(PDOException $e) {
                    $errors[] = 'Failed to log event: ' . $e->getMessage();
                }
            }

            // Update session last activity for the session
            if ($successCount > 0 && isset($events[0]['session_id'])) {
                $updateStmt = $pdo->prepare("
                    UPDATE railradarv2_user_sessions
                    SET last_activity = CURRENT_TIMESTAMP
                    WHERE session_id = ?
                ");
                $updateStmt->execute([$events[0]['session_id']]);
            }

            $pdo->commit();

            $response['success'] = true;
            $response['logged_count'] = $successCount;
            if (!empty($errors)) {
                $response['errors'] = $errors;
            }

        } catch(PDOException $e) {
            $pdo->rollBack();
            $response['error'] = 'Transaction failed: ' . $e->getMessage();
        }
    } else {
        $response['error'] = 'Invalid action';
    }
} else {
    $response['error'] = 'Method not allowed';
}

echo json_encode($response);
?>