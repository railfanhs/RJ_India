<?php
require_once 'config.php';

echo "<h2>GD Library Capability Test</h2>";

echo "GD Loaded: " . (extension_loaded('gd') ? 'Yes' : 'No') . "<br>";

echo "GD Info:<br><pre>";
if (function_exists('gd_info')) {
    print_r(gd_info());
}

echo "</pre>";

echo "imagecreatefromjpeg exists: " . (function_exists('imagecreatefromjpeg') ? 'Yes' : 'No') . "<br>";
echo "imagecreatefrompng exists: " . (function_exists('imagecreatefrompng') ? 'Yes' : 'No') . "<br>";
echo "imagecreatefromwebp exists: " . (function_exists('imagecreatefromwebp') ? 'Yes' : 'No') . "<br>";
echo "imagewebp exists: " . (function_exists('imagewebp') ? 'Yes' : 'No') . "<br>";

// Test imagewebp by creating a simple image
if (function_exists('imagewebp')) {
    $img = imagecreatetruecolor(10, 10);
    $bg = imagecolorallocate($img, 255, 0, 0);
    imagefill($img, 0, 0, $bg);
    $testDir = UPLOAD_DIR . '/test';
    if (!is_dir($testDir)) {
        mkdir($testDir, 0755, true);
    }
    $testFilePath = $testDir . '/test.webp';
    $result = imagewebp($img, $testFilePath);
    imagedestroy($img);
    echo "imagewebp write result: " . ($result ? 'Success' : 'Failed') . "<br>";
    echo "Test file exists: " . (file_exists($testFilePath) ? 'Yes' : 'No') . "<br>";
    echo "Test file path: $testFilePath<br>";
}
?>