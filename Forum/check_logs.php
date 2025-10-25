<?php
// Show recent error log entries
echo "<h2>Recent PHP Error Log Entries</h2>";

// Try common error log locations
$possibleLogs = [
    '/var/log/php_errors.log',
    '/var/log/apache2/error.log',
    '/var/log/nginx/error.log',
    '/opt/homebrew/var/log/php-fpm.log',
    '/usr/local/var/log/php-fpm.log',
    ini_get('error_log'),
    '/tmp/php_errors.log'
];

$found = false;
foreach ($possibleLogs as $logFile) {
    if ($logFile && file_exists($logFile) && is_readable($logFile)) {
        echo "<h3>Log file: $logFile</h3>";
        echo "<pre>";
        echo htmlspecialchars(tail($logFile, 50));
        echo "</pre>";
        $found = true;
    }
}

if (!$found) {
    echo "No readable error log files found. Trying to enable logging...<br>";
    
    // Try to enable error logging to a file
    ini_set('log_errors', 1);
    ini_set('error_log', __DIR__ . '/debug_errors.log');
    
    error_log("Test error log entry - " . date('Y-m-d H:i:s'));
    
    echo "Error logging enabled to: " . __DIR__ . '/debug_errors.log<br>';
    echo "Current error_log setting: " . ini_get('error_log') . "<br>";
    echo "Log errors enabled: " . (ini_get('log_errors') ? 'Yes' : 'No') . "<br>";
}

function tail($file, $lines = 20) {
    $handle = fopen($file, "r");
    if (!$handle) return '';
    
    $linecounter = $lines;
    $pos = -2;
    $t = '';
    
    while ($linecounter > 0) {
        fseek($handle, $pos, SEEK_END);
        $char = fgetc($handle);
        if ($char == "\n") {
            $linecounter--;
        }
        $t = $char . $t;
        $pos--;
    }
    
    fclose($handle);
    return $t;
}
?>