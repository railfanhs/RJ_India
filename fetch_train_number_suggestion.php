<?php
// Set headers for JSON response
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // Allows cross-origin requests

// Initialize the output array
$output = ['ok' => false, 'suggestions' => [], 'message' => 'An error occurred.'];

// Get and sanitize the search query from the GET request
$query = isset($_GET['query']) ? trim(strtoupper($_GET['query'])) : '';

// Validate the query length
if (strlen($query) < 2) {
    $output['message'] = 'Query is too short. Please enter at least 2 characters.';
    echo json_encode($output);
    exit;
}

// Define the path to the JSON data file
$filePath = __DIR__ . '/cache/train_master.json';

// Check if the data file exists
if (!file_exists($filePath)) {
    $output['message'] = 'Train data source not found on the server.';
    http_response_code(500); // Internal Server Error
    echo json_encode($output);
    exit;
}

// Read the content of the JSON file
$jsonContent = file_get_contents($filePath);
$trainData = json_decode($jsonContent, true);

// Check for errors in JSON decoding
if (json_last_error() !== JSON_ERROR_NONE || !isset($trainData['data'])) {
    $output['message'] = 'Error reading or parsing train data.';
    http_response_code(500); // Internal Server Error
    echo json_encode($output);
    exit;
}

// Search for matching trains
$suggestions = [];
$count = 0;
$limit = 10; // Limit number of suggestions

foreach ($trainData['data'] as $trainNumber => $details) {
    // Skip non-numeric or short train numbers
    if (!ctype_digit($trainNumber) || strlen($trainNumber) < 5) {
        continue;
    }

    // Stop if limit reached
    if ($count >= $limit) break;

    // Match train number or name
    if (strpos($trainNumber, $query) === 0 || strpos(strtoupper($details['TRAIN_NAME']), $query) !== false) {
        // Exclude meta/header row
        if ($trainNumber !== "TRAIN_NUMBER") {
            $suggestions[] = [
                'number' => $trainNumber,
                'name' => $details['TRAIN_NAME']
            ];
            $count++;
        }
    }
}

// Prepare the final output
$output['ok'] = true;
$output['suggestions'] = $suggestions;
$output['message'] = count($suggestions) . ' suggestions found.';

// Return as JSON
echo json_encode($output);
?>
