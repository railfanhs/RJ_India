<?php
echo "<h2>File Comparison</h2>";

$serverFile = __DIR__ . '/PostManager.php';

echo "<h3>Server File Info:</h3>";
echo "<ul>";
echo "<li>Path: $serverFile</li>";
echo "<li>Size: " . filesize($serverFile) . " bytes</li>";
echo "<li>Lines: " . count(file($serverFile)) . "</li>";
echo "<li>Last Modified: " . date('Y-m-d H:i:s', filemtime($serverFile)) . "</li>";
echo "<li>MD5 Hash: " . md5_file($serverFile) . "</li>";
echo "</ul>";

echo "<h3>Expected Local File:</h3>";
echo "<ul>";
echo "<li>Path: /Users/harshitsharma/RailRadarV2/Forum/PostManager.php</li>";
echo "<li>Size: ~59392 bytes (58KB)</li>";
echo "<li>Lines: 1528</li>";
echo "<li>Should have: loadMediaForPosts() at line 1397</li>";
echo "</ul>";

echo "<hr>";
echo "<h3 style='color:red;'>⚠️ FILES ARE NOT IN SYNC!</h3>";
echo "<p><strong>The server file is older/different than your local file.</strong></p>";

echo "<h3>Solution:</h3>";
echo "<p>You need to manually copy the file content. Here's what to do:</p>";
echo "<ol>";
echo "<li>Open your local <code>PostManager.php</code> in VS Code</li>";
echo "<li>Copy ALL the content (Cmd+A, Cmd+C)</li>";
echo "<li>Open cPanel File Manager or FTP</li>";
echo "<li>Edit <code>PostManager.php</code> on the server</li>";
echo "<li>Replace ALL content with your copied content</li>";
echo "<li>Save the file</li>";
echo "</ol>";

echo "<p><strong>OR</strong> tell me what file sync method you're using (Git, FTP auto-sync, etc.) so I can help troubleshoot why it's not syncing.</p>";
