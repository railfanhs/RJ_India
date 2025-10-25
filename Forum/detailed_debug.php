<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'DebugPostManager.php';

$auth = new Auth();
$debugPostManager = new DebugPostManager();

if (!$auth->isLoggedIn()) {
    die("Please login first");
}

$currentUser = $auth->getCurrentUser();

if ($_POST && isset($_POST['create_post'])) {
    echo "<h2>🔍 Detailed Debug Form Submission</h2>";
    
    echo "<h3>POST Data:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    echo "<h3>FILES Data:</h3>";
    echo "<pre>" . print_r($_FILES, true) . "</pre>";
    
    echo "<h3>Processing Media Files:</h3>";
    $mediaFiles = [];
    if (isset($_FILES['media']) && is_array($_FILES['media']['name'])) {
        echo "Media files array detected with " . count($_FILES['media']['name']) . " files<br>";
        for ($i = 0; $i < count($_FILES['media']['name']); $i++) {
            if ($_FILES['media']['error'][$i] === UPLOAD_ERR_OK) {
                $mediaFiles[] = [
                    'name' => $_FILES['media']['name'][$i],
                    'type' => $_FILES['media']['type'][$i],
                    'tmp_name' => $_FILES['media']['tmp_name'][$i],
                    'error' => $_FILES['media']['error'][$i],
                    'size' => $_FILES['media']['size'][$i]
                ];
            }
        }
    }
    
    echo "<h3>📋 Configuration Check:</h3>";
    echo "UPLOAD_DIR: " . UPLOAD_DIR . "<br>";
    echo "MAX_FILE_SIZE: " . MAX_FILE_SIZE . " bytes (" . (MAX_FILE_SIZE / 1024 / 1024) . " MB)<br>";
    echo "ALLOWED_MIME_TYPES: " . implode(', ', ALLOWED_MIME_TYPES) . "<br>";
    echo "GD Extension loaded: " . (extension_loaded('gd') ? 'Yes' : 'No') . "<br>";
    
    if (!empty($mediaFiles)) {
        echo "<h3>🚀 Creating Post with Debug Output:</h3>";
        $result = $debugPostManager->createPost(
            $currentUser['id'],
            $_POST['title'],
            $_POST['content'],
            $_POST['link_url'] ?? null,
            $_POST['flair_type'] ?? null,
            null,
            $mediaFiles,
            $_POST['flair_trainno'] ?? null,
            $_POST['flair_locono'] ?? null,
            $_POST['flair_stationcode'] ?? null
        );
        
        echo "<h3>📊 Final Result:</h3>";
        echo "<pre>" . print_r($result, true) . "</pre>";
        
        if ($result['success']) {
            $db = Database::getInstance();
            $mediaCount = $db->fetch("SELECT COUNT(*) as count FROM forum_media WHERE post_id = ?", [$result['post_id']]);
            echo "<h3>🔍 Database Verification:</h3>";
            echo "Media records for post {$result['post_id']}: {$mediaCount['count']}<br>";
        }
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Detailed Debug Form</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        form { background: #f9f9f9; padding: 20px; border-radius: 5px; }
        div { margin: 10px 0; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input, textarea { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 3px; }
        button { background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 3px; cursor: pointer; }
        button:hover { background: #005a87; }
    </style>
</head>
<body>
    <h2>🔍 Detailed Media Upload Debug</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($auth->generateCSRFToken()); ?>">
        
        <div>
            <label>Title:</label>
            <input type="text" name="title" value="Detailed Debug Test" required>
        </div>
        
        <div>
            <label>Content:</label>
            <textarea name="content" required>Testing detailed media upload debugging</textarea>
        </div>
        
        <div>
            <label>Media Files:</label>
            <input type="file" name="media[]" accept="image/*" multiple>
        </div>
        
        <button type="submit" name="create_post">🚀 Create Post with Debug</button>
    </form>
</body>
</html>