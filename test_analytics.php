<?php
// Test script for analytics endpoint
echo "Testing Analytics Endpoint...\n\n";

// Test data
$testData = [
    'action' => 'create_session',
    'session_id' => 'test_session_' . time(),
    'user_agent' => 'Test/1.0',
    'screen_resolution' => '1920x1080',
    'viewport_size' => '1200x800',
    'timezone' => 'Asia/Kolkata',
    'language' => 'en-US',
    'referrer_url' => 'https://test.com',
    'page_url' => 'https://railradar.com/test'
];

$ch = curl_init('http://localhost/analytics.php');
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($testData));
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

echo "HTTP Status: $httpCode\n";
echo "Response: $response\n";

if ($httpCode === 200) {
    $jsonResponse = json_decode($response, true);
    if ($jsonResponse && isset($jsonResponse['success'])) {
        echo "\n✅ Analytics endpoint is working correctly!\n";
    } else {
        echo "\n❌ Invalid JSON response\n";
    }
} else {
    echo "\n❌ HTTP error: $httpCode\n";
}
?>