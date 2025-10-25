<?php
// test_api_probe.php — run from the server to see how api.php sees your requests

function hit($url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 60,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HEADER => false,
    ]);
    $body = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$code, $err, $body];
}

header('Content-Type: text/plain; charset=utf-8');

// 1) What does THIS request look like (you opening this page)?
echo "This page (your browser) sees REMOTE_ADDR = " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n\n";

// 2) Call API via 127.0.0.1 (pure local)
$urlLocal = "http://127.0.0.1" . dirname($_SERVER['REQUEST_URI']) . "/api.php?limit=1&debug=1";
[$codeL, $errL, $bodyL] = hit($urlLocal);
echo "API via 127.0.0.1 -> HTTP $codeL\n";
if ($errL) echo "cURL error: $errL\n";
echo "Body:\n$bodyL\n\n";

// 3) Call API via public domain (may route through public interface)
$urlPub = "https://railjournal.in" . dirname($_SERVER['REQUEST_URI']) . "/api.php?limit=1&debug=1";
[$codeP, $errP, $bodyP] = hit($urlPub);
echo "API via domain      -> HTTP $codeP\n";
if ($errP) echo "cURL error: $errP\n";
echo "Body:\n$bodyP\n";
