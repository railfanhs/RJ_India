<?php
require_once 'config.php';
require_once 'Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$db = Database::getInstance();
$query = $_GET['q'] ?? '';

if (strlen($query) < 1) {
    echo json_encode([]);
    exit;
}

try {
    $query = strtoupper(trim($query));
    
    // Search stations by code or name
    $stations = $db->fetchAll(
        "SELECT Code as code, Name as name FROM all_stn 
         WHERE Code LIKE ? OR Name LIKE ? 
         ORDER BY 
           CASE WHEN Code = ? THEN 1
                WHEN Code LIKE ? THEN 2
                WHEN Name LIKE ? THEN 3
                ELSE 4 END,
           LENGTH(Code), Code
         LIMIT 10",
        [
            $query . '%',
            '%' . $query . '%',
            $query,
            $query . '%',
            $query . '%'
        ]
    );
    
    echo json_encode($stations);
    
} catch (Exception $e) {
    echo json_encode([]);
}
?>