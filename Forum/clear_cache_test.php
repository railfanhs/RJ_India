<?php
// Clear opcode cache
if (function_exists('opcache_reset')) {
    opcache_reset();
    echo "<p style='color:green;'>✓ OPcache cleared</p>";
} else {
    echo "<p style='color:orange;'>⚠ OPcache not available</p>";
}

if (function_exists('apc_clear_cache')) {
    apc_clear_cache();
    echo "<p style='color:green;'>✓ APC cache cleared</p>";
}

// Force reload
if (class_exists('PostManager')) {
    echo "<p>Removing old PostManager from memory...</p>";
}

// Clear any includes
$included = get_included_files();
echo "<p>Currently included files: " . count($included) . "</p>";

echo "<hr>";
echo "<h3>Now testing fresh load...</h3>";

// Force fresh load
require_once 'PostManager.php';

$reflection = new ReflectionClass('PostManager');
echo "<p>PostManager file: " . $reflection->getFileName() . "</p>";
echo "<p>File size: " . filesize($reflection->getFileName()) . " bytes</p>";
echo "<p>File lines: " . count(file($reflection->getFileName())) . "</p>";

$hasMethod = method_exists('PostManager', 'loadMediaForPosts');
echo "<h3 style='color:" . ($hasMethod ? 'green' : 'red') . ";'>loadMediaForPosts exists: " . ($hasMethod ? 'YES ✓' : 'NO ✗') . "</h3>";

if (!$hasMethod) {
    echo "<p style='color:red;font-weight:bold;'>The function is STILL missing after cache clear!</p>";
    echo "<p>Checking file content directly...</p>";
    
    $content = file_get_contents($reflection->getFileName());
    $hasInFile = strpos($content, 'function loadMediaForPosts') !== false;
    echo "<p>Function in file content: " . ($hasInFile ? 'YES' : 'NO') . "</p>";
    
    if ($hasInFile) {
        echo "<p style='color:orange;'>The function EXISTS in the file but PHP can't see it. This is very strange!</p>";
        echo "<p>Line in file: " . substr_count(substr($content, 0, strpos($content, 'function loadMediaForPosts')), "\n") . "</p>";
    }
}

echo "<hr>";
echo "<h3>All methods in PostManager:</h3>";
echo "<ul>";
foreach ($reflection->getMethods() as $method) {
    echo "<li>{$method->name}</li>";
}
echo "</ul>";
