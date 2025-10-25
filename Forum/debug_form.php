<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';
require_once 'PostManager.php';

// Enable local error logging
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/debug_errors.log');

$auth = new Auth();
$postManager = new PostManager();

if (!$auth->isLoggedIn()) {
    die("Please login first");
}

$currentUser = $auth->getCurrentUser();

if ($_POST && isset($_POST['create_post'])) {
    echo "<h2>Debug Form Submission</h2>";
    
    echo "<h3>POST Data:</h3>";
    echo "<pre>" . print_r($_POST, true) . "</pre>";
    
    echo "<h3>FILES Data:</h3>";
    echo "<pre>" . print_r($_FILES, true) . "</pre>";
    
    echo "<h3>Processing Media Files:</h3>";
    $mediaFiles = [];
    if (isset($_FILES['media']) && is_array($_FILES['media']['name'])) {
        echo "Media files array detected with " . count($_FILES['media']['name']) . " files<br>";
        for ($i = 0; $i < count($_FILES['media']['name']); $i++) {
            echo "File $i:<br>";
            echo "- Name: " . $_FILES['media']['name'][$i] . "<br>";
            echo "- Error: " . $_FILES['media']['error'][$i] . "<br>";
            echo "- Size: " . $_FILES['media']['size'][$i] . "<br>";
            
            if ($_FILES['media']['error'][$i] === UPLOAD_ERR_OK) {
                $mediaFiles[] = [
                    'name' => $_FILES['media']['name'][$i],
                    'type' => $_FILES['media']['type'][$i],
                    'tmp_name' => $_FILES['media']['tmp_name'][$i],
                    'error' => $_FILES['media']['error'][$i],
                    'size' => $_FILES['media']['size'][$i]
                ];
                echo "- Added to mediaFiles array<br>";
            } else {
                echo "- Skipped due to error<br>";
            }
        }
    } else {
        echo "No media files or not in array format<br>";
    }
    
    echo "<h3>Final mediaFiles array:</h3>";
    echo "<pre>" . print_r($mediaFiles, true) . "</pre>";
    echo "Count: " . count($mediaFiles) . "<br>";
    
    if (!empty($mediaFiles)) {
        echo "<h3>Attempting to create post...</h3>";
        try {
            $result = $postManager->createPost(
                $currentUser['id'],
                $_POST['title'],
                $_POST['content'],
                $_POST['link_url'] ?? null,
                $_POST['flair_type'] ?? null,
                $mediaFiles,
                $_POST['flair_trainno'] ?? null,
                $_POST['flair_locono'] ?? null,
                $_POST['flair_stationcode'] ?? null
            );
            echo "Result: <pre>" . print_r($result, true) . "</pre>";
            
            // Check if media was actually saved
            if ($result['success']) {
                $db = Database::getInstance();
                $mediaCount = $db->fetch("SELECT COUNT(*) as count FROM forum_media WHERE post_id = ?", [$result['post_id']]);
                echo "<h3>Media Check After Post Creation:</h3>";
                echo "Media records for post {$result['post_id']}: {$mediaCount['count']}<br>";
                
                if ($mediaCount['count'] > 0) {
                    $media = $db->fetchAll("SELECT * FROM forum_media WHERE post_id = ?", [$result['post_id']]);
                    foreach ($media as $m) {
                        echo "- File: {$m['original_name']}<br>";
                        echo "- Path: {$m['file_path']}<br>";
                        echo "- File exists: " . (file_exists($m['file_path']) ? 'Yes' : 'No') . "<br><br>";
                    }
                } else {
                    echo "<strong>No media was saved to database!</strong><br>";
                }
            }
        } catch (Exception $e) {
            echo "Exception: " . $e->getMessage() . "<br>";
            echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
        }
    } else {
        echo "<h3>No media files to process</h3>";
    }
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Form</title>
</head>
<body>
    <h2>Debug Post Creation</h2>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($auth->generateCSRFToken()); ?>">
        
        <div>
            <label>Title:</label>
            <input type="text" name="title" value="Debug Test" required>
        </div>
        
        <div>
            <label>Content:</label>
            <textarea name="content" required>Testing media upload</textarea>
        </div>
        
        <div>
            <label>Media Files:</label>
            <input type="file" name="media[]" accept="image/*" multiple>
        </div>
        
        <button type="submit" name="create_post">Create Debug Post</button>
    </form>
</body>
</html>