<?php
require_once 'config.php';
require_once 'Database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$db = Database::getInstance();
$query = $_GET['q'] ?? '';

if (strlen($query) < 2) {
    echo json_encode([]);
    exit;
}

try {
    $query = trim($query);
    
    // Search trains by number or name
    $trains = $db->fetchAll(
        "SELECT TRAIN_NUMBER as train_number, TRAIN_NAME as train_name 
         FROM train_master 
         WHERE TRAIN_NUMBER LIKE ? OR TRAIN_NAME LIKE ? 
         ORDER BY 
           CASE WHEN TRAIN_NUMBER LIKE ? THEN 1
                WHEN TRAIN_NAME LIKE ? THEN 2
                ELSE 3 END,
           TRAIN_NUMBER
         LIMIT 10",
        [
            $query . '%',
            '%' . $query . '%',
            $query . '%',
            $query . '%'
        ]
    );
    
    echo json_encode($trains);
    
} catch (Exception $e) {
    echo json_encode([]);
}
?>