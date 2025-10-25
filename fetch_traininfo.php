<?php
/**
 * ICMS Train Service → JSON (Current Position + ETA table)
 * - Accepts: ?trainNo=12345&start_date=21-Oct-25  (dd-Mon-yy)
 * - Defaults: trainNo=12398, date=27-May-2025
 * - Reads cookies from ../locolink/locolink/GPS/cookies.txt (if available)
 * - Filters ETA rows: keeps only those where STA or STD match `HH:MM DD-Mon` or `HH:MM DD-Mon*`
 */

declare(strict_types=1);

// --- Config / Defaults ---
$defaultTrainNo  = '12398';
$defaultApiDate  = '27-May-2025'; // Format: dd-Mon-YYYY (server expects dd-Mon-YYYY in posted fields)
date_default_timezone_set('Asia/Kolkata');

// --- Parameter Handling ---
$trainNo       = $defaultTrainNo;
$targetApiDate = $defaultApiDate;
$paramStatus   = [];

// Handle trainNo parameter
if (isset($_GET['trainNo'])) {
    $trainNoInput = trim((string)$_GET['trainNo']);
    if ($trainNoInput !== '') {
        $trainNo = $trainNoInput;
        $paramStatus['trainNo_source'] = 'URL';
    } else {
        $paramStatus['trainNo_source'] = 'default (URL param was empty)';
        error_log("Warning: 'trainNo' URL parameter was empty. Using default: $trainNo");
    }
} else {
    $paramStatus['trainNo_source'] = 'default (URL param not set)';
    error_log("Notice: 'trainNo' URL parameter not provided. Using default: $trainNo");
}

// Handle start_date parameter (expects dd-Mon-yy)
if (isset($_GET['start_date'])) {
    $startDateInput = trim((string)$_GET['start_date']);
    if ($startDateInput !== '') {
        $dateObj = DateTime::createFromFormat('d-M-y', $startDateInput);
        if ($dateObj && $dateObj->format('d-M-y') === $startDateInput) {
            // Server fields use dd-Mon-YYYY
            $targetApiDate = $dateObj->format('d-M-Y');
            $paramStatus['date_source'] = 'URL (formatted from ' . $startDateInput . ')';
        } else {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'error'   => 'Invalid Parameter',
                'message' => "Invalid 'start_date' format. Please use dd-Mon-yy (e.g., 26-May-25). Received: " . htmlspecialchars($startDateInput, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            exit;
        }
    } else {
        $paramStatus['date_source'] = 'default (URL param was empty)';
        error_log("Warning: 'start_date' URL parameter was empty. Using default date: $targetApiDate");
    }
} else {
    $paramStatus['date_source'] = 'default (URL param not set)';
    error_log("Notice: 'start_date' URL parameter not provided. Using default date: $targetApiDate");
}

error_log("Parameters used: trainNo=$trainNo, date=$targetApiDate ({$paramStatus['trainNo_source']}, {$paramStatus['date_source']})");

// --- Cookie File Setup ---
$cookieFilePath     = __DIR__ . '/../locolink/locolink/GPS/cookies.txt';
$resolvedCookiePath = realpath($cookieFilePath);
$cookieHeaderValue  = '';

if ($resolvedCookiePath && is_readable($resolvedCookiePath)) {
    $fileContent = file_get_contents($resolvedCookiePath);
    if ($fileContent !== false) {
        $cookieHeaderValue = trim($fileContent);
        if ($cookieHeaderValue === '') {
            error_log("Warning: Cookie file loaded but empty: $resolvedCookiePath");
        }
    } else {
        error_log("Error: Failed to read cookie file content: $resolvedCookiePath");
    }
} else {
    error_log("Error: Cookie file not found or unreadable: $cookieFilePath");
}

// --- cURL Request ---
$curl = curl_init();
$headers = [
    'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
    'Content-Type: application/x-www-form-urlencoded',
    'Origin: https://icms.indianrail.gov.in',
    'Referer: https://icms.indianrail.gov.in/reports/TrainService?action=NTESTrainServiceRunning&subAction=',
    'User-Agent: Mozilla/5.0',
];
if ($cookieHeaderValue !== '') {
    $headers[] = 'Cookie: ' . $cookieHeaderValue;
}

$postFields = http_build_query([
    'gauge'          => 'BG',
    'graphD'         => '2d',
    'trainNo'        => $trainNo,
    'startDate'      => $targetApiDate,
    'currentDateSTD' => $targetApiDate,
    'prevDateSTD'    => $targetApiDate,
], '', '&');

curl_setopt_array($curl, [
    CURLOPT_URL            => 'https://icms.indianrail.gov.in/reports/TrainService?action=NTESTrainServiceRunning&subAction=show',
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_TIMEOUT        => 30,
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $postFields,
    CURLOPT_HTTPHEADER     => $headers,
]);

$response    = curl_exec($curl);
$httpCode    = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
$contentType = (string)curl_getinfo($curl, CURLINFO_CONTENT_TYPE);
$curlErr     = curl_error($curl);
curl_close($curl);

header('Content-Type: application/json; charset=utf-8');

if ($response === false || $httpCode !== 200) {
    echo json_encode([
        'error'   => 'HTTP Request Failed',
        'code'    => $httpCode,
        'detail'  => $curlErr ?: null
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

// --- Parse HTML ---
libxml_use_internal_errors(true);
$doc = new DOMDocument();

// Ensure UTF-8 handling for mixed encodings
$utf8Response = mb_convert_encoding($response, 'HTML-ENTITIES', 'UTF-8');
$doc->loadHTML('<?xml encoding="UTF-8">' . $utf8Response);
libxml_clear_errors();

$xpath = new DOMXPath($doc);

// --- Extract Train Current Position ---
$trainData = [];
$trainRows = $xpath->query("//fieldset[legend/span[contains(normalize-space(.),'Train Current Position')]]//table[contains(@class,'tableBorder70')]//tr");
if ($trainRows && $trainRows->length > 1) {
    foreach ($trainRows as $i => $row) {
        $cells = $xpath->query('./td', $row);
        if ($cells && $cells->length >= 3) {
            $desc = trim($cells->item(1)->textContent);
            $val  = trim($cells->item(2)->textContent);
            if ($desc !== '') {
                $trainData[$desc] = $val;
            }
        }
    }
}

// --- Helpers for ETA filtering ---
/**
 * Checks if a string matches `HH:MM DD-Mon` or `HH:MM DD-Mon*`
 */
$isValidEtaTime = function (?string $s): bool {
    if ($s === null) return false;
    $s = trim($s);
    if ($s === '') return false;
    // Allow optional trailing asterisk
    return (bool)preg_match('/^\d{2}:\d{2}\s\d{2}-[A-Za-z]{3}\*?$/', $s);
};

// --- Extract ETA Table ---
$etaData = [];
$etaRows = $xpath->query("//table[contains(., 'ETA')]//tr");
if ($etaRows && $etaRows->length > 0) {
    // Header row
    $headers = [];
    $first   = $etaRows->item(0);
    $th      = $xpath->query('.//th', $first);
    if ($th && $th->length) {
        foreach ($th as $cell) {
            $headers[] = trim($cell->textContent);
        }
    } else {
        $td = $xpath->query('.//td', $first);
        if ($td) {
            foreach ($td as $cell) {
                $headers[] = trim($cell->textContent);
            }
        }
    }

    // Data rows
    foreach ($etaRows as $i => $row) {
        if ($i === 0) continue; // skip header

        $cells = $xpath->query('./td', $row);
        if (!$cells || $cells->length === 0) continue;
        if (count($headers) !== $cells->length) continue;

        $rowData = [];
        foreach ($cells as $j => $cell) {
            $rowData[$headers[$j]] = trim($cell->textContent);
        }

        // --- FILTER: Keep only rows where STA or STD is in valid format (with or without *)
        $sta = $rowData['STA'] ?? '';
        $std = $rowData['STD'] ?? '';

        if ($isValidEtaTime($sta) || $isValidEtaTime($std)) {
            $etaData[] = $rowData;
        }
    }
}

// --- Output Combined JSON ---
echo json_encode([
    'trainCurrentPosition' => $trainData,
    'etaTable'             => $etaData,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
