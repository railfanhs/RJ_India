<?php

// Function to convert date format from YYYY-MM-DD to "j M y" (e.g., 5 Oct 25)
// This is to match the format in the live data.
function convertInputDate($dateString) {
    if (!$dateString) {
        return null;
    }
    $date = date_create_from_format('Y-m-d', $dateString);
    if (!$date) {
        return null;
    }
    // 'j' for day without leading zero, 'M' for short month name, 'y' for two-digit year
    return date_format($date, 'j M y');
}

// Set the content type to JSON for the response.
header('Content-Type: application/json');

// Get the search query and start date from the URL parameters.
$query = $_GET['query'] ?? '';
$startDate = $_GET['start_date'] ?? '';

// Basic validation for the query.
if (empty($query) || !ctype_digit($query) || strlen($query) > 5) {
    echo json_encode(['success' => false, 'message' => 'Invalid search query provided.']);
    exit;
}

// This script assumes 'fetch_new.php' is in the same directory and provides the live data feed.
// It uses file_get_contents to execute and get the output of the other PHP file.
$liveDataJson = @file_get_contents(__DIR__ . '/fetch_new.php');

if ($liveDataJson === false) {
    echo json_encode(['success' => false, 'message' => 'Server error: Could not fetch live train data.']);
    exit;
}

$liveData = json_decode($liveDataJson, true);

if (!$liveData || !isset($liveData['success']) || $liveData['success'] !== true || !isset($liveData['data']) || !is_array($liveData['data'])) {
    echo json_encode(['success' => false, 'message' => 'Server error: Invalid live data format received.']);
    exit;
}

$allTrains = $liveData['data'];
$finalMatch = null;

// --- Search Logic ---

// 1. First, attempt to find a match by Train Number.
$potentialMatches = array_filter($allTrains, function($train) use ($query) {
    return isset($train['Train_no']) && $train['Train_no'] === $query;
});

// If we found potential matches by train number, filter by date if provided.
if (!empty($potentialMatches)) {
    if ($startDate) {
        $formattedDate = convertInputDate($startDate);
        if ($formattedDate) {
            foreach ($potentialMatches as $train) {
                if (isset($train['Start_date']) && $train['Start_date'] === $formattedDate) {
                    $finalMatch = $train;
                    break; // Found the specific run for that date.
                }
            }
        }
    } else {
        // If no start date is provided, just use the first match found.
        $finalMatch = reset($potentialMatches);
    }
}

// 2. If no match was found by Train Number (or by date), fall back to searching by LocoNumber.
if ($finalMatch === null) {
    foreach ($allTrains as $train) {
        if (isset($train['LocoNumber']) && $train['LocoNumber'] === $query) {
            $finalMatch = $train;
            break; // Found a match by loco number.
        }
    }
}

// 3. Prepare and send the final JSON response.
if ($finalMatch !== null) {
    // A match was found, send success response with the train data.
    echo json_encode(['success' => true, 'data' => $finalMatch]);
} else {
    // No match was found by either method.
    echo json_encode(['success' => false, 'message' => 'Train not found for the specified date, or not currently running.']);
}

?>

