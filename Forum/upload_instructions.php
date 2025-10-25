<?php
echo "<h2>File Upload Instructions</h2>";

echo "<p><strong>The problem:</strong> Your server's PostManager.php is missing the <code>loadMediaForPosts()</code> function.</p>";

echo "<p><strong>Your local file:</strong></p>";
echo "<ul>";
echo "<li>Path: /Users/harshitsharma/RailRadarV2/Forum/PostManager.php</li>";
echo "<li>Size: 58KB</li>";
echo "<li>Lines: 1528</li>";
echo "<li>Has loadMediaForPosts: YES (line 1397)</li>";
echo "</ul>";

echo "<p><strong>Server file:</strong></p>";
echo "<ul>";
echo "<li>Path: " . __DIR__ . "/PostManager.php</li>";
echo "<li>Size: " . filesize(__DIR__ . "/PostManager.php") . " bytes</li>";
echo "<li>Lines: " . count(file(__DIR__ . "/PostManager.php")) . "</li>";
echo "<li>Has loadMediaForPosts: " . (method_exists('PostManager', 'loadMediaForPosts') ? 'YES' : 'NO') . "</li>";
echo "</ul>";

echo "<hr>";
echo "<h3>Solution:</h3>";
echo "<p><strong style='color:red;'>Upload your local PostManager.php to the server to replace the old version.</strong></p>";

echo "<h4>Methods:</h4>";
echo "<ol>";
echo "<li><strong>FTP/SFTP:</strong> Use FileZilla or similar to upload the file</li>";
echo "<li><strong>cPanel File Manager:</strong> Use the upload feature in File Manager</li>";
echo "<li><strong>Git:</strong> If you're using Git, commit and push, then pull on server</li>";
echo "</ol>";
