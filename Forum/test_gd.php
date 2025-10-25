<?php
// Test GD library and image processing
echo "Testing GD Library:\n";
echo "GD Extension loaded: " . (extension_loaded('gd') ? 'Yes' : 'No') . "\n";

if (extension_loaded('gd')) {
    $gd_info = gd_info();
    echo "GD Version: " . $gd_info['GD Version'] . "\n";
    echo "JPEG Support: " . ($gd_info['JPEG Support'] ? 'Yes' : 'No') . "\n";
    echo "PNG Support: " . ($gd_info['PNG Support'] ? 'Yes' : 'No') . "\n";
    echo "WebP Support: " . ($gd_info['WebP Support'] ? 'Yes' : 'No') . "\n";
}

echo "\nTesting image functions:\n";
echo "imagecreatefromjpeg exists: " . (function_exists('imagecreatefromjpeg') ? 'Yes' : 'No') . "\n";
echo "imagecreatefrompng exists: " . (function_exists('imagecreatefrompng') ? 'Yes' : 'No') . "\n";
echo "imagecreatefromwebp exists: " . (function_exists('imagecreatefromwebp') ? 'Yes' : 'No') . "\n";
echo "imagewebp exists: " . (function_exists('imagewebp') ? 'Yes' : 'No') . "\n";

echo "\nTesting upload directory:\n";
$uploadDir = __DIR__ . '/uploads';
echo "Upload directory: " . $uploadDir . "\n";
echo "Directory exists: " . (is_dir($uploadDir) ? 'Yes' : 'No') . "\n";
echo "Directory writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "\n";
?>