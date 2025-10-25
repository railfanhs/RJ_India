<?php
require_once 'PostManager.php';

echo "<h2>PostManager Class Analysis</h2>";

$reflection = new ReflectionClass('PostManager');
$methods = $reflection->getMethods();

echo "<h3>All Methods in PostManager:</h3>";
echo "<ul>";
foreach ($methods as $method) {
    $visibility = $method->isPublic() ? 'public' : ($method->isPrivate() ? 'private' : 'protected');
    echo "<li><strong>{$visibility}</strong> {$method->name}()</li>";
}
echo "</ul>";

echo "<h3>Looking for loadMediaForPosts:</h3>";
$hasMethod = method_exists('PostManager', 'loadMediaForPosts');
echo "<p>method_exists('PostManager', 'loadMediaForPosts'): " . ($hasMethod ? 'YES' : 'NO') . "</p>";

echo "<h3>File Info:</h3>";
echo "<p>File: " . $reflection->getFileName() . "</p>";
echo "<p>Lines: " . count(file($reflection->getFileName())) . "</p>";
